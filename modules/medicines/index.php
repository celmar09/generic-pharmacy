<?php
require_once __DIR__ . '/../../includes/bootstrap.php';
$user = require_login();
$isAdmin = $user['role'] === 'admin';
$pdo = db();
$returnPath = '/modules/medicines/index.php';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $action = post_string('action', 30);
    if ($action === 'save') {
        if (!$isAdmin) { http_response_code(403); exit('Access restricted.'); }
        $id = (int) ($_POST['id'] ?? 0);
        $categoryId = positive_int($_POST['category_id'] ?? null);
        $name = post_string('medicine_name', 160);
        $generic = post_string('generic_name', 160);
        $brand = post_string('brand_name', 160);
        $description = post_string('description', 2000);
        $strength = post_string('dosage_strength', 100);
        $unit = post_string('unit', 40);
        $purchase = $_POST['purchase_price'] ?? '';
        $selling = $_POST['selling_price'] ?? '';
        $reorder = filter_var($_POST['reorder_level'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 0, 'max_range' => 1000000]]);
        if (!$categoryId || $name === '' || $generic === '' || $unit === '' || !is_numeric($purchase) || !is_numeric($selling) || (float)$purchase < 0 || (float)$selling <= 0 || $reorder === false) {
            flash('error', 'Complete the required medicine fields and use valid prices and reorder quantities.');
            redirect($returnPath . ($id ? '?edit=' . $id : ''));
        }
        try {
            $values = [$categoryId, $name, $generic, $brand ?: null, $description ?: null, $strength ?: null, $unit, (float)$purchase, (float)$selling, (int)$reorder, isset($_POST['requires_prescription']) ? 1 : 0];
            if ($id) {
                $values[] = $id;
                $pdo->prepare('UPDATE medicines SET category_id=?,medicine_name=?,generic_name=?,brand_name=?,description=?,dosage_strength=?,unit=?,purchase_price=?,selling_price=?,reorder_level=?,requires_prescription=? WHERE id=?')->execute($values);
                flash('success', 'Medicine details updated.');
            } else {
                $pdo->prepare('INSERT INTO medicines (category_id,medicine_name,generic_name,brand_name,description,dosage_strength,unit,purchase_price,selling_price,reorder_level,requires_prescription) VALUES (?,?,?,?,?,?,?,?,?,?,?)')->execute($values);
                flash('success', 'Medicine added. Record its first batch in Inventory.');
            }
        } catch (PDOException $exception) {
            flash('error', 'The medicine could not be saved. Check that the category exists and the details are valid.');
        }
        redirect($returnPath);
    }
    if ($action === 'delete') {
        if (!$isAdmin) { http_response_code(403); exit('Access restricted.'); }
        $id = positive_int($_POST['id'] ?? null);
        if (!$id) { flash('error', 'Invalid medicine record.'); redirect($returnPath); }
        $refs = $pdo->prepare('SELECT (SELECT COUNT(*) FROM sale_items WHERE medicine_id=?) + (SELECT COUNT(*) FROM stock_movements WHERE medicine_id=?) + (SELECT COUNT(*) FROM prescription_items WHERE medicine_id=?)');
        $refs->execute([$id,$id,$id]);
        if ((int) $refs->fetchColumn() > 0) {
            $pdo->prepare('UPDATE medicines SET is_active=0 WHERE id=?')->execute([$id]);
            flash('warning', 'This medicine has transaction history, so it was archived and hidden from new sales.');
        } else {
            $pdo->prepare('DELETE FROM medicine_batches WHERE medicine_id=?')->execute([$id]);
            $pdo->prepare('DELETE FROM medicines WHERE id=?')->execute([$id]);
            flash('success', 'Medicine removed.');
        }
        redirect($returnPath);
    }
}
$categories = $pdo->query('SELECT id,name FROM categories ORDER BY name')->fetchAll();
$edit = null;
if ($isAdmin && isset($_GET['edit'])) {
    $stmt = $pdo->prepare('SELECT * FROM medicines WHERE id=?'); $stmt->execute([(int)$_GET['edit']]); $edit = $stmt->fetch() ?: null;
}
$q = trim((string) ($_GET['q'] ?? ''));
$categoryFilter = positive_int($_GET['category'] ?? null);
$sql = 'SELECT m.*, c.name AS category_name, COALESCE(SUM(CASE WHEN b.expiration_date>=CURDATE() THEN b.quantity ELSE 0 END),0) AS available_stock, COALESCE(SUM(CASE WHEN b.quantity>0 AND b.expiration_date<CURDATE() THEN b.quantity ELSE 0 END),0) AS expired_stock FROM medicines m JOIN categories c ON c.id=m.category_id LEFT JOIN medicine_batches b ON b.medicine_id=m.id WHERE m.is_active=1';
$params = [];
if ($q !== '') { $sql .= ' AND (m.medicine_name LIKE ? OR m.generic_name LIKE ? OR COALESCE(m.brand_name,\'\') LIKE ?)'; $params = ["%{$q}%","%{$q}%","%{$q}%"]; }
if ($categoryFilter) { $sql .= ' AND m.category_id=?'; $params[] = $categoryFilter; }
$sql .= ' GROUP BY m.id,c.name ORDER BY m.medicine_name';
$stmt = $pdo->prepare($sql); $stmt->execute($params); $medicines = $stmt->fetchAll();
$page_title = 'Medicines'; $active_nav = 'medicines'; require __DIR__ . '/../../includes/header.php';
?>
<main class="main-content">
    <div class="page-heading"><div><span class="eyebrow">MEDICINE CATALOG</span><h1>Medicines</h1><p>Keep medicine details, prices, and sale availability in one place.</p></div><?php if ($isAdmin): ?><a class="button button-primary" href="#medicine-form"><span>＋</span> Add medicine</a><?php else: ?><a class="button button-primary" href="<?= e(url('/modules/pos/index.php')) ?>"><span>＋</span> New sale</a><?php endif; ?></div>
    <?php if ($notice=flash()): ?><div class="alert alert-<?= e($notice['kind']) ?>"><?= e($notice['message']) ?></div><?php endif; ?>
    <?php if ($isAdmin): ?><section class="panel form-panel" id="medicine-form"><div class="panel-heading"><div><h2><?= $edit ? 'Edit medicine' : 'Add a medicine' ?></h2><p>Batch number and expiration details are recorded in Inventory.</p></div><?php if ($edit): ?><a class="text-link" href="<?= e(url($returnPath)) ?>">Cancel edit</a><?php endif; ?></div>
        <form method="post" class="form-grid"><?= csrf_field() ?><input type="hidden" name="action" value="save"><input type="hidden" name="id" value="<?= e($edit['id'] ?? 0) ?>">
            <label>Medicine name <span class="required">*</span><input name="medicine_name" maxlength="160" value="<?= e($edit['medicine_name'] ?? '') ?>" required></label>
            <label>Generic name <span class="required">*</span><input name="generic_name" maxlength="160" value="<?= e($edit['generic_name'] ?? '') ?>" required></label>
            <label>Brand name<input name="brand_name" maxlength="160" value="<?= e($edit['brand_name'] ?? '') ?>"></label>
            <label>Category <span class="required">*</span><select name="category_id" required><option value="">Choose category</option><?php foreach ($categories as $category): ?><option value="<?= (int)$category['id'] ?>" <?= (int)($edit['category_id']??0)===(int)$category['id']?'selected':'' ?>><?= e($category['name']) ?></option><?php endforeach; ?></select></label>
            <label>Dosage / strength<input name="dosage_strength" maxlength="100" value="<?= e($edit['dosage_strength'] ?? '') ?>" placeholder="e.g. 500 mg"></label>
            <label>Unit <span class="required">*</span><input name="unit" maxlength="40" value="<?= e($edit['unit'] ?? 'tablet') ?>" required></label>
            <label>Purchase price<input type="number" name="purchase_price" min="0" step="0.01" value="<?= e($edit['purchase_price'] ?? '0.00') ?>" required></label>
            <label>Selling price <span class="required">*</span><input type="number" name="selling_price" min="0.01" step="0.01" value="<?= e($edit['selling_price'] ?? '') ?>" required></label>
            <label>Reorder level<input type="number" name="reorder_level" min="0" step="1" value="<?= e($edit['reorder_level'] ?? 10) ?>" required></label>
            <label class="checkbox-label"><input type="checkbox" name="requires_prescription" value="1" <?= !empty($edit['requires_prescription'])?'checked':'' ?>> Prescription required</label>
            <label class="span-two">Description<textarea name="description" rows="2" maxlength="2000"><?= e($edit['description'] ?? '') ?></textarea></label>
            <div class="form-actions span-two"><button class="button button-primary" type="submit"><?= $edit ? 'Save changes' : 'Add medicine' ?></button></div>
        </form>
    </section><?php endif; ?>
    <section class="panel"><div class="panel-heading"><div><h2>Medicine list</h2><p><?= count($medicines) ?> matching <?= count($medicines)===1?'record':'records' ?></p></div><span class="subtle-tag">LIVE STOCK</span></div>
        <form method="get" class="filter-bar"><label class="search-field"><span>⌕</span><input type="search" name="q" value="<?= e($q) ?>" placeholder="Search name, generic name, or brand"></label><select name="category"><option value="">All categories</option><?php foreach ($categories as $category): ?><option value="<?= (int)$category['id'] ?>" <?= $categoryFilter===(int)$category['id']?'selected':'' ?>><?= e($category['name']) ?></option><?php endforeach; ?></select><button class="button button-secondary" type="submit">Apply filters</button><?php if($q!==''||$categoryFilter): ?><a class="text-link" href="<?= e(url($returnPath)) ?>">Clear</a><?php endif; ?></form>
        <div class="table-wrap"><table><thead><tr><th>Medicine</th><th>Category</th><th>Price</th><th>Available</th><th>Reorder at</th><th>Prescription</th><?php if($isAdmin): ?><th class="align-right">Manage</th><?php endif; ?></tr></thead><tbody>
        <?php foreach($medicines as $item): $stock=(int)$item['available_stock']; ?><tr><td><div class="product-cell"><span class="product-avatar">Rx</span><span><strong><?= e($item['medicine_name']) ?></strong><small><?= e($item['generic_name']) ?><?= $item['dosage_strength']?' · '.e($item['dosage_strength']):'' ?></small><details class="medicine-details"><summary>View details</summary><div><strong>Brand:</strong> <?=e($item['brand_name']?:'Not specified')?><br><strong>Purchase price:</strong> <?=money($item['purchase_price'])?><br><strong>Description:</strong> <?=e($item['description']?:'No description')?></div></details></span></div></td><td><?= e($item['category_name']) ?></td><td class="strong"><?= money($item['selling_price']) ?><small class="cell-sub">per <?= e($item['unit']) ?></small></td><td><span class="status-pill <?= $stock==0?'status-danger':($stock<=(int)$item['reorder_level']?'status-warning':'status-good') ?>"><?= number_format($stock) ?> <?= $stock==1?'unit':'units' ?></span><?php if((int)$item['expired_stock']>0): ?><small class="cell-sub text-danger"><?= (int)$item['expired_stock'] ?> expired</small><?php endif; ?></td><td><?= number_format((int)$item['reorder_level']) ?> <?= e($item['unit']) ?></td><td><?= (int)$item['requires_prescription']?'<span class="status-pill status-violet">Required</span>':'<span class="muted">Not required</span>' ?></td><?php if($isAdmin): ?><td class="align-right"><div class="row-actions"><a class="button button-small button-secondary" href="<?= e(url($returnPath.'?edit='.$item['id'].'#medicine-form')) ?>">Edit</a><form method="post" data-confirm="Remove or archive this medicine? Existing records are retained when history exists."><?= csrf_field() ?><input type="hidden" name="action" value="delete"><input type="hidden" name="id" value="<?= (int)$item['id'] ?>"><button class="button button-small button-quiet-danger" type="submit">Remove</button></form></div></td><?php endif; ?></tr><?php endforeach; ?>
        <?php if(!$medicines): ?><tr><td colspan="<?= $isAdmin?7:6 ?>"><div class="empty-inline">No medicines match these filters.</div></td></tr><?php endif; ?>
        </tbody></table></div>
    </section>
</main>
<?php require __DIR__ . '/../../includes/footer.php'; ?>
