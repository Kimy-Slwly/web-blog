<?php
declare(strict_types=1);

require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/includes/functions.php';

$states = malaysian_states();

// Fetch categories for dropdown & slug lookup
$categories = [];
$slugToId = [];
$catStmt = $conn->prepare('SELECT category_id, name, slug FROM categories ORDER BY name ASC');
$catStmt->execute();
$catRes = $catStmt->get_result();
while ($row = $catRes->fetch_assoc()) {
    $categories[] = $row;
    $slugToId[(string) $row['slug']] = (int) $row['category_id'];
}
$catStmt->close();

// Read GET filter parameters safely
$keyword = trim((string) ($_GET['q'] ?? ''));
$categoryRaw = trim((string) ($_GET['category'] ?? ''));
$state = trim((string) ($_GET['state'] ?? ''));
$maxBudgetRaw = trim((string) ($_GET['max_budget'] ?? ''));
$sort = trim((string) ($_GET['sort'] ?? 'newest'));

$categoryId = 0;
if ($categoryRaw !== '') {
    if (ctype_digit($categoryRaw)) {
        $categoryId = (int) $categoryRaw;
    } elseif (isset($slugToId[$categoryRaw])) {
        $categoryId = $slugToId[$categoryRaw];
    }
}

if ($state !== '' && !in_array($state, $states, true)) {
    $state = '';
}

$maxBudget = null;
if ($maxBudgetRaw !== '' && is_numeric($maxBudgetRaw) && (float) $maxBudgetRaw >= 0) {
    $maxBudget = round((float) $maxBudgetRaw, 2);
}

$allowedSorts = ['newest', 'most_viewed', 'highest_rated'];
if (!in_array($sort, $allowedSorts, true)) {
    $sort = 'newest';
}

// Build dynamic parameterized WHERE clauses
$whereClauses = [];
$types = '';
$params = [];

if ($keyword !== '') {
    $whereClauses[] = '(p.title LIKE ? OR p.location_name LIKE ? OR p.content LIKE ?)';
    $likePattern = '%' . $keyword . '%';
    $types .= 'sss';
    $params[] = $likePattern;
    $params[] = $likePattern;
    $params[] = $likePattern;
}

if ($categoryId > 0) {
    $whereClauses[] = 'p.category_id = ?';
    $types .= 'i';
    $params[] = $categoryId;
}

if ($state !== '') {
    $whereClauses[] = 'p.state = ?';
    $types .= 's';
    $params[] = $state;
}

if ($maxBudget !== null) {
    $whereClauses[] = 'p.est_budget <= ?';
    $types .= 'd';
    $params[] = $maxBudget;
}

$orderBy = match ($sort) {
    'most_viewed' => 'p.views DESC, p.created_at DESC',
    'highest_rated' => 'avg_rating DESC, comment_count DESC, p.created_at DESC',
    default => 'p.created_at DESC',
};

$sql = 'SELECT p.post_id, p.user_id, p.title, p.location_name, p.state, p.est_budget,
               p.duration_days, p.content, p.cover_image, p.views, p.created_at,
               u.username, c.name AS category_name,
               COALESCE(AVG(cm.rating), 0) AS avg_rating,
               COUNT(cm.comment_id) AS comment_count
        FROM posts p
        INNER JOIN users u ON p.user_id = u.user_id
        INNER JOIN categories c ON p.category_id = c.category_id
        LEFT JOIN comments cm ON cm.post_id = p.post_id';

if (!empty($whereClauses)) {
    $sql .= ' WHERE ' . implode(' AND ', $whereClauses);
}

$sql .= ' GROUP BY p.post_id ORDER BY ' . $orderBy;

$posts = [];
$stmt = $conn->prepare($sql);
if ($types !== '') {
    $stmt->bind_param($types, ...$params);
}
$stmt->execute();
$res = $stmt->get_result();
while ($row = $res->fetch_assoc()) {
    $posts[] = $row;
}
$stmt->close();

$hasActiveFilters = ($keyword !== '' || $categoryId > 0 || $state !== '' || $maxBudget !== null || $sort !== 'newest');

