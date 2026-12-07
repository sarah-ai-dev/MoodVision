<?php
session_start();
require_once "../assets/db.php";

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header("Location: ../login.php");
    exit;
}

$key = $_GET['key'] ?? '';

$allowed_keys = [
    'website_logo',
    'mission_text',
    'why_moodvision',
    'ai_settings'
];

if (!in_array($key, $allowed_keys)) {
    header("Location: index.php");
    exit;
}

$stmt = $conn->prepare("SELECT * FROM site_settings WHERE setting_key = ?");
$stmt->bind_param("s", $key);
$stmt->execute();
$setting = $stmt->get_result()->fetch_assoc();

if (!$setting) {
    header("Location: index.php");
    exit;
}

$page_title = "Edit Setting";
$current_page = "dashboard";
include "../sections/header.php";

$value = $setting['setting_value'];
$success = $_GET['success'] ?? '';
?>

<main class="py-5 dashboard-section">
    <div class="container">

        <div class="mb-4">
            <h3 class="fw-bold">Edit Setting</h3>
            <p class="text-muted mb-0">
                Setting:
                <strong><?php echo htmlspecialchars($key); ?></strong>
            </p>
        </div>

        <?php if ($success == 1): ?>
            <div class="alert alert-success">Setting updated successfully.</div>
        <?php endif; ?>

        <div class="dashboard-stat-card">
            <form action="../backend/update-setting.php" method="POST" enctype="multipart/form-data">

                <input type="hidden" name="setting_key" value="<?php echo htmlspecialchars($key); ?>">

                <?php if ($key === 'website_logo'): ?>

                    <div class="mb-3">
                        <label class="form-label">Current Logo Path</label>
                        <input type="text" name="setting_value" class="form-control"
                               value="<?php echo htmlspecialchars($value); ?>">
                    </div>

                    <div class="mb-3">
                        <label class="form-label">Upload New Logo</label>
                        <input type="file" name="logo_file" class="form-control" accept="image/*">
                    </div>

                    <?php if (!empty($value)): ?>
                        <div class="mb-3">
                            <img src="../<?php echo htmlspecialchars($value); ?>" style="max-height:100px;">
                        </div>
                    <?php endif; ?>

                <?php elseif ($key === 'mission_text'): ?>

                    <div class="mb-3">
                        <label class="form-label">Mission Text</label>
                        <textarea name="setting_value" rows="8" class="form-control"><?php echo htmlspecialchars($value); ?></textarea>
                    </div>

<?php elseif ($key === 'ai_settings'): ?>

<?php
$ai = json_decode($value, true);

if (!is_array($ai)) {
    $ai = [];
}

$ai_root = realpath(__DIR__ . "/../ai-models/");
$model_files = [];

function detectAiModelInfo($relative_path)
{
    $path = strtolower($relative_path);
    $extension = strtolower(pathinfo($relative_path, PATHINFO_EXTENSION));

    $type = '';
    $bridge = '';
    $architecture = '';

    if ($extension === 'keras') {
        $type = 'keras';
        $bridge = 'predict_bridge_keras.py';
        $architecture = 'keras';
    } elseif ($extension === 'pt') {

        if (
            str_contains($path, 'yolo') ||
            str_contains($path, 'best.pt') ||
            str_contains($path, 'last.pt') ||
            str_contains($path, 'kido')
        ) {
            $type = 'yolo';
            $bridge = 'predict_bridge_yolo.py';
            $architecture = 'yolo';
        } elseif (
            str_contains($path, 'mobilenet') ||
            str_contains($path, 'mobile_net')
        ) {
            $type = 'torch';
            $bridge = 'predict_bridge_torch.py';
            $architecture = 'mobilenet_v3_large';
        } else {
            $type = 'torch';
            $bridge = 'predict_bridge_torch.py';
            $architecture = 'mobilenet_v3_large';
        }
    }

    return [
        'type' => $type,
        'bridge' => $bridge,
        'architecture' => $architecture
    ];
}

if ($ai_root) {
    $iterator = new RecursiveIteratorIterator(
        new RecursiveDirectoryIterator($ai_root, RecursiveDirectoryIterator::SKIP_DOTS)
    );

    foreach ($iterator as $file) {
        if ($file->isFile()) {
            $extension = strtolower($file->getExtension());

            if (in_array($extension, ['pt', 'keras'])) {
                $full_path = $file->getPathname();

                $relative_path = str_replace($ai_root . DIRECTORY_SEPARATOR, '', $full_path);
                $relative_path = str_replace('\\', '/', $relative_path);

                $info = detectAiModelInfo($relative_path);

                $model_files[] = [
                    'path' => $relative_path,
                    'type' => $info['type'],
                    'bridge' => $info['bridge'],
                    'architecture' => $info['architecture']
                ];
            }
        }
    }
}

usort($model_files, function ($a, $b) {
    return strcmp($a['path'], $b['path']);
});

$selected_model = $ai['model'] ?? '';
$selected_type = $ai['type'] ?? '';
$selected_bridge = $ai['bridge'] ?? '';
$selected_architecture = $ai['architecture'] ?? '';
?>

