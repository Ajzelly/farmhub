<?php
require_once __DIR__ . '/config/config.php';

// Change values if you want different username/password
$username = "SystemAdmin";
$password = "admin123"; 
$role = "admin";

// Hash the password
$hashedPassword = password_hash($password, PASSWORD_DEFAULT);

$stmt = $pdo->prepare("INSERT INTO users (username, password, role) VALUES (?, ?, ?)");
$stmt->execute([$username, $hashedPassword, $role]);

echo "✅ Admin user created successfully!";
