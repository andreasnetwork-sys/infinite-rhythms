<?php
if (!defined('ABSPATH')) exit;

/* =====================================================================
   GLI ANNI — pillole del passato divise per anno e per argomento
   - Le pillole si scrivono in "Pillole del passato" (menu del pannello)
   - Pagina /anni/ : elenco degli anni + "Il tuo anno"
   - Pagina /anni/?anno=2000 : tutto sull'anno (pillole + musica di quell'anno)
   - Frase e "ricordo di Andrea" di ogni anno: Impostazioni e guida → Gli anni
   ===================================================================== */

/** Argomenti: chiave => [nome, emoji, colore] (in quest'ordine nella pagina). */
function ir_anni_cats() {
    return [
        'mondo'      => ['Nel mondo', '🌍', '#00e5ff'],
        'italia'     => ['In Italia', '🇮🇹', '#2bff6e'],
        'cinema'     => ['Al cinema', '🎬', '#ffd600'],
        'tv'         => ['In TV', '📺', '#b026ff'],
        'calcio'     => ['Calcio', '⚽', '#ff7a1a'],
        'sport'      => ['Sport e campioni', '🏆', '#ff2a8a'],
        'giochi'     => ['Giochi e giocattoli', '🎮', '#00e5ff'],
        'tecnologia' => ['Tecnologia', '📱', '#7cf2ff'],
        'libri'      => ['Cosa si leggeva', '📚', '#ffb86b'],
        'moda'       => ['Moda e costume', '👗', '#ff7ad9'],
        'altro'      => ['Curiosità', '✨', '#ffd600'],
    ];
}

add_action('init', function () {
    register_post_type('ir_pillola', [
        'labels' => [
            'name' => 'Pillole del passato', 'singular_name' => 'Pillola', 'menu_name' => 'Pillole del passato',
            'all_items' => 'Tutte le pillole', 'add_new' => 'Aggiungi pillola', 'add_new_item' => 'Aggiungi una pillola',
            'edit_item' => 'Modifica pillola', 'new_item' => 'Nuova pillola', 'search_items' => 'Cerca pillole',
            'not_found' => 'Nessuna pillola trovata', 'not_found_in_trash' => 'Nessuna pillola nel cestino',
        ],
        'public' => false, 'show_ui' => true, 'show_in_menu' => 'infinite-rhythms', 'show_in_rest' => false,
        'menu_icon' => 'dashicons-clock', 'menu_position' => 22,
        'supports' => ['title', 'editor'], 'capability_type' => 'post', 'map_meta_cap' => true,
    ]);
});

/** Pillole di un anno, raggruppate per argomento. */
function ir_anni_pills($year) {
    $q = get_posts(['post_type' => 'ir_pillola', 'post_status' => 'publish', 'numberposts' => -1, 'meta_key' => '_ir_anno', 'meta_value' => (int) $year,
        'orderby' => ['menu_order' => 'ASC', 'date' => 'ASC']]);
    $out = [];
    foreach ($q as $p) {
        $c = get_post_meta($p->ID, '_ir_cat', true);
        $out[isset(ir_anni_cats()[$c]) ? $c : 'altro'][] = $p;
    }
    return $out;
}
/** Quanti contenuti ha ogni anno: [anno => n]. */
function ir_anni_counts() {
    global $wpdb;
    $rows = $wpdb->get_results("SELECT m.meta_value y, COUNT(*) n FROM {$wpdb->posts} p JOIN {$wpdb->postmeta} m ON m.post_id=p.ID AND m.meta_key='_ir_anno' WHERE p.post_type='ir_pillola' AND p.post_status='publish' GROUP BY m.meta_value");
    $o = [];
    foreach ($rows as $r) $o[(int) $r->y] = (int) $r->n;
    return $o;
}
/** Brani di un anno presi da tutte le cassette. */
function ir_anni_tracks($year) {
    $out = []; $seen = [];
    foreach (array_keys(ir_genres()) as $g) foreach (ir_get_tracks($g) as $t) {
        if ((int) $t['y'] !== (int) $year || isset($seen[$t['id']])) continue;
        $seen[$t['id']] = 1; $t['n'] = 0; $out[] = $t;
    }
    return $out;
}
function ir_anni_norm($s) {
    $s = strtolower(remove_accents(html_entity_decode((string) $s, ENT_QUOTES, 'UTF-8')));
    $s = preg_replace('/[\(\[].*?[\)\]]/', ' ', $s);
    $s = preg_replace('/\s(feat\.?|ft\.?|featuring|&|and|e|x|vs\.?)\s.*$/', ' ', $s);
    return preg_replace('/[^a-z0-9]+/', '', $s);
}
/** Righe "Artista - Titolo | nota | link YouTube" → voci della classifica. */
function ir_anni_chart($text, $fmt = 'at') {
    $out = [];
    foreach (preg_split('~\r?\n~', (string) $text) as $line) {
        $line = trim($line); if ($line === '') continue;
        $parts = array_map('trim', explode('|', $line));
        $main = preg_replace('/^\s*\d{1,3}\s*(?:[.)\-–:]\s+|\s+(?=\p{Lu}))/u', '', $parts[0]);     // "12. " iniziale
        $peak = '';
        if (preg_match('/\s*\[([^\]]*)\]\s*$/u', $main, $m)) { $peak = trim($m[1]); $main = trim(substr($main, 0, -strlen($m[0]))); } // "[#1, 1999/2000]"
        $at = preg_split('/\s+[-–—]\s+/u', $main, 2);
        if (count($at) < 2) continue;
        if ($fmt === 'ta') $at = [$at[1], $at[0]];
        $link = ''; $note = ''; $cur = '';
        foreach (array_slice($parts, 1) as $x) {
            if (preg_match('~^https?://~', $x)) $link = $x;
            elseif (preg_match('/^(?:💡\s*)?(?:lo\s+)?sapevi(?:\s+che)?\s*(?:[:…]|\.\.\.)\s*(.+)$/iu', $x, $cm)) $cur = trim($cm[1]); // "| Lo sapevi: …"
            elseif ($x !== '') $note = $x;
        }
        if ($note === '' && $peak !== '') $note = 'max ' . $peak;
        $out[] = ['a' => $at[0], 't' => $at[1], 'note' => $note, 'link' => $link, 'cur' => $cur];
        if (count($out) >= 100) break;
    }
    return $out;
}
/** "Lo sapevi che…" già pronto per un numero uno (includes/anni-hp.php), se c'è. */
function ir_hp_default_cur($year, $a, $t) {
    static $map = null;
    if ($map === null) {
        $map = [];
        $f = IR_DIR . 'includes/anni-hp.php';
        foreach ((file_exists($f) ? (array) include $f : []) as $y => $rows) foreach ((array) $rows as $k => $txt) {
            $at = preg_split('/\s+[-–—]\s+/u', $k, 2); if (count($at) < 2) continue;
            $map[(int) $y . '|' . ir_anni_norm($at[1]) . '|' . ir_anni_norm($at[0])] = $txt; // chiave: anno|artista|titolo
        }
    }
    $k = (int) $year . '|' . ir_anni_norm($a) . '|' . ir_anni_norm($t);
    return isset($map[$k]) ? $map[$k] : '';
}
function ir_anni_url($year = null) {
    $s = ir_settings();
    $base = $s['anni_url'] ?: home_url('/anni/');
    return $year ? add_query_arg('anno', (int) $year, $base) : $base;
}
function ir_anni_info($year) {
    $s = ir_settings();
    $i = isset($s['anni_info'][$year]) ? $s['anni_info'][$year] : [];
    return ['bg' => isset($i['bg']) ? $i['bg'] : '', 'frase' => isset($i['frase']) ? $i['frase'] : '', 'ricordo' => isset($i['ricordo']) ? $i['ricordo'] : '',
        'hp' => isset($i['hp']) ? $i['hp'] : '', 'hp_t' => isset($i['hp_t']) ? $i['hp_t'] : '', 'hp_fonte' => isset($i['hp_fonte']) ? $i['hp_fonte'] : '', 'hp_num' => !isset($i['hp_num']) || !empty($i['hp_num']),
        'hp_fmt' => isset($i['hp_fmt']) && $i['hp_fmt'] === 'ta' ? 'ta' : 'at'];
}

/* ---------------- pagina: elenco degli anni oppure un anno ---------------- */
function ir_render_anni() {
    $year = isset($_GET['anno']) ? (int) $_GET['anno'] : 0;
    $s = ir_settings();
    if ($year >= 1900 && $year <= 2100) return ir_render_anno($year);
    $home = ir_home_page();
    $page = array_merge(ir_page_fields(), ['key' => 'anni', 'nome' => 'Gli anni', 'color' => '#00e5ff', 'bg' => ir_settings()['bg_anni'] ?: ($home ? $home['bg'] : ''), 'bg_m' => ir_settings()['bg_anni'] ? ir_settings()['bg_anni_m'] : '', 'bgpos' => ir_settings()['bg_anni'] ? ir_settings()['bg_anni_pos'] : '']);
    $counts = ir_anni_counts();
    // 4.26.47: gli anni scorrono come dischi a 45 giri (carosello), con i decenni per saltare
    $tiles = ''; $decs = [];
    for ($y = (int) $s['anni_da']; $y <= (int) $s['anni_a']; $y++) {
        $n = isset($counts[$y]) ? $counts[$y] : 0;
        $dk = (int) (floor($y / 10) * 10); if (!isset($decs[$dk])) $decs[$dk] = $y;
        $lab = '<span class="ir-yr-disc" aria-hidden="true"><i class="ir-yr-lab"><b>' . $y . '</b></i></span><span class="ir-yr-y">' . $y . '</span>';
        $tiles .= $n
            ? '<a class="ir-yr is-on" data-y="' . $y . '" href="' . esc_url(ir_anni_url($y)) . '">' . $lab . '<span class="ir-yr-go">' . esc_html(ir_t('an_go', ['anno' => $y])) . '</span></a>'
            : '<span class="ir-yr" data-y="' . $y . '">' . $lab . '<small>' . ir_t('an_soon') . '</small></span>';
    }
    $chips = '';
    foreach ($decs as $dk => $first) $chips .= '<button type="button" class="ir-yr-dec" data-y="' . $first . '">' . ($dk >= 2000 ? $dk : '’' . substr((string) $dk, 2)) . '</button>';
    $o = ir_open('anni', $page);
    $o .= '<section class="ir-wrap ir-section ir-anni"><p class="ir-kicker">' . ir_t('an_k') . '</p><h1 class="ir-h2">' . ir_title('an_t') . '</h1><p class="ir-intro">' . ir_t('an_i') . '</p>'
        . '<div class="ir-yr-decs" role="group" aria-label="Decenni">' . $chips . '</div>'
        . '<div class="ir-yr-stage"><div class="ir-yr-rail" id="irYrRail" data-start="' . (int) min(max(1985, (int) $s['anni_da']), (int) $s['anni_a']) . '">' . $tiles . '</div></div>'
        . '<p class="ir-yr-hint">' . ir_icon('left') . ' ' . esc_html(ir_t('an_swipe')) . ' ' . ir_icon('right') . '</p>'
        . '<form class="ir-tuo" id="irTuo" data-url="' . esc_url(ir_anni_url()) . '"><label for="irTuoY">' . ir_t('an_tuo') . '</label><div><input id="irTuoY" type="number" inputmode="numeric" min="' . (int) $s['anni_da'] . '" max="' . (int) $s['anni_a'] . '" placeholder="' . ir_t('an_tuo_ph') . '"><button class="ir-btn ir-btn-sm" type="submit">' . ir_icon('right') . ir_t('an_tuo_btn') . '</button></div><p class="ir-tuo-msg" id="irTuoMsg" hidden></p></form>'
        . '</section>';
    return $o . ir_close(['mode' => 'page', 'tracks' => [], 'anni' => array_keys($counts)]);
}

