<?php
require_once __DIR__ . '/auth.php';
admin_require_login();

$pdo = get_db();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!admin_csrf_verify($_POST['csrf'] ?? null)) {
        $flash = ['type' => 'danger', 'msg' => 'نشست منقضی شده، دوباره تلاش کن.'];
    } else {
        $action = $_POST['action'] ?? '';
        $id = trim((string)($_POST['id'] ?? ''));
        $stmt = $pdo->prepare('SELECT * FROM uploads WHERE id = ?');
        $stmt->execute([$id]);
        $row = $stmt->fetch();

        if ($row) {
            if ($action === 'delete') {
                purge_upload($pdo, $row);
                $flash = ['type' => 'success', 'msg' => 'فایل حذف شد.'];
            } elseif ($action === 'block') {
                $pdo->prepare('UPDATE uploads SET blocked = 1 WHERE id = ?')->execute([$id]);
                $flash = ['type' => 'success', 'msg' => 'فایل مسدود شد.'];
            } elseif ($action === 'unblock') {
                $pdo->prepare('UPDATE uploads SET blocked = 0 WHERE id = ?')->execute([$id]);
                $flash = ['type' => 'success', 'msg' => 'مسدودیت فایل برداشته شد.'];
            }
        } else {
            $flash = ['type' => 'danger', 'msg' => 'فایل یافت نشد.'];
        }
    }
}

$search = trim((string)($_GET['q'] ?? ''));
$page = max(1, (int)($_GET['p'] ?? 1));
$perPage = 25;
$offset = ($page - 1) * $perPage;

if ($search !== '') {
    $countStmt = $pdo->prepare("SELECT COUNT(*) FROM uploads WHERE original_name LIKE ? OR id = ?");
    $countStmt->execute(['%' . $search . '%', $search]);
    $total = (int)$countStmt->fetchColumn();

    $stmt = $pdo->prepare("SELECT * FROM uploads WHERE original_name LIKE ? OR id = ? ORDER BY created_at DESC LIMIT $perPage OFFSET $offset");
    $stmt->execute(['%' . $search . '%', $search]);
} else {
    $total = (int)$pdo->query('SELECT COUNT(*) FROM uploads')->fetchColumn();
    $stmt = $pdo->query("SELECT * FROM uploads ORDER BY created_at DESC LIMIT $perPage OFFSET $offset");
}
$rows = $stmt->fetchAll();
$totalPages = max(1, ceil($total / $perPage));

$page_title = 'مدیریت فایل‌ها | ' . SITE_SHORT_NAME;
$page_robots = 'noindex, nofollow';
include __DIR__ . '/../includes/header.php';
$active = 'files';
?>
<section class="py-4">
  <div class="container">
    <?php include __DIR__ . '/nav.php'; ?>

    <?php if (!empty($flash)): ?>
      <div class="alert alert-<?= $flash['type'] ?> small"><?= htmlspecialchars($flash['msg']) ?></div>
    <?php endif; ?>

    <div class="upfa-panel p-3 mb-3">
      <form method="get" class="d-flex gap-2">
        <input type="text" name="q" class="form-control" placeholder="جستجو بر اساس نام فایل یا شناسه..." value="<?= htmlspecialchars($search) ?>">
        <button class="btn btn-upfa" type="submit"><i class="bi bi-search"></i></button>
        <?php if ($search !== ''): ?><a href="/admin/files.php" class="btn btn-upfa-ghost">پاک کردن</a><?php endif; ?>
      </form>
    </div>

    <div class="upfa-panel p-3">
      <div class="table-responsive">
        <table class="table table-dark table-hover align-middle small mb-0">
          <thead>
            <tr><th>نام فایل</th><th>حجم</th><th>IP آپلودکننده</th><th>وضعیت</th><th>گزارش</th><th>انقضا</th><th>عملیات</th></tr>
          </thead>
          <tbody>
            <?php foreach ($rows as $r): ?>
              <tr>
                <td class="text-truncate" style="max-width:200px;">
                  <a href="/preview.php?id=<?= urlencode($r['id']) ?>" target="_blank" rel="noopener noreferrer" class="text-white"><?= htmlspecialchars($r['original_name']) ?></a>
                  <div class="text-muted" style="font-size:.72rem;"><?= htmlspecialchars($r['id']) ?></div>
                </td>
                <td><?= htmlspecialchars(format_bytes((int)$r['filesize'])) ?></td>
                <td dir="ltr"><?= htmlspecialchars($r['uploader_ip']) ?></td>
                <td>
                  <?php if ($r['blocked']): ?><span class="badge text-bg-danger">مسدود</span>
                  <?php elseif (!empty($r['password_hash'])): ?><span class="badge text-bg-secondary">رمزدار</span>
                  <?php else: ?><span class="badge text-bg-success">فعال</span><?php endif; ?>
                </td>
                <td><?= (int)$r['reported'] > 0 ? '<span class="badge text-bg-warning">' . (int)$r['reported'] . '</span>' : '—' ?></td>
                <td><?= htmlspecialchars(date('Y/m/d H:i', strtotime($r['expires_at']))) ?></td>
                <td class="d-flex gap-1">
                  <?php if ($r['blocked']): ?>
                    <form method="post" onsubmit="return confirm('رفع مسدودیت این فایل؟');">
                      <input type="hidden" name="csrf" value="<?= htmlspecialchars(admin_csrf_token()) ?>">
                      <input type="hidden" name="id" value="<?= htmlspecialchars($r['id']) ?>">
                      <input type="hidden" name="action" value="unblock">
                      <button class="btn btn-sm btn-upfa-ghost" title="رفع مسدودیت"><i class="bi bi-shield-check"></i></button>
                    </form>
                  <?php else: ?>
                    <form method="post" onsubmit="return confirm('این فایل مسدود شود؟');">
                      <input type="hidden" name="csrf" value="<?= htmlspecialchars(admin_csrf_token()) ?>">
                      <input type="hidden" name="id" value="<?= htmlspecialchars($r['id']) ?>">
                      <input type="hidden" name="action" value="block">
                      <button class="btn btn-sm btn-upfa-ghost" title="مسدود کردن"><i class="bi bi-shield-x"></i></button>
                    </form>
                  <?php endif; ?>
                  <form method="post" onsubmit="return confirm('این فایل برای همیشه حذف شود؟');">
                    <input type="hidden" name="csrf" value="<?= htmlspecialchars(admin_csrf_token()) ?>">
                    <input type="hidden" name="id" value="<?= htmlspecialchars($r['id']) ?>">
                    <input type="hidden" name="action" value="delete">
                    <button class="btn btn-sm btn-upfa-danger" title="حذف"><i class="bi bi-trash3"></i></button>
                  </form>
                </td>
              </tr>
            <?php endforeach; ?>
            <?php if (empty($rows)): ?>
              <tr><td colspan="7" class="text-center text-muted py-3">فایلی یافت نشد.</td></tr>
            <?php endif; ?>
          </tbody>
        </table>
      </div>

      <?php if ($totalPages > 1): ?>
        <nav class="mt-3">
          <ul class="pagination pagination-sm justify-content-center mb-0">
            <?php for ($p = 1; $p <= $totalPages; $p++): ?>
              <li class="page-item <?= $p === $page ? 'active' : '' ?>">
                <a class="page-link" href="?p=<?= $p ?><?= $search !== '' ? '&q=' . urlencode($search) : '' ?>"><?= $p ?></a>
              </li>
            <?php endfor; ?>
          </ul>
        </nav>
      <?php endif; ?>
    </div>
  </div>
</section>
<?php include __DIR__ . '/../includes/footer.php'; ?>
