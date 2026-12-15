<?php
declare(strict_types=1);
require_once __DIR__ . '/dashboard_bootstrap.php';

run_page('Findings', 'findings', function (DashboardData $data, stdClass $view): void {
    $view->options = $data->filterOptions();
    $view->filters = array('repo' => get_id('repo'), 'report' => get_id('report'), 'q' => get_text('q'));
    foreach ($view->options as $name => $allowed) {
        // only accept values that are really in the data
        $value = get_text($name);
        $view->filters[$name] = in_array($value, $allowed, true) ? $value : null;
    }
    $view->repositories = array_column($data->repositories(), 'name', 'id');
    $view->findings = $data->findings($view->filters);
});
