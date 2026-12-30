<?php
require_once __DIR__ . '/includes/env.php';
require_once __DIR__ . '/includes/security.php';

if (!defined('base_app')) {
    define('base_app', str_replace('\\', '/', __DIR__) . '/');
}

if (!defined('base_url')) {
    $envBaseUrl = env_get('BASE_URL');
    if ($envBaseUrl !== null && $envBaseUrl !== '') {
        $computedBaseUrl = rtrim($envBaseUrl, '/') . '/';
    } else {
        $appRootFs = str_replace('\\', '/', (string)realpath(__DIR__));
        $docRootFs = isset($_SERVER['DOCUMENT_ROOT']) && $_SERVER['DOCUMENT_ROOT'] !== ''
            ? str_replace('\\', '/', (string)realpath((string)$_SERVER['DOCUMENT_ROOT']))
            : '';
        $subPath = '/';
        if ($docRootFs !== '' && $appRootFs !== '' && str_starts_with(strtolower($appRootFs), strtolower($docRootFs))) {
            $rel = trim(substr($appRootFs, strlen($docRootFs)), '/');
            $subPath = $rel === '' ? '/' : '/' . $rel . '/';
        }
        $computedBaseUrl = $subPath;
    }
    define('base_url', $computedBaseUrl);
}
