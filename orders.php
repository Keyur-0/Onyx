<?php
/**
 * ONYX Watch Store - Customer Order History
 */
require_once __DIR__ . '/includes/db.php';
require_once __DIR__ . '/includes/functions.php';

require_login('orders.php');

$user_id = get_current_user_id();
$orders = [];

try {
    $stmt = $pdo->prepare("
        SELECT o.*, COUNT(oi.id) AS item_count 
        FROM orders o 
        LEFT JOIN order_items oi ON o.id = oi.order_id 
        WHERE o.user_id = ? 
        GROUP BY o.id 
        ORDER BY o.created_at DESC
    ");
    $stmt->execute([$user_id]);
    $orders = $stmt->fetchAll();
} catch (PDOException $e) {
    log_app_error("Error fetching customer orders for user $user_id", $e);
}

$page_title = 'My Order History | ONYX';
require_once __DIR__ . '/includes/header.php';
?>

<!-- Header -->
<section style="background: radial-gradient(circle at 50% 30%, #151a24 0%, #0a0c10 80%); padding: 45px 0 35px; border-bottom: 1px solid var(--border-subtle); text-align: center;">
    <div class="container">
        <span class="section-subtitle">Client Portal</span>
        <h1 class="section-title" style="font-size: 34px;">My Order History</h1>
        <p class="section-desc">Track real-time shipment updates and view official purchase receipts.</p>
    </div>
</section>

<!-- Orders Content -->
<section class="container" style="padding: 50px 24px 90px;">
    <?php if (empty($orders)): ?>
        <div style="background: var(--bg-card); border: 1px solid var(--border-card); border-radius: var(--radius-lg); padding: 70px 30px; text-align: center; max-width: 550px; margin: 0 auto;">
            <div style="font-size: 52px; margin-bottom: 16px;">📦</div>
            <h3 class="brand-font" style="font-size: 24px; color: #fff; margin-bottom: 10px;">No Orders Recorded Yet</h3>
            <p style="color: var(--text-secondary); font-size: 14.5px; line-height: 1.6; margin-bottom: 26px;">
                You have not placed any orders yet. Discover our latest horology creations.
            </p>
            <a href="<?= base_url('shop.php') ?>" class="btn btn-gold">Explore Timepieces &rarr;</a>
        </div>
    <?php else: ?>
        <div style="max-width: 900px; margin: 0 auto; display: flex; flex-direction: column; gap: 20px;">
            <?php foreach ($orders as $ord): ?>
                <div style="background: var(--bg-card); border: 1px solid var(--border-card); border-radius: var(--radius-lg); padding: 24px; transition: border-color 0.2s ease;">
                    <div style="display: flex; justify-content: space-between; align-items: flex-start; flex-wrap: wrap; gap: 16px; margin-bottom: 18px; padding-bottom: 16px; border-bottom: 1px solid var(--border-card);">
                        <div>
                            <span style="font-size: 11px; text-transform: uppercase; letter-spacing: 1px; color: var(--text-muted);">Order Number</span>
                            <div style="font-family: var(--font-serif); font-size: 18px; font-weight: 700; color: var(--gold-primary); margin-top: 2px;">
                                <?= htmlspecialchars($ord['order_number']) ?>
                            </div>
                            <div style="font-size: 12.5px; color: var(--text-secondary); margin-top: 4px;">
                                Placed on <?= date('d M Y, h:i A', strtotime($ord['created_at'])) ?>
                            </div>
                        </div>

                        <div style="display: flex; align-items: center; gap: 14px;">
                            <span class="status-pill status-<?= strtolower($ord['order_status']) ?>">
                                <?= htmlspecialchars($ord['order_status']) ?>
                            </span>
                            <a href="<?= base_url('order-details.php?id=' . $ord['id']) ?>" class="btn btn-outline-gold btn-sm">
                                View Details &rarr;
                            </a>
                        </div>
                    </div>

                    <div style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 12px; font-size: 14px; color: var(--text-secondary);">
                        <div>
                            <span>Items: <strong><?= $ord['item_count'] ?></strong></span> &bull; 
                            <span>Payment: <strong style="text-transform: uppercase; color: var(--text-primary);"><?= htmlspecialchars($ord['payment_method']) ?></strong> (<?= htmlspecialchars($ord['payment_status']) ?>)</span>
                        </div>
                        <div style="font-size: 16px; font-weight: 700; color: var(--text-primary);">
                            Total: <span style="color: var(--gold-primary); font-family: var(--font-serif); font-size: 18px;"><?= format_price($ord['total_amount']) ?></span>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</section>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
