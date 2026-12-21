<?php
if (!defined('ABSPATH')) exit;
/* 4.26.155 (19/12/2026) — 🔠 Maiuscole automatiche (richiesta di Andrea: "in automatico, indipendentemente da come è scritto,
   sempre l'iniziale in maiuscolo e poi il resto in minuscolo").
   Ogni parola di Artista e Titolo: prima lettera maiuscola, il resto minuscolo (THE WHO → The Who, behind blue eyes → Behind Blue Eyes).
   Restano come sono: le sigle note (ABBA, AC/DC, DJ, TV…), le parole con numeri e lettere (U2, UB40), le sigle con i punti (R.E.M.),
   i numeri romani (II, III, IV). L'Amore, D'Alessio, O'Connor: maiuscola anche dopo l'apostrofo se prima c'è una lettera sola.
   I titoli delle pagine Live Party restano interi come su YouTube.
   Vale da sola a ogni salvataggio (scheda, elenco, importazioni). Per i brani già caricati c'è il pannello "🔠 Maiuscole", con annulla. */

/** Sigle che restano scritte così (confronto senza maiuscole/minuscole). */
function ir_case_keep() {
    static $k = null;
    if ($k !== null) return $k;
    $list = apply_filters('ir_case_keep', ['ABBA', 'AC/DC', 'ACDC', 'INXS', 'UB40', 'U2', 'R.E.M.', 'REM', 'DJ', 'MC', 'TV', 'USA', 'UK', 'UFO', 'ELO', 'ZZ', 'MGMT', 'LMFAO',
        'TLC', 'NSYNC', 'ABC', 'ATB', 'MFSB', 'KLF', 'EMF', 'DMX', 'RUN-DMC', 'BTS', 'OMD', 'PFM', 'CCCP', 'KC', 'OK', 'II', 'III', 'IV', 'XX', 'NYC', 'SOS', 'S.O.S.', 'BPM', 'EP', 'LP', 'MTV', 'YMCA', 'Y.M.C.A.', 'HP']);
    $k = [];
    foreach ($list as $w) $k[mb_strtolower($w, 'UTF-8')] = $w;
    return $k;
}

/** Prima lettera maiuscola (salta virgolette, parentesi e segni davanti). */
function ir_case_ucfirst($w) {
    if (!preg_match('/^(\P{L}*)(\p{L})(.*)$/us', $w, $m)) return $w;
    return $m[1] . mb_strtoupper($m[2], 'UTF-8') . $m[3];
}

/** Una parola. */
function ir_case_word($w) {
    if ($w === '' || !preg_match('/\p{L}/u', $w)) return $w;
    $keep = ir_case_keep();
    if (preg_match('/^(\P{L}*?)([\p{L}\d][\p{L}\d.\/\-]*?)(\.?[^\p{L}\d]*)$/u', $w, $m)) {
        $core = mb_strtolower($m[2], 'UTF-8');
        if (isset($keep[$core])) return $m[1] . $keep[$core] . $m[3];
        if (isset($keep[$core . '.']) && strpos($m[3], '.') === 0) return $m[1] . $keep[$core . '.'] . substr($m[3], 1);
    }
    if (preg_match('/\p{L}/u', $w) && preg_match('/\d/', $w)) return $w; // U2, UB40, 2Pac: come sono scritte
    if (preg_match('/^\P{L}*(\p{Lu}\.){2,}\p{Lu}?\.?\P{L}*$/u', $w)) return $w; // R.E.M., P.F.M.
    $low = mb_strtolower($w, 'UTF-8');
    // pezzi divisi da trattino o barra: Jay-Z, Hip-Hop, Simon/Garfunkel
    $parts = preg_split('/([-\/])/u', $low, -1, PREG_SPLIT_DELIM_CAPTURE);
    foreach ($parts as $i => $p) {
        if ($p === '-' || $p === '/') continue;
        $p = ir_case_ucfirst($p);
        // L'Amore, D'Alessio, O'Connor (una lettera sola prima dell'apostrofo)
        $p = preg_replace_callback("/^(\P{L}*\p{L})(['’])(\p{L})/u", function ($m) { return $m[1] . $m[2] . mb_strtoupper($m[3], 'UTF-8'); }, $p);
        // McCartney, McFly
        $p = preg_replace_callback('/^(\P{L}*Mc)(\p{Ll})(?=\p{L}{2})/u', function ($m) { return $m[1] . mb_strtoupper($m[2], 'UTF-8'); }, $p);
        $parts[$i] = $p;
    }
    return implode('', $parts);
}

