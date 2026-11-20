# JogjaCenter

Monorepo application consisting of a Laravel backend API and a Vue 3 (Vite + Tailwind CSS) frontend dashboard.

---

## Project Structure

```bash
.
├── apps
│   ├── backend                     # Laravel 11 API
│   │   ├── app
│   │   │   ├── Http/Controllers
│   │   │   ├── Models
│   │   │   └── Providers
│   │   ├── bootstrap
│   │   ├── config
│   │   ├── database
│   │   │   ├── factories
│   │   │   ├── migrations
│   │   │   └── seeders
│   │   ├── public
│   │   ├── resources
│   │   │   ├── css
│   │   │   ├── js
│   │   │   └── views
│   │   ├── routes
│   │   ├── storage
│   │   ├── tests
│   │   │   ├── Feature
│   │   │   └── Unit
│   │   ├── .env.example
│   │   ├── .env
│   │   ├── artisan
│   │   ├── composer.json
│   │   ├── compose.yaml            # Podman / Docker compose for PostgreSQL
│   │   ├── package.json
│   │   ├── phpunit.xml
│   │   └── vite.config.js
│   │
│   └── frontend                    # Vue 3 + Vite (TypeScript)
│       ├── public
│       ├── src
│       │   ├── assets
│       │   ├── components
│       │   ├── services
│       │   ├── stores
│       │   └── views
│       ├── .env
│       ├── .env.example
│       ├── index.html
│       ├── package.json
│       ├── tsconfig.json
│       └── vite.config.ts
│
├── docs
│   ├── backend
│   │   └── 1-INSTALLATION.md
│   │
│   └── frontend
│       └── 1-INSTALLATION.md
│
├── packages                        # Shared / internal packages
├── README.md
└── .gitignore
```

---

## Prerequisites

- **PHP**: `^8.3` (with extensions enabled: `pdo_sqlite` or `pdo_pgsql`, `gd`, `fileinfo`, `mbstring`, `openssl`)
- **Composer**: `^2.x`
- **Node.js**: `^20.x` or `^22.x`
- **Package Manager**: `pnpm` (recommended) or `npm`

---

## Getting Started

### 1. Backend Setup (Laravel)

Navigate to the backend directory:
```bash
cd apps/backend
```

1. **Install PHP dependencies**:
   ```bash
   composer install
   ```

2. **Configure environment file**:
   ```bash
   cp .env.example .env
   php artisan key:generate
   ```

3. **Link storage directory**:
   *Required for preferences, logos, banners, and uploaded media to be publicly accessible.*
   ```bash
   php artisan storage:link
   ```

4. **Database Setup**:
   - **Option A: SQLite (Default)**
     SQLite is configured out-of-the-box (`DB_CONNECTION=sqlite`). A pre-configured database is located at `database/database.sqlite`.
     To reset or run migrations fresh:
     ```bash
     php artisan migrate --seed
     ```
   - **Option B: PostgreSQL (Containerized)**
     Start the PostgreSQL container:
     ```bash
     podman compose up -d
     # or: docker compose up -d
     ```
     Update your `.env`:
     ```env
     DB_CONNECTION=pgsql
     DB_HOST=127.0.0.1
     DB_PORT=5432
     DB_DATABASE=laravel
     DB_USERNAME=laravel
     DB_PASSWORD=secret
     ```
     Then run migrations:
     ```bash
     php artisan migrate --seed
     ```

5. **Mail Setup (Optional - for invitations & password reset)**:
   In `.env`, configure your SMTP credentials (such as Mailtrap sandbox or standard SMTP):
   ```env
   MAIL_MAILER=smtp
   MAIL_HOST=sandbox.smtp.mailtrap.io
   MAIL_PORT=2525
   MAIL_USERNAME=<your_smtp_username>
   MAIL_PASSWORD=<your_smtp_password>
   MAIL_ENCRYPTION=tls
   MAIL_FROM_ADDRESS="no-reply@jogjacenter.id"
   MAIL_FROM_NAME="JogjaCenter"
   ```

6. **Start the backend development server**:
   ```bash
   php artisan serve
   ```
   The backend API will run at `http://localhost:8000`.

---

### 2. Frontend Setup (Vue 3 + Vite)

In a new terminal window, navigate to the frontend directory:
```bash
cd apps/frontend
```

1. **Install dependencies**:
   ```bash
   pnpm install
   # or: npm install
   ```

2. **Environment configuration (Optional)**:
   By default, the frontend connects to `http://localhost:8000/api`. If you need custom URLs, create `.env`:
   ```env
   VITE_API_BASE_URL=http://localhost:8000/api
   ```

3. **Start the development server**:
   ```bash
   pnpm dev
   # or: npm run dev
   ```
   The frontend application will run at `http://localhost:5173`.

---

## Default Seed Accounts

When seeded, the following demo accounts are available:

| Role | Email | Password |
|---|---|---|
| Admin | `admin@example.com` | `1234567890` |
| Super Admin | `haidarbahzi07@gmail.com` | `1234567890` |
| User | `user@example.com` | `1234567890` |

---

## Running Tests & Builds

- **Backend Tests**:
  ```bash
  cd apps/backend
  php artisan test
  ```

- **Frontend Type Check & Production Build**:
  ```bash
  cd apps/frontend
  npm run build
  ```
