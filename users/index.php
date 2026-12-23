<?php
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/auth_guard.php';

requireLogin();

$role = $_SESSION['role'] ?? 'staff';
$username = $_SESSION['username'] ?? 'User';
$error = '';
$success = '';

if ($role !== 'admin') {
    http_response_code(403);
    $error = 'Admin access is required to manage users.';
}

if ($role === 'admin' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    $userId = (int)($_POST['user_id'] ?? 0);
    $newUsername = trim($_POST['username'] ?? '');
    $newRole = ($_POST['role'] ?? 'staff') === 'admin' ? 'admin' : 'staff';
    $password = $_POST['password'] ?? '';

    if ($action === 'add') {
        if ($newUsername === '' || strlen($password) < 4) {
            $error = 'Username is required and password must be at least 4 characters.';
        } else {
            $hash = password_hash($password, PASSWORD_DEFAULT);
            $stmt = $pdo->prepare("INSERT INTO users (username, password, role) VALUES (?, ?, ?)");
            $stmt->execute([$newUsername, $hash, $newRole]);
            $success = 'User created.';
        }
    } elseif ($action === 'role' && $userId > 0) {
        $stmt = $pdo->prepare("UPDATE users SET role = ? WHERE user_id = ?");
        $stmt->execute([$newRole, $userId]);
        $success = 'User role updated.';
    } elseif ($action === 'delete' && $userId > 0) {
        if ((int)($_SESSION['user_id'] ?? 0) === $userId) {
            $error = 'You cannot delete your own logged-in account.';
        } else {
            $stmt = $pdo->prepare("DELETE FROM users WHERE user_id = ?");
            $stmt->execute([$userId]);
            $success = 'User deleted.';
        }
    }
}

$users = ($role === 'admin')
    ? $pdo->query("SELECT user_id, username, role FROM users ORDER BY user_id DESC")->fetchAll()
    : [];
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Users · StockPulse</title>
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
    form.grid { display: grid; grid-template-columns: 1.5fr 1.5fr 1fr auto; gap: 10px; align-items: end; }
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
      white-space: nowrap;
    }
    .btn.danger { background: var(--danger-soft); color: var(--danger); padding: 6px 10px; font-size: 13px; }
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
      <a href="../categories/index.php">Categories</a>
      <?php if ($role === 'admin'): ?><a class="active" href="index.php">Users</a><?php endif; ?>
      <a href="../auth/logout.php">Log out</a>
    </nav>
  </header>

  <main>
    <div style="display:flex;justify-content:space-between;align-items:baseline;flex-wrap:wrap;gap:8px;margin-bottom:16px;">
      <h1 style="margin:0;font-size:24px;">Users</h1>
      <span style="color:var(--muted);font-size:14px;"><?= e($username) ?> (<?= e($role) ?>)</span>
    </div>

    <?php if ($success): ?><div class="alert ok"><?= e($success) ?></div><?php endif; ?>
    <?php if ($error): ?><div class="alert err"><?= e($error) ?></div><?php endif; ?>

    <?php if ($role === 'admin'): ?>
      <div class="box">
        <strong style="display:block;margin-bottom:10px;">Add User</strong>
        <form class="grid" method="post" action="index.php">
          <input type="hidden" name="action" value="add">
          <div>
            <label>Username</label>
            <input type="text" name="username" required placeholder="e.g. staff02">
          </div>
          <div>
            <label>Password</label>
            <input type="password" name="password" required minlength="4">
          </div>
          <div>
            <label>Role</label>
            <select name="role">
              <option value="staff">staff</option>
              <option value="admin">admin</option>
            </select>
          </div>
          <button class="btn" type="submit">+ Add</button>
        </form>
      </div>

      <div class="box">
        <table>
          <thead><tr><th>ID</th><th>Username</th><th>Role</th><th>Actions</th></tr></thead>
          <tbody>
            <?php foreach ($users as $u): ?>
              <tr>
                <td><?= (int)$u['user_id'] ?></td>
                <td><?= e($u['username']) ?></td>
                <td><?= e($u['role']) ?></td>
                <td>
                  <div class="actions">
                    <form method="post" action="index.php" style="margin:0;display:flex;gap:6px;">
                      <input type="hidden" name="action" value="role">
                      <input type="hidden" name="user_id" value="<?= (int)$u['user_id'] ?>">
                      <select name="role" style="width:auto;padding:5px 8px;">
                        <option value="staff" <?= $u['role'] === 'staff' ? 'selected' : '' ?>>staff</option>
                        <option value="admin" <?= $u['role'] === 'admin' ? 'selected' : '' ?>>admin</option>
                      </select>
                      <button class="btn" type="submit" style="padding:5px 10px;font-size:13px;">Save</button>
                    </form>
                    <form method="post" action="index.php" onsubmit="return confirm('Delete this user?');" style="margin:0;">
                      <input type="hidden" name="action" value="delete">
                      <input type="hidden" name="user_id" value="<?= (int)$u['user_id'] ?>">
                      <button class="btn danger" type="submit">Delete</button>
                    </form>
                  </div>
                </td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    <?php endif; ?>
  </main>
</body>
</html>