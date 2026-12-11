<?php
$adminActive = 'reports';
$adminTitle = 'Reports';
$r = $report;
$periods = ['7d' => '7 days', '30d' => '30 days', '90d' => '90 days', '12m' => '12 months'];
$delta = $r['prevRevenue'] > 0 ? round(100 * ($r['revenue'] - $r['prevRevenue']) / $r['prevRevenue']) : null;
$missRate = $r['bookingsAll'] > 0 ? round(100 * $r['missed'] / $r['bookingsAll']) : 0;
$machineRevenueTotal = max(1, array_sum(array_map(static fn ($m) => (float) $m['revenue'], $r['byMachine'])));
$busiestHour = array_search(max($r['byHour']), $r['byHour'], true);
$hasData = $r['revenue'] > 0 || $r['washes'] > 0 || $r['orders'] > 0;
$json = static fn ($v) => json_encode($v, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Reports - Jamoon Admin</title>
    <link rel="icon" href="assets/images/logo.png">
</head>
<body class="page-admin-app">
<?php require APP_PATH . '/Views/partials/admin_shell_start.php'; ?>

    <div class="ad-toolbar">
        <div class="ux-tabs" role="tablist" aria-label="Report period" style="flex:0 1 420px">
            <?php foreach ($periods as $key => $label): ?>
                <button type="button" role="tab" aria-selected="<?php echo $r['period'] === $key ? 'true' : 'false'; ?>" onclick="location.href='admin.php?period=<?php echo $key; ?>'"><?php echo $label; ?></button>
            <?php endforeach; ?>
        </div>
        <div style="display:flex;gap:10px;align-items:center">
            <span class="ux-muted" style="font-size:.85rem">From <?php echo e(date('j M Y', strtotime($r['start']))); ?> to today</span>
            <a class="ux-btn is-outline" style="width:auto" href="admin.php?period=<?php echo e($r['period']); ?>&amp;export=csv"><span class="material-icons" aria-hidden="true">download</span> Export CSV</a>
        </div>
    </div>

    <section class="ad-kpis ad-kpis-6" aria-label="Period summary">
        <div class="ad-kpi">
            <span class="ad-kpi-label"><span class="material-icons" aria-hidden="true">payments</span>Revenue</span>
            <strong><?php echo number_format($r['revenue']); ?> <small>THB</small></strong>
            <span class="ad-kpi-foot">
                <?php if ($delta !== null): ?><span class="<?php echo $delta >= 0 ? 'ad-up' : 'ad-down'; ?>"><?php echo ($delta >= 0 ? '▲ ' : '▼ ') . abs($delta); ?>%</span> vs previous <?php echo e($periods[$r['period']]); ?><?php else: ?>No earlier data to compare<?php endif; ?>
            </span>
        </div>
        <div class="ad-kpi">
            <span class="ad-kpi-label"><span class="material-icons" aria-hidden="true">local_laundry_service</span>Machine washes</span>
            <strong><?php echo (int) $r['washes']; ?></strong>
            <span class="ad-kpi-foot"><?php echo $r['monthly'] ? number_format($r['washes'] / max(1, $r['spanDays'] / 7), 1) . ' per week' : number_format($r['washes'] / max(1, $r['spanDays']), 1) . ' per day'; ?></span>
        </div>
        <div class="ad-kpi">
            <span class="ad-kpi-label"><span class="material-icons" aria-hidden="true">local_shipping</span>Pickup orders</span>
            <strong><?php echo (int) $r['orders']; ?></strong>
            <span class="ad-kpi-foot">not counting cancelled</span>
        </div>
        <div class="ad-kpi">
            <span class="ad-kpi-label"><span class="material-icons" aria-hidden="true">receipt</span>Average sale</span>
            <strong><?php echo number_format($r['avgTicket']); ?> <small>THB</small></strong>
            <span class="ad-kpi-foot">per paid wash or order</span>
        </div>
        <div class="ad-kpi">
            <span class="ad-kpi-label"><span class="material-icons" aria-hidden="true">event_busy</span>No-shows</span>
            <strong><?php echo $missRate; ?>%</strong>
            <span class="ad-kpi-foot"><?php echo (int) $r['missed']; ?> bookings cancelled or not started</span>
        </div>
        <div class="ad-kpi">
            <span class="ad-kpi-label"><span class="material-icons" aria-hidden="true">person_add</span>New customers</span>
            <strong><?php echo (int) $r['newCustomers']; ?></strong>
            <span class="ad-kpi-foot">signed up in this period</span>
        </div>
    </section>

    <?php if (!$hasData): ?>
        <div class="ux-empty">
            <span class="material-icons" aria-hidden="true">insights</span>
            <p>No sales in the last <?php echo e($periods[$r['period']]); ?>. Try a longer period.</p>
            <a class="ux-btn is-outline" href="admin.php?period=12m">Show 12 months</a>
        </div>
    <?php endif; ?>

    <div class="ad-grid">
        <section class="ad-card ad-span-2">
            <div class="ad-card-head">
                <h2>Revenue</h2>
                <div class="ad-legend">
                    <span><i class="ad-dot is-self-bar"></i>Machine washes</span>
                    <span><i class="ad-dot is-service-bar"></i>Pickup orders (paid)</span>
                </div>
            </div>
            <div class="ad-chart"><canvas id="revenueChart" role="img" aria-label="Revenue per <?php echo $r['monthly'] ? 'month' : 'day'; ?>"></canvas></div>
        </section>

        <section class="ad-card">
            <div class="ad-card-head"><h2>Pickup orders by service</h2></div>
            <?php if (empty($r['byService'])): ?>
                <p class="ux-muted">No pickup orders in this period.</p>
            <?php else: ?>
                <div class="ad-chart is-square"><canvas id="serviceChart" role="img" aria-label="Pickup orders by service type"></canvas></div>
            <?php endif; ?>
        </section>

        <section class="ad-card ad-span-2">
            <div class="ad-card-head"><h2>Washes and orders</h2></div>
            <div class="ad-chart"><canvas id="activityChart" role="img" aria-label="Number of washes and pickup orders over time"></canvas></div>
        </section>

        <section class="ad-card">
            <div class="ad-card-head">
                <h2>Busiest hours</h2>
                <?php if (max($r['byHour']) > 0): ?><span class="ux-muted" style="font-size:.85rem">Peak <?php echo date('g A', mktime((int) $busiestHour, 0)); ?></span><?php endif; ?>
            </div>
            <div class="ad-chart is-short"><canvas id="hourChart" role="img" aria-label="Bookings by hour of day"></canvas></div>
            <p class="ux-muted" style="font-size:.8rem;margin:0">Use this to plan staff and maintenance outside peak time.</p>
        </section>

        <section class="ad-card ad-span-2">
            <div class="ad-card-head"><h2>Machine performance</h2><a class="ux-link" href="admin_machines.php">Manage <span class="material-icons" aria-hidden="true">chevron_right</span></a></div>
            <div class="ad-table-wrap">
                <table class="ad-table">
                    <thead><tr><th>Machine</th><th class="num">Washes</th><th class="num">Hours used</th><th class="num">Revenue</th><th style="width:30%">Share of machine revenue</th></tr></thead>
                    <tbody>
                    <?php foreach ($r['byMachine'] as $m):
                        $share = round(100 * (float) $m['revenue'] / $machineRevenueTotal);
                    ?>
                        <tr>
                            <td><strong><?php echo e($m['machine_name']); ?></strong><small><?php echo e((string) (float) $m['capacity']); ?> kg · <?php echo e(number_format((float) $m['price_per_use'])); ?> THB<?php echo $m['status'] === 'Out of service' ? ' · out of service' : ''; ?></small></td>
                            <td class="num"><?php echo (int) $m['washes']; ?></td>
                            <td class="num"><?php echo number_format(max(0, (int) $m['minutes']) / 60, 1); ?></td>
                            <td class="num"><?php echo number_format((float) $m['revenue']); ?> THB</td>
                            <td><div class="ad-share"><span style="width:<?php echo $share; ?>%"></span></div><small><?php echo $share; ?>%</small></td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </section>

        <section class="ad-card">
            <div class="ad-card-head"><h2>Top customers</h2><a class="ux-link" href="admin_users.php">All users <span class="material-icons" aria-hidden="true">chevron_right</span></a></div>
            <?php if (empty($r['topCustomers'])): ?>
                <p class="ux-muted">No customer activity in this period.</p>
            <?php else: ?>
                <ul class="ad-activity">
                    <?php foreach ($r['topCustomers'] as $i => $c): ?>
                        <li>
                            <span class="user-avatar" aria-hidden="true" style="width:32px;height:32px;font-size:.85rem"><?php echo $i + 1; ?></span>
                            <span class="ad-activity-copy">
                                <strong><?php echo e($c['full_name'] ?: $c['username']); ?></strong>
                                <small><?php echo (int) $c['washes']; ?> washes · <?php echo (int) $c['orders']; ?> pickups</small>
                            </span>
                            <span class="ad-activity-amt"><?php echo number_format((float) $c['spent']); ?> THB</span>
                        </li>
                    <?php endforeach; ?>
                </ul>
            <?php endif; ?>
        </section>
    </div>

<?php require APP_PATH . '/Views/partials/admin_shell_end.php'; ?>
<script src="assets/vendor/chartjs/chart.umd.js"></script>
<script>
(function () {
    if (!window.Chart) { return; }
    var labels = <?php echo $json(array_column($r['series'], 'label')); ?>;
    var self = <?php echo $json(array_column($r['series'], 'self')); ?>;
    var service = <?php echo $json(array_column($r['series'], 'service')); ?>;
    var washes = <?php echo $json(array_column($r['series'], 'washes')); ?>;
    var orders = <?php echo $json(array_column($r['series'], 'orders')); ?>;
    var blue = '#2563eb', lightBlue = '#93c5fd', grid = '#eef0f3', ink = '#6b7280';

    Chart.defaults.font.family = 'Inter, system-ui, sans-serif';
    Chart.defaults.font.size = 12;
    Chart.defaults.color = ink;
    Chart.defaults.plugins.legend.display = false;
    Chart.defaults.maintainAspectRatio = false;
    Chart.defaults.animation.duration = 300;
    var thb = function (v) { return Number(v).toLocaleString() + ' THB'; };
    var axes = function (money) {
        return {
            x: { stacked: true, grid: { display: false }, ticks: { maxRotation: 0, autoSkip: true, maxTicksLimit: 12 } },
            y: { stacked: true, beginAtZero: true, grid: { color: grid }, border: { display: false },
                 ticks: { precision: 0, callback: money ? function (v) { return Number(v).toLocaleString(); } : undefined } }
        };
    };

    new Chart(document.getElementById('revenueChart'), {
        type: 'bar',
        data: { labels: labels, datasets: [
            { label: 'Machine washes', data: self, backgroundColor: blue, borderRadius: 4, maxBarThickness: 36 },
            { label: 'Pickup orders', data: service, backgroundColor: lightBlue, borderRadius: 4, maxBarThickness: 36 }
        ] },
        options: { scales: axes(true), plugins: { tooltip: { mode: 'index', callbacks: {
            label: function (c) { return c.dataset.label + ': ' + thb(c.parsed.y); },
            footer: function (items) { return 'Total: ' + thb(items.reduce(function (s, i) { return s + i.parsed.y; }, 0)); }
        } } } }
    });

    var activity = axes(false); activity.x.stacked = false; activity.y.stacked = false;
    new Chart(document.getElementById('activityChart'), {
        type: 'line',
        data: { labels: labels, datasets: [
            { label: 'Machine washes', data: washes, borderColor: blue, backgroundColor: 'rgba(37,99,235,.08)', fill: true, tension: .3, cubicInterpolationMode: 'monotone', pointRadius: labels.length > 31 ? 0 : 3 },
            { label: 'Pickup orders', data: orders, borderColor: '#f59e0b', backgroundColor: 'transparent', tension: .3, cubicInterpolationMode: 'monotone', pointRadius: labels.length > 31 ? 0 : 3 }
        ] },
        options: { interaction: { mode: 'index', intersect: false }, scales: activity, plugins: { legend: { display: true, position: 'bottom', labels: { usePointStyle: true, boxWidth: 8 } } } }
    });

    var hours = <?php echo $json($r['byHour']); ?>;
    var peak = Math.max.apply(null, hours);
    new Chart(document.getElementById('hourChart'), {
        type: 'bar',
        data: {
            labels: hours.map(function (_, h) { return (h % 12 || 12) + (h < 12 ? 'a' : 'p'); }),
            datasets: [{ data: hours, backgroundColor: hours.map(function (v) { return v === peak && v > 0 ? blue : lightBlue; }), borderRadius: 3 }]
        },
        options: { scales: { x: { grid: { display: false }, ticks: { autoSkip: true, maxTicksLimit: 8, maxRotation: 0 } }, y: { beginAtZero: true, grid: { color: grid }, border: { display: false }, ticks: { precision: 0 } } },
                   plugins: { tooltip: { callbacks: { label: function (c) { return c.parsed.y + ' bookings'; } } } } }
    });

    var svcEl = document.getElementById('serviceChart');
    if (svcEl) {
        var svc = <?php echo $json(array_map(static fn ($s) => [
            'name' => $serviceTypes[$s['service_type']] ?? $s['service_type'],
            'orders' => (int) $s['orders'],
            'revenue' => (float) $s['revenue'],
        ], $r['byService'])); ?>;
        new Chart(svcEl, {
            type: 'doughnut',
            data: { labels: svc.map(function (s) { return s.name; }), datasets: [{
                data: svc.map(function (s) { return s.orders; }),
                backgroundColor: [blue, lightBlue, '#f59e0b', '#22c55e', '#a78bfa'], borderWidth: 2, borderColor: '#fff'
            }] },
            options: { cutout: '62%', plugins: {
                legend: { display: true, position: 'bottom', labels: { usePointStyle: true, boxWidth: 8 } },
                tooltip: { callbacks: { label: function (c) { var s = svc[c.dataIndex]; return s.name + ': ' + s.orders + ' orders · ' + thb(s.revenue); } } }
            } }
        });
    }
})();
</script>
</body>
</html>
