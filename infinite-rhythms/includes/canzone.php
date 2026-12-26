<?php
if (!defined('ABSPATH')) exit;
/* 4.26.244 — una pagina per ogni canzone (Andrea, 26/12/2026): /canzone/napule-e-pino-daniele-2437/
   Prima un brano si apriva solo dentro la pagina del suo decennio (?brano=…) e il "Lo sapevi che…" arrivava al tocco: Google non lo leggeva.
   - Il numero in fondo all'indirizzo è l'ID del brano: se Andrea corregge titolo o artista l'indirizzo vecchio porta da solo a quello nuovo (301).
   - Non si creano pagine in WordPress e non si scrive niente nel database: la pagina usa quella del genere (tema, menu, sfondo).
   - Su Google vanno solo le canzoni con un "Lo sapevi che…" vero e non "Da verificare": le altre pagine si aprono ma hanno noindex.
     Migliaia di pagine quasi vuote farebbero male a tutto il sito.
   - Live Party escluso: sono video interi, non canzoni. */

/** Lunghezza minima del "Lo sapevi che…" (solo testo) per far leggere la pagina a Google. */
const IR_CZ_MIN = 300;

function ir_cz_ok_genre($g) { return !ir_is_live_page($g); }
/** Pezzo finale dell'indirizzo: titolo-artista-ID. */
function ir_cz_slug($t) {
    $s = sanitize_title(remove_accents($t['t'] . ' ' . $t['a']));
    $s = trim(substr(preg_replace('~[^a-z0-9-]+~', '', $s), 0, 80), '-');
    return ($s !== '' ? $s . '-' : '') . (int) $t['p'];
}
function ir_cz_url($t) { return home_url('/canzone/' . ir_cz_slug($t) . '/'); }

/** Il brano della pagina aperta (con i dati di ir_get_tracks) oppure null. */
function ir_cz_cur() { return $GLOBALS['ir_cz_track'] ?? null; }

/** Un brano dal suo ID, se è pubblicato, ha il video e non è un Live Party. */
function ir_cz_track($pid) {
    if ($pid < 1 || get_post_type($pid) !== 'ir_brano' || get_post_status($pid) !== 'publish') return null;
    $g = (string) get_post_meta($pid, '_ir_genere', true);
    if ($g === '' || !ir_cz_ok_genre($g)) return null;
    foreach (ir_get_tracks($g) as $t) if ((int) $t['p'] === (int) $pid) return $t;
    return null;
}

/** "Lo sapevi che…" → HTML (stesse regole di curHTML in ir.js). */
function ir_cz_html($s) {
    $s = trim(str_replace("\r", '', (string) $s));
    if ($s === '') return '';
    if (preg_match('~</?(p|ul|ol|li|br|strong|b|em|i|u|s|a|h\d|span|div|blockquote|hr)\b~i', $s)) {
        if (!preg_match('~<p[\s>]~i', $s)) $s = implode('', array_map(function ($b) {
            $b = trim($b);
            return $b === '' ? '' : (preg_match('~^<(ul|ol|h\d|blockquote|div|hr|table)\b~i', $b) ? $b : '<p>' . str_replace("\n", '<br>', $b) . '</p>');
        }, preg_split('~\n\s*\n~', $s)));
        return preg_replace('~<(/?)h[1-6]\b[^>]*>~i', '<$1h3>', wp_kses_post($s)); // sotto l'h2 "Curiosità"
    }
    $o = ''; $para = []; $list = '';
    $endP = function () use (&$o, &$para) { if ($para) { $o .= '<p>' . implode('<br>', $para) . '</p>'; $para = []; } };
    $endL = function () use (&$o, &$list) { if ($list !== '') { $o .= '</' . $list . '>'; $list = ''; } };
    foreach (explode("\n", $s) as $line) {
        $x = trim($line);
        if ($x === '') { $endP(); $endL(); continue; }
        if (preg_match('~^(?:[•\-*–·▪►✓✔]|(\d+)[.)])\s*(.+)$~u', $x, $m)) {
            $endP(); $want = $m[1] !== '' ? 'ol' : 'ul';
            if ($list !== $want) { $endL(); $o .= '<' . $want . '>'; $list = $want; }
            $o .= '<li>' . preg_replace('~^([^:]{2,70}):\s+(.+)$~us', '<strong>$1:</strong> $2', esc_html($m[2])) . '</li>';
            continue;
        }
        $endL(); $para[] = esc_html($x);
    }
    $endP(); $endL();
    return $o;
}
/** Solo il testo, senza titoletti e senza la riga della fonte. */
function ir_cz_plain($s) {
    $h = preg_replace('~<h3>.*?</h3>|<p>\s*(?:<em>)?\s*Fonte:.*?</p>~is', ' ', ir_cz_html($s));
    return trim(preg_replace('~\s+~u', ' ', html_entity_decode(wp_strip_all_tags(preg_replace('~</(p|li)>|<br\s*/?>~i', ' ', $h)), ENT_QUOTES, 'UTF-8')));
}
/** Questa canzone può andare su Google? */
function ir_cz_indexable($t) {
    if (empty($t['p']) || !ir_cz_ok_genre($t['g']) || mb_strlen(ir_cz_plain($t['c'])) < IR_CZ_MIN) return false;
    return !array_filter((array) get_post_meta($t['p'], '_ir_ai_check', true));
}

