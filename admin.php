<?php
session_start();
require_once("connectDB.php");

if (!isset($pdo)) {
    die("Database connection not established.");
}

if (!isset($_SESSION['username']) || $_SESSION['username'] !== 'admin@jamoon') {
    header("Location: index.php");
    exit();
}

// Handle machine deletion
if (isset($_POST['action']) && $_POST['action'] === 'delete_machine') {
    header('Content-Type: application/json');
    try {
        $machineName = $_POST['machine_name'] ?? null;
        if (!$machineName) {
            echo json_encode(['success' => false, 'error' => 'Machine name required']);
            exit;
        }
        
        // Soft delete: update status to 'ไม่ใช้งาน' to hide from UI but keep in database
        $stmt = $pdo->prepare("UPDATE washing_machines SET status = 'ไม่ใช้งาน' WHERE machine_name = ?");
        $stmt->execute([$machineName]);
        
        echo json_encode(['success' => true, 'message' => 'Machine deleted successfully']);
        exit;
    } catch (Exception $e) {
        echo json_encode(['success' => false, 'error' => $e->getMessage()]);
        exit;
    }
}

// Handle AJAX request for filtered report data
if (isset($_POST['action']) && $_POST['action'] === 'get_filtered_data') {
    $timeFilter = $_POST['timeFilter'] ?? 'all';
    $userFilter = $_POST['userFilter'] ?? 'all';
    
    $whereConditions = ["w.status NOT IN ('ไม่ใช้งาน', '') AND w.status IS NOT NULL"];
    
    switch ($timeFilter) {
        case 'today':
            $whereConditions[] = "DATE(b.booking_date) = CURDATE()";
            break;
        case 'yesterday':
            $whereConditions[] = "DATE(b.booking_date) = DATE_SUB(CURDATE(), INTERVAL 1 DAY)";
            break;
        case 'this_week':
            $whereConditions[] = "YEARWEEK(b.booking_date, 1) = YEARWEEK(CURDATE(), 1)";
            break;
        case 'this_month':
            $whereConditions[] = "YEAR(b.booking_date) = YEAR(CURDATE()) AND MONTH(b.booking_date) = MONTH(CURDATE())";
            break;
        case 'this_year':
            $whereConditions[] = "YEAR(b.booking_date) = YEAR(CURDATE())";
            break;
    }
    
    if ($userFilter !== 'all') {
        $whereConditions[] = "b.username = " . $pdo->quote($userFilter);
    }
    
    $whereClause = "WHERE " . implode(" AND ", $whereConditions);
    
    $query = "
        SELECT 
            DATE(b.booking_date) as date,
            GROUP_CONCAT(DISTINCT w.machine_name ORDER BY w.machine_name) as machines_used,
            COUNT(DISTINCT b.booking_reference) as usage_count,
            SUM(CASE WHEN b.usage_status = 'เสร็จสิ้น' THEN mt.price_per_use ELSE 0 END) as revenue,
            b.username
        FROM bookings b
        JOIN washing_machines w ON b.machine_name = w.machine_name
        JOIN machine_types mt ON w.serial_number = mt.serial_number
        $whereClause
        GROUP BY DATE(b.booking_date), b.username
        ORDER BY date DESC
    ";
    
    $result = $pdo->query($query)->fetchAll(PDO::FETCH_ASSOC);
    
    $chartData = [];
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
            
            $userBookings[$username][$date] = ($userBookings[$username][$date] ?? 0) + $row['usage_count'];
            $userRevenue[$username][$date] = ($userRevenue[$username][$date] ?? 0) + $row['revenue'];
        }
        
        // Sort dates in ascending order for proper chart display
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
        
        $chartData = [
            'dates' => array_values($dates),
            'userBookings' => $userBookings,
            'userRevenue' => $userRevenue
        ];
    } else {
        $bookings = [];
        $revenue = [];
        
        foreach ($result as $row) {
            $dates[] = $row['date'];
            $bookings[] = $row['usage_count'];
            $revenue[] = $row['revenue'];
        }
        
        // Sort dates in ascending order for proper chart display
        $dateBookingsPairs = array_combine($dates, $bookings);
        $dateRevenuesPairs = array_combine($dates, $revenue);
        ksort($dateBookingsPairs);
        ksort($dateRevenuesPairs);
        
        $chartData = [
            'dates' => array_keys($dateBookingsPairs),
            'bookings' => array_values($dateBookingsPairs),
            'revenue' => array_values($dateRevenuesPairs)
        ];
    }
    
    header('Content-Type: application/json');
    echo json_encode($chartData);
    exit;
}

$allUsers = $pdo->query("SELECT DISTINCT username FROM users WHERE role = 'user' ORDER BY username")->fetchAll(PDO::FETCH_COLUMN);

