<?php
declare(strict_types=1);
require_once __DIR__ . '/app/bootstrap.php';
require_once __DIR__ . '/app/phase2.php';
$me = require_login();
$uid = (int)$me['id'];
$pdo = db();

function ig_metric(PDO $pdo, string $sql, array $params = []): int {
    try { $q=$pdo->prepare($sql); $q->execute($params); return (int)$q->fetchColumn(); }
    catch (Throwable $e) { return 0; }
}
function ig_month_label(string $ym): string {
    $dt=DateTime::createFromFormat('!Y-m', $ym);
    return $dt ? $dt->format('M') : $ym;
}

$posts = ig_metric($pdo, "SELECT COUNT(*) FROM posts WHERE user_id=? AND status='published'", [$uid]);
$followers = ig_metric($pdo, "SELECT COUNT(*) FROM follows WHERE following_id=?", [$uid]);
$following = ig_metric($pdo, "SELECT COUNT(*) FROM follows WHERE follower_id=?", [$uid]);
$likes = ig_metric($pdo, "SELECT COUNT(*) FROM post_likes l JOIN posts p ON p.id=l.post_id WHERE p.user_id=? AND p.status='published'", [$uid]);
$comments = ig_metric($pdo, "SELECT COUNT(*) FROM comments c JOIN posts p ON p.id=c.post_id WHERE p.user_id=? AND p.status='published' AND c.status='visible'", [$uid]);
$saves = ig_metric($pdo, "SELECT COUNT(*) FROM post_saves s JOIN posts p ON p.id=s.post_id WHERE p.user_id=? AND p.status='published'", [$uid]);
$cineCount = ig_metric($pdo, "SELECT COUNT(*) FROM cine_items WHERE user_id=? AND status='published'", [$uid]);
$cineViews = ig_metric($pdo, "SELECT COUNT(*) FROM cine_views v JOIN cine_items c ON c.id=v.cine_id WHERE c.user_id=?", [$uid]);
$cineLikes = ig_metric($pdo, "SELECT COUNT(*) FROM cine_likes l JOIN cine_items c ON c.id=l.cine_id WHERE c.user_id=?", [$uid]);
$engagement = $posts > 0 ? round((($likes+$comments+$saves) / max(1,$posts)), 1) : 0;

$months=[]; $trend=[];
for($i=5;$i>=0;$i--){$d=new DateTime('first day of this month');$d->modify("-$i months");$key=$d->format('Y-m');$months[$key]=0;}
try {
 $q=$pdo->prepare("SELECT DATE_FORMAT(created_at,'%Y-%m') ym, COUNT(*) total FROM posts WHERE user_id=? AND status='published' AND created_at>=DATE_SUB(CURDATE(),INTERVAL 6 MONTH) GROUP BY ym");
 $q->execute([$uid]); foreach($q->fetchAll(PDO::FETCH_ASSOC) as $r) if(isset($months[$r['ym']])) $months[$r['ym']]=(int)$r['total'];
} catch(Throwable $e) {}
$maxTrend=max(1,max($months ?: [1]));
$recent=[];
try {
 $q=$pdo->prepare("SELECT p.id,p.caption,p.created_at,(SELECT COUNT(*) FROM post_likes l WHERE l.post_id=p.id) likes,(SELECT COUNT(*) FROM comments c WHERE c.post_id=p.id AND c.status='visible') comments,(SELECT COUNT(*) FROM post_saves s WHERE s.post_id=p.id) saves,(SELECT pm.file_path FROM post_media pm WHERE pm.post_id=p.id ORDER BY pm.sort_order,pm.id LIMIT 1) media FROM posts p WHERE p.user_id=? AND p.status='published' ORDER BY p.created_at DESC LIMIT 8");
 $q->execute([$uid]); $recent=$q->fetchAll(PDO::FETCH_ASSOC);
} catch(Throwable $e) {}

