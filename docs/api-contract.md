# Warraq Offline Members App — API Contract (Phase 2)

Defines the REST endpoints that power the offline members-management system. These specifications enable the React client to integrate with the Laravel backend in later phases.

## 1. Conventions
- **Base URLs**
  - Development: `http://127.0.0.1:8000/api`
  - Production: `/api`
- **Content-Type**
  - Requests and responses use `application/json; charset=utf-8`, unless otherwise noted (imports use `multipart/form-data`, exports/backups return binary files with `application/octet-stream` or format-specific MIME types).
- **Pagination**
  - Endpoints returning collections follow Laravel’s paginator payload:
    ```json
    {
      "data": [ /* records */ ],
      "links": {
        "first": "http://127.0.0.1:8000/api/members?page=1",
        "last": "http://127.0.0.1:8000/api/members?page=5",
        "prev": null,
        "next": "http://127.0.0.1:8000/api/members?page=2"
      },
      "meta": {
        "current_page": 1,
        "from": 1,
        "last_page": 5,
        "path": "http://127.0.0.1:8000/api/members",
        "per_page": 20,
        "to": 20,
        "total": 96
      }
    }
    ```
  - Default `per_page` is 20 unless a `page[size]` override is introduced in future versions.
- **Error Envelope**
  - All error responses (4xx/5xx) follow:
    ```json
    {
      "message": "Human-readable summary",
      "errors": {
        "field": ["Message"],
        "...": ["..."]
      },
      "code": "optional_machine_code"
    }
    ```
  - 422 responses populate the `errors` object with per-field messages; other status codes may omit it.

## 2. Endpoints

### 2.a Health
- `GET /api/health`
  - **Response 200**
    ```json
    { "ok": true }
    ```

### 2.b Members

#### Member resource shape
```json
{
  "id": 42,
  "name": "محمد الهواري",
  "national_id": "29801152345678",
  "gender": "male",
  "dob": "1985-04-12",
  "phone": "01001234567",
  "address": "شارع الثورة، القاهرة",
  "unit": "القاهرة",
  "membership_type": "committee",
  "status": "active",
  "financial_support": true,
  "notes": "قيادي قديم",
  "created_at": "2025-01-10T09:30:15+02:00",
  "updated_at": "2025-01-11T14:42:03+02:00"
}
```
- Types: booleans represented as true/false, nullable strings return `null`, timestamps ISO 8601 with local offset.

#### GET /api/members
- **Query parameters**
  - `page` (integer, optional, default 1)
  - `search` (string, optional; matches name, national_id, phone)
  - `unit` (string, optional)
  - `status` (string, optional; `active` or `inactive`)
  - `membership_type` (string, optional)
- **Response 200**
  - Laravel paginator with `data` array of Member objects (see shape above).

#### POST /api/members
- **Request Body**
  ```json
  {
    "name": "سارة إبراهيم",
    "national_id": "30107234567890",
    "gender": "female",
    "dob": "1990-07-23",
    "phone": "01098765432",
    "address": "15 شارع النصر، المعادي",
    "unit": "المعادي",
    "membership_type": "divisionSecretary",
    "status": "inactive",
    "financial_support": false,
    "notes": "إجازة سنوية"
  }
  ```
- **Response 201**
  - Returns full Member object.
- **Response 422**
  - Validation errors per rules in section 3.

#### GET /api/members/{id}
- Returns Member by numeric id.
- **Response 404** when id not found.

#### PUT /api/members/{id}
- **Body**
  - Same schema as POST; all mutable fields included (partial updates not supported in v1).
- **Response 200**
  - Updated Member object.
- **Response 404** when id not found.
- **Response 422** for validation errors.

#### DELETE /api/members/{id}
- **Response 204** on success.
- **Response 404** when id not found.

### 2.c Import
- `POST /api/members/import`
  - **Content-Type:** `multipart/form-data`
  - **Form fields**
    - `file` (required): CSV or XLSX file adhering to Phase 1 template.
  - **Behaviour**
    - Rows upsert using `national_id` when provided, otherwise insert.
    - Whitespace trimmed; `status` defaults to `active` if empty; booleans normalised.
  - **Response 200**
    ```json
    {
      "inserted": 8,
      "updated": 3,
      "failed": 1,
      "warnings": [
        "Row 12: national_id missing; inserted as new member."
      ],
      "failed_report_url": null
    }
    ```
  - **Response 422**
    - Returns validation errors keyed by row number (`errors["rows"][<index>]` pattern).
  - **Typical validation failures**
    - Future `dob`, invalid `gender`, duplicate `national_id`, missing required `name`.
  - **Accepted columns/order:** `name,national_id,gender,dob,phone,address,unit,membership_type,status,financial_support,notes`.

