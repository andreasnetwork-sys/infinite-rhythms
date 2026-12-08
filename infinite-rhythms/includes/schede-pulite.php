<?php
/**
 * Infinite Rhythms 4.26.58 — "📝 Sistema le schede": l'IA riordina i testi "Lo sapevi che…" già scritti.
 * Tiene solo "La storia" + "Curiosità", toglie i dati tecnici del disco (Discogs: etichette, cataloghi, formati, tracce, crediti).
 * NON aggiunge fatti nuovi: rielabora solo quello che c'è già. Il testo di prima resta in _ir_cur_prefmt (pulsante "↩ Annulla").
 * Il lavoro lo fa il browser (Gemini non è raggiungibile dal server gratuito di Altervista).
 */
if (!defined('ABSPATH')) exit;

add_action('admin_menu', function () {
    add_submenu_page('infinite-rhythms', 'Sistema le schede', '📝 Sistema le schede', 'edit_posts', 'ir-schede', 'ir_fmt_page');
}, 13);

add_action('admin_enqueue_scripts', function ($hook) {
    if (strpos((string) $hook, 'ir-schede') === false) return;
    $s = ir_settings();
    wp_enqueue_script('ir-ai', IR_URL . 'assets/ir-ai.js', [], IR_VER, false);
    wp_add_inline_script('ir-ai', 'window.IRAI_CFG=' . wp_json_encode(['gkey' => (string) $s['gemini_key']]) . ';', 'before');
});

/** La scheda contiene dati tecnici del disco? */
function ir_fmt_has_disco($html) {
    $t = wp_strip_all_tags((string) $html);
    return (bool) preg_match('~discogs|numero di catalogo|catalogo|etichett[ae]\b|\b(7|12)"|\b(7|12) pollici|lato [ab]\b|lato a/b|tracklist|elenco delle tracce|crediti:|ristamp|versioni del disco|formato:~iu', $t);
}

/** Brani con un testo da sistemare. */
function ir_fmt_rows($genere = '') {
    $q = ['post_type' => 'ir_brano', 'post_status' => ['publish', 'draft', 'pending', 'private', 'future'], 'numberposts' => -1, 'fields' => 'ids',
        'orderby' => ['menu_order' => 'ASC', 'date' => 'ASC'], 'no_found_rows' => true];
    if ($genere) $q['meta_query'] = [['key' => '_ir_genere', 'value' => $genere]];
    $out = [];
    foreach (get_posts($q) as $id) {
        $c = (string) get_post_meta($id, '_ir_curiosita', true);
        if (mb_strlen(trim(wp_strip_all_tags($c))) < 120) continue; // troppo corto: non c'è niente da riordinare
        $out[] = ['id' => (int) $id, 'disco' => ir_fmt_has_disco($c), 'fatto' => (bool) get_post_meta($id, '_ir_fmt', true)];
    }
    return $out;
}

