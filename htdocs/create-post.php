<?php
declare(strict_types=1); require_once __DIR__.'/app/bootstrap.php'; require_once __DIR__.'/app/phase2.php'; $me=require_login(); $error='';
if($_SERVER['REQUEST_METHOD']==='POST'){verify_csrf(); if(!rate_limit('create_post',10,3600)) $error='Posting limit reached. Please try later.';
else {
 $caption=trim($_POST['caption']??''); $visibility=($_POST['visibility']??'public')==='followers'?'followers':'public';
 if(mb_strlen($caption)>5000) $error='Caption is too long.';
 elseif(empty($_FILES['image']['name']) || $_FILES['image']['error']!==UPLOAD_ERR_OK) $error='Please choose an image.';
 elseif($_FILES['image']['size']>5*1024*1024) $error='Image must be 5 MB or smaller.';
 else {
  $tmp=$_FILES['image']['tmp_name']; $finfo=new finfo(FILEINFO_MIME_TYPE); $mime=$finfo->file($tmp);
  $allowed=['image/jpeg'=>'jpg','image/png'=>'png','image/webp'=>'webp'];
  if(!isset($allowed[$mime]) || @getimagesize($tmp)===false) $error='Only valid JPG, PNG or WebP images are allowed.';
  else {
   $dir=__DIR__.'/uploads/posts'; if(!is_dir($dir)) mkdir($dir,0755,true);
   $name=bin2hex(random_bytes(16)).'.'.$allowed[$mime]; $dest=$dir.'/'.$name;
   if(!move_uploaded_file($tmp,$dest)) $error='Could not save image. Check hosting upload permissions.';
   else {
    $relative='uploads/posts/'.$name;
    db()->beginTransaction();
    db()->prepare('INSERT INTO posts(user_id,caption,visibility) VALUES(?,?,?)')->execute([$me['id'],$caption,$visibility]); $postId=(int)db()->lastInsertId();
    db()->prepare('INSERT INTO post_media(post_id,file_path,mime_type,file_size) VALUES(?,?,?,?)')->execute([$postId,$relative,$mime,(int)$_FILES['image']['size']]);
    phase2_process_hashtags($postId,$caption); db()->commit(); flash('success','Your post is published.'); redirect('feed.php');
   }
  }
 }
}}
page_start('Create post'); ?><section class="card narrow"><h1>Create a post</h1><p class="muted">Share a photo with your community.</p><?php if($error):?><div class="notice error"><?=e($error)?></div><?php endif;?><form method="post" enctype="multipart/form-data"><?=csrf_field()?><label>Photo (JPG, PNG or WebP; max 5 MB)<input type="file" name="image" accept="image/jpeg,image/png,image/webp" required></label><label>Caption<textarea name="caption" maxlength="5000" placeholder="Write something... #IndiGram"></textarea></label><label>Who can see this?<select name="visibility"><option value="public">Public</option><option value="followers">Followers only</option></select></label><button>Publish post</button></form></section><?php page_end(); ?>
