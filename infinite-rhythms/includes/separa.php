<?php
if (!defined('ABSPATH')) exit;
/* 4.26.134 (16/12/2026) — ✂️ Artista e titolo separati (richiesta di Andrea: "in molti brani, specialmente quelli house, c'è in artista
   nome artista e titolo brano ed in brano c'è il nome artista con il titolo brano. Sistemali automaticamente").
   Si sistemano da soli una volta, al primo caricamento del pannello dopo l'aggiornamento, e poi a ogni nuovo brano aggiunto dai pannelli.
   Casi sistemati (solo con un trattino con gli spazi: " - ", " – ", " — "):
     1) artista = titolo = "Artista - Brano"        → artista "Artista", titolo "Brano"
     2) artista = "Artista - Brano", titolo "Brano"  → artista "Artista"
     3) artista "Artista", titolo "Artista - Brano"  → titolo "Brano"
     4) artista vuoto, titolo "Artista - Brano"      → solo se la parte dopo il trattino non è una versione (es. "Original Mix")
   Si toglie anche quello che YouTube aggiunge al titolo ("Official Video", "HQ"…); la versione tra parentesi va in Versione
   e l'anno in Anno, solo se quei campi sono vuoti. Le pagine Live Party restano come sono (titolo intero come su YouTube).
   Ogni modifica si può annullare dal pannello "✂️ Artista e titolo". */

define('IR_SEP_RUN', '1'); // cambiare per far ripartire il controllo automatico una volta

/** Divide "Artista - Brano" al primo trattino con gli spazi. [] se non c'è. */
function ir_sep_split($s) {
    $p = preg_split('/\s+[-–—]\s+/u', trim((string) $s), 2);
    if (count($p) < 2) return [];
    $a = trim($p[0], " \t-–—|·:"); $t = trim($p[1], " \t-–—|·:");
    return ($a === '' || $t === '') ? [] : [$a, $t];
}

/** È una versione e non un titolo? ("Original Mix", "Radio Edit", "Remix"…) */
function ir_sep_is_ver($s) {
    return (bool) preg_match('/^[^\-–—]*\b(mix|remix|edit|version|versione|dub|instrumental|rework|extended|radio|remaster(ed)?|live)\b[^\-–—]*$/iu', trim((string) $s));
}

/** Pulisce il titolo come fa l'importazione delle playlist. Ritorna [titolo, versione, anno]. */
function ir_sep_clean($t) {
    $y = ''; $ver = ''; $s = ' ' . (string) $t . ' ';
    $s = preg_replace_callback('/[\(\[]\s*(19[5-9]\d|20[0-2]\d)\s*[\)\]]/', function ($m) use (&$y) { if ($y === '') $y = $m[1]; return ' '; }, $s);
    $s = preg_replace('/[\(\[][^\)\]]*\b(official|video|videoclip|audio|lyrics?|hq|hd|4k|remaster(ed)?|full\s*length|clip)\b[^\)\]]*[\)\]]/iu', ' ', $s);
    $s = preg_replace_callback('/[\(\[]([^\)\]]*\b(mix|remix|edit|version|dub|vocal|instrumental|rework|club|extended|radio)\b[^\)\]]*)[\)\]]/iu', function ($m) use (&$ver) { if ($ver === '') { $ver = trim($m[1]); return ' '; } return $m[0]; }, $s);
    $s = preg_replace('/\b(official\s+(music\s+)?video|full\s+hd|hq|hd|1080p|720p)\b/iu', ' ', $s);
    $s = preg_replace('/[\(\[]\s*[\)\]]/', ' ', $s);
    $s = trim(preg_replace('/\s+/u', ' ', $s), " \t-–—|·:");
    $s = trim($s, '"“”«»');
    return [$s !== '' ? $s : trim((string) $t), $ver, $y];
}

/** Uguali "a occhio" (senza maiuscole, accenti, parentesi). */
function ir_sep_same($x, $y) { $a = ir_norm($x); $b = ir_norm($y); return $a !== "" && $b !== "" && ($a === $b || (min(strlen($a), strlen($b)) >= 4 && (strpos($a, $b) === 0 || strpos($b, $a) === 0))); }

