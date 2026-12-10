<?php
$tabs = [
    'active'    => ['label' => 'Active', 'count' => $counts['active']],
    'all'       => ['label' => 'All', 'count' => $counts['all']],
    'delivered' => ['label' => 'Delivered', 'count' => $counts['delivered']],
    'cancelled' => ['label' => 'Cancelled', 'count' => $counts['cancelled']],
];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Service Orders - Jamoon Laundry</title>
    <link rel="stylesheet" href="https://fonts.googleapis.com/icon?family=Material+Icons">
    <link rel="icon" href="assets/images/logo.png">
</head>
<body class="page-admin page-admin-orders">
    <header class="header">
        <div class="logo">
            <img src="assets/images/logo.png" alt="Jamoon Laundry">
        </div>
        <nav class="nav-menu" id="primary-nav" aria-label="Primary">
            <a href="dashboard.php">Home</a>
            <a href="admin.php#machines">Machines</a>
            <a href="admin.php#users">Users</a>
            <a href="admin_orders.php" aria-current="page">Orders</a>
            <a href="admin.php#reports">Reports</a>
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

    <main class="admin-orders-container">
        <div class="page-heading admin-orders-heading">
            <div>
                <span class="eyebrow">Operations</span>
                <h1>Service orders</h1>
                <p>Move pickup and delivery orders through the laundry workflow.</p>
            </div>
            <a class="return-button" href="admin.php">Back to operations</a>
        </div>

        <div class="order-filter-tabs" role="tablist" aria-label="Order filters">
            <?php foreach ($tabs as $key => $tab): ?>
                <a
                    class="filter-button <?php echo $filter === $key ? 'active' : ''; ?>"
                    href="admin_orders.php?filter=<?php echo rawurlencode($key); ?>"
                    role="tab"
                    aria-selected="<?php echo $filter === $key ? 'true' : 'false'; ?>"
                >
                    <?php echo e($tab['label']); ?>
                    <span class="count"><?php echo (int) $tab['count']; ?></span>
                </a>
            <?php endforeach; ?>
        </div>

        <?php if (empty($orders)): ?>
            <div class="admin-orders-empty">
                <span class="material-icons" aria-hidden="true">inbox</span>
                <h2>No orders in this view</h2>
                <p>New pickup and delivery orders will appear here as customers book them.</p>
            </div>
        <?php else: ?>
            <div class="order-queue">
                <?php foreach ($orders as $order): ?>
                    <article class="order-card" id="order-<?php echo e($order['order_reference']); ?>" data-reference="<?php echo e($order['order_reference']); ?>">
                        <div class="order-card-head">
                            <div>
                                <span class="order-reference"><?php echo e($order['order_reference']); ?></span>
                                <h2><?php echo e($order['service_name']); ?></h2>
                                <p><?php echo e($order['username']); ?> · <?php echo $order['fulfillment_type'] === 'pickup_delivery' ? 'Pickup & delivery' : 'Drop off at store'; ?></p>
                            </div>
                            <span class="order-status <?php echo $order['order_status'] === 'Cancelled' ? 'is-cancelled' : (in_array($order['order_status'], ['Delivered'], true) ? 'is-closed' : 'is-open'); ?>">
                                <?php echo e($order['status_label']); ?>
                            </span>
                        </div>

                        <div class="order-details">
                            <div><span>Scheduled</span><strong><?php echo date('D, M j · g:i A', strtotime((string) $order['scheduled_at'])); ?></strong></div>
                            <div><span>Weight</span><strong><?php echo e($order['quantity_kg']); ?> kg</strong></div>
                            <div><span>Estimated total</span><strong><?php echo number_format((float) $order['price_estimate'], 2); ?> THB</strong></div>
                            <div><span>Ready by</span><strong><?php echo $order['estimated_ready']->format('D, M j · g:i A'); ?></strong></div>
                        </div>

                        <?php if (!empty($order['pickup_address'])): ?>
                            <div class="order-address">
                                <span class="material-icons" aria-hidden="true">location_on</span>
                                <p><?php echo nl2br(e((string) $order['pickup_address'])); ?></p>
                            </div>
                        <?php endif; ?>

                        <?php if (!empty($order['notes'])): ?>
                            <div class="order-note">
                                <span class="material-icons" aria-hidden="true">sticky_note_2</span>
                                <p><?php echo nl2br(e((string) $order['notes'])); ?></p>
                            </div>
                        <?php endif; ?>

                        <form class="order-status-form" method="POST" action="admin_orders.php">
                            <?php echo \App\Core\Csrf::field(); ?>
                            <input type="hidden" name="action" value="update_order_status">
                            <input type="hidden" name="order_reference" value="<?php echo e($order['order_reference']); ?>">
                            <div class="order-status-controls">
                                <label>
                                    <span>Update status</span>
                                    <select name="status">
                                        <?php foreach ($service->statuses() as $status): ?>
                                            <?php if ($order['fulfillment_type'] === 'drop_off' && $status === 'Out for delivery') { continue; } ?>
                                            <option value="<?php echo e($status); ?>" <?php echo $order['order_status'] === $status ? 'selected' : ''; ?>>
                                                <?php echo e($service->statusLabel($status, (string) $order['fulfillment_type'])); ?>
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                </label>
                                <label>
                                    <span>Payment</span>
                                    <select name="payment_status">
                                        <?php foreach (['unpaid' => 'Unpaid', 'paid' => 'Paid', 'refunded' => 'Refunded'] as $value => $label): ?>
                                            <option value="<?php echo e($value); ?>" <?php echo $order['payment_status'] === $value ? 'selected' : ''; ?>><?php echo e($label); ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                </label>
                                <label class="order-note-field">
                                    <span>Note <small>(optional)</small></span>
                                    <input type="text" name="note" maxlength="255" placeholder="e.g. Driver collected the bag">
                                </label>
                                <button type="submit" class="admin-button">Save changes</button>
                            </div>
                        </form>
                    </article>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </main>

    <script>
    document.querySelectorAll('.order-status-form').forEach(function (form) {
        form.addEventListener('submit', function (event) {
            event.preventDefault();
            const button = form.querySelector('button[type="submit"]');
            const original = button.textContent;
            button.disabled = true;
            button.textContent = 'Saving...';

            fetch('admin_orders.php', {
                method: 'POST',
                body: new FormData(form)
            })
            .then(function (response) { return response.json(); })
            .then(function (result) {
                if (!result.success) {
                    throw new Error(result.error || 'Could not update this order.');
                }
                window.location.reload();
            })
            .catch(function (error) {
                alert(error.message);
                button.disabled = false;
                button.textContent = original;
            });
        });
    });
    </script>
</body>
</html>
