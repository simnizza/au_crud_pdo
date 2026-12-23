<?php
require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/includes/auth_guard.php';

requireLogin();

$productCount = (int)$pdo->query("SELECT COUNT(*) FROM products")->fetchColumn();
$categoryCount = (int)$pdo->query("SELECT COUNT(*) FROM categories")->fetchColumn();
$totalStock = (int)$pdo->query("SELECT COALESCE(SUM(stock), 0) FROM products")->fetchColumn();
$lowStockCount = (int)$pdo->query("SELECT COUNT(*) FROM products WHERE stock <= 5")->fetchColumn();
$inventoryValue = (float)$pdo->query("SELECT COALESCE(SUM(price * stock), 0) FROM products")->fetchColumn();

$latestProducts = $pdo->query("
    SELECT p.product_id, p.product_name, p.price, p.stock, c.category_name
    FROM products p
    LEFT JOIN categories c ON p.category_id = c.category_id
    ORDER BY p.product_id DESC
    LIMIT 5
")->fetchAll();

$categoryBreakdown = $pdo->query("
    SELECT c.category_name, COUNT(p.product_id) AS item_count
    FROM categories c
    LEFT JOIN products p ON c.category_id = p.category_id
    GROUP BY c.category_id, c.category_name
    ORDER BY item_count DESC, c.category_name ASC
")->fetchAll();

$lowStockProducts = $pdo->query("
    SELECT p.product_id, p.product_name, p.stock, c.category_name
    FROM products p
    LEFT JOIN categories c ON p.category_id = c.category_id
    WHERE p.stock <= 5
    ORDER BY p.stock ASC, p.product_name ASC
")->fetchAll();

$role = $_SESSION['role'] ?? 'staff';
$username = $_SESSION['username'] ?? 'User';
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>StockPulse · AU Inventory</title>
  <style>
    :root {
      --bg: #f6f5f0;
      --surface: #fffdf9;
      --ink: #1c2421;
      --muted: #5c6661;
      --line: #e3dfd5;
      --accent: #0f766e;
      --accent-soft: #e6f4f1;
    }
    * { box-sizing: border-box; }
    body { margin: 0; font-family: system-ui, sans-serif; background: var(--bg); color: var(--ink); }
    header {
      background: var(--surface);
      border-bottom: 1px solid var(--line);
      padding: 14px 24px;
      display: flex;
      flex-wrap: wrap;
      justify-content: space-between;
      align-items: center;
      gap: 12px;
    }
    .brand { font-weight: 800; font-size: 18px; color: var(--accent); }
    nav { display: flex; flex-wrap: wrap; gap: 8px; }
    nav a {
      text-decoration: none;
      color: var(--ink);
      padding: 7px 12px;
      border-radius: 999px;
      font-size: 14px;
      border: 1px solid var(--line);
    }
    nav a.active { background: var(--accent); color: #fff; border-color: var(--accent); }
    main { max-width: 1120px; margin: 24px auto; padding: 0 20px; }
    .strip {
      display: flex;
      flex-wrap: wrap;
      gap: 12px;
      margin: 18px 0 22px;
    }
    .pill {
      background: var(--surface);
      border: 1px solid var(--line);
      border-radius: 12px;
      padding: 14px 18px;
      min-width: 165px;
      flex: 1;
    }
    .pill small { color: var(--muted); display: block; font-size: 12px; }
    .pill strong { font-size: 24px; }
    .panels { display: grid; grid-template-columns: 1.4fr 1fr; gap: 16px; margin-bottom: 16px; }
    .box { background: var(--surface); border: 1px solid var(--line); border-radius: 14px; padding: 18px; }
    table { width: 100%; border-collapse: collapse; font-size: 14px; }
    th, td { padding: 9px 6px; border-bottom: 1px solid var(--line); text-align: left; }
    .btn { background: var(--accent-soft); color: var(--accent); padding: 6px 12px; border-radius: 8px; text-decoration: none; font-weight: 600; font-size: 13px; }
    .bar { height: 8px; background: var(--line); border-radius: 999px; overflow: hidden; margin-top: 5px; }
    .bar > i { display: block; height: 100%; background: var(--accent); }
    @media (max-width: 820px) { .panels { grid-template-columns: 1fr; } }
  </style>
</head>
<body>
  <header>
    <div class="brand">StockPulse · AU</div>
    <nav>
      <a class="active" href="dashboard.php">Overview</a>
      <a href="products/index.php">Products</a>
      <a href="categories/index.php">Categories</a>
      <?php if ($role === 'admin'): ?><a href="users/index.php">Users</a><?php endif; ?>
      <a href="auth/logout.php">Log out</a>
    </nav>
  </header>

  <main>
    <div style="display:flex;justify-content:space-between;align-items:baseline;flex-wrap:wrap;gap:8px;">
      <h1 style="margin:0;font-size:24px;">Inventory Overview</h1>
      <span style="color:var(--muted);font-size:14px;"><?= e($username) ?> (<?= e($role) ?>)</span>
    </div>

    <div class="strip">
      <div class="pill"><small>Products</small><strong><?= $productCount ?></strong></div>
      <div class="pill"><small>Categories</small><strong><?= $categoryCount ?></strong></div>
      <div class="pill"><small>Total Stock</small><strong><?= $totalStock ?></strong></div>
      <div class="pill"><small>Low Stock (&le;5)</small><strong><?= $lowStockCount ?></strong></div>
      <div class="pill"><small>Value</small><strong>$<?= number_format($inventoryValue, 2) ?></strong></div>
    </div>

    <div class="panels">
      <div class="box">
        <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:10px;">
          <strong>Recent Items</strong>
          <a class="btn" href="products/index.php">+ Add</a>
        </div>
        <table>
          <thead><tr><th>Item</th><th>Category</th><th>Price</th><th>Stock</th></tr></thead>
          <tbody>
            <?php foreach ($latestProducts as $row): ?>
              <tr>
                <td><?= e($row['product_name']) ?></td>
                <td><?= e($row['category_name'] ?? '—') ?></td>
                <td>$<?= number_format((float)$row['price'], 2) ?></td>
                <td><?= (int)$row['stock'] ?></td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>

      <div class="box">
        <strong style="display:block;margin-bottom:12px;">Stock Share by Category</strong>
        <?php $maxCat = max(1, ...array_map(fn($r) => (int)$r['item_count'], $categoryBreakdown ?: [['item_count' => 1]])); ?>
        <?php foreach ($categoryBreakdown as $cat): ?>
          <div style="margin-bottom:12px;">
            <div style="display:flex;justify-content:space-between;font-size:14px;">
              <span><?= e($cat['category_name']) ?></span>
              <b><?= (int)$cat['item_count'] ?></b>
            </div>
            <div class="bar"><i style="width:<?= round(((int)$cat['item_count'] / $maxCat) * 100) ?>%;"></i></div>
          </div>
        <?php endforeach; ?>
      </div>
    </div>

    <div class="box">
      <strong style="display:block;margin-bottom:10px;">Needs Restock</strong>
      <table>
        <thead><tr><th>Item</th><th>Category</th><th>Stock</th><th></th></tr></thead>
        <tbody>
          <?php if (!$lowStockProducts): ?>
            <tr><td colspan="4" style="color:var(--muted);">All items are above threshold.</td></tr>
          <?php else: ?>
            <?php foreach ($lowStockProducts as $low): ?>
              <tr>
                <td><?= e($low['product_name']) ?></td>
                <td><?= e($low['category_name'] ?? '—') ?></td>
                <td><?= (int)$low['stock'] ?></td>
                <td><a class="btn" href="products/index.php">Restock</a></td>
              </tr>
            <?php endforeach; ?>
          <?php endif; ?>
        </tbody>
      </table>
    </div>
  </main>
</body>
</html>