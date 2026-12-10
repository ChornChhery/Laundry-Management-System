<?php
declare(strict_types=1);

namespace App\Services;

use App\Repositories\BookingRepository;

class BookingService
{
    private BookingRepository $bookings;

    public function __construct()
    {
        $this->bookings = new BookingRepository();
    }

    public function create(string $username, string $machineName): array
    {
        $reference = uniqid('BOOK_');
        $this->bookings->create($reference, $username, $machineName);

        return [
            'booking_reference' => $reference,
            'machine_name'      => $machineName,
            'booking_date'      => time(),
        ];
    }

    public function start(string $reference, string $username): int
    {
        return $this->bookings->startWashing($reference, $username);
    }

    public function cancel(string $reference, string $username): void
    {
        $this->bookings->cancelWaiting($reference, $username);
    }

    public function expire(): void
    {
        $this->bookings->expireStale();
    }

    public function handleExpired(string $reference, string $username, bool $isAdmin = false): void
    {
        $this->bookings->handleExpired($reference, $username, $isAdmin);
    }

    public function getStatus(string $machineName): array
    {
        return $this->bookings->getStatus($machineName);
    }

    public function finishExpired(): void
    {
        $this->bookings->finishExpired();
    }
}
