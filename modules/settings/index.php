<?php
require_once __DIR__.'/../../includes/bootstrap.php';
$user=require_login();$pdo=db();
if($_SERVER['REQUEST_METHOD']==='POST'){
    verify_csrf();$current=(string)($_POST['current_password']??'');$new=(string)($_POST['new_password']??'');$confirm=(string)($_POST['confirm_password']??'');
    $stmt=$pdo->prepare('SELECT password_hash FROM users WHERE id=?');$stmt->execute([$user['id']]);$row=$stmt->fetch();
    if(!$row||!password_verify($current,$row['password_hash']))flash('error','Current password is incorrect.');
    elseif(strlen($new)<12)flash('error','Choose a new password with at least 12 characters.');
    elseif($new!==$confirm)flash('error','The new password and confirmation do not match.');
    elseif(password_verify($new,$row['password_hash']))flash('error','Choose a different password from the current one.');
    else{$pdo->prepare('UPDATE users SET password_hash=?,must_change_password=0 WHERE id=?')->execute([password_hash($new,PASSWORD_DEFAULT),$user['id']]);session_regenerate_id(true);flash('success','Your password has been changed.');redirect('/modules/settings/index.php');}
}
$page_title='Settings';$active_nav='settings';require __DIR__.'/../../includes/header.php';
?>
<main class="main-content">
    <div class="page-heading"><div><span class="eyebrow">PERSONAL PREFERENCES</span><h1>Settings</h1><p>Protect your account and manage sign-in access.</p></div></div>
    <?php if($notice=flash()):?><div class="alert alert-<?=e($notice['kind'])?>"><?=e($notice['message'])?></div><?php endif;?>
    <div class="content-two-col settings-grid"><section class="panel"><div class="panel-heading"><div><h2>Change password</h2><p>Use a unique password of at least 12 characters.</p></div><span class="metric-icon icon-green">⌑</span></div><form method="post" class="form-stack password-form"><?=csrf_field()?><label>Current password<input type="password" name="current_password" autocomplete="current-password" required></label><label>New password<input type="password" name="new_password" minlength="12" autocomplete="new-password" required></label><label>Confirm new password<input type="password" name="confirm_password" minlength="12" autocomplete="new-password" required></label><div class="form-actions"><button class="button button-primary">Update password</button></div></form></section>
        <section class="panel account-summary"><div class="panel-heading"><div><h2>Account details</h2><p>Current workspace identity</p></div></div><div class="account-avatar"><?=e(strtoupper(substr($user['full_name'],0,1)))?></div><h3><?=e($user['full_name'])?></h3><p class="muted">@<?=e($user['username'])?></p><span class="role-badge role-<?=e($user['role'])?>"><?=e(ucfirst($user['role']))?></span><div class="account-tip"><strong>Keep your account secure</strong><p>Sign out when you leave the workstation. Access to sensitive pharmacy tasks depends on your assigned role.</p></div></section></div>
</main>
<?php require __DIR__.'/../../includes/footer.php';?>
