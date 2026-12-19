<?php
declare(strict_types=1);

require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/includes/functions.php';

ensure_session();

$postIdRaw = (string) ($_GET['id'] ?? $_POST['post_id'] ?? '');
$postId = ctype_digit($postIdRaw) ? (int) $postIdRaw : 0;

if ($postId <= 0) {
    http_response_code(404);
    $pageTitle = 'Destination Not Found';
    require_once __DIR__ . '/includes/header.php';
    ?>
    <section class="section">
      <div class="container">
        <div class="empty-state">
          <h1>Destination Not Found</h1>
          <p>The travel guide you requested could not be located.</p>
          <a class="btn btn-accent" href="explore.php">Browse All Guides</a>
        </div>
      </div>
    </section>
    <?php
    require_once __DIR__ . '/includes/footer.php';
    exit;
}

// Verify post exists before processing comments or incrementing views
$existsStmt = $conn->prepare('SELECT post_id FROM posts WHERE post_id = ? LIMIT 1');
$existsStmt->bind_param('i', $postId);
$existsStmt->execute();
$postExists = $existsStmt->get_result()->fetch_assoc();
$existsStmt->close();

if (!$postExists) {
    http_response_code(404);
    $pageTitle = 'Destination Not Found';
    require_once __DIR__ . '/includes/header.php';
    ?>
    <section class="section">
      <div class="container">
        <div class="empty-state">
          <h1>Destination Not Found</h1>
          <p>This travel story may have been removed or moved.</p>
          <a class="btn btn-accent" href="explore.php">Explore Other Destinations</a>
        </div>
      </div>
    </section>
    <?php
    require_once __DIR__ . '/includes/footer.php';
    exit;
}

$commentErrors = [];
$commentForm = [
    'comment_id' => 0,
    'rating' => 5,
    'comment_text' => '',
];
$editingComment = null;

// Handle Comments & Star Ratings CRUD (POST)
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_login();
    $userId = (int) current_user_id();
    $action = (string) ($_POST['action'] ?? '');

    if (!verify_csrf()) {
        set_flash('error', 'Security token expired. Please submit your review again.');
        redirect('post.php?id=' . $postId . '#comments');
    }

    if ($action === 'create_comment' || $action === 'update_comment') {
        $commentId = (int) ($_POST['comment_id'] ?? 0);
        $rating = (int) ($_POST['rating'] ?? 0);
        $commentText = trim((string) ($_POST['comment_text'] ?? ''));

        $commentForm = [
            'comment_id' => $commentId,
            'rating' => $rating,
            'comment_text' => $commentText,
        ];

        if ($action === 'update_comment') {
            $ownStmt = $conn->prepare(
                'SELECT comment_id, user_id FROM comments WHERE comment_id = ? AND post_id = ? LIMIT 1'
            );
            $ownStmt->bind_param('ii', $commentId, $postId);
            $ownStmt->execute();
            $foundComment = $ownStmt->get_result()->fetch_assoc();
            $ownStmt->close();

            if (!$foundComment || ((int) $foundComment['user_id'] !== $userId && !is_admin())) {
                set_flash('error', 'You do not have permission to edit that review.');
                redirect('post.php?id=' . $postId . '#comments');
            }
            $editingComment = $foundComment;
        }

        if ($rating < 1 || $rating > 5) {
            $commentErrors[] = 'Please choose a star rating between 1 and 5.';
        }
        if ($commentText === '' || mb_strlen($commentText) < 5 || mb_strlen($commentText) > 1000) {
            $commentErrors[] = 'Review comment must be between 5 and 1000 characters.';
        }

        if (empty($commentErrors)) {
            if ($action === 'create_comment') {
                $insStmt = $conn->prepare(
                    'INSERT INTO comments (post_id, user_id, rating, comment_text) VALUES (?, ?, ?, ?)'
                );
                $insStmt->bind_param('iiis', $postId, $userId, $rating, $commentText);
                $insStmt->execute();
                $insStmt->close();

                set_flash('success', 'Thank you! Your review and star rating have been posted.');
                redirect('post.php?id=' . $postId . '#comments');
            } else {
                $updStmt = $conn->prepare(
                    'UPDATE comments SET rating = ?, comment_text = ? WHERE comment_id = ? AND post_id = ?'
                );
                $updStmt->bind_param('isii', $rating, $commentText, $commentId, $postId);
                $updStmt->execute();
                $updStmt->close();

                set_flash('success', 'Your review has been updated.');
                redirect('post.php?id=' . $postId . '#comments');
            }
        }
    } elseif ($action === 'delete_comment') {
        $deleteCommentId = (int) ($_POST['comment_id'] ?? 0);
        $ownStmt = $conn->prepare(
            'SELECT comment_id, user_id FROM comments WHERE comment_id = ? AND post_id = ? LIMIT 1'
        );
        $ownStmt->bind_param('ii', $deleteCommentId, $postId);
        $ownStmt->execute();
        $targetComment = $ownStmt->get_result()->fetch_assoc();
        $ownStmt->close();

        if (!$targetComment || ((int) $targetComment['user_id'] !== $userId && !is_admin())) {
            set_flash('error', 'Review not found or you do not have permission to delete it.');
            redirect('post.php?id=' . $postId . '#comments');
        }

        $delStmt = $conn->prepare('DELETE FROM comments WHERE comment_id = ? AND post_id = ?');
        $delStmt->bind_param('ii', $deleteCommentId, $postId);
        $delStmt->execute();
        $delStmt->close();

        set_flash('info', 'Review deleted.');
        redirect('post.php?id=' . $postId . '#comments');
    }
}

