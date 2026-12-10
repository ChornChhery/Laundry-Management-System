<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Request;
use App\Core\Response;
use App\Core\View;
use App\Repositories\UserRepository;
use App\Services\AuthService;
use Throwable;

class AdminUserController
{
    public function index(): void
    {
        Auth::requireAdmin();
        $users = new UserRepository();

        if (Request::isPost()) {
            try {
                Response::json($this->handle($users));
            } catch (Throwable $e) {
                Response::json(['success' => false, 'error' => $e->getMessage()]);
            }
            return;
        }

        $all = $users->allWithStats();
        $stats = [
            'total'    => count($all),
            'admins'   => count(array_filter($all, static fn ($u) => $u['role'] === 'admin')),
            'disabled' => count(array_filter($all, static fn ($u) => (int) $u['is_active'] !== 1)),
            'new30'    => count(array_filter($all, static fn ($u) => strtotime((string) $u['created_at']) >= strtotime('-30 days'))),
        ];

        View::render('admin_users', [
            'user'  => $users->findByUsername((string) Auth::username()),
            'users' => $all,
            'stats' => $stats,
            'me'    => (string) Auth::username(),
        ]);
    }

    private function handle(UserRepository $users): array
    {
        $id = (int) Request::post('user_id', 0);
        $target = $users->findById($id);
        if ($target === null) {
            return ['success' => false, 'error' => 'User not found.'];
        }
        $isSelf = $target['username'] === Auth::username();

        switch ((string) Request::post('action', '')) {
            case 'set_role':
                $role = (string) Request::post('role', '');
                if (!in_array($role, ['user', 'admin'], true)) {
                    return ['success' => false, 'error' => 'Invalid role.'];
                }
                if ($isSelf && $role !== 'admin') {
                    return ['success' => false, 'error' => 'You cannot remove your own admin role.'];
                }
                if ($target['role'] === 'admin' && $role === 'user' && $users->countActiveAdmins() <= 1) {
                    return ['success' => false, 'error' => 'At least one admin must remain.'];
                }
                $users->setRole($id, $role);
                return ['success' => true, 'message' => $target['username'] . ' is now ' . ($role === 'admin' ? 'an admin' : 'a regular user') . '.'];

            case 'set_active':
                $active = Request::post('active') === '1';
                if ($isSelf && !$active) {
                    return ['success' => false, 'error' => 'You cannot disable your own account.'];
                }
                if (!$active && $target['role'] === 'admin' && $users->countActiveAdmins() <= 1) {
                    return ['success' => false, 'error' => 'At least one active admin must remain.'];
                }
                $users->setActive($id, $active);
                return ['success' => true, 'message' => $target['username'] . ($active ? ' can log in again.' : ' has been disabled.')];

            case 'reset_password':
                $password = (string) Request::post('password', '');
                if (strlen($password) < AuthService::MIN_PASSWORD) {
                    return ['success' => false, 'error' => 'Password must be at least 6 characters.'];
                }
                $users->setPasswordById($id, password_hash($password, PASSWORD_DEFAULT));
                return ['success' => true, 'message' => 'Password for ' . $target['username'] . ' has been reset. Share it with them privately.'];
        }

        return ['success' => false, 'error' => 'Unknown action.'];
    }
}