/* ---------- l'indirizzo ---------- */
/* La richiesta /canzone/… diventa la pagina WordPress del genere: niente regole da salvare in Permalink. */
add_filter('request', function ($q) {
    if (is_admin()) return $q;
    $path = (string) wp_parse_url((string) ($_SERVER['REQUEST_URI'] ?? ''), PHP_URL_PATH);
    $home = untrailingslashit((string) wp_parse_url(home_url('/'), PHP_URL_PATH));
    if ($home !== '' && strpos($path, $home . '/') === 0) $path = substr($path, strlen($home));
    if (!preg_match('~^/canzone/(?:[^/]*-)?(\d+)/?$~', $path, $m)) return $q;
    $t = ir_cz_track((int) $m[1]);
    $pg = $t ? ir_page($t['g']) : null;
    $id = $pg ? url_to_postid($pg['url']) : 0;
    if (!$id) return $q; // brano tolto: resta la pagina "non trovata" di WordPress
    $GLOBALS['ir_cz_track'] = $t;
    return ['page_id' => $id];
});
add_filter('redirect_canonical', function ($to) { return ir_cz_cur() ? false : $to; });
add_action('template_redirect', function () {
    if (!($t = ir_cz_cur())) return;
    $uri = explode('?', (string) ($_SERVER['REQUEST_URI'] ?? ''), 2);
    $good = ir_cz_url($t);
    if ($uri[0] === (string) wp_parse_url($good, PHP_URL_PATH)) return;
    wp_safe_redirect($good . (isset($uri[1]) && $uri[1] !== '' ? '?' . $uri[1] : ''), 301);
    exit;
}, 1);

