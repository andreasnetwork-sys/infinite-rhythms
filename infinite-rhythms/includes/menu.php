<?php
/**
 * Infinite Rhythms — una sola voce nel menu laterale della Bacheca, con dentro tutto il sito.
 */
if (!defined('ABSPATH')) exit;

function ir_menu_icon() {
    $svg = '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 20 20"><path fill="black" d="M2 4h16a1 1 0 0 1 1 1v10a1 1 0 0 1-1 1h-2.6l-1.2-2.4H5.8L4.6 16H2a1 1 0 0 1-1-1V5a1 1 0 0 1 1-1zm1.5 2v4.5h13V6zm3.2 1a1.25 1.25 0 1 1 0 2.5 1.25 1.25 0 0 1 0-2.5zm6.6 0a1.25 1.25 0 1 1 0 2.5 1.25 1.25 0 0 1 0-2.5zM8.5 7.6h3v1.3h-3z"/></svg>';
    return 'data:image/svg+xml;base64,' . base64_encode($svg);
}

/* 4.26.112: avvisi nel menu (pallino rosso con il numero, come i Commenti di WordPress) per ricordi e voti da approvare */
function ir_pending_counts() {
    static $c = null; if ($c !== null) return $c;
    $muro = (int) get_option('ir_muro_id'); $voti = (int) get_option('ir_voti_id');
    $c = ['muro' => $muro ? (int) get_comments(['post_id' => $muro, 'status' => 'hold', 'count' => true]) : 0,
          'voti' => $voti ? (int) get_comments(['post_id' => $voti, 'status' => 'hold', 'count' => true]) : 0,
          'muro_id' => $muro, 'voti_id' => $voti];
    $c['tot'] = $c['muro'] + $c['voti'];
    return $c;
}
function ir_bubble($n) { $n = (int) $n; return $n > 0 ? ' <span class="awaiting-mod count-' . $n . '"><span class="pending-count">' . number_format_i18n($n) . '</span></span>' : ''; }
add_action('admin_menu', function () {
    $pc = current_user_can('moderate_comments') ? ir_pending_counts() : ['tot' => 0];
    add_menu_page('Infinite Rhythms', 'Infinite Rhythms' . ir_bubble($pc['tot']), 'edit_posts', 'infinite-rhythms', 'ir_dash_page', ir_menu_icon(), 3);
    add_submenu_page('infinite-rhythms', 'Infinite Rhythms – Panoramica', '🏠 Panoramica', 'edit_posts', 'infinite-rhythms', 'ir_dash_page');
}, 9);
add_action('admin_menu', function () {
    add_submenu_page('infinite-rhythms', 'Aggiungi brano', '➕ Aggiungi brano', 'edit_posts', 'post-new.php?post_type=ir_brano');
    $pc = ir_pending_counts(); $muro = $pc['muro_id'];
    if ($muro) add_submenu_page('infinite-rhythms', 'Il muro dei ricordi', '💬 Muro dei ricordi' . ir_bubble($pc['muro']), 'moderate_comments', 'edit-comments.php?p=' . $muro . ($pc['muro'] ? '&comment_status=moderated' : ''));
    if ($pc['voti_id']) add_submenu_page('infinite-rhythms', 'Voti al sito', '⭐ Voti al sito' . ir_bubble($pc['voti']), 'moderate_comments', 'edit-comments.php?p=' . $pc['voti_id'] . ($pc['voti'] ? '&comment_status=moderated' : '')); // 4.26.112
}, 11);
/* ordine delle voci */
add_action('admin_menu', function () {
    global $submenu;
    if (empty($submenu['infinite-rhythms'])) return;
    $order = ['infinite-rhythms', 'edit.php?post_type=ir_brano', 'post-new.php?post_type=ir_brano', 'edit.php?post_type=ir_artista', 'ir-art-cal', 'edit.php?post_type=ir_pillola', 'edit-comments.php', 'ir-impostazioni'];
    $labels = ['edit.php?post_type=ir_brano' => '🎵 Brani musicali', 'edit.php?post_type=ir_artista' => '🎤 Artisti', 'ir-art-cal' => '⭐ Artista del giorno', 'edit.php?post_type=ir_pillola' => '📼 Pillole del passato', 'ir-impostazioni' => '⚙️ Impostazioni e guida'];
    $rank = function ($slug) use ($order) { foreach ($order as $i => $o) if (strpos($slug, $o) === 0) return $i; return 99; };
    foreach ($submenu['infinite-rhythms'] as &$it) if (isset($labels[$it[2]])) $it[0] = $labels[$it[2]];
    unset($it);
    usort($submenu['infinite-rhythms'], function ($a, $b) use ($rank) { return $rank($a[2]) - $rank($b[2]); });
}, 999);

