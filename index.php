<?php
require 'config.php';

$page_title = 'Shop Gaming Gear';

// Read filter and search parameters
$search = trim($_GET['q'] ?? '');
$cat_slug = trim($_GET['category'] ?? '');
$sort_key = trim($_GET['sort'] ?? 'newest');
$in_stock_only = isset($_GET['in_stock']) && $_GET['in_stock'] === '1';

// Whitelist ORDER BY options to prevent SQL injection
$sort_options = [
    'newest'     => ['label' => 'Newest First', 'sql' => 'p.id DESC'],
    'featured'   => ['label' => 'Featured', 'sql' => 'p.id ASC'],
    'price_asc'  => ['label' => 'Price: Low to High', 'sql' => 'p.price ASC, p.id ASC'],
    'price_desc' => ['label' => 'Price: High to Low', 'sql' => 'p.price DESC, p.id ASC'],
    'name_asc'   => ['label' => 'Name: A to Z', 'sql' => 'p.name ASC'],
];
if (!isset($sort_options[$sort_key])) {
    $sort_key = 'newest';
}
$order_sql = $sort_options[$sort_key]['sql'];

// Categories for chip bar
$categories = $pdo->query('SELECT id, name, slug FROM categories ORDER BY id ASC')->fetchAll();

// Catalog summary counts for hero
$hero_stats = $pdo->query(
    'SELECT COUNT(*) AS total_count, COALESCE(SUM(CASE WHEN stock > 0 THEN 1 ELSE 0 END), 0) AS in_stock_count FROM products'
)->fetch();

// Logged-in user's favorite product IDs
$fav_ids = [];
if (is_logged_in()) {
    $fav_stmt = $pdo->prepare('SELECT product_id FROM favorites WHERE user_id = ?');
    $fav_stmt->execute([(int)$_SESSION['user_id']]);
    while ($f = $fav_stmt->fetch()) {
        $fav_ids[(int)$f['product_id']] = true;
    }
}

// Dynamic WHERE conditions using strictly prepared parameters
$where = [];
$params = [];

if ($search !== '') {
    $where[] = '(p.name LIKE ? OR p.description LIKE ? OR c.name LIKE ?)';
    $like = '%' . $search . '%';
    $params[] = $like;
    $params[] = $like;
    $params[] = $like;
}

if ($cat_slug !== '') {
    $where[] = 'c.slug = ?';
    $params[] = $cat_slug;
}

if ($in_stock_only) {
    $where[] = 'p.stock > 0';
}

$sql = 'SELECT p.id, p.name, p.description, p.price, p.stock, p.image, c.name AS category_name, c.slug AS category_slug
        FROM products p
        INNER JOIN categories c ON c.id = p.category_id';

if (!empty($where)) {
    $sql .= ' WHERE ' . implode(' AND ', $where);
}
$sql .= ' ORDER BY ' . $order_sql;

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$products = $stmt->fetchAll();

// Preserve current filters when toggling favorites or adding to cart
$current_return = 'index.php';
if (!empty($_SERVER['QUERY_STRING'])) {
    $current_return .= '?' . $_SERVER['QUERY_STRING'];
}

include 'header.php';
?>

<section class="hero">
    <div>
        <span class="hero-kicker">Istanbul Curated Peripherals</span>
        <h1>Upgrade Your Setup at IST STORE</h1>
        <p>Lightweight gaming mice, mechanical keyboards, control &amp; glass mousepads, headsets, dot skates, and desk gear built for everyday players.</p>
    </div>
    <div class="hero-stats">
        <div class="hero-stat">
            <strong><?php echo count($categories); ?></strong>
            <span>Categories</span>
        </div>
        <div class="hero-stat">
            <strong><?php echo (int)($hero_stats['total_count'] ?? 0); ?></strong>
            <span>Products</span>
        </div>
        <div class="hero-stat">
            <strong><?php echo (int)($hero_stats['in_stock_count'] ?? 0); ?></strong>
            <span>In Stock</span>
        </div>
    </div>
</section>

