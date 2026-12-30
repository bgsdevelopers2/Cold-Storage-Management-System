<?php
require_once __DIR__ . '/../config.php';

class Users extends DBConnection
{
    private SystemSettings $settings;

    public function __construct()
    {
        global $_settings;
        $this->settings = $_settings;
        parent::__construct();
    }

    public function __destruct()
    {
        parent::__destruct();
    }

    public function save_users(): string
    {
        require_staff_auth(true);
        require_csrf_or_json_fail();

        $currentUserId = (int)$this->settings->userdata('id');
        $isAdmin = is_administrator();
        $id = isset($_POST['id']) && $_POST['id'] !== '' ? (int)$_POST['id'] : 0;

        // Only administrators can create new users or edit other users
        if ($id === 0 || $id !== $currentUserId) {
            require_admin_role(true);
        }

        $firstname = trim((string)($_POST['firstname'] ?? ''));
        $middlename = trim((string)($_POST['middlename'] ?? ''));
        $lastname = trim((string)($_POST['lastname'] ?? ''));
        $username = trim((string)($_POST['username'] ?? ''));
        $password = (string)($_POST['password'] ?? '');

        if ($firstname === '' || $lastname === '' || $username === '') {
            return json_encode(['status' => 'failed', 'msg' => 'First name, last name, and username are required.']);
        }

        if ($id === 0 && strlen($password) < 6) {
            return json_encode(['status' => 'failed', 'msg' => 'Password must be at least 6 characters for new users.']);
        }
        if ($id > 0 && $password !== '' && strlen($password) < 6) {
            return json_encode(['status' => 'failed', 'msg' => 'New password must be at least 6 characters.']);
        }

        if ($id > 0) {
            $dup = $this->conn->fetchOne('SELECT id FROM users WHERE username = ? AND id != ?', [$username, $id]);
        } else {
            $dup = $this->conn->fetchOne('SELECT id FROM users WHERE username = ?', [$username]);
        }
        if ($dup) {
            return json_encode(['status' => 'failed', 'code' => 3, 'msg' => 'Username already exists.']);
        }

        $type = $isAdmin && isset($_POST['type']) && in_array((int)$_POST['type'], [1, 2], true)
            ? (int)$_POST['type']
            : ($id > 0 ? (int)($this->conn->fetchOne('SELECT type FROM users WHERE id = ?', [$id])['type'] ?? 2) : 2);

        $status = $isAdmin && isset($_POST['status']) && in_array((int)$_POST['status'], [0, 1], true)
            ? (int)$_POST['status']
            : 1;

        $now = date('Y-m-d H:i:s');

        if ($id === 0) {
            $hash = password_hash($password, PASSWORD_BCRYPT);
            $qry = $this->conn->query(
                'INSERT INTO users (firstname, middlename, lastname, username, password, type, status, date_added, date_updated) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)',
                [$firstname, $middlename !== '' ? $middlename : null, $lastname, $username, $hash, $type, $status, $now, $now]
            );
            if (!$qry) {
                return json_encode(['status' => 'failed', 'msg' => 'Unable to save user details.']);
            }
            $id = $this->conn->insert_id;
            $msg = 'User Details successfully saved.';
        } else {
            if ($password !== '') {
                $hash = password_hash($password, PASSWORD_BCRYPT);
                $qry = $this->conn->query(
                    'UPDATE users SET firstname = ?, middlename = ?, lastname = ?, username = ?, password = ?, type = ?, date_updated = ? WHERE id = ?',
                    [$firstname, $middlename !== '' ? $middlename : null, $lastname, $username, $hash, $type, $now, $id]
                );
            } else {
                $qry = $this->conn->query(
                    'UPDATE users SET firstname = ?, middlename = ?, lastname = ?, username = ?, type = ?, date_updated = ? WHERE id = ?',
                    [$firstname, $middlename !== '' ? $middlename : null, $lastname, $username, $type, $now, $id]
                );
            }
            if (!$qry) {
                return json_encode(['status' => 'failed', 'msg' => 'Unable to update user details.']);
            }
            if ($id === $currentUserId) {
                $this->settings->set_userdata('firstname', $firstname);
                $this->settings->set_userdata('middlename', $middlename);
                $this->settings->set_userdata('lastname', $lastname);
                $this->settings->set_userdata('username', $username);
                $this->settings->set_userdata('type', $type);
            }
            $msg = 'User Details successfully updated.';
        }

        if (isset($_FILES['img']) && ($_FILES['img']['tmp_name'] ?? '') !== '') {
            $fname = 'uploads/avatar-' . $id . '.png';
            $uploadRes = process_image_upload($_FILES['img'], base_app . $fname, 200, 200, true);
            if ($uploadRes['ok']) {
                $avatarWithVer = $fname . '?v=' . time();
                $this->conn->query('UPDATE users SET avatar = ? WHERE id = ?', [$avatarWithVer, $id]);
                if ($id === $currentUserId) {
                    $this->settings->set_userdata('avatar', $avatarWithVer);
                }
            } else {
                $msg .= ' (Avatar skipped: ' . $uploadRes['error'] . ')';
            }
        }

        $this->settings->set_flashdata('success', $msg);
        return json_encode(['status' => 'success', 'code' => 1, 'msg' => $msg]);
    }

    public function delete_users(): string
    {
        require_admin_role(true);
        require_csrf_or_json_fail();

        $id = isset($_POST['id']) ? (int)$_POST['id'] : 0;
        if ($id <= 1 || $id === (int)$this->settings->userdata('id')) {
            return json_encode(['status' => 'failed', 'msg' => 'Cannot delete the primary administrator or your active account.']);
        }

        $row = $this->conn->fetchOne('SELECT avatar FROM users WHERE id = ?', [$id]);
        if (!$row) {
            return json_encode(['status' => 'failed', 'msg' => 'User not found.']);
        }

        $del = $this->conn->query('DELETE FROM users WHERE id = ?', [$id]);
        if (!$del) {
            return json_encode(['status' => 'failed', 'msg' => 'Failed to delete user.']);
        }

        if (!empty($row['avatar'])) {
            $avatarPath = explode('?', (string)$row['avatar'])[0];
            if (str_starts_with($avatarPath, 'uploads/') && is_file(base_app . $avatarPath)) {
                @unlink(base_app . $avatarPath);
            }
        }

        $this->settings->set_flashdata('success', 'User Details successfully deleted.');
        return json_encode(['status' => 'success']);
    }

    public function verify_user(): string
    {
        require_admin_role(true);
        require_csrf_or_json_fail();

        $id = isset($_POST['id']) ? (int)$_POST['id'] : 0;
        if ($id <= 0) {
            return json_encode(['status' => 'failed', 'msg' => 'Invalid user ID.']);
        }

        $upd = $this->conn->query('UPDATE users SET status = 1, date_updated = ? WHERE id = ?', [date('Y-m-d H:i:s'), $id]);
        if (!$upd) {
            return json_encode(['status' => 'failed', 'msg' => 'Failed to verify user.']);
        }

        $this->settings->set_flashdata('success', 'User has been verified successfully.');
        return json_encode(['status' => 'success']);
    }
}

$users = new Users();
$action = !isset($_GET['f']) ? 'none' : strtolower((string)$_GET['f']);
header('Content-Type: application/json');
switch ($action) {
    case 'save':
        echo $users->save_users();
        break;
    case 'delete':
        echo $users->delete_users();
        break;
    case 'verify_user':
        echo $users->verify_user();
        break;
    default:
        http_response_code(404);
        echo json_encode(['status' => 'failed', 'msg' => 'Unknown action.']);
        break;
}
