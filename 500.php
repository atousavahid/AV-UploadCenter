<?php
require_once __DIR__ . '/includes/functions.php';
http_response_code(500);
$page_title = 'خطای سرور (۵۰۰) | ' . SITE_SHORT_NAME;
$page_robots = 'noindex, nofollow';
include __DIR__ . '/includes/header.php';
?>
<section class="py-5">
  <div class="container text-center">
    <i class="bi bi-exclamation-octagon display-1 text-danger"></i>
    <h1 class="text-white mt-3">۵۰۰ — خطای داخلی سرور</h1>
    <p class="text-muted">مشکلی پیش آمد. لطفا کمی بعد دوباره تلاش کن.</p>
    <a href="/" class="btn btn-upfa mt-2"><i class="bi bi-house ms-1"></i> بازگشت به صفحه اصلی</a>
  </div>
</section>
<?php include __DIR__ . '/includes/footer.php'; ?>
