<?php
/**
 * ONYX Watch Store - Fake Checkout Controller & View
 */
require_once __DIR__ . '/includes/db.php';
require_once __DIR__ . '/includes/functions.php';

// Check Direct Buy Now override
$direct_id = isset($_GET['direct_id']) ? (int)$_GET['direct_id'] : 0;
if ($direct_id > 0) {
    // Automatically add to cart and redirect to standard checkout
    header("Location: " . base_url("cart.php?action=add&id={$direct_id}&qty=1"));
    exit;
}

$user = get_logged_user($pdo);
$discount_percent = isset($_SESSION['applied_coupon']) && $_SESSION['applied_coupon'] === 'ONYX10' ? 10 : 0;
$totals = get_cart_totals($pdo, $discount_percent);
$cart_items = $totals['items'];

// If cart is empty, redirect to cart
if (empty($cart_items)) {
    set_flash('info', 'Your shopping bag is empty. Please select a timepiece before checkout.');
    header('Location: ' . base_url('shop.php'));
    exit;
}

$errors = [];

// Handle Place Order Submission
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['place_order'])) {
    $full_name = sanitize($_POST['full_name'] ?? '');
    $email = sanitize($_POST['email'] ?? '');
    $phone = sanitize($_POST['phone'] ?? '');
    $address = sanitize($_POST['address'] ?? '');
    $city = sanitize($_POST['city'] ?? '');
    $state = sanitize($_POST['state'] ?? '');
    $pincode = sanitize($_POST['pincode'] ?? '');
    $order_notes = sanitize($_POST['order_notes'] ?? '');
    $payment_method = sanitize($_POST['payment_method'] ?? 'cod');

    // Server-side validation
    if (empty($full_name)) $errors[] = 'Full Name is required.';
    if (empty($email) || !filter_var($email, FILTER_VALIDATE_EMAIL)) $errors[] = 'A valid email address is required.';
    if (empty($phone) || strlen($phone) < 7) $errors[] = 'A valid contact phone number is required.';
    if (empty($address)) $errors[] = 'Delivery address is required.';
    if (empty($city)) $errors[] = 'City is required.';
    if (empty($state)) $errors[] = 'State is required.';
    if (empty($pincode)) $errors[] = 'Postal / PIN Code is required.';
    if (!in_array($payment_method, ['cod', 'card', 'upi'])) $payment_method = 'cod';

    // Verify stock for all items
    if (empty($errors)) {
        foreach ($cart_items as $item) {
            $stock_stmt = $pdo->prepare("SELECT stock, name FROM products WHERE id = ?");
            $stock_stmt->execute([$item['product_id']]);
            $current_stock = $stock_stmt->fetchColumn();

            if ($current_stock < $item['quantity']) {
                $errors[] = "Sorry, only {$current_stock} units of '{$item['name']}' are available. Please update your bag.";
            }
        }
    }

    if (empty($errors)) {
        try {
            $pdo->beginTransaction();

            // Determine user_id
            $order_user_id = get_current_user_id();
            if (!$order_user_id) {
                // Check if user with this email exists
                $user_check = $pdo->prepare("SELECT id FROM users WHERE email = ?");
                $user_check->execute([$email]);
                $existing_user_id = $user_check->fetchColumn();

                if ($existing_user_id) {
                    $order_user_id = $existing_user_id;
                } else {
                    // Create guest customer account
                    $temp_pass = password_hash(bin2hex(random_bytes(6)), PASSWORD_DEFAULT);
                    $create_user = $pdo->prepare("
                        INSERT INTO users (full_name, email, password, phone, address, city, state, pincode, role)
                        VALUES (?, ?, ?, ?, ?, ?, ?, ?, 'customer')
                    ");
                    $create_user->execute([$full_name, $email, $temp_pass, $phone, $address, $city, $state, $pincode]);
                    $order_user_id = $pdo->lastInsertId();
                }
            }

            // Create Order Record
            $order_number = generate_order_number();
            $payment_status = ($payment_method === 'cod') ? 'pending' : 'paid';

            $order_stmt = $pdo->prepare("
                INSERT INTO orders (
                    user_id, order_number, total_amount, payment_method, payment_status,
                    order_status, shipping_name, shipping_email, shipping_phone,
                    shipping_address, shipping_city, shipping_state, shipping_pincode, order_notes
                ) VALUES (
                    ?, ?, ?, ?, ?,
                    'Pending', ?, ?, ?,
                    ?, ?, ?, ?, ?
                )
            ");
            $order_stmt->execute([
                $order_user_id, $order_number, $totals['grand_total'], $payment_method, $payment_status,
                $full_name, $email, $phone,
                $address, $city, $state, $pincode, $order_notes
            ]);
            $order_id = $pdo->lastInsertId();

            // Insert Order Items and Decrement Product Stock
            $item_stmt = $pdo->prepare("
                INSERT INTO order_items (order_id, product_id, product_name, product_image, price, quantity, subtotal)
                VALUES (?, ?, ?, ?, ?, ?, ?)
            ");
            $stock_dec_stmt = $pdo->prepare("UPDATE products SET stock = stock - ? WHERE id = ?");

            foreach ($cart_items as $item) {
                $subtotal = $item['price'] * $item['quantity'];
                $item_stmt->execute([
                    $order_id, $item['product_id'], $item['name'], $item['image'],
                    $item['price'], $item['quantity'], $subtotal
                ]);
                $stock_dec_stmt->execute([$item['quantity'], $item['product_id']]);
            }

            // Clear Cart
            $session_id = get_cart_session_id();
            if (get_current_user_id()) {
                $pdo->prepare("DELETE FROM cart WHERE user_id = ?")->execute([get_current_user_id()]);
            } else {
                $pdo->prepare("DELETE FROM cart WHERE session_id = ?")->execute([$session_id]);
            }
            unset($_SESSION['applied_coupon']);

            $pdo->commit();

            set_flash('success', "Order {$order_number} has been placed successfully!");
            header("Location: " . base_url("order-success.php?id={$order_id}"));
            exit;

        } catch (Exception $e) {
            $pdo->rollBack();
            log_app_error("Error processing checkout order", $e);
            $errors[] = 'An error occurred while finalizing your order. Please try again.';
        }
    }
}

$page_title = 'Secure Checkout | ONYX Haute Horlogerie';
require_once __DIR__ . '/includes/header.php';
?>

<!-- Checkout Banner -->
<section style="background: radial-gradient(circle at 50% 30%, #151a24 0%, #0a0c10 80%); padding: 45px 0 35px; border-bottom: 1px solid var(--border-subtle); text-align: center;">
    <div class="container">
        <span class="section-subtitle">Bespoke Acquisition</span>
        <h1 class="section-title" style="font-size: 34px;">Checkout &amp; Delivery</h1>
        <p class="section-desc">Discreet, fully-insured delivery directly from our master horology atelier.</p>
    </div>
</section>

<!-- Checkout Form -->
<section class="checkout-section">
    <div class="container">
        <?php if (!empty($errors)): ?>
            <div style="background: rgba(239, 68, 68, 0.12); border: 1px solid var(--danger); border-radius: var(--radius-md); padding: 18px 24px; margin-bottom: 30px;">
                <h4 style="color: #fca5a5; margin-bottom: 8px;">Please correct the following errors:</h4>
                <ul style="color: #fca5a5; font-size: 14px; padding-left: 20px;">
                    <?php foreach ($errors as $err): ?>
                        <li><?= htmlspecialchars($err) ?></li>
                    <?php endforeach; ?>
                </ul>
            </div>
        <?php endif; ?>

        <form action="<?= base_url('checkout.php') ?>" method="POST" class="checkout-grid">
            <!-- Left Column: Shipping & Payment Details -->
            <div>
                <!-- Shipping Address Form -->
                <div class="checkout-box">
                    <h3 class="checkout-box-title brand-font">
                        <span>1.</span> Delivery Information
                    </h3>

                    <div class="form-row">
                        <div class="form-group">
                            <label class="form-label">Full Name *</label>
                            <input type="text" name="full_name" required class="form-control" placeholder="Alexander Wright" value="<?= htmlspecialchars($_POST['full_name'] ?? $user['full_name'] ?? '') ?>">
                        </div>
                        <div class="form-group">
                            <label class="form-label">Email Address *</label>
                            <input type="email" name="email" required class="form-control" placeholder="alexander@example.com" value="<?= htmlspecialchars($_POST['email'] ?? $user['email'] ?? '') ?>">
                        </div>
                    </div>

                    <div class="form-row">
                        <div class="form-group">
                            <label class="form-label">Phone Number *</label>
                            <input type="text" name="phone" required class="form-control" placeholder="+91 98765 43210" value="<?= htmlspecialchars($_POST['phone'] ?? $user['phone'] ?? '') ?>">
                        </div>
                        <div class="form-group">
                            <label class="form-label">PIN / Postal Code *</label>
                            <input type="text" name="pincode" required class="form-control" placeholder="560001" value="<?= htmlspecialchars($_POST['pincode'] ?? $user['pincode'] ?? '') ?>">
                        </div>
                    </div>

                    <div class="form-group">
                        <label class="form-label">Street Address *</label>
                        <textarea name="address" required class="form-control" rows="2" placeholder="Suite / House Number, Building, Street, Landmark"><?= htmlspecialchars($_POST['address'] ?? $user['address'] ?? '') ?></textarea>
                    </div>

                    <div class="form-row">
                        <div class="form-group">
                            <label class="form-label">City *</label>
                            <input type="text" name="city" required class="form-control" placeholder="Bengaluru" value="<?= htmlspecialchars($_POST['city'] ?? $user['city'] ?? '') ?>">
                        </div>
                        <div class="form-group">
                            <label class="form-label">State / Region *</label>
                            <input type="text" name="state" required class="form-control" placeholder="Karnataka" value="<?= htmlspecialchars($_POST['state'] ?? $user['state'] ?? '') ?>">
                        </div>
                    </div>

                    <div class="form-group">
                        <label class="form-label">Delivery Notes / Special Instructions (Optional)</label>
                        <input type="text" name="order_notes" class="form-control" placeholder="e.g. Ring doorbell, gift wrap request" value="<?= htmlspecialchars($_POST['order_notes'] ?? '') ?>">
                    </div>
                </div>

                <!-- Payment Selection -->
                <div class="checkout-box">
                    <h3 class="checkout-box-title brand-font">
                        <span>2.</span> Payment Method
                    </h3>

                    <div class="payment-options-grid">
                        <!-- COD -->
                        <div class="payment-option selected" onclick="document.getElementById('pay_cod').checked = true;">
                            <div class="payment-header">
                                <input type="radio" name="payment_method" id="pay_cod" value="cod" checked>
                                <label for="pay_cod" style="font-weight: 700; cursor: pointer; color: var(--text-primary);">
                                    Cash on Delivery (COD) / Pay on Arrival
                                </label>
                            </div>
                            <div class="payment-details-box">
                                Pay securely in cash or via mobile UPI at the time of insured courier delivery.
                            </div>
                        </div>

                        <!-- Mock Credit/Debit Card -->
                        <div class="payment-option" onclick="document.getElementById('pay_card').checked = true;">
                            <div class="payment-header">
                                <input type="radio" name="payment_method" id="pay_card" value="card">
                                <label for="pay_card" style="font-weight: 700; cursor: pointer; color: var(--text-primary);">
                                    Credit / Debit Card (Simulated Mock Gateway)
                                </label>
                            </div>
                            <div class="payment-details-box">
                                <div class="form-group" style="margin-bottom: 12px;">
                                    <input type="text" class="form-control" placeholder="Card Number: 4532 •••• •••• 8899" value="4532 9876 5432 8899">
                                </div>
                                <div class="form-row">
                                    <input type="text" class="form-control" placeholder="MM/YY: 12/28" value="08/29">
                                    <input type="text" class="form-control" placeholder="CVV: 890" value="890">
                                </div>
                            </div>
                        </div>

                        <!-- Mock UPI -->
                        <div class="payment-option" onclick="document.getElementById('pay_upi').checked = true;">
                            <div class="payment-header">
                                <input type="radio" name="payment_method" id="pay_upi" value="upi">
                                <label for="pay_upi" style="font-weight: 700; cursor: pointer; color: var(--text-primary);">
                                    UPI / NetBanking / GPay (Simulated Mock)
                                </label>
                            </div>
                            <div class="payment-details-box">
                                <input type="text" class="form-control" placeholder="Enter UPI ID: user@okhdfcbank" value="customer@onyxupi">
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Right Column: Order Review Summary -->
            <div>
                <div class="summary-card">
                    <h3 class="summary-title brand-font">Order Review</h3>

                    <div style="display: flex; flex-direction: column; gap: 14px; margin-bottom: 20px; max-height: 300px; overflow-y: auto; padding-right: 4px;">
                        <?php foreach ($cart_items as $item): ?>
                            <div style="display: flex; align-items: center; gap: 12px; font-size: 13.5px;">
                                <img src="<?= base_url('assets/images/products/' . htmlspecialchars($item['image'])) ?>" alt="<?= htmlspecialchars($item['name']) ?>" style="width: 44px; height: 44px; border-radius: 4px; background: #0c0f16; padding: 3px; border: 1px solid var(--border-card);">
                                <div style="flex: 1; min-width: 0;">
                                    <div style="font-weight: 600; white-space: nowrap; overflow: hidden; text-overflow: ellipsis;"><?= htmlspecialchars($item['name']) ?></div>
                                    <div style="font-size: 12px; color: var(--text-muted);">Qty: <?= $item['quantity'] ?> &bull; <?= format_price($item['price']) ?></div>
                                </div>
                                <div style="font-weight: 700; color: var(--gold-primary);">
                                    <?= format_price($item['price'] * $item['quantity']) ?>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>

                    <div class="summary-row">
                        <span>Subtotal</span>
                        <span><?= format_price($totals['subtotal']) ?></span>
                    </div>

                    <?php if ($totals['discount'] > 0): ?>
                        <div class="summary-row" style="color: var(--success);">
                            <span>Privilege Discount</span>
                            <span>-<?= format_price($totals['discount']) ?></span>
                        </div>
                    <?php endif; ?>

                    <div class="summary-row">
                        <span>Luxury Tax (5% GST)</span>
                        <span><?= format_price($totals['tax']) ?></span>
                    </div>

                    <div class="summary-row">
                        <span>Express Courier</span>
                        <span><?= $totals['shipping'] === 0 ? '<span style="color: var(--success); font-weight: 600;">FREE</span>' : format_price($totals['shipping']) ?></span>
                    </div>

                    <div class="summary-row total-row">
                        <span>Total Payable</span>
                        <span class="total-amount"><?= format_price($totals['grand_total']) ?></span>
                    </div>

                    <button type="submit" name="place_order" class="btn btn-gold btn-lg btn-block" style="margin-top: 24px;">
                        Place Order &rarr;
                    </button>

                    <div style="margin-top: 18px; text-align: center; font-size: 12px; color: var(--text-muted);">
                        🔒 256-Bit SSL Encrypted Simulated Transaction
                    </div>
                </div>
            </div>
        </form>
    </div>
</section>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
