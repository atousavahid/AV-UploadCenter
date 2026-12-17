<?php
require_once __DIR__ . '/config.php';
require_once __DIR__ . '/db.php';

if (!function_exists('mb_strlen')) {
    function mb_strlen(string $s, string $enc = 'UTF-8'): int { return strlen($s); }
}
if (!function_exists('mb_substr')) {
    function mb_substr(string $s, int $start, ?int $length = null, string $enc = 'UTF-8'): string {
        return substr($s, $start, $length ?? PHP_INT_MAX);
    }
}

function generate_id(int $bytes = 6): string
{
    return rtrim(strtr(base64_encode(random_bytes($bytes)), '+/', '-_'), '=');
}

function generate_token(int $bytes = 24): string
{
    return bin2hex(random_bytes($bytes));
}

function get_client_ip(): string
{
    $keys = ['HTTP_CF_CONNECTING_IP', 'HTTP_X_FORWARDED_FOR', 'REMOTE_ADDR'];
    foreach ($keys as $key) {
        if (!empty($_SERVER[$key])) {
            $ip = trim(explode(',', $_SERVER[$key])[0]);
            if (filter_var($ip, FILTER_VALIDATE_IP)) {
                return $ip;
            }
        }
    }
    return '0.0.0.0';
}

function format_bytes(int $bytes, int $precision = 2): string
{
    $units = ['بایت', 'کیلوبایت', 'مگابایت', 'گیگابایت', 'ترابایت'];
    $bytes = max($bytes, 0);
    $pow = floor(($bytes ? log($bytes) : 0) / log(1024));
    $pow = min($pow, count($units) - 1);
    $bytes /= (1 << (10 * $pow));
    return round($bytes, $precision) . ' ' . $units[$pow];
}

function time_remaining_label(string $expiresAtSql): string
{
    $expires = strtotime($expiresAtSql);
    $diff = $expires - time();
    if ($diff <= 0) {
        return 'منقضی شده';
    }
    $days = floor($diff / 86400);
    $hours = floor(($diff % 86400) / 3600);
    if ($days > 0) {
        return $days . ' روز و ' . $hours . ' ساعت دیگر';
    }
    $minutes = floor(($diff % 3600) / 60);
    if ($hours > 0) {
        return $hours . ' ساعت و ' . $minutes . ' دقیقه دیگر';
    }
    return $minutes . ' دقیقه دیگر';
}

function sanitize_filename(string $name): string
{
    $name = str_replace(["\0", "\r", "\n"], '', $name);
    $name = basename($name);
    $name = preg_replace('/[\/\\\\:\*\?"<>\|]+/u', '_', $name);
    $name = trim($name);
    if ($name === '') {
        $name = 'file';
    }
    if (mb_strlen($name) > 150) {
        $ext = pathinfo($name, PATHINFO_EXTENSION);
        $base = mb_substr(pathinfo($name, PATHINFO_FILENAME), 0, 140);
        $name = $ext ? "$base.$ext" : $base;
    }
    return $name;
}

function expiry_datetime(int $days): string
{
    return date('Y-m-d H:i:s', time() + ($days * 86400));
}

function now_sql(): string
{
    return date('Y-m-d H:i:s');
}

function build_share_url(string $id): string
{
    return SITE_URL . '/preview.php?id=' . urlencode($id);
}

function build_group_url(string $groupId): string
{
    return SITE_URL . '/group.php?gid=' . urlencode($groupId);
}

function build_manage_url(string $id, string $deleteToken): string
{
    return SITE_URL . '/preview.php?id=' . urlencode($id) . '&manage=' . urlencode($deleteToken);
}

function build_download_url(string $id): string
{
    return SITE_URL . '/download.php?id=' . urlencode($id);
}

function derive_access_token(string $id, string $passwordHash): string
{
    return hash_hmac('sha256', $id . '|' . $passwordHash, APP_SECRET);
}

function check_upload_rate_limit(PDO $pdo, string $ip): bool
{
    if (DB_DRIVER === 'mysql') {
        $stmt = $pdo->prepare("SELECT COUNT(*) c FROM upload_log WHERE ip = ? AND created_at > (NOW() - INTERVAL 1 HOUR)");
    } else {
        $stmt = $pdo->prepare("SELECT COUNT(*) c FROM upload_log WHERE ip = ? AND created_at > datetime('now', '-1 hour')");
    }
    $stmt->execute([$ip]);
    $count = (int)$stmt->fetch()['c'];
    return $count < MAX_UPLOADS_PER_HOUR;
}

function log_upload_attempt(PDO $pdo, string $ip): void
{
    $stmt = $pdo->prepare('INSERT INTO upload_log (ip, created_at) VALUES (?, ?)');
    $stmt->execute([$ip, now_sql()]);
}

function get_total_storage_used(PDO $pdo): int
{
    return (int)$pdo->query('SELECT COALESCE(SUM(filesize),0) FROM uploads')->fetchColumn();
}

function would_exceed_storage_cap(PDO $pdo, int $size): bool
{
    if (MAX_TOTAL_STORAGE <= 0) {
        return false;
    }
    return (get_total_storage_used($pdo) + $size) > MAX_TOTAL_STORAGE;
}

