<?php
/**
 * Customer home (v4). Included by pages/dashboard.php for non-admin users.
 * Available: $user, $machines, $availableMachineCount, $activeSelfBooking,
 *            $activeServiceOrder, $recentServiceOrders
 */
$displayName = $user['full_name'] ?: $user['username'];
$hour = (int) date('G');
$greeting = $hour < 12 ? 'Good morning' : ($hour < 18 ? 'Good afternoon' : 'Good evening');
$isNewCustomer = $activeSelfBooking === null && $activeServiceOrder === null && empty($recentServiceOrders);
$me = (string) ($user['username'] ?? '');

$machineFreeAt = static function (array $m): ?int {
    if ($m['status'] === 'In progress' && !empty($m['end_time'])) {
        return strtotime((string) $m['end_time']);
    }
    if ($m['status'] === 'Waiting' && !empty($m['booking_date'])) {
        // Worst case: customer starts at the end of the 30-minute window.
        return strtotime((string) $m['booking_date']) + 30 * 60 + (int) $m['washing_time'] * 60;
    }
    return null;
};
?>
<main class="ux-page">

    <section class="ux-hello">
        <p class="ux-eyebrow"><?php echo e($greeting); ?></p>
        <h1>Hi, <?php echo e($displayName); ?></h1>
        <p class="ux-muted">
            <?php if ($availableMachineCount > 0): ?>
                <?php echo (int) $availableMachineCount; ?> machine<?php echo $availableMachineCount === 1 ? '' : 's'; ?> free right now.
            <?php else: ?>
                All machines are busy right now. Book a pickup and we'll wash it for you.
            <?php endif; ?>
        </p>
    </section>

    <?php if ($activeSelfBooking !== null):
        $isRunning = $activeSelfBooking['usage_status'] === 'In progress';
        $washSeconds = max(60, (int) $activeSelfBooking['washing_time'] * 60);
        $deadline = $isRunning
            ? strtotime((string) $activeSelfBooking['end_time'])
            : strtotime((string) $activeSelfBooking['booking_date']) + 30 * 60;
        $total = $isRunning ? $washSeconds : 30 * 60;
        $manageUrl = 'machine_status.php?machine=' . rawurlencode((string) $activeSelfBooking['machine_name'])
            . '&booking_reference=' . rawurlencode((string) $activeSelfBooking['booking_reference']);
    ?>
        <a class="live-card" href="<?php echo e($manageUrl); ?>" data-deadline="<?php echo (int) $deadline; ?>" data-total="<?php echo (int) $total; ?>" data-now="<?php echo time(); ?>">
            <div class="live-card-top">
                <span class="live-card-label"><?php echo e($activeSelfBooking['machine_name']); ?> · <?php echo e((string) (float) $activeSelfBooking['capacity']); ?> kg</span>
                <span class="live-card-chip"><?php echo $isRunning ? 'Washing' : 'Reserved'; ?></span>
            </div>
            <p class="live-card-time"><span data-countdown>--:--</span> <small><?php echo $isRunning ? 'left' : 'left to start'; ?></small></p>
            <div class="live-card-bar" aria-hidden="true"><span data-progress style="width:0%"></span></div>
            <span class="live-card-cta"><?php echo $isRunning ? 'View wash' : 'Go to machine and start'; ?> <span class="material-icons" aria-hidden="true">arrow_forward</span></span>
        </a>
    <?php endif; ?>

    <?php if ($activeServiceOrder !== null): ?>
        <a class="ux-order-now" href="track.php?type=service&reference=<?php echo rawurlencode((string) $activeServiceOrder['order_reference']); ?>">
            <span class="ux-icon-tile"><span class="material-icons" aria-hidden="true">local_shipping</span></span>
            <span class="ux-order-now-copy">
                <small>Pickup order · <?php echo e($activeServiceOrder['order_reference']); ?></small>
                <strong><?php echo e($activeServiceOrder['service_name']); ?> — <?php echo e($activeServiceOrder['status_label']); ?></strong>
                <span><?php echo date('D, M j · g:i A', strtotime((string) $activeServiceOrder['scheduled_at'])); ?></span>
            </span>
            <span class="ux-link">Track <span class="material-icons" aria-hidden="true">chevron_right</span></span>
        </a>
    <?php endif; ?>

    <div class="ux-actions">
        <a class="ux-action" href="#machine-finder">
            <span class="ux-icon-tile"><span class="material-icons" aria-hidden="true">local_laundry_service</span></span>
            <span>
                <strong>Wash it yourself</strong>
                <small>Reserve a machine, start within 30 min</small>
            </span>
            <span class="material-icons ux-action-arrow" aria-hidden="true">chevron_right</span>
        </a>
        <a class="ux-action" href="service_booking.php">
            <span class="ux-icon-tile is-blue"><span class="material-icons" aria-hidden="true">local_shipping</span></span>
            <span>
                <strong>We wash it for you</strong>
                <small>Pickup &amp; delivery from 40 THB/kg</small>
            </span>
            <span class="material-icons ux-action-arrow" aria-hidden="true">chevron_right</span>
        </a>
    </div>

    <?php if ($isNewCustomer): ?>
        <section class="ux-how" aria-labelledby="how-title">
            <h2 id="how-title">How self-service works</h2>
            <ol>
                <li><span class="ux-step">1</span><div><strong>Pick a free machine</strong><small>Choose by size, price or speed.</small></div></li>
                <li><span class="ux-step">2</span><div><strong>Start within 30 minutes</strong><small>Load your clothes and tap Start.</small></div></li>
                <li><span class="ux-step">3</span><div><strong>Collect when it's done</strong><small>Your home screen shows the countdown.</small></div></li>
            </ol>
        </section>
    <?php endif; ?>

    <section class="ux-section" id="machine-finder" aria-labelledby="machines-title">
        <div class="ux-section-head">
            <div>
                <h2 id="machines-title">Machines</h2>
                <p class="ux-muted"><span id="machineCount"><?php echo count($machines); ?></span> shown · <?php echo (int) $availableMachineCount; ?> free now</p>
            </div>
            <label class="ux-sort">
                <span class="visually-hidden">Sort machines</span>
                <select id="machineSort">
                    <option value="recommended">Recommended</option>
                    <option value="price">Lowest price</option>
                    <option value="time">Fastest wash</option>
                    <option value="capacity">Biggest first</option>
                </select>
            </label>
        </div>

        <div class="ux-chips" role="group" aria-label="Filter machines">
            <button type="button" class="ux-chip is-on" data-filter="all" aria-pressed="true">All</button>
            <button type="button" class="ux-chip" data-filter="free" aria-pressed="false">Free now</button>
            <button type="button" class="ux-chip" data-filter="s" aria-pressed="false">Up to 10 kg</button>
            <button type="button" class="ux-chip" data-filter="m" aria-pressed="false">11–20 kg</button>
            <button type="button" class="ux-chip" data-filter="l" aria-pressed="false">Over 20 kg</button>
        </div>

        <div class="ux-machine-grid" id="machinesGrid">
            <?php foreach ($machines as $i => $machine):
                $status = (string) $machine['status'];
                $isFree = $status === 'Available';
                $isMine = !$isFree && ($machine['booked_by'] ?? '') === $me;
                $freeAt = $machineFreeAt($machine);
                $chip = $isFree ? ['Free', 'is-free'] : ($status === 'Waiting' ? ['Reserved', 'is-reserved'] : ['In use', 'is-busy']);
                $capacity = (float) $machine['capacity'];
                $size = $capacity <= 10 ? 's' : ($capacity <= 20 ? 'm' : 'l');
            ?>
                <article class="ux-machine<?php echo $isFree ? '' : ' is-unavailable'; ?>"
                         data-free="<?php echo $isFree ? '1' : '0'; ?>"
                         data-size="<?php echo $size; ?>"
                         data-order="<?php echo (int) $i; ?>"
                         data-price="<?php echo e((string) (float) $machine['price_per_use']); ?>"
                         data-time="<?php echo (int) $machine['washing_time']; ?>"
                         data-capacity="<?php echo e((string) $capacity); ?>">
                    <div class="ux-machine-media">
                        <img src="<?php echo e($machine['machine_images']); ?>" alt="" loading="lazy" onerror="this.remove()">
                        <span class="material-icons" aria-hidden="true">local_laundry_service</span>
                        <span class="ux-status <?php echo $chip[1]; ?>"><?php echo $chip[0]; ?></span>
                    </div>
                    <div class="ux-machine-body">
                        <div class="ux-machine-title">
                            <h3><?php echo e($machine['machine_name']); ?></h3>
                            <p class="ux-price"><?php echo e(number_format((float) $machine['price_per_use'])); ?> <small>THB</small></p>
                        </div>
                        <p class="ux-specs">
                            <span><span class="material-icons" aria-hidden="true">scale</span><?php echo e((string) $capacity); ?> kg</span>
                            <span><span class="material-icons" aria-hidden="true">schedule</span><?php echo (int) $machine['washing_time']; ?> min</span>
                        </p>
                        <?php if ($isFree): ?>
                            <a class="ux-btn" href="booking.php?machine=<?php echo rawurlencode((string) $machine['machine_name']); ?>">Book this machine</a>
                        <?php elseif ($isMine): ?>
                            <a class="ux-btn is-outline" href="machine_status.php?machine=<?php echo rawurlencode((string) $machine['machine_name']); ?>">Your machine · Manage</a>
                        <?php else: ?>
                            <span class="ux-btn is-disabled" <?php echo $freeAt ? 'data-free-at="' . (int) $freeAt . '" data-waiting="' . ($status === 'Waiting' ? '1' : '0') . '"' : ''; ?>>
                                <?php echo $status === 'Waiting' ? 'Reserved by someone' : 'In use'; ?>
                            </span>
                        <?php endif; ?>
                    </div>
                </article>
            <?php endforeach; ?>
        </div>

        <div class="ux-empty" id="emptyState" hidden>
            <span class="material-icons" aria-hidden="true">search_off</span>
            <p>No machines match this filter.</p>
            <button type="button" class="ux-btn is-outline" data-reset>Show all machines</button>
        </div>
    </section>

    <?php if (!empty($recentServiceOrders)): ?>
        <section class="ux-section" aria-labelledby="recent-title">
            <div class="ux-section-head">
                <h2 id="recent-title">Recent pickup orders</h2>
                <a class="ux-link" href="history.php">See all</a>
            </div>
            <div class="ux-list">
                <?php foreach ($recentServiceOrders as $recentOrder): ?>
                    <a class="ux-list-row" href="track.php?type=service&reference=<?php echo rawurlencode((string) $recentOrder['order_reference']); ?>">
                        <span class="ux-icon-tile is-small"><span class="material-icons" aria-hidden="true">receipt_long</span></span>
                        <span class="ux-list-copy">
                            <strong><?php echo e($recentOrder['service_name']); ?></strong>
                            <small><?php echo e($recentOrder['status_label']); ?> · <?php echo date('M j, Y', strtotime((string) $recentOrder['scheduled_at'])); ?></small>
                        </span>
                        <span class="ux-list-end"><?php echo number_format((float) $recentOrder['price_estimate']); ?> THB</span>
                    </a>
                <?php endforeach; ?>
            </div>
        </section>
    <?php endif; ?>
