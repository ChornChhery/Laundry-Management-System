<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\View;
use App\Repositories\BookingRepository;
use App\Repositories\UserRepository;
use App\Services\BookingService;

class HistoryController
{
    public function index(): void
    {
        Auth::requireLogin();

        (new BookingService())->expire();

        $username = (string) Auth::username();
        $bookings = (new BookingRepository())->forUser($username);
        $user = (new UserRepository())->findByUsername($username);

        View::render('history', compact('bookings', 'user'));
    }
}
