<?php
declare(strict_types=1);

namespace App\Repositories;

use App\Core\Database;
use PDO;
use Throwable;

class UserRepository
{
    private PDO $db;

    public function __construct()
    {
        $this->db = Database::pdo();
    }

    public function findByUsername(string $username): ?array
    {
        $stmt = $this->db->prepare('SELECT * FROM users WHERE username = ? LIMIT 1');
        $stmt->execute([$username]);
        $user = $stmt->fetch();
        return $user ?: null;
    }

    public function exists(string $username): bool
    {
        $stmt = $this->db->prepare('SELECT COUNT(*) FROM users WHERE username = ?');
        $stmt->execute([$username]);
        return (int) $stmt->fetchColumn() > 0;
    }

    public function create(string $username, string $hash, string $role = 'user'): void
    {
        $stmt = $this->db->prepare('INSERT INTO users (username, password, role) VALUES (?, ?, ?)');
        $stmt->execute([$username, $hash, $role]);
    }

    public function allRegular(): array
    {
        return $this->db
            ->query("SELECT DISTINCT username FROM users WHERE role = 'user' ORDER BY username")
            ->fetchAll(PDO::FETCH_COLUMN);
    }

    public function updatePassword(string $username, string $hash): void
    {
        $stmt = $this->db->prepare('UPDATE users SET password = ? WHERE username = ?');
        $stmt->execute([$hash, $username]);
    }

    public function updateProfilePicture(string $username, string $picture): void
    {
        $stmt = $this->db->prepare('UPDATE users SET profile_picture = ? WHERE username = ?');
        $stmt->execute([$picture, $username]);
    }

    public function rename(string $oldUsername, string $newUsername): void
    {
        $this->db->beginTransaction();
        try {
            $stmt = $this->db->prepare('UPDATE users SET username = ? WHERE username = ?');
            $stmt->execute([$newUsername, $oldUsername]);

            // With FOREIGN KEY ... ON UPDATE CASCADE these are no-ops; kept for older databases.
            $stmt = $this->db->prepare('UPDATE bookings SET username = ? WHERE username = ?');
            $stmt->execute([$newUsername, $oldUsername]);

            $stmt = $this->db->prepare('UPDATE service_orders SET username = ? WHERE username = ?');
            $stmt->execute([$newUsername, $oldUsername]);

            $this->db->commit();
        } catch (Throwable $e) {
            $this->db->rollBack();
            throw $e;
        }
    }

    /** Every account with booking/order totals, for the admin Users page. */
    public function allWithStats(): array
    {
        return $this->db->query(
            "SELECT u.id, u.username, u.full_name, u.email, u.phone, u.role, u.is_active,
                    u.profile_picture, u.created_at,
                    (SELECT COUNT(*) FROM bookings b WHERE b.username = u.username) AS bookings,
                    (SELECT COUNT(*) FROM service_orders o WHERE o.username = u.username) AS orders,
                    (SELECT COALESCE(SUM(b.amount), 0) FROM bookings b
                      WHERE b.username = u.username AND b.usage_status = 'Completed')
                  + (SELECT COALESCE(SUM(o.price_estimate), 0) FROM service_orders o
                      WHERE o.username = u.username AND o.payment_status = 'paid') AS spent,
                    GREATEST(
                        COALESCE((SELECT MAX(b.booking_date) FROM bookings b WHERE b.username = u.username), '1970-01-02'),
                        COALESCE((SELECT MAX(o.created_at) FROM service_orders o WHERE o.username = u.username), '1970-01-02')
                    ) AS last_activity
             FROM users u
             ORDER BY u.role = 'admin' DESC, u.created_at DESC"
        )->fetchAll();
    }

    public function findById(int $id): ?array
    {
        $stmt = $this->db->prepare('SELECT * FROM users WHERE id = ?');
        $stmt->execute([$id]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    public function setRole(int $id, string $role): void
    {
        $stmt = $this->db->prepare('UPDATE users SET role = ? WHERE id = ?');
        $stmt->execute([$role, $id]);
    }

    public function setActive(int $id, bool $active): void
    {
        $stmt = $this->db->prepare('UPDATE users SET is_active = ? WHERE id = ?');
        $stmt->execute([$active ? 1 : 0, $id]);
    }

    public function setPasswordById(int $id, string $hash): void
    {
        $stmt = $this->db->prepare('UPDATE users SET password = ? WHERE id = ?');
        $stmt->execute([$hash, $id]);
    }

    public function countActiveAdmins(): int
    {
        return (int) $this->db->query("SELECT COUNT(*) FROM users WHERE role = 'admin' AND is_active = 1")->fetchColumn();
    }

    public function updateContact(string $username, ?string $fullName, ?string $phone, ?string $email): void
    {
        $stmt = $this->db->prepare('UPDATE users SET full_name = ?, phone = ?, email = ? WHERE username = ?');
        $stmt->execute([$fullName, $phone, $email, $username]);
    }

    public function countNonAdmin(): int
    {
        return (int) $this->db
            ->query("SELECT COUNT(*) FROM users WHERE role <> 'admin'")
            ->fetchColumn();
    }
}
