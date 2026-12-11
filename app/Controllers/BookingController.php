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

class BookingController
{
    public function index(): void
    {
        $bookingService = new BookingService();

        if (Request::isPost()) {
            if (!Auth::check()) {
                Response::json(['success' => false, 'error' => 'Not authenticated'], 401);
            }

            try {
                if (Request::post('action') === 'create_booking') {
                    $result = $bookingService->create(
                        (string) Auth::username(),
                        (string) Request::post('machine_name', '')
                    );
                    Response::json(['success' => true] + $result);
                }

                Response::json(['success' => false, 'error' => 'Unknown action']);
            } catch (Throwable $e) {
                Response::json(['success' => false, 'error' => $e->getMessage()]);
            }
        }

        Auth::requireLogin();

        $machine = null;
        $machineName = Request::get('machine');

        if (!$machineName) {
            // booking.php needs a machine; without one the page used to throw PHP warnings.
            Response::redirect('dashboard.php');
        }

        $machine = (new MachineRepository())->findForBooking((string) $machineName);
        if (!$machine) {
            Response::redirect('dashboard.php');
        }

        if (
            $machine
            && in_array($machine['usage_status'], ['In progress', 'Waiting'], true)
            && $machine['booking_username'] === Auth::username()
        ) {
            Response::redirect(
                'machine_status.php?machine=' . rawurlencode((string) $machine['machine_name'])
                . '&booking_reference=' . rawurlencode((string) $machine['booking_reference'])
            );
        }

        $bookingService->expire();

        $user = (new UserRepository())->findByUsername((string) Auth::username());
        $activeBooking = (new \App\Repositories\BookingRepository())->activeForUser((string) Auth::username());

        View::render('booking', compact('machine', 'user', 'activeBooking'));
    }
}
