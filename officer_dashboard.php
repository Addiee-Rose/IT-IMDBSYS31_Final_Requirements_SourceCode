<?php
require 'auth.php';
require 'layout.php';
require_role('officer');

$agency = $_SESSION['agency'];

// One-time messages set by process_request.php
$flash_ok  = $_SESSION['flash_ok'] ?? '';
$flash_err = $_SESSION['flash_err'] ?? '';
unset($_SESSION['flash_ok'], $_SESSION['flash_err']);

// Pending requests referred to THIS officer's agency
$stmt = $conn->prepare(
    "SELECT r.request_id, r.reason, r.requested_at, d.plate_number
     FROM info_requests r
     JOIN plate_detections d ON r.detection_id = d.detection_id
     WHERE r.status = 'pending' AND r.referred_to = ?
     ORDER BY r.requested_at DESC"
);
$stmt->bind_param("s", $agency);
$stmt->execute();
$requests = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$stmt->close();

render_header(officer_view_label(), 'requests');
?>
<?php if ($flash_ok !== ''): ?><div class="success"><?= h($flash_ok) ?></div><?php endif; ?>
<?php if ($flash_err !== ''): ?><div class="error"><p><?= h($flash_err) ?></p></div><?php endif; ?>

<?php if (count($requests) === 0): ?>
    <?php state_panel(
        'bell', 'No new requests',
        'There are no pending requests for ' . $agency . ' Personnel.',
        '<a class="btn btn-secondary" href="officer_dashboard.php">Back to ' . h(officer_view_label()) . '</a>'
        . '<button type="button" data-open="exitDialog">Exit system</button>'
    ); ?>
<?php else: ?>
    <div class="title-row">
        <h2>Requests</h2>
        <span class="badge pending"><?= count($requests) ?> new</span>
    </div>

    <?php foreach ($requests as $i => $r): ?>
        <div class="req-card">
            <div class="req-ico"><?= icon('bell') ?></div>
            <div class="req-body">
                <b><?= h($r['plate_number']) ?></b>
                <small>Referred by CCTV Control Room Operator &middot; <?= date('H:i', strtotime($r['requested_at'])) ?> &middot; <?= req_ref($r['request_id']) ?></small>
                <small>Owner information needed &middot; <?= h(lcfirst($r['reason'])) ?></small>
            </div>
            <span class="badge pending">New</span>
            <a class="btn <?= $i > 0 ? 'btn-secondary' : '' ?>" href="officer_search.php?request_id=<?= $r['request_id'] ?>">Open request</a>
        </div>
    <?php endforeach; ?>
<?php endif; ?>
<?php render_footer(); ?>
