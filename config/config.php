<?php
// config/config.php

$host = 'localhost';
$db   = 'farmhub_db';
$user = 'root';
$pass = '';
$charset = 'utf8mb4';

$dsn = "mysql:host=$host;dbname=$db;charset=$charset";

$options = [
    PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    PDO::ATTR_EMULATE_PREPARES   => false,
];

try {
    $pdo = new PDO($dsn, $user, $pass, $options);
} catch (PDOException $e) {
    die("Database connection failed: " . $e->getMessage());
}

// CORRECT CREDENTIALS FROM YOUR DARAJA PORTAL (COPY-PASTE THIS)
define('MPESA_CONSUMER_KEY', 'zPtOZYOjcD4jt4Gbz2guomsiMtjZXQs47gyQ9W6n80vYBKIm');
define('MPESA_CONSUMER_SECRET', '0cSPMlNFzc3NLqK1GwGPUVz4e7uJGICL8gmRwdOy9HBskvf9X5qGW0dFAAJKcSQy');  // ← FIXED: added SQy
define('MPESA_SHORTCODE', '174379');
define('MPESA_PASSKEY', 'bfb279f9aa9bdbcf158e97dd71a467cd2e0c893059b10f78e6b72ada1ed2c919');
define('MPESA_CALLBACK_URL', 'http://localhost/farmhub/mpesa/callback_url.php');
?>