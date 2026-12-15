<?php
declare(strict_types=1);

// Turns nested JSON into HTML lists, one level at a time.
// Everything goes through e() so code with <tags> or brackets is shown as text and can't break the page
function render_value(mixed $value, int $depth = 0): string
{
    if ($depth > 12) {
        return '<em class="text-muted">Nested too deeply to show</em>';
    }
    if ($value === null) {
        return '<span class="text-muted">Not reported</span>';
    }
    if (is_bool($value)) {
        return $value ? 'Yes' : 'No';
    }
    if (is_scalar($value)) {
        return nl2br(e((string)$value));
    }

    // json_decode gives arrays for [] and objects for {}, so an empty list and an empty object aren't mixed up
    if (is_array($value) && array_is_list($value)) {
        if (count($value) === 0) {
            return '<span class="text-muted">None</span>';
        }
        $html = '<ul class="nested-list">';
        foreach ($value as $item) {
            $html .= '<li>' . render_value($item, $depth + 1) . '</li>';
        }
        return $html . '</ul>';
    }

    $fields = is_object($value) ? get_object_vars($value) : $value;
    if (count($fields) === 0) {
        return '<span class="text-muted">None</span>';
    }
    $html = '<dl class="nested-dl">';
    foreach ($fields as $key => $item) {
        $html .= '<dt>' . e(label((string)$key)) . '</dt><dd>' . render_value($item, $depth + 1) . '</dd>';
    }
    return $html . '</dl>';
}

function render_json(?string $json): string
{
    if ($json === null || !json_validate($json)) {
        return '<p class="text-muted">This section could not be read.</p>';
    }
    return render_value(json_decode($json));
}

function show_date(?string $value, bool $withTime = false): string
{
    $t = $value ? strtotime($value) : false;
    if (!$t) {
        return 'Not recorded';
    }
    return date($withTime ? 'j M Y H:i' : 'j M Y', $t);
}

// The gateway file has "pending" instead of a commit because the scan never finished
function commit_text(?string $sha): string
{
    if ($sha === null || $sha === 'pending') {
        return '<span class="text-muted">No commit</span>';
    }
    return '<code>' . e(substr($sha, 0, 10)) . '</code>';
}

function value_badge(?string $value): string
{
    return $value === null ? '<span class="badge bg-light text-dark">Not reported</span>' : badge($value);
}

function scan_status(?string $status, ?string $when): string
{
    if ($status === 'FAILED') {
        return '<span class="badge bg-danger">Last scan failed, ' . e(show_date($when)) . '</span>';
    }
    return $status ? badge($status) : '';
}

function provisional_note(): string
{
    return '<p class="provisional small">Priorities and risks are <strong>reported by the scanner</strong>. They still need human review.</p>';
}

// Chart.js reads the data from the canvas (see js/dashboard.js)
function chart(string $title, array $rows, string $filter): string
{
    if (count($rows) === 0) {
        return '<p class="text-muted small">No findings yet.</p>';
    }
    $data = array('labels' => array(), 'values' => array(), 'links' => array());
    foreach ($rows as $r) {
        $data['labels'][] = preg_match('/^P\d$/', $r['label']) ? $r['label'] : label($r['label']);
        $data['values'][] = (int)$r['total'];
        $data['links'][] = url('findings.php', array($filter => $r['label']));
    }
    return '<div class="chart-box"><canvas data-chart="' . e(json_encode($data)) . '" aria-label="' . e($title) . '" role="img"></canvas></div>';
}

function select_options(array $values, ?string $selected): string
{
    $html = '<option value="">Any</option>';
    foreach ($values as $value => $text) {
        $html .= '<option value="' . e($value) . '"' . ((string)$value === $selected ? ' selected' : '') . '>' . e($text) . '</option>';
    }
    return $html;
}
