<?php
if (!defined('ABSPATH')) exit;
/* 4.26.137 (16/12/2026) — 📅 Anno dalle copertine (richiesta di Andrea: "molti brani house hanno nella copertina, specie quelli
   con la scritta Andrea Iovino, l'anno: puoi mettere l'anno della copertina nell'anno del brano perché sono incoerenti").
   Come funziona: dal browser (il server gratuito di Altervista non esce su internet) si scaricano le copertine dei video YouTube
   (i.ytimg.com) e Gemini, con la chiave gratuita delle Impostazioni, legge l'anno scritto sopra, 6 copertine per volta.
   Si vedono solo i brani in cui l'anno della copertina è diverso da quello del brano: Andrea spunta e applica.
   L'anno di prima resta salvato e si può rimettere (tutti o uno per uno). Ogni copertina letta viene ricordata
   (meta _ir_cov_y = anno letto, oppure "-" se non c'è un anno; _ir_cov_v = video letto), così si riparte da dove ci si era fermati. */

function ir_ac_log() { $l = get_option('ir_ac_log', []); return is_array($l) ? $l : []; }

/** Pagine proposte già spuntate: House e le pagine Live Party. */
function ir_ac_default_pages() { return array_values(array_unique(array_merge(['house'], ir_full_title_pages()))); }

/** Brani delle pagine scelte con un video. */
function ir_ac_rows($pages) {
    global $wpdb;
    $pages = array_values(array_filter(array_map('sanitize_key', (array) $pages)));
    if (!$pages) return [];
    $in = implode(',', array_fill(0, count($pages), '%s'));
    $sql = "SELECT p.ID id, p.post_title t,
        MAX(CASE WHEN m.meta_key='_ir_artista' THEN m.meta_value END) a,
        MAX(CASE WHEN m.meta_key='_ir_anno' THEN m.meta_value END) y,
        MAX(CASE WHEN m.meta_key='_ir_youtube' THEN m.meta_value END) v,
        MAX(CASE WHEN m.meta_key='_ir_genere' THEN m.meta_value END) g,
        MAX(CASE WHEN m.meta_key='_ir_cov_y' THEN m.meta_value END) cy,
        MAX(CASE WHEN m.meta_key='_ir_cov_v' THEN m.meta_value END) cv
        FROM {$wpdb->posts} p JOIN {$wpdb->postmeta} gm ON gm.post_id=p.ID AND gm.meta_key='_ir_genere' AND gm.meta_value IN ($in)
        LEFT JOIN {$wpdb->postmeta} m ON m.post_id=p.ID AND m.meta_key IN ('_ir_artista','_ir_anno','_ir_youtube','_ir_genere','_ir_cov_y','_ir_cov_v')
        WHERE p.post_type='ir_brano' AND p.post_status NOT IN ('trash','auto-draft','inherit') GROUP BY p.ID ORDER BY p.menu_order, p.ID";
    $out = [];
    foreach ((array) $wpdb->get_results($wpdb->prepare($sql, $pages), ARRAY_A) as $r) {
        if (empty($r['v'])) continue;
        $out[] = ['id' => (int) $r['id'], 't' => html_entity_decode((string) $r['t'], ENT_QUOTES, 'UTF-8'), 'a' => (string) $r['a'], 'y' => (string) $r['y'],
            'v' => (string) $r['v'], 'g' => (string) $r['g'], 'cy' => ((string) $r['cv'] === (string) $r['v']) ? (string) $r['cy'] : ''];
    }
    return $out;
}

/** Anno valido? */
function ir_ac_year_ok($y) { return (bool) preg_match('/^(19[5-9]\d|20\d\d)$/', (string) $y) && (int) $y <= (int) gmdate('Y') + 1; }

/* ricorda le copertine lette (un gruppo alla volta) */
add_action('wp_ajax_ir_ac_mark', function () {
    check_ajax_referer('ir_ac', 'nonce');
    if (!current_user_can('edit_posts')) wp_send_json_error(['msg' => 'Permesso negato.']);
    $res = json_decode(wp_unslash((string) ($_POST['res'] ?? '[]')), true); $n = 0;
    foreach ((array) $res as $r) {
        $id = (int) ($r['id'] ?? 0); if (!$id || get_post_type($id) !== 'ir_brano') continue;
        $y = (string) ($r['y'] ?? ''); $y = ir_ac_year_ok($y) ? $y : '-';
        update_post_meta($id, '_ir_cov_y', $y);
        update_post_meta($id, '_ir_cov_v', (string) get_post_meta($id, '_ir_youtube', true));
        $n++;
    }
    wp_send_json_success(['n' => $n]);
});

