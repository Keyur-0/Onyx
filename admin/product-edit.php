<?php
/**
 * ONYX Admin - Edit Timepiece Reference
 */
require_once __DIR__ . '/includes/auth_check.php';

$product_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
$product = null;

if ($product_id > 0) {
    try {
        $stmt = $pdo->prepare("SELECT * FROM products WHERE id = ?");
        $stmt->execute([$product_id]);
        $product = $stmt->fetch();
    } catch (PDOException $e) {
        log_app_error("Error loading product for edit ID $product_id", $e);
    }
}

if (!$product) {
    set_flash('error', 'Timepiece not found.');
    header('Location: ' . base_url('admin/products.php'));
    exit;
}

$admin_page_title = 'Edit Timepiece: ' . htmlspecialchars($product['name']) . ' | ONYX Admin';
$admin_page_heading = 'Modify Timepiece Reference';

$categories = get_all_categories($pdo);
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = sanitize($_POST['name'] ?? '');
    $category_id = (int)($_POST['category_id'] ?? 0);
    $price = (float)($_POST['price'] ?? 0);
    $original_price = !empty($_POST['original_price']) ? (float)$_POST['original_price'] : null;
    $stock = (int)($_POST['stock'] ?? 0);
    $description = sanitize($_POST['description'] ?? '');
    $movement = sanitize($_POST['movement'] ?? '');
    $case_material = sanitize($_POST['case_material'] ?? '');
    $case_diameter = sanitize($_POST['case_diameter'] ?? '');
    $water_resistance = sanitize($_POST['water_resistance'] ?? '');
    $strap_material = sanitize($_POST['strap_material'] ?? '');
    $glass_type = sanitize($_POST['glass_type'] ?? '');
    $warranty = sanitize($_POST['warranty'] ?? '');
    $is_featured = isset($_POST['is_featured']) ? 1 : 0;
    $is_bestseller = isset($_POST['is_bestseller']) ? 1 : 0;

    if (empty($name)) $errors[] = 'Watch Name is required.';
    if ($category_id <= 0) $errors[] = 'Please select a Category.';
    if ($price <= 0) $errors[] = 'Price must be greater than 0.';
    if ($stock < 0) $errors[] = 'Stock cannot be negative.';
    if (empty($description)) $errors[] = 'Description is required.';

    $image_filename = $product['image']; // Preserve existing

    if (isset($_FILES['product_image']) && $_FILES['product_image']['error'] === UPLOAD_ERR_OK) {
        $file_tmp = $_FILES['product_image']['tmp_name'];
        $file_name = $_FILES['product_image']['name'];
        $file_ext = strtolower(pathinfo($file_name, PATHINFO_EXTENSION));
        $allowed_exts = ['jpg', 'jpeg', 'png', 'webp', 'svg'];

        if (in_array($file_ext, $allowed_exts)) {
            $new_filename = 'upload_' . time() . '_' . bin2hex(random_bytes(3)) . '.' . $file_ext;
            $destination = __DIR__ . '/../../assets/images/products/' . $new_filename;

            if (move_uploaded_file($file_tmp, $destination)) {
                $image_filename = $new_filename;
            } else {
                $errors[] = 'Failed to upload new product image.';
            }
        } else {
            $errors[] = 'Invalid image format. Allowed: JPG, PNG, WEBP, SVG.';
        }
    }

    if (empty($errors)) {
        try {
            $up_stmt = $pdo->prepare("
                UPDATE products 
                SET category_id = ?, name = ?, description = ?, price = ?, original_price = ?, stock = ?,
                    image = ?, movement = ?, case_material = ?, case_diameter = ?, water_resistance = ?,
                    strap_material = ?, glass_type = ?, warranty = ?, is_featured = ?, is_bestseller = ?
                WHERE id = ?
            ");
            $up_stmt->execute([
                $category_id, $name, $description, $price, $original_price, $stock,
                $image_filename, $movement, $case_material, $case_diameter, $water_resistance,
                $strap_material, $glass_type, $warranty, $is_featured, $is_bestseller,
                $product['id']
            ]);

            set_flash('success', "Reference '{$name}' has been updated successfully.");
            header('Location: ' . base_url('admin/products.php'));
            exit;

        } catch (PDOException $e) {
            log_app_error("Error updating product ID {$product['id']}", $e);
            $errors[] = 'Failed to update timepiece.';
        }
    }
}

require_once __DIR__ . '/includes/header.php';
?>

