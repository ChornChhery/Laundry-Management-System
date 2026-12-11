<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Request;
use App\Core\Response;
use App\Core\View;
use App\Repositories\MachineRepository;
use App\Repositories\ServiceOrderRepository;
use App\Repositories\StatsRepository;
use App\Repositories\UserRepository;
use App\Services\BookingService;
use App\Services\ServiceOrderService;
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
                    Response::json((new \App\Services\MachineService())->delete($machineName));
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

        $period = (string) Request::get('period', '30d');
        if (!in_array($period, ['7d', '30d', '90d', '12m'], true)) {
            $period = '30d';
        }
        $report = $stats->report($period);
        $serviceTypes = array_column((new ServiceOrderService())->serviceTypes(), 'name', 'code');

        if (Request::get('export') === 'csv') {
            $this->exportCsv($report);
            return;
        }

        View::render('admin_reports', [
            'user'         => (new UserRepository())->findByUsername((string) Auth::username()),
            'report'       => $report,
            'serviceTypes' => $serviceTypes,
        ]);
    }

    private function exportCsv(array $report): void
    {
        header('Content-Type: text/csv; charset=utf-8');
        header('Content-Disposition: attachment; filename="jamoon-report-' . $report['period'] . '-' . date('Y-m-d') . '.csv"');
        $out = fopen('php://output', 'w');
        fwrite($out, "\xEF\xBB\xBF"); // so Excel reads Thai/Khmer text correctly
        fputcsv($out, [$report['monthly'] ? 'Month' : 'Date', 'Machine washes', 'Machine revenue (THB)', 'Pickup orders', 'Pickup revenue paid (THB)', 'Total revenue (THB)']);
        foreach ($report['series'] as $i => $row) {
            fputcsv($out, [$report['seriesKeys'][$i], $row['washes'], $row['self'], $row['orders'], $row['service'], $row['self'] + $row['service']]);
        }
        fclose($out);
        exit;
    }
}
