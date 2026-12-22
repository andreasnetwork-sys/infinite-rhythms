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
    foreach (['infinite_rhythms_dizionario' => 'dizionario', 'infinite_rhythms_chisono' => 'chisono', 'infinite_rhythms_privacy' => 'privacy'] as $sc => $t)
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
        case 'dizionario': $d = 'Enciclopop: programmi TV, film, attori, campioni, oggetti e parole degli anni che ci hanno cresciuti.'; break;
        case 'chisono': $d = wp_strip_all_tags($s['cs_storia'] ?? $s['chi_sono']); break;
    }
    $d = trim(preg_replace('~\s+~', ' ', wp_strip_all_tags((string) $d)));
    if (mb_strlen($d) > 158) $d = rtrim(mb_substr($d, 0, 155), " ,.;:") . '…';
    return $d;
}

/* titolo della scheda del browser con l'anno (es. "2000 – Gli anni – Infinite Rhythms") */
add_filter('document_title_parts', function ($parts) {
    $ctx = ir_seo_context();
    if ($ctx && $ctx['tipo'] === 'anni' && $ctx['anno']) $parts['title'] = $ctx['anno'] . ' – ' . $parts['title'];
    if ($ctx && !empty($ctx['dec'])) $parts['title'] = $ctx['page']['nome']; // es. "Dance '80"
    return $parts;
});

/* ogni anno ha il suo indirizzo (senza questo Google penserebbe che tutti gli anni sono la stessa pagina) */
add_filter('get_canonical_url', function ($url) {
    $ctx = ir_seo_context();
    if ($ctx && $ctx['tipo'] === 'anni' && $ctx['anno']) return add_query_arg('anno', $ctx['anno'], $url);
    if ($ctx && !empty($ctx['dec'])) return add_query_arg('dec', $ctx['dec'], $url);
    return $url;
});

add_action('wp_head', function () {
    $ctx = ir_seo_context();
    if (!$ctx || ir_seo_other_plugin()) return;
    $desc = ir_seo_desc($ctx);
    $title = wp_get_document_title();
    $url = wp_get_canonical_url() ?: home_url(add_query_arg([]));
    if (is_front_page()) $url = home_url('/');
    $bg = $ctx['page'] && $ctx['page']['bg'] ? ir_bg_src($ctx['page']['bg'], 1280) : '';
    if (is_front_page() && ($lg = ir_logo_og_url())) $bg = $lg; // 4.26.98: in Home l'anteprima delle condivisioni è il logo
    if (function_exists('ir_dd_og') && ($dd = ir_dd_og())) { $title = $dd['t']; $desc = $dd['d']; $url = $dd['url']; $bg = $dd['img']; } // 4.26.26: link di un brano o di una dedica
    echo "\n<!-- Infinite Rhythms: descrizione e anteprima -->\n";
    if ($desc !== '') echo '<meta name="description" content="' . esc_attr($desc) . '">' . "\n";
    echo '<meta property="og:type" content="website">' . "\n";
    echo '<meta property="og:site_name" content="' . esc_attr(get_bloginfo('name')) . '">' . "\n";
    echo '<meta property="og:locale" content="it_IT">' . "\n";
    echo '<meta property="og:title" content="' . esc_attr($title) . '">' . "\n";
    if ($desc !== '') echo '<meta property="og:description" content="' . esc_attr($desc) . '">' . "\n";
    echo '<meta property="og:url" content="' . esc_url($url) . '">' . "\n";
    if ($bg) echo '<meta property="og:image" content="' . esc_url($bg) . '">' . "\n" . '<meta name="twitter:card" content="summary_large_image">' . "\n";
    if (is_front_page()) {
        $ld = ['@context' => 'https://schema.org', '@type' => 'WebSite', 'name' => get_bloginfo('name'), 'url' => home_url('/'), 'inLanguage' => 'it-IT'];
        if ($desc !== '') $ld['description'] = $desc;
        echo '<script type="application/ld+json">' . wp_json_encode($ld, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG) . "</script>\n";
    }
}, 2);

/* 4.26.98 — il logo a cassetta come immagine delle condivisioni della Home (WhatsApp, Facebook…).
   Si spegne in Impostazioni → "Il logo". Funziona anche con Yoast SEO attivo. */
function ir_logo_og_url() {
    $s = ir_settings();
    return !empty($s['logo_og']) ? IR_URL . 'assets/img/logo-condivisione.jpg?v=' . IR_VER : '';
}
add_filter('wpseo_opengraph_image', function ($img) { return is_front_page() && ($lg = ir_logo_og_url()) ? $lg : $img; });
add_filter('wpseo_twitter_image', function ($img) { return is_front_page() && ($lg = ir_logo_og_url()) ? $lg : $img; });
add_action('wpseo_add_opengraph_images', function ($c) {
    if (!is_front_page() || !($lg = ir_logo_og_url()) || !is_object($c) || !method_exists($c, 'add_image')) return;
    if (method_exists($c, 'has_images') && $c->has_images()) return; // se Yoast ha già un'immagine, la cambia il filtro qui sopra
    $c->add_image(['url' => $lg, 'width' => 1200, 'height' => 630, 'type' => 'image/jpeg', 'alt' => 'Infinite Rhythms – La musica che non smette di girare']);
});
