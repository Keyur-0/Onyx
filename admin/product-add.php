<?php
/**
 * ONYX Admin - Add New Watch Reference
 */
require_once __DIR__ . '/includes/auth_check.php';

$admin_page_title = 'Add New Timepiece | ONYX Admin';
$admin_page_heading = 'Atelier Creation: Add Timepiece';

$categories = get_all_categories($pdo);
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = sanitize($_POST['name'] ?? '');
    $category_id = (int)($_POST['category_id'] ?? 0);
    $price = (float)($_POST['price'] ?? 0);
    $original_price = !empty($_POST['original_price']) ? (float)$_POST['original_price'] : null;
    $stock = (int)($_POST['stock'] ?? 10);
    $description = sanitize($_POST['description'] ?? '');
    $movement = sanitize($_POST['movement'] ?? 'Swiss/Japanese Precision Quartz');
    $case_material = sanitize($_POST['case_material'] ?? '316L Surgical Stainless Steel');
    $case_diameter = sanitize($_POST['case_diameter'] ?? '42mm');
    $water_resistance = sanitize($_POST['water_resistance'] ?? '5 ATM (50m)');
    $strap_material = sanitize($_POST['strap_material'] ?? 'Genuine Italian Leather');
    $glass_type = sanitize($_POST['glass_type'] ?? 'Anti-Reflective Sapphire Crystal');
    $warranty = sanitize($_POST['warranty'] ?? '2 Years International Warranty');
    $is_featured = isset($_POST['is_featured']) ? 1 : 0;
    $is_bestseller = isset($_POST['is_bestseller']) ? 1 : 0;

    // Validation
    if (empty($name)) $errors[] = 'Watch Name is required.';
    if ($category_id <= 0) $errors[] = 'Please select a valid Category.';
    if ($price <= 0) $errors[] = 'Price must be greater than 0.';
    if ($stock < 0) $errors[] = 'Stock cannot be negative.';
    if (empty($description)) $errors[] = 'Description is required.';

    // Slug generation
    $base_slug = strtolower(trim(preg_replace('/[^A-Za-z0-9-]+/', '-', $name)));
    $slug = $base_slug . '-' . substr(bin2hex(random_bytes(2)), 0, 4);

    // Image Upload Handling
    $image_filename = 'watch_m1.svg'; // Default fallback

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
                $errors[] = 'Failed to upload product image to server.';
            }
        } else {
            $errors[] = 'Invalid image format. Supported formats: JPG, PNG, WEBP, SVG.';
        }
    } elseif (!empty($_POST['default_image'])) {
        $image_filename = sanitize($_POST['default_image']);
    }

    if (empty($errors)) {
        try {
            $stmt = $pdo->prepare("
                INSERT INTO products (
                    category_id, name, slug, description, price, original_price, stock,
                    image, movement, case_material, case_diameter, water_resistance,
                    strap_material, glass_type, warranty, is_featured, is_bestseller
                ) VALUES (
                    ?, ?, ?, ?, ?, ?, ?,
                    ?, ?, ?, ?, ?,
                    ?, ?, ?, ?, ?
                )
            ");
            $stmt->execute([
                $category_id, $name, $slug, $description, $price, $original_price, $stock,
                $image_filename, $movement, $case_material, $case_diameter, $water_resistance,
                $strap_material, $glass_type, $warranty, $is_featured, $is_bestseller
            ]);

            set_flash('success', "Reference '{$name}' created successfully!");
            header('Location: ' . base_url('admin/products.php'));
            exit;

        } catch (PDOException $e) {
            log_app_error("Error creating new product", $e);
            $errors[] = 'Database error: Could not insert timepiece.';
        }
    }
}

require_once __DIR__ . '/includes/header.php';
?>

