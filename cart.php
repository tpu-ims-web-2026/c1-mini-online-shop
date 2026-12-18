<?php
require 'config.php';

// Cart stores ONLY product_id => quantity in the session; prices are ALWAYS read from MySQL.
if (!isset($_SESSION['cart']) || !is_array($_SESSION['cart'])) {
    $_SESSION['cart'] = [];
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    $return_to = safe_return_url($_POST['return'] ?? '', 'cart.php');

    // 1. Add item to cart
    if ($action === 'add') {
        $product_id = (int)($_POST['product_id'] ?? 0);
        $qty = (int)($_POST['quantity'] ?? 1);

        if ($product_id <= 0 || $qty <= 0) {
            set_flash('error', 'Please select a valid quantity.');
            header('Location: ' . $return_to);
            exit;
        }

        $stmt = $pdo->prepare('SELECT name, stock FROM products WHERE id = ? LIMIT 1');
        $stmt->execute([$product_id]);
        $product = $stmt->fetch();

        if (!$product) {
            set_flash('error', 'Product does not exist.');
            header('Location: index.php');
            exit;
        }

        $stock = (int)$product['stock'];
        $current_qty = (int)($_SESSION['cart'][$product_id] ?? 0);
        $new_qty = $current_qty + $qty;

        if ($stock === 0) {
            set_flash('error', $product['name'] . ' is currently sold out.');
        } elseif ($new_qty > $stock) {
            set_flash('error', 'Only ' . $stock . ' unit(s) of ' . $product['name'] . ' are available in stock.');
        } else {
            $_SESSION['cart'][$product_id] = $new_qty;
            set_flash('success', $product['name'] . ' added to cart (' . $new_qty . ' in cart).');
        }

        header('Location: ' . $return_to);
        exit;
    }

    // 2. Update cart quantity
    if ($action === 'update') {
        $product_id = (int)($_POST['product_id'] ?? 0);
        $qty = (int)($_POST['quantity'] ?? 0);

        if ($product_id <= 0) {
            header('Location: cart.php');
            exit;
        }

        if ($qty <= 0) {
            unset($_SESSION['cart'][$product_id]);
            set_flash('info', 'Item removed from cart.');
            header('Location: cart.php');
            exit;
        }

        $stmt = $pdo->prepare('SELECT name, stock FROM products WHERE id = ? LIMIT 1');
        $stmt->execute([$product_id]);
        $product = $stmt->fetch();

        if (!$product) {
            unset($_SESSION['cart'][$product_id]);
            set_flash('error', 'Product is no longer available.');
        } elseif ($qty > (int)$product['stock']) {
            set_flash('error', 'Cannot exceed available stock (' . (int)$product['stock'] . ' left) for ' . $product['name'] . '.');
        } else {
            $_SESSION['cart'][$product_id] = $qty;
            set_flash('success', 'Cart quantity updated.');
        }

        header('Location: cart.php');
        exit;
    }

    // 3. Remove single item
    if ($action === 'remove') {
        $product_id = (int)($_POST['product_id'] ?? 0);
        unset($_SESSION['cart'][$product_id]);
        set_flash('info', 'Item removed from cart.');
        header('Location: cart.php');
        exit;
    }

    // 4. Clear entire cart
    if ($action === 'clear') {
        $_SESSION['cart'] = [];
        set_flash('info', 'Cart cleared.');
        header('Location: cart.php');
        exit;
    }

    // 5. PLACE ORDER (C1 Signature Feature: PDO Transaction + FOR UPDATE + Atomic Stock Reduction)
    if ($action === 'place_order') {
        require_login('cart');

        if (empty($_SESSION['cart'])) {
            set_flash('error', 'Your cart is empty.');
            header('Location: cart.php');
            exit;
        }

        $user_id = (int)$_SESSION['user_id'];
        $verified_items = [];
        $order_total = 0.0;

        $pdo->beginTransaction();

        try {
            $lock_stmt = $pdo->prepare('SELECT id, name, price, stock FROM products WHERE id = ? FOR UPDATE');

            foreach ($_SESSION['cart'] as $pid => $raw_qty) {
                $pid = (int)$pid;
                $qty = (int)$raw_qty;
                if ($pid <= 0 || $qty <= 0) {
                    continue;
                }

                $lock_stmt->execute([$pid]);
                $product = $lock_stmt->fetch();

                if (!$product) {
                    throw new RuntimeException('A product in your cart is no longer available.');
                }

                if ((int)$product['stock'] < $qty) {
                    throw new RuntimeException(
                        'Insufficient stock for ' . $product['name'] .
                        ' (Available: ' . (int)$product['stock'] . ', Requested: ' . $qty . ').'
                    );
                }

                $unit_price = (float)$product['price'];
                $order_total += $unit_price * $qty;

                $verified_items[] = [
                    'product_id' => (int)$product['id'],
                    'quantity'   => $qty,
                    'unit_price' => $unit_price,
                ];
            }

            if (empty($verified_items)) {
                throw new RuntimeException('Your cart has no valid items.');
            }

            // Insert order header row
            $order_stmt = $pdo->prepare('INSERT INTO orders (user_id, total_amount, status) VALUES (?, ?, ?)');
            $order_stmt->execute([$user_id, $order_total, 'Pending']);
            $order_id = (int)$pdo->lastInsertId();

            // Insert order line items and reduce stock atomically
            $item_stmt = $pdo->prepare(
                'INSERT INTO order_items (order_id, product_id, quantity, unit_price) VALUES (?, ?, ?, ?)'
            );
            $stock_stmt = $pdo->prepare(
                'UPDATE products SET stock = stock - ? WHERE id = ? AND stock >= ?'
            );

            foreach ($verified_items as $item) {
                $item_stmt->execute([
                    $order_id,
                    $item['product_id'],
                    $item['quantity'],
                    $item['unit_price'],
                ]);

                $stock_stmt->execute([
                    $item['quantity'],
                    $item['product_id'],
                    $item['quantity'],
                ]);

                if ($stock_stmt->rowCount() !== 1) {
                    throw new RuntimeException('Stock changed during checkout. Please try again.');
                }
            }

            $pdo->commit();
            $_SESSION['cart'] = [];

            set_flash('success', 'Order #' . $order_id . ' placed successfully! Stock has been updated.');
            header('Location: my_orders.php');
            exit;
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            set_flash('error', 'Order failed: ' . $e->getMessage());
            header('Location: cart.php');
            exit;
        }
    }
}

