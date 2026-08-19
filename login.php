<?php
/**
 * ONYX Watch Store - Customer Login
 */
require_once __DIR__ . '/includes/db.php';
require_once __DIR__ . '/includes/functions.php';

// Redirect if already logged in
if (is_logged_in()) {
    header('Location: ' . base_url('index.php'));
    exit;
}

$redirect = sanitize($_GET['redirect'] ?? $_POST['redirect'] ?? '');
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = sanitize($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';

    if (empty($email) || empty($password)) {
        $error = 'Please enter your email and password.';
    } else {
        try {
            // Prepared statement to fetch user by email
            $stmt = $pdo->prepare("SELECT id, full_name, email, password, role FROM users WHERE email = ?");
            $stmt->execute([$email]);
            $user = $stmt->fetch();

            if ($user && password_verify($password, $user['password'])) {
                // Set session variables
                $_SESSION['user_id'] = $user['id'];
                $_SESSION['user_name'] = $user['full_name'];
                $_SESSION['user_email'] = $user['email'];
                $_SESSION['user_role'] = $user['role'];

                // Merge guest session cart into user account
                sync_guest_cart_to_user($pdo, $user['id']);

                set_flash('success', "Welcome back, {$user['full_name']}!");

                if (!empty($redirect)) {
                    header('Location: ' . base_url($redirect));
                } else {
                    header('Location: ' . base_url('index.php'));
                }
                exit;
            } else {
                // Generic error to prevent user enumeration
                $error = 'Invalid email or password.';
            }
        } catch (PDOException $e) {
            log_app_error("Error during customer login", $e);
            $error = 'A system error occurred. Please try again.';
        }
    }
}

$page_title = 'Client Sign In | ONYX Haute Horlogerie';
require_once __DIR__ . '/includes/header.php';
?>

<section class="auth-page-section">
    <div class="auth-card">
        <div class="auth-header">
            <div style="background: #2B2B2B; border-radius: 8px; padding: 8px 16px; display: inline-block; margin-bottom: 14px;">
                <img src="<?= base_url('assets/images/logo/onyx_logo.svg') ?>" alt="ONYX Logo" style="height: 32px; margin: 0 auto;">
            </div>
            <h2 class="auth-title brand-font">Client Sign In</h2>
            <p class="auth-sub">Access your order history and private horology vault.</p>
        </div>

        <?php if (!empty($error)): ?>
            <div style="background: rgba(239, 68, 68, 0.12); border: 1px solid var(--danger); border-radius: var(--radius-sm); padding: 12px 16px; margin-bottom: 20px; color: #fca5a5; font-size: 13.5px; text-align: center;">
                <?= htmlspecialchars($error) ?>
            </div>
        <?php endif; ?>

        <form action="<?= base_url('login.php') ?>" method="POST">
            <?php if (!empty($redirect)): ?>
                <input type="hidden" name="redirect" value="<?= htmlspecialchars($redirect) ?>">
            <?php endif; ?>

            <div class="form-group">
                <label class="form-label">Email Address</label>
                <input type="email" name="email" required class="form-control" placeholder="alexander@example.com" value="<?= htmlspecialchars($_POST['email'] ?? '') ?>">
            </div>

            <div class="form-group">
                <label class="form-label">Password</label>
                <input type="password" name="password" required class="form-control" placeholder="••••••••">
            </div>

            <button type="submit" class="btn btn-gold btn-lg btn-block" style="margin-top: 10px;">
                Sign In to Account
            </button>
        </form>

        <div style="background: rgba(56, 189, 248, 0.08); border: 1px solid var(--border-subtle); border-radius: var(--radius-sm); padding: 12px; margin-top: 20px; font-size: 12px; color: var(--text-secondary); text-align: center;">
            <strong>Demo Account:</strong> <code>customer@onyx.com</code> / <code>customer123</code>
        </div>

        <div class="auth-footer">
            Don't have an account? <a href="<?= base_url('register.php' . (!empty($redirect) ? '?redirect=' . urlencode($redirect) : '')) ?>">Create one now &rarr;</a>
        </div>
    </div>
</section>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