function ir_render_anno($year) {
    $s = ir_settings();
    $cats = ir_anni_cats();
    $pills = ir_anni_pills($year);
    $tracks = ir_anni_tracks($year);
    $info = ir_anni_info($year);
    $home = ir_home_page();
    $page = array_merge(ir_page_fields(), ['key' => 'anni', 'nome' => (string) $year, 'color' => '#00e5ff', 'bg' => ir_anni_info($year)['bg'] ?: (ir_settings()['bg_anni'] ?: ($home ? $home['bg'] : '')), 'bg_m' => (!ir_anni_info($year)['bg'] && ir_settings()['bg_anni']) ? ir_settings()['bg_anni_m'] : '', 'bgpos' => (!ir_anni_info($year)['bg'] && ir_settings()['bg_anni']) ? ir_settings()['bg_anni_pos'] : '']);
    $counts = ir_anni_counts();
    $years = array_keys($counts); sort($years);
    $prev = null; $next = null;
    foreach ($years as $y) { if ($y < $year) $prev = $y; if ($y > $year && $next === null) $next = $y; }

    // indice degli argomenti presenti
    $chips = '';
    if ($tracks) $chips .= '<a href="#musica" style="--c:#ff2a8a">' . ir_t('an_music') . '</a>';
    foreach ($cats as $k => $c) if (!empty($pills[$k])) $chips .= '<a href="#' . $k . '" style="--c:' . $c[2] . '">' . esc_html($c[0]) . '</a>';

    $o = ir_open('anni', $page);
    $o .= '<section class="ir-wrap ir-yhead"><a class="ir-line ir-yback" href="' . esc_url(ir_anni_url()) . '">' . ir_icon('left') . ir_t('an_all') . '</a>'
        . '<div class="ir-yrow">' // 4.26.72: frecce per l'anno prima e dopo, accanto all'anno
        . ($prev ? '<a class="ir-yarr ir-yarr--prev" href="' . esc_url(ir_anni_url($prev)) . '" title="' . $prev . '" aria-label="Anno precedente: ' . $prev . '" data-snd="click">' . ir_icon('left') . '<small>' . $prev . '</small></a>' : '<span class="ir-yarr is-off" aria-hidden="true"></span>')
        . '<h1 class="ir-ybig" aria-label="' . $year . '">' . $year . '</h1>'
        . ($next ? '<a class="ir-yarr ir-yarr--next" href="' . esc_url(ir_anni_url($next)) . '" title="' . $next . '" aria-label="Anno successivo: ' . $next . '" data-snd="click">' . ir_icon('right') . '<small>' . $next . '</small></a>' : '<span class="ir-yarr is-off" aria-hidden="true"></span>')
        . '</div>'
        . ($info['frase'] !== '' ? '<p class="ir-lede">' . esc_html($info['frase']) . '</p>' : '')
        . '%%HPBTN%%'
        . '</section>';

    $o .= '%%HPSEC%%';
    // 4.26.78: "Il ricordo di Andrea" non si mostra più sul sito (richiesta di Andrea); il testo resta salvato nel pannello

    // classifica dell'anno: i brani già presenti nelle cassette si ascoltano qui, gli altri hanno il link a YouTube
    $chart = ir_anni_chart($info['hp'], $info['hp_fmt']);
    $all = []; foreach (array_keys(ir_genres()) as $g) foreach (ir_get_tracks($g) as $t) $all[ir_anni_norm($t['a']) . '|' . ir_anni_norm($t['t'])] = $t;
    $playlist = $tracks; $hpRows = ''; $hpQueue = [];
    $hpTitle0 = $info['hp_t'] !== '' ? $info['hp_t'] : ir_t('an_hp') . ' ' . $year;
    foreach ($chart as $i => $c) {
        $key = ir_anni_norm($c['a']) . '|' . ir_anni_norm($c['t']);
        $t = isset($all[$key]) ? $all[$key] : null;
        if (!$t && $c['link'] && ($yt = ir_youtube_id($c['link']))) $t = ['id' => $yt, 'a' => $c['a'], 't' => $c['t'], 'v' => '', 'y' => $year, 'c' => '', 'g' => ir_t('an_hp'), 'd' => '', 'p' => 0, 'k' => 0, 'o' => '', 'e' => ''];
        // "Lo sapevi che…": quella della scheda del brano (se è nelle cassette), poi quella scritta nella riga, poi quella già pronta
        $cur = $c['cur'] !== '' ? $c['cur'] : ir_hp_default_cur($year, $c['a'], $c['t']);
        if ($t) {
            $t['g'] = isset($t['p']) && $t['p'] ? $t['g'] : $hpTitle0;
            if ((string) $t['c'] === '' && $cur !== '') { $t['c'] = $cur; $t['p'] = 0; }
            if ($t['y'] === '') $t['y'] = (string) $year;
        }
        $num = '<span class="ir-num">N° <b>' . ($info['hp_num'] ? ($i + 1) : 1) . '</b></span>';
        $bars = '<span class="ir-pbtn">' . ir_icon('play') . '</span><span class="ir-bars" aria-hidden="true"><i></i><i></i><i></i><i></i></span>';
        $acts = $t ? '<span class="ir-foot-r">' . ir_hp_actions($t['id'], count($playlist), (string) $t['c'] !== '') . '</span>' : '<span class="ir-foot-r"></span>';
        $body = '<div class="ir-body"><div class="ir-artist">' . esc_html($c['a']) . '</div><h3 class="ir-ttl">' . esc_html($c['t']) . '</h3>'
            . ($c['note'] !== '' ? '<div class="ir-hp-note">' . esc_html($c['note']) . '</div>' : '') // 4.24.13: la nota (es. settimane al n. 1) su una riga sua
            . '<div class="ir-foot"><span class="ir-year">' . (int) $year . '</span>' . $acts . '<button class="ir-more" type="button" data-more aria-label="Altre azioni" data-snd="click"><svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="5" r="2"/><circle cx="12" cy="12" r="2"/><circle cx="12" cy="19" r="2"/></svg></button></div></div>';
        $lbl = esc_attr($c['t'] . ' · ' . $c['a']);
        if ($t) {
            $idx = count($playlist); $t['n'] = 0; $playlist[] = $t; $hpQueue[] = $idx;
            $hpRows .= '<article class="ir-card ir-hp-card" data-vid="' . esc_attr($t['id']) . '"><button class="ir-media" type="button" data-play="' . $idx . '" data-vid="' . esc_attr($t['id']) . '" data-snd="play" aria-label="' . $lbl . '">'
                . '<img src="https://i.ytimg.com/vi/' . esc_attr($t['id']) . '/hqdefault.jpg" alt="" loading="lazy" decoding="async" width="480" height="360">' . $num . $bars . '</button>' . $body . '</article>';
        } else {
            // video non ancora collegato: lo cerca il sito al primo clic e lo fa partire nel player del sito
            $hpRows .= '<article class="ir-card ir-hp-card"><button class="ir-media" type="button" data-hp-find="' . (int) $year . '|' . (int) $i . '" data-a="' . esc_attr($c['a']) . '" data-t="' . esc_attr($c['t']) . '"' . ($cur !== '' ? ' data-cur="' . esc_attr($cur) . '"' : '') . ' data-g="' . esc_attr($hpTitle0) . '" data-snd="play" aria-label="' . $lbl . '">'
                . '<span class="ir-hp-ph" aria-hidden="true"></span>' . $num . $bars . '</button>' . $body . '</article>';
        }
    }
    if ($tracks) {
        $o .= '<section class="ir-wrap ir-section ir-ysec" id="musica" style="--c:#ff2a8a"><h2 class="ir-ysec-t">' . ir_t('an_music_t', ['anno' => $year]) . '</h2>'
            . '<div class="ir-ymusic"><p>' . esc_html(ir_t('an_music_i', ['n' => count($tracks)])) . '</p><div class="ir-actions ir-lh-act"><button class="ir-btn" id="irPlayAll" type="button" data-snd="play">' . ir_icon('play') . ir_t('g_play') . '</button><button class="ir-line" id="irShuffleAll" type="button" data-snd="play">' . ir_t('g_shuffle') . '</button></div></div></section>';
    }
    $hpTitle = $info['hp_t'] !== '' ? $info['hp_t'] : ir_t('an_hp') . ' ' . $year;
    $hpBtn = $hpSec = '';
    if ($chart) {
        $hpSec = '<section class="ir-wrap ir-ysec ir-hp-sec" id="hitparade" style="--c:#ffd600"><h2 class="ir-ysec-t">' . esc_html($hpTitle) . '</h2>'
            . '<div class="ir-cards ir-hp-cards" data-queue="' . esc_attr(wp_json_encode($hpQueue)) . '">' . $hpRows . '</div>'
            . '</section>'; // 4.26.75: la scritta "Fonte: …" sotto la classifica non si mostra più (richiesta di Andrea); la fonte resta nel pannello
    }
    // 4.26.74: pulsante sotto l'anno che porta dritto alle pillole (richiesta di Andrea)
    $firstCat = ''; foreach ($cats as $k => $c) if (!empty($pills[$k])) { $firstCat = $k; break; }
    if ($firstCat !== '') $hpBtn .= '<p class="ir-ypills-go"><a class="ir-btn ir-btn-sm" href="#' . esc_attr($firstCat) . '" data-snd="click">' . esc_html(ir_t('an_pills_btn', ['anno' => $year])) . ' <svg viewBox="0 0 24 24" aria-hidden="true" width="16" height="16"><path d="M12 4v13m0 0-6-6m6 6 6-6" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"/></svg></a></p>';
    $o = str_replace('%%HPBTN%%', $hpBtn, $o);
    $o = str_replace('%%HPSEC%%', $hpSec, $o);
    foreach ($cats as $k => $c) {
        if (empty($pills[$k])) continue;
        $cards = '';
        foreach ($pills[$k] as $p) {
            $img = get_post_meta($p->ID, '_ir_img', true);
            $cred = get_post_meta($p->ID, '_ir_credit', true);
            $link = get_post_meta($p->ID, '_ir_link', true);
            $cards .= '<article class="ir-pill">'
                . ($img ? '<figure class="ir-pill-img"><img src="' . esc_url($img) . '" alt="" loading="lazy" decoding="async">' . ($cred ? '<figcaption>' . esc_html($cred) . '</figcaption>' : '') . '</figure>' : '')
                . '<h3>' . esc_html(get_the_title($p)) . '</h3><div class="ir-pill-txt">' . wpautop(wp_kses_post($p->post_content)) . '</div>'
                . ($link ? '<a class="ir-pill-link" href="' . esc_url($link) . '" target="_blank" rel="noopener">' . (preg_match('~youtu~', $link) ? ir_t('an_video') : ir_t('an_more')) . ' ↗</a>' : '')
                . '</article>';
        }
        $o .= '<section class="ir-wrap ir-section ir-ysec" id="' . $k . '" style="--c:' . $c[2] . '"><h2 class="ir-ysec-t">' . esc_html($c[0]) . '</h2><div class="ir-pills">' . $cards . '</div></section>';
    }
    if (!$tracks && !$pills) $o .= '<section class="ir-wrap ir-section"><p class="ir-intro">' . ir_t('an_empty') . '</p></section>';

    $o .= '<nav class="ir-wrap ir-ynav">'
        . ($prev ? '<a class="ir-btn ir-btn-sm" href="' . esc_url(ir_anni_url($prev)) . '">' . ir_icon('left') . $prev . '</a>' : '<span></span>')
        . '<a class="ir-line" href="' . esc_url(ir_anni_url()) . '">' . ir_t('an_all') . '</a>'
        . ($next ? '<a class="ir-btn ir-btn-sm" href="' . esc_url(ir_anni_url($next)) . '">' . $next . ir_icon('right') . '</a>' : '<span></span>') . '</nav>';
    return $o . ir_close(['mode' => 'anno', 'tracks' => $playlist, 'nplay' => count($tracks), 'anno' => (int) $year]);
}

