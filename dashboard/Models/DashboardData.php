<?php
declare(strict_types=1);

require_once __DIR__ . '/Database.php';

// All the SQL for the dashboard. Every number on the pages comes from here, nothing is hard coded
class DashboardData
{
    // filter name in the URL => column in the findings table
    public const FILTERS = array(
        'priority' => 'priority',
        'category' => 'category',
        'severity' => 'detection_severity',
        'pqc' => 'pqc_relevance',
        'review' => 'review_status',
    );

    // the newest report of each repository
    private const LATEST_REPORTS = 'SELECT DISTINCT ON (repository_id) id FROM scanner_reports ORDER BY repository_id, generated_at DESC';

    public function __construct(private PDO $db)
    {
    }

    public static function connect(): self
    {
        return new self(Database::getConnection());
    }

    private function query(string $sql, array $params = array()): array
    {
        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    private function queryOne(string $sql, array $params = array()): ?array
    {
        return $this->query($sql, $params)[0] ?? null;
    }

    // ----- overview -----

    public function totals(): array
    {
        $latest = self::LATEST_REPORTS;
        return $this->queryOne(
            "SELECT (SELECT count(*) FROM seeded_repositories) AS repositories,
                    (SELECT count(*) FROM seeded_scans) AS scans,
                    (SELECT count(*) FROM seeded_scans WHERE status = 'FAILED') AS failed_scans,
                    (SELECT count(*) FROM findings WHERE report_id IN ($latest)) AS findings,
                    (SELECT count(*) FROM findings WHERE report_id IN ($latest) AND priority = 'P1') AS p1_findings,
                    (SELECT count(*) FROM crypto_assets WHERE report_id IN ($latest)) AS assets,
                    (SELECT count(*) FROM crypto_flows WHERE report_id IN ($latest)) AS flows"
        );
    }

    public function countFindingsBy(string $filter): array
    {
        $column = self::FILTERS[$filter];
        return $this->query(
            "SELECT COALESCE($column, 'not reported') AS label, count(*) AS total
             FROM findings WHERE report_id IN (" . self::LATEST_REPORTS . ")
             GROUP BY 1 ORDER BY total DESC"
        );
    }

    // the scanner's own total next to what we actually imported (12 vs 14 for payments-web)
    public function summaryCheck(): array
    {
        return $this->query(
            "SELECT sr.id AS report_id, r.name AS repository, sr.generated_at,
                    sr.summary_total_findings AS scanner_total,
                    count(f.id) AS imported,
                    count(f.id) FILTER (WHERE f.visibility = 'primary') AS primary_count,
                    count(f.id) FILTER (WHERE f.visibility = 'contextual') AS contextual_count
             FROM scanner_reports sr
             JOIN seeded_repositories r ON r.id = sr.repository_id
             LEFT JOIN findings f ON f.report_id = sr.id
             GROUP BY sr.id, r.name
             ORDER BY r.name, sr.generated_at DESC"
        );
    }

    // ----- repositories -----

    public function repositories(): array
    {
        return $this->query(
            "SELECT r.id, r.name, r.url, r.branch,
                    last_scan.status AS last_scan_status, last_scan.scanned_at AS last_scan_at,
                    last_report.id AS latest_report_id, last_report.generated_at AS last_report_at,
                    (SELECT count(*) FROM seeded_scans s WHERE s.repository_id = r.id) AS scan_count,
                    (SELECT count(*) FROM findings f WHERE f.report_id = last_report.id) AS finding_count,
                    (SELECT count(*) FROM findings f WHERE f.report_id = last_report.id AND f.priority = 'P1') AS p1_count,
                    (SELECT max(s.imported_at) FROM seeded_scans s WHERE s.repository_id = r.id) AS imported_at
             FROM seeded_repositories r
             LEFT JOIN LATERAL (
                 SELECT s.status, COALESCE(s.started_at, s.finished_at) AS scanned_at FROM seeded_scans s
                 WHERE s.repository_id = r.id ORDER BY COALESCE(s.started_at, s.finished_at) DESC LIMIT 1
             ) last_scan ON TRUE
             LEFT JOIN LATERAL (
                 SELECT sr.id, sr.generated_at FROM scanner_reports sr
                 WHERE sr.repository_id = r.id ORDER BY sr.generated_at DESC LIMIT 1
             ) last_report ON TRUE
             ORDER BY r.name"
        );
    }

    public function repository(string $id): ?array
    {
        foreach ($this->repositories() as $repo) {
            if ($repo['id'] === $id) {
                return $repo;
            }
        }
        return null;
    }

    public function scanHistory(string $repositoryId): array
    {
        return $this->query(
            'SELECT s.ordinal, s.status, s.commit_sha, s.started_at, s.finished_at,
                    sr.id AS report_id, sr.generated_at, sr.summary_total_findings,
                    (SELECT count(*) FROM findings f WHERE f.report_id = sr.id) AS imported_findings
             FROM seeded_scans s
             LEFT JOIN scanner_reports sr ON sr.scan_id = s.id
             WHERE s.repository_id = ?
             ORDER BY s.ordinal DESC',
            array($repositoryId)
        );
    }

    public function reportsFor(string $repositoryId): array
    {
        return $this->query('SELECT id, generated_at FROM scanner_reports WHERE repository_id = ? ORDER BY generated_at DESC', array($repositoryId));
    }

    // ----- findings -----

    public function findings(array $filters): array
    {
        $where = array();
        $params = array();

        if ($filters['report']) {
            $where[] = 'f.report_id = :report';
            $params['report'] = $filters['report'];
        } else {
            $where[] = 'f.report_id IN (' . self::LATEST_REPORTS . ')';
        }
        if ($filters['repo']) {
            $where[] = 'sr.repository_id = :repo';
            $params['repo'] = $filters['repo'];
        }
        foreach (self::FILTERS as $name => $column) {
            if ($filters[$name]) {
                $where[] = "f.$column = :$name";
                $params[$name] = $filters[$name];
            }
        }
        if ($filters['q']) {
            // PDO won't let one placeholder be used twice, so there are two
            $where[] = '(f.title ILIKE :q1 OR EXISTS (SELECT 1 FROM finding_evidence fe WHERE fe.finding_id = f.id AND fe.file_path ILIKE :q2))';
            $params['q1'] = $params['q2'] = '%' . addcslashes($filters['q'], '%_\\') . '%';
        }

        return $this->query(
            'SELECT f.id, f.finding_id, f.title, f.category, f.priority, f.detection_severity, f.pqc_relevance,
                    r.name AS repository, sr.generated_at,
                    (SELECT fe.file_path || \':\' || COALESCE(fe.line_start::text, \'\') FROM finding_evidence fe
                     WHERE fe.finding_id = f.id ORDER BY fe.ordinal LIMIT 1) AS location
             FROM findings f
             JOIN scanner_reports sr ON sr.id = f.report_id
             JOIN seeded_repositories r ON r.id = sr.repository_id
             WHERE ' . implode(' AND ', $where) . '
             ORDER BY f.priority, r.name, f.finding_id',
            $params
        );
    }

    // values for the filter dropdowns
    public function filterOptions(): array
    {
        $options = array();
        foreach (self::FILTERS as $name => $column) {
            $options[$name] = array_column($this->query("SELECT DISTINCT $column AS v FROM findings WHERE $column IS NOT NULL ORDER BY 1"), 'v');
        }
        return $options;
    }

    public function finding(string $id): ?array
    {
        return $this->queryOne(
            'SELECT f.*, r.id AS repository_id, r.name AS repository, sr.generated_at
             FROM findings f
             JOIN scanner_reports sr ON sr.id = f.report_id
             JOIN seeded_repositories r ON r.id = sr.repository_id
             WHERE f.id = ?',
            array($id)
        );
    }

    public function evidence(string $findingId): array
    {
        return $this->query('SELECT * FROM finding_evidence WHERE finding_id = ? ORDER BY ordinal', array($findingId));
    }

    public function linkedAssetsAndFlows(string $findingId): array
    {
        return $this->query(
            "SELECT 'Asset' AS kind, a.title, a.priority FROM asset_findings af JOIN crypto_assets a ON a.id = af.asset_id WHERE af.finding_id = :a
             UNION ALL
             SELECT 'Flow', cf.title, cf.priority FROM flow_findings ff JOIN crypto_flows cf ON cf.id = ff.flow_id WHERE ff.finding_id = :b",
            array('a' => $findingId, 'b' => $findingId)
        );
    }

    // ----- one report -----

    public function report(string $id): ?array
    {
        return $this->queryOne(
            'SELECT sr.*, r.id AS repository_id, r.name AS repository, s.commit_sha,
                    (SELECT count(*) FROM findings f WHERE f.report_id = sr.id) AS imported_findings
             FROM scanner_reports sr
             JOIN seeded_repositories r ON r.id = sr.repository_id
             LEFT JOIN seeded_scans s ON s.id = sr.scan_id
             WHERE sr.id = ?',
            array($id)
        );
    }

    public function assetsAndFlows(string $reportId): array
    {
        return $this->query(
            "SELECT 'Asset' AS kind, asset_id AS code, title, priority, crypto_agility_risk FROM crypto_assets WHERE report_id = :a
             UNION ALL
             SELECT 'Flow', flow_id, title, priority, crypto_agility_risk FROM crypto_flows WHERE report_id = :b
             ORDER BY kind, code",
            array('a' => $reportId, 'b' => $reportId)
        );
    }

    // the long text parts of a report (audit report, planning guidance...) stored as nested JSON
    public function reportSections(string $reportId): array
    {
        return $this->query(
            "SELECT type::text AS type, data::text AS json FROM scanner_report_entries
             WHERE report_id = ? AND type NOT IN ('finding', 'crypto_inventory_asset', 'crypto_flow')
             ORDER BY ordinal",
            array($reportId)
        );
    }

    // ----- compare two scans -----

    // Finding IDs repeat in every report, so findings are matched by fingerprint instead
    public function compare(string $olderId, string $newerId): array
    {
        $fields = array('priority', 'detection_severity', 'pqc_relevance', 'crypto_agility_risk', 'review_status');
        $load = function (string $reportId) use ($fields): array {
            $rows = $this->query('SELECT id, finding_id, fingerprint, title, ' . implode(', ', $fields) . ' FROM findings WHERE report_id = ?', array($reportId));
            return array_column($rows, null, 'fingerprint');
        };
        $older = $load($olderId);
        $newer = $load($newerId);
        $result = array('new' => array(), 'resolved' => array(), 'changed' => array(), 'unchanged' => array());

        foreach ($newer as $fingerprint => $finding) {
            if (!isset($older[$fingerprint])) {
                $result['new'][] = $finding;
                continue;
            }
            $finding['changes'] = array();
            foreach ($fields as $field) {
                if ($older[$fingerprint][$field] !== $finding[$field]) {
                    $finding['changes'][] = label($field) . ': ' . label($older[$fingerprint][$field]) . ' to ' . label($finding[$field]);
                }
            }
            $result[$finding['changes'] ? 'changed' : 'unchanged'][] = $finding;
        }
        foreach ($older as $fingerprint => $finding) {
            if (!isset($newer[$fingerprint])) {
                $result['resolved'][] = $finding;
            }
        }
        return $result;
    }
}
