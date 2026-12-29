<?php
declare(strict_types=1);
require_once __DIR__.'/../app/bootstrap.php';
$me=require_login();
$q=db()->prepare('SELECT role FROM admin_users WHERE user_id=?');$q->execute([$me['id']]);$role=(string)($q->fetchColumn()?:'');
if($role!=='super_admin'){http_response_code(403);exit('Super Admin access required.');}
$error='';
if($_SERVER['REQUEST_METHOD']==='POST'){
 verify_csrf();$action=(string)($_POST['action']??'');$id=(int)($_POST['user_id']??0);
 $q=db()->prepare('SELECT id,username,email,status,email_verified FROM users WHERE id=?');$q->execute([$id]);$target=$q->fetch();
 if(!$target)$error='User not found.';
 elseif($id===(int)$me['id'] && $action==='suspend')$error='You cannot suspend your own owner account.';
 elseif($action==='grant_badge'){
  $type=(string)($_POST['badge_type']??'');
  if(!in_array($type,['individual','creator','professional'],true)) $error='Select a valid verification badge.';
  else {
   db()->prepare('INSERT INTO user_verification_badges(user_id,badge_type,approved_by,approved_at) VALUES(?,?,?,NOW()) ON DUPLICATE KEY UPDATE badge_type=VALUES(badge_type),approved_by=VALUES(approved_by),approved_at=NOW()')->execute([$id,$type,$me['id']]);
   db()->prepare('INSERT INTO audit_logs(actor_user_id,action,details,ip_address) VALUES(?,?,?,?)')->execute([$me['id'],'verification_badge_granted','Granted '.$type.' badge to user #'.$id,$_SERVER['REMOTE_ADDR']??null]);
   flash('success',ucfirst($type).' verification badge granted.');
  }
 }elseif($action==='revoke_badge'){
  db()->prepare('DELETE FROM user_verification_badges WHERE user_id=?')->execute([$id]);
  db()->prepare('INSERT INTO audit_logs(actor_user_id,action,details,ip_address) VALUES(?,?,?,?)')->execute([$me['id'],'verification_badge_revoked','Revoked verification badge for user #'.$id,$_SERVER['REMOTE_ADDR']??null]);
  flash('success','Verification badge revoked.');
 }elseif($action==='approve'){
  db()->prepare("UPDATE users SET status='active' WHERE id=? AND status='pending'")->execute([$id]);
  db()->prepare('INSERT INTO audit_logs(actor_user_id,action,details,ip_address) VALUES(?,?,?,?)')->execute([$me['id'],'user_approved','Activated user #'.$id,$_SERVER['REMOTE_ADDR']??null]);
  flash('success','User account activated. Email verification status was not changed.');
 }elseif($action==='approve_verify'){
  db()->prepare("UPDATE users SET status='active',email_verified=1 WHERE id=?")->execute([$id]);
  db()->prepare('INSERT INTO audit_logs(actor_user_id,action,details,ip_address) VALUES(?,?,?,?)')->execute([$me['id'],'user_approved_verified','Activated and owner-verified user #'.$id,$_SERVER['REMOTE_ADDR']??null]);
  flash('success','User activated and email marked verified by owner.');
 }elseif($action==='verify'){
  db()->prepare('UPDATE users SET email_verified=1 WHERE id=?')->execute([$id]);
  db()->prepare('INSERT INTO audit_logs(actor_user_id,action,details,ip_address) VALUES(?,?,?,?)')->execute([$me['id'],'user_email_verified','Owner verified email for user #'.$id,$_SERVER['REMOTE_ADDR']??null]);
  flash('success','Email marked verified by owner.');
 }elseif($action==='suspend'){
  db()->prepare("UPDATE users SET status='suspended' WHERE id=?")->execute([$id]);
  db()->prepare('INSERT INTO audit_logs(actor_user_id,action,details,ip_address) VALUES(?,?,?,?)')->execute([$me['id'],'user_suspended','Suspended user #'.$id,$_SERVER['REMOTE_ADDR']??null]);
  flash('success','User suspended.');
 }elseif($action==='resend_otp'){
  $otp=(string)random_int(100000,999999);
  $html='<div style="font-family:Arial,sans-serif"><h2>IndiGram email verification</h2><p>Your verification code is <b style="font-size:26px;letter-spacing:5px">'.e($otp).'</b></p><p>It expires in 15 minutes. Do not share it.</p></div>';
  $sent=send_email_diagnostic((string)$target['email'],'IndiGram email verification code',$html);
  if($sent['ok']){
   db()->prepare("UPDATE user_otps SET verified_at=NOW() WHERE user_id=? AND purpose='register' AND verified_at IS NULL")->execute([$id]);
   db()->prepare("INSERT INTO user_otps(user_id,destination,otp_hash,purpose,expires_at) VALUES(?,?,?,'register',DATE_ADD(NOW(),INTERVAL 15 MINUTE))")->execute([$id,$target['email'],password_hash($otp,PASSWORD_DEFAULT)]);
   flash('success','New OTP sent to '.$target['email'].'. User can verify at verify-email.php.');
  }else $error='OTP email failed: '.$sent['message'];
 }else $error='Unknown action.';
 if(!$error)redirect('users.php');
}
$term=trim((string)($_GET['q']??''));$status=(string)($_GET['status']??'all');
$sql='SELECT u.id,u.username,u.email,u.full_name,u.status,u.email_verified,u.created_at,b.badge_type FROM users u LEFT JOIN user_verification_badges b ON b.user_id=u.id WHERE 1=1';$args=[];
if(in_array($status,['pending','active','suspended'],true)){$sql.=' AND u.status=?';$args[]=$status;}
if($term!==''){$sql.=' AND (u.username LIKE ? OR u.email LIKE ? OR u.full_name LIKE ?)';$like='%'.$term.'%';array_push($args,$like,$like,$like);}
$sql.=' ORDER BY id DESC LIMIT 250';$q=db()->prepare($sql);$q->execute($args);$rows=$q->fetchAll();
page_start('Owner · User management');?>
<section class="card ig-owner-panel"><div class="ig-owner-head"><div><span class="ig-owner-kicker">OWNER CONSOLE</span><h1>User management</h1><p>Approve accounts, verify email manually, resend OTP or suspend users.</p></div><a class="btn secondary" href="index.php">Admin home</a></div>
<form method="get" class="ig-owner-filter"><input name="q" placeholder="Search name, username or email" value="<?=e($term)?>"><select name="status"><option value="all">All statuses</option><?php foreach(['pending','active','suspended'] as $st):?><option value="<?=$st?>" <?=$status===$st?'selected':''?>><?=ucfirst($st)?></option><?php endforeach;?></select><button class="btn">Filter</button></form>
<div class="ig-owner-table-wrap"><table class="ig-owner-table"><thead><tr><th>User</th><th>Email</th><th>Account</th><th>Email verification</th><th>Verified badge</th><th>Joined</th><th>Owner actions</th></tr></thead><tbody>
<?php foreach($rows as $r):?><tr><td><b><?=e($r['full_name'])?></b><small>@<?=e($r['username'])?> · #<?=$r['id']?></small></td><td><?=e($r['email'])?></td><td><span class="ig-owner-status <?=$r['status']?>"><?=e($r['status'])?></span></td><td><span class="ig-owner-status <?=$r['email_verified']?'verified':'unverified'?>"><?=$r['email_verified']?'Verified':'Not verified'?></span></td><td><?php if($r['badge_type']):?><span class="ig-owner-status verified"><?=e(ucfirst($r['badge_type']))?></span><?php else:?><span class="ig-owner-status">None</span><?php endif;?></td><td><?=e(date('d M Y',strtotime($r['created_at'])))?></td><td><div class="ig-owner-actions">
<?php if($r['status']==='pending'):?><form method="post"><?=csrf_field()?><input type="hidden" name="user_id" value="<?=$r['id']?>"><button name="action" value="approve">Approve</button><button name="action" value="approve_verify">Approve + verify</button></form><?php endif;?>
<?php if(!$r['email_verified']):?><form method="post"><?=csrf_field()?><input type="hidden" name="user_id" value="<?=$r['id']?>"><button name="action" value="verify">Mark email verified</button><button name="action" value="resend_otp">Resend OTP</button></form><?php endif;?>
<form method="post" class="ig-owner-badge-form"><?=csrf_field()?><input type="hidden" name="user_id" value="<?=$r['id']?>"><select name="badge_type" aria-label="Verification badge"><option value="individual" <?=$r['badge_type']==='individual'?'selected':''?>>Blue Verified</option><option value="creator" <?=$r['badge_type']==='creator'?'selected':''?>>Creator Verified</option><option value="professional" <?=$r['badge_type']==='professional'?'selected':''?>>Professional Verified</option></select><button name="action" value="grant_badge">Grant / Update badge</button><?php if($r['badge_type']):?><button class="danger" name="action" value="revoke_badge" onclick="return confirm('Revoke this verification badge?')">Revoke badge</button><?php endif;?></form>
<?php if($r['status']!=='suspended'):?><form method="post" onsubmit="return confirm('Suspend this account?')"><?=csrf_field()?><input type="hidden" name="user_id" value="<?=$r['id']?>"><button class="danger" name="action" value="suspend">Suspend</button></form><?php endif;?>
</div></td></tr><?php endforeach;?><?php if(!$rows):?><tr><td colspan="7">No users found.</td></tr><?php endif;?></tbody></table></div></section>
<?php page_end();?>