/* ---------------- pannello: scheda della pillola ---------------- */
add_action('add_meta_boxes', function () {
    add_meta_box('ir_pillola_box', 'Anno e argomento', 'ir_pillola_box', 'ir_pillola', 'side', 'high');
    add_meta_box('ir_pillola_extra', 'Immagine e link (facoltativi)', 'ir_pillola_extra', 'ir_pillola', 'normal', 'high');
});
function ir_pillola_box($post) {
    wp_nonce_field('ir_pillola', 'ir_pillola_nonce');
    $y = get_post_meta($post->ID, '_ir_anno', true);
    if ($y === '' && isset($_GET['anno'])) $y = (int) $_GET['anno'];
    $c = get_post_meta($post->ID, '_ir_cat', true);
    echo '<p><label><strong>Anno</strong><br><input type="number" name="ir_anno" value="' . esc_attr($y) . '" min="1900" max="2100" style="width:100%" required></label></p>';
    echo '<p><label><strong>Argomento</strong><br><select name="ir_cat" style="width:100%">';
    foreach (ir_anni_cats() as $k => $v) printf('<option value="%s"%s>%s %s</option>', esc_attr($k), selected($c, $k, false), $v[1], esc_html($v[0]));
    echo '</select></label></p><p class="description">Scrivi il testo nel riquadro grande: poche righe, con parole tue.</p>';
}
function ir_pillola_extra($post) {
    $f = function ($k) use ($post) { return esc_attr(get_post_meta($post->ID, $k, true)); };
    echo '<p><label>Immagine (solo foto tue o con licenza libera, es. Wikimedia Commons)<br><input type="url" class="large-text ir-any-field" name="ir_img" value="' . $f('_ir_img') . '"></label> <button type="button" class="button ir-pill-media">Scegli dalla libreria</button></p>';
    echo '<p><label>Autore / licenza dell’immagine (es. “Foto di Mario Rossi, CC BY-SA 4.0”)<br><input type="text" class="large-text" name="ir_credit" value="' . $f('_ir_credit') . '"></label></p>';
    echo '<p><label>Link: video YouTube ufficiale o pagina di approfondimento<br><input type="url" class="large-text" name="ir_link" value="' . $f('_ir_link') . '"></label></p>';
    echo '<p><label>Fonte usata per controllare i fatti (non compare sul sito)<br><input type="text" class="large-text" name="ir_fonte" value="' . $f('_ir_fonte') . '"></label></p>';
    echo '<p><label><input type="checkbox" name="ir_verificata" value="1"' . checked(get_post_meta($post->ID, '_ir_verificata', true), '1', false) . '> <strong>Ho controllato io date e nomi</strong> (serve solo a te per sapere cosa hai già riletto)</label></p>';
    ?><script>jQuery(function($){$(document).on('click','.ir-pill-media',function(e){e.preventDefault();var f=$(this).prev('label').find('input');var fr=wp.media({title:'Scegli un’immagine',library:{type:'image'},multiple:false});fr.on('select',function(){f.val(fr.state().get('selection').first().toJSON().url)});fr.open();});});</script><?php
}
add_action('admin_enqueue_scripts', function ($h) { $sc = get_current_screen(); if ($sc && $sc->post_type === 'ir_pillola') wp_enqueue_media(); });
add_action('save_post_ir_pillola', function ($id) {
    if (!isset($_POST['ir_pillola_nonce']) || !wp_verify_nonce($_POST['ir_pillola_nonce'], 'ir_pillola') || (defined('DOING_AUTOSAVE') && DOING_AUTOSAVE) || !current_user_can('edit_post', $id)) return;
    update_post_meta($id, '_ir_anno', (int) ($_POST['ir_anno'] ?? 0));
    $c = sanitize_key($_POST['ir_cat'] ?? 'altro');
    update_post_meta($id, '_ir_cat', isset(ir_anni_cats()[$c]) ? $c : 'altro');
    update_post_meta($id, '_ir_img', esc_url_raw(wp_unslash($_POST['ir_img'] ?? '')));
    update_post_meta($id, '_ir_credit', sanitize_text_field(wp_unslash($_POST['ir_credit'] ?? '')));
    update_post_meta($id, '_ir_link', esc_url_raw(wp_unslash($_POST['ir_link'] ?? '')));
    update_post_meta($id, '_ir_fonte', sanitize_text_field(wp_unslash($_POST['ir_fonte'] ?? '')));
    update_post_meta($id, '_ir_verificata', !empty($_POST['ir_verificata']) ? '1' : '0');
});
/* elenco nel pannello: colonne Anno e Argomento, filtro per anno */
add_filter('manage_ir_pillola_posts_columns', function ($c) { return ['cb' => $c['cb'], 'title' => 'Titolo', 'ir_anno' => 'Anno', 'ir_cat' => 'Argomento', 'ir_ok' => 'Controllata', 'ir_src' => 'Fonte']; });
add_action('manage_ir_pillola_posts_custom_column', function ($col, $id) {
    if ($col === 'ir_anno') { $y = get_post_meta($id, '_ir_anno', true); printf('<a href="%s"><strong>%s</strong></a>', esc_url(admin_url('edit.php?post_type=ir_pillola&ir_y=' . (int) $y)), esc_html($y)); }
    if ($col === 'ir_ok') echo get_post_meta($id, '_ir_verificata', true) === '1' ? '✅ sì' : '⚠️ da controllare';
    if ($col === 'ir_src') echo esc_html(get_post_meta($id, '_ir_fonte', true) ?: '—');
    if ($col === 'ir_cat') { $c = get_post_meta($id, '_ir_cat', true); $cs = ir_anni_cats(); echo isset($cs[$c]) ? $cs[$c][1] . ' ' . esc_html($cs[$c][0]) : '—'; }
}, 10, 2);
add_action('restrict_manage_posts', function ($pt) {
    if ($pt !== 'ir_pillola') return;
    $cur = isset($_GET['ir_y']) ? (int) $_GET['ir_y'] : 0;
    echo '<select name="ir_y"><option value="">Tutti gli anni</option>';
    foreach (array_keys(ir_anni_counts()) as $y) printf('<option value="%d"%s>%d</option>', $y, selected($cur, $y, false), $y);
    echo '</select>';
});
add_action('pre_get_posts', function ($q) {
    if (!is_admin() || !$q->is_main_query() || $q->get('post_type') !== 'ir_pillola') return;
    if (!empty($_GET['ir_y'])) { $q->set('meta_key', '_ir_anno'); $q->set('meta_value', (int) $_GET['ir_y']); $q->set('posts_per_page', -1); }
    if (!$q->get('orderby')) { $q->set('meta_key', '_ir_anno'); $q->set('orderby', ['meta_value_num' => 'ASC', 'menu_order' => 'ASC', 'date' => 'ASC']); }
});
add_action('admin_notices', function () {
    $sc = get_current_screen();
    if (!$sc || $sc->id !== 'edit-ir_pillola') return;
    echo '<div class="notice notice-info"><p><strong>Pillole del passato (dal 1965 al 2009):</strong> ogni anno ha la stessa scaletta: mondo, Italia, cinema, TV, sport, giochi e giocattoli, moda e il tuo ricordo. Le pillole create da me hanno la fonte e la scritta <strong>“da controllare”</strong>: rileggi date e nomi, correggi con parole tue e spunta “Ho controllato io”. Politica esclusa. Pronti: ' . implode(' · ', array_map(function ($y) { return '<a href="' . esc_url(ir_anni_url($y)) . '" target="_blank">' . $y . ' ↗</a>'; }, range(1965, 2009))) . '</p></div>';
});

/* ---------------- primo avvio: pagina /anni/ e pillole del 2000 ---------------- */
add_action('init', function () {
    if (get_option('ir_anni_done')) return;
    update_option('ir_anni_done', 1, true);
    $wp = get_page_by_path('anni');
    if (!$wp) {
        $tpl = '';
        $ref = ir_page('dance-80');
        if ($ref && $ref['url']) { $rid = url_to_postid($ref['url']); if ($rid) $tpl = (string) get_post_meta($rid, '_wp_page_template', true); }
        $id = wp_insert_post(['post_type' => 'page', 'post_status' => 'publish', 'post_title' => 'Gli anni', 'post_name' => 'anni', 'post_content' => '<!-- wp:shortcode -->[infinite_rhythms_anni]<!-- /wp:shortcode -->']);
        if ($id && !is_wp_error($id)) { if ($tpl && $tpl !== 'default') update_post_meta($id, '_wp_page_template', $tpl); $wp = get_post($id); }
    }
    $s = get_option('ir_settings', []); $s = is_array($s) ? $s : [];
    if ($wp) $s['anni_url'] = get_permalink($wp);
    if (!isset($s['anni_menu'])) $s['anni_menu'] = 1;
    if (empty($s['anni_info'][2000]['frase'])) $s['anni_info'][2000]['frase'] = 'Il nuovo millennio: il Millennium Bug che non arrivò, il Giubileo, il Grande Fratello e il Nokia 3310 in tasca. L’anno in cui tutto sembrava possibile.';
    update_option('ir_settings', $s);
    delete_transient('ir_like_ids'); // il cuore funziona subito anche su questo brano
    if (!get_posts(['post_type' => 'ir_pillola', 'post_status' => 'any', 'numberposts' => 1, 'meta_key' => '_ir_anno', 'meta_value' => 2000, 'fields' => 'ids'])) {
        $i = 0;
        foreach ((array) include IR_DIR . 'includes/anni-2000.php' as $p) {
            $id = wp_insert_post(['post_type' => 'ir_pillola', 'post_status' => 'publish', 'post_title' => $p[1], 'post_content' => $p[2], 'menu_order' => ++$i]);
            if ($id && !is_wp_error($id)) { update_post_meta($id, '_ir_anno', 2000); update_post_meta($id, '_ir_cat', $p[0]); }
        }
    }
}, 33);

