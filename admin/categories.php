<?php
/**
 * ONYX Admin - Categories Management CRUD
 */
require_once __DIR__ . '/includes/auth_check.php';

$admin_page_title = 'Category Management | ONYX Admin';
$admin_page_heading = 'Atelier Collection Categories';

$edit_id = isset($_GET['edit']) ? (int)$_GET['edit'] : 0;
$edit_category = null;
$errors = [];

// Handle Add / Edit Category Submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    $name = sanitize($_POST['name'] ?? '');
    $description = sanitize($_POST['description'] ?? '');
    $image = sanitize($_POST['image'] ?? 'cat_men.svg');
    $display_order = (int)($_POST['display_order'] ?? 0);

    if (empty($name)) {
        $errors[] = 'Category name is required.';
    }

    $slug = strtolower(trim(preg_replace('/[^A-Za-z0-9-]+/', '-', $name)));

    if (empty($errors)) {
        if ($action === 'create') {
            try {
                $stmt = $pdo->prepare("
                    INSERT INTO categories (name, slug, description, image, display_order)
                    VALUES (?, ?, ?, ?, ?)
                ");
                $stmt->execute([$name, $slug, $description, $image, $display_order]);
                set_flash('success', "Category '{$name}' created successfully.");
                header('Location: ' . base_url('admin/categories.php'));
                exit;
            } catch (PDOException $e) {
                log_app_error("Error creating category", $e);
                $errors[] = 'Category with this name or slug already exists.';
            }
        } elseif ($action === 'update') {
            $cat_id = (int)($_POST['category_id'] ?? 0);
            try {
                $stmt = $pdo->prepare("
                    UPDATE categories 
                    SET name = ?, slug = ?, description = ?, image = ?, display_order = ? 
                    WHERE id = ?
                ");
                $stmt->execute([$name, $slug, $description, $image, $display_order, $cat_id]);
                set_flash('success', "Category '{$name}' updated successfully.");
                header('Location: ' . base_url('admin/categories.php'));
                exit;
            } catch (PDOException $e) {
                log_app_error("Error updating category ID $cat_id", $e);
                $errors[] = 'Failed to update category.';
            }
        }
    }
}

// Handle Delete Category
if (isset($_GET['delete'])) {
    $del_id = (int)$_GET['delete'];
    try {
        // Check product count
        $cnt_stmt = $pdo->prepare("SELECT COUNT(*) FROM products WHERE category_id = ?");
        $cnt_stmt->execute([$del_id]);
        $prod_count = $cnt_stmt->fetchColumn();

        if ($prod_count > 0) {
            set_flash('error', "Cannot delete category: Contains {$prod_count} timepiece references. Please reassign them first.");
        } else {
            $pdo->prepare("DELETE FROM categories WHERE id = ?")->execute([$del_id]);
            set_flash('info', 'Category deleted successfully.');
        }
        header('Location: ' . base_url('admin/categories.php'));
        exit;
    } catch (PDOException $e) {
        log_app_error("Error deleting category ID $del_id", $e);
    }
}

// If editing, fetch category
if ($edit_id > 0) {
    $edit_stmt = $pdo->prepare("SELECT * FROM categories WHERE id = ?");
    $edit_stmt->execute([$edit_id]);
    $edit_category = $edit_stmt->fetch();
}

// Fetch all categories with product counts
try {
    $stmt = $pdo->query("
        SELECT c.*, COUNT(p.id) AS product_count 
        FROM categories c 
        LEFT JOIN products p ON c.id = p.category_id 
        GROUP BY c.id 
        ORDER BY c.display_order ASC, c.name ASC
    ");
    $categories = $stmt->fetchAll();
} catch (PDOException $e) {
    log_app_error("Error fetching categories list", $e);
    $categories = [];
}

require_once __DIR__ . '/includes/header.php';
?>

<div style="display: grid; grid-template-columns: 1fr 380px; gap: 30px; align-items: start;">
    <!-- Left Column: Categories List -->
    <div class="admin-card">
        <div class="admin-card-header">
            <h3 class="admin-card-title">
                <span>📁</span> Active Collections (<?= count($categories) ?>)
            </h3>
        </div>

        <div class="table-responsive">
            <table class="admin-table">
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Banner</th>
                        <th>Name &amp; Slug</th>
                        <th>Description</th>
                        <th>Products</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($categories as $cat): ?>
                        <tr>
                            <td><code>#<?= $cat['id'] ?></code></td>
                            <td>
                                <img src="<?= base_url('assets/images/banners/' . htmlspecialchars($cat['image'])) ?>" alt="" style="width: 60px; height: 38px; object-fit: cover; border-radius: 4px; border: 1px solid var(--adm-border);">
                            </td>
                            <td>
                                <strong style="color: var(--adm-text);"><?= htmlspecialchars($cat['name']) ?></strong>
                                <div style="font-size: 11px; color: var(--adm-text-muted);">
                                    <code><?= htmlspecialchars($cat['slug']) ?></code>
                                </div>
                            </td>
                            <td style="font-size: 12.5px; color: var(--adm-text-muted); max-width: 250px;">
                                <?= htmlspecialchars(substr($cat['description'] ?? '', 0, 80)) ?>...
                            </td>
                            <td>
                                <span class="badge badge-gold" style="font-weight: 700;">
                                    <?= $cat['product_count'] ?> items
                                </span>
                            </td>
                            <td>
                                <div class="action-btns">
                                    <a href="<?= base_url('admin/categories.php?edit=' . $cat['id']) ?>" class="btn-adm btn-adm-secondary" title="Edit">
                                        ✎
                                    </a>
                                    <a href="<?= base_url('admin/categories.php?delete=' . $cat['id']) ?>" class="btn-adm btn-adm-danger confirm-delete" data-item-name="<?= htmlspecialchars($cat['name']) ?>" title="Delete">
                                        🗑
                                    </a>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>

    <!-- Right Column: Add / Edit Form -->
    <div class="admin-card">
        <div class="admin-card-header">
            <h3 class="admin-card-title">
                <?= $edit_category ? '✎ Edit Category' : '+ Add New Category' ?>
            </h3>
            <?php if ($edit_category): ?>
                <a href="<?= base_url('admin/categories.php') ?>" class="btn-adm btn-adm-secondary btn-sm">
                    Cancel
                </a>
            <?php endif; ?>
        </div>

        <?php if (!empty($errors)): ?>
            <div style="background: rgba(239, 68, 68, 0.12); border: 1px solid var(--adm-danger); border-radius: 6px; padding: 10px 14px; margin-bottom: 16px; color: #fca5a5; font-size: 13px;">
                <?php foreach ($errors as $err): ?>
                    <div>&bull; <?= htmlspecialchars($err) ?></div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>

        <form action="<?= base_url('admin/categories.php') ?>" method="POST">
            <input type="hidden" name="action" value="<?= $edit_category ? 'update' : 'create' ?>">
            <?php if ($edit_category): ?>
                <input type="hidden" name="category_id" value="<?= $edit_category['id'] ?>">
            <?php endif; ?>

            <div class="admin-form-group">
                <label class="admin-form-label">Category Name *</label>
                <input type="text" name="name" required class="admin-form-control" placeholder="e.g. Vintage Aviators" value="<?= htmlspecialchars($edit_category['name'] ?? '') ?>">
            </div>

            <div class="admin-form-group">
                <label class="admin-form-label">Description</label>
                <textarea name="description" class="admin-form-control" rows="3" placeholder="Brief overview of this collection category..."><?= htmlspecialchars($edit_category['description'] ?? '') ?></textarea>
            </div>

            <div class="admin-form-group">
                <label class="admin-form-label">Banner Image Preset</label>
                <select name="image" class="admin-form-control">
                    <option value="cat_men.svg" <?= (isset($edit_category['image']) && $edit_category['image'] === 'cat_men.svg') ? 'selected' : '' ?>>Men's Collection Theme (Dark Gold)</option>
                    <option value="cat_women.svg" <?= (isset($edit_category['image']) && $edit_category['image'] === 'cat_women.svg') ? 'selected' : '' ?>>Women's Collection Theme (Rose Gold)</option>
                    <option value="cat_smart.svg" <?= (isset($edit_category['image']) && $edit_category['image'] === 'cat_smart.svg') ? 'selected' : '' ?>>Smartwatch Theme (Cyan AMOLED)</option>
                    <option value="cat_luxury.svg" <?= (isset($edit_category['image']) && $edit_category['image'] === 'cat_luxury.svg') ? 'selected' : '' ?>>Limited Tourbillon Theme (Platinum)</option>
                </select>
            </div>

            <div class="admin-form-group">
                <label class="admin-form-label">Display Order Index</label>
                <input type="number" name="display_order" class="admin-form-control" value="<?= htmlspecialchars($edit_category['display_order'] ?? '0') ?>">
            </div>

            <button type="submit" class="btn-adm btn-adm-primary" style="width: 100%; padding: 12px; font-size: 13.5px; margin-top: 10px;">
                <?= $edit_category ? 'Save Category Changes' : 'Create Category' ?>
            </button>
        </form>
    </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
