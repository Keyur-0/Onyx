<?php
/**
 * ONYX Watch Store - Product Detail Page
 */
require_once __DIR__ . '/includes/db.php';
require_once __DIR__ . '/includes/functions.php';

$product_id = isset($_GET['id']) && is_numeric($_GET['id']) ? (int)$_GET['id'] : 0;
$product = null;

if ($product_id > 0) {
    try {
        $stmt = $pdo->prepare("
            SELECT p.*, c.name AS category_name, c.slug AS category_slug 
            FROM products p 
            LEFT JOIN categories c ON p.category_id = c.id 
            WHERE p.id = ?
        ");
        $stmt->execute([$product_id]);
        $product = $stmt->fetch();
    } catch (PDOException $e) {
        log_app_error("Error fetching product ID $product_id", $e);
    }
}

// 404 Handler for invalid or missing product
if (!$product) {
    http_response_code(404);
    $page_title = '404 - Timepiece Not Found | ONYX';
    require_once __DIR__ . '/includes/header.php';
    ?>
    <section class="container" style="padding: 100px 24px; text-align: center;">
        <div style="background: var(--bg-card); border: 1px solid var(--border-subtle); border-radius: var(--radius-lg); padding: 60px 40px; max-width: 600px; margin: 0 auto; box-shadow: var(--shadow-lg);">
            <div style="font-size: 56px; margin-bottom: 20px;">⏱</div>
            <h1 class="brand-font" style="font-size: 32px; color: var(--gold-primary); margin-bottom: 14px;">Timepiece Not Found</h1>
            <p style="color: var(--text-secondary); font-size: 15px; line-height: 1.7; margin-bottom: 30px;">
                The timepiece reference you requested does not exist or may have been archived into our private vault.
            </p>
            <a href="<?= base_url('shop.php') ?>" class="btn btn-gold btn-lg">&larr; Return to Catalog</a>
        </div>
    </section>
    <?php
    require_once __DIR__ . '/includes/footer.php';
    exit;
}

$page_title = htmlspecialchars($product['name']) . ' | ONYX Haute Horlogerie';

// Fetch Related Products from same category
try {
    $rel_stmt = $pdo->prepare("
        SELECT p.*, c.name AS category_name, c.slug AS category_slug 
        FROM products p 
        LEFT JOIN categories c ON p.category_id = c.id 
        WHERE p.category_id = ? AND p.id != ? 
        LIMIT 4
    ");
    $rel_stmt->execute([$product['category_id'], $product['id']]);
    $related_products = $rel_stmt->fetchAll();
} catch (PDOException $e) {
    $related_products = [];
}

require_once __DIR__ . '/includes/header.php';
?>

<!-- Breadcrumbs -->
<div style="background: #06070a; border-bottom: 1px solid var(--border-subtle); padding: 14px 0;">
    <div class="container" style="font-size: 13px; color: var(--text-muted); display: flex; align-items: center; gap: 8px;">
        <a href="<?= base_url('index.php') ?>" style="color: var(--text-secondary);">Home</a>
        <span>&rsaquo;</span>
        <a href="<?= base_url('shop.php') ?>" style="color: var(--text-secondary);">Collection</a>
        <span>&rsaquo;</span>
        <a href="<?= base_url('shop.php?category=' . urlencode($product['category_slug'])) ?>" style="color: var(--text-secondary);"><?= htmlspecialchars($product['category_name']) ?></a>
        <span>&rsaquo;</span>
        <span style="color: var(--gold-primary);"><?= htmlspecialchars($product['name']) ?></span>
    </div>
</div>

<!-- Product Detail Section -->
<section class="product-detail-section">
    <div class="container">
        <div class="product-detail-grid">
            <!-- Left: Gallery -->
            <div class="product-gallery">
                <div class="gallery-main">
                    <img id="mainGalleryImg" src="<?= base_url('assets/images/products/' . htmlspecialchars($product['image'])) ?>" alt="<?= htmlspecialchars($product['name']) ?>">
                </div>
                <div class="gallery-thumbs">
                    <div class="gallery-thumb active" data-img-src="<?= base_url('assets/images/products/' . htmlspecialchars($product['image'])) ?>">
                        <img src="<?= base_url('assets/images/products/' . htmlspecialchars($product['image'])) ?>" alt="Front Angle">
                    </div>
                    <!-- Virtual secondary angles for luxury presentation -->
                    <div class="gallery-thumb" data-img-src="<?= base_url('assets/images/products/' . htmlspecialchars($product['image'])) ?>">
                        <img src="<?= base_url('assets/images/products/' . htmlspecialchars($product['image'])) ?>" alt="Detail View" style="transform: scale(1.3);">
                    </div>
                </div>
            </div>

            <!-- Right: Information & Actions -->
            <div class="product-summary-info">
                <a href="<?= base_url('shop.php?category=' . urlencode($product['category_slug'])) ?>" class="product-category">
                    <?= htmlspecialchars($product['category_name']) ?>
                </a>

                <h1 class="product-name-large"><?= htmlspecialchars($product['name']) ?></h1>

                <div style="display: flex; align-items: center; gap: 14px; margin-bottom: 20px;">
                    <?= render_stars($product['rating']) ?>
                    <span style="font-size: 13px; color: var(--text-muted);">&bull; <?= $product['review_count'] ?> Verified Collector Reviews</span>
                </div>

                <div class="product-pricing-large">
                    <span class="price-main"><?= format_price($product['price']) ?></span>
                    <?php if ($product['original_price'] && $product['original_price'] > $product['price']): ?>
                        <span class="price-strike"><?= format_price($product['original_price']) ?></span>
                        <?php $pct = round((($product['original_price'] - $product['price']) / $product['original_price']) * 100); ?>
                        <span class="badge badge-discount">-<?= $pct ?>% OFF</span>
                    <?php endif; ?>
                    
                    <span style="font-size: 13px; color: var(--text-muted); margin-left: auto;">Inclusive of all luxury taxes</span>
                </div>

                <!-- Stock Status -->
                <div style="margin-bottom: 24px;">
                    <?php if ($product['stock'] > 5): ?>
                        <span class="badge badge-instock">✓ In Stock (<?= $product['stock'] ?> units available)</span>
                    <?php elseif ($product['stock'] > 0): ?>
                        <span class="badge badge-lowstock">⚠ Limited Stock (Only <?= $product['stock'] ?> remaining)</span>
                    <?php else: ?>
                        <span class="badge badge-outstock">✕ Vault Out of Stock</span>
                    <?php endif; ?>
                </div>

                <div class="product-desc-text">
                    <?= nl2br(htmlspecialchars($product['description'])) ?>
                </div>

                <!-- Purchase Form -->
                <?php if ($product['stock'] > 0): ?>
                    <form action="<?= base_url('cart.php') ?>" method="GET" class="product-buy-action-box">
                        <input type="hidden" name="action" value="add">
                        <input type="hidden" name="id" value="<?= $product['id'] ?>">

                        <div class="quantity-row">
                            <label class="form-label" style="margin-bottom: 0;">Quantity:</label>
                            <div class="quantity-control">
                                <button type="button" class="qty-btn qty-dec">&minus;</button>
                                <input type="number" name="qty" class="qty-input" value="1" min="1" max="<?= $product['stock'] ?>" readonly>
                                <button type="button" class="qty-btn qty-inc">&plus;</button>
                            </div>
                            <span style="font-size: 13px; color: var(--text-muted);">Max per order: <?= min(5, $product['stock']) ?></span>
                        </div>

                        <div class="product-btn-group">
                            <button type="submit" class="btn btn-gold btn-lg">
                                <span>🛍</span> Add to Shopping Bag
                            </button>
                            <a href="<?= base_url('checkout.php?direct_id=' . $product['id']) ?>" class="btn btn-outline-gold btn-lg">
                                Buy Now &rarr;
                            </a>
                        </div>
                    </form>
                <?php else: ?>
                    <div style="background: rgba(239, 68, 68, 0.1); border: 1px solid var(--danger); border-radius: var(--radius-md); padding: 18px; color: #fca5a5; margin-bottom: 30px;">
                        This limited edition reference is currently sold out. Contact our concierge to be placed on the waitlist.
                    </div>
                <?php endif; ?>

                <!-- Trust Guarantee Grid -->
                <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 14px; padding-top: 20px; border-top: 1px solid var(--border-card);">
                    <div style="font-size: 13px; color: var(--text-secondary); display: flex; align-items: center; gap: 8px;">
                        <span style="color: var(--gold-primary);">✓</span> 2-Year International Warranty
                    </div>
                    <div style="font-size: 13px; color: var(--text-secondary); display: flex; align-items: center; gap: 8px;">
                        <span style="color: var(--gold-primary);">✓</span> 100% Certified Authentic
                    </div>
                    <div style="font-size: 13px; color: var(--text-secondary); display: flex; align-items: center; gap: 8px;">
                        <span style="color: var(--gold-primary);">✓</span> Free Insured Courier
                    </div>
                    <div style="font-size: 13px; color: var(--text-secondary); display: flex; align-items: center; gap: 8px;">
                        <span style="color: var(--gold-primary);">✓</span> 30-Day Return Privilege
                    </div>
                </div>
            </div>
        </div>

        <!-- Specifications Table -->
        <div class="specs-table-card">
            <h3 style="font-size: 22px; color: var(--gold-primary); margin-bottom: 6px;">Technical Specifications</h3>
            <p style="color: var(--text-secondary); font-size: 14px;">Detailed horological blueprints and material composition.</p>
            
            <table class="specs-table">
                <tbody>
                    <tr>
                        <th>Movement Calibre</th>
                        <td><?= htmlspecialchars($product['movement'] ?? 'Precision Japanese Quartz') ?></td>
                    </tr>
                    <tr>
                        <th>Case Material</th>
                        <td><?= htmlspecialchars($product['case_material'] ?? '316L Surgical Stainless Steel') ?></td>
                    </tr>
                    <tr>
                        <th>Case Diameter</th>
                        <td><?= htmlspecialchars($product['case_diameter'] ?? '42mm') ?></td>
                    </tr>
                    <tr>
                        <th>Glass / Crystal</th>
                        <td><?= htmlspecialchars($product['glass_type'] ?? 'Anti-Reflective Sapphire Crystal') ?></td>
                    </tr>
                    <tr>
                        <th>Water Resistance</th>
                        <td><?= htmlspecialchars($product['water_resistance'] ?? '5 ATM (50m)') ?></td>
                    </tr>
                    <tr>
                        <th>Strap / Bracelet</th>
                        <td><?= htmlspecialchars($product['strap_material'] ?? 'Italian Leather') ?></td>
                    </tr>
                    <tr>
                        <th>Manufacturer Warranty</th>
                        <td><?= htmlspecialchars($product['warranty'] ?? '2 Years International') ?></td>
                    </tr>
                </tbody>
            </table>
        </div>

        <!-- Related Products -->
        <?php if (!empty($related_products)): ?>
            <div style="margin-top: 60px;">
                <div class="section-header">
                    <span class="section-subtitle">Complementary References</span>
                    <h2 class="section-title">You May Also Admire</h2>
                    <div class="section-divider"></div>
                </div>

                <div class="product-grid">
                    <?php foreach ($related_products as $rel): ?>
                        <div class="product-card">
                            <div class="product-img-box">
                                <a href="<?= base_url('product.php?id=' . $rel['id']) ?>">
                                    <img src="<?= base_url('assets/images/products/' . htmlspecialchars($rel['image'])) ?>" alt="<?= htmlspecialchars($rel['name']) ?>" loading="lazy">
                                </a>
                            </div>
                            <div class="product-details">
                                <div class="product-cat-tag"><?= htmlspecialchars($rel['category_name']) ?></div>
                                <h3 class="product-title">
                                    <a href="<?= base_url('product.php?id=' . $rel['id']) ?>"><?= htmlspecialchars($rel['name']) ?></a>
                                </h3>
                                <?= render_stars($rel['rating']) ?>
                                <div class="product-pricing">
                                    <span class="price-current"><?= format_price($rel['price']) ?></span>
                                </div>
                                <div class="product-actions">
                                    <a href="<?= base_url('product.php?id=' . $rel['id']) ?>" class="btn btn-secondary btn-sm">View Details</a>
                                    <a href="<?= base_url('cart.php?action=add&id=' . $rel['id'] . '&qty=1') ?>" class="btn btn-gold btn-sm">Add to Bag</a>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>
        <?php endif; ?>
    </div>
</section>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
