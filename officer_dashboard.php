<?php
require 'auth.php';
require 'layout.php';
require_role('officer');

// One-time messages set by process_request.php
$flash_ok  = $_SESSION['flash_ok'] ?? '';
$flash_err = $_SESSION['flash_err'] ?? '';
unset($_SESSION['flash_ok'], $_SESSION['flash_err']);

// Counts by status for the stat cards
$counts = ['pending' => 0, 'approved' => 0, 'rejected' => 0];
$res = $conn->query("SELECT status, COUNT(*) AS c FROM info_requests GROUP BY status");
while ($r = $res->fetch_assoc()) {
    $counts[$r['status']] = $r['c'];
}

// 1. Pending requests
$pending = $conn->query(
    "SELECT r.request_id, r.reason, r.requested_at,
            d.plate_number, d.camera_location, u.full_name AS requester
     FROM info_requests r
     JOIN plate_detections d ON r.detection_id = d.detection_id
     JOIN users u ON r.requester_id = u.user_id
     WHERE r.status = 'pending'
     ORDER BY r.requested_at"
);

// 2. Reviewed requests (owner info shown only when approved)
$reviewed = $conn->query(
    "SELECT r.request_id, r.status, r.reviewed_at, d.plate_number, u.full_name AS requester,
            v.owner_name, v.owner_address, v.vehicle_make_model, v.registration_status
     FROM info_requests r
     JOIN plate_detections d ON r.detection_id = d.detection_id
     JOIN users u ON r.requester_id = u.user_id
     LEFT JOIN vehicle_records v ON v.plate_number = d.plate_number
     WHERE r.status <> 'pending'
     ORDER BY r.reviewed_at DESC"
);

// 3. Latest audit log entries
$logs = $conn->query(
    "SELECT a.log_id, a.request_id, a.plate_number, a.action, a.logged_at, u.full_name
     FROM audit_logs a
     JOIN users u ON a.officer_id = u.user_id
     ORDER BY a.logged_at DESC, a.log_id DESC
     LIMIT 10"
);

render_header('Officer Dashboard', 'pending');
?>
<?php if ($flash_ok !== ''): ?>
    <div class="success"><?= htmlspecialchars($flash_ok) ?></div>
<?php endif; ?>
<?php if ($flash_err !== ''): ?>
    <div class="error"><p><?= htmlspecialchars($flash_err) ?></p></div>
<?php endif; ?>

<div class="stats">
    <div class="stat"><div class="num"><?= (int)$counts['pending'] ?></div><div class="lbl">Pending requests</div></div>
    <div class="stat"><div class="num"><?= (int)$counts['approved'] ?></div><div class="lbl">Approved</div></div>
    <div class="stat"><div class="num"><?= (int)$counts['rejected'] ?></div><div class="lbl">Rejected</div></div>
</div>

<section id="pending" class="panel">
    <h3>Pending requests</h3>
    <div class="table-wrap">
    <table>
        <thead>
            <tr><th>Reference</th><th>Plate</th><th>Camera</th><th>Requested by</th><th>Reason</th><th>Requested at</th><th>Decision</th></tr>
        </thead>
        <tbody>
        <?php if ($pending->num_rows === 0): ?>
            <tr><td colspan="7" class="empty">No pending requests.</td></tr>
        <?php else: ?>
            <?php while ($p = $pending->fetch_assoc()): ?>
                <tr>
                    <td class="strong"><?= req_ref($p['request_id']) ?></td>
                    <td class="strong"><?= htmlspecialchars($p['plate_number']) ?></td>
                    <td><?= htmlspecialchars($p['camera_location']) ?></td>
                    <td><?= htmlspecialchars($p['requester']) ?></td>
                    <td><?= htmlspecialchars($p['reason']) ?></td>
                    <td><?= htmlspecialchars($p['requested_at']) ?></td>
                    <td class="actions">
                        <form class="inline" method="POST" action="process_request.php">
                            <input type="hidden" name="request_id" value="<?= $p['request_id'] ?>">
                            <button type="submit" name="decision" value="approve" class="btn btn-sm btn-success">Approve</button>
                            <button type="submit" name="decision" value="reject" class="btn btn-sm btn-danger">Reject</button>
                        </form>
                    </td>
                </tr>
            <?php endwhile; ?>
        <?php endif; ?>
        </tbody>
    </table>
    </div>
</section>

<section id="reviewed" class="panel">
    <h3>Reviewed requests</h3>
    <div class="table-wrap">
    <table>
        <thead>
            <tr><th>Reference</th><th>Plate</th><th>Requested by</th><th>Status</th><th>Owner information</th><th>Reviewed at</th></tr>
        </thead>
        <tbody>
        <?php if ($reviewed->num_rows === 0): ?>
            <tr><td colspan="6" class="empty">No reviewed requests yet.</td></tr>
        <?php else: ?>
            <?php while ($r = $reviewed->fetch_assoc()): ?>
                <tr>
                    <td class="strong"><?= req_ref($r['request_id']) ?></td>
                    <td class="strong"><?= htmlspecialchars($r['plate_number']) ?></td>
                    <td><?= htmlspecialchars($r['requester']) ?></td>
                    <td><span class="badge <?= $r['status'] ?>"><?= ucfirst($r['status']) ?></span></td>
                    <td>
                        <?php if ($r['status'] === 'approved' && $r['owner_name']): ?>
                            <b style="color:var(--navy-900)"><?= htmlspecialchars($r['owner_name']) ?></b><br>
                            <?= htmlspecialchars($r['owner_address']) ?><br>
                            <?= htmlspecialchars($r['vehicle_make_model']) ?>
                            (<?= htmlspecialchars($r['registration_status']) ?>)
                        <?php else: ?>
                            &mdash;
                        <?php endif; ?>
                    </td>
                    <td><?= htmlspecialchars($r['reviewed_at']) ?></td>
                </tr>
            <?php endwhile; ?>
        <?php endif; ?>
        </tbody>
    </table>
    </div>
</section>

<section id="audit" class="panel">
    <h3>Audit log (latest 10)</h3>
    <div class="table-wrap">
    <table>
        <thead>
            <tr><th>Log</th><th>Reference</th><th>Plate</th><th>Action</th><th>Officer</th><th>Time</th></tr>
        </thead>
        <tbody>
        <?php if ($logs->num_rows === 0): ?>
            <tr><td colspan="6" class="empty">No audit entries yet.</td></tr>
        <?php else: ?>
            <?php while ($l = $logs->fetch_assoc()): ?>
                <tr>
                    <td><?= $l['log_id'] ?></td>
                    <td class="strong"><?= req_ref($l['request_id']) ?></td>
                    <td class="strong"><?= htmlspecialchars($l['plate_number']) ?></td>
                    <td><?= htmlspecialchars($l['action']) ?></td>
                    <td><?= htmlspecialchars($l['full_name']) ?></td>
                    <td><?= htmlspecialchars($l['logged_at']) ?></td>
                </tr>
            <?php endwhile; ?>
        <?php endif; ?>
        </tbody>
    </table>
    </div>
</section>
<?php render_footer(); ?>
