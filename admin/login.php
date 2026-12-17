<?php
require_once __DIR__ . '/auth.php';

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!empty($_SESSION['admin_login_locked_until']) && $_SESSION['admin_login_locked_until'] > time()) {
        $error = 'تلاش‌های ناموفق زیاد. کمی صبر کن.';
    } else {
        $username = trim((string)($_POST['username'] ?? ''));
        $password = (string)($_POST['password'] ?? '');

        $userOk = hash_equals(ADMIN_USERNAME, $username);
        $passOk = password_verify($password, ADMIN_PASSWORD_HASH);

        if ($userOk && $passOk) {
            session_regenerate_id(true);
            $_SESSION['admin_logged_in'] = true;
            $_SESSION['admin_login_attempts'] = 0;
            header('Location: /admin/index.php');
            exit;
        }

        $_SESSION['admin_login_attempts'] = ($_SESSION['admin_login_attempts'] ?? 0) + 1;
        if ($_SESSION['admin_login_attempts'] >= 5) {
            $_SESSION['admin_login_locked_until'] = time() + (10 * 60);
            $_SESSION['admin_login_attempts'] = 0;
            $error = 'تلاش‌های ناموفق زیاد. ۱۰ دقیقه دیگر دوباره تلاش کن.';
        } else {
            $error = 'نام کاربری یا رمز عبور اشتباه است.';
        }
    }
}

$page_title = 'ورود مدیریت | ' . SITE_SHORT_NAME;
$page_robots = 'noindex, nofollow';
include __DIR__ . '/../includes/header.php';
?>
<section class="py-5">
  <div class="container">
    <div class="row justify-content-center">
      <div class="col-md-5">
        <div class="upfa-panel p-4">
          <div class="text-center mb-4">
            <i class="bi bi-shield-lock-fill" style="font-size:2.5rem;color:var(--d-blurple)"></i>
            <h4 class="text-white mt-2">ورود به پنل مدیریت</h4>
          </div>
          <?php if ($error): ?>
            <div class="alert alert-danger small"><?= htmlspecialchars($error) ?></div>
          <?php endif; ?>
          <form method="post">
            <div class="mb-3">
              <label class="form-label">نام کاربری</label>
              <input type="text" name="username" class="form-control" required autofocus>
            </div>
            <div class="mb-3">
              <label class="form-label">رمز عبور</label>
              <input type="password" name="password" class="form-control" required>
            </div>
            <button type="submit" class="btn btn-upfa w-100"><i class="bi bi-box-arrow-in-left ms-1"></i>ورود</button>
          </form>
        </div>
      </div>
    </div>
  </div>
</section>
<?php include __DIR__ . '/../includes/footer.php'; ?>
