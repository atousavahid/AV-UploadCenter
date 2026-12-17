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

if ($id === '' || $token === '') {
    json_response(['ok' => false, 'error' => 'اطلاعات ناقص است.'], 400);
}

$pdo = get_db();
$stmt = $pdo->prepare('SELECT * FROM uploads WHERE id = ?');
$stmt->execute([$id]);
$row = $stmt->fetch();

if (!$row) {
    json_response(['ok' => false, 'error' => 'فایل یافت نشد یا قبلا حذف شده.'], 404);
}

if (!hash_equals($row['delete_token'], $token)) {
    json_response(['ok' => false, 'error' => 'شما مجاز به حذف این فایل نیستید.'], 403);
}

purge_upload($pdo, $row);

json_response(['ok' => true]);
