<?php
declare(strict_types=1);

require_once __DIR__ . '/functions.php';
ensure_session();

$pageTitle = isset($pageTitle) && $pageTitle !== ''
    ? $pageTitle . ' | Explore More Malaysia'
    : 'Explore More — Explore. Taste. Discover Malaysia.';
$pageDescription = $pageDescription
    ?? 'Discover Malaysian travelogues, hidden gems, authentic local food trails, live destination weather, and personal trip planning.';
$bodyClass = $bodyClass ?? '';
$flash = get_flash();
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <meta name="description" content="<?php echo e($pageDescription); ?>">
  <title><?php echo e($pageTitle); ?></title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:ital,wght@0,600;0,700;1,600&family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="assets/css/style.css">
</head>
<body class="<?php echo e(trim($bodyClass)); ?>">
  <a class="skip-link" href="#main-content">Skip to main content</a>

  <header class="site-header">
    <nav class="navbar container" aria-label="Main navigation">
      <a class="brand" href="index.php">
        <svg class="brand-icon" viewBox="0 0 28 28" width="28" height="28" fill="none" aria-hidden="true">
          <circle cx="14" cy="14" r="12" stroke="currentColor" stroke-width="2.2"/>
          <polygon points="14,5.5 17.5,14 14,22.5 10.5,14" fill="#D95D14"/>
          <circle cx="14" cy="14" r="2" fill="#FFFFFF"/>
        </svg>
        <span class="brand-text">Explore <strong>More</strong></span>
      </a>

      <button
        type="button"
        id="navToggle"
        class="nav-toggle"
        aria-expanded="false"
        aria-controls="primaryNav"
        aria-label="Toggle navigation menu"
      >
        <span class="nav-toggle-bar"></span>
        <span class="nav-toggle-bar"></span>
        <span class="nav-toggle-bar"></span>
      </button>

      <div id="primaryNav" class="nav-collapse">
        <ul class="nav-links">
          <li><a class="nav-link<?php echo active_nav('index.php'); ?>" href="index.php">Home</a></li>
          <li><a class="nav-link<?php echo active_nav('explore.php'); ?>" href="explore.php">Explore</a></li>
          <li><a class="nav-link<?php echo active_nav('categories.php'); ?>" href="categories.php">Categories</a></li>
          <li><a class="nav-link<?php echo active_nav('about.php'); ?>" href="about.php">About</a></li>
          <li><a class="nav-link<?php echo active_nav('contact.php'); ?>" href="contact.php">Contact</a></li>
        </ul>

        <div class="nav-actions">
          <?php if (is_logged_in()): ?>
            <a class="nav-link<?php echo active_nav('saved-trips.php'); ?>" href="saved-trips.php">Trip Planner</a>
            <a class="btn btn-primary btn-sm<?php echo active_nav('dashboard.php'); ?>" href="dashboard.php">Write Post</a>
            <?php if (is_admin()): ?>
              <a class="nav-link nav-link-admin<?php echo active_nav('admin.php'); ?>" href="admin.php">Admin</a>
            <?php endif; ?>
            <a class="btn btn-outline btn-sm" href="logout.php">Logout</a>
          <?php else: ?>
            <a class="nav-link<?php echo active_nav('login.php'); ?>" href="login.php">Login</a>
            <a class="btn btn-accent btn-sm" href="register.php">Join Free</a>
          <?php endif; ?>
        </div>
      </div>
    </nav>
  </header>

  <main id="main-content" class="site-main">
    <?php if ($flash !== null): ?>
      <div class="container flash-container">
        <div class="flash-banner flash-<?php echo e($flash['type']); ?>" role="status" aria-live="polite">
          <span class="flash-message"><?php echo e($flash['message']); ?></span>
          <button type="button" class="flash-dismiss" aria-label="Dismiss notification">&times;</button>
        </div>
      </div>
    <?php endif; ?>
