<?php
declare(strict_types=1);
require_once __DIR__.'/app/bootstrap.php';
if(is_logged_in()) redirect('feed.php');
$error='';
if($_SERVER['REQUEST_METHOD']==='POST'){
 verify_csrf();
 if(!rate_limit('login',10,900)) $error='Too many login attempts. Try later.';
 else {
  $login=strtolower(trim($_POST['login']??'')); $pass=(string)($_POST['password']??'');
  $q=db()->prepare("SELECT id,password_hash,status,email_verified FROM users WHERE username=? OR email=? LIMIT 1");
  $q->execute([$login,$login]); $u=$q->fetch();
  if($u && $u['status']==='active' && (int)$u['email_verified']===1 && password_verify($pass,$u['password_hash'])) { login_user((int)$u['id'],!empty($_POST['remember_me'])); redirect('feed.php'); }
  $error='Invalid credentials or email not verified.';
 }
}
page_start('Login');
?>
<div class="ig-auth-page ig-auth-login">
 <section class="ig-auth-showcase">
  <a class="ig-auth-mark" href="index.php" aria-label="IndiGram home"><span>◎</span></a>
  <div class="ig-auth-promo">
   <h1>See everyday<br>moments from your<br><span>Indian community.</span></h1>
   <div class="ig-auth-art" aria-hidden="true">
    <div class="ig-art-card ig-art-back"><i></i><b>✦</b></div>
    <div class="ig-art-card ig-art-mid"><i></i><b>♡</b></div>
    <div class="ig-art-card ig-art-front"><i></i><b>◉</b><em></em></div>
    <span class="ig-art-heart">♥</span><span class="ig-art-spark">✦</span>
   </div>
  </div>
 </section>
 <section class="ig-auth-panel">
  <div class="ig-auth-form-wrap">
   <div class="ig-auth-mobile-brand"><span>◎</span><b>IndiGram</b><small>INDIAN CONNECT</small></div>
   <div class="ig-auth-form-heading"><h2>Log in to IndiGram</h2><p>Welcome back. Your community is waiting.</p></div>
   <?php if($error):?><div class="notice error"><?=e($error)?></div><?php endif;?>
   <form class="ig-auth-form" method="post"><?=csrf_field()?>
    <label><span>Username or email</span><input name="login" autocomplete="username" placeholder="Mobile number, username or email" required value="<?=e($_POST['login']??'')?>"></label>
    <label><span>Password</span><input type="password" name="password" autocomplete="current-password" placeholder="Password" required></label>
    <label class="ig-remember-row"><input type="checkbox" name="remember_me" value="1"> <span>Remember me on this device for 30 days</span></label>
    <button class="ig-auth-submit" type="submit">Log in</button>
   </form>
   <a class="ig-auth-forgot" href="forgot-password.php">Forgot password?</a>
   <div class="ig-auth-divider"><span></span><b>OR</b><span></span></div>
   <button class="ig-auth-facebook" type="button" disabled title="Social login is not configured"><b>f</b> Log in with Facebook</button>
   <a class="ig-auth-create" href="register.php">Create new account</a>
   <div class="ig-auth-meta"><span>∞</span> Meta-inspired social experience · IndiGram</div>
  </div>
 </section>
 <footer class="ig-auth-footer"><nav><a href="#">About</a><a href="#">Help</a><a href="#">Privacy</a><a href="#">Terms</a><a href="#">Locations</a><a href="#">Contact</a></nav><small>English (India)　·　© <?=date('Y')?> IndiGram · Indian Connect</small></footer>
</div>
<?php page_end();?>
