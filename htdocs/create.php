<?php
declare(strict_types=1);require_once __DIR__.'/app/bootstrap.php';require_once __DIR__.'/app/phase2.php';require_once __DIR__.'/app/phase3.php';$me=require_login();$mode=$_GET['mode']??'story';if(!in_array($mode,['story','instants','cine','live'],true))$mode='story';$error='';
if($_SERVER['REQUEST_METHOD']==='POST'){verify_csrf();$mode=$_POST['mode']??'story';try{
 if(!in_array($mode,['story','instants','cine'],true))throw new RuntimeException('Invalid mode.');
 if(!rate_limit('p3_upload',20,3600))throw new RuntimeException('Upload limit reached.');
 $caption=trim($_POST['caption']??'');if(mb_strlen($caption)>2200)throw new RuntimeException('Caption too long.');
 if($mode==='instants'){$n=count($_FILES['media']['name']??[]);if($n<1||$n>10)throw new RuntimeException('Select 1 to 10 media files.');$saved=[];for($i=0;$i<$n;$i++){$f=[];foreach(['name','type','tmp_name','error','size'] as $k)$f[$k]=$_FILES['media'][$k][$i];$saved[]=p3_upload($f,'instants');}db()->beginTransaction();db()->prepare('INSERT INTO posts(user_id,caption,visibility) VALUES(?,?,?)')->execute([$me['id'],$caption,($_POST['visibility']??'public')==='followers'?'followers':'public']);$pid=(int)db()->lastInsertId();foreach($saved as $m)db()->prepare('INSERT INTO post_media(post_id,file_path,mime_type,file_size) VALUES(?,?,?,?)')->execute([$pid,$m['path'],$m['mime'],$m['size']]);phase2_process_hashtags($pid,$caption);db()->commit();flash('success','Instants published.');redirect('feed.php');}
 $m=p3_upload($_FILES['media']??[],$mode);if(isset($_POST['save_draft'])){db()->prepare('INSERT INTO media_drafts(user_id,content_type,media_path,media_type,caption) VALUES(?,?,?,?,?)')->execute([$me['id'],$mode,$m['path'],$m['type'],$caption]);flash('success','Draft saved.');redirect('drafts.php');}
 if($mode==='story'){db()->prepare('INSERT INTO story_items(user_id,media_path,media_type,caption,visibility,expires_at) VALUES(?,?,?,?,?,DATE_ADD(NOW(),INTERVAL 24 HOUR))')->execute([$me['id'],$m['path'],$m['type'],$caption,($_POST['visibility']??'followers'),]);flash('success','Story published.');redirect('stories.php');}
 db()->prepare('INSERT INTO cine_items(user_id,media_path,caption,visibility) VALUES(?,?,?,?)')->execute([$me['id'],$m['path'],$caption,($_POST['visibility']??'public')==='followers'?'followers':'public']);flash('success','Cine published.');redirect('cine.php');
 }catch(Throwable $e){if(db()->inTransaction())db()->rollBack();$error=$e->getMessage();}}
page_start('Create');?><section class="p3-wrap"><header class="p3-head"><a href="feed.php">✕</a><h1>Create</h1><a href="drafts.php">Drafts</a></header><div class="p3-modes"><?php foreach(['story'=>'STORY','instants'=>'INSTANTS','cine'=>'CINE','live'=>'LIVE'] as $k=>$v):?><a class="<?=$mode===$k?'active':''?>" href="create.php?mode=<?=$k?>"><?=$v?></a><?php endforeach;?></div>
<?php if($mode==='live'):?><div class="p3-card"><h2>IndiGram Live</h2><p>Live streaming needs a streaming provider, RTMP ingest and playback service. This is currently a UI placeholder.</p></div><?php else:if($error):?><div class="notice error"><?=e($error)?></div><?php endif;?>
<form class="p3-card ig-create-form" method="post" enctype="multipart/form-data" id="igCreateForm"><?=csrf_field()?><input type="hidden" name="mode" value="<?=e($mode)?>">
<div class="ig-media-pickers">
  <label class="ig-media-picker" for="gallery">
    <span class="ig-picker-icon">▧</span>
    <strong>Gallery</strong>
    <small>Choose from your phone</small>
    <em id="galleryFileName">Tap to open gallery</em>
  </label>
  <label class="ig-media-picker ig-camera-picker" for="camera">
    <span class="ig-picker-icon">◎</span>
    <strong><?=$mode==='cine'?'Record video':'Take photo'?></strong>
    <small><?=$mode==='cine'?'Open your camera to record':'Open your phone camera'?></small>
    <em id="cameraFileName">Use camera</em>
  </label>
