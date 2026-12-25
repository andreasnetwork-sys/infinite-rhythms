<?php
if (!defined('ABSPATH')) exit;

function ir_icon($n) {
    $s = function ($d) { return '<svg viewBox="0 0 24 24" aria-hidden="true">' . $d . '</svg>'; };
    $l = function ($d) use ($s) { return $s('<path d="' . $d . '" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/>'); };
    switch ($n) {
        case 'chat': return $l('M21 12a8 8 0 0 1-11.6 7.1L4 20.5l1.4-4.9A8 8 0 1 1 21 12zM8.5 10.5h7M8.5 14h4.5'); // 4.26.143: commenti
        case 'full': return $l('M4 9V4h5M20 9V4h-5M4 15v5h5M20 15v5h-5'); // 4.26.109: schermo intero
        case 'play': return $s('<path d="M7 4.5v15l13-7.5z" fill="currentColor"/>');
        case 'search': return $l('M10.5 17a6.5 6.5 0 1 0 0-13 6.5 6.5 0 0 0 0 13zM15.5 15.5 20 20');
        case 'pause': return $s('<path d="M6 4h4.5v16H6zM13.5 4H18v16h-4.5z" fill="currentColor"/>');
        case 'prev': return $s('<path d="M5 4h2.5v16H5zM20 4.5v15L9 12z" fill="currentColor"/>');
        case 'next': return $s('<path d="M16.5 4H19v16h-2.5zM4 4.5v15L15 12z" fill="currentColor"/>');
        case 'star': return $s('<path d="M12 2.5l2.9 6.1 6.6.8-4.9 4.6 1.3 6.6L12 17.3l-5.9 3.3 1.3-6.6-4.9-4.6 6.6-.8z" fill="currentColor"/>');
        case 'yt': return $s('<path d="M21.6 7.2a2.5 2.5 0 0 0-1.8-1.8C18.2 5 12 5 12 5s-6.2 0-7.8.4A2.5 2.5 0 0 0 2.4 7.2 26 26 0 0 0 2 12a26 26 0 0 0 .4 4.8 2.5 2.5 0 0 0 1.8 1.8C5.8 19 12 19 12 19s6.2 0 7.8-.4a2.5 2.5 0 0 0 1.8-1.8A26 26 0 0 0 22 12a26 26 0 0 0-.4-4.8zM10 15V9l5.2 3z" fill="currentColor"/>');
        case 'shuffle': return $l('M16 3h5v5M4 20 21 3M21 16v5h-5M15 15l6 6M4 4l5 5');
        case 'close': return $l('M6 6l12 12M18 6 6 18');
        case 'left': return $l('M15 5l-7 7 7 7');
        case 'right': return $l('M9 5l7 7-7 7');
        case 'up': return $l('M12 19V5M6 11l6-6 6 6');
        case 'heart': return $l('M12 20s-7-4.5-9.3-9A5 5 0 0 1 12 6a5 5 0 0 1 9.3 5c-2.3 4.5-9.3 9-9.3 9z');
        case 'sound': return $l('M4 9v6h4l5 4V5L8 9zM16.5 8.5a5 5 0 0 1 0 7M19 6a8.5 8.5 0 0 1 0 12');
        case 'stop': return $s('<rect x="5" y="5" width="14" height="14" fill="currentColor"/>');
        case 'minus': return $l('M5 12h14');
        case 'expand': return $l('M15 3h6v6M9 21H3v-6M21 3l-7 7M3 21l7-7');
        case 'mini': return $l('M5 19h14M8 15l4 4 4-4M12 5v14');
        case 'spotify': return '<svg viewBox="0 0 24 24" aria-hidden="true" focusable="false"><circle cx="12" cy="12" r="10" fill="currentColor"/><path d="M7 9.6c3.5-1 7.2-.7 10.2 1M7.6 12.6c2.9-.8 5.9-.5 8.4.9M8.2 15.4c2.3-.6 4.6-.4 6.5.7" fill="none" stroke="#07050d" stroke-width="1.6" stroke-linecap="round"/></svg>';
        case 'car': return $l('M5 16v3M19 16v3M3 16h18v-4l-2-5H5l-2 5zM3 12h18M7 14h.01M17 14h.01');
        case 'share': return $l('M18 8a3 3 0 1 0-2.8-4M6 15a3 3 0 1 0 0-6 3 3 0 0 0 0 6zM18 22a3 3 0 1 0 0-6 3 3 0 0 0 0 6zM8.6 13.5l6.8 4M15.4 6.5l-6.8 4');
        case 'phone': return $l('M7 2h10a2 2 0 0 1 2 2v16a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V4a2 2 0 0 1 2-2zM11 18h2M12 7v7M9 11l3 3 3-3');
        case 'radio': return $l('M4 9h16v11H4zM8 9l9-5M8 15h.01M14 13h4M14 17h4');
        case 'game': return $l('M6 11h4M8 9v4M15 12h.01M18 10h.01M17.3 5H6.7a4 4 0 0 0-4 3.6l-.7 6.2A2.7 2.7 0 0 0 4.7 18c.8 0 1.6-.4 2.1-1l1.6-2h7.2l1.6 2c.5.6 1.3 1 2.1 1a2.7 2.7 0 0 0 2.7-3.2l-.7-6.2A4 4 0 0 0 17.3 5z');
        case 'tape': return $l('M3 6h18v12H3zM8.5 12.5a1.5 1.5 0 1 0 0-.01M15.5 12.5a1.5 1.5 0 1 0 0-.01M8.5 11h7M7 18l1.5-3h7L17 18');
        case 'book': return $l('M4 5a2 2 0 0 1 2-2h13v15H6a2 2 0 0 0-2 2zM4 20a2 2 0 0 0 2 2h13v-4');
        case 'text': return $l('M14 3H6a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V9zM14 3v6h6M8 13h8M8 17h5');
    }
    return '';
}

/** Sfondo in più misure: il telefono scarica una foto piccola. */
function ir_bg_src($url, $w) {
    if (strpos($url, 'images.pexels.com') !== false) return preg_replace('~([?&])w=\d+~', '$1w=' . $w, $url);
    // 4.26.12: foto della libreria già ottimizzate → la copia leggera più vicina alla larghezza chiesta
    if (function_exists('ir_bg_opt_entry') && ($e = ir_bg_opt_entry($url))) { $best = ''; foreach ($e['set'] as $cw => $cu) { $best = $cu; if ($cw >= $w) break; } if ($best) return $best; }
    return $url;
}
function ir_bg_srcset($url) {
    if (function_exists('ir_bg_opt_entry') && ($e = ir_bg_opt_entry($url))) {
        $set = []; foreach ($e['set'] as $cw => $cu) $set[] = $cu . ' ' . (int) $cw . 'w';
        return ' srcset="' . esc_attr(implode(', ', $set)) . '"';
    }
    if (strpos($url, 'images.pexels.com') !== false) {
        $set = [];
        foreach ([640, 960, 1280, 1920] as $w) $set[] = ir_bg_src($url, $w) . ' ' . $w . 'w';
        return ' srcset="' . esc_attr(implode(', ', $set)) . '"';
    }
    $id = attachment_url_to_postid($url);
    if ($id) { $ss = wp_get_attachment_image_srcset($id, 'full'); if ($ss) return ' srcset="' . esc_attr($ss) . '"'; }
    return '';
}

/** Apertura comune: font, stile, colori, sfondo, barra superiore. */
function ir_open($key, $page) {
    $GLOBALS['ir_cur_page'] = $page;
    static $done = false;
    $o = '';
    if (!$done) {
        $done = true;
        $o .= '<link rel="preconnect" href="https://i.ytimg.com">';
        $fonts = function_exists('ir_fonts_url') ? ir_fonts_url() : '';
        if ($fonts) $o .= '<link rel="stylesheet" href="' . esc_url($fonts) . '">'; // caratteri ospitati sul sito: nessuna richiesta a Google
        $o .= '<link rel="stylesheet" href="' . esc_url(IR_URL . 'assets/ir.css?ver=' . IR_VER) . '">';
    }
    static $cam = false;
    $c = ir_colors();
    $vars = '--ir-accent:' . $page['color'] . ';--ir-bg:' . $c['bg'] . ';--ir-cardc:' . $c['card'] . ';--ir-text:' . $c['text'] . ';--ir-muted:' . $c['muted']
        . ';--ir-yellow:' . $c['cur'] . ';--ir-stop:' . $c['stop'] . ';--ir-eq1:' . $c['eq1'] . ';--ir-eq2:' . $c['eq2'] . ';--ir-eq3:' . $c['eq3'] . ';--ir-cnt:' . $c['cnt'];
    $bgop = ($page['bgop'] ?? '') !== '' ? (int) $page['bgop'] : (int) (ir_settings()['bg_op'] ?? 100); // 4.25.16: visibilità della foto di sfondo
    $vars .= ';--ir-bgop:' . (max(10, min(100, $bgop ?: 100)) / 100);
    $o .= '<style>:root{' . esc_html($vars) . '}</style>';
    // 4.24.32: grafica "Cameretta" (si sceglie in Impostazioni → Tutto il sito); il foglio va dopo i colori, così vince
    if (!$cam && ir_stile_cam()) { $cam = true; $o .= '<link rel="stylesheet" href="' . esc_url(IR_URL . 'assets/' . (ir_stile_noir() ? 'ir-noir.css' : 'ir-cam.css') . '?ver=' . IR_VER) . '">'
        . (ir_stile() === 'club' ? '<link rel="stylesheet" href="' . esc_url(IR_URL . 'assets/ir-club.css?ver=' . IR_VER) . '">' : ''); } // 4.25.0: Club = Neon Noir + ir-club.css sopra
    static $mcss = false;
    if (!$mcss) { $mcss = true; $o .= '<link rel="stylesheet" href="' . esc_url(IR_URL . 'assets/ir-menu.css?ver=' . IR_VER) . '">' . (ir_stile_noir() ? '<link rel="stylesheet" href="' . esc_url(IR_URL . 'assets/ir-premium.css?ver=' . IR_VER) . '">' : ''); } // 4.26.38: nero e oro // 4.26.33: menu a righe (dopo gli altri fogli, così vince)
    if (ir_stile_noir() && function_exists('ir_font_css')) $o .= '<style id="irFontPair">' . wp_strip_all_tags(ir_font_css()) . '</style>'; // 4.24.36: caratteri scelti nel pannello
    if (ir_stile() === 'club' && function_exists('ir_tema_css')) $o .= '<style id="irTema">' . wp_strip_all_tags(ir_tema_css()) . '</style>'; // 4.26.42: tema rapido (colori)
    $fallback = content_url('uploads/2026/02/cassettabanner.jpg');
    $bg = $page['bg'] ? $page['bg'] : $fallback;
    if (ir_stile() === 'club' && strpos((string) ($page['key'] ?? ''), 'rock') === 0 && (!$page['bg'] || $page['bg'] === ir_px(1763075))) $bg = IR_URL . 'assets/img/rock-concerto.jpg'; // 4.25.3: sotto Rock la foto del concerto con i coriandoli
    // 4.26.13: foto per il telefono (verticale) e punto da tenere quando la foto viene tagliata
    $bgm = trim((string) ($page['bg_m'] ?? '')); $bpos = (string) ($page['bgpos'] ?? '');
    $hp = ir_home_page();
    if ($bgm === '' && $hp && $bg === ($hp['bg'] ?? '')) { $bgm = trim((string) ($hp['bg_m'] ?? '')); if ($bpos === '') $bpos = (string) ($hp['bgpos'] ?? ''); }
    if ($bg !== ($page['bg'] ?: $fallback)) $bgm = ''; // sfondo forzato (es. concerto sotto Rock)
    $o .= '<picture class="ir-bgpic">';
    if ($bgm !== '') { $ms = ir_bg_srcset($bgm); $o .= '<source media="(orientation: portrait) and (max-width: 1024px)" ' . ($ms !== '' ? trim(str_replace(' srcset=', 'srcset=', $ms)) : 'srcset="' . esc_url($bgm) . '"') . ' sizes="100vw">'; }
    $o .= '<img class="ir-bg' . (!empty(ir_settings()['velo_on']) ? ' ir-bg-velo' : '') . '" src="' . esc_url(ir_bg_src($bg, 1280)) . '"' . ir_bg_srcset($bg) . ' sizes="100vw" alt="" fetchpriority="high" decoding="async"' . ($bpos !== '' ? ' style="object-position:' . esc_attr(ir_bgpos_css($bpos)) . '"' : '') . ' onerror="this.onerror=null;this.src=\'' . esc_url($fallback) . '\'"></picture>';
    $velo = !empty(ir_settings()['velo_on']); // 4.26.14: velatura scura uniforme (scritte bianche sempre leggibili)
    $o .= '<div class="ir-bg-shade' . ($velo ? ' ir-velo' : '') . '"' . ($velo ? ' style="' . esc_attr(ir_velo_vars()) . '"' : '') . ' aria-hidden="true"></div><div class="ir-scan" aria-hidden="true"></div>' . (ir_stile() === 'club' ? '<div class="ir-fx ir-fx-b" aria-hidden="true"></div><div class="ir-fx ir-fx-t" aria-hidden="true"></div>' : '');
    $o .= '<div class="ir' . (ir_stile_cam() ? ' ir-cam' : '') . (ir_stile_noir() ? ' ir-noir' : '') . (ir_stile() === 'club' ? ' ir-club' : '') . '" id="irRoot">' . ir_topbar($key);
    if (isset($GLOBALS['ir_fe_used'])) $GLOBALS['ir_fe_used'] = []; // 4.26.165: ✏ Testi conta solo i testi della pagina, non menu e barra in alto
    return $o;
}

/** 4.25.14: equalizzatore a LED (stile hi-fi anni '80/'90) nello spazio vuoto sotto il menu del telefono: solo decorativo, leggero e trasparente. */
function ir_menu_eq() {
    $o = '<div class="ir-menu-eq" aria-hidden="true">';
    for ($i = 0; $i < 22; $i++) $o .= '<i style="--d:' . number_format(0.9 + (($i * 37) % 17) / 10, 1) . 's;--s:-' . number_format((($i * 53) % 19) / 10, 1) . 's"></i>';
    return $o . '</div>';
}

/** 4.26.33: frase piccola sotto il nome nel menu del telefono (si cambia nel pannello, scheda della pagina). */
function ir_menu_sub($key, $p) {
    if (trim((string) ($p['msub'] ?? '')) !== '') return trim($p['msub']);
    $def = ['pop' => 'I successi che cantavamo tutti', 'rock' => 'Chitarre, stadi e leggende', 'italiana' => 'Le canzoni di casa nostra',
        'dance' => 'Da ballare, dagli anni ’80 al 2000', 'house' => 'Da Chicago alle nostre discoteche', 'electronic' => 'Dance e House',
        'cartoni' => 'Le sigle della nostra infanzia', 'latina' => 'Salsa, merengue, bachata e reggaeton'];
    if (isset($def[$key])) return $def[$key];
    return trim((string) ($p['desc'] ?? ''));
}
/** 4.26.33: una riga del menu del telefono: cassettina colorata + titolo + frase + freccia ($t e $sub già sicuri per l'HTML). */
function ir_menu_row($url, $col, $cur, $cas, $ink, $num, $t, $sub) {
    return '<a class="ir-mr" href="' . esc_url($url) . '" style="--c:' . esc_attr($col) . '"' . ($cur ? ' aria-current="page"' : '') . ' data-snd="play">'
        . '<span class="ir-mr-c" aria-hidden="true">' . ir_cassette($cas, $ink, $num) . '</span>'
        . '<span class="ir-mr-tx"><b class="ir-mr-t">' . $t . '</b>' . ($sub !== '' ? '<small class="ir-mr-s">' . $sub . '</small>' : '') . '</span>'
        . '<span class="ir-mr-go" aria-hidden="true">›</span></a>';
}


function ir_topbar($active) {
    $s = ir_settings();
    $pages = ir_pages();
    $act = isset($pages[$active]) ? $pages[$active] : null;
    $links = ''; $mlinks = ''; $homeRow = '';
    // ogni voce del menu ha un colore suo: se due pagine hanno lo stesso colore, la seconda ne prende uno libero
    $used = []; $spare = ['#b388ff', '#ff7a1a', '#76ffd1', '#c6ff00', '#40c4ff', '#e040fb', '#ff5252', '#2bff6e', '#00e5ff', '#ffd600', '#ff7ad9', '#3d8bff', '#ff2b2b', '#ff2a8a'];
    $col = function ($c) use (&$used, $spare) {
        $c = strtolower((string) $c);
        if ($c === '' || isset($used[$c])) { foreach ($spare as $x) if (!isset($used[$x])) { $c = $x; break; } }
        $used[$c] = 1; return $c;
    };
    foreach ($pages as $k => $p) {
        if (empty($p['menu'])) continue;
        $gp = ($act && $act['parent'] !== '' && isset($pages[$act['parent']])) ? $pages[$act['parent']]['parent'] : '';
        $cur = ($k === $active || ($act && ($act['parent'] === $k || $gp === $k))) ? ' aria-current="page"' : '';
        $cc = $col($p['color']);
        $links .= '<a href="' . esc_url($p['url']) . '" style="--c:' . esc_attr($cc) . '"' . $cur . '>' . esc_html($p['nome']) . '</a>';
        if ($p['tipo'] === 'home') { $homeRow = ir_menu_row($p['url'], $cc, $cur !== '', $p['cassetta'] !== '' ? $p['cassetta'] : 'Home', $p['ink'], $p['num'], esc_html($p['nome']), ir_t('mn_home_s')); continue; }
        $mlinks .= ir_menu_row($p['url'], $cc, $cur !== '', $p['cassetta'] !== '' ? $p['cassetta'] : $p['nome'], $p['ink'], $p['num'], esc_html($p['nome']), esc_html(ir_menu_sub($k, $p)));
    }
    $csCol = ($s['cs_menu'] && $s['cs_url']) ? $col('#ff7ad9') : '';
    if ($s['cs_menu'] && $s['cs_url']) $csLink = '<a href="' . esc_url($s['cs_url']) . '" style="--c:' . $csCol . '"' . ($active === 'chisono' ? ' aria-current="page"' : '') . '>' . ir_t('cs_menu') . '</a>'; else $csLink = '';
    $links .= $csLink;
    // 4.26.33: menu del telefono a righe, in sezioni: Cerca · Ascolta · Gioca e ricorda · Chi sono
    $here = untrailingslashit((string) wp_parse_url((string) ($_SERVER['REQUEST_URI'] ?? ''), PHP_URL_PATH));
    $isHere = function ($url) use ($here) { return $url !== '' && untrailingslashit((string) wp_parse_url($url, PHP_URL_PATH)) === $here; };
    // 4.26.34: Giochi, Amarcord e Dizionario restano solo nella barra in basso (scelta di Andrea)
    $mnav = ($homeRow !== '' ? '<div class="ir-mlist">' . $homeRow . '</div>' : '') . ''
        . ($mlinks !== '' ? '<p class="ir-msec">' . ir_t('mn_listen') . '</p><div class="ir-mlist">' . $mlinks . '</div>' : '')
        . ($csLink !== '' ? '<div class="ir-mlist ir-mlist-cs">' . ir_menu_row($s['cs_url'], $csCol, $active === 'chisono' || $isHere($s['cs_url']), ir_t('cs_menu'), '#ffffff', '90', ir_t('cs_menu'), ir_t('mn_cs_s')) . '</div>' : '');
    $home = ir_home_page();
    return '<div class="ir-topbar" id="irTopbar"><div class="ir-wrap ir-topbar-in">'
        . '<a class="ir-brand" href="' . esc_url($home ? $home['url'] : home_url('/')) . '">' . ir_brand_txt() . '</a>'
        . ir_slogan_html('ir-slogan-top')
        . '<span class="ir-hdr-neon" aria-hidden="true"></span>'
        . '<button type="button" class="ir-hdr-tick" id="irTick" hidden aria-label="' . esc_attr(ir_t('p_now')) . '"><span class="ir-np-eq" aria-hidden="true"><i></i><i></i><i></i><i></i></span><span class="ir-tick-win"><span class="ir-tick-t"></span></span></button>'
        . '<nav class="ir-nav" aria-label="Menu">' . $links . '</nav>'
        . '<div class="ir-menu" id="irMenu" hidden><div class="ir-menu-sun" aria-hidden="true"></div><div class="ir-menu-grid" aria-hidden="true"></div>'
        . '<div class="ir-menu-card"><div class="ir-menu-head"><span>' . ir_t('mn_side') . '</span><span class="ir-menu-rec"><i></i>REC</span></div>'
        . ($s['app_on'] ? '<button type="button" class="ir-menu-app" data-app-install hidden>' . ir_icon('phone') . '<span>' . ir_t('app_btn') . '</span></button>' : '') // 4.26.47: sul telefono "Installa l'app" sta qui, non in alto
        . '<nav class="ir-mnav" aria-label="Menu">' . $mnav . '</nav>'
        . '<div class="ir-menu-foot">' // 4.26.108: "Condividi il sito" sta nelle finestre in fondo alla pagina, non nel menu
        . '<a class="ir-menu-yt" href="' . esc_url($s['youtube']) . '" target="_blank" rel="noopener">' . ir_icon('yt') . '<span>' . ir_t('yt_btn') . '</span></a><span class="ir-menu-c90">C90 · Hi-Fi Stereo</span></div></div>' . ir_menu_eq() . '</div>'
        . '<div class="ir-tools">' . ($s['app_on'] ? '<button type="button" class="ir-app-top" data-app-install hidden title="' . ir_t('app_btn') . '">' . ir_icon('phone') . '<span>' . ir_t('app_top') . '</span></button>' : '') . '<span class="ir-np" id="irNp" hidden><button type="button" data-np="toggle" data-snd="none" aria-label="Pausa o riprendi"></button><button type="button" data-np="toggle" data-snd="none"><span class="ir-np-eq" aria-hidden="true"><i></i><i></i><i></i></span><span class="ir-np-title"></span></button><button type="button" class="ir-np-stop" data-np="stop" data-snd="close" aria-label="' . ir_t('p_stop') . '" title="' . ir_t('p_stop') . '">' . ir_icon('close') . '<span class="ir-np-txt">' . ir_t('p_stop') . '</span></button></span>'
        . '<button class="ir-snd" id="irSnd" type="button" aria-pressed="true" data-snd="none" title="Suoni dei pulsanti">' . ir_icon('sound') . '<span>' . ir_t('fx') . '</span></button>'
        . '<a class="ir-boxlink" href="' . esc_url($s['youtube']) . '" target="_blank" rel="noopener">' . ir_icon('yt') . '<span>' . ir_t('yt_btn') . '</span></a>'
        . '<button type="button" class="ir-search-btn" data-search data-snd="open" aria-label="' . esc_attr(ir_t('sr_btn')) . '" title="' . esc_attr(ir_t('sr_btn')) . '">' . ir_icon('search') . '<span>' . ir_t('sr_short') . '</span></button>'
        . '<button type="button" class="ir-burger" data-menu-toggle aria-controls="irMenu" aria-expanded="false" aria-label="Apri il menu"><span class="ir-burger-i"><i></i><i></i><i></i></span><span class="ir-burger-t">' . ir_t('menu_btn') . '</span></button></div>'
        . '</div></div>';
}

/** Contenuto dello schermo del pannello: equalizzatore, foto o video. */
function ir_panel_media($page, $eqScale) {
    $mode = isset($page['pannello']) ? $page['pannello'] : 'eq';
    $url = isset($page['pannello_url']) ? trim($page['pannello_url']) : '';
    if ($mode === 'foto' && $url !== '') return '<div class="ir-media-screen"><img src="' . esc_url($url) . '" alt="" loading="lazy" decoding="async"></div>';
    if ($mode === 'video' && $url !== '') {
        $yt = ir_youtube_id($url);
        // il video YouTube si carica solo dopo il consenso (vedi ir.js → mountPanels)
        if ($yt) return '<div class="ir-media-screen is-yt" data-yt="' . esc_attr($yt) . '"><img src="https://i.ytimg.com/vi/' . esc_attr($yt) . '/hqdefault.jpg" alt="" loading="lazy" decoding="async"><div class="ir-yt-gate"><span>' . ir_t('ck_video') . '</span><button type="button" class="ir-yt-show" data-consent-ask>' . ir_icon('play') . ir_t('ck_show') . '</button></div></div>';
        return '<div class="ir-media-screen"><video src="' . esc_url($url) . '" autoplay muted loop playsinline preload="metadata"></video></div>';
    }
    return '<div class="ir-eq" data-eq="18"></div>' . $eqScale;
}

