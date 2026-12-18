<?php
require 'config.php';
require_admin();

$allowed_statuses = ['Pending', 'Shipped', 'Completed', 'Cancelled'];

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'update_status') {
    $order_id = (int)($_POST['order_id'] ?? 0);
    $status = trim($_POST['status'] ?? '');

    if ($order_id > 0 && in_array($status, $allowed_statuses, true)) {
        $stmt = $pdo->prepare('UPDATE orders SET status = ? WHERE id = ?');
        $stmt->execute([$status, $order_id]);
        set_flash('success', 'Order #' . $order_id . ' updated to ' . $status . '.');
    } else {
        set_flash('error', 'Invalid order status.');
    }

    header('Location: admin_orders.php');
    exit;
}

$filter_status = trim($_GET['status'] ?? '');
if ($filter_status !== '' && !in_array($filter_status, $allowed_statuses, true)) {
    $filter_status = '';
}

$sql = 'SELECT o.id, o.total_amount, o.status, o.created_at, u.full_name, u.email
        FROM orders o
        INNER JOIN users u ON u.id = o.user_id';
$params = [];
if ($filter_status !== '') {
    $sql .= ' WHERE o.status = ?';
    $params[] = $filter_status;
}
$sql .= ' ORDER BY o.id DESC';

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$orders = $stmt->fetchAll();

$item_stmt = $pdo->prepare(
    'SELECT oi.quantity, oi.unit_price, p.name AS product_name
     FROM order_items oi
     INNER JOIN products p ON p.id = oi.product_id
     WHERE oi.order_id = ?
     ORDER BY oi.id ASC'
);

$page_title = 'Admin Orders';
include 'header.php';
?>

<div class="page-head">
    <div>
        <h1>All Customer Orders</h1>
        <p>Inspect every placed order, filter by status, and update fulfillment.</p>
    </div>
    <a href="admin.php" class="btn btn-outline">Back to Products</a>
</div>

<div class="table-filter-bar">
    <div class="table-filter-controls">
        <input type="search" id="orderSearchFilter" placeholder="Filter orders by customer, email, or #ID..." data-filter-target=".order-card" data-status-select="#orderStatusSelect" data-count-target="#orderFilterCount">
        <select id="orderStatusSelect" aria-label="Filter orders by status">
            <option value="">All Statuses</option>
            <?php foreach ($allowed_statuses as $st): ?>
                <option value="<?php echo e(strtolower($st)); ?>" <?php echo strtolower($filter_status) === strtolower($st) ? 'selected' : ''; ?>>
                    <?php echo e($st); ?>
                </option>
            <?php endforeach; ?>
        </select>
    </div>
    <span class="filter-count" id="orderFilterCount">Showing <?php echo count($orders); ?> of <?php echo count($orders); ?></span>
</div>

<?php if (empty($orders)): ?>
    <div class="empty-state">
        <h3>No orders found</h3>
        <p>Sign in as a member, add products to the cart, and place an order to see it here.</p>
    </div>
<?php else: ?>
    <?php foreach ($orders as $order): ?>
        <?php
        $oid = (int)$order['id'];
        $item_stmt->execute([$oid]);
        $items = $item_stmt->fetchAll();
        $status_class = 'status-' . strtolower($order['status']);
        ?>
        <article class="order-card" data-search="<?php echo e(strtolower('#' . $oid . ' ' . $order['full_name'] . ' ' . $order['email'])); ?>" data-status="<?php echo e(strtolower($order['status'])); ?>">
            <div class="order-head">
                <div>
                    <strong>Order #<?php echo $oid; ?></strong>
                    &mdash; <?php echo e($order['full_name']); ?>
                    <span class="muted">(<?php echo e($order['email']); ?>)</span>
                    <div class="muted"><?php echo e($order['created_at']); ?></div>
                </div>
                <div style="display:flex;align-items:center;gap:12px;flex-wrap:wrap;">
                    <span class="status-pill <?php echo e($status_class); ?>"><?php echo e($order['status']); ?></span>
                    <strong><?php echo e(format_price($order['total_amount'])); ?></strong>

                    <form action="admin_orders.php" method="POST" class="inline-form">
                        <input type="hidden" name="action" value="update_status">
                        <input type="hidden" name="order_id" value="<?php echo $oid; ?>">
                        <select name="status" style="padding:6px 8px;border:1px solid #cbd5e1;border-radius:6px;font-size:13px;">
                            <?php foreach ($allowed_statuses as $st): ?>
                                <option value="<?php echo e($st); ?>" <?php echo $order['status'] === $st ? 'selected' : ''; ?>>
                                    <?php echo e($st); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                        <button type="submit" class="btn btn-dark btn-sm">Save</button>
                    </form>
                </div>
            </div>
            <div class="order-body">
                <div class="table-wrap">
                    <table>
                        <thead>
                            <tr>
                                <th>Product</th>
                                <th>Unit Price</th>
                                <th>Qty</th>
                                <th>Subtotal</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($items as $it): ?>
                                <tr>
                                    <td><?php echo e($it['product_name']); ?></td>
                                    <td><?php echo e(format_price($it['unit_price'])); ?></td>
                                    <td><?php echo (int)$it['quantity']; ?></td>
                                    <td><?php echo e(format_price((float)$it['unit_price'] * (int)$it['quantity'])); ?></td>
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
