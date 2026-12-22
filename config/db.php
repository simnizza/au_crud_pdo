<?php
$host    = 'localhost';
$db      = 'au_inventory_db';
$user    = 'root';
$pass    = '';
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
    error_log('DB Connection Error: ' . $e->getMessage());
    die('មិនអាចតភ្ជាប់ទៅកាន់មូលដ្ឋានទិន្នន័យបានទេ! សូមពិនិត្យ XAMPP MySQL។');
}