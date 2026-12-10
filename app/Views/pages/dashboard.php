<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Jamoon Laundry Dashboard</title>
    <link rel="stylesheet" href="https://fonts.googleapis.com/icon?family=Material+Icons">
    <link rel="icon" href="assets/images/logo.png">
    </head>
<body class="page-dashboard">

    <header class="header">
        <div class="logo">
            <img src="assets/images/logo.png" alt="Jamoon Laundry">
        </div>
        <nav class="nav-menu" id="primary-nav" aria-label="Primary">
            <?php if ($isAdmin): ?>
                <a href="dashboard.php" aria-current="page">Home</a>
                <a href="admin.php#machines">Machines</a>
                <a href="admin_users.php">Users</a>
                <a href="admin_orders.php">Orders</a>
                <a href="admin.php#reports">Reports</a>
            <?php else: ?>
                <a href="dashboard.php" aria-current="page">Home</a>
                <a href="service_booking.php">Book pickup</a>
                <a href="about.php">About us</a>
                <a href="about.php#contact">Contact us</a>
                <a href="history.php">History</a>
            <?php endif; ?>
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

    <div class="dashboard-container">
        <?php if ($isAdmin): ?>

        <div class="admin-dashboard">
            <div class="admin-heading dashboard-heading">
                <h1>Overview</h1>
                <p>Monitor today's operations at a glance.</p>
            </div>

            <div class="stats-section">
                <div class="stat-card">
                    <h3>Total revenue</h3>
                    <div class="value"><?php echo number_format((float) ($revenue['total_revenue'] ?? 0)); ?> THB</div>
                </div>
                <div class="stat-card">
                    <h3>Total users</h3>
                    <div class="value"><?php echo $userCount['total_users']; ?></div>
                </div>
                <div class="stat-card">
                    <h3>Today's bookings</h3>
                    <div class="value"><?php echo $bookingCount['today_bookings']; ?></div>
                </div>
            </div>


            <div class="machine-management">
                <div class="section-header">
                    <h2>Machine management</h2>
                    <button onclick="showAddMachineModal()" class="admin-button">Add new machine</button>
                </div>
            </div>


            <div class="machines-grid">
                <?php foreach ($machines as $machine): ?>
                    <?php
                    $adminStatusClass = [
                        'Available' => 'status-available',
                        'In progress' => 'status-in-use',
                        'Waiting' => 'status-in-use',
                        'Out of service' => 'status-out-of-service',
                    ][$machine['status']] ?? 'status-muted';
                    ?>
                    <div class="machine-card" data-machine="<?php echo e($machine['machine_name']); ?>" data-status="<?php echo e($machine['status']); ?>">
                        <p class="machine-status <?php echo $adminStatusClass; ?>">
                                    <?php echo e($machine['status']); ?>
                        </p>
                        <img src="<?php echo e($machine['machine_images']); ?>" alt="<?php echo e($machine['machine_name']); ?>" class="machine-image">
                        <h2><?php echo e($machine['machine_name']); ?></h2>
                        <div class="machine-info">
                            <p>Serial: <?php echo e($machine['serial_number']); ?></p>
                            <p>Capacity: <?php echo e($machine['capacity']); ?> kg</p>
                            <p>Price: <?php echo e($machine['price_per_use']); ?> THB</p>
                            <p>Time: <?php echo e($machine['washing_time']); ?> min</p>
                    </div>

                    <div class="admin-controls">
                        <button onclick="editMachine(<?php echo e(json_encode((string) $machine['machine_name'])); ?>)" class="admin-button edit-btn">Edit</button>
                        <button onclick="showStatusChangeModal('<?php echo addslashes($machine['machine_name']); ?>', '<?php echo $machine['status']; ?>')" class="admin-button status-btn">Change status</button>
                        <button onclick="deleteMachine(<?php echo e(json_encode((string) $machine['machine_name'])); ?>)" class="admin-button delete-btn">Delete</button>
                    </div>

                </div>
                <?php endforeach; ?>
            </div>


            <div id="statusChangeModal" class="modal">
                <div class="modal-content">
                    <span class="close" onclick="closeStatusChangeModal()">×</span>
                    <h2>Change machine status</h2>
                    <div class="form-group">
                        <label for="statusSelect">Select new status</label>
                        <select id="statusSelect" name="statusSelect" class="custom-select">
                            <option value="Available">Available</option>
                            <option value="In use">In use</option>
                            <option value="Out of service">Out of service</option>
                        </select>
                    </div>
                    <input type="hidden" id="currentMachineName" name="currentMachineName" value="">
                    <div class="modal-buttons">
                        <button type="button" class="cancel-btn" onclick="closeStatusChangeModal()">Cancel</button>
                        <button type="button" class="submit-btn" onclick="confirmStatusChange()">Confirm</button>
                    </div>
                </div>
            </div>


            <div id="addMachineModal" class="modal">
                <div class="modal-content">
                    <span class="close" onclick="closeAddMachineModal()">×</span>
                    <h2>Add new machine</h2>

                    <form id="addMachineForm" method="POST" action="dashboard.php" enctype="multipart/form-data">
                        <?php echo \App\Core\Csrf::field(); ?>
                        <div class="form-group">
                            <label for="machine_name">Machine name</label>
                            <input type="text" id="machine_name" name="machine_name" required>
                        </div>

                        <div class="form-group">
                            <label for="serial_number">Serial number</label>
                            <input type="text" id="serial_number" name="serial_number" required>
                        </div>

                        <div class="form-group">
                            <label for="capacity">Capacity (kg)</label>
                            <input type="text" id="capacity" name="capacity" required>
                        </div>

                        <div class="form-group">
                            <label for="price_per_use">Price per use (THB)</label>
                            <input type="text" id="price_per_use" name="price_per_use" required>
                        </div>

                        <div class="form-group">
                            <label for="washing_time">Washing time (minutes)</label>
                            <input type="text" id="washing_time" name="washing_time" required>
                        </div>

                        <div class="form-group file-upload">
                            <label class="file-upload-label">
                                <span class="file-upload-icon material-icons" aria-hidden="true">upload_file</span>
                                <span class="file-upload-text">Upload machine photo</span>
                                <input type="file" name="machine_image" accept="image/*" required style="display: none;">
                            </label>
                            <div class="selected-file-name"></div>
                            <div class="image-preview">
                                <img src="data:image/gif;base64,R0lGODlhAQABAIAAAAAAAP///ywAAAAAAQABAAACAUwAOw==" alt="Preview">
                            </div>
                        </div>

                        <input type="hidden" name="action" value="add_machine">

                        <div class="modal-buttons">
                            <button type="button" class="cancel-btn" onclick="closeAddMachineModal()">Cancel</button>
                            <button type="submit" class="submit-btn">Add machine</button>
                        </div>
                    </form>
                </div>
            </div>

        </div>

        <?php else: ?>

        <div class="user-dashboard">

            <?php
            $displayName = $user['full_name'] ?: $user['username'];
            $hour = (int) date('G');
            $greeting = $hour < 12 ? 'Good morning' : ($hour < 18 ? 'Good afternoon' : 'Good evening');
            $hasActiveOrder = $activeServiceOrder !== null;
            ?>

            <section class="home-hub" aria-labelledby="home-hub-title">
                <div class="home-hub-head">
                    <div>
                        <span class="eyebrow"><?php echo e($greeting); ?></span>
                        <h1 id="home-hub-title"><?php echo e($displayName); ?></h1>
                        <p>What would you like to do with your laundry today?</p>
                    </div>
                    <a class="home-history-link" href="history.php">
                        <span class="material-icons" aria-hidden="true">history</span>
                        All orders
                    </a>
                </div>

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
                    <div class="live-card" data-deadline="<?php echo (int) $deadline; ?>" data-total="<?php echo (int) $total; ?>" data-now="<?php echo time(); ?>">
                        <div class="live-card-top">
                            <span class="live-card-label">Your laundry · <?php echo e($activeSelfBooking['machine_name']); ?> · <?php echo e((string) (float) $activeSelfBooking['capacity']); ?> kg</span>
                            <span class="live-card-chip"><?php echo $isRunning ? 'Washing' : 'Reserved'; ?></span>
                        </div>
                        <p class="live-card-time"><span data-countdown>--:--</span> <small><?php echo $isRunning ? 'left' : 'to start'; ?></small></p>
                        <div class="live-card-bar" aria-hidden="true"><span data-progress style="width:0%"></span></div>
                        <a href="<?php echo e($manageUrl); ?>"><?php echo $isRunning ? 'View status' : 'Start or cancel'; ?> &rarr;</a>
                    </div>
                    <script>
                    (function () {
                        var card = document.currentScript.previousElementSibling;
                        var deadline = +card.dataset.deadline, total = +card.dataset.total;
                        var skew = Date.now() / 1000 - (+card.dataset.now);
                        var out = card.querySelector('[data-countdown]'), bar = card.querySelector('[data-progress]');
                        function tick() {
                            var left = Math.max(0, Math.round(deadline - (Date.now() / 1000 - skew)));
                            var m = Math.floor(left / 60), s = left % 60;
                            out.textContent = (m < 10 ? '0' : '') + m + ':' + (s < 10 ? '0' : '') + s;
                            bar.style.width = Math.min(100, 100 * (1 - left / total)) + '%';
                            if (left === 0) { clearInterval(timer); setTimeout(function () { location.reload(); }, 3000); }
                        }
                        var timer = setInterval(tick, 1000); tick();
                    })();
                    </script>
                <?php endif; ?>

                <div class="home-actions">
                    <a class="home-action-card" href="#machine-finder">
                        <span class="home-action-icon material-icons" aria-hidden="true">local_laundry_service</span>
                        <span class="home-action-copy">
                            <strong>Reserve a machine</strong>
                            <span>Wash it yourself at the store.</span>
                        </span>
                        <span class="home-action-meta"><?php echo (int) $availableMachineCount; ?> available now</span>
                    </a>

                    <a class="home-action-card is-accent" href="service_booking.php">
                        <span class="home-action-icon material-icons" aria-hidden="true">local_shipping</span>
                        <span class="home-action-copy">
                            <strong>Schedule pickup</strong>
                            <span>We collect, wash, and return it.</span>
                        </span>
                        <span class="home-action-meta">From 40 THB/kg</span>
                    </a>
                </div>

                <?php if ($hasActiveOrder): ?>
                    <div class="home-active">
                        <div class="home-section-head">
                            <h2>Your laundry right now</h2>
                            <span class="live-status"><span class="live-dot" aria-hidden="true"></span> Live</span>
                        </div>

                        <?php if ($activeServiceOrder !== null): ?>
                            <div class="active-order-card">
                                <span class="active-order-icon material-icons" aria-hidden="true">local_shipping</span>
                                <div class="active-order-copy">
                                    <span class="eyebrow">Pickup & delivery</span>
                                    <h3><?php echo e($activeServiceOrder['service_name']); ?></h3>
                                    <p><?php echo e($activeServiceOrder['status_label']); ?> · <?php echo date('D, M j · g:i A', strtotime((string) $activeServiceOrder['scheduled_at'])); ?></p>
                                </div>
                                <a class="track-link" href="track.php?type=service&reference=<?php echo rawurlencode((string) $activeServiceOrder['order_reference']); ?>">Track order</a>
                            </div>
                        <?php endif; ?>

                    </div>
                <?php endif; ?>

                <?php if (!empty($recentServiceOrders)): ?>
                    <div class="home-recent">
                        <div class="home-section-head">
                            <h2>Recent service orders</h2>
                            <a href="history.php">View all</a>
                        </div>
                        <div class="home-recent-list">
                            <?php foreach ($recentServiceOrders as $recentOrder): ?>
                                <a class="recent-order" href="track.php?type=service&reference=<?php echo rawurlencode((string) $recentOrder['order_reference']); ?>">
                                    <span class="recent-order-icon material-icons" aria-hidden="true">receipt_long</span>
                                    <span class="recent-order-copy">
                                        <strong><?php echo e($recentOrder['service_name']); ?></strong>
                                        <small><?php echo e($recentOrder['status_label']); ?> · <?php echo date('M j, Y', strtotime((string) $recentOrder['scheduled_at'])); ?></small>
                                    </span>
                                    <span class="recent-order-price"><?php echo number_format((float) $recentOrder['price_estimate'], 0); ?> THB</span>
                                </a>
                            <?php endforeach; ?>
                        </div>
                    </div>
                <?php endif; ?>
            </section>

            <div class="smart-search-section" id="machine-finder">
                <div class="search-wizard-header">
                    <h1>Find a machine</h1>
                    <p>Tell us what you need and we'll match you with the right washer.</p>
                </div>


                <div class="quick-questions">
                    <div class="question-card" role="button" tabindex="0" onclick="selectQuestion('weight', this)">
                        <i class="material-icons">scale</i>
                        <div class="question-copy">
                            <h4>By weight</h4>
                            <p>I have X kg of clothes</p>
                        </div>
                    </div>
                    <div class="question-card" role="button" tabindex="0" onclick="selectQuestion('budget', this)">
                        <i class="material-icons">payments</i>
                        <div class="question-copy">
                            <h4>By budget</h4>
                            <p>I want to spend X THB</p>
                        </div>
                    </div>
                    <div class="question-card" role="button" tabindex="0" onclick="selectQuestion('time', this)">
                        <i class="material-icons">schedule</i>
                        <div class="question-copy">
                            <h4>By time</h4>
                            <p>I need it done in X mins</p>
                        </div>
                    </div>
                    <div class="question-card" role="button" tabindex="0" onclick="selectQuestion('available', this)">
                        <i class="material-icons">check_circle</i>
                        <div class="question-copy">
                            <h4>Available now</h4>
                            <p>Show me free machines</p>
                        </div>
                    </div>
                </div>


                <div class="smart-search-input">
                    <div class="search-input-container">
                        <div class="search-mode-indicator" id="searchMode">
                            <i class="material-icons">search</i>
                            <span>Search anything</span>
                        </div>
                        <input
                            type="text"
                            id="smartSearch"
                            placeholder="Try '7 kg clothes' or '50 THB' or 'quick wash'..."
                            autocomplete="off"
                        >
                        <button class="search-btn" onclick="performSmartSearch()">
                            <i class="material-icons">search</i>
                            Find
                        </button>
                    </div>


                    <div class="smart-suggestions" id="suggestions">
                        <div class="suggestion-title">Try these popular searches</div>
                        <div class="suggestion-chips">
                            <span class="suggestion-chip" onclick="applySuggestion('5 kg')">5 kg clothes</span>
                            <span class="suggestion-chip" onclick="applySuggestion('10 kg')">10 kg clothes</span>
                            <span class="suggestion-chip" onclick="applySuggestion('under 50')">Under 50 THB</span>
                            <span class="suggestion-chip" onclick="applySuggestion('quick')">Quick wash</span>
                            <span class="suggestion-chip" onclick="applySuggestion('available now')">Available now</span>
                        </div>
                    </div>
                </div>
            </div>


            <div class="recommendation-banner" id="recommendationBanner">
                <i class="material-icons">lightbulb</i>
                <div class="recommendation-content">
                    <h3 id="recommendationTitle">Perfect match found</h3>
                    <p id="recommendationText">Based on your search, we recommend these machines</p>
                    <span class="recommended-count" id="recommendedCount">3 machines found</span>
                </div>
                <i class="material-icons close-recommendation" onclick="closeRecommendation()">close</i>
            </div>


            <div class="filter-section">
                <button class="filter-button active" data-filter="all" onclick="filterMachines('all', this)">
                    <i class="material-icons">apps</i>
                    All
                    <span class="count" id="countAll"><?php echo count($machines); ?></span>
                </button>
                <button class="filter-button" data-filter="Available" onclick="filterMachines('Available', this)">
                    <i class="material-icons">check_circle</i>
                    Available
                    <span class="count" id="countAvailable"><?php echo count(array_filter($machines, fn($m) => $m['status'] === 'Available')); ?></span>
                </button>
                <button class="filter-button" data-filter="in-use" onclick="filterMachines('in-use', this)">
                    <i class="material-icons">hourglass_empty</i>
                    In use
                    <span class="count" id="countInUse"><?php echo count(array_filter($machines, fn($m) => $m['status'] === 'In progress' || $m['status'] === 'Waiting')); ?></span>
                </button>
            </div>


            <div class="results-header">
                <div class="results-count">
                    <span class="live-status"><span class="live-dot" aria-hidden="true"></span> Live availability</span>
                    <span>Showing <strong id="resultsCount"><?php echo count($machines); ?></strong> machines</span>
                </div>
                <div class="sort-dropdown">
                    <label for="sortSelect">Sort by</label>
                    <select id="sortSelect" onchange="sortMachines()">
                        <option value="default">Recommended</option>
                        <option value="capacity-low">Capacity: low to high</option>
                        <option value="capacity-high">Capacity: high to low</option>
                        <option value="price-low">Price: low to high</option>
                        <option value="price-high">Price: high to low</option>
                        <option value="time-low">Time: fastest first</option>
                    </select>
                </div>
            </div>


            <div class="machines-grid" id="machinesGrid">
                <?php foreach ($machines as $machine): ?>
                <div class="machine-card"
                     data-status="<?php echo e($machine['status']); ?>"
                     data-capacity="<?php echo e($machine['capacity']); ?>"
                     data-price="<?php echo e($machine['price_per_use']); ?>"
                     data-time="<?php echo e($machine['washing_time']); ?>"
                     data-name="<?php echo e(strtolower($machine['machine_name'])); ?>">
                    <a href="booking.php?machine=<?php echo urlencode($machine['machine_name']); ?>" class="machine-link">
                        <div class="machine-media">
                            <img src="<?php echo e($machine['machine_images']); ?>" alt="<?php echo e($machine['machine_name']); ?>" class="machine-image">
                            <p class="machine-status <?php echo $machine['status'] === 'Available' ? 'status-available' : ($machine['status'] === 'Out of service' ? 'status-out-of-service' : 'status-in-use'); ?>">
                                <?php echo e($machine['status']); ?>
                            </p>
                            <?php if ($machine['status'] === 'In progress' || $machine['status'] === 'Waiting'): ?>
                            <div class="machine-timer-display">
                                <span class="timer-label"><?php echo $machine['status'] === 'In progress' ? 'Ends in:' : 'Starts in:'; ?></span>
                                <span class="timer-value" id="timer_<?php echo preg_replace('/[^a-zA-Z0-9]/', '_', $machine['machine_name']); ?>_remaining">00:00</span>
                            </div>
                            <script>

                                document.addEventListener('DOMContentLoaded', function() {
                                    <?php if ($machine['status'] === 'In progress' && !empty($machine['end_time'])): ?>
                                        updateMachineTimer('<?php echo addslashes($machine['machine_name']); ?>', new Date('<?php echo $machine['end_time']; ?>').getTime());
                                    <?php elseif ($machine['status'] === 'Waiting' && !empty($machine['start_time'])): ?>
                                        updateReservationTimer('<?php echo addslashes($machine['machine_name']); ?>', new Date('<?php echo $machine['start_time']; ?>').getTime());
                                    <?php endif; ?>
                                });
                            </script>
                            <?php endif; ?>
                        </div>

                        <div class="machine-body">
                            <h3><?php echo e($machine['machine_name']); ?></h3>
                            <div class="machine-specs">
                                <div><span>Capacity</span><strong><?php echo e($machine['capacity']); ?> kg</strong></div>
                                <div><span>Price</span><strong><?php echo e($machine['price_per_use']); ?> THB</strong></div>
                                <div><span>Wash time</span><strong><?php echo (int) $machine['washing_time']; ?> min</strong></div>
                            </div>

                            <?php if ($machine['status'] === 'Available'): ?>
                                <span class="booking-button">Book now</span>
                            <?php else: ?>
                                <span class="booking-button is-disabled" aria-hidden="true">
                                    <?php
                                    switch($machine['status']) {
                                        case 'In progress':
                                            echo 'In use';
                                            break;
                                        case 'Waiting':
                                            echo 'Reserved';
                                            break;
                                        case 'Incomplete':
                                            echo 'Incomplete';
                                            break;
                                        case 'Completed':
                                            echo 'Completed';
                                            break;
                                        case 'Out of service':
                                            echo 'Out of service';
                                            break;
                                        default:
                                            echo 'In use';
                                            break;
                                    }
                                    ?>
                                </span>
                            <?php endif; ?>
                        </div>
                    </a>
                </div>
                <?php endforeach; ?>
            </div>


            <div class="empty-state" id="emptyState">
                <i class="material-icons">search_off</i>
                <h3>No machines found</h3>
                <p>We couldn't find any machines matching your criteria</p>
                <button class="reset-btn" onclick="resetSearch()">Reset search</button>
            </div>

        </div>
        <?php endif; ?>
    </div>

    <script>
        <?php if ($isAdmin): ?>

        function editMachine(machineName) {
            fetch(`dashboard.php?get_machine=${encodeURIComponent(machineName)}`, {
                headers: {
                    'Accept': 'application/json'
                }
            })
            .then(response => response.json())
            .then(machine => {
                if (machine.error) {
                    throw new Error(machine.error);
                }

                const form = document.getElementById('addMachineForm');
                form.setAttribute('enctype', 'multipart/form-data');
                form.setAttribute('method', 'POST');

                form.innerHTML = `
                    <div class="form-group">
                        <label for="machine_name">Machine name</label>
                        <input type="text" id="machine_name" name="machine_name" value="${machine.machine_name}" required>
                    </div>

                    <div class="form-group">
                        <label for="serial_number">Serial number</label>
                        <input type="text" id="serial_number" name="serial_number" value="${machine.serial_number}" required>
                    </div>

                    <div class="form-group">
                        <label for="capacity">Capacity (kg)</label>
                        <input type="text" id="capacity" name="capacity" value="${machine.capacity}" required>
                    </div>

                    <div class="form-group">
                        <label for="price_per_use">Price per use (THB)</label>
                        <input type="text" id="price_per_use" name="price_per_use" value="${machine.price_per_use}" required>
                    </div>

                    <div class="form-group">
                        <label for="washing_time">Washing time (minutes)</label>
                        <input type="text" id="washing_time" name="washing_time" value="${machine.washing_time}" required>
                    </div>

                    <div class="form-group file-upload">
                        <label class="file-upload-label">
                            <span class="file-upload-icon material-icons" aria-hidden="true">upload_file</span>
                            <span class="file-upload-text">Change machine photo</span>
                            <input type="file" name="machine_image" accept="image/*" style="display: none;">
                        </label>
                        <div class="selected-file-name"></div>
                        <div class="image-preview">
                            <img src="${machine.machine_images}" alt="Preview">
                        </div>
                    </div>

                    <input type="hidden" name="action" value="edit">
                    <input type="hidden" name="old_machine_name" value="${machine.machine_name}">
                    <input type="hidden" name="current_image" value="${machine.machine_images}">

                    <div class="modal-buttons">
                        <button type="button" class="cancel-btn" onclick="closeAddMachineModal()">Cancel</button>
                        <button type="submit" class="submit-btn">Save changes</button>
                    </div>
                `;

                document.querySelector('#addMachineModal h2').textContent = 'Edit machine';
                document.getElementById('addMachineModal').style.display = 'block';

                initializeFileUpload();

                form.onsubmit = function(e) {
                    e.preventDefault();
                    const formData = new FormData(this);

                    fetch('dashboard.php', {
                        method: 'POST',
                        body: formData
                    })
                    .then(response => response.json())
                    .then(data => {
                        if (data.success) {
                            alert('Machine updated successfully!');
                            closeAddMachineModal();
                            window.location.reload();
                        } else {
                            alert('Error: ' + (data.error || 'Update failed'));
                        }
                    })
                    .catch(error => {
                        console.error('Error:', error);
                        alert('Failed to update machine: ' + error.message);
                    });
                };
            })
            .catch(error => {
                console.error('Error:', error);
                alert('Failed to load machine details: ' + error.message);
            });
        }

        function initializeFileUpload() {
            const fileInput = document.querySelector('.file-upload input[type="file"]');
            const previewContainer = document.querySelector('.image-preview');
            const fileNameDisplay = document.querySelector('.selected-file-name');
            const previewImage = previewContainer?.querySelector('img');

            if (!fileInput || !previewContainer || !fileNameDisplay) {
                return;
            }

            fileInput.addEventListener('change', function() {
                const file = this.files[0];
                if (file) {
                    const reader = new FileReader();
                    reader.addEventListener('load', function() {
                        if (previewImage) {
                            previewImage.src = this.result;
                            previewContainer.classList.add('active');
                        }
                    });
                    fileNameDisplay.textContent = file.name;
                    reader.readAsDataURL(file);
                }
            });
        }

        document.addEventListener('DOMContentLoaded', function() {
            const addMachineForm = document.getElementById('addMachineForm');

            if (addMachineForm) {
                addMachineForm.addEventListener('submit', function(e) {
                    e.preventDefault();

                    const formData = new FormData(this);
                    formData.append('action', 'add_machine');

                    fetch('dashboard.php', {
                        method: 'POST',
                        body: formData
                    })
                    .then(response => response.json())
                    .then(data => {
                        if (data.success) {
                            alert('Machine added successfully!');
                            closeAddMachineModal();
                            window.location.reload();
                        } else {
                            alert('Error: ' + (data.error || 'Failed to add machine'));
                        }
                    })
                    .catch(error => {
                        console.error('Error:', error);
                        alert('Failed to add machine: ' + error.message);
                    });
                });
            }
        });

        function showStatusChangeModal(machineName, currentStatus) {
            document.getElementById('currentMachineName').value = machineName;


            const statusSelect = document.getElementById('statusSelect');
            statusSelect.value = currentStatus;

            document.getElementById('statusChangeModal').style.display = 'block';
        }

        function closeStatusChangeModal() {
            document.getElementById('statusChangeModal').style.display = 'none';
        }

        function confirmStatusChange() {
            const machineName = document.getElementById('currentMachineName').value;
            const newStatus = document.getElementById('statusSelect').value;

            const formData = new FormData();
            formData.append('action', 'toggle_status');
            formData.append('machine_name', machineName);
            formData.append('new_status', newStatus);

            fetch('dashboard.php', {
                method: 'POST',
                body: formData
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    location.reload();
                }
            });
        }


        function toggleMachineStatus(machineName) {

            showStatusChangeModal(machineName, '');
        }

        function deleteMachine(machineName) {
            if (confirm('Are you sure you want to delete this machine? This machine will be hidden from the UI but the record will remain in the database.')) {
                console.log('Deleting machine:', machineName);
                fetch('dashboard.php', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/x-www-form-urlencoded',
                    },
                    body: `action=delete&machine_name=${encodeURIComponent(machineName)}`
                })
                .then(response => {
                    console.log('Response status:', response.status);
                    if (!response.ok) {
                        throw new Error(`HTTP error! status: ${response.status}`);
                    }
                    return response.json();
                })
                .then(data => {
                    console.log('Delete response:', data);
                    if (data.success) {
                        console.log('About to show alert and reload page...');
                        alert('Machine deleted successfully!');
                        console.log('Alert dismissed, reloading page now...');
                        console.log('Calling location.reload()');
                        location.reload();
                        console.log('After location.reload() call');
                    } else {
                        alert('Error: ' + (data.error || 'Failed to delete machine'));
                        console.error('Delete error:', data.error);
                    }
                })
                .catch(error => {
                    console.error('Fetch error:', error);
                    alert('Failed to delete machine: ' + error.message);
                });
            }
        }

        function showAddMachineModal() {
            document.getElementById('addMachineModal').style.display = 'block';
        }

        function closeAddMachineModal() {
            document.getElementById('addMachineModal').style.display = 'none';
            location.reload();
        }

        <?php else: ?>

        let currentSearchMode = 'all';
        let currentFilter = 'all';
        let lastSearchType = null;

        document.addEventListener('DOMContentLoaded', function() {
            updateResultsCount();

            document.getElementById('smartSearch').addEventListener('focus', function() {
                document.getElementById('suggestions').classList.add('active');
            });

            document.getElementById('smartSearch').addEventListener('blur', function() {
                setTimeout(() => {
                    document.getElementById('suggestions').classList.remove('active');
                }, 200);
            });

            document.getElementById('smartSearch').addEventListener('keypress', function(e) {
                if (e.key === 'Enter') {
                    performSmartSearch();
                    document.getElementById('suggestions').classList.remove('active');
                }
            });

            document.querySelectorAll('.question-card').forEach(function(card) {
                card.addEventListener('keydown', function(e) {
                    if (e.key === 'Enter' || e.key === ' ') {
                        e.preventDefault();
                        card.click();
                    }
                });
            });
        });

        function selectQuestion(type, control) {
            document.querySelectorAll('.question-card').forEach(card => {
                card.classList.remove('active');
            });

            const questionCard = control
                ? (control.closest ? control.closest('.question-card') : control)
                : (window.event && window.event.target ? window.event.target.closest('.question-card') : null);
            if (questionCard) {
                questionCard.classList.add('active');
            }

            currentSearchMode = type;
            const searchInput = document.getElementById('smartSearch');
            const modeIndicator = document.getElementById('searchMode');

            switch(type) {
                case 'weight':
                    searchInput.placeholder = 'Enter weight in kg (e.g., 7 kg or just 7)';
                    modeIndicator.innerHTML = '<i class="material-icons">scale</i><span>By Weight</span>';
                    break;
                case 'budget':
                    searchInput.placeholder = 'Enter your budget (e.g., 50 THB or just 50)';
                    modeIndicator.innerHTML = '<i class="material-icons">payments</i><span>By Budget</span>';
                    break;
                case 'time':
                    searchInput.placeholder = 'Enter time in minutes (e.g., 30 min or just 30)';
                    modeIndicator.innerHTML = '<i class="material-icons">schedule</i><span>By Time</span>';
                    break;
                case 'available':
                    searchInput.value = '';
                    modeIndicator.innerHTML = '<i class="material-icons">check_circle</i><span>Available Now</span>';
                    currentFilter = 'Available';
                    filterMachines('Available');

                    const availableCount = document.querySelectorAll('[data-status="Available"]').length;
                    if (availableCount > 0) {
                        showRecommendation(
                            'Available Machines',
                            'These machines are free and ready for immediate use. Book now to secure your spot!',
                            availableCount
                        );
                    }
                    return;
            }

            searchInput.focus();
        }

        function applySuggestion(text) {
            document.getElementById('smartSearch').value = text;
            performSmartSearch();
        }

        function performSmartSearch() {
            const input = document.getElementById('smartSearch').value.toLowerCase().trim();

            if (!input) {
                resetSearch();
                return;
            }

            const cards = document.querySelectorAll('.machine-card');
            let visibleCount = 0;
            let recommendedMachines = [];
            const number = parseFloat(input.match(/\d+\.?\d*/)?.[0]);

            cards.forEach(card => {
                card.classList.remove('recommended');
                let shouldShow = false;
                let isRecommended = false;

                const capacity = parseFloat(card.dataset.capacity);
                const price = parseFloat(card.dataset.price);
                const time = parseFloat(card.dataset.time);
                const status = card.dataset.status;
                const name = card.dataset.name;

                if (currentSearchMode === 'weight' && number) {
                    if (capacity >= number) {
                        shouldShow = true;
                        if (capacity <= number * 1.5) {
                            isRecommended = true;
                        }
                    }
                    lastSearchType = 'weight';
                } else if (currentSearchMode === 'budget' && number) {
                    if (price <= number) {
                        shouldShow = true;
                        if (price >= number * 0.7) {
                            isRecommended = true;
                        }
                    }
                    lastSearchType = 'budget';
                } else if (currentSearchMode === 'time' && number) {
                    if (time <= number) {
                        shouldShow = true;
                        if (time <= number * 0.8) {
                            isRecommended = true;
                        }
                    }
                    lastSearchType = 'time';
                } else {
                    if (input.includes('kg') || input.includes('kilo')) {
                        if (number && capacity >= number) {
                            shouldShow = true;
                            if (capacity <= number * 1.5) isRecommended = true;
                        }
                        lastSearchType = 'weight';
                    } else if (input.includes('baht') || input.includes('thb') || input.includes('budget') || input.includes('under')) {
                        if (number && price <= number) {
                            shouldShow = true;
                            if (price >= number * 0.7) isRecommended = true;
                        }
                        lastSearchType = 'budget';
                    } else if (input.includes('min') || input.includes('quick') || input.includes('fast')) {
                        if (number && time <= number) {
                            shouldShow = true;
                            if (time <= number * 0.8) isRecommended = true;
                        } else if (!number) {
                            shouldShow = true;
                            if (time <= 30) isRecommended = true;
                        }
                        lastSearchType = 'time';
                    } else if (input.includes('available') || input.includes('free') || input.includes('now')) {
                        shouldShow = status === 'Available';
                        isRecommended = shouldShow;
                        lastSearchType = 'available';
                    } else {
                        shouldShow = name.includes(input) ||
                                   capacity.toString().includes(input) ||
                                   price.toString().includes(input);
                    }
                }

                if (currentFilter !== 'all' && status !== currentFilter) {
                    shouldShow = false;
                    isRecommended = false;
                }

                if (shouldShow && status === 'Available' && isRecommended) {
                    card.classList.add('recommended');
                    recommendedMachines.push(card);
                }

                card.style.display = shouldShow ? '' : 'none';
                if (shouldShow) visibleCount++;
            });

            updateResultsCount();

            const emptyState = document.getElementById('emptyState');
            const grid = document.getElementById('machinesGrid');

            if (visibleCount === 0) {
                grid.style.display = 'none';
                emptyState.classList.add('active');
            } else {
                grid.style.display = 'grid';
                emptyState.classList.remove('active');
            }

            if (recommendedMachines.length > 0) {
                let recommendText = '';
                let recommendTitle = '';

                switch(lastSearchType) {
                    case 'weight':
                        recommendTitle = `Perfect for ${number} kg!`;
                        recommendText = `These machines have enough capacity for your ${number} kg of clothes. We recommend machines closest to your needs for best efficiency.`;
                        break;
                    case 'budget':
                        recommendTitle = `Best Value within ${number} THB`;
                        recommendText = `These machines fit your ${number} THB budget and offer the best value for money.`;
                        break;
                    case 'time':
                        recommendTitle = number ? `Done in ${number} minutes or less` : `Fastest Machines`;
                        recommendText = number ?
                            `These machines will complete your wash within ${number} minutes.` :
                            `These are our fastest washing machines for when you're in a hurry.`;
                        break;
                    case 'available':
                        recommendTitle = `Ready to Use Now`;
                        recommendText = `These machines are available and ready for immediate booking.`;
                        break;
                    default:
                        recommendTitle = `Best Matches Found`;
                        recommendText = `Based on your search, these machines are the best fit for your needs.`;
                }

                showRecommendation(recommendTitle, recommendText, recommendedMachines.length);
            } else if (visibleCount > 0) {
                let infoText = '';
                switch(lastSearchType) {
                    case 'weight':
                        infoText = `Showing all machines that can handle ${number} kg or more.`;
                        break;
                    case 'budget':
                        infoText = `Showing all machines within your ${number} THB budget.`;
                        break;
                    case 'time':
                        infoText = `Showing all machines that complete washing in ${number} minutes or less.`;
                        break;
                }
                if (infoText) {
                    showRecommendation('Search Results', infoText, visibleCount);
                }
            }
        }

        function showRecommendation(title, text, count = 0) {
            const banner = document.getElementById('recommendationBanner');
            document.getElementById('recommendationTitle').textContent = title;
            document.getElementById('recommendationText').textContent = text;

            if (count > 0) {
                document.getElementById('recommendedCount').textContent =
                    count === 1 ? '1 machine recommended' : `${count} machines recommended`;
                document.getElementById('recommendedCount').style.display = 'inline-block';
            } else {
                document.getElementById('recommendedCount').style.display = 'none';
            }

            banner.classList.add('active');

            setTimeout(() => {
                banner.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
            }, 300);
        }

        function closeRecommendation() {
            document.getElementById('recommendationBanner').classList.remove('active');
        }

        function filterMachines(status, control) {
            currentFilter = status;

            document.querySelectorAll('.filter-button').forEach(btn => {
                btn.classList.remove('active');
            });

            const filterButton = control
                ? (control.closest ? control.closest('.filter-button') : control)
                : (window.event && window.event.target ? window.event.target.closest('.filter-button') : null);
            if (filterButton) {
                filterButton.classList.add('active');
            } else {
                const matchingButton = document.querySelector('.filter-button[data-filter="' + status + '"]');
                if (matchingButton) {
                    matchingButton.classList.add('active');
                }
            }

            const cards = document.querySelectorAll('.machine-card');
            let visibleCount = 0;

            cards.forEach(card => {
                const cardStatus = card.dataset.status;

                if (status === 'all') {
                    card.style.display = '';
                    visibleCount++;
                } else if (status === 'in-use') {

                    if (cardStatus === 'In progress' || cardStatus === 'Waiting') {
                        card.style.display = '';
                        visibleCount++;
                    } else {
                        card.style.display = 'none';
                    }
                } else {

                    if (cardStatus === status) {
                        card.style.display = '';
                        visibleCount++;
                    } else {
                        card.style.display = 'none';
                    }
                }
            });

            updateResultsCount();

            const emptyState = document.getElementById('emptyState');
            const grid = document.getElementById('machinesGrid');

            if (visibleCount === 0) {
                grid.style.display = 'none';
                emptyState.classList.add('active');
            } else {
                grid.style.display = 'grid';
                emptyState.classList.remove('active');
            }

            if (status === 'Available') {
                const availableCount = document.querySelectorAll('[data-status="Available"]').length;
                if (availableCount > 0) {
                    showRecommendation(
                        'Available Machines',
                        'These machines are free and ready for immediate use. Book now to secure your spot!',
                        availableCount
                    );
                }
            } else {
                closeRecommendation();
            }
        }

        function updateResultsCount() {
            const cards = document.querySelectorAll('.machine-card');
            let visibleCount = 0;

            cards.forEach(card => {
                if (window.getComputedStyle(card).display !== 'none') {
                    visibleCount++;
                }
            });

            document.getElementById('resultsCount').textContent = visibleCount;
        }

        function sortMachines() {
            const sortValue = document.getElementById('sortSelect').value;
            const grid = document.getElementById('machinesGrid');
            const cards = Array.from(document.querySelectorAll('.machine-card'));

            cards.sort((a, b) => {
                const aCapacity = parseFloat(a.dataset.capacity);
                const bCapacity = parseFloat(b.dataset.capacity);
                const aPrice = parseFloat(a.dataset.price);
                const bPrice = parseFloat(b.dataset.price);
                const aTime = parseFloat(a.dataset.time);
                const bTime = parseFloat(b.dataset.time);
                const aStatus = a.dataset.status;
                const bStatus = b.dataset.status;

                if (sortValue === 'default') {
                    if (aStatus === 'Available' && bStatus !== 'Available') return -1;
                    if (aStatus !== 'Available' && bStatus === 'Available') return 1;

                    const aRecommended = a.classList.contains('recommended');
                    const bRecommended = b.classList.contains('recommended');
                    if (aRecommended && !bRecommended) return -1;
                    if (!aRecommended && bRecommended) return 1;

                    return aCapacity - bCapacity;
                }

                switch(sortValue) {
                    case 'capacity-low':
                        return aCapacity - bCapacity;
                    case 'capacity-high':
                        return bCapacity - aCapacity;
                    case 'price-low':
                        return aPrice - bPrice;
                    case 'price-high':
                        return bPrice - aPrice;
                    case 'time-low':
                        return aTime - bTime;
                    default:
                        return 0;
                }
            });

            cards.forEach(card => grid.appendChild(card));
        }

        function resetSearch() {
            document.getElementById('smartSearch').value = '';

            document.querySelectorAll('.question-card').forEach(card => {
                card.classList.remove('active');
            });

            currentSearchMode = 'all';
            currentFilter = 'all';

            document.getElementById('searchMode').innerHTML =
                '<i class="material-icons">search</i><span>Search anything</span>';

            document.querySelectorAll('.filter-button').forEach(btn => {
                btn.classList.remove('active');
            });
            document.querySelector('[data-filter="all"]').classList.add('active');

            document.querySelectorAll('.machine-card').forEach(card => {
                card.style.display = '';
                card.classList.remove('recommended');
            });

            closeRecommendation();

            document.getElementById('emptyState').classList.remove('active');
            document.getElementById('machinesGrid').style.display = 'grid';

            updateResultsCount();

            document.getElementById('sortSelect').value = 'default';
            sortMachines();
        }

        function updateMachineTimer(machineName, endTime) {
            if (!endTime) return;

            const timerId = 'timer_' + machineName.replace(/[^a-zA-Z0-9]/g, '_') + '_remaining';
            const timerElement = document.getElementById(timerId);

            if (!timerElement) return;

            function updateTimer() {
                const now = new Date().getTime();
                const distance = endTime - now;

                if (distance > 0) {
                    const minutes = Math.floor(distance / (1000 * 60));
                    const seconds = Math.floor((distance % (1000 * 60)) / 1000);

                    const timeString = `${minutes.toString().padStart(2, '0')}:${seconds.toString().padStart(2, '0')}`;

                    if (timerElement.textContent !== timeString) {
                        timerElement.textContent = timeString;
                    }
                } else {

                    if (timerElement.textContent !== '00:00') {
                        timerElement.textContent = '00:00';
                    }


                    setTimeout(() => location.reload(), 2000);
                }
            }


            updateTimer();


            setInterval(updateTimer, 1000);
        }


        function updateReservationTimer(machineName, startTime) {
            if (!startTime) return;

            const timerId = 'timer_' + machineName.replace(/[^a-zA-Z0-9]/g, '_') + '_remaining';
            const timerElement = document.getElementById(timerId);

            if (!timerElement) return;

            function updateTimer() {
                const now = new Date().getTime();
                const distance = startTime - now;

                if (distance > 0) {
                    const minutes = Math.floor(distance / (1000 * 60));
                    const seconds = Math.floor((distance % (1000 * 60)) / 1000);

                    const timeString = `${minutes.toString().padStart(2, '0')}:${seconds.toString().padStart(2, '0')}`;

                    if (timerElement.textContent !== timeString) {
                        timerElement.textContent = timeString;
                    }
                } else {

                    if (timerElement.textContent !== '00:00') {
                        timerElement.textContent = '00:00';
                    }


                    setTimeout(() => location.reload(), 2000);
                }
            }


            updateTimer();


            setInterval(updateTimer, 1000);
        }

        <?php endif; ?>


        window.onclick = function(event) {
            if (event.target.classList.contains('modal')) {
                event.target.style.display = 'none';
            }
        }
    </script>

</body>
</html>