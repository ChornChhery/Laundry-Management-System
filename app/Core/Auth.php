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
        return self::role() === 'admin' || self::username() === 'admin@jamoon';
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
        if (!self::check()) {
            header('Location: ' . $redirect);
            exit();
        }
    }

    public static function requireAdmin(string $redirect = 'index.php'): void
    {
        if (!self::isAdmin()) {
            header('Location: ' . $redirect);
            exit();
        }
    }
}
