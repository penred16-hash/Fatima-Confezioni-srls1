# FATIMA CONFEZIONI SRLS Website

Hostinger-compatible PHP/MySQL website and custom CMS for FATIMA CONFEZIONI SRLS.

## Local setup

1. Install PHP 8.3+ with PDO and PDO SQLite (or PDO MySQL for production).
2. Set `ADMIN_EMAIL` and a unique, strong `ADMIN_PASSWORD`, then from the project root run:
   - `php app/install.php`
   - `php -S localhost:8080 -t public`
3. Open `http://localhost:8080/`.
4. Open `http://localhost:8080/admin/login.php`.

The installer does not create an account with a default password. It creates the initial owner account from `ADMIN_EMAIL` and `ADMIN_PASSWORD` only when no admin account exists.

## Production database

Set these environment variables before installation:

- `DB_DSN=mysql:host=localhost;dbname=your_database;charset=utf8mb4`
- `DB_USER=database_user`
- `DB_PASS=database_password`
- `ADMIN_EMAIL=owner@example.com`
- `ADMIN_PASSWORD=a-strong-password`

Run `php app/install.php` once for local SQLite validation. For Hostinger MySQL, create the database and import `app/schema.mysql.sql`, then set the `DB_DSN`, `DB_USER`, and `DB_PASS` environment variables.

## Hostinger deployment

Upload the project so that `public/` is the document root. Keep `app/`, `data/`, `backups/`, and `config/` outside the public web root where possible. If Hostinger only provides one web directory, point the domain to `public/` and protect the other directories with server configuration.

## Brand and content

- Public brand: FATIMA CONFEZIONI SRLS
- Registered name: FATIMA CONFEZIONI SRLS
- The website intentionally excludes leather garment manufacturing and leather stitching services.
- The CMS supports settings, media uploads, products, enquiries and bilingual public routes.

## Security

Use HTTPS, rotate the owner password, restrict database permissions, keep environment credentials outside frontend code, and back up `data/app.sqlite` or the MySQL database regularly.
