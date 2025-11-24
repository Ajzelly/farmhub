<?php
session_start();
require_once __DIR__ . '/../../config/config.php';

$message = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username']);
    $password = trim($_POST['password']);

    // Special handling for admin: make username case-insensitive
    if (strtolower($username) === 'admin') {
        $stmt = $pdo->prepare("SELECT * FROM users WHERE LOWER(username) = 'admin' LIMIT 1");
        $stmt->execute();
    } else {
        $stmt = $pdo->prepare("SELECT * FROM users WHERE username=? LIMIT 1");
        $stmt->execute([$username]);
    }

    $user = $stmt->fetch();

    if ($user) {
        $dbPassword = $user['password'];
        $valid = false;

        // Check password hash
        if (password_verify($password, $dbPassword)) {
            $valid = true;
        }
        // Optional legacy MD5 support
        elseif (md5($password) === $dbPassword) {
            $valid = true;
        }
        // Optional plain-text support
        elseif ($password === $dbPassword) {
            $valid = true;
        }

        if ($valid) {
            // Set session
            $_SESSION['user_id'] = $user['id'];
            $_SESSION['role'] = $user['role'];
            $_SESSION['username'] = $user['username'];

            // Redirect based on role
            switch ($user['role']) {
                case 'farmer':
                    header('Location: ../dashboard/farmer.php');
                    break;
                case 'buyer':
                    header('Location: ../dashboard/buyer.php');
                    break;
                case 'admin':
                    header('Location: ../dashboard/admin.php');
                    break;
                default:
                    $message = "Unknown role.";
            }
            exit;
        }
    }

    $message = "Invalid username or password.";
}
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>FarmHub Login</title>
    <link rel="stylesheet" href="/farmhub/public/assets/css/style.css">
</head>

<body class="auth-body">
    <div class="auth-container">
        <h2>FarmHub Login</h2>
        <?php if ($message) echo "<p class='message'>$message</p>"; ?>
        <form method="POST">
            <label>Username</label>
            <input type="text" name="username" required>

            <label>Password</label>
            <input type="password" name="password" required>

            <button type="submit">Login</button>
            <p>Don't have an account? <a href="register.php">Register here</a></p>
        </form>
    </div>
</body>

</html>