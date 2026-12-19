<?php
require 'db.php';
require 'layout.php';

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
    if (!role_map($role)) {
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
            "INSERT INTO users (full_name, email, password, role, agency) VALUES (?, ?, ?, ?, ?)"
        );
        $map = role_map($role);   // operator / LTO / PNP -> role + agency
        $stmt->bind_param("sssss", $full_name, $email, $hash, $map[0], $map[1]);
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
<body class="auth">
    <div class="auth-brand">
        <div class="lockup"><?= logo_mark() ?><?= wordmark() ?></div>
    </div>

    <main class="auth-panel">
        <div class="auth-card">
            <h2>Create an account</h2>
            <p class="sub">Enter your details and choose your role.</p>

            <?php if (!empty($errors)): ?>
                <div class="error">
                    <?php foreach ($errors as $e): ?>
                        <p><?= htmlspecialchars($e) ?></p>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>

            <form method="POST" action="register.php">
                <label for="full_name">Full name</label>
                <input type="text" id="full_name" name="full_name" value="<?= htmlspecialchars($full_name) ?>" required>

                <label for="email">Email</label>
                <input type="email" id="email" name="email" value="<?= htmlspecialchars($email) ?>" required>

                <label for="password">Password</label>
                <input type="password" id="password" name="password" required>

                <label for="confirm">Confirm password</label>
                <input type="password" id="confirm" name="confirm" required>

                <span class="label">Role</span>
                <?php role_cards($role); ?>

                <button type="submit" class="btn-block">Register</button>
            </form>

            <p class="sub" style="margin:18px 0 0;text-align:center">Already have an account? <a href="login.php">Log in</a></p>
        </div>
    </main>
</body>
</html>