function purge_upload(PDO $pdo, array $row): void
{
    $path = STORAGE_PATH . '/' . $row['stored_name'];
    if (is_file($path)) {
        @unlink($path);
    }
    $stmt = $pdo->prepare('DELETE FROM uploads WHERE id = ?');
    $stmt->execute([$row['id']]);
}

function cleanup_expired(PDO $pdo): int
{
    $stmt = $pdo->prepare("SELECT * FROM uploads WHERE expires_at <= ?");
    $stmt->execute([now_sql()]);
    $rows = $stmt->fetchAll();
    foreach ($rows as $row) {
        purge_upload($pdo, $row);
    }
    @file_put_contents(LAST_CLEANUP_FILE, (string)time());
    return count($rows);
}

function maybe_lazy_cleanup(PDO $pdo): void
{
    $lastRun = 0;
    if (is_file(LAST_CLEANUP_FILE)) {
        $lastRun = (int)@file_get_contents(LAST_CLEANUP_FILE);
    }
    if ((time() - $lastRun) > CLEANUP_FORCE_INTERVAL) {
        cleanup_expired($pdo);
        return;
    }
    if (random_int(1, 100) <= 3) {
        cleanup_expired($pdo);
    }
}

function icon_for_file(string $mime, string $ext): string
{
    $ext = strtolower($ext);
    if (str_starts_with($mime, 'image/')) return 'bi-file-earmark-image';
    if (str_starts_with($mime, 'video/')) return 'bi-file-earmark-play';
    if (str_starts_with($mime, 'audio/')) return 'bi-file-earmark-music';
    if ($mime === 'application/pdf') return 'bi-file-earmark-pdf';
    if (in_array($ext, ['zip','rar','7z','tar','gz'])) return 'bi-file-earmark-zip';
    if (in_array($ext, ['doc','docx'])) return 'bi-file-earmark-word';
    if (in_array($ext, ['xls','xlsx','csv'])) return 'bi-file-earmark-excel';
    if (in_array($ext, ['ppt','pptx'])) return 'bi-file-earmark-ppt';
    if (in_array($ext, ['txt','md','log'])) return 'bi-file-earmark-text';
    if (in_array($ext, ['php','js','py','html','css','json','xml','c','cpp','java','sh'])) return 'bi-file-earmark-code';
    if (in_array($ext, ['exe','msi','apk','dmg'])) return 'bi-file-earmark-binary';
    return 'bi-file-earmark';
}

function is_inline_previewable(string $mime): bool
{
    $safe = [
        'image/png','image/jpeg','image/gif','image/webp','image/avif',
        'video/mp4','video/webm','video/ogg',
        'audio/mpeg','audio/ogg','audio/wav','audio/mp3',
        'application/pdf',
        'text/plain',
    ];
    return in_array($mime, $safe, true);
}

function json_response(array $data, int $status = 200): void
{
    http_response_code($status);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode($data, JSON_UNESCAPED_UNICODE);
    exit;
}

function csrf_token(): string
{
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }
    if (empty($_SESSION['csrf'])) {
        $_SESSION['csrf'] = bin2hex(random_bytes(16));
    }
    return $_SESSION['csrf'];
}

function csrf_verify(?string $token): bool
{
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }
    return !empty($token) && !empty($_SESSION['csrf']) && hash_equals($_SESSION['csrf'], $token);
}


function captcha_generate(): array
{
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }
    $a = random_int(2, 9);
    $b = random_int(2, 9);
    $ops = ['+', '-', '×'];
    $op = $ops[array_rand($ops)];
    switch ($op) {
        case '+': $answer = $a + $b; break;
        case '-': $answer = $a - $b; break;
        default:  $answer = $a * $b; break;
    }
    $_SESSION['captcha_answer'] = $answer;
    $_SESSION['captcha_id'] = bin2hex(random_bytes(8));
    return ['id' => $_SESSION['captcha_id'], 'question' => "$a $op $b"];
}

function captcha_verify(?string $captchaId, $submittedAnswer): bool
{
    if (!CAPTCHA_ENABLED) {
        return true;
    }
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }
    if (empty($_SESSION['captcha_answer']) || empty($_SESSION['captcha_id'])) {
        return false;
    }
    if (!hash_equals((string)$_SESSION['captcha_id'], (string)$captchaId)) {
        return false;
    }
    $ok = ((string)(int)$submittedAnswer === (string)(int)$_SESSION['captcha_answer']);
    unset($_SESSION['captcha_answer'], $_SESSION['captcha_id']);
    return $ok;
}


function try_sendfile(string $absolutePath): bool
{
    if (SENDFILE_MODE === 'xsendfile') {
        header('X-Sendfile: ' . $absolutePath);
        return true;
    }
    if (SENDFILE_MODE === 'xaccel') {
        $relative = XACCEL_INTERNAL_PREFIX . '/' . basename($absolutePath);
        header('X-Accel-Redirect: ' . $relative);
        return true;
    }
    return false;
}

function extend_expiry(PDO $pdo, array $row, int $days): string
{
    $newExpiry = expiry_datetime($days);
    if (strtotime($newExpiry) < strtotime($row['expires_at'])) {
        $newExpiry = $row['expires_at'];
    }
    $stmt = $pdo->prepare('UPDATE uploads SET expires_at = ? WHERE id = ?');
    $stmt->execute([$newExpiry, $row['id']]);
    return $newExpiry;
}
