<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Request;
use App\Core\Response;
use App\Core\View;
use App\Repositories\ServiceOrderRepository;
use App\Repositories\UserRepository;
use App\Services\ServiceOrderService;
use Throwable;

class AdminOrderController
{
    public function index(): void
    {
        Auth::requireAdmin();

        $service = new ServiceOrderService();
        $repo = new ServiceOrderRepository();

        if (Request::isPost()) {
            try {
                if (Request::post('action') !== 'update_order_status') {
                    Response::json(['success' => false, 'error' => 'Unknown action']);
                }

                $reference = (string) Request::post('order_reference', '');
                $status = (string) Request::post('status', '');
                $note = trim((string) Request::post('note', ''));
                $payment = (string) Request::post('payment_status', '');

                if (!in_array($status, $service->statuses(), true)) {
                    throw new \Exception('Invalid order status.');
                }
                if ($payment !== '' && !in_array($payment, ['unpaid', 'paid', 'refunded'], true)) {
                    throw new \Exception('Invalid payment status.');
                }
                if (strlen($note) > 255) {
                    throw new \Exception('Please keep the note under 255 characters.');
                }

                $order = $repo->findForAdmin($reference);
                if ($order === null) {
                    throw new \Exception('Order not found.');
                }
                if ($order['fulfillment_type'] === 'drop_off' && $status === 'Out for delivery') {
                    throw new \Exception('Drop-off orders are not delivered.');
                }
                if ($order['order_status'] === 'Cancelled' && $status !== 'Cancelled') {
                    throw new \Exception('This order was cancelled and cannot be reopened.');
                }

                $statusChanged = $status !== $order['order_status'];
                if ($statusChanged || $note !== '') {
                    $repo->updateStatus(
                        (int) $order['id'],
                        $status,
                        $note !== '' ? $note : null,
                        (string) Auth::username()
                    );
                }
                if ($payment !== '' && $payment !== $order['payment_status']) {
                    $repo->updatePayment((int) $order['id'], $payment, (string) Auth::username());
                }

                Response::json([
                    'success'    => true,
                    'status'     => $status,
                    'status_label' => $service->statusLabel($status, (string) $order['fulfillment_type']),
                ]);
            } catch (Throwable $e) {
                Response::json(['success' => false, 'error' => $e->getMessage()]);
            }
        }

        $filter = (string) Request::get('filter', 'active');
        $allOrders = $repo->allForAdmin();

        $counts = ['all' => count($allOrders), 'active' => 0, 'delivered' => 0, 'cancelled' => 0];
        $orders = [];

        foreach ($allOrders as $order) {
            if (in_array($order['order_status'], ['Delivered', 'Cancelled'], true)) {
                $counts[$order['order_status'] === 'Delivered' ? 'delivered' : 'cancelled']++;
            } else {
                $counts['active']++;
            }

            if ($filter === 'active' && in_array($order['order_status'], ['Delivered', 'Cancelled'], true)) {
                continue;
            }
            if ($filter === 'delivered' && $order['order_status'] !== 'Delivered') {
                continue;
            }
            if ($filter === 'cancelled' && $order['order_status'] !== 'Cancelled') {
                continue;
            }

            $order['service_name'] = $service->serviceType((string) $order['service_type'])['name']
                ?? (string) $order['service_type'];
            $order['status_label'] = $service->statusLabel(
                (string) $order['order_status'],
                (string) $order['fulfillment_type']
            );
            $order['estimated_ready'] = $service->estimatedReady($order);
            $orders[] = $order;
        }

        $user = (new UserRepository())->findByUsername((string) Auth::username());

        View::render('admin_orders', compact(
            'user',
            'orders',
            'counts',
            'filter',
            'service'
        ));
    }
}
