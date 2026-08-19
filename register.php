<?php
/**
 * ONYX Watch Store - Customer Registration
 */
require_once __DIR__ . '/includes/db.php';
require_once __DIR__ . '/includes/functions.php';

// Redirect if already logged in
if (is_logged_in()) {
    header('Location: ' . base_url('index.php'));
    exit;
}

$redirect = sanitize($_GET['redirect'] ?? $_POST['redirect'] ?? '');
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $full_name = sanitize($_POST['full_name'] ?? '');
    $email = sanitize($_POST['email'] ?? '');
    $phone = sanitize($_POST['phone'] ?? '');
    $password = $_POST['password'] ?? '';
    $confirm_password = $_POST['confirm_password'] ?? '';

    // Validation
    if (empty($full_name)) $errors[] = 'Full name is required.';
    if (empty($email) || !filter_var($email, FILTER_VALIDATE_EMAIL)) $errors[] = 'A valid email address is required.';
    if (empty($password) || strlen($password) < 6) $errors[] = 'Password must be at least 6 characters in length.';
    if ($password !== $confirm_password) $errors[] = 'Passwords do not match.';

    // Check if email already exists
    if (empty($errors)) {
        try {
            $stmt = $pdo->prepare("SELECT id FROM users WHERE email = ?");
            $stmt->execute([$email]);
            if ($stmt->fetch()) {
                $errors[] = 'An account with this email address is already registered.';
            }
        } catch (PDOException $e) {
            log_app_error("Error checking existing email during registration", $e);
            $errors[] = 'Database error. Please try again.';
        }
    }

    // Create user
    if (empty($errors)) {
        try {
            $hashed_pass = password_hash($password, PASSWORD_DEFAULT);
            $ins_stmt = $pdo->prepare("
                INSERT INTO users (full_name, email, password, phone, role) 
                VALUES (?, ?, ?, ?, 'customer')
            ");
            $ins_stmt->execute([$full_name, $email, $hashed_pass, $phone]);
            $new_user_id = $pdo->lastInsertId();

            // Auto-login newly registered user
            $_SESSION['user_id'] = $new_user_id;
            $_SESSION['user_name'] = $full_name;
            $_SESSION['user_email'] = $email;
            $_SESSION['user_role'] = 'customer';

            // Sync guest cart
            sync_guest_cart_to_user($pdo, $new_user_id);

            set_flash('success', 'Your ONYX account has been created successfully! Welcome.');
            if (!empty($redirect)) {
                header('Location: ' . base_url($redirect));
            } else {
                header('Location: ' . base_url('index.php'));
            }
            exit;

        } catch (PDOException $e) {
            log_app_error("Error creating user account", $e);
            $errors[] = 'Failed to create account. Please try again.';
        }
    }
}

$page_title = 'Create Account | ONYX Haute Horlogerie';
require_once __DIR__ . '/includes/header.php';
?>

<section class="auth-page-section">
    <div class="auth-card">
        <div class="auth-header">
            <div style="background: #2B2B2B; border-radius: 8px; padding: 8px 16px; display: inline-block; margin-bottom: 14px;">
                <img src="<?= base_url('assets/images/logo/onyx_logo.svg') ?>" alt="ONYX Logo" style="height: 32px; margin: 0 auto;">
            </div>
            <h2 class="auth-title brand-font">Join ONYX Privé</h2>
            <p class="auth-sub">Create your membership for exclusive bespoke privileges.</p>
        </div>

        <?php if (!empty($errors)): ?>
            <div style="background: rgba(239, 68, 68, 0.12); border: 1px solid var(--danger); border-radius: var(--radius-sm); padding: 12px 16px; margin-bottom: 20px; color: #fca5a5; font-size: 13.5px;">
                <?php foreach ($errors as $err): ?>
                    <div>&bull; <?= htmlspecialchars($err) ?></div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>

        <form action="<?= base_url('register.php') ?>" method="POST">
            <?php if (!empty($redirect)): ?>
                <input type="hidden" name="redirect" value="<?= htmlspecialchars($redirect) ?>">
            <?php endif; ?>

            <div class="form-group">
                <label class="form-label">Full Name *</label>
                <input type="text" name="full_name" required class="form-control" placeholder="Alexander Wright" value="<?= htmlspecialchars($_POST['full_name'] ?? '') ?>">
            </div>

            <div class="form-row">
                <div class="form-group">
                    <label class="form-label">Email Address *</label>
                    <input type="email" name="email" required class="form-control" placeholder="alexander@example.com" value="<?= htmlspecialchars($_POST['email'] ?? '') ?>">
                </div>
                <div class="form-group">
                    <label class="form-label">Phone Number</label>
                    <input type="text" name="phone" class="form-control" placeholder="+91 98765 43210" value="<?= htmlspecialchars($_POST['phone'] ?? '') ?>">
                </div>
            </div>

            <div class="form-row">
                <div class="form-group">
                    <label class="form-label">Password *</label>
                    <input type="password" name="password" required class="form-control" placeholder="Min 6 characters">
                </div>
                <div class="form-group">
                    <label class="form-label">Confirm Password *</label>
                    <input type="password" name="confirm_password" required class="form-control" placeholder="Repeat password">
                </div>
            </div>

            <button type="submit" class="btn btn-gold btn-lg btn-block" style="margin-top: 10px;">
                Register Account &rarr;
            </button>
        </form>

        <div class="auth-footer">
            Already registered? <a href="<?= base_url('login.php' . (!empty($redirect) ? '?redirect=' . urlencode($redirect) : '')) ?>">Sign in here &rarr;</a>
        </div>
    </div>
</section>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
