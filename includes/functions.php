<?php
declare(strict_types=1);

/**
 * Shared helpers: XSS escaping, CSRF tokens, session/auth guards,
 * flash messaging, secure file uploads, and display utilities.
 */

function ensure_session(): void
{
    if (session_status() === PHP_SESSION_NONE) {
        session_set_cookie_params([
            'lifetime' => 0,
            'path' => '/',
            'httponly' => true,
            'samesite' => 'Lax',
        ]);
        session_start();
    }
}

/**
 * Escape dynamic strings safely for HTML output (XSS prevention).
 */
function e(mixed $value): string
{
    return htmlspecialchars((string) ($value ?? ''), ENT_QUOTES, 'UTF-8');
}

/**
 * Retrieve or generate a per-session CSRF token.
 */
function csrf_token(): string
{
    ensure_session();
    if (empty($_SESSION['csrf_token']) || !is_string($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

/**
 * Render a hidden CSRF input field for state-changing HTML POST forms.
 */
function csrf_field(): string
{
    return '<input type="hidden" name="csrf_token" value="' . e(csrf_token()) . '">';
}

/**
 * Validate a submitted CSRF token against the session token.
 */
function verify_csrf(?string $submittedToken = null): bool
{
    ensure_session();
    $token = $submittedToken ?? ($_POST['csrf_token'] ?? '');
    if (empty($_SESSION['csrf_token']) || !is_string($token) || $token === '') {
        return false;
    }
    return hash_equals($_SESSION['csrf_token'], $token);
}

/**
 * Store a one-time flash banner message in the session.
 */
function set_flash(string $type, string $message): void
{
    ensure_session();
    $allowedTypes = ['success', 'error', 'info', 'warning'];
    $_SESSION['flash'] = [
        'type' => in_array($type, $allowedTypes, true) ? $type : 'info',
        'message' => $message,
    ];
}

/**
 * Retrieve and clear the current flash message, if any.
 */
function get_flash(): ?array
{
    ensure_session();
    if (!isset($_SESSION['flash']) || !is_array($_SESSION['flash'])) {
        return null;
    }
    $flash = $_SESSION['flash'];
    unset($_SESSION['flash']);
    return $flash;
}

/**
 * Safe redirect helper.
 */
function redirect(string $url): never
{
    header('Location: ' . $url);
    exit;
}

/**
 * Authentication state helpers.
 */
function is_logged_in(): bool
{
    ensure_session();
    return isset($_SESSION['user_id']) && (int) $_SESSION['user_id'] > 0;
}

function current_user_id(): ?int
{
    ensure_session();
    return is_logged_in() ? (int) $_SESSION['user_id'] : null;
}

function current_username(): string
{
    ensure_session();
    return (string) ($_SESSION['username'] ?? '');
}

function current_user_role(): string
{
    ensure_session();
    return (string) ($_SESSION['role'] ?? 'guest');
}

function is_admin(): bool
{
    return is_logged_in() && current_user_role() === 'admin';
}

/**
 * Route guard: require an authenticated user.
 */
function require_login(): void
{
    if (!is_logged_in()) {
        set_flash('warning', 'Please log in to access that page.');
        $next = basename($_SERVER['PHP_SELF'] ?? 'dashboard.php');
        if (!empty($_SERVER['QUERY_STRING'])) {
            $next .= '?' . $_SERVER['QUERY_STRING'];
        }
        redirect('login.php?next=' . urlencode($next));
    }
}

/**
 * Route guard: require an administrator account.
 */
function require_admin(): void
{
    require_login();
    if (!is_admin()) {
        set_flash('error', 'Access denied. Administrator privileges are required.');
        redirect('index.php');
    }
}

/**
 * Validate and store an uploaded image (JPG, PNG, WEBP, <= 2MB) in uploads/.
 *
 * @return array{ok: bool, path: ?string, error: ?string}
 */
function handle_image_upload(array $file, string $prefix = 'post'): array
{
    if (!isset($file['error']) || is_array($file['error'])) {
        return ['ok' => false, 'path' => null, 'error' => 'Invalid file upload payload.'];
    }

    if ($file['error'] === UPLOAD_ERR_NO_FILE) {
        return ['ok' => true, 'path' => null, 'error' => null];
    }

    if ($file['error'] !== UPLOAD_ERR_OK) {
        $messages = [
            UPLOAD_ERR_INI_SIZE => 'Uploaded file exceeds server upload limit.',
            UPLOAD_ERR_FORM_SIZE => 'Uploaded file exceeds the 2MB form limit.',
            UPLOAD_ERR_PARTIAL => 'File was only partially uploaded. Please try again.',
            UPLOAD_ERR_NO_TMP_DIR => 'Missing temporary upload folder on server.',
            UPLOAD_ERR_CANT_WRITE => 'Failed to write uploaded file to disk.',
        ];
        return [
            'ok' => false,
            'path' => null,
            'error' => $messages[$file['error']] ?? 'File upload failed. Please try again.',
        ];
    }

    $maxBytes = 2 * 1024 * 1024; // 2 MB
    if (($file['size'] ?? 0) <= 0 || ($file['size'] ?? 0) > $maxBytes) {
        return ['ok' => false, 'path' => null, 'error' => 'Image must be 2MB or smaller.'];
    }

    $tmpPath = (string) ($file['tmp_name'] ?? '');
    if ($tmpPath === '' || !is_uploaded_file($tmpPath)) {
        return ['ok' => false, 'path' => null, 'error' => 'Invalid uploaded file source.'];
    }

    $finfo = finfo_open(FILEINFO_MIME_TYPE);
    $mime = $finfo ? (string) finfo_file($finfo, $tmpPath) : '';
    if ($finfo) {
        finfo_close($finfo);
    }

    $allowedMimes = [
        'image/jpeg' => 'jpg',
        'image/png' => 'png',
        'image/webp' => 'webp',
    ];

    if (!isset($allowedMimes[$mime])) {
        return [
            'ok' => false,
            'path' => null,
            'error' => 'Only JPG, PNG, and WEBP images are allowed.',
        ];
    }

    $uploadDir = dirname(__DIR__) . DIRECTORY_SEPARATOR . 'uploads';
    if (!is_dir($uploadDir) && !mkdir($uploadDir, 0755, true) && !is_dir($uploadDir)) {
        return ['ok' => false, 'path' => null, 'error' => 'Could not prepare uploads directory.'];
    }

    $safePrefix = preg_replace('/[^a-z0-9_-]/i', '', $prefix) ?: 'img';
    $filename = $safePrefix . '_' . bin2hex(random_bytes(16)) . '.' . $allowedMimes[$mime];
    $destination = $uploadDir . DIRECTORY_SEPARATOR . $filename;

    if (!move_uploaded_file($tmpPath, $destination)) {
        return ['ok' => false, 'path' => null, 'error' => 'Could not save uploaded image.'];
    }

    return ['ok' => true, 'path' => 'uploads/' . $filename, 'error' => null];
}

/**
 * List of Malaysian states and federal territories for forms and filters.
 *
 * @return array<int, string>
 */
function malaysian_states(): array
{
    return [
        'Johor',
        'Kedah',
        'Kelantan',
        'Melaka',
        'Negeri Sembilan',
        'Pahang',
        'Penang',
        'Perak',
        'Perlis',
        'Sabah',
        'Sarawak',
        'Selangor',
        'Terengganu',
        'Kuala Lumpur',
        'Labuan',
        'Putrajaya',
    ];
}

/**
 * Format Malaysian Ringgit budget clearly.
 */
function format_rm(float|int|string $amount): string
{
    $num = (float) $amount;
    if (abs($num - round($num)) < 0.005) {
        return 'RM ' . number_format($num, 0);
    }
    return 'RM ' . number_format($num, 2);
}

/**
 * Format SQL timestamp into human-readable Malaysian editorial date.
 */
function format_date(?string $datetime): string
{
    if (!$datetime) {
        return '';
    }
    $ts = strtotime($datetime);
    return $ts ? date('d M Y', $ts) : $datetime;
}

/**
 * Create a clean plain-text excerpt from article content.
 */
function excerpt(string $text, int $maxLength = 135): string
{
    $clean = trim(preg_replace('/\s+/', ' ', strip_tags($text)) ?? '');
    if (mb_strlen($clean) <= $maxLength) {
        return $clean;
    }
    return rtrim(mb_substr($clean, 0, $maxLength - 1)) . '…';
}

/**
 * Resolve a safe local image path with graceful fallback.
 */
function safe_image_path(?string $path, string $fallback = 'assets/images/placeholder-cover.svg'): string
{
    $trimmed = trim((string) ($path ?? ''));
    if ($trimmed === '' || str_contains($trimmed, '..')) {
        return $fallback;
    }

    if (preg_match('#^https?://#i', $trimmed)) {
        return $trimmed;
    }

    $normalized = ltrim(str_replace('\\', '/', $trimmed), '/');
    $fullPath = dirname(__DIR__) . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $normalized);
    if (!is_file($fullPath)) {
        return $fallback;
    }

    return $normalized;
}

/**
 * Convert a category name into a clean URL slug.
 */
function slugify(string $text): string
{
    $slug = strtolower(trim($text));
    $slug = preg_replace('/[^a-z0-9]+/', '-', $slug) ?? '';
    return trim($slug, '-');
}

/**
 * Highlight active nav link based on current PHP script.
 */
function active_nav(string $scriptName): string
{
    $current = basename($_SERVER['PHP_SELF'] ?? '');
    return $current === $scriptName ? ' is-active' : '';
}

/**
 * Render an accessible star rating label + visual stars.
 */
function render_stars(float $avgRating, int $count = 0): string
{
    $rounded = (int) round($avgRating);
    $filled = str_repeat('★', max(0, min(5, $rounded)));
    $empty = str_repeat('☆', max(0, 5 - max(0, min(5, $rounded))));
    $label = $count > 0
        ? sprintf('%.1f out of 5 (%d %s)', $avgRating, $count, $count === 1 ? 'review' : 'reviews')
        : 'No ratings yet';

    $text = $count > 0
        ? sprintf('%.1f (%d)', $avgRating, $count)
        : 'New';

    return '<span class="rating-badge" aria-label="' . e($label) . '">'
        . '<span class="rating-stars" aria-hidden="true">' . $filled . $empty . '</span>'
        . '<span class="rating-score">' . e($text) . '</span>'
        . '</span>';
}

/**
 * Render a reusable Explore More destination post card (DESIGN.md component).
 *
 * @param array<string, mixed> $post
 */
function render_post_card(array $post): string
{
    $postId = (int) ($post['post_id'] ?? 0);
    $title = (string) ($post['title'] ?? '');
    $state = (string) ($post['state'] ?? '');
    $categoryName = (string) ($post['category_name'] ?? '');
    $budget = (float) ($post['est_budget'] ?? 0);
    $avgRating = (float) ($post['avg_rating'] ?? 0);
    $commentCount = (int) ($post['comment_count'] ?? 0);
    $authorId = (int) ($post['user_id'] ?? 0);
    $authorName = (string) ($post['username'] ?? 'Explore More Writer');
    $createdAt = (string) ($post['created_at'] ?? '');
    $content = (string) ($post['content'] ?? '');
    $coverSrc = safe_image_path((string) ($post['cover_image'] ?? ''));

    ob_start();
    ?>
    <article class="post-card reveal">
      <a class="post-card-media" href="post.php?id=<?php echo $postId; ?>">
        <img
          src="<?php echo e($coverSrc); ?>"
          alt="<?php echo e($title . ' in ' . $state); ?>"
          loading="lazy"
          data-fallback="assets/images/placeholder-cover.svg"
        >
        <span class="card-badge-tl"><?php echo e($categoryName); ?></span>
        <span class="card-badge-tr"><?php echo e(format_rm($budget)); ?></span>
      </a>
      <div class="post-card-body">
        <div class="card-meta">
          <span class="state-tag"><?php echo e($state); ?></span>
          <?php echo render_stars($avgRating, $commentCount); ?>
        </div>
        <h3 class="post-card-title">
          <a href="post.php?id=<?php echo $postId; ?>"><?php echo e($title); ?></a>
        </h3>
        <p class="post-card-excerpt"><?php echo e(excerpt($content, 125)); ?></p>
        <div class="post-card-footer">
          <a class="card-author" href="author.php?id=<?php echo $authorId; ?>"><?php echo e($authorName); ?></a>
          <time datetime="<?php echo e($createdAt); ?>"><?php echo e(format_date($createdAt)); ?></time>
        </div>
      </div>
    </article>
    <?php
    return (string) ob_get_clean();
}
