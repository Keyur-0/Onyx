<?php
/**
 * ONYX Watch Store - Shop / Catalog Listing Page
 */
require_once __DIR__ . '/includes/db.php';
require_once __DIR__ . '/includes/functions.php';

$page_title = 'Explore Collections | ONYX Haute Horlogerie';

// Get Filter Parameters
$category_slug = sanitize($_GET['category'] ?? '');
$search_query = sanitize($_GET['search'] ?? '');
$min_price = isset($_GET['min_price']) && is_numeric($_GET['min_price']) ? (float)$_GET['min_price'] : 0;
$max_price = isset($_GET['max_price']) && is_numeric($_GET['max_price']) ? (float)$_GET['max_price'] : 150000;
$sort = sanitize($_GET['sort'] ?? 'featured');
$page = isset($_GET['page']) && is_numeric($_GET['page']) ? max(1, (int)$_GET['page']) : 1;
$per_page = 9;
$offset = ($page - 1) * $per_page;

// Categories for sidebar
$categories = get_all_categories($pdo);
$selected_category = null;

// Build SQL Query with Prepared Statements
$where_clauses = ["1=1"];
$params = [];

if (!empty($category_slug)) {
    $where_clauses[] = "c.slug = ?";
    $params[] = $category_slug;

    foreach ($categories as $cat) {
        if ($cat['slug'] === $category_slug) {
            $selected_category = $cat;
            $page_title = $cat['name'] . ' | ONYX Watches';
            break;
        }
    }
}

if (!empty($search_query)) {
    $where_clauses[] = "(p.name LIKE ? OR p.description LIKE ? OR p.movement LIKE ?)";
    $like_term = "%$search_query%";
    $params[] = $like_term;
    $params[] = $like_term;
    $params[] = $like_term;
}

if ($min_price > 0) {
    $where_clauses[] = "p.price >= ?";
    $params[] = $min_price;
}

if ($max_price < 150000) {
    $where_clauses[] = "p.price <= ?";
    $params[] = $max_price;
}

$where_sql = implode(' AND ', $where_clauses);

// Determine Order By Clause
switch ($sort) {
    case 'price_asc':
        $order_sql = "p.price ASC";
        break;
    case 'price_desc':
        $order_sql = "p.price DESC";
        break;
    case 'rating':
        $order_sql = "p.rating DESC, p.review_count DESC";
        break;
    case 'newest':
        $order_sql = "p.created_at DESC";
        break;
    default:
        $order_sql = "p.is_featured DESC, p.rating DESC";
        break;
}

// Count Total Matching Products
try {
    $count_sql = "
        SELECT COUNT(*) 
        FROM products p 
        LEFT JOIN categories c ON p.category_id = c.id 
        WHERE $where_sql
    ";
    $count_stmt = $pdo->prepare($count_sql);
    $count_stmt->execute($params);
    $total_products = (int)$count_stmt->fetchColumn();

    $total_pages = ceil($total_products / $per_page);

    // Fetch Products for Current Page
    $prod_sql = "
        SELECT p.*, c.name AS category_name, c.slug AS category_slug 
        FROM products p 
        LEFT JOIN categories c ON p.category_id = c.id 
        WHERE $where_sql 
        ORDER BY $order_sql 
        LIMIT ? OFFSET ?
    ";
    $prod_stmt = $pdo->prepare($prod_sql);
    
    // Bind all filter params + limit/offset as integers
    $bind_idx = 1;
    foreach ($params as $p_val) {
        $prod_stmt->bindValue($bind_idx++, $p_val);
    }
    $prod_stmt->bindValue($bind_idx++, $per_page, PDO::PARAM_INT);
    $prod_stmt->bindValue($bind_idx++, $offset, PDO::PARAM_INT);

    $prod_stmt->execute();
    $products = $prod_stmt->fetchAll();
} catch (PDOException $e) {
    log_app_error("Error fetching shop products", $e);
    $products = [];
    $total_products = 0;
    $total_pages = 1;
}

require_once __DIR__ . '/includes/header.php';
?>

<!-- Shop Header Banner -->
<section style="background: radial-gradient(circle at 50% 30%, #151a24 0%, #0a0c10 80%); padding: 50px 0 40px; border-bottom: 1px solid var(--border-subtle); text-align: center;">
    <div class="container">
        <span class="section-subtitle">The Complete Atelier</span>
        <h1 class="section-title" style="font-size: 36px;">
            <?= $selected_category ? htmlspecialchars($selected_category['name']) : 'ONYX Watch Collection' ?>
        </h1>
        <p class="section-desc">
            <?= $selected_category ? htmlspecialchars($selected_category['description']) : 'Explore our comprehensive portfolio of precision chronographs, titanium smartwatches, and haute horlogerie tourbillons.' ?>
        </p>
    </div>
</section>

