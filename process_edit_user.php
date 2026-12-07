<?php
session_start();
require_once "../assets/db.php";

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header("Location: ../login.php");
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header("Location: ../admin/users.php");
    exit;
}

$user_id        = isset($_POST['user_id']) ? (int) $_POST['user_id'] : 0;
$username       = trim($_POST['username'] ?? '');
$email          = trim($_POST['email'] ?? '');
$gender         = trim($_POST['gender'] ?? '');
$country        = trim($_POST['country'] ?? '');
$date_of_birth  = trim($_POST['date_of_birth'] ?? '');
$role           = trim($_POST['role'] ?? '');

$errors = [];

if ($user_id <= 0) {
    $errors[] = "Invalid user ID.";
}

if ($username === '') {
    $errors[] = "Username is required.";
}

if ($email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
    $errors[] = "Valid email is required.";
}

if ($gender === '') {
    $errors[] = "Gender is required.";
}

if ($country === '') {
    $errors[] = "Country is required.";
}

if ($date_of_birth === '') {
    $errors[] = "Date of birth is required.";
}

if (!in_array($role, ['user', 'admin'], true)) {
    $errors[] = "Invalid role selected.";
}

if (empty($errors)) {
    $stmt = $conn->prepare("SELECT UserID FROM users WHERE Email = ? AND UserID != ?");
    $stmt->bind_param("si", $email, $user_id);
    $stmt->execute();
    $stmt->store_result();

    if ($stmt->num_rows > 0) {
        $errors[] = "This email is already used by another account.";
    }

    $stmt->close();
}

if (!empty($errors)) {
    $_SESSION['errors'] = $errors;
    header("Location: ../admin/edit-user.php?id=" . $user_id);
    exit;
}

$stmt = $conn->prepare("
    UPDATE users 
    SET Username = ?, Email = ?, Gender = ?, Country = ?, DateOfBirth = ?, Role = ?
    WHERE UserID = ?
");
$stmt->bind_param("ssssssi", $username, $email, $gender, $country, $date_of_birth, $role, $user_id);

if ($stmt->execute()) {
    $_SESSION['success'] = "User updated successfully.";
} else {
    $_SESSION['errors'] = ["Something went wrong while updating the user."];
}

$stmt->close();

header("Location: ../admin/users.php");
exit;