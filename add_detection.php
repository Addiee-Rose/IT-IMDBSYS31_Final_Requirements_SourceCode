<?php
require 'auth.php';
require 'layout.php';
require_role('operator');

$errors = [];
$plate = $camera = $detected = $lighting = $remarks = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $plate    = strtoupper(trim($_POST['plate_number'] ?? ''));
    $camera   = trim($_POST['camera_location'] ?? '');
    $detected = $_POST['detected_at'] ?? '';
    $lighting = $_POST['lighting'] ?? '';
    $remarks  = trim($_POST['remarks'] ?? '');

    // 1. Validate
    if (!preg_match('/^[A-Z0-9 -]{5,10}$/', $plate)) {
        $errors[] = "Plate number must be 5-10 letters/numbers (e.g., ABC 1234).";
    }
    if ($camera === '') {
        $errors[] = "Camera location is required.";
    }
    if ($detected === '' || strtotime($detected) === false) {
        $errors[] = "Enter a valid date and time.";
    }
    if (!in_array($lighting, ['day', 'night'])) {
        $errors[] = "Select day or night.";
    }

    // 2. Insert into MySQL
    if (empty($errors)) {
        $detected_sql = date('Y-m-d H:i:s', strtotime($detected));
        $operator_id  = $_SESSION['user_id'];

        $stmt = $conn->prepare(
            "INSERT INTO plate_detections
             (plate_number, camera_location, detected_at, lighting, remarks, operator_id)
             VALUES (?, ?, ?, ?, ?, ?)"
        );
        $stmt->bind_param("sssssi", $plate, $camera, $detected_sql, $lighting, $remarks, $operator_id);
        $stmt->execute();
        $stmt->close();

        header("Location: detections.php?added=1");
        exit;
    }
}

render_header('Add Plate Detection', 'add');
?>
<div class="panel panel-narrow">
    <h3>Detection details</h3>

    <?php if (!empty($errors)): ?>
        <div class="error">
            <?php foreach ($errors as $e): ?><p><?= htmlspecialchars($e) ?></p><?php endforeach; ?>
        </div>
    <?php endif; ?>

    <form method="POST" action="add_detection.php">
        <div class="form-grid">
            <div>
                <label for="plate_number">Plate number</label>
                <input type="text" id="plate_number" name="plate_number" maxlength="10" value="<?= htmlspecialchars($plate) ?>" required>
            </div>
            <div>
                <label for="camera_location">Camera location</label>
                <input type="text" id="camera_location" name="camera_location" value="<?= htmlspecialchars($camera) ?>" required>
            </div>
            <div>
                <label for="detected_at">Date and time detected</label>
                <input type="datetime-local" id="detected_at" name="detected_at" value="<?= htmlspecialchars($detected) ?>" required>
            </div>
            <div>
                <label for="lighting">Lighting</label>
                <select id="lighting" name="lighting" required>
                    <option value="">-- Select --</option>
                    <option value="day"   <?= $lighting === 'day'   ? 'selected' : '' ?>>Day</option>
                    <option value="night" <?= $lighting === 'night' ? 'selected' : '' ?>>Night</option>
                </select>
            </div>
            <div class="span-2">
                <label for="remarks">Remarks (optional)</label>
                <input type="text" id="remarks" name="remarks" maxlength="255" value="<?= htmlspecialchars($remarks) ?>">
            </div>
        </div>

        <div class="form-actions">
            <button type="submit">Save detection</button>
            <a class="btn btn-secondary" href="detections.php">Cancel</a>
        </div>
    </form>
</div>
<?php render_footer(); ?>
