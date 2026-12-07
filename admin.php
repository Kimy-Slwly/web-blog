<?php
declare(strict_types=1);

require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/includes/functions.php';

require_admin();

/**
 * Safely delete an uploaded cover image inside uploads/ only.
 */
function admin_remove_upload(?string $relativePath): void
{
    if (!$relativePath || !str_starts_with($relativePath, 'uploads/')) {
        return;
    }
    $fullPath = __DIR__ . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $relativePath);
    if (is_file($fullPath)) {
        @unlink($fullPath);
    }
}

$categoryErrors = [];
$editingCategory = null;
$categoryForm = [
    'category_id' => 0,
    'name' => '',
    'description' => '',
];

// Load category for editing when ?edit_category=ID is requested
if (isset($_GET['edit_category']) && ctype_digit((string) $_GET['edit_category'])) {
    $editCatId = (int) $_GET['edit_category'];
    $ecStmt = $conn->prepare(
        'SELECT category_id, name, slug, description FROM categories WHERE category_id = ? LIMIT 1'
    );
    $ecStmt->bind_param('i', $editCatId);
    $ecStmt->execute();
    $foundCat = $ecStmt->get_result()->fetch_assoc();
    $ecStmt->close();

    if ($foundCat) {
        $editingCategory = $foundCat;
        $categoryForm = [
            'category_id' => (int) $foundCat['category_id'],
            'name' => (string) $foundCat['name'],
            'description' => (string) $foundCat['description'],
        ];
    } else {
        set_flash('error', 'Category not found.');
        redirect('admin.php');
    }
}

