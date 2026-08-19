<?php
/**
 * ONYX Admin - Delete Product Controller
 */
require_once __DIR__ . '/includes/auth_check.php';

$product_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

if ($product_id > 0) {
    try {
        $stmt = $pdo->prepare("SELECT name FROM products WHERE id = ?");
        $stmt->execute([$product_id]);
        $name = $stmt->fetchColumn();

        if ($name) {
            $del_stmt = $pdo->prepare("DELETE FROM products WHERE id = ?");
            $del_stmt->execute([$product_id]);
            set_flash('info', "Timepiece '{$name}' has been deleted from catalog.");
        } else {
            set_flash('error', 'Timepiece not found.');
        }
    } catch (PDOException $e) {
        log_app_error("Error deleting product ID $product_id", $e);
        set_flash('error', 'Could not delete product. It may be referenced in existing customer orders.');
    }
}

header('Location: ' . base_url('admin/products.php'));
exit;
