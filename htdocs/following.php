<?php
declare(strict_types=1);
require_once __DIR__.'/app/bootstrap.php';
$me=require_login();$username=strtolower(trim((string)($_GET['u']??$me['username'])));
$q=db()->prepare("SELECT id,username,full_name,is_private FROM users WHERE username=? AND status='active'");$q->execute([$username]);$owner=$q->fetch();
if(!$owner){http_response_code(404);exit('Account not found.');}
$self=(int)$owner['id']===(int)$me['id'];$isFollower=false;$q=db()->prepare('SELECT 1 FROM follows WHERE follower_id=? AND following_id=?');$q->execute([$me['id'],$owner['id']]);$isFollower=(bool)$q->fetchColumn();
if(!$self && (int)$owner['is_private']===1 && !$isFollower){http_response_code(403);exit('This account is private.');}
$q=db()->prepare("SELECT u.username,u.full_name,u.avatar FROM follows f JOIN users u ON u.id=f.following_id WHERE f.follower_id=? AND u.status=\'active\' ORDER BY f.created_at DESC LIMIT 300");$q->execute([$owner['id']]);$rows=$q->fetchAll();
page_start('Following');?>
<section class="card narrow"><h1>Following · @<?=e($owner['username'])?></h1><?php if(!$rows):?><p class="muted">No accounts to show yet.</p><?php endif;?><?php foreach($rows as $r):?><a class="ig-user-row ig-user-link" href="user.php?u=<?=e(rawurlencode($r['username']))?>"><div class="avatar small"><?php if($r['avatar']):?><img src="<?=e($r['avatar'])?>" alt=""><?php else:?><?=e(strtoupper(substr($r['full_name'],0,1)))?><?php endif;?></div><div class="ig-user-meta"><strong><?=e($r['full_name'])?></strong><small>@<?=e($r['username'])?></small></div></a><?php endforeach;?></section><?php page_end();?>