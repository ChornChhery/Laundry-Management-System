<?php
/** Shared header for customer pages. Set $navActive before including. */
$navActive = $navActive ?? '';
$headerUser = $user ?? null;
$avatar = !empty($headerUser['profile_picture']) ? 'assets/images/profiles/' . $headerUser['profile_picture'] : 'assets/images/user.png';
$links = \App\Core\Auth::isAdmin()
    ? [
        'home'   => ['dashboard.php', 'Home'],
        'users'  => ['admin_users.php', 'Users'],
        'orders' => ['admin_orders.php', 'Orders'],
        'admin'  => ['admin.php', 'Reports'],
    ]
    : [
        'home'    => ['dashboard.php', 'Home'],
        'pickup'  => ['service_booking.php', 'Book pickup'],
        'history' => ['history.php', 'My orders'],
        'about'   => ['about.php', 'About us'],
    ];
?>
<header class="header">
    <div class="logo">
        <a href="dashboard.php"><img src="assets/images/logo.png" alt="Jamoon Laundry"></a>
    </div>
    <nav class="nav-menu" id="primary-nav" aria-label="Primary">
        <?php foreach ($links as $key => [$href, $label]): ?>
            <a href="<?php echo $href; ?>"<?php echo $navActive === $key ? ' aria-current="page"' : ''; ?>><?php echo $label; ?></a>
        <?php endforeach; ?>
    </nav>
    <div class="profile-section">
        <a class="profile-image" href="profile.php" aria-label="Open profile">
            <img src="<?php echo e($avatar); ?>" alt="Profile">
        </a>
        <div class="profile-info">
            <span class="username"><?php echo e((string) \App\Core\Auth::username()); ?></span>
            <a href="index.php?logout=true" class="logout-link">Logout</a>
        </div>
    </div>
    <button class="nav-toggle" type="button" aria-expanded="false" aria-controls="primary-nav" aria-label="Open navigation menu">
        <span class="nav-toggle-icon" aria-hidden="true"></span>
    </button>
</header>
