# Environment Configuration Guide

This project is a desktop-focused monorepo composed of:
- `backend/` — Laravel 12 API (served on http://127.0.0.1:8000 during development)
- `frontend/` — React + Vite client (served on http://127.0.0.1:5173 during development)

## Development
- **Laravel (`backend/.env`):**
  - `APP_URL=http://127.0.0.1`
  - `DB_CONNECTION=sqlite`
  - `DB_DATABASE=database/database.sqlite`
  - Other services (mail, queues, cache) keep defaults.
- **React (`frontend/.env.development`):**
  - `VITE_API_BASE_URL=/api`
  - Vite dev proxy forwards `/api` calls to `http://127.0.0.1:8000`, so no CORS configuration is required while the proxy is enabled.

## Production / Packaging
- React builds embed whatever value is supplied through `VITE_API_BASE_URL` at build time (default `/api` keeps requests relative when PHPDesktop serves both layers together).
- Laravel should point `APP_URL` to the desktop runtime host (usually `http://127.0.0.1`).
- SQLite path can be overridden by setting `DB_DATABASE` to an absolute path (e.g., `%APPDATA%/Warraq/data/database.sqlite`) before packaging.

> Tip: copy `.env.example` to `.env` in `backend/`, then adjust only the values that differ from these defaults. React `.env` files already ship with sensible defaults for both dev and production builds.
