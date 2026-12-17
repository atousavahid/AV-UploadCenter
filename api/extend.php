<?php
require_once __DIR__ . '/../includes/functions.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    json_response(['ok' => false, 'error' => 'روش درخواست نامعتبر است.'], 405);
}

if (!csrf_verify($_POST['csrf'] ?? null)) {
    json_response(['ok' => false, 'error' => 'نشست شما منقضی شده. صفحه را رفرش کنید.'], 403);
}

$id = trim((string)($_POST['id'] ?? ''));
$token = trim((string)($_POST['token'] ?? ''));
$days = (int)($_POST['days'] ?? 0);

if ($id === '' || $token === '' || !array_key_exists($days, EXPIRY_OPTIONS)) {
    json_response(['ok' => false, 'error' => 'اطلاعات ناقص یا نامعتبر است.'], 400);
}

$pdo = get_db();
$stmt = $pdo->prepare('SELECT * FROM uploads WHERE id = ?');
$stmt->execute([$id]);
$row = $stmt->fetch();

if (!$row) {
    json_response(['ok' => false, 'error' => 'فایل یافت نشد یا قبلا حذف شده.'], 404);
}

if (!hash_equals($row['delete_token'], $token)) {
    json_response(['ok' => false, 'error' => 'شما مجاز به تغییر این فایل نیستید.'], 403);
}

if (strtotime($row['expires_at']) <= time()) {
    purge_upload($pdo, $row);
    json_response(['ok' => false, 'error' => 'این فایل قبلا منقضی و حذف شده است.'], 404);
}

$newExpiry = date('Y-m-d H:i:s', strtotime($row['expires_at']) + ($days * 86400));
$upd = $pdo->prepare('UPDATE uploads SET expires_at = ? WHERE id = ?');
$upd->execute([$newExpiry, $id]);

json_response([
    'ok' => true,
    'expires_at' => $newExpiry,
    'time_remaining' => time_remaining_label($newExpiry),
]);
