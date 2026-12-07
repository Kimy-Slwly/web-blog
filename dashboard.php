<?php
declare(strict_types=1);

require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/includes/functions.php';

require_login();

$userId = (int) current_user_id();
$states = malaysian_states();

/**
 * Default Malaysian state coordinates used when a writer leaves lat/lng blank.
 * Ensures Open-Meteo live weather works reliably on every published post.
 *
 * @return array{0: float, 1: float}
 */
function default_state_coordinates(string $state): array
{
    $coords = [
        'Johor' => [1.854800, 102.932500],
        'Kedah' => [6.124800, 100.367800],
        'Kelantan' => [6.125400, 102.238100],
        'Melaka' => [2.195100, 102.248400],
        'Negeri Sembilan' => [2.725800, 101.942400],
        'Pahang' => [3.807700, 103.326000],
        'Penang' => [5.414100, 100.328800],
        'Perak' => [4.597500, 101.090100],
        'Perlis' => [6.444900, 100.204800],
        'Sabah' => [5.980400, 116.073500],
        'Sarawak' => [1.553300, 110.359200],
        'Selangor' => [3.073800, 101.518300],
        'Terengganu' => [5.311700, 103.132400],
        'Kuala Lumpur' => [3.139000, 101.686900],
        'Labuan' => [5.283100, 115.230800],
        'Putrajaya' => [2.926400, 101.696400],
    ];

    return $coords[$state] ?? [3.139000, 101.686900];
}

/**
 * Safely delete an old user-uploaded file inside uploads/ only.
 */
function remove_old_upload(?string $relativePath): void
{
    if (!$relativePath || !str_starts_with($relativePath, 'uploads/')) {
        return;
    }
    $fullPath = __DIR__ . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $relativePath);
    if (is_file($fullPath)) {
        @unlink($fullPath);
    }
}

// Fetch categories for Post Editor dropdown
$categories = [];
$catStmt = $conn->prepare('SELECT category_id, name FROM categories ORDER BY name ASC');
$catStmt->execute();
$catRes = $catStmt->get_result();
while ($row = $catRes->fetch_assoc()) {
    $categories[] = $row;
}
$catStmt->close();
$validCategoryIds = array_map(static fn(array $c): int => (int) $c['category_id'], $categories);

// Fetch logged-in user profile
$userStmt = $conn->prepare(
    'SELECT user_id, username, email, bio, avatar_path, role, created_at FROM users WHERE user_id = ? LIMIT 1'
);
$userStmt->bind_param('i', $userId);
$userStmt->execute();
$profile = $userStmt->get_result()->fetch_assoc();
$userStmt->close();

if (!$profile) {
    redirect('logout.php');
}

$postErrors = [];
$profileErrors = [];
$editingPost = null;

// Default post editor form values
$postForm = [
    'post_id' => 0,
    'title' => '',
    'location_name' => '',
    'state' => 'Johor',
    'category_id' => $categories[0]['category_id'] ?? 0,
    'est_budget' => '120',
    'duration_days' => '2',
    'latitude' => '',
    'longitude' => '',
    'content' => '',
    'cover_image' => '',
];

// Load post if ?edit=ID is requested
if (isset($_GET['edit']) && ctype_digit((string) $_GET['edit'])) {
    $editId = (int) $_GET['edit'];
    $editStmt = $conn->prepare(
        'SELECT post_id, user_id, category_id, title, location_name, state, latitude, longitude, est_budget, duration_days, content, cover_image
         FROM posts WHERE post_id = ? LIMIT 1'
    );
    $editStmt->bind_param('i', $editId);
    $editStmt->execute();
    $found = $editStmt->get_result()->fetch_assoc();
    $editStmt->close();

    if ($found && ((int) $found['user_id'] === $userId || is_admin())) {
        $editingPost = $found;
        $postForm = [
            'post_id' => (int) $found['post_id'],
            'title' => (string) $found['title'],
            'location_name' => (string) $found['location_name'],
            'state' => (string) $found['state'],
            'category_id' => (int) $found['category_id'],
            'est_budget' => (string) $found['est_budget'],
            'duration_days' => (string) $found['duration_days'],
            'latitude' => (string) $found['latitude'],
            'longitude' => (string) $found['longitude'],
            'content' => (string) $found['content'],
            'cover_image' => (string) $found['cover_image'],
        ];
    } else {
        set_flash('error', 'Post not found or you do not have permission to edit it.');
        redirect('dashboard.php');
    }
}

