<?php
require 'auth.php';
require_role('operator');
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Operator Dashboard | LANTA(W)N</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
<div class="card">
    <h1>LANTA(W)N</h1>
    <h2>Operator Dashboard</h2>
    <p>Welcome, <strong><?= htmlspecialchars($_SESSION['full_name']) ?></strong>.</p>

    <ul>
        <li><a href="add_detection.php">Add plate detection</a></li>
        <li><a href="detections.php">View, edit and delete detections</a></li>
        <li><a href="request_info.php">File an owner-info request</a></li>
    </ul>

    <p class="link"><a href="logout.php">Log out</a></p>
</div>
</body>
</html>
