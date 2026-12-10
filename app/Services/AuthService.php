<?php
declare(strict_types=1);

namespace App\Services;

use App\Repositories\UserRepository;

class AuthService
{
    /** Letters, numbers and @ . _ - only, 3 to 50 characters. */
    public const USERNAME_PATTERN = '/^[A-Za-z0-9@._-]{3,50}$/';
    public const MIN_PASSWORD = 6;

    private UserRepository $users;

    public function __construct()
    {
        $this->users = new UserRepository();
    }

    public static function validUsername(string $username): bool
    {
        return (bool) preg_match(self::USERNAME_PATTERN, $username);
    }

    public function register(string $username, string $password, string $confirmPassword): array
    {
        if ($username === '' || $password === '' || $confirmPassword === '') {
            return ['message' => 'All fields are required', 'type' => 'error'];
        }
        if (!self::validUsername($username)) {
            return ['message' => 'Username must be 3-50 characters: letters, numbers, @ . _ - only', 'type' => 'error'];
        }
        if (strlen($password) < self::MIN_PASSWORD) {
            return ['message' => 'Password must be at least 6 characters', 'type' => 'error'];
        }
        if ($password !== $confirmPassword) {
            return ['message' => 'Passwords do not match', 'type' => 'error'];
        }
        if ($this->users->exists($username)) {
            return ['message' => 'Username already exists', 'type' => 'error'];
        }

        $this->users->create($username, password_hash($password, PASSWORD_DEFAULT), 'user');
        return ['message' => 'Registration successful! Please login.', 'type' => 'success'];
    }

    public function attempt(string $username, string $password): array
    {
        if ($username === '' || $password === '') {
            return ['ok' => false, 'message' => 'Username and password are required'];
        }

        $user = $this->users->findByUsername($username);
        if ($user === null) {
            return ['ok' => false, 'message' => 'Invalid username or password'];
        }

        if (isset($user['is_active']) && (int) $user['is_active'] !== 1) {
            return ['ok' => false, 'message' => 'This account is disabled. Please contact the shop.'];
        }

        $stored = (string) $user['password'];
        $info = password_get_info($stored);
        $isHash = ($info['algo'] ?? null) !== null && ($info['algo'] ?? 0) !== 0;

        if ($isHash) {
            if (!password_verify($password, $stored)) {
                return ['ok' => false, 'message' => 'Invalid username or password'];
            }
            if (password_needs_rehash($stored, PASSWORD_DEFAULT)) {
                $this->users->updatePassword($username, password_hash($password, PASSWORD_DEFAULT));
            }
            return ['ok' => true, 'user' => $user];
        }

        // Legacy row with a plain-text password (old admin seed): accept once, then hash it.
        if ($stored !== '' && hash_equals($stored, $password)) {
            $this->users->updatePassword($username, password_hash($password, PASSWORD_DEFAULT));
            return ['ok' => true, 'user' => $user];
        }

        return ['ok' => false, 'message' => 'Invalid username or password'];
    }
}