/* Hit Parade del 2000 di partenza: i numeri uno della classifica dei singoli (da controllare) */
add_action('init', function () {
    if (get_option('ir_hp2000_done')) return;
    update_option('ir_hp2000_done', 1, true);
    $s = get_option('ir_settings', []); $s = is_array($s) ? $s : [];
    if (!empty($s['anni_info'][2000]['hp'])) return;
    $s['anni_info'][2000]['hp_t'] = 'I numeri uno del 2000';
    $s['anni_info'][2000]['hp_num'] = 0;
    $s['anni_info'][2000]['hp_fonte'] = 'Hit Parade Italia / FIMI (classifica dei singoli)';
    $s['anni_info'][2000]['hp'] = implode("\n", [
        'Eiffel 65 - Move Your Body | gennaio',
        'Lene Marlin - Where I\'m Headed',
        'Piero Pelù - Io ci sarò | aprile',
        'Bon Jovi - It\'s My Life | primavera',
        'Britney Spears - Oops!... I Did It Again | maggio',
        'Paola & Chiara - Vamos a bailar (Esta vida nueva) | giugno-luglio',
        'Bomfunk MC\'s - Freestyler | estate',
        'Ricky Martin - She Bangs | ottobre',
        'U2 - Beautiful Day | novembre',
        'Backstreet Boys - Shape of My Heart',
        'Shivaree - Goodnight Moon | dicembre',
    ]);
    update_option('ir_settings', $s);
}, 34);

/* Trova al volo il video di un brano della classifica (YouTube Data API, chiave nelle impostazioni)
   e lo salva nella classifica, così la volta dopo parte subito. */
add_action('wp_ajax_ir_hp_find', 'ir_hp_find'); add_action('wp_ajax_nopriv_ir_hp_find', 'ir_hp_find');
function ir_hp_find() {
    $year = (int) ($_POST['y'] ?? 0); $i = (int) ($_POST['i'] ?? -1);
    $s = get_option('ir_settings', []); $set = ir_settings();
    $info = ir_anni_info($year); $chart = ir_anni_chart($info['hp'], $info['hp_fmt']);
    if (!isset($chart[$i])) wp_send_json_error(['msg' => 'riga']);
    $c = $chart[$i];
    if ($c['link'] && ($id = ir_youtube_id($c['link']))) wp_send_json_success(['id' => $id]);
    if ($set['yt_key'] === '') wp_send_json_error(['msg' => 'chiave']);
    $lock = 'ir_hpf_' . md5($year . '|' . $i); if (get_transient($lock)) wp_send_json_error(['msg' => 'attendi']); set_transient($lock, 1, 30);
    $hc = (int) get_transient('ir_hpf_hour'); if ($hc >= 40) wp_send_json_error(['msg' => 'attendi']); set_transient('ir_hpf_hour', $hc + 1, HOUR_IN_SECONDS); // 4.26.120: protegge i punti della chiave YouTube
    $r = wp_remote_get('https://www.googleapis.com/youtube/v3/search?' . http_build_query(['part' => 'snippet', 'type' => 'video', 'videoEmbeddable' => 'true', 'maxResults' => 1, 'q' => $c['a'] . ' ' . $c['t'], 'key' => $set['yt_key']]), ['timeout' => 12]);
    if (is_wp_error($r)) wp_send_json_error(['msg' => 'rete']);
    $j = json_decode(wp_remote_retrieve_body($r), true);
    $id = isset($j['items'][0]['id']['videoId']) ? $j['items'][0]['id']['videoId'] : '';
    if (!$id) wp_send_json_error(['msg' => 'nessuno']);
    // salva il link nella riga della classifica
    $lines = preg_split('~\r?\n~', (string) $s['anni_info'][$year]['hp']); $n = -1;
    foreach ($lines as $k => $l) { if (!ir_anni_chart($l, $info['hp_fmt'])) continue; $n++; if ($n === $i) { $lines[$k] = rtrim($l) . ' | https://youtu.be/' . $id; break; } }
    $s['anni_info'][$year]['hp'] = implode("\n", $lines);
    update_option('ir_settings', $s);
    wp_send_json_success(['id' => $id]);
}


/** Cuore e condividi sulle schede della classifica dell'anno. */
function ir_hp_actions($vid, $idx, $info = false) {
    static $likes = null;
    if ($likes === null) $likes = function_exists('ir_likes_all') ? ir_likes_all() : [];
    $n = isset($likes[$vid]) ? (int) $likes[$vid] : 0;
    return ($info ? '<button class="ir-mini" type="button" data-info="' . (int) $idx . '" data-snd="open">' . ir_icon('star') . '<span class="ir-mini-t">' . ir_t('c_btn') . '</span></button>' : '')
        . '<button class="ir-mini ir-like" type="button" data-like="' . esc_attr($vid) . '" data-snd="click" aria-label="' . esc_attr(ir_t('lk_btn')) . '" aria-pressed="false">' . ir_icon('heart') . '<span>' . ($n ?: '') . '</span></button>'
        . '<button class="ir-mini ir-mini-sh" type="button" data-share="' . (int) $idx . '" data-snd="click" aria-label="' . esc_attr(ir_t('sh_btn')) . '">' . ir_icon('share') . '</button>';
}
/** Video delle classifiche degli anni (per i cuori). */
function ir_hp_video_ids() {
    $ids = [];
    $s = ir_settings();
    $from = max(1900, (int) ($s['anni_da'] ?? 1965)); $to = (int) date('Y');
    for ($y = $from; $y <= $to; $y++) {
        $i = ir_anni_info($y);
        if (!empty($i['hp']) && preg_match_all('~(?:v=|youtu\.be/|embed/|shorts/)([A-Za-z0-9_-]{11})~', (string) $i['hp'], $m)) foreach ($m[1] as $v) $ids[$v] = 1;
    }
    return $ids;
}


/** Scaletta fissa di ogni anno: quali argomenti mancano ancora (per il pannello). */
function ir_anni_missing($year) {
    $have = [];
    foreach (get_posts(['post_type' => 'ir_pillola', 'post_status' => 'any', 'numberposts' => -1, 'meta_key' => '_ir_anno', 'meta_value' => (int) $year, 'fields' => 'ids']) as $id) $have[get_post_meta($id, '_ir_cat', true)] = 1;
    $need = ['mondo' => 'Nel mondo', 'italia' => 'In Italia', 'cinema' => 'Al cinema', 'tv' => 'In TV', 'sport' => 'Sport', 'giochi' => 'Giochi e giocattoli', 'moda' => 'Moda e costume'];
    $out = [];
    foreach ($need as $k => $l) { if ($k === 'sport') { if (empty($have['sport']) && empty($have['calcio'])) $out[] = $l; } elseif (empty($have[$k])) $out[] = $l; }
    return $out;
}

/* Aggiornamento 4.24.6: Amarcord dal 1965 al 1980 e anno 1979 di partenza (da controllare; il ricordo resta tuo) */
add_action('init', function () {
    if (get_option('ir_v4246_done')) return;
    update_option('ir_v4246_done', 1, true);
    $s = get_option('ir_settings'); if (!is_array($s)) $s = [];
    $s['anni_da'] = 1965; $s['anni_a'] = 1980;
    if (empty($s['anni_info'][1979]['frase'])) $s['anni_info'][1979]['frase'] = 'Il Milan con la stella, Mennea a 19”72, il Walkman in tasca e Remi in cima alla classifica: la fine degli anni Settanta.';
    if (empty($s['anni_info'][1979]['hp'])) {
        $s['anni_info'][1979]['hp_t'] = 'I numeri uno del 1979';
        $s['anni_info'][1979]['hp_num'] = 0;
        $s['anni_info'][1979]['hp_fmt'] = 'ta';
        $s['anni_info'][1979]['hp_fonte'] = 'Hit Parade Italia (classifica dei singoli) · da controllare';
        $s['anni_info'][1979]['hp'] = implode("\n", [
            'Una donna per amico - Lucio Battisti', 'Meteor Man - D. D. Jackson', 'Too Much Heaven - Bee Gees', 'Mi scappa la pipì, papà - Pippo Franco',
            'Born to Be Alive - Patrick Hernandez', 'Tragedy - Bee Gees', 'Il carrozzone - Renato Zero', 'Knock on Wood - Amii Stewart',
            'Tu sei l’unica donna per me - Alan Sorrenti', 'Soli - Adriano Celentano', 'Se tornassi - Julio Iglesias', 'Remi, le sue avventure - Ragazzi di Remi',
        ]);
        $s['anni_info'][1979]['hp_fmt'] = 'ta';
    }
    update_option('ir_settings', $s);
    if (function_exists('ir_flush_cache')) ir_flush_cache();
    if (!get_posts(['post_type' => 'ir_pillola', 'post_status' => 'any', 'numberposts' => 1, 'meta_key' => '_ir_anno', 'meta_value' => 1979, 'fields' => 'ids'])) {
        $i = 0;
        foreach ((array) include IR_DIR . 'includes/anni-1979.php' as $p) {
            $id = wp_insert_post(['post_type' => 'ir_pillola', 'post_status' => 'publish', 'post_title' => $p[1], 'post_content' => $p[2], 'menu_order' => ++$i]);
            if ($id && !is_wp_error($id)) { update_post_meta($id, '_ir_anno', 1979); update_post_meta($id, '_ir_cat', $p[0]); update_post_meta($id, '_ir_fonte', $p[3]); update_post_meta($id, '_ir_verificata', '0'); }
        }
    }
}, 34);

/* Aggiornamento 4.24.7: anni 1978 e 1977 (stessa scaletta, fatti con fonte da controllare, niente politica, il ricordo resta tuo).
   Non tocca nulla di ciò che hai già scritto: frase e classifica solo se vuote, pillole solo se l'anno non ne ha. */
function ir_anni_seed_year($year, $frase, $hp) {
    $s = get_option('ir_settings'); if (!is_array($s)) $s = [];
    $i = isset($s['anni_info'][$year]) && is_array($s['anni_info'][$year]) ? $s['anni_info'][$year] : [];
    if (empty($i['frase'])) $i['frase'] = $frase;
    if (empty($i['hp'])) {
        $i['hp_t'] = 'I numeri uno del ' . $year;
        $i['hp_num'] = 0;
        $i['hp_fmt'] = 'ta';
        $i['hp_fonte'] = 'Hit Parade Italia (classifica dei singoli) · da controllare';
        $i['hp'] = implode("\n", $hp);
    }
    $s['anni_info'][$year] = $i;
    update_option('ir_settings', $s);
    $f = IR_DIR . 'includes/anni-' . (int) $year . '.php';
    if (file_exists($f) && !get_posts(['post_type' => 'ir_pillola', 'post_status' => 'any', 'numberposts' => 1, 'meta_key' => '_ir_anno', 'meta_value' => (int) $year, 'fields' => 'ids'])) {
        $n = 0;
        foreach ((array) include $f as $p) {
            $id = wp_insert_post(['post_type' => 'ir_pillola', 'post_status' => 'publish', 'post_title' => $p[1], 'post_content' => $p[2], 'menu_order' => ++$n]);
            if ($id && !is_wp_error($id)) { update_post_meta($id, '_ir_anno', (int) $year); update_post_meta($id, '_ir_cat', $p[0]); update_post_meta($id, '_ir_fonte', $p[3]); update_post_meta($id, '_ir_verificata', '0'); }
        }
    }
}
add_action('init', function () {
    if (get_option('ir_v4247_done')) return;
    update_option('ir_v4247_done', 1, true);
    ir_anni_seed_year(1978, 'L’anno dei tre papi, Goldrake in TV, Grease al cinema e l’Italia di Bearzot ai Mondiali d’Argentina.', [
        'Solo tu - Matia Bazar', '...e dirsi ciao - Matia Bazar', 'Gianna - Rino Gaetano', 'Un’emozione da poco - Anna Oxa',
        'Figli delle stelle - Alan Sorrenti', 'Stayin’ Alive - Bee Gees', 'Sotto il segno dei pesci - Antonello Venditti', 'Tu - Umberto Tozzi',
        'Ti avrò - Adriano Celentano', 'Wuthering Heights - Kate Bush', 'Una donna per amico - Lucio Battisti',
    ]);
    ir_anni_seed_year(1977, 'Addio a Carosello, la TV diventa a colori, Elvis se ne va e Guerre stellari arriva al cinema.', [
        'Sei forte papà - Gianni Morandi', 'Honky Tonk Train Blues - Keith Emerson', 'Furia - Mal', 'Tu mi rubi l’anima - Collage',
        'Amarsi un po’ - Lucio Battisti', 'Gonna Fly Now (Tema di Rocky) - Maynard Ferguson', 'I Feel Love - Donna Summer', 'Ti amo - Umberto Tozzi',
        'L’angelo azzurro - Umberto Balsamo', 'Tomorrow - Amanda Lear', 'Don’t Let Me Be Misunderstood - Santa Esmeralda', 'Solo tu - Matia Bazar',
    ]);
    delete_transient('ir_like_ids'); // i cuori funzionano subito anche sui nuovi video
    if (function_exists('ir_flush_cache')) ir_flush_cache();
}, 35);

