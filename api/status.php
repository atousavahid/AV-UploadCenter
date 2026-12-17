<?php
require_once __DIR__ . '/../includes/functions.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    json_response(['ok' => false, 'error' => 'روش درخواست نامعتبر است.'], 405);
}

$raw = file_get_contents('php://input');
$data = json_decode($raw, true);
$ids = is_array($data['ids'] ?? null) ? $data['ids'] : [];
$ids = array_slice(array_unique(array_filter(array_map('strval', $ids))), 0, 100);

if (empty($ids)) {
    json_response(['ok' => true, 'items' => []]);
}

$pdo = get_db();
$placeholders = implode(',', array_fill(0, count($ids), '?'));
$stmt = $pdo->prepare("SELECT id, original_name, extension, mime_type, filesize, password_hash, max_downloads, blocked, created_at, expires_at, downloads FROM uploads WHERE id IN ($placeholders)");
$stmt->execute($ids);
$rows = $stmt->fetchAll();

$items = [];
foreach ($rows as $row) {
    $items[$row['id']] = [
        'id' => $row['id'],
        'name' => $row['original_name'],
        'ext' => $row['extension'],
        'mime' => $row['mime_type'],
        'size' => (int)$row['filesize'],
        'size_label' => format_bytes((int)$row['filesize']),
        'has_password' => !empty($row['password_hash']),
        'max_downloads' => $row['max_downloads'] !== null ? (int)$row['max_downloads'] : null,
        'blocked' => (bool)$row['blocked'],
        'created_at' => $row['created_at'],
        'expires_at' => $row['expires_at'],
        'time_remaining' => time_remaining_label($row['expires_at']),
        'downloads' => (int)$row['downloads'],
        'icon' => icon_for_file($row['mime_type'], $row['extension']),
        'share_url' => build_share_url($row['id']),
        'expired' => strtotime($row['expires_at']) <= time(),
    ];
}

json_response(['ok' => true, 'items' => $items]);
