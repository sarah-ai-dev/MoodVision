<?php
session_start();
require_once "../assets/db.php";

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header("Location: ../login.php");
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header("Location: ../admin/children.php");
    exit;
}

$child_id = isset($_POST['child_id']) ? (int) $_POST['child_id'] : 0;
$child_name = trim($_POST['child_name'] ?? '');
$age = (int) ($_POST['age'] ?? 0);
$gender = trim($_POST['gender'] ?? '');

$errors = [];

if ($child_id <= 0) {
    $errors[] = "Invalid child ID.";
}

if ($child_name === '') {
    $errors[] = "Child name is required.";
}

if ($age <= 0 || $age > 18) {
    $errors[] = "Please enter a valid age.";
}

if ($gender === '') {
    $errors[] = "Gender is required.";
}

if (empty($errors)) {
    $stmt = $conn->prepare("SELECT ChildID FROM children WHERE ChildID = ?");
    $stmt->bind_param("i", $child_id);
    $stmt->execute();
    $stmt->store_result();

    if ($stmt->num_rows === 0) {
        $errors[] = "Child not found or access denied.";
    }
    $stmt->close();
}

if (!empty($errors)) {
    $_SESSION['errors'] = $errors;
    header("Location: ../admin/edit-child.php?id=" . $child_id);
    exit;
}

$stmt = $conn->prepare("UPDATE children SET ChildName = ?, Gender = ?, Age = ? WHERE ChildID = ?");
$stmt->bind_param("ssii", $child_name, $gender, $age, $child_id);

if ($stmt->execute()) {
    $_SESSION['success'] = "Child updated successfully.";
    header("Location: ../admin/children.php");
    exit;
} else {
    $_SESSION['errors'] = ["Something went wrong while updating the child."];
    header("Location: ../admin/edit-child.php?id=" . $child_id);
    exit;
}