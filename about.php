<?php
$page_title = "MoodVision About Page";
$current_page = "about";
require_once "assets/db.php";
include "sections/header.php";

/* =========================
   FETCH SETTINGS
========================= */

$settings = [];

$stmt = $conn->query("SELECT setting_key, setting_value FROM site_settings");
while ($row = $stmt->fetch_assoc()) {
    $settings[$row['setting_key']] = $row['setting_value'];
}

$mission_text = $settings['mission_text'] ?? "MoodVision helps understand children emotions through drawing analysis.";

$why_moodvision = [];

if (!empty($settings['why_moodvision'])) {
    $decoded_why = json_decode($settings['why_moodvision'], true);

    if (is_array($decoded_why)) {
        $why_moodvision = $decoded_why;
    }
}

/* Default fallback if DB is empty */
if (empty($why_moodvision)) {
    $why_moodvision = [
        [
            "title" => "Empowerment",
            "text" => "Helping parents understand their children better by decoding the subtle emotional cues hidden in their creative projects."
        ],
        [
            "title" => "Early Detection",
            "text" => "Identifying emotional trends through visual patterns and color psychology before they become overwhelming challenges."
        ],
        [
            "title" => "Digital Artboard",
            "text" => "A safe, private space for creative expression and sophisticated analysis that respects the child's imaginative process."
        ]
    ];
}

$icons = [
    "bi-heart-fill",
    "bi-eye",
    "bi-palette",
    "bi-lightbulb",
    "bi-stars",
    "bi-shield-check"
];

$icon_classes = [
    "icon-blue",
    "icon-yellow",
    "icon-green"
];
?>

<main>
    <div>

        <section class="about-section">
            <div>
                <div class="about-box text-center">
                    <div class="about-badge text-highlight-light">OUR VISION</div>

                    <h2 class="fw-bold mb-3">
                        About <span class="text-highlight">MoodVision</span>
                    </h2>

                    <p class="text-muted mb-0">
                        Bridging the gap between artistic expression and emotional
                        understanding through the lens of compassionate AI.
                    </p>
                </div>
            </div>
        </section>

        <section class="mission-section py-5">
            <div class="container">

                <?php
                if (isset($_SESSION['Activation']) && $_SESSION['Activation'] == 0) {
                    echo "<div class='alert alert-warning text-center'>Your account is not activated. Please check your email.</div>";
                }
                ?>

                <div class="mission-box">
                    <div class="row align-items-center">

                        <div class="col-lg-6">
                            <h3 class="fw-bold mb-3">The Heart of our Mission</h3>

                            <p class="text-muted mb-4">
                                <?php echo nl2br(htmlspecialchars($mission_text)); ?>
                            </p>

                            <div class="d-flex gap-2 flex-wrap">
                                <span class="mission-tag tag-green">
                                    <i class="bi bi-lightbulb"></i> Empathetic Tech
                                </span>

                                <span class="mission-tag tag-yellow">
                                    <i class="bi bi-palette"></i> Creative First
                                </span>
                            </div>
                        </div>

                        <div class="col-lg-6 text-center">
                            <div class="mission-img-wrapper">
                                <img src="assets/hero2.png" class="img-fluid" alt="Child Drawing">
                            </div>
                        </div>

                    </div>
                </div>
            </div>
        </section>

        <section class="why-section py-5">
            <div class="container">

                <h2 class="text-center fw-bold mb-5">Why MoodVision?</h2>

                <div class="row g-4">

                    <?php foreach ($why_moodvision as $index => $item): ?>
                        <?php
                        $icon = $icons[$index % count($icons)];
                        $icon_class = $icon_classes[$index % count($icon_classes)];
                        ?>

                        <div class="col-md-4">
                            <div class="why-card h-100">
                                <div class="why-icon <?php echo $icon_class; ?>">
                                    <i class="bi <?php echo $icon; ?>"></i>
                                </div>

                                <h5 class="fw-semibold mt-4 mb-2">
                                    <?php echo htmlspecialchars($item['title'] ?? ''); ?>
                                </h5>

                                <p class="text-muted mb-0">
                                    <?php echo htmlspecialchars($item['text'] ?? ''); ?>
                                </p>
                            </div>
                        </div>
                    <?php endforeach; ?>

                </div>

            </div>
        </section>

    </div>
</main>

<?php include "sections/footer.php"; ?>