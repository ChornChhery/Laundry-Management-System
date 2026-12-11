<?php
declare(strict_types=1);

use App\Controllers\AdminController;
use App\Controllers\AdminOrderController;
use App\Controllers\AdminUserController;
use App\Controllers\AdminMachineController;
use App\Controllers\AuthController;
use App\Controllers\BookingController;
use App\Controllers\DashboardController;
use App\Controllers\HistoryController;
use App\Controllers\MachineStatusController;
use App\Controllers\PageController;
use App\Controllers\ProfileController;
use App\Controllers\ServiceOrderController;
use App\Controllers\TrackingController;
use App\Core\Csrf;
use App\Core\Request;
use App\Core\Router;

define('BASE_PATH', dirname(__DIR__));
define('APP_PATH', BASE_PATH . '/app');
define('PUBLIC_PATH', BASE_PATH . '/public');

require APP_PATH . '/bootstrap.php';

if (Request::method() === 'POST') {
    Csrf::verify();
}

$router = new Router();

$router->add(['GET', 'POST'], ['/', '/index.php', '/index'], [PageController::class, 'index']);
$router->add(['GET'], ['/about.php', '/about'], [PageController::class, 'about']);
$router->add(['GET'], ['/finish.html', '/finish', '/finish.php'], [PageController::class, 'finish']);

$router->add(['GET', 'POST'], ['/login.php', '/login'], [AuthController::class, 'index']);
$router->add(['GET', 'POST'], ['/dashboard.php', '/dashboard'], [DashboardController::class, 'index']);
$router->add(['GET', 'POST'], ['/booking.php', '/booking'], [BookingController::class, 'index']);
$router->add(['GET', 'POST'], ['/service_booking.php', '/service_booking', '/book-service'], [ServiceOrderController::class, 'index']);
$router->add(['GET', 'POST'], ['/track.php', '/track'], [TrackingController::class, 'index']);
$router->add(['GET', 'POST'], ['/machine_status.php', '/machine_status'], [MachineStatusController::class, 'index']);
$router->add(['GET', 'POST'], ['/history.php', '/history'], [HistoryController::class, 'index']);
$router->add(['GET', 'POST'], ['/profile.php', '/profile'], [ProfileController::class, 'index']);
$router->add(['GET', 'POST'], ['/admin.php', '/admin'], [AdminController::class, 'index']);
$router->add(['GET', 'POST'], ['/admin_orders.php', '/admin_orders'], [AdminOrderController::class, 'index']);
$router->add(['GET', 'POST'], ['/admin_users.php', '/admin_users'], [AdminUserController::class, 'index']);
$router->add(['GET'], ['/admin_machines.php', '/admin_machines'], [AdminMachineController::class, 'index']);
// Nested URL would break the relative links/assets in the views, so send it to the flat route.
$router->add(['GET'], ['/admin/orders'], static function (): void {
    header('Location: /admin_orders.php', true, 302);
});

$router->dispatch();
