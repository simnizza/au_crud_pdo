<?php
session_start();
require_once '../config/db.php';
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username'] ?? '');
    $email    = filter_input(INPUT_POST, 'email', FILTER_VALIDATE_EMAIL);
    $password = $_POST['password'] ?? '';
    $role     = $_POST['role'] ?? 'staff';

    if (strlen($username) < 3) $errors[] = "ឈ្មោះអ្នកប្រើត្រូវមានយ៉ាងតិច ៣ តួអក្សរ។";
    if (!$email) $errors[] = "ទម្រង់អ៊ីមែលមិនត្រឹមត្រូវទេ។";
    if (strlen($password) < 6) $errors[] = "ពាក្យសម្ងាត់ត្រូវមានយ៉ាងតិច ៦ តួអក្សរ។";
    if (!in_array($role, ['admin', 'staff'], true)) $role = 'staff';

    if (empty($errors)) {
        $check = $pdo->prepare("SELECT user_id FROM users WHERE username = :u OR email = :e");
        $check->execute([':u' => $username, ':e' => $email]);
        if ($check->fetch()) {
            $errors[] = "ឈ្មោះអ្នកប្រើ ឬអ៊ីមែលមានរួចហើយ!";
        } else {
            $hash = password_hash($password, PASSWORD_DEFAULT);
            $stmt = $pdo->prepare("INSERT INTO users (username, email, password_hash, role) VALUES (:u, :e, :p, :r)");
            $stmt->execute([':u' => $username, ':e' => $email, ':p' => $hash, ':r' => $role]);
            header("Location: login.php?registered=1");
            exit;
        }
    }
}
?>
<!DOCTYPE html>
<html lang="km">
<head>
<meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Register</title>
<style>body{font-family:sans-serif;background:#f1f5f9;padding:20px}.card{max-width:420px;margin:auto;background:#fff;padding:24px;border-radius:10px;box-shadow:0 4px 12px rgba(0,0,0,.1)}h2{color:#1e3a8a;text-align:center;margin-top:0}label{display:block;margin-top:10px;font-weight:bold}input,select{width:100%;padding:9px;margin-top:4px;border:1px solid #cbd5e1;border-radius:6px;box-sizing:border-box}button{width:100%;margin-top:16px;padding:10px;background:#1e3a8a;color:#fff;border:none;border-radius:6px;cursor:pointer}.err{background:#fef2f2;color:#dc2626;padding:10px;border-radius:6px;margin-bottom:10px}.link{text-align:center;margin-top:14px;font-size:14px}</style>
</head>
<body><div class="card">
<h2>ចុះឈ្មោះគណនីថ្មី (Register)</h2>
<?php if ($errors): ?><div class="err"><?php foreach ($errors as $err) echo "<div>• ".htmlspecialchars($err)."</div>"; ?></div><?php endif; ?>
<form method="POST">
  <label>ឈ្មោះអ្នកប្រើ៖</label><input type="text" name="username" value="<?= htmlspecialchars($_POST['username'] ?? '') ?>" required>
  <label>អ៊ីមែល៖</label><input type="email" name="email" value="<?= htmlspecialchars($_POST['email'] ?? '') ?>" required>
  <label>ពាក្យសម្ងាត់៖</label><input type="password" name="password" required>
  <label>តួនាទី (Role):</label><select name="role"><option value="staff">Staff</option><option value="admin">Admin</option></select>
  <button type="submit">ចុះឈ្មោះ (Register)</button>
</form>
<div class="link">មានគណនីរួចហើយ? <a href="login.php">ចូលប្រព័ន្ធ</a></div>
</div></body></html>