<?php
/**
 * ONYX Watch Store - Home Page
 */
require_once __DIR__ . '/includes/db.php';
require_once __DIR__ . '/includes/functions.php';

$page_title = 'ONYX | Haute Horlogerie & Luxury Timepieces';

// Fetch Featured Products (up to 4)
try {
    $featured_stmt = $pdo->query("
        SELECT p.*, c.name AS category_name, c.slug AS category_slug 
        FROM products p 
        LEFT JOIN categories c ON p.category_id = c.id 
        WHERE p.is_featured = 1 
        ORDER BY p.rating DESC 
        LIMIT 4
    ");
    $featured_products = $featured_stmt->fetchAll();

    // Fetch Bestsellers (up to 4)
    $bestseller_stmt = $pdo->query("
        SELECT p.*, c.name AS category_name, c.slug AS category_slug 
        FROM products p 
        LEFT JOIN categories c ON p.category_id = c.id 
        WHERE p.is_bestseller = 1 
        ORDER BY p.review_count DESC 
        LIMIT 4
    ");
    $bestseller_products = $bestseller_stmt->fetchAll();

    // Fetch Categories
    $categories = get_all_categories($pdo);
} catch (PDOException $e) {
    log_app_error("Error fetching homepage products", $e);
    $featured_products = [];
    $bestseller_products = [];
    $categories = [];
}

require_once __DIR__ . '/includes/header.php';
?>

<!-- Hero Section -->
<section class="hero-section">
    <div class="container">
        <div class="hero-grid">
            <div class="hero-content">
                <div class="hero-tag">
                    <span>✦</span> 2026 Haute Horlogerie Collection
                </div>
                <h1 class="hero-title">
                    The Zenith of <span>Precision &amp; Prestige</span>
                </h1>
                <p class="hero-description">
                    Forged with surgical-grade 316L stainless steel, anti-reflective sapphire crystal, and Swiss-engineered mechanical movements. Elevate your presence with ONYX.
                </p>
                <div class="hero-buttons">
                    <a href="<?= base_url('shop.php') ?>" class="btn btn-gold btn-lg">Explore Collection &rarr;</a>
                    <a href="<?= base_url('shop.php?category=luxury-edition') ?>" class="btn btn-outline-gold btn-lg">Limited Edition</a>
                </div>
                <div class="hero-stats">
                    <div class="stat-item">
                        <div class="stat-val">100%</div>
                        <div class="stat-lbl">Authentic Horology</div>
                    </div>
                    <div class="stat-item">
                        <div class="stat-val">2 Years</div>
                        <div class="stat-lbl">Global Warranty</div>
                    </div>
                    <div class="stat-item">
                        <div class="stat-val">4.9 ★</div>
                        <div class="stat-lbl">Customer Rating</div>
                    </div>
                </div>
            </div>
            <div class="hero-visual">
                <div class="hero-glow"></div>
                <img src="<?= base_url('assets/images/products/watch_l1.svg') ?>" alt="Onyx Tourbillon Imperial" class="hero-watch-img">
            </div>
        </div>
    </div>
</section>

<!-- Category Showcase Grid -->
<section class="categories-section">
    <div class="container">
        <div class="section-header">
            <span class="section-subtitle">Curated Horology</span>
            <h2 class="section-title">Discover Our Collections</h2>
            <p class="section-desc">From tactical chronographs and smart AMOLEDs to limited-edition open-heart tourbillons.</p>
            <div class="section-divider"></div>
        </div>

        <div class="category-grid">
            <?php foreach ($categories as $cat): ?>
                <a href="<?= base_url('shop.php?category=' . urlencode($cat['slug'])) ?>" class="category-card">
                    <div class="category-img-wrap">
                        <img src="<?= base_url('assets/images/banners/' . htmlspecialchars($cat['image'])) ?>" alt="<?= htmlspecialchars($cat['name']) ?>">
                    </div>
                    <div class="category-info">
                        <h3 class="category-name"><?= htmlspecialchars($cat['name']) ?></h3>
                        <p class="category-subtitle">Explore Collection &rarr;</p>
                    </div>
                </a>
            <?php endforeach; ?>
        </div>
    </div>
</section>

<!-- Featured Timepieces -->
<section style="padding: 80px 0; background: var(--bg-secondary); border-top: 1px solid var(--border-subtle); border-bottom: 1px solid var(--border-subtle);">
    <div class="container">
        <div class="section-header">
            <span class="section-subtitle">Handcrafted Masterpieces</span>
            <h2 class="section-title">Featured Timepieces</h2>
            <p class="section-desc">Exceptional precision, peerless aesthetics, and uncompromising horological integrity.</p>
            <div class="section-divider"></div>
        </div>

        <div class="product-grid">
            <?php foreach ($featured_products as $prod): ?>
                <div class="product-card">
                    <div class="product-badge-wrap">
                        <?php if ($prod['is_featured']): ?>
                            <span class="badge badge-featured">Featured</span>
                        <?php endif; ?>
                        <?php if ($prod['original_price'] && $prod['original_price'] > $prod['price']): ?>
                            <?php $pct = round((($prod['original_price'] - $prod['price']) / $prod['original_price']) * 100); ?>
                            <span class="badge badge-discount">-<?= $pct ?>% OFF</span>
                        <?php endif; ?>
                    </div>

                    <div class="product-img-box">
                        <a href="<?= base_url('product.php?id=' . $prod['id']) ?>">
                            <img src="<?= base_url('assets/images/products/' . htmlspecialchars($prod['image'])) ?>" alt="<?= htmlspecialchars($prod['name']) ?>" loading="lazy">
                        </a>
                    </div>

                    <div class="product-details">
                        <div class="product-cat-tag"><?= htmlspecialchars($prod['category_name']) ?></div>
                        <h3 class="product-title">
                            <a href="<?= base_url('product.php?id=' . $prod['id']) ?>"><?= htmlspecialchars($prod['name']) ?></a>
                        </h3>
                        
                        <?= render_stars($prod['rating']) ?>

                        <div class="product-pricing">
                            <span class="price-current"><?= format_price($prod['price']) ?></span>
                            <?php if ($prod['original_price'] && $prod['original_price'] > $prod['price']): ?>
                                <span class="price-original"><?= format_price($prod['original_price']) ?></span>
                            <?php endif; ?>
                        </div>

                        <div class="product-actions">
                            <a href="<?= base_url('product.php?id=' . $prod['id']) ?>" class="btn btn-secondary btn-sm">View Details</a>
                            <a href="<?= base_url('cart.php?action=add&id=' . $prod['id'] . '&qty=1') ?>" class="btn btn-gold btn-sm" title="Add to Bag">Add to Bag</a>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    </div>
</section>

<!-- Brand Craftsmanship Banner -->
<section style="padding: 100px 0; background: radial-gradient(circle at 50% 50%, #151c2a 0%, #0a0c10 80%); border-bottom: 1px solid var(--border-subtle);">
    <div class="container">
        <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 60px; align-items: center;">
            <div>
                <span class="section-subtitle">Horological Heritage</span>
                <h2 class="section-title" style="text-align: left; font-size: 38px; line-height: 1.25; margin-bottom: 24px;">
                    Obsessive Precision.<br><span style="color: var(--gold-primary);">Timeless Artistry.</span>
                </h2>
                <p style="color: var(--text-secondary); font-size: 16px; line-height: 1.8; margin-bottom: 24px;">
                    Every ONYX timepiece is hand-assembled by master watchmakers with over a century of collective horological expertise. We source only aerospace-grade 316L stainless steel, scratch-proof sapphire crystal with multi-layer anti-reflective coating, and hand-stitched Italian calfskin.
                </p>
                <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 20px; margin-bottom: 32px;">
                    <div style="background: var(--bg-card); padding: 18px; border-radius: 8px; border: 1px solid var(--border-card);">
                        <h4 style="color: var(--gold-primary); margin-bottom: 6px; font-size: 15px;">Sapphire Crystal</h4>
                        <p style="font-size: 13px; color: var(--text-secondary);">Mohs Hardness 9, scratch-resistant second only to diamond.</p>
                    </div>
                    <div style="background: var(--bg-card); padding: 18px; border-radius: 8px; border: 1px solid var(--border-card);">
                        <h4 style="color: var(--gold-primary); margin-bottom: 6px; font-size: 15px;">316L Surgical Steel</h4>
                        <p style="font-size: 13px; color: var(--text-secondary);">Corrosion resistant, hypoallergenic, and polished to a mirror sheen.</p>
                    </div>
                </div>
                <a href="<?= base_url('shop.php') ?>" class="btn btn-gold">Discover The Atelier &rarr;</a>
            </div>
            <div style="display: flex; justify-content: center;">
                <img src="<?= base_url('assets/images/products/watch_l2.svg') ?>" alt="Sovereign Skeleton" style="max-height: 480px; filter: drop-shadow(0 20px 40px rgba(0,0,0,0.8));">
            </div>
        </div>
    </div>
</section>

<!-- Bestsellers Section -->
<section style="padding: 80px 0;">
    <div class="container">
        <div class="section-header">
            <span class="section-subtitle">Most Coveted</span>
            <h2 class="section-title">Iconic Bestsellers</h2>
            <p class="section-desc">The most sought-after references embraced by collectors across the globe.</p>
            <div class="section-divider"></div>
        </div>

        <div class="product-grid">
            <?php foreach ($bestseller_products as $prod): ?>
                <div class="product-card">
                    <div class="product-badge-wrap">
                        <span class="badge badge-bestseller">Bestseller</span>
                    </div>

                    <div class="product-img-box">
                        <a href="<?= base_url('product.php?id=' . $prod['id']) ?>">
                            <img src="<?= base_url('assets/images/products/' . htmlspecialchars($prod['image'])) ?>" alt="<?= htmlspecialchars($prod['name']) ?>" loading="lazy">
                        </a>
                    </div>

                    <div class="product-details">
                        <div class="product-cat-tag"><?= htmlspecialchars($prod['category_name']) ?></div>
                        <h3 class="product-title">
                            <a href="<?= base_url('product.php?id=' . $prod['id']) ?>"><?= htmlspecialchars($prod['name']) ?></a>
                        </h3>
                        
                        <?= render_stars($prod['rating']) ?>

                        <div class="product-pricing">
                            <span class="price-current"><?= format_price($prod['price']) ?></span>
                            <?php if ($prod['original_price'] && $prod['original_price'] > $prod['price']): ?>
                                <span class="price-original"><?= format_price($prod['original_price']) ?></span>
                            <?php endif; ?>
                        </div>

                        <div class="product-actions">
                            <a href="<?= base_url('product.php?id=' . $prod['id']) ?>" class="btn btn-secondary btn-sm">View Details</a>
                            <a href="<?= base_url('cart.php?action=add&id=' . $prod['id'] . '&qty=1') ?>" class="btn btn-gold btn-sm" title="Add to Bag">Add to Bag</a>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    </div>
</section>

<!-- Value Pillars / Trust Badges -->
<section class="features-section">
    <div class="container">
        <div class="features-grid">
            <div class="feature-box">
                <div class="feature-icon">🛡</div>
                <h3 class="feature-title">2-Year International Warranty</h3>
                <p class="feature-desc">Comprehensive worldwide coverage backing our horological craftsmanship.</p>
            </div>
            <div class="feature-box">
                <div class="feature-icon">✈</div>
                <h3 class="feature-title">Complimentary Express Shipping</h3>
                <p class="feature-desc">Fully insured, discreet white-glove courier delivery on orders over ₹2,000.</p>
            </div>
            <div class="feature-box">
                <div class="feature-icon">💎</div>
                <h3 class="feature-title">100% Genuine Authenticity</h3>
                <p class="feature-desc">Each timepiece comes with serialized certificates of authenticity.</p>
            </div>
            <div class="feature-box">
                <div class="feature-icon">↺</div>
                <h3 class="feature-title">30-Day Privilege Return</h3>
                <p class="feature-desc">Experience complete peace of mind with our no-questions-asked return policy.</p>
            </div>
        </div>
    </div>
</section>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
