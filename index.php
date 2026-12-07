<?php
declare(strict_types=1);

require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/includes/functions.php';

// Fetch 6 featured/latest posts with author, category, and average comment rating
$featuredPosts = [];
$postStmt = $conn->prepare(
    'SELECT p.post_id, p.user_id, p.title, p.location_name, p.state, p.est_budget,
            p.duration_days, p.content, p.cover_image, p.views, p.created_at,
            u.username, c.name AS category_name,
            COALESCE(AVG(cm.rating), 0) AS avg_rating,
            COUNT(cm.comment_id) AS comment_count
     FROM posts p
     INNER JOIN users u ON p.user_id = u.user_id
     INNER JOIN categories c ON p.category_id = c.category_id
     LEFT JOIN comments cm ON cm.post_id = p.post_id
     GROUP BY p.post_id
     ORDER BY p.created_at DESC
     LIMIT 6'
);
$postStmt->execute();
$postRes = $postStmt->get_result();
while ($row = $postRes->fetch_assoc()) {
    $featuredPosts[] = $row;
}
$postStmt->close();

// Fetch distinct states with post counts for Browse by State pill bar
$stateRows = [];
$stateStmt = $conn->prepare(
    'SELECT state, COUNT(*) AS post_count
     FROM posts
     GROUP BY state
     ORDER BY post_count DESC, state ASC'
);
$stateStmt->execute();
$stateRes = $stateStmt->get_result();
while ($row = $stateRes->fetch_assoc()) {
    $stateRows[] = $row;
}
$stateStmt->close();

// Fetch summary totals for hero note
$totalsStmt = $conn->prepare(
    'SELECT COUNT(*) AS total_posts, COUNT(DISTINCT state) AS total_states FROM posts'
);
$totalsStmt->execute();
$totals = $totalsStmt->get_result()->fetch_assoc() ?: ['total_posts' => 0, 'total_states' => 0];
$totalsStmt->close();

$hasPromoVideo = is_file(__DIR__ . '/assets/media/explore-highlight.mp4');

$pageTitle = 'Explore. Taste. Discover Malaysia.';
$pageDescription = 'Curated Malaysian travelogues, street-food trails, hidden gems, live destination weather, and personal RM trip planning.';
require_once __DIR__ . '/includes/header.php';
?>

<section class="hero">
  <div class="container">
    <div class="hero-content">
      <span class="hero-eyebrow">Malaysian Travel &amp; Food Journal</span>
      <h1>Explore. Taste. Discover Malaysia.</h1>
      <p class="hero-lead">
        Real weekend itineraries, charcoal-fired hawker stops, misty highlands, and transparent RM budgets shared by Malaysian explorers from Batu Pahat to Borneo.
      </p>

      <form class="hero-search" method="get" action="explore.php" role="search" aria-label="Search Malaysian destinations">
        <label class="sr-only" for="heroKeyword">Search destinations, states, or local dishes</label>
        <input
          type="text"
          id="heroKeyword"
          name="q"
          placeholder="Search Penang laksa, Kundasang, Batu Pahat, Semporna..."
          autocomplete="off"
        >
        <button type="submit" class="btn btn-accent">Start Exploring</button>
      </form>

      <div class="hero-actions">
        <a class="btn btn-primary" href="explore.php">Browse All Guides</a>
        <a class="btn btn-ghost" href="categories.php">View Categories</a>
        <span class="hero-stat-note">
          <?php echo (int) $totals['total_posts']; ?> curated guides across <?php echo (int) $totals['total_states']; ?> Malaysian states
        </span>
      </div>
    </div>
  </div>
</section>

<section class="section">
  <div class="container">
    <div class="section-header">
      <div>
        <span class="section-eyebrow">Quick Regional Discovery</span>
        <h2>Browse by Malaysian State</h2>
        <p class="section-subtitle">Jump straight into local food hunts, heritage walks, and coastal getaways by state.</p>
      </div>
      <a class="btn btn-outline btn-sm" href="explore.php">View All States</a>
    </div>

    <div class="state-pills" role="navigation" aria-label="Filter destinations by Malaysian state">
      <a class="state-pill is-active" href="explore.php">All Malaysia</a>
      <?php foreach ($stateRows as $st): ?>
        <a class="state-pill" href="explore.php?state=<?php echo urlencode((string) $st['state']); ?>">
          <?php echo e($st['state']); ?> (<?php echo (int) $st['post_count']; ?>)
        </a>
      <?php endforeach; ?>
    </div>
  </div>
</section>

<section class="section section-warm">
  <div class="container">
    <div class="section-header">
      <div>
        <span class="section-eyebrow">Fresh From the Road</span>
        <h2>Featured &amp; Latest Stories</h2>
        <p class="section-subtitle">Handpicked Malaysian food trails, island escapes, and student-friendly weekend itineraries with real RM budgets.</p>
      </div>
      <a class="btn btn-primary btn-sm" href="explore.php">Explore All Stories</a>
    </div>

    <?php if (empty($featuredPosts)): ?>
      <div class="empty-state">
        <h3>No stories published yet</h3>
        <p>Be the first contributor to share a Malaysian destination or food guide.</p>
        <a class="btn btn-accent" href="dashboard.php">Write the First Story</a>
      </div>
    <?php else: ?>
      <div class="post-grid">
        <?php foreach ($featuredPosts as $post): ?>
          <?php echo render_post_card($post); ?>
        <?php endforeach; ?>
      </div>
    <?php endif; ?>
  </div>
</section>

<section class="section">
  <div class="container">
    <div class="video-showcase">
      <div class="video-frame reveal">
        <video controls muted preload="metadata" poster="assets/images/video-poster.svg">
          <source src="assets/media/explore-highlight.mp4" type="video/mp4">
          Your browser does not support embedded HTML5 video. You can explore our written destination guides on the <a href="explore.php">Explore page</a>.
        </video>
      </div>

      <div class="reveal">
        <span class="section-eyebrow">Watch Our Journey</span>
        <h2>Sixty Seconds Across Peninsular &amp; East Malaysia</h2>
        <p>
          From dawn fishermen jetties in Tanjung Balau and golden Sekinchan rice terraces to crisp mountain air in Kundasang and turquoise coral reefs off Semporna — see the places our community explores every weekend.
        </p>
        <p>
          Every guide on Explore More pairs authentic local photography with live Open-Meteo destination weather and one-click Trip Planner saving.
        </p>
        <div class="form-actions">
          <a class="btn btn-accent" href="explore.php">Filter by RM Budget</a>
          <?php if (is_logged_in()): ?>
            <a class="btn btn-outline" href="saved-trips.php">Open My Trip Planner</a>
          <?php else: ?>
            <a class="btn btn-outline" href="register.php">Join Free to Save Trips</a>
          <?php endif; ?>
        </div>
        <?php if (!$hasPromoVideo): ?>
          <p class="media-notice">
            Highlight reel slot ready: add your travel clip at <code>assets/media/explore-highlight.mp4</code> to play it directly in this HTML5 showcase.
          </p>
        <?php endif; ?>
      </div>
    </div>
  </div>
</section>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
