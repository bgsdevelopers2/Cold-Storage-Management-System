<?php
/**
 * Security Helpers:
 * - Proxy-aware secure session configuration
 * - HTML escaping helper
 * - Strict route allowlisting (anti-LFI)
 * - CSRF token generation & verification
 * - Role-based access control
 * - Image upload validation
 */

if (!function_exists('is_https_request')) {
    function is_https_request(): bool
    {
        if (!empty($_SERVER['HTTPS']) && strtolower((string)$_SERVER['HTTPS']) !== 'off') {
            return true;
        }
        if (!empty($_SERVER['HTTP_X_FORWARDED_PROTO']) && str_contains(strtolower((string)$_SERVER['HTTP_X_FORWARDED_PROTO']), 'https')) {
            return true;
        }
        if (!empty($_SERVER['HTTP_X_FORWARDED_SSL']) && strtolower((string)$_SERVER['HTTP_X_FORWARDED_SSL']) === 'on') {
            return true;
        }
        if (!empty($_SERVER['HTTP_CF_VISITOR']) && str_contains((string)$_SERVER['HTTP_CF_VISITOR'], '"https"')) {
            return true;
        }
        return isset($_SERVER['SERVER_PORT']) && (int)$_SERVER['SERVER_PORT'] === 443;
    }
}

if (!function_exists('start_secure_session')) {
    function start_secure_session(): void
    {
        if (session_status() === PHP_SESSION_ACTIVE) {
            return;
        }

        $isHttps = is_https_request();
        ini_set('session.use_strict_mode', '1');
        ini_set('session.use_only_cookies', '1');
        ini_set('session.cookie_httponly', '1');
        ini_set('session.cookie_samesite', 'Lax');
        ini_set('session.cookie_secure', $isHttps ? '1' : '0');

        session_set_cookie_params([
            'lifetime' => 0,
            'path' => '/',
            'domain' => '',
            'secure' => $isHttps,
            'httponly' => true,
            'samesite' => 'Lax',
        ]);

        session_start();
    }
}

