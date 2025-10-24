# Laravel Production Hardening

These steps prepare the Laravel backend for an offline production build. Execute them from the `backend/` directory unless noted otherwise.

## Composer & Autoloader
```bash
composer install --no-dev --optimize-autoloader
php artisan key:generate --ansi   # run once per environment
```

## Cache Configuration
```bash
php artisan config:cache
php artisan route:cache
php artisan view:cache
```

> Rerun the commands after changing environment variables or routes.

## File Permissions
Ensure the web runtime can write to:
- `storage/`
- `bootstrap/cache`

On Windows this happens automatically; on Linux/macOS use:
```bash
chmod -R ug+rw storage bootstrap/cache
```

## Logging
Set production defaults in `.env`:
```
APP_ENV=production
APP_DEBUG=false
LOG_CHANNEL=daily
LOG_LEVEL=warning
```

## Database Location
For Phase 8 the SQLite database remains at `backend/database/database.sqlite`.
During packaging (Phase 9) move it to `%APPDATA%\Warraq\data\database.sqlite` and update `DB_DATABASE` accordingly.