### 2.d Export
- `GET /api/members/export`
  - **Query parameters**
    - `format` (optional, default `xlsx`; allowed `csv`, `xlsx`).
  - **Response 200**
    - File download with `Content-Disposition: attachment; filename="members-20250110-0930.xlsx"`.
  - **Response 400** if unsupported format requested.

### 2.e Stats
- `GET /api/stats`
  - **Response 200**
    ```json
    {
      "total": 126,
      "byGender": [
        { "key": "male", "count": 72 },
        { "key": "female", "count": 49 },
        { "key": "unspecified", "count": 5 }
      ],
      "byUnit": [
        { "key": "القاهرة", "count": 18 },
        { "key": "حلوان", "count": 15 }
      ],
      "byMembershipType": [
        { "key": "committee", "count": 20 },
        { "key": "regular", "count": 38 },
        { "key": "unspecified", "count": 12 }
      ],
      "ageBuckets": [
        { "bucket": "<25", "count": 9 },
        { "bucket": "25-34", "count": 31 },
        { "bucket": "35-44", "count": 36 },
        { "bucket": "45-54", "count": 28 },
        { "bucket": "55+", "count": 22 },
        { "bucket": "unspecified", "count": 0 }
      ]
    }
    ```
  - Bucket edges: lower bound inclusive, upper bound exclusive (e.g., `25-34` means ≥25 and <35); `unspecified` represents missing or invalid `dob`.

### 2.f Backup
- `GET /api/backup`
  - Generates a ZIP archive, `warraq-YYYYMMDD-HHMM.zip`, containing the SQLite database.
  - **Response 200**
    - Binary file with `Content-Disposition: attachment; filename="warraq-20250110-0930.zip"`.
  - **Response 500** if backup generation fails.

## 3. Validation Rules
- `name`: required, string, trimmed, max 150 characters.
- `national_id`: string, nullable, must be unique across non-null values.
- `gender`: nullable enum (`male`, `female`).
- `dob`: nullable ISO `YYYY-MM-DD`; must not be future date.
- `phone`: nullable string, max 30 characters.
- `status`: enum (`active`, `inactive`), defaults to `active` when omitted.
- `financial_support`: boolean; accepts `true`, `false`, `1`, `0` (case-insensitive).
- `notes`, `address`, `unit`, `membership_type`: nullable strings.
- Import rows apply same validations per column.

**Example 422 response**
```json
{
  "message": "The given data was invalid.",
  "errors": {
    "name": ["The name field is required."],
    "dob": ["The dob must not be in the future."],
    "gender": ["The selected gender is invalid."]
  }
}
```

## 4. Error Handling
- **400 Bad Request** — malformed query/body.
  ```json
  { "message": "Invalid format parameter.", "code": "bad_request" }
  ```
- **404 Not Found** — resource missing.
  ```json
  { "message": "Member not found.", "code": "not_found" }
  ```
- **409 Conflict** — duplicate `national_id` on create.
  ```json
  { "message": "national_id already exists.", "code": "conflict" }
  ```
- **413 Payload Too Large** — import file exceeds limit.
  ```json
  { "message": "Upload exceeds 10 MB limit.", "code": "payload_too_large" }
  ```
- **422 Unprocessable Entity** — validation problems (see example above).
- **500 Internal Server Error** — unexpected failure.
  ```json
  { "message": "Unexpected server error. Please retry.", "code": "server_error" }
  ```

## 5. Security Notes (Future)
- Authentication will use token-based Bearer headers once implemented (`Authorization: Bearer <token>`).
- Rate limiting is currently unnecessary in the offline desktop context; revisit for cloud deployments.
- CSRF protection not applied to API endpoints; ensure UI uses token auth when added.
- File uploads should pass through antivirus / content scanning in later phases when online sync is introduced.

## 6. Versioning
- The base path remains `/api` without explicit versioning in URLs for v1.
- Breaking changes will be handled by:
  - Introducing new endpoints or fields with backward compatibility.
  - Tagging releases and documenting changes in `docs/changelog.md` (future).
  - Considering `/api/v2` namespace if incompatible changes become unavoidable.

## 7. Phase 2 Acceptance Checklist
- [ ] All required endpoints documented with parameters and sample payloads.
- [ ] Validation and error conventions approved by backend lead.
- [ ] Import/export behaviour aligned with Phase 1 data rules.
- [ ] Stats and backup endpoints meet analytics/ops requirements.
- [ ] Example requests/responses verified against frontend expectations.
