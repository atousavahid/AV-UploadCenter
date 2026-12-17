<?php
require_once __DIR__ . '/../includes/functions.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    json_response(['ok' => false, 'error' => 'روش درخواست نامعتبر است.'], 405);
}

if (!csrf_verify($_POST['csrf'] ?? null)) {
    json_response(['ok' => false, 'error' => 'نشست شما منقضی شده. صفحه را رفرش کنید.'], 403);
}

$id = trim((string)($_POST['id'] ?? ''));
$reason = trim((string)($_POST['reason'] ?? ''));

if ($id === '' || $reason === '') {
    json_response(['ok' => false, 'error' => 'لطفا دلیل گزارش را بنویس.'], 400);
}
if (mb_strlen($reason) > 500) {
    $reason = mb_substr($reason, 0, 500);
}

$pdo = get_db();
$stmt = $pdo->prepare('SELECT id FROM uploads WHERE id = ?');
$stmt->execute([$id]);
if (!$stmt->fetch()) {
    json_response(['ok' => false, 'error' => 'فایل مورد نظر یافت نشد.'], 404);
}

$ip = get_client_ip();
if (DB_DRIVER === 'mysql') {
    $rl = $pdo->prepare("SELECT COUNT(*) c FROM reports WHERE ip = ? AND created_at > (NOW() - INTERVAL 1 HOUR)");
} else {
    $rl = $pdo->prepare("SELECT COUNT(*) c FROM reports WHERE ip = ? AND created_at > datetime('now', '-1 hour')");
}
$rl->execute([$ip]);
if ((int)$rl->fetch()['c'] >= 10) {
    json_response(['ok' => false, 'error' => 'تعداد گزارش‌های شما زیاد بوده. بعدا دوباره تلاش کنید.'], 429);
}

$ins = $pdo->prepare('INSERT INTO reports (upload_id, reason, ip, status, created_at) VALUES (?, ?, ?, ?, ?)');
$ins->execute([$id, $reason, $ip, 'open', now_sql()]);

$upd = $pdo->prepare('UPDATE uploads SET reported = reported + 1 WHERE id = ?');
$upd->execute([$id]);

json_response(['ok' => true, 'message' => 'گزارش شما ثبت شد. ممنون از همکاری‌ات.']);