/** 4.25.6: divide un testo alla fine della prima frase: [prima frase, resto]. */
function ir_split_first($t) {
    $t = trim((string) $t);
    if (preg_match('~^(.+?[.!?])\s+(.+)$~us', $t, $m)) return [$m[1], $m[2]];
    return [$t, ''];
}

/** 4.26.99: sotto l'insegna ON AIR la scritta piccola solo se dice qualcosa di diverso (niente "ON AIR" + "On Air"). */
function ir_oa_lbl() {
    $n = function ($t) { return preg_replace('~[^a-z0-9]~', '', strtolower(remove_accents(wp_strip_all_tags(html_entity_decode((string) $t))))); };
    $l = ir_t('h_radio');
    if ($l === '' || $l === '-' || $n($l) === $n(ir_t('h_onair')) || $n($l) === 'onair') return '';
    return '<span class="ir-oa-lbl">' . $l . '</span>';
}
function ir_home_page() { foreach (ir_pages() as $p) if ($p['tipo'] === 'home') return $p; return null; }

/** 4.25.6: in Home la prima frase è il motto, staccato e più grande; il resto è il paragrafo. */
function ir_lede_html($page) {
    $o = ir_lede_html0($page);
    if ($page['tipo'] === 'home' && !in_array($m = ir_t('h_motto'), ['', '-'], true)) { // 4.26.34: il motto in Home (si cambia in Testi → Home; un trattino = niente)
        $m = preg_replace('~([.!?])\s+~u', '$1<br>', $m, 1);
        $o .= '<p class="ir-motto">' . $m . '</p>';
    }
    return $o;
}
function ir_lede_html0($page) {
    $l = (string) $page['lede'];
    if ($page['tipo'] === 'home' && strpos($l, 'Le canzoni che ci hanno fatto battere il cuore') === 0) {
        list($a, $b) = ir_split_first($l);
        $b = str_replace('Cassette, radio accese e ritornelli cantati a squarciagola: la musica della mia generazione e le storie dietro ogni brano.', 'Dito pronto sul tasto REC, nastri riavvolti con la biro e ritornelli urlati a squarciagola in macchina: la colonna sonora della mia generazione, tra batticuori, ricordi indelebili e le storie segrete dietro ogni singolo brano.', $b);
        // 4.26.79: la seconda metà del titolo (dopo la virgola) ha un suo stile sul computer
        $ah = esc_html($a); $cp = mb_strpos($a, ', ');
        if ($cp !== false) $ah = esc_html(mb_substr($a, 0, $cp + 1)) . ' <span class="ir-pay-b">' . esc_html(mb_substr($a, $cp + 2)) . '</span>';
        // 4.26.88: il paragrafo va sotto la finestra "Le mie cassette" (se la finestra e' accesa)
        $hs = ir_home_sections();
        if ($b !== '' && !empty($hs['cassette'])) { $GLOBALS['ir_home_rest'] = $b; $b = ''; }
        if (!empty($hs['cassette'])) $GLOBALS['ir_home_pay'] = ['e' => (string) ($page['eyebrow'] ?? ''), 't' => $ah]; // 4.26.103: sul telefono il titolo va sotto le cassette
        return '<p class="ir-lede ir-lede-pay">' . $ah . '</p>' . ($b !== '' ? '<p class="ir-lede ir-lede-rest">' . esc_html($b) . '</p>' : '');
    }
    return '<p class="ir-lede">' . esc_html($l) . '</p>';
}

function ir_hero($page, $actions, $deckFoot, $extra = '', $titleBtn = '') {
    $s = ir_settings();
    $long = (mb_strlen($page['a']) > 5 || mb_strlen($page['b']) > 5) ? ' is-long' : '';
    // l'equalizzatore solo in Home; nelle altre pagine il pannello compare solo se hai scelto una foto o un video
    $deck = $page['tipo'] === 'home' || (in_array($page['pannello'] ?? 'eq', ['foto', 'video'], true) && trim($page['pannello_url'] ?? '') !== '');
    $eqScale = '<div class="ir-eq-scale"><span>60</span><span>150</span><span>400</span><span>1K</span><span>2.4K</span><span>6K</span><span>15K</span></div>';
    return '<section class="ir-hero' . ($deck ? '' : ' ir-hero--plain') . ($page['tipo'] === 'home' ? ' ir-hero--home' : '') . '"><div class="ir-sun" aria-hidden="true"></div><div class="ir-grid" aria-hidden="true"></div>'
        . '<aside class="ir-social" aria-label="Link"><a href="' . esc_url($s['youtube']) . '" target="_blank" rel="noopener" aria-label="YouTube">' . ir_icon('yt') . '</a>'
        . '<a href="' . esc_url($s['paypal']) . '" target="_blank" rel="noopener" aria-label="PayPal">' . ir_icon('heart') . '</a></aside>'
        . '<div class="ir-wrap ir-hero-in"><div' . ($titleBtn !== '' ? ' class="ir-hero-play"' : '') . '>' // 4.26.92: sul telefono "I brani", "Ascolta" e "La storia" in una riga
        . ($page['eyebrow'] !== '' ? '<p class="ir-eyebrow">' . esc_html($page['eyebrow']) . '</p>' : '')
        . ($titleBtn !== '' ? '<div class="ir-h1-row">' : '') // 4.26.47: "Ascolta" accanto al titolo del genere
        . '<h1 class="ir-h1' . $long . '"><span class="ir-h1-a">' . esc_html($page['a']) . '</span>' . ($page['b'] !== '' ? '<span class="ir-h1-b">' . esc_html($page['b']) . '</span>' : '') . '</h1>'
        . ($titleBtn !== '' ? $titleBtn . '</div>' : '')
        . ($page['lede'] !== '' ? ir_lede_html($page) : '')
        . '<div class="ir-actions">' . $actions . '</div>' . $extra . '</div>'
        . ($deck && ir_stile() === 'cam' && $page['tipo'] === 'home' && ($page['pannello'] ?? 'eq') === 'eq'
            ? '<div class="ir-hero-tape" aria-hidden="true">' . ir_cassette(ir_t('brand_tape'), '#c8102e', '90') . '<p class="ir-hero-tape-cap">Lato A · registrata dalla radio</p></div>'
            : (!$deck ? '' : '<div class="ir-deck" aria-hidden="true"><div class="ir-deck-top"><span><b>' . ir_t('deck_model') . '</b> · ' . ir_t('deck_label') . '</span><span class="ir-rec">' . ir_t('deck_live') . '</span></div>'
        . '<div class="ir-screen">' . ir_panel_media($page, $eqScale) . '</div>'
        . '<div class="ir-deck-foot"><span id="irDeckFoot">' . $deckFoot . '</span><span class="ir-knobs"><i style="--r:-40deg"></i><i style="--r:20deg"></i><i style="--r:75deg"></i></span></div></div>'))
        . '</div></section>';
}

/** 4.25.2: nome del sito sempre "Infinite Rhythms" (con la S finale) in alto e in fondo, anche se nelle Scritte è rimasto "Infinite Rhythm". */
/** 4.26.96: lo slogan sotto il nome del sito, con una bobina che gira piano (si cambia in Testi → Generale; un trattino = niente). */
function ir_slogan_html($cls = '') {
    $t = ir_t('slogan');
    if (in_array($t, ['', '-', 'slogan'], true)) return '';
    return '<span class="ir-slogan' . ($cls !== '' ? ' ' . $cls : '') . '"><i class="ir-slogan-reel" aria-hidden="true"></i><span>' . $t . '</span></span>';
}
function ir_brand_txt() {
    $b = trim((string) ir_t('brand'));
    return preg_match('/^infinite\s+rhythm$/i', wp_strip_all_tags($b)) ? $b . 's' : $b;
}

/** 4.25.1: sagoma (disegno originale) di una persona vista da dietro con le braccia alzate: al posto della foto di sfondo nella grafica Club. */
function ir_man_svg() {
    return '<div class="ir-man" aria-hidden="true"><svg viewBox="0 0 300 420" xmlns="http://www.w3.org/2000/svg" focusable="false"><g fill="currentColor" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round">'
        . '<circle cx="150" cy="128" r="33" stroke="none"/><path d="M132 150h36l4 26c26 6 44 22 48 50l8 194H72l8-194c4-28 22-44 48-50z" stroke="none"/>'
        . '<path d="M112 190 74 118 54 56" fill="none" stroke-width="30"/><path d="M188 190l38-72 20-62" fill="none" stroke-width="30"/>'
        . '<path d="M54 56 30 16M54 56 44 8M54 56 60 4M54 56 76 12M54 56 82 30" fill="none" stroke-width="9"/><path d="M246 56l24-40M246 56l10-48M246 56l-6-52M246 56l-22 8M246 56l-28 18" fill="none" stroke-width="9"/>'
        . '</g></svg></div>';
}

/** Chiusura comune: sostegno, footer con contatore, player, script. */
function ir_close($data) {
    if (isset($GLOBALS['ir_fe_used'])) $GLOBALS['ir_fe_snap'] = $GLOBALS['ir_fe_used']; // 4.26.165: e non il fondo pagina
    $s = ir_settings();
    $links = '';
    foreach (ir_pages() as $p) if (!empty($p['menu'])) $links .= '<a href="' . esc_url($p['url']) . '">' . esc_html($p['nome']) . '</a>';
    $home = ir_home_page();
    $o = '<section class="ir-wrap ir-support" aria-label="Link">'
        . '<a class="ir-sup" href="' . esc_url($s['youtube']) . '" target="_blank" rel="noopener" style="--c:#ff0033"><span class="ir-sup-ic">' . ir_icon('yt') . '</span><span><b>' . ir_t('sup_yt_t') . '</b><span>' . ir_t('sup_yt_s') . '</span></span></a>'
        . '<a class="ir-sup" href="' . esc_url($s['paypal']) . '" target="_blank" rel="noopener" style="--c:var(--ir-pink)"><span class="ir-sup-ic ir-sup-pp">' . ($s['paypal_logo'] ? '<img src="' . esc_url($s['paypal_logo']) . '" alt="PayPal" loading="lazy" decoding="async">' : '<span class="ir-pp-word" aria-label="PayPal"><i>Pay</i><i>Pal</i></span>') . '</span><span><b>' . ir_t('sup_pp_t') . '</b><span>' . ir_t('sup_pp_s') . '</span></span></a>'
        . '<button type="button" class="ir-sup ir-sup-share" data-share-site data-url="' . esc_url($home ? $home['url'] : home_url('/')) . '" data-msg="' . esc_attr(ir_t('sh_site_msg')) . '" data-cp="' . esc_attr(ir_t('sh_site_cp')) . '" data-snd="click" style="--c:#25d366"><span class="ir-sup-ic">' . ir_icon('share') . '</span><span><b>' . ir_t('sup_sh_t') . '</b><span>' . ir_t('sup_sh_s') . '</span></span></button>' // 4.26.108: condividi il sito
        . '</section>';
    $o .= '<footer class="ir-footer"><div class="ir-wrap">'
        . (!empty($s['logo_foot']) // 4.26.98: in fondo il logo a cassetta (con lo slogan sull'etichetta) al posto della scritta
            ? '<a class="ir-foot-logo" href="' . esc_url($home ? $home['url'] : home_url('/')) . '"><img src="' . esc_url(IR_URL . 'assets/img/logo-cassetta.webp?v=' . IR_VER) . '" width="640" height="' . 522 . '" alt="' . esc_attr(wp_strip_all_tags(ir_brand_txt()) . ' – ' . ir_t('slogan')) . '" loading="lazy" decoding="async"></a>'
            : '<a class="ir-brand" href="' . esc_url($home ? $home['url'] : home_url('/')) . '">' . ir_brand_txt() . '</a>' . ir_slogan_html('ir-slogan-foot'))
        . (!empty($s['cnt_show'])
            ? '<div class="ir-counter" id="irCounter" aria-label="Contatore visite">'
            . '<div class="ir-cnt"><span class="ir-cnt-label">' . ir_t('cnt_tot') . '</span><span class="ir-digits" data-k="totale" data-w="6"></span></div>'
            . '<div class="ir-cnt is-today"><span class="ir-cnt-label">' . ir_t('cnt_oggi') . '</span><span class="ir-digits" data-k="oggi" data-w="3"></span></div>'
            . '<div class="ir-cnt is-views"><span class="ir-cnt-label">' . ir_t('cnt_pag') . '</span><span class="ir-digits" data-k="pagine" data-w="6"></span></div>'
            . '</div>'
            : '<div id="irCounter" hidden></div>') // nascosto: le visite si contano lo stesso
        . '<div class="ir-copy">' . ir_t('copy', ['anno' => date_i18n('Y')]) . '</div>'
        . ($s['app_on'] ? '<div class="ir-app-install"><button type="button" class="ir-btn ir-btn-sm" data-app-install hidden>' . ir_icon('phone') . ir_t('app_btn') . '</button></div>' : '')
        . '<div class="ir-legal-links">' . ($s['privacy_url'] ? '<a href="' . esc_url($s['privacy_url']) . '">' . ir_t('ck_link') . '</a>' : '') . ($s['privacy_on'] ? '<button type="button" data-consent-manage>' . ir_t('ck_manage') . '</button>' : '') . '</div>'
        . '</div></footer>';
    if (function_exists('ir_fe_marker')) $o .= ir_fe_marker(); // 4.26.163: elenco dei testi di questa pagina per ✏ Testi (solo amministratore)
    $o .= '</div>'; // .ir
    static $player = false;
    if (!$player) { $player = true; $o .= ir_player_html(); }
    $o .= '<button class="ir-fixed ir-totop" id="irTop" type="button" aria-label="Torna su">' . ir_icon('up') . '</button>';
    // 4.24.2: barra fissa in basso, su tutte le pagine: Giochi · Amarcord · Dizionario
    $here = untrailingslashit((string) wp_parse_url((string) ($_SERVER['REQUEST_URI'] ?? ''), PHP_URL_PATH));
    $bb = function ($url, $ico, $name, $col) use ($here) {
        $cur = $url !== '' && untrailingslashit((string) wp_parse_url($url, PHP_URL_PATH)) === $here;
        return $url === ''
            ? '<span class="ir-bb is-soon" style="--c:' . $col . '" aria-disabled="true"><i>' . $ico . '</i><b>' . $name . '</b><small>presto</small></span>'
            : '<a class="ir-bb' . ($cur ? ' is-on' : '') . '" href="' . esc_url($url) . '" style="--c:' . $col . '"' . ($cur ? ' aria-current="page"' : '') . ' data-snd="play"><i>' . $ico . '</i><b>' . $name . '</b></a>';
    };
    $o .= '<nav class="ir-bottombar" id="irBottomBar" aria-label="Giochi, Amarcord e Enciclopop">'
        . $bb((string) ($s['giochi_url'] ?? ''), ir_icon('game'), ir_t('gq_menu'), '#ff2a8a')
        . $bb((string) $s['anni_url'], ir_icon('tape'), ir_t('an_menu'), '#00e5ff')
        . $bb((string) $s['diz_url'], ir_icon('book'), ir_t('dz_menu'), '#ffd600')
        . (function () { // 4.26.82: il motto ai lati dei pulsanti (solo computer); si cambia in Testi → Home
            $m = ir_t('h_motto'); if (in_array($m, ['', '-'], true)) return '';
            $p = preg_split('~(?<=[.!?])\s+~u', wp_strip_all_tags($m), 2);
            return '<span class="ir-bb-motto ir-bb-motto-l">' . esc_html($p[0]) . '</span>' . (isset($p[1]) ? '<span class="ir-bb-motto ir-bb-motto-r">' . esc_html($p[1]) . '</span>' : '');
        })()
        . '</nav>';
    // playlist Spotify della pagina (per ascoltare in sottofondo con l'app Spotify)
    $cp = $GLOBALS['ir_cur_page'] ?? null;
    $sp = is_array($cp) ? (string) ($cp['spotify'] ?? '') : '';
    if ($sp === '' && is_array($cp) && !empty($cp['parent']) && ($pp = ir_page($cp['parent']))) $sp = (string) ($pp['spotify'] ?? ''); // altrimenti quella della raccolta
    $data['spotify'] = $sp;
    $data['ajax'] = admin_url('admin-ajax.php');
    $data['live'] = function_exists('ir_full_title_pages') ? array_values(ir_full_title_pages()) : []; // 4.26.226: pagine Live Party (escluse da "Compiono gli anni")
    $data['shorts'] = function_exists('ir_sh_feed') ? ir_sh_feed() : []; // 4.26.152: Shorts da scorrere nella finestra
    $data['cmt'] = function_exists('ir_cmt_on') && ir_cmt_on() ? 1 : 0; // 4.26.143: commenti di YouTube
    $data['ver'] = IR_VER;
    $data['verurl'] = add_query_arg('ir_app', 'ver', home_url('/'));
    $data['radio'] = ['file' => $s['jingle_file'], 'every' => (int) $s['jingle_every'], 'on' => $s['jingle_on'], 'dec' => $s['jingle_dec'], 'mid' => $s['jingle_mid']];
    $data['genres'] = ir_genres();
    if (function_exists('ir_likes_all')) { $lk = ir_likes_all(); $data['likes'] = []; foreach ((array) ($data['tracks'] ?? []) as $t) if (!empty($lk[$t['id']])) $data['likes'][$t['id']] = (int) $lk[$t['id']]; if (!$data['likes']) $data['likes'] = new stdClass(); }
    // 4.24.38: brani il cui artista ha una biografia (il nome diventa un pulsante)
    $data['bio'] = [];
    foreach ((array) ($data['tracks'] ?? []) as $t) if (!empty($t['id']) && !empty($t['a']) && ($bid = ir_bio_id($t['a']))) $data['bio'][$t['id']] = $bid;
    if (!$data['bio']) $data['bio'] = new stdClass();
    if (function_exists('ir_anni_counts')) { // 4.26.34: anni pronti di Amarcord (per il pulsante "Com'era il…" nella scheda del brano)
        $yy = get_transient('ir_anni_ready');
        if (!is_array($yy)) { $yy = array_keys(array_filter(ir_anni_counts())); sort($yy); set_transient('ir_anni_ready', $yy, HOUR_IN_SECONDS); }
        $data['anni'] = ['u' => ir_anni_url(), 'y' => array_map('intval', $yy)];
    }
    $data['consent'] = ['on' => $s['privacy_on'] ? 1 : 0, 'url' => $s['privacy_url']];
    $data['app'] = $s['app_on'] ? ['icon' => ir_app_icons()['192'], 'sw' => add_query_arg(['ir_app' => 'sw', 'v' => IR_VER], home_url('/')), 'scope' => wp_parse_url(home_url('/'), PHP_URL_PATH) ?: '/'] : ['off' => 1, 'sw' => add_query_arg('ir_app', 'sw', home_url('/'))];
    $t = ir_texts(); $js = [];
    foreach (['track', 'fx', 'an_from_track', 'c_btn', 'c_play', 'c_loading', 'c_none', 'p_end', 'p_err', 'p_shuf_on', 'p_shuf_off', 'h_deck', 'h_feat_today', 'h_feat_more', 'h_dec_n', 'h_dec_80', 'h_dec_70', 'h_res_k', 'h_res_t', 'h_res_btn', 'h_ann_age', 'c_emo', 'c_oggi', 'sh_btn', 'sh_msg', 'sh_ok', 'app_ios_t', 'app_ios_i', 'app_ios_ok', 'app_done', 'app_ask', 'app_ask_t', 'app_btn', 'app_later', 'menu_btn', 'an_tuo_no', 'an_hp_none', 'lk_btn', 'ck_title', 'ck_txt', 'ck_ok', 'ck_no', 'ck_link', 'ck_ask'] as $k) $js[$k] = str_replace('*', '', $t[$k]);
    foreach ($t as $k => $v) if (strpos($k, 'dd_') === 0 || strpos($k, 'lv_') === 0 || strpos($k, 'sr_') === 0) $js[$k] = str_replace('*', '', $v); // 4.26.26
    if (function_exists('ir_gq_bad_words')) $data['ddbad'] = ir_gq_bad_words()['s'];
    $data['t'] = $js;
    // pagina più leggera: curiosità ed emozioni non viaggiano tutte nei dati.
    // Nelle pagine dei brani sono scritte nella pagina (le legge anche Google), altrove arrivano quando apri la scheda.
    $feat = isset($data['feature']) ? (int) $data['feature'] : -1; $curs = '';
    if (!empty($data['tracks'])) {
        foreach ($data['tracks'] as $i => &$t) {
            unset($t['d']);
            if ($i === $feat) continue;
            $c = (string) ($t['c'] ?? ''); $e = (string) ($t['e'] ?? ''); $ob = (string) ($t['o'] ?? '');
            if (($data['mode'] ?? '') === 'chart') {
                if ($c === '') $t['p'] = 0;
                if (false && ($c !== '' || $e !== '' || $ob !== '') && !empty($t['p'])) { // 4.26.29: i testi non stanno più tutti nella pagina (troppo pesante), arrivano al clic con ir_cur
                    $curs .= '<div id="irCur-' . (int) $t['p'] . '"><h3>' . esc_html($t['t'] . ' · ' . $t['a']) . '</h3>'
                        . ($c !== '' ? '<div data-k="c">' . esc_html($c) . '</div>' : '') . ($e !== '' ? '<div data-k="e">' . esc_html($e) . '</div>' : '') . ($ob !== '' ? '<div data-k="o">' . esc_html($ob) . '</div>' : '') . '</div>';
                }
            }
            if (isset($t['c']) && !empty($t['p'])) $t['c'] = ''; // senza scheda (es. numeri uno) la curiosità viaggia con il brano
            if (isset($t['e'])) $t['e'] = '';
            if (isset($t['o'])) $t['o'] = '';
        }
        unset($t);
    }
    if ($curs !== '') $o .= '<section class="ir-curs" id="irCurs" hidden aria-hidden="true">' . $curs . '</section>';
    $o .= '<script>window.IR_DATA=' . wp_json_encode($data, JSON_HEX_TAG | JSON_HEX_AMP | JSON_UNESCAPED_UNICODE) . ';</script>';
    $o .= '<script src="' . esc_url(IR_URL . 'assets/ir.js?ver=' . IR_VER) . '" defer></script>';
    return $o;
}

