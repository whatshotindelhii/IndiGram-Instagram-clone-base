<?php
declare(strict_types=1);
require_once __DIR__.'/app/bootstrap.php';
$id=(int)($_SESSION['pending_user_id']??0);
$error='';$success='';
$email=strtolower(trim((string)($_POST['email']??'')));
if($id>0){$q=db()->prepare('SELECT email FROM users WHERE id=?');$q->execute([$id]);$email=(string)($q->fetchColumn()?:'');}
if($_SERVER['REQUEST_METHOD']==='POST'){
 verify_csrf();
 $action=(string)($_POST['action']??'verify');
 if($action==='resend'){
  if($id<1 && filter_var($email,FILTER_VALIDATE_EMAIL)){$q=db()->prepare("SELECT id FROM users WHERE email=? AND email_verified=0 AND status<>'suspended'");$q->execute([$email]);$id=(int)($q->fetchColumn()?:0);}
  if($id<1)$error='Enter the email address used during registration.';
  elseif(!rate_limit('resend_verify_'.$id,3,900))$error='Too many resend attempts. Try again after 15 minutes.';
  else{
   $q=db()->prepare('SELECT email FROM users WHERE id=?');$q->execute([$id]);$to=(string)$q->fetchColumn();
   $otp=(string)random_int(100000,999999);
   if(send_otp_email($to,$otp,'register')){
    db()->prepare("UPDATE user_otps SET verified_at=NOW() WHERE user_id=? AND purpose='register' AND verified_at IS NULL")->execute([$id]);
    db()->prepare("INSERT INTO user_otps(user_id,destination,otp_hash,purpose,expires_at) VALUES(?,?,?,'register',DATE_ADD(NOW(),INTERVAL 15 MINUTE))")->execute([$id,$to,password_hash($otp,PASSWORD_DEFAULT)]);
    $_SESSION['pending_user_id']=$id;$email=$to;$success='A fresh verification code has been sent. Check Inbox and Spam.';
   }else $error='Email delivery failed. Please contact the site owner or try again after email service is configured.';
  }
 }else{
  if($id<1 && filter_var($email,FILTER_VALIDATE_EMAIL)){$q=db()->prepare("SELECT id FROM users WHERE email=? AND status<>'suspended'");$q->execute([$email]);$id=(int)($q->fetchColumn()?:0);}
  if($id<1)$error='Enter the email address used during registration.';
  elseif(!rate_limit('verify_email_'.$id,10,300))$error='Too many attempts. Try again later.';
  else{
   $code=trim((string)($_POST['otp']??''));$q=db()->prepare("SELECT * FROM user_otps WHERE user_id=? AND purpose='register' AND verified_at IS NULL ORDER BY id DESC LIMIT 1");$q->execute([$id]);$row=$q->fetch();
   // Compare expiry against the same database clock used when the OTP was created.
   $expired=true;
   if($row){$check=db()->prepare('SELECT (expires_at < NOW()) FROM user_otps WHERE id=?');$check->execute([(int)$row['id']]);$expired=(bool)$check->fetchColumn();}
   if(!$row||$expired)$error='OTP expired. Request a new code.';
   elseif((int)$row['attempts']>=5)$error='Maximum attempts reached. Request a new OTP.';
   else{
    db()->prepare('UPDATE user_otps SET attempts=attempts+1 WHERE id=?')->execute([$row['id']]);
    if(preg_match('/^\d{6}$/',$code)&&password_verify($code,$row['otp_hash'])){
     db()->beginTransaction();db()->prepare('UPDATE user_otps SET verified_at=NOW() WHERE id=?')->execute([$row['id']]);db()->prepare("UPDATE users SET email_verified=1,status='active' WHERE id=?")->execute([$id]);db()->commit();
     unset($_SESSION['pending_user_id']);login_user($id);redirect('feed.php');
    }else $error='Incorrect OTP.';
   }
  }
 }
}
page_start('Verify email');?>
<section class="card narrow ig-otp-card"><h1>Verify your email</h1><p>Enter the 6-digit code sent to your email address. It expires in 15 minutes.</p>
<?php if($error):?><div class="notice error"><?=e($error)?></div><?php endif;?><?php if($success):?><div class="notice success"><?=e($success)?></div><?php endif;?>
<form method="post"><?=csrf_field()?><label>Email address<input type="email" name="email" value="<?=e($email)?>" placeholder="you@example.com" <?=$id?'readonly':''?> required></label><label>6-digit OTP<input name="otp" inputmode="numeric" pattern="[0-9]{6}" maxlength="6" autocomplete="one-time-code" required></label><button class="btn" name="action" value="verify">Verify email</button></form>
<form method="post" class="ig-otp-resend"><?=csrf_field()?><input type="hidden" name="email" value="<?=e($email)?>"><button class="btn secondary" name="action" value="resend">Resend OTP</button></form>
<p><a href="register.php">Back to registration</a></p></section><?php page_end();?>