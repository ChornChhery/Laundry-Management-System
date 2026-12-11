<?php
$navActive = 'home';
$state = $booking ? (string) $booking['usage_status'] : 'none';
$machineName = (string) ($machine['machine_name'] ?? ($booking['machine_name'] ?? ''));
$washSeconds = max(60, (int) ($booking['washing_time'] ?? $machine['washing_time'] ?? 1) * 60);
$deadline = 0;
$total = 1;
if ($state === 'Waiting') {
    $deadline = (int) $booking['booked_ts'] + 30 * 60;
    $total = 30 * 60;
} elseif ($state === 'In progress') {
    $deadline = (int) $booking['end_ts'];
    $total = $washSeconds;
}
$steps = ['Choose', 'Confirm', 'Start', 'Done'];
$stepIndex = ['Waiting' => 2, 'In progress' => 3, 'Completed' => 4][$state] ?? 1;
$machineFree = ($machine['status'] ?? '') === 'Available';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo e($machineName); ?> - Jamoon Laundry</title>
    <link rel="icon" href="assets/images/logo.png">
</head>
<body class="page-machine-status">
    <?php require APP_PATH . '/Views/partials/user_header.php'; ?>

    <main class="ux-page is-narrow">
        <a class="ux-back" href="dashboard.php"><span class="material-icons" aria-hidden="true">arrow_back</span> Home</a>

        <?php if ($booking): ?>
            <ol class="ux-stepper" aria-label="Booking progress">
                <?php foreach ($steps as $i => $label):
                    $cls = $i < $stepIndex - 1 || ($state === 'Completed') ? 'is-done' : ($i === $stepIndex - 1 ? 'is-now' : '');
                ?>
                    <li class="<?php echo $cls; ?>"<?php echo $cls === 'is-now' ? ' aria-current="step"' : ''; ?>><?php echo $label; ?></li>
                <?php endforeach; ?>
            </ol>
        <?php endif; ?>

        <?php if ($isNew && $state === 'Waiting'): ?>
            <div class="flash flash-success" role="status">Booked! <?php echo e($machineName); ?> is held for you for 30 minutes.</div>
        <?php endif; ?>

        <section class="ux-card">
            <div class="ux-hero-machine">
                <div class="ux-machine-media">
                    <img src="<?php echo e((string) ($machine['machine_images'] ?? '')); ?>" alt="" onerror="this.remove()">
                    <span class="material-icons" aria-hidden="true">local_laundry_service</span>
                </div>
                <div>
                    <p class="ux-eyebrow">
                        <?php echo [
                            'Waiting' => 'Reserved for you',
                            'In progress' => 'Washing',
                            'Completed' => 'Finished',
                            'Incomplete' => 'Booking released',
                        ][$state] ?? ($machineFree ? 'Free now' : 'In use'); ?>
                    </p>
                    <h1><?php echo e($machineName); ?></h1>
                    <p class="ux-muted">
                        <?php echo e((string) (float) ($machine['capacity'] ?? $booking['capacity'] ?? 0)); ?> kg ·
                        <?php echo (int) ($machine['washing_time'] ?? $booking['washing_time'] ?? 0); ?> min ·
                        <?php echo e(number_format((float) ($booking['amount'] ?? $machine['price_per_use'] ?? 0))); ?> THB
                    </p>
                </div>
            </div>

            <?php if ($state === 'Waiting' || $state === 'In progress'): ?>
                <div class="ux-timer" data-deadline="<?php echo $deadline; ?>" data-total="<?php echo $total; ?>" data-now="<?php echo time(); ?>">
                    <div class="ux-ring <?php echo $state === 'Waiting' ? 'is-hold' : ''; ?>" style="--p:0">
                        <div class="ux-ring-inner">
                            <span class="ux-ring-time" data-countdown>--:--</span>
                            <span class="ux-ring-label"><?php echo $state === 'Waiting' ? 'left to start' : 'until done'; ?></span>
                        </div>
                    </div>
                    <?php if ($state === 'In progress'): ?>
                        <p class="ux-muted">Ready at <strong><?php echo date('g:i A', (int) $booking['end_ts']); ?></strong>. You can leave this page — the countdown is on your home screen too.</p>
                    <?php endif; ?>
                </div>
            <?php endif; ?>

            <?php if ($state === 'Waiting'): ?>
                <ol class="ux-how" style="list-style:none;margin:0;display:flex;flex-direction:column;gap:10px">
                    <li style="display:flex;gap:10px"><span class="ux-step">1</span><span>Go to <strong><?php echo e($machineName); ?></strong> and load your clothes.</span></li>
                    <li style="display:flex;gap:10px"><span class="ux-step">2</span><span>Pay <strong><?php echo e(number_format((float) $booking['amount'])); ?> THB</strong> at the counter.</span></li>
                    <li style="display:flex;gap:10px"><span class="ux-step">3</span><span>Tap <strong>Start washing</strong> below.</span></li>
                </ol>
                <div id="actionError" class="ux-error" role="alert" hidden></div>
                <button type="button" class="ux-btn is-big" id="startBtn">
                    <span class="material-icons" aria-hidden="true">play_arrow</span> Start washing
                </button>
                <button type="button" class="ux-btn is-danger" id="cancelBtn">Cancel booking</button>

            <?php elseif ($state === 'Completed'): ?>
                <div class="ux-timer">
                    <div class="ux-ring is-done" style="--p:100">
                        <div class="ux-ring-inner">
                            <span class="material-icons" style="font-size:56px;color:#16a34a" aria-hidden="true">check_circle</span>
                            <span class="ux-ring-label">Wash complete</span>
                        </div>
                    </div>
                    <p><strong>Your laundry is ready.</strong> Please collect it so the next customer can use the machine.</p>
                </div>
                <div class="ux-actions-row">
                    <a class="ux-btn is-outline" href="dashboard.php">Home</a>
                    <a class="ux-btn" href="dashboard.php#machine-finder">Book again</a>
                </div>

            <?php elseif ($state === 'Incomplete'): ?>
                <div class="ux-note">
                    <span class="material-icons" aria-hidden="true">info</span>
                    <span>This booking was cancelled or not started within 30 minutes, so the machine was released. You were not charged.</span>
                </div>
                <a class="ux-btn" href="dashboard.php#machine-finder">Book a machine</a>

            <?php elseif ($state === 'none'): ?>
                <?php if ($machineFree): ?>
                    <a class="ux-btn is-big" href="booking.php?machine=<?php echo rawurlencode($machineName); ?>">Book this machine</a>
                <?php else: ?>
                    <div class="ux-note is-info">
                        <span class="material-icons" aria-hidden="true">hourglass_top</span>
                        <span>Someone is using this machine right now. Pick another free machine or check back soon.</span>
                    </div>
                    <a class="ux-btn" href="dashboard.php#machine-finder">See free machines</a>
                <?php endif; ?>
            <?php endif; ?>
        </section>
    </main>

    <script>
    (function () {
        var timer = document.querySelector('.ux-timer[data-deadline]');
        if (timer) {
            var deadline = +timer.dataset.deadline, total = +timer.dataset.total;
            var skew = Date.now() / 1000 - (+timer.dataset.now);
            var ring = timer.querySelector('.ux-ring'), out = timer.querySelector('[data-countdown]');
            var tick = function () {
                var left = Math.max(0, Math.round(deadline - (Date.now() / 1000 - skew)));
                var m = Math.floor(left / 60), s = left % 60;
                out.textContent = (m < 10 ? '0' : '') + m + ':' + (s < 10 ? '0' : '') + s;
                ring.style.setProperty('--p', Math.min(100, 100 * (1 - left / total)).toFixed(1));
                if (left === 0) { clearInterval(id); setTimeout(function () { location.reload(); }, 2500); }
            };
            var id = setInterval(tick, 1000); tick();
        }

        var ref = <?php echo json_encode((string) ($booking['booking_reference'] ?? ''), JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP); ?>;
        var errorBox = document.getElementById('actionError');
        function send(action, btn, busyText, onOk) {
            var original = btn.innerHTML;
            btn.disabled = true; btn.textContent = busyText;
            fetch('machine_status.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                body: new URLSearchParams({ action: action, booking_reference: ref })
            })
            .then(function (r) { return r.json(); })
            .then(function (res) {
                if (res.success) { onOk(); return; }
                errorBox.textContent = res.error || 'Something went wrong.'; errorBox.hidden = false;
                btn.disabled = false; btn.innerHTML = original;
            })
            .catch(function () {
                errorBox.textContent = 'Network error. Please try again.'; errorBox.hidden = false;
                btn.disabled = false; btn.innerHTML = original;
            });
        }
        var startBtn = document.getElementById('startBtn');
        if (startBtn) {
            startBtn.addEventListener('click', function () {
                send('start_washing', startBtn, 'Starting…', function () { location.href = location.pathname + location.search.replace(/&?new=1/, ''); });
            });
        }
        var cancelBtn = document.getElementById('cancelBtn');
        if (cancelBtn) {
            cancelBtn.addEventListener('click', function () {
                if (!confirm('Cancel this booking? The machine will be released for other customers.')) { return; }
                send('cancel_booking', cancelBtn, 'Cancelling…', function () { location.href = 'dashboard.php'; });
            });
        }
    })();
    </script>
</body>
</html>
