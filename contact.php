<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/functions.php';

ensure_session();

$topics = [
    'Hidden Gem Tip',
    'Local Food Stall Recommendation',
    'Trip Itinerary Question',
    'Contributor Partnership',
    'Technical Feedback',
];

$errors = [];
$name = '';
$email = '';
$topic = $topics[0];
$subject = '';
$message = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf()) {
        $errors[] = 'Your form session expired. Please submit your message again.';
    } else {
        $name = trim((string) ($_POST['name'] ?? ''));
        $email = trim((string) ($_POST['email'] ?? ''));
        $topic = trim((string) ($_POST['topic'] ?? ''));
        $subject = trim((string) ($_POST['subject'] ?? ''));
        $message = trim((string) ($_POST['message'] ?? ''));

        if ($name === '' || mb_strlen($name) < 2 || mb_strlen($name) > 100) {
            $errors[] = 'Please enter your name (between 2 and 100 characters).';
        }

        if ($email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $errors[] = 'Please provide a valid email address so our editors can reply.';
        }

        if (!in_array($topic, $topics, true)) {
            $errors[] = 'Please choose a valid inquiry topic.';
        }

        if ($subject === '' || mb_strlen($subject) < 3 || mb_strlen($subject) > 150) {
            $errors[] = 'Subject must be between 3 and 150 characters.';
        }

        if ($message === '' || mb_strlen($message) < 15 || mb_strlen($message) > 2000) {
            $errors[] = 'Message must be between 15 and 2000 characters.';
        }

        if (empty($errors)) {
            set_flash(
                'success',
                'Terima kasih, ' . $name . '! Your ' . strtolower($topic) . ' ("' . $subject . '") has been received by the Explore More editorial desk.'
            );
            redirect('contact.php');
        }
    }
}

$faqs = [
    [
        'q' => 'How do I publish my own Malaysian travelogue or food guide?',
        'a' => 'Create a free account on the Register page, then open Writer Studio from the navigation bar. You can add a cover photo (JPG, PNG, or WEBP up to 2MB), estimated RM budget, state, and coordinates.',
    ],
    [
        'q' => 'Where does the live destination weather on each article come from?',
        'a' => 'Every destination page fetches real-time temperature and wind speed directly from the Open-Meteo Forecast API using the article\'s Malaysian latitude and longitude coordinates.',
    ],
    [
        'q' => 'How does the Trip Planner bucket list work?',
        'a' => 'Once logged in, click "Save to Trip Plan" on any destination guide or use the Quick Add bar on Trip Planner. Your list syncs live via our RESTful JSON API so you can edit notes or remove stops without reloading the page.',
    ],
    [
        'q' => 'Can I edit or delete a review I posted on a destination?',
        'a' => 'Yes. Signed-in members can edit or delete their own star ratings and comments directly below any article. Administrators can also moderate community reviews.',
    ],
    [
        'q' => 'Are the RM budget estimates updated for students and weekend road-trippers?',
        'a' => 'Our contributors share realistic per-person RM estimates covering local meals, transport, and budget stays. You can filter every guide by Maximum Budget (RM) on the Explore page.',
    ],
];

$pageTitle = 'Contact & FAQ';
$pageDescription = 'Submit a hidden Malaysian gem, recommend a local food stall, or browse frequently asked questions about Explore More.';
require_once __DIR__ . '/includes/header.php';
?>

<section class="page-header">
  <div class="container">
    <h1>Contact &amp; Hidden Gem Tips</h1>
    <p>Know a legendary kopitiam in Batu Pahat or a quiet cove in Terengganu? Send a tip to our editorial desk or check our FAQ below.</p>
  </div>
</section>

