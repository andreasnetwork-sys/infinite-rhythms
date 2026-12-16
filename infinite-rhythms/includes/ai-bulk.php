<?php
/**
 * Infinite Rhythms — "✨ Aggiorna le schede con l'IA": rifà in blocco le curiosità dei brani già inseriti.
 * Il lavoro lo fa il browser (Wikipedia, Discogs e Gemini non sono raggiungibili dal server gratuito di Altervista);
 * il server riceve solo l'elenco dei brani e salva ogni scheda, conservando il testo di prima.
 */
if (!defined('ABSPATH')) exit;

/** Percorso leggibile della pagina: "Electronic › House › Anni '90". */
function ir_genre_path($k) {
    $pages = ir_pages(); if (!isset($pages[$k])) return '';
    $path = [$pages[$k]['nome']]; $par = $pages[$k]['parent'] ?? ''; $guard = 0;
    while ($par !== '' && isset($pages[$par]) && $guard++ < 4) { array_unshift($path, $pages[$par]['nome']); $par = $pages[$par]['parent']; }
    return implode(' › ', $path);
}

/* il motore dell'IA (assets/ir-ai.js) nella scheda del brano e in questa pagina */
add_action('admin_enqueue_scripts', function ($hook) {
    $sc = function_exists('get_current_screen') ? get_current_screen() : null;
    $isBrano = $sc && $sc->post_type === 'ir_brano' && in_array($hook, ['post.php', 'post-new.php'], true);
    $isBulk = strpos((string) $hook, 'ir-ai-bulk') !== false;
    if (!$isBrano && !$isBulk) return;
    $s = ir_settings();
    wp_enqueue_script('ir-ai', IR_URL . 'assets/ir-ai.js', [], IR_VER, false);
    wp_add_inline_script('ir-ai', 'window.IRAI_CFG=' . wp_json_encode(['gkey' => (string) $s['gemini_key'], 'dtoken' => (string) $s['discogs_token'], 'duse' => !empty($s['ai_discogs'])]) . ';', 'before');
});

add_action('admin_menu', function () {
    add_submenu_page('infinite-rhythms', 'Aggiorna le schede con l’IA', '✨ Aggiorna schede con l’IA', 'edit_posts', 'ir-ai-bulk', 'ir_ai_bulk_page');
}, 12);
/* posizione nel menu: subito dopo "Aggiungi brano" */
add_action('admin_menu', function () {
    global $submenu;
    if (empty($submenu['infinite-rhythms'])) return;
    $items = $submenu['infinite-rhythms']; $mine = null;
    foreach ($items as $i => $it) if ($it[2] === 'ir-ai-bulk') { $mine = $it; unset($items[$i]); }
    if (!$mine) return;
    $out = [];
    foreach ($items as $it) { $out[] = $it; if (strpos($it[2], 'post-new.php?post_type=ir_brano') === 0) { $out[] = $mine; $mine = null; } }
    if ($mine) $out[] = $mine;
    $submenu['infinite-rhythms'] = $out;
}, 1000);

/** Quanti brani: tutti, già rifatti con l'IA, senza curiosità. */
function ir_ai_counts() {
    global $wpdb;
    $base = "FROM {$wpdb->posts} p WHERE p.post_type='ir_brano' AND p.post_status IN ('publish','draft','pending','private','future')";
    $tot = (int) $wpdb->get_var("SELECT COUNT(*) $base");
    $done = (int) $wpdb->get_var("SELECT COUNT(DISTINCT p.ID) FROM {$wpdb->posts} p JOIN {$wpdb->postmeta} m ON m.post_id=p.ID AND m.meta_key='_ir_ai' WHERE p.post_type='ir_brano' AND p.post_status IN ('publish','draft','pending','private','future')");
    return ['tot' => $tot, 'done' => $done, 'todo' => max(0, $tot - $done), 'nocur' => function_exists('ir_missing_count') ? ir_missing_count('cur') : 0];
}

