<?php
start_secure_session();

$currentScript = str_replace('\\', '/', $_SERVER['SCRIPT_NAME'] ?? '');
$isLoginPage = str_ends_with($currentScript, '/admin/login.php');

if (!is_authenticated_staff() && !$isLoginPage) {
    redirect('admin/login.php');
}

if (is_authenticated_staff() && $isLoginPage) {
    redirect('admin/');
}
