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

$stmt = $conn->query("
    SELECT 
        UserID,
        Username,
        Email,
        Gender,
        Country,
        DateOfBirth,
        Role
    FROM users
    ORDER BY UserID DESC
");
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


<section class="py-4">
    <div class="users-table-card">

        <div class="users-table-header">
            <div>Username</div>
            <div>Email</div>
            <div>Gender</div>
            <div>Country</div>
            <div>Date of Birth</div>
            <div>Role</div>
            <div class="text-end">Actions</div>
        </div>

        <?php if ($stmt->num_rows > 0): ?>
            <?php while ($user = $stmt->fetch_assoc()): ?>
                <div class="users-table-row">

                    <div class="user-name-cell">
                        <?php echo htmlspecialchars($user['Username']); ?>
                    </div>

                    <div class="user-email-cell">
                        <?php echo htmlspecialchars($user['Email']); ?>
                    </div>

                    <div class="user-gender-cell">
                        <span class="gender-tag <?php echo strtolower($user['Gender']) === 'male' ? 'gender-male' : 'gender-female'; ?>">
                            <?php echo htmlspecialchars($user['Gender']); ?>
                        </span>
                    </div>

                    <div class="user-country-cell">
                        <?php echo htmlspecialchars($user['Country']); ?>
                    </div>

                    <div class="user-dob-cell">
                        <?php echo !empty($user['DateOfBirth']) ? date("M d, Y", strtotime($user['DateOfBirth'])) : '-'; ?>
                    </div>

                    <div class="user-role-cell">
                        <span class="role-tag <?php echo strtolower($user['Role']) === 'admin' ? 'role-admin' : 'role-user'; ?>">
                            <?php echo htmlspecialchars(ucfirst($user['Role'])); ?>
                        </span>
                    </div>

                    <div class="user-actions-cell text-end">
                        <a href="view-user-children.php?id=<?php echo (int)$user['UserID']; ?>" class="action-btn action-view" title="View Children">
                            <i class="bi bi-eye"></i>
                        </a>

                        <a href="edit-user.php?id=<?php echo (int)$user['UserID']; ?>" class="action-btn action-edit" title="Edit">
                            <i class="bi bi-pencil-fill"></i>
                        </a>

                        <a href="../backend/delete_user.php?id=<?php echo (int)$user['UserID']; ?>" class="action-btn action-delete" title="Delete" onclick="return confirm('Are you sure you want to delete this user?');">
                            <i class="bi bi-trash3"></i>
                        </a>
                    </div>

                </div>
            <?php endwhile; ?>
        <?php else: ?>
            <div class="users-empty-state">
                No users found.
            </div>
        <?php endif; ?>

    </div>
</section>

    </div>
</main>

<?php include "../sections/footer.php"; ?>