<?php
session_start();
require_once "../assets/db.php";

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header("Location: ../login.php");
    exit;
}

$page_title = "MoodVision Admin Dashboard";
$current_page = "dashboard";
include "../sections/header.php";

/* Total Users */
$stmt = $conn->query("SELECT COUNT(*) AS total_users FROM users WHERE Role = 'user'");
$total_users = $stmt->fetch_assoc()['total_users'] ?? 0;

/* Total Children */
$stmt = $conn->query("SELECT COUNT(*) AS total_children FROM children");
$total_children = $stmt->fetch_assoc()['total_children'] ?? 0;

/* Total Drawings */
$stmt = $conn->query("SELECT COUNT(*) AS total_drawings FROM drawings");
$total_drawings = $stmt->fetch_assoc()['total_drawings'] ?? 0;

/* Most detected mood from all results */
$stmt = $conn->query("
    SELECT EmotionCategory, COUNT(*) AS mood_count
    FROM analysis_results
    GROUP BY EmotionCategory
    ORDER BY mood_count DESC
    LIMIT 1
");
$mood_row = $stmt->fetch_assoc();
$most_detected_mood = $mood_row['EmotionCategory'] ?? 'N/A';

/* Fetch Site Settings */
$settings = [];
$stmt = $conn->query("SELECT setting_key, setting_value, setting_type FROM site_settings");
while ($row = $stmt->fetch_assoc()) {
    $settings[$row['setting_key']] = $row;
}

$ai_settings = [];
if (!empty($settings['ai_settings']['setting_value'])) {
    $ai_settings = json_decode($settings['ai_settings']['setting_value'], true);
}

$why_moodvision = [];
if (!empty($settings['why_moodvision']['setting_value'])) {
    $why_moodvision = json_decode($settings['why_moodvision']['setting_value'], true);
}
?>

<main class="py-5 dashboard-section">
    <div class="container">

        <div class="row g-4 mb-4">
            <div class="col-lg-3 col-md-6">
                <div class="dashboard-stat-card">
                    <div class="stat-icon stat-blue">
                        <i class="bi bi-diagram-3"></i>
                    </div>
                    <div class="stat-label">Total Users</div>
                    <div class="stat-number"><?php echo (int) $total_users; ?></div>
                </div>
            </div>

            <div class="col-lg-3 col-md-6">
                <div class="dashboard-stat-card">
                    <div class="stat-icon stat-blue">
                        <i class="bi bi-diagram-3"></i>
                    </div>
                    <div class="stat-label">Total Children</div>
                    <div class="stat-number"><?php echo (int) $total_children; ?></div>
                </div>
            </div>

            <div class="col-lg-3 col-md-6">
                <div class="dashboard-stat-card">
                    <div class="stat-icon stat-yellow">
                        <i class="bi bi-pencil"></i>
                    </div>
                    <div class="stat-label">Total Drawings</div>
                    <div class="stat-number"><?php echo (int) $total_drawings; ?></div>
                </div>
            </div>

            <div class="col-lg-3 col-md-6">
                <div class="dashboard-stat-card">
                    <div class="stat-icon stat-green">
                        <i class="bi bi-emoji-smile"></i>
                    </div>
                    <div class="stat-label">Most Detected Mood</div>
                    <div class="stat-number mood-text"><?php echo htmlspecialchars($most_detected_mood); ?></div>
                </div>
            </div>
        </div>

        <div class="user-dashboard-menu mb-5">
            <a href="index.php" class="dashboard-link active">Dashboard</a>
            <a href="profile.php" class="dashboard-link">Profile</a>
            <a href="users.php" class="dashboard-link">Users</a>
            <a href="children.php" class="dashboard-link">Children</a>
            <a href="drawings.php" class="dashboard-link">Drawings</a>
        </div>

        <div class="recent-header d-flex justify-content-between align-items-center mb-4">
            <h3 class="fw-bold mb-0">Technical Settings</h3>
        </div>

        <div class="recent-list">

            <div class="recent-item">
                <div class="recent-left">
                    <div class="recent-avatar">
                        <i class="bi bi-image"></i>
                    </div>
                    <div class="recent-info">
                        <div class="recent-name">Website Logo</div>
                        <div class="recent-date">
                            <?php echo htmlspecialchars($settings['website_logo']['setting_value'] ?? 'Not set'); ?>
                        </div>
                    </div>
                </div>
                <div class="recent-right">
                    <a href="edit-setting.php?key=website_logo" class="btn btn-sm btn-primary">Edit</a>
                </div>
            </div>

            <div class="recent-item">
                <div class="recent-left">
                    <div class="recent-avatar">
                        <i class="bi bi-card-text"></i>
                    </div>
                    <div class="recent-info">
                        <div class="recent-name">Mission Text</div>
                        <div class="recent-date">
                            <?php echo htmlspecialchars(substr($settings['mission_text']['setting_value'] ?? 'Not set', 0, 100)); ?>
                        </div>
                    </div>
                </div>
                <div class="recent-right">
                    <a href="edit-setting.php?key=mission_text" class="btn btn-sm btn-primary">Edit</a>
                </div>
            </div>

            <div class="recent-item">
                <div class="recent-left">
                    <div class="recent-avatar">
                        <i class="bi bi-stars"></i>
                    </div>
                    <div class="recent-info">
                        <div class="recent-name">Why MoodVision</div>
                        <div class="recent-date">
                            <?php echo count($why_moodvision); ?> rows added
                        </div>
                    </div>
                </div>
                <div class="recent-right">
                    <a href="edit-setting.php?key=why_moodvision" class="btn btn-sm btn-primary">Edit</a>
                </div>
            </div>

            <div class="recent-item">
                <div class="recent-left">
                    <div class="recent-avatar">
                        <i class="bi bi-cpu"></i>
                    </div>
                    <div class="recent-info">
                        <div class="recent-name">AI Model Settings</div>
                        <div class="recent-date">
                            Type:
                            <?php echo htmlspecialchars($ai_settings['type'] ?? 'Not set'); ?>
                            |
                            Bridge:
                            <?php echo htmlspecialchars($ai_settings['bridge'] ?? 'Not set'); ?>
                        </div>
                    </div>
                </div>
                <div class="recent-right">
                    <a href="edit-setting.php?key=ai_settings" class="btn btn-sm btn-primary">Edit</a>
                </div>
            </div>

        </div>

    </div>
</main>

<?php include "../sections/footer.php"; ?>