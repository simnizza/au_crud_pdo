<div style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:10px;border-bottom:2px solid #1e3a8a;padding-bottom:10px;margin-bottom:15px;">
  <div style="display:flex;gap:8px;flex-wrap:wrap;">
    <a href="../products/index.php" style="padding:7px 12px;background:#1e3a8a;color:#fff;text-decoration:none;border-radius:6px;font-size:13px;">📦 ទំនិញ (Products)</a>
    <a href="../categories/index.php" style="padding:7px 12px;background:#0284c7;color:#fff;text-decoration:none;border-radius:6px;font-size:13px;">🏷️ ប្រភេទ (Categories)</a>
    <?php if (($_SESSION['role'] ?? '') === 'admin'): ?>
      <a href="../users/index.php" style="padding:7px 12px;background:#0d9488;color:#fff;text-decoration:none;border-radius:6px;font-size:13px;">👥 អ្នកប្រើប្រាស់ (Users)</a>
    <?php endif; ?>
  </div>
  <div style="font-size:13px;">
    អ្នកប្រើ៖ <b><?= e($_SESSION['username']) ?></b>
    <span style="background:#e0f2fe;color:#0369a1;padding:2px 8px;border-radius:12px;font-weight:bold;"><?= e(strtoupper($_SESSION['role'])) ?></span>
    <a href="../auth/logout.php" style="margin-left:8px;padding:6px 10px;background:#dc2626;color:#fff;text-decoration:none;border-radius:6px;">ចាកចេញ</a>
  </div>
</div>