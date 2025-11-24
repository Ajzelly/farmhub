<?php
// Start session
if (session_status() == PHP_SESSION_NONE) session_start();

// Redirect if not logged in
if (!isset($_SESSION['user_id'])) {
    header("Location: /farmhub/public/auth/login.php");
    exit;
}

$role = $_SESSION['role'] ?? '';
$username = $_SESSION['username'] ?? 'User';
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>FarmHub Dashboard</title>
  <link rel="stylesheet" href="/farmhub/public/assets/css/style.css">
  <script src="/farmhub/public/assets/js/main.js" defer></script>
</head>
<body>
<div class="dashboard-container">
  <!-- Sidebar -->
  <aside class="sidebar">
    <h2>Welcome, <?= htmlspecialchars($username); ?>!</h2>
    <ul>
      <?php if ($role === 'farmer'): ?>
        <li><a href="/farmhub/public/dashboard/farmer.php">Dashboard</a></li>
        <li><a href="/farmhub/public/dashboard/farmer/add_product.php">Upload New Crop</a></li>
        <li><a href="/farmhub/public/dashboard/farmer/manage_crops.php">Manage Crops</a></li>
        <li><a href="/farmhub/public/dashboard/farmer/orders.php">Orders</a></li>
        <li><a href="/farmhub/public/dashboard/farmer/payments.php">Payments</a></li>
        <li><a href="/farmhub/public/dashboard/farmer/location.php">Location</a></li>
        <li><a href="/farmhub/public/dashboard/farmer/feedback.php">Feedback</a></li>

      <?php elseif ($role === 'buyer'): ?>
        <li><a href="/farmhub/public/dashboard/buyer.php">Dashboard</a></li>
        <li><a href="/farmhub/public/dashboard/buyer/browse.php">Browse Products</a></li>
        <li><a href="/farmhub/public/dashboard/buyer/orders.php">My Orders</a></li>
        <li><a href="/farmhub/public/dashboard/buyer/payments.php">Payments</a></li>
        <li><a href="/farmhub/public/dashboard/buyer/feedback.php">Feedback</a></li>

      <?php elseif ($role === 'admin'): ?>
        <li><a href="/farmhub/public/dashboard/admin.php">Admin Dashboard</a></li>
        <li><a href="/farmhub/public/dashboard/admin/manage_users.php">Manage Users</a></li>
        <li><a href="/farmhub/public/dashboard/admin/manage_crops.php">Manage Crops</a></li>
        <li><a href="/farmhub/public/dashboard/admin/reports.php">Reports</a></li>
        <li><a href="/farmhub/public/dashboard/admin/settings.php">Settings</a></li>
      <?php endif; ?>

      <li><a href="/farmhub/public/logout.php">Logout</a></li>
    </ul>
  </aside>

  <!-- Main content -->
  <main class="main-content">
