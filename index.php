<?php
require_once __DIR__ . '/includes/functions.php';

$pdo = get_db();
maybe_lazy_cleanup($pdo);
$csrf = csrf_token();

$page_title = SITE_NAME . ' — آپلود رایگان فایل بدون ثبت‌نام';
$page_description = SITE_DESCRIPTION;

include __DIR__ . '/includes/header.php';
?>

<section class="upfa-hero">
  <div class="container">
    <h1>آپلود سریع فایل، <span class="accent">بدون ثبت‌نام</span></h1>
    <p>فایلتو بکش و بنداز (یا حتی Paste کن)، زمان نگهداری و محدودیت دانلود رو انتخاب کن، اگه خواستی رمز بذار و لینکشو به اشتراک بذار.</p>
    <div class="upfa-badges">
      <span class="upfa-badge"><i class="bi bi-check-circle-fill"></i> بدون نیاز به اکانت</span>
      <span class="upfa-badge"><i class="bi bi-hdd-fill"></i> حداکثر ۱۰۰ مگابایت</span>
      <span class="upfa-badge"><i class="bi bi-infinity"></i> پشتیبانی از تمام فرمت‌ها</span>
      <span class="upfa-badge"><i class="bi bi-lock-fill"></i> قابلیت رمزگذاری فایل</span>
      <span class="upfa-badge"><i class="bi bi-fire"></i> حالت خودتخریب</span>
      <span class="upfa-badge"><i class="bi bi-clock-history"></i> حذف خودکار پس از انقضا</span>
    </div>
  </div>
</section>

<section id="upload" class="py-4">
  <div class="container">
    <div class="row justify-content-center">
      <div class="col-lg-9">
        <div class="upfa-panel p-3 p-md-4">

          <form id="uploadForm" novalidate>
            <input type="hidden" name="csrf" value="<?= htmlspecialchars($csrf) ?>">

            <div class="upfa-dropzone" id="dropzone">
              <i class="bi bi-cloud-arrow-up-fill cloud-icon"></i>
              <h5 class="mb-1">فایل(ها) رو اینجا بکش و رها کن</h5>
              <div class="text-muted mb-2">یا <span class="browse-text" id="browseText">از روی سیستم انتخاب کن</span> — یا مستقیم Paste کن (Ctrl+V)</div>
              <small>حداکثر حجم هر فایل ۱۰۰ مگابایت — تمام فرمت‌ها پشتیبانی می‌شود — حداکثر <?= MAX_FILES_PER_BATCH ?> فایل همزمان</small>
              <input type="file" id="fileInput" name="file" class="d-none" multiple>
            </div>

            <div id="selectedFilesList" class="d-flex flex-column gap-2 mt-3"></div>

            <div class="row mt-4 g-3">
              <div class="col-md-5">
                <label class="form-label"><i class="bi bi-clock-history ms-1"></i>مدت زمان نگهداری فایل</label>
                <div class="expiry-options">
                  <?php foreach (EXPIRY_OPTIONS as $days => $label): ?>
                    <input type="radio" class="expiry-chip" name="expiry" id="exp<?= $days ?>" value="<?= $days ?>" <?= $days === DEFAULT_EXPIRY_DAYS ? 'checked' : '' ?>>
                    <label for="exp<?= $days ?>"><?= htmlspecialchars($label) ?></label>
                  <?php endforeach; ?>
                </div>
              </div>
              <div class="col-md-4">
                <label class="form-label" for="passwordInput"><i class="bi bi-key-fill ms-1"></i>رمز عبور (اختیاری)</label>
                <div class="input-group">
                  <input type="password" class="form-control" id="passwordInput" name="password" placeholder="رمز برای محافظت از فایل" maxlength="100" autocomplete="new-password">
                  <button class="btn btn-upfa-ghost" type="button" id="togglePassBtn"><i class="bi bi-eye"></i></button>
                </div>
              </div>
              <div class="col-md-3">
                <label class="form-label" for="maxDownloadsSelect"><i class="bi bi-fire ms-1"></i>محدودیت دانلود</label>
                <select class="form-select" id="maxDownloadsSelect" name="max_downloads">
                  <?php foreach (DOWNLOAD_LIMIT_OPTIONS as $val => $label): ?>
                    <option value="<?= htmlspecialchars($val) ?>"><?= htmlspecialchars($label) ?></option>
                  <?php endforeach; ?>
                </select>
              </div>
            </div>

            <?php if (CAPTCHA_ENABLED): ?>
            <div class="row mt-3">
              <div class="col-md-5">
                <label class="form-label"><i class="bi bi-patch-check-fill ms-1"></i>تایید امنیتی — حاصل عبارت زیر چند است؟</label>
                <div class="input-group">
                  <span class="input-group-text upfa-code" id="captchaQuestion">در حال بارگذاری...</span>
                  <input type="number" class="form-control" id="captchaAnswer" placeholder="پاسخ" required>
                  <button class="btn btn-upfa-ghost" type="button" id="captchaRefreshBtn" title="سوال جدید"><i class="bi bi-arrow-clockwise"></i></button>
                </div>
              </div>
            </div>
            <?php endif; ?>

            <div class="mt-4 d-flex flex-column gap-2">
              <div class="upfa-progress d-none" id="progressWrap">
                <div class="upfa-progress-bar" id="progressBar"></div>
              </div>
              <div class="d-flex justify-content-between align-items-center flex-wrap gap-2">
                <small class="text-muted" id="progressLabel"></small>
                <button type="submit" class="btn btn-upfa btn-lg px-4" id="uploadBtn">
                  <i class="bi bi-upload ms-1"></i> آپلود فایل
                </button>
              </div>
            </div>

            <div class="alert alert-danger mt-3 d-none" id="errorBox" role="alert"></div>
          </form>

          <div id="resultBox" class="mt-4 d-none">
            <hr class="border-secondary-subtle">
            <div class="d-flex align-items-center gap-2 mb-3">
              <i class="bi bi-check-circle-fill text-success fs-4"></i>
              <h5 class="mb-0 text-white" id="resultTitle">آپلود با موفقیت انجام شد!</h5>
            </div>

            <div id="resultSingleLinks">
              <label class="form-label">لینک اشتراک‌گذاری فایل</label>
              <div class="input-group mb-2">
                <input type="text" id="resultLink" class="form-control" readonly>
                <button class="btn btn-upfa-success" type="button" id="copyLinkBtn"><i class="bi bi-clipboard ms-1"></i>کپی لینک</button>
                <a href="#" class="btn btn-upfa" id="viewLinkBtn" target="_blank" rel="noopener noreferrer"><i class="bi bi-box-arrow-up-left ms-1"></i>مشاهده</a>
              </div>
            </div>

            <div id="resultGroupLinks" class="d-none">
              <label class="form-label">لینک مجموعه فایل‌ها (<span id="groupCount">0</span> فایل)</label>
              <div class="input-group mb-2">
                <input type="text" id="resultGroupLink" class="form-control" readonly>
                <button class="btn btn-upfa-success" type="button" id="copyGroupResultBtn"><i class="bi bi-clipboard ms-1"></i>کپی لینک</button>
                <a href="#" class="btn btn-upfa" id="viewGroupResultBtn" target="_blank" rel="noopener noreferrer"><i class="bi bi-box-arrow-up-left ms-1"></i>مشاهده</a>
              </div>
            </div>

            <small class="text-muted">این فایل(ها) در قسمت «فایل‌های من» هم ذخیره شد. برای مدیریت از هر دستگاه دیگری، لینک مدیریت اختصاصی هر فایل را در همان بخش پیدا می‌کنی.</small>
          </div>

        </div>
      </div>
    </div>
  </div>
