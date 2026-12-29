<?php
declare(strict_types=1);
require_once __DIR__.'/app/bootstrap.php';
require_once __DIR__.'/app/phase4.php';
$me=require_login();$error='';
if(isset($_GET['to'])){
 $to=strtolower(trim((string)$_GET['to']));
 $q=db()->prepare("SELECT id FROM users WHERE username=? AND status='active'");$q->execute([$to]);$targetId=(int)$q->fetchColumn();
 if(!$targetId){flash('error','This account is not available for messaging.');redirect('messages.php');}
 if($targetId===(int)$me['id']){flash('error','You cannot message yourself.');redirect('messages.php');}
 $cid=p4_start_conversation((int)$me['id'],$targetId);
 redirect('chat.php?id='.$cid);
}

if($_SERVER['REQUEST_METHOD']==='POST'){
 verify_csrf();$username=strtolower(trim((string)($_POST['username']??'')));
 $q=db()->prepare("SELECT id,username,status FROM users WHERE username=? AND status='active'");$q->execute([$username]);$target=$q->fetch();
 if(!$target)$error='No active account found with that username.';
 elseif((int)$target['id']===(int)$me['id'])$error='You cannot message yourself.';
 else{
  $cid=p4_start_conversation((int)$me['id'],(int)$target['id']);
  redirect('chat.php?id='.$cid);
 }
}
$q=db()->prepare("SELECT c.id,c.status,c.requested_by,c.last_message_at,
 u.id other_id,u.username,u.full_name,u.avatar,
 (SELECT m.body FROM dm_messages m WHERE m.conversation_id=c.id ORDER BY m.id DESC LIMIT 1) last_body,
 (SELECT COUNT(*) FROM dm_messages m WHERE m.conversation_id=c.id AND m.sender_id<>? AND m.read_at IS NULL) unread
 FROM dm_conversations c
 JOIN users u ON u.id=IF(c.user_one_id=?,c.user_two_id,c.user_one_id)
 WHERE c.user_one_id=? OR c.user_two_id=?
 ORDER BY COALESCE(c.last_message_at,c.created_at) DESC");
$q->execute([$me['id'],$me['id'],$me['id'],$me['id']]);$conversations=$q->fetchAll();
$pending=array_filter($conversations,fn($c)=>$c['status']==='pending'&&(int)$c['requested_by']!==(int)$me['id']);
$inbox=array_filter($conversations,fn($c)=>$c['status']==='accepted'||(int)$c['requested_by']===(int)$me['id']);
page_start('Messages');?>
<section class="p4-page"><header class="p4-heading"><div><span class="p4-kicker">INDIGRAM DIRECT</span><h1>Messages</h1><p>Connect privately with your community.</p></div><span class="p4-count"><?=count($conversations)?> chats</span></header>
<?php if($error):?><div class="notice error"><?=e($error)?></div><?php endif;?>
<form class="p4-compose" method="post"><?=csrf_field()?><label for="p4-username">Start a conversation</label><div class="p4-start"><input id="p4-username" name="username" placeholder="Enter exact username" maxlength="30" required><button type="submit">Message</button></div></form>
<?php if($pending):?><section class="p4-inbox"><div class="p4-inbox-title">Message requests <span class="p4-count"><?=count($pending)?></span></div><?php foreach($pending as $c):?><a class="p4-chat-row" href="chat.php?id=<?=(int)$c['id']?>"><span class="p4-avatar"><?php if($c['avatar']):?><img src="<?=e($c['avatar'])?>" alt=""><?php else:?><?=e(strtoupper(substr($c['full_name'],0,1)))?><?php endif;?></span><span class="p4-chat-copy"><strong><?=e($c['full_name'])?></strong><span>@<?=e($c['username'])?></span><small>Wants to message you</small></span><span class="p4-chat-meta"><b>Request</b></span></a><?php endforeach;?></section><?php endif;?>
<section class="p4-inbox"><div class="p4-inbox-title">Chats</div><?php foreach($inbox as $c):?><a class="p4-chat-row" href="chat.php?id=<?=(int)$c['id']?>"><span class="p4-avatar"><?php if($c['avatar']):?><img src="<?=e($c['avatar'])?>" alt=""><?php else:?><?=e(strtoupper(substr($c['full_name'],0,1)))?><?php endif;?></span><span class="p4-chat-copy"><strong><?=e($c['full_name'])?></strong><span>@<?=e($c['username'])?></span><small><?=e($c['last_body']?:'Start the conversation')?></small></span><span class="p4-chat-meta"><?php if((int)$c['unread']>0):?><b><?=min(99,(int)$c['unread'])?></b><?php endif;?><time><?=e($c['last_message_at']?date('d M',strtotime($c['last_message_at'])):'')?></time></span></a><?php endforeach;?>
<?php if(!$inbox):?><div class="p4-empty"><div class="p4-empty-icon">✉</div><h2>Your inbox is empty</h2><p>Start a conversation using a person's username.</p></div><?php endif;?></section></section>
<?php page_end();?>