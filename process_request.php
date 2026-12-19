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
$reason     = trim($_POST['reason'] ?? '');
$plate_q    = $_POST['plate'] ?? '';
$officer_id = $_SESSION['user_id'];
$agency     = $_SESSION['agency'];

// Validate the stated reason (must be at least 15 characters)
if (strlen($reason) < 15) {
    header("Location: officer_search.php?request_id=$request_id&plate=" . urlencode($plate_q) . "&reason_error=1");
    exit;
}

try {
    // ---------- START OF TRANSACTION ----------
    $conn->begin_transaction();

    // Step 0: lock the request row and make sure it is still pending
    $stmt = $conn->prepare(
        "SELECT r.request_id, r.referred_to, d.plate_number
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
    // Tiered access: the request must be referred to this officer's agency
    if ($req['referred_to'] !== $agency) {
        throw new Exception("DENIED");
    }
    $plate = $req['plate_number'];

    // Step 1: mark the request as released (table 1: info_requests)
    $stmt = $conn->prepare(
        "UPDATE info_requests
         SET status = 'approved', reviewed_by = ?, reviewed_at = NOW()
         WHERE request_id = ?"
    );
    $stmt->bind_param("ii", $officer_id, $request_id);
    $stmt->execute();
    $stmt->close();

    // Step 2: write the audit log with the stated reason (table 2: audit_logs)
    $action = "Viewed owner record";
    $stmt = $conn->prepare(
        "INSERT INTO audit_logs (request_id, officer_id, plate_number, action, reason)
         VALUES (?, ?, ?, ?, ?)"
    );
    $stmt->bind_param("iisss", $request_id, $officer_id, $plate, $action, $reason);
    $stmt->execute();
    $stmt->close();

    // Step 3: the plate must exist in the vehicle records (table 3)
    $stmt = $conn->prepare("SELECT plate_number FROM vehicle_records WHERE plate_number = ?");
    $stmt->bind_param("s", $plate);
    $stmt->execute();
    $found = $stmt->get_result()->fetch_assoc();
    $stmt->close();

    if (!$found) {
        throw new Exception("No owner record found for plate $plate. Transaction rolled back.");
    }

    $conn->commit(); // everything succeeded: save all changes
    // ---------- END OF TRANSACTION ----------

    header("Location: owner_record.php?request_id=" . $request_id);
    exit;

} catch (Throwable $e) {
    $conn->rollback(); // something failed: undo ALL changes

    if ($e->getMessage() === "DENIED") {
        header("Location: officer_denied.php?request_id=" . $request_id);
        exit;
    }
    $_SESSION['flash_err'] = $e->getMessage();
    header("Location: officer_dashboard.php");
    exit;
}
