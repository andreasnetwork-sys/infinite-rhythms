<?php
/**
 * Infinite Rhythms — Google e condivisioni
 * Descrizione della pagina, anteprima per WhatsApp/Facebook (Open Graph) e indirizzo giusto per ogni anno di Amarcord.
 * Se usi già un plugin SEO (Yoast, Rank Math, All in One SEO, SEOPress) questa parte si fa da parte.
 */
if (!defined('ABSPATH')) exit;

function ir_seo_other_plugin() {
    return defined('WPSEO_VERSION') || class_exists('RankMath') || defined('AIOSEO_VERSION') || defined('SEOPRESS_VERSION') || defined('THE_SEO_FRAMEWORK_VERSION');
}

/** Che pagina del sito è quella aperta: ['tipo' => ..., 'page' => array, 'anno' => int] oppure null. */
function ir_seo_context() {
    static $ctx = false;
    if ($ctx !== false) return $ctx;
    $ctx = null;
    if ($cz = ir_cz_cur()) return $ctx = ['tipo' => 'canzone', 'page' => ir_page($cz['g']), 'anno' => 0, 'brano' => $cz];
    $p = get_queried_object();
    $home = ir_home_page();
    if (is_front_page() && $home) return $ctx = ['tipo' => 'home', 'page' => $home, 'anno' => 0];
    if (!($p instanceof WP_Post)) return $ctx;
    $c = (string) $p->post_content;
    if (preg_match('~\[infinite_rhythms\s+(?:pagina|genere)\s*=\s*["\']?([a-z0-9_-]+)~i', $c, $m) && ($pg = ir_page($m[1]))) {
        $dec = isset($_GET['dec']) ? preg_replace('/\D/', '', (string) $_GET['dec']) : '';
        if ($dec === '60' && !in_array('60', ir_page_decs($pg), true)) $dec = '70';
        if ($dec !== '' && in_array($dec, ir_page_decs($pg), true)) return $ctx = ['tipo' => 'pagina', 'page' => ir_dec_page($pg, $dec), 'anno' => 0, 'dec' => $dec];
        return $ctx = ['tipo' => 'pagina', 'page' => $pg, 'anno' => 0];
    }
    if (has_shortcode($c, 'infinite_rhythms_anni')) return $ctx = ['tipo' => 'anni', 'page' => $home, 'anno' => isset($_GET['anno']) ? (int) $_GET['anno'] : 0];
    foreach (['infinite_rhythms_dizionario' => 'dizionario', 'infinite_rhythms_chisono' => 'chisono', 'infinite_rhythms_giochi' => 'giochi', 'infinite_rhythms_privacy' => 'privacy'] as $sc => $t)
        if (has_shortcode($c, $sc)) return $ctx = ['tipo' => $t, 'page' => $home, 'anno' => 0];
    return $ctx;
}

function ir_seo_desc($ctx) {
    $s = ir_settings();
    $d = '';
    switch ($ctx['tipo']) {
        case 'pagina': case 'home': $d = $ctx['page']['lede'] !== '' ? $ctx['page']['lede'] : $ctx['page']['desc']; break;
        case 'anni':
            if ($ctx['anno'] && function_exists('ir_anni_info')) { $i = ir_anni_info($ctx['anno']); $d = $i['frase'] !== '' ? $i['frase'] : 'Com’era il ' . $ctx['anno'] . ': musica, numeri uno, cinema, TV e curiosità dell’anno.'; }
            else $d = 'Amarcord: anno per anno la musica, i numeri uno, il cinema, la TV e le curiosità del passato.';
            break;
        case 'canzone': $d = ir_cz_desc($ctx['brano']); break;
        case 'dizionario': $d = 'Enciclopop: programmi TV, film, attori, campioni, oggetti e parole degli anni che ci hanno cresciuti.'; break;
        case 'giochi': $d = 'Giochi musicali gratis da fare dal telefono: quiz sulle canzoni, fughe dal passato e sfide sugli anni che ci hanno cresciuti.'; break;
        case 'chisono': $d = wp_strip_all_tags($s['cs_storia'] ?? $s['chi_sono']); break;
    }
    $d = trim(preg_replace('~\s+~', ' ', wp_strip_all_tags((string) $d)));
    if (mb_strlen($d) > 158) $d = rtrim(mb_substr($d, 0, 155), " ,.;:") . '…';
    return $d;
}

