<?php
declare(strict_types=1);

namespace App\Core;

class Auth
{
    public static function check(): bool
    {
        return isset($_SESSION['username']);
    }

    public static function username(): ?string
    {
        return $_SESSION['username'] ?? null;
    }

    public static function role(): string
    {
        return $_SESSION['role'] ?? 'user';
    }

    public static function isAdmin(): bool
    {
        return self::role() === 'admin';
    }

    public static function login(array $user): void
    {
        Session::regenerate();
        $_SESSION['username'] = $user['username'];
        $_SESSION['role'] = $user['role'] ?? 'user';
    }

    public static function logout(): void
    {
        Session::destroy();
    }

    public static function requireLogin(string $redirect = 'index.php'): void
    {
        if (!self::check() || !self::refresh()) {
            header('Location: ' . $redirect);
            exit();
        }
    }

    public static function requireAdmin(string $redirect = 'index.php'): void
    {
        if (!self::check() || !self::refresh() || !self::isAdmin()) {
            header('Location: ' . $redirect);
            exit();
        }
    }

    /**
     * Re-reads the account once per request so a disabled account or a role change
     * made by an admin takes effect immediately, not at the next login.
     */
    private static function refresh(): bool
    {
        static $done = null;
        if ($done !== null) {
            return $done;
        }
        $stmt = Database::pdo()->prepare('SELECT role, is_active FROM users WHERE username = ?');
        $stmt->execute([self::username()]);
        $row = $stmt->fetch();
        if (!$row || (int) ($row['is_active'] ?? 1) !== 1) {
            self::logout();
            return $done = false;
        }
        $_SESSION['role'] = $row['role'] ?: 'user';
        return $done = true;
    }
}
