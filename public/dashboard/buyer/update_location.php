<?php
session_start();
require_once __DIR__ . '/../../../config/config.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['order_id'], $_POST['location'])) {
    $stmt = $pdo->prepare("UPDATE orders SET location = ? WHERE id = ? AND buyer_id = ?");
    $stmt->execute([$_POST['location'], $_POST['order_id'], $_SESSION['user_id']]);
}
header("Location: orders.php");
exit;
?>
