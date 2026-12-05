<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Booking - Jamoon Laundry</title>
    <link rel="icon" href="assets/images/logo.png">
    <link rel="stylesheet" href="assets/css/style4.css">
</head>
<body>
    <div id="overlay" class="overlay" style="display: none;"></div>

    <header class="header">
        <div class="logo">
            <img src="assets/images/logo.png" alt="Jamoon Laundry">
        </div>
        <nav class="nav-menu">
            <a href="dashboard.php">Home</a>
            <a href="about.php">About Us</a>
            <a href="about.php">Contact Us</a>
            <a href="history.php">History</a>
        </nav>
        <div class="profile-section">
            <div class="profile-image" onclick="window.location.href='profile.php'">
                <img src="<?php echo e($user['profile_picture'] ? 'assets/images/profiles/' . $user['profile_picture'] : 'assets/images/user.png'); ?>" alt="Profile">
            </div>
            <div class="profile-info">
                <span class="username"><?php echo e($_SESSION['username']); ?></span>
                <a href="index.php?logout=true" class="logout-link">Logout</a>
            </div>
        </div>
    </header>
    
    <div class="booking-container">
        <?php if ($machine): ?>
            <?php 
            $remaining_time_display = '00 : 00';
            if (isset($machine['remaining_seconds']) && $machine['remaining_seconds'] > 0) {
                $total_seconds = (int)$machine['remaining_seconds'];
                $minutes = floor($total_seconds / 60);
                $seconds = $total_seconds % 60;
                $remaining_time_display = sprintf('%02d : %02d', $minutes, $seconds);
            }
            ?>
            <div class="machine-details">
                <div class="machine-image">
                    <img src="<?php echo e($machine['machine_images']); ?>" alt="<?php echo e($machine['machine_name']); ?>">
                </div>
                <div class="machine-info">
                    <h2><?php echo e($machine['machine_name']); ?></h2>
                    <p>Capacity: <?php echo $machine['capacity']; ?> kg</p>
                    <p>Price: <?php echo $machine['price_per_use']; ?> บาท</p>
                    <p>Washing Time: <?php echo $machine['washing_time']; ?> minutes</p>

                    <?php if ($machine['status'] === 'ว่าง'): ?>
                        <button 
                            onclick="confirmBooking('<?php echo htmlspecialchars($machine['machine_name'], ENT_QUOTES); ?>')" 
                            class="confirm-button"
                            type="button">
                            ชำระเงิน
                        </button>
                    <?php elseif ($machine['status'] === 'รอเริ่มทำงาน' && $machine['booking_username'] === $_SESSION['username'] && !$machine['start_time']): ?>
                        <p class="status-text">กรุณาเริ่มการซักผ้าที่หน้าเครื่อง</p>
                        <div id="bookingWindowTimer" class="timer-display">
                            เหลือเวลา: <span id="remainingBookingTime"><?php 
                                $minutes = floor($machine['remaining_seconds'] / 60);
                                echo sprintf('%02d', $minutes);
                            ?> </span> นาที
                        </div>
                        <button 
                            class="confirm-button"
                            onclick="window.location.href='machine_status.php?machine=<?php echo $machine['machine_name']; ?>&booking_reference=<?php echo $machine['booking_reference']; ?>'">
                            ไปที่หน้าเครื่อง
                        </button>
                    <?php elseif ($machine['usage_status'] === 'กำลังทำงาน' && $machine['booking_username'] === $_SESSION['username']): ?>
                        <div class="machine-timer">
                            <p class="status-text">กำลังซักผ้า</p>
                            <p class="timer-text">เหลือเวลา: <span id="remainingTime"><?php echo $remaining_time_display; ?></span></p>
                        </div>
                        <script>
                            
                            const initialRemainingTime = '<?php echo $remaining_time_display; ?>';
                            const machineEndTime = '<?php echo $machine['end_time']; ?>';
                            
                            
                            function formatTime(minutes, seconds) {
                                return `${minutes.toString().padStart(2, '0')} : ${seconds.toString().padStart(2, '0')} นาที`;
                            }
                            
                            
                            const timerDisplay = document.getElementById('remainingTime');
                            if (timerDisplay) {
                                timerDisplay.textContent = initialRemainingTime;
                            }
                            
                            
                            if (machineEndTime) {
                                const endTimeObj = new Date(machineEndTime + ' UTC');
                                
                                const timeParts = initialRemainingTime.split(' : ');
                                const initialMinutes = parseInt(timeParts[0]);
                                const initialSeconds = parseInt(timeParts[1].split(' ')[0]); 
                                let totalSecondsLeft = initialMinutes * 60 + initialSeconds;
                                
                                if (totalSecondsLeft > 0) {
                                    const timerInterval = setInterval(() => {
                                        totalSecondsLeft--;
                                        
                                        if (totalSecondsLeft >= 0) {
                                            const mins = Math.floor(totalSecondsLeft / 60);
                                            const secs = totalSecondsLeft % 60;
                                            const newText = formatTime(mins, secs);
                                            
                                            if (timerDisplay.textContent !== newText) {
                                                timerDisplay.textContent = newText;
                                            }
                                        } else {
                                            clearInterval(timerInterval);
                                            timerDisplay.textContent = formatTime(0, 0);
                                            
                                            setTimeout(() => location.reload(), 2000);
                                        }
                                    }, 1000);
                                }
                            }
                        </script>
                    <?php elseif ($machine['status'] === 'รอเริ่มทำงาน' && $machine['booking_username'] !== $_SESSION['username']): ?>
                        
                        <div class="machine-timer">
                            <p class="status-text">รอเริ่มทำงาน</p>
                            <p class="timer-text">เหลือเวลา: <span id="remainingTime"><?php echo $remaining_time_display; ?></span> นาที</p>
                        </div>
                        <script>
                            
                            const otherUserInitialRemainingTime = '<?php echo $remaining_time_display; ?>';
                            const waitingMachineStartTime = '<?php echo $machine['booking_date']; ?>';
                            
                            
                            function formatTime(minutes, seconds) {
                                return `${minutes.toString().padStart(2, '0')} : ${seconds.toString().padStart(2, '0')} นาที`;
                            }
                            
                            
                            const waitingTimerDisplay = document.getElementById('remainingTime');
                            if (waitingTimerDisplay) {
                                waitingTimerDisplay.textContent = otherUserInitialRemainingTime;
                            }
                            
                            
                            if (waitingMachineStartTime) {
                                
                                const timeParts = otherUserInitialRemainingTime.split(' : ');
                                const initialMinutes = parseInt(timeParts[0]);
                                const initialSeconds = parseInt(timeParts[1].split(' ')[0]); 
                                let totalSecondsLeft = initialMinutes * 60 + initialSeconds;
                                
                                if (totalSecondsLeft > 0) {
                                    const waitingTimerInterval = setInterval(() => {
                                        totalSecondsLeft--;
                                        
                                        if (totalSecondsLeft >= 0) {
                                            const mins = Math.floor(totalSecondsLeft / 60);
                                            const secs = totalSecondsLeft % 60;
                                            const newText = formatTime(mins, secs);
                                            
                                            if (waitingTimerDisplay.textContent !== newText) {
                                                waitingTimerDisplay.textContent = newText;
                                            }
                                        } else {
                                            clearInterval(waitingTimerInterval);
                                            waitingTimerDisplay.textContent = formatTime(0, 0);
                                            
                                            setTimeout(() => location.reload(), 2000);
                                        }
                                    }, 1000);
                                }
                            }
                        </script>
                    <?php elseif ($machine['status'] === 'กำลังทำงาน' && $machine['booking_username'] !== $_SESSION['username']): ?>
                        
                        <div class="machine-timer">
                            <p class="status-text">กำลังซักผ้า</p>
                            <p class="timer-text">เหลือเวลา: <span id="remainingTime"><?php echo $remaining_time_display; ?></span></p>
                        </div>
                        <script>
                            
                            const otherUserInitialRemainingTime = '<?php echo $remaining_time_display; ?>';
                            const otherUserMachineEndTime = '<?php echo $machine['end_time']; ?>';
                            
                            
                            function formatTime(minutes, seconds) {
                                return `${minutes.toString().padStart(2, '0')} : ${seconds.toString().padStart(2, '0')} นาที`;
                            }
                            
                            
                            const timerDisplay = document.getElementById('remainingTime');
                            if (timerDisplay) {
                                timerDisplay.textContent = otherUserInitialRemainingTime;
                            }
                            
                            
                            if (otherUserMachineEndTime) {
                                const timeParts = otherUserInitialRemainingTime.split(' : ');
                                const initialMinutes = parseInt(timeParts[0]);
                                const initialSeconds = parseInt(timeParts[1].split(' ')[0]); 
                                let totalSecondsLeft = initialMinutes * 60 + initialSeconds;
                                
                                if (totalSecondsLeft > 0) {
                                    const timerInterval = setInterval(() => {
                                        totalSecondsLeft--;
                                        
                                        if (totalSecondsLeft >= 0) {
                                            const mins = Math.floor(totalSecondsLeft / 60);
                                            const secs = totalSecondsLeft % 60;
                                            const newText = formatTime(mins, secs);
                                            
                                            if (timerDisplay.textContent !== newText) {
                                                timerDisplay.textContent = newText;
                                            }
                                        } else {
                                            clearInterval(timerInterval);
                                            timerDisplay.textContent = formatTime(0, 0);
                                            
                                            setTimeout(() => location.reload(), 2000);
                                        }
                                    }, 1000);
                                }
                            }
                        </script>
                    <?php else: ?>
                        <div class="machine-timer">
                            <p class="status-text"><?php 
                                
                                if ($machine['usage_status'] === 'รอเริ่มทำงาน') {
                                    echo 'รอเริ่มทำงาน';
                                } else {
                                    echo $machine['status'];
                                }
                            ?></p>
                        </div>
                </div>
            </div>
            <?php endif; ?>

            <div id="paymentSlip" class="payment-slip" style="display: none;">
                <img src="assets/images/logo.png" alt="Jamoon Laundry Logo" style="width: 200px; margin-bottom: 20px;">
                <h2>รายละเอียดการชำระเงิน</h2>
                <div id="bookingDetails"></div>
                <div class="action-buttons">
                    <button class="action-button cancel-button" onclick="hidePaymentSlip()">ยกเลิก</button>
                    <button class="action-button confirm-button" onclick="processPayment()">ยืนยันชำระเงิน</button>
                </div>
            </div>
        <?php else: ?>
            <div class="error-message">
                <p>ไม่พบข้อมูลเครื่องซักผ้า</p>
                <button onclick="location.href='dashboard.php'" class="return-button">กลับหน้าหลัก</button>
            </div>
        <?php endif; ?>
    </div>