<div class="admin-card" style="max-width: 900px; margin: 0 auto;">
    <div class="admin-card-header">
        <h3 class="admin-card-title">
            <span>+</span> Register New Watch Model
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

    <form action="<?= base_url('admin/product-add.php') ?>" method="POST" enctype="multipart/form-data">
        <div class="admin-form-grid">
            <div class="admin-form-group">
                <label class="admin-form-label">Timepiece Name *</label>
                <input type="text" name="name" required class="admin-form-control" placeholder="e.g. Onyx Chrono Stealth Rose" value="<?= htmlspecialchars($_POST['name'] ?? '') ?>">
            </div>

            <div class="admin-form-group">
                <label class="admin-form-label">Collection / Category *</label>
                <select name="category_id" required class="admin-form-control">
                    <option value="">-- Select Category --</option>
                    <?php foreach ($categories as $cat): ?>
                        <option value="<?= $cat['id'] ?>" <?= (isset($_POST['category_id']) && $_POST['category_id'] == $cat['id']) ? 'selected' : '' ?>>
                            <?= htmlspecialchars($cat['name']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
        </div>

        <div class="admin-form-grid">
            <div class="admin-form-group">
                <label class="admin-form-label">Selling Price (₹) *</label>
                <input type="number" step="0.01" name="price" required class="admin-form-control" placeholder="14995.00" value="<?= htmlspecialchars($_POST['price'] ?? '') ?>">
            </div>

            <div class="admin-form-group">
                <label class="admin-form-label">Original / Strikethrough Price (₹)</label>
                <input type="number" step="0.01" name="original_price" class="admin-form-control" placeholder="18995.00" value="<?= htmlspecialchars($_POST['original_price'] ?? '') ?>">
            </div>
        </div>

        <div class="admin-form-grid">
            <div class="admin-form-group">
                <label class="admin-form-label">Available Inventory / Stock *</label>
                <input type="number" name="stock" required min="0" class="admin-form-control" placeholder="10" value="<?= htmlspecialchars($_POST['stock'] ?? '12') ?>">
            </div>

            <div class="admin-form-group">
                <label class="admin-form-label">Upload Product Image (or choose default below)</label>
                <input type="file" name="product_image" class="admin-form-control image-file-input" data-preview-target="imagePreview" accept="image/*,.svg">
                <img id="imagePreview" src="" alt="Preview" style="display: none; height: 70px; margin-top: 10px; border-radius: 6px; border: 1px solid var(--adm-border); background: #0c0f16; padding: 4px;">
            </div>
        </div>

        <div class="admin-form-group">
            <label class="admin-form-label">Default Image Preset (if no file uploaded)</label>
            <select name="default_image" class="admin-form-control">
                <option value="watch_m1.svg">Men's Chrono Stealth (Dark DLC)</option>
                <option value="watch_m2.svg">Men's Royal Grandeur (Gold)</option>
                <option value="watch_m3.svg">Men's Aeronaut Aviator (Blue)</option>
                <option value="watch_m4.svg">Men's Vanguard Diver (Teal/Steel)</option>
                <option value="Woman_watch1.jpeg">Women's Celestia Rose Gold Mesh (JPEG)</option>
                <option value="watch_w2.svg">Women's Bella Diamond MOP</option>
                <option value="watch_s1.svg">Smartwatch Apex Connected AMOLED</option>
                <option value="watch_l1.svg">Luxury Flying Tourbillon Gold</option>
                <option value="watch_l2.svg">Luxury Sovereign Platinum Skeleton</option>
            </select>
        </div>

        <div class="admin-form-group">
            <label class="admin-form-label">Editorial Description *</label>
            <textarea name="description" required class="admin-form-control" rows="4" placeholder="Describe the horological engineering, materials, and design philosophy..."><?= htmlspecialchars($_POST['description'] ?? '') ?></textarea>
        </div>

        <h4 style="font-size: 15px; color: var(--adm-gold); margin: 24px 0 16px; border-bottom: 1px solid var(--adm-border); padding-bottom: 8px;">
            Technical Horological Specifications
        </h4>

        <div class="admin-form-grid">
            <div class="admin-form-group">
                <label class="admin-form-label">Movement Calibre</label>
                <input type="text" name="movement" class="admin-form-control" value="<?= htmlspecialchars($_POST['movement'] ?? 'Swiss Calibre Quartz 3-Hand') ?>">
            </div>

            <div class="admin-form-group">
                <label class="admin-form-label">Case Material</label>
                <input type="text" name="case_material" class="admin-form-control" value="<?= htmlspecialchars($_POST['case_material'] ?? '316L Surgical Stainless Steel') ?>">
            </div>
        </div>

        <div class="admin-form-grid">
            <div class="admin-form-group">
                <label class="admin-form-label">Case Diameter</label>
                <input type="text" name="case_diameter" class="admin-form-control" value="<?= htmlspecialchars($_POST['case_diameter'] ?? '42mm') ?>">
            </div>

            <div class="admin-form-group">
                <label class="admin-form-label">Water Resistance</label>
                <input type="text" name="water_resistance" class="admin-form-control" value="<?= htmlspecialchars($_POST['water_resistance'] ?? '5 ATM (50m)') ?>">
            </div>
        </div>

        <div class="admin-form-grid">
            <div class="admin-form-group">
                <label class="admin-form-label">Strap / Bracelet</label>
                <input type="text" name="strap_material" class="admin-form-control" value="<?= htmlspecialchars($_POST['strap_material'] ?? 'Genuine Italian Leather') ?>">
            </div>

            <div class="admin-form-group">
                <label class="admin-form-label">Glass Type</label>
                <input type="text" name="glass_type" class="admin-form-control" value="<?= htmlspecialchars($_POST['glass_type'] ?? 'Anti-Reflective Sapphire Crystal') ?>">
            </div>
        </div>

        <div class="admin-form-group">
            <label class="admin-form-label">Warranty Details</label>
            <input type="text" name="warranty" class="admin-form-control" value="<?= htmlspecialchars($_POST['warranty'] ?? '2 Years International Warranty') ?>">
        </div>

        <div style="display: flex; gap: 30px; margin: 20px 0 28px;">
            <label style="display: flex; align-items: center; gap: 8px; font-size: 14px; cursor: pointer;">
                <input type="checkbox" name="is_featured" value="1" <?= isset($_POST['is_featured']) ? 'checked' : '' ?> style="accent-color: var(--adm-gold);">
                Mark as Featured Timepiece
            </label>

            <label style="display: flex; align-items: center; gap: 8px; font-size: 14px; cursor: pointer;">
                <input type="checkbox" name="is_bestseller" value="1" <?= isset($_POST['is_bestseller']) ? 'checked' : '' ?> style="accent-color: var(--adm-gold);">
                Mark as Bestseller
            </label>
        </div>

        <div style="display: flex; gap: 16px;">
            <button type="submit" class="btn-adm btn-adm-primary" style="padding: 12px 28px; font-size: 14px;">
                Save &amp; Publish Timepiece
            </button>
            <a href="<?= base_url('admin/products.php') ?>" class="btn-adm btn-adm-secondary">
                Cancel
            </a>
        </div>
    </form>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
