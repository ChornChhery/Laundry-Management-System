<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Jamoon Laundry Dashboard</title>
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
        <?php require APP_PATH . '/Views/partials/user_home.php'; ?>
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
        // Customer home scripts live in app/Views/partials/user_home.php
        <?php endif; ?>


        window.onclick = function(event) {
            if (event.target.classList.contains('modal')) {
                event.target.style.display = 'none';
            }
        }
    </script>

</body>
</html>