<?php
require 'auth.php';
require 'layout.php';
require_role('officer');

$logs = $conn->query(
    "SELECT a.log_id, a.request_id, a.plate_number, a.action, a.reason, a.logged_at, u.full_name, u.agency
     FROM audit_logs a
     JOIN users u ON a.officer_id = u.user_id
     ORDER BY a.logged_at DESC, a.log_id DESC
     LIMIT 25"
);

render_header('Audit Log', 'audit');
?>
<div class="panel">
    <h3>Latest owner-record access (25)</h3>
    <div class="table-wrap">
    <table>
        <thead>
            <tr><th>Log</th><th>Reference</th><th>Plate</th><th>Action</th><th>Officer</th><th>Stated reason</th><th>Time</th></tr>
        </thead>
        <tbody>
        <?php if ($logs->num_rows === 0): ?>
            <tr><td colspan="7" class="empty">No audit entries yet.</td></tr>
        <?php else: ?>
            <?php while ($l = $logs->fetch_assoc()): ?>
                <tr>
                    <td><?= $l['log_id'] ?></td>
                    <td class="strong"><?= req_ref($l['request_id']) ?></td>
                    <td class="strong"><?= h($l['plate_number']) ?></td>
                    <td><?= h($l['action']) ?></td>
                    <td><?= h($l['full_name']) ?> (<?= h($l['agency']) ?>)</td>
                    <td><?= h($l['reason']) ?></td>
                    <td><?= h(substr($l['logged_at'], 0, 16)) ?></td>
                </tr>
            <?php endwhile; ?>
        <?php endif; ?>
        </tbody>
    </table>
    </div>
</div>
<?php render_footer(); ?>
