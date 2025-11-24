<?php
session_start();
require_once __DIR__ . '/../../../config/config.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'farmer') {
    header('Location: /farmhub/public/auth/login.php');
    exit;
}

$farmer_id = $_SESSION['user_id'];
$message = "";

// Handle mark as delivered
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['order_id'], $_POST['mark_delivered'])) {
    $order_id = intval($_POST['order_id']);
    $update = $pdo->prepare("UPDATE orders SET status = 'delivered' WHERE id = ? AND farmer_id = ?");
    if ($update->execute([$order_id, $farmer_id])) {
        $message = "Order #$order_id marked as delivered!";
    } else {
        $message = "Failed to update order.";
    }
}

// Fetch farmer's orders (FIXED QUERY - removed non-existing columns)
$stmt = $pdo->prepare("
    SELECT 
        o.id, 
        o.status, 
        o.created_at, 
        o.quantity, 
        o.total_price,
        c.name AS crop_name,
        u.username AS buyer_name,
        IFNULL(SUM(p.amount), 0) AS amount_paid
    FROM orders o
    JOIN crops c ON o.crop_id = c.id
    JOIN users u ON o.buyer_id = u.id
    LEFT JOIN payments p ON o.id = p.order_id
    WHERE c.farmer_id = ?
    GROUP BY o.id
    ORDER BY o.created_at DESC
");
$stmt->execute([$farmer_id]);
$orders = $stmt->fetchAll();

include __DIR__ . '/../../../includes/header.php';
?>

<div class="container">
    <h2>Your Orders</h2>
    <?php if ($message): ?>
        <div class="alert alert-success"><?= htmlspecialchars($message) ?></div>
    <?php endif; ?>

    <?php if (empty($orders)): ?>
        <p>No orders yet. When buyers place orders, they will appear here.</p>
    <?php else: ?>
        <table class="table table-bordered">
            <thead>
                <tr>
                    <th>Order ID</th>
                    <th>Buyer</th>
                    <th>Crop</th>
                    <th>Qty</th>
                    <th>Total</th>
                    <th>Paid</th>
                    <th>Balance</th>
                    <th>Status</th>
                    <th>Date</th>
                    <th>Action</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($orders as $order): 
                    $balance = $order['total_price'] - $order['amount_paid'];
                ?>
                    <tr>
                        <td><?= $order['id'] ?></td>
                        <td><?= htmlspecialchars($order['buyer_name']) ?></td>
                        <td><?= htmlspecialchars($order['crop_name']) ?></td>
                        <td><?= $order['quantity'] ?></td>
                        <td>KSh <?= number_format($order['total_price'], 2) ?></td>
                        <td>KSh <?= number_format($order['amount_paid'], 2) ?></td>
                        <td>KSh <?= number_format($balance, 2) ?></td>
                        <td>
                            <span class="badge bg-<?= $order['status'] == 'delivered' ? 'success' : ($order['status'] == 'deposited' ? 'warning' : 'secondary') ?>">
                                <?= ucfirst($order['status']) ?>
                            </span>
                        </td>
                        <td><?= date('d/m/Y H:i', strtotime($order['created_at'])) ?></td>
                        <td>
                            <?php if ($order['status'] === 'deposited' && $balance > 0): ?>
                                <small>Awaiting full payment</small>
                            <?php elseif ($order['amount_paid'] >= $order['total_price'] && $order['status'] !== 'delivered'): ?>
                                <form method="POST" style="display:inline;">
                                    <input type="hidden" name="order_id" value="<?= $order['id'] ?>">
                                    <input type="hidden" name="mark_delivered" value="1">
                                    <button type="submit" class="btn btn-success btn-sm">Mark Delivered</button>
                                </form>
                            <?php elseif ($order['status'] === 'delivered'): ?>
                                Delivered
                            <?php else: ?>
                                <small>Pending deposit</small>
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    <?php endif; ?>
</div>

<?php include __DIR__ . '/../../../includes/footer.php'; ?>