<?php
$formatDate = static function (?string $value, string $format = 'D, M j · g:i A'): string {
    return $value ? date($format, strtotime($value)) : '—';
};

$active = false;
$historyByStatus = [];
$currentStatus = '';

if ($order !== null) {
    $currentStatus = (string) $order['order_status'];
    $active = !in_array($currentStatus, ['Delivered', 'Cancelled'], true);

    foreach ($order['history'] as $entry) {
        if (!isset($historyByStatus[$entry['status']])) {
            $historyByStatus[$entry['status']] = $entry;
        }
    }

    $statusTone = match ($currentStatus) {
        'Delivered' => 'is-complete',
        'Cancelled' => 'is-cancelled',
        default => 'is-active',
    };
}

$bookingStatusLabel = null;
$bookingStatusClass = 'status-muted';
$bookingActive = false;

if ($booking !== null) {
    $bookingStatus = (string) $booking['usage_status'];
    $bookingStatusLabel = [
        'Waiting'     => 'Reserved',
        'In progress' => 'Washing in progress',
        'Completed'   => 'Completed',
        'Incomplete'  => 'Reservation expired',
    ][$bookingStatus] ?? $bookingStatus;
    $bookingStatusClass = [
        'Waiting'     => 'status-pending',
        'In progress' => 'status-working',
        'Completed'   => 'status-completed',
        'Incomplete'  => 'status-incomplete',
    ][$bookingStatus] ?? 'status-muted';
    $bookingActive = in_array($bookingStatus, ['Waiting', 'In progress'], true);
    $active = $bookingActive;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Track Order - Jamoon Laundry</title>
    <link rel="stylesheet" href="https://fonts.googleapis.com/icon?family=Material+Icons">
    <link rel="icon" href="assets/images/logo.png">
</head>
<body class="page-track">
    <header class="header">
        <div class="logo">
            <img src="assets/images/logo.png" alt="Jamoon Laundry">
        </div>
        <nav class="nav-menu" id="primary-nav" aria-label="Primary">
            <a href="dashboard.php">Home</a>
            <a href="service_booking.php">Book pickup</a>
            <a href="about.php">About us</a>
            <a href="about.php#contact">Contact us</a>
            <a href="history.php">History</a>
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

    <main class="track-container">
        <div class="page-topbar">
            <a class="back-link" href="dashboard.php">Back to home</a>
        </div>

        <?php if ($success): ?>
            <div class="form-alert success-alert" role="status"><?php echo e($success); ?></div>
        <?php endif; ?>

        <?php if ($flashError): ?>
            <div class="form-alert" role="alert"><?php echo e($flashError); ?></div>
        <?php endif; ?>

        <?php if ($error): ?>
            <section class="track-empty">
                <span class="material-icons" aria-hidden="true">receipt_long</span>
                <h1>Order not found</h1>
                <p><?php echo e($error); ?></p>
                <div class="track-empty-actions">
                    <a class="cta-button" href="dashboard.php">Back to home</a>
                    <a class="cancel-button" href="history.php">View history</a>
                </div>
            </section>
        <?php elseif ($order !== null): ?>
            <section class="track-hero">
                <div class="track-hero-main">
                    <span class="eyebrow">Live order tracking</span>
                    <h1><?php echo e($serviceName); ?></h1>
                    <p class="track-reference"><?php echo e($order['order_reference']); ?></p>
                    <span class="track-status-pill <?php echo e($statusTone); ?>"><?php echo e($statusLabel); ?></span>
                </div>
                <div class="track-hero-side">
                    <?php if ($currentStatus === 'Cancelled'): ?>
                        <span class="track-side-label">Order status</span>
                        <strong>Cancelled</strong>
                        <p>This order is no longer active. You can schedule a new pickup whenever you are ready.</p>
                    <?php else: ?>
                        <span class="track-side-label"><?php echo $currentStatus === 'Delivered' ? 'Order status' : 'Estimated ready'; ?></span>
                        <strong><?php echo $currentStatus === 'Delivered' ? e((string) $statusLabel) : e($formatDate($estimatedReady?->format('Y-m-d H:i:s'))); ?></strong>
                        <p><?php echo $active ? 'We refresh this page automatically as your order moves.' : 'This order is complete. Thank you for choosing Jamoon.'; ?></p>
                    <?php endif; ?>
                </div>
            </section>

            <div class="track-layout">
                <section class="track-panel">
                    <div class="track-panel-heading">
                        <div>
                            <span class="eyebrow">Progress</span>
                            <h2>Where your laundry is</h2>
                        </div>
                        <?php if ($active): ?>
                            <span class="live-status"><span class="live-dot" aria-hidden="true"></span> Live updates</span>
                        <?php endif; ?>
                    </div>

                    <?php if ($currentStatus === 'Cancelled'): ?>
                        <div class="track-cancelled">
                            <span class="material-icons" aria-hidden="true">cancel</span>
                            <div>
                                <strong>This order was cancelled.</strong>
                                <p>No further action is needed. You can schedule a new pickup whenever you are ready.</p>
                            </div>
                        </div>
                    <?php endif; ?>

                    <ol class="track-timeline">
                        <?php foreach ($timeline as $step): ?>
                            <?php
                            $done = isset($historyByStatus[$step['status']]);
                            $isCurrent = $step['status'] === $currentStatus;
                            $time = $historyByStatus[$step['status']]['created_at'] ?? null;
                            ?>
                            <li class="<?php echo $done ? 'is-done' : ''; ?> <?php echo $isCurrent ? 'is-current' : ''; ?>">
                                <span class="track-step-marker" aria-hidden="true">
                                    <?php if ($done): ?>
                                        <span class="material-icons">check</span>
                                    <?php else: ?>
                                        <span class="track-step-dot"></span>
                                    <?php endif; ?>
                                </span>
                                <div class="track-step-body">
                                    <strong><?php echo e($step['label']); ?></strong>
                                    <span><?php echo $done ? e($formatDate($time, 'D, M j · g:i A')) : 'Waiting for the next update'; ?></span>
                                </div>
                            </li>
                        <?php endforeach; ?>
                    </ol>
                </section>

                <aside class="track-sidebar">
                    <section class="track-panel">
                        <div class="track-panel-heading">
                            <div>
                                <span class="eyebrow">Order details</span>
                                <h2>What you booked</h2>
                            </div>
                        </div>

                        <dl class="track-facts">
                            <div><dt>Service</dt><dd><?php echo e($serviceName); ?></dd></div>
                            <div><dt>Weight</dt><dd><?php echo e($order['quantity_kg']); ?> kg</dd></div>
                            <div><dt>Handover</dt><dd><?php echo $order['fulfillment_type'] === 'pickup_delivery' ? 'Pickup & delivery' : 'Drop off at store'; ?></dd></div>
                            <div><dt>Scheduled</dt><dd><?php echo e($formatDate($order['scheduled_at'])); ?></dd></div>
                            <div><dt>Estimated total</dt><dd><?php echo number_format((float) $order['price_estimate'], 2); ?> THB</dd></div>
                            <div><dt>Payment</dt><dd><?php echo e(ucfirst((string) $order['payment_status'])); ?></dd></div>
                        </dl>

                        <?php if ($order['fulfillment_type'] === 'pickup_delivery'): ?>
                            <div class="track-address">
                                <span class="material-icons" aria-hidden="true">location_on</span>
                                <div>
                                    <strong>Pickup</strong>
                                    <p><?php echo nl2br(e((string) $order['pickup_address'])); ?></p>
                                    <?php if (!empty($order['delivery_address']) && $order['delivery_address'] !== $order['pickup_address']): ?>
                                        <strong>Delivery</strong>
                                        <p><?php echo nl2br(e((string) $order['delivery_address'])); ?></p>
                                    <?php endif; ?>
                                </div>
                            </div>
                        <?php endif; ?>

                        <?php if (!empty($order['notes'])): ?>
                            <div class="track-note">
                                <span class="material-icons" aria-hidden="true">sticky_note_2</span>
                                <div>
                                    <strong>Special instructions</strong>
                                    <p><?php echo nl2br(e((string) $order['notes'])); ?></p>
                                </div>
                            </div>
                        <?php endif; ?>

                        <div class="track-actions">
                            <a class="return-button" href="history.php">View all orders</a>
                            <a class="return-button" href="about.php#contact">Contact support</a>
                        </div>

                        <?php if ($canCancel): ?>
                            <form method="POST" action="track.php?type=service&reference=<?php echo rawurlencode((string) $order['order_reference']); ?>" class="track-cancel-form" onsubmit="return confirm('Cancel this order?');">
                                <?php echo \App\Core\Csrf::field(); ?>
                                <input type="hidden" name="action" value="cancel_order">
                                <input type="hidden" name="reference" value="<?php echo e($order['order_reference']); ?>">
                                <button type="submit" class="cancel-button">Cancel order</button>
                            </form>
                        <?php endif; ?>
                    </section>
                </aside>
            </div>
        <?php elseif ($booking !== null): ?>
            <section class="track-hero">
                <div class="track-hero-main">
                    <span class="eyebrow">Self-service booking</span>
                    <h1><?php echo e($booking['machine_name']); ?></h1>
                    <p class="track-reference"><?php echo e($booking['booking_reference']); ?></p>
                    <span class="track-status-pill <?php echo e($bookingStatusClass); ?>"><?php echo e($bookingStatusLabel); ?></span>
                </div>
                <div class="track-hero-side">
                    <span class="track-side-label">Booked for</span>
                    <strong><?php echo e($formatDate($booking['booking_date'])); ?></strong>
                    <p><?php echo $bookingActive ? 'Live machine status is available on the machine page.' : 'This booking is no longer active.'; ?></p>
                </div>
            </section>

            <div class="track-layout">
                <section class="track-panel">
                    <div class="track-panel-heading">
                        <div>
                            <span class="eyebrow">Progress</span>
                            <h2>Your wash</h2>
                        </div>
                    </div>

                    <ol class="track-timeline">
                        <li class="<?php echo $bookingStatus !== 'Incomplete' ? 'is-done' : ''; ?>">
                            <span class="track-step-marker" aria-hidden="true"><span class="material-icons">check</span></span>
                            <div class="track-step-body">
                                <strong>Reserved</strong>
                                <span><?php echo e($formatDate($booking['booking_date'])); ?></span>
                            </div>
                        </li>
                        <li class="<?php echo in_array($bookingStatus, ['In progress', 'Completed'], true) ? 'is-done' : ''; ?> <?php echo $bookingStatus === 'In progress' ? 'is-current' : ''; ?>">
                            <span class="track-step-marker" aria-hidden="true">
                                <?php if (in_array($bookingStatus, ['In progress', 'Completed'], true)): ?>
                                    <span class="material-icons">check</span>
                                <?php else: ?>
                                    <span class="track-step-dot"></span>
                                <?php endif; ?>
                            </span>
                            <div class="track-step-body">
                                <strong>Washing</strong>
                                <span><?php echo $booking['start_time'] ? e($formatDate($booking['start_time'])) : 'Waiting to start'; ?></span>
                            </div>
                        </li>
                        <li class="<?php echo $bookingStatus === 'Completed' ? 'is-done' : ''; ?> <?php echo $bookingStatus === 'Completed' ? 'is-current' : ''; ?>">
                            <span class="track-step-marker" aria-hidden="true">
                                <?php if ($bookingStatus === 'Completed'): ?>
                                    <span class="material-icons">check</span>
                                <?php elseif ($bookingStatus === 'Incomplete'): ?>
                                    <span class="material-icons">close</span>
                                <?php else: ?>
                                    <span class="track-step-dot"></span>
                                <?php endif; ?>
                            </span>
                            <div class="track-step-body">
                                <strong><?php echo $bookingStatus === 'Incomplete' ? 'Expired' : 'Completed'; ?></strong>
                                <span><?php echo $booking['end_time'] ? e($formatDate($booking['end_time'])) : 'Waiting for the wash to finish'; ?></span>
                            </div>
                        </li>
                    </ol>
                </section>

                <aside class="track-sidebar">
                    <section class="track-panel">
                        <div class="track-panel-heading">
                            <div>
                                <span class="eyebrow">Booking details</span>
                                <h2><?php echo e($booking['machine_name']); ?></h2>
                            </div>
                        </div>
                        <div class="track-machine">
                            <img src="<?php echo e($booking['machine_images']); ?>" alt="<?php echo e($booking['machine_name']); ?>">
                            <dl class="track-facts">
                                <div><dt>Capacity</dt><dd><?php echo e($booking['capacity']); ?> kg</dd></div>
                                <div><dt>Price</dt><dd><?php echo e($booking['price_per_use']); ?> THB</dd></div>
                                <div><dt>Wash time</dt><dd><?php echo (int) $booking['washing_time']; ?> min</dd></div>
                                <div><dt>Status</dt><dd><?php echo e($booking['usage_status']); ?></dd></div>
                            </dl>
                        </div>
                        <div class="track-actions">
                            <?php if ($bookingActive): ?>
                                <a class="confirm-button" href="machine_status.php?machine=<?php echo rawurlencode((string) $booking['machine_name']); ?>&booking_reference=<?php echo rawurlencode((string) $booking['booking_reference']); ?>">Manage this wash</a>
                            <?php else: ?>
                                <a class="cta-button" href="dashboard.php">Book another machine</a>
                            <?php endif; ?>
                            <a class="return-button" href="history.php">View all bookings</a>
                        </div>
                    </section>
                </aside>
            </div>
        <?php endif; ?>
    </main>

    <?php if ($active): ?>
        <script>
            window.setTimeout(function () {
                window.location.reload();
            }, 30000);
        </script>
    <?php endif; ?>
</body>
</html>