/* ---------- 4.26.228: titoli, indirizzi e mappa per Google ----------
   Prima questi pezzi funzionavano solo senza Yoast. Sul sito c'è Yoast, che a tutti i decenni (?dec=) e a tutti gli anni di Amarcord
   (?anno=) dava l'indirizzo della pagina madre: per Google erano doppioni e li scartava. Ora valgono in tutti e due i casi. */

/** "’60, ’70, ’80, ’90 e 2000" */
function ir_seo_decs_txt($decs) {
    $l = array_map(function ($d) { return $d === '2000' ? '2000' : '’' . $d; }, array_values($decs));
    $last = array_pop($l);
    return $l ? implode(', ', $l) . ' e ' . $last : (string) $last;
}

/** Titolo per Google e per la scheda del browser, senza il nome del sito ('' = si lascia quello di WordPress/Yoast). */
function ir_seo_title($ctx) {
    if (!$ctx) return '';
    switch ($ctx['tipo']) {
        case 'home': return 'Le canzoni degli anni ’60, ’70, ’80, ’90 e 2000';
        case 'anni': return $ctx['anno'] ? $ctx['anno'] . ': musica, film, TV e ricordi dell’anno' : 'Amarcord: musica, film e TV anno per anno';
        case 'canzone': return ir_cz_title($ctx['brano']);
        case 'dizionario': return 'Enciclopop: TV, film, oggetti e personaggi di quegli anni';
        case 'giochi': return 'Giochi musicali: quiz e sfide sulle canzoni di ieri';
        case 'pagina':
            $pg = $ctx['page']; $decs = !empty($ctx['dec']) ? [$ctx['dec']] : ir_page_decs($pg);
            $w = ['pop' => 'Le hit degli anni', 'rock' => 'Canzoni rock anni', 'italiana' => 'Canzoni italiane anni', 'dance' => 'Musica dance anni', 'house' => 'Musica house anni',
                'cartoni' => 'Sigle dei cartoni animati anni', 'latina' => 'Musica latina anni'][$pg['key']] ?? '';
            if ($w !== '' && $decs) return $w . ' ' . ir_seo_decs_txt($decs);
            return !empty($ctx['dec']) ? $pg['nome'] : '';
    }
    return '';
}

/** Pagina con un indirizzo suo dentro la stessa pagina di WordPress (un decennio o un anno): qui i testi scritti in Yoast non valgono. */
function ir_seo_is_sub($ctx) { return $ctx && ($ctx['tipo'] === 'canzone' || !empty($ctx['dec']) || ($ctx['tipo'] === 'anni' && $ctx['anno'])); }

/** Indirizzo giusto della pagina aperta. */
function ir_seo_canonical($url) {
    $ctx = ir_seo_context();
    if ($url && $ctx && $ctx['tipo'] === 'canzone') return ir_cz_url($ctx['brano']);
    if (!$url || !ir_seo_is_sub($ctx)) return $url;
    return !empty($ctx['dec']) ? add_query_arg('dec', $ctx['dec'], $url) : add_query_arg('anno', $ctx['anno'], $url);
}
add_filter('get_canonical_url', 'ir_seo_canonical');
add_filter('wpseo_canonical', 'ir_seo_canonical');
add_filter('wpseo_opengraph_url', 'ir_seo_canonical'); // i link di un brano o di una dedica passano dopo (dedica.php, priorità 20)

