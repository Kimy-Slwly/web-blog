<?php
declare(strict_types=1);

require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/includes/functions.php';

$authorIdRaw = (string) ($_GET['id'] ?? '');
$authorId = ctype_digit($authorIdRaw) ? (int) $authorIdRaw : 0;

$author = null;
if ($authorId > 0) {
    $stmt = $conn->prepare(
        'SELECT user_id, username, bio, avatar_path, role, created_at
         FROM users WHERE user_id = ? LIMIT 1'
    );
    $stmt->bind_param('i', $authorId);
    $stmt->execute();
    $author = $stmt->get_result()->fetch_assoc();
    $stmt->close();
}

if (!$author) {
    http_response_code(404);
    $pageTitle = 'Contributor Not Found';
    require_once __DIR__ . '/includes/header.php';
    ?>
    <section class="section">
      <div class="container">
        <div class="empty-state">
          <h1>Contributor Not Found</h1>
          <p>We could not find the Explore More writer profile you requested.</p>
          <a class="btn btn-accent" href="explore.php">Explore All Destinations</a>
        </div>
      </div>
    </section>
    <?php
    require_once __DIR__ . '/includes/footer.php';
    exit;
}

// Compute contributor stats cleanly without join double-counting
$statsStmt = $conn->prepare(
    'SELECT COUNT(*) AS total_posts, COALESCE(SUM(views), 0) AS total_views FROM posts WHERE user_id = ?'
);
$statsStmt->bind_param('i', $authorId);
$statsStmt->execute();
$stats = $statsStmt->get_result()->fetch_assoc() ?: ['total_posts' => 0, 'total_views' => 0];
$statsStmt->close();

$ratingStmt = $conn->prepare(
    'SELECT COALESCE(AVG(cm.rating), 0) AS avg_rating, COUNT(cm.comment_id) AS review_count
     FROM comments cm
     INNER JOIN posts p ON cm.post_id = p.post_id
     WHERE p.user_id = ?'
);
$ratingStmt->bind_param('i', $authorId);
$ratingStmt->execute();
$ratingStats = $ratingStmt->get_result()->fetch_assoc() ?: ['avg_rating' => 0, 'review_count' => 0];
$ratingStmt->close();

// Fetch contributor's published posts
$posts = [];
$postsStmt = $conn->prepare(
    'SELECT p.post_id, p.user_id, p.title, p.location_name, p.state, p.est_budget,
            p.duration_days, p.content, p.cover_image, p.views, p.created_at,
            u.username, c.name AS category_name,
            COALESCE(AVG(cm.rating), 0) AS avg_rating,
            COUNT(cm.comment_id) AS comment_count
     FROM posts p
     INNER JOIN users u ON p.user_id = u.user_id
     INNER JOIN categories c ON p.category_id = c.category_id
     LEFT JOIN comments cm ON cm.post_id = p.post_id
     WHERE p.user_id = ?
     GROUP BY p.post_id
     ORDER BY p.created_at DESC'
);
$postsStmt->bind_param('i', $authorId);
$postsStmt->execute();
$postsRes = $postsStmt->get_result();
while ($row = $postsRes->fetch_assoc()) {
    $posts[] = $row;
}
$postsStmt->close();

$pageTitle = (string) $author['username'] . ' — Contributor Profile';
$pageDescription = 'Read Malaysian travelogues and food guides written by ' . (string) $author['username'] . ' on Explore More.';
require_once __DIR__ . '/includes/header.php';
?>

<section class="section">
  <div class="container">
    <div class="author-banner">
      <img
        src="<?php echo e(safe_image_path((string) $author['avatar_path'], 'assets/images/default-avatar.svg')); ?>"
        alt="<?php echo e($author['username']); ?> profile photo"
        class="avatar-lg"
        data-fallback="assets/images/default-avatar.svg"
      >
      <div>
        <span class="badge <?php echo $author['role'] === 'admin' ? 'badge-accent' : 'badge-soft'; ?>">
          <?php echo $author['role'] === 'admin' ? 'Editorial Lead' : 'Community Contributor'; ?>
        </span>
        <h1><?php echo e($author['username']); ?></h1>
        <p>
          <?php echo $author['bio'] !== null && trim((string) $author['bio']) !== ''
              ? e((string) $author['bio'])
              : 'Malaysian traveller and local food explorer contributing destination guides on Explore More.'; ?>
        </p>

        <div class="author-stats-row">
          <span>Published Stories: <strong><?php echo (int) $stats['total_posts']; ?></strong></span>
          <span>Total Reads: <strong><?php echo number_format((int) $stats['total_views']); ?></strong></span>
          <span>Avg Reader Rating:
            <strong>
              <?php echo (int) $ratingStats['review_count'] > 0
                  ? number_format((float) $ratingStats['avg_rating'], 1) . ' ★ (' . (int) $ratingStats['review_count'] . ')'
                  : 'New'; ?>
            </strong>
          </span>
          <span>Joined: <strong><?php echo e(format_date((string) $author['created_at'])); ?></strong></span>
        </div>
      </div>
    </div>

    <div class="section-header">
      <div>
        <span class="section-eyebrow">Published Portfolio</span>
        <h2>Stories by <?php echo e($author['username']); ?></h2>
      </div>
      <a class="btn btn-outline btn-sm" href="explore.php">Explore All Contributors</a>
    </div>

    <?php if (empty($posts)): ?>
      <div class="empty-state">
        <h3>No published stories yet</h3>
        <p><?php echo e($author['username']); ?> has not published any destination guides yet.</p>
      </div>
    <?php else: ?>
      <div class="post-grid">
        <?php foreach ($posts as $post): ?>
          <?php echo render_post_card($post); ?>
        <?php endforeach; ?>
      </div>
    <?php endif; ?>
  </div>
</section>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