<!-- Shop Main Content -->
<section class="container">
    <div class="shop-layout">
        <!-- Sidebar Filter Form -->
        <aside class="shop-sidebar">
            <form action="<?= base_url('shop.php') ?>" method="GET" id="shopFilterForm">
                <?php if (!empty($search_query)): ?>
                    <input type="hidden" name="search" value="<?= htmlspecialchars($search_query) ?>">
                <?php endif; ?>

                <!-- Category Filter -->
                <div class="filter-group">
                    <h4 class="filter-title">Categories</h4>
                    <ul class="filter-list">
                        <li class="filter-item">
                            <label>
                                <span>
                                    <input type="radio" name="category" value="" <?= empty($category_slug) ? 'checked' : '' ?> onchange="this.form.submit();"> All Timepieces
                                </span>
                            </label>
                        </li>
                        <?php foreach ($categories as $cat): ?>
                            <li class="filter-item">
                                <label>
                                    <span>
                                        <input type="radio" name="category" value="<?= htmlspecialchars($cat['slug']) ?>" <?= ($category_slug === $cat['slug']) ? 'checked' : '' ?> onchange="this.form.submit();">
                                        <?= htmlspecialchars($cat['name']) ?>
                                    </span>
                                </label>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                </div>

                <!-- Price Range Filter -->
                <div class="filter-group">
                    <h4 class="filter-title">Price Range (₹)</h4>
                    <div class="price-range-inputs">
                        <input type="number" name="min_price" id="priceMinInput" class="price-input-box" placeholder="Min" value="<?= $min_price > 0 ? (int)$min_price : '' ?>" min="0" step="500">
                        <span style="color: var(--text-muted);">-</span>
                        <input type="number" name="max_price" id="priceMaxInput" class="price-input-box" placeholder="Max" value="<?= $max_price < 150000 ? (int)$max_price : '' ?>" min="1000" step="500">
                    </div>
                    <button type="submit" class="btn btn-secondary btn-sm btn-block" style="margin-top: 12px;">Apply Price</button>
                </div>

                <!-- Reset Filters -->
                <?php if (!empty($category_slug) || !empty($search_query) || $min_price > 0 || $max_price < 150000): ?>
                    <div class="filter-group">
                        <a href="<?= base_url('shop.php') ?>" class="btn btn-outline-gold btn-sm btn-block">Clear All Filters</a>
                    </div>
                <?php endif; ?>
            </form>
        </aside>

        <!-- Product Grid & Toolbar Area -->
        <main>
            <div class="shop-top-bar">
                <div class="result-count">
                    Showing <strong><?= count($products) ?></strong> of <strong><?= $total_products ?></strong> timepieces
                    <?php if (!empty($search_query)): ?>
                        for "<em><?= htmlspecialchars($search_query) ?></em>"
                    <?php endif; ?>
                </div>

                <div class="shop-sort-wrap">
                    <label for="sortSelect" style="font-size: 13.5px; color: var(--text-secondary);">Sort By:</label>
                    <select name="sort" id="sortSelect" class="sort-select" form="shopFilterForm">
                        <option value="featured" <?= ($sort === 'featured') ? 'selected' : '' ?>>Featured &amp; Rating</option>
                        <option value="price_asc" <?= ($sort === 'price_asc') ? 'selected' : '' ?>>Price: Low to High</option>
                        <option value="price_desc" <?= ($sort === 'price_desc') ? 'selected' : '' ?>>Price: High to Low</option>
                        <option value="rating" <?= ($sort === 'rating') ? 'selected' : '' ?>>Customer Rating</option>
                        <option value="newest" <?= ($sort === 'newest') ? 'selected' : '' ?>>Newest Arrivals</option>
                    </select>
                </div>
            </div>

            <!-- Product Grid -->
            <?php if (empty($products)): ?>
                <div style="background: var(--bg-card); border: 1px solid var(--border-card); border-radius: var(--radius-lg); padding: 60px 30px; text-align: center;">
                    <div style="font-size: 48px; margin-bottom: 16px;">⏱</div>
                    <h3 style="font-size: 22px; color: #fff; margin-bottom: 10px;">No Timepieces Found</h3>
                    <p style="color: var(--text-secondary); max-width: 450px; margin: 0 auto 24px;">
                        We could not find any models matching your selected criteria. Try adjusting your search query or price filters.
                    </p>
                    <a href="<?= base_url('shop.php') ?>" class="btn btn-gold">View All Watches</a>
                </div>
            <?php else: ?>
                <div class="product-grid">
                    <?php foreach ($products as $prod): ?>
                        <div class="product-card">
                            <div class="product-badge-wrap">
                                <?php if ($prod['is_featured']): ?>
                                    <span class="badge badge-featured">Featured</span>
                                <?php endif; ?>
                                <?php if ($prod['is_bestseller']): ?>
                                    <span class="badge badge-bestseller">Bestseller</span>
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

                <!-- Pagination -->
                <?php if ($total_pages > 1): ?>
                    <div class="pagination-wrap">
                        <?php
                        $query_params = $_GET;
                        for ($p = 1; $p <= $total_pages; $p++):
                            $query_params['page'] = $p;
                            $page_link = '?' . http_build_query($query_params);
                        ?>
                            <a href="<?= $page_link ?>" class="page-btn <?= ($p === $page) ? 'active' : '' ?>">
                                <?= $p ?>
                            </a>
                        <?php endfor; ?>
                    </div>
                <?php endif; ?>
            <?php endif; ?>
        </main>
    </div>
</section>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
