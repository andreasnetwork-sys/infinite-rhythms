<?php
if (!defined('ABSPATH')) exit;
/* 4.24.31 — "📤 Importa da Excel": si ricarica il file scaricato con "📥 Esporta in Excel" dopo averlo modificato.
   1) carichi il file  2) il plugin mostra l'elenco delle differenze, ognuna con la sua casella  3) applichi solo quelle spuntate.
   Si possono cambiare: titolo, artista, anno, versione, link YouTube, "Lo sapevi che…", pagina (colonna Pagina) e ordine (colonna "N° nel decennio").
   Una riga senza ID diventa un brano nuovo. Una cella vuota NON cancella niente. Una riga tolta NON cancella il brano.
   Il testo "Lo sapevi che…" di prima resta salvato (↩ Rimetti il testo di prima, nella scheda). */

add_action('admin_menu', function () {
    add_submenu_page('infinite-rhythms', 'Importa da Excel', '📤 Importa da Excel', 'edit_posts', 'ir-importa', 'ir_imp_page');
}, 30);

/** Legge un .xlsx: [nome foglio => [riga => [colonna => testo]]]. */
function ir_xlsx_read($file) {
    if (!class_exists('ZipArchive')) return new WP_Error('nozip', 'Il server non può leggere i file Excel (manca ZipArchive).');
    $z = new ZipArchive();
    if ($z->open($file) !== true) return new WP_Error('bad', 'Il file non è un Excel valido (.xlsx).');
    $get = function ($name) use ($z) { $s = $z->getFromName($name); if ($s === false) $s = $z->getFromName(ltrim($name, '/')); return $s; };
    $load = function ($xml) { if ($xml === false || $xml === '') return null; $p = libxml_use_internal_errors(true); $x = simplexml_load_string($xml, 'SimpleXMLElement', LIBXML_NONET | LIBXML_COMPACT); libxml_use_internal_errors($p); return $x ?: null; };
    $wb = $load($get('xl/workbook.xml')); $rels = $load($get('xl/_rels/workbook.xml.rels'));
    if (!$wb || !$rels) { $z->close(); return new WP_Error('bad', 'Il file Excel non si legge.'); }
    $target = [];
    foreach ($rels->Relationship as $r) $target[(string) $r['Id']] = (string) $r['Target'];
    $shared = [];
    if ($ss = $load($get('xl/sharedStrings.xml'))) foreach ($ss->si as $si) {
        $t = isset($si->t) ? (string) $si->t : ''; if (isset($si->r)) foreach ($si->r as $run) $t .= (string) $run->t; $shared[] = $t;
    }
    $out = [];
    foreach ($wb->sheets->sheet as $sh) {
        $rid = (string) $sh->attributes('http://schemas.openxmlformats.org/officeDocument/2006/relationships')['id'];
        $t = $target[$rid] ?? ''; if ($t === '') continue;
        $path = strpos($t, '/') === 0 ? ltrim($t, '/') : 'xl/' . $t;
        $x = $load($get($path)); if (!$x || !isset($x->sheetData)) continue;
        $rows = [];
        foreach ($x->sheetData->row as $row) {
            $rn = (int) $row['r']; $cells = []; $ci = 0;
            foreach ($row->c as $c) {
                $ref = (string) $c['r'];
                if ($ref !== '' && preg_match('/^([A-Z]+)/', $ref, $m)) { $ci = 0; foreach (str_split($m[1]) as $ch) $ci = $ci * 26 + (ord($ch) - 64); $ci--; }
                $type = (string) $c['t'];
                if ($type === 's') $v = $shared[(int) $c->v] ?? '';
                elseif ($type === 'inlineStr') { $v = isset($c->is->t) ? (string) $c->is->t : ''; if (isset($c->is->r)) foreach ($c->is->r as $run) $v .= (string) $run->t; }
                elseif ($type === 'b') $v = ((string) $c->v) === '1' ? 'TRUE' : 'FALSE';
                else { $v = (string) $c->v; if (is_numeric($v) && strpos($v, 'E') === false && floor((float) $v) == (float) $v) $v = (string) (int) round((float) $v); }
                $cells[$ci] = $v; $ci++;
            }
            if ($rn <= 0) $rn = count($rows) + 1;
            $rows[$rn] = $cells;
        }
        $out[(string) $sh['name']] = $rows;
    }
    $z->close();
    return $out;
}