/* titolo: senza Yoast… */
add_filter('document_title_parts', function ($parts) {
    $ctx = ir_seo_context(); $t = ir_seo_title($ctx);
    if ($t === '') return $parts;
    if ($ctx['tipo'] === 'home') { $parts['title'] = get_bloginfo('name'); $parts['tagline'] = $t; }
    else $parts['title'] = $t;
    return $parts;
});
/* …e con Yoast. Un titolo scritto a mano nella pagina (riquadro Yoast) vince sempre, tranne che per decenni e anni. */
function ir_seo_yoast_title($title) {
    $ctx = ir_seo_context(); $t = ir_seo_title($ctx);
    if ($t === '') return $title;
    if (!ir_seo_is_sub($ctx) && trim((string) get_post_meta((int) get_queried_object_id(), '_yoast_wpseo_title', true)) !== '') return $title;
    $n = get_bloginfo('name');
    return $ctx['tipo'] === 'home' ? $n . ' – ' . $t : $t . ' – ' . $n;
}
add_filter('wpseo_title', 'ir_seo_yoast_title');
add_filter('wpseo_opengraph_title', 'ir_seo_yoast_title');
function ir_seo_yoast_desc($desc) {
    $ctx = ir_seo_context();
    if (!$ctx || (trim((string) $desc) !== '' && !ir_seo_is_sub($ctx))) return $desc;
    $d = ir_seo_desc($ctx);
    return $d !== '' ? $d : $desc;
}
add_filter('wpseo_metadesc', 'ir_seo_yoast_desc');
add_filter('wpseo_opengraph_desc', 'ir_seo_yoast_desc');

/* i link delle dediche non vanno su Google (con Yoast ci pensa dedica.php) */
add_filter('wp_robots', function ($r) { if (!empty($_GET['ded'])) $r['noindex'] = true; return $r; });

/** Indirizzi da aggiungere alla mappa del sito: i decenni di ogni genere (se hanno brani) e gli anni di Amarcord (se hanno pillole). */
function ir_seo_map_urls() {
    $out = []; $host = wp_parse_url(home_url('/'), PHP_URL_HOST);
    foreach (ir_pages() as $k => $p) {
        $decs = ir_page_decs($p); if (!$decs) continue;
        $has = [];
        foreach (ir_get_tracks($k) as $t) $has[ir_dec_of($t['y'], $decs)] = 1;
        foreach ($decs as $d) if (isset($has[$d])) $out[] = add_query_arg('dec', $d, $p['url']);
    }
    $years = array_keys(ir_anni_counts()); sort($years);
    foreach ($years as $y) if ($y >= 1900 && $y <= 2100) $out[] = ir_anni_url($y);
    return array_values(array_filter($out, function ($u) use ($host) { return wp_parse_url($u, PHP_URL_HOST) === $host; }));
}
/** Vecchie pagine dei decenni (es. /rock-80/) che portano altrove: nella mappa non servono. */
function ir_seo_old_page_ids() {
    static $ids = null;
    if ($ids !== null) return $ids;
    $ids = []; $old = ir_legacy_pages();
    if (!$old) return $ids;
    foreach (get_posts(['post_type' => 'page', 'post_status' => 'publish', 'numberposts' => -1, 'no_found_rows' => true]) as $p)
        if (preg_match('~\[infinite_rhythms\s+(?:pagina|genere)\s*=\s*["\']?([a-z0-9_-]+)~i', (string) $p->post_content, $m) && isset($old[$m[1]]) && !ir_page($m[1])) $ids[] = (int) $p->ID;
    return $ids;
}
/* mappa di Yoast (sitemap_index.xml) */
add_filter('wpseo_sitemap_page_content', function ($xml) {
    foreach (ir_seo_map_urls() as $u) $xml .= "\t<url>\n\t\t<loc>" . esc_xml(esc_url_raw($u)) . "</loc>\n\t</url>\n";
    return $xml;
});
add_filter('wpseo_exclude_from_sitemap_by_post_ids', function ($ids) { return array_merge(is_array($ids) ? $ids : [], ir_seo_old_page_ids()); });
add_filter('wpseo_sitemap_exclude_author', '__return_empty_array'); // la pagina dell'autore mostra solo il nome utente: non serve a chi cerca
/* mappa di WordPress (wp-sitemap.xml), se Yoast non c'è */
add_filter('wp_sitemaps_add_provider', function ($prov, $name) { return $name === 'users' ? false : $prov; }, 10, 2);
add_filter('wp_sitemaps_posts_query_args', function ($args, $type) {
    if ($type === 'page') $args['post__not_in'] = array_merge($args['post__not_in'] ?? [], ir_seo_old_page_ids());
    return $args;
}, 10, 2);
add_action('wp_sitemaps_init', function ($maps) {
    $maps->registry->add_provider('decenni', new class extends WP_Sitemaps_Provider {
        public function __construct() { $this->name = 'decenni'; $this->object_type = 'decenni'; }
        public function get_url_list($page_num, $object_subtype = '') {
            return array_map(function ($u) { return ['loc' => $u]; }, array_slice(ir_seo_map_urls(), ($page_num - 1) * 2000, 2000));
        }
        public function get_max_num_pages($object_subtype = '') { return (int) ceil(count(ir_seo_map_urls()) / 2000); }
    });
});

