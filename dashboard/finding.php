<?php
declare(strict_types=1);
require_once __DIR__ . '/dashboard_bootstrap.php';

run_page('Finding', 'finding', function (DashboardData $data, stdClass $view): void {
    $id = get_id('id');
    $finding = $id ? $data->finding($id) : null;
    if (!$finding) {
        not_found('That finding does not exist.');
    }
    $view->pageTitle = $finding['title'];
    $view->finding = $finding;
    $view->evidence = $data->evidence($id);
    $view->links = $data->linkedAssetsAndFlows($id);
});
