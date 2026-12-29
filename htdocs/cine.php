<?php
declare(strict_types=1);
require_once __DIR__.'/app/bootstrap.php';
require_once __DIR__.'/app/phase3.php';
require_once __DIR__.'/app/phase4.php';
$me=require_login();

if($_SERVER['REQUEST_METHOD']==='POST'){
    verify_csrf();
    $id=(int)($_POST['cine_id']??0);
    $action=(string)($_POST['action']??'');
    if($id>0 && $action==='like'){
        $owner=db()->prepare('SELECT user_id FROM cine_items WHERE id=? AND status="published"');$owner->execute([$id]);$ownerId=(int)$owner->fetchColumn();
        $like=db()->prepare('INSERT IGNORE INTO cine_likes(cine_id,user_id) VALUES(?,?)');$like->execute([$id,$me['id']]);
        if($like->rowCount() && $ownerId) p4_notify($ownerId,(int)$me['id'],'cine_like',$id,'liked your Cine');
    } elseif($id>0 && $action==='comment'){
        $body=trim((string)($_POST['body']??''));
        if($body!=='') {
            $owner=db()->prepare('SELECT user_id FROM cine_items WHERE id=? AND status="published"');$owner->execute([$id]);$ownerId=(int)$owner->fetchColumn();
            db()->prepare('INSERT INTO cine_comments(cine_id,user_id,body) VALUES(?,?,?)')->execute([$id,$me['id'],$body]);
            if($ownerId) p4_notify($ownerId,(int)$me['id'],'cine_comment',$id,'commented on your Cine');
        }
    }
    $return=(int)($_POST['return_cine']??0);
    redirect('cine.php'.($return>0?'#cine-'.$return:''));
}

$q=db()->prepare("SELECT c.*,u.username,u.full_name FROM cine_items c JOIN users u ON u.id=c.user_id WHERE c.status='published' AND u.status='active' AND (u.is_private=0 OR EXISTS(SELECT 1 FROM follows f WHERE f.follower_id=? AND f.following_id=c.user_id) OR c.user_id=?) ORDER BY CASE WHEN EXISTS(SELECT 1 FROM follows f2 WHERE f2.follower_id=? AND f2.following_id=c.user_id) OR c.user_id=? THEN 0 ELSE 1 END, c.created_at DESC LIMIT 300");
$q->execute([(int)$me['id'],(int)$me['id'],(int)$me['id'],(int)$me['id']]);
$rows=[];
foreach($q as $c) if(p3_can_view((string)$c['visibility'],(int)$me['id'],(int)$c['user_id'])) $rows[]=$c;
page_start('Cine');
?>
<div class="cine-reels-page" id="cineReels">
<?php foreach($rows as $c):
    db()->prepare('INSERT IGNORE INTO cine_views(cine_id,viewer_id) VALUES(?,?)')->execute([$c['id'],$me['id']]);
    $v=db()->prepare('SELECT COUNT(*) FROM cine_views WHERE cine_id=?');$v->execute([$c['id']]);$views=(int)$v->fetchColumn();
    $l=db()->prepare('SELECT COUNT(*) FROM cine_likes WHERE cine_id=?');$l->execute([$c['id']]);$likes=(int)$l->fetchColumn();
    $mine=db()->prepare('SELECT 1 FROM cine_likes WHERE cine_id=? AND user_id=?');$mine->execute([$c['id'],$me['id']]);$liked=(bool)$mine->fetchColumn();