page_start('Professional Dashboard');
?>
<div class="ig-pro-dashboard">
 <header class="ig-pro-head">
  <div><span class="ig-pro-eyebrow">INDIGRAM PROFESSIONAL</span><h1>Dashboard</h1><p>Understand how your content is performing.</p></div>
  <a class="ig-pro-profile-link" href="profile.php">View profile ↗</a>
 </header>
 <nav class="ig-pro-tabs"><a class="active" href="analytics.php">Overview</a><a href="profile.php">Content</a><a href="edit-profile.php">Profile tools</a></nav>
 <section class="ig-pro-metrics">
  <article><span>Followers</span><strong><?=number_format($followers)?></strong><small><?=$following?> following</small></article>
  <article><span>Posts published</span><strong><?=number_format($posts)?></strong><small>All-time</small></article>
  <article><span>Post interactions</span><strong><?=number_format($likes+$comments+$saves)?></strong><small><?=$likes?> likes · <?=$comments?> comments</small></article>
  <article><span>Cine views</span><strong><?=number_format($cineViews)?></strong><small><?=$cineCount?> published videos</small></article>
 </section>
 <div class="ig-pro-grid">
  <section class="ig-pro-panel ig-pro-performance">
   <div class="ig-pro-panel-head"><div><h2>Content publishing</h2><p>Published posts by month · last six months</p></div><span class="ig-pro-chip">Actual data</span></div>
   <div class="ig-pro-chart" role="img" aria-label="Monthly published posts chart">
    <?php foreach($months as $ym=>$total):?><div class="ig-pro-bar-wrap"><strong><?=$total?></strong><div class="ig-pro-bar-track"><i style="height:<?=max(4,(int)round(($total/$maxTrend)*100))?>%"></i></div><small><?=e(ig_month_label($ym))?></small></div><?php endforeach;?>
   </div>
  </section>
  <section class="ig-pro-panel">
   <div class="ig-pro-panel-head"><div><h2>Engagement summary</h2><p>Interactions on your published posts</p></div></div>
   <div class="ig-pro-engage-number"><?=number_format($likes+$comments+$saves)?></div>
   <div class="ig-pro-engage-caption">Total likes, comments and saves</div>
   <div class="ig-pro-breakdown"><span>Likes <b><?=$likes?></b></span><span>Comments <b><?=$comments?></b></span><span>Saves <b><?=$saves?></b></span><span>Cine likes <b><?=$cineLikes?></b></span></div>
  </section>
 </div>
 <section class="ig-pro-panel ig-pro-content-panel">
  <div class="ig-pro-panel-head"><div><h2>Recent content</h2><p>Performance of your latest posts</p></div><a href="create.php">＋ Create</a></div>
  <?php if(!$recent):?><div class="ig-pro-empty"><span>▧</span><b>Your content insights will appear here</b><p>Publish a post to start measuring likes, comments and saves.</p><a href="create.php">Create your first post</a></div>
  <?php else:?><div class="ig-pro-content-list"><?php foreach($recent as $r):?><a class="ig-pro-content-row" href="post.php?id=<?=(int)$r['id']?>"><?php if($r['media']):?><img src="<?=e($r['media'])?>" alt="" loading="lazy"><?php else:?><span class="ig-pro-thumb">IG</span><?php endif;?><span class="ig-pro-caption"><?=e(mb_strimwidth((string)$r['caption'],0,72,'…'))?><small><?=e(date('d M Y',strtotime($r['created_at'])))?></small></span><span class="ig-pro-stat">♡ <?=$r['likes']?></span><span class="ig-pro-stat">▢ <?=$r['comments']?></span><span class="ig-pro-stat">⌑ <?=$r['saves']?></span></a><?php endforeach;?></div><?php endif;?>
 </section>
 <p class="ig-pro-disclaimer">Insights are calculated from IndiGram activity currently stored in your account. Reach, impressions, audience demographics and best active times will appear when those events are instrumented and enough data is available.</p>
</div>
<?php page_end(); ?>
