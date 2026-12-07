<?php
require_once "../assets/db.php";
session_start();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header("Location: ../signup.php");
    exit;
}

$username         = trim($_POST['username'] ?? '');
$email            = trim($_POST['email'] ?? '');
$gender           = trim($_POST['gender'] ?? '');
$country          = trim($_POST['country'] ?? '');
$date_of_birth    = trim($_POST['date_of_birth'] ?? '');
$password         = $_POST['password'] ?? '';
$confirm_password = $_POST['confirm_password'] ?? '';

$errors = [];

if ($username === '') {
    $errors[] = "Username is required";
}

if ($email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
    $errors[] = "Valid email is required";
}

if ($gender === '') {
    $errors[] = "Gender is required";
}

if ($country === '') {
    $errors[] = "Country is required";
}

if ($date_of_birth === '') {
    $errors[] = "Date of birth is required";
}

if (strlen($password) < 6) {
    $errors[] = "Password must be at least 6 characters";
}

if ($password !== $confirm_password) {
    $errors[] = "Passwords do not match";
}

$stmt = $conn->prepare("SELECT UserID FROM users WHERE Email = ?");
$stmt->bind_param("s", $email);
$stmt->execute();
$stmt->store_result();

if ($stmt->num_rows > 0) {
    $errors[] = "Email already exists";
}
$stmt->close();

if (!empty($errors)) {
    $_SESSION['errors'] = $errors;
    header("Location: ../signup.php");
    exit;
}


// توليد token
$token = bin2hex(random_bytes(32));

$hashed_password = password_hash($password, PASSWORD_DEFAULT);

$activation = 0;

$stmt = $conn->prepare("
INSERT INTO users 
(Username, Password, Email, Gender, Country, DateOfBirth, activation, activation_token) 
VALUES (?, ?, ?, ?, ?, ?, ?, ?)
");

$stmt->bind_param("ssssssis", 
    $username, 
    $hashed_password, 
    $email, 
    $gender, 
    $country, 
    $date_of_birth, 
    $activation, 
    $token
);

if ($stmt->execute()) {

    // رابط التفعيل
    $activation_link = "http://localhost/moodvision/activate.php?token=" . $token;

    // إرسال الإيميل
    $to = $email;
    $subject = "Activate Your MoodVision Account";

    $message = "
    <html>
    <body>
        <h3>Welcome to MoodVision</h3>
        <p>Please click the link below to activate your account:</p>
        <a href='$activation_link'>Activate Account</a>
    </body>
    </html>
    ";

    $headers = "MIME-Version: 1.0\r\n";
    $headers .= "Content-type:text/html;charset=UTF-8\r\n";
    $headers .= "From: var.mansoour@gmail.com\r\n";

    mail($to, $subject, $message, $headers);

    $_SESSION['success'] = "Account created. Please check your email to activate your account.";
    header("Location: ../login.php");
    exit;

} else {
    $_SESSION['errors'] = ["Something went wrong"];
    header("Location: ../signup.php");
    exit;
}