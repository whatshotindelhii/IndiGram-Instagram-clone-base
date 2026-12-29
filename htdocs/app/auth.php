<?php
declare(strict_types=1);
function ig_remember_cookie_name(): string { return 'INDIGRAM_REMEMBER'; }
function ig_issue_remember_token(int $userId): void {
    $selector=bin2hex(random_bytes(9)); $validator=bin2hex(random_bytes(32));
    $hash=hash('sha256',$validator); $expires=time()+60*60*24*30;
    db()->prepare('INSERT INTO remember_tokens(user_id,selector,token_hash,expires_at) VALUES(?,?,?,FROM_UNIXTIME(?))')
        ->execute([$userId,$selector,$hash,$expires]);
    $secure=(!empty($_SERVER['HTTPS'])&&$_SERVER['HTTPS']!=='off');
    setcookie(ig_remember_cookie_name(),$selector.':'.$validator,[
      'expires'=>$expires,'path'=>'/','secure'=>$secure,'httponly'=>true,'samesite'=>'Lax'
    ]);
}
function ig_forget_remember_token(): void {
    $raw=(string)($_COOKIE[ig_remember_cookie_name()]??'');
    if(preg_match('/^([a-f0-9]{18}):([a-f0-9]{64})$/',$raw,$m)){
      try{db()->prepare('DELETE FROM remember_tokens WHERE selector=?')->execute([$m[1]]);}catch(Throwable $e){}
    }
    $secure=(!empty($_SERVER['HTTPS'])&&$_SERVER['HTTPS']!=='off');
    setcookie(ig_remember_cookie_name(),'',[
      'expires'=>time()-3600,'path'=>'/','secure'=>$secure,'httponly'=>true,'samesite'=>'Lax'
    ]);
}
function ig_restore_remembered_login(): void {
    if(!empty($_SESSION['user_id'])||empty($_COOKIE[ig_remember_cookie_name()]))return;
    $raw=(string)$_COOKIE[ig_remember_cookie_name()];
    if(!preg_match('/^([a-f0-9]{18}):([a-f0-9]{64})$/',$raw,$m)){ig_forget_remember_token();return;}
    try{
      $q=db()->prepare('SELECT rt.user_id,rt.token_hash,rt.expires_at,u.status FROM remember_tokens rt JOIN users u ON u.id=rt.user_id WHERE rt.selector=? LIMIT 1');
      $q->execute([$m[1]]);$row=$q->fetch();
      if(!$row||$row['status']!=='active'||strtotime($row['expires_at'])<time()||!hash_equals($row['token_hash'],hash('sha256',$m[2]))){ig_forget_remember_token();return;}
      session_regenerate_id(true);$_SESSION['user_id']=(int)$row['user_id'];
      // Rotate validator after every successful restore.
      $selector=bin2hex(random_bytes(9));$validator=bin2hex(random_bytes(32));$expires=time()+60*60*24*30;
      db()->prepare('DELETE FROM remember_tokens WHERE selector=?')->execute([$m[1]]);
      db()->prepare('INSERT INTO remember_tokens(user_id,selector,token_hash,expires_at) VALUES(?,?,?,FROM_UNIXTIME(?))')->execute([(int)$row['user_id'],$selector,hash('sha256',$validator),$expires]);
      $secure=(!empty($_SERVER['HTTPS'])&&$_SERVER['HTTPS']!=='off');
      setcookie(ig_remember_cookie_name(),$selector.':'.$validator,['expires'=>$expires,'path'=>'/','secure'=>$secure,'httponly'=>true,'samesite'=>'Lax']);
    }catch(Throwable $e){/* Table may not exist until the supplied migration is run. */}
}
function current_user(): ?array {
    if (empty($_SESSION['user_id'])) return null;
    $q = db()->prepare('SELECT id, username, email, full_name, bio, avatar, is_private, email_verified, created_at FROM users WHERE id=? AND status="active"');
    $q->execute([$_SESSION['user_id']]);
    return $q->fetch() ?: null;
}
function is_logged_in(): bool { return !empty($_SESSION['user_id']); }
function require_login(): array {
    $u = current_user();
    if (!$u) { unset($_SESSION['user_id']); redirect('login.php'); }
    return $u;
}
function login_user(int $id, bool $remember = false): void {
    session_regenerate_id(true);
    $_SESSION['user_id'] = $id;
    if($remember) ig_issue_remember_token($id);
}
