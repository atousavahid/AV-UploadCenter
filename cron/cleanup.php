<?php
if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    die('Forbidden: run this script from the command line (cron) only.');
}

require_once __DIR__ . '/../includes/functions.php';

$pdo = get_db();
$removed = cleanup_expired($pdo);

echo date('Y-m-d H:i:s') . " — cleanup finished, removed $removed expired upload(s).\n";
