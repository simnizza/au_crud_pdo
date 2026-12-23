<?php
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/auth_guard.php';

requireLogin();

$role = $_SESSION['role'] ?? 'staff';
$username = $_SESSION['username'] ?? 'User';
$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    $id = (int)($_POST['product_id'] ?? 0);
    $name = trim($_POST['product_name'] ?? '');
    $categoryId = (int)($_POST['category_id'] ?? 0);
    $price = (float)($_POST['price'] ?? 0);
    $stock = (int)($_POST['stock'] ?? 0);

    if ($action === 'add') {
        if ($name === '' || $categoryId <= 0 || $price < 0 || $stock < 0) {
            $error = 'Please enter a valid product name, category, price, and stock.';
        } else {
            $stmt = $pdo->prepare("INSERT INTO products (product_name, category_id, price, stock) VALUES (?, ?, ?, ?)");
            $stmt->execute([$name, $categoryId, $price, $stock]);
            $success = 'Product added successfully.';
        }
    } elseif ($action === 'edit' && $id > 0) {
        if ($name === '' || $categoryId <= 0 || $price < 0 || $stock < 0) {
            $error = 'Please enter valid product details.';
        } else {
            $stmt = $pdo->prepare("UPDATE products SET product_name = ?, category_id = ?, price = ?, stock = ? WHERE product_id = ?");
            $stmt->execute([$name, $categoryId, $price, $stock, $id]);
            $success = 'Product updated successfully.';
        }
    } elseif ($action === 'restock' && $id > 0) {
        $addQty = max(1, (int)($_POST['add_stock'] ?? 5));
        $stmt = $pdo->prepare("UPDATE products SET stock = stock + ? WHERE product_id = ?");
        $stmt->execute([$addQty, $id]);
        $success = "Added {$addQty} units to stock.";
    } elseif ($action === 'delete' && $id > 0) {
        $stmt = $pdo->prepare("DELETE FROM products WHERE product_id = ?");
        $stmt->execute([$id]);
        $success = 'Product deleted.';
    }
}

$categories = $pdo->query("SELECT category_id, category_name FROM categories ORDER BY category_name ASC")->fetchAll();

