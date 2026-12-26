<?php
if (!defined('ABSPATH')) exit;

/* =====================================================================
   WEB APP (PWA): il sito si installa sul telefono come un'app.
   - manifesto:        /?ir_app=manifest
   - service worker:   /?ir_app=sw      (controlla tutto il sito)
   - pagina offline:   /?ir_app=offline
   Si accende/spegne e si personalizza da Impostazioni e guida → Web app.
   ===================================================================== */

function ir_app_on() { $s = ir_settings(); return !empty($s['app_on']); }

/** Indirizzo del manifesto (cambia quando cambia l'icona). Lo stesso su tutte le pagine, /app compresa. */
function ir_app_manifest_url() { return add_query_arg(['ir_app' => 'manifest', 'i' => substr(md5(wp_json_encode(ir_app_icons())), 0, 6)], home_url('/')); }

function ir_app_icons() {
    $s = ir_settings();
    $base = IR_URL . 'assets/app/';
    if (!empty($s['app_icon'])) {
        $gen = get_option('ir_app_icons', []);
        if (is_array($gen) && ($gen['src'] ?? '') === $s['app_icon'] && !empty($gen['512'])) return $gen; // icone già preparate dalla tua immagine
        return ['192' => $s['app_icon'], '512' => $s['app_icon'], 'mask' => $s['app_icon'], 'apple' => $s['app_icon']];
    }
    return ['192' => $base . 'logo-192.png', '512' => $base . 'logo-512.png', 'mask' => $base . 'logo-maskable-512.png', 'apple' => $base . 'logo-apple-180.png'];
}

/**
 * 4.26.197: colore della schermata di apertura. Deve essere identico al fondo dell'icona "maskable",
 * altrimenti all'apertura si vede un riquadro intorno al logo. Le icone del plugin hanno il fondo #070708.
 */
function ir_app_bg() {
    if (empty(ir_settings()['app_icon']) || ir_stile() === 'club') return '#070708';
    return ir_colors()['bg'];
}

/**
 * Dalla tua immagine (anche JPG, anche non quadrata) prepara le icone giuste per telefoni e computer:
 * quadrate, in PNG, nelle misure richieste, più la versione "maskable" con un margine (Android ritaglia gli angoli).
 * Se l'immagine è trasparente resta trasparente; fondo pieno solo per "maskable" e iPhone, che lo richiedono.
 * Il nome dei file cambia a ogni nuova immagine: così i telefoni capiscono che l'icona è cambiata.
 */
function ir_app_make_icons($url) {
    if (!$url || !function_exists('imagecreatefromstring')) return false;
    $up = wp_upload_dir();
    $path = '';
    if (strpos($url, $up['baseurl']) === 0) $path = $up['basedir'] . substr($url, strlen($up['baseurl']));
    else { $id = attachment_url_to_postid($url); if ($id) $path = get_attached_file($id); }
    if (!$path || !is_readable($path)) return false;
    $src = @imagecreatefromstring(file_get_contents($path));
    if (!$src) return false;
    $w = imagesx($src); $h = imagesy($src); $side = min($w, $h);
    $dir = trailingslashit($up['basedir']) . 'infinite-rhythms';
    wp_mkdir_p($dir);
    $tag = substr(md5($url . filemtime($path)), 0, 8);
    $bg = ir_app_bg();
    $rgb = sscanf(ltrim($bg, '#'), '%02x%02x%02x');
    $out = ['src' => $url];
    foreach (['192' => [192, 1], '512' => [512, 1], 'apple' => [180, 1], 'mask' => [512, .78]] as $k => $cfg) {
        list($size, $fill) = $cfg;
        $im = imagecreatetruecolor($size, $size);
        $full = $k === 'mask' || $k === 'apple';
        imagealphablending($im, false);
        imagesavealpha($im, !$full);
        imagefill($im, 0, 0, imagecolorallocatealpha($im, $rgb[0] ?? 7, $rgb[1] ?? 7, $rgb[2] ?? 8, $full ? 0 : 127));
        imagealphablending($im, $full);
        $in = (int) round($size * $fill); $off = (int) round(($size - $in) / 2);
        // ritaglio centrale quadrato dell'immagine
        imagecopyresampled($im, $src, $off, $off, (int) (($w - $side) / 2), (int) (($h - $side) / 2), $in, $in, $side, $side);
        $file = $dir . '/app-icon-' . $k . '-' . $tag . '.png';
        imagepng($im, $file, 6); imagedestroy($im);
        $out[$k] = trailingslashit($up['baseurl']) . 'infinite-rhythms/' . basename($file);
    }
    imagedestroy($src);
    foreach (glob($dir . '/app-icon-*.png') ?: [] as $f) if (strpos($f, '-' . $tag . '.png') === false) @unlink($f); // via le icone vecchie
    update_option('ir_app_icons', $out, false);
    return $out;
}
add_action('update_option_ir_settings', function ($old, $new) {
    $o = is_array($old) ? ($old['app_icon'] ?? '') : ''; $n = is_array($new) ? ($new['app_icon'] ?? '') : '';
    $gen = get_option('ir_app_icons', []);
    if ($n && ($n !== $o || ($gen['src'] ?? '') !== $n)) ir_app_make_icons($n);
    if (!$n) delete_option('ir_app_icons');
}, 10, 2);

