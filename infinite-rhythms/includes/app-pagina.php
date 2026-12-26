<?php
if (!defined('ABSPATH')) exit;
/* 4.26.250 (Andrea, 26/12/2026) — infiniterhythms.it/app: la pagina da mandare a chi vuole installare la web app.
   - È una pagina a sé, leggera: niente lettore, niente YouTube, niente cookie, quindi niente avviso del consenso.
   - Un link che installa da solo non esiste: Android e computer chiedono conferma, su iPhone si passa da Condividi.
     La pagina riconosce dove si trova e mostra solo quello che serve lì (telefono, iPhone, browser dentro Instagram/TikTok…, app già aperta).
   - "app" è riservato negli indirizzi brevi (brevi.php). Se un giorno esiste una pagina WordPress pubblicata che si chiama "app", vince lei.
   - Testi: Impostazioni → Web app (ap_*). */

function ir_ap_url() { return home_url('/app'); }

add_action('init', function () {
    if (is_admin() || !in_array($_SERVER['REQUEST_METHOD'] ?? 'GET', ['GET', 'HEAD'], true)) return;
    $path = (string) wp_parse_url((string) ($_SERVER['REQUEST_URI'] ?? ''), PHP_URL_PATH);
    $home = untrailingslashit((string) wp_parse_url(home_url('/'), PHP_URL_PATH));
    if ($home !== '' && strpos($path, $home . '/') === 0) $path = substr($path, strlen($home));
    if (!preg_match('~^/app/?$~i', $path)) return; // anche /App: la tastiera del telefono mette la maiuscola
    $pg = get_page_by_path('app');
    if ($pg && $pg->post_status === 'publish') return;
    nocache_headers();
    if (!ir_app_on()) { wp_safe_redirect(home_url('/'), 302); exit; }
    header('Content-Type: text/html; charset=utf-8');
    echo ir_ap_html();
    exit;
}, 20);

