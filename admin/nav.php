<div class="upfa-panel p-2 mb-4 d-flex flex-wrap gap-2 align-items-center">
  <a href="/admin/index.php" class="btn btn-sm <?= ($active ?? '') === 'dashboard' ? 'btn-upfa' : 'btn-upfa-ghost' ?>"><i class="bi bi-speedometer2 ms-1"></i>داشبورد</a>
  <a href="/admin/files.php" class="btn btn-sm <?= ($active ?? '') === 'files' ? 'btn-upfa' : 'btn-upfa-ghost' ?>"><i class="bi bi-files ms-1"></i>فایل‌ها</a>
  <a href="/admin/reports.php" class="btn btn-sm <?= ($active ?? '') === 'reports' ? 'btn-upfa' : 'btn-upfa-ghost' ?>"><i class="bi bi-flag-fill ms-1"></i>گزارش‌ها</a>
  <a href="/" class="btn btn-sm btn-upfa-ghost" target="_blank" rel="noopener noreferrer"><i class="bi bi-box-arrow-up-left ms-1"></i>مشاهده سایت</a>
  <a href="/admin/logout.php" class="btn btn-sm btn-upfa-danger ms-auto"><i class="bi bi-box-arrow-left ms-1"></i>خروج</a>
</div>
