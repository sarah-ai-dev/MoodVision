<?php
session_start();
require_once "../assets/db.php";

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header("Location: ../login.php");
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header("Location: ../admin/profile.php");
    exit;
}

$user_id = (int) $_SESSION['user_id'];

$username      = trim($_POST['username'] ?? '');
$email         = trim($_POST['email'] ?? '');
$gender        = trim($_POST['gender'] ?? '');
$country       = trim($_POST['country'] ?? '');
$date_of_birth = trim($_POST['date_of_birth'] ?? '');

$errors = [];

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

$stmt = $conn->prepare("SELECT UserID FROM users WHERE Email = ? AND UserID != ?");
$stmt->bind_param("si", $email, $user_id);
$stmt->execute();
$stmt->store_result();

if ($stmt->num_rows > 0) {
    $errors[] = "This email is already used by another account.";
}
$stmt->close();

if (!empty($errors)) {
    $_SESSION['errors'] = $errors;
    header("Location: ../admin/profile.php");
    exit;
}

$stmt = $conn->prepare("
    UPDATE users 
    SET Username = ?, Email = ?, Gender = ?, Country = ?, DateOfBirth = ?
    WHERE UserID = ?
");
$stmt->bind_param("sssssi", $username, $email, $gender, $country, $date_of_birth, $user_id);

if ($stmt->execute()) {
    $_SESSION['username'] = $username;
    $_SESSION['success'] = "Profile updated successfully.";
} else {
    $_SESSION['errors'] = ["Something went wrong while updating your profile."];
}

$stmt->close();

header("Location: ../admin/profile.php");
exit;