<?php
declare(strict_types=1);
require_once __DIR__.'/app/bootstrap.php';
require_once __DIR__.'/app/phase2.php';
$me=require_login();
$q=db()->prepare("SELECT p.*,u.username,u.full_name,u.is_private FROM post_saves s JOIN posts p ON p.id=s.post_id JOIN users u ON u.id=p.user_id WHERE s.user_id=? AND p.status='published' ORDER BY s.created_at DESC LIMIT 100");
$q->execute([$me['id']]);$rows=$q->fetchAll();
page_start('Saved posts');?>
<section class="ig-saved-page"><header><h1>Saved</h1><p class="muted">Only you can see posts you save.</p></header><?php if(!$rows):?><div class="card"><h2>No saved posts yet</h2><p>Save posts to find them here later.</p><a href="explore.php">Explore posts</a></div><?php endif;?><?php foreach($rows as $p)phase2_post_card($p,(int)$me['id']);?></section>
<?php page_end();?>