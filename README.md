# SIKHA

SIKHA (Sistem Kehadiran Siswa) is a student attendance web application built with CodeIgniter 4. It helps schools record daily student attendance using QR codes or manual entry, monitor attendance in real time, and generate attendance reports for administrators and homeroom teachers.

## Requirements

- PHP 8.2 or higher
- Composer
- MySQL or MariaDB
- PHP extensions: `intl`, `mbstring`, `mysqli` (or `mysqlnd`), `json`

## Setup (Development)

### 1. Install dependencies

```bash
composer install
```

### 2. Configure environment

Copy `env` to `.env` (or use `.env.example`) and set local values:

```dotenv
CI_ENVIRONMENT = development
app.baseURL = 'http://localhost:8080/'

database.default.hostname = 127.0.0.1
database.default.database = sikha_db
database.default.username = root
database.default.password =
database.default.DBDriver = MySQLi
database.default.port = 3306
```

Generate encryption key:

```bash
php spark key:generate
```

### 3. Create database

```sql
CREATE DATABASE sikha_db;
```

Option A (recommended, CI4 migration + seed):

```bash
php spark migrate --all
php spark db:seed SikhaSeeder
```

Option B (manual SQL dump):

```bash
mysql -u root -p sikha_db < database.sql
```

### 4. Run

```bash
php spark serve --port 8080
```

Or use `run-server.bat` (Laragon/Windows). Open `http://localhost:8080/`.

Default admin login (from seed/dump): `admin` / `admin123` (change after login).

## Useful Commands

```bash
composer test
composer serve
composer migrate
composer seed
```

## Production Notes

- Set `CI_ENVIRONMENT=production` and HTTPS `app.baseURL`.
- Set a strong `encryption.key` (never commit `.env`).
- Point web server document root to `public/`.
- Ensure `writable/` is writable.
- Run migrations/seeds in controlled release flow.
- Review session/CSRF/security settings before deploy (`app/Config/Session.php`, `Security.php`, `Filters.php`).