<script>
const BOOKING_WINDOW = 30 * 60; 
let currentMachineName = null;
let currentBookingReference = null;
let bookingStartTime = null;

document.addEventListener('DOMContentLoaded', () => {
    if (document.getElementById('remainingBookingTime')) {
        startBookingWindowTimer(<?php echo $machine['booking_timestamp'] ?? '0'; ?>);
    }
    
    
    
    setInterval(checkMachineStatus, 30000); 
});

function confirmBooking(machineName) {
    document.getElementById('overlay').style.display = 'block';
    
    const paymentSlip = document.getElementById('paymentSlip');
    paymentSlip.innerHTML = `
        <div class="payment-header">
            <h2>รายละเอียดการชำระเงิน</h2>
        </div>
        <div class="payment-details">
            <p>เครื่องซักผ้า: ${machineName}</p>
            <p>น้ำหนัก: <?php echo $machine['capacity']; ?> kg</p>
            <p>ราคา: <?php echo $machine['price_per_use']; ?> บาท</p>
            <p>เวลาในการซักผ้า: <?php echo $machine['washing_time']; ?> นาที</p>
        </div>
        <div class="action-buttons">
            <button class="cancel-button" onclick="hidePaymentSlip()">ยกเลิก</button>
            <button class="confirm-button" onclick="showConfirmDialog('${machineName}')">ยืนยันชำระเงิน</button>
        </div>
    `;
    paymentSlip.style.display = 'block';
    paymentSlip.classList.add('fade-in');
}

