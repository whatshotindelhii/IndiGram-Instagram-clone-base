<?php
declare(strict_types=1);
require_once __DIR__.'/app/bootstrap.php';
$u=require_login(); verify_csrf();
$err='';
if ($_SERVER['REQUEST_METHOD']==='POST') {
 $type=(string)($_POST['badge_type']??'');
 $name=trim((string)($_POST['display_name']??''));
 $profile=trim((string)($_POST['profile_url']??''));
 $why=trim((string)($_POST['explanation']??''));
 $evidence=trim((string)($_POST['evidence_url']??''));
 if (!in_array($type,['individual','creator','professional'],true) || $name==='' || $why==='') $err='Please complete all required fields.';
 elseif (strlen($why)>5000 || strlen($name)>150) $err='Some fields exceed the allowed length.';
 else {
  $q=db()->prepare("SELECT id FROM verification_applications WHERE user_id=? AND status='pending' LIMIT 1"); $q->execute([$u['id']]);
  if($q->fetch()) $err='You already have a pending verification application.';
  else {
   $q=db()->prepare('INSERT INTO verification_applications(user_id,badge_type,display_name,profile_url,explanation,evidence_url) VALUES(?,?,?,?,?,?)');
   $q->execute([$u['id'],$type,$name,$profile?:null,$why,$evidence?:null]);
   flash('success','Verification application submitted for review.'); redirect('profile.php');
  }
 }
}
page_start('Request verification');
?>
<section class="card ig7-card"><h1>Request verification</h1><p>Choose the category that best describes the account. Submitting a request does not guarantee approval.</p>
<?php if($err):?><div class="notice error"><?=e($err)?></div><?php endif;?>
<form method="post"><?=csrf_field()?>
<label>Badge category</label><select name="badge_type" required><option value="individual">Individual / Public identity</option><option value="creator">Creator</option><option value="professional">Professional / Business</option></select>
<label>Display name</label><input name="display_name" maxlength="150" required value="<?=e($u['full_name']??'')?>">
<label>Profile or official website URL (optional)</label><input type="url" name="profile_url" maxlength="255" placeholder="https://">
<label>Why should this account be verified?</label><textarea name="explanation" rows="5" maxlength="5000" required></textarea>
<label>Supporting evidence URL (optional)</label><input type="url" name="evidence_url" maxlength="500" placeholder="https://">
<button class="btn" type="submit">Submit application</button></form></section>
<?php page_end();?>