add_action('wp_head', function () {
    $ctx = ir_seo_context();
    if (!$ctx || ir_seo_other_plugin()) return;
    $desc = ir_seo_desc($ctx);
    $title = wp_get_document_title();
    $url = wp_get_canonical_url() ?: home_url(add_query_arg([]));
    if (is_front_page()) $url = home_url('/');
    $bg = $ctx['page'] && $ctx['page']['bg'] ? ir_bg_src($ctx['page']['bg'], 1280) : '';
    $lg = ir_logo_og_url();
    if ($lg && (is_front_page() || !$bg)) $bg = $lg; // 4.26.98: in Home l'anteprima delle condivisioni è il logo; 4.26.248: anche dove manca un'immagine
    if (function_exists('ir_dd_og') && ($dd = ir_dd_og())) { $title = $dd['t']; $desc = $dd['d']; $url = $dd['url']; $bg = $dd['img']; } // 4.26.26: link di un brano o di una dedica
    echo "\n<!-- Infinite Rhythms: descrizione e anteprima -->\n";
    if ($desc !== '') echo '<meta name="description" content="' . esc_attr($desc) . '">' . "\n";
    echo '<meta property="og:type" content="website">' . "\n";
    echo '<meta property="og:site_name" content="' . esc_attr(get_bloginfo('name')) . '">' . "\n";
    echo '<meta property="og:locale" content="it_IT">' . "\n";
    echo '<meta property="og:title" content="' . esc_attr($title) . '">' . "\n";
    if ($desc !== '') echo '<meta property="og:description" content="' . esc_attr($desc) . '">' . "\n";
    echo '<meta property="og:url" content="' . esc_url($url) . '">' . "\n";
    if ($bg) echo '<meta property="og:image" content="' . esc_url($bg) . '">' . "\n" . ($bg === $lg ? '<meta property="og:image:width" content="1200">' . "\n" . '<meta property="og:image:height" content="630">' . "\n" : '') . '<meta name="twitter:card" content="summary_large_image">' . "\n";
    if (is_front_page()) {
        $ld = ['@context' => 'https://schema.org', '@type' => 'WebSite', 'name' => get_bloginfo('name'), 'url' => home_url('/'), 'inLanguage' => 'it-IT'];
        if ($desc !== '') $ld['description'] = $desc;
        echo '<script type="application/ld+json">' . wp_json_encode($ld, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG) . "</script>\n";
    }
}, 2);

/* 4.26.98 — il logo a cassetta come immagine delle condivisioni della Home e delle pagine senza un'immagine (WhatsApp, Facebook…).
   Si spegne in Impostazioni → "Il logo". Funziona anche con Yoast SEO attivo. */
function ir_logo_og_url() {
    $s = ir_settings();
    return !empty($s['logo_og']) ? IR_URL . 'assets/img/logo-condivisione.jpg?v=' . IR_VER : '';
}
add_filter('wpseo_opengraph_image', function ($img) { return is_front_page() && ($lg = ir_logo_og_url()) ? $lg : $img; });
add_filter('wpseo_twitter_image', function ($img) { return is_front_page() && ($lg = ir_logo_og_url()) ? $lg : $img; });
/* 4.26.248: il logo è l'immagine di tutte le pagine che non ne hanno una (Home, generi, decenni, anni, giochi, Enciclopop…).
   Si aggancia al passaggio in cui Yoast ha già messo le sue immagini: un'immagine scelta in Yoast, un brano o una dedica vincono sempre. */
add_filter('wpseo_add_opengraph_additional_images', function ($c) {
    if (!is_object($c) || !method_exists($c, 'add_image') || !method_exists($c, 'has_images') || $c->has_images() || !($lg = ir_logo_og_url())) return $c;
    $c->add_image(['url' => $lg, 'width' => 1200, 'height' => 630, 'type' => 'image/jpeg']);
    return $c;
});
