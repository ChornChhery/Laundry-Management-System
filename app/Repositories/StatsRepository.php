<?php
declare(strict_types=1);

namespace App\Repositories;

use App\Core\Database;
use PDO;

class StatsRepository
{
    private PDO $db;

    public function __construct()
    {
        $this->db = Database::pdo();
    }

    public function dashboardSummary(): array
    {
        $revenue = $this->db->query(
            "SELECT SUM(COALESCE(b.amount, m.price_per_use)) AS total_revenue
             FROM bookings b
             JOIN washing_machines w ON b.machine_name = w.machine_name
             JOIN machine_types m ON w.serial_number = m.serial_number
             WHERE b.usage_status = 'Completed'"
        )->fetch();

        $userCount = $this->db->query(
            "SELECT COUNT(*) AS total_users FROM users WHERE role <> 'admin'"
        )->fetch();

        $bookingCount = $this->db->query(
            "SELECT COUNT(*) AS today_bookings FROM bookings WHERE DATE(booking_date) = CURDATE()"
        )->fetch();

        return [
            'revenue'      => $revenue,
            'userCount'    => $userCount,
            'bookingCount' => $bookingCount,
        ];
    }

    public function filteredChart(string $timeFilter, string $userFilter): array
    {
        $where = ["w.status NOT IN ('Out of service', '') AND w.status IS NOT NULL"];
        $params = [];

        switch ($timeFilter) {
            case 'today':
                $where[] = 'DATE(b.booking_date) = CURDATE()';
                break;
            case 'yesterday':
                $where[] = 'DATE(b.booking_date) = DATE_SUB(CURDATE(), INTERVAL 1 DAY)';
                break;
            case 'this_week':
                $where[] = 'YEARWEEK(b.booking_date, 1) = YEARWEEK(CURDATE(), 1)';
                break;
            case 'this_month':
                $where[] = 'YEAR(b.booking_date) = YEAR(CURDATE()) AND MONTH(b.booking_date) = MONTH(CURDATE())';
                break;
            case 'this_year':
                $where[] = 'YEAR(b.booking_date) = YEAR(CURDATE())';
                break;
        }

        if ($userFilter !== 'all') {
            $where[] = 'b.username = ?';
            $params[] = $userFilter;
        }

        $whereClause = 'WHERE ' . implode(' AND ', $where);
        $sql = "SELECT
                    DATE(b.booking_date) AS date,
                    GROUP_CONCAT(DISTINCT w.machine_name ORDER BY w.machine_name) AS machines_used,
                    COUNT(DISTINCT b.booking_reference) AS usage_count,
                    SUM(CASE WHEN b.usage_status = 'Completed' THEN COALESCE(b.amount, mt.price_per_use) ELSE 0 END) AS revenue,
                    b.username
                FROM bookings b
                JOIN washing_machines w ON b.machine_name = w.machine_name
                JOIN machine_types mt ON w.serial_number = mt.serial_number
                $whereClause
                GROUP BY DATE(b.booking_date), b.username
                ORDER BY date DESC";

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        $result = $stmt->fetchAll();

        $dates = [];

        if ($userFilter === 'all') {
            $userBookings = [];
            $userRevenue = [];

            foreach ($result as $row) {
                $date = $row['date'];
                $username = $row['username'];

                if (!in_array($date, $dates)) {
                    $dates[] = $date;
                }

                if (!isset($userBookings[$username])) {
                    $userBookings[$username] = [];
                    $userRevenue[$username] = [];
                }

                $userBookings[$username][$date] = ($userBookings[$username][$date] ?? 0) + (int) $row['usage_count'];
                $userRevenue[$username][$date] = ($userRevenue[$username][$date] ?? 0) + (float) $row['revenue'];
            }

            sort($dates);

            foreach ($userBookings as $username => $bookings) {
                foreach ($dates as $date) {
                    if (!isset($userBookings[$username][$date])) {
                        $userBookings[$username][$date] = 0;
                    }
                    if (!isset($userRevenue[$username][$date])) {
                        $userRevenue[$username][$date] = 0;
                    }
                }
            }

            return [
                'dates'        => array_values($dates),
                'userBookings' => $userBookings,
                'userRevenue'  => $userRevenue,
            ];
        }

        $bookings = [];
        $revenue = [];

        foreach ($result as $row) {
            $dates[] = $row['date'];
            $bookings[] = (int) $row['usage_count'];
            $revenue[] = (float) $row['revenue'];
        }

        $dateBookingsPairs = $dates ? array_combine($dates, $bookings) : [];
        $dateRevenuesPairs = $dates ? array_combine($dates, $revenue) : [];
        ksort($dateBookingsPairs);
        ksort($dateRevenuesPairs);

        return [
            'dates'    => array_keys($dateBookingsPairs),
            'bookings' => array_values($dateBookingsPairs),
            'revenue'  => array_values($dateRevenuesPairs),
        ];
    }

