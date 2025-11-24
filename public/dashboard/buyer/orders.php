<?php
session_start();
require_once __DIR__ . '/../../../config/config.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'buyer') {
    header('Location: /farmhub/public/auth/login.php');
    exit;
}

$message = '';

// ✅ Place new order
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['crop_id'], $_POST['quantity'], $_POST['payment_method'])) {
    $crop_id = intval($_POST['crop_id']);
    $quantity = intval($_POST['quantity']);
    $payment_method = $_POST['payment_method'];

    $stmt = $pdo->prepare("SELECT id, name, price, farmer_id FROM crops WHERE id = ?");
    $stmt->execute([$crop_id]);
    $crop = $stmt->fetch();

    if ($crop && $quantity > 0) {
        $total_price = $crop['price'] * $quantity;
        $farmer_id = $crop['farmer_id'];

        // Insert order
        $stmt = $pdo->prepare("INSERT INTO orders (buyer_id, farmer_id, crop_id, quantity, total_price, status) 
                               VALUES (?, ?, ?, ?, ?, 'pending')");
        $stmt->execute([$_SESSION['user_id'], $farmer_id, $crop_id, $quantity, $total_price]);
        $order_id = $pdo->lastInsertId();

        if ($payment_method === 'mpesa') {
            $deposit = round($total_price * 0.3, 2);
            $balance = $total_price - $deposit;

            // Deposit payment
            $stmt = $pdo->prepare("INSERT INTO payments (order_id, amount, mpesa_reference, phone, status) VALUES (?, ?, '', '', 'pending')");
            $stmt->execute([$order_id, $deposit]);

            // Balance payment (pending)
            $stmt = $pdo->prepare("INSERT INTO payments (order_id, amount, mpesa_reference, phone, status) VALUES (?, ?, '', '', 'pending')");
            $stmt->execute([$order_id, $balance]);

            $message = "Order placed! Pay 30% deposit (KSh $deposit) via M-Pesa. Balance (KSh $balance) on delivery.";
        } else {
            // Cash on delivery
            $stmt = $pdo->prepare("INSERT INTO payments (order_id, amount, mpesa_reference, phone, status) VALUES (?, ?, '', '', 'pending')");
            $stmt->execute([$order_id, $total_price]);

            $message = "Order placed! Full payment (KSh $total_price) Cash on Delivery.";
        }
    } else {
        $message = "Invalid crop or quantity.";
    }
}

// ✅ Fetch buyer’s orders with payments
$stmt = $pdo->prepare("
    SELECT 
        o.id AS order_id,
        o.quantity,
        o.total_price,
        o.status AS order_status,
        o.created_at,
        c.name AS crop_name,
        u.username AS farmer_name,
        p.amount AS amount_paid,
        p.mpesa_reference,
        p.status AS payment_status
    FROM orders o
    JOIN crops c ON o.crop_id = c.id
    JOIN users u ON o.farmer_id = u.id
    LEFT JOIN payments p ON o.id = p.order_id
    WHERE o.buyer_id = ?
    ORDER BY o.id DESC, p.id ASC
");
$stmt->execute([$_SESSION['user_id']]);
$rows = $stmt->fetchAll();

// Group by order
$orders = [];
foreach ($rows as $row) {
    $id = $row['order_id'];
    if (!isset($orders[$id])) {
        $orders[$id] = [
            'order_id' => $row['order_id'],
            'crop_name' => $row['crop_name'],
            'farmer_name' => $row['farmer_name'],
            'quantity' => $row['quantity'],
            'total_price' => $row['total_price'],
            'order_status' => $row['order_status'],
            'created_at' => $row['created_at'],
            'payments' => []
        ];
    }
    if ($row['amount_paid']) {
        $orders[$id]['payments'][] = [
            'amount' => $row['amount_paid'],
            'mpesa_reference' => $row['mpesa_reference'],
            'status' => $row['payment_status']
        ];
    }
}

include __DIR__ . '/../../../includes/header.php';
?>

<div class="main-content">
    <h2>My Orders</h2>

    <?php if ($message): ?>
        <div class="alert alert-info"><?= htmlspecialchars($message) ?></div>
    <?php endif; ?>

    <?php if (empty($orders)): ?>
        <p>No orders yet. Go to <a href="../crops.php">Browse Crops</a> to place an order!</p>
    <?php else: ?>
        <table class="table table-bordered">
            <thead class="thead-light">
                <tr>
                    <th>Order ID</th>
                    <th>Crop</th>
                    <th>Farmer</th>
                    <th>Qty</th>
                    <th>Total</th>
                    <th>Paid</th>
                    <th>Status</th>
                    <th>Date</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($orders as $o): 
                    $total_paid = array_sum(array_column($o['payments'], 'amount'));
                    $balance = $o['total_price'] - $total_paid;
                ?>
                    <tr>
                        <td>#<?= $o['order_id'] ?></td>
                        <td><?= htmlspecialchars($o['crop_name']) ?></td>
                        <td><?= htmlspecialchars($o['farmer_name']) ?></td>
                        <td><?= $o['quantity'] ?></td>
                        <td>KSh <?= number_format($o['total_price'], 2) ?></td>
                        <td>KSh <?= number_format($total_paid, 2) ?></td>
                        <td>
                            <span class="badge bg-<?= $o['order_status'] == 'completed' ? 'success' : 'warning' ?>">
                                <?= ucfirst($o['order_status']) ?>
                            </span>
                        </td>
                        <td><?= date('d/m/Y H:i', strtotime($o['created_at'])) ?></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    <?php endif; ?>
</div>

<?php include __DIR__ . '/../../../includes/footer.php'; ?>