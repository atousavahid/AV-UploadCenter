<?php
require_once __DIR__ . '/auth.php';
admin_require_login();

$pdo = get_db();

$totalFiles = (int)$pdo->query('SELECT COUNT(*) FROM uploads')->fetchColumn();
$totalSize = get_total_storage_used($pdo);
$todayCount = (int)$pdo->query("SELECT COUNT(*) FROM uploads WHERE created_at >= " . (DB_DRIVER === 'mysql' ? "CURDATE()" : "date('now')"))->fetchColumn();
$openReports = (int)$pdo->query("SELECT COUNT(*) FROM reports WHERE status = 'open'")->fetchColumn();
$blockedCount = (int)$pdo->query('SELECT COUNT(*) FROM uploads WHERE blocked = 1')->fetchColumn();
$passwordProtectedCount = (int)$pdo->query('SELECT COUNT(*) FROM uploads WHERE password_hash IS NOT NULL')->fetchColumn();

$storagePercent = MAX_TOTAL_STORAGE > 0 ? min(100, round(($totalSize / MAX_TOTAL_STORAGE) * 100, 1)) : null;
$storageWarn = $storagePercent !== null && $storagePercent >= STORAGE_WARN_PERCENT;

$freeDisk = @disk_free_space(STORAGE_PATH);
$diskWarn = $freeDisk !== false && $freeDisk < DISK_FREE_WARN_BYTES;

$recent = $pdo->query('SELECT id, original_name, filesize, created_at, expires_at, downloads FROM uploads ORDER BY created_at DESC LIMIT 10')->fetchAll();

$page_title = 'داشبورد مدیریت | ' . SITE_SHORT_NAME;
$page_robots = 'noindex, nofollow';
include __DIR__ . '/../includes/header.php';
$active = 'dashboard';
?>
<section class="py-4">
  <div class="container">
    <?php include __DIR__ . '/nav.php'; ?>

    <?php if ($diskWarn): ?>
      <div class="alert alert-danger d-flex align-items-center gap-2">
        <i class="bi bi-exclamation-octagon-fill fs-4"></i>
        <div><strong>هشدار فضای دیسک!</strong> فضای آزاد پارتیشن سرور کمتر از <?= htmlspecialchars(format_bytes(DISK_FREE_WARN_BYTES)) ?> است (فعلا <?= $freeDisk !== false ? htmlspecialchars(format_bytes((int)$freeDisk)) : 'نامشخص' ?> آزاد). هرچه سریع‌تر فضای بیشتری آزاد کن.</div>
      </div>
    <?php endif; ?>

    <?php if ($storageWarn): ?>
      <div class="alert alert-warning d-flex align-items-center gap-2">
        <i class="bi bi-hdd-fill fs-4"></i>
        <div><strong>هشدار سقف ذخیره‌سازی!</strong> <?= $storagePercent ?>٪ از سقف مجاز (<?= htmlspecialchars(format_bytes(MAX_TOTAL_STORAGE)) ?>) استفاده شده است.</div>
      </div>
    <?php endif; ?>

    <?php if ($openReports > 0): ?>
      <div class="alert alert-secondary d-flex align-items-center gap-2">
        <i class="bi bi-flag-fill fs-4 text-danger"></i>
        <div><?= $openReports ?> گزارش تخلف بررسی‌نشده وجود دارد. <a href="/admin/reports.php" class="fw-bold">مشاهده گزارش‌ها</a></div>
      </div>
    <?php endif; ?>

    <div class="row g-3 mb-4">
      <div class="col-6 col-md-3">
        <div class="upfa-panel p-3 text-center">
          <div class="text-muted small mb-1">تعداد فایل‌ها</div>
          <div class="fs-3 fw-bold text-white"><?= number_format($totalFiles) ?></div>
        </div>
      </div>
      <div class="col-6 col-md-3">
        <div class="upfa-panel p-3 text-center">
          <div class="text-muted small mb-1">فضای اشغال‌شده</div>
          <div class="fs-3 fw-bold text-white"><?= htmlspecialchars(format_bytes($totalSize)) ?></div>
          <?php if ($storagePercent !== null): ?>
            <div class="text-muted small mt-1"><?= $storagePercent ?>٪ از <?= htmlspecialchars(format_bytes(MAX_TOTAL_STORAGE)) ?></div>
          <?php endif; ?>
        </div>
      </div>
      <div class="col-6 col-md-3">
        <div class="upfa-panel p-3 text-center">
          <div class="text-muted small mb-1">آپلود امروز</div>
          <div class="fs-3 fw-bold text-white"><?= number_format($todayCount) ?></div>
        </div>
      </div>
      <div class="col-6 col-md-3">
        <div class="upfa-panel p-3 text-center">
          <div class="text-muted small mb-1">فایل رمزدار</div>
          <div class="fs-3 fw-bold text-white"><?= number_format($passwordProtectedCount) ?></div>
        </div>
      </div>
    </div>

    <div class="upfa-panel p-3">
      <h6 class="text-white mb-3"><i class="bi bi-clock-history ms-1"></i>آخرین آپلودها</h6>
      <div class="table-responsive">
        <table class="table table-dark table-hover align-middle small mb-0">
          <thead>
            <tr><th>نام فایل</th><th>حجم</th><th>تاریخ آپلود</th><th>انقضا</th><th>دانلود</th><th></th></tr>
          </thead>
          <tbody>
            <?php foreach ($recent as $r): ?>
              <tr>
                <td class="text-truncate" style="max-width:220px;"><?= htmlspecialchars($r['original_name']) ?></td>
                <td><?= htmlspecialchars(format_bytes((int)$r['filesize'])) ?></td>
                <td><?= htmlspecialchars(date('Y/m/d H:i', strtotime($r['created_at']))) ?></td>
                <td><?= htmlspecialchars(date('Y/m/d H:i', strtotime($r['expires_at']))) ?></td>
                <td><?= (int)$r['downloads'] ?></td>
                <td><a href="/preview.php?id=<?= urlencode($r['id']) ?>" target="_blank" rel="noopener noreferrer" class="btn btn-sm btn-upfa-ghost"><i class="bi bi-box-arrow-up-left"></i></a></td>
              </tr>
            <?php endforeach; ?>
            <?php if (empty($recent)): ?>
              <tr><td colspan="6" class="text-center text-muted py-3">هنوز فایلی آپلود نشده است.</td></tr>
            <?php endif; ?>
          </tbody>
        </table>
      </div>
    </div>
  </div>
</section>
<?php include __DIR__ . '/../includes/footer.php'; ?>
