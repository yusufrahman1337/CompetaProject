<?php
declare(strict_types=1);
require_once __DIR__ . '/dashboard_bootstrap.php';

run_page('Repositories', 'repositories', function (DashboardData $data, stdClass $view): void {
    $view->repositories = $data->repositories();
});
