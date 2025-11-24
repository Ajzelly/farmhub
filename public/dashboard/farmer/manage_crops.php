<?php 
session_start();
require_once __DIR__ . '/../../../config/config.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'farmer') {
    header('Location: /farmhub/public/auth/login.php');
    exit;
}

// Delete crop + image
if (isset($_GET['delete'])) {
    $stmt = $pdo->prepare("SELECT image FROM crops WHERE id=? AND farmer_id=?");
    $stmt->execute([$_GET['delete'], $_SESSION['user_id']]);
    $crop = $stmt->fetch();

    if ($crop && $crop['image']) {
        $filePath = $_SERVER['DOCUMENT_ROOT'] . $crop['image'];
        if (file_exists($filePath)) {
            unlink($filePath); // delete image file
        }
    }

    $stmt = $pdo->prepare("DELETE FROM crops WHERE id=? AND farmer_id=?");
    $stmt->execute([$_GET['delete'], $_SESSION['user_id']]);
}

// Fetch farmer crops
$stmt = $pdo->prepare("SELECT * FROM crops WHERE farmer_id=?");
$stmt->execute([$_SESSION['user_id']]);
$crops = $stmt->fetchAll();

include __DIR__ . '/../../../includes/header.php';
?>

<div class="container">
    <h2>Manage Your Crops</h2>
    <table border="1" cellpadding="8" cellspacing="0" style="width:100%; text-align:center;">
        <tr>
            <th>Image</th>
            <th>Name</th>
            <th>Description</th>
            <th>Qty</th>
            <th>Price</th>
            <th>Actions</th>
        </tr>
        <?php if ($crops): ?>
            <?php foreach($crops as $crop): ?>
            <tr>
                <td>
                    <?php if($crop['image']): ?>
                        <img src="<?= htmlspecialchars($crop['image']) ?>" alt="Crop Image" style="width:80px; height:80px; object-fit:cover;">
                    <?php else: ?>
                        No Image
                    <?php endif; ?>
                </td>
                <td><?= htmlspecialchars($crop['name']) ?></td>
                <td><?= htmlspecialchars($crop['description']) ?></td>
                <td><?= $crop['quantity'] ?></td>
                <td><?= $crop['price'] ?></td>
                <td>
                    <a href="/farmhub/public/dashboard/farmer/manage_crops.php?delete=<?= $crop['id'] ?>" onclick="return confirm('Are you sure you want to delete this crop?')">Delete</a>
                </td>
            </tr>
            <?php endforeach; ?>
        <?php else: ?>
            <tr><td colspan="6">No crops found.</td></tr>
        <?php endif; ?>
    </table>
</div>

<?php include __DIR__ . '/../../../includes/footer.php'; ?>
