</main>

<footer class="site-footer">
    <div class="container footer-inner">
        <div>
            <strong><?php echo e(SITE_NAME); ?></strong> &mdash; Curated Gaming &amp; Desk Gear
            <div class="footer-note">IMS207 / IMS301 Course Project &middot; Topic C1 Mini Online Shop (Demo orders only &mdash; no real payment).</div>
        </div>
        <div class="footer-links">
            <a href="index.php">Shop</a>
            <a href="cart.php">Cart</a>
            <?php if (is_admin()): ?>
                <a href="admin.php">Admin Panel</a>
            <?php elseif (is_logged_in()): ?>
                <a href="my_orders.php">My Orders</a>
            <?php else: ?>
                <a href="login.php">Sign In</a>
            <?php endif; ?>
        </div>
    </div>
</footer>
<script src="script.js" defer></script>
</body>
</html>
