<?php
if (!defined('ABSPATH')) exit;
/* 4.26.162 (21/12/2026) — ✏ Correggi dal sito (richiesta di Andrea: "dal sito posso modificare direttamente eventuali titoli?").
   Solo per chi è entrato in WordPress e può modificare i brani: su ogni scheda del sito compare una matita ✏.
   La tocchi e si apre una finestra con tutti i dati del brano (Andrea, 21/12: "anche anno, link del video, immagine e quant'altro"):
   artista, titolo, versione, anno, link del video, pagina, immagine di "Lo sapevi che…", "Lo sapevi che…", ⭐ scelta di Andrea.
   Artista, titolo, versione e anno si aggiornano subito nella scheda; se cambi video, pagina, immagine o curiosità la pagina si ricarica.
   I visitatori non vedono niente (lo script e la matita si scrivono solo per l'amministratore).
   Le maiuscole si sistemano da sole come in ogni salvataggio (maiuscole.php). I live set di Live Party (titolo intero da YouTube) restano esclusi. */

/** 4.26.172: un link di foto "da pagina" diventa il link diretto dell'immagine.
    Wikimedia Commons / Wikipedia (pagina del file o #/media/File:…) → Special:FilePath; Google Immagini (imgurl=) → l'immagine. */
function ir_fe_img_url($u) {
    $u = trim((string) $u);
    if ($u === '' || $u === 'none') return $u;
    if (preg_match('~[?&]imgurl=([^&]+)~', $u, $m)) $u = rawurldecode($m[1]);
    if (preg_match('~(?:wikimedia|wikipedia)\.org/.*?(?:File|Immagine|Image|Datei|Fichier|Archivo):([^?#&/]+)~iu', $u, $m))
        $u = 'https://commons.wikimedia.org/wiki/Special:FilePath/' . rawurlencode(rawurldecode($m[1])) . '?width=1000';
    return esc_url_raw($u);
}

/** 4.26.182: se il link è quello di una pagina web (non della foto), si prende la foto principale della pagina
    (og:image / twitter:image / image_src). Così basta incollare il link della pagina. */
function ir_fe_img_resolve($u) {
    $u = ir_fe_img_url($u);
    if ($u === '' || $u === 'none' || !preg_match('~^https?://~i', $u)) return $u;
    if (preg_match('~\.(jpe?g|png|webp|gif|avif)(\?|#|$)~i', $u) || strpos($u, 'Special:FilePath') !== false) return $u;
    $r = wp_safe_remote_get($u, ['timeout' => 8, 'redirection' => 3, 'limit_response_size' => 800000, 'user-agent' => 'Mozilla/5.0 (Linux; Android 14) AppleWebKit/537.36 Chrome/124 Mobile Safari/537.36']);
    if (is_wp_error($r) || (int) wp_remote_retrieve_response_code($r) >= 400) return $u;
    $ct = (string) wp_remote_retrieve_header($r, 'content-type');
    if (stripos($ct, 'image/') === 0) return $u;
    $h = (string) wp_remote_retrieve_body($r);
    foreach (['~<meta[^>]+(?:property|name)=["\'](?:og:image(?::secure_url)?|twitter:image(?::src)?)["\'][^>]*content=["\']([^"\']+)~i', '~<meta[^>]+content=["\']([^"\']+)["\'][^>]*(?:property|name)=["\'](?:og:image|twitter:image)["\']~i', '~<link[^>]+rel=["\']image_src["\'][^>]*href=["\']([^"\']+)~i'] as $rx) {
        if (preg_match($rx, $h, $m)) { $img = html_entity_decode(trim($m[1]), ENT_QUOTES, 'UTF-8'); if (strpos($img, '//') === 0) $img = 'https:' . $img; elseif (strpos($img, '/') === 0) { $pu = wp_parse_url($u); $img = $pu['scheme'] . '://' . $pu['host'] . $img; } return esc_url_raw(ir_fe_img_url($img)); }
    }
    return $u;
}

/** Il brano dal video YouTube della scheda. */
function ir_fe_post($vid) {
    if (!preg_match('~^[A-Za-z0-9_-]{11}$~', (string) $vid)) return 0;
    $ids = get_posts(['post_type' => 'ir_brano', 'post_status' => ['publish', 'draft', 'pending', 'private', 'future'], 'numberposts' => 1, 'fields' => 'ids',
        'no_found_rows' => true, 'orderby' => 'ID', 'order' => 'ASC', 'meta_query' => [['key' => '_ir_youtube', 'value' => $vid]]]);
    return $ids ? (int) $ids[0] : 0;
}

function ir_fe_check() {
    check_ajax_referer('ir_fe', 'nonce');
    $id = ir_fe_post(sanitize_text_field(wp_unslash($_POST['vid'] ?? '')));
    if (!$id || !current_user_can('edit_post', $id)) wp_send_json_error(['msg' => 'Brano non trovato o non puoi modificarlo.']);
    if (ir_is_live_page((string) get_post_meta($id, '_ir_genere', true))) wp_send_json_error(['msg' => 'I live set di Live Party si correggono dal pannello.']);
    return $id;
}

function ir_fe_reply($id) {
    $a = (string) get_post_meta($id, '_ir_artista', true);
    $t = html_entity_decode(get_post_field('post_title', $id, 'raw'), ENT_QUOTES, 'UTF-8');
    $g = (string) get_post_meta($id, '_ir_genere', true);
    $x = ['a' => $a, 't' => $t, 'g' => $g];
    if (function_exists('ir_case_show')) ir_case_show($x); // come si vede sul sito
    $vid = (string) get_post_meta($id, '_ir_youtube', true);
    $gen = [];
    foreach (ir_genres() as $k => $v) if (!ir_is_live_page($k)) $gen[] = [$k, (string) $v['label']];
    return ['a' => $a, 't' => $t, 'sa' => $x['a'], 'st' => $x['t'], 've' => (string) get_post_meta($id, '_ir_versione', true),
        'y' => (string) get_post_meta($id, '_ir_anno', true), 'v' => $vid ? 'https://www.youtube.com/watch?v=' . $vid : '', 'vid' => $vid,
        'g' => $g, 'gen' => $gen, 'm' => (string) get_post_meta($id, '_ir_cover', true),
        'c' => function_exists('ir_cur_html') ? ir_cur_html(get_post_meta($id, '_ir_curiosita', true)) : (string) get_post_meta($id, '_ir_curiosita', true),
        'cr' => (string) get_post_meta($id, '_ir_curiosita', true), 'nc' => ir_no_cur($g) ? 1 : 0, 'k' => get_post_meta($id, '_ir_scelta', true) ? 1 : 0, 'edit' => get_edit_post_link($id, 'raw')];
}

add_action('wp_ajax_ir_fe_get', function () { wp_send_json_success(ir_fe_reply(ir_fe_check())); });

add_action('wp_ajax_ir_fe_save', function () {
    $id = ir_fe_check();
    $a = sanitize_text_field(wp_unslash($_POST['artista'] ?? ''));
    $t = sanitize_text_field(wp_unslash($_POST['titolo'] ?? ''));
    if ($t === '') wp_send_json_error(['msg' => 'Il titolo non può restare vuoto.']);
    $raw = trim((string) wp_unslash($_POST['anno'] ?? ''));
    if ($raw !== '' && (!preg_match('/^\d{4}$/', $raw) || (int) $raw < 1900 || (int) $raw > (int) gmdate('Y') + 1)) wp_send_json_error(['msg' => 'Scrivi l\'anno con 4 cifre (es. 1987).']);
    $vr = trim((string) wp_unslash($_POST['video'] ?? ''));
    $v = $vr === '' ? '' : ir_youtube_id($vr);
    if ($vr !== '' && $v === '') wp_send_json_error(['msg' => 'Link del video non valido: incolla un link di YouTube.']);
    if ($v === '') wp_send_json_error(['msg' => 'Il video serve: senza, il brano sparisce dal sito.']);
    $cv = ir_fe_img_resolve(wp_unslash($_POST['cover'] ?? ''));
    if ($cv !== '' && !preg_match('~^https?://~i', $cv)) wp_send_json_error(['msg' => 'L\'immagine va scritta come link che inizia con https://']);
    $ng = sanitize_key(wp_unslash($_POST['genere'] ?? ''));
    if ($ng !== '' && (!array_key_exists($ng, ir_genres()) || ir_is_live_page($ng))) $ng = '';

    $GLOBALS['ir_manual_edit'] = true; // scritto a mano: la divisione automatica artista/titolo non lo tocca
    if ($a !== (string) get_post_meta($id, '_ir_artista', true)) update_post_meta($id, '_ir_artista', $a);
    if ($t !== html_entity_decode(get_post_field('post_title', $id, 'raw'), ENT_QUOTES, 'UTF-8')) wp_update_post(['ID' => $id, 'post_title' => wp_slash($t)]);
    update_post_meta($id, '_ir_versione', sanitize_text_field(wp_unslash($_POST['versione'] ?? '')));
    if ($raw === '') delete_post_meta($id, '_ir_anno'); else update_post_meta($id, '_ir_anno', (string) (int) $raw);
    if ($v !== (string) get_post_meta($id, '_ir_youtube', true)) {
        update_post_meta($id, '_ir_youtube', $v);
        delete_post_meta($id, '_ir_yt_prop'); delete_post_meta($id, '_ir_yt_auto'); delete_transient('ir_like_ids');
    }
    if ($cv === '') delete_post_meta($id, '_ir_cover'); else update_post_meta($id, '_ir_cover', $cv);
    if (isset($_POST['cur']) && function_exists('ir_cur_clean')) update_post_meta($id, '_ir_curiosita', ir_cur_clean(wp_unslash($_POST['cur'])));
    if (!empty($_POST['scelta'])) { if (!get_post_meta($id, '_ir_scelta', true)) update_post_meta($id, '_ir_scelta', time()); }
    else delete_post_meta($id, '_ir_scelta');
    $prevG = (string) get_post_meta($id, '_ir_genere', true);
    if ($ng !== '' && $ng !== $prevG) { // come dall'elenco Brani: il brano va in fondo alla nuova pagina
        global $wpdb;
        $max = (int) $wpdb->get_var($wpdb->prepare("SELECT MAX(p.menu_order) FROM {$wpdb->posts} p JOIN {$wpdb->postmeta} m ON m.post_id=p.ID AND m.meta_key='_ir_genere' WHERE p.post_type='ir_brano' AND p.post_status NOT IN ('trash','auto-draft') AND m.meta_value=%s", $ng));
        update_post_meta($id, '_ir_genere', $ng);
        wp_update_post(['ID' => $id, 'menu_order' => $max + 1]);
        if (function_exists('ir_ro_where')) { $pw = ir_ro_where($prevG); $nw = ir_ro_where($ng); if ($prevG !== '' && (!$pw || !$nw || $pw[0] !== $nw[0])) update_post_meta($id, '_ir_gen_ok', 'andrea'); }
        if (function_exists('ir_ro_renumber') && $prevG !== '') ir_ro_renumber($prevG);
    }
    if (function_exists('ir_ro_auto') && ir_ro_auto() && function_exists('ir_ro_fix_one')) ir_ro_fix_one($id);
    clean_post_cache($id);
    if (function_exists('ir_flush_cache')) ir_flush_cache();
    if (function_exists('ir_auto_connected') && ir_auto_connected() && !wp_next_scheduled('ir_auto_cron_once')) wp_schedule_single_event(time() + 120, 'ir_auto_cron_once');
    wp_send_json_success(ir_fe_reply($id));
});

