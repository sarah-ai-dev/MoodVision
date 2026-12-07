<?php
$page_title = "MoodVision Learn More Page";
$current_page = "Learn More";
require_once "assets/db.php";
include "sections/header.php";
?>

<main class="py-5">
    <div class="container">

        <?php
        if (isset($_SESSION['Activation']) && $_SESSION['Activation'] == 0) {
            echo "<div class='alert alert-warning text-center mb-4'>Your account is not activated. Please check your email.</div>";
        }
        ?>

        <div class="row g-4">

            <!-- Blog Content -->
            <div class="col-lg-8">
                <div class="mission-box p-4 h-100">

                    <div class="mb-4">
                        <span class="about-badge text-highlight-light">LEARN MORE</span>
                        <h1 class="fw-bold mt-3 mb-3">
                            How AI Image Models Support <span class="text-highlight">MoodVision</span>
                        </h1>
                        <p class="text-muted mb-0">
                            MoodVision is a child mood detection system that uses AI image models to analyze children's drawings and predict possible emotional states.
                        </p>
                    </div>

                    <div class="mb-4">
                        <img src="assets/hero2.png" class="img-fluid rounded-4" alt="AI Image Models">
                    </div>

                    <article class="learn-article">

                        <h3 class="fw-bold mb-3">What Are AI Image Models?</h3>
                        <p class="text-muted">
                            AI image models are systems trained to read and understand images. They learn visual patterns such as shapes, colors, lines, and object structure. After training, these models can look at a new image and make a prediction based on what they learned before.
                        </p>

                        <h3 class="fw-bold mb-3 mt-4">How Did We Use Them in MoodVision?</h3>
                        <p class="text-muted">
                            In MoodVision, we used an AI image classification model to study children’s drawings. The model was trained on drawing images linked to mood categories such as happy, sad, angry, and fear. When a user uploads a drawing, the system analyzes the image and predicts the most likely emotional category.
                        </p>

                        <p class="text-muted">
                            This does not mean the system reads the child’s feelings directly. Instead, it detects drawing patterns and compares them with examples learned during training. The final result gives an estimated mood category that may help parents, teachers, and caregivers better understand the child’s emotional state.
                        </p>

                        <h3 class="fw-bold mb-3 mt-4">Why Is This Useful?</h3>
                        <p class="text-muted">
                            Children sometimes express emotions through art more easily than through words. For this reason, drawing analysis can support early emotional understanding. MoodVision uses this idea to provide a supportive digital tool that combines creativity with AI-based image analysis.
                        </p>

                        <h3 class="fw-bold mb-3 mt-4">Related Websites</h3>
                        <p class="text-muted">
                         These websites do not directly analyze emotions in children’s drawings, but they help explain how image understanding tools work in real-world systems. They provide examples of image description, object recognition, and visual AI demos that are related to our project idea from another angle.
                        </p>



                    </article>
                </div>
            </div>

            <!-- Sidebar -->
            <div class="col-lg-4">
                <div class="why-card mb-4">
                    <h5 class="fw-bold mb-3">Related Websites</h5>

                    <div class="d-grid gap-3">

                        <div class="p-3 bg-light rounded-4">
                            <h6 class="fw-semibold mb-2">Azure Vision Demo</h6>
                            <p class="text-muted small mb-3">
                                Image description and visual content understanding.
                            </p>
                            <a href="https://portal.vision.cognitive.azure.com/demo/describe" target="_blank" class="btn btn-main btn-sm">
                                Visit Website
                            </a>
                        </div>

                        <div class="p-3 bg-light rounded-4">
                            <h6 class="fw-semibold mb-2">Amazon Rekognition</h6>
                            <p class="text-muted small mb-3">
                                Cloud image analysis for objects, scenes, and features.
                            </p>
                            <a href="https://aws.amazon.com/rekognition/" target="_blank" class="btn btn-main btn-sm">
                                Visit Website
                            </a>
                        </div>

                        <div class="p-3 bg-light rounded-4">
                            <h6 class="fw-semibold mb-2">Hugging Face Spaces</h6>
                            <p class="text-muted small mb-3">
                                Live demos for AI tools and image-related models.
                            </p>
                            <a href="https://huggingface.co/spaces" target="_blank" class="btn btn-main btn-sm">
                                Visit Website
                            </a>
                        </div>

                    </div>
                </div>

                <div class="why-card">
                    <h5 class="fw-bold mb-3">Quick Summary</h5>
                    <ul class="text-muted ps-3 mb-0">
                        <li class="mb-2">AI image models learn from visual examples.</li>
                        <li class="mb-2">MoodVision uses them to classify drawing moods.</li>
                        <li class="mb-2">The result is a predicted emotional category.</li>
                        <li class="mb-0">External websites help explain image analysis concepts.</li>
                    </ul>
                </div>
            </div>

        </div>
    </div>
</main>

<?php include "sections/footer.php"; ?>