</section>

<section id="my-uploads" class="py-5">
  <div class="container">
    <div class="row justify-content-center">
      <div class="col-lg-9">
        <div class="d-flex justify-content-between align-items-center mb-3">
          <h3 class="section-title mb-0"><i class="bi bi-folder2-open ms-2"></i>فایل‌های من</h3>
          <button class="btn btn-sm btn-upfa-ghost" id="refreshListBtn"><i class="bi bi-arrow-clockwise ms-1"></i>بروزرسانی</button>
        </div>
        <p class="section-sub small">لیست فایل‌هایی که از همین مرورگر آپلود کرده‌ای — این اطلاعات فقط روی دستگاه خودت (localStorage) ذخیره می‌شود. برای مدیریت از دستگاه دیگر، لینک مدیریت هر فایل را نگه دار.</p>

        <div id="myUploadsList" class="d-flex flex-column gap-2"></div>
        <div class="empty-state d-none" id="emptyState">
          <i class="bi bi-inbox"></i>
          <div>هنوز فایلی از این مرورگر آپلود نکرده‌ای.</div>
        </div>
      </div>
    </div>
  </div>
</section>

<section class="py-5" style="background:var(--d-bg-secondary); border-top:1px solid var(--d-border-subtle); border-bottom:1px solid var(--d-border-subtle);">
  <div class="container">
    <div class="text-center mb-4">
      <h3 class="section-title">چطور کار می‌کند؟</h3>
      <p class="section-sub">فقط سه مرحله ساده تا اشتراک‌گذاری فایل</p>
    </div>
    <div class="row g-3">
      <div class="col-md-4">
        <div class="step-card">
          <div class="step-num">۱</div>
          <h6>فایل را انتخاب کن</h6>
          <p>یک یا چند فایل را با درگ‌اند‌دراپ، پیست از کلیپ‌بورد یا انتخاب از سیستم بارگذاری کن.</p>
        </div>
      </div>
      <div class="col-md-4">
        <div class="step-card">
          <div class="step-num">۲</div>
          <h6>تنظیمات را مشخص کن</h6>
          <p>مدت زمان نگهداری، محدودیت تعداد دانلود و در صورت نیاز رمز عبور را تعیین کن.</p>
        </div>
      </div>
      <div class="col-md-4">
        <div class="step-card">
          <div class="step-num">۳</div>
          <h6>لینک را به اشتراک بگذار</h6>
          <p>لینک تولید شده را کپی کن و ارسال کن. لینک مدیریت اختصاصی هم برای خودت ذخیره می‌شود.</p>
        </div>
      </div>
    </div>
  </div>
