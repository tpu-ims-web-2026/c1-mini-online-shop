<?php
require 'config.php';
require_admin();

// Secure product image upload handler (type whitelist + MIME checks + max 1 MB)
function handle_image_upload($file_field, &$error_msg) {
    if (!isset($_FILES[$file_field]) || $_FILES[$file_field]['error'] === UPLOAD_ERR_NO_FILE) {
        return null; // No new file uploaded
    }

    $file = $_FILES[$file_field];
    if ($file['error'] !== UPLOAD_ERR_OK) {
        $error_msg = 'File upload failed (error code ' . (int)$file['error'] . ').';
        return false;
    }

    // Strict maximum size: 1 MB (1,048,576 bytes)
    if ($file['size'] <= 0 || $file['size'] > MAX_UPLOAD_BYTES) {
        $error_msg = 'Image size must be 1 MB or smaller.';
        return false;
    }

    // Extension whitelist (SVG upload disabled to prevent stored XSS)
    $allowed_ext = ['jpg', 'jpeg', 'png', 'gif', 'webp'];
    $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
    if (!in_array($ext, $allowed_ext, true)) {
        $error_msg = 'Only JPG, JPEG, PNG, GIF, and WEBP image files are allowed.';
        return false;
    }

    // Verify MIME type using getimagesize() and finfo (when available)
    $allowed_mime = ['image/jpeg', 'image/png', 'image/gif', 'image/webp'];
    $img_info = @getimagesize($file['tmp_name']);
    if ($img_info === false || !in_array($img_info['mime'], $allowed_mime, true)) {
        $error_msg = 'Uploaded file is not a valid image.';
        return false;
    }

    if (function_exists('finfo_open')) {
        $finfo = finfo_open(FILEINFO_MIME_TYPE);
        $detected_mime = $finfo ? finfo_file($finfo, $file['tmp_name']) : false;
        if ($finfo) {
            finfo_close($finfo);
        }
        if ($detected_mime !== false && !in_array($detected_mime, $allowed_mime, true)) {
            $error_msg = 'Uploaded file MIME type is not allowed.';
            return false;
        }
    }

    if (!is_dir(UPLOAD_DIR)) {
        mkdir(UPLOAD_DIR, 0755, true);
    }

    // Generate random safe filename to prevent collisions and path traversal
    $new_name = 'prod_' . bin2hex(random_bytes(8)) . '.' . $ext;
    $dest = UPLOAD_DIR . '/' . $new_name;

    if (!move_uploaded_file($file['tmp_name'], $dest)) {
        $error_msg = 'Could not save uploaded image to uploads/.';
        return false;
    }

    return $new_name;
}

