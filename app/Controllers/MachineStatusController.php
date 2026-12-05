<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Request;
use App\Core\Response;
use App\Core\View;
use App\Repositories\MachineRepository;
use App\Repositories\UserRepository;
use App\Services\BookingService;
use Throwable;

class MachineStatusController
{
    public function index(): void
    {
        Auth::requireLogin();

        $bookingService = new BookingService();
        $machineRepo = new MachineRepository();

        $machine = null;
        $machineName = Request::get('machine');
        $bookingReference = Request::get('booking_reference');

        if ($machineName) {
            $machine = $machineRepo->liveDetails((string) $machineName);
            if (!$machine) {
                Response::redirect('dashboard.php');
            }
        }

        if (Request::isPost()) {
            try {
                switch (Request::post('action')) {
                    case 'start_washing':
                        $minutes = (int) Request::post('washing_time', 0);
                        $bookingService->start(
                            (string) Request::post('booking_reference', ''),
                            (string) Request::post('username', ''),
                            $minutes,
                            (string) Request::post('machine_name', '')
                        );
                        Response::json(['success' => true, 'washing_time' => $minutes]);
                        break;

                    case 'handle_expired_booking':
                        $bookingService->handleExpired((string) Request::post('booking_reference', ''));
                        Response::json(['success' => true]);
                        break;

                    case 'get_status':
                        Response::json($bookingService->getStatus((string) Request::post('machine_name', '')));
                        break;

                    case 'update_machine_status':
                        $bookingService->finishExpired();
                        Response::json(['success' => true]);
                        break;

                    default:
                        Response::json(['success' => false, 'error' => 'Unknown action']);
                }
            } catch (Throwable $e) {
                Response::json(['success' => false, 'error' => $e->getMessage()]);
            }
        }

        $bookingService->expire();

        $user = (new UserRepository())->findByUsername((string) Auth::username());

        View::render('machine_status', [
            'machine'           => $machine,
            'user'              => $user,
            'bookingReference'  => $bookingReference,
            'booking_reference' => $bookingReference,
        ]);
    }
}
