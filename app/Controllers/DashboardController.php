<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Request;
use App\Core\Response;
use App\Core\View;
use App\Repositories\MachineRepository;
use App\Repositories\StatsRepository;
use App\Repositories\UserRepository;
use App\Services\BookingService;
use App\Services\MachineService;
use Throwable;

class DashboardController
{
    public function index(): void
    {
        Auth::requireLogin();

        $isAdmin = Auth::isAdmin();
        $machineRepo = new MachineRepository();
        $machineService = new MachineService();
        $bookingService = new BookingService();

        if (Request::isPost()) {
            if (!$isAdmin) {
                Response::json(['success' => false, 'error' => 'Unauthorized: Admin access required']);
            }

            try {
                switch (Request::post('action')) {
                    case 'delete':
                        Response::json($machineService->delete((string) Request::post('machine_name', '')));
                        break;
                    case 'toggle_status':
                        Response::json(
                            $machineService->toggle(
                                (string) Request::post('machine_name', ''),
                                Request::post('new_status')
                            )
                        );
                        break;
                    case 'edit':
                        Response::json($machineService->edit($_POST, Request::file('machine_image')));
                        break;
                    case 'add_machine':
                        Response::json($machineService->add($_POST, Request::file('machine_image')));
                        break;
                    default:
                        Response::json([
                            'success' => false,
                            'error'   => 'Unknown action: ' . (string) Request::post('action'),
                        ]);
                }
            } catch (Throwable $e) {
                Response::json(['success' => false, 'error' => $e->getMessage()]);
            }
        }

        if (Request::get('get_machine') !== null && $isAdmin) {
            $machine = $machineRepo->jsonDetails((string) Request::get('get_machine'));
            Response::json($machine ?? ['error' => 'Machine not found']);
        }

        $bookingService->expire();

        $allStatuses = $machineRepo->statuses();
        $machines = $machineRepo->allDetailed($isAdmin);

        $revenue = null;
        $userCount = null;
        $bookingCount = null;

        if ($isAdmin) {
            $summary = (new StatsRepository())->dashboardSummary();
            $revenue = $summary['revenue'];
            $userCount = $summary['userCount'];
            $bookingCount = $summary['bookingCount'];
        }

        $user = (new UserRepository())->findByUsername((string) Auth::username());

        View::render('dashboard', compact(
            'isAdmin',
            'machines',
            'allStatuses',
            'revenue',
            'userCount',
            'bookingCount',
            'user'
        ));
    }
}
