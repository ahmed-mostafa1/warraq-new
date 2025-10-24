# System Notes for Warraq

## Repository Layout
- `warraq/` – React + TypeScript front-end for the party membership dashboard. Bundled with Vite, styled via Tailwind, localized with i18next, and state-managed by Redux Toolkit.
- `warraq-project/` – Laravel 12 skeleton intended to evolve into the back-end API. Currently limited to default scaffolding with a single `/api/health` route.

## Front-end Highlights (`warraq/`)
- Entry point: `src/main.tsx` mounts `<App />`; routing is handled in `src/App.tsx` with React Router.
- Global state: Redux store (`src/store.ts`) combines `authSlice` and `membersSlice`. Async thunks in `membersSlice` wrap `CsvService`, which reads/writes member data via the File System Access API with a `data/members.csv` fallback.
- Authentication: `authSlice` implements a local-only credential list with session persistence stored in `localStorage`. See allowed users in `src/slices/authSlice.ts`.
- Data flow: `hooks/useMembersData.ts` triggers `getMembers` and `getMemberStats` on load and exposes a refresh pathway for dashboard widgets (`src/views/Dashboard.tsx`) and table views (`src/views/MembersTable.tsx`).
- UI composition: Shared components live under `src/components/`:
  - `components/ui/` holds primitive building blocks (cards, buttons, inputs).
  - `components/charts/` wraps Recharts visualisations used on analytics pages.
  - `components/animations/` contains Framer Motion powered helpers.
  - `TopNav.tsx` and `Sidebar.tsx` orchestrate layout + navigation; `PermissionGuard.tsx` reacts to `authSlice` permissions.
- Styling: Tailwind CSS (configured in `tailwind.config.js`) plus CSS modules under `src/styles/`. Dark mode is toggled by `ThemeContext`.
- Internationalisation: `src/i18n.ts` initialises Arabic as default; translation resources sit in `src/locales/`.
- Data import/export: `services/enhancedCsvService.ts` and `services/excelService.ts` manage CSV/Excel transformations. Export is currently stubbed (`saveToCsvFile` returns early).
- Testing: No automated tests are configured (`npm test` exits immediately).

### Local Members Data
- Default CSV schema: see header row in `data/members.csv`.
- `CsvService` caches parsed members in `localStorage` as `members_data`.
- Filters/search/statistics are computed client-side; see helper functions inside `membersSlice`.
- To seed demo data, populate `data/members.csv` with matching headers or extend `CsvService.importFromExcel`.

## Back-end Status (`warraq-project/`)
- Framework: Laravel 12, PHP ≥ 8.2. Default providers, migrations, and `User` model only.
- Routing: `routes/api.php` exposes `GET /api/health`. No controllers beyond the base `Controller.php`.
- NPM integration: `package.json` includes Vite and Laravel-mix defaults but no compiled assets yet.
- Scripts:
  - `composer run setup` installs dependencies, copies `.env`, generates key, runs migrations, installs Node deps, and builds assets.
  - `composer run dev` launches `artisan serve`, queue listener, `pail`, and `npm run dev` under `concurrently`.
  - `composer run test` clears config cache then runs `php artisan test`.
- Storage: `database/database.sqlite` is referenced in composer scripts but not committed; migrations need a database connection.
- Next steps to make it useful:
  1. Model party members (migration + `Member` Eloquent model).
  2. Implement controllers/services that mirror the front-end axios contract (`/auth/login`, `/members`, `/data/import`, `/data/export`).
  3. Hook authentication into Laravel Sanctum or Passport instead of client-side mock users.

## Cross-Cutting Considerations
- API Contract: `src/api.ts` in the front-end assumes REST endpoints on `http://localhost:5000/api`. Back-end must either proxy through Laravel (`/api`) or adjust base URL env via Vite (`VITE_API_BASE_URL`).
- Localization: Any new strings must be added to the Arabic translation files to avoid runtime `t()` fallbacks.
- Permissions: Use `authSlice`’s `permissions` array (`read`, `write`, `delete`, `export`, `import`, `admin`) when gating UI functionality. Mirror these on the server when available.
- Data Validation: Client-side validation leverages `react-hook-form`. Align server-side validation rules to prevent divergent behaviour when the API is implemented.
- Deployment: `netlify.toml` exists for the front-end; configure Netlify build to run `npm run build`. For Laravel, plan on containerization or Laravel Forge deployment.

## Run & Build Commands
```bash
# Front-end
cd warraq
npm install
npm run dev      # http://localhost:5173
npm run build

# Back-end
cd warraq-project
composer install
cp .env.example .env   # adjust DB creds
php artisan key:generate
php artisan migrate
php artisan serve      # http://127.0.0.1:8000
```
- To align ports with the front-end, expose Laravel at `:5000` (e.g., `php artisan serve --host=127.0.0.1 --port=5000`) or change `API_BASE_URL` in `src/api.ts`.

## Knowledge Gaps / TODOs
- Seed member data for development demos (`database/seeders` for Laravel, or sample CSV for React).
- Replace hard-coded credentials with secure auth (Laravel Breeze, Sanctum, or external IdP).
- Implement persistence for members on the back-end and migrate the front-end to the HTTP API (deprecate CSV service once API is live).
- Add automated testing (PHPUnit for Laravel, Vitest/RTL for React) and CI integration.
- Document environment variables (front-end `.env` for API URL, back-end `.env` for DB/mail/queue settings).

---
Maintaining this file: update sections when significant architectural changes land (new modules, API adjustments, deployment targets) so future AI agents can operate with minimal discovery time.