$pageTitle = 'Explore Destinations';
$pageDescription = 'Filter Malaysian travel guides and local food spots by keyword, state, category, and estimated RM budget.';
require_once __DIR__ . '/includes/header.php';
?>

<section class="page-header">
  <div class="container">
    <h1>Explore Malaysia</h1>
    <p>Filter hidden gems, street-food trails, and weekend escapes by state, category, and estimated RM budget.</p>
  </div>
</section>

<section class="section">
  <div class="container">
    <form class="filter-card" method="get" action="explore.php" role="search" aria-label="Filter destination guides">
      <div class="filter-row">
        <div class="filter-field filter-field-wide">
          <label class="form-label" for="filter_q">Keyword</label>
          <input
            type="text"
            id="filter_q"
            name="q"
            class="form-control"
            value="<?php echo e($keyword); ?>"
            placeholder="Search dish, town, island, or keyword..."
          >
        </div>

        <div class="filter-field">
          <label class="form-label" for="filter_category">Category</label>
          <select id="filter_category" name="category" class="form-control">
            <option value="">All Categories</option>
            <?php foreach ($categories as $cat): ?>
              <option value="<?php echo (int) $cat['category_id']; ?>" <?php echo $categoryId === (int) $cat['category_id'] ? 'selected' : ''; ?>>
                <?php echo e($cat['name']); ?>
              </option>
            <?php endforeach; ?>
          </select>
        </div>

        <div class="filter-field">
          <label class="form-label" for="filter_state">State</label>
          <select id="filter_state" name="state" class="form-control">
            <option value="">All States</option>
            <?php foreach ($states as $st): ?>
              <option value="<?php echo e($st); ?>" <?php echo $state === $st ? 'selected' : ''; ?>>
                <?php echo e($st); ?>
              </option>
            <?php endforeach; ?>
          </select>
        </div>

        <div class="filter-field">
          <label class="form-label" for="filter_budget">Max Budget (RM)</label>
          <input
            type="number"
            id="filter_budget"
            name="max_budget"
            class="form-control"
            value="<?php echo $maxBudget !== null ? e((string) $maxBudget) : ''; ?>"
            min="0"
            max="99999"
            step="10"
            placeholder="e.g. 200"
          >
        </div>

        <div class="filter-field">
          <label class="form-label" for="filter_sort">Sort By</label>
          <select id="filter_sort" name="sort" class="form-control">
            <option value="newest" <?php echo $sort === 'newest' ? 'selected' : ''; ?>>Newest First</option>
            <option value="most_viewed" <?php echo $sort === 'most_viewed' ? 'selected' : ''; ?>>Most Viewed</option>
            <option value="highest_rated" <?php echo $sort === 'highest_rated' ? 'selected' : ''; ?>>Highest Rated</option>
          </select>
        </div>

        <div class="filter-actions">
          <button type="submit" class="btn btn-primary">Apply Filters</button>
          <?php if ($hasActiveFilters): ?>
            <a class="btn btn-ghost" href="explore.php">Reset Filters</a>
          <?php endif; ?>
        </div>
      </div>
    </form>

    <div class="results-bar">
      <p>
        Showing <strong><?php echo count($posts); ?></strong>
        <?php echo count($posts) === 1 ? 'destination guide' : 'destination guides'; ?>
        <?php if ($state !== ''): ?>
          in <strong><?php echo e($state); ?></strong>
        <?php endif; ?>
        <?php if ($maxBudget !== null): ?>
          under <strong><?php echo e(format_rm($maxBudget)); ?></strong>
        <?php endif; ?>
        <?php if ($keyword !== ''): ?>
          matching <strong>"<?php echo e($keyword); ?>"</strong>
        <?php endif; ?>
      </p>
      <?php if ($hasActiveFilters): ?>
        <a href="explore.php"><strong>Clear all filters</strong></a>
      <?php endif; ?>
    </div>

    <?php if (empty($posts)): ?>
      <div class="empty-state">
        <h2>No matching destinations found</h2>
        <p>Try widening your maximum RM budget, switching states, or searching with a broader keyword.</p>
        <a class="btn btn-accent" href="explore.php">Reset Filters</a>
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
