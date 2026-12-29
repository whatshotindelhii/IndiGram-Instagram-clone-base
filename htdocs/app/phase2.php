<?php
declare(strict_types=1);

function can_view_post(array $post, int $viewerId): bool {
    if ((int)$post['user_id'] === $viewerId) return true;
    if ($post['visibility'] === 'public' && (int)$post['is_private'] === 0) return true;
    $q = db()->prepare('SELECT 1 FROM follows WHERE follower_id=? AND following_id=?');
    $q->execute([$viewerId, $post['user_id']]);
    return (bool)$q->fetchColumn();
}
function phase2_following_ids(int $userId): array {
    $q=db()->prepare('SELECT following_id FROM follows WHERE follower_id=?');
    $q->execute([$userId]);
    return array_map('intval', $q->fetchAll(PDO::FETCH_COLUMN));
}
function phase2_process_hashtags(int $postId, string $caption): void {
    preg_match_all('/(?<!\w)#([a-zA-Z0-9_]{1,100})/', $caption, $matches);
    foreach (array_unique(array_map('strtolower',$matches[1] ?? [])) as $tag) {
        db()->prepare('INSERT IGNORE INTO hashtags(tag) VALUES(?)')->execute([$tag]);
        $q=db()->prepare('SELECT id FROM hashtags WHERE tag=?'); $q->execute([$tag]); $id=(int)$q->fetchColumn();
        db()->prepare('INSERT IGNORE INTO post_hashtags(post_id,hashtag_id) VALUES(?,?)')->execute([$postId,$id]);
    }
    preg_match_all('/@([a-zA-Z0-9_.]{3,30})/', $caption, $mentions);
    foreach (array_unique(array_map('strtolower',$mentions[1] ?? [])) as $username) {
        $q=db()->prepare('SELECT id FROM users WHERE username=? AND status="active"'); $q->execute([$username]); $id=(int)$q->fetchColumn();
        if($id) db()->prepare('INSERT IGNORE INTO post_mentions(post_id,mentioned_user_id) VALUES(?,?)')->execute([$postId,$id]);
    }
}
function phase2_post_card(array $post, int $viewerId): void {
    $q=db()->prepare('SELECT COUNT(*) FROM post_likes WHERE post_id=?'); $q->execute([$post['id']]); $likes=(int)$q->fetchColumn();
    $q=db()->prepare('SELECT COUNT(*) FROM comments WHERE post_id=? AND status="visible"'); $q->execute([$post['id']]); $comments=(int)$q->fetchColumn();
    $q=db()->prepare('SELECT 1 FROM post_likes WHERE post_id=? AND user_id=?'); $q->execute([$post['id'],$viewerId]); $liked=(bool)$q->fetchColumn();
    $m=db()->prepare('SELECT file_path FROM post_media WHERE post_id=? ORDER BY sort_order,id LIMIT 1'); $m->execute([$post['id']]); $media=$m->fetchColumn();
    ?>
    <article class="post-card">
      <div class="post-author"><div class="avatar small"><?=e(strtoupper(substr($post['full_name'],0,1)))?></div>
      <div class="post-author-identity"><div><a href="user.php?u=<?=e(rawurlencode($post['username']))?>"><strong><?=e($post['full_name'])?></strong></a><?=ig_user_badge((int)$post['user_id'])?><div class="muted">@<?=e($post['username'])?> · <?=e($post['created_at'])?></div></div><?php if((int)$post['user_id']!==$viewerId):$fq=db()->prepare('SELECT 1 FROM follows WHERE follower_id=? AND following_id=?');$fq->execute([$viewerId,(int)$post['user_id']]);$isFollowing=(bool)$fq->fetchColumn();?><form class="ig-inline-follow" method="post" action="user.php?u=<?=e(rawurlencode($post['username']))?>"><?=csrf_field()?><button type="submit"><?=$isFollowing?'Following':'＋ Follow'?></button></form><?php endif;?></div></div>
      <?php if($media): ?><img class="post-image" src="<?=e($media)?>" alt="Post image" loading="lazy"><?php endif; ?>
      <?php if($post['caption']!==''): ?><p class="post-caption"><?=nl2br(e($post['caption']))?></p><?php endif; ?>
      <div class="post-actions">
        <form method="post" action="like.php"><?=csrf_field()?><input type="hidden" name="post_id" value="<?=(int)$post['id']?>"><input type="hidden" name="return_to" value="<?=e(basename($_SERVER['SCRIPT_NAME'] ?? 'feed.php') . (basename($_SERVER['SCRIPT_NAME'] ?? '') === 'post.php' ? ('?id=' . (int)$post['id']) : ''))?>"><button class="action-btn" type="submit"><?=$liked?'♥ Liked':'♡ Like'?></button></form>
        <a class="action-btn" href="post.php?id=<?=(int)$post['id']?>">Comment (<?=$comments?>)</a>
        <span class="muted"><?=$likes?> likes</span>
      </div>
    </article>
    <?php
}
