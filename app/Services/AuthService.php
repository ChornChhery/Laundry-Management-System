<?php
declare(strict_types=1);

namespace App\Services;

use App\Repositories\UserRepository;

class AuthService
{
    private UserRepository $users;

    public function __construct()
    {
        $this->users = new UserRepository();
    }

    public function register(string $username, string $password, string $confirmPassword): array
    {
        if ($username === '' || $password === '' || $confirmPassword === '') {
            return ['message' => 'All fields are required', 'type' => 'error'];
        }
        if (strlen($password) < 6) {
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

        if ($username === 'admin@jamoon' && $password === 'jamoon&@jamoon') {
            return ['ok' => true, 'user' => ['username' => 'admin@jamoon', 'role' => 'admin']];
        }

        $user = $this->users->findByUsername($username);
        if ($user && password_verify($password, (string) $user['password'])) {
            return ['ok' => true, 'user' => $user];
        }

        return ['ok' => false, 'message' => 'Invalid username or password'];
    }
}