// Handle POST submissions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = (string) ($_POST['action'] ?? '');

    if (!verify_csrf()) {
        set_flash('error', 'Security token expired. Please try again.');
        redirect('dashboard.php');
    }

    if ($action === 'create_post' || $action === 'update_post') {
        $postId = (int) ($_POST['post_id'] ?? 0);
        $title = trim((string) ($_POST['title'] ?? ''));
        $locationName = trim((string) ($_POST['location_name'] ?? ''));
        $state = trim((string) ($_POST['state'] ?? ''));
        $categoryId = (int) ($_POST['category_id'] ?? 0);
        $budgetRaw = trim((string) ($_POST['est_budget'] ?? ''));
        $durationDays = (int) ($_POST['duration_days'] ?? 0);
        $latRaw = trim((string) ($_POST['latitude'] ?? ''));
        $lngRaw = trim((string) ($_POST['longitude'] ?? ''));
        $content = trim((string) ($_POST['content'] ?? ''));

        $existingCover = 'assets/images/placeholder-cover.svg';
        if ($action === 'update_post') {
            $ownStmt = $conn->prepare('SELECT post_id, user_id, cover_image FROM posts WHERE post_id = ? LIMIT 1');
            $ownStmt->bind_param('i', $postId);
            $ownStmt->execute();
            $existingPost = $ownStmt->get_result()->fetch_assoc();
            $ownStmt->close();

            if (!$existingPost || ((int) $existingPost['user_id'] !== $userId && !is_admin())) {
                set_flash('error', 'You do not have permission to modify that article.');
                redirect('dashboard.php');
            }
            $existingCover = (string) $existingPost['cover_image'];
            $editingPost = $existingPost;
        }

        // Preserve sticky input values
        $postForm = [
            'post_id' => $postId,
            'title' => $title,
            'location_name' => $locationName,
            'state' => $state,
            'category_id' => $categoryId,
            'est_budget' => $budgetRaw,
            'duration_days' => (string) $durationDays,
            'latitude' => $latRaw,
            'longitude' => $lngRaw,
            'content' => $content,
            'cover_image' => $existingCover,
        ];

        // Server-side validation
        if ($title === '' || mb_strlen($title) < 5 || mb_strlen($title) > 180) {
            $postErrors[] = 'Article title must be between 5 and 180 characters.';
        }
        if ($locationName === '' || mb_strlen($locationName) < 2 || mb_strlen($locationName) > 150) {
            $postErrors[] = 'Location name must be between 2 and 150 characters.';
        }
        if (!in_array($state, $states, true)) {
            $postErrors[] = 'Please select a valid Malaysian state.';
        }
        if (!in_array($categoryId, $validCategoryIds, true)) {
            $postErrors[] = 'Please choose a valid category.';
        }
        if ($budgetRaw === '' || !is_numeric($budgetRaw) || (float) $budgetRaw < 0 || (float) $budgetRaw > 99999.99) {
            $postErrors[] = 'Estimated budget must be a valid RM amount (0 or higher).';
        }
        if ($durationDays < 1 || $durationDays > 30) {
            $postErrors[] = 'Duration must be between 1 and 30 days.';
        }

        [$defaultLat, $defaultLng] = default_state_coordinates($state);
        $latitude = $latRaw === '' ? $defaultLat : (is_numeric($latRaw) ? (float) $latRaw : null);
        $longitude = $lngRaw === '' ? $defaultLng : (is_numeric($lngRaw) ? (float) $lngRaw : null);

        if ($latitude === null || $latitude < -90.0 || $latitude > 90.0) {
            $postErrors[] = 'Latitude must be a number between -90 and 90.';
        }
        if ($longitude === null || $longitude < -180.0 || $longitude > 180.0) {
            $postErrors[] = 'Longitude must be a number between -180 and 180.';
        }
        if (mb_strlen($content) < 40) {
            $postErrors[] = 'Article content must be at least 40 characters long.';
        }

        $uploadedCoverPath = null;
        if (empty($postErrors) && isset($_FILES['cover_image']) && $_FILES['cover_image']['error'] !== UPLOAD_ERR_NO_FILE) {
            $uploadResult = handle_image_upload($_FILES['cover_image'], 'post');
            if (!$uploadResult['ok']) {
                $postErrors[] = (string) $uploadResult['error'];
            } else {
                $uploadedCoverPath = $uploadResult['path'];
            }
        }

        if (empty($postErrors)) {
            $budget = round((float) $budgetRaw, 2);
            $finalCover = $uploadedCoverPath ?? $existingCover;

            if ($action === 'create_post') {
                $insertStmt = $conn->prepare(
                    'INSERT INTO posts (user_id, category_id, title, location_name, state, latitude, longitude, est_budget, duration_days, content, cover_image)
                     VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)'
                );
                $insertStmt->bind_param(
                    'iisssdddi' . 'ss',
                    $userId,
                    $categoryId,
                    $title,
                    $locationName,
                    $state,
                    $latitude,
                    $longitude,
                    $budget,
                    $durationDays,
                    $content,
                    $finalCover
                );
                $insertStmt->execute();
                $insertStmt->close();

                set_flash('success', 'Your travel story "' . $title . '" has been published!');
                redirect('dashboard.php');
            } else {
                $updateStmt = $conn->prepare(
                    'UPDATE posts
                     SET category_id = ?, title = ?, location_name = ?, state = ?, latitude = ?, longitude = ?, est_budget = ?, duration_days = ?, content = ?, cover_image = ?
                     WHERE post_id = ?'
                );
                $updateStmt->bind_param(
                    'isssdddissi',
                    $categoryId,
                    $title,
                    $locationName,
                    $state,
                    $latitude,
                    $longitude,
                    $budget,
                    $durationDays,
                    $content,
                    $finalCover,
                    $postId
                );
                $updateStmt->execute();
                $updateStmt->close();

                if ($uploadedCoverPath !== null && $existingCover !== $uploadedCoverPath) {
                    remove_old_upload($existingCover);
                }

                set_flash('success', 'Updated "' . $title . '" successfully.');
                redirect('dashboard.php');
            }
        }
    } elseif ($action === 'delete_post') {
        $deleteId = (int) ($_POST['post_id'] ?? 0);
        $ownStmt = $conn->prepare('SELECT post_id, user_id, title, cover_image FROM posts WHERE post_id = ? LIMIT 1');
        $ownStmt->bind_param('i', $deleteId);
        $ownStmt->execute();
        $target = $ownStmt->get_result()->fetch_assoc();
        $ownStmt->close();

        if (!$target || ((int) $target['user_id'] !== $userId && !is_admin())) {
            set_flash('error', 'Post not found or you do not have permission to delete it.');
            redirect('dashboard.php');
        }

        $delStmt = $conn->prepare('DELETE FROM posts WHERE post_id = ?');
        $delStmt->bind_param('i', $deleteId);
        $delStmt->execute();
        $delStmt->close();

        remove_old_upload((string) $target['cover_image']);
        set_flash('info', 'Deleted article "' . $target['title'] . '".');
        redirect('dashboard.php');
    } elseif ($action === 'update_profile') {
        $newUsername = trim((string) ($_POST['username'] ?? ''));
        $newBio = trim((string) ($_POST['bio'] ?? ''));

        if ($newUsername === '' || mb_strlen($newUsername) < 3 || mb_strlen($newUsername) > 80) {
            $profileErrors[] = 'Display name must be between 3 and 80 characters.';
        }
        if (mb_strlen($newBio) > 600) {
            $profileErrors[] = 'Bio must be 600 characters or fewer.';
        }

        $uploadedAvatar = null;
        if (empty($profileErrors) && isset($_FILES['avatar']) && $_FILES['avatar']['error'] !== UPLOAD_ERR_NO_FILE) {
            $uploadResult = handle_image_upload($_FILES['avatar'], 'avatar');
            if (!$uploadResult['ok']) {
                $profileErrors[] = (string) $uploadResult['error'];
            } else {
                $uploadedAvatar = $uploadResult['path'];
            }
        }

        if (empty($profileErrors)) {
            $finalAvatar = $uploadedAvatar ?? (string) $profile['avatar_path'];
            $profStmt = $conn->prepare('UPDATE users SET username = ?, bio = ?, avatar_path = ? WHERE user_id = ?');
            $profStmt->bind_param('sssi', $newUsername, $newBio, $finalAvatar, $userId);
            $profStmt->execute();
            $profStmt->close();

            if ($uploadedAvatar !== null && $profile['avatar_path'] !== $uploadedAvatar) {
                remove_old_upload((string) $profile['avatar_path']);
            }

            $_SESSION['username'] = $newUsername;
            set_flash('success', 'Your writer profile has been updated.');
            redirect('dashboard.php');
        } else {
            $profile['username'] = $newUsername;
            $profile['bio'] = $newBio;
        }
    }
}