/** Cosa cambiare in un brano: null se va bene così, altrimenti ['a','t','ver','y','caso']. */
function ir_sep_plan($a, $t, $ver, $y) {
    $a = trim(html_entity_decode((string) $a, ENT_QUOTES, 'UTF-8')); $t = trim(html_entity_decode((string) $t, ENT_QUOTES, 'UTF-8'));
    $na = null; $nt = null; $caso = '';
    $sa = ir_sep_split($a); $st = ir_sep_split($t);
    if ($sa && ($t === '' || ir_norm($a) === ir_norm($t))) { $na = $sa[0]; $nt = $sa[1]; $caso = 'artista e titolo uguali'; }
    elseif ($sa && ir_sep_same($sa[1], $t)) { $na = $sa[0]; $caso = 'titolo dentro l’artista'; }
    elseif ($st && $a !== '' && ir_sep_same($st[0], $a) && ir_norm($st[0]) !== '') { $nt = $st[1]; $caso = 'artista dentro il titolo'; }
    elseif ($st && $a === '' && !ir_sep_is_ver($st[1])) { $na = $st[0]; $nt = $st[1]; $caso = 'artista mancante'; }
    if ($caso === '') return null;
    $outT = $nt ?? $t; $outV = (string) $ver; $outY = (string) $y;
    if ($nt !== null) {
        // "Brano - Original Mix": la versione va in Versione (se vuota)
        $p = ir_sep_split($outT);
        if ($p && ir_sep_is_ver($p[1]) && $outV === '') { $outT = $p[0]; $outV = $p[1]; }
        list($ct, $cv, $cy) = ir_sep_clean($outT);
        $outT = $ct; if ($outV === '' && $cv !== '') $outV = $cv; if ($outY === '' && $cy !== '') $outY = $cy;
    }
    return ['a' => $na ?? $a, 't' => $outT, 'ver' => $outV, 'y' => $outY, 'caso' => $caso];
}

