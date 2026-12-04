# Test data for the importer

These files are deliberately broken or unusual. Expected behaviour is defined in
`HackCamp_Requirements_and_Use_Cases.docx`, section 7.

| File | Problem | Expected result | Test |
|---|---|---|---|
| invalid-truncated.json | JSON cut off mid-object | Reject with a parse error; DB unchanged; non-zero exit | AT-04 |
| invalid-missing-metadata.json | No `report_metadata` entry | Reject: "report has no report_metadata" | AT-05 |
| invalid-finding-missing-id.json | Finding with no `finding_id` | Reject whole report; no partial rows; error names the entry index + field | AT-06 |
| invalid-wrong-types.json | `line_start` is a string | Reject: line_start must be an integer | AT-07 |
| edge-empty-array.json | `[]` | Reject: "no reports found"; no crash | AT-08 |
| edge-unknown-entry-type.json | Entry type `dependency_sbom` not in schema | Import; store the unknown entry raw; print a warning | AT-09 |

The real files (payments-web, payments-api, gateway) cover AT-01, 02, 03, 10 and 16.
