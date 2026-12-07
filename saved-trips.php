<?php
declare(strict_types=1);

require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/includes/functions.php';

require_login();

// Fetch destinations for the Quick Add dropdown (consumed by JS fetch POST to api/saved_trips.php)
$destinations = [];
$stmt = $conn->prepare(
    'SELECT post_id, title, state, est_budget FROM posts ORDER BY state ASC, title ASC'
);
$stmt->execute();
$res = $stmt->get_result();
while ($row = $res->fetch_assoc()) {
    $destinations[] = $row;
}
$stmt->close();

$pageTitle = 'My Trip Planner';
$pageDescription = 'Organize your Malaysian travel bucket list, track estimated RM budgets, and update personal trip notes live via the Explore More REST API.';
require_once __DIR__ . '/includes/header.php';
?>

<section class="page-header">
  <div class="container page-header-row">
    <div>
      <h1>My Trip Planner</h1>
      <p>Your personal Malaysian bucket list — add spots, update itinerary notes, and remove completed trips live without page reloads.</p>
    </div>
    <div class="page-header-actions">
      <a class="btn btn-accent" href="dashboard.php">Writer Studio</a>
      <a class="btn btn-ghost" href="explore.php">Browse Destinations</a>
    </div>
  </div>
</section>

<section class="section">
  <div class="container" id="savedTripsApp">
    <div class="kpi-grid-3" aria-label="Trip bucket list summary">
      <div class="kpi-card">
        <span class="kpi-label">Saved Spots</span>
        <span class="kpi-value" id="tripCountStat">0</span>
      </div>
      <div class="kpi-card">
        <span class="kpi-label">Combined Est. Budget</span>
        <span class="kpi-value" id="tripBudgetStat">RM 0</span>
      </div>
      <div class="kpi-card">
        <span class="kpi-label">Total Planned Days</span>
        <span class="kpi-value" id="tripDaysStat">0 days</span>
      </div>
    </div>

    <div class="api-status-wrap">
      <div id="tripApiFeedback" class="flash-banner flash-info" role="status" aria-live="polite" hidden></div>
    </div>

    <div class="form-card quick-add-card">
      <span class="section-eyebrow">Quick Add via REST API</span>
      <h2>Add a Destination to Your Bucket List</h2>
      <form id="quickAddTripForm" novalidate>
        <div class="quick-add-grid">
          <div class="form-group">
            <label class="form-label" for="quickPostId">Malaysian Destination</label>
            <select id="quickPostId" name="post_id" class="form-control" required>
              <option value="">Select a destination...</option>
              <?php foreach ($destinations as $dest): ?>
                <option value="<?php echo (int) $dest['post_id']; ?>">
                  <?php echo e($dest['state'] . ' — ' . $dest['title'] . ' (' . format_rm($dest['est_budget']) . ')'); ?>
                </option>
              <?php endforeach; ?>
            </select>
          </div>

          <div class="form-group">
            <label class="form-label" for="quickTripNote">Personal Trip Note</label>
            <input
              type="text"
              id="quickTripNote"
              name="trip_note"
              class="form-control"
              maxlength="255"
              placeholder="e.g. Plan for semester break with coursemates — book early homestay"
            >
          </div>

          <div class="form-group">
            <button type="submit" id="quickAddTripBtn" class="btn btn-accent">Add to Trip Plan</button>
          </div>
        </div>
      </form>
    </div>

    <div class="section-header">
      <div>
        <span class="section-eyebrow">Saved Bucket List</span>
        <h2>Your Saved Malaysian Stops</h2>
      </div>
    </div>

    <div id="savedTripsList" aria-live="polite">
      <div class="empty-state">
        <p>Loading your saved trips...</p>
      </div>
    </div>
  </div>
</section>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