// Generate URL-friendly slug from category name
function make_slug($name) {
    $slug = mb_strtolower(trim($name), 'UTF-8');
    $slug = str_replace(
        ['ı', 'ğ', 'ü', 'ş', 'ö', 'ç'],
        ['i', 'g', 'u', 's', 'o', 'c'],
        $slug
    );
    $slug = preg_replace('/[^a-z0-9]+/', '-', $slug);
    return trim($slug, '-');
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    // 1. Add category
    if ($action === 'add_category') {
        $cat_name = trim($_POST['cat_name'] ?? '');
        $cat_desc = trim($_POST['cat_desc'] ?? '');
        $slug = make_slug($cat_name);

        if ($cat_name === '' || mb_strlen($cat_name, 'UTF-8') < 2 || $slug === '') {
            set_flash('error', 'Category name must contain at least 2 valid characters.');
        } else {
            try {
                $stmt = $pdo->prepare('INSERT INTO categories (name, slug, description) VALUES (?, ?, ?)');
                $stmt->execute([$cat_name, $slug, $cat_desc]);
                set_flash('success', 'Category "' . $cat_name . '" added.');
            } catch (PDOException $e) {
                set_flash('error', 'Could not add category (it may already exist).');
            }
        }
        header('Location: admin.php');
        exit;
    }

    // 2. Delete category (RESTRICT prevents deleting categories that contain products)
    if ($action === 'delete_category') {
        $cat_id = (int)($_POST['category_id'] ?? 0);
        try {
            $stmt = $pdo->prepare('DELETE FROM categories WHERE id = ?');
            $stmt->execute([$cat_id]);
            set_flash('info', 'Category deleted.');
        } catch (PDOException $e) {
            set_flash('error', 'Cannot delete this category because it still contains products.');
        }
        header('Location: admin.php');
        exit;
    }

    // 3. Create or update product
    if ($action === 'save_product') {
        $edit_id = (int)($_POST['product_id'] ?? 0);
        $name = trim($_POST['name'] ?? '');
        $category_id = (int)($_POST['category_id'] ?? 0);
        $price = (float)($_POST['price'] ?? 0);
        $stock_raw = $_POST['stock'] ?? '';
        $stock = is_numeric($stock_raw) ? (int)$stock_raw : -1;
        $description = trim($_POST['description'] ?? '');

        if (
            mb_strlen($name, 'UTF-8') < 2 ||
            $category_id <= 0 ||
            $price <= 0 ||
            $stock < 0 ||
            mb_strlen($description, 'UTF-8') < 5
        ) {
            set_flash('error', 'Please fill in all product fields with valid values (description at least 5 characters).');
            header('Location: admin.php' . ($edit_id > 0 ? '?edit=' . $edit_id : ''));
            exit;
        }

        if (mb_strlen($description, 'UTF-8') > 500) {
            set_flash('error', 'Product description must be 500 characters or fewer.');
            header('Location: admin.php' . ($edit_id > 0 ? '?edit=' . $edit_id : ''));
            exit;
        }

        $upload_error = '';
        $uploaded_file = handle_image_upload('image', $upload_error);
        if ($uploaded_file === false) {
            set_flash('error', $upload_error);
            header('Location: admin.php' . ($edit_id > 0 ? '?edit=' . $edit_id : ''));
            exit;
        }

        try {
            if ($edit_id > 0) {
                if ($uploaded_file !== null) {
                    $stmt = $pdo->prepare(
                        'UPDATE products SET category_id = ?, name = ?, description = ?, price = ?, stock = ?, image = ? WHERE id = ?'
                    );
                    $stmt->execute([$category_id, $name, $description, $price, $stock, $uploaded_file, $edit_id]);
                } else {
                    $stmt = $pdo->prepare(
                        'UPDATE products SET category_id = ?, name = ?, description = ?, price = ?, stock = ? WHERE id = ?'
                    );
                    $stmt->execute([$category_id, $name, $description, $price, $stock, $edit_id]);
                }
                set_flash('success', 'Product "' . $name . '" updated.');
            } else {
                $img_name = $uploaded_file !== null ? $uploaded_file : 'no-image.svg';
                $stmt = $pdo->prepare(
                    'INSERT INTO products (category_id, name, description, price, stock, image) VALUES (?, ?, ?, ?, ?, ?)'
                );
                $stmt->execute([$category_id, $name, $description, $price, $stock, $img_name]);
                set_flash('success', 'Product "' . $name . '" added to store.');
            }
        } catch (PDOException $e) {
            set_flash('error', 'Could not save product. Please check the selected category and values.');
        }

        header('Location: admin.php');
        exit;
    }

    // 4. Quick stock update
    if ($action === 'update_stock') {
        $product_id = (int)($_POST['product_id'] ?? 0);
        $stock = max(0, (int)($_POST['stock'] ?? 0));
        try {
            $stmt = $pdo->prepare('UPDATE products SET stock = ? WHERE id = ?');
            $stmt->execute([$stock, $product_id]);
            set_flash('success', 'Stock updated to ' . $stock . '.');
        } catch (PDOException $e) {
            set_flash('error', 'Could not update stock.');
        }
        header('Location: admin.php');
        exit;
    }

    // 5. Delete product (RESTRICT keeps past orders intact)
    if ($action === 'delete_product') {
        $product_id = (int)($_POST['product_id'] ?? 0);
        try {
            $stmt = $pdo->prepare('DELETE FROM products WHERE id = ?');
            $stmt->execute([$product_id]);
            set_flash('info', 'Product deleted.');
        } catch (PDOException $e) {
            set_flash('error', 'Cannot delete a product that appears in past orders. Set its stock to 0 instead.');
        }
        header('Location: admin.php');
        exit;
    }
}

// Check edit mode (?edit=ID)
$edit_product = null;
$edit_id = (int)($_GET['edit'] ?? 0);
if ($edit_id > 0) {
    $es = $pdo->prepare('SELECT * FROM products WHERE id = ? LIMIT 1');
    $es->execute([$edit_id]);
    $edit_product = $es->fetch();
}

