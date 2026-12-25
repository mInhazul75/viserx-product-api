# Viser X Product Showcase Management

A Laravel 12 application with a REST API and an admin panel for managing products, categories and users.

## Requirements

- PHP 8.2 or newer
- Composer 2
- MySQL or MariaDB (XAMPP works)

## Setup

**1. Install the packages and create the environment file**

```bash
composer install
cp .env.example .env
php artisan key:generate
php artisan jwt:secret --force
```

On Windows Command Prompt, use `copy` instead of `cp`.

**2. Import the database**

1. Open phpMyAdmin and create a database named `product_management`.
2. Select it, open the **Import** tab, and import `database/product_management.sql`.

The file contains all tables and sample data, so there is no need to run the migrations.

**3. Check the database settings in `.env`**

```dotenv
DB_DATABASE=product_management
DB_USERNAME=root
DB_PASSWORD=
```

**4. Link the storage folder so that product images are shown**

```bash
php artisan storage:link
```

## Run

```bash
php artisan serve
```

- Admin panel: http://localhost:8000/admin
- API base URL: http://localhost:8000/api/v1

Product emails are sent through a queue. To process them, run this in a second terminal:

```bash
php artisan queue:work
```

By default, emails are written to `storage/logs/laravel.log` instead of being sent.

## Login details

| Role | Email | Password | Where |
| --- | --- | --- | --- |
| Admin | `admin@gmail.com` | `123456` | Admin panel and API |
| User | `viserx@gmail.com` | `123456` | API only (`POST /api/v1/auth/login`) |

These accounts are for local testing. Change the passwords before putting the project online.
