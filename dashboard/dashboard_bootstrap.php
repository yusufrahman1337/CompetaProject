<?php
declare(strict_types=1);

require_once __DIR__ . '/Models/DashboardData.php';
require_once __DIR__ . '/Views/template/helpers.php';
require_once __DIR__ . '/Views/template/dashboard_helpers.php';

date_default_timezone_set('UTC');

// json_validate() is only built in from PHP 8.3, and XAMPP has 8.2
if (!function_exists('json_validate')) {
    function json_validate(string $json, int $depth = 512): bool
    {
        json_decode($json, null, $depth);
        return json_last_error() === JSON_ERROR_NONE;
    }
}

// Records are looked up by their database id, not by the repo URL (the URLs are mock data)
function get_id(string $key): ?string
{
    $value = $_GET[$key] ?? null;
    if (!is_string($value) || !preg_match('/^[0-9a-f]{8}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{12}$/i', $value)) {
        return null;
    }
    return strtolower($value);
}

// Returns a text value from the URL. Arrays like ?priority[]=P1 are ignored
function get_text(string $key): ?string
{
    $value = $_GET[$key] ?? null;
    if (!is_string($value) || trim($value) === '') {
        return null;
    }
    return mb_substr(trim($value), 0, 100);
}

function not_found(string $message): never
{
    http_response_code(404);
    $view = new stdClass();
    $view->pageTitle = 'Not found';
    $view->errorTitle = 'We could not find that';
    $view->errorText = $message;
    require __DIR__ . '/Views/error.phtml';
    exit;
}

// Loads the data for a page and shows its view. If the database is down it shows an error page instead
function run_page(string $title, string $template, callable $load): void
{
    $view = new stdClass();
    $view->pageTitle = $title;
    try {
        $load(DashboardData::connect(), $view);
    } catch (PDOException $e) {
        http_response_code(503);
        $view->pageTitle = 'Database unavailable';
        $view->errorTitle = 'The dashboard cannot reach the database';
        $view->errorText = 'Check that PostgreSQL is running and that config.local.php is right, then reload the page.';
        $view->errorDetail = $e->getMessage();
        $template = 'error';
    }
    require __DIR__ . '/Views/' . $template . '.phtml';
}
