<?php
$groups = ['available' => 0, 'reserved' => 0, 'inuse' => 0, 'offline' => 0];
foreach ($machines as $m) {
    $groups[machine_status((string) $m['status'])['group']]++;
}
$os = $orderSummary ?? [];
$kpis = [
    ['Revenue from washes', money($revenue['total_revenue'] ?? 0), 'All completed machine bookings', 'money'],
    ['Bookings today', (int) ($bookingCount['today_bookings'] ?? 0), 'Machine bookings since midnight', 'washer'],
    ['Active pickup orders', (int) ($os['active_orders'] ?? 0), (int) ($os['unpaid_active_orders'] ?? 0) . ' not paid yet', 'truck'],
    ['Customers', (int) ($userCount['total_users'] ?? 0), 'Registered accounts', 'users'],
];
$hour = (int) date('G');
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover">
    <title>Overview - Jamoon Laundry admin</title>
    <link rel="icon" href="assets/images/logo.png">
</head>
<body class="jm page-admin-home">
<?php require APP_PATH . '/Views/partials/shell.php'; ?>

<main class="jm-page jm-stack">
    <div class="jm-section-head" style="margin:0;align-items:center">
        <div>
            <h1>Overview</h1>
            <p class="jm-muted jm-small"><?php echo e(date('l j F Y')); ?> · updates every minute</p>
        </div>
        <button type="button" class="jm-btn" id="addMachine"><?php echo icon('plus'); ?> Add machine</button>
    </div>

    <div class="jm-kpis">
        <?php foreach ($kpis as [$label, $value, $hint, $ic]): ?>
            <div class="jm-kpi">
                <span class="jm-kpi__icon"><?php echo icon($ic); ?></span>
                <span class="jm-kpi__label"><?php echo e($label); ?></span>
                <strong class="jm-kpi__value"><?php echo e((string) $value); ?></strong>
                <span class="jm-kpi__hint"><?php echo e($hint); ?></span>
            </div>
        <?php endforeach; ?>
    </div>

    <section aria-labelledby="boardTitle">
        <div class="jm-section-head">
            <h2 id="boardTitle">Machines right now</h2>
            <span class="jm-small jm-muted">
                <span class="jm-status jm-status--available"><?php echo $groups['available']; ?> free</span>
                <span class="jm-status jm-status--reserved"><?php echo $groups['reserved']; ?> reserved</span>
                <span class="jm-status jm-status--inuse"><?php echo $groups['inuse']; ?> in use</span>
                <span class="jm-status jm-status--offline"><?php echo $groups['offline']; ?> off</span>
            </span>
        </div>

        <?php if (empty($machines)): ?>
            <div class="jm-empty"><h2>No machines yet</h2><p>Add your first machine to start taking bookings.</p></div>
        <?php else: ?>
            <ul class="jm-board">
                <?php foreach ($machines as $m): ?>
                    <?php
                    $st = machine_status((string) $m['status']);
                    $end = $m['status'] === 'In progress' ? (int) $m['end_ts'] : ($m['status'] === 'Waiting' ? (int) $m['hold_end_ts'] : 0);
                    $busy = in_array($m['status'], ['In progress', 'Waiting'], true);
                    $off = $m['status'] === 'Out of service';
                    ?>
                    <li class="jm-board__item">
                        <img src="<?php echo e($m['machine_images']); ?>" alt="">
                        <div class="jm-board__main">
                            <div class="jm-board__title">
                                <strong><?php echo e($m['machine_name']); ?></strong>
                                <span class="jm-status <?php echo e($st['class']); ?>"><?php echo e($st['label']); ?></span>
                            </div>
                            <span class="jm-small jm-muted"><?php echo e(rtrim(rtrim((string) $m['capacity'], '0'), '.')); ?> kg · <?php echo (int) $m['washing_time']; ?> min · <?php echo e(money($m['price_per_use'])); ?> · S/N <?php echo e($m['serial_number']); ?></span>
                            <?php if ($busy && $end > 0): ?>
                                <span class="jm-small"><?php echo e($m['booking_username'] ?? ''); ?> · <?php echo $m['status'] === 'In progress' ? 'done in' : 'must start within'; ?>
                                    <strong data-countdown data-end="<?php echo $end; ?>" data-on-zero="reload">--:--</strong></span>
                            <?php endif; ?>
                        </div>
                        <div class="jm-board__actions">
                            <button type="button" class="jm-btn jm-btn--secondary jm-btn--sm" data-edit='<?php echo e(json_encode([
                                'machine_name' => $m['machine_name'], 'serial_number' => $m['serial_number'],
                                'capacity' => $m['capacity'], 'price_per_use' => $m['price_per_use'],
                                'washing_time' => $m['washing_time'], 'image' => $m['machine_images'],
                            ])); ?>'><?php echo icon('edit'); ?> Edit</button>
                            <?php if (!$busy): ?>
                                <button type="button" class="jm-btn <?php echo $off ? 'jm-btn--secondary' : 'jm-btn--danger'; ?> jm-btn--sm"
                                        data-status-machine="<?php echo e($m['machine_name']); ?>" data-new-status="<?php echo $off ? 'Available' : 'Out of service'; ?>">
                                    <?php echo icon('power'); ?> <?php echo $off ? 'Back in service' : 'Out of service'; ?>
                                </button>
                            <?php endif; ?>
                        </div>
                    </li>
                <?php endforeach; ?>
            </ul>
        <?php endif; ?>
    </section>

    <section aria-labelledby="ordersTitle">
        <div class="jm-section-head">
            <h2 id="ordersTitle">Latest pickup orders</h2>
            <a href="admin_orders.php">Manage orders</a>
        </div>
        <?php if (empty($recentOrders)): ?>
            <div class="jm-empty"><p>No pickup orders yet.</p></div>
        <?php else: ?>
            <ul class="jm-list">
                <?php foreach ($recentOrders as $o): ?>
                    <li>
                        <a class="jm-row" href="admin_orders.php">
                            <span class="jm-row__thumb"><?php echo icon($o['fulfillment_type'] === 'pickup_delivery' ? 'truck' : 'store'); ?></span>
                            <span>
                                <span class="jm-row__title"><?php echo e($o['username']); ?> · <?php echo e($o['quantity_kg']); ?> kg</span><br>
                                <span class="jm-row__meta"><?php echo e($o['order_reference']); ?> · <?php echo e(date('j M, H:i', strtotime((string) $o['scheduled_at']))); ?></span>
                            </span>
                            <span class="jm-row__end">
                                <span class="jm-row__amount"><?php echo e(money($o['price_estimate'])); ?></span>
                                <span class="jm-status <?php echo in_array($o['order_status'], ['Delivered'], true) ? 'jm-status--available' : ($o['order_status'] === 'Cancelled' ? 'jm-status--offline' : ($o['order_status'] === 'Scheduled' ? 'jm-status--reserved' : 'jm-status--inuse')); ?>"><?php echo e($o['order_status']); ?></span>
                            </span>
                        </a>
                    </li>
                <?php endforeach; ?>
            </ul>
        <?php endif; ?>
    </section>
