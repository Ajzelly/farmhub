<?php
session_start();
require_once __DIR__ . '/../../../config/config.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'farmer') {
    header('Location: /farmhub/public/auth/login.php');
    exit;
}

$farmer_id = $_SESSION['user_id'];

// Fetch payments for crops sold by this farmer
$stmt = $pdo->prepare("
    SELECT 
        p.id,
        p.amount,
        p.mpesa_reference,
        p.status AS payment_status,
        p.created_at AS payment_date,
        o.id AS order_id,
        o.total_price,
        o.status AS order_status,
        c.name AS crop_name,
        u.username AS buyer_name,
        u.phone AS buyer_phone
    FROM payments p
    JOIN orders o ON p.order_id = o.id
    JOIN crops c ON o.crop_id = c.id
    JOIN users u ON o.buyer_id = u.id
    WHERE c.farmer_id = ?
    ORDER BY p.created_at DESC
");
$stmt->execute([$farmer_id]);
$payments = $stmt->fetchAll();

include __DIR__ . '/../../../includes/header.php';
?>

<h2>My Payments</h2>

<?php if (empty($payments)): ?>
    <p>No payments received yet.</p>
<?php else: ?>
    <table class="table table-striped">
        <thead>
            <tr>
                <th>Payment ID</th>
                <th>Order ID</th>
                <th>Buyer</th>
                <th>Crop</th>
                <th>Amount Paid</th>
                <th>M-Pesa Code</th>
                <th>Payment Status</th>
                <th>Order Status</th>
                <th>Date</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($payments as $p): ?>
                <tr>
                    <td>#<?= $p['id'] ?></td>
                    <td>#<?= $p['order_id'] ?></td>
                    <td><?= htmlspecialchars($p['buyer_name']) ?><br><small><?= $p['buyer_phone'] ?></small></td>
                    <td><?= htmlspecialchars($p['crop_name']) ?></td>
                    <td>KSh <?= number_format($p['amount'], 2) ?></td>
                    <td><?= $p['mpesa_reference'] ?: '-' ?></td>
                    <td>
                        <span class="badge bg-<?= $p['payment_status'] == 'completed' ? 'success' : 'warning' ?>">
                            <?= ucfirst($p['payment_status']) ?>
                        </span>
                    </td>
                    <td>
                        <span class="badge bg-<?= $p['order_status'] == 'completed' ? 'success' : ($p['order_status'] == 'deposited' ? 'info' : 'secondary') ?>">
                            <?= ucfirst($p['order_status']) ?>
                        </span>
                    </td>
                    <td><?= date('d/m/Y H:i', strtotime($p['payment_date'])) ?></td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
<?php endif; ?>

<?php include __DIR__ . '/../../../includes/footer.php'; ?>