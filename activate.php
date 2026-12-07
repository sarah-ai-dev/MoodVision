<?php
require_once "assets/db.php";
session_start();

$token = $_GET['token'] ?? '';

if ($token == '') {
    $_SESSION['error'] = "Invalid activation link";
    header("Location: login.php");
    exit;
}

// البحث عن المستخدم
$stmt = $conn->prepare("SELECT UserID FROM users WHERE activation_token = ?");
$stmt->bind_param("s", $token);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows == 0) {
    $_SESSION['error'] = "Invalid or expired link";
    header("Location: login.php");
    exit;
}

$user = $result->fetch_assoc();

// تفعيل الحساب
$stmt = $conn->prepare("UPDATE users SET activation = 1, activation_token = NULL WHERE UserID = ?");
$stmt->bind_param("i", $user['UserID']);
$stmt->execute();

$_SESSION['success'] = "Account activated successfully. You can now login.";
header("Location: login.php");
exit;