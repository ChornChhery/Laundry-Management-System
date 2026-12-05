<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin - Jamoon Laundry</title>
    <link rel="icon" href="assets/images/logo.png">
    <link rel="stylesheet" href="assets/css/style3.css">
    <link rel="stylesheet" href="assets/css/admin_styles.css">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
</head>
<body>
    <div class="admin-details">
        <header class="header">
            <div class="logo"><img src="assets/images/logo.png" alt="Jamoon Laundry"></div>
            <nav class="nav-menu">
                <a href="dashboard.php">Home</a>
                <a href="#machines">Machines</a>
                <a href="#users">Users</a>
                <a href="#reports">Reports</a>
            </nav>
            <div class="profile-section">
                <div class="profile-image" onclick="window.location.href='profile.php'">
                    <img src="<?php echo e($user['profile_picture'] ? 'assets/images/profiles/' . $user['profile_picture'] : 'assets/images/user.png'); ?>" alt="Profile">
                </div>
                <div class="profile-info">
                    <span class="username"><?php echo e($_SESSION['username']); ?></span>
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
                    <img src="<?php echo e($machine['machine_images']); ?>" alt="<?php echo e($machine['machine_name']); ?>" class="machine-image">
                    <h3><?php echo e($machine['machine_name']); ?></h3>
                    <div class="card-details">
                        <p><span>Capacity</span> <strong><?php echo e($machine['capacity']); ?> kg</strong></p>
                        <p><span>Price</span> <strong>฿<?php echo e($machine['price_per_use']); ?></strong></p>
                        <p><span>Washing Time</span> <strong><?php echo e($machine['washing_time']); ?> min</strong></p>
                        <p><span>Total Bookings</span> <strong><?php echo $machine['total_bookings']; ?></strong></p>
                        <p><span>Revenue</span> <strong>฿<?php echo number_format($machine['total_revenue']); ?></strong></p>
                        <p><span>Today's Usage</span> <strong><?php echo $machine['today_usage']; ?></strong></p>
                    </div>
                    <div class="card-actions">
                        <button onclick="deleteMachine('<?php echo e($machine['machine_name']); ?>')" class="delete-btn">Delete Machine</button>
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
                            <td><?php echo e($userStat['username']); ?></td>
                            <td><?php echo date('Y-m-d', strtotime($userStat['created_at'])); ?></td>
                            <td><?php echo $userStat['total_bookings']; ?></td>
                            <td>฿<?php echo number_format($userStat['total_spent']); ?></td>
                            <td><?php echo e($userStat['favorite_machine']); ?></td>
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
                        <option value="<?php echo e($userName); ?>"><?php echo e($userName); ?></option>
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
        
        window.adminData = {
            userStats: <?php echo json_encode($userStats, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT); ?>,
            chartLabels: <?php echo json_encode($chartLabels, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT); ?>,
            bookingData: <?php echo json_encode($bookingData, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT); ?>,
            revenueData: <?php echo json_encode($revenueData, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT); ?>
        };
    </script>
    <script src="assets/js/admin_scripts.js"></script>
</body>
</html>