<?php
error_reporting(E_ALL);
ini_set('display_errors', '0');
ini_set('log_errors', '1');
ini_set('error_log', __DIR__ . '/../data/error.log');

if (is_file(__DIR__ . '/config.local.php')) {
    require __DIR__ . '/config.local.php';
}

define('SITE_NAME', '۲۰۹۶ | آپلود سنتر');
define('SITE_SHORT_NAME', '2096');
define('SITE_DESCRIPTION', 'آپلود سنتر رایگان و سریع 2096 با پشتیبانی از تمام فرمت‌ها، بدون نیاز به ثبت‌نام. روی فایل‌هات رمز عبور بذار و زمان انقضا رو خودت انتخاب کن.');
define('SITE_KEYWORDS', '2096, آپلود فایل, آپلود سنتر, آپلود عکس, آپلود رایگان, لینک مستقیم دانلود, اشتراک فایل, آپلود بدون ثبت نام, فایل شیرینگ, upload center, file upload, free file host');
define('SITE_URL', (isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off' ? 'https://' : 'http://') . ($_SERVER['HTTP_HOST'] ?? 'up.2096.ir'));
define('SITE_AUTHOR', '2096');
define('SITE_LOCALE', 'fa_IR');
define('SITE_DOMAIN', 'up.2096.ir');

define('BASE_PATH', dirname(__DIR__));
define('STORAGE_PATH', BASE_PATH . '/storage/uploads');
define('DB_PATH', BASE_PATH . '/data/database.sqlite');
define('LOG_PATH', BASE_PATH . '/data/error.log');
define('LAST_CLEANUP_FILE', BASE_PATH . '/data/last_cleanup.txt');

define('DB_DRIVER', 'sqlite');
define('DB_MYSQL_HOST', '127.0.0.1');
define('DB_MYSQL_PORT', '3306');
define('DB_MYSQL_NAME', 'upfa');
define('DB_MYSQL_USER', 'upfa');
defined('DB_MYSQL_PASS') || define('DB_MYSQL_PASS', getenv('DB_MYSQL_PASS') ?: '');
define('DB_MYSQL_CHARSET', 'utf8mb4');

define('MAX_FILE_SIZE', 100 * 1024 * 1024);
define('MAX_UPLOADS_PER_HOUR', 40);
define('MAX_FILES_PER_BATCH', 5);
define('MAX_PASSWORD_ATTEMPTS', 5);
define('PASSWORD_LOCK_MINUTES', 15);

define('MAX_TOTAL_STORAGE', 4 * 1024 * 1024 * 1024);
define('STORAGE_WARN_PERCENT', 85);
define('DISK_FREE_WARN_BYTES', 1 * 1024 * 1024 * 1024);

define('EXPIRY_OPTIONS', [
    1  => 'یک روز',
    3  => 'سه روز',
    7  => 'یک هفته',
    14 => 'دو هفته',
    30 => 'یک ماه',
]);
define('DEFAULT_EXPIRY_DAYS', 7);

define('DOWNLOAD_LIMIT_OPTIONS', [
    ''   => 'نامحدود',
    '1'  => 'یک‌بار (خودتخریب پس از دانلود)',
    '5'  => '۵ بار',
    '10' => '۱۰ بار',
    '25' => '۲۵ بار',
]);

define('CAPTCHA_ENABLED', true);

define('SENDFILE_MODE', 'php');
define('XACCEL_INTERNAL_PREFIX', '/_protected_files');

define('CLEANUP_FORCE_INTERVAL', 1800);

defined('ADMIN_USERNAME') || define('ADMIN_USERNAME', getenv('ADMIN_USERNAME') ?: 'admin');
defined('ADMIN_PASSWORD_HASH') || define('ADMIN_PASSWORD_HASH', getenv('ADMIN_PASSWORD_HASH') ?: '');

defined('APP_SECRET') || define('APP_SECRET', getenv('APP_SECRET') ?: '');
if (APP_SECRET === '') {
    http_response_code(500);
    error_log('APP_SECRET is not set. See includes/config.local.example.php');
    exit('Server is not configured.');
}

date_default_timezone_set('Asia/Tehran');

if (!headers_sent()) {
    header('X-Content-Type-Options: nosniff');
    header('X-Frame-Options: SAMEORIGIN');
    header('Referrer-Policy: strict-origin-when-cross-origin');
    header('Permissions-Policy: geolocation=(), microphone=(), camera=()');
}

if (!is_dir(STORAGE_PATH)) {
    @mkdir(STORAGE_PATH, 0755, true);
}
if (!is_dir(dirname(DB_PATH))) {
    @mkdir(dirname(DB_PATH), 0755, true);
}
