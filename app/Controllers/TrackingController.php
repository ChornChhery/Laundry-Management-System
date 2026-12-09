<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Request;
use App\Core\Response;
use App\Core\Session;
use App\Core\View;
use App\Repositories\BookingRepository;
use App\Repositories\ServiceOrderRepository;
use App\Repositories\UserRepository;
use App\Services\ServiceOrderService;
use Throwable;

class TrackingController
{
    public function index(): void
    {
        Auth::requireLogin();

        $type = (string) Request::get('type', 'service');
        $reference = (string) Request::get('reference', Request::post('reference', ''));
        $username = (string) Auth::username();
        $service = new ServiceOrderService();

        if (Request::isPost()) {
            if (Request::post('action') === 'cancel_order') {
                try {
                    $service->cancel((string) Request::post('reference', ''), $username);
                    Session::flash('success', 'Your order has been cancelled.');
                } catch (Throwable $e) {
                    Session::flash('error', $e->getMessage());
                }

                Response::redirect('track.php?type=service&reference=' . rawurlencode($reference));
            }
        }

        $order = null;
        $booking = null;
        $error = null;

        if ($type === 'self') {
            $booking = (new BookingRepository())->findForUserByReference($reference, $username);
            if ($booking === null) {
                $error = 'We could not find that self-service booking.';
            }
        } else {
            $type = 'service';
            $order = (new ServiceOrderRepository())->findForUser($reference, $username);
            if ($order === null) {
                $error = 'We could not find that laundry order.';
            }
        }

        $timeline = [];
        $serviceName = null;
        $statusLabel = null;
        $estimatedReady = null;
        $canCancel = false;

        if ($order !== null) {
            $timeline = $service->timeline((string) $order['fulfillment_type']);
            $serviceName = $service->serviceType((string) $order['service_type'])['name']
                ?? (string) $order['service_type'];
            $statusLabel = $service->statusLabel((string) $order['order_status'], (string) $order['fulfillment_type']);
            $estimatedReady = $service->estimatedReady($order);
            $canCancel = in_array($order['order_status'], ['Scheduled', 'Picked up'], true);
        }

        $user = (new UserRepository())->findByUsername($username);
        $success = Session::getFlash('success');
        $flashError = Session::getFlash('error');

        View::render('track', compact(
            'user',
            'type',
            'reference',
            'order',
            'booking',
            'timeline',
            'serviceName',
            'statusLabel',
            'estimatedReady',
            'canCancel',
            'error',
            'success',
            'flashError'
        ));
    }
}
