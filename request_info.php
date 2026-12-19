<?php
require 'auth.php';
require 'layout.php';
require_role('operator');

$errors = [];
$success = '';
$reason = '';
$refer = 'LTO';
$selected = (int)($_GET['detection_id'] ?? 0);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $selected = (int)($_POST['detection_id'] ?? 0);
    $reason   = trim($_POST['reason'] ?? '');
    $refer    = $_POST['referred_to'] ?? 'LTO';

    if ($selected <= 0) {
        $errors[] = "Select a detection.";
    }
    if ($reason === '') {
        $errors[] = "Reason for the request is required.";
    }
    if (!in_array($refer, ['LTO', 'PNP'])) {
        $errors[] = "Choose LTO or PNP.";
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
            "INSERT INTO info_requests (detection_id, requester_id, reason, referred_to) VALUES (?, ?, ?, ?)"
        );
        $stmt->bind_param("iiss", $selected, $requester, $reason, $refer);
        $stmt->execute();
        $newId = $stmt->insert_id;
        $stmt->close();

        $success = "Request " . req_ref($newId) . " was sent to " . $refer . " Personnel.";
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
    "SELECT r.request_id, d.plate_number, r.reason, r.referred_to, r.status, r.requested_at
     FROM info_requests r
     JOIN plate_detections d ON r.detection_id = d.detection_id
     WHERE r.requester_id = ?
     ORDER BY r.requested_at DESC"
);
$stmt->bind_param("i", $uid);
$stmt->execute();
$myRequests = $stmt->get_result();

render_header('Owner-Info Requests', 'requests');
?>
<?php if ($success !== ''): ?>
    <div class="success"><?= htmlspecialchars($success) ?></div>
<?php endif; ?>

<div class="panel panel-narrow">
    <h3>Refer request to LTO/PNP</h3>
    <p>Owner information is only released by LTO or PNP officers.</p>

    <?php if (!empty($errors)): ?>
        <div class="error">
            <?php foreach ($errors as $e): ?><p><?= htmlspecialchars($e) ?></p><?php endforeach; ?>
        </div>
    <?php endif; ?>

    <form method="POST" action="request_info.php">
        <label for="detection_id">Detection</label>
        <select id="detection_id" name="detection_id" required>
            <option value="">-- Select a detection --</option>
            <?php while ($d = $detections->fetch_assoc()): ?>
                <option value="<?= $d['detection_id'] ?>" <?= $selected === (int)$d['detection_id'] ? 'selected' : '' ?>>
                    #<?= $d['detection_id'] ?> | <?= htmlspecialchars($d['plate_number']) ?> |
                    <?= htmlspecialchars($d['camera_location']) ?> | <?= htmlspecialchars($d['detected_at']) ?>
                </option>
            <?php endwhile; ?>
        </select>

        <span class="label">Refer to</span>
        <div class="segmented">
            <input type="radio" id="ref-lto" name="referred_to" value="LTO" <?= $refer === 'LTO' ? 'checked' : '' ?>><label for="ref-lto">LTO Personnel</label>
            <input type="radio" id="ref-pnp" name="referred_to" value="PNP" <?= $refer === 'PNP' ? 'checked' : '' ?>><label for="ref-pnp">PNP Personnel</label>
        </div>

        <label for="reason">Reason for request</label>
        <textarea id="reason" name="reason" maxlength="255" required><?= htmlspecialchars($reason) ?></textarea>

        <div class="form-actions">
            <button type="submit">Send referral</button>
            <a class="btn btn-secondary" href="operator_dashboard.php">Cancel</a>
        </div>
    </form>
</div>

<div class="panel">
    <h3>My requests</h3>
    <div class="table-wrap">
    <table>
        <thead>
            <tr><th>Reference</th><th>Plate</th><th>Reason</th><th>Referred to</th><th>Status</th><th>Requested at</th></tr>
        </thead>
        <tbody>
        <?php if ($myRequests->num_rows === 0): ?>
            <tr><td colspan="6" class="empty">No requests yet.</td></tr>
        <?php else: ?>
            <?php while ($r = $myRequests->fetch_assoc()): ?>
                <tr>
                    <td class="strong"><?= req_ref($r['request_id']) ?></td>
                    <td class="strong"><?= htmlspecialchars($r['plate_number']) ?></td>
                    <td><?= htmlspecialchars($r['reason']) ?></td>
                    <td><span class="badge <?= $r['status'] ?>"><?= ucfirst($r['status']) ?></span></td>
                    <td><?= htmlspecialchars($r['requested_at']) ?></td>
                </tr>
            <?php endwhile; ?>
        <?php endif; ?>
        </tbody>
    </table>
    </div>
</div>
<?php render_footer(); ?>