<div class="admin-card" style="max-width: 900px; margin: 0 auto;">
    <div class="admin-card-header">
        <h3 class="admin-card-title">
            <span>✎</span> Edit Reference: <?= htmlspecialchars($product['name']) ?>
        </h3>
        <a href="<?= base_url('admin/products.php') ?>" class="btn-adm btn-adm-secondary">
            &larr; Back to Catalog
        </a>
    </div>

    <?php if (!empty($errors)): ?>
        <div style="background: rgba(239, 68, 68, 0.12); border: 1px solid var(--adm-danger); border-radius: 6px; padding: 14px 18px; margin-bottom: 24px; color: #fca5a5; font-size: 13.5px;">
            <?php foreach ($errors as $err): ?>
                <div>&bull; <?= htmlspecialchars($err) ?></div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>

    <form action="<?= base_url('admin/product-edit.php?id=' . $product['id']) ?>" method="POST" enctype="multipart/form-data">
        <div class="admin-form-grid">
            <div class="admin-form-group">
                <label class="admin-form-label">Timepiece Name *</label>
                <input type="text" name="name" required class="admin-form-control" value="<?= htmlspecialchars($_POST['name'] ?? $product['name']) ?>">
            </div>

            <div class="admin-form-group">
                <label class="admin-form-label">Collection / Category *</label>
                <select name="category_id" required class="admin-form-control">
                    <?php foreach ($categories as $cat): ?>
                        <option value="<?= $cat['id'] ?>" <?= (($product['category_id'] == $cat['id'])) ? 'selected' : '' ?>>
                            <?= htmlspecialchars($cat['name']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
        </div>

        <div class="admin-form-grid">
            <div class="admin-form-group">
                <label class="admin-form-label">Selling Price (₹) *</label>
                <input type="number" step="0.01" name="price" required class="admin-form-control" value="<?= htmlspecialchars($_POST['price'] ?? $product['price']) ?>">
            </div>

            <div class="admin-form-group">
                <label class="admin-form-label">Original / Strikethrough Price (₹)</label>
                <input type="number" step="0.01" name="original_price" class="admin-form-control" value="<?= htmlspecialchars($_POST['original_price'] ?? $product['original_price'] ?? '') ?>">
            </div>
        </div>

        <div class="admin-form-grid">
            <div class="admin-form-group">
                <label class="admin-form-label">Available Inventory / Stock *</label>
                <input type="number" name="stock" required min="0" class="admin-form-control" value="<?= htmlspecialchars($_POST['stock'] ?? $product['stock']) ?>">
            </div>

            <div class="admin-form-group">
                <label class="admin-form-label">Replace Product Image (Optional)</label>
                <input type="file" name="product_image" class="admin-form-control image-file-input" data-preview-target="editImagePreview" accept="image/*,.svg">
                <div style="display: flex; align-items: center; gap: 12px; margin-top: 10px;">
                    <img id="editImagePreview" src="<?= base_url('assets/images/products/' . htmlspecialchars($product['image'])) ?>" alt="Current Image" style="height: 60px; border-radius: 6px; border: 1px solid var(--adm-border); background: #0c0f16; padding: 4px;">
                    <span style="font-size: 12px; color: var(--adm-text-muted);">Current Asset: <code><?= htmlspecialchars($product['image']) ?></code></span>
                </div>
            </div>
        </div>

        <div class="admin-form-group">
            <label class="admin-form-label">Editorial Description *</label>
            <textarea name="description" required class="admin-form-control" rows="4"><?= htmlspecialchars($_POST['description'] ?? $product['description']) ?></textarea>
        </div>

        <h4 style="font-size: 15px; color: var(--adm-gold); margin: 24px 0 16px; border-bottom: 1px solid var(--adm-border); padding-bottom: 8px;">
            Technical Specifications
        </h4>

        <div class="admin-form-grid">
            <div class="admin-form-group">
                <label class="admin-form-label">Movement Calibre</label>
                <input type="text" name="movement" class="admin-form-control" value="<?= htmlspecialchars($_POST['movement'] ?? $product['movement']) ?>">
            </div>

            <div class="admin-form-group">
                <label class="admin-form-label">Case Material</label>
                <input type="text" name="case_material" class="admin-form-control" value="<?= htmlspecialchars($_POST['case_material'] ?? $product['case_material']) ?>">
            </div>
        </div>

        <div class="admin-form-grid">
            <div class="admin-form-group">
                <label class="admin-form-label">Case Diameter</label>
                <input type="text" name="case_diameter" class="admin-form-control" value="<?= htmlspecialchars($_POST['case_diameter'] ?? $product['case_diameter']) ?>">
            </div>

            <div class="admin-form-group">
                <label class="admin-form-label">Water Resistance</label>
                <input type="text" name="water_resistance" class="admin-form-control" value="<?= htmlspecialchars($_POST['water_resistance'] ?? $product['water_resistance']) ?>">
            </div>
        </div>

        <div class="admin-form-grid">
            <div class="admin-form-group">
                <label class="admin-form-label">Strap / Bracelet</label>
                <input type="text" name="strap_material" class="admin-form-control" value="<?= htmlspecialchars($_POST['strap_material'] ?? $product['strap_material']) ?>">
            </div>

            <div class="admin-form-group">
                <label class="admin-form-label">Glass Type</label>
                <input type="text" name="glass_type" class="admin-form-control" value="<?= htmlspecialchars($_POST['glass_type'] ?? $product['glass_type']) ?>">
            </div>
        </div>

        <div class="admin-form-group">
            <label class="admin-form-label">Warranty Details</label>
            <input type="text" name="warranty" class="admin-form-control" value="<?= htmlspecialchars($_POST['warranty'] ?? $product['warranty']) ?>">
        </div>

        <div style="display: flex; gap: 30px; margin: 20px 0 28px;">
            <label style="display: flex; align-items: center; gap: 8px; font-size: 14px; cursor: pointer;">
                <input type="checkbox" name="is_featured" value="1" <?= ((isset($_POST['is_featured']) && $_POST['is_featured'] == 1) || (!isset($_POST['is_featured']) && $product['is_featured'] == 1)) ? 'checked' : '' ?> style="accent-color: var(--adm-gold);">
                Featured Timepiece
            </label>

            <label style="display: flex; align-items: center; gap: 8px; font-size: 14px; cursor: pointer;">
                <input type="checkbox" name="is_bestseller" value="1" <?= ((isset($_POST['is_bestseller']) && $_POST['is_bestseller'] == 1) || (!isset($_POST['is_bestseller']) && $product['is_bestseller'] == 1)) ? 'checked' : '' ?> style="accent-color: var(--adm-gold);">
                Bestseller
            </label>
        </div>

        <div style="display: flex; gap: 16px;">
            <button type="submit" class="btn-adm btn-adm-primary" style="padding: 12px 28px; font-size: 14px;">
                Update Reference
            </button>
            <a href="<?= base_url('admin/products.php') ?>" class="btn-adm btn-adm-secondary">
                Cancel
            </a>
        </div>
    </form>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
