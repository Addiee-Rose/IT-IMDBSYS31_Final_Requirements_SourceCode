<?php
require 'auth.php';
require 'layout.php';
require_role('officer');

$agency = $_SESSION['agency'];
$rid    = (int)($_GET['request_id'] ?? 0);

// Released request + owner record + the audit entry written by the transaction
$stmt = $conn->prepare(
    "SELECT r.request_id, d.plate_number,
            v.owner_name, v.contact_no, v.owner_address, v.vehicle_make_model, v.registration_status,
            a.action, a.reason AS stated_reason, a.logged_at, u.full_name AS officer_name
     FROM info_requests r
     JOIN plate_detections d ON r.detection_id = d.detection_id
     JOIN vehicle_records v ON v.plate_number = d.plate_number
     JOIN audit_logs a ON a.request_id = r.request_id
     JOIN users u ON a.officer_id = u.user_id
     WHERE r.request_id = ? AND r.status = 'approved' AND r.referred_to = ?
     ORDER BY a.log_id DESC LIMIT 1"
);
$stmt->bind_param("is", $rid, $agency);
$stmt->execute();
$o = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$o) {
    header("Location: officer_dashboard.php");
    exit;
}

render_header('Owner Record', 'requests');
?>
<div class="grid-owner">
    <div class="panel">
        <h3>Registered Owner</h3>
        <div class="owner-row">
            <div class="avatar"><?= icon('user') ?></div>
            <div class="kv-grid two">
                <div class="kv"><small>Registered owner</small><b><?= h($o['owner_name']) ?></b></div>
                <div class="kv"><small>Contact no.</small><b><?= h($o['contact_no']) ?></b></div>
                <div class="kv"><small>Address</small><b><?= h($o['owner_address']) ?></b></div>
                <div class="kv"><small>Plate number</small><b><?= h($o['plate_number']) ?></b></div>
                <div class="kv"><small>Vehicle</small><b><?= h($o['vehicle_make_model']) ?></b></div>
                <div class="kv"><small>Registration</small>
                    <span class="badge <?= $o['registration_status'] === 'registered' ? 'approved' : 'rejected' ?>">
                        <?= $o['registration_status'] === 'registered' ? 'Valid' : 'Expired' ?>
                    </span>
                </div>
            </div>
        </div>
    </div>

    <div class="panel">
        <h3>Audit log entry</h3>
        <div class="success">Audit log entry written</div>
        <div class="kv"><small>Who</small><b><?= h($o['officer_name']) ?></b></div>
        <div class="kv"><small>What</small><b><?= h($o['action']) ?> &middot; <?= h($o['plate_number']) ?></b></div>
        <div class="kv"><small>When</small><b><?= h(substr($o['logged_at'], 0, 16)) ?></b></div>
        <div class="kv"><small>Reason</small><b><?= h($o['stated_reason']) ?></b></div>
    </div>
</div>

<div class="panel" style="margin-top:20px">
    <h3>Use owner information for</h3>
    <div class="chips"><span class="chip">Registration</span><span class="chip">Verification</span><span class="chip">Coordination</span></div>
    <div class="form-actions" style="justify-content:flex-end">
        <a class="btn" href="officer_dashboard.php">Done &ndash; back to <?= h(officer_view_label()) ?></a>
    </div>
</div>
<?php render_footer(); ?>
