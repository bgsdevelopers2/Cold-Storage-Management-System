<?php
require_once __DIR__ . '/../config.php';

class Login extends DBConnection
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

    public function index(): void
    {
        http_response_code(403);
        echo '<h1>Access Denied</h1> <a href="' . e(base_url) . '">Go Back.</a>';
    }

    public function attemptLogin(string $username, string $password): array
    {
        $username = trim($username);
        if ($username === '' || $password === '') {
            return ['status' => 'incorrect', 'msg' => 'Username and password are required.'];
        }

        $user = $this->conn->fetchOne(
            'SELECT id, firstname, middlename, lastname, username, password, avatar, type, status FROM users WHERE username = ? LIMIT 1',
            [$username]
        );

        if (!$user || !password_verify($password, (string)$user['password'])) {
            return ['status' => 'incorrect', 'msg' => 'Incorrect username or password'];
        }

        if ((int)$user['status'] !== 1) {
            return ['status' => 'notverified', 'msg' => 'Your Account is not yet verified.'];
        }

        session_regenerate_id(true);
        $this->conn->query(
            'UPDATE users SET last_login = ? WHERE id = ?',
            [date('Y-m-d H:i:s'), (int)$user['id']]
        );

        foreach ($user as $k => $v) {
            if (!is_numeric($k) && $k !== 'password') {
                $this->settings->set_userdata($k, $v);
            }
        }
        $this->settings->set_userdata('login_type', 1);

        return ['status' => 'success'];
    }

    public function login(): string
    {
        require_csrf_or_json_fail();
        $res = $this->attemptLogin((string)($_POST['username'] ?? ''), (string)($_POST['password'] ?? ''));
        return json_encode($res);
    }

    public function logout(): void
    {
        $this->settings->sess_des();
        $_SESSION = [];
        if (ini_get('session.use_cookies')) {
            $params = session_get_cookie_params();
            setcookie(
                session_name(),
                '',
                time() - 42000,
                $params['path'] ?? '/',
                $params['domain'] ?? '',
                (bool)($params['secure'] ?? false),
                (bool)($params['httponly'] ?? true)
            );
        }
        session_destroy();
        redirect('admin/login.php');
    }
}

if (isset($_SERVER['SCRIPT_FILENAME']) && realpath((string)$_SERVER['SCRIPT_FILENAME']) === __FILE__) {
    $action = !isset($_GET['f']) ? 'none' : strtolower((string)$_GET['f']);
    $auth = new Login();
    switch ($action) {
        case 'login':
            header('Content-Type: application/json');
            echo $auth->login();
            break;
        case 'logout':
            $auth->logout();
            break;
        default:
            $auth->index();
            break;
    }
}
