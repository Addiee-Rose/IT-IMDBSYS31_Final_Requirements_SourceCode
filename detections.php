<?php
require 'auth.php';
require_role('operator');

// Retrieve all detections, joined with the operator's name
$sql = "SELECT d.detection_id, d.plate_number, d.camera_location, d.detected_at,
               d.lighting, d.remarks, u.full_name
        FROM plate_detections d
        JOIN users u ON d.operator_id = u.user_id
        ORDER BY d.detected_at DESC";
$result = $conn->query($sql);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Detections | LANTA(W)N</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
<div class="card wide">
    <h1>LANTA(W)N</h1>
    <h2>Plate Detections</h2>

    <?php if (isset($_GET['added'])): ?>
        <div class="success">Detection saved.</div>
    <?php elseif (isset($_GET['updated'])): ?>
        <div class="success">Detection updated.</div>
    <?php elseif (isset($_GET['deleted'])): ?>
        <div class="success">Detection deleted.</div>
    <?php elseif (isset($_GET['error']) && $_GET['error'] === 'linked'): ?>
        <div class="error"><p>Cannot delete: this detection already has an owner-info request.</p></div>
    <?php endif; ?>

    <p class="link"><a href="add_detection.php">+ Add detection</a> | <a href="operator_dashboard.php">Dashboard</a></p>

    <div class="table-wrap">
    <table>
        <thead>
            <tr>
                <th>ID</th>
                <th>Plate</th>
                <th>Camera location</th>
                <th>Detected at</th>
                <th>Lighting</th>
                <th>Remarks</th>
                <th>Logged by</th>
                <th>Actions</th>
            </tr>
        </thead>
        <tbody>
        <?php if ($result->num_rows === 0): ?>
            <tr><td colspan="8">No detections yet.</td></tr>
        <?php else: ?>
            <?php while ($row = $result->fetch_assoc()): ?>
                <tr>
                    <td><?= $row['detection_id'] ?></td>
                    <td><?= htmlspecialchars($row['plate_number']) ?></td>
                    <td><?= htmlspecialchars($row['camera_location']) ?></td>
                    <td><?= htmlspecialchars($row['detected_at']) ?></td>
                    <td><?= htmlspecialchars(ucfirst($row['lighting'])) ?></td>
                    <td><?= htmlspecialchars($row['remarks'] ?? '') ?></td>
                    <td><?= htmlspecialchars($row['full_name']) ?></td>
                    <td class="actions">
                        <a href="edit_detection.php?id=<?= $row['detection_id'] ?>">Edit</a>
                        <a href="request_info.php?detection_id=<?= $row['detection_id'] ?>">Request info</a>
                        <form method="POST" action="delete_detection.php"
                              onsubmit="return confirm('Delete this detection?');">
                            <input type="hidden" name="detection_id" value="<?= $row['detection_id'] ?>">
                            <button type="submit" class="btn-delete">Delete</button>
                        </form>
                    </td>
                </tr>
            <?php endwhile; ?>
        <?php endif; ?>
        </tbody>
    </table>
    </div>
</div>
</body>
</html>
