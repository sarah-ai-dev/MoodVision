<?php
session_start();
$page_title = "MoodVision Sign Up Page";
$current_page = "signup";
require_once "assets/db.php";
include "sections/header.php";


if (isset($_SESSION['user_id'])) {
    header("Location: index.php");
    exit;
}


?>

<main>
    <div>
        
        <section class="login-section py-5">
    <div class="container">
        <div class="login-wrapper d-flex justify-content-center align-items-center">

            <div class="login-card text-center">

                <h3 class="fw-bold mb-1">Join our creative community</h3>
                <p class="text-muted mb-4">Start your journey into your child's world today.</p>

                <?php if(isset($_SESSION['errors'])): ?>
    <div class="alert alert-danger">
        <?php foreach($_SESSION['errors'] as $error): ?>
            <div><?php echo $error; ?></div>
        <?php endforeach; ?>
    </div>
<?php unset($_SESSION['errors']); endif; ?>


               <form action="backend/process_signup.php" method="post" class="text-start">

    <!-- Username -->
    <div class="mb-3">
        <label class="form-label">Username</label>
        <div class="input-icon-group">
            <span class="input-icon"><i class="bi bi-person"></i></span>
            <input type="text" name="username" class="form-control custom-input" placeholder="Your name" required>
        </div>
    </div>

    <!-- Email -->
    <div class="mb-3">
        <label class="form-label">Email address</label>
        <div class="input-icon-group">
            <span class="input-icon"><i class="bi bi-envelope"></i></span>
            <input type="email" name="email" class="form-control custom-input" placeholder="hello@example.com" required>
        </div>
    </div>

    <!-- Gender -->
    <div class="mb-3">
        <label class="form-label">Gender</label>
        <div class="input-icon-group">
            <span class="input-icon"><i class="bi bi-person-badge"></i></span>
            <select name="gender" class="form-control custom-input" required>
                <option value="">Select gender</option>
                <option value="Male">Male</option>
                <option value="Female">Female</option>
            </select>
        </div>
    </div>

    <!-- Country -->
    <div class="mb-3">
        <label class="form-label">Country</label>
        <div class="input-icon-group">
            <span class="input-icon"><i class="bi bi-globe"></i></span>
            <select name="country" class="form-control custom-input" required>
                <option value="">Select country</option>

                <option value="Saudi Arabia">Saudi Arabia</option>
                <option value="United Arab Emirates">United Arab Emirates</option>
                <option value="Qatar">Qatar</option>
                <option value="Kuwait">Kuwait</option>
                <option value="Bahrain">Bahrain</option>
                <option value="Oman">Oman</option>
                <option value="Yemen">Yemen</option>

                <option value="Jordan">Jordan</option>
                <option value="Lebanon">Lebanon</option>
                <option value="Syria">Syria</option>
                <option value="Iraq">Iraq</option>
                <option value="Palestine">Palestine</option>

                <option value="Egypt">Egypt</option>
                <option value="Libya">Libya</option>
                <option value="Tunisia">Tunisia</option>
                <option value="Algeria">Algeria</option>
                <option value="Morocco">Morocco</option>
                <option value="Sudan">Sudan</option>

                <option value="Turkey">Turkey</option>
                <option value="Iran">Iran</option>

                <option value="United States">United States</option>
                <option value="United Kingdom">United Kingdom</option>
                <option value="Canada">Canada</option>
                <option value="Australia">Australia</option>
                <option value="Germany">Germany</option>
                <option value="France">France</option>
                <option value="Italy">Italy</option>
                <option value="Spain">Spain</option>
                <option value="India">India</option>
                <option value="Pakistan">Pakistan</option>
                <option value="China">China</option>
                <option value="Japan">Japan</option>
                <option value="Malaysia">Malaysia</option>
                <option value="Indonesia">Indonesia</option>
            </select>
        </div>
    </div>

    <!-- Date of Birth -->
    <div class="mb-3">
        <label class="form-label">Date of Birth</label>
        <div class="input-icon-group">
            <span class="input-icon"><i class="bi bi-calendar-event"></i></span>
            <input type="date" name="date_of_birth" class="form-control custom-input" required>
        </div>
    </div>

    <!-- Password -->
    <div class="mb-3">
        <label class="form-label">Password</label>
        <div class="input-icon-group">
            <span class="input-icon"><i class="bi bi-lock"></i></span>
            <input type="password" id="password" name="password" class="form-control custom-input" required>
        </div>
    </div>

    <!-- Confirm Password -->
    <div class="mb-4">
        <label class="form-label">Confirm Password</label>
        <div class="input-icon-group">
            <span class="input-icon"><i class="bi bi-shield-lock"></i></span>
            <input type="password" id="confirm_password" name="confirm_password" class="form-control custom-input" required>
        </div>
    </div>

    <button type="submit" class="btn btn-main w-100 py-3">
        Sign Up <i class="bi bi-arrow-right"></i>
    </button>

</form>
                <!-- Footer -->
                <p class="login-footer-text mt-4 mb-0 text-center">
                    Already have an account?
                    <a href="#" class="text-highlight text-decoration-none">Sign In</a>
                </p>

            </div>

        </div>
    </div>
</section>

    </div>
</main>


<script>
$(document).ready(function(){

    $("form").on("submit", function(e){

        var password = $("#password").val();
        var confirm_password = $("#confirm_password").val();

        // regex: 8 chars + capital + small + number + symbol
        var pattern = /^(?=.*[a-z])(?=.*[A-Z])(?=.*\d)(?=.*[\W_]).{8,}$/;

        if(!pattern.test(password)){
            alert("Password must be at least 8 characters and include uppercase, lowercase, number, and symbol.");
            e.preventDefault();
            return false;
        }

        if(password !== confirm_password){
            alert("Passwords do not match.");
            e.preventDefault();
            return false;
        }

    });

});
</script>


<?php include "sections/footer.php"; ?>