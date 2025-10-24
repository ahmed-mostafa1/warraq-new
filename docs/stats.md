# Members Statistics Endpoint

## Overview
`GET /api/stats` returns a summary of the members dataset tailored for dashboard usage. The response is cached briefly to keep the endpoint responsive even when accessed repeatedly.

### Response Shape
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
    { "key": "حلوان", "count": 15 },
    { "key": "unspecified", "count": 4 }
  ],
  "byMembershipType": [
    { "key": "committee", "count": 20 },
    { "key": "regular", "count": 38 },
    { "key": "unspecified", "count": 12 }
  ],
  "ageBuckets": [
    { "bucket": "<25",   "count": 9 },
    { "bucket": "25-34", "count": 31 },
    { "bucket": "35-44", "count": 36 },
    { "bucket": "45-54", "count": 28 },
    { "bucket": "55+",   "count": 22 }
  ]
}
```

## Aggregation Rules
- **total** – total rows in `members`.
- **byGender** – `male`, `female`, `unspecified` (null or empty). Counts sum to `total`.
- **byUnit** – groups by `unit`; null/empty → `unspecified`. Sorted by count desc, alpha as tie-breaker, limited to top 10.
- **byMembershipType** – same rules as unit.
- **ageBuckets** – ranges derived from `dob` using SQLite date math:
  - `<25` → age < 25
  - `25-34` → 25 ≤ age < 35
  - `35-44` → 35 ≤ age < 45
  - `45-54` → 45 ≤ age < 55
  - `55+`   → age ≥ 55
  - Rows without `dob` are excluded from buckets (so bucket totals ≤ `total`).

Age calculation uses `FLOOR((julianday('now') - julianday(dob)) / 365.2425)` and the bucket edges are inclusive of the lower bound and exclusive of the upper bound.

## Caching & Performance
- Results are cached via `Cache::remember` with a TTL defined by `config('stats.ttl')` (defaults to 30 seconds via `STATS_TTL` in `.env`).
- The `?cache=0` query parameter bypasses the cache for a fresh recomputation.
- SQL queries leverage `GROUP BY` and aggregated `CASE` expressions so the endpoint runs in a handful of database calls even on larger datasets.

## Manual Testing
1. Seed the database (`php artisan db:seed --class=MemberSeeder`).
2. Request summary:
   ```bash
   curl http://127.0.0.1:8000/api/stats
   ```
3. Bypass cache and verify different payloads immediately:
   ```bash
   curl "http://127.0.0.1:8000/api/stats?cache=0"
   ```
4. In the React app, temporarily render `<StatsPreview />` (see README) and press “Refresh (no cache)” to confirm UI integration.

