<?php
declare(strict_types=1);

final class Auth
{
    private static ?array $user = null;
    private static bool $loaded = false;

    public static function login(int $userId): void
    {
        session_regenerate_id(true);          // new session id at login
        $_SESSION['user_id'] = $userId;
        self::$loaded = false;
    }

    public static function logout(): void
    {
        $_SESSION = [];
        if (ini_get('session.use_cookies')) {
            $p = session_get_cookie_params();
            setcookie(session_name(), '', time() - 42000, $p['path'], $p['domain'], $p['secure'], $p['httponly']);
        }
        session_destroy();
        self::$user = null;
        self::$loaded = false;
    }

    public static function user(): ?array
    {
        if (!self::$loaded) {
            self::$loaded = true;
            $id = $_SESSION['user_id'] ?? null;
            try {
                self::$user = $id ? (new UserRepository(Database::pdo()))->findById((int)$id) : null;
            } catch (PDOException) {
                self::$user = null;           // database down: treat as logged out
            }
            if ($id && self::$user === null) {
                unset($_SESSION['user_id']);  // deleted account or DB error
            }
        }
        return self::$user;
    }

    public static function check(): bool
    {
        return self::user() !== null;
    }

    public static function requireLogin(): void
    {
        if (!self::check()) {
            flash('error', 'Please log in to continue.');
            redirect('/login');
        }
    }

    
        public static function role(): ?string
    {
        return self::user()['role'] ?? null;
    }

    public static function hasRole(string ...$roles): bool
    {
        $role = self::role();
        return $role !== null && in_array($role, $roles, true);
    }

    /** Server-side role check (F28): login first, then the right role, else 403. */
    public static function requireRole(string ...$roles): void
    {
        self::requireLogin();
        if (!self::hasRole(...$roles)) {
            abort(403, 'Access denied: your role cannot open this page.');
        }
    }
}