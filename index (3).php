<?php
$page_title = "MoodVision Homepage";
$current_page = "home";
require_once "assets/db.php";
include "sections/header.php";
?>

<main class="py-5 hero-card">
    <div class="container">
        
        <section class="py-5">
    <div class="container">

    <?php if(isset($_GET['error'])): ?>
    <div class="alert alert-danger text-center">
        <?php echo $_GET['error']; ?>
    </div>
<?php endif; ?>


<?php
if (isset($_SESSION['Activation']) && $_SESSION['Activation'] == 0) {
    // المستخدم غير مفعل
    echo "  <div class='alert alert-warning text-center'> Your account is not activated. Please check your email.   </div>";
}
?>

        <div class="row align-items-center">

            <!-- Left Content -->
            <div class="col-lg-6">
                <h1 class="fw-bold mb-3 hero-title">
                    Understanding <br>
                    Children's <br>
                    <span class="text-highlight">Emotions</span> <br>
                    Through <br>
                    Drawings
                </h1>

                <p class="text-muted mb-4">
                    Every stroke tells a story. Our AI-powered artboard helps parents 
                    and educators decode the vibrant emotional world of children 
                    through their creative expressions.
                </p>

                <div class="d-flex gap-2">
                    <a href="analysis.php" class="btn btn-main">Analyze Drawing Now</a>
                      <a href="learn.php" class="btn btn-orange">Learn More</a>
                </div>
            </div>

            <!-- Right Image -->
            <div class="col-lg-6 text-center">
    <div class="hero-img-wrapper">
        <img src="assets/hero.png" alt="Child Drawing" class="img-fluid">
    </div>
</div>

        </div>
    </div>
</section>

    </div>
</main>



<section class="tools-section py-5">
    <div class="container">
        <div class="text-center mb-5">
            <h2 class="fw-bold mb-2">Powerful Tools for Parenting</h2>
            <p class="text-muted mb-0">
                Modern technology meets early childhood psychology to bring you closer to your child's thoughts.
            </p>
        </div>

        <div class="row g-4">
            <div class="col-md-4">
                <div class="tool-card h-100">
                    <div class="tool-icon tool-icon-blue">
                        <i class="bi bi-file-earmark-arrow-up"></i>
                    </div>
                    <h5 class="fw-semibold mt-4 mb-2">Upload drawings</h5>
                    <p class="text-muted mb-0">
                        Simply snap a photo of any masterpiece and upload it to our secure artboard.
                    </p>
                </div>
            </div>

            <div class="col-md-4">
                <div class="tool-card h-100">
                    <div class="tool-icon tool-icon-yellow">
                        <i class="bi bi-emoji-smile"></i>
                    </div>
                    <h5 class="fw-semibold mt-4 mb-2">AI emotion detection</h5>
                    <p class="text-muted mb-0">
                        Advanced analysis of color, pressure, and shapes to identify emotional themes.
                    </p>
                </div>
            </div>

            <div class="col-md-4">
                <div class="tool-card h-100">
                    <div class="tool-icon tool-icon-green">
                        <i class="bi bi-clock-history"></i>
                    </div>
                    <h5 class="fw-semibold mt-4 mb-2">View history</h5>
                    <p class="text-muted mb-0">
                        Track emotional development over time with an organized digital gallery.
                    </p>
                </div>
            </div>
        </div>
    </div>
</section>



<section class="steps-section py-5">
    <div class="container text-center">

        <h2 class="fw-bold mb-5">How the Magic Happens</h2>

        <div class="steps-wrapper position-relative">

            <!-- Line -->
            <div class="steps-line"></div>

            <div class="row">

                <!-- Step 1 -->
                <div class="col-md-4">
                    <div class="step-item">
                        <div class="step-circle step-blue">1</div>
                        <h6 class="fw-semibold mt-3">Upload drawing</h6>
                        <p class="text-muted">
                            Capture your child's artwork using any smartphone or tablet camera.
                        </p>
                    </div>
                </div>

                <!-- Step 2 -->
                <div class="col-md-4">
                    <div class="step-item">
                        <div class="step-circle step-yellow">2</div>
                        <h6 class="fw-semibold mt-3">AI analyzes</h6>
                        <p class="text-muted">
                            Our vision engine processes patterns and spatial relationships within the drawing.
                        </p>
                    </div>
                </div>

                <!-- Step 3 -->
                <div class="col-md-4">
                    <div class="step-item">
                        <div class="step-circle step-green">3</div>
                        <h6 class="fw-semibold mt-3">Get results</h6>
                        <p class="text-muted">
                            Receive a thoughtful interpretation of the emotional state and key takeaways.
                        </p>
                    </div>
                </div>

            </div>

        </div>

    </div>
</section>




<section class="testimonial-section py-5">
    <div class="container">
        <div class="testimonial-box text-center position-relative">

            <div class="trusted-badge">
                <i class="bi bi-heart"></i>
                TRUSTED BY FAMILIES
            </div>

            <h2 class="fw-bold mb-4">What Parents Say</h2>

            <div class="testimonial-card mx-auto position-relative">
                <span class="quote-mark">“</span>

                <p class="testimonial-text mb-4">
                    "MoodVision has completely changed how I connect with my daughter. 
                    Seeing her drawings through this app helped me realize she was feeling 
                    a bit overwhelmed at school before she could even put it into words. 
                    It's such a beautiful, gentle tool for understanding her better."
                </p>

                <div class="testimonial-avatar">SM</div>

                <h6 class="fw-semibold mb-1">Sarah M.</h6>
                <p class="small text-muted mb-0">Mom of a 6-year-old artist</p>
            </div>

        </div>
    </div>
</section>

<?php include "sections/footer.php"; ?>