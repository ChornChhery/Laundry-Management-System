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

    /** Everything the admin dashboard shows, in a handful of small queries. */
    public function adminOverview(): array
    {
        $one = fn (string $sql) => $this->db->query($sql)->fetchColumn();

        $selfToday = (float) $one(
            "SELECT COALESCE(SUM(amount), 0) FROM bookings
             WHERE DATE(booking_date) = CURDATE() AND usage_status IN ('Completed', 'In progress')"
        );
        $serviceToday = (float) $one(
            "SELECT COALESCE(SUM(price_estimate), 0) FROM service_orders
             WHERE payment_status = 'paid' AND DATE(updated_at) = CURDATE()"
        );
        $selfYesterday = (float) $one(
            "SELECT COALESCE(SUM(amount), 0) FROM bookings
             WHERE DATE(booking_date) = CURDATE() - INTERVAL 1 DAY AND usage_status IN ('Completed', 'In progress')"
        );

        // Revenue per day for the last 7 days (machine washes + paid pickup orders).
        $days = [];
        for ($i = 6; $i >= 0; $i--) {
            $d = date('Y-m-d', strtotime("-$i day"));
            $days[$d] = ['date' => $d, 'self' => 0.0, 'service' => 0.0];
        }
        foreach ($this->db->query(
            "SELECT DATE(booking_date) d, SUM(amount) s FROM bookings
             WHERE booking_date >= CURDATE() - INTERVAL 6 DAY AND usage_status IN ('Completed', 'In progress')
             GROUP BY DATE(booking_date)"
        ) as $r) {
            if (isset($days[$r['d']])) { $days[$r['d']]['self'] = (float) $r['s']; }
        }
        foreach ($this->db->query(
            "SELECT DATE(created_at) d, SUM(price_estimate) s FROM service_orders
             WHERE created_at >= CURDATE() - INTERVAL 6 DAY AND payment_status = 'paid'
             GROUP BY DATE(created_at)"
        ) as $r) {
            if (isset($days[$r['d']])) { $days[$r['d']]['service'] = (float) $r['s']; }
        }

        $machines = $this->db->query(
            "SELECT w.machine_name, w.status, m.capacity, m.washing_time,
                    b.username AS booked_by, b.usage_status,
                    UNIX_TIMESTAMP(b.booking_date) AS booked_ts, UNIX_TIMESTAMP(b.end_time) AS end_ts
             FROM washing_machines w
             JOIN machine_types m ON m.serial_number = w.serial_number
             LEFT JOIN bookings b ON b.machine_name = w.machine_name AND b.usage_status IN ('Waiting', 'In progress')
             WHERE w.status IS NOT NULL AND w.status NOT IN ('', 'Removed')
             ORDER BY w.machine_name"
        )->fetchAll();

        $todayOrders = $this->db->query(
            "SELECT order_reference, username, service_type, fulfillment_type, scheduled_at, order_status, payment_status, price_estimate
             FROM service_orders
             WHERE order_status NOT IN ('Delivered', 'Cancelled')
             ORDER BY scheduled_at ASC
             LIMIT 8"
        )->fetchAll();

        $activity = $this->db->query(
            "(SELECT 'self' AS kind, booking_reference AS ref, username, machine_name AS title,
                     usage_status AS status, COALESCE(amount, 0) AS amount, booking_date AS at
              FROM bookings ORDER BY booking_date DESC LIMIT 8)
             UNION ALL
             (SELECT 'service', order_reference, username, service_type, order_status, price_estimate, created_at
              FROM service_orders ORDER BY created_at DESC LIMIT 8)
             ORDER BY at DESC LIMIT 8"
        )->fetchAll();

        return [
            'revenueToday'     => $selfToday + $serviceToday,
            'revenueYesterday' => $selfYesterday,
            'bookingsToday'    => (int) $one("SELECT COUNT(*) FROM bookings WHERE DATE(booking_date) = CURDATE() AND usage_status <> 'Incomplete'"),
            'openOrders'       => (int) $one("SELECT COUNT(*) FROM service_orders WHERE order_status NOT IN ('Delivered', 'Cancelled')"),
            'unpaidOrders'     => (int) $one("SELECT COUNT(*) FROM service_orders WHERE payment_status = 'unpaid' AND order_status <> 'Cancelled'"),
            'customers'        => (int) $one("SELECT COUNT(*) FROM users WHERE role <> 'admin'"),
            'newCustomers'     => (int) $one("SELECT COUNT(*) FROM users WHERE role <> 'admin' AND created_at >= NOW() - INTERVAL 7 DAY"),
            'week'             => array_values($days),
            'machines'         => $machines,
            'todayOrders'      => $todayOrders,
            'activity'         => $activity,
        ];
    }

    /**
     * Reports page data for one period: '7d', '30d', '90d' or '12m'.
     * Revenue = completed / running machine washes + paid pickup orders.
     */
    public function report(string $period): array
    {
        $periods = ['7d' => 7, '30d' => 30, '90d' => 90, '12m' => 365];
        $days = $periods[$period] ?? 30;
        $monthly = $period === '12m';
        $start = $monthly ? date('Y-m-01', strtotime('-11 months')) : date('Y-m-d', strtotime('-' . ($days - 1) . ' days'));
        $prevStart = $monthly ? date('Y-m-01', strtotime('-23 months')) : date('Y-m-d', strtotime('-' . (2 * $days - 1) . ' days'));
        $fmt = $monthly ? '%Y-%m' : '%Y-%m-%d';

        // Empty buckets so days without sales still show on the chart.
        $buckets = [];
        if ($monthly) {
            for ($i = 11; $i >= 0; $i--) {
                $k = date('Y-m', strtotime(date('Y-m-01') . " -$i months"));
                $buckets[$k] = ['label' => date('M Y', strtotime($k . '-01')), 'self' => 0.0, 'service' => 0.0, 'washes' => 0, 'orders' => 0];
            }
        } else {
            for ($i = $days - 1; $i >= 0; $i--) {
                $k = date('Y-m-d', strtotime("-$i days"));
                $buckets[$k] = ['label' => date($days > 31 ? 'j M' : 'D j', strtotime($k)), 'self' => 0.0, 'service' => 0.0, 'washes' => 0, 'orders' => 0];
            }
        }

        $q = function (string $sql, array $args = []): array {
            $s = $this->db->prepare($sql);
            $s->execute($args);
            return $s->fetchAll();
        };

        foreach ($q(
            "SELECT DATE_FORMAT(booking_date, '$fmt') k, COUNT(*) n, SUM(COALESCE(amount, 0)) s
             FROM bookings WHERE booking_date >= ? AND usage_status IN ('Completed', 'In progress')
             GROUP BY k", [$start]
        ) as $r) {
            if (isset($buckets[$r['k']])) { $buckets[$r['k']]['self'] = (float) $r['s']; $buckets[$r['k']]['washes'] = (int) $r['n']; }
        }
        foreach ($q(
            "SELECT DATE_FORMAT(created_at, '$fmt') k, COUNT(*) n,
                    SUM(CASE WHEN payment_status = 'paid' THEN price_estimate ELSE 0 END) s
             FROM service_orders WHERE created_at >= ? AND order_status <> 'Cancelled'
             GROUP BY k", [$start]
        ) as $r) {
            if (isset($buckets[$r['k']])) { $buckets[$r['k']]['service'] = (float) $r['s']; $buckets[$r['k']]['orders'] = (int) $r['n']; }
        }

        $sumRevenue = function (string $from, ?string $to) use ($q): float {
            $toSql = $to ? ' AND %s < ?' : '';
            $args = $to ? [$from, $to] : [$from];
            $a = $q("SELECT COALESCE(SUM(amount), 0) s FROM bookings WHERE booking_date >= ?" . sprintf($toSql, 'booking_date') . " AND usage_status IN ('Completed', 'In progress')", $args);
            $b = $q("SELECT COALESCE(SUM(price_estimate), 0) s FROM service_orders WHERE created_at >= ?" . sprintf($toSql, 'created_at') . " AND payment_status = 'paid'", $args);
            return (float) $a[0]['s'] + (float) $b[0]['s'];
        };

        $revenue = $sumRevenue($start, null);
        $prevRevenue = $sumRevenue($prevStart, $start);
        $bookingTotals = $q(
            "SELECT COUNT(*) total, SUM(usage_status = 'Incomplete') missed, SUM(usage_status IN ('Completed', 'In progress')) done
             FROM bookings WHERE booking_date >= ?", [$start]
        )[0];
        $orderCount = (int) $q("SELECT COUNT(*) n FROM service_orders WHERE created_at >= ? AND order_status <> 'Cancelled'", [$start])[0]['n'];
        $newCustomers = (int) $q("SELECT COUNT(*) n FROM users WHERE role <> 'admin' AND created_at >= ?", [$start])[0]['n'];
        $paidCount = (int) $bookingTotals['done'] + (int) $q("SELECT COUNT(*) n FROM service_orders WHERE created_at >= ? AND payment_status = 'paid'", [$start])[0]['n'];

        $byMachine = $q(
            "SELECT w.machine_name, w.status, m.capacity, m.price_per_use,
                    COUNT(b.id) washes,
                    COALESCE(SUM(b.amount), 0) revenue,
                    COALESCE(SUM(TIMESTAMPDIFF(MINUTE, b.start_time, LEAST(COALESCE(b.end_time, NOW()), NOW()))), 0) minutes
             FROM washing_machines w
             JOIN machine_types m ON m.serial_number = w.serial_number
             LEFT JOIN bookings b ON b.machine_name = w.machine_name
                  AND b.booking_date >= ? AND b.usage_status IN ('Completed', 'In progress')
             WHERE w.status <> 'Removed'
             GROUP BY w.machine_name, w.status, m.capacity, m.price_per_use
             ORDER BY revenue DESC, w.machine_name", [$start]
        );

        $byService = $q(
            "SELECT service_type, COUNT(*) orders, SUM(CASE WHEN payment_status = 'paid' THEN price_estimate ELSE 0 END) revenue,
                    SUM(quantity_kg) kg
             FROM service_orders WHERE created_at >= ? AND order_status <> 'Cancelled'
             GROUP BY service_type ORDER BY orders DESC", [$start]
        );

        $hours = array_fill(0, 24, 0);
        foreach ($q("SELECT HOUR(booking_date) h, COUNT(*) n FROM bookings WHERE booking_date >= ? AND usage_status <> 'Incomplete' GROUP BY h", [$start]) as $r) {
            $hours[(int) $r['h']] += (int) $r['n'];
        }
        foreach ($q("SELECT HOUR(scheduled_at) h, COUNT(*) n FROM service_orders WHERE created_at >= ? AND order_status <> 'Cancelled' GROUP BY h", [$start]) as $r) {
            $hours[(int) $r['h']] += (int) $r['n'];
        }

        $topCustomers = $q(
            "SELECT u.username, u.full_name,
                    (SELECT COUNT(*) FROM bookings b WHERE b.username = u.username AND b.booking_date >= ? AND b.usage_status IN ('Completed', 'In progress')) washes,
                    (SELECT COUNT(*) FROM service_orders o WHERE o.username = u.username AND o.created_at >= ? AND o.order_status <> 'Cancelled') orders,
                    (SELECT COALESCE(SUM(b.amount), 0) FROM bookings b WHERE b.username = u.username AND b.booking_date >= ? AND b.usage_status IN ('Completed', 'In progress'))
                  + (SELECT COALESCE(SUM(o.price_estimate), 0) FROM service_orders o WHERE o.username = u.username AND o.created_at >= ? AND o.payment_status = 'paid') spent
             FROM users u WHERE u.role <> 'admin'
             HAVING washes > 0 OR orders > 0
             ORDER BY spent DESC LIMIT 8", [$start, $start, $start, $start]
        );

        $spanDays = $monthly ? (int) ((time() - strtotime($start)) / 86400) + 1 : $days;

        return [
            'period'       => $period,
            'start'        => $start,
            'monthly'      => $monthly,
            'spanDays'     => $spanDays,
            'series'       => array_values($buckets),
            'seriesKeys'   => array_keys($buckets),
            'revenue'      => $revenue,
            'prevRevenue'  => $prevRevenue,
            'washes'       => (int) $bookingTotals['done'],
            'missed'       => (int) $bookingTotals['missed'],
            'bookingsAll'  => (int) $bookingTotals['total'],
            'orders'       => $orderCount,
            'avgTicket'    => $paidCount > 0 ? $revenue / $paidCount : 0,
            'newCustomers' => $newCustomers,
            'byMachine'    => $byMachine,
            'byService'    => $byService,
            'byHour'       => $hours,
            'topCustomers' => $topCustomers,
        ];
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
        $where = ["w.status NOT IN ('Out of service', 'Removed', '') AND w.status IS NOT NULL"];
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
            WHERE w.status NOT IN ('Out of service', 'Removed')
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
            WHERE w.status NOT IN ('Out of service', 'Removed')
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
            WHERE w.status NOT IN ('Out of service', 'Removed') AND b.booking_date >= DATE_SUB(CURDATE(), INTERVAL 12 MONTH)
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
