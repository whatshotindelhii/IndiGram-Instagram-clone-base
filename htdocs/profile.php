<?php
declare(strict_types=1);
require_once __DIR__.'/app/bootstrap.php'; require_once __DIR__.'/app/phase2.php'; require_once __DIR__.'/app/phase3.php';
$me=require_login(); $u=current_user(); $id=(int)$u['id']; $tab=(($_GET['tab']??'posts')==='cine')?'cine':'posts';
$q=db()->prepare("SELECT COUNT(*) FROM posts WHERE user_id=? AND status='published'");$q->execute([$id]);$postsCount=(int)$q->fetchColumn();
$q=db()->prepare('SELECT COUNT(*) FROM follows WHERE following_id=?');$q->execute([$id]);$followers=(int)$q->fetchColumn();
$q=db()->prepare('SELECT COUNT(*) FROM follows WHERE follower_id=?');$q->execute([$id]);$following=(int)$q->fetchColumn();
$q=db()->prepare("SELECT p.*,u.username,u.full_name,u.is_private, (SELECT file_path FROM post_media pm WHERE pm.post_id=p.id ORDER BY pm.sort_order,pm.id LIMIT 1) media FROM posts p JOIN users u ON u.id=p.user_id WHERE p.user_id=? AND p.status='published' ORDER BY p.created_at DESC LIMIT 60");$q->execute([$id]);$items=$q->fetchAll();
page_start('Profile');
?>
<div class="profile-page">
  <section class="profile-summary">
    <div class="profile-avatar"><?=e(strtoupper(substr($u['full_name']?:$u['username'],0,1)))?></div>
    <div class="profile-details">
      <div class="profile-title-row"><h1><?=e($u['username'])?><?=ig_user_badge((int)$u['id'])?></h1><a class="soft-btn" href="edit-profile.php">Edit profile</a><button class="icon-btn" type="button" onclick="document.getElementById('profileMenu').classList.toggle('open')" aria-label="Settings">⚙</button></div>
      <div class="profile-stats"><span><b><?=$postsCount?></b> posts</span><span><b><?=$followers?></b> followers</span><span><b><?=$following?></b> following</span></div>
      <p class="profile-name"><?=e($u['full_name'])?></p><p class="muted ig-profile-handle">@<?=e($u['username'])?><?=ig_user_badge((int)$u['id'])?></p><p class="profile-bio"><?=nl2br(e($u['bio']??''))?></p>
      <?php if(!empty($u['email_verified'])):?><small class="verified">Email verified ✓</small><?php endif;?>
      <div class="profile-menu" id="profileMenu">
        <a href="edit-profile.php">Edit profile</a><a href="archive.php">View archive</a><a href="about-account.php">About this account</a><a href="settings.php">Settings and privacy</a>
      </div>
    </div>
  </section>
  <div class="profile-tabs"><a class="<?=$tab==='posts'?'selected':''?>" href="profile.php?tab=posts">▦ POSTS</a><a class="<?=$tab==='cine'?'selected':''?>" href="profile.php?tab=cine">▷ CINE</a><a href="archive.php">▣ SAVED / ARCHIVE</a></div>
  <?php if($tab==='cine'):$cq=db()->prepare("SELECT c.* FROM cine_items c WHERE c.user_id=? AND c.status='published' ORDER BY c.created_at DESC LIMIT 60");$cq->execute([$id]);$cines=$cq->fetchAll();?>
  <div class="ig-profile-cine-grid"><?php foreach($cines as $ci):?><a href="cine.php#cine-<?= (int)$ci['id']?>"><video src="<?=e($ci['media_path'])?>" muted playsinline preload="metadata"></video><span>▷</span></a><?php endforeach;?><?php if(!$cines):?><p class="muted">No Cine videos yet. Create your first Cine using the + button.</p><?php endif;?></div>
  <?php elseif(!$items):?><section class="empty-profile"><div class="empty-camera">◎</div><h2>Share Photos</h2><p>When you share photos, they will appear on your profile.</p><a class="primary-link" href="create-post.php">Share your first photo</a></section>
  <?php else:?><div class="profile-grid"><?php foreach($items as $p):?><a class="profile-tile" href="post.php?id=<?=(int)$p['id']?>"><?php if(!empty($p['media'])):?><img src="<?=e($p['media'])?>" alt="Post"><?php else:?><div class="tile-placeholder">IndiGram</div><?php endif;?></a><?php endforeach;?></div><?php endif;?>
</div>
<script>document.addEventListener('click',e=>{const m=document.getElementById('profileMenu');if(m&&!m.contains(e.target)&&!e.target.closest('.icon-btn'))m.classList.remove('open')});</script>
<?php page_end();?>
