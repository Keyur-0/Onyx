<?php
/**
 * ONYX Watch Store - Shopping Bag (Cart) Controller & View
 */
require_once __DIR__ . '/includes/db.php';
require_once __DIR__ . '/includes/functions.php';

$action = sanitize($_GET['action'] ?? $_POST['action'] ?? '');
$user_id = get_current_user_id();
$session_id = get_cart_session_id();

// 1. Handle Add to Cart
if ($action === 'add') {
    $product_id = isset($_GET['id']) ? (int)$_GET['id'] : (int)($_POST['id'] ?? 0);
    $qty = isset($_GET['qty']) ? max(1, (int)$_GET['qty']) : (int)($_POST['qty'] ?? 1);

    if ($product_id > 0) {
        try {
            // Verify product exists and check stock
            $prod_stmt = $pdo->prepare("SELECT id, name, price, stock FROM products WHERE id = ?");
            $prod_stmt->execute([$product_id]);
            $prod = $prod_stmt->fetch();

            if ($prod) {
                if ($prod['stock'] < 1) {
                    set_flash('error', "Sorry, '{$prod['name']}' is currently out of stock.");
                } else {
                    // Check if already in cart
                    if ($user_id) {
                        $check_stmt = $pdo->prepare("SELECT id, quantity FROM cart WHERE user_id = ? AND product_id = ?");
                        $check_stmt->execute([$user_id, $product_id]);
                    } else {
                        $check_stmt = $pdo->prepare("SELECT id, quantity FROM cart WHERE session_id = ? AND user_id IS NULL AND product_id = ?");
                        $check_stmt->execute([$session_id, $product_id]);
                    }
                    $existing = $check_stmt->fetch();

                    if ($existing) {
                        $new_qty = min($prod['stock'], $existing['quantity'] + $qty);
                        $up_stmt = $pdo->prepare("UPDATE cart SET quantity = ? WHERE id = ?");
                        $up_stmt->execute([$new_qty, $existing['id']]);
                        set_flash('success', "Updated quantity for '{$prod['name']}' in your bag.");
                    } else {
                        $actual_qty = min($prod['stock'], $qty);
                        $ins_stmt = $pdo->prepare("INSERT INTO cart (user_id, session_id, product_id, quantity) VALUES (?, ?, ?, ?)");
                        $ins_stmt->execute([$user_id, $session_id, $product_id, $actual_qty]);
                        set_flash('success', "Added '{$prod['name']}' to your shopping bag.");
                    }
                }
            } else {
                set_flash('error', 'Timepiece not found.');
            }
        } catch (PDOException $e) {
            log_app_error("Error adding to cart", $e);
            set_flash('error', 'Failed to add item to bag. Please try again.');
        }
    }
    header('Location: ' . base_url('cart.php'));
    exit;
}