function ir_ai_bulk_page() {
    $s = ir_settings(); $c = ir_ai_counts();
    $gk = (string) $s['gemini_key']; $dt = (string) $s['discogs_token'];
    $set = admin_url('admin.php?page=ir-impostazioni#racconti');
    ?>
    <div class="wrap ir-bulk">
      <style>
        .ir-bulk{max-width:900px}
        .ir-bulk h1{font-weight:800}
        .ir-bk-card{background:#14111c;color:#e9e6f0;border-radius:10px;padding:16px 18px;margin:14px 0;border-left:5px solid #ff2a8a}
        .ir-bk-card h2{color:#ff7ad9;margin:0 0 8px;font-size:16px}
        .ir-bk-card p{margin:6px 0;color:#cfc9dc}
        .ir-bk-card a{color:#00e5ff}
        .ir-bk-stats{display:flex;flex-wrap:wrap;gap:10px;margin:10px 0}
        .ir-bk-stat{background:#221c30;border-radius:8px;padding:8px 12px;min-width:120px}
        .ir-bk-stat b{display:block;font:800 24px/1.1 monospace;color:#16ff5c}
        .ir-bk-stat span{font-size:12px;color:#9a94a8}
        .ir-bk-card label{display:block;margin:8px 0;font-size:14px;color:#fff}
        .ir-bk-card select{width:100%;max-width:520px;min-height:42px;font-size:16px}
        .ir-bk-go{display:flex;gap:10px;flex-wrap:wrap;margin-top:14px}
        .ir-bk-go .button{min-height:48px;font-size:16px;padding:0 22px;border-radius:8px}
        .ir-bk-go .button-primary{background:#ff2a8a;border-color:#ff2a8a}
        .ir-bk-bar{height:14px;background:#221c30;border-radius:7px;overflow:hidden;margin:12px 0 6px}
        .ir-bk-bar i{display:block;height:100%;width:0;background:linear-gradient(90deg,#ff2a8a,#00e5ff);transition:width .4s}
        #irBkNow{font-weight:700;color:#fff;min-height:20px}
        .ir-bk-log{list-style:none;margin:10px 0 0;padding:0;max-height:60vh;overflow:auto}
        .ir-bk-log li{background:#1d1928;border-radius:8px;padding:9px 12px;margin:0 0 8px;border-left:4px solid #555;color:#ddd;font-size:13px}
        .ir-bk-log li.ok{border-color:#16ff5c}.ir-bk-log li.warn{border-color:#ffb300}.ir-bk-log li.err{border-color:#ff3b3b}
        .ir-bk-log li strong{color:#fff;font-size:14px}
        .ir-bk-log li small{display:block;color:#9a94a8;margin-top:3px}
        .ir-bk-warn{background:#3a2a00;color:#ffd77a;border-radius:8px;padding:10px 12px;margin:10px 0}
      </style>
      <h1>✨ Aggiorna le schede con l’IA</h1>

      <div class="ir-bk-card">
        <h2>Come funziona</h2>
        <p>Per ogni brano il sito cerca i fatti su <strong>Wikipedia</strong><?php echo $dt ? ' e su <strong>Discogs</strong>' : ''; ?>, poi Gemini scrive la scheda nuova (<em>Di cosa parla</em> o <em>La storia</em> + <em>Curiosità</em>) e la salva da sola. Se l’anno manca, lo scrive.</p>
        <p>🛟 <strong>Il testo di prima non si perde</strong>: in ogni scheda troverai il pulsante “↩ Rimetti il testo di prima”.</p>
        <p>📱 Tieni <strong>questa pagina aperta e lo schermo acceso</strong> (il sito prova a tenerlo acceso da solo). Puoi mettere in pausa quando vuoi: alla ripresa riparte dai brani non ancora fatti.</p>
        <p>✅ Nelle schede l’IA scrive <strong>solo dati certi</strong>: quello di cui non è sicura lo lascia fuori (meglio una scheda corta che una sbagliata). Se l’IA e Discogs danno anni diversi, vale Discogs.</p>
        <p>⏱ Ci vogliono circa 20-30 secondi a brano. Gemini gratuito ha un limite al giorno: se lo raggiunge, il lavoro si ferma e <strong>riprendi il giorno dopo</strong> dal punto in cui si è fermato.</p>
        <div class="ir-bk-stats">
          <div class="ir-bk-stat"><b id="irBkTot"><?php echo (int) $c['tot']; ?></b><span>brani in tutto</span></div>
          <div class="ir-bk-stat"><b id="irBkDone"><?php echo (int) $c['done']; ?></b><span>già fatti con l’IA</span></div>
          <div class="ir-bk-stat"><b id="irBkTodo" style="color:#ffb300"><?php echo (int) $c['todo']; ?></b><span>ancora alla vecchia maniera</span></div>
          <div class="ir-bk-stat"><b style="color:#ff3b3b"><?php echo (int) $c['nocur']; ?></b><span>senza curiosità</span></div>
        </div>
        <?php if (!$gk): ?><div class="ir-bk-warn">⚠ Manca la chiave Gemini: <a href="<?php echo esc_url($set); ?>">inseriscila nelle Impostazioni</a>.</div><?php endif; ?>
        <?php if (!$dt): ?><div class="ir-bk-warn">💿 Discogs non è attivo: funziona lo stesso, ma per dance e house conviene <a href="<?php echo esc_url(admin_url('admin.php?page=ir-impostazioni#racconti')); ?>">aggiungere il codice gratuito di Discogs</a> (etichette, 12", remixer).</div><?php endif; ?>
      </div>

      <div class="ir-bk-card">
        <h2>Quali schede rifare</h2>
        <label><input type="radio" name="irBkMode" value="old" checked> Quelle <strong>ancora alla vecchia maniera</strong> (consigliato)</label>
        <label><input type="radio" name="irBkMode" value="nocur"> Solo quelle <strong>senza curiosità</strong></label>
        <label><input type="radio" name="irBkMode" value="cliche"> Solo quelle con <strong>frasi fatte</strong> (“Bentornati”, “capolavoro”, “inno immortale”…) <small>(<?php echo function_exists('ir_cliche_ids') ? count(ir_cliche_ids()) : 0; ?>)</small></label>
        <label><input type="radio" name="irBkMode" value="all"> <strong>Tutte</strong>, anche quelle già fatte con l’IA</label>
        <label style="margin-top:12px">In quale pagina<br>
          <select id="irBkPage"><option value="">Tutte le pagine</option><?php echo ir_genre_options(''); ?></select></label>
        <label><input type="checkbox" id="irBkYear" checked> Scrivi l’anno se manca</label>
        <div class="ir-bk-go">
          <button type="button" class="button button-primary" id="irBkStart" <?php disabled(!$gk); ?>>▶ Avvia</button>
          <button type="button" class="button" id="irBkPause" disabled>⏸ Pausa</button>
        </div>
        <div class="ir-bk-bar"><i id="irBkBar"></i></div>
        <div id="irBkNow">Pronto.</div>
        <ul class="ir-bk-log" id="irBkLog"></ul>
      </div>
    </div>
    <script>
    (function(){
      var AJ=<?php echo wp_json_encode(admin_url('admin-ajax.php')); ?>, NONCE=<?php echo wp_json_encode(wp_create_nonce('ir_ai_bulk')); ?>;
      var $=function(i){return document.getElementById(i)}, run=false, queue=[], pos=0, okN=0, wake=null;
      function post(data){var f=new FormData();f.append('_wpnonce',NONCE);Object.keys(data).forEach(function(k){f.append(k,data[k])});return fetch(AJ,{method:'POST',body:f,credentials:'same-origin'}).then(function(r){return r.json()})}
      function keepOn(on){
        try{ if(on&&navigator.wakeLock&&!wake) navigator.wakeLock.request('screen').then(function(w){wake=w;w.addEventListener('release',function(){wake=null})}).catch(function(){});
             if(!on&&wake){wake.release();wake=null} }catch(e){}
      }
      document.addEventListener('visibilitychange',function(){ if(run&&document.visibilityState==='visible') keepOn(true); });
      function log(cls,html){var li=document.createElement('li');li.className=cls;li.innerHTML=html;$('irBkLog').insertBefore(li,$('irBkLog').firstChild);}
      function bar(){ $('irBkBar').style.width=(queue.length?Math.round(pos/queue.length*100):0)+'%'; }
      function wait(ms){return new Promise(function(ok){setTimeout(ok,ms)})}
      function setBtns(){ $('irBkStart').disabled=run; $('irBkPause').disabled=!run; $('irBkStart').textContent=pos&&pos<queue.length?'▶ Riprendi':'▶ Avvia'; }
      function next(retry){
        if(!run) { $('irBkNow').textContent='⏸ In pausa ('+pos+' di '+queue.length+'). Premi Riprendi per continuare.'; setBtns(); keepOn(false); return; }
        if(pos>=queue.length){ run=false; setBtns(); keepOn(false); $('irBkNow').textContent='✔ Finito: '+okN+' schede aggiornate su '+queue.length+'.'; bar(); return; }
        var b=queue[pos], t0=Date.now();
        var label='['+(pos+1)+'/'+queue.length+'] “'+b.t+'” di '+b.a;
        $('irBkNow').textContent=label+' · inizio…';
        IRAI.compile({title:b.t,artist:b.a,genre:b.gl},function(s){$('irBkNow').textContent=label+' · '+s}).then(function(r){
          return post({action:'ir_ai_save',id:b.id,html:r.html,dv:JSON.stringify(r.dv),anno:$('irBkYear').checked?r.anno:''}).then(function(res){
            if(!res||!res.success) throw new Error('il sito non ha salvato la scheda');
            okN++; var d=$('irBkDone'),td=$('irBkTodo'); if(!b.ai){ d.textContent=+d.textContent+1; td.textContent=Math.max(0,+td.textContent-1); b.ai=1; }
            var fonti=[]; if(r.src||r.op) fonti.push('Wikipedia'); if(r.dc) fonti.push('Discogs');
            var warn=r.dv.length||!fonti.length;
            log(warn?'warn':'ok','<strong>'+(warn?'⚠ ':'✔ ')+IRAI.esc(b.t)+'</strong> · '+IRAI.esc(b.a)+' <a href="'+b.edit+'" target="_blank">apri</a>'
              +'<small>'+IRAI.esc(b.gl)+' · '+r.secs+' s · '+(fonti.length?'fonti: '+fonti.join(', '):'senza fonte: rileggila')+(res.data&&res.data.anno?' · anno scritto: '+res.data.anno:'')+(r.dcErr?' · Discogs: '+IRAI.esc(r.dcErr):'')
              +(r.dv.length?'<br>Da verificare: '+r.dv.map(IRAI.esc).join(' · '):'')+'</small>');
            pos++; bar(); return wait(4000).then(function(){next()});
          });
        }).catch(function(e){
          var m=(e&&e.message)||'errore';
          if(e&&e.quota){
            if(!retry){ $('irBkNow').textContent=label+' · limite di Gemini per questo minuto: aspetto 70 secondi e riprovo…'; return wait(70000).then(function(){next(true)}); }
            run=false; setBtns(); keepOn(false);
            $('irBkNow').textContent='⛔ Gemini ha raggiunto il limite gratuito di oggi. Riprendi domani: ripartirà dal brano “'+b.t+'”.';
            log('err','<strong>⛔ Fermato al brano “'+IRAI.esc(b.t)+'”</strong><small>limite gratuito di Gemini raggiunto</small>'); return;
          }
          if(e&&e.net&&!retry){ return wait(5000).then(function(){next(true)}); }
          if(/chiave/.test(m)){ run=false; setBtns(); keepOn(false); $('irBkNow').textContent='⛔ '+m; return; }
          log('err','<strong>❌ '+IRAI.esc(b.t)+'</strong> · '+IRAI.esc(b.a)+' <a href="'+b.edit+'" target="_blank">apri</a><small>'+IRAI.esc(m)+' — saltato, puoi farlo a mano dalla scheda</small>');
          pos++; bar(); return wait(3000).then(function(){next()});
        });
      }
      $('irBkStart').addEventListener('click',function(){
        if(pos&&pos<queue.length){ run=true; setBtns(); keepOn(true); next(); return; }
        var mode=(document.querySelector('input[name=irBkMode]:checked')||{}).value||'old';
        if(mode==='all'&&!confirm('Rifare TUTTE le schede, anche quelle già fatte con l’IA? (Il testo di prima resta salvato.)'))return;
        $('irBkNow').textContent='Preparo l’elenco…'; $('irBkStart').disabled=true;
        post({action:'ir_ai_list',mode:mode,genere:$('irBkPage').value}).then(function(r){
          queue=(r&&r.success)?r.data:[]; pos=0; okN=0; $('irBkLog').innerHTML=''; bar();
          if(!queue.length){ $('irBkNow').textContent='Nessun brano da aggiornare con questa scelta. ✔'; $('irBkStart').disabled=false; return; }
          if(!confirm('Aggiorno '+queue.length+' schede (circa '+Math.max(1,Math.round(queue.length*25/60))+' minuti). Inizio?')){ $('irBkNow').textContent='Pronto.'; $('irBkStart').disabled=false; return; }
          run=true; setBtns(); keepOn(true); next();
        }).catch(function(){ $('irBkNow').textContent='Non riesco a leggere l’elenco dei brani: ricarica la pagina.'; $('irBkStart').disabled=false; });
      });
      $('irBkPause').addEventListener('click',function(){ run=false; $('irBkPause').disabled=true; $('irBkNow').textContent='Metto in pausa dopo il brano in corso…'; });
      window.addEventListener('beforeunload',function(e){ if(run){ e.preventDefault(); e.returnValue=''; } });
    })();
    </script>
    <?php
}

/* elenco dei brani da rifare */
add_action('wp_ajax_ir_ai_list', function () {
    if (!current_user_can('edit_posts') || !check_ajax_referer('ir_ai_bulk', '_wpnonce', false)) wp_send_json_error();
    $mode = sanitize_key($_POST['mode'] ?? 'old'); $g = sanitize_key($_POST['genere'] ?? '');
    $q = ['post_type' => 'ir_brano', 'post_status' => ['publish', 'draft', 'pending', 'private', 'future'], 'numberposts' => -1, 'fields' => 'ids',
        'orderby' => ['menu_order' => 'ASC', 'date' => 'ASC'], 'no_found_rows' => true];
    $mq = [];
    if ($g) $mq[] = ['key' => '_ir_genere', 'value' => $g];
    if ($mode === 'old') $mq[] = ['key' => '_ir_ai', 'compare' => 'NOT EXISTS'];
    if ($mq) $q['meta_query'] = $mq;
    if ($mode === 'nocur') { $ids = ir_missing_ids('cur'); $q['post__in'] = $ids ? $ids : [0]; }
    if ($mode === 'cliche') { $ids = function_exists('ir_cliche_ids') ? ir_cliche_ids() : []; $q['post__in'] = $ids ? $ids : [0]; }
    $ids = get_posts($q);
    $out = []; $paths = [];
    foreach ($ids as $id) {
        $a = trim((string) get_post_meta($id, '_ir_artista', true)); $t = trim(get_the_title($id));
        if ($a === '' || $t === '') continue; // senza titolo o artista l'IA non sa cosa cercare
        $k = (string) get_post_meta($id, '_ir_genere', true);
        if (function_exists('ir_no_cur') && ir_no_cur($k)) continue; // 4.26.124/133: House e Live Party non hanno "Lo sapevi che…"
        if (!isset($paths[$k])) $paths[$k] = ir_genre_path($k);
        $out[] = ['id' => (int) $id, 't' => html_entity_decode($t, ENT_QUOTES, 'UTF-8'), 'a' => $a, 'gl' => $paths[$k], 'g' => $k,
            'ai' => get_post_meta($id, '_ir_ai', true) ? 1 : 0, 'edit' => get_edit_post_link($id, 'raw')];
    }
    // in ordine di pagina, come nel sito
    usort($out, function ($x, $y) { return strcmp($x['gl'], $y['gl']); });
    wp_send_json_success($out);
});

/* salva una scheda rifatta: il testo di prima resta in _ir_curiosita_old */
add_action('wp_ajax_ir_ai_save', function () {
    if (!check_ajax_referer('ir_ai_bulk', '_wpnonce', false)) wp_send_json_error();
    $id = (int) ($_POST['id'] ?? 0);
    if (!$id || get_post_type($id) !== 'ir_brano' || !current_user_can('edit_post', $id)) wp_send_json_error();
    $html = ir_cur_clean(wp_unslash($_POST['html'] ?? ''));
    if (trim(wp_strip_all_tags($html)) === '') wp_send_json_error();
    $prev = (string) get_post_meta($id, '_ir_curiosita', true);
    if (trim(wp_strip_all_tags($prev)) !== '' && $prev !== $html && !get_post_meta($id, '_ir_curiosita_old', true)) update_post_meta($id, '_ir_curiosita_old', $prev);
    update_post_meta($id, '_ir_curiosita', $html);
    update_post_meta($id, '_ir_ai', time());
    $dv = json_decode(wp_unslash($_POST['dv'] ?? ''), true);
    $dv = is_array($dv) ? array_values(array_filter(array_map('sanitize_text_field', array_slice($dv, 0, 20)))) : [];
    if ($dv) update_post_meta($id, '_ir_ai_check', $dv); else delete_post_meta($id, '_ir_ai_check');
    $wrote = '';
    $y = (int) ($_POST['anno'] ?? 0);
    if ($y >= 1900 && $y <= 2100 && !get_post_meta($id, '_ir_anno', true)) { update_post_meta($id, '_ir_anno', (string) $y); $wrote = (string) $y; }
    if ($wrote !== '' && function_exists('ir_ro_auto') && ir_ro_auto()) ir_ro_fix_one($id); // decennio giusto per l'anno appena scritto
    clean_post_cache($id);
    if (function_exists('ir_flush_cache')) ir_flush_cache();
    wp_send_json_success(['anno' => $wrote]);
});
