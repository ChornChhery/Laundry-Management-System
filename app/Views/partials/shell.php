<?php
/*
 * App shell: top bar (desktop) + bottom navigation (phones).
 * Include right after <body>:  <?php require APP_PATH . '/Views/partials/shell.php'; ?>
 */
use App\Core\Auth;

$shellUser = (isset($user) && is_array($user)) ? $user : (Auth::check()
    ? (new \App\Repositories\UserRepository())->findByUsername((string) Auth::username())
    : null);
$shellIsAdmin = Auth::isAdmin();
$shellPath = basename(parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/', '.php');
$shellAvatar = !empty($shellUser['profile_picture'])
    ? 'assets/images/profiles/' . $shellUser['profile_picture']
    : 'assets/images/user.png';

$shellIcon = static fn (string $name): string => icon($name);

if ($shellIsAdmin) {
    $shellTop = [
        ['dashboard', 'dashboard.php', 'Overview'],
        ['admin_orders', 'admin_orders.php', 'Orders'],
        ['admin_users', 'admin_users.php', 'Users'],
        ['admin', 'admin.php', 'Reports'],
    ];
    $shellBottom = [
        ['dashboard', 'dashboard.php', 'Overview', 'home'],
        ['admin_orders', 'admin_orders.php', 'Orders', 'receipt'],
        ['admin_users', 'admin_users.php', 'Users', 'users'],
        ['admin', 'admin.php', 'Reports', 'chart'],
        ['profile', 'profile.php', 'Profile', 'user'],
    ];
} else {
    $shellTop = [
        ['dashboard', 'dashboard.php', 'Home'],
        ['service_booking', 'service_booking.php', 'Pickup service'],
        ['history', 'history.php', 'Orders'],
        ['about', 'about.php', 'Help'],
    ];
    $shellBottom = [
        ['dashboard', 'dashboard.php', 'Home', 'home'],
        ['booking', 'dashboard.php#machines', 'Wash', 'washer'],
        ['service_booking', 'service_booking.php', 'Pickup', 'truck'],
        ['history', 'history.php', 'Orders', 'receipt'],
        ['profile', 'profile.php', 'Profile', 'user'],
    ];
}
$shellActive = static function (string $key) use ($shellPath): string {
    $aliases = [
        'booking' => ['booking', 'machine_status'],
        'history' => ['history', 'track'],
        'service_booking' => ['service_booking', 'book-service'],
    ];
    return in_array($shellPath, $aliases[$key] ?? [$key], true) ? ' aria-current="page"' : '';
};
?>
<header class="jm-topbar">
    <div class="jm-topbar__inner">
        <a class="jm-brand" href="dashboard.php">
            <img src="assets/images/logo.png" alt="">
            <span>Jamoon Laundry</span>
        </a>
        <nav class="jm-topnav" aria-label="Main">
            <?php foreach ($shellTop as [$shKey, $shHref, $shLabel]): ?>
                <a href="<?php echo e($shHref); ?>"<?php echo $shellActive($shKey); ?>><?php echo e($shLabel); ?></a>
            <?php endforeach; ?>
        </nav>
        <?php if ($shellUser): ?>
            <div class="jm-account">
                <span class="jm-account__name"><?php echo e($shellUser['full_name'] ?: $shellUser['username']); ?></span>
                <a href="profile.php" aria-label="Your profile"><img class="jm-avatar" src="<?php echo e($shellAvatar); ?>" alt=""></a>
                <a class="jm-account__logout" href="index.php?logout=true">Log out</a>
            </div>
        <?php endif; ?>
    </div>
</header>
<nav class="jm-bottomnav" aria-label="Main">
    <?php foreach ($shellBottom as [$shKey, $shHref, $shLabel, $shIco]): ?>
        <a href="<?php echo e($shHref); ?>"<?php echo $shellActive($shKey); ?>><?php echo $shellIcon($shIco); ?><span><?php echo e($shLabel); ?></span></a>
    <?php endforeach; ?>
</nav>
