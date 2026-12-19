<?php
require 'auth.php';
require_role('officer');

// Make MySQL errors throw exceptions so the catch block can ROLLBACK
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header("Location: officer_dashboard.php");
    exit;
}

$request_id = (int)($_POST['request_id'] ?? 0);
$decision   = $_POST['decision'] ?? '';
$officer_id = $_SESSION['user_id'];

if (!in_array($decision, ['approve', 'reject'])) {
    $_SESSION['flash_err'] = "Invalid action.";
    header("Location: officer_dashboard.php");
    exit;
}

$status = $decision === 'approve' ? 'approved' : 'rejected';

try {
    // ---------- START OF TRANSACTION ----------
    $conn->begin_transaction();

    // Step 0: lock the request row and make sure it is still pending
    $stmt = $conn->prepare(
        "SELECT r.request_id, d.plate_number
         FROM info_requests r
         JOIN plate_detections d ON r.detection_id = d.detection_id
         WHERE r.request_id = ? AND r.status = 'pending'
         FOR UPDATE"
    );
    $stmt->bind_param("i", $request_id);
    $stmt->execute();
    $req = $stmt->get_result()->fetch_assoc();
    $stmt->close();

    if (!$req) {
        throw new Exception("Request not found or already processed.");
    }
    $plate = $req['plate_number'];

    // Step 1: update the request (table 1: info_requests)
    $stmt = $conn->prepare(
        "UPDATE info_requests
         SET status = ?, reviewed_by = ?, reviewed_at = NOW()
         WHERE request_id = ?"
    );
    $stmt->bind_param("sii", $status, $officer_id, $request_id);
    $stmt->execute();
    $stmt->close();

    // Step 2: write the audit log (table 2: audit_logs)
    $action = $decision === 'approve' ? 'APPROVED - owner info released' : 'REJECTED';
    $stmt = $conn->prepare(
        "INSERT INTO audit_logs (request_id, officer_id, plate_number, action)
         VALUES (?, ?, ?, ?)"
    );
    $stmt->bind_param("iiss", $request_id, $officer_id, $plate, $action);
    $stmt->execute();
    $stmt->close();

    // Step 3 (approve only): the plate must exist in the vehicle records (table 3)
    if ($decision === 'approve') {
        $stmt = $conn->prepare("SELECT plate_number FROM vehicle_records WHERE plate_number = ?");
        $stmt->bind_param("s", $plate);
        $stmt->execute();
        $found = $stmt->get_result()->fetch_assoc();
        $stmt->close();

        if (!$found) {
            throw new Exception("No vehicle record found for plate $plate. Transaction rolled back.");
        }
    }

    $conn->commit(); // everything succeeded: save all changes
    // ---------- END OF TRANSACTION ----------

    $_SESSION['flash_ok'] = "Request REQ-" . str_pad($request_id, 4, '0', STR_PAD_LEFT) . " " . $status . ".";
} catch (Throwable $e) {
    $conn->rollback(); // something failed: undo ALL changes
    $_SESSION['flash_err'] = $e->getMessage();
}

header("Location: officer_dashboard.php");
exit;
