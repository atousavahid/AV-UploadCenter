<?php
require_once __DIR__ . '/includes/functions.php';

$pdo = get_db();
maybe_lazy_cleanup($pdo);
$csrf = csrf_token();

$id = trim((string)($_GET['id'] ?? ''));
$manageToken = trim((string)($_GET['manage'] ?? ''));
$row = null;
$notFound = true;

if ($id !== '') {
    $stmt = $pdo->prepare('SELECT * FROM uploads WHERE id = ?');
    $stmt->execute([$id]);
    $row = $stmt->fetch();
    if ($row) {
        if (strtotime($row['expires_at']) <= time()) {
            purge_upload($pdo, $row);
            $row = null;
        } else {
            $notFound = false;
        }
    }
}

$isOwnerViaUrl = $row && $manageToken !== '' && hash_equals($row['delete_token'], $manageToken);

$page_title = $notFound
    ? 'فایل یافت نشد | ' . SITE_SHORT_NAME
    : $row['original_name'] . ' — دانلود و مشاهده | ' . SITE_SHORT_NAME;
$page_description = $notFound
    ? 'این فایل موجود نیست یا منقضی شده است.'
    : 'دانلود و مشاهده آنلاین فایل ' . $row['original_name'] . ' با حجم ' . format_bytes((int)$row['filesize']) . ' — به اشتراک گذاشته‌شده در ' . SITE_SHORT_NAME;
$page_robots = 'noindex, nofollow';

include __DIR__ . '/includes/header.php';
?>