// Compute KPI metrics for the logged-in writer
$statsStmt = $conn->prepare(
    'SELECT COUNT(*) AS total_posts, COALESCE(SUM(views), 0) AS total_views FROM posts WHERE user_id = ?'
);
$statsStmt->bind_param('i', $userId);
$statsStmt->execute();
$postStats = $statsStmt->get_result()->fetch_assoc() ?: ['total_posts' => 0, 'total_views' => 0];
$statsStmt->close();

$ratingStmt = $conn->prepare(
    'SELECT COALESCE(AVG(cm.rating), 0) AS avg_rating, COUNT(cm.comment_id) AS review_count
     FROM comments cm
     INNER JOIN posts p ON cm.post_id = p.post_id
     WHERE p.user_id = ?'
);
$ratingStmt->bind_param('i', $userId);
$ratingStmt->execute();
$ratingStats = $ratingStmt->get_result()->fetch_assoc() ?: ['avg_rating' => 0, 'review_count' => 0];
$ratingStmt->close();

$savedStmt = $conn->prepare('SELECT COUNT(*) AS saved_count FROM saved_trips WHERE user_id = ?');
$savedStmt->bind_param('i', $userId);
$savedStmt->execute();
$savedStats = $savedStmt->get_result()->fetch_assoc() ?: ['saved_count' => 0];
$savedStmt->close();

