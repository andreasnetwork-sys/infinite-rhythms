<?php
/**
 * Infinite Rhythms — "🩺 Controlla i video" (4.26.95, richiesta di Andrea del 10/12/2026).
 * Controlla tutti i video dei brani e trova quelli che non si vedono più dentro il sito:
 * rimossi, privati, bloccati in Italia, non incorporabili, vietati ai minori.
 * Il controllo lo fa il browser con la chiave YouTube delle Impostazioni (videos.list: 1 punto ogni 50 video).
 * Per ogni brano rotto si può cercare un sostituto ufficiale (assets/ir-yt.js, 101 punti a ricerca) e sceglierlo
 * con "Usa questo": il video vecchio resta in _ir_youtube_old. Non cambia niente da solo.
 */
if (!defined('ABSPATH')) exit;

add_action('admin_menu', function () {
    add_submenu_page('infinite-rhythms', 'Controlla i video', '🩺 Controlla i video', 'edit_posts', 'ir-cv', 'ir_cv_page');
}, 14);

add_action('admin_enqueue_scripts', function ($hook) {
    if (strpos((string) $hook, 'ir-cv') === false) return;
    wp_enqueue_script('ir-yt', IR_URL . 'assets/ir-yt.js', [], IR_VER, true);
});

/** Tutti i brani (non nel cestino) che hanno un video. */
function ir_cv_rows() {
    global $wpdb;
    $rows = $wpdb->get_results("SELECT p.ID id, p.post_title t, p.post_status st, g.meta_value g, y.meta_value yt,
        (SELECT a.meta_value FROM {$wpdb->postmeta} a WHERE a.post_id=p.ID AND a.meta_key='_ir_artista' LIMIT 1) a,
        (SELECT v.meta_value FROM {$wpdb->postmeta} v WHERE v.post_id=p.ID AND v.meta_key='_ir_versione' LIMIT 1) ver,
        (SELECT n.meta_value FROM {$wpdb->postmeta} n WHERE n.post_id=p.ID AND n.meta_key='_ir_anno' LIMIT 1) anno
        FROM {$wpdb->posts} p
        JOIN {$wpdb->postmeta} g ON g.post_id=p.ID AND g.meta_key='_ir_genere'
        JOIN {$wpdb->postmeta} y ON y.post_id=p.ID AND y.meta_key='_ir_youtube'
        WHERE p.post_type='ir_brano' AND p.post_status IN ('publish','draft','pending','private','future') AND y.meta_value<>''
        ORDER BY g.meta_value, p.menu_order, p.ID", ARRAY_A);
    $pages = ir_pages(); $out = [];
    foreach ($rows as $r) {
        if (function_exists('ir_is_live_page') && ir_is_live_page($r['g'])) continue; // 4.26.124: i live set non si controllano
        $vid = ir_youtube_id((string) $r['yt']);
        if ($vid === '') continue;
        $an = (int) $r['anno'];
        $out[] = ['id' => (int) $r['id'], 't' => html_entity_decode((string) $r['t'], ENT_QUOTES, 'UTF-8'), 'a' => (string) $r['a'], 'ver' => (string) $r['ver'],
            'anno' => $an ?: '', 'dec' => $an ? (($an >= 2000 ? '' : "'") . ($an >= 2000 ? (string) (floor($an / 10) * 10) : sprintf('%02d', floor($an / 10) * 10 % 100))) : '',
            'pg' => $pages[$r['g']]['nome'] ?? $r['g'], 'v' => $vid, 'pub' => $r['st'] === 'publish' ? 1 : 0, 'edit' => get_edit_post_link((int) $r['id'], 'raw')];
    }
    return $out;
}

/* "Usa questo": salva il nuovo video, tiene il vecchio in _ir_youtube_old */
add_action('wp_ajax_ir_cv_save', function () {
    check_ajax_referer('ir_cv', 'nonce');
    $id = (int) ($_POST['id'] ?? 0); $v = (string) ($_POST['v'] ?? '');
    if (!$id || get_post_type($id) !== 'ir_brano' || !current_user_can('edit_post', $id)) wp_send_json_error(['msg' => 'permessi']);
    if (!preg_match('/^[A-Za-z0-9_-]{11}$/', $v)) wp_send_json_error(['msg' => 'dati']);
    $old = ir_youtube_id((string) get_post_meta($id, '_ir_youtube', true));
    if ($old !== '' && $old !== $v) update_post_meta($id, '_ir_youtube_old', $old);
    update_post_meta($id, '_ir_youtube', $v); // solo il codice di 11 caratteri
    delete_post_meta($id, '_ir_yt_auto');
    delete_post_meta($id, '_ir_yt_prop');
    clean_post_cache($id);
    if (function_exists('ir_flush_cache')) ir_flush_cache();
    delete_transient('ir_like_ids');
    wp_send_json_success(['old' => $old]);
});

function ir_cv_page() {
    if (!current_user_can('edit_posts')) return;
    $key = (string) (ir_settings()['yt_key'] ?? '');
    $rows = ir_cv_rows();
    ?>
    <div class="wrap ir-cv"><h1>🩺 Controlla i video</h1>
    <style>.ir-cv .card{max-width:900px;padding:14px 18px;margin:12px 0}.ir-cv .it{border-top:1px solid #eee;padding:12px 0}.ir-cv .it b{font-size:15px}
    .ir-cv .why{color:#b32d2e;font-weight:600}.ir-cv .meta{color:#555}.ir-cv .acts{display:flex;gap:6px;flex-wrap:wrap;margin-top:8px}
    .ir-cv .prop{display:grid;grid-template-columns:120px 1fr;gap:10px;margin:8px 0;padding:8px;background:#f6f7f7;border-radius:6px;align-items:center}
    .ir-cv .prop img{width:120px;height:68px;object-fit:cover;border-radius:4px}.ir-cv .ok{color:#1a7f37;font-weight:600}.ir-cv .sure{color:#1a7f37}
    .ir-cv textarea{width:100%;max-width:900px;height:160px;font-family:monospace;font-size:12px}
    @media(max-width:782px){.ir-cv .prop{grid-template-columns:1fr}.ir-cv .prop img{width:100%;height:auto}.ir-cv .acts .button{flex:1;text-align:center}}</style>
    <?php if (!$key): ?><div class="notice notice-warning"><p>Serve la <strong>chiave YouTube</strong>: Impostazioni → 📅 Amarcord → "Chiave YouTube Data API".</p></div><?php endif; ?>
    <div class="card">
      <p>Controlla tutti i <strong><?php echo count($rows); ?></strong> video dei brani e ti mostra quelli che <strong>non si vedono più dentro il sito</strong>: rimossi, privati, bloccati in Italia, non incorporabili o vietati ai minori.</p>
      <p>Il controllo costa pochissimo (1 punto ogni 50 video su 10.000 al giorno). Cercare un sostituto costa come in "Trova i video in blocco" (circa 100 punti a brano). Non cambia niente da solo: il video nuovo lo scegli tu con "Usa questo", e quello vecchio resta salvato nella scheda.</p>
      <p><button type="button" class="button button-primary" id="irCvGo">🩺 Controlla tutti i video</button> <span id="irCvMsg"></span></p>
    </div>
    <div class="card" id="irCvRes" hidden></div>
    <div class="card" id="irCvTxtBox" hidden><p><strong>📋 Elenco da copiare</strong> (per mandarlo a Claude o tenerlo da parte):</p><textarea id="irCvTxt" readonly></textarea>
      <p><button type="button" class="button" id="irCvCopy">📋 Copia l’elenco</button> <span id="irCvCopyMsg"></span></p></div>
    </div>
    <script>
    (function(){
      var KEY=<?php echo wp_json_encode($key); ?>, ROWS=<?php echo wp_json_encode($rows); ?>, N=<?php echo wp_json_encode(wp_create_nonce('ir_cv')); ?>, B='https://www.googleapis.com/youtube/v3/';
      var $=function(i){return document.getElementById(i)}, esc=function(s){return String(s==null?'':s).replace(/[&<>"]/g,function(c){return {'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;'}[c]})};
      var bad=[];
      function why(it){
        if(!it) return 'video rimosso o non più esistente';
        var st=it.status||{}, cd=it.contentDetails||{}, rr=cd.regionRestriction||{};
        if(st.privacyStatus==='private') return 'video diventato privato';
        if(st.uploadStatus && st.uploadStatus!=='processed') return 'video rimosso da YouTube ('+st.uploadStatus+')';
        if(st.embeddable===false) return 'non si può più vedere fuori da YouTube';
        if((rr.blocked||[]).indexOf('IT')>=0 || (rr.allowed && rr.allowed.indexOf('IT')<0)) return 'bloccato in Italia';
        if(cd.contentRating && cd.contentRating.ytRating==='ytAgeRestricted') return 'vietato ai minori (non parte nel sito)';
        return '';
      }
      $('irCvGo').addEventListener('click',function(){
        var msg=$('irCvMsg'), btn=this;
        if(!KEY){msg.textContent='Manca la chiave YouTube.';return;}
        btn.disabled=true; bad=[];
        var ids=[], by={}; ROWS.forEach(function(r){ if(!by[r.v]){by[r.v]=[]; ids.push(r.v);} by[r.v].push(r); });
        var chunks=[]; for(var i=0;i<ids.length;i+=50) chunks.push(ids.slice(i,i+50));
        var done=0, seen={};
        function next(){
          if(!chunks.length) return Promise.resolve();
          var c=chunks.shift();
          return fetch(B+'videos?part=status,contentDetails&id='+c.join(',')+'&key='+encodeURIComponent(KEY)).then(function(r){return r.json()}).then(function(j){
            if(j.error) throw new Error((j.error.errors&&j.error.errors[0]&&/quota/i.test(j.error.errors[0].reason))?'hai finito i punti YouTube di oggi: riprova domani dopo le 9':(j.error.message||'errore YouTube'));
            (j.items||[]).forEach(function(it){seen[it.id]=it;});
            c.forEach(function(v){var w=why(seen[v]); if(w) by[v].forEach(function(r){var x=Object.assign({},r); x.why=w; bad.push(x);});});
            done+=c.length; msg.textContent='Controllati '+done+' video su '+ids.length+'…'; return next();
          });
        }
        next().then(function(){
          msg.innerHTML=bad.length?'<span class="why">'+bad.length+' brani con il video che non funziona</span> (su '+ROWS.length+').':'<span class="ok">✅ Tutti i '+ROWS.length+' video funzionano.</span>';
          render();
        }).catch(function(e){msg.textContent='Errore: '+e.message;}).then(function(){btn.disabled=false;});
      });
      function render(){
        var R=$('irCvRes'); R.hidden=!bad.length; $('irCvTxtBox').hidden=!bad.length;
        R.innerHTML=bad.map(function(x,i){
          return '<div class="it" data-i="'+i+'"><b>'+esc(x.t)+'</b> — '+esc(x.a)+'<br><span class="meta">'+esc(x.pg)+(x.anno?' · '+esc(x.anno)+' ('+esc(x.dec)+')':'')+(x.pub?'':' · non pubblicato')+'</span><br><span class="why">⚠ '+esc(x.why)+'</span>'+
            '<div class="acts"><button type="button" class="button button-primary sr">🔎 Cerca un sostituto</button><a class="button" href="'+esc(x.edit)+'" target="_blank">✏️ Scheda</a></div><div class="props"></div></div>';
        }).join('');
        $('irCvTxt').value=bad.map(function(x){return x.t+' — '+x.a+' | '+x.pg+(x.anno?' '+x.anno:'')+' | '+x.why+' | vecchio: '+x.v+' | id '+x.id;}).join('\n');
      }
      $('irCvRes').addEventListener('click',function(e){
        var b=e.target.closest('button'); if(!b) return; var box=b.closest('.it'), x=bad[+box.getAttribute('data-i')], P=box.querySelector('.props');
        if(b.classList.contains('sr')){
          if(!window.IRYT){P.textContent='Ricerca non disponibile.';return;}
          b.disabled=true; P.textContent='Cerco il video ufficiale…';
          IRYT.find(KEY,x.a,x.t,x.ver).then(function(list){
            list=(list||[]).filter(function(p){return p.id!==x.v;}).slice(0,3);
            if(!list.length){P.textContent='Nessun video ufficiale trovato: prova dalla scheda del brano.';return;}
            P.innerHTML=list.map(function(p,k){return '<div class="prop"><a href="https://www.youtube.com/watch?v='+p.id+'" target="_blank"><img src="https://i.ytimg.com/vi/'+p.id+'/mqdefault.jpg" alt=""></a><div>'+(k===0?'<strong>Consigliato</strong> ':'')+(p.sure?'<span class="sure">✔ sicuramente ufficiale</span>':'')+'<br>'+esc(p.t)+'<br><small>'+esc(p.c)+(p.tags&&p.tags.length?' · '+esc(p.tags.join(', ')):'')+'</small><div class="acts"><a class="button" href="https://www.youtube.com/watch?v='+p.id+'" target="_blank">▶ Guarda</a><button type="button" class="button button-primary use" data-v="'+p.id+'">✔ Usa questo</button></div></div></div>';}).join('');
          }).catch(function(er){P.textContent='Errore: '+er.message;}).then(function(){b.disabled=false;});
        } else if(b.classList.contains('use')){
          b.disabled=true; var fd=new FormData(); fd.append('action','ir_cv_save'); fd.append('nonce',N); fd.append('id',x.id); fd.append('v',b.getAttribute('data-v'));
          fetch(ajaxurl,{method:'POST',credentials:'same-origin',body:fd}).then(function(r){return r.json()}).then(function(j){
            if(!j.success) throw new Error((j.data&&j.data.msg)||'errore');
            P.innerHTML='<span class="ok">✅ Video sostituito. Il vecchio ('+esc(x.v)+') resta salvato nella scheda.</span>'; box.querySelector('.sr').remove();
          }).catch(function(er){b.disabled=false; P.insertAdjacentHTML('beforeend','<p class="why">Errore: '+esc(er.message)+'</p>');});
        }
      });
      $('irCvCopy').addEventListener('click',function(){var t=$('irCvTxt'); t.select(); (navigator.clipboard?navigator.clipboard.writeText(t.value):Promise.reject()).then(function(){$('irCvCopyMsg').textContent='Copiato!';},function(){document.execCommand('copy'); $('irCvCopyMsg').textContent='Copiato!';});});
    })();
    </script>
    <?php
}
