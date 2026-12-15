<?php
declare(strict_types=1);
require_once __DIR__ . '/dashboard_bootstrap.php';

run_page('Scan report', 'report', function (DashboardData $data, stdClass $view): void {
    $id = get_id('id');
    $report = $id ? $data->report($id) : null;
    if (!$report) {
        not_found('That scan report does not exist.');
    }
    $view->pageTitle = $report['repository'] . ' report, ' . show_date($report['generated_at']);
    $view->report = $report;
    $view->assetsAndFlows = $data->assetsAndFlows($id);
    $view->sections = $data->reportSections($id);
});
