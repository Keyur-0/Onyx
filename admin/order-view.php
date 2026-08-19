<?php
/**
 * ONYX Admin - Order View & Status Manager
 */
require_once __DIR__ . '/includes/auth_check.php';

$order_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
$order = null;
$order_items = [];

if ($order_id > 0) {
    try {
        $stmt = $pdo->prepare("SELECT * FROM orders WHERE id = ?");
        $stmt->execute([$order_id]);
        $order = $stmt->fetch();

        if ($order) {
            $item_stmt = $pdo->prepare("SELECT * FROM order_items WHERE order_id = ?");
            $item_stmt->execute([$order_id]);
            $order_items = $item_stmt->fetchAll();
        }
    } catch (PDOException $e) {
        log_app_error("Error fetching admin order view for ID $order_id", $e);
    }
}

if (!$order) {
    set_flash('error', 'Order reference not found.');
    header('Location: ' . base_url('admin/orders.php'));
    exit;
}

// Handle Status Updates
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_order_status'])) {
    $new_status = sanitize($_POST['order_status'] ?? '');
    $new_payment_status = sanitize($_POST['payment_status'] ?? '');

    $valid_statuses = ['Pending', 'Processing', 'Shipped', 'Delivered', 'Cancelled'];
    $valid_payments = ['pending', 'paid', 'failed'];

    if (in_array($new_status, $valid_statuses) && in_array($new_payment_status, $valid_payments)) {
        try {
            $up_stmt = $pdo->prepare("
                UPDATE orders 
                SET order_status = ?, payment_status = ? 
                WHERE id = ?
            ");
            $up_stmt->execute([$new_status, $new_payment_status, $order['id']]);

            set_flash('success', "Order {$order['order_number']} status updated to {$new_status}.");
            header("Location: " . base_url("admin/order-view.php?id={$order_id}"));
            exit;
        } catch (PDOException $e) {
            log_app_error("Error updating order status", $e);
            set_flash('error', 'Failed to update order status.');
        }
    }
}

$admin_page_title = 'Manage Order ' . $order['order_number'] . ' | ONYX Admin';
$admin_page_heading = 'Manage Order: ' . $order['order_number'];

require_once __DIR__ . '/includes/header.php';
?>

<div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 24px;">
    <a href="<?= base_url('admin/orders.php') ?>" class="btn-adm btn-adm-secondary">
        &larr; Back to All Orders
    </a>
</div>

