<?php
session_start();
require_once "../assets/db.php";

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header("Location: ../login.php");
    exit;
}

if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
    header("Location: users.php");
    exit;
}

$edit_user_id = (int) $_GET['id'];

$stmt = $conn->prepare("SELECT UserID, Username, Email, Gender, Country, DateOfBirth, Role FROM users WHERE UserID = ?");
$stmt->bind_param("i", $edit_user_id);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows === 0) {
    $_SESSION['errors'] = ["User not found."];
    header("Location: users.php");
    exit;
}

$user = $result->fetch_assoc();
$stmt->close();

$page_title = "Edit User";
$current_page = "users";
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

        <div class="profile-card">
            <form action="../backend/process_edit_user.php" method="post">
                <input type="hidden" name="user_id" value="<?php echo (int) $user['UserID']; ?>">

                <div class="row g-4">

                    <div class="col-md-6">
                        <label class="form-label">Username</label>
                        <input
                            type="text"
                            name="username"
                            class="form-control custom-input"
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

                    <div class="col-md-6">
                        <label class="form-label">Date of Birth</label>
                        <input
                            type="date"
                            name="date_of_birth"
                            class="form-control custom-input"
                            value="<?php echo htmlspecialchars($user['DateOfBirth']); ?>"
                            required
                        >
                    </div>

                    <div class="col-md-6">
                        <label class="form-label">Role</label>
                        <select name="role" class="form-control custom-input" required>
                            <option value="user" <?php echo ($user['Role'] === 'user') ? 'selected' : ''; ?>>User</option>
                            <option value="admin" <?php echo ($user['Role'] === 'admin') ? 'selected' : ''; ?>>Admin</option>
                        </select>
                    </div>

                </div>

                <div class="profile-actions">
                    <a href="users.php" class="btn profile-cancel-btn">Cancel</a>
                    <button type="submit" class="btn btn-main profile-save-btn">Save Changes</button>
                </div>
            </form>
        </div>

    </div>
</main>

<?php include "../sections/footer.php"; ?>