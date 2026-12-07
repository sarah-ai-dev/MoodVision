<?php
session_start();
require_once "../assets/db.php";

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'user') {
    header("Location: ../login.php");
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header("Location: ../user/add-child.php");
    exit;
}

$user_id = (int) $_SESSION['user_id'];
$child_name = trim($_POST['child_name'] ?? '');
$age = (int) ($_POST['age'] ?? 0);
$gender = trim($_POST['gender'] ?? '');

$errors = [];

if ($child_name === '') {
    $errors[] = "Child name is required.";
}

if ($age <= 0 || $age > 18) {
    $errors[] = "Please enter a valid age.";
}

if ($gender === '') {
    $errors[] = "Gender is required.";
}

if (!empty($errors)) {
    $_SESSION['errors'] = $errors;
    header("Location: ../user/add-child.php");
    exit;
}

$stmt = $conn->prepare("INSERT INTO children (UserID, ChildName, Gender, Age) VALUES (?, ?, ?, ?)");
$stmt->bind_param("issi", $user_id, $child_name, $gender, $age);

if ($stmt->execute()) {
    $_SESSION['success'] = "Child added successfully.";
    header("Location: ../user/children.php");
    exit;
} else {
    $_SESSION['errors'] = ["Something went wrong while adding the child."];
    header("Location: ../user/add-child.php");
    exit;
}