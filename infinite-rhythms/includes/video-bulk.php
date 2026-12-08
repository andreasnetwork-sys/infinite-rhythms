<?php
/**
 * Infinite Rhythms — "🎬 Trova i video in blocco" (4.26.3, richiesta di Andrea).
 * Un pulsante: per ogni brano senza video il browser cerca su YouTube (assets/ir-yt.js, stesse regole di
 * "🔎 Trova il video ufficiale") e, se il primo risultato è sicuramente ufficiale, lo salva da solo.
 * Gli altri restano "da scegliere" con le proposte salvate (meta _ir_yt_prop), così non si rifà la ricerca.
 * Si salva solo il link: il video resta su YouTube e si vede dentro il sito con il player.
 * Meta: _ir_youtube (solo il codice di 11 caratteri del video), _ir_yt_auto (scelto in automatico, per poterlo ricontrollare), _ir_yt_prop (proposte JSON).
 */
if (!defined('ABSPATH')) exit;

add_action('admin_menu', function () {
    add_submenu_page('infinite-rhythms', 'Trova i video in blocco', '🎬 Trova i video in blocco', 'edit_posts', 'ir-video', 'ir_vb_page');
}, 13);

add_action('admin_enqueue_scripts', function ($hook) {
    if (strpos((string) $hook, 'ir-video') === false) return;
    wp_enqueue_script('ir-yt', IR_URL . 'assets/ir-yt.js', [], IR_VER, true);
    $s = ir_settings(); // motore IA condiviso (Wikipedia + Discogs + Gemini), come in "✨ Aggiorna schede con l'IA"
    wp_enqueue_script('ir-ai', IR_URL . 'assets/ir-ai.js', [], IR_VER, false);
    wp_add_inline_script('ir-ai', 'window.IRAI_CFG=' . wp_json_encode(['gkey' => (string) $s['gemini_key'], 'dtoken' => (string) $s['discogs_token'], 'duse' => !empty($s['ai_discogs'])]) . ';', 'before');
});

