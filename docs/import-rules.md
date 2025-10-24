# Import Rules for Administrators

Guidance for preparing CSV files that load cleanly into the Warraq offline members database.

## Required Columns & Formats

The CSV must use UTF-8 encoding, include the header row exactly as below, and keep columns in this order:

```
name,national_id,gender,dob,phone,address,unit,membership_type,status,financial_support,notes
```

| Column | Required | Accepted values | Valid example | Invalid example |
| --- | --- | --- | --- | --- |
| `name` | Yes | Text ≤150 chars | `محمد الهواري` | *(empty)* |
| `national_id` | No | Unique string when present | `29801152345678` | Duplicate of another non-empty value |
| `gender` | No | `male`, `female`, or empty | `female` | `f` |
| `dob` | No | `YYYY-MM-DD`, not in the future | `1985-04-12` | `2030-01-01` |
| `phone` | No | Text ≤30 chars | `01001234567` | `0100-123-4567-EXT-9999-OVERFLOW` |
| `address` | No | Free text | `"6 October, Giza"` | — |
| `unit` | No | Free text | `حلوان` | — |
| `membership_type` | No | Free text | `committee` | — |
| `status` | No | `active`, `inactive`, or empty (defaults to `active`) | `inactive` | `pending` |
| `financial_support` | No | `1`, `0`, `TRUE`, `FALSE` (case-insensitive). Empty → `0`. | `TRUE` | `yes` |
| `notes` | No | Free text | `عضو نشط منذ 2015` | — |

All string values are trimmed; empty strings convert to `null` where allowed.

## Upsert Behaviour
- `national_id` acts as the business key.
- If a row contains a non-empty `national_id` that matches an existing member, the import will update that member with the new values (blank fields do **not** erase existing data unless explicitly set to empty strings in later phases).
- If `national_id` is empty or missing, the row inserts as a brand-new member.
- Duplicate `national_id` values inside the same file are processed in order; later rows overwrite earlier ones and are flagged for review so admins can resolve the duplication.

## Error Handling Policy (Phase 5 Preview)
- Imports perform row-level validation and continue processing even when errors occur.
- The final summary will report:
  - Total rows processed, success count, failure count.
  - A downloadable CSV containing only failed rows with appended error reasons.
- Example error messages:
  - `Row 7: dob 2030-01-01 is in the future.`
  - `Row 12: gender must be male, female, or empty.`
  - `Row 18: national_id duplicates an existing member and cannot be inserted without updates.`
- Non-fatal normalisations (trimming, uppercase booleans, defaulting empty status to `active`) are applied silently and do not produce error messages.

## Best Practices
- Always export using UTF-8 encoding without BOM to avoid stray characters.
- Trim spaces in spreadsheets before export; the system will also trim on import.
- Keep `dob` in ISO format (`YYYY-MM-DD`). Use consistent Gregorian dates.
- For large files (>10k rows), split into manageable batches to simplify error recovery and ensure smooth desktop performance.
- Avoid formulas in cells; paste values before exporting to CSV.
- Retain a copy of the original file so corrections can be reapplied quickly if the error report indicates multiple issues.

## Phase 5 Processing Notes
- Each row is trimmed, normalised (booleans → 1/0, status defaults to `active`), and validated before it is created or updated.
- `national_id` is the upsert key: matches update existing records, blanks create new ones, duplicates inside the same file are rejected and reported.
- Failed rows are written to `storage/app/import_failures/{id}.csv` with the following columns: `row_number`, `error_fields`, `error_messages`, followed by the original data columns (`name` … `notes`).
- `error_fields` lists the invalid columns separated by semicolons; `error_messages` combines human-readable messages using `|`. This file can be downloaded through `GET /api/import-failures/{id}`.