function ir_ap_html() {
    $s = ir_settings(); $ic = ir_app_icons(); $t = ir_temi()[ir_tema()]; $f = ir_font_presets()[ir_font_pair()];
    $h = ir_home_page(); $homeUrl = $h ? $h['url'] : home_url('/');
    $url = ir_ap_url(); $bg = ir_app_bg(); $img = IR_URL . 'assets/img/logo-condivisione.jpg?v=' . IR_VER;
    $title = ir_t('ap_og_t'); $desc = ir_t('ap_og_d');
    $step = function ($n, $k, $icon = '') { return '<li><b>' . $n . '</b><span>' . ir_t($k) . '</span>' . $icon . '</li>'; };
    $svg = function ($d) { return '<svg viewBox="0 0 24 24" aria-hidden="true"><path d="' . $d . '" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/></svg>'; };
    $iShare = $svg('M12 15V3M8 6.5 12 3l4 3.5M8 10H6a1 1 0 0 0-1 1v9a1 1 0 0 0 1 1h12a1 1 0 0 0 1-1v-9a1 1 0 0 0-1-1h-2');
    $iAdd = $svg('M6 3h12a3 3 0 0 1 3 3v12a3 3 0 0 1-3 3H6a3 3 0 0 1-3-3V6a3 3 0 0 1 3-3zM12 8v8M8 12h8');
    $iOk = $svg('M5 12.5 10 17.5 19.5 7');
    $iMenu = '<svg viewBox="0 0 24 24" aria-hidden="true"><g fill="currentColor"><circle cx="12" cy="5" r="2"/><circle cx="12" cy="12" r="2"/><circle cx="12" cy="19" r="2"/></g></svg>';
    $js = ['url' => $url, 'msg' => html_entity_decode(ir_t('ap_sh_msg'), ENT_QUOTES, 'UTF-8'), 'copied' => html_entity_decode(ir_t('ap_copied'), ENT_QUOTES, 'UTF-8'), 'msgCopied' => html_entity_decode(ir_t('sh_site_cp'), ENT_QUOTES, 'UTF-8'),
        'wait' => html_entity_decode(ir_t('ap_wait'), ENT_QUOTES, 'UTF-8'), 'inT' => html_entity_decode(ir_t('ap_in_t'), ENT_QUOTES, 'UTF-8'), 'inX' => html_entity_decode(ir_t('ap_in_x'), ENT_QUOTES, 'UTF-8'),
        'home' => html_entity_decode(ir_t('ap_home'), ENT_QUOTES, 'UTF-8'), 'sw' => add_query_arg(['ir_app' => 'sw', 'v' => IR_VER], home_url('/')), 'scope' => wp_parse_url(home_url('/'), PHP_URL_PATH) ?: '/'];
    $fonts = ir_fonts_url();
    ob_start(); ?>
<!DOCTYPE html>
<html lang="it"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1,viewport-fit=cover">
<title><?php echo $title; ?></title>
<meta name="description" content="<?php echo $desc; ?>">
<link rel="canonical" href="<?php echo esc_url($url); ?>">
<meta property="og:type" content="website"><meta property="og:locale" content="it_IT"><meta property="og:site_name" content="<?php echo esc_attr($s['app_name']); ?>">
<meta property="og:title" content="<?php echo $title; ?>"><meta property="og:description" content="<?php echo $desc; ?>"><meta property="og:url" content="<?php echo esc_url($url); ?>">
<meta property="og:image" content="<?php echo esc_url($img); ?>"><meta property="og:image:type" content="image/jpeg"><meta property="og:image:width" content="1200"><meta property="og:image:height" content="630"><meta name="twitter:card" content="summary_large_image">
<link rel="manifest" href="<?php echo esc_url(ir_app_manifest_url()); ?>">
<meta name="theme-color" content="<?php echo esc_attr($bg); ?>"><meta name="mobile-web-app-capable" content="yes"><meta name="apple-mobile-web-app-capable" content="yes"><meta name="apple-mobile-web-app-status-bar-style" content="black-translucent"><meta name="apple-mobile-web-app-title" content="<?php echo esc_attr($s['app_short']); ?>">
<?php ir_favicon_tags(); if ($fonts) echo '<link rel="stylesheet" href="' . esc_url($fonts) . '">'; ?>
<style>
:root{--bg:<?php echo $bg; ?>;--a:<?php echo $t['a']; ?>;--a2:<?php echo $t['a2']; ?>;--ad:<?php echo $t['ad']; ?>;--g1:<?php echo $t['g1']; ?>;--on:<?php echo $t['on']; ?>;--fd:<?php echo $f['display']; ?>;--fb:<?php echo $f['body']; ?>}
*{box-sizing:border-box}[hidden]{display:none!important}
html{background:var(--bg);-webkit-text-size-adjust:100%}
body{margin:0;min-height:100vh;min-height:100dvh;display:flex;flex-direction:column;align-items:center;justify-content:center;padding:max(20px,env(safe-area-inset-top)) 16px max(24px,env(safe-area-inset-bottom));background:var(--bg);color:#f4efe8;font-family:var(--fb);font-size:16px;line-height:1.5;text-align:center}
main{width:100%;max-width:440px}
.logo{display:block;width:min(64vw,270px);height:auto;margin:0 auto 18px}
h1{font-family:var(--fd);font-size:clamp(24px,7vw,32px);line-height:1.18;font-weight:700;margin:0 0 10px;text-wrap:balance}h1 em{font-style:normal;color:var(--a2)}
.sub{margin:0 0 22px;color:#bdb6ad;text-wrap:pretty}
.btn{display:flex;align-items:center;justify-content:center;gap:10px;width:100%;min-height:56px;padding:12px 18px;border:0;border-radius:999px;background:linear-gradient(180deg,var(--g1),var(--a) 55%,var(--ad));color:var(--on);font:700 17px/1.2 var(--fb);text-decoration:none;cursor:pointer;-webkit-tap-highlight-color:transparent}
.btn.line{background:transparent;border:1px solid var(--a);color:var(--a2);min-height:50px;font-size:16px;margin-top:12px}
.btn:active{transform:scale(.985)}.btn:focus-visible,a:focus-visible{outline:2px solid #fff;outline-offset:3px}
.btn svg{width:22px;height:22px;flex:none}
.small{font-size:14px;color:#a39c93;margin:10px 0 0}
.box{text-align:left;border:1px solid #38312b;border-radius:16px;background:#121110;padding:16px;margin:0 0 4px}
.box h2{font-family:var(--fd);font-size:18px;line-height:1.3;margin:0 0 4px}.box p{margin:0 0 12px;color:#bdb6ad;font-size:15px}
.box .btn+.small,.box ol+.small{margin:12px 0 0}
#manual{margin-top:14px;outline:0}#manual>.small{margin-top:14px}
ol{list-style:none;margin:0;padding:0}li{display:grid;grid-template-columns:26px 1fr auto;gap:12px;align-items:center;padding:12px 0;border-top:1px solid #2a2521}ol:first-of-type li:first-child{border-top:0}
li b{color:var(--a2);font-size:20px;text-align:center}li svg{width:34px;height:34px;padding:6px;border-radius:9px;background:#26211d;color:#fff}
.foot{margin:20px 0 0;font-size:15px}.foot a{color:var(--a2);display:inline-block;padding:10px}
.link{user-select:all;-webkit-user-select:all;color:#f4efe8;font-weight:700}
#toast{position:fixed;left:50%;bottom:calc(20px + env(safe-area-inset-bottom));transform:translateX(-50%);width:max-content;max-width:calc(100% - 32px);background:#f4efe8;color:#15110e;padding:12px 18px;border-radius:12px;font-size:15px;font-weight:600}
</style></head><body><main>
<img class="logo" src="<?php echo esc_url(IR_URL . 'assets/img/logo-cassetta.webp?v=' . IR_VER); ?>" width="640" height="522" alt="Infinite Rhythms">
<h1 id="h"><?php echo ir_title('ap_t'); ?></h1><p class="sub" id="sub"><?php echo ir_t('ap_i'); ?></p>

<section id="v-inapp" class="box" hidden><h2 id="inT"></h2><p><?php echo ir_t('ap_in_i'); ?></p>
<a class="btn" data-chrome hidden><?php echo ir_t('ap_chrome'); ?></a>
<ol><?php echo $step(1, 'ap_in_1', $iMenu) . $step(2, 'ap_in_2'); ?></ol>
<button type="button" class="btn line" data-copy><?php echo ir_t('ap_copy'); ?></button>
<p class="small"><?php echo ir_t('ap_link'); ?> <span class="link"><?php echo esc_html(ir_br_label('app')); ?></span></p></section>

<section id="v-ios" class="box" hidden><h2><?php echo ir_t('ap_ios_t'); ?></h2>
<ol><?php echo $step(1, 'ap_ios_1', $iShare) . $step(2, 'ap_ios_2', $iAdd) . $step(3, 'ap_ios_3', $iOk); ?></ol>
<p class="small"><?php echo ir_t('ap_ios_n'); ?></p></section>

<section id="v-go"><button type="button" class="btn" id="go"><?php echo ir_icon('phone'); ?><span><?php echo ir_t('app_btn'); ?></span></button>
<p class="small" id="goN"><?php echo ir_t('ap_note'); ?></p>
<div id="manual" class="box" hidden tabindex="-1"><h2><?php echo ir_t('ap_man_t'); ?></h2>
<div data-os="android"><ol><?php echo $step(1, 'ap_man_1', $iMenu) . $step(2, 'ap_man_2', $iAdd); ?></ol><a class="btn line" data-chrome hidden><?php echo ir_t('ap_chrome'); ?></a></div>
<p data-os="pc" hidden><?php echo ir_t('ap_man_pc'); ?></p>
<p class="small"><?php echo ir_t('ap_man_n'); ?></p></div></section>

<section id="v-done" hidden><h1><?php echo ir_title('ap_done_t'); ?></h1><p class="sub"><?php echo ir_t('app_done'); ?></p></section>
<section id="v-app" hidden><h1><?php echo ir_title('ap_have_t'); ?></h1><p class="sub"><?php echo ir_t('ap_have'); ?></p></section>

<button type="button" class="btn line" id="share"><?php echo ir_icon('share'); ?><span><?php echo ir_t('ap_sh'); ?></span></button>
<p class="foot"><a id="site" href="<?php echo esc_url($homeUrl); ?>"><?php echo ir_t('ap_site'); ?></a></p>
</main><div id="toast" role="status" hidden></div>
<script>(function(){
var C=<?php echo wp_json_encode($js, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP); ?>,U=navigator.userAgent,$=function(i){return document.getElementById(i)};
var ios=/iPhone|iPad|iPod/i.test(U)||(navigator.platform==='MacIntel'&&navigator.maxTouchPoints>1),droid=/Android/i.test(U);
/* solo il modo di apertura: chi arriva da WhatsApp ha un referrer "android-app:" ma è nel browser, non nell'app */
var inside=navigator.standalone===true||(window.matchMedia&&matchMedia('(display-mode: standalone),(display-mode: fullscreen),(display-mode: minimal-ui),(display-mode: window-controls-overlay)').matches);
var names=[[/Instagram/i,'Instagram'],[/musical_ly|TikTok|Bytedance|trill_/i,'TikTok'],[/FBAN|FBAV|FB_IAB|MessengerForiOS/i,'Facebook'],[/Barcelona/i,'Threads'],[/com\.google\.ios\.youtube|YouTube\//i,'YouTube'],[/Snapchat/i,'Snapchat'],[/Pinterest/i,'Pinterest'],[/LinkedInApp/i,'LinkedIn'],[/Twitter/i,'X']];
var host='',web=false;
if(!inside){for(var i=0;i<names.length;i++)if(names[i][0].test(U)){host=names[i][1];break}
 web=!!host||(droid&&/; ?wv\)/.test(U))||(ios&&!/Safari\//.test(U)&&/iPhone|iPad|iPod/i.test(U))}
var deferred=null,waiting=null,done=false,lab=$('go').querySelector('span'),labT=lab.textContent;
function show(v){['v-inapp','v-ios','v-go','v-done','v-app'].forEach(function(x){$(x).hidden=x!==v});if(v==='v-done'||v==='v-app'){$('h').hidden=$('sub').hidden=true;$('site').textContent=C.home}}
function toast(t){var b=$('toast');b.textContent=t;b.hidden=false;clearTimeout(toast.t);toast.t=setTimeout(function(){b.hidden=true},2800)}
function copy(t,ok){function old(){var a=document.createElement('textarea');a.value=t;a.setAttribute('readonly','');a.style.cssText='position:fixed;top:0;opacity:0';document.body.appendChild(a);a.select();a.setSelectionRange(0,t.length);var r=false;try{r=document.execCommand('copy')}catch(e){}a.remove();if(r)toast(ok)}
 if(navigator.clipboard&&navigator.clipboard.writeText)navigator.clipboard.writeText(t).then(function(){toast(ok)},old);else old()}
if(inside)show('v-app');
else if(web){$('inT').textContent=host?C.inT.replace('{app}',host):C.inX;show('v-inapp')}
else if(ios)show('v-ios');
else show('v-go');
if(droid){var u=C.url.replace(/^https?:\/\//,'');[].forEach.call(document.querySelectorAll('[data-chrome]'),function(a){a.href='intent://'+u+'#Intent;scheme=https;package=com.android.chrome;S.browser_fallback_url='+encodeURIComponent(C.url)+';end';a.hidden=false})}
else{document.querySelector('[data-os=android]').hidden=true;document.querySelector('[data-os=pc]').hidden=false}
function manual(){lab.textContent=labT;$('goN').hidden=true;var m=$('manual');m.hidden=false;m.scrollIntoView({block:'nearest',behavior:'smooth'});m.focus({preventScroll:true})}
function ask(){lab.textContent=labT;var d=deferred;deferred=null;try{d.prompt()}catch(e){manual()}}
window.addEventListener('beforeinstallprompt',function(e){e.preventDefault();deferred=e;if(waiting){clearTimeout(waiting);waiting=null;ask()}});
window.addEventListener('appinstalled',function(){done=true;show('v-done')});
$('go').addEventListener('click',function(){if(waiting||done)return;if(deferred){ask();return}
 if(!('onbeforeinstallprompt' in window)||!$('manual').hidden){manual();return}
 lab.textContent=C.wait;waiting=setTimeout(function(){waiting=null;manual()},2500)});
document.querySelector('[data-copy]').addEventListener('click',function(){copy(C.url,C.copied)});
$('share').addEventListener('click',function(){var t=C.msg+' '+C.url;
 if(navigator.share){copy(t,C.msgCopied);navigator.share({title:document.title,text:C.msg,url:C.url}).catch(function(){})}
 else if(web)copy(t,C.msgCopied);else window.open('https://wa.me/?text='+encodeURIComponent(t),'_blank','noopener')});
if('serviceWorker' in navigator)window.addEventListener('load',function(){navigator.serviceWorker.register(C.sw,{scope:C.scope}).catch(function(){})});
})();</script></body></html>
<?php
    return ltrim((string) ob_get_clean());
}
