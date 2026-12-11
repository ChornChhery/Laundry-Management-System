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
            // One active booking per user, so nobody can reserve every machine.
            $stmt = $this->db->prepare(
                "SELECT booking_reference, machine_name FROM bookings
                 WHERE username = ? AND usage_status IN ('Waiting', 'In progress')
                 LIMIT 1
                 FOR UPDATE"
            );
            $stmt->execute([$username]);
            if ($active = $stmt->fetch()) {
                throw new Exception(
                    'You already have an active booking on ' . $active['machine_name']
                    . '. Finish or cancel it before booking another machine.'
                );
            }

            $stmt = $this->db->prepare(
                "SELECT w.status, m.price_per_use
                 FROM washing_machines w
                 JOIN machine_types m ON m.serial_number = w.serial_number
                 WHERE w.machine_name = ? AND w.status = 'Available'
                 FOR UPDATE"
            );
            $stmt->execute([$machineName]);
            $machine = $stmt->fetch();
            if (!$machine) {
                throw new Exception('Washing machine is not available. Please choose another machine.');
            }

            $stmt = $this->db->prepare(
                "INSERT INTO bookings
                    (booking_reference, username, machine_name, booking_date, usage_status, amount)
                 VALUES (?, ?, ?, NOW(), 'Waiting', ?)"
            );
            $stmt->execute([$reference, $username, $machineName, $machine['price_per_use']]);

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

    /**
     * Starts the wash for the logged-in user's own booking. The wash length and the
     * machine come from the database, never from the browser.
     *
     * @return int the wash length in minutes
     */
    public function startWashing(string $reference, string $username): int
    {
        $this->db->beginTransaction();
        try {
            $stmt = $this->db->prepare(
                "SELECT b.usage_status, b.booking_date, b.username, b.machine_name, m.washing_time
                 FROM bookings b
                 JOIN washing_machines w ON w.machine_name = b.machine_name
                 JOIN machine_types m ON m.serial_number = w.serial_number
                 WHERE b.booking_reference = ? AND b.username = ?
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

            $minutes = max(1, (int) $booking['washing_time']);
            $machineName = (string) $booking['machine_name'];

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
            return $minutes;
        } catch (Throwable $e) {
            $this->db->rollBack();
            throw $e;
        }
    }

    /**
     * Closes a booking only when its time really ran out (30-minute window or wash end),
     * and only for its owner or an admin. Before, anyone could end any booking early.
     */
    public function handleExpired(string $reference, string $username, bool $isAdmin = false): void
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
             AND (b.username = ? OR ? = 1)
             AND (
                 (b.usage_status = 'Waiting' AND b.booking_date <= NOW() - INTERVAL 30 MINUTE)
                 OR (b.usage_status = 'In progress' AND b.end_time <= NOW())
             )"
        );
        $stmt->execute([$reference, $username, $isAdmin ? 1 : 0]);
    }

    /** Lets a user give back a machine they reserved but have not started yet. */
    public function cancelWaiting(string $reference, string $username): void
    {
        $this->db->beginTransaction();
        try {
            $stmt = $this->db->prepare(
                "SELECT machine_name FROM bookings
                 WHERE booking_reference = ? AND username = ? AND usage_status = 'Waiting'
                 FOR UPDATE"
            );
            $stmt->execute([$reference, $username]);
            $booking = $stmt->fetch();
            if (!$booking) {
                throw new Exception('Only a booking that has not started yet can be cancelled.');
            }

            $stmt = $this->db->prepare(
                "UPDATE bookings SET usage_status = 'Incomplete', amount = 0 WHERE booking_reference = ?"
            );
            $stmt->execute([$reference]);

            $stmt = $this->db->prepare(
                "UPDATE washing_machines SET status = 'Available' WHERE machine_name = ? AND status = 'Waiting'"
            );
            $stmt->execute([$booking['machine_name']]);

            $this->db->commit();
        } catch (Throwable $e) {
            $this->db->rollBack();
            throw $e;
        }
    }

    /** One booking of this user, with its machine details (for the wash screen). */
    public function findForUser(string $reference, string $username): ?array
    {
        $stmt = $this->db->prepare(
            "SELECT b.*, w.machine_images, m.capacity, m.price_per_use, m.washing_time,
                    UNIX_TIMESTAMP(b.booking_date) AS booked_ts,
                    UNIX_TIMESTAMP(b.start_time) AS start_ts,
                    UNIX_TIMESTAMP(b.end_time) AS end_ts
             FROM bookings b
             JOIN washing_machines w ON w.machine_name = b.machine_name
             JOIN machine_types m ON m.serial_number = w.serial_number
             WHERE b.booking_reference = ? AND b.username = ?"
        );
        $stmt->execute([$reference, $username]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    public function hasActiveForMachine(string $machineName): bool
    {
        $stmt = $this->db->prepare(
            "SELECT COUNT(*) FROM bookings
             WHERE machine_name = ? AND usage_status IN ('Waiting', 'In progress')"
        );
        $stmt->execute([$machineName]);
        return (int) $stmt->fetchColumn() > 0;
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
             WHERE status = 'In progress'
               AND machine_name NOT IN (
                SELECT machine_name FROM bookings
                WHERE usage_status IN ('Waiting', 'In progress')
             )"
        );
        $stmt->execute();
    }
}
