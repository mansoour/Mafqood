<?php
// db.php

$host = "localhost";
$dbname = "mafqood_db";
$username = "root";
$password = "";

// إنشاء اتصال PDO
try {
    $pdo = new PDO("mysql:host=$host;dbname=$dbname;charset=utf8mb4", $username, $password);
    
    // تفعيل وضع الأخطاء
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    
    // تفعيل fetch associative
    $pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);

} catch (PDOException $e) {
    die("Database Connection Failed: " . $e->getMessage());
}
// API keys and shared helper functions
require_once __DIR__ . '/keys.php';
require_once __DIR__ . '/../includes/functions.php';
?>