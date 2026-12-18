<?php
require 'config.php';

if (is_logged_in()) {
    header('Location: index.php');
    exit;
}

$error = '';
$full_name = '';
$email = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $full_name = trim($_POST['full_name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $password = (string)($_POST['password'] ?? '');
    $confirm = (string)($_POST['password_confirm'] ?? '');

    if ($full_name === '' || $email === '' || $password === '') {
        $error = 'All fields are required.';
    } elseif (mb_strlen($full_name, 'UTF-8') < 2 || mb_strlen($full_name, 'UTF-8') > 100) {
        $error = 'Full name must be between 2 and 100 characters.';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = 'Please enter a valid email address.';
    } elseif (strlen($password) < 6) {
        $error = 'Password must be at least 6 characters long.';
    } elseif ($password !== $confirm) {
        $error = 'Passwords do not match.';
    } else {
        $hash = password_hash($password, PASSWORD_DEFAULT);
        $role = 'member'; // Registration form can never create an admin account

        try {
            $stmt = $pdo->prepare('INSERT INTO users (full_name, email, password_hash, role) VALUES (?, ?, ?, ?)');
            $stmt->execute([$full_name, $email, $hash, $role]);
            $new_id = (int)$pdo->lastInsertId();

            session_regenerate_id(true);
            $_SESSION['user_id'] = $new_id;
            $_SESSION['user_name'] = $full_name;
            $_SESSION['user_email'] = $email;
            $_SESSION['user_role'] = $role;

            set_flash('success', 'Account created! Welcome to IST STORE, ' . $full_name . '.');
            header('Location: index.php');
            exit;
        } catch (PDOException $e) {
            if ((int)($e->errorInfo[1] ?? 0) === 1062) {
                $error = 'This email address is already registered.';
            } else {
                $error = 'Registration failed. Please try again.';
            }
        }
    }
}

$page_title = 'Create Account';
include 'header.php';
?>

<div class="auth-wrap">
    <section class="panel">
        <h2>Create Member Account</h2>

        <?php if ($error !== ''): ?>
            <div class="alert alert-error"><?php echo e($error); ?></div>
        <?php endif; ?>

        <form action="register.php" method="POST" data-validate="register" novalidate>
            <div class="form-group">
                <label for="full_name">Full Name</label>
                <input id="full_name" type="text" name="full_name" value="<?php echo e($full_name); ?>" minlength="2" maxlength="100" required placeholder="e.g. Deniz Kaya">
            </div>

            <div class="form-group">
                <label for="email">Email Address</label>
                <input id="email" type="email" name="email" value="<?php echo e($email); ?>" required placeholder="deniz@example.com">
            </div>

            <div class="form-group">
                <label for="password">Password (min 6 chars)</label>
                <div class="password-wrap">
                    <input id="password" type="password" name="password" minlength="6" required>
                    <button type="button" class="pw-toggle" data-target="password" aria-label="Show password">Show</button>
                </div>
            </div>

            <div class="form-group">
                <label for="password_confirm">Confirm Password</label>
                <div class="password-wrap">
                    <input id="password_confirm" type="password" name="password_confirm" minlength="6" required>
                    <button type="button" class="pw-toggle" data-target="password_confirm" aria-label="Show password">Show</button>
                </div>
            </div>

            <button type="submit" class="btn btn-primary btn-block">Create Account</button>
        </form>

        <p class="muted" style="margin-top:14px;text-align:center;">
            Already have an account? <a href="login.php" style="color:var(--accent);font-weight:600;">Sign In</a>
        </p>
    </section>
</div>

<?php include 'footer.php'; ?>
