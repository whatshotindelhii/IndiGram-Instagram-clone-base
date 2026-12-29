<?php
declare(strict_types=1);
require_once __DIR__.'/app/bootstrap.php'; require_once __DIR__.'/app/phase4.php';
$me=require_login();
if($_SERVER['REQUEST_METHOD']==='POST'){
 verify_csrf();$rid=(int)($_POST['request_id']??0);$action=(string)($_POST['action']??'');
 $q=db()->prepare("SELECT id,requester_id FROM follow_requests WHERE id=? AND target_id=? AND status='pending'");$q->execute([$rid,$me['id']]);$r=$q->fetch();
 if($r){
  if($action==='accept'){
   db()->beginTransaction();
   db()->prepare('INSERT IGNORE INTO follows(follower_id,following_id) VALUES(?,?)')->execute([$r['requester_id'],$me['id']]);
   db()->prepare("UPDATE follow_requests SET status='accepted' WHERE id=?")->execute([$rid]);p4_notify((int)$r['requester_id'],(int)$me['id'],'follow',(int)$me['id'],'accepted your follow request');
   db()->commit();
  }elseif($action==='reject')db()->prepare("UPDATE follow_requests SET status='rejected' WHERE id=?")->execute([$rid]);
 }
 redirect('follow-requests.php');
}
$q=db()->prepare("SELECT fr.id,fr.created_at,u.id user_id,u.username,u.full_name,u.avatar FROM follow_requests fr JOIN users u ON u.id=fr.requester_id WHERE fr.target_id=? AND fr.status='pending' ORDER BY fr.created_at DESC");
$q->execute([$me['id']]);$rows=$q->fetchAll();
page_start('Follow requests');?>
<section class="card narrow"><h1>Follow requests</h1><?php if(!$rows):?><p class="muted">No pending follow requests.</p><?php endif;?>
<?php foreach($rows as $r):?><div class="ig-user-row"><div class="avatar small"><?php if($r['avatar']):?><img src="<?=e($r['avatar'])?>" alt=""><?php else:?><?=e(strtoupper(substr($r['full_name'],0,1)))?><?php endif;?></div><div class="ig-user-meta"><a href="user.php?u=<?=e(rawurlencode($r['username']))?>"><strong><?=e($r['full_name'])?></strong><small>@<?=e($r['username'])?></small></a></div><form method="post"><?=csrf_field()?><input type="hidden" name="request_id" value="<?=$r['id']?>"><button name="action" value="accept">Confirm</button><button class="secondary" name="action" value="reject">Delete</button></form></div><?php endforeach;?></section>
<?php page_end();?>