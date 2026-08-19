<?php
/**
 * ONYX Admin - Products Catalog Management
 */
require_once __DIR__ . '/includes/auth_check.php';

$admin_page_title = 'Product Management | ONYX Admin';
$admin_page_heading = 'Timepiece Catalog Management';

$cat_filter = isset($_GET['category_id']) && is_numeric($_GET['category_id']) ? (int)$_GET['category_id'] : 0;

try {
    $categories = get_all_categories($pdo);

    if ($cat_filter > 0) {
        $stmt = $pdo->prepare("
            SELECT p.*, c.name AS category_name 
            FROM products p 
            LEFT JOIN categories c ON p.category_id = c.id 
            WHERE p.category_id = ? 
            ORDER BY p.id DESC
        ");
        $stmt->execute([$cat_filter]);
    } else {
        $stmt = $pdo->query("
            SELECT p.*, c.name AS category_name 
            FROM products p 
            LEFT JOIN categories c ON p.category_id = c.id 
            ORDER BY p.id DESC
        ");
    }
    $products = $stmt->fetchAll();
} catch (PDOException $e) {
    log_app_error("Error fetching admin products", $e);
    $products = [];
    $categories = [];
}

require_once __DIR__ . '/includes/header.php';
?>

<div class="admin-card">
    <div class="admin-card-header">
        <h3 class="admin-card-title">
            <span>⏱</span> Catalog (<?= count($products) ?> References)
        </h3>
        <a href="<?= base_url('admin/product-add.php') ?>" class="btn-adm btn-adm-primary">
            + Add New Reference
        </a>
    </div>

    <!-- Filter & Search Toolbar -->
    <div style="display: flex; justify-content: space-between; align-items: center; gap: 16px; margin-bottom: 24px; flex-wrap: wrap;">
        <div style="flex: 1; max-width: 380px;">
            <input type="text" data-table-search="productTable" class="admin-form-control" placeholder="Search references by name, movement, or price...">
        </div>

        <form action="<?= base_url('admin/products.php') ?>" method="GET" style="display: flex; align-items: center; gap: 10px;">
            <label style="font-size: 13px; color: var(--adm-text-muted);">Category:</label>
            <select name="category_id" class="status-select" onchange="this.form.submit();">
                <option value="0">All Categories</option>
                <?php foreach ($categories as $cat): ?>
                    <option value="<?= $cat['id'] ?>" <?= ($cat_filter == $cat['id']) ? 'selected' : '' ?>>
                        <?= htmlspecialchars($cat['name']) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </form>
    </div>

    <!-- Products Table -->
    <div class="table-responsive">
        <table class="admin-table" id="productTable">
            <thead>
                <tr>
                    <th>ID</th>
                    <th>Image</th>
                    <th>Name &amp; Movement</th>
                    <th>Category</th>
                    <th>Price</th>
                    <th>Stock</th>
                    <th>Flags</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($products)): ?>
                    <tr>
                        <td colspan="8" style="text-align: center; color: var(--adm-text-muted); padding: 40px;">No timepiece references found in this category.</td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($products as $p): ?>
                        <tr>
                            <td><code>#<?= $p['id'] ?></code></td>
                            <td>
                                <img src="<?= base_url('assets/images/products/' . htmlspecialchars($p['image'])) ?>" alt="" class="admin-table-thumb">
                            </td>
                            <td>
                                <strong style="color: var(--adm-text); font-size: 14px;"><?= htmlspecialchars($p['name']) ?></strong>
                                <div style="font-size: 12px; color: var(--adm-text-muted); margin-top: 2px;">
                                    <?= htmlspecialchars($p['movement'] ?? 'Quartz') ?>
                                </div>
                            </td>
                            <td>
                                <span style="font-size: 13px; color: var(--adm-gold);">
                                    <?= htmlspecialchars($p['category_name']) ?>
                                </span>
                            </td>
                            <td>
                                <strong style="color: #fff;"><?= format_price($p['price']) ?></strong>
                                <?php if ($p['original_price'] && $p['original_price'] > $p['price']): ?>
                                    <div style="font-size: 11px; color: var(--adm-text-muted); text-decoration: line-through;">
                                        <?= format_price($p['original_price']) ?>
                                    </div>
                                <?php endif; ?>
                            </td>
                            <td>
                                <?php if ($p['stock'] > 5): ?>
                                    <span class="badge badge-instock"><?= $p['stock'] ?> units</span>
                                <?php elseif ($p['stock'] > 0): ?>
                                    <span class="badge badge-lowstock">Only <?= $p['stock'] ?></span>
                                <?php else: ?>
                                    <span class="badge badge-outstock">0 stock</span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <div style="display: flex; gap: 4px; flex-wrap: wrap;">
                                    <?php if ($p['is_featured']): ?>
                                        <span class="badge badge-featured" style="font-size: 10px;">Featured</span>
                                    <?php endif; ?>
                                    <?php if ($p['is_bestseller']): ?>
                                        <span class="badge badge-bestseller" style="font-size: 10px;">Bestseller</span>
                                    <?php endif; ?>
                                </div>
                            </td>
                            <td>
                                <div class="action-btns">
                                    <a href="<?= base_url('product.php?id=' . $p['id']) ?>" target="_blank" class="btn-adm btn-adm-secondary" title="View in Storefront">
                                        👁
                                    </a>
                                    <a href="<?= base_url('admin/product-edit.php?id=' . $p['id']) ?>" class="btn-adm btn-adm-secondary" title="Edit">
                                        ✎ Edit
                                    </a>
                                    <a href="<?= base_url('admin/product-delete.php?id=' . $p['id']) ?>" class="btn-adm btn-adm-danger confirm-delete" data-item-name="<?= htmlspecialchars($p['name']) ?>" title="Delete">
                                        🗑
                                    </a>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
