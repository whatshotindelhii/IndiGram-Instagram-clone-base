<?php
declare(strict_types=1);
require_once __DIR__ . '/app/bootstrap.php';
require_once __DIR__ . '/app/phase2.php';
$me=require_login();
$tag=strtolower(trim((string)($_GET['tag']??'')));
$tag=preg_replace('/[^a-z0-9_]/','',$tag) ?? '';
if($tag==='' || strlen($tag)>100){redirect('explore.php');}
$q=db()->prepare("SELECT p.id,p.caption,p.created_at,u.username,u.full_name,(SELECT pm.file_path FROM post_media pm WHERE pm.post_id=p.id ORDER BY pm.sort_order,pm.id LIMIT 1) AS media,(SELECT COUNT(*) FROM post_likes pl WHERE pl.post_id=p.id) AS likes FROM hashtags h JOIN post_hashtags ph ON ph.hashtag_id=h.id JOIN posts p ON p.id=ph.post_id JOIN users u ON u.id=p.user_id WHERE h.tag=? AND p.status='published' AND p.visibility='public' AND u.is_private=0 AND u.status='active' ORDER BY p.created_at DESC LIMIT 100");
$q->execute([$tag]);$posts=$q->fetchAll();
page_start('#'.$tag);
?>
<section class="ig-explore ig-hashtag-page"><a class="ig-back-link" href="explore.php">← Explore</a><header class="ig-hashtag-hero"><span class="ig-hash-mark">#</span><div><span class="ig-eyebrow">INDIGRAM COMMUNITY</span><h1>#<?=e($tag)?></h1><p><?=number_format(count($posts))?> public posts in this view</p></div></header><div class="ig-section-head"><h2>Recent posts</h2></div><?php if($posts):?><div class="ig-explore-grid"><?php foreach($posts as $p):?><a class="ig-explore-tile" href="post.php?id=<?=(int)$p['id']?>"><div class="ig-tile-media"><?php if($p['media']):?><img src="<?=e($p['media'])?>" alt="Post by <?=e($p['username'])?>" loading="lazy"><?php else:?><div class="ig-tile-text"><?=e(mb_substr((string)$p['caption'],0,120))?></div><?php endif;?></div><span class="ig-tile-overlay"><b>♡ <?=number_format((int)$p['likes'])?></b><small>@<?=e($p['username'])?></small></span></a><?php endforeach;?></div><?php else:?><div class="ig-explore-empty"><span>#</span><h3>No public posts yet</h3><p>When public posts use this hashtag, they will appear here.</p></div><?php endif;?></section>
<?php page_end(); ?>
