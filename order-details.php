<?php
/**
 * ONYX Watch Store - Order Details & Tracker View
 */
require_once __DIR__ . '/includes/db.php';
require_once __DIR__ . '/includes/functions.php';

require_login('orders.php');

$order_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
$user_id = get_current_user_id();
$order = null;
$order_items = [];

if ($order_id > 0) {
    try {
        // If admin, can view any order; otherwise user must own order
        if (is_admin()) {
            $stmt = $pdo->prepare("SELECT * FROM orders WHERE id = ?");
            $stmt->execute([$order_id]);
        } else {
            $stmt = $pdo->prepare("SELECT * FROM orders WHERE id = ? AND user_id = ?");
            $stmt->execute([$order_id, $user_id]);
        }
        $order = $stmt->fetch();

        if ($order) {
            $item_stmt = $pdo->prepare("SELECT * FROM order_items WHERE order_id = ?");
            $item_stmt->execute([$order_id]);
            $order_items = $item_stmt->fetchAll();
        }
    } catch (PDOException $e) {
        log_app_error("Error fetching order details for ID $order_id", $e);
    }
}

if (!$order) {
    set_flash('error', 'Order not found or unauthorized access.');
    header('Location: ' . base_url('orders.php'));
    exit;
}

// Handle Order Cancellation by Customer (Only if Pending)
if (isset($_POST['cancel_order']) && $order['order_status'] === 'Pending') {
    try {
        $pdo->beginTransaction();

        // 1. Update order status to Cancelled
        $pdo->prepare("UPDATE orders SET order_status = 'Cancelled' WHERE id = ?")->execute([$order['id']]);

        // 2. Restore stock back to products
        $restore_stmt = $pdo->prepare("UPDATE products SET stock = stock + ? WHERE id = ?");
        foreach ($order_items as $item) {
            $restore_stmt->execute([$item['quantity'], $item['product_id']]);
        }

        $pdo->commit();
        set_flash('info', "Order {$order['order_number']} has been cancelled and stock has been restored.");
        header("Location: " . base_url("order-details.php?id={$order_id}"));
        exit;
    } catch (Exception $e) {
        $pdo->rollBack();
        log_app_error("Error cancelling order $order_id", $e);
        set_flash('error', 'Failed to cancel order. Please contact concierge support.');
    }
}

$page_title = 'Order ' . $order['order_number'] . ' | ONYX';
require_once __DIR__ . '/includes/header.php';

// Timeline step determination
$steps = ['Pending', 'Processing', 'Shipped', 'Delivered'];
$current_status = $order['order_status'];
$current_index = array_search($current_status, $steps);
if ($current_index === false) $current_index = -1; // e.g. Cancelled
?>

<!-- Header -->
<section style="background: radial-gradient(circle at 50% 30%, #151a24 0%, #0a0c10 80%); padding: 45px 0 35px; border-bottom: 1px solid var(--border-subtle); text-align: center;">
    <div class="container">
        <span class="section-subtitle">Order Reference</span>
        <h1 class="section-title" style="font-size: 32px;"><?= htmlspecialchars($order['order_number']) ?></h1>
        <p class="section-desc">Placed on <?= date('F d, Y \a\t h:i A', strtotime($order['created_at'])) ?></p>
    </div>
</section>

