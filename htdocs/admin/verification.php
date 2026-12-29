<?php
declare(strict_types=1);
require_once __DIR__.'/../app/bootstrap.php';
$u=require_login(); $q=db()->prepare('SELECT role FROM admin_users WHERE user_id=?');$q->execute([$u['id']]);if(!$q->fetch()){http_response_code(403);exit('Access denied.');}
verify_csrf();
if($_SERVER['REQUEST_METHOD']==='POST'){
 $id=(int)($_POST['application_id']??0);$decision=(string)($_POST['decision']??'');$note=trim((string)($_POST['admin_note']??''));
 if($id>0 && in_array($decision,['approved','rejected'],true)){
  $pdo=db();$pdo->beginTransaction();
  try{
   $q=$pdo->prepare("SELECT user_id,badge_type FROM verification_applications WHERE id=? AND status='pending' FOR UPDATE");$q->execute([$id]);$app=$q->fetch();
   if($app){
    $pdo->prepare('UPDATE verification_applications SET status=?,admin_note=?,reviewed_by=?,reviewed_at=NOW() WHERE id=?')->execute([$decision,$note?:null,$u['id'],$id]);
    if($decision==='approved') $pdo->prepare('INSERT INTO user_verification_badges(user_id,badge_type,approved_by,approved_at) VALUES(?,?,?,NOW()) ON DUPLICATE KEY UPDATE badge_type=VALUES(badge_type),approved_by=VALUES(approved_by),approved_at=NOW()')->execute([$app['user_id'],$app['badge_type'],$u['id']]);
    $pdo->prepare('INSERT INTO audit_logs(actor_user_id,action,details,ip_address) VALUES(?,?,?,?)')->execute([$u['id'],'verification_'.$decision,'Application #'.$id,$_SERVER['REMOTE_ADDR']??null]);
   }
   $pdo->commit();flash('success','Verification decision saved.');
  }catch(Throwable $e){$pdo->rollBack();throw $e;}
 }
 redirect('admin/verification.php');
}
$rows=db()->query("SELECT v.*,u.username,u.email FROM verification_applications v JOIN users u ON u.id=v.user_id ORDER BY FIELD(v.status,'pending','approved','rejected'),v.created_at DESC LIMIT 200")->fetchAll();
page_start('Verification applications');
?>
<section class="card ig7-card"><div class="ig7-head"><div><h1>Verification applications</h1><p>Review identity, creator and professional verification requests.</p></div><a class="btn secondary" href="index.php">Admin home</a></div>
<div class="ig7-grid"><?php foreach($rows as $r):?><article class="ig7-application"><div class="ig7-head"><strong>@<?=e($r['username'])?></strong><span class="ig7-status"><?=e($r['status'])?></span></div><p><b><?=e(['individual'=>'Blue Verified','creator'=>'Creator Verified','professional'=>'Professional Verified'][$r['badge_type']]??ucfirst($r['badge_type']))?></b> · <?=e($r['display_name'])?></p><p><?=nl2br(e($r['explanation']))?></p><?php if($r['profile_url']):?><p><a href="<?=e($r['profile_url'])?>" target="_blank" rel="noopener">Profile / website</a></p><?php endif;?><?php if($r['evidence_url']):?><p><a href="<?=e($r['evidence_url'])?>" target="_blank" rel="noopener">Supporting evidence</a></p><?php endif;?>
<?php if($r['status']==='pending'):?><form method="post"><?=csrf_field()?><input type="hidden" name="application_id" value="<?=$r['id']?>"><textarea name="admin_note" rows="2" maxlength="1000" placeholder="Internal review note (optional)"></textarea><div class="ig7-actions"><button name="decision" value="approved">Approve</button><button name="decision" value="rejected">Reject</button></div></form><?php else:?><small><?=e($r['admin_note']??'No admin note')?></small><?php endif;?></article><?php endforeach;?><?php if(!$rows):?><p>No verification applications yet.</p><?php endif;?></div></section>
<?php page_end();?>
