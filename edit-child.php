<?php
session_start();
require_once "../assets/db.php";

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header("Location: ../login.php");
    exit;
}


$page_title = "MoodVision Edit Child";
$current_page = "edit-child";
include "../sections/header.php";


$child_id = (int) $_GET['id'];

$stmt = $conn->prepare("SELECT ChildID, ChildName, Gender, Age FROM children WHERE ChildID = ? ");
$stmt->bind_param("i", $child_id);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows === 0) {
    $_SESSION['errors'] = ["Child not found."];
    header("Location: children.php");
    exit;
}

$child = $result->fetch_assoc();
$stmt->close();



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


?>

<main class="py-4 dashboard-section">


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
            <a href="users.php" class="dashboard-link active">Users</a>
            <a href="children.php" class="dashboard-link">Children</a>
            <a href="drawings.php" class="dashboard-link">Drawings</a>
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

                <form action="../backend/process_admin_edit_child.php" method="post" class="text-start">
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