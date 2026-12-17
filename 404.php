<?php
require_once __DIR__ . '/includes/functions.php';
http_response_code(404);
$page_title = 'صفحه یافت نشد (۴۰۴) | ' . SITE_SHORT_NAME;
$page_robots = 'noindex, nofollow';
include __DIR__ . '/includes/header.php';
?>
<section class="py-5">
  <div class="container text-center">
    <i class="bi bi-signpost-split display-1 text-primary-emphasis"></i>
    <h1 class="text-white mt-3">۴۰۴ — صفحه پیدا نشد</h1>
    <p class="text-muted">صفحه‌ای که دنبالش بودی وجود ندارد یا جابه‌جا شده است.</p>
    <a href="/" class="btn btn-upfa mt-2"><i class="bi bi-house ms-1"></i> بازگشت به صفحه اصلی</a>
  </div>
</section>
<?php include __DIR__ . '/includes/footer.php'; ?>
