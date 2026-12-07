<?php
session_start();
require_once "../assets/db.php";

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header("Location: ../login.php");
    exit;
}

if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
    $_SESSION['errors'] = ["Invalid user ID."];
    header("Location: ../admin/users.php");
    exit;
}

$admin_id = (int) $_SESSION['user_id'];
$user_id = (int) $_GET['id'];

/* منع حذف نفسه */
if ($admin_id === $user_id) {
    $_SESSION['errors'] = ["You cannot delete your own account."];
    header("Location: ../admin/users.php");
    exit;
}

/* التأكد أن المستخدم موجود */
$stmt = $conn->prepare("SELECT UserID FROM users WHERE UserID = ?");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$stmt->store_result();

if ($stmt->num_rows === 0) {
    $stmt->close();
    $_SESSION['errors'] = ["User not found."];
    header("Location: ../admin/users.php");
    exit;
}
$stmt->close();

/*
مهم:
إذا ما عندك ON DELETE CASCADE لازم تحذف يدوي:
children → drawings → analysis_results
*/

/* حذف المستخدم */
$stmt = $conn->prepare("DELETE FROM users WHERE UserID = ?");
$stmt->bind_param("i", $user_id);

if ($stmt->execute()) {
    $_SESSION['success'] = "User deleted successfully.";
} else {
    $_SESSION['errors'] = ["Something went wrong while deleting the user."];
}

$stmt->close();

header("Location: ../admin/users.php");
exit;