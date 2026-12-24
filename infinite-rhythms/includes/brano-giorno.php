<?php
/**
 * 4.26.93 — "Il brano del giorno": Andrea sceglie dal pannello il brano che va in Home in un certo giorno.
 * Le scelte per data stanno nell'opzione ir_bdg: [ 'AAAA-MM-GG' => ID del brano ].
 * 4.26.227 (Andrea, 24/12/2026): "Il giorno in musica" solo con brani scelti da lui, MAI a caso. Nei giorni senza una scelta
 * per data parte la sua scaletta (opzione ir_bdg_rot: ['ids' => [...], 'start' => data]): uno al giorno, finita si riparte.
 * Scaletta vuota e niente scelta per oggi = in Home niente brano del giorno.
 */
if (!defined('ABSPATH')) exit;

/** ID del brano scelto per una data precisa (0 = nessuna). */
function ir_bdg_day($date = '') {
    $date = $date ?: current_time('Y-m-d');
    $m = get_option('ir_bdg', []);
    return is_array($m) && !empty($m[$date]) ? (int) $m[$date] : 0;
}
/** Il brano di quel giorno: scelta per data, altrimenti la scaletta. 0 = nessuno. */
function ir_bdg_pick($date = '') {
    $date = $date ?: current_time('Y-m-d');
    if ($d = ir_bdg_day($date)) return $d;
    $rot = ir_bdg_rot();
    return $rot['ids'] ? $rot['ids'][ir_bdg_rot_pos($date, $rot)] : 0;
}
/** Scaletta dei brani (solo brani pubblicati, niente Live Party). */
function ir_bdg_rot() {
    $r = get_option('ir_bdg_rot', []); $ids = [];
    foreach ((array) ($r['ids'] ?? []) as $id) {
        $id = (int) $id;
        if ($id && get_post_type($id) === 'ir_brano' && get_post_status($id) === 'publish' && !(function_exists('ir_is_live_page') && ir_is_live_page((string) get_post_meta($id, '_ir_genere', true)))) $ids[] = $id;
    }
    return ['ids' => $ids, 'start' => (string) ($r['start'] ?? current_time('Y-m-d'))];
}
function ir_bdg_rot_pos($date, $rot = null) {
    $rot = $rot ?: ir_bdg_rot(); $n = count($rot['ids']); if (!$n) return 0;
    $days = (int) floor((strtotime($date . ' 12:00') - strtotime($rot['start'] . ' 12:00')) / DAY_IN_SECONDS);
    return (($days % $n) + $n) % $n;
}
/** Salva la scaletta tenendo fermo il brano di oggi (se c'è ancora). */
function ir_bdg_rot_save($ids, $keepToday = 0) {
    $ids = array_values(array_unique(array_filter(array_map('intval', $ids))));
    $today = current_time('Y-m-d'); $pos = $keepToday ? array_search($keepToday, $ids, true) : false;
    $start = $pos === false ? $today : date('Y-m-d', strtotime($today . ' 12:00') - $pos * DAY_IN_SECONDS);
    update_option('ir_bdg_rot', ['ids' => $ids, 'start' => $start], false);
    if (function_exists('ir_flush_cache')) ir_flush_cache();
}
/* una volta sola: la scaletta parte con i brani già segnati ⭐ "Tra le scelte di Andrea" (senza Live Party). Poi la cambia lui. */
add_action('init', function () {
    if (get_option('ir_bdg_rot_seed')) return;
    update_option('ir_bdg_rot_seed', 1, true);
    if (get_option('ir_bdg_rot')) return;
    $ids = get_posts(['post_type' => 'ir_brano', 'post_status' => 'publish', 'numberposts' => -1, 'fields' => 'ids', 'no_found_rows' => true,
        'meta_key' => '_ir_scelta', 'orderby' => 'meta_value_num', 'order' => 'ASC']);
    $ok = [];
    foreach ($ids as $id) if (!(function_exists('ir_is_live_page') && ir_is_live_page((string) get_post_meta($id, '_ir_genere', true)))) $ok[] = (int) $id;
    if ($ok) update_option('ir_bdg_rot', ['ids' => $ok, 'start' => current_time('Y-m-d')], false);
}, 50);

