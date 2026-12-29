<?php
declare(strict_types=1);
require_once __DIR__.'/../app/bootstrap.php';
$me=require_login();$q=db()->prepare('SELECT role FROM admin_users WHERE user_id=?');$q->execute([$me['id']]);$role=(string)($q->fetchColumn()?:'');
if($role!=='super_admin'){http_response_code(403);exit('Super Admin access required.');}
$path=__DIR__.'/../config/mail.local.php';$current=is_file($path)?(require $path):[];
$defaults=['enabled'=>true,'host'=>'smtp.gmail.com','port'=>587,'encryption'=>'tls','username'=>'indigram.official@gmail.com','password'=>'','from_email'=>'indigram.official@gmail.com','from_name'=>'IndiGram'];
$cfg=array_merge($defaults,is_array($current)?$current:[]);$message='';$error='';
if($_SERVER['REQUEST_METHOD']==='POST'){
 verify_csrf();$action=(string)($_POST['action']??'');
 if($action==='save'){
  $new=[
   'enabled'=>isset($_POST['enabled']),
   'host'=>trim((string)($_POST['host']??'')),
   'port'=>(int)($_POST['port']??587),
   'encryption'=>(string)($_POST['encryption']??'tls'),
   'username'=>trim((string)($_POST['username']??'')),
   'password'=>(string)($_POST['password']??''),
   'from_email'=>trim((string)($_POST['from_email']??'')),
   'from_name'=>trim((string)($_POST['from_name']??'IndiGram'))
  ];
  if($new['password']==='')$new['password']=(string)($cfg['password']??'');
  if($new['host']===''||$new['username']===''||$new['password']===''||!filter_var($new['from_email'],FILTER_VALIDATE_EMAIL)||!in_array($new['encryption'],['tls','ssl','none'],true)||$new['port']<1||$new['port']>65535)$error='Complete all settings. Password is required the first time.';
  else{
   $php="<?php\ndeclare(strict_types=1);\n// Private SMTP settings. Keep this file out of public downloads.\nreturn ".var_export($new,true).";\n";
   $written=@file_put_contents($path,$php,LOCK_EX);
   if($written===false)$error='Cannot write config/mail.local.php. Set the config folder writable temporarily, or create the file manually using the install notes.';
   else{@chmod($path,0600);$cfg=$new;db()->prepare('INSERT INTO audit_logs(actor_user_id,action,details,ip_address) VALUES(?,?,?,?)')->execute([$me['id'],'mail_settings_updated','SMTP settings updated (password not logged).',$_SERVER['REMOTE_ADDR']??null]);$message='Settings saved. Use Send test email before relying on OTP.';}
  }
 }elseif($action==='test'){
  $to=trim((string)($_POST['test_to']??$me['email']));
  $result=send_email_diagnostic($to,'IndiGram SMTP test','<div style="font-family:Arial,sans-serif"><h2>IndiGram email test</h2><p>Your SMTP settings are able to submit this test email.</p></div>');
  if($result['ok']){$message=$result['message'];db()->prepare('INSERT INTO audit_logs(actor_user_id,action,details,ip_address) VALUES(?,?,?,?)')->execute([$me['id'],'mail_test_success','Test email accepted for '.$to,$_SERVER['REMOTE_ADDR']??null]);}
  else{$error=$result['message'];db()->prepare('INSERT INTO audit_logs(actor_user_id,action,details,ip_address) VALUES(?,?,?,?)')->execute([$me['id'],'mail_test_failed',$error,$_SERVER['REMOTE_ADDR']??null]);}
 }
}
$cfg=indigram_mail_config()+$defaults;
page_start('Email and OTP settings');?>
<section class="card ig-owner-panel"><div class="ig-owner-head"><div><span class="ig-owner-kicker">OWNER CONSOLE</span><h1>Email / OTP settings</h1><p>Configure Google Gmail SMTP and run a delivery test.</p></div><a class="btn secondary" href="index.php">Admin home</a></div>
<?php if($message):?><div class="notice success"><?=e($message)?></div><?php endif;?><?php if($error):?><div class="notice error"><?=e($error)?></div><?php endif;?>
<div class="ig-owner-help"><b>Gmail setup</b><ol><li>Sign in to the Google Account used as the sender.</li><li>Enable 2-Step Verification.</li><li>Open Google Account → Security → App passwords and create an App Password for IndiGram.</li><li>Paste the 16-character App Password below. Do not use your normal Gmail password.</li></ol><p>Google Workspace accounts may be restricted by the Workspace administrator. This page uses Gmail SMTP on port 587 with STARTTLS.</p></div>
<form method="post" class="ig-owner-form"><?=csrf_field()?><input type="hidden" name="action" value="save">
<label class="ig-owner-check"><input type="checkbox" name="enabled" value="1" <?=$cfg['enabled']?'checked':''?>> Enable email delivery</label>
<div class="ig-owner-form-grid"><label>SMTP host<input name="host" value="<?=e((string)$cfg['host'])?>" required></label><label>Port<input type="number" name="port" value="<?=e((string)$cfg['port'])?>" required></label><label>Encryption<select name="encryption"><option value="tls" <?=$cfg['encryption']==='tls'?'selected':''?>>STARTTLS (recommended)</option><option value="ssl" <?=$cfg['encryption']==='ssl'?'selected':''?>>SSL</option><option value="none" <?=$cfg['encryption']==='none'?'selected':''?>>None (not recommended)</option></select></label><label>SMTP username<input name="username" type="email" value="<?=e((string)$cfg['username'])?>" required></label><label>From email<input name="from_email" type="email" value="<?=e((string)$cfg['from_email'])?>" required></label><label>From name<input name="from_name" value="<?=e((string)$cfg['from_name'])?>" required></label><label class="wide">New Gmail App Password<input name="password" type="password" autocomplete="new-password" placeholder="<?=$cfg['password']?'Saved — leave blank to keep current password':'Paste new App Password'?>"><small>Never shown after saving. Leave blank to keep the saved password.</small></label></div>
<button class="btn" type="submit">Save email settings</button></form>
<form method="post" class="ig-owner-test"><?=csrf_field()?><input type="hidden" name="action" value="test"><label>Send test email to<input type="email" name="test_to" value="<?=e((string)$me['email'])?>" required></label><button class="btn" type="submit">Send test email</button></form>
<p class="ig-owner-warning">If test fails with connection timeout, hosting may block outbound SMTP. If authentication fails, generate a new Gmail App Password. If test succeeds but messages are not visible, check Spam and Google sending limits.</p>
</section><?php page_end();?>