// Safely increment view count on GET request
if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    $viewStmt = $conn->prepare('UPDATE posts SET views = views + 1 WHERE post_id = ?');
    $viewStmt->bind_param('i', $postId);
    $viewStmt->execute();
    $viewStmt->close();
}

// Load comment for editing if ?edit_comment=ID is passed
if (
    $editingComment === null
    && is_logged_in()
    && isset($_GET['edit_comment'])
    && ctype_digit((string) $_GET['edit_comment'])
) {
    $editCommentId = (int) $_GET['edit_comment'];
    $ecStmt = $conn->prepare(
        'SELECT comment_id, user_id, rating, comment_text FROM comments WHERE comment_id = ? AND post_id = ? LIMIT 1'
    );
    $ecStmt->bind_param('ii', $editCommentId, $postId);
    $ecStmt->execute();
    $found = $ecStmt->get_result()->fetch_assoc();
    $ecStmt->close();

    if ($found && ((int) $found['user_id'] === (int) current_user_id() || is_admin())) {
        $editingComment = $found;
        $commentForm = [
            'comment_id' => (int) $found['comment_id'],
            'rating' => (int) $found['rating'],
            'comment_text' => (string) $found['comment_text'],
        ];
    }
}

// Fetch full post details joined with users, categories, and comment aggregates
$postStmt = $conn->prepare(
    'SELECT p.post_id, p.user_id, p.category_id, p.title, p.location_name, p.state,
            p.latitude, p.longitude, p.est_budget, p.duration_days, p.content,
            p.cover_image, p.views, p.created_at, p.updated_at,
            u.username, u.avatar_path, u.bio AS author_bio,
            c.name AS category_name, c.slug AS category_slug,
            COALESCE(AVG(cm.rating), 0) AS avg_rating,
            COUNT(cm.comment_id) AS comment_count
     FROM posts p
     INNER JOIN users u ON p.user_id = u.user_id
     INNER JOIN categories c ON p.category_id = c.category_id
     LEFT JOIN comments cm ON cm.post_id = p.post_id
     WHERE p.post_id = ?
     GROUP BY p.post_id
     LIMIT 1'
);
$postStmt->bind_param('i', $postId);
$postStmt->execute();
$post = $postStmt->get_result()->fetch_assoc();
$postStmt->close();

// Check whether logged-in user already saved this trip
$savedId = 0;
if (is_logged_in()) {
    $uid = (int) current_user_id();
    $savedStmt = $conn->prepare(
        'SELECT saved_id FROM saved_trips WHERE user_id = ? AND post_id = ? LIMIT 1'
    );
    $savedStmt->bind_param('ii', $uid, $postId);
    $savedStmt->execute();
    $savedRow = $savedStmt->get_result()->fetch_assoc();
    $savedStmt->close();
    if ($savedRow) {
        $savedId = (int) $savedRow['saved_id'];
    }
}

// Fetch all comments for this article
$comments = [];
$commentsStmt = $conn->prepare(
    'SELECT cm.comment_id, cm.user_id, cm.rating, cm.comment_text, cm.created_at,
            u.username, u.avatar_path
     FROM comments cm
     INNER JOIN users u ON cm.user_id = u.user_id
     WHERE cm.post_id = ?
     ORDER BY cm.created_at DESC'
);
$commentsStmt->bind_param('i', $postId);
$commentsStmt->execute();
$commentsRes = $commentsStmt->get_result();
while ($row = $commentsRes->fetch_assoc()) {
    $comments[] = $row;
}
$commentsStmt->close();

