<?php
// chatbot_api.php — PHP bridge to Flask chatbot
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $message = trim($_POST['message'] ?? '');
    if (empty($message)) {
        echo json_encode(['error' => 'Message is empty']);
        exit;
    }

    $flask_url = 'http://127.0.0.1:5000/predict';
    $payload = json_encode(['query' => $message]);

    $ch = curl_init($flask_url);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_HTTPHEADER, ['Content-Type: application/json']);
    curl_setopt($ch, CURLOPT_POST, true);
    curl_setopt($ch, CURLOPT_POSTFIELDS, $payload);
    $response = curl_exec($ch);

    if (curl_errno($ch)) {
        echo json_encode(['error' => 'Cannot connect to Flask']);
        curl_close($ch);
        exit;
    }

    curl_close($ch);
    header('Content-Type: application/json');
    echo $response;
} else {
    echo json_encode(['error' => 'Invalid request']);
}
