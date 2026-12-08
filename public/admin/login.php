<?php
require dirname(__DIR__, 2) . '/app/bootstrap.php';
$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_verify()) $error = 'Your session expired. Please try again.';
    else {
        $attemptKey = 'login_attempts_' . hash('sha256', ($_SERVER['REMOTE_ADDR'] ?? 'local'));
        $attempts = $_SESSION[$attemptKey] ?? ['count'=>0,'until'=>0];
        if (time() < (int)$attempts['until']) {
            $error = 'Too many attempts. Please try again later.';
        } else {
        $admin = db_one("SELECT * FROM admins WHERE email = ?", [trim((string)$_POST['email'])]);
        if ($admin && password_verify((string)($_POST['password'] ?? ''), $admin['password_hash'])) {
            $_SESSION[$attemptKey] = ['count'=>0,'until'=>0];
            session_regenerate_id(true);
            $_SESSION['admin_id'] = $admin['id'];
            $_SESSION['admin_name'] = $admin['name'];
            header('Location: /admin/');
            exit;
        }
        $attempts['count']++;
        if ($attempts['count'] >= 5) $attempts['until'] = time() + 900;
        $_SESSION[$attemptKey] = $attempts;
        $error = 'Invalid email or password.';
        }
    }
}
?>
<!doctype html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width"><title>Admin Login</title><link rel="stylesheet" href="/assets/css/admin.css"></head>
<body class="login-body"><main class="login-card"><p class="admin-brand">FATIMA CONFEZIONI SRLS</p><h1>Website administration</h1><?php if ($error): ?><p class="alert"><?= e($error) ?></p><?php endif; ?><form method="post"><input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>"><label>Email<input type="email" name="email" required></label><label>Password<input type="password" name="password" required></label><button type="submit">Sign in</button></form></main></body></html>
