<?php
declare(strict_types=1);

function current_user(): ?array
{
    static $loaded = false;
    static $user = null;
    if ($loaded) {
        return $user;
    }
    $loaded = true;
    $id = (int) ($_SESSION['user_id'] ?? 0);
    if ($id < 1) {
        return null;
    }
    $stmt = db()->prepare('SELECT id, username, full_name, role, must_change_password, is_active FROM users WHERE id = ?');
    $stmt->execute([$id]);
    $user = $stmt->fetch() ?: null;
    if (!$user || !(bool) $user['is_active']) {
        unset($_SESSION['user_id']);
        $user = null;
    }
    return $user;
}

function require_login(): array
{
    $user = current_user();
    if (!$user) {
        flash('warning', 'Sign in to continue.');
        redirect('/login.php');
    }
    $path = (string) parse_url($_SERVER['REQUEST_URI'] ?? '', PHP_URL_PATH);
    if ((bool) $user['must_change_password'] && !str_ends_with($path, '/modules/settings/index.php')) {
        flash('warning', 'Change the temporary password to continue.');
        redirect('/modules/settings/index.php');
    }
    return $user;
}

function require_role(string ...$roles): array
{
    $user = require_login();
    if (!in_array($user['role'], $roles, true)) {
        http_response_code(403);
        $page_title = 'Access restricted';
        $active_nav = '';
        require __DIR__ . '/header.php';
        require __DIR__ . '/sidebar.php';
        echo '<main class="main-content"><div class="empty-state"><span class="empty-icon">↗</span><h1>Access restricted</h1><p>Your account does not have permission to open this page.</p><a class="button button-primary" href="' . e(url('/dashboard.php')) . '">Return to dashboard</a></div></main>';
        require __DIR__ . '/footer.php';
        exit;
    }
    return $user;
}
