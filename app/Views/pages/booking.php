<?php
$navActive = 'home';
$isFree = $machine['status'] === 'Available';
$hasOtherBooking = $activeBooking !== null;
$otherUrl = $hasOtherBooking
    ? 'machine_status.php?machine=' . rawurlencode((string) $activeBooking['machine_name']) . '&booking_reference=' . rawurlencode((string) $activeBooking['booking_reference'])
    : '';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Book <?php echo e($machine['machine_name']); ?> - Jamoon Laundry</title>
    <link rel="icon" href="assets/images/logo.png">
</head>
<body class="page-booking">
    <?php require APP_PATH . '/Views/partials/user_header.php'; ?>

    <main class="ux-page is-narrow">
        <a class="ux-back" href="dashboard.php#machine-finder"><span class="material-icons" aria-hidden="true">arrow_back</span> All machines</a>

        <ol class="ux-stepper" aria-label="Booking progress">
            <li class="is-done">Choose</li>
            <li class="is-now" aria-current="step">Confirm</li>
            <li>Start</li>
            <li>Done</li>
        </ol>

        <section class="ux-card">
            <div class="ux-hero-machine">
                <div class="ux-machine-media">
                    <img src="<?php echo e($machine['machine_images']); ?>" alt="" onerror="this.remove()">
                    <span class="material-icons" aria-hidden="true">local_laundry_service</span>
                </div>
                <div>
                    <p class="ux-eyebrow">Self-service washer</p>
                    <h1><?php echo e($machine['machine_name']); ?></h1>
                    <p class="ux-muted"><?php echo $isFree ? 'Free right now' : 'Not available at the moment'; ?></p>
                </div>
            </div>

            <dl class="ux-summary">
                <div><dt>Capacity</dt><dd><?php echo e((string) (float) $machine['capacity']); ?> kg</dd></div>
                <div><dt>Wash time</dt><dd><?php echo (int) $machine['washing_time']; ?> min</dd></div>
                <div><dt>Price</dt><dd><?php echo e(number_format((float) $machine['price_per_use'])); ?> THB</dd></div>
            </dl>

            <div class="ux-note is-info">
                <span class="material-icons" aria-hidden="true">timer</span>
                <span>After you confirm, the machine is held for you for <strong>30 minutes</strong>. Go to the machine, load your clothes and tap <strong>Start</strong>. If you don't start in time, the booking is released.</span>
            </div>

            <div class="ux-total">
                <span>Total to pay at the shop</span>
                <strong><?php echo e(number_format((float) $machine['price_per_use'])); ?> THB</strong>
            </div>

            <div id="bookingError" class="ux-error" role="alert" hidden></div>

            <?php if ($hasOtherBooking): ?>
                <div class="ux-note">
                    <span class="material-icons" aria-hidden="true">info</span>
                    <span>You already have an active booking on <strong><?php echo e($activeBooking['machine_name']); ?></strong>. Finish or cancel it first.</span>
                </div>
                <a class="ux-btn is-big" href="<?php echo e($otherUrl); ?>">Go to my <?php echo e($activeBooking['machine_name']); ?> booking</a>
            <?php elseif ($isFree): ?>
                <button type="button" class="ux-btn is-big" id="confirmBooking">Confirm booking</button>
            <?php else: ?>
                <button type="button" class="ux-btn is-big" disabled>Machine not available</button>
                <a class="ux-btn is-outline" href="dashboard.php#machine-finder">Choose another machine</a>
            <?php endif; ?>
        </section>
    </main>

    <script>
    (function () {
        var btn = document.getElementById('confirmBooking');
        if (!btn) { return; }
        var machine = <?php echo json_encode((string) $machine['machine_name'], JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP); ?>;
        var errorBox = document.getElementById('bookingError');
        btn.addEventListener('click', function () {
            btn.disabled = true;
            btn.textContent = 'Booking…';
            errorBox.hidden = true;
            var body = new URLSearchParams({ action: 'create_booking', machine_name: machine });
            fetch('booking.php', { method: 'POST', headers: { 'Content-Type': 'application/x-www-form-urlencoded' }, body: body })
                .then(function (r) { return r.json(); })
                .then(function (res) {
                    if (res.success) {
                        window.location.href = 'machine_status.php?machine=' + encodeURIComponent(machine)
                            + '&booking_reference=' + encodeURIComponent(res.booking_reference) + '&new=1';
                        return;
                    }
                    errorBox.textContent = res.error || 'Could not book this machine.';
                    errorBox.hidden = false;
                    btn.disabled = false;
                    btn.textContent = 'Confirm booking';
                })
                .catch(function () {
                    errorBox.textContent = 'Network error. Please try again.';
                    errorBox.hidden = false;
                    btn.disabled = false;
                    btn.textContent = 'Confirm booking';
                });
        });
    })();
    </script>
</body>
</html>
