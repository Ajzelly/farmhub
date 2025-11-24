<?php
session_start();
require_once __DIR__ . '/../../../config/config.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header('Location: /farmhub/public/auth/login.php');
    exit;
}

// -------------------------
// Fetch summary KPIs
// -------------------------
$total_users = $pdo->query("SELECT COUNT(*) FROM users WHERE role IN ('farmer','buyer')")->fetchColumn();
$total_farmers = $pdo->query("SELECT COUNT(*) FROM users WHERE role='farmer'")->fetchColumn();
$total_buyers = $pdo->query("SELECT COUNT(*) FROM users WHERE role='buyer'")->fetchColumn();

$total_crops = $pdo->query("SELECT COUNT(*) FROM crops")->fetchColumn();
$total_orders = $pdo->query("SELECT COUNT(*) FROM orders")->fetchColumn();
$total_revenue = $pdo->query("SELECT COALESCE(SUM(total_price),0) FROM orders")->fetchColumn();
$total_payments = $pdo->query("SELECT COALESCE(SUM(amount),0) FROM payments")->fetchColumn();

// -------------------------
// Fetch crop data
// -------------------------
$crops_stmt = $pdo->query("SELECT c.id, c.name, c.price, c.quantity, u.username AS farmer FROM crops c JOIN users u ON c.farmer_id=u.id");
$crops = $crops_stmt->fetchAll(PDO::FETCH_ASSOC);

$crop_names = array_column($crops, 'name');
$crop_quantities = array_column($crops, 'quantity');
$crop_prices = array_column($crops, 'price');

// -------------------------
// Fetch orders
// -------------------------
$orders_stmt = $pdo->query("SELECT * FROM orders");
$orders = $orders_stmt->fetchAll(PDO::FETCH_ASSOC);
$completed_orders = array_filter($orders, fn($o) => $o['status'] === 'completed');
$pending_orders = array_filter($orders, fn($o) => $o['status'] === 'pending');

// -------------------------
// Fetch feedback
// -------------------------
$feedback_stmt = $pdo->query("
    SELECT f.id, f.rating, f.comment, c.name AS crop_name, u.username AS buyer
    FROM feedback f
    JOIN crops c ON f.crop_id = c.id
    JOIN users u ON f.buyer_id = u.id
");
$feedbacks = $feedback_stmt->fetchAll(PDO::FETCH_ASSOC);

// -------------------------
// Alerts
// -------------------------
// Farmers with pending payments via orders
$pending_payments_stmt = $pdo->query("
    SELECT DISTINCT u.username
    FROM payments p
    JOIN orders o ON p.order_id = o.id
    JOIN users u ON o.farmer_id = u.id
    WHERE p.status = 'pending'
");
$pending_payments = $pending_payments_stmt->fetchAll(PDO::FETCH_COLUMN);

include __DIR__ . '/../../../includes/header.php';
?>

<!-- Styles and Charts -->
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<style>
.report-section { margin-bottom: 40px; }
.report-section h2, .report-section h3 { margin-bottom: 15px; }
table { border-collapse: collapse; width: 100%; margin-top: 15px; }
table, th, td { border: 1px solid #ccc; }
th, td { padding: 8px; text-align: left; }
.alerts { background: #ffefef; padding: 10px; margin-top: 20px; border-left: 4px solid #f00; }
</style>

<div class="main-content">
    <h2>Admin Reports</h2>

    <!-- KPI Summary -->
    <div class="report-section">
        <h3>Summary KPIs</h3>
        <p><strong>Total Users:</strong> <?= $total_users ?> (Farmers: <?= $total_farmers ?> | Buyers: <?= $total_buyers ?>)</p>
        <p><strong>Total Crops:</strong> <?= $total_crops ?></p>
        <p><strong>Total Orders:</strong> <?= $total_orders ?></p>
        <p><strong>Total Revenue:</strong> KSh <?= $total_revenue ?></p>
        <p><strong>Total Payments Made:</strong> KSh <?= $total_payments ?></p>
    </div>

    <!-- Crop Reports -->
    <div class="report-section">
        <h3>Crop Reports</h3>
        <canvas id="cropQuantityChart" height="100"></canvas>
        <canvas id="cropPriceChart" height="100"></canvas>
        <table>
            <thead>
                <tr>
                    <th>ID</th>
                    <th>Crop Name</th>
                    <th>Farmer</th>
                    <th>Price (KSh)</th>
                    <th>Quantity</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($crops as $crop): ?>
                <tr>
                    <td><?= $crop['id'] ?></td>
                    <td><?= htmlspecialchars($crop['name']) ?></td>
                    <td><?= htmlspecialchars($crop['farmer']) ?></td>
                    <td><?= $crop['price'] ?></td>
                    <td><?= $crop['quantity'] ?></td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>

    <!-- Orders -->
    <div class="report-section">
        <h3>Orders Status</h3>
        <canvas id="ordersChart" height="100"></canvas>
    </div>

    <!-- Feedback -->
    <div class="report-section">
        <h3>Feedback & Ratings</h3>
        <table>
            <thead>
                <tr>
                    <th>ID</th>
                    <th>Crop</th>
                    <th>Buyer</th>
                    <th>Rating</th>
                    <th>Comment</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($feedbacks as $f): ?>
                <tr>
                    <td><?= $f['id'] ?></td>
                    <td><?= htmlspecialchars($f['crop_name']) ?></td>
                    <td><?= htmlspecialchars($f['buyer']) ?></td>
                    <td><?= $f['rating'] ?></td>
                    <td><?= htmlspecialchars($f['comment']) ?></td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>

    <!-- Alerts -->
    <?php if (!empty($pending_payments)): ?>
    <div class="alerts">
        <h3>Pending Payments Alerts</h3>
        <p>Farmers with pending payments: <?= implode(', ', $pending_payments) ?></p>
    </div>
    <?php endif; ?>

</div>

<script>
const cropQuantityCtx = document.getElementById('cropQuantityChart').getContext('2d');
new Chart(cropQuantityCtx, {
    type: 'bar',
    data: {
        labels: <?= json_encode($crop_names) ?>,
        datasets: [{
            label: 'Quantity Available',
            data: <?= json_encode($crop_quantities) ?>,
            backgroundColor: 'rgba(75, 192, 192, 0.6)',
        }]
    },
    options: { responsive: true, plugins: { legend: { display: false } } }
});

const cropPriceCtx = document.getElementById('cropPriceChart').getContext('2d');
new Chart(cropPriceCtx, {
    type: 'line',
    data: {
        labels: <?= json_encode($crop_names) ?>,
        datasets: [{
            label: 'Average Price (KSh)',
            data: <?= json_encode($crop_prices) ?>,
            borderColor: 'rgba(255, 99, 132, 0.8)',
            fill: false,
            tension: 0.1
        }]
    },
    options: { responsive: true }
});

const ordersCtx = document.getElementById('ordersChart').getContext('2d');
new Chart(ordersCtx, {
    type: 'doughnut',
    data: {
        labels: ['Completed', 'Pending'],
        datasets: [{
            data: [<?= count($completed_orders) ?>, <?= count($pending_orders) ?>],
            backgroundColor: ['rgba(54, 162, 235, 0.7)', 'rgba(255, 206, 86, 0.7)']
        }]
    },
    options: { responsive: true }
});
</script>

<?php include __DIR__ . '/../../../includes/footer.php'; ?>
