<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . "/../assets/db.php"; // تأكد المسار صحيح حسب مكان الملف

$base_url = "/moodvision/";

/* =========================
   FETCH WEBSITE LOGO
========================= */

$logo_path = "assets/logo.png"; // default fallback

$stmt = $conn->prepare("SELECT setting_value FROM site_settings WHERE setting_key = 'website_logo' LIMIT 1");
$stmt->execute();
$result = $stmt->get_result();

if ($row = $result->fetch_assoc()) {
    if (!empty($row['setting_value'])) {
        $logo_path = $row['setting_value'];
    }
}

/* =========================
   CHECK USER ACTIVE STATUS
========================= */

$current_path = $_SERVER['REQUEST_URI'];

if (strpos($current_path, '/user/') !== false) {

    if (isset($_SESSION['user_id'])) {

        if (!isset($_SESSION['Activation']) || $_SESSION['Activation'] == 0) {

            header("Location: " . $base_url . "index.php?error=" . urlencode("Your account is not activated. Please check your email and activate your account."));
            exit;
        }

    } else {
        header("Location: " . $base_url . "index.php");
        exit;
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">

<title><?php echo isset($page_title) ? $page_title : 'MoodVision'; ?></title>

<!-- Bootstrap 5 -->
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
<script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>

<!-- Main CSS -->
<link rel="stylesheet" href="<?php echo $base_url; ?>assets/style.css">
</head>

<body>

<header class="main-header">
    <div class="container d-flex align-items-center justify-content-between">

        <!-- Logo -->
        <div class="logo d-flex align-items-center">
            <img src="<?php echo $base_url . $logo_path; ?>" alt="Logo">
        </div>

        <!-- Navigation -->
        <nav class="nav-menu">
            <a class="nav-link <?= ($current_page == 'home') ? 'active' : '' ?>" href="<?php echo $base_url; ?>index.php">Home</a>
            <a class="nav-link <?= ($current_page == 'about') ? 'active' : '' ?>" href="<?php echo $base_url; ?>about.php">About</a>
            <a class="nav-link <?= ($current_page == 'analysis') ? 'active' : '' ?>" href="<?php echo $base_url; ?>analysis.php">Analysis Drawing</a>
        </nav>

<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
?>

<div class="nav-actions d-flex align-items-center">

<?php if(isset($_SESSION['user_id'])): ?>

    <?php
        $dashboard_link = ($_SESSION['role'] === 'admin') 
            ? 'admin/' 
            : 'user/';
    ?>

    <!-- Logout -->
    <a href="<?php echo $base_url; ?>logout.php" class="btn text-highlight">Logout</a>   

    <!-- User Icon -->
    <a href="<?php echo $base_url; ?><?= $dashboard_link ?>" class="me-3 text-decoration-none">
        <i class="bi bi-person-circle" style="font-size: 26px; color:#2c7da0;"></i>
    </a>

<?php else: ?>

    <!-- Login -->
    <a class="nav-link <?= ($current_page == 'login') ? 'active' : '' ?>" href="login.php">
        Login
    </a>

    <!-- Sign Up -->
    <a href="signup.php" class="btn btn-main ms-3">
        Sign Up
    </a>

<?php endif; ?>

</div>

    </div>
</header>