add_action('wp_footer', function () {
    if (is_admin() || !is_user_logged_in() || !current_user_can('edit_posts')) return;
    ?>
<style id="irFeCss">
.ir-card .ir-body{position:relative}
.ir-fe-pen{position:absolute;top:6px;right:6px;z-index:5;width:30px;height:30px;padding:0;border-radius:50%;border:1px solid rgba(255,255,255,.35);background:rgba(10,10,14,.75);color:#fff;font-size:15px;line-height:28px;text-align:center;cursor:pointer}
.ir-fe-pen:hover{background:#10B981;border-color:#10B981}
:is(#irFe,#irFe2,#irFe3){position:fixed;inset:0;z-index:2147483000;display:flex;align-items:center;justify-content:center;background:rgba(0,0,0,.7);padding:16px}
:is(#irFe,#irFe2,#irFe3)[hidden]{display:none !important}
:is(#irFe,#irFe2,#irFe3) .irfe-box{position:relative;width:100%;max-width:420px;background:#16191E;border:1px solid #262A33;border-radius:10px;padding:16px;color:#eee;font:15px/1.4 system-ui,sans-serif;box-sizing:border-box}
:is(#irFe,#irFe2,#irFe3) .irfe-x{position:sticky;top:0;float:right;margin:-4px -4px 0 8px;width:34px;height:34px;padding:0;border-radius:6px;border:1px solid #fff;background:#ff3b3b !important;color:#fff;font-size:18px;line-height:32px;text-align:center;cursor:pointer;z-index:2}
:is(#irFe,#irFe2,#irFe3) h3{padding-right:44px;margin:0 0 10px;font-size:17px;color:#fff}
:is(#irFe,#irFe2,#irFe3) label{display:block;margin:10px 0 4px;font-size:13px;color:#aaa}
:is(#irFe,#irFe2,#irFe3) .irfe-box{max-height:92vh;overflow:auto}
:is(#irFe,#irFe2,#irFe3) input,:is(#irFe,#irFe2,#irFe3) select{width:100%;box-sizing:border-box;padding:10px;border-radius:6px;border:1px solid #333;background:#0D0F12;color:#fff;font-size:16px}
:is(#irFe,#irFe2,#irFe3) .irfe-two{display:flex;gap:8px}:is(#irFe,#irFe2,#irFe3) .irfe-two>div{flex:1;min-width:0}
:is(#irFe,#irFe2,#irFe3) .irfe-cur{min-height:110px;max-height:40vh;overflow:auto;padding:10px;border-radius:6px;border:1px solid #333;background:#0D0F12;color:#fff;font-size:15px;line-height:1.45}
:is(#irFe,#irFe2,#irFe3) .irfe-chk{display:flex;align-items:center;gap:8px;margin-top:12px;color:#eee;font-size:14px}:is(#irFe,#irFe2,#irFe3) .irfe-chk input{width:auto}
:is(#irFe,#irFe2,#irFe3) .irfe-img{display:block;max-width:100%;max-height:90px;margin-top:6px;border-radius:4px}
:is(#irFe,#irFe2,#irFe3) .irfe-prev{margin:10px 0 0;font-size:13px;color:#aaa}
:is(#irFe,#irFe2,#irFe3) .irfe-prev b{color:#fff}
:is(#irFe,#irFe2,#irFe3) .irfe-row{display:flex;gap:8px;margin-top:14px}
:is(#irFe,#irFe2,#irFe3) .irfe-row button{flex:1;padding:11px;border-radius:6px;border:0;font-size:15px;cursor:pointer}
:is(#irFe,#irFe2,#irFe3) .irfe-ok{background:#10B981;color:#fff}
:is(#irFe,#irFe2,#irFe3) .irfe-no{background:#262A33;color:#eee}
:is(#irFe,#irFe2,#irFe3) .irfe-msg{min-height:18px;margin-top:8px;font-size:13px}
:is(#irFe,#irFe2,#irFe3) .irfe-msg.is-err{color:#ff6b6b}
:is(#irFe,#irFe2,#irFe3) .irfe-link{display:block;margin-top:8px;font-size:12px;color:#8ab4f8;text-align:center}
</style>
<script id="irFeJs">(function(){
var U=<?php echo wp_json_encode(admin_url('admin-ajax.php')); ?>,N=<?php echo wp_json_encode(wp_create_nonce('ir_fe')); ?>;
function ajax(act,data){var fd=new FormData();fd.append('action',act);fd.append('nonce',N);for(var k in data)fd.append(k,data[k]);
  return fetch(U,{method:'POST',body:fd,credentials:'same-origin'}).then(function(r){return r.json();});}
function pens(){document.querySelectorAll('.ir-card[data-vid]:not(.ir-card-full)').forEach(function(c){var b=c.querySelector('.ir-body');
  if(!b||b.querySelector('.ir-fe-pen'))return;var p=document.createElement('button');p.type='button';p.className='ir-fe-pen';p.textContent='✏';
  p.title='Modifica il brano';p.setAttribute('aria-label','Modifica il brano');b.appendChild(p);});}
var box,cur=null,old=null;
function $(s){return box.querySelector(s);}
function ui(){if(box)return box;box=document.createElement('div');box.id='irFe';box.hidden=true;
  box.innerHTML='<div class="irfe-box" role="dialog" aria-modal="true" aria-label="Modifica il brano"><button type="button" class="irfe-no irfe-x" aria-label="Chiudi" title="Chiudi">✕</button><h3>✏ Modifica il brano</h3>'+
  '<label for="irFeA">Artista</label><input id="irFeA" type="text" autocomplete="off">'+
  '<label for="irFeT">Titolo</label><input id="irFeT" type="text" autocomplete="off">'+
  '<div class="irfe-two"><div><label for="irFeVe">Versione</label><input id="irFeVe" type="text" autocomplete="off" placeholder="es. Live, Remix"></div>'+
  '<div style="flex:0 0 90px"><label for="irFeY">Anno</label><input id="irFeY" type="text" inputmode="numeric" maxlength="4" autocomplete="off"></div></div>'+
  '<label for="irFeV">Link del video YouTube</label><input id="irFeV" type="url" autocomplete="off">'+
  '<label for="irFeG">Pagina</label><select id="irFeG"></select>'+
  '<div class="irfe-cw"><label for="irFeM">Immagine di «Lo sapevi che…» (link, vuoto = copertina del video)</label><input id="irFeM" type="url" autocomplete="off" placeholder="https://…"><img class="irfe-img" alt="" hidden>'+
  '<label>Lo sapevi che…</label><div id="irFeC" class="irfe-cur" contenteditable="true"></div></div>'+
  '<label class="irfe-chk"><input id="irFeK" type="checkbox"> ⭐ Tra «Le scelte di Andrea»</label>'+
  '<p class="irfe-prev">Artista e titolo: le maiuscole si sistemano da sole.</p>'+
  '<div class="irfe-row"><button type="button" class="irfe-no">Annulla</button><button type="button" class="irfe-ok">Salva</button></div>'+
  '<div class="irfe-msg"></div><a class="irfe-link" href="#" target="_blank" rel="noopener">Apri la scheda completa nel pannello</a></div>';
  document.body.appendChild(box);
  box.addEventListener('click',function(e){if(e.target===box||e.target.closest('.irfe-no'))close();if(e.target.closest('.irfe-ok'))save();});
  box.addEventListener('keydown',function(e){if(e.key==='Escape')close();if(e.key==='Enter'&&e.target.tagName==='INPUT')save();});
  $('#irFeM').addEventListener('input',img);
  return box;}
function img(){if(window.irFeImg)irFeImg($('#irFeM'),{q:function(){return $('#irFeA').value;}});}
function msg(t,err){var m=$('.irfe-msg');m.textContent=t||'';m.classList.toggle('is-err',!!err);}
function close(){if(box)box.hidden=true;cur=null;}
function vals(){return {artista:$('#irFeA').value.trim(),titolo:$('#irFeT').value.trim(),versione:$('#irFeVe').value.trim(),anno:$('#irFeY').value.trim(),
  video:$('#irFeV').value.trim(),genere:$('#irFeG').value,cover:$('#irFeM').value.trim(),cur:$('#irFeC').innerHTML,scelta:$('#irFeK').checked?'1':''};}
function open(card){ui();cur=card;
  $('#irFeA').value=(card.querySelector('.ir-artist')||{}).textContent||'';$('#irFeT').value=(card.querySelector('.ir-ttl')||{}).textContent||'';
  $('.irfe-ok').disabled=true;msg('Carico…');box.hidden=false;
  ajax('ir_fe_get',{vid:card.getAttribute('data-vid')}).then(function(r){if(!r||!r.success){msg((r&&r.data&&r.data.msg)||'Errore.',true);return;}fill(r.data);msg('');$('#irFeA').focus();})
  .catch(function(){msg('Connessione assente, riprova.',true);});}
function fill(d){$('#irFeA').value=d.a;$('#irFeT').value=d.t;$('#irFeVe').value=d.ve;$('#irFeY').value=d.y;$('#irFeV').value=d.v;
  var g=$('#irFeG');g.innerHTML='';d.gen.forEach(function(x){var o=document.createElement('option');o.value=x[0];o.textContent=x[1];if(x[0]===d.g)o.selected=true;g.appendChild(o);});
  $('#irFeM').value=d.m;img();$('#irFeC').innerHTML=d.c;$('.irfe-cw').hidden=!!d.nc;$('#irFeK').checked=!!d.k;$('.irfe-link').href=d.edit;
  $('.irfe-ok').disabled=false;old=vals();old.sa=d.sa;old.st=d.st;old.y0=d.y;}
function swap(vid,oa,ot,d){document.querySelectorAll('.ir-card[data-vid="'+vid+'"]').forEach(function(c){
  c.querySelectorAll('.ir-artist,.ir-ttl,.ir-artist-btn').forEach(function(el){if(el.children.length&&!el.classList.contains('ir-artist-btn'))return;
    var s=el.textContent;if(s===oa)el.textContent=d.sa;else if(s===ot)el.textContent=d.st;});
  var ve=c.querySelector('.ir-ver');if(ve)ve.textContent=d.ve;var y=c.querySelector('.ir-year');if(y)y.textContent=d.y;});}
function save(){if(!cur||!old)return;var ok=$('.irfe-ok');if(ok.disabled)return;var card=cur,vid=card.getAttribute('data-vid'),n=vals();
  if(!n.titolo){msg('Il titolo non può restare vuoto.',true);return;}
  var big=n.video!==old.video||n.genere!==old.genere||n.cover!==old.cover||n.cur!==old.cur||n.scelta!==old.scelta||(n.versione!==old.versione&&!card.querySelector('.ir-ver'))||(n.anno!==old.anno&&!card.querySelector('.ir-year'));
  var oa=old.sa,ot=old.st;ok.disabled=true;msg('Salvo…');
  ajax('ir_fe_save',Object.assign({vid:vid},n)).then(function(r){ok.disabled=false;if(!r||!r.success){msg((r&&r.data&&r.data.msg)||'Errore.',true);return;}
    /* 4.26.213 (Andrea: dopo il salvataggio restare dove si era, in tutte le finestre): la scheda del brano si ridisegna sul posto, senza ricaricare */
    if(big&&window.irTrackUpdate&&irTrackUpdate(vid,r.data)){msg('✅ Salvato');setTimeout(close,700);return;}
    if(big){msg('✅ Salvato, aggiorno la pagina…');setTimeout(function(){window.irFeReload?irFeReload({vid:vid}):location.reload();},600);return;}
    swap(vid,oa,ot,r.data);msg('✅ Salvato');setTimeout(close,700);})
  .catch(function(){ok.disabled=false;msg('Connessione assente, riprova.',true);});}
document.addEventListener('click',function(e){var p=e.target.closest&&e.target.closest('.ir-fe-pen');if(!p)return;
  e.preventDefault();e.stopPropagation();var c=p.closest('.ir-card');if(c)open(c);},true);
pens();new MutationObserver(function(){clearTimeout(pens.t);pens.t=setTimeout(pens,150);}).observe(document.body,{childList:true,subtree:true});
})();</script>
    <?php
}, 99);

/* =====================================================================
   4.26.163 (21/12/2026) — ✏ Testi e biografie dal sito (Andrea: "dammi la possibilità dal sito di poter modificare tutto quello che posso").
   - Pulsante "✏ Testi" in basso a sinistra: elenca i testi che compaiono nella pagina aperta (titolo, sopratitolo, introduzione
     della pagina + le scritte del sito usate lì: Home, pulsanti, fondo pagina…) e li salva come dal pannello Testi.
   - Nella finestra della biografia di un artista: matita per cambiare nome, foto, biografia e curiosità.
   Solo per chi è entrato in WordPress e può modificare; i visitatori non vedono niente.
   ===================================================================== */
function ir_fe_can() { return !is_admin() && is_user_logged_in() && current_user_can('manage_options'); }

add_action('template_redirect', function () { if (ir_fe_can()) $GLOBALS['ir_fe_used'] = []; }, 1);

/** Campi della pagina che si possono cambiare dal sito. */
function ir_fe_page_fields() {
    return ['nome' => 'Nome della pagina (menu)', 'eyebrow' => 'Scritta piccola sopra il titolo', 'a' => 'Titolo (prima parte)', 'b' => 'Titolo (seconda parte, colorata)',
        'lede' => 'Introduzione sotto il titolo', 'cassetta' => 'Etichetta della cassetta', 'desc' => 'Descrizione della cassetta in Home', 'msub' => 'Frase sotto il nome nel menu'];
}

/** 4.26.165: dati in più di pagine speciali (es. le parole del Dizionario), modificabili dal pulsante ✏ della pagina.
    [chiave pagina => [campo => [etichetta, get(), set($v)]]]. Altre pagine si aggiungono col filtro ir_fe_extra. */
function ir_fe_extra() {
    $ex = ['dizionario' => ['diz' => ['Parole del dizionario: una per riga, scritta così → Parola | anni | spiegazione | Generazione: nota (per aggiungerne o cancellarne una più comodamente usa i tasti sulle schede)',
        function () { return (string) (ir_settings()['dizionario'] ?? ''); },
        function ($v) { $s = get_option('ir_settings', []); $s = is_array($s) ? $s : []; $s['dizionario'] = sanitize_textarea_field($v);
            remove_all_filters('sanitize_option_ir_settings'); update_option('ir_settings', $s); }]]];
    return apply_filters('ir_fe_extra', $ex);
}

/** Elemento nascosto dentro la pagina con la pagina aperta e i testi usati (si aggiorna anche cambiando pagina dentro il sito). */
function ir_fe_marker() {
    if (!ir_fe_can() || !isset($GLOBALS['ir_fe_used'])) return '';
    $page = $GLOBALS['ir_cur_page'] ?? null;
    $pk = (is_array($page) && !empty($page['key']) && (ir_page($page['key']) || isset(ir_fe_extra()[$page['key']]))) ? $page['key'] : '';
    return '<div class="ir-fe-keys" hidden data-page="' . esc_attr($pk) . '" data-keys="' . esc_attr(implode(',', array_keys($GLOBALS['ir_fe_snap'] ?? $GLOBALS['ir_fe_used']))) . '"></div>';
}

/** 4.26.166: quali testi del sito compaiono in una finestra aperta (Dedica.txt, Curiosità…): si confrontano le scritte della finestra
    con i testi attuali. Poi si aggiungono i testi "fratelli" (stesso inizio della chiave, es. dd_ per la Dedica), anche quelli che
    non si vedono subito (messaggio di WhatsApp, avvisi, dedica ricevuta). */
function ir_fe_find_keys($texts) {
    if (!is_array($texts)) return [];
    $norm = function ($x) { return trim(preg_replace('~\s+~u', ' ', mb_strtolower(str_replace('*', '', html_entity_decode((string) $x, ENT_QUOTES, 'UTF-8')), 'UTF-8'))); };
    $hay = ' ' . implode(' | ', array_map($norm, array_slice(array_filter($texts, 'is_string'), 0, 400))) . ' ';
    if (mb_strlen($hay) > 60000) $hay = mb_substr($hay, 0, 60000);
    $all = ir_texts(); $defs = [];
    foreach (ir_text_defs() as $items) foreach ($items as $k => $d) $defs[$k] = 1;
    $hit = [];
    foreach ($all as $k => $v) {
        if (!isset($defs[$k])) continue;
        $best = '';
        foreach (preg_split('~\{[a-z_]+\}~', (string) $v) as $ch) { $ch = $norm($ch); if (mb_strlen($ch) > mb_strlen($best)) $best = $ch; }
        if (mb_strlen($best) >= 4 && mb_strpos($hay, $best) !== false && preg_match('~(?<![\\p{L}\\p{N}])' . preg_quote($best, '~') . '(?![\\p{L}\\p{N}])~u', $hay)) $hit[$k] = 1; // parola intera
    }
    $pre = [];
    foreach (array_keys($hit) as $k) { $p = strstr($k, '_', true); if ($p !== false) $pre[$p] = ($pre[$p] ?? 0) + 1; }
    foreach ($pre as $p => $n) if ($n >= 3) foreach (array_keys($defs) as $k) if (strpos($k, $p . '_') === 0) $hit[$k] = 1;
    return array_keys($hit);
}

/** 4.26.174: nomi delle finestre cambiati da Andrea (es. "dedica.txt" → "lettera.txt"): [nome originale minuscolo => nome nuovo]. */
function ir_fe_wt_map() { $m = get_option('ir_win_titles', []); return is_array($m) ? $m : []; }

function ir_fe_admin_check($nonce = 'ir_fe') {
    check_ajax_referer($nonce, 'nonce');
    if (!current_user_can('manage_options')) wp_send_json_error(['msg' => 'Solo l\'amministratore può modificare i testi.']);
}

add_action('wp_ajax_ir_fe_tx_get', function () {
    ir_fe_admin_check();
    $want = array_filter(array_map('sanitize_key', explode(',', (string) wp_unslash($_POST['keys'] ?? ''))));
    if (isset($_POST['texts'])) $want = ir_fe_find_keys(json_decode((string) wp_unslash($_POST['texts']), true)); // 4.26.166: finestra aperta
    $saved = get_option('ir_texts', []); $saved = is_array($saved) ? $saved : [];
    $tx = [];
    foreach (ir_text_defs() as $grp => $items) foreach ($items as $k => $d) {
        if (!in_array($k, $want, true)) continue;
        $tx[] = ['k' => $k, 'l' => $d[0], 'g' => $grp, 'v' => (isset($saved[$k]) && trim($saved[$k]) !== '') ? $saved[$k] : $d[1], 'd' => $d[1]];
    }
    $wt = null; // 4.26.174: nome della finestra (es. dedica.txt) se non è già uno dei testi del sito
    $wo = trim(sanitize_text_field(wp_unslash($_POST['wt'] ?? '')));
    if ($wo !== '') {
        $is = false;
        foreach (ir_texts() as $v) { if (mb_strtolower(trim(str_replace('*', '', (string) $v))) === mb_strtolower($wo)) { $is = true; break; } }
        if (!$is) { $map = ir_fe_wt_map(); $wt = ['o' => $wo, 'v' => $map[mb_strtolower($wo)] ?? $wo]; }
    }
    $pg = [];
    $pk = sanitize_title(wp_unslash($_POST['page'] ?? ''));
    if ($pk !== '' && ($p = ir_page($pk))) foreach (ir_fe_page_fields() as $f => $l) $pg[] = ['k' => $f, 'l' => $l, 'v' => (string) ($p[$f] ?? '')];
    $ex = [];
    foreach ((ir_fe_extra()[$pk] ?? []) as $f => $d) $ex[] = ['k' => $f, 'l' => $d[0], 'v' => (string) call_user_func($d[1])];
    $pname = $pk !== '' && ($p = ir_page($pk)) ? $p['nome'] : ucfirst($pk);
    wp_send_json_success(['wt' => $wt, 'tx' => $tx, 'pg' => $pg, 'ex' => $ex, 'pname' => $pname, 'admin' => admin_url('admin.php?page=ir-impostazioni')]);
});

add_action('wp_ajax_ir_fe_tx_save', function () {
    ir_fe_admin_check();
    $in = json_decode((string) wp_unslash($_POST['tx'] ?? '{}'), true); $in = is_array($in) ? $in : [];
    $defs = [];
    foreach (ir_text_defs() as $items) foreach ($items as $k => $d) $defs[$k] = $d[1];
    $saved = get_option('ir_texts', []); $saved = is_array($saved) ? $saved : [];
    foreach ($in as $k => $v) {
        if (!isset($defs[$k]) || !is_string($v)) continue;
        $v = sanitize_text_field($v);
        if ($v === '' || $v === $defs[$k]) unset($saved[$k]); else $saved[$k] = $v; // vuoto = torna il testo predefinito
    }
    remove_all_filters('sanitize_option_ir_texts');
    update_option('ir_texts', $saved);
    $pk = sanitize_title(wp_unslash($_POST['page'] ?? ''));
    $pin = json_decode((string) wp_unslash($_POST['pg'] ?? '{}'), true);
    if ($pk !== '' && is_array($pin) && $pin) {
        $list = get_option('ir_pages', null);
        if (!is_array($list) || !$list) $list = array_values(ir_pages());
        $fields = ir_fe_page_fields();
        foreach ($list as $i => $p) {
            if (!is_array($p) || ($p['key'] ?? '') !== $pk) continue;
            foreach ($pin as $f => $v) {
                if (!isset($fields[$f]) || !is_string($v)) continue;
                $list[$i][$f] = $f === 'lede' ? sanitize_textarea_field($v) : sanitize_text_field($v);
            }
            if (trim((string) $list[$i]['nome']) === '') $list[$i]['nome'] = $pk;
        }
        remove_all_filters('sanitize_option_ir_pages');
        update_option('ir_pages', $list);
    }
    $wo = trim(sanitize_text_field(wp_unslash($_POST['wto'] ?? '')));
    if ($wo !== '' && isset($_POST['wtn'])) { // 4.26.174: nome della finestra
        $wn = trim(sanitize_text_field(wp_unslash($_POST['wtn'])));
        $map = ir_fe_wt_map(); $k = mb_strtolower($wo);
        if ($wn === '' || $wn === $wo) unset($map[$k]); else $map[$k] = $wn;
        update_option('ir_win_titles', $map, true);
    }
    $xin = json_decode((string) wp_unslash($_POST['ex'] ?? '{}'), true);
    if ($pk !== '' && is_array($xin)) foreach ((ir_fe_extra()[$pk] ?? []) as $f => $d) if (isset($xin[$f]) && is_string($xin[$f])) call_user_func($d[2], $xin[$f]);
    $GLOBALS['ir_pages_dirty'] = true;
    if (function_exists('ir_flush_cache')) ir_flush_cache();
    wp_send_json_success();
});

/* ---------- biografie ---------- */
add_action('wp_ajax_ir_fe_bio_get', function () {
    ir_fe_admin_check();
    $id = (int) ($_POST['id'] ?? 0);
    if (get_post_type($id) !== 'ir_artista' || !current_user_can('edit_post', $id)) wp_send_json_error(['msg' => 'Biografia non trovata.']);
    wp_send_json_success(['n' => html_entity_decode(get_post_field('post_title', $id, 'raw'), ENT_QUOTES, 'UTF-8'), 'b' => wpautop(wp_kses_post(get_post_field('post_content', $id, 'raw'))),
        'c' => wpautop(wp_kses_post((string) get_post_meta($id, '_ir_art_cur', true))), 'f' => (string) get_post_meta($id, '_ir_foto', true),
        'fc' => (string) get_post_meta($id, '_ir_foto_credit', true), 'edit' => get_edit_post_link($id, 'raw')]);
});

add_action('wp_ajax_ir_fe_bio_save', function () {
    ir_fe_admin_check();
    $id = (int) ($_POST['id'] ?? 0);
    if (get_post_type($id) !== 'ir_artista' || !current_user_can('edit_post', $id)) wp_send_json_error(['msg' => 'Biografia non trovata.']);
    $n = sanitize_text_field(wp_unslash($_POST['nome'] ?? ''));
    if ($n === '') wp_send_json_error(['msg' => 'Il nome non può restare vuoto.']);
    $f = ir_fe_img_resolve(wp_unslash($_POST['foto'] ?? ''));
    if ($f !== '' && !preg_match('~^https?://~i', $f)) wp_send_json_error(['msg' => 'La foto va scritta come link che inizia con https://']);
    if ($f === '') delete_post_meta($id, '_ir_foto'); else update_post_meta($id, '_ir_foto', $f);
    update_post_meta($id, '_ir_foto_credit', sanitize_text_field(wp_unslash($_POST['credito'] ?? '')));
    update_post_meta($id, '_ir_art_cur', wp_kses_post(wp_unslash($_POST['cur'] ?? '')));
    wp_update_post(['ID' => $id, 'post_title' => wp_slash($n), 'post_content' => wp_slash(wp_kses_post(wp_unslash($_POST['bio'] ?? '')))]);
    clean_post_cache($id);
    if (function_exists('ir_flush_cache')) ir_flush_cache();
    wp_send_json_success();
});

add_action('wp_footer', function () {
    if (!ir_fe_can()) return;
    ?>
<style id="irFe2Css">
#irFeTxBtn{position:fixed;right:12px;bottom:12px;z-index:2147482000;padding:9px 14px;border-radius:20px;border:1px solid #10B981;background:rgba(10,10,14,.9);color:#fff;font:600 14px/1 system-ui,sans-serif;cursor:pointer}
html.ir-pl-on #irFeTxBtn{left:12px;right:auto;bottom:calc(var(--ir-pl-b,300px) + 12px)}
.ir-fe-hide{display:none !important}
.ir-win-bar:has(.ir-artmodal-x) .ir-fe-winpen{margin-right:56px}
.ir-fe-winpen{margin-left:auto;margin-right:8px;width:32px;height:32px;padding:0;border-radius:50%;border:1px solid #10B981;background:rgba(10,10,14,.85);color:#fff;font-size:15px;line-height:30px;cursor:pointer;flex:0 0 auto}
@media (max-width:760px){ /* 4.26.164: sul telefono tondo a sinistra, sopra la barra in basso (Giochi, Amarcord, Dizionario), alla stessa altezza della freccia "torna su" */
#irFeTxBtn{left:14px;right:auto;bottom:calc(var(--cl-bb,64px) + 40px + env(safe-area-inset-bottom,0px));width:46px;height:46px;padding:0;border-radius:50%;font-size:0;line-height:0}
#irFeTxBtn::before{content:"\270F";font-size:20px;line-height:44px}
html.ir-pl-on #irFeTxBtn{bottom:calc(var(--ir-pl-b,300px) + 12px)}
}
:is(#irFe,#irFe2,#irFe3) .irfe-grp{margin:14px 0 2px;font-size:12px;letter-spacing:.06em;text-transform:uppercase;color:#10B981}
:is(#irFe,#irFe2,#irFe3) textarea{width:100%;box-sizing:border-box;padding:9px 10px;border-radius:6px;border:1px solid #333;background:#0D0F12;color:#fff;font-size:15px;line-height:1.4;resize:vertical;min-height:42px;font-family:system-ui,sans-serif}
:is(#irFe,#irFe2,#irFe3) .irfe-def{display:block;margin-top:3px;font-size:11px;color:#777}
.ir-fe-bio{margin-left:8px;width:30px;height:30px;padding:0;border-radius:50%;border:1px solid rgba(255,255,255,.35);background:rgba(10,10,14,.75);color:#fff;font-size:15px;cursor:pointer;vertical-align:middle}
</style>
<script id="irFe2Js">(function(){
var U=<?php echo wp_json_encode(admin_url('admin-ajax.php')); ?>,N=<?php echo wp_json_encode(wp_create_nonce('ir_fe')); ?>;
function ajax(act,data){var fd=new FormData();fd.append('action',act);fd.append('nonce',N);for(var k in data)fd.append(k,data[k]);
  return fetch(U,{method:'POST',body:fd,credentials:'same-origin'}).then(function(r){return r.json();});}
function esc(s){var d=document.createElement('div');d.textContent=s==null?'':s;return d.innerHTML;}
var box,mode='',ctx=null;
function ui(){if(box)return box;box=document.createElement('div');box.id='irFe2';box.hidden=true;
  box.innerHTML='<div class="irfe-box" role="dialog" aria-modal="true"><button type="button" class="irfe-no irfe-x" aria-label="Chiudi" title="Chiudi">✕</button><h3></h3><div class="irfe-body"></div>'+
  '<div class="irfe-row"><button type="button" class="irfe-no">Annulla</button><button type="button" class="irfe-ok">Salva</button></div>'+
  '<div class="irfe-msg"></div><a class="irfe-link" href="#" target="_blank" rel="noopener">Apri nel pannello</a></div>';
  document.body.appendChild(box);
  box.addEventListener('click',function(e){if(e.target===box||e.target.closest('.irfe-no'))box.hidden=true;if(e.target.closest('.irfe-ok'))save();});
  box.addEventListener('keydown',function(e){if(e.key==='Escape')box.hidden=true;});
  return box;}
function $(s){return box.querySelector(s);}
function msg(t,err){var m=$('.irfe-msg');m.textContent=t||'';m.classList.toggle('is-err',!!err);}
function show(title){ui();$('h3').textContent=title;$('.irfe-body').innerHTML='';$('.irfe-ok').disabled=true;msg('Carico…');box.hidden=false;}
function field(id,l,v,multi,def){return '<label for="'+id+'">'+esc(l)+'</label>'+(multi?'<textarea id="'+id+'" rows="3">'+esc(v)+'</textarea>':'<input id="'+id+'" type="text" autocomplete="off" value="'+esc(v)+'">')+
  (def!=null&&def!==v?'<small class="irfe-def">Predefinito: '+esc(def)+' (svuota per rimetterlo)</small>':'');}
/* testi della pagina */
function winTexts(w){var out=[],seen={};function add(t){t=(t||'').replace(/\s+/g,' ').trim();if(t&&!seen[t]){seen[t]=1;out.push(t);}}
  w.querySelectorAll('*').forEach(function(el){if(el.closest('.ir-fe-winpen'))return;['placeholder','aria-label','title','alt','value'].forEach(function(a){if(el.getAttribute&&el.getAttribute(a)&&!(a==='value'&&/^(INPUT|TEXTAREA)$/.test(el.tagName)))add(el.getAttribute(a));});
    if(!el.children.length)add(el.textContent);else{var d='';el.childNodes.forEach(function(n){if(n.nodeType===3)d+=n.textContent;});add(d);}});
  w.querySelectorAll('[hidden]').forEach(function(el){add(el.textContent);});return out;}
function winTitle(w){var bar=w.querySelector('.ir-win-bar');if(!bar)return null;var sp=bar.querySelector(':scope>span:not(.ir-win-dots)');if(!sp)return null;
  var o=sp.getAttribute('data-ir-wt');if(!o){o='';sp.childNodes.forEach(function(n){if(n.nodeType===3)o+=n.textContent;});o=o.replace(/\s*·\s*$/,'').trim();}return o?{o:o,el:sp}:null;}
function openTx(win){var data,title;
  if(win){var wts=winTitle(win);data={texts:JSON.stringify(winTexts(win)),page:'',wt:wts?wts.o:''};ctx={page:''};title='✏ Testi di questa finestra';}
  else{var ks=document.querySelectorAll('.ir-fe-keys'),mk=ks[ks.length-1];if(!mk){alertMsg();return;}
    ctx={page:mk.getAttribute('data-page')};data={keys:mk.getAttribute('data-keys'),page:ctx.page};title='✏ Testi di questa pagina';}
  mode='tx';show(title);
  ajax('ir_fe_tx_get',data).then(function(r){if(!r||!r.success){msg((r&&r.data&&r.data.msg)||'Errore.',true);return;}
    var h='';if(r.data.wt){ctx.wto=r.data.wt.o;h+='<div class="irfe-grp">Finestra</div>'+field('irFeW','Nome della finestra (in alto, accanto ai tre pallini)',r.data.wt.v);}
    if(r.data.pg.length){h+='<div class="irfe-grp">Pagina «'+esc(r.data.pname)+'»</div>';r.data.pg.forEach(function(x){h+=field('irFeP_'+x.k,x.l,x.v,x.k==='lede');});}
    if(r.data.ex.length){if(!r.data.pg.length)h+='<div class="irfe-grp">Pagina «'+esc(r.data.pname)+'»</div>';r.data.ex.forEach(function(x){h+='<label for="irFeX_'+x.k+'">'+esc(x.l)+'</label><textarea id="irFeX_'+x.k+'" rows="12">'+esc(x.v)+'</textarea>';});}
    var g='';ctx.def={};r.data.tx.forEach(function(x){ctx.def[x.k]=x.d;if(x.g!==g){g=x.g;h+='<div class="irfe-grp">Scritte · '+esc(g)+'</div>';}h+=field('irFeT_'+x.k,x.l,x.v,x.v.length>60,x.d);});
    $('.irfe-body').innerHTML=h||'<p>In questa pagina non ci sono testi da modificare.</p>';$('.irfe-link').href=r.data.admin;
    ctx.old=collect();$('.irfe-ok').disabled=false;msg('');})
  .catch(function(){msg('Connessione assente, riprova.',true);});}
function alertMsg(){show('✏ Testi di questa pagina');msg('In questa pagina non ci sono testi del sito da modificare.',true);}
function collect(){var tx={},pg={};box.querySelectorAll('[id^="irFeT_"]').forEach(function(el){tx[el.id.slice(6)]=el.value;});
  box.querySelectorAll('[id^="irFeP_"]').forEach(function(el){pg[el.id.slice(6)]=el.value;});var ex={};var wf=box.querySelector('#irFeW');box.querySelectorAll('[id^="irFeX_"]').forEach(function(el){ex[el.id.slice(6)]=el.value;});return {tx:tx,pg:pg,ex:ex,wt:wf?wf.value:null};}
function txNorm(t){return String(t==null?'':t).replace(/\s+/g,' ').trim();}
function txSwap(pairs){var miss=0,skip='#irFe,#irFe2,#irFe3,script,style,textarea';
  pairs.forEach(function(p){var o=txNorm(p[0]),n=String(p[1]==null?'':p[1]).trim();if(!o||o===txNorm(n))return;var hit=0;
    document.body.querySelectorAll('*').forEach(function(el){if(el.closest(skip))return;
      ['placeholder','aria-label','title','alt'].forEach(function(a){var v=el.getAttribute(a);if(v&&txNorm(v)===o){el.setAttribute(a,n);hit++;}});
      var tn=[],d='';el.childNodes.forEach(function(c){if(c.nodeType===3){tn.push(c);d+=c.nodeValue;}});
      if(tn.length&&txNorm(d)===o){var lead=(d.match(/^\s*/)||[''])[0],trail=(d.match(/\s*$/)||[''])[0];tn[0].nodeValue=lead+n+trail;for(var i=1;i<tn.length;i++)tn[i].nodeValue='';hit++;}});
    if(!hit)miss++;});
  return !miss;}
/* biografie */
var lastBio=0;
document.addEventListener('click',function(e){var b=e.target.closest&&e.target.closest('[data-bio]');if(b)lastBio=parseInt(b.getAttribute('data-bio'),10)||0;},true);
function bioPen(){var t=document.getElementById('irArtTitle');if(!t||!lastBio||t.querySelector('.ir-fe-bio'))return;
  var p=document.createElement('button');p.type='button';p.className='ir-fe-bio';p.textContent='✏';p.title='Modifica la biografia';p.setAttribute('data-fe-bio',lastBio);t.appendChild(p);}
function openBio(id){ctx={id:id};mode='bio';show('✏ Biografia');
  ajax('ir_fe_bio_get',{id:id}).then(function(r){if(!r||!r.success){msg((r&&r.data&&r.data.msg)||'Errore.',true);return;}var d=r.data;
    $('.irfe-body').innerHTML=field('irFeBn','Nome',d.n)+field('irFeBf','Foto (link, solo immagini con licenza libera)',d.f)+field('irFeBfc','Autore e licenza della foto',d.fc)+
      '<label>Biografia</label><div id="irFeBb" class="irfe-cur" contenteditable="true"></div><label>Curiosità</label><div id="irFeBc" class="irfe-cur" contenteditable="true"></div>';
    $('#irFeBb').innerHTML=d.b;if(window.irFeImg)irFeImg($('#irFeBf'),{q:function(){return $('#irFeBn').value;},cred:$('#irFeBfc')});$('#irFeBc').innerHTML=d.c;$('.irfe-link').href=d.edit;$('.irfe-ok').disabled=false;msg('');})
  .catch(function(){msg('Connessione assente, riprova.',true);});}
function save(){var ok=$('.irfe-ok');if(ok.disabled)return;var req;
  if(mode==='tx'){var n=collect(),tx={},pg={},ch=0;for(var k in n.tx)if(n.tx[k]!==ctx.old.tx[k]){tx[k]=n.tx[k];ch++;}for(k in n.pg)if(n.pg[k]!==ctx.old.pg[k]){pg[k]=n.pg[k];ch++;}var ex={};for(k in n.ex)if(n.ex[k]!==ctx.old.ex[k]){ex[k]=n.ex[k];ch++;}var wtf=$('#irFeW'),wtn=null;if(wtf&&wtf.value!==ctx.old.wt){wtn=wtf.value.trim();ch++;}
    if(!ch){box.hidden=true;return;}var dt={tx:JSON.stringify(tx),pg:JSON.stringify(pg),ex:JSON.stringify(ex),page:ctx.page};if(wtn!==null){dt.wto=ctx.wto;dt.wtn=wtn;}req=ajax('ir_fe_tx_save',dt);}
  else if(mode==='bio'){if(!$('#irFeBn').value.trim()){msg('Il nome non può restare vuoto.',true);return;}
    req=ajax('ir_fe_bio_save',{id:ctx.id,nome:$('#irFeBn').value.trim(),foto:$('#irFeBf').value.trim(),credito:$('#irFeBfc').value.trim(),bio:$('#irFeBb').innerHTML,cur:$('#irFeBc').innerHTML});}
  else return;
  ok.disabled=true;msg('Salvo…');
  var sm=mode,pairs=[];
  if(sm==='tx'){var D0=ctx.def||{};for(var k2 in tx){var ov=ctx.old.tx[k2]!==''?ctx.old.tx[k2]:(D0[k2]||''),nv=tx[k2]!==''?tx[k2]:(D0[k2]||'');pairs.push([ov,nv]);}
    for(k2 in pg)pairs.push([ctx.old.pg[k2],pg[k2]]);if(wtn!==null)pairs.push([ctx.wto,wtn]);}
  req.then(function(r){ok.disabled=false;if(!r||!r.success){msg((r&&r.data&&r.data.msg)||'Errore.',true);return;}
    /* 4.26.213 (Andrea: "deve tornare precisamente sulla finestra… e così per tutte le altre finestre"): niente ricarica.
       Testi: le scritte cambiate si sostituiscono sul posto. Biografia: la finestra si riempie di nuovo. Solo se una scritta non si trova si ricarica come prima. */
    if(sm==='tx'&&!Object.keys(ex||{}).length&&txSwap(pairs)){msg('✅ Salvato');setTimeout(function(){box.hidden=true;},600);return;}
    if(sm==='bio'&&window.irBioReload){irBioReload(ctx.id,$('#irFeBn').value.trim());msg('✅ Salvato');setTimeout(function(){box.hidden=true;},600);return;}
    msg('✅ Salvato, aggiorno la pagina…');setTimeout(function(){window.irFeReload?irFeReload({}):location.reload();},600);})
  .catch(function(){ok.disabled=false;msg('Connessione assente, riprova.',true);});}
document.addEventListener('click',function(e){var b=e.target.closest&&e.target.closest('#irFeTxBtn,.ir-fe-bio');if(!b)return;e.preventDefault();e.stopPropagation();
  if(b.id==='irFeTxBtn')openTx(null);else openBio(parseInt(b.getAttribute('data-fe-bio'),10));},true);
function openWin(){var all=document.querySelectorAll('.ir-win,[role="dialog"][aria-modal="true"]');
  for(var i=all.length-1;i>=0;i--){var w=all[i];if(w.closest('#irFe,#irFe2'))continue;if(w.getAttribute('role')==='dialog'){var iw=w.querySelector('.ir-win');if(iw)continue;}
    var r=w.getBoundingClientRect();if(!r.width||!r.height)continue;var fx=w.closest('.ir-fixed,[role="dialog"]');if(!fx)continue;if(fx.hidden||getComputedStyle(fx).display==='none'||getComputedStyle(fx).visibility==='hidden')continue;return w;}
  return null;}
function winCheck(){var w=openWin();tb.classList.toggle('ir-fe-hide',!!w);if(!w)return;
  if(w.querySelector('#irArtTitle')||w.closest('[aria-labelledby="irArtTitle"]')||w.querySelector('.ir-fe-winpen'))return;var bar=w.querySelector('.ir-win-bar');if(!bar)return;
  var p=document.createElement('button');p.type='button';p.className='ir-fe-winpen';p.textContent='✏';p.title='Modifica i testi di questa finestra';p.setAttribute('aria-label','Modifica i testi di questa finestra');
  var x=bar.querySelector('.ir-win-x,.ir-artmodal-x');if(x)bar.insertBefore(p,x);else bar.appendChild(p);}
document.addEventListener('click',function(e){var b=e.target.closest&&e.target.closest('.ir-fe-winpen');if(!b)return;e.preventDefault();e.stopPropagation();openTx(b.closest('.ir-win')||b.closest('[role="dialog"]'));},true);
var tb=document.createElement('button');tb.type='button';tb.id='irFeTxBtn';tb.textContent='✏ Testi';tb.title='Modifica i testi di questa pagina';tb.setAttribute('aria-label','Modifica i testi di questa pagina');document.body.appendChild(tb);
new MutationObserver(function(){if(bioPen.t)return;bioPen.t=setTimeout(function(){bioPen.t=0;bioPen();winCheck();},150);}).observe(document.body,{childList:true,subtree:true,attributes:true,attributeFilter:['hidden','class','style','open']});
winCheck();
})();</script>
    <?php
}, 100);

/* 4.26.167 (21/12/2026) — Entrare in WordPress dalla web app (Andrea: "la matita fammela apparire anche dalla web app").
   La web app installata sul telefono non ha la barra degli indirizzi, e su alcuni telefoni non condivide l'accesso con il browser:
   così la matita non compare. Accesso nascosto: tieni premuta per 2 secondi la scritta © in fondo a qualunque pagina → si apre
   la pagina di accesso di WordPress dentro la web app e poi si torna dove eri. I visitatori non vedono niente di nuovo. */
add_action('wp_footer', function () {
    if (is_admin() || is_user_logged_in()) return;
    ?>
<script id="irFeLogin">(function(){var L=<?php echo wp_json_encode(wp_login_url()); ?>,t=0;
function go(){location.href=L+(L.indexOf('?')<0?'?':'&')+'redirect_to='+encodeURIComponent(location.href);}
function down(e){var c=e.target.closest&&e.target.closest('.ir-copy');if(!c)return;clearTimeout(t);t=setTimeout(go,2000);}
function up(){clearTimeout(t);}
document.addEventListener('pointerdown',down);['pointerup','pointercancel','scroll'].forEach(function(n){document.addEventListener(n,up,true);});
document.addEventListener('contextmenu',function(e){if(e.target.closest&&e.target.closest('.ir-copy'))e.preventDefault();});
})();</script>
<style>.ir-copy{-webkit-user-select:none;user-select:none;-webkit-touch-callout:none}</style>
    <?php
}, 101);

/* =====================================================================
   4.26.169 (21/12/2026) — Dizionario: aggiungere, modificare e cancellare le parole dal sito (Andrea: "dammi la possibilità
   direttamente dal sito di cancellare o aggiungere parole al dizionario"). Solo amministratore.
   Sulle schede: ✏ (modifica) e 🗑 (cancella, con conferma); sopra l'elenco: "＋ Aggiungi una parola".
   Le parole restano in ir_settings['dizionario'], una riga ciascuna nel formato della 4.26.168
   "Parola | anni | spiegazione | Generazione: nota"; la foto scelta in ir_settings['diz_foto'][ir_diz_key(parola)].
   ===================================================================== */
/** Le righe vere del dizionario: [n° della scheda => n° della riga], più tutte le righe. */
function ir_fe_diz_lines() {
    $raw = (string) (ir_settings()['dizionario'] ?? '');
    $lines = preg_split('~\r?\n~', $raw); $map = [];
    foreach ($lines as $li => $line) if (function_exists('ir_diz_parse') && ir_diz_parse($line)) $map[] = $li;
    return [$lines, $map];
}
function ir_fe_diz_clean($v) { return trim(str_replace('|', '/', preg_replace('~\s+~u', ' ', sanitize_text_field(wp_unslash((string) $v))))); }
function ir_fe_diz_store($lines, $foto, $cred = null) {
    $s = get_option('ir_settings', []); $s = is_array($s) ? $s : [];
    $s['dizionario'] = implode("\n", array_values(array_filter($lines, function ($l) { return trim($l) !== ''; })));
    $s['diz_foto'] = $foto;
    if (is_array($cred)) $s['diz_foto_cred'] = $cred;
    remove_all_filters('sanitize_option_ir_settings');
    global $wpdb; $GLOBALS['ir_fe_dberr'] = ''; $wpdb->last_error = '';
    $GLOBALS['ir_fe_sterr'] = update_option('ir_settings', $s) ? '' : ($wpdb->last_error ?: 'non scritto');
    if ($GLOBALS['ir_fe_sterr'] !== '' && function_exists('ir_ss_bad_keys')) { $bk = ir_ss_bad_keys(ir_ss_fix($s)); $GLOBALS['ir_fe_sterr'] .= ' [tabella: ' . ir_ss_charset() . ($bk ? '; parti rifiutate: ' . implode(', ', $bk) : '') . ']'; } // 4.26.192
    // 4.26.190: foto e autori anche in opzioni separate, non caricate in automatico (sono quelle che contano)
    if (get_option('ir_diz_foto', null) === null) add_option('ir_diz_foto', $foto, '', 'no'); else update_option('ir_diz_foto', $foto, false);
    if ($wpdb->last_error) $GLOBALS['ir_fe_dberr'] = $wpdb->last_error;
    if (is_array($cred)) { if (get_option('ir_diz_foto_cred', null) === null) add_option('ir_diz_foto_cred', $cred, '', 'no'); else update_option('ir_diz_foto_cred', $cred, false); }
    $GLOBALS['ir_pages_dirty'] = true;
    if (function_exists('ir_flush_cache')) ir_flush_cache();
}
/** 4.26.202: il resto della scheda (temi, frase simbolo, retroscena, come lo vedevamo, voci collegate, canzone) salvato da Andrea. */
function ir_fe_diz_extra_save($k, $ex, $old = '') {
    $all = get_option('ir_diz_extra', null); $had = is_array($all); $all = $had ? $all : [];
    if ($old !== '' && $old !== $k) unset($all[$old]);
    if (is_array($ex)) $all[$k] = $ex; else unset($all[$k]);
    if (!$had) add_option('ir_diz_extra', $all, '', 'no'); else update_option('ir_diz_extra', $all, false);
}
/** 4.26.205: le scene della scheda, mandate dalla finestra come elenco JSON [{t, d, f, fc, y, q, k}]. */
function ir_fe_sc_parse($json) {
    $in = json_decode((string) $json, true); $out = [];
    foreach ((array) $in as $sc) {
        if (!is_array($sc)) continue;
        $t = function ($v) { return trim(preg_replace('~\s+~u', ' ', sanitize_text_field((string) $v))); };
        $y = function_exists('ir_youtube_id') ? (string) ir_youtube_id((string) ($sc['y'] ?? '')) : '';
        $it = ['t' => $t($sc['t'] ?? ''), 'd' => $t($sc['d'] ?? ''), 'f' => $t($sc['f'] ?? ''), 'fc' => $t($sc['fc'] ?? ''), 'y' => $y, 'q' => $t($sc['q'] ?? ''), 'k' => sanitize_key($sc['k'] ?? '')];
        if ($it['t'] !== '' || $it['y'] !== '' || $it['d'] !== '') $out[] = $it;
    }
    return array_slice($out, 0, 30);
}
function ir_fe_diz_extra_read() {
    $x = json_decode(wp_unslash((string) ($_POST['ex'] ?? '')), true);
    if (!is_array($x)) return null;
    $t = function ($v) { return trim(preg_replace('~\s+~u', ' ', sanitize_text_field((string) $v))); };
    $temi = function_exists('ir_diz_temi') ? array_keys(ir_diz_temi()) : [];
    $v = array_values(array_filter(array_map($t, preg_split('~[;\n]+~u', (string) ($x['v'] ?? ''))), 'strlen'));
    return ['t' => array_values(array_intersect(array_map('sanitize_key', (array) ($x['t'] ?? [])), $temi)), 'f' => $t($x['f'] ?? ''), 'fc' => $t($x['fc'] ?? ''),
        'r' => $t($x['r'] ?? ''), 'c' => $t($x['c'] ?? ''), 'v' => array_slice($v, 0, 12), 'b' => $t($x['b'] ?? ''),
        'y' => function_exists('ir_youtube_id') ? (string) ir_youtube_id((string) ($x['y'] ?? '')) : '', // 4.26.204: sigla, sketch o scena
        'yk' => in_array($x['yk'] ?? '', ['sigla', 'sketch', 'video'], true) ? $x['yk'] : '', 'yq' => $t($x['yq'] ?? ''), 'yt' => $t($x['yt'] ?? ''), 'yp' => preg_match('~^\d{1,3}$~', (string) ($x['yp'] ?? '')) ? (string) $x['yp'] : '', 'sc' => ir_fe_sc_parse((string) ($x['sc'] ?? ''))];
}
/** La scheda n° $i, controllando che sia proprio quella parola (se nel frattempo l'elenco è cambiato, si ferma). */
function ir_fe_diz_find($i, $w) {
    list($lines, $map) = ir_fe_diz_lines();
    if (!isset($map[$i])) wp_send_json_error(['msg' => 'Parola non trovata: ricarica la pagina e riprova.']);
    $e = ir_diz_parse($lines[$map[$i]])[0];
    if (trim($w) !== '' && mb_strtolower($e['w']) !== mb_strtolower(trim($w))) wp_send_json_error(['msg' => 'L\'elenco è cambiato: ricarica la pagina e riprova.']);
    return [$lines, $map[$i], $e];
}

/* 4.26.204: sigle e sketch dell'Enciclopop. La ricerca su YouTube parte dal server del sito con la chiave YouTube del pannello
   (il cloud di Claude non raggiunge YouTube): solo video che si possono vedere dentro il sito, prima quelli in alta qualità
   e dei canali ufficiali, poi i più visti. Andrea guarda le anteprime e sceglie. */
function ir_fe_yt_official($ch) { return (bool) preg_match('~\b(rai|mediaset|canale ?5|italia ?1|rete ?4|la7|titanus|cecchi gori|medusa|minerva|filmauro|rti|warner|ufficiale|official|vevo|cineteca|istituto luce)\b~i', (string) $ch); }
add_action('wp_ajax_ir_fe_ytfind', function () {
    ir_fe_admin_check();
    $q = trim(sanitize_text_field(wp_unslash($_POST['q'] ?? '')));
    if ($q === '') wp_send_json_error(['msg' => 'Scrivi cosa cercare.']);
    $key = trim((string) (ir_settings()['yt_key'] ?? ''));
    if ($key === '') wp_send_json_error(['msg' => 'Manca la chiave YouTube: la trovi nel pannello del plugin, in Impostazioni (Chiave YouTube Data API). Intanto puoi incollare il link del video.']);
    $ck = 'ir_ytf_' . md5(mb_strtolower($q));
    if (is_array($hit = get_transient($ck))) wp_send_json_success(['list' => $hit]);
    $hc = (int) get_transient('ir_ytf_hour'); if ($hc >= 60) wp_send_json_error(['msg' => 'Troppe ricerche in un’ora: riprova più tardi (protegge la chiave YouTube).']);
    set_transient('ir_ytf_hour', $hc + 1, HOUR_IN_SECONDS);
    $r = wp_remote_get('https://www.googleapis.com/youtube/v3/search?' . http_build_query(['part' => 'snippet', 'type' => 'video', 'videoEmbeddable' => 'true', 'maxResults' => 12, 'q' => $q, 'regionCode' => 'IT', 'relevanceLanguage' => 'it', 'key' => $key]), ['timeout' => 12]);
    if (is_wp_error($r)) wp_send_json_error(['msg' => 'YouTube non risponde, riprova.']);
    $j = json_decode(wp_remote_retrieve_body($r), true);
    if (!empty($j['error'])) wp_send_json_error(['msg' => 'YouTube: ' . sanitize_text_field((string) ($j['error']['message'] ?? 'errore'))]);
    $ids = [];
    foreach ((array) ($j['items'] ?? []) as $it) if (!empty($it['id']['videoId'])) $ids[] = $it['id']['videoId'];
    if (!$ids) wp_send_json_success(['list' => []]);
    $r = wp_remote_get('https://www.googleapis.com/youtube/v3/videos?' . http_build_query(['part' => 'snippet,contentDetails,statistics,status', 'id' => implode(',', $ids), 'key' => $key]), ['timeout' => 12]);
    $v = is_wp_error($r) ? [] : (array) (json_decode(wp_remote_retrieve_body($r), true)['items'] ?? []);
    $out = [];
    foreach ($v as $it) {
        if (empty($it['status']['embeddable'])) continue;
        $rr = (array) ($it['contentDetails']['regionRestriction'] ?? []);
        if ((isset($rr['blocked']) && in_array('IT', (array) $rr['blocked'], true)) || (isset($rr['allowed']) && !in_array('IT', (array) $rr['allowed'], true))) continue;
        $ch = (string) ($it['snippet']['channelTitle'] ?? '');
        $d = (string) ($it['contentDetails']['duration'] ?? '');
        $sec = preg_match('~PT(?:(\d+)H)?(?:(\d+)M)?(?:(\d+)S)?~', $d, $m) ? ((int) ($m[1] ?? 0)) * 3600 + ((int) ($m[2] ?? 0)) * 60 + (int) ($m[3] ?? 0) : 0;
        $out[] = ['id' => (string) $it['id'], 't' => html_entity_decode((string) ($it['snippet']['title'] ?? ''), ENT_QUOTES, 'UTF-8'), 'ch' => $ch,
            'hd' => ($it['contentDetails']['definition'] ?? '') === 'hd', 'uff' => ir_fe_yt_official($ch), 'n' => (int) ($it['statistics']['viewCount'] ?? 0),
            'dur' => $sec ? ($sec >= 3600 ? floor($sec / 3600) . ':' . sprintf('%02d', floor($sec / 60) % 60) : floor($sec / 60)) . ':' . sprintf('%02d', $sec % 60) : ''];
    }
    usort($out, function ($a, $b) { return [$b['uff'], $b['hd'], $b['n']] <=> [$a['uff'], $a['hd'], $a['n']]; });
    $out = array_slice($out, 0, 8);
    set_transient($ck, $out, 3 * DAY_IN_SECONDS);
    wp_send_json_success(['list' => $out]);
});
/* 4.26.204: salva il video scelto su una scheda (senza toccare il resto della scheda) */
add_action('wp_ajax_ir_fe_ytset', function () {
    ir_fe_admin_check();
    $w = sanitize_text_field(wp_unslash($_POST['w'] ?? ''));
    if ($w === '' || !function_exists('ir_diz_extra')) wp_send_json_error(['msg' => 'Voce non trovata.']);
    $y = function_exists('ir_youtube_id') ? (string) ir_youtube_id((string) wp_unslash($_POST['y'] ?? '')) : '';
    $ex = ir_diz_extra($w); $k = ir_diz_key($w);
    $raw = (array) (ir_diz_extra_all()[$k] ?? []);
    $ex['t'] = array_values(array_diff($ex['t'], ['sigle', 'sketch']));
    if (!empty($_POST['add'])) { // 4.26.205: una scena in più, con il suo titolo
        if ($y === '') wp_send_json_error(['msg' => 'Video non valido.']);
        foreach ($ex['sc'] as $sc) if ($sc['y'] === $y) wp_send_json_error(['msg' => 'Questa scena c’è già.']);
        $ex['sc'][] = ['t' => sanitize_text_field(wp_unslash($_POST['t'] ?? '')), 'd' => sanitize_text_field(wp_unslash($_POST['d'] ?? '')), 'f' => '', 'fc' => '', 'y' => $y, 'q' => '', 'k' => ''];
        if ($ex['yq'] === '' && !empty($raw['yq'])) $ex['yq'] = (string) $raw['yq'];
        ir_fe_diz_extra_save($k, $ex);
        if (function_exists('ir_flush_cache')) ir_flush_cache();
        wp_send_json_success(['id' => 'diz-' . sanitize_title($w)]);
    }
    // 4.26.215: modifica veloce dalla scheda: titolo del pulsante (si = indice della scena, oppure "main" per il video della scheda) e scena da togliere
    if (isset($_POST['st'])) {
        $st = trim(preg_replace('~\s+~u', ' ', sanitize_text_field(wp_unslash((string) $_POST['st']))));
        $si = (string) ($_POST['si'] ?? '');
        if ($si === 'main') $ex['yt'] = $st;
        else { $si = (int) $si; if (!isset($ex['sc'][$si])) wp_send_json_error(['msg' => 'Video non trovato: ricarica la pagina.']); if ($st === '') wp_send_json_error(['msg' => 'Scrivi un titolo.']); $ex['sc'][$si]['t'] = $st; }
        if ($ex['yq'] === '' && !empty($raw['yq'])) $ex['yq'] = (string) $raw['yq'];
        ir_fe_diz_extra_save($k, $ex);
        if (function_exists('ir_flush_cache')) ir_flush_cache();
        wp_send_json_success(['id' => 'diz-' . sanitize_title($w)]);
    }
    // 4.26.216: ordine dei video della scheda. ord = ["main", "0", "2", …]: "main" è il video della scheda, i numeri sono i video aggiunti
    if (isset($_POST['ord'])) {
        $ord = json_decode(wp_unslash((string) $_POST['ord']), true); $ord = is_array($ord) ? array_map('strval', $ord) : [];
        $want = array_map('strval', array_keys($ex['sc'])); if ($ex['y'] !== '') $want[] = 'main';
        $a1 = $ord; $a2 = $want; sort($a1); sort($a2);
        if ($a1 !== $a2) wp_send_json_error(['msg' => 'L’elenco è cambiato: ricarica la pagina e riprova.']);
        $nsc = []; $yp = '';
        foreach ($ord as $tk) { if ($tk === 'main') { $yp = (string) count($nsc); continue; } $nsc[] = $ex['sc'][(int) $tk]; }
        $ex['sc'] = $nsc; $ex['yp'] = $yp;
        if ($ex['yq'] === '' && !empty($raw['yq'])) $ex['yq'] = (string) $raw['yq'];
        ir_fe_diz_extra_save($k, $ex);
        if (function_exists('ir_flush_cache')) ir_flush_cache();
        wp_send_json_success(['id' => 'diz-' . sanitize_title($w)]);
    }
    if (!empty($_POST['sdel']) && (string) ($_POST['si'] ?? '') === 'main') { // il video della scheda
        $ex['y'] = ''; $ex['yt'] = ''; $ex['yp'] = '';
        ir_fe_diz_extra_save($k, $ex);
        if (function_exists('ir_flush_cache')) ir_flush_cache();
        wp_send_json_success(['id' => 'diz-' . sanitize_title($w)]);
    }
    if (!empty($_POST['sdel'])) {
        $si = (int) ($_POST['si'] ?? -1);
        if (!isset($ex['sc'][$si])) wp_send_json_error(['msg' => 'Video non trovato: ricarica la pagina.']);
        array_splice($ex['sc'], $si, 1);
        if ($ex['yq'] === '' && !empty($raw['yq'])) $ex['yq'] = (string) $raw['yq'];
        ir_fe_diz_extra_save($k, $ex);
        if (function_exists('ir_flush_cache')) ir_flush_cache();
        wp_send_json_success(['id' => 'diz-' . sanitize_title($w)]);
    }
    if ((string) ($_POST['si'] ?? '') === 'main') { // 4.26.216: il video della scheda, scelto dall'elenco
        $ex['y'] = $y; if ($ex['yk'] === '') $ex['yk'] = 'video';
        if ($ex['yq'] === '' && !empty($raw['yq'])) $ex['yq'] = (string) $raw['yq'];
        ir_fe_diz_extra_save($k, $ex);
        if (function_exists('ir_flush_cache')) ir_flush_cache();
        wp_send_json_success(['id' => 'diz-' . sanitize_title($w)]);
    }
    if (isset($_POST['si']) && $_POST['si'] !== '') { // 4.26.205: il video di una delle scene
        $si = (int) $_POST['si'];
        if (!isset($ex['sc'][$si])) wp_send_json_error(['msg' => 'Scena non trovata: ricarica la pagina.']);
        $ex['sc'][$si]['y'] = $y;
        if ($ex['yq'] === '' && !empty($raw['yq'])) $ex['yq'] = (string) $raw['yq'];
        ir_fe_diz_extra_save($k, $ex);
        if (function_exists('ir_flush_cache')) ir_flush_cache();
        wp_send_json_success(['id' => 'diz-' . sanitize_title($w)]);
    }
    $ex['y'] = $y;
    $yk = sanitize_key($_POST['yk'] ?? ''); if (in_array($yk, ['sigla', 'sketch', 'video'], true)) $ex['yk'] = $yk;
    if ($ex['yq'] === '' && !empty($raw['yq'])) $ex['yq'] = (string) $raw['yq'];
    ir_fe_diz_extra_save($k, $ex);
    if (function_exists('ir_flush_cache')) ir_flush_cache();
    wp_send_json_success(['id' => 'diz-' . sanitize_title($w)]);
});

add_action('wp_ajax_ir_fe_diz', function () {
    ir_fe_admin_check();
    if (!function_exists('ir_diz_parse')) wp_send_json_error(['msg' => 'Dizionario non disponibile.']);
    $op = sanitize_key($_POST['op'] ?? '');
    $i = (int) ($_POST['i'] ?? -1); $ow = sanitize_text_field(wp_unslash($_POST['old'] ?? ''));
    $foto = (array) (ir_settings()['diz_foto'] ?? []);
    if ($op === 'get') {
        list(, , $e) = ir_fe_diz_find($i, $ow);
        $k = ir_diz_key($e['w']);
        $ex = function_exists('ir_diz_extra') ? ir_diz_extra($e['w']) : [];
        if ($ex) $ex['v'] = implode('; ', $ex['v']);
        wp_send_json_success(['ex' => $ex, 'decs' => $e['decs'], 'w' => $e['w'], 'ep' => $e['ep'], 'd' => $e['d'], 'gl' => $e['gl'] === 'Chi c’era' ? '' : $e['gl'], 'gt' => $e['gt'], 'f' => (string) ($foto[$k] ?? ''), 'fc' => (string) ((ir_settings()['diz_foto_cred'][$k]['c'] ?? '')), 'fs' => (string) ((ir_settings()['diz_foto_cred'][$k]['s'] ?? ''))]);
    }
    if ($op === 'del') {
        list($lines, $li, $e) = ir_fe_diz_find($i, $ow);
        unset($lines[$li]); unset($foto[ir_diz_key($e['w'])]);
        $cred = (array) (ir_settings()['diz_foto_cred'] ?? []); unset($cred[ir_diz_key($e['w'])]);
        ir_fe_diz_store($lines, $foto, $cred);
        if (is_array(get_option('ir_diz_extra', null))) ir_fe_diz_extra_save(ir_diz_key($e['w']), null);
        wp_send_json_success(['msg' => 'Cancellata «' . $e['w'] . '».']);
    }
    if ($op === 'add' || $op === 'edit') {
        $w = ir_fe_diz_clean($_POST['w'] ?? ''); $d = ir_fe_diz_clean($_POST['d'] ?? '');
        if ($w === '' || $d === '') wp_send_json_error(['msg' => 'Servono almeno la parola e la spiegazione.']);
        $w = str_replace(':', ' ', $w);
        $ep = preg_replace('~\b(anni|anno)\s+([5-9]0)\b~iu', "anni ’$2", ir_fe_diz_clean($_POST['ep'] ?? '')); $gl = str_replace(':', ' ', ir_fe_diz_clean($_POST['gl'] ?? '')); $gt = ir_fe_diz_clean($_POST['gt'] ?? ''); // 4.26.175: "Anni 60" → "anni ’60" (così il filtro per decennio la trova)
        $gt = trim($gt, " \t:;-–—"); // 4.26.178: un ":" da solo non è un ricordo
        $line = $w . ' | ' . $ep . ' | ' . $d . ($gl !== '' || $gt !== '' ? ' | ' . ($gl !== '' ? $gl : 'Chi c’era') . ':' . ($gt !== '' ? ' ' . $gt : '') : ''); // 4.26.178: la generazione si salva anche senza ricordo
        $fr = trim((string) wp_unslash($_POST['f'] ?? '')); $fu = ir_fe_img_resolve($fr);
        if ($fr !== '' && $fr !== 'none' && !preg_match('~^https?://~i', $fu)) wp_send_json_error(['msg' => 'La foto va scritta come link che inizia con https:// (solo immagini con licenza libera).']);
        list($lines, $map) = ir_fe_diz_lines();
        foreach ($map as $n => $li) { // niente doppioni
            $x = ir_diz_parse($lines[$li])[0];
            if (ir_diz_key($x['w']) === ir_diz_key($w) && !($op === 'edit' && $n === $i)) wp_send_json_error(['msg' => '«' . $x['w'] . '» c\'è già nel dizionario.']);
        }
        if ($op === 'edit') {
            list($lines, $li, $e) = ir_fe_diz_find($i, $ow);
            $lines[$li] = $line;
            $ok = ir_diz_key($e['w']);
            if ($ok !== ir_diz_key($w)) unset($foto[$ok]);
        } else $lines[] = $line;
        $k = ir_diz_key($w);
        if ($fu === '') unset($foto[$k]); else $foto[$k] = $fu;
        $cred = (array) (ir_settings()['diz_foto_cred'] ?? []); // 4.26.184: autore e licenza della foto (da Wikimedia)
        if ($op === 'edit' && isset($ok) && $ok !== $k) unset($cred[$ok]);
        $cc = sanitize_text_field(wp_unslash($_POST['fc'] ?? '')); $cs = esc_url_raw(trim((string) wp_unslash($_POST['fs'] ?? '')));
        if ($fu === '' || $fu === 'none' || $cc === '') unset($cred[$k]); else $cred[$k] = ['c' => $cc, 's' => $cs];
        ir_fe_diz_store($lines, $foto, $cred);
        $exn = ir_fe_diz_extra_read(); // 4.26.202: temi, frase simbolo, retroscena, come lo vedevamo, voci collegate, canzone
        if ($exn !== null) ir_fe_diz_extra_save($k, $exn, $op === 'edit' && isset($ok) ? $ok : '');
        // 4.26.190: si rilegge dal database (non dalla memoria) quello che è stato salvato davvero
        global $wpdb; wp_cache_delete('ir_diz_foto', 'options'); wp_cache_delete('alloptions', 'options');
        $raw = $wpdb->get_var($wpdb->prepare("SELECT option_value FROM {$wpdb->options} WHERE option_name = %s", 'ir_diz_foto'));
        $chk = is_string($raw) ? maybe_unserialize($raw) : null; $got = is_array($chk) ? (string) ($chk[$k] ?? '') : '';
        $want = ($fu === '' ? '' : $fu);
        $rs = maybe_unserialize((string) $wpdb->get_var($wpdb->prepare("SELECT option_value FROM {$wpdb->options} WHERE option_name = %s", 'ir_settings')));
        $txt_ok = is_array($rs) && strpos((string) ($rs['dizionario'] ?? ''), $line) !== false;
        wp_send_json_success(['id' => 'diz-' . sanitize_title($w), 'f' => $got, 'want' => $want,
            'txt' => $txt_ok ? '' : ('testo non salvato: ' . ($GLOBALS['ir_fe_sterr'] ?? '?')), 'why' => $got === $want ? '' : ('chiave ' . $k . '; nel database: ' . (is_array($chk) ? count($chk) . ' foto' : 'niente') . ($GLOBALS['ir_fe_dberr'] ?? '' ? '; errore: ' . $GLOBALS['ir_fe_dberr'] : ''))]);
    }
    wp_send_json_error(['msg' => 'Operazione sconosciuta.']);
});

add_action('wp_footer', function () {
    if (!ir_fe_can()) return;
    ?>
<style id="irFe3Css">
.ir-dz-card{position:relative}
/* 4.26.205: Modifica e Cancella in una riga al centro, in fondo alla scheda (prima stavano nell'angolo, sotto la freccia "torna su") */
.ir-fe-dzbar{position:static;display:flex;justify-content:center;gap:10px;margin:14px 0 16px}
.ir-fe-dzbar button{height:36px;padding:0 14px;border-radius:18px;border:1px solid rgba(255,255,255,.35);background:rgba(10,10,14,.85);color:#fff;font:500 14px/34px system-ui,sans-serif;cursor:pointer;white-space:nowrap}
.ir-fe-dzbar .ir-fe-dzdel:hover{background:#d63638;border-color:#d63638}
.ir-fe-dzadd{display:block;width:100%;max-width:420px;margin:14px auto;padding:12px 16px;border-radius:8px;border:1px dashed #10B981;background:rgba(16,185,129,.12);color:#fff;font:600 15px/1.2 system-ui,sans-serif;cursor:pointer}
#irFe3 .irfe-del{background:#d63638;color:#fff}
#irFe3 .irfe-chips{display:flex;flex-wrap:wrap;gap:6px}
#irFe3 .irfe-chips button{padding:8px 12px;border-radius:18px;border:1px solid #444;background:#0D0F12;color:#ddd;font-size:15px;cursor:pointer}
#irFe3 .irfe-chips button[aria-pressed="true"]{background:#10B981;border-color:#10B981;color:#fff}
.ir-fe-dzyt{display:block;width:100%;margin:0 0 14px;padding:11px 14px;border-radius:10px;border:1px dashed #10B981;background:rgba(16,185,129,.14);color:#fff;font:600 15px/1.2 system-ui,sans-serif;cursor:pointer}
.ir-dz-scena .ir-fe-dzyt{margin:10px 0 0}
.ir-fe-qbar{display:flex;flex-wrap:wrap;gap:6px;margin:8px 0 4px}
.ir-fe-qbar>button{flex:1 1 auto;width:auto !important;margin:0 !important;padding:8px 10px;border-radius:8px;border:1px dashed #10B981;background:rgba(16,185,129,.12);color:#fff;font:600 13.5px/1.2 system-ui,sans-serif;cursor:pointer}
.ir-fe-qbar>.ir-fe-qmv{flex:0 0 40px;padding:8px 0}
.ir-fe-qsort{display:block;width:100%;margin:0 0 10px;padding:10px 14px;border-radius:10px;border:1px dashed #10B981;background:rgba(16,185,129,.14);color:#fff;font:600 14px/1.2 system-ui,sans-serif;cursor:pointer}
.ir-fe-qbar>.ir-fe-qdel{flex:0 0 auto;border-color:#ff6b6b;background:rgba(255,80,80,.12)}
.ir-fe-qbar>.ir-fe-qdel.is-sure{background:#c0392b}
.ir-fe-qbar .ir-fe-qin{flex:1 1 100%;min-width:0;padding:9px 10px;border-radius:8px;border:1px solid #10B981;background:#0d0f12;color:#fff;font:15px system-ui,sans-serif}
.ir-fe-qbar .ir-fe-qok{background:#10B981 !important;color:#04130d !important;border-style:solid !important}
.ir-fe-qbar .ir-fe-qmsg{flex:1 1 100%;margin:0;font:13px system-ui,sans-serif;color:#ffd27a}
#irFe3 .irfe-sc{position:relative;margin-top:10px;padding:8px 10px 10px;border:1px solid #333;border-radius:8px;background:#121418}
#irFe3 .irfe-scx{float:right;margin:0 0 4px 8px;padding:5px 10px;border-radius:6px;border:0;background:#3a1d1d;color:#fff;font-size:13px;cursor:pointer}
.ir-fe-dzyt.is-has{border-style:solid;background:rgba(16,185,129,.06);font-weight:500;font-size:13px;padding:8px 12px}
#irFe3 .irfe-x{position:absolute !important;top:12px;right:12px;margin:0 !important;float:none !important}
#irFe3 .irfe-foot{position:sticky;bottom:-16px;z-index:3;margin:14px -16px -16px;padding:8px 16px 14px;background:#16191E;border-top:1px solid #262A33}
#irFe3 .irfe-foot .irfe-row{margin-top:6px}
#irFe3 .irfe-foot .irfe-msg{margin-top:0}
#irFe3 h3{padding-right:48px}
#irFe3 .irfe-ytpick{display:flex;gap:10px;align-items:center;margin-top:10px;padding:8px;border:1px solid #10B981;border-radius:8px;background:rgba(16,185,129,.1)}
#irFe3 .irfe-ytpick img{width:40%;aspect-ratio:16/9;object-fit:cover;border-radius:4px}
#irFe3 .irfe-ytpick p{margin:0;font-size:13px;line-height:1.35;color:#eee}
#irFe3 .irfe-ytbtn{display:block;width:100%;margin:10px 0 0;padding:10px;border-radius:6px;border:0;background:#1f6feb;color:#fff;font-size:15px;cursor:pointer}
#irFe3 .irfe-yt{display:flex;gap:10px;margin-top:10px;padding:8px;border:1px solid #333;border-radius:8px;background:#0D0F12}
#irFe3 .irfe-yt.is-on{border-color:#10B981}
#irFe3 .irfe-ytv{position:relative;flex:none;width:44%;aspect-ratio:16/9;background:#000;border-radius:4px;overflow:hidden}
#irFe3 .irfe-ytv img,#irFe3 .irfe-ytv iframe{display:block;width:100%;height:100%;object-fit:contain;border:0}
#irFe3 .irfe-ytpl{position:absolute;inset:0;margin:auto;width:40px;height:40px;border-radius:50%;border:0;background:rgba(255,0,0,.85);color:#fff;font-size:16px;cursor:pointer}
#irFe3 .irfe-ytt{min-width:0;flex:1;display:flex;flex-direction:column;gap:4px}
#irFe3 .irfe-ytt b{font-size:13px;line-height:1.3;color:#fff;display:-webkit-box;-webkit-line-clamp:3;-webkit-box-orient:vertical;overflow:hidden}
#irFe3 .irfe-ytt small{font-size:11px;color:#aaa;line-height:1.3}
#irFe3 .irfe-ytok{margin-top:auto;padding:7px;border-radius:6px;border:0;background:#10B981;color:#fff;font-size:14px;cursor:pointer}
</style>
<script id="irFe3Js">(function(){
var GENS=<?php $gn = []; foreach (array_filter(array_map('trim', explode('|', (string) (ir_texts()['dz_gen'] ?? '')))) as $g) { $x = array_map('trim', explode(':', $g, 2)); $gn[] = [$x[0], $x[1] ?? '']; } echo wp_json_encode($gn); ?>;
var TEMI=<?php echo wp_json_encode(function_exists('ir_diz_temi') ? ir_diz_temi() : new stdClass()); ?>;
var DECS=[['50','’50'],['60','’60'],['70','’70'],['80','’80'],['90','’90'],['2000','2000']];
var U=<?php echo wp_json_encode(admin_url('admin-ajax.php')); ?>,N=<?php echo wp_json_encode(wp_create_nonce('ir_fe')); ?>;
function ajax(data){var fd=new FormData();fd.append('action','ir_fe_diz');fd.append('nonce',N);for(var k in data)fd.append(k,data[k]);
  return fetch(U,{method:'POST',body:fd,credentials:'same-origin'}).then(function(r){return r.json();});}
function esc(s){var d=document.createElement('div');d.textContent=s==null?'':s;return d.innerHTML;}
var box,cur=null;
function ui(){if(box)return box;box=document.createElement('div');box.id='irFe3';box.hidden=true;
  box.innerHTML='<div class="irfe-box" role="dialog" aria-modal="true"><button type="button" class="irfe-no irfe-x" aria-label="Chiudi" title="Chiudi">✕</button><h3></h3><div class="irfe-body"></div><div class="irfe-foot"><div class="irfe-msg"></div><div class="irfe-row"><button type="button" class="irfe-no">Annulla</button><button type="button" class="irfe-ok">Salva</button></div></div></div>';
  document.body.appendChild(box);
  box.addEventListener('click',function(e){if(e.target===box||e.target.closest('.irfe-no'))box.hidden=true;if(e.target.closest('.irfe-ok'))go();
    if(e.target.closest('#irDzXys')){var q=($('#irDzXyq').value||'').trim()||(($('#irDzXyk').value==='sigla'?'sigla ':'')+$('#irDzW').value.trim());
      ytList($('#irDzXyr'),q,function(id,it){$('#irDzXy').value='https://youtu.be/'+id;if(!$('#irDzXyk').value)$('#irDzXyk').value='video';
        /* 4.26.208 (Andrea: "clicco su usa questo ma non succede niente"): l'elenco si chiude e si vede subito il video scelto, con Salva sempre in vista */
        var tt=(it.querySelector('.irfe-ytt b')||{}).textContent||'';$('#irDzXyr').innerHTML='<div class="irfe-ytpick"><img src="https://i.ytimg.com/vi/'+id+'/mqdefault.jpg" alt=""><p>✅ Scelto: <b>'+esc(tt)+'</b><br>Lo salvo nella scheda…</p></div>';
        $('#irDzXy').scrollIntoView({block:'center',behavior:'smooth'});var ok=$('.irfe-ok');if(!ok.disabled){msg('✅ Video scelto, salvo…');go();}else msg('✅ Video scelto: tocca Salva per metterlo nella scheda.');});return;}
    if(e.target.closest('#irDzScAdd')){$('#irDzSc').insertAdjacentHTML('beforeend',scBox({}));var nb=box.querySelectorAll('#irDzSc .irfe-sc');nb[nb.length-1].querySelector('input').focus();return;}
    var sx=e.target.closest('.irfe-scx');if(sx){sx.parentNode.remove();return;}
    var tc=e.target.closest('#irDzT button');if(tc){tc.setAttribute('aria-pressed',tc.getAttribute('aria-pressed')==='true'?'false':'true');return;}
    var c=e.target.closest('#irDzC button');if(c){c.setAttribute('aria-pressed',c.getAttribute('aria-pressed')==='true'?'false':'true');$('#irDzE').value=epFrom();}});
  box.addEventListener('keydown',function(e){if(e.key==='Escape')box.hidden=true;});return box;}
function $(s){return box.querySelector(s);}
function msg(t,err){var m=$('.irfe-msg');m.textContent=t||'';m.classList.toggle('is-err',!!err);}
function field(id,l,v,multi,ph){return '<label for="'+id+'">'+esc(l)+'</label>'+(multi?'<textarea id="'+id+'" rows="4" placeholder="'+esc(ph||'')+'">'+esc(v)+'</textarea>':'<input id="'+id+'" type="text" autocomplete="off" placeholder="'+esc(ph||'')+'" value="'+esc(v)+'">');}
function chips(d){var h='<div class="irfe-chips" id="irDzC">';DECS.forEach(function(x){h+='<button type="button" data-d="'+x[0]+'" aria-pressed="'+((d.decs||[]).indexOf(x[0])>=0)+'">'+x[1]+'</button>';});return h+'</div>';}
function epFrom(){var on=[].slice.call(box.querySelectorAll('#irDzC [aria-pressed="true"]')).map(function(b){return b.getAttribute('data-d');});if(!on.length)return '';
  function n(x){return x==='2000'?'2000':'’'+x;}var a=on[0],z=on[on.length-1];return a===z?'anni '+n(a):'anni '+n(a)+' – '+n(z);}
function gsel(v){var h='<select id="irDzGl"><option value="">(nessuna)</option>',has=false;GENS.forEach(function(g){var sel=g[0]===v;if(sel)has=true;h+='<option value="'+esc(g[0])+'"'+(sel?' selected':'')+'>'+esc(g[0]+(g[1]?' ('+g[1]+')':''))+'</option>';});
  if(v&&!has)h+='<option value="'+esc(v)+'" selected>'+esc(v)+'</option>';return '<label for="irDzGl">Generazione</label>'+h+'</select>';}
function form(d){$('.irfe-body').innerHTML=field('irDzW','Parola',d.w,0,'es. Walkman')+'<label>Anni: tocca i decenni</label>'+chips(d)+field('irDzE','Anni (si scrive da solo, puoi correggerlo)',d.ep,0,'es. anni ’60 – ’70')+
  field('irDzD','Spiegazione',d.d,1,'Cos’era e come si usava')+gsel(d.gl)+field('irDzGt','Il ricordo di quella generazione',d.gt,1,'facoltativo')+
  field('irDzF','Foto (link a un’immagine con licenza libera; vuoto = foto automatica)',d.f==='none'?'':d.f,0,'https://…')+'<input id="irDzFc" type="hidden" value="'+esc(d.fc||'')+'"><input id="irDzFs" type="hidden" value="'+esc(d.fs||'')+'"><label class="irfe-chk"><input id="irDzNo" type="checkbox"'+(d.f==='none'?' checked':'')+'> 🚫 Nessuna foto per questa parola</label>'+extra(d.ex||{});
  if(window.irFeImg)irFeImg($('#irDzF'),{q:function(){return $('#irDzW').value;},cred:$('#irDzFc'),src:$('#irDzFs')});
  (function(f,no){if(!f||!no)return;var un=function(){if(f.value.trim())no.checked=false;};f.addEventListener('input',un);f.addEventListener('change',un);no.addEventListener('change',function(){if(no.checked&&f.value.trim()){f.value='';f.dispatchEvent(new Event('change'));}});})($('#irDzF'),$('#irDzNo'));}
function extra(x){var h='<p class="irfe-grp">Il resto della scheda (tutto facoltativo)</p><label>Temi: tocca quelli giusti</label><div class="irfe-chips" id="irDzT">';
  for(var k in TEMI)h+='<button type="button" data-t="'+k+'" aria-pressed="'+((x.t||[]).indexOf(k)>=0)+'">'+esc(TEMI[k])+'</button>';
  return h+'</div>'+field('irDzXf','Frase simbolo (solo se è vera)',x.f||'',0,'es. Allegria!')+field('irDzXfc','Chi la dice, o da dove viene',x.fc||'',0,'es. Il saluto di Mike Bongiorno')+
  field('irDzXr','Il retroscena',x.r||'',1,'Una curiosità vera, poco conosciuta')+field('irDzXc','Come lo vedevamo',x.c||'',1,'es. La domenica pomeriggio su Rai 1')+
  '<input type="hidden" id="irDzXv" value="'+esc(x.v||'')+'"><input type="hidden" id="irDzXyt" value="'+esc(x.yt||'')+'"><input type="hidden" id="irDzXyp" value="'+esc(x.yp||'')+'">'+field('irDzXb','Canzone del sito da collegare (titolo o artista)',x.b||'',0,'es. Heidi')+
  '<p class="irfe-grp">Video: sigla, sketch o scena</p><label for="irDzXyk">Che video è</label><select id="irDzXyk"><option value="">Nessun video</option><option value="sigla"'+(x.yk==='sigla'?' selected':'')+'>La sigla</option><option value="sketch"'+(x.yk==='sketch'?' selected':'')+'>Sketch o scena da film</option><option value="video"'+(x.yk==='video'?' selected':'')+'>Altro video</option></select>'+
  field('irDzXy','Link del video YouTube',x.y?'https://youtu.be/'+x.y:'',0,'https://youtu.be/…')+'<input id="irDzXyq" type="hidden" value="'+esc(x.yq||'')+'">'+
  '<button type="button" class="irfe-ytbtn" id="irDzXys">🔎 Cerca su YouTube</button><div class="irfe-ytres" id="irDzXyr"></div>'+
  '<p class="irfe-grp">Le scene da ricordare</p><div id="irDzSc">'+(x.sc||[]).map(scBox).join('')+'</div><button type="button" class="irfe-ytbtn" id="irDzScAdd" style="background:#262A33">＋ Aggiungi una scena</button>';}
function scBox(c){c=c||{};var id='s'+Math.random().toString(36).slice(2,8);return '<div class="irfe-sc" data-k="'+esc(c.k||'')+'" data-q="'+esc(c.q||'')+'"><button type="button" class="irfe-scx" title="Togli questa scena">✕ Togli</button>'+
  field(id+'t','Titolo della scena',c.t||'',0,'es. La lettera')+field(id+'d','Il racconto della scena',c.d||'',1,'Cosa succede, in che film')+field(id+'f','Frase (solo se è vera)',c.f||'',0,'')+field(id+'c','Chi la dice',c.fc||'',0,'')+field(id+'y','Link del video YouTube',c.y?'https://youtu.be/'+c.y:'',0,'https://youtu.be/…')+'</div>';}
function scRead(){return [].map.call(box.querySelectorAll('#irDzSc .irfe-sc'),function(b){var f=b.querySelectorAll('input,textarea');return {t:f[0].value.trim(),d:f[1].value.trim(),f:f[2].value.trim(),fc:f[3].value.trim(),y:f[4].value.trim(),k:b.getAttribute('data-k'),q:b.getAttribute('data-q')};});}
/* 4.26.204: ricerca dei video su YouTube (dal server del sito) con anteprime da scegliere */
function ytAjax(data){var fd=new FormData();fd.append('nonce',N);for(var k in data)fd.append(k,data[k]);return fetch(U,{method:'POST',body:fd,credentials:'same-origin'}).then(function(r){return r.json();});}
function ytList(el,q,pick){el.innerHTML='<p class="irfe-prev">Cerco «'+esc(q)+'»…</p>';
  ytAjax({action:'ir_fe_ytfind',q:q}).then(function(r){if(!r||!r.success){el.innerHTML='<p class="irfe-prev" style="color:#ff6b6b">'+esc((r&&r.data&&r.data.msg)||'Errore.')+'</p>';return;}
    var L=r.data.list||[];if(!L.length){el.innerHTML='<p class="irfe-prev">Nessun video trovato: prova con altre parole.</p>';return;}
    el.innerHTML='<p class="irfe-prev">Tocca ▶ per vederlo qui, poi «Usa questo». Prima ci sono quelli dei canali ufficiali e in alta qualità.</p>'+L.map(function(v){var n=v.n>=1e6?(v.n/1e6).toFixed(1).replace('.',',')+' mln':v.n>=1e3?Math.round(v.n/1e3)+' mila':v.n;
      return '<div class="irfe-yt" data-id="'+esc(v.id)+'"><div class="irfe-ytv"><img src="https://i.ytimg.com/vi/'+esc(v.id)+'/mqdefault.jpg" alt=""><button type="button" class="irfe-ytpl" aria-label="Guarda l’anteprima">▶</button></div><div class="irfe-ytt"><b>'+esc(v.t)+'</b><small>'+esc(v.ch)+(v.uff?' · ✔ ufficiale':'')+(v.hd?' · HD':'')+(v.dur?' · '+v.dur:'')+' · '+n+' visualizzazioni</small><button type="button" class="irfe-ytok">Usa questo</button></div></div>';}).join('');
  }).catch(function(){el.innerHTML='<p class="irfe-prev" style="color:#ff6b6b">Connessione assente, riprova.</p>';});
  if(!el._ir){el._ir=1;el.addEventListener('click',function(e){var it=e.target.closest('.irfe-yt');if(!it)return;var id=it.getAttribute('data-id');
    if(e.target.closest('.irfe-ytpl')){var v=it.querySelector('.irfe-ytv');v.innerHTML='<iframe src="https://www.youtube-nocookie.com/embed/'+id+'?autoplay=1&playsinline=1&rel=0" allow="autoplay; encrypted-media; picture-in-picture; fullscreen" allowfullscreen></iframe>';return;}
    if(e.target.closest('.irfe-ytok'))pick(id,it);});}}
function cardInfo(c){var all=[].slice.call(document.querySelectorAll('#irDzList .ir-dz-card'));return {i:all.indexOf(c),old:((c.querySelector('.ir-dz-w')||{}).textContent||'').trim()};}
function open(kind,card){ui();cur={kind:kind};$('.irfe-ok').style.display='';$('.irfe-ok').disabled=true;$('.irfe-ok').className='irfe-ok';msg('');box.hidden=false;
  if(kind==='add'){$('h3').textContent='＋ Nuova parola';form({w:'',ep:'',d:'',gl:'',gt:'',f:'',ex:{}});$('.irfe-ok').textContent='Aggiungi';$('.irfe-ok').disabled=false;$('#irDzW').focus();return;}
  var ci=cardInfo(card);cur.i=ci.i;cur.old=ci.old;cur.card=card;
  if(kind==='del'){$('h3').textContent='🗑 Cancellare «'+ci.old+'»?';$('.irfe-body').innerHTML='<p>La voce sparisce dall’Enciclopop. Se cambi idea dovrai riscriverla.</p>';
    $('.irfe-ok').textContent='Sì, cancella';$('.irfe-ok').className='irfe-ok irfe-del';$('.irfe-ok').disabled=false;return;}
  $('h3').textContent='✏ Modifica la parola';$('.irfe-body').innerHTML='';$('.irfe-ok').textContent='Salva';msg('Carico…');
  ajax({op:'get',i:ci.i,old:ci.old}).then(function(r){if(!r||!r.success){msg((r&&r.data&&r.data.msg)||'Errore.',true);return;}form(r.data);$('.irfe-ok').disabled=false;msg('');})
  .catch(function(){msg('Connessione assente, riprova.',true);});}
function go(){var ok=$('.irfe-ok');if(ok.disabled||!cur)return;var data={op:cur.kind};
  if(cur.kind!=='add'){data.i=cur.i;data.old=cur.old;}
  if(cur.kind!=='del'){['W','E','D','Gl','Gt','F'].forEach(function(k){data[{W:'w',E:'ep',D:'d',Gl:'gl',Gt:'gt',F:'f'}[k]]=$('#irDz'+k).value.trim();});
    data.fc=$('#irDzFc')?$('#irDzFc').value:'';data.fs=$('#irDzFs')?$('#irDzFs').value:'';
    if($('#irDzNo')&&$('#irDzNo').checked&&!data.f)data.f='none';
    if($('#irDzT'))data.ex=JSON.stringify({t:[].slice.call(box.querySelectorAll('#irDzT [aria-pressed="true"]')).map(function(b){return b.getAttribute('data-t');}),
      f:$('#irDzXf').value.trim(),fc:$('#irDzXfc').value.trim(),r:$('#irDzXr').value.trim(),c:$('#irDzXc').value.trim(),v:$('#irDzXv').value.trim(),b:$('#irDzXb').value.trim(),
      y:$('#irDzXyk').value?$('#irDzXy').value.trim():'',yk:$('#irDzXyk').value,yq:$('#irDzXyq').value,yt:$('#irDzXyt')?$('#irDzXyt').value:'',yp:$('#irDzXyp')?$('#irDzXyp').value:'',sc:JSON.stringify(scRead())});
    if(!data.w||!data.d){msg('Servono almeno la parola e la spiegazione.',true);return;}}
  ok.disabled=true;msg('Salvo…');
  ajax(data).then(function(r){ok.disabled=false;if(!r||!r.success){msg((r&&r.data&&r.data.msg)||'Errore.',true);return;}
    if(r.data&&(r.data.why||r.data.txt)){msg('⚠ Non è rimasto tutto salvato ('+[r.data.why,r.data.txt].filter(Boolean).join(' · ')+'). Mandami uno screenshot di questo messaggio.',true);return;}
    var id=r.data&&r.data.id;if(cur&&cur.kind==='del'){dzDone(cur.card,'',{del:1});return;}
    if(id){dzDone(cur&&cur.card,id);return;}
    msg('✅ Fatto, aggiorno la pagina…');setTimeout(function(){if(window.irFeReload)irFeReload({});else location.reload();},600);})
  .catch(function(){ok.disabled=false;msg('Connessione assente, riprova.',true);});}
function tools(){document.documentElement.classList.add('ir-fe-admin'); /* 4.26.223: i numeri dei temi li vede solo l'amministratore */ var list=document.getElementById('irDzList');if(!list)return;
  if(!document.querySelector('.ir-fe-dzadd')){var a=document.createElement('button');a.type='button';a.className='ir-fe-dzadd';a.textContent='＋ Aggiungi una parola';list.parentNode.insertBefore(a,list);}
  list.querySelectorAll('.ir-dz-card').forEach(function(c){if(c.querySelector('.ir-fe-dzbar'))return;var b=document.createElement('div');b.className='ir-fe-dzbar';
    b.innerHTML='<button type="button" class="ir-fe-dzsc" title="Aggiungi un video (sigla o scena)">＋ Video</button><button type="button" class="ir-fe-dzed" title="Modifica la voce">✏ Modifica</button><button type="button" class="ir-fe-dzdel" title="Cancella la voce">🗑</button>';c.appendChild(b);
    /* 4.26.204: sigla o scena da scegliere: un tasto grande sulla scheda */
    var yk=c.getAttribute('data-yk');if(yk&&!c.getAttribute('data-y')&&!c.querySelector('.ir-fe-dzyt')){ /* 4.26.216: con il video già messo si cambia dall'elenco dei video, come gli altri */var y=document.createElement('button');y.type='button';y.className='ir-fe-dzyt'+(c.getAttribute('data-y')?' is-has':'');
      y.textContent=(c.getAttribute('data-y')?'🎬 Cambia ':'🎬 Scegli ')+(yk==='sigla'?'la sigla':yk==='sketch'?'la scena':'il video');
      var d=c.querySelector('.ir-dz-d');if(d)d.parentNode.insertBefore(y,d.nextSibling);else c.appendChild(y);}
    c.querySelectorAll('.ir-dz-scena').forEach(function(sc){if(sc.querySelector('.ir-fe-dzsy'))return;var z=document.createElement('div');z.className='ir-fe-qbar';
      z.innerHTML='<button type="button" class="ir-fe-qt" data-si="'+sc.getAttribute('data-si')+'">✏ Titolo</button><button type="button" class="ir-fe-dzyt ir-fe-dzsy'+(sc.getAttribute('data-y')?' is-has':'')+'">🎬 '+(sc.getAttribute('data-y')?'Cambia video':'Scegli video')+'</button><button type="button" class="ir-fe-qdel" data-si="'+sc.getAttribute('data-si')+'">🗑</button>';sc.appendChild(z);});
    /* 4.26.216: frecce per spostare i video e «Ordina per anno» */
    var scl=c.querySelector('.ir-dz-scl');if(scl&&scl.querySelectorAll('.ir-dz-scena').length>1&&!scl.querySelector('.ir-fe-qsort')){var so=document.createElement('button');so.type='button';so.className='ir-fe-qsort';so.textContent='↕ Ordina per anno';scl.insertBefore(so,scl.firstChild);}
    c.querySelectorAll('.ir-dz-scena .ir-fe-qbar').forEach(function(q){if(q.querySelector('.ir-fe-qmv'))return;q.insertAdjacentHTML('afterbegin','<button type="button" class="ir-fe-qmv" data-mv="-1" aria-label="Sposta su">▲</button><button type="button" class="ir-fe-qmv" data-mv="1" aria-label="Sposta giù">▼</button>');});});}
function qOrd(card,toks,el){var w=((card.querySelector('.ir-dz-w')||{}).textContent||'').trim();if(el)el.textContent='…';
  ytAjax({action:'ir_fe_ytset',w:w,ord:JSON.stringify(toks)}).then(function(r){if(!r||!r.success){if(el)el.textContent=(r&&r.data&&r.data.msg)||'Errore';return;}ui();dzDone(card,r.data.id,{sc:1});}).catch(function(){if(el)el.textContent='Riprova';});}
function qToks(card){return [].map.call(card.querySelectorAll('.ir-dz-scl .ir-dz-scena'),function(x){return x.getAttribute('data-si');});}
function qMove(t){var sc=t.closest('.ir-dz-scena'),card=t.closest('.ir-dz-card'),tk=qToks(card),i=tk.indexOf(sc.getAttribute('data-si')),j=i+(+t.getAttribute('data-mv'));
  if(i<0||j<0||j>=tk.length)return;var x=tk[i];tk[i]=tk[j];tk[j]=x;qOrd(card,tk,t);}
function qSort(t){var card=t.closest('.ir-dz-card'),it=[].map.call(card.querySelectorAll('.ir-dz-scl .ir-dz-scena'),function(x,n){var tt=(x.getAttribute('data-t')||'')+' '+((x.querySelector('.ir-dz-btn')||{}).textContent||'');var m=tt.match(/\b(19[2-9]\d|20[0-4]\d)\b/);return {k:x.getAttribute('data-si'),y:m?+m[1]:99999,n:n};});
  it.sort(function(a,b){return a.y-b.y||a.n-b.n;});qOrd(card,it.map(function(a){return a.k;}),t);}
/* 4.26.215 (Andrea: "se voglio modificare il titolo devo poterlo fare subito"): titolo scritto lì sulla scheda, senza la finestra grande */
function qEdit(t){var card=t.closest('.ir-dz-card'),si=t.getAttribute('data-si'),w=((card.querySelector('.ir-dz-w')||{}).textContent||'').trim();
  var cur0=t.closest('.ir-dz-scena').getAttribute('data-t')||'';
  var bar=t.closest('.ir-fe-qbar'),old=bar.innerHTML;
  bar.innerHTML='<input type="text" class="ir-fe-qin" value="'+esc(cur0)+'" placeholder="es. Sigla Festivalbar 1999"><button type="button" class="ir-fe-qok">Salva</button><button type="button" class="ir-fe-qno">✕</button><p class="ir-fe-qmsg"></p>';
  var inp=bar.querySelector('input');inp.focus();inp.select();
  var send=function(){var v=inp.value.trim();if(!v&&si!=='main'){bar.querySelector('.ir-fe-qmsg').textContent='Scrivi un titolo.';return;}bar.querySelector('.ir-fe-qmsg').textContent='Salvo…';
    ytAjax({action:'ir_fe_ytset',w:w,si:si,st:v}).then(function(r){if(!r||!r.success){bar.querySelector('.ir-fe-qmsg').textContent=(r&&r.data&&r.data.msg)||'Errore.';return;}ui();dzDone(card,r.data.id,{sc:si!=='main'});})
    .catch(function(){bar.querySelector('.ir-fe-qmsg').textContent='Connessione assente, riprova.';});};
  bar.querySelector('.ir-fe-qok').onclick=send;inp.onkeydown=function(e){if(e.key==='Enter'){e.preventDefault();send();}if(e.key==='Escape')bar.innerHTML=old;};
  bar.querySelector('.ir-fe-qno').onclick=function(){bar.innerHTML=old;};}
function qDel(t){if(!t.classList.contains('is-sure')){t.classList.add('is-sure');t.textContent='Togliere? Tocca ancora';setTimeout(function(){if(document.contains(t)){t.classList.remove('is-sure');t.textContent='🗑';}},4000);return;}
  var card=t.closest('.ir-dz-card'),w=((card.querySelector('.ir-dz-w')||{}).textContent||'').trim();t.textContent='Tolgo…';
  ytAjax({action:'ir_fe_ytset',w:w,si:t.getAttribute('data-si'),sdel:1}).then(function(r){if(!r||!r.success){t.textContent=(r&&r.data&&r.data.msg)||'Errore.';return;}ui();dzDone(card,r.data.id,{sc:1});}).catch(function(){t.textContent='Riprova';});}
document.addEventListener('click',function(e){var t=e.target.closest&&e.target.closest('.ir-fe-qt,.ir-fe-qdel,.ir-fe-qmv,.ir-fe-qsort');if(!t)return;e.preventDefault();e.stopPropagation();
  if(t.classList.contains('ir-fe-qt'))qEdit(t);else if(t.classList.contains('ir-fe-qmv'))qMove(t);else if(t.classList.contains('ir-fe-qsort'))qSort(t);else qDel(t);},true);
/* 4.26.212 (Andrea: "quando salvo qualcosa devo restare su quello che ho salvato… sale in cima alla pagina"): nell'Enciclopop
   la pagina NON si ricarica più. Dopo il salvataggio si prende la scheda nuova dal server e si sostituisce sul posto:
   filtri, posizione e scene aperte restano come erano. Se qualcosa va storto, si ricarica come prima (irFeReload). */
function dzDone(old,id,opts){opts=opts||{};var list=document.getElementById('irDzList');
  if(opts.del){if(old&&old.parentNode)old.remove();box.hidden=true;return;}
  msg('✅ Salvato, aggiorno la scheda…');
  var u=new URL(location.href);u.hash='';u.searchParams.set('irfe',String(Date.now()));
  fetch(u.toString(),{credentials:'same-origin',cache:'no-store'}).then(function(r){if(!r.ok)throw 0;return r.text();}).then(function(h){
    var d=new DOMParser().parseFromString(h,'text/html'),nc=d.getElementById(id);if(!nc||!list)throw 0;
    var n=document.importNode(nc,true),y0=window.pageYOffset,t0=old&&old.parentNode?old.getBoundingClientRect().top:null;
    var openSc=opts.sc||(old&&old.querySelector('.ir-dz-scene.is-open'));
    if(old&&old.parentNode){n.hidden=old.hidden;old.parentNode.replaceChild(n,old);}
    else{var pv=nc.previousElementSibling,pe=pv&&pv.id?document.getElementById(pv.id):null;if(pe&&pe.parentNode===list)pe.after(n);else list.insertBefore(n,list.firstChild);}
    if(openSc){var w=n.querySelector('.ir-dz-scene'),sl=w&&w.querySelector('.ir-dz-scl'),sb=w&&w.querySelector('.ir-dz-scbtn');if(sl){sl.hidden=false;w.classList.add('is-open');if(sb)sb.setAttribute('aria-expanded','true');}}
    box.hidden=true;n.style.contentVisibility='visible';
    if(t0!==null)window.scrollTo(0,y0+n.getBoundingClientRect().top-t0);
    var r2=n.getBoundingClientRect();if(r2.top<70||r2.top>window.innerHeight-80)n.scrollIntoView({block:'center'});
    n.classList.add('is-here');setTimeout(function(){n.classList.remove('is-here');},2500);
  }).catch(function(){if(window.irFeReload)irFeReload({sel:'#'+CSS.escape(id)});else location.reload();});}
/* 4.26.210 (Andrea: "se voglio inserire il link di youtube devo avere la possibilità"): in cima alla finestra si incolla il link */
var PASTE='<label for="irYtL">Incolla il link di YouTube</label><div class="irfe-two"><div><input id="irYtL" type="url" inputmode="url" placeholder="https://youtu.be/…"></div><button type="button" class="irfe-ytbtn" id="irYtLok" style="flex:none;width:auto;margin:0;background:#10B981">Usa il link</button></div>';
function ytId(v){v=String(v||'').trim();var m=v.match(/(?:youtu\.be\/|[?&]v=|\/(?:embed|shorts|live|v)\/)([A-Za-z0-9_-]{11})/);if(m)return m[1];return /^[A-Za-z0-9_-]{11}$/.test(v)?v:'';}
function pasteOn(fn){var b=$('#irYtLok'),i=$('#irYtL');if(!b||!i)return;var run=function(){var id=ytId(i.value);if(!id){msg('Questo non sembra un link di YouTube: copialo dal tasto Condividi di YouTube.',true);i.focus();return;}fn(id);};
  b.onclick=run;i.onkeydown=function(e){if(e.key==='Enter'){e.preventDefault();run();}};}
function ytPick(card,add,sc){ui();cur=null;var w=((card.querySelector('.ir-dz-w')||{}).textContent||'').trim(),yk=sc?'sketch':(card.getAttribute('data-yk')||'video');
  $('.irfe-ok').style.display='none';
  if(add){$('h3').textContent='＋ Un video per «'+w+'»';msg('');box.hidden=false;
    $('.irfe-body').innerHTML='<label for="irYtT">Titolo del pulsante</label><input id="irYtT" type="text" placeholder="es. Sigla Festivalbar 2001 oppure La lettera"><label for="irYtD">Il racconto (facoltativo)</label><textarea id="irYtD" rows="3" placeholder="Cosa succede, in che film"></textarea>'+PASTE+'<label for="irYtQ">Oppure cerca su YouTube</label><div class="irfe-two"><div><input id="irYtQ" type="text" value="'+esc(card.getAttribute('data-yk')==='sigla'?'sigla '+w:w+' scena')+'"></div><button type="button" class="irfe-ytbtn" id="irYtGo" style="flex:none;width:auto;margin:0">Cerca</button></div><div class="irfe-ytres" id="irYtR"></div>';
    var go2=function(){ytList($('#irYtR'),$('#irYtQ').value.trim(),function(id,it){var t=$('#irYtT').value.trim();if(!t){msg('Scrivi prima il titolo (es. Sigla Festivalbar 2001).',true);$('#irYtT').focus();return;}msg('Salvo…');
      ytAjax({action:'ir_fe_ytset',w:w,y:id,add:1,t:t,d:$('#irYtD').value.trim()}).then(function(r){if(!r||!r.success){msg((r&&r.data&&r.data.msg)||'Errore.',true);return;}dzDone(card,r.data.id,{sc:1});}).catch(function(){msg('Connessione assente, riprova.',true);});});};
    var add2=function(id){var t=$('#irYtT').value.trim();if(!t){msg('Scrivi prima il titolo (es. Sigla Festivalbar 2001).',true);$('#irYtT').focus();return;}msg('Salvo…');
      ytAjax({action:'ir_fe_ytset',w:w,y:id,add:1,t:t,d:$('#irYtD').value.trim()}).then(function(r){if(!r||!r.success){msg((r&&r.data&&r.data.msg)||'Errore.',true);return;}dzDone(card,r.data.id,{sc:1});}).catch(function(){msg('Connessione assente, riprova.',true);});};
    pasteOn(add2);
    $('#irYtGo').onclick=go2;$('#irYtQ').onkeydown=function(e){if(e.key==='Enter'){e.preventDefault();go2();}};go2();$('#irYtT').focus();return;}
  $('h3').textContent='🎬 '+(yk==='sigla'?'La sigla di «':yk==='sketch'?'La scena «':'Il video di «')+w+'»';$('.irfe-ok').disabled=true;$('.irfe-ok').className='irfe-ok';$('.irfe-ok').textContent='Salva';msg('');box.hidden=false;
  var st=sc?((sc.querySelector('.ir-dz-sct')||{}).textContent||'').replace(/^🎬/,'').trim():'';if(sc)$('h3').textContent='🎬 La scena «'+st+'»';
  $('.irfe-body').innerHTML=PASTE+'<label for="irYtQ">Oppure cerca su YouTube</label><div class="irfe-two"><div><input id="irYtQ" type="text" value="'+esc(sc?(sc.getAttribute('data-q')||w+' '+st):(card.getAttribute('data-yq')||w))+'"></div><button type="button" class="irfe-ytbtn" id="irYtGo" style="flex:none;width:auto;margin:0">Cerca</button></div><div class="irfe-ytres" id="irYtR"></div>'+
    ((sc?sc:card).getAttribute('data-y')?'<button type="button" class="irfe-ytbtn" id="irYtDel" style="background:#3a1d1d">Togli il video</button>':'');
  var go=function(){ytList($('#irYtR'),$('#irYtQ').value.trim(),function(id){save(id);});},save=function(id){msg('Salvo…');
    ytAjax(sc?{action:'ir_fe_ytset',w:w,y:id,si:sc.getAttribute('data-si')}:{action:'ir_fe_ytset',w:w,y:id,yk:yk}).then(function(r){if(!r||!r.success){msg((r&&r.data&&r.data.msg)||'Errore.',true);return;}dzDone(card,r.data.id,{sc:!!sc});}).catch(function(){msg('Connessione assente, riprova.',true);});};
  pasteOn(save);$('#irYtGo').onclick=go;$('#irYtQ').onkeydown=function(e){if(e.key==='Enter'){e.preventDefault();go();}};if($('#irYtDel'))$('#irYtDel').onclick=function(){save('');};go();}
document.addEventListener('click',function(e){var t=e.target.closest&&e.target.closest('.ir-fe-dzadd,.ir-fe-dzed,.ir-fe-dzdel,.ir-fe-dzyt,.ir-fe-dzsc');if(!t)return;e.preventDefault();e.stopPropagation();
  if(t.classList.contains('ir-fe-dzsy'))return ytPick(t.closest('.ir-dz-card'),0,t.closest('.ir-dz-scena'));
  if(t.classList.contains('ir-fe-dzyt'))return ytPick(t.closest('.ir-dz-card'));
  if(t.classList.contains('ir-fe-dzsc'))return ytPick(t.closest('.ir-dz-card'),1);
  if(t.classList.contains('ir-fe-dzadd'))open('add');else open(t.classList.contains('ir-fe-dzdel')?'del':'edit',t.closest('.ir-dz-card'));},true);
tools();new MutationObserver(function(){if(tools.t)return;tools.t=setTimeout(function(){tools.t=0;tools();},200);}).observe(document.body,{childList:true,subtree:true});
})();</script>
    <?php
}, 102);

/* =====================================================================
   4.26.172 (21/12/2026) — Foto nelle finestre di modifica (Andrea: "ho inserito il link di una foto ma non mi compare").
   Sotto ogni campo "foto": anteprima subito, avviso se il link non è un'immagine, i link di pagina di Wikimedia/Wikipedia
   e di Google Immagini diventano da soli il link della foto, e il tasto "📷 Carica dal telefono" (la foto va nella Libreria media).
   ===================================================================== */
add_action('wp_ajax_ir_fe_upload', function () {
    check_ajax_referer('ir_fe', 'nonce');
    if (!current_user_can('upload_files')) wp_send_json_error(['msg' => 'Non puoi caricare file.']);
    if (empty($_FILES['file']['name'])) wp_send_json_error(['msg' => 'Nessuna foto scelta.']);
    $ft = wp_check_filetype((string) $_FILES['file']['name']);
    if (!in_array(strtolower((string) $ft['ext']), ['jpg', 'jpeg', 'png', 'webp', 'gif'], true)) wp_send_json_error(['msg' => 'Va bene solo una foto (jpg, png, webp, gif).']);
    require_once ABSPATH . 'wp-admin/includes/file.php'; require_once ABSPATH . 'wp-admin/includes/media.php'; require_once ABSPATH . 'wp-admin/includes/image.php';
    $id = media_handle_upload('file', 0);
    if (is_wp_error($id)) wp_send_json_error(['msg' => 'Caricamento non riuscito: ' . $id->get_error_message()]);
    $url = wp_get_attachment_image_url($id, 'large') ?: wp_get_attachment_url($id);
    wp_send_json_success(['url' => $url]);
});
add_action('wp_ajax_ir_fe_imgurl', function () { check_ajax_referer('ir_fe', 'nonce'); wp_send_json_success(['url' => ir_fe_img_resolve(wp_unslash($_POST['u'] ?? ''))]); });

add_action('wp_footer', function () {
    if (is_admin() || !is_user_logged_in() || !current_user_can('edit_posts')) return;
    ?>
<style id="irFeImgCss">
.irfe-imgbox{margin-top:6px}
.irfe-imgbox img{display:block;max-width:100%;max-height:140px;border-radius:6px;margin-top:6px;background:#0D0F12}
.irfe-imgbox .irfe-imgwarn{margin:6px 0 0;font-size:13px;color:#ffb347}
.irfe-imgbox .irfe-imgbtns{display:flex;flex-wrap:wrap;gap:6px;margin-top:6px}
.irfe-imgbox .irfe-imgup,.irfe-imgbox .irfe-imgwm{padding:9px 12px;border-radius:6px;border:1px dashed #10B981;background:rgba(16,185,129,.12);color:#fff;font-size:14px;cursor:pointer;flex:1 1 auto}
.irfe-imgbox .irfe-imgwm{border-color:#3fa9ff;background:rgba(63,169,255,.14)}
.irfe-imgbox .irfe-imgcr{margin:4px 0 0;font-size:12px;color:#aab}
.irfe-imgbox .irfe-wm{margin-top:8px;padding:8px;border:1px solid #2a2f38;border-radius:8px;background:#11141a}
.irfe-imgbox .irfe-wmrow{display:flex;gap:6px}
.irfe-imgbox .irfe-wmq{flex:1;min-width:0;padding:8px;border-radius:6px;border:1px solid #333a45;background:#0D0F12;color:#fff;font-size:15px}
.irfe-imgbox .irfe-wmgo{padding:8px 12px;border-radius:6px;border:0;background:#3fa9ff;color:#000;font-weight:700;cursor:pointer}
.irfe-imgbox .irfe-wmmsg{margin:6px 0;font-size:13px;color:#ccd}
.irfe-imgbox .irfe-wmgrid{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:6px;max-height:330px;overflow-y:auto}
.irfe-imgbox .irfe-wmgrid button{padding:0;border:2px solid transparent;border-radius:6px;background:#0D0F12;color:#bbc;font-size:10px;line-height:1.2;cursor:pointer;text-align:left;overflow:hidden}
.irfe-imgbox .irfe-wmgrid button[hidden]{display:none}
.irfe-imgbox .irfe-wmgrid button:focus,.irfe-imgbox .irfe-wmgrid button.is-on{border-color:#10B981}
.irfe-imgbox .irfe-wmgrid img{display:block;width:100%;height:86px;max-height:none;object-fit:cover;margin:0;border-radius:4px 4px 0 0}
.irfe-imgbox .irfe-wmgrid span{display:block;padding:3px 4px;overflow:hidden;text-overflow:ellipsis;white-space:nowrap}
.irfe-imgbox .irfe-wm small{display:block;margin-top:6px;font-size:11px;color:#889}
</style>
<script id="irFeImgJs">(function(){
/* 4.26.189: dopo un salvataggio si torna esattamente dove si era (scheda, posizione e finestra aperta), con la pagina presa fresca dal server */
var lastOp=null;
document.addEventListener('click',function(e){var t=e.target.closest&&e.target.closest('button,a,[role=button],[data-art],[aria-controls]');if(!t)return;if(t.closest('.irfe-box,#irFeTxBtn,.ir-fe-winpen,.ir-fe-dzed,.ir-fixed,.ir-modal,[role=dialog]'))return;lastOp=t;},true);
function cssPath(el){var parts=[];while(el&&el.nodeType===1&&el!==document.body){if(el.id){parts.unshift('#'+CSS.escape(el.id));return parts.join('>');}
  if(el.matches('.ir-card[data-vid]')){parts.unshift('.ir-card[data-vid="'+el.getAttribute('data-vid')+'"]');return parts.join(' ');}
  var i=1,x=el;while((x=x.previousElementSibling))if(x.tagName===el.tagName)i++;parts.unshift(el.tagName.toLowerCase()+':nth-of-type('+i+')');el=el.parentElement;}
  return parts.length?'body>'+parts.join('>'):'';}
window.irFeReload=function(o){o=o||{};var st={p:location.pathname,y:window.pageYOffset,t:Date.now()};if(o.sel)st.s=o.sel;if(o.vid)st.v=o.vid;
  /* 4.26.194: si ricorda anche la scheda che era a metà schermo e quanto distava dall'alto, così si torna lì anche se sopra cambiano altezze (foto, schede) */
  if(!o.sel){try{var bx=document.getElementById('irFe3'),hid=[];document.querySelectorAll('.irfe-box,#irFe3,#irFe,#irFe2').forEach(function(x){var w=x.closest('[id]')||x;if(w.style.visibility!=='hidden'){hid.push(w);w.style.visibility='hidden';}});
    var pe=document.elementFromPoint(window.innerWidth/2,Math.round(window.innerHeight*0.45));hid.forEach(function(w){w.style.visibility='';});
    var an=pe&&pe.closest&&pe.closest('#irRoot .ir-dz-card[id],#irRoot .ir-card[data-vid],#irRoot [id]');
    if(an&&an.id!=='irRoot'){var ap=cssPath(an);if(ap){st.a=ap;st.ao=Math.round(an.getBoundingClientRect().top);}}}catch(e){}}
  var open=document.querySelector('.ir-fixed[role=dialog]:not([hidden]):not(.ir-consent),#irModal:not([hidden]),.ir-modal:not([hidden])');
  if(open&&lastOp&&document.contains(lastOp)){var op=cssPath(lastOp);if(op)st.o=op;}
  try{sessionStorage.setItem('irFeBack',JSON.stringify(st));}catch(e){}
  var u=new URL(location.href);u.hash='';u.searchParams.set('irfe',String(Date.now()));if(o.vid)u.searchParams.set('brano',o.vid);location.replace(u.toString());};
function back(){var st=null;try{st=JSON.parse(sessionStorage.getItem('irFeBack')||'null');sessionStorage.removeItem('irFeBack');}catch(e){}
  try{var u=new URL(location.href);if(u.searchParams.has('irfe')){u.searchParams.delete('irfe');history.replaceState(history.state,'',u.toString());}}catch(e){}
  if(!st||st.p!==location.pathname||Date.now()-st.t>120000)return;
  var cv=[].slice.call(document.querySelectorAll('#irRoot .ir-card,#irRoot .ir-section,#irRoot .ir-dz-card'));
  var el=null;try{el=st.s?document.querySelector(st.s):null;}catch(e){}
  var an=null;try{an=!el&&st.a?document.querySelector(st.a):null;}catch(e){}
  /* 4.26.194: la posizione si ricalcola ogni volta che la pagina cambia altezza (foto che arrivano, schede che si disegnano), finché non scorri tu */
  var moved=false,t0=Date.now(),ro=null;
  function stop(){moved=true;if(ro)ro.disconnect();}
  ['wheel','touchstart','keydown','mousedown'].forEach(function(ev){window.addEventListener(ev,stop,{once:true,passive:true});});
  function place(){if(moved)return;if(Date.now()-t0>9000){stop();return;}
    if(el||an)cv.forEach(function(c){c.style.contentVisibility='visible';});
    if(el){var r=el.getBoundingClientRect(),h=window.innerHeight;window.scrollTo(0,Math.max(0,window.pageYOffset+r.top-Math.max(80,(h-Math.min(r.height,h*0.8))/2)));}
    else if(an){window.scrollTo(0,Math.max(0,window.pageYOffset+an.getBoundingClientRect().top-(st.ao||0)));}
    else if(!st.v)window.scrollTo(0,st.y);}
  if(!st.v){try{document.documentElement.style.overflowAnchor='none';}catch(e){}place();[300,900,1800,3000,5000].forEach(function(ms){setTimeout(place,ms);});
    if(window.ResizeObserver){var rt=0;ro=new ResizeObserver(function(){clearTimeout(rt);rt=setTimeout(place,60);});ro.observe(document.getElementById('irRoot')||document.body);}
    setTimeout(function(){try{document.documentElement.style.overflowAnchor='';}catch(e){}},9500);}
  if(el){el.style.outline='3px solid #10B981';el.style.outlineOffset='3px';setTimeout(function(){el.style.outline='';el.style.outlineOffset='';},3000);}
  if(st.o)setTimeout(function(){var b=null;try{b=document.querySelector(st.o);}catch(e){}if(b)b.click();},st.v?1200:700);}
if(document.readyState==='complete')setTimeout(back,200);else window.addEventListener('load',function(){setTimeout(back,200);});
var U=<?php echo wp_json_encode(admin_url('admin-ajax.php')); ?>,N=<?php echo wp_json_encode(wp_create_nonce('ir_fe')); ?>;
function fix(u){u=(u||'').trim();var m=u.match(/[?&]imgurl=([^&]+)/);if(m){try{u=decodeURIComponent(m[1]);}catch(e){}}
  m=u.match(/(?:wikimedia|wikipedia)\.org\/.*?(?:File|Immagine|Image|Datei|Fichier|Archivo):([^?#&\/]+)/i);
  if(m){var n=m[1];try{n=decodeURIComponent(n);}catch(e){}u='https://commons.wikimedia.org/wiki/Special:FilePath/'+encodeURIComponent(n)+'?width=1000';}return u;}
window.irFeImg=function(inp,opt){opt=opt||{};if(!inp)return;var box=inp.nextElementSibling&&inp.nextElementSibling.classList&&inp.nextElementSibling.classList.contains('irfe-imgbox')?inp.nextElementSibling:null;
  if(!box){box=document.createElement('div');box.className='irfe-imgbox';
    box.innerHTML='<img alt="" hidden><p class="irfe-imgwarn" hidden></p><p class="irfe-imgcr" hidden></p><div class="irfe-imgbtns"><button type="button" class="irfe-imgwm">🔎 Cerca una foto libera</button><button type="button" class="irfe-imgup">📷 Carica dal telefono</button></div><input type="file" accept="image/*" hidden>'+
      '<div class="irfe-wm" hidden><div class="irfe-wmrow"><input type="search" class="irfe-wmq" placeholder="Cosa cerco? (anche in inglese)"><button type="button" class="irfe-wmgo">Cerca</button></div><p class="irfe-wmmsg"></p><div class="irfe-wmgrid"></div><small>Foto da Wikimedia Commons, Flickr e altri archivi (Openverse), solo con licenza libera che permette l’uso sul sito. Prima le orizzontali e le più grandi. Tocca quella giusta.</small></div>';
    inp.parentNode.insertBefore(box,inp.nextSibling);
    var im=box.querySelector('img'),w=box.querySelector('.irfe-imgwarn'),fi=box.querySelector('input[type=file]');
    im.onload=function(){w.hidden=true;im.hidden=false;};im.setAttribute('referrerpolicy','no-referrer');
    im.onerror=function(){im.hidden=true;w.hidden=false;w.textContent='⚠ Con questo link la foto non si vede. Serve il link della foto stessa (tieni premuto sulla foto → "Copia indirizzo immagine"), oppure caricala dal telefono.';};
    var last='';function upd(){inp.value=fix(inp.value);var u=inp.value.trim();if(u===last)return;last=u;show();
      if(/^https?:\/\//i.test(u)&&!/\.(jpe?g|png|webp|gif|avif)(\?|#|$)/i.test(u)&&u.indexOf('Special:FilePath')<0){w.hidden=false;w.textContent='Cerco la foto in quella pagina…';
        var fd=new FormData();fd.append('action','ir_fe_imgurl');fd.append('nonce',N);fd.append('u',u);
        fetch(U,{method:'POST',body:fd,credentials:'same-origin'}).then(function(r){return r.json();}).then(function(r){if(r&&r.success&&r.data.url&&r.data.url!==u&&inp.value.trim()===u){inp.value=r.data.url;last=r.data.url;}show();}).catch(function(){show();});}}
    inp.addEventListener('change',upd);inp.addEventListener('blur',upd);
    box.querySelector('.irfe-imgup').addEventListener('click',function(){fi.click();});
    var wm=box.querySelector('.irfe-wm'),wq=box.querySelector('.irfe-wmq'),wg=box.querySelector('.irfe-wmgrid'),wmsg=box.querySelector('.irfe-wmmsg'),cr=box.querySelector('.irfe-imgcr'),res=[];
    function crShow(t){cr.textContent=t?'Foto: '+t:'';cr.hidden=!t;}
    if(opt.cred&&opt.cred.value)crShow(opt.cred.value);
    function wmTxt(h){try{return (new DOMParser().parseFromString('<body>'+(h||''),'text/html').body.textContent||'').replace(/\s+/g,' ').trim();}catch(e){return '';}}
    function wmParse(j){var p=(j&&j.query&&j.query.pages)||[],o=[];p.sort(function(a,b){return (a.index||0)-(b.index||0);});
      p.forEach(function(x){var ii=x.imageinfo&&x.imageinfo[0];if(!ii||!ii.thumburl||o.length>=12)return;if(['image/jpeg','image/png','image/webp','image/gif'].indexOf(ii.mime)<0)return;
        var m=ii.extmetadata||{},l=wmTxt(m.LicenseShortName&&m.LicenseShortName.value);if(!l||/fair use|non[- ]?free|\bNC\b/i.test(l))return;
        var a=wmTxt(m.Artist&&m.Artist.value);if(a.length>80)a=a.slice(0,77)+'…';
        o.push({u:ii.thumburl,t:ii.thumburl.replace('/960px-','/330px-'),a:a||'Autore sconosciuto',l:l,s:ii.descriptionurl||'',w:ii.width||0,h:ii.height||0,src:'Wikimedia Commons'});});return o;}
    /* 4.26.206 (Andrea): più archivi di foto libere (Openverse: Flickr e altri musei e archivi), solo licenze che permettono anche l'uso commerciale
       (sul sito c'è il tasto delle donazioni); prima le orizzontali e le più grandi */
    function ovParse(j){var o=[];((j&&j.results)||[]).forEach(function(x){if(!x.url||o.length>=16)return;var lic=(x.license||'').toLowerCase();if(/nc|nd/.test(lic))return;
      var l=lic==='pdm'||lic==='cc0'?(lic==='cc0'?'CC0':'Pubblico dominio'):'CC '+lic.toUpperCase().replace(/-/g,'-')+(x.license_version?' '+x.license_version:'');
      var a=(x.creator||'').replace(/\s+/g,' ').trim();if(a.length>80)a=a.slice(0,77)+'…';var srcN=(x.source||x.provider||'').replace(/^./,function(c){return c.toUpperCase();});
      o.push({u:x.url,t:x.thumbnail||x.url,a:a||'Autore sconosciuto',l:l,s:x.foreign_landing_url||'',w:x.width||0,h:x.height||0,src:srcN==='Wikimedia'?'Wikimedia Commons':(srcN||'Openverse')});});return o;}
    function best(r){var seen={};r=r.filter(function(x){var k=x.u.split('?')[0];if(seen[k])return false;seen[k]=1;return true;});
      return r.map(function(x,i){x._i=i;x._o=x.w&&x.h?(x.w/x.h>=1.2?2:(x.w/x.h>=0.95?1:0)):1;x._p=Math.min(x.w||0,4000)*Math.min(x.h||0,3000);return x;})
        .sort(function(a,b){return (b._o-a._o)||((b._p>=600*400)-(a._p>=600*400))||(a._i-b._i);});}
    function ovGo(q,base){var u='https://api.openverse.org/v1/images/?'+new URLSearchParams({q:q,license_type:'commercial',page_size:'20',mature:'false'}).toString();
      return fetch(u,{credentials:'omit',referrerPolicy:'no-referrer'}).then(function(r){if(!r.ok)throw new Error('HTTP '+r.status);return r.json();}).then(function(j){return ovParse(j);}).catch(function(){return [];});}
    function wmShow(r){res=r;wmsg.textContent=r.length?'':'Nessuna foto libera trovata: prova con altre parole (anche in inglese).';wg.innerHTML=r.map(function(x,i){var d=document.createElement('div');d.textContent=(x._o===2?'▭ orizzontale · ':'')+(x.w?x.w+'×'+x.h+' · ':'')+x.a+' · '+x.l+' · '+(x.src||'Wikimedia Commons');return '<button type="button" data-i="'+i+'"><img src="'+x.t.replace(/"/g,'&quot;')+'" alt="" loading="lazy" referrerpolicy="no-referrer"><span>'+d.innerHTML+'</span></button>';}).join('');
      wg.querySelectorAll('img').forEach(function(im){im.addEventListener('error',function(){var x=res[+im.parentNode.getAttribute('data-i')];if(x&&im.getAttribute('src')!==x.u){im.setAttribute('src',x.u);}else{im.parentNode.hidden=true;if(!wg.querySelector('button:not([hidden])'))wmsg.textContent='Le foto trovate non si aprono: prova con altre parole.';}});});}
    function wmSrv(q,why){var fd=new FormData();fd.append('action','ir_fe_wmsearch');fd.append('nonce',N);fd.append('q',q);
      fetch(U,{method:'POST',body:fd,credentials:'same-origin'}).then(function(r){return r.json();}).then(function(r){if(!r||!r.success){wmsg.textContent=((r&&r.data&&r.data.msg)||'Errore.')+(why?' ('+why+')':'');return;}wmShow(best(r.data.r));})
      .catch(function(){wmsg.textContent='Connessione assente, riprova.'+(why?' ('+why+')':'');});}
    var WSTOP=' il lo la i gli le un uno una di da del dello della dei degli delle dal dalla dai al allo alla ai agli alle nel nella nei nelle sul sulla sui con per tra fra via e ed o a ad in che come anni the of and ',
      WEN={canzoni:'songs',canzone:'song',musica:'music',telefono:'phone',telefonino:'mobile phone',cellulare:'mobile phone',cellulari:'mobile phones',macchina:'car',scuola:'school',gioco:'game',giochi:'games',televisione:'television',bambini:'children',calcio:'football',mare:'beach',vacanze:'holiday',cassetta:'cassette',disco:'record',radio:'radio',computer:'computer',zaino:'backpack',moneta:'coin',gettone:'token',bicicletta:'bicycle',festa:'party',ballo:'dance',discoteca:'discotheque',cantante:'singer'};
    function wmQs(q){var w=q.toLowerCase().replace(/[^\p{L}\p{N}' ]+/gu,' ').split(/\s+/).filter(function(x){return x.length>2&&WSTOP.indexOf(' '+x+' ')<0;}),out=[q];
      var en=w.map(function(x){return WEN[x]||x;}).join(' ');if(w.length&&en!==w.join(' '))out.push(en);
      w.slice().sort(function(a,b){return b.length-a.length;}).slice(0,3).forEach(function(x){out.push(WEN[x]||x);});
      return out.filter(function(x,k){return x&&out.indexOf(x)===k;});}
    function wmGo(){var q=wq.value.trim();if(!q){wmsg.textContent='Scrivi cosa cercare.';return;}wmsg.textContent='Cerco su Wikimedia e negli altri archivi liberi…';wg.innerHTML='';wmStep(q,wmQs(q),0,0);}
    function wmStep(q0,qs,k,n){var q=qs[k];
      var u='https://commons.wikimedia.org/w/api.php?'+new URLSearchParams({action:'query',format:'json',formatversion:'2',origin:'*',generator:'search',gsrnamespace:'6',gsrlimit:'20',gsrsearch:q+' filetype:bitmap',prop:'imageinfo',iiprop:'url|extmetadata|mime|size',iiurlwidth:'960',iiextmetadatafilter:'Artist|LicenseShortName'}).toString();
      fetch(u,{credentials:'omit',referrerPolicy:'no-referrer'}).then(function(r){if(!r.ok)throw new Error('HTTP '+r.status);return r.json();}).then(function(j){if(j&&j.error)throw new Error(j.error.code||'errore');
          var r=(j&&j.query)?wmParse(j):[];
          return ovGo(q).then(function(ov){r=best(r.concat(ov));
            if(!r.length&&k+1<qs.length){wmsg.textContent='Niente per «'+q+'», provo con «'+qs[k+1]+'»…';wmStep(q0,qs,k+1,0);return;}
            wmShow(r);if(r.length&&k>0)wmsg.textContent='Niente per «'+q0+'»: ecco le foto per «'+q+'».';});})
      .catch(function(e){var w=(e&&e.message)||'errore';if(!n&&/busy|429|5\d\d/i.test(w)){wmsg.textContent='Wikimedia è lento, riprovo…';setTimeout(function(){wmStep(q0,qs,k,1);},2500);return;}ovGo(q).then(function(ov){if(ov.length){wmShow(best(ov));return;}wmSrv(q,'telefono: '+w);});});}
    box.querySelector('.irfe-imgwm').addEventListener('click',function(){wm.hidden=!wm.hidden;if(!wm.hidden){if(!wq.value)wq.value=(opt.q?opt.q():'')||'';if(wq.value)wmGo();else wq.focus();}});
    box.querySelector('.irfe-wmgo').addEventListener('click',wmGo);
    wq.addEventListener('keydown',function(e){if(e.key==='Enter'){e.preventDefault();e.stopPropagation();wmGo();}});
    wg.addEventListener('click',function(e){var b=e.target.closest('button[data-i]');if(!b)return;var x=res[+b.getAttribute('data-i')];
      inp.value=x.u;last=x.u;inp.dispatchEvent(new Event('change'));var c=x.a+' · '+x.l+' · '+(x.src||'Wikimedia Commons');if(opt.cred)opt.cred.value=c;if(opt.src)opt.src.value=x.s;crShow(c);wm.hidden=true;show();});
    inp.addEventListener('input',function(){if(opt.cred&&opt.cred.type==='hidden'){opt.cred.value='';if(opt.src)opt.src.value='';crShow('');}});
    fi.addEventListener('change',function(){if(!fi.files||!fi.files[0])return;var b=box.querySelector('.irfe-imgup');b.disabled=true;b.textContent='Carico la foto…';
      var fd=new FormData();fd.append('action','ir_fe_upload');fd.append('nonce',N);fd.append('file',fi.files[0]);
      fetch(U,{method:'POST',body:fd,credentials:'same-origin'}).then(function(r){return r.json();}).then(function(r){b.disabled=false;b.textContent='📷 Carica dal telefono';
        if(!r||!r.success){w.hidden=false;w.textContent=(r&&r.data&&r.data.msg)||'Caricamento non riuscito.';return;}inp.value=r.data.url;inp.dispatchEvent(new Event('change'));show();})
      .catch(function(){b.disabled=false;b.textContent='📷 Carica dal telefono';w.hidden=false;w.textContent='Connessione assente, riprova.';});fi.value='';});
    box._show=show;}
  function show(){var im=box.querySelector('img'),w=box.querySelector('.irfe-imgwarn'),u=inp.value.trim();
    if(/^https?:\/\//i.test(u)){im.src=u;}else{im.hidden=true;w.hidden=true;im.removeAttribute('src');}}
  (box._show||show)();};
})();</script>
    <?php
}, 98);

/* 4.26.174: i nomi delle finestre cambiati da Andrea si vedono a tutti (la finestra si scrive dallo script del sito, quindi si cambia qui). */
add_action('wp_footer', function () {
    if (is_admin()) return;
    $map = ir_fe_wt_map();
    if (!$map) return;
    ?>
<script id="irWinTitles">(function(){var M=<?php echo wp_json_encode($map); ?>;
function fix(){document.querySelectorAll('.ir-win-bar>span:not(.ir-win-dots)').forEach(function(sp){var o=sp.getAttribute('data-ir-wt'),t=null;
  if(!o){o='';sp.childNodes.forEach(function(n){if(n.nodeType===3&&!t&&n.textContent.trim()){t=n;}});if(!t)return;o=t.textContent.replace(/\s*·\s*$/,'').trim();}
  else{sp.childNodes.forEach(function(n){if(n.nodeType===3&&!t&&n.textContent.trim())t=n;});}
  var nv=M[o.toLowerCase()];if(!nv||!t)return;sp.setAttribute('data-ir-wt',o);var keep=/·\s*$/.test(t.textContent)?' · ':'';if(t.textContent!==nv+keep)t.textContent=nv+keep;});}
fix();new MutationObserver(function(){if(fix.t)return;fix.t=setTimeout(function(){fix.t=0;fix();},100);}).observe(document.body,{childList:true,subtree:true});
})();</script>
    <?php
}, 103);

/* =====================================================================
   4.26.184 (21/12/2026) — "🔎 Cerca una foto libera" (Andrea: "metti un tasto per trovare la fotografia appropriata in automatico").
   Regola fissa: solo foto con licenza libera → si cerca SOLO su Wikimedia Commons (dal server del sito), si mostrano alcune
   proposte con autore e licenza, Andrea tocca quella giusta; autore e licenza si salvano come credito (Dizionario e biografie).
   ===================================================================== */
add_action('wp_ajax_ir_fe_wmsearch', function () {
    check_ajax_referer('ir_fe', 'nonce');
    if (!current_user_can('edit_posts')) wp_send_json_error(['msg' => 'Non puoi cercare foto.']);
    $q = trim(sanitize_text_field(wp_unslash($_POST['q'] ?? '')));
    if ($q === '') wp_send_json_error(['msg' => 'Scrivi cosa cercare.']);
    $key = 'ir_wm_' . md5(mb_strtolower($q));
    $out = get_transient($key);
    if (!is_array($out)) {
        $url = add_query_arg(['action' => 'query', 'format' => 'json', 'formatversion' => 2, 'generator' => 'search', 'gsrnamespace' => 6, 'gsrlimit' => 15,
            'gsrsearch' => $q . ' filetype:bitmap', 'prop' => 'imageinfo', 'iiprop' => 'url|extmetadata|mime', 'iiurlwidth' => 960,
            'iiextmetadatafilter' => 'Artist|LicenseShortName|UsageTerms|Credit'], 'https://commons.wikimedia.org/w/api.php');
        $r = wp_remote_get($url, ['timeout' => 12, 'user-agent' => 'InfiniteRhythms/1.0 (WordPress plugin; ' . home_url('/') . ')']);
        if (is_wp_error($r) || (int) wp_remote_retrieve_response_code($r) !== 200) wp_send_json_error(['msg' => 'Il sito non riesce a parlare con Wikimedia (' . (is_wp_error($r) ? $r->get_error_message() : 'codice ' . wp_remote_retrieve_response_code($r)) . ').']);
        $j = json_decode((string) wp_remote_retrieve_body($r), true);
        if (!is_array($j) || isset($j['error'])) wp_send_json_error(['msg' => 'Wikimedia ha risposto con un errore (' . (is_array($j) ? (string) ($j['error']['code'] ?? '?') : 'risposta non valida') . '): riprova tra un minuto.']);
        $pages = (array) ($j['query']['pages'] ?? []);
        usort($pages, function ($a, $b) { return ((int) ($a['index'] ?? 0)) <=> ((int) ($b['index'] ?? 0)); });
        $out = [];
        foreach ($pages as $p) {
            $ii = $p['imageinfo'][0] ?? null;
            if (!$ii || empty($ii['thumburl']) || !in_array($ii['mime'] ?? '', ['image/jpeg', 'image/png', 'image/webp', 'image/gif'], true)) continue;
            $m = (array) ($ii['extmetadata'] ?? []);
            $lic = trim(wp_strip_all_tags((string) ($m['LicenseShortName']['value'] ?? '')));
            if ($lic === '' || preg_match('~fair use|non[- ]?free~i', $lic)) continue;
            $art = trim(preg_replace('~\s+~', ' ', wp_strip_all_tags(html_entity_decode((string) ($m['Artist']['value'] ?? ''), ENT_QUOTES, 'UTF-8'))));
            if (mb_strlen($art) > 80) $art = mb_substr($art, 0, 77) . '…';
            $out[] = ['u' => esc_url_raw($ii['thumburl']), 't' => esc_url_raw(str_replace('/960px-', '/330px-', $ii['thumburl'])), 'a' => $art !== '' ? $art : 'Autore sconosciuto',
                'l' => $lic, 's' => esc_url_raw($ii['descriptionurl'] ?? '')];
            if (count($out) >= 12) break;
        }
        if ($out) set_transient($key, $out, DAY_IN_SECONDS);
    }
    if (!$out) wp_send_json_error(['msg' => 'Nessuna foto libera trovata: prova con altre parole (anche in inglese).']);
    wp_send_json_success(['r' => $out]);
});
