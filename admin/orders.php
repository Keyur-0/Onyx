<?php
/**
 * ONYX Admin - Orders Management
 */
require_once __DIR__ . '/includes/auth_check.php';

$admin_page_title = 'Order Management | ONYX Admin';
$admin_page_heading = 'Acquisition Orders &amp; Fulfillment';

$status_filter = sanitize($_GET['status'] ?? 'all');

try {
    if ($status_filter !== 'all' && in_array($status_filter, ['Pending', 'Processing', 'Shipped', 'Delivered', 'Cancelled'])) {
        $stmt = $pdo->prepare("
            SELECT o.*, u.full_name AS user_name, u.email AS user_email, COUNT(oi.id) AS item_count 
            FROM orders o 
            LEFT JOIN users u ON o.user_id = u.id 
            LEFT JOIN order_items oi ON o.id = oi.order_id 
            WHERE o.order_status = ? 
            GROUP BY o.id 
            ORDER BY o.created_at DESC
        ");
        $stmt->execute([$status_filter]);
    } else {
        $stmt = $pdo->query("
            SELECT o.*, u.full_name AS user_name, u.email AS user_email, COUNT(oi.id) AS item_count 
            FROM orders o 
            LEFT JOIN users u ON o.user_id = u.id 
            LEFT JOIN order_items oi ON o.id = oi.order_id 
            GROUP BY o.id 
            ORDER BY o.created_at DESC
        ");
    }
    $orders = $stmt->fetchAll();
} catch (PDOException $e) {
    log_app_error("Error fetching admin orders", $e);
    $orders = [];
}

require_once __DIR__ . '/includes/header.php';
?>

<div class="admin-card">
    <div class="admin-card-header">
        <h3 class="admin-card-title">
            <span>📦</span> Orders Register (<?= count($orders) ?>)
        </h3>
    </div>

    <!-- Filter & Search Toolbar -->
    <div style="display: flex; justify-content: space-between; align-items: center; gap: 16px; margin-bottom: 24px; flex-wrap: wrap;">
        <div style="flex: 1; max-width: 380px;">
            <input type="text" data-table-search="orderTable" class="admin-form-control" placeholder="Search by order ref, client name, email, or city...">
        </div>

        <div style="display: flex; gap: 8px; flex-wrap: wrap;">
            <a href="<?= base_url('admin/orders.php') ?>" class="btn-adm <?= ($status_filter === 'all') ? 'btn-adm-primary' : 'btn-adm-secondary' ?>">
                All (<?= count($orders) ?>)
            </a>
            <a href="<?= base_url('admin/orders.php?status=Pending') ?>" class="btn-adm <?= ($status_filter === 'Pending') ? 'btn-adm-primary' : 'btn-adm-secondary' ?>">
                Pending
            </a>
            <a href="<?= base_url('admin/orders.php?status=Processing') ?>" class="btn-adm <?= ($status_filter === 'Processing') ? 'btn-adm-primary' : 'btn-adm-secondary' ?>">
                Processing
            </a>
            <a href="<?= base_url('admin/orders.php?status=Shipped') ?>" class="btn-adm <?= ($status_filter === 'Shipped') ? 'btn-adm-primary' : 'btn-adm-secondary' ?>">
                Shipped
            </a>
            <a href="<?= base_url('admin/orders.php?status=Delivered') ?>" class="btn-adm <?= ($status_filter === 'Delivered') ? 'btn-adm-primary' : 'btn-adm-secondary' ?>">
                Delivered
            </a>
            <a href="<?= base_url('admin/orders.php?status=Cancelled') ?>" class="btn-adm <?= ($status_filter === 'Cancelled') ? 'btn-adm-primary' : 'btn-adm-secondary' ?>">
                Cancelled
            </a>
        </div>
    </div>

    <!-- Orders Table -->
    <div class="table-responsive">
        <table class="admin-table" id="orderTable">
            <thead>
                <tr>
                    <th>Order Ref</th>
                    <th>Client Information</th>
                    <th>Items</th>
                    <th>Date Placed</th>
                    <th>Payment</th>
                    <th>Status</th>
                    <th>Total</th>
                    <th>Action</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($orders)): ?>
                    <tr>
                        <td colspan="8" style="text-align: center; color: var(--adm-text-muted); padding: 40px;">No orders found under this filter.</td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($orders as $ord): ?>
                        <tr>
                            <td>
                                <strong style="font-family: var(--font-serif); color: var(--adm-gold); font-size: 14px;">
                                    <?= htmlspecialchars($ord['order_number']) ?>
                                </strong>
                            </td>
                            <td>
                                <div style="font-weight: 600; color: var(--adm-text);"><?= htmlspecialchars($ord['shipping_name']) ?></div>
                                <div style="font-size: 12px; color: var(--adm-text-muted);"><?= htmlspecialchars($ord['shipping_city']) ?>, <?= htmlspecialchars($ord['shipping_state']) ?></div>
                            </td>
                            <td><?= $ord['item_count'] ?> items</td>
                            <td><?= date('d M Y, h:i A', strtotime($ord['created_at'])) ?></td>
                            <td>
                                <span style="text-transform: uppercase; font-size: 12px; font-weight: 600;">
                                    <?= htmlspecialchars($ord['payment_method']) ?>
                                </span>
                                <div style="font-size: 11px; color: <?= $ord['payment_status'] === 'paid' ? 'var(--adm-success)' : 'var(--adm-warning)' ?>;">
                                    <?= ucfirst($ord['payment_status']) ?>
                                </div>
                            </td>
                            <td>
                                <span class="status-pill status-<?= strtolower($ord['order_status']) ?>">
                                    <?= htmlspecialchars($ord['order_status']) ?>
                                </span>
                            </td>
                            <td>
                                <strong style="color: var(--adm-gold); font-size: 14px;">
                                    <?= format_price($ord['total_amount']) ?>
                                </strong>
                            </td>
                            <td>
                                <a href="<?= base_url('admin/order-view.php?id=' . $ord['id']) ?>" class="btn-adm btn-adm-secondary">
                                    Manage &rarr;
                                </a>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
