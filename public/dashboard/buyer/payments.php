<?php
session_start();
require_once __DIR__ . '/../../../config/config.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'buyer') {
    header('Location: /farmhub/public/auth/login.php');
    exit;
}

include __DIR__ . '/../../../includes/header.php';

// FIXED QUERY — removed non-existing p.buyer_id and p.method/p.type
$stmt = $pdo->prepare("
    SELECT 
        p.id,
        p.order_id,
        p.amount,
        p.mpesa_reference,
        p.status AS payment_status,
        p.created_at,
        o.total_price,
        o.status AS order_status,
        c.name AS crop_name,
        u.username AS farmer_name
    FROM payments p
    JOIN orders o ON p.order_id = o.id
    JOIN crops c ON o.crop_id = c.id
    JOIN users u ON o.farmer_id = u.id
    WHERE o.buyer_id = ?                     -- ← correct: buyer is in orders table
    ORDER BY p.created_at DESC
");
$stmt->execute([$_SESSION['user_id']]);
$payments = $stmt->fetchAll();
?>

<div class="main-content">
    <h2>My Payments</h2>

    <?php if (empty($payments)): ?>
        <p>No payments made yet.</p>
    <?php else: ?>
        <table class="table table-bordered">
            <thead>
                <tr>
                    <th>Payment ID</th>
                    <th>Order ID</th>
                    <th>Crop</th>
                    <th>Farmer</th>
                    <th>Amount</th>
                    <th>M-Pesa Ref</th>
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
                        <td><?= htmlspecialchars($p['crop_name']) ?></td>
                        <td><?= htmlspecialchars($p['farmer_name']) ?></td>
                        <td>KSh <?= number_format($p['amount'], 2) ?></td>
                        <td><?= $p['mpesa_reference'] ?: '-' ?></td>
                        <td>
                            <span class="badge bg-<?= $p['payment_status'] == 'completed' ? 'success' : 'warning' ?>">
                                <?= ucfirst($p['payment_status']) ?>
                            </span>
                        </td>
                        <td>
                            <span class="badge bg-<?= $p['order_status'] == 'completed' ? 'success' : 'secondary' ?>">
                                <?= ucfirst($p['order_status']) ?>
                            </span>
                        </td>
                        <td><?= date('d/m/Y H:i', strtotime($p['created_at'])) ?></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    <?php endif; ?>
</div>

<?php include __DIR__ . '/../../../includes/footer.php'; ?>