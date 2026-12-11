<?php
$adminActive = 'dashboard';
$adminTitle = 'Dashboard';
$o = $overview;
$machines = $o['machines'];
$count = ['free' => 0, 'busy' => 0, 'reserved' => 0, 'off' => 0];
foreach ($machines as $m) {
    if ($m['status'] === 'Out of service') { $count['off']++; }
    elseif ($m['usage_status'] === 'In progress') { $count['busy']++; }
    elseif ($m['usage_status'] === 'Waiting') { $count['reserved']++; }
    else { $count['free']++; }
}
$inService = count($machines) - $count['off'];
$utilisation = $inService > 0 ? round(100 * ($count['busy'] + $count['reserved']) / $inService) : 0;
$weekMax = max(1, max(array_map(static fn ($d) => $d['self'] + $d['service'], $o['week'])));
$weekTotal = array_sum(array_map(static fn ($d) => $d['self'] + $d['service'], $o['week']));
$delta = $o['revenueYesterday'] > 0 ? round(100 * ($o['revenueToday'] - $o['revenueYesterday']) / $o['revenueYesterday']) : null;
$statusText = [
    'Waiting' => ['Reserved', 'is-reserved'], 'In progress' => ['Washing', 'is-busy'],
    'Completed' => ['Completed', 'is-free'], 'Incomplete' => ['Cancelled', 'is-off'],
    'Scheduled' => ['Scheduled', 'is-reserved'], 'Picked up' => ['Picked up', 'is-busy'],
    'Washing' => ['Washing', 'is-busy'], 'Drying' => ['Drying', 'is-busy'], 'Folding' => ['Folding', 'is-busy'],
    'Ready' => ['Ready', 'is-free'], 'Out for delivery' => ['Out for delivery', 'is-busy'],
    'Delivered' => ['Delivered', 'is-free'], 'Cancelled' => ['Cancelled', 'is-off'],
];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard - Jamoon Admin</title>
    <link rel="icon" href="assets/images/logo.png">
