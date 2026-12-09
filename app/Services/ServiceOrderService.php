<?php
declare(strict_types=1);

namespace App\Services;

use App\Repositories\ServiceOrderRepository;
use DateTimeImmutable;
use DateTimeZone;
use Exception;

class ServiceOrderService
{
    private ServiceOrderRepository $orders;
    private DateTimeZone $timezone;

    public function __construct()
    {
        $this->orders = new ServiceOrderRepository();
        $this->timezone = new DateTimeZone('Asia/Bangkok');
    }

    public function serviceTypes(): array
    {
        $types = (array) config('services', []);
        $result = [];

        foreach ($types as $code => $type) {
            $type['code'] = (string) $code;
            $result[] = $type;
        }

        return $result;
    }

    public function serviceType(string $code): ?array
    {
        $types = (array) config('services', []);
        if (!isset($types[$code])) {
            return null;
        }

        $type = $types[$code];
        $type['code'] = $code;
        return $type;
    }

    public function statuses(): array
    {
        return [
            'Scheduled',
            'Picked up',
            'Washing',
            'Drying',
            'Folding',
            'Ready',
            'Out for delivery',
            'Delivered',
            'Cancelled',
        ];
    }

    public function statusLabel(string $status, string $fulfillmentType): string
    {
        $labels = [
            'Scheduled'         => 'Scheduled',
            'Picked up'         => 'Picked up',
            'Washing'           => 'Washing',
            'Drying'            => 'Drying',
            'Folding'           => 'Folding',
            'Ready'             => 'Ready',
            'Out for delivery'  => 'Out for delivery',
            'Delivered'         => 'Delivered',
            'Cancelled'         => 'Cancelled',
        ];

        if ($fulfillmentType === 'drop_off') {
            $labels['Picked up'] = 'Dropped off';
            $labels['Ready'] = 'Ready for pickup';
            $labels['Delivered'] = 'Collected';
            unset($labels['Out for delivery']);
        }

        return $labels[$status] ?? $status;
    }

    public function timeline(string $fulfillmentType): array
    {
        $statuses = $this->statuses();
        $statuses = array_values(array_filter(
            $statuses,
            static fn (string $status): bool => $status !== 'Cancelled'
                && ($fulfillmentType !== 'drop_off' || $status !== 'Out for delivery')
        ));

        return array_map(
            fn (string $status): array => [
                'status' => $status,
                'label'  => $this->statusLabel($status, $fulfillmentType),
            ],
            $statuses
        );
    }

    public function availableSlots(): array
    {
        $settings = (array) config('service_booking', []);
        $capacity = (int) ($settings['slot_capacity'] ?? 3);
        $daysAhead = max(1, (int) ($settings['days_ahead'] ?? 7));
        $startHour = (int) ($settings['slot_start_hour'] ?? 9);
        $endHour = (int) ($settings['slot_end_hour'] ?? 19);
        $interval = max(30, (int) ($settings['slot_interval_minutes'] ?? 120));
        $leadHours = max(0, (int) ($settings['lead_time_hours'] ?? 2));

        $now = new DateTimeImmutable('now', $this->timezone);
        $earliest = $now->modify('+' . $leadHours . ' hours');
        $groups = [];

        for ($day = 0; $day < $daysAhead; $day++) {
            $date = $now->setTime(0, 0)->modify('+' . $day . ' days');
            $cursor = $date->setTime($startHour, 0);
            $dayEnd = $date->setTime($endHour, 0);
            $slots = [];

            while ($cursor < $dayEnd) {
                $slotEnd = $cursor->modify('+' . $interval . ' minutes');
                if ($slotEnd > $dayEnd) {
                    $slotEnd = $dayEnd;
                }

                if ($cursor >= $earliest) {
                    $used = $this->orders->countForWindow(
                        $cursor->format('Y-m-d H:i:s'),
                        $slotEnd->format('Y-m-d H:i:s')
                    );
                    $remaining = max(0, $capacity - $used);

                    if ($remaining > 0) {
                        $slots[] = [
                            'value'     => $cursor->format('Y-m-d H:i:s'),
                            'label'     => $cursor->format('H:i') . ' - ' . $slotEnd->format('H:i'),
                            'remaining' => $remaining,
                        ];
                    }
                }

                $cursor = $slotEnd;
            }

            if ($slots !== []) {
                $groups[] = [
                    'date'  => $date->format('Y-m-d'),
                    'label' => $date->format('D, M j'),
                    'slots' => $slots,
                ];
            }
        }

        return $groups;
    }