function ir_player_html() {
    return '<div class="ir-fixed ir-player" id="irPlayer" hidden><button class="ir-pclose" id="irPClose" type="button" aria-label="Rimpicciolisci il video" data-snd="close">' . ir_icon('minus') . '</button><div class="ir-video"><div id="irYT"></div><button class="ir-pexpand" id="irPExpand" type="button" aria-label="Ingrandisci il video">' . ir_icon('expand') . '</button></div><div class="ir-pbody">'
        . '<div class="ir-plabel">' . ir_t('p_now') . ' · <span id="irNowNum"></span>' . '<button class="ir-ic ir-ptop" id="irPTop" type="button" aria-label="Torna su" title="Torna su">' . ir_icon('up') . '</button><button class="ir-ic ir-pfull" id="irPFull" type="button" aria-label="Guarda il video a schermo intero" title="Schermo intero">' . ir_icon('full') . '</button></div><div class="ir-ptitle" id="irNowTitle"></div><div class="ir-partist" id="irNowArtist"></div>'
        . '<div class="ir-progress" id="irProg" title="Vai a un punto del brano"><i></i></div><div class="ir-ctrls">'
        . '<button class="ir-ic" id="irShuffle" type="button" aria-label="Shuffle" aria-pressed="false">' . ir_icon('shuffle') . '</button>'
        . '<button class="ir-ic" id="irPrev" type="button" aria-label="Brano precedente">' . ir_icon('prev') . '</button>'
        . '<button class="ir-ic ir-ic-main" id="irToggle" type="button" aria-label="Pausa" data-snd="play">' . ir_icon('pause') . '</button>'
        . '<button class="ir-ic" id="irNext" type="button" aria-label="Brano successivo">' . ir_icon('next') . '</button>'
        . '<button class="ir-ic" id="irPInfo" type="button" aria-label="' . ir_t('c_btn') . '" data-snd="open">' . ir_icon('star') . '</button>'
        . '<button class="ir-ic ir-like-p" id="irPLike" type="button" aria-label="' . ir_t('lk_btn') . '" title="' . ir_t('lk_btn') . '">' . ir_icon('heart') . '<span></span></button>'
        . '<button class="ir-ic" id="irPShare" type="button" aria-label="' . ir_t('sh_btn') . '" title="' . ir_t('sh_btn') . '">' . ir_icon('share') . '</button>'
        . '<a class="ir-ic ir-ic-spot" id="irPSpot" href="#" target="_blank" rel="noopener" hidden aria-label="' . esc_attr(ir_t('sp_btn')) . '" title="' . esc_attr(ir_t('sp_btn')) . '">' . ir_icon('spotify') . '</a>'
        . '<button class="ir-ic" id="irMini" type="button" aria-label="Riduci il player" aria-pressed="false"><span class="ir-i-min">' . ir_icon('minus') . '</span><span class="ir-i-max">' . ir_icon('expand') . '</span></button>'
        . '<button class="ir-ic ir-ptop ir-ptop-mini" type="button" aria-label="Torna su" title="Torna su">' . ir_icon('up') . '</button>'
        . '<button class="ir-ic" id="irClose" type="button" aria-label="Ferma la musica e chiudi" data-snd="close">' . ir_icon('close') . '</button>'
        . '</div></div></div>'
        . '<div class="ir-fixed ir-modal" id="irModal" hidden role="dialog" aria-modal="true" aria-labelledby="irMTitle"><div class="ir-modal-back" data-close></div><div class="ir-win">'
        . '<div class="ir-win-bar"><span class="ir-win-dots"><i></i><i></i><i></i></span><span>' . ir_t('c_win') . ' · <span id="irMNum"></span></span><button class="ir-win-x" type="button" data-close data-snd="none" aria-label="Chiudi">' . ir_icon('close') . '</button></div>'
        . '<div class="ir-win-body"><div class="ir-m-head"><img id="irMImg" alt=""><div><div class="ir-artist" id="irMArtist"></div><h3 class="ir-ttl" id="irMTitle" style="font-size:clamp(26px,4vw,38px)"></h3><div class="ir-ver" id="irMVer"></div></div></div>'
        . '<div class="ir-m-det" id="irMDet"></div>' // 4.26.51: dettagli del brano (anno, genere, versione) come una scheda
        . '<span class="ir-m-label">' . ir_t('c_label') . '</span><div class="ir-m-text" id="irMText" lang="it"></div>'
        . '<div class="ir-m-box is-emo" id="irMEmo" hidden><span class="ir-m-box-k">' . ir_t('c_emo') . '</span><div class="ir-m-box-t"></div></div>'
        . '<div class="ir-m-box is-oggi" id="irMOggi" hidden><span class="ir-m-box-k">' . ir_t('c_oggi') . '</span><div class="ir-m-box-t"></div></div>'
        . '<div class="ir-m-box is-short" id="irMShort" hidden><span class="ir-m-box-k">🎬 Lo Short di questo brano</span><button class="ir-m-short" type="button" data-snd="open"><span class="ir-m-short-img"><img alt="" loading="lazy"><span class="ir-short-play">' . ir_icon('play') . '</span></span><span class="ir-m-short-t"><b>Guarda lo Short</b><span>La storia della canzone in meno di un minuto, dal canale YouTube.</span></span></button></div>'
        . '<div class="ir-m-actions"><button class="ir-arrow" id="irMPrev" type="button" aria-label="Precedente">' . ir_icon('left') . '</button>'
        . '<button class="ir-btn" id="irMPlay" type="button" data-snd="play">' . ir_icon('play') . ir_t('c_play') . '</button>'
        . '<button class="ir-arrow" id="irMNext" type="button" aria-label="Successiva">' . ir_icon('right') . '</button></div>'
        . '<div class="ir-m-share"><button class="ir-share-btn" id="irMShare" type="button" data-snd="click">' . ir_icon('share') . ir_t('sh_btn') . '</button>'
        . '<a class="ir-share-btn ir-year-btn" id="irMYear" href="#" hidden data-snd="play">' . ir_icon('tape') . '<span></span></a>' // 4.26.34: dal brano all'anno di Amarcord
        . (ir_settings()['lyr_on'] ? '<a class="ir-share-btn ir-lyr-btn" id="irMLyr" href="https://www.musixmatch.com/" target="_blank" rel="noopener noreferrer nofollow" data-snd="click" title="Il testo su Musixmatch o Genius, siti con le licenze degli editori">' . ir_icon('text') . ir_t('ly_btn') . '</a>' : '') . '</div></div></div></div>'
        . (function_exists('ir_cmt_html') ? ir_cmt_html() : '') // 4.26.143
        . (function_exists('ir_sh_modal_html') ? ir_sh_modal_html() : '') // 4.26.150: finestra dello Short
        . '<div class="ir-fixed ir-toast" id="irToast" role="status" aria-live="polite"></div>';
}

/* ---------- pagina di un genere ---------- */
/** Una cassetta della fila in alto. */
function ir_sib_html($url, $p, $on, $label, $n = null, $short = '') {
    $l = $short !== '' ? '<span class="ir-sib-lf">' . esc_html($label) . '</span><span class="ir-sib-ls">' . esc_html($short) . '</span>' : esc_html($label);
    return '<a class="ir-sib' . ($on ? ' is-on' : '') . '" href="' . esc_url($url) . '" style="--c:' . esc_attr($p['color']) . '"' . ($on ? ' aria-current="page"' : '') . ' title="' . esc_attr($label) . '">'
        . ir_cassette($p['cassetta'], $p['ink'], $p['num']) . '<span class="ir-sib-l">' . $l . '</span></a>';
}
/** Fila di cassette in alto in un genere con i decenni: Tutti · ’80 · ’90 · 2000 (+ pagine collegate, es. Live Party). $on = '' (tutti), decennio o chiave pagina. */
function ir_dec_strip($hub, $decs, $on, $all) {
    $n = ['' => count($all)];
    foreach ($all as $t) { $d = ir_dec_of($t['y'], $decs); if ($d !== '') $n[$d] = ($n[$d] ?? 0) + 1; }
    $o = '<nav class="ir-sibs ir-sibs-dec" id="irSibs" aria-label="Decenni"><div class="ir-wrap ir-sibs-in">';
    $o .= ir_sib_html($hub['url'], $hub, $on === '', ir_t('g_all'), $n[''], 'Tutti');
    foreach ($decs as $d) { $v = ir_dec_page($hub, $d); $o .= ir_sib_html($v['url'], $v, $on === $d, $v['cassetta'], $n[$d] ?? 0, $v['b']); }
    foreach (ir_children($hub['key']) as $k => $p) $o .= ir_sib_html($p['url'], $p, $on === $k, $p['cassetta'] ?: $p['nome'], count(ir_get_tracks($k)), $p['b'] !== '' ? $p['b'] : $p['nome']);
    $o .= '</div>';
    // 4.25.13: barra sottile dentro la fila fissa delle cassette: dice in che genere (e decennio) ci si trova
    if ($on === '') $lab = 'Tutti i decenni';
    elseif (in_array($on, $decs, true)) $lab = $on === '2000' ? 'Anni 2000' : 'Anni ’' . $on;
    else { $cp = ir_page($on); $lab = $cp ? ($cp['cassetta'] ?: $cp['nome']) : ''; }
    $bc = $hub['color'];
    if ($on !== '' && in_array($on, $decs, true)) { $dp = ir_dec_page($hub, $on); if (!empty($dp['color'])) $bc = $dp['color']; }
    elseif ($on !== '' && !empty($cp['color'])) $bc = $cp['color'];
    return $o . '<div class="ir-gbanner" style="--c:' . esc_attr($bc) . '"><i aria-hidden="true"></i><b>' . esc_html($hub['nome']) . '</b>' . ($lab !== '' ? '<span>' . esc_html($lab) . '</span>' : '') . '</div></nav>';
}
function ir_render_chart($key) {
    $page = ir_page($key);
    $tracks = ir_full_titles($key, ir_get_tracks($key)); // 4.26.124: titoli interi in Live Party
    $lrHtml = ''; $lrCur = null; $nAll = count($tracks);
    if (ir_is_live_page($key) && function_exists('ir_lr_view')) list($lrHtml, $tracks, $lrCur) = ir_lr_view($page, $tracks); // 4.26.125: raccolte
    $view = $page; $strip = '';
    $decs = ir_page_decs($page);
    $hub = ($page['parent'] !== '') ? ir_page($page['parent']) : null;
    if ($decs) {
        // genere con i decenni: senza ?dec tutti i brani, con ?dec=80 solo quelli degli anni '80
        $all = $tracks;
        $dec = isset($_GET['dec']) ? preg_replace('/\D/', '', (string) wp_unslash($_GET['dec'])) : '';
        if ($dec === '60' && !in_array('60', $decs, true)) $dec = '70'; // vecchi link: il '60 senza cassetta sua sta nel '70
        if (!in_array($dec, $decs, true)) $dec = '';
        if ($dec !== '') {
            $tracks = array_values(array_filter($all, function ($t) use ($dec, $decs) { return ir_dec_of($t['y'], $decs) === $dec; }));
            $view = ir_dec_page($page, $dec);
        }
        $strip = ir_dec_strip($page, $decs, $dec, $all);
        if ($dec === '') $strip = str_replace('class="ir-sibs ir-sibs-dec"', 'class="ir-sibs ir-sibs-dec is-all"', $strip);
    } elseif ($hub && ($hdecs = ir_page_decs($hub))) {
        // pagina collegata a un genere (es. House Live Party): stessa fila di cassette, con questa accesa
        $strip = ir_dec_strip($hub, $hdecs, $key, ir_get_tracks($hub['key']));
    } elseif ($hub) {
        $sib = ir_children($page['parent']);
        if (count($sib) > 1) {
            $strip = '<nav class="ir-sibs" id="irSibs" aria-label="Cassette"><div class="ir-wrap ir-sibs-in">';
            foreach ($sib as $k => $p) $strip .= ir_sib_html($p['url'], $p, $k === $key, $p['cassetta'] ?: $p['nome']);
            $strip .= '</div></nav>';
        }
    }
    $years = array_filter(array_map('intval', wp_list_pluck($tracks, 'y')));
    $artists = count(array_unique(array_map('mb_strtolower', wp_list_pluck($tracks, 'a'))));
    $foot = ir_t('g_deck', ['n' => count($tracks), 'anni' => $years ? min($years) . '–' . max($years) : '', 'artisti' => $artists]);
    $actions = '<button class="ir-btn" id="irPlayAll" type="button" data-snd="play">' . ir_icon('play') . ir_t('g_play') . '</button>'
        . '<a class="ir-line" href="#brani">' . ir_t('g_link') . '</a>'; // 4.26.69: tolto "Shuffle" (Andrea: basta Ascolta; per mescolare c'è il tasto del lettore)
    $lrModal = '';
    if ($lrCur && trim((string) ($lrCur['desc'] ?? '')) !== '') { // 4.26.129: "La storia" della raccolta accanto ai brani
        $actions .= '<button type="button" class="ir-line ir-st-open" data-modal="irSt-lr" aria-haspopup="dialog">' . esc_html(ir_t('st_link', ['nome' => $lrCur['nome']])) . '</button>';
        $lrModal = ir_story_modal(array_merge($page, ['key' => 'lr', 'nome' => $lrCur['nome'], 'storia' => esc_html($lrCur['desc']), 'storia_t' => $lrCur['nome']]), 'irSt-lr');
    }
    $actions .= ir_spotify_btn($view);
    if (function_exists('ir_auto_btn')) $actions .= ir_auto_btn(($decs && !empty($dec)) ? $key . ':' . $dec : $key, $tracks); // 4.26.119: "Ascolta in auto"
    if ($lrCur) { // 4.26.142 (Andrea): nella raccolta il titolo grande è il nome della raccolta; Live Party va nella riga piccola e nel percorso
        $strip = preg_replace('~(<div class="ir-gbanner"[^>]*>.*?)(</div></nav>)$~s', '$1<span>' . esc_html($lrCur['nome']) . '</span>$2', $strip, 1);
        $view = array_merge($view, ['eyebrow' => trim(($view['eyebrow'] !== '' ? $view['eyebrow'] : ($view['nome'] ?? 'Live Party'))), 'a' => $lrCur['nome'], 'b' => '', 'lede' => '']);
    }
    $compact = $strip !== '' && !($decs && $view === $page);
    if ($compact) {
        // un decennio (es. Dance '80) o una pagina collegata: cassette in alto e subito l'elenco dei brani
        $o = ir_open($key, $view) . $strip;
        $o .= '<main class="ir-wrap ir-list-head" id="brani"><div class="ir-lh-txt"><p class="ir-kicker">' . esc_html($view['eyebrow'] !== '' ? $view['eyebrow'] : ir_t('g_kicker')) . '</p>'
            . '<h1 class="ir-lh-title' . ($lrCur ? ' ir-lr-title' : '') . '">' . esc_html($view['a']) . ($view['b'] !== '' ? ' <em>' . esc_html($view['b']) . '</em>' : '')
            . (($lrCur && ($lrImg = ir_lr_img($lrCur, 'medium'))) ? ' <img class="ir-lr-tlogo" src="' . esc_url($lrImg) . '" alt="' . esc_attr($lrCur['nome']) . '" decoding="async">' : '') // 4.26.141: logo della raccolta accanto a "Live Party"
            . ' <small>· ' . esc_html(ir_t('r_n', ['n' => ($lrHtml !== '' && !$lrCur) ? $nAll : count($tracks)])) . '</small></h1>'
            . ($view['lede'] !== '' ? '<p class="ir-lh-lede">' . esc_html($view['lede']) . '</p>' : '') . '</div>'
            . ($tracks ? '<div class="ir-actions ir-lh-act">' . $actions . '</div>' : '') . '</main>';
        $o .= $lrHtml . '<section class="ir-wrap ir-section ir-list-sec">';
        $o .= $tracks ? '<div class="ir-cards" id="irList">' . ir_cards_html($tracks) . '</div>' . ir_playlist_ld($view, $tracks) : ($lrHtml !== '' && !$lrCur ? '' : '<p class="ir-intro">' . ir_t('g_empty') . '</p>');
        $o .= '</section>' . $lrModal;
        return $o . ir_close(['mode' => 'chart', 'tracks' => $tracks]);
    }
    // 4.26.92: sul telefono il pulsante dice sempre "La storia" (uguale in tutti i generi); sul computer resta la scritta scelta
    $stFull = $page['st_lbl'] !== '' ? $page['st_lbl'] : ir_t('st_link', ['nome' => $page['nome']]);
    $stShort = ir_t('st_link', ['nome' => $page['nome']]);
    $actions .= '<button type="button" class="ir-line ir-st-open ir-st-main" data-modal="irSt-' . esc_attr($key) . '" aria-haspopup="dialog">'
        . ($stShort !== $stFull ? '<span class="ir-st-full">' . esc_html($stFull) . '</span><span class="ir-st-short">' . esc_html($stShort) . '</span>' : esc_html($stFull)) . '</button>';
    // 4.26.47: nella pagina del genere "Ascolta" sta accanto al titolo, gli altri pulsanti sotto
    $playBtn = '<button class="ir-btn" id="irPlayAll" type="button" data-snd="play">' . ir_icon('play') . ir_t('g_play') . '</button>';
    $o = ir_open($key, $page) . $strip . ir_hero($page, str_replace($playBtn, '', $actions), $foot, '', $tracks ? str_replace('class="ir-btn"', 'class="ir-btn ir-h1-play"', $playBtn) : '');
    $o .= '<main class="ir-wrap ir-section" id="brani"><p class="ir-kicker">' . ir_t('g_kicker') . '</p><h2 class="ir-h2">' . ir_title('g_title', ['n' => count($tracks)]) . '</h2>';
    $o .= $tracks ? '<p class="ir-intro">' . ir_t('g_intro') . '</p><div class="ir-cards" id="irList">' . ir_cards_html($tracks) . '</div>' . ir_playlist_ld($page, $tracks) : '<p class="ir-intro">' . ir_t('g_empty') . '</p>';
    $o .= '</main>' . ir_story_modal($page, 'irSt-' . $key);
    return $o . ir_close(['mode' => 'chart', 'tracks' => $tracks]);
}

/** Cassetta-link verso una pagina, con il numero di brani. */
function ir_page_tape($k, $p, $label, $desc = '', $count = '', $onTape = false) {
    if ($onTape) // 4.26.34 (Home): niente scritte sotto, nome e frase sono scritti direttamente sulla cassetta
        // 4.26.56: le bobine sono due livelli a parte sopra il disegno: girano con la scheda grafica, sempre fluide
        return '<a class="ir-tape-wrap ir-tape-only" href="' . esc_url($p['url']) . '" style="--c:' . esc_attr($p['color']) . '" aria-label="' . esc_attr($label . ($desc !== '' ? ' – ' . $desc : '')) . '">'
            . '<span class="ir-cas-box">' . ir_cassette($p['cassetta'], $p['ink'], $p['num'], $desc) . ir_hubx(230) . ir_hubx(410) . '</span></a>';
    $cap = '<div class="ir-cap-txt"><span class="ir-cap-k">' . esc_html($label) . '</span>' . ($desc !== '' ? '<p class="ir-cap-d">' . esc_html($desc) . '</p>' : '') . '</div>'
        . '<div class="ir-cap-side">' . ($count !== '' ? '<span class="ir-cap-n">' . $count . '</span>' : '') . '<span class="ir-go">' . ir_icon('play') . '</span></div>';
    return '<a class="ir-tape-wrap" href="' . esc_url($p['url']) . '" style="--c:' . esc_attr($p['color']) . '">' . ir_cassette($p['cassetta'], $p['ink'], $p['num'])
        . '<div class="ir-tape-cap">' . $cap . '</div></a>';
}
/** 4.26.56: bobina della cassetta come livello HTML a parte (rotazione fluida sulla scheda grafica). */
function ir_hubx($x) {
    $sp = '';
    for ($i = 0; $i < 6; $i++) $sp .= '<rect x="-2.3" y="-12.5" width="4.6" height="5.6" rx="1" fill="#dcdad4" transform="rotate(' . ($i * 60) . ')"/>';
    return '<span class="ir-hubx" aria-hidden="true" style="left:' . round(($x - 30) / 640 * 100, 3) . '%;top:' . round((223 - 30) / 410 * 100, 3) . '%"><svg viewBox="-30 -30 60 60">'
        . '<circle r="29" fill="rgba(235,235,230,.42)" stroke="rgba(110,110,110,.5)" stroke-width="1.6"/><circle r="23" fill="rgba(255,255,255,.22)" stroke="rgba(140,140,140,.45)" stroke-width="1"/>'
        . '<circle r="14.5" fill="#1a1a1a" stroke="#4a4a4a" stroke-width="1.1"/>' . $sp . '<circle r="5" fill="#dcdad4"/></svg></span>';
}
/** "100 brani" -> "<b>100</b> brani" (numero in stile LED). */
function ir_count_html($key, $n) {
    $txt = ir_t($key, ['n' => $n]);
    return preg_replace('/(\d+)/', '<b>$1</b>', $txt, 1);
}