function ir_fmt_page() {
    $s = ir_settings(); $gk = (string) $s['gemini_key'];
    $rows = ir_fmt_rows(); $tot = count($rows); $disco = 0; $fatti = 0;
    foreach ($rows as $r) { if ($r['disco'] && !$r['fatto']) $disco++; if ($r['fatto']) $fatti++; }
    ?>
    <div class="wrap ir-fmt">
      <style>
        .ir-fmt{max-width:900px}
        .ir-fm-card{background:#141210;color:#ece6dc;border-radius:12px;padding:16px 18px;margin:14px 0;border-left:5px solid #c8834a}
        .ir-fm-card h2{color:#e7a56b;margin:0 0 8px;font-size:17px}
        .ir-fm-card p{margin:6px 0;color:#d6cfc4;font-size:14px}
        .ir-fm-stats{display:flex;flex-wrap:wrap;gap:10px;margin:12px 0}
        .ir-fm-stat{background:#221d18;border-radius:8px;padding:8px 12px;min-width:120px}
        .ir-fm-stat b{display:block;font:800 24px/1.1 monospace;color:#e7a56b}
        .ir-fm-stat span{font-size:12px;color:#a59c8f}
        .ir-fm-card label{display:block;margin:9px 0;font-size:15px;color:#fff}
        .ir-fm-card select{width:100%;max-width:520px;min-height:42px;font-size:16px}
        .ir-fm-go{display:flex;gap:10px;flex-wrap:wrap;margin-top:14px}
        .ir-fm-go .button{min-height:48px;font-size:16px;padding:0 20px;border-radius:8px}
        .ir-fm-go .button-primary{background:#c8834a;border-color:#c8834a;color:#141210;font-weight:700}
        .ir-fm-bar{height:14px;background:#221d18;border-radius:7px;overflow:hidden;margin:12px 0 6px}
        .ir-fm-bar i{display:block;height:100%;width:0;background:linear-gradient(90deg,#c8834a,#f3c58f);transition:width .4s}
        #irFmNow{font-weight:700;color:#fff;min-height:20px}
        .ir-fm-log{list-style:none;margin:10px 0 0;padding:0}
        .ir-fm-log li{background:#1e1a16;border-radius:8px;padding:10px 12px;margin:0 0 10px;border-left:4px solid #555;color:#ddd;font-size:14px}
        .ir-fm-log li.ok{border-color:#3ecf6e}.ir-fm-log li.err{border-color:#ff5b4b}.ir-fm-log li.undo{border-color:#888;opacity:.7}
        .ir-fm-log li strong{color:#fff;font-size:15px}
        .ir-fm-log li small{display:block;color:#a59c8f;margin-top:3px}
        .ir-fm-log details{margin-top:8px}
        .ir-fm-log summary{cursor:pointer;color:#e7a56b;font-weight:600}
        .ir-fm-prev{background:#fbf7f0;color:#222;border-radius:8px;padding:10px 14px;margin-top:8px;font-size:15px;line-height:1.5}
        .ir-fm-prev h4{margin:10px 0 4px;color:#8a4f1e}
        .ir-fm-row{display:flex;gap:8px;flex-wrap:wrap;margin-top:8px}
        .ir-fm-warn{background:#3a2a00;color:#ffd77a;border-radius:8px;padding:10px 12px;margin:10px 0}
      </style>
      <h1>📝 Sistema le schede</h1>

      <div class="ir-fm-card">
        <h2>Cosa fa</h2>
        <p>L’IA rilegge il testo “Lo sapevi che…” già scritto e lo rimette in ordine: <strong>La storia</strong> (com’è nato il brano, di cosa parla) + <strong>Curiosità</strong> (3-6 punti brevi).</p>
        <p>💿 Toglie i <strong>dati del disco</strong> (etichette, numeri di catalogo, formati, tracce, crediti, ristampe, Discogs).</p>
        <p>✋ <strong>Non aggiunge fatti nuovi</strong>: usa solo quello che c’è già. Non riporta mai le parole delle canzoni.</p>
        <p>🛟 Il testo di prima resta salvato: puoi annullare una scheda sola o tutte insieme.</p>
        <p>🧪 Consiglio: premi prima <strong>“Prova su 10 brani”</strong>, leggi il risultato qui sotto e solo se ti piace fai il resto.</p>
        <p>📱 Tieni la pagina aperta e lo schermo acceso. Circa 10 secondi a brano. Se Gemini arriva al limite gratuito del giorno, si ferma: domani riparte dai brani non ancora fatti.</p>
        <div class="ir-fm-stats">
          <div class="ir-fm-stat"><b><?php echo (int) $tot; ?></b><span>schede con testo</span></div>
          <div class="ir-fm-stat"><b style="color:#ffb300"><?php echo (int) $disco; ?></b><span>con dati del disco</span></div>
          <div class="ir-fm-stat"><b id="irFmFatti" style="color:#3ecf6e"><?php echo (int) $fatti; ?></b><span>già sistemate</span></div>
        </div>
        <?php if (!$gk): ?><div class="ir-fm-warn">⚠ Manca la chiave Gemini: <a href="<?php echo esc_url(admin_url('admin.php?page=ir-impostazioni#racconti')); ?>">inseriscila nelle Impostazioni</a>.</div><?php endif; ?>
      </div>

      <div class="ir-fm-card">
        <h2>Quali schede</h2>
        <label><input type="radio" name="irFmMode" value="disco" checked> Solo quelle <strong>con dati del disco</strong> (consigliato)</label>
        <label><input type="radio" name="irFmMode" value="todo"> Tutte quelle <strong>non ancora sistemate</strong></label>
        <label style="margin-top:12px">In quale pagina<br>
          <select id="irFmPage"><option value="">Tutte le pagine</option><?php echo ir_genre_options(''); ?></select></label>
        <div class="ir-fm-go">
          <button type="button" class="button button-primary" id="irFmTest" <?php disabled(!$gk); ?>>🧪 Prova su 10 brani</button>
          <button type="button" class="button" id="irFmAll" <?php disabled(!$gk); ?>>▶ Fai tutte</button>
          <button type="button" class="button" id="irFmPause" disabled>⏸ Pausa</button>
        </div>
        <div class="ir-fm-bar"><i id="irFmBar"></i></div>
        <div id="irFmNow">Pronto.</div>
        <ul class="ir-fm-log" id="irFmLog"></ul>
      </div>

      <div class="ir-fm-card">
        <h2>↩ Torna indietro</h2>
        <p>Rimette il testo di prima in <strong>tutte</strong> le schede sistemate da questa pagina.</p>
        <div class="ir-fm-go"><button type="button" class="button" id="irFmUndoAll">↩ Annulla tutte le schede sistemate</button></div>
      </div>
    </div>
    <script>
    (function(){
      var AJ=<?php echo wp_json_encode(admin_url('admin-ajax.php')); ?>, NONCE=<?php echo wp_json_encode(wp_create_nonce('ir_fmt')); ?>;
      var $=function(i){return document.getElementById(i)}, run=false, queue=[], pos=0, okN=0, wake=null;
      var BAN='capolavoro, vero e proprio, inno, immortale, senza tempo, iconico, leggendario, indimenticabile, intramontabile, pietra miliare, gemma, colonna sonora di una generazione, ha segnato un\'epoca, ha fatto la storia, magia, viaggio sonoro';
      function post(d){var f=new FormData();f.append('_wpnonce',NONCE);Object.keys(d).forEach(function(k){f.append(k,d[k])});return fetch(AJ,{method:'POST',body:f,credentials:'same-origin'}).then(function(r){return r.json()})}
      function keepOn(on){try{ if(on&&navigator.wakeLock&&!wake) navigator.wakeLock.request('screen').then(function(w){wake=w;w.addEventListener('release',function(){wake=null})}).catch(function(){}); if(!on&&wake){wake.release();wake=null} }catch(e){}}
      document.addEventListener('visibilitychange',function(){ if(run&&document.visibilityState==='visible') keepOn(true); });
      function wait(ms){return new Promise(function(ok){setTimeout(ok,ms)})}
      function esc(s){return IRAI.esc(s)}
      function bar(){ $('irFmBar').style.width=(queue.length?Math.round(pos/queue.length*100):0)+'%'; }
      function btns(){ $('irFmTest').disabled=run; $('irFmAll').disabled=run; $('irFmPause').disabled=!run; }
      function text(h){var d=document.createElement('div');d.innerHTML=h;d.querySelectorAll('h4').forEach(function(x){x.textContent='\n## '+x.textContent+'\n'});d.querySelectorAll('li').forEach(function(x){x.textContent='- '+x.textContent+'\n'});d.querySelectorAll('p').forEach(function(x){x.textContent=x.textContent+'\n'});return (d.textContent||'').replace(/\n{3,}/g,'\n\n').trim()}
      function clean(h){return String(h||'').replace(/<(\/?)(script|style|iframe|img)[^>]*>/gi,'').trim()}
      function wiki(h){ // le fonti Wikipedia vanno citate (licenza CC BY-SA): le teniamo
        var d=document.createElement('div'),seen={},out=[];d.innerHTML=h;
        d.querySelectorAll('a[href*="wikipedia.org"]').forEach(function(a){var u=a.getAttribute('href');if(seen[u])return;seen[u]=1;out.push('Wikipedia – <a href="'+esc(u)+'" target="_blank" rel="noopener">'+esc((a.textContent||'').replace(/^Wikipedia\s*[–-]\s*/,''))+'</a>')});
        return out.length?'\n<p><em>Fonte: '+out.join(', ')+' (CC BY-SA), testo rielaborato.</em></p>':'';
      }
      function prompt(b,old){
        return 'Sei l\'autore del sito italiano "Infinite Rhythms" sulla musica dagli anni \'60 ai 2000 (comprese le sigle dei cartoni animati).\n'
          +'Brano: "'+b.t+'" di '+b.a+'.\n\nQUESTA È LA SCHEDA ATTUALE DEL BRANO:\n<<<\n'+old.slice(0,9000)+'\n>>>\n\n'
          +'Riscrivila in ordine tenendo SOLO due parti:\n'
          +'1) "storia": HTML con 2 o 3 paragrafi <p>: come è nato il brano (chi l\'ha scritto, quando, come) e di cosa parla, con parole tue. Se è la sigla di un cartone, film o serie, racconta anche la trama dell\'opera.\n'
          +'2) "curiosita": HTML con un elenco <ul> di 3-6 <li> brevi e interessanti, con <strong> sulle parole chiave (aneddoti, video, successo, cover, legame con l\'epoca).\n\n'
          +'TOGLI del tutto i dati tecnici del disco: etichette discografiche, numeri di catalogo, formati (7", 12", vinile, CD, cassetta), lati A e B, durate, elenchi di tracce, elenchi di crediti e ruoli, ristampe, numero di versioni, paesi di uscita, e ogni riferimento a Discogs. Togli anche le classifiche elencate paese per paese: al massimo una frase sul successo.\n'
          +'REGOLE IMPORTANTI: usa SOLO fatti che sono già nella scheda attuale, non aggiungere niente di nuovo e non inventare. NON riportare il testo della canzone, nemmeno un verso. Scrivi in italiano, frasi brevi, tono caldo ma preciso, fatti concreti e pochi aggettivi. '
          +'Niente saluti, domande retoriche o punti esclamativi. Non usare: '+BAN+'. Non parlare del sito né del lettore. Non scrivere titoli dentro i campi.\n'
          +'Rispondi SOLO con un oggetto JSON con le chiavi "storia" e "curiosita".';
      }
      function rowLi(b,cls,html){var li=document.createElement('li');li.className=cls;li.innerHTML=html;$('irFmLog').insertBefore(li,$('irFmLog').firstChild);return li}
      function undoBtn(li,b){
        var u=li.querySelector('[data-undo]'); if(!u) return;
        u.addEventListener('click',function(){ u.disabled=true; post({action:'ir_fmt_undo',id:b.id}).then(function(r){ if(r&&r.success){ li.className='undo'; u.textContent='✔ Rimesso il testo di prima'; var f=$('irFmFatti'); f.textContent=Math.max(0,+f.textContent-1);} else { u.disabled=false; alert('Non riesco ad annullare: riprova.'); } }); });
      }
      function next(retry){
        if(!run){ $('irFmNow').textContent='⏸ In pausa ('+pos+' di '+queue.length+'). Premi “Fai tutte” per riprendere.'; btns(); keepOn(false); return; }
        if(pos>=queue.length){ run=false; btns(); keepOn(false); $('irFmNow').textContent='✔ Finito: '+okN+' schede sistemate su '+queue.length+'. Leggile qui sotto.'; bar(); return; }
        var b=queue[pos], label='['+(pos+1)+'/'+queue.length+'] “'+b.t+'” di '+b.a;
        $('irFmNow').textContent=label+' · l’IA sta riordinando…';
        post({action:'ir_fmt_get',id:b.id}).then(function(g){
          if(!g||!g.success) throw new Error('non riesco a leggere la scheda');
          var old=g.data.html, t0=Date.now();
          return IRAI.gAsk(prompt(b,text(old))).then(function(o){
            var st=clean(o.storia), cu=clean(o.curiosita);
            if(!st.replace(/<[^>]+>/g,'').trim()) throw new Error('l’IA non ha scritto la storia');
            var html='<h4>La storia</h4>\n'+st+(cu.replace(/<[^>]+>/g,'').trim()?'\n<h4>Curiosità</h4>\n'+cu:'')+wiki(old);
            return post({action:'ir_fmt_save',id:b.id,html:html}).then(function(r){
              if(!r||!r.success) throw new Error('il sito non ha salvato la scheda');
              okN++; if(!b.fatto){ var f=$('irFmFatti'); f.textContent=+f.textContent+1; b.fatto=1; }
              var li=rowLi(b,'ok','<strong>✔ '+esc(b.t)+'</strong> · '+esc(b.a)+'<small>'+Math.round((Date.now()-t0)/1000)+' s</small>'
                +'<details><summary>Leggi la scheda nuova</summary><div class="ir-fm-prev">'+r.data.html+'</div></details>'
                +'<div class="ir-fm-row"><a class="button" href="'+b.edit+'" target="_blank">✏ Apri</a> <button type="button" class="button" data-undo>↩ Annulla questa</button></div>');
              undoBtn(li,b);
              pos++; bar(); return wait(4000).then(function(){next()});
            });
          });
        }).catch(function(e){
          var m=(e&&e.message)||'errore';
          if(e&&e.quota){
            if(!retry){ $('irFmNow').textContent=label+' · limite di Gemini per questo minuto: aspetto 70 secondi…'; return wait(70000).then(function(){next(true)}); }
            run=false; btns(); keepOn(false); $('irFmNow').textContent='⛔ Gemini ha raggiunto il limite gratuito di oggi. Riprendi domani: ripartirà dai brani non ancora sistemati.'; return;
          }
          if(e&&e.net&&!retry) return wait(5000).then(function(){next(true)});
          if(/chiave/.test(m)){ run=false; btns(); keepOn(false); $('irFmNow').textContent='⛔ '+m; return; }
          rowLi(b,'err','<strong>❌ '+esc(b.t)+'</strong> · '+esc(b.a)+'<small>'+esc(m)+' — saltata, la scheda è rimasta com’era</small>');
          pos++; bar(); return wait(3000).then(function(){next()});
        });
      }
      function start(limit){
        if(queue.length&&pos<queue.length&&!limit){ run=true; btns(); keepOn(true); next(); return; }
        var mode=(document.querySelector('input[name=irFmMode]:checked')||{}).value||'disco';
        $('irFmNow').textContent='Preparo l’elenco…'; $('irFmTest').disabled=$('irFmAll').disabled=true;
        post({action:'ir_fmt_list',mode:mode,genere:$('irFmPage').value}).then(function(r){
          queue=(r&&r.success)?r.data:[]; if(limit) queue=queue.slice(0,limit); pos=0; okN=0; bar();
          if(!queue.length){ $('irFmNow').textContent='Nessuna scheda da sistemare con questa scelta. ✔'; btns(); return; }
          if(!limit&&!confirm('Sistemo '+queue.length+' schede (circa '+Math.max(1,Math.round(queue.length*10/60))+' minuti). Il testo di prima resta salvato. Inizio?')){ $('irFmNow').textContent='Pronto.'; btns(); return; }
          run=true; btns(); keepOn(true); next();
        }).catch(function(){ $('irFmNow').textContent='Non riesco a leggere l’elenco: ricarica la pagina.'; btns(); });
      }
      $('irFmTest').addEventListener('click',function(){ queue=[]; start(10); });
      $('irFmAll').addEventListener('click',function(){ start(0); });
      $('irFmPause').addEventListener('click',function(){ run=false; $('irFmPause').disabled=true; $('irFmNow').textContent='Metto in pausa dopo il brano in corso…'; });
      $('irFmUndoAll').addEventListener('click',function(){
        if(!confirm('Rimettere il testo di prima in TUTTE le schede sistemate da questa pagina?'))return;
        this.disabled=true; var bt=this;
        post({action:'ir_fmt_undo',id:'all'}).then(function(r){ bt.disabled=false; if(r&&r.success){ alert('Fatto: '+r.data.n+' schede rimesse com’erano.'); location.reload(); } else alert('Non ci sono riuscito: riprova.'); });
      });
      window.addEventListener('beforeunload',function(e){ if(run){ e.preventDefault(); e.returnValue=''; } });
    })();
    </script>
    <?php
}

function ir_fmt_ok() { return current_user_can('edit_posts') && check_ajax_referer('ir_fmt', '_wpnonce', false); }

add_action('wp_ajax_ir_fmt_list', function () {
    if (!ir_fmt_ok()) wp_send_json_error();
    $mode = sanitize_key($_POST['mode'] ?? 'disco'); $g = sanitize_key($_POST['genere'] ?? '');
    $out = [];
    foreach (ir_fmt_rows($g) as $r) {
        if ($r['fatto']) continue;
        if ($mode === 'disco' && !$r['disco']) continue;
        $a = trim((string) get_post_meta($r['id'], '_ir_artista', true)); $t = html_entity_decode(trim(get_the_title($r['id'])), ENT_QUOTES, 'UTF-8');
        if ($t === '') continue;
        $out[] = ['id' => $r['id'], 't' => $t, 'a' => $a, 'fatto' => 0, 'edit' => get_edit_post_link($r['id'], 'raw')];
    }
    wp_send_json_success($out);
});

add_action('wp_ajax_ir_fmt_get', function () {
    if (!ir_fmt_ok()) wp_send_json_error();
    $id = (int) ($_POST['id'] ?? 0);
    if (!$id || get_post_type($id) !== 'ir_brano') wp_send_json_error();
    wp_send_json_success(['html' => (string) get_post_meta($id, '_ir_curiosita', true)]);
});

add_action('wp_ajax_ir_fmt_save', function () {
    if (!ir_fmt_ok()) wp_send_json_error();
    $id = (int) ($_POST['id'] ?? 0);
    if (!$id || get_post_type($id) !== 'ir_brano' || !current_user_can('edit_post', $id)) wp_send_json_error();
    $html = ir_cur_clean(wp_unslash($_POST['html'] ?? ''));
    if (mb_strlen(trim(wp_strip_all_tags($html))) < 60) wp_send_json_error();
    $prev = (string) get_post_meta($id, '_ir_curiosita', true);
    if (!metadata_exists('post', $id, '_ir_cur_prefmt')) add_post_meta($id, '_ir_cur_prefmt', wp_slash($prev), true); // la versione prima della prima sistemata
    update_post_meta($id, '_ir_curiosita', wp_slash($html));
    update_post_meta($id, '_ir_fmt', time());
    clean_post_cache($id);
    if (function_exists('ir_flush_cache')) ir_flush_cache();
    wp_send_json_success(['html' => $html]);
});

add_action('wp_ajax_ir_fmt_undo', function () {
    if (!ir_fmt_ok()) wp_send_json_error();
    $arg = (string) ($_POST['id'] ?? '');
    if ($arg === 'all') {
        global $wpdb;
        $ids = array_map('intval', $wpdb->get_col("SELECT post_id FROM {$wpdb->postmeta} WHERE meta_key='_ir_cur_prefmt'"));
    } else $ids = [(int) $arg];
    $n = 0;
    foreach ($ids as $id) {
        if (!$id || get_post_type($id) !== 'ir_brano' || !current_user_can('edit_post', $id) || !metadata_exists('post', $id, '_ir_cur_prefmt')) continue;
        update_post_meta($id, '_ir_curiosita', wp_slash((string) get_post_meta($id, '_ir_cur_prefmt', true)));
        delete_post_meta($id, '_ir_cur_prefmt'); delete_post_meta($id, '_ir_fmt');
        clean_post_cache($id); $n++;
    }
    if ($n && function_exists('ir_flush_cache')) ir_flush_cache();
    wp_send_json_success(['n' => $n]);
});