</main>

<dialog class="jm-dialog" id="machineDialog" aria-labelledby="machineTitle">
    <form class="jm-dialog__body" id="machineForm" enctype="multipart/form-data">
        <h2 id="machineTitle">Add machine</h2>
        <input type="hidden" name="action" value="add_machine">
        <input type="hidden" name="old_machine_name" value="">
        <label class="jm-field"><span>Machine name</span><input type="text" name="machine_name" required></label>
        <label class="jm-field"><span>Serial number</span><input type="text" name="serial_number" required></label>
        <div class="jm-form-3">
            <label class="jm-field"><span>Capacity (kg)</span><input type="number" name="capacity" min="1" step="0.5" required></label>
            <label class="jm-field"><span>Price (THB)</span><input type="number" name="price_per_use" min="0" step="1" required></label>
            <label class="jm-field"><span>Time (min)</span><input type="number" name="washing_time" min="1" step="1" required></label>
        </div>
        <label class="jm-field">
            <span>Photo</span>
            <input type="file" name="machine_image" accept="image/*">
            <small id="photoHint">Required for a new machine. JPG, PNG or GIF.</small>
        </label>
        <p class="jm-alert jm-alert--error" id="machineError" hidden></p>
        <div class="jm-btn-row">
            <button type="button" class="jm-btn jm-btn--secondary" data-close>Cancel</button>
            <button type="submit" class="jm-btn" id="machineSave">Add machine</button>
        </div>
    </form>
</dialog>

<script>
(function () {
    var dialog = document.getElementById('machineDialog');
    var form = document.getElementById('machineForm');
    var err = document.getElementById('machineError');
    var save = document.getElementById('machineSave');

    function open(data) {
        form.reset(); err.hidden = true;
        var editing = !!data;
        form.action.value = editing ? 'edit' : 'add_machine';
        form.old_machine_name.value = editing ? data.machine_name : '';
        ['machine_name', 'serial_number', 'capacity', 'price_per_use', 'washing_time'].forEach(function (k) {
            form[k].value = editing ? data[k] : '';
        });
        form.machine_image.required = !editing;
        document.getElementById('photoHint').textContent = editing ? 'Leave empty to keep the current photo.' : 'Required for a new machine. JPG, PNG or GIF.';
        document.getElementById('machineTitle').textContent = editing ? 'Edit ' + data.machine_name : 'Add machine';
        save.textContent = editing ? 'Save changes' : 'Add machine';
        dialog.showModal();
    }
    document.getElementById('addMachine').addEventListener('click', function () { open(null); });
    document.querySelectorAll('[data-edit]').forEach(function (b) {
        b.addEventListener('click', function () { open(JSON.parse(b.getAttribute('data-edit'))); });
    });

    form.addEventListener('submit', function (e) {
        e.preventDefault();
        if (!form.reportValidity()) { return; }
        save.disabled = true;
        fetch('dashboard.php', { method: 'POST', body: new FormData(form), headers: { 'Accept': 'application/json' } })
            .then(function (r) { return r.json(); })
            .then(function (r) {
                if (!r.success) { throw new Error(r.error || 'Could not save'); }
                window.location.reload();
            })
            .catch(function (x) { err.textContent = x.message; err.hidden = false; save.disabled = false; });
    });

    document.querySelectorAll('[data-status-machine]').forEach(function (b) {
        b.addEventListener('click', function () {
            var name = b.getAttribute('data-status-machine'), status = b.getAttribute('data-new-status');
            var msg = status === 'Available' ? 'Put ' + name + ' back in service?' : 'Take ' + name + ' out of service? Customers won\u2019t see it until you put it back.';
            if (!window.confirm(msg)) { return; }
            jmPost('dashboard.php', { action: 'toggle_status', machine_name: name, new_status: status })
                .then(function (r) { if (!r.success) { throw new Error(r.error); } window.location.reload(); })
                .catch(function (x) { window.alert(x.message || 'Could not change the status'); });
        });
    });

    // Keep the board fresh while no dialog is open.
    setInterval(function () { if (!dialog.open) { window.location.reload(); } }, 60000);
})();
</script>
</body>
</html>
