<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Machine Status - Jamoon Laundry</title>
    <link rel="icon" href="assets/images/logo.png">
</head>
<body class="page-machine-status">
    <div id="overlay" class="overlay" style="display: none;"></div>

    <header class="header">
        <div class="logo">
            <img src="assets/images/logo.png" alt="Jamoon Laundry">
        </div>
        <nav class="nav-menu" id="primary-nav" aria-label="Primary">
            <a href="dashboard.php">Home</a>
            <a href="service_booking.php">Book pickup</a>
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

    <div class="booking-container">
        <?php if ($machine): ?>
            <?php
            $statusClass = [
                'Available' => 'status-available',
                'Waiting' => 'status-in-use',
                'In progress' => 'status-in-use',
                'Incomplete' => 'status-incomplete',
                'Completed' => 'status-completed',
                'Out of service' => 'status-out-of-service',
            ][$machine['status']] ?? 'status-muted';
            ?>
            <div class="page-topbar">
                <a class="back-link" href="dashboard.php">Back to machines</a>
            </div>
            <div class="machine-details">
                <div class="machine-image">
                    <img src="<?php echo e($machine['machine_images']); ?>" alt="<?php echo e($machine['machine_name']); ?>">
                </div>
                <div class="machine-info">
                    <span class="machine-status <?php echo $statusClass; ?>"><?php echo e($machine['status']); ?></span>
                    <h1><?php echo e($machine['machine_name']); ?></h1>
                    <ul class="booking-facts">
                        <li><span>Capacity</span><strong><?php echo e($machine['capacity']); ?> kg</strong></li>
                        <li><span>Price</span><strong><?php echo e($machine['price_per_use']); ?> THB</strong></li>
                        <li><span>Wash time</span><strong><?php echo e($machine['washing_time']); ?> min</strong></li>
                    </ul>
                    
                    <?php if ($machine['booking_username'] === $_SESSION['username'] && $machine['usage_status'] === 'Waiting' && !$machine['start_time'] && $machine['remaining_minutes'] > 0): ?>
                        <div id="bookingWindowTimer" class="timer-display">
                            Time left: <span id="remainingBookingTime"><?php 
                                $minutes = floor($machine['remaining_minutes']);
                                echo sprintf('%2d', $minutes);
                            ?></span> minutes
                        </div>
                        <button id="startWashing" 
                                class="confirm-button"
                                onclick="startWashingTimer(<?php echo e(json_encode((string) $machine['machine_name'])); ?>, <?php echo e(json_encode((string) ($machine['booking_reference'] ?? ''))); ?>)">
                            Start washing
                        </button>
                        <button id="cancelBooking"
                                type="button"
                                class="cancel-button"
                                onclick="cancelBooking(<?php echo e(json_encode((string) ($machine['booking_reference'] ?? ''))); ?>)">
                            Cancel booking
                        </button>
                    <?php elseif ($machine['usage_status'] === 'In progress'): ?>
                        <div class="machine-timer">
                            <p class="status-text">Washing in progress</p>
                            <p class="timer-text">Time left: <span id="remainingTime"><?php 
                                $minutes = floor($machine['remaining_minutes']);
                                echo sprintf('%2d', $minutes);
                            ?> </span></p>
                        </div>
                    <?php elseif ($machine['status'] === 'Available' && $machine['usage_status'] !== 'In progress'): ?>
                        <div class="machine-timer">
                            <p class="status-text">Available</p>
                            <button onclick="window.location.href='booking.php?machine=<?php echo urlencode($machine['machine_name']); ?>';" class="confirm-button">Book again</button>
                        </div>
                    <?php else: ?>
                        <div class="machine-timer">
                            <p class="status-text"><?php echo e($machine['status']); ?></p>
                            <?php if ($machine['remaining_minutes'] > 0): ?>
                                <p class="timer-text">Time left: <span id="remainingTime"><?php 
                                    $minutes = floor($machine['remaining_minutes']);
                                    echo sprintf('%2d', $minutes);
                                ?></span></p>
                            <?php endif; ?>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        <?php else: ?>
            <div class="error-message">
                <h1>Washing machine not found</h1>
                <button onclick="location.href='dashboard.php'" class="return-button">Back to home</button>
            </div>
        <?php endif; ?>
    </div>

<script>
const BOOKING_WINDOW = 30 * 60; 
const RESET_WINDOW = 2 * 60; 


if (document.querySelector('.status-text')?.textContent === 'Available') {
    
    setTimeout(() => {
        window.location.href = 'booking.php?machine=<?php echo urlencode((string) ($machine['machine_name'] ?? '')); ?>';
    }, 1000); 
}

document.addEventListener('DOMContentLoaded', () => {
    if (document.getElementById('startWashing')) {
        startBookingWindowTimer();
    } else if (document.getElementById('remainingTime')) {
        startWashingCountdown();
    }
    
    
    setInterval(checkMachineStatus, 15000);
});

function startBookingWindowTimer() {
    const timerDisplay = document.getElementById('bookingWindowTimer');
    const startButton = document.getElementById('startWashing');
    const bookingStartTime = <?php echo $machine['booking_timestamp'] ?? 'Math.floor(Date.now() / 1000)'; ?>;
    const bookingEndTime = bookingStartTime + BOOKING_WINDOW;

    const bookingInterval = setInterval(() => {
        const currentTime = Math.floor(Date.now() / 1000);
        const timeLeft = Math.max(bookingEndTime - currentTime, 0);
        const minutes = Math.floor(timeLeft / 60);
        const seconds = timeLeft % 60;
        
        if (timeLeft > 0) {
            timerDisplay.textContent = `Time left: ${minutes.toString().padStart(2, '0')} : ${seconds.toString().padStart(2, '0')} minutes`;
        } else {
            timerDisplay.textContent = `Time left: 00 : 00 minutes`;
        }

        if (timeLeft <= 0) {
            clearInterval(bookingInterval);
            startButton.disabled = true;
            startResetPeriod('<?php echo addslashes((string) ($machine['machine_name'] ?? '')); ?>', '<?php echo addslashes((string) ($machine['booking_reference'] ?? '')); ?>');
        }
    }, 1000);
}

