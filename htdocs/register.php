<?php
declare(strict_types=1);
require_once __DIR__.'/app/bootstrap.php';
if (is_logged_in()) redirect('feed.php');
$error='';
if ($_SERVER['REQUEST_METHOD']==='POST') {
 verify_csrf();
 if (!rate_limit('register',5,3600)) $error='Too many attempts. Please try later.';
 else {
  $name=trim($_POST['full_name']??''); $username=strtolower(trim($_POST['username']??'')); $email=strtolower(trim($_POST['email']??'')); $pass=(string)($_POST['password']??'');
  if (mb_strlen($name)<2 || !preg_match('/^[a-z0-9_.]{3,30}$/',$username) || !filter_var($email,FILTER_VALIDATE_EMAIL) || strlen($pass)<10) $error='Check your details. Password must be at least 10 characters.';
  else {
   $q=db()->prepare('SELECT id FROM users WHERE username=? OR email=?'); $q->execute([$username,$email]);
   if ($q->fetch()) $error='Username or email is already registered.';
   else {
    $q=db()->prepare("INSERT INTO users(username,email,password_hash,full_name,status) VALUES(?,?,?,?, 'pending')");
    $q->execute([$username,$email,password_hash($pass,PASSWORD_DEFAULT),$name]); $id=(int)db()->lastInsertId();
    $otp=(string)random_int(100000,999999); $hash=password_hash($otp,PASSWORD_DEFAULT);
    db()->prepare("INSERT INTO user_otps(user_id,destination,otp_hash,purpose,expires_at) VALUES(?,?,?,'register',DATE_ADD(NOW(),INTERVAL 15 MINUTE))")->execute([$id,$email,$hash]);
    $_SESSION['pending_user_id']=$id;
    if (send_otp_email($email,$otp,'register')) { redirect('verify-email.php'); }
    db()->prepare("DELETE FROM user_otps WHERE user_id=? AND purpose='register' AND verified_at IS NULL")->execute([$id]);
    $error='Account created, but email delivery failed. Configure email service or use Resend OTP on the verification page.';
   }
  }
 }
}
page_start('Create account');
?>
<div class="ig-auth-page ig-auth-register">
 <section class="ig-auth-showcase">
  <a class="ig-auth-mark" href="index.php" aria-label="IndiGram home"><span>◎</span></a>
  <div class="ig-auth-promo">
   <h1>Share your story.<br>Discover your <span>India.</span></h1>
   <div class="ig-auth-art" aria-hidden="true">
    <div class="ig-art-card ig-art-back"><i></i><b>✦</b></div><div class="ig-art-card ig-art-mid"><i></i><b>♡</b></div><div class="ig-art-card ig-art-front"><i></i><b>◉</b><em></em></div>
    <span class="ig-art-heart">♥</span><span class="ig-art-spark">✦</span>
   </div>
   <p class="ig-auth-tagline">One community. Millions of moments.</p>
  </div>
 </section>
 <section class="ig-auth-panel">
  <div class="ig-auth-form-wrap ig-auth-register-wrap">
   <div class="ig-auth-mobile-brand"><span>◎</span><b>IndiGram</b><small>INDIAN CONNECT</small></div>
   <div class="ig-auth-form-heading"><h2>Create your account</h2><p>Join IndiGram and connect with people across India.</p></div>
   <?php if($error):?><div class="notice error"><?=e($error)?></div><?php endif;?><?php if($error && !empty($_SESSION['pending_user_id'])):?><p><a href="verify-email.php">Continue to email verification / resend OTP</a></p><?php endif;?>
   <form class="ig-auth-form" method="post"><?=csrf_field()?>
    <label><span>Full name</span><input name="full_name" maxlength="100" autocomplete="name" placeholder="Your full name" required value="<?=e($_POST['full_name']??'')?>"></label>
    <label><span>Username</span><input name="username" pattern="[A-Za-z0-9_.]{3,30}" autocomplete="username" placeholder="Choose a username" required value="<?=e($_POST['username']??'')?>"></label>
    <label><span>Email address</span><input type="email" name="email" autocomplete="email" placeholder="Enter your email" required value="<?=e($_POST['email']??'')?>"></label>
    <label><span>Password</span><input type="password" name="password" minlength="10" autocomplete="new-password" placeholder="At least 10 characters" required></label>
    <button class="ig-auth-submit" type="submit">Create account</button>
   </form>
   <p class="ig-auth-terms">By signing up, you agree to our Terms, Privacy Policy and Cookies Policy.</p>
   <div class="ig-auth-existing">Already have an account? <a href="login.php">Log in</a></div>
   <div class="ig-auth-meta"><span>∞</span> IndiGram · Indian Connect</div>
  </div>
 </section>
 <footer class="ig-auth-footer"><nav><a href="#">About</a><a href="#">Help</a><a href="#">Privacy</a><a href="#">Terms</a><a href="#">Locations</a><a href="#">Contact</a></nav><small>English (India)　·　© <?=date('Y')?> IndiGram</small></footer>
</div>
<?php page_end();?>