/* ---------- home ---------- */
function ir_render_home($page = null) {
    if (!$page) $page = ir_home_page();
    if (!$page) $page = array_merge(ir_page_fields(), ['key' => 'home', 'tipo' => 'home', 'nome' => 'Home', 'a' => 'Infinite', 'b' => 'Rhythms']);
    $tracks = ir_get_tracks();
    $st = ir_settings();
    $actions = '<span class="ir-onair"><button class="ir-btn ir-oa" id="irRadio" type="button" data-snd="play" aria-label="' . esc_attr(wp_strip_all_tags(ir_t('h_radio'))) . '"><span class="ir-oa-led">' . ir_t('h_onair') . '</span>' . ir_oa_lbl() . '</button><span class="ir-onair-sub">' . ir_t('h_radio_sub') . '</span></span>';
    $o = ir_open($page['key'], $page) . ir_hero($page, $actions, ir_t('h_deck', ['n' => count($tracks), 'artisti' => '']));
    $sec = function ($id, $k, $body, $extra = '') { return '<section class="ir-wrap ir-section"' . ($id ? ' id="' . $id . '"' : '') . '><p class="ir-kicker">' . ir_t($k . '_k') . '</p><h2 class="ir-h2">' . ir_title($k . '_t') . '</h2>' . $extra . $body . '</section>'; };

    $qaSec = function () use ($sec) { $b = function_exists('ir_qa_section') ? ir_qa_section() : ''; return $b !== '' ? $sec('quegli-anni', 'h_qa', $b) : ''; };

    // brano del giorno: 4.26.227 (Andrea) solo brani scelti da lui (scelta per data o la sua scaletta, pannello → Il brano del giorno), mai a caso
    $feature = null;
    if (function_exists('ir_bdg_pick') && ($bp = ir_bdg_pick())) foreach ($tracks as $i => $t) if ((int) $t['p'] === $bp) { $feature = $i; break; }

    foreach (ir_home_sections() as $s => $on) {
        if (!$on) continue;
        switch ($s) {
            case 'resume': // riempita dal browser solo per chi è già stato sul sito
                $o .= '<section class="ir-wrap ir-resume" id="irResume" hidden></section>';
                break;
            case 'cassette':
                $counts = [];
                foreach ($tracks as $t) $counts[$t['g']] = (isset($counts[$t['g']]) ? $counts[$t['g']] : 0) + 1;
                $tapes = '';
                foreach (ir_pages() as $k => $p) {
                    if (empty($p['home']) || $p['tipo'] === 'home') continue;
                    $n = 0;
                    if ($p['tipo'] === 'raccolta') $n = ir_count_tracks($k);
                    else $n = isset($counts[$k]) ? $counts[$k] : 0;
                    $tapes .= ir_page_tape($k, $p, $p['cassetta'] !== '' ? $p['cassetta'] : $p['nome'], $p['desc'], $n ? ir_count_html('h_tapes_n', $n) : '', true);
                }
                $o .= $sec('cassette', 'h_tapes', '<div class="ir-tapes ir-tapes-rail">' . $tapes . '</div>', '<p class="ir-intro">' . ir_t('h_tapes_i') . '</p>');
                // 4.26.103: sul telefono la scritta sopra il titolo e il titolo stanno qui, sotto "Le mie cassette" (in alto c'è subito la cassetta); sul computer restano in alto
                $pay = $GLOBALS['ir_home_pay'] ?? null;
                $payM = $pay ? '<div class="ir-home-pay-m">' . ($pay['e'] !== '' ? '<p class="ir-hpm-e">' . esc_html($pay['e']) . '</p>' : '') . '<p class="ir-hpm-t">' . $pay['t'] . '</p></div>' : '';
                // 4.26.199: "Tutto di quegli anni" va attaccato alle cassette, così sul telefono si vede già nella prima schermata; la frase viene dopo
                $hk = array_keys(array_filter(ir_home_sections())); $ci = array_search('cassette', $hk, true);
                if (($hk[$ci + 1] ?? '') === 'quegli') { $o .= $qaSec(); $qaDone = true; }
                if (!empty($GLOBALS['ir_home_rest']) || $payM !== '') $o .= '<section class="ir-wrap ir-home-rest">' . $payM . (!empty($GLOBALS['ir_home_rest']) ? '<p class="ir-home-rest-t" lang="it">' . esc_html($GLOBALS['ir_home_rest']) . '</p>' : '') . '</section>';
                break;
            case 'quegli':
                if (empty($qaDone)) $o .= $qaSec();
                break;
            case 'feature':
                // 4.26.38: "Oggi" = brano del giorno + artista del giorno nello stesso riquadro
                $hs = ir_home_sections();
                $art = (!empty($hs['artist']) && empty($artShown) && function_exists('ir_art_home_section')) ? ir_art_home_section($tracks) : '';
                if ($feature !== null || $art !== '') {
                    $artDone = true;
                    $o .= $sec('oggi', 'h_oggi', '<div class="ir-oggi">' . ($feature !== null ? '<div class="ir-oggi-song"><p class="ir-oggi-lbl">' . ir_t('h_oggi_song') . '</p><div class="ir-feature" id="irFeature"></div></div>' : '')
                        . ($art !== '' ? '<div class="ir-oggi-art"><p class="ir-oggi-lbl">' . ir_t('h_oggi_art') . '</p>' . $art . '</div>' : '') . '</div>', '<p class="ir-intro">' . ir_t('h_oggi_i') . '</p>');
                }
                break;
            case 'feature_old':
                if ($feature !== null) { list($fa, $fb) = ir_split_first(ir_t('h_feat_i')); $o .= $sec('', 'h_feat', '<div class="ir-feature" id="irFeature"></div>' . ($fb !== '' ? '<p class="ir-intro ir-intro-after">' . $fb . '</p>' : ''), '<p class="ir-intro">' . $fa . '</p>'); }
                break;
            case 'artist':
                if (!empty($artDone)) break;
                $artShown = true;
                $art = function_exists('ir_art_home_section') ? ir_art_home_section($tracks) : '';
                if ($art !== '') $o .= $sec('artista', 'h_art', $art);
                break;
            case 'shorts': // 4.26.150: gli ultimi Shorts del canale (nascosta se non ce ne sono)
                $shr = function_exists('ir_sh_home_row') ? ir_sh_home_row() : '';
                if ($shr !== '') $o .= $sec('shorts', 'h_shorts', $shr, '<p class="ir-intro">' . ir_t('h_shorts_i') . '</p>');
                break;
            case 'decades':
                $o .= $sec('decenni', 'h_dec', '<div class="ir-decs ir-decs3" id="irDecades"></div>', '<p class="ir-intro">' . ir_t('h_dec_i') . '</p>');
                break;
            case 'anniv':
                $o .= '<div id="irAnnWrap" hidden>' . $sec('', 'h_ann', '<div class="ir-ann" id="irAnniv"></div>', '<div class="ir-sec-head"><p class="ir-intro">' . ir_t('h_ann_i') . '</p><button class="ir-btn ir-btn-sm" type="button" id="irAnnAll" data-snd="play">' . ir_icon('play') . ir_t('h_ann_all') . '</button></div>') . '</div>';
                break;
            case 'picks':
                $has = false; foreach ($tracks as $t) if (!empty($t['k'])) { $has = true; break; }
                if ($has) $o .= $sec('', 'h_pick', '<div class="ir-cards" id="irPicks"></div>', '<p class="ir-intro">' . ir_t('h_pick_i') . '</p>');
                break;
            case 'loved':
                if (function_exists('ir_likes_all') && ir_likes_all()) $o .= '<div id="irLovedWrap">' . $sec('', 'h_love', '<div class="ir-cards" id="irLoved"></div>', '<p class="ir-intro">' . ir_t('h_love_i') . '</p>') . '</div>';
                break;
            case 'muro':
                if (function_exists('ir_muro_section')) $o .= $sec('ricordi', 'h_muro', ir_muro_section(), '<p class="ir-intro">' . ir_t('h_muro_i') . '</p>');
                break;
            case 'campioni':
                if (function_exists('ir_gq_home_section') && ($cs = ir_gq_home_section()) !== '') $o .= '<div id="irChampsWrap" hidden>' . $sec('campioni', 'h_camp', $cs, '<p class="ir-intro">' . ir_t('h_camp_i') . '</p>') . '</div>';
                break;
            case 'voti':
                if (function_exists('ir_voti_section')) $o .= $sec('voti', 'h_voti', ir_voti_section(), '<p class="ir-intro">' . ir_t('h_voti_i') . '</p>');
                break;
            case 'ricordo':
                $paras = preg_split('~(?<=</p>)\s*~', trim(wpautop($st['chi_sono'])), -1, PREG_SPLIT_NO_EMPTY);
                $rest = implode("\n", array_slice($paras, 1));
                if ($st['ricordo_on'] && trim(wp_strip_all_tags($st['ricordo'])) !== '') $rest .= '<h3>' . ir_t('h_mem_k2') . '</h3>' . wpautop($st['ricordo']);
                $diz = '<p class="ir-diz-link">' . ($st['cs_url'] ? '<a class="ir-btn ir-btn-sm" href="' . esc_url($st['cs_url']) . '">' . ir_t('cs_more') . '</a> ' : '') . ($st['diz_url'] ? '<a class="ir-line" href="' . esc_url($st['diz_url']) . '">' . ir_t('dz_link') . '</a>' : '') . '</p>';
                if ($paras) $o .= $sec('chi-sono', 'h_mem', ir_story_window(ir_t('h_mem_win'), $paras[0], $rest, ir_t('h_mem_more'), ir_t('h_mem_less')) . $diz);
                break;
        }
    }

    // per alleggerire la pagina le curiosità (tranne quella del giorno) si caricano solo quando le apri
    foreach ($tracks as $i => &$t) { if ($i !== $feature) { if ($t['c'] === '') $t['p'] = 0; $t['c'] = ''; } }
    unset($t);
    return $o . ir_close(['mode' => 'home', 'tracks' => $tracks, 'feature' => $feature]);
}

/* ---------- pagina raccolta (es. Dance con i tre decenni) ---------- */
function ir_render_collection($key) {
    $page = ir_page($key);
    $st = ir_settings();
    $subs = ir_subhubs($key); $modals = ''; $mix = [];
    if ($subs) {
        // Electronic: "In the mix" (brani a caso da tutte le cassette) e le storie di ogni genere
        foreach ($subs as $k => $p) $mix = array_merge($mix, ir_hub_tracks($k));
        $actions = '<button class="ir-btn" id="irShuffleAll" type="button" data-snd="play"' . ($mix ? '' : ' disabled') . '>' . ir_icon('shuffle') . ir_t('rs_btn') . '</button>';
        $links = '';
        foreach ($subs as $k => $p) {
            $links .= '<button type="button" class="ir-line ir-st-open" data-modal="irSt-' . esc_attr($k) . '" aria-haspopup="dialog" style="--c:' . esc_attr($p['color']) . '">' . esc_html($p['st_lbl'] !== '' ? $p['st_lbl'] : ir_t('rs_story', ['nome' => $p['nome']])) . '</button>';
            $modals .= ir_story_modal($p, 'irSt-' . $k);
        }
        $actions .= '<span class="ir-st-links">' . $links . '</span>';
    } else {
        $actions = '<a class="ir-btn" href="#decenni" data-snd="play">' . ir_icon('play') . ir_t('r_btn') . '</a>';
        if ($page['parent'] === '') { // Dance e House: la storia si apre da Electronic
            $actions .= '<button type="button" class="ir-line ir-st-open" data-modal="irSt-' . esc_attr($key) . '" aria-haspopup="dialog">' . esc_html($page['st_lbl'] !== '' ? $page['st_lbl'] : ir_t('st_link', ['nome' => $page['nome']])) . '</button>';
            $modals .= ir_story_modal($page, 'irSt-' . $key);
        }
    }
    $actions .= ir_spotify_btn($page);
    // cassette fisse in alto anche per le raccolte dentro un'altra raccolta (es. Dance e House dentro Electronic)
    $strip = '';
    if ($page['parent'] !== '') {
        $sib = ir_subhubs($page['parent']);
        if (count($sib) > 1) {
            $strip = '<nav class="ir-sibs" id="irSibs" aria-label="Cassette"><div class="ir-wrap ir-sibs-in">';
            foreach ($sib as $k => $p) $strip .= '<a class="ir-sib' . ($k === $key ? ' is-on' : '') . '" href="' . esc_url($p['url']) . '" style="--c:' . esc_attr($p['color']) . '"' . ($k === $key ? ' aria-current="page"' : '') . ' title="' . esc_attr($p['nome']) . '">' . ir_cassette($p['cassetta'], $p['ink'], $p['num']) . '<span class="ir-sib-l">' . esc_html($p['cassetta'] ?: $p['nome']) . '</span></a>';
            $strip .= '</div></nav>';
        }
    }
    $o = ir_open($key, $page) . $strip;
    $tot = 0; $tapes = ''; $kids = ir_children($key);
    foreach (ir_subhubs($key) as $k => $p) {
        $n = ir_count_tracks($k); $tot += $n;
        $tapes .= ir_page_tape($k, $p, $p['cassetta'] !== '' ? $p['cassetta'] : $p['nome'], $p['desc'] !== '' ? $p['desc'] : $p['nome'], ir_count_html('r_n', $n));
    }
    foreach ($kids as $k => $p) {
        $tr = ir_get_tracks($k); $tot += count($tr);
        $tapes .= ir_page_tape($k, $p, $p['lato'] !== '' ? $p['lato'] : $p['cassetta'], $p['desc'] !== '' ? $p['desc'] : $p['nome'], ir_count_html('r_n', count($tr)));
    }
    $o .= ir_hero($page, $actions, ir_t('r_deck', ['c' => count($kids) + count(ir_subhubs($key)), 'n' => $tot]));
    $px = (ir_subhubs($key) && !$kids) ? 'rs_' : 'r_';
    $o .= '<main><section class="ir-wrap ir-section" id="decenni"><p class="ir-kicker">' . ir_t($px . 'k') . '</p><h2 class="ir-h2">' . ir_title($px . 't') . '</h2>'
        . '<p class="ir-intro">' . ir_t($px . 'i') . '</p><div class="ir-tapes">' . $tapes . '</div></section>';
    $o .= '</main>' . $modals;
    if ($mix) {
        foreach ($mix as &$t) { if ($t['c'] === '') $t['p'] = 0; $t['c'] = ''; }
        unset($t);
        return $o . ir_close(['mode' => 'anno', 'tracks' => $mix, 'nplay' => count($mix)]);
    }
    return $o . ir_close(['mode' => 'dance', 'tracks' => []]);
}

/** Finestra "La storia" di una pagina genere/raccolta (testo dal pannello: Pagine e menu → pagina → La storia). */
function ir_story_section($page) {
    $st = ir_settings();
    $html = trim((string) $page['storia']);
    $title = trim((string) $page['storia_t']);
    if ($html === '' && $page['key'] === 'dance') { $html = $st['storia']; if ($title === '') $title = $st['storia_titolo']; } // testo già scritto per la Dance
    if ($title === '') $title = ir_t('st_title', ['nome' => $page['nome']]);
    if ($html === '') { $intro = '<p>' . esc_html(ir_t('st_soon', ['nome' => $page['nome']])) . '</p>'; $more = ''; }
    else {
        $blocks = preg_split('~(?=<h3)~', trim(wpautop($html)), -1, PREG_SPLIT_NO_EMPTY);
        $first = array_shift($blocks);
        $paras = preg_split('~(?<=</p>)\s*~', $first, 2, PREG_SPLIT_NO_EMPTY);
        $intro = $paras[0]; $more = (isset($paras[1]) ? $paras[1] : '') . implode("\n", $blocks);
    }
    return '<section class="ir-wrap ir-section" id="storia"><p class="ir-kicker">' . ir_t('st_k') . '</p><h2 class="ir-h2">' . esc_html($title) . '</h2>'
        . ir_story_window(sanitize_title($title) . '.txt', $intro, $more, ir_t('r_more'), ir_t('r_less'), 'irStoria') . '</section>';
}

/** Pulsante "Ascolta in sottofondo su Spotify" (se la pagina o la sua raccolta ha la playlist). */
function ir_spotify_btn($page) {
    $u = (string) ($page['spotify'] ?? '');
    if ($u === '' && !empty($page['parent']) && ($pp = ir_page($page['parent']))) $u = (string) ($pp['spotify'] ?? '');
    if ($u === '') return '';
    return '<a class="ir-line ir-spot-link" href="' . esc_url($u) . '" target="_blank" rel="noopener">' . ir_icon('spotify') . ir_t('sp_btn') . '</a>';
}

/** Tutti i brani di una raccolta (e delle sue cassette). */
function ir_hub_tracks($key, $depth = 0) {
    $out = [];
    if ($depth > 3) return $out;
    foreach (ir_children($key) as $k => $p) $out = array_merge($out, ir_get_tracks($k));
    foreach (ir_subhubs($key) as $k => $p) $out = array_merge($out, ir_hub_tracks($k, $depth + 1));
    return $out;
}

/** Finestra a tutto schermo con la storia di un genere: si apre dal link, si chiude con la X. */
function ir_story_modal($page, $id) {
    $st = ir_settings();
    $html = trim((string) $page['storia']);
    $title = trim((string) $page['storia_t']);
    if ($html === '' && $page['key'] === 'dance') { $html = $st['storia']; if ($title === '') $title = $st['storia_titolo']; }
    if ($title === '') $title = ir_t('st_title', ['nome' => $page['nome']]);
    $body = $html === '' ? '<p>' . esc_html(ir_t('st_soon', ['nome' => $page['nome']])) . '</p>' : wp_kses_post(wpautop($html));
    return '<div class="ir-fixed ir-artmodal ir-stmodal" id="' . esc_attr($id) . '" role="dialog" aria-modal="true" aria-label="' . esc_attr($title) . '" hidden style="--ir-accent:' . esc_attr($page['color']) . '"><div class="ir-artmodal-bg" data-art-close></div>'
        . '<div class="ir-win ir-artmodal-win"><div class="ir-win-bar"><span class="ir-win-dots"><i></i><i></i><i></i></span><span>' . esc_html(sanitize_title($title)) . '.txt</span>'
        . '<button type="button" class="ir-artmodal-x" data-art-close aria-label="' . esc_attr(ir_t('ad_close')) . '">' . ir_icon('close') . '</button></div>'
        . '<div class="ir-win-body ir-artmodal-body"><p class="ir-art-today">' . esc_html($page['nome']) . '</p><h3 class="ir-art-name">' . esc_html($title) . '</h3><div class="ir-artmodal-text">' . $body . '</div></div></div></div>';
}

/** 4.26.124 (richiesta di Andrea): in House → Live Party il titolo si vede tutto, uguale al titolo del video su YouTube
    (anche su più righe, senza dividerlo in artista e titolo). Il titolo vero si chiede a YouTube con la chiave delle Impostazioni
    e si tiene nel brano (_ir_yt_t); si riaggiorna una volta a settimana. Se YouTube non risponde: artista - titolo. */
function ir_full_titles($key, $tracks) {
    if (!$tracks || !in_array($key, ir_full_title_pages(), true)) return $tracks;
    $pids = array_values(array_filter(array_map('intval', wp_list_pluck($tracks, 'p'))));
    if ($pids) update_meta_cache('post', $pids);
    $have = []; $miss = [];
    foreach ($tracks as $t) { $f = !empty($t['p']) ? (string) get_post_meta($t['p'], '_ir_yt_t', true) : ''; if ($f !== '') $have[$t['id']] = $f; else $miss[] = $t; }
    $key_yt = trim((string) (ir_settings()['yt_key'] ?? ''));
    $fresh = (bool) get_transient('ir_ytt_ok_' . $key);
    $ask = $fresh ? $miss : $tracks; // nuovi brani subito, tutti gli altri una volta a settimana (se cambi il titolo su YouTube)
    if ($key_yt !== '' && $ask && !get_transient('ir_ytt_wait')) {
        $ok = true; $byv = [];
        foreach ($ask as $t) if (!empty($t['p'])) $byv[$t['id']][] = (int) $t['p'];
        foreach (array_slice(array_chunk(array_keys($byv), 50), 0, 6) as $ids) {
            $r = wp_remote_get('https://www.googleapis.com/youtube/v3/videos?' . http_build_query(['part' => 'snippet', 'id' => implode(',', $ids), 'fields' => 'items(id,snippet/title)', 'key' => $key_yt]), ['timeout' => 8]);
            $j = is_wp_error($r) ? null : json_decode(wp_remote_retrieve_body($r), true);
            if (!is_array($j) || !isset($j['items'])) { $ok = false; break; }
            foreach ($j['items'] as $it) {
                $v = (string) ($it['id'] ?? ''); $tt = trim(sanitize_text_field((string) ($it['snippet']['title'] ?? '')));
                if ($tt === '' || empty($byv[$v])) continue;
                foreach ($byv[$v] as $pid) update_post_meta($pid, '_ir_yt_t', wp_slash($tt));
                $have[$v] = $tt;
            }
        }
        if ($ok) set_transient('ir_ytt_ok_' . $key, 1, WEEK_IN_SECONDS); else set_transient('ir_ytt_wait', 1, 6 * HOUR_IN_SECONDS);
    }
    foreach ($tracks as &$t) {
        $f = $have[$t['id']] ?? '';
        if ($f === '') { // di riserva: artista - titolo (versione)
            $a = trim((string) $t['a']); $tt = trim((string) $t['t']);
            $f = ($a === '' || mb_stripos($tt, $a) !== false) ? $tt : $a . ' - ' . $tt;
            if ($t['v'] !== '' && mb_stripos($f, $t['v']) === false) $f .= ' (' . $t['v'] . ')';
        }
        $f = trim(preg_replace('~^\s*\[[^\]]{1,60}\]\s*[-–—:|·]?\s*~u', '', $f)) ?: $f; // 4.26.143 (Andrea): senza "[Angels Of Love]" e simili all'inizio
        $t['t'] = trim(preg_replace('~^\s*\[[^\]]{1,60}\]\s*[-–—:|·]?\s*~u', '', (string) $t['t'])) ?: $t['t']; // anche nel lettore
        $t['f'] = $f; $t['c'] = ''; // niente "Lo sapevi che…" nei live set
        $t['r'] = !empty($t['p']) ? (string) get_post_meta($t['p'], '_ir_live_grp', true) : ''; // 4.26.125: raccolta (es. Angels of Love)
    }
    unset($t);
    return ir_live_parts_order($tracks);
}

/** 4.26.129 (Andrea): le parti dello stesso live (parte 1, parte 2…) una dopo l'altra, anche se i DJ cambiano.
    Stesso live = stessa serata: il testo dopo "live @" (o tutto il titolo) senza "parte N". Il gruppo resta dove c'era la sua prima parte. */
function ir_live_parts_order($tracks) {
    $rx = '~[\s\-–—,(\[]*\b(?:parte|part|pt\.?)\s*(\d+)\b[\)\]]?~iu';
    $grp = []; $first = [];
    foreach (array_values($tracks) as $i => $t) {
        $f = (string) ($t['f'] ?? $t['t']);
        if (!preg_match($rx, $f, $m)) { $grp['#' . $i] = [[$t, 0, $i]]; $first['#' . $i] = $i; continue; }
        $ev = preg_replace($rx, ' ', $f);
        if (preg_match('~\blive\s*@\s*(.+)$~iu', $ev, $mm)) $ev = $mm[1];
        $k = 'p:' . trim(preg_replace('~[^\p{L}\p{N}]+~u', ' ', mb_strtolower($ev)));
        if (!isset($grp[$k])) { $grp[$k] = []; $first[$k] = $i; }
        $grp[$k][] = [$t, (int) $m[1], $i];
    }
    asort($first);
    $out = [];
    foreach (array_keys($first) as $k) {
        $g = $grp[$k];
        usort($g, function ($a, $b) { return $a[1] <=> $b[1] ?: $a[2] <=> $b[2]; });
        foreach ($g as $x) $out[] = $x[0];
    }
    return $out;
}

/** Scheda di un brano già scritta nella pagina (uguale a quella disegnata da ir.js). */
function ir_card_html($t, $i, $likes) {
    if (!empty($t['f'])) { // 4.26.124: titolo intero (House → Live Party)
        $tmp = ir_card_html(array_merge($t, ['f' => '', 'a' => '', 't' => '', 'v' => '', 'c' => '']), $i, $likes);
        $tmp = str_replace('<article class="ir-card"', '<article class="ir-card ir-card-full"', $tmp);
        $tmp = preg_replace('~<div class="ir-artist">.*?</div><h3 class="ir-ttl"></h3>~s', '<h3 class="ir-ttl ir-full">' . esc_html($t['f']) . '</h3>', $tmp, 1);
        return str_replace(['aria-label="Riproduci  di "', 'alt=" – "'], ['aria-label="Riproduci ' . esc_attr($t['f']) . '"', 'alt="' . esc_attr($t['f']) . '"'], $tmp);
    }
    $n = $i + 1; $full = $t['t'] . ($t['v'] !== '' ? ' (' . $t['v'] . ')' : '');
    $lk = isset($likes[$t['id']]) ? (int) $likes[$t['id']] : 0;
    return '<article class="ir-card" data-vid="' . esc_attr($t['id']) . '" id="brano-' . $n . '" data-n="#' . sprintf('%02d', $n) . '">'
        . '<button class="ir-media" type="button" data-play="' . $i . '" data-snd="play" aria-label="Riproduci ' . esc_attr($full) . ' di ' . esc_attr($t['a']) . '">'
        . '<img src="https://i.ytimg.com/vi/' . esc_attr($t['id']) . '/hqdefault.jpg" alt="' . esc_attr($full . ' – ' . $t['a']) . '" loading="lazy" decoding="async" width="480" height="360">'
        . '<span class="ir-num">' . esc_html(mb_strtoupper(ir_t('track'))) . ' <b>' . sprintf(ir_stile_cam() ? '%03d' : '%02d', $n) . '</b></span><span class="ir-pbtn">' . ir_icon('play') . '</span><span class="ir-bars" aria-hidden="true"><i></i><i></i><i></i><i></i></span></button>'
        . '<div class="ir-body"><div class="ir-artist">' . (($bid = ir_bio_id($t['a'])) ? '<button type="button" class="ir-artist-btn" data-bio="' . $bid . '" data-snd="open">' . esc_html($t['a']) . '</button>' : esc_html($t['a'])) . '</div><h3 class="ir-ttl">' . esc_html($t['t']) . '</h3>'
        . ($t['v'] !== '' ? '<div class="ir-ver">' . esc_html($t['v']) . '</div>' : '')
        . '<div class="ir-foot">' . ($t['y'] !== '' ? '<span class="ir-year">' . esc_html($t['y']) . '</span>' : '<span></span>')
        . '<span class="ir-foot-r">' . ($t['c'] !== '' ? '<button class="ir-mini" type="button" data-info="' . $i . '" data-snd="open">' . ir_icon('star') . ir_t('c_btn') . '</button>' : '')
        . '<button class="ir-mini ir-like" type="button" data-like="' . esc_attr($t['id']) . '" data-snd="click" aria-label="' . esc_attr(ir_t('lk_btn')) . '" aria-pressed="false">' . ir_icon('heart') . '<span>' . ($lk ?: '') . '</span></button>'
        . '<button class="ir-mini ir-mini-sh" type="button" data-share="' . $i . '" data-snd="click" aria-label="' . esc_attr(ir_t('sh_btn')) . '">' . ir_icon('share') . '</button>' . (function_exists('ir_cmt_on') && ir_cmt_on() ? '<button class="ir-mini ir-mini-sh ir-mini-cmt" type="button" data-cmt="' . esc_attr($t['id']) . '" data-snd="open" aria-label="Commenti da YouTube" title="Commenti da YouTube">' . ir_icon('chat') . '<span></span></button>' : '') . (!empty($t['s']) && function_exists('ir_sh_icon') ? '<button class="ir-mini ir-mini-sh ir-mini-short" type="button" data-short="' . esc_attr($t['s']) . '" data-song="' . esc_attr($t['id']) . '" data-snd="open" aria-label="Guarda lo Short" title="Guarda lo Short">' . ir_sh_icon() . '</button>' : '') . '</span><button class="ir-more" type="button" data-more aria-label="Altre azioni" data-snd="click"><svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="5" r="2"/><circle cx="12" cy="12" r="2"/><circle cx="12" cy="19" r="2"/></svg></button></div></div></article>';
}
function ir_cards_html($tracks) {
    // 4.26.149: cambio pagina dentro il sito (ir.js chiede la pagina con ?ir_nav=1): le schede le disegna ir.js dai dati,
    // quindi non si scrivono due volte (pagina più leggera da scaricare e da leggere sul telefono). Google e chi apre il link vedono le schede.
    if (!empty($_GET['ir_nav'])) return '';
    $likes = function_exists('ir_likes_all') ? ir_likes_all() : [];
    $o = '';
    foreach (array_values($tracks) as $i => $t) $o .= ir_card_html($t, $i, $likes);
    return $o;
}

