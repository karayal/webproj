<?php
$host = 'localhost';
$db   = 'web1222545_db';
$user = 'web1222545_dbuser';
$pass = 'aPQS*mhG6P';

try {
    $pdo = new PDO("mysql:host=$host;dbname=$db;charset=utf8mb4", $user, $pass);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
} catch(PDOException $e) {
    error_log("DB Error: " . $e->getMessage());
    die("Connection failed");
}
?>