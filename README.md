# TAU-SEN 305: Multi-User Blog, Categories & Comments Platform

**Course:** TAU-SEN 305 — Advanced Web Application Development  
**Student Name:** [Your Full Name]  
**Matric No.:** 24/10MSS069  
**PHP Version:** 8.3.37  
**Laravel Version:** 13.49.0  
**JWT Package:** `php-open-source-saver/jwt-auth` (`^2.10`)  

---

## Overview

A full-stack Multi-User Blog, Categories & Comments Platform built with Laravel, Bootstrap 5 Blade views, MySQL, and a versioned RESTful JSON API (`/api/v1/`) secured with JWT Bearer authentication.

### Key Features

- **Database & Eloquent (4 Tables + Seeders):**
  - `users`, `categories` (`name`, `slug`), `posts` (`user_id`, `category_id`, `title`, `slug`, `body`, `featured_image`, `status` [`draft`/`published`], `published_at`), and `comments` (`post_id`, `user_id`, `body`).
- **Web Application (Bootstrap 5 + Blade):**
  - Paginated public home page displaying published posts.
  - Category filter and keyword search bar (`?category=<slug>&search=<term>`).
  - Single post view with comments and owner controls.
  - Session-based authentication (Register, Login, Logout).
  - Authenticated "My Posts" dashboard and full CRUD for own posts (including draft/published status and featured image upload) + comment creation/deletion.
- **RESTful API (`/api/v1/`) + JWT Authentication:**
  - Stateless `auth:api` guard backed by `php-open-source-saver/jwt-auth`.
  - Standardized `JsonResource` responses (`UserResource`, `CategoryResource`, `PostResource`, `CommentResource`).
  - Policy-enforced ownership (`403 Forbidden` when modifying/deleting another user's post or comment).
  - Proper HTTP status codes (`200`, `201`, `401`, `403`, `404`, `422`).
- **Bonus Features Included:**
  - Featured image uploads via Laravel's `public` storage disk (`PostService`).
  - PHPUnit Feature Tests covering JWT auth, token refresh/logout blacklisting, protected API CRUD, 403 ownership enforcement, image uploads, and Blade Web CRUD.

---

## Setup Instructions (Laragon + MySQL)

1. **Clone the repository and enter the directory:**
   ```bash
   git clone <your-public-repo-url> tau-sen305-holiday-24-10mss069
   cd tau-sen305-holiday-24-10mss069
   ```

2. **Install PHP dependencies:**
   ```bash
   composer install
   ```

3. **Configure environment variables:**
   ```bash
   copy .env.example .env
   php artisan key:generate
   php artisan jwt:secret
   ```
   Ensure `.env` matches your Laragon MySQL configuration:
   ```env
   DB_CONNECTION=mysql
   DB_HOST=127.0.0.1
   DB_PORT=3306
   DB_DATABASE=tau_sen305_blog
   DB_USERNAME=root
   DB_PASSWORD=
   ```

4. **Create the MySQL database** `tau_sen305_blog` in Laragon / phpMyAdmin / HeidiSQL, then run migrations, seeders, and storage symlink:
   ```bash
   php artisan migrate --seed
   php artisan storage:link
   ```

5. **Run the application:**
   - Via Laragon Virtual Host (`http://tau-sen305-holiday-24-10mss069.test`) or:
   ```bash
   php artisan serve
   ```

6. **Run the automated test suite:**
   ```bash
   php artisan test
   ```

### Seeded Demo Accounts
- **Email:** `author@example.com` | **Password:** `password`
- **Email:** `jane@example.com` | **Password:** `password`

---

## RESTful API Endpoints (`/api/v1`)

| Method | Endpoint | Auth | Description |
| --- | --- | --- | --- |
| `POST` | `/api/v1/auth/register` | Public | Register user & return JWT token (`201`) |
| `POST` | `/api/v1/auth/login` | Public | Authenticate & return JWT Bearer token (`200` / `401`) |
| `GET` | `/api/v1/auth/me` | `auth:api` | Get authenticated user profile (`200` / `401`) |
| `POST` | `/api/v1/auth/refresh` | `auth:api` | Refresh JWT token (`200` / `401`) |
| `POST` | `/api/v1/auth/logout` | `auth:api` | Invalidate current JWT token (`200` / `401`) |
| `GET` | `/api/v1/categories` | Public | List categories with published post counts |
| `GET` | `/api/v1/posts` | Public | Paginated published posts (`?category=<slug>&search=<term>`) |
| `GET` | `/api/v1/posts/{id}` | Public | Single post details + comments (`200` / `403` / `404`) |
| `POST` | `/api/v1/posts` | `auth:api` | Create a post (supports `featured_image` upload) (`201`) |
| `PUT/PATCH` | `/api/v1/posts/{id}` | `auth:api` | Update own post (`200` / `403` owner check) |
| `DELETE` | `/api/v1/posts/{id}` | `auth:api` | Delete own post (`200` / `403` owner check) |
| `POST` | `/api/v1/posts/{id}/comments` | `auth:api` | Comment on a published post (`201`) |
| `DELETE` | `/api/v1/comments/{id}` | `auth:api` | Delete own comment (`200` / `403` owner check) |

Import [`docs/api_collection.json`](docs/api_collection.json) into Postman or Bruno to test all endpoints.
