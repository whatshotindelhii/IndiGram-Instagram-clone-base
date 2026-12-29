<?php
declare(strict_types=1);
function p3_can_view(string $vis,int $viewer,int $owner): bool {
 if($viewer===$owner)return true;
 $q=db()->prepare('SELECT is_private,status FROM users WHERE id=? LIMIT 1');
 $q->execute([$owner]);$account=$q->fetch(PDO::FETCH_ASSOC);
 if(!$account || $account['status']!=='active')return false;
 $f=db()->prepare('SELECT 1 FROM follows WHERE follower_id=? AND following_id=? LIMIT 1');
 $f->execute([$viewer,$owner]);$follows=(bool)$f->fetchColumn();
 if((int)$account['is_private']===1)return $follows;
 return $vis==='public' || $follows;
}

function p3_upload(array $f,string $mode): array {
 if(!isset($f['error'])||$f['error']!==UPLOAD_ERR_OK)throw new RuntimeException('Choose a file first.');
 $max=$mode==='cine'?25*1024*1024:5*1024*1024;if($f['size']>$max)throw new RuntimeException('File is over the test upload limit.');
 if(!is_uploaded_file($f['tmp_name']))throw new RuntimeException('Invalid upload.');
 $mime=(new finfo(FILEINFO_MIME_TYPE))->file($f['tmp_name']);
 $types=['image/jpeg'=>['jpg','image'],'image/png'=>['png','image'],'image/webp'=>['webp','image'],'video/mp4'=>['mp4','video'],'video/webm'=>['webm','video'],'video/quicktime'=>['mov','video']];
 if(!isset($types[$mime]))throw new RuntimeException('Use JPG, PNG, WebP, MP4, WebM or MOV.');
 [$ext,$type]=$types[$mime];if($mode==='cine'&&$type!=='video')throw new RuntimeException('Cine needs a video.');
 if($type==='image'&&!getimagesize($f['tmp_name']))throw new RuntimeException('Invalid image.');
 $dir=__DIR__.'/../uploads/phase3';if(!is_dir($dir))mkdir($dir,0755,true);$name=bin2hex(random_bytes(16)).'.'.$ext;
 if(!move_uploaded_file($f['tmp_name'],$dir.'/'.$name))throw new RuntimeException('Upload folder is not writable.');
 return ['path'=>'uploads/phase3/'.$name,'type'=>$type,'mime'=>$mime,'size'=>(int)$f['size']];
}
function p3_nav(): void { /* Navigation is rendered consistently by page_end(). */ }
