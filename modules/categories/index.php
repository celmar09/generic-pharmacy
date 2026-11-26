<?php
require_once __DIR__ . '/../../includes/bootstrap.php';
require_role('admin');
$pdo = db(); $returnPath = '/modules/categories/index.php';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf(); $action = post_string('action', 20);
    if ($action === 'save') {
        $id = (int) ($_POST['id'] ?? 0); $name = post_string('name', 100); $description = post_string('description', 500);
        if ($name === '') { flash('error', 'Category name is required.'); redirect($returnPath); }
        try {
            if ($id) { $pdo->prepare('UPDATE categories SET name=?,description=? WHERE id=?')->execute([$name,$description ?: null,$id]); }
            else { $pdo->prepare('INSERT INTO categories (name,description) VALUES (?,?)')->execute([$name,$description ?: null]); }
            flash('success', $id ? 'Category updated.' : 'Category added.');
        } catch (PDOException $e) { flash('error', 'That category could not be saved. The name may already be in use.'); }
        redirect($returnPath);
    }
    if ($action === 'delete') {
        $id = positive_int($_POST['id'] ?? null);
        if (!$id) { flash('error','Invalid category.'); redirect($returnPath); }
        $check = $pdo->prepare('SELECT COUNT(*) FROM medicines WHERE category_id=?'); $check->execute([$id]);
        if ((int)$check->fetchColumn() > 0) flash('error', 'A category can be removed only after its medicines have been reassigned.');
        else { $pdo->prepare('DELETE FROM categories WHERE id=?')->execute([$id]); flash('success','Category removed.'); }
        redirect($returnPath);
    }
}
$edit = null;
if (isset($_GET['edit'])) { $stmt=$pdo->prepare('SELECT * FROM categories WHERE id=?'); $stmt->execute([(int)$_GET['edit']]); $edit=$stmt->fetch() ?: null; }
$rows = $pdo->query('SELECT c.*,COUNT(m.id) AS medicine_count FROM categories c LEFT JOIN medicines m ON m.category_id=c.id GROUP BY c.id ORDER BY c.name')->fetchAll();
$page_title='Categories'; $active_nav='categories'; require __DIR__ . '/../../includes/header.php';
?>
<main class="main-content">
    <div class="page-heading"><div><span class="eyebrow">CATALOG ORGANIZATION</span><h1>Categories</h1><p>Group medicines so staff can find them faster.</p></div></div>
    <?php if($notice=flash()): ?><div class="alert alert-<?=e($notice['kind'])?>"><?=e($notice['message'])?></div><?php endif; ?>
    <div class="content-two-col">
        <section class="panel"><div class="panel-heading"><div><h2><?= $edit?'Edit category':'New category' ?></h2><p>Use clear labels that match your store’s catalog.</p></div></div><form method="post" class="form-stack"><?=csrf_field()?><input type="hidden" name="action" value="save"><input type="hidden" name="id" value="<?=e($edit['id']??0)?>"><label>Category name<input name="name" maxlength="100" required value="<?=e($edit['name']??'')?>" placeholder="e.g. Allergy relief"></label><label>Description<textarea name="description" rows="4" maxlength="500" placeholder="Optional category notes"><?=e($edit['description']??'')?></textarea></label><div class="form-actions"><button class="button button-primary" type="submit"><?= $edit?'Save changes':'Add category' ?></button><?php if($edit): ?><a class="button button-secondary" href="<?=e(url($returnPath))?>">Cancel</a><?php endif; ?></div></form></section>
        <section class="panel"><div class="panel-heading"><div><h2>All categories</h2><p><?=count($rows)?> in the catalog</p></div></div><div class="category-list"><?php foreach($rows as $row): ?><article class="category-row"><span class="category-symbol">▦</span><div class="category-info"><strong><?=e($row['name'])?></strong><small><?=e($row['description']?:'No description')?></small></div><span class="category-count"><?=number_format((int)$row['medicine_count'])?> medicines</span><div class="row-actions"><a class="button button-small button-secondary" href="<?=e(url($returnPath.'?edit='.$row['id']))?>">Edit</a><form method="post" data-confirm="Remove this category? Categories with medicines cannot be deleted."><?=csrf_field()?><input type="hidden" name="action" value="delete"><input type="hidden" name="id" value="<?=(int)$row['id']?>"><button class="button button-small button-quiet-danger" type="submit">Remove</button></form></div></article><?php endforeach; ?><?php if(!$rows): ?><div class="empty-inline">No categories yet.</div><?php endif; ?></div></section>
    </div>
</main>
<?php require __DIR__ . '/../../includes/footer.php'; ?>
