<?php
session_start();
require_once __DIR__ . '/../../../config/config.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header('Location: /farmhub/public/auth/login.php');
    exit;
}

// ✅ Delete user (but not admin)
if (isset($_GET['delete'])) {
    $delete_id = intval($_GET['delete']);
    $stmt = $pdo->prepare("DELETE FROM users WHERE id = ? AND role != 'admin'");
    $stmt->execute([$delete_id]);
    header("Location: manage_users.php");
    exit;
}

// ✅ Fetch all farmers and buyers
$stmt = $pdo->query("SELECT id, username, role, created_at FROM users WHERE role IN ('farmer','buyer')");
$users = $stmt->fetchAll();

include __DIR__ . '/../../../includes/header.php';
?>

<div class="main-content">
    <h2>Manage Users</h2>
    <table border="1" cellpadding="5">
        <tr>
            <th>ID</th>
            <th>Username</th>
            <th>Role</th>
            <th>Registered</th>
            <th>Action</th>
        </tr>
        <?php foreach ($users as $user): ?>
        <tr>
            <td><?= $user['id'] ?></td>
            <td><?= htmlspecialchars($user['username']) ?></td>
            <td><?= ucfirst($user['role']) ?></td>
            <td><?= $user['created_at'] ?></td>
            <td>
                <a href="?delete=<?= $user['id'] ?>" onclick="return confirm('Remove this user?')">Remove</a>
            </td>
        </tr>
        <?php endforeach; ?>
    </table>
</div>

<?php include __DIR__ . '/../../../includes/footer.php'; ?>
