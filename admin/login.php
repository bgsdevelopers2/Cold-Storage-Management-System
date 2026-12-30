<?php
require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/inc/sess_auth.php';
require_once __DIR__ . '/../classes/Login.php';

$loginError = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf_token()) {
        $loginError = 'Invalid or expired security token. Please try again.';
    } else {
        $auth = new Login();
        $res = $auth->attemptLogin((string)($_POST['username'] ?? ''), (string)($_POST['password'] ?? ''));
        if (($res['status'] ?? '') === 'success') {
            redirect('admin/');
        }
        $loginError = $res['msg'] ?? 'Incorrect username or password';
    }
}
?>
<!DOCTYPE html>
<html lang="en" class="" style="height: auto;">
<?php require_once('inc/header.php'); ?>
<body class="hold-transition">
  <style>
    html, body{
      min-height: 100vh !important;
      width: 100% !important;
    }
    body{
      background-image: url("<?= e(validate_image($_settings->info('cover'))) ?>");
      background-size: cover;
      background-position: center center;
      background-repeat: no-repeat;
      display: flex;
      align-items: center;
      justify-content: center;
      padding: 2rem 1rem;
    }
    .login-title{
      text-shadow: 2px 2px 6px rgba(0, 0, 0, 0.85);
      font-size: 2.5rem !important;
      color: #fff !important;
    }
    #logo-img{
      height: 120px;
      width: 120px;
      object-fit: scale-down;
      object-position: center center;
      border-radius: 100%;
      background: rgba(255,255,255,0.9);
      padding: 4px;
    }
    .login-box-wrap{
      width: 100%;
      max-width: 420px;
      margin: 0 auto;
    }
  </style>
  <div class="container">
    <div class="text-center mb-4">
      <img src="<?= e(validate_image($_settings->info('logo'))) ?>" alt="Logo" id="logo-img" class="mb-3 shadow">
      <h1 class="login-title"><b><?= e($_settings->info('name')) ?> - Admin</b></h1>
    </div>
    <div class="login-box-wrap">
      <div class="card card-outline card-primary rounded-0 shadow-lg">
        <div class="card-header rounded-0">
          <h4 class="text-purple text-center mb-0"><b>Admin / Staff Login</b></h4>
        </div>
        <div class="card-body rounded-0">
          <form id="login-frm" action="<?= e(base_url) ?>admin/login.php" method="post">
            <?php if ($loginError !== ''): ?>
              <div class="alert alert-danger text-white err_msg"><i class="fa fa-exclamation-triangle"></i> <?= e($loginError) ?></div>
            <?php endif; ?>
            <input type="hidden" name="_token" value="<?= e(csrf_token()) ?>">
            <div class="input-group mb-3">
              <input type="text" class="form-control" autofocus name="username" placeholder="Username" value="<?= e($_POST['username'] ?? '') ?>" required>
              <div class="input-group-append">
                <div class="input-group-text">
                  <span class="fas fa-user"></span>
                </div>
              </div>
            </div>
            <div class="input-group mb-3">
              <input type="password" class="form-control" name="password" placeholder="Password" required>
              <div class="input-group-append">
                <div class="input-group-text">
                  <span class="fas fa-lock"></span>
                </div>
              </div>
            </div>
            <div class="row align-items-center">
              <div class="col-7">
                <a href="<?= e(base_url) ?>">Go to Website</a>
              </div>
              <div class="col-5">
                <button type="submit" class="btn btn-primary btn-block btn-flat">Sign In</button>
              </div>
            </div>
          </form>
        </div>
      </div>
    </div>
  </div>

<!-- Bootstrap 4 -->
<script src="<?= e(base_url) ?>plugins/bootstrap/js/bootstrap.bundle.min.js"></script>
<!-- AdminLTE App -->
<script src="<?= e(base_url) ?>dist/js/adminlte.min.js"></script>
<script>
  $(document).ready(function(){
    end_loader();
  });
</script>
</body>
</html>
