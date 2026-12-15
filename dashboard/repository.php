<?php
declare(strict_types=1);
require_once __DIR__ . '/dashboard_bootstrap.php';

run_page('Repository', 'repository', function (DashboardData $data, stdClass $view): void {
    $id = get_id('id');
    $repo = $id ? $data->repository($id) : null;
    if (!$repo) {
        not_found('That repository does not exist.');
    }
    $view->pageTitle = $repo['name'];
    $view->repo = $repo;
    $view->scans = $data->scanHistory($id);
    $view->reports = $data->reportsFor($id);
});
