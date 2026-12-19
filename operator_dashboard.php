<?php
require 'auth.php';
require 'layout.php';
require_role('operator');

$uid = (int)$_SESSION['user_id'];

// Total detections logged
$total = $conn->query("SELECT COUNT(*) AS c FROM plate_detections")->fetch_assoc()['c'];

// This operator's requests, counted by status
$counts = ['pending' => 0, 'approved' => 0, 'rejected' => 0];
$stmt = $conn->prepare("SELECT status, COUNT(*) AS c FROM info_requests WHERE requester_id = ? GROUP BY status");
$stmt->bind_param("i", $uid);
$stmt->execute();
$res = $stmt->get_result();
while ($r = $res->fetch_assoc()) {
    $counts[$r['status']] = $r['c'];
}
$stmt->close();

// Latest 5 detections
$recent = $conn->query(
    "SELECT plate_number, camera_location, detected_at, lighting
     FROM plate_detections ORDER BY detected_at DESC LIMIT 5"
);

// Latest 5 requests by this operator
$stmt = $conn->prepare(
    "SELECT r.request_id, d.plate_number, r.status, r.requested_at
     FROM info_requests r
     JOIN plate_detections d ON r.detection_id = d.detection_id
     WHERE r.requester_id = ?
     ORDER BY r.requested_at DESC LIMIT 5"
);
$stmt->bind_param("i", $uid);
$stmt->execute();
$myReq = $stmt->get_result();

render_header('Operator Dashboard', 'dashboard');
?>
<div class="toolbar">
    <span class="pill-green"><?= (int)$total ?> detections logged</span>
    <div class="btns">
        <a class="btn btn-secondary" href="request_info.php">Request owner info</a>
        <a class="btn" href="add_detection.php">Add detection</a>
    </div>
</div>

<div class="stats">
    <div class="stat"><div class="num"><?= (int)$total ?></div><div class="lbl">Plate detections logged</div></div>
    <div class="stat"><div class="num"><?= (int)$counts['pending'] ?></div><div class="lbl">My pending requests</div></div>
    <div class="stat"><div class="num"><?= (int)$counts['approved'] ?></div><div class="lbl">My approved requests</div></div>
</div>

<div class="grid-2">
    <div class="panel">
        <h3>Recent detections</h3>
        <div class="feed-list">
        <?php if ($recent->num_rows === 0): ?>
            <div class="empty">No detections yet.</div>
        <?php else: ?>
            <?php while ($d = $recent->fetch_assoc()): ?>
                <div class="feed-item">
                    <div>
                        <b><?= htmlspecialchars($d['plate_number']) ?></b>
                        <small><?= htmlspecialchars($d['camera_location']) ?> &middot; <?= htmlspecialchars($d['detected_at']) ?></small>
                    </div>
                    <span class="badge <?= $d['lighting'] ?>"><?= ucfirst($d['lighting']) ?></span>
                </div>
            <?php endwhile; ?>
        <?php endif; ?>
        </div>
    </div>

    <div class="panel">
        <h3>My recent requests</h3>
        <div class="feed-list">
        <?php if ($myReq->num_rows === 0): ?>
            <div class="empty">No requests yet.</div>
        <?php else: ?>
            <?php while ($q = $myReq->fetch_assoc()): ?>
                <div class="feed-item">
                    <div>
                        <b><?= htmlspecialchars($q['plate_number']) ?></b>
                        <small><?= req_ref($q['request_id']) ?> &middot; <?= htmlspecialchars($q['requested_at']) ?></small>
                    </div>
                    <span class="badge <?= $q['status'] ?>"><?= ucfirst($q['status']) ?></span>
                </div>
            <?php endwhile; ?>
        <?php endif; ?>
        </div>
    </div>
</div>
<?php render_footer(); ?>