/** Tutto il testo: ogni parola con l'iniziale maiuscola e il resto minuscolo. */
function ir_case($s) {
    $s = (string) $s;
    if (trim($s) === '' || !empty($GLOBALS['ir_case_off'])) return $s;
    $s = trim(preg_replace('/\s+/u', ' ', $s));
    return implode(' ', array_map('ir_case_word', explode(' ', $s)));
}

/** 4.26.161 (21/12/2026, Andrea: "i brani che vedo nel sito, indipendentemente da come sono scritti su WordPress, sempre con la
    prima lettera maiuscola e poi minuscolo"): sul sito artista e titolo passano sempre da ir_case(), anche se nel pannello
    sono scritti TUTTO MAIUSCOLO o tutto minuscolo. Non cambia niente nel database. Live Party: il titolo resta intero. */
function ir_case_show(array &$t) {
    if (!empty($GLOBALS['ir_case_off'])) return;
    if (isset($t['a'])) $t['a'] = ir_case((string) $t['a']);
    if (isset($t['t']) && !ir_is_live_page((string) ($t['g'] ?? ''))) $t['t'] = ir_case((string) $t['t']);
}

/* a ogni salvataggio: artista */
add_filter('sanitize_post_meta__ir_artista', function ($v) { return is_string($v) ? ir_case($v) : $v; });

/* a ogni salvataggio: titolo (non per Live Party) */
add_filter('wp_insert_post_data', function ($data, $postarr) {
    if (($data['post_type'] ?? '') !== 'ir_brano' || !empty($GLOBALS['ir_case_off']) || in_array($data['post_status'] ?? '', ['trash', 'auto-draft'], true)) return $data;
    $g = '';
    if (!empty($postarr['meta_input']['_ir_genere'])) $g = (string) $postarr['meta_input']['_ir_genere'];
    elseif (!empty($_POST['ir_genere']) && is_string($_POST['ir_genere'])) $g = sanitize_key(wp_unslash($_POST['ir_genere']));
    elseif (!empty($postarr['ID'])) $g = (string) get_post_meta((int) $postarr['ID'], '_ir_genere', true);
    if (function_exists('ir_is_live_page') && ir_is_live_page($g)) return $data;
    $t = wp_unslash((string) $data['post_title']);
    $n = ir_case($t);
    if ($n !== $t) $data['post_title'] = wp_slash($n);
    return $data;
}, 20, 2);

/* ---------- pannello per i brani già caricati ---------- */
function ir_case_log() { $l = get_option('ir_case_log', []); return is_array($l) ? $l : []; }

