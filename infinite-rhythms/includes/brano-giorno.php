<?php
/**
 * 4.26.93 — "Il brano del giorno": Andrea sceglie dal pannello il brano che va in Home in un certo giorno.
 * Se per un giorno non ha scelto niente, il sito ne prende uno a caso come prima (uguale per tutto il giorno).
 * Le scelte stanno nell'opzione ir_bdg: [ 'AAAA-MM-GG' => ID del brano ].
 */
if (!defined('ABSPATH')) exit;

/** ID del brano scelto per quel giorno (0 = nessuna scelta). */
function ir_bdg_pick($date = '') {
    $date = $date ?: current_time('Y-m-d');
    $m = get_option('ir_bdg', []);
    return is_array($m) && !empty($m[$date]) ? (int) $m[$date] : 0;
}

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
            unset($map[(string) $_POST['ir_bdg_del']]); $msg = 'Tolto: quel giorno il brano si sceglie a caso.';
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
    $cur = !empty($map[$today]) && isset($byId[(int) $map[$today]]) ? $byId[(int) $map[$today]] : null;
    ?>
    <div class="wrap ir-bdg">
      <h1>🎧 Il brano del giorno</h1>
      <?php if ($msg) echo '<div class="notice notice-success is-dismissible"><p>' . $msg . '</p></div>'; ?>
      <div class="ir-bdg-now<?php echo $cur ? '' : ' is-auto'; ?>">
        <span><?php echo $cur ? 'OGGI IN HOME · SCELTO DA TE' : 'OGGI IN HOME · A CASO'; ?></span>
        <strong><?php echo $cur ? esc_html($label($cur)) : 'Il sito sceglie un brano a caso (uguale per tutto il giorno)'; ?></strong>
        <?php if ($cur && $cur['c'] === '') echo '<em>⚠ Questo brano non ha ancora la curiosità: in Home si vedrà solo il video.</em>'; ?>
      </div>
      <form method="post" class="ir-bdg-box" id="irBdgForm">
        <?php wp_nonce_field('ir_bdg', 'ir_bdg_nonce'); ?>
        <label class="ir-bdg-l">1. Per quale giorno?
          <input type="date" name="ir_bdg_date" value="<?php echo esc_attr($today); ?>" min="<?php echo esc_attr($today); ?>"></label>
        <label class="ir-bdg-l">2. Cerca il brano (titolo o artista)
          <input type="search" id="irBdgQ" placeholder="es. Albachiara o Vasco" autocomplete="off"></label>
        <p class="description" id="irBdgHint">Scrivi almeno 2 lettere: compaiono i brani, poi premi “Scegli”.</p>
        <ul class="ir-bdg-list" id="irBdgList">
          <?php foreach ($tracks as $t) {
              $g = $genres[$t['g']]['label'] ?? $t['g'];
              echo '<li hidden data-s="' . esc_attr(mb_strtolower(remove_accents($t['a'] . ' ' . $t['t']))) . '"><span><b>' . esc_html($t['t']) . '</b><small>' . esc_html(($t['a'] !== '' ? $t['a'] : '') . ($t['y'] !== '' ? ' · ' . $t['y'] : '') . ' · ' . $g . ($t['c'] === '' ? ' · senza curiosità' : '')) . '</small></span>'
                  . '<button class="button button-primary" name="ir_bdg_pick" value="' . (int) $t['p'] . '">Scegli</button></li>';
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
        <p class="description">I giorni senza una scelta tua hanno un brano a caso, come sempre.</p>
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
    </style>
    <script>
    (function () {
      var q = document.getElementById('irBdgQ'), items = [].slice.call(document.querySelectorAll('#irBdgList li')), hint = document.getElementById('irBdgHint');
      var norm = function (s) { return s.toLowerCase().normalize('NFD').replace(/[̀-ͯ]/g, ''); };
      q.addEventListener('input', function () {
        var v = norm(q.value.trim()), n = 0;
        items.forEach(function (li) { var ok = v.length > 1 && n < 40 && v.split(/\s+/).every(function (w) { return li.getAttribute('data-s').indexOf(w) > -1; }); li.hidden = !ok; if (ok) n++; });
        hint.textContent = v.length < 2 ? 'Scrivi almeno 2 lettere: compaiono i brani, poi premi “Scegli”.' : (n ? (n >= 40 ? 'Primi 40 risultati: scrivi qualcosa in più per restringere.' : n + (n === 1 ? ' brano trovato.' : ' brani trovati.')) : 'Nessun brano trovato.');
      });
      q.addEventListener('keydown', function (e) { if (e.key === 'Enter') e.preventDefault(); });
    })();
    </script>
    <?php
}
