<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin - Jamoon Laundry</title>
    <link rel="icon" href="assets/images/logo.png">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
</head>
<body class="page-admin">
    <div class="admin-details">
        <header class="header">
            <div class="logo"><img src="assets/images/logo.png" alt="Jamoon Laundry"></div>
            <nav class="nav-menu" id="primary-nav" aria-label="Primary">
                <a href="dashboard.php">Home</a>
                <a href="admin.php#machines">Machines</a>
                <a href="admin_users.php">Users</a>
                <a href="admin.php#orders">Orders</a>
                <a href="admin.php#reports">Reports</a>
            </nav>
            <div class="profile-section">
                <a class="profile-image" href="profile.php" aria-label="Open profile">
                    <img src="<?php echo e($user['profile_picture'] ? 'assets/images/profiles/' . $user['profile_picture'] : 'assets/images/user.png'); ?>" alt="Profile">
                </a>
                <div class="profile-info">
                    <span class="username"><?php echo e($_SESSION['username']); ?></span>
                    <a href="index.php?logout=true" class="logout-link">Logout</a>
                </div>
            </div>
            <button class="nav-toggle" type="button" aria-expanded="false" aria-controls="primary-nav" aria-label="Open navigation menu">
                <span class="nav-toggle-icon" aria-hidden="true"></span>
            </button>
        </header>

        <div class="admin-heading">
            <h1>Operations</h1>
            <p>Monitor service orders, machines, users and usage.</p>
        </div>

        <section id="orders" class="detail-section admin-order-overview">
            <div class="admin-overview-head">
                <div>
                    <span class="eyebrow">Live queue</span>
                    <h2>Service orders</h2>
                    <p><?php echo (int) $serviceOrderSummary['total_orders']; ?> orders in the system.</p>
                </div>
                <a class="admin-button" href="admin_orders.php">Open order queue</a>
            </div>

            <div class="admin-overview-grid">
                <article class="admin-kpi-card admin-kpi-card--accent">
                    <span class="admin-kpi-label">Active orders</span>
                    <strong><?php echo (int) $serviceOrderSummary['active_orders']; ?></strong>
                    <small><?php echo (int) $serviceOrderSummary['unpaid_active_orders']; ?> awaiting payment</small>
                </article>
                <article class="admin-kpi-card">
                    <span class="admin-kpi-label">Today's handovers</span>
                    <strong><?php echo (int) $serviceOrderSummary['today_orders']; ?></strong>
                    <small>Scheduled for today</small>
                </article>
                <article class="admin-kpi-card">
                    <span class="admin-kpi-label">Delivered</span>
                    <strong><?php echo (int) $serviceOrderSummary['delivered_orders']; ?></strong>
                    <small><?php echo (int) $serviceOrderSummary['cancelled_orders']; ?> cancelled</small>
                </article>
                <article class="admin-kpi-card">
                    <span class="admin-kpi-label">Estimated revenue</span>
                    <strong>THB <?php echo number_format((float) $serviceOrderSummary['estimated_revenue']); ?></strong>
                    <small>Across non-cancelled orders</small>
                </article>
            </div>

            <div class="admin-recent-orders">
                <div class="admin-overview-head admin-overview-head--compact">
                    <h3>Recent service orders</h3>
                    <a href="admin_orders.php?filter=all">View all</a>
                </div>
                <div class="table-responsive">
                    <table>
                        <thead>
                            <tr>
                                <th>Reference</th>
                                <th>Customer</th>
                                <th>Service</th>
                                <th>Handover</th>
                                <th>Scheduled</th>
                                <th>Status</th>
                                <th>Total</th>
                                <th></th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($recentServiceOrders)): ?>
                                <tr><td colspan="8" class="admin-table-empty">No service orders yet.</td></tr>
                            <?php else: ?>
                                <?php foreach ($recentServiceOrders as $order): ?>
                                    <?php
                                    $isCancelled = $order['order_status'] === 'Cancelled';
                                    $isClosed = in_array($order['order_status'], ['Delivered', 'Cancelled'], true);
                                    $statusClass = $isCancelled ? 'is-cancelled' : ($isClosed ? 'is-closed' : 'is-open');
                                    ?>
                                    <tr>
                                        <td><span class="order-reference"><?php echo e($order['order_reference']); ?></span></td>
                                        <td><?php echo e($order['username']); ?></td>
                                        <td><?php echo e($order['service_name']); ?></td>
                                        <td><?php echo $order['fulfillment_type'] === 'pickup_delivery' ? 'Pickup & delivery' : 'Drop off'; ?></td>
                                        <td><?php echo date('M j, g:i A', strtotime((string) $order['scheduled_at'])); ?></td>
                                        <td><span class="order-status <?php echo $statusClass; ?>"><?php echo e($order['status_label']); ?></span></td>
                                        <td>THB <?php echo number_format((float) $order['price_estimate']); ?></td>
                                        <td><a class="admin-table-link" href="admin_orders.php?filter=all#order-<?php echo rawurlencode((string) $order['order_reference']); ?>">Open</a></td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </section>

        <section id="machines" class="detail-section">
            <h2>Machine statistics</h2>
            <div class="stats-grid">
                <?php foreach ($machineStats as $machine): ?>
                <?php if ($machine['status'] !== 'Out of service'): ?>
                <div class="stat-card">
                    <img src="<?php echo e($machine['machine_images']); ?>" alt="<?php echo e($machine['machine_name']); ?>" class="machine-image">
                    <h3><?php echo e($machine['machine_name']); ?></h3>
                    <div class="card-details">
                        <p><span>Capacity</span> <strong><?php echo e($machine['capacity']); ?> kg</strong></p>
                        <p><span>Price</span> <strong>THB <?php echo e($machine['price_per_use']); ?></strong></p>
                        <p><span>Washing time</span> <strong><?php echo e($machine['washing_time']); ?> min</strong></p>
                        <p><span>Total bookings</span> <strong><?php echo $machine['total_bookings']; ?></strong></p>
                        <p><span>Revenue</span> <strong>THB <?php echo number_format((float) ($machine['total_revenue'] ?? 0)); ?></strong></p>
                        <p><span>Today's usage</span> <strong><?php echo $machine['today_usage']; ?></strong></p>
                    </div>
                    <div class="card-actions">
                        <button onclick="deleteMachine('<?php echo e($machine['machine_name']); ?>')" class="delete-btn">Delete machine</button>
                    </div>
                </div>
                <?php endif; ?>
                <?php endforeach; ?>
            </div>
        </section>

        <section id="users" class="detail-section">
            <h2>User management</h2>
            <div class="user-filters">
                <input type="text" id="userSearch" placeholder="Search users...">
                <select id="sortBy">
                    <option value="bookings">Sort by Bookings</option>
                    <option value="spent">Sort by Spent</option>
                    <option value="date">Sort by Join Date</option>
                </select>
            </div>
            <div class="user-table" role="region" aria-label="User management table" tabindex="0">
                <table>
                    <thead>
                        <tr>
                            <th>Username</th>
                            <th>Join date</th>
                            <th>Total bookings</th>
                            <th>Total spent</th>
                            <th>Favorite machine</th>
                            <th>Last booking</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($userStats as $userStat): ?>
                        <tr>
                            <td><?php echo e($userStat['username']); ?></td>
                            <td><?php echo date('Y-m-d', strtotime($userStat['created_at'])); ?></td>
                            <td><?php echo $userStat['total_bookings']; ?></td>
                            <td>THB <?php echo number_format((float) ($userStat['total_spent'] ?? 0)); ?></td>
                            <td><?php echo e($userStat['favorite_machine']); ?></td>
                            <td><?php echo $userStat['last_booking_date'] ? date('Y-m-d', strtotime($userStat['last_booking_date'])) : 'Never'; ?></td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
            <div class="chart-container">
                <h3>User booking activity</h3>
                <canvas id="userActivityChart" role="img" aria-label="Bar chart of bookings per user"></canvas>
            </div>
        </section>

        <section id="reports" class="detail-section">
            <h2>Overall reports</h2>
            <div class="report-summary">
                <div class="summary-card">
                    <h3>Total users</h3>
                    <p><?php echo $overallStats['total_users']; ?></p>
                </div>
                <div class="summary-card">
                    <h3>Total revenue</h3>
                    <p>THB <?php echo number_format((float) ($overallStats['total_revenue'] ?? 0)); ?></p>
                </div>
                <div class="summary-card">
                    <h3>Total bookings</h3>
                    <p><?php echo $overallStats['total_bookings']; ?></p>
                </div>
                <div class="summary-card">
                    <h3>Today's bookings</h3>
                    <p><?php echo $overallStats['today_bookings']; ?></p>
                </div>
            </div>

            <div class="report-filters">
                <div class="filter-group">
                    <label for="timeFilter">Time period</label>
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
                    <label for="userFilter">User</label>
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
                        <h3>Daily booking count</h3>
                        <div id="bookingChartLoader" class="chart-loader" style="display:none;">Loading...</div>
                        <canvas id="bookingChart" role="img" aria-label="Bar chart of daily booking counts"></canvas>
                    </div>
                    <div class="chart-container">
                        <h3>Daily revenue (THB)</h3>
                        <div id="revenueChartLoader" class="chart-loader" style="display:none;">Loading...</div>
                        <canvas id="dailyRevenueChart" role="img" aria-label="Line chart of daily revenue"></canvas>
                    </div>
                </div>

                <div class="monthly-summary" role="region" aria-label="Monthly summary table" tabindex="0">
                    <h3>Monthly summary</h3>
                    <table>
                        <thead>
                            <tr>
                                <th>Month</th>
                                <th>Total bookings</th>
                                <th>Total revenue</th>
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
                                <td>THB <?php echo number_format((float) ($stats['revenue'] ?? 0)); ?></td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>

                <div class="usage-table" role="region" aria-label="Detailed usage table" tabindex="0">
                    <h3>Detailed usage report</h3>
                    <div class="table-responsive">
                        <table>
                            <thead>
                                <tr>
                                    <th>Date</th>
                                    <th>Machines used</th>
                                    <th>Total bookings</th>
                                    <th>Total revenue</th>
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
                                        <td>THB <?php echo number_format((float) ($stat['revenue'] ?? 0)); ?></td>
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