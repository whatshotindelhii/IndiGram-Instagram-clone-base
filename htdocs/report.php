<?php
declare(strict_types=1);
require_once __DIR__.'/app/bootstrap.php';
$u = require_login();
verify_csrf();
$allowed = ['post','comment','user'];
$reasons = ['spam','harassment','hate','nudity','violence','scam','impersonation','other'];
$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $type = (string)($_POST['target_type'] ?? '');
    $id = (int)($_POST['target_id'] ?? 0);
    $reason = (string)($_POST['reason'] ?? '');
    $details = trim((string)($_POST['details'] ?? ''));
    if (!in_array($type,$allowed,true) || $id < 1 || !in_array($reason,$reasons,true)) {
        $error = 'Please select a valid report target and reason.';
    } elseif (($type === 'post' && !db()->prepare('SELECT id FROM posts WHERE id=?')->execute([$id])) ) {
        $error = 'Invalid target.';
    } else {
        $exists = false;
        if ($type === 'post') { $q=db()->prepare('SELECT id FROM posts WHERE id=?'); $q->execute([$id]); $exists=(bool)$q->fetchColumn(); }
        if ($type === 'comment') { $q=db()->prepare('SELECT id FROM comments WHERE id=?'); $q->execute([$id]); $exists=(bool)$q->fetchColumn(); }
        if ($type === 'user') { $q=db()->prepare('SELECT id FROM users WHERE id=?'); $q->execute([$id]); $exists=(bool)$q->fetchColumn(); }
        if (!$exists) $error='The selected content or account could not be found.';
        else {
            $q=db()->prepare("SELECT id FROM content_reports WHERE reporter_id=? AND target_type=? AND target_id=? AND status IN ('open','reviewing') LIMIT 1");
            $q->execute([$u['id'],$type,$id]);
            if ($q->fetch()) $error='You already have an active report for this item.';
            else {
                $q=db()->prepare('INSERT INTO content_reports(reporter_id,target_type,target_id,reason,details) VALUES(?,?,?,?,?)');
                $q->execute([$u['id'],$type,$id,$reason,$details ?: null]);
                flash('success','Report submitted. Our moderation team will review it.');
                redirect('feed.php');
            }
        }
    }
}
page_start('Report content');
?>
<section class="card ig7-card"><h1>Report to IndiGram</h1><p>Reports are private. Please provide accurate details so the moderation team can review them.</p>
<?php if($error):?><div class="notice error"><?=e($error)?></div><?php endif;?>
<form method="post"><?=csrf_field()?>
<label>What are you reporting?</label><select name="target_type" required><option value="post">Post</option><option value="comment">Comment</option><option value="user">User account</option></select>
<label>Target ID</label><input type="number" name="target_id" min="1" required value="<?=e((string)($_GET['id'] ?? ''))?>">
<label>Reason</label><select name="reason" required><?php foreach($reasons as $r):?><option value="<?=e($r)?>"><?=e(ucfirst($r))?></option><?php endforeach;?></select>
<label>Additional details (optional)</label><textarea name="details" maxlength="1000" rows="4"></textarea>
<button class="btn" type="submit">Submit report</button></form></section>
<?php page_end();?>