$products = $pdo->query("
    SELECT p.product_id, p.product_name, p.category_id, p.price, p.stock, c.category_name
    FROM products p
    LEFT JOIN categories c ON p.category_id = c.category_id
    ORDER BY p.product_id DESC
")->fetchAll();

$editProduct = null;
if (isset($_GET['edit'])) {
    $editId = (int)$_GET['edit'];
    $stmt = $pdo->prepare("SELECT * FROM products WHERE product_id = ?");
    $stmt->execute([$editId]);
    $editProduct = $stmt->fetch();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Products · StockPulse</title>
  <style>
    :root {
      --bg: #f6f5f0;
      --surface: #fffdf9;
      --ink: #1c2421;
      --muted: #5c6661;
      --line: #e3dfd5;
      --accent: #0f766e;
      --accent-soft: #e6f4f1;
      --danger: #b91c1c;
      --danger-soft: #fee2e2;
      --warn: #92400e;
      --warn-soft: #fef3c7;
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
    .box { background: var(--surface); border: 1px solid var(--line); border-radius: 14px; padding: 18px; margin-bottom: 16px; }
    .alert { padding: 10px 14px; border-radius: 8px; font-size: 14px; margin-bottom: 14px; }
    .alert.ok { background: var(--accent-soft); color: var(--accent); }
    .alert.err { background: var(--danger-soft); color: var(--danger); }
    form.grid { display: grid; grid-template-columns: 2fr 1.5fr 1fr 1fr auto; gap: 10px; align-items: end; }
    label { display: block; font-size: 12px; color: var(--muted); margin-bottom: 4px; }
    input, select {
      width: 100%;
      padding: 9px 11px;
      border: 1px solid var(--line);
      border-radius: 8px;
      font-size: 14px;
      background: #fff;
    }
    .btn {
      background: var(--accent);
      color: #fff;
      border: none;
      padding: 9px 15px;
      border-radius: 8px;
      font-weight: 600;
      font-size: 14px;
      cursor: pointer;
      text-decoration: none;
      display: inline-block;
      white-space: nowrap;
    }
    .btn.soft { background: var(--accent-soft); color: var(--accent); padding: 6px 10px; font-size: 13px; }
    .btn.warn { background: var(--warn-soft); color: var(--warn); padding: 6px 10px; font-size: 13px; }
    .btn.danger { background: var(--danger-soft); color: var(--danger); padding: 6px 10px; font-size: 13px; }
    table { width: 100%; border-collapse: collapse; font-size: 14px; }
    th, td { padding: 10px 8px; border-bottom: 1px solid var(--line); text-align: left; }
    .actions { display: flex; gap: 6px; flex-wrap: wrap; align-items: center; }
    .badge-low { background: var(--warn-soft); color: var(--warn); padding: 2px 8px; border-radius: 999px; font-size: 12px; font-weight: 600; }
    @media (max-width: 900px) { form.grid { grid-template-columns: 1fr 1fr; } }
  </style>
</head>
<body>
  <header>
    <div class="brand">StockPulse · AU</div>
    <nav>
      <a href="../dashboard.php">Overview</a>
      <a class="active" href="index.php">Products</a>
      <a href="../categories/index.php">Categories</a>
      <?php if ($role === 'admin'): ?><a href="../users/index.php">Users</a><?php endif; ?>
      <a href="../auth/logout.php">Log out</a>
    </nav>
  </header>

  <main>
    <div style="display:flex;justify-content:space-between;align-items:baseline;flex-wrap:wrap;gap:8px;margin-bottom:16px;">
      <h1 style="margin:0;font-size:24px;">Products</h1>
      <span style="color:var(--muted);font-size:14px;"><?= e($username) ?> (<?= e($role) ?>)</span>
    </div>

    <?php if ($success): ?><div class="alert ok"><?= e($success) ?></div><?php endif; ?>
    <?php if ($error): ?><div class="alert err"><?= e($error) ?></div><?php endif; ?>

    <div class="box">
      <strong style="display:block;margin-bottom:10px;"><?= $editProduct ? 'Edit Product' : 'Add Product' ?></strong>
      <form class="grid" method="post" action="index.php">
        <input type="hidden" name="action" value="<?= $editProduct ? 'edit' : 'add' ?>">
        <?php if ($editProduct): ?>
          <input type="hidden" name="product_id" value="<?= (int)$editProduct['product_id'] ?>">
        <?php endif; ?>
        <div>
          <label>Product Name</label>
          <input type="text" name="product_name" required value="<?= e($editProduct['product_name'] ?? '') ?>" placeholder="e.g. Logitech Mouse">
        </div>
        <div>
          <label>Category</label>
          <select name="category_id" required>
            <option value="">Select category</option>
            <?php foreach ($categories as $cat): ?>
              <?php $selected = ((int)($editProduct['category_id'] ?? 0) === (int)$cat['category_id']) ? 'selected' : ''; ?>
              <option value="<?= (int)$cat['category_id'] ?>" <?= $selected ?>><?= e($cat['category_name']) ?></option>
            <?php endforeach; ?>
          </select>
        </div>
        <div>
          <label>Price ($)</label>
          <input type="number" step="0.01" min="0" name="price" required value="<?= e((string)($editProduct['price'] ?? '0.00')) ?>">
        </div>
        <div>
          <label>Stock</label>
          <input type="number" min="0" name="stock" required value="<?= e((string)($editProduct['stock'] ?? '0')) ?>">
        </div>
        <div style="display:flex;gap:6px;">
          <button class="btn" type="submit"><?= $editProduct ? 'Save' : '+ Add' ?></button>
          <?php if ($editProduct): ?><a class="btn soft" href="index.php">Cancel</a><?php endif; ?>
        </div>
      </form>
    </div>

    <div class="box">
      <table>
        <thead>
          <tr><th>ID</th><th>Product</th><th>Category</th><th>Price</th><th>Stock</th><th>Actions</th></tr>
        </thead>
        <tbody>
          <?php if (!$products): ?>
            <tr><td colspan="6" style="color:var(--muted);">No products yet.</td></tr>
          <?php else: ?>
            <?php foreach ($products as $p): ?>
              <tr>
                <td><?= (int)$p['product_id'] ?></td>
                <td><?= e($p['product_name']) ?></td>
                <td><?= e($p['category_name'] ?? '—') ?></td>
                <td>$<?= number_format((float)$p['price'], 2) ?></td>
                <td>
                  <?= (int)$p['stock'] ?>
                  <?php if ((int)$p['stock'] <= 5): ?><span class="badge-low">Low</span><?php endif; ?>
                </td>
                <td>
                  <div class="actions">
                    <a class="btn soft" href="index.php?edit=<?= (int)$p['product_id'] ?>">Edit</a>
                    <form method="post" action="index.php" style="margin:0;">
                      <input type="hidden" name="action" value="restock">
                      <input type="hidden" name="product_id" value="<?= (int)$p['product_id'] ?>">
                      <input type="hidden" name="add_stock" value="5">
                      <button class="btn warn" type="submit">+5 Stock</button>
                    </form>
                    <form method="post" action="index.php" onsubmit="return confirm('Delete this product?');" style="margin:0;">
                      <input type="hidden" name="action" value="delete">
                      <input type="hidden" name="product_id" value="<?= (int)$p['product_id'] ?>">
                      <button class="btn danger" type="submit">Delete</button>
                    </form>
                  </div>
                </td>
              </tr>
            <?php endforeach; ?>
          <?php endif; ?>
        </tbody>
      </table>
    </div>
  </main>
</body>
</html>