/* Aggiornamento 4.24.8: anno 1976 (stesso metodo) */
add_action('init', function () {
    if (get_option('ir_v4248_done')) return;
    update_option('ir_v4248_done', 1, true);
    ir_anni_seed_year(1976, 'Il Toro campione, Panatta re della terra rossa, Sandokan in TV e il primo 10 di Nadia Comăneci.', [
        'La tartaruga - Bruno Lauzi', 'Sandokan - Oliver Onions', 'Ancora tu - Lucio Battisti', 'Ramaya - Afric Simone',
        'Non si può morire dentro - Gianni Bella', 'Margherita - Riccardo Cocciante', 'Linda - Pooh', 'Sei forte papà - Gianni Morandi',
    ]);
    delete_transient('ir_like_ids');
}, 36);

/* Aggiornamento 4.24.9: anni 1975 e 1974 (stesso metodo) */
add_action('init', function () {
    if (get_option('ir_v4249_done')) return;
    update_option('ir_v4249_done', 1, true);
    ir_anni_seed_year(1975, 'Lauda riporta la Ferrari sul tetto del mondo, arriva Fantozzi, nasce Microsoft e Amarcord vince l’Oscar.', [
        'E la vita, la vita - Cochi e Renato', "Un corpo e un'anima - Wess e Dori Ghezzi", "Un'altra donna - Cugini di Campagna",
        "You're the First, the Last, My Everything - Barry White", 'Piange... il telefono - Domenico Modugno', "Parlami d'amore Mariù - Mal",
        'Tornerò - Santo California', 'Amore grande, amore libero - Il Guardiano del Faro', 'Buonasera dottore - Claudia Mori',
        'Sabato pomeriggio - Claudio Baglioni', 'Profondo rosso - Goblin',
    ]);
    ir_anni_seed_year(1974, 'Il primo scudetto della Lazio, gli ABBA con Waterloo, Mina e la Carrà a Milleluci e il cubo di Rubik.', [
        'La collina dei ciliegi - Lucio Battisti', 'Alle porte del sole - Gigliola Cinquetti', 'A Blue Shadow - Berto Pisano',
        'Piccola e fragile - Drupi', 'E tu - Claudio Baglioni', "Bella senz'anima - Riccardo Cocciante", 'Bellissima - Adriano Celentano',
    ]);
    delete_transient('ir_like_ids');
}, 37);

/* Aggiornamento 4.24.10: anni 1973 e 1972 (stesso metodo) */
add_action('init', function () {
    if (get_option('ir_v42410_done')) return;
    update_option('ir_v42410_done', 1, true);
    ir_anni_seed_year(1973, 'La fatal Verona, le domeniche a piedi, il primo telefonino e Amarcord al cinema.', [
        'Questo piccolo grande amore - Claudio Baglioni', 'Il mio canto libero - Lucio Battisti', 'Erba di casa mia - Massimo Ranieri',
        'Vincent - Don McLean', 'Crocodile Rock - Elton John', 'Perché ti amo - I Camaleonti', 'Pazza idea - Patty Pravo',
        'Io e te per altri giorni - Pooh', 'La collina dei ciliegi - Lucio Battisti',
    ]);
    ir_anni_seed_year(1972, 'Mina e Battisti insieme a Teatro 10, il Pinocchio di Comencini, Il padrino al cinema e i sette ori di Spitz.', [
        'Pensiero - Pooh', 'La canzone del sole - Lucio Battisti', 'Chitarra suona più piano - Nicola Di Bari', 'Imagine - John Lennon',
        'Jesahel - Delirium', 'Grande, grande, grande - Mina', 'I giardini di marzo - Lucio Battisti', 'Quanto è bella lei - Gianni Nazzaro',
        'Viaggio di un poeta - Dik Dik', 'Il padrino - Santo & Johnny', 'Questo piccolo grande amore - Claudio Baglioni',
    ]);
    delete_transient('ir_like_ids');
    if (function_exists('ir_flush_cache')) ir_flush_cache();
}, 38);

/* Aggiornamento 4.24.12: anni 1971 e 1980 (stesso metodo) */
add_action('init', function () {
    if (get_option('ir_v42412_done')) return;
    update_option('ir_v42412_done', 1, true);
    ir_anni_seed_year(1971, 'Il segno del comando in TV, Trinità al cinema, lo scudetto della rimonta dell’Inter e il primo microprocessore.', [
        'Anna - Lucio Battisti', "Vent'anni - Massimo Ranieri", 'Il cuore è uno zingaro - Nicola Di Bari', '4/3/1943 - Lucio Dalla',
        'Love Story - Francis Lai', 'Pensieri e parole - Lucio Battisti', 'Tanta voglia di lei - Pooh', 'Amore caro, amore bello - Bruno Lauzi',
        'Mamy Blue - Pop Tops', 'Pensiero - Pooh',
    ]);
    ir_anni_seed_year(1980, 'Fantastico, Pac-Man, gli ori di Mennea e della Simeoni a Mosca e il ritorno degli stranieri nel calcio.', [
        'Disco bambina - Heather Parisi', 'Remi, le sue avventure - Ragazzi di Remi', 'My Sharona - The Knack',
        'Video Killed the Radio Star - The Buggles', "L'ape Maia - Katia Svizzero", 'Non so che darei - Alan Sorrenti', 'Luna - Gianni Togni',
        'Olympic Games - Miguel Bosé', 'Amico - Renato Zero', 'Upside Down - Diana Ross', 'You and Me - Spargo',
    ]);
    delete_transient('ir_like_ids');
    if (function_exists('ir_flush_cache')) ir_flush_cache();
}, 39);

/* Aggiornamento 4.24.13: settimane al n. 1 nella nota dei numeri uno (solo nelle righe che non hanno già una nota tua) */
function ir_anni_add_weeks() {
    $f = IR_DIR . 'includes/anni-settimane.php';
    if (!file_exists($f)) return;
    $data = (array) include $f;
    $s = get_option('ir_settings'); if (!is_array($s)) return;
    $ch = false;
    foreach ($data as $year => $rows) {
        if (empty($s['anni_info'][$year]['hp'])) continue;
        $map = [];
        foreach ((array) $rows as $k => $note) { $at = preg_split('/\s+[-–—]\s+/u', $k, 2); if (count($at) === 2) $map[ir_anni_norm($at[0]) . '|' . ir_anni_norm($at[1])] = $note; } // titolo|artista
        $fmt = $s['anni_info'][$year]['hp_fmt'] ?? 'at';
        $lines = preg_split('~\r?\n~', (string) $s['anni_info'][$year]['hp']);
        foreach ($lines as &$line) {
            if (trim($line) === '') continue;
            $parts = array_map('trim', explode('|', $line));
            $has = false;
            foreach (array_slice($parts, 1) as $x) if ($x !== '' && !preg_match('~^https?://~', $x) && !preg_match('/^(?:💡\s*)?(?:lo\s+)?sapevi/iu', $x)) $has = true;
            if ($has) continue; // c'è già una nota tua: non si tocca
            $main = preg_replace('/^\s*\d{1,3}\s*(?:[.)\-–:]\s+|\s+(?=\p{Lu}))/u', '', $parts[0]);
            $main = trim(preg_replace('/\s*\[[^\]]*\]\s*$/u', '', $main));
            $at = preg_split('/\s+[-–—]\s+/u', $main, 2); if (count($at) < 2) continue;
            if ($fmt !== 'ta') $at = [$at[1], $at[0]]; // ora $at = [titolo, artista]
            $k = ir_anni_norm($at[0]) . '|' . ir_anni_norm($at[1]);
            if (!isset($map[$k])) continue;
            array_splice($parts, 1, 0, [$map[$k]]);
            $line = implode(' | ', $parts); $ch = true;
        }
        unset($line);
        $s['anni_info'][$year]['hp'] = implode("\n", $lines);
    }
    if ($ch) { update_option('ir_settings', $s); if (function_exists('ir_flush_cache')) ir_flush_cache(); }
}
add_action('init', function () {
    if (get_option('ir_v42413_done')) return;
    update_option('ir_v42413_done', 1, true);
    ir_anni_add_weeks();
}, 40);

