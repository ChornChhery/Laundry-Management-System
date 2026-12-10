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

    public function countNonAdmin(): int
    {
        return (int) $this->db
            ->query("SELECT COUNT(*) FROM users WHERE role <> 'admin'")
            ->fetchColumn();
    }
}
