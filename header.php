<?php
$page_title = $page_title ?? SITE_NAME;
$current_page = basename($_SERVER['PHP_SELF'] ?? '');
$cart_qty = cart_count();
$flash = get_flash();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo e($page_title); ?> &mdash; <?php echo e(SITE_NAME); ?></title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
<header class="site-header">
    <div class="container nav-inner">
        <a href="index.php" class="brand">
            <span class="brand-mark">IST</span>
            <span class="brand-text">STORE</span>
        </a>

        <button type="button" class="nav-toggle" id="navToggle" aria-expanded="false" aria-controls="mainNav" aria-label="Toggle navigation menu">&#9776;</button>

        <nav class="nav-links" id="mainNav" aria-label="Main navigation">
            <a href="index.php" class="<?php echo $current_page === 'index.php' ? 'active' : ''; ?>">Shop</a>

            <?php if (is_logged_in() && !is_admin()): ?>
                <a href="favorites.php" class="<?php echo $current_page === 'favorites.php' ? 'active' : ''; ?>">Saved</a>
                <a href="my_orders.php" class="<?php echo $current_page === 'my_orders.php' ? 'active' : ''; ?>">My Orders</a>
            <?php endif; ?>

            <?php if (is_admin()): ?>
                <a href="admin.php" class="<?php echo $current_page === 'admin.php' ? 'active' : ''; ?>">Products</a>
                <a href="admin_orders.php" class="<?php echo $current_page === 'admin_orders.php' ? 'active' : ''; ?>">Orders</a>
                <a href="favorites.php" class="<?php echo $current_page === 'favorites.php' ? 'active' : ''; ?>">Saved</a>
            <?php endif; ?>
        </nav>

        <div class="nav-actions">
            <a href="cart.php" class="cart-link <?php echo $current_page === 'cart.php' ? 'active' : ''; ?>">
                Cart <span class="cart-badge"><?php echo $cart_qty; ?></span>
            </a>

            <?php if (is_logged_in()): ?>
                <span class="user-pill">
                    <?php echo e($_SESSION['user_name'] ?? 'User'); ?>
                    <?php if (is_admin()): ?><small class="role-dot">ADMIN</small><?php endif; ?>
                </span>
                <a href="logout.php" class="btn btn-outline-light btn-sm">Sign Out</a>
            <?php else: ?>
                <a href="login.php" class="btn btn-outline-light btn-sm">Sign In</a>
                <a href="register.php" class="btn btn-primary btn-sm">Register</a>
            <?php endif; ?>
        </div>
    </div>
</header>

<main class="container main-content">
    <?php if ($flash): ?>
        <div class="alert alert-<?php echo e($flash['type']); ?>" role="status">
            <?php echo e($flash['message']); ?>
        </div>
    <?php endif; ?>