/* Aggiornamento 4.24.15: anni dal 1965 al 1970 (stesso metodo, settimane da Hit Parade Italia) */
add_action('init', function () {
    if (get_option('ir_v42415_done')) return;
    update_option('ir_v42415_done', 1, true);
    ir_anni_seed_year(1965, 'La prima passeggiata nello spazio, il traforo del Monte Bianco, la Grande Inter campione d’Europa e la minigonna.', [
        'Non son degno di te - Gianni Morandi', 'Se piangi, se ridi - Bobby Solo', 'Le colline sono in fiore - New Christy Minstrels',
        'Io che non vivo (senza te) - Pino Donaggio', 'Piangi - Richard Anthony', 'Un anno d\'amore - Mina',
        'Il silenzio - Nini Rosso', 'Ciao ciao - Petula Clark', 'Se non avessi più te - Gianni Morandi',
        'Il mondo - Jimmy Fontana', 'Si fa sera - Gianni Morandi', 'La festa - Adriano Celentano',
        'Il silenzio - Dalida',
    ]);
    ir_anni_seed_year(1966, 'L’alluvione di Firenze, la Corea ai Mondiali, Il buono, il brutto, il cattivo e Il conte di Montecristo in TV.', [
        'La festa - Adriano Celentano', 'Stasera con te - Rita Pavone', 'Lei - Adamo',
        'Nessuno mi può giudicare - Caterina Caselli', 'Il ragazzo della via Gluck - Adriano Celentano', 'Michelle - The Beatles',
        'La fisarmonica - Gianni Morandi', 'Tema - I Giganti', 'Notte di ferragosto - Gianni Morandi',
        'Strangers in the Night - Frank Sinatra', 'Bang Bang - Equipe 84', 'È la pioggia che va - The Rokes',
    ]);
    ir_anni_seed_year(1967, 'Nasce la Hit Parade alla radio, I promessi sposi in TV, addio a Totò e il primo trapianto di cuore.', [
        'È la pioggia che va - The Rokes', 'Se perdo anche te - Gianni Morandi', 'Cuore matto - Little Tony',
        'Un mondo d\'amore - Gianni Morandi', '29 settembre - Equipe 84', 'A chi - Fausto Leali',
        'La coppia più bella del mondo - Adriano Celentano', 'Nel sole - Al Bano', 'A Whiter Shade of Pale - Procol Harum',
        'Parole - Nico e i Gabbiani', 'Mama - Dalida', 'L\'ora dell\'amore - I Camaleonti',
    ]);
    ir_anni_seed_year(1968, 'L’Italia campione d’Europa, l’Odissea in TV, C’era una volta il West e la Terra vista dalla Luna.', [
        'L\'ora dell\'amore - I Camaleonti', 'La tramontana - Antoine', 'Gimme Little Sign - Brenton Wood',
        'La ballata di Bonnie and Clyde - Georgie Fame', 'La bambola - Patty Pravo', 'Luglio - Riccardo Del Turco',
        'Ho scritto t\'amo sulla sabbia - Franco IV e Franco I', 'Azzurro - Adriano Celentano', 'Simon Says - 1910 Fruitgum Company',
        'Applausi - I Camaleonti', 'Tu che m\'hai preso il cuor - Gianni Morandi', 'Zum zum zum - Sylvie Vartan',
    ]);
    ir_anni_seed_year(1969, 'L’uomo sulla Luna, il Milan campione d’Europa, Fellini Satyricon e il primo album di Battisti.', [
        'Una chitarra, cento illusioni - Mino Reitano', 'Scende la pioggia - Gianni Morandi', 'Zingara - Bobby Solo',
        'Ma che freddo fa - Nada', 'Eloise - Barry Ryan', 'Tutta mia la città - Equipe 84',
        'Storia d\'amore - Adriano Celentano', 'Pensando a te - Al Bano', 'Lisa dagli occhi blu - Mario Tessuto',
        'Pensiero d\'amore - Mal', 'Il primo giorno di primavera - Dik Dik', 'Lo straniero - Georges Moustaki',
        'Belinda - Gianni Morandi',
    ]);
    ir_anni_seed_year(1970, 'Italia-Germania 4-3, lo scudetto del Cagliari, Rischiatutto in TV e Trinità al cinema.', [
        'Mi ritorni in mente - Lucio Battisti', 'Ma chi se ne importa - Gianni Morandi', 'Venus - Shocking Blue',
        'Chi non lavora non fa l\'amore - Adriano Celentano', 'La prima cosa bella - Nicola Di Bari', 'Let It Be - The Beatles',
        'It\'s Five O\'Clock - Aphrodite\'s Child', 'Lady Barbara - Renato dei Profeti', 'La lontananza - Domenico Modugno',
        'Insieme - Mina', 'In the Summertime - Mungo Jerry', 'Spring Summer Winter and Fall - Aphrodite\'s Child',
        'Neanderthal Man - Hotlegs', 'Anna - Lucio Battisti',
    ]);
    ir_anni_add_weeks();
    delete_transient('ir_like_ids');
    if (function_exists('ir_flush_cache')) ir_flush_cache();
}, 41);

/* Aggiornamento 4.24.17: anni dal 1981 al 1984 (stesso metodo, settimane da Hit Parade Italia). Gli anni mostrati arrivano al 1984 se prima finivano al 1980. */
add_action('init', function () {
    if (get_option('ir_v42417_done')) return;
    update_option('ir_v42417_done', 1, true);
    $s = get_option('ir_settings'); if (!is_array($s)) $s = [];
    if (!isset($s['anni_a']) || (int) $s['anni_a'] === 1980) { $s['anni_a'] = 1984; update_option('ir_settings', $s); }
    ir_anni_seed_year(1981, 'Lo Space Shuttle, il primo PC, Ricomincio da tre, il gol di Turone e Gioca jouer ballato da tutta Italia.', [
        'Anna dai capelli rossi - I ragazzi dai capelli rossi', 'Woman in Love - Barbra Streisand', 'Maledetta primavera - Loretta Goggi',
        'Sarà perché ti amo - Ricchi e Poveri', 'Gioca jouer - Claudio Cecchetto', 'Amoureux solitaires - Lio',
        'Enola Gay - OMD', '(Out Here) On My Own - Nikka Costa', 'Bette Davis Eyes - Kim Carnes',
        'Cicale - Heather Parisi',
    ]);
    ir_anni_seed_year(1982, 'Campioni del mondo in Spagna, il compact disc, E.T. al cinema e la fucilata di Saronni a Goodwood.', [
        'Cicale - Heather Parisi', 'Reality - Richard Sanderson', 'Storie di tutti i giorni - Riccardo Fogli',
        'Felicità - Al Bano e Romina Power', 'Non succederà più - Claudia Mori', 'Il ballo del qua qua - Romina Power',
        'Paradise - Phoebe Cates', 'Bravi ragazzi - Miguel Bosé', 'Avrai - Claudio Baglioni',
        'Music and Lights - Imagination', 'Der Kommissar - Falco',
    ]);
    ir_anni_seed_year(1983, 'Azzurra alla Coppa America, Drive In, lo scudetto della Roma, lo Swatch e Vamos a la playa.', [
        'Hard to Say I\'m Sorry - Chicago', 'Words - F. R. David', 'Carletto - Corrado',
        'Vacanze romane - Matia Bazar', 'L\'italiano - Toto Cutugno', 'Chì chì chì cò cò cò - Pippo Franco',
        'Billie Jean - Michael Jackson', 'Spiagge - Renato Zero', 'Vamos a la playa - Righeira',
        'Moonlight Shadow - Mike Oldfield', 'Flashdance... What a Feeling - Irene Cara',
    ]);
    ir_anni_seed_year(1984, 'Maradona a Napoli, il Macintosh, il record dell’ora di Moser e Non ci resta che piangere.', [
        'La donna cannone - Francesco De Gregori', 'Ci sarà - Al Bano e Romina Power', 'Love of the Common People - Paul Young',
        'Jump - Van Halen', 'I treni di Tozeur - Alice e Franco Battiato', 'Self Control - Raf',
        'Fotoromanza - Gianna Nannini', 'Friends - Amii Stewart', 'Movin\' On - Novecento',
        'People from Ibiza - Sandy Marton', 'Sounds Like a Melody - Alphaville', 'I Just Called to Say I Love You - Stevie Wonder',
    ]);
    ir_anni_add_weeks();
    delete_transient('ir_like_ids');
    if (function_exists('ir_flush_cache')) ir_flush_cache();
}, 42);

/* Dopo il salvataggio delle impostazioni (es. nuovi link dei numeri uno) i cuori funzionano subito. */
add_action('update_option_ir_settings', function () { delete_transient('ir_like_ids'); });

/* Aggiornamento 4.24.20: numeri uno 1971–1975 ricontrollati settimana per settimana su Hit Parade Italia.
   Rifà l'elenco di quegli anni: aggiunge i brani che mancavano, toglie quelli che al n. 1 non ci sono mai arrivati,
   aggiorna le settimane. Le righe che restano tengono il tuo link YouTube, la tua nota e il tuo "Lo sapevi". */
function ir_anni_fix_year($year, $drop) {
    $f = IR_DIR . 'includes/anni-settimane.php';
    if (!file_exists($f)) return false;
    $weeks = (array) include $f;
    if (empty($weeks[$year])) return false;
    $s = get_option('ir_settings'); if (!is_array($s) || empty($s['anni_info'][$year]['hp'])) return false;
    $fmt = $s['anni_info'][$year]['hp_fmt'] ?? 'at';
    $key = function ($t, $a) { return ir_anni_norm($t) . '|' . ir_anni_norm($a); };
    $dropk = [];
    foreach ($drop as $d) { $at = preg_split('/\s+[-–—]\s+/u', $d, 2); $dropk[$key($at[0], $at[1])] = 1; }
    $old = []; $other = [];
    foreach (preg_split('~\r?\n~', (string) $s['anni_info'][$year]['hp']) as $line) {
        if (trim($line) === '') continue;
        $parts = array_map('trim', explode('|', $line));
        $main = preg_replace('/^\s*\d{1,3}\s*(?:[.)\-–:]\s+|\s+(?=\p{Lu}))/u', '', $parts[0]);
        $main = trim(preg_replace('/\s*\[[^\]]*\]\s*$/u', '', $main));
        $at = preg_split('/\s+[-–—]\s+/u', $main, 2);
        if (count($at) < 2) { $other[] = $line; continue; }
        if ($fmt !== 'ta') $at = [$at[1], $at[0]]; // ora [titolo, artista]
        $k = $key($at[0], $at[1]);
        if (isset($dropk[$k])) continue;          // mai arrivato al n. 1: si toglie
        if (isset($old[$k])) continue;            // doppione
        $old[$k] = $parts;
    }
    $out = [];
    foreach ($weeks[$year] as $ta => $note) {
        $at = preg_split('/\s+[-–—]\s+/u', $ta, 2); if (count($at) < 2) continue;
        $k = $key($at[0], $at[1]);
        if (isset($old[$k])) {
            $parts = $old[$k]; unset($old[$k]);
            $rest = []; $mine = false;
            foreach (array_slice($parts, 1) as $x) {
                if ($x === '') continue;
                if (preg_match('/^\d+\s+settiman[ae]\s+al\s+n\.\s*1/iu', $x)) continue; // vecchio conteggio
                if (!preg_match('~^https?://~', $x) && !preg_match('/^(?:💡\s*)?(?:lo\s+)?sapevi/iu', $x)) $mine = true;
                $rest[] = $x;
            }
            if (!$mine) array_unshift($rest, $note);
            $out[] = implode(' | ', array_merge([$parts[0]], $rest));
        } else {
            $out[] = ($fmt === 'ta' ? $at[0] . ' - ' . $at[1] : $at[1] . ' - ' . $at[0]) . ' | ' . $note;
        }
    }
    foreach ($old as $parts) $out[] = implode(' | ', $parts); // righe aggiunte da te: restano in fondo
    foreach ($other as $line) $out[] = $line;
    $s['anni_info'][$year]['hp'] = implode("\n", $out);
    update_option('ir_settings', $s);
    return true;
}
add_action('init', function () {
    if (get_option('ir_v42420_done')) return;
    update_option('ir_v42420_done', 1, true);
    $drop = [
        1971 => ['Il cuore è uno zingaro - Nicola Di Bari', 'Mamy Blue - Pop Tops'],
        1972 => ['Imagine - John Lennon'],
        1973 => ['Erba di casa mia - Massimo Ranieri'],
        1974 => ['La collina dei ciliegi - Lucio Battisti'],
        1975 => ["Parlami d'amore Mariù - Mal"],
    ];
    foreach ($drop as $y => $d) ir_anni_fix_year($y, $d);
    delete_transient('ir_like_ids');
    if (function_exists('ir_flush_cache')) ir_flush_cache();
}, 58);

/* Aggiornamento 4.26.44: anni dal 1985 al 1989 (stesso metodo; numeri uno e settimane dalle liste di Hit Parade Italia, da ricontrollare).
   Gli anni mostrati arrivano al 1989 se prima finivano al 1984. Il ricordo resta tuo. */