/** Dati strutturati per Google: la playlist della pagina. */
function ir_playlist_ld($page, $tracks) {
    if (!$tracks) return '';
    $url = $page['url'] ?: home_url('/');
    $items = [];
    foreach (array_values($tracks) as $i => $t) {
        $items[] = ['@type' => 'MusicRecording', 'position' => $i + 1, 'name' => $t['t'], 'byArtist' => ['@type' => 'MusicGroup', 'name' => $t['a']], 'url' => $url . '#brano-' . ($i + 1)]
            + ($t['y'] !== '' ? ['dateCreated' => $t['y']] : []);
    }
    $ld = ['@context' => 'https://schema.org', '@type' => 'MusicPlaylist', 'name' => trim($page['a'] . ' ' . $page['b']) ?: $page['nome'], 'url' => $url, 'numTracks' => count($items), 'track' => $items];
    if ($page['lede'] !== '') $ld['description'] = $page['lede'];
    return '<script type="application/ld+json">' . wp_json_encode($ld, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG) . '</script>';
}

function ir_story_window($file, $first, $more, $lblMore, $lblLess, $id = 'irStory') {
    return '<div class="ir-win" style="margin-top:34px"><div class="ir-win-bar"><span class="ir-win-dots"><i></i><i></i><i></i></span><span>' . $file . '</span></div><div class="ir-win-body">'
        . '<div class="ir-story" id="' . esc_attr($id) . '">' . wp_kses_post($first) . ($more !== '' ? '<div class="ir-story-fade"></div><div class="ir-story-more">' . wp_kses_post($more) . '</div>' : '') . '</div>'
        . ($more !== '' ? '<button class="ir-btn ir-btn-ghost ir-story-btn" type="button" data-story-toggle aria-controls="' . esc_attr($id) . '" aria-expanded="false" data-more="' . esc_attr($lblMore) . '" data-less="' . esc_attr($lblLess) . '"><span>' . $lblMore . '</span></button>' : '')
        . '</div></div>';
}

/** Cassetta realistica (stile "classica nera") disegnata in SVG. */
function ir_cassette($title, $ink, $num = '90', $sub = '') {
    /* 4.26.32: cassetta "consumata" come la foto "Guess the song" (richiesta di Andrea del 05/12/2026): plastica nera opaca
       con grana e graffi, bordi consumati, etichetta un po' ingiallita con macchie, righe orizzontali tutte uguali, scritta
       a pennarello appoggiata sulla riga con l'inchiostro irregolare, nastro pieno solo sulla bobina di sinistra.
       Grana e inchiostro sono due piccole trame (assets/img/cas-grain.png, cas-ink.png) usate come motivo: niente filtri
       pesanti, così anche il telefono resta veloce. Graffi, macchie e lettere storte cambiano da cassetta a cassetta
       (scelti dal nome), ma sono sempre uguali per la stessa cassetta. $ink e $num restano per compatibilità. */
    static $n = 0; $n++; $u = 'irc' . $n;
    $t = esc_html($title);
    $seed = crc32((string) $title) ?: 7;
    $rnd = function () use (&$seed) { $seed = ($seed * 1103515245 + 12345) & 0x7fffffff; return $seed / 0x7fffffff; };
    $f = function ($v) { return rtrim(rtrim(number_format($v, 1, '.', ''), '0'), '.'); };
    $grain = esc_url(IR_URL . 'assets/img/cas-grain.png');
    $inkp = esc_url(IR_URL . 'assets/img/cas-ink.png');
    $orange = 'fill:#f2a516;fill:color-mix(in srgb,var(--c,#f2a516) 74%,#a8834e)';

    // titolo a pennarello: ogni lettera un po' storta e un po' più su o più giù, appoggiato sulla riga (y = 124)
    $chars = preg_split('//u', (string) $title, -1, PREG_SPLIT_NO_EMPTY);
    $len = count($chars);
    $fs = $len > 12 ? 50 : 58;
    $rot = []; $dy = []; $prev = 0;
    foreach ($chars as $i => $c) { $rot[] = $f(($rnd() - .5) * 7); $y = ($rnd() - .5) * 2.4; $dy[] = $f($y - $prev); $prev = $y; }
    $fit = $len > 13 ? ' textLength="440" lengthAdjust="spacingAndGlyphs"' : '';
    $tilt = $f(($rnd() - .5) * 2.2);
    $txt = '<text x="320" y="123" text-anchor="middle" font-family="\'Permanent Marker\',\'Comic Sans MS\',cursive" font-size="' . $fs . '"' . $fit
        . ' rotate="' . implode(' ', $rot) . '" dy="' . implode(' ', $dy) . '" transform="rotate(' . $tilt . ' 320 110)"';

    // graffi sulla plastica nera (chiari) e sulla parte colorata
    $scr = '';
    for ($i = 0; $i < 14; $i++) {
        $zone = $i < 9 ? 0 : 1;
        if ($zone === 0) { // bordo nero: in alto, ai lati, in basso
            $side = (int) floor($rnd() * 4);
            $x = $side === 1 ? 6 + $rnd() * 34 : ($side === 2 ? 600 + $rnd() * 34 : 20 + $rnd() * 600);
            $y = $side === 0 ? 6 + $rnd() * 22 : ($side === 3 ? 310 + $rnd() * 90 : 30 + $rnd() * 340);
        } else { $x = 60 + $rnd() * 520; $y = 180 + $rnd() * 110; }
        $l = 14 + $rnd() * 60; $a = ($rnd() - .5) * 1.2 + ($rnd() < .3 ? 1.2 : 0);
        $x2 = $x + cos($a) * $l; $y2 = $y + sin($a) * $l; $mx = ($x + $x2) / 2 + ($rnd() - .5) * 6; $my = ($y + $y2) / 2 + ($rnd() - .5) * 6;
        $scr .= '<path d="M' . $f($x) . ' ' . $f($y) . 'Q' . $f($mx) . ' ' . $f($my) . ' ' . $f($x2) . ' ' . $f($y2) . '" stroke="rgba(255,255,255,' . $f((.06 + $rnd() * .12) * 100) / 100 . ')" stroke-width="' . $f(.5 + $rnd() * .9) . '"/>';
    }
    // macchie sull'etichetta (carta vecchia)
    $stains = '';
    for ($i = 0; $i < 4; $i++) $stains .= '<ellipse cx="' . $f(70 + $rnd() * 500) . '" cy="' . $f(40 + $rnd() * 120) . '" rx="' . $f(30 + $rnd() * 70) . '" ry="' . $f(14 + $rnd() * 30) . '" fill="url(#' . $u . 'st)" opacity="' . $f((.35 + $rnd() * .5) * 100) / 100 . '"/>';
    // piccole ammaccature sul bordo esterno
    $nicks = '';
    for ($i = 0; $i < 7; $i++) {
        $p = $rnd() * 4; $q = $rnd();
        if ($p < 1) { $x = 30 + $q * 580; $y = 3; } elseif ($p < 2) { $x = 637; $y = 30 + $q * 350; } elseif ($p < 3) { $x = 30 + $q * 580; $y = 407; } else { $x = 3; $y = 30 + $q * 350; }
        $nicks .= '<ellipse cx="' . $f($x) . '" cy="' . $f($y) . '" rx="' . $f(2 + $rnd() * 6) . '" ry="' . $f(1 + $rnd() * 2) . '" fill="rgba(150,150,150,.35)" transform="rotate(' . ($p >= 1 && $p < 2 || $p >= 3 ? 90 : 0) . ' ' . $f($x) . ' ' . $f($y) . ')"/>';
    }

    $screw = function ($x, $y) use ($u) {
        return '<g transform="translate(' . $x . ' ' . $y . ')"><circle r="11.5" fill="#101011"/><circle r="10" fill="url(#' . $u . 's)" stroke="#0c0c0d" stroke-width="1.2"/><path d="M-6 0H6" stroke="#161617" stroke-width="2.6" stroke-linecap="round" transform="rotate(' . (($x * 7 + $y) % 180) . ')"/><circle r="10" fill="url(#' . $u . 'g)" opacity=".7"/></g>';
    };
    $reel = function ($x, $y) {
        $sp = '';
        for ($i = 0; $i < 6; $i++) $sp .= '<rect x="-2.3" y="-12.5" width="4.6" height="5.6" rx="1" fill="#dcdad4" transform="rotate(' . ($i * 60) . ')"/>';
        return '<g class="ir-hub" style="transform-origin:' . $x . 'px ' . $y . 'px"><g transform="translate(' . $x . ' ' . $y . ')">'
            . '<circle r="30" fill="rgba(235,235,230,.42)" stroke="rgba(110,110,110,.5)" stroke-width="1.6"/>'
            . '<circle r="23" fill="rgba(255,255,255,.22)" stroke="rgba(140,140,140,.45)" stroke-width="1"/>'
            . '<circle r="14.5" fill="#1a1a1a" stroke="#4a4a4a" stroke-width="1.1"/>' . $sp
            . '<circle r="5" fill="#dcdad4"/></g></g>';
    };
    $ticks = '';
    foreach ([[290, '100'], [322, '50'], [354, '0']] as $k) $ticks .= '<text x="' . $k[0] . '" y="242" text-anchor="middle" font-family="Arial,Helvetica,sans-serif" font-size="12" fill="rgba(55,55,55,.7)">' . $k[1] . '</text>';
    for ($i = 0; $i <= 12; $i++) { $x = 276 + $i * 7.6; $ticks .= '<line x1="' . $x . '" x2="' . $x . '" y1="' . ($i % 3 ? 206 : 200) . '" y2="218" stroke="rgba(60,60,60,.55)" stroke-width="1.3"/>'; }
    $lines = '';
    foreach ([64, 94, 124, 154] as $y) $lines .= '<line x1="60" x2="580" y1="' . $y . '" y2="' . $y . '"/>';

    return '<svg class="ir-cassette ir-cas-real ir-cas-worn" viewBox="0 0 640 410" xmlns="http://www.w3.org/2000/svg" role="img" aria-label="Cassetta ' . $t . '"><defs>'
        . '<pattern id="' . $u . 'g" patternUnits="userSpaceOnUse" width="200" height="200"><image href="' . $grain . '" width="200" height="200"/></pattern>'
        . '<pattern id="' . $u . 'k" patternUnits="userSpaceOnUse" width="110" height="110"><image href="' . $inkp . '" width="110" height="110"/></pattern>'
        . '<mask id="' . $u . 'm" maskUnits="userSpaceOnUse" x="0" y="0" width="640" height="410"><rect width="640" height="410" fill="url(#' . $u . 'k)"/></mask>'
        . '<linearGradient id="' . $u . 'b" x1="0" y1="0" x2="0" y2="1"><stop offset="0" stop-color="#29292b"/><stop offset=".55" stop-color="#1f1f21"/><stop offset="1" stop-color="#18181a"/></linearGradient>'
        . '<radialGradient id="' . $u . 'r" cx=".5" cy=".5" r=".75"><stop offset=".72" stop-color="#fff" stop-opacity="0"/><stop offset="1" stop-color="#fff" stop-opacity=".09"/></radialGradient>'
        . '<radialGradient id="' . $u . 's" cx=".35" cy=".3"><stop offset="0" stop-color="#8a8986"/><stop offset=".55" stop-color="#47464a"/><stop offset="1" stop-color="#202022"/></radialGradient>'
        . '<linearGradient id="' . $u . 'p" x1="0" y1="0" x2="1" y2="1"><stop offset="0" stop-color="#efe8d4"/><stop offset=".5" stop-color="#ece3c9"/><stop offset="1" stop-color="#e2d6b6"/></linearGradient>'
        . '<radialGradient id="' . $u . 'v" cx=".5" cy=".5" r=".7"><stop offset=".55" stop-color="#8a6a30" stop-opacity="0"/><stop offset="1" stop-color="#7a5a24" stop-opacity=".22"/></radialGradient>'
        . '<radialGradient id="' . $u . 'st"><stop offset="0" stop-color="#b08a4a" stop-opacity=".16"/><stop offset=".7" stop-color="#b08a4a" stop-opacity=".07"/><stop offset="1" stop-color="#b08a4a" stop-opacity="0"/></radialGradient>'
        . '<linearGradient id="' . $u . 'o" x1="0" y1="0" x2="0" y2="1"><stop offset="0" stop-color="#fff" stop-opacity=".10"/><stop offset=".45" stop-color="#fff" stop-opacity="0"/><stop offset="1" stop-color="#000" stop-opacity=".22"/></linearGradient>'
        . '<linearGradient id="' . $u . 'w" x1="0" y1="0" x2="0" y2="1"><stop offset="0" stop-color="#c4c3bf"/><stop offset=".5" stop-color="#dcdbd6"/><stop offset="1" stop-color="#b3b2ad"/></linearGradient>'
        . '<radialGradient id="' . $u . 't"><stop offset=".28" stop-color="#2c211a"/><stop offset=".9" stop-color="#4c3b2e"/><stop offset="1" stop-color="#3a2c22"/></radialGradient>'
        . '<clipPath id="' . $u . 'c"><rect x="156" y="186" width="328" height="74" rx="10"/></clipPath>'
        . '<clipPath id="' . $u . 'L"><path d="M47 42 Q47 31 58 31 H582 Q593 31 593 42 V292 Q593 305 580 305 H60 Q47 305 47 292 Z"/></clipPath>'
        . '</defs>'
        // guscio nero opaco con grana, bordo consumato e ammaccature
        . '<rect x="2" y="2" width="636" height="406" rx="20" fill="url(#' . $u . 'b)" stroke="#0c0c0d" stroke-width="2.5"/>'
        . '<rect x="2" y="2" width="636" height="406" rx="20" fill="url(#' . $u . 'g)" opacity=".5"/>'
        . '<rect x="2" y="2" width="636" height="406" rx="20" fill="url(#' . $u . 'r)"/>'
        . '<rect x="8" y="8" width="624" height="394" rx="16" fill="none" stroke="rgba(255,255,255,.07)" stroke-width="2" stroke-dasharray="70 6 30 4 120 9 50 5"/>'
        . '<rect x="38" y="24" width="564" height="290" rx="15" fill="none" stroke="rgba(0,0,0,.45)" stroke-width="3"/><rect x="40" y="26" width="560" height="286" rx="14" fill="none" stroke="rgba(255,255,255,.05)" stroke-width="1.5"/>'
        . $nicks
        // etichetta: carta ingiallita sopra, colore del genere sotto (un po' sbiadito)
        . '<g clip-path="url(#' . $u . 'L)">'
        . '<rect x="46" y="30" width="548" height="142" fill="url(#' . $u . 'p)"/>' . $stains
        . '<rect x="120" y="96" width="380" height="20" fill="#efe19a" opacity=".22" transform="rotate(-1 300 106)"/>'
        . '<rect x="46" y="170" width="548" height="136" fill="#f2a516" style="' . $orange . '"/>'
        . '<rect x="46" y="170" width="548" height="136" fill="url(#' . $u . 'o)"/>'
        . '<rect x="46" y="30" width="548" height="276" fill="url(#' . $u . 'g)" opacity=".35"/>'
        . '<rect x="46" y="30" width="548" height="276" fill="url(#' . $u . 'v)"/>'
        . '<path d="M46 171 H594" stroke="rgba(60,40,10,.18)" stroke-width="2"/>'
        . '</g>'
        . '<path d="M47 42 Q47 31 58 31 H582 Q593 31 593 42 V292 Q593 305 580 305 H60 Q47 305 47 292 Z" fill="none" stroke="rgba(70,55,30,.35)" stroke-width="1.4"/>'
        // stampa dell'etichetta: triangolo, NO., quattro righe tutte uguali
        . '<path d="M64 54 L75 41 L86 54 Z" fill="#262628" opacity=".9"/>'
        . '<text x="534" y="55" font-family="Arial,Helvetica,sans-serif" font-size="16" fill="#3b3a36">NO.</text><line x1="566" x2="582" y1="55" y2="55" stroke="#8d877b" stroke-width="1.1"/>'
        . '<g stroke="#9b948a" stroke-width="1.3" opacity=".85">' . $lines . '</g>'
        // scritta a pennarello: bordo più scuro, interno con inchiostro che scarica
        . '<g opacity=".96">' . $txt . ' fill="none" stroke="#0d0d0d" stroke-width="1.6" stroke-linejoin="round" opacity=".55">' . $t . '</text>'
        . $txt . ' fill="#161616" mask="url(#' . $u . 'm)">' . $t . '</text>'
        . ($sub !== '' ? (function () use ($sub, $f, $rnd) { // 4.26.34: frase scritta sulla cassetta (Home), più piccola, sulla riga di sotto
            $s = esc_html($sub); $l = mb_strlen($sub);
            $fs = $l > 44 ? 19 : ($l > 32 ? 21 : 24);
            $fit = $l > 40 ? ' textLength="500" lengthAdjust="spacingAndGlyphs"' : '';
            return '<text x="320" y="151" text-anchor="middle" font-family="\'Permanent Marker\',\'Comic Sans MS\',cursive" font-size="' . $fs . '"' . $fit
                . ' fill="#2a2622" opacity=".82" transform="rotate(' . $f(($rnd() - .5) * 1.4) . ' 320 146)">' . $s . '</text>';
        })() : '')
        . '</g>'
        // finestrella: plastica rigata, nastro pieno solo a sinistra
        . '<rect x="148" y="178" width="344" height="90" rx="15" fill="#2a2a2c"/>'
        . '<rect x="148" y="178" width="344" height="90" rx="15" fill="url(#' . $u . 'g)" opacity=".8"/>'
        . '<g clip-path="url(#' . $u . 'c)"><rect x="156" y="186" width="328" height="74" fill="url(#' . $u . 'w)"/>'
        . '<circle cx="230" cy="223" r="56" fill="url(#' . $u . 't)"/>'
        . '<circle cx="230" cy="223" r="46" fill="none" stroke="rgba(255,255,255,.05)" stroke-width="1"/><circle cx="230" cy="223" r="38" fill="none" stroke="rgba(0,0,0,.18)" stroke-width="1"/>'
        . '<circle cx="410" cy="223" r="34" fill="#4a3a2d" opacity=".9"/>'
        . '<rect x="264" y="190" width="116" height="66" fill="rgba(232,231,226,.5)"/>' . $ticks
        . '<rect x="156" y="186" width="328" height="74" fill="rgba(255,255,255,.08)"/>'
        . '<path d="M170 196 L250 189 M330 252 L470 240 M190 250 L236 246" stroke="rgba(255,255,255,.35)" stroke-width=".8"/>'
        . '</g>'
        . '<rect x="156" y="186" width="328" height="74" rx="10" fill="none" stroke="rgba(0,0,0,.4)" stroke-width="2"/>'
        . $reel(230, 223) . $reel(410, 223)
        // 4.26.60: targhetta col logo del sito stilizzato in bianco e nero (cassetta al posto del simbolo dell'infinito)
        . '<g class="ir-cas-play ir-cas-logo" transform="translate(212 270)" mask="url(#' . $u . 'm)" opacity=".96"><rect x="0" y="0" width="216" height="32" rx="3" fill="#0e0e0f" stroke="#e9e6df" stroke-width="1.6"/>'
        . '<g transform="translate(8 6)" fill="none" stroke="#f2f0ea" stroke-width="1.5" stroke-linejoin="round"><rect x="0" y="0" width="30" height="20" rx="2.5"/><rect x="3.5" y="2.8" width="23" height="4.2" rx="1" fill="#f2f0ea" stroke="none"/><circle cx="10" cy="12" r="2.8"/><circle cx="20" cy="12" r="2.8"/><path d="M13 12h4"/><path d="M7.5 20l1.6-3.4h11.8l1.6 3.4"/></g>'
        . '<line x1="45" y1="7" x2="45" y2="25" stroke="#f2f0ea" stroke-width="1" opacity=".55"/>'
        . '<text x="131" y="17.5" text-anchor="middle" font-family="Arial Black,Arial,Helvetica,sans-serif" font-weight="900" font-style="italic" font-size="13" letter-spacing=".6" fill="#ffffff">INFINITE</text>'
        . '<text x="131" y="27.5" text-anchor="middle" font-family="Arial,Helvetica,sans-serif" font-weight="700" font-size="7" letter-spacing="3.2" fill="#bdbab3">RHYTHMS</text></g>'
        // parte bassa con i fori
        . '<path d="M126 408 L150 320 L490 320 L514 408 Z" fill="#1d1d1f" stroke="#0c0c0d" stroke-width="2"/>'
        . '<path d="M126 408 L150 320 L490 320 L514 408 Z" fill="url(#' . $u . 'g)"/><path d="M155 326 L485 326" stroke="rgba(255,255,255,.07)" stroke-width="2"/>'
        . '<circle cx="190" cy="374" r="13" fill="#0e0e0f"/><circle cx="450" cy="374" r="13" fill="#0e0e0f"/><rect x="250" y="364" width="18" height="18" rx="2" fill="#0e0e0f"/><rect x="372" y="364" width="18" height="18" rx="2" fill="#0e0e0f"/>'
        // graffi sopra a tutto
        . '<g fill="none" stroke-linecap="round">' . $scr . '</g>'
        . $screw(24, 24) . $screw(616, 24) . $screw(24, 386) . $screw(616, 386) . $screw(320, 393)
        . '</svg>';
}




/* =====================================================================
   PAGINA "PRIVACY E COOKIE POLICY"  →  shortcode [infinite_rhythms_privacy]
   ===================================================================== */
