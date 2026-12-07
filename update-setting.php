<?php
session_start();
require_once "../assets/db.php";

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header("Location: ../login.php");
    exit;
}

$key = $_POST['setting_key'] ?? '';

$allowed_keys = [
    'website_logo',
    'mission_text',
    'why_moodvision',
    'ai_settings'
];

if (!in_array($key, $allowed_keys)) {
    header("Location: ../index.php");
    exit;
}

$setting_value = '';

if ($key === 'website_logo') {

    $setting_value = trim($_POST['setting_value'] ?? '');

    if (!empty($_FILES['logo_file']['name'])) {
        $upload_dir = "../uploads/settings/";

        if (!is_dir($upload_dir)) {
            mkdir($upload_dir, 0777, true);
        }

        $file_name = time() . "_" . basename($_FILES['logo_file']['name']);
        $target_path = $upload_dir . $file_name;

        if (move_uploaded_file($_FILES['logo_file']['tmp_name'], $target_path)) {
            $setting_value = "uploads/settings/" . $file_name;
        }
    }

} elseif ($key === 'mission_text') {

    $setting_value = trim($_POST['setting_value'] ?? '');

} elseif ($key === 'ai_settings') {

    $ai_model = $_POST['ai_model'] ?? '';
    $ai_type = $_POST['ai_type'] ?? '';
    $ai_bridge = $_POST['ai_bridge'] ?? '';
    $ai_architecture = $_POST['ai_architecture'] ?? '';

    $setting_value = json_encode([
        'type' => $ai_type,
        'architecture' => $ai_architecture,
        'bridge' => $ai_bridge,
        'model' => $ai_model
    ], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);



} elseif ($key === 'why_moodvision') {

    $titles = $_POST['why_title'] ?? [];
    $texts = $_POST['why_text'] ?? [];

    $why_data = [];

    for ($i = 0; $i < count($titles); $i++) {
        $title = trim($titles[$i]);
        $text = trim($texts[$i] ?? '');

        if ($title !== '' && $text !== '') {
            $why_data[] = [
                "title" => $title,
                "text" => $text
            ];
        }
    }

    $setting_value = json_encode($why_data, JSON_PRETTY_PRINT);
}

$stmt = $conn->prepare("
    UPDATE site_settings
    SET setting_value = ?
    WHERE setting_key = ?
");
$stmt->bind_param("ss", $setting_value, $key);
if (!$stmt->execute()) {
    die("Database update failed: " . $stmt->error);
}

header("Location: ../admin/edit-setting.php?key=" . urlencode($key) . "&success=1");
exit;