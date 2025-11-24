<?php
session_start();
require_once __DIR__ . '/../../../config/config.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header('Location: /farmhub/public/auth/login.php');
    exit;
}

// ✅ Delete crop
if (isset($_GET['delete'])) {
    $delete_id = intval($_GET['delete']);
    $stmt = $pdo->prepare("DELETE FROM crops WHERE id = ?");
    $stmt->execute([$delete_id]);
    header("Location: manage_crops.php");
    exit;
}

// ✅ Fetch crops with farmer info
$stmt = $pdo->query("SELECT c.id, c.name, c.price, c.quantity, u.username AS farmer 
                     FROM crops c 
                     JOIN users u ON c.farmer_id = u.id");
$crops = $stmt->fetchAll();

include __DIR__ . '/../../../includes/header.php';
?>

<div class="main-content">
    <h2>Manage Crops</h2>
    <table border="1" cellpadding="5">
        <tr>
            <th>ID</th>
            <th>Crop Name</th>
            <th>Farmer</th>
            <th>Price (KSh)</th>
            <th>Quantity</th>
            <th>Action</th>
        </tr>
        <?php foreach ($crops as $crop): ?>
        <tr>
            <td><?= $crop['id'] ?></td>
            <td><?= htmlspecialchars($crop['name']) ?></td>
            <td><?= htmlspecialchars($crop['farmer']) ?></td>
            <td><?= $crop['price'] ?></td>
            <td><?= $crop['quantity'] ?></td>
            <td>
                <a href="?delete=<?= $crop['id'] ?>" onclick="return confirm('Remove this crop?')">Delete</a>
            </td>
        </tr>
        <?php endforeach; ?>
    </table>
</div>

<?php include __DIR__ . '/../../../includes/footer.php'; ?>
