<?php
declare(strict_types=1);
require_once __DIR__.'/../app/bootstrap.php';
$u=require_login();
$q=db()->prepare('SELECT role FROM admin_users WHERE user_id=?'); $q->execute([$u['id']]); $admin=$q->fetch();
if(!$admin){http_response_code(403);exit('Access denied.');}
verify_csrf();
if($_SERVER['REQUEST_METHOD']==='POST'){
 $action=(string)($_POST['action']??''); $rid=(int)($_POST['report_id']??0);
 $status=['start'=>'reviewing','resolve'=>'resolved','dismiss'=>'dismissed'][$action]??null;
 if($status && $rid>0){
  $q=db()->prepare('UPDATE content_reports SET status=?,reviewed_by=?,reviewed_at=NOW() WHERE id=? AND status IN ("open","reviewing")');
  $q->execute([$status,$u['id'],$rid]);
  db()->prepare('INSERT INTO audit_logs(actor_user_id,action,details,ip_address) VALUES(?,?,?,?)')->execute([$u['id'],'report_'.$status,'Report #'.$rid,$_SERVER['REMOTE_ADDR']??null]);
  flash('success','Report status updated.');
 }
 redirect('admin/moderation.php');
}
$rows=db()->query("SELECT r.*,u.username AS reporter FROM content_reports r JOIN users u ON u.id=r.reporter_id ORDER BY FIELD(r.status,'open','reviewing','resolved','dismissed'),r.created_at DESC LIMIT 200")->fetchAll();
page_start('Moderation queue');
?>
<section class="card ig7-card"><div class="ig7-head"><div><h1>Moderation queue</h1><p>Review user-submitted reports and record each decision.</p></div><a class="btn secondary" href="index.php">Admin home</a></div>
<div class="ig7-table-wrap"><table class="ig7-table"><thead><tr><th>Report</th><th>Reporter</th><th>Target</th><th>Reason</th><th>Details</th><th>Status</th><th>Action</th></tr></thead><tbody>
<?php foreach($rows as $r):?><tr><td>#<?=$r['id']?><small><?=e($r['created_at'])?></small></td><td>@<?=e($r['reporter'])?></td><td><?=e($r['target_type'])?> #<?=$r['target_id']?></td><td><?=e($r['reason'])?></td><td><?=e($r['details']??'—')?></td><td><span class="ig7-status"><?=e($r['status'])?></span></td><td><?php if(in_array($r['status'],['open','reviewing'],true)):?><form method="post" class="ig7-actions"><?=csrf_field()?><input type="hidden" name="report_id" value="<?=$r['id']?>"><button name="action" value="start">Review</button><button name="action" value="resolve">Resolve</button><button name="action" value="dismiss">Dismiss</button></form><?php else:?>—<?php endif;?></td></tr><?php endforeach;?>
<?php if(!$rows):?><tr><td colspan="7">No reports yet.</td></tr><?php endif;?></tbody></table></div></section>
<?php page_end();?>
