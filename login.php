<?php
require 'config.php';

$redirect_key = trim($_GET['redirect'] ?? $_POST['redirect'] ?? '');
$redirect_map = [
    'cart'      => 'cart.php',
    'favorites' => 'favorites.php',
    'my_orders' => 'my_orders.php',
    'admin'     => 'admin.php',
];

if (is_logged_in()) {
    header('Location: ' . (is_admin() ? 'admin.php' : 'index.php'));
    exit;
}

$error = '';
$email_val = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email_val = trim($_POST['email'] ?? '');
    $password = (string)($_POST['password'] ?? '');

    if ($email_val === '' || $password === '') {
        $error = 'Please enter both your email and password.';
    } elseif (!filter_var($email_val, FILTER_VALIDATE_EMAIL)) {
        $error = 'Please enter a valid email address.';
    } else {
        $stmt = $pdo->prepare('SELECT id, full_name, email, password_hash, role FROM users WHERE email = ? LIMIT 1');
        $stmt->execute([$email_val]);
        $user = $stmt->fetch();

        if ($user && password_verify($password, $user['password_hash'])) {
            session_regenerate_id(true);
            $_SESSION['user_id'] = (int)$user['id'];
            $_SESSION['user_name'] = $user['full_name'];
            $_SESSION['user_email'] = $user['email'];
            $_SESSION['user_role'] = $user['role'];

            set_flash('success', 'Welcome back, ' . $user['full_name'] . '!');

            if (isset($redirect_map[$redirect_key])) {
                $target = $redirect_map[$redirect_key];
                if ($target === 'admin.php' && $user['role'] !== 'admin') {
                    $target = 'index.php';
                }
                header('Location: ' . $target);
                exit;
            }

            header('Location: ' . ($user['role'] === 'admin' ? 'admin.php' : 'index.php'));
            exit;
        } else {
            $error = 'Invalid email or password.';
        }
    }
}

$page_title = 'Sign In';
include 'header.php';
?>

<div class="auth-wrap">
    <section class="panel">
        <h2>Sign In to IST STORE</h2>

        <?php if (($_GET['msg'] ?? '') === 'login_required'): ?>
            <div class="alert alert-info">Please sign in to place your order or access your account.</div>
        <?php endif; ?>

        <?php if ($error !== ''): ?>
            <div class="alert alert-error"><?php echo e($error); ?></div>
        <?php endif; ?>

        <form action="login.php" method="POST" data-validate="login" novalidate>
            <input type="hidden" name="redirect" value="<?php echo e($redirect_key); ?>">

            <div class="form-group">
                <label for="email">Email Address</label>
                <input id="email" type="email" name="email" value="<?php echo e($email_val); ?>" required placeholder="name@example.com">
            </div>

            <div class="form-group">
                <label for="password">Password</label>
                <div class="password-wrap">
                    <input id="password" type="password" name="password" required placeholder="Enter password">
                    <button type="button" class="pw-toggle" data-target="password" aria-label="Show password">Show</button>
                </div>
            </div>

            <button type="submit" class="btn btn-primary btn-block">Sign In</button>
        </form>

        <p class="muted" style="margin-top:14px;text-align:center;">
            Don't have an account? <a href="register.php" style="color:var(--accent);font-weight:600;">Create one</a>
        </p>

        <div class="demo-box">
            <strong>Demo Test Accounts (seeded in <code>database.sql</code>):</strong><br>
            &bull; <strong>Admin:</strong> <code>admin@iststore.com</code> / <code>admin123</code><br>
            &bull; <strong>Member:</strong> <code>member@iststore.com</code> / <code>123456</code>
        </div>
    </section>
</div>

<?php include 'footer.php'; ?>