/* ---------- la pagina ---------- */
function ir_render_canzone($t) {
    $page = ir_page($t['g']);
    $decs = ir_page_decs($page); $dec = $decs ? ir_dec_of($t['y'], $decs) : '';
    $view = $dec !== '' ? ir_dec_page($page, $dec) : $page;
    $full = $t['t'] . ($t['v'] !== '' ? ' (' . $t['v'] . ')' : '');
    $bid = ir_bio_id($t['a']);
    $years = (array) get_transient('ir_anni_ready') ?: array_keys(array_filter(ir_anni_counts()));
    $hasYear = $t['y'] !== '' && in_array((int) $t['y'], array_map('intval', $years), true);

    $o = ir_open($t['g'], $view) . '<main class="ir-wrap ir-cz" id="brani">'
        . '<nav class="ir-cz-path" aria-label="Percorso"><a href="' . esc_url($page['url']) . '">' . esc_html($page['nome']) . '</a>'
        . ($dec !== '' ? '<i aria-hidden="true">›</i><a href="' . esc_url($view['url']) . '">Anni ' . ($dec === '2000' ? '2000' : '’' . $dec) . '</a>' : '') . '</nav>'
        . '<article data-vid="' . esc_attr($t['id']) . '" class="ir-cz-in">'
        . '<button class="ir-media ir-cz-media" type="button" data-play="0" data-snd="play" aria-label="Riproduci ' . esc_attr($full . ' di ' . $t['a']) . '">'
        . '<img src="https://i.ytimg.com/vi/' . esc_attr($t['id']) . '/hqdefault.jpg" alt="' . esc_attr($full . ' – ' . $t['a']) . '" width="480" height="360" fetchpriority="high" decoding="async">'
        . '<span class="ir-pbtn">' . ir_icon('play') . '</span></button>'
        . '<div class="ir-cz-head"><h1 class="ir-cz-t">' . esc_html($t['t']) . '</h1>'
        . '<p class="ir-cz-a">' . ($bid ? '<button type="button" class="ir-artist-btn" data-bio="' . (int) $bid . '" data-snd="open">' . esc_html($t['a']) . '</button>' : esc_html($t['a']))
        . ($t['y'] !== '' ? ' <span>· ' . esc_html($t['y']) . '</span>' : '') . '</p>'
        . ($t['v'] !== '' ? '<p class="ir-cz-v">' . esc_html($t['v']) . '</p>' : '')
        . '<div class="ir-cz-act"><button class="ir-btn" type="button" data-play="0" data-snd="play">' . ir_icon('play') . 'Ascolta</button>'
        . '<button class="ir-line" type="button" data-share="0" data-snd="click">' . ir_icon('share') . esc_html(ir_t('sh_btn')) . '</button>'
        . '<button class="ir-mini ir-like" type="button" data-like="' . esc_attr($t['id']) . '" data-snd="click" aria-label="' . esc_attr(ir_t('lk_btn')) . '" aria-pressed="false">' . ir_icon('heart') . '<span></span></button></div></div>';
    if ($t['c'] !== '') $o .= '<section class="ir-cz-txt"><h2>' . esc_html(trim(str_replace('★', '', wp_strip_all_tags(ir_t('c_label'))))) . '</h2><div class="ir-m-text" lang="it">' . ir_cz_html($t['c']) . '</div></section>';
    foreach (['e' => 'c_emo', 'o' => 'c_oggi'] as $k => $lbl) if ($t[$k] !== '') $o .= '<section class="ir-cz-txt"><h2>' . ir_t($lbl) . '</h2><div class="ir-m-text" lang="it">' . ir_cz_html($t[$k]) . '</div></section>';
    $o .= '</article><nav class="ir-cz-more" aria-label="Continua">'
        . ($hasYear ? '<a class="ir-line" href="' . esc_url(ir_anni_url((int) $t['y'])) . '">' . ir_icon('tape') . esc_html(ir_t('an_from_track', ['anno' => $t['y']])) . '</a>' : '')
        . '<a class="ir-line" href="' . esc_url($view['url']) . '">' . ir_icon('left') . esc_html('Tutte le canzoni: ' . $view['nome']) . '</a></nav></main>' . ir_cz_ld($t, $page, $view, $dec);
    return $o . ir_close(['mode' => 'canzone', 'tracks' => [$t], 'canon' => ir_cz_url($t)]);
}

/** Dati per Google: il brano e il percorso Home › genere › decennio › brano. */
function ir_cz_ld($t, $page, $view, $dec) {
    $url = ir_cz_url($t);
    $crumbs = [[get_bloginfo('name'), home_url('/')], [$page['nome'], $page['url']]];
    if ($dec !== '') $crumbs[] = [$view['nome'], $view['url']];
    $crumbs[] = [$t['t'], $url];
    $li = [];
    foreach ($crumbs as $i => $c) $li[] = ['@type' => 'ListItem', 'position' => $i + 1, 'name' => $c[0], 'item' => $c[1]];
    $song = ['@type' => 'MusicRecording', '@id' => $url . '#brano', 'name' => $t['t'], 'url' => $url, 'byArtist' => ['@type' => 'MusicGroup', 'name' => $t['a']],
        'genre' => $page['nome'], 'image' => 'https://i.ytimg.com/vi/' . $t['id'] . '/hqdefault.jpg', 'sameAs' => 'https://www.youtube.com/watch?v=' . $t['id']];
    if ($t['y'] !== '') $song['datePublished'] = $t['y'];
    if ($t['v'] !== '') $song['alternateName'] = $t['t'] . ' (' . $t['v'] . ')';
    $ld = ['@context' => 'https://schema.org', '@graph' => [$song, ['@type' => 'BreadcrumbList', 'itemListElement' => $li]]];
    return '<script type="application/ld+json">' . wp_json_encode($ld, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG) . '</script>';
}

