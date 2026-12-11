<?php
declare(strict_types=1);

namespace App\Repositories;

use App\Core\Database;
use PDO;
use Throwable;

class MachineRepository
{
    private PDO $db;

    public function __construct()
    {
        $this->db = Database::pdo();
    }

    public function allDetailed(bool $isAdmin): array
    {
        $order = $isAdmin ? 'w.machine_name ASC' : 'm.capacity ASC';
        // Admins also see "Out of service" machines so they can put them back in service.
        $visible = $isAdmin
            ? "w.status IS NOT NULL AND w.status NOT IN ('', 'Removed')"
            : "w.status NOT IN ('Out of service', 'Removed', '') AND w.status IS NOT NULL";
        $sql = "SELECT
                    w.*,
                    m.capacity,
                    m.price_per_use,
                    m.washing_time,
                    b.start_time,
                    b.end_time,
                    b.booking_date,
                    b.username AS booked_by
                FROM washing_machines w
                JOIN machine_types m ON w.serial_number = m.serial_number
                LEFT JOIN bookings b ON w.machine_name = b.machine_name
                    AND b.usage_status IN ('In progress', 'Waiting')
                WHERE $visible
                ORDER BY w.status = 'Available' DESC, w.status = 'Out of service' ASC, $order";
        return $this->db->query($sql)->fetchAll();
    }

    public function statuses(): array
    {
        return $this->db
            ->query('SELECT DISTINCT status, HEX(status) as status_hex FROM washing_machines')
            ->fetchAll();
    }

    public function findForBooking(string $machineName): ?array
    {
        $stmt = $this->db->prepare(
            "SELECT
                w.machine_name,
                w.status,
                w.machine_images,
                m.capacity,
                m.price_per_use,
                m.washing_time,
                b.end_time,
                b.usage_status,
                b.booking_reference,
                b.username AS booking_username,
                b.start_time,
                b.booking_date,
                UNIX_TIMESTAMP(COALESCE(b.booking_date, NOW())) AS booking_timestamp,
                UNIX_TIMESTAMP(COALESCE(b.end_time, NOW())) AS end_timestamp,
                CASE
                    WHEN b.usage_status = 'In progress' THEN
                        GREATEST(TIMESTAMPDIFF(SECOND, NOW(), COALESCE(b.end_time, NOW())), 0)
                    WHEN b.usage_status = 'Waiting' THEN
                        GREATEST(TIMESTAMPDIFF(SECOND, NOW(), DATE_ADD(COALESCE(b.booking_date, NOW()), INTERVAL 30 MINUTE)), 0)
                    ELSE 0
                END AS remaining_seconds
            FROM washing_machines w
            JOIN machine_types m ON w.serial_number = m.serial_number
            LEFT JOIN bookings b ON w.machine_name = b.machine_name
                AND b.usage_status IN ('Waiting', 'In progress')
            WHERE w.machine_name = ? AND w.status NOT IN ('Out of service', 'Removed', '') AND w.status IS NOT NULL
            ORDER BY b.booking_date DESC
            LIMIT 1"
        );
        $stmt->execute([$machineName]);
        $machine = $stmt->fetch();
        return $machine ?: null;
    }

    public function liveDetails(string $machineName): ?array
    {
        $stmt = $this->db->prepare(
            "SELECT
                w.machine_name,
                w.status,
                w.machine_images,
                m.capacity,
                m.price_per_use,
                m.washing_time,
                b.end_time,
                b.usage_status,
                b.booking_reference,
                b.username AS booking_username,
                b.start_time,
                b.booking_date,
                UNIX_TIMESTAMP(COALESCE(b.end_time, NOW())) AS end_timestamp,
                UNIX_TIMESTAMP(COALESCE(b.booking_date, NOW())) AS booking_timestamp,
                CASE
                    WHEN b.usage_status = 'Waiting' THEN
                        GREATEST(TIMESTAMPDIFF(MINUTE, NOW(), DATE_ADD(COALESCE(b.booking_date, NOW()), INTERVAL 30 MINUTE)), 0)
                    WHEN b.usage_status = 'In progress' THEN
                        GREATEST(TIMESTAMPDIFF(MINUTE, NOW(), COALESCE(b.end_time, NOW())), 0)
                    ELSE 0
                END AS remaining_minutes
            FROM washing_machines w
            JOIN machine_types m ON w.serial_number = m.serial_number
            LEFT JOIN bookings b ON w.machine_name = b.machine_name
                AND b.usage_status IN ('Waiting', 'In progress')
            WHERE w.machine_name = ? AND w.status NOT IN ('Out of service', 'Removed', '') AND w.status IS NOT NULL
            ORDER BY b.booking_date DESC
            LIMIT 1"
        );
        $stmt->execute([$machineName]);
        $machine = $stmt->fetch();
        return $machine ?: null;
    }

