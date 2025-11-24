<?php
header('Content-Type: application/json');
require_once __DIR__ . '/../config/config.php';
date_default_timezone_set('Africa/Nairobi');

$phone    = preg_replace('/\D/', '', $_POST['phone'] ?? '');
$amount   = (int)($_POST['amount'] ?? 0);
$order_id = $_POST['order_id'] ?? 'unknown';

if (!$phone || !$amount) {
    echo json_encode(['success' => false, 'error' => 'Invalid input']);
    exit;
}

// Format phone
if (substr($phone, 0, 1) === '0') $phone = '254' . substr($phone, 1);
elseif (strlen($phone) === 9) $phone = '254' . $phone;

// Get Access Token (with retry)
function getAccessToken() {
    $url = 'https://sandbox.safaricom.co.ke/oauth/v1/generate?grant_type=client_credentials';
    $credentials = base64_encode(MPESA_CONSUMER_KEY . ':' . MPESA_CONSUMER_SECRET);
    $ch = curl_init($url);
    curl_setopt($ch, CURLOPT_HTTPHEADER, ['Authorization: Basic ' . $credentials]);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
    $result = curl_exec($ch);
    curl_close($ch);
    $data = json_decode($result, true);
    return $data['access_token'] ?? null;
}

$access_token = getAccessToken();
if (!$access_token) {
    echo json_encode(['success' => false, 'error' => 'Failed to get token']);
    exit;
}

// Generate Password
$timestamp = date('YmdHis');
$password = base64_encode(MPESA_SHORTCODE . MPESA_PASSKEY . $timestamp);

// STK Push
$url = 'https://sandbox.safaricom.co.ke/mpesa/stkpush/v1/processrequest';

$post_data = [
    'BusinessShortCode' => MPESA_SHORTCODE,
    'Password'          => $password,
    'Timestamp'         => $timestamp,
    'TransactionType'   => 'CustomerPayBillOnline',
    'Amount'            => $amount,
    'PartyA'            => $phone,
    'PartyB'            => MPESA_SHORTCODE,
    'PhoneNumber'       => $phone,
    'CallBackURL'       => MPESA_CALLBACK_URL,
    'AccountReference'  => 'FarmHub-' . $order_id,
    'TransactionDesc'   => '30% Deposit - Order #' . $order_id
];

$ch = curl_init($url);
curl_setopt($ch, CURLOPT_HTTPHEADER, [
    'Content-Type: application/json',
    'Authorization: Bearer ' . $access_token
]);
curl_setopt($ch, CURLOPT_POST, true);
curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($post_data));
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
$response = curl_exec($ch);
$err = curl_error($ch);
curl_close($ch);

if ($err) {
    echo json_encode(['success' => false, 'error' => 'cURL Error: ' . $err]);
    exit;
}

$result = json_decode($response, true);

if (isset($result['ResponseCode']) && $result['ResponseCode'] == '0') {
    echo json_encode([
        'success' => true,
        'message' => 'STK Push sent! Check your phone.',
        'checkout_id' => $result['CheckoutRequestID']
    ]);
} else {
    echo json_encode([
        'success' => false,
        'error' => 'STK Push failed',
        'details' => $result
    ]);
}
?>