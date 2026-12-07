<?php
declare(strict_types=1);

require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/includes/functions.php';

// Aggregate live post counts, average RM budget, and total reads per category (GROUP BY)
$categories = [];
$stmt = $conn->prepare(
    'SELECT c.category_id, c.name, c.slug, c.description,
            COUNT(p.post_id) AS post_count,
            COALESCE(AVG(p.est_budget), 0) AS avg_budget,
            COALESCE(SUM(p.views), 0) AS total_views
     FROM categories c
     LEFT JOIN posts p ON p.category_id = c.category_id
     GROUP BY c.category_id, c.name, c.slug, c.description
     ORDER BY post_count DESC, c.name ASC'
);
$stmt->execute();
$res = $stmt->get_result();
while ($row = $res->fetch_assoc()) {
    $categories[] = $row;
}
$stmt->close();

$pageTitle = 'Food & Travel Categories';
$pageDescription = 'Browse Explore More Malaysia by category — from charcoal-fired street food and hidden highland gems to islands, heritage towns, and budget weekend trips.';
require_once __DIR__ . '/includes/header.php';
?>

<section class="page-header">
  <div class="container">
    <h1>Food &amp; Travel Categories</h1>
    <p>Choose your style of Malaysian adventure — live guide counts and average estimated RM budgets updated straight from our community database.</p>
  </div>
</section>

<section class="section">
  <div class="container">
    <?php if (empty($categories)): ?>
      <div class="empty-state">
        <h2>No categories configured yet</h2>
        <p>Administrators can add travel and food categories from the Admin Panel.</p>
      </div>
    <?php else: ?>
      <div class="category-grid">
        <?php foreach ($categories as $cat): ?>
          <?php $count = (int) $cat['post_count']; ?>
          <article class="category-card reveal">
            <div>
              <span class="section-eyebrow"><?php echo $count . ($count === 1 ? ' Guide' : ' Guides'); ?></span>
              <h2><?php echo e($cat['name']); ?></h2>
              <p><?php echo e($cat['description']); ?></p>
            </div>

            <div>
              <div class="category-stats">
                <span>Avg Budget: <strong><?php echo $count > 0 ? e(format_rm($cat['avg_budget'])) : '—'; ?></strong></span>
                <span>Reads: <strong><?php echo number_format((int) $cat['total_views']); ?></strong></span>
              </div>
              <a class="btn btn-primary btn-sm" href="explore.php?category=<?php echo (int) $cat['category_id']; ?>">
                Explore <?php echo e($cat['name']); ?> &rarr;
              </a>
            </div>
          </article>
        <?php endforeach; ?>
      </div>
    <?php endif; ?>
  </div>
</section>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
