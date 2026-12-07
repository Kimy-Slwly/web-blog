# Explore More — Malaysian Travel, Hidden Gems & Food-Hunting Blog

**Course:** BIT21503 Web Development (Chapters 1–6)  
**Stack:** Semantic HTML5, External CSS3 (Flexbox, CSS Grid, Responsive `@media`), Vanilla ES6+ JavaScript, PHP 8.2, Object-Oriented MySQLi, Custom RESTful JSON API, and Open-Meteo Weather API.

---

## 1. Prerequisites

- **XAMPP** (providing MySQL/MariaDB on `127.0.0.1:3306` and PHP 8.2.x)
- A modern web browser (Chrome, Edge, Firefox, or Safari)

---

## 2. Database Setup (`explore_more_db`)

1. Open **XAMPP Control Panel** and start **MySQL**.
2. Open phpMyAdmin (`http://localhost/phpmyadmin`) — or use the MySQL CLI.
3. Import `database/explore_more.sql`.
   - The script automatically creates `explore_more_db` (`utf8mb4_unicode_ci`), drops/recreates all 5 InnoDB tables in safe foreign-key order, defines all foreign keys and indexes, and seeds 3 test accounts, 5 categories, 10 Malaysian travel/food articles, 15 reviews, and 6 saved trips.
4. Confirm database credentials in `config/db.php` match your local XAMPP setup:
   - Host: `127.0.0.1`
   - User: `root`
   - Password: `""` (empty string)
   - Database: `explore_more_db`

---

## 3. Running Locally

### Option A — PHP Built-In Development Server (Current Workspace)

From the project root (`C:\backup\UTHM\Sem 3\web-project`), start MySQL in XAMPP and run:

```powershell
php -S localhost:8000
```

Open **`http://localhost:8000/index.php`** in your browser.

### Option B — XAMPP Apache `htdocs` (Backup Demo Laptop)

1. Copy the entire `web-project` folder into `C:\xampp\htdocs\explore-more\`.
2. Open **XAMPP Control Panel** and start both **Apache** and **MySQL**.
3. Import `database/explore_more.sql` in `http://localhost/phpmyadmin`.
4. Open **`http://localhost/explore-more/index.php`** in your browser.

> All internal links, stylesheet paths (`assets/css/style.css`), script paths (`assets/js/main.js`), uploads (`uploads/`), and API requests (`api/saved_trips.php`) use relative URLs so the app works identically under both `http://localhost:8000/` and `http://localhost/explore-more/`.

---

## 4. Seeded Test Login Accounts

Use these pre-seeded bcrypt-hashed accounts (included in `database/explore_more.sql`) for testing and presentation demos:

| Role | Display Name | Email | Password | Access Level |
| :--- | :--- | :--- | :--- | :--- |
| **Admin** | Amirul Hakim | `admin@exploremore.my` | `Admin123!` | Full access: Writer Studio, Trip Planner, and `admin.php` (Category CRUD, Analytics, Moderation) |
| **Writer 1** | Aisyah Rahman | `aisyah@exploremore.my` | `Writer123!` | Member access: Writer Studio (own Post CRUD & profile), Trip Planner, Comments/Ratings |
| **Writer 2** | Daniel Tan | `daniel@exploremore.my` | `Writer123!` | Member access: Writer Studio (own Post CRUD & profile), Trip Planner, Comments/Ratings |

You can also register a brand-new user account at `register.php`.

---

## 5. Database Table Overview (`explore_more_db`)

All 5 tables use the `InnoDB` engine (`utf8mb4_unicode_ci`) with explicit referential integrity and indexing:

| Table | Primary Key | Key Columns | Relationships & Constraints |
| :--- | :--- | :--- | :--- |
| **`users`** | `user_id` | `username`, `email` (`UNIQUE`), `password_hash`, `bio`, `avatar_path`, `role` (`'user'` / `'admin'`), `created_at` | Parent of `posts`, `comments`, `saved_trips` |
| **`categories`** | `category_id` | `name` (`UNIQUE`), `slug` (`UNIQUE`), `description` | Parent of `posts` (`ON DELETE RESTRICT`) |
| **`posts`** | `post_id` | `user_id`, `category_id`, `title`, `location_name`, `state`, `latitude`, `longitude`, `est_budget`, `duration_days`, `content`, `cover_image`, `views`, `created_at`, `updated_at` | `FK user_id -> users` (`ON DELETE CASCADE`); `FK category_id -> categories` (`ON DELETE RESTRICT`); Composite index `idx_posts_filter (state, category_id, est_budget)` & `idx_posts_created (created_at)` |
| **`comments`** | `comment_id` | `post_id`, `user_id`, `rating` (`CHECK 1..5`), `comment_text`, `created_at` | `FK post_id -> posts` (`ON DELETE CASCADE`); `FK user_id -> users` (`ON DELETE CASCADE`); Index `idx_comments_post (post_id)` |
| **`saved_trips`** | `saved_id` | `user_id`, `post_id`, `trip_note`, `created_at` | `FK user_id -> users` (`ON DELETE CASCADE`); `FK post_id -> posts` (`ON DELETE CASCADE`); `UNIQUE KEY uniq_user_post (user_id, post_id)` |

---

## 6. RESTful API Documentation (Chapter 6)

### A. Custom PHP + MySQLi RESTful JSON API (`api/saved_trips.php`)

All endpoints return `Content-Type: application/json; charset=utf-8` and require an active authenticated PHP session (`401 Unauthorized` if logged out). Every write verifies `user_id` ownership.

