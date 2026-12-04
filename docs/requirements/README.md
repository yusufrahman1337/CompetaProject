# Requirements & Use Cases

HackCamp 2026 · Competa project · Scanner JSON → PostgreSQL → Dashboard

This is the short version. The full detail, including use case flows, all numbered requirements and the traceability matrix, is in the team's Requirements & Use Cases document. The same stories are on the Trello board (User Stories list).

## 1. Actors

Who creates the information and who reads it. This is our working answer and still needs confirming with the client.

| Actor | Creates or reads | What they want |
|---|---|---|
| **Cryptologist / security reviewer** (main user) | Reads | Find the most important findings and check the evidence (file, line, code) quickly. |
| **Engineering manager** | Reads | An overview per repository and whether things got better or worse between scans. |
| **Data engineer / import operator** | Creates (imports) | Load reports reliably with no duplicates and know when an import failed. |

The scanner itself is not an actor. It only supplies the JSON files.

## 2. Use case diagram

![Use case diagram](use-case-diagram.png)

To edit the diagram, open `use-case-diagram.drawio` at [app.diagrams.net](https://app.diagrams.net) (free).

## 3. User stories

| ID | User story | Priority |
|---|---|---|
| UC-01 | As a data engineer, I want to import a scanner JSON report so that its findings are stored in PostgreSQL. | Must |
| UC-02 | As a data engineer, I want importing the same file again to change nothing so that we never get duplicate records. | Must |
| UC-03 | As a data engineer, I want a newer scan of an existing repo added as a new scan so that the scan history is kept. | Should |
| UC-04 | As a data engineer, I want broken or incomplete files rejected with a clear error so that bad data never gets in. | Must |
| UC-05 | As a data engineer, I want failed scans (e.g. acme/gateway) recorded so that we can see a repo was not scanned properly. | Must |
| UC-06 | As a manager, I want an overview of totals and charts so that I understand the situation at a glance. | Must |
| UC-07 | As a manager, I want a list of repositories with their latest scan date and status so that I know which need attention. | Must |
| UC-08 | As a manager, I want to compare two scans of the same repo so that I can see what is new, resolved or unchanged. | Should |
| UC-09 | As a cryptologist, I want to search and filter findings (repo, scan, priority, category, PQC relevance) so that I can focus on what matters. | Must |
| UC-10 | As a cryptologist, I want to open a finding and see its evidence and linked asset and flow so that I can check it. | Must |
| UC-11 | As a cryptologist, I want to explore crypto assets and flows so that I understand how findings relate. | Should |
| UC-12 | As a data engineer, I want to see whether summary totals match the imported data and when each repo was last imported so that I can trust the numbers. | Should |

**Must** = needed for the demo. **Should** = expected by the judges, so do these once the Musts work.
Scanner assessments are provisional: show them as "reported by scanner", never as a final verdict.

## 4. Requirements

| ID | Requirement | Type | Priority |
|---|---|---|---|
| R1 | Read the supplied JSON files directly (file or folder path). | Functional | Must |
| R2 | Handle both file shapes: report arrays (payments-api holds 2 reports in one file) and the failed scan record (gateway). | Functional | Must |
| R3 | Validate before saving. Reject broken files with a clear error and save nothing from that report (one transaction per report). | Functional | Must |
| R4 | Importing the same report twice creates no duplicates. | Functional | Must |
| R5 | A newer scan of the same repo is added as a new scan. Old scans are kept. | Functional | Must |
| R6 | Missing optional values are stored as NULL, not a crash. | Functional | Must |
| R7 | Print and log the result of every import (created / skipped / failed + reason). | Functional | Must |
| R8 | Tables for repository, scan, finding, evidence, assessment, crypto asset, crypto flow, summary and import log. | Functional | Must |
| R9 | Identify a repo by its URL. The name inside the report (`github-com-acme-…`) differs from `acme/…`. | Functional | Must |
| R10 | Identify a scan by repo + `generated_at`, not commit SHA (both payments-api scans share one commit). | Functional | Must |
| R11 | Finding IDs (e.g. `CRYPTO-TLS-001`) are unique per scan only. Use `finding_fingerprint` to match findings across scans. | Functional | Must |
| R12 | Primary keys, foreign keys, unique and check constraints are enforced in the database. | Functional | Must |
| R13 | All dashboard data comes from the database. Nothing is hard coded. | Functional | Must |
| R14 | Dashboard has an overview, repo list with last scan status, findings filter/search, finding detail with evidence and scan comparison. | Functional | Must |
| R15 | Failed scans are shown clearly ("last scan failed"), not as 0 findings. | Functional | Must |
| R16 | Where the summary total differs from the imported rows (payments-web: 12 vs 14), show both and explain why. | Functional | Should |
| R17 | Assessments are labelled "reported by scanner" (provisional). | Functional | Must |
| R18 | Every page has a useful empty state and error state. | Nonfunctional | Must |
| R19 | Someone outside the team can set it up from the README. | Nonfunctional | Must |
| R20 | Automated tests or a demo cover valid input, invalid input, repeated imports and data integrity. | Nonfunctional | Must |

## 5. Acceptance tests

Run these once the app works and record Pass or Fail. Together they form the "testing evidence" deliverable. The broken input files are in [`/test-data`](../../test-data).

| ID | Test | Expected result | Req. | Pass? |
|---|---|---|---|---|
| AT-01 | Import payments-web into an empty database | 1 repo, 1 scan, 14 findings, 4 assets, 1 flow | R1, R8 | |
| AT-02 | Import payments-web again | No row counts change. Reported as "skipped" | R4 | |
| AT-03 | Import payments-api | 1 repo with 2 scans (1 Sep and 25 Oct 2026) | R2, R5, R10 | |
| AT-04 | Import `invalid-truncated.json` | Rejected with a parse error. Database unchanged | R3 | |
| AT-05 | Import `invalid-missing-metadata.json` | Rejected: no report_metadata | R3 | |
| AT-06 | Import `invalid-finding-missing-id.json` | Whole report rejected with no partial rows | R3 | |
| AT-07 | Import `invalid-wrong-types.json` | Rejected: line_start must be a number | R3 | |
| AT-08 | Import `edge-empty-array.json` | "No reports found" and no crash | R3, R6 | |
| AT-09 | Import `edge-unknown-entry-type.json` | Imported. Unknown entry kept and a warning printed | R6 | |
| AT-10 | Import acme-gateway.json | Repo shows "last scan failed, 25 Oct 2026", 0 findings | R2, R15 | |
| AT-11 | Insert a finding for a scan that does not exist | Database rejects it (foreign key) | R12 | |
| AT-12 | Open the overview after importing payments-web | Shows 14 findings and explains the summary's 12 | R16 | |
| AT-13 | Compare the two payments-api scans | Shows the differences or "No differences" | R14 | |
| AT-14 | Filter findings by priority P1 | Only P1 findings (3 for payments-web) | R14 | |
| AT-15 | Open the dashboard with the database stopped | Friendly error message, not a crash | R18 | |
| AT-16 | Run the importer on all files twice | Second run skips everything. Still 3 repos and 4 scans | R4 | |

## 6. Sprint 1 main success scenarios

Sprint 1 covers getting data in. Each use case below is also a Trello card with its tests as a "Test criteria" checklist.

### UC-01 Import a valid report
1. The data engineer runs the importer with a file or folder path.
2. The system reads the JSON and works out which file shape it is.
3. The system splits the file into one report per report_metadata entry.
4. The system checks each report is valid.
5. The system saves the repository, scan, findings, evidence, assessments, assets, flows and summary in one transaction.
6. The system prints "created" with the number of rows saved.

**Tests:** AT-01, AT-03, AT-11

### UC-02 Import the same report again with no duplicates
1. The data engineer runs the importer on a file that was already imported.
2. The system recognises the report by its repository, generated_at time and content hash.
3. The system makes no changes to the database.
4. The system prints "skipped: already imported".

**Alternative:** if the same report comes back with different content, the system replaces that scan's data in one go and prints "updated".

**Tests:** AT-02, AT-16

### UC-04 Reject a broken report
1. The data engineer imports a file that is broken or incomplete.
2. The system finds the problem while checking the report.
3. The system saves nothing from that report.
4. The system prints the file name, the reason and where the problem is.
5. The system carries on with any other files and finishes with an error code.

**Alternative:** an unknown entry type does not fail the report. The system keeps it as raw data and prints a warning.

**Tests:** AT-04, AT-05, AT-06, AT-07, AT-08, AT-09

### UC-05 Record a failed scan
1. The data engineer imports acme-gateway.json.
2. The system creates or finds the repository acme/gateway.
3. The system saves a scan with status FAILED, its start and finish times and no commit SHA (the file says "pending").
4. No findings are created.
5. The dashboard can later show "last scan failed" for this repo instead of 0 findings.

**Tests:** AT-10
