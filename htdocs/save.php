<?php
declare(strict_types=1);
require_once __DIR__.'/app/bootstrap.php';
require_once __DIR__.'/app/phase2.php';
$me=require_login();
if($_SERVER['REQUEST_METHOD']!=='POST'){redirect('feed.php');}
verify_csrf();
$id=(int)($_POST['post_id']??0);
$return=(string)($_POST['return_to']??'feed.php');
$allowed=['feed.php','post.php','profile.php','explore.php','user.php'];
if(!in_array($return,$allowed,true))$return='feed.php';
$q=db()->prepare("SELECT p.*,u.is_private FROM posts p JOIN users u ON u.id=p.user_id WHERE p.id=? AND p.status='published'");
$q->execute([$id]);$post=$q->fetch();
if(!$post||!can_view_post($post,(int)$me['id'])){flash('error','Post not found.');redirect('feed.php');}
$q=db()->prepare('SELECT id FROM post_saves WHERE post_id=? AND user_id=?');$q->execute([$id,$me['id']]);
if($q->fetchColumn())db()->prepare('DELETE FROM post_saves WHERE post_id=? AND user_id=?')->execute([$id,$me['id']]);
else db()->prepare('INSERT IGNORE INTO post_saves(post_id,user_id) VALUES(?,?)')->execute([$id,$me['id']]);
if($return==='post.php')redirect('post.php?id='.$id);
if($return==='user.php')redirect('user.php?u='.rawurlencode((string)($_POST['username']??'')));
redirect($return);
