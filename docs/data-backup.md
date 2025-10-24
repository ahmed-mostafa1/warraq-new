# Data Backup Guide

## Locations
- **Development:** `backend/database/database.sqlite`
- **Production (Windows desktop):** `%APPDATA%\Warraq\data\database.sqlite`

## How the Backup Works
1. The backend resolves the active SQLite file path (`config/backup.php`).
2. If supported, SQLite `VACUUM INTO` creates a consistent snapshot inside `storage/app/backup_tmp/`.
3. The snapshot is zipped as `warraq-YYYYMMDD-HHMM.zip` containing `database.sqlite`.
4. The ZIP is streamed to the client and the temporary directory is cleaned up afterwards.

If `VACUUM INTO` is not available (older SQLite builds), the service falls back to copying the database file directly after logging a warning.

## Manual Restore Steps
1. Close the Warraq application to avoid DB locks.
2. Extract `database.sqlite` from the downloaded ZIP.
3. Replace the live database file:
   - Dev: overwrite `backend/database/database.sqlite`
   - Prod: overwrite `%APPDATA%\Warraq\data\database.sqlite`
4. Re-launch the application.

> Always keep a copy of the old database before overwriting, especially in production environments.

## Safety Notes
- Snapshots are created in `storage/app/backup_tmp/` and removed automatically when the download completes.
- No other assets (logs, configs) are included in the ZIP.
- Concurrent backups are discouraged; avoid triggering multiple backups simultaneously.
- Large databases (>100 MB) may require increasing PHP execution timeouts (`max_execution_time`) if backups are slow.

## Testing the Endpoint
```bash
curl -L -o warraq-backup.zip http://127.0.0.1:8000/api/backup
```
Open the ZIP and confirm that `database.sqlite` exists and has a non-zero size.
