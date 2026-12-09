<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Request;
use App\Core\Response;
use App\Core\Session;
use App\Core\View;
use App\Repositories\UserRepository;
use App\Services\ServiceOrderService;
use Throwable;

class ServiceOrderController
{
    public function index(): void
    {
        Auth::requireLogin();

        $service = new ServiceOrderService();
        $error = null;
        $old = [];

        if (Request::isPost()) {
            if (Request::post('action') !== 'create_service_order') {
                Response::json(['success' => false, 'error' => 'Unknown action']);
            }

            try {
                $order = $service->create((string) Auth::username(), $_POST);
                Session::flash('success', 'Your laundry pickup is scheduled. We will keep you updated as it moves along.');
                Response::redirect('track.php?type=service&reference=' . rawurlencode((string) $order['order_reference']));
            } catch (Throwable $e) {
                $error = $e->getMessage();
                $old = $_POST;
            }
        }

        $user = (new UserRepository())->findByUsername((string) Auth::username());
        $serviceTypes = $service->serviceTypes();
        $slotGroups = $service->availableSlots();
        $settings = (array) config('service_booking', []);
        $deliveryFee = (float) ($settings['delivery_fee'] ?? 0);

        View::render('service_booking', compact(
            'user',
            'serviceTypes',
            'slotGroups',
            'deliveryFee',
            'error',
            'old'
        ));
    }
}
