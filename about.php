<?php
declare(strict_types=1);

require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/includes/functions.php';

// Live platform snapshot counts via MySQLi prepared statements
$metrics = [
    'posts' => 0,
    'states' => 0,
    'categories' => 0,
    'contributors' => 0,
];

$pStmt = $conn->prepare('SELECT COUNT(*) AS c, COUNT(DISTINCT state) AS s FROM posts');
$pStmt->execute();
$pRow = $pStmt->get_result()->fetch_assoc();
$pStmt->close();
if ($pRow) {
    $metrics['posts'] = (int) $pRow['c'];
    $metrics['states'] = (int) $pRow['s'];
}

$cStmt = $conn->prepare('SELECT COUNT(*) AS c FROM categories');
$cStmt->execute();
$cRow = $cStmt->get_result()->fetch_assoc();
$cStmt->close();
if ($cRow) {
    $metrics['categories'] = (int) $cRow['c'];
}

$uStmt = $conn->prepare('SELECT COUNT(*) AS c FROM users');
$uStmt->execute();
$uRow = $uStmt->get_result()->fetch_assoc();
$uStmt->close();
if ($uRow) {
    $metrics['contributors'] = (int) $uRow['c'];
}

// 10-member BIT21503 project team showcase (ready for group member details)
$teamMembers = [
    ['initials' => 'M1', 'photo_slug' => 'hakimi', 'name' => 'Muhammad Asyraf Hakimi Bin Misran', 'role' => 'Project Lead & Architecture', 'matric' => 'CI250053'],
    ['initials' => 'M2', 'photo_slug' => 'aiman', 'name' => 'Aiman Bin Suhaimi', 'role' => 'Database & SQL Schema', 'matric' => 'CI250059'],
    ['initials' => 'M3', 'photo_slug' => 'aidil', 'name' => 'Muhammad Aidil Nasrullah Bin Anuar', 'role' => 'UI/UX & Responsive CSS', 'matric' => 'CI250033'],
    ['initials' => 'M4', 'photo_slug' => 'syafiqi', 'name' => 'Muhammad Syafiqi Bin Rozari', 'role' => 'JavaScript ES6 & DOM', 'matric' => 'CI250106'],
    ['initials' => 'M5', 'photo_slug' => 'jazlina', 'name' => 'Nurin Jazlina Binti Hafizh Abu Yala', 'role' => 'Auth & Session Security', 'matric' => 'CI250029'],
    ['initials' => 'M6', 'photo_slug' => 'izzati', 'name' => 'Izzati Hannani Binti Rasid', 'role' => 'Writer Studio & Uploads', 'matric' => 'CI250012'],
    ['initials' => 'M7', 'photo_slug' => 'aqilah', 'name' => 'Aqilah Nadhirah Binti Mohd Yusof', 'role' => 'REST API & Trip Planner', 'matric' => 'CI250047'],
    ['initials' => 'M8', 'photo_slug' => 'hakim', 'name' => 'Muhammad Harith Hakim Bin Zamani', 'role' => 'Discovery & Weather API', 'matric' => 'CI250138'],
    ['initials' => 'M9', 'photo_slug' => 'zaim', 'name' => 'Zaim Dzakwan Bin Azhar', 'role' => 'Admin Panel & Analytics', 'matric' => 'CI250110'],
    ['initials' => 'M10', 'photo_slug' => 'esmat', 'name' => 'Ahmed Esmat Yousif Elkhidir', 'role' => 'Content, QA & Documentation', 'matric' => 'BI240003'],
];

$pageTitle = 'About Explore More';
$pageDescription = 'Meet the BIT21503 Web Development team behind Explore More Malaysia and learn how we curate local food trails and budget travel guides.';
require_once __DIR__ . '/includes/header.php';
?>

