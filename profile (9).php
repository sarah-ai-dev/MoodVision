<?php
session_start();
require_once "../assets/db.php";

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'user') {
    header("Location: ../login.php");
    exit;
}

$user_id = (int) $_SESSION['user_id'];

$stmt = $conn->prepare("SELECT Username, Email, Gender, Country, DateOfBirth FROM users WHERE UserID = ?");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows === 0) {
    header("Location: index.php");
    exit;
}

$user = $result->fetch_assoc();
$stmt->close();

$page_title = "MoodVision Profile";
$current_page = "profile";
include "../sections/header.php";


$user_id = (int) $_SESSION['user_id'];
$username = $_SESSION['username'] ?? 'User';

/* Total Children */
$stmt = $conn->prepare("SELECT COUNT(*) AS total_children FROM children WHERE UserID = ?");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$total_children = $stmt->get_result()->fetch_assoc()['total_children'] ?? 0;
$stmt->close();

/* Total Drawings */
$stmt = $conn->prepare("SELECT COUNT(*) AS total_drawings FROM drawings WHERE UserID = ?");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$total_drawings = $stmt->get_result()->fetch_assoc()['total_drawings'] ?? 0;
$stmt->close();

/* Last Emotion Detected */
$stmt = $conn->prepare("
    SELECT EmotionCategory, ConfidenceScore
    FROM analysis_results
    WHERE UserID = ?
    ORDER BY ResultID DESC
    LIMIT 1
");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$last_result = $stmt->get_result()->fetch_assoc();
$last_emotion = $last_result['EmotionCategory'] ?? 'N/A';
$last_confidence = isset($last_result['ConfidenceScore']) ? round($last_result['ConfidenceScore'] * 100) : null;
$stmt->close();

/* Most Detected Mood */
$stmt = $conn->prepare("
    SELECT EmotionCategory, COUNT(*) AS total
    FROM analysis_results
    WHERE UserID = ?
    GROUP BY EmotionCategory
    ORDER BY total DESC
    LIMIT 1
");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$most_row = $stmt->get_result()->fetch_assoc();
$most_detected = $most_row['EmotionCategory'] ?? 'N/A';
$stmt->close();

/* Recent Activity */
$stmt = $conn->prepare("
    SELECT 
        d.DrawingID,
        d.DrawingsPath,
        d.UploadDate,
        c.ChildName,
        ar.EmotionCategory
    FROM drawings d
    LEFT JOIN children c ON c.ChildID = d.ChildID
    LEFT JOIN analysis_results ar ON ar.DrawingID = d.DrawingID
    WHERE d.UserID = ?
    ORDER BY d.DrawingID DESC
    LIMIT 5
");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$recent_drawings = $stmt->get_result();

function emotionTagClass($emotion) {
    $emotion = strtolower(trim((string)$emotion));
    switch ($emotion) {
        case 'happy':
            return 'emotion-tag tag-happy';
        case 'fear':
            return 'emotion-tag tag-fear';
        case 'angry':
            return 'emotion-tag tag-angry';
        case 'sad':
            return 'emotion-tag tag-sad';
        default:
            return 'emotion-tag tag-default';
    }
}
?>

<main class="py-4 dashboard-section">


    <div class="container">


            
             <!-- Hero -->
        <div class="hero-card mb-4 hero-card-dashboard">
            <div>
                <h2 class="mb-2">Welcome back, <?php echo htmlspecialchars($username); ?></h2>
                <p>
                    The Artboard is ready. Discover the hidden emotions<br>
                    in today's masterpieces.
                </p>
            </div>

            <div class="dashboard-hero-actions">
                <a href="add-child.php" class="btn btn-white me-2">+ Add Child</a>
                <a href="analysis.php" class="btn btn-orange">Upload Drawing</a>
            </div>
        </div>

        <!-- Stats -->
        <div class="row g-4 mb-4">
            <div class="col-lg-3 col-md-6">
                <div class="dashboard-stat-card">
                    <div class="stat-icon stat-blue">
                        <i class="bi bi-diagram-3"></i>
                    </div>
                    <div class="stat-label">Total Children</div>
                    <div class="stat-number"><?php echo (int)$total_children; ?></div>
                </div>
            </div>

            <div class="col-lg-3 col-md-6">
                <div class="dashboard-stat-card">
                    <div class="stat-icon stat-yellow">
                        <i class="bi bi-pencil"></i>
                    </div>
                    <div class="stat-label">Total Drawings</div>
                    <div class="stat-number"><?php echo (int)$total_drawings; ?></div>
                </div>
            </div>

            <div class="col-lg-3 col-md-6">
                <div class="dashboard-stat-card">
                    <div class="stat-icon stat-green">
                        <i class="bi bi-emoji-smile"></i>
                    </div>
                    <div class="stat-label">Last Emotion Detected</div>
                    <div class="stat-result-line">
                        <span class="stat-result-text"><?php echo htmlspecialchars($last_emotion); ?></span>
                        <?php if ($last_confidence !== null): ?>
                            <span class="mini-score"><?php echo $last_confidence; ?>%</span>
                        <?php endif; ?>
                    </div>
                </div>
            </div>

            <div class="col-lg-3 col-md-6">
                <div class="dashboard-stat-card">
                    <div class="stat-icon stat-green">
                        <i class="bi bi-emoji-smile"></i>
                    </div>
                    <div class="stat-label">Most Detected Mood</div>
                    <div class="stat-result-text"><?php echo htmlspecialchars($most_detected); ?></div>
                </div>
            </div>
        </div>

        <div class="user-dashboard-menu mb-4">
            <a href="index.php" class="dashboard-link">Dashboard</a>
            <a href="profile.php" class="dashboard-link active">Profile</a>
            <a href="children.php" class="dashboard-link">Children</a>
            <a href="analysis.php" class="dashboard-link">Upload Drawing</a>
            <a href="history.php" class="dashboard-link">History</a>
        </div>

        <?php if (isset($_SESSION['errors'])): ?>
            <div class="alert alert-danger">
                <?php foreach ($_SESSION['errors'] as $error): ?>
                    <div><?php echo htmlspecialchars($error); ?></div>
                <?php endforeach; ?>
            </div>
            <?php unset($_SESSION['errors']); ?>
        <?php endif; ?>

        <?php if (isset($_SESSION['success'])): ?>
            <div class="alert alert-success">
                <?php echo htmlspecialchars($_SESSION['success']); ?>
            </div>
            <?php unset($_SESSION['success']); ?>
        <?php endif; ?>

        <div class="profile-card">
            <form action="../backend/process_profile.php" method="post">
                <div class="row g-4">

                    <div class="col-md-6">
                        <label class="form-label">Username</label>
                        <input
                            type="text"
                            name="username"
                            class="form-control custom-input"
                            placeholder="e.g. CreativeParent24"
                            value="<?php echo htmlspecialchars($user['Username']); ?>"
                            required
                        >
                    </div>

                    <div class="col-md-6">
                        <label class="form-label">Email Address</label>
                        <input
                            type="email"
                            name="email"
                            class="form-control custom-input"
                            placeholder="parent@example.com"
                            value="<?php echo htmlspecialchars($user['Email']); ?>"
                            required
                        >
                    </div>

                    <div class="col-md-6">
                        <label class="form-label">Gender</label>
                        <select name="gender" class="form-control custom-input" required>
                            <option value="">Select gender</option>
                            <option value="Male" <?php echo ($user['Gender'] === 'Male') ? 'selected' : ''; ?>>Male</option>
                            <option value="Female" <?php echo ($user['Gender'] === 'Female') ? 'selected' : ''; ?>>Female</option>
                        </select>
                    </div>

                    <div class="col-md-6">
                        <label class="form-label">Country</label>
                        <select name="country" class="form-control custom-input" required>
                            <option value="">Select country</option>

                            <?php
                            $countries = [
                                "Saudi Arabia","United Arab Emirates","Qatar","Kuwait","Bahrain","Oman","Yemen",
                                "Jordan","Lebanon","Syria","Iraq","Palestine",
                                "Egypt","Libya","Tunisia","Algeria","Morocco","Sudan",
                                "Turkey","Iran",
                                "United States","United Kingdom","Canada","Australia","Germany","France","Italy",
                                "Spain","India","Pakistan","China","Japan","Malaysia","Indonesia"
                            ];

                            foreach ($countries as $country) {
                                $selected = ($user['Country'] === $country) ? 'selected' : '';
                                echo '<option value="' . htmlspecialchars($country) . '" ' . $selected . '>' . htmlspecialchars($country) . '</option>';
                            }
                            ?>
                        </select>
                    </div>

                    <div class="col-12">
                        <label class="form-label">Date of Birth</label>
                        <input
                            type="date"
                            name="date_of_birth"
                            class="form-control custom-input"
                            value="<?php echo htmlspecialchars($user['DateOfBirth']); ?>"
                            required
                        >
                    </div>

                </div>

                <div class="profile-actions">
                    <a href="index.php" class="btn profile-cancel-btn">Cancel</a>
                    <button type="submit" class="btn btn-main profile-save-btn">Save Changes</button>
                </div>
            </form>
        </div>

    </div>
</main>

<?php include "../sections/footer.php"; ?>