<div class="toolbar">
    <form action="index.php" method="GET" class="search-form">
        <?php if ($cat_slug !== ''): ?>
            <input type="hidden" name="category" value="<?php echo e($cat_slug); ?>">
        <?php endif; ?>

        <input type="text" name="q" value="<?php echo e($search); ?>" placeholder="Search mouse, keyboard, mousepad, headphone...">

        <select name="sort" aria-label="Sort products">
            <?php foreach ($sort_options as $key => $opt): ?>
                <option value="<?php echo e($key); ?>" <?php echo $sort_key === $key ? 'selected' : ''; ?>>
                    <?php echo e($opt['label']); ?>
                </option>
            <?php endforeach; ?>
        </select>

        <label class="checkbox-inline">
            <input type="checkbox" name="in_stock" value="1" <?php echo $in_stock_only ? 'checked' : ''; ?>>
            In stock only
        </label>

        <button type="submit" class="btn btn-dark">Search</button>
        <?php if ($search !== '' || $cat_slug !== '' || $in_stock_only || $sort_key !== 'newest'): ?>
            <a href="index.php" class="btn btn-outline">Reset</a>
        <?php endif; ?>
    </form>

    <div class="chips">
        <a href="index.php<?php echo $search !== '' ? '?q=' . urlencode($search) : ''; ?>" class="chip <?php echo $cat_slug === '' ? 'active' : ''; ?>">All Gear</a>
        <?php foreach ($categories as $cat): ?>
            <?php
            $query_parts = ['category' => $cat['slug']];
            if ($search !== '') $query_parts['q'] = $search;
            if ($sort_key !== 'newest') $query_parts['sort'] = $sort_key;
            if ($in_stock_only) $query_parts['in_stock'] = '1';
            $chip_url = 'index.php?' . http_build_query($query_parts);
            ?>
            <a href="<?php echo e($chip_url); ?>" class="chip <?php echo $cat_slug === $cat['slug'] ? 'active' : ''; ?>">
                <?php echo e($cat['name']); ?>
            </a>
        <?php endforeach; ?>
    </div>
</div>

<div class="results-bar">
    <span>Showing <strong><?php echo count($products); ?></strong> product(s)<?php echo $search !== '' ? ' for "' . e($search) . '"' : ''; ?></span>
    <span>Session cart &middot; Stock verified server-side</span>
</div>

<?php if (empty($products)): ?>
    <div class="empty-state">
        <h3>No products matched your search</h3>
        <p>Try another keyword like <em>mouse</em>, <em>keyboard</em>, <em>mousepad</em>, or <em>headphone</em>.</p>
        <a href="index.php" class="btn btn-primary">Show All Products</a>
    </div>
<?php else: ?>
    <div class="product-grid">
        <?php foreach ($products as $p): ?>
            <?php
            $stock = (int)$p['stock'];
            $is_saved = isset($fav_ids[(int)$p['id']]);
            ?>
            <article class="product-card">
                <a href="product.php?id=<?php echo (int)$p['id']; ?>" class="product-thumb">
                    <img src="<?php echo e(product_image_url($p['image'])); ?>" alt="<?php echo e($p['name']); ?>">
                    <?php if ($stock === 0): ?>
                        <span class="stock-pill stock-out badge-overlay">Sold Out</span>
                    <?php elseif ($stock <= 3): ?>
                        <span class="stock-pill stock-low badge-overlay">Only <?php echo $stock; ?> left</span>
                    <?php endif; ?>
                </a>

                <div class="product-body">
                    <div class="product-cat"><?php echo e($p['category_name']); ?></div>
                    <h3 class="product-title">
                        <a href="product.php?id=<?php echo (int)$p['id']; ?>"><?php echo e($p['name']); ?></a>
                    </h3>
                    <p class="product-desc"><?php echo e($p['description']); ?></p>

                    <div class="product-meta">
                        <span class="price"><?php echo e(format_price($p['price'])); ?></span>
                        <?php if ($stock > 3): ?>
                            <span class="stock-pill stock-ok">In stock: <?php echo $stock; ?></span>
                        <?php elseif ($stock > 0): ?>
                            <span class="stock-pill stock-low">Low: <?php echo $stock; ?></span>
                        <?php else: ?>
                            <span class="stock-pill stock-out">Out of stock</span>
                        <?php endif; ?>
                    </div>

                    <div class="card-actions">
                        <form action="cart.php" method="POST">
                            <input type="hidden" name="action" value="add">
                            <input type="hidden" name="product_id" value="<?php echo (int)$p['id']; ?>">
                            <input type="hidden" name="quantity" value="1">
                            <input type="hidden" name="return" value="<?php echo e($current_return); ?>">
                            <button type="submit" class="btn btn-primary btn-sm btn-block" <?php echo $stock === 0 ? 'disabled' : ''; ?>>
                                <?php echo $stock === 0 ? 'Sold Out' : 'Add to Cart'; ?>
                            </button>
                        </form>

                        <form action="favorites.php" method="POST" class="fav-form">
                            <input type="hidden" name="action" value="toggle">
                            <input type="hidden" name="product_id" value="<?php echo (int)$p['id']; ?>">
                            <input type="hidden" name="return" value="<?php echo e($current_return); ?>">
                            <button type="submit" class="btn btn-sm btn-fav <?php echo $is_saved ? 'is-saved' : ''; ?>" title="<?php echo $is_saved ? 'Remove from Saved' : 'Save product'; ?>">
                                <?php echo $is_saved ? '&#9829;' : '&#9825;'; ?>
                            </button>
                        </form>
                    </div>
                </div>
            </article>
        <?php endforeach; ?>
    </div>
<?php endif; ?>

<?php include 'footer.php'; ?>
