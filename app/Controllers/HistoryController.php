<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\View;
use App\Repositories\BookingRepository;
use App\Repositories\ServiceOrderRepository;
use App\Repositories\UserRepository;
use App\Services\BookingService;
use App\Services\ServiceOrderService;

class HistoryController
{
    public function index(): void
    {
        Auth::requireLogin();

        (new BookingService())->expire();

        $username = (string) Auth::username();
        $bookings = (new BookingRepository())->forUser($username);
        $serviceOrders = (new ServiceOrderRepository())->forUser($username);
        $service = new ServiceOrderService();
        $user = (new UserRepository())->findByUsername($username);

        $serviceTypeMap = [];
        foreach ($service->serviceTypes() as $serviceType) {
            $serviceTypeMap[$serviceType['code']] = $serviceType['name'];
        }

        $items = [];

        foreach ($bookings as $booking) {
            $status = (string) $booking['usage_status'];
            $isActive = in_array($status, ['Waiting', 'In progress'], true);

            $items[] = [
                'type'          => 'self',
                'reference'     => $booking['booking_reference'],
                'title'         => $booking['machine_name'],
                'status'        => $status,
                'status_label'  => $status,
                'status_class'  => [
                    'Completed'   => 'status-completed',
                    'Waiting'     => 'status-pending',
                    'In progress' => 'status-working',
                    'Incomplete'  => 'status-incomplete',
                ][$status] ?? 'status-muted',
                'sort_date'     => (string) $booking['booking_date'],
                'date_label'    => date('F j, Y, g:i a', strtotime((string) $booking['booking_date'])),
                'image'         => $booking['machine_images'],
                'icon'          => null,
                'details'       => [
                    ['label' => 'Capacity', 'value' => $booking['capacity'] . ' kg'],
                    ['label' => 'Price', 'value' => $booking['price_per_use'] . ' THB'],
                    ['label' => 'Wash time', 'value' => (int) $booking['washing_time'] . ' min'],
                ],
                'link'          => $isActive
                    ? 'machine_status.php?machine=' . rawurlencode((string) $booking['machine_name']) . '&booking_reference=' . rawurlencode((string) $booking['booking_reference'])
                    : 'track.php?type=self&reference=' . rawurlencode((string) $booking['booking_reference']),
                'link_label'    => $isActive ? 'Manage booking' : 'View details',
                'type_label'    => 'Machine wash',
                'price'         => (float) ($booking['amount'] ?? $booking['price_per_use']),
                'filter_status' => $status,
            ];
        }

        foreach ($serviceOrders as $order) {
            $status = (string) $order['order_status'];
            $filterStatus = match ($status) {
                'Delivered' => 'Completed',
                'Cancelled' => 'Incomplete',
                'Scheduled', 'Picked up' => 'Waiting',
                default => 'In progress',
            };

            $items[] = [
                'type'          => 'service',
                'reference'     => $order['order_reference'],
                'title'         => $serviceTypeMap[$order['service_type']] ?? $order['service_type'],
                'status'        => $status,
                'status_label'  => $service->statusLabel($status, (string) $order['fulfillment_type']),
                'status_class'  => [
                    'Delivered'  => 'status-completed',
                    'Cancelled'  => 'status-incomplete',
                    'Scheduled'  => 'status-pending',
                    'Picked up'  => 'status-pending',
                ][$status] ?? 'status-working',
                'sort_date'     => (string) $order['scheduled_at'],
                'date_label'    => date('F j, Y, g:i a', strtotime((string) $order['scheduled_at'])),
                'image'         => null,
                'icon'          => 'local_laundry_service',
                'details'       => [
                    ['label' => 'Weight', 'value' => $order['quantity_kg'] . ' kg'],
                    ['label' => 'Price', 'value' => $order['price_estimate'] . ' THB'],
                    ['label' => 'Handover', 'value' => $order['fulfillment_type'] === 'pickup_delivery' ? 'Pickup & delivery' : 'Drop-off'],
                ],
                'link'          => 'track.php?type=service&reference=' . rawurlencode((string) $order['order_reference']),
                'link_label'    => 'Track order',
                'type_label'    => $order['fulfillment_type'] === 'pickup_delivery' ? 'Pickup & delivery' : 'Drop-off',
                'price'         => (float) $order['price_estimate'],
                'filter_status' => $filterStatus,
            ];
        }

        usort($items, static fn (array $a, array $b): int => strcmp($b['sort_date'], $a['sort_date']));

        View::render('history', compact('items', 'user'));
    }
}
