<?php
ob_start();

require_once __DIR__ . '/includes/env.php';
require_once __DIR__ . '/includes/security.php';

$timezone = env_get('APP_TIMEZONE', 'Asia/Kolkata') ?: 'Asia/Kolkata';
ini_set('date.timezone', $timezone);
date_default_timezone_set($timezone);

start_secure_session();

require_once __DIR__ . '/initialize.php';
require_once __DIR__ . '/classes/DBConnection.php';
require_once __DIR__ . '/classes/SystemSettings.php';

$db = new DBConnection();
$conn = $db->conn;

function redirect($url = '')
{
    if (!empty($url)) {
        $target = (str_starts_with($url, 'http://') || str_starts_with($url, 'https://'))
            ? $url
            : base_url . ltrim($url, '/');
        if (!headers_sent()) {
            header('Location: ' . $target);
            exit;
        }
        echo '<script>location.href=' . json_encode($target) . ';</script>';
        exit;
    }
}

function validate_image($file)
{
    if (!empty($file)) {
        $ex = explode('?', (string)$file);
        $filePath = ltrim($ex[0], '/');
        $param = isset($ex[1]) ? '?' . $ex[1] : '';
        if ($filePath !== '' && is_file(base_app . $filePath)) {
            return base_url . $filePath . $param;
        }
    }
    return base_url . 'dist/img/no-image-available.png';
}

function sanitize_rich_html(string $html): string
{
    $decoded = html_entity_decode($html, ENT_QUOTES | ENT_HTML5, 'UTF-8');
    $decoded = preg_replace('#<script\b[^>]*>.*?</script>#is', '', $decoded) ?? '';
    $decoded = preg_replace('#\son\w+\s*=\s*(["\']).*?\1#is', '', $decoded) ?? '';
    $decoded = preg_replace('#\son\w+\s*=\s*[^\s>]+#is', '', $decoded) ?? '';
    $decoded = preg_replace('#(href|src)\s*=\s*(["\'])\s*javascript:.*?\2#is', '$1=$2#$2', $decoded) ?? '';
    return $decoded;
}

function isMobileDevice()
{
    $ua = $_SERVER['HTTP_USER_AGENT'] ?? '';
    if ($ua === '') {
        return false;
    }
    $aMobileUA = [
        '/iphone/i' => 'iPhone',
        '/ipod/i' => 'iPod',
        '/ipad/i' => 'iPad',
        '/android/i' => 'Android',
        '/blackberry/i' => 'BlackBerry',
        '/webos/i' => 'Mobile',
    ];

    foreach ($aMobileUA as $sMobileKey => $sMobileOS) {
        if (preg_match($sMobileKey, $ua)) {
            return true;
        }
    }
    return false;
}
