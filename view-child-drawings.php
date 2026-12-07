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


function getEmotionClass($emotion) {
    $emotion = strtolower(trim((string)$emotion));

    switch ($emotion) {
        case 'happy':
            return 'tag-happy';
        case 'sad':
            return 'tag-sad';
        case 'fear':
            return 'tag-fear';
        case 'angry':
            return 'tag-angry';
        default:
            return 'tag-default';
    }
}

if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
    header("Location: children.php");
    exit;
}

$child_id = (int) $_GET['id'];

/* Recent Activity */

$stmt = $conn->prepare("
    SELECT 
        d.DrawingID,
        d.DrawingsPath,
        d.UploadDate,
        d.UserID,
        c.ChildName,
        ar.EmotionCategory,
        ar.ConfidenceScore,
        u.Username
    FROM drawings d
    LEFT JOIN children c ON c.ChildID = d.ChildID
    LEFT JOIN analysis_results ar ON ar.DrawingID = d.DrawingID
    LEFT JOIN users u ON u.UserID = d.UserID
    WHERE d.ChildID = ?
    ORDER BY d.DrawingID DESC
");

$stmt->bind_param("i", $child_id);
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
            <a href="index.php" class="dashboard-link">Dashboard</a>
            <a href="profile.php" class="dashboard-link">Profile</a>
            <a href="users.php" class="dashboard-link">Users</a>
            <a href="children.php" class="dashboard-link">Children</a>
            <a href="drawings.php" class="dashboard-link active">Drawings</a>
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
            $parent_name = !empty($row['Username']) ? $row['Username'] : 'Guest';

            $avatar_class = avatarColorClass($i);
            $i++;
        ?>
        <a href="result.php?id=<?php echo (int)$row['DrawingID']; ?>" class="history-table-row text-decoration-none">

            <div class="history-child-cell">
                <div class="history-avatar <?php echo $avatar_class; ?>">
                    <?php echo childInitial($child_name); ?>
                </div>

                <div>
                    <div class="history-child-name">
                        <?php echo htmlspecialchars($child_name); ?>
                    </div>

                    <!-- Parent Name -->
                    <div class="history-parent-name">
                        By <?php echo htmlspecialchars($parent_name); ?>
                    </div>
                </div>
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