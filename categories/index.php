<?php
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/auth_guard.php';

requireLogin();

$role = $_SESSION['role'] ?? 'staff';
$username = $_SESSION['username'] ?? 'User';
$error = '';
$success = '';

// Handle Add / Edit
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    $name = trim($_POST['category_name'] ?? '');
    $id = (int)($_POST['category_id'] ?? 0);

    if ($action === 'add') {
        if ($name === '') {
            $error = 'Category name is required.';
        } else {
            $stmt = $pdo->prepare("INSERT INTO categories (category_name) VALUES (?)");
            $stmt->execute([$name]);
            $success = 'Category added successfully.';
        }
    } elseif ($action === 'edit' && $id > 0) {
        if ($name === '') {
            $error = 'Category name cannot be empty.';
        } else {
            $stmt = $pdo->prepare("UPDATE categories SET category_name = ? WHERE category_id = ?");
            $stmt->execute([$name, $id]);
            $success = 'Category updated successfully.';
        }
    } elseif ($action === 'delete' && $id > 0) {
        $check = $pdo->prepare("SELECT COUNT(*) FROM products WHERE category_id = ?");
        $check->execute([$id]);
        if ((int)$check->fetchColumn() > 0) {
            $error = 'Cannot delete: this category still has products.';
        } else {
            $stmt = $pdo->prepare("DELETE FROM categories WHERE category_id = ?");
            $stmt->execute([$id]);
            $success = 'Category deleted.';
        }
    }
}

$categories = $pdo->query("
    SELECT c.category_id, c.category_name, COUNT(p.product_id) AS item_count
    FROM categories c
    LEFT JOIN products p ON c.category_id = p.category_id
    GROUP BY c.category_id, c.category_name
    ORDER BY c.category_id DESC
")->fetchAll();

$editCat = null;
if (isset($_GET['edit'])) {
    $editId = (int)$_GET['edit'];
    $stmt = $pdo->prepare("SELECT * FROM categories WHERE category_id = ?");
    $stmt->execute([$editId]);
    $editCat = $stmt->fetch();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Categories · StockPulse</title>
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
    form.inline { display: flex; flex-wrap: wrap; gap: 10px; align-items: center; }
    input[type="text"] {
      flex: 1;
      min-width: 220px;
      padding: 9px 12px;
      border: 1px solid var(--line);
      border-radius: 8px;
      font-size: 14px;
      background: #fff;
    }
    .btn {
      background: var(--accent);
      color: #fff;
      border: none;
      padding: 9px 16px;
      border-radius: 8px;
      font-weight: 600;
      font-size: 14px;
      cursor: pointer;
      text-decoration: none;
      display: inline-block;
    }
    .btn.soft { background: var(--accent-soft); color: var(--accent); padding: 6px 12px; font-size: 13px; }
    .btn.danger { background: var(--danger-soft); color: var(--danger); padding: 6px 12px; font-size: 13px; }
    table { width: 100%; border-collapse: collapse; font-size: 14px; }
    th, td { padding: 10px 8px; border-bottom: 1px solid var(--line); text-align: left; }
    .actions { display: flex; gap: 6px; align-items: center; }
  </style>
</head>
<body>
  <header>
    <div class="brand">StockPulse · AU</div>
    <nav>
      <a href="../dashboard.php">Overview</a>
      <a href="../products/index.php">Products</a>
      <a class="active" href="index.php">Categories</a>
      <?php if ($role === 'admin'): ?><a href="../users/index.php">Users</a><?php endif; ?>
      <a href="../auth/logout.php">Log out</a>
    </nav>
  </header>

  <main>
    <div style="display:flex;justify-content:space-between;align-items:baseline;flex-wrap:wrap;gap:8px;margin-bottom:16px;">
      <h1 style="margin:0;font-size:24px;">Categories</h1>
      <span style="color:var(--muted);font-size:14px;"><?= e($username) ?> (<?= e($role) ?>)</span>
    </div>

    <?php if ($success): ?><div class="alert ok"><?= e($success) ?></div><?php endif; ?>
    <?php if ($error): ?><div class="alert err"><?= e($error) ?></div><?php endif; ?>

    <div class="box">
      <strong style="display:block;margin-bottom:10px;"><?= $editCat ? 'Edit Category' : 'Add New Category' ?></strong>
      <form class="inline" method="post" action="index.php">
        <input type="hidden" name="action" value="<?= $editCat ? 'edit' : 'add' ?>">
        <?php if ($editCat): ?>
          <input type="hidden" name="category_id" value="<?= (int)$editCat['category_id'] ?>">
        <?php endif; ?>
        <input type="text" name="category_name" placeholder="e.g. Printers, Accessories..." value="<?= e($editCat['category_name'] ?? '') ?>" required>
        <button class="btn" type="submit"><?= $editCat ? 'Update Category' : '+ Add Category' ?></button>
        <?php if ($editCat): ?>
          <a class="btn soft" href="index.php">Cancel</a>
        <?php endif; ?>
      </form>
    </div>

    <div class="box">
      <table>
        <thead>
          <tr><th>ID</th><th>Category Name</th><th>Products</th><th>Actions</th></tr>
        </thead>
        <tbody>
          <?php if (!$categories): ?>
            <tr><td colspan="4" style="color:var(--muted);">No categories found.</td></tr>
          <?php else: ?>
            <?php foreach ($categories as $cat): ?>
              <tr>
                <td><?= (int)$cat['category_id'] ?></td>
                <td><?= e($cat['category_name']) ?></td>
                <td><?= (int)$cat['item_count'] ?></td>
                <td>
                  <div class="actions">
                    <a class="btn soft" href="index.php?edit=<?= (int)$cat['category_id'] ?>">Edit</a>
                    <form method="post" action="index.php" onsubmit="return confirm('Delete this category?');" style="margin:0;">
                      <input type="hidden" name="action" value="delete">
                      <input type="hidden" name="category_id" value="<?= (int)$cat['category_id'] ?>">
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