<section class="py-5">
  <div class="container">
    <div class="row justify-content-center">
      <div class="col-lg-8">

        <?php if ($notFound): ?>
          <div class="upfa-panel text-center p-5">
            <i class="bi bi-emoji-frown display-1 text-secondary"></i>
            <h3 class="text-white mt-3">فایل یافت نشد</h3>
            <p class="text-muted">این لینک نامعتبر است یا فایل مورد نظر منقضی شده و از سرور حذف شده است.</p>
            <a href="/" class="btn btn-upfa mt-2"><i class="bi bi-house ms-1"></i> بازگشت به صفحه اصلی</a>
          </div>

        <?php elseif (!empty($row['blocked'])): ?>
          <div class="upfa-panel text-center p-5">
            <i class="bi bi-shield-x display-1 text-danger"></i>
            <h3 class="text-white mt-3">این فایل مسدود شده است</h3>
            <p class="text-muted">این فایل به دلیل نقض قوانین سایت توسط مدیریت مسدود شده و در دسترس نیست.</p>
            <a href="/" class="btn btn-upfa mt-2"><i class="bi bi-house ms-1"></i> بازگشت به صفحه اصلی</a>
          </div>

        <?php else:
          $hasPassword = !empty($row['password_hash']);
          $icon = icon_for_file($row['mime_type'], $row['extension']);
          $inline = is_inline_previewable($row['mime_type']);
          $maxDownloads = $row['max_downloads'] !== null ? (int)$row['max_downloads'] : null;
          $downloadsLeft = $maxDownloads !== null ? max(0, $maxDownloads - (int)$row['downloads']) : null;
        ?>

        <nav aria-label="breadcrumb" class="mb-3">
          <ol class="breadcrumb small">
            <li class="breadcrumb-item"><a href="/">خانه</a></li>
            <?php if ($row['group_id']): ?>
              <li class="breadcrumb-item"><a href="/group.php?gid=<?= urlencode($row['group_id']) ?>">مجموعه فایل‌ها</a></li>
            <?php endif; ?>
            <li class="breadcrumb-item active text-muted" aria-current="page">پیش‌نمایش فایل</li>
          </ol>
        </nav>

        <?php if ($maxDownloads === 1): ?>
          <div class="alert alert-warning d-flex align-items-center gap-2 small">
            <i class="bi bi-fire fs-5"></i>
            این فایل «خودتخریب» است — بلافاصله بعد از اولین دانلود برای همیشه از سرور حذف می‌شود.
          </div>
        <?php elseif ($maxDownloads !== null): ?>
          <div class="alert alert-secondary d-flex align-items-center gap-2 small">
            <i class="bi bi-download fs-5"></i>
            این فایل حداکثر <?= $maxDownloads ?> بار قابل دانلود است — <?= $downloadsLeft ?> بار دیگر باقی مانده.
          </div>
        <?php endif; ?>

        <div class="preview-hero" id="previewHero"
             data-id="<?= htmlspecialchars($row['id']) ?>"
             data-haspass="<?= $hasPassword ? '1' : '0' ?>"
             data-mime="<?= htmlspecialchars($row['mime_type']) ?>"
             data-inline="<?= $inline ? '1' : '0' ?>"
             data-owner="<?= $isOwnerViaUrl ? '1' : '0' ?>"
             data-managetoken="<?= htmlspecialchars($manageToken) ?>">

          <?php if ($hasPassword): ?>
            <div class="preview-media" id="lockedBlock">
              <div class="text-center p-4">
                <i class="bi bi-shield-lock-fill" style="font-size:4rem;color:var(--d-blurple)"></i>
                <h5 class="text-white mt-3 mb-1">این فایل رمزگذاری شده است</h5>
                <p class="text-muted small mb-3">برای مشاهده و دانلود، رمز عبور را وارد کن.</p>
                <form id="passForm" class="d-flex gap-2 justify-content-center flex-wrap" style="max-width:360px;margin:0 auto;">
                  <input type="password" id="passField" class="form-control" placeholder="رمز عبور فایل" style="max-width:220px;">
                  <button type="submit" class="btn btn-upfa"><i class="bi bi-unlock-fill ms-1"></i>باز کردن</button>
                </form>
                <div class="text-danger small mt-2 d-none" id="passError"></div>
              </div>
            </div>
          <?php else: ?>
            <div class="preview-media" id="mediaBlock">
              <?php if ($inline && str_starts_with($row['mime_type'], 'image/')): ?>
                <img src="/download.php?id=<?= urlencode($row['id']) ?>" alt="<?= htmlspecialchars($row['original_name']) ?>" loading="lazy">
              <?php elseif ($inline && str_starts_with($row['mime_type'], 'video/')): ?>
                <video src="/download.php?id=<?= urlencode($row['id']) ?>" controls preload="metadata"></video>
              <?php elseif ($inline && str_starts_with($row['mime_type'], 'audio/')): ?>
                <div class="p-5 w-100 text-center">
                  <i class="bi bi-music-note-beamed" style="font-size:4rem;color:var(--d-blurple)"></i>
                  <audio src="/download.php?id=<?= urlencode($row['id']) ?>" controls class="mt-3 w-100"></audio>
                </div>
              <?php elseif ($inline && $row['mime_type'] === 'application/pdf'): ?>
                <iframe src="/download.php?id=<?= urlencode($row['id']) ?>" title="پیش‌نمایش PDF"></iframe>
              <?php else: ?>
                <div class="preview-icon-block">
                  <i class="bi <?= $icon ?>"></i>
                  <div class="mt-2">پیش‌نمایش برای این نوع فایل در دسترس نیست</div>
                </div>
              <?php endif; ?>
            </div>
          <?php endif; ?>

          <div class="p-4">
            <div class="d-flex justify-content-between align-items-start flex-wrap gap-2 mb-3">
              <h4 class="text-white text-break mb-0"><i class="bi <?= $icon ?> ms-2 text-primary-emphasis"></i><?= htmlspecialchars($row['original_name']) ?></h4>
            </div>

            <div class="row">
              <div class="col-md-8">
                <dl class="row kv-list mb-4">
                  <div class="col-6 col-md-3"><dt>حجم فایل</dt><dd><?= htmlspecialchars(format_bytes((int)$row['filesize'])) ?></dd></div>
                  <div class="col-6 col-md-3"><dt>تاریخ آپلود</dt><dd><?= htmlspecialchars(date('Y/m/d H:i', strtotime($row['created_at']))) ?></dd></div>
                  <div class="col-6 col-md-3"><dt>زمان باقی‌مانده</dt><dd id="timeRemainingLabel"><i class="bi bi-clock ms-1 text-warning"></i><?= htmlspecialchars(time_remaining_label($row['expires_at'])) ?></dd></div>
                  <div class="col-6 col-md-3"><dt>تعداد دانلود</dt><dd><?= (int)$row['downloads'] ?><?= $maxDownloads !== null ? ' / ' . $maxDownloads : '' ?></dd></div>
                </dl>

                <div class="d-flex flex-wrap gap-2" id="actionButtons">
                  <?php if (!$hasPassword): ?>
                    <a href="/download.php?id=<?= urlencode($row['id']) ?>&dl=1" class="btn btn-upfa-success btn-lg" id="downloadBtn">
                      <i class="bi bi-download ms-1"></i> دانلود فایل
                    </a>
                  <?php else: ?>
                    <a href="#" class="btn btn-upfa-success btn-lg disabled" id="downloadBtn" aria-disabled="true" tabindex="-1" onclick="return false;">
                      <i class="bi bi-lock-fill ms-1"></i> ابتدا رمز را وارد کن
                    </a>
                  <?php endif; ?>
                  <button class="btn btn-upfa-ghost btn-lg" id="copyPreviewLinkBtn"><i class="bi bi-share-fill ms-1"></i> کپی لینک</button>
                  <button class="btn btn-upfa-ghost btn-lg" id="qrToggleBtn"><i class="bi bi-qr-code ms-1"></i> QR کد</button>
                  <div class="dropdown d-none" id="extendDropdownWrap">
                    <button class="btn btn-upfa-ghost btn-lg dropdown-toggle" type="button" data-bs-toggle="dropdown"><i class="bi bi-calendar-plus ms-1"></i> تمدید زمان</button>
                    <ul class="dropdown-menu dropdown-menu-dark" id="extendMenu">
                      <?php foreach (EXPIRY_OPTIONS as $d => $label): ?>
                        <li><button class="dropdown-item extend-option" data-days="<?= $d ?>" type="button">افزودن <?= htmlspecialchars($label) ?></button></li>
                      <?php endforeach; ?>
                    </ul>
                  </div>
                  <button class="btn btn-upfa-danger btn-lg d-none" id="ownerDeleteBtn"><i class="bi bi-trash3 ms-1"></i> حذف فایل</button>
                  <button class="btn btn-upfa-ghost btn-lg text-danger-emphasis" id="reportBtn" data-bs-toggle="modal" data-bs-target="#reportModal"><i class="bi bi-flag-fill ms-1"></i> گزارش تخلف</button>
                </div>

                <div id="qrBox" class="mt-3 d-none">
                  <div class="d-inline-block p-3 rounded" style="background:#fff" id="qrCanvasWrap"></div>
                </div>
              </div>

              <div class="col-md-4 mt-3 mt-md-0" id="manageBox">
              </div>
            </div>
          </div>
        </div>

        <div class="alert alert-secondary mt-3 small d-flex align-items-center gap-2">
          <i class="bi bi-info-circle-fill"></i>
          این فایل به‌صورت خودکار در تاریخ <strong class="mx-1"><?= htmlspecialchars(date('Y/m/d H:i', strtotime($row['expires_at']))) ?></strong> از سرور حذف خواهد شد.
        </div>

        <div class="modal fade" id="reportModal" tabindex="-1">
          <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content" style="background:var(--d-bg-secondary);border:1px solid var(--d-border-subtle);">
              <div class="modal-header border-secondary-subtle">
                <h5 class="modal-title text-white"><i class="bi bi-flag-fill text-danger ms-2"></i>گزارش تخلف</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
              </div>
              <form id="reportForm">
                <div class="modal-body">
                  <label class="form-label">دلیل گزارش این فایل چیست؟</label>
                  <textarea class="form-control" id="reportReason" rows="4" maxlength="500" placeholder="مثلا: این فایل حاوی محتوای نامناسب/غیرقانونی است..." required></textarea>
                  <div class="text-danger small mt-2 d-none" id="reportError"></div>
                  <div class="text-success small mt-2 d-none" id="reportSuccess"></div>
                </div>
                <div class="modal-footer border-secondary-subtle">
                  <button type="button" class="btn btn-upfa-ghost" data-bs-dismiss="modal">انصراف</button>
                  <button type="submit" class="btn btn-upfa-danger" id="reportSubmitBtn"><i class="bi bi-send-fill ms-1"></i>ارسال گزارش</button>
                </div>
              </form>
            </div>
          </div>
        </div>

        <?php endif; ?>

      </div>
    </div>
  </div>
</section>

<?php include __DIR__ . '/includes/footer.php'; ?>
<?php if (!$notFound && empty($row['blocked'])): ?>
<script src="/assets/vendor/qrcode/qrcode.min.js" defer></script>
<script>window.UPFA_CSRF = <?= json_encode($csrf) ?>;</script>
<script src="/assets/js/preview.js?v=<?= filemtime(__DIR__ . '/assets/js/preview.js') ?>" defer></script>
<?php endif; ?>
