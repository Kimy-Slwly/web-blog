# AGENTS.md — Explore More (BIT21503 Web Development Project)

## 1. Project Overview

**Explore More** is a dynamic, multi-user Malaysian travel, hidden gems, food-hunting, and trip-planning blog built for the BIT21503 Web Development course (Chapters 1–6).
Users can discover destinations by Malaysian state, category, and estimated RM budget; read travelogues with structured Trip Facts and live destination weather; rate and comment on places; publish and manage their own articles; update their user profile; and maintain a personal Trip Bucket List via a RESTful JSON API.

## 2. Workspace & Tech Stack Constraints

- **Workspace Root:** `C:\backup\UTHM\Sem 3\web-project` (do NOT create files in `C:\xampp\htdocs\`).
- **Local Runtime:** Served via `php -S localhost:8000` (PHP 8.2.12) connecting to XAMPP MySQL/MariaDB on `127.0.0.1`.
- **HTML5 Structure & Multimedia (Ch. 2):**
  - Semantic HTML5 (`<!DOCTYPE html>`, `<header>`, `<nav>`, `<main>`, `<article>`, `<section>`, `<footer>`), single `<h1>` per page, `<meta name="viewport">`, semantic `<table>` elements for admin/trip data, and rich form controls (`text`, `email`, `password`, `number`, `select`, `radio`, `textarea`, `file`).
  - At least 8–10 relevant Malaysian destination/food images with descriptive `alt` text, an HTML5 `<video controls>` travel highlight showcase on `index.php`, and an HTML5 `<audio controls>` travel audio summary on `post.php`.
- **External CSS3 & Responsive Design (Ch. 3):**
  - All styling in external `assets/css/style.css` following `DESIGN.md` (no Node/npm build step).
  - **Flexbox** for 1D layouts (navbar, filter bars, metadata rows) and **CSS Grid** for 2D layouts (3-column post grids, category cards, KPI cards).
  - `@media` queries for Desktop (`>=1024px`), Tablet (`768px–1023px`), and Mobile (`<=767px`, including `<=600px` single-column stacking and collapsible mobile nav).
- **Modern JavaScript ES6+, DOM, Validation & AJAX (Ch. 4):**
  - All scripts in external `assets/js/main.js` using ES6+ (`const`, `let`, arrow functions, template literals, destructuring).
  - Uses `document.getElementById()` / `querySelector()`, `textContent`, `classList.add/remove/toggle`, and `addEventListener()` (no inline `onclick` attributes).
  - Client-side form validation using `.trim()`, length/number range checks, and `event.preventDefault()` with inline error messages (register, login, contact, post editor, comment form).
- **PHP 8.2 & Object-Oriented MySQLi (Ch. 5):**
  - Always use full `<?php ?>` tags.
  - **MySQLi (Object-Oriented):** `config/db.php` uses `new mysqli("127.0.0.1", "root", "", "explore_more_db")` with `$conn->set_charset("utf8mb4")` (overrides PDO).
  - Every SQL query uses MySQLi Prepared Statements (`$conn->prepare()`, `$stmt->bind_param()`, `$stmt->execute()`, `$stmt->get_result()->fetch_assoc()`).
  - `GET` (`$_GET`) for search/filtering (`explore.php`) and `POST` (`$_POST`) for data submission/updates.
- **RESTful APIs (Ch. 6):**
  - **Third-party API consumption:** Open-Meteo Weather Forecast API via JS `fetch()` on `post.php` (no API key required).
  - **Custom RESTful JSON API:** `api/saved_trips.php` using PHP + MySQLi returning proper HTTP status codes (`200`, `201`, `204`, `400`, `401`, `404`).

## 3. Core Modules & 13-Page Sitemap

Every file maps to the 5 core project modules:

1. **Travel & Food Posts:** `index.php`, `explore.php`, `post.php`, `dashboard.php`
2. **Comments & Star Ratings:** `post.php`, `admin.php`
3. **Trip Bucket List:** `post.php`, `saved-trips.php`, `api/saved_trips.php`
4. **User Profile & Authentication:** `register.php`, `login.php`, `logout.php`, `author.php`, `dashboard.php`
5. **Categories (Food / Travel):** `categories.php`, `explore.php`, `admin.php`

```text
web-project/
├── AGENTS.md
├── DESIGN.md
├── README.md                    # Setup guide, test accounts & REST API documentation
├── api/
│   └── saved_trips.php          # RESTful JSON API (GET, POST, PUT, DELETE) for Trip Bucket List
├── assets/
│   ├── css/style.css            # External stylesheet (Flexbox, CSS Grid, @media responsive rules)
│   ├── js/main.js               # ES6+ DOM, mobile nav, form validation, FAQ accordion, fetch() API calls
│   ├── images/                  # Static banners, default avatar, fallback cover, and 8-10 Malaysian photos
│   └── media/                   # Embedded promo video (.mp4) & audio narration clip (.mp3)
├── config/
│   └── db.php                   # Centralized Object-Oriented MySQLi connection (utf8mb4)
├── database/
│   └── explore_more.sql         # Full 5-table schema + foreign keys + indexes + Malaysian seed data
├── includes/
│   ├── functions.php            # e(), CSRF helpers, flash messages, auth guards, image upload helper
│   ├── header.php               # Shared <head>, sticky responsive navbar, flash banner
│   └── footer.php               # Shared footer & external JS import
├── uploads/                     # Validated user-uploaded post covers & profile avatars
├── index.php                    # Home: Hero banner, featured posts, state pills, <video> showcase
├── explore.php                  # GET search & filters (keyword, category, state, max RM budget, sort)
├── post.php                     # Single article: Trip Facts, live Open-Meteo weather, <audio>, AJAX Save Trip, Comments/Ratings CRUD
├── categories.php               # Food & Travel category directory with live post counts (GROUP BY)
├── author.php                   # Public contributor profile, avatar, bio, stats & published articles
├── about.php                    # Editorial mission & team showcase
├── contact.php                  # Inquiry form (client + server validation) & FAQ accordion
├── login.php                    # Secure sign-in (password_verify + session_regenerate_id)
├── register.php                 # Account registration (password_hash + duplicate email check)
├── logout.php                   # Safe session destruction ($_SESSION = []; session_destroy();)
├── dashboard.php                # Logged-in Writer Studio: Post CRUD + edit username, bio & avatar upload
├── saved-trips.php              # Logged-in Trip Bucket List UI consuming api/saved_trips.php via fetch()
└── admin.php                    # Admin-only panel: Category CRUD, post/comment moderation, GROUP BY analytics
```

## 4. Database Schema & Query Requirements (`explore_more_db`)

All 5 tables use `InnoDB` (`utf8mb4_unicode_ci`) with explicit `FOREIGN KEY` constraints and indexes:

- `users` (`user_id` PK, `username`, `email` UNIQUE, `password_hash`, `bio`, `avatar_path`, `role` ENUM('user','admin'), `created_at`)
- `categories` (`category_id` PK, `name` UNIQUE, `slug` UNIQUE, `description`)
- `posts` (`post_id` PK, `user_id` FK CASCADE, `category_id` FK RESTRICT, `title`, `location_name`, `state`, `latitude` DECIMAL(9,6), `longitude` DECIMAL(9,6), `est_budget` DECIMAL(10,2), `duration_days`, `content`, `cover_image`, `views`, `created_at`, `updated_at`) + `INDEX idx_posts_filter (state, category_id, est_budget)` and `INDEX idx_posts_created (created_at)`
- `comments` (`comment_id` PK, `post_id` FK CASCADE, `user_id` FK CASCADE, `rating` TINYINT 1..5, `comment_text`, `created_at`) + `INDEX idx_comments_post (post_id)`
- `saved_trips` (`saved_id` PK, `user_id` FK CASCADE, `post_id` FK CASCADE, `trip_note`, `created_at`) + `UNIQUE KEY uniq_user_post (user_id, post_id)`

### Seeded Test Accounts (`database/explore_more.sql`)

- **Admin:** `admin@exploremore.my` / `Admin123!` (`role = 'admin'`) — Asyraf Hakimi
- **Writer 1:** `syafiqi@exploremore.my` / `Writer123!` (`role = 'user'`) — Syafiqi
- **Writer 2:** `aiman@exploremore.my` / `Writer123!` (`role = 'user'`) — Aiman

### Required Complex Queries

- **Feed & Post Detail:** Multi-table `INNER JOIN` (`posts`, `users`, `categories`) + `LEFT JOIN comments` computing `AVG(rating)` and `COUNT(comment_id)`.
- **Dynamic Filtering (`explore.php`):** Parameterized `WHERE` clauses combining keyword (`LIKE`), `category_id`, `state`, and `est_budget <= ?`.
- **Admin & Category Analytics (`admin.php`, `categories.php`):** `GROUP BY` aggregations computing total posts, `SUM(views)`, and average ratings per category and per state.

## 5. RESTful API Specification (Chapter 6)

### A. External Weather API (`post.php`)

- Call `https://api.open-meteo.com/v1/forecast?latitude={lat}&longitude={lng}&current=temperature_2m,wind_speed_10m` using JS `fetch()`.
- Render the live **"Current Destination Weather"** badge (temperature and wind speed) inside the Trip Facts card with graceful loading and error fallback states.

### B. Custom PHP + MySQLi REST API (`api/saved_trips.php`)

- Always set `header("Content-Type: application/json")`.
- Read HTTP method via `$_SERVER["REQUEST_METHOD"]` and JSON body via `json_decode(file_get_contents("php://input"), true)`.
- Require an active logged-in session (`401 Unauthorized` JSON if not logged in).
- Endpoints:
  - `GET api/saved_trips.php` -> `200 OK` (JSON list of logged-in user's saved trips joined with post title, state, budget, cover image)
  - `POST api/saved_trips.php` -> `201 Created` (body: `{"post_id": 1, "trip_note": "..."}`; returns new `saved_id`; `400` if invalid)
  - `PUT api/saved_trips.php?id={saved_id}` -> `200 OK` (updates `trip_note` with `user_id` ownership check; `404` if not found)
  - `DELETE api/saved_trips.php?id={saved_id}` -> `204 No Content` (empty body; deletes saved trip with `user_id` ownership check; `404` if not found)

## 6. Non-Negotiable Security & CRUD Rules

Every PHP file touching user input or the database MUST obey these rules:

1. **SQL Injection Prevention:** Use MySQLi prepared statements (`$conn->prepare()` + `bind_param()`) for EVERY query. Never concatenate variables into SQL strings.
2. **XSS Prevention:** Escape ALL dynamic HTML output with `e($value)` (`htmlspecialchars($value ?? '', ENT_QUOTES, 'UTF-8')`).
3. **CSRF Protection:** Include a hidden `csrf_token` field in every state-changing HTML POST form and validate it via `verify_csrf()` before DB writes.
4. **Authentication & Sessions:** Hash passwords with `password_hash($pw, PASSWORD_DEFAULT)`, verify with `password_verify()`, call `session_regenerate_id(true)` on login, and enforce `require_login()` / `require_admin()` on protected pages.
5. **Authorization / Ownership Checks:** On Edit and Delete for posts, comments, and saved trips, strictly verify `user_id = $_SESSION['user_id']` (unless `$_SESSION['role'] === 'admin'`).
6. **File Upload Security:** For post covers and user avatars in `dashboard.php`, validate file size (`<= 2MB`), verify real MIME type via `finfo_file()` (`image/jpeg`, `image/png`, `image/webp`), generate a random filename (`bin2hex(random_bytes(16))`), and save in `uploads/`.
7. **Dual Validation:** Validate required fields (`trim()`, `empty()`), email format (`filter_var`), numeric ranges (`est_budget >= 0`, `rating` 1–5), and string lengths on both client-side JS and server-side PHP.

## 7. Agent Execution Standards & Build Phases

- Keep `database/explore_more.sql` updated with realistic Malaysian seed data (1 admin, 2 sample writers, 5 categories, 8–10 Malaysian travel/food posts across Johor, Melaka, Penang, Selangor, Perak, Sabah, Sarawak with accurate latitude/longitude coordinates, plus sample comments and saved trips).
- Use zero "Lorem Ipsum" text. Write natural, realistic Malaysian travel and food-hunting copy.
- Do not break existing pages when editing shared files (`header.php`, `footer.php`, `style.css`, `functions.php`).
- Execute in 4 Phases, pausing after each phase and running `php -l` on all created/modified PHP files:
  - **Phase 1:** Core, DB & Layout (`AGENTS.md`, folders, `database/explore_more.sql`, `config/db.php`, `includes/functions.php`, `includes/header.php`, `includes/footer.php`, `assets/css/style.css`, `assets/js/main.js`)
  - **Phase 2:** Auth, Writer CRUD & REST API (`register.php`, `login.php`, `logout.php`, `dashboard.php`, `api/saved_trips.php`, `saved-trips.php`)
  - **Phase 3:** Public Discovery, Weather API & Multimedia (`index.php`, `explore.php`, `post.php`, `categories.php`, `author.php`, `about.php`, `contact.php`)
  - **Phase 4:** Admin Analytics & Final Audit (`admin.php`, `README.md`, full security & responsive audit)