</main>

<script>
(function () {
    // Live card countdown
    var card = document.querySelector('.live-card[data-deadline]');
    if (card) {
        var deadline = +card.dataset.deadline, total = +card.dataset.total;
        var skew = Date.now() / 1000 - (+card.dataset.now);
        var out = card.querySelector('[data-countdown]'), bar = card.querySelector('[data-progress]');
        var tick = function () {
            var left = Math.max(0, Math.round(deadline - (Date.now() / 1000 - skew)));
            var m = Math.floor(left / 60), s = left % 60;
            out.textContent = (m < 10 ? '0' : '') + m + ':' + (s < 10 ? '0' : '') + s;
            bar.style.width = Math.min(100, 100 * (1 - left / total)) + '%';
            if (left === 0) { clearInterval(timer); setTimeout(function () { location.reload(); }, 3000); }
        };
        var timer = setInterval(tick, 1000); tick();
    }

    // "Free in X min" on busy machines
    var nowOffset = Date.now() / 1000 - <?php echo time(); ?>;
    function freeLabels() {
        document.querySelectorAll('[data-free-at]').forEach(function (el) {
            var left = Math.round((+el.dataset.freeAt - (Date.now() / 1000 - nowOffset)) / 60);
            if (left <= 0) { el.textContent = 'Free any moment'; return; }
            el.textContent = (el.dataset.waiting === '1' ? 'Reserved · free within ' : 'In use · free in ') + left + ' min';
        });
    }
    freeLabels(); setInterval(freeLabels, 30000);

    // Filters + sort
    var grid = document.getElementById('machinesGrid');
    var cards = Array.prototype.slice.call(grid.children);
    var filter = 'all';
    function apply() {
        var shown = 0;
        cards.forEach(function (c) {
            var ok = filter === 'all' || (filter === 'free' ? c.dataset.free === '1' : c.dataset.size === filter);
            c.hidden = !ok; if (ok) { shown++; }
        });
        document.getElementById('machineCount').textContent = shown;
        document.getElementById('emptyState').hidden = shown !== 0;
    }
    function sort(by) {
        var key = { price: ['price', 1], time: ['time', 1], capacity: ['capacity', -1], recommended: ['order', 1] }[by];
        cards.sort(function (a, b) {
            if (by !== 'recommended' && a.dataset.free !== b.dataset.free) { return a.dataset.free === '1' ? -1 : 1; }
            return (parseFloat(a.dataset[key[0]]) - parseFloat(b.dataset[key[0]])) * key[1];
        }).forEach(function (c) { grid.appendChild(c); });
    }
    document.querySelectorAll('.ux-chip').forEach(function (chip) {
        chip.addEventListener('click', function () {
            document.querySelectorAll('.ux-chip').forEach(function (c) { c.classList.remove('is-on'); c.setAttribute('aria-pressed', 'false'); });
            chip.classList.add('is-on'); chip.setAttribute('aria-pressed', 'true');
            filter = chip.dataset.filter; apply();
        });
    });
    document.getElementById('machineSort').addEventListener('change', function (e) { sort(e.target.value); });
    document.querySelector('[data-reset]').addEventListener('click', function () { document.querySelector('.ux-chip[data-filter="all"]').click(); });
})();
</script>
