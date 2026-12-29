<?php
declare(strict_types=1); require_once __DIR__.'/app/bootstrap.php'; $u=require_login(); $error='';
if($_SERVER['REQUEST_METHOD']==='POST'){verify_csrf();$name=trim($_POST['full_name']??'');$bio=trim($_POST['bio']??'');$private=isset($_POST['is_private'])?1:0;
if(mb_strlen($name)<2||mb_strlen($bio)>160)$error='Check name and bio length.';
else{db()->prepare('UPDATE users SET full_name=?,bio=?,is_private=? WHERE id=?')->execute([$name,$bio,$private,$u['id']]);flash('success','Profile updated.');redirect('profile.php');}}
page_start('Edit profile');?>
<section class="card form-card"><div class="form-heading"><a href="profile.php">← Back to profile</a><h1>Edit profile</h1></div><?php if($error):?><div class="notice error"><?=e($error)?></div><?php endif;?><form method="post"><?=csrf_field()?><label>Full name<input name="full_name" maxlength="100" value="<?=e($u['full_name'])?>" required></label><label>Bio<textarea name="bio" maxlength="160"><?=e($u['bio'])?></textarea></label><label class="check"><input type="checkbox" name="is_private" <?=$u['is_private']?'checked':''?>> Private account</label><button>Save changes</button></form></section><?php page_end();?>
