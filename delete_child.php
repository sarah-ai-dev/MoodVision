<?php
session_start();
require_once "../assets/db.php";

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'user') {
    header("Location: ../login.php");
    exit;
}

if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
    $_SESSION['errors'] = ["Invalid child ID."];
    header("Location: ../user/children.php");
    exit;
}

$user_id = (int) $_SESSION['user_id'];
$child_id = (int) $_GET['id'];

// تأكد أن الطفل يتبع للمستخدم
$stmt = $conn->prepare("SELECT ChildID FROM children WHERE ChildID = ? AND UserID = ?");
$stmt->bind_param("ii", $child_id, $user_id);
$stmt->execute();
$stmt->store_result();

if ($stmt->num_rows === 0) {
    $stmt->close();
    $_SESSION['errors'] = ["Child not found or access denied."];
    header("Location: ../user/children.php");
    exit;
}
$stmt->close();

// حذف الطفل
$stmt = $conn->prepare("DELETE FROM children WHERE ChildID = ? AND UserID = ?");
$stmt->bind_param("ii", $child_id, $user_id);

if ($stmt->execute()) {
    $_SESSION['success'] = "Child deleted successfully.";
} else {
    $_SESSION['errors'] = ["Something went wrong while deleting the child."];
}

$stmt->close();

header("Location: ../user/children.php");
exit;