| HTTP Method | Endpoint | Request Body (JSON) | Success Status | Error Status Codes | Description |
| :--- | :--- | :--- | :--- | :--- | :--- |
| `GET` | `api/saved_trips.php` | *(none)* | `200 OK` | `401` | Returns all saved trips for the logged-in user joined with destination title, state, category, RM budget, duration, and cover image. |
| `GET` | `api/saved_trips.php?id={saved_id}` | *(none)* | `200 OK` | `400`, `401`, `404` | Returns a single saved trip owned by the logged-in user. |
| `POST` | `api/saved_trips.php` | `{"post_id": 8, "trip_note": "Book cabin early"}` | `201 Created` | `400`, `401`, `404` | Saves a destination to the user's Trip Bucket List and returns `saved_id` + full `trip` object. Rejects duplicates (`400`) and missing posts (`404`). |
| `PUT` | `api/saved_trips.php?id={saved_id}` | `{"trip_note": "Updated itinerary note"}` | `200 OK` | `400`, `401`, `404` | Updates `trip_note` for a saved trip after verifying ownership. |
| `DELETE` | `api/saved_trips.php?id={saved_id}` | *(none)* | `204 No Content` | `400`, `401`, `404` | Deletes the saved trip (empty response body) after verifying ownership. |

Unsupported HTTP methods return `405 Method Not Allowed` with `Allow: GET, POST, PUT, DELETE`.

### B. Third-Party Weather Forecast API (Open-Meteo on `post.php`)

- **Endpoint:** `https://api.open-meteo.com/v1/forecast?latitude={lat}&longitude={lng}&current=temperature_2m,wind_speed_10m`
- **Method:** `GET` via browser `fetch()` in `assets/js/main.js` (no API key required).
- **UI Behavior:** Renders live temperature (°C) and wind speed (km/h) inside the **Current Destination Weather** badge on `post.php`, with a loading indicator and graceful offline/error fallback.

---

## 7. Application Sitemap (13 Pages + API)

| File | Module | Access | Summary |
| :--- | :--- | :--- | :--- |
| `index.php` | Travel & Food Posts | Public | Hero search, Browse by State pills, 3-column featured grid, HTML5 `<video>` showcase |
| `explore.php` | Discovery / Categories | Public | `GET` keyword, category, state, max RM budget, and sort filters |
| `post.php` | Posts / Weather / Ratings | Public + Member CRUD | Trip Facts, Open-Meteo live weather, `<audio>` summary, AJAX Save Trip, Comments/Ratings CRUD |
| `categories.php` | Categories | Public | Live `GROUP BY` category directory with guide counts and average RM budgets |
| `author.php` | User Profile | Public | Contributor avatar, bio, stats, and published stories |
| `about.php` | Editorial | Public | Platform mission, live stats, and 10-member BIT21503 team showcase |
| `contact.php` | Support | Public | Validated inquiry form (JS + PHP + CSRF) and interactive FAQ accordion |
| `register.php` | Authentication | Guest | Account signup (`password_hash`, duplicate check, CSRF) |
| `login.php` | Authentication | Guest | Secure sign-in (`password_verify`, `session_regenerate_id(true)`, CSRF) |
| `logout.php` | Authentication | Member | Clears `$_SESSION`, expires session cookie, calls `session_destroy()` |
| `dashboard.php` | Writer Studio | Member | Own Post CRUD + MIME-validated cover upload + Profile & avatar editor |
| `saved-trips.php` | Trip Bucket List | Member | Live Trip Planner UI consuming `api/saved_trips.php` via `fetch()` |
| `admin.php` | Administration | Admin Only | 4 KPI cards, Category CRUD (`ON DELETE RESTRICT` safe), `GROUP BY` analytics, post/comment moderation |
| `api/saved_trips.php` | REST API | Member | JSON CRUD API (`GET`, `POST`, `PUT`, `DELETE`) |

---

## 8. Security Implementation Checklist

- **SQL Injection Prevention:** 100% Object-Oriented MySQLi Prepared Statements (`$conn->prepare()`, `bind_param()`, `execute()`).
- **XSS Prevention:** All dynamic HTML output escaped via `e()` (`htmlspecialchars($val, ENT_QUOTES, 'UTF-8')`).
- **CSRF Protection:** `csrf_field()` embedded in every state-changing POST form and validated via `verify_csrf()` (`hash_equals()`).
- **Password & Session Hardening:** `password_hash(..., PASSWORD_DEFAULT)`, `password_verify()`, `httponly` + `SameSite=Lax` session cookies, `session_regenerate_id(true)` on auth, and `require_login()` / `require_admin()` route guards.
- **Authorization Ownership Checks:** Writers can only edit/delete their own posts, comments, and saved trips (`user_id = $_SESSION['user_id']`, unless `role === 'admin'`).
- **Secure Image Uploads:** Enforces `<= 2MB`, verifies real MIME type via `finfo_file()` (`image/jpeg`, `image/png`, `image/webp`), stores randomized `bin2hex(random_bytes(16))` filenames in `uploads/`.

---

## 9. Optional Media Assets for Final Presentation

Fallback graphics (`assets/images/placeholder-cover.svg`, `default-avatar.svg`, `video-poster.svg`) work out of the box with zero broken links. To upgrade to real photos and multimedia clips before presentation, drop these files into place:

- **Destination Photos (`assets/images/`):**
  - `post-01-batu-pahat.jpg`, `post-02-desaru.jpg`, `post-03-melaka.jpg`, `post-04-georgetown.jpg`, `post-05-balik-pulau.jpg`, `post-06-sekinchan.jpg`, `post-07-ipoh.jpg`, `post-08-kundasang.jpg`, `post-09-semporna.jpg`, `post-10-kuching.jpg`
- **Multimedia Clips (`assets/media/`):**
  - `explore-highlight.mp4` — 30–60s Malaysian travel highlight reel rendered in `index.php` `<video>`
  - `post-summary.mp3` — short narrated travel audio summary rendered in `post.php` `<audio>`