</div>
<input class="ig-native-file" id="gallery" type="file" name="media<?=$mode==='instants'?'[]':''?>"
  accept="<?=$mode==='cine'?'video/*':'image/*,video/mp4,video/webm,video/quicktime'?>"
  <?=$mode==='instants'?'multiple':''?>>
<input class="ig-native-file" id="camera" type="file"
  accept="<?=$mode==='cine'?'video/*':'image/*'?>" capture="environment">
<div class="ig-media-preview" id="igMediaPreview" hidden>
  <div class="ig-preview-head"><strong>Selected media</strong><button type="button" id="igClearMedia">Remove</button></div>
  <div class="ig-preview-content" id="igPreviewContent"></div>
</div>
<p class="ig-picker-help" id="picknote">Gallery opens your phone's photo library. Camera opens the rear camera to capture a new photo.</p>
<label>Caption<textarea name="caption" maxlength="2200" placeholder="Write a caption..."></textarea></label>
<label>Audience<select name="visibility"><option value="public" selected>Public</option><option value="followers">Followers</option></select></label>
<div class="p3-actions"><button class="p3-btn" type="submit">Publish <?=strtoupper($mode)?></button><button class="p3-btn secondary" name="save_draft" value="1">Save draft</button></div>
<p class="muted">Story expires after 24 hours. Instants: up to 10 media files. Cine: video up to 25 MB for testing.</p>
</form>
<script>
(() => {
 const form=document.getElementById('igCreateForm');
 const gallery=document.getElementById('gallery');
 const camera=document.getElementById('camera');
 const galleryName=document.getElementById('galleryFileName');
 const cameraName=document.getElementById('cameraFileName');
 const preview=document.getElementById('igMediaPreview');
 const previewContent=document.getElementById('igPreviewContent');
 const note=document.getElementById('picknote');
 const clear=document.getElementById('igClearMedia');
 if(!form||!gallery||!camera)return;

 function showFiles(files,source){
   previewContent.replaceChildren();
   const list=Array.from(files||[]);
   if(!list.length){preview.hidden=true;return;}
   list.slice(0,10).forEach(file=>{
     const url=URL.createObjectURL(file);
     let el;
     if(file.type.startsWith('video/')){
       el=document.createElement('video');el.src=url;el.muted=true;el.playsInline=true;
     }else{
       el=document.createElement('img');el.src=url;el.alt='Selected photo';
     }
     previewContent.appendChild(el);
   });
   preview.hidden=false;
   const names=list.map(f=>f.name).join(', ');
   (source==='camera'?cameraName:galleryName).textContent=list.length>1?list.length+' files selected':names;
   note.textContent=source==='camera'?'Camera capture ready. Preview your media before publishing.':'Gallery media selected. Preview your media before publishing.';
 }
 gallery.addEventListener('change',()=>showFiles(gallery.files,'gallery'));
 camera.addEventListener('change',()=>{
   if(!camera.files||!camera.files.length)return;
   try{
     const transfer=new DataTransfer();
     Array.from(camera.files).forEach(file=>transfer.items.add(file));
     gallery.files=transfer.files;
     showFiles(gallery.files,'camera');
   }catch(err){
     note.textContent='Your browser could not attach the camera capture. Please select it from Gallery.';
   }
 });
 clear.addEventListener('click',()=>{
   gallery.value='';camera.value='';
   galleryName.textContent='Tap to open gallery';cameraName.textContent='Use camera';
   previewContent.replaceChildren();preview.hidden=true;
   note.textContent='Gallery opens your phone library. Camera opens the rear camera to capture a new photo.';
 });
 form.addEventListener('submit',event=>{
   if(!gallery.files||gallery.files.length===0){
     event.preventDefault();
     note.textContent='Please choose a photo/video from Gallery or capture it using Camera.';
     note.classList.add('ig-picker-error');
   }
 });
})();
</script>
<?php endif;?></section>
<script>const c=document.getElementById('camera'),g=document.getElementById('gallery');if(c&&g)c.addEventListener('change',()=>{if(c.files.length){let d=new DataTransfer();d.items.add(c.files[0]);g.files=d.files;document.getElementById('picknote').textContent='Camera capture selected.';}});</script>
<?php p3_nav();page_end();?>
