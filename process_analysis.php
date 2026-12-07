<?php
session_start();
require_once "../assets/db.php";

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header("Location: ../analysis.php");
    exit;
}

$redirect_location=  trim($_POST['location'] ?? ''); 

$errors = [];

$is_logged_in = isset($_SESSION['user_id']);
$user_id = $is_logged_in ? (int) $_SESSION['user_id'] : null;
$child_id = ($is_logged_in && isset($_POST['child_id']) && (int)$_POST['child_id'] > 0) ? (int)$_POST['child_id'] : null;

$child_id = null;

if ($is_logged_in && isset($_POST['child_id'])) {
    $raw_child_id = trim($_POST['child_id']);

    if ($raw_child_id !== '') {
        $child_id = (int) $raw_child_id;
    }
}

if (!isset($_FILES['drawing']) || $_FILES['drawing']['error'] !== UPLOAD_ERR_OK) {
    $errors[] = "Please upload a valid image.";
}

if (empty($errors) && $is_logged_in && $child_id !== null) {
    // التحقق من أن الطفل يتبع لهذا المستخدم
    $stmt = $conn->prepare("SELECT ChildID FROM children WHERE ChildID = ? AND UserID = ?");
    $stmt->bind_param("ii", $child_id, $user_id);
    $stmt->execute();
    $result = $stmt->get_result();

    if ($result->num_rows === 0) {
        $errors[] = "Invalid child selected.";
    }
    $stmt->close();
}

if (empty($errors)) {
    $allowed_ext = ['jpg', 'jpeg', 'png'];
    $original_name = $_FILES['drawing']['name'];
    $tmp_name = $_FILES['drawing']['tmp_name'];
    $file_size = $_FILES['drawing']['size'];

    $ext = strtolower(pathinfo($original_name, PATHINFO_EXTENSION));

    if (!in_array($ext, $allowed_ext, true)) {
        $errors[] = "Only JPG, JPEG, and PNG files are allowed.";
    }

    if ($file_size > 10 * 1024 * 1024) {
        $errors[] = "File size must not exceed 10MB.";
    }
}

if (!empty($errors)) {
    $_SESSION['errors'] = $errors;
    header("Location: ../analysis.php");
    exit;
}

// رفع الملف
$upload_dir = "../uploads/drawings/";
if (!is_dir($upload_dir)) {
    mkdir($upload_dir, 0777, true);
}

$new_name = "drawing_" . time() . "_" . bin2hex(random_bytes(4)) . "." . $ext;
$full_server_path = $upload_dir . $new_name;
$db_path = "uploads/drawings/" . $new_name;

if (!move_uploaded_file($tmp_name, $full_server_path)) {
    $_SESSION['errors'] = ["Failed to upload image."];
    header("Location: ../analysis.php");
    exit;
}

// حفظ الرسم أولاً
$upload_date = date("Y-m-d");

$stmt = $conn->prepare("INSERT INTO drawings (ChildID, UserID, UploadDate, DrawingsPath) VALUES (?, ?, ?, ?)");
$stmt->bind_param("iiss", $child_id, $user_id, $upload_date, $db_path);

if (!$stmt->execute()) {
    $_SESSION['errors'] = ["Failed to save drawing record."];
    header("Location: ../analysis.php");
    exit;
}

$drawing_id = $stmt->insert_id;
$stmt->close();


/* =========================
   GET AI SETTINGS
========================= */

$ai_settings = [];

$stmt = $conn->prepare("SELECT setting_value FROM site_settings WHERE setting_key = 'ai_settings' LIMIT 1");
$stmt->execute();
$result = $stmt->get_result();

if ($row = $result->fetch_assoc()) {
    $ai_settings = json_decode($row['setting_value'], true);
}

/* =========================
   SET DEFAULTS (fallback)
========================= */

$bridge_file = $ai_settings['bridge'] ?? 'predict_bridge_pt.py';
$model_relative_path = $ai_settings['model'] ?? 'kido-datasets-model/best.pt';


// تشغيل Python bridge
$python = "python";

/* =========================
   BUILD PATHS
========================= */

$ai_root = realpath(__DIR__ . "/../ai-models");

if (!$ai_root) {
    $_SESSION['errors'] = ["AI folder not found."];
    header("Location: ../analysis.php");
    exit;
}

$bridge_file = trim($bridge_file);
$model_relative_path = trim($model_relative_path);

/* تنظيف المسارات لو كانت مخزنة بشكل خطأ */
$bridge_file = ltrim($bridge_file, "/\\");
$model_relative_path = ltrim($model_relative_path, "/\\");

if (str_starts_with($bridge_file, "ai-models/")) {
    $bridge_file = substr($bridge_file, 3);
}

if (str_starts_with($model_relative_path, "ai-models/")) {
    $model_relative_path = substr($model_relative_path, 3);
}

$script = realpath($ai_root . DIRECTORY_SEPARATOR . $bridge_file);
$model_path = realpath($ai_root . DIRECTORY_SEPARATOR . $model_relative_path);

if (!$model_path) {
    $_SESSION['errors'] = ["Model file not found: ai-models/" . $model_relative_path];
    header("Location: ../analysis.php");
    exit;
}

$model_dir = dirname($model_path);
$labels_path = realpath($model_dir . DIRECTORY_SEPARATOR . "labels.json");

$image_path = realpath($full_server_path);

if (!$script) {
    $_SESSION['errors'] = ["Bridge file not found: ai-models/" . $bridge_file];
    header("Location: ../analysis.php");
    exit;
}

if (!$labels_path) {
    $_SESSION['errors'] = ["labels.json not found inside model folder: " . $model_dir];
    header("Location: ../analysis.php");
    exit;
}

if (!$image_path) {
    $_SESSION['errors'] = ["Uploaded image path not found."];
    header("Location: ../analysis.php");
    exit;
}

$command = escapeshellcmd($python) . " "
    . escapeshellarg($script) . " "
    . escapeshellarg($image_path) . " "
    . escapeshellarg($model_path) . " "
    . escapeshellarg($labels_path) . " 2>&1";

$output = shell_exec($command);

if (!$output) {
    $_SESSION['errors'] = ["AI processing failed. No response from Python bridge."];
    header("Location: ../analysis.php");
    exit;
}

$output = trim($output);
$lines = preg_split("/\r\n|\n|\r/", $output);
$json_line = trim(end($lines));
$data = json_decode($json_line, true);

if (!$data || empty($data['ok'])) {
    $_SESSION['errors'] = ["AI processing failed: " . $output];
    header("Location: ../analysis.php");
    exit;
}

$emotion = $data['predicted'] ?? '';
$confidence = isset($data['confidence']) ? (float)$data['confidence'] : 0;

// حفظ نتيجة التحليل
$stmt = $conn->prepare("INSERT INTO analysis_results (DrawingID, ChildID, UserID, EmotionCategory, ConfidenceScore) VALUES (?, ?, ?, ?, ?)");
$stmt->bind_param("iiisd", $drawing_id, $child_id, $user_id, $emotion, $confidence);

if (!$stmt->execute()) {
    $_SESSION['errors'] = ["Prediction succeeded, but failed to save analysis result."];
    header("Location: ../analysis.php");
    exit;
}

$stmt->close();

if ($redirect_location == 'visitor') {
    header("Location: ../result.php?id=" . $drawing_id);
}else {
    header("Location: ../user/result.php?id=" . $drawing_id);
}

exit;