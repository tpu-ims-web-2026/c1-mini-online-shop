<?php
require 'config.php';
require_login('my_orders');

$user_id = (int)$_SESSION['user_id'];

$ord_stmt = $pdo->prepare(
    'SELECT id, total_amount, status, created_at
     FROM orders
     WHERE user_id = ?
     ORDER BY id DESC'
);
$ord_stmt->execute([$user_id]);
$orders = $ord_stmt->fetchAll();

$item_stmt = $pdo->prepare(
    'SELECT oi.quantity, oi.unit_price, p.id AS product_id, p.name AS product_name, p.image
     FROM order_items oi
     INNER JOIN products p ON p.id = oi.product_id
     WHERE oi.order_id = ?
     ORDER BY oi.id ASC'
);

$page_title = 'My Orders';
include 'header.php';
?>

<div class="page-head">
    <div>
        <h1>My Orders</h1>
        <p>Order history linked exclusively to your account.</p>
    </div>
    <a href="index.php" class="btn btn-outline">Shop More Gear</a>
</div>

<?php if (empty($orders)): ?>
    <div class="empty-state">
        <h3>No orders placed yet</h3>
        <p>Add an item to your cart and click <strong>Place Order</strong> to see it recorded here.</p>
        <a href="index.php" class="btn btn-primary">Go to Shop</a>
    </div>
<?php else: ?>
    <?php foreach ($orders as $order): ?>
        <?php
        $oid = (int)$order['id'];
        $item_stmt->execute([$oid]);
        $items = $item_stmt->fetchAll();
        $status_class = 'status-' . strtolower($order['status']);
        ?>
        <article class="order-card">
            <div class="order-head">
                <div>
                    <strong>Order #<?php echo $oid; ?></strong>
                    <span class="muted" style="margin-left:10px;"><?php echo e($order['created_at']); ?></span>
                </div>
                <div style="display:flex;align-items:center;gap:12px;">
                    <span class="status-pill <?php echo e($status_class); ?>"><?php echo e($order['status']); ?></span>
                    <strong><?php echo e(format_price($order['total_amount'])); ?></strong>
                </div>
            </div>
            <div class="order-body">
                <div class="table-wrap">
                    <table>
                        <thead>
                            <tr>
                                <th>Product</th>
                                <th>Unit Price</th>
                                <th>Quantity</th>
                                <th>Subtotal</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($items as $it): ?>
                                <tr>
                                    <td>
                                        <div style="display:flex;align-items:center;gap:10px;">
                                            <img src="<?php echo e(product_image_url($it['image'])); ?>" alt="<?php echo e($it['product_name']); ?>" class="thumb-sm">
                                            <a href="product.php?id=<?php echo (int)$it['product_id']; ?>" style="text-decoration:none;font-weight:600;">
                                                <?php echo e($it['product_name']); ?>
                                            </a>
                                        </div>
                                    </td>
                                    <td><?php echo e(format_price($it['unit_price'])); ?></td>
                                    <td><?php echo (int)$it['quantity']; ?></td>
                                    <td><strong><?php echo e(format_price((float)$it['unit_price'] * (int)$it['quantity'])); ?></strong></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </article>
    <?php endforeach; ?>
<?php endif; ?>

<?php include 'footer.php'; ?>
