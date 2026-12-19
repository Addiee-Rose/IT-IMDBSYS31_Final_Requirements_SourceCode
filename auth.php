<?php
// auth.php - protects pages so only the right role can open them.
// Usage at the top of a page:  require 'auth.php'; require_role('operator');

require 'db.php';

// Styled stand-alone "Access denied" screen
function access_denied_page($text, $home) {
    http_response_code(403);
    ?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Access denied | LANTA(W)N</title>
    <link rel="stylesheet" href="style.css">
</head>
<body class="auth-solo">
    <div class="auth-card">
        <svg class="logo-mark" viewBox="0 0 48 48" aria-hidden="true"><rect width="48" height="48" rx="12" fill="#183B66"/><path d="M6 24C10.5 16.5 16.5 12.5 24 12.5S37.5 16.5 42 24C37.5 31.5 31.5 35.5 24 35.5S10.5 31.5 6 24Z" fill="none" stroke="#F5A524" stroke-width="3" stroke-linejoin="round"/><circle cx="24" cy="24" r="7" fill="#F5A524"/><rect x="26" y="20.5" width="3.2" height="3.2" rx="1" fill="#FFFFFF"/></svg>
        <h2>Access denied</h2>
        <p class="sub"><?= htmlspecialchars($text) ?></p>
        <a class="btn" href="<?= $home ?>">Back to my dashboard</a>
    </div>
</body>
</html>
<?php
    exit;
}

function home_page() {
    return ($_SESSION['role'] ?? '') === 'operator' ? 'operator_dashboard.php' : 'officer_dashboard.php';
}

function require_role($role) {
    // Not logged in -> go to login
    if (!isset($_SESSION['user_id'])) {
        header("Location: login.php");
        exit;
    }
    // Logged in but wrong role -> block
    if ($_SESSION['role'] !== $role) {
        access_denied_page("This page is for the " . $role . " role only.", home_page());
    }
}

// Extra check for agency-only pages (e.g. the PNP watch-list)
function require_agency($agency) {
    if (($_SESSION['agency'] ?? '') !== $agency) {
        access_denied_page("This page is for " . $agency . " personnel only.", home_page());
    }
}
