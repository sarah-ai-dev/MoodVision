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

$page_title = "MoodVision analysis";
$current_page = "analysis";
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

/* select all kids */
    $stmt = $conn->prepare("SELECT ChildID, ChildName FROM children WHERE UserID = ? ORDER BY ChildName ASC");
    $stmt->bind_param("i", $user_id);
    $stmt->execute();
    $result = $stmt->get_result();

    while ($row = $result->fetch_assoc()) {
        $children[] = $row;
    }
    $stmt->close();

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
            <a href="analysis.php" class="dashboard-link active">Upload Drawing</a>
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

        <div class="analysis-card">
        

         <section class="upload-section">
        <div class="container">
            <div class="d-flex justify-content-center">
                <div class="upload-card text-center">

                    <h4 class="fw-semibold mb-1">Share a new creation</h4>
                    <p class="text-muted mb-4">
                        Choose which child's artwork you'd like to analyze today.
                    </p>

                    <?php if (isset($_SESSION['errors'])): ?>
                        <div class="alert alert-danger text-start">
                            <?php foreach ($_SESSION['errors'] as $error): ?>
                                <div><?php echo htmlspecialchars($error); ?></div>
                            <?php endforeach; ?>
                        </div>
                        <?php unset($_SESSION['errors']); ?>
                    <?php endif; ?>

                    <?php if (isset($_SESSION['success'])): ?>
                        <div class="alert alert-success text-start">
                            <?php echo htmlspecialchars($_SESSION['success']); ?>
                        </div>
                        <?php unset($_SESSION['success']); ?>
                    <?php endif; ?>

                    <form action="../backend/process_analysis.php" method="post" enctype="multipart/form-data" id="analysisForm">
                            <input type="hidden" name="location" value="user">
                            <div class="mb-4 text-start">
                                <label class="form-label">Select Child</label>
                                <select name="child_id" class="form-control custom-input" required>
                                    <option value="">Select Child</option>
                                    <option value="">No Child</option>
                                    <?php foreach ($children as $child): ?>
                                        <option value="<?php echo (int)$child['ChildID']; ?>">
                                            <?php echo htmlspecialchars($child['ChildName']); ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>

                        <div class="upload-box mb-4" id="dropArea">
                            <div class="upload-icon mb-3" id="uploadIcon">
                                <i class="bi bi-cloud-arrow-up"></i>
                            </div>

                            <h6 class="fw-semibold" id="uploadTitle">Drag and drop drawing</h6>
                            <p class="text-muted small mb-3" id="uploadText">
                                Support for JPG, JPEG, PNG up to 10MB
                            </p>

                            <input type="file" name="drawing" id="fileInput" accept=".jpg,.jpeg,.png" hidden>

                            <button type="button" class="btn btn-main" id="browseBtn">
                                Browse Files
                            </button>

                            <div class="mt-3 small text-muted" id="fileName">No file selected</div>

                            <div class="preview-wrapper mt-4 d-none" id="previewWrapper">
                                <img src="" alt="Preview" id="previewImage" class="img-fluid preview-image">
                            </div>
                        </div>

                        <button type="submit" class="btn btn-main px-4">
                            Analyze
                        </button>

                    </form>

                </div>
            </div>
        </div>
    </section>


        </div>

    </div>
</main>

<script>
const dropArea = document.getElementById('dropArea');
const fileInput = document.getElementById('fileInput');
const browseBtn = document.getElementById('browseBtn');
const fileName = document.getElementById('fileName');
const previewWrapper = document.getElementById('previewWrapper');
const previewImage = document.getElementById('previewImage');
const uploadIcon = document.getElementById('uploadIcon');
const uploadTitle = document.getElementById('uploadTitle');
const uploadText = document.getElementById('uploadText');

browseBtn.addEventListener('click', function () {
    fileInput.click();
});

function showPreview(file) {
    if (!file) return;

    const validTypes = ['image/jpeg', 'image/jpg', 'image/png'];
    if (!validTypes.includes(file.type)) {
        fileName.textContent = 'Invalid file type. Please upload JPG or PNG.';
        previewWrapper.classList.add('d-none');
        previewImage.src = '';
        return;
    }

    fileName.textContent = file.name;

    const reader = new FileReader();
    reader.onload = function(e) {
        previewImage.src = e.target.result;
        previewWrapper.classList.remove('d-none');

        uploadIcon.style.display = 'none';
        uploadTitle.textContent = 'Image preview';
        uploadText.textContent = 'Your selected drawing is ready for analysis.';
    };
    reader.readAsDataURL(file);
}

fileInput.addEventListener('change', function () {
    if (fileInput.files.length > 0) {
        showPreview(fileInput.files[0]);
    }
});

['dragenter', 'dragover'].forEach(eventName => {
    dropArea.addEventListener(eventName, function(e) {
        e.preventDefault();
        e.stopPropagation();
        dropArea.classList.add('drag-active');
    });
});

['dragleave', 'drop'].forEach(eventName => {
    dropArea.addEventListener(eventName, function(e) {
        e.preventDefault();
        e.stopPropagation();
        dropArea.classList.remove('drag-active');
    });
});

dropArea.addEventListener('drop', function(e) {
    const files = e.dataTransfer.files;
    if (files.length > 0) {
        fileInput.files = files;
        showPreview(files[0]);
    }
});
</script>

<?php include "../sections/footer.php"; ?>