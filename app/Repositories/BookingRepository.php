<?php
declare(strict_types=1);

namespace App\Repositories;

use App\Core\Database;
use Exception;
use PDO;
use Throwable;

class BookingRepository
{
    private PDO $db;

    public function __construct()
    {
        $this->db = Database::pdo();
    }

    public function create(string $reference, string $username, string $machineName): void
    {
        $this->db->beginTransaction();
        try {
            $stmt = $this->db->prepare(
                "SELECT status FROM washing_machines
                 WHERE machine_name = ? AND status = 'Available'
                 FOR UPDATE"
            );
            $stmt->execute([$machineName]);
            if (!$stmt->fetch()) {
                throw new Exception('Washing machine is not available. Please choose another machine.');
            }

            $stmt = $this->db->prepare(
                "INSERT INTO bookings
                    (booking_reference, username, machine_name, booking_date, usage_status)
                 VALUES (?, ?, ?, NOW(), 'Waiting')"
            );
            $stmt->execute([$reference, $username, $machineName]);

            $stmt = $this->db->prepare(
                "UPDATE washing_machines SET status = 'Waiting' WHERE machine_name = ?"
            );
            $stmt->execute([$machineName]);

            $this->db->commit();
        } catch (Throwable $e) {
            $this->db->rollBack();
            throw $e;
        }
    }

    public function expireStale(): void
    {
        $stmt = $this->db->prepare(
            "UPDATE bookings b
             JOIN washing_machines w ON b.machine_name = w.machine_name
             SET b.usage_status = CASE
                    WHEN b.usage_status = 'Waiting' AND TIMESTAMPDIFF(MINUTE, b.booking_date, NOW()) > 30
                        THEN 'Incomplete'
                    WHEN b.usage_status = 'In progress' AND b.end_time < NOW()
                        THEN 'Completed'
                 END,
                 w.status = 'Available'
             WHERE b.usage_status IN ('Waiting', 'In progress')
             AND (
                 (b.usage_status = 'Waiting' AND TIMESTAMPDIFF(MINUTE, b.booking_date, NOW()) > 30)
                 OR (b.usage_status = 'In progress' AND b.end_time < NOW())
             )"
        );
        $stmt->execute();
    }

    public function forUser(string $username): array
    {
        $stmt = $this->db->prepare(
            "SELECT
                b.*,
                w.machine_images,
                w.machine_name,
                w.status AS machine_status,
                m.capacity,
                m.price_per_use,
                m.washing_time,
                b.usage_status AS status
            FROM bookings b
            JOIN washing_machines w ON b.machine_name = w.machine_name
            JOIN machine_types m ON w.serial_number = m.serial_number
            WHERE b.username = ?
            ORDER BY b.booking_date DESC"
        );
        $stmt->execute([$username]);
        return $stmt->fetchAll();
    }

    public function activeForUser(string $username): ?array
    {
        $stmt = $this->db->prepare(
            "SELECT
                b.*,
                w.machine_images,
                w.machine_name,
                w.status AS machine_status,
                m.capacity,
                m.price_per_use,
                m.washing_time,
                b.usage_status AS status
            FROM bookings b
            JOIN washing_machines w ON b.machine_name = w.machine_name
            JOIN machine_types m ON w.serial_number = m.serial_number
            WHERE b.username = ?
              AND b.usage_status IN ('Waiting', 'In progress')
            ORDER BY b.booking_date DESC
            LIMIT 1"
        );
        $stmt->execute([$username]);
        $booking = $stmt->fetch();
        return $booking ?: null;
    }

    public function findForUserByReference(string $reference, string $username): ?array
    {
        $stmt = $this->db->prepare(
            "SELECT
                b.*,
                w.machine_images,
                w.machine_name,
                w.status AS machine_status,
                m.capacity,
                m.price_per_use,
                m.washing_time,
                b.usage_status AS status
            FROM bookings b
            JOIN washing_machines w ON b.machine_name = w.machine_name
            JOIN machine_types m ON w.serial_number = m.serial_number
            WHERE b.booking_reference = ? AND b.username = ?
            LIMIT 1"
        );
        $stmt->execute([$reference, $username]);
        $booking = $stmt->fetch();
        return $booking ?: null;
    }