/* ---------- titolo, descrizione e anteprima (seo.php e dedica.php li usano con Yoast e senza) ---------- */
function ir_cz_title($t) { return $t['t'] . ' – ' . $t['a'] . ($t['y'] !== '' ? ' (' . $t['y'] . ')' : '') . ($t['c'] !== '' ? ': storia e curiosità' : ''); }
function ir_cz_desc($t) {
    $d = ir_cz_plain($t['c']);
    return $d !== '' ? $d : 'Ascolta «' . $t['t'] . '» di ' . $t['a'] . ($t['y'] !== '' ? ', uscita nel ' . $t['y'] : '') . ', su Infinite Rhythms.';
}
function ir_cz_og() {
    if (!($t = ir_cz_cur()) || !empty($_GET['ded'])) return null;
    return ['t' => '«' . $t['t'] . '» – ' . $t['a'] . ($t['y'] !== '' ? ' (' . $t['y'] . ')' : ''), 'd' => ir_seo_desc(ir_seo_context()), 'img' => 'https://i.ytimg.com/vi/' . $t['id'] . '/hqdefault.jpg', 'url' => ir_cz_url($t)];
}
add_filter('wp_robots', function ($r) { if (($t = ir_cz_cur()) && !ir_cz_indexable($t)) { $r['noindex'] = true; $r['follow'] = true; } return $r; });
add_filter('wpseo_robots', function ($v) { return ($t = ir_cz_cur()) && !ir_cz_indexable($t) ? 'noindex, follow' : $v; }, 20);
add_filter('wpseo_json_ld_output', function ($v) { return ir_cz_cur() ? false : $v; }); // Yoast descriverebbe la pagina del genere
add_filter('wpseo_opengraph_type', function ($v) { return ir_cz_cur() ? 'music.song' : $v; });
// link brevi e "oEmbed" di WordPress porterebbero alla pagina del genere
add_action('wp', function () {
    if (!ir_cz_cur()) return;
    remove_action('wp_head', 'wp_shortlink_wp_head', 10); remove_action('template_redirect', 'wp_shortlink_header', 11);
    remove_action('wp_head', 'wp_oembed_add_discovery_links');
});

/* ---------- mappa per Google: solo le canzoni che ci possono andare ---------- */
function ir_cz_map() {
    $key = 'ir_cz_map_' . get_option('ir_cache_ver', 1) . '_' . IR_VER;
    $m = get_transient($key);
    if (is_array($m)) return $m;
    global $wpdb;
    $mod = [];
    foreach ((array) $wpdb->get_results("SELECT ID, post_modified_gmt d FROM {$wpdb->posts} WHERE post_type = 'ir_brano' AND post_status = 'publish'") as $r) $mod[(int) $r->ID] = $r->d;
    update_meta_cache('post', array_keys($mod));
    $m = []; $seen = [];
    foreach (ir_get_tracks() as $t) {
        if (isset($seen[$t['id'] . $t['g']]) || !ir_cz_indexable($t)) continue;
        $seen[$t['id'] . $t['g']] = 1;
        $m[] = ['loc' => ir_cz_url($t), 'mod' => $mod[(int) $t['p']] ?? ''];
    }
    set_transient($key, $m, 12 * HOUR_IN_SECONDS);
    return $m;
}
/* con Yoast: canzoni-sitemap.xml dentro sitemap_index.xml */
add_action('init', function () {
    global $wpseo_sitemaps;
    if (!is_object($wpseo_sitemaps) || !method_exists($wpseo_sitemaps, 'register_sitemap')) return;
    $wpseo_sitemaps->register_sitemap('canzoni', function () {
        global $wpseo_sitemaps;
        $x = '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">' . "\n";
        foreach (ir_cz_map() as $u) $x .= "\t<url>\n\t\t<loc>" . esc_xml(esc_url_raw($u['loc'])) . '</loc>' . ($u['mod'] > '1' ? "\n\t\t<lastmod>" . esc_xml(mysql2date('c', $u['mod'], false)) . '</lastmod>' : '') . "\n\t</url>\n";
        $wpseo_sitemaps->set_sitemap($x . '</urlset>');
    });
}, 20);
add_filter('wpseo_sitemap_index', function ($x) {
    if (!($m = ir_cz_map())) return $x;
    $last = max(array_column($m, 'mod'));
    return $x . "\t<sitemap>\n\t\t<loc>" . esc_xml(home_url('/canzoni-sitemap.xml')) . '</loc>' . ($last > '1' ? "\n\t\t<lastmod>" . esc_xml(mysql2date('c', $last, false)) . '</lastmod>' : '') . "\n\t</sitemap>\n";
});
/* senza Yoast: wp-sitemap.xml */
add_action('wp_sitemaps_init', function ($maps) {
    $maps->registry->add_provider('canzoni', new class extends WP_Sitemaps_Provider {
        public function __construct() { $this->name = 'canzoni'; $this->object_type = 'canzoni'; }
        public function get_url_list($page_num, $object_subtype = '') { return array_map(function ($u) { return ['loc' => $u['loc']]; }, array_slice(ir_cz_map(), ($page_num - 1) * 2000, 2000)); }
        public function get_max_num_pages($object_subtype = '') { return (int) ceil(count(ir_cz_map()) / 2000); }
    });
});
