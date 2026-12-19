<?php
require 'db.php';
require 'layout.php';

// If already logged in, skip the login form
if (isset($_SESSION['user_id'])) {
    $dest = $_SESSION['role'] === 'operator' ? 'operator_dashboard.php' : 'officer_dashboard.php';
    header("Location: $dest");
    exit;
}

$error = '';
$email = '';
$role  = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email    = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';
    $role     = $_POST['role'] ?? '';

    $map = role_map($role);
    if (!$map) {
        $error = "Select your role.";
    } else {
        // 1. Find the user by email
        $stmt = $conn->prepare("SELECT user_id, full_name, password, role, agency FROM users WHERE email = ?");
        $stmt->bind_param("s", $email);
        $stmt->execute();
        $user = $stmt->get_result()->fetch_assoc();
        $stmt->close();

        // 2. Check the password against the stored hash
        if ($user && password_verify($password, $user['password'])) {
            // 3. The selected role must match the account's role
            if ($user['role'] !== $map[0] || $user['agency'] !== $map[1]) {
                $error = "The selected role does not match this account.";
            } else {
                session_regenerate_id(true); // safer session after login

                // 4. Remember the user in the session
                $_SESSION['user_id']   = $user['user_id'];
                $_SESSION['full_name'] = $user['full_name'];
                $_SESSION['role']      = $user['role'];
                $_SESSION['agency']    = $user['agency'];

                // 5. Redirect based on role
                $dest = $user['role'] === 'operator' ? 'operator_dashboard.php' : 'officer_dashboard.php';
                header("Location: $dest");
                exit;
            }
        } else {
            $error = "Invalid email or password.";
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Log in | LANTA(W)N</title>
    <link rel="stylesheet" href="style.css">
</head>
<body class="auth">
    <div class="auth-brand">
        <div class="lockup"><?= logo_mark() ?><?= wordmark() ?></div>
    </div>

    <main class="auth-panel">
        <div class="auth-card">
            <h2>Log in</h2>
            <p class="sub">Enter your email, password, and role.</p>

            <?php if (isset($_GET['registered'])): ?>
                <div class="success">Account created. You can now log in.</div>
            <?php endif; ?>
            <?php if ($error !== ''): ?>
                <div class="error"><p><?= htmlspecialchars($error) ?></p></div>
            <?php endif; ?>

            <form method="POST" action="login.php">
                <label for="email">Email</label>
                <input type="email" id="email" name="email" value="<?= htmlspecialchars($email) ?>" required>

                <label for="password">Password</label>
                <input type="password" id="password" name="password" required>

                <span class="label">Role</span>
                <?php role_cards($role); ?>

                <button type="submit" class="btn-block">Log in</button>
            </form>

            <p class="sub" style="margin:18px 0 0;text-align:center">No account yet? <a href="register.php">Register</a></p>
        </div>
    </main>
</body>
</html>
