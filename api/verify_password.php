<?php
require_once __DIR__ . '/../includes/functions.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    json_response(['ok' => false, 'error' => 'روش درخواست نامعتبر است.'], 405);
}

if (!csrf_verify($_POST['csrf'] ?? null)) {
    json_response(['ok' => false, 'error' => 'نشست شما منقضی شده. صفحه را رفرش کنید.'], 403);
}

$id = trim((string)($_POST['id'] ?? ''));
$password = (string)($_POST['password'] ?? '');

if ($id === '' || $password === '') {
    json_response(['ok' => false, 'error' => 'رمز عبور را وارد کنید.'], 400);
}

$pdo = get_db();
$stmt = $pdo->prepare('SELECT * FROM uploads WHERE id = ?');
$stmt->execute([$id]);
$row = $stmt->fetch();

if (!$row) {
    json_response(['ok' => false, 'error' => 'فایل یافت نشد یا منقضی شده است.'], 404);
}

if (strtotime($row['expires_at']) <= time()) {
    purge_upload($pdo, $row);
    json_response(['ok' => false, 'error' => 'این فایل منقضی شده و حذف شده است.'], 404);
}

if (empty($row['password_hash'])) {
    json_response(['ok' => true, 'token' => derive_access_token($id, 'no-pass')]);
}

if (!empty($row['locked_until']) && strtotime($row['locked_until']) > time()) {
    $mins = ceil((strtotime($row['locked_until']) - time()) / 60);
    json_response(['ok' => false, 'error' => "به دلیل تلاش‌های ناموفق زیاد، لطفا $mins دقیقه دیگر دوباره تلاش کنید."], 429);
}

if (password_verify($password, $row['password_hash'])) {
    $upd = $pdo->prepare('UPDATE uploads SET password_attempts = 0, locked_until = NULL WHERE id = ?');
    $upd->execute([$id]);

    json_response([
        'ok' => true,
        'token' => derive_access_token($id, $row['password_hash']),
    ]);
}

$attempts = (int)$row['password_attempts'] + 1;
$lockedUntil = null;
if ($attempts >= MAX_PASSWORD_ATTEMPTS) {
    $lockedUntil = date('Y-m-d H:i:s', time() + (PASSWORD_LOCK_MINUTES * 60));
    $attempts = 0;
}
$upd = $pdo->prepare('UPDATE uploads SET password_attempts = ?, locked_until = ? WHERE id = ?');
$upd->execute([$attempts, $lockedUntil, $id]);

if ($lockedUntil) {
    json_response(['ok' => false, 'error' => 'تلاش‌های ناموفق زیاد. حساب برای ' . PASSWORD_LOCK_MINUTES . ' دقیقه قفل شد.'], 429);
}

json_response(['ok' => false, 'error' => 'رمز عبور اشتباه است.'], 401);