// Handle POST admin actions (Category CRUD, Post Moderation, Comment Moderation)
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = (string) ($_POST['action'] ?? '');

    if (!verify_csrf()) {
        set_flash('error', 'Security token expired. Please submit your admin action again.');
        redirect('admin.php');
    }

    if ($action === 'create_category' || $action === 'update_category') {
        $catId = (int) ($_POST['category_id'] ?? 0);
        $name = trim((string) ($_POST['name'] ?? ''));
        $description = trim((string) ($_POST['description'] ?? ''));
        $slug = slugify($name);

        $categoryForm = [
            'category_id' => $catId,
            'name' => $name,
            'description' => $description,
        ];

        if ($action === 'update_category') {
            $checkCatStmt = $conn->prepare('SELECT category_id FROM categories WHERE category_id = ? LIMIT 1');
            $checkCatStmt->bind_param('i', $catId);
            $checkCatStmt->execute();
            $existsCat = $checkCatStmt->get_result()->fetch_assoc();
            $checkCatStmt->close();

            if (!$existsCat) {
                set_flash('error', 'Category no longer exists.');
                redirect('admin.php');
            }
            $editingCategory = $existsCat;
        }

        if ($name === '' || mb_strlen($name) < 2 || mb_strlen($name) > 80) {
            $categoryErrors[] = 'Category name must be between 2 and 80 characters.';
        }

        if ($slug === '' || mb_strlen($slug) > 90) {
            $categoryErrors[] = 'Category name must include letters or numbers to generate a valid URL slug.';
        }

        if ($description === '' || mb_strlen($description) < 10 || mb_strlen($description) > 255) {
            $categoryErrors[] = 'Description must be between 10 and 255 characters.';
        }

        if (empty($categoryErrors)) {
            $dupStmt = $conn->prepare(
                'SELECT category_id FROM categories WHERE (name = ? OR slug = ?) AND category_id <> ? LIMIT 1'
            );
            $dupStmt->bind_param('ssi', $name, $slug, $catId);
            $dupStmt->execute();
            $duplicate = $dupStmt->get_result()->fetch_assoc();
            $dupStmt->close();

            if ($duplicate) {
                $categoryErrors[] = 'A category with that name or URL slug already exists.';
            }
        }

        if (empty($categoryErrors)) {
            if ($action === 'create_category') {
                $insStmt = $conn->prepare(
                    'INSERT INTO categories (name, slug, description) VALUES (?, ?, ?)'
                );
                $insStmt->bind_param('sss', $name, $slug, $description);
                $insStmt->execute();
                $insStmt->close();

                set_flash('success', 'Created category "' . $name . '" (/' . $slug . ').');
                redirect('admin.php#categories');
            } else {
                $updStmt = $conn->prepare(
                    'UPDATE categories SET name = ?, slug = ?, description = ? WHERE category_id = ?'
                );
                $updStmt->bind_param('sssi', $name, $slug, $description, $catId);
                $updStmt->execute();
                $updStmt->close();

                set_flash('success', 'Updated category "' . $name . '".');
                redirect('admin.php#categories');
            }
        }
    } elseif ($action === 'delete_category') {
        $delCatId = (int) ($_POST['category_id'] ?? 0);

        $catInfoStmt = $conn->prepare('SELECT category_id, name FROM categories WHERE category_id = ? LIMIT 1');
        $catInfoStmt->bind_param('i', $delCatId);
        $catInfoStmt->execute();
        $catInfo = $catInfoStmt->get_result()->fetch_assoc();
        $catInfoStmt->close();

        if (!$catInfo) {
            set_flash('error', 'Category not found.');
            redirect('admin.php#categories');
        }

        // Check linked posts first because posts.category_id uses ON DELETE RESTRICT
        $countStmt = $conn->prepare('SELECT COUNT(*) AS linked_posts FROM posts WHERE category_id = ?');
        $countStmt->bind_param('i', $delCatId);
        $countStmt->execute();
        $countRow = $countStmt->get_result()->fetch_assoc();
        $countStmt->close();

        $linkedCount = (int) ($countRow['linked_posts'] ?? 0);
        if ($linkedCount > 0) {
            set_flash(
                'error',
                'Cannot delete "' . $catInfo['name'] . '" because ' . $linkedCount
                . ($linkedCount === 1 ? ' published post still uses' : ' published posts still use')
                . ' this category. Reassign or remove those posts first.'
            );
            redirect('admin.php#categories');
        }

        try {
            $delStmt = $conn->prepare('DELETE FROM categories WHERE category_id = ?');
            $delStmt->bind_param('i', $delCatId);
            $delStmt->execute();
            $delStmt->close();

            set_flash('info', 'Deleted category "' . $catInfo['name'] . '".');
        } catch (mysqli_sql_exception $e) {
            set_flash('error', 'Could not delete category because it is currently referenced by existing posts.');
        }
        redirect('admin.php#categories');
    } elseif ($action === 'delete_post') {
        $delPostId = (int) ($_POST['post_id'] ?? 0);
        $pStmt = $conn->prepare('SELECT post_id, title, cover_image FROM posts WHERE post_id = ? LIMIT 1');
        $pStmt->bind_param('i', $delPostId);
        $pStmt->execute();
        $targetPost = $pStmt->get_result()->fetch_assoc();
        $pStmt->close();

        if (!$targetPost) {
            set_flash('error', 'Post not found.');
            redirect('admin.php#posts-moderation');
        }

        $delStmt = $conn->prepare('DELETE FROM posts WHERE post_id = ?');
        $delStmt->bind_param('i', $delPostId);
        $delStmt->execute();
        $delStmt->close();

        admin_remove_upload((string) $targetPost['cover_image']);
        set_flash('info', 'Moderated and removed post "' . $targetPost['title'] . '".');
        redirect('admin.php#posts-moderation');
    } elseif ($action === 'delete_comment') {
        $delCommentId = (int) ($_POST['comment_id'] ?? 0);
        $delStmt = $conn->prepare('DELETE FROM comments WHERE comment_id = ?');
        $delStmt->bind_param('i', $delCommentId);
        $delStmt->execute();
        $affected = $delStmt->affected_rows;
        $delStmt->close();

        if ($affected > 0) {
            set_flash('info', 'Removed community comment #' . $delCommentId . '.');
        } else {
            set_flash('error', 'Comment not found.');
        }
        redirect('admin.php#comments-moderation');
    }
}

// ----------------------------------------------------------------------------
// 1. KPI Summary Metrics (4 Cards)
// ----------------------------------------------------------------------------
$postKpiStmt = $conn->prepare('SELECT COUNT(*) AS total_posts, COALESCE(SUM(views), 0) AS total_views FROM posts');
$postKpiStmt->execute();
$postKpi = $postKpiStmt->get_result()->fetch_assoc() ?: ['total_posts' => 0, 'total_views' => 0];
$postKpiStmt->close();

