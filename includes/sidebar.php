<?php
$role = $signedInUser['role'] ?? '';
$navItems = [
    ['dashboard', 'Overview', '/dashboard.php', '⌂', ['admin', 'pharmacist', 'cashier']],
    ['medicines', 'Medicines', '/modules/medicines/index.php', '▤', ['admin', 'pharmacist', 'cashier']],
    ['categories', 'Categories', '/modules/categories/index.php', '▦', ['admin']],
    ['inventory', 'Inventory', '/modules/inventory/index.php', '▧', ['admin', 'pharmacist', 'cashier']],
    ['pos', 'Point of sale', '/modules/pos/index.php', '＋', ['admin', 'pharmacist', 'cashier']],
    ['sales', 'Sales transactions', '/modules/sales/index.php', '↗', ['admin', 'pharmacist', 'cashier']],
    ['prescriptions', 'Prescriptions', '/modules/prescriptions/index.php', '✚', ['admin', 'pharmacist', 'cashier']],
    ['expiration', 'Expiration monitoring', '/modules/expiration/index.php', '◷', ['admin', 'pharmacist', 'cashier']],
    ['reports', 'Sales reports', '/modules/reports/index.php', '▥', ['admin', 'pharmacist']],
    ['users', 'User management', '/modules/users/index.php', '♙', ['admin']],
    ['settings', 'Settings', '/modules/settings/index.php', '⚙', ['admin', 'pharmacist', 'cashier']],
];
?>
<nav class="primary-nav" aria-label="Main navigation">
    <span class="nav-section-label">WORKSPACE</span>
    <?php foreach ($navItems as [$key, $label, $path, $icon, $roles]): ?>
        <?php if (in_array($role, $roles, true)): ?>
            <a class="nav-link <?= $active_nav === $key ? 'is-active' : '' ?>" href="<?= e(url($path)) ?>"><span class="nav-icon"><?= e($icon) ?></span><?= e($label) ?></a>
        <?php endif; ?>
    <?php endforeach; ?>
</nav>
