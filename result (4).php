<?php
session_start();
require_once "assets/db.php";

$page_title = "MoodVision Result";
$current_page = "result";
include "sections/header.php";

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


<main>
    <section class="result-section login-section">
        <div class="container">

        
<?php
if (isset($_SESSION['Activation']) && $_SESSION['Activation'] == 0) {
    // المستخدم غير مفعل
    echo "  <div class='alert alert-warning text-center'> Your account is not activated. Please check your email.   </div>";
}
?>


            <div class="result-wrapper">

                <div class="result-image-box">
                    <img src="<?php echo htmlspecialchars($row['DrawingsPath']); ?>" alt="Drawing Result">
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
    </section>
</main>

<?php include "sections/footer.php"; ?>