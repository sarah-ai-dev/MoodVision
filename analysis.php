<?php
session_start();

$page_title = "MoodVision Analysis Page";
$current_page = "analysis";
require_once "assets/db.php";
include "sections/header.php";

$is_logged_in = isset($_SESSION['user_id']);
$children = [];

if ($is_logged_in) {
    $user_id = (int) $_SESSION['user_id'];
    $stmt = $conn->prepare("SELECT ChildID, ChildName FROM children WHERE UserID = ? ORDER BY ChildName ASC");
    $stmt->bind_param("i", $user_id);
    $stmt->execute();
    $result = $stmt->get_result();

    while ($row = $result->fetch_assoc()) {
        $children[] = $row;
    }

    $stmt->close();
}
?>

<main>
    <section class="upload-section login-section p-5">
        <div class="container">

            <?php
            if (isset($_SESSION['Activation']) && $_SESSION['Activation'] == 0) {
                // المستخدم غير مفعل
                echo "<div class='alert alert-warning text-center'>Your account is not activated. Please check your email.</div>";
            }
            ?>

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

                    <form action="backend/process_analysis.php" method="post" enctype="multipart/form-data" id="analysisForm">

                        <input type="hidden" name="location" value="visitor">

                        <?php if ($is_logged_in): ?>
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
                        <?php else: ?>
                            <div class="alert alert-danger text-center">
                                You are not logged in. Drawings will be analyzed as visitor and will not be saved for your future tracking. Please login to create child and store drawings.
                            </div>
                        <?php endif; ?>

                        <div class="upload-box mb-4" id="dropArea">
                            <div class="upload-icon mb-3" id="uploadIcon">
                                <i class="bi bi-cloud-arrow-up"></i>
                            </div>

                            <p class="text-danger small mb-3">
                                This platform is for educational and research purposes only. Drawings should be of children aged from 2 to 15 years only.
                            </p>

                            <h6 class="fw-semibold" id="uploadTitle">Drag and drop drawing</h6>
                            <p class="text-muted small mb-3" id="uploadText">
                                Support for JPG, JPEG, PNG up to 10MB
                            </p>

                            <input type="file" name="drawing" id="fileInput" accept=".jpg,.jpeg,.png" hidden required>

                            <button type="button" class="btn btn-main" id="browseBtn">
                                Browse Files
                            </button>

                            <div class="mt-3 small text-muted" id="fileName">No file selected</div>

                            <div class="preview-wrapper mt-4 d-none" id="previewWrapper">
                                <img src="" alt="Preview" id="previewImage" class="img-fluid preview-image">
                            </div>
                        </div>

                        <div class="terms-box text-start mb-4">
                            <label class="terms-label">
                                <input type="radio" name="agree_terms" value="1" required>
                                <span>
                                    I agree that MoodVision administrators may view the uploaded child's drawing, child information, and analysis results to improve model accuracy, system performance, and result quality. I understand that this website is for educational and research purposes only and does not provide medical diagnosis.
                                </span>
                            </label>
                        </div>

                        <button type="submit" class="btn btn-main px-4">
                            Analyze
                        </button>

                    </form>

                </div>
            </div>
        </div>
    </section>
</main>

<style>
.terms-box {
    background: #f8fafc;
    border: 1px solid #e5e7eb;
    border-radius: 14px;
    padding: 14px 16px;
}

.terms-label {
    display: flex;
    align-items: flex-start;
    gap: 10px;
    font-size: 14px;
    color: #374151;
    line-height: 1.6;
    cursor: pointer;
}

.terms-label input[type="radio"] {
    margin-top: 5px;
    width: 16px;
    height: 16px;
    accent-color: #0f766e;
}
</style>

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

<?php include "sections/footer.php"; ?>