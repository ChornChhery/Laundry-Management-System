<?php
/** Admin layout: sidebar (desktop) + top bar. Set $adminActive and $adminTitle first. */
$adminActive = $adminActive ?? '';
$adminTitle = $adminTitle ?? 'Admin';
$shellUser = $user ?? null;
$shellAvatar = !empty($shellUser['profile_picture']) ? 'assets/images/profiles/' . $shellUser['profile_picture'] : 'assets/images/user.png';
$adminNav = [
    'dashboard' => ['dashboard.php', 'space_dashboard', 'Dashboard'],
    'machines'  => ['admin_machines.php', 'local_laundry_service', 'Machines'],
    'orders'    => ['admin_orders.php', 'receipt_long', 'Orders'],
    'users'     => ['admin_users.php', 'group', 'Users'],
    'reports'   => ['admin.php', 'insights', 'Reports'],
];
?>
<div class="ad-shell">
    <aside class="ad-side" aria-label="Admin navigation">
        <a class="ad-brand" href="dashboard.php">
            <img src="assets/images/logo.png" alt="" onerror="this.remove()">
            <span>Jamoon<small>Admin</small></span>
        </a>
        <nav class="ad-nav">
            <?php foreach ($adminNav as $key => [$href, $icon, $label]): ?>
                <a href="<?php echo $href; ?>"<?php echo $adminActive === $key ? ' aria-current="page"' : ''; ?>>
                    <span class="material-icons" aria-hidden="true"><?php echo $icon; ?></span><?php echo $label; ?>
                </a>
            <?php endforeach; ?>
        </nav>
        <div class="ad-side-foot">
            <a href="profile.php"><span class="material-icons" aria-hidden="true">settings</span>Profile</a>
            <a href="index.php?logout=true"><span class="material-icons" aria-hidden="true">logout</span>Log out</a>
        </div>
    </aside>
    <div class="ad-main">
        <header class="ad-top">
            <h1><?php echo e($adminTitle); ?></h1>
            <div class="ad-top-right">
                <span class="ad-clock" id="adClock"><?php echo date('D j M · g:i A'); ?></span>
                <a class="ad-me" href="profile.php" aria-label="Profile">
                    <img src="<?php echo e($shellAvatar); ?>" alt="" onerror="this.onerror=null;this.style.visibility='hidden'">
                    <span><?php echo e((string) \App\Core\Auth::username()); ?></span>
                </a>
            </div>
        </header>
        <div class="ad-content">