$machineStats = $pdo->query("
    SELECT w.machine_name, w.status, w.machine_images, w.serial_number, mt.capacity, mt.price_per_use, mt.washing_time,
           COUNT(b.booking_reference) as total_bookings,
           SUM(CASE WHEN b.usage_status = 'เสร็จสิ้น' THEN mt.price_per_use ELSE 0 END) as total_revenue,
           COUNT(CASE WHEN DATE(b.booking_date) = CURDATE() THEN 1 END) as today_usage
    FROM washing_machines w
    JOIN machine_types mt ON w.serial_number = mt.serial_number
    LEFT JOIN bookings b ON w.machine_name = b.machine_name
    WHERE w.status != 'ไม่ใช้งาน'
    GROUP BY w.machine_name, w.status, mt.capacity, mt.price_per_use
    ORDER BY total_bookings DESC
")->fetchAll(PDO::FETCH_ASSOC);

$dailyUsageStats = $pdo->query("
    SELECT DATE(b.booking_date) as date, GROUP_CONCAT(DISTINCT w.machine_name ORDER BY w.machine_name) as machines_used,
           COUNT(DISTINCT b.booking_reference) as usage_count,
           SUM(CASE WHEN b.usage_status = 'เสร็จสิ้น' THEN mt.price_per_use ELSE 0 END) as revenue
    FROM bookings b
    JOIN washing_machines w ON b.machine_name = w.machine_name
    JOIN machine_types mt ON w.serial_number = mt.serial_number
    WHERE w.status != 'ไม่ใช้งาน'
    GROUP BY DATE(b.booking_date)
    ORDER BY date DESC
")->fetchAll(PDO::FETCH_ASSOC);

$monthlyRevenue = $pdo->query("
    SELECT w.machine_name, DATE_FORMAT(b.booking_date, '%Y-%m') as month, COUNT(*) as total_uses,
           SUM(CASE WHEN b.usage_status = 'เสร็จสิ้น' THEN mt.price_per_use ELSE 0 END) as revenue
    FROM washing_machines w
    LEFT JOIN bookings b ON w.machine_name = b.machine_name
    LEFT JOIN machine_types mt ON w.serial_number = mt.serial_number
    WHERE w.status != 'ไม่ใช้งาน' AND b.booking_date >= DATE_SUB(CURDATE(), INTERVAL 12 MONTH)
    GROUP BY w.machine_name, DATE_FORMAT(b.booking_date, '%Y-%m')
    ORDER BY month, w.machine_name
")->fetchAll(PDO::FETCH_ASSOC);

$userStats = $pdo->query("
    SELECT u.username, u.created_at, COUNT(b.booking_reference) as total_bookings,
           SUM(CASE WHEN b.usage_status = 'เสร็จสิ้น' THEN mt.price_per_use ELSE 0 END) as total_spent,
           (SELECT w2.machine_name FROM bookings b2 JOIN washing_machines w2 ON b2.machine_name = w2.machine_name
            WHERE b2.username = u.username AND w2.status != 'ไม่ใช้งาน' GROUP BY w2.machine_name ORDER BY COUNT(*) DESC LIMIT 1) as favorite_machine,
           MAX(b.booking_date) as last_booking_date
    FROM users u
    LEFT JOIN bookings b ON u.username = b.username
    LEFT JOIN washing_machines w ON b.machine_name = w.machine_name
    LEFT JOIN machine_types mt ON w.serial_number = mt.serial_number
    WHERE u.role = 'user'
    GROUP BY u.username, u.created_at
")->fetchAll(PDO::FETCH_ASSOC);

$overallStats = $pdo->query("
    SELECT COUNT(DISTINCT CASE WHEN u.role = 'user' THEN u.username END) as total_users,
           COUNT(b.booking_reference) as total_bookings,
           SUM(CASE WHEN b.usage_status = 'เสร็จสิ้น' THEN mt.price_per_use ELSE 0 END) as total_revenue,
           COUNT(CASE WHEN DATE(b.booking_date) = CURDATE() THEN 1 END) as today_bookings,
           SUM(CASE WHEN DATE(b.booking_date) = CURDATE() AND b.usage_status = 'เสร็จสิ้น' THEN mt.price_per_use ELSE 0 END) as today_revenue
    FROM users u
    LEFT JOIN bookings b ON u.username = b.username
    LEFT JOIN washing_machines w ON b.machine_name = w.machine_name
    LEFT JOIN machine_types mt ON w.serial_number = mt.serial_number
")->fetch(PDO::FETCH_ASSOC);

$chartLabels = [];
$bookingData = [];
$revenueData = [];

if (!empty($dailyUsageStats)) {
    $chartLabels = array_unique(array_column($dailyUsageStats, 'date'));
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

$username = $_SESSION['username'];
$stmt = $pdo->prepare("SELECT * FROM users WHERE username = ?");
$stmt->execute([$username]);
$user = $stmt->fetch();

$stmt = $pdo->prepare("
    UPDATE bookings b
    JOIN washing_machines w ON b.machine_name = w.machine_name
    SET b.usage_status = CASE
            WHEN b.usage_status = 'รอเริ่มทำงาน' AND TIMESTAMPDIFF(MINUTE, b.booking_date, NOW()) > 30 THEN 'ไม่เสร็จ'
            WHEN b.usage_status = 'กำลังทำงาน' AND b.end_time < NOW() THEN 'เสร็จสิ้น'
        END,
        w.status = 'ว่าง'
    WHERE b.usage_status IN ('รอเริ่มทำงาน', 'กำลังทำงาน')
    AND ((b.usage_status = 'รอเริ่มทำงาน' AND TIMESTAMPDIFF(MINUTE, b.booking_date, NOW()) > 30)
         OR (b.usage_status = 'กำลังทำงาน' AND b.end_time < NOW()))
");
$stmt->execute();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin - Jamoon Laundry</title>
    <link rel="icon" href="logo.png">
    <link rel="stylesheet" href="style3.css">
    <link rel="stylesheet" href="admin_styles.css">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
</head>
<body>
    <div class="admin-details">
        <header class="header">
            <div class="logo"><img src="logo.png" alt="Jamoon Laundry"></div>
            <nav class="nav-menu">
                <a href="dashboard.php">Home</a>
                <a href="#machines">Machines</a>
                <a href="#users">Users</a>
                <a href="#reports">Reports</a>
            </nav>
            <div class="profile-section">
                <div class="profile-image" onclick="window.location.href='profile.php'">
                    <img src="<?php echo $user['profile_picture'] ? 'assets/images/profiles/' . $user['profile_picture'] : 'user.png'; ?>" alt="Profile">
                </div>
                <div class="profile-info">
                    <span class="username"><?php echo $_SESSION['username']; ?></span>
                    <a href="index.php?logout=true" class="logout-link">Logout</a>
                </div>
            </div>
        </header>

        <section id="machines" class="detail-section">
            <h2>Machine Statistics</h2>
            <div class="stats-grid">
                <?php foreach ($machineStats as $machine): ?>
                <?php if ($machine['status'] !== 'ไม่ใช้งาน'): ?>
                <div class="stat-card">
                    <img src="<?php echo $machine['machine_images']; ?>" alt="<?php echo $machine['machine_name']; ?>" class="machine-image">
                    <h3><?php echo $machine['machine_name']; ?></h3>
                    <div class="card-details">
                        <p><span>Capacity</span> <strong><?php echo $machine['capacity']; ?> kg</strong></p>
                        <p><span>Price</span> <strong>฿<?php echo $machine['price_per_use']; ?></strong></p>
                        <p><span>Washing Time</span> <strong><?php echo $machine['washing_time']; ?> min</strong></p>
                        <p><span>Total Bookings</span> <strong><?php echo $machine['total_bookings']; ?></strong></p>
                        <p><span>Revenue</span> <strong>฿<?php echo number_format($machine['total_revenue']); ?></strong></p>
                        <p><span>Today's Usage</span> <strong><?php echo $machine['today_usage']; ?></strong></p>
                    </div>
                    <div class="card-actions">
                        <button onclick="deleteMachine('<?php echo htmlspecialchars($machine['machine_name'], ENT_QUOTES); ?>')" class="delete-btn">Delete Machine</button>
                    </div>
                </div>
                <?php endif; ?>
                <?php endforeach; ?>
            </div>
        </section>

        <section id="users" class="detail-section">
            <h2>User Management</h2>
            <div class="user-filters">
                <input type="text" id="userSearch" placeholder="Search users...">
                <select id="sortBy">
                    <option value="bookings">Sort by Bookings</option>
                    <option value="spent">Sort by Spent</option>
                    <option value="date">Sort by Join Date</option>
                </select>
            </div>
            <div class="user-table">
                <table>
                    <thead>
                        <tr>
                            <th>Username</th>
                            <th>Join Date</th>
                            <th>Total Bookings</th>
                            <th>Total Spent</th>
                            <th>Favorite Machine</th>
                            <th>Last Booking</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($userStats as $userStat): ?>
                        <tr>
                            <td><?php echo $userStat['username']; ?></td>
                            <td><?php echo date('Y-m-d', strtotime($userStat['created_at'])); ?></td>
                            <td><?php echo $userStat['total_bookings']; ?></td>
                            <td>฿<?php echo number_format($userStat['total_spent']); ?></td>
                            <td><?php echo $userStat['favorite_machine']; ?></td>
                            <td><?php echo $userStat['last_booking_date'] ? date('Y-m-d', strtotime($userStat['last_booking_date'])) : 'Never'; ?></td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
            <div class="chart-container">
                <canvas id="userActivityChart"></canvas>
            </div>
        </section>

        <section id="reports" class="detail-section">
            <h2>Overall Reports</h2>
            <div class="report-summary">
                <div class="summary-card">
                    <h3>Total Users</h3>
                    <p><?php echo $overallStats['total_users']; ?></p>
                </div>
                <div class="summary-card">
                    <h3>Total Revenue</h3>
                    <p>฿<?php echo number_format($overallStats['total_revenue']); ?></p>
                </div>
                <div class="summary-card">
                    <h3>Total Bookings</h3>
                    <p><?php echo $overallStats['total_bookings']; ?></p>
                </div>
                <div class="summary-card">
                    <h3>Today's Bookings</h3>
                    <p><?php echo $overallStats['today_bookings']; ?></p>
                </div>
            </div>
            
            <div class="report-filters">
                <div class="filter-group">
                    <label for="timeFilter">Time Period:</label>
                    <select id="timeFilter">
                        <option value="all">All Time</option>
                        <option value="today">Today</option>
                        <option value="yesterday">Yesterday</option>
                        <option value="this_week">This Week</option>
                        <option value="this_month">This Month</option>
                        <option value="this_year">This Year</option>
                    </select>
                </div>
                <div class="filter-group">
                    <label for="userFilter">User:</label>
                    <select id="userFilter">
                        <option value="all">All Users</option>
                        <?php foreach ($allUsers as $userName): ?>
                        <option value="<?php echo htmlspecialchars($userName); ?>"><?php echo htmlspecialchars($userName); ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <button id="applyFilters" class="apply-filters-btn">Apply Filters</button>
                <button id="resetFilters" class="reset-filters-btn">Reset</button>
            </div>
            
            <div class="detailed-reports">
                <div class="chart-row">
                    <div class="chart-container">
                        <h3>Daily Booking Count</h3>
                        <div id="bookingChartLoader" class="chart-loader" style="display:none;">Loading...</div>
                        <canvas id="bookingChart"></canvas>
                    </div>
                    <div class="chart-container">
                        <h3>Daily Revenue (฿)</h3>
                        <div id="revenueChartLoader" class="chart-loader" style="display:none;">Loading...</div>
                        <canvas id="dailyRevenueChart"></canvas>
                    </div>
                </div>
                
                <div class="monthly-summary">
                    <h3>Monthly Summary</h3>
                    <table>
                        <thead>
                            <tr>
                                <th>Month</th>
                                <th>Total Bookings</th>
                                <th>Total Revenue</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php 
                            $monthSummary = [];
                            foreach ($monthlyRevenue as $revenue) {
                                if (!isset($monthSummary[$revenue['month']])) {
                                    $monthSummary[$revenue['month']] = ['total_uses' => 0, 'revenue' => 0];
                                }
                                $monthSummary[$revenue['month']]['total_uses'] += $revenue['total_uses'];
                                $monthSummary[$revenue['month']]['revenue'] += $revenue['revenue'];
                            }
                            foreach ($monthSummary as $month => $stats): ?>
                            <tr>
                                <td><?php echo $month; ?></td>
                                <td><?php echo $stats['total_uses']; ?></td>
                                <td>฿<?php echo number_format($stats['revenue']); ?></td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>

                <div class="usage-table">
                    <h3>Detailed Usage Report</h3>
                    <div class="table-responsive">
                        <table>
                            <thead>
                                <tr>
                                    <th>Date</th>
                                    <th>Machines Used</th>
                                    <th>Total Bookings</th>
                                    <th>Total Revenue</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (empty($dailyUsageStats)): ?>
                                    <tr><td colspan="4">No bookings found</td></tr>
                                <?php else: ?>
                                    <?php foreach ($dailyUsageStats as $stat): ?>
                                    <tr>
                                        <td><?php echo $stat['date']; ?></td>
                                        <td><?php echo $stat['machines_used']; ?></td>
                                        <td><?php echo $stat['usage_count']; ?></td>
                                        <td>฿<?php echo number_format($stat['revenue']); ?></td>
                                    </tr>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </section>
    </div>

    <script>
        // Pass PHP data to JavaScript
        window.adminData = {
            userStats: <?php echo json_encode($userStats); ?>,
            chartLabels: <?php echo json_encode($chartLabels); ?>,
            bookingData: <?php echo json_encode($bookingData); ?>,
            revenueData: <?php echo json_encode($revenueData); ?>
        };
    </script>
    <script src="admin_scripts.js"></script>
</body>
</html>