<?php
/**
 * ONYX Watch Store - Customer Profile & Account Settings
 */
require_once __DIR__ . '/includes/db.php';
require_once __DIR__ . '/includes/functions.php';

require_login('profile.php');

$user_id = get_current_user_id();
$user = get_logged_user($pdo);

$profile_errors = [];
$password_errors = [];

// Handle Profile Update
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_profile'])) {
    $full_name = sanitize($_POST['full_name'] ?? '');
    $phone = sanitize($_POST['phone'] ?? '');
    $address = sanitize($_POST['address'] ?? '');
    $city = sanitize($_POST['city'] ?? '');
    $state = sanitize($_POST['state'] ?? '');
    $pincode = sanitize($_POST['pincode'] ?? '');

    if (empty($full_name)) {
        $profile_errors[] = 'Full name cannot be empty.';
    }

    if (empty($profile_errors)) {
        try {
            $stmt = $pdo->prepare("
                UPDATE users 
                SET full_name = ?, phone = ?, address = ?, city = ?, state = ?, pincode = ? 
                WHERE id = ?
            ");
            $stmt->execute([$full_name, $phone, $address, $city, $state, $pincode, $user_id]);
            set_flash('success', 'Your profile details have been successfully updated.');
            header('Location: ' . base_url('profile.php'));
            exit;
        } catch (PDOException $e) {
            log_app_error("Error updating user profile for ID $user_id", $e);
            $profile_errors[] = 'Failed to update profile. Please try again.';
        }
    }
}

// Handle Password Change
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['change_password'])) {
    $current_password = $_POST['current_password'] ?? '';
    $new_password = $_POST['new_password'] ?? '';
    $confirm_password = $_POST['confirm_password'] ?? '';

    if (empty($current_password) || empty($new_password)) {
        $password_errors[] = 'Please fill out all password fields.';
    } elseif ($new_password !== $confirm_password) {
        $password_errors[] = 'New passwords do not match.';
    } elseif (strlen($new_password) < 6) {
        $password_errors[] = 'New password must be at least 6 characters in length.';
    } else {
        try {
            $check_stmt = $pdo->prepare("SELECT password FROM users WHERE id = ?");
            $check_stmt->execute([$user_id]);
            $hashed = $check_stmt->fetchColumn();

            if (!password_verify($current_password, $hashed)) {
                $password_errors[] = 'Current password is incorrect.';
            } else {
                $new_hash = password_hash($new_password, PASSWORD_DEFAULT);
                $up_stmt = $pdo->prepare("UPDATE users SET password = ? WHERE id = ?");
                $up_stmt->execute([$new_hash, $user_id]);

                set_flash('success', 'Your password has been updated securely.');
                header('Location: ' . base_url('profile.php'));
                exit;
            }
        } catch (PDOException $e) {
            log_app_error("Error changing password for user $user_id", $e);
            $password_errors[] = 'An error occurred. Please try again.';
        }
    }
}

$page_title = 'My Account Profile | ONYX';
require_once __DIR__ . '/includes/header.php';
?>

<!-- Header -->
<section style="background: radial-gradient(circle at 50% 30%, #151a24 0%, #0a0c10 80%); padding: 45px 0 35px; border-bottom: 1px solid var(--border-subtle); text-align: center;">
    <div class="container">
        <span class="section-subtitle">Account Management</span>
        <h1 class="section-title" style="font-size: 34px;">My Profile</h1>
        <p class="section-desc">Manage your personal credentials, contact numbers, and delivery address.</p>
    </div>
</section>

