<?php
/**
 * ONYX Watch Store - Footer Component
 */
?>
<!-- Footer -->
<footer class="site-footer">
    <div class="container">
        <div class="footer-grid">
            <!-- Brand Column -->
            <div class="footer-brand">
                <a href="<?= base_url('index.php') ?>">
                    <img src="<?= base_url('assets/images/logo/onyx_logo.svg') ?>" alt="ONYX Logo" style="height: 38px;">
                </a>
                <p>
                    Precision engineering meets bespoke luxury. Inspired by centuries of horological heritage, ONYX crafts timepieces for the uncompromising visionary.
                </p>
            </div>

            <!-- Categories -->
            <div>
                <h4 class="footer-col-title">Collections</h4>
                <ul class="footer-links">
                    <li><a href="<?= base_url('shop.php?category=mens-watches') ?>">Men's Chronographs</a></li>
                    <li><a href="<?= base_url('shop.php?category=womens-watches') ?>">Women's Rose Gold</a></li>
                    <li><a href="<?= base_url('shop.php?category=smartwatches') ?>">Smart AMOLED</a></li>
                    <li><a href="<?= base_url('shop.php?category=luxury-edition') ?>">Limited Tourbillons</a></li>
                    <li><a href="<?= base_url('shop.php') ?>">All Timepieces</a></li>
                </ul>
            </div>

            <!-- Customer Service -->
            <div>
                <h4 class="footer-col-title">Customer Care</h4>
                <ul class="footer-links">
                    <li><a href="<?= base_url('orders.php') ?>">Track Order Status</a></li>
                    <li><a href="<?= base_url('cart.php') ?>">Shopping Bag</a></li>
                    <li><a href="<?= base_url('profile.php') ?>">My Account</a></li>
                    <li><a href="<?= base_url('setup.php') ?>">System Health & Setup</a></li>
                    <li><a href="<?= base_url('admin/login.php') ?>">Admin Portal</a></li>
                </ul>
            </div>

            <!-- Newsletter -->
            <div>
                <h4 class="footer-col-title">The Onyx Gazette</h4>
                <p style="font-size: 13px; color: var(--text-secondary); margin-bottom: 14px;">
                    Subscribe to receive private invitations to limited-edition drops and horological insights.
                </p>
                <form action="#" method="POST" onsubmit="event.preventDefault(); showToast('Thank you for subscribing to ONYX Privé.', 'success'); this.reset();" class="newsletter-form">
                    <input type="email" required placeholder="Enter your email address" class="form-control" style="font-size: 13px; padding: 10px 14px;">
                    <button type="submit" class="btn btn-gold btn-sm">Join</button>
                </form>
            </div>
        </div>

        <!-- Footer Bottom Bar -->
        <div class="footer-bottom">
            <div>
                &copy; <?= date('Y') ?> ONYX Haute Horlogerie. All rights reserved. BCA Project Prototype.
            </div>
            <div style="display: flex; gap: 20px;">
                <span style="color: var(--text-muted);">Crafted with Vanilla PHP, MySQL & CSS</span>
            </div>
        </div>
    </div>
</footer>

<!-- Scripts -->
<script src="<?= base_url('assets/js/main.js') ?>"></script>
</body>
</html>
