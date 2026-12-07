<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>History - Jamoon Laundry</title>
    <link rel="icon" href="assets/images/logo.png">
</head>
<body class="page-history">
    <header class="header">
        <div class="logo">
            <img src="assets/images/logo.png" alt="Jamoon Laundry">
        </div>
        <nav class="nav-menu" id="primary-nav" aria-label="Primary">
            <a href="dashboard.php">Home</a>
            <a href="about.php">About us</a>
            <a href="about.php#contact">Contact us</a>
            <a href="history.php" aria-current="page">History</a>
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

    <div class="history-container">
        <div class="page-heading">
            <h1>Booking history</h1>
            <p>Review your past and current laundry bookings.</p>
        </div>

        <div class="controls-container">
            <div class="filter-buttons">
                <button class="filter-button active" data-filter="all">All</button>
                <button class="filter-button" data-filter="completed">Completed</button>
                <button class="filter-button" data-filter="pending">Pending</button>
                <button class="filter-button" data-filter="cancelled">Cancelled</button>
            </div>
            <div class="sorting-controls">
                <label for="sort-select">Sort by:</label>
                <select id="sort-select" onchange="sortBookings(this.value)">
                    <option value="desc">Date: Newest First</option>
                    <option value="asc">Date: Oldest First</option>
                    <option value="status">Status</option>
                    <option value="machine">Machine Name</option>
                </select>
            </div>
        </div>

        <?php if (empty($bookings)): ?>
            <div class="no-bookings">
                <div class="empty-state-icon" aria-hidden="true"></div>
                <h2>No booking history yet</h2>
                <p>Looks like you haven't made any laundry bookings yet.</p>
                <a href="dashboard.php" class="cta-button">Find a machine</a>
            </div>
        <?php else: ?>
            <div class="booking-grid">
                <?php foreach ($bookings as $booking): ?>
                    <?php
                    $statusClass = [
                        'Completed' => 'status-completed',
                        'Waiting' => 'status-pending',
                        'In progress' => 'status-working',
                        'Incomplete' => 'status-incomplete',
                    ][$booking['usage_status']] ?? 'status-muted';
                    ?>
                    <div class="booking-card" 
                        data-status="<?php echo e($booking['usage_status']); ?>" 
                        data-machine-status="<?php echo e($booking['machine_status']); ?>">
                        <img src="<?php echo e($booking['machine_images']); ?>" alt="Machine" class="booking-image">
                        <div class="booking-details">
                            <div class="booking-reference">
                                Ref: <?php echo e($booking['booking_reference']); ?>
                            </div>
                            <div class="booking-status <?php echo $statusClass; ?>">
                                <?php echo ucfirst($booking['usage_status']); ?>
                            </div>
                            <h3><?php echo e($booking['machine_name']); ?></h3>
                            <div class="booking-info">
                                <div class="booking-date" data-booking-time="<?php echo $booking['booking_date']; ?>">
                                    Date: <?php echo date('F j, Y, g:i a', strtotime($booking['booking_date'])); ?>
                                </div>
                                <p>Capacity: <?php echo $booking['capacity']; ?> kg</p>
                                <p>Price: <?php echo $booking['price_per_use']; ?> THB</p>
                                <p>Duration: <?php echo $booking['washing_time']; ?> minutes</p>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>

<script src="assets/js/history-inline-1.js"></script>
</body>
</html>