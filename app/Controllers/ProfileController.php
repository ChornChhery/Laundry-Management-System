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

            try {
                if ($newPassword !== '') {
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

                    if (!is_dir($dir) && !mkdir($dir, 0777, true) && !is_dir($dir)) {
                        throw new Exception('Failed to create upload directory.');
                    }
                    if (!move_uploaded_file((string) $profilePicture['tmp_name'], $dir . '/' . $newFilename)) {
                        throw new Exception('Failed to upload profile picture.');
                    }
                    if (!empty($user['profile_picture']) && is_file($dir . '/' . $user['profile_picture'])) {
                        @unlink($dir . '/' . $user['profile_picture']);
                    }
                    $users->updateProfilePicture($username, $newFilename);
                }

                if ($newUsername !== '' && $newUsername !== $username) {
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
