<?php
require 'auth.php';
require 'layout.php';
require_role('officer');
require_agency('PNP');   // watch-list is PNP only

$errors = [];
$plate = $reason = '';
$status = 'active';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $plate  = strtoupper(trim($_POST['plate_number'] ?? ''));
    $reason = trim($_POST['reason'] ?? '');
    $status = $_POST['status'] ?? 'active';

    if (!preg_match('/^[A-Z0-9 -]{5,10}$/', $plate)) {
        $errors[] = "Plate number must be 5-10 letters/numbers (e.g., ABC 1234).";
    }
    if ($reason === '') {
        $errors[] = "Reason is required.";
    }
    if (!in_array($status, ['active', 'inactive'])) {
        $errors[] = "Select a status.";
    }

    if (empty($errors)) {
        $by = $_SESSION['user_id'];
        $stmt = $conn->prepare(
            "INSERT INTO watchlist (plate_number, reason, status, added_at, added_by)
             VALUES (?, ?, ?, CURDATE(), ?)"
        );
        $stmt->bind_param("sssi", $plate, $reason, $status, $by);
        $stmt->execute();
        $stmt->close();
        header("Location: watchlist.php?saved=1");
        exit;
    }
}

$list = $conn->query("SELECT plate_number, reason, status, added_at FROM watchlist ORDER BY added_at DESC, watch_id DESC");

render_header('Watch-list Entries', 'watchlist');
?>
<?php if (isset($_GET['saved'])): ?><div class="success">Watch-list entry saved.</div><?php endif; ?>

<div class="grid-wide">
    <div class="panel">
        <h3>Watch-list</h3>
        <div class="table-wrap">
        <table>
            <thead><tr><th>Plate</th><th>Reason</th><th>Status</th><th>Added</th></tr></thead>
            <tbody>
            <?php if ($list->num_rows === 0): ?>
                <tr><td colspan="4" class="empty">No watch-list entries yet.</td></tr>
            <?php else: ?>
                <?php while ($w = $list->fetch_assoc()): ?>
                    <tr>
                        <td class="strong"><?= h($w['plate_number']) ?></td>
                        <td><?= h($w['reason']) ?></td>
                        <td><span class="badge <?= $w['status'] === 'active' ? 'approved' : '' ?>"><?= ucfirst($w['status']) ?></span></td>
                        <td><?= h($w['added_at']) ?></td>
                    </tr>
                <?php endwhile; ?>
            <?php endif; ?>
            </tbody>
        </table>
        </div>
    </div>

    <div class="panel">
        <h3>Add watch-list entry</h3>
        <?php if (!empty($errors)): ?>
            <div class="error"><?php foreach ($errors as $e): ?><p><?= h($e) ?></p><?php endforeach; ?></div>
        <?php endif; ?>
        <form method="POST" action="watchlist.php">
            <label for="plate_number">Plate number</label>
            <input type="text" id="plate_number" name="plate_number" maxlength="10" value="<?= h($plate) ?>" required>

            <label for="reason">Reason</label>
            <input type="text" id="reason" name="reason" maxlength="150" value="<?= h($reason) ?>" required>

            <span class="label">Status</span>
            <div class="segmented">
                <input type="radio" id="st-active" name="status" value="active" <?= $status === 'active' ? 'checked' : '' ?>><label for="st-active">Active</label>
                <input type="radio" id="st-inactive" name="status" value="inactive" <?= $status === 'inactive' ? 'checked' : '' ?>><label for="st-inactive">Inactive</label>
            </div>

            <div class="form-actions">
                <button type="submit">Save entry</button>
                <a class="btn btn-secondary" href="officer_dashboard.php">Back to PNP View</a>
            </div>
        </form>
    </div>
</div>
<?php render_footer(); ?>
