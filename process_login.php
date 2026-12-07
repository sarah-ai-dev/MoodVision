<?php
require_once "../assets/db.php";
session_start();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header("Location: ../login.php");
    exit;
}

$email = trim($_POST['email']);
$password = $_POST['password'];

$errors = [];

// Validation
if (empty($email) || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
    $errors[] = "Valid email is required";
}

if (empty($password)) {
    $errors[] = "Password is required";
}

// Check user
if (empty($errors)) {
    $stmt = $conn->prepare("SELECT UserID, Username, Activation, Role, Password FROM users WHERE Email = ?");
    $stmt->bind_param("s", $email);
    $stmt->execute();
    $result = $stmt->get_result();

    if ($result->num_rows === 1) {
        $user = $result->fetch_assoc();

        if (password_verify($password, $user['Password'])) {

            // Create session
            $_SESSION['user_id'] = $user['UserID'];
            $_SESSION['username'] = $user['Username'];
            $_SESSION['role'] = $user['Role'];
            $_SESSION['Activation'] = $user['Activation'];

            if ($user['Role'] === 'admin') {
                    header("Location: ../admin/");
                } else {
                    header("Location: ../user/");
                }
                exit;

        } else {
            $errors[] = "Incorrect password";
        }

    } else {
        $errors[] = "Email not found";
    }

    $stmt->close();
}

// If errors
$_SESSION['errors'] = $errors;
header("Location: ../login.php");
exit;