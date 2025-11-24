<?php
session_start();
require_once __DIR__ . '/../../../config/config.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header('Location: /farmhub/public/auth/login.php');
    exit;
}

$message = "";

// ✅ Update admin password
if ($_SERVER['REQUEST_METHOD'] === 'POST' && !empty($_POST['new_password'])) {
    $new_pass = password_hash($_POST['new_password'], PASSWORD_BCRYPT);
    $stmt = $pdo->prepare("UPDATE users SET password=? WHERE role='admin' LIMIT 1");
    $stmt->execute([$new_pass]);
    $message = "✅ Admin password updated!";
}

include __DIR__ . '/../../../includes/header.php';
?>

<div class="main-content">
    <h2>Settings</h2>
    <?php if ($message): ?>
        <p style="color:green"><?= $message ?></p>
    <?php endif; ?>
    <form method="POST">
        <label>New Admin Password:</label>
        <input type="password" name="new_password" required>
        <br><br>
        <button type="submit">Update Password</button>
    </form>
</div>

<?php include __DIR__ . '/../../../includes/footer.php'; ?>