<div class="mb-3">
    <label class="form-label">AI Model</label>

    <select name="ai_model" id="ai_model" class="form-control" required>
        <option value="">Select AI Model</option>

        <?php foreach ($model_files as $model_file): ?>
            <option
                value="<?php echo htmlspecialchars($model_file['path']); ?>"
                data-type="<?php echo htmlspecialchars($model_file['type']); ?>"
                data-bridge="<?php echo htmlspecialchars($model_file['bridge']); ?>"
                data-architecture="<?php echo htmlspecialchars($model_file['architecture']); ?>"
                <?php echo ($selected_model === $model_file['path']) ? 'selected' : ''; ?>
            >
                <?php echo htmlspecialchars($model_file['path']); ?>
            </option>
        <?php endforeach; ?>
    </select>

    <small class="text-muted">
        Select the model only. Type and bridge will be selected automatically.
    </small>
</div>

<div class="mb-3">
    <label class="form-label">Detected Type</label>
    <input type="text" id="ai_type_display" class="form-control" readonly>
    <input type="hidden" name="ai_type" id="ai_type" value="<?php echo htmlspecialchars($selected_type); ?>">
</div>

<div class="mb-3">
    <label class="form-label">Detected Bridge</label>
    <input type="text" id="ai_bridge_display" class="form-control" readonly>
    <input type="hidden" name="ai_bridge" id="ai_bridge" value="<?php echo htmlspecialchars($selected_bridge); ?>">
</div>

<div class="mb-3">
    <label class="form-label">Detected Architecture</label>
    <input type="text" id="ai_architecture_display" class="form-control" readonly>
    <input type="hidden" name="ai_architecture" id="ai_architecture" value="<?php echo htmlspecialchars($selected_architecture); ?>">
</div>

<?php if (empty($model_files)): ?>
    <div class="alert alert-warning">
        No .pt or .keras model files found inside the ai-models folder.
    </div>
<?php endif; ?>

<script>
function updateAiInfo() {
    const modelSelect = document.getElementById('ai_model');
    const selectedOption = modelSelect.options[modelSelect.selectedIndex];

    const typeInput = document.getElementById('ai_type');
    const bridgeInput = document.getElementById('ai_bridge');
    const architectureInput = document.getElementById('ai_architecture');

    const typeDisplay = document.getElementById('ai_type_display');
    const bridgeDisplay = document.getElementById('ai_bridge_display');
    const architectureDisplay = document.getElementById('ai_architecture_display');

    if (!selectedOption || selectedOption.value === '') {
        typeInput.value = '';
        bridgeInput.value = '';
        architectureInput.value = '';

        typeDisplay.value = '';
        bridgeDisplay.value = '';
        architectureDisplay.value = '';
        return;
    }

    const type = selectedOption.getAttribute('data-type');
    const bridge = selectedOption.getAttribute('data-bridge');
    const architecture = selectedOption.getAttribute('data-architecture');

    typeInput.value = type;
    bridgeInput.value = bridge;
    architectureInput.value = architecture;

    typeDisplay.value = type;
    bridgeDisplay.value = bridge;
    architectureDisplay.value = architecture;
}

document.getElementById('ai_model').addEventListener('change', updateAiInfo);
window.addEventListener('load', updateAiInfo);
</script>

<?php elseif ($key === 'why_moodvision'): ?>

                    <?php
                    $why = json_decode($value, true);

                    if (!is_array($why)) {
                        $why = [];
                    }
                    ?>

                    <div id="why-wrapper">

                        <?php foreach ($why as $index => $row): ?>

                            <div class="why-row border rounded p-3 mb-3">

                                <div class="mb-3">
                                    <label class="form-label">Title</label>

                                    <input type="text"
                                           name="why_title[]"
                                           class="form-control"
                                           value="<?php echo htmlspecialchars($row['title'] ?? ''); ?>">
                                </div>

                                <div class="mb-3">
                                    <label class="form-label">Text</label>

                                    <textarea name="why_text[]"
                                              rows="3"
                                              class="form-control"><?php echo htmlspecialchars($row['text'] ?? ''); ?></textarea>
                                </div>

                                <button type="button"
                                        class="btn btn-danger btn-sm"
                                        onclick="removeWhyRow(this)">
                                    Remove
                                </button>

                            </div>

                        <?php endforeach; ?>

                    </div>

                    <button type="button"
                            class="btn btn-outline-primary mb-3"
                            onclick="addWhyRow()">
                        Add Row
                    </button>

                    <script>

                        function addWhyRow() {

                            const wrapper = document.getElementById('why-wrapper');

                            const html = `
                                <div class="why-row border rounded p-3 mb-3">

                                    <div class="mb-3">
                                        <label class="form-label">Title</label>

                                        <input type="text"
                                               name="why_title[]"
                                               class="form-control">
                                    </div>

                                    <div class="mb-3">
                                        <label class="form-label">Text</label>

                                        <textarea name="why_text[]"
                                                  rows="3"
                                                  class="form-control"></textarea>
                                    </div>

                                    <button type="button"
                                            class="btn btn-danger btn-sm"
                                            onclick="removeWhyRow(this)">
                                        Remove
                                    </button>

                                </div>
                            `;

                            wrapper.insertAdjacentHTML('beforeend', html);
                        }

                        function removeWhyRow(button) {
                            button.closest('.why-row').remove();
                        }

                    </script>

                <?php endif; ?>

                <div class="d-flex gap-2">
                    <button type="submit" class="btn btn-primary">
                        Save Changes
                    </button>

                    <a href="index.php" class="btn btn-secondary">
                        Back
                    </a>
                </div>

            </form>
        </div>

    </div>
</main>

<?php include "../sections/footer.php"; ?>