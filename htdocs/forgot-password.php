<?php
declare(strict_types=1); require_once __DIR__.'/app/bootstrap.php'; $error='';$sent=false;$mailFailed=false;
if($_SERVER['REQUEST_METHOD']==='POST'){verify_csrf();if(!rate_limit('forgot',4,3600))$error='Please try again later.';else{
$email=strtolower(trim($_POST['email']??''));$q=db()->prepare("SELECT id FROM users WHERE email=? AND status='active' AND email_verified=1");$q->execute([$email]);$u=$q->fetch();
if($u){$otp=(string)random_int(100000,999999);db()->prepare("INSERT INTO user_otps(user_id,destination,otp_hash,purpose,expires_at) VALUES(?,?,?,'reset_password',DATE_ADD(NOW(),INTERVAL 5 MINUTE))")->execute([$u['id'],$email,password_hash($otp,PASSWORD_DEFAULT)]);
$ok=send_otp_email($email,$otp,'reset_password');if($ok){$_SESSION['reset_user_id']=(int)$u['id'];}else{$mailFailed=true;error_log('IndiGram password recovery email could not be sent for user ID '.(int)$u['id']);db()->prepare("DELETE FROM user_otps WHERE user_id=? AND purpose='reset_password' AND verified_at IS NULL")->execute([$u['id']]);}}
$sent=true;
}}
page_start('Forgot password');?>
<section class="card narrow"><h1>Reset password</h1><?php if($sent):?><div class="notice success">If the account exists and email service is available, a reset code will be sent. Check your spam folder too.</div><?php if($mailFailed):?><div class="notice error">The email service could not send the code. Please contact the site administrator or try again later.</div><?php endif;?><p><a href="reset-password.php">Continue to enter OTP</a></p><?php else:?><?php if($error):?><div class="notice error"><?=e($error)?></div><?php endif;?><form method="post"><?=csrf_field()?><label>Registered email<input type="email" name="email" required></label><button>Send reset OTP</button></form><?php endif;?></section><?php page_end();?>