    public function machineStats(): array
    {
        return $this->db->query(
            "SELECT w.machine_name, w.status, w.machine_images, w.serial_number, mt.capacity, mt.price_per_use, mt.washing_time,
                   COUNT(b.booking_reference) as total_bookings,
                   SUM(CASE WHEN b.usage_status = 'Completed' THEN COALESCE(b.amount, mt.price_per_use) ELSE 0 END) as total_revenue,
                   COUNT(CASE WHEN DATE(b.booking_date) = CURDATE() THEN 1 END) as today_usage
            FROM washing_machines w
            JOIN machine_types mt ON w.serial_number = mt.serial_number
            LEFT JOIN bookings b ON w.machine_name = b.machine_name
            WHERE w.status != 'Out of service'
            GROUP BY w.machine_name, w.status, mt.capacity, mt.price_per_use
            ORDER BY total_bookings DESC"
        )->fetchAll();
    }

    public function dailyUsageStats(): array
    {
        return $this->db->query(
            "SELECT DATE(b.booking_date) as date, GROUP_CONCAT(DISTINCT w.machine_name ORDER BY w.machine_name) as machines_used,
                   COUNT(DISTINCT b.booking_reference) as usage_count,
                   SUM(CASE WHEN b.usage_status = 'Completed' THEN COALESCE(b.amount, mt.price_per_use) ELSE 0 END) as revenue
            FROM bookings b
            JOIN washing_machines w ON b.machine_name = w.machine_name
            JOIN machine_types mt ON w.serial_number = mt.serial_number
            WHERE w.status != 'Out of service'
            GROUP BY DATE(b.booking_date)
            ORDER BY date DESC"
        )->fetchAll();
    }

    public function monthlyRevenue(): array
    {
        return $this->db->query(
            "SELECT w.machine_name, DATE_FORMAT(b.booking_date, '%Y-%m') as month, COUNT(*) as total_uses,
                   SUM(CASE WHEN b.usage_status = 'Completed' THEN COALESCE(b.amount, mt.price_per_use) ELSE 0 END) as revenue
            FROM washing_machines w
            LEFT JOIN bookings b ON w.machine_name = b.machine_name
            LEFT JOIN machine_types mt ON w.serial_number = mt.serial_number
            WHERE w.status != 'Out of service' AND b.booking_date >= DATE_SUB(CURDATE(), INTERVAL 12 MONTH)
            GROUP BY w.machine_name, DATE_FORMAT(b.booking_date, '%Y-%m')
            ORDER BY month, w.machine_name"
        )->fetchAll();
    }

    public function userStats(): array
    {
        return $this->db->query(
            "SELECT u.username, u.created_at, COUNT(b.booking_reference) as total_bookings,
                   SUM(CASE WHEN b.usage_status = 'Completed' THEN COALESCE(b.amount, mt.price_per_use) ELSE 0 END) as total_spent,
                   (SELECT w2.machine_name FROM bookings b2 JOIN washing_machines w2 ON b2.machine_name = w2.machine_name
                    WHERE b2.username = u.username AND w2.status != 'Out of service' GROUP BY w2.machine_name ORDER BY COUNT(*) DESC LIMIT 1) as favorite_machine,
                   MAX(b.booking_date) as last_booking_date
            FROM users u
            LEFT JOIN bookings b ON u.username = b.username
            LEFT JOIN washing_machines w ON b.machine_name = w.machine_name
            LEFT JOIN machine_types mt ON w.serial_number = mt.serial_number
            WHERE u.role = 'user'
            GROUP BY u.username, u.created_at"
        )->fetchAll();
    }

    public function overallStats(): array
    {
        $row = $this->db->query(
            "SELECT COUNT(DISTINCT CASE WHEN u.role = 'user' THEN u.username END) as total_users,
                   COUNT(b.booking_reference) as total_bookings,
                   SUM(CASE WHEN b.usage_status = 'Completed' THEN COALESCE(b.amount, mt.price_per_use) ELSE 0 END) as total_revenue,
                   COUNT(CASE WHEN DATE(b.booking_date) = CURDATE() THEN 1 END) as today_bookings,
                   SUM(CASE WHEN DATE(b.booking_date) = CURDATE() AND b.usage_status = 'Completed' THEN COALESCE(b.amount, mt.price_per_use) ELSE 0 END) as today_revenue
            FROM users u
            LEFT JOIN bookings b ON u.username = b.username
            LEFT JOIN washing_machines w ON b.machine_name = w.machine_name
            LEFT JOIN machine_types mt ON w.serial_number = mt.serial_number"
        )->fetch();

        return $row ?: [];
    }

    public function chartSeries(array $dailyUsageStats): array
    {
        $chartLabels = [];
        $bookingData = [];
        $revenueData = [];

        if (!empty($dailyUsageStats)) {
            $chartLabels = array_values(array_unique(array_column($dailyUsageStats, 'date')));
            foreach ($chartLabels as $date) {
                $bookingCount = 0;
                $revenueAmount = 0;
                foreach ($dailyUsageStats as $stat) {
                    if ($stat['date'] === $date) {
                        $bookingCount = $stat['usage_count'];
                        $revenueAmount = $stat['revenue'];
                        break;
                    }
                }
                $bookingData[] = $bookingCount;
                $revenueData[] = $revenueAmount;
            }
        }

        return [$chartLabels, $bookingData, $revenueData];
    }
}
