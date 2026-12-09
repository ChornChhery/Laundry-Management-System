<?php
$selectedService = (string) ($old['service_type'] ?? 'wash_fold');
$selectedFulfillment = (string) ($old['fulfillment_type'] ?? 'pickup_delivery');
$quantity = (string) ($old['quantity_kg'] ?? '3');
$selectedSlot = (string) ($old['scheduled_at'] ?? '');
$pickupAddress = (string) ($old['pickup_address'] ?? '');
$deliveryAddress = (string) ($old['delivery_address'] ?? '');
$notes = (string) ($old['notes'] ?? '');
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Schedule Pickup - Jamoon Laundry</title>
    <link rel="stylesheet" href="https://fonts.googleapis.com/icon?family=Material+Icons">
    <link rel="icon" href="assets/images/logo.png">
</head>
<body class="page-service-booking">
    <header class="header">
        <div class="logo">
            <img src="assets/images/logo.png" alt="Jamoon Laundry">
        </div>
        <nav class="nav-menu" id="primary-nav" aria-label="Primary">
            <a href="dashboard.php">Home</a>
            <a href="service_booking.php" aria-current="page">Book pickup</a>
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

    <main class="service-booking-container">
        <div class="page-topbar">
            <a class="back-link" href="dashboard.php">Back to home</a>
        </div>

        <div class="page-heading service-booking-heading">
            <span class="eyebrow">Full-service laundry</span>
            <h1>We pick up, wash, and return it.</h1>
            <p>Choose a service, tell us how much laundry you have, and pick a time that works for you.</p>
        </div>

        <?php if ($error): ?>
            <div class="form-alert" role="alert"><?php echo e($error); ?></div>
        <?php endif; ?>

        <form method="POST" action="service_booking.php" class="service-booking-form" id="serviceBookingForm" novalidate>
            <?php echo \App\Core\Csrf::field(); ?>
            <input type="hidden" name="action" value="create_service_order">

            <div class="service-booking-layout">
                <div class="service-booking-main">
                    <section class="form-section">
                        <div class="section-kicker">01</div>
                        <div class="section-copy">
                            <h2>Choose your service</h2>
                            <p>Pick the care your laundry needs. You can confirm the final weight at handover.</p>
                        </div>

                        <div class="service-options" role="radiogroup" aria-label="Laundry service">
                            <?php foreach ($serviceTypes as $serviceType): ?>
                                <label class="service-option">
                                    <input
                                        type="radio"
                                        name="service_type"
                                        value="<?php echo e($serviceType['code']); ?>"
                                        data-name="<?php echo e($serviceType['name']); ?>"
                                        data-price="<?php echo e($serviceType['price_per_kg']); ?>"
                                        data-min="<?php echo e($serviceType['min_kg']); ?>"
                                        data-turnaround="<?php echo e($serviceType['turnaround_hours']); ?>"
                                        <?php echo $selectedService === $serviceType['code'] ? 'checked' : ''; ?>
                                    >
                                    <span class="service-option-body">
                                        <span class="service-option-icon material-icons" aria-hidden="true">
                                            <?php echo $serviceType['code'] === 'dry_clean' ? 'dry_cleaning' : ($serviceType['code'] === 'ironing' ? 'iron' : 'local_laundry_service'); ?>
                                        </span>
                                        <span class="service-option-copy">
                                            <strong><?php echo e($serviceType['name']); ?></strong>
                                            <span><?php echo e($serviceType['description']); ?></span>
                                        </span>
                                        <span class="service-option-price">
                                            <?php echo number_format((float) $serviceType['price_per_kg'], 0); ?> THB/kg
                                            <small>Min <?php echo e($serviceType['min_kg']); ?> kg</small>
                                        </span>
                                    </span>
                                </label>
                            <?php endforeach; ?>
                        </div>

                        <div class="field-row">
                            <div class="field-group">
                                <label class="field-label" for="quantity_kg">Estimated weight</label>
                                <div class="input-with-suffix">
                                    <input
                                        id="quantity_kg"
                                        name="quantity_kg"
                                        type="number"
                                        min="1"
                                        step="0.5"
                                        value="<?php echo e($quantity); ?>"
                                        inputmode="decimal"
                                        required
                                    >
                                    <span>kg</span>
                                </div>
                                <p class="field-hint" id="quantityHint">Enter the approximate weight of your laundry.</p>
                            </div>
                        </div>

                        <div class="field-group">
                            <label class="field-label" for="notes">Special instructions <span>(optional)</span></label>
                            <textarea id="notes" name="notes" rows="3" maxlength="1000" placeholder="Allergies, fabric care, or anything our team should know."><?php echo e($notes); ?></textarea>
                        </div>
                    </section>

                    <section class="form-section">
                        <div class="section-kicker">02</div>
                        <div class="section-copy">
                            <h2>How should we receive it?</h2>
                            <p>Choose pickup and delivery, or drop it off at the store yourself.</p>
                        </div>

                        <div class="fulfillment-options" role="radiogroup" aria-label="Handover method">
                            <label class="fulfillment-option">
                                <input type="radio" name="fulfillment_type" value="pickup_delivery" <?php echo $selectedFulfillment === 'pickup_delivery' ? 'checked' : ''; ?>>
                                <span class="fulfillment-option-body">
                                    <span class="material-icons" aria-hidden="true">local_shipping</span>
                                    <strong>Pickup &amp; delivery</strong>
                                    <span>We collect and return your laundry. +<?php echo number_format((float) $deliveryFee, 0); ?> THB</span>
                                </span>
                            </label>
                            <label class="fulfillment-option">
                                <input type="radio" name="fulfillment_type" value="drop_off" <?php echo $selectedFulfillment === 'drop_off' ? 'checked' : ''; ?>>
                                <span class="fulfillment-option-body">
                                    <span class="material-icons" aria-hidden="true">storefront</span>
                                    <strong>Drop off at store</strong>
                                    <span>Bring it in at your selected time. No delivery fee.</span>
                                </span>
                            </label>
                        </div>

                        <div class="address-fields" id="addressFields">
                            <div class="field-group">
                                <label class="field-label" for="pickup_address">Pickup address</label>
                                <textarea id="pickup_address" name="pickup_address" rows="2" placeholder="Building, street, area, and any access notes."><?php echo e($pickupAddress); ?></textarea>
                            </div>
                            <div class="field-group">
                                <label class="field-label" for="delivery_address">Delivery address <span>(leave blank to use pickup address)</span></label>
                                <textarea id="delivery_address" name="delivery_address" rows="2" placeholder="Only if delivery is somewhere else."><?php echo e($deliveryAddress); ?></textarea>
                            </div>
                        </div>
                    </section>

                    <section class="form-section">
                        <div class="section-kicker">03</div>
                        <div class="section-copy">
                            <h2>Pick a time</h2>
                            <p>Choose a pickup or drop-off window. We will confirm by phone if anything changes.</p>
                        </div>

                        <?php if (empty($slotGroups)): ?>
                            <div class="form-alert" role="alert">
                                No pickup times are available right now. Please contact us and we will arrange a time.
                            </div>
                        <?php else: ?>
                            <div class="field-group">
                                <label class="field-label" for="scheduled_at">Pickup or drop-off window</label>
                                <select id="scheduled_at" name="scheduled_at" required>
                                    <option value="">Choose a time</option>
                                    <?php foreach ($slotGroups as $group): ?>
                                        <optgroup label="<?php echo e($group['label']); ?>">
                                            <?php foreach ($group['slots'] as $slot): ?>
                                                <option value="<?php echo e($slot['value']); ?>" <?php echo $selectedSlot === $slot['value'] ? 'selected' : ''; ?>>
                                                    <?php echo e($slot['label']); ?> · <?php echo (int) $slot['remaining']; ?> left
                                                </option>
                                            <?php endforeach; ?>
                                        </optgroup>
                                    <?php endforeach; ?>
                                </select>
                                <p class="field-hint">Times are held while you complete your order.</p>
                            </div>
                        <?php endif; ?>
                    </section>
                </div>

                <aside class="service-summary" aria-label="Order summary">
                    <div class="service-summary-card">
                        <span class="eyebrow">Your order</span>
                        <h2 id="summaryService">Wash &amp; Fold</h2>
                        <p class="summary-caption" id="summaryTurnaround">Ready in about 24 hours after pickup.</p>

                        <dl class="summary-list">
                            <div>
                                <dt>Weight</dt>
                                <dd id="summaryWeight">3 kg</dd>
                            </div>
                            <div>
                                <dt>Handover</dt>
                                <dd id="summaryFulfillment">Pickup &amp; delivery</dd>
                            </div>
                            <div>
                                <dt>Time</dt>
                                <dd id="summarySlot">Choose a time</dd>
                            </div>
                            <div>
                                <dt>Base</dt>
                                <dd id="summaryBase">180.00 THB</dd>
                            </div>
                            <div>
                                <dt>Pickup fee</dt>
                                <dd id="summaryFee">50.00 THB</dd>
                            </div>
                        </dl>

                        <div class="summary-total">
                            <span>Estimated total</span>
                            <strong id="summaryTotal">230.00 THB</strong>
                        </div>

                        <p class="summary-note">Final price is confirmed after we weigh your laundry. No online payment is needed now.</p>

                        <button type="submit" class="confirm-button service-submit" <?php echo empty($slotGroups) ? 'disabled' : ''; ?>>
                            Confirm order
                        </button>
                        <p class="summary-safe"><span class="material-icons" aria-hidden="true">verified</span> Free cancellation before pickup</p>
                    </div>
                </aside>
            </div>
        </form>
    </main>

    <script>
    (function () {
        const form = document.getElementById('serviceBookingForm');
        if (!form) return;

        const serviceInputs = Array.from(form.querySelectorAll('input[name="service_type"]'));
        const fulfillmentInputs = Array.from(form.querySelectorAll('input[name="fulfillment_type"]'));
        const quantityInput = document.getElementById('quantity_kg');
        const scheduledSelect = document.getElementById('scheduled_at');
        const addressFields = document.getElementById('addressFields');
        const pickupAddress = document.getElementById('pickup_address');
        const deliveryAddress = document.getElementById('delivery_address');
        const quantityHint = document.getElementById('quantityHint');

        const summaryService = document.getElementById('summaryService');
        const summaryTurnaround = document.getElementById('summaryTurnaround');
        const summaryWeight = document.getElementById('summaryWeight');
        const summaryFulfillment = document.getElementById('summaryFulfillment');
        const summarySlot = document.getElementById('summarySlot');
        const summaryBase = document.getElementById('summaryBase');
        const summaryFee = document.getElementById('summaryFee');
        const summaryTotal = document.getElementById('summaryTotal');

        const deliveryFee = <?php echo json_encode((float) $deliveryFee); ?>;
        const money = new Intl.NumberFormat('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 });

        function selectedService() {
            return serviceInputs.find((input) => input.checked) || serviceInputs[0];
        }

        function selectedFulfillment() {
            return fulfillmentInputs.find((input) => input.checked) || fulfillmentInputs[0];
        }

        function updateFulfillment() {
            const isPickup = selectedFulfillment().value === 'pickup_delivery';
            addressFields.hidden = !isPickup;
            pickupAddress.required = isPickup;
            deliveryAddress.required = false;
            return isPickup;
        }

        function updateSummary() {
            const service = selectedService();
            const isPickup = updateFulfillment();
            const weight = Math.max(parseFloat(quantityInput.value) || 0, parseFloat(service.dataset.min) || 0);
            const base = weight * parseFloat(service.dataset.price || 0);
            const fee = isPickup ? deliveryFee : 0;
            const total = base + fee;

            summaryService.textContent = service.dataset.name;
            summaryTurnaround.textContent = 'Ready in about ' + service.dataset.turnaround + ' hours after handover.';
            summaryWeight.textContent = weight.toFixed(1).replace(/\.0$/, '') + ' kg';
            summaryFulfillment.textContent = isPickup ? 'Pickup & delivery' : 'Drop off at store';
            summaryBase.textContent = money.format(base) + ' THB';
            summaryFee.textContent = money.format(fee) + ' THB';
            summaryTotal.textContent = money.format(total) + ' THB';

            const min = parseFloat(service.dataset.min) || 0;
            quantityHint.textContent = 'Minimum ' + min + ' kg for ' + service.dataset.name + '.';
            quantityInput.min = String(min);

            if (scheduledSelect) {
                const option = scheduledSelect.options[scheduledSelect.selectedIndex];
                summarySlot.textContent = option && option.value ? option.textContent.trim().replace(/\s+·\s+\d+ left$/, '') : 'Choose a time';
            }
        }

        serviceInputs.forEach((input) => input.addEventListener('change', updateSummary));
        fulfillmentInputs.forEach((input) => input.addEventListener('change', updateSummary));
        quantityInput.addEventListener('input', updateSummary);
        if (scheduledSelect) {
            scheduledSelect.addEventListener('change', updateSummary);
        }

        form.addEventListener('submit', (event) => {
            const service = selectedService();
            const weight = parseFloat(quantityInput.value) || 0;
            const min = parseFloat(service.dataset.min) || 0;
            const isPickup = selectedFulfillment().value === 'pickup_delivery';

            if (weight < min) {
                event.preventDefault();
                quantityInput.setCustomValidity('Please enter at least ' + min + ' kg for ' + service.dataset.name + '.');
                quantityInput.reportValidity();
                return;
            }

            if (isPickup && pickupAddress.value.trim() === '') {
                event.preventDefault();
                pickupAddress.setCustomValidity('Please enter a pickup address.');
                pickupAddress.reportValidity();
                return;
            }

            if (scheduledSelect && scheduledSelect.value === '') {
                event.preventDefault();
                scheduledSelect.setCustomValidity('Please choose a pickup or drop-off time.');
                scheduledSelect.reportValidity();
                return;
            }

            quantityInput.setCustomValidity('');
            pickupAddress.setCustomValidity('');
            if (scheduledSelect) scheduledSelect.setCustomValidity('');
        });

        updateSummary();
    })();
    </script>
</body>
</html>