$userKpiStmt = $conn->prepare('SELECT COUNT(*) AS total_users FROM users');
$userKpiStmt->execute();
$userKpi = $userKpiStmt->get_result()->fetch_assoc() ?: ['total_users' => 0];
$userKpiStmt->close();

$commentKpiStmt = $conn->prepare(
    'SELECT COUNT(*) AS total_comments, COALESCE(AVG(rating), 0) AS overall_avg_rating FROM comments'
);
$commentKpiStmt->execute();
$commentKpi = $commentKpiStmt->get_result()->fetch_assoc() ?: ['total_comments' => 0, 'overall_avg_rating' => 0];
$commentKpiStmt->close();

// ----------------------------------------------------------------------------
// 2. Category List & Analytics (GROUP BY category with accurate non-multiplied sums)
// ----------------------------------------------------------------------------
$categoryAnalytics = [];
$catAnalStmt = $conn->prepare(
    'SELECT c.category_id, c.name, c.slug, c.description,
            COUNT(p.post_id) AS post_count,
            COALESCE(SUM(p.views), 0) AS total_views,
            COALESCE(AVG(p.est_budget), 0) AS avg_budget,
            COALESCE(AVG(pr.post_avg_rating), 0) AS avg_rating,
            COALESCE(SUM(pr.post_reviews), 0) AS review_count
     FROM categories c
     LEFT JOIN posts p ON p.category_id = c.category_id
     LEFT JOIN (
         SELECT post_id, AVG(rating) AS post_avg_rating, COUNT(comment_id) AS post_reviews
         FROM comments
         GROUP BY post_id
     ) pr ON pr.post_id = p.post_id
     GROUP BY c.category_id, c.name, c.slug, c.description
     ORDER BY post_count DESC, total_views DESC, c.name ASC'
);
$catAnalStmt->execute();
$catAnalRes = $catAnalStmt->get_result();
while ($row = $catAnalRes->fetch_assoc()) {
    $categoryAnalytics[] = $row;
}
$catAnalStmt->close();

// ----------------------------------------------------------------------------
// 3. Destinations by Malaysian State Analytics (GROUP BY state)
// ----------------------------------------------------------------------------
$stateAnalytics = [];
$stateAnalStmt = $conn->prepare(
    'SELECT p.state,
            COUNT(p.post_id) AS post_count,
            COALESCE(SUM(p.views), 0) AS total_views,
            COALESCE(AVG(p.est_budget), 0) AS avg_budget
     FROM posts p
     GROUP BY p.state
     ORDER BY post_count DESC, total_views DESC, p.state ASC'
);
$stateAnalStmt->execute();
$stateAnalRes = $stateAnalStmt->get_result();
while ($row = $stateAnalRes->fetch_assoc()) {
    $stateAnalytics[] = $row;
}
$stateAnalStmt->close();

// ----------------------------------------------------------------------------
// 4. All Posts for Moderation
// ----------------------------------------------------------------------------
$allPosts = [];
$postsStmt = $conn->prepare(
    'SELECT p.post_id, p.title, p.location_name, p.state, p.est_budget, p.views, p.created_at,
            u.user_id, u.username, c.name AS category_name,
            COALESCE(AVG(cm.rating), 0) AS avg_rating, COUNT(cm.comment_id) AS comment_count
     FROM posts p
     INNER JOIN users u ON p.user_id = u.user_id
     INNER JOIN categories c ON p.category_id = c.category_id
     LEFT JOIN comments cm ON cm.post_id = p.post_id
     GROUP BY p.post_id
     ORDER BY p.created_at DESC'
);
$postsStmt->execute();
$postsRes = $postsStmt->get_result();
while ($row = $postsRes->fetch_assoc()) {
    $allPosts[] = $row;
}
$postsStmt->close();

// ----------------------------------------------------------------------------
// 5. Recent Comments for Moderation
// ----------------------------------------------------------------------------
$recentComments = [];
$commentsStmt = $conn->prepare(
    'SELECT cm.comment_id, cm.post_id, cm.rating, cm.comment_text, cm.created_at,
            u.user_id, u.username, p.title AS post_title
     FROM comments cm
     INNER JOIN users u ON cm.user_id = u.user_id
     INNER JOIN posts p ON cm.post_id = p.post_id
     ORDER BY cm.created_at DESC
     LIMIT 30'
);
$commentsStmt->execute();
$commentsRes = $commentsStmt->get_result();
while ($row = $commentsRes->fetch_assoc()) {
    $recentComments[] = $row;
}
$commentsStmt->close();