</section>

<section id="faq" class="py-5">
  <div class="container">
    <div class="row justify-content-center">
      <div class="col-lg-9">
        <h3 class="section-title text-center mb-4">سوالات متداول</h3>
        <div class="accordion" id="faqAccordion">

          <div class="accordion-item">
            <h2 class="accordion-header">
              <button class="accordion-button" type="button" data-bs-toggle="collapse" data-bs-target="#faq1">آیا برای آپلود فایل نیاز به ثبت‌نام دارم؟</button>
            </h2>
            <div id="faq1" class="accordion-collapse collapse show" data-bs-parent="#faqAccordion">
              <div class="accordion-body">خیر. <?= htmlspecialchars(SITE_SHORT_NAME) ?> کاملا بدون نیاز به حساب کاربری کار می‌کند.</div>
            </div>
          </div>

          <div class="accordion-item">
            <h2 class="accordion-header">
              <button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#faq2">حداکثر حجم و تعداد فایل مجاز چقدر است؟</button>
            </h2>
            <div id="faq2" class="accordion-collapse collapse" data-bs-parent="#faqAccordion">
              <div class="accordion-body">حداکثر حجم هر فایل ۱۰۰ مگابایت است. می‌توانی تا <?= MAX_FILES_PER_BATCH ?> فایل را همزمان آپلود کنی که یک لینک مجموعه مشترک دریافت می‌کنند.</div>
            </div>
          </div>

          <div class="accordion-item">
            <h2 class="accordion-header">
              <button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#faq3">فایل من چه مدت روی سرور می‌ماند؟</button>
            </h2>
            <div id="faq3" class="accordion-collapse collapse" data-bs-parent="#faqAccordion">
              <div class="accordion-body">می‌توانی بین یک روز تا یک ماه انتخاب کنی، یا محدودیت «تعداد دانلود» بگذاری (مثلا خودتخریب پس از اولین دانلود). پس از پایان، فایل خودکار حذف می‌شود.</div>
            </div>
          </div>

          <div class="accordion-item">
            <h2 class="accordion-header">
              <button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#faq4">اگر مرورگرم را عوض کنم، باز هم می‌توانم فایلم را حذف کنم؟</button>
            </h2>
            <div id="faq4" class="accordion-collapse collapse" data-bs-parent="#faqAccordion">
              <div class="accordion-body">بله. بعد از هر آپلود، علاوه بر لینک اشتراک‌گذاری، یک «لینک مدیریت» اختصاصی هم دریافت می‌کنی که حذف/تمدید فایل را از هر دستگاه یا مرورگری ممکن می‌کند. آن را جایی امن نگه دار.</div>
            </div>
          </div>

          <div class="accordion-item">
            <h2 class="accordion-header">
              <button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#faq5">آیا فایل‌های من امن هستند؟</button>
            </h2>
            <div id="faq5" class="accordion-collapse collapse" data-bs-parent="#faqAccordion">
              <div class="accordion-body">فایل‌های آپلودی هرگز به‌صورت مستقیم و اجرایی روی سرور در دسترس نیستند. رمزهای عبور به‌صورت هش‌شده ذخیره می‌شوند و هر فایل قابل گزارش تخلف به مدیریت سایت هم هست.</div>
            </div>
          </div>

        </div>
      </div>
    </div>
  </div>
</section>

<?php include __DIR__ . '/includes/footer.php'; ?>
<script>window.UPFA_CAPTCHA_ENABLED = <?= CAPTCHA_ENABLED ? 'true' : 'false' ?>;</script>
<script src="/assets/js/main.js?v=<?= filemtime(__DIR__ . '/assets/js/main.js') ?>" defer></script>
