<?php
session_start();
require_once "../assets/db.php";

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header("Location: ../login.php");
    exit;
}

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

$page_title = "All Children";
$current_page = "children";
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

/* All children with parent name */
$stmt = $conn->query("
    SELECT 
        c.ChildID,
        c.ChildName,
        c.Age,
        c.Gender,
        u.Username AS ParentName,
        COUNT(d.DrawingID) AS total_drawings
    FROM children c
    LEFT JOIN users u ON u.UserID = c.UserID
    LEFT JOIN drawings d ON d.ChildID = c.ChildID
    GROUP BY c.ChildID, c.ChildName, c.Age, c.Gender, u.Username
    ORDER BY c.ChildID DESC
");
$children = $stmt;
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

        <div class="user-dashboard-menu mb-4">
            <a href="index.php" class="dashboard-link">Dashboard</a>
            <a href="profile.php" class="dashboard-link">Profile</a>
            <a href="users.php" class="dashboard-link">Users</a>
            <a href="children.php" class="dashboard-link active">Children</a>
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

        <div class="children-table-card">
            <div class="children-table-header children-table-header-admin">
                <div>Child Name</div>
                <div>Parent Name</div>
                <div>Age</div>
                <div>Gender</div>
                <div>Drawings</div>
                <div class="text-end">Actions</div>
            </div>

            <?php if ($children->num_rows > 0): ?>
                <?php $i = 0; ?>
                <?php while ($child = $children->fetch_assoc()): ?>
                    <?php
                        $theme_class = $row_color_classes[$i % count($row_color_classes)];
                        $i++;
                    ?>
                    <div class="children-table-row children-table-row-admin">
                        <div class="child-name-cell">
                            <div class="child-avatar <?php echo $theme_class; ?>">
                                <i class="bi bi-emoji-smile"></i>
                            </div>
                            <span class="child-name-text">
                                <?php echo htmlspecialchars($child['ChildName']); ?>
                            </span>
                        </div>

                        <div class="child-parent-cell">
                            <?php echo htmlspecialchars($child['ParentName'] ?? 'Unknown'); ?>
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

                        <div class="child-actions-cell text-end">

                        <a href="view-child-drawings.php?id=<?php echo (int)$child['ChildID']; ?>" class="action-btn action-view" title="View Child Drawings">
                                <i class="bi bi-eye"></i>
                            </a>
                            
                            <a href="edit-child.php?id=<?php echo (int)$child['ChildID']; ?>" class="action-btn action-edit" title="Edit">
                                <i class="bi bi-pencil-fill"></i>
                            </a>

                            <a href="../backend/admin_delete_child.php?id=<?php echo (int)$child['ChildID']; ?>"
                               class="action-btn action-delete"
                               title="Delete"
                               onclick="return confirm('Are you sure you want to delete this child?');">
                                <i class="bi bi-trash3"></i>
                            </a>

                            
                        </div>
                    </div>
                <?php endwhile; ?>
            <?php else: ?>
                <div class="children-empty-state">
                    No children found.
                </div>
            <?php endif; ?>
        </div>

    </div>
</main>

<?php include "../sections/footer.php"; ?>