    public function startWashing(string $reference, string $username, int $minutes, string $machineName): void
    {
        $this->db->beginTransaction();
        try {
            $stmt = $this->db->prepare(
                "SELECT usage_status, booking_date, username
                 FROM bookings
                 WHERE booking_reference = ? AND username = ?
                 FOR UPDATE"
            );
            $stmt->execute([$reference, $username]);
            $booking = $stmt->fetch();

            if (
                !$booking ||
                $booking['usage_status'] !== 'Waiting' ||
                $booking['username'] !== $username ||
                (strtotime((string) $booking['booking_date']) + (30 * 60)) < time()
            ) {
                throw new Exception('Invalid booking status, expired time window, or unauthorized user');
            }

            $stmt = $this->db->prepare(
                "UPDATE bookings
                 SET start_time = NOW(),
                     end_time = DATE_ADD(NOW(), INTERVAL ? MINUTE),
                     usage_status = 'In progress'
                 WHERE booking_reference = ? AND username = ?"
            );
            $stmt->execute([$minutes, $reference, $username]);

            $stmt = $this->db->prepare(
                "UPDATE washing_machines SET status = 'In progress' WHERE machine_name = ?"
            );
            $stmt->execute([$machineName]);

            $this->db->commit();
        } catch (Throwable $e) {
            $this->db->rollBack();
            throw $e;
        }
    }

    public function handleExpired(string $reference): void
    {
        $stmt = $this->db->prepare(
            "UPDATE bookings b
             JOIN washing_machines w ON b.machine_name = w.machine_name
             SET b.usage_status = CASE
                    WHEN b.start_time IS NULL THEN 'Incomplete'
                    ELSE 'Completed'
                 END,
                 w.status = 'Available'
             WHERE b.booking_reference = ?
             AND b.usage_status IN ('Waiting', 'In progress')"
        );
        $stmt->execute([$reference]);
    }

    public function getStatus(string $machineName): array
    {
        $stmt = $this->db->prepare(
            "SELECT
                w.status,
                b.booking_reference,
                b.username AS booking_username,
                b.start_time,
                b.end_time,
                b.usage_status,
                UNIX_TIMESTAMP(COALESCE(b.end_time, NOW())) AS end_timestamp,
                UNIX_TIMESTAMP(COALESCE(b.booking_date, NOW())) AS booking_timestamp,
                TIMESTAMPDIFF(SECOND, NOW(), COALESCE(b.end_time, NOW())) AS washing_remaining,
                TIMESTAMPDIFF(MINUTE, NOW(), DATE_ADD(COALESCE(b.booking_date, NOW()), INTERVAL 30 MINUTE)) AS booking_remaining
            FROM washing_machines w
            LEFT JOIN bookings b ON w.machine_name = b.machine_name
                AND b.usage_status IN ('Waiting', 'In progress')
            WHERE w.machine_name = ?"
        );
        $stmt->execute([$machineName]);
        $result = $stmt->fetch();
        if ($result) {
            return $result;
        }
        return [
            'status'            => 'Available',
            'booking_reference' => null,
            'booking_username'  => null,
            'start_time'        => null,
            'end_time'          => null,
            'usage_status'      => null,
            'end_timestamp'     => 0,
            'booking_timestamp' => 0,
            'washing_remaining' => 0,
            'booking_remaining' => 0,
        ];
    }

    public function finishExpired(): void
    {
        $stmt = $this->db->prepare(
            "UPDATE bookings SET usage_status = 'Completed'
             WHERE end_time <= NOW() AND usage_status = 'In progress'"
        );
        $stmt->execute();

        $stmt = $this->db->prepare(
            "UPDATE washing_machines SET status = 'Available'
             WHERE machine_name IN (
                SELECT DISTINCT machine_name FROM bookings
                WHERE usage_status = 'Completed' AND end_time <= NOW()
             )"
        );
        $stmt->execute();
    }
}
