<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Request;
use App\Core\Response;
use App\Core\View;

class PageController
{
    public function index(): void
    {
        if (Request::get('logout') === 'true') {
            Auth::logout();
            Response::redirect('index.php');
        }

        View::render('index');
    }

    public function about(): void
    {
        View::render('about');
    }

    public function finish(): void
    {
        View::render('finish');
    }
}
