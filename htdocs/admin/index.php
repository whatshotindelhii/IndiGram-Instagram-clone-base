<?php
declare(strict_types=1);
require_once __DIR__.'/../app/bootstrap.php';
$u=require_login();
$q=db()->prepare('SELECT role FROM admin_users WHERE user_id=?');
$q->execute([$u['id']]);
$role=(string)($q->fetchColumn()?:'');
if(!in_array($role,['super_admin','admin'],true)){http_response_code(403);exit('Admin access required.');}

$counts=[];
foreach([
 'users'=>"SELECT COUNT(*) FROM users",
 'pending'=>"SELECT COUNT(*) FROM users WHERE status='pending'",
 'active'=>"SELECT COUNT(*) FROM users WHERE status='active'",
 'suspended'=>"SELECT COUNT(*) FROM users WHERE status='suspended'",
 'unverified'=>"SELECT COUNT(*) FROM users WHERE email_verified=0",
 'otp_pending'=>"SELECT COUNT(*) FROM user_otps WHERE verified_at IS NULL AND expires_at>=NOW()"
] as $key=>$sql){try{$counts[$key]=(int)db()->query($sql)->fetchColumn();}catch(Throwable $e){$counts[$key]=0;}}
$recent=db()->query('SELECT id,full_name,username,email,status,email_verified,created_at FROM users ORDER BY id DESC LIMIT 8')->fetchAll();
page_start('Admin dashboard');?>
<style>
/* Critical admin dashboard styles are inline to survive stale/missing external CSS. */
.ig-admin-dashboard{display:block!important;width:100%!important;max-width:1180px!important;margin:0 auto!important;padding:18px 22px 40px!important;color:#f3f5f9!important}
.ig-admin-dashboard *{box-sizing:border-box}
.ig-admin-hero{display:flex!important;align-items:center!important;justify-content:space-between!important;gap:22px!important;padding:26px 28px!important;margin:0 0 20px!important;border:1px solid #293241!important;border-radius:18px!important;background:linear-gradient(135deg,#171e2b,#111722 72%)!important}
.ig-admin-eyebrow{display:block!important;font-size:10px!important;letter-spacing:1.8px!important;font-weight:800!important;color:#a99aff!important}
.ig-admin-hero h1{font-size:32px!important;line-height:1.15!important;margin:8px 0 7px!important;color:#fff!important}
.ig-admin-hero p{margin:0!important;max-width:620px!important;color:#aab4c3!important;font-size:13px!important;line-height:1.6!important}
.ig-admin-owner{display:flex!important;align-items:center!important;gap:10px!important;padding:10px 14px!important;border:1px solid #354052!important;border-radius:12px!important;background:#0e141e!important;white-space:nowrap!important}
.ig-admin-owner-dot{width:9px!important;height:9px!important;border-radius:50%!important;background:#50d6a0!important;flex:none!important}
.ig-admin-owner b,.ig-admin-owner small{display:block!important}.ig-admin-owner b{font-size:12px!important}.ig-admin-owner small{margin-top:3px!important;color:#98a4b5!important;font-size:10px!important}
.ig-admin-metrics{display:grid!important;grid-template-columns:repeat(3,minmax(0,1fr))!important;gap:13px!important;margin:0 0 22px!important}
.ig-admin-metric{min-width:0!important;padding:17px 18px!important;border:1px solid #2a3341!important;border-radius:14px!important;background:#141b26!important;display:grid!important;grid-template-columns:1fr auto!important;gap:5px 10px!important;align-items:center!important}
.ig-admin-metric>span{font-size:12px!important;color:#b6c0cf!important;font-weight:650!important}.ig-admin-metric strong{grid-column:2!important;grid-row:1/3!important;font-size:30px!important;line-height:1!important;color:#fff!important}
.ig-admin-metric small{font-size:10px!important;color:#8996a8!important}.ig-admin-metric.is-warning strong{color:#ffd38a!important}.ig-admin-metric.is-success strong{color:#83e0b5!important}.ig-admin-metric.is-danger strong{color:#ff9eaa!important}.ig-admin-metric.is-info strong{color:#9dc9ff!important}
.ig-admin-section{display:block!important;padding:20px!important;margin:0 0 18px!important;border:1px solid #2a3341!important;border-radius:16px!important;background:#121923!important}
.ig-admin-section-head{display:flex!important;align-items:center!important;justify-content:space-between!important;gap:14px!important;margin:0 0 15px!important}
.ig-admin-section-head h2{font-size:17px!important;margin:0 0 4px!important;color:#f6f7fa!important}.ig-admin-section-head p{font-size:11px!important;color:#929eae!important;margin:0!important}
.ig-admin-section-head>a{font-size:12px!important;color:#a9b5ff!important;text-decoration:none!important}
.ig-admin-tools{display:grid!important;grid-template-columns:repeat(2,minmax(0,1fr))!important;gap:10px!important}
.ig-admin-tool{display:flex!important;align-items:center!important;gap:12px!important;min-width:0!important;padding:14px!important;border:1px solid #303a49!important;border-radius:12px!important;background:#171f2b!important;color:#f3f5f8!important;text-decoration:none!important}
.ig-admin-tool-icon{width:39px!important;height:39px!important;flex:0 0 39px!important;display:grid!important;place-items:center!important;border-radius:11px!important;background:#2a3150!important;color:#c7caff!important;font-size:20px!important}
.ig-admin-tool>span:nth-child(2){min-width:0!important;flex:1!important}.ig-admin-tool b,.ig-admin-tool small{display:block!important}.ig-admin-tool b{font-size:12px!important}.ig-admin-tool small{margin-top:4px!important;color:#98a4b5!important;font-size:10px!important;line-height:1.4!important}.ig-admin-tool i{font-style:normal!important;color:#9caaff!important;font-size:18px!important}
.ig-admin-table-wrap{width:100%!important;overflow:auto!important;border:1px solid #2d3745!important;border-radius:11px!important}
.ig-admin-table{width:100%!important;min-width:760px!important;border-collapse:collapse!important;font-size:11px!important}
.ig-admin-table th{padding:12px 13px!important;background:#1a2330!important;color:#aeb9c9!important;text-align:left!important;font-size:10px!important;white-space:nowrap!important}
.ig-admin-table td{padding:12px 13px!important;border-top:1px solid #293341!important;color:#dbe0e8!important;vertical-align:middle!important}
.ig-admin-table td b,.ig-admin-table td small{display:block!important}.ig-admin-table td b{font-size:11px!important;color:#f5f6f8!important}.ig-admin-table td small{margin-top:4px!important;color:#8f9bad!important;font-size:10px!important}
.ig-admin-pill{display:inline-flex!important;padding:4px 8px!important;border-radius:30px!important;background:#303846!important;color:#d9e0eb!important;font-size:9px!important;font-weight:750!important;white-space:nowrap!important}
.ig-admin-pill.pending,.ig-admin-pill.unverified{background:#48391f!important;color:#ffd58a!important}.ig-admin-pill.active,.ig-admin-pill.verified{background:#183c31!important;color:#8ce0b9!important}.ig-admin-pill.suspended{background:#48272e!important;color:#ffabb4!important}
.ig-admin-view{color:#aab6ff!important;text-decoration:none!important;font-weight:700!important}.ig-admin-footnote{font-size:10px!important;color:#8491a3!important;margin:8px 4px!important}
@media(max-width:900px){.ig-admin-metrics{grid-template-columns:repeat(2,minmax(0,1fr))!important}}
@media(max-width:700px){.ig-admin-dashboard{padding:12px 10px 28px!important}.ig-admin-hero{align-items:flex-start!important;flex-direction:column!important;padding:18px!important}.ig-admin-owner{align-self:stretch!important}.ig-admin-tools{grid-template-columns:1fr!important}.ig-admin-section{padding:14px!important}.ig-admin-section-head{align-items:flex-start!important;flex-direction:column!important}}
@media(max-width:390px){.ig-admin-metrics{grid-template-columns:1fr 1fr!important}.ig-admin-metric{grid-template-columns:1fr!important}.ig-admin-metric strong{grid-column:1!important;grid-row:auto!important;font-size:24px!important}}
</style>

<section class="ig-admin-dashboard">
 <header class="ig-admin-hero">
  <div><span class="ig-admin-eyebrow">INDIGRAM · OWNER CONSOLE</span><h1>Admin dashboard</h1><p>Manage members, approvals, verification, moderation and email delivery from one place.</p></div>
  <div class="ig-admin-owner"><span class="ig-admin-owner-dot"></span><span><b><?=e($u['full_name']??$u['username']??'Admin')?></b><small><?=e(ucwords(str_replace('_',' ',$role)))?></small></span></div>
 </header>
 <div class="ig-admin-metrics">
  <article class="ig-admin-metric"><span>Total users</span><strong><?=$counts['users']?></strong><small>All registered accounts</small></article>
  <article class="ig-admin-metric is-warning"><span>Pending approval</span><strong><?=$counts['pending']?></strong><small>Needs owner review</small></article>
  <article class="ig-admin-metric is-success"><span>Active users</span><strong><?=$counts['active']?></strong><small>Can access IndiGram</small></article>
  <article class="ig-admin-metric is-danger"><span>Suspended</span><strong><?=$counts['suspended']?></strong><small>Access currently disabled</small></article>
  <article class="ig-admin-metric is-info"><span>Email unverified</span><strong><?=$counts['unverified']?></strong><small>Owner can review manually</small></article>
  <article class="ig-admin-metric"><span>Live OTPs</span><strong><?=$counts['otp_pending']?></strong><small>Unexpired verification codes</small></article>
 </div>
 <section class="ig-admin-section">
  <div class="ig-admin-section-head"><div><h2>Management centre</h2><p>Open a tool to manage the related workflow.</p></div></div>
  <div class="ig-admin-tools">
   <a class="ig-admin-tool" href="moderation.php"><span class="ig-admin-tool-icon">⚑</span><span><b>Moderation queue</b><small>Review reports and content issues</small></span><i>→</i></a>
   <a class="ig-admin-tool" href="verification.php"><span class="ig-admin-tool-icon">✓</span><span><b>Verification applications</b><small>Review creator and account requests</small></span><i>→</i></a>
   <a class="ig-admin-tool" href="users.php"><span class="ig-admin-tool-icon">♙</span><span><b>Manage users</b><small>Approve, verify, resend OTP or suspend</small></span><i>→</i></a>
   <a class="ig-admin-tool" href="mail-settings.php"><span class="ig-admin-tool-icon">✉</span><span><b>Email / OTP settings</b><small>Configure Gmail SMTP and send a test</small></span><i>→</i></a>
  </div>
 </section>
 <section class="ig-admin-section ig-admin-recent">
  <div class="ig-admin-section-head"><div><h2>Recently registered</h2><p>Latest member accounts and their current verification status.</p></div><a href="users.php">View all users <span>→</span></a></div>
  <div class="ig-admin-table-wrap"><table class="ig-admin-table"><thead><tr><th>Member</th><th>Email</th><th>Account status</th><th>Email</th><th>Joined</th><th></th></tr></thead><tbody>
  <?php foreach($recent as $row):?><tr>
   <td><b><?=e($row['full_name'])?></b><small>@<?=e($row['username'])?> · #<?=$row['id']?></small></td>
   <td class="ig-admin-email"><?=e($row['email'])?></td>
   <td><span class="ig-admin-pill <?=e($row['status'])?>"><?=e(ucfirst($row['status']))?></span></td>
   <td><span class="ig-admin-pill <?=$row['email_verified']?'verified':'unverified'?>"><?=$row['email_verified']?'Verified':'Unverified'?></span></td>
   <td><?=e(date('d M Y',strtotime($row['created_at'])))?></td>
   <td><a class="ig-admin-view" href="users.php?q=<?=rawurlencode((string)$row['username'])?>">Manage</a></td>
  </tr><?php endforeach;?>
  <?php if(!$recent):?><tr><td colspan="6" class="ig-admin-empty">No registered users yet.</td></tr><?php endif;?>
  </tbody></table></div>
 </section>
 <p class="ig-admin-footnote">Security tip: never share Gmail App Passwords. Use Email / OTP settings to update credentials and test delivery.</p>
</section>
<?php page_end();?>