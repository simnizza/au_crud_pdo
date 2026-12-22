<?php
session_start();
require_once '../config/db.php';

if (!empty($_SESSION['user_id'])) {
    header("Location: ../products/index.php");
    exit;
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';

    $stmt = $pdo->prepare("SELECT user_id, username, password_hash, role FROM users WHERE username = :u LIMIT 1");
    $stmt->execute([':u' => $username]);
    $user = $stmt->fetch();

    if ($user && password_verify($password, $user['password_hash'])) {
        session_regenerate_id(true);
        $_SESSION['user_id']  = $user['user_id'];
        $_SESSION['username'] = $user['username'];
        $_SESSION['role']     = $user['role'];
        header("Location: ../products/index.php");
        exit;
    } else {
        $error = "ឈ្មោះអ្នកប្រើ ឬពាក្យសម្ងាត់មិនត្រឹមត្រូវ!";
    }
}
?>
<!DOCTYPE html>
<html lang="km">
<head>
<meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Login</title>
<style>body{font-family:sans-serif;background:#f1f5f9;padding:20px}.card{max-width:400px;margin:auto;background:#fff;padding:24px;border-radius:10px;box-shadow:0 4px 12px rgba(0,0,0,.1)}h2{color:#1e3a8a;text-align:center;margin-top:0}label{display:block;margin-top:12px;font-weight:bold}input{width:100%;padding:9px;margin-top:5px;border:1px solid #cbd5e1;border-radius:6px;box-sizing:border-box}button{width:100%;margin-top:18px;padding:10px;background:#059669;color:#fff;border:none;border-radius:6px;cursor:pointer}.err{background:#fef2f2;color:#dc2626;padding:10px;border-radius:6px;margin-bottom:10px;text-align:center}.ok{background:#f0fdf4;color:#059669;padding:10px;border-radius:6px;margin-bottom:10px;text-align:center}.link{text-align:center;margin-top:15px;font-size:14px}</style>
</head>
<body><div class="card">
<h2>ចូលប្រព័ន្ធគ្រប់គ្រងស្តុក</h2>
<?php if (isset($_GET['registered'])): ?><div class="ok">ចុះឈ្មោះជោគជ័យ! សូមចូលប្រព័ន្ធ។</div><?php endif; ?>
<?php if ($error): ?><div class="err"><?= htmlspecialchars($error) ?></div><?php endif; ?>
<form method="POST">
  <label>ឈ្មោះអ្នកប្រើ៖</label><input type="text" name="username" required>
  <label>ពាក្យសម្ងាត់៖</label><input type="password" name="password" required>
  <button type="submit">ចូលប្រព័ន្ធ (Login)</button>
</form>
<div class="link">មិនទាន់មានគណនី? <a href="register.php">ចុះឈ្មោះនៅទីនេះ</a></div>
</div></body></html>