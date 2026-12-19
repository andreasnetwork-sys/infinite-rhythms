<?php
if (!defined('ABSPATH')) exit;
/* 4.26.123 (13/12/2026) — 🎵 Importa una playlist del canale (richiesta di Andrea: "se ti do il nome di una playlist che ho sul mio canale
   possiamo importare i brani sul sito? i brani uguali li ometti"; "scelgo io in quale genere vanno e tu li smisti per anno in automatico,
   anche lo sapevi che").
   1) scegli la playlist del canale (o incolli il link) e il genere  2) il plugin legge i brani con la chiave YouTube delle Impostazioni,
   ricava artista, titolo, versione e anno dal titolo del video, cerca gli anni mancanti su Discogs e salta i doppioni
   (stesso video, oppure stesso titolo + stesso artista in qualunque pagina, come per i pacchetti) e i video non guardabili in Italia
   o non incorporabili  3) anteprima con i conti dei decenni (avviso se un decennio supera 100: solo Hit, Rock e Italiana, regola di Andrea del 13/12)  4) aggiunge gli spuntati e poi scrive
   da solo i "Lo sapevi che…" con l'IA (stesso motore di "✨ Aggiorna schede con l'IA"); il decennio lo decide l'anno e la pagina si
   rimette in ordine di anno (tranne Hit e Rock, in ordine sparso). Tutto il lavoro con YouTube, Discogs e Gemini lo fa il browser. */

define('IR_PL_DEFAULT', '[Back to the 2007] History of House Music');

add_action('admin_menu', function () {
    add_submenu_page('infinite-rhythms', 'Importa una playlist del canale', '🎵 Importa una playlist', 'edit_posts', 'ir-playlist', 'ir_pl_page');
}, 32);

add_action('admin_enqueue_scripts', function ($hook) {
    if (strpos((string) $hook, 'ir-playlist') === false) return;
    $s = ir_settings();
    wp_enqueue_script('ir-ai', IR_URL . 'assets/ir-ai.js', [], IR_VER, false);
    wp_add_inline_script('ir-ai', 'window.IRAI_CFG=' . wp_json_encode(['gkey' => (string) $s['gemini_key'], 'dtoken' => (string) $s['discogs_token'], 'duse' => !empty($s['ai_discogs'])]) . ';', 'before');
});

/** 4.26.128 (Andrea, 13/12/2026): playlist già importate, in verde nell'elenco. [ ID playlist => [ 't' => titolo, 'd' => data, 'n' => brani aggiunti ] ] */
function ir_pl_done_list() { $d = get_option('ir_pl_done', []); return is_array($d) ? $d : []; }
function ir_pl_mark_done($id, $t, $n) {
    $id = preg_replace('/[^A-Za-z0-9_-]/', '', (string) $id); if (strlen($id) < 10) return;
    $d = ir_pl_done_list(); $old = $d[$id] ?? ['n' => 0];
    $d[$id] = ['t' => sanitize_text_field((string) $t), 'd' => current_time('d/m/Y'), 'n' => (int) $old['n'] + (int) $n];
    update_option('ir_pl_done', $d, false);
}
add_action('wp_ajax_ir_pl_mark', function () {
    if (!current_user_can('edit_posts') || !check_ajax_referer('ir_pl', 'n', false)) wp_send_json_error('permesso');
    ir_pl_mark_done(wp_unslash((string) ($_POST['plid'] ?? '')), wp_unslash((string) ($_POST['pl'] ?? '')), 0);
    wp_send_json_success();
});

/** Chiave per i doppioni (come i pacchetti): titolo normalizzato + inizio dell'artista. */
function ir_pl_key($t, $a) { return ir_norm($t) . '|' . substr(ir_norm($a, true), 0, 5); }

