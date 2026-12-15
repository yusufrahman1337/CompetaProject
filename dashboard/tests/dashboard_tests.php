<?php
declare(strict_types=1);

// Run with: php tests/dashboard_tests.php (import the sample files first)
require_once __DIR__ . '/../dashboard_bootstrap.php';

$passed = 0;
$failed = 0;
function check(string $name, bool $ok): void
{
    global $passed, $failed;
    $ok ? $passed++ : $failed++;
    echo ($ok ? '[PASS] ' : '[FAIL] ') . $name . PHP_EOL;
}

// nesting and escaping
$nested = json_decode('{"a":{"b":[1,{"c":[]}]},"d":{}}');
$html = render_value($nested);
check('nested JSON renders with balanced tags', substr_count($html, '<dl') === substr_count($html, '</dl>') && substr_count($html, '<ul') === substr_count($html, '</ul>'));
check('very deep nesting stops safely', str_contains(render_value(json_decode(str_repeat('[', 30) . '1' . str_repeat(']', 30))), 'Nested too deeply'));
check('broken JSON shows a message', str_contains(render_json('{"cut off'), 'could not be read'));
check('HTML in a snippet is escaped', !str_contains(render_value(json_decode('{"snippet":"<script>alert(1)</script>"}')), '<script>'));

// ids and arrays in the URL
$_GET = array('id' => 'https://github.com/acme/gateway', 'priority' => array('P1'));
check('a repo URL is not accepted as an id', get_id('id') === null);
check('an array in the URL is ignored', get_text('priority') === null);
$_GET = array();

// acceptance tests on the imported data
try {
    $data = DashboardData::connect();
    $repos = array_column($data->repositories(), null, 'name');
} catch (PDOException $e) {
    echo "[SKIP] No database: " . $e->getMessage() . PHP_EOL;
    $repos = array();
}

if (isset($repos['acme/payments-web'], $repos['acme/payments-api'], $repos['acme/gateway'])) {
    $web = $repos['acme/payments-web'];
    check('AT-10 gateway shows last scan failed with no report', $repos['acme/gateway']['last_scan_status'] === 'FAILED' && $repos['acme/gateway']['latest_report_id'] === null);

    $row = array_values(array_filter($data->summaryCheck(), fn ($c) => $c['repository'] === 'acme/payments-web'))[0];
    check('AT-12 payments-web: scanner says 12, 14 imported (12 primary + 2 contextual)', $row['scanner_total'] == 12 && $row['imported'] == 14 && $row['contextual_count'] == 2);

    $filters = array('repo' => $web['id'], 'report' => null, 'q' => null, 'priority' => 'P1', 'category' => null, 'severity' => null, 'pqc' => null, 'review' => null);
    $p1 = $data->findings($filters);
    check('AT-14 P1 filter gives 3 findings for payments-web, all P1', count($p1) === 3 && count(array_filter($p1, fn ($f) => $f['priority'] !== 'P1')) === 0);

    $reports = $data->reportsFor($repos['acme/payments-api']['id']);
    $diff = $data->compare($reports[1]['id'], $reports[0]['id']);
    check('AT-13 the two payments-api scans have no differences', !$diff['new'] && !$diff['resolved'] && !$diff['changed'] && count($diff['unchanged']) === 14);

    $sections = $data->reportSections($web['latest_report_id']);
    check('every report section can be read', count($sections) > 0 && count(array_filter($sections, fn ($s) => !json_validate($s['json']))) === 0);
} elseif ($repos !== array()) {
    echo "[SKIP] Import the sample files first (php import.php)" . PHP_EOL;
}

echo PHP_EOL . "$passed passed, $failed failed" . PHP_EOL;
exit($failed > 0 ? 1 : 0);
