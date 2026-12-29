<?php
declare(strict_types=1); require_once __DIR__.'/app/bootstrap.php'; require_once __DIR__.'/app/phase2.php'; $me=require_login(); $id=(int)($_GET['id']??0);
$q=db()->prepare("SELECT p.*,u.username,u.full_name,u.is_private FROM posts p JOIN users u ON u.id=p.user_id WHERE p.id=? AND p.status='published'");$q->execute([$id]);$post=$q->fetch();
if(!$post||!can_view_post($post,(int)$me['id'])){http_response_code(404);exit('Post not found or private.');}
$error='';
if($_SERVER['REQUEST_METHOD']==='POST'){verify_csrf();$body=trim($_POST['body']??'');if($body===''||mb_strlen($body)>2000)$error='Comment must be 1–2000 characters.';else{db()->prepare('INSERT INTO comments(post_id,user_id,body) VALUES(?,?,?)')->execute([$id,$me['id'],$body]);flash('success','Comment added.');redirect('post.php?id='.$id);}}
page_start('Post'); if($error)echo '<div class="notice error">'.e($error).'</div>'; phase2_post_card($post,(int)$me['id']); ?>
<section class="card"><h3>Write a comment</h3><form method="post"><?=csrf_field()?><label>Comment<textarea name="body" maxlength="2000" required></textarea></label><button>Add comment</button></form><h3>Comments</h3>
<?php $q=db()->prepare('SELECT c.*,u.username,u.full_name FROM comments c JOIN users u ON u.id=c.user_id WHERE c.post_id=? AND c.status="visible" ORDER BY c.created_at ASC LIMIT 100');$q->execute([$id]);foreach($q as $c):?><div class="comment"><strong><?=e($c['full_name'])?></strong> <?=ig_user_badge((int)$c['user_id'])?> <span class="muted">@<?=e($c['username'])?> · <?=e($c['created_at'])?></span><p><?=nl2br(e($c['body']))?></p></div><?php endforeach;?></section><?php page_end(); ?>