function ir_imp_hkey($h) { $h = strtolower(remove_accents(html_entity_decode((string) $h, ENT_QUOTES, 'UTF-8'))); return preg_replace('/[^a-z0-9]+/', '', $h); }
function ir_imp_textnorm($t) { $l = []; foreach (explode("\n", str_replace(["\r\n", "\r"], "\n", (string) $t)) as $x) { $x = trim(preg_replace('/[ \t\x{00A0}]+/u', ' ', $x)); if ($x !== '') $l[] = $x; } return implode("\n", $l); }
/** Da "Rock" o "rock" (colonna Pagina) o dal nome del foglio ("Rock '80") alla chiave della pagina. */
function ir_imp_page_key($label, $sheet = '') {
    $gs = ir_genres();
    $n = ir_norm($label);
    if ($n !== '') foreach ($gs as $k => $g) if (ir_norm($g['label']) === $n || ir_norm($k) === $n) return $k;
    $best = ''; $bl = 0; $sn = ir_norm($sheet);
    foreach ($gs as $k => $g) { $gl = ir_norm($g['label']); if ($gl !== '' && strpos($sn, $gl) === 0 && strlen($gl) > $bl) { $best = $k; $bl = strlen($gl); } }
    return $best;
}

/** Confronta il file con i brani: restituisce l'elenco delle modifiche proposte. */
function ir_imp_plan($sheets) {
    global $wpdb;
    $map = ['id' => 'id', 'idnontoccare' => 'id', 'nneldecennio' => 'n', 'pagina' => 'pagina', 'titolo' => 'titolo', 'artista' => 'artista', 'anno' => 'anno',
        'versione' => 'versione', 'videoyoutube' => 'yt', 'losapeviche' => 'cur', 'testolosapeviche' => 'cur', 'daverificare' => 'dv', 'fonti' => 'fonti'];
    $items = []; $notes = []; $seen = [];
    $existing = []; // per i doppioni dei brani nuovi
    foreach ($wpdb->get_results("SELECT p.ID, p.post_title, m.meta_value a FROM {$wpdb->posts} p LEFT JOIN {$wpdb->postmeta} m ON m.post_id=p.ID AND m.meta_key='_ir_artista'
        WHERE p.post_type='ir_brano' AND p.post_status NOT IN ('trash','auto-draft','inherit')", ARRAY_A) as $r)
        $existing[ir_norm($r['post_title']) . '|' . ir_norm((string) $r['a'], true)] = (int) $r['ID'];
    $numsCache = [];
    foreach ($sheets as $sname => $rows) {
        if (!$rows) continue;
        $hrow = reset($rows); $col = [];
        foreach ($hrow as $ci => $h) { $k = ir_imp_hkey($h); if (isset($map[$k]) && !isset($col[$map[$k]])) $col[$map[$k]] = $ci; }
        if (!isset($col['titolo'])) continue; // es. il foglio Riepilogo
        $first = true; $orderRows = [];
        foreach ($rows as $rn => $r) {
            if ($first) { $first = false; continue; }
            $v = function ($k) use ($col, $r) { return isset($col[$k]) ? trim((string) ($r[$col[$k]] ?? '')) : ''; };
            $id = (int) $v('id'); $tit = $v('titolo');
            if (!$id && $tit === '') continue;
            $where = $sname . ', riga ' . $rn;
            $pkey = ir_imp_page_key($v('pagina'), $sname);
            if ($id) {
                $p = get_post($id);
                if (!$p || $p->post_type !== 'ir_brano' || in_array($p->post_status, ['trash', 'auto-draft', 'inherit'], true)) { $notes[] = "$where: il brano con ID $id non esiste più (forse è nel cestino), riga saltata."; continue; }
                if (isset($seen[$id])) { $notes[] = "$where: l'ID $id è già in un'altra riga ({$seen[$id]}), riga saltata."; continue; }
                $seen[$id] = $where;
                $ch = []; $set = [];
                $oldT = html_entity_decode($p->post_title, ENT_QUOTES, 'UTF-8');
                if ($tit !== '' && $tit !== $oldT) { $ch[] = ['Titolo', $oldT, $tit]; $set['titolo'] = $tit; }
                $oldA = (string) get_post_meta($id, '_ir_artista', true);
                if ($v('artista') !== '' && $v('artista') !== $oldA) { $ch[] = ['Artista', $oldA, $v('artista')]; $set['artista'] = $v('artista'); }
                $oldY = (int) get_post_meta($id, '_ir_anno', true); $ny = (int) $v('anno');
                if ($v('anno') !== '') { if ($ny < 1900 || $ny > 2100) $notes[] = "$where: anno \"" . $v('anno') . "\" non valido, lasciato com'era."; elseif ($ny !== $oldY) { $ch[] = ['Anno', $oldY ?: '—', $ny]; $set['anno'] = $ny; } }
                $oldV = (string) get_post_meta($id, '_ir_versione', true);
                if ($v('versione') !== '' && $v('versione') !== $oldV) { $ch[] = ['Versione', $oldV ?: '—', $v('versione')]; $set['versione'] = $v('versione'); }
                $oldYt = (string) get_post_meta($id, '_ir_youtube', true);
                if ($v('yt') !== '') { $ny2 = ir_youtube_id($v('yt')); if ($ny2 === '') $notes[] = "$where: il link YouTube non è valido, lasciato com'era."; elseif ($ny2 !== $oldYt) { $ch[] = ['Video', $oldYt ?: '—', $ny2]; $set['yt'] = $ny2; } }
                if ($v('cur') !== '') {
                    $oldC = ir_imp_textnorm(ir_cur_to_text((string) get_post_meta($id, '_ir_curiosita', true)));
                    $newC = ir_imp_textnorm($v('cur'));
                    if ($newC !== $oldC) { $ch[] = ['Lo sapevi che…', $oldC, $newC]; $set['cur'] = $newC; }
                }
                // 4.26.158: "Da verificare" = "no" / "verificato" toglie l'avviso; "Fonti" si salva per ricordare dove è stato controllato
                $dvNow = array_filter((array) get_post_meta($id, '_ir_ai_check', true));
                if ($dvNow && in_array(ir_imp_hkey($v('dv')), ['no', 'verificato', 'verificata', 'ok', 'controllato', 'fatto'], true)) { $ch[] = ['Da verificare', 'sì', 'no (verificato)']; $set['dvclear'] = 1; }
                if ($v('fonti') !== '' && ir_imp_textnorm($v('fonti')) !== ir_imp_textnorm((string) get_post_meta($id, '_ir_fonti', true))) { $ch[] = ['Fonti', '', ir_imp_textnorm($v('fonti'))]; $set['fonti'] = ir_imp_textnorm($v('fonti')); }
                $oldG = (string) get_post_meta($id, '_ir_genere', true);
                if ($v('pagina') !== '') {
                    if ($pkey === '') $notes[] = "$where: pagina \"" . $v('pagina') . "\" sconosciuta, lasciata com'era.";
                    elseif ($pkey !== $oldG) { $gs = ir_genres(); $ch[] = ['Pagina', $gs[$oldG]['label'] ?? $oldG, $gs[$pkey]['label'] ?? $pkey]; $set['genere'] = $pkey; }
                }
                if ($ch) $items[] = ['type' => 'edit', 'id' => $id, 'label' => ($set['titolo'] ?? $oldT) . ' – ' . ($set['artista'] ?? $oldA), 'where' => $where, 'ch' => $ch, 'set' => $set, 'on' => 1];
                // ordine: solo per i brani che restano nella stessa pagina
                if (!isset($set['genere']) && !isset($set['anno']) && $v('n') !== '' && ctype_digit($v('n'))) {
                    if (!isset($numsCache[$oldG])) $numsCache[$oldG] = ir_brano_numbers($oldG);
                    $cur = $numsCache[$oldG][$id] ?? null;
                    if ($cur && $cur['dec'] !== '') $orderRows[$oldG . '|' . $cur['dec']][] = ['id' => $id, 'n' => (int) $v('n'), 'old' => (int) $cur['dn'], 't' => $oldT, 'mo' => (int) $p->menu_order];
                }
            } else {
                if ($pkey === '') { $notes[] = "$where: brano nuovo \"$tit\" senza pagina valida (colonna Pagina), saltato."; continue; }
                $ny = (int) $v('anno'); $yt = ir_youtube_id($v('yt'));
                $dup = $existing[ir_norm($tit) . '|' . ir_norm($v('artista'), true)] ?? 0;
                $gs = ir_genres();
                $items[] = ['type' => 'new', 'label' => $tit . ' – ' . $v('artista'), 'where' => $where, 'dup' => $dup, 'on' => $dup ? 0 : 1,
                    'set' => ['titolo' => $tit, 'artista' => $v('artista'), 'anno' => ($ny >= 1900 && $ny <= 2100) ? $ny : 0, 'versione' => $v('versione'), 'yt' => $yt,
                        'cur' => ir_imp_textnorm($v('cur')), 'genere' => $pkey, 'plabel' => $gs[$pkey]['label'] ?? $pkey]];
            }
        }
        foreach ($orderRows as $gk => $list) {
            $changed = false; foreach ($list as $x) if ($x['n'] !== $x['old']) { $changed = true; break; }
            if (!$changed) continue;
            usort($list, function ($a, $b) { if ($a['n'] !== $b['n']) return $a['n'] <=> $b['n']; $ac = $a['n'] !== $a['old']; $bc = $b['n'] !== $b['old']; if ($ac !== $bc) return $ac ? -1 : 1; return $a['old'] <=> $b['old']; });
            $moves = []; foreach ($list as $i => $x) if ($i + 1 !== $x['old']) $moves[] = $x['t'] . ': ' . $x['old'] . ' → ' . ($i + 1);
            $slots = array_column($list, 'mo'); sort($slots);
            $items[] = ['type' => 'order', 'label' => 'Nuovo ordine in "' . $sname . '"', 'where' => $sname, 'ids' => array_column($list, 'id'), 'slots' => $slots, 'moves' => $moves, 'on' => 1];
        }
    }
    return ['items' => $items, 'notes' => $notes];
}

/** Applica le modifiche spuntate. */
function ir_imp_apply($plan, $ok) {
    global $wpdb;
    $done = ['edit' => 0, 'new' => 0, 'order' => 0]; $log = [];
    foreach ($plan['items'] as $i => $it) {
        if (!in_array($i, $ok, true)) continue;
        $s = $it['set'] ?? [];
        if ($it['type'] === 'edit') {
            $id = (int) $it['id']; if (get_post_type($id) !== 'ir_brano') continue;
            if (isset($s['titolo'])) wp_update_post(['ID' => $id, 'post_title' => wp_slash($s['titolo'])]);
            if (isset($s['artista'])) update_post_meta($id, '_ir_artista', wp_slash($s['artista']));
            if (isset($s['anno'])) update_post_meta($id, '_ir_anno', (int) $s['anno']);
            if (isset($s['versione'])) update_post_meta($id, '_ir_versione', wp_slash($s['versione']));
            if (isset($s['yt'])) update_post_meta($id, '_ir_youtube', $s['yt']);
            if (isset($s['cur'])) {
                $old = (string) get_post_meta($id, '_ir_curiosita', true);
                if ($old !== '') update_post_meta($id, '_ir_curiosita_old', wp_slash($old));
                update_post_meta($id, '_ir_curiosita', wp_slash(ir_text_to_cur($s['cur'])));
            }
            if (!empty($s['dvclear'])) { // resta solo "Manca il video" se il video manca davvero
                $keep = array_values(array_filter((array) get_post_meta($id, '_ir_ai_check', true), function ($x) use ($id) { return stripos((string) $x, 'Manca il video') !== false && (string) get_post_meta($id, '_ir_youtube', true) === ''; }));
                if ($keep) update_post_meta($id, '_ir_ai_check', $keep); else delete_post_meta($id, '_ir_ai_check');
            }
            if (isset($s['fonti'])) update_post_meta($id, '_ir_fonti', wp_slash(sanitize_textarea_field($s['fonti'])));
            if (isset($s['genere'])) { ir_ro_move($id, $s['genere']); update_post_meta($id, '_ir_gen_ok', 'andrea'); delete_post_meta($id, '_ir_nuovo'); }
            clean_post_cache($id); $done['edit']++;
        } elseif ($it['type'] === 'new') {
            $g = $s['genere'];
            $max = (int) $wpdb->get_var($wpdb->prepare("SELECT MAX(p.menu_order) FROM {$wpdb->posts} p JOIN {$wpdb->postmeta} m ON m.post_id=p.ID AND m.meta_key='_ir_genere'
                WHERE p.post_type='ir_brano' AND p.post_status NOT IN ('trash','auto-draft') AND m.meta_value=%s", $g));
            $meta = ['_ir_genere' => $g, '_ir_artista' => wp_slash($s['artista']), '_ir_youtube' => $s['yt'], '_ir_versione' => wp_slash($s['versione']), '_ir_gen_ok' => 'andrea'];
            if ($s['anno']) $meta['_ir_anno'] = (int) $s['anno'];
            if ($s['cur'] !== '') $meta['_ir_curiosita'] = wp_slash(ir_text_to_cur($s['cur']));
            $id = wp_insert_post(['post_type' => 'ir_brano', 'post_status' => 'publish', 'post_title' => wp_slash($s['titolo']), 'menu_order' => $max + 1, 'meta_input' => $meta]);
            if ($id && !is_wp_error($id)) $done['new']++; else $log[] = 'Non sono riuscito a creare "' . $it['label'] . '".';
        } elseif ($it['type'] === 'order') {
            foreach ($it['ids'] as $k => $id) { $wpdb->update($wpdb->posts, ['menu_order' => (int) $it['slots'][$k]], ['ID' => (int) $id]); clean_post_cache((int) $id); }
            $done['order']++;
        }
    }
    if (function_exists('ir_flush_cache')) ir_flush_cache();
    return [$done, $log];
}

function ir_imp_page() {
    if (!current_user_can('edit_posts')) return;
    $uid = get_current_user_id(); $tk = 'ir_imp_plan_' . $uid;
    $back = admin_url('edit.php?post_type=ir_brano');
    echo '<div class="wrap ir-imp"><h1>📤 Importa da Excel</h1><style>
      .ir-imp .card{max-width:none;padding:14px 16px}
      .ir-imp-it{border:1px solid #ddd;border-left:4px solid #ff2a8a;border-radius:6px;padding:10px 12px;margin:8px 0;background:#fff}
      .ir-imp-it.is-new{border-left-color:#16a34a}.ir-imp-it.is-order{border-left-color:#0ea5e9}.ir-imp-it.is-dup{border-left-color:#d63638;background:#fff5f5}
      .ir-imp-it label{display:flex;gap:10px;align-items:flex-start;font-weight:600}
      .ir-imp-it input[type=checkbox]{width:22px;height:22px;margin:0;flex:none}
      .ir-imp-ch{margin:6px 0 0 32px;font-size:13px}.ir-imp-ch li{margin:2px 0}
      .ir-imp-ch del{color:#b32d2e}.ir-imp-ch ins{color:#0a7a2f;text-decoration:none;font-weight:600}
      .ir-imp-ch pre{white-space:pre-wrap;background:#f6f7f7;padding:6px 8px;border-radius:4px;font:13px/1.4 sans-serif;margin:4px 0}
      .ir-imp-where{font-weight:400;color:#777;font-size:12px}
      .ir-imp .button-hero{font-size:17px}
      .ir-imp-bar{position:sticky;bottom:0;background:#f0f0f1;padding:10px 0;border-top:1px solid #ddd}
    </style>';

    // 3) applica
    if (isset($_POST['ir_imp_apply'])) {
        check_admin_referer('ir_imp_apply');
        $plan = get_transient($tk);
        if (!$plan) { echo '<div class="notice notice-error"><p>L’elenco è scaduto (dura un’ora): ricarica il file.</p></div>'; }
        else {
            $ok = array_map('intval', (array) ($_POST['ok'] ?? []));
            [$d, $log] = ir_imp_apply($plan, $ok);
            delete_transient($tk);
            echo '<div class="notice notice-success"><p><strong>Fatto!</strong> Brani modificati: ' . (int) $d['edit'] . ' · brani nuovi: ' . (int) $d['new'] . ' · ordini cambiati: ' . (int) $d['order'] . '.</p></div>';
            foreach ($log as $l) echo '<div class="notice notice-warning"><p>' . esc_html($l) . '</p></div>';
            if ($d['order'] && function_exists('ir_ro_auto') && ir_ro_auto()) echo '<div class="notice notice-warning"><p>Il <strong>riordino automatico per anno</strong> è acceso: quando salvi un brano dalla scheda, la sua pagina torna in ordine di anno e perdi l’ordine scelto nel file. Si spegne in 🧹 Riordina i brani → passo 3.</p></div>';
            echo '<p><a class="button button-primary button-hero" href="' . esc_url($back) . '">Torna ai brani</a> <a class="button button-hero" href="' . esc_url(admin_url('admin.php?page=ir-importa')) . '">Importa un altro file</a></p></div>';
            return;
        }
    }

    // 2) file caricato: mostra le differenze
    if (isset($_POST['ir_imp_upload'])) {
        check_admin_referer('ir_imp_upload');
        $f = $_FILES['ir_xlsx'] ?? null; $err = '';
        if (!$f || !empty($f['error']) || !is_uploaded_file($f['tmp_name'])) $err = 'Nessun file caricato.';
        elseif (!preg_match('/\.xlsx$/i', (string) $f['name'])) $err = 'Serve un file Excel .xlsx (quello scaricato con "📥 Esporta in Excel").';
        elseif ($f['size'] > 15 * 1024 * 1024) $err = 'Il file è troppo grande.';
        if (!$err) {
            $sheets = ir_xlsx_read($f['tmp_name']);
            if (is_wp_error($sheets)) $err = $sheets->get_error_message();
        }
        if ($err) echo '<div class="notice notice-error"><p>' . esc_html($err) . '</p></div>';
        else {
            $plan = ir_imp_plan($sheets);
            set_transient($tk, $plan, HOUR_IN_SECONDS);
            $n = count($plan['items']);
            foreach ($plan['notes'] as $nt) echo '<div class="notice notice-warning"><p>' . esc_html($nt) . '</p></div>';
            if (!$n) { echo '<div class="notice notice-info"><p>Nessuna differenza: il file è uguale ai brani del sito.</p></div><p><a class="button" href="' . esc_url(admin_url('admin.php?page=ir-importa')) . '">Carica un altro file</a></p></div>'; return; }
            echo '<p>Ho trovato <strong>' . $n . '</strong> modifiche. Togli la spunta a quelle che non vuoi, poi premi <strong>Applica</strong>. Niente viene salvato prima.</p>';
            echo '<form method="post">'; wp_nonce_field('ir_imp_apply');
            echo '<p><a href="#" onclick="document.querySelectorAll(\'.ir-imp input[name^=ok]\').forEach(function(c){c.checked=true});return false">Spunta tutte</a> · <a href="#" onclick="document.querySelectorAll(\'.ir-imp input[name^=ok]\').forEach(function(c){c.checked=false});return false">Togli tutte</a></p>';
            foreach ($plan['items'] as $i => $it) {
                $cls = $it['type'] === 'new' ? ' is-new' . (!empty($it['dup']) ? ' is-dup' : '') : ($it['type'] === 'order' ? ' is-order' : '');
                $tag = $it['type'] === 'new' ? '➕ Nuovo: ' : ($it['type'] === 'order' ? '↕ ' : '✏️ ');
                echo '<div class="ir-imp-it' . $cls . '"><label><input type="checkbox" name="ok[]" value="' . $i . '"' . ($it['on'] ? ' checked' : '') . '><span>' . $tag . esc_html($it['label']) . ' <span class="ir-imp-where">(' . esc_html($it['where']) . ')</span></span></label><ul class="ir-imp-ch">';
                if ($it['type'] === 'edit') foreach ($it['ch'] as $c) {
                    if ($c[0] === 'Fonti') echo '<li><strong>Fonti</strong> aggiunte<details><summary>vedi</summary><pre>' . esc_html($c[2]) . '</pre></details></li>';
                    elseif ($c[0] === 'Lo sapevi che…') echo '<li><strong>Lo sapevi che…</strong> cambiato<details><summary>vedi il testo nuovo</summary><pre>' . esc_html($c[2]) . '</pre></details></li>';
                    else echo '<li><strong>' . esc_html($c[0]) . ':</strong> <del>' . esc_html((string) $c[1]) . '</del> → <ins>' . esc_html((string) $c[2]) . '</ins></li>';
                }
                elseif ($it['type'] === 'new') {
                    $s = $it['set'];
                    echo '<li>Pagina: <strong>' . esc_html($s['plabel']) . '</strong> · anno: ' . ($s['anno'] ?: '—') . ' · video: ' . ($s['yt'] ? 'sì' : 'no') . ' · Lo sapevi che…: ' . ($s['cur'] !== '' ? 'sì' : 'no') . '</li>';
                    if (!empty($it['dup'])) echo '<li style="color:#b32d2e">⚠ Sembra un doppione di un brano che c’è già (<a href="' . esc_url(get_edit_post_link((int) $it['dup'])) . '" target="_blank">apri</a>): non è spuntato.</li>';
                }
                else { foreach (array_slice($it['moves'], 0, 15) as $m) echo '<li>' . esc_html($m) . '</li>'; if (count($it['moves']) > 15) echo '<li>… e altri ' . (count($it['moves']) - 15) . '</li>'; }
                echo '</ul></div>';
            }
            echo '<div class="ir-imp-bar"><button class="button button-primary button-hero" name="ir_imp_apply" value="1">✔ Applica le modifiche spuntate</button> <a class="button button-hero" href="' . esc_url(admin_url('admin.php?page=ir-importa')) . '">Annulla</a></div></form></div>';
            return;
        }
    }

    // 1) modulo
    $exp = wp_nonce_url(admin_url('admin-post.php?action=ir_export_xlsx'), 'ir_export_xlsx');
    echo '<div class="card"><h2>Come si fa</h2><ol>
      <li>Scarica il file con <a href="' . esc_url($exp) . '"><strong>📥 Esporta in Excel</strong></a>.</li>
      <li>Modificalo in Excel (o Google Fogli, poi “Scarica come .xlsx”). Puoi cambiare: <strong>Titolo, Artista, Anno, Versione, Video YouTube, Lo sapevi che…, Pagina</strong> e <strong>N° nel decennio</strong> (per spostare un brano nell’ordine).</li>
      <li>Per un <strong>brano nuovo</strong> aggiungi una riga lasciando vuoto l’ID e scrivi almeno Titolo e Pagina.</li>
      <li>Ricarica qui il file: ti mostro le differenze e scegli quali applicare.</li></ol>
      <p><strong>Brani “⚠ Da verificare”:</strong> nell’elenco Brani tocca “⚠ Da verificare” e poi “📥 Esporta solo i Da verificare”. Nel file, scrivendo <code>verificato</code> nella colonna <strong>Da verificare</strong> l’avviso si toglie; la colonna <strong>Fonti</strong> resta salvata nella scheda del brano.</p>
      <p><strong>Lo sapevi che…</strong> in Excel: una riga che inizia con <code>## </code> è un titoletto (es. <code>## Curiosità</code>), una riga che inizia con <code>- </code> è un punto dell’elenco, <code>**parola**</code> è in grassetto. Per andare a capo dentro la cella: Alt+Invio.</p>
      <p><strong>Sicurezza:</strong> non toccare la colonna ID. Una cella lasciata vuota non cancella niente e togliere una riga non cancella il brano (per quello c’è il cestino). Il testo “Lo sapevi che…” di prima resta salvato: nella scheda c’è “↩ Rimetti il testo di prima”. Prima di importare tante modifiche conviene un backup.</p></div>';
    echo '<form method="post" enctype="multipart/form-data" style="margin-top:16px">'; wp_nonce_field('ir_imp_upload');
    echo '<p><input type="file" name="ir_xlsx" accept=".xlsx,application/vnd.openxmlformats-officedocument.spreadsheetml.sheet" required style="font-size:16px"></p>
      <p><button class="button button-primary button-hero" name="ir_imp_upload" value="1">Carica e mostrami le differenze</button></p></form></div>';
}