function ir_render_privacy() {
    $s = ir_settings();
    $home = ir_home_page();
    $page = array_merge(ir_page_fields(), ['key' => 'privacy', 'nome' => 'Privacy', 'color' => $home ? $home['color'] : '#ff2a8a', 'bg' => ir_settings()['bg_privacy'] ?: ($home ? $home['bg'] : ''), 'bg_m' => ir_settings()['bg_privacy'] ? ir_settings()['bg_privacy_m'] : '', 'bgpos' => ir_settings()['bg_privacy'] ? ir_settings()['bg_privacy_pos'] : '']);
    $tit = esc_html($s['titolare']);
    $mail = $s['email'] !== '' ? '<a href="mailto:' . esc_attr(antispambot($s['email'])) . '">' . esc_html(antispambot($s['email'])) . '</a>' : '<em>(indirizzo email da inserire in Brani musicali → Impostazioni e guida → Privacy e cookie)</em>';
    $site = esc_html(wp_parse_url(home_url('/'), PHP_URL_HOST));
    $agg = esc_html(date_i18n('j F Y', (int) get_option('ir_privacy_time', time())));
    $consent = $s['privacy_on'];
    $o = ir_open('privacy', $page);
    $o .= '<section class="ir-wrap ir-legal"><p class="ir-kicker">Informativa ai sensi degli artt. 13-14 del Regolamento UE 2016/679 (GDPR)</p>'
        . '<h1 class="ir-h2">Privacy e <em>cookie policy</em></h1><p class="ir-legal-upd">Ultimo aggiornamento: ' . $agg . '</p>'
        . '<div class="ir-legal-body">'
        . '<h2>1. Chi è il titolare del trattamento</h2>'
        . '<p>Il sito <strong>' . $site . '</strong> (“Infinite Rhythms”) è un sito personale e senza scopo di lucro. Titolare del trattamento è <strong>' . $tit . '</strong>, contattabile all’indirizzo ' . $mail . '.</p>'
        . '<h2>2. In breve</h2><ul>'
        . '<li>Non chiedo registrazioni, non ci sono moduli di contatto e non raccolgo nomi, email o altri dati che ti identificano.</li>'
        . '<li>Il sito <strong>non usa cookie propri di profilazione</strong> e non usa strumenti di statistica di terze parti.</li>'
        . '<li>La musica arriva da <strong>YouTube</strong>: ' . ($consent ? 'il lettore di YouTube viene caricato <strong>solo se dai il consenso</strong> dal banner.' : 'il lettore di YouTube viene caricato quando avvii un brano.') . '</li>'
        . '<li>Il contatore delle visite conta solo dei numeri: non salva indirizzi IP né altri dati su di te.</li></ul>'
        . '<h2>3. Dati di navigazione e hosting</h2>'
        . '<p>Il sito è ospitato da <strong>Aruba S.p.A.</strong> (Ponte San Pietro, Bergamo, Italia), che opera come responsabile del trattamento. Come ogni sito web, i server registrano in automatico alcuni dati tecnici delle visite (indirizzo IP, data e ora, pagina richiesta, tipo di browser) per garantire il funzionamento e la sicurezza del servizio. Questi dati non vengono usati per identificarti e sono conservati per il tempo previsto dal fornitore. Base giuridica: legittimo interesse al funzionamento sicuro del sito (art. 6.1.f GDPR). Sul sito non ci sono annunci pubblicitari.</p>'
        . '<h2>4. Contatore delle visite</h2>'
        . '<p>A ogni visita il sito aumenta dei numeri sul server: quanti visitatori e quante pagine sono state viste ogni giorno, e quante volte è stata aperta ciascuna pagina. Servono solo a capire quanto è visitato il sito. Non vengono salvati indirizzi IP, cookie o altri dati personali e non si può risalire a te; non sono contate le visite dei robot dei motori di ricerca né quelle di chi gestisce il sito. Per sapere se hai già visitato il sito oggi viene usata solo una piccola memoria tecnica nel tuo browser (vedi punto 7).</p>'
        . '<h2>5. YouTube (Google Ireland Limited)</h2>'
        . '<p>I brani sono video pubblici di YouTube, riprodotti con il lettore ufficiale in <strong>modalità di privacy avanzata</strong> (youtube-nocookie.com). ' . ($consent ? 'Il lettore viene caricato solo dopo che hai premuto “Accetta” nel banner: prima di allora nessun dato viene inviato a YouTube per la riproduzione.' : '') . ' Quando avvii un video, YouTube può installare cookie e strumenti di tracciamento e raccogliere dati come indirizzo IP, dati del dispositivo e interazioni con il video, che tratta come titolare autonomo secondo la propria informativa: <a href="https://policies.google.com/privacy?hl=it" target="_blank" rel="noopener">policies.google.com/privacy</a>. I dati possono essere trasferiti negli Stati Uniti; Google aderisce al Data Privacy Framework UE-USA. Base giuridica: il tuo consenso (art. 6.1.a GDPR e art. 122 Codice Privacy), che puoi revocare in ogni momento.</p>'
        . '<h2>6. Immagini da altri siti</h2>'
        . '<p>Le copertine dei brani sono le anteprime dei video caricate dai server di YouTube (i.ytimg.com) alcune immagini di sfondo provengono da Pexels (images.pexels.com) o sono ospitate su questo sito e le foto degli artisti da Wikimedia Commons (upload.wikimedia.org). Per mostrarle, il tuo browser si collega a questi server, che ricevono il tuo indirizzo IP; queste immagini non installano cookie. I caratteri tipografici sono invece ospitati direttamente su questo sito, senza collegamenti a Google Fonts. Base giuridica: legittimo interesse a mostrare correttamente il sito (art. 6.1.f GDPR).</p>'
        . (function_exists('ir_qa_credits_html') ? ir_qa_credits_html() : '') // 4.26.203: autori delle foto della Home
        . '<h2>7. Cookie e memoria del browser</h2>'
        . '<p>Il sito non installa cookie propri. Usa solo la memoria locale del browser (localStorage e, se installi l’app, la sua memoria di lavoro), a fini esclusivamente tecnici e senza consenso, come previsto dalle Linee guida del Garante Privacy del 10 giugno 2021:</p>'
        . '<div class="ir-legal-table"><table><thead><tr><th>Nome</th><th>Di chi</th><th>A cosa serve</th><th>Durata</th></tr></thead><tbody>'
        . '<tr><td>ir-consent</td><td>Questo sito</td><td>Ricorda se hai accettato o rifiutato YouTube, per non chiedertelo a ogni pagina</td><td>6 mesi</td></tr>'
        . '<tr><td>ir-sound</td><td>Questo sito</td><td>Ricorda se hai acceso o spento i suoni dei pulsanti</td><td>finché non la cancelli</td></tr>'
        . '<tr><td>ir-visit</td><td>Questo sito</td><td>Ricorda il giorno dell’ultima visita, per non contare due volte la stessa persona nel contatore di oggi</td><td>finché non la cancelli</td></tr>'
        . '<tr><td>ir-last</td><td>Questo sito</td><td>Ricorda l’ultimo brano ascoltato, per proporti “Riprendi da dove eri”</td><td>finché non la cancelli</td></tr>'
        . '<tr><td>ir-likes</td><td>Questo sito</td><td>Ricorda a quali brani hai già messo il cuore ❤️, per non contarlo due volte</td><td>finché non la cancelli</td></tr>'
        . '<tr><td>ir-app-ask</td><td>Questo sito</td><td>Ricorda se hai già visto l’invito a installare l’app, per non riproportelo subito (con un contatore di pagine che si cancella alla chiusura del browser, ir-pv)</td><td>finché non la cancelli</td></tr>'
        . '<tr><td>Memoria dell’app (ir-…)</td><td>Questo sito</td><td>Se usi il sito come app, conserva sul dispositivo grafica e pagine già viste per aprirle più in fretta e mostrare un avviso quando sei offline</td><td>fino al prossimo aggiornamento del sito</td></tr>'
        . '<tr><td>Cookie di YouTube (es. YSC, VISITOR_INFO1_LIVE)</td><td>Google / YouTube</td><td>Riproduzione dei video, statistiche e pubblicità di YouTube</td><td>da sessione fino a 2 anni</td></tr>'
        . '</tbody></table></div>'
        . '<p>Puoi cambiare la tua scelta su YouTube in qualsiasi momento con il link <strong>“' . ir_t('ck_manage') . '”</strong> in fondo a ogni pagina' . ($consent ? ' <button type="button" class="ir-line" data-consent-manage>' . ir_t('ck_manage') . '</button>' : '') . '. Puoi anche cancellare cookie e dati dei siti dalle impostazioni del tuo browser.</p>'
        . '<h2>8. Il muro dei ricordi, i voti e i cuori</h2>'
        . '<p>Lo stesso vale per il <strong>voto al sito</strong> (da 1 a 5 stelle, con un parere facoltativo): si salvano solo le stelle, il nome (se scrivi un parere), il testo e la data, senza email né indirizzo IP, e tutto compare sul sito solo dopo l’approvazione.</p>'
        . '<p>Se lasci un ricordo nel “Muro dei ricordi”, vengono salvati solo il <strong>nome</strong> (anche un soprannome) e il <strong>messaggio</strong> che scrivi, con la data: niente email e niente indirizzo IP. Il messaggio viene pubblicato solo dopo che il titolare lo ha letto e approvato, e resta sul sito finché non chiedi di toglierlo o il titolare lo cancella. Base giuridica: il tuo consenso, dato con l’apposita casella (art. 6.1.a GDPR), che puoi revocare scrivendo all’indirizzo del punto 1. Per evitare invii automatici, il sito ricorda per 60 secondi un’impronta anonima del dispositivo, poi la cancella.</p>'
        . '<p>I cuori ❤️ messi ai brani sono contati in forma anonima: il sito salva solo il totale per ogni brano.</p>'
        . (function_exists('ir_gq_regions') && !empty($s['giochi_url']) ? '<h2>8-ter. Il quiz (pagina Giochi)</h2><p>Per giocare non serve registrarsi. Se vuoi entrare in classifica scegli un <strong>soprannome</strong> (ti chiediamo di non usare nome e cognome) e, se vuoi, la <strong>regione</strong> da cui giochi: soprannome, regione, punteggi, grado e cassette sbloccate sono <strong>pubblici</strong> nella classifica e, per i primi, nella Home. Il sito salva anche la data delle partite. Per riservarti il nome, il tuo browser conserva una chiave segreta (memoria del browser) e ricevi un codice di recupero; sul sito ne resta solo una versione cifrata. Non salviamo l’indirizzo IP né la tua posizione. Il gestore del sito può correggere o cancellare nomi e punteggi; puoi chiedere la cancellazione scrivendo all’indirizzo indicato sopra. Grado, record e cassette di chi non entra in classifica restano solo nel browser. Anche nel gioco <strong>Fuga dagli anni ’80</strong> serve un soprannome: quando finisci la partita il sito salva soprannome, punti, tempo, aiuti usati, ricordi trovati e data; i primi dieci sono pubblici. Lo stesso vale per <strong>La festa in garage</strong>: si salvano soprannome, punti, feste riuscite, invitati accontentati e data. In <strong>Quanti ne hai usati</strong> si salvano soprannome, punti, risposte giuste, numero di oggetti usati, livelli e data; per ogni oggetto il sito conta anche quante persone l’hanno usato, senza nomi.</p>' : '')
        . '<h2>8-bis. Link esterni e donazioni</h2>'
        . '<p>I pulsanti verso il canale YouTube, verso PayPal per le donazioni e il pulsante “Condividi” (che apre WhatsApp o la condivisione del tuo telefono) sono semplici link: nessun dato viene inviato finché non li usi. Una volta sul loro sito o nella loro app, valgono le informative di YouTube, di PayPal (Europe) S.à r.l. et Cie, S.C.A. e di WhatsApp Ireland Limited.</p>'
        . '<h2>9. I tuoi diritti</h2>'
        . '<p>In qualsiasi momento puoi chiedere al titolare l’accesso ai tuoi dati, la rettifica, la cancellazione, la limitazione del trattamento, la portabilità e opporti al trattamento (artt. 15-22 GDPR), scrivendo all’indirizzo indicato al punto 1. Hai anche il diritto di presentare reclamo al <a href="https://www.garanteprivacy.it" target="_blank" rel="noopener">Garante per la protezione dei dati personali</a>.</p>'
        . ($s['privacy_extra'] !== '' ? '<h2>10. Altre informazioni</h2>' . wpautop(wp_kses_post($s['privacy_extra'])) : '')
        . '<h2>' . ($s['privacy_extra'] !== '' ? '11' : '10') . '. Modifiche</h2>'
        . '<p>Questa informativa può essere aggiornata, per esempio se aggiungo nuovi servizi al sito. La data dell’ultimo aggiornamento è indicata in alto.</p>'
        . '</div></section>';
    return $o . ir_close(['mode' => 'page', 'tracks' => []]);
}


/* =====================================================================
   PICCOLO DIZIONARIO DEL PASSATO  →  shortcode [infinite_rhythms_dizionario]
   Le voci si modificano in Impostazioni e guida → Racconti ("Parola: spiegazione", una per riga)
   ===================================================================== */
