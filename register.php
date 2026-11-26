<?php
require_once __DIR__ . '/includes/bootstrap.php';
if (current_user()) {
    redirect('/dashboard.php');
}
$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $fullName = post_string('full_name', 160);
    $username = post_string('username', 80);
    $password = (string) ($_POST['password'] ?? '');
    $confirm = (string) ($_POST['confirm_password'] ?? '');
    if ($fullName === '' || !preg_match('/^[A-Za-z0-9._-]{3,80}$/', $username)) {
        $error = 'Enter your name and a username using 3–80 letters, numbers, dots, underscores, or hyphens.';
    } elseif (strlen($password) < 12) {
        $error = 'Choose a password with at least 12 characters.';
    } elseif ($password !== $confirm) {
        $error = 'The password and confirmation do not match.';
    } else {
        try {
            $stmt = db()->prepare('SELECT id FROM users WHERE username = ? LIMIT 1');
            $stmt->execute([$username]);
            if ($stmt->fetch()) {
                $error = 'That username is already in use.';
            } else {
                $stmt = db()->prepare('INSERT INTO users (username,password_hash,full_name,role,must_change_password,is_active) VALUES (?,?,?,\'cashier\',1,0)');
                $stmt->execute([$username,password_hash($password,PASSWORD_DEFAULT),$fullName]);
                flash('success', 'Registration submitted. An administrator must approve your account before you can sign in.');
                redirect('/login.php');
            }
        } catch (PDOException $exception) {
            if ($exception->getCode() === '23000') {
                $error = 'That username is already in use.';
            } else {
                error_log('Account registration failed: ' . $exception->getMessage());
                $error = 'We could not submit the registration. Please try again later.';
            }
        }
    }
}
?>
<!doctype html>
<html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>Request an account · Generic Pharmacy</title><link rel="stylesheet" href="<?= e(url('/assets/css/app.css')) ?>?v=<?= (int) filemtime(__DIR__ . '/assets/css/app.css') ?>"></head>
<body class="login-page">
<div class="login-decoration login-decoration-one"></div><div class="login-decoration login-decoration-two"></div>
<main class="login-layout">
    <section class="login-story">
        <a class="brand brand-light" href="<?= e(url('/login.php')) ?>"><span class="brand-mark">G</span><span><strong>Generic Pharmacy</strong><small>Sales & Inventory System</small></span></a>
        <div class="login-story-copy"><span class="pill pill-light">STAFF ACCOUNT REQUEST</span><h1>One workspace for better pharmacy service.</h1><p>Request staff access to view medicine availability and help with pharmacy sales.</p></div>
        <div class="login-story-foot"><span class="status-dot"></span>Account approval required</div>
    </section>
    <section class="login-panel"><div class="login-card">
        <span class="eyebrow">CREATE A STAFF REQUEST</span><h2>Request an account</h2><p class="muted">New requests receive cashier access and stay inactive until an administrator approves them.</p>
        <?php if ($error): ?><div class="alert alert-error"><?= e($error) ?></div><?php endif; ?>
        <form method="post" class="form-stack" autocomplete="on">
            <?= csrf_field() ?>
            <label>Full name<input name="full_name" autocomplete="name" maxlength="160" required value="<?= e($_POST['full_name'] ?? '') ?>"></label>
            <label>Username<input name="username" autocomplete="username" minlength="3" maxlength="80" pattern="[A-Za-z0-9._-]+" required value="<?= e($_POST['username'] ?? '') ?>"></label>
            <label>Password<input type="password" name="password" autocomplete="new-password" minlength="12" required></label>
            <label>Confirm password<input type="password" name="confirm_password" autocomplete="new-password" minlength="12" required></label>
            <button class="button button-primary button-wide" type="submit">Submit request <span aria-hidden="true">→</span></button>
        </form>
        <div class="registration-prompt">Already have an account? <a href="<?= e(url('/login.php')) ?>">Sign in</a></div>
    </div><div class="login-copyright">© <?= date('Y') ?> Generic Pharmacy · Inabanga, Bohol</div></section>
</main>
</body></html>