<section class="section">
  <div class="container contact-layout">
    <div class="form-card">
      <span class="section-eyebrow">Editorial Desk</span>
      <h2>Send Us a Message</h2>

      <?php if (!empty($errors)): ?>
        <div class="form-errors-summary" role="alert">
          <strong>Please review the highlighted fields:</strong>
          <ul>
            <?php foreach ($errors as $err): ?>
              <li><?php echo e($err); ?></li>
            <?php endforeach; ?>
          </ul>
        </div>
      <?php endif; ?>

      <form method="post" action="contact.php" data-validate="contact" novalidate>
        <?php echo csrf_field(); ?>

        <div class="form-grid-2">
          <div class="form-group">
            <label class="form-label" for="contact_name">Your Name</label>
            <input
              type="text"
              id="contact_name"
              name="name"
              class="form-control"
              value="<?php echo e($name); ?>"
              required
              minlength="2"
              maxlength="100"
              placeholder="e.g. Nurul Izzati"
            >
          </div>

          <div class="form-group">
            <label class="form-label" for="contact_email">Email Address</label>
            <input
              type="email"
              id="contact_email"
              name="email"
              class="form-control"
              value="<?php echo e($email); ?>"
              required
              placeholder="you@example.com"
            >
          </div>
        </div>

        <div class="form-grid-2">
          <div class="form-group">
            <label class="form-label" for="contact_topic">Inquiry Topic</label>
            <select id="contact_topic" name="topic" class="form-control" required>
              <?php foreach ($topics as $opt): ?>
                <option value="<?php echo e($opt); ?>" <?php echo $topic === $opt ? 'selected' : ''; ?>>
                  <?php echo e($opt); ?>
                </option>
              <?php endforeach; ?>
            </select>
          </div>

          <div class="form-group">
            <label class="form-label" for="contact_subject">Subject</label>
            <input
              type="text"
              id="contact_subject"
              name="subject"
              class="form-control"
              value="<?php echo e($subject); ?>"
              required
              minlength="3"
              maxlength="150"
              placeholder="e.g. Best Nasi Ambeng spot in Parit Raja"
            >
          </div>
        </div>

        <div class="form-group">
          <label class="form-label" for="contact_message">Message</label>
          <textarea
            id="contact_message"
            name="message"
            class="form-control"
            rows="6"
            required
            minlength="15"
            maxlength="2000"
            placeholder="Share the location, estimated RM cost, best time to visit, or how we can help..."
          ><?php echo e($message); ?></textarea>
        </div>

        <button type="submit" class="btn btn-accent">Send Message</button>
      </form>
    </div>

    <div>
      <div class="card">
        <span class="section-eyebrow">Editorial Base</span>
        <h2>Reach Explore More</h2>
        <p>Based in Parit Raja, Batu Pahat, Johor — covering all 13 Malaysian states and 3 Federal Territories.</p>
        <ul class="contact-info-list">
          <li><strong>Email:</strong> editorial@exploremore.my</li>
          <li><strong>Campus Hub:</strong> FSKTM, UTHM Parit Raja, 86400 Batu Pahat, Johor</li>
          <li><strong>Response Time:</strong> Within 1–2 working days</li>
        </ul>
      </div>

      <div class="section-stack">
        <span class="section-eyebrow">Quick Answers</span>
        <h2>Frequently Asked Questions</h2>
        <div class="faq-list">
          <?php foreach ($faqs as $idx => $faq): ?>
            <?php $panelId = 'faqPanel_' . ($idx + 1); ?>
            <div class="faq-item<?php echo $idx === 0 ? ' is-open' : ''; ?>">
              <button
                type="button"
                class="faq-trigger"
                aria-expanded="<?php echo $idx === 0 ? 'true' : 'false'; ?>"
                aria-controls="<?php echo e($panelId); ?>"
              >
                <?php echo e($faq['q']); ?>
              </button>
              <div id="<?php echo e($panelId); ?>" class="faq-panel">
                <p><?php echo e($faq['a']); ?></p>
              </div>
            </div>
          <?php endforeach; ?>
        </div>
      </div>
    </div>
  </div>
</section>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