/* mette l'anno della copertina nei brani spuntati */
add_action('wp_ajax_ir_ac_apply', function () {
    check_ajax_referer('ir_ac', 'nonce');
    if (!current_user_can('edit_posts')) wp_send_json_error(['msg' => 'Permesso negato.']);
    $list = json_decode(wp_unslash((string) ($_POST['list'] ?? '[]')), true);
    $log = ir_ac_log(); $n = 0; $GLOBALS['ir_manual_edit'] = true;
    foreach ((array) $list as $r) {
        $id = (int) ($r['id'] ?? 0); $y = (string) ($r['y'] ?? '');
        if (!$id || get_post_type($id) !== 'ir_brano' || !current_user_can('edit_post', $id) || !ir_ac_year_ok($y)) continue;
        $old = (string) get_post_meta($id, '_ir_anno', true);
        if ($old === $y) continue;
        if (!isset($log[$id])) $log[$id] = ['y' => $old, 'd' => current_time('d/m/Y')];
        $log[$id]['n'] = $y;
        update_post_meta($id, '_ir_anno', $y);
        if (function_exists('ir_ro_auto') && ir_ro_auto() && function_exists('ir_ro_fix_one')) ir_ro_fix_one($id);
        clean_post_cache($id); $n++;
    }
    update_option('ir_ac_log', $log, false);
    if ($n && function_exists('ir_flush_cache')) ir_flush_cache();
    wp_send_json_success(['n' => $n]);
});

add_action('admin_menu', function () {
    $h = add_submenu_page('infinite-rhythms', 'Anno dalle copertine', '📅 Anno dalle copertine', 'edit_posts', 'ir-copertine', 'ir_ac_page');
    add_action('load-' . $h, function () {
        $s = function_exists('ir_settings') ? ir_settings() : (array) get_option('ir_settings', []);
        add_action('admin_enqueue_scripts', function () use ($s) {
            wp_enqueue_script('ir-ai', IR_URL . 'assets/ir-ai.js', [], IR_VER, false);
            wp_add_inline_script('ir-ai', 'window.IRAI_CFG=' . wp_json_encode(['gkey' => (string) ($s['gemini_key'] ?? ''), 'dtoken' => (string) ($s['discogs_token'] ?? ''), 'duse' => !empty($s['ai_discogs'])]) . ';', 'before');
        });
    });
}, 34);

