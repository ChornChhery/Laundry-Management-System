<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\View;
use App\Repositories\MachineRepository;
use App\Repositories\UserRepository;
use App\Services\BookingService;

/** Admin machine list. Add / edit / status / delete still post to dashboard.php (DashboardController). */
class AdminMachineController
{
    public function index(): void
    {
        Auth::requireAdmin();
        (new BookingService())->expire();

        View::render('admin_machines', [
            'user'     => (new UserRepository())->findByUsername((string) Auth::username()),
            'machines' => (new MachineRepository())->allDetailed(true),
        ]);
    }
}
