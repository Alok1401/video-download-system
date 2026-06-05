<?php
/**
 * Authentication Handler
 */
require_once __DIR__ . '/config/helpers.php';

$action = $_GET['action'] ?? 'login';

// Process form submissions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if ($action === 'login') {
        $email = trim($_POST['email'] ?? '');
        $password = $_POST['password'] ?? '';

        if (empty($email) || empty($password)) {
            $error = "All fields are required.";
        } else {
            $stmt = $pdo->prepare("SELECT * FROM users WHERE email = ? AND is_active = 1");
            $stmt->execute([$email]);
            $user = $stmt->fetch();

            if ($user && password_verify($password, $user['password'])) {
                $_SESSION['user_id'] = $user['user_id'];
                $_SESSION['user_name'] = $user['name'];
                $_SESSION['user_email'] = $user['email'];
                $_SESSION['account_type'] = $user['account_type'];

                if ($user['account_type'] === 'admin') {
                    redirect('admin.php', 'Welcome back, Admin!', 'success');
                }
                redirect('index.php', 'Welcome back, ' . $user['name'] . '!', 'success');
            } else {
                $error = "Invalid email or password.";
            }
        }
    } elseif ($action === 'register') {
        $name = trim($_POST['name'] ?? '');
        $email = trim($_POST['email'] ?? '');
        $password = $_POST['password'] ?? '';
        $confirm = $_POST['confirm_password'] ?? '';

        if (empty($name) || empty($email) || empty($password)) {
            $error = "All fields are required.";
        } elseif ($password !== $confirm) {
            $error = "Passwords do not match.";
        } elseif (strlen($password) < 6) {
            $error = "Password must be at least 6 characters.";
        } else {
            $stmt = $pdo->prepare("SELECT user_id FROM users WHERE email = ?");
            $stmt->execute([$email]);
            if ($stmt->fetch()) {
                $error = "Email already registered.";
            } else {
                $hash = password_hash($password, PASSWORD_DEFAULT);
                $stmt = $pdo->prepare("INSERT INTO users (name, email, password) VALUES (?, ?, ?)");
                $stmt->execute([$name, $email, $hash]);

                $userId = $pdo->lastInsertId();
                createNotification($userId, 'Welcome to VidVault!', 'Your account has been created. Enjoy 1 free download per day!', 'system');

                $_SESSION['user_id'] = $userId;
                $_SESSION['user_name'] = $name;
                $_SESSION['user_email'] = $email;
                $_SESSION['account_type'] = 'free';

                redirect('index.php', 'Account created successfully! Welcome to VidVault.', 'success');
            }
        }
    }
}

if ($action === 'logout') {
    session_destroy();
    session_start();
    redirect('auth.php?action=login', 'You have been logged out.', 'info');
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= $action === 'register' ? 'Create Account' : 'Sign In' ?> — VidVault</title>
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>
    <div class="auth-wrapper">
        <div class="auth-card">
            <div class="text-center mb-6">
                <div class="nav-brand" style="justify-content:center;font-size:1.8rem;margin-bottom:8px;">🎬 VidVault</div>
            </div>

            <?php if ($action === 'login'): ?>
                <h1>Welcome Back</h1>
                <p class="subtitle">Sign in to continue downloading videos</p>

                <?php if (!empty($error)): ?>
                    <div class="flash-message flash-error" style="position:static;margin-bottom:16px;">
                        <span>❌ <?= e($error) ?></span>
                    </div>
                <?php endif; ?>

                <form method="POST" action="auth.php?action=login">
                    <div class="form-group">
                        <label class="form-label">Email Address</label>
                        <input type="email" name="email" class="form-input" placeholder="you@example.com" value="<?= e($email ?? '') ?>" required>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Password</label>
                        <input type="password" name="password" class="form-input" placeholder="Enter your password" required>
                    </div>
                    <button type="submit" class="btn btn-primary btn-block btn-lg">Sign In</button>
                </form>
                <div class="auth-footer">
                    Don't have an account? <a href="auth.php?action=register">Create one</a>
                </div>

            <?php elseif ($action === 'register'): ?>
                <h1>Create Account</h1>
                <p class="subtitle">Join VidVault and start downloading videos</p>

                <?php if (!empty($error)): ?>
                    <div class="flash-message flash-error" style="position:static;margin-bottom:16px;">
                        <span>❌ <?= e($error) ?></span>
                    </div>
                <?php endif; ?>

                <form method="POST" action="auth.php?action=register">
                    <div class="form-group">
                        <label class="form-label">Full Name</label>
                        <input type="text" name="name" class="form-input" placeholder="Your full name" value="<?= e($name ?? '') ?>" required>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Email Address</label>
                        <input type="email" name="email" class="form-input" placeholder="you@example.com" value="<?= e($email ?? '') ?>" required>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Password</label>
                        <input type="password" name="password" class="form-input" placeholder="Minimum 6 characters" required>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Confirm Password</label>
                        <input type="password" name="confirm_password" class="form-input" placeholder="Re-enter password" required>
                    </div>
                    <button type="submit" class="btn btn-primary btn-block btn-lg">Create Account</button>
                </form>
                <div class="auth-footer">
                    Already have an account? <a href="auth.php?action=login">Sign in</a>
                </div>
            <?php endif; ?>
        </div>
    </div>
</body>
</html>
