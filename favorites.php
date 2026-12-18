<?php
require 'config.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'toggle') {
    $return_to = safe_return_url($_POST['return'] ?? '', 'favorites.php');

    if (!is_logged_in()) {
        set_flash('info', 'Please sign in to save favorite gear.');
        header('Location: login.php?redirect=favorites');
        exit;
    }

    $user_id = (int)$_SESSION['user_id'];
    $product_id = (int)($_POST['product_id'] ?? 0);

    if ($product_id > 0) {
        $check = $pdo->prepare('SELECT id FROM favorites WHERE user_id = ? AND product_id = ? LIMIT 1');
        $check->execute([$user_id, $product_id]);
        $existing = $check->fetch();

        if ($existing) {
            $del = $pdo->prepare('DELETE FROM favorites WHERE user_id = ? AND product_id = ?');
            $del->execute([$user_id, $product_id]);
            set_flash('info', 'Removed from Saved Gear.');
        } else {
            try {
                $ins = $pdo->prepare('INSERT INTO favorites (user_id, product_id) VALUES (?, ?)');
                $ins->execute([$user_id, $product_id]);
                set_flash('success', 'Product saved to your favorites.');
            } catch (PDOException $e) {
                set_flash('error', 'Could not save product.');
            }
        }
    }

    header('Location: ' . $return_to);
    exit;
}

require_login('favorites');
$user_id = (int)$_SESSION['user_id'];

$stmt = $pdo->prepare(
    'SELECT p.id, p.name, p.description, p.price, p.stock, p.image, c.name AS category_name, f.created_at
     FROM favorites f
     INNER JOIN products p ON p.id = f.product_id
     INNER JOIN categories c ON c.id = p.category_id
     WHERE f.user_id = ?
     ORDER BY f.created_at DESC'
);
$stmt->execute([$user_id]);
$favorites = $stmt->fetchAll();

$page_title = 'Saved Gear';
include 'header.php';
?>

<div class="page-head">
    <div>
        <h1>Saved Gear</h1>
        <p>Your personal wishlist (stored in the extra <code>favorites</code> table related to <code>users</code> and <code>products</code>).</p>
    </div>
    <a href="index.php" class="btn btn-outline">Back to Shop</a>
</div>

<?php if (empty($favorites)): ?>
    <div class="empty-state">
        <h3>No saved products yet</h3>
        <p>Tap the heart icon on any product in the shop to bookmark it here.</p>
        <a href="index.php" class="btn btn-primary">Explore Gear</a>
    </div>
<?php else: ?>
    <div class="product-grid">
        <?php foreach ($favorites as $p): ?>
            <?php $stock = (int)$p['stock']; ?>
            <article class="product-card">
                <a href="product.php?id=<?php echo (int)$p['id']; ?>" class="product-thumb">
                    <img src="<?php echo e(product_image_url($p['image'])); ?>" alt="<?php echo e($p['name']); ?>">
                </a>
                <div class="product-body">
                    <div class="product-cat"><?php echo e($p['category_name']); ?></div>
                    <h3 class="product-title">
                        <a href="product.php?id=<?php echo (int)$p['id']; ?>"><?php echo e($p['name']); ?></a>
                    </h3>
                    <div class="product-meta">
                        <span class="price"><?php echo e(format_price($p['price'])); ?></span>
                        <span class="stock-pill <?php echo $stock > 0 ? 'stock-ok' : 'stock-out'; ?>">
                            <?php echo $stock > 0 ? 'Stock: ' . $stock : 'Sold Out'; ?>
                        </span>
                    </div>
                    <div class="card-actions">
                        <form action="cart.php" method="POST">
                            <input type="hidden" name="action" value="add">
                            <input type="hidden" name="product_id" value="<?php echo (int)$p['id']; ?>">
                            <input type="hidden" name="quantity" value="1">
                            <input type="hidden" name="return" value="favorites.php">
                            <button type="submit" class="btn btn-primary btn-sm btn-block" <?php echo $stock === 0 ? 'disabled' : ''; ?>>
                                <?php echo $stock === 0 ? 'Sold Out' : 'Add to Cart'; ?>
                            </button>
                        </form>
                        <form action="favorites.php" method="POST" class="fav-form">
                            <input type="hidden" name="action" value="toggle">
                            <input type="hidden" name="product_id" value="<?php echo (int)$p['id']; ?>">
                            <input type="hidden" name="return" value="favorites.php">
                            <button type="submit" class="btn btn-fav btn-sm is-saved" title="Remove">&#9829;</button>
                        </form>
                    </div>
                </div>
            </article>
        <?php endforeach; ?>
    </div>
<?php endif; ?>

<?php include 'footer.php'; ?>
