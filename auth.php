<?php
// auth.php - protects pages so only the right role can open them.
// Usage at the top of a page:  require 'auth.php'; require_role('operator');

require 'db.php';

function require_role($role) {
    // Not logged in -> go to login
    if (!isset($_SESSION['user_id'])) {
        header("Location: login.php");
        exit;
    }
    // Logged in but wrong role -> block
    if ($_SESSION['role'] !== $role) {
        http_response_code(403);
        die("Access denied. This page is for the " . htmlspecialchars($role) . " role only.");
    }
}
