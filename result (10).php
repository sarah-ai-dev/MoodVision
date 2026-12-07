<?php
session_start();
require_once "../assets/db.php";

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'user') {
    header("Location: ../login.php");
    exit;
}

$user_id = (int) $_SESSION['user_id'];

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
    WHERE d.UserID = ?
    ORDER BY d.DrawingID DESC
");
$stmt->bind_param("i", $user_id);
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


if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
    header("Location: analysis.php");
    exit;
}

$drawing_id = (int) $_GET['id'];

$stmt = $conn->prepare("
    SELECT 
        d.DrawingsPath, 
        ar.EmotionCategory, 
        ar.ConfidenceScore, 
        c.ChildName
    FROM drawings d
    INNER JOIN analysis_results ar ON ar.DrawingID = d.DrawingID
    LEFT JOIN children c ON c.ChildID = d.ChildID
    WHERE d.DrawingID = ?
");
$stmt->bind_param("i", $drawing_id);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows === 0) {
    $_SESSION['errors'] = ["Result not found."];
    header("Location: analysis.php");
    exit;
}

$row = $result->fetch_assoc();
$stmt->close();

$emotion = strtolower(trim($row['EmotionCategory']));
$confidence_percent = round(((float)$row['ConfidenceScore']) * 100);

$emotion_label = ucfirst($emotion);
$emotion_class = "emotion-happy";
$progress_class = "progress-happy";
$emotion_icon = "bi-emoji-smile-fill";

switch ($emotion) {
    case 'happy':
        $emotion_label = "Happy";
        $emotion_class = "emotion-happy";
        $progress_class = "progress-happy";
        $emotion_icon = "bi-emoji-smile-fill";
        break;

    case 'sad':
        $emotion_label = "Sad";
        $emotion_class = "emotion-sad";
        $progress_class = "progress-sad";
        $emotion_icon = "bi-emoji-frown-fill";
        break;

    case 'fear':
        $emotion_label = "Fear";
        $emotion_class = "emotion-fear";
        $progress_class = "progress-fear";
        $emotion_icon = "bi-emoji-dizzy-fill";
        break;

    case 'angry':
        $emotion_label = "Angry";
        $emotion_class = "emotion-angry";
        $progress_class = "progress-angry";
        $emotion_icon = "bi-emoji-angry-fill";
        break;

    default:
        $emotion_label = htmlspecialchars($row['EmotionCategory']);
        $emotion_class = "emotion-default";
        $progress_class = "progress-default";
        $emotion_icon = "bi-emoji-smile";
        break;
}
?>

<style>
.result-section {
    padding: 60px 0;
}

.result-wrapper {
    display: grid;
    grid-template-columns: 1.4fr 1fr;
    gap: 30px;
    align-items: stretch;
}

.result-image-box {
    background: #f3f4f8;
    border-radius: 28px;
    padding: 24px;
    height: 100%;
}

.result-image-box img {
    width: 100%;
    border-radius: 28px;
    display: block;
    object-fit: cover;
}

.result-side {
    display: flex;
    flex-direction: column;
    gap: 24px;
}

.result-card {
    border-radius: 28px;
    padding: 24px;
}

.result-card h6,
.result-card p {
    margin-bottom: 0;
}

.result-emotion-card {
    display: flex;
    justify-content: space-between;
    align-items: flex-start;
    min-height: 160px;
}

.result-emotion-card .label-sm {
    font-size: 11px;
    font-weight: 700;
    text-transform: uppercase;
    letter-spacing: 1px;
    opacity: 0.85;
    margin-bottom: 12px;
}

.result-emotion-card h2 {
    font-size: 54px;
    line-height: 1;
    font-weight: 700;
    margin: 0;
}

.result-emotion-icon {
    width: 42px;
    height: 42px;
    border-radius: 50%;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    font-size: 20px;
}

.result-confidence-card {
    background: #ffffff;
    box-shadow: 0 8px 24px rgba(0,0,0,0.05);
}

.result-confidence-top {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 16px;
}

.result-confidence-top h6 {
    font-weight: 600;
    color: #2d2d2d;
}

.result-confidence-top .score {
    font-size: 34px;
    font-weight: 700;
    line-height: 1;
}

.result-progress {
    height: 10px;
    background: #e9ecf2;
    border-radius: 10px;
    overflow: hidden;
    margin-bottom: 14px;
}

.result-progress-bar {
    height: 100%;
    border-radius: 10px;
}

.result-note {
    font-size: 12px;
    color: #7a7a7a;
    line-height: 1.7;
}

.result-meta {
    margin-top: 20px;
    font-size: 14px;
    color: #666;
}

.result-actions {
    margin-top: 24px;
}

/* Emotion colors */
.emotion-happy {
    background: #d9f2e6;
    color: #2d6a4f;
}
.emotion-happy .result-emotion-icon,
.progress-happy {
    background: #9be3b5;
    color: #2d6a4f;
}

.emotion-fear {
    background: #f8e3a6;
    color: #8a6300;
}
.emotion-fear .result-emotion-icon,
.progress-fear {
    background: #f0c66b;
    color: #8a6300;
}

.emotion-angry {
    background: #efc1d3;
    color: #9d2d5d;
}
.emotion-angry .result-emotion-icon,
.progress-angry {
    background: #e8aac2;
    color: #9d2d5d;
}

/* sad should be red */
.emotion-sad {
    background: #f7d6d6;
    color: #b23b3b;
}
.emotion-sad .result-emotion-icon,
.progress-sad {
    background: #ef9a9a;
    color: #b23b3b;
}

.emotion-default {
    background: #e9eef5;
    color: #4b5563;
}
.emotion-default .result-emotion-icon,
.progress-default {
    background: #cfd8e3;
    color: #4b5563;
}

@media (max-width: 991.98px) {
    .result-wrapper {
        grid-template-columns: 1fr;
    }

    .result-emotion-card h2 {
        font-size: 42px;
    }
}
</style>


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

         <div class="result-wrapper">

                <div class="result-image-box">
                    <img src="../<?php echo htmlspecialchars($row['DrawingsPath']); ?>" alt="Drawing Result">
                </div>

                <div class="result-side">

                    <div class="result-card result-emotion-card <?php echo $emotion_class; ?>">
                        <div>
                            <div class="label-sm">Detected Emotion</div>
                            <h2><?php echo $emotion_label; ?></h2>

                            <div class="result-meta mt-3">
                                Child: <?php echo !empty($row['ChildName']) ? htmlspecialchars($row['ChildName']) : 'No Child'; ?>
                            </div>
                        </div>

                        <div class="result-emotion-icon">
                            <i class="bi <?php echo $emotion_icon; ?>"></i>
                        </div>
                    </div>

                    <div class="result-card result-confidence-card">
                        <div class="result-confidence-top">
                            <h6>Confidence Score</h6>
                            <div class="score <?php echo $progress_class; ?>" style="background:none;">
                                <?php echo $confidence_percent; ?>%
                            </div>
                        </div>

                        <div class="result-progress">
                            <div class="result-progress-bar <?php echo $progress_class; ?>" style="width: <?php echo $confidence_percent; ?>%;"></div>
                        </div>

                        <div class="result-note">
                            Our AI engine is highly confident in this emotional assessment based on stroke pressure and color interpretation.
                        </div>

                        <div class="result-actions">
                            <a href="analysis.php" class="btn btn-main">Analyze Another Drawing</a>
                        </div>
                    </div>

                </div>

            </div>

    </div>
</main>

<?php include "../sections/footer.php"; ?>