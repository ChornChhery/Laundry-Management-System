<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>History - Jamoon Laundry</title>
    <link rel="stylesheet" href="https://fonts.googleapis.com/icon?family=Material+Icons">
    <link rel="icon" href="assets/images/logo.png">
</head>
<body class="page-history">
    <header class="header">
        <div class="logo">
            <img src="assets/images/logo.png" alt="Jamoon Laundry">
        </div>
        <nav class="nav-menu" id="primary-nav" aria-label="Primary">
            <a href="dashboard.php">Home</a>
            <a href="service_booking.php">Book pickup</a>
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
            <span class="eyebrow">Your account</span>
            <h1>Laundry history</h1>
            <p>Every self-service wash and pickup order in one place.</p>
        </div>

        <?php if (empty($items)): ?>
            <div class="no-bookings">
                <div class="empty-state-icon" aria-hidden="true"></div>
                <h2>No laundry history yet</h2>
                <p>Book a machine or schedule a pickup and your orders will appear here.</p>
                <div class="history-empty-actions">
                    <a href="service_booking.php" class="cta-button">Schedule pickup</a>
                    <a href="dashboard.php" class="return-button">Find a machine</a>
                </div>
            </div>
        <?php else: ?>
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
                        <option value="machine">Service</option>
                    </select>
                </div>
            </div>

            <div class="booking-grid">
                <?php foreach ($items as $item): ?>
                    <?php
                    $cardStatus = $item['filter_status'] ?? $item['status'];
                    ?>
                    <div class="booking-card <?php echo $item['type'] === 'service' ? 'service-order-card' : 'self-service-card'; ?>"
                         data-status="<?php echo e($cardStatus); ?>"
                         data-machine-status="">
                        <?php if (!empty($item['image'])): ?>
                            <img src="<?php echo e($item['image']); ?>" alt="<?php echo e($item['title']); ?>" class="booking-image">
                        <?php else: ?>
                            <div class="booking-image service-order-image" aria-hidden="true">
                                <span class="material-icons"><?php echo e($item['icon'] ?: 'local_laundry_service'); ?></span>
                            </div>
                        <?php endif; ?>
                        <div class="booking-details">
                            <div class="booking-reference">Ref: <?php echo e($item['reference']); ?></div>
                            <div class="booking-status <?php echo e($item['status_class']); ?>">
                                <?php echo e($item['status_label']); ?>
                            </div>
                            <h3><?php echo e($item['title']); ?></h3>
                            <div class="booking-info">
                                <div class="booking-date" data-booking-time="<?php echo e($item['sort_date']); ?>">
                                    Date: <?php echo e($item['date_label']); ?>
                                </div>
                                <?php foreach ($item['details'] as $detail): ?>
                                    <p><?php echo e($detail['label']); ?>: <?php echo e($detail['value']); ?></p>
                                <?php endforeach; ?>
                            </div>
                            <div class="booking-card-foot">
                                <span class="booking-type"><?php echo e($item['type_label']); ?></span>
                                <a class="booking-link" href="<?php echo e($item['link']); ?>">
                                    <?php echo e($item['link_label']); ?>
                                    <span class="material-icons" aria-hidden="true">arrow_forward</span>
                                </a>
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
