<?php
if (!class_exists('DBConnection')) {
    require_once __DIR__ . '/../config.php';
}

class SystemSettings extends DBConnection
{
    private string $cacheFile;

    public function __construct()
    {
        parent::__construct();
        $this->cacheFile = sys_get_temp_dir() . '/csms_system_info_cache.json';
    }

    public function check_connection()
    {
        return $this->conn;
    }

    public function load_system_info(): void
    {
        $ttl = 60;
        if (
            isset($_SESSION['system_info'], $_SESSION['system_info_loaded_at'])
            && is_array($_SESSION['system_info'])
            && (time() - (int)$_SESSION['system_info_loaded_at']) < $ttl
        ) {
            return;
        }
        if (is_file($this->cacheFile) && (time() - (int)@filemtime($this->cacheFile)) < $ttl) {
            $cached = json_decode((string)@file_get_contents($this->cacheFile), true);
            if (is_array($cached) && !empty($cached)) {
                $_SESSION['system_info'] = $cached;
                $_SESSION['system_info_loaded_at'] = time();
                return;
            }
        }
        $this->update_system_info();
    }

    public function update_system_info(): bool
    {
        $qry = $this->conn->query('SELECT meta_field, meta_value FROM system_info');
        if ($qry === false) {
            return false;
        }
        $_SESSION['system_info'] = [];
        while ($row = $qry->fetch_assoc()) {
            $_SESSION['system_info'][$row['meta_field']] = $row['meta_value'];
        }
        $_SESSION['system_info_loaded_at'] = time();
        @file_put_contents($this->cacheFile, json_encode($_SESSION['system_info']));
        return true;
    }

    public function update_settings_info(): string
    {
        require_admin_role(true);
        require_csrf_or_json_fail();

        $allowedFields = ['name', 'short_name', 'email', 'contact', 'from_time', 'to_time', 'address'];
        $statements = [];

        foreach ($allowedFields as $key) {
            if (!array_key_exists($key, $_POST)) {
                continue;
            }
            $value = trim((string)$_POST[$key]);
            $existing = $this->conn->fetchOne('SELECT id FROM system_info WHERE meta_field = ?', [$key]);
            if ($existing) {
                $statements[] = [
                    'sql' => 'UPDATE system_info SET meta_value = ? WHERE meta_field = ?',
                    'params' => [$value, $key],
                ];
            } else {
                $statements[] = [
                    'sql' => 'INSERT INTO system_info (meta_field, meta_value) VALUES (?, ?)',
                    'params' => [$key, $value],
                ];
            }
        }

        if (!empty($statements)) {
            $batchRes = $this->conn->batch($statements);
            if ($batchRes === false) {
                return json_encode(['status' => 'failed', 'msg' => 'Failed to update system settings.']);
            }
        }

        // Strict allowlist for editable HTML content blocks (prevents path traversal)
        if (isset($_POST['content']) && is_array($_POST['content'])) {
            $allowedContent = ['welcome', 'about_us'];
            foreach ($_POST['content'] as $k => $v) {
                if (in_array($k, $allowedContent, true)) {
                    $cleanHtml = sanitize_rich_html((string)$v);
                    file_put_contents(base_app . $k . '.html', $cleanHtml);
                }
            }
        }

        $warnings = [];

        if (isset($_FILES['img']) && ($_FILES['img']['tmp_name'] ?? '') !== '') {
            $fname = 'uploads/logo-' . time() . '.png';
            $uploadResult = process_image_upload($_FILES['img'], base_app . $fname, 200, 200, true);
            if ($uploadResult['ok']) {
                $oldLogo = $this->info('logo');
                $this->upsertMeta('logo', $fname);
                if (is_string($oldLogo) && str_starts_with($oldLogo, 'uploads/') && $oldLogo !== $fname) {
                    $oldPath = base_app . explode('?', $oldLogo)[0];
                    if (is_file($oldPath)) {
                        @unlink($oldPath);
                    }
                }
            } else {
                $warnings[] = 'Logo upload: ' . $uploadResult['error'];
            }
        }

        if (isset($_FILES['cover']) && ($_FILES['cover']['tmp_name'] ?? '') !== '') {
            $fname = 'uploads/cover-' . time() . '.png';
            $uploadResult = process_image_upload($_FILES['cover'], base_app . $fname, 1280, 720, false);
            if ($uploadResult['ok']) {
                $oldCover = $this->info('cover');
                $this->upsertMeta('cover', $fname);
                if (is_string($oldCover) && str_starts_with($oldCover, 'uploads/') && $oldCover !== $fname) {
                    $oldPath = base_app . explode('?', $oldCover)[0];
                    if (is_file($oldPath)) {
                        @unlink($oldPath);
                    }
                }
            } else {
                $warnings[] = 'Cover upload: ' . $uploadResult['error'];
            }
        }

        $this->update_system_info();
        $msg = 'System Info Successfully Updated.';
        if (!empty($warnings)) {
            $msg .= ' (' . implode('; ', $warnings) . ')';
        }
        $this->set_flashdata('success', $msg);

        return json_encode(['status' => 'success', 'msg' => $msg]);
    }

    private function upsertMeta(string $field, string $value): void
    {
        $existing = $this->conn->fetchOne('SELECT id FROM system_info WHERE meta_field = ?', [$field]);
        if ($existing) {
            $this->conn->query('UPDATE system_info SET meta_value = ? WHERE meta_field = ?', [$value, $field]);
        } else {
            $this->conn->query('INSERT INTO system_info (meta_field, meta_value) VALUES (?, ?)', [$field, $value]);
        }
    }

    public function set_userdata($field = '', $value = ''): void
    {
        if ($field !== '' && $field !== 'password') {
            $_SESSION['userdata'][$field] = $value;
        }
    }

    public function userdata($field = '')
    {
        if (!empty($field)) {
            return $_SESSION['userdata'][$field] ?? null;
        }
        return false;
    }

    public function set_flashdata($flash = '', $value = ''): bool
    {
        if (!empty($flash) && !empty($value)) {
            $_SESSION['flashdata'][$flash] = $value;
            return true;
        }
        return false;
    }

    public function chk_flashdata($flash = ''): bool
    {
        return isset($_SESSION['flashdata'][$flash]);
    }

    public function flashdata($flash = '')
    {
        if (!empty($flash) && isset($_SESSION['flashdata'][$flash])) {
            $tmp = $_SESSION['flashdata'][$flash];
            unset($_SESSION['flashdata'][$flash]);
            return $tmp;
        }
        return false;
    }

    public function sess_des(): bool
    {
        if (isset($_SESSION['userdata'])) {
            unset($_SESSION['userdata']);
        }
        return true;
    }

    public function info($field = '')
    {
        if (!empty($field)) {
            return $_SESSION['system_info'][$field] ?? false;
        }
        return false;
    }

    public function set_info($field = '', $value = ''): void
    {
        if (!empty($field)) {
            $_SESSION['system_info'][$field] = $value;
        }
    }
}

$_settings = new SystemSettings();
$_settings->load_system_info();

if (isset($_SERVER['SCRIPT_FILENAME']) && realpath((string)$_SERVER['SCRIPT_FILENAME']) === __FILE__) {
    header('Content-Type: application/json');
    $action = !isset($_GET['f']) ? 'none' : strtolower((string)$_GET['f']);
    switch ($action) {
        case 'update_settings':
            echo $_settings->update_settings_info();
            break;
        default:
            http_response_code(404);
            echo json_encode(['status' => 'failed', 'msg' => 'Unknown action.']);
            break;
    }
}
