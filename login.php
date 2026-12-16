<?php
require 'db.php';

// If already logged in, skip the login form
if (isset($_SESSION['user_id'])) {
    $dest = $_SESSION['role'] === 'operator' ? 'operator_dashboard.php' : 'officer_dashboard.php';
    header("Location: $dest");
    exit;
}

$error = '';
$email = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email    = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';

    // 1. Find the user by email
    $stmt = $conn->prepare("SELECT user_id, full_name, password, role FROM users WHERE email = ?");
    $stmt->bind_param("s", $email);
    $stmt->execute();
    $result = $stmt->get_result();
    $user = $result->fetch_assoc();
    $stmt->close();

    // 2. Check the password against the stored hash
    if ($user && password_verify($password, $user['password'])) {
        session_regenerate_id(true); // safer session after login

        // 3. Remember the user in the session
        $_SESSION['user_id']   = $user['user_id'];
        $_SESSION['full_name'] = $user['full_name'];
        $_SESSION['role']      = $user['role'];

        // 4. Redirect based on role
        $dest = $user['role'] === 'operator' ? 'operator_dashboard.php' : 'officer_dashboard.php';
        header("Location: $dest");
        exit;
    } else {
        $error = "Invalid email or password.";
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Login | LANTA(W)N</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
<div class="card">
    <h1>LANTA(W)N</h1>
    <h2>Log in</h2>

    <?php if (isset($_GET['registered'])): ?>
        <div class="success">Account created. You can now log in.</div>
    <?php endif; ?>

    <?php if ($error !== ''): ?>
        <div class="error"><p><?= htmlspecialchars($error) ?></p></div>
    <?php endif; ?>

    <form method="POST" action="login.php">
        <label>Email</label>
        <input type="email" name="email" value="<?= htmlspecialchars($email) ?>" required>

        <label>Password</label>
        <input type="password" name="password" required>

        <button type="submit">Log in</button>
    </form>

    <p class="link">No account yet? <a href="register.php">Register</a></p>
</div>
</body>
</html>
