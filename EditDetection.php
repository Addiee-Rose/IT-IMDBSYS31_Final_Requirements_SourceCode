<?php
require 'auth.php';
require_role('operator');

$errors = [];

// 1. Get the record's id (from the link on POST from the form)
$id = (int)($_GET['id'] ?? $_POST['detection_id'] ?? 0);

// 2. Load the existing record
$stmt = $conn->prepare("SELECT * FROM plate_detections WHERE detection_id = ?");
$stmt->bind_param("i", $id);
$stmt->execute();
$row = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$row) {
    die("Detection not found. <a href='detections.php'>Back</a>");
}

$plate    = $row['plate_number'];
$camera   = $row['camera_location'];
$detected = date('Y-m-d\TH:i', strtotime($row['detected_at'])); // format for datetime-local
$lighting = $row['lighting'];
$remarks  = $row['remarks'] ?? '';

// 3. Handle the update
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $plate    = strtoupper(trim($_POST['plate_number'] ?? ''));
    $camera   = trim($_POST['camera_location'] ?? '');
    $detected = $_POST['detected_at'] ?? '';
    $lighting = $_POST['lighting'] ?? '';
    $remarks  = trim($_POST['remarks'] ?? '');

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

    if (empty($errors)) {
        $detected_sql = date('Y-m-d H:i:s', strtotime($detected));

        $stmt = $conn->prepare(
            "UPDATE plate_detections
             SET plate_number = ?, camera_location = ?, detected_at = ?, lighting = ?, remarks = ?
             WHERE detection_id = ?"
        );
        $stmt->bind_param("sssssi", $plate, $camera, $detected_sql, $lighting, $remarks, $id);
        $stmt->execute();
        $stmt->close();

        header("Location: detections.php?updated=1");
        exit;
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Edit Detection | LANTA(W)N</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
<div class="card">
    <h1>LANTA(W)N</h1>
    <h2>Edit Detection #<?= $id ?></h2>

    <?php if (!empty($errors)): ?>
        <div class="error">
            <?php foreach ($errors as $e): ?>
                <p><?= htmlspecialchars($e) ?></p>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>

    <form method="POST" action="edit_detection.php">
        <input type="hidden" name="detection_id" value="<?= $id ?>">

        <label>Plate number</label>
        <input type="text" name="plate_number" maxlength="10" value="<?= htmlspecialchars($plate) ?>" required>

        <label>Camera location</label>
        <input type="text" name="camera_location" value="<?= htmlspecialchars($camera) ?>" required>

        <label>Date and time detected</label>
        <input type="datetime-local" name="detected_at" value="<?= htmlspecialchars($detected) ?>" required>

        <label>Lighting</label>
        <select name="lighting" required>
            <option value="day"   <?= $lighting === 'day'   ? 'selected' : '' ?>>Day</option>
            <option value="night" <?= $lighting === 'night' ? 'selected' : '' ?>>Night</option>
        </select>

        <label>Remarks (optional)</label>
        <input type="text" name="remarks" maxlength="255" value="<?= htmlspecialchars($remarks) ?>">

        <button type="submit">Update detection</button>
    </form>

    <p class="link"><a href="detections.php">Cancel</a></p>
</div>
</body>
</html>