// Fetch live product details for items currently in the session cart
$cart_items = [];
$subtotal = 0.0;

if (!empty($_SESSION['cart'])) {
    $ids = array_values(array_filter(array_map('intval', array_keys($_SESSION['cart'])), function ($id) {
        return $id > 0;
    }));

    if (!empty($ids)) {
        $placeholders = implode(',', array_fill(0, count($ids), '?'));
        $sql = "SELECT p.id, p.name, p.price, p.stock, p.image, c.name AS category_name
                FROM products p
                INNER JOIN categories c ON c.id = p.category_id
                WHERE p.id IN ($placeholders)";
        $stmt = $pdo->prepare($sql);
        $stmt->execute($ids);

        $found = [];
        while ($row = $stmt->fetch()) {
            $found[(int)$row['id']] = $row;
        }

        foreach ($_SESSION['cart'] as $pid => $qty) {
            $pid = (int)$pid;
            $qty = (int)$qty;
            if (!isset($found[$pid])) {
                unset($_SESSION['cart'][$pid]);
                continue;
            }
            $row = $found[$pid];
            $line_total = (float)$row['price'] * $qty;
            $subtotal += $line_total;
            $cart_items[] = [
                'product'    => $row,
                'quantity'   => $qty,
                'line_total' => $line_total,
            ];
        }
    }
}

$page_title = 'Shopping Cart';
include 'header.php';
?>

<div class="page-head">
    <div>
        <h1>Shopping Cart</h1>
        <p>Stored safely in PHP session. Live prices and stock are verified in MySQL when placing an order.</p>
    </div>
    <a href="index.php" class="btn btn-outline">Continue Shopping</a>
