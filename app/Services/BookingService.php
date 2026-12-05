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

    public function start(string $reference, string $username, int $minutes, string $machineName): void
    {
        $this->bookings->startWashing($reference, $username, $minutes, $machineName);
    }

    public function expire(): void
    {
        $this->bookings->expireStale();
    }

    public function handleExpired(string $reference): void
    {
        $this->bookings->handleExpired($reference);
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
