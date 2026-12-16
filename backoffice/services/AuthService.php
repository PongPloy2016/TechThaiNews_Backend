<?php
/**
 * Session & CSRF Authentication Service for Gold Gold Help BeCare Back Office
 */

class AuthService
{
    public static function startSession(): void
    {
        if (session_status() === PHP_SESSION_NONE) {
            session_name('gogo_becare_admin');
            @session_start();
        }
    }

    public static function isAuthenticated(): bool
    {
        self::startSession();
        return !empty($_SESSION['gogo_admin_user']['email']);
    }

    public static function currentUser(): array
    {
        self::startSession();
        return $_SESSION['gogo_admin_user'] ?? [
            'name' => GOGO_DEFAULT_ADMIN_NAME,
            'email' => GOGO_DEFAULT_ADMIN_EMAIL,
            'role' => 'ผู้ดูแลระบบสูงสุด',
            'initials' => 'AD',
            'auth_provider' => 'local',
        ];
    }

    public static function getCsrfToken(): string
    {
        self::startSession();
        if (empty($_SESSION['gogo_csrf_token'])) {
            $_SESSION['gogo_csrf_token'] = bin2hex(random_bytes(24));
        }
        return $_SESSION['gogo_csrf_token'];
    }

    public static function verifyCsrfToken(?string $token): bool
    {
        self::startSession();
        if (empty($token) || empty($_SESSION['gogo_csrf_token'])) {
            return false;
        }
        return hash_equals($_SESSION['gogo_csrf_token'], $token);
    }

    /**
     * Authenticate admin via Local credential or Supabase Auth.
     *
     * @return array{ok:bool, error:?string}
     */
    public static function login(string $email, string $password): array
    {
        self::startSession();
        $email = trim(strtolower($email));
        $password = (string)$password;

        if ($email === '' || $password === '') {
            return ['ok' => false, 'error' => 'กรุณากรอกอีเมลและรหัสผ่าน'];
        }

        // 1. Check built-in Super Admin account
        if ($email === strtolower(GOGO_DEFAULT_ADMIN_EMAIL) && hash_equals(GOGO_DEFAULT_ADMIN_PASSWORD, $password)) {
            self::establishSession([
                'name' => GOGO_DEFAULT_ADMIN_NAME,
                'email' => GOGO_DEFAULT_ADMIN_EMAIL,
                'role' => 'ผู้ดูแลระบบสูงสุด',
                'initials' => 'AD',
                'auth_provider' => 'local',
            ]);
            return ['ok' => true, 'error' => null];
        }

        // 2. Check Local MySQL admin table (`gogo_admin_users`)
        try {
            $mysql = new MySqlClient();
            if ($mysql->tablesReady()) {
                $pdo = $mysql->getPdo();
                $stmt = $pdo->prepare('SELECT id, email, full_name, password_hash, admin_role, is_active FROM gogo_admin_users WHERE LOWER(email) = ? LIMIT 1');
                $stmt->execute([$email]);
                $admin = $stmt->fetch();
                if ($admin && (int)$admin['is_active'] === 1 && !empty($admin['password_hash']) && password_verify($password, $admin['password_hash'])) {
                    $pdo->prepare('UPDATE gogo_admin_users SET last_login_at = NOW() WHERE id = ?')->execute([$admin['id']]);
                    $initials = strtoupper(mb_substr($admin['full_name'] ?: 'AD', 0, 2, 'UTF-8'));
                    self::establishSession([
                        'id' => $admin['id'],
                        'name' => $admin['full_name'],
                        'email' => $admin['email'],
                        'role' => 'ผู้ดูแลระบบ (' . $admin['admin_role'] . ')',
                        'initials' => $initials,
                        'auth_provider' => 'mysql',
                    ]);
                    return ['ok' => true, 'error' => null];
                }
            }
        } catch (Throwable $e) {
            // Fall through to Supabase Auth
        }

        // 2. Try Supabase Auth when configured
        $sb = new SupabaseClient();
        if ($sb->isConfigured()) {
            $res = $sb->signInWithPassword($email, $password);
            if ($res['ok'] && !empty($res['data']['user'])) {
                $user = $res['data']['user'];
                $fullName = $user['user_metadata']['full_name'] ?? explode('@', $email)[0];
                $initials = strtoupper(substr(preg_replace('/[^A-Za-z0-9]/', '', $fullName) ?: 'AD', 0, 2));
                self::establishSession([
                    'id' => $user['id'] ?? null,
                    'name' => $fullName,
                    'email' => $user['email'] ?? $email,
                    'role' => 'ผู้ดูแลระบบ (Supabase Auth)',
                    'initials' => $initials,
                    'auth_provider' => 'supabase',
                    'access_token' => $res['data']['access_token'] ?? null,
                ]);
                return ['ok' => true, 'error' => null];
            }
        }

        return ['ok' => false, 'error' => 'อีเมลหรือรหัสผ่านไม่ถูกต้อง'];
    }

    public static function logout(): void
    {
        self::startSession();
        $_SESSION = [];
        if (ini_get('session.use_cookies')) {
            $params = session_get_cookie_params();
            setcookie(session_name(), '', time() - 42000, $params['path'], $params['domain'], $params['secure'], $params['httponly']);
        }
        @session_destroy();
    }

    private static function establishSession(array $user): void
    {
        session_regenerate_id(true);
        $_SESSION['gogo_admin_user'] = $user;
        $_SESSION['gogo_login_at'] = date('c');
        self::getCsrfToken();
    }
}
