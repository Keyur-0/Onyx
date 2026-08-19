<?php
/**
 * ONYX Admin - Sidebar Navigation Component
 */
$admin_current = basename($_SERVER['PHP_SELF']);
?>
<aside class="admin-sidebar">
    <div class="sidebar-brand">
        <a href="<?= base_url('admin/index.php') ?>" style="display: flex; align-items: center; gap: 10px;">
            <span class="sidebar-brand-title">ONYX</span>
            <span class="sidebar-brand-badge">Admin</span>
        </a>
    </div>

    <ul class="sidebar-menu">
        <li class="sidebar-item <?= ($admin_current === 'index.php') ? 'active' : '' ?>">
            <a href="<?= base_url('admin/index.php') ?>">
                <span class="sidebar-icon">📊</span>
                <span>Dashboard</span>
            </a>
        </li>
        <li class="sidebar-item <?= (in_array($admin_current, ['products.php', 'product-add.php', 'product-edit.php'])) ? 'active' : '' ?>">
            <a href="<?= base_url('admin/products.php') ?>">
                <span class="sidebar-icon">⏱</span>
                <span>Products</span>
            </a>
        </li>
        <li class="sidebar-item <?= ($admin_current === 'categories.php') ? 'active' : '' ?>">
            <a href="<?= base_url('admin/categories.php') ?>">
                <span class="sidebar-icon">📁</span>
                <span>Categories</span>
            </a>
        </li>
        <li class="sidebar-item <?= (in_array($admin_current, ['orders.php', 'order-view.php'])) ? 'active' : '' ?>">
            <a href="<?= base_url('admin/orders.php') ?>">
                <span class="sidebar-icon">📦</span>
                <span>Orders</span>
            </a>
        </li>
        <li class="sidebar-item <?= ($admin_current === 'users.php') ? 'active' : '' ?>">
            <a href="<?= base_url('admin/users.php') ?>">
                <span class="sidebar-icon">👥</span>
                <span>Customers</span>
            </a>
        </li>
        
        <li style="height: 1px; background: var(--adm-border); margin: 10px 0;"></li>
        
        <li class="sidebar-item">
            <a href="<?= base_url('index.php') ?>" target="_blank">
                <span class="sidebar-icon">↗</span>
                <span>View Storefront</span>
            </a>
        </li>
    </ul>

    <div class="sidebar-footer">
        <div style="font-size: 12px; color: var(--adm-text-muted);">
            Log: <code style="color: var(--adm-gold);">v1.0.0</code>
        </div>
        <a href="<?= base_url('admin/logout.php') ?>" title="Logout" style="color: var(--adm-danger); font-size: 16px;">
            ⎋
        </a>
    </div>
</aside>
