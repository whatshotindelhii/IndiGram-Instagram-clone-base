<?php
declare(strict_types=1); require_once __DIR__.'/app/bootstrap.php'; require_once __DIR__.'/app/phase2.php'; require_once __DIR__.'/app/phase4.php'; $me=require_login();
if($_SERVER['REQUEST_METHOD']!=='POST'){http_response_code(405);exit('Method not allowed');} verify_csrf();
$id=(int)($_POST['post_id']??0); $q=db()->prepare("SELECT p.*,u.is_private FROM posts p JOIN users u ON u.id=p.user_id WHERE p.id=? AND p.status='published'"); $q->execute([$id]); $p=$q->fetch();
if(!$p || !can_view_post($p,(int)$me['id'])){http_response_code(404);exit('Post not found');}
$q=db()->prepare('SELECT id FROM post_likes WHERE post_id=? AND user_id=?');$q->execute([$id,$me['id']]);$existing=$q->fetchColumn();
if($existing) db()->prepare('DELETE FROM post_likes WHERE id=?')->execute([$existing]); else { db()->prepare('INSERT IGNORE INTO post_likes(post_id,user_id) VALUES(?,?)')->execute([$id,$me['id']]); p4_notify((int)$p['user_id'],(int)$me['id'],'like',$id,'liked your post'); }
$return = $_POST['return_to'] ?? 'feed.php';
if (!is_string($return) || !preg_match('/^(feed\.php|post\.php\?id=\d+)$/', $return)) {
    $return = 'feed.php';
}
redirect($return);