/** Tutti i brani del sito (anche bozze): per i doppioni. */
function ir_pl_index() {
    global $wpdb;
    $rows = $wpdb->get_results("SELECT p.ID, p.post_title t,
        MAX(CASE WHEN m.meta_key='_ir_artista' THEN m.meta_value END) a,
        MAX(CASE WHEN m.meta_key='_ir_youtube' THEN m.meta_value END) v,
        MAX(CASE WHEN m.meta_key='_ir_genere' THEN m.meta_value END) g,
        MAX(CASE WHEN m.meta_key='_ir_anno' THEN m.meta_value END) y
        FROM {$wpdb->posts} p LEFT JOIN {$wpdb->postmeta} m ON m.post_id=p.ID AND m.meta_key IN ('_ir_artista','_ir_youtube','_ir_genere','_ir_anno')
        WHERE p.post_type='ir_brano' AND p.post_status NOT IN ('trash','auto-draft','inherit') GROUP BY p.ID", ARRAY_A);
    $vid = []; $ta = []; $tt = [];
    foreach ((array) $rows as $r) {
        if (!empty($r['v'])) $vid[$r['v']] = $r;
        $ta[ir_pl_key($r['t'], $r['a'])] = $r;
        $k = ir_norm($r['t']); if ($k !== '' && !isset($tt[$k])) $tt[$k] = $r;
    }
    return [$vid, $ta, $tt];
}

/** "House '90 · Your Love – Frankie Knuckles" */
function ir_pl_where($r) {
    $p = ir_page((string) $r['g']); $lbl = $p ? $p['nome'] : 'senza pagina';
    if ($p && ($decs = ir_page_decs($p)) && ($d = ir_dec_of($r['y'], $decs)) !== '') $lbl .= ' ' . ir_decade_defs()[$d]['b'];
    return $lbl . ' · ' . html_entity_decode((string) $r['t'], ENT_QUOTES, 'UTF-8') . ' – ' . (string) $r['a'];
}

/** 4.26.125 (Andrea, 13/12/2026): il limite di 100 brani per decennio vale solo per Hit, Rock e Italiana; Dance, House, Cartoni, Latina e le altre pagine non hanno limite. 0 = nessun limite. */
/** 4.26.157 (Andrea, 19/12/2026): niente più limite di 100 brani per decennio, in nessun genere ("ci sono troppi brani che mi piacciono"). */
function ir_dec_limit($g) { return (int) apply_filters('ir_dec_limit', 0, $g); }

/** Brani per decennio di ogni genere: [ g => [ 'decs' => [...], 'n' => [ dec => n ], 'tot' => n ] ]. */
function ir_pl_counts() {
    $out = [];
    foreach (ir_pages() as $k => $p) {
        if (($p['tipo'] ?? '') !== 'genere') continue;
        $decs = ir_page_decs($p); $n = [];
        if ($decs && function_exists('ir_fix_count')) foreach (ir_fix_count($k) as $d => $ids) $n[$d] = count($ids);
        $out[$k] = ['decs' => array_values($decs), 'n' => $n, 'tot' => count(ir_get_tracks($k)), 'lim' => ir_dec_limit($k)];
    }
    return $out;
}

/* controllo dei doppioni sul server (stessa regola di tutto il plugin) */
add_action('wp_ajax_ir_pl_check', function () {
    if (!current_user_can('edit_posts') || !check_ajax_referer('ir_pl', 'n', false)) wp_send_json_error('permesso');
    $rows = json_decode(wp_unslash((string) ($_POST['rows'] ?? '[]')), true);
    if (!is_array($rows)) wp_send_json_error('dati');
    list($vid, $ta, $tt) = ir_pl_index();
    $out = [];
    foreach (array_slice($rows, 0, 1000) as $i => $r) {
        $v = (string) ($r['v'] ?? ''); $t = (string) ($r['t'] ?? ''); $a = (string) ($r['a'] ?? '');
        if ($v !== '' && isset($vid[$v])) { $out[$i] = ['d' => 'video', 'w' => ir_pl_where($vid[$v])]; continue; }
        if ($t !== '' && $a !== '' && isset($ta[ir_pl_key($t, $a)])) { $out[$i] = ['d' => 'brano', 'w' => ir_pl_where($ta[ir_pl_key($t, $a)])]; continue; }
        $k = ir_norm($t);
        if ($k !== '' && isset($tt[$k])) { $out[$i] = ['d' => 'forse', 'w' => ir_pl_where($tt[$k])]; continue; }
        $out[$i] = ['d' => ''];
    }
    wp_send_json_success(['rows' => $out, 'counts' => ir_pl_counts()]);
});

/* aggiunge i brani spuntati */
add_action('wp_ajax_ir_pl_add', function () {
    if (!current_user_can('edit_posts') || !check_ajax_referer('ir_pl', 'n', false)) wp_send_json_error('permesso');
    $g = sanitize_key($_POST['g'] ?? '');
    $page = ir_page($g);
    if (!$page || ($page['tipo'] ?? '') !== 'genere') wp_send_json_error('pagina');
    $rows = json_decode(wp_unslash((string) ($_POST['rows'] ?? '[]')), true);
    if (!is_array($rows)) wp_send_json_error('dati');
    global $wpdb;
    list($vid, $ta) = ir_pl_index();
    $max = (int) $wpdb->get_var($wpdb->prepare("SELECT MAX(p.menu_order) FROM {$wpdb->posts} p JOIN {$wpdb->postmeta} m ON m.post_id=p.ID AND m.meta_key='_ir_genere' WHERE p.post_type='ir_brano' AND p.post_status NOT IN ('trash','auto-draft') AND m.meta_value=%s", $g));
    $gl = function_exists('ir_genre_path') ? ir_genre_path($g) : $page['nome'];
    $out = []; $skip = 0;
    $lr = (ir_is_live_page($g) && function_exists('ir_lr_from_post')) ? ir_lr_from_post() : ''; // 4.26.125: raccolta di Live Party
    foreach (array_slice($rows, 0, 300) as $r) {
        $v = preg_replace('/[^A-Za-z0-9_-]/', '', (string) ($r['v'] ?? ''));
        $t = sanitize_text_field((string) ($r['t'] ?? '')); $a = sanitize_text_field((string) ($r['a'] ?? ''));
        if (strlen($v) !== 11 || $t === '') { $skip++; continue; }
        if (isset($vid[$v]) || ($a !== '' && isset($ta[ir_pl_key($t, $a)]))) { $skip++; continue; } // doppione (anche se aggiunto nel frattempo)
        $y = (int) ($r['y'] ?? 0);
        $id = wp_insert_post(['post_type' => 'ir_brano', 'post_status' => 'publish', 'post_title' => wp_slash($t), 'menu_order' => ++$max, 'meta_input' => [
            '_ir_genere' => $g, '_ir_artista' => wp_slash($a), '_ir_anno' => ($y >= 1950 && $y <= 2100) ? (string) $y : '',
            '_ir_youtube' => $v, '_ir_versione' => wp_slash(sanitize_text_field((string) ($r['ver'] ?? ''))), '_ir_curiosita' => '', '_ir_gen_ok' => 'andrea',
            '_ir_imp' => 'ir_imp_playlist', '_ir_yt_t' => wp_slash(sanitize_text_field((string) ($r['raw'] ?? ''))), // 4.26.124: titolo intero del video
            '_ir_ai_check' => ir_no_cur($g) ? '' : ['Scheda da fare: ✨ Compila con l’IA (o “Aggiorna schede con l’IA”)']]], true);
        if (is_wp_error($id) || !$id) { $skip++; continue; }
        if ($lr !== '') update_post_meta($id, '_ir_live_grp', $lr);
        $vid[$v] = ['t' => $t, 'a' => $a, 'g' => $g, 'y' => $y]; $ta[ir_pl_key($t, $a)] = $vid[$v];
        $out[] = ['i' => (int) ($r['i'] ?? -1), 'id' => (int) $id, 't' => $t, 'a' => $a, 'gl' => $gl, 'edit' => get_edit_post_link($id, 'raw')];
    }
    if (function_exists('ir_ro_renumber')) ir_ro_renumber($g); // in ordine di anno (Hit e Rock restano sparse)
    if (function_exists('ir_flush_cache')) ir_flush_cache();
    delete_transient('ir_like_ids');
    $log = get_option('ir_pl_log', []); if (!is_array($log)) $log = [];
    array_unshift($log, current_time('d/m H:i') . ' · ' . sanitize_text_field((string) ($_POST['pl'] ?? 'playlist')) . ' → ' . $page['nome'] . ': aggiunti ' . count($out) . ($skip ? ', saltati ' . $skip : ''));
    update_option('ir_pl_log', array_slice($log, 0, 15), false);
    ir_pl_mark_done(wp_unslash((string) ($_POST['plid'] ?? '')), wp_unslash((string) ($_POST['pl'] ?? '')), count($out));
    wp_send_json_success(['added' => $out, 'skip' => $skip, 'counts' => ir_pl_counts(), 'lr' => $lr, 'lrn' => $lr !== '' ? (ir_lr_all()[$lr]['nome'] ?? '') : '']);
});

/* a fine "Lo sapevi che…": la pagina in ordine di anno (gli anni scritti dall'IA spostano i brani) */
add_action('wp_ajax_ir_pl_done', function () {
    if (!current_user_can('edit_posts') || !check_ajax_referer('ir_pl', 'n', false)) wp_send_json_error('permesso');
    $g = sanitize_key($_POST['g'] ?? '');
    if ($g && ir_page($g) && function_exists('ir_ro_renumber')) ir_ro_renumber($g);
    if (function_exists('ir_flush_cache')) ir_flush_cache();
    wp_send_json_success(['counts' => ir_pl_counts()]);
});

function ir_pl_page() {
    if (!current_user_can('edit_posts')) return;
    $s = ir_settings();
    $key = (string) ($s['yt_key'] ?? ''); $gk = (string) $s['gemini_key']; $dt = (string) $s['discogs_token'];
    $ch = defined('IR_CH_DEFAULT') ? IR_CH_DEFAULT : 'UCPNk8GmVb8SMoeJEJ-zmMsA';
    $o = function_exists('ir_auto_oauth') ? ir_auto_oauth() : [];
    if (!empty($o['ch_id'])) $ch = (string) $o['ch_id'];
    $pages = [];
    foreach (ir_pages() as $p) if (($p['tipo'] ?? '') === 'genere') $pages[$p['key']] = $p['nome'];
    $def = isset($pages['house']) ? 'house' : (string) key($pages);
    $defs = []; foreach (ir_decade_defs() as $d => $x) $defs[$d] = $x['b'];
    $set = admin_url('admin.php?page=ir-impostazioni#racconti');
    ?>
    <div class="wrap ir-pl"><h1>🎵 Importa una playlist del canale</h1>
    <style>
    .ir-pl{max-width:920px}.ir-pl .card{max-width:none;padding:14px 18px;margin:12px 0}
    .ir-pl label{display:block;margin:8px 0}.ir-pl select,.ir-pl input.regular-text{width:100%;max-width:560px;min-height:40px;font-size:16px}
    .ir-pl .go .button{min-height:46px;font-size:16px;padding:0 20px;border-radius:8px;margin:4px 6px 4px 0}
    .ir-pl .sum{display:flex;flex-wrap:wrap;gap:8px;margin:8px 0}.ir-pl .sum span{background:#f0f0f1;border-radius:8px;padding:8px 12px;font-size:14px}.ir-pl .sum b{font-size:18px}
    .ir-pl .decs{display:flex;flex-wrap:wrap;gap:8px;margin:8px 0}.ir-pl .decs span{border:1px solid #ccc;border-radius:8px;padding:6px 10px}.ir-pl .decs span.over{border-color:#b32d2e;color:#b32d2e;font-weight:700}
    .ir-pl .row{display:grid;grid-template-columns:28px 120px 1fr;gap:10px;padding:12px 0;border-top:1px solid #eee;align-items:start}
    .ir-pl .row img{width:120px;height:68px;object-fit:cover;border-radius:4px}.ir-pl .row input[type=text],.ir-pl .row input[type=number]{width:100%;margin:2px 0 6px}
    .ir-pl .row small{color:#666}.ir-pl .row.is-off{opacity:.55}.ir-pl .warn{color:#b32d2e;font-weight:600}.ir-pl .maybe{color:#996800;font-weight:600}.ir-pl .ok{color:#1a7f37;font-weight:600}
    .ir-pl .g3{display:grid;grid-template-columns:1fr 1fr 90px;gap:8px}.ir-pl .g2{display:grid;grid-template-columns:1fr 1fr;gap:8px}
    .ir-pl .bar{position:sticky;bottom:0;background:#fff;padding:10px 0;border-top:1px solid #ddd;display:flex;gap:10px;flex-wrap:wrap;align-items:center;z-index:5}
    .ir-pl details{margin:10px 0}.ir-pl details li{margin:4px 0}
    .ir-pl .prog{height:12px;background:#eee;border-radius:6px;overflow:hidden;margin:10px 0 6px}.ir-pl .prog i{display:block;height:100%;width:0;background:linear-gradient(90deg,#ff2a8a,#00e5ff);transition:width .4s}
    .ir-pl .log{list-style:none;margin:8px 0;padding:0;max-height:50vh;overflow:auto}.ir-pl .log li{border-left:4px solid #ccc;padding:6px 10px;margin:0 0 6px;background:#fafafa}
    .ir-pl .log li.ok{border-color:#1a7f37}.ir-pl .log li.warn{border-color:#dba617}.ir-pl .log li.err{border-color:#b32d2e}
    @media(max-width:782px){.ir-pl .row{grid-template-columns:28px 1fr}.ir-pl .row img{grid-column:2;width:100%;height:auto;aspect-ratio:16/9}.ir-pl .row .f{grid-column:1/-1}
      .ir-pl .g3{grid-template-columns:1fr 90px}.ir-pl .g3 label:first-child{grid-column:1/-1}.ir-pl .g2{grid-template-columns:1fr}.ir-pl .bar .button,.ir-pl .go .button{flex:1;width:100%}}
    </style>
    <?php if (!$key): ?><div class="notice notice-warning"><p>Serve la <strong>chiave YouTube</strong>: Impostazioni → 📅 Amarcord → "Chiave YouTube Data API".</p></div><?php endif; ?>
    <?php if (!$gk): ?><div class="notice notice-warning"><p>Manca la <strong>chiave Gemini</strong>: i brani si aggiungono lo stesso, ma i “Lo sapevi che…” non si possono scrivere. <a href="<?php echo esc_url($set); ?>">Inseriscila nelle Impostazioni</a>.</p></div><?php endif; ?>
    <div class="card">
      <p><b>1.</b> Scegli la playlist e il genere. <b>2.</b> Il sito legge i brani, trova gli anni e salta quelli che ci sono già. <b>3.</b> Controlli l’elenco e premi “Aggiungi”: ogni brano va nel decennio del suo anno e poi l’IA scrive i “Lo sapevi che…”.</p>
      <label>Playlist del canale <small style="color:#1a7f37;font-weight:600">(✅ in verde = già importata)</small><br><select id="irPlSel"><option value="">Carico le playlist…</option></select></label>
      <label>oppure incolla il link della playlist<br><input type="text" id="irPlUrl" class="regular-text" placeholder="https://www.youtube.com/playlist?list=…"></label>
      <label>Genere dove vanno i brani<br><select id="irPlG"><?php foreach ($pages as $k => $n) printf('<option value="%s"%s>%s</option>', esc_attr($k), selected($k, $def, false), esc_html($n)); ?></select></label>
      <?php if (function_exists('ir_lr_picker')) echo ir_lr_picker('irPlG'); // 4.26.125: raccolta di Live Party ?>
      <label><input type="checkbox" id="irPlYear" <?php checked((bool) $dt); ?> <?php disabled(!$dt); ?>> Trova gli anni che mancano su Discogs<?php echo $dt ? '' : ' <small>(manca il codice Discogs nelle Impostazioni: l’anno lo scriverà l’IA)</small>'; ?></label>
      <label><input type="checkbox" id="irPlAi" <?php checked((bool) $gk); ?> <?php disabled(!$gk); ?>> Dopo l’aggiunta scrivi i “Lo sapevi che…” con l’IA</label>
      <p class="go"><button type="button" class="button button-primary" id="irPlGo" <?php disabled(!$key); ?>>🔎 Leggi la playlist</button></p>
      <p id="irPlMsg"></p>
      <?php $log = (array) get_option('ir_pl_log', []); if ($log): ?><details><summary>Importazioni fatte</summary><ul><?php foreach ($log as $l) echo '<li>' . esc_html($l) . '</li>'; ?></ul></details><?php endif; ?>
    </div>
    <div class="card" id="irPlOut" hidden></div>
    <div class="bar" id="irPlBar" hidden><button type="button" class="button button-primary" id="irPlAdd">➕ Aggiungi i brani spuntati</button><span id="irPlAddMsg"></span></div>
    <div class="card" id="irPlAiBox" hidden><h2 style="margin-top:0">✨ “Lo sapevi che…”</h2><p>Tieni questa pagina aperta e lo schermo acceso (circa 25 secondi a brano). Se ti fermi, i brani restano: le schede mancanti si fanno poi da “✨ Aggiorna schede con l’IA”.</p>
      <div class="prog"><i id="irPlProg"></i></div><p id="irPlNow"></p><p><button type="button" class="button" id="irPlStop">⏸ Fermati qui</button></p><ul class="log" id="irPlLog"></ul></div>
    </div>
    <script>
    (function(){
      var KEY=<?php echo wp_json_encode($key); ?>, CH=<?php echo wp_json_encode($ch); ?>, DEF=<?php echo wp_json_encode(IR_PL_DEFAULT); ?>, N=<?php echo wp_json_encode(wp_create_nonce('ir_pl')); ?>,
          NAI=<?php echo wp_json_encode(wp_create_nonce('ir_ai_bulk')); ?>, DONE=<?php echo wp_json_encode((object) ir_pl_done_list()); ?>, DONEN=<?php $dn = []; foreach ((array) get_option('ir_pl_log', []) as $l) if (preg_match('/^.*? · (.+) → /u', (string) $l, $mm)) $dn[] = $mm[1]; echo wp_json_encode(array_values(array_unique($dn))); ?>, plId='', DEFS=<?php echo wp_json_encode($defs); ?>, PAGES=<?php echo wp_json_encode($pages); ?>, B='https://www.googleapis.com/youtube/v3/', LIVE=<?php echo wp_json_encode(ir_full_title_pages()); ?>, NOCUR=<?php echo wp_json_encode(ir_no_cur_pages()); ?>;
      var $=function(i){return document.getElementById(i)}, esc=function(s){return String(s==null?'':s).replace(/[&<>"]/g,function(c){return {'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;'}[c]})};
      var list=[], counts={}, plName='', run=false, wake=null;
      function wait(ms){return new Promise(function(ok){setTimeout(ok,ms)})}
      function get(u){return fetch(B+u+'&key='+encodeURIComponent(KEY)).then(function(r){return r.json()}).then(function(j){if(j.error) throw new Error(j.error.message||'errore YouTube'); return j;});}
      function post(d){var f=new FormData();Object.keys(d).forEach(function(k){f.append(k,d[k])});return fetch(ajaxurl,{method:'POST',credentials:'same-origin',body:f}).then(function(r){return r.json()});}
      function nm(s){return String(s||'').toLowerCase().normalize('NFD').replace(/[̀-ͯ]/g,'').replace(/[\(\[].*?[\)\]]/g,' ').replace(/[^a-z0-9]+/g,'');}
      function keepOn(on){try{if(on&&navigator.wakeLock&&!wake)navigator.wakeLock.request('screen').then(function(w){wake=w;w.addEventListener('release',function(){wake=null})}).catch(function(){});if(!on&&wake){wake.release();wake=null}}catch(e){}}

      /* titolo del video -> artista, titolo, versione, anno. Es. "Frankie Knuckles - Your Love (Original Mix) [1987] HQ" */
      function parse(title, owner){
        var s=' '+String(title||'').replace(/^\s*\d{1,3}\s*[.)\-]\s+/,'')+' ', y='', ver='';
        s=s.replace(/[\(\[]\s*(19[5-9]\d|20[0-2]\d)\s*[\)\]]/,function(m,a){y=a;return ' ';});
        s=s.replace(/[\(\[][^\)\]]*\b(official|video|videoclip|audio|lyrics?|hq|hd|4k|remaster(ed)?|full\s*length|clip)\b[^\)\]]*[\)\]]/gi,' ');
        s=s.replace(/[\(\[]([^\)\]]*\b(mix|remix|edit|version|dub|vocal|instrumental|rework|club|extended|radio|12"|12'')\b[^\)\]]*)[\)\]]/i,function(m,a){ver=a.trim();return ' ';});
        s=s.replace(/\b(official\s+(music\s+)?video|hq|hd|full\s+hd|1080p|720p)\b/gi,' ').replace(/[\(\[]\s*[\)\]]/g,' ');
        if(!y){var m=s.match(/\b(19[5-9]\d|20[0-2]\d)\b/); if(m&&!/^\s*\d{4}\s*$/.test(s)){y=m[1]; s=s.replace(m[0],' ');}}
        s=s.replace(/\s+/g,' ').trim().replace(/^[-–—|·:]+|[-–—|·:]+$/g,'').trim();
        var a='', t=s, p=s.split(/\s+[-–—|]\s+|\s+[-–—]\s*|\s*[-–—]\s+/);
        if(p.length>=2){a=p.shift().trim(); t=p.join(' - ').trim();}
        else { var q=s.match(/^(.*?)\s*["“«](.+?)["”»]/); if(q){a=q[1].trim(); t=q[2].trim();} else if(/\s-\sTopic$/.test(owner||'')) a=owner.replace(/\s-\sTopic$/,''); }
        t=t.replace(/^["“«]|["”»]$/g,'').replace(/\s*[\(\[][^\)\]]*[\)\]]\s*/g,' ').replace(/\s+/g,' ').trim()||s;
        return {a:a,t:t,ver:ver,y:y};
      }
      function decOf(y,decs){y=+y; if(y<1900||!decs.length) return ''; var w=y<1970?'60':(y<1980?'70':(y<1990?'80':(y<2000?'90':'2000'))); if(decs.indexOf(w)>=0) return w; return (+w<+decs[0])?decs[0]:decs[decs.length-1];}

      /* 4.26.128: playlist già importate in verde (con ✅, perché sul telefono i colori dell'elenco a volte non si vedono) */
      function isDone(id,t){return !!DONE[id]||DONEN.indexOf(String(t||'').trim())>=0;}
      function opt(x,sel){var d=isDone(x.id,x.t); return '<option value="'+esc(x.id)+'" data-t="'+esc(x.t)+'" data-n="'+x.n+'"'+(sel?' selected':'')+(d?' style="color:#1a7f37;font-weight:700"':'')+'>'+(d?'✅ ':'')+esc(x.t)+' ('+x.n+')'+(d?' · già importata':'')+'</option>';}
      function paint(){var s=$('irPlSel'), o=s.selectedOptions[0], d=o&&o.value&&isDone(o.value,o.getAttribute('data-t')); s.style.color=d?'#1a7f37':''; s.style.fontWeight=d?'700':''; s.style.borderColor=d?'#1a7f37':'';}
      function markDone(id,t,n){ if(!id) return; var o=DONE[id]||{n:0}; DONE[id]={t:t,n:(+o.n||0)+(+n||0)};
        var op=$('irPlSel').querySelector('option[value="'+id+'"]'); if(op){ var x={id:id,t:op.getAttribute('data-t'),n:op.getAttribute('data-n')}; var w=document.createElement('select'); w.innerHTML=opt(x,op.selected); var nw=w.firstChild; op.parentNode.replaceChild(nw,op); if(nw.selected) $('irPlSel').value=id; } paint(); }
      $('irPlSel').addEventListener('change',paint);

      /* 1) le playlist del canale */
      (function loadLists(){
        var sel=$('irPlSel'), all=[];
        if(!KEY){sel.innerHTML='<option value="">Manca la chiave YouTube</option>';return;}
        function page(tok){return get('playlists?part=snippet,contentDetails&maxResults=50&channelId='+encodeURIComponent(CH)+(tok?'&pageToken='+tok:'')).then(function(j){
          (j.items||[]).forEach(function(it){all.push({id:it.id,t:it.snippet.title,n:(it.contentDetails||{}).itemCount||0});});
          return j.nextPageToken&&all.length<500?page(j.nextPageToken):null;});}
        page('').then(function(){
          all.sort(function(x,y){return x.t.localeCompare(y.t);});
          var d=nm(DEF), best=all.filter(function(x){return nm(x.t)===d;})[0]||all.filter(function(x){return nm(x.t).indexOf('historyofhousemusic')>=0&&nm(x.t).indexOf('2007')>=0;})[0];
          sel.innerHTML='<option value="">— scegli —</option>'+all.map(function(x){return opt(x,best&&best.id===x.id);}).join(''); paint();
          if(!all.length) sel.innerHTML='<option value="">Nessuna playlist pubblica trovata: incolla il link qui sotto</option>';
        }).catch(function(e){sel.innerHTML='<option value="">Non riesco a leggere le playlist: '+esc(e.message)+'</option>';});
      })();

      /* 2) leggi la playlist */
      $('irPlGo').addEventListener('click',function(){
        var url=$('irPlUrl').value.trim(), m=url.match(/[?&]list=([A-Za-z0-9_-]{10,64})/), id=m?m[1]:(/^[A-Za-z0-9_-]{10,64}$/.test(url)?url:$('irPlSel').value), msg=$('irPlMsg'), btn=this, items=[];
        if(!id){msg.textContent='Scegli una playlist o incolla il link.';return;}
        plId=id; plName=(m||url)?'playlist '+id:($('irPlSel').selectedOptions[0].getAttribute('data-t')||'');
        btn.disabled=true; msg.textContent='Leggo i brani della playlist…'; $('irPlOut').hidden=true; $('irPlBar').hidden=true;
        function page(tok){return get('playlistItems?part=snippet,status&maxResults=50&playlistId='+encodeURIComponent(id)+(tok?'&pageToken='+tok:'')).then(function(j){
          (j.items||[]).forEach(function(it){var s=it.snippet; if(!s||!s.resourceId||!s.resourceId.videoId) return; if(/^(Deleted|Private) video$/i.test(s.title)){items.push({v:s.resourceId.videoId,raw:s.title,gone:1});return;}
            var p=parse(s.title,s.videoOwnerChannelTitle||''); items.push({v:s.resourceId.videoId,raw:s.title,img:(s.thumbnails&&(s.thumbnails.medium||s.thumbnails.default)||{}).url||'',a:p.a,t:p.t,ver:p.ver,y:p.y,ys:p.y?'titolo':''});});
          msg.textContent='Leggo i brani della playlist… '+items.length; return j.nextPageToken&&items.length<1000?page(j.nextPageToken):null;});}
        page('').then(function(){
          if(!items.length) throw new Error('la playlist è vuota o privata (deve essere pubblica o non in elenco)');
          var seen={}, sk={}; items.forEach(function(x){ if(x.gone){x.bad='video eliminato o privato';return;} var k=nm(x.t)+'|'+nm(x.a).slice(0,5);
            if(seen[x.v]||sk[k]) x.dupPl=1; seen[x.v]=1; sk[k]=1; });
          var ids=items.filter(function(x){return !x.gone}).map(function(x){return x.v}), ch=[]; for(var i=0;i<ids.length;i+=50) ch.push(ids.slice(i,i+50));
          msg.textContent='Controllo che i video si possano vedere in Italia…';
          return Promise.all(ch.map(function(c){return get('videos?part=status,contentDetails&id='+c.join(','));})).then(function(rs){
            var st={}; rs.forEach(function(r){(r.items||[]).forEach(function(it){st[it.id]=it;});});
            items.forEach(function(x){ if(x.gone) return; var it=st[x.v]||{}, rr=(it.contentDetails||{}).regionRestriction||{};
              x.bad=!it.status?'video non disponibile':(it.status.embeddable===false?'non si può vedere fuori da YouTube':((rr.blocked||[]).indexOf('IT')>=0||(rr.allowed&&rr.allowed.indexOf('IT')<0)?'bloccato in Italia':''));});
            msg.textContent='Cerco i brani che sono già sul sito…';
            return post({action:'ir_pl_check',n:N,rows:JSON.stringify(items.map(function(x){return {v:x.v,t:x.t,a:x.a};}))});
          }).then(function(r){
            if(!r||!r.success) throw new Error('il sito non risponde, ricarica la pagina');
            counts=r.data.counts; items.forEach(function(x,i){var c=r.data.rows[i]||{}; x.dup=c.d||''; x.where=c.w||'';});
            list=items; render();
            if(!list.filter(isNew).length&&plId&&!DONE[plId]){ post({action:'ir_pl_mark',n:N,plid:plId,pl:plName}); markDone(plId,plName,0); } // tutta già sul sito = importata
            if($('irPlYear').checked) return years();
          });
        }).then(function(){ msg.textContent=''; }).catch(function(e){msg.textContent='Errore: '+e.message;}).then(function(){btn.disabled=false;});
      });

      function isNew(x){return !x.bad&&!x.dupPl&&(x.dup===''||x.dup==='forse');}
      function render(){
        var O=$('irPlOut'), nw=list.filter(isNew), dup=list.filter(function(x){return x.dup==='video'||x.dup==='brano'||x.dupPl;}), bad=list.filter(function(x){return x.bad&&!(x.dup==='video'||x.dup==='brano');});
        O.hidden=false; $('irPlBar').hidden=!nw.length;
        O.innerHTML='<h2 style="margin-top:0">'+esc(plName)+'</h2><div class="sum"><span><b>'+list.length+'</b> brani nella playlist</span><span class="ok"><b>'+nw.length+'</b> nuovi</span><span><b>'+dup.length+'</b> già sul sito</span>'+(bad.length?'<span class="warn"><b>'+bad.length+'</b> non guardabili</span>':'')+'</div>'+
          '<div id="irPlDecs"></div><p id="irPlYMsg"></p>'+
          (nw.length?'<p><label><input type="checkbox" id="irPlAll" checked> <strong>Spunta / togli tutti</strong></label></p>':'<p class="ok">Nessun brano nuovo: sono già tutti sul sito ✔</p>')+
          list.map(function(x,i){ if(!isNew(x)) return ''; var on=x.dup!=='forse';
            return '<div class="row" data-i="'+i+'"><input type="checkbox" class="ck"'+(on?' checked':'')+'><a href="https://www.youtube.com/watch?v='+x.v+'" target="_blank" rel="noopener"><img src="'+esc(x.img)+'" alt="" loading="lazy"></a>'+
            '<div class="f"><div class="g2"><label><small>Artista</small><input type="text" class="a" value="'+esc(x.a)+'"></label><label><small>Titolo</small><input type="text" class="t" value="'+esc(x.t)+'"></label></div>'+
            '<div class="g3"><label><small>Versione (facoltativa)</small><input type="text" class="ver" value="'+esc(x.ver)+'"></label><label><small>Anno</small><input type="number" class="y" value="'+esc(x.y)+'" min="1950" max="2100"></label><label><small>Decennio</small><input type="text" class="dc" readonly tabindex="-1"></label></div>'+
            '<small class="ys"></small> <small>Titolo del video: '+esc(x.raw)+'</small>'+(x.dup==='forse'?'<br><small class="maybe">⚠ Forse c’è già: '+esc(x.where)+' (controlla, è tolta la spunta)</small>':'')+'</div></div>';}).join('')+
          (dup.length?'<details><summary>Già sul sito, non li aggiungo ('+dup.length+')</summary><ul>'+dup.map(function(x){return '<li>'+esc(x.raw)+(x.where?' → <i>'+esc(x.where)+'</i>':(x.dupPl?' <i>(doppione nella playlist)</i>':''))+'</li>';}).join('')+'</ul></details>':'')+
          (bad.length?'<details><summary>Non guardabili sul sito, li salto ('+bad.length+')</summary><ul>'+bad.map(function(x){return '<li>'+esc(x.raw)+' — <i>'+esc(x.bad)+'</i></li>';}).join('')+'</ul></details>':'');
        var all=$('irPlAll'); if(all) all.addEventListener('change',function(){var on=this.checked; O.querySelectorAll('.row .ck').forEach(function(c){c.checked=on;}); upd();});
        if(!O.dataset.on){O.dataset.on=1; O.addEventListener('input',upd); O.addEventListener('change',upd);} upd();
      }
      /* conti dei decenni del genere scelto, con i brani spuntati */
      function upd(){
        var g=$('irPlG').value, c=counts[g]||{decs:[],n:{},tot:0}, add={}, noY=0, tot=0, box=$('irPlDecs'); if(!box) return;
        $('irPlOut').querySelectorAll('.row').forEach(function(r){var y=r.querySelector('.y').value, d=decOf(y,c.decs); r.querySelector('.dc').value=c.decs.length?(d?DEFS[d]:'— (manca l’anno)'):'—';
          var x=list[+r.getAttribute('data-i')]; r.querySelector('.ys').textContent=x.ys&&String(x.y)===String(y)?'anno da '+x.ys+' ·':'';
          if(!r.querySelector('.ck').checked) return; tot++; if(c.decs.length){ if(d) add[d]=(add[d]||0)+1; else noY++; }});
        box.innerHTML='<p><b>'+esc(PAGES[g]||g)+'</b> con i '+tot+' brani spuntati:</p><div class="decs">'+(c.decs.length?c.decs.map(function(d){var n=c.n[d]||0, a=add[d]||0, over=c.lim&&n+a>c.lim;
          return '<span'+(over?' class="over"':'')+'>'+esc(DEFS[d])+': '+n+(a?' → <b>'+(n+a)+'</b>':'')+(over?' ⚠':'')+'</span>';}).join('')+(noY?'<span class="warn">senza anno: '+noY+'</span>':''):'<span>'+c.tot+' → <b>'+(c.tot+tot)+'</b></span>')+'</div>'+(c.lim?'<p><small>In '+esc(PAGES[g]||g)+' il limite è '+c.lim+' brani per decennio.</small></p>':'<p><small>In '+esc(PAGES[g]||g)+' non c’è un limite di brani.</small></p>')+
          (c.lim&&c.decs.some(function(d){return (c.n[d]||0)+(add[d]||0)>c.lim;})?'<p class="warn">⚠ Un decennio supera '+c.lim+' brani: togli la spunta a qualcuno, oppure aggiungili lo stesso e scegli dopo quali togliere.</p>':'')+
          (noY?'<p class="maybe">I brani senza anno compaiono solo in “Tutti i brani” finché l’IA non scrive l’anno.</p>':'');
      }
      $('irPlG').addEventListener('change',upd);

      /* anni mancanti da Discogs (prima uscita nel mondo), uno al secondo per stare nei limiti */
      function years(){
        if(!window.IRAI||!IRAI.dfacts||LIVE.indexOf($('irPlG').value)>=0) return Promise.resolve(); // 4.26.124: i live set non si cercano su Discogs
        var todo=[]; $('irPlOut').querySelectorAll('.row').forEach(function(r){var x=list[+r.getAttribute('data-i')]; if(!x.y&&x.a) todo.push({r:r,x:x});});
        var m=$('irPlYMsg'), i=0, got=0;
        function nx(){ if(i>=todo.length){ m.textContent=todo.length?'📅 Anni trovati su Discogs: '+got+' su '+todo.length+'. Controllali se vuoi, poi premi “Aggiungi”.':''; upd(); return Promise.resolve(); }
          var o=todo[i++]; m.textContent='📅 Cerco gli anni su Discogs… '+i+' di '+todo.length;
          return IRAI.dfacts(o.x.a,o.x.t).then(function(f){ if(f&&f.year&&!o.r.querySelector('.y').value){o.x.y=f.year; o.x.ys='Discogs'; o.r.querySelector('.y').value=f.year; got++; upd();} })
            .catch(function(e){ if(e&&e.busy) { i--; return wait(20000); } if(e&&e.message==='DISCOGS_TOKEN'){ i=todo.length; m.textContent='Il codice Discogs non è valido.'; } })
            .then(function(){return wait(1100);}).then(nx); }
        return nx();
      }

      /* 3) aggiungi, poi i "Lo sapevi che…" */
      $('irPlAdd').addEventListener('click',function(){
        var g=$('irPlG').value, rows=[], m=$('irPlAddMsg'), b=this;
        $('irPlOut').querySelectorAll('.row').forEach(function(r){ if(!r.querySelector('.ck').checked) return;
          rows.push({i:+r.getAttribute('data-i'),v:list[+r.getAttribute('data-i')].v,raw:list[+r.getAttribute('data-i')].raw,a:r.querySelector('.a').value.trim(),t:r.querySelector('.t').value.trim(),ver:r.querySelector('.ver').value.trim(),y:r.querySelector('.y').value});});
        if(!rows.length){m.textContent='Non hai spuntato niente.';return;}
        if(rows.some(function(x){return !x.a||!x.t;})&&!confirm('Qualche brano non ha artista o titolo: l’IA non saprà cosa cercare. Aggiungo lo stesso?')) return;
        if(window.irLrCheck&&!irLrCheck()) return;
        if(!confirm('Aggiungo '+rows.length+' brani a '+(PAGES[g]||g)+'?')) return;
        b.disabled=true; m.textContent='Aggiungo '+rows.length+' brani…';
        post({action:'ir_pl_add',n:N,g:g,pl:plName,plid:plId,lr:window.irLrValue?irLrValue():'',rows:JSON.stringify(rows)}).then(function(r){
          if(!r||!r.success) throw new Error((r&&r.data)||'errore');
          if(r.data.lr&&window.irLrAdded) irLrAdded(r.data.lr,r.data.lrn);
          counts=r.data.counts; var ad=r.data.added; markDone(plId,plName,ad.length);
          ad.forEach(function(x){ list[x.i].dup='brano'; list[x.i].where=(PAGES[g]||g)+' · aggiunto ora'; });
          render(); m.textContent='✅ Aggiunti '+ad.length+' brani'+(r.data.skip?' (saltati '+r.data.skip+' doppioni)':'')+'.';
          if(ad.length&&$('irPlAi').checked&&NOCUR.indexOf(g)<0) schede(ad,g); // 4.26.124/133: niente "Lo sapevi che…" in House e nei live set
        }).catch(function(e){m.textContent='Errore: '+e.message;}).then(function(){b.disabled=false;});
      });
      $('irPlStop').addEventListener('click',function(){run=false;this.disabled=true;$('irPlNow').textContent='Mi fermo dopo il brano in corso…';});
      function schede(q,g){
        var box=$('irPlAiBox'), pos=0, ok=0; box.hidden=false; box.scrollIntoView({behavior:'smooth'}); run=true; keepOn(true); $('irPlStop').disabled=false; $('irPlLog').innerHTML='';
        function log(c,h){var li=document.createElement('li');li.className=c;li.innerHTML=h;$('irPlLog').insertBefore(li,$('irPlLog').firstChild);}
        function end(t){run=false;keepOn(false);$('irPlStop').disabled=true;$('irPlNow').textContent=t;post({action:'ir_pl_done',n:N,g:g}).then(function(r){if(r&&r.success){counts=r.data.counts;upd();}});}
        function nx(retry){
          $('irPlProg').style.width=Math.round(pos/q.length*100)+'%';
          if(pos>=q.length) return end('✔ Finito: '+ok+' “Lo sapevi che…” scritti su '+q.length+'. I brani sono già in ordine di anno.');
          if(!run) return end('⏸ Fermato a '+pos+' di '+q.length+'. Le schede che mancano si fanno da “✨ Aggiorna schede con l’IA” (scegli la pagina e “ancora alla vecchia maniera”).');
          var x=q[pos], lb='['+(pos+1)+'/'+q.length+'] “'+x.t+'” di '+x.a;
          if(!x.a||!x.t){log('err','<strong>'+esc(x.t||'?')+'</strong> — manca artista o titolo, saltato');pos++;return nx();}
          $('irPlNow').textContent=lb+' · inizio…';
          IRAI.compile({title:x.t,artist:x.a,genre:x.gl},function(s){$('irPlNow').textContent=lb+' · '+s;}).then(function(r){
            return post({action:'ir_ai_save',_wpnonce:NAI,id:x.id,html:r.html,dv:JSON.stringify(r.dv),anno:r.anno}).then(function(res){
              if(!res||!res.success) throw new Error('il sito non ha salvato la scheda');
              ok++; var w=r.dv.length;
              log(w?'warn':'ok','<strong>'+(w?'⚠ ':'✔ ')+esc(x.t)+'</strong> · '+esc(x.a)+' <a href="'+esc(x.edit)+'" target="_blank">apri</a>'+(res.data&&res.data.anno?' <small>· anno scritto: '+esc(res.data.anno)+'</small>':'')+(w?'<br><small>Da verificare: '+r.dv.map(esc).join(' · ')+'</small>':''));
              pos++; return wait(4000).then(function(){nx();});
            });
          }).catch(function(e){
            var msg=(e&&e.message)||'errore';
            if(e&&e.quota){ if(!retry){$('irPlNow').textContent=lb+' · limite di Gemini per questo minuto: aspetto 70 secondi…'; return wait(70000).then(function(){nx(true);});}
              return end('⛔ Gemini ha finito il limite gratuito di oggi ('+ok+' schede fatte). Domani finisci da “✨ Aggiorna schede con l’IA”.'); }
            if(e&&e.net&&!retry) return wait(5000).then(function(){nx(true);});
            if(/chiave/.test(msg)) return end('⛔ '+msg);
            log('err','<strong>❌ '+esc(x.t)+'</strong> · '+esc(msg)+' — saltato'); pos++; return wait(3000).then(function(){nx();});
          });
        }
        nx();
      }
      document.addEventListener('visibilitychange',function(){if(run&&document.visibilityState==='visible')keepOn(true);});
      window.addEventListener('beforeunload',function(e){if(run){e.preventDefault();e.returnValue='';}});
    })();
    </script>
    <?php
}