$audioCandidates = [
    'assets/media/post-' . $postId . '.mp3',
];
if (!empty($post['slug']) && is_string($post['slug'])) {
    $safeSlug = preg_replace('/[^a-zA-Z0-9_-]/', '', $post['slug']) ?? '';
    if ($safeSlug !== '') {
        $audioCandidates[] = 'assets/media/post-' . $safeSlug . '.mp3';
    }
}
$audioCandidates[] = 'assets/media/post-summary.mp3';

$audioSrc = 'assets/media/post-summary.mp3';
$hasAudioSummary = false;
foreach ($audioCandidates as $candidateAudio) {
    if (file_exists(__DIR__ . '/' . $candidateAudio)) {
        $audioSrc = $candidateAudio;
        $hasAudioSummary = true;
        break;
    }
}
$isEditingComment = $editingComment !== null;

$paragraphs = preg_split('/\R{2,}/', trim((string) $post['content'])) ?: [];

$pageTitle = (string) $post['title'];
$pageDescription = excerpt((string) $post['content'], 155);
require_once __DIR__ . '/includes/header.php';
?>

<article class="section">
  <div class="container article-wrap">
    <nav class="breadcrumb" aria-label="Breadcrumb">
      <a href="index.php">Home</a>
      <span aria-hidden="true">/</span>
      <a href="explore.php">Explore</a>
      <span aria-hidden="true">/</span>
      <a href="explore.php?state=<?php echo urlencode((string) $post['state']); ?>"><?php echo e($post['state']); ?></a>
    </nav>

    <h1><?php echo e($post['title']); ?></h1>

    <div class="article-meta">
      <a class="article-author-chip" href="author.php?id=<?php echo (int) $post['user_id']; ?>">
        <img
          src="<?php echo e(safe_image_path((string) $post['avatar_path'], 'assets/images/default-avatar.svg')); ?>"
          alt="<?php echo e($post['username']); ?> avatar"
          class="avatar-sm"
          data-fallback="assets/images/default-avatar.svg"
        >
        <span><?php echo e($post['username']); ?></span>
      </a>
      <time datetime="<?php echo e($post['created_at']); ?>">Published <?php echo e(format_date((string) $post['created_at'])); ?></time>
      <span><?php echo number_format((int) $post['views']); ?> views</span>
      <?php echo render_stars((float) $post['avg_rating'], (int) $post['comment_count']); ?>
    </div>

    <div class="article-cover">
      <img
        src="<?php echo e(safe_image_path((string) $post['cover_image'])); ?>"
        alt="<?php echo e($post['title'] . ' — ' . $post['location_name'] . ', ' . $post['state']); ?>"
        data-fallback="assets/images/placeholder-cover.svg"
      >
    </div>

    <!-- Trip Facts Summary Card + Live Open-Meteo Weather + AJAX Save Trip -->
    <section class="trip-facts-card" aria-labelledby="tripFactsHeading">
      <div class="trip-facts-header">
        <h2 id="tripFactsHeading">Trip Facts &amp; Quick Plan</h2>

        <div>
          <?php if (is_logged_in()): ?>
            <button
              type="button"
              id="saveTripBtn"
              class="btn <?php echo $savedId > 0 ? 'btn-saved' : 'btn-accent'; ?>"
              data-post-id="<?php echo $postId; ?>"
              data-saved-id="<?php echo $savedId; ?>"
              aria-pressed="<?php echo $savedId > 0 ? 'true' : 'false'; ?>"
            >
              <?php echo $savedId > 0 ? 'Saved in Trip Plan ✓' : 'Save to Trip Plan'; ?>
            </button>
          <?php else: ?>
            <a
              class="btn btn-accent"
              href="login.php?next=<?php echo urlencode('post.php?id=' . $postId); ?>"
            >
              Log In to Save Trip
            </a>
          <?php endif; ?>
        </div>
      </div>

      <div class="trip-facts-grid-5">
        <div class="trip-fact-item">
          <span class="trip-fact-label">Location &amp; State</span>
          <span class="trip-fact-value"><?php echo e($post['location_name'] . ', ' . $post['state']); ?></span>
        </div>
        <div class="trip-fact-item">
          <span class="trip-fact-label">Est. Budget</span>
          <span class="trip-fact-value"><?php echo e(format_rm($post['est_budget'])); ?></span>
        </div>
        <div class="trip-fact-item">
          <span class="trip-fact-label">Duration</span>
          <span class="trip-fact-value">
            <?php echo (int) $post['duration_days'] . ((int) $post['duration_days'] === 1 ? ' Day' : ' Days'); ?>
          </span>
        </div>
        <div class="trip-fact-item">
          <span class="trip-fact-label">Category</span>
          <span class="trip-fact-value">
            <a href="explore.php?category=<?php echo (int) $post['category_id']; ?>">
              <?php echo e($post['category_name']); ?>
            </a>
          </span>
        </div>
        <div class="trip-fact-item">
          <span class="trip-fact-label">Avg Rating</span>
          <span class="trip-fact-value">
            <?php echo (int) $post['comment_count'] > 0
                ? number_format((float) $post['avg_rating'], 1) . ' / 5 (' . (int) $post['comment_count'] . ')'
                : 'No reviews yet'; ?>
          </span>
        </div>
      </div>

      <div
        id="weatherWidget"
        class="weather-badge"
        data-lat="<?php echo e((string) $post['latitude']); ?>"
        data-lng="<?php echo e((string) $post['longitude']); ?>"
        data-location="<?php echo e((string) $post['location_name']); ?>"
        aria-live="polite"
      >
        <span class="weather-badge-title">Current Destination Weather</span>
        <span class="weather-badge-data" data-weather-output>Loading live destination weather...</span>
      </div>

      <div id="saveTripStatus" class="save-trip-status" role="status" aria-live="polite"></div>
    </section>

    <!-- HTML5 Travel Audio Summary (Ch. 2 Multimedia) -->
    <section class="audio-box" aria-labelledby="audioSummaryHeading">
      <div class="audio-box-header">
        <h2 id="audioSummaryHeading">Travel Audio Summary</h2>
        <span class="badge badge-soft">Listen on the go</span>
      </div>
      <audio controls preload="none">
        <source src="<?php echo e($audioSrc); ?>" type="audio/mpeg">
        Your browser does not support HTML5 audio playback. Read the full Malaysian travel guide below.
      </audio>
      <?php if (!$hasAudioSummary): ?>
        <p class="media-notice">
          Audio narration slot ready: add your MP3 narration clip at <code>assets/media/post-summary.mp3</code> to stream audio summaries directly here.
        </p>
      <?php endif; ?>
    </section>

    <!-- Full Article Content -->
    <div class="article-prose">
      <?php foreach ($paragraphs as $para): ?>
        <p><?php echo nl2br(e(trim($para))); ?></p>
      <?php endforeach; ?>
    </div>

    <!-- Comments & Star Ratings Section (CRUD) -->
    <section id="comments" class="comments-section" aria-labelledby="commentsHeading">
      <div class="section-header">
        <div>
          <span class="section-eyebrow">Community Reviews</span>
          <h2 id="commentsHeading">
            Ratings &amp; Traveller Notes (<?php echo count($comments); ?>)
          </h2>
        </div>
      </div>

      <!-- Review Submission / Edit Form -->
      <div id="comment-form" class="form-card">
        <h3><?php echo $isEditingComment ? 'Edit Your Review' : 'Leave a Rating & Review'; ?></h3>

        <?php if (!is_logged_in()): ?>
          <p>
            Have you visited <?php echo e($post['location_name']); ?>?
            <a href="login.php?next=<?php echo urlencode('post.php?id=' . $postId . '#comments'); ?>"><strong>Log in</strong></a>
            or <a href="register.php"><strong>create a free account</strong></a> to share your rating and tips.
          </p>
        <?php else: ?>
          <?php if (!empty($commentErrors)): ?>
            <div class="form-errors-summary" role="alert">
              <strong>Please fix your review before submitting:</strong>
              <ul>
                <?php foreach ($commentErrors as $err): ?>
                  <li><?php echo e($err); ?></li>
                <?php endforeach; ?>
              </ul>
            </div>
          <?php endif; ?>

          <form method="post" action="post.php?id=<?php echo $postId; ?>#comments" data-validate="comment" novalidate>
            <?php echo csrf_field(); ?>
            <input type="hidden" name="action" value="<?php echo $isEditingComment ? 'update_comment' : 'create_comment'; ?>">
            <input type="hidden" name="post_id" value="<?php echo $postId; ?>">
            <input type="hidden" name="comment_id" value="<?php echo (int) $commentForm['comment_id']; ?>">

            <div class="form-group">
              <span class="form-label">Star Rating (1 to 5)</span>
              <div class="star-radio-group" role="radiogroup" aria-label="Choose star rating">
                <?php for ($star = 5; $star >= 1; $star--): ?>
                  <label class="star-radio-option">
                    <input
                      type="radio"
                      name="rating"
                      value="<?php echo $star; ?>"
                      <?php echo (int) $commentForm['rating'] === $star ? 'checked' : ''; ?>
                      required
                    >
                    <span><?php echo str_repeat('★', $star); ?> (<?php echo $star; ?>)</span>
                  </label>
                <?php endfor; ?>
              </div>
            </div>

            <div class="form-group">
              <label class="form-label" for="comment_text">Your Experience or Tip</label>
              <textarea
                id="comment_text"
                name="comment_text"
                class="form-control"
                rows="4"
                required
                minlength="5"
                maxlength="1000"
                placeholder="Share parking tips, favourite dishes, best visiting hours, or budget notes..."
              ><?php echo e($commentForm['comment_text']); ?></textarea>
            </div>

            <div class="form-actions">
              <button type="submit" class="btn btn-primary">
                <?php echo $isEditingComment ? 'Update Review' : 'Post Review'; ?>
              </button>
              <?php if ($isEditingComment): ?>
                <a class="btn btn-ghost" href="post.php?id=<?php echo $postId; ?>#comments">Cancel Edit</a>
              <?php endif; ?>
            </div>
          </form>
        <?php endif; ?>
      </div>

      <!-- Existing Comments List -->
      <div class="comment-list">
        <?php if (empty($comments)): ?>
          <div class="empty-state">
            <p>No traveller reviews yet. Be the first to rate this Malaysian destination!</p>
          </div>
        <?php else: ?>
          <?php foreach ($comments as $cm): ?>
            <?php
            $isOwner = is_logged_in() && (int) $cm['user_id'] === (int) current_user_id();
            $canDelete = $isOwner || is_admin();
            ?>
            <article class="comment-card">
              <div class="comment-header">
                <div class="comment-author-wrap">
                  <img
                    src="<?php echo e(safe_image_path((string) $cm['avatar_path'], 'assets/images/default-avatar.svg')); ?>"
                    alt="<?php echo e($cm['username']); ?> avatar"
                    class="avatar-sm"
                    loading="lazy"
                    data-fallback="assets/images/default-avatar.svg"
                  >
                  <div>
                    <a class="comment-author" href="author.php?id=<?php echo (int) $cm['user_id']; ?>">
                      <?php echo e($cm['username']); ?>
                    </a>
                    <div class="comment-date"><?php echo e(format_date((string) $cm['created_at'])); ?></div>
                  </div>
                </div>
                <?php
                $starInt = max(1, min(5, (int) $cm['rating']));
                $starsVis = str_repeat('★', $starInt) . str_repeat('☆', 5 - $starInt);
                ?>
                <span class="rating-badge" aria-label="Rated <?php echo $starInt; ?> out of 5">
                  <span class="rating-stars" aria-hidden="true"><?php echo $starsVis; ?></span>
                  <span class="rating-score"><?php echo $starInt; ?> / 5</span>
                </span>
              </div>

              <p class="comment-body"><?php echo e($cm['comment_text']); ?></p>

              <?php if ($isOwner || $canDelete): ?>
                <div class="comment-actions">
                  <?php if ($isOwner): ?>
                    <a
                      class="btn btn-outline btn-sm"
                      href="post.php?id=<?php echo $postId; ?>&amp;edit_comment=<?php echo (int) $cm['comment_id']; ?>#comment-form"
                    >
                      Edit
                    </a>
                  <?php endif; ?>
                  <?php if ($canDelete): ?>
                    <form
                      method="post"
                      action="post.php?id=<?php echo $postId; ?>#comments"
                      class="inline-form"
                      data-confirm="Delete this review permanently?"
                    >
                      <?php echo csrf_field(); ?>
                      <input type="hidden" name="action" value="delete_comment">
                      <input type="hidden" name="post_id" value="<?php echo $postId; ?>">
                      <input type="hidden" name="comment_id" value="<?php echo (int) $cm['comment_id']; ?>">
                      <button type="submit" class="btn btn-danger btn-sm">Delete</button>
                    </form>
                  <?php endif; ?>
                </div>
              <?php endif; ?>
            </article>
          <?php endforeach; ?>
        <?php endif; ?>
      </div>
    </section>
  </div>
</article>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
