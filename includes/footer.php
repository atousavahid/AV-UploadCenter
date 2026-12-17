</main>

<footer class="upfa-footer mt-5">
  <div class="container py-4">
    <div class="row gy-4">
      <div class="col-md-4">
        <a href="/" class="upfa-brand mb-2 d-inline-flex" aria-label="<?= htmlspecialchars(SITE_SHORT_NAME) ?>"><span class="upfa-logo" aria-hidden="true"><i class="bi bi-cloud-arrow-up-fill"></i></span><span><?= htmlspecialchars(SITE_SHORT_NAME) ?></span></a>
        <p class="text-muted small mb-0">آپلود سنتر رایگان، ساده و بدون نیاز به ثبت‌نام. فایل‌هاتو آپلود کن، لینک بگیر، به اشتراک بذار. با خیال راحت.</p>
      </div>
      <div class="col-6 col-md-2">
        <h6 class="text-uppercase small fw-bold text-secondary-emphasis">لینک‌ها</h6>
        <ul class="list-unstyled small">
          <li><a href="/#upload" class="footer-link">آپلود فایل</a></li>
          <li><a href="/#my-uploads" class="footer-link">فایل‌های من</a></li>
          <li><a href="/#faq" class="footer-link">سوالات متداول</a></li>
        </ul>
      </div>
      <div class="col-6 col-md-3">
        <h6 class="text-uppercase small fw-bold text-secondary-emphasis">قوانین</h6>
        <ul class="list-unstyled small">
          <li class="footer-link">حداکثر حجم: ۱۰۰ مگابایت</li>
          <li class="footer-link">پشتیبانی از تمام فرمت‌ها</li>
          <li class="footer-link">حذف خودکار پس از انقضا</li>
          <li class="footer-link">بدون نیاز به حساب کاربری</li>
        </ul>
      </div>
      <div class="col-md-3">
        <h6 class="text-uppercase small fw-bold text-secondary-emphasis">وضعیت</h6>
        <p class="small text-muted mb-0"><i class="bi bi-shield-check text-success ms-1" aria-hidden="true"></i> اتصال امن و رمزنگاری‌شده</p>
        <p class="small text-muted mb-0"><i class="bi bi-hdd-network text-success ms-1" aria-hidden="true"></i> سرور آماده دریافت فایل</p>
      </div>
    </div>
    <hr class="border-secondary-subtle my-3">
    <div class="d-flex flex-column flex-sm-row justify-content-between align-items-center small text-muted gap-2">
      <span>© <?= date('Y') ?> <?= htmlspecialchars(SITE_SHORT_NAME) ?>. تمام حقوق محفوظ است.</span>
      <span>ساخته‌شده با <i class="bi bi-heart-fill text-danger" aria-hidden="true"></i> توسط آتوسا وحید </span>
    </div>
  </div>
</footer>

<div class="toast-container position-fixed bottom-0 start-50 translate-middle-x p-3" id="toastContainer" style="z-index:1080" aria-live="polite" aria-atomic="true"></div>

<script src="/assets/vendor/bootstrap/bootstrap.bundle.min.js" defer></script>
</body>
</html>