/* i vecchi indirizzi delle impostazioni portano a quello nuovo */
add_action('admin_init', function () {
    global $pagenow;
    if ($pagenow === 'edit.php' && ($_GET['page'] ?? '') && in_array($_GET['page'], ['ir-impostazioni', 'ir-art-cal'], true)) {
        $q = $_GET; unset($q['post_type']);
        wp_safe_redirect(add_query_arg($q, admin_url('admin.php'))); exit;
    }
});
/* "Commenti del muro": tieni aperto il menu Infinite Rhythms */
add_filter('parent_file', function ($pf) {
    global $submenu_file;
    if (($GLOBALS['pagenow'] ?? '') === 'edit-comments.php' && isset($_GET['p']) && in_array((int) $_GET['p'], [(int) get_option('ir_muro_id'), (int) get_option('ir_voti_id')], true)) { $submenu_file = 'edit-comments.php?p=' . (int) $_GET['p']; return 'infinite-rhythms'; }
    return $pf;
});

/* ---------- Panoramica ---------- */
function ir_dash_page() {
    $cnt = function ($type, $st = 'publish') { $c = wp_count_posts($type); return (int) ($c->$st ?? 0); };
    $brani = $cnt('ir_brano'); $art = $cnt('ir_artista'); $pill = $cnt('ir_pillola') + $cnt('ir_pillola', 'draft');
    $noCur = function_exists('ir_missing_count') ? ir_missing_count('cur') : 0;
    $noVid = function_exists('ir_missing_count') ? ir_missing_count('video') : 0;
    $dup = function_exists('ir_dupes') ? count(ir_dupes()) : 0;
    $rot = function_exists('ir_art_rot') ? ir_art_rot() : ['ids' => []];
    $today = function_exists('ir_art_today') ? ir_art_today() : null;
    $muro = (int) get_option('ir_muro_id');
    $wait = $muro ? (int) get_comments(['post_id' => $muro, 'status' => 'hold', 'count' => true]) : 0;
    $c = get_option('ir_counter', []);
    $home = function_exists('ir_home_page') ? ir_home_page() : null;
    $set = admin_url('admin.php?page=ir-impostazioni');
    $tile = function ($icon, $title, $big, $sub, $links, $warn = false) {
        $o = '<div class="ir-dt' . ($warn ? ' is-warn' : '') . '"><div class="ir-dt-h"><span>' . $icon . '</span>' . esc_html($title) . '</div>';
        if ($big !== '') $o .= '<div class="ir-dt-n">' . $big . '</div>';
        if ($sub !== '') $o .= '<div class="ir-dt-s">' . $sub . '</div>';
        $o .= '<div class="ir-dt-l">';
        foreach ($links as $l) $o .= '<a class="button' . (!empty($l[2]) ? ' button-primary' : '') . '" href="' . esc_url($l[1]) . '">' . esc_html($l[0]) . '</a>';
        return $o . '</div></div>';
    };
    echo '<div class="wrap ir-dash"><h1>📼 Infinite Rhythms</h1><p class="ir-dash-sub">Tutto il sito da qui. <a href="' . esc_url($home ? $home['url'] : home_url('/')) . '" target="_blank">Apri il sito ↗</a></p>';
    if (function_exists('ir_mo_finder')) ir_mo_finder(); // 4.26.136: cerca uno strumento + le cartelle
    echo '<h2 class="ir-dash-h2">📊 Il sito oggi</h2><div class="ir-dash-grid">';
    echo $tile('🎵', 'Brani musicali', number_format_i18n($brani), ($noCur ? '<b>' . $noCur . '</b> senza curiosità · ' : '') . ($noVid ? '<b>' . $noVid . '</b> senza video · ' : '') . ($dup ? '<b>' . $dup . '</b> doppioni' : ($noCur || $noVid ? '' : '✔ tutto completo')),
        [['➕ Aggiungi brano', admin_url('post-new.php?post_type=ir_brano'), 1], ['Tutti i brani', admin_url('edit.php?post_type=ir_brano')], ['Senza curiosità', admin_url('edit.php?post_type=ir_brano&ir_manca=cur')], ['Senza video', admin_url('edit.php?post_type=ir_brano&ir_manca=video')]], $noCur + $noVid + $dup > 0);
    echo $tile('⭐', 'Artista del giorno', $today ? esc_html($today->post_title) : '—', count($rot['ids']) ? count($rot['ids']) . ' artisti in scaletta' : 'scaletta vuota: in Home non compare nessun artista',
        [['Gestisci la scaletta', admin_url('admin.php?page=ir-art-cal'), 1], ['Tutti gli artisti (' . $art . ')', admin_url('edit.php?post_type=ir_artista')]]);
    echo $tile('📼', 'Amarcord', number_format_i18n($pill), 'pillole del passato',
        [['Pillole', admin_url('edit.php?post_type=ir_pillola')], ['Anni e numeri uno', $set . '#anni', 1]]);
    echo $tile('💬', 'Muro dei ricordi', $wait ? $wait : '0', $wait ? 'ricordi da approvare' : 'nessun ricordo in attesa',
        $muro ? [['Modera i ricordi', admin_url('edit-comments.php?p=' . $muro . ($wait ? '&comment_status=moderated' : '')), $wait > 0]] : [], $wait > 0);
    $pcv = ir_pending_counts(); // 4.26.112: voti al sito
    if ($pcv['voti_id']) echo $tile('⭐', 'Voti al sito', $pcv['voti'] ? $pcv['voti'] : '0', $pcv['voti'] ? 'voti da approvare' : 'nessun voto in attesa',
        [['Modera i voti', admin_url('edit-comments.php?p=' . $pcv['voti_id'] . ($pcv['voti'] ? '&comment_status=moderated' : '')), $pcv['voti'] > 0]], $pcv['voti'] > 0);
    $sv = ir_stats_sum();
    echo $tile('👁️', 'Visite reali', number_format_i18n($sv['d7'][0]), 'ultimi 7 giorni · oggi ' . $sv['today'][0] . ' · pagine viste 7 gg: ' . number_format_i18n($sv['d7'][1]),
        [['Statistiche complete', admin_url('index.php#ir_stats_widget'), 1], ['Contatore e link', $set . '#link']]);
    echo $tile('⚙️', 'Impostazioni', '', 'Una scheda per ogni pagina del sito, più Tutto il sito',
        (function () use ($set) { $l = []; $first = 1; foreach (ir_pages() as $k => $p) { if (!empty($p['parent'])) continue; $l[] = [$p['nome'], $set . '#p-' . $k, $first]; $first = 0; }
            return array_merge($l, [['Chi sono', $set . '#chisono'], ['Amarcord', $set . '#anni'], ['Enciclopop', $set . '#diz'], ['Tutto il sito', $set . '#sito'], ['Privacy', $set . '#privacy'], ['Web app', $set . '#app']]); })());
    echo '</div></div>';
    ?>
    <style>
      .ir-dash-sub{font-size:14px;margin-top:-4px}
      .ir-dash-h2{margin:28px 0 0}
      .ir-dash-grid{display:grid;grid-template-columns:repeat(auto-fill,minmax(300px,1fr));gap:16px;max-width:1300px;margin-top:14px}
      .ir-dt{background:#14111c;color:#e9e4f5;border-radius:8px;padding:16px 18px;border-left:6px solid #ff2a8a;box-shadow:0 4px 18px rgba(0,0,0,.12)}
      .ir-dt.is-warn{border-left-color:#ffd600}
      .ir-dt-h{display:flex;align-items:center;gap:8px;font:700 12px/1 monospace;letter-spacing:.16em;text-transform:uppercase;color:#ff7ad9}
      .ir-dt-h span{font-size:18px;letter-spacing:0}
      .ir-dt-n{font:700 34px/1.15 -apple-system,Segoe UI,Roboto,sans-serif;color:#fff;margin:10px 0 2px;word-break:break-word}
      .ir-dt-s{color:#b9b2cf;font-size:13px;min-height:18px}.ir-dt-s b{color:#ffd600}
      .ir-dt-l{display:flex;flex-wrap:wrap;gap:6px;margin-top:12px}
    </style>
    <?php
}


/* ---------- 4.25.3: visite reali (senza le tue da amministratore e senza i robot) ---------- */
function ir_stats_sum() {
    $st = get_option('ir_stats', []); if (!is_array($st)) $st = [];
    $sum = function ($days) use ($st) { $v = 0; $p = 0; for ($i = 0; $i < $days; $i++) { $k = wp_date('Y-m-d', strtotime(current_time('Y-m-d') . ' -' . $i . ' day')); if (isset($st[$k])) { $v += (int) $st[$k][0]; $p += (int) $st[$k][1]; } } return [$v, $p]; };
    $k0 = current_time('Y-m-d'); $k1 = wp_date('Y-m-d', strtotime($k0 . ' -1 day'));
    return ['today' => $st[$k0] ?? [0, 0], 'yest' => $st[$k1] ?? [0, 0], 'd7' => $sum(7), 'd30' => $sum(30), 'all' => $sum(400), 'st' => $st];
}
add_action('wp_dashboard_setup', function () {
    if (!current_user_can('edit_posts')) return;
    wp_add_dashboard_widget('ir_stats_widget', '📈 Infinite Rhythms — visite reali', 'ir_stats_widget');
});
function ir_stats_widget() {
    $s = ir_stats_sum();
    $row = function ($l, $a) { return '<tr><td>' . esc_html($l) . '</td><td style="text-align:right"><b>' . number_format_i18n((int) $a[0]) . '</b></td><td style="text-align:right">' . number_format_i18n((int) $a[1]) . '</td></tr>'; };
    echo '<table class="widefat striped" style="margin-bottom:12px"><thead><tr><th></th><th style="text-align:right">Visitatori</th><th style="text-align:right">Pagine viste</th></tr></thead><tbody>'
        . $row('Oggi', $s['today']) . $row('Ieri', $s['yest']) . $row('Ultimi 7 giorni', $s['d7']) . $row('Ultimi 30 giorni', $s['d30']) . $row('Da quando si contano (max 400 gg)', $s['all']) . '</tbody></table>';
    $max = 1; $bars = [];
    for ($i = 13; $i >= 0; $i--) { $k = wp_date('Y-m-d', strtotime(current_time('Y-m-d') . ' -' . $i . ' day')); $v = (int) ($s['st'][$k][1] ?? 0); $bars[$k] = $v; if ($v > $max) $max = $v; }
    echo '<div style="display:flex;align-items:flex-end;gap:4px;height:70px;margin:8px 0 2px">';
    foreach ($bars as $k => $v) echo '<div title="' . esc_attr(wp_date('j M', strtotime($k)) . ': ' . $v . ' pagine viste') . '" style="flex:1;background:#2271b1;min-height:2px;height:' . max(2, (int) round($v / $max * 66)) . 'px"></div>';
    echo '</div><p class="description" style="margin:0 0 10px">Pagine viste negli ultimi 14 giorni (passa il dito sulle barre).</p>';
    $pg = get_option('ir_stats_pages', []); if (is_array($pg) && $pg) {
        arsort($pg); echo '<p style="margin:8px 0 4px"><b>Pagine più viste</b></p><ol style="margin:0 0 8px 18px">';
        foreach (array_slice($pg, 0, 8, true) as $path => $n) echo '<li>' . esc_html($path) . ' — ' . number_format_i18n($n) . '</li>';
        echo '</ol>';
    }
    echo '<p class="description">Contano solo le visite vere: niente robot dei motori di ricerca e niente le tue visite da amministratore. Non si salva nessun indirizzo IP. Lo storico giorno per giorno parte dall\'aggiornamento 4.25.4.</p>';
}

/* 4.26.112: nella barra nera in alto (si vede anche dal telefono, sul sito e in Bacheca) un avviso quando ci sono ricordi o voti da approvare */
add_action('admin_bar_menu', function ($bar) {
    if (!is_user_logged_in() || !current_user_can('moderate_comments') || !function_exists('ir_pending_counts')) return;
    $pc = ir_pending_counts(); if ($pc['tot'] < 1) return;
    $go = $pc['muro'] ? 'edit-comments.php?p=' . $pc['muro_id'] . '&comment_status=moderated' : 'edit-comments.php?p=' . $pc['voti_id'] . '&comment_status=moderated';
    $bar->add_node(['id' => 'ir-attesa', 'title' => '<span class="ab-icon dashicons dashicons-format-chat" style="top:2px"></span><span class="ab-label">' . (int) $pc['tot'] . ' da approvare</span>', 'href' => admin_url($go), 'meta' => ['title' => 'Infinite Rhythms: ricordi e voti in attesa']]);
    if ($pc['muro']) $bar->add_node(['parent' => 'ir-attesa', 'id' => 'ir-attesa-muro', 'title' => '💬 Ricordi: ' . (int) $pc['muro'], 'href' => admin_url('edit-comments.php?p=' . $pc['muro_id'] . '&comment_status=moderated')]);
    if ($pc['voti']) $bar->add_node(['parent' => 'ir-attesa', 'id' => 'ir-attesa-voti', 'title' => '⭐ Voti: ' . (int) $pc['voti'], 'href' => admin_url('edit-comments.php?p=' . $pc['voti_id'] . '&comment_status=moderated')]);
}, 80);
add_action('admin_head', function () { echo '<style>#wpadminbar #wp-admin-bar-ir-attesa > .ab-item{background:#d63638!important;color:#fff!important}#wpadminbar #wp-admin-bar-ir-attesa .ab-icon:before{color:#fff!important}@media screen and (max-width:782px){#wpadminbar li#wp-admin-bar-ir-attesa{display:block!important}#wpadminbar #wp-admin-bar-ir-attesa .ab-label{display:none}}</style>'; });
add_action('wp_head', function () { if (is_admin_bar_showing()) echo '<style>#wpadminbar #wp-admin-bar-ir-attesa > .ab-item{background:#d63638!important;color:#fff!important}#wpadminbar #wp-admin-bar-ir-attesa .ab-icon:before{color:#fff!important}@media screen and (max-width:782px){#wpadminbar li#wp-admin-bar-ir-attesa{display:block!important}#wpadminbar #wp-admin-bar-ir-attesa .ab-label{display:none}}</style>'; });
