<?php
declare(strict_types=1);

require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/includes/functions.php';

ensure_session();

if (is_logged_in()) {
    redirect('dashboard.php');
}

$errors = [];
$username = '';
$email = '';
$bio = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf()) {
        $errors[] = 'Your form session expired. Please submit the registration form again.';
    } else {
        $username = trim((string) ($_POST['username'] ?? ''));
        $email = strtolower(trim((string) ($_POST['email'] ?? '')));
        $password = (string) ($_POST['password'] ?? '');
        $confirmPassword = (string) ($_POST['confirm_password'] ?? '');
        $bio = trim((string) ($_POST['bio'] ?? ''));

        if ($username === '' || mb_strlen($username) < 3 || mb_strlen($username) > 80) {
            $errors[] = 'Display name must be between 3 and 80 characters.';
        }

        if (!filter_var($email, FILTER_VALIDATE_EMAIL) || mb_strlen($email) > 150) {
            $errors[] = 'Please provide a valid email address.';
        }

        if (mb_strlen($password) < 8) {
            $errors[] = 'Password must be at least 8 characters long.';
        }

        if ($password !== $confirmPassword) {
            $errors[] = 'Password confirmation does not match.';
        }

        if (mb_strlen($bio) > 500) {
            $errors[] = 'Short bio must be 500 characters or fewer.';
        }

        if (empty($errors)) {
            $checkStmt = $conn->prepare('SELECT user_id FROM users WHERE email = ? LIMIT 1');
            $checkStmt->bind_param('s', $email);
            $checkStmt->execute();
            $existing = $checkStmt->get_result()->fetch_assoc();
            $checkStmt->close();

            if ($existing) {
                $errors[] = 'An account with this email address already exists. Please log in instead.';
            } else {
                $passwordHash = password_hash($password, PASSWORD_DEFAULT);
                $defaultAvatar = 'assets/images/default-avatar.svg';
                $role = 'user';

                $insertStmt = $conn->prepare(
                    'INSERT INTO users (username, email, password_hash, bio, avatar_path, role) VALUES (?, ?, ?, ?, ?, ?)'
                );
                $insertStmt->bind_param('ssssss', $username, $email, $passwordHash, $bio, $defaultAvatar, $role);
                $insertStmt->execute();
                $newUserId = (int) $conn->insert_id;
                $insertStmt->close();

                session_regenerate_id(true);
                $_SESSION['user_id'] = $newUserId;
                $_SESSION['username'] = $username;
                $_SESSION['email'] = $email;
                $_SESSION['role'] = $role;

                set_flash('success', 'Welcome to Explore More, ' . $username . '! Your account is ready.');
                redirect('dashboard.php');
            }
        }
    }
}

$pageTitle = 'Create Free Account';
$pageDescription = 'Join Explore More Malaysia to publish travelogues, rate hidden gems, and save your personal trip bucket list.';
require_once __DIR__ . '/includes/header.php';
?>

<section class="page-header">
  <div class="container">
    <h1>Join Explore More Malaysia</h1>
    <p>Share your favourite local eateries, document hidden weekend spots, and build your personal RM trip bucket list.</p>
  </div>
</section>

<section class="section">
  <div class="container auth-wrap">
    <div class="form-card">
      <h2>Create Your Account</h2>

      <?php if (!empty($errors)): ?>
        <div class="form-errors-summary" role="alert">
          <strong>Please fix the following before continuing:</strong>
          <ul>
            <?php foreach ($errors as $err): ?>
              <li><?php echo e($err); ?></li>
            <?php endforeach; ?>
          </ul>
        </div>
      <?php endif; ?>

      <form method="post" action="register.php" data-validate="register" novalidate>
        <?php echo csrf_field(); ?>

        <div class="form-group">
          <label class="form-label" for="username">Display Name</label>
          <input
            type="text"
            id="username"
            name="username"
            class="form-control"
            value="<?php echo e($username); ?>"
            required
            minlength="3"
            maxlength="80"
            autocomplete="name"
            placeholder="e.g. Farah Nabilah"
          >
        </div>

        <div class="form-group">
          <label class="form-label" for="email">Email Address</label>
          <input
            type="email"
            id="email"
            name="email"
            class="form-control"
            value="<?php echo e($email); ?>"
            required
            maxlength="150"
            autocomplete="email"
            placeholder="you@example.com"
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
            minlength="8"
            autocomplete="new-password"
            placeholder="At least 8 characters"
          >
          <span class="form-help">Use at least 8 characters combining letters and numbers.</span>
        </div>

        <div class="form-group">
          <label class="form-label" for="confirm_password">Confirm Password</label>
          <input
            type="password"
            id="confirm_password"
            name="confirm_password"
            class="form-control"
            required
            minlength="8"
            autocomplete="new-password"
            placeholder="Re-enter your password"
          >
        </div>

        <div class="form-group">
          <label class="form-label" for="bio">Short Travel Bio <span class="form-help">(optional)</span></label>
          <textarea
            id="bio"
            name="bio"
            class="form-control"
            rows="3"
            maxlength="500"
            placeholder="Tell fellow travellers what states or dishes you love exploring..."
          ><?php echo e($bio); ?></textarea>
        </div>

        <button type="submit" class="btn btn-accent btn-block">Create Free Account</button>
      </form>

      <p class="auth-switch">
        Already a member? <a href="login.php"><strong>Log in here</strong></a>
      </p>
    </div>
  </div>
</section>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