/* risposte dell'app (prima di WordPress, velocissime) */
add_action('init', function () {
    if (!isset($_GET['ir_app'])) return;
    $what = sanitize_key($_GET['ir_app']);
    if ($what === 'ver') { nocache_headers(); header('Content-Type: application/json'); echo wp_json_encode(['v' => IR_VER]); exit; }
    if (!ir_app_on() && $what !== 'sw') return;
    $s = ir_settings();
    $c = ir_colors();
    if ($what === 'manifest') {
        $ic = ir_app_icons();
        $home = ir_home_page();
        $m = [
            'name' => $s['app_name'], 'short_name' => $s['app_short'], 'description' => ir_t('app_desc'),
            'lang' => 'it', 'dir' => 'ltr', 'start_url' => $home ? $home['url'] : home_url('/'), 'scope' => home_url('/'), 'id' => home_url('/'),
            'display' => 'standalone', 'orientation' => 'any', 'background_color' => ir_app_bg(), 'theme_color' => (ir_stile() === 'club' ? '#070708' : $c['bg']),
            'categories' => ['music', 'entertainment'],
            'icons' => [
                ['src' => $ic['192'], 'sizes' => '192x192', 'type' => 'image/png', 'purpose' => 'any'],
                ['src' => $ic['512'], 'sizes' => '512x512', 'type' => 'image/png', 'purpose' => 'any'],
                ['src' => $ic['mask'], 'sizes' => '512x512', 'type' => 'image/png', 'purpose' => 'maskable'],
            ],
        ];
        nocache_headers();
        header('Content-Type: application/manifest+json; charset=utf-8');
        echo wp_json_encode($m, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
        exit;
    }
    if ($what === 'sw') {
        nocache_headers();
        header('Content-Type: application/javascript; charset=utf-8');
        header('Service-Worker-Allowed: /');
        if (!ir_app_on()) { // app spenta: il service worker si disinstalla da solo
            echo "self.addEventListener('install',function(){self.skipWaiting()});self.addEventListener('activate',function(){self.registration.unregister();caches.keys().then(function(k){k.forEach(function(n){if(n.indexOf('ir-')===0)caches.delete(n)})})});";
            exit;
        }
        $ver = IR_VER . '-' . (int) get_option('ir_cache_ver', 1);
        $offline = add_query_arg('ir_app', 'offline', home_url('/'));
        $pre = [$offline, IR_URL . 'assets/ir.css?ver=' . IR_VER, IR_URL . 'assets/ir.js?ver=' . IR_VER, ir_app_icons()['192']];
        if (function_exists('ir_fonts_url') && ir_fonts_url()) $pre[] = ir_fonts_url();
        echo "/* Infinite Rhythms – service worker */\n"
            . 'var V=' . wp_json_encode('ir-' . $ver) . ',OFF=' . wp_json_encode($offline) . ',PRE=' . wp_json_encode($pre, JSON_UNESCAPED_SLASHES) . ";\n"
            . "self.addEventListener('install',function(e){self.skipWaiting();e.waitUntil(caches.open(V).then(function(c){return Promise.all(PRE.map(function(u){return c.add(u).catch(function(){})}))}))});\n"
            . "self.addEventListener('activate',function(e){e.waitUntil(caches.keys().then(function(k){return Promise.all(k.filter(function(n){return n.indexOf('ir-')===0&&n!==V}).map(function(n){return caches.delete(n)}))}).then(function(){return self.clients.claim()}))});\n"
            . "self.addEventListener('fetch',function(e){var r=e.request,u=new URL(r.url);\n"
            . " if(r.method!=='GET'||u.origin!==location.origin||/\\/wp-(admin|login|json)|admin-ajax|ir_app=|preview=|customize/.test(u.pathname+u.search))return;\n"
            . " if(r.mode==='navigate'){e.respondWith(fetch(r,{cache:'no-store'}).then(function(res){var cp=res.clone();if(res.ok)caches.open(V).then(function(c){c.put(r,cp)});return res}).catch(function(){return caches.match(r).then(function(m){return m||caches.match(OFF)})}));return;}\n"
            . " if(/\\.(css|js|woff2?|png|jpe?g|webp|svg)$/.test(u.pathname)){e.respondWith(caches.match(r).then(function(m){return m||fetch(r).then(function(res){var cp=res.clone();if(res.ok)caches.open(V).then(function(c){c.put(r,cp)});return res})}));}\n"
            . "});\n";
        exit;
    }
    if ($what === 'offline') {
        header('Content-Type: text/html; charset=utf-8');
        $ic = ir_app_icons();
        echo '<!DOCTYPE html><html lang="it"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>' . esc_html($s['app_name']) . '</title>'
            . '<style>body{margin:0;min-height:100vh;display:grid;place-items:center;background:' . esc_attr($c['bg']) . ';color:#f6f3ff;font-family:system-ui,sans-serif;text-align:center;padding:24px}img{width:140px;height:140px;object-fit:contain}h1{font-size:26px;text-transform:uppercase;letter-spacing:.06em;margin:22px 0 8px}p{color:#b9b2cf;max-width:340px;margin:0 auto 22px;line-height:1.6}button{padding:14px 26px;border:2px solid #ff2a8a;background:#ff2a8a;color:#07050d;font-weight:900;letter-spacing:.14em;text-transform:uppercase;cursor:pointer}</style></head>'
            . '<body><div><img src="' . esc_url($ic['192']) . '" alt=""><h1>' . ir_t('app_off_t') . '</h1><p>' . ir_t('app_off_i') . '</p><button onclick="location.reload()">' . ir_t('app_off_btn') . '</button></div></body></html>';
        exit;
    }
}, 1);

/* nel <head> di ogni pagina del sito */
/* 4.25.15: favicon = logo Infinite Rhythms al posto di quella di WordPress */
add_filter('get_site_icon_url', function ($url) { $ic = ir_app_icons(); return $ic['192']; }, 99);
add_filter('site_icon_meta_tags', '__return_empty_array', 99);
function ir_favicon_tags() {
    $ic = ir_app_icons();
    echo "\n" . '<link rel="icon" type="image/png" sizes="192x192" href="' . esc_url($ic['192']) . '"><link rel="icon" type="image/png" sizes="512x512" href="' . esc_url($ic['512']) . '"><link rel="shortcut icon" href="' . esc_url($ic['192']) . '"><link rel="apple-touch-icon" href="' . esc_url($ic['apple']) . '">' . "\n";
}
add_action('wp_head', 'ir_favicon_tags', 1);
add_action('admin_head', 'ir_favicon_tags', 1);
add_action('login_head', 'ir_favicon_tags', 1);
add_action('wp_head', function () {
    if (!ir_app_on()) return;
    $s = ir_settings(); $c = ir_colors(); $ic = ir_app_icons();
    echo "\n" . '<link rel="manifest" href="' . esc_url(ir_app_manifest_url()) . '">'
        . '<meta name="theme-color" content="' . esc_attr(ir_stile() === 'club' ? '#070708' : $c['bg']) . '">'
        . '<meta name="mobile-web-app-capable" content="yes"><meta name="apple-mobile-web-app-capable" content="yes">'
        . '<meta name="apple-mobile-web-app-status-bar-style" content="black-translucent">'
        . '<meta name="apple-mobile-web-app-title" content="' . esc_attr($s['app_short']) . '">'
        . "\n";
}, 2);


/* =====================================================================
   SEMPRE LA VERSIONE GIUSTA: niente pagine vecchie in memoria
   ===================================================================== */
/* le pagine con Infinite Rhythms non vanno conservate dai sistemi di cache */
add_action('template_redirect', function () {
    if (is_admin()) return;
    $p = get_queried_object();
    $has = is_front_page() || ($p instanceof WP_Post && has_shortcode((string) $p->post_content, 'infinite_rhythms'))
        || ($p instanceof WP_Post && (has_shortcode((string) $p->post_content, 'infinite_rhythms_privacy') || has_shortcode((string) $p->post_content, 'infinite_rhythms_dizionario') || has_shortcode((string) $p->post_content, 'infinite_rhythms_anni') || has_shortcode((string) $p->post_content, 'infinite_rhythms_chisono')));
    if (!$has) return;
    // 4.26.36: per i visitatori le pagine possono stare nella cache del server, al massimo un'ora e mai oltre la mezzanotte
    if (!empty(ir_settings()['cache_ok']) && !is_user_logged_in() && empty($_GET['brano']) && empty($_GET['nc'])) {
        $now = current_time('timestamp'); $midnight = strtotime('tomorrow', $now);
        $ttl = max(60, min(HOUR_IN_SECONDS, $midnight - $now));
        header('Cache-Control: public, max-age=0, s-maxage=' . $ttl);
        header_remove('Pragma');
        return;
    }
    if (!defined('DONOTCACHEPAGE')) define('DONOTCACHEPAGE', true);
    header('Cache-Control: no-cache, must-revalidate, max-age=0');
    header('Pragma: no-cache');
});
/* dopo un aggiornamento del plugin svuota le cache più diffuse */
add_action('admin_init', function () {
    if (get_option('ir_last_ver') === IR_VER) return;
    update_option('ir_last_ver', IR_VER, true);
    if (function_exists('wp_cache_flush')) wp_cache_flush();
    if (function_exists('ir_flush_cache')) ir_flush_cache();
    if (function_exists('wp_cache_clear_cache')) wp_cache_clear_cache();       // WP Super Cache
    if (function_exists('w3tc_flush_all')) w3tc_flush_all();                   // W3 Total Cache
    if (function_exists('rocket_clean_domain')) rocket_clean_domain();         // WP Rocket
    if (class_exists('autoptimizeCache')) autoptimizeCache::clearall();        // Autoptimize
    do_action('litespeed_purge_all');                                          // LiteSpeed
    do_action('sg_cachepress_purge_cache');                                    // SiteGround
    do_action('breeze_clear_all_cache');                                       // Breeze
});

/* Le pagine del sito hanno già tutto il loro stile: il "reset" del tema Hello (pulsanti rosa, testo su una riga,
   margini) non serve e anzi sposta pulsanti e X. Lo togliamo solo dalle pagine di Infinite Rhythms. */
add_action('wp_enqueue_scripts', function () {
    if (is_admin() || !function_exists('ir_seo_context') || !ir_seo_context()) return;
    $s = ir_settings();
    if (empty($s['theme_reset_off'])) return;
    foreach ((array) wp_styles()->queue as $h) {
        if ($h === 'hello-elementor' || $h === 'hello-elementor-reset' || preg_match('~^hello-elementor.*reset~', $h)) wp_dequeue_style($h);
    }
}, 100);
