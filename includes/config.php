<?php
// Kiểm tra xem session đã được start chưa
if (session_status() == PHP_SESSION_NONE) {
    session_start();
}

// Hiển thị lỗi để debug
error_reporting(E_ALL);
ini_set('display_errors', 1);

define('DB_HOST', 'localhost');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_NAME', 'tshop');

try {
    $pdo = new PDO("mysql:host=" . DB_HOST . ";dbname=" . DB_NAME, DB_USER, DB_PASS);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $pdo->exec("set names utf8");
    
} catch(PDOException $e) {
    die("Kết nối database thất bại: " . $e->getMessage());
}

?>