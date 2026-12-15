# Dashboard

The dashboard shows the data from the PostgreSQL database that the importer fills. It uses the same Models and Views setup as the rest of the project and doesn't change the importer.

## How to run it

This folder only has the dashboard files. Copy everything in it into the competa p2 handover project (say yes to replacing index.php and the header and footer), then:

1. Set up the database and config.local.php like in README2.md
2. In XAMPP open C:\xampp\php\php.ini and take the ; off the line extension=pdo_pgsql
3. Run php import.php (or use the Import page) to load the data
4. Run the Web page config in PhpStorm and go to http://localhost:8001

To run the tests: php tests/dashboard_tests.php

## Pages

- Overview (dashboard.php): totals, charts, the repositories and whether the scanner's totals match what got imported
- Repositories (repositories.php): last scan, latest report and finding counts for each repo. If the last scan failed it says so
- Repository (repository.php): scan history and a form to compare two scans
- Findings (findings.php): search and filters
- Finding (finding.php): what the scanner said, the evidence with code snippets and the linked asset and flows
- Compare (compare.php): which findings are new, resolved, changed or the same
- Report (report.php): one scan with its assets, flows and report sections

## Client advice

- Libraries: Chart.js for the charts and Bootstrap for the layout. We didn't use rock db because it hasn't been updated since 2015 and doesn't work with PHP 8
- Array check: empty lists and empty objects are kept apart when reading the JSON, and arrays in the URL get ignored
- PHP version: uses json_validate from PHP 8.3 with a fallback for the PHP 8.2 in XAMPP
- Unique ids: links use the database id instead of the mock repo URLs
- Nesting: report sections are shown level by level and all text is escaped so code with tags or brackets can't break the page
