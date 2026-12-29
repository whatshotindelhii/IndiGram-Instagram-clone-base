<?php
declare(strict_types=1);
function e(?string $v): string { return htmlspecialchars($v ?? '', ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); }
function redirect(string $path): never {
    $base = rtrim((require __DIR__ . '/../config/app.php')['base_url'] ?? '', '/');
    header('Location: ' . ($base ? $base . '/' . ltrim($path, '/') : $path));
    exit;
}
function csrf_token(): string {
    if (empty($_SESSION['_csrf'])) $_SESSION['_csrf'] = bin2hex(random_bytes(32));
    return $_SESSION['_csrf'];
}
function csrf_field(): string { return '<input type="hidden" name="_csrf" value="' . e(csrf_token()) . '">'; }
function verify_csrf(): void {
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $token = $_POST['_csrf'] ?? '';
        if (!is_string($token) || !hash_equals($_SESSION['_csrf'] ?? '', $token)) {
            http_response_code(419); exit('Security token expired. Please go back and try again.');
        }
    }
}
function flash(string $key, ?string $value = null): ?string {
    if ($value !== null) { $_SESSION['_flash'][$key] = $value; return null; }
    $v = $_SESSION['_flash'][$key] ?? null; unset($_SESSION['_flash'][$key]); return $v;
}
function page_start(string $title): void {
    $app = require __DIR__ . '/../config/app.php';
    $logged = function_exists('is_logged_in') && is_logged_in();
    $rootPath = str_contains($_SERVER['SCRIPT_NAME'] ?? '', '/admin/') ? '../' : '';
    echo '<!doctype html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">';
    echo '<meta name="theme-color" content="#090b10"><link rel="manifest" href="' . $rootPath . 'manifest.webmanifest"><meta name="apple-mobile-web-app-capable" content="yes"><meta name="apple-mobile-web-app-status-bar-style" content="black-translucent"><title>' . e($title) . ' · ' . e($app['name']) . '</title>';
    echo '<link rel="stylesheet" href="' . $rootPath . 'assets/css/app.css"><link rel="stylesheet" href="' . $rootPath . 'assets/css/phase2.css"><link rel="stylesheet" href="' . $rootPath . 'assets/css/phase3.css"><link rel="stylesheet" href="' . $rootPath . 'assets/css/ig-instagram.css"><link rel="stylesheet" href="' . $rootPath . 'assets/css/phase3-final.css"><link rel="stylesheet" href="' . $rootPath . 'assets/css/phase4.css"><link rel="stylesheet" href="' . $rootPath . 'assets/css/phase5-explore.css"><link rel="stylesheet" href="' . $rootPath . 'assets/css/phase6-dashboard.css"><link rel="stylesheet" href="' . $rootPath . 'assets/css/phase7a-admin.css"><link rel="stylesheet" href="' . $rootPath . 'assets/css/complete-ui-audit-fix.css"><link rel="stylesheet" href="' . $rootPath . 'assets/css/phase9-stories-cine.css"><link rel="stylesheet" href="' . $rootPath . 'assets/css/phase10-messaging.css"><link rel="stylesheet" href="' . $rootPath . 'assets/css/phase11-more-menu.css"><link rel="stylesheet" href="' . $rootPath . 'assets/css/phase12-ui-stability.css"><link rel="stylesheet" href="' . $rootPath . 'assets/css/owner-console.css"></head>';
    echo '<style>
.ig-install-toast{position:fixed;right:18px;bottom:24px;z-index:9999;width:min(360px,calc(100vw - 36px));display:flex;align-items:center;gap:12px;padding:14px 15px;border:1px solid #46547a;border-radius:16px;background:linear-gradient(145deg,#1d2740,#111722);color:#f7f8fc;box-shadow:0 12px 38px #0009;font:13px/1.4 system-ui;cursor:pointer;text-align:left;animation:igInstallIn .25s ease-out}
.ig-install-toast[hidden]{display:none!important}
.ig-install-toast .ig-install-icon{width:42px;height:42px;flex:0 0 42px;border-radius:12px;display:grid;place-items:center;background:#5368e8;color:#fff;font-size:23px}
.ig-install-toast .ig-install-copy{min-width:0;flex:1}
.ig-install-toast b{display:block;font-size:13px;margin-bottom:3px;color:#fff}
.ig-install-toast small{display:block;font-size:11px;color:#c0c9dc}
.ig-install-toast .ig-install-arrow{font-size:20px;color:#aebaff}
.ig-install-dismiss{position:absolute;right:7px;top:4px;width:24px;height:24px;border:0;background:transparent;color:#aeb7c8;font-size:18px;cursor:pointer}
@keyframes igInstallIn{from{opacity:0;transform:translateY(12px)}to{opacity:1;transform:translateY(0)}}
@media(max-width:700px){.ig-install-toast{right:12px;bottom:84px;width:min(350px,calc(100vw - 24px))}}
.ig-remember-row{display:flex!important;align-items:center!important;gap:9px!important;margin:2px 0 12px!important;font-size:12px!important;color:#aeb6c4!important}.ig-remember-row input{width:16px!important;height:16px!important;accent-color:#6476ff}.ig-remember-row span{display:inline!important}
@media(max-width:700px){.ig-install-cta{right:12px;bottom:86px;padding:10px 13px}.ig-install-note{bottom:138px}}
</style>';
echo '<body class="' . ($logged ? 'ig-logged' : 'ig-public') . '">';
    if ($logged) {
        $cur = basename($_SERVER['SCRIPT_NAME'] ?? '');
        echo '<aside class="ig-sidebar"><a class="ig-logo" href="feed.php">IndiGram</a><nav class="ig-side-nav">';
        $items = [
            ['feed.php','⌂','Home'],['search.php','⌕','Search'],['explore.php','▦','Explore'],
            ['cine.php','▷','Cine'],['messages.php','➤','Messages'],['notifications.php','♡','Notifications'],
            ['create.php','＋','Create'],['profile.php','◉','Profile']
        ];
        foreach ($items as [$url,$ico,$label]) {
            $active = $cur === $url ? ' is-active' : '';
            echo '<a class="ig-side-item' . $active . '" href="' . e($url) . '"><span class="ig-side-icon">' . $ico . '</span><span>' . e($label) . '</span></a>';
        }
        echo '</nav><button type="button" class="ig-side-item ig-side-more" data-ig-menu-open><span class="ig-side-icon">☰</span><span>More</span></button></aside>';
        echo '<header class="ig-mobile-top"><a class="ig-logo" href="feed.php">IndiGram</a><div><a href="create.php" aria-label="Create">＋</a><a href="notifications.php" aria-label="Notifications">♡</a><a href="messages.php" aria-label="Messages">➤</a><button type="button" class="ig-mobile-menu-trigger" data-ig-menu-open aria-label="Open menu" aria-haspopup="dialog" aria-expanded="false">☰</button></div></header>';
        echo '<div class="ig-menu-backdrop" data-ig-menu-close></div><aside class="ig-more-drawer" id="igMoreDrawer" role="dialog" aria-modal="true" aria-label="More menu" aria-hidden="true"><div class="ig-drawer-head"><strong>More</strong><button type="button" data-ig-menu-close aria-label="Close menu">×</button></div><nav class="ig-drawer-links">';
        $moreItems = [
            ['settings.php','⚙','Settings and privacy'],
            ['analytics.php','▥','Your activity'],
            ['archive.php','◷','Archive'],
            ['saved.php','▣','Saved'],
            ['drafts.php','▤','Drafts'],
            ['follow-requests.php','♙','Follow requests'],
            ['verification-request.php','✓','Get verified'],
            ['about-account.php','ⓘ','About this account']
        ];
        foreach ($moreItems as [$url,$ico,$label]) echo '<a href="' . e($url) . '"><span>' . $ico . '</span>' . e($label) . '</a>';
        echo '</nav><div class="ig-drawer-bottom"><a href="report.php">Help and support</a><a class="ig-drawer-logout" href="logout.php">Log out</a></div></aside>';
        echo '<script>(function(){const drawer=document.getElementById("igMoreDrawer"),back=document.querySelector(".ig-menu-backdrop"),opens=document.querySelectorAll("[data-ig-menu-open]");if(!drawer||!back)return;function openMenu(){drawer.classList.add("is-open");back.classList.add("is-open");drawer.setAttribute("aria-hidden","false");opens.forEach(b=>b.setAttribute("aria-expanded","true"));document.body.classList.add("ig-menu-open");}function closeMenu(){drawer.classList.remove("is-open");back.classList.remove("is-open");drawer.setAttribute("aria-hidden","true");opens.forEach(b=>b.setAttribute("aria-expanded","false"));document.body.classList.remove("ig-menu-open");}opens.forEach(b=>b.addEventListener("click",openMenu));document.querySelectorAll("[data-ig-menu-close]").forEach(b=>b.addEventListener("click",closeMenu));document.addEventListener("keydown",e=>{if(e.key==="Escape")closeMenu();});})();</script>';
        echo '<div class="ig-content-shell"><main class="wrap ig-main">';
    } else {
        echo '<header class="top"><a class="brand" href="index.php">IndiGram</a><span>INDIAN CONNECT</span><nav><a href="login.php">Login</a> <a href="register.php">Join</a></nav></header><main class="wrap ig-main">';
    }
    if ($m = flash('success')) echo '<div class="notice success">' . e($m) . '</div>';
    if ($m = flash('error')) echo '<div class="notice error">' . e($m) . '</div>';
}
function page_end(): void {
    if (function_exists('is_logged_in') && is_logged_in()) {
        echo '</main><footer>© ' . date('Y') . ' IndiGram · Indian Connect</footer></div>';
        echo '<nav class="ig-mobile-bottom">';
        foreach ([['feed.php','⌂','Home'],['cine.php','▷','Cine'],['messages.php','➤','Messages'],['search.php','⌕','Search'],['profile.php','◉','Profile']] as [$url,$ico,$label]) {
            $active = basename($_SERVER['SCRIPT_NAME'] ?? '') === $url ? ' class="is-active" aria-current="page"' : '';
            echo '<a' . $active . ' href="' . e($url) . '"><span>' . $ico . '</span><small>' . e($label) . '</small></a>';
        }
        echo '</nav>';
    } else {
        echo '</main><footer>© ' . date('Y') . ' IndiGram · Indian Connect</footer>';
    }
    echo '<div class="ig-install-toast" id="igInstallToast" role="button" tabindex="0" aria-label="Install IndiGram" hidden><span class="ig-install-icon">⇩</span><span class="ig-install-copy"><b>Install IndiGram</b><small>Tap here to add the app to your device.</small></span><span class="ig-install-arrow">›</span><button type="button" class="ig-install-dismiss" id="igInstallDismiss" aria-label="Dismiss">×</button></div>';
    echo '<script>(function(){let installPrompt=null;const toast=document.getElementById("igInstallToast"),dismiss=document.getElementById("igInstallDismiss");if(!toast)return;const standalone=window.matchMedia("(display-mode: standalone)").matches||window.navigator.standalone===true;if(standalone){toast.hidden=true;return;}function hide(){toast.hidden=true;}async function install(){if(!installPrompt)return;const prompt=installPrompt;installPrompt=null;try{await prompt.prompt();const result=await prompt.userChoice;if(result&&result.outcome==="accepted")hide();}catch(e){/* browser may expire the prompt; wait for a fresh install event */}}window.addEventListener("beforeinstallprompt",function(e){e.preventDefault();installPrompt=e;toast.hidden=false;});window.addEventListener("appinstalled",hide);toast.addEventListener("click",function(e){if(e.target===dismiss)return;install();});toast.addEventListener("keydown",function(e){if(e.key==="Enter"||e.key===" "){e.preventDefault();install();}});dismiss?.addEventListener("click",function(e){e.stopPropagation();hide();});})();</script>';
        echo '<script>if("serviceWorker" in navigator && location.protocol === "https:"){window.addEventListener("load",function(){navigator.serviceWorker.register("/sw.js",{scope:"/"}).catch(function(){});});}</script>';
}
function rate_limit(string $key, int $max, int $seconds): bool {
    $now = time(); $_SESSION['_limits'] ??= [];
    $entry = $_SESSION['_limits'][$key] ?? ['start'=>$now,'count'=>0];
    if ($now - $entry['start'] > $seconds) $entry = ['start'=>$now,'count'=>0];
    $entry['count']++;
    $_SESSION['_limits'][$key] = $entry;
    return $entry['count'] <= $max;
}
function app_url(string $path = ''): string {
    $base = rtrim((require __DIR__ . '/../config/app.php')['base_url'] ?? '', '/');
    return $base . '/' . ltrim($path, '/');
}

function ig_user_badge(int $userId): string {
    if ($userId < 1) return '';
    static $cache = [];
    if (!array_key_exists($userId, $cache)) {
        try {
            $q = db()->prepare('SELECT badge_type FROM user_verification_badges WHERE user_id=? LIMIT 1');
            $q->execute([$userId]);
            $type = (string)($q->fetchColumn() ?: '');
            $cache[$userId] = in_array($type, ['individual','creator','professional'], true) ? $type : '';
        } catch (Throwable $e) { $cache[$userId] = ''; }
    }
    $type = $cache[$userId];
    if ($type === '') return '';
    $colors = ['individual'=>'#2589ff','creator'=>'#16a765','professional'=>'#ef9b20'];
    $labels = ['individual'=>'Verified individual','creator'=>'Verified creator','professional'=>'Verified professional'];
    $color = $colors[$type];
    return '<span class="ig-user-badge ig-badge-'.$type.'" title="'.$labels[$type].'" aria-label="'.$labels[$type].'" style="display:inline-flex!important;vertical-align:middle!important;align-items:center!important;justify-content:center!important;width:19px!important;height:19px!important;min-width:19px!important;margin:0 3px!important;color:'.$color.'!important;line-height:1!important;flex:0 0 19px!important"><svg viewBox="0 0 24 24" width="19" height="19" style="display:block!important;width:19px!important;height:19px!important;max-width:19px!important;max-height:19px!important" aria-hidden="true"><path d="M12 1.8 14.7 4l3.5-.1 1.2 3.3 2.8 2.1-1.1 3.4 1.1 3.4-2.8 2.1-1.2 3.3-3.5-.1L12 23l-2.7-2.2-3.5.1-1.2-3.3-2.8-2.1 1.1-3.4-1.1-3.4 2.8-2.1 1.2-3.3 3.5.1z" fill="currentColor"/><path d="m7.6 12.2 2.8 2.8 6-6" fill="none" stroke="#fff" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/></svg></span>';
}
