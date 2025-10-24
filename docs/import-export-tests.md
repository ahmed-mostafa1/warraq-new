# Import & Export Smoke Tests

Use these quick scenarios to verify the end-to-end import/export flow after completing Phase 5.

---

## 1) Import a valid CSV (5 rows)
- Prepare a CSV that matches the template headers and includes 5 valid rows.
- Run:
  ```bash
  curl -F "file=@docs/sample-import.csv" http://127.0.0.1:8000/api/members/import
  ```
  *(Replace with your sample file if it contains exactly 5 valid rows.)*
- Expected response: `{"inserted":5,"updated":0,"failed":0,"warnings":[],"failure_report_id":null}`

## 2) Import the same file again
- Re-run the same command against the identical file.
- Expected response: `{"inserted":0,"updated":5,"failed":0,...}`
- Verify that the last updated timestamps change for those members.

## 3) Import with invalid rows (future dob, bad gender)
- Create a small CSV that mixes valid and invalid rows (e.g., one row with `dob=2030-01-01`, another with `gender=other`).
- Import via curl as above.
- Expected response: `failed=2` and `failure_report_id` populated (e.g., `20250116-113000-abc123`).
- Download the failure CSV:
  ```bash
  curl -L -o failures.csv http://127.0.0.1:8000/api/import-failures/20250116-113000-abc123
  ```
- Inspect `failures.csv` to confirm it contains:
  - `row_number`
  - `error_fields` (semicolon-separated invalid columns)
  - `error_messages` (pipe-separated messages)
  - Original column data (`name` … `notes`)

## 4) Export CSV & XLSX
- Export CSV:
  ```bash
  curl -L -o members.csv "http://127.0.0.1:8000/api/members/export?format=csv"
  ```
- Export XLSX:
  ```bash
  curl -L -o members.xlsx "http://127.0.0.1:8000/api/members/export?format=xlsx"
  ```
- Open both files in Excel or LibreOffice and confirm:
  - Header order: `name, national_id, gender, dob, phone, address, unit, membership_type, status, financial_support, notes`
  - `financial_support` values are `1` or `0`
  - `dob` formatted as `YYYY-MM-DD`
  - `status` tokens are `active` / `inactive`
