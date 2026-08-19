<?php
/**
 * ONYX Watch Store - Navigation Bar Component
 */
$current_page = basename($_SERVER['PHP_SELF']);
$current_cat = $_GET['category'] ?? '';
?>

<!-- Announcement Top Bar -->
<div class="top-bar">
    <div class="container">
        <span>COMPLIMENTARY SHIPPING</span> ON ALL ORDERS OVER ₹2,000 &bull; 2-YEAR INTERNATIONAL WARRANTY &bull; 100% AUTHENTIC GUARANTEE
    </div>
</div>

<!-- Main Sticky Header -->
<header class="site-header">
    <div class="container">
        <div class="nav-inner">
            <!-- Brand Logo -->
            <a href="<?= base_url('index.php') ?>" class="brand-logo-link" title="ONYX Home">
                <img src="<?= base_url('assets/images/logo/onyx_logo.svg') ?>" alt="ONYX Logo" class="brand-logo-img">
            </a>

            <!-- Navigation Menu Links -->
            <nav>
                <ul class="nav-menu">
                    <li class="nav-item <?= ($current_page === 'index.php') ? 'active' : '' ?>">
                        <a href="<?= base_url('index.php') ?>">Home</a>
                    </li>
                    <li class="nav-item <?= ($current_page === 'shop.php' && empty($current_cat)) ? 'active' : '' ?>">
                        <a href="<?= base_url('shop.php') ?>">Collection</a>
                    </li>
                    <li class="nav-item <?= ($current_cat === 'mens-watches') ? 'active' : '' ?>">
                        <a href="<?= base_url('shop.php?category=mens-watches') ?>">Men</a>
                    </li>
                    <li class="nav-item <?= ($current_cat === 'womens-watches') ? 'active' : '' ?>">
                        <a href="<?= base_url('shop.php?category=womens-watches') ?>">Women</a>
                    </li>
                    <li class="nav-item <?= ($current_cat === 'smartwatches') ? 'active' : '' ?>">
                        <a href="<?= base_url('shop.php?category=smartwatches') ?>">Smart</a>
                    </li>
                    <li class="nav-item <?= ($current_cat === 'luxury-edition') ? 'active' : '' ?>">
                        <a href="<?= base_url('shop.php?category=luxury-edition') ?>">Limited</a>
                    </li>
                </ul>
            </nav>

            <!-- Navigation Action Buttons -->
            <div class="nav-actions">
                <!-- Search Toggle -->
                <button type="button" class="search-toggle-btn" id="searchToggle" title="Search Timepieces">
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <circle cx="11" cy="11" r="8"></circle>
                        <line x1="21" y1="21" x2="16.65" y2="16.65"></line>
                    </svg>
                </button>

                <!-- User Profile / Auth -->
                <div class="user-menu-wrapper">
                    <a href="<?= is_logged_in() ? base_url('profile.php') : base_url('login.php') ?>" class="user-btn" title="Account">
                        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"></path>
                            <circle cx="12" cy="7" r="4"></circle>
                        </svg>
                    </a>

                    <!-- User Dropdown Menu -->
                    <div class="user-dropdown">
                        <?php if (is_logged_in() && $logged_user): ?>
                            <div class="user-dropdown-header">
                                <div class="user-name"><?= htmlspecialchars($logged_user['full_name']) ?></div>
                                <div class="user-email"><?= htmlspecialchars($logged_user['email']) ?></div>
                            </div>

                            <a href="<?= base_url('profile.php') ?>" class="dropdown-item">
                                <span>✦</span> My Profile
                            </a>
                            <a href="<?= base_url('orders.php') ?>" class="dropdown-item">
                                <span>📦</span> Order History
                            </a>

                            <?php if (is_admin()): ?>
                                <div class="dropdown-divider"></div>
                                <a href="<?= base_url('admin/index.php') ?>" class="dropdown-item" style="color: var(--gold-primary);">
                                    <span>⚙</span> Admin Dashboard
                                </a>
                            <?php endif; ?>

                            <div class="dropdown-divider"></div>
                            <a href="<?= base_url('logout.php') ?>" class="dropdown-item" style="color: var(--danger);">
                                <span>⎋</span> Sign Out
                            </a>
                        <?php else: ?>
                            <div class="user-dropdown-header">
                                <div class="user-name">Welcome to ONYX</div>
                                <div class="user-email">Sign in to manage your orders</div>
                            </div>
                            <a href="<?= base_url('login.php') ?>" class="dropdown-item">
                                <span>✦</span> Sign In
                            </a>
                            <a href="<?= base_url('register.php') ?>" class="dropdown-item">
                                <span>✓</span> Create Account
                            </a>
                            <div class="dropdown-divider"></div>
                            <a href="<?= base_url('admin/login.php') ?>" class="dropdown-item" style="font-size: 12px; color: var(--text-muted);">
                                <span>⚙</span> Admin Portal
                            </a>
                        <?php endif; ?>
                    </div>
                </div>

                <!-- Shopping Bag / Cart -->
                <a href="<?= base_url('cart.php') ?>" class="cart-btn" title="Shopping Bag">
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M6 2L3 6v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2V6l-3-4z"></path>
                        <line x1="3" y1="6" x2="21" y2="6"></line>
                        <path d="M16 10a4 4 0 0 1-8 0"></path>
                    </svg>
                    <?php if ($cart_count > 0): ?>
                        <span class="cart-badge"><?= $cart_count ?></span>
                    <?php endif; ?>
                </a>
            </div>
        </div>
    </div>

    <!-- Search Overlay Bar -->
    <div class="header-search-bar" id="headerSearchBar">
        <form action="<?= base_url('shop.php') ?>" method="GET" class="search-form-inner">
            <input type="text" name="search" id="headerSearchInput" class="search-input" placeholder="Search by model, series, movement, or material..." value="<?= htmlspecialchars($_GET['search'] ?? '') ?>">
            <button type="submit" class="btn btn-gold btn-sm">Search</button>
        </form>
    </div>
</header>
