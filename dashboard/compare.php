<?php
declare(strict_types=1);
require_once __DIR__ . '/dashboard_bootstrap.php';

run_page('Compare scans', 'compare', function (DashboardData $data, stdClass $view): void {
    $repoId = get_id('repo');
    $repo = $repoId ? $data->repository($repoId) : null;
    if (!$repo) {
        not_found('Pick a repository first.');
    }
    // both scans have to belong to this repository
    $reports = array_column($data->reportsFor($repoId), 'generated_at', 'id');
    $older = get_id('older');
    $newer = get_id('newer');
    if (!isset($reports[$older], $reports[$newer])) {
        not_found('Those scans are not from ' . $repo['name'] . '.');
    }
    if ($reports[$older] > $reports[$newer]) {
        [$older, $newer] = array($newer, $older);
    }
    $view->pageTitle = 'Compare scans: ' . $repo['name'];
    $view->repo = $repo;
    $view->olderDate = $reports[$older];
    $view->newerDate = $reports[$newer];
    $view->diff = $older === $newer ? null : $data->compare($older, $newer);
});