/** 4.26.168: icone disegnate a linea (originali) per le voci del Dizionario, scelte dalle parole del titolo. */
function ir_diz_icon($w) {
    $w = mb_strtolower(remove_accents($w));
    $svg = function ($d) { return '<svg viewBox="0 0 48 48" aria-hidden="true" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">' . $d . '</svg>'; };
    $ic = [
        'disc'   => '<circle cx="24" cy="24" r="17"/><circle cx="24" cy="24" r="6"/><circle cx="24" cy="24" r="1.5" fill="currentColor"/><path d="M12 15a16 16 0 0 1 8-6M36 33a16 16 0 0 1-8 6"/>',
        'cass'   => '<rect x="5" y="11" width="38" height="26" rx="3"/><circle cx="17" cy="23" r="4.5"/><circle cx="31" cy="23" r="4.5"/><path d="M21.5 23h5M14 37l3-6h14l3 6"/>',
        'radio'  => '<rect x="5" y="19" width="38" height="21" rx="3"/><circle cx="32" cy="29.5" r="5"/><path d="M11 26h12M11 32h9M13 19L33 6"/>',
        'tv'     => '<rect x="5" y="10" width="38" height="25" rx="3"/><path d="M20 17l9 5.5-9 5.5zM16 42h16M24 35v7"/>',
        'cd'     => '<circle cx="24" cy="24" r="17"/><circle cx="24" cy="24" r="5"/><path d="M13 13a15 15 0 0 1 9-4M35 35a15 15 0 0 1-9 4"/>',
        'bars'   => '<path d="M7 41h34"/><rect x="9" y="26" width="8" height="15"/><rect x="20" y="12" width="8" height="29"/><rect x="31" y="20" width="8" height="21"/>',
        'star'   => '<path d="M24 5l5.4 11.4 12.4 1.5-9.2 8.5 2.4 12.3L24 32.7 13 38.7l2.4-12.3-9.2-8.5 12.4-1.5z"/>',
        'ball'   => '<circle cx="24" cy="27" r="14"/><path d="M10 27h28M24 13v28M14 17c6 4 14 4 20 0M14 37c6-4 14-4 20 0M24 5v8"/>',
        'heart'  => '<path d="M24 40C8 28 8 12 18 12c4 0 6 3 6 5 0-2 2-5 6-5 10 0 10 16-6 28z"/>',
        'hearts' => '<path d="M18 36C6 27 6 15 14 15c3 0 4 2 4 4 0-2 1-4 4-4 8 0 8 12-4 21z"/><path d="M33 31c-6-4.5-6-11 0-11 2 0 3 1 3 3 0-2 1-3 3-3 5 0 5 6.5-3 11z"/>',
        'pen'    => '<path d="M10 38l3-9 20-20 6 6-20 20z"/><path d="M29 13l6 6M10 38l5-2"/>',
        'ab'     => '<circle cx="15" cy="24" r="10"/><circle cx="33" cy="24" r="10"/><text x="15" y="29" text-anchor="middle" font-size="13" font-weight="700" fill="currentColor" stroke="none" font-family="Arial,sans-serif">A</text><text x="33" y="29" text-anchor="middle" font-size="13" font-weight="700" fill="currentColor" stroke="none" font-family="Arial,sans-serif">B</text>',
        'walk'   => '<rect x="14" y="14" width="20" height="28" rx="3"/><rect x="18" y="18" width="12" height="8" rx="1"/><circle cx="24" cy="34" r="3"/><path d="M8 28v-4a16 16 0 0 1 32 0v4"/><rect x="6" y="26" width="5" height="8" rx="2"/><rect x="37" y="26" width="5" height="8" rx="2"/>',
        'boom'   => '<rect x="4" y="16" width="40" height="22" rx="3"/><path d="M12 16v-5h24v5"/><circle cx="13" cy="27" r="6"/><circle cx="35" cy="27" r="6"/><rect x="20" y="22" width="8" height="5" rx="1"/>',
        'rec'    => '<circle cx="24" cy="24" r="17"/><circle cx="24" cy="24" r="7" fill="currentColor"/>',
        'juke'   => '<path d="M10 42V20a14 14 0 0 1 28 0v22z"/><path d="M16 42V21a8 8 0 0 1 16 0v21"/><circle cx="24" cy="35" r="3"/>',
        'mangia' => '<rect x="6" y="14" width="36" height="24" rx="4"/><path d="M12 20h24"/><circle cx="17" cy="30" r="3"/><path d="M26 28h10M26 32h7M10 14l6-6h16l6 6"/>',
        'tran'   => '<rect x="11" y="9" width="26" height="33" rx="4"/><path d="M16 15h16M16 19h16M16 23h16"/><circle cx="24" cy="33" r="4"/><path d="M37 15c4 1 5 5 5 8"/>',
        'token'  => '<circle cx="24" cy="24" r="16"/><path d="M15 21h18M15 27h18"/>',
        'mobile' => '<rect x="15" y="5" width="18" height="38" rx="3"/><path d="M21 9h6M19 16h10v9H19zM20 31h1M24 31h1M28 31h1M20 35h1M24 35h1M28 35h1"/>',
        'ring'   => '<rect x="11" y="9" width="16" height="32" rx="3"/><path d="M16 13h6"/><path d="M34 14a10 10 0 0 1 0 14M38 10a16 16 0 0 1 0 22"/><circle cx="19" cy="34" r="2"/>',
        'sun'    => '<circle cx="24" cy="24" r="8"/><path d="M24 5v6M24 37v6M5 24h6M37 24h6M10.5 10.5l4.2 4.2M33.3 33.3l4.2 4.2M10.5 37.5l4.2-4.2M33.3 14.7l4.2-4.2"/>',
        'cart'   => '<rect x="6" y="12" width="36" height="24" rx="3"/><path d="M6 18h36M14 30h20"/><circle cx="34" cy="25" r="2"/>',
        'rack'   => '<rect x="10" y="5" width="28" height="38" rx="2"/><path d="M10 14h28M10 23h28M10 32h28"/><circle cx="31" cy="18.5" r="2"/><circle cx="31" cy="27.5" r="2"/><path d="M15 9.5h10M15 18.5h8M15 27.5h8M15 37.5h18"/>',
        'eq'     => '<path d="M10 8v32M20 8v32M30 8v32M40 8v32"/><rect x="7" y="26" width="6" height="4" rx="1" fill="currentColor"/><rect x="17" y="14" width="6" height="4" rx="1" fill="currentColor"/><rect x="27" y="20" width="6" height="4" rx="1" fill="currentColor"/><rect x="37" y="30" width="6" height="4" rx="1" fill="currentColor"/>',
        'rev'    => '<path d="M10 18h26l-6-6M38 30H12l6 6"/>',
        'car'    => '<path d="M6 31v-6l5-9h26l5 9v6z"/><path d="M6 31v5h6v-5M36 31v5h6v-5M11 25h26"/><rect x="18" y="19" width="12" height="4" rx="1"/>',
        'road'   => '<path d="M18 42l4-36M30 42l-4-36"/><path d="M24 10v4M24 20v5M24 31v6"/>',
        'keys'   => '<rect x="5" y="14" width="38" height="22" rx="2"/><path d="M11 36V24M17 36V24M23 36V24M29 36V24M35 36V24"/><path d="M9 24h4v-10M15 24h4V14M27 24h4V14M33 24h4V14"/>',
        'spin'   => '<circle cx="24" cy="12" r="4"/><path d="M14 40l6-10 8 2 6-12M24 16v8l-10 2"/><path d="M36 38a10 10 0 0 0 4-8"/>',
        'jacket' => '<path d="M18 7l6 4 6-4 9 6v29H9V13z"/><path d="M24 11v31M9 22h10M29 22h10"/>',
        'bolt'   => '<path d="M27 4L12 27h10l-3 17 17-25H26z"/>',
        'poster' => '<rect x="10" y="6" width="28" height="36" rx="1"/><path d="M10 34l9-10 7 7 4-4 8 8"/><circle cx="30" cy="16" r="3"/>',
        'book'   => '<path d="M8 10c6-3 11-3 16 1v30c-5-4-10-4-16-1zM40 10c-6-3-11-3-16 1v30c5-4 10-4 16-1z"/>',
        'mail'   => '<rect x="5" y="12" width="38" height="25" rx="2"/><path d="M5 14l19 13 19-13"/>',
        'shop'   => '<path d="M6 42h36M9 42V22M39 42V22"/><rect x="14" y="28" width="9" height="14"/><rect x="26" y="28" width="9" height="14"/><circle cx="24" cy="14" r="8"/><circle cx="24" cy="14" r="2"/>',
        'flame'  => '<path d="M24 6c2 7 10 11 10 20a10 10 0 0 1-20 0c0-6 4-8 4-13 3 2 4 5 4 7 2-3 2-9 2-14z"/><path d="M19 42h10"/>',
        'mic'    => '<rect x="18" y="5" width="12" height="20" rx="6"/><path d="M12 21a12 12 0 0 0 24 0M24 33v9M17 42h14"/>',
        'cube'   => '<path d="M24 5l16 9v20l-16 9-16-9V14z"/><path d="M8 14l16 9 16-9M24 23v20"/>',
        'ticket' => '<path d="M6 14h36v6a4 4 0 0 0 0 8v6H6v-6a4 4 0 0 0 0-8z"/><path d="M28 14v20" stroke-dasharray="2 3"/>',
        'md'     => '<rect x="8" y="8" width="32" height="32" rx="3"/><rect x="14" y="8" width="16" height="10"/><circle cx="24" cy="29" r="5"/>',
        'down'   => '<path d="M24 6v24M14 21l10 10 10-10M8 40h32"/>',
        'ipod'   => '<rect x="13" y="4" width="22" height="40" rx="4"/><rect x="17" y="8" width="14" height="12" rx="1"/><circle cx="24" cy="32" r="7"/><circle cx="24" cy="32" r="2.5"/>',
        'web'    => '<rect x="5" y="8" width="38" height="26" rx="2"/><path d="M16 42h16M24 34v8"/><path d="M22 27V15l9-2v11"/><circle cx="19.5" cy="27" r="2.5"/><circle cx="28.5" cy="24" r="2.5"/>',
        'vhs'    => '<rect x="4" y="13" width="40" height="22" rx="2"/><rect x="10" y="18" width="28" height="12" rx="6"/><circle cx="16" cy="24" r="3"/><circle cx="32" cy="24" r="3"/>',
        'film'   => '<rect x="5" y="9" width="38" height="30" rx="2"/><path d="M12 9v30M36 9v30M5 17h7M5 24h7M5 31h7M36 17h7M36 24h7M36 31h7"/><path d="M21 19l8 5-8 5z"/>',
        'booth'  => '<rect x="12" y="4" width="24" height="40" rx="2"/><path d="M12 11h24"/><rect x="18" y="17" width="12" height="14" rx="2"/><path d="M21 21h6M21 25h6M30 34c-2 0-3 1-3 3v3"/>',
        'fax'    => '<rect x="6" y="20" width="36" height="20" rx="3"/><path d="M14 20V6h16l4 4v10M30 6v4h4M12 28h8M12 33h8"/><circle cx="33" cy="30" r="3"/>',
        'cam'    => '<rect x="6" y="12" width="36" height="28" rx="3"/><circle cx="24" cy="25" r="7"/><path d="M6 33h36M12 8h8v4M34 18h3"/>',
        'arcade' => '<path d="M12 44V8l4-4h16l4 4v36"/><rect x="16" y="10" width="16" height="12" rx="1"/><path d="M12 28h24"/><circle cx="19" cy="33" r="2"/><path d="M19 33v-4"/><circle cx="28" cy="33" r="1.6" fill="currentColor"/><circle cx="32" cy="33" r="1.6" fill="currentColor"/>',
        'pc'     => '<rect x="8" y="8" width="32" height="22" rx="2"/><path d="M14 30v4M34 30v4"/><rect x="4" y="34" width="40" height="8" rx="2"/><path d="M9 38h2M14 38h2M19 38h10M32 38h2M37 38h2"/>',
        'floppy' => '<path d="M8 6h28l6 6v30H8z"/><rect x="15" y="6" width="16" height="11"/><path d="M26 9v5"/><rect x="13" y="26" width="22" height="16"/>',
        'pad'    => '<path d="M14 16h20c6 0 9 6 9 13 0 5-2 9-6 9-3 0-5-4-8-6H19c-3 2-5 6-8 6-4 0-6-4-6-9 0-7 3-13 9-13z"/><path d="M14 23v6M11 26h6"/><circle cx="31" cy="24" r="1.6" fill="currentColor"/><circle cx="35" cy="28" r="1.6" fill="currentColor"/>',
        'gb'     => '<rect x="12" y="4" width="24" height="40" rx="3"/><rect x="16" y="9" width="16" height="13" rx="1"/><path d="M18 30v6M15 33h6"/><circle cx="29" cy="34" r="1.6" fill="currentColor"/><circle cx="33" cy="31" r="1.6" fill="currentColor"/>',
        'chat'   => '<path d="M6 10h24v16H16l-6 5v-5H6z"/><path d="M30 18h12v14h-4v5l-6-5H20v-6"/>',
        'modem'  => '<rect x="6" y="22" width="36" height="14" rx="3"/><path d="M12 29h1M17 29h1M22 29h1"/><path d="M30 29h6M17 16a10 10 0 0 1 14 0M12 11a17 17 0 0 1 24 0"/>',
        'soccer' => '<circle cx="24" cy="24" r="18"/><path d="M24 15l7 5-3 8h-8l-3-8zM24 15V6M31 20l8-3M28 28l5 8M20 28l-5 8M17 20l-8-3"/>',
        'scooter'=> '<circle cx="11" cy="35" r="5"/><circle cx="37" cy="35" r="5"/><path d="M16 35h12c0-7 3-11 9-11M33 24l-3-14h-5M30 10h4M7 30c2-4 6-6 12-6h6"/>',
        'bag'    => '<path d="M14 14a10 10 0 0 1 20 0"/><rect x="9" y="14" width="30" height="29" rx="6"/><path d="M15 26h18v10H15zM20 14v-3M28 14v-3"/>',
        'egg'    => '<path d="M24 5c9 0 15 12 15 22a15 15 0 0 1-30 0C9 17 15 5 24 5z"/><rect x="17" y="19" width="14" height="11" rx="2"/><circle cx="18" cy="36" r="1.6" fill="currentColor"/><circle cx="24" cy="38" r="1.6" fill="currentColor"/><circle cx="30" cy="36" r="1.6" fill="currentColor"/>',
        'bt'     => '<path d="M17 15l14 14-7 7V12l7 7-14 14"/>',
        'person' => '<circle cx="24" cy="15" r="8"/><path d="M8 43c1-10 7-15 16-15s15 5 16 15"/>',
        'medal'  => '<path d="M16 4l8 14 8-14M12 4h8M28 4h8"/><circle cx="24" cy="31" r="11"/><path d="M24 25l2 4 4 .6-3 3 .8 4.4-3.8-2-3.8 2 .8-4.4-3-3 4-.6z"/>',
        'flag'   => '<path d="M10 44V6"/><path d="M10 7h28v20H10"/><path d="M17 7v20M24 7v20M31 7v20M10 14h28M10 21h28" stroke-width="1.4"/>',
        'rotary' => '<path d="M8 20c0-6 7-10 16-10s16 4 16 10l-4 3-5-3v-3H17v3l-5 3z"/><path d="M12 24h24l4 16H8z"/><circle cx="24" cy="32" r="5"/><circle cx="24" cy="32" r="1.5" fill="currentColor"/>',
        'coin'   => '<circle cx="24" cy="24" r="17"/><circle cx="24" cy="24" r="12"/><path d="M28 18a6 6 0 1 0 0 12M17 22h9M17 26h9"/>',
        'board'  => '<rect x="6" y="6" width="36" height="36" rx="2"/><path d="M6 14h36M6 34h36M14 6v36M34 6v36"/><rect x="19" y="19" width="10" height="10" rx="1"/>',
        'shoe'   => '<path d="M6 34V20c4 0 6 2 9 2 4 0 6-6 6-6 4 6 10 10 21 12v6z"/><path d="M6 34v4h36v-4M22 22l3 3M26 20l3 3"/>',
        'watch'  => '<rect x="14" y="13" width="20" height="22" rx="5"/><path d="M18 13l2-8h8l2 8M18 35l2 8h8l2-8M24 19v5l4 3"/>',
        'note'   => '<path d="M19 36V13l17-4v23"/><circle cx="14" cy="36" r="5"/><circle cx="31" cy="32" r="5"/>',
    ];
    // l'ordine conta: le parole più precise prima di quelle generiche
    $map = [
        // 4.26.204: sketch e scene da film
        'supercazzola' => 'film', 'kotiomkin' => 'film', 'dottor tomas' => 'film', 'fiorino' => 'film', 'ricordati che devi' => 'film',
        'coro dei pompieri' => 'film', 'fagioli' => 'film', 'traffico di palermo' => 'film', 'pubblicita del whisky' => 'film', 'promessi sposi' => 'tv',
        'e io pago' => 'film', 'pernacchio' => 'film',
        // 4.26.222: altre sigle scelte da Andrea (serie, soap, telenovelas, quiz)
        'dallas' => 'star', 'telemike' => 'mic', 'sei milioni' => 'bolt', 'classe di ferro' => 'medal', 'sentieri' => 'hearts', 'beautiful' => 'hearts',
        'posto al sole' => 'sun', 'ricchi piangono' => 'hearts', 'topazio' => 'hearts', 'micaela' => 'hearts', 'manuela' => 'hearts',
        'passaparola' => 'mic', 'addams' => 'tv', 'muppet' => 'star',
        // 4.26.221: serie e programmi con le sigle scelte da Andrea
        'magnum' => 'car', 'chips' => 'scooter', 'visitors' => 'star', 'jefferson' => 'tv', 'a-team' => 'car', 'prateria' => 'sun', 'star trek' => 'star',
        'baby sitter' => 'tv', 'almanacco' => 'book', 'hulk' => 'bolt', 'starsky' => 'car', 'lunedifilm' => 'film', 'domenica sprint' => 'soccer',
        'mork' => 'star', 'baywatch' => 'sun', 'friends' => 'hearts', 'maresciallo rocca' => 'tv', 'melrose' => 'hearts', 'mr. bean' => 'car',
        'sabrina' => 'star', 'otto sotto' => 'tv', 'super vicky' => 'star', 'benny hill' => 'tv',
        // 4.26.202: TV, curiosità, cartoni, oggetti e giochi
        'domenica in' => 'tv', 'quelli che il calcio' => 'soccer', 'domenica sportiva' => 'soccer', 'processo del lunedi' => 'soccer',
        'pressing' => 'soccer', 'pendolino' => 'soccer', 'totocalcio' => 'soccer', 'italia ' => 'soccer', 'holly e benji' => 'soccer',
        'milleluci' => 'star', 'scommettiamo' => 'tv', 'costanzo' => 'mic', 'scherzi a parte' => 'tv', 'isola dei famosi' => 'sun',
        'posta per te' => 'mail', 'gioco delle coppie' => 'hearts', 'stranamore' => 'hearts', 'prezzo e giusto' => 'cart',
        'beato tra le donne' => 'hearts', 'furore' => 'mic', 'colpo di fulmine' => 'hearts', 'target' => 'tv', 'blob' => 'tv', 'mixer' => 'tv',
        'milionario' => 'coin', 'superquark' => 'book', 'ciao darwin' => 'tv', 'emilio' => 'tv', 'bagaglino' => 'tv', 'macao' => 'tv',
        'pappagallo' => 'tv', 'uan' => 'tv', 'meravigliao' => 'sun', 'uomo gatto' => 'tv', 'signor no' => 'tv', 'auricolare' => 'mic',
        'telegattone' => 'star', 'manzi' => 'book', 'lascia o raddoppia' => 'tv', 'indietro tutta' => 'tv', 'calimero' => 'tv',
        'goldrake' => 'star', 'heidi' => 'tv', 'candy candy' => 'tv', 'lady oscar' => 'tv', 'lupin' => 'tv', 'puffi' => 'tv',
        'cristina d' => 'mic', 'fiat' => 'car', 'ciao piaggio' => 'scooter', 'barbie' => 'star', 'pac-man' => 'arcade', 'tetris' => 'gb',
        'nokia' => 'mobile', 'mulino bianco' => 'shop', 'muro di berlino' => 'flag', 'medico in famiglia' => 'tv', 'carramba' => 'tv',
        // 4.26.193: TV, cinema, sport, personaggi e oggetti
        'schwarzenegger' => 'film', 'sapore di mare' => 'film', 'tempo delle mele' => 'film', 'febbre da cavallo' => 'film', 'pierino' => 'film',
        'franco e ciccio' => 'film', 'loren' => 'film', 'mastroianni' => 'film', 'manfredi' => 'film', 'volonte' => 'film', 'proietti' => 'film',
        'milian' => 'film', 'fenech' => 'film', 'verdone' => 'film', 'benigni' => 'film', 'abatantuono' => 'film', 'ornella' => 'film',
        'pozzetto' => 'film', 'silvio orlando' => 'film', 'rossi stuart' => 'film', 'magnani' => 'film', 'fabrizi' => 'film', 'gassman' => 'film',
        'harrison' => 'film', 'brando' => 'film', 'newman' => 'film', 'eastwood' => 'film', 'connery' => 'film', 'de niro' => 'film',
        'pacino' => 'film', 'streep' => 'film', 'tom cruise' => 'film', 'michael j' => 'film', 'hanks' => 'film', 'dicaprio' => 'film',
        'brad pitt' => 'film', 'depp' => 'film', 'julia roberts' => 'film', 'tutto il calcio' => 'radio', 'supercar' => 'car', 'hazzard' => 'car',
        'canzonissima' => 'tv', 'studio uno' => 'tv', 'campanile' => 'tv', 'supergulp' => 'tv', 'fantastico' => 'tv', 'striscia' => 'tv',
        'trl' => 'tv', 'top of the pops' => 'tv', 'grande fratello' => 'tv', 'zelig' => 'tv', 'zio tibia' => 'tv', 'beverly' => 'tv',
        'twin peaks' => 'tv', 'x-files' => 'tv', 'televideo' => 'tv', 'fantaghir' => 'tv', 'ragazzi della' => 'tv', 'college' => 'tv',
        'happy days' => 'tv', 'arnold' => 'tv', 'macgyver' => 'tv', 'junior tv' => 'tv', 'wrestling' => 'tv', 'telegaribaldi' => 'tv',
        'piovra' => 'tv', 'sandokan' => 'tv', 'casa vianello' => 'tv', 'sabato al circo' => 'tv', 'minuto' => 'tv', 'megaloman' => 'star',
        'crystal' => 'star', 'big babol' => 'star', 'elastico' => 'star', 'mosca cieca' => 'star', 'centrino' => 'star', 'armstrong' => 'star',
        'sanremo' => 'mic', 'zecchino' => 'mic', 'cruijff' => 'soccer', 'gigi riva' => 'soccer', 'paolo rossi' => 'soccer', 'baggio' => 'soccer',
        'ronaldo' => 'soccer', 'ronaldinho' => 'soccer', 'totti' => 'soccer', 'del piero' => 'soccer', 'subbuteo' => 'soccer',
        'calcio balilla' => 'soccer', 'super santos' => 'soccer', 'senna' => 'flag', 'lauda' => 'flag', 'schumacher' => 'flag',
        'valentino rossi' => 'flag', 'agostini' => 'flag', 'muhammad' => 'medal', 'tyson' => 'medal', 'jordan' => 'medal', 'borg' => 'medal',
        'panatta' => 'medal', 'federer' => 'medal', 'mennea' => 'medal', 'tomba' => 'medal', 'pantani' => 'medal', 'usain' => 'medal', 'jobs' => 'pc',
        'warhol' => 'poster', 'sgorbions' => 'poster', 'figurine' => 'poster', 'luther' => 'person', 'kennedy' => 'person', 'mandela' => 'person',
        'gorbac' => 'person', 'giovanni paolo' => 'person', 'padre pio' => 'person', 'madre teresa' => 'person', 'thatcher' => 'person',
        'obama' => 'person', 'falcone' => 'person', 'aldo moro' => 'person', 'pertini' => 'person', 'levi-montalcini' => 'person',
        'diana' => 'person', 'dylan' => 'book', 'tex' => 'book', 'topolino' => 'book', 'piccoli brividi' => 'book', 'sussidiario' => 'book',
        'elenco' => 'book', 'pagella' => 'book', 'merendine' => 'shop', 'latteria' => 'shop', 'swatch' => 'watch', 'l.a. gear' => 'shoe',
        'martens' => 'shoe', 'zoccoli' => 'shoe', 'lira' => 'coin', 'monopoli' => 'board', 'playstation' => 'pad', 'carta carbone' => 'pen',
        'rullino' => 'cam', 'bigrigio' => 'rotary', 'cartolina' => 'mail', 'flipper' => 'arcade',
        'toto' => 'film', 'eduardo' => 'film', 'sordi' => 'film', 'villaggio' => 'film', 'troisi' => 'film', 'pele' => 'soccer', 'maradona' => 'soccer',
        'mundial' => 'soccer', 'vespa' => 'scooter', 'zaino' => 'bag', 'cubo' => 'cube', 'videoteca' => 'vhs', 'cercapersone' => 'mobile', 'tamagotchi' => 'egg',
        'bluetooth' => 'bt', 'mp4' => 'ipod', 'youtube' => 'tv', 'spotify' => 'note', 'iphone' => 'mobile', 'talent' => 'mic', 'disney' => 'tv',
        'winx' => 'star', 'nintendo' => 'gb', 'ask.fm' => 'chat', 'musical.ly' => 'mobile', 'loom' => 'star',
        'cabinato' => 'arcade', 'salagiochi' => 'arcade', 'cabina' => 'booth', 'fax' => 'fax', 'polaroid' => 'cam', 'commodore' => 'pc', 'amiga' => 'pc',
        'floppy' => 'floppy', 'mega drive' => 'pad', 'console' => 'pad', 'game boy' => 'gb', 'modem' => 'modem', 'chat' => 'chat', 'msn' => 'chat',
        'banfi' => 'film', 'bud spencer' => 'film', 'stallone' => 'film', 'urlatori' => 'mic', 'ye-ye' => 'note', 'piper' => 'ball', 'bikini' => 'sun',
        'zampa' => 'jacket', 'tamarro' => 'car', 'mike' => 'mic', 'raffaella' => 'star', 'corrado' => 'mic', 'baudo' => 'mic', 'cecchetto' => 'radio',
        'giochi senza' => 'star', 'carosello' => 'tv', 'rischiatutto' => 'tv', 'portobello' => 'tv', 'televisore' => 'tv', 'quelli della notte' => 'tv',
        'bim bum' => 'tv', 'drive in' => 'tv', 'colpo grosso' => 'tv', 'non e la rai' => 'tv', 'mai dire' => 'tv', 'sarabanda' => 'tv',
        'compilation' => 'heart', 'penna' => 'pen', 'lato a' => 'ab', 'walkman' => 'walk', 'mangianastri' => 'boom', 'stereo portatile' => 'boom',
        'videoreg' => 'vhs', 'registrare' => 'rec', 'mangiadischi' => 'mangia', 'transistor' => 'tran', 'radiolina' => 'tran', 'gettone' => 'token',
        'squillo' => 'mobile', 'suoneri' => 'ring', 'stereo 8' => 'cart', 'hi-fi' => 'rack', 'equalizz' => 'eq', 'autoreverse' => 'rev',
        'autoradio' => 'car', 'autogrill' => 'road', 'italo' => 'keys', 'breakdance' => 'spin', 'paninar' => 'jacket', 'metallar' => 'bolt',
        'poster' => 'poster', 'cioe' => 'poster', 'diario' => 'book', 'fan club' => 'mail', 'negozio' => 'shop', 'accendin' => 'flame', 'karaoke' => 'mic',
        'cubist' => 'cube', 'flyer' => 'ticket', 'minidisc' => 'md', 'napster' => 'down', 'mp3' => 'down', 'ipod' => 'ipod', 'myspace' => 'web',
        'masterizz' => 'cd', 'discman' => 'cd', 'lento' => 'hearts', 'festa' => 'hearts', 'tormentone' => 'sun', 'afro' => 'sun', 'cosmic' => 'sun',
        'juke' => 'juke', 'hit parade' => 'bars', 'classifica' => 'bars', 'festivalbar' => 'star', 'cantagiro' => 'star',
        'discoteca' => 'ball', 'discoring' => 'tv', 'television' => 'tv', 'mtv' => 'tv', 'video' => 'tv', 'radio' => 'radio',
        'giri' => 'disc', 'giradischi' => 'disc', 'vinil' => 'disc', 'nastro' => 'cass', 'cassett' => 'cass',
    ];
    foreach ($map as $k => $v) if (strpos($w, $k) !== false) return $svg($ic[$v]);
    if (preg_match('~\bcd\b~u', $w)) return $svg($ic['cd']);
    return $svg($ic['note']);
}

/** 4.26.168: legge le voci del Dizionario. Una per riga: "Parola | anni | spiegazione | Generazione: nota" (va bene anche il vecchio "Parola: spiegazione"). */
function ir_diz_parse($text) {
    $out = [];
    foreach (preg_split('~\r?\n~', (string) $text) as $line) {
        $line = trim($line);
        if ($line === '') continue;
        if (strpos($line, '|') !== false) {
            $p = array_map('trim', explode('|', $line));
            if (count($p) === 2) $p = [$p[0], '', $p[1], ''];
            elseif (count($p) === 3) $p = [$p[0], $p[1], $p[2], ''];
            $w = $p[0]; $ep = $p[1]; $d = $p[2]; $g = implode(' | ', array_slice($p, 3));
        } elseif (strpos($line, ':') !== false) {
            list($w, $d) = array_map('trim', explode(':', $line, 2)); $ep = ''; $g = '';
        } else continue;
        if ($w === '' || $d === '') continue;
        $gl = ''; $gt = $g;
        if ($g !== '' && preg_match('~^([^:]{2,60}):\s*(.*)$~u', $g, $m)) { $gl = trim($m[1]); $gt = trim($m[2], " \t:"); $gt = mb_strtoupper(mb_substr($gt, 0, 1)) . mb_substr($gt, 1); } // 4.26.178: anche "Generazione:" senza ricordo
        $out[] = ['w' => $w, 'ep' => $ep, 'd' => $d, 'gl' => $gl, 'gt' => $gt, 'decs' => ir_diz_decs($ep)];
    }
    return $out;
}

/** 4.26.202: i temi dell'Enciclopop (filtri sotto le generazioni). Le chiavi servono anche nell'indirizzo: ?tema=tv */
function ir_diz_temi() {
    return ['musica' => 'Musica e radio', 'tv' => 'Quiz e varietà', 'serie' => 'Serie e sceneggiati', 'ragazzi' => 'TV dei ragazzi e cartoni',
        'cinema' => 'Cinema e attori', 'sport' => 'Sport', 'storia' => 'Personaggi e storia', 'giochi' => 'Giochi e giocattoli',
        'oggetti' => 'Oggetti e vita quotidiana', 'tech' => 'Tecnologia', 'mode' => 'Mode e modi di dire', 'pub' => 'Pubblicità e tormentoni',
        'sigle' => 'Sigle', 'sketch' => 'Sketch e scene da film']; // 4.26.204: si accendono da soli quando la scheda ha il video
}
/** 4.26.202: il resto della scheda: temi (t), frase simbolo (f) e da dove viene (fc), il retroscena (r), come lo vedevamo (c),
 *  voci collegate (v, nomi delle voci) e una canzone del sito (b, titolo o artista). Di base includes/diz-extra.json;
 *  quello che Andrea salva dal sito sta nell'opzione ir_diz_extra[chiave] e vince sempre (anche se vuoto). */
function ir_diz_extra_all() {
    static $all = null;
    if ($all !== null) return $all;
    $def = json_decode((string) @file_get_contents(IR_DIR . 'includes/diz-extra.json'), true); $def = is_array($def) ? $def : [];
    $mine = get_option('ir_diz_extra', []); $mine = is_array($mine) ? $mine : [];
    return $all = $mine + $def;
}
function ir_diz_extra($w) {
    $e = ir_diz_extra_all()[ir_diz_key($w)] ?? [];
    $e = is_array($e) ? $e : [];
    $o = ['t' => [], 'f' => '', 'fc' => '', 'r' => '', 'c' => '', 'v' => [], 'b' => '', 'y' => '', 'yk' => '', 'yq' => '', 'yt' => '', 'yp' => ''];
    foreach ($o as $k => $v) if (isset($e[$k])) $o[$k] = is_array($v) ? array_values(array_filter(array_map('strval', (array) $e[$k]), 'strlen')) : trim((string) $e[$k]);
    // 4.26.205 (Andrea): le scene stanno dentro la scheda dell'attore, quante se ne vuole:
    // [['t' => titolo, 'd' => descrizione, 'f' => frase, 'fc' => chi la dice, 'y' => id YouTube (anche vuoto), 'q' => cosa cercare, 'k' => vecchia scheda], …]
    $o['sc'] = [];
    foreach ((array) ($e['sc'] ?? []) as $sc) {
        if (!is_array($sc)) continue;
        $sy = trim((string) ($sc['y'] ?? '')); $sy = $sy !== '' && function_exists('ir_youtube_id') ? (string) ir_youtube_id($sy) : $sy;
        if (!preg_match('~^[A-Za-z0-9_-]{11}$~', $sy)) $sy = '';
        $it = ['t' => trim((string) ($sc['t'] ?? '')), 'd' => trim((string) ($sc['d'] ?? '')), 'f' => trim((string) ($sc['f'] ?? '')), 'fc' => trim((string) ($sc['fc'] ?? '')), 'y' => $sy, 'q' => trim((string) ($sc['q'] ?? '')), 'k' => (string) ($sc['k'] ?? '')];
        if ($it['t'] !== '' || $it['y'] !== '' || $it['d'] !== '') $o['sc'][] = $it;
    }
    // 4.26.204: il video YouTube della scheda (sigla, sketch o scena) e il suo tipo
    $o['y'] = $o['y'] !== '' && function_exists('ir_youtube_id') ? (string) ir_youtube_id($o['y']) : (preg_match('~^[A-Za-z0-9_-]{11}$~', $o['y']) ? $o['y'] : '');
    if (!in_array($o['yk'], ['sigla', 'sketch', 'video'], true)) $o['yk'] = $o['y'] !== '' ? 'video' : '';
    $o['t'] = array_values(array_diff($o['t'], ['sigle', 'sketch']));
    if ($o['y'] !== '' && $o['yk'] === 'sigla') $o['t'][] = 'sigle';
    if ($o['yk'] === 'sketch' || $o['sc']) $o['t'][] = 'sketch'; // le schede degli sketch restano nel tema anche prima di avere il video
    $o['t'] = array_values(array_intersect($o['t'], array_keys(ir_diz_temi())));
    return $o;
}
/** 4.26.202: la canzone del sito da collegare a una voce: prima un artista con quel nome, poi un titolo che lo contiene. */
function ir_diz_song($q) {
    static $tr = null;
    $n = function ($x) { return trim(preg_replace('~[^a-z0-9]+~', ' ', strtolower(remove_accents(html_entity_decode((string) $x, ENT_QUOTES, 'UTF-8'))))); };
    $q = $n($q); if (strlen($q) < 3) return null;
    if ($tr === null) $tr = function_exists('ir_get_tracks') ? (array) ir_get_tracks() : [];
    foreach ($tr as $t) if ($n($t['a']) === $q) return $t;
    foreach ($tr as $t) if (strpos(' ' . $n($t['t']) . ' ', ' ' . $q . ' ') !== false) return $t;
    return null;
}

/** 4.26.168: la chiave di una parola (per la sua foto): solo lettere e numeri minuscoli. */
function ir_diz_key($w) { return substr(preg_replace('~[^a-z0-9]~', '', strtolower(remove_accents((string) $w))), 0, 60); }

/** 4.26.168: la foto di una parola: quella scelta da Andrea nel pannello, altrimenti quella del plugin (Wikimedia Commons, licenza libera, con credito; l'immagine si carica da upload.wikimedia.org).
 *  Restituisce ['url' => ..., 'cred' => testo del credito, 'src' => pagina della foto] oppure null. "none" nel pannello = nessuna foto. */
function ir_diz_foto($w) {
    static $def = null;
    if ($def === null) { $def = json_decode((string) @file_get_contents(IR_DIR . 'includes/diz-foto.json'), true); $def = is_array($def) ? $def : []; }
    $k = ir_diz_key($w); $mine = (string) (ir_settings()['diz_foto'][$k] ?? '');
    if ($mine === 'none') return null;
    if ($mine !== '') { $cr = (array) (ir_settings()['diz_foto_cred'][$k] ?? []); return ['url' => function_exists('ir_fe_img_url') ? ir_fe_img_url($mine) : $mine, 'cred' => (string) ($cr['c'] ?? ''), 'src' => (string) ($cr['s'] ?? '')]; } // 4.26.172: anche i link di pagina Wikimedia; 4.26.184: credito della foto trovata su Wikimedia
    if (empty($def[$k]['url'])) return null;
    return ['url' => (string) $def[$k]['url'], 'cred' => (string) ($def[$k]['cred'] ?? ''), 'src' => (string) ($def[$k]['src'] ?? '')];
}

