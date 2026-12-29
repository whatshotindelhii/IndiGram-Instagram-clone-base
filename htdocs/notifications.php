<?php
declare(strict_types=1);
require_once __DIR__.'/app/bootstrap.php';
require_once __DIR__.'/app/phase4.php';
$me=require_login();
if($_SERVER['REQUEST_METHOD']==='POST'){
 verify_csrf();$action=(string)($_POST['action']??'');
 if($action==='read_all')db()->prepare('UPDATE notifications SET read_at=NOW() WHERE user_id=? AND read_at IS NULL')->execute([$me['id']]);
 elseif($action==='read_one'){$id=(int)($_POST['notification_id']??0);db()->prepare('UPDATE notifications SET read_at=NOW() WHERE id=? AND user_id=?')->execute([$id,$me['id']]);}
 redirect('notifications.php');
}
$q=db()->prepare("SELECT n.*,u.username,u.full_name,u.avatar FROM notifications n LEFT JOIN users u ON u.id=n.actor_id WHERE n.user_id=? ORDER BY n.created_at DESC LIMIT 100");
$q->execute([$me['id']]);$rows=$q->fetchAll();
$q=db()->prepare('SELECT COUNT(*) FROM notifications WHERE user_id=? AND read_at IS NULL');$q->execute([$me['id']]);$unread=(int)$q->fetchColumn();
function notification_destination(array $n): string {
 $type=(string)$n['type'];$entity=(int)($n['entity_id']??0);
 if($type==='message'&&$entity>0)return 'chat.php?id='.$entity;
 if($type==='follow'||$type==='follow_request')return 'user.php?u='.rawurlencode((string)$n['username']);
 if(in_array($type,['like','comment','mention'],true)&&$entity>0)return 'post.php?id='.$entity;
 return 'feed.php';
}
page_start('Notifications');?>
<section class="p4-page"><header class="p4-heading"><div><span class="p4-kicker">YOUR ACTIVITY</span><h1>Notifications</h1><p>Likes, comments, follows and messages.</p></div><span class="p4-count"><?=$unread?> unread</span></header>
<?php if($unread):?><form method="post" class="p4-read-all"><?=csrf_field()?><button class="p4-text-button" name="action" value="read_all">Mark all as read</button></form><?php endif;?>
<section class="p4-inbox"><?php foreach($rows as $n):?><div class="p4-notification <?=empty($n['read_at'])?'unread':''?>">
 <span class="p4-avatar"><?php if(!empty($n['avatar'])):?><img src="<?=e($n['avatar'])?>" alt=""><?php else:?><?=e(strtoupper(substr((string)($n['full_name']?:'I'),0,1)))?><?php endif;?></span>
 <a class="p4-notification-copy" href="<?=e(notification_destination($n))?>"><strong><?=e($n['full_name']?:'IndiGram')?></strong> <?=e($n['body'])?><time><?=e(date('d M Y · g:i A',strtotime($n['created_at'])))?></time></a>
 <?php if(empty($n['read_at'])):?><form method="post"><?=csrf_field()?><input type="hidden" name="notification_id" value="<?=(int)$n['id']?>"><button class="p4-text-button" name="action" value="read_one">Mark read</button></form><?php endif;?>
 </div><?php endforeach;?><?php if(!$rows):?><div class="p4-empty"><div class="p4-empty-icon">♡</div><h2>You're all caught up</h2><p>New activity will appear here.</p></div><?php endif;?></section></section>
<?php page_end();?>