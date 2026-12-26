<?php
if (!defined('ABSPATH')) exit;
/* 4.26.26 — anteprima su WhatsApp/Facebook dei link dei brani e delle dediche.
   Un link "?brano=ID" mostra copertina e titolo della canzone; con "&ded=…" mostra "💌 Una canzone per Laura".
   La dedica non si salva da nessuna parte: viaggia dentro il link (vedi Dedica in ir.js). Funziona con Yoast e senza. */

function ir_dd_decode($s) {
    $s = strtr((string) $s, '-_', '+/');
    if (strlen($s) > 1200) return null;
    $j = base64_decode($s . str_repeat('=', (4 - strlen($s) % 4) % 4), true);
    $o = $j !== false ? json_decode($j, true) : null;
    if (!is_array($o)) return null;
    $c = function ($v, $max) {
        $v = wp_strip_all_tags((string) $v);
        $v = preg_replace('~https?://\S+|www\.\S+~i', '', $v);
        return mb_substr(trim(preg_replace('~\s+~u', ' ', $v)), 0, $max);
    };
    $o = ['p' => $c($o['p'] ?? '', 30), 'm' => $c($o['m'] ?? '', 160), 'd' => $c($o['d'] ?? '', 30)];
    if ($o['p'] === '' || $o['d'] === '') return null;
    if (function_exists('ir_gq_bad_words')) {
        $flat = strtr(remove_accents(mb_strtolower($o['p'] . ' ' . $o['m'] . ' ' . $o['d'])), ['0' => 'o', '1' => 'i', '3' => 'e', '4' => 'a', '@' => 'a', '5' => 's', '$' => 's', 'k' => 'c', 'j' => 'i', 'y' => 'i']);
        foreach (preg_split('~[^a-z]+~', $flat) as $tok) foreach (ir_gq_bad_words()['s'] as $w) if ($tok !== '' && strpos($tok, $w) !== false) return null;
    }
    return $o;
}

/** Anteprima del link aperto: ['t' => titolo, 'd' => descrizione, 'img' => immagine, 'url' => indirizzo] oppure null. */
function ir_dd_og() {
    static $memo = false;
    if ($memo !== false) return $memo;
    $memo = null;
    if (function_exists('ir_usati_og') && ($ug = ir_usati_og())) return $memo = $ug; // 4.26.232: link del gioco "Quanti ne hai usati"
    if ($qg = ir_gq_og()) return $memo = $qg; // sfida del quiz del juke-box
    if ($cz = ir_cz_og()) return $memo = $cz; // pagina di una canzone
    if (is_admin() || empty($_GET['brano'])) return $memo;
    $vid = preg_replace('/[^A-Za-z0-9_-]/', '', (string) $_GET['brano']);
    if (strlen($vid) !== 11) return $memo;
    $tr = null;
    foreach (ir_get_tracks() as $t) if ($t['id'] === $vid) { $tr = $t; break; }
    if (!$tr) return $memo;
    $rep = ['titolo' => $tr['t'], 'artista' => $tr['a']];
    $o = !empty($_GET['ded']) ? ir_dd_decode($_GET['ded']) : null;
    if ($o) { $rep += ['per' => $o['p'], 'da' => $o['d']]; $title = ir_t('dd_og_t', $rep); $desc = ir_t('dd_og_d', $rep); }
    else { $title = '«' . $tr['t'] . '» – ' . $tr['a'] . ($tr['y'] !== '' ? ' (' . $tr['y'] . ')' : ''); $desc = ir_t('sh_og_d', $rep); }
    $args = ['brano' => $vid]; if ($o) $args['ded'] = preg_replace('/[^A-Za-z0-9_-]/', '', (string) $_GET['ded']);
    if (!empty($_GET['dec'])) $args['dec'] = preg_replace('/\D/', '', (string) $_GET['dec']);
    if (!empty($_GET['anno'])) $args['anno'] = (int) $_GET['anno'];
    $base = strtok((string) (home_url(add_query_arg([]))), '?');
    return $memo = ['t' => wp_strip_all_tags($title), 'd' => wp_strip_all_tags($desc), 'img' => 'https://i.ytimg.com/vi/' . $vid . '/hqdefault.jpg', 'url' => add_query_arg($args, $base)];
}

/* con Yoast */
add_filter('wpseo_opengraph_title', function ($v) { $o = ir_dd_og(); return $o ? $o['t'] : $v; }, 20);
add_filter('wpseo_opengraph_desc', function ($v) { $o = ir_dd_og(); return $o ? $o['d'] : $v; }, 20);
add_filter('wpseo_opengraph_url', function ($v) { $o = ir_dd_og(); return $o ? $o['url'] : $v; }, 20);
add_filter('wpseo_twitter_title', function ($v) { $o = ir_dd_og(); return $o ? $o['t'] : $v; }, 20);
add_filter('wpseo_twitter_description', function ($v) { $o = ir_dd_og(); return $o ? $o['d'] : $v; }, 20);
add_filter('wpseo_opengraph_image', function ($v) { $o = ir_dd_og(); return $o ? $o['img'] : $v; }, 20);
add_action('wpseo_add_opengraph_images', function ($c) { $o = ir_dd_og(); if ($o && is_object($c) && method_exists($c, 'add_image_by_url')) $c->add_image_by_url($o['img']); return $c; }, 1); // 4.26.248: è un filtro, senza "return" chi viene dopo riceve null
add_filter('wpseo_twitter_image', function ($v) { $o = ir_dd_og(); return $o ? $o['img'] : $v; }, 20);
/* i link con ?brano= non vanno su Google come pagine a sé */
add_filter('wpseo_robots', function ($v) { return !empty($_GET['ded']) ? 'noindex, follow' : $v; }, 20);
