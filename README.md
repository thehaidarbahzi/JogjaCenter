# JogjaCenter

Portal data terpadu yang terdiri dari backend API **Laravel 11** (`apps/backend`) dan frontend **Vue 3 + Vite + Tailwind CSS** (`apps/frontend`).

## Prasyarat

- **PHP** `^8.3` (ekstensi: `pdo_sqlite` atau `pdo_pgsql`, `gd`, `fileinfo`, `mbstring`, `openssl`)
- **Composer** `^2.x`
- **Node.js** `^20.x` / `^22.x` (`npm` atau `pnpm`)

## Menjalankan Proyek

### 1. Backend (`apps/backend`)

```bash
cd apps/backend
composer install
cp .env.example .env
php artisan key:generate
php artisan storage:link
php artisan migrate --seed
php artisan serve
```

Backend berjalan di `http://localhost:8000`.
Secara default menggunakan SQLite (`database/database.sqlite`). Jika memakai PostgreSQL, jalankan `podman compose up -d` (atau `docker compose up -d`) dan sesuaikan konfigurasi `DB_*` di `.env`.

### 2. Frontend (`apps/frontend`)

```bash
cd apps/frontend
npm install
npm run dev
```

Frontend berjalan di `http://localhost:5173` dan terhubung ke `http://localhost:8000/api` secara default (dapat diubah lewat `VITE_API_BASE_URL` di `.env`).

## Akun Demo (Hasil Seeder)

| Role | Email | Password |
|---|---|---|
| Superadmin | `haidarbahzi07@gmail.com` | `1234567890` |
| Admin | `admin@example.com` | `1234567890` |
| User | `user@example.com` | `1234567890` |

## Pengujian & Build

```bash
# Backend tests
cd apps/backend && php artisan test

# Frontend type-check & production build
cd apps/frontend && npm run build
```
