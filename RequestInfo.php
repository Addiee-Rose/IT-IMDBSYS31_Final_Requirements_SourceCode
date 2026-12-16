<?php
require 'auth.php';
require_role('operator');

$errors = [];
$success = '';
$reason = '';
$selected = (int)($_GET['detection_id'] ?? 0);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $selected = (int)($_POST['detection_id'] ?? 0);
    $reason   = trim($_POST['reason'] ?? '');

    if ($selected <= 0) {
        $errors[] = "Select a detection.";
    }
    if ($reason === '') {
        $errors[] = "Reason for the request is required.";
    }

    // Block a duplicate pending request for the same detection
    if (empty($errors)) {
        $stmt = $conn->prepare(
            "SELECT request_id FROM info_requests WHERE detection_id = ? AND status = 'pending'"
        );
        $stmt->bind_param("i", $selected);
        $stmt->execute();
        $stmt->store_result();
        if ($stmt->num_rows > 0) {
            $errors[] = "A pending request already exists for this detection.";
        }
        $stmt->close();
    }

    if (empty($errors)) {
        $requester = $_SESSION['user_id'];
        $stmt = $conn->prepare(
            "INSERT INTO info_requests (detection_id, requester_id, reason) VALUES (?, ?, ?)"
        );
        $stmt->bind_param("iis", $selected, $requester, $reason);
        $stmt->execute();
        $stmt->close();

        $success = "Request sent to the officers for review.";
        $reason = '';
        $selected = 0;
    }
}

// Detections for the dropdown
$detections = $conn->query(
    "SELECT detection_id, plate_number, camera_location, detected_at
     FROM plate_detections ORDER BY detected_at DESC"
);

// This operator's own requests (status only, no owner details)
$uid = $_SESSION['user_id'];
$stmt = $conn->prepare(
    "SELECT r.request_id, d.plate_number, r.reason, r.status, r.requested_at
     FROM info_requests r
     JOIN plate_detections d ON r.detection_id = d.detection_id
     WHERE r.requester_id = ?
     ORDER BY r.requested_at DESC"
);
$stmt->bind_param("i", $uid);
$stmt->execute();
$myRequests = $stmt->get_result();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Owner-Info Requests | LANTA(W)N</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
<div class="card wide">
    <h1>LANTA(W)N</h1>
    <h2>Owner-Info Request</h2>

    <?php if ($success !== ''): ?>
        <div class="success"><?= htmlspecialchars($success) ?></div>
    <?php endif; ?>
    <?php if (!empty($errors)): ?>
        <div class="error">
            <?php foreach ($errors as $e): ?><p><?= htmlspecialchars($e) ?></p><?php endforeach; ?>
        </div>
    <?php endif; ?>

    <form method="POST" action="request_info.php">
        <label>Detection</label>
        <select name="detection_id" required>
            <option value="">-- Select a detection --</option>
            <?php while ($d = $detections->fetch_assoc()): ?>
                <option value="<?= $d['detection_id'] ?>" <?= $selected === (int)$d['detection_id'] ? 'selected' : '' ?>>
                    #<?= $d['detection_id'] ?> | <?= htmlspecialchars($d['plate_number']) ?> |
                    <?= htmlspecialchars($d['camera_location']) ?> | <?= htmlspecialchars($d['detected_at']) ?>
                </option>
            <?php endwhile; ?>
        </select>

        <label>Reason for request (incident)</label>
        <input type="text" name="reason" maxlength="255" value="<?= htmlspecialchars($reason) ?>" required>

        <button type="submit">Send request</button>
    </form>

    <h3>My requests</h3>
    <div class="table-wrap">
    <table>
        <thead>
            <tr><th>ID</th><th>Plate</th><th>Reason</th><th>Status</th><th>Requested at</th></tr>
        </thead>
        <tbody>
        <?php if ($myRequests->num_rows === 0): ?>
            <tr><td colspan="5">No requests yet.</td></tr>
        <?php else: ?>
            <?php while ($r = $myRequests->fetch_assoc()): ?>
                <tr>
                    <td><?= $r['request_id'] ?></td>
                    <td><?= htmlspecialchars($r['plate_number']) ?></td>
                    <td><?= htmlspecialchars($r['reason']) ?></td>
                    <td><span class="badge <?= $r['status'] ?>"><?= ucfirst($r['status']) ?></span></td>
                    <td><?= htmlspecialchars($r['requested_at']) ?></td>
                </tr>
            <?php endwhile; ?>
        <?php endif; ?>
        </tbody>
    </table>
    </div>

    <p class="link"><a href="detections.php">Detections</a> | <a href="operator_dashboard.php">Dashboard</a></p>
</div>
</body>
</html>