// Fetch logged-in user's articles with category + average rating
$myPosts = [];
$listStmt = $conn->prepare(
    'SELECT p.post_id, p.title, p.location_name, p.state, p.est_budget, p.duration_days,
            p.cover_image, p.views, p.created_at, c.name AS category_name,
            COALESCE(AVG(cm.rating), 0) AS avg_rating, COUNT(cm.comment_id) AS comment_count
     FROM posts p
     INNER JOIN categories c ON p.category_id = c.category_id
     LEFT JOIN comments cm ON cm.post_id = p.post_id
     WHERE p.user_id = ?
     GROUP BY p.post_id
     ORDER BY p.created_at DESC'
);
$listStmt->bind_param('i', $userId);
$listStmt->execute();
$listRes = $listStmt->get_result();
while ($row = $listRes->fetch_assoc()) {
    $myPosts[] = $row;
}
$listStmt->close();

$isEditMode = $editingPost !== null;
$pageTitle = 'Writer Studio Dashboard';
$pageDescription = 'Publish and manage your Malaysian travel stories, upload cover photos, and update your Explore More writer profile.';
require_once __DIR__ . '/includes/header.php';
?>

<section class="page-header">
  <div class="container page-header-row">
    <div>
      <h1>Writer Studio</h1>
      <p>Welcome back, <?php echo e($profile['username']); ?>. Publish new Malaysian discoveries, edit your guides, or update your contributor bio.</p>
    </div>
    <div class="page-header-actions">
      <a class="btn btn-accent" href="saved-trips.php">Open Trip Planner (<?php echo (int) $savedStats['saved_count']; ?>)</a>
      <a class="btn btn-ghost" href="author.php?id=<?php echo $userId; ?>">Public Profile</a>
    </div>
  </div>
</section>

