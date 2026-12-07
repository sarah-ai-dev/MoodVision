<?php
session_start();
require_once "../assets/db.php";

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'user') {
    header("Location: ../login.php");
    exit;
}

$page_title = "MoodVision User Dashboard";
$current_page = "dashboard";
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

        <!-- Dashboard Menu -->
        <div class="user-dashboard-menu mb-4">
            <a href="index.php" class="dashboard-link active">Dashboard</a>
            <a href="profile.php" class="dashboard-link">Profile</a>
            <a href="children.php" class="dashboard-link">Children</a>
            <a href="analysis.php" class="dashboard-link">Upload Drawing</a>
            <a href="history.php" class="dashboard-link">History</a>
        </div>

        <!-- Recent Activity -->
        <div class="recent-header d-flex justify-content-between align-items-center mb-4">
            <h3 class="fw-bold mb-0">Recent Activity</h3>
            <a href="history.php" class="view-all-link">View All</a>
        </div>

        <div class="recent-list">
            <?php if ($recent_drawings->num_rows > 0): ?>
                <?php while ($row = $recent_drawings->fetch_assoc()): ?>
                    <a href="result.php?id=<?php echo (int)$row['DrawingID']; ?>" class="recent-item text-decoration-none">
                        <div class="recent-left">
                            <div class="recent-avatar">
                                <img src="../<?php echo htmlspecialchars($row['DrawingsPath']); ?>" alt="Drawing">
                            </div>

                            <div class="recent-info">
                                <div class="recent-name">
                                    Kid: <?php echo !empty($row['ChildName']) ? htmlspecialchars($row['ChildName']) : 'No Child'; ?>
                                </div>
                                <div class="recent-date">
                                    <?php echo htmlspecialchars($row['UploadDate']); ?>
                                </div>
                                <span class="<?php echo emotionTagClass($row['EmotionCategory']); ?>">
                                    <?php echo htmlspecialchars(strtoupper((string)$row['EmotionCategory'])); ?>
                                </span>
                            </div>
                        </div>

                        <div class="recent-right">
                            <i class="bi bi-chevron-right"></i>
                        </div>
                    </a>
                <?php endwhile; ?>
            <?php else: ?>
                <div class="alert alert-info">No drawings found yet.</div>
            <?php endif; ?>
        </div>

    </div>
</main>

<?php include "../sections/footer.php"; ?>