</div>

<?php if (empty($cart_items)): ?>
    <div class="empty-state">
        <h3>Your cart is empty</h3>
        <p>Browse mice, keyboards, mousepads, and headsets to add items to your cart.</p>
        <a href="index.php" class="btn btn-primary">Browse Shop</a>
    </div>
<?php else: ?>
    <div class="cart-layout">
        <section class="panel" style="padding:18px;">
            <div class="table-wrap">
                <table>
                    <thead>
                        <tr>
                            <th>Product</th>
                            <th>Price</th>
                            <th>Quantity</th>
                            <th>Subtotal</th>
                            <th></th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($cart_items as $item): ?>
                            <?php $p = $item['product']; ?>
                            <tr>
                                <td>
                                    <div style="display:flex;align-items:center;gap:12px;">
                                        <img src="<?php echo e(product_image_url($p['image'])); ?>" alt="<?php echo e($p['name']); ?>" class="thumb-sm">
                                        <div>
                                            <a href="product.php?id=<?php echo (int)$p['id']; ?>" style="text-decoration:none;font-weight:700;">
                                                <?php echo e($p['name']); ?>
                                            </a>
                                            <div class="muted"><?php echo e($p['category_name']); ?> &middot; Stock: <?php echo (int)$p['stock']; ?></div>
                                        </div>
                                    </div>
                                </td>
                                <td><?php echo e(format_price($p['price'])); ?></td>
                                <td>
                                    <form action="cart.php" method="POST" class="inline-form" data-validate="qty" novalidate>
                                        <input type="hidden" name="action" value="update">
                                        <input type="hidden" name="product_id" value="<?php echo (int)$p['id']; ?>">
                                        <input type="number" name="quantity" class="qty-input" value="<?php echo (int)$item['quantity']; ?>" min="1" max="<?php echo max(1, (int)$p['stock']); ?>" data-stock="<?php echo (int)$p['stock']; ?>">
                                        <button type="submit" class="btn btn-outline btn-sm">Update</button>
                                    </form>
                                </td>
                                <td><strong><?php echo e(format_price($item['line_total'])); ?></strong></td>
                                <td>
                                    <form action="cart.php" method="POST">
                                        <input type="hidden" name="action" value="remove">
                                        <input type="hidden" name="product_id" value="<?php echo (int)$p['id']; ?>">
                                        <button type="submit" class="btn btn-danger btn-sm">Remove</button>
                                    </form>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>

            <div style="margin-top:14px;display:flex;justify-content:flex-end;">
                <form action="cart.php" method="POST" data-confirm="Clear all items from your cart?">
                    <input type="hidden" name="action" value="clear">
                    <button type="submit" class="btn btn-outline btn-sm">Clear Cart</button>
                </form>
            </div>
        </section>

        <aside class="panel">
            <h2>Order Summary</h2>
            <div class="summary-row">
                <span>Items (<?php echo cart_count(); ?>)</span>
                <span><?php echo e(format_price($subtotal)); ?></span>
            </div>
            <div class="summary-row">
                <span>Shipping</span>
                <span style="color:var(--ok-ink);font-weight:600;">Free (Demo)</span>
            </div>
            <div class="summary-row summary-total">
                <span>Total</span>
                <span><?php echo e(format_price($subtotal)); ?></span>
            </div>

            <form action="cart.php" method="POST" style="margin-top:18px;">
                <input type="hidden" name="action" value="place_order">
                <button type="submit" class="btn btn-primary btn-block">
                    <?php echo is_logged_in() ? 'Place Order' : 'Sign In &amp; Place Order'; ?>
                </button>
            </form>

            <p class="muted" style="margin-top:12px;">
                Demo checkout only &mdash; no credit card or real money is used. Clicking <strong>Place Order</strong> creates rows in <code>orders</code> and <code>order_items</code> and reduces <code>products.stock</code> atomically.
            </p>
        </aside>
    </div>
<?php endif; ?>

<?php include 'footer.php'; ?>