<section class="page-header">
  <div class="container">
    <h1>About Explore More</h1>
    <p>An editorial Malaysian travel, hidden-gem, and food-hunting platform built to turn spontaneous weekend ideas into practical, budget-friendly trips.</p>
  </div>
</section>

<section class="section">
  <div class="container">
    <div class="kpi-grid" aria-label="Platform statistics">
      <div class="kpi-card">
        <span class="kpi-label">Published Guides</span>
        <span class="kpi-value"><?php echo $metrics['posts']; ?></span>
      </div>
      <div class="kpi-card">
        <span class="kpi-label">Malaysian States</span>
        <span class="kpi-value"><?php echo $metrics['states']; ?></span>
      </div>
      <div class="kpi-card">
        <span class="kpi-label">Curated Categories</span>
        <span class="kpi-value"><?php echo $metrics['categories']; ?></span>
      </div>
      <div class="kpi-card">
        <span class="kpi-label">Community Members</span>
        <span class="kpi-value"><?php echo $metrics['contributors']; ?></span>
      </div>
    </div>

    <div class="section-header">
      <div>
        <span class="section-eyebrow">Our Editorial Mission</span>
        <h2>Built for Real Malaysian Weekends</h2>
        <p class="section-subtitle">
          Too many travel blogs recycle the same three tourist landmarks without mentioning how much a trip actually costs in Ringgit or what the weather feels like today. Explore More was created to change that.
        </p>
      </div>
    </div>

    <div class="mission-grid">
      <article class="mission-card reveal">
        <h3>Transparent RM Budgets</h3>
        <p>
          Every story includes an upfront estimated Ringgit budget and suggested duration so university students, families, and road-trippers can filter trips that match their wallet.
        </p>
      </article>
      <article class="mission-card reveal">
        <h3>Live Destination Context</h3>
        <p>
          Structured Trip Facts cards pair local coordinates with real-time Open-Meteo temperature and wind readings so you know whether to pack sunscreen or a highland fleece.
        </p>
      </article>
      <article class="mission-card reveal">
        <h3>Interactive Trip Bucket List</h3>
        <p>
          Readers can bookmark destinations with one click, edit personal trip notes via our RESTful API, and contribute honest star ratings after visiting.
        </p>
      </article>
    </div>
  </div>
</section>

<section class="section section-warm">
  <div class="container">
    <div class="section-header">
      <div>
        <span class="section-eyebrow">BIT21503 Web Development</span>
        <h2>Meet Our 10-Member Team</h2>
        <p class="section-subtitle">
          Designed and engineered for BIT21503 Web Development Project at Universiti Tun Hussein Onn Malaysia (UTHM).
        </p>
      </div>
      <a class="btn btn-accent btn-sm" href="contact.php">Get in Touch</a>
    </div>

    <div class="team-grid">
      <?php $teamPhotoExtensions = ['jpg', 'jpeg', 'png', 'webp']; ?>
      <?php foreach ($teamMembers as $member): ?>
        <?php
        $photoPath = null;
        foreach ($teamPhotoExtensions as $ext) {
            $candidate = 'assets/images/team/' . $member['photo_slug'] . '.' . $ext;
            if (file_exists(__DIR__ . '/' . $candidate)) {
                $photoPath = $candidate;
                break;
            }
        }
        ?>
        <article class="team-card reveal">
          <?php if ($photoPath !== null): ?>
            <img
              class="team-avatar-img"
              src="<?php echo e($photoPath); ?>"
              alt="<?php echo e($member['name']); ?>"
              loading="lazy"
            >
          <?php else: ?>
            <div class="team-avatar-badge" aria-hidden="true"><?php echo e($member['initials']); ?></div>
          <?php endif; ?>
          <h3><?php echo e($member['name']); ?></h3>
          <span class="team-role"><?php echo e($member['role']); ?></span>
          <p class="team-matric"><?php echo e($member['matric']); ?></p>
        </article>
      <?php endforeach; ?>
    </div>
  </div>
</section>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
