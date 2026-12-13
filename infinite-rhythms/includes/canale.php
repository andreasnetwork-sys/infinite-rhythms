<?php
if (!defined('ABSPATH')) exit;
/* 4.26.28 — 📺 Video dal mio canale (Infinite Rhythms → Video dal mio canale).
   Elenca i video pubblici del canale YouTube di Andrea (@andreasnetwork) con la chiave YouTube già salvata in Impostazioni,
   cerca per parola (es. "Angels") e aggiunge quelli spuntati a una pagina del sito (di solito House Live Party, chiave house-live),
   con titolo, artisti e anno modificabili prima di aggiungere. Salta i video già sul sito e segnala quelli non guardabili in Italia
   o che non si possono vedere fuori da YouTube (regola: i video si vedono dentro il sito). */

define('IR_CH_DEFAULT', 'UCPNk8GmVb8SMoeJEJ-zmMsA'); // @andreasnetwork

add_action('admin_menu', function () {
    add_submenu_page('infinite-rhythms', 'Video dal mio canale', '📺 Video dal mio canale', 'edit_posts', 'ir-canale', 'ir_ch_page');
}, 31);

add_action('wp_ajax_ir_ch_add', function () {
    if (!current_user_can('edit_posts') || !check_ajax_referer('ir_ch', 'n', false)) wp_send_json_error('permesso');
    $g = sanitize_key($_POST['g'] ?? '');
    if (!$g || !ir_page($g)) wp_send_json_error('pagina');
    $rows = json_decode(wp_unslash((string) ($_POST['rows'] ?? '[]')), true);
    if (!is_array($rows)) wp_send_json_error('dati');
    global $wpdb;
    $have = array_flip($wpdb->get_col("SELECT meta_value FROM {$wpdb->postmeta} m JOIN {$wpdb->posts} p ON p.ID=m.post_id WHERE m.meta_key='_ir_youtube' AND p.post_status NOT IN ('trash','auto-draft')"));
    $max = (int) $wpdb->get_var($wpdb->prepare("SELECT MAX(p.menu_order) FROM {$wpdb->posts} p JOIN {$wpdb->postmeta} m ON m.post_id=p.ID AND m.meta_key='_ir_genere' WHERE p.post_type='ir_brano' AND p.post_status NOT IN ('trash','auto-draft') AND m.meta_value=%s", $g));
    $out = [];
    $lr = (ir_is_live_page($g) && function_exists('ir_lr_from_post')) ? ir_lr_from_post() : ''; // 4.26.125: raccolta di Live Party
    foreach (array_slice($rows, 0, 100) as $r) {
        $v = preg_replace('/[^A-Za-z0-9_-]/', '', (string) ($r['v'] ?? ''));
        $t = sanitize_text_field((string) ($r['t'] ?? ''));
        if (strlen($v) !== 11 || $t === '' || isset($have[$v])) continue;
        $y = (int) ($r['y'] ?? 0);
        $id = wp_insert_post(['post_type' => 'ir_brano', 'post_status' => 'publish', 'post_title' => wp_slash($t), 'menu_order' => ++$max, 'meta_input' => [
            '_ir_genere' => $g, '_ir_artista' => wp_slash(sanitize_text_field((string) ($r['a'] ?? ''))), '_ir_anno' => ($y >= 1950 && $y <= 2100) ? (string) $y : '',
            '_ir_youtube' => $v, '_ir_versione' => '', '_ir_curiosita' => '', '_ir_gen_ok' => 'andrea',
            '_ir_ai_check' => ir_is_live_page($g) ? '' : ['Scheda da fare: ✨ Compila con l’IA (o “Aggiorna schede con l’IA”)']]], true);
        if (is_wp_error($id) || !$id) continue;
        if ($lr !== '') update_post_meta($id, '_ir_live_grp', $lr);
        $have[$v] = 1;
        $out[] = ['id' => $id, 't' => $t, 'edit' => get_edit_post_link($id, 'raw')];
    }
    if (function_exists('ir_flush_cache')) ir_flush_cache();
    delete_transient('ir_like_ids');
    wp_send_json_success($out);
});