/** 4.26.168: i decenni di una voce, letti dagli anni scritti ("anni ’60 – ’80" → 60, 70, 80). */
function ir_diz_decs($ep) {
    $all = ['50', '60', '70', '80', '90', '2000']; $f = [];
    if (preg_match_all('~(?:[’\'`]\s?([5-9]0)\b)|\b(19[5-9]\d)\b|\b(20[0-2]\d)\b~u', (string) $ep, $m, PREG_SET_ORDER)) {
        foreach ($m as $x) {
            if (!empty($x[1])) $f[] = $x[1];
            elseif (!empty($x[2])) $f[] = substr($x[2], 2, 1) . '0';
            elseif (!empty($x[3])) $f[] = '2000';
        }
    }
    if (!$f) return [];
    $ix = array_map(function ($d) use ($all) { return array_search($d, $all, true); }, array_unique($f));
    $r = array_slice($all, min($ix), max($ix) - min($ix) + 1);
    return array_values(array_diff($r, ['50']));
}

function ir_render_dizionario() {
    $s = ir_settings();
    $home = ir_home_page();
    $page = array_merge(ir_page_fields(), ['key' => 'dizionario', 'nome' => 'Enciclopop', 'color' => '#ffd600', 'bg' => ir_settings()['bg_diz'] ?: ($home ? $home['bg'] : ''), 'bg_m' => ir_settings()['bg_diz'] ? ir_settings()['bg_diz_m'] : '', 'bgpos' => ir_settings()['bg_diz'] ? ir_settings()['bg_diz_pos'] : '']);
    // 4.26.168: schede d'archivio con anni, spiegazione e "biglietto" della generazione; filtro per decennio
    $defs = ir_decade_defs(); $used = []; $items = ''; $i = 0; $tcount = []; $ids = [];
    foreach (ir_diz_parse($s['dizionario']) as $e) {
        $i++;
        foreach ($e['decs'] as $d) $used[$d] = 1;
        $c = $e['decs'] ? $defs[$e['decs'][0]]['color'] : 'var(--pm-gold)';
        $ic = ir_diz_icon($e['w']);
        $ft = ir_diz_foto($e['w']);
        $x = ir_diz_extra($e['w']);
        foreach ($x['t'] as $t) $tcount[$t] = ($tcount[$t] ?? 0) + 1;
        // 4.26.202: frase simbolo, retroscena e "come lo vedevamo" solo se c'è qualcosa di vero da dire
        $more = ($x['f'] !== '' ? '<blockquote class="ir-dz-q"><p lang="it">“' . esc_html(trim($x['f'], '“”"')) . '”</p>' . ($x['fc'] !== '' ? '<cite>' . esc_html($x['fc']) . '</cite>' : '') . '</blockquote>' : '')
            . ($x['r'] !== '' ? '<div class="ir-dz-x ir-dz-retro"><b>Il retroscena</b><p lang="it">' . esc_html($x['r']) . '</p></div>' : '')
            . ($x['c'] !== '' ? '<div class="ir-dz-x ir-dz-come"><b>Come lo vedevamo</b><p lang="it">' . esc_html($x['c']) . '</p></div>' : '');
        // 4.26.205 (Andrea): niente "Voci collegate"; al loro posto pulsanti, solo quando c'è qualcosa da aprire:
        // la sigla o la scena della voce, le altre scene, le sigle e le scene delle voci collegate (da Lino Banfi si vede il dottor Tomas), la canzone del sito.
        // Il video si apre dentro la scheda (YouTube senza cookie) e la musica del sito va in pausa.
        // 4.26.206 (Andrea): accanto a ogni sigla o scena il tasto Condividi; il link riapre la scheda con quel video
        $btn = function ($id, $ico, $txt, $shl = '') use ($e) { return '<div class="ir-dz-row"><button type="button" class="ir-dz-btn" data-dzy="' . esc_attr($id) . '"><span aria-hidden="true">' . $ico . '</span>' . esc_html($txt) . '</button>'
            . '<button type="button" class="ir-dz-sh" data-dzsh="' . esc_attr($id) . '" data-dzst="' . esc_attr($e['w'] . ' – ' . ($shl !== '' ? $shl : $txt)) . '" aria-label="Condividi: ' . esc_attr($txt) . '" title="Condividi">' . ir_icon('share') . '</button></div>'; };
        $acts = ''; $seen = [];
        // 4.26.216 (Andrea: "devo poterle ordinare… perché sigla festivalbar 2000 sta sotto"): il video della scheda e quelli aggiunti stanno in UN elenco,
        // nell'ordine scelto da Andrea (yp = posizione del video della scheda fra gli altri). Il pulsante porta il titolo del video.
        $vl = [];
        foreach ($x['sc'] as $n => $sc) $vl[] = ['si' => (string) $n] + $sc;
        if ($x['y'] !== '') {
            $mt = $x['yt'] !== '' ? $x['yt'] : ($x['yk'] === 'sigla' ? 'La sigla' : ($x['yk'] === 'sketch' ? 'La scena' : 'Il video'));
            $mi = ['si' => 'main', 't' => $x['yt'], 'lab' => $mt, 'sg' => $x['yk'] === 'sigla', 'd' => '', 'f' => '', 'fc' => '', 'y' => $x['y'], 'q' => ''];
            $yp = $x['yp'] === '' ? 0 : max(0, min(count($vl), (int) $x['yp']));
            array_splice($vl, $yp, 0, [$mi]);
        }
        $scs = ''; $nsig = 0;
        foreach ($vl as $sc) {
            if ($sc['y'] !== '') $seen[$sc['y']] = 1;
            $isg = !empty($sc['sg']) || (bool) preg_match('~^\s*sigl~iu', $sc['t']); if ($isg) $nsig++;
            $lab = $sc['lab'] ?? ($sc['t'] !== '' ? $sc['t'] : ($isg ? 'La sigla' : 'La scena ' . ((int) $sc['si'] + 1)));
            $long = $sc['d'] !== '' || $sc['f'] !== '';
            $scs .= '<div class="ir-dz-scena' . ($long ? '' : ' is-short') . '" data-si="' . esc_attr($sc['si']) . '" data-t="' . esc_attr($sc['t']) . '"' . ($sc['q'] !== '' ? ' data-q="' . esc_attr($sc['q']) . '"' : '') . ($sc['y'] !== '' ? ' data-y="' . esc_attr($sc['y']) . '"' : '') . '>'
                . ($long || $sc['y'] === '' ? '<h3 class="ir-dz-sct"><span aria-hidden="true">' . ($isg ? '📺' : '🎬') . '</span>' . esc_html($lab) . '</h3>' : '')
                . ($sc['d'] !== '' ? '<p lang="it">' . esc_html($sc['d']) . '</p>' : '')
                . ($sc['f'] !== '' ? '<blockquote class="ir-dz-q"><p lang="it">“' . esc_html(trim($sc['f'], '“”"')) . '”</p>' . ($sc['fc'] !== '' ? '<cite>' . esc_html($sc['fc']) . '</cite>' : '') . '</blockquote>' : '')
                . ($sc['y'] !== '' ? '<div class="ir-dz-acts">' . $btn($sc['y'], '▶', $long ? 'Guarda' : $lab, $lab) . '</div>' : '')
                . '</div>';
        }
        if ($scs !== '') { $nsc = count($vl); $lid = 'dzsc-' . ir_diz_key($e['w']); // 4.26.221: id unico per scheda (prima mancava)
            $all = $nsig === $nsc; $mix = $nsig > 0 && !$all;
            $hd = $all ? ($nsc > 1 ? 'Le sigle' : 'La sigla') : ($mix ? 'I video da ricordare' : ($nsc > 1 ? 'Le scene da ricordare' : 'La scena da ricordare'));
            $more .= '<div class="ir-dz-scene' . ($nsc === 1 ? ' is-one is-open' : '') . '"><b class="ir-dz-sck">' . $hd . '</b>';
            if ($nsc === 1) $more .= '<div class="ir-dz-scl" id="' . esc_attr($lid) . '">' . $scs . '</div></div>'; // un solo video: un tocco e parte
            else $more .= '<button type="button" class="ir-dz-btn ir-dz-scbtn" aria-expanded="false" aria-controls="' . esc_attr($lid) . '"><span aria-hidden="true">' . ($all ? '📺' : '🎬') . '</span>' . ($all ? 'Guarda le sigle' : ($mix ? 'Guarda i video' : 'Guarda le scene')) . '<i class="ir-dz-scn" aria-hidden="true"></i></button>'
                . '<div class="ir-dz-scl" id="' . esc_attr($lid) . '" hidden>' . $scs . '<button type="button" class="ir-dz-scx">Chiudi ▴</button></div></div>'; }
        // 4.26.214 (Andrea: "ho salvato la sigla di Furore in Furore e mi trovo anche sarabanda"): ogni scheda mostra solo la sua sigla e le sue scene, niente video delle voci collegate
        $song = $x['b'] !== '' ? ir_diz_song($x['b']) : null;
        if ($song && function_exists('ir_br_target') && !empty($song['p'])) $acts .= '<a class="ir-dz-btn ir-dz-song" href="' . esc_url(ir_br_target($song['p'])) . '"><span aria-hidden="true">🎵</span>Ascolta la canzone<small>' . esc_html($song['t']) . ($song['a'] !== '' ? ' · ' . esc_html($song['a']) : '') . '</small></a>';
        $foot = $acts !== '' ? '<div class="ir-dz-acts">' . $acts . '</div>' : '';
        if ($foot !== '') $foot = '<div class="ir-dz-foot">' . $foot . '</div>';
        $items .= '<article class="ir-dz-card' . ($ft ? ' has-ph' : '') . '" id="diz-' . esc_attr(sanitize_title($e['w'])) . '" data-k="' . esc_attr(ir_diz_key($e['w'])) . '" data-dec="' . esc_attr(implode(' ', $e['decs'])) . '" data-gen="' . esc_attr(mb_strtolower($e['gl'])) . '" data-tema="' . esc_attr(implode(' ', $x['t'])) . '"' . ($x['yk'] !== '' ? ' data-yk="' . esc_attr($x['yk']) . '" data-yq="' . esc_attr($x['yq'] !== '' ? $x['yq'] : $e['w']) . '"' . ($x['y'] !== '' ? ' data-y="' . esc_attr($x['y']) . '"' : '') : '') . ' style="--dz-c:' . esc_attr($c) . '">'
            . '<span class="ir-dz-wm" aria-hidden="true">' . $ic . '</span>'
            . '<div class="ir-dz-top"><span class="ir-dz-n">Nº ' . sprintf('%02d', $i) . '</span><span class="ir-dz-topr">' . ($e['ep'] !== '' ? '<span class="ir-dz-ep">' . esc_html($e['ep']) . '</span>' : '')
            . '<button type="button" class="ir-dz-sh" data-dzsh="" data-dzst="' . esc_attr($e['w']) . '" aria-label="Condividi questa scheda" title="Condividi">' . ir_icon('share') . '</button></span></div>'
            . '<div class="ir-dz-head"><span class="ir-dz-ic" aria-hidden="true">' . $ic . '</span><h2 class="ir-dz-w">' . esc_html($e['w']) . '</h2></div>'
            . ($ft ? '<figure class="ir-dz-ph"><img src="' . esc_url($ft['url']) . '" alt="' . esc_attr($e['w']) . '" loading="lazy" decoding="async" referrerpolicy="no-referrer"></figure>'
                . ($ft['cred'] !== '' ? '<small class="ir-dz-cr">Foto: ' . ($ft['src'] !== '' ? '<a href="' . esc_url($ft['src']) . '" target="_blank" rel="noopener nofollow">' . esc_html($ft['cred']) . '</a>' : esc_html($ft['cred'])) . '</small>' : '') : '')
            . '<p class="ir-dz-d" lang="it">' . esc_html($e['d']) . '</p>'
            . $more
            . ($e['gt'] !== '' || $e['gl'] !== '' ? '<div class="ir-dz-gen"><span class="ir-dz-gl">' . esc_html($e['gl'] !== '' ? $e['gl'] : 'Chi c’era') . '</span>' . ($e['gt'] !== '' ? '<p lang="it">' . esc_html($e['gt']) . '</p>' : '') . '</div>' : '')
            . $foot
            . '</article>';
        $ids[ir_diz_key($e['w'])] = sanitize_title($e['w']);
    }
    // 4.26.202: i temi, sotto le generazioni (solo quelli che hanno almeno una voce)
    $temi = '';
    foreach (ir_diz_temi() as $tk => $tl) if (!empty($tcount[$tk])) $temi .= '<button type="button" data-dzt="' . esc_attr($tk) . '" aria-pressed="false">' . esc_html($tl) . '<small>' . (int) $tcount[$tk] . '</small></button>';
    if ($temi !== '') $temi = '<div class="ir-dz-temi" id="irDzTemi" role="group" aria-label="Scegli un tema"><span class="ir-dz-temi-k">Per tema</span><button type="button" data-dzt="" aria-pressed="true" class="is-on ir-dz-tall">Tutte<small>' . (int) $i . '</small></button>' . $temi . '</div>';
    // le generazioni, come biglietti (testo modificabile: "Nome: anni | Nome: anni")
    $tx = ir_texts(); $gens = '';
    if (isset($GLOBALS['ir_fe_used'])) $GLOBALS['ir_fe_used']['dz_gen'] = 1;
    foreach (array_filter(array_map('trim', explode('|', (string) ($tx['dz_gen'] ?? '')))) as $g) {
        $p = array_map('trim', explode(':', $g, 2));
        $gens .= '<li role="button" tabindex="0" aria-pressed="false" data-dzg="' . esc_attr(mb_strtolower($p[0])) . '"><b>' . esc_html($p[0]) . '</b>' . (isset($p[1]) ? '<span>' . esc_html($p[1]) . '</span>' : '') . '</li>';
    }
    $chips = '';
    if (false && count($used) > 1) { // 4.26.176 (Andrea): niente pulsanti dei decenni sulla pagina Dizionario
        $chips = '<div class="ir-dz-chips" id="irDzChips" role="group" aria-label="' . esc_attr(ir_t('dz_f')) . '"><button type="button" class="is-on" data-dz="" aria-pressed="true">' . ir_t('dz_all') . '</button>';
        foreach ($defs as $k => $d) if (isset($used[$k])) $chips .= '<button type="button" data-dz="' . esc_attr($k) . '" style="--dz-c:' . esc_attr($d['color']) . '" aria-pressed="false">' . esc_html($d['b']) . '</button>';
        $chips .= '</div>';
    }
    $o = ir_open('dizionario', $page);
    $o .= '<section class="ir-wrap ir-section ir-dz"><p class="ir-kicker">' . ir_t('dz_k') . '</p><h1 class="ir-h2">' . ir_title('dz_t') . '</h1><p class="ir-intro">' . ir_t('dz_i') . '</p>'
        . (trim(wp_strip_all_tags((string) ($s['diz_storia'] ?? ''))) !== '' ? '<p class="ir-dz-stbtn-row"><button type="button" class="ir-dz-stbtn" id="irDzStBtn" aria-haspopup="dialog" aria-controls="irDzStory"><svg viewBox="0 0 24 24" aria-hidden="true" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"><path d="M4 5c3-1.5 5.5-1.5 8 .5v14c-2.5-2-5-2-8-.5zM20 5c-3-1.5-5.5-1.5-8 .5v14c2.5-2 5-2 8-.5z"/></svg><span>' . ir_t('dz_st_btn') . '</span></button></p>' : '')
        . ($gens !== '' ? '<ul class="ir-dz-gens" aria-label="Le generazioni">' . $gens . '</ul>' : '')
        . $chips
        . $temi
        . '<div class="ir-dz-list" id="irDzList">' . $items . '</div><p class="ir-dz-none" id="irDzNone" hidden>Nessuna voce per questa scelta.</p>'
        . '</section>'
        // 4.26.180: il racconto "C'era un tempo", in una finestra (fuori dalla sezione, come le altre finestre)
        . '<div class="ir-fixed ir-modal ir-dzst" id="irDzStory" hidden role="dialog" aria-modal="true" aria-labelledby="irDzStT"><div class="ir-modal-back" data-close></div><div class="ir-win">'
        . '<div class="ir-win-bar"><span class="ir-win-dots"><i></i><i></i><i></i></span><span>Il racconto</span><button class="ir-win-x" type="button" data-close aria-label="Chiudi">' . ir_icon('close') . '</button></div>'
        . '<div class="ir-win-body"><article class="ir-dzst-in"><p class="ir-dzst-k">' . ir_t('dz_st_k') . '</p><h2 class="ir-dzst-t" id="irDzStT">' . ir_title('dz_st_t') . '</h2>'
        . '<div class="ir-dzst-txt" lang="it">' . wp_kses_post((string) ($s['diz_storia'] ?? '')) . '</div>'
        . '<p class="ir-dzst-end"><button type="button" class="ir-dz-stbtn" data-close>← Torna alle parole</button></p></article></div></div></div>'
        ;
    return $o . ir_close(['mode' => 'page', 'tracks' => []]);
}


/* =====================================================================
   PAGINA "CHI SONO"  →  shortcode [infinite_rhythms_chisono]
   Testi: Impostazioni e guida → Racconti
   ===================================================================== */
/** 4.26.7: divide la storia in apertura + tracce. Traccia = Titolo 2 "A1 · Titolo"; la prima citazione è la frase grande. */
function ir_cs_parse($html) {
    $parts = preg_split('~<h2[^>]*>(.*?)</h2>~is', (string) $html, -1, PREG_SPLIT_DELIM_CAPTURE);
    $intro = array_shift($parts); $tracks = []; $side = 'A'; $n = 0;
    for ($i = 0; $i < count($parts); $i += 2) {
        $title = trim(html_entity_decode(wp_strip_all_tags($parts[$i]), ENT_QUOTES, 'UTF-8')); $body = (string) ($parts[$i + 1] ?? '');
        if ($title === '') continue;
        $n++; $code = '';
        if (preg_match('~^\s*([A-Za-z])\s*(\d{1,2})\s*[·\-–—:.|]?\s*(.+)$~u', $title, $m)) { $side = strtoupper($m[1]); $code = $side . (int) $m[2]; $title = trim($m[3]); }
        else $code = $side . $n;
        $big = '';
        if (preg_match('~<blockquote[^>]*>(.*?)</blockquote>~is', $body, $q)) { $big = trim(wp_strip_all_tags($q[1])); $body = str_replace($q[0], '', $body); }
        $tracks[] = ['code' => $code, 'side' => $side, 'title' => $title, 'big' => $big, 'body' => $body, 'id' => 'cs-' . strtolower($code)];
    }
    return [$intro, $tracks];
}
/** 4.26.236: perché esiste il sito e cosa c'è dentro, prima delle tracce. Ogni riga porta alla sua sezione. */
function ir_cs_about($s) {
    $rows = '';
    foreach ([
        ['song', '🎵', home_url('/#cassette'), '#ff2a8a'],
        ['diz', '📺', (string) ($s['diz_url'] ?? ''), '#ffd600'],
        ['anni', '📅', (string) ($s['anni_url'] ?? ''), '#00e5ff'],
        ['gio', '🕹️', (string) ($s['giochi_url'] ?? ''), '#8fbf8a'],
    ] as $r) {
        if ($r[2] === '') continue;
        $rows .= '<li><a class="ir-cs-go" href="' . esc_url($r[2]) . '" style="--q:' . esc_attr($r[3]) . '" data-snd="click"><span class="ir-cs-go-i" aria-hidden="true">' . $r[1] . '</span>'
            . '<span class="ir-cs-go-x"><b>' . ir_t('cs_wh_' . $r[0]) . '</b><span>' . ir_t('cs_wh_' . $r[0] . '_d') . '</span></span><span class="ir-cs-go-f" aria-hidden="true">›</span></a></li>';
    }
    return '<div class="ir-cs-about"><h2 class="ir-cs-about-t">' . ir_title('cs_why_t') . '</h2><p class="ir-cs-why" lang="it">' . ir_t('cs_why') . '</p>'
        . '<h2 class="ir-cs-about-t">' . ir_title('cs_wh_t') . '</h2><ul class="ir-cs-what">' . $rows . '</ul></div>';
}
function ir_render_chisono() {
    $s = ir_settings();
    $home = ir_home_page();
    $page = array_merge(ir_page_fields(), ['key' => 'chisono', 'nome' => 'Chi sono', 'color' => '#ff7ad9', 'bg' => ir_settings()['bg_cs'] ?: ($home ? $home['bg'] : ''), 'bg_m' => ir_settings()['bg_cs'] ? ir_settings()['bg_cs_m'] : '', 'bgpos' => ir_settings()['bg_cs'] ? ir_settings()['bg_cs_pos'] : '']);
    $o = ir_open('chisono', $page);
    list($intro, $tracks) = ir_cs_parse(wp_kses_post($s['cs_storia']));
    $words = count(preg_split('~\s+~u', trim(wp_strip_all_tags($s['cs_storia'])), -1, PREG_SPLIT_NO_EMPTY));
    $min = max(1, (int) round($words / 200));
    $o .= '<div class="ir-cs-prog" aria-hidden="true"><i></i></div>';
    $o .= '<section class="ir-wrap ir-section ir-chisono ir-cs-story"><p class="ir-kicker">' . ir_t('cs_k') . '</p><h1 class="ir-h2">' . ir_title('cs_t') . '</h1>';
    $o .= '<div class="ir-cs-intro">' . wpautop($intro) . '</div>';
    // il nastro delle generazioni: da una bobina all'altra, senza spezzarsi
    $o .= '<figure class="ir-cs-chain" aria-label="' . esc_attr(ir_t('cs_chain_t')) . '"><figcaption>' . ir_t('cs_chain_t') . '</figcaption><ol>';
    foreach (['cs_g1', 'cs_g2', 'cs_g3', 'cs_g4'] as $k => $g) $o .= '<li class="ir-cs-gen ir-cs-gen' . ($k + 1) . '"><span class="ir-cs-reel" aria-hidden="true"></span><span>' . ir_t($g) . '</span></li>';
    $o .= '</ol></figure>' . ir_cs_about($s);
    if ($tracks) {
        $o .= '<nav class="ir-cs-idx" id="cs-tracce" aria-label="Tracce"><p class="ir-cs-idx-h">' . ir_t('cs_idx', ['n' => count($tracks), 'm' => $min]) . '</p>';
        $cur = null;
        foreach ($tracks as $t) {
            if ($t['side'] !== $cur) { if ($cur !== null) $o .= '</ol>'; $cur = $t['side']; $o .= '<p class="ir-cs-idx-side">' . ir_cs_side($cur) . '</p><ol>'; }
            $o .= '<li><a href="#' . esc_attr($t['id']) . '"><b>' . esc_html($t['code']) . '</b><span>' . esc_html($t['title']) . '</span></a></li>';
        }
        $o .= '</ol></nav><div class="ir-cs-tape">';
        $cur = null;
        foreach ($tracks as $t) {
            if ($t['side'] !== $cur) { $cur = $t['side']; $o .= '<h2 class="ir-cs-side"><span class="ir-cs-reel" aria-hidden="true"></span>' . ir_cs_side($cur) . '</h2>'; }
            $o .= '<article class="ir-cs-track" id="' . esc_attr($t['id']) . '"><span class="ir-cs-ring" aria-hidden="true"></span>'
                . '<p class="ir-cs-code">' . esc_html($t['code']) . '</p><h3 class="ir-cs-t">' . esc_html($t['title']) . '</h3>'
                . ($t['big'] !== '' ? '<blockquote class="ir-cs-big"><p>' . esc_html($t['big']) . '</p></blockquote>' : '')
                . '<div class="ir-cs-txt" lang="it">' . wpautop($t['body']) . '</div></article>';
        }
        $o .= '<p class="ir-cs-end"><span class="ir-cs-reel" aria-hidden="true"></span><a class="ir-line" href="#cs-tracce">↑ ' . ir_t('cs_top') . '</a></p></div>';
    }
    $o .= '</section>';
    return $o . ir_close(['mode' => 'page', 'tracks' => []]);
}
function ir_cs_side($l) {
    if ($l === 'A') return ir_t('cs_side_a');
    if ($l === 'B') return ir_t('cs_side_b');
    return esc_html('Lato ' . $l);
}