<!-- Content -->
<section class="container" style="padding: 50px 24px 90px;">
    <div style="max-width: 900px; margin: 0 auto;">
        
        <!-- Back Link & Action Bar -->
        <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 24px;">
            <a href="<?= base_url('orders.php') ?>" class="btn btn-secondary btn-sm">&larr; Back to Order History</a>
            <?php if ($order['order_status'] === 'Pending'): ?>
                <form action="<?= base_url('order-details.php?id=' . $order['id']) ?>" method="POST" onsubmit="return confirm('Are you sure you want to cancel this pending order?');">
                    <button type="submit" name="cancel_order" class="btn btn-danger btn-sm">Cancel Order</button>
                </form>
            <?php endif; ?>
        </div>

        <!-- Status Tracker Banner -->
        <?php if ($current_status === 'Cancelled'): ?>
            <div style="background: rgba(239, 68, 68, 0.12); border: 1px solid var(--danger); border-radius: var(--radius-lg); padding: 24px; margin-bottom: 30px; text-align: center; color: #fca5a5;">
                <h3 style="font-size: 18px; margin-bottom: 6px;">Order Cancelled</h3>
                <p style="font-size: 13.5px;">This order has been cancelled and will not be dispatched.</p>
            </div>
        <?php else: ?>
            <div style="background: var(--bg-card); border: 1px solid var(--border-card); border-radius: var(--radius-lg); padding: 30px 24px; margin-bottom: 30px;">
                <h4 style="font-size: 14px; text-transform: uppercase; letter-spacing: 1px; color: var(--gold-primary); margin-bottom: 24px; text-align: center;">
                    Shipment Timeline
                </h4>
                <div style="display: grid; grid-template-columns: repeat(4, 1fr); gap: 12px; position: relative;">
                    <?php foreach ($steps as $idx => $step_name): 
                        $is_completed = ($idx <= $current_index);
                        $is_current = ($idx === $current_index);
                    ?>
                        <div style="text-align: center;">
                            <div style="width: 38px; height: 38px; border-radius: 50%; margin: 0 auto 10px; display: flex; align-items: center; justify-content: center; font-weight: 700; font-size: 14px; 
                                background: <?= $is_completed ? 'var(--gold-primary)' : 'var(--bg-elevated)' ?>; 
                                color: <?= $is_completed ? '#000' : 'var(--text-muted)' ?>; 
                                border: 2px solid <?= $is_completed ? 'var(--gold-light)' : 'var(--border-card)' ?>;">
                                <?= $is_completed ? '✓' : ($idx + 1) ?>
                            </div>
                            <div style="font-size: 13px; font-weight: <?= $is_current ? '700' : '500' ?>; color: <?= $is_completed ? 'var(--text-primary)' : 'var(--text-muted)' ?>;">
                                <?= $step_name ?>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>
        <?php endif; ?>

        <!-- Order Items Card -->
        <div style="background: var(--bg-card); border: 1px solid var(--border-card); border-radius: var(--radius-lg); padding: 30px; margin-bottom: 30px;">
            <h3 class="brand-font" style="font-size: 18px; margin-bottom: 20px; padding-bottom: 14px; border-bottom: 1px solid var(--border-card);">
                Items in This Acquisition
            </h3>

            <div style="display: flex; flex-direction: column; gap: 16px;">
                <?php foreach ($order_items as $item): ?>
                    <div style="display: flex; align-items: center; justify-content: space-between; gap: 16px; padding-bottom: 16px; border-bottom: 1px solid rgba(255, 255, 255, 0.04);">
                        <div style="display: flex; align-items: center; gap: 16px;">
                            <?php if (!empty($item['product_image'])): ?>
                                <img src="<?= base_url('assets/images/products/' . htmlspecialchars($item['product_image'])) ?>" alt="" style="width: 60px; height: 60px; background: #0b0e14; border-radius: 6px; padding: 4px; border: 1px solid var(--border-card);">
                            <?php endif; ?>
                            <div>
                                <h4 style="font-size: 15px; margin-bottom: 4px;"><?= htmlspecialchars($item['product_name']) ?></h4>
                                <div style="font-size: 13px; color: var(--text-muted);">
                                    Unit: <?= format_price($item['price']) ?> &bull; Qty: <?= $item['quantity'] ?>
                                </div>
                            </div>
                        </div>
                        <div style="font-family: var(--font-serif); font-size: 16px; font-weight: 700; color: var(--gold-primary);">
                            <?= format_price($item['subtotal']) ?>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>

            <!-- Grand Total -->
            <div style="display: flex; justify-content: space-between; align-items: center; margin-top: 24px; padding-top: 18px; border-top: 1px solid var(--border-card);">
                <span style="font-size: 15px; font-weight: 600; color: var(--text-secondary);">Total Amount</span>
                <span style="font-family: var(--font-serif); font-size: 22px; font-weight: 700; color: var(--gold-primary);"><?= format_price($order['total_amount']) ?></span>
            </div>
        </div>

        <!-- Shipping & Payment Details Card -->
        <div style="background: var(--bg-card); border: 1px solid var(--border-card); border-radius: var(--radius-lg); padding: 30px; display: grid; grid-template-columns: 1fr 1fr; gap: 30px;">
            <div>
                <h4 style="color: var(--gold-primary); font-size: 14px; text-transform: uppercase; letter-spacing: 1px; margin-bottom: 12px;">Delivery Destination</h4>
                <div style="font-size: 14px; line-height: 1.7; color: var(--text-secondary);">
                    <strong style="color: var(--text-primary);"><?= htmlspecialchars($order['shipping_name']) ?></strong><br>
                    <?= htmlspecialchars($order['shipping_address']) ?><br>
                    <?= htmlspecialchars($order['shipping_city']) ?>, <?= htmlspecialchars($order['shipping_state']) ?> - <?= htmlspecialchars($order['shipping_pincode']) ?><br>
                    Phone: <?= htmlspecialchars($order['shipping_phone']) ?><br>
                    Email: <?= htmlspecialchars($order['shipping_email']) ?>
                </div>
            </div>

            <div>
                <h4 style="color: var(--gold-primary); font-size: 14px; text-transform: uppercase; letter-spacing: 1px; margin-bottom: 12px;">Payment Details</h4>
                <div style="font-size: 14px; line-height: 1.7; color: var(--text-secondary);">
                    Method: <strong style="color: var(--text-primary); text-transform: uppercase;"><?= htmlspecialchars($order['payment_method']) ?></strong><br>
                    Status: <span style="font-weight: 600; color: <?= $order['payment_status'] === 'paid' ? 'var(--success)' : 'var(--warning)' ?>; text-transform: capitalize;"><?= htmlspecialchars($order['payment_status']) ?></span><br>
                    Last Status Update: <?= date('d M Y, h:i A', strtotime($order['updated_at'] ?? $order['created_at'])) ?>
                    <?php if (!empty($order['order_notes'])): ?>
                        <br><br><strong>Order Notes:</strong> <?= htmlspecialchars($order['order_notes']) ?>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</section>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