function startWashingTimer(machineName, bookingReference) {
    const startButton = document.getElementById('startWashing');
    if (startButton) {
        startButton.disabled = true;
        startButton.style.display = 'none'; 
    }

    const formData = new URLSearchParams();
    formData.append('action', 'start_washing');
    formData.append('machine_name', machineName);
    formData.append('booking_reference', bookingReference);

    fetch('machine_status.php', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/x-www-form-urlencoded',
        },
        body: formData
    })
    .then(response => response.json())
    .then(result => {
        if (result.success) {
            window.location.reload(); 
        } else {
            alert('Could not start the wash: ' + (result.error || 'An error occurred'));
            if (startButton) {
                startButton.disabled = false;
                startButton.style.display = 'block';
            }
        }
    })
    .catch(error => {
        console.error('Error:', error);
        alert('An error occurred: ' + error.message);
        if (startButton) {
            startButton.disabled = false;
            startButton.style.display = 'block';
        }
    });
}

function cancelBooking(bookingReference) {
    if (!confirm('Cancel this booking and free the machine for someone else?')) {
        return;
    }
    const formData = new URLSearchParams();
    formData.append('action', 'cancel_booking');
    formData.append('booking_reference', bookingReference);

    fetch('machine_status.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
        body: formData
    })
    .then(response => response.json())
    .then(result => {
        if (result.success) {
            window.location.href = 'dashboard.php';
        } else {
            alert('Could not cancel: ' + (result.error || 'An error occurred'));
        }
    })
    .catch(error => alert('An error occurred: ' + error.message));
}

function startWashingCountdown() {
    const endTime = <?php echo $machine['end_timestamp'] ?? 0; ?>;
    const timerDisplay = document.getElementById('remainingTime');
    if (!timerDisplay || endTime === 0) return;

    const washingInterval = setInterval(() => {
        const currentTime = Math.floor(Date.now() / 1000);
        const timeLeft = Math.max(endTime - currentTime, 0);
        const minutes = Math.floor(timeLeft / 60);
        const seconds = timeLeft % 60;
        
        if (timeLeft > 0) {
            const newText = `${minutes.toString().padStart(2, '0')} : ${seconds.toString().padStart(2, '0')} minutes`;
            if (timerDisplay.textContent !== newText) {
                timerDisplay.textContent = newText;
            }
        } else {
            const newText = `00 : 00 minutes`;
            if (timerDisplay.textContent !== newText) {
                timerDisplay.textContent = newText;
            }
        }

        if (timeLeft <= 0) {
            clearInterval(washingInterval);
            startResetPeriod('<?php echo addslashes((string) ($machine['machine_name'] ?? '')); ?>', '<?php echo addslashes((string) ($machine['booking_reference'] ?? '')); ?>');
        }
    }, 1000);
}

function startResetPeriod(machineName, bookingReference) {
    const timerDisplay = document.querySelector('.machine-timer');
    let resetTimeLeft = RESET_WINDOW;

    const resetInterval = setInterval(() => {
        const minutes = Math.floor(resetTimeLeft / 60);
        const seconds = resetTimeLeft % 60;
        if (resetTimeLeft > 0) {
            const newHtml = `
                <p class="status-text">Resetting machine</p>
                <p class="timer-text">Time left: ${minutes.toString().padStart(2, '0')} : ${seconds.toString().padStart(2, '0')}</p>
            `;
            if (timerDisplay.innerHTML !== newHtml) {
                timerDisplay.innerHTML = newHtml;
            }
        } else {
            const newHtml = `
                <p class="status-text">Resetting machine</p>
                <p class="timer-text">Time left: 00 : 00</p>
            `;
            if (timerDisplay.innerHTML !== newHtml) {
                timerDisplay.innerHTML = newHtml;
            }
        }
        resetTimeLeft--;

        if (resetTimeLeft <= 0) {
            clearInterval(resetInterval);
            const formData = new URLSearchParams();
            formData.append('action', 'handle_expired_booking');
            formData.append('machine_name', machineName);
            formData.append('booking_reference', bookingReference);

            fetch('machine_status.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/x-www-form-urlencoded',
                },
                body: formData
            })
            .then(response => response.json())
            .then(result => {
                if (result.success) {
                    
                    window.location.reload();
                }
            })
            .catch(error => console.error('Error updating machine status:', error));
        }
    }, 1000);
}

function checkMachineStatus() {
    const machineId = '<?php echo addslashes((string) ($machine['machine_name'] ?? '')); ?>';
    fetch('machine_status.php', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/x-www-form-urlencoded',
        },
        body: new URLSearchParams({
            'action': 'get_status',
            'machine_name': machineId
        })
    })
    .then(response => response.json())
    .then(data => {
        
        const statusTextElement = document.querySelector('.status-text');
        
        if (statusTextElement && data.status) {
            
            if (statusTextElement.textContent !== data.status) {
                
                if (data.status === 'Available') {
                    window.location.href = 'booking.php?machine=<?php echo urlencode((string) ($machine['machine_name'] ?? '')); ?>';
                } else {
                    
                    window.location.reload();
                }
            }
        }
    })
    .catch(error => console.error('Error:', error));
}
</script>
</body>
</html>