<?php
require_once __DIR__ . '/../config/config.php';

$json = file_get_contents('php://input');
$data = json_decode($json, true);

// Log everything
file_put_contents(__DIR__ . '/callback_log.json', date('Y-m-d H:i:s') . " | " . $json . "\n", FILE_APPEND);

if (!isset($data['Body']['stkCallback'])) {
    http_response_code(400);
    exit;
}

$resultCode = $data['Body']['stkCallback']['ResultCode'];
$checkoutRequestID = $data['Body']['stkCallback']['CheckoutRequestID'];

if ($resultCode == 0) {
    $items = $data['Body']['stkCallback']['CallbackMetadata']['Item'];
    $amount = $phone = $receipt = null;
    foreach ($items as $item) {
        if ($item['Name'] === 'Amount') $amount = $item['Value'];
        if ($item['Name'] === 'MpesaReceiptNumber') $receipt = $item['Value'];
        if ($item['Name'] === 'PhoneNumber') $phone = $item['Value'];
    }

    // Save payment
    $stmt = $pdo->prepare("INSERT INTO payments (order_id, phone, amount, mpesa_reference, status) VALUES (?, ?, ?, ?, 'completed') ON DUPLICATE KEY UPDATE status='completed', mpesa_reference=?");
    $stmt->execute([$checkoutRequestID, $phone, $amount, $receipt, $receipt]);

    // Update order to "deposited"
    $stmt = $pdo->prepare("UPDATE orders SET status='deposited' WHERE id = (SELECT order_id FROM payments WHERE mpesa_reference=? LIMIT 1)");
    $stmt->execute([$receipt]);
}

echo json_encode(['ResultCode' => 0, 'ResultDesc' => 'Accepted']);
?>