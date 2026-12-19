<?php
require 'auth.php';
require 'layout.php';
require_role('officer');

$agency     = $_SESSION['agency'];
$request_id = (int)($_GET['request_id'] ?? 0);
$req = null;

// 1. If a request was opened, load it and check authorization
if ($request_id > 0) {
    $stmt = $conn->prepare(
        "SELECT r.request_id, r.status, r.reason, r.requested_at, r.referred_to, d.plate_number
         FROM info_requests r
         JOIN plate_detections d ON r.detection_id = d.detection_id
         WHERE r.request_id = ?"
    );
    $stmt->bind_param("i", $request_id);
    $stmt->execute();
    $req = $stmt->get_result()->fetch_assoc();
    $stmt->close();

    if (!$req) {
        header("Location: officer_dashboard.php");
        exit;
    }
    if ($req['referred_to'] !== $agency) {              // not this agency's request
        header("Location: officer_denied.php?request_id=" . $request_id);
        exit;
    }
    if ($req['status'] === 'approved') {                // already released
        header("Location: owner_record.php?request_id=" . $request_id);
        exit;
    }
}

// 2. Plate to search (pre-filled from the request until the officer searches)
$searched = isset($_GET['plate']);
$plate    = strtoupper(trim($_GET['plate'] ?? ''));
if (!$searched && $req) {
    $plate = $req['plate_number'];
}

// 3. Search plate readings (spaces ignored)
$reads = [];
if ($searched && $plate !== '') {
    $norm = str_replace(' ', '', $plate);
    $stmt = $conn->prepare(
        "SELECT detection_id, plate_number, camera_location, detected_at, lighting, remarks
         FROM plate_detections
         WHERE REPLACE(plate_number, ' ', '') = ?
         ORDER BY detected_at DESC"
    );
    $stmt->bind_param("s", $norm);
    $stmt->execute();
    $reads = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    $stmt->close();
}

// Owner info can only be requested for the plate named in the opened request
$canRequest = $req && count($reads) > 0
    && str_replace(' ', '', strtoupper($req['plate_number'])) === str_replace(' ', '', $plate);

$home = officer_view_label();
$backQ = $req ? '?request_id=' . $request_id : '';
$title = ($searched && count($reads) > 0) ? 'Plate Reads' : 'Search Plate Number';
$defaultReason = $req ? 'Verify registration of the vehicle in request ' . req_ref($req['request_id']) . '.' : '';

render_header($title, 'search');
?>
<?php if ($req): ?>
    <div class="banner">
        <?= icon('shield') ?>
        <div>
            <b>Request <?= req_ref($req['request_id']) ?></b>
            <small>Referred by CCTV Control Room Operator &middot; owner information requested for <?= h($req['plate_number']) ?>.</small>
        </div>
    </div>
<?php endif; ?>

<form method="GET" action="officer_search.php" class="search-row">
    <?php if ($req): ?><input type="hidden" name="request_id" value="<?= $request_id ?>"><?php endif; ?>
    <div class="search-input">
        <?= icon('search') ?>
        <input type="text" name="plate" value="<?= h($plate) ?>" placeholder="Enter plate number" maxlength="10" required>
    </div>
    <button type="submit">Search</button>
</form>

<?php if (!$searched): ?>
    <?php if ($req): ?>
        <div class="panel">
            <h3>Request details</h3>
            <div class="kv-grid">
                <div class="kv"><small>Request</small><b><?= req_ref($req['request_id']) ?></b></div>
                <div class="kv"><small>Plate number</small><b><?= h($req['plate_number']) ?></b></div>
                <div class="kv"><small>Received</small><b><?= h(substr($req['requested_at'], 0, 16)) ?></b></div>
                <div class="kv"><small>Reason from operator</small><b><?= h($req['reason']) ?></b></div>
            </div>
        </div>
    <?php endif; ?>

<?php elseif (count($reads) === 0): ?>
    <?php state_panel(
        'search', 'No record found.',
        'No plate record matches ' . $plate . '. Check the plate number or search again.',
        '<a class="btn" href="officer_dashboard.php">Back to ' . h($home) . '</a>'
    ); ?>

