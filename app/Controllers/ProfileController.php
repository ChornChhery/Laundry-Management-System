<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Request;
use App\Core\Response;
use App\Core\Session;
use App\Core\View;
use App\Repositories\BookingRepository;
use App\Repositories\UserRepository;
use App\Services\AuthService;
use Exception;
use Throwable;

class ProfileController
{
    public function index(): void
    {
        Auth::requireLogin();

        $users = new UserRepository();
        $username = (string) Auth::username();
        $user = $users->findByUsername($username);

        $error = null;
        $success = null;

        if (Request::isPost()) {
            $newUsername = trim((string) Request::post('new_username', $username));
            $newPassword = (string) Request::post('new_password', '');
            $confirmPassword = (string) Request::post('confirm_password', '');
            $profilePicture = Request::file('profile_picture');
            $currentPassword = (string) Request::post('current_password', '');
            $renaming = $newUsername !== '' && $newUsername !== $username;

            try {
                if ($newPassword !== '' || $renaming) {
                    // Changing the password or username needs the current password.
                    $check = (new AuthService())->attempt($username, $currentPassword);
                    if (!$check['ok']) {
                        throw new Exception('Current password is incorrect.');
                    }
                }

                if ($renaming && !AuthService::validUsername($newUsername)) {
                    throw new Exception('Username must be 3-50 characters: letters, numbers, @ . _ - only.');
                }

                $fullName = trim((string) Request::post('full_name', ''));
                $phone = trim((string) Request::post('phone', ''));
                $email = trim((string) Request::post('email', ''));
                if (strlen($fullName) > 255) {
                    throw new Exception('Name is too long.');
                }
                if ($phone !== '' && !preg_match('/^[0-9+\-\s()]{6,20}$/', $phone)) {
                    throw new Exception('Please enter a valid phone number.');
                }
                if ($email !== '' && (strlen($email) > 100 || !filter_var($email, FILTER_VALIDATE_EMAIL))) {
                    throw new Exception('Please enter a valid email address.');
                }
                if (Request::post('full_name') !== null) {
                    $users->updateContact($username, $fullName ?: null, $phone ?: null, $email ?: null);
                }

                if ($newPassword !== '') {
                    if (strlen($newPassword) < AuthService::MIN_PASSWORD) {
                        throw new Exception('Password must be at least 6 characters.');
                    }
                    if ($newPassword !== $confirmPassword) {
                        throw new Exception('Passwords do not match!');
                    }
                    $users->updatePassword($username, password_hash($newPassword, PASSWORD_DEFAULT));
                }

                if ($profilePicture && ($profilePicture['error'] ?? 1) === 0) {
                    $allowedTypes = [
                        'image/jpeg' => 'jpg',
                        'image/png'  => 'png',
                        'image/gif'  => 'gif',
                    ];
                    $mime = (new \finfo(FILEINFO_MIME_TYPE))->file((string) $profilePicture['tmp_name']) ?: '';
                    if (!isset($allowedTypes[$mime])) {
                        throw new Exception('Invalid file type. Please upload JPG, PNG or GIF.');
                    }

                    $extension = $allowedTypes[$mime];
                    $safeUsername = preg_replace('/[^A-Za-z0-9._-]/', '_', $username) ?: 'user';
                    $newFilename = time() . '_' . $safeUsername . '.' . $extension;
                    $dir = public_path('assets/images/profiles');

                    if (!is_dir($dir) && !mkdir($dir, 0775, true) && !is_dir($dir)) {
                        throw new Exception('Failed to create upload directory.');
                    }
                    if (($profilePicture['size'] ?? 0) > 5 * 1024 * 1024) {
                        throw new Exception('Profile picture must be 5 MB or smaller.');
                    }
                    if (!move_uploaded_file((string) $profilePicture['tmp_name'], $dir . '/' . $newFilename)) {
                        throw new Exception('Failed to upload profile picture.');
                    }
                    if (!empty($user['profile_picture']) && is_file($dir . '/' . $user['profile_picture'])) {
                        @unlink($dir . '/' . $user['profile_picture']);
                    }
                    $users->updateProfilePicture($username, $newFilename);
                }

                if ($renaming) {
                    if ($users->exists($newUsername)) {
                        throw new Exception('Username already exists!');
                    }
                    $users->rename($username, $newUsername);
                    $_SESSION['username'] = $newUsername;
                    $username = $newUsername;
                }

                Session::flash('success', 'Profile updated successfully!');
                Response::redirect('profile.php');
            } catch (Throwable $e) {
                $error = 'Update failed: ' . $e->getMessage();
            }
        }

        $success = Session::getFlash('success');
        $user = $users->findByUsername((string) Auth::username());
        $bookings = (new BookingRepository())->forUser((string) Auth::username());

        View::render('profile', compact('user', 'bookings', 'username', 'error', 'success'));
    }
}
