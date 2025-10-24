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
cd ../forntend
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
- **Manual terminals:** run `php artisan serve --host=127.0.0.1 --port=8000` inside `backend/`, then `npm run dev` inside `forntend/`.
- **Launch browser:** use the VS Code launch config “Launch App (Chrome)” or open http://127.0.0.1:5173 directly.

### 4. Connectivity test
- The React project ships with `src/components/ConnectivityTest.tsx`. Mount it temporarily in `forntend/src/App.tsx` to visualise API status:
  ```tsx
  import ConnectivityTest from "./components/ConnectivityTest";
  ```
  Render `<ConnectivityTest />` in the tree, refresh the page, and you should see “API OK”.

### 5. API quick tests (no Postman required)
- Install the **REST Client** extension in VS Code.
- Open `docs/api-tests.http`.
- Click “Send Request” above any request (health, members list, CRUD) to hit the running Laravel API instantly.

### 6. Proxy vs CORS
- The Vite dev server proxies `/api` requests to `http://127.0.0.1:8000`, so you should never see CORS errors during development.
- If you disable the proxy for any reason, enable CORS in `backend/config/cors.php` by adjusting:
  ```php
  'paths' => ['api/*', 'sanctum/csrf-cookie'],
  'allowed_origins' => ['http://127.0.0.1:5173'],
  'allowed_methods' => ['*'],
  'allowed_headers' => ['*'],
  ```

### Troubleshooting
- **Port 8000/5173 already in use:** edit `.vscode/tasks.json` (ports) and `/forntend/vite.config.ts` / `.env` files to choose new ports, then restart both servers.
- **SQLite permission errors:** ensure `backend/database` is writable and the `.sqlite` file exists.
- **TypeScript warnings in VS Code:** run `npm install` inside `forntend/` so the workspace picks up local TypeScript via `.vscode/settings.json`.
