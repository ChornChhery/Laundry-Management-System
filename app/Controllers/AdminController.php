<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Request;
use App\Core\Response;
use App\Core\View;
use App\Repositories\MachineRepository;
use App\Repositories\StatsRepository;
use App\Repositories\UserRepository;
use App\Services\BookingService;
use Throwable;

class AdminController
{
    public function index(): void
    {
        Auth::requireAdmin();

        $stats = new StatsRepository();

        if (Request::isPost()) {
            try {
                if (Request::post('action') === 'delete_machine') {
                    $machineName = (string) Request::post('machine_name', '');
                    if ($machineName === '') {
                        Response::json(['success' => false, 'error' => 'Machine name required']);
                    }
                    (new MachineRepository())->softDelete($machineName);
                    Response::json(['success' => true, 'message' => 'Machine deleted successfully']);
                }

                if (Request::post('action') === 'get_filtered_data') {
                    Response::json($stats->filteredChart(
                        (string) Request::post('timeFilter', 'all'),
                        (string) Request::post('userFilter', 'all')
                    ));
                }
            } catch (Throwable $e) {
                Response::json(['success' => false, 'error' => $e->getMessage()]);
            }
        }

        (new BookingService())->expire();

        $allUsers = (new UserRepository())->allRegular();
        $machineStats = $stats->machineStats();
        $dailyUsageStats = $stats->dailyUsageStats();
        $monthlyRevenue = $stats->monthlyRevenue();
        $userStats = $stats->userStats();
        $overallStats = $stats->overallStats();

        [$chartLabels, $bookingData, $revenueData] = $stats->chartSeries($dailyUsageStats);

        $user = (new UserRepository())->findByUsername((string) Auth::username());

        View::render('admin', compact(
            'allUsers',
            'machineStats',
            'dailyUsageStats',
            'monthlyRevenue',
            'userStats',
            'overallStats',
            'chartLabels',
            'bookingData',
            'revenueData',
            'user'
        ));
    }
}
