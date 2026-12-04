# Test data for the importer

These files are deliberately broken or unusual. Expected behaviour is defined in
`HackCamp_Requirements_and_Use_Cases.docx`, section 7.

| File | Problem | Expected result | Test |
|---|---|---|---|
| invalid-truncated.json | JSON cut off in the middle of an object | Reject with a parse error. DB unchanged. Exit code is not zero | AT-04 |
| invalid-missing-metadata.json | No `report_metadata` entry | Reject with "report has no report_metadata" | AT-05 |
| invalid-finding-missing-id.json | Finding with no `finding_id` | Reject the whole report with no partial rows. The error names the entry index and field | AT-06 |
| invalid-wrong-types.json | `line_start` is a string | Reject because line_start must be an integer | AT-07 |
| edge-empty-array.json | `[]` | Reject with "no reports found" and do not crash | AT-08 |
| edge-unknown-entry-type.json | Entry type `dependency_sbom` is not in the schema | Import it. Store the unknown entry raw and print a warning | AT-09 |

The real files (payments-web, payments-api and gateway) cover AT-01, AT-02, AT-03, AT-10 and AT-16.
