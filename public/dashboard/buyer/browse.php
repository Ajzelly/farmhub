<?php
session_start();
require_once __DIR__ . '/../../../config/config.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'buyer') {
    header('Location: /farmhub/auth/login.php');
    exit;
}

include __DIR__ . '/../../../includes/header.php';

// Fetch crops and link with farmer details
$stmt = $pdo->query("
    SELECT c.*, u.username AS farmer_name 
    FROM crops c
    JOIN users u ON c.farmer_id = u.id
");
$products = $stmt->fetchAll();
?>

<div class="main-content">
    <h2>Browse Products</h2>
    <table border="1" cellpadding="10" cellspacing="0" style="width:100%; border-collapse:collapse;">
        <tr style="background:#28a745; color:white;">
            <th>Image</th>
            <th>Crop</th>
            <th>Available Qty</th>
            <th>Price per Unit</th>
            <th>Location</th>
            <th>Farmer</th>
            <th>Order</th>
        </tr>
        <?php foreach ($products as $p): ?>
            <tr>
                <td>
                    <?php if (!empty($p['image'])): ?>
                        <img src="<?php echo htmlspecialchars($p['image']); ?>" 
                             alt="<?php echo htmlspecialchars($p['name']); ?>" 
                             width="100" height="100">
                    <?php else: ?>
                        <span>No image</span>
                    <?php endif; ?>
                </td>

                <td><?php echo htmlspecialchars($p['name']); ?></td>
                <td><?php echo htmlspecialchars($p['quantity']); ?></td>
                <td>KSh <?php echo htmlspecialchars($p['price']); ?></td>
                <td><?php echo htmlspecialchars($p['location'] ?? 'N/A'); ?></td>
                <td><?php echo htmlspecialchars($p['farmer_name']); ?></td>
                <td>
                    <form method="POST" action="orders.php">
                        <input type="hidden" name="crop_id" value="<?php echo $p['id']; ?>">

                        <label>Quantity</label>
                        <input type="number" name="quantity" min="1" max="<?php echo $p['quantity']; ?>" required>

                        <label>Payment</label>
                        <select name="payment_method" required>
                            <option value="">--Select--</option>
                            <option value="mpesa">Mpesa (30% deposit, balance on delivery)</option>
                            <option value="cash">Cash on Delivery</option>
                        </select>

                        <button type="submit">Order</button>
                    </form>
                </td>
            </tr>
        <?php endforeach; ?>
    </table>
</div>

<?php include __DIR__ . '/../../../includes/footer.php'; ?>