<?php else: ?>
    <div class="success">
        <b>Plate found: <?= h($reads[0]['plate_number']) ?></b><br>
        <?= count($reads) ?> plate reading<?= count($reads) > 1 ? 's' : '' ?> match this plate.
    </div>

    <div class="grid-wide">
        <div class="panel">
            <h3>Plate reads</h3>
            <div class="table-wrap">
            <table>
                <thead><tr><th>Time</th><th>Camera / location</th><th>Lighting</th><th>Remarks</th></tr></thead>
                <tbody>
                <?php foreach ($reads as $r): ?>
                    <tr>
                        <td class="strong"><?= h(substr($r['detected_at'], 0, 16)) ?></td>
                        <td><?= h($r['camera_location']) ?></td>
                        <td><span class="badge <?= $r['lighting'] ?>"><?= ucfirst($r['lighting']) ?></span></td>
                        <td><?= h($r['remarks'] ?? '') ?></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
            </div>
        </div>

        <div class="panel">
            <h3>Latest reading</h3>
            <div class="plate-big"><?= h($reads[0]['plate_number']) ?></div>
            <div class="kv"><small>Camera / location</small><b><?= h($reads[0]['camera_location']) ?></b></div>
            <div class="kv"><small>Detected at</small><b><?= h($reads[0]['detected_at']) ?></b></div>
            <span class="badge <?= $reads[0]['lighting'] ?>"><?= ucfirst($reads[0]['lighting']) ?></span>
        </div>
    </div>

    <?php if ($req && !$canRequest): ?>
        <div class="panel">
            <p>This is not the plate referred in <?= req_ref($req['request_id']) ?> (<?= h($req['plate_number']) ?>). Search that plate to request owner information.</p>
        </div>
    <?php elseif ($canRequest): ?>
        <div class="panel owner-ask">
            <h3>Owner information needed?</h3>
            <div class="btns">
                <a class="btn btn-secondary" href="officer_dashboard.php">No &ndash; back to <?= h($home) ?></a>
                <button type="button" data-open="reasonDialog">Yes &ndash; request owner information</button>
            </div>
        </div>

        <!-- Enter stated reason for access -->
        <dialog id="reasonDialog">
            <h3>Enter stated reason for access</h3>
            <p>Owner information is restricted. Your reason is validated and recorded in the audit log.</p>
            <p>Authorization <span class="pill-auth"><?= h($agency) ?> Personnel &middot; Level 2</span></p>
            <form method="POST" action="process_request.php">
                <input type="hidden" name="request_id" value="<?= $request_id ?>">
                <input type="hidden" name="plate" value="<?= h($plate) ?>">
                <label for="reason">Stated reason for access</label>
                <textarea id="reason" name="reason" maxlength="255" required><?= h($_GET['reason'] ?? $defaultReason) ?></textarea>
                <div class="dialog-actions">
                    <button type="button" class="btn btn-secondary" data-close>Cancel</button>
                    <button type="submit">Submit reason</button>
                </div>
            </form>
        </dialog>

        <!-- Reason rejected: try again? -->
        <dialog id="invalidDialog">
            <h3>Reason could not be validated</h3>
            <p>Authorization or the stated reason was not valid.</p>
            <div class="error"><b>Authorized valid reason? No</b><br>Try again with a valid reason (at least 15 characters), or cancel the request.</div>
            <p><b>Try again?</b></p>
            <div class="dialog-actions">
                <a class="btn btn-secondary" href="officer_denied.php?request_id=<?= $request_id ?>">No</a>
                <button type="button" onclick="document.getElementById('invalidDialog').close();document.getElementById('reasonDialog').showModal();">Yes, try again</button>
            </div>
        </dialog>

        <?php if (isset($_GET['reason_error'])): ?>
            <script>document.getElementById('invalidDialog').showModal();</script>
        <?php endif; ?>
    <?php endif; ?>
<?php endif; ?>
<?php render_footer(); ?>
