<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Profile - Jamoon Laundry</title>
    <link rel="stylesheet" href="assets/css/style2.css">
</head>
<body>
    <?php if ($_SESSION['username'] === 'admin@jamoon'): ?>
        
        <header class="header">
            <div class="logo">
                <img src="assets/images/logo.png" alt="Jamoon Laundry">
            </div>
            <nav class="nav-menu">
                <a href="dashboard.php">Dashboard</a>
                <a href="admin.php#machines">Machines</a>
                <a href="admin.php#users">Users</a>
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
        </header>
    <?php else: ?>
        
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
                <div class="profile-image">
                    <img src="<?php echo e($user['profile_picture'] ? 'assets/images/profiles/' . $user['profile_picture'] : 'assets/images/user.png'); ?>" alt="Profile">
                </div>
                <div class="profile-info">
                    <span class="username"><?php echo e($_SESSION['username']); ?></span>
                    <a href="index.php?logout=true" class="logout-link">Logout</a>
                </div>
            </div>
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
                    <span>Change Photo</span>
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
                <label>Username</label>
                <input type="text" name="new_username" value="<?php echo htmlspecialchars($username); ?>">
            </div>

            <div class="form-group">
                <label>New Password (leave blank to keep current)</label>
                <input type="password" name="new_password" id="new_password">
            </div>

            <div class="form-group">
                <label>Confirm New Password</label>
                <input type="password" name="confirm_password" id="confirm_password">
            </div>

            <div class="action-buttons">
                <button type="submit" class="save-button">Save Changes</button>
                <a href="dashboard.php" class="cancel-button">Cancel</a>
            </div>
        </form>
    </div>

<script src="assets/js/profile-inline-1.js"></script>
</body>
</html>