?>
<section class="cine-reel" id="cine-<?= (int)$c['id']?>" data-cine-id="<?= (int)$c['id']?>">
  <video class="cine-reel-video" src="<?=e((string)$c['media_path'])?>" playsinline webkit-playsinline loop muted preload="metadata"></video>
  <button class="cine-play-toggle" type="button" aria-label="Play video"><span>▶</span></button>
  <div class="cine-top-shade"></div>
  <div class="cine-reel-top"><div><a href="user.php?u=<?=e(rawurlencode((string)$c['username']))?>"><?=e((string)$c['full_name'])?> <?php if(function_exists('ig_user_badge')) echo ig_user_badge((int)$c['user_id']); ?></a><span>@<?=e((string)$c['username'])?></span></div><?php if((int)$c['user_id']!==(int)$me['id']):$fq=db()->prepare('SELECT 1 FROM follows WHERE follower_id=? AND following_id=?');$fq->execute([(int)$me['id'],(int)$c['user_id']]);$isFollowing=(bool)$fq->fetchColumn();?><form method="post" action="user.php?u=<?=e(rawurlencode((string)$c['username']))?>"><?=csrf_field()?><button class="cine-inline-follow" type="submit"><?=$isFollowing?'Following':'＋ Follow'?></button></form><?php endif;?></div>
  <div class="cine-reel-side">
    <form method="post"><?=csrf_field()?><input type="hidden" name="cine_id" value="<?=(int)$c['id']?>"><input type="hidden" name="return_cine" value="<?=(int)$c['id']?>"><button type="submit" name="action" value="like" class="<?= $liked?'is-liked':''?>"><span><?= $liked?'♥':'♡'?></span><small><?=$likes?></small></button></form>
    <button type="button" class="cine-comment-open" aria-label="Comment"><span>▢</span><small>Comment</small></button>
    <button type="button" class="cine-share" data-share-url="<?=e('cine.php#cine-'.(int)$c['id'])?>"><span>➤</span><small>Share</small></button>
    <button type="button" class="cine-sound" aria-label="Turn sound on"><span>♪</span><small>Sound off</small></button>
  </div>
  <div class="cine-reel-bottom">
    <div class="cine-caption"><?=nl2br(e((string)$c['caption']))?></div>
    <div class="cine-reel-meta"><span><?=$views?> views</span><span>·</span><span>IndiGram Cine</span></div>
    <form method="post" class="cine-comment-form" hidden><?=csrf_field()?><input type="hidden" name="cine_id" value="<?=(int)$c['id']?>"><input type="hidden" name="return_cine" value="<?=(int)$c['id']?>"><input name="body" maxlength="2000" placeholder="Add a comment…" required><button name="action" value="comment">Post</button></form>
  </div>
  <div class="cine-progress"><span></span></div>
</section>
<?php endforeach;?>
<?php if(!$rows):?><div class="cine-empty"><h2>No Cine videos yet</h2><p>When people publish Cine videos, they will appear here.</p></div><?php endif;?>
</div>
<script>
(function(){
 const root=document.getElementById('cineReels'); if(!root)return;
 const cards=[...root.querySelectorAll('.cine-reel')];
 function play(card){const v=card.querySelector('video'); if(!v)return; cards.forEach(other=>{if(other!==card){const ov=other.querySelector('video');ov.pause();}}); const p=v.play(); if(p&&p.catch)p.catch(()=>card.classList.add('needs-play'));}
 const io=new IntersectionObserver(entries=>entries.forEach(e=>{if(e.isIntersecting&&e.intersectionRatio>=.65)play(e.target);else if(!e.isIntersecting)e.target.querySelector('video')?.pause();}),{threshold:[.2,.65,.9]});
 cards.forEach(card=>{
   io.observe(card);
   const v=card.querySelector('video'),playBtn=card.querySelector('.cine-play-toggle'),sound=card.querySelector('.cine-sound');
   v.addEventListener('click',()=>{if(v.paused)play(card);else v.pause();});
   v.addEventListener('play',()=>{card.classList.remove('is-paused','needs-play');playBtn.hidden=true;});
   v.addEventListener('pause',()=>{card.classList.add('is-paused');playBtn.hidden=false;});
   playBtn.addEventListener('click',()=>play(card));
   sound.addEventListener('click',()=>{v.muted=!v.muted;sound.querySelector('small').textContent=v.muted?'Sound off':'Sound on';sound.setAttribute('aria-label',v.muted?'Turn sound on':'Mute video');});
   const form=card.querySelector('.cine-comment-form');
   card.querySelector('.cine-comment-open').addEventListener('click',()=>{form.hidden=!form.hidden;if(!form.hidden)form.querySelector('input[name="body"]').focus();});
   card.querySelector('.cine-share').addEventListener('click',async()=>{const url=new URL(card.id,location.href).href;try{if(navigator.share)await navigator.share({title:'IndiGram Cine',url});else{await navigator.clipboard.writeText(url);alert('Cine link copied');}}catch(e){}});
   v.addEventListener('timeupdate',()=>{const bar=card.querySelector('.cine-progress span');if(v.duration)bar.style.width=(v.currentTime/v.duration*100)+'%';});
 });
 if(cards.length){const target=location.hash?document.querySelector(location.hash):cards[0];if(target)target.scrollIntoView({block:'start'});setTimeout(()=>{const active=cards.find(c=>{const r=c.getBoundingClientRect();return r.top<innerHeight*.6&&r.bottom>innerHeight*.4})||cards[0];play(active);},250);}
})();
</script>
<?php page_end();?>
