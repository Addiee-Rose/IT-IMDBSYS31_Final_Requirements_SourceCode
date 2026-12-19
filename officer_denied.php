<?php
require 'auth.php';
require 'layout.php';
require_role('officer');

$rid   = (int)($_GET['request_id'] ?? 0);
$plate = 'this plate';

$stmt = $conn->prepare(
    "SELECT d.plate_number FROM info_requests r
     JOIN plate_detections d ON r.detection_id = d.detection_id
     WHERE r.request_id = ?"
);
$stmt->bind_param("i", $rid);
$stmt->execute();
if ($row = $stmt->get_result()->fetch_assoc()) {
    $plate = $row['plate_number'];
}
$stmt->close();

render_header('Access Denied', 'requests');
state_panel(
    'lock', 'Access denied.',
    'You are not authorized to view the owner record for ' . $plate . '.',
    '<a class="btn" href="officer_dashboard.php">Back to ' . h(officer_view_label()) . '</a>'
);
render_footer();
