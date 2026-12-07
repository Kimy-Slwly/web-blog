  </main>

  <footer class="site-footer">
    <div class="container footer-grid">
      <div class="footer-brand-col">
        <a class="brand brand-light" href="index.php">
          <svg class="brand-icon" viewBox="0 0 28 28" width="28" height="28" fill="none" aria-hidden="true">
            <circle cx="14" cy="14" r="12" stroke="currentColor" stroke-width="2.2"/>
            <polygon points="14,5.5 17.5,14 14,22.5 10.5,14" fill="#D95D14"/>
            <circle cx="14" cy="14" r="2" fill="#FFFFFF"/>
          </svg>
          <span class="brand-text">Explore <strong>More</strong></span>
        </a>
        <p class="footer-tagline">
          Real Malaysian travelogues, late-night street food guides, and honest RM budgets curated by local explorers from Johor to Borneo.
        </p>
      </div>

      <div class="footer-col">
        <h2 class="footer-heading">Discover</h2>
        <ul class="footer-links">
          <li><a href="index.php">Home</a></li>
          <li><a href="explore.php">Explore Destinations</a></li>
          <li><a href="categories.php">Food &amp; Travel Categories</a></li>
          <li><a href="saved-trips.php">Trip Planner</a></li>
        </ul>
      </div>

      <div class="footer-col">
        <h2 class="footer-heading">Popular States</h2>
        <ul class="footer-links">
          <li><a href="explore.php?state=Johor">Johor</a></li>
          <li><a href="explore.php?state=Penang">Penang</a></li>
          <li><a href="explore.php?state=Melaka">Melaka</a></li>
          <li><a href="explore.php?state=Sabah">Sabah</a></li>
          <li><a href="explore.php?state=Sarawak">Sarawak</a></li>
        </ul>
      </div>

      <div class="footer-col">
        <h2 class="footer-heading">Community</h2>
        <ul class="footer-links">
          <li><a href="about.php">About Our Team</a></li>
          <li><a href="contact.php">Contact &amp; FAQ</a></li>
          <?php if (is_logged_in()): ?>
            <li><a href="dashboard.php">Writer Studio</a></li>
          <?php else: ?>
            <li><a href="register.php">Become a Contributor</a></li>
            <li><a href="login.php">Member Login</a></li>
          <?php endif; ?>
        </ul>
      </div>
    </div>

    <div class="footer-bottom">
      <div class="container footer-bottom-inner">
        <p>&copy; <?php echo date('Y'); ?> Explore More Malaysia. Built for BIT21503 Web Development.</p>
        <p class="footer-meta">Live destination weather powered by Open-Meteo.</p>
      </div>
    </div>
  </footer>

  <script src="assets/js/main.js" defer></script>
</body>
</html>
