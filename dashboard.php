<?php
require_once __DIR__ . '/includes/bootstrap.php';
$user = require_login();
$pdo = db();
$counts = [
    'medicines' => (int) $pdo->query('SELECT COUNT(*) FROM medicines WHERE is_active = 1')->fetchColumn(),
    'available' => (int) $pdo->query('SELECT COUNT(DISTINCT m.id) FROM medicines m JOIN medicine_batches b ON b.medicine_id = m.id WHERE m.is_active = 1 AND b.quantity > 0 AND b.expiration_date >= CURDATE()')->fetchColumn(),
    'low' => (int) $pdo->query('SELECT COUNT(*) FROM (SELECT m.id, m.reorder_level, COALESCE(SUM(CASE WHEN b.expiration_date >= CURDATE() THEN b.quantity ELSE 0 END),0) AS stock FROM medicines m LEFT JOIN medicine_batches b ON b.medicine_id=m.id WHERE m.is_active=1 GROUP BY m.id,m.reorder_level HAVING stock <= m.reorder_level) low_stock')->fetchColumn(),
    'expiring' => (int) $pdo->query('SELECT COUNT(DISTINCT medicine_id) FROM medicine_batches WHERE quantity > 0 AND expiration_date BETWEEN CURDATE() AND DATE_ADD(CURDATE(), INTERVAL 90 DAY)')->fetchColumn(),
    'expired' => (int) $pdo->query('SELECT COUNT(DISTINCT medicine_id) FROM medicine_batches WHERE quantity > 0 AND expiration_date < CURDATE()')->fetchColumn(),
];
$salesScope = $user['role'] === 'cashier' ? ' AND user_id = ' . (int) $user['id'] : '';
$stmt = $pdo->query('SELECT COUNT(*) AS transactions, COALESCE(SUM(total_amount),0) AS revenue FROM sales WHERE DATE(created_at)=CURDATE()' . $salesScope);
$todaySales = $stmt->fetch();
$month = $pdo->query('SELECT COUNT(*) AS transactions, COALESCE(SUM(total_amount),0) AS revenue FROM sales WHERE YEAR(created_at)=YEAR(CURDATE()) AND MONTH(created_at)=MONTH(CURDATE())' . $salesScope)->fetch();
$recent = $pdo->query('SELECT s.id,s.transaction_no,s.total_amount,s.created_at,c.full_name AS customer,u.full_name AS staff FROM sales s LEFT JOIN customers c ON c.id=s.customer_id JOIN users u ON u.id=s.user_id' . ($user['role'] === 'cashier' ? ' WHERE s.user_id=' . (int) $user['id'] : '') . ' ORDER BY s.created_at DESC LIMIT 6')->fetchAll();
$lowStock = $pdo->query('SELECT m.id,m.medicine_name,m.generic_name,m.reorder_level,COALESCE(SUM(CASE WHEN b.expiration_date >= CURDATE() THEN b.quantity ELSE 0 END),0) AS stock FROM medicines m LEFT JOIN medicine_batches b ON b.medicine_id=m.id WHERE m.is_active=1 GROUP BY m.id,m.medicine_name,m.generic_name,m.reorder_level HAVING stock <= m.reorder_level ORDER BY stock ASC LIMIT 5')->fetchAll();
$cashierMode = $user['role'] === 'cashier';
$cashierMedicines = [];
if ($cashierMode) {
    $cashierMedicines = $pdo->query('SELECT m.id,m.medicine_name,m.generic_name,m.dosage_strength,m.unit,m.selling_price,COALESCE(SUM(CASE WHEN b.expiration_date>=CURDATE() THEN b.quantity ELSE 0 END),0) AS available_stock FROM medicines m LEFT JOIN medicine_batches b ON b.medicine_id=m.id WHERE m.is_active=1 GROUP BY m.id ORDER BY m.medicine_name LIMIT 100')->fetchAll();
    foreach ($cashierMedicines as &$medicine) {
        $medicine['sell_url'] = url('/modules/pos/index.php?q=' . rawurlencode($medicine['medicine_name']));
        $medicine['stock_url'] = url('/modules/inventory/index.php?medicine=' . (int) $medicine['id']);
    }
    unset($medicine);
}
$expiringRows = $pdo->query('SELECT m.medicine_name,b.batch_number,b.quantity,b.expiration_date FROM medicine_batches b JOIN medicines m ON m.id=b.medicine_id WHERE b.quantity>0 AND b.expiration_date BETWEEN CURDATE() AND DATE_ADD(CURDATE(),INTERVAL 60 DAY) ORDER BY b.expiration_date ASC LIMIT 5')->fetchAll();
$dailyRows = $pdo->query('SELECT DATE(created_at) AS day, SUM(total_amount) AS revenue FROM sales WHERE created_at >= DATE_SUB(CURDATE(),INTERVAL 6 DAY)' . ($user['role'] === 'cashier' ? ' AND user_id=' . (int) $user['id'] : '') . ' GROUP BY DATE(created_at) ORDER BY day')->fetchAll();
$dailyMap = [];
foreach ($dailyRows as $row) $dailyMap[$row['day']] = (float) $row['revenue'];
$chart = [];
for ($i = 6; $i >= 0; $i--) {
    $day = date('Y-m-d', strtotime("-{$i} days"));
    $chart[] = ['label' => date('D', strtotime($day)), 'value' => $dailyMap[$day] ?? 0];
}
$peak = max(array_column($chart, 'value')) ?: 1;
$page_title = 'Overview'; $active_nav = 'dashboard';
require __DIR__ . '/includes/header.php';
?>
<main class="main-content<?= $cashierMode ? ' cashier-dashboard' : '' ?>">
    <div class="page-heading"><div><span class="eyebrow"><?= $cashierMode ? 'YOUR CASHIER WORKSPACE' : 'YOUR PHARMACY AT A GLANCE' ?></span><h1>Good <?= (int) date('G') < 12 ? 'morning' : ((int) date('G') < 17 ? 'afternoon' : 'evening') ?>, <?= e(explode(' ', $user['full_name'])[0]) ?>.</h1><p><?= $cashierMode ? 'Fast checkout, stock visibility, and your sales in one place.' : 'Here is what is happening across your store today.' ?></p></div><a class="button button-primary" href="<?= e(url('/modules/pos/index.php')) ?>"><span>＋</span> New sale</a></div>
    <?php if ($notice = flash()): ?><div class="alert alert-<?= e($notice['kind']) ?>"><?= e($notice['message']) ?></div><?php endif; ?>
    <section class="metric-grid" aria-label="Pharmacy summary">
        <article class="metric-card"><div class="metric-top"><span class="metric-icon icon-green">▤</span><span class="metric-caption">CATALOG</span></div><strong><?= number_format($counts['medicines']) ?></strong><span class="metric-label">Total medicines</span><a href="<?= e(url('/modules/medicines/index.php')) ?>">Open catalog <span>→</span></a></article>
        <article class="metric-card"><div class="metric-top"><span class="metric-icon icon-blue">✓</span><span class="metric-caption">IN STOCK</span></div><strong><?= number_format($counts['available']) ?></strong><span class="metric-label">Available medicines</span><a href="<?= e(url('/modules/medicines/index.php')) ?>">Check availability <span>→</span></a></article>
        <article class="metric-card"><div class="metric-top"><span class="metric-icon icon-amber">!</span><span class="metric-caption">ATTENTION</span></div><strong><?= number_format($counts['low']) ?></strong><span class="metric-label">Low stock medicines</span><a href="<?= e(url('/modules/inventory/index.php')) ?>">Review stock <span>→</span></a></article>
        <article class="metric-card"><div class="metric-top"><span class="metric-icon icon-violet">◷</span><span class="metric-caption">NEXT 90 DAYS</span></div><strong><?= number_format($counts['expiring']) ?></strong><span class="metric-label">Expiring medicines</span><a href="<?= e(url('/modules/expiration/index.php')) ?>">View expiry dates <span>→</span></a></article>
    </section>
    <section class="metric-grid metric-grid-secondary">
        <article class="metric-card compact-card"><span class="metric-caption">EXPIRED STOCK ITEMS</span><div class="metric-inline"><strong><?= number_format($counts['expired']) ?></strong><a href="<?= e(url('/modules/expiration/index.php?window=expired')) ?>">Review now →</a></div></article>
        <article class="metric-card compact-card"><span class="metric-caption">TODAY’S SALES</span><div class="metric-inline"><strong><?= money($todaySales['revenue']) ?></strong><span class="muted"><?= number_format((int) $todaySales['transactions']) ?> transactions</span></div></article>
        <article class="metric-card compact-card"><span class="metric-caption">THIS MONTH</span><div class="metric-inline"><strong><?= money($month['revenue']) ?></strong><span class="muted"><?= number_format((int) $month['transactions']) ?> transactions</span></div></article>
    </section>
    <?php if ($cashierMode): ?>
    <section class="panel cashier-finder" aria-labelledby="cashier-finder-title">
        <div class="panel-heading"><div><span class="eyebrow">QUICK CHECK</span><h2 id="cashier-finder-title">Find a medicine</h2><p>See current availability and jump straight into checkout.</p></div><span class="finder-shortcut"><kbd>/</kbd> to search</span></div>
        <label class="search-field cashier-search"><span aria-hidden="true">⌕</span><input id="cashier-medicine-search" type="search" placeholder="Search name, generic, or strength" autocomplete="off" aria-describedby="cashier-finder-hint"></label>
        <p class="finder-hint" id="cashier-finder-hint">Search the catalog, then choose a result to sell or review.</p>
        <div class="cashier-finder-results" id="cashier-medicine-results" aria-live="polite"><div class="finder-empty">Start typing to see matching medicines.</div></div>
        <script id="cashier-medicine-data" type="application/json"><?=json_encode($cashierMedicines,JSON_HEX_TAG|JSON_HEX_APOS|JSON_HEX_AMP|JSON_HEX_QUOT)?></script>
    </section>
    <?php endif; ?>
    <section class="dashboard-grid">
        <article class="panel chart-panel"><div class="panel-heading"><div><h2>Daily sales</h2><p>Revenue for the last seven days</p></div><span class="subtle-tag">THIS WEEK</span></div>
            <div class="chart-area" role="img" aria-label="Daily sales revenue for the last seven days">
                <?php foreach ($chart as $point): ?><div class="chart-column"><div class="chart-value"><?= $point['value'] > 0 ? e(number_format($point['value'], 0)) : '' ?></div><div class="chart-track"><div class="chart-bar" style="height:<?= max(3, (int) round($point['value'] / $peak * 100)) ?>%"></div></div><span><?= e($point['label']) ?></span></div><?php endforeach; ?>
            </div>
            <div class="chart-foot"><span>Total this month</span><strong><?= money($month['revenue']) ?></strong></div>
        </article>
        <article class="panel"><div class="panel-heading"><div><h2>Stock to review</h2><p>Items at or below their reorder level</p></div><a class="text-link" href="<?= e(url('/modules/inventory/index.php')) ?>">All stock →</a></div>
            <?php if (!$lowStock): ?><div class="inline-empty"><span class="success-mark">✓</span><div><strong>Stock looks healthy</strong><p>No low-stock items right now.</p></div></div><?php else: ?><div class="compact-list"><?php foreach ($lowStock as $item): ?><a class="compact-row" href="<?= e(url('/modules/inventory/index.php?medicine=' . $item['id'])) ?>"><span class="product-avatar">Rx</span><span class="compact-main"><strong><?= e($item['medicine_name']) ?></strong><small><?= e($item['generic_name']) ?></small></span><span class="stock-count <?= (int) $item['stock'] === 0 ? 'stock-zero' : '' ?>"><?= number_format((int) $item['stock']) ?><small>left</small></span></a><?php endforeach; ?></div><?php endif; ?>
        </article>
    </section>
    <section class="dashboard-grid dashboard-grid-lower">
        <article class="panel"><div class="panel-heading"><div><h2>Recent transactions</h2><p>Latest customer purchases</p></div><a class="text-link" href="<?= e(url('/modules/sales/index.php')) ?>">View all →</a></div>
            <?php if (!$recent): ?><div class="empty-inline">No sales recorded yet. Completed transactions will appear here.</div><?php else: ?><div class="table-wrap"><table><thead><tr><th>Transaction</th><th>Customer</th><th>Time</th><th class="align-right">Amount</th></tr></thead><tbody><?php foreach ($recent as $sale): ?><tr><td><a class="table-link" href="<?= e(url('/modules/sales/receipt.php?id=' . $sale['id'])) ?>"><?= e($sale['transaction_no']) ?></a><small class="cell-sub">by <?= e($sale['staff']) ?></small></td><td><?= e($sale['customer'] ?: 'Walk-in') ?></td><td><?= e(date_label($sale['created_at'], 'M j · g:i A')) ?></td><td class="align-right strong"><?= money($sale['total_amount']) ?></td></tr><?php endforeach; ?></tbody></table></div><?php endif; ?>
        </article>
        <article class="panel"><div class="panel-heading"><div><h2>Coming up</h2><p>Batch expiry within 60 days</p></div><a class="text-link" href="<?= e(url('/modules/expiration/index.php')) ?>">Monitor →</a></div>
            <?php if (!$expiringRows): ?><div class="inline-empty"><span class="success-mark">✓</span><div><strong>No near dates</strong><p>No batches expire in the next 60 days.</p></div></div><?php else: ?><div class="compact-list"><?php foreach ($expiringRows as $batch): ?><div class="compact-row"><span class="calendar-icon">◷</span><span class="compact-main"><strong><?= e($batch['medicine_name']) ?></strong><small>Batch <?= e($batch['batch_number']) ?> · <?= (int) $batch['quantity'] ?> units</small></span><span class="expiry-date"><?= e(date_label($batch['expiration_date'], 'M j')) ?></span></div><?php endforeach; ?></div><?php endif; ?>
        </article>
    </section>
</main>
<?php require __DIR__ . '/includes/footer.php'; ?>