</head>
<body class="page-admin-app">
<?php require APP_PATH . '/Views/partials/admin_shell_start.php'; ?>

    <section class="ad-kpis" aria-label="Today at a glance">
        <div class="ad-kpi">
            <span class="ad-kpi-label"><span class="material-icons" aria-hidden="true">payments</span>Revenue today</span>
            <strong><?php echo number_format($o['revenueToday']); ?> <small>THB</small></strong>
            <span class="ad-kpi-foot">
                <?php if ($delta !== null): ?>
                    <span class="<?php echo $delta >= 0 ? 'ad-up' : 'ad-down'; ?>"><?php echo ($delta >= 0 ? '▲ ' : '▼ ') . abs($delta); ?>%</span> vs yesterday
                <?php else: ?>
                    <?php echo number_format($weekTotal); ?> THB this week
                <?php endif; ?>
            </span>
        </div>
        <div class="ad-kpi">
            <span class="ad-kpi-label"><span class="material-icons" aria-hidden="true">local_laundry_service</span>Machines in use</span>
            <strong><?php echo $count['busy'] + $count['reserved']; ?> <small>/ <?php echo $inService; ?></small></strong>
            <span class="ad-kpi-foot"><?php echo $utilisation; ?>% busy · <?php echo $count['free']; ?> free</span>
        </div>
        <div class="ad-kpi">
            <span class="ad-kpi-label"><span class="material-icons" aria-hidden="true">local_shipping</span>Open pickup orders</span>
            <strong><?php echo (int) $o['openOrders']; ?></strong>
            <span class="ad-kpi-foot"><?php echo (int) $o['unpaidOrders']; ?> unpaid</span>
        </div>
        <div class="ad-kpi">
            <span class="ad-kpi-label"><span class="material-icons" aria-hidden="true">group</span>Customers</span>
            <strong><?php echo (int) $o['customers']; ?></strong>
            <span class="ad-kpi-foot">+<?php echo (int) $o['newCustomers']; ?> this week · <?php echo (int) $o['bookingsToday']; ?> washes today</span>
        </div>
    </section>

    <div class="ad-grid">
        <section class="ad-card ad-span-2" aria-labelledby="live-title">
            <div class="ad-card-head">
                <h2 id="live-title">Live machines</h2>
                <div class="ad-legend">
                    <span><i class="ad-dot is-free"></i>Free <?php echo $count['free']; ?></span>
                    <span><i class="ad-dot is-reserved"></i>Reserved <?php echo $count['reserved']; ?></span>
                    <span><i class="ad-dot is-busy"></i>Washing <?php echo $count['busy']; ?></span>
                    <span><i class="ad-dot is-off"></i>Off <?php echo $count['off']; ?></span>
                </div>
            </div>
            <div class="ad-machines">
                <?php foreach ($machines as $m):
                    $state = $m['status'] === 'Out of service' ? 'off' : ($m['usage_status'] === 'In progress' ? 'busy' : ($m['usage_status'] === 'Waiting' ? 'reserved' : 'free'));
                    $deadline = $state === 'busy' ? (int) $m['end_ts'] : ($state === 'reserved' ? (int) $m['booked_ts'] + 1800 : 0);
                ?>
                    <div class="ad-machine is-<?php echo $state; ?>">
                        <div class="ad-machine-top">
                            <strong><?php echo e($m['machine_name']); ?></strong>
                            <span><?php echo e((string) (float) $m['capacity']); ?> kg</span>
                        </div>
                        <span class="ad-machine-state">
                            <?php echo ['free' => 'Free', 'reserved' => 'Reserved', 'busy' => 'Washing', 'off' => 'Out of service'][$state]; ?>
                            <?php if ($deadline): ?> · <b data-until="<?php echo $deadline; ?>">--:--</b><?php endif; ?>
                        </span>
                        <small><?php echo $m['booked_by'] ? e($m['booked_by']) : '&nbsp;'; ?></small>
                    </div>
                <?php endforeach; ?>
            </div>
            <a class="ux-link" href="admin_machines.php">Manage machines <span class="material-icons" aria-hidden="true">chevron_right</span></a>
        </section>

        <section class="ad-card" aria-labelledby="week-title">
            <div class="ad-card-head">
                <h2 id="week-title">Revenue, last 7 days</h2>
                <strong><?php echo number_format($weekTotal); ?> THB</strong>
            </div>
            <div class="ad-bars" role="img" aria-label="Daily revenue for the last 7 days">
                <?php foreach ($o['week'] as $d):
                    $sum = $d['self'] + $d['service'];
                ?>
                    <div class="ad-bar" title="<?php echo e(date('D j M', strtotime($d['date'])) . ': ' . number_format($sum) . ' THB'); ?>">
                        <span class="ad-bar-val"><?php echo $sum > 0 ? number_format($sum) : ''; ?></span>
                        <div class="ad-bar-col">
                            <i class="is-service" style="height:<?php echo round(100 * $d['service'] / $weekMax, 1); ?>%"></i>
                            <i class="is-self" style="height:<?php echo round(100 * $d['self'] / $weekMax, 1); ?>%"></i>
                        </div>
                        <span class="ad-bar-day"><?php echo date('D', strtotime($d['date'])); ?></span>
                    </div>
                <?php endforeach; ?>
            </div>
            <div class="ad-legend">
                <span><i class="ad-dot is-self-bar"></i>Machine washes</span>
                <span><i class="ad-dot is-service-bar"></i>Pickup orders</span>
            </div>
        </section>

        <section class="ad-card ad-span-2" aria-labelledby="todo-title">
            <div class="ad-card-head">
                <h2 id="todo-title">Open pickup orders</h2>
                <a class="ux-link" href="admin_orders.php">All orders <span class="material-icons" aria-hidden="true">chevron_right</span></a>
            </div>
            <?php if (empty($o['todayOrders'])): ?>
                <p class="ux-muted">Nothing waiting. New pickup orders will appear here.</p>
            <?php else: ?>
                <div class="ad-table-wrap">
                    <table class="ad-table">
                        <thead><tr><th>Order</th><th>Customer</th><th>When</th><th>Status</th><th>Payment</th><th class="num">Amount</th></tr></thead>
                        <tbody>
                        <?php foreach ($o['todayOrders'] as $ord):
                            $late = strtotime((string) $ord['scheduled_at']) < time() && $ord['order_status'] === 'Scheduled';
                            $st = $statusText[$ord['order_status']] ?? [$ord['order_status'], 'is-busy'];
                        ?>
                            <tr>
                                <td><a href="admin_orders.php"><strong><?php echo e($serviceTypes[$ord['service_type']] ?? $ord['service_type']); ?></strong><small><?php echo e($ord['order_reference']); ?></small></a></td>
                                <td><?php echo e($ord['username']); ?></td>
                                <td><?php echo e(date('D j M, g:i A', strtotime((string) $ord['scheduled_at']))); ?><?php echo $late ? ' <span class="ux-status is-off" style="position:static">Late</span>' : ''; ?></td>
                                <td><span class="ux-status <?php echo $st[1]; ?>" style="position:static"><?php echo e($st[0]); ?></span></td>
                                <td><span class="pill <?php echo $ord['payment_status'] === 'paid' ? 'pill-active' : 'pill-disabled'; ?>"><?php echo e(ucfirst((string) $ord['payment_status'])); ?></span></td>
                                <td class="num"><?php echo number_format((float) $ord['price_estimate']); ?> THB</td>
                            </tr>
                        <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </section>

        <section class="ad-card" aria-labelledby="act-title">
            <div class="ad-card-head"><h2 id="act-title">Recent activity</h2></div>
            <ul class="ad-activity">
                <?php foreach ($o['activity'] as $a):
                    $st = $statusText[$a['status']] ?? [$a['status'], 'is-busy'];
                    $title = $a['kind'] === 'service' ? ($serviceTypes[$a['title']] ?? $a['title']) : $a['title'];
                ?>
                    <li>
                        <span class="ux-icon-tile is-small<?php echo $a['kind'] === 'service' ? ' is-blue' : ''; ?>"><span class="material-icons" aria-hidden="true"><?php echo $a['kind'] === 'service' ? 'local_shipping' : 'local_laundry_service'; ?></span></span>
                        <span class="ad-activity-copy">
                            <strong><?php echo e($a['username']); ?> · <?php echo e($title); ?></strong>
                            <small><?php echo e($st[0]); ?> · <?php echo e(date('j M, g:i A', strtotime((string) $a['at']))); ?></small>
                        </span>
                        <span class="ad-activity-amt"><?php echo number_format((float) $a['amount']); ?></span>
                    </li>
                <?php endforeach; ?>
                <?php if (empty($o['activity'])): ?><li class="ux-muted">No activity yet.</li><?php endif; ?>
            </ul>
        </section>
    </div>

<?php require APP_PATH . '/Views/partials/admin_shell_end.php'; ?>
<script>
(function () {
    var offset = Date.now() / 1000 - <?php echo time(); ?>;
    function tick() {
        document.querySelectorAll('[data-until]').forEach(function (el) {
            var left = Math.max(0, Math.round(+el.dataset.until - (Date.now() / 1000 - offset)));
            var m = Math.floor(left / 60), s = left % 60;
            el.textContent = (m < 10 ? '0' : '') + m + ':' + (s < 10 ? '0' : '') + s;
        });
    }
    tick(); setInterval(tick, 1000);
    // Refresh the numbers every 60 seconds while the tab is visible.
    setInterval(function () { if (!document.hidden) { location.reload(); } }, 60000);
})();
</script>
</body>
</html>
