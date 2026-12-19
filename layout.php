<?php
// layout.php - shared page pieces: icons, logo, role cards, and the app shell
// (navy sidebar + top bar) used by every logged-in page.
//
// Usage on a page:
//   require 'auth.php'; require 'layout.php';
//   require_role('operator');
//   render_header('Page title', 'nav_key');
//   ... page content ...
//   render_footer();

function h($s) { return htmlspecialchars((string)$s); }

function icon($name) {
    $paths = [
        'monitor' => '<rect x="3" y="4" width="18" height="12" rx="2"/><path d="M8 20h8M12 16v4"/>',
        'list'    => '<path d="M8 6h13M8 12h13M8 18h13M3 6h.01M3 12h.01M3 18h.01"/>',
        'plus'    => '<circle cx="12" cy="12" r="9"/><path d="M12 8v8M8 12h8"/>',
        'send'    => '<path d="M22 2 11 13M22 2l-7 20-4-9-9-4 20-7z"/>',
        'check'   => '<path d="M20 6 9 17l-5-5"/>',
        'shield'  => '<path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/>',
        'logout'  => '<path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4M16 17l5-5-5-5M21 12H9"/>',
        'user'    => '<circle cx="12" cy="8" r="4"/><path d="M4 21v-1a6 6 0 0 1 6-6h4a6 6 0 0 1 6 6v1"/>',
        'bell'    => '<path d="M18 8a6 6 0 0 0-12 0c0 7-3 9-3 9h18s-3-2-3-9M13.7 21a2 2 0 0 1-3.4 0"/>',
        'search'  => '<circle cx="11" cy="11" r="7"/><path d="m21 21-4.3-4.3"/>',
        'flag'    => '<path d="M5 22V4M5 4h13l-2 4 2 4H5"/>',
        'lock'    => '<rect x="4" y="11" width="16" height="10" rx="2"/><path d="M8 11V7a4 4 0 0 1 8 0v4"/>',
        'id'      => '<rect x="3" y="5" width="18" height="14" rx="2"/><circle cx="9" cy="11" r="2"/><path d="M14 10h4M14 14h4M6 16c.6-1.5 2-2 3-2s2.4.5 3 2"/>',
    ];
    return '<svg class="icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" '
         . 'stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">' . ($paths[$name] ?? '') . '</svg>';
}

function logo_mark() {
    return '<svg class="logo-mark" viewBox="0 0 48 48" aria-hidden="true">'
         . '<rect width="48" height="48" rx="12" fill="#183B66"/>'
         . '<path d="M6 24C10.5 16.5 16.5 12.5 24 12.5S37.5 16.5 42 24C37.5 31.5 31.5 35.5 24 35.5S10.5 31.5 6 24Z" '
         . 'fill="none" stroke="#F5A524" stroke-width="3" stroke-linejoin="round"/>'
         . '<circle cx="24" cy="24" r="7" fill="#F5A524"/>'
         . '<rect x="26" y="20.5" width="3.2" height="3.2" rx="1" fill="#FFFFFF"/></svg>';
}

function wordmark() {
    return '<span class="wordmark">LANTA<span>(W)</span>N</span>';
}

// Reference number shown to users, e.g. REQ-0007
function req_ref($id) {
    return 'REQ-' . str_pad((int)$id, 4, '0', STR_PAD_LEFT);
}

// Role cards: operator, LTO personnel, PNP personnel.
// In the database, LTO and PNP are both role 'officer' with an agency.
function role_map($choice) {
    $map = [
        'operator' => ['operator', null],
        'lto'      => ['officer', 'LTO'],
        'pnp'      => ['officer', 'PNP'],
    ];
    return $map[$choice] ?? null;
}

function role_cards($selected = '') {
    $roles = [
        'operator' => ['CCTV Control Room Operator', 'monitor'],
        'lto'      => ['LTO Personnel', 'id'],
        'pnp'      => ['PNP Personnel', 'shield'],
    ];
    echo '<div class="role-grid">';
    foreach ($roles as $value => $r) {
        $id = 'role-' . $value;
        $checked = $selected === $value ? ' checked' : '';
        echo '<input type="radio" name="role" id="' . $id . '" value="' . $value . '" required' . $checked . '>';
        echo '<label class="role-card" for="' . $id . '"><span class="role-ico">' . icon($r[1])
           . '</span><span>' . $r[0] . '</span></label>';
    }
    echo '</div>';
}

