# Warraq Offline Members App — Phase 1 Plan

Concise deliverable that captures the foundational scope and rules for the offline members-management system before implementation work begins.

## v1.0 Feature Scope

### Must-have
- SQLite-backed `members` table with CRUD-ready schema and indexes defined.
- Deterministic CSV import template with validation and upsert behaviour agreed.
- Baseline statistics definitions prepared for future dashboard work.
- Backup storage convention established for production desktops.

### Nice-to-have
- Stretch validation rules (e.g., phone number formatting) documented for later phases.
- Notes on localisation, bulk import UX, and automated backup scheduling.

## Data Model
- **Table:** `members`
- **Fields**

| Field | Type | Required | Default | Notes |
| --- | --- | --- | --- | --- |
| `id` | integer (auto increment) | ✓ | auto | Primary key |
| `name` | string (≤150) | ✓ | — | Trimmed on write |
| `national_id` | string | — | null | Unique when present |
| `gender` | enum (`male`, `female`) | — | null | Empty <=> null |
| `dob` | date (`YYYY-MM-DD`) | — | null | Must not be future date |
| `phone` | string (≤30) | — | null | Trimmed |
| `address` | string | — | null | |
| `unit` | string | — | null | Indexed |
| `membership_type` | string | — | null | Indexed |
| `status` | enum (`active`, `inactive`) | — | `active` | Indexed |
| `financial_support` | boolean | — | `false` | 1/0 persistence |
| `notes` | text | — | null | Free-form |
| `created_at` | timestamp | ✓ | current | |
| `updated_at` | timestamp | ✓ | current | |

- **Indexes**
  - `unique(national_id)` applied where `national_id` is not null.
  - Non-unique indexes on `unit`, `membership_type`, and `status`.

## Import/Export Template
- **Column order:** `name`, `national_id`, `gender`, `dob`, `phone`, `address`, `unit`, `membership_type`, `status`, `financial_support`, `notes`.
- **Accepted formats:**
  - `gender`: `male`, `female`, or empty.
  - `dob`: ISO `YYYY-MM-DD`; must not exceed current date.
  - `status`: `active`, `inactive`; empty defaults to `active`.
  - `financial_support`: `1`/`0` or `TRUE`/`FALSE` (case-insensitive). Export as `1` or `0`.
  - Strings trimmed; empty strings stored as `null` where allowed.
- **Upsert key:** `national_id`. When present it identifies updates; blank `national_id` rows always insert new members.

## Validation Rules
- Reject rows with missing `name` or `name` longer than 150 characters.
- Reject `national_id` strings that duplicate existing non-null values (upsert handled separately).
- Reject `gender` values outside `male`, `female`, or empty.
- Reject `dob` values not in `YYYY-MM-DD` format or set in the future.
- Reject `phone` values over 30 characters.
- Coerce boolean representations (`1`, `0`, `true`, `false`) case-insensitively; reject any other value.
- Trim whitespace on all string fields prior to validation.

## Stats Definitions
- **Total members:** Count of all rows.
- **By gender:** Buckets for `male`, `female`, and `unspecified` (null/empty).
- **By unit:** Top 10 units by member count, grouped descending; remaining aggregated as “Other” in later phases.
- **By membership type:** Counts per value plus “Unspecified” bucket.
- **Age buckets:** Derived from `dob` relative to “now” at runtime:
  - `<25`
  - `25–34`
  - `35–44`
  - `45–54`
  - `55+`
  - Lower bounds inclusive; upper bounds exclusive (e.g., `25–34` covers ages ≥25 and <35).

## Backup Policy
- Production database located at `%APPDATA%\Warraq\data\database.sqlite`.
- Manual backup initiated from UI creates archives under `%APPDATA%\Warraq\storage\backups\` by default.
- Backup filename pattern: `warraq-YYYYMMDD-HHMM.zip`.
- Future enhancements may allow user-selected destinations, but v1 assumes local filesystem write access.

## Phase 1 Acceptance Checklist
- [ ] Plan reviewed and approved by stakeholders.
- [ ] Data model signed off with backend lead.
- [ ] Import/export template circulated to data owners.
- [ ] Validation and error-reporting approach acknowledged by QA.
- [ ] Backup policy validated against deployment environment.
