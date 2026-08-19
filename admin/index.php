<?php
/**
 * ONYX Admin - Executive Dashboard
 */
require_once __DIR__ . '/includes/auth_check.php';

$admin_page_title = 'Executive Dashboard | ONYX Admin';
$admin_page_heading = 'Executive Overview & Analytics';

// Fetch Dashboard Metrics
try {
    // 1. Total Revenue (Excluding cancelled orders)
    $rev_stmt = $pdo->query("SELECT SUM(total_amount) FROM orders WHERE order_status != 'Cancelled'");
    $total_revenue = (float)$rev_stmt->fetchColumn();

    // 2. Total Orders
    $ord_count_stmt = $pdo->query("SELECT COUNT(*) FROM orders");
    $total_orders = (int)$ord_count_stmt->fetchColumn();

    // 3. Pending Orders
    $pending_stmt = $pdo->query("SELECT COUNT(*) FROM orders WHERE order_status = 'Pending'");
    $pending_orders = (int)$pending_stmt->fetchColumn();

    // 4. Total Products
    $prod_count_stmt = $pdo->query("SELECT COUNT(*) FROM products");
    $total_products = (int)$prod_count_stmt->fetchColumn();

    // 5. Total Customers
    $user_count_stmt = $pdo->query("SELECT COUNT(*) FROM users WHERE role = 'customer'");
    $total_customers = (int)$user_count_stmt->fetchColumn();

    // 6. Low Stock Products (< 5 units)
    $low_stock_stmt = $pdo->query("
        SELECT p.*, c.name AS category_name 
        FROM products p 
        LEFT JOIN categories c ON p.category_id = c.id 
        WHERE p.stock <= 5 
        ORDER BY p.stock ASC
    ");
    $low_stock_products = $low_stock_stmt->fetchAll();

    // 7. Recent 5 Orders
    $recent_orders_stmt = $pdo->query("
        SELECT o.*, u.full_name AS user_name, u.email AS user_email 
        FROM orders o 
        LEFT JOIN users u ON o.user_id = u.id 
        ORDER BY o.created_at DESC 
        LIMIT 6
    ");
    $recent_orders = $recent_orders_stmt->fetchAll();

} catch (PDOException $e) {
    log_app_error("Error loading admin dashboard stats", $e);
    $total_revenue = 0;
    $total_orders = 0;
    $pending_orders = 0;
    $total_products = 0;
    $total_customers = 0;
    $low_stock_products = [];
    $recent_orders = [];
}

require_once __DIR__ . '/includes/header.php';
?>

<!-- KPI Metric Cards -->
<div class="kpi-grid">
    <div class="kpi-card kpi-gold">
        <div class="kpi-icon">₹</div>
        <div class="kpi-data">
            <div class="kpi-val"><?= format_price($total_revenue) ?></div>
            <div class="kpi-title">Gross Revenue</div>
        </div>
    </div>

    <div class="kpi-card kpi-info">
        <div class="kpi-icon">📦</div>
        <div class="kpi-data">
            <div class="kpi-val"><?= $total_orders ?></div>
            <div class="kpi-title">Total Acquisitions</div>
        </div>
    </div>

    <div class="kpi-card kpi-warning">
        <div class="kpi-icon">⏳</div>
        <div class="kpi-data">
            <div class="kpi-val"><?= $pending_orders ?></div>
            <div class="kpi-title">Pending Fulfillment</div>
        </div>
    </div>

    <div class="kpi-card kpi-success">
        <div class="kpi-icon">⏱</div>
        <div class="kpi-data">
            <div class="kpi-val"><?= $total_products ?></div>
            <div class="kpi-title">Active Timepieces</div>
        </div>
    </div>

    <div class="kpi-card kpi-info">
        <div class="kpi-icon">👥</div>
        <div class="kpi-data">
            <div class="kpi-val"><?= $total_customers ?></div>
            <div class="kpi-title">Registered Clients</div>
        </div>
    </div>
</div>

<!-- Quick Action Strip -->
<div style="display: flex; gap: 12px; margin-bottom: 30px; flex-wrap: wrap;">
    <a href="<?= base_url('admin/product-add.php') ?>" class="btn-adm btn-adm-primary">
        <span>+</span> Add New Timepiece
    </a>
    <a href="<?= base_url('admin/orders.php') ?>" class="btn-adm btn-adm-secondary">
        <span>📦</span> Manage All Orders
    </a>
    <a href="<?= base_url('admin/categories.php') ?>" class="btn-adm btn-adm-secondary">
        <span>📁</span> Manage Categories
    </a>
    <a href="<?= base_url('admin/users.php') ?>" class="btn-adm btn-adm-secondary">
        <span>👥</span> View Registered Clients
    </a>
</div>

<!-- Low Stock Warnings Table (if any) -->
<?php if (!empty($low_stock_products)): ?>
    <div class="admin-card" style="border-color: rgba(245, 158, 11, 0.4);">
        <div class="admin-card-header">
            <h3 class="admin-card-title" style="color: var(--adm-warning);">
                <span>⚠</span> Low Stock Atelier Alert (<?= count($low_stock_products) ?> Items)
            </h3>
            <span style="font-size: 12px; color: var(--adm-text-muted);">Stock level &le; 5 units</span>
        </div>

        <div class="table-responsive">
            <table class="admin-table">
                <thead>
                    <tr>
                        <th>Reference</th>
                        <th>Category</th>
                        <th>Price</th>
                        <th>Current Stock</th>
                        <th>Action</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($low_stock_products as $lp): ?>
                        <tr>
                            <td>
                                <div style="display: flex; align-items: center; gap: 12px;">
                                    <img src="<?= base_url('assets/images/products/' . htmlspecialchars($lp['image'])) ?>" alt="" class="admin-table-thumb">
                                    <strong style="color: var(--adm-text);"><?= htmlspecialchars($lp['name']) ?></strong>
                                </div>
                            </td>
                            <td><?= htmlspecialchars($lp['category_name']) ?></td>
                            <td><?= format_price($lp['price']) ?></td>
                            <td>
                                <span class="badge badge-lowstock" style="font-weight: 700;">
                                    <?= $lp['stock'] ?> left
                                </span>
                            </td>
                            <td>
                                <a href="<?= base_url('admin/product-edit.php?id=' . $lp['id']) ?>" class="btn-adm btn-adm-secondary">
                                    Restock &rarr;
                                </a>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
<?php endif; ?>

<!-- Recent Orders Table -->
<div class="admin-card">
    <div class="admin-card-header">
        <h3 class="admin-card-title">
            <span>📦</span> Recent Acquisitions
        </h3>
        <a href="<?= base_url('admin/orders.php') ?>" class="btn-adm btn-adm-secondary">
            View All Orders &rarr;
        </a>
    </div>

    <?php if (empty($recent_orders)): ?>
        <p style="color: var(--adm-text-muted); text-align: center; padding: 30px 0;">No customer acquisitions recorded yet.</p>
    <?php else: ?>
        <div class="table-responsive">
            <table class="admin-table">
                <thead>
                    <tr>
                        <th>Order Ref</th>
                        <th>Client</th>
                        <th>Date</th>
                        <th>Method</th>
                        <th>Status</th>
                        <th>Total</th>
                        <th>Action</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($recent_orders as $ord): ?>
                        <tr>
                            <td>
                                <strong style="font-family: var(--font-serif); color: var(--adm-gold);">
                                    <?= htmlspecialchars($ord['order_number']) ?>
                                </strong>
                            </td>
                            <td>
                                <div style="font-weight: 600;"><?= htmlspecialchars($ord['shipping_name']) ?></div>
                                <div style="font-size: 12px; color: var(--adm-text-muted);"><?= htmlspecialchars($ord['shipping_email']) ?></div>
                            </td>
                            <td><?= date('d M Y, h:i A', strtotime($ord['created_at'])) ?></td>
                            <td>
                                <span style="text-transform: uppercase; font-size: 12px; font-weight: 600;">
                                    <?= htmlspecialchars($ord['payment_method']) ?>
                                </span>
                            </td>
                            <td>
                                <span class="status-pill status-<?= strtolower($ord['order_status']) ?>">
                                    <?= htmlspecialchars($ord['order_status']) ?>
                                </span>
                            </td>
                            <td style="font-weight: 700; color: var(--adm-gold);">
                                <?= format_price($ord['total_amount']) ?>
                            </td>
                            <td>
                                <a href="<?= base_url('admin/order-view.php?id=' . $ord['id']) ?>" class="btn-adm btn-adm-secondary">
                                    Inspect &rarr;
                                </a>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
