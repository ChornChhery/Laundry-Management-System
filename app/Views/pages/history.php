<?php
$navActive = 'history';
$groups = ['Waiting' => 'active', 'In progress' => 'active', 'Completed' => 'done', 'Incomplete' => 'cancelled'];
$chipClass = ['active' => 'is-busy', 'done' => 'is-free', 'cancelled' => 'is-off'];
$selfCount = count(array_filter($items, static fn ($i) => $i['type'] === 'self'));
$serviceCount = count($items) - $selfCount;
$spent = array_sum(array_map(static fn ($i) => $i['filter_status'] === 'Completed' ? $i['price'] : 0, $items));
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My orders - Jamoon Laundry</title>
    <link rel="icon" href="assets/images/logo.png">
</head>
<body class="page-history">
    <?php require APP_PATH . '/Views/partials/user_header.php'; ?>

    <main class="ux-page is-narrow">
        <section class="ux-hello">
            <h1>My orders</h1>
            <p class="ux-muted"><?php echo $selfCount; ?> machine wash<?php echo $selfCount === 1 ? '' : 'es'; ?> · <?php echo $serviceCount; ?> pickup order<?php echo $serviceCount === 1 ? '' : 's'; ?> · <?php echo number_format($spent); ?> THB spent</p>
        </section>

        <div class="ux-tabs" role="tablist" aria-label="Order type">
            <button type="button" role="tab" aria-selected="true" data-type="all">All</button>
            <button type="button" role="tab" aria-selected="false" data-type="self">Machine</button>
            <button type="button" role="tab" aria-selected="false" data-type="service">Pickup</button>
        </div>

        <div class="ux-chips" role="group" aria-label="Status">
            <button type="button" class="ux-chip is-on" data-group="all" aria-pressed="true">Any status</button>
            <button type="button" class="ux-chip" data-group="active" aria-pressed="false">In progress</button>
            <button type="button" class="ux-chip" data-group="done" aria-pressed="false">Completed</button>
            <button type="button" class="ux-chip" data-group="cancelled" aria-pressed="false">Cancelled</button>
        </div>

        <?php if (empty($items)): ?>
            <div class="ux-empty">
                <span class="material-icons" aria-hidden="true">receipt_long</span>
                <p>No orders yet. Your washes and pickups will show up here.</p>
                <a class="ux-btn" href="dashboard.php#machine-finder">Book a machine</a>
            </div>
        <?php else: ?>
            <div class="ux-list" id="historyList">
                <?php foreach ($items as $item):
                    $group = $groups[$item['filter_status']] ?? 'active';
                ?>
                    <a class="ux-list-row" href="<?php echo e($item['link']); ?>" data-type="<?php echo e($item['type']); ?>" data-group="<?php echo $group; ?>">
                        <span class="ux-icon-tile is-small<?php echo $item['type'] === 'service' ? ' is-blue' : ''; ?>"><span class="material-icons" aria-hidden="true"><?php echo $item['type'] === 'service' ? 'local_shipping' : 'local_laundry_service'; ?></span></span>
                        <span class="ux-list-copy">
                            <strong><?php echo e($item['title']); ?></strong>
                            <small><?php echo e($item['type_label']); ?> · <?php echo e(date('M j, g:i A', strtotime($item['sort_date']))); ?></small>
                            <span><span class="ux-status <?php echo $chipClass[$group]; ?>" style="position:static;display:inline-block;margin-top:4px"><?php echo e($item['status_label']); ?></span></span>
                        </span>
                        <span class="ux-list-end"><?php echo number_format($item['price']); ?> THB</span>
                        <span class="material-icons" aria-hidden="true" style="color:var(--ink-muted)">chevron_right</span>
                    </a>
                <?php endforeach; ?>
            </div>
            <div class="ux-empty" id="historyEmpty" hidden>
                <span class="material-icons" aria-hidden="true">filter_alt_off</span>
                <p>Nothing here with these filters.</p>
            </div>
        <?php endif; ?>
    </main>

    <script>
    (function () {
        var type = 'all', group = 'all';
        var rows = document.querySelectorAll('#historyList .ux-list-row');
        function apply() {
            var shown = 0;
            rows.forEach(function (r) {
                var ok = (type === 'all' || r.dataset.type === type) && (group === 'all' || r.dataset.group === group);
                r.hidden = !ok; if (ok) { shown++; }
            });
            var empty = document.getElementById('historyEmpty');
            if (empty) { empty.hidden = shown !== 0 || rows.length === 0; }
        }
        document.querySelectorAll('.ux-tabs button').forEach(function (b) {
            b.addEventListener('click', function () {
                document.querySelectorAll('.ux-tabs button').forEach(function (x) { x.setAttribute('aria-selected', 'false'); });
                b.setAttribute('aria-selected', 'true'); type = b.dataset.type; apply();
            });
        });
        document.querySelectorAll('.ux-chip').forEach(function (c) {
            c.addEventListener('click', function () {
                document.querySelectorAll('.ux-chip').forEach(function (x) { x.classList.remove('is-on'); x.setAttribute('aria-pressed', 'false'); });
                c.classList.add('is-on'); c.setAttribute('aria-pressed', 'true'); group = c.dataset.group; apply();
            });
        });
    })();
    </script>
</body>
</html>
