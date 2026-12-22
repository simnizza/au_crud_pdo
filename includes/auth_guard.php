<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

function e(mixed $value): string {
    return htmlspecialchars((string)($value ?? ''), ENT_QUOTES, 'UTF-8');
}

function requireLogin(): void {
    if (empty($_SESSION['user_id'])) {
        header("Location: ../auth/login.php");
        exit;
    }
}

function requireRole(string $requiredRole): void {
    requireLogin();
    if (($_SESSION['role'] ?? '') !== $requiredRole) {
        http_response_code(403);
        die('<div style="font-family:sans-serif;max-width:480px;margin:50px auto;padding:20px;border:1px solid #dc2626;background:#fef2f2;border-radius:8px;text-align:center;"><h2 style="color:#dc2626;">403 - Access Denied</h2><p>អ្នកមិនមានសិទ្ធិ (Authorization) អនុវត្តមុខងារនេះទេ!</p><a href="../products/index.php">&larr; ត្រឡប់ក្រោយ</a></div>');
    }
}