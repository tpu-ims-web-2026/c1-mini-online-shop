<?php
require 'config.php';

$product_id = (int)($_GET['id'] ?? 0);
if ($product_id <= 0) {
    set_flash('error', 'Product not found.');
    header('Location: index.php');
    exit;
}

$stmt = $pdo->prepare(
    'SELECT p.*, c.name AS category_name, c.slug AS category_slug
     FROM products p
     INNER JOIN categories c ON c.id = p.category_id
     WHERE p.id = ? LIMIT 1'
);
$stmt->execute([$product_id]);
$product = $stmt->fetch();

if (!$product) {
    set_flash('error', 'Product not found.');
    header('Location: index.php');
    exit;
}

$is_saved = false;
if (is_logged_in()) {
    $fs = $pdo->prepare('SELECT id FROM favorites WHERE user_id = ? AND product_id = ? LIMIT 1');
    $fs->execute([(int)$_SESSION['user_id'], $product_id]);
    $is_saved = (bool)$fs->fetch();
}

// Fetch up to 4 related items in the same category
$rel_stmt = $pdo->prepare(
    'SELECT p.id, p.name, p.price, p.stock, p.image, c.name AS category_name
     FROM products p
     INNER JOIN categories c ON c.id = p.category_id
     WHERE p.category_id = ? AND p.id <> ?
     ORDER BY RAND() LIMIT 4'
);
$rel_stmt->execute([(int)$product['category_id'], $product_id]);
$related = $rel_stmt->fetchAll();

$stock = (int)$product['stock'];
$page_title = $product['name'];
$return_url = 'product.php?id=' . $product_id;

include 'header.php';
?>

<div class="breadcrumb">
    <a href="index.php">Shop</a> /
    <a href="index.php?category=<?php echo urlencode($product['category_slug']); ?>"><?php echo e($product['category_name']); ?></a> /
    <?php echo e($product['name']); ?>
</div>

<section class="panel">
    <div class="detail-grid">
        <div class="detail-image">
            <img src="<?php echo e(product_image_url($product['image'])); ?>" alt="<?php echo e($product['name']); ?>">
        </div>

        <div class="detail-info">
            <div class="product-cat"><?php echo e($product['category_name']); ?></div>
            <h1><?php echo e($product['name']); ?></h1>
            <div class="detail-price"><?php echo e(format_price($product['price'])); ?></div>

            <?php if ($stock > 3): ?>
                <span class="stock-pill stock-ok">In Stock &mdash; <?php echo $stock; ?> available</span>
            <?php elseif ($stock > 0): ?>
                <span class="stock-pill stock-low">Low Stock &mdash; Only <?php echo $stock; ?> left</span>
            <?php else: ?>
                <span class="stock-pill stock-out">Sold Out</span>
            <?php endif; ?>

            <p class="detail-desc" style="margin-top:16px;"><?php echo nl2br(e($product['description'])); ?></p>

            <form action="cart.php" method="POST" class="buy-row" data-validate="qty" novalidate>
                <input type="hidden" name="action" value="add">
                <input type="hidden" name="product_id" value="<?php echo $product_id; ?>">
                <input type="hidden" name="return" value="cart.php">

                <label for="qty" class="muted">Qty:</label>
                <input id="qty" type="number" name="quantity" class="qty-input" value="1" min="1" max="<?php echo max(1, $stock); ?>" data-stock="<?php echo $stock; ?>" <?php echo $stock === 0 ? 'disabled' : ''; ?>>

                <button type="submit" class="btn btn-primary" <?php echo $stock === 0 ? 'disabled' : ''; ?>>
                    <?php echo $stock === 0 ? 'Out of Stock' : 'Add to Cart'; ?>
                </button>
            </form>

            <form action="favorites.php" method="POST">
                <input type="hidden" name="action" value="toggle">
                <input type="hidden" name="product_id" value="<?php echo $product_id; ?>">
                <input type="hidden" name="return" value="<?php echo e($return_url); ?>">
                <button type="submit" class="btn btn-fav <?php echo $is_saved ? 'is-saved' : ''; ?>">
                    <?php echo $is_saved ? '&#9829; Saved in Favorites' : '&#9825; Save to Favorites'; ?>
                </button>
            </form>

            <div class="spec-box">
                <div><strong>SKU:</strong> IST-<?php echo str_pad((string)$product_id, 4, '0', STR_PAD_LEFT); ?></div>
                <div><strong>Category:</strong> <?php echo e($product['category_name']); ?></div>
                <div><strong>Checkout:</strong> Demo order only (no real payment required)</div>
                <div><strong>Stock protection:</strong> Quantity verified in PHP &amp; PDO transaction</div>
            </div>
        </div>
    </div>
</section>

<?php if (!empty($related)): ?>
    <section>
        <div class="page-head">
            <h2 style="font-size:20px;">More in <?php echo e($product['category_name']); ?></h2>
        </div>
        <div class="product-grid">
            <?php foreach ($related as $r): ?>
                <article class="product-card">
                    <a href="product.php?id=<?php echo (int)$r['id']; ?>" class="product-thumb">
                        <img src="<?php echo e(product_image_url($r['image'])); ?>" alt="<?php echo e($r['name']); ?>">
                    </a>
                    <div class="product-body">
                        <div class="product-cat"><?php echo e($r['category_name']); ?></div>
                        <h3 class="product-title"><a href="product.php?id=<?php echo (int)$r['id']; ?>"><?php echo e($r['name']); ?></a></h3>
                        <div class="product-meta">
                            <span class="price"><?php echo e(format_price($r['price'])); ?></span>
                            <span class="stock-pill <?php echo (int)$r['stock'] > 0 ? 'stock-ok' : 'stock-out'; ?>">
                                <?php echo (int)$r['stock'] > 0 ? 'Stock: ' . (int)$r['stock'] : 'Sold Out'; ?>
                            </span>
                        </div>
                        <a href="product.php?id=<?php echo (int)$r['id']; ?>" class="btn btn-outline btn-sm btn-block">View Product</a>
                    </div>
                </article>
            <?php endforeach; ?>
        </div>
    </section>
<?php endif; ?>

<?php include 'footer.php'; ?>
