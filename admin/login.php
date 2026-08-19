<?php
/**
 * ONYX Admin - Dedicated Login Controller
 */
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/functions.php';

// If already logged in as admin, redirect to dashboard
if (is_admin()) {
    header('Location: ' . base_url('admin/index.php'));
    exit;
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = sanitize($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';

    if (empty($email) || empty($password)) {
        $error = 'Please provide both admin email and password.';
    } else {
        try {
            $stmt = $pdo->prepare("SELECT id, full_name, email, password, role FROM users WHERE email = ?");
            $stmt->execute([$email]);
            $user = $stmt->fetch();

            if ($user && password_verify($password, $user['password'])) {
                if ($user['role'] === 'admin') {
                    $_SESSION['user_id'] = $user['id'];
                    $_SESSION['user_name'] = $user['full_name'];
                    $_SESSION['user_email'] = $user['email'];
                    $_SESSION['user_role'] = 'admin';

                    set_flash('success', 'Authenticated as Master Administrator.');
                    header('Location: ' . base_url('admin/index.php'));
                    exit;
                } else {
                    $error = 'Access denied. Administrator privileges required.';
                }
            } else {
                $error = 'Invalid administrative credentials.';
            }
        } catch (PDOException $e) {
            log_app_error("Error during admin login", $e);
            $error = 'A database connection error occurred.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Portal Login | ONYX</title>
    <link href="https://fonts.googleapis.com/css2?family=Cinzel:wght@600;700&family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="<?= base_url('assets/css/admin.css') ?>">
    <link rel="icon" type="image/svg+xml" href="<?= base_url('assets/images/logo/onyx_logo.svg') ?>">
</head>
<body style="display: flex; align-items: center; justify-content: center; min-height: 100vh; background: #2B2B2B; padding: 24px;">

<div style="background: #FFFFFF; border: 1px solid var(--adm-border); border-radius: 16px; padding: 40px; max-width: 440px; width: 100%; box-shadow: 0 20px 40px rgba(0,0,0,0.25);">
    <div style="text-align: center; margin-bottom: 28px;">
        <div style="background: #2B2B2B; border-radius: 8px; padding: 8px 16px; display: inline-block; margin-bottom: 14px;">
            <img src="<?= base_url('assets/images/logo/onyx_logo.svg') ?>" alt="ONYX Logo" style="height: 32px; margin: 0 auto;">
        </div>
        <h2 style="font-family: 'Cinzel', serif; font-size: 22px; color: var(--adm-text); letter-spacing: 2px;">Atelier Portal</h2>
        <p style="font-size: 13px; color: var(--adm-text-muted); margin-top: 4px;">Enter your master administrative credentials.</p>
    </div>

    <?php if (!empty($error)): ?>
        <div style="background: rgba(239, 68, 68, 0.1); border: 1px solid var(--adm-danger); border-radius: 6px; padding: 12px 16px; margin-bottom: 20px; color: #DC2626; font-size: 13.5px; text-align: center;">
            <?= htmlspecialchars($error) ?>
        </div>
    <?php endif; ?>

    <form action="<?= base_url('admin/login.php') ?>" method="POST">
        <div class="admin-form-group">
            <label class="admin-form-label">Administrator Email</label>
            <input type="email" name="email" required class="admin-form-control" placeholder="admin@onyx.com" value="<?= htmlspecialchars($_POST['email'] ?? '') ?>">
        </div>

        <div class="admin-form-group">
            <label class="admin-form-label">Master Password</label>
            <input type="password" name="password" required class="admin-form-control" placeholder="••••••••">
        </div>

        <button type="submit" class="btn-adm btn-adm-primary" style="width: 100%; padding: 13px; justify-content: center; font-size: 14px; margin-top: 10px; font-weight: 700;">
            Authenticate Admin &rarr;
        </button>
    </form>

    <div style="background: rgba(201, 162, 39, 0.08); border: 1px solid rgba(201, 162, 39, 0.25); border-radius: 6px; padding: 12px; margin-top: 24px; font-size: 12px; color: var(--adm-text-muted); text-align: center;">
        <strong>Default Admin:</strong> <code>admin@onyx.com</code> / <code>admin123</code>
    </div>

    <div style="text-align: center; margin-top: 20px;">
        <a href="<?= base_url('index.php') ?>" style="font-size: 13px; color: var(--adm-text-muted);">
            &larr; Return to Customer Storefront
        </a>
    </div>
</div>

</body>
</html>
