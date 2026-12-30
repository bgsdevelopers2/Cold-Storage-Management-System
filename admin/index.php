<?php
require_once('../config.php');
require_once('inc/sess_auth.php');
?>
<!DOCTYPE html>
<html lang="en" class="" style="height: auto;">
<?php require_once('inc/header.php'); ?>
<?php
$allowedAdminPages = [
    'home' => 'home.php',
    'bookings' => 'bookings/index.php',
    'bookings/view_details' => 'bookings/view_details.php',
    'inquiries' => 'inquiries/index.php',
    'storages' => 'storages/index.php',
    'user' => 'user/index.php',
    'user/list' => 'user/list.php',
    'user/manage_user' => 'user/manage_user.php',
    'system_info' => 'system_info/index.php',
];
$adminOnlyPages = ['storages', 'user/list', 'user/manage_user', 'system_info'];
$page = resolve_allowed_page($_GET['page'] ?? 'home', $allowedAdminPages, 'home');
?>
<body class="sidebar-mini layout-fixed control-sidebar-slide-open layout-navbar-fixed sidebar-mini-md sidebar-mini-xs" style="height: auto;">
  <div class="wrapper">
    <?php require_once('inc/topBarNav.php'); ?>
    <?php require_once('inc/navigation.php'); ?>
    <?php if ($_settings->chk_flashdata('success')): ?>
      <script>
        alert_toast(<?= json_encode((string)$_settings->flashdata('success')) ?>, 'success');
      </script>
    <?php endif; ?>
    <div class="content-wrapper pt-3" style="min-height: 567.854px;">
      <section class="content">
        <div class="container-fluid">
          <?php
          if ($page === '404' || !isset($allowedAdminPages[$page]) || !is_file($allowedAdminPages[$page])) {
              http_response_code(404);
              include '404.html';
          } elseif (in_array($page, $adminOnlyPages, true) && !is_administrator()) {
              http_response_code(403);
              echo '<div class="alert alert-danger m-3"><i class="fas fa-ban mr-2"></i>Access Denied: Administrator privileges are required to view this page.</div>';
          } else {
              include $allowedAdminPages[$page];
          }
          ?>
        </div>
      </section>
      <div class="modal fade" id="confirm_modal" role="dialog">
        <div class="modal-dialog modal-md modal-dialog-centered rounded-0" role="document">
          <div class="modal-content">
            <div class="modal-header">
              <h5 class="modal-title">Confirmation</h5>
            </div>
            <div class="modal-body">
              <div id="delete_content"></div>
            </div>
            <div class="modal-footer">
              <button type="button" class="btn btn-primary btn-flat" id="confirm" onclick="">Continue</button>
              <button type="button" class="btn btn-secondary btn-flat" data-dismiss="modal">Close</button>
            </div>
          </div>
        </div>
      </div>
      <div class="modal fade rounded-0" id="uni_modal" role="dialog">
        <div class="modal-dialog modal-md modal-dialog-centered rounded-0" role="document">
          <div class="modal-content rounded-0">
            <div class="modal-header rounded-0">
              <h5 class="modal-title"></h5>
            </div>
            <div class="modal-body rounded-0"></div>
            <div class="modal-footer">
              <button type="button" class="btn btn-primary btn-flat" id="submit" onclick="$('#uni_modal form').submit()">Save</button>
              <button type="button" class="btn btn-secondary btn-flat" data-dismiss="modal">Cancel</button>
            </div>
          </div>
        </div>
      </div>
      <div class="modal fade rounded-0" id="uni_modal_right" role="dialog">
        <div class="modal-dialog modal-full-height modal-md rounded-0" role="document">
          <div class="modal-content">
            <div class="modal-header">
              <h5 class="modal-title"></h5>
              <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                <span class="fa fa-arrow-right"></span>
              </button>
            </div>
            <div class="modal-body"></div>
          </div>
        </div>
      </div>
      <div class="modal fade rounded-0" id="viewer_modal" role="dialog">
        <div class="modal-dialog modal-md rounded-0" role="document">
          <div class="modal-content">
            <button type="button" class="btn-close" data-dismiss="modal"><span class="fa fa-times"></span></button>
            <img src="" alt="">
          </div>
        </div>
      </div>
    </div>
    <?php require_once('inc/footer.php'); ?>
</body>
</html>