/** Brani senza video: [todo] da cercare, [pend] già cercati con le proposte, [auto] video scelti in automatico. */
function ir_vb_rows($genre = '') {
    global $wpdb;
    $w = $genre !== '' ? $wpdb->prepare(" AND g.meta_value=%s", $genre) : '';
    $rows = $wpdb->get_results("SELECT p.ID id, p.post_title t, p.menu_order mo, g.meta_value g,
        (SELECT a.meta_value FROM {$wpdb->postmeta} a WHERE a.post_id=p.ID AND a.meta_key='_ir_artista' LIMIT 1) a,
        (SELECT v.meta_value FROM {$wpdb->postmeta} v WHERE v.post_id=p.ID AND v.meta_key='_ir_versione' LIMIT 1) ver,
        (SELECT y.meta_value FROM {$wpdb->postmeta} y WHERE y.post_id=p.ID AND y.meta_key='_ir_youtube' LIMIT 1) yt,
        (SELECT y.meta_value FROM {$wpdb->postmeta} y WHERE y.post_id=p.ID AND y.meta_key='_ir_anno' LIMIT 1) anno,
        (SELECT r.meta_value FROM {$wpdb->postmeta} r WHERE r.post_id=p.ID AND r.meta_key='_ir_yt_prop' LIMIT 1) prop,
        (SELECT u.meta_value FROM {$wpdb->postmeta} u WHERE u.post_id=p.ID AND u.meta_key='_ir_yt_auto' LIMIT 1) auto
        FROM {$wpdb->posts} p JOIN {$wpdb->postmeta} g ON g.post_id=p.ID AND g.meta_key='_ir_genere'
        WHERE p.post_type='ir_brano' AND p.post_status IN ('publish','draft','pending','private','future')$w
        ORDER BY g.meta_value, p.menu_order, p.ID", ARRAY_A);
    $pages = ir_pages(); $out = ['todo' => [], 'pend' => [], 'auto' => []];
    foreach ($rows as $r) {
        $x = ['id' => (int) $r['id'], 't' => html_entity_decode((string) $r['t'], ENT_QUOTES, 'UTF-8'), 'a' => (string) $r['a'], 'ver' => (string) $r['ver'],
              'anno' => (string) $r['anno'], 'pg' => $pages[$r['g']]['nome'] ?? $r['g'], 'edit' => get_edit_post_link((int) $r['id'], 'raw')];
        $yt = trim((string) $r['yt']);
        if ($yt !== '') {
            if ($r['auto'] && ($vid = ir_youtube_id($yt)) !== '') { $x['vid'] = $vid; $x['when'] = (int) $r['auto']; $out['auto'][] = $x; }
            continue;
        }
        if (trim($x['t']) === '' || trim($x['a']) === '') continue; // senza titolo o artista non si può cercare
        $p = $r['prop'] ? json_decode((string) $r['prop'], true) : null;
        if (is_array($p)) { $x['prop'] = $p; $out['pend'][] = $x; } else $out['todo'][] = $x;
    }
    usort($out['auto'], function ($a, $b) { return $b['when'] - $a['when']; });
    return $out;
}

function ir_vb_check() {
    check_ajax_referer('ir_vb', 'nonce');
    if (!current_user_can('edit_posts')) wp_send_json_error(['msg' => 'permessi']);
    $id = (int) ($_POST['id'] ?? 0);
    if ($id && (get_post_type($id) !== 'ir_brano' || !current_user_can('edit_post', $id))) wp_send_json_error(['msg' => 'brano']);
    return $id;
}
function ir_vb_done($id) {
    $dv = array_values(array_filter((array) get_post_meta($id, '_ir_ai_check', true), function ($s) { return stripos((string) $s, 'Manca il video') === false; }));
    if ($dv) update_post_meta($id, '_ir_ai_check', $dv); else delete_post_meta($id, '_ir_ai_check');
    delete_post_meta($id, '_ir_yt_prop');
    clean_post_cache($id);
    if (function_exists('ir_flush_cache')) ir_flush_cache();
    delete_transient('ir_like_ids');
}
add_action('wp_ajax_ir_vb_list', function () {
    ir_vb_check();
    wp_send_json_success(ir_vb_rows(sanitize_key(wp_unslash($_POST['g'] ?? ''))));
});
/* salva il video scelto (auto=1 se scelto dal programma) */
add_action('wp_ajax_ir_vb_save', function () {
    $id = ir_vb_check(); $v = (string) ($_POST['v'] ?? '');
    if (!$id || !preg_match('/^[A-Za-z0-9_-]{11}$/', $v)) wp_send_json_error(['msg' => 'dati']);
    update_post_meta($id, '_ir_youtube', $v); // 4.26.4: solo il codice del video, come salva la scheda del brano (ir_youtube_id)
    if (!empty($_POST['auto'])) update_post_meta($id, '_ir_yt_auto', time()); else delete_post_meta($id, '_ir_yt_auto');
    ir_vb_done($id);
    wp_send_json_success();
});
/* scheda rifatta con l'IA (Wikipedia = notizie, Gemini = altra ricerca e formattazione): il testo di prima resta in _ir_curiosita_old,
   i dubbi finiscono in "⚠ da verificare" (_ir_ai_check), l'anno si scrive solo se manca */
add_action('wp_ajax_ir_vb_text', function () {
    $id = ir_vb_check(); if (!$id) wp_send_json_error();
    $html = function_exists('ir_cur_clean') ? ir_cur_clean(wp_unslash($_POST['html'] ?? '')) : wp_kses_post(wp_unslash($_POST['html'] ?? ''));
    if (trim(wp_strip_all_tags($html)) === '') wp_send_json_error();
    $prev = (string) get_post_meta($id, '_ir_curiosita', true);
    if (trim(wp_strip_all_tags($prev)) !== '' && $prev !== $html) update_post_meta($id, '_ir_curiosita_old', $prev);
    update_post_meta($id, '_ir_curiosita', $html);
    update_post_meta($id, '_ir_ai', time());
    $dv = json_decode(wp_unslash($_POST['dv'] ?? ''), true);
    $dv = is_array($dv) ? array_values(array_filter(array_map('sanitize_text_field', array_slice($dv, 0, 20)))) : [];
    if (!trim((string) get_post_meta($id, '_ir_youtube', true))) $dv[] = 'Manca il video: usa “🔎 Trova il video ufficiale”';
    if ($dv) update_post_meta($id, '_ir_ai_check', $dv); else delete_post_meta($id, '_ir_ai_check');
    $y = (int) ($_POST['anno'] ?? 0);
    if ($y >= 1900 && $y <= 2100 && !get_post_meta($id, '_ir_anno', true)) update_post_meta($id, '_ir_anno', (string) $y);
    clean_post_cache($id);
    if (function_exists('ir_flush_cache')) ir_flush_cache();
    wp_send_json_success(['dv' => count($dv)]);
});
/* proposte da scegliere a mano: si tengono, così domani non si rifà la ricerca */
add_action('wp_ajax_ir_vb_prop', function () {
    $id = ir_vb_check(); if (!$id) wp_send_json_error();
    $in = json_decode(wp_unslash((string) ($_POST['p'] ?? '[]')), true); $out = [];
    foreach ((array) $in as $x) {
        if (!is_array($x) || !preg_match('/^[A-Za-z0-9_-]{11}$/', (string) ($x['id'] ?? ''))) continue;
        $out[] = ['id' => $x['id'], 't' => sanitize_text_field((string) ($x['t'] ?? '')), 'c' => sanitize_text_field((string) ($x['c'] ?? '')),
                  'd' => (int) ($x['d'] ?? 0), 'v' => (int) ($x['v'] ?? 0), 'tags' => array_map('sanitize_text_field', array_slice((array) ($x['tags'] ?? []), 0, 4))];
        if (count($out) >= 4) break;
    }
    update_post_meta($id, '_ir_yt_prop', wp_slash(wp_json_encode($out)));
    wp_send_json_success();
});
/* togli il video scelto in automatico (torna "senza video") / "ho controllato" (resta, esce dalla lista dei controlli) */
add_action('wp_ajax_ir_vb_undo', function () {
    $id = ir_vb_check(); if (!$id) wp_send_json_error();
    delete_post_meta($id, '_ir_youtube'); delete_post_meta($id, '_ir_yt_auto');
    clean_post_cache($id); if (function_exists('ir_flush_cache')) ir_flush_cache();
    wp_send_json_success();
});
add_action('wp_ajax_ir_vb_ok', function () {
    $id = ir_vb_check(); if (!$id) wp_send_json_error();
    delete_post_meta($id, '_ir_yt_auto');
    wp_send_json_success();
});
/* ricomincia la ricerca per un brano già proposto */
add_action('wp_ajax_ir_vb_retry', function () {
    $id = ir_vb_check(); if (!$id) wp_send_json_error();
    delete_post_meta($id, '_ir_yt_prop');
    wp_send_json_success();
});

function ir_vb_page() {
    $s = ir_settings(); $key = (string) $s['yt_key'];
    $c = ir_vb_rows();
    ?>
    <div class="wrap ir-vb">
      <style>
        .ir-vb{max-width:900px}
        .ir-vb h1{font-size:24px}
        .ir-vb .box{background:#fff;border:1px solid #dcdcde;border-radius:10px;padding:14px 16px;margin:14px 0}
        .ir-vb .nums{display:flex;gap:10px;flex-wrap:wrap;margin:8px 0}
        .ir-vb .nums b{display:block;font-size:22px}
        .ir-vb .nums span{background:#f6f7f7;border-radius:8px;padding:8px 12px;flex:1;min-width:120px;text-align:center}
        .ir-vb .go{display:flex;gap:8px;flex-wrap:wrap;align-items:center;margin-top:10px}
        .ir-vb .go .button-hero{font-size:16px}
        .ir-vb label{display:block;margin:6px 0}
        .ir-vb #irVbMsg{font-weight:600;margin-top:10px}
        .ir-vb .bar{height:8px;background:#f0f0f1;border-radius:4px;overflow:hidden;margin-top:8px}
        .ir-vb .bar i{display:block;height:100%;width:0;background:#00a32a;transition:width .3s}
        .ir-vb h2{margin:22px 0 6px}
        .ir-vb .it{display:grid;grid-template-columns:120px 1fr;gap:10px;background:#fff;border:1px solid #dcdcde;border-radius:10px;padding:10px;margin:8px 0}
        .ir-vb .it img{width:120px;aspect-ratio:16/9;object-fit:cover;border-radius:6px;background:#eee}
        .ir-vb .it .s{font-size:12px;color:#646970}
        .ir-vb .it .b{display:flex;gap:6px;flex-wrap:wrap;margin-top:6px}
        .ir-vb .it.ok{border-left:5px solid #00a32a}.ir-vb .it.pend{border-left:5px solid #dba617}.ir-vb .it.no{border-left:5px solid #d63638}
        .ir-vb .opt{display:grid;grid-template-columns:96px 1fr;gap:8px;border-top:1px dashed #dcdcde;padding-top:8px;margin-top:8px}
        .ir-vb .opt img{width:96px}
        .ir-vb .tg{display:inline-block;background:#edfaef;color:#008a20;border-radius:4px;padding:0 5px;margin:2px 3px 0 0;font-size:11px}
        .ir-vb .tg.w{background:#fcf9e8;color:#8a6d00}
        @media (max-width:600px){.ir-vb .it{grid-template-columns:1fr}.ir-vb .it img{width:100%}.ir-vb .go .button{flex:1;text-align:center}}
      </style>
      <h1>🎬 Trova i video in blocco</h1>
      <div class="box">
        <p>Un solo pulsante: cerco su YouTube il video di <strong>ogni brano che non ce l’ha</strong>, con le stesse regole di “🔎 Trova il video ufficiale”: solo video che si vedono dentro il sito, prima gli <strong>ufficiali</strong> (VEVO, canale dell’artista) e tra questi quello con l’<strong>audio migliore</strong> (versione rimasterizzata, alta definizione, upload più visto). La qualità dell’audio non si legge da YouTube: è una stima.</p>
        <p>Quando il primo risultato è <strong>sicuramente ufficiale</strong> (VEVO o canale dell’artista, titolo giusto, niente dal vivo, testi o cover) lo salvo da solo. Gli altri li metto in <strong>“Da scegliere”</strong> con le proposte: tocchi quella giusta e basta.</p>
        <p>YouTube regala circa <strong>100 ricerche al giorno</strong> (si azzerano alle 9). Quando finiscono mi fermo: il giorno dopo premi di nuovo e riparto da dove ero.</p>
        <?php if ($key === ''): ?>
          <p style="color:#d63638"><strong>Manca la chiave YouTube</strong> (gratuita): inseriscila in <a href="<?php echo esc_url(admin_url('admin.php?page=ir-impostazioni#anni')); ?>">Impostazioni → Amarcord</a>.</p>
        <?php endif; ?>
        <div class="nums">
          <span><b id="irVbTodo"><?php echo count($c['todo']); ?></b>da cercare</span>
          <span><b id="irVbPend"><?php echo count($c['pend']); ?></b>da scegliere</span>
          <span><b id="irVbAuto"><?php echo count($c['auto']); ?></b>scelti da me, da guardare</span>
        </div>
        <label>Pagina: <select id="irVbG"><option value="">Tutte le pagine</option>
          <?php foreach (ir_genres() as $k => $g) echo '<option value="' . esc_attr($k) . '">' . esc_html($g['label']) . '</option>'; ?>
        </select></label>
        <label><input type="checkbox" id="irVbSure" checked> Salva da solo quando il video è sicuramente ufficiale</label>
        <label><input type="checkbox" id="irVbText" <?php checked((string) $s['gemini_key'] !== ''); disabled((string) $s['gemini_key'] === ''); ?>> Rifai anche la scheda “Lo sapevi che…”: notizie da <strong>Wikipedia</strong>, dati del disco da Discogs, altra ricerca e formattazione con <strong>Gemini</strong>; i dubbi restano segnalati con “⚠ da verificare”<?php if ((string) $s['gemini_key'] === '') echo ' <em>(manca la chiave Gemini)</em>'; ?></label>
        <p class="description">Con la scheda ogni brano richiede circa 20–30 secondi (100 brani ≈ 45 minuti): tieni lo schermo acceso e la pagina aperta. Il testo di prima resta salvato (“↩ Rimetti il testo di prima” nella scheda del brano).</p>
        <div class="go">
          <button type="button" class="button button-primary button-hero" id="irVbGo" <?php disabled($key === ''); ?>>▶ Cerca i video</button>
          <button type="button" class="button button-hero" id="irVbStop" hidden>⏸ Ferma</button>
        </div>
        <div id="irVbMsg"></div><div class="bar"><i id="irVbBar"></i></div>
      </div>

      <h2>🟡 Da scegliere</h2>
      <p class="description">Il programma non era sicuro: guarda le proposte e tocca “Usa questo”. Se nessuna va bene apri la scheda del brano e incolla il link a mano.</p>
      <div id="irVbPendList"></div>

      <h2>🟢 Scelti da me (da guardare quando hai tempo)</h2>
      <p class="description">Sono già sul sito. Se uno non va bene premi “Togli”: torna tra quelli da cercare.</p>
      <div id="irVbAutoList"></div>
    </div>
    <script>
    (function(){
      var KEY=<?php echo wp_json_encode($key); ?>, AJ=<?php echo wp_json_encode(admin_url('admin-ajax.php')); ?>, NON=<?php echo wp_json_encode(wp_create_nonce('ir_vb')); ?>;
      var D=<?php echo wp_json_encode($c); ?>, run=false;
      function $(x){return document.getElementById(x)}
      function h(x){return String(x==null?'':x).replace(/[&<>"]/g,function(c){return {'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;'}[c]})}
      function mmss(x){return x?Math.floor(x/60)+':'+('0'+x%60).slice(-2):''}
      function views(v){return v>=1e6?(Math.round(v/1e5)/10)+' mln':v>=1000?Math.round(v/1000)+' mila':''}
      function post(a,o){var f=new FormData();f.append('action',a);f.append('nonce',NON);for(var k in o)f.append(k,o[k]);
        return fetch(AJ,{method:'POST',body:f,credentials:'same-origin'}).then(function(r){return r.json()}).then(function(r){if(!r||!r.success)throw new Error('Il sito non ha salvato: riprova.');return r.data;});}
      function th(v){return 'https://i.ytimg.com/vi/'+v+'/mqdefault.jpg'}
      function watch(v){return '<a class="button" href="https://www.youtube.com/watch?v='+v+'" target="_blank" rel="noopener">▶ Guarda</a>'}
      function head(x){return '<b>'+h(x.a)+' – '+h(x.t)+'</b>'+(x.anno?' ('+h(x.anno)+')':'')+'<div class="s">'+h(x.pg)+'</div>'}
      function counts(){ $('irVbTodo').textContent=D.todo.length; $('irVbPend').textContent=D.pend.length; $('irVbAuto').textContent=D.auto.length; }
      function drawPend(){
        $('irVbPendList').innerHTML=D.pend.length?D.pend.map(function(x){
          var p=x.prop||[];
          return '<div class="it '+(p.length?'pend':'no')+'" data-id="'+x.id+'"><img src="'+(p[0]?th(p[0].id):'')+'" alt=""><div>'+head(x)
            +(p.length?p.map(function(o){return '<div class="opt"><img src="'+th(o.id)+'" alt=""><div><div class="s"><b>'+h(o.t)+'</b><br>'+h(o.c)+(o.d?' · '+mmss(o.d):'')+(views(o.v)?' · '+views(o.v)+' visualizzazioni':'')+'</div>'
              +(o.tags||[]).map(function(t){return '<span class="tg'+(/audio|vivo/.test(t)?' w':'')+'">'+h(t)+'</span>'}).join('')
              +'<div class="b">'+watch(o.id)+'<button type="button" class="button button-primary" data-use="'+o.id+'">Usa questo</button></div></div></div>'}).join('')
              :'<div class="s" style="color:#d63638">Nessun video che si possa vedere dentro il sito.</div>')
            +'<div class="b"><a class="button" href="'+h(x.edit)+'" target="_blank">✏️ Apri la scheda</a><button type="button" class="button" data-retry="1">🔁 Cerca di nuovo</button></div></div></div>';
        }).join(''):'<p>Niente da scegliere. 👍</p>';
      }
      function drawAuto(){
        var L=D.auto.slice(0,60);
        $('irVbAutoList').innerHTML=L.length?L.map(function(x){
          return '<div class="it ok" data-id="'+x.id+'"><img src="'+th(x.vid)+'" alt=""><div>'+head(x)
            +'<div class="b">'+watch(x.vid)+'<button type="button" class="button button-primary" data-ok="1">✔ Va bene</button><button type="button" class="button" data-undo="1">✖ Togli</button><a class="button" href="'+h(x.edit)+'" target="_blank">✏️ Scheda</a></div></div></div>';
        }).join('')+(D.auto.length>60?'<p class="description">…e altri '+(D.auto.length-60)+'.</p>':''):'<p>Nessuno.</p>';
      }
      function draw(){counts();drawPend();drawAuto();}
      draw();
      function find(arr,id){for(var i=0;i<arr.length;i++)if(arr[i].id==id)return i;return -1}

      document.addEventListener('click',function(e){
        var b=e.target.closest('button'); if(!b) return; var it=b.closest('.it'); if(!it) return; var id=+it.dataset.id;
        if(b.dataset.use){ b.disabled=true; post('ir_vb_save',{id:id,v:b.dataset.use}).then(function(){ var k=find(D.pend,id); if(k>=0) D.pend.splice(k,1); draw(); }).catch(function(er){b.disabled=false;alert(er.message)}); }
        else if(b.dataset.undo){ b.disabled=true; post('ir_vb_undo',{id:id}).then(function(){ var k=find(D.auto,id); if(k>=0){ var x=D.auto.splice(k,1)[0]; delete x.vid; D.todo.push(x);} draw(); }).catch(function(er){b.disabled=false;alert(er.message)}); }
        else if(b.dataset.ok){ b.disabled=true; post('ir_vb_ok',{id:id}).then(function(){ var k=find(D.auto,id); if(k>=0) D.auto.splice(k,1); draw(); }).catch(function(er){b.disabled=false;alert(er.message)}); }
        else if(b.dataset.retry){ b.disabled=true; post('ir_vb_retry',{id:id}).then(function(){ var k=find(D.pend,id); if(k>=0){ var x=D.pend.splice(k,1)[0]; delete x.prop; D.todo.unshift(x);} draw(); }).catch(function(er){b.disabled=false;alert(er.message)}); }
      });

      $('irVbG').onchange=function(){ if(run) return; $('irVbMsg').textContent='Carico…';
        post('ir_vb_list',{g:this.value}).then(function(d){D=d;draw();$('irVbMsg').textContent='';}).catch(function(er){$('irVbMsg').textContent=er.message}); };
      $('irVbStop').onclick=function(){ run=false; $('irVbMsg').textContent='Mi fermo dopo questo brano…'; };
      $('irVbGo').onclick=function(){
        if(!KEY) return; if(!D.todo.length){ $('irVbMsg').textContent='Non ci sono brani da cercare. 👍'; return; }
        run=true; $('irVbGo').hidden=true; $('irVbStop').hidden=false; $('irVbG').disabled=true;
        var tot=D.todo.length, done=0, saved=0, pend=0, txt=0, dvn=0, fails=0, txtOn=$('irVbText').checked&&window.IRAI, txtErr='', wake=null;
        try{ if(navigator.wakeLock) navigator.wakeLock.request('screen').then(function(w){wake=w}).catch(function(){}); }catch(e){}
        function end(msg){ run=false; $('irVbGo').hidden=false; $('irVbStop').hidden=true; $('irVbG').disabled=false; if(wake) try{wake.release()}catch(e){}
          $('irVbMsg').innerHTML=msg+'<br>Video salvati da soli: <strong>'+saved+'</strong> · da scegliere: <strong>'+pend+'</strong>'
            +($('irVbText').checked?' · schede rifatte: <strong>'+txt+'</strong> (con dubbi da controllare: '+dvn+')':'')+'.'+(txtErr?'<br>⚠ Schede: '+h(txtErr):''); draw(); }
        /* scheda: Wikipedia + Discogs + Gemini (assets/ir-ai.js); se Gemini si ferma, si continua solo con i video */
        function text(x){
          if(!txtOn) return Promise.resolve();
          return IRAI.compile({title:x.t,artist:x.a,genre:x.pg},function(st){$('irVbMsg').textContent='Scheda '+(done+1)+' di '+tot+': '+x.a+' – '+x.t+' · '+st}).then(function(r){
            return post('ir_vb_text',{id:x.id,html:r.html,dv:JSON.stringify(r.dv||[]),anno:r.anno||''}).then(function(){ txt++; fails=0; if(r.dv&&r.dv.length) dvn++; });
          }).catch(function(er){ fails++; txtErr=(er&&er.message?er.message:'Gemini non risponde')+' (scheda di “'+x.t+'” non rifatta)';
            if(fails>=3){ txtErr+=' — 3 errori di fila: da qui in avanti cerco solo i video. Le schede mancanti le rifai poi con “✨ Aggiorna schede con l’IA”.'; txtOn=false; } });
        }
        function next(){
          if(!run) return end('⏸ Fermato.');
          var x=D.todo[0]; if(!x) return end('✔ Finito!');
          $('irVbMsg').textContent='Cerco '+(done+1)+' di '+tot+': '+x.a+' – '+x.t+'…';
          IRYT.find(KEY,x.a,x.t,x.ver).then(function(list){
            var best=list[0];
            if(best&&best.sure&&$('irVbSure').checked)
              return post('ir_vb_save',{id:x.id,v:best.id,auto:1}).then(function(){ D.todo.shift(); x.vid=best.id; x.when=Date.now(); D.auto.unshift(x); saved++; });
            var p=list.slice(0,3).map(function(o){return {id:o.id,t:o.t,c:o.c,d:o.d,v:o.v,tags:o.tags}});
            return post('ir_vb_prop',{id:x.id,p:JSON.stringify(p)}).then(function(){ D.todo.shift(); x.prop=p; D.pend.push(x); pend++; });
          }).then(function(){ return text(x); }).then(function(){
            done++; $('irVbBar').style.width=Math.round(done/tot*100)+'%'; counts(); if(done%5===0) draw();
            setTimeout(next,400);
          }).catch(function(er){
            if(er&&(er.quota||er.stop)) return end('⛔ '+er.message);
            end('⚠ '+((er&&er.message&&!/fetch/i.test(er.message))?er.message:'Connessione interrotta')+' Premi di nuovo “Cerca i video” per riprendere.');
          });
        }
        next();
      };
    })();
    </script>
    <?php
}

/* 4.26.4: la 4.26.3 salvava il link intero al posto del codice del video, così sul sito il video non si vedeva.
   Una volta sola: ogni _ir_youtube che contiene un link viene riportato al solo codice. */
add_action('init', function () {
    if (get_option('ir_v4264_done')) return;
    update_option('ir_v4264_done', 1, true);
    global $wpdb; $n = 0;
    foreach ($wpdb->get_results("SELECT meta_id, post_id, meta_value FROM {$wpdb->postmeta} WHERE meta_key='_ir_youtube' AND meta_value LIKE '%youtu%'", ARRAY_A) as $r) {
        $id = ir_youtube_id((string) $r['meta_value']);
        if ($id === '' || $id === $r['meta_value']) continue;
        $wpdb->update($wpdb->postmeta, ['meta_value' => $id], ['meta_id' => (int) $r['meta_id']]);
        clean_post_cache((int) $r['post_id']); $n++;
    }
    if ($n) { wp_cache_flush(); if (function_exists('ir_flush_cache')) ir_flush_cache(); delete_transient('ir_like_ids'); }
    update_option('ir_v4264_fixed', $n, false);
}, 20);
