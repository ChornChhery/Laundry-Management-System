<?php
declare(strict_types=1);

namespace App\Repositories;

use App\Core\Database;
use PDO;
use Throwable;

class ServiceOrderRepository
{
    private PDO $db;

    public function __construct()
    {
        $this->db = Database::pdo();
    }

    public function create(array $data): int
    {
        $this->db->beginTransaction();
        try {
            $stmt = $this->db->prepare(
                "INSERT INTO service_orders
                    (order_reference, username, service_type, fulfillment_type,
                     pickup_address, delivery_address, scheduled_at, quantity_kg,
                     notes, price_estimate, payment_status, order_status)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'unpaid', 'Scheduled')"
            );
            $stmt->execute([
                $data['order_reference'],
                $data['username'],
                $data['service_type'],
                $data['fulfillment_type'],
                $data['pickup_address'],
                $data['delivery_address'],
                $data['scheduled_at'],
                $data['quantity_kg'],
                $data['notes'],
                $data['price_estimate'],
            ]);

            $orderId = (int) $this->db->lastInsertId();
            $this->addHistory($orderId, 'Scheduled', 'Order placed', $data['username']);
            $this->db->commit();
            return $orderId;
        } catch (Throwable $e) {
            $this->db->rollBack();
            throw $e;
        }
    }

    public function findForUser(string $reference, string $username): ?array
    {
        $stmt = $this->db->prepare(
            "SELECT * FROM service_orders
             WHERE order_reference = ? AND username = ?
             LIMIT 1"
        );
        $stmt->execute([$reference, $username]);
        $order = $stmt->fetch();
        return $order ? $this->withHistory($order) : null;
    }

    public function findForAdmin(string $reference): ?array
    {
        $stmt = $this->db->prepare(
            "SELECT * FROM service_orders WHERE order_reference = ? LIMIT 1"
        );
        $stmt->execute([$reference]);
        $order = $stmt->fetch();
        return $order ? $this->withHistory($order) : null;
    }

    public function activeForUser(string $username): ?array
    {
        $stmt = $this->db->prepare(
            "SELECT * FROM service_orders
             WHERE username = ?
               AND order_status NOT IN ('Delivered', 'Cancelled')
             ORDER BY scheduled_at ASC, id ASC
             LIMIT 1"
        );
        $stmt->execute([$username]);
        $order = $stmt->fetch();
        return $order ? $this->withHistory($order) : null;
    }

    public function recentForUser(string $username, int $limit = 3): array
    {
        $limit = max(1, min($limit, 10));
        $stmt = $this->db->prepare(
            "SELECT * FROM service_orders
             WHERE username = ?
             ORDER BY created_at DESC, id DESC
             LIMIT {$limit}"
        );
        $stmt->execute([$username]);
        return $stmt->fetchAll();
    }

    public function forUser(string $username): array
    {
        $stmt = $this->db->prepare(
            "SELECT * FROM service_orders
             WHERE username = ?
             ORDER BY scheduled_at DESC, id DESC"
        );
        $stmt->execute([$username]);
        return $stmt->fetchAll();
    }

    public function allForAdmin(?string $status = null): array
    {
        if ($status !== null && $status !== '') {
            $stmt = $this->db->prepare(
                "SELECT * FROM service_orders
                 WHERE order_status = ?
                 ORDER BY scheduled_at ASC, id ASC"
            );
            $stmt->execute([$status]);
            return $stmt->fetchAll();
        }

        return $this->db->query(
            "SELECT * FROM service_orders
             ORDER BY
                CASE WHEN order_status IN ('Delivered', 'Cancelled') THEN 1 ELSE 0 END,
                scheduled_at ASC,
                id ASC"
        )->fetchAll();
    }

    public function adminSummary(): array
    {
        $row = $this->db->query(
            "SELECT
                COUNT(*) AS total_orders,
                SUM(CASE WHEN order_status NOT IN ('Delivered', 'Cancelled') THEN 1 ELSE 0 END) AS active_orders,
                SUM(CASE WHEN DATE(scheduled_at) = CURDATE() AND order_status <> 'Cancelled' THEN 1 ELSE 0 END) AS today_orders,
                SUM(CASE WHEN order_status = 'Delivered' THEN 1 ELSE 0 END) AS delivered_orders,
                SUM(CASE WHEN order_status = 'Cancelled' THEN 1 ELSE 0 END) AS cancelled_orders,
                SUM(CASE WHEN order_status <> 'Cancelled' THEN price_estimate ELSE 0 END) AS estimated_revenue,
                SUM(CASE WHEN order_status NOT IN ('Delivered', 'Cancelled') AND payment_status = 'unpaid' THEN 1 ELSE 0 END) AS unpaid_active_orders
             FROM service_orders"
        )->fetch();

        return [
            'total_orders'        => (int) ($row['total_orders'] ?? 0),
            'active_orders'       => (int) ($row['active_orders'] ?? 0),
            'today_orders'        => (int) ($row['today_orders'] ?? 0),
            'delivered_orders'    => (int) ($row['delivered_orders'] ?? 0),
            'cancelled_orders'    => (int) ($row['cancelled_orders'] ?? 0),
            'estimated_revenue'   => (float) ($row['estimated_revenue'] ?? 0),
            'unpaid_active_orders' => (int) ($row['unpaid_active_orders'] ?? 0),
        ];
    }

    public function recentForAdmin(int $limit = 6): array
    {
        $limit = max(1, min($limit, 20));

        return $this->db->query(
            "SELECT * FROM service_orders
             ORDER BY created_at DESC, id DESC
             LIMIT {$limit}"
        )->fetchAll();
    }

    public function allStatuses(): array
    {
        return $this->db->query('SELECT DISTINCT order_status FROM service_orders')->fetchAll();
    }

    public function historyFor(int $orderId): array
    {
        $stmt = $this->db->prepare(
            "SELECT * FROM service_order_status_history
             WHERE order_id = ?
             ORDER BY created_at ASC, id ASC"
        );
        $stmt->execute([$orderId]);
        return $stmt->fetchAll();
    }

    public function addHistory(int $orderId, string $status, ?string $note, ?string $createdBy): void
    {
        $stmt = $this->db->prepare(
            "INSERT INTO service_order_status_history
                (order_id, status, note, created_by)
             VALUES (?, ?, ?, ?)"
        );
        $stmt->execute([$orderId, $status, $note, $createdBy]);
    }

    public function updateStatus(int $orderId, string $status, ?string $note, string $createdBy): void
    {
        $this->db->beginTransaction();
        try {
            $stmt = $this->db->prepare(
                "UPDATE service_orders SET order_status = ? WHERE id = ?"
            );
            $stmt->execute([$status, $orderId]);

            $this->addHistory($orderId, $status, $note, $createdBy);
            $this->db->commit();
        } catch (Throwable $e) {
            $this->db->rollBack();
            throw $e;
        }
    }

    public function updatePayment(int $orderId, string $paymentStatus, string $createdBy): void
    {
        $this->db->beginTransaction();
        try {
            $stmt = $this->db->prepare('UPDATE service_orders SET payment_status = ? WHERE id = ?');
            $stmt->execute([$paymentStatus, $orderId]);

            $current = $this->db->prepare('SELECT order_status FROM service_orders WHERE id = ?');
            $current->execute([$orderId]);
            $this->addHistory($orderId, (string) $current->fetchColumn(), 'Payment marked ' . $paymentStatus, $createdBy);

            $this->db->commit();
        } catch (Throwable $e) {
            $this->db->rollBack();
            throw $e;
        }
    }

    public function countForWindow(string $start, string $end): int
    {
        $stmt = $this->db->prepare(
            "SELECT COUNT(*) FROM service_orders
             WHERE scheduled_at >= ? AND scheduled_at < ?
               AND order_status <> 'Cancelled'"
        );
        $stmt->execute([$start, $end]);
        return (int) $stmt->fetchColumn();
    }

    public function countActive(): int
    {
        return (int) $this->db
            ->query("SELECT COUNT(*) FROM service_orders WHERE order_status NOT IN ('Delivered', 'Cancelled')")
            ->fetchColumn();
    }

    private function withHistory(array $order): array
    {
        $order['history'] = $this->historyFor((int) $order['id']);
        return $order;
    }
}
