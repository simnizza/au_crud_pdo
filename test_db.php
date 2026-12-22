<?php
require_once 'config/db.php';
$c = $pdo->query("SELECT COUNT(*) FROM categories")->fetchColumn();
$p = $pdo->query("SELECT COUNT(*) FROM products")->fetchColumn();
echo "✓ PDO ជោគជ័យ! Categories: $c | Products: $p";