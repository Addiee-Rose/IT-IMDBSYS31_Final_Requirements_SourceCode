<?php
require 'db.php';

$errors = [];
$full_name = '';
$email = '';
$role = '';

// This block runs only when the form is submitted (POST)
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $full_name = trim($_POST['full_name'] ?? '');
    $email     = trim($_POST['email'] ?? '');
    $password  = $_POST['password'] ?? '';
    $confirm   = $_POST['confirm'] ?? '';
    $role      = $_POST['role'] ?? '';

    // 1. Validate input
    if ($full_name === '') {
        $errors[] = "Full name is required.";
    }
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors[] = "Enter a valid email address.";
    }
    if (strlen($password) < 8) {
        $errors[] = "Password must be at least 8 characters.";
    }
    if ($password !== $confirm) {
        $errors[] = "Passwords do not match.";
    }
    if (!in_array($role, ['operator', 'officer'])) {
        $errors[] = "Select a valid role.";
    }

    // 2. Check if the email is already used
    if (empty($errors)) {
        $stmt = $conn->prepare("SELECT user_id FROM users WHERE email = ?");
        $stmt->bind_param("s", $email);
        $stmt->execute();
        $stmt->store_result();
        if ($stmt->num_rows > 0) {
            $errors[] = "That email is already registered.";
        }
        $stmt->close();
    }

    // 3. Save the new user
    if (empty($errors)) {
        $hash = password_hash($password, PASSWORD_DEFAULT);
        $stmt = $conn->prepare(
            "INSERT INTO users (full_name, email, password, role) VALUES (?, ?, ?, ?)"
        );
        $stmt->bind_param("ssss", $full_name, $email, $hash, $role);
        $stmt->execute();
        $stmt->close();

        header("Location: login.php?registered=1");
        exit;
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Register | LANTA(W)N</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
<div class="card">
    <h1>LANTA(W)N</h1>
    <h2>Create an account</h2>

    <?php if (!empty($errors)): ?>
        <div class="error">
            <?php foreach ($errors as $e): ?>
                <p><?= htmlspecialchars($e) ?></p>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>

    <form method="POST" action="register.php">
        <label>Full name</label>
        <input type="text" name="full_name" value="<?= htmlspecialchars($full_name) ?>" required>

        <label>Email</label>
        <input type="email" name="email" value="<?= htmlspecialchars($email) ?>" required>

        <label>Password</label>
        <input type="password" name="password" required>

        <label>Confirm password</label>
        <input type="password" name="confirm" required>

        <label>Role</label>
        <select name="role" required>
            <option value="">-- Select role --</option>
            <option value="operator" <?= $role === 'operator' ? 'selected' : '' ?>>CCTV Control Room Operator</option>
            <option value="officer" <?= $role === 'officer' ? 'selected' : '' ?>>LTO/PNP Officer</option>
        </select>

        <button type="submit">Register</button>
    </form>

    <p class="link">Already have an account? <a href="login.php">Log in</a></p>
</div>
</body>
</html>
