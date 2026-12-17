<?php
require_once __DIR__ . '/auth.php';
admin_require_login();

$pdo = get_db();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!admin_csrf_verify($_POST['csrf'] ?? null)) {
        $flash = ['type' => 'danger', 'msg' => 'نشست منقضی شده، دوباره تلاش کن.'];
    } else {
        $reportId = (int)($_POST['report_id'] ?? 0);
        $action = $_POST['action'] ?? '';
        $uploadId = trim((string)($_POST['upload_id'] ?? ''));

        if ($action === 'dismiss') {
            $pdo->prepare("UPDATE reports SET status = 'dismissed' WHERE id = ?")->execute([$reportId]);
            $flash = ['type' => 'success', 'msg' => 'گزارش رد شد.'];
        } elseif ($action === 'delete_file') {
            $stmt = $pdo->prepare('SELECT * FROM uploads WHERE id = ?');
            $stmt->execute([$uploadId]);
            $row = $stmt->fetch();
            if ($row) {
                purge_upload($pdo, $row);
                $pdo->prepare("UPDATE reports SET status = 'resolved' WHERE upload_id = ?")->execute([$uploadId]);
                $flash = ['type' => 'success', 'msg' => 'فایل حذف و گزارش‌های مرتبط بسته شد.'];
            } else {
                $flash = ['type' => 'danger', 'msg' => 'فایل یافت نشد (شاید قبلا حذف شده).'];
            }
        } elseif ($action === 'block_file') {
            $pdo->prepare('UPDATE uploads SET blocked = 1 WHERE id = ?')->execute([$uploadId]);
            $pdo->prepare("UPDATE reports SET status = 'resolved' WHERE upload_id = ?")->execute([$uploadId]);
            $flash = ['type' => 'success', 'msg' => 'فایل مسدود و گزارش بسته شد.'];
        }
    }
}

$filter = $_GET['status'] ?? 'open';
if (!in_array($filter, ['open', 'dismissed', 'resolved', 'all'], true)) {
    $filter = 'open';
}

if ($filter === 'all') {
    $stmt = $pdo->query('SELECT r.*, u.original_name, u.filesize, u.blocked FROM reports r LEFT JOIN uploads u ON u.id = r.upload_id ORDER BY r.created_at DESC LIMIT 200');
} else {
    $stmt = $pdo->prepare('SELECT r.*, u.original_name, u.filesize, u.blocked FROM reports r LEFT JOIN uploads u ON u.id = r.upload_id WHERE r.status = ? ORDER BY r.created_at DESC LIMIT 200');
    $stmt->execute([$filter]);
}
$reports = $stmt->fetchAll();

$page_title = 'گزارش‌های تخلف | ' . SITE_SHORT_NAME;
$page_robots = 'noindex, nofollow';
include __DIR__ . '/../includes/header.php';
$active = 'reports';
?>
<section class="py-4">
  <div class="container">
    <?php include __DIR__ . '/nav.php'; ?>

    <?php if (!empty($flash)): ?>
      <div class="alert alert-<?= $flash['type'] ?> small"><?= htmlspecialchars($flash['msg']) ?></div>
    <?php endif; ?>

    <div class="d-flex gap-2 mb-3 flex-wrap">
      <?php foreach (['open' => 'باز', 'resolved' => 'حل‌شده', 'dismissed' => 'ردشده', 'all' => 'همه'] as $key => $label): ?>
        <a href="?status=<?= $key ?>" class="btn btn-sm <?= $filter === $key ? 'btn-upfa' : 'btn-upfa-ghost' ?>"><?= $label ?></a>
      <?php endforeach; ?>
    </div>

    <div class="d-flex flex-column gap-2">
      <?php foreach ($reports as $rep): ?>
        <div class="upfa-panel p-3">
          <div class="d-flex justify-content-between flex-wrap gap-2 mb-2">
            <div>
              <?php if ($rep['original_name']): ?>
                <a href="/preview.php?id=<?= urlencode($rep['upload_id']) ?>" target="_blank" rel="noopener noreferrer" class="text-white fw-bold"><?= htmlspecialchars($rep['original_name']) ?></a>
                <?php if ($rep['blocked']): ?><span class="badge text-bg-danger ms-2">مسدود</span><?php endif; ?>
              <?php else: ?>
                <span class="text-muted">فایل قبلا حذف شده (شناسه: <?= htmlspecialchars($rep['upload_id']) ?>)</span>
              <?php endif; ?>
            </div>
            <span class="badge text-bg-<?= $rep['status'] === 'open' ? 'warning' : ($rep['status'] === 'resolved' ? 'success' : 'secondary') ?>">
              <?= ['open' => 'باز', 'resolved' => 'حل‌شده', 'dismissed' => 'ردشده'][$rep['status']] ?? $rep['status'] ?>
            </span>
          </div>
          <p class="text-muted small mb-2">«<?= nl2br(htmlspecialchars($rep['reason'])) ?>»</p>
          <div class="text-muted small mb-2" dir="ltr">IP گزارش‌دهنده: <?= htmlspecialchars($rep['ip']) ?> — <?= htmlspecialchars(date('Y/m/d H:i', strtotime($rep['created_at']))) ?></div>

          <?php if ($rep['status'] === 'open' && $rep['original_name']): ?>
            <div class="d-flex gap-2 flex-wrap mt-2">
              <form method="post">
                <input type="hidden" name="csrf" value="<?= htmlspecialchars(admin_csrf_token()) ?>">
                <input type="hidden" name="report_id" value="<?= $rep['id'] ?>">
                <input type="hidden" name="upload_id" value="<?= htmlspecialchars($rep['upload_id']) ?>">
                <input type="hidden" name="action" value="dismiss">
                <button class="btn btn-sm btn-upfa-ghost"><i class="bi bi-x-lg ms-1"></i>رد گزارش</button>
              </form>
              <form method="post">
                <input type="hidden" name="csrf" value="<?= htmlspecialchars(admin_csrf_token()) ?>">
                <input type="hidden" name="report_id" value="<?= $rep['id'] ?>">
                <input type="hidden" name="upload_id" value="<?= htmlspecialchars($rep['upload_id']) ?>">
                <input type="hidden" name="action" value="block_file">
                <button class="btn btn-sm btn-upfa-ghost" onclick="return confirm('این فایل مسدود شود؟')"><i class="bi bi-shield-x ms-1"></i>مسدود کردن فایل</button>
              </form>
              <form method="post">
                <input type="hidden" name="csrf" value="<?= htmlspecialchars(admin_csrf_token()) ?>">
                <input type="hidden" name="report_id" value="<?= $rep['id'] ?>">
                <input type="hidden" name="upload_id" value="<?= htmlspecialchars($rep['upload_id']) ?>">
                <input type="hidden" name="action" value="delete_file">
                <button class="btn btn-sm btn-upfa-danger" onclick="return confirm('این فایل برای همیشه حذف شود؟')"><i class="bi bi-trash3 ms-1"></i>حذف فایل</button>
              </form>
            </div>
          <?php endif; ?>
        </div>
      <?php endforeach; ?>
      <?php if (empty($reports)): ?>
        <div class="empty-state"><i class="bi bi-flag"></i><div>گزارشی در این دسته یافت نشد.</div></div>
      <?php endif; ?>
    </div>
  </div>
</section>
<?php include __DIR__ . '/../includes/footer.php'; ?>
