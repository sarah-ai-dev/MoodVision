<?php
session_start();
$page_title = "MoodVision Login Page";
$current_page = "login";
require_once "assets/db.php";
include "sections/header.php";

if (isset($_SESSION['user_id'])) {
    header("Location: index.php");
    exit;
}

?>

<main>
    <div>
        
        <section class="login-section">
    <div class="container">
        <div class="login-wrapper d-flex justify-content-center align-items-center">
            <div class="login-card text-center position-relative">

                <div class="login-icon">
                    <i class="bi bi-emoji-smile"></i>
                </div>

                <h2 class="fw-bold mb-1">Welcome Back</h2>
                <p class="text-muted mb-4">Login to continue</p>

       <?php if(isset($_SESSION['errors'])): ?>
    <div class="alert alert-danger">
        <?php foreach($_SESSION['errors'] as $error): ?>
            <div><?php echo $error; ?></div>
        <?php endforeach; ?>
    </div>
<?php unset($_SESSION['errors']); endif; ?>

<?php if(isset($_SESSION['success'])): ?>
    <div class="alert alert-success">
        <?php echo $_SESSION['success']; ?>
    </div>
<?php unset($_SESSION['success']); endif; ?>

                <form action="backend/process_login.php" method="post" class="text-start">

    <div class="mb-3">
        <label class="form-label">Email</label>
        <div class="input-icon-group">
            <span class="input-icon"><i class="bi bi-at"></i></span>
            <input type="email" name="email" class="form-control custom-input" placeholder="your.name@example.com" required>
        </div>
    </div>

    <div class="mb-4">
        <label class="form-label">Password</label>
        <div class="input-icon-group">
            <span class="input-icon"><i class="bi bi-lock"></i></span>
            <input type="password" name="password" class="form-control custom-input" required>
        </div>
    </div>

    <button type="submit" class="btn btn-main w-100 py-3">
        Sign In <i class="bi bi-arrow-right"></i>
    </button>

</form>

                <p class="login-footer-text mt-4 mb-0 text-center">
                    Don’t have an account?
                    <a href="signup.php" class="text-highlight text-decoration-none">Sign Up</a>
                </p>

            </div>
        </div>
    </div>
</section>

    </div>
</main>


<?php include "sections/footer.php"; ?>