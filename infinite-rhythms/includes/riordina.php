<?php
/**
 * Infinite Rhythms — "🧹 Riordina i brani": doppioni, genere e anno (con l'IA, da approvare), decennio e ordine per anno.
 * Discogs e Gemini li interroga il browser (Altervista gratuito non può collegarsi ad altri siti);
 * il server prepara gli elenchi e salva solo quello che Andrea approva.
 */
if (!defined('ABSPATH')) exit;

/* ================= regole di base ================= */

/** Generi con i decenni (4.22: il decennio è un filtro dentro la pagina): [genere => ['80' => genere, '90' => genere, ...]] */
function ir_ro_hubs() {
    static $h = null;
    if ($h !== null) return $h;
    $h = [];
    foreach (ir_pages() as $k => $p) { $d = ir_page_decs($p); if ($d && $p['parent'] === '') $h[$k] = array_fill_keys($d, $k); }
    return $h;
}
/** Di quale raccolta e decennio è una pagina: ['rock', '80'] oppure null (es. Cartoni). */
function ir_ro_where($g) {
    foreach (ir_ro_hubs() as $hk => $d) foreach ($d as $dec => $k) if ($k === $g) return [$hk, (string) $dec];
    return null;
}
/** Decennio giusto per l'anno, tra quelli che la raccolta ha. */
function ir_ro_dec($y, $decs) {
    $y = (int) $y;
    if ($y < 1900) return null;
    $want = $y < 1970 ? '60' : ($y < 1980 ? '70' : ($y < 1990 ? '80' : ($y < 2000 ? '90' : '2000')));
    if (isset($decs[$want])) return $want;
    $keys = array_map('strval', array_keys($decs));
    sort($keys, SORT_NUMERIC);
    return (int) $want < (int) $keys[0] ? $keys[0] : end($keys); // es. Dance non ha gli anni '70: va negli '80
}
/** Pagina di arrivo: raccolta $hub, decennio dall'anno (senza anno: stesso decennio di prima, se c'è). */
function ir_ro_target($hub, $y, $curG) {
    $hubs = ir_ro_hubs();
    if (!isset($hubs[$hub])) return $curG;
    $decs = $hubs[$hub];
    $d = ir_ro_dec($y, $decs);
    if ($d === null) {
        $w = ir_ro_where($curG);
        if ($w && $w[0] === $hub) return $curG;
        $d = ($w && isset($decs[$w[1]])) ? $w[1] : (string) array_keys($decs)[0];
    }
    return $decs[$d];
}
/** Tutti i brani con i dati che servono (una sola richiesta al database). */
function ir_ro_rows() {
    global $wpdb;
    $keys = ['_ir_genere', '_ir_anno', '_ir_artista', '_ir_youtube', '_ir_versione', '_ir_ai', '_ir_gen_ok'];
    $sel = '';
    foreach ($keys as $k) $sel .= ", MAX(CASE WHEN m.meta_key='$k' THEN m.meta_value END) `" . substr($k, 4) . '`'; // _ir_genere → genere
    $in = "'" . implode("','", $keys) . "'";
    return $wpdb->get_results("SELECT p.ID, p.post_title, p.menu_order, p.post_status $sel
        FROM {$wpdb->posts} p LEFT JOIN {$wpdb->postmeta} m ON m.post_id=p.ID AND m.meta_key IN ($in)
        WHERE p.post_type='ir_brano' AND p.post_status NOT IN ('trash','auto-draft','inherit') GROUP BY p.ID ORDER BY p.menu_order, p.ID", ARRAY_A);
}
/** Sposta un brano in fondo a un'altra pagina. */
function ir_ro_move($id, $to) {
    global $wpdb;
    $max = (int) $wpdb->get_var($wpdb->prepare("SELECT MAX(p.menu_order) FROM {$wpdb->posts} p JOIN {$wpdb->postmeta} m ON m.post_id=p.ID AND m.meta_key='_ir_genere'
        WHERE p.post_type='ir_brano' AND p.post_status NOT IN ('trash','auto-draft') AND m.meta_value=%s", $to));
    update_post_meta($id, '_ir_genere', $to);
    $wpdb->update($wpdb->posts, ['menu_order' => $max + 1], ['ID' => $id]);
    clean_post_cache($id);
}
/** Mette una pagina in ordine di anno (dal più vecchio; senza anno in fondo). */
/** 4.26.2: pagine in ordine sparso (deciso da Andrea): quelle che hanno ricevuto un pacchetto di brani "in ordine sparso" (oggi Hit e Rock).
    Qui l'ordine per anno non si applica mai, né al salvataggio né con il passo 3 di Riordina. */
function ir_ordine_sparso($g) {
    $out = false;
    if (function_exists('ir_import_packs')) foreach (ir_import_packs() as $pk) if ($pk[2] === $g && !empty($pk[4])) { $out = true; break; }
    return (bool) apply_filters('ir_ordine_sparso', $out, $g);
}
function ir_ro_renumber($g, $final = false) {
    global $wpdb;
    if ($g === '') return 0;
    // 4.24: i brani appena aggiunti (_ir_nuovo) restano in fondo alla pagina finché non si fa "Ordine per anno" a mano ($final)
    $rows = $wpdb->get_results($wpdb->prepare("SELECT p.ID, p.menu_order, (SELECT y.meta_value FROM {$wpdb->postmeta} y WHERE y.post_id=p.ID AND y.meta_key='_ir_anno' LIMIT 1) anno, (SELECT COUNT(*) FROM {$wpdb->postmeta} nw WHERE nw.post_id=p.ID AND nw.meta_key='_ir_nuovo') nuovo
        FROM {$wpdb->posts} p JOIN {$wpdb->postmeta} m ON m.post_id=p.ID AND m.meta_key='_ir_genere'
        WHERE p.post_type='ir_brano' AND p.post_status NOT IN ('trash','auto-draft','inherit') AND m.meta_value=%s", $g), ARRAY_A);
    if ($final) foreach ($rows as $k => $r) if ((int) $r['nuovo']) { delete_post_meta((int) $r['ID'], '_ir_nuovo'); $rows[$k]['nuovo'] = 0; }
    if (ir_ordine_sparso($g)) return 0; // 4.26.2: Hit e Rock restano in ordine sparso (decisione di Andrea), anche con il riordino automatico
    usort($rows, function ($a, $b) {
        if ((int) $a['nuovo'] !== (int) $b['nuovo']) return (int) $a['nuovo'] - (int) $b['nuovo'];
        if ((int) $a['nuovo']) return ((int) $a['menu_order'] - (int) $b['menu_order']) ?: ((int) $a['ID'] - (int) $b['ID']);
        $ya = (int) $a['anno'] ?: 9999; $yb = (int) $b['anno'] ?: 9999;
        return ($ya - $yb) ?: (((int) $a['menu_order'] - (int) $b['menu_order']) ?: ((int) $a['ID'] - (int) $b['ID']));
    });
    $n = 0; $ch = 0;
    foreach ($rows as $r) {
        $n++;
        if ((int) $r['menu_order'] !== $n) { $wpdb->update($wpdb->posts, ['menu_order' => $n], ['ID' => (int) $r['ID']]); clean_post_cache((int) $r['ID']); $ch++; }
    }
    return $ch;
}
/** Un brano solo: decennio giusto per l'anno (se è in una raccolta a decenni) e pagina in ordine di anno. */
function ir_ro_fix_one($id) {
    $g = (string) get_post_meta($id, '_ir_genere', true);
    $w = ir_ro_where($g);
    if ($w) {
        $to = ir_ro_target($w[0], get_post_meta($id, '_ir_anno', true), $g);
        if ($to !== $g) { ir_ro_move($id, $to); ir_ro_renumber($g); $g = $to; }
    }
    ir_ro_renumber($g);
}
function ir_ro_auto() { return (bool) get_option('ir_auto_riordino', false); }

/* 4.24.3: un brano salvato dalla scheda SENZA numero (anche come bozza) è "nuovo": va dopo l'ultimo (10 brani → l'undicesimo) e il riordino per anno non lo sposta */
add_action('save_post_ir_brano', function ($post_id) {
    if (!isset($_POST['ir_nonce']) || wp_is_post_revision($post_id) || (defined('DOING_AUTOSAVE') && DOING_AUTOSAVE)) return;
    $n = (int) ($_POST['ir_numero'] ?? 0);
    if ($n > 0) { // numero scelto a mano: vale quello. Se invece è lo stesso numero già assegnato al brano nuovo (la scheda lo ripropone), resta "nuovo"
        $old = $GLOBALS['ir_old_mo'][$post_id] ?? -1;
        if (!(get_post_meta($post_id, '_ir_nuovo', true) && $n === (int) $old)) delete_post_meta($post_id, '_ir_nuovo');
        return;
    }
    if (get_post_status($post_id) === 'auto-draft') return;
    update_post_meta($post_id, '_ir_nuovo', 1);
}, 12);

/* da ora in poi, a ogni salvataggio (se acceso) */
add_action('save_post_ir_brano', function ($post_id) {
    if (!isset($_POST['ir_nonce']) || !wp_verify_nonce($_POST['ir_nonce'], 'ir_save_brano') || wp_is_post_revision($post_id) || (defined('DOING_AUTOSAVE') && DOING_AUTOSAVE)) return;
    if (ir_ro_auto() && get_post_status($post_id) !== 'auto-draft') ir_ro_fix_one($post_id);
}, 15);
/* se Andrea cambia pagina a mano nella scheda, il genere vale come "controllato" */
add_action('save_post_ir_brano', function ($post_id) {
    if (!isset($_POST['ir_nonce'], $_POST['ir_genere']) || !wp_verify_nonce($_POST['ir_nonce'], 'ir_save_brano') || !current_user_can('edit_post', $post_id)) return;
    $prev = (string) get_post_meta($post_id, '_ir_genere', true);
    $new = sanitize_key(wp_unslash($_POST['ir_genere']));
    $pw = ir_ro_where($prev); $nw = ir_ro_where($new);
    if ($prev !== '' && $new !== '' && (!$pw || !$nw || $pw[0] !== $nw[0])) update_post_meta($post_id, '_ir_gen_ok', 'andrea');
}, 5);

/* ================= menu ================= */
add_action('admin_menu', function () {
    add_submenu_page('infinite-rhythms', 'Riordina i brani', '🧹 Riordina i brani', 'edit_posts', 'ir-riordina', 'ir_ro_page');
}, 12);
add_action('admin_menu', function () { // subito dopo "Aggiorna schede con l'IA"
    global $submenu;
    if (empty($submenu['infinite-rhythms'])) return;
    $items = $submenu['infinite-rhythms']; $mine = null;
    foreach ($items as $i => $it) if ($it[2] === 'ir-riordina') { $mine = $it; unset($items[$i]); }
    if (!$mine) return;
    $out = [];
    foreach ($items as $it) { $out[] = $it; if ($it[2] === 'ir-ai-bulk' && $mine) { $out[] = $mine; $mine = null; } }
    if ($mine) $out[] = $mine;
    $submenu['infinite-rhythms'] = $out;
}, 1001);
add_action('admin_enqueue_scripts', function ($hook) {
    if (strpos((string) $hook, 'ir-riordina') === false) return;
    $s = ir_settings();
    wp_enqueue_script('ir-ai', IR_URL . 'assets/ir-ai.js', [], IR_VER, false);
    wp_add_inline_script('ir-ai', 'window.IRAI_CFG=' . wp_json_encode(['gkey' => (string) $s['gemini_key'], 'dtoken' => (string) $s['discogs_token'], 'duse' => !empty($s['ai_discogs'])]) . ';', 'before');
});

/* ================= la pagina ================= */
function ir_ro_page() {
    $s = ir_settings(); $gk = (string) $s['gemini_key']; $dt = (string) $s['discogs_token'];
    $hubs = ir_ro_hubs(); $pages = ir_pages(); $gen = ir_genres();
    $hubInfo = [];
    foreach ($hubs as $hk => $d) { $hubInfo[$hk] = ['nome' => $pages[$hk]['nome'], 'decs' => []]; foreach ($d as $dec => $k) $hubInfo[$hk]['decs'][(string) $dec] = $k; }
    $labels = []; foreach ($gen as $k => $g) $labels[$k] = $g['label'];
    $ok = 0; $tot = 0; foreach (ir_ro_rows() as $r) { if (!ir_ro_where((string) $r['genere'])) continue; $tot++; if ($r['gen_ok']) $ok++; }
    ?>
    <div class="wrap ir-ro">
      <style>
        .ir-ro{max-width:960px}
        .ir-ro h1{font-weight:800}
        .ir-ro-card{background:#14111c;color:#e9e6f0;border-radius:10px;padding:16px 18px;margin:14px 0;border-left:5px solid #00e5ff}
        .ir-ro-card.c2{border-color:#ff2a8a}.ir-ro-card.c3{border-color:#ffd600}.ir-ro-card.c0{border-color:#16ff5c}
        .ir-ro-card h2{color:#ff7ad9;margin:0 0 8px;font-size:17px}
        .ir-ro-card p{margin:6px 0;color:#cfc9dc}
        .ir-ro-card a{color:#00e5ff}
        .ir-ro-card label{display:block;margin:8px 0;font-size:14px;color:#fff}
        .ir-ro-go{display:flex;gap:10px;flex-wrap:wrap;margin-top:12px}
        .ir-ro-go .button{min-height:46px;font-size:15px;padding:0 20px;border-radius:8px}
        .ir-ro-go .button-primary{background:#ff2a8a;border-color:#ff2a8a}
        .ir-ro-now{font-weight:700;color:#fff;min-height:20px;margin-top:10px}
        .ir-ro-bar{height:12px;background:#221c30;border-radius:6px;overflow:hidden;margin:10px 0 4px}
        .ir-ro-bar i{display:block;height:100%;width:0;background:linear-gradient(90deg,#ff2a8a,#00e5ff);transition:width .4s}
        .ir-ro-list{list-style:none;margin:10px 0 0;padding:0;max-height:65vh;overflow:auto}
        .ir-ro-list li{background:#1d1928;border-radius:8px;padding:10px 12px;margin:0 0 8px;border-left:4px solid #555;color:#ddd;font-size:13px}
        .ir-ro-list li.hi{border-color:#16ff5c}.ir-ro-list li.mid{border-color:#ffb300}.ir-ro-list li.lo{border-color:#ff3b3b}
        .ir-ro-list li label{display:flex;gap:10px;align-items:flex-start;margin:0;color:#ddd;font-size:13px}
        .ir-ro-list input[type=checkbox]{margin-top:3px;transform:scale(1.3)}
        .ir-ro-list strong{color:#fff;font-size:14px}
        .ir-ro-list small{display:block;color:#9a94a8;margin-top:3px}
        .ir-ro-list .mv{color:#00e5ff;font-weight:700}
        .ir-ro-list .yr{color:#ffd600;font-weight:700}
        .ir-ro-list .keep{color:#16ff5c}.ir-ro-list .drop{color:#ff7a7a}
        .ir-ro-warn{background:#3a2a00;color:#ffd77a;border-radius:8px;padding:10px 12px;margin:10px 0}
        .ir-ro-sel{display:flex;gap:14px;flex-wrap:wrap;font-size:13px;margin-top:8px}
        .ir-ro-sel a{cursor:pointer}
      </style>
      <h1>🧹 Riordina i brani</h1>

      <div class="ir-ro-card c0">
        <h2>Come funziona</h2>
        <p>Tre passaggi, da fare <strong>in quest’ordine</strong>. Tu scegli solo il <strong>genere</strong>: il decennio lo decide l’anno. Prima di cambiare qualcosa ti viene sempre mostrato l’elenco: tu spunti e premi “Applica”.</p>
        <p>🛟 <strong>Prima di iniziare fai un backup</strong> con UpdraftPlus. I doppioni non vengono cancellati del tutto: vanno nel <strong>cestino</strong> dei brani e si possono recuperare per 30 giorni.</p>
        <p>📅 <strong>Anno giusto</strong> = l’anno della <strong>prima uscita in assoluto</strong>, in qualunque paese del mondo (non ristampe, non compilation, non l’uscita italiana arrivata dopo).</p>
      </div>

      <!-- 1. DOPPIONI -->
      <div class="ir-ro-card">
        <h2>1 · Doppioni</h2>
        <p>Per ogni doppione tengo la copia migliore (scheda fatta con l’IA, video, anno, testo più lungo) e le passo quello che le manca; l’altra va nel cestino.</p>
        <p>✔ già spuntati: <strong>stesso video YouTube</strong> o stessa canzone e stessa versione. ☐ da decidere tu: <strong>stessa canzone ma versione diversa</strong> (es. Club Mix e Radio Edit), che potresti aver messo apposta.</p>
        <div class="ir-ro-go"><button type="button" class="button" id="irDupScan">🔍 Cerca i doppioni</button><button type="button" class="button button-primary" id="irDupGo" hidden>✔ Unisci i selezionati</button></div>
        <div class="ir-ro-now" id="irDupNow"></div>
        <ul class="ir-ro-list" id="irDupList"></ul>
      </div>

      <!-- 2. GENERE E ANNO -->
      <div class="ir-ro-card c2">
        <h2>2 · Genere e anno giusti (con l’IA)</h2>
        <p>Per ogni brano il sito guarda su <strong>Discogs</strong> l’anno della prima uscita e lo “stile” del disco (Deep House, Eurodance, Italo-Disco…), poi Gemini decide la raccolta con queste regole:</p>
        <p>🏠 <strong>House</strong>: house di Chicago e New York, garage, deep, acid, hip-house · 💃 <strong>Dance</strong>: Italo Disco, Eurodance, Hi-NRG, dance da classifica (anche l’Eurodance italiana, es. Gigi D’Agostino, Corona) · 🇮🇹 <strong>Italiana</strong>: artisti italiani che cantano in italiano · 🎸 <strong>Rock</strong>: rock straniero, anche soft rock e pop-rock con chitarre · ⭐ <strong>Hit</strong>: tutte le altre canzoni straniere di successo (pop, disco da classifica, jazz-pop, soul, ballate). Le sigle dei <strong>Cartoni</strong> non vengono toccate.</p>
        <p>Vedi solo i brani da <strong>cambiare</strong>: verde = sicuro (già spuntato), giallo = probabile, rosso = dubbio. Quelli già al posto giusto vengono segnati come <strong>controllati 🔒</strong> e la prossima volta non vengono riproposti.</p>
        <p>Brani già controllati: <strong id="irGenOkN"><?php echo (int) $ok; ?></strong> su <?php echo (int) $tot; ?>.</p>
        <?php if (!$gk): ?><div class="ir-ro-warn">⚠ Manca la chiave Gemini: <a href="<?php echo esc_url(admin_url('admin.php?page=ir-impostazioni#racconti')); ?>">inseriscila nelle Impostazioni</a>.</div><?php endif; ?>
        <?php if (!$dt): ?><div class="ir-ro-warn">💿 Senza il codice di Discogs l’IA decide solo con quello che sa: funziona, ma è meno precisa. <a href="<?php echo esc_url(admin_url('admin.php?page=ir-impostazioni#racconti')); ?>">Aggiungi il codice gratuito</a>.</div><?php endif; ?>
        <label>Quale raccolta controllare<br><select id="irGenHub" style="min-height:40px;font-size:15px"><option value="">Tutte</option><?php foreach ($hubInfo as $hk => $h) printf('<option value="%s">%s</option>', esc_attr($hk), esc_html(ir_genre_path($hk))); ?></select></label>
        <label><input type="checkbox" id="irGenAll"> Ricontrolla anche i brani già controllati 🔒</label>
        <div class="ir-ro-go">
          <button type="button" class="button" id="irGenStart" <?php disabled(!$gk); ?>>▶ Avvia il controllo</button>
          <button type="button" class="button" id="irGenPause" disabled>⏸ Pausa</button>
          <button type="button" class="button button-primary" id="irGenGo" hidden>✔ Applica i selezionati</button>
        </div>
        <div class="ir-ro-bar"><i id="irGenBar"></i></div>
        <div class="ir-ro-now" id="irGenNow"></div>
        <div class="ir-ro-sel" id="irGenSel" hidden><a data-sel="all">Seleziona tutti</a><a data-sel="hi">Solo i sicuri</a><a data-sel="none">Nessuno</a></div>
        <ul class="ir-ro-list" id="irGenList"></ul>
      </div>

      <!-- 3. DECENNIO E ORDINE -->
      <div class="ir-ro-card c3">
        <h2>3 · Ordine per anno (automatico)</h2>
        <p>Il decennio di ogni brano lo decide il suo <strong>anno</strong>: 1980–1989 → cassetta ’80, 1990–1999 → ’90, dal 2000 → 2000; prima del 1970 → ’60 (dove c’è la cassetta ’60, come Rock e Italiana). I brani <strong>senza anno</strong> si vedono solo in “Tutti i brani”: completali per farli comparire nel loro decennio.</p>
        <p><strong>Hit e Rock restano sempre in ordine sparso</strong> (come hai deciso): l’ordine per anno vale solo per le altre pagine.</p>
        <label><input type="checkbox" id="irDecOrder" checked> Dentro ogni pagina metti i brani <strong>in ordine di anno</strong> (dal più vecchio; senza anno in fondo)</label>
        <label><input type="checkbox" id="irDecAuto" <?php checked(ir_ro_auto() || !get_option('ir_auto_riordino_set')); ?>> <strong>Da ora in poi fallo da solo</strong> ogni volta che salvo un brano (posto in ordine di anno)</label>
        <div class="ir-ro-go"><button type="button" class="button" id="irDecScan">🔍 Vedi cosa cambia</button><button type="button" class="button button-primary" id="irDecGo" hidden>✔ Applica</button></div>
        <div class="ir-ro-now" id="irDecNow"></div>
        <ul class="ir-ro-list" id="irDecList"></ul>
      </div>
    </div>
    <script>
    (function(){
      var AJ=<?php echo wp_json_encode(admin_url('admin-ajax.php')); ?>, NONCE=<?php echo wp_json_encode(wp_create_nonce('ir_riordina')); ?>;
      var HUBS=<?php echo wp_json_encode($hubInfo); ?>, LBL=<?php echo wp_json_encode($labels); ?>, EDIT=<?php echo wp_json_encode(admin_url('post.php?action=edit&post=')); ?>;
      var $=function(i){return document.getElementById(i)}, E=function(s){return IRAI.esc(s)};
      function post(data){var f=new FormData();f.append('_wpnonce',NONCE);Object.keys(data).forEach(function(k){f.append(k,data[k])});return fetch(AJ,{method:'POST',body:f,credentials:'same-origin'}).then(function(r){return r.json()})}
      function wait(ms){return new Promise(function(ok){setTimeout(ok,ms)})}
      function lbl(k){return LBL[k]||k||'—'}
      function link(id,t){return '<a href="'+EDIT+id+'" target="_blank">'+E(t)+'</a>'}
      function busy(on){ window.irRoBusy=on; }
      window.addEventListener('beforeunload',function(e){ if(window.irRoBusy){ e.preventDefault(); e.returnValue=''; } });
      var wake=null; function keepOn(on){ try{ if(on&&navigator.wakeLock&&!wake) navigator.wakeLock.request('screen').then(function(w){wake=w;w.addEventListener('release',function(){wake=null})}).catch(function(){}); if(!on&&wake){wake.release();wake=null} }catch(e){} }

      /* ---------- 1. doppioni ---------- */
      $('irDupScan').onclick=function(){
        $('irDupNow').textContent='Cerco…'; $('irDupList').innerHTML=''; $('irDupGo').hidden=true;
        post({action:'ir_ro_dup_plan'}).then(function(r){
          var g=(r&&r.success)?r.data:[];
          if(!g.length){ $('irDupNow').textContent='✔ Nessun doppione.'; return; }
          $('irDupNow').textContent=g.length+' gruppi di doppioni trovati.';
          $('irDupList').innerHTML=g.map(function(x,i){
            return '<li class="'+(x.auto?'hi':'mid')+'"><label><input type="checkbox" data-i="'+i+'"'+(x.auto?' checked':'')+'><span><strong>'+E(x.t)+'</strong> · '+E(x.a)+'<small>'+E(x.why)+'</small>'
              +'<small class="keep">✔ tengo: '+link(x.keep.id,lbl(x.keep.g)+' · n° '+x.keep.n)+' — '+E(x.keep.info)+'</small>'
              +x.drop.map(function(d){return '<small class="drop">🗑 nel cestino: '+link(d.id,lbl(d.g)+' · n° '+d.n)+' — '+E(d.info)+'</small>'}).join('')+'</span></label></li>';
          }).join('');
          $('irDupGo').hidden=false; $('irDupGo').onclick=function(){
            var sel=[].slice.call($('irDupList').querySelectorAll('input:checked')).map(function(c){var x=g[+c.dataset.i];return {keep:x.keep.id,drop:x.drop.map(function(d){return d.id})}});
            if(!sel.length){ alert('Non hai selezionato nessun doppione.'); return; }
            if(!confirm('Unisco '+sel.length+' gruppi e metto le copie in più nel cestino?')) return;
            $('irDupNow').textContent='Unisco…'; $('irDupGo').hidden=true;
            post({action:'ir_ro_dup_apply',groups:JSON.stringify(sel)}).then(function(r){
              $('irDupNow').textContent=(r&&r.success)?'✔ Fatto: '+r.data.trashed+' copie nel cestino, '+r.data.merged+' dati recuperati nelle copie tenute.':'❌ Non sono riuscito a salvare: ricarica la pagina e riprova.';
              $('irDupList').innerHTML='';
            });
          };
        }).catch(function(){ $('irDupNow').textContent='❌ Errore: ricarica la pagina.'; });
      };

      /* ---------- 2. genere e anno ---------- */
      function decOf(y,decs){ y=+y||0; if(y<1900) return null; var w=y<1970?'60':(y<1980?'70':(y<1990?'80':(y<2000?'90':'2000'))); if(decs[w]) return w; var k=Object.keys(decs).sort(function(a,b){return a-b}); return (+w<+k[0])?k[0]:k[k.length-1]; }
      function target(hub,y,cur){ var h=HUBS[hub]; if(!h) return cur; var d=decOf(y,h.decs); if(d===null){ for(var dk in h.decs) if(h.decs[dk]===cur) return cur; var cd=null; Object.keys(HUBS).forEach(function(hk){ for(var k in HUBS[hk].decs) if(HUBS[hk].decs[k]===cur) cd=k; }); d=(cd&&h.decs[cd])?cd:Object.keys(h.decs).sort(function(a,b){return a-b})[0]; } return h.decs[d]; }
      var RULES={house:'House: house di Chicago e New York, garage house, deep house, acid house, hip-house, vocal house e house in genere',
        dance:'Dance: Italo Disco, Eurodance, Euro House, Hi-NRG, Euro-Disco, Italodance e dance da classifica (anche l\'Eurodance di artisti italiani che cantano in inglese, es. Gigi D\'Agostino, Corona, Alexia)',
        italiana:'Italiana: artisti italiani che cantano in italiano (pop, rock, cantautori, canzoni di Sanremo)',
        pop:'Hit: canzoni straniere di successo che non sono rock, dance da discoteca o house, qualunque sia lo stile: pop, disco da classifica (es. Bee Gees, Donna Summer), funk e soul da classifica, jazz-pop, synth-pop, ballate, R&B, pop elettronico',
        rock:'Rock: rock internazionale anche leggero, soft rock, pop-rock con chitarre, hard rock, metal, punk, grunge, britpop, alternative'};
      var Q=[], pos=0, run=false, PROPS=[], BATCH=12;
      function sect(){ return Object.keys(HUBS).map(function(k){ return '- "'+k+'" = '+(RULES[k]||HUBS[k].nome); }).join('\n'); }
      function ask(items){
        var p='Sei l\'esperto musicale del sito italiano "Infinite Rhythms". Per ogni brano decidi in quale SEZIONE del sito va e qual è l\'ANNO della sua prima uscita.\n'
          +'SEZIONI (usa solo queste chiavi):\n'+sect()+'\n'
          +'Regole: un artista italiano che canta in inglese musica dance va in "dance" (o "house" se è house); conta la musica del brano, non la nazionalità dell\'etichetta. Usa i dati di Discogs (stili del disco) quando ci sono e sono coerenti.\n'
          +'ANNO: l\'anno della PRIMA pubblicazione del brano in assoluto, in qualunque paese del mondo (non ristampe, non compilation, non l\'uscita successiva in Italia). Se non sei sicuro scrivi "".\n\n'
          +'BRANI:\n'+items.map(function(b){ return JSON.stringify({id:b.id,titolo:b.t,versione:b.v||undefined,artista:b.a,sezione_attuale:b.hub,anno_salvato:b.y||'',discogs:b.dc?{prima_uscita:b.dc.year,generi:b.dc.genres,stili:b.dc.styles,paesi:b.dc.countries}:'non trovato'}); }).join('\n')
          +'\n\nRispondi SOLO con JSON: {"brani":[{"id":numero,"sezione":"chiave","sicurezza":"alta"|"media"|"bassa","anno":"AAAA" o "","motivo":"max 15 parole in italiano"}]}';
        return IRAI.gAsk(p).then(function(o){ return (o&&o.brani)||[]; });
      }
      function render(){
        var L=$('irGenList'); L.innerHTML=PROPS.map(function(x,i){
          var cls=x.conf==='alta'?'hi':(x.conf==='media'?'mid':'lo');
          var mv=x.to!==x.g?'<span class="mv">'+E(lbl(x.g))+' → '+E(lbl(x.to))+'</span>':'<span>resta in '+E(lbl(x.g))+'</span>';
          var yr=x.ny?' · <span class="yr">anno '+(x.y?E(x.y)+' → ':'')+E(x.ny)+'</span>':'';
          return '<li class="'+cls+'"><label><input type="checkbox" data-i="'+i+'"'+(x.on?' checked':'')+'><span><strong>'+link(x.id,x.t)+'</strong> · '+E(x.a)+'<small>'+mv+yr+'</small><small>'+E(x.why||'')+(x.dc?' · Discogs: '+E([x.dc.year].concat(x.dc.styles.slice(0,3)).filter(Boolean).join(', ')):'')+(x.yWarn?' · ⚠ '+E(x.yWarn):'')+'</small></span></label></li>';
        }).join('');
        $('irGenGo').hidden=!PROPS.length; $('irGenSel').hidden=!PROPS.length;
        try{ localStorage.setItem('ir-ro-props',JSON.stringify(PROPS)); }catch(e){}
      }
      $('irGenSel').onclick=function(e){ var m=e.target.dataset.sel; if(!m) return; [].forEach.call($('irGenList').querySelectorAll('input'),function(c){ var x=PROPS[+c.dataset.i]; c.checked=m==='all'||(m==='hi'&&x.conf==='alta'); }); };
      $('irGenList').onchange=function(e){ if(e.target.dataset.i!==undefined){ PROPS[+e.target.dataset.i].on=e.target.checked; try{localStorage.setItem('ir-ro-props',JSON.stringify(PROPS))}catch(x){} } };
      try{ PROPS=JSON.parse(localStorage.getItem('ir-ro-props')||'[]')||[]; if(PROPS.length){ render(); $('irGenNow').textContent='Proposte rimaste dall’ultima volta: '+PROPS.length+'. Puoi applicarle o avviare un nuovo controllo.'; } }catch(e){ PROPS=[]; }
      function setBtns(){ $('irGenStart').disabled=run; $('irGenPause').disabled=!run; $('irGenStart').textContent=(pos&&pos<Q.length)?'▶ Riprendi':'▶ Avvia il controllo'; }
      function bar(){ $('irGenBar').style.width=(Q.length?Math.round(pos/Q.length*100):0)+'%'; }
      function lookAll(items){ // Discogs uno alla volta, con calma (massimo ~50 richieste al minuto)
        var i=0; function one(){ if(i>=items.length) return Promise.resolve(items); var b=items[i];
          $('irGenNow').textContent='['+(pos+i+1)+'/'+Q.length+'] Discogs: “'+b.t+'”…';
          return IRAI.dfacts(b.a,b.t).then(function(d){ b.dc=d; i++; return wait(2100).then(one); },function(e){ if(e&&e.busy) return wait(30000).then(one); b.dc=null; i++; return wait(2100).then(one); }); }
        return one();
      }
      function step(retry){
        if(!run){ $('irGenNow').textContent='⏸ In pausa ('+pos+' di '+Q.length+').'; setBtns(); keepOn(false); busy(false); return; }
        if(pos>=Q.length){ run=false; setBtns(); keepOn(false); busy(false); bar(); $('irGenNow').textContent='✔ Controllo finito. '+(PROPS.length?'Ci sono '+PROPS.length+' brani da sistemare: controlla l’elenco e premi “Applica i selezionati”.':'Tutti i brani sono al posto giusto.'); return; }
        var items=Q.slice(pos,pos+BATCH);
        lookAll(items).then(function(){
          $('irGenNow').textContent='['+Math.min(pos+BATCH,Q.length)+'/'+Q.length+'] L’IA sta decidendo…';
          return ask(items);
        }).then(function(ans){
          var byId={}; ans.forEach(function(a){ byId[+a.id]=a; }); var okIds=[];
          items.forEach(function(b){
            var a=byId[b.id]; if(!a) return;
            var hub=HUBS[a.sezione]?a.sezione:b.hub, conf=/alta|media|bassa/.test(a.sicurezza)?a.sicurezza:'bassa';
            var ay=String(a.anno||'').match(/\d{4}/); ay=ay?ay[0]:''; var dy=b.dc&&b.dc.year?b.dc.year:'';
            var ny='', yWarn='';
            if(ay&&dy&&ay!==dy) yWarn='l’IA dice '+ay+', Discogs dice '+dy;
            var best=ay||dy; if(ay&&dy&&ay!==dy) best=''; // 4.26.230: se IA e Discogs non sono d'accordo l'anno non si cambia (resta l'avviso)
            if(best&&best!==String(b.y||'')) ny=best;
            var to=target(hub,ny||b.y,b.g);
            if(hub===b.hub&&!ny){ if(conf!=='bassa') okIds.push(b.id); return; }
            var yOk=!ny||(!b.y)||(ay&&dy&&ay===dy);
            PROPS=PROPS.filter(function(x){return x.id!==b.id});
            PROPS.push({id:b.id,t:b.t,a:b.a,g:b.g,hub:hub,to:to,y:b.y,ny:ny,yWarn:yWarn,conf:hub!==b.hub?conf:(yOk?'alta':'media'),why:a.motivo,dc:b.dc,on:(hub===b.hub||conf==='alta')&&yOk});
          });
          render();
          var p=okIds.length?post({action:'ir_ro_gen_ok',ids:okIds.join(',')}).then(function(r){ if(r&&r.success) $('irGenOkN').textContent=r.data.n; }):Promise.resolve();
          return p.then(function(){ pos+=items.length; bar(); return wait(2500).then(function(){ step(); }); });
        }).catch(function(e){
          var m=(e&&e.message)||'errore';
          if(e&&e.quota){
            if(!retry){ $('irGenNow').textContent='Limite di Gemini per questo minuto: aspetto 70 secondi e riprovo…'; return wait(70000).then(function(){ step(true); }); }
            run=false; setBtns(); keepOn(false); busy(false); $('irGenNow').textContent='⛔ Gemini ha raggiunto il limite gratuito di oggi. Applica intanto le proposte; domani riprendi (ripartirà dai brani non controllati).'; return;
          }
          if(e&&e.net&&!retry) return wait(5000).then(function(){ step(true); });
          run=false; setBtns(); keepOn(false); busy(false); $('irGenNow').textContent='⛔ '+m;
        });
      }
      $('irGenStart').onclick=function(){
        if(pos&&pos<Q.length){ run=true; setBtns(); keepOn(true); busy(true); step(); return; }
        $('irGenNow').textContent='Preparo l’elenco…'; $('irGenStart').disabled=true;
        post({action:'ir_ro_gen_list',hub:$('irGenHub').value,all:$('irGenAll').checked?1:0}).then(function(r){
          Q=(r&&r.success)?r.data:[]; pos=0; bar();
          if(!Q.length){ $('irGenNow').textContent='✔ Nessun brano da controllare (sono tutti già controllati 🔒).'; $('irGenStart').disabled=false; return; }
          if(!confirm('Controllo '+Q.length+' brani (circa '+Math.max(1,Math.round(Q.length*3/60))+' minuti). Inizio?')){ $('irGenNow').textContent=''; $('irGenStart').disabled=false; return; }
          run=true; setBtns(); keepOn(true); busy(true); step();
        }).catch(function(){ $('irGenNow').textContent='Non riesco a leggere l’elenco: ricarica la pagina.'; $('irGenStart').disabled=false; });
      };
      $('irGenPause').onclick=function(){ run=false; $('irGenPause').disabled=true; $('irGenNow').textContent='Metto in pausa dopo il gruppo in corso…'; };
      $('irGenGo').onclick=function(){
        var sel=PROPS.filter(function(x){return x.on});
        if(!sel.length){ alert('Non hai selezionato nessun brano.'); return; }
        if(!confirm('Applico '+sel.length+' modifiche? I brani non spuntati restano dove sono e vengono segnati come controllati 🔒.')) return;
        $('irGenNow').textContent='Salvo…';
        post({action:'ir_ro_gen_apply',items:JSON.stringify(sel.map(function(x){return {id:x.id,hub:x.hub,anno:x.ny}})),keep:PROPS.filter(function(x){return !x.on}).map(function(x){return x.id}).join(',')}).then(function(r){
          if(!r||!r.success){ $('irGenNow').textContent='❌ Non sono riuscito a salvare: riprova.'; return; }
          $('irGenNow').textContent='✔ Fatto: '+r.data.moved+' brani spostati, '+r.data.years+' anni corretti. Ora puoi fare il passaggio 3.';
          $('irGenOkN').textContent=r.data.n; PROPS=[]; render();
        });
      };

      /* ---------- 3. decennio e ordine ---------- */
      var DEC=[];
      $('irDecScan').onclick=function(){
        $('irDecNow').textContent='Controllo…'; $('irDecList').innerHTML='';
        post({action:'ir_ro_dec_plan'}).then(function(r){
          var d=(r&&r.success)?r.data:{moves:[],noyear:0}; DEC=d.moves;
          $('irDecNow').innerHTML=(DEC.length?DEC.length+' brani da spostare.':'✔ Ogni brano è già nella cassetta del suo decennio (lo decide l’anno). Premi “Applica” per mettere le pagine in ordine di anno.')
            +(d.noyear?' <br>⚠ '+d.noyear+' brani senza anno restano dove sono: <a href="'+d.noyurl+'" target="_blank">completali</a> (o usa il passaggio 2).':'');
          $('irDecList').innerHTML=DEC.map(function(x){ return '<li class="hi"><strong>'+link(x.id,x.t)+'</strong> · '+E(x.a)+' ('+E(x.y)+')<small class="mv">'+E(lbl(x.from))+' → '+E(lbl(x.to))+'</small></li>'; }).join('');
          $('irDecGo').hidden=false;
        });
      };
      $('irDecGo').onclick=function(){
        var o=$('irDecOrder').checked;
        if(!confirm((DEC.length?'Sposto '+DEC.length+' brani nel decennio giusto':'Nessun brano da spostare')+(o?' e metto le pagine in ordine di anno':'')+'. Procedo?')) return;
        $('irDecNow').textContent='Salvo…'; $('irDecGo').hidden=true;
        post({action:'ir_ro_dec_apply',order:o?1:0,auto:$('irDecAuto').checked?1:0}).then(function(r){
          $('irDecNow').textContent=(r&&r.success)?'✔ Fatto: '+r.data.moved+' brani spostati'+(o?', '+r.data.pages+' pagine messe in ordine di anno':'')+'.'+(r.data.auto?' Da ora in poi lo faccio da solo a ogni salvataggio.':''):'❌ Non sono riuscito a salvare: riprova.';
          $('irDecList').innerHTML='';
        });
      };
    })();
    </script>
    <?php
}

/* ================= ajax ================= */
function ir_ro_check() {
    if (!current_user_can('edit_others_posts') || !check_ajax_referer('ir_riordina', '_wpnonce', false)) wp_send_json_error();
}

/* --- doppioni: gruppi (stesso video o stessa canzone) e copia da tenere --- */
function ir_ro_dup_groups() {
    $rows = ir_ro_rows(); $by = [];
    foreach ($rows as $r) $by[(int) $r['ID']] = $r;
    $parent = [];
    $find = function ($x) use (&$parent, &$find) { if (!isset($parent[$x])) $parent[$x] = $x; return $parent[$x] === $x ? $x : ($parent[$x] = $find($parent[$x])); };
    $union = function ($a, $b) use (&$parent, $find) { $parent[$find($a)] = $find($b); };
    $yt = []; $song = [];
    foreach ($rows as $r) {
        $id = (int) $r['ID'];
        if ($r['youtube']) $yt[$r['youtube']][] = $id;
        $t = ir_norm($r['post_title']);
        if ($t !== '') $song[$t . '|' . ir_norm($r['artista'], true)][] = $id;
    }
    foreach ([$yt, $song] as $set) foreach ($set as $ids) for ($i = 1; $i < count($ids); $i++) $union($ids[0], $ids[$i]);
    $grp = [];
    foreach ([$yt, $song] as $set) foreach ($set as $ids) if (count($ids) > 1) foreach ($ids as $id) $grp[$find($id)][$id] = 1;
    $score = function ($id) use ($by) {
        $r = $by[$id]; $c = (string) get_post_meta($id, '_ir_curiosita', true);
        return ($r['ai'] ? 1000 : 0) + ($r['youtube'] ? 300 : 0) + ($r['anno'] ? 100 : 0) + ($r['gen_ok'] ? 80 : 0) + ($r['post_status'] === 'publish' ? 50 : 0) + min(40, (int) (strlen(wp_strip_all_tags($c)) / 50));
    };
    $info = function ($id) use ($by) {
        $r = $by[$id]; $c = trim(wp_strip_all_tags((string) get_post_meta($id, '_ir_curiosita', true)));
        $bits = [$r['ai'] ? '✨ scheda IA' : ($c !== '' ? 'scheda vecchia maniera' : 'senza curiosità'), $r['youtube'] ? 'video' : 'senza video', $r['anno'] ? 'anno ' . $r['anno'] : 'senza anno'];
        if ($r['versione']) $bits[] = $r['versione'];
        return implode(' · ', $bits);
    };
    $out = [];
    foreach ($grp as $ids) {
        $ids = array_keys($ids);
        if (count($ids) < 2) continue;
        usort($ids, function ($a, $b) use ($score) { return ($score($b) - $score($a)) ?: ($a - $b); });
        $keep = $ids[0];
        $sameYt = count(array_unique(array_filter(array_map(function ($i) use ($by) { return $by[$i]['youtube']; }, $ids)))) === 1 && $by[$keep]['youtube'];
        $vers = array_unique(array_map(function ($i) use ($by) { return ir_norm($by[$i]['versione']); }, $ids));
        $auto = $sameYt || count($vers) === 1;
        $out[] = ['t' => html_entity_decode($by[$keep]['post_title'], ENT_QUOTES, 'UTF-8'), 'a' => (string) $by[$keep]['artista'], 'auto' => $auto,
            'why' => $sameYt ? 'Stesso video YouTube' : ($auto ? 'Stessa canzone, stessa versione' : 'Stessa canzone ma versione diversa: decidi tu'),
            'keep' => ['id' => $keep, 'g' => (string) $by[$keep]['genere'], 'n' => (int) $by[$keep]['menu_order'], 'info' => $info($keep)],
            'drop' => array_map(function ($i) use ($by, $info) { return ['id' => $i, 'g' => (string) $by[$i]['genere'], 'n' => (int) $by[$i]['menu_order'], 'info' => $info($i)]; }, array_slice($ids, 1))];
    }
    return $out;
}
add_action('wp_ajax_ir_ro_dup_plan', function () { ir_ro_check(); wp_send_json_success(ir_ro_dup_groups()); });
add_action('wp_ajax_ir_ro_dup_apply', function () {
    ir_ro_check();
    $req = json_decode(wp_unslash($_POST['groups'] ?? ''), true);
    if (!is_array($req)) wp_send_json_error();
    // accetto solo gruppi che il server riconosce come doppioni veri
    $valid = [];
    foreach (ir_ro_dup_groups() as $g) { $all = array_merge([$g['keep']['id']], array_column($g['drop'], 'id')); foreach ($all as $i) $valid[$i] = $all; }
    $metas = ['_ir_youtube', '_ir_anno', '_ir_versione', '_ir_artista', '_ir_curiosita', '_ir_emozione', '_ir_oggi', '_ir_scelta', '_ir_gen_ok'];
    $trashed = 0; $merged = 0; $pages = [];
    foreach ($req as $g) {
        $keep = (int) ($g['keep'] ?? 0);
        if (!$keep || !isset($valid[$keep])) continue;
        foreach ((array) ($g['drop'] ?? []) as $d) {
            $d = (int) $d;
            if ($d === $keep || !in_array($d, $valid[$keep], true) || get_post_type($d) !== 'ir_brano') continue;
            foreach ($metas as $k) {
                $kv = get_post_meta($keep, $k, true); $dv = get_post_meta($d, $k, true);
                $empty = is_string($kv) ? trim(wp_strip_all_tags($kv)) === '' : empty($kv);
                if ($empty && !empty($dv)) { update_post_meta($keep, $k, $dv); $merged++; }
            }
            if (!get_post_meta($keep, '_ir_ai', true) && get_post_meta($d, '_ir_ai', true) && !trim(wp_strip_all_tags((string) get_post_meta($keep, '_ir_curiosita', true)))) update_post_meta($keep, '_ir_ai', get_post_meta($d, '_ir_ai', true));
            $pages[(string) get_post_meta($d, '_ir_genere', true)] = 1;
            if (wp_trash_post($d)) $trashed++;
        }
        clean_post_cache($keep);
    }
    if (ir_ro_auto()) foreach (array_keys($pages) as $p) ir_ro_renumber($p);
    ir_flush_cache();
    wp_send_json_success(['trashed' => $trashed, 'merged' => $merged]);
});

/* --- genere e anno --- */
function ir_ro_ok_count() {
    $n = 0; foreach (ir_ro_rows() as $r) if ($r['gen_ok'] && ir_ro_where((string) $r['genere'])) $n++;
    return $n;
}
add_action('wp_ajax_ir_ro_gen_list', function () {
    ir_ro_check();
    $hub = sanitize_key($_POST['hub'] ?? ''); $all = !empty($_POST['all']);
    $out = [];
    foreach (ir_ro_rows() as $r) {
        $w = ir_ro_where((string) $r['genere']);
        if (!$w || ($hub && $w[0] !== $hub)) continue;
        if (!$all && $r['gen_ok']) continue;
        $t = trim(html_entity_decode((string) $r['post_title'], ENT_QUOTES, 'UTF-8')); $a = trim((string) $r['artista']);
        if ($t === '' || $a === '') continue;
        $out[] = ['id' => (int) $r['ID'], 't' => $t, 'a' => $a, 'v' => (string) $r['versione'], 'y' => (string) $r['anno'], 'g' => (string) $r['genere'], 'hub' => $w[0]];
    }
    wp_send_json_success($out);
});
add_action('wp_ajax_ir_ro_gen_ok', function () {
    ir_ro_check();
    foreach (array_filter(array_map('intval', explode(',', (string) ($_POST['ids'] ?? '')))) as $id)
        if (get_post_type($id) === 'ir_brano' && !get_post_meta($id, '_ir_gen_ok', true)) update_post_meta($id, '_ir_gen_ok', 'ia');
    wp_send_json_success(['n' => ir_ro_ok_count()]);
});
add_action('wp_ajax_ir_ro_gen_apply', function () {
    ir_ro_check();
    $items = json_decode(wp_unslash($_POST['items'] ?? ''), true);
    if (!is_array($items)) wp_send_json_error();
    $hubs = ir_ro_hubs(); $moved = 0; $years = 0; $touched = [];
    foreach ($items as $it) {
        $id = (int) ($it['id'] ?? 0);
        if (!$id || get_post_type($id) !== 'ir_brano') continue;
        $g = (string) get_post_meta($id, '_ir_genere', true); $w = ir_ro_where($g);
        if (!$w) continue; // Cartoni e pagine senza decenni: non si toccano
        $y = (int) ($it['anno'] ?? 0);
        if ($y >= 1900 && $y <= 2100 && (string) $y !== (string) get_post_meta($id, '_ir_anno', true)) { update_post_meta($id, '_ir_anno', (string) $y); $years++; }
        $hub = sanitize_key($it['hub'] ?? ''); if (!isset($hubs[$hub])) $hub = $w[0];
        $to = ir_ro_target($hub, get_post_meta($id, '_ir_anno', true), $g);
        if ($to !== $g) { ir_ro_move($id, $to); $moved++; $touched[$g] = 1; $touched[$to] = 1; }
        update_post_meta($id, '_ir_gen_ok', 'andrea');
    }
    foreach (array_filter(array_map('intval', explode(',', (string) ($_POST['keep'] ?? '')))) as $id)
        if (get_post_type($id) === 'ir_brano') update_post_meta($id, '_ir_gen_ok', 'andrea');
    if (ir_ro_auto()) foreach (array_keys($touched) as $p) ir_ro_renumber($p);
    ir_flush_cache();
    wp_send_json_success(['moved' => $moved, 'years' => $years, 'n' => ir_ro_ok_count()]);
});

/* --- decennio e ordine --- */
function ir_ro_dec_moves() {
    $moves = []; $noy = 0;
    foreach (ir_ro_rows() as $r) {
        $g = (string) $r['genere']; $w = ir_ro_where($g);
        if (!$w) continue;
        if (!(int) $r['anno']) { $noy++; continue; }
        $to = ir_ro_target($w[0], $r['anno'], $g);
        if ($to !== $g) $moves[] = ['id' => (int) $r['ID'], 't' => html_entity_decode((string) $r['post_title'], ENT_QUOTES, 'UTF-8'), 'a' => (string) $r['artista'], 'y' => (string) $r['anno'], 'from' => $g, 'to' => $to];
    }
    return [$moves, $noy];
}
add_action('wp_ajax_ir_ro_dec_plan', function () {
    ir_ro_check();
    list($m, $n) = ir_ro_dec_moves();
    wp_send_json_success(['moves' => $m, 'noyear' => $n, 'noyurl' => admin_url('edit.php?post_type=ir_brano&ir_manca=anno')]);
});
add_action('wp_ajax_ir_ro_dec_apply', function () {
    ir_ro_check();
    list($m) = ir_ro_dec_moves();
    foreach ($m as $x) ir_ro_move($x['id'], $x['to']);
    $pages = 0;
    if (!empty($_POST['order'])) foreach (array_keys(ir_genres()) as $g) { ir_ro_renumber($g, true); $pages++; }
    $auto = !empty($_POST['auto']);
    update_option('ir_auto_riordino', $auto ? 1 : 0, false);
    update_option('ir_auto_riordino_set', 1, false);
    ir_flush_cache();
    wp_send_json_success(['moved' => count($m), 'pages' => $pages, 'auto' => $auto]);
});