add_action('init', function () {
    if (get_option('ir_v42644_done')) return;
    update_option('ir_v42644_done', 1, true);
    $s = get_option('ir_settings'); if (!is_array($s)) $s = [];
    if (!isset($s['anni_a']) || (int) $s['anni_a'] === 1984) { $s['anni_a'] = 1989; update_option('ir_settings', $s); }
    ir_anni_seed_year(1985, 'Live Aid, lo scudetto del Verona, Quelli della notte e Into the Groove per tutto l’autunno.', [
        'Careless Whisper - George Michael', 'Do They Know It\'s Christmas? - Band Aid', 'The Wild Boys - Duran Duran', 'Noi, ragazzi di oggi - Luis Miguel', 'Una storia importante - Eros Ramazzotti', 'We Are the World - USA for Africa', 'A View to a Kill - Duran Duran', '19 - Paul Hardcastle', 'L\'estate sta finendo - Righeira', 'Into the Groove - Madonna', 'Alive and Kicking - Simple Minds', 'Election Day - Arcadia',
    ]);
    ir_anni_seed_year(1986, 'La cometa di Halley, la mano de Dios di Maradona, Top Gun e Adesso tu di Eros.', [
        'Election Day - Arcadia', 'Take On Me - A-ha', 'Diamond - Via Verdi', 'Ti sento - Matia Bazar', 'Adesso tu - Eros Ramazzotti', 'You Can Leave Your Hat On - Joe Cocker', 'Live to Tell - Madonna', 'Run to Me - Tracy Spencer', 'Papa Don\'t Preach - Madonna', 'Easy Lady - Spagna', 'Holiday Rap - MC Miker G & DJ Sven', 'Notorious - Duran Duran', 'The Final Countdown - Europe',
    ]);
    ir_anni_seed_year(1987, 'Il primo scudetto del Napoli, Si può dare di più, L’ultimo imperatore e Indietro tutta!', [
        'The Final Countdown - Europe', 'Si può dare di più - Gianni Morandi, Enrico Ruggeri e Umberto Tozzi', 'Electrica Salsa - OFF', 'Loving You Is Sweeter Than Ever - Nick Kamen', 'C\'est la ouate - Caroline Loeb', 'Let It Be - Ferry Aid', 'I Wanna Dance with Somebody (Who Loves Me) - Whitney Houston', 'Who\'s That Girl - Madonna', 'Bad - Michael Jackson', 'Faith - George Michael', 'La Bamba - Los Lobos',
    ]);
    ir_anni_seed_year(1988, 'Tomba la bomba a Calgary, Nuovo Cinema Paradiso, Striscia la notizia e Gimme Five.', [
        'La Bamba - Los Lobos', 'Pump Up the Volume - MARRS', 'Sì, la vita è tutta un quiz - Renzo Arbore', 'Perdere l\'amore - Massimo Ranieri', 'L\'amore rubato - Luca Barbarossa', 'I\'m Not Scared - Eighth Wonder', 'Gimme Five - Jovanotti', 'Tell Me - Nick Kamen', 'Gimme Five 2 - Jovanotti', 'I Don\'t Want Your Love - Duran Duran', 'Desire - U2', 'È qui la festa? - Jovanotti', 'C\'è da spostare una macchina - Francesco Salvi',
    ]);
    ir_anni_seed_year(1989, 'Cade il Muro di Berlino, il Milan campione d’Europa, il Game Boy e la Lambada.', [
        'C\'è da spostare una macchina - Francesco Salvi', '051/222525 - Fabio Concato', 'Esatto! - Francesco Salvi', 'Like a Prayer - Madonna', 'When the Night Comes - Joe Cocker', 'Express Yourself - Madonna', 'Viva la mamma - Edoardo Bennato', 'Lambada - Kaoma',
    ]);
    ir_anni_add_weeks();
    delete_transient('ir_like_ids'); delete_transient('ir_anni_ready');
    if (function_exists('ir_flush_cache')) ir_flush_cache();
}, 60);

/* Aggiornamento 4.26.45: anni dal 1990 al 2009 (il 2000 c'era già e non si tocca). Numeri uno dalle liste di Wikipedia
   (Hit Parade Italia fino al 1996, Musica e dischi / FIMI dopo), settimane solo dove la lista è chiara: tutto da ricontrollare.
   Gli anni mostrati arrivano al 2009 se prima finivano al 1989 (o al 1984). Il ricordo resta tuo. */
add_action('init', function () {
    if (get_option('ir_v42645_done')) return;
    update_option('ir_v42645_done', 1, true);
    $s = get_option('ir_settings'); if (!is_array($s)) $s = [];
    if (!isset($s['anni_a']) || in_array((int) $s['anni_a'], [1984, 1989], true)) { $s['anni_a'] = 2009; update_option('ir_settings', $s); }
    ir_anni_seed_year(1990, 'Le notti magiche di Italia ’90, i gol di Schillaci, Pretty Woman al cinema e Un’estate italiana ovunque.', [
        'Lambada - Kaoma', 'Un\'estate italiana - Edoardo Bennato e Gianna Nannini', 'Nothing Compares 2 U - Sinéad O\'Connor', 'Vattene amore - Amedeo Minghi e Mietta', 'Vogue - Madonna', 'Sotto questo sole - Francesco Baccini e Ladri di Biciclette', 'Scandalo - Gianna Nannini', 'I\'m Your Baby Tonight - Whitney Houston', 'I\'ve Been Thinking About You - Londonbeat', 'Attenti al lupo - Lucio Dalla',
    ]);
    ir_anni_seed_year(1991, 'La Sampdoria campione, Johnny Stecchino, i Simpson in TV, Sonic e Black or White di Michael Jackson.', [
        'I\'ve Been Thinking About You - Londonbeat', 'Attenti al lupo - Lucio Dalla', 'Sadeness (Part I) - Enigma', 'Se stiamo insieme - Riccardo Cocciante', 'Gypsy Woman (She\'s Homeless) - Crystal Waters', 'Rapput (senza fiato) - Claudio Bisio e Rocco Tanica', 'The Fly - U2', 'Black or White - Michael Jackson',
    ]);
    ir_anni_seed_year(1992, 'Il Milan imbattibile, Mediterraneo da Oscar, il Karaoke di Fiorello e Rhythm Is a Dancer tutta l’estate.', [
        'Black or White - Michael Jackson', 'Mysterious Ways - U2', 'Don\'t Let the Sun Go Down on Me - George Michael e Elton John', 'Human Touch - Bruce Springsteen', 'Why - Annie Lennox', 'Rhythm Is a Dancer - Snap!', 'Hanno ucciso l\'Uomo Ragno - 883', 'This Used to Be My Playground - Madonna', 'Erotica - Madonna', 'Deeper and Deeper - Madonna',
    ]);
    ir_anni_seed_year(1993, 'Il Web libero per tutti, Jurassic Park, il Pallone d’oro a Baggio, Doom e La solitudine di Laura Pausini.', [
        'Deeper and Deeper - Madonna', 'Dur dur d\'être bébé! - Jordy', 'Gli spari sopra - Vasco Rossi', 'Mistero - Enrico Ruggeri', 'La solitudine - Laura Pausini', 'Sei un mito - 883', 'All That She Wants - Ace of Base', 'What Is Love - Haddaway', 'Mr. Vain - Culture Beat', 'Living on My Own - Freddie Mercury', 'Penso positivo - Jovanotti',
    ]);
    ir_anni_seed_year(1994, 'Il tunnel della Manica, il rigore di Baggio a Pasadena, Il postino e The Rhythm of the Night.', [
        'Penso positivo - Jovanotti', 'All for Love - Bryan Adams, Rod Stewart e Sting', 'The Rhythm of the Night - Corona', 'Serenata rap - Jovanotti', 'Streets of Philadelphia - Bruce Springsteen', 'Eins, Zwei, Polizei - Mo-Do', 'Change - Molella', 'Sweet Dreams - La Bouche', '7 Seconds - Youssou N\'Dour e Neneh Cherry', 'The Mountain of King - Digital Boy', 'Strange Love - Kina',
    ]);
    ir_anni_seed_year(1995, 'Windows 95, Carramba!, lo scudetto della Juve di Lippi, Tomba campione e Boombastic.', [
        'Strange Love - Kina', 'Believe - Elton John', 'Baby Baby - Corona', 'Missing - Everything but the Girl', 'Scream - Michael Jackson e Janet Jackson', 'The Colour Inside - Ti.Pi.Cal.', 'Hideaway - De\'Lacy', 'Me and You - Alexia e Double You', 'Boombastic - Shaggy', 'Gangsta\'s Paradise - Coolio',
    ]);
    ir_anni_seed_year(1996, 'La Juve campione d’Europa, Il ciclone al cinema, il Tamagotchi in tasca e Children di Robert Miles.', [
        'Gangsta\'s Paradise - Coolio', 'Children - Robert Miles', 'La terra dei cachi - Elio e le Storie Tese', 'Più bella cosa - Eros Ramazzotti', 'Fastlove - George Michael', 'Don\'t Stop Movin\' - Livin\' Joy', 'Fable - Robert Miles', 'Killing Me Softly - Fugees', 'Born Slippy - Underworld', 'One and One - Robert Miles',
    ]);
    ir_anni_seed_year(1997, 'Addio a Lady Diana, La vita è bella, Ronaldo all’Inter, il Superenalotto e Candle in the Wind.', [
        'One and One - Robert Miles', 'Discothèque - U2', 'Laura non c\'è - Nek', 'Blood on the Dance Floor - Michael Jackson', 'Un giorno così - 883', 'Around the World - Daft Punk', 'I\'ll Be Missing You - Puff Daddy e Faith Evans', 'Bitter Sweet Symphony - The Verve', 'Candle in the Wind 1997 - Elton John', 'Breathe - Midge Ure',
    ]);
    ir_anni_seed_year(1998, 'Titanic al cinema, Pantani in giallo e in rosa, Google appena nato e Ciao Darwin in TV.', [
        'Candle in the Wind 1997 - Elton John', 'My Heart Will Go On - Celine Dion', 'Frozen - Madonna', 'La copa de la vida - Ricky Martin', 'Da me a te - Claudio Baglioni', 'Life - Des\'ree', 'I Don\'t Want to Miss a Thing - Aerosmith', 'Iris - Goo Goo Dolls', 'Believe - Cher',
    ]);
    ir_anni_seed_year(1999, 'L’euro in banca, l’eclissi di agosto, Matrix al cinema, Passaparola e Il mio nome è mai più.', [
        'Believe - Cher', 'Pretty Fly (For a White Guy) - The Offspring', 'Oggi sono io - Alex Britti', '...Baby One More Time - Britney Spears', 'I Want It That Way - Backstreet Boys', 'Flat Beat - Mr. Oizo', 'Il mio nome è mai più - Ligabue, Jovanotti e Piero Pelù', '50 Special - Lùnapop', 'La fine del millennio - Vasco Rossi',
    ]);
    ir_anni_seed_year(2001, 'Lo scudetto della Roma, Wikipedia e l’iPod appena nati, Valentino in 500 e Tre parole tutta l’estate.', [
        'Goodnight Moon - Shivaree', 'Stan - Eminem', 'Luce (tramonti a nord est) - Elisa', 'Down Down Down - Lollipop', 'It\'s Raining Men - Geri Halliwell', 'Tre parole - Valeria Rossi', 'Xdono - Tiziano Ferro', 'Can\'t Get You Out of My Head - Kylie Minogue', 'Somethin\' Stupid - Robbie Williams e Nicole Kidman',
    ]);
    ir_anni_seed_year(2002, 'L’euro in tasca, il 5 maggio dell’Inter, la Corea ai Mondiali, Spider-Man e The Ketchup Song.', [
        'Somethin\' Stupid - Robbie Williams e Nicole Kidman', 'Whenever, Wherever - Shakira', 'Questa è la mia vita - Ligabue', 'Domani smetto - Articolo 31', 'Moi... Lolita - Alizée', 'By the Way - Red Hot Chili Peppers', 'The Ketchup Song - Las Ketchup', 'All the Things She Said - t.A.T.u.', 'Die Another Day - Madonna', 'Lose Yourself - Eminem', 'Feel - Robbie Williams',
    ]);
    ir_anni_seed_year(2003, 'Il derby di Manchester, il blackout di settembre, l’ultimo volo del Concorde e Obsesión di Aventura.', [
        'Feel - Robbie Williams', 'Mundian To Bach Ke - Panjabi MC', 'Almeno tu nell\'universo - Elisa', 'Gocce di memoria - Giorgia', 'Un\'emozione per sempre - Eros Ramazzotti', 'Bring Me to Life - Evanescence', 'Get Busy - Sean Paul', 'Obsesión - Aventura',
    ]);
    ir_anni_seed_year(2004, 'Facebook appena nato, l’oro di Baldini ad Atene, la Grecia campione d’Europa e Dragostea din tei.', [
        'Obsesión - Aventura', 'Dragostea din tei - Haiducii', 'Left Outside Alone - Anastacia', 'A chi mi dice - Blue', 'Universal Prayer - Tiziano Ferro e Jamelia', 'Calma e sangue freddo - Luca Dirisio', 'Resta in ascolto - Laura Pausini', 'Vertigo - U2', 'Do They Know It\'s Christmas? - Band Aid 20',
    ]);
    ir_anni_seed_year(2005, 'YouTube appena nato, Ballando con le stelle, la notte di Istanbul e La camisa negra.', [
        'Do They Know It\'s Christmas? - Band Aid 20', 'Cleptomania - Sugarfree', 'Angelo - Francesco Renga', 'I bambini fanno "ooh..." - Povia', 'Army of Lovers - Lee Ryan', 'La camisa negra - Juanes', 'Big City Life - Mattafix', 'Hung Up - Madonna',
    ]);
    ir_anni_seed_year(2006, 'Campioni del mondo a Berlino, le Olimpiadi di Torino, Plutone declassato e Svegliarsi la mattina.', [
        'Hung Up - Madonna', 'Sorry - Madonna', 'I Belong to You - Eros Ramazzotti e Anastacia', 'Svegliarsi la mattina - Zero Assoluto', 'Sei nell\'anima - Gianna Nannini', 'Hips Don\'t Lie - Shakira', 'Stop! Dimentica - Tiziano Ferro', 'Siamo una squadra fortissimi - Checco Zalone', 'Io canto - Laura Pausini', 'The Saints Are Coming - U2 e Green Day',
    ]);
    ir_anni_seed_year(2007, 'L’iPhone, il Milan campione d’Europa ad Atene, Ratatouille e Relax, Take It Easy di Mika.', [
        'Io canto - Laura Pausini', 'Grace Kelly - Mika', 'Ti regalerò una rosa - Simone Cristicchi', 'Pensa - Fabrizio Moro', 'Beautiful Liar - Beyoncé e Shakira', 'Relax, Take It Easy - Mika', 'Domo mia - Tazenda e Eros Ramazzotti', 'Non siamo soli - Eros Ramazzotti e Ricky Martin', 'Niente paura - Ligabue',
    ]);
    ir_anni_seed_year(2008, 'Le Olimpiadi di Pechino, l’oro della Pellegrini, X Factor, Gomorra e Non ti scordar mai di me.', [
        'Apologize - Timbaland e OneRepublic', 'Colpo di fulmine - Giò Di Tonno e Lola Ponce', 'Il mondo che vorrei - Vasco Rossi', '4 Minutes - Madonna', 'A te - Jovanotti', 'Non ti scordar mai di me - Giusy Ferreri', 'I Kissed a Girl - Katy Perry', 'Alla mia età - Tiziano Ferro', 'Novembre - Giusy Ferreri',
    ]);
    ir_anni_seed_year(2009, 'Il terremoto dell’Aquila e la canzone Domani, l’addio a Michael Jackson, Avatar e Sincerità di Arisa.', [
        'Novembre - Giusy Ferreri', 'Immobile - Alessandra Amoroso', 'Meraviglioso - Negramaro', 'Sincerità - Arisa', 'Domani 21/04.09 - Artisti Uniti per l\'Abruzzo', 'I Gotta Feeling - Black Eyed Peas', 'L\'amore si odia - Noemi e Fiorella Mannoia', 'Ad ogni costo - Vasco Rossi', 'Ti vorrei sollevare - Elisa e Giuliano Sangiorgi', 'Salvami - Gianna Nannini e Giorgia', 'Bad Romance - Lady Gaga',
    ]);
    ir_anni_add_weeks();
    delete_transient('ir_like_ids'); delete_transient('ir_anni_ready');
    if (function_exists('ir_flush_cache')) ir_flush_cache();
}, 61);

