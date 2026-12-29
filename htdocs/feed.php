<?php
declare(strict_types=1); require_once __DIR__.'/app/bootstrap.php'; require_once __DIR__.'/app/phase2.php'; require_once __DIR__.'/app/phase3.php';
$me=require_login(); $ids=phase2_following_ids((int)$me['id']); $ids[]=(int)$me['id']; $ids=array_values(array_unique($ids));
$marks=implode(',',array_fill(0,count($ids),'?'));
$sql="SELECT p.*,u.username,u.full_name,u.is_private FROM posts p JOIN users u ON u.id=p.user_id WHERE p.status='published' AND u.status='active' AND ((p.user_id IN ($marks)) OR (p.visibility='public' AND u.is_private=0)) ORDER BY CASE WHEN p.user_id IN ($marks) THEN 0 ELSE 1 END ASC, p.created_at DESC LIMIT 50";
$q=db()->prepare($sql); $q->execute(array_merge($ids,$ids)); $posts=$q->fetchAll();
$storyRows=[];
try {
  $sq=db()->query("SELECT s.id,s.user_id,s.media_type,s.media_path,s.visibility,s.created_at,u.username,u.full_name FROM story_items s JOIN users u ON u.id=s.user_id WHERE s.expires_at>NOW() AND u.status='active' ORDER BY CASE WHEN EXISTS(SELECT 1 FROM follows f WHERE f.follower_id=".(int)$me['id']." AND f.following_id=s.user_id) OR s.user_id=".(int)$me['id']." THEN 0 ELSE 1 END, s.created_at DESC LIMIT 100");
  foreach($sq->fetchAll() as $sr) if(p3_can_view((string)$sr['visibility'],(int)$me['id'],(int)$sr['user_id'])) $storyRows[]=$sr;
} catch (Throwable $ignored) {}
page_start('Home feed'); ?>
<div class="ig-home-grid">
 <section class="ig-feed-column">
  <div class="ig-story-tray">
   <div class="ig-story-scroll">
    <a class="ig-story-chip" href="create.php?mode=story"><span class="ig-story-avatar ig-your-story"><b>＋</b></span><small>Your story</small></a>
    <?php foreach($storyRows as $sr): ?>
      <a class="ig-story-chip" href="stories.php?view=<?=(int)$sr['id']?>"><span class="ig-story-avatar"><b><?=e(strtoupper(substr($sr['full_name'] ?: $sr['username'],0,1)))?></b></span><small><?=e($sr['username'])?> <?=ig_user_badge((int)$sr['user_id'])?></small></a>
    <?php endforeach; ?>
   </div>
  </div>
  <?php if(!$posts): ?><div class="ig-empty-feed"><div class="ig-empty-icon">⌂</div><h2>Welcome to IndiGram</h2><p>Your feed is ready. Follow people or share your first moment.</p><a class="ig-primary" href="create.php">Create your first post</a> <a class="ig-secondary" href="search.php">Find people</a></div><?php endif; ?>
  <?php foreach($posts as $post) phase2_post_card($post,(int)$me['id']); ?>
 </section>
 <aside class="ig-right-column">
  <div class="ig-account-switch"><span class="ig-avatar">I</span><div><b>IndiGram</b><small>Indian Connect</small></div><a href="profile.php">Profile</a></div>
  <div class="ig-suggest-title"><b>Discover people</b><a href="search.php">See all</a></div>
  <div class="ig-discover-box"><p>Find creators, friends and communities to follow.</p><a href="search.php">Explore people</a></div>
  <div class="ig-footer-links">About · Help · Privacy · Terms · Locations<br>© 2026 INDIGRAM</div>
 </aside>
</div>
<?php p3_nav(); page_end(); ?>