add_action('admin_menu', function () {
    add_submenu_page('infinite-rhythms', 'Il brano del giorno', '🎧 Il brano del giorno', 'edit_posts', 'ir-bdg', 'ir_bdg_page');
});
/* nel menu subito dopo "Artista del giorno" */
add_action('admin_menu', function () {
    global $submenu;
    if (empty($submenu['infinite-rhythms'])) return;
    $items = $submenu['infinite-rhythms']; $mine = null; $out = [];
    foreach ($items as $k => $it) if ($it[2] === 'ir-bdg') { $mine = $it; unset($items[$k]); }
    if (!$mine) return;
    $put = false;
    foreach ($items as $it) { $out[] = $it; if (!$put && $it[2] === 'ir-art-cal') { $out[] = $mine; $put = true; } }
    if (!$put) $out[] = $mine;
    $submenu['infinite-rhythms'] = $out;
}, 1000);

function ir_bdg_page() {
    if (!current_user_can('edit_posts')) return;
    $today = current_time('Y-m-d');
    $map = get_option('ir_bdg', []); if (!is_array($map)) $map = [];
    $msg = '';
    if (isset($_POST['ir_bdg_nonce']) && wp_verify_nonce($_POST['ir_bdg_nonce'], 'ir_bdg')) {
        $d = preg_match('/^\d{4}-\d{2}-\d{2}$/', (string) ($_POST['ir_bdg_date'] ?? '')) ? (string) $_POST['ir_bdg_date'] : $today;
        if (!empty($_POST['ir_bdg_pick'])) {
            $id = (int) $_POST['ir_bdg_pick'];
            if (get_post_type($id) === 'ir_brano') { $map[$d] = $id; $msg = 'Fatto: il ' . esc_html(date_i18n('j F Y', strtotime($d))) . ' in Home c’è “' . esc_html(get_the_title($id)) . '”.'; }
        } elseif (!empty($_POST['ir_bdg_del']) && preg_match('/^\d{4}-\d{2}-\d{2}$/', (string) $_POST['ir_bdg_del'])) {
            unset($map[(string) $_POST['ir_bdg_del']]); $msg = 'Tolto: quel giorno vale la scaletta.';
        } elseif (!empty($_POST['ir_bdg_radd']) || !empty($_POST['ir_bdg_rdel']) || !empty($_POST['ir_bdg_rup']) || !empty($_POST['ir_bdg_rnow'])) {
            $rot = ir_bdg_rot(); $ids = $rot['ids']; $now = $ids ? $ids[ir_bdg_rot_pos($today, $rot)] : 0;
            if (!empty($_POST['ir_bdg_radd'])) { $id = (int) $_POST['ir_bdg_radd'];
                if (get_post_type($id) === 'ir_brano' && !(function_exists('ir_is_live_page') && ir_is_live_page((string) get_post_meta($id, '_ir_genere', true)))) {
                    if (!in_array($id, $ids, true)) { $ids[] = $id; $msg = 'Aggiunto alla scaletta: “' . esc_html(get_the_title($id)) . '”.'; } else $msg = 'È già nella scaletta.';
                } else $msg = 'I brani di Live Party non vanno nel brano del giorno.'; }
            if (!empty($_POST['ir_bdg_rdel'])) { $ids = array_values(array_diff($ids, [(int) $_POST['ir_bdg_rdel']])); $msg = 'Tolto dalla scaletta.'; }
            if (!empty($_POST['ir_bdg_rup'])) { $k = array_search((int) $_POST['ir_bdg_rup'], $ids, true); if ($k) { $x = $ids[$k - 1]; $ids[$k - 1] = $ids[$k]; $ids[$k] = $x; } $msg = 'Ordine cambiato.'; }
            if (!empty($_POST['ir_bdg_rnow'])) { $now = (int) $_POST['ir_bdg_rnow']; $msg = 'Fatto: oggi tocca a “' . esc_html(get_the_title($now)) . '”, poi si va avanti in ordine.'; }
            ir_bdg_rot_save($ids, $now);
        }
        foreach ($map as $k => $v) if ($k < date('Y-m-d', strtotime($today . ' -7 days'))) unset($map[$k]); // le scelte vecchie si puliscono da sole
        ksort($map);
        update_option('ir_bdg', $map, false);
        if (function_exists('ir_flush_cache')) ir_flush_cache();
    }
    $tracks = function_exists('ir_get_tracks') ? ir_get_tracks() : [];
    $byId = []; foreach ($tracks as $t) $byId[(int) $t['p']] = $t;
    $genres = function_exists('ir_genres') ? ir_genres() : [];
    $label = function ($t) { return trim(($t['a'] !== '' ? $t['a'] . ' – ' : '') . $t['t'] . ($t['y'] !== '' ? ' (' . $t['y'] . ')' : '')); };
    $rot = ir_bdg_rot(); $rotNow = $rot['ids'] ? $rot['ids'][ir_bdg_rot_pos($today, $rot)] : 0;
    $byDay = !empty($map[$today]) && isset($byId[(int) $map[$today]]);
    $cur = $byDay ? $byId[(int) $map[$today]] : ($rotNow && isset($byId[$rotNow]) ? $byId[$rotNow] : null);
    ?>
    <div class="wrap ir-bdg">
      <h1>🎧 Il brano del giorno</h1>
      <?php if ($msg) echo '<div class="notice notice-success is-dismissible"><p>' . $msg . '</p></div>'; ?>
      <div class="ir-bdg-now<?php echo $cur ? '' : ' is-auto'; ?>">
        <span><?php echo $cur ? ($byDay ? 'OGGI IN HOME · SCELTO PER OGGI' : 'OGGI IN HOME · DALLA TUA SCALETTA') : 'OGGI IN HOME · NESSUN BRANO'; ?></span>
        <strong><?php echo $cur ? esc_html($label($cur)) : 'Scaletta vuota: in Home oggi non c’è il brano del giorno'; ?></strong>
        <?php if ($cur && $cur['c'] === '') echo '<em>⚠ Questo brano non ha ancora la curiosità: in Home si vedrà solo il video.</em>'; ?>
      </div>
      <form method="post" class="ir-bdg-box" id="irBdgForm">
        <?php wp_nonce_field('ir_bdg', 'ir_bdg_nonce'); ?>
        <label class="ir-bdg-l">1. Per quale giorno?
          <input type="date" name="ir_bdg_date" value="<?php echo esc_attr($today); ?>" min="<?php echo esc_attr($today); ?>"></label>
        <label class="ir-bdg-l">2. Cerca il brano (titolo o artista)
          <input type="search" id="irBdgQ" placeholder="es. Albachiara o Vasco" autocomplete="off"></label>
        <p class="description" id="irBdgHint">Scrivi almeno 2 lettere: compaiono i brani, poi scegli “Per quel giorno” o “+ Scaletta”.</p>
        <ul class="ir-bdg-list" id="irBdgList">
          <?php foreach ($tracks as $t) {
              $g = $genres[$t['g']]['label'] ?? $t['g'];
              echo '<li hidden data-s="' . esc_attr(mb_strtolower(remove_accents($t['a'] . ' ' . $t['t']))) . '"><span><b>' . esc_html($t['t']) . '</b><small>' . esc_html(($t['a'] !== '' ? $t['a'] : '') . ($t['y'] !== '' ? ' · ' . $t['y'] : '') . ' · ' . $g . ($t['c'] === '' ? ' · senza curiosità' : '')) . '</small></span>'
                  . '<button class="button button-primary" name="ir_bdg_pick" value="' . (int) $t['p'] . '">Per quel giorno</button>'
                  . (in_array((int) $t['p'], $rot['ids'], true) ? '<span class="ir-bdg-in">✓ in scaletta</span>' : '<button class="button" name="ir_bdg_radd" value="' . (int) $t['p'] . '">+ Scaletta</button>') . '</li>';
          } ?>
        </ul>
        <?php if ($map) { ?>
          <h2>Giorni già scelti</h2>
          <ul class="ir-bdg-plan">
            <?php foreach ($map as $d => $id) { if ($d < $today) continue; $t = $byId[(int) $id] ?? null;
                echo '<li' . ($d === $today ? ' class="is-today"' : '') . '><em>' . esc_html(date_i18n('D j M', strtotime($d))) . ($d === $today ? ' · oggi' : '') . '</em><span>' . esc_html($t ? $label($t) : get_the_title($id) . ' (non visibile sul sito)') . '</span>'
                    . '<button class="button" name="ir_bdg_del" value="' . esc_attr($d) . '">Togli</button></li>';
            } ?>
          </ul>
        <?php } ?>
        <h2>La tua scaletta (<?php echo count($rot['ids']); ?> brani)</h2>
        <p class="description">Nei giorni senza una scelta per data va in Home un brano della scaletta, uno al giorno in quest’ordine; finita, si riparte dal primo. Mai brani a caso: se la scaletta è vuota il brano del giorno non compare. Aggiungi con “+ Scaletta” dalla ricerca qui sopra.</p>
        <?php if ($rot['ids']) { ?><ol class="ir-bdg-plan ir-bdg-rot">
          <?php foreach ($rot['ids'] as $k => $id) { $t = $byId[$id] ?? null; $isNow = !$byDay && $id === $rotNow;
              echo '<li' . ($isNow ? ' class="is-today"' : '') . '><em>' . ($k + 1) . ($isNow ? ' · oggi' : '') . '</em><span>' . esc_html($t ? $label($t) : get_the_title($id)) . '</span>'
                  . ($k ? '<button class="button" name="ir_bdg_rup" value="' . $id . '" title="Più su">↑</button>' : '')
                  . ($isNow ? '' : '<button class="button" name="ir_bdg_rnow" value="' . $id . '" title="Fallo andare oggi">Oggi</button>')
                  . '<button class="button" name="ir_bdg_rdel" value="' . $id . '">Togli</button></li>';
          } ?></ol><?php } ?>
      </form>
    </div>
    <style>
      .ir-bdg-now{max-width:760px;display:flex;flex-direction:column;gap:4px;padding:14px 18px;margin:14px 0;background:#14111c;color:#fff;border-left:6px solid #16ff5c;border-radius:6px}
      .ir-bdg-now.is-auto{border-color:#ffd600}.ir-bdg-now span{font:700 11px/1.2 monospace;letter-spacing:.16em;color:#16ff5c}.ir-bdg-now.is-auto span{color:#ffd600}
      .ir-bdg-now strong{font-size:19px;line-height:1.3}.ir-bdg-now em{color:#ffd27a;font-style:normal}
      .ir-bdg-box{max-width:760px;background:#fff;border:1px solid #dcdcde;border-radius:8px;padding:14px}
      .ir-bdg-l{display:block;font-weight:600;margin:0 0 12px}.ir-bdg-l input{display:block;width:100%;max-width:420px;margin-top:6px;min-height:40px;font-size:16px}
      .ir-bdg-list,.ir-bdg-plan{list-style:none;margin:8px 0;padding:0}
      .ir-bdg-list li,.ir-bdg-plan li{display:flex;align-items:center;gap:10px;padding:8px 4px;margin:0;border-bottom:1px solid #f0f0f1}
      .ir-bdg-list li span{flex:1;min-width:0}.ir-bdg-list b{display:block;line-height:1.3}.ir-bdg-list small{display:block;color:#646970;line-height:1.35}
      .ir-bdg-list .button,.ir-bdg-plan .button{flex:none;min-height:36px}
      .ir-bdg-plan li em{flex:none;width:7.5em;font-style:normal;font-weight:600}.ir-bdg-plan li span{flex:1;min-width:0}.ir-bdg-plan li.is-today{background:#effff3}
      .ir-bdg h2{font-size:15px;margin:18px 0 4px}
      .ir-bdg-list li[hidden]{display:none}
      .ir-bdg-in{flex:none;color:#008a20;font-weight:600;font-size:13px}.ir-bdg-rot{padding:0}
      @media(max-width:782px){.ir-bdg-list li,.ir-bdg-plan li{flex-wrap:wrap}.ir-bdg-list li span,.ir-bdg-plan li span{flex-basis:100%}}
    </style>
    <script>
    (function () {
      var q = document.getElementById('irBdgQ'), items = [].slice.call(document.querySelectorAll('#irBdgList li')), hint = document.getElementById('irBdgHint');
      var norm = function (s) { return s.toLowerCase().normalize('NFD').replace(/[̀-ͯ]/g, ''); };
      q.addEventListener('input', function () {
        var v = norm(q.value.trim()), n = 0;
        items.forEach(function (li) { var ok = v.length > 1 && n < 40 && v.split(/\s+/).every(function (w) { return li.getAttribute('data-s').indexOf(w) > -1; }); li.hidden = !ok; if (ok) n++; });
        hint.textContent = v.length < 2 ? 'Scrivi almeno 2 lettere: compaiono i brani, poi scegli “Per quel giorno” o “+ Scaletta”.' : (n ? (n >= 40 ? 'Primi 40 risultati: scrivi qualcosa in più per restringere.' : n + (n === 1 ? ' brano trovato.' : ' brani trovati.')) : 'Nessun brano trovato.');
      });
      q.addEventListener('keydown', function (e) { if (e.key === 'Enter') e.preventDefault(); });
    })();
    </script>
    <?php
}
