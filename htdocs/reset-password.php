<?php
declare(strict_types=1); require_once __DIR__.'/app/bootstrap.php'; $id=(int)($_SESSION['reset_user_id']??0); if(!$id) redirect('forgot-password.php'); $error='';
if($_SERVER['REQUEST_METHOD']==='POST'){verify_csrf(); $otp=trim($_POST['otp']??''); $pass=(string)($_POST['password']??'');
 $q=db()->prepare("SELECT * FROM user_otps WHERE user_id=? AND purpose='reset_password' AND verified_at IS NULL ORDER BY id DESC LIMIT 1"); $q->execute([$id]); $r=$q->fetch();
 if(!$r||strtotime($r['expires_at'])<time()) $error='OTP expired. Request a new one.';
 elseif((int)$r['attempts']>=5) $error='Maximum attempts reached.';
 elseif(strlen($pass)<10) $error='New password must be at least 10 characters.';
 else {db()->prepare('UPDATE user_otps SET attempts=attempts+1 WHERE id=?')->execute([$r['id']]); if(preg_match('/^\d{6}$/',$otp)&&password_verify($otp,$r['otp_hash'])){db()->beginTransaction();db()->prepare('UPDATE users SET password_hash=? WHERE id=?')->execute([password_hash($pass,PASSWORD_DEFAULT),$id]);db()->prepare('UPDATE user_otps SET verified_at=NOW() WHERE id=?')->execute([$r['id']]);db()->commit();unset($_SESSION['reset_user_id']);flash('success','Password updated. Please log in.');redirect('login.php');}else $error='Invalid OTP.';}
}
page_start('Set new password');?><section class="card narrow"><h1>Enter OTP and new password</h1><?php if($error):?><div class="notice error"><?=e($error)?></div><?php endif;?><form method="post"><?=csrf_field()?><label>6-digit OTP<input name="otp" inputmode="numeric" maxlength="6" required></label><label>New password<input type="password" name="password" minlength="10" required></label><button>Update password</button></form></section><?php page_end();?>
