<?php
require 'auth.php';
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
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Add Detection | LANTA(W)N</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
<div class="card">
    <h1>LANTA(W)N</h1>
    <h2>Add Plate Detection</h2>

    <?php if (!empty($errors)): ?>
        <div class="error">
            <?php foreach ($errors as $e): ?>
                <p><?= htmlspecialchars($e) ?></p>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>

    <form method="POST" action="add_detection.php">
        <label>Plate number</label>
        <input type="text" name="plate_number" maxlength="10" value="<?= htmlspecialchars($plate) ?>" required>

        <label>Camera location</label>
        <input type="text" name="camera_location" value="<?= htmlspecialchars($camera) ?>" required>

        <label>Date and time detected</label>
        <input type="datetime-local" name="detected_at" value="<?= htmlspecialchars($detected) ?>" required>

        <label>Lighting</label>
        <select name="lighting" required>
            <option value="">-- Select --</option>
            <option value="day"   <?= $lighting === 'day'   ? 'selected' : '' ?>>Day</option>
            <option value="night" <?= $lighting === 'night' ? 'selected' : '' ?>>Night</option>
        </select>

        <label>Remarks (optional)</label>
        <input type="text" name="remarks" maxlength="255" value="<?= htmlspecialchars($remarks) ?>">

        <button type="submit">Save detection</button>
    </form>

    <p class="link"><a href="detections.php">View detections</a> | <a href="operator_dashboard.php">Dashboard</a></p>
</div>
</body>
</html>
