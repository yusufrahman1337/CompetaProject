<?php
declare(strict_types=1);
require_once __DIR__ . '/dashboard_bootstrap.php';

run_page('Overview', 'dashboard', function (DashboardData $data, stdClass $view): void {
    $view->totals = $data->totals();
    $view->charts = array();
    foreach (array('priority' => 'priority', 'category' => 'category', 'severity' => 'detection severity', 'pqc' => 'PQC relevance') as $filter => $title) {
        $view->charts[$filter] = array($title, $data->countFindingsBy($filter));
    }
    $view->repositories = $data->repositories();
    $view->summaryCheck = $data->summaryCheck();
});
