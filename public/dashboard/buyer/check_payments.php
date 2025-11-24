<?php
require_once __DIR__ . '/../../../config/config.php';
session_start();

header('Content-Type: application/json');

if (!isset($_SESSION['user_id'])) {
    echo json_encode(['error' => 'Not logged in']);
    exit;
}

$stmt = $pdo->prepare("
    SELECT id, order_id, amount, method, type, status, created_at 
    FROM payments 
    WHERE buyer_id = ? 
    ORDER BY created_at DESC
");
$stmt->execute([$_SESSION['user_id']]);
$payments = $stmt->fetchAll(PDO::FETCH_ASSOC);

echo json_encode($payments);
?>