<!-- Profile Section -->
<section class="container" style="padding: 50px 24px 90px;">
    <div style="max-width: 950px; margin: 0 auto; display: grid; grid-template-columns: 1.2fr 0.8fr; gap: 36px;">
        
        <!-- Left: Profile Details Form -->
        <div style="background: var(--bg-card); border: 1px solid var(--border-card); border-radius: var(--radius-lg); padding: 32px;">
            <h3 class="brand-font" style="font-size: 20px; color: var(--gold-primary); margin-bottom: 20px; padding-bottom: 12px; border-bottom: 1px solid var(--border-card);">
                Personal &amp; Delivery Information
            </h3>

            <?php if (!empty($profile_errors)): ?>
                <div style="background: rgba(239, 68, 68, 0.12); border: 1px solid var(--danger); border-radius: var(--radius-sm); padding: 12px 16px; margin-bottom: 20px; color: #fca5a5; font-size: 13.5px;">
                    <?php foreach ($profile_errors as $err): ?>
                        <div>&bull; <?= htmlspecialchars($err) ?></div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>

            <form action="<?= base_url('profile.php') ?>" method="POST">
                <div class="form-group">
                    <label class="form-label">Email Address (Read-only)</label>
                    <input type="email" class="form-control" value="<?= htmlspecialchars($user['email']) ?>" readonly style="background: #0d1017; color: var(--text-muted); cursor: not-allowed;">
                </div>

                <div class="form-row">
                    <div class="form-group">
                        <label class="form-label">Full Name *</label>
                        <input type="text" name="full_name" required class="form-control" value="<?= htmlspecialchars($user['full_name']) ?>">
                    </div>
                    <div class="form-group">
                        <label class="form-label">Phone Number</label>
                        <input type="text" name="phone" class="form-control" placeholder="+91 98765 43210" value="<?= htmlspecialchars($user['phone'] ?? '') ?>">
                    </div>
                </div>

                <div class="form-group">
                    <label class="form-label">Delivery Street Address</label>
                    <textarea name="address" class="form-control" rows="2" placeholder="Suite, Flat, Building, Street"><?= htmlspecialchars($user['address'] ?? '') ?></textarea>
                </div>

                <div class="form-row">
                    <div class="form-group">
                        <label class="form-label">City</label>
                        <input type="text" name="city" class="form-control" placeholder="Mumbai" value="<?= htmlspecialchars($user['city'] ?? '') ?>">
                    </div>
                    <div class="form-group">
                        <label class="form-label">State</label>
                        <input type="text" name="state" class="form-control" placeholder="Maharashtra" value="<?= htmlspecialchars($user['state'] ?? '') ?>">
                    </div>
                </div>

                <div class="form-group">
                    <label class="form-label">PIN / Postal Code</label>
                    <input type="text" name="pincode" class="form-control" placeholder="400001" value="<?= htmlspecialchars($user['pincode'] ?? '') ?>">
                </div>

                <button type="submit" name="update_profile" class="btn btn-gold btn-sm">
                    Save Profile Changes
                </button>
            </form>
        </div>

        <!-- Right: Security & Summary -->
        <div style="display: flex; flex-direction: column; gap: 30px;">
            <!-- Membership Info Card -->
            <div style="background: var(--bg-card); border: 1px solid var(--border-card); border-radius: var(--radius-lg); padding: 24px;">
                <div style="display: flex; align-items: center; gap: 14px; margin-bottom: 16px;">
                    <div style="width: 50px; height: 50px; border-radius: 50%; background: var(--gold-gradient); color: #000; display: flex; align-items: center; justify-content: center; font-size: 22px; font-weight: 800;">
                        <?= strtoupper(substr($user['full_name'], 0, 1)) ?>
                    </div>
                    <div>
                        <div style="font-weight: 700; font-size: 16px; color: var(--text-primary);"><?= htmlspecialchars($user['full_name']) ?></div>
                        <div style="font-size: 12.5px; color: var(--gold-primary); text-transform: uppercase; letter-spacing: 1px;">
                            <?= $user['role'] === 'admin' ? 'Master Administrator' : 'ONYX Privé Client' ?>
                        </div>
                    </div>
                </div>

                <div style="font-size: 13px; color: var(--text-secondary); line-height: 1.6; border-top: 1px solid var(--border-card); padding-top: 14px;">
                    <div>Member Since: <strong><?= date('M Y', strtotime($user['created_at'])) ?></strong></div>
                    <div style="margin-top: 4px;">Account Status: <strong style="color: var(--success);">Active &amp; Verified</strong></div>
                </div>
            </div>

            <!-- Password Change Card -->
            <div style="background: var(--bg-card); border: 1px solid var(--border-card); border-radius: var(--radius-lg); padding: 28px;">
                <h3 class="brand-font" style="font-size: 18px; color: var(--gold-primary); margin-bottom: 18px; padding-bottom: 10px; border-bottom: 1px solid var(--border-card);">
                    Security Credentials
                </h3>

                <?php if (!empty($password_errors)): ?>
                    <div style="background: rgba(239, 68, 68, 0.12); border: 1px solid var(--danger); border-radius: var(--radius-sm); padding: 10px 14px; margin-bottom: 16px; color: #fca5a5; font-size: 13px;">
                        <?php foreach ($password_errors as $err): ?>
                            <div>&bull; <?= htmlspecialchars($err) ?></div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>

                <form action="<?= base_url('profile.php') ?>" method="POST">
                    <div class="form-group">
                        <label class="form-label">Current Password</label>
                        <input type="password" name="current_password" required class="form-control" placeholder="••••••••">
                    </div>

                    <div class="form-group">
                        <label class="form-label">New Password</label>
                        <input type="password" name="new_password" required class="form-control" placeholder="Min 6 characters">
                    </div>

                    <div class="form-group">
                        <label class="form-label">Confirm New Password</label>
                        <input type="password" name="confirm_password" required class="form-control" placeholder="Repeat new password">
                    </div>

                    <button type="submit" name="change_password" class="btn btn-secondary btn-sm btn-block">
                        Update Password
                    </button>
                </form>
            </div>
        </div>

    </div>
</section>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