// "LTO View" / "PNP View"
function officer_view_label() {
    return ($_SESSION['agency'] ?? 'LTO') . ' View';
}

// Centered message panel (empty states, access denied, no record found)
function state_panel($iconName, $title, $text, $buttonsHtml = '') {
    echo '<div class="panel"><div class="state"><div class="state-ico">' . icon($iconName) . '</div>'
       . '<h3>' . h($title) . '</h3><p>' . h($text) . '</p>'
       . '<div class="state-actions">' . $buttonsHtml . '</div></div></div>';
}

function render_header($title, $active = '') {
    $role   = $_SESSION['role'] ?? '';
    $name   = $_SESSION['full_name'] ?? '';
    $agency = $_SESSION['agency'] ?? 'LTO';

    if ($role === 'operator') {
        $roleLabel = 'CCTV Control Room Operator';
        $account   = 'Operator account';
        $items = [
            ['dashboard',  'operator_dashboard.php', 'Dashboard',      'monitor'],
            ['detections', 'detections.php',         'Detections',     'list'],
            ['add',        'add_detection.php',      'Add Detection',  'plus'],
            ['requests',   'request_info.php',       'Owner Requests', 'send'],
        ];
        $exitLabel = 'Log out';
    } else {
        $roleLabel = $agency . ' Personnel';
        $account   = 'Level 2 access';
        $items = [
            ['requests', 'officer_dashboard.php', 'Requests',     'bell'],
            ['search',   'officer_search.php',    'Plate Search', 'search'],
        ];
        if ($agency === 'PNP') {
            $items[] = ['watchlist', 'watchlist.php', 'Watch-list', 'flag'];
        }
        $items[] = ['audit', 'audit_log.php', 'Audit Log', 'list'];
        $exitLabel = 'Exit system';
    }
    ?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= h($title) ?> | LANTA(W)N</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
<div class="app">
    <aside class="sidebar">
        <div class="side-brand"><?= logo_mark() ?><?= wordmark() ?></div>
        <nav class="nav">
            <?php foreach ($items as $it): ?>
                <a href="<?= $it[1] ?>" class="<?= $active === $it[0] ? 'active' : '' ?>">
                    <?= icon($it[3]) ?><span><?= $it[2] ?></span>
                </a>
            <?php endforeach; ?>
        </nav>
        <div class="side-bottom">
            <?php if ($role === 'officer'): ?>
                <a class="nav-link" href="logout.php" data-open="exitDialog"><?= icon('logout') ?><span><?= $exitLabel ?></span></a>
            <?php else: ?>
                <a class="nav-link" href="logout.php"><?= icon('logout') ?><span><?= $exitLabel ?></span></a>
            <?php endif; ?>
            <div class="signed">
                <small>Signed in as</small>
                <strong><?= h($roleLabel) ?></strong>
                <span><?= $account ?></span>
            </div>
        </div>
    </aside>

    <main class="main">
        <header class="topbar">
            <h1><?= h($title) ?></h1>
            <div class="top-right">
                <span class="pill-sim">Simulated data</span>
                <span class="user-pill"><?= icon('user') ?><?= h($name) ?></span>
            </div>
        </header>
        <div class="content">
<?php
}

function render_footer() {
    $role = $_SESSION['role'] ?? '';
    ?>
        </div>
    </main>
</div>

<?php if ($role === 'officer'): ?>
<dialog id="exitDialog">
    <h3>Exit the system?</h3>
    <p>You will be signed out of LANTA(W)N.</p>
    <div class="dialog-actions">
        <button type="button" class="btn btn-secondary" data-close>No, stay</button>
        <a class="btn btn-navy" href="logout.php">Yes, exit</a>
    </div>
</dialog>
<?php endif; ?>

<script>
// Open and close pop-up dialogs: data-open="dialogId" and data-close
document.querySelectorAll('[data-open]').forEach(function (el) {
    el.addEventListener('click', function (e) {
        e.preventDefault();
        document.getElementById(el.dataset.open).showModal();
    });
});
document.querySelectorAll('[data-close]').forEach(function (el) {
    el.addEventListener('click', function () { el.closest('dialog').close(); });
});
</script>
</body>
</html>
<?php
}