$categories = $pdo->query(
    'SELECT c.id, c.name, c.slug, COUNT(p.id) AS prod_count
     FROM categories c
     LEFT JOIN products p ON p.category_id = c.id
     GROUP BY c.id, c.name, c.slug
     ORDER BY c.id ASC'
)->fetchAll();

$products = $pdo->query(
    'SELECT p.*, c.name AS category_name
     FROM products p
     INNER JOIN categories c ON c.id = p.category_id
     ORDER BY p.id DESC'
)->fetchAll();

$pending_row = $pdo->query("SELECT COUNT(*) AS c FROM orders WHERE status = 'Pending'")->fetch();
$pending_count = (int)($pending_row['c'] ?? 0);

$low_stock_count = 0;
foreach ($products as $pr) {
    if ((int)$pr['stock'] <= 3) {
        $low_stock_count++;
    }
}

$page_title = 'Admin Products';
include 'header.php';
?>

<div class="page-head">
    <div>
        <h1>Admin Panel &mdash; Products &amp; Categories</h1>
        <p>Manage catalog items, upload product images (max 1 MB), and control stock levels.</p>
    </div>
    <a href="admin_orders.php" class="btn btn-dark">Manage Orders (<?php echo $pending_count; ?> Pending)</a>
</div>

<div class="stats-grid">
    <div class="stat-card"><span>Products</span><strong><?php echo count($products); ?></strong></div>
    <div class="stat-card"><span>Categories</span><strong><?php echo count($categories); ?></strong></div>
    <div class="stat-card"><span>Low / Sold Out</span><strong style="color:var(--warn-ink);"><?php echo $low_stock_count; ?></strong></div>
    <div class="stat-card"><span>Pending Orders</span><strong style="color:var(--accent);"><?php echo $pending_count; ?></strong></div>
</div>

<div class="admin-grid">
    <section class="panel">
        <h2><?php echo $edit_product ? 'Edit Product #' . (int)$edit_product['id'] : 'Add New Product'; ?></h2>

        <form action="admin.php" method="POST" enctype="multipart/form-data" data-validate="product" novalidate>
            <input type="hidden" name="action" value="save_product">
            <input type="hidden" name="product_id" value="<?php echo (int)($edit_product['id'] ?? 0); ?>">

            <div class="form-row">
                <div class="form-group">
                    <label for="name">Product Name</label>
                    <input id="name" type="text" name="name" required minlength="2" maxlength="140" value="<?php echo e($edit_product['name'] ?? ''); ?>" placeholder="e.g. IST Pro Wireless Mouse">
                </div>

                <div class="form-group">
                    <label for="category_id">Category</label>
                    <select id="category_id" name="category_id" required>
                        <option value="">-- Select category --</option>
                        <?php foreach ($categories as $cat): ?>
                            <option value="<?php echo (int)$cat['id']; ?>" <?php echo ((int)($edit_product['category_id'] ?? 0) === (int)$cat['id']) ? 'selected' : ''; ?>>
                                <?php echo e($cat['name']); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </div>

            <div class="form-row">
                <div class="form-group">
                    <label for="price">Price (TL)</label>
                    <input id="price" type="number" name="price" step="0.01" min="0.01" required value="<?php echo e($edit_product['price'] ?? ''); ?>" placeholder="1499.00">
                </div>

                <div class="form-group">
                    <label for="stock">Stock Quantity</label>
                    <input id="stock" type="number" name="stock" min="0" required value="<?php echo e($edit_product['stock'] ?? '10'); ?>">
                </div>
            </div>

            <div class="form-group">
                <div class="label-row">
                    <label for="description">Description</label>
                    <span class="char-counter" id="descCounter">0 / 500</span>
                </div>
                <textarea id="description" name="description" rows="3" maxlength="500" data-max-chars="500" data-counter-target="descCounter" required placeholder="Short technical details..."><?php echo e($edit_product['description'] ?? ''); ?></textarea>
            </div>

            <div class="form-group">
                <label for="image">Product Photo (JPG, PNG, GIF, WEBP &middot; max 1 MB)</label>
                <input id="image" type="file" name="image" accept=".jpg,.jpeg,.png,.gif,.webp" data-preview="imgPreview" data-file-meta="fileMeta">
                <span class="file-meta" id="fileMeta"></span>
                <div class="preview-box">
                    <img id="imgPreview" src="<?php echo e($edit_product ? product_image_url($edit_product['image']) : 'uploads/no-image.svg'); ?>" alt="Preview">
                    <span class="muted">
                        <?php echo $edit_product ? 'Leave empty to keep the current image.' : 'Optional: defaults to placeholder if omitted.'; ?>
                    </span>
                </div>
            </div>

            <div style="display:flex;gap:10px;flex-wrap:wrap;">
                <button type="submit" class="btn btn-primary"><?php echo $edit_product ? 'Save Changes' : 'Add Product'; ?></button>
                <?php if ($edit_product): ?>
                    <a href="admin.php" class="btn btn-outline">Cancel Edit</a>
                <?php endif; ?>
            </div>
        </form>
    </section>

    <section class="panel">
        <h2>Manage Categories</h2>
        <form action="admin.php" method="POST" style="margin-bottom:18px;" data-validate="category" novalidate>
            <input type="hidden" name="action" value="add_category">
            <div class="form-group">
                <label for="cat_name">New Category Name</label>
                <input id="cat_name" type="text" name="cat_name" minlength="2" maxlength="80" required placeholder="e.g. Monitors">
            </div>
            <div class="form-group">
                <label for="cat_desc">Short Description</label>
                <input id="cat_desc" type="text" name="cat_desc" maxlength="255" placeholder="Optional description">
            </div>
            <button type="submit" class="btn btn-dark btn-sm">Add Category</button>
        </form>

        <div class="table-wrap">
            <table>
                <thead>
                    <tr>
                        <th>Category</th>
                        <th>Items</th>
                        <th></th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($categories as $cat): ?>
                        <tr>
                            <td><strong><?php echo e($cat['name']); ?></strong></td>
                            <td><?php echo (int)$cat['prod_count']; ?></td>
                            <td style="text-align:right;">
                                <form action="admin.php" method="POST" data-confirm="<?php echo e('Delete category ' . $cat['name'] . '?'); ?>">
                                    <input type="hidden" name="action" value="delete_category">
                                    <input type="hidden" name="category_id" value="<?php echo (int)$cat['id']; ?>">
                                    <button type="submit" class="btn btn-danger btn-sm">Delete</button>
                                </form>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </section>