$isEditCategory = $editingCategory !== null;
$pageTitle = 'Admin Analytics & Moderation';
$pageDescription = 'Administrator control panel for Explore More Malaysia: category management, SQL GROUP BY analytics, and community moderation.';
require_once __DIR__ . '/includes/header.php';
?>

<section class="page-header">
  <div class="container page-header-row">
    <div>
      <h1>Admin Analytics &amp; Moderation</h1>
      <p>Monitor Malaysian destination performance, manage Food &amp; Travel categories, and moderate community posts and reviews.</p>
    </div>
    <div class="page-header-actions">
      <a class="btn btn-accent" href="dashboard.php">Writer Studio</a>
      <a class="btn btn-ghost" href="explore.php">View Public Feed</a>
    </div>
  </div>
</section>

<section class="section">
  <div class="container">
    <!-- 4 KPI Summary Cards -->
    <div class="kpi-grid" aria-label="Platform KPI summary">
      <div class="kpi-card">
        <span class="kpi-label">Total Published Posts</span>
        <span class="kpi-value"><?php echo number_format((int) $postKpi['total_posts']); ?></span>
      </div>
      <div class="kpi-card">
        <span class="kpi-label">Registered Users</span>
        <span class="kpi-value"><?php echo number_format((int) $userKpi['total_users']); ?></span>
      </div>
      <div class="kpi-card">
        <span class="kpi-label">Total Site Views</span>
        <span class="kpi-value"><?php echo number_format((int) $postKpi['total_views']); ?></span>
      </div>
      <div class="kpi-card">
        <span class="kpi-label">Reviews &amp; Avg Rating</span>
        <span class="kpi-value">
          <?php echo (int) $commentKpi['total_comments']; ?>
          <?php if ((int) $commentKpi['total_comments'] > 0): ?>
            · <?php echo number_format((float) $commentKpi['overall_avg_rating'], 1); ?>★
          <?php endif; ?>
        </span>
      </div>
    </div>

    <!-- Category CRUD & Category Analytics -->
    <div id="categories" class="dashboard-grid">
      <div>
        <div class="section-header">
          <div>
            <span class="section-eyebrow">SQL GROUP BY Analytics</span>
            <h2>Performance by Category</h2>
          </div>
        </div>

        <div class="table-responsive">
          <table class="data-table">
            <thead>
              <tr>
                <th scope="col">Category</th>
                <th scope="col">Posts</th>
                <th scope="col">Total Views</th>
                <th scope="col">Avg Budget</th>
                <th scope="col">Avg Rating</th>
                <th scope="col">Actions</th>
              </tr>
            </thead>
            <tbody>
              <?php foreach ($categoryAnalytics as $cat): ?>
                <?php $catPosts = (int) $cat['post_count']; ?>
                <tr>
                  <td>
                    <strong><?php echo e($cat['name']); ?></strong>
                    <span class="table-sub">/<?php echo e($cat['slug']); ?></span>
                  </td>
                  <td><?php echo $catPosts; ?></td>
                  <td><?php echo number_format((int) $cat['total_views']); ?></td>
                  <td><?php echo $catPosts > 0 ? e(format_rm($cat['avg_budget'])) : '—'; ?></td>
                  <td><?php echo render_stars((float) $cat['avg_rating'], (int) $cat['review_count']); ?></td>
                  <td>
                    <div class="table-actions">
                      <a class="btn btn-outline btn-sm" href="admin.php?edit_category=<?php echo (int) $cat['category_id']; ?>#category-form">
                        Edit
                      </a>
                      <form
                        method="post"
                        action="admin.php"
                        class="inline-form"
                        data-confirm="Delete category '<?php echo e($cat['name']); ?>'?"
                      >
                        <?php echo csrf_field(); ?>
                        <input type="hidden" name="action" value="delete_category">
                        <input type="hidden" name="category_id" value="<?php echo (int) $cat['category_id']; ?>">
                        <button type="submit" class="btn btn-danger btn-sm">Delete</button>
                      </form>
                    </div>
                  </td>
                </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>
      </div>

      <!-- Category Create / Edit Form -->
      <aside id="category-form" class="form-card" aria-labelledby="catFormHeading">
        <span class="section-eyebrow"><?php echo $isEditCategory ? 'Update Taxonomy' : 'Add Taxonomy'; ?></span>
        <h2 id="catFormHeading"><?php echo $isEditCategory ? 'Edit Category' : 'Create Category'; ?></h2>

        <?php if (!empty($categoryErrors)): ?>
          <div class="form-errors-summary" role="alert">
            <strong>Please fix the following:</strong>
            <ul>
              <?php foreach ($categoryErrors as $err): ?>
                <li><?php echo e($err); ?></li>
              <?php endforeach; ?>
            </ul>
          </div>
        <?php endif; ?>

        <form method="post" action="admin.php<?php echo $isEditCategory ? '?edit_category=' . (int) $categoryForm['category_id'] : ''; ?>#categories" data-validate="category" novalidate>
          <?php echo csrf_field(); ?>
          <input type="hidden" name="action" value="<?php echo $isEditCategory ? 'update_category' : 'create_category'; ?>">
          <input type="hidden" name="category_id" value="<?php echo (int) $categoryForm['category_id']; ?>">

          <div class="form-group">
            <label class="form-label" for="cat_name">Category Name</label>
            <input
              type="text"
              id="cat_name"
              name="name"
              class="form-control"
              value="<?php echo e($categoryForm['name']); ?>"
              required
              minlength="2"
              maxlength="80"
              placeholder="e.g. Eco Trails & Waterfalls"
            >
            <span class="form-help">A URL-safe slug is generated automatically from the name.</span>
          </div>

          <div class="form-group">
            <label class="form-label" for="cat_desc">Description</label>
            <textarea
              id="cat_desc"
              name="description"
              class="form-control"
              rows="4"
              required
              minlength="10"
              maxlength="255"
              placeholder="Describe the destinations or food spots grouped under this category..."
            ><?php echo e($categoryForm['description']); ?></textarea>
          </div>

          <div class="form-actions">
            <button type="submit" class="btn btn-accent">
              <?php echo $isEditCategory ? 'Save Category' : 'Add Category'; ?>
            </button>
            <?php if ($isEditCategory): ?>
              <a class="btn btn-ghost" href="admin.php#categories">Cancel</a>
            <?php endif; ?>
          </div>
        </form>
      </aside>
    </div>

    <!-- Destinations by Malaysian State Analytics -->
    <div class="section-stack">
      <div class="section-header">
        <div>
          <span class="section-eyebrow">Regional Coverage</span>
          <h2>Destinations by Malaysian State</h2>
        </div>
      </div>

      <div class="table-responsive">
        <table class="data-table">
          <thead>
            <tr>
              <th scope="col">Malaysian State</th>
              <th scope="col">Published Posts</th>
              <th scope="col">Total Views</th>
              <th scope="col">Average Est. Budget</th>
              <th scope="col">Public Filter</th>
            </tr>
          </thead>
          <tbody>
            <?php foreach ($stateAnalytics as $st): ?>
              <tr>
                <td><strong><?php echo e($st['state']); ?></strong></td>
                <td><?php echo (int) $st['post_count']; ?></td>
                <td><?php echo number_format((int) $st['total_views']); ?></td>
                <td><?php echo e(format_rm($st['avg_budget'])); ?></td>
                <td>
                  <a class="btn btn-ghost btn-sm" href="explore.php?state=<?php echo urlencode((string) $st['state']); ?>">
                    View State Guides
                  </a>
                </td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    </div>

    <!-- Posts Moderation Table -->
    <div id="posts-moderation" class="section-stack">
      <div class="section-header">
        <div>
          <span class="section-eyebrow">Content Moderation</span>
          <h2>All Published Posts (<?php echo count($allPosts); ?>)</h2>
        </div>
      </div>

      <div class="table-responsive">
        <table class="data-table">
          <thead>
            <tr>
              <th scope="col">Article</th>
              <th scope="col">Author</th>
              <th scope="col">Category</th>
              <th scope="col">State</th>
              <th scope="col">Budget</th>
              <th scope="col">Views</th>
              <th scope="col">Rating</th>
              <th scope="col">Actions</th>
            </tr>
          </thead>
          <tbody>
            <?php foreach ($allPosts as $p): ?>
              <tr>
                <td>
                  <a href="post.php?id=<?php echo (int) $p['post_id']; ?>">
                    <strong><?php echo e($p['title']); ?></strong>
                  </a>
                  <span class="table-sub"><?php echo e($p['location_name']); ?> · <?php echo e(format_date((string) $p['created_at'])); ?></span>
                </td>
                <td>
                  <a href="author.php?id=<?php echo (int) $p['user_id']; ?>">
                    <?php echo e($p['username']); ?>
                  </a>
                </td>
                <td><span class="badge badge-soft"><?php echo e($p['category_name']); ?></span></td>
                <td><?php echo e($p['state']); ?></td>
                <td><?php echo e(format_rm($p['est_budget'])); ?></td>
                <td><?php echo number_format((int) $p['views']); ?></td>
                <td><?php echo render_stars((float) $p['avg_rating'], (int) $p['comment_count']); ?></td>
                <td>
                  <div class="table-actions">
                    <a class="btn btn-outline btn-sm" href="dashboard.php?edit=<?php echo (int) $p['post_id']; ?>">Edit</a>
                    <form
                      method="post"
                      action="admin.php"
                      class="inline-form"
                      data-confirm="Permanently delete '<?php echo e($p['title']); ?>' and its comments?"
                    >
                      <?php echo csrf_field(); ?>
                      <input type="hidden" name="action" value="delete_post">
                      <input type="hidden" name="post_id" value="<?php echo (int) $p['post_id']; ?>">
                      <button type="submit" class="btn btn-danger btn-sm">Delete</button>
                    </form>
                  </div>
                </td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    </div>

    <!-- Recent Comments Moderation Table -->
    <div id="comments-moderation" class="section-stack">
      <div class="section-header">
        <div>
          <span class="section-eyebrow">Community Moderation</span>
          <h2>Recent Reviews &amp; Comments (<?php echo count($recentComments); ?>)</h2>
        </div>
      </div>

      <?php if (empty($recentComments)): ?>
        <div class="empty-state">
          <p>No community comments to moderate right now.</p>
        </div>
      <?php else: ?>
        <div class="table-responsive">
          <table class="data-table">
            <thead>
              <tr>
                <th scope="col">Reviewer</th>
                <th scope="col">Article</th>
                <th scope="col">Rating</th>
                <th scope="col">Comment</th>
                <th scope="col">Posted</th>
                <th scope="col">Action</th>
              </tr>
            </thead>
            <tbody>
              <?php foreach ($recentComments as $cm): ?>
                <tr>
                  <td>
                    <a href="author.php?id=<?php echo (int) $cm['user_id']; ?>">
                      <strong><?php echo e($cm['username']); ?></strong>
                    </a>
                  </td>
                  <td>
                    <a href="post.php?id=<?php echo (int) $cm['post_id']; ?>#comments">
                      <?php echo e($cm['post_title']); ?>
                    </a>
                  </td>
                  <td>
                    <span class="rating-stars" aria-hidden="true"><?php echo str_repeat('★', (int) $cm['rating']); ?></span>
                    (<?php echo (int) $cm['rating']; ?>/5)
                  </td>
                  <td><?php echo e(excerpt((string) $cm['comment_text'], 110)); ?></td>
                  <td><?php echo e(format_date((string) $cm['created_at'])); ?></td>
                  <td>
                    <form
                      method="post"
                      action="admin.php"
                      class="inline-form"
                      data-confirm="Delete comment by <?php echo e($cm['username']); ?>?"
                    >
                      <?php echo csrf_field(); ?>
                      <input type="hidden" name="action" value="delete_comment">
                      <input type="hidden" name="comment_id" value="<?php echo (int) $cm['comment_id']; ?>">
                      <button type="submit" class="btn btn-danger btn-sm">Delete</button>
                    </form>
                  </td>
                </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>
      <?php endif; ?>
    </div>
  </div>
</section>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
