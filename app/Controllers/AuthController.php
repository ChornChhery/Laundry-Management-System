<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Request;
use App\Core\Response;
use App\Core\Session;
use App\Core\View;
use App\Services\AuthService;

class AuthController
{
    public function index(): void
    {
        $message = '';
        $message_type = '';

        $csrfError = Session::getFlash('csrf_error');
        if ($csrfError) {
            $message = $csrfError;
            $message_type = 'error';
        }

        if (Request::isPost()) {
            $auth = new AuthService();

            if (isset($_POST['sign_up'])) {
                $result = $auth->register(
                    trim((string) Request::post('username', '')),
                    (string) Request::post('password', ''),
                    (string) Request::post('confirm_password', '')
                );
                $message = $result['message'];
                $message_type = $result['type'];
            } elseif (isset($_POST['sign_in'])) {
                $result = $auth->attempt(
                    trim((string) Request::post('username', '')),
                    (string) Request::post('password', '')
                );

                if ($result['ok']) {
                    Auth::login($result['user']);
                    Response::redirect('dashboard.php');
                }

                $message = $result['message'];
                $message_type = 'error';
            }
        }

        View::render('login', compact('message', 'message_type'));
    }
}