/** Brani da sistemare: [id => ['a'=>vecchio, 'na'=>nuovo, 't'=>vecchio, 'nt'=>nuovo]]. */
function ir_case_plan() {
    global $wpdb;
    $rows = $wpdb->get_results("SELECT p.ID, p.post_title t,
        MAX(CASE WHEN m.meta_key='_ir_artista' THEN m.meta_value END) a,
        MAX(CASE WHEN m.meta_key='_ir_genere' THEN m.meta_value END) g
        FROM {$wpdb->posts} p LEFT JOIN {$wpdb->postmeta} m ON m.post_id=p.ID AND m.meta_key IN ('_ir_artista','_ir_genere')
        WHERE p.post_type='ir_brano' AND p.post_status NOT IN ('trash','auto-draft','inherit') GROUP BY p.ID", ARRAY_A);
    $out = [];
    foreach ((array) $rows as $r) {
        $a = (string) $r['a']; $t = html_entity_decode((string) $r['t'], ENT_QUOTES, 'UTF-8');
        $na = ir_case($a); $nt = ir_is_live_page((string) $r['g']) ? $t : ir_case($t);
        if ($na !== $a || $nt !== $t) $out[(int) $r['ID']] = ['a' => $a, 'na' => $na, 't' => (string) $r['t'], 'nt' => $nt];
    }
    return $out;
}

add_action('admin_menu', function () {
    add_submenu_page('infinite-rhythms', 'Maiuscole', '🔠 Maiuscole', 'edit_posts', 'ir-maiuscole', 'ir_case_page');
}, 33);

function ir_case_page() {
    if (!current_user_can('edit_posts')) return;
    global $wpdb;
    $msg = '';
    if (isset($_POST['ir_case_do']) && check_admin_referer('ir_case')) {
        $do = sanitize_key($_POST['ir_case_do']);
        if ($do === 'run') {
            @set_time_limit(300);
            $log = ir_case_log(); $n = 0;
            foreach (ir_case_plan() as $id => $x) {
                if (!isset($log[$id])) $log[$id] = ['a' => $x['a'], 't' => $x['t'], 'd' => current_time('d/m/Y')];
                if ($x['nt'] !== html_entity_decode($x['t'], ENT_QUOTES, 'UTF-8')) $wpdb->update($wpdb->posts, ['post_title' => $x['nt']], ['ID' => $id]);
                if ($x['na'] !== $x['a']) update_post_meta($id, '_ir_artista', wp_slash($x['na']));
                clean_post_cache($id); $n++;
            }
            update_option('ir_case_log', $log, false);
            if (function_exists('ir_flush_cache')) ir_flush_cache();
            $msg = $n ? "✅ Sistemate le maiuscole di $n brani." : '✅ Tutti i brani erano già a posto.';
        }
        if ($do === 'undo') {
            $GLOBALS['ir_case_off'] = true; $n = 0;
            foreach (ir_case_log() as $id => $o) {
                if (!get_post($id)) continue;
                $wpdb->update($wpdb->posts, ['post_title' => $o['t']], ['ID' => (int) $id]); update_post_meta($id, '_ir_artista', wp_slash($o['a'])); clean_post_cache((int) $id); $n++;
            }
            delete_option('ir_case_log');
            if (function_exists('ir_flush_cache')) ir_flush_cache();
            $msg = "↩️ Rimessi com'erano: $n brani. Attenzione: se li salvi di nuovo, le maiuscole si sistemano da sole.";
        }
    }
    $plan = ir_case_plan(); $log = ir_case_log();
    ?>
    <div class="wrap ir-case"><h1>🔠 Maiuscole</h1>
    <style>.ir-case .card{max-width:900px;padding:12px 16px;margin:12px 0}.ir-case table{width:100%;border-collapse:collapse}.ir-case td{padding:7px 6px;border-top:1px solid #eee;vertical-align:top}
    .ir-case .old{color:#999;text-decoration:line-through;font-size:12px}.ir-case .new{font-weight:600}
    @media(max-width:782px){.ir-case td{display:block;border:0;padding:2px 0}.ir-case tr{display:block;border-top:1px solid #ddd;padding:8px 0}.ir-case .button{width:100%;margin:4px 0;text-align:center}}</style>
    <?php if ($msg): ?><div class="notice notice-success"><p><?php echo esc_html($msg); ?></p></div><?php endif; ?>
    <div class="card">
      <p>Artista e titolo di ogni brano si scrivono da soli con <strong>l'iniziale di ogni parola maiuscola e il resto minuscolo</strong> (THE WHO → The Who). Succede a ogni salvataggio, anche dall'elenco dei brani. <strong>Sul sito</strong> si vedono sempre così, anche se qui sono scritti in un altro modo.</p>
      <p>Restano come sono le sigle (ABBA, AC/DC, DJ, TV…), le parole con numeri (U2, UB40), le sigle con i punti (R.E.M.) e i numeri romani. I titoli di <strong>Live Party</strong> restano interi come su YouTube.</p>
      <form method="post" style="display:flex;gap:8px;flex-wrap:wrap"><?php wp_nonce_field('ir_case'); ?>
        <?php if ($plan): ?><button class="button button-primary" name="ir_case_do" value="run">🔠 Sistema i <?php echo count($plan); ?> brani qui sotto</button><?php endif; ?>
        <?php if ($log): ?><button class="button" name="ir_case_do" value="undo" onclick="return confirm('Rimettere artista e titolo com\'erano prima?')">↩️ Annulla (<?php echo count($log); ?> brani)</button><?php endif; ?>
      </form>
    </div>
    <div class="card"><h2>Da sistemare (<?php echo count($plan); ?>)</h2>
      <?php if (!$plan): ?><p>Nessuno: è tutto a posto. ✔</p><?php else: ?><table>
      <?php foreach (array_slice($plan, 0, 300, true) as $id => $x): ?>
        <tr><td><span class="new"><?php echo esc_html($x['na']); ?></span> — <span class="new"><?php echo esc_html($x['nt']); ?></span>
          <div class="old"><?php echo esc_html($x['a']); ?> — <?php echo esc_html(html_entity_decode($x['t'], ENT_QUOTES, 'UTF-8')); ?></div></td></tr>
      <?php endforeach; ?></table>
      <?php if (count($plan) > 300): ?><p><small>…e altri <?php echo count($plan) - 300; ?>.</small></p><?php endif; endif; ?>
    </div></div>
    <?php
}
