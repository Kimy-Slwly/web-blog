<?php
declare(strict_types=1);

require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/includes/functions.php';

ensure_session();

if (is_logged_in()) {
    redirect('dashboard.php');
}

/**
 * Validate redirect target so only safe relative local PHP pages are allowed.
 */
function sanitize_next_url(string $rawNext): string
{
    $trimmed = trim($rawNext);
    if (
        $trimmed === ''
        || str_contains($trimmed, '://')
        || str_starts_with($trimmed, '//')
        || str_contains($trimmed, '..')
        || str_contains($trimmed, "\n")
        || str_contains($trimmed, "\r")
    ) {
        return 'dashboard.php';
    }

    if (!preg_match('/^[a-z0-9_-]+\.php(\?[a-z0-9_=&%-]*)?$/i', $trimmed)) {
        return 'dashboard.php';
    }

    return $trimmed;
}

$nextUrl = sanitize_next_url((string) ($_GET['next'] ?? $_POST['next'] ?? ''));
$errors = [];
$email = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf()) {
        $errors[] = 'Your login session expired. Please try submitting again.';
    } else {
        $email = strtolower(trim((string) ($_POST['email'] ?? '')));
        $password = (string) ($_POST['password'] ?? '');

        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $errors[] = 'Please enter a valid email address.';
        }

        if ($password === '') {
            $errors[] = 'Please enter your password.';
        }

        if (empty($errors)) {
            $stmt = $conn->prepare(
                'SELECT user_id, username, email, password_hash, role FROM users WHERE email = ? LIMIT 1'
            );
            $stmt->bind_param('s', $email);
            $stmt->execute();
            $user = $stmt->get_result()->fetch_assoc();
            $stmt->close();

            if ($user && password_verify($password, (string) $user['password_hash'])) {
                session_regenerate_id(true);
                $_SESSION['user_id'] = (int) $user['user_id'];
                $_SESSION['username'] = (string) $user['username'];
                $_SESSION['email'] = (string) $user['email'];
                $_SESSION['role'] = (string) $user['role'];

                set_flash('success', 'Welcome back, ' . $user['username'] . '!');
                redirect($nextUrl);
            } else {
                $errors[] = 'Invalid email address or password.';
            }
        }
    }
}

$pageTitle = 'Member Login';
$pageDescription = 'Log in to Explore More Malaysia to publish travel guides, manage your profile, and organize your Trip Planner.';
require_once __DIR__ . '/includes/header.php';
?>

<section class="page-header">
  <div class="container">
    <h1>Welcome Back</h1>
    <p>Sign in to open your Writer Studio, update your travel bio, or access your saved Malaysian trip plans.</p>
  </div>
</section>

<section class="section">
  <div class="container auth-wrap">
    <div class="form-card">
      <h2>Log In to Your Account</h2>

      <?php if (!empty($errors)): ?>
        <div class="form-errors-summary" role="alert">
          <strong>Unable to sign in:</strong>
          <ul>
            <?php foreach ($errors as $err): ?>
              <li><?php echo e($err); ?></li>
            <?php endforeach; ?>
          </ul>
        </div>
      <?php endif; ?>

      <form method="post" action="login.php" data-validate="login" novalidate>
        <?php echo csrf_field(); ?>
        <input type="hidden" name="next" value="<?php echo e($nextUrl); ?>">

        <div class="form-group">
          <label class="form-label" for="email">Email Address</label>
          <input
            type="email"
            id="email"
            name="email"
            class="form-control"
            value="<?php echo e($email); ?>"
            required
            autocomplete="email"
            placeholder="you@exploremore.my"
          >
        </div>

        <div class="form-group">
          <label class="form-label" for="password">Password</label>
          <input
            type="password"
            id="password"
            name="password"
            class="form-control"
            required
            autocomplete="current-password"
            placeholder="Enter your password"
          >
        </div>

        <button type="submit" class="btn btn-primary btn-block">Log In</button>
      </form>

      <p class="auth-switch">
        New to Explore More? <a href="register.php"><strong>Create a free account</strong></a>
      </p>
    </div>
  </div>
</section>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