function showConfirmDialog(machineName) {
    const confirmDialog = document.createElement('div');
    confirmDialog.className = 'confirm-dialog fade-in';
    confirmDialog.innerHTML = `
        <div class="confirm-content">
            <img src="assets/images/logo.png" alt="Jamoon Laundry Logo">
            <p>คุณต้องการยืนยันการชำระเงินหรือไม่?</p>
            <div class="confirm-buttons">
                <button class="cancel-button" onclick="closeConfirmDialog()">ออก</button>
                <button class="confirm-button" onclick="processPayment('${machineName}')">ยืนยันชำระเงิน</button>
            </div>
        </div>
    `;
    document.body.appendChild(confirmDialog);
    document.getElementById('overlay').style.display = 'block';
}

function closeConfirmDialog() {
    const dialog = document.querySelector('.confirm-dialog');
    if (dialog) {
        dialog.classList.add('fade-out');
        setTimeout(() => dialog.remove(), 300);
    }
    document.getElementById('overlay').style.display = 'none';
}

function hidePaymentSlip() {
    document.getElementById('paymentSlip').style.display = 'none';
    document.getElementById('overlay').style.display = 'none';
}

function processPayment(machineName) {
    currentMachineName = machineName;
    const bookingReference = 'BOOK_' + Date.now();
    currentBookingReference = bookingReference;
    
    const formData = new FormData();
    formData.append('action', 'create_booking');
    formData.append('machine_name', machineName);
    formData.append('username', '<?php echo $_SESSION['username']; ?>');
    formData.append('booking_reference', bookingReference);

    document.getElementById('overlay').style.display = 'block';

    fetch('booking.php', {
        method: 'POST',
        body: formData
    })
    .then(response => {
        if (!response.ok) {
            throw new Error('Network response was not ok');
        }
        return response.json();
    })
    .then(result => {
        if (result.success) {
            bookingStartTime = result.booking_date; 
            const successMessage = document.createElement('div');
            successMessage.className = 'payment-slip fade-in';
            successMessage.innerHTML = `
                <div class="success-content">
                    <h2>ชำระเงินเรียบร้อย</h2>
                    <p>หมายเลขการจอง: ${bookingReference}</p>
                    <p>Username: <?php echo e($_SESSION['username']); ?></p>
                    <p>เครื่องซักผ้า: ${machineName}</p>
                    <p>ราคา: <?php echo $machine['price_per_use']; ?> บาท</p>
                    <p>วันเวลาที่ชำระ: ${new Date().toLocaleString('th-TH')}</p>
                    <div id="bookingWindowTimer" class="timer-display"></div>
                    <div class="action-buttons">
                        <button class="cancel-button" onclick="exitToBooking()">ออก</button>
                        <button class="confirm-button" onclick="saveAndRedirect()">บันทึก</button>
                    </div>
                </div>
            `;
            document.body.appendChild(successMessage);
            document.getElementById('paymentSlip').style.display = 'none';
            document.getElementById('overlay').style.display = 'none';
            startBookingWindowTimer(bookingStartTime); 
        } else {
            throw new Error(result.error || 'Booking failed');
        }
    })
    .catch(error => {
        console.error('Error:', error);
        alert('เกิดข้อผิดพลาด: ' + error.message);
        document.getElementById('overlay').style.display = 'none';
    });
}

