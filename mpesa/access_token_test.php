<?php
$consumerKey = "zPtOZYOjcD4jt4Gbz2guomsiMtjZXQs47gyQ9W6n80vYBKIm";
$consumerSecret = "0cSPMlNFzc3NLqK1GwGPUVz4e7uJGICL8gmRwdOy9HBskvf9X5qGW0dFAAJKcSQy";

$url = 'https://sandbox.safaricom.co.ke/oauth/v1/generate?grant_type=client_credentials';
$credentials = base64_encode($consumerKey . ':' . $consumerSecret);

$curl = curl_init();
curl_setopt($curl, CURLOPT_URL, $url);
curl_setopt($curl, CURLOPT_HTTPHEADER, array('Authorization: Basic ' . $credentials));
curl_setopt($curl, CURLOPT_RETURNTRANSFER, true);
$response = curl_exec($curl);
curl_close($curl);

echo $response;
?>