<section class="section">
  <div class="container">
    <div class="kpi-grid" aria-label="Writer summary metrics">
      <div class="kpi-card">
        <span class="kpi-label">Published Stories</span>
        <span class="kpi-value"><?php echo (int) $postStats['total_posts']; ?></span>
      </div>
      <div class="kpi-card">
        <span class="kpi-label">Total Reads</span>
        <span class="kpi-value"><?php echo number_format((int) $postStats['total_views']); ?></span>
      </div>
      <div class="kpi-card">
        <span class="kpi-label">Average Rating</span>
        <span class="kpi-value">
          <?php echo (int) $ratingStats['review_count'] > 0 ? number_format((float) $ratingStats['avg_rating'], 1) . ' ★' : '—'; ?>
        </span>
      </div>
      <div class="kpi-card">
        <span class="kpi-label">Saved Bucket Trips</span>
        <span class="kpi-value"><?php echo (int) $savedStats['saved_count']; ?></span>
      </div>
    </div>

    <div class="dashboard-grid">
      <!-- Post Editor (Create / Update) -->
      <div class="form-card">
        <span class="section-eyebrow"><?php echo $isEditMode ? 'Editing Article' : 'New Travelogue'; ?></span>
        <h2><?php echo $isEditMode ? 'Edit Destination Story' : 'Publish a New Story'; ?></h2>

        <?php if (!empty($postErrors)): ?>
          <div class="form-errors-summary" role="alert">
            <strong>Please review your article details:</strong>
            <ul>
              <?php foreach ($postErrors as $err): ?>
                <li><?php echo e($err); ?></li>
              <?php endforeach; ?>
            </ul>
          </div>
        <?php endif; ?>

        <form method="post" action="dashboard.php<?php echo $isEditMode ? '?edit=' . (int) $postForm['post_id'] : ''; ?>" enctype="multipart/form-data" data-validate="post" novalidate>
          <?php echo csrf_field(); ?>
          <input type="hidden" name="action" value="<?php echo $isEditMode ? 'update_post' : 'create_post'; ?>">
          <input type="hidden" name="post_id" value="<?php echo (int) $postForm['post_id']; ?>">

          <div class="form-group">
            <label class="form-label" for="post_title">Article Title</label>
            <input
              type="text"
              id="post_title"
              name="title"
              class="form-control"
              value="<?php echo e($postForm['title']); ?>"
              required
              minlength="5"
              maxlength="180"
              placeholder="e.g. Muar Morning Kopitiam Trail: Otak-Otak, Mee Bandung & River Walk"
            >
          </div>

          <div class="form-grid-2">
            <div class="form-group">
              <label class="form-label" for="location_name">Specific Location / Spot</label>
              <input
                type="text"
                id="location_name"
                name="location_name"
                class="form-control"
                value="<?php echo e($postForm['location_name']); ?>"
                required
                maxlength="150"
                placeholder="e.g. Jalan Haji Abu, Muar"
              >
            </div>

            <div class="form-group">
              <label class="form-label" for="state">Malaysian State</label>
              <select id="state" name="state" class="form-control" required>
                <option value="">Choose a state...</option>
                <?php foreach ($states as $st): ?>
                  <option value="<?php echo e($st); ?>" <?php echo $postForm['state'] === $st ? 'selected' : ''; ?>>
                    <?php echo e($st); ?>
                  </option>
                <?php endforeach; ?>
              </select>
            </div>
          </div>

          <div class="form-grid-2">
            <div class="form-group">
              <label class="form-label" for="category_id">Category</label>
              <select id="category_id" name="category_id" class="form-control" required>
                <option value="">Choose a category...</option>
                <?php foreach ($categories as $cat): ?>
                  <option value="<?php echo (int) $cat['category_id']; ?>" <?php echo (int) $postForm['category_id'] === (int) $cat['category_id'] ? 'selected' : ''; ?>>
                    <?php echo e($cat['name']); ?>
                  </option>
                <?php endforeach; ?>
              </select>
            </div>

            <div class="form-group">
              <label class="form-label" for="est_budget">Estimated Budget (RM)</label>
              <input
                type="number"
                id="est_budget"
                name="est_budget"
                class="form-control"
                value="<?php echo e($postForm['est_budget']); ?>"
                min="0"
                max="99999"
                step="0.50"
                required
              >
            </div>
          </div>

          <div class="form-grid-2">
            <div class="form-group">
              <label class="form-label" for="duration_days">Trip Duration (Days)</label>
              <input
                type="number"
                id="duration_days"
                name="duration_days"
                class="form-control"
                value="<?php echo e($postForm['duration_days']); ?>"
                min="1"
                max="30"
                required
              >
            </div>

            <div class="form-group">
              <label class="form-label" for="cover_image">Cover Photo (JPG, PNG, WEBP · Max 2MB)</label>
              <?php if ($isEditMode && $postForm['cover_image'] !== ''): ?>
                <img
                  src="<?php echo e(safe_image_path($postForm['cover_image'])); ?>"
                  alt="Current cover photo"
                  class="cover-preview"
                  data-fallback="assets/images/placeholder-cover.svg"
                >
              <?php endif; ?>
              <input
                type="file"
                id="cover_image"
                name="cover_image"
                class="form-control"
                accept="image/jpeg,image/png,image/webp"
              >
              <span class="form-help">Validated via MIME inspection and saved securely to <code>uploads/</code>.</span>
            </div>
          </div>

          <div class="form-grid-2">
            <div class="form-group">
              <label class="form-label" for="latitude">Latitude <span class="form-help">(optional — for live weather)</span></label>
              <input
                type="number"
                id="latitude"
                name="latitude"
                class="form-control"
                value="<?php echo e($postForm['latitude']); ?>"
                step="0.000001"
                min="-90"
                max="90"
                placeholder="Auto-filled by state if blank"
              >
            </div>

            <div class="form-group">
              <label class="form-label" for="longitude">Longitude <span class="form-help">(optional — for live weather)</span></label>
              <input
                type="number"
                id="longitude"
                name="longitude"
                class="form-control"
                value="<?php echo e($postForm['longitude']); ?>"
                step="0.000001"
                min="-180"
                max="180"
                placeholder="Auto-filled by state if blank"
              >
            </div>
          </div>

          <div class="form-group">
            <label class="form-label" for="content">Full Travelogue &amp; Practical Tips</label>
            <textarea
              id="content"
              name="content"
              class="form-control"
              rows="8"
              required
              minlength="40"
              placeholder="Share what makes this spot special, when to go, what to order, and how to stretch your Ringgit..."
            ><?php echo e($postForm['content']); ?></textarea>
          </div>

          <div class="form-actions">
            <button type="submit" class="btn btn-accent">
              <?php echo $isEditMode ? 'Save Changes' : 'Publish Story'; ?>
            </button>
            <?php if ($isEditMode): ?>
              <a class="btn btn-ghost" href="dashboard.php">Cancel Edit</a>
            <?php endif; ?>
          </div>
        </form>
      </div>

      <!-- Profile Editor -->
      <aside class="form-card" aria-labelledby="profileHeading">
        <span class="section-eyebrow">Contributor Profile</span>
        <h2 id="profileHeading">Your Profile</h2>

        <div class="profile-summary">
          <img
            src="<?php echo e(safe_image_path((string) $profile['avatar_path'], 'assets/images/default-avatar.svg')); ?>"
            alt="<?php echo e($profile['username']); ?> avatar"
            class="avatar-lg"
            data-fallback="assets/images/default-avatar.svg"
          >
          <div>
            <h3 class="profile-meta-title"><?php echo e($profile['username']); ?></h3>
            <p class="profile-meta-sub"><?php echo e($profile['email']); ?></p>
            <span class="badge <?php echo $profile['role'] === 'admin' ? 'badge-accent' : 'badge-soft'; ?>">
              <?php echo e(ucfirst((string) $profile['role'])); ?>
            </span>
          </div>
        </div>

        <?php if (!empty($profileErrors)): ?>
          <div class="form-errors-summary" role="alert">
            <strong>Profile update errors:</strong>
            <ul>
              <?php foreach ($profileErrors as $err): ?>
                <li><?php echo e($err); ?></li>
              <?php endforeach; ?>
            </ul>
          </div>
        <?php endif; ?>

        <form method="post" action="dashboard.php" enctype="multipart/form-data" data-validate="profile" novalidate>
          <?php echo csrf_field(); ?>
          <input type="hidden" name="action" value="update_profile">

          <div class="form-group">
            <label class="form-label" for="profile_username">Display Name</label>
            <input
              type="text"
              id="profile_username"
              name="username"
              class="form-control"
              value="<?php echo e($profile['username']); ?>"
              required
              minlength="3"
              maxlength="80"
            >
          </div>

          <div class="form-group">
            <label class="form-label" for="profile_bio">Writer Bio</label>
            <textarea
              id="profile_bio"
              name="bio"
              class="form-control"
              rows="4"
              maxlength="600"
              placeholder="Tell readers about your favourite Malaysian regions and food trails..."
            ><?php echo e($profile['bio']); ?></textarea>
          </div>

          <div class="form-group">
            <label class="form-label" for="avatar">Profile Avatar (JPG, PNG, WEBP · Max 2MB)</label>
            <input
              type="file"
              id="avatar"
              name="avatar"
              class="form-control"
              accept="image/jpeg,image/png,image/webp"
            >
          </div>

          <button type="submit" class="btn btn-primary btn-block">Update Profile</button>
        </form>
      </aside>
    </div>

    <!-- User's Published Articles Table -->
    <div class="section-stack">
      <div class="section-header">
        <div>
          <span class="section-eyebrow">Your Articles</span>
          <h2>Manage Published Stories</h2>
        </div>
      </div>

      <?php if (empty($myPosts)): ?>
        <div class="empty-state">
          <h3>You haven't published any stories yet</h3>
          <p>Use the editor above to share your first Malaysian travelogue or food trail.</p>
        </div>
      <?php else: ?>
        <div class="table-responsive">
          <table class="data-table">
            <thead>
              <tr>
                <th scope="col">Story</th>
                <th scope="col">Category</th>
                <th scope="col">State</th>
                <th scope="col">Est. Budget</th>
                <th scope="col">Rating</th>
                <th scope="col">Views</th>
                <th scope="col">Published</th>
                <th scope="col">Actions</th>
              </tr>
            </thead>
            <tbody>
              <?php foreach ($myPosts as $item): ?>
                <tr>
                  <td>
                    <div class="table-title-cell">
                      <img
                        src="<?php echo e(safe_image_path((string) $item['cover_image'])); ?>"
                        alt="<?php echo e($item['title']); ?>"
                        class="table-thumb"
                        loading="lazy"
                        data-fallback="assets/images/placeholder-cover.svg"
                      >
                      <div>
                        <a href="post.php?id=<?php echo (int) $item['post_id']; ?>">
                          <strong><?php echo e($item['title']); ?></strong>
                        </a>
                        <span class="table-sub"><?php echo e($item['location_name']); ?> · <?php echo (int) $item['duration_days']; ?>D</span>
                      </div>
                    </div>
                  </td>
                  <td><span class="badge badge-soft"><?php echo e($item['category_name']); ?></span></td>
                  <td><?php echo e($item['state']); ?></td>
                  <td><?php echo e(format_rm($item['est_budget'])); ?></td>
                  <td><?php echo render_stars((float) $item['avg_rating'], (int) $item['comment_count']); ?></td>
                  <td><?php echo number_format((int) $item['views']); ?></td>
                  <td><?php echo e(format_date((string) $item['created_at'])); ?></td>
                  <td>
                    <div class="table-actions">
                      <a class="btn btn-outline btn-sm" href="dashboard.php?edit=<?php echo (int) $item['post_id']; ?>">Edit</a>
                      <form
                        method="post"
                        action="dashboard.php"
                        class="inline-form"
                        data-confirm="Delete '<?php echo e($item['title']); ?>'? This will also remove its comments and saved references."
                      >
                        <?php echo csrf_field(); ?>
                        <input type="hidden" name="action" value="delete_post">
                        <input type="hidden" name="post_id" value="<?php echo (int) $item['post_id']; ?>">
                        <button type="submit" class="btn btn-danger btn-sm">Delete</button>
                      </form>
                    </div>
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
