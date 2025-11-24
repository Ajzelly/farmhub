<?php
session_start();
require_once __DIR__ . '/../../config/config.php';

// check if user is logged in and is admin
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    header("Location: ../auth/login.php");
    exit;
}

// include header (same look as other dashboards)
include_once __DIR__ . '/../../includes/header.php';
?>

<div class="main-content">
    <h1>Welcome, Admin <?= htmlspecialchars($_SESSION['username']) ?></h1>

    <ul class="admin-menu">
        <li><a href="admin/manage_users.php">👥 Manage Users</a></li>
        <li><a href="admin/manage_crops.php">🌱 Manage Crops</a></li>
        <li><a href="admin/reports.php">📊 Reports</a></li>
        <li><a href="admin/settings.php">⚙️ Settings</a></li>
    </ul>
</div>

<?php include_once __DIR__ . '/../../includes/footer.php'; ?>