function ir_ac_page() {
    if (!current_user_can('edit_posts')) return;
    $msg = '';
    if (isset($_POST['ir_ac_do']) && check_admin_referer('ir_ac_undo')) {
        $do = sanitize_key($_POST['ir_ac_do']); $only = (int) ($_POST['id'] ?? 0);
        $log = ir_ac_log(); $n = 0;
        foreach ($log as $id => $o) {
            if ($do === 'one' && (int) $id !== $only) continue;
            if ((string) $o['y'] === '') delete_post_meta($id, '_ir_anno'); else update_post_meta($id, '_ir_anno', (string) $o['y']);
            if (function_exists('ir_ro_auto') && ir_ro_auto() && function_exists('ir_ro_fix_one')) ir_ro_fix_one((int) $id);
            clean_post_cache((int) $id); unset($log[$id]); $n++;
        }
        update_option('ir_ac_log', $log, false);
        if ($n && function_exists('ir_flush_cache')) ir_flush_cache();
        $msg = "↩️ Rimesso l'anno di prima in $n brani.";
    }
    $s = function_exists('ir_settings') ? ir_settings() : (array) get_option('ir_settings', []);
    $hasKey = !empty($s['gemini_key']);
    $gen = ir_genres(); $def = ir_ac_default_pages();
    $sel = isset($_GET['pg']) ? array_map('sanitize_key', (array) $_GET['pg']) : $def;
    $rows = ir_ac_rows($sel);
    $log = ir_ac_log();
    ?>
    <div class="wrap ir-ac"><h1>📅 Anno dalle copertine</h1>
    <style>.ir-ac .card{max-width:900px;padding:12px 16px;margin:12px 0;box-sizing:border-box}.ir-ac small{color:#666}
    .ir-ac .pg label{display:inline-block;margin:3px 10px 3px 0}.ir-ac .bar{height:10px;background:#eee;border-radius:5px;overflow:hidden;margin:8px 0}.ir-ac .bar i{display:block;height:100%;width:0;background:#2271b1}
    .ir-ac .it{display:flex;gap:10px;align-items:center;border-top:1px solid #eee;padding:8px 0}.ir-ac .it img{width:128px;height:72px;object-fit:cover;border-radius:4px;flex:none;cursor:zoom-in}
    .ir-ac .it.big img{width:100%;height:auto;max-width:640px}.ir-ac .it.big{flex-wrap:wrap}
    .ir-ac .it .tx{flex:1;min-width:0}.ir-ac .it b{display:block}.ir-ac .y{font-size:15px}.ir-ac .y s{color:#999}.ir-ac .y strong{color:#0a7d2c}
    .ir-ac .it input[type=checkbox]{transform:scale(1.4);margin:0 6px}.ir-ac table{width:100%;border-collapse:collapse}.ir-ac td{padding:6px;border-top:1px solid #eee}
    @media(max-width:782px){.ir-ac .it img{width:96px;height:54px}.ir-ac .button{width:100%;margin:4px 0;text-align:center}.ir-ac td{display:block;border:0;padding:2px 0}.ir-ac tr{display:block;border-top:1px solid #ddd;padding:6px 0}}</style>
    <?php if ($msg) echo '<div class="notice notice-success"><p>' . esc_html($msg) . '</p></div>'; ?>
    <div class="card"><p>L'IA (Gemini) guarda la <strong>copertina del video</strong> di ogni brano e legge l'<strong>anno scritto sopra</strong> (per esempio nelle copertine con la scritta "Andrea Iovino").
    Ti mostro solo i brani dove l'anno della copertina è <strong>diverso</strong> da quello del brano: controlli, spunti e premi "Metti questi anni". L'anno di prima resta salvato e lo puoi rimettere qui sotto.</p>
    <?php if (!$hasKey) echo '<p style="color:#b32d2e"><strong>Manca la chiave Gemini</strong> nelle Impostazioni: senza non posso leggere le copertine.</p>'; ?>
    <form method="get" class="pg"><input type="hidden" name="page" value="ir-copertine"><p><strong>Pagine da controllare:</strong><br>
    <?php foreach ($gen as $k => $g) echo '<label><input type="checkbox" name="pg[]" value="' . esc_attr($k) . '"' . checked(in_array($k, $sel, true), true, false) . '> ' . esc_html($g['label']) . '</label>'; ?>
    </p><p><button class="button">Cambia pagine</button></p></form>
    <p><span id="irAcCount"></span></p>
    <p><label><input type="checkbox" id="irAcAll"> Rileggi anche le copertine già lette</label></p>
    <p><button type="button" class="button button-primary" id="irAcGo"<?php disabled(!$hasKey || !$rows); ?>>🔍 Leggi le copertine</button>
    <button type="button" class="button" id="irAcStop" hidden>⏸ Fermati</button></p>
    <div class="bar" hidden><i></i></div><p id="irAcMsg"></p>
    <p><small>Tieni lo schermo acceso e questa pagina aperta. Gemini gratuito ha un limite al giorno: se si ferma, riprova più tardi e riparte da dove era arrivato.</small></p></div>

    <div class="card" id="irAcRes" hidden><h2 style="margin-top:0">Anni diversi dalla copertina</h2>
    <p><small>Tocca una copertina per ingrandirla. Spunta solo quelli giusti.</small></p><div id="irAcList"></div>
    <p><button type="button" class="button button-primary" id="irAcApply">💾 Metti questi anni</button> <span id="irAcAMsg"></span></p></div>

    <?php if ($log) { ?>
    <div class="card"><h2 style="margin-top:0">Anni già cambiati (<?php echo count($log); ?>)</h2>
    <form method="post"><?php wp_nonce_field('ir_ac_undo'); ?><button class="button" name="ir_ac_do" value="all" onclick="return confirm('Rimettere l\'anno di prima in tutti questi brani?')">↩️ Rimetti tutti gli anni di prima</button></form>
    <table><?php foreach (array_reverse($log, true) as $id => $o) { $t = get_the_title($id); if (!$t) continue; ?>
      <tr><td><b><?php echo esc_html(get_post_meta($id, '_ir_artista', true) . ' – ' . html_entity_decode($t, ENT_QUOTES, 'UTF-8')); ?></b><br><small><?php echo esc_html(($o['y'] !== '' ? $o['y'] : 'senza anno') . ' → ' . ($o['n'] ?? '') . ' · ' . $o['d']); ?></small></td>
      <td style="text-align:right"><form method="post"><?php wp_nonce_field('ir_ac_undo'); ?><input type="hidden" name="id" value="<?php echo (int) $id; ?>"><button class="button" name="ir_ac_do" value="one">↩️ Rimetti</button></form></td></tr>
    <?php } ?></table></div>
    <?php } ?>
    </div>
    <script>
    (function () {
      var ROWS = <?php echo wp_json_encode($rows); ?>, NONCE = <?php echo wp_json_encode(wp_create_nonce('ir_ac')); ?>, AJ = <?php echo wp_json_encode(admin_url('admin-ajax.php')); ?>;
      var $ = function (s) { return document.querySelector(s); }, stop = false, MAXY = new Date().getFullYear() + 1;
      var esc = function (s) { return String(s == null ? '' : s).replace(/[<>&"]/g, function (c) { return { '<': '&lt;', '>': '&gt;', '&': '&amp;', '"': '&quot;' }[c]; }); };
      var okY = function (y) { y = String(y || ''); return /^(19[5-9]\d|20\d\d)$/.test(y) && +y <= MAXY; };
      var todo = function () { var all = $('#irAcAll').checked; return ROWS.filter(function (r) { return all || !r.cy; }); };
      function count() {
        var done = ROWS.filter(function (r) { return r.cy; }).length;
        $('#irAcCount').textContent = ROWS.length + ' brani con video in queste pagine · copertine già lette: ' + done + ' · da leggere: ' + (ROWS.length - done) + '.';
      }
      function post(data) {
        var f = new FormData(); Object.keys(data).forEach(function (k) { f.append(k, data[k]); });
        return fetch(AJ, { method: 'POST', body: f, credentials: 'same-origin' }).then(function (r) { return r.json(); });
      }
      function b64(blob) { return new Promise(function (ok, ko) { var fr = new FileReader(); fr.onload = function () { ok(String(fr.result).split(',')[1]); }; fr.onerror = ko; fr.readAsDataURL(blob); }); }
      function thumb(v) { // la copertina più grande che c'è (maxres non esiste per tutti i video)
        var sizes = ['maxresdefault', 'sddefault', 'hqdefault'];
        var tryS = function (i) {
          if (i >= sizes.length) return Promise.resolve(null);
          return fetch('https://i.ytimg.com/vi/' + encodeURIComponent(v) + '/' + sizes[i] + '.jpg').then(function (r) {
            if (!r.ok) return tryS(i + 1);
            return r.blob().then(function (bl) { return bl.size < 2500 ? tryS(i + 1) : b64(bl).then(function (d) { return { d: d, m: bl.type || 'image/jpeg', u: 'https://i.ytimg.com/vi/' + v + '/' + sizes[i] + '.jpg' }; }); });
          }, function () { return tryS(i + 1); });
        };
        return tryS(0);
      }
      function show(r) {
        var d = document.createElement('div'); d.className = 'it';
        d.innerHTML = '<input type="checkbox" checked data-id="' + r.id + '" data-y="' + esc(r.ny) + '"><img loading="lazy" src="' + esc(r.u) + '" alt=""><div class="tx"><b>' + esc((r.a ? r.a + ' – ' : '') + r.t) + '</b><span class="y">Anno ora: <s>' + esc(r.y || 'nessuno') + '</s> → copertina: <strong>' + esc(r.ny) + '</strong></span></div>';
        d.querySelector('img').onclick = function () { d.classList.toggle('big'); };
        $('#irAcList').appendChild(d); $('#irAcRes').hidden = false;
      }
      function batch(group) {
        return Promise.all(group.map(function (r) { return thumb(r.v).then(function (t) { r.img = t; return r; }); })).then(function (g) {
          var withImg = g.filter(function (r) { return r.img; });
          if (!withImg.length) return g.map(function (r) { return { r: r, y: '' }; });
          var parts = [{ text: 'Ti mando ' + withImg.length + ' copertine di video musicali, numerate in ordine. In ognuna cerca un ANNO scritto sull\'immagine (4 cifre, ad esempio 1994, © 1994, (1994), \'94 non vale). '
            + 'Se ci sono più anni, scegli quello che indica l\'uscita del brano o la data dell\'evento. Se nella copertina non c\'è un anno scritto chiaramente, rispondi "". Non indovinare dallo stile: solo anni che leggi davvero.\n'
            + 'Rispondi SOLO con JSON: {"r":[{"n":1,"anno":"1994"},…]} con una voce per ogni copertina.' }];
          withImg.forEach(function (r, i) { parts.push({ text: 'Copertina ' + (i + 1) + ':' }); parts.push({ inline_data: { mime_type: r.img.m, data: r.img.d } }); });
          return IRAI.gAsk(parts, 0).then(function (o) {
            var ys = {}; ((o && o.r) || []).forEach(function (x) { ys[+x.n] = String(x.anno || '').trim(); });
            return g.map(function (r) { var i = withImg.indexOf(r); return { r: r, y: i >= 0 && okY(ys[i + 1]) ? ys[i + 1] : '', noimg: i < 0 }; });
          });
        });
      }
      $('#irAcGo').onclick = function () {
        var list = todo(), i = 0, N = list.length, diff = 0, none = 0, same = 0, noimg = 0, G = 6;
        if (!N) { $('#irAcMsg').textContent = '✅ Tutte le copertine sono già state lette. Spunta "Rileggi" per rifarle.'; return; }
        stop = false; this.disabled = true; $('#irAcStop').hidden = false; document.querySelector('.ir-ac .bar').hidden = false;
        var wl = null; try { if (navigator.wakeLock) navigator.wakeLock.request('screen').then(function (w) { wl = w; }, function () {}); } catch (e) {}
        var end = function (txt) {
          $('#irAcGo').disabled = false; $('#irAcStop').hidden = true; if (wl) try { wl.release(); } catch (e) {}
          $('#irAcMsg').innerHTML = txt; count();
        };
        var step = function () {
          if (stop) return end('⏸ Fermato. Premi di nuovo "Leggi le copertine" per continuare.');
          if (i >= N) return end('✅ Fatto: ' + diff + ' anni diversi dalla copertina, ' + same + ' uguali, ' + none + ' copertine senza anno' + (noimg ? ', ' + noimg + ' copertine che non sono riuscito a scaricare' : '') + '.' + (diff ? ' Controlla qui sotto e premi "Metti questi anni".' : ''));
          var group = list.slice(i, i + G);
          $('#irAcMsg').textContent = 'Leggo le copertine ' + (i + 1) + '–' + Math.min(i + G, N) + ' di ' + N + '…';
          batch(group).then(function (res) {
            var mark = [];
            res.forEach(function (x) {
              if (x.noimg) { noimg++; return; }
              mark.push({ id: x.r.id, y: x.y }); x.r.cy = x.y || '-';
              if (!x.y) none++; else if (x.y === String(x.r.y)) same++; else { diff++; x.r.ny = x.y; x.r.u = x.r.img.u; show(x.r); }
              x.r.img = null;
            });
            if (i === 0 && !mark.length && noimg === group.length) return end('⚠️ Non riesco a scaricare le copertine da YouTube da questo browser. Prova da un altro browser (es. Chrome).');
            i += G; $('.ir-ac .bar i').style.width = Math.round(100 * Math.min(i, N) / N) + '%';
            return (mark.length ? post({ action: 'ir_ac_mark', nonce: NONCE, res: JSON.stringify(mark) }) : Promise.resolve()).then(function () { setTimeout(step, 800); });
          }).catch(function (e) { end('⚠️ ' + esc((e && e.message) || e) + '. Le copertine lette finora sono salvate: riprova più tardi e riparte da qui.'); });
        };
        step();
      };
      $('#irAcStop').onclick = function () { stop = true; this.hidden = true; };
      $('#irAcApply').onclick = function () {
        var sel = [].slice.call(document.querySelectorAll('#irAcList input:checked')).map(function (c) { return { id: +c.dataset.id, y: c.dataset.y }; });
        if (!sel.length) { $('#irAcAMsg').textContent = 'Non hai spuntato nessun brano.'; return; }
        var btn = this; btn.disabled = true; $('#irAcAMsg').textContent = 'Salvo…';
        post({ action: 'ir_ac_apply', nonce: NONCE, list: JSON.stringify(sel) }).then(function (r) {
          btn.disabled = false;
          if (!r || !r.success) { $('#irAcAMsg').textContent = '⚠️ ' + ((r && r.data && r.data.msg) || 'errore'); return; }
          sel.forEach(function (s) { var c = document.querySelector('#irAcList input[data-id="' + s.id + '"]'); if (c) c.closest('.it').remove(); });
          $('#irAcAMsg').textContent = '✅ Anno cambiato in ' + r.data.n + ' brani. Ricarica la pagina per vederli nell\'elenco "Anni già cambiati".';
        }, function () { btn.disabled = false; $('#irAcAMsg').textContent = '⚠️ Connessione interrotta, riprova.'; });
      };
      $('#irAcAll').onchange = count; count();
    })();
    </script>
    <?php
}
