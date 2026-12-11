<?php
$displayName = $user['full_name'] ?: $user['username'];
$hour = (int) date('G');
$greeting = $hour < 12 ? 'Good morning' : ($hour < 18 ? 'Good afternoon' : 'Good evening');

$wash = $activeSelfBooking;
$washLink = $wash
    ? 'machine_status.php?machine=' . rawurlencode((string) $wash['machine_name']) . '&booking_reference=' . rawurlencode((string) $wash['booking_reference'])
    : null;
$washInProgress = $wash && $wash['usage_status'] === 'In progress';

$counts = ['available' => 0, 'reserved' => 0, 'inuse' => 0];
foreach ($machines as $m) {
    $g = machine_status((string) $m['status'])['group'];
    if (isset($counts[$g])) {
        $counts[$g]++;
    }
}
// Best free machine to suggest: the smallest one that is available (cheapest, quickest).
$suggested = null;
foreach ($machines as $m) {
    if ($m['status'] === 'Available' && ($suggested === null || (float) $m['capacity'] < (float) $suggested['capacity'])) {
        $suggested = $m;
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover">
    <title>Home - Jamoon Laundry</title>
    <link rel="icon" href="assets/images/logo.png">
</head>
<body class="jm page-home">
<?php require APP_PATH . '/Views/partials/shell.php'; ?>

<main class="jm-page jm-stack">
    <div class="jm-greeting">
        <span><?php echo e($greeting); ?></span>
        <h1><?php echo e($displayName); ?></h1>
    </div>

    <?php if ($wash): ?>
        <section class="jm-active" aria-label="Your laundry right now">
            <div class="jm-active__top">
                <div>
                    <div class="jm-active__label">Your wash</div>
                    <div class="jm-active__machine"><?php echo e($wash['machine_name']); ?></div>
                </div>
                <span class="jm-active__pill"><?php echo $washInProgress ? 'Washing' : 'Reserved for you'; ?></span>
            </div>
            <div>
                <?php if ($washInProgress): ?>
                    <div class="jm-countdown" data-countdown data-end="<?php echo (int) $wash['end_ts']; ?>" data-start="<?php echo (int) $wash['start_ts']; ?>" data-progress="#washBar" data-on-zero="reload">--:--</div>
                    <div class="jm-countdown-caption">until your laundry is done</div>
                <?php else: ?>
                    <div class="jm-countdown" data-countdown data-end="<?php echo (int) $wash['hold_end_ts']; ?>" data-start="<?php echo (int) $wash['booking_ts']; ?>" data-progress="#washBar" data-on-zero="reload">--:--</div>
                    <div class="jm-countdown-caption">left to start the machine before the hold ends</div>
                <?php endif; ?>
            </div>
            <div class="jm-progress"><span id="washBar"></span></div>
            <a class="jm-btn" href="<?php echo e($washLink); ?>"><?php echo $washInProgress ? 'View wash' : 'Start washing'; ?></a>
        </section>
    <?php endif; ?>

    <?php if (!$wash): ?>
        <section class="jm-idle" aria-label="Start a wash">
            <div>
                <p class="jm-idle__count"><strong><?php echo (int) $counts['available']; ?></strong> of <?php echo count($machines); ?> machines are free right now</p>
                <?php if ($suggested): ?>
                    <p class="jm-muted jm-small">Quickest pick: <?php echo e($suggested['machine_name']); ?> · <?php echo e(rtrim(rtrim((string) $suggested['capacity'], '0'), '.')); ?> kg · <?php echo (int) $suggested['washing_time']; ?> min · <?php echo e(money($suggested['price_per_use'])); ?></p>
                <?php else: ?>
                    <p class="jm-muted jm-small">Every machine is busy. Check the timers below, or let us wash it for you.</p>
                <?php endif; ?>
            </div>
            <?php if ($suggested): ?>
                <a class="jm-btn" href="booking.php?machine=<?php echo rawurlencode((string) $suggested['machine_name']); ?>">Book <?php echo e($suggested['machine_name']); ?></a>
            <?php else: ?>
                <a class="jm-btn" href="service_booking.php">Schedule a pickup</a>
            <?php endif; ?>
        </section>
    <?php endif; ?>

    <?php if ($activeServiceOrder !== null): ?>
        <section class="jm-active jm-active--order" aria-label="Your pickup order">
            <div class="jm-active__top">
                <div>
                    <div class="jm-active__label jm-muted">Pickup order</div>
                    <div class="jm-active__machine"><?php echo e($activeServiceOrder['service_name']); ?></div>
                    <p class="jm-small jm-muted"><?php echo e(date('D j M, g:i A', strtotime((string) $activeServiceOrder['scheduled_at']))); ?></p>
                </div>
                <span class="jm-status jm-status--inuse"><?php echo e($activeServiceOrder['status_label']); ?></span>
            </div>
            <a class="jm-btn jm-btn--secondary" href="track.php?type=service&reference=<?php echo rawurlencode((string) $activeServiceOrder['order_reference']); ?>">Track order</a>
        </section>
    <?php endif; ?>

    <div class="jm-shortcuts">
        <a class="jm-shortcut" href="#machines">
            <span class="jm-shortcut__icon"><?php echo icon('washer'); ?></span>
            <strong>Book a machine</strong>
            <span>Wash it yourself at the shop</span>
        </a>
        <a class="jm-shortcut" href="service_booking.php">
            <span class="jm-shortcut__icon"><?php echo icon('truck'); ?></span>
            <strong>Pickup service</strong>
            <span>From 40 THB/kg, we collect and return</span>
        </a>
    </div>

    <section id="machines" aria-labelledby="machinesTitle">
        <div class="jm-section-head">
            <h2 id="machinesTitle">Machines</h2>
            <a href="history.php">Your orders</a>
        </div>

        <div class="jm-chips" data-filter-group="#machineGrid" data-filter-empty="#machineEmpty" style="margin-bottom: 16px">
            <button type="button" class="jm-chip" data-filter="all" aria-pressed="true">All (<?php echo count($machines); ?>)</button>
            <button type="button" class="jm-chip" data-filter="available" aria-pressed="false">Available (<?php echo $counts['available']; ?>)</button>
            <button type="button" class="jm-chip" data-filter="reserved" aria-pressed="false">Reserved (<?php echo $counts['reserved']; ?>)</button>
            <button type="button" class="jm-chip" data-filter="inuse" aria-pressed="false">In use (<?php echo $counts['inuse']; ?>)</button>
        </div>

        <?php if (empty($machines)): ?>
            <div class="jm-empty">
                <h2>No machines to show</h2>
                <p>All machines are out of service right now. Try the pickup service instead.</p>
                <div class="jm-btn-row"><a class="jm-btn" href="service_booking.php">Schedule a pickup</a></div>
            </div>
        <?php else: ?>
            <div class="jm-machine-grid" id="machineGrid">
                <?php foreach ($machines as $machine): ?>
                    <?php
                    $st = machine_status((string) $machine['status']);
                    $timerEnd = 0;
                    if ($machine['status'] === 'In progress' && !empty($machine['end_ts'])) {
                        $timerEnd = (int) $machine['end_ts'];
                    } elseif ($machine['status'] === 'Waiting' && !empty($machine['hold_end_ts'])) {
                        $timerEnd = (int) $machine['hold_end_ts'];
                    }
                    ?>
                    <a class="jm-machine" href="booking.php?machine=<?php echo rawurlencode((string) $machine['machine_name']); ?>"
                       data-status="<?php echo e($machine['status']); ?>" data-group="<?php echo e($st['group']); ?>">
                        <div class="jm-machine__media">
                            <img src="<?php echo e($machine['machine_images']); ?>" alt="" loading="lazy">
                            <span class="jm-status <?php echo e($st['class']); ?>"><?php echo e($st['label']); ?></span>
                        </div>
                        <div class="jm-machine__body">
                            <span class="jm-machine__name"><?php echo e($machine['machine_name']); ?></span>
                            <span class="jm-machine__meta"><?php echo e(rtrim(rtrim((string) $machine['capacity'], '0'), '.')); ?> kg · <?php echo (int) $machine['washing_time']; ?> min</span>
                            <span class="jm-machine__price"><?php echo e(money($machine['price_per_use'])); ?></span>
                            <?php if ($timerEnd > 0): ?>
                                <span class="jm-machine__timer"><?php echo $machine['status'] === 'In progress' ? 'Free in' : 'Hold ends in'; ?>
                                    <span data-countdown data-end="<?php echo $timerEnd; ?>" data-on-zero="reload">--:--</span></span>
                            <?php endif; ?>
                        </div>
                    </a>
                <?php endforeach; ?>
            </div>
            <div class="jm-empty" id="machineEmpty" hidden>
                <h2>No machines in this group</h2>
                <p>Choose another filter to see more machines.</p>
            </div>
        <?php endif; ?>
    </section>

    <?php if (!empty($recentServiceOrders)): ?>
        <section aria-labelledby="recentTitle">
            <div class="jm-section-head">
                <h2 id="recentTitle">Recent pickup orders</h2>
                <a href="history.php">See all</a>
            </div>
            <ul class="jm-list">
                <?php foreach ($recentServiceOrders as $recentOrder): ?>
                    <li>
                        <a class="jm-row" href="track.php?type=service&reference=<?php echo rawurlencode((string) $recentOrder['order_reference']); ?>">
                            <span class="jm-row__thumb"><?php echo icon('receipt'); ?></span>
                            <span>
                                <span class="jm-row__title"><?php echo e($recentOrder['service_name']); ?></span><br>
                                <span class="jm-row__meta"><?php echo e(date('j M Y', strtotime((string) $recentOrder['scheduled_at']))); ?></span>
                            </span>
                            <span class="jm-row__end">
                                <span class="jm-row__amount"><?php echo e(money($recentOrder['price_estimate'])); ?></span>
                                <span class="jm-row__meta"><?php echo e($recentOrder['status_label']); ?></span>
                            </span>
                        </a>
                    </li>
                <?php endforeach; ?>
            </ul>
        </section>
    <?php endif; ?>
</main>
</body>
</html>
