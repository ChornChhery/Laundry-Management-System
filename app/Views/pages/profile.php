<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Profile - Jamoon Laundry</title>
    <link rel="icon" href="assets/images/logo.png">
</head>
<body class="page-profile">
    <?php if ($_SESSION['username'] === 'admin@jamoon'): ?>
        
        <header class="header">
            <div class="logo">
                <img src="assets/images/logo.png" alt="Jamoon Laundry">
            </div>
            <nav class="nav-menu" id="primary-nav" aria-label="Primary">
                <a href="dashboard.php">Dashboard</a>
                <a href="admin.php#machines">Machines</a>
                <a href="admin_users.php">Users</a>
                <a href="admin.php#reports">Reports</a>
            </nav>
            <div class="profile-section">
                <div class="profile-image">
                    <img src="<?php echo e($user['profile_picture'] ? 'assets/images/profiles/' . $user['profile_picture'] : 'assets/images/user.png'); ?>" alt="Profile">
                </div>
                <div class="profile-info">
                    <span class="username"><?php echo e($_SESSION['username']); ?></span>
                    <a href="index.php?logout=true" class="logout-link">Logout</a>
                </div>
            </div>
            <button class="nav-toggle" type="button" aria-expanded="false" aria-controls="primary-nav" aria-label="Open navigation menu">
                <span class="nav-toggle-icon" aria-hidden="true"></span>
            </button>
        </header>
    <?php else: ?>
        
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
                <div class="profile-image">
                    <img src="<?php echo e($user['profile_picture'] ? 'assets/images/profiles/' . $user['profile_picture'] : 'assets/images/user.png'); ?>" alt="Profile">
                </div>
                <div class="profile-info">
                    <span class="username"><?php echo e($_SESSION['username']); ?></span>
                    <a href="index.php?logout=true" class="logout-link">Logout</a>
                </div>
            </div>
            <button class="nav-toggle" type="button" aria-expanded="false" aria-controls="primary-nav" aria-label="Open navigation menu">
                <span class="nav-toggle-icon" aria-hidden="true"></span>
            </button>
        </header>
    <?php endif; ?>


    <div class="profile-container">
        <?php if (isset($success)): ?>
            <div class="message success"><?php echo e($success); ?></div>
        <?php endif; ?>
        
        <?php if (isset($error)): ?>
            <div class="message error"><?php echo e($error); ?></div>
        <?php endif; ?>

        <div class="profile-header">
            <div class="profile-image-container">
                <img 
                    src="<?php echo e($user['profile_picture'] ? 'assets/images/profiles/' . $user['profile_picture'] : 'assets/images/user.png'); ?>" 
                    alt="Profile Picture"
                    class="profile-picture"
                    id="preview-image"
                >
                <div class="image-overlay">
                    <span>Change photo</span>
                </div>
            </div>
            <div class="profile-info">
                <h1><?php echo htmlspecialchars($username); ?></h1>
                <p>Member since: <?php echo date('F j, Y', strtotime($user['created_at'])); ?></p>
            </div>
        </div>


        <form method="POST" action="" enctype="multipart/form-data" class="profile-form">
            <?php echo \App\Core\Csrf::field(); ?>
            
            <input 
                type="file" 
                id="profile_picture" 
                name="profile_picture" 
                accept="image/*" 
                style="display: none;"
                onchange="previewImage(this)"
            >
            
            <div class="form-group">
                <label for="new_username">Username</label>
                <input type="text" id="new_username" name="new_username" value="<?php echo e($username); ?>" pattern="[A-Za-z0-9@._\-]{3,50}" title="3-50 characters: letters, numbers, @ . _ -">
            </div>

            <div class="form-group">
                <label for="new_password">New password (leave blank to keep current)</label>
                <input type="password" name="new_password" id="new_password">
            </div>

            <div class="form-group">
                <label for="confirm_password">Confirm new password</label>
                <input type="password" name="confirm_password" id="confirm_password">
            </div>

            <div class="form-group">
                <label for="current_password">Current password (required to change password or username)</label>
                <input type="password" name="current_password" id="current_password" autocomplete="current-password">
            </div>

            <div class="action-buttons">
                <button type="submit" class="save-button">Save changes</button>
                <a href="dashboard.php" class="cancel-button">Cancel</a>
            </div>
        </form>
    </div>

<script src="assets/js/profile-inline-1.js"></script>
</body>
</html>