function ir_ch_page() {
    if (!current_user_can('edit_posts')) return;
    global $wpdb;
    $key = (string) (ir_settings()['yt_key'] ?? '');
    $have = $wpdb->get_col("SELECT meta_value FROM {$wpdb->postmeta} m JOIN {$wpdb->posts} p ON p.ID=m.post_id WHERE m.meta_key='_ir_youtube' AND p.post_status NOT IN ('trash','auto-draft')");
    $pages = [];
    foreach (ir_pages() as $p) if (($p['tipo'] ?? '') === 'genere') $pages[$p['key']] = $p['nome'];
    $def = isset($pages['house-live']) ? 'house-live' : (string) key($pages);
    ?>
    <div class="wrap ir-ch"><h1>📺 Video dal mio canale</h1>
    <style>.ir-ch .card{max-width:900px;padding:14px 18px;margin:12px 0}.ir-ch .row{display:grid;grid-template-columns:28px 120px 1fr;gap:10px;padding:12px 0;border-top:1px solid #eee;align-items:start}
    .ir-ch .row img{width:120px;height:68px;object-fit:cover;border-radius:4px}.ir-ch .row input[type=text],.ir-ch .row input[type=number]{width:100%;margin:2px 0 6px}.ir-ch .row small{color:#666}
    .ir-ch .row.is-off{opacity:.55}.ir-ch .warn{color:#b32d2e;font-weight:600}.ir-ch .ok{color:#1a7f37;font-weight:600}.ir-ch .bar{position:sticky;bottom:0;background:#fff;padding:10px 0;border-top:1px solid #ddd;max-width:900px;display:flex;gap:10px;flex-wrap:wrap;align-items:center}
    .ir-ch .grid2{display:grid;grid-template-columns:1fr 90px;gap:8px}@media(max-width:782px){.ir-ch .row{grid-template-columns:28px 1fr}.ir-ch .row img{grid-column:2;width:100%;height:auto}.ir-ch .row .f{grid-column:1/-1}.ir-ch .bar .button{flex:1}}</style>
    <?php if (!$key): ?><div class="notice notice-warning"><p>Serve la <strong>chiave YouTube</strong>: Impostazioni → 📅 Amarcord → "Chiave YouTube Data API".</p></div><?php endif; ?>
    <div class="card">
      <p>Cerca tra i video pubblici del tuo canale e aggiungi quelli che vuoi a una pagina del sito. Prima di aggiungere puoi correggere titolo, artisti e anno. I video che sono già sul sito non compaiono.</p>
      <p><label>Cerca nel titolo<br><input type="text" id="irChQ" value="Angels" class="regular-text"></label></p>
      <p><label>Aggiungi alla pagina<br><select id="irChG"><?php foreach ($pages as $k => $n) printf('<option value="%s"%s>%s</option>', esc_attr($k), selected($k, $def, false), esc_html($n)); ?></select></label></p>
      <?php if (function_exists('ir_lr_picker')) echo ir_lr_picker('irChG'); // 4.26.125: raccolta di Live Party ?>
      <p><label>Canale (codice) <small>— lascialo così se è il tuo</small><br><input type="text" id="irChC" value="<?php echo esc_attr(IR_CH_DEFAULT); ?>" class="regular-text"></label></p>
      <p><button type="button" class="button button-primary" id="irChGo">🔎 Cerca nel mio canale</button> <span id="irChMsg"></span></p>
    </div>
    <div class="card" id="irChList" hidden></div>
    <div class="bar" id="irChBar" hidden><button type="button" class="button button-primary" id="irChAdd">➕ Aggiungi i video spuntati</button><span id="irChAddMsg"></span></div>
    </div>
    <script>
    (function(){
      var KEY=<?php echo wp_json_encode($key); ?>, HAVE=<?php echo wp_json_encode(array_values(array_unique(array_filter($have)))); ?>, N=<?php echo wp_json_encode(wp_create_nonce('ir_ch')); ?>, B='https://www.googleapis.com/youtube/v3/';
      var $=function(i){return document.getElementById(i)}, esc=function(s){return String(s==null?'':s).replace(/[&<>"]/g,function(c){return {'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;'}[c]})};
      var found=[];
      function get(u){return fetch(B+u+'&key='+encodeURIComponent(KEY)).then(function(r){return r.json()}).then(function(j){if(j.error) throw new Error(j.error.message||'errore YouTube'); return j;});}
      /* "[Angels Of Love] Lil Louis "Woman's Day" live @ Ennenneci 1998" -> artisti "Lil Louis", anno 1998 */
      function guess(title){
        var t=title.replace(/^\s*\[[^\]]*\]\s*/,''), a=t.split(/\s*["“”«]|\s+live\b|\s*@|\s+-\s+|\s+\|\s+/i)[0].trim(), ys=title.match(/\b(19[5-9]\d|20[0-3]\d)\b/g);
        if(!ys){var d=title.match(/\b\d{1,2}[-./]\d{1,2}[-./](\d{2,4})\b/); if(d){var y=+d[1]; ys=[y<100?(y>50?1900+y:2000+y):y];}}
        return {a:a, y:ys?+ys[ys.length-1]:''};
      }
      $('irChGo').addEventListener('click',function(){
        if(!KEY){$('irChMsg').textContent='Manca la chiave YouTube.';return;}
        var ch=$('irChC').value.trim(), q=$('irChQ').value.trim().toLowerCase(), msg=$('irChMsg'), items=[];
        msg.textContent='Leggo i video del canale…'; this.disabled=true; var btn=this;
        var up=ch.indexOf('UC')===0?'UU'+ch.slice(2):ch;
        function page(tok){return get('playlistItems?part=snippet&maxResults=50&playlistId='+encodeURIComponent(up)+(tok?'&pageToken='+tok:'')).then(function(j){
          (j.items||[]).forEach(function(it){var s=it.snippet; if(!s||!s.resourceId) return; items.push({v:s.resourceId.videoId,t:s.title,d:(s.publishedAt||'').slice(0,4),img:(s.thumbnails&&(s.thumbnails.medium||s.thumbnails.default)||{}).url||''});});
          msg.textContent='Leggo i video del canale… '+items.length; return j.nextPageToken&&items.length<1000?page(j.nextPageToken):null;});}
        page('').then(function(){
          found=items.filter(function(x){return HAVE.indexOf(x.v)<0 && (!q || x.t.toLowerCase().indexOf(q)>=0);});
          if(!found.length){msg.textContent='Nessun video nuovo trovato'+(q?' con «'+q+'»':'')+' (su '+items.length+' video pubblici).';return;}
          var ids=found.map(function(x){return x.v}), chunks=[]; for(var i=0;i<ids.length;i+=50) chunks.push(ids.slice(i,i+50));
          return Promise.all(chunks.map(function(c){return get('videos?part=status,contentDetails&id='+c.join(','));})).then(function(rs){
            var st={}; rs.forEach(function(r){(r.items||[]).forEach(function(it){st[it.id]=it;});});
            found.forEach(function(x){var it=st[x.v]||{}, rr=(it.contentDetails||{}).regionRestriction||{};
              x.bad=!it.status?'non trovato':(it.status.embeddable===false?'non si può vedere fuori da YouTube':((rr.blocked||[]).indexOf('IT')>=0||(rr.allowed&&rr.allowed.indexOf('IT')<0)?'bloccato in Italia':''));});
            render(); msg.textContent=found.length+' video nuovi (su '+items.length+' pubblici).';
          });
        }).catch(function(e){msg.textContent='Errore: '+e.message;}).then(function(){btn.disabled=false;});
      });
      function render(){
        var L=$('irChList'); L.hidden=false; $('irChBar').hidden=false;
        L.innerHTML='<p><label><input type="checkbox" id="irChAll"> <strong>Spunta tutti quelli guardabili</strong></label></p>'+found.map(function(x,i){var g=guess(x.t);
          return '<div class="row'+(x.bad?' is-off':'')+'" data-i="'+i+'"><input type="checkbox" class="ck"'+(x.bad?' disabled':'')+'><a href="https://www.youtube.com/watch?v='+x.v+'" target="_blank"><img src="'+esc(x.img)+'" alt=""></a>'+
          '<div class="f"><label><small>Titolo</small><input type="text" class="t" value="'+esc(x.t)+'"></label><div class="grid2"><label><small>Artisti / DJ</small><input type="text" class="a" value="'+esc(g.a)+'"></label><label><small>Anno</small><input type="number" class="y" value="'+esc(g.y)+'" min="1950" max="2100"></label></div>'+
          (x.bad?'<small class="warn">⚠ '+esc(x.bad)+': non si aggiunge</small>':'<small>caricato nel '+esc(x.d)+'</small>')+'</div></div>';}).join('');
        $('irChAll').addEventListener('change',function(){var on=this.checked; L.querySelectorAll('.ck:not([disabled])').forEach(function(c){c.checked=on;});});
      }
      $('irChAdd').addEventListener('click',function(){
        var rows=[]; $('irChList').querySelectorAll('.row').forEach(function(r){if(!r.querySelector('.ck').checked) return; var x=found[+r.getAttribute('data-i')];
          rows.push({v:x.v,t:r.querySelector('.t').value,a:r.querySelector('.a').value,y:r.querySelector('.y').value});});
        var m=$('irChAddMsg'); if(!rows.length){m.textContent='Non hai spuntato niente.';return;}
        if(window.irLrCheck&&!irLrCheck()) return;
        m.textContent='Aggiungo '+rows.length+' video…'; var b=this; b.disabled=true;
        var fd=new FormData(); fd.append('action','ir_ch_add'); fd.append('n',N); fd.append('g',$('irChG').value); if(window.irLrValue) fd.append('lr',irLrValue()); fd.append('rows',JSON.stringify(rows));
        fetch(ajaxurl,{method:'POST',credentials:'same-origin',body:fd}).then(function(r){return r.json()}).then(function(j){
          if(!j.success) throw new Error(j.data||'errore');
          rows.forEach(function(r){HAVE.push(r.v);});
          m.innerHTML=$('irLrPick')&&!$('irLrPick').hidden?'✅ Aggiunti '+j.data.length+' video a Live Party.':'✅ Aggiunti '+j.data.length+' video. Ora apri ogni scheda e premi ✨ Compila con l’IA, oppure usa “Aggiorna schede con l’IA”.';
          $('irChList').querySelectorAll('.row').forEach(function(r){if(r.querySelector('.ck').checked) r.remove();});
        }).catch(function(e){m.textContent='Errore: '+e.message;}).then(function(){b.disabled=false;});
      });
    })();
    </script>
    <?php
}