<div style="display: grid; grid-template-columns: 1.2fr 0.8fr; gap: 30px; align-items: start;">
    
    <!-- Left Column: Items & Summary -->
    <div>
        <!-- Order Items -->
        <div class="admin-card">
            <div class="admin-card-header">
                <h3 class="admin-card-title">
                    <span>⏱</span> Acquired References (<?= count($order_items) ?>)
                </h3>
            </div>

            <div class="table-responsive">
                <table class="admin-table">
                    <thead>
                        <tr>
                            <th>Item</th>
                            <th>Unit Price</th>
                            <th>Qty</th>
                            <th>Subtotal</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($order_items as $item): ?>
                            <tr>
                                <td>
                                    <div style="display: flex; align-items: center; gap: 12px;">
                                        <?php if (!empty($item['product_image'])): ?>
                                            <img src="<?= base_url('assets/images/products/' . htmlspecialchars($item['product_image'])) ?>" alt="" class="admin-table-thumb">
                                        <?php endif; ?>
                                        <strong style="color: var(--adm-text);"><?= htmlspecialchars($item['product_name']) ?></strong>
                                    </div>
                                </td>
                                <td><?= format_price($item['price']) ?></td>
                                <td><strong><?= $item['quantity'] ?></strong></td>
                                <td style="color: var(--adm-gold); font-weight: 700;">
                                    <?= format_price($item['subtotal']) ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>

            <div style="display: flex; justify-content: space-between; align-items: center; margin-top: 24px; padding-top: 16px; border-top: 1px solid var(--adm-border);">
                <span style="font-weight: 600; color: var(--adm-text-muted);">Total Order Invoiced</span>
                <span style="font-family: var(--font-serif); font-size: 22px; font-weight: 700; color: var(--adm-gold);">
                    <?= format_price($order['total_amount']) ?>
                </span>
            </div>
        </div>

        <!-- Shipping & Customer Info -->
        <div class="admin-card">
            <div class="admin-card-header">
                <h3 class="admin-card-title">
                    <span>📍</span> Shipping &amp; Client Coordinates
                </h3>
            </div>

            <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 20px; font-size: 13.5px; line-height: 1.7; color: var(--adm-text-muted);">
                <div>
                    <h4 style="color: var(--adm-gold); margin-bottom: 6px; font-size: 13px; text-transform: uppercase;">Client Information</h4>
                    <strong style="color: var(--adm-text); font-size: 15px;"><?= htmlspecialchars($order['shipping_name']) ?></strong><br>
                    Email: <?= htmlspecialchars($order['shipping_email']) ?><br>
                    Phone: <?= htmlspecialchars($order['shipping_phone']) ?>
                </div>

                <div>
                    <h4 style="color: var(--adm-gold); margin-bottom: 6px; font-size: 13px; text-transform: uppercase;">Delivery Address</h4>
                    <?= htmlspecialchars($order['shipping_address']) ?><br>
                    <?= htmlspecialchars($order['shipping_city']) ?>, <?= htmlspecialchars($order['shipping_state']) ?><br>
                    Postal Code: <strong><?= htmlspecialchars($order['shipping_pincode']) ?></strong>
                </div>
            </div>

            <?php if (!empty($order['order_notes'])): ?>
                <div style="margin-top: 18px; padding-top: 14px; border-top: 1px solid var(--adm-border); font-size: 13px;">
                    <strong style="color: var(--adm-gold);">Client Notes:</strong> <?= htmlspecialchars($order['order_notes']) ?>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <!-- Right Column: Status Controls -->
    <div>
        <div class="admin-card">
            <div class="admin-card-header">
                <h3 class="admin-card-title">
                    <span>⚙</span> Order Fulfillment Status
                </h3>
            </div>

            <form action="<?= base_url('admin/order-view.php?id=' . $order['id']) ?>" method="POST">
                <div class="admin-form-group">
                    <label class="admin-form-label">Order Fulfillment Stage</label>
                    <select name="order_status" class="admin-form-control">
                        <option value="Pending" <?= ($order['order_status'] === 'Pending') ? 'selected' : '' ?>>Pending (New Order)</option>
                        <option value="Processing" <?= ($order['order_status'] === 'Processing') ? 'selected' : '' ?>>Processing (In Workshop)</option>
                        <option value="Shipped" <?= ($order['order_status'] === 'Shipped') ? 'selected' : '' ?>>Shipped (In Insured Transit)</option>
                        <option value="Delivered" <?= ($order['order_status'] === 'Delivered') ? 'selected' : '' ?>>Delivered (Completed)</option>
                        <option value="Cancelled" <?= ($order['order_status'] === 'Cancelled') ? 'selected' : '' ?>>Cancelled</option>
                    </select>
                </div>

                <div class="admin-form-group">
                    <label class="admin-form-label">Payment Status</label>
                    <select name="payment_status" class="admin-form-control">
                        <option value="pending" <?= ($order['payment_status'] === 'pending') ? 'selected' : '' ?>>Pending Payment</option>
                        <option value="paid" <?= ($order['payment_status'] === 'paid') ? 'selected' : '' ?>>Payment Verified (Paid)</option>
                        <option value="failed" <?= ($order['payment_status'] === 'failed') ? 'selected' : '' ?>>Payment Failed</option>
                    </select>
                </div>

                <div style="background: var(--adm-elevated); border: 1px solid var(--adm-border); border-radius: 6px; padding: 14px; margin-bottom: 20px; font-size: 13px; color: var(--adm-text-muted);">
                    <div>Payment Method: <strong style="color: var(--adm-text); text-transform: uppercase;"><?= htmlspecialchars($order['payment_method']) ?></strong></div>
                    <div style="margin-top: 4px;">Placed On: <?= date('d M Y, h:i A', strtotime($order['created_at'])) ?></div>
                    <div style="margin-top: 4px;">Last Updated: <?= date('d M Y, h:i A', strtotime($order['updated_at'] ?? $order['created_at'])) ?></div>
                </div>

                <button type="submit" name="update_order_status" class="btn-adm btn-adm-primary" style="width: 100%; padding: 12px; font-size: 13.5px;">
                    Update Fulfillment Status
                </button>
            </form>
        </div>
    </div>

</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