function exitToBooking() {
    window.location.href = `booking.php?machine=${currentMachineName}`;
}

function saveAndRedirect() {
    window.location.href = `machine_status.php?machine=${currentMachineName}&booking_reference=${currentBookingReference}`;
}

function startBookingWindowTimer(startTime) {
    const timerDisplay = document.getElementById('bookingWindowTimer');
    const endTime = startTime + BOOKING_WINDOW;

    const interval = setInterval(() => {
        const currentTime = Math.floor(Date.now() / 1000);
        const timeLeft = Math.max(endTime - currentTime, 0);
        const minutes = Math.floor(timeLeft / 60);
        const seconds = timeLeft % 60;
        
        if (timeLeft > 0) {
            const newText = `เหลือเวลา: ${minutes.toString().padStart(2, '0')} : ${seconds.toString().padStart(2, '0')} นาที`;
            if (timerDisplay.textContent !== newText) {
                timerDisplay.textContent = newText;
            }
        } else {
            const newText = `เหลือเวลา: 00 : 00 นาที`;
            if (timerDisplay.textContent !== newText) {
                timerDisplay.textContent = newText;
            }
        }

        if (timeLeft <= 0) {
            clearInterval(interval);
        }
    }, 1000);
}

function checkMachineStatus() {
    const machineId = '<?php echo $machine['machine_name']; ?>';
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
                statusTextElement.textContent = data.status;
                
                
                if (data.status === 'ว่าง') {
                    window.location.reload();
                }
            }
        }
    })
    .catch(error => console.error('Error:', error));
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
            const newText = `${minutes.toString().padStart(2, '0')} : ${seconds.toString().padStart(2, '0')} นาที`;
            if (timerDisplay.textContent !== newText) {
                timerDisplay.textContent = newText;
            }
        } else {
            const newText = `00 : 00 นาที`;
            if (timerDisplay.textContent !== newText) {
                timerDisplay.textContent = newText;
            }
            clearInterval(washingInterval);
            
            location.reload();
        }
    }, 1000);
}
</script>
</body>
</html>