<?php
declare(strict_types=1);
require_once __DIR__.'/app/bootstrap.php'; require_once __DIR__.'/app/phase4.php';
$me=require_login(); $id=(int)($_GET['id']??0); $c=p4_get_conversation($id,(int)$me['id']); if(!$c){http_response_code(404);exit('Conversation not found.');}
if($_SERVER['REQUEST_METHOD']==='POST'){
 verify_csrf(); $action=(string)($_POST['action']??'');
 if($action==='accept' && (int)$c['requested_by']!==(int)$me['id']){db()->prepare('UPDATE dm_conversations SET status="accepted" WHERE id=?')->execute([$id]); flash('success','Message request accepted.'); redirect('chat.php?id='.$id);}
 if($action==='reject' && (int)$c['requested_by']!==(int)$me['id']){db()->prepare('UPDATE dm_conversations SET status="rejected" WHERE id=?')->execute([$id]); redirect('messages.php');}
 if($action==='send'){
  if($c['status']!=='accepted' && (int)$c['requested_by']!==(int)$me['id']){flash('error','Accept this message request before replying.');redirect('chat.php?id='.$id);}
  $body=trim((string)($_POST['body']??'')); if($body===''||mb_strlen($body)>4000){flash('error','Message must be 1–4000 characters.');redirect('chat.php?id='.$id);}
  if($c['status']==='rejected'){flash('error','This request was declined.');redirect('messages.php');}
  if($c['status']==='pending' && (int)$c['requested_by']===(int)$me['id']){ /* first message is allowed; recipient must accept before replying */ }
  db()->prepare('INSERT INTO dm_messages(conversation_id,sender_id,body) VALUES(?,?,?)')->execute([$id,$me['id'],$body]);
  db()->prepare('UPDATE dm_conversations SET last_message_at=NOW() WHERE id=?')->execute([$id]);
  p4_notify((int)$c['other_id'],(int)$me['id'],'message',$id,'sent you a message'); redirect('chat.php?id='.$id);
 }
}
// Mark incoming messages as read when this chat is opened.
db()->prepare('UPDATE dm_messages SET read_at=NOW() WHERE conversation_id=? AND sender_id<>? AND read_at IS NULL')->execute([$id,$me['id']]);
$q=db()->prepare('SELECT m.*,u.username,u.full_name FROM dm_messages m JOIN users u ON u.id=m.sender_id WHERE m.conversation_id=? ORDER BY m.id ASC LIMIT 300');$q->execute([$id]);$msgs=$q->fetchAll();
page_start('Chat'); ?>
<section class="p4-chat-page"><header class="p4-chat-head"><a href="messages.php" aria-label="Back">‹</a><div class="p4-avatar small"><?php if($c['other_avatar']):?><img src="<?=e($c['other_avatar'])?>" alt=""><?php else:?><?=e(strtoupper(substr($c['other_name'],0,1)))?><?php endif;?></div><div><strong><?=e($c['other_name'])?></strong><small>@<?=e($c['other_username'])?></small></div></header>
<?php if($c['status']==='pending' && (int)$c['requested_by']!==(int)$me['id']):?><div class="p4-request"><strong>Message request</strong><p>Accept this request to continue the conversation.</p><form method="post"><?=csrf_field()?><button name="action" value="accept">Accept</button><button class="p4-secondary" name="action" value="reject">Delete</button></form></div><?php endif;?>
<div class="p4-message-list" id="p4-message-list"><?php if(!$msgs):?><div class="p4-empty"><div class="p4-empty-icon">✉</div><h2>Say hello</h2><p>This is the beginning of your conversation.</p></div><?php endif;?><?php foreach($msgs as $m):?><div class="p4-bubble-wrap <?=((int)$m['sender_id']===(int)$me['id'])?'mine':'theirs'?>"><div class="p4-bubble"><?=nl2br(e($m['body']))?></div><time><?=e(date('g:i A',strtotime($m['created_at'])))?></time></div><?php endforeach;?></div>
<?php if($c['status']!=='rejected' && ($c['status']==='accepted'||(int)$c['requested_by']===(int)$me['id'])):?><form class="p4-send-form" method="post"><?=csrf_field()?><input type="hidden" name="action" value="send"><textarea name="body" rows="1" maxlength="4000" placeholder="Message..." required></textarea><button type="submit" aria-label="Send">➤</button></form><?php else:?><div class="p4-locked">This conversation is not available.</div><?php endif;?></section>
<script>const box=document.getElementById('p4-message-list');if(box)box.scrollTop=box.scrollHeight;</script><?php page_end();?>
