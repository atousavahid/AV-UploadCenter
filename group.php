<?php
require_once __DIR__ . '/includes/functions.php';

$pdo = get_db();
maybe_lazy_cleanup($pdo);

$gid = trim((string)($_GET['gid'] ?? ''));
$rows = [];

if ($gid !== '') {
    $stmt = $pdo->prepare("SELECT * FROM uploads WHERE group_id = ? AND expires_at > ? AND blocked = 0 ORDER BY created_at ASC");
    $stmt->execute([$gid, now_sql()]);
    $rows = $stmt->fetchAll();
}

$page_title = empty($rows) ? 'مجموعه فایل یافت نشد | ' . SITE_SHORT_NAME : 'مجموعه ' . count($rows) . ' فایل | ' . SITE_SHORT_NAME;
$page_robots = 'noindex, nofollow';

include __DIR__ . '/includes/header.php';
?>
<section class="py-5">
  <div class="container">
    <div class="row justify-content-center">
      <div class="col-lg-9">

        <?php if (empty($rows)): ?>
          <div class="upfa-panel text-center p-5">
            <i class="bi bi-collection display-1 text-secondary"></i>
            <h3 class="text-white mt-3">مجموعه‌ای یافت نشد</h3>
            <p class="text-muted">این لینک نامعتبر است یا تمام فایل‌های این مجموعه منقضی شده‌اند.</p>
            <a href="/" class="btn btn-upfa mt-2"><i class="bi bi-house ms-1"></i> بازگشت به صفحه اصلی</a>
          </div>
        <?php else: ?>
          <div class="d-flex justify-content-between align-items-center mb-4 flex-wrap gap-2">
            <h3 class="section-title mb-0"><i class="bi bi-collection ms-2"></i>مجموعه <?= count($rows) ?> فایل</h3>
            <button class="btn btn-upfa-ghost" id="copyGroupLinkBtn"><i class="bi bi-share-fill ms-1"></i> کپی لینک مجموعه</button>
          </div>

          <div class="row g-3">
            <?php foreach ($rows as $r):
              $icon = icon_for_file($r['mime_type'], $r['extension']);
              $inline = is_inline_previewable($r['mime_type']);
            ?>
              <div class="col-6 col-md-4">
                <a href="/preview.php?id=<?= urlencode($r['id']) ?>" class="text-decoration-none">
                  <div class="file-row flex-column align-items-stretch text-center p-3" style="height:100%;">
                    <?php if ($inline && str_starts_with($r['mime_type'], 'image/')): ?>
                      <div class="mb-2" style="height:120px;overflow:hidden;border-radius:8px;background:var(--d-bg-secondary);display:flex;align-items:center;justify-content:center;">
                        <img src="/download.php?id=<?= urlencode($r['id']) ?>" alt="<?= htmlspecialchars($r['original_name']) ?>" style="max-width:100%;max-height:100%;object-fit:cover;" loading="lazy">
                      </div>
                    <?php else: ?>
                      <div class="file-icon mx-auto mb-2" style="width:60px;height:60px;font-size:1.8rem;"><i class="bi <?= $icon ?>"></i></div>
                    <?php endif; ?>
                    <div class="file-name text-truncate small"><?= htmlspecialchars($r['original_name']) ?></div>
                    <div class="file-meta"><?= htmlspecialchars(format_bytes((int)$r['filesize'])) ?><?= !empty($r['password_hash']) ? ' · <i class="bi bi-lock-fill"></i>' : '' ?></div>
                  </div>
                </a>
              </div>
            <?php endforeach; ?>
          </div>
        <?php endif; ?>

      </div>
    </div>
  </div>
</section>
<?php include __DIR__ . '/includes/footer.php'; ?>
<script>
document.getElementById('copyGroupLinkBtn')?.addEventListener('click', () => {
  navigator.clipboard?.writeText(location.href).then(() => {
    const c = document.getElementById('toastContainer');
    if (!c) return;
    const el = document.createElement('div');
    el.className = 'toast align-items-center border-0';
    el.innerHTML = '<div class="d-flex"><div class="toast-body"><i class="bi bi-check-circle-fill ms-2"></i>لینک مجموعه کپی شد.</div><button type="button" class="btn-close btn-close-white me-2 m-auto" data-bs-dismiss="toast"></button></div>';
    c.appendChild(el);
    new bootstrap.Toast(el, { delay: 3000 }).show();
    el.addEventListener('hidden.bs.toast', () => el.remove());
  });
});
</script>