</div>

<section class="panel">
    <h2>All Products (<?php echo count($products); ?>)</h2>

    <div class="table-filter-bar">
        <div class="table-filter-controls">
            <input type="search" id="adminProductFilter" placeholder="Live filter products by name or category..." data-filter-target="#adminProductsTable tbody tr" data-count-target="#productFilterCount">
        </div>
        <span class="filter-count" id="productFilterCount">Showing <?php echo count($products); ?> of <?php echo count($products); ?></span>
    </div>

    <div class="table-wrap">
        <table id="adminProductsTable">
            <thead>
                <tr>
                    <th>Image</th>
                    <th>Name</th>
                    <th>Category</th>
                    <th>Price</th>
                    <th>Quick Stock</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($products as $p): ?>
                    <tr data-search="<?php echo e(strtolower($p['name'] . ' ' . $p['category_name'] . ' #' . $p['id'])); ?>">
                        <td><img src="<?php echo e(product_image_url($p['image'])); ?>" alt="<?php echo e($p['name']); ?>" class="thumb-sm"></td>
                        <td>
                            <strong><?php echo e($p['name']); ?></strong>
                            <div class="muted">#<?php echo (int)$p['id']; ?></div>
                        </td>
                        <td><?php echo e($p['category_name']); ?></td>
                        <td><?php echo e(format_price($p['price'])); ?></td>
                        <td>
                            <form action="admin.php" method="POST" class="inline-form">
                                <input type="hidden" name="action" value="update_stock">
                                <input type="hidden" name="product_id" value="<?php echo (int)$p['id']; ?>">
                                <input type="number" name="stock" class="qty-input" style="width:68px;padding:6px;" min="0" value="<?php echo (int)$p['stock']; ?>">
                                <button type="submit" class="btn btn-outline btn-sm">Set</button>
                            </form>
                        </td>
                        <td>
                            <div class="inline-form">
                                <a href="admin.php?edit=<?php echo (int)$p['id']; ?>" class="btn btn-outline btn-sm">Edit</a>
                                <form action="admin.php" method="POST" data-confirm="<?php echo e('Delete product ' . $p['name'] . '?'); ?>">
                                    <input type="hidden" name="action" value="delete_product">
                                    <input type="hidden" name="product_id" value="<?php echo (int)$p['id']; ?>">
                                    <button type="submit" class="btn btn-danger btn-sm">Delete</button>
                                </form>
                            </div>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</section>

<?php include 'footer.php'; ?>