    public function create(string $username, array $input): array
    {
        $serviceType = (string) ($input['service_type'] ?? '');
        $service = $this->serviceType($serviceType);
        if ($service === null) {
            throw new Exception('Please choose a valid laundry service.');
        }

        $fulfillmentType = (string) ($input['fulfillment_type'] ?? '');
        if (!in_array($fulfillmentType, ['pickup_delivery', 'drop_off'], true)) {
            throw new Exception('Please choose pickup & delivery or drop-off.');
        }

        $quantity = (float) ($input['quantity_kg'] ?? 0);
        if ($quantity <= 0) {
            throw new Exception('Please enter the estimated weight in kilograms.');
        }

        $minKg = (float) ($service['min_kg'] ?? 0);
        if ($quantity < $minKg) {
            throw new Exception(sprintf('The minimum for %s is %.1f kg.', $service['name'], $minKg));
        }

        $pickupAddress = null;
        $deliveryAddress = null;

        if ($fulfillmentType === 'pickup_delivery') {
            $pickupAddress = trim((string) ($input['pickup_address'] ?? ''));
            $deliveryAddress = trim((string) ($input['delivery_address'] ?? ''));
            if ($pickupAddress === '') {
                throw new Exception('Please enter a pickup address.');
            }
            if ($deliveryAddress === '') {
                $deliveryAddress = $pickupAddress;
            }
        }

        $scheduledAt = (string) ($input['scheduled_at'] ?? '');
        $this->assertSlotAvailable($scheduledAt);

        $notes = trim((string) ($input['notes'] ?? ''));
        if (strlen($notes) > 1000) {
            throw new Exception('Please keep special instructions under 1,000 characters.');
        }

        $settings = (array) config('service_booking', []);
        $deliveryFee = $fulfillmentType === 'pickup_delivery'
            ? (float) ($settings['delivery_fee'] ?? 0)
            : 0.0;
        $price = round(($quantity * (float) $service['price_per_kg']) + $deliveryFee, 2);

        $reference = 'ORD_' . strtoupper(bin2hex(random_bytes(5)));
        $orderId = $this->orders->create([
            'order_reference'   => $reference,
            'username'          => $username,
            'service_type'      => $serviceType,
            'fulfillment_type'  => $fulfillmentType,
            'pickup_address'    => $pickupAddress,
            'delivery_address'  => $deliveryAddress,
            'scheduled_at'      => $scheduledAt,
            'quantity_kg'       => $quantity,
            'notes'             => $notes !== '' ? $notes : null,
            'price_estimate'    => $price,
        ]);

        return $this->orders->findForUser($reference, $username) ?? [
            'id'              => $orderId,
            'order_reference' => $reference,
        ];
    }

    public function cancel(string $reference, string $username): void
    {
        $order = $this->orders->findForUser($reference, $username);
        if ($order === null) {
            throw new Exception('Order not found.');
        }

        if (!in_array($order['order_status'], ['Scheduled', 'Picked up'], true)) {
            throw new Exception('This order can no longer be cancelled online. Please contact support.');
        }

        $this->orders->updateStatus(
            (int) $order['id'],
            'Cancelled',
            'Cancelled by customer',
            $username
        );
    }

    public function estimatedReady(array $order): DateTimeImmutable
    {
        $service = $this->serviceType((string) $order['service_type']);
        $hours = (int) ($service['turnaround_hours'] ?? 24);
        $scheduled = new DateTimeImmutable((string) $order['scheduled_at'], $this->timezone);

        return $scheduled->modify('+' . $hours . ' hours');
    }

    public function timezone(): DateTimeZone
    {
        return $this->timezone;
    }

    private function assertSlotAvailable(string $scheduledAt): void
    {
        $slot = null;
        foreach ($this->availableSlots() as $group) {
            foreach ($group['slots'] as $candidate) {
                if ($candidate['value'] === $scheduledAt) {
                    $slot = $candidate;
                    break 2;
                }
            }
        }

        if ($slot === null) {
            throw new Exception('That time slot is no longer available. Please choose another.');
        }
    }
}
