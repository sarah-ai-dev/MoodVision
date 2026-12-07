<?php
session_start();
require_once "../assets/db.php";

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'user') {
    header("Location: ../login.php");
    exit;
}

$user_id = (int) $_SESSION['user_id'];

if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
    header("Location: children.php");
    exit;
}

$child_id = (int) $_GET['id'];

$page_title = "MoodVision History";
$current_page = "history";
include "../sections/header.php";

$stmt = $conn->prepare("
    SELECT 
        d.DrawingID,
        d.DrawingsPath,
        d.UploadDate,
        c.ChildName,
        ar.EmotionCategory,
        ar.ConfidenceScore
    FROM drawings d
    LEFT JOIN children c ON c.ChildID = d.ChildID
    LEFT JOIN analysis_results ar ON ar.DrawingID = d.DrawingID
    WHERE d.UserID = ? AND d.ChildID = ?
    ORDER BY d.DrawingID DESC
");
$stmt->bind_param("ii", $user_id, $child_id);
$stmt->execute();
$history = $stmt->get_result();

function historyEmotionClass($emotion) {
    $emotion = strtolower(trim((string)$emotion));
    switch ($emotion) {
        case 'happy':
            return 'history-tag history-happy';
        case 'sad':
            return 'history-tag history-sad';
        case 'fear':
            return 'history-tag history-fear';
        case 'angry':
            return 'history-tag history-angry';
        default:
            return 'history-tag history-default';
    }
}

function historyProgressClass($emotion) {
    $emotion = strtolower(trim((string)$emotion));
    switch ($emotion) {
        case 'happy':
            return 'progress-happy';
        case 'sad':
            return 'progress-sad';
        case 'fear':
            return 'progress-fear';
        case 'angry':
            return 'progress-angry';
        default:
            return 'progress-default';
    }
}

function childInitial($name) {
    $name = trim((string)$name);
    if ($name === '') {
        return 'G';
    }
    return strtoupper(mb_substr($name, 0, 1));
}

function avatarColorClass($index) {
    $classes = [
        'avatar-blue',
        'avatar-green',
        'avatar-yellow',
        'avatar-pink',
        'avatar-purple'
    ];
    return $classes[$index % count($classes)];
}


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
            <a href="profile.php" class="dashboard-link">Profile</a>
            <a href="children.php" class="dashboard-link">Children</a>
            <a href="analysis.php" class="dashboard-link">Upload Drawing</a>
            <a href="history.php" class="dashboard-link active">History</a>
        </div>

        <div class="history-table-card">
            <div class="history-table-header">
                <div>Child Name</div>
                <div>Analysis Date</div>
                <div>Detected Emotion</div>
                <div>Confidence</div>
                <div class="text-end">Drawing Preview</div>
            </div>

            <?php if ($history->num_rows > 0): ?>
                <?php $i = 0; ?>
                <?php while ($row = $history->fetch_assoc()): ?>
                    <?php
                        $emotion = $row['EmotionCategory'] ?? 'Unknown';
                        $confidence = isset($row['ConfidenceScore']) ? round($row['ConfidenceScore'] * 100) : 0;
                        $child_name = !empty($row['ChildName']) ? $row['ChildName'] : 'No Child';
                        $avatar_class = avatarColorClass($i);
                        $i++;
                    ?>
                    <a href="result.php?id=<?php echo (int)$row['DrawingID']; ?>" class="history-table-row text-decoration-none">
                        <div class="history-child-cell">
                            <div class="history-avatar <?php echo $avatar_class; ?>">
                                <?php echo childInitial($child_name); ?>
                            </div>
                            <span class="history-child-name">
                                <?php echo htmlspecialchars($child_name); ?>
                            </span>
                        </div>

                        <div class="history-date-cell">
                            <?php echo date("M d, Y", strtotime($row['UploadDate'])); ?>
                        </div>

                        <div class="history-emotion-cell">
                            <span class="<?php echo historyEmotionClass($emotion); ?>">
                                <?php echo htmlspecialchars(ucfirst(strtolower((string)$emotion))); ?>
                            </span>
                        </div>

                        <div class="history-confidence-cell">
                            <div class="history-confidence-wrap">
                                <div class="history-progress">
                                    <div class="history-progress-bar <?php echo historyProgressClass($emotion); ?>" style="width: <?php echo $confidence; ?>%;"></div>
                                </div>
                                <span class="history-confidence-text"><?php echo $confidence; ?>%</span>
                            </div>
                        </div>

                        <div class="history-preview-cell text-end">
                            <img src="../<?php echo htmlspecialchars($row['DrawingsPath']); ?>" alt="Drawing Preview" class="history-preview-img">
                        </div>
                    </a>
                <?php endwhile; ?>
            <?php else: ?>
                <div class="history-empty-state">
                    No analysis history found yet.
                </div>
            <?php endif; ?>
        </div>

    </div>
</main>

<?php include "../sections/footer.php"; ?>