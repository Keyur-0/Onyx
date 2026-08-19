<?php
/**
 * ONYX Watch Store - Core Utility Functions
 */

// Base URL helper
function base_url($path = '') {
    $protocol = (isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on') ? 'https' : 'http';
    $host = $_SERVER['HTTP_HOST'] ?? 'localhost';
    $root = '/Onyx';
    $path = ltrim($path, '/');
    return $protocol . '://' . $host . $root . ($path ? '/' . $path : '');
}

// Input Sanitization
function sanitize($input) {
    if (is_array($input)) {
        return array_map('sanitize', $input);
    }
    return htmlspecialchars(trim((string)$input), ENT_QUOTES, 'UTF-8');
}

// Price Formatting (Indian Rupee / Global Luxury format)
function format_price($amount) {
    return '₹' . number_format((float)$amount, 0, '.', ',');
}

// Flash Messaging System
function set_flash($type, $message) {
    if (!isset($_SESSION['flash_messages'])) {
        $_SESSION['flash_messages'] = [];
    }
    $_SESSION['flash_messages'][] = [
        'type' => $type, // 'success', 'error', 'warning', 'info'
        'message' => $message
    ];
}

function get_flash_messages() {
    $messages = $_SESSION['flash_messages'] ?? [];
    unset($_SESSION['flash_messages']);
    return $messages;
}

function display_flash_messages() {
    $messages = get_flash_messages();
    if (empty($messages)) return;

    echo '<div class="flash-container">';
    foreach ($messages as $msg) {
        $type = htmlspecialchars($msg['type']);
        $text = htmlspecialchars($msg['message']);
        $icon = '✦';
        if ($type === 'success') $icon = '✓';
        if ($type === 'error') $icon = '⚠';
        if ($type === 'info') $icon = 'ℹ';
        
        echo "<div class='flash-toast flash-{$type}'>
                <span class='flash-icon'>{$icon}</span>
                <span class='flash-text'>{$text}</span>
                <button type='button' class='flash-close' onclick='this.parentElement.remove();'>&times;</button>
              </div>";
    }
    echo '</div>';
}

// Error Logger
function log_app_error($message, $exception = null) {
    $log_path = __DIR__ . '/../logs/error.log';
    $timestamp = date('Y-m-d H:i:s');
    $details = "[$timestamp] $message";
    if ($exception instanceof Throwable) {
        $details .= " | Exception: " . $exception->getMessage() . " in " . $exception->getFile() . ":" . $exception->getLine();
    }
    $details .= "\n";
    @error_log($details, 3, $log_path);
}

// Authentication Helpers
function is_logged_in() {
    return isset($_SESSION['user_id']) && !empty($_SESSION['user_id']);
}

function is_admin() {
    return is_logged_in() && isset($_SESSION['user_role']) && $_SESSION['user_role'] === 'admin';
}

function get_current_user_id() {
    return $_SESSION['user_id'] ?? null;
}

function get_logged_user($pdo) {
    if (!is_logged_in()) return null;
    try {
        $stmt = $pdo->prepare("SELECT id, full_name, email, phone, address, city, state, pincode, role, created_at FROM users WHERE id = ?");
        $stmt->execute([get_current_user_id()]);
        return $stmt->fetch();
    } catch (PDOException $e) {
        log_app_error("Error fetching logged in user", $e);
        return null;
    }
}

function require_login($redirect_url = null) {
    if (!is_logged_in()) {
        $redirect = $redirect_url ? '?redirect=' . urlencode($redirect_url) : '';
        set_flash('info', 'Please sign in to proceed.');
        header('Location: ' . base_url('login.php' . $redirect));
        exit;
    }
}

function require_admin() {
    if (!is_admin()) {
        set_flash('error', 'Access denied. Administrator privileges required.');
        header('Location: ' . base_url('admin/login.php'));
        exit;
    }
}

// Cart Management Helpers
function get_cart_session_id() {
    if (!isset($_SESSION['cart_session_id'])) {
        $_SESSION['cart_session_id'] = bin2hex(random_bytes(16));
    }
    return $_SESSION['cart_session_id'];
}

function get_cart_items($pdo) {
    try {
        $user_id = get_current_user_id();
        $session_id = get_cart_session_id();

        if ($user_id) {
            $stmt = $pdo->prepare("
                SELECT c.id AS cart_id, c.quantity, p.id AS product_id, p.name, p.slug, 
                       p.price, p.original_price, p.stock, p.image, cat.name AS category_name
                FROM cart c
                JOIN products p ON c.product_id = p.id
                LEFT JOIN categories cat ON p.category_id = cat.id
                WHERE c.user_id = ?
                ORDER BY c.created_at DESC
            ");
            $stmt->execute([$user_id]);
        } else {
            $stmt = $pdo->prepare("
                SELECT c.id AS cart_id, c.quantity, p.id AS product_id, p.name, p.slug, 
                       p.price, p.original_price, p.stock, p.image, cat.name AS category_name
                FROM cart c
                JOIN products p ON c.product_id = p.id
                LEFT JOIN categories cat ON p.category_id = cat.id
                WHERE c.session_id = ? AND c.user_id IS NULL
                ORDER BY c.created_at DESC
            ");
            $stmt->execute([$session_id]);
        }

        return $stmt->fetchAll();
    } catch (PDOException $e) {
        log_app_error("Error fetching cart items", $e);
        return [];
    }
}

function get_cart_count($pdo) {
    try {
        $user_id = get_current_user_id();
        $session_id = get_cart_session_id();

        if ($user_id) {
            $stmt = $pdo->prepare("SELECT SUM(quantity) AS total_qty FROM cart WHERE user_id = ?");
            $stmt->execute([$user_id]);
        } else {
            $stmt = $pdo->prepare("SELECT SUM(quantity) AS total_qty FROM cart WHERE session_id = ? AND user_id IS NULL");
            $stmt->execute([$session_id]);
        }
        $row = $stmt->fetch();
        return (int)($row['total_qty'] ?? 0);
    } catch (PDOException $e) {
        return 0;
    }
}

function get_cart_totals($pdo, $discount_percent = 0) {
    $items = get_cart_items($pdo);
    $subtotal = 0;
    $item_count = 0;

    foreach ($items as $item) {
        $subtotal += ($item['price'] * $item['quantity']);
        $item_count += $item['quantity'];
    }

    $discount_amount = ($subtotal * $discount_percent) / 100;
    $tax_rate = 0.05; // 5% Luxury GST / Sales Tax
    $taxable = max(0, $subtotal - $discount_amount);
    $tax = $taxable * $tax_rate;
    $shipping = ($subtotal > 2000 || $subtotal == 0) ? 0 : 150; // Free shipping over ₹2000
    $grand_total = $taxable + $tax + $shipping;

    return [
        'items' => $items,
        'item_count' => $item_count,
        'subtotal' => $subtotal,
        'discount' => $discount_amount,
        'tax' => $tax,
        'shipping' => $shipping,
        'grand_total' => $grand_total
    ];
}

function sync_guest_cart_to_user($pdo, $user_id) {
    try {
        $session_id = get_cart_session_id();
        // Check if there are guest cart items
        $stmt = $pdo->prepare("SELECT * FROM cart WHERE session_id = ? AND user_id IS NULL");
        $stmt->execute([$session_id]);
        $guest_items = $stmt->fetchAll();

        foreach ($guest_items as $g_item) {
            // Check if user already has this product in cart
            $check = $pdo->prepare("SELECT id, quantity FROM cart WHERE user_id = ? AND product_id = ?");
            $check->execute([$user_id, $g_item['product_id']]);
            $existing = $check->fetch();

            if ($existing) {
                $new_qty = $existing['quantity'] + $g_item['quantity'];
                $update = $pdo->prepare("UPDATE cart SET quantity = ? WHERE id = ?");
                $update->execute([$new_qty, $existing['id']]);
                // Remove guest item
                $del = $pdo->prepare("DELETE FROM cart WHERE id = ?");
                $del->execute([$g_item['id']]);
            } else {
                // Transfer to user
                $update = $pdo->prepare("UPDATE cart SET user_id = ? WHERE id = ?");
                $update->execute([$user_id, $g_item['id']]);
            }
        }
    } catch (PDOException $e) {
        log_app_error("Error syncing guest cart to user", $e);
    }
}

// Helper to render star ratings HTML
function render_stars($rating, $max = 5) {
    $rating = (float)$rating;
    $full = floor($rating);
    $half = ($rating - $full) >= 0.5 ? 1 : 0;
    $empty = $max - $full - $half;

    $html = '<div class="star-rating" title="' . number_format($rating, 1) . ' out of 5">';
    for ($i = 0; $i < $full; $i++) {
        $html .= '<span class="star star-filled">★</span>';
    }
    if ($half) {
        $html .= '<span class="star star-half">★</span>';
    }
    for ($i = 0; $i < $empty; $i++) {
        $html .= '<span class="star star-empty">☆</span>';
    }
    $html .= ' <span class="rating-num">(' . number_format($rating, 1) . ')</span>';
    $html .= '</div>';
    return $html;
}

// Generate unique order number
function generate_order_number() {
    return 'ONX-' . date('Y') . '-' . strtoupper(bin2hex(random_bytes(3)));
}

// Get all categories
function get_all_categories($pdo) {
    try {
        $stmt = $pdo->query("SELECT * FROM categories ORDER BY display_order ASC, name ASC");
        return $stmt->fetchAll();
    } catch (PDOException $e) {
        log_app_error("Error fetching categories", $e);
        return [];
    }
}
