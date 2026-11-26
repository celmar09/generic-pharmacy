<?php
require_once __DIR__ . '/../../includes/bootstrap.php';
require_role('admin','pharmacist','cashier');
$pdo=db();
$medicines=$pdo->query('SELECT m.id,m.medicine_name,m.generic_name,m.dosage_strength,m.unit,m.selling_price,m.requires_prescription,COALESCE(SUM(CASE WHEN b.expiration_date>=CURDATE() THEN b.quantity ELSE 0 END),0) AS available_stock FROM medicines m LEFT JOIN medicine_batches b ON b.medicine_id=m.id WHERE m.is_active=1 GROUP BY m.id ORDER BY m.medicine_name')->fetchAll();
$prescriptions=$pdo->query('SELECT p.id,p.customer_name,p.prescribing_doctor,p.prescription_date FROM prescriptions p WHERE p.status=\'verified\' AND EXISTS (SELECT 1 FROM prescription_items pi WHERE pi.prescription_id=p.id AND pi.dispensed_quantity<pi.quantity) ORDER BY p.prescription_date DESC,p.id DESC LIMIT 100')->fetchAll();
$page_title='Point of sale';$active_nav='pos';require __DIR__.'/../../includes/header.php';
?>
<main class="main-content pos-page">
    <div class="page-heading"><div><span class="eyebrow">CUSTOMER CHECKOUT</span><h1>Point of sale</h1><p>Find available medicines and build a transaction. Stock is checked again when you save.</p></div><a class="button button-secondary" href="<?=e(url('/modules/sales/index.php'))?>">Sales history →</a></div>
    <?php if($notice=flash()):?><div class="alert alert-<?=e($notice['kind'])?>"><?=e($notice['message'])?></div><?php endif;?>
    <form method="post" action="<?=e(url('/modules/pos/process.php'))?>" id="pos-form" class="pos-layout"><?=csrf_field()?>
        <input type="hidden" name="cart_json" id="cart-json" value="[]">
        <section class="panel product-picker"><div class="panel-heading"><div><h2>Choose medicines</h2><p>Only unexpired, available batches are included.</p></div><span class="subtle-tag" id="available-count"><?=count(array_filter($medicines,fn($m)=>(int)$m['available_stock']>0))?> AVAILABLE</span></div>
            <label class="search-field product-search"><span>⌕</span><input id="medicine-search" type="search" placeholder="Search medicine or generic name" autocomplete="off" value="<?=e(substr(trim((string)($_GET['q']??'')),0,120))?>"></label>
            <div class="product-results" id="product-results"></div>
        </section>
        <section class="panel cart-panel"><div class="panel-heading"><div><h2>Current sale</h2><p id="cart-count">No items added</p></div><button type="button" class="text-button" id="clear-cart">Clear</button></div>
            <div class="cart-empty" id="cart-empty"><span class="cart-bag">＋</span><strong>Your cart is empty</strong><p>Add medicine from the catalog to start.</p></div>
            <div class="table-wrap cart-table-wrap" id="cart-table-wrap" hidden><table class="cart-table"><thead><tr><th>Medicine</th><th>Qty</th><th class="align-right">Subtotal</th><th></th></tr></thead><tbody id="cart-lines"></tbody></table></div>
            <div class="cart-inputs">
                <div class="form-grid"><label>Customer name <small class="muted">optional</small><input name="customer_name" maxlength="160" placeholder="Walk-in customer"></label><label>Contact number<input name="customer_phone" maxlength="40" placeholder="Optional"></label></div>
                <label>Verified prescription <small class="muted">required for flagged medicines</small><select name="prescription_id" id="prescription-id"><option value="">No prescription selected</option><?php foreach($prescriptions as $p):?><option value="<?=(int)$p['id']?>">#<?=e($p['id'])?> · <?=e($p['customer_name'])?> · Dr. <?=e($p['prescribing_doctor'])?></option><?php endforeach;?></select></label>
                <div class="form-grid"><label>Payment method<select name="payment_method"><option value="cash">Cash</option><option value="card">Card</option><option value="digital">Digital payment</option></select></label><label>Amount paid<input name="amount_paid" id="amount-paid" type="number" min="0" step="0.01" required value="0.00"></label></div>
            </div>
            <div class="cart-total"><div><span>Subtotal</span><strong id="cart-subtotal">₱0.00</strong></div><div><span>Change</span><strong id="cart-change">₱0.00</strong></div><div class="grand-total"><span>Total due</span><strong id="cart-total">₱0.00</strong></div></div>
            <button class="button button-primary button-wide checkout-button" type="submit" id="complete-sale" disabled>Complete sale <span>→</span></button>
            <p class="privacy-note">Medicine prices and batch availability are confirmed from inventory when the transaction is saved.</p>
        </section>
    </form>
    <script id="medicine-data" type="application/json"><?=json_encode($medicines,JSON_HEX_TAG|JSON_HEX_APOS|JSON_HEX_AMP|JSON_HEX_QUOT)?></script>
</main>
<?php require __DIR__.'/../../includes/footer.php';?>