// 2. Handle Update Cart Item Quantity
if ($action === 'update' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    $cart_id = (int)($_POST['cart_id'] ?? 0);
    $new_qty = max(1, (int)($_POST['quantity'] ?? 1));

    if ($cart_id > 0) {
        try {
            // Check stock of the product linked to this cart item
            $check_stmt = $pdo->prepare("
                SELECT c.id, c.user_id, c.session_id, p.stock, p.name 
                FROM cart c 
                JOIN products p ON c.product_id = p.id 
                WHERE c.id = ?
            ");
            $check_stmt->execute([$cart_id]);
            $cart_item = $check_stmt->fetch();

            if ($cart_item) {
                // Ensure user owns this cart item
                $is_owner = ($user_id && $cart_item['user_id'] == $user_id) || (!$user_id && $cart_item['session_id'] == $session_id);
                if ($is_owner) {
                    $final_qty = min($cart_item['stock'], $new_qty);
                    $up_stmt = $pdo->prepare("UPDATE cart SET quantity = ? WHERE id = ?");
                    $up_stmt->execute([$final_qty, $cart_id]);
                    set_flash('success', "Shopping bag updated.");
                }
            }
        } catch (PDOException $e) {
            log_app_error("Error updating cart", $e);
            set_flash('error', 'Could not update bag.');
        }
    }
    header('Location: ' . base_url('cart.php'));
    exit;
}

// 3. Handle Remove Item
if ($action === 'remove') {
    $cart_id = (int)($_GET['id'] ?? 0);
    if ($cart_id > 0) {
        try {
            if ($user_id) {
                $del_stmt = $pdo->prepare("DELETE FROM cart WHERE id = ? AND user_id = ?");
                $del_stmt->execute([$cart_id, $user_id]);
            } else {
                $del_stmt = $pdo->prepare("DELETE FROM cart WHERE id = ? AND session_id = ?");
                $del_stmt->execute([$cart_id, $session_id]);
            }
            set_flash('info', 'Item removed from shopping bag.');
        } catch (PDOException $e) {
            log_app_error("Error removing cart item", $e);
        }
    }
    header('Location: ' . base_url('cart.php'));
    exit;
}

// 4. Handle Promo Code
$coupon_code = sanitize($_POST['coupon_code'] ?? $_SESSION['applied_coupon'] ?? '');
$discount_percent = 0;
if (!empty($coupon_code)) {
    if (strtoupper($coupon_code) === 'ONYX10') {
        $_SESSION['applied_coupon'] = 'ONYX10';
        $discount_percent = 10;
        if (isset($_POST['coupon_code'])) {
            set_flash('success', 'Promo code ONYX10 applied! 10% privilege discount activated.');
        }
    } elseif (isset($_POST['coupon_code'])) {
        unset($_SESSION['applied_coupon']);
        set_flash('error', 'Invalid promotional code.');
    }
}

// Fetch Cart Totals
$totals = get_cart_totals($pdo, $discount_percent);
$cart_items = $totals['items'];

$page_title = 'Shopping Bag (' . $totals['item_count'] . ') | ONYX';
require_once __DIR__ . '/includes/header.php';
?>

<!-- Header Title -->
<section style="background: radial-gradient(circle at 50% 30%, #151a24 0%, #0a0c10 80%); padding: 50px 0 40px; border-bottom: 1px solid var(--border-subtle); text-align: center;">
    <div class="container">
        <span class="section-subtitle">Your Selection</span>
        <h1 class="section-title" style="font-size: 36px;">Shopping Bag</h1>
        <p class="section-desc">Review your curated timepieces before proceeding to bespoke acquisition.</p>
    </div>
</section>

<!-- Cart Main Section -->
<section class="cart-section">
    <div class="container">
        <?php if (empty($cart_items)): ?>
            <div style="background: var(--bg-card); border: 1px solid var(--border-card); border-radius: var(--radius-lg); padding: 70px 30px; text-align: center; max-width: 600px; margin: 0 auto;">
                <div style="font-size: 56px; margin-bottom: 16px;">🛍</div>
                <h2 class="brand-font" style="font-size: 26px; color: #fff; margin-bottom: 12px;">Your Shopping Bag is Empty</h2>
                <p style="color: var(--text-secondary); font-size: 15px; line-height: 1.7; margin-bottom: 28px;">
                    You have not added any timepieces to your bag yet. Explore our exceptional collections of chronographs and luxury automatics.
                </p>
                <a href="<?= base_url('shop.php') ?>" class="btn btn-gold btn-lg">Explore Collections &rarr;</a>
            </div>
        <?php else: ?>
            <div class="cart-layout">
                <!-- Cart Items List -->
                <div class="cart-table-wrap">
                    <table class="cart-table">
                        <thead>
                            <tr>
                                <th>Timepiece</th>
                                <th>Unit Price</th>
                                <th>Quantity</th>
                                <th>Subtotal</th>
                                <th></th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($cart_items as $item): ?>
                                <tr>
                                    <td>
                                        <div class="cart-item-flex">
                                            <a href="<?= base_url('product.php?id=' . $item['product_id']) ?>" class="cart-item-img">
                                                <img src="<?= base_url('assets/images/products/' . htmlspecialchars($item['image'])) ?>" alt="<?= htmlspecialchars($item['name']) ?>">
                                            </a>
                                            <div>
                                                <div class="cart-item-cat"><?= htmlspecialchars($item['category_name']) ?></div>
                                                <a href="<?= base_url('product.php?id=' . $item['product_id']) ?>" class="cart-item-name">
                                                    <?= htmlspecialchars($item['name']) ?>
                                                </a>
                                                <div style="font-size: 12px; color: var(--text-muted);">
                                                    Stock: <?= $item['stock'] ?> available
                                                </div>
                                            </div>
                                        </div>
                                    </td>
                                    <td>
                                        <span style="font-weight: 600; color: var(--text-primary);">
                                            <?= format_price($item['price']) ?>
                                        </span>
                                    </td>
                                    <td>
                                        <form action="<?= base_url('cart.php') ?>" method="POST" style="display: flex; align-items: center; gap: 6px;">
                                            <input type="hidden" name="action" value="update">
                                            <input type="hidden" name="cart_id" value="<?= $item['cart_id'] ?>">
                                            <select name="quantity" class="sort-select" onchange="this.form.submit();" style="padding: 6px 10px; font-weight: 600;">
                                                <?php for ($q = 1; $q <= min(10, $item['stock']); $q++): ?>
                                                    <option value="<?= $q ?>" <?= ($item['quantity'] == $q) ? 'selected' : '' ?>><?= $q ?></option>
                                                <?php endfor; ?>
                                            </select>
                                        </form>
                                    </td>
                                    <td>
                                        <span style="font-family: var(--font-serif); font-weight: 700; color: var(--gold-primary);">
                                            <?= format_price($item['price'] * $item['quantity']) ?>
                                        </span>
                                    </td>
                                    <td>
                                        <a href="<?= base_url('cart.php?action=remove&id=' . $item['cart_id']) ?>" class="cart-remove-btn" title="Remove item">
                                            &times;
                                        </a>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>

                    <div style="display: flex; justify-content: space-between; align-items: center; margin-top: 24px; padding-top: 20px; border-top: 1px solid var(--border-card);">
                        <a href="<?= base_url('shop.php') ?>" class="btn btn-secondary btn-sm">&larr; Continue Shopping</a>
                        <span style="font-size: 13px; color: var(--text-muted);">Prices include GST &amp; Insurance</span>
                    </div>
                </div>

                <!-- Summary Card -->
                <div>
                    <div class="summary-card">
                        <h3 class="summary-title brand-font">Order Summary</h3>

                        <div class="summary-row">
                            <span>Subtotal (<?= $totals['item_count'] ?> <?= $totals['item_count'] === 1 ? 'item' : 'items' ?>)</span>
                            <span style="font-weight: 600; color: var(--text-primary);"><?= format_price($totals['subtotal']) ?></span>
                        </div>

                        <?php if ($totals['discount'] > 0): ?>
                            <div class="summary-row" style="color: var(--success);">
                                <span>Privilege Discount (10%)</span>
                                <span>-<?= format_price($totals['discount']) ?></span>
                            </div>
                        <?php endif; ?>

                        <div class="summary-row">
                            <span>Estimated Luxury Tax (5% GST)</span>
                            <span><?= format_price($totals['tax']) ?></span>
                        </div>

                        <div class="summary-row">
                            <span>Insured White-Glove Courier</span>
                            <span><?= $totals['shipping'] === 0 ? '<span style="color: var(--success); font-weight: 600;">COMPLIMENTARY</span>' : format_price($totals['shipping']) ?></span>
                        </div>

                        <div class="summary-row total-row">
                            <span>Grand Total</span>
                            <span class="total-amount"><?= format_price($totals['grand_total']) ?></span>
                        </div>

                        <!-- Promo Code Input Form -->
                        <form action="<?= base_url('cart.php') ?>" method="POST" style="margin: 20px 0 24px;">
                            <div style="display: flex; gap: 8px;">
                                <input type="text" name="coupon_code" class="form-control" placeholder="Promo code (e.g. ONYX10)" value="<?= htmlspecialchars($_SESSION['applied_coupon'] ?? '') ?>" style="text-transform: uppercase; font-size: 13px; padding: 10px 14px;">
                                <button type="submit" class="btn btn-secondary btn-sm">Apply</button>
                            </div>
                            <span style="font-size: 11px; color: var(--text-muted); margin-top: 4px; display: block;">Use code <strong>ONYX10</strong> for 10% off demo.</span>
                        </form>

                        <a href="<?= base_url('checkout.php') ?>" class="btn btn-gold btn-lg btn-block">
                            Proceed to Checkout &rarr;
                        </a>
                    </div>
                </div>
            </div>
        <?php endif; ?>
    </div>
</section>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
