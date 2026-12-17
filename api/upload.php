<?php
require_once __DIR__ . '/../includes/functions.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    json_response(['ok' => false, 'error' => 'روش درخواست نامعتبر است.'], 405);
}

if (!csrf_verify($_POST['csrf'] ?? null)) {
    json_response(['ok' => false, 'error' => 'نشست شما منقضی شده. صفحه را رفرش کنید.'], 403);
}

$pdo = get_db();
$ip = get_client_ip();

$isBatchContinuation = !empty($_POST['group_id']);
if (!$isBatchContinuation) {
    if (!captcha_verify($_POST['captcha_id'] ?? null, $_POST['captcha_answer'] ?? '')) {
        json_response(['ok' => false, 'error' => 'پاسخ کپچا اشتباه است. لطفا دوباره تلاش کنید.', 'captcha_failed' => true], 400);
    }
}

if (!check_upload_rate_limit($pdo, $ip)) {
    json_response(['ok' => false, 'error' => 'تعداد آپلود شما در این بازه زمانی زیاد است. کمی بعد دوباره تلاش کنید.'], 429);
}

if (!isset($_FILES['file'])) {
    json_response(['ok' => false, 'error' => 'فایلی ارسال نشده است.'], 400);
}

$file = $_FILES['file'];

if ($file['error'] !== UPLOAD_ERR_OK) {
    $map = [
        UPLOAD_ERR_INI_SIZE   => 'حجم فایل بیشتر از حد مجاز سرور است.',
        UPLOAD_ERR_FORM_SIZE  => 'حجم فایل بیشتر از حد مجاز فرم است.',
        UPLOAD_ERR_PARTIAL    => 'فایل به‌طور ناقص آپلود شد.',
        UPLOAD_ERR_NO_FILE    => 'فایلی انتخاب نشده است.',
        UPLOAD_ERR_NO_TMP_DIR => 'خطای پیکربندی سرور (پوشه موقت یافت نشد).',
        UPLOAD_ERR_CANT_WRITE => 'خطا در نوشتن فایل روی دیسک.',
        UPLOAD_ERR_EXTENSION  => 'آپلود توسط یک افزونه سرور متوقف شد.',
    ];
    json_response(['ok' => false, 'error' => $map[$file['error']] ?? 'خطای نامشخص در آپلود.'], 400);
}

if ($file['size'] <= 0) {
    json_response(['ok' => false, 'error' => 'فایل خالی است.'], 400);
}
if ($file['size'] > MAX_FILE_SIZE) {
    json_response(['ok' => false, 'error' => 'حداکثر حجم مجاز ۱۰۰ مگابایت است.'], 400);
}
if (would_exceed_storage_cap($pdo, (int)$file['size'])) {
    json_response(['ok' => false, 'error' => 'فضای ذخیره‌سازی سرور در حال حاضر پر است. لطفا بعدا تلاش کنید یا با پشتیبانی تماس بگیرید.'], 507);
}

if (!is_uploaded_file($file['tmp_name'])) {
    json_response(['ok' => false, 'error' => 'درخواست نامعتبر است.'], 400);
}

$days = (int)($_POST['expiry'] ?? DEFAULT_EXPIRY_DAYS);
if (!array_key_exists($days, EXPIRY_OPTIONS)) {
    $days = DEFAULT_EXPIRY_DAYS;
}

$maxDownloads = null;
$rawLimit = trim((string)($_POST['max_downloads'] ?? ''));
if ($rawLimit !== '' && array_key_exists($rawLimit, DOWNLOAD_LIMIT_OPTIONS)) {
    $maxDownloads = (int)$rawLimit > 0 ? (int)$rawLimit : null;
}

$password = trim((string)($_POST['password'] ?? ''));
$passwordHash = null;
if ($password !== '') {
    if (mb_strlen($password) > 100) {
        json_response(['ok' => false, 'error' => 'رمز عبور بیش از حد طولانی است.'], 400);
    }
    $passwordHash = password_hash($password, PASSWORD_BCRYPT);
}

$groupId = trim((string)($_POST['group_id'] ?? ''));
if ($groupId !== '' && !preg_match('/^[A-Za-z0-9_-]{6,40}$/', $groupId)) {
    $groupId = '';
}
if ($groupId === '' && !empty($_POST['start_group'])) {
    $groupId = generate_id(8);
}

$originalName = sanitize_filename($file['name']);
$ext = strtolower(pathinfo($originalName, PATHINFO_EXTENSION));
$ext = preg_replace('/[^a-z0-9]/', '', $ext);
$ext = substr($ext, 0, 12);

$id = generate_id(6);
$check = $pdo->prepare('SELECT 1 FROM uploads WHERE id = ?');
while (true) {
    $check->execute([$id]);
    if (!$check->fetch()) break;
    $id = generate_id(6);
}

$storedName = generate_id(20) . ($ext !== '' ? '.' . $ext : '');
$destination = STORAGE_PATH . '/' . $storedName;

$finfo = new finfo(FILEINFO_MIME_TYPE);
$mime = $finfo->file($file['tmp_name']) ?: 'application/octet-stream';

if (!move_uploaded_file($file['tmp_name'], $destination)) {
    error_log("Failed to move uploaded file to $destination");
    json_response(['ok' => false, 'error' => 'خطا در ذخیره‌سازی فایل روی سرور.'], 500);
}
@chmod($destination, 0644);

$deleteToken = generate_token(24);
$createdAt = now_sql();
$expiresAt = expiry_datetime($days);

$stmt = $pdo->prepare("
    INSERT INTO uploads
        (id, original_name, stored_name, extension, mime_type, filesize, password_hash,
         delete_token, uploader_ip, downloads, max_downloads, password_attempts, locked_until,
         group_id, reported, blocked, created_at, expires_at)
    VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, 0, ?, 0, NULL, ?, 0, 0, ?, ?)
");
$stmt->execute([
    $id, $originalName, $storedName, $ext, $mime, $file['size'], $passwordHash,
    $deleteToken, $ip, $maxDownloads, ($groupId !== '' ? $groupId : null), $createdAt, $expiresAt,
]);

log_upload_attempt($pdo, $ip);
maybe_lazy_cleanup($pdo);

json_response([
    'ok' => true,
    'id' => $id,
    'delete_token' => $deleteToken,
    'name' => $originalName,
    'size' => $file['size'],
    'size_label' => format_bytes($file['size']),
    'expires_at' => $expiresAt,
    'has_password' => $passwordHash !== null,
    'max_downloads' => $maxDownloads,
    'group_id' => $groupId !== '' ? $groupId : null,
    'share_url' => build_share_url($id),
    'manage_url' => build_manage_url($id, $deleteToken),
    'group_url' => $groupId !== '' ? build_group_url($groupId) : null,
    'download_url' => build_download_url($id),
]);
