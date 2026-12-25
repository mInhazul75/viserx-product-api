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

## API for the frontend

Base URL: `http://localhost:8000/api/v1`

Send JSON with the header `Content-Type: application/json`. Endpoints that need a login also need `Authorization: Bearer <access_token>`.

### Endpoints

| Method | Endpoint | Access | Purpose |
| --- | --- | --- | --- |
| POST | `/auth/register` | Public | Create an account and get a token |
| POST | `/auth/login` | Public | Get a token |
| POST | `/auth/refresh` | Token (may be expired) | Exchange the token for a new one |
| POST | `/auth/logout` | Logged in | Invalidate the token |
| GET | `/auth/me` | Logged in | Current user |
| GET | `/products` | Public | List products |
| GET | `/products/slug/{slug}` | Public | One product by slug |
| GET | `/products/{id}` | Logged in | One product by ID |
| POST | `/products` | Logged in | Add a product |
| PUT | `/products/{id}` | Owner or admin | Edit a product |
| DELETE | `/products/{id}` | Owner or admin | Delete a product |
| POST | `/products/{id}/images` | Owner or admin | Add images |
| DELETE | `/products/{id}/images/{imageId}` | Owner or admin | Delete an image |
| GET | `/categories` | Logged in | List categories |
| GET | `/categories/{id}` | Logged in | One category |
| POST | `/categories` | Admin | Add a category |
| PUT | `/categories/{id}` | Admin | Edit a category |
| DELETE | `/categories/{id}` | Admin | Delete a category that has no products |

### Register and log in

`POST /auth/register`

```json
{
  "name": "Rahim",
  "email": "rahim@example.com",
  "password": "secret-password",
  "password_confirmation": "secret-password"
}
```

`POST /auth/login`

```json
{
  "email": "viserx@gmail.com",
  "password": "123456"
}
```

Response:

```json
{
  "success": true,
  "message": "Logged in successfully",
  "data": {
    "access_token": "<token>",
    "token_type": "bearer",
    "expires_in": 3600
  }
}
```

Register returns the same data plus `user`. The token lasts 60 minutes and can be refreshed for 14 days. A new password must have at least 8 characters.

### List products

`GET /products?search=shirt&category_id=1&sort_by=price&sort_direction=asc&per_page=12&page=1`

All parameters are optional. `sort_by` accepts `price` or `created_at`, and `per_page` can be up to 100.

```json
{
  "success": true,
  "message": "Products retrieved successfully",
  "data": [
    {
      "id": 14,
      "name": "Cotton Shirt",
      "slug": "cotton-shirt",
      "description": "Soft cotton shirt",
      "price": 500,
      "stock": 10,
      "category": { "id": 1, "name": "Clothing" },
      "user": { "id": 2, "name": "Test User", "role": "user" },
      "variants": [
        { "id": 1, "name": "Red / XL", "sku": "SH-RED-XL", "price": 550, "stock": 6 },
        { "id": 2, "name": "Blue / L", "sku": null, "price": null, "stock": 4 }
      ],
      "images": [
        { "id": 1, "url": "http://localhost:8000/storage/products/14/photo.jpg" }
      ],
      "created_at": "2026-12-25T13:55:37+00:00",
      "updated_at": "2026-12-25T13:55:37+00:00"
    }
  ],
  "meta": { "current_page": 1, "per_page": 12, "last_page": 1, "total": 1 },
  "links": { "first": "...", "last": "...", "prev": null, "next": null }
}
```

- `user` is whoever added the product. It can be `null`.
- When a variant's `price` is `null`, use the product price.
- The first image is the main one.

A single product has the same fields, with `data` as an object instead of a list.

### Add or edit a product

`POST /products` or `PUT /products/{id}`

```json
{
  "name": "Cotton Shirt",
  "description": "Soft cotton shirt",
  "price": 500,
  "category_id": 1,
  "stock": 0,
  "variants": [
    { "name": "Red / XL", "sku": "SH-RED-XL", "price": 550, "stock": 6 },
    { "name": "Blue / L", "stock": 4 }
  ]
}
```

- `name`, `price` and `category_id` are required.
- `slug` is optional and is created from the name when left out.
- When there are variants, `stock` becomes the total of their stock.
- When editing, send every variant you want to keep, including its `id`. Variants missing from the list are deleted. Leave `variants` out to keep them all.

### Add images

`POST /products/{id}/images` with `FormData`. Create the product first, then send its images. Do not set `Content-Type` yourself.

```js
const form = new FormData();
files.forEach((file) => form.append("images[]", file));

await fetch(`${API_URL}/products/${id}/images`, {
  method: "POST",
  headers: { Authorization: `Bearer ${token}` },
  body: form,
});
```

JPG, PNG or WebP, up to 2 MB each and 8 per product. The response contains the updated product.

### Categories

`GET /categories?per_page=100`

```json
{
  "success": true,
  "message": "Categories retrieved successfully",
  "data": [
    {
      "id": 3,
      "name": "Books",
      "description": "Printed books across all genres",
      "products_count": 2,
      "created_at": "2026-12-25T13:55:37+00:00",
      "updated_at": "2026-12-25T13:55:37+00:00"
    }
  ],
  "meta": { "current_page": 1, "per_page": 100, "last_page": 1, "total": 5 },
  "links": { "first": "...", "last": "...", "prev": null, "next": null }
}
```

To add or edit a category, send `name` (required) and `description`.

### Errors

```json
{
  "success": false,
  "message": "Validation failed",
  "errors": {
    "name": ["The name field is required."]
  }
}
```

`errors` is only included for validation errors.

| Status | Meaning |
| --- | --- |
| 401 | Not logged in, token expired, or wrong login details |
| 403 | Not allowed, for example editing another user's product |
| 404 | Not found |
| 409 | The category still has products, or a unique value is already in use |
| 422 | Invalid input |
| 429 | More than 10 login or register requests in a minute |
