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
    $r = get_option('ir_bdg_rot', []); $ids = []; $raw = array_values(array_map('intval', (array) ($r['ids'] ?? [])));
    foreach ($raw as $id) {
        if ($id && get_post_type($id) === 'ir_brano' && get_post_status($id) === 'publish' && !(function_exists('ir_is_live_page') && ir_is_live_page((string) get_post_meta($id, '_ir_genere', true)))) $ids[] = $id;
    }
    return ['ids' => $ids, 'raw' => $raw, 'start' => (string) ($r['start'] ?? current_time('Y-m-d')), 'day' => (string) ($r['day'] ?? ''), 'id' => (int) ($r['id'] ?? 0)];
}
function ir_bdg_rot_pos($date, $rot = null) {
    $rot = $rot ?: ir_bdg_rot(); $n = count($rot['ids']); if (!$n) return 0;
    if (($p = ir_rot_from_day($date, $rot)) !== null) return $p; // 4.26.240 (artisti.php): il brano di oggi non salta se un altro viene nascosto
    $days = (int) floor((strtotime($date . ' 12:00') - strtotime($rot['start'] . ' 12:00')) / DAY_IN_SECONDS);
    return (($days % $n) + $n) % $n;
}
/** Salva la scaletta tenendo fermo il brano di oggi (se c'è ancora). */
function ir_bdg_rot_save($ids, $keepToday = 0) {
    $ids = array_values(array_unique(array_filter(array_map('intval', $ids))));
    $today = current_time('Y-m-d'); $pos = $keepToday ? array_search($keepToday, $ids, true) : false;
    $start = $pos === false ? $today : date('Y-m-d', strtotime($today . ' 12:00') - $pos * DAY_IN_SECONDS);
    update_option('ir_bdg_rot', ['ids' => ir_rot_keep_hidden($ids, ir_bdg_rot()), 'start' => $start, 'day' => $today, 'id' => (int) ($ids[$pos === false ? 0 : $pos] ?? 0)], false);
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

/** 4.26.229: ordine della scaletta dopo le spunte. Quelli già in scaletta restano nel loro ordine; i nuovi si mescolano tra i
    generi (mai tanti dello stesso genere di fila) e si inseriscono sparsi dopo il brano di oggi. */
function ir_bdg_rot_merge($old, $want, $now) {
    $want = array_values(array_unique(array_map('intval', $want)));
    $keep = array_values(array_filter($old, function ($id) use ($want) { return in_array($id, $want, true); }));
    $new = array_values(array_diff($want, $keep));
    if (!$new) return $keep;
    $byG = [];
    foreach ($new as $id) $byG[(string) get_post_meta($id, '_ir_genere', true)][] = $id;
    foreach ($byG as &$l) shuffle($l); unset($l);
    $g = array_keys($byG); shuffle($g);
    $mix = [];
    for ($more = true; $more;) { $more = false; foreach ($g as $k) if (!empty($byG[$k])) { $mix[] = array_shift($byG[$k]); $more = true; } }
    if (!$keep) return $mix;
    $from = ($p = array_search($now, $keep, true)) === false ? 0 : $p + 1;
    foreach ($mix as $id) { $pos = mt_rand($from, count($keep)); array_splice($keep, $pos, 0, [$id]); }
    return $keep;
}

function ir_bdg_page() {
    if (!current_user_can('edit_posts')) return;
    $today = current_time('Y-m-d');
    $map = get_option('ir_bdg', []); if (!is_array($map)) $map = [];
    $msg = '';
    if (isset($_POST['ir_bdg_nonce']) && wp_verify_nonce($_POST['ir_bdg_nonce'], 'ir_bdg')) {
        $d = preg_match('/^\d{4}-\d{2}-\d{2}$/', (string) ($_POST['ir_bdg_date'] ?? '')) ? (string) $_POST['ir_bdg_date'] : $today;
        $rot = ir_bdg_rot(); $ids = $rot['ids']; $now = $ids ? $ids[ir_bdg_rot_pos($today, $rot)] : 0;
        if (isset($_POST['ir_bdg_ids'])) { // le spunte: un campo solo con tutti gli ID (niente limite max_input_vars)
            $want = [];
            foreach (explode(',', (string) $_POST['ir_bdg_ids']) as $id) { $id = (int) $id;
                if ($id && get_post_type($id) === 'ir_brano' && !(function_exists('ir_is_live_page') && ir_is_live_page((string) get_post_meta($id, '_ir_genere', true)))) $want[] = $id; }
            $ids = ir_bdg_rot_merge($ids, $want, $now);
            ir_bdg_rot_save($ids, $now);
            $msg = '✅ Scaletta salvata: ' . count($ids) . ' brani. Ogni giorno in Home ne va uno, poi si riparte.';
        } elseif (!empty($_POST['ir_bdg_pick'])) {
            $id = (int) $_POST['ir_bdg_pick'];
            if (get_post_type($id) === 'ir_brano') { $map[$d] = $id; $msg = 'Fatto: il ' . esc_html(date_i18n('j F Y', strtotime($d))) . ' in Home c’è “' . esc_html(get_the_title($id)) . '”.'; }
        } elseif (!empty($_POST['ir_bdg_del']) && preg_match('/^\d{4}-\d{2}-\d{2}$/', (string) $_POST['ir_bdg_del'])) {
            unset($map[(string) $_POST['ir_bdg_del']]); $msg = 'Tolto: quel giorno vale la scaletta.';
        } elseif (!empty($_POST['ir_bdg_rdel']) || !empty($_POST['ir_bdg_rup']) || !empty($_POST['ir_bdg_rnow'])) {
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
    // l'elenco per cassetta (senza Live Party), ordinato per anno e titolo
    $cas = [];
    foreach ($tracks as $t) {
        if (empty($t['p']) || (function_exists('ir_is_live_page') && ir_is_live_page($t['g']))) continue;
        $cas[$t['g']][] = [(int) $t['p'], (string) $t['t'], (string) $t['a'], (string) $t['y']];
    }
    $data = [];
    foreach ($genres as $k => $g) if (!empty($cas[$k])) {
        usort($cas[$k], function ($x, $y) { return [(int) $x[3] ?: 9999, mb_strtolower($x[1])] <=> [(int) $y[3] ?: 9999, mb_strtolower($y[1])]; });
        $data[] = ['k' => $k, 'n' => $g['label'], 'c' => $g['color'], 'l' => $cas[$k]];
    }
    ?>
    <div class="wrap ir-bdg">
      <h1>🎧 Il brano del giorno</h1>
      <?php if ($msg) echo '<div class="notice notice-success is-dismissible"><p>' . $msg . '</p></div>'; ?>
      <div class="ir-bdg-now<?php echo $cur ? '' : ' is-auto'; ?>">
        <span><?php echo $cur ? ($byDay ? 'OGGI IN HOME · SCELTO PER OGGI' : 'OGGI IN HOME · DALLA TUA SCALETTA') : 'OGGI IN HOME · NESSUN BRANO'; ?></span>
        <strong><?php echo $cur ? esc_html($label($cur)) : 'Scaletta vuota: spunta qui sotto i brani che vuoi'; ?></strong>
        <?php if ($cur && $cur['c'] === '' && empty($cur['nc'])) echo '<em>⚠ Questo brano non ha ancora la curiosità: in Home si vedrà solo il video.</em>'; ?>
      </div>

      <form method="post" class="ir-bdg-box ir-bdg-pickform" id="irBdgPick">
        <?php wp_nonce_field('ir_bdg', 'ir_bdg_nonce'); ?>
        <input type="hidden" name="ir_bdg_ids" id="irBdgIds" value="<?php echo esc_attr(implode(',', $rot['ids'])); ?>">
        <h2 class="ir-bdg-h">✅ Spunta i brani della scaletta</h2>
        <p class="description">Apri una cassetta e spunta i brani che vuoi in Home: ogni giorno ne va uno, mescolando i generi; finiti, si riparte. Poi tocca <b>Salva</b>.</p>
        <input type="search" id="irBdgF" class="ir-bdg-f" placeholder="Cerca in tutte le cassette (titolo, artista, anno)" autocomplete="off">
        <div id="irBdgRes" class="ir-bdg-cas" hidden></div>
        <div id="irBdgCas"></div>
        <div class="ir-bdg-bar"><span id="irBdgTot"></span><button class="button button-primary" type="submit">💾 Salva</button></div>
      </form>

      <?php if ($rot['ids']) { ?>
      <details class="ir-bdg-box ir-bdg-ord"><summary><b>🔢 Ordine della scaletta (<?php echo count($rot['ids']); ?>)</b> <small>sposta, fai andare oggi, togli</small></summary>
        <form method="post"><?php wp_nonce_field('ir_bdg', 'ir_bdg_nonce'); ?><ol class="ir-bdg-plan">
          <?php foreach ($rot['ids'] as $k => $id) { $t = $byId[$id] ?? null; $isNow = !$byDay && $id === $rotNow;
              echo '<li' . ($isNow ? ' class="is-today"' : '') . '><em>' . ($k + 1) . ($isNow ? ' · oggi' : '') . '</em><span>' . esc_html($t ? $label($t) : get_the_title($id)) . '</span>'
                  . ($k ? '<button class="button" name="ir_bdg_rup" value="' . $id . '" title="Più su">↑</button>' : '')
                  . ($isNow ? '' : '<button class="button" name="ir_bdg_rnow" value="' . $id . '" title="Fallo andare oggi">Oggi</button>')
                  . '<button class="button" name="ir_bdg_rdel" value="' . $id . '">Togli</button></li>';
          } ?></ol></form>
      </details>
      <?php } ?>

      <details class="ir-bdg-box ir-bdg-ord"<?php echo $map ? ' open' : ''; ?>><summary><b>📅 Un brano per un giorno preciso</b> <small>quel giorno vince sulla scaletta</small></summary>
      <form method="post" id="irBdgForm">
        <?php wp_nonce_field('ir_bdg', 'ir_bdg_nonce'); ?>
        <label class="ir-bdg-l">Per quale giorno?
          <input type="date" name="ir_bdg_date" value="<?php echo esc_attr($today); ?>" min="<?php echo esc_attr($today); ?>"></label>
        <label class="ir-bdg-l">Cerca il brano (titolo o artista)
          <input type="search" id="irBdgQ" placeholder="es. Albachiara o Vasco" autocomplete="off"></label>
        <ul class="ir-bdg-list" id="irBdgList"></ul>
        <?php if ($map) { ?>
          <h2>Giorni già scelti</h2>
          <ul class="ir-bdg-plan">
            <?php foreach ($map as $d => $id) { if ($d < $today) continue; $t = $byId[(int) $id] ?? null;
                echo '<li' . ($d === $today ? ' class="is-today"' : '') . '><em>' . esc_html(date_i18n('D j M', strtotime($d))) . ($d === $today ? ' · oggi' : '') . '</em><span>' . esc_html($t ? $label($t) : get_the_title($id) . ' (non visibile sul sito)') . '</span>'
                    . '<button class="button" name="ir_bdg_del" value="' . esc_attr($d) . '">Togli</button></li>';
            } ?>
          </ul>
        <?php } ?>
      </form></details>
    </div>
    <style>
      .ir-bdg-now{max-width:760px;display:flex;flex-direction:column;gap:4px;padding:14px 18px;margin:14px 0;background:#14111c;color:#fff;border-left:6px solid #16ff5c;border-radius:6px}
      .ir-bdg-now.is-auto{border-color:#ffd600}.ir-bdg-now span{font:700 11px/1.2 monospace;letter-spacing:.16em;color:#16ff5c}.ir-bdg-now.is-auto span{color:#ffd600}
      .ir-bdg-now strong{font-size:19px;line-height:1.3}.ir-bdg-now em{color:#ffd27a;font-style:normal}
      .ir-bdg-box{max-width:760px;background:#fff;border:1px solid #dcdcde;border-radius:8px;padding:14px;margin:0 0 14px;box-sizing:border-box}
      .ir-bdg-h{margin:0 0 4px!important;font-size:17px!important}
      .ir-bdg-f{display:block;width:100%;min-height:44px;font-size:16px;margin:10px 0;box-sizing:border-box}
      .ir-bdg-g{border:1px solid #dcdcde;border-left:6px solid var(--c,#888);border-radius:8px;margin:0 0 8px;background:#fff}
      .ir-bdg-g>summary{display:flex;align-items:center;gap:8px;padding:12px;cursor:pointer;list-style:none;font-weight:700;font-size:16px}
      .ir-bdg-g>summary::-webkit-details-marker{display:none}.ir-bdg-g>summary::after{content:'▸';margin-left:4px;color:#8c8f94}.ir-bdg-g[open]>summary::after{content:'▾'}
      .ir-bdg-g>summary .n{margin-left:auto;font:600 13px/1 system-ui;background:#f0f0f1;border-radius:99px;padding:5px 9px;color:#1d2327}.ir-bdg-g>summary .n.on{background:#16a34a;color:#fff}
      .ir-bdg-gb{padding:0 12px 10px}.ir-bdg-all{display:flex;gap:8px;margin:0 0 6px}.ir-bdg-all .button{min-height:34px}
      .ir-bdg-dec{font:700 12px/1 system-ui;letter-spacing:.1em;color:#646970;margin:12px 0 4px;text-transform:uppercase}
      .ir-bdg-row{display:flex;align-items:center;gap:10px;padding:8px 2px;border-bottom:1px solid #f0f0f1;cursor:pointer;margin:0}
      .ir-bdg-row input{flex:none;width:22px!important;height:22px!important;margin:0!important}
      .ir-bdg-row span{min-width:0;flex:1}.ir-bdg-row b{display:block;line-height:1.3}.ir-bdg-row small{display:block;color:#646970;line-height:1.3}
      .ir-bdg-row.on{background:#effff3}
      .ir-bdg-bar{position:sticky;bottom:0;display:flex;align-items:center;gap:10px;justify-content:space-between;background:#14111c;color:#fff;border-radius:8px;padding:10px 12px;margin:10px 0 0;z-index:5}
      .ir-bdg-bar .button-primary{min-height:44px;font-size:16px;padding:0 20px}
      .ir-bdg-ord summary{cursor:pointer;padding:2px 0}.ir-bdg-ord summary small{color:#646970;margin-left:6px}
      .ir-bdg-l{display:block;font-weight:600;margin:12px 0}.ir-bdg-l input{display:block;width:100%;max-width:420px;margin-top:6px;min-height:40px;font-size:16px}
      .ir-bdg-list,.ir-bdg-plan{list-style:none;margin:8px 0;padding:0}
      .ir-bdg-list li,.ir-bdg-plan li{display:flex;align-items:center;gap:10px;padding:8px 4px;margin:0;border-bottom:1px solid #f0f0f1}
      .ir-bdg-list li span,.ir-bdg-plan li span{flex:1;min-width:0}.ir-bdg-list small{display:block;color:#646970}
      .ir-bdg-plan li em{flex:none;width:5.5em;font-style:normal;font-weight:600}.ir-bdg-plan li.is-today{background:#effff3}
      .ir-bdg .button{flex:none;min-height:36px}
      @media(max-width:782px){.ir-bdg-plan li{flex-wrap:wrap}.ir-bdg-plan li span{flex-basis:100%}.ir-bdg-bar{bottom:0;margin:10px -14px -14px;border-radius:0 0 8px 8px}}
    </style>
    <script>
    (function () {
      var D = <?php echo wp_json_encode($data); ?>, ids = document.getElementById('irBdgIds');
      var sel = {}; ids.value.split(',').forEach(function (v) { if (v) sel[v] = 1; });
      var box = document.getElementById('irBdgCas'), res = document.getElementById('irBdgRes'), f = document.getElementById('irBdgF'), tot = document.getElementById('irBdgTot');
      var esc = function (s) { return String(s).replace(/[&<>"]/g, function (c) { return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;' }[c]; }); };
      var norm = function (s) { return String(s).normalize('NFD').replace(/[\u0300-\u036f]/g, '').toLowerCase(); };
      var row = function (x) { var on = !!sel[x[0]]; return '<label class="ir-bdg-row' + (on ? ' on' : '') + '"><input type="checkbox" data-id="' + x[0] + '"' + (on ? ' checked' : '') + '><span><b>' + esc(x[1]) + '</b><small>' + esc(x[2]) + (x[3] ? ' · ' + esc(x[3]) : '') + '</small></span></label>'; };
      var count = function (g) { var n = 0; g.l.forEach(function (x) { if (sel[x[0]]) n++; }); return n; };
      function paintTot() { var n = Object.keys(sel).length; tot.textContent = n ? '✓ ' + n + (n === 1 ? ' brano spuntato' : ' brani spuntati') : 'Nessun brano spuntato'; ids.value = Object.keys(sel).join(',');
        [].forEach.call(box.querySelectorAll('.ir-bdg-g'), function (d) { var g = D[+d.getAttribute('data-g')], n = count(g), b = d.querySelector('.n'); b.textContent = n + ' / ' + g.l.length; b.classList.toggle('on', n > 0); }); }
      function body(g) { var o = '<div class="ir-bdg-all"><button type="button" class="button" data-all="1">Spunta tutti</button><button type="button" class="button" data-all="0">Nessuno</button></div>', dec = null, many = g.l.length > 15;
        g.l.forEach(function (x) { var d = x[3] ? (Math.floor(+x[3] / 10) * 10) : 0; if (many && d !== dec) { dec = d; o += '<p class="ir-bdg-dec">' + (d ? (d >= 2000 ? 'Anni ' + d : "Anni '" + String(d).slice(2)) : 'Senza anno') + '</p>'; } o += row(x); });
        return o; }
      box.innerHTML = D.map(function (g, i) { return '<details class="ir-bdg-g" data-g="' + i + '" style="--c:' + esc(g.c) + '"><summary>📼 ' + esc(g.n) + '<span class="n"></span></summary><div class="ir-bdg-gb"></div></details>'; }).join('');
      var openKey = 'irBdgOpen';
      box.addEventListener('toggle', function (e) { var d = e.target; if (!d.classList || !d.classList.contains('ir-bdg-g')) return; var b = d.querySelector('.ir-bdg-gb'); if (d.open && !b.innerHTML) b.innerHTML = body(D[+d.getAttribute('data-g')]); }, true);
      document.getElementById('irBdgPick').addEventListener('change', function (e) { var c = e.target; if (!c.matches('input[data-id]')) return; var id = c.getAttribute('data-id'); if (c.checked) sel[id] = 1; else delete sel[id];
        [].forEach.call(document.querySelectorAll('input[data-id="' + id + '"]'), function (o) { o.checked = c.checked; o.closest('.ir-bdg-row').classList.toggle('on', c.checked); }); paintTot(); });
      box.addEventListener('click', function (e) { var b = e.target.closest('[data-all]'); if (!b) return; var d = b.closest('.ir-bdg-g'), g = D[+d.getAttribute('data-g')], on = b.getAttribute('data-all') === '1';
        g.l.forEach(function (x) { if (on) sel[x[0]] = 1; else delete sel[x[0]]; }); d.querySelector('.ir-bdg-gb').innerHTML = body(g); paintTot(); });
      f.addEventListener('input', function () { var w = norm(f.value).split(/\s+/).filter(Boolean); if (f.value.trim().length < 2) { res.hidden = true; box.hidden = false; return; }
        var out = [], n = 0; D.forEach(function (g) { g.l.forEach(function (x) { if (n < 80 && w.every(function (k) { return norm(x[1] + ' ' + x[2] + ' ' + x[3]).indexOf(k) > -1; })) { out.push(row(x).replace('</small>', ' · ' + esc(g.n) + '</small>')); n++; } }); });
        res.innerHTML = out.length ? out.join('') + (n >= 80 ? '<p class="description">Primi 80: scrivi qualcosa in più.</p>' : '') : '<p class="description">Nessun brano trovato.</p>'; res.hidden = false; box.hidden = true; });
      f.addEventListener('keydown', function (e) { if (e.key === 'Enter') e.preventDefault(); });
      // dopo il salvataggio si resta dov'eri (stesse cassette aperte, stesso punto della pagina)
      document.getElementById('irBdgPick').addEventListener('submit', function () { try { sessionStorage.setItem(openKey, JSON.stringify({ o: [].map.call(box.querySelectorAll('.ir-bdg-g[open]'), function (d) { return d.getAttribute('data-g'); }), y: window.scrollY })); } catch (e) {} });
      try { var st = JSON.parse(sessionStorage.getItem(openKey) || 'null'); sessionStorage.removeItem(openKey); if (st) { st.o.forEach(function (i) { var d = box.querySelector('.ir-bdg-g[data-g="' + i + '"]'); if (d) { d.querySelector('.ir-bdg-gb').innerHTML = body(D[+i]); d.open = true; } }); setTimeout(function () { window.scrollTo(0, st.y); }, 30); } } catch (e) {}
      paintTot();
      // un brano per una data: ricerca leggera (dagli stessi dati)
      var q = document.getElementById('irBdgQ'), ul = document.getElementById('irBdgList');
      q.addEventListener('input', function () { var w = norm(q.value).split(/\s+/).filter(Boolean); if (q.value.trim().length < 2) { ul.innerHTML = ''; return; }
        var out = []; D.forEach(function (g) { g.l.forEach(function (x) { if (out.length < 30 && w.every(function (k) { return norm(x[1] + ' ' + x[2]).indexOf(k) > -1; })) out.push('<li><span><b>' + esc(x[1]) + '</b><small>' + esc(x[2]) + (x[3] ? ' · ' + esc(x[3]) : '') + ' · ' + esc(g.n) + '</small></span><button class="button button-primary" name="ir_bdg_pick" value="' + x[0] + '">Scegli</button></li>'); }); });
        ul.innerHTML = out.join('') || '<li>Nessun brano trovato.</li>'; });
      q.addEventListener('keydown', function (e) { if (e.key === 'Enter') e.preventDefault(); });
    })();
    </script>
    <?php
}
