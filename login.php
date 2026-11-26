<?php
require_once __DIR__ . '/includes/bootstrap.php';
if (current_user()) {
    redirect('/dashboard.php');
}
$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $username = trim((string) ($_POST['username'] ?? ''));
    $password = (string) ($_POST['password'] ?? '');
    $stmt = db()->prepare('SELECT id, password_hash, is_active FROM users WHERE username = ? LIMIT 1');
    $stmt->execute([$username]);
    $user = $stmt->fetch();
    if ($user && (bool) $user['is_active'] && password_verify($password, $user['password_hash'])) {
        session_regenerate_id(true);
        $_SESSION['user_id'] = (int) $user['id'];
        if (password_needs_rehash($user['password_hash'], PASSWORD_DEFAULT)) {
            db()->prepare('UPDATE users SET password_hash = ? WHERE id = ?')->execute([password_hash($password, PASSWORD_DEFAULT), $user['id']]);
        }
        redirect('/dashboard.php');
    }
    $error = 'The username or password was not recognized.';
}
$notice = flash();
?>
<!doctype html>
<html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>Sign in · Generic Pharmacy</title><link rel="stylesheet" href="<?= e(url('/assets/css/app.css')) ?>?v=<?= (int) filemtime(__DIR__ . '/assets/css/app.css') ?>"></head>
<body class="login-page">
<div class="login-decoration login-decoration-one"></div><div class="login-decoration login-decoration-two"></div>
<main class="login-layout">
    <section class="login-story">
        <a class="brand brand-light" href="<?= e(url('/login.php')) ?>"><span class="brand-mark">G</span><span><strong>Generic Pharmacy</strong><small>Sales & Inventory System</small></span></a>
        <div class="login-story-copy"><span class="pill pill-light">PHARMACY OPERATIONS</span><h1>Clarity for every counter, shelf, and transaction.</h1><p>Manage medicine stock, prescriptions, and daily sales from one connected workspace.</p>
            <div class="login-story-highlights"><div class="login-highlight"><span class="login-highlight-icon">▤</span><span><strong>Stock in view</strong><small>Batch level availability</small></span></div><div class="login-highlight"><span class="login-highlight-icon">＋</span><span><strong>Checkout, made clear</strong><small>Focused counter workflow</small></span></div><div class="login-highlight"><span class="login-highlight-icon">◷</span><span><strong>Dates you can trust</strong><small>Expiration visibility</small></span></div></div>
        </div>
        <div class="login-story-foot"><span class="status-dot"></span>Local pharmacy workspace</div>
    </section>
    <section class="login-panel"><div class="login-card">
        <span class="eyebrow">WELCOME BACK</span><h2>Sign in to your workspace</h2><p class="muted">Use your assigned pharmacy account to continue.</p>
        <?php if ($notice): ?><div class="alert alert-<?= e($notice['kind']) ?>"><?= e($notice['message']) ?></div><?php endif; ?>
        <?php if ($error): ?><div class="alert alert-error"><?= e($error) ?></div><?php endif; ?>
        <form method="post" class="form-stack" autocomplete="on">
            <?= csrf_field() ?>
            <label>Username<input name="username" autocomplete="username" required autofocus maxlength="80"></label>
            <label>Password<span class="password-field"><input id="login-password" type="password" name="password" autocomplete="current-password" required><button class="password-toggle" type="button" data-password-toggle aria-controls="login-password" aria-label="Show password" aria-pressed="false"><svg class="password-eye-icon" data-eye-state="show" viewBox="0 0 24 24" aria-hidden="true" focusable="false"><path d="M2.5 12s3.5-6 9.5-6 9.5 6 9.5 6-3.5 6-9.5 6-9.5-6-9.5-6Z"/><circle cx="12" cy="12" r="2.8"/></svg><svg class="password-eye-icon" data-eye-state="hide" viewBox="0 0 24 24" aria-hidden="true" focusable="false" hidden><path d="m3 3 18 18"/><path d="M10.6 6.1A10.7 10.7 0 0 1 12 6c6 0 9.5 6 9.5 6a16.8 16.8 0 0 1-3.5 3.9M6.2 6.2A17.5 17.5 0 0 0 2.5 12s3.5 6 9.5 6c1.1 0 2.1-.2 3-.5"/></svg></button></span></label>
            <button class="button button-primary button-wide" type="submit">Sign in <span aria-hidden="true">→</span></button>
        </form>
        <div class="registration-prompt">New to this workspace? <a href="<?= e(url('/register.php')) ?>">Request an account</a></div>
        <p class="login-help">For initial setup, import the database and sign in with the temporary administrator account described in the README.</p>
    </div><div class="login-copyright">© <?= date('Y') ?> Generic Pharmacy · Inabanga, Bohol</div></section>
</main>
<script>
(() => {
    const toggle = document.querySelector('[data-password-toggle]');
    const password = document.getElementById('login-password');
    if (!toggle || !password) return;
    const showEye = toggle.querySelector('[data-eye-state="show"]');
    const hideEye = toggle.querySelector('[data-eye-state="hide"]');
    toggle.addEventListener('click', () => {
        const reveal = password.type === 'password';
        password.type = reveal ? 'text' : 'password';
        toggle.setAttribute('aria-pressed', String(reveal));
        toggle.setAttribute('aria-label', reveal ? 'Hide password' : 'Show password');
        if (showEye) showEye.hidden = reveal;
        if (hideEye) hideEye.hidden = !reveal;
    });
})();
</script>
</body></html>
