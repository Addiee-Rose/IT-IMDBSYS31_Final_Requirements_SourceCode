<?php
require 'auth.php';
require_role('operator');

// Only accept POST (a link click alone can never delete data)
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header("Location: detections.php");
    exit;
}

$id = (int)($_POST['detection_id'] ?? 0);

// 1. Block deletion if an owner-info request already uses this detection
$stmt = $conn->prepare("SELECT COUNT(*) AS total FROM info_requests WHERE detection_id = ?");
$stmt->bind_param("i", $id);
$stmt->execute();
$count = $stmt->get_result()->fetch_assoc()['total'];
$stmt->close();

if ($count > 0) {
    header("Location: detections.php?error=linked");
    exit;
}

// 2. Delete the record
$stmt = $conn->prepare("DELETE FROM plate_detections WHERE detection_id = ?");
$stmt->bind_param("i", $id);
$stmt->execute();
$stmt->close();

header("Location: detections.php?deleted=1");
exit;