/** Brani da controllare (tutte le pagine tranne Live Party). */
function ir_sep_rows($ids = null) {
    global $wpdb;
    $w = $ids ? ' AND p.ID IN (' . implode(',', array_map('intval', (array) $ids)) . ')' : '';
    return (array) $wpdb->get_results("SELECT p.ID, p.post_title t,
        MAX(CASE WHEN m.meta_key='_ir_artista' THEN m.meta_value END) a,
        MAX(CASE WHEN m.meta_key='_ir_versione' THEN m.meta_value END) ver,
        MAX(CASE WHEN m.meta_key='_ir_anno' THEN m.meta_value END) y,
        MAX(CASE WHEN m.meta_key='_ir_genere' THEN m.meta_value END) g,
        MAX(CASE WHEN m.meta_key='_ir_sep_no' THEN m.meta_value END) no
        FROM {$wpdb->posts} p LEFT JOIN {$wpdb->postmeta} m ON m.post_id=p.ID AND m.meta_key IN ('_ir_artista','_ir_versione','_ir_anno','_ir_genere','_ir_sep_no')
        WHERE p.post_type='ir_brano' AND p.post_status NOT IN ('trash','auto-draft','inherit')$w GROUP BY p.ID", ARRAY_A);
}

function ir_sep_log() { $l = get_option('ir_sep_log', []); return is_array($l) ? $l : []; }

/** Sistema i brani (tutti, o solo quelli indicati). Ritorna quanti ne ha cambiati. */
function ir_sep_fix($ids = null) {
    global $wpdb;
    $log = ir_sep_log(); $n = 0;
    foreach (ir_sep_rows($ids) as $r) {
        if (ir_is_live_page((string) $r['g']) || !empty($r['no'])) continue; // Live Party, o rimesso com'era da Andrea
        $pl = ir_sep_plan($r['a'], $r['t'], $r['ver'], $r['y']);
        if (!$pl) continue;
        $id = (int) $r['ID'];
        if (!isset($log[$id])) $log[$id] = ['a' => (string) $r['a'], 't' => (string) $r['t'], 'ver' => (string) $r['ver'], 'y' => (string) $r['y'], 'd' => current_time('d/m/Y'), 'caso' => $pl['caso']];
        if ($pl['t'] !== html_entity_decode((string) $r['t'], ENT_QUOTES, 'UTF-8')) { $wpdb->update($wpdb->posts, ['post_title' => $pl['t']], ['ID' => $id]); clean_post_cache($id); }
        update_post_meta($id, '_ir_artista', wp_slash($pl['a']));
        if ($pl['ver'] !== (string) $r['ver']) update_post_meta($id, '_ir_versione', wp_slash($pl['ver']));
        if ($pl['y'] !== (string) $r['y']) update_post_meta($id, '_ir_anno', $pl['y']);
        $n++;
    }
    if ($n) {
        update_option('ir_sep_log', $log, false);
        if (function_exists('ir_flush_cache')) ir_flush_cache();
    }
    return $n;
}

/* una volta sola, da sé, appena Andrea apre il pannello dopo l'aggiornamento */
add_action('admin_init', function () {
    if (get_option('ir_sep_run') === IR_SEP_RUN || !current_user_can('edit_posts') || wp_doing_ajax()) return;
    update_option('ir_sep_run', IR_SEP_RUN, false);
    $n = ir_sep_fix();
    update_option('ir_sep_last', ['d' => current_time('d/m/Y H:i'), 'n' => $n], false);
});

/* i brani nuovi aggiunti dai pannelli si sistemano subito */
add_action('wp_after_insert_post', function ($id, $post) {
    if (!$post || $post->post_type !== 'ir_brano' || in_array($post->post_status, ['trash', 'auto-draft', 'inherit'], true)) return;
    if (!wp_doing_ajax()) return; // l'editor del brano resta com'è scritto a mano
    if (!empty($GLOBALS['ir_manual_edit'])) return; // 4.26.135: scritto a mano dall'elenco dei brani
    ir_sep_fix([(int) $id]);
}, 20, 2);

add_action('admin_menu', function () {
    add_submenu_page('infinite-rhythms', 'Artista e titolo', '✂️ Artista e titolo', 'edit_posts', 'ir-separa', 'ir_sep_page');
}, 33);

function ir_sep_page() {
    if (!current_user_can('edit_posts')) return;
    $msg = '';
    if (isset($_POST['ir_sep_do']) && check_admin_referer('ir_sep')) {
        $do = sanitize_key($_POST['ir_sep_do']);
        if ($do === 'run') { $n = ir_sep_fix(); update_option('ir_sep_last', ['d' => current_time('d/m/Y H:i'), 'n' => $n], false); $msg = $n ? "✅ Sistemati $n brani." : '✅ Nessun brano da sistemare.'; }
        if ($do === 'undo' || $do === 'one') {
            $log = ir_sep_log(); $only = (int) ($_POST['id'] ?? 0); $n = 0; global $wpdb;
            foreach ($log as $id => $o) {
                if ($do === 'one' && (int) $id !== $only) continue;
                $wpdb->update($wpdb->posts, ['post_title' => $o['t']], ['ID' => (int) $id]); clean_post_cache((int) $id);
                update_post_meta($id, '_ir_artista', wp_slash($o['a'])); update_post_meta($id, '_ir_versione', wp_slash($o['ver'])); update_post_meta($id, '_ir_anno', $o['y']);
                update_post_meta($id, '_ir_sep_no', 1); unset($log[$id]); $n++;
            }
            update_option('ir_sep_log', $log, false);
            if (function_exists('ir_flush_cache')) ir_flush_cache();
            $msg = "↩️ Rimessi com'erano: $n brani.";
        }
    }
    $log = ir_sep_log(); $last = get_option('ir_sep_last', []);
    ?>
    <div class="wrap ir-sep"><h1>✂️ Artista e titolo</h1>
    <style>.ir-sep .card{max-width:900px;padding:12px 16px;margin:12px 0}.ir-sep table{width:100%;border-collapse:collapse}.ir-sep td{padding:8px 6px;border-top:1px solid #eee;vertical-align:top}
    .ir-sep .old{color:#999;text-decoration:line-through;font-size:12px}.ir-sep .new{font-weight:600}.ir-sep small{color:#666}
    @media(max-width:782px){.ir-sep td{display:block;border:0;padding:2px 0}.ir-sep tr{display:block;border-top:1px solid #ddd;padding:8px 0}.ir-sep .button{width:100%;margin:4px 0}}</style>
    <?php if ($msg): ?><div class="notice notice-success"><p><?php echo esc_html($msg); ?></p></div><?php endif; ?>
    <div class="card">
      <p>Quando nel campo <strong>Artista</strong> c'è anche il titolo (es. «Frankie Knuckles - Your Love») il plugin lo divide da solo: l'artista resta in Artista e il nome della canzone va nel Titolo. Le pagine <strong>Live Party</strong> non si toccano (lì il titolo resta intero come su YouTube).</p>
      <?php if ($last): ?><p><small>Ultimo controllo: <?php echo esc_html($last['d']); ?> · brani sistemati: <?php echo (int) $last['n']; ?></small></p><?php endif; ?>
      <form method="post" style="display:flex;gap:8px;flex-wrap:wrap"><?php wp_nonce_field('ir_sep'); ?>
        <button class="button button-primary" name="ir_sep_do" value="run">🔎 Controlla di nuovo tutti i brani</button>
        <?php if ($log): ?><button class="button" name="ir_sep_do" value="undo" onclick="return confirm('Rimettere tutti i brani com\'erano prima?')">↩️ Annulla tutto</button><?php endif; ?>
      </form>
    </div>
    <div class="card"><h2>Brani sistemati (<?php echo count($log); ?>)</h2>
      <?php if (!$log): ?><p>Nessuno per ora.</p><?php else: ?><table>
      <?php foreach (array_reverse($log, true) as $id => $o): $p = get_post($id); if (!$p) continue; ?>
        <tr><td><span class="new"><?php echo esc_html(get_post_meta($id, '_ir_artista', true)); ?></span> — <?php echo esc_html(get_the_title($id)); ?>
          <div class="old"><?php echo esc_html($o['a']); ?> — <?php echo esc_html(html_entity_decode($o['t'], ENT_QUOTES, 'UTF-8')); ?></div>
          <small><?php echo esc_html($o['d'] . ' · ' . $o['caso']); ?></small></td>
          <td style="white-space:nowrap"><a class="button" href="<?php echo esc_url(get_edit_post_link($id)); ?>">✏️ Apri</a>
          <form method="post" style="display:inline"><?php wp_nonce_field('ir_sep'); ?><input type="hidden" name="id" value="<?php echo (int) $id; ?>"><button class="button" name="ir_sep_do" value="one">↩️ Com'era</button></form></td></tr>
      <?php endforeach; ?></table><?php endif; ?>
    </div></div>
    <?php
}
