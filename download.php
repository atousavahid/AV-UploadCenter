<?php
require_once __DIR__ . '/includes/functions.php';

$pdo = get_db();
$id = trim((string)($_GET['id'] ?? ''));

if ($id === '') {
    http_response_code(400);
    die('شناسه فایل نامعتبر است.');
}

$stmt = $pdo->prepare('SELECT * FROM uploads WHERE id = ?');
$stmt->execute([$id]);
$row = $stmt->fetch();

if (!$row) {
    http_response_code(404);
    die('فایل مورد نظر یافت نشد یا حذف شده است.');
}

if (!empty($row['blocked'])) {
    http_response_code(403);
    die('این فایل به دلیل نقض قوانین سایت، توسط مدیریت مسدود شده است.');
}

if (strtotime($row['expires_at']) <= time()) {
    purge_upload($pdo, $row);
    http_response_code(410);
    die('این فایل منقضی شده و از سرور حذف شده است.');
}

if (!empty($row['password_hash'])) {
    $token = (string)($_GET['token'] ?? '');
    $expected = derive_access_token($row['id'], $row['password_hash']);
    if ($token === '' || !hash_equals($expected, $token)) {
        header('Location: /preview.php?id=' . urlencode($id) . '&locked=1');
        exit;
    }
}

$path = STORAGE_PATH . '/' . $row['stored_name'];
if (!is_file($path)) {
    http_response_code(404);
    die('فایل روی سرور یافت نشد.');
}

$size = filesize($path);
$mime = $row['mime_type'] ?: 'application/octet-stream';
$forceDownload = isset($_GET['dl']);
$inlineAllowed = is_inline_previewable($mime) && !$forceDownload;

$willSelfDestruct = false;
if ($forceDownload) {
    $newCount = (int)$row['downloads'] + 1;
    $upd = $pdo->prepare('UPDATE uploads SET downloads = ? WHERE id = ?');
    $upd->execute([$newCount, $id]);

    if ($row['max_downloads'] !== null && $newCount >= (int)$row['max_downloads']) {
        $willSelfDestruct = true;
    }
}

$asciiName = preg_replace('/[^\x20-\x7E]/', '_', $row['original_name']);
$utf8Name = rawurlencode($row['original_name']);

header('Content-Type: ' . $mime);
header('X-Content-Type-Options: nosniff');
header('Content-Security-Policy: sandbox; default-src \'none\'');
header('Cache-Control: private, max-age=0, no-cache');
$disposition = $inlineAllowed ? 'inline' : 'attachment';
header("Content-Disposition: $disposition; filename=\"$asciiName\"; filename*=UTF-8''$utf8Name");

if ($forceDownload && !isset($_SERVER['HTTP_RANGE']) && try_sendfile($path)) {
    header('Content-Length: ' . $size);
    if ($willSelfDestruct) {
        register_shutdown_function(function () use ($pdo, $row) {
            purge_upload($pdo, $row);
        });
    }
    exit;
}

$start = 0;
$end = $size - 1;
header('Accept-Ranges: bytes');

if (isset($_SERVER['HTTP_RANGE'])) {
    if (preg_match('/bytes=(\d*)-(\d*)/', $_SERVER['HTTP_RANGE'], $m)) {
        if ($m[1] !== '') $start = (int)$m[1];
        if ($m[2] !== '') $end = (int)$m[2];
        $end = min($end, $size - 1);
        if ($start > $end || $start >= $size) {
            header('HTTP/1.1 416 Range Not Satisfiable');
            header("Content-Range: bytes */$size");
            exit;
        }
        header('HTTP/1.1 206 Partial Content');
        header("Content-Range: bytes $start-$end/$size");
    }
}

$length = $end - $start + 1;
header('Content-Length: ' . $length);

$fh = fopen($path, 'rb');
if ($fh === false) {
    http_response_code(500);
    die('خطا در خواندن فایل.');
}
fseek($fh, $start);
$remaining = $length;
$chunk = 1024 * 512;
while ($remaining > 0 && !feof($fh)) {
    $read = ($remaining > $chunk) ? $chunk : $remaining;
    echo fread($fh, $read);
    $remaining -= $read;
    if (ob_get_level()) {
        ob_flush();
    }
    flush();
}
fclose($fh);

if ($willSelfDestruct) {
    purge_upload($pdo, $row);
}