/* Aggiornamento 4.26.51: titolo della pagina degli anni più corto (scelto da Andrea), così si vede tutto senza scorrere */
add_action('init', function () {
    if (get_option('ir_v42651_done')) return;
    update_option('ir_v42651_done', 1, true);
    $t = get_option('ir_texts', []); if (!is_array($t)) $t = [];
    $t['an_t'] = 'La nostra *colonna sonora*';
    update_option('ir_texts', $t);
    if (function_exists('ir_flush_cache')) ir_flush_cache();
}, 62);

/* Aggiornamento 4.26.73: Amarcord fino al 2014 (richiesta di Andrea): frase, pillole e numeri uno FIMI dal 2010 al 2014.
   Come per gli altri anni, non tocca niente di quello che c'è già (pillole, frase o classifica scritte da Andrea). */
add_action('init', function () {
    if (get_option('ir_v42673_done')) return;
    update_option('ir_v42673_done', 1, true);
    $s = get_option('ir_settings', []); if (!is_array($s)) $s = [];
    if (!isset($s['anni_a']) || (int) $s['anni_a'] === 2009) { $s['anni_a'] = 2014; update_option('ir_settings', $s); }
    $hp = [
        2010 => ['Waka Waka e i Mondiali in Sudafrica, il triplete dell’Inter, l’iPad, Benvenuti al Sud e i minatori cileni.', ['Bad Romance - Lady Gaga', 'Baciami ancora - Jovanotti', 'Per tutta la vita - Noemi', 'Per tutte le volte che... - Valerio Scanu', 'Each Tear - Mary J. Blige e Tiziano Ferro', 'Di notte - Pierdavide Carone', 'Calore - Emma', 'Un colpo all\'anima - Ligabue', 'Alors on danse - Stromae', 'Quello che dai - Marco Carta', 'Waka Waka (This Time for Africa) - Shakira', 'Love the Way You Lie - Eminem e Rihanna', 'White Knuckle Ride - Jamiroquai', 'Loca - Shakira', 'Only Girl (In the World) - Rihanna', 'The Time (Dirty Bit) - Black Eyed Peas', 'In punta di piedi - Nathalie', 'Tutto l\'amore che ho - Jovanotti']],
        2011 => ['I 150 anni dell’Italia, Che bella giornata, l’addio a Steve Jobs, Mr. Saxobeat e Ai se eu te pego.', ['Tutto l\'amore che ho - Jovanotti', 'Rolling in the Deep - Adele', 'Eh... già - Vasco Rossi', 'Arriverà - Modà ed Emma', 'On the Floor - Jennifer Lopez e Pitbull', 'Mr. Saxobeat - Alexandra Stan', 'Danza Kuduro - Don Omar e Lucenzo', 'Shimbalaiê - Maria Gadú', 'I soliti - Vasco Rossi', 'Benvenuto - Laura Pausini', 'Someone Like You - Adele', 'Ai se eu te pego! - Michel Teló']],
        2012 => ['Le Olimpiadi di Londra, i gol di Balotelli agli Europei, il salto dallo spazio e Gangnam Style.', ['Distratto - Francesca Michielin', 'Ai se eu te pego! - Michel Teló', 'Non è l\'inferno - Emma', 'La notte - Arisa', 'Somebody That I Used to Know - Gotye e Kimbra', 'Cercavo amore - Emma', 'Payphone - Maroon 5 e Wiz Khalifa', 'Balada (Tchê tcherere tchê tchê) - Gusttavo Lima', 'Il Pulcino Pio - Il Pulcino Pio', 'One Day / Reckoning Song (Wankelmut Remix) - Asaf Avidan', 'Skyfall - Adele', 'Gangnam Style - Psy', 'Due respiri - Chiara', 'Scream & Shout - will.i.am e Britney Spears']],
        2013 => ['Papa Francesco, L’essenziale di Mengoni, Sole a catinelle, The Voice e Get Lucky tutta l’estate.', ['Scream & Shout - will.i.am e Britney Spears', 'L\'uomo più semplice - Vasco Rossi', 'I Follow Rivers - Lykke Li', 'L\'essenziale - Marco Mengoni', 'Just Give Me a Reason - P!nk e Nate Ruess', 'Get Lucky - Daft Punk e Pharrell Williams', 'La La La - Naughty Boy e Sam Smith', 'Wake Me Up! - Avicii', 'Limpido - Laura Pausini e Kylie Minogue', 'Cambia-menti - Vasco Rossi', 'Royals - Lorde', 'Burn - Ellie Goulding', 'Stardust - Mika e Chiara', 'Let Her Go - Passenger', 'Ordinary Love - U2', 'La vita e la felicità - Michele Bravi', 'Jubel - Klingande']],
        2014 => ['L’Oscar alla Grande bellezza, Nibali al Tour, Samantha nello spazio, l’Ice Bucket Challenge e Happy.', ['Jubel - Klingande', 'Happy - Pharrell Williams', 'Controvento - Arisa', 'A Sky Full of Stars - Coldplay', 'Anche se fuori è inverno - Deborah Iurato', 'Weekend - Club Dogo', 'Maracanã - Emis Killa', 'Splendida ostinazione - Marco Carta', 'Hideaway - Kiesza', 'Fragili - Club Dogo e Arisa', 'Il mio giorno più bello nel mondo - Francesco Renga', 'Prayer in C - Lilly Wood and the Prick e Robin Schulz', 'Bailando - Enrique Iglesias', 'Guerriero - Marco Mengoni', 'The Reason Why - Lorenzo Fragola', 'Magnifico - Fedez e Francesca Michielin', 'Take Me to Church - Hozier']],
    ];
    foreach ($hp as $y => $d) {
        $o0 = get_option('ir_settings', []); $had = is_array($o0) ? (string) ($o0['anni_info'][$y]['hp'] ?? '') : '';
        ir_anni_seed_year($y, $d[0], $d[1]);
        if ($had === '') { $s = get_option('ir_settings', []); $s['anni_info'][$y]['hp_fonte'] = 'Classifica FIMI dei singoli · da controllare'; update_option('ir_settings', $s); }
    }
    delete_transient('ir_like_ids'); delete_transient('ir_anni_ready');
    if (function_exists('ir_flush_cache')) ir_flush_cache();
}, 63);
