<?php
/**
 * ONYX Watch Store - Order Confirmation & Receipt
 */
require_once __DIR__ . '/includes/db.php';
require_once __DIR__ . '/includes/functions.php';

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
        log_app_error("Error fetching order confirmation for ID $order_id", $e);
    }
}

if (!$order) {
    set_flash('error', 'Order not found.');
    header('Location: ' . base_url('index.php'));
    exit;
}

$page_title = 'Order Confirmation ' . $order['order_number'] . ' | ONYX';
require_once __DIR__ . '/includes/header.php';
?>

<!-- Success Hero -->
<section style="background: radial-gradient(circle at 50% 30%, #151a24 0%, #0a0c10 80%); padding: 50px 0 35px; border-bottom: 1px solid var(--border-subtle); text-align: center;">
    <div class="container">
        <div style="display: inline-flex; width: 64px; height: 64px; background: rgba(34, 197, 94, 0.15); border: 2px solid var(--success); border-radius: 50%; align-items: center; justify-content: center; font-size: 28px; color: var(--success); margin-bottom: 18px;">
            ✓
        </div>
        <h1 class="section-title" style="font-size: 34px; margin-bottom: 8px;">Order Confirmed</h1>
        <p class="section-desc">Thank you for your acquisition. Your order has been registered in our horological ledger.</p>
    </div>
</section>

<!-- Receipt Invoice Box -->
<section class="container" style="padding: 50px 24px 90px;">
    <div class="receipt-card">
        <!-- Receipt Top Header -->
        <div class="receipt-header">
            <div>
                <img src="<?= base_url('assets/images/logo/onyx_logo.svg') ?>" alt="ONYX Logo" style="height: 36px; margin-bottom: 12px;">
                <div style="font-size: 13px; color: var(--text-secondary);">
                    Haute Horlogerie Atelier &bull; Serialized Receipt
                </div>
            </div>
            <div style="text-align: right;">
                <div class="receipt-num"><?= htmlspecialchars($order['order_number']) ?></div>
                <div style="font-size: 13px; color: var(--text-muted); margin-top: 4px;">
                    Date: <?= date('d M Y, h:i A', strtotime($order['created_at'])) ?>
                </div>
                <div style="margin-top: 8px;">
                    <span class="status-pill status-<?= strtolower($order['order_status']) ?>">
                        <?= htmlspecialchars($order['order_status']) ?>
                    </span>
                </div>
            </div>
        </div>

        <!-- Two Column Meta (Shipping & Payment) -->
        <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 30px; margin-bottom: 36px; padding-bottom: 28px; border-bottom: 1px solid var(--border-card);">
            <div>
                <h4 style="color: var(--gold-primary); font-size: 14px; text-transform: uppercase; letter-spacing: 1px; margin-bottom: 10px;">
                    Shipping Address
                </h4>
                <div style="font-size: 14px; line-height: 1.6; color: var(--text-secondary);">
                    <strong style="color: var(--text-primary);"><?= htmlspecialchars($order['shipping_name']) ?></strong><br>
                    <?= htmlspecialchars($order['shipping_address']) ?><br>
                    <?= htmlspecialchars($order['shipping_city']) ?>, <?= htmlspecialchars($order['shipping_state']) ?> - <?= htmlspecialchars($order['shipping_pincode']) ?><br>
                    Phone: <?= htmlspecialchars($order['shipping_phone']) ?><br>
                    Email: <?= htmlspecialchars($order['shipping_email']) ?>
                </div>
            </div>

            <div>
                <h4 style="color: var(--gold-primary); font-size: 14px; text-transform: uppercase; letter-spacing: 1px; margin-bottom: 10px;">
                    Payment Information
                </h4>
                <div style="font-size: 14px; line-height: 1.6; color: var(--text-secondary);">
                    Method: <strong style="color: var(--text-primary); text-transform: uppercase;"><?= htmlspecialchars($order['payment_method']) ?></strong><br>
                    Payment Status: <span style="color: <?= $order['payment_status'] === 'paid' ? 'var(--success)' : 'var(--warning)' ?>; text-transform: capitalize; font-weight: 600;"><?= htmlspecialchars($order['payment_status']) ?></span><br>
                    Estimated Courier: 2-3 Business Days (Insured)
                    <?php if (!empty($order['order_notes'])): ?>
                        <br><br><strong>Order Notes:</strong> <?= htmlspecialchars($order['order_notes']) ?>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <!-- Line Items Table -->
        <h4 style="font-size: 16px; color: var(--text-primary); margin-bottom: 16px;">Acquired References</h4>
        <table class="specs-table" style="margin-top: 0; margin-bottom: 30px;">
            <thead>
                <tr style="background: var(--bg-elevated); color: var(--text-muted); font-size: 12px; text-transform: uppercase;">
                    <th style="padding: 12px 16px;">Reference</th>
                    <th style="padding: 12px 16px; text-align: center;">Qty</th>
                    <th style="padding: 12px 16px; text-align: right;">Unit Price</th>
                    <th style="padding: 12px 16px; text-align: right;">Total</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($order_items as $item): ?>
                    <tr>
                        <td style="padding: 16px;">
                            <div style="display: flex; align-items: center; gap: 14px;">
                                <?php if (!empty($item['product_image'])): ?>
                                    <img src="<?= base_url('assets/images/products/' . htmlspecialchars($item['product_image'])) ?>" alt="" style="width: 40px; height: 40px; background: #0c0f16; border-radius: 4px; padding: 2px;">
                                <?php endif; ?>
                                <span style="font-weight: 600;"><?= htmlspecialchars($item['product_name']) ?></span>
                            </div>
                        </td>
                        <td style="text-align: center;"><?= $item['quantity'] ?></td>
                        <td style="text-align: right;"><?= format_price($item['price']) ?></td>
                        <td style="text-align: right; font-weight: 700; color: var(--gold-primary);"><?= format_price($item['subtotal']) ?></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>

        <!-- Receipt Total Breakdown -->
        <div style="max-width: 320px; margin-left: auto; margin-bottom: 36px;">
            <div class="summary-row" style="font-size: 16px; font-weight: 700; color: var(--text-primary); border-top: 1px solid var(--border-card); padding-top: 14px;">
                <span>Total Invoiced</span>
                <span class="total-amount" style="font-family: var(--font-serif); color: var(--gold-primary); font-size: 24px;"><?= format_price($order['total_amount']) ?></span>
            </div>
        </div>

        <!-- Bottom Action Buttons -->
        <div style="display: flex; justify-content: space-between; align-items: center; padding-top: 24px; border-top: 1px solid var(--border-card);">
            <a href="<?= base_url('orders.php') ?>" class="btn btn-outline-gold btn-sm">
                View My Orders &rarr;
            </a>
            <a href="<?= base_url('shop.php') ?>" class="btn btn-gold btn-sm">
                Continue Shopping
            </a>
        </div>
    </div>
</section>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
