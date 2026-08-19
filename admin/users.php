<?php
/**
 * ONYX Admin - Registered Users Directory
 */
require_once __DIR__ . '/includes/auth_check.php';

$admin_page_title = 'Client Directory | ONYX Admin';
$admin_page_heading = 'Registered Client Directory';

try {
    $stmt = $pdo->query("
        SELECT u.*, COUNT(o.id) AS total_orders, COALESCE(SUM(o.total_amount), 0) AS total_spent 
        FROM users u 
        LEFT JOIN orders o ON u.id = o.user_id 
        GROUP BY u.id 
        ORDER BY u.created_at DESC
    ");
    $users = $stmt->fetchAll();
} catch (PDOException $e) {
    log_app_error("Error fetching registered users", $e);
    $users = [];
}

require_once __DIR__ . '/includes/header.php';
?>

<div class="admin-card">
    <div class="admin-card-header">
        <h3 class="admin-card-title">
            <span>👥</span> Registered Accounts (<?= count($users) ?>)
        </h3>
    </div>

    <div style="margin-bottom: 24px; max-width: 380px;">
        <input type="text" data-table-search="userTable" class="admin-form-control" placeholder="Search by name, email, phone, city, or role...">
    </div>

    <div class="table-responsive">
        <table class="admin-table" id="userTable">
            <thead>
                <tr>
                    <th>ID</th>
                    <th>Client Name</th>
                    <th>Email Address</th>
                    <th>Contact Phone</th>
                    <th>Role</th>
                    <th>Registered</th>
                    <th>Acquisitions</th>
                    <th>Total Spent</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($users)): ?>
                    <tr>
                        <td colspan="8" style="text-align: center; color: var(--adm-text-muted); padding: 40px;">No registered accounts found.</td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($users as $u): ?>
                        <tr>
                            <td><code>#<?= $u['id'] ?></code></td>
                            <td>
                                <div style="display: flex; align-items: center; gap: 10px;">
                                    <div style="width: 32px; height: 32px; border-radius: 50%; background: var(--adm-elevated); color: var(--adm-gold); display: flex; align-items: center; justify-content: center; font-weight: 700; font-size: 13px; border: 1px solid var(--adm-border);">
                                        <?= strtoupper(substr($u['full_name'], 0, 1)) ?>
                                    </div>
                                    <div>
                                        <strong style="color: var(--adm-text);"><?= htmlspecialchars($u['full_name']) ?></strong>
                                        <?php if (!empty($u['city'])): ?>
                                            <div style="font-size: 11px; color: var(--adm-text-muted);"><?= htmlspecialchars($u['city']) ?>, <?= htmlspecialchars($u['state'] ?? '') ?></div>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            </td>
                            <td>
                                <span style="font-size: 13px; color: var(--adm-text-muted);"><?= htmlspecialchars($u['email']) ?></span>
                            </td>
                            <td>
                                <span style="font-size: 13px;"><?= htmlspecialchars($u['phone'] ?? '—') ?></span>
                            </td>
                            <td>
                                <?php if ($u['role'] === 'admin'): ?>
                                    <span class="badge badge-featured" style="font-size: 11px;">Administrator</span>
                                <?php else: ?>
                                    <span class="badge badge-gold" style="font-size: 11px;">Customer</span>
                                <?php endif; ?>
                            </td>
                            <td><?= date('d M Y', strtotime($u['created_at'])) ?></td>
                            <td>
                                <strong><?= $u['total_orders'] ?> orders</strong>
                            </td>
                            <td>
                                <strong style="color: var(--adm-gold);"><?= format_price($u['total_spent']) ?></strong>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
