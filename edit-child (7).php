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

$page_title = "MoodVision Edit Child";
$current_page = "edit-child";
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

if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
    header("Location: children.php");
    exit;
}

$user_id = (int) $_SESSION['user_id'];
$child_id = (int) $_GET['id'];

$stmt = $conn->prepare("SELECT ChildID, ChildName, Gender, Age FROM children WHERE ChildID = ? AND UserID = ?");
$stmt->bind_param("ii", $child_id, $user_id);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows === 0) {
    $_SESSION['errors'] = ["Child not found."];
    header("Location: children.php");
    exit;
}

$child = $result->fetch_assoc();
$stmt->close();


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
                <a href="edit-child.php" class="btn btn-white me-2">+ Add Child</a>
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


        <div class="child-form-wrapper">
            <div class="child-form-card text-center">

                <div class="child-form-icon">
                    <i class="bi bi-pencil-square"></i>
                </div>

                <h2 class="fw-bold mb-2">Edit Child</h2>
                <p class="text-muted mb-4">
                    Update your child's profile information.
                </p>

                <form action="../backend/process_edit_child.php" method="post" class="text-start">
                    <input type="hidden" name="child_id" value="<?php echo (int) $child['ChildID']; ?>">

                    <div class="mb-3">
                        <label class="form-label">CHILD NAME</label>
                        <input
                            type="text"
                            name="child_name"
                            class="form-control custom-input"
                            value="<?php echo htmlspecialchars($child['ChildName']); ?>"
                            required
                        >
                    </div>

                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label class="form-label">AGE</label>
                            <input
                                type="number"
                                name="age"
                                class="form-control custom-input"
                                min="1"
                                max="18"
                                value="<?php echo (int) $child['Age']; ?>"
                                required
                            >
                        </div>

                        <div class="col-md-6 mb-4">
                            <label class="form-label">GENDER</label>
                            <select name="gender" class="form-control custom-input" required>
                                <option value="">Select</option>
                                <option value="Male" <?php echo ($child['Gender'] === 'Male') ? 'selected' : ''; ?>>Boy</option>
                                <option value="Female" <?php echo ($child['Gender'] === 'Female') ? 'selected' : ''; ?>>Girl</option>
                            </select>
                        </div>
                    </div>

                    <div class="child-form-actions">
                        <button type="submit" class="btn btn-main">Save Changes</button>
                        <a href="children.php" class="btn child-cancel-btn">Cancel</a>
                    </div>

                </form>

            </div>
        </div>

      

    </div>
</main>

<?php include "../sections/footer.php"; ?>