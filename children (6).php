<?php
session_start();
require_once "../assets/db.php";

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'user') {
    header("Location: ../login.php");
    exit;
}

$user_id = (int) $_SESSION['user_id'];

$page_title = "MoodVision Children";
$current_page = "children";
include "../sections/header.php";

$stmt = $conn->prepare("
    SELECT 
        c.ChildID,
        c.ChildName,
        c.Age,
        c.Gender,
        COUNT(d.DrawingID) AS total_drawings,
        (
            SELECT ar.EmotionCategory
            FROM analysis_results ar
            INNER JOIN drawings d2 ON d2.DrawingID = ar.DrawingID
            WHERE d2.ChildID = c.ChildID
            GROUP BY ar.EmotionCategory
            ORDER BY COUNT(*) DESC
            LIMIT 1
        ) AS most_detected_mood
    FROM children c
    LEFT JOIN drawings d ON d.ChildID = c.ChildID
    WHERE c.UserID = ?
    GROUP BY c.ChildID, c.ChildName, c.Age, c.Gender
    ORDER BY c.ChildID DESC
");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$children = $stmt->get_result();

$row_color_classes = [
    'row-theme-blue',
    'row-theme-yellow',
    'row-theme-green',
    'row-theme-pink',
    'row-theme-purple'
];

function getGenderClass($gender) {
    $gender = strtolower(trim((string)$gender));
    if ($gender === 'male') {
        return 'gender-tag gender-male';
    }
    if ($gender === 'female') {
        return 'gender-tag gender-female';
    }
    return 'gender-tag gender-default';
}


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
            <a href="profile.php" class="dashboard-link">Profile</a>
            <a href="children.php" class="dashboard-link active">Children</a>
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

        <div class="children-table-card">
            <div class="children-table-header">
                <div>Child Name</div>
                <div>Age</div>
                <div>Gender</div>
                <div>Drawings</div>
                <div>Most Detected Mood</div>
                <div class="text-end">Actions</div>
            </div>

            <?php if ($children->num_rows > 0): ?>
                <?php $i = 0; ?>
                <?php while ($child = $children->fetch_assoc()): ?>
                    <?php
                        $theme_class = $row_color_classes[$i % count($row_color_classes)];
                        $i++;
                    ?>
                    <div class="children-table-row">
                        <div class="child-name-cell">
                            <div class="child-avatar <?php echo $theme_class; ?>">
                                <i class="bi bi-emoji-smile"></i>
                            </div>
                            <span class="child-name-text">
                                <?php echo htmlspecialchars($child['ChildName']); ?>
                            </span>
                        </div>

                        <div class="child-age-cell">
                            <?php echo (int)$child['Age']; ?>
                        </div>

                        <div class="child-gender-cell">
                            <span class="<?php echo getGenderClass($child['Gender']); ?>">
                                <?php echo htmlspecialchars($child['Gender']); ?>
                            </span>
                        </div>

                        <div class="child-drawings-cell">
                            <span class="drawings-info <?php echo $theme_class; ?>">
                                <i class="bi bi-palette"></i>
                                <?php echo (int)$child['total_drawings']; ?> drawings
                            </span>
                        </div>

                        <div class="child-mood-cell">
    <span class="<?php echo emotionTagClass($child['most_detected_mood'] ?? ''); ?>">
        <?php echo htmlspecialchars($child['most_detected_mood'] ?? 'N/A'); ?>
    </span>
</div>

                        <div class="child-actions-cell text-end">
                            <a href="child.php?id=<?php echo (int)$child['ChildID']; ?>" class="action-btn" title="View">
                                <i class="bi bi-eye"></i>
                            </a>
                            <a href="edit-child.php?id=<?php echo (int)$child['ChildID']; ?>" class="action-btn" title="Edit">
                                <i class="bi bi-pencil-fill"></i>
                            </a>
                            <a href="../backend/delete_child.php?id=<?php echo (int)$child['ChildID']; ?>"
                               class="action-btn"
                               title="Delete"
                               onclick="return confirm('Are you sure you want to delete this child?');">
                                <i class="bi bi-trash3"></i>
                            </a>
                        </div>
                    </div>
                <?php endwhile; ?>
            <?php else: ?>
                <div class="children-empty-state">
                    No children found. <a href="add-child.php" class="text-highlight text-decoration-none">Add your first child</a>
                </div>
            <?php endif; ?>
        </div>

    </div>
</main>

<?php include "../sections/footer.php"; ?>