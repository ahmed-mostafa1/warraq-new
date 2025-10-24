# Release Checklist (Phase 8)

## Prep
- [ ] Confirm `main` branch is green and all tests/checks pass
- [ ] Update release notes / version tag (if applicable)
- [ ] `git clean -dfx` (optional) to ensure a pristine workspace

## Build React
```bash
cd frontend
npm ci
npm run clean:dist
npm run build:prod
```
- [ ] Verify `frontend/dist/` exists
- [ ] Audit `frontend/dist/index.html` to ensure no external CDN URLs are present (`grep -i "http" dist/index.html`)

## Copy Assets
```bash
# POSIX
./scripts/copy_dist_to_public.sh

# Windows PowerShell
scripts\copy_dist_to_public.ps1
```
- [ ] Confirm `backend/public/index.html` is updated
- [ ] POSIX: ensure the script is executable (`chmod +x scripts/copy_dist_to_public.sh`)
- [ ] Windows: execution policy allows running local scripts (`Set-ExecutionPolicy RemoteSigned` if needed)

## Harden Laravel
```bash
cd backend
composer install --no-dev --optimize-autoloader
php artisan key:generate --ansi   # skip if key already set
php artisan config:cache
php artisan route:cache
php artisan view:cache
```
- [ ] Ensure `.env` uses production defaults (APP_ENV=production, APP_DEBUG=false, etc.)
- [ ] Confirm `storage/` and `bootstrap/cache/` are writable

## Verify
```bash
php artisan serve --host=127.0.0.1 --port=8000
```
- [ ] Open http://127.0.0.1:8000 and browse the SPA
- [ ] Ensure DevTools Network tab shows no external requests besides `/api/*`

## 60-second Smoke Test
- [ ] Home page renders without console errors
- [ ] `GET /api/health` returns `{"ok":true}`
- [ ] Members CRUD works (create a test member and see it in the list)
- [ ] Export endpoint downloads a file
- [ ] Deep link refresh (`/members/<id>`) loads via SPA fallback
- [ ] Backup endpoint (`/api/backup`) returns a ZIP

## Done Criteria
- [ ] All checkboxes above are completed
- [ ] Release artifacts committed/tagged (if required)
- [ ] Communicate release completion to stakeholders
