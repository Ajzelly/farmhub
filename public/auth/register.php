<?php
session_start();
require_once __DIR__ . '/../../config/config.php';

$message = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username'] ?? '');
    $email    = trim(strtolower($_POST['email'] ?? ''));
    $password = $_POST['password'] ?? '';
    $confirm_password = $_POST['confirm_password'] ?? '';
    $role     = $_POST['role'] ?? '';

    // Validation
    if (empty($username) || empty($email) || empty($password) || empty($role)) {
        $message = "All fields are required.";
    } elseif ($password !== $confirm_password) {
        $message = "Passwords do not match.";
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $message = "Invalid email address.";
    } elseif (strlen($password) < 6) {
        $message = "Password must be at least 6 characters.";
    } else {
        // Check if username or email already exists
        $check = $pdo->prepare("SELECT id FROM users WHERE username = ? OR email = ?");
        $check->execute([$username, $email]);

        if ($check->rowCount() > 0) {
            $existing = $check->fetch();
            $message = "Username or email already taken.";
        } else {
            $hashed = password_hash($password, PASSWORD_DEFAULT);

            $stmt = $pdo->prepare("INSERT INTO users (username, email, password, role) VALUES (?, ?, ?, ?)");
            if ($stmt->execute([$username, $email, $hashed, $role])) {
                $message = "Registration successful! <a href='login.php'>Click here to login</a>";
            } else {
                $message = "Registration failed. Please try again.";
            }
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>FarmHub - Register</title>
    <link rel="stylesheet" href="/farmhub/public/assets/css/style.css">
    <style>
        .message { padding: 10px; margin: 10px 0; border-radius: 5px; }
        .error { background: #ffebee; color: #c62828; }
        .success { background: #e8f5e8; color: #2e7d32; }
    </style>
</head>
<body class="auth-body">
<div class="auth-container">
    <h2>FarmHub Registration</h2>

    <?php if ($message): ?>
        <div class="message <?= strpos($message, 'successful') ? 'success' : 'error' ?>">
            <?= $message ?>
        </div>
    <?php endif; ?>

    <form method="POST">
        <label>Username</label>
        <input type="text" name="username" value="<?= htmlspecialchars($_POST['username'] ?? '') ?>" required>

        <label>Email</label>
        <input type="email" name="email" value="<?= htmlspecialchars($_POST['email'] ?? '') ?>" required>

        <label>Password</label>
        <input type="password" name="password" required minlength="6">

        <label>Confirm Password</label>
        <input type="password" name="confirm_password" required minlength="6">

        <label>Role</label>
        <select name="role" required>
            <option value="">Select Role</option>
            <option value="farmer" <?= ($_POST['role'] ?? '') == 'farmer' ? 'selected' : '' ?>>Farmer</option>
            <option value="buyer" <?= ($_POST['role'] ?? '') == 'buyer' ? 'selected' : '' ?>>Buyer</option>
        </select>

        <button type="submit">Register</button>
    </form>

    <p style="margin-top:20px;">Already have an account? <a href="login.php">Login here</a></p>
</div>
</body>
</html>