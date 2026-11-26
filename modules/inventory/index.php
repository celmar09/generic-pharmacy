<?php
require_once __DIR__ . '/../../includes/bootstrap.php';
$user = require_role('admin','pharmacist','cashier');
$canManageStock = in_array($user['role'], ['admin','pharmacist'], true);
$pdo = db(); $returnPath='/modules/inventory/index.php';
if ($_SERVER['REQUEST_METHOD']==='POST') {
    verify_csrf();
    if (!$canManageStock) { http_response_code(403); exit('Stock changes are restricted to administrators and pharmacists.'); }
    $action=post_string('action',30);
    if ($action==='receive') {
        $medicineId=positive_int($_POST['medicine_id']??null); $batch=post_string('batch_number',100); $expiry=post_string('expiration_date',10); $qty=positive_int($_POST['quantity']??null); $cost=$_POST['purchase_price']??''; $reason=post_string('reason',500);
        $validDate=valid_ymd($expiry);
        if (!$medicineId||$batch===''||!$qty||!$validDate||$expiry<date('Y-m-d')||!is_numeric($cost)||(float)$cost<0) { flash('error','Enter a medicine, batch, valid non-expired date, positive quantity, and valid unit cost.'); redirect($returnPath); }
        try {
            $pdo->beginTransaction();
            $check=$pdo->prepare('SELECT id FROM medicines WHERE id=? AND is_active=1 FOR UPDATE'); $check->execute([$medicineId]);
            if (!$check->fetch()) throw new RuntimeException('Medicine is unavailable.');
            $find=$pdo->prepare('SELECT id,expiration_date FROM medicine_batches WHERE medicine_id=? AND batch_number=? FOR UPDATE'); $find->execute([$medicineId,$batch]); $existing=$find->fetch();
            if ($existing) {
                if ($existing['expiration_date']!==$expiry) throw new RuntimeException('That batch number already exists with a different expiration date.');
                $pdo->prepare('UPDATE medicine_batches SET quantity=quantity+?,purchase_price=? WHERE id=?')->execute([$qty,(float)$cost,$existing['id']]); $batchId=(int)$existing['id'];
            } else {
                $pdo->prepare('INSERT INTO medicine_batches (medicine_id,batch_number,expiration_date,purchase_price,quantity) VALUES (?,?,?,?,?)')->execute([$medicineId,$batch,$expiry,(float)$cost,$qty]); $batchId=(int)$pdo->lastInsertId();
            }
            $pdo->prepare('UPDATE medicines SET purchase_price=? WHERE id=?')->execute([(float)$cost,$medicineId]);
            $pdo->prepare('INSERT INTO stock_movements (medicine_id,batch_id,user_id,movement_type,quantity_change,reason) VALUES (?,?,?,\'IN\',?,?)')->execute([$medicineId,$batchId,$user['id'],$qty,$reason?:'Incoming stock']);
            $pdo->commit(); flash('success','Incoming stock recorded and inventory updated.');
        } catch (Throwable $e) { if($pdo->inTransaction())$pdo->rollBack(); flash('error',$e instanceof RuntimeException?$e->getMessage():'The stock receipt could not be saved.'); }
        redirect($returnPath);
    }
    if ($action==='adjust') {
        $batchId=positive_int($_POST['batch_id']??null); $qty=positive_int($_POST['quantity']??null); $direction=post_string('direction',10); $reason=post_string('reason',500);
        if(!$batchId||!$qty||!in_array($direction,['add','remove'],true)||$reason===''){flash('error','Select a batch, quantity, adjustment direction, and reason.');redirect($returnPath);}
        try {
            $pdo->beginTransaction(); $stmt=$pdo->prepare('SELECT id,medicine_id,quantity,expiration_date FROM medicine_batches WHERE id=? FOR UPDATE');$stmt->execute([$batchId]);$batch=$stmt->fetch();
            if(!$batch) throw new RuntimeException('Batch was not found.');
            if($direction==='add' && $batch['expiration_date']<date('Y-m-d')) throw new RuntimeException('Expired batches cannot receive added stock.');
            if($direction==='remove' && $qty>(int)$batch['quantity']) throw new RuntimeException('The adjustment cannot reduce a batch below zero.');
            $delta=$direction==='add'?$qty:-$qty;
            $pdo->prepare('UPDATE medicine_batches SET quantity=quantity+? WHERE id=?')->execute([$delta,$batchId]);
            $pdo->prepare('INSERT INTO stock_movements (medicine_id,batch_id,user_id,movement_type,quantity_change,reason) VALUES (?,?,?,\'ADJUSTMENT\',?,?)')->execute([$batch['medicine_id'],$batchId,$user['id'],$delta,$reason]);
            $pdo->commit(); flash('success','Stock adjustment recorded.');
        }catch(Throwable $e){if($pdo->inTransaction())$pdo->rollBack();flash('error',$e instanceof RuntimeException?$e->getMessage():'The stock adjustment could not be saved.');}
        redirect($returnPath);
    }
}
$medicineFilter=positive_int($_GET['medicine']??null);
$medicines=$pdo->query('SELECT id,medicine_name,generic_name FROM medicines WHERE is_active=1 ORDER BY medicine_name')->fetchAll();
$sql='SELECT b.*,m.medicine_name,m.generic_name,m.unit FROM medicine_batches b JOIN medicines m ON m.id=b.medicine_id WHERE m.is_active=1';$params=[];
if($medicineFilter){$sql.=' AND m.id=?';$params[]=$medicineFilter;}
$sql.=' ORDER BY (b.quantity>0 AND b.expiration_date<CURDATE()) DESC,b.expiration_date,b.batch_number';$stmt=$pdo->prepare($sql);$stmt->execute($params);$batches=$stmt->fetchAll();
$movements=$pdo->query('SELECT sm.*,m.medicine_name,b.batch_number,u.full_name,s.transaction_no FROM stock_movements sm JOIN medicines m ON m.id=sm.medicine_id JOIN medicine_batches b ON b.id=sm.batch_id JOIN users u ON u.id=sm.user_id LEFT JOIN sales s ON s.id=sm.sale_id ORDER BY sm.created_at DESC LIMIT 15')->fetchAll();
$page_title='Inventory';$active_nav='inventory';require __DIR__.'/../../includes/header.php';
?>
<main class="main-content">
    <div class="page-heading"><div><span class="eyebrow"><?= $canManageStock ? 'BATCH LEVEL STOCK CONTROL' : 'BATCH STOCK REVIEW' ?></span><h1>Inventory</h1><p>Review batch quantities, expiration dates, and every stock movement.</p></div><a class="button button-secondary" href="<?=e(url('/modules/expiration/index.php'))?>">Expiration monitor →</a></div>
    <?php if($notice=flash()): ?><div class="alert alert-<?=e($notice['kind'])?>"><?=e($notice['message'])?></div><?php endif; ?>
    <?php if ($canManageStock): ?>
    <div class="content-two-col inventory-forms">
        <section class="panel"><div class="panel-heading"><div><h2>Receive stock</h2><p>Add a new batch or increase an existing matching batch.</p></div><span class="metric-icon icon-green">＋</span></div>
            <form method="post" class="form-grid compact-form"><?=csrf_field()?><input type="hidden" name="action" value="receive"><label class="span-two">Medicine<select name="medicine_id" required><option value="">Choose medicine</option><?php foreach($medicines as $m):?><option value="<?=(int)$m['id']?>" <?=($medicineFilter===(int)$m['id'])?'selected':''?>><?=e($m['medicine_name'].' · '.$m['generic_name'])?></option><?php endforeach;?></select></label><label>Batch number<input name="batch_number" maxlength="100" required></label><label>Expiration date<input type="date" name="expiration_date" min="<?=e(date('Y-m-d'))?>" required></label><label>Quantity received<input type="number" name="quantity" min="1" step="1" required></label><label>Unit purchase price<input type="number" name="purchase_price" min="0" step="0.01" required></label><label class="span-two">Note<input name="reason" maxlength="500" placeholder="Supplier, delivery note, or other reference"></label><div class="form-actions span-two"><button class="button button-primary" type="submit">Record incoming stock</button></div></form>
        </section>
        <section class="panel"><div class="panel-heading"><div><h2>Adjust a batch</h2><p>Use a positive or negative count correction and explain why.</p></div><span class="metric-icon icon-amber">±</span></div>
            <form method="post" class="form-grid compact-form"><?=csrf_field()?><input type="hidden" name="action" value="adjust"><label class="span-two">Batch<select name="batch_id" required><option value="">Choose batch</option><?php foreach($batches as $b):?><option value="<?=(int)$b['id']?>"><?=e($b['medicine_name'].' · '.$b['batch_number'].' · '.$b['quantity'].' '.$b['unit'])?></option><?php endforeach;?></select></label><label>Direction<select name="direction"><option value="remove">Remove quantity</option><option value="add">Add quantity</option></select></label><label>Quantity<input type="number" name="quantity" min="1" step="1" required></label><label class="span-two">Reason<input name="reason" maxlength="500" required placeholder="Explain the count correction"></label><div class="form-actions span-two"><button class="button button-secondary" type="submit">Save adjustment</button></div></form>
        </section>
    </div>
    <?php else: ?>
    <section class="stock-view-notice"><span class="stock-view-icon">▧</span><div><strong>Inventory review access</strong><p>You can review batches and stock movements here. Receiving or adjusting stock is reserved for administrators and pharmacists.</p></div><span class="read-only-pill">VIEW ONLY</span></section>
    <?php endif; ?>
    <section class="panel"><div class="panel-heading"><div><h2>Batch inventory</h2><p>Available stock excludes expired batches at the point of sale.</p></div><form method="get" class="inline-filter"><select name="medicine"><option value="">All medicines</option><?php foreach($medicines as $m):?><option value="<?=(int)$m['id']?>" <?=$medicineFilter===(int)$m['id']?'selected':''?>><?=e($m['medicine_name'])?></option><?php endforeach;?></select><button class="button button-small button-secondary">Filter</button></form></div>
        <div class="table-wrap"><table><thead><tr><th>Medicine / Batch</th><th>Expiration</th><?php if($canManageStock):?><th>Unit cost</th><?php endif;?><th>Quantity</th><th>Stock status</th></tr></thead><tbody><?php foreach($batches as $b):$expired=$b['expiration_date']<date('Y-m-d');$soon=!$expired&&$b['expiration_date']<=date('Y-m-d',strtotime('+90 days'));?><tr><td><strong><?=e($b['medicine_name'])?></strong><small class="cell-sub">Batch <?=e($b['batch_number'])?> · <?=e($b['generic_name'])?></small></td><td><?=e(date_label($b['expiration_date']))?></td><?php if($canManageStock):?><td><?=money($b['purchase_price'])?></td><?php endif;?><td class="strong"><?=number_format((int)$b['quantity'])?> <?=e($b['unit'])?></td><td><span class="status-pill <?=$expired?'status-danger':($soon?'status-warning':'status-good')?>"><?=$expired?'Expired':($soon?'Expiring soon':'In date')?></span></td></tr><?php endforeach;?><?php if(!$batches):?><tr><td colspan="<?=$canManageStock?5:4?>"><div class="empty-inline">No batches found. Record incoming stock to start tracking a medicine.</div></td></tr><?php endif;?></tbody></table></div>
    </section>
    <section class="panel"><div class="panel-heading"><div><h2>Recent stock movements</h2><p>Latest receipts, sales, removals, and count adjustments</p></div></div><div class="table-wrap"><table><thead><tr><th>Date</th><th>Medicine / Batch</th><th>Movement</th><th>Change</th><th>Reason / Reference</th><th>Recorded by</th></tr></thead><tbody><?php foreach($movements as $m):?><tr><td><?=e(date_label($m['created_at'],'M j · g:i A'))?></td><td><strong><?=e($m['medicine_name'])?></strong><small class="cell-sub"><?=e($m['batch_number'])?></small></td><td><span class="status-pill <?=in_array($m['movement_type'],['IN'],true)?'status-good':(in_array($m['movement_type'],['EXPIRED','REMOVED'],true)?'status-danger':'status-neutral')?>"><?=e(ucfirst(strtolower($m['movement_type'])))?></span></td><td class="strong <?=$m['quantity_change']<0?'text-danger':'text-green'?>"><?=$m['quantity_change']>0?'+':''?><?=number_format((int)$m['quantity_change'])?></td><td><?=e($m['transaction_no']?:($m['reason']?:'—'))?></td><td><?=e($m['full_name'])?></td></tr><?php endforeach;?><?php if(!$movements):?><tr><td colspan="6"><div class="empty-inline">No stock movements have been recorded.</div></td></tr><?php endif;?></tbody></table></div></section>
</main>
<?php require __DIR__.'/../../includes/footer.php';?>
