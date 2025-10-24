# Warraq Developer Guide

## Development

### 1. Prerequisites
- PHP 8.2+ with `sqlite3` extension enabled
- Composer
- Node.js 18+ and npm 9+
- (Optional) VS Code with the REST Client extension

### 2. First-time setup

```bash
# Backend (Laravel)
cd backend
composer install
mkdir -p database
touch database/database.sqlite
php artisan migrate --force
php artisan db:seed --class=MemberSeeder

# Frontend (React + Vite)
cd ../frontend
npm install
```

#### Reset & Seed (any time you want fresh data)
```bash
cd backend
rm -f database/database.sqlite
touch database/database.sqlite
php artisan migrate --force
php artisan db:seed --class=MemberSeeder
```

### 3. Run everything
- **VS Code (recommended):** open the Command Palette (`Ctrl/Cmd` + `Shift` + `P`) → `Tasks: Run Task` → choose **Dev: Laravel + React**. This launches `php artisan serve` and `npm run dev` in parallel.
- **Manual terminals:** run `php artisan serve --host=127.0.0.1 --port=8000` inside `backend/`, then `npm run dev` inside `frontend/`.
- **Launch browser:** use the VS Code launch config “Launch App (Chrome)” or open http://127.0.0.1:5173 directly.

### 4. Connectivity test
- The React project ships with `src/components/ConnectivityTest.tsx`. Mount it temporarily in `frontend/src/App.tsx` to visualise API status:
  ```tsx
  import ConnectivityTest from "./components/ConnectivityTest";
  ```
  Render `<ConnectivityTest />` in the tree, refresh the page, and you should see “API OK”.

### 5. API quick tests (no Postman required)
- Install the **REST Client** extension in VS Code.
- Open `docs/api-tests.http`.
- Click “Send Request” above any request (health, members list, CRUD) to hit the running Laravel API instantly.

### 6. Stats quick test
- Import the lightweight preview component in `frontend/src/App.tsx`:
  ```tsx
  import StatsPreview from "./components/StatsPreview";
  ```
- Render `<StatsPreview />` somewhere in the tree, refresh the browser, and confirm totals/gender buckets appear.
- Use the “Refresh (no cache)” button to trigger `/api/stats?cache=0` and verify the payload updates instantly.

### 7. Backup quick test
- Start the Laravel server (`php artisan serve`) and ensure data exists.
- Call the endpoint directly:
  ```bash
  curl -L -o warraq-backup.zip http://127.0.0.1:8000/api/backup
  ```
- Alternatively, temporarily mount the commented `BackupButton` snippet (see `frontend/src/components/BackupButton.snippet.tsx`) into `App.tsx` and click “Download Backup”.
- Open the ZIP and confirm it contains `database.sqlite` with a non-zero size.

### 6. Proxy vs CORS
- The Vite dev server proxies `/api` requests to `http://127.0.0.1:8000`, so you should never see CORS errors during development.
- If you disable the proxy for any reason, enable CORS in `backend/config/cors.php` by adjusting:
  ```php
  'paths' => ['api/*', 'sanctum/csrf-cookie'],
  'allowed_origins' => ['http://127.0.0.1:5173'],
  'allowed_methods' => ['*'],
  'allowed_headers' => ['*'],
  ```

## Production Build (Phase 8)
1. **Build React:**
   ```bash
   cd frontend
   npm ci
   npm run clean:dist
   npm run build:prod
   ```
2. **Copy to Laravel public:** run `./scripts/copy_dist_to_public.sh` (POSIX) or `scripts\copy_dist_to_public.ps1` (PowerShell).
3. **Harden Laravel:**
   ```bash
   cd backend
   composer install --no-dev --optimize-autoloader
   php artisan key:generate --ansi   # once per deployment
   php artisan config:cache
   php artisan route:cache
   php artisan view:cache
   ```
4. **Serve:** `php artisan serve --host=127.0.0.1 --port=8000`

Built assets live in `backend/public/`; SPA fallback routes ensure that any non-`/api` URL returns the compiled `index.html`, so deep-link refreshes continue to work offline. See `docs/release-checklist.md` and `docs/laravel-prod.md` for detailed guidance and production hardening notes.

### Troubleshooting
- **Port 8000/5173 already in use:** edit `.vscode/tasks.json` (ports) and `/frontend/vite.config.ts` / `.env` files to choose new ports, then restart both servers.
- **SQLite permission errors:** ensure `backend/database` is writable and the `.sqlite` file exists.
- **TypeScript warnings in VS Code:** run `npm install` inside `frontend/` so the workspace picks up local TypeScript via `.vscode/settings.json`.
