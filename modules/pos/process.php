<?php
require_once __DIR__ . '/../../includes/bootstrap.php';
$user=require_role('admin','pharmacist','cashier');
if($_SERVER['REQUEST_METHOD']!=='POST'){redirect('/modules/pos/index.php');}
verify_csrf();
$raw=(string)($_POST['cart_json']??'');$decoded=json_decode($raw,true);
if(!is_array($decoded)||count($decoded)<1||count($decoded)>50){set_flash_and_redirect('error','Add at least one medicine to the sale.','/modules/pos/index.php');}
$cart=[];
foreach($decoded as $line){
    if(!is_array($line))continue;
    $id=positive_int($line['medicine_id']??null);$qty=positive_int($line['quantity']??null);
    if(!$id||!$qty||$qty>100000){set_flash_and_redirect('error','One or more cart quantities are invalid.','/modules/pos/index.php');}
    $cart[$id]=($cart[$id]??0)+$qty;
}
if(!$cart){set_flash_and_redirect('error','The sale does not contain valid items.','/modules/pos/index.php');}
$paid=$_POST['amount_paid']??'';$payment=post_string('payment_method',20);$customerName=post_string('customer_name',160);$customerPhone=post_string('customer_phone',40);$prescriptionId=positive_int($_POST['prescription_id']??null);
if(!is_numeric($paid)||(float)$paid<0||!in_array($payment,['cash','card','digital'],true)){set_flash_and_redirect('error','Enter a valid payment amount and method.','/modules/pos/index.php');}
$pdo=db();
try{
    $pdo->beginTransaction();
    $prescription=null;$prescriptionItems=[];
    if($prescriptionId){
        $stmt=$pdo->prepare('SELECT id,customer_id,customer_name,status FROM prescriptions WHERE id=? FOR UPDATE');$stmt->execute([$prescriptionId]);$prescription=$stmt->fetch();
        if(!$prescription||$prescription['status']!=='verified')throw new RuntimeException('Only pharmacist-verified prescriptions can be used for a sale.');
        $stmt=$pdo->prepare('SELECT id,medicine_id,quantity,dispensed_quantity FROM prescription_items WHERE prescription_id=? FOR UPDATE');$stmt->execute([$prescriptionId]);
        foreach($stmt->fetchAll() as $item)$prescriptionItems[(int)$item['medicine_id']]=$item;
    }
    $lines=[];$total=0.0;
    foreach($cart as $medicineId=>$quantity){
        $stmt=$pdo->prepare('SELECT id,medicine_name,selling_price,requires_prescription,is_active FROM medicines WHERE id=? FOR UPDATE');$stmt->execute([$medicineId]);$medicine=$stmt->fetch();
        if(!$medicine||!(bool)$medicine['is_active'])throw new RuntimeException('A selected medicine is no longer available. Refresh the point of sale and try again.');
        $price=(float)$medicine['selling_price'];$lineTotal=round($price*$quantity,2);$prescriptionItemId=null;
        if((bool)$medicine['requires_prescription']){
            if(!$prescription)throw new RuntimeException($medicine['medicine_name'].' requires a pharmacist-verified prescription.');
            $rxItem=$prescriptionItems[(int)$medicineId]??null;
            if(!$rxItem)throw new RuntimeException($medicine['medicine_name'].' is not listed on the selected prescription.');
            $remaining=(int)$rxItem['quantity']-(int)$rxItem['dispensed_quantity'];
            if($quantity>$remaining)throw new RuntimeException('Requested quantity for '.$medicine['medicine_name'].' exceeds the remaining prescription quantity ('.$remaining.').');
            $prescriptionItemId=(int)$rxItem['id'];
        }
        $lines[]=['medicine'=>$medicine,'quantity'=>$quantity,'price'=>$price,'subtotal'=>$lineTotal,'prescription_item_id'=>$prescriptionItemId];$total=round($total+$lineTotal,2);
    }
    if((float)$paid+0.0001<$total)throw new RuntimeException('Amount paid must cover the total due of ₱'.number_format($total,2).'.');
    $customerId=$prescription['customer_id']??null;
    if($customerName!==''){
        $pdo->prepare('INSERT INTO customers (full_name,phone) VALUES (?,?)')->execute([$customerName,$customerPhone?:null]);$customerId=(int)$pdo->lastInsertId();
    }
    $transactionNo='GPH-'.date('ymd-His').'-'.strtoupper(bin2hex(random_bytes(2)));
    $pdo->prepare('INSERT INTO sales (transaction_no,user_id,customer_id,prescription_id,total_amount,amount_paid,change_amount,payment_method) VALUES (?,?,?,?,?,?,?,?)')->execute([$transactionNo,$user['id'],$customerId,$prescriptionId,$total,(float)$paid,round((float)$paid-$total,2),$payment]);
    $saleId=(int)$pdo->lastInsertId();
    foreach($lines as $line){
        $remaining=$line['quantity'];
        $stmt=$pdo->prepare('SELECT id,quantity FROM medicine_batches WHERE medicine_id=? AND quantity>0 AND expiration_date>=CURDATE() ORDER BY expiration_date ASC,id ASC FOR UPDATE');$stmt->execute([$line['medicine']['id']]);$batches=$stmt->fetchAll();
        $available=array_sum(array_map(static fn($b)=>(int)$b['quantity'],$batches));
        if($available<$remaining)throw new RuntimeException('Insufficient unexpired stock for '.$line['medicine']['medicine_name'].'. Available: '.$available.'.');
        foreach($batches as $batch){
            if($remaining===0)break;
            $take=min($remaining,(int)$batch['quantity']);
            $update=$pdo->prepare('UPDATE medicine_batches SET quantity=quantity-? WHERE id=? AND quantity>=?');$update->execute([$take,$batch['id'],$take]);
            if($update->rowCount()!==1)throw new RuntimeException('Stock changed during checkout. Please retry the sale.');
            $subtotal=round($line['price']*$take,2);
            $pdo->prepare('INSERT INTO sale_items (sale_id,medicine_id,batch_id,prescription_item_id,quantity,unit_price,subtotal) VALUES (?,?,?,?,?,?,?)')->execute([$saleId,$line['medicine']['id'],$batch['id'],$line['prescription_item_id'],$take,$line['price'],$subtotal]);
            $pdo->prepare('INSERT INTO stock_movements (medicine_id,batch_id,user_id,sale_id,movement_type,quantity_change,reason) VALUES (?,?,?,? ,\'SALE\',?,?)')->execute([$line['medicine']['id'],$batch['id'],$user['id'],$saleId,-$take,'Sale '.$transactionNo]);
            $remaining-=$take;
        }
        if($line['prescription_item_id'])$pdo->prepare('UPDATE prescription_items SET dispensed_quantity=dispensed_quantity+? WHERE id=?')->execute([$line['quantity'],$line['prescription_item_id']]);
    }
    $pdo->commit();
    flash('success','Sale completed. Print the receipt for the customer.');
    redirect('/modules/sales/receipt.php?id='.$saleId);
}catch(Throwable $e){
    if($pdo->inTransaction())$pdo->rollBack();
    flash('error',$e instanceof RuntimeException?$e->getMessage():'The sale could not be completed. No stock was changed.');
    redirect('/modules/pos/index.php');
}
