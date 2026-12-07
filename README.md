# SIKHA

SIKHA (Sistem Kehadiran Siswa) is a student attendance web application built with CodeIgniter 4. It helps schools record daily student attendance using QR codes or manual entry, monitor attendance in real time, and generate attendance reports for administrators and homeroom teachers.

## Overview

The application is designed around three main roles: **Admin**, **Guru** (teacher/homeroom teacher), and **Siswa** (student).

Typical flow:
1. Admin sets up master data (users, students, classes, academic years, attendance schedule).
2. Admin generates QR codes for students.
3. Students show their QR code from the QR page.
4. Attendance is recorded through QR scan/presence flow or submitted through the attendance API.
5. Teachers can review and input manual attendance for their class when needed.
6. Admins and teachers view attendance history and export reports.

## Features

### Authentication
- Login and logout
- Profile page for updating account/profile information

### Admin
- **Dashboard**: attendance overview
- **User management**: manage application users (e.g. admin/guru accounts)
- **Student management**: manage student records
- **Class management**: manage classes and class-related data
- **Academic year management**: manage academic year (tahun ajaran) data
- **Attendance schedule**: configure attendance time rules (jam presensi)
- **QR code generation**: generate QR codes for students
- **QR attendance monitoring**: monitor QR attendance records
- **Attendance reports**: filter and export attendance reports
- **Audit log**: review recorded system/activity logs

### Guru (Teacher / Homeroom Teacher)
- **Dashboard**: class attendance overview
- **QR attendance**: QR-based attendance page
- **Manual attendance**: submit/edit manual attendance for class students
- **Reports**: view/export attendance reports for assigned class context

### Student
- **QR page**: student QR page at `/siswa/qr`

### API
- `POST /api/presensi` - attendance submission endpoint

## Routes

| Method | Path | Description | Access |
|---|---|---|---|
| GET | `/` | Home | Public |
| GET/POST | `/login` | Login | Public |
| POST | `/logout` | Logout | Authenticated |
| GET/POST | `/profil` | Profile | Authenticated |
| GET | `/admin/dashboard` | Admin dashboard | Admin |
| GET/POST | `/admin/users` | User management | Admin |
| GET/POST | `/admin/siswa` | Student management | Admin |
| GET/POST | `/admin/kelas` | Class management | Admin |
| GET/POST | `/admin/tahun-ajaran` | Academic year management | Admin |
| GET/POST | `/admin/jam-presensi` | Attendance schedule | Admin |
| GET/POST | `/admin/generate-qr` | QR generation | Admin |
| GET | `/admin/presensi-qr` | QR attendance monitor | Admin |
| GET | `/admin/laporan` | Attendance report/export | Admin |
| GET | `/admin/audit-log` | Audit log | Admin |
| GET | `/guru/dashboard` | Teacher dashboard | Guru |
| GET | `/guru/presensi-qr` | Teacher QR attendance | Guru |
| GET/POST | `/guru/presensi-manual` | Manual attendance | Guru |
| GET | `/guru/laporan` | Teacher report | Guru |
| GET | `/siswa/qr` | Student QR page | Public/student flow |
| POST | `/api/presensi` | Attendance API | API client |

## Report Export

Attendance reports can be exported from report pages:

- **Excel**: `.xlsx` (PhpSpreadsheet)
- **Word**: `.docx` (PHPWord)
- **PDF**: `.pdf` (Dompdf)

Export output includes attendance rows with fields such as date, NIS, student name, class, status, check-in/check-out time, and notes (depending on report context).

## Tech Stack

- **Language**: PHP `^8.2`
- **Framework**: CodeIgniter 4
- **Database**: MySQL / MariaDB
- **Libraries**:
  - `dompdf/dompdf` - PDF export
  - `phpoffice/phpspreadsheet` - Excel export
  - `phpoffice/phpword` - Word export
  - `laminas/laminas-escaper` - escaping support
  - `psr/log` - logging interface

## Requirements

- PHP 8.2 or higher
- Composer
- MySQL or MariaDB
- A web server (Laragon, XAMPP, Apache, or Nginx)
- PHP extensions:
  - `intl`
  - `mbstring`
  - MySQL driver (`mysqli` / `mysqlnd`)
  - `json` (enabled by default)

Optional/recommended depending on environment:
- `curl` for HTTP client usage
- `gd` or `imagick` for image-related features

## Project Structure

```text
app/
  Config/         CI4 configuration and routes
  Controllers/    Request handlers (Admin, Guru, Siswa, API, Auth, Profile)
  Filters/        Auth/role filters
  Helpers/        Helper functions
  Libraries/      Export/PDF/DOCX/XLSX helpers
  Models/         Database models
  Views/          UI templates
config/           Additional runtime config (legacy DB bootstrap)
public/           Web root (index.php, assets, favicon)
database.sql      Database schema/data dump
tests/            PHPUnit tests
writable/         Cache, logs, uploads, sessions (must be writable)
```

## Setup

### 1. Install dependencies

```bash
composer install
```

### 2. Configure environment

Copy `env` to `.env` (or edit the existing `.env`) and set your local values:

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

Adjust the database credentials and `app.baseURL` to match your local setup.

### 3. Create and import the database

Create the database:

```sql
CREATE DATABASE sikha_db;
```

Import `database.sql` into `sikha_db` using your preferred MySQL client (phpMyAdmin, MySQL CLI, HeidiSQL, etc.).

Example (MySQL CLI):

```bash
mysql -u root -p sikha_db < database.sql
```

### 4. Run the application

Option A - CodeIgniter built-in development server:

```bash
php spark serve --port 8080
```

Option B - Laragon/XAMPP/Apache/Nginx:
- Point the document root to the `public/` directory.
- Open the configured local URL in your browser.

Then visit:

```text
http://localhost:8080
```

## Database Configuration Notes

- Main database settings are read from `.env` (`database.default.*`).
- `config/database.php` also reads environment variables as fallbacks:
  - `DB_HOST` / `MYSQLHOST`
  - `DB_PORT` / `MYSQLPORT`
  - `DB_NAME` / `MYSQLDATABASE`
  - `DB_USER` / `MYSQLUSER`
  - `DB_PASSWORD` / `MYSQLPASSWORD`
- For non-local MySQL hosts, the app enables TLS options when `certs/isrgrootx1.pem` is present.
- On Vercel (`VERCEL=1`), persistent PDO connections are enabled in `config/database.php`.

## Running Tests

Run the PHPUnit test suite:

```bash
composer test
```

## Development Notes

- The web entry point is `public/index.php` (do not point the web server to the project root).
- Keep `.env` private; do not commit secrets.
- `writable/` must be writable by the web server/PHP process.
- This repository includes CodeIgniter framework source under `system/` (distribution-style project layout).

## Troubleshooting

- **404 / wrong routing**: make sure the document root points to `public/`.
- **Database connection error**: verify `.env` database credentials and confirm `sikha_db` exists/imported.
- **Blank page or 500 error**: check logs in `writable/logs/` and ensure `writable/` is writable.
- **Export fails**: confirm Composer dependencies are installed (`composer install`) and required PHP extensions are enabled.
- **QR/attendance time issues**: verify server timezone and attendance schedule configuration (`jam presensi`).

## Security Notes

- Do not commit `.env` or database credentials.
- Change default/seeded account credentials after initial setup.
- Use HTTPS in production and set an appropriate `app.baseURL`.