    public function jsonDetails(string $machineName): ?array
    {
        $stmt = $this->db->prepare(
            "SELECT
                w.machine_name,
                w.serial_number,
                w.machine_images,
                m.capacity,
                m.price_per_use,
                m.washing_time
            FROM washing_machines w
            JOIN machine_types m ON w.serial_number = m.serial_number
            WHERE w.machine_name = ?"
        );
        $stmt->execute([$machineName]);
        $machine = $stmt->fetch();
        return $machine ?: null;
    }

    public function machineNameExists(string $name, ?string $except = null): bool
    {
        if ($except === null) {
            $stmt = $this->db->prepare('SELECT COUNT(*) FROM washing_machines WHERE machine_name = ?');
            $stmt->execute([$name]);
        } else {
            $stmt = $this->db->prepare(
                'SELECT COUNT(*) FROM washing_machines WHERE machine_name = ? AND machine_name != ?'
            );
            $stmt->execute([$name, $except]);
        }
        return (int) $stmt->fetchColumn() > 0;
    }

    public function serialTypeExists(string $serial): bool
    {
        $stmt = $this->db->prepare('SELECT COUNT(*) FROM machine_types WHERE serial_number = ?');
        $stmt->execute([$serial]);
        return (int) $stmt->fetchColumn() > 0;
    }

    public function serialUsedByOther(string $serial, string $oldName): bool
    {
        $stmt = $this->db->prepare(
            'SELECT COUNT(*) FROM washing_machines w
             JOIN machine_types m ON w.serial_number = m.serial_number
             WHERE m.serial_number = ? AND w.machine_name != ?'
        );
        $stmt->execute([$serial, $oldName]);
        return (int) $stmt->fetchColumn() > 0;
    }

    public function status(string $machineName): ?string
    {
        $stmt = $this->db->prepare('SELECT status FROM washing_machines WHERE machine_name = ?');
        $stmt->execute([$machineName]);
        $status = $stmt->fetchColumn();
        return $status === false ? null : (string) $status;
    }

    public function setStatus(string $machineName, string $status): void
    {
        $stmt = $this->db->prepare('UPDATE washing_machines SET status = ? WHERE machine_name = ?');
        $stmt->execute([$status, $machineName]);
    }

    public function softDelete(string $machineName): void
    {
        $stmt = $this->db->prepare("UPDATE washing_machines SET status = 'Removed' WHERE machine_name = ?");
        $stmt->execute([$machineName]);
    }

    public function addMachine(
        string $serial,
        string $capacity,
        string $price,
        string $washingTime,
        string $machineName,
        string $imagePath
    ): void {
        $this->db->beginTransaction();
        try {
            $stmt = $this->db->prepare(
                'INSERT INTO machine_types (serial_number, capacity, price_per_use, washing_time) VALUES (?, ?, ?, ?)'
            );
            $stmt->execute([$serial, $capacity, $price, $washingTime]);

            $stmt = $this->db->prepare(
                "INSERT INTO washing_machines (machine_name, serial_number, machine_images, status) VALUES (?, ?, ?, 'Available')"
            );
            $stmt->execute([$machineName, $serial, $imagePath]);

            $this->db->commit();
        } catch (Throwable $e) {
            $this->db->rollBack();
            throw $e;
        }
    }

    public function updateMachine(
        string $oldName,
        string $newName,
        string $serial,
        string $capacity,
        string $price,
        string $washingTime,
        ?string $imagePath = null
    ): void {
        $this->db->beginTransaction();
        try {
            $stmt = $this->db->prepare(
                'UPDATE machine_types SET
                    serial_number = ?,
                    capacity = ?,
                    price_per_use = ?,
                    washing_time = ?
                 WHERE serial_number = (
                    SELECT serial_number FROM washing_machines WHERE machine_name = ?
                 )'
            );
            $stmt->execute([$serial, $capacity, $price, $washingTime, $oldName]);

            $stmt = $this->db->prepare(
                'UPDATE washing_machines SET machine_name = ?, serial_number = ? WHERE machine_name = ?'
            );
            $stmt->execute([$newName, $serial, $oldName]);

            if ($imagePath !== null) {
                $stmt = $this->db->prepare(
                    'UPDATE washing_machines SET machine_images = ? WHERE machine_name = ?'
                );
                $stmt->execute([$imagePath, $newName]);
            }

            $this->db->commit();
        } catch (Throwable $e) {
            $this->db->rollBack();
            throw $e;
        }
    }
}