if (!function_exists('e')) {
    function e(mixed $value): string
    {
        return htmlspecialchars((string)($value ?? ''), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    }
}

if (!function_exists('resolve_allowed_page')) {
    function resolve_allowed_page(?string $requested, array $allowedMap, string $default = 'home'): string
    {
        $page = trim((string)($requested ?? ''));
        if ($page === '') {
            $page = $default;
        }
        // Normalize trailing slashes
        $page = trim($page, '/');
        if (array_key_exists($page, $allowedMap)) {
            return $page;
        }
        return '404';
    }
}

if (!function_exists('csrf_token')) {
    function csrf_token(): string
    {
        start_secure_session();
        if (empty($_SESSION['_csrf_token'])) {
            $_SESSION['_csrf_token'] = bin2hex(random_bytes(32));
        }
        return $_SESSION['_csrf_token'];
    }
}

if (!function_exists('verify_csrf_token')) {
    function verify_csrf_token(): bool
    {
        start_secure_session();
        $sessionToken = $_SESSION['_csrf_token'] ?? '';
        if ($sessionToken === '') {
            return false;
        }
        $provided = $_POST['_token'] ?? ($_SERVER['HTTP_X_CSRF_TOKEN'] ?? '');
        if (!is_string($provided) || $provided === '') {
            return false;
        }
        return hash_equals($sessionToken, $provided);
    }
}

if (!function_exists('require_csrf_or_json_fail')) {
    function require_csrf_or_json_fail(): void
    {
        if (!verify_csrf_token()) {
            http_response_code(403);
            header('Content-Type: application/json');
            echo json_encode(['status' => 'failed', 'msg' => 'Invalid or expired security token. Please refresh the page.']);
            exit;
        }
    }
}

if (!function_exists('is_authenticated_staff')) {
    function is_authenticated_staff(): bool
    {
        return isset($_SESSION['userdata']['id'], $_SESSION['userdata']['login_type'])
            && (int)$_SESSION['userdata']['id'] > 0
            && (int)$_SESSION['userdata']['login_type'] === 1;
    }
}

if (!function_exists('is_administrator')) {
    function is_administrator(): bool
    {
        return is_authenticated_staff() && isset($_SESSION['userdata']['type']) && (int)$_SESSION['userdata']['type'] === 1;
    }
}

if (!function_exists('require_staff_auth')) {
    function require_staff_auth(bool $jsonResponse = false): void
    {
        if (!is_authenticated_staff()) {
            if ($jsonResponse) {
                http_response_code(401);
                header('Content-Type: application/json');
                echo json_encode(['status' => 'failed', 'msg' => 'Unauthorized. Please log in.']);
                exit;
            }
            redirect('admin/login.php');
            exit;
        }
    }
}

if (!function_exists('require_admin_role')) {
    function require_admin_role(bool $jsonResponse = false): void
    {
        require_staff_auth($jsonResponse);
        if (!is_administrator()) {
            if ($jsonResponse) {
                http_response_code(403);
                header('Content-Type: application/json');
                echo json_encode(['status' => 'failed', 'msg' => 'Forbidden. Administrator privileges required.']);
                exit;
            }
            echo '<div class="alert alert-danger m-3">Access Denied: Administrator privileges required.</div>';
            exit;
        }
    }
}

if (!function_exists('process_image_upload')) {
    /**
     * Validates an uploaded PNG/JPEG image and saves it safely.
     * Uses GD resampling when available, falling back to safe copy when GD is absent.
     *
     * @return array{ok:bool, error:?string}
     */
    function process_image_upload(array $file, string $destAbsolutePath, int $targetWidth, int $targetHeight, bool $preserveAlpha = false): array
    {
        if (!isset($file['tmp_name']) || $file['tmp_name'] === '' || ($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
            return ['ok' => false, 'error' => 'No valid image uploaded.'];
        }

        $maxBytes = 5 * 1024 * 1024; // 5 MB
        if (($file['size'] ?? 0) > $maxBytes) {
            return ['ok' => false, 'error' => 'Image exceeds 5MB limit.'];
        }

        $upload = $file['tmp_name'];
        $finfoType = function_exists('mime_content_type') ? @mime_content_type($upload) : null;
        $imgInfo = @getimagesize($upload);
        if ($imgInfo === false || empty($imgInfo['mime'])) {
            return ['ok' => false, 'error' => 'Invalid image file.'];
        }

        $mime = $imgInfo['mime'];
        $allowed = ['image/png', 'image/jpeg'];
        if (!in_array($mime, $allowed, true) || ($finfoType !== null && !in_array($finfoType, $allowed, true))) {
            return ['ok' => false, 'error' => 'Invalid file type. Only PNG and JPEG images are allowed.'];
        }

        $dir = dirname($destAbsolutePath);
        if (!is_dir($dir)) {
            @mkdir($dir, 0775, true);
        }

        if (function_exists('imagecreatetruecolor') && function_exists('imagepng')) {
            [$width, $height] = $imgInfo;
            $tImage = imagecreatetruecolor($targetWidth, $targetHeight);
            if ($preserveAlpha) {
                imagealphablending($tImage, false);
                imagesavealpha($tImage, true);
            }
            $gdImg = ($mime === 'image/png') ? @imagecreatefrompng($upload) : @imagecreatefromjpeg($upload);
            if ($gdImg) {
                imagecopyresampled($tImage, $gdImg, 0, 0, 0, 0, $targetWidth, $targetHeight, $width, $height);
                if (is_file($destAbsolutePath)) {
                    @unlink($destAbsolutePath);
                }
                $saved = imagepng($tImage, $destAbsolutePath);
                imagedestroy($gdImg);
                imagedestroy($tImage);
                return $saved ? ['ok' => true, 'error' => null] : ['ok' => false, 'error' => 'Failed to save processed image.'];
            }
        }

        if (is_file($destAbsolutePath)) {
            @unlink($destAbsolutePath);
        }
        if (is_uploaded_file($upload)) {
            $moved = @move_uploaded_file($upload, $destAbsolutePath);
        } else {
            $moved = @copy($upload, $destAbsolutePath);
        }

        return $moved ? ['ok' => true, 'error' => null] : ['ok' => false, 'error' => 'Failed to save uploaded image.'];
    }
}
