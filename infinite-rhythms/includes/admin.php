<?php
if (!defined('ABSPATH')) exit;

/* ---------- scheda del brano ---------- */
add_filter('enter_title_here', function ($t, $post) { return $post->post_type === 'ir_brano' ? 'Titolo della canzone (es. Take On Me)' : $t; }, 10, 2);

add_action('add_meta_boxes', function () {
    add_meta_box('ir_brano_dati', 'Dati del brano', 'ir_metabox', 'ir_brano', 'normal', 'high');
});

function ir_metabox($post) {
    wp_nonce_field('ir_save_brano', 'ir_nonce');
    $g = get_post_meta($post->ID, '_ir_genere', true);
    if (!$g && isset($_GET['ir_genere'])) $g = sanitize_key($_GET['ir_genere']);
    if (!$g && $post->post_status === 'auto-draft') $g = (string) get_user_meta(get_current_user_id(), 'ir_last_genere', true); // l'ultima pagina usata
    $yt = get_post_meta($post->ID, '_ir_youtube', true);
    $f = function ($k) use ($post) { return esc_attr(get_post_meta($post->ID, $k, true)); };
    $num = $post->menu_order ? (int) $post->menu_order : '';
    ?>
    <style>
      .ir-mb{display:grid;grid-template-columns:1fr 1fr;gap:16px 22px;max-width:980px}
      .ir-mb label{display:block;font-weight:600;margin-bottom:4px}
      .ir-mb input[type=text],.ir-mb input[type=number],.ir-mb select,.ir-mb textarea{width:100%}
      .ir-mb .full{grid-column:1/-1}
      .ir-mb .hint{color:#646970;font-size:12px;margin-top:3px}
      .ir-prev{display:flex;gap:14px;align-items:center;margin-top:8px}
      .ir-prev img{width:200px;aspect-ratio:16/9;object-fit:cover;background:#111;border-radius:4px}
      .ir-mb-page{background:#14111c;color:#fff;border-left:6px solid #ff2a8a;border-radius:6px;padding:10px 14px;margin:0 0 14px}
      .ir-mb-page label{display:block;font-weight:700;margin-bottom:6px;color:#ff7ad9}
      .ir-mb-page select{width:100%;max-width:520px;font-size:16px;min-height:40px}
      .ir-mb-nav{display:flex;flex-wrap:wrap;align-items:center;justify-content:space-between;gap:8px;margin:0 0 14px;padding:8px 10px;background:#f6f7f7;border:1px solid #dcdcde;border-radius:6px}
      .ir-mb-nav span{font-size:13px}
      @media(max-width:782px){.ir-mb-nav{display:none}}
      .ir-mb-more{margin-top:4px;border:1px solid #dcdcde;border-radius:6px;padding:8px 12px;background:#fafafa}
      .ir-mb-more summary{cursor:pointer;font-weight:600}
      .ir-mb-more .ir-mb{margin-top:10px}
      .ir-title-lbl{display:block;font-weight:700;font-size:14px;margin:0 0 6px}
      .ir-art-top{margin:0 0 14px}
      .ir-art-top label{display:block;font-weight:700;font-size:14px;margin:0 0 6px}
      .ir-art-top input{width:100%;font-size:1.7em;padding:3px 8px;line-height:100%;height:1.7em;min-height:44px;box-sizing:border-box}
      @media(max-width:782px){
        .ir-mb{grid-template-columns:1fr}
        .ir-mb input[type=text],.ir-mb input[type=url],.ir-mb input[type=number],.ir-mb select{font-size:16px;min-height:44px}
        .ir-prev img{width:140px}
        body.post-type-ir_brano #wpbody-content{padding-bottom:84px}
        .ir-mbar.has-nav{grid-template-columns:.8fr 1.3fr .8fr 1.1fr .8fr}
        .ir-mbar button:disabled{opacity:.35}
        .ir-mbar{position:fixed;left:0;right:0;bottom:0;z-index:9990;display:grid;grid-template-columns:1.4fr 1.2fr 1fr;gap:6px;padding:8px 10px calc(8px + env(safe-area-inset-bottom));background:#14111c;box-shadow:0 -4px 16px rgba(0,0,0,.35)}
        .ir-mbar a,.ir-mbar button{display:flex;flex-direction:column;align-items:center;justify-content:center;gap:2px;min-height:48px;border:0;border-radius:6px;background:#2a2238;color:#fff;font-size:11px;font-weight:600;text-decoration:none;cursor:pointer}
        .ir-mbar span{font-size:18px;line-height:1}
        .ir-mbar .is-save{background:#ff2a8a;font-size:13px}
      }
      @media(min-width:783px){.ir-mbar{display:none}}
      .ir-mb input[type=url]{width:100%}
      .ir-dv-box{background:#fff8e1;border:1px solid #ffb300;border-left:6px solid #ffb300;border-radius:6px;padding:10px 12px;margin:0 0 10px}
      .ir-dv-box ul{margin:6px 0 8px 18px;list-style:disc}
      .ir-dv-box li{margin:2px 0}
      .ir-dv-box label{font-weight:600}
      .ir-yf{margin:10px 0 0;display:flex;gap:10px;align-items:center;flex-wrap:wrap}
      .ir-yf .button{min-height:42px;font-size:15px}
      .ir-yf-list{margin-top:10px;display:grid;gap:8px}
      .ir-yf-it{display:flex;gap:10px;align-items:center;background:#f6f7f7;border:1px solid #dcdcde;border-left:4px solid #c3c4c7;border-radius:8px;padding:8px}
      .ir-yf-it.best{border-left-color:#00a32a;background:#f0fbf3}
      .ir-yf-it img{width:120px;height:68px;object-fit:cover;border-radius:4px;flex:none}
      .ir-yf-it .t{flex:1;min-width:0;font-size:13px;line-height:1.35}
      .ir-yf-it .t b{display:block;font-size:14px;word-break:break-word}
      .ir-yf-it .bd{display:inline-block;font-size:11px;font-weight:700;padding:1px 6px;border-radius:3px;margin:3px 4px 0 0;background:#dcdcde;color:#1d2327}
      .ir-yf-it .bd.ok{background:#00a32a;color:#fff}.ir-yf-it .bd.au{background:#2271b1;color:#fff}
      .ir-yf-it .button{flex:none;min-height:40px}
      @media (max-width:600px){.ir-yf-it{flex-wrap:wrap}.ir-yf-it img{width:100%;height:auto;aspect-ratio:16/9}.ir-yf-it .button{width:100%}}
    </style>
    <div class="ir-mb-page" id="irMbPage">
      <label for="ir_genere">📼 In quale pagina va? *</label>
      <select id="ir_genere" name="ir_genere" required>
        <option value="">— scegli la pagina —</option>
        <?php echo ir_genre_options($g); ?>
      </select>
    </div>
    <div class="ir-mb">
      <div id="irArtWrap">
        <label for="ir_artista">🎤 Artista *</label>
        <input type="text" id="ir_artista" name="ir_artista" value="<?php echo $f('_ir_artista'); ?>" required autocomplete="off">
      </div>
      <div>
        <label for="ir_anno">📅 Anno</label>
        <input type="number" inputmode="numeric" id="ir_anno" name="ir_anno" min="1900" max="2100" value="<?php echo $f('_ir_anno'); ?>">
      </div>
      <div class="full">
        <label for="ir_youtube">▶️ Link del video YouTube *</label>
        <input type="url" inputmode="url" id="ir_youtube" name="ir_youtube" value="<?php echo esc_attr($yt ? 'https://www.youtube.com/watch?v=' . $yt : ''); ?>" placeholder="Incolla qui il link del video" required autocomplete="off">
        <div class="ir-prev"><img id="ir_yt_img" alt="" src="<?php echo $yt ? esc_url('https://i.ytimg.com/vi/' . $yt . '/hqdefault.jpg') : ''; ?>"><span class="hint" id="ir_yt_msg"><?php echo $yt ? 'Video riconosciuto ✔' : 'Incolla il link: titolo e artista si compilano da soli se sono vuoti.'; ?></span></div>
        <div class="ir-yf"><button type="button" class="button" id="ir_yt_find">🔎 Trova il video ufficiale</button> <span class="hint" id="ir_yf_msg">Scrivi titolo e artista: cerco il video ufficiale su YouTube.</span></div>
        <div class="ir-yf-list" id="ir_yf_list" hidden></div>
      </div>
      <div class="full">
        <?php $cov = (string) get_post_meta($post->ID, '_ir_cover', true); ?>
        <label for="ir_cover">🖼️ Immagine di “Lo sapevi che…” (facoltativa)</label>
        <div style="display:flex;gap:8px;flex-wrap:wrap;align-items:center">
          <input type="url" inputmode="url" id="ir_cover" name="ir_cover" value="<?php echo esc_attr($cov); ?>" placeholder="Incolla il link di un’immagine oppure caricala" style="flex:1 1 280px">
          <button type="button" class="button" id="ir_cover_btn">📤 Carica o scegli</button>
          <button type="button" class="button" id="ir_cover_x"<?php echo $cov ? '' : ' hidden'; ?>>✖ Togli</button>
        </div>
        <div class="ir-prev"><img id="ir_cover_img" alt="" src="<?php echo esc_url($cov); ?>"<?php echo $cov ? '' : ' hidden'; ?>><span class="hint">Vuoto = resta la miniatura del video. ⚠ Solo copertine e foto con licenza libera (es. Wikimedia Commons) o tue.</span></div>
        <script>jQuery(function($){
          var f=$('#ir_cover'),im=$('#ir_cover_img'),x=$('#ir_cover_x');
          function show(){var v=$.trim(f.val());im.attr('src',v).prop('hidden',!v);x.prop('hidden',!v);}
          f.on('input change',show);
          x.on('click',function(e){e.preventDefault();f.val('');show();});
          $('#ir_cover_btn').on('click',function(e){e.preventDefault();if(!window.wp||!wp.media){alert('Libreria non disponibile: incolla il link.');return;}
            var fr=wp.media({title:'Scegli la copertina',button:{text:'Usa questa immagine'},library:{type:'image'},multiple:false});
            fr.on('select',function(){var a=fr.state().get('selection').first().toJSON();var u=(a.sizes&&a.sizes.large?a.sizes.large.url:a.url);f.val(u);show();});fr.open();});
        });</script>
      </div>
      <div class="full">
        <label for="ir_curiosita" style="display:flex;align-items:center;gap:10px;flex-wrap:wrap">💡 Testo (curiosità) <button type="button" class="button button-primary" id="ir_ai_btn">✨ Compila con l’IA</button> <button type="button" class="button" id="ir_wk_btn">📖 Solo Wikipedia</button> <?php $old = (string) get_post_meta($post->ID, '_ir_curiosita_old', true); if (trim(wp_strip_all_tags($old)) !== ''): ?><button type="button" class="button" id="ir_old_btn" title="Rimette il testo che c'era prima che l'IA lo riscrivesse">↩ Rimetti il testo di prima</button><?php endif; ?> <span id="ir_wk_msg" style="font-weight:600"></span></label>
        <input type="hidden" name="ir_ai_done" id="ir_ai_done" value=""><input type="hidden" name="ir_ai_dv" id="ir_ai_dv" value="">
        <?php $dv = array_filter((array) get_post_meta($post->ID, '_ir_ai_check', true)); ?>
        <div class="ir-dv-box" id="ir_dv_box"<?php echo $dv ? '' : ' hidden'; ?>>
          <strong>⚠ Da verificare</strong> <span class="hint">(avvisi dati dall’IA quando ha scritto la scheda)</span>
          <ul id="ir_dv_list"><?php foreach ($dv as $x) echo '<li>' . esc_html($x) . '</li>'; ?></ul>
          <label><input type="checkbox" name="ir_dv_clear" value="1"> ✔ Ho controllato: togli l’avviso quando salvo</label>
        </div><?php $fo = trim((string) get_post_meta($post->ID, '_ir_fonti', true)); if ($fo !== '') echo '<div class="hint" style="margin:6px 0;white-space:pre-wrap">📚 <strong>Fonti controllate:</strong> ' . make_clickable(esc_html($fo)) . '</div>'; ?><?php if (trim(wp_strip_all_tags($old)) !== '') echo '<textarea id="ir_old_html" hidden>' . esc_textarea($old) . '</textarea>'; ?>
        <div class="hint" style="margin-bottom:6px">Scrivi come in un documento: usa <b>B</b> per il grassetto e il pulsante dell’<b>elenco puntato</b> per i punti. Vai a capo con Invio per un nuovo paragrafo. Il testo comparirà così nella finestra delle curiosità.</div>
        <?php wp_editor(ir_cur_html(get_post_meta($post->ID, '_ir_curiosita', true)), 'ir_curiosita', [
            'textarea_name' => 'ir_curiosita', 'textarea_rows' => 12, 'media_buttons' => false, 'wpautop' => false, 'teeny' => false,
            'tinymce' => ['toolbar1' => 'bold,italic,underline,bullist,numlist,link,unlink,removeformat,undo,redo', 'toolbar2' => '', 'block_formats' => 'Paragrafo=p', 'content_style' => 'body{font-size:15px;line-height:1.6}'],
            'quicktags' => ['buttons' => 'strong,em,ul,ol,li,link'],
        ]); ?>
      </div>
      <details class="full ir-mb-more"<?php echo ($f('_ir_versione') !== '' || $num !== '') ? ' open' : ''; ?>>
        <summary>Altre opzioni (versione, posizione, scelte di Andrea)</summary>
        <div class="ir-mb">
          <div class="full">
            <label for="ir_versione">Versione / remix</label>
            <input type="text" id="ir_versione" name="ir_versione" value="<?php echo $f('_ir_versione'); ?>" placeholder="es. Club Mix, Radio Edit…">
          </div>
          <div>
            <label for="ir_numero">Posizione nella pagina</label>
            <input type="number" inputmode="numeric" min="1" id="ir_numero" name="ir_numero" value="<?php echo esc_attr($num); ?>" placeholder="vuoto = in fondo">
          </div>
          <div style="align-self:end">
            <label style="font-weight:400"><input type="checkbox" name="ir_scelta" value="1" <?php checked((bool) get_post_meta($post->ID, '_ir_scelta', true)); ?>> ⭐ Tra “Le scelte di Andrea”</label>
          </div>
        </div>
      </details>
    </div>
    <?php
    // brani della stessa pagina, nello stesso ordine del sito: per passare al precedente/successivo senza tornare all'elenco
    $prev = $next = 0; $pos = -1; $tot = 0; $pname = '';
    if ($g && $post->post_status !== 'auto-draft') {
        $sib = get_posts(['post_type' => 'ir_brano', 'post_status' => ['publish', 'draft', 'pending', 'future', 'private'], 'numberposts' => -1, 'fields' => 'ids',
            'meta_key' => '_ir_genere', 'meta_value' => $g, 'orderby' => ['menu_order' => 'ASC', 'date' => 'ASC']]);
        $pos = array_search((int) $post->ID, array_map('intval', $sib), true);
        $tot = count($sib);
        if ($pos !== false) { $prev = $pos > 0 ? (int) $sib[$pos - 1] : 0; $next = $pos < $tot - 1 ? (int) $sib[$pos + 1] : 0; } else $pos = -1;
    }
    if ($g) { $pg = ir_page($g); $gl = ir_genres(); $pname = $pg ? $pg['nome'] : ($gl[$g]['label'] ?? $g); }
    $list = admin_url('edit.php?post_type=ir_brano' . ($g ? '&ir_genere=' . $g : ''));
    $saveLbl = $post->post_status === 'publish' ? 'Aggiorna' : 'Pubblica';
    ?>
    <input type="hidden" name="ir_go" id="ir_go" value="">
    <?php if ($pos >= 0): ?>
    <div class="ir-mb-nav">
      <button type="button" class="button" data-ir-go="<?php echo $prev; ?>" <?php disabled(!$prev); ?>>◀ Salva e vai al precedente</button>
      <?php $nn = ir_brano_numbers((string) $g); $x = $nn[(int) $post->ID] ?? null; ?>
      <span><?php if ($x && $x['dec'] !== ''): ?><strong><?php echo esc_html($x['dlab']); ?></strong> · n° <?php echo (int) $x['dn']; ?> di <?php echo (int) $x['dtot']; ?> · generale <?php echo (int) $x['gn']; ?> di <?php echo (int) $x['gtot']; ?><?php else: ?><strong><?php echo esc_html($pname); ?></strong> · brano <?php echo $pos + 1; ?> di <?php echo $tot; ?><?php endif; ?> · <a href="<?php echo esc_url($list); ?>">vedi tutti</a></span>
      <button type="button" class="button button-primary" data-ir-go="<?php echo $next; ?>" <?php disabled(!$next); ?>>Salva e vai al successivo ▶</button>
    </div>
    <?php endif; ?>
    <nav class="ir-mbar<?php echo $pos >= 0 ? ' has-nav' : ''; ?>" aria-label="Comandi rapidi">
      <?php if ($pos >= 0): ?><button type="button" data-ir-go="<?php echo $prev; ?>" <?php disabled(!$prev); ?>><span>◀</span>Prec.</button><?php endif; ?>
      <button type="button" class="is-save" data-ir-go="0"><span>💾</span><?php echo $saveLbl; ?></button>
      <?php if ($pos >= 0): ?><button type="button" data-ir-go="<?php echo $next; ?>" <?php disabled(!$next); ?>><span>▶</span>Succ.</button><?php endif; ?>
      <a href="<?php echo esc_url($list); ?>"><span>📋</span><?php echo esc_html($pname ? $pname : 'Brani'); ?></a>
      <button type="button" data-ir-go="new"><span>➕</span>Nuovo</button>
    </nav>
    <script>
    (function(){
      // salva il brano e poi apri il precedente / successivo / uno nuovo della stessa pagina
      document.addEventListener('click',function(e){
        var b=e.target.closest&&e.target.closest('[data-ir-go]'); if(!b||b.disabled) return;
        e.preventDefault(); document.getElementById('ir_go').value=b.getAttribute('data-ir-go');
        var draft=document.getElementById('save-post'), pub=document.getElementById('publish');
        (pub||draft).click(); // 4.24.3: pubblica davvero (prima per i brani nuovi premeva "Salva bozza")
      });
    })();
    </script>
    <script>
    (function(){
      // ordine: pagina → artista → nome canzone → anno → link → testo (4.24.14: l'artista sopra il titolo)
      var pg=document.getElementById('irMbPage'), td=document.getElementById('titlediv'), aw=document.getElementById('irArtWrap');
      if(aw&&td){ aw.className='ir-art-top'; td.parentNode.insertBefore(aw,td); }
      if(pg&&td){ td.parentNode.insertBefore(pg,aw||td); var t=document.getElementById('title'); if(t&&!document.querySelector('.ir-title-lbl')){var l=document.createElement('label');l.className='ir-title-lbl';l.htmlFor='title';l.textContent='🎵 Nome della canzone *';td.insertBefore(l,td.firstChild);} }
    })();
    (function(){
      var KEY=<?php echo wp_json_encode((string) ir_settings()['yt_key']); ?>;
      var GKEY=<?php echo wp_json_encode((string) ir_settings()['gemini_key']); ?>, GSET=<?php echo wp_json_encode(admin_url('admin.php?page=ir-impostazioni#racconti')); ?>;
      var i=document.getElementById('ir_youtube'),img=document.getElementById('ir_yt_img'),msg=document.getElementById('ir_yt_msg'),last='';
      function id(s){var m=String(s).match(/(?:v=|youtu\.be\/|embed\/|shorts\/|live\/)([A-Za-z0-9_-]{11})/);if(m)return m[1];return /^[A-Za-z0-9_-]{11}$/.test(s.trim())?s.trim():''}
      function val(x){return document.getElementById(x)}
      function setIf(el,v){ if(el && v && !el.value.trim()){ el.value=v; el.dispatchEvent(new Event('input',{bubbles:true})); return 1;} return 0; }
      var VER=/(remix|mix|edit|version|versione|dub|club|extended|radio|live|acoustic|unplugged|rework|instrumental|strumentale|12"|7")/i;
      var JUNK=/(official|ufficiale|video|videoclip|clip|audio|lyric|lyrics|testo|hd|hq|4k|1080p|720p|remaster|remastered|visualizer|full|music video|out now|explicit)/i;
      function parse(title,channel){
        var t=String(title).replace(/\s+/g,' ').trim(), ver='';
        t=t.replace(/[\(\[]([^\)\]]*)[\)\]]/g,function(m,inner){ if(VER.test(inner)&&!/official|video/i.test(inner)){ if(!ver) ver=inner.trim(); return ''; } return JUNK.test(inner)?'':m; });
        t=t.replace(/\s*[\-–—|]\s*(official|video|videoclip|audio|lyrics?)[^\-–—|]*$/i,'').replace(/\s+/g,' ').trim();
        var a='',s=t, m=t.match(/^(.+?)\s+[\-–—]\s+(.+)$/);
        if(m){a=m[1].trim(); s=m[2].trim();}
        else { a=String(channel||'').replace(/\s*-\s*topic$/i,'').replace(/vevo$/i,'').replace(/\bofficial\b/i,'').trim(); }
        s=s.replace(/^["“'«]|["”'»]$/g,'').trim();
        return {artist:a,title:s,version:ver};
      }
      function info(v){
        if(KEY) return fetch('https://www.googleapis.com/youtube/v3/videos?part=snippet&id='+v+'&key='+encodeURIComponent(KEY)).then(function(r){return r.json()}).then(function(r){var it=r.items&&r.items[0]; if(!it) throw 0; return {title:it.snippet.title,channel:it.snippet.channelTitle};});
        return fetch('https://noembed.com/embed?url='+encodeURIComponent('https://www.youtube.com/watch?v='+v)).then(function(r){return r.json()}).then(function(r){ if(!r||!r.title) throw 0; return {title:r.title,channel:r.author_name}; });
      }
      function check(){
        var v=id(i.value);img.src=v?'https://i.ytimg.com/vi/'+v+'/hqdefault.jpg':'';
        if(!v){msg.textContent=i.value?'Link non valido: copia il link dalla barra degli indirizzi di YouTube.':'Incolla il link del video.';return}
        msg.textContent='Video riconosciuto ✔';
        if(v===last) return; last=v;
        msg.textContent='Video riconosciuto ✔ · leggo titolo e artista…';
        info(v).then(function(d){
          var p=parse(d.title,d.channel), n=0, t=val('title');
          n+=setIf(t,p.title); if(t&&t.value){var pr=document.getElementById('title-prompt-text'); if(pr) pr.classList.add('screen-reader-text');}
          n+=setIf(val('ir_artista'),p.artist); n+=setIf(val('ir_versione'),p.version);
          msg.innerHTML='Video riconosciuto ✔ · '+(n?'compilati titolo, artista'+(p.version?' e versione':'')+' da YouTube: <strong>controlla</strong> che siano giusti.':'i campi erano già compilati.')+' <span style="color:#646970">(YouTube: “'+String(d.title).replace(/</g,'&lt;')+'”)</span>';
        }).catch(function(){ msg.textContent='Video riconosciuto ✔ · non riesco a leggere il titolo da YouTube: scrivi titolo e artista a mano.'; });
      }
      i.addEventListener('input',check); i.addEventListener('paste',function(){setTimeout(check,30)});
      if(i.value) last=id(i.value);

      /* 🔎 Trova il video ufficiale: cerca su YouTube (chiave in Impostazioni → Amarcord), solo video che si vedono dentro il sito */
      var fb=val('ir_yt_find'), fm=val('ir_yf_msg'), fl=val('ir_yf_list');
      function h(x){return String(x==null?'':x).replace(/[&<>"]/g,function(c){return {'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;'}[c]})}
      function nrm(x){return String(x||'').toLowerCase().normalize('NFD').replace(/[̀-ͯ]/g,'').replace(/&amp;/g,'&').replace(/[^a-z0-9]+/g,' ').trim()}
      function dur(iso){var m=String(iso||'').match(/PT(?:(\d+)H)?(?:(\d+)M)?(?:(\d+)S)?/);return m?(+m[1]||0)*3600+(+m[2]||0)*60+(+m[3]||0):0}
      function mmss(x){return Math.floor(x/60)+':'+('0'+x%60).slice(-2)}
      function ytErr(r){var e=r&&r.error;if(!e)return '';var why=(e.errors&&e.errors[0]&&e.errors[0].reason)||'';
        if(/quota/i.test(why)) return 'Hai finito le ricerche gratuite di YouTube per oggi: riprova domani dopo le 9 (oppure incolla il link a mano).';
        if(/keyInvalid|badRequest/i.test(why)||e.code===400) return 'La chiave YouTube non è valida: controllala in Impostazioni → Amarcord.';
        return 'YouTube non risponde ('+(e.message||e.code)+'). Riprova tra poco.';}
      if(fb) fb.onclick=function(){
        var artist=val('ir_artista').value.trim(), title=((val('title')||{}).value||'').trim(), ver=((val('ir_versione')||{}).value||'').trim();
        if(!KEY){fm.innerHTML='Serve la chiave YouTube (gratuita): inseriscila in <a href="'+h(GSET.replace('#racconti','#anni'))+'" target="_blank">Impostazioni → Amarcord</a>.';return}
        if(!artist||!title){fm.textContent='Scrivi prima il nome della canzone e l’artista.';return}
        fb.disabled=true; fl.hidden=true; fl.innerHTML=''; fm.textContent='Cerco “'+title+'” di '+artist+' su YouTube…';
        var q=artist+' '+title+(ver&&!/radio|single|album/i.test(ver)?' '+ver:'')+' official video';
        var B='https://www.googleapis.com/youtube/v3/';
        fetch(B+'search?part=snippet&type=video&videoEmbeddable=true&videoSyndicated=true&maxResults=12&regionCode=IT&q='+encodeURIComponent(q)+'&key='+encodeURIComponent(KEY)).then(function(r){return r.json()}).then(function(r){
          var er=ytErr(r); if(er) throw new Error(er);
          var ids=(r.items||[]).map(function(x){return x.id&&x.id.videoId}).filter(Boolean);
          if(!ids.length) return [];
          return fetch(B+'videos?part=snippet,contentDetails,status,statistics&id='+ids.join(',')+'&key='+encodeURIComponent(KEY)).then(function(r){return r.json()}).then(function(v){ var er=ytErr(v); if(er) throw new Error(er); return v.items||[]; });
        }).then(function(items){
          var na=nrm(artist).replace(/\b(feat|ft|featuring)\b.*$/,'').trim(), nt=nrm(title.replace(/[\(\[].*?[\)\]]/g,'')), nv=nrm(ver);
          var BAD=/\b(lyric|lyrics|testo|karaoke|cover|reaction|tutorial|lesson|piano version|guitar|drum|instrumental|8d|slowed|sped up|nightcore|1 hour|10 hours|fan ?made|tribute|medley|mashup|bass boosted)\b/;
          var out=items.map(function(it){
            var sn=it.snippet||{}, cd=it.contentDetails||{}, st=it.status||{}, T=nrm(sn.title), C=nrm(sn.channelTitle), d=dur(cd.duration), sc=0, tags=[];
            if(st.embeddable===false) return null;                                             // non si vede fuori da YouTube
            if(cd.contentRating&&cd.contentRating.ytRating==='ytAgeRestricted') return null;  // vietato ai minori: non parte nel sito
            var rr=cd.regionRestriction; if(rr&&((rr.blocked||[]).indexOf('IT')>=0||(rr.allowed&&rr.allowed.indexOf('IT')<0))) return null; // bloccato in Italia
            var words=nt.split(' ').filter(function(w){return w.length>1}), hit=words.filter(function(w){return T.indexOf(w)>=0}).length;
            if(words.length&&hit<Math.ceil(words.length*0.6)) sc-=60; else sc+=25;          // il titolo deve essere quello della canzone
            var vevo=/vevo$/.test(C.replace(/ /g,'')), topic=/ topic$/.test(C), own=na&&(C.replace(/ /g,'').indexOf(na.replace(/ /g,''))>=0||na.replace(/ /g,'').indexOf(C.replace(/ |official|music|tv/g,''))>=0&&C.length>3);
            var offT=/\b(official (music )?video|official videoclip|videoclip ufficiale|video ufficiale|official hd video|official clip)\b/.test(T);
            if(vevo){sc+=45;tags.push(['ok','✔ ufficiale (VEVO)'])}
            else if(own&&!topic){sc+=40;tags.push(['ok','✔ canale dell’artista'])}
            if(offT){sc+=30;if(!vevo&&!own)tags.push(['ok','“Official video”'])}
            if(topic){sc+=5;tags.push(['au','audio ufficiale (senza video)'])}
            if(na&&T.indexOf(na)>=0) sc+=10;
            if(BAD.test(T)) sc-=70;
            if(/\blive\b|\bconcert|\bdal vivo\b/.test(T)&&!/live/.test(nv)){sc-=30;tags.push(['','dal vivo'])}
            if(/\bremix\b|\brework\b|\bbootleg\b/.test(T)&&!/remix|rework/.test(nv)) sc-=25;
            if(nv){ var vw=nv.split(' ').filter(function(w){return w.length>2&&!/version|versione|mix/.test(w)}); if(vw.length&&vw.every(function(w){return T.indexOf(w)>=0})){sc+=20;tags.push(['','versione: '+ver])} }
            if(d&&d<90) sc-=40; if(d>15*60) sc-=30;
            // 4.24: il primo deve essere quello ufficiale con l'audio migliore
            var views=+((it.statistics||{}).viewCount)||0; sc+=Math.min(30,Math.round(Math.log10(views+1)*3.3));   // l'upload ufficiale è quasi sempre il più visto
            if(cd.definition==='hd') sc+=5;                                                                       // caricato in alta definizione
            if((vevo||own||topic)&&/\b(remaster|remastered|remasterizzato)\b/.test(T)&&!/remaster/.test(nv)){sc+=6;tags.push(['','remaster: audio migliore'])}
            if(/\b(hd|hq|high quality)\b/.test(T)&&(vevo||own)) sc+=3;
            if(!vevo&&!own&&!topic&&!offT) sc-=8;                                                                 // canale sconosciuto: meno fiducia
            return {id:it.id,t:sn.title,c:sn.channelTitle,d:d,sc:sc,tags:tags,off:vevo||own||offT,v:views};
          }).filter(Boolean).sort(function(a,b){return (b.off-a.off)||(b.sc-a.sc)});
          var good=out.filter(function(x){return x.sc>-30}); out=(good.length?good:out).slice(0,4); // testi, cover, karaoke: solo se non c'è altro
          fb.disabled=false;
          if(!out.length){fm.textContent='Non ho trovato video ufficiali che si possano vedere sul sito: cerca a mano su YouTube e incolla il link.';return}
          fl.innerHTML=out.map(function(x,k){
            return '<div class="ir-yf-it'+(k===0&&x.off?' best':'')+'"><img src="https://i.ytimg.com/vi/'+x.id+'/mqdefault.jpg" alt=""><div class="t"><b>'+h(x.t)+'</b>'+h(x.c)+(x.d?' · '+mmss(x.d):'')+(x.v>=1000?' · '+(x.v>=1e6?(Math.round(x.v/1e5)/10)+' mln':Math.round(x.v/1000)+' mila')+' visualizzazioni':'')+'<br>'
              +(k===0&&x.off?'<span class="bd ok">⭐ consigliato</span>':'')+x.tags.map(function(g){return '<span class="bd '+g[0]+'">'+h(g[1])+'</span>'}).join('')
              +'</div><a class="button" href="https://www.youtube.com/watch?v='+x.id+'" target="_blank" rel="noopener" title="Guardalo su YouTube prima di sceglierlo">▶ Guarda</a><button type="button" class="button button-primary" data-v="'+x.id+'">Usa questo</button></div>';
          }).join('');
          fl.hidden=false;
          fm.textContent=out[0].off?'Ecco i risultati: il primo è il più probabile. Tocca “Usa questo”.':'Non ho trovato un video sicuramente ufficiale: controlla bene prima di scegliere.';
        }).catch(function(e){ fb.disabled=false; fm.textContent=(e&&e.message&&!/fetch/i.test(e.message))?e.message:'Connessione interrotta: riprova.'; });
      };
      if(fl) fl.addEventListener('click',function(e){
        var b=e.target.closest('button[data-v]'); if(!b) return;
        i.value='https://www.youtube.com/watch?v='+b.dataset.v; check();
        fl.hidden=true; fm.textContent='✔ Video inserito: ricordati di premere Aggiorna.';
        i.scrollIntoView({behavior:'smooth',block:'center'});
      });

      /* curiosità: Wikipedia da sola, oppure ✨ IA (Wikipedia + Discogs + Gemini) — il motore è in assets/ir-ai.js */
      var wb=document.getElementById('ir_wk_btn'), wm=document.getElementById('ir_wk_msg'), ab=document.getElementById('ir_ai_btn');
      function put(html){
        var ed=window.tinymce&&tinymce.get('ir_curiosita');
        if(ed&&!ed.isHidden()) ed.setContent(html); else document.getElementById('ir_curiosita').value=html;
      }
      function current(){var ed=window.tinymce&&tinymce.get('ir_curiosita');return ed&&!ed.isHidden()?ed.getContent({format:'text'}).trim():document.getElementById('ir_curiosita').value.trim()}
      function run(lang){
        var artist=val('ir_artista').value.trim(), title=((val('title')||{}).value||'').trim();
        if(!artist||!title){wm.style.color='#d63638';wm.textContent='Scrivi prima titolo e artista (o incolla il link YouTube).';return}
        if(current()&&!confirm('Sostituire la curiosità già scritta con il testo di Wikipedia?'))return;
        wm.style.color='#2271b1';wm.textContent='Cerco “'+title+'” di '+artist+' su Wikipedia…';
        IRAI.song(lang,artist,title).then(function(r){
          if(r){put(r.html);wm.style.color='#00a32a';wm.innerHTML='✔ Importata da <a target="_blank" href="'+r.url+'">'+r.title+'</a>'+(lang==='en'?' (in inglese: da tradurre)':'')+'. Rileggila e poi premi Aggiorna.';return}
          if(lang==='it') return IRAI.song('en',artist,title).then(function(e){
            wm.style.color='#d63638';
            if(e){wm.innerHTML='Su Wikipedia in italiano non c’è. C’è la voce in inglese: <button type="button" class="button" id="ir_wk_en">Importa in inglese</button> oppure <strong>inseriscila a mano</strong>.';document.getElementById('ir_wk_en').onclick=function(){run('en')};}
            else wm.textContent='Questa canzone non ha una voce su Wikipedia: inseriscila a mano.';
          });
          wm.style.color='#d63638';wm.textContent='Non trovata: inseriscila a mano.';
        }).catch(function(){wm.style.color='#d63638';wm.textContent='Wikipedia non risponde: riprova tra poco o inseriscila a mano.'});
      }
      wb.addEventListener('click',function(){run('it')});
      ab.addEventListener('click',function(){
        var artist=val('ir_artista').value.trim(), title=((val('title')||{}).value||'').trim();
        if(!GKEY){wm.style.color='#d63638';wm.innerHTML='Manca la chiave Gemini: <a href="'+GSET+'">inseriscila nelle Impostazioni</a> (è gratuita).';return}
        if(!artist||!title){wm.style.color='#d63638';wm.textContent='Scrivi prima nome della canzone e artista (o incolla il link YouTube).';return}
        if(current()&&!confirm('Sostituire il testo già scritto con quello preparato dall’IA?\n(Il testo di prima resta salvato: potrai rimetterlo con “↩ Rimetti il testo di prima”.)'))return;
        var gsel=val('ir_genere'), gtxt=gsel&&gsel.selectedIndex>0?((gsel.options[gsel.selectedIndex].parentNode.label||'')+' › '+gsel.options[gsel.selectedIndex].text):'';
        ab.disabled=true; wm.style.color='#2271b1';
        var t0=Date.now(), step='Cerco…', tick=setInterval(function(){wm.textContent=step+' ('+Math.round((Date.now()-t0)/1000)+' s)'},1000);
        IRAI.compile({title:title,artist:artist,genre:gtxt},function(s){step=s;wm.textContent=s;}).then(function(r){
          clearInterval(tick); put(r.html); val('ir_ai_done').value='1'; val('ir_ai_dv').value=JSON.stringify(r.dv);
          var bx=val('ir_dv_box'); val('ir_dv_list').innerHTML=r.dv.map(function(x){return '<li>'+IRAI.esc(x)+'</li>'}).join(''); bx.hidden=!r.dv.length; var cb=bx.querySelector('input[type=checkbox]'); if(cb) cb.checked=false;
          var an=val('ir_anno'), note='';
          if(r.anno){ if(!an.value) an.value=r.anno; else if(an.value!==r.anno) note=' L’IA indica come anno <strong>'+r.anno+'</strong> (tu hai '+an.value+'): controlla.'; }
          var fonti=[]; if(r.src||r.op) fonti.push('Wikipedia'+(r.op?' con la trama di “'+r.op.title+'”':'')); if(r.dc) fonti.push('Discogs');
          wm.style.color=r.dv.length||!fonti.length?'#b26200':'#00a32a';
          wm.innerHTML='✔ Scheda pronta in '+r.secs+' s'+(fonti.length?' (fatti da '+fonti.join(' e ')+')':' <strong>senza fonte: rileggila con attenzione</strong>')+'.'+note
            +(r.dcErr?'<br>⚠ Discogs: '+r.dcErr+' (controlla il codice nelle Impostazioni).':'')
            +(r.dv.length?'<br>⚠ Da verificare: '+r.dv.map(function(x){return IRAI.esc(x)}).join(' · '):'')+' <br>Rileggi e poi premi Pubblica/Aggiorna.';
        }).catch(function(e){clearInterval(tick);wm.style.color='#d63638';wm.textContent='Gemini non ha risposto: '+(e&&e.message?e.message:'errore')+'.';})
          .then(function(){clearInterval(tick);ab.disabled=false;});
      });
      var rb=document.getElementById('ir_old_btn');
      if(rb) rb.addEventListener('click',function(){
        if(!confirm('Rimettere il testo che c’era prima dell’IA? (Quello attuale verrà sostituito.)'))return;
        put(document.getElementById('ir_old_html').value); val('ir_ai_done').value=''; val('ir_ai_dv').value='';
        wm.style.color='#00a32a'; wm.textContent='✔ Rimesso il testo di prima. Premi Aggiorna per salvarlo.';
      });

    })();
    </script>
    <?php
}

/** Curiosità scritta come testo semplice → HTML (a capo, elenchi con • - * o 1., titoletti "Titolo: testo"). */
function ir_cur_html($s) {
    $s = (string) $s;
    if ($s === '' || preg_match('#</?(p|ul|ol|li|br|strong|b|em|i|a)\b#i', $s)) return $s;
    $out = []; $para = []; $list = null;
    $bold = function ($x) { return preg_match('/^([^:]{2,70}):\s+(.+)$/su', $x, $m) ? '<strong>' . $m[1] . ':</strong> ' . $m[2] : $x; };
    $endP = function () use (&$out, &$para) { if ($para) { $out[] = '<p>' . implode('<br>', $para) . '</p>'; $para = []; } };
    $endL = function () use (&$out, &$list) { if ($list) { $out[] = '</' . $list . '>'; $list = null; } };
    foreach (preg_split('/\r?\n/', $s) as $line) {
        $t = trim($line);
        if ($t === '') { $endP(); $endL(); continue; }
        if (preg_match('/^(?:[•\-\*–·▪►✓✔]|(\d+)[.)])\s*(.+)$/u', $t, $m)) {
            $endP(); $want = $m[1] !== '' ? 'ol' : 'ul';
            if ($list !== $want) { $endL(); $out[] = '<' . $want . '>'; $list = $want; }
            $out[] = '<li>' . $bold(esc_html($m[2])) . '</li>'; continue;
        }
        $endL(); $para[] = esc_html($t);
    }
    $endP(); $endL();
    return implode("\n", $out);
}
/** Tiene solo la formattazione semplice: paragrafi, grassetto, corsivo, elenchi, link. */
function ir_cur_clean($html) {
    $html = wp_kses($html, ['h4' => [], 'p' => [], 'br' => [], 'strong' => [], 'b' => [], 'em' => [], 'i' => [], 'u' => [], 'ul' => [], 'ol' => [], 'li' => [],
        'a' => ['href' => true, 'target' => true, 'rel' => true]]);
    $html = preg_replace('#<p>(\s|&nbsp;)*</p>#', '', $html);
    return trim($html);
}

/* numero → ordine del brano */
add_filter('wp_insert_post_data', function ($data, $postarr) {
    if ($data['post_type'] !== 'ir_brano' || !isset($_POST['ir_nonce'])) return $data;
    $n = isset($_POST['ir_numero']) ? (int) $_POST['ir_numero'] : 0;
    if (!empty($postarr['ID'])) $GLOBALS['ir_old_mo'][(int) $postarr['ID']] = (int) get_post_field('menu_order', (int) $postarr['ID']); // numero prima del salvataggio
    if ($n > 0) { $data['menu_order'] = $n; return $data; }
    $g = isset($_POST['ir_genere']) ? sanitize_key($_POST['ir_genere']) : '';
    if (empty($postarr['ID']) || !(int) get_post_field('menu_order', $postarr['ID'])) {
        global $wpdb;
        $max = (int) $wpdb->get_var($wpdb->prepare(
            "SELECT MAX(p.menu_order) FROM {$wpdb->posts} p JOIN {$wpdb->postmeta} m ON m.post_id=p.ID AND m.meta_key='_ir_genere' WHERE p.post_type='ir_brano' AND p.post_status NOT IN ('trash','auto-draft') AND m.meta_value=%s", $g));
        $data['menu_order'] = $max + 1;
    }
    return $data;
}, 10, 2);

add_action('save_post_ir_brano', function ($post_id) {
    if (!isset($_POST['ir_nonce']) || !wp_verify_nonce($_POST['ir_nonce'], 'ir_save_brano')) return;
    if (defined('DOING_AUTOSAVE') && DOING_AUTOSAVE) return;
    if (!current_user_can('edit_post', $post_id)) return;
    $g = sanitize_key(wp_unslash($_POST['ir_genere'] ?? ''));
    if (array_key_exists($g, ir_genres())) { update_post_meta($post_id, '_ir_genere', $g); update_user_meta(get_current_user_id(), 'ir_last_genere', $g); }
    update_post_meta($post_id, '_ir_youtube', ir_youtube_id(wp_unslash($_POST['ir_youtube'] ?? '')));
    update_post_meta($post_id, '_ir_artista', sanitize_text_field(wp_unslash($_POST['ir_artista'] ?? '')));
    update_post_meta($post_id, '_ir_versione', sanitize_text_field(wp_unslash($_POST['ir_versione'] ?? '')));
    if (isset($_POST['ir_cover'])) { $cv = esc_url_raw(trim(wp_unslash($_POST['ir_cover']))); if ($cv !== '' && preg_match('~^https?://~i', $cv)) update_post_meta($post_id, '_ir_cover', $cv); else delete_post_meta($post_id, '_ir_cover'); } // 4.26.66
    $y = (int) ($_POST['ir_anno'] ?? 0);
    update_post_meta($post_id, '_ir_anno', $y ? (string) $y : '');
    if (isset($_POST['ir_emozione'])) update_post_meta($post_id, '_ir_emozione', wp_kses_post(wp_unslash($_POST['ir_emozione'])));
    if (isset($_POST['ir_oggi'])) update_post_meta($post_id, '_ir_oggi', wp_kses_post(wp_unslash($_POST['ir_oggi'])));
    if (!empty($_POST['ir_scelta'])) { if (!get_post_meta($post_id, '_ir_scelta', true)) update_post_meta($post_id, '_ir_scelta', time()); }
    else delete_post_meta($post_id, '_ir_scelta');
    $newCur = ir_cur_clean(wp_unslash($_POST['ir_curiosita'] ?? ''));
    if (!empty($_POST['ir_ai_done'])) {
        // scheda rifatta con l'IA: conservo il testo di prima (una volta sola) per poterlo rimettere
        $prevCur = (string) get_post_meta($post_id, '_ir_curiosita', true);
        if (trim(wp_strip_all_tags($prevCur)) !== '' && $prevCur !== $newCur && !get_post_meta($post_id, '_ir_curiosita_old', true)) update_post_meta($post_id, '_ir_curiosita_old', $prevCur);
        update_post_meta($post_id, '_ir_ai', time());
        $dv = json_decode(wp_unslash($_POST['ir_ai_dv'] ?? ''), true);
        $dv = is_array($dv) ? array_values(array_filter(array_map('sanitize_text_field', array_slice($dv, 0, 20)))) : [];
        if ($dv) update_post_meta($post_id, '_ir_ai_check', $dv); else delete_post_meta($post_id, '_ir_ai_check');
    }
    if (!empty($_POST['ir_dv_clear'])) delete_post_meta($post_id, '_ir_ai_check');
    update_post_meta($post_id, '_ir_curiosita', $newCur);
});

/* ---------- numerazione (4.24.26) ----------
   Ogni decennio ha la sua numerazione da 1 (es. Hit '60 1–100, Hit '70 1–100…), nello stesso ordine del sito;
   in più il numero generale dentro la pagina (1…totale). Brani senza anno: solo il numero generale. */
function ir_brano_numbers($g) {
    static $cache = [];
    if ($g === '') return [];
    if (isset($cache[$g])) return $cache[$g];
    return $cache[$g] = ir_brano_numbers_calc($g);
}
function ir_brano_numbers_calc($g) {
    global $wpdb;
    $rows = $wpdb->get_results($wpdb->prepare("SELECT p.ID, MAX(y.meta_value) anno
        FROM {$wpdb->posts} p JOIN {$wpdb->postmeta} m ON m.post_id=p.ID AND m.meta_key='_ir_genere' AND m.meta_value=%s
        LEFT JOIN {$wpdb->postmeta} y ON y.post_id=p.ID AND y.meta_key='_ir_anno'
        WHERE p.post_type='ir_brano' AND p.post_status NOT IN ('trash','auto-draft','inherit') GROUP BY p.ID ORDER BY p.menu_order ASC, p.post_date ASC, p.ID ASC", $g), ARRAY_A);
    $pg = ir_page($g); $decs = $pg ? ir_page_decs($pg) : [];
    $out = []; $dc = []; $i = 0;
    foreach ($rows as $r) {
        $d = $decs ? ir_dec_of((int) $r['anno'], $decs) : '';
        if ($d !== '') $dc[$d] = ($dc[$d] ?? 0) + 1;
        $out[(int) $r['ID']] = ['dec' => $d, 'dn' => $d !== '' ? $dc[$d] : 0, 'gn' => ++$i];
    }
    $tot = $i;
    foreach ($out as $id => $x) {
        $out[$id]['gtot'] = $tot;
        $out[$id]['dtot'] = $x['dec'] !== '' ? $dc[$x['dec']] : 0;
        $out[$id]['dlab'] = $x['dec'] !== '' && $pg ? ir_dec_page($pg, $x['dec'])['nome'] : '';
    }
    return $out;
}

/* ---------- elenco dei brani ---------- */
add_filter('manage_ir_brano_posts_columns', function () {
    return ['cb' => '<input type="checkbox">', 'ir_cover' => 'Video', 'ir_num' => 'N°', 'title' => 'Titolo', 'ir_artista' => 'Artista',
        'ir_genere' => 'Pagina', 'ir_anno' => 'Anno', 'ir_cur' => 'Cosa manca', 'ir_dup' => 'Doppioni'];
});
add_action('manage_ir_brano_posts_custom_column', function ($col, $id) {
    switch ($col) {
        case 'ir_cover': // 4.26.135: il link del video si cambia (o si incolla) dall'elenco
            $yt = get_post_meta($id, '_ir_youtube', true);
            echo '<div class="ir-rq-vbox">';
            if ($yt) printf('<a href="https://www.youtube.com/watch?v=%1$s" target="_blank" class="ir-rq-thumb" data-yt="%1$s" title="Ascolta qui"><img src="https://i.ytimg.com/vi/%1$s/mqdefault.jpg" loading="lazy" decoding="async" width="80" height="45" style="width:80px;height:auto;border-radius:3px" alt=""></a>', esc_attr($yt));
            else echo '<span class="ir-rq-nov" style="color:#d63638">manca il link</span>';
            if (current_user_can('edit_post', $id)) { $u = $yt ? 'https://www.youtube.com/watch?v=' . $yt : ''; printf('<label class="ir-rq-f ir-rq-fv"><span class="ir-rq-lb">Link del video</span><input type="url" class="ir-rq-v" value="%1$s" data-old="%1$s" placeholder="link YouTube" aria-label="Link YouTube"></label>', esc_attr($u)); }
            echo '</div>';
            break;
        case 'ir_num': // 4.24.26: numero dentro il decennio (1–100) + numero generale nella pagina
            $nn = ir_brano_numbers((string) get_post_meta($id, '_ir_genere', true));
            if (empty($nn[$id])) { echo (int) get_post_field('menu_order', $id); break; }
            $x = $nn[$id];
            if ($x['dec'] !== '') echo '<b class="ir-n-dec">' . (int) $x['dn'] . '</b><small class="ir-n-sub">' . esc_html($x['dlab']) . ' · gen. ' . (int) $x['gn'] . '</small>';
            else echo '<b class="ir-n-dec">' . (int) $x['gn'] . '</b><small class="ir-n-sub">gen. · senza anno</small>';
            break;
        case 'ir_artista': // 4.26.135: artista modificabile dall'elenco
            $a = (string) get_post_meta($id, '_ir_artista', true);
            if (!current_user_can('edit_post', $id)) { echo esc_html($a); break; }
            // 4.26.155: caselle che vanno a capo, così il testo si legge tutto anche sul telefono
            printf('<label class="ir-rq-f ir-rq-fa"><span class="ir-rq-lb">Artista</span><textarea rows="1" class="ir-rq-a" data-old="%1$s" placeholder="artista" aria-label="Artista">%2$s</textarea></label>', esc_attr($a), esc_textarea($a));
            $ve = (string) get_post_meta($id, '_ir_versione', true);
            printf('<label class="ir-rq-f ir-rq-fve"><span class="ir-rq-lb">Versione</span><textarea rows="1" class="ir-rq-ve" data-old="%1$s" placeholder="versione (es. Original Mix)" aria-label="Versione">%2$s</textarea></label>', esc_attr($ve), esc_textarea($ve));
            break;
        case 'ir_anno': // 4.26.135: anno (con titolo e artista) si scrive e si salva dall'elenco
            $y = (string) get_post_meta($id, '_ir_anno', true);
            if (!current_user_can('edit_post', $id)) { echo esc_html($y); break; }
            printf('<div class="ir-rq%s" data-id="%d" data-t="%s"><span class="ir-rq-lb">Anno</span><input type="number" class="ir-rq-y" min="1900" max="2100" step="1" inputmode="numeric" value="%s" data-old="%s" placeholder="anno" aria-label="Anno"><button type="button" class="button button-small ir-rq-go">Salva</button><em class="ir-rq-msg"></em></div>',
                $y === '' ? ' is-empty' : '', (int) $id, esc_attr(get_post_field('post_title', $id, 'raw')), esc_attr($y), esc_attr($y));
            break;
        case 'ir_genere':
            $g = get_post_meta($id, '_ir_genere', true); $all = ir_genres();
            if (current_user_can('edit_post', $id)) { // 4.26.135: la pagina si cambia dall'elenco
                echo '<span class="ir-rq-lb">Pagina</span><select class="ir-rq-g" data-old="' . esc_attr($g) . '" aria-label="Pagina">' . (isset($all[$g]) ? '' : '<option value="' . esc_attr($g) . '" selected>' . ($g ? 'pagina inesistente: ' . esc_html($g) : '— nessuna pagina —') . '</option>') . ir_genre_options($g) . '</select>';
                if (isset($all[$g])) printf('<a class="ir-rq-glink" href="%s">solo questa pagina ›</a>', esc_url(admin_url('edit.php?post_type=ir_brano&ir_genere=' . $g)));
                break;
            }
            if (isset($all[$g])) printf('<a href="%s"><strong>%s</strong></a>', esc_url(admin_url('edit.php?post_type=ir_brano&ir_genere=' . $g)), esc_html($all[$g]['label']));
            elseif ($g) echo '<span style="color:#d63638">pagina inesistente: ' . esc_html($g) . '</span>';
            else echo '<span style="color:#d63638">nessuna pagina</span>';
            break;
        case 'ir_cur':
            $miss = [];
            if (!get_post_meta($id, '_ir_youtube', true)) $miss[] = 'video';
            if (!(function_exists('ir_no_cur') && ir_no_cur(get_post_meta($id, '_ir_genere', true))) && trim(wp_strip_all_tags((string) get_post_meta($id, '_ir_curiosita', true))) === '') $miss[] = 'curiosità'; // 4.26.133: House senza curiosità
            if (!get_post_meta($id, '_ir_anno', true)) $miss[] = 'anno';
            if (trim((string) get_post_meta($id, '_ir_artista', true)) === '') $miss[] = 'artista';
            echo $miss ? implode(' ', array_map(function ($m) { return '<span class="ir-miss">manca ' . esc_html($m) . '</span>'; }, $miss)) : '<span class="ir-ok">✔ completo</span>';
            if (array_filter((array) get_post_meta($id, '_ir_ai_check', true)) && !(function_exists('ir_no_cur') && ir_no_cur(get_post_meta($id, '_ir_genere', true)))) echo '<div><span class="ir-dv-tag">⚠ da verificare</span></div>';
            if (!in_array('curiosità', $miss, true)) echo get_post_meta($id, '_ir_ai', true) ? '<div><span class="ir-ai-tag">✨ scheda IA</span></div>' : '<div><span class="ir-old-tag">vecchia maniera</span></div>';
            if (get_post_meta($id, '_ir_scelta', true)) echo '<div title="Tra le scelte di Andrea" style="color:#ffb300">⭐ scelta</div>';
            if (current_user_can('edit_post', $id) && !(function_exists('ir_no_cur') && ir_no_cur(get_post_meta($id, '_ir_genere', true)))) echo '<div><button type="button" class="button button-small ir-cq-open" data-id="' . (int) $id . '">✏️ Curiosità</button></div>'; // 4.26.135
            break;
        case 'ir_dup':
            $d = ir_dupes();
            if (empty($d[$id])) { echo '<span style="color:#00a32a">✔ unico</span>'; break; }
            echo '<div class="ir-dup-badge">⚠ Doppione</div>';
            foreach ($d[$id] as $o) printf('<div class="ir-dup-where">%s <a href="%s">%s · n° %d</a></div>', $o['why'] === 'yt' ? 'stesso video in' : 'stessa canzone in', esc_url(get_edit_post_link($o['id'])), esc_html($o['pag']), $o['n']);
            break;
    }
}, 10, 2);
add_filter('manage_edit-ir_brano_sortable_columns', function ($c) { $c['ir_num'] = 'menu_order'; $c['ir_anno'] = 'ir_anno'; $c['ir_artista'] = 'ir_artista'; return $c; });

/* dopo il salvataggio: apri il brano precedente/successivo o uno nuovo della stessa pagina */
add_filter('redirect_post_location', function ($loc, $post_id) {
    if (get_post_type($post_id) !== 'ir_brano' || empty($_POST['ir_go'])) return $loc;
    $go = sanitize_key($_POST['ir_go']);
    if ($go === 'new') { $g = get_post_meta($post_id, '_ir_genere', true); return admin_url('post-new.php?post_type=ir_brano' . ($g ? '&ir_genere=' . $g : '')); }
    $id = (int) $go;
    if ($id && get_post_type($id) === 'ir_brano') return add_query_arg('ir_saved', 1, get_edit_post_link($id, 'raw'));
    return $loc;
}, 10, 2);
add_action('admin_notices', function () {
    if (!empty($_GET['ir_saved']) && ($GLOBALS['typenow'] ?? '') === 'ir_brano') echo '<div class="notice notice-success is-dismissible"><p>✔ Brano precedente salvato.</p></div>';
});

/** Elenco delle pagine per scegliere il genere, diviso per raccolta (es. Electronic › House › House '80). */
function ir_genre_options($sel) {
    static $memo = null; // 4.26.154: costruito una volta sola, non per ogni riga dell'elenco
    if ($memo === null) $memo = ir_genre_options_calc();
    $sel = (string) $sel;
    return $sel === '' ? $memo : str_replace('<option value="' . esc_attr($sel) . '">', '<option value="' . esc_attr($sel) . '" selected=\'selected\'>', $memo);
}
function ir_genre_options_calc() {
    $sel = null; $pages = ir_pages(); $groups = [];
    foreach (ir_genres() as $k => $g) {
        $path = []; $par = $pages[$k]['parent'] ?? ''; $guard = 0;
        while ($par !== '' && isset($pages[$par]) && $guard++ < 4) { array_unshift($path, $pages[$par]['nome']); $par = $pages[$par]['parent']; }
        $groups[$path ? implode(' › ', $path) : 'Generi'][$k] = $g['label'];
    }
    $o = '';
    foreach ($groups as $gl => $items) {
        $o .= '<optgroup label="' . esc_attr($gl) . '">';
        foreach ($items as $k => $l) $o .= '<option value="' . esc_attr($k) . '">' . esc_html($l) . '</option>';
        $o .= '</optgroup>';
    }
    return $o;
}

add_action('restrict_manage_posts', function ($type) {
    if ($type !== 'ir_brano') return;
    $cur = isset($_GET['ir_genere']) ? sanitize_key($_GET['ir_genere']) : '';
    echo '<select name="ir_genere"><option value="">Tutte le pagine</option>';
    echo ir_genre_options($cur);
    echo '</select>';
});
add_action('pre_get_posts', function ($q) {
    if (!is_admin() || !$q->is_main_query() || $q->get('post_type') !== 'ir_brano') return;
    if ($q->get('s')) $q->set('posts_per_page', 200);
    if (!empty($_GET['ir_genere']) && !$q->get('s')) {
        $g = sanitize_key($_GET['ir_genere']); $mq = [['key' => '_ir_genere', 'value' => $g]];
        $dec = preg_replace('/\D/', '', (string) ($_GET['ir_dec'] ?? '')); $decs = ir_page_decs(ir_page($g));
        if ($dec !== '' && in_array($dec, $decs, true)) { $r = ir_dec_range($dec, $decs); $mq[] = ['key' => '_ir_anno', 'value' => $r, 'compare' => 'BETWEEN', 'type' => 'NUMERIC']; }
        $q->set('meta_query', $mq); $q->set('posts_per_page', -1);
    }
    if (!empty($_GET['ir_tutti'])) { $q->set('posts_per_page', -1); if (!$q->get('orderby')) { $q->set('meta_key', '_ir_genere'); $q->set('orderby', ['meta_value' => 'ASC', 'menu_order' => 'ASC']); return; } }
    if (!empty($_GET['ir_manca']) && ($ids = ir_missing_ids(sanitize_key($_GET['ir_manca']))) !== null) {
        $q->set('post__in', $ids ? $ids : [0]); $q->set('posts_per_page', -1);
        if (!$q->get('orderby')) { $q->set('meta_key', '_ir_genere'); $q->set('orderby', ['meta_value' => 'ASC', 'menu_order' => 'ASC']); }
        return;
    }
    if (!empty($_GET['ir_doppi'])) {
        $ids = array_keys(ir_dupes());
        usort($ids, function ($a, $b) { $d = ir_dupes(); return strcmp($d[$a][0]['grp'], $d[$b][0]['grp']) ?: $a - $b; });
        $q->set('post__in', $ids ? $ids : [0]); $q->set('orderby', 'post__in'); $q->set('posts_per_page', -1);
        return;
    }
    $ob = $q->get('orderby');
    if ($ob === 'ir_anno' || $ob === 'ir_artista') { $q->set('meta_key', '_' . $ob); $q->set('orderby', $ob === 'ir_anno' ? 'meta_value_num' : 'meta_value'); }
    elseif (!$ob) { $q->set('orderby', ['menu_order' => 'ASC', 'date' => 'ASC']); $q->set('ir_new_first', 1); }
});
/* 4.24 — nel pannello i brani appena aggiunti stanno in cima (il più recente per primo); sul sito restano in fondo alla pagina */
add_filter('posts_clauses', function ($c, $q) {
    if (!$q->get('ir_new_first')) return $c;
    global $wpdb;
    $e = "EXISTS(SELECT 1 FROM {$wpdb->postmeta} irn WHERE irn.post_id={$wpdb->posts}.ID AND irn.meta_key='_ir_nuovo')";
    $c['orderby'] = "$e DESC, (CASE WHEN $e THEN {$wpdb->posts}.post_date END) DESC, " . $c['orderby'];
    return $c;
}, 10, 2);
/* 4.26.91: nell'elenco dei brani, per quelli senza video, si incolla il link YouTube e si salva subito */
add_action('wp_ajax_ir_yt_quick', function () {
    check_ajax_referer('ir_yt_quick', 'nonce');
    $id = (int) ($_POST['id'] ?? 0);
    if (!$id || get_post_type($id) !== 'ir_brano' || !current_user_can('edit_post', $id)) wp_send_json_error(['msg' => 'Non puoi modificare questo brano.']);
    $v = ir_youtube_id(wp_unslash($_POST['url'] ?? ''));
    if ($v === '') wp_send_json_error(['msg' => 'Link non valido: incolla un link di YouTube.']);
    update_post_meta($id, '_ir_youtube', $v);
    delete_post_meta($id, '_ir_yt_prop'); delete_post_meta($id, '_ir_yt_auto');
    clean_post_cache($id);
    if (function_exists('ir_flush_cache')) ir_flush_cache();
    delete_transient('ir_like_ids');
    wp_send_json_success(['v' => $v]);
});
add_action('admin_footer-edit.php', function () {
    $sc = get_current_screen(); if (!$sc || $sc->post_type !== 'ir_brano') return; ?>
<style>.ir-ytq{display:flex;flex-direction:column;gap:4px;max-width:170px}.ir-ytq-in{width:100%;font-size:12px}.ir-ytq-go{align-self:flex-start}.ir-ytq-msg{font-size:11px;color:#d63638}.ir-ytq.is-ok img{width:80px;border-radius:3px}</style>
<script>(function(){var N=<?php echo wp_json_encode(wp_create_nonce('ir_yt_quick')); ?>,U=<?php echo wp_json_encode(admin_url('admin-ajax.php')); ?>;
function save(box){var inp=box.querySelector('.ir-ytq-in'),btn=box.querySelector('.ir-ytq-go'),msg=box.querySelector('.ir-ytq-msg'),url=inp.value.trim();if(!url){inp.focus();return;}
btn.disabled=true;msg.style.color='#646970';msg.textContent='Salvo…';var fd=new FormData();fd.append('action','ir_yt_quick');fd.append('nonce',N);fd.append('id',box.getAttribute('data-id'));fd.append('url',url);
fetch(U,{method:'POST',body:fd,credentials:'same-origin'}).then(function(r){return r.json();}).then(function(j){btn.disabled=false;
if(!j||!j.success){msg.style.color='#d63638';msg.textContent=(j&&j.data&&j.data.msg)||'Non salvato, riprova.';return;}
var v=j.data.v;box.classList.add('is-ok');box.innerHTML='<a href="https://www.youtube.com/watch?v='+v+'" target="_blank" class="ir-rq-thumb" data-yt="'+v+'"><img src="https://i.ytimg.com/vi/'+v+'/default.jpg" alt=""></a><em class="ir-ytq-msg" style="color:#00a32a">✔ salvato</em>';
var tr=box.closest('tr');if(tr)tr.querySelectorAll('.ir-miss').forEach(function(m){if(/video/.test(m.textContent))m.remove();});
}).catch(function(){btn.disabled=false;msg.style.color='#d63638';msg.textContent='Errore di rete, riprova.';});}
document.addEventListener('click',function(e){var b=e.target.closest&&e.target.closest('.ir-ytq-go');if(b)save(b.closest('.ir-ytq'));});
document.addEventListener('keydown',function(e){if(e.key==='Enter'&&e.target.classList&&e.target.classList.contains('ir-ytq-in')){e.preventDefault();save(e.target.closest('.ir-ytq'));}});
})();</script>
<?php });
/* 4.26.156: "Cestina" nell'elenco sposta il brano nel cestino senza ricaricare la pagina (prima si tornava in cima all'elenco).
   Al posto del brano resta una riga con "Annulla". */
add_filter('post_row_actions', function ($actions, $post) {
    if ($post->post_type !== 'ir_brano' || empty($actions['trash']) || !current_user_can('delete_post', $post->ID)) return $actions;
    $un = wp_nonce_url(admin_url('post.php?post=' . $post->ID . '&action=untrash'), 'untrash-post_' . $post->ID);
    $actions['trash'] = str_replace('<a ', '<a data-untrash="' . esc_url($un) . '" data-ir-trash="' . (int) $post->ID . '" ', $actions['trash']);
    return $actions;
}, 20, 2);
add_action('admin_footer-edit.php', function () {
    $sc = get_current_screen(); if (!$sc || $sc->post_type !== 'ir_brano' || ($_GET['post_status'] ?? '') === 'trash') return; ?>
<style>#the-list tr.ir-trashed > td.ir-trashed-cell{display:block!important;grid-column:1/-1;padding:10px 12px!important;color:#ddd;font-size:14px}
tr.ir-trashed > td.ir-trashed-cell a{margin-left:12px;font-weight:700}@media (min-width:783px){tr.ir-trashed > td.ir-trashed-cell{background:#fff3f3!important;color:#8a1020}}</style>
<script>(function(){
document.addEventListener('click',function(e){var a=e.target.closest&&e.target.closest('a[data-ir-trash]');if(!a)return;e.preventDefault();var tr=a.closest('tr');if(!tr||tr.classList.contains('ir-busy'))return;
tr.classList.add('ir-busy');tr.style.opacity='.45';var title=(tr.querySelector('.ir-rq-t')||{}).value||((tr.querySelector('a.row-title')||{}).textContent)||'Brano';
fetch(a.href,{credentials:'same-origin',redirect:'manual'}).then(function(r){if(r.type!=='opaqueredirect'&&!r.ok)throw 0;
var kids=Array.prototype.slice.call(tr.children);kids.forEach(function(k){k.style.setProperty('display','none','important');});tr.style.opacity='';tr.classList.add('ir-trashed');
var td=document.createElement('td');td.className='ir-trashed-cell';td.colSpan=20;td.innerHTML='🗑 <b></b> è nel cestino.<a href="#">↩️ Annulla</a>';td.querySelector('b').textContent=title;tr.appendChild(td);
td.querySelector('a').addEventListener('click',function(ev){ev.preventDefault();var u=a.getAttribute('data-untrash');td.textContent='Rimetto il brano…';
fetch(u,{credentials:'same-origin',redirect:'manual'}).then(function(r2){if(r2.type!=='opaqueredirect'&&!r2.ok)throw 0;td.remove();kids.forEach(function(k){k.style.removeProperty('display');});tr.classList.remove('ir-trashed','ir-busy');}).catch(function(){td.textContent='Non sono riuscito a rimetterlo: lo trovi in Cestinati.';});});
}).catch(function(){tr.classList.remove('ir-busy');tr.style.opacity='';alert('Non sono riuscito a spostarlo nel cestino. Ricarica la pagina e riprova.');});});
})();</script>
<?php });
/* 4.26.155: cestino dal telefono (WordPress lì nasconde "Svuota cestino" e la casella "seleziona tutti"):
   Seleziona tutto, Elimina i selezionati, Svuota cestino. Si chiede sempre conferma prima di cancellare. */
add_action('admin_footer-edit.php', function () {
    $sc = get_current_screen(); if (!$sc || $sc->post_type !== 'ir_brano' || ($_GET['post_status'] ?? '') !== 'trash' || !current_user_can('delete_posts')) return;
    $n = (int) (wp_count_posts('ir_brano')->trash ?? 0); if (!$n) return; ?>
<style>.ir-trbar{display:none}@media (max-width:782px){.ir-trbar{display:flex;flex-wrap:wrap;gap:8px;margin:10px 0 14px;padding:12px;background:#2a0f14;border:1px solid #6b1d28;border-radius:10px}
.ir-trbar p{flex-basis:100%;margin:0 0 2px;color:#ffd6dc;font-size:14px}.ir-trbar .button{flex:1 1 auto;min-height:44px;font-size:15px;line-height:42px;text-align:center}
.ir-trbar .ir-tr-all{background:#fff}.ir-trbar .ir-tr-empty{background:#d63638;border-color:#b32d2e;color:#fff}.ir-trbar .ir-tr-del{background:#8a1020;border-color:#6b0c18;color:#fff}}</style>
<script>(function(){var N=<?php echo (int) $n; ?>,tbl=document.querySelector('.wp-list-table');if(!tbl)return;
var bar=document.createElement('div');bar.className='ir-trbar';bar.innerHTML='<p>🗑 Nel cestino ci sono <b>'+N+'</b> brani.</p><button type="button" class="button ir-tr-all">☑ Seleziona tutto</button><button type="button" class="button ir-tr-del">Elimina i selezionati</button><button type="button" class="button ir-tr-empty">🗑 Svuota cestino</button>';
tbl.parentNode.insertBefore(bar,tbl);
function boxes(){return Array.prototype.slice.call(document.querySelectorAll('#the-list input[type=checkbox][name="post[]"]'));}
var all=bar.querySelector('.ir-tr-all');all.addEventListener('click',function(){var b=boxes(),on=b.some(function(x){return !x.checked;});b.forEach(function(x){x.checked=on;});all.textContent=on?'☐ Deseleziona tutto':'☑ Seleziona tutto';});
bar.querySelector('.ir-tr-del').addEventListener('click',function(){var k=boxes().filter(function(x){return x.checked;}).length;if(!k){alert('Prima seleziona i brani (tocca le caselle o "Seleziona tutto").');return;}
if(!confirm('Cancellare PER SEMPRE '+k+' brani? Non si possono recuperare.'))return;var sel=document.getElementById('bulk-action-selector-top'),go=document.getElementById('doaction');if(!sel||!go)return;sel.value='delete';go.click();});
bar.querySelector('.ir-tr-empty').addEventListener('click',function(){if(!confirm('Svuotare il cestino? Tutti i '+N+' brani nel cestino verranno cancellati PER SEMPRE.'))return;var d=document.getElementById('delete_all');if(d)d.click();else alert('Pulsante non trovato: ricarica la pagina e riprova.');});
})();</script>
<?php });
/* 4.26.135: titolo, artista e anno scritti nell'elenco dei brani e salvati subito (senza aprire la scheda) */
add_action('wp_ajax_ir_row_quick', function () {
    check_ajax_referer('ir_row_quick', 'nonce');
    $id = (int) ($_POST['id'] ?? 0);
    if (!$id || get_post_type($id) !== 'ir_brano' || !current_user_can('edit_post', $id)) wp_send_json_error(['msg' => 'Non puoi modificare questo brano.']);
    $raw = trim((string) wp_unslash($_POST['anno'] ?? ''));
    if ($raw !== '' && !preg_match('/^\d{4}$/', $raw)) wp_send_json_error(['msg' => 'Scrivi l\'anno con 4 cifre (es. 1987).']);
    $y = (int) $raw;
    if ($raw !== '' && ($y < 1900 || $y > (int) gmdate('Y') + 1)) wp_send_json_error(['msg' => 'Anno non valido.']);
    $t = sanitize_text_field(wp_unslash($_POST['titolo'] ?? ''));
    $art = sanitize_text_field(wp_unslash($_POST['artista'] ?? ''));
    if (isset($_POST['titolo']) && $t === '') wp_send_json_error(['msg' => 'Il titolo non può restare vuoto.']);
    $v = null;
    if (isset($_POST['video'])) { $vr = trim((string) wp_unslash($_POST['video'])); $v = $vr === '' ? '' : ir_youtube_id($vr); if ($vr !== '' && $v === '') wp_send_json_error(['msg' => 'Link del video non valido: incolla un link di YouTube.']); }
    $ng = isset($_POST['genere']) ? sanitize_key(wp_unslash($_POST['genere'])) : '';
    if ($ng !== '' && !array_key_exists($ng, ir_genres())) $ng = '';
    $GLOBALS['ir_manual_edit'] = true; // scritto a mano: la divisione automatica artista/titolo non lo tocca
    if (isset($_POST['artista'])) update_post_meta($id, '_ir_artista', $art);
    if (isset($_POST['versione'])) update_post_meta($id, '_ir_versione', sanitize_text_field(wp_unslash($_POST['versione'])));
    if ($v !== null && $v !== (string) get_post_meta($id, '_ir_youtube', true)) {
        if ($v === '') delete_post_meta($id, '_ir_youtube'); else update_post_meta($id, '_ir_youtube', $v);
        delete_post_meta($id, '_ir_yt_prop'); delete_post_meta($id, '_ir_yt_auto'); delete_transient('ir_like_ids');
    }
    $prevG = (string) get_post_meta($id, '_ir_genere', true);
    if ($ng !== '' && $ng !== $prevG) { // come dalla scheda: il brano va in fondo alla nuova pagina e il genere vale come "controllato"
        global $wpdb;
        $max = (int) $wpdb->get_var($wpdb->prepare("SELECT MAX(p.menu_order) FROM {$wpdb->posts} p JOIN {$wpdb->postmeta} m ON m.post_id=p.ID AND m.meta_key='_ir_genere' WHERE p.post_type='ir_brano' AND p.post_status NOT IN ('trash','auto-draft') AND m.meta_value=%s", $ng));
        update_post_meta($id, '_ir_genere', $ng);
        wp_update_post(['ID' => $id, 'menu_order' => $max + 1]);
        if (function_exists('ir_ro_where')) { $pw = ir_ro_where($prevG); $nw = ir_ro_where($ng); if ($prevG !== '' && (!$pw || !$nw || $pw[0] !== $nw[0])) update_post_meta($id, '_ir_gen_ok', 'andrea'); }
        if (function_exists('ir_ro_renumber') && $prevG !== '') ir_ro_renumber($prevG);
    }
    if ($raw === '') delete_post_meta($id, '_ir_anno'); else update_post_meta($id, '_ir_anno', (string) $y);
    if (isset($_POST['titolo']) && $t !== get_post_field('post_title', $id, 'raw')) wp_update_post(['ID' => $id, 'post_title' => wp_slash($t)]);
    if (function_exists('ir_ro_auto') && ir_ro_auto() && function_exists('ir_ro_fix_one')) ir_ro_fix_one($id); // riordino automatico acceso: come dalla scheda
    clean_post_cache($id);
    if (function_exists('ir_flush_cache')) ir_flush_cache();
    if (function_exists('ir_auto_connected') && ir_auto_connected() && !wp_next_scheduled('ir_auto_cron_once')) wp_schedule_single_event(time() + 120, 'ir_auto_cron_once');
    $yt = (string) get_post_meta($id, '_ir_youtube', true);
    wp_send_json_success(['y' => $raw === '' ? '' : (string) $y, 't' => get_post_field('post_title', $id, 'raw'), 'a' => (string) get_post_meta($id, '_ir_artista', true),
        've' => (string) get_post_meta($id, '_ir_versione', true), 'v' => $yt, 'g' => (string) get_post_meta($id, '_ir_genere', true)]);
});
/* 4.26.135: "✏️ Curiosità" dall'elenco: si apre una finestrella col testo, si modifica e si salva */
add_action('wp_ajax_ir_cur_quick', function () {
    check_ajax_referer('ir_row_quick', 'nonce');
    $id = (int) ($_POST['id'] ?? 0);
    if (!$id || get_post_type($id) !== 'ir_brano' || !current_user_can('edit_post', $id)) wp_send_json_error(['msg' => 'Non puoi modificare questo brano.']);
    if (!isset($_POST['html'])) wp_send_json_success(['html' => ir_cur_html(get_post_meta($id, '_ir_curiosita', true)), 't' => get_the_title($id), 'a' => (string) get_post_meta($id, '_ir_artista', true)]);
    update_post_meta($id, '_ir_curiosita', ir_cur_clean(wp_unslash($_POST['html'])));
    clean_post_cache($id);
    if (function_exists('ir_flush_cache')) ir_flush_cache();
    wp_send_json_success(['empty' => trim(wp_strip_all_tags((string) get_post_meta($id, '_ir_curiosita', true))) === '']);
});
add_action('admin_footer-edit.php', function () {
    $sc = get_current_screen(); if (!$sc || $sc->post_type !== 'ir_brano') return; ?>
<style>.ir-rq-thumb{position:relative;display:inline-block;line-height:0}.ir-rq-thumb::after{content:"\25B6";position:absolute;left:50%;top:50%;width:30px;height:30px;margin:-15px 0 0 -15px;border-radius:50%;background:rgba(0,0,0,.65);color:#fff;font-size:13px;line-height:30px;text-align:center;pointer-events:none}.ir-rq-thumb.is-on::after{content:"\25A0";background:#ff2a8a}
.ir-rq-player{position:relative;margin:6px 0 8px;max-width:520px}.ir-rq-player iframe{display:block;width:100%;aspect-ratio:16/9;height:auto;border:0;border-radius:8px;background:#000}.ir-rq-pclose{margin-top:6px!important}
.ir-rq{display:flex;flex-wrap:wrap;align-items:center;gap:4px;max-width:150px}.ir-rq-y{width:78px;font-size:13px}.ir-rq.is-empty .ir-rq-y{border-color:#d63638}.ir-rq-msg{flex-basis:100%;font-size:11px;font-style:normal;color:#d63638}.ir-rq.is-ok .ir-rq-msg{color:#00a32a}
.ir-rq-lb{display:none}.ir-rq-f{display:block}textarea.ir-rq-a,textarea.ir-rq-ve,textarea.ir-rq-t{display:block;resize:none;overflow:hidden;min-height:30px;line-height:1.35;padding:4px 8px;box-sizing:border-box}
.ir-rq-a,.ir-rq-t,.ir-rq-ve,.ir-rq-g{width:100%;max-width:280px;font-size:13px}.ir-rq-ve{margin-top:4px;font-size:12px}.ir-rq-v{width:100%;max-width:170px;font-size:11px;margin-top:4px}.ir-rq-glink{display:block;font-size:11px;margin-top:3px}
#ir-cq{position:fixed;inset:0;z-index:100100;background:rgba(0,0,0,.6);display:flex;align-items:center;justify-content:center;padding:12px}#ir-cq[hidden]{display:none}
#ir-cq .ir-cq-box{background:#fff;border-radius:8px;width:min(720px,100%);max-height:92vh;display:flex;flex-direction:column;gap:8px;padding:14px;box-sizing:border-box}
#ir-cq h3{margin:0;font-size:15px}#ir-cq .ir-cq-ed{flex:1;min-height:220px;overflow:auto;border:1px solid #8c8f94;border-radius:4px;padding:10px;font-size:14px;line-height:1.5;background:#fff}#ir-cq .ir-cq-ed:focus{outline:2px solid #2271b1}
#ir-cq .ir-cq-bar{display:flex;flex-wrap:wrap;gap:6px;align-items:center}#ir-cq .ir-cq-msg{font-size:12px}.ir-rq-t{display:block;margin:4px 0 2px}.ir-rq-dirty{border-color:#dba617!important;box-shadow:0 0 0 1px #dba617}#ir-rq-all{margin-left:6px}
@media (max-width:782px){.ir-rq-y,.ir-rq-a,.ir-rq-t,.ir-rq-ve,.ir-rq-v,.ir-rq-g{font-size:16px}.ir-rq-y{width:96px}.ir-rq-a,.ir-rq-t,.ir-rq-ve,.ir-rq-v,.ir-rq-g{max-width:none}#ir-cq{padding:0}#ir-cq .ir-cq-box{max-height:100vh;height:100%;border-radius:0}.ir-rq{max-width:none}
.wp-list-table.posts tr:not(.inline-edit-row):not(.no-items) td.column-ir_artista,.wp-list-table.posts tr:not(.inline-edit-row):not(.no-items) td.column-ir_anno,.wp-list-table.posts tr:not(.inline-edit-row):not(.no-items) td.column-ir_genere,.wp-list-table.posts tr:not(.inline-edit-row):not(.no-items) td.column-ir_cur,.wp-list-table.posts tr:not(.inline-edit-row):not(.no-items) td.column-ir_cover{display:block!important}}</style>
<script>(function(){var N=<?php echo wp_json_encode(wp_create_nonce('ir_row_quick')); ?>,U=<?php echo wp_json_encode(admin_url('admin-ajax.php')); ?>;
/* casella del titolo sotto il titolo di ogni riga (il testo vero viene dai dati della Modifica rapida) */
/* 4.26.155: con WordPress nuovo la cella del titolo è un <th>: si cerca .column-title (prima td.column-title non trovava niente) */
function grow(t){if(!t||t.tagName!=='TEXTAREA')return;t.style.height='auto';t.style.height=(t.scrollHeight+2)+'px';}
document.querySelectorAll('.ir-rq').forEach(function(box){var tr=box.closest('tr'),id=box.getAttribute('data-id');if(!tr)return;var cell=tr.querySelector('.column-title'),raw=document.querySelector('#inline_'+id+' .post_title'),tv=box.hasAttribute('data-t')?box.getAttribute('data-t'):(raw?raw.textContent:null);if(!cell||tv===null)return;
var w=document.createElement('label');w.className='ir-rq-f ir-rq-ft';w.innerHTML='<span class="ir-rq-lb">Titolo</span>';var i=document.createElement('textarea');i.rows=1;i.className='ir-rq-t';i.placeholder='titolo';i.setAttribute('aria-label','Titolo');i.value=tv;i.setAttribute('data-old',tv);w.appendChild(i);
var st=cell.querySelector('strong');if(st&&st.after)st.after(w);else cell.insertBefore(w,cell.firstChild);cell.classList.add('has-rq-t');});
document.querySelectorAll('#the-list textarea.ir-rq-a,#the-list textarea.ir-rq-ve,#the-list textarea.ir-rq-t').forEach(grow);
document.addEventListener('input',function(e){grow(e.target);});var gT;window.addEventListener('resize',function(){clearTimeout(gT);gT=setTimeout(function(){document.querySelectorAll('#the-list textarea').forEach(grow);},200);});
function parts(box){var tr=box.closest('tr'),q=function(c){return tr&&tr.querySelector(c);};return {y:box.querySelector('.ir-rq-y'),a:q('.ir-rq-a'),t:q('.ir-rq-t'),ve:q('.ir-rq-ve'),v:q('.ir-rq-v'),g:q('.ir-rq-g')};}
var FIELDS=['y','a','t','ve','v','g'];
/* 4.26.154: anteprima del brano. Tocchi la copertina e il video parte qui, nella scheda, con il player visibile */
function stopPlayers(except){document.querySelectorAll('.ir-rq-player').forEach(function(p){if(p!==except){var tr=p.closest('tr'),th=tr&&tr.querySelector('.ir-rq-thumb');if(th)th.classList.remove('is-on');p.remove();}});}
document.addEventListener('click',function(e){var th=e.target.closest&&e.target.closest('.ir-rq-thumb[data-yt]');if(!th)return;e.preventDefault();
var tr=th.closest('tr'),cell=tr&&tr.querySelector('.column-title');if(!cell)return;var old=cell.querySelector('.ir-rq-player');stopPlayers(null);if(old)return;
var id=th.getAttribute('data-yt');if(!/^[\w-]{11}$/.test(id))return;var box=document.createElement('div');box.className='ir-rq-player';
var f=document.createElement('iframe');f.src='https://www.youtube-nocookie.com/embed/'+id+'?autoplay=1&playsinline=1&rel=0';f.title='Anteprima del brano';f.setAttribute('allow','autoplay; encrypted-media; picture-in-picture; fullscreen');f.setAttribute('allowfullscreen','');
var c=document.createElement('button');c.type='button';c.className='button button-small ir-rq-pclose';c.textContent='✕ Chiudi anteprima';c.addEventListener('click',function(){stopPlayers(null);});
box.appendChild(f);box.appendChild(c);cell.insertBefore(box,cell.firstChild);th.classList.add('is-on');
if(box.getBoundingClientRect().bottom>window.innerHeight||box.getBoundingClientRect().top<0)box.scrollIntoView({block:'center',behavior:'smooth'});});

function isDirty(i){return !!i&&i.value.trim()!==(i.getAttribute('data-old')||'').trim();}
function rowDirty(box){var p=parts(box);return FIELDS.some(function(k){return isDirty(p[k]);});}
function save(box,done){var p=parts(box),btn=box.querySelector('.ir-rq-go'),msg=box.querySelector('.ir-rq-msg'),y=p.y.value.trim();
if(y!==''&&!/^\d{4}$/.test(y)){msg.style.color='#d63638';msg.textContent='Scrivi 4 cifre (es. 1987).';p.y.focus();if(done)done(false);return;}
if(p.t&&p.t.value.trim()===''){msg.style.color='#d63638';msg.textContent='Il titolo non può restare vuoto.';p.t.focus();if(done)done(false);return;}
btn.disabled=true;box.classList.remove('is-ok');msg.style.color='#646970';msg.textContent='Salvo…';var fd=new FormData();fd.append('action','ir_row_quick');fd.append('nonce',N);fd.append('id',box.getAttribute('data-id'));fd.append('anno',y);
if(p.a)fd.append('artista',p.a.value.trim());if(p.t)fd.append('titolo',p.t.value.trim());if(p.ve)fd.append('versione',p.ve.value.trim());if(p.v)fd.append('video',p.v.value.trim());if(p.g)fd.append('genere',p.g.value);
fetch(U,{method:'POST',body:fd,credentials:'same-origin'}).then(function(r){return r.json();}).then(function(j){btn.disabled=false;
if(!j||!j.success){msg.style.color='#d63638';msg.textContent=(j&&j.data&&j.data.msg)||'Non salvato, riprova.';if(done)done(false);return;}
var d=j.data;p.y.value=d.y;p.y.setAttribute('data-old',d.y);if(p.a){p.a.value=d.a;p.a.setAttribute('data-old',d.a);}
if(p.t){p.t.value=d.t;p.t.setAttribute('data-old',d.t);var tr=box.closest('tr'),lk=tr.querySelector('a.row-title'),raw=document.querySelector('#inline_'+box.getAttribute('data-id')+' .post_title');if(lk)lk.textContent=d.t;if(raw)raw.textContent=d.t;}
if(p.ve){p.ve.value=d.ve;p.ve.setAttribute('data-old',d.ve);}if(p.g){p.g.value=d.g;p.g.setAttribute('data-old',d.g);}
if(p.v){var u=d.v?'https://www.youtube.com/watch?v='+d.v:'';p.v.value=u;p.v.setAttribute('data-old',u);var vb=p.v.closest('.ir-rq-vbox'),th=vb.querySelector('.ir-rq-thumb,.ir-rq-nov'),n;
if(d.v){n=document.createElement('a');n.className='ir-rq-thumb';n.target='_blank';n.href=u;n.setAttribute('data-yt',d.v);n.innerHTML='<img src="https://i.ytimg.com/vi/'+d.v+'/mqdefault.jpg" style="width:80px;border-radius:3px" alt="">';}else{n=document.createElement('span');n.className='ir-rq-nov';n.style.color='#d63638';n.textContent='manca il link';}if(th)th.replaceWith(n);else vb.insertBefore(n,vb.firstChild);}
FIELDS.forEach(function(k){if(p[k]){p[k].classList.remove('ir-rq-dirty');grow(p[k]);}});
box.classList.toggle('is-empty',d.y==='');box.classList.add('is-ok');msg.style.color='';msg.textContent='✔ salvato';
var row=box.closest('tr');if(row)row.querySelectorAll('.ir-miss').forEach(function(m){if((d.y!==''&&/anno/.test(m.textContent))||(d.a!==''&&/artista/.test(m.textContent)))m.remove();else if(d.v!==''&&/video/.test(m.textContent))m.remove();});
if(done)done(true);}).catch(function(){btn.disabled=false;msg.style.color='#d63638';msg.textContent='Errore di rete, riprova.';if(done)done(false);});}
function boxOf(el){var tr=el.closest('tr');return tr&&tr.querySelector('.ir-rq');}
function isF(t){var c=t.classList;return !!c&&['ir-rq-y','ir-rq-a','ir-rq-t','ir-rq-ve','ir-rq-v','ir-rq-g'].some(function(k){return c.contains(k);});}
function mark(e){if(isF(e.target))e.target.classList.toggle('ir-rq-dirty',isDirty(e.target));}
document.addEventListener('input',mark);document.addEventListener('change',mark);
document.addEventListener('click',function(e){var b=e.target.closest&&e.target.closest('.ir-rq-go');if(b)save(b.closest('.ir-rq'));});
document.addEventListener('keydown',function(e){var c=e.target.classList;if(e.key!=='Enter'||!isF(e.target)||e.target.tagName==='SELECT')return;e.preventDefault();var box=boxOf(e.target);if(box)save(box);
if(c.contains('ir-rq-y')){var all=Array.prototype.slice.call(document.querySelectorAll('.ir-rq-y')),k=all.indexOf(e.target);if(all[k+1])all[k+1].focus();}});
/* tasto "Salva tutte le modifiche" sopra l'elenco */
if(document.querySelector('.ir-rq')){var bar=document.querySelector('.tablenav.top .actions:not(.bulkactions)')||document.querySelector('.tablenav.top');if(bar){var a=document.createElement('button'),L='💾 Salva tutte le modifiche';a.type='button';a.id='ir-rq-all';a.className='button button-primary';a.textContent=L;
a.addEventListener('click',function(){var list=Array.prototype.filter.call(document.querySelectorAll('.ir-rq'),rowDirty);if(!list.length){a.textContent='Niente di nuovo da salvare';setTimeout(function(){a.textContent=L;},2500);return;}
a.disabled=true;var ok=0,i=0;(function next(){if(i>=list.length){a.disabled=false;a.textContent='✔ Salvati '+ok+' di '+list.length;setTimeout(function(){a.textContent=L;},4000);return;}
a.textContent='Salvo '+(i+1)+' di '+list.length+'…';save(list[i++],function(r){if(r)ok++;next();});})();});bar.appendChild(a);}}
/* finestrella "✏️ Curiosità": testo con grassetti e paragrafi, si scrive direttamente */
var cq=document.createElement('div');cq.id='ir-cq';cq.hidden=true;cq.innerHTML='<div class="ir-cq-box" role="dialog" aria-modal="true"><h3 class="ir-cq-h"></h3><div class="ir-cq-bar"><button type="button" class="button button-small" data-c="bold"><b>G</b> grassetto</button><button type="button" class="button button-small" data-c="italic"><i>C</i> corsivo</button><button type="button" class="button button-small" data-c="insertUnorderedList">• elenco</button></div><div class="ir-cq-ed" contenteditable="true"></div><div class="ir-cq-bar"><button type="button" class="button button-primary ir-cq-save">💾 Salva</button><button type="button" class="button ir-cq-close">Chiudi</button><a class="ir-cq-full" href="#">apri la scheda completa (IA, Wikipedia) ›</a><em class="ir-cq-msg"></em></div></div>';
document.body.appendChild(cq);var cqId=0,cqOld='',ed=cq.querySelector('.ir-cq-ed'),cmsg=cq.querySelector('.ir-cq-msg');
function cqClose(){if(ed.innerHTML!==cqOld&&!confirmClose())return;cq.hidden=true;cqId=0;}
function confirmClose(){cmsg.style.color='#d63638';if(cq.getAttribute('data-warn')==='1'){cq.removeAttribute('data-warn');return true;}cq.setAttribute('data-warn','1');cmsg.textContent='Non hai salvato: premi di nuovo Chiudi per uscire senza salvare.';return false;}
document.addEventListener('click',function(e){var b=e.target.closest&&e.target.closest('.ir-cq-open');if(!b)return;cqId=b.getAttribute('data-id');cq.removeAttribute('data-warn');ed.innerHTML='';cqOld='';ed.setAttribute('contenteditable','false');
cq.querySelector('.ir-cq-h').textContent='Carico…';cmsg.textContent='';var lk=b.closest('tr').querySelector('a.row-title');cq.querySelector('.ir-cq-full').href=lk?lk.href:'#';cq.hidden=false;
var fd=new FormData();fd.append('action','ir_cur_quick');fd.append('nonce',N);fd.append('id',cqId);fetch(U,{method:'POST',body:fd,credentials:'same-origin'}).then(function(r){return r.json();}).then(function(j){
if(!j||!j.success){cmsg.style.color='#d63638';cmsg.textContent=(j&&j.data&&j.data.msg)||'Non riesco a caricare il testo.';return;}
cq.querySelector('.ir-cq-h').textContent='💡 '+j.data.t+(j.data.a?' — '+j.data.a:'');ed.innerHTML=j.data.html||'<p><br></p>';cqOld=ed.innerHTML;ed.setAttribute('contenteditable','true');ed.focus();}).catch(function(){cmsg.style.color='#d63638';cmsg.textContent='Errore di rete, riprova.';});});
cq.addEventListener('click',function(e){var c=e.target.closest('[data-c]');if(c){e.preventDefault();document.execCommand(c.getAttribute('data-c'));ed.focus();return;}
if(e.target.closest('.ir-cq-close')||e.target===cq){cqClose();return;}
if(e.target.closest('.ir-cq-save')&&cqId){var sb=e.target.closest('.ir-cq-save');sb.disabled=true;cmsg.style.color='#646970';cmsg.textContent='Salvo…';var fd=new FormData();fd.append('action','ir_cur_quick');fd.append('nonce',N);fd.append('id',cqId);fd.append('html',ed.innerHTML);
fetch(U,{method:'POST',body:fd,credentials:'same-origin'}).then(function(r){return r.json();}).then(function(j){sb.disabled=false;if(!j||!j.success){cmsg.style.color='#d63638';cmsg.textContent=(j&&j.data&&j.data.msg)||'Non salvato, riprova.';return;}
cqOld=ed.innerHTML;cmsg.style.color='#00a32a';cmsg.textContent='✔ salvato';var ob=document.querySelector('.ir-cq-open[data-id="'+cqId+'"]'),row=ob&&ob.closest('tr');if(row&&!j.data.empty)row.querySelectorAll('.ir-miss').forEach(function(m){if(/curiosit/.test(m.textContent))m.remove();});
}).catch(function(){sb.disabled=false;cmsg.style.color='#d63638';cmsg.textContent='Errore di rete, riprova.';});}});
document.addEventListener('keydown',function(e){if(e.key==='Escape'&&!cq.hidden)cqClose();});
window.addEventListener('beforeunload',function(e){if(Array.prototype.some.call(document.querySelectorAll('.ir-rq'),rowDirty)){e.preventDefault();e.returnValue='';}});
})();</script>
<?php });
/* "Aggiungi brano" mentre si guarda un genere: lo preseleziona */
add_action('admin_footer-edit.php', function () {
    if (get_current_screen()->post_type !== 'ir_brano' || empty($_GET['ir_genere'])) return;
    $url = admin_url('post-new.php?post_type=ir_brano&ir_genere=' . sanitize_key($_GET['ir_genere']));
    echo '<script>document.querySelectorAll(".page-title-action").forEach(function(a){a.href=' . wp_json_encode($url) . '})</script>';
});
/* la ricerca dell'elenco cerca anche nell'artista */
add_filter('posts_search', function ($search, $q) {
    global $wpdb;
    if (!is_admin() || !$q->is_main_query() || $q->get('post_type') !== 'ir_brano' || !$q->get('s')) return $search;
    $term = trim(wp_unslash((string) $q->get('s')));
    if ($term === '') return $search;
    // cerca in titolo, artista, versione, anno e nel nome della pagina (es. "dance", "house")
    $like = '%' . $wpdb->esc_like($term) . '%';
    $keys = [];
    $nt = sanitize_title($term);
    foreach (ir_genres() as $k => $g) if (stripos(sanitize_title($g['label']), $nt) !== false || stripos($k, $nt) !== false) $keys[] = $k;
    // 4.24.30: niente più ricerca dentro "Lo sapevi che…" (dava risultati che non c'entravano); l'anno deve essere uguale
    $or = $wpdb->prepare("{$wpdb->posts}.post_title LIKE %s OR {$wpdb->posts}.ID IN (SELECT post_id FROM {$wpdb->postmeta} WHERE meta_key IN ('_ir_artista','_ir_versione') AND meta_value LIKE %s)", $like, $like);
    if (preg_match('/^\d{4}$/', $term)) $or .= $wpdb->prepare(" OR {$wpdb->posts}.ID IN (SELECT post_id FROM {$wpdb->postmeta} WHERE meta_key='_ir_anno' AND meta_value=%s)", $term);
    if ($keys) $or .= " OR {$wpdb->posts}.ID IN (SELECT post_id FROM {$wpdb->postmeta} WHERE meta_key='_ir_genere' AND meta_value IN ('" . implode("','", array_map('esc_sql', $keys)) . "'))";
    return ' AND (' . $or . ') ';
}, 10, 2);

/* ---------- impostazioni e guida ---------- */
add_action('admin_menu', function () {
    add_submenu_page('infinite-rhythms', 'Impostazioni e guida', 'Impostazioni e guida', 'manage_options', 'ir-impostazioni', 'ir_settings_page');
});
add_action('admin_init', function () {
    register_setting('ir_settings_group', 'ir_settings', ['sanitize_callback' => 'ir_sanitize_settings']);
    register_setting('ir_settings_group', 'ir_pages', ['sanitize_callback' => 'ir_sanitize_pages']);
    register_setting('ir_settings_group', 'ir_texts', ['sanitize_callback' => 'ir_sanitize_texts']);
    register_setting('ir_settings_group', 'ir_colors', ['sanitize_callback' => 'ir_sanitize_colors']);
    register_setting('ir_settings_group', 'ir_font_pair', ['sanitize_callback' => function ($v) { if (function_exists('ir_flush_cache')) ir_flush_cache(); return isset(ir_font_presets()[$v]) ? $v : 'inter'; }]);
    register_setting('ir_settings_group', 'ir_tema', ['sanitize_callback' => function ($v) { // 4.26.42: tema rapido = colori + caratteri insieme
        $temi = ir_temi(); if (!isset($temi[$v])) $v = 'rame';
        if ($v !== get_option('ir_tema', 'rame') && !empty($temi[$v]['font']) && empty($GLOBALS['ir_tema_keep_font'])) update_option('ir_font_pair', $temi[$v]['font']); // cambiando tema cambiano anche i caratteri (Natale li lascia come sono)
        if (function_exists('ir_flush_cache')) ir_flush_cache(); return $v; }]);
    register_setting('ir_settings_group', 'ir_effetto', ['sanitize_callback' => function ($v) { if (function_exists('ir_flush_cache')) ir_flush_cache(); return isset(ir_effetti()[$v]) ? $v : 'tema'; }]); // 4.26.43
    register_setting('ir_settings_group', 'ir_stile', ['sanitize_callback' => function ($v) { if (function_exists('ir_flush_cache')) ir_flush_cache(); return in_array($v, ['neon', 'noir', 'club'], true) ? $v : 'cam'; }]);
    register_setting('ir_settings_group', 'ir_home', ['sanitize_callback' => 'ir_sanitize_home']);
});
add_action('admin_enqueue_scripts', function () { $sc = get_current_screen(); if ($sc && $sc->post_type === 'ir_brano' && $sc->base === 'post') wp_enqueue_media(); }); // 4.26.66: copertina di "Lo sapevi che…"
add_action('admin_enqueue_scripts', function ($hook) {
    if (strpos($hook, 'ir-impostazioni') === false) return;
    wp_enqueue_media();
    wp_enqueue_style('wp-color-picker');
    wp_enqueue_script('wp-color-picker');
    wp_enqueue_script('jquery-ui-sortable');
});

function ir_sanitize_settings($in) {
    $in = is_array($in) ? $in : [];
    $out = ['counter_start' => max(0, (int) ($in['counter_start'] ?? 0)),
        'youtube' => esc_url_raw($in['youtube'] ?? ''), 'paypal' => esc_url_raw($in['paypal'] ?? '')];
    $out['cnt_show'] = !empty($in['cnt_show']) ? 1 : 0;
    $out['jingle_file'] = esc_url_raw($in['jingle_file'] ?? '');
    $out['jingle_every'] = max(0, (int) ($in['jingle_every'] ?? 5));
    $out['jingle_text'] = sanitize_text_field($in['jingle_text'] ?? '');
    $out['jingle_dec'] = sanitize_text_field($in['jingle_dec'] ?? '');
    $out['jingle_mid'] = sanitize_text_field($in['jingle_mid'] ?? '');
    $out['ricordo'] = wp_kses_post($in['ricordo'] ?? '');
    $out['chi_sono'] = wp_kses_post($in['chi_sono'] ?? '');
    $out['generazione'] = wp_kses_post($in['generazione'] ?? '');
    $out['diz_storia'] = wp_kses_post($in['diz_storia'] ?? '');
    $out['cs_storia'] = wp_kses_post($in['cs_storia'] ?? '');
    $out['logo_foot'] = !empty($in['logo_foot']) ? 1 : 0;
    $out['logo_og'] = !empty($in['logo_og']) ? 1 : 0;
    $out['velo_on'] = !empty($in['velo_on']) ? 1 : 0;
    $out['velo_k'] = max(0, min(95, (int) ($in['velo_k'] ?? 62)));
    $out['velo_c'] = sanitize_hex_color($in['velo_c'] ?? '') ?: '#140a2e';
    $out['cs_url'] = esc_url_raw($in['cs_url'] ?? '');
    $out['cs_menu'] = !empty($in['cs_menu']) ? 1 : 0;
    $out['dizionario'] = sanitize_textarea_field($in['dizionario'] ?? '');
    $out['diz_foto'] = []; // 4.26.168: foto delle parole del Dizionario (chiave = parola semplificata)
    if (!empty($in['diz_foto']) && is_array($in['diz_foto'])) foreach ($in['diz_foto'] as $k => $u) { $k = ir_diz_key($k); $u = trim((string) $u); $u = $u === 'none' ? 'none' : esc_url_raw($u); if ($k !== '' && $u !== '') $out['diz_foto'][$k] = $u; }
    $ocr = isset($in['diz_foto_cred']) && is_array($in['diz_foto_cred']) ? $in['diz_foto_cred'] : (array) (ir_settings()['diz_foto_cred'] ?? []); // 4.26.189: autori delle foto scelte dal sito
    $out['diz_foto_cred'] = array_intersect_key($ocr, $out['diz_foto']);
    if (($_POST['option_page'] ?? '') === 'ir_settings_group' && isset($in['diz_foto'])) { update_option('ir_diz_foto', $out['diz_foto'], false); update_option('ir_diz_foto_cred', $out['diz_foto_cred'], false); } // 4.26.190: foto del Dizionario anche nelle opzioni separate
    $out['diz_url'] = esc_url_raw($in['diz_url'] ?? '');
    $out['diz_menu'] = !empty($in['diz_menu']) ? 1 : 0;
    $out['giochi_url'] = esc_url_raw($in['giochi_url'] ?? '');
    $out['gq_board'] = !empty($in['gq_board']) ? 1 : 0;
    $out['gq_n'] = in_array((int) ($in['gq_n'] ?? 10), [5, 10, 15, 20], true) ? (int) $in['gq_n'] : 10;
    foreach (['gq_sec1' => 20, 'gq_sec2' => 15, 'gq_sec3' => 10] as $sk => $sd) $out[$sk] = max(5, min(60, (int) ($in[$sk] ?? $sd)));
    $out['gq_bad'] = sanitize_textarea_field($in['gq_bad'] ?? '');
    $out['bg_gq'] = esc_url_raw($in['bg_gq'] ?? ''); $out['bg_gq_m'] = esc_url_raw($in['bg_gq_m'] ?? ''); $out['bg_gq_pos'] = ir_bgpos_clean($in['bg_gq_pos'] ?? '');
    $out['ricordo_on'] = !empty($in['ricordo_on']) ? 1 : 0;
    $out['app_on'] = !empty($in['app_on']) ? 1 : 0;
    $out['anni_url'] = esc_url_raw($in['anni_url'] ?? '');
    $out['anni_menu'] = !empty($in['anni_menu']) ? 1 : 0;
    $out['anni_da'] = max(1900, min(2100, (int) ($in['anni_da'] ?? 1965)));
    $out['anni_a'] = max($out['anni_da'], min(2100, (int) ($in['anni_a'] ?? 1984)));
    $out['yt_key'] = sanitize_text_field($in['yt_key'] ?? '');
    foreach (['bg_anni', 'bg_diz', 'bg_cs', 'bg_privacy', 'bg_anni_m', 'bg_diz_m', 'bg_cs_m', 'bg_privacy_m'] as $bk) $out[$bk] = esc_url_raw($in[$bk] ?? '');
    foreach (['bg_anni_pos', 'bg_diz_pos', 'bg_cs_pos', 'bg_privacy_pos'] as $bk) $out[$bk] = ir_bgpos_clean($in[$bk] ?? '');
    $out['bg_op'] = max(10, min(100, (int) ($in['bg_op'] ?? 100)));
    $out['theme_reset_off'] = !empty($in['theme_reset_off']) ? 1 : 0;
    $out['gemini_key'] = preg_replace('~\s+~', '', (string) ($in['gemini_key'] ?? '')); // solo spazi e a capo tolti
    $out['discogs_token'] = preg_replace('~[^A-Za-z0-9]~', '', (string) ($in['discogs_token'] ?? ''));
    $out['ai_discogs'] = !empty($in['ai_discogs']) ? 1 : 0;
    $out['lyr_on'] = !empty($in['lyr_on']) ? 1 : 0;
    $out['cmt_on'] = !empty($in['cmt_on']) ? 1 : 0; // 4.26.143
    $out['cache_ok'] = !empty($in['cache_ok']) ? 1 : 0;
    $out['anni_info'] = [];
    foreach ((array) ($in['anni_info'] ?? []) as $y => $v) {
        $f = sanitize_text_field($v['frase'] ?? ''); $r = wp_kses_post($v['ricordo'] ?? '');
        $hp = sanitize_textarea_field($v['hp'] ?? ''); $ht = sanitize_text_field($v['hp_t'] ?? ''); $hf = sanitize_text_field($v['hp_fonte'] ?? '');
        $yb = esc_url_raw($v['bg'] ?? '');
        if ($f !== '' || $r !== '' || $hp !== '' || $yb !== '') $out['anni_info'][(int) $y] = ['bg' => $yb, 'frase' => $f, 'ricordo' => $r, 'hp' => $hp, 'hp_t' => $ht, 'hp_fonte' => $hf, 'hp_num' => !empty($v['hp_num']) ? 1 : 0, 'hp_fmt' => ($v['hp_fmt'] ?? '') === 'ta' ? 'ta' : 'at'];
    }
    $out['paypal_logo'] = esc_url_raw($in['paypal_logo'] ?? '');
    $out['app_name'] = sanitize_text_field($in['app_name'] ?? '');
    $out['app_short'] = mb_substr(sanitize_text_field($in['app_short'] ?? ''), 0, 15);
    $out['app_icon'] = esc_url_raw($in['app_icon'] ?? '');
    $out['storia'] = wp_kses_post($in['storia'] ?? '');
    $out['storia_titolo'] = sanitize_text_field($in['storia_titolo'] ?? '');
    $out['galleria'] = '' . implode("\n", array_filter(array_map('esc_url_raw', array_map('trim', preg_split('~[\r\n]+~', (string) ($in['galleria'] ?? ''))))));
    $out['privacy_on'] = !empty($in['privacy_on']) ? 1 : 0;
    $out['titolare'] = sanitize_text_field($in['titolare'] ?? '');
    $out['email'] = sanitize_email($in['email'] ?? '');
    $out['privacy_url'] = esc_url_raw($in['privacy_url'] ?? '');
    $out['privacy_extra'] = wp_kses_post($in['privacy_extra'] ?? '');
    if ($out != (array) get_option('ir_settings', [])) update_option('ir_privacy_time', time(), false);
    if (!empty($in['reset_counter'])) update_option('ir_counter', ['total' => 0, 'views' => 0, 'day' => '', 'today' => 0], false);
    return $out;
}

function ir_sanitize_pages($in) {
    if (!is_array($in)) return get_option('ir_pages', []);
    ksort($in, SORT_NUMERIC); // 4.26.11: le pagine stanno in schede diverse: l'ordine lo dà il numero, non la posizione nel modulo
    $out = []; $seen = []; $home = false; $oldDd = [];
    foreach ((array) get_option('ir_pages', []) as $op) if (is_array($op) && !empty($op['key']) && !empty($op['dec_data']) && is_array($op['dec_data'])) $oldDd[$op['key']] = $op['dec_data'];
    foreach ($in as $p) {
        if (!is_array($p)) continue;
        $nome = sanitize_text_field($p['nome'] ?? '');
        $key = sanitize_title($p['key'] ?? '');
        if ($key === '') $key = sanitize_title($nome);
        if ($key === '' || isset($seen[$key])) continue;
        $seen[$key] = 1;
        $tipo = in_array($p['tipo'] ?? '', ['home', 'genere', 'raccolta'], true) ? $p['tipo'] : 'genere';
        if ($tipo === 'home') { if ($home) $tipo = 'genere'; $home = true; }
        $out[] = [
            'key' => $key, 'tipo' => $tipo, 'parent' => in_array($tipo, ['genere', 'raccolta'], true) && sanitize_title($p['parent'] ?? '') !== $key ? sanitize_title($p['parent'] ?? '') : '',
            'nome' => $nome !== '' ? $nome : $key, 'cassetta' => sanitize_text_field($p['cassetta'] ?? ''), 'lato' => sanitize_text_field($p['lato'] ?? ''),
            'url' => esc_url_raw($p['url'] ?? ''), 'a' => sanitize_text_field($p['a'] ?? ''), 'b' => sanitize_text_field($p['b'] ?? ''),
            'eyebrow' => sanitize_text_field($p['eyebrow'] ?? ''), 'lede' => sanitize_textarea_field($p['lede'] ?? ''), 'desc' => sanitize_text_field($p['desc'] ?? ''), 'msub' => sanitize_text_field($p['msub'] ?? ''),
            'color' => sanitize_hex_color($p['color'] ?? '') ?: '#ff2a8a', 'ink' => sanitize_hex_color($p['ink'] ?? '') ?: '#1d3fb8',
            'num' => preg_replace('~[^0-9A-Za-z]~', '', (string) ($p['num'] ?? '90')), 'bg' => esc_url_raw($p['bg'] ?? ''), 'bg_m' => esc_url_raw($p['bg_m'] ?? ''), 'bgpos' => ir_bgpos_clean($p['bgpos'] ?? ''), 'bgop' => (isset($p['bgop']) && $p['bgop'] !== '') ? max(10, min(100, (int) $p['bgop'])) : '',
            'menu' => !empty($p['menu']) ? 1 : 0, 'home' => !empty($p['home']) ? 1 : 0,
            'pannello' => in_array($p['pannello'] ?? 'eq', ['eq', 'foto', 'video'], true) ? $p['pannello'] : 'eq', 'pannello_url' => esc_url_raw($p['pannello_url'] ?? ''),
            'storia_t' => sanitize_text_field($p['storia_t'] ?? ''), 'storia' => wp_kses_post($p['storia'] ?? ''), 'st_lbl' => sanitize_text_field($p['st_lbl'] ?? ''), 'spotify' => (preg_match('~^https://open\.spotify\.com/~', trim((string) ($p['spotify'] ?? ''))) ? esc_url_raw(trim($p['spotify'])) : ''),
            'decenni' => $tipo === 'genere' ? implode(',', ir_page_decs(['tipo' => 'genere', 'decenni' => sanitize_text_field($p['decenni'] ?? '')])) : '',
            'dec_data' => (function () use ($oldDd, $key, $p) { // nomi e sfondi dei decenni: restano; 4.25.16 sfondo e visibilità si possono scegliere per ogni decennio
                $dd = isset($oldDd[$key]) ? $oldDd[$key] : [];
                foreach (['60', '70', '80', '90', '2000'] as $d) {
                    if (!isset($p['dd'][$d]) || !is_array($p['dd'][$d])) continue;
                    $bg = esc_url_raw($p['dd'][$d]['bg'] ?? ''); $op = ($p['dd'][$d]['bgop'] ?? '') !== '' ? max(10, min(100, (int) $p['dd'][$d]['bgop'])) : '';
                    $bgm = esc_url_raw($p['dd'][$d]['bg_m'] ?? ''); $bpos = ir_bgpos_clean($p['dd'][$d]['bgpos'] ?? '');
                    $cur = isset($dd[$d]) && is_array($dd[$d]) ? $dd[$d] : [];
                    $cur['bg'] = $bg; $cur['bgop'] = $op; $cur['bg_m'] = $bgm; $cur['bgpos'] = $bpos;
                    if ($bg === '' && $op === '' && $bgm === '' && $bpos === '' && count(array_filter($cur, function ($v) { return $v !== '' && $v !== null; })) === 0) { unset($dd[$d]); continue; }
                    $dd[$d] = $cur;
                }
                return $dd; })(),
        ];
    }
    return $out;
}

function ir_sanitize_texts($in) {
    $out = [];
    if (!is_array($in)) return $out;
    foreach (ir_text_defs() as $group) foreach ($group as $k => $d) {
        $v = isset($in[$k]) ? sanitize_text_field(wp_unslash($in[$k])) : '';
        if ($v !== '' && $v !== $d[1]) $out[$k] = $v;
    }
    return $out;
}

function ir_sanitize_colors($in) {
    $out = [];
    if (!is_array($in) || !empty($in['_reset'])) return $out;
    foreach (ir_color_defs() as $k => $d) { $c = sanitize_hex_color($in[$k] ?? ''); if ($c && strtolower($c) !== strtolower($d[1])) $out[$k] = $c; }
    return $out;
}

function ir_sanitize_home($in) {
    $out = []; $defs = ir_home_defs();
    if (!is_array($in)) return $out;
    foreach ($in as $row) if (isset($row['k'], $defs[$row['k']])) $out[] = ['k' => $row['k'], 'on' => !empty($row['on']) ? 1 : 0];
    update_option('ir_home_ver', 2, false);
    return $out;
}

/** Riquadro di una pagina nella scheda "Pagine e menu". */
/** 4.26.11: riquadro con le scritte di uno o più gruppi (Scritte), da mettere nella scheda della pagina giusta.
    $only = solo le scritte il cui nome comincia con uno di questi prefissi (es. "Chi sono"); $skip = queste no. */
/** 4.26.13: anteprima dello sfondo come su telefono, tablet e computer (si aggiorna mentre cambi i campi). */
function ir_bgprev_html($d, $m, $pos, $op, $title, $fallback = '') {
    return '<div class="ir-bgprev" data-d="' . esc_attr($d) . '" data-m="' . esc_attr($m) . '" data-p="' . esc_attr($pos) . '" data-o="' . esc_attr($op) . '" data-f="' . esc_attr($fallback) . '" data-t="' . esc_attr($title) . '">'
        . '<div class="irpv-btns"><button type="button" class="button" data-v="phone">📱 Telefono</button><button type="button" class="button" data-v="tablet">📲 Tablet</button><button type="button" class="button" data-v="pc">🖥️ Computer e TV</button></div>'
        . '<div class="irpv-stage"><div class="irpv-frame"><div class="irpv-img"></div><div class="irpv-shade"></div><div class="irpv-txt"><small>Infinite Rhythms</small><b></b></div></div></div><p class="description irpv-note"></p></div>';
}
function ir_admin_texts_card($texts, $groups, $title, $only = [], $skip = []) {
    $rows = '';
    foreach (ir_text_defs() as $g => $items) {
        if (!in_array($g, $groups, true)) continue;
        foreach ($items as $k => $d) {
            $pp = strpos($d[0], ':') !== false ? trim(substr($d[0], 0, strpos($d[0], ':'))) : '';
            if ($only && !in_array($pp, $only, true)) continue;
            if ($skip && in_array($pp, $skip, true)) continue;
            $rows .= sprintf('<tr><th><label for="irtx-%s">%s</label></th><td><textarea rows="1" class="ir-tx-in" id="irtx-%s" name="ir_texts[%s]" placeholder="%s">%s</textarea></td></tr>',
                esc_attr($k), esc_html($d[0]), esc_attr($k), esc_attr($k), esc_attr($d[1]), esc_textarea($texts[$k] ?? ''));
        }
    }
    if ($rows === '') return '';
    return '<div class="card ir-texts"><h2>📝 ' . esc_html($title) . '</h2><p class="description">Se cancelli una scritta torna quella originale. Nei titoli le parole tra asterischi (es. <code>Le mie *cassette*</code>) diventano la parte evidenziata; le parole tra graffe come <code>{n}</code> vengono sostituite da numeri.</p><table class="form-table" role="presentation">' . $rows . '</table></div>';
}
function ir_admin_page_card($i, $p, $raccolte, $open = false) {
    $n = 'ir_pages[' . $i . ']';
    $f = function ($k) use ($p) { return esc_attr($p[$k] ?? ''); };
    $isNew = empty($p['key']);
    $tipoL = ['home' => 'Home', 'genere' => 'Pagina con brani', 'raccolta' => 'Raccolta di cassette (es. Dance)'];
    ob_start(); ?>
    <div class="ir-pg" data-key="<?php echo $f('key'); ?>">
      <div class="ir-pg-head">
        <?php if (!$open) : ?><span class="dashicons dashicons-menu ir-pg-drag" title="Trascina per cambiare l’ordine"></span><?php endif; ?>
        <span class="ir-pg-dot" style="background:<?php echo $f('color') ?: '#ff2a8a'; ?>"></span>
        <strong class="ir-pg-title"><?php echo $isNew ? 'Nuova pagina' : esc_html($p['nome']); ?></strong>
        <span class="ir-pg-type"><?php echo esc_html($tipoL[$p['tipo'] ?? 'genere'] ?? ''); ?></span>
        <?php if (!$isNew) : ?><code class="ir-pg-sc">[infinite_rhythms pagina="<?php echo $f('key'); ?>"]</code><?php endif; ?>
        <?php if (!$open) : ?><button type="button" class="button-link ir-pg-toggle">Modifica ▾</button><?php endif; ?>
      </div>
      <div class="ir-pg-body"<?php echo ($isNew || $open) ? '' : ' hidden'; ?>>
        <table class="form-table" role="presentation">
          <tr><th>Tipo di pagina</th><td><select name="<?php echo $n; ?>[tipo]" class="ir-pg-tipo"><?php foreach ($tipoL as $k => $l) printf('<option value="%s"%s>%s</option>', $k, selected($p['tipo'] ?? 'genere', $k, false), esc_html($l)); ?></select></td></tr>
          <tr><th>Nome nel menu *</th><td><input class="regular-text ir-pg-nome" name="<?php echo $n; ?>[nome]" value="<?php echo $f('nome'); ?>" required></td></tr>
          <tr><th>Codice</th><td><input class="regular-text ir-pg-key" name="<?php echo $n; ?>[key]" value="<?php echo $f('key'); ?>" <?php echo $isNew ? '' : 'readonly'; ?> placeholder="si crea dal nome"><p class="description">Serve per lo shortcode e per collegare i brani. <?php echo $isNew ? 'Si crea da solo dal nome (es. “hip-hop”).' : 'Non si può cambiare: i brani sono collegati a questo codice.'; ?></p></td></tr>
          <tr><th>Visibilità</th><td>
            <label><input type="hidden" name="<?php echo $n; ?>[menu]" value="0"><input type="checkbox" name="<?php echo $n; ?>[menu]" value="1" <?php checked(!empty($p['menu'])); ?>> Mostra nel menu in alto</label><br>
            <label class="ir-only-nohome"><input type="hidden" name="<?php echo $n; ?>[home]" value="0"><input type="checkbox" name="<?php echo $n; ?>[home]" value="1" <?php checked(!empty($p['home'])); ?>> Mostra come cassetta nella Home</label></td></tr>
          <tr class="ir-only-nohome"><th>Fa parte di</th><td><select name="<?php echo $n; ?>[parent]"><option value="">— nessuna —</option><?php foreach ($raccolte as $rk => $rn) printf('<option value="%s"%s>%s</option>', esc_attr($rk), selected($p['parent'] ?? '', $rk, false), esc_html($rn)); ?></select><p class="description">Es. “House Live Party” fa parte di House e compare tra le sue cassette in alto.</p></td></tr>
          <tr class="ir-only-genere"><th>📼 Cassette dei decenni</th><td><input class="regular-text" name="<?php echo $n; ?>[decenni]" value="<?php echo $f('decenni'); ?>" placeholder="es. 70, 80, 90, 2000">
            <p class="description">Le cassette in alto nella pagina: “Tutti i brani” più una per ogni decennio. Il decennio di ogni brano lo decide l’<strong>anno</strong>. Lascia vuoto per una pagina senza decenni (es. Cartoni). Se una pagina non ha il “60”, i brani degli anni ’60 vanno nella prima cassetta (per Rock senza “60”, la “70” diventa <em>Rock All Time</em>).</p></td></tr>
          <tr><th>Indirizzo della pagina</th><td><input class="regular-text" type="url" name="<?php echo $n; ?>[url]" value="<?php echo $f('url'); ?>" placeholder="https://andreaiovino.altervista.org/nome-pagina/"><p class="description">L’indirizzo della pagina WordPress dove hai messo lo shortcode.</p></td></tr>
          <tr><th>Titolo (riga piena)</th><td><input class="regular-text" name="<?php echo $n; ?>[a]" value="<?php echo $f('a'); ?>"></td></tr>
          <tr><th>Titolo (riga contornata al neon)</th><td><input class="regular-text" name="<?php echo $n; ?>[b]" value="<?php echo $f('b'); ?>"></td></tr>
          <tr><th>Scritta sopra il titolo</th><td><input class="regular-text" name="<?php echo $n; ?>[eyebrow]" value="<?php echo $f('eyebrow'); ?>"></td></tr>
          <tr><th>Descrizione</th><td><textarea class="large-text" rows="2" name="<?php echo $n; ?>[lede]"><?php echo esc_textarea($p['lede'] ?? ''); ?></textarea></td></tr>
          <tr><th>Colore neon</th><td><input type="text" class="ir-color" name="<?php echo $n; ?>[color]" value="<?php echo $f('color') ?: '#ff2a8a'; ?>"></td></tr>
          <tr><th>Immagine di sfondo</th><td><input class="regular-text ir-bg-field" type="url" name="<?php echo $n; ?>[bg]" value="<?php echo $f('bg'); ?>"> <button type="button" class="button ir-media-btn">Scegli dalla libreria</button>
            <p class="description">Vale per tutta la pagina, compresi tutti i decenni che non hanno uno sfondo loro (qui sotto). Le foto caricate nella libreria vengono <strong>alleggerite da sole</strong> quando salvi (versioni per telefono e computer).</p></td></tr>
          <tr><th>📱 Foto per il telefono <small>(facoltativa)</small></th><td><input class="regular-text ir-bg-field" type="url" name="<?php echo $n; ?>[bg_m]" value="<?php echo $f('bg_m'); ?>" placeholder="vuoto = la stessa foto, tagliata"> <button type="button" class="button ir-media-btn">Scegli dalla libreria</button>
            <p class="description">Meglio una foto <strong>verticale</strong>: si usa solo su telefono e tablet tenuti in verticale. Computer e TV usano quella qui sopra.</p></td></tr>
          <tr><th>Punto da tenere quando la foto viene tagliata</th><td><select name="<?php echo $n; ?>[bgpos]"><?php foreach (ir_bgpos_list() as $pk => $pl) printf('<option value="%s"%s>%s</option>', esc_attr($pk), selected($p['bgpos'] ?? '', $pk, false), esc_html($pl)); ?></select>
            <p class="description">Su schermi di forma diversa la foto viene tagliata per riempirli: scegli la parte da tenere (es. il cantante a sinistra).</p></td></tr>
          <tr><th>👀 Anteprima</th><td><?php echo ir_bgprev_html($n . '[bg]', $n . '[bg_m]', $n . '[bgpos]', $n . '[bgop]', $p['nome'] ?? ''); ?></td></tr>
          <tr><th>Visibilità della foto (%)</th><td><input type="number" min="10" max="100" step="5" style="width:80px" name="<?php echo $n; ?>[bgop]" value="<?php echo $f('bgop'); ?>" placeholder="auto"> <span class="description">100 = foto ben visibile · 30 = molto sfumata (più scura). Vuoto = quella generale (⚙️ Tutto il sito).</span></td></tr>
          <tr class="ir-only-genere"><th>Sfondo per ogni decennio</th><td>
            <p class="description">Facoltativo: se lasci vuoto, il decennio usa lo sfondo della pagina qui sopra.</p>
            <?php foreach (['60' => 'Anni ’60', '70' => 'Anni ’70', '80' => 'Anni ’80', '90' => 'Anni ’90', '2000' => 'Anni 2000'] as $dk => $dl) { $dv = (is_array($p['dec_data'] ?? null) && isset($p['dec_data'][$dk]) && is_array($p['dec_data'][$dk])) ? $p['dec_data'][$dk] : []; ?>
              <p><strong><?php echo esc_html($dl); ?></strong><br><input class="regular-text ir-bg-field" type="url" name="<?php echo $n; ?>[dd][<?php echo $dk; ?>][bg]" value="<?php echo esc_attr($dv['bg'] ?? ''); ?>" placeholder="come la pagina"> <button type="button" class="button ir-media-btn">Scegli dalla libreria</button>
              <input type="number" min="10" max="100" step="5" style="width:80px" name="<?php echo $n; ?>[dd][<?php echo $dk; ?>][bgop]" value="<?php echo esc_attr($dv['bgop'] ?? ''); ?>" placeholder="visib. %"></p>
              <p style="margin-top:-6px"><input class="regular-text ir-bg-field" type="url" name="<?php echo $n; ?>[dd][<?php echo $dk; ?>][bg_m]" value="<?php echo esc_attr($dv['bg_m'] ?? ''); ?>" placeholder="📱 foto per il telefono (facoltativa)"> <button type="button" class="button ir-media-btn">Scegli</button>
              <select name="<?php echo $n; ?>[dd][<?php echo $dk; ?>][bgpos]" title="Punto da tenere"><?php foreach (ir_bgpos_list() as $pk => $pl) printf('<option value="%s"%s>%s</option>', esc_attr($pk), selected($dv['bgpos'] ?? '', $pk, false), esc_html('Tieni: ' . $pl)); ?></select></p>
              <details class="ir-bgprev-d"><summary>👀 Anteprima <?php echo esc_html($dl); ?></summary><?php echo ir_bgprev_html($n . '[dd][' . $dk . '][bg]', $n . '[dd][' . $dk . '][bg_m]', $n . '[dd][' . $dk . '][bgpos]', $n . '[dd][' . $dk . '][bgop]', ($p['nome'] ?? '') . ' ' . $dl, $n . '[bg]'); ?></details>
            <?php } ?></td></tr>
          <tr><th>Pannello a destra del titolo</th><td><select name="<?php echo $n; ?>[pannello]"><?php foreach (['eq' => 'Equalizzatore', 'foto' => 'Foto', 'video' => 'Video (YouTube o file)'] as $pk => $pl) printf('<option value="%s"%s>%s</option>', $pk, selected($p['pannello'] ?? 'eq', $pk, false), $pl); ?></select>
            <p><input class="regular-text ir-any-field" type="url" name="<?php echo $n; ?>[pannello_url]" value="<?php echo $f('pannello_url'); ?>" placeholder="Link della foto, del file video o del video YouTube"> <button type="button" class="button ir-media-any">Scegli dalla libreria</button></p>
            <p class="description">Per “Foto” e “Video”. Il video YouTube parte senza audio e si ripete.</p></td></tr>
          <tr class="ir-only-nohome"><th>📜 La storia (finestra in fondo alla pagina)</th><td>
            <p><input class="regular-text" name="<?php echo $n; ?>[storia_t]" value="<?php echo $f('storia_t'); ?>" placeholder="Titolo, es. La storia della house music"></p>
            <p><input class="regular-text" name="<?php echo $n; ?>[st_lbl]" value="<?php echo $f('st_lbl'); ?>" placeholder="Scritta del link che apre la storia, es. Storia dell’House music"></p>
            <textarea class="large-text ir-rich" id="ir_storia_<?php echo esc_attr(preg_replace('/[^a-z0-9_]/i', '_', (string) ($p['key'] ?? uniqid()))); ?>" rows="10" name="<?php echo $n; ?>[storia]"><?php echo esc_textarea($p['storia'] ?? ''); ?></textarea>
            <p class="description">Si vede nelle pagine dei generi (House, Pop, Rock, Italiana, Cartoni…). Il primo paragrafo è sempre visibile, il resto dopo “Continua a leggere”. Se è vuota compare un avviso “in arrivo”.</p></td></tr>
          <tr class="ir-only-nohome"><th>🎧 Playlist Spotify</th><td><input class="large-text" type="url" name="<?php echo $n; ?>[spotify]" value="<?php echo $f('spotify'); ?>" placeholder="https://open.spotify.com/playlist/...">
            <p class="description">Su Spotify: apri la playlist → ⋯ → Condividi → Copia link della playlist, e incollalo qui. Compare il pulsante “Ascolta in sottofondo su Spotify” nella pagina e nel player. Se lo lasci vuoto, vale quello della raccolta (es. Dance).</p></td></tr>
          <tr class="ir-only-nohome"><th>Cassetta: nome scritto</th><td><input class="regular-text" name="<?php echo $n; ?>[cassetta]" value="<?php echo $f('cassetta'); ?>" placeholder="es. House Mix"></td></tr>
          <tr class="ir-only-nohome"><th>Cassetta: colore inchiostro</th><td><input type="text" class="ir-color" name="<?php echo $n; ?>[ink]" value="<?php echo $f('ink') ?: '#1d3fb8'; ?>"></td></tr>
          <tr class="ir-only-nohome"><th>Cassetta: numero (C60, C90…)</th><td><input style="width:80px" name="<?php echo $n; ?>[num]" value="<?php echo $f('num') ?: '90'; ?>"></td></tr>
          <tr class="ir-only-nohome"><th>Cassetta: frase scritta sulla cassetta (Home)</th><td><input class="large-text" name="<?php echo $n; ?>[desc]" value="<?php echo $f('desc'); ?>"></td></tr>
          <tr class="ir-only-nohome"><th>Menu: frase sotto il nome</th><td><input class="large-text" name="<?php echo $n; ?>[msub]" value="<?php echo $f('msub'); ?>" placeholder="<?php echo esc_attr(function_exists('ir_menu_sub') ? ir_menu_sub((string) ($p['key'] ?? ''), ['msub' => '', 'desc' => '']) : ''); ?>">
            <p class="description">La riga piccola sotto il nome nel menu del telefono. Se la lasci vuota vale quella grigia.</p></td></tr>
          <tr class="ir-only-genere"><th>Cassetta: lato (nelle raccolte)</th><td><input class="regular-text" name="<?php echo $n; ?>[lato]" value="<?php echo $f('lato'); ?>" placeholder="es. Side A"></td></tr>
        </table>
        <p><button type="button" class="button button-link-delete ir-pg-del">Elimina questa pagina</button>
        <?php if (!$isNew && ($p['tipo'] ?? '') === 'genere') echo '<span class="description"> I brani collegati non vengono cancellati: tornano visibili se ricrei una pagina con lo stesso codice.</span>'; ?></p>
      </div>
    </div>
    <?php return ob_get_clean();
}

function ir_settings_page() {
    $s = ir_settings();
    $raw = get_option('ir_settings', []); $raw = is_array($raw) ? $raw : [];
    $count = (int) wp_count_posts('ir_brano')->publish;
    $c = get_option('ir_counter', []);
    $pages = ir_pages();
    $raccolte = [];
    foreach ($pages as $k => $p) if ($p['tipo'] === 'raccolta' || ($p['tipo'] === 'genere' && $p['parent'] === '' && ir_page_decs($p))) $raccolte[$k] = $p['nome'];
    $texts = ir_texts(); $colors = ir_colors();
    ?>
    <div class="wrap ir-admin<?php echo empty($s['velo_on']) ? ' no-velo' : ''; ?>" style="<?php echo esc_attr(ir_velo_vars()); ?>">
      <h1>Infinite Rhythms — Impostazioni e guida</h1>
      <?php settings_errors(); ?>
      <style>
        .ir-admin .card{max-width:1000px}
        .ir-tabs-nav{margin:18px 0 0}
        .ir-tab-panel{display:none}.ir-tab-panel.on{display:block}
        .ir-nav2{margin:14px 0 10px;max-width:1000px}
        .ir-nav-h{margin:10px 0 4px;font-size:12px;text-transform:uppercase;letter-spacing:.08em;color:#646970}
        .ir-nav-row{display:flex;flex-wrap:wrap;gap:6px}
        .ir-nav2 .nav-tab{float:none;margin:0;border:1px solid #c3c4c7;border-radius:18px;background:#fff;padding:7px 13px;font-size:14px;line-height:1.2;display:inline-flex;align-items:center;gap:6px;color:#1d2327}
        .ir-nav2 .nav-tab.nav-tab-active{background:#2271b1;border-color:#2271b1;color:#fff}
        .ir-nav2 .ir-pg-dot{width:11px;height:11px;border-radius:50%}
        .ir-find{position:relative;margin-top:12px}
        .ir-find input{width:100%;max-width:640px;font-size:16px;padding:8px 12px}
        .ir-find ul{position:absolute;z-index:50;left:0;right:0;max-width:640px;max-height:60vh;overflow:auto;margin:4px 0 0;padding:4px 0;background:#fff;border:1px solid #c3c4c7;border-radius:6px;box-shadow:0 6px 20px rgba(0,0,0,.15)}
        .ir-find li{margin:0;padding:9px 12px;cursor:pointer;border-bottom:1px solid #f0f0f1;font-size:14px}
        .ir-find li small{display:block;color:#646970}
        .ir-find li:hover,.ir-find li:focus{background:#f0f6fc;outline:none}
        .ir-flash{outline:3px solid #f0b849;outline-offset:3px;transition:outline-color 1.5s}
        .ir-tab-intro{max-width:1000px;font-size:14px;margin:14px 0 8px}
        .ir-bgprev{max-width:460px}
        .irpv-btns{display:flex;flex-wrap:wrap;gap:6px;margin:0 0 8px}
        .irpv-btns .button.on{background:#2271b1;border-color:#2271b1;color:#fff}
        .irpv-stage{display:flex;justify-content:center;background:#1d2327;border-radius:8px;padding:12px}
        .irpv-frame{position:relative;overflow:hidden;background:#07050d;border:6px solid #000;border-radius:22px;box-shadow:0 4px 14px rgba(0,0,0,.4)}
        .irpv-frame.phone{width:190px;aspect-ratio:9/19.5}
        .irpv-frame.tablet{width:260px;aspect-ratio:3/4;border-radius:16px}
        .irpv-frame.pc{width:100%;max-width:430px;aspect-ratio:16/9;border-radius:6px;border-width:5px}
        .irpv-img{position:absolute;inset:0;background-size:cover;background-repeat:no-repeat;filter:saturate(1.2) contrast(1.05)}
        .irpv-shade{position:absolute;inset:0;background:radial-gradient(ellipse 120% 95% at 50% 38%,var(--velo-a,rgba(20,10,46,.53)) 0%,var(--velo-b,rgba(20,10,46,.73)) 100%)}
        .ir-admin.no-velo .irpv-shade{background:linear-gradient(180deg,rgba(7,5,13,.12),rgba(7,5,13,.6))}
        .irpv-txt{position:absolute;left:0;right:0;top:22%;text-align:center;color:#fff;padding:0 10px;font-family:system-ui,sans-serif}
        .irpv-txt small{display:block;font-size:10px;letter-spacing:.12em;text-transform:uppercase;opacity:.8}
        .irpv-txt b{display:block;font-size:22px;line-height:1.1;margin-top:4px;text-shadow:0 2px 6px rgba(0,0,0,.6)}
        .irpv-frame.pc .irpv-txt b{font-size:28px}
        .ir-bgprev-d summary{cursor:pointer;color:#2271b1;margin:2px 0 8px}
        .ir-note-box{border-left:4px solid #72aee6}
        #ir-order{list-style:none;margin:8px 0;padding:0}
        @media (max-width:782px){.ir-nav2 .ir-nav-row{flex-wrap:nowrap;overflow-x:auto;padding-bottom:4px}.ir-nav2 .nav-tab{flex:none}}
        .ir-pg{background:#fff;border:1px solid #dcdcde;border-radius:6px;margin:0 0 10px;max-width:1000px}
        .ir-pg-head{display:flex;align-items:center;gap:10px;padding:10px 14px;flex-wrap:wrap}
        .ir-pg-drag{cursor:move;color:#8c8f94}
        .ir-pg-dot{width:14px;height:14px;border-radius:3px;display:inline-block}
        .ir-pg-type{color:#646970;font-size:12px}
        .ir-pg-sc{font-size:11px}
        .ir-pg-toggle{margin-left:auto}
        .ir-pg-body{border-top:1px solid #f0f0f1;padding:0 14px 10px}
        .ir-pg-ph{border:2px dashed #2271b1;height:44px;margin:0 0 10px;border-radius:6px;max-width:1000px}
        .ir-sec{display:flex;align-items:center;gap:10px;background:#fff;border:1px solid #dcdcde;border-radius:6px;padding:10px 14px;margin:0 0 8px;max-width:520px}
        .ir-sec .dashicons-menu{cursor:move;color:#8c8f94}
        .ir-texts th{width:330px;font-weight:500}
        .ir-texts input{width:100%}
        .ir-texts textarea.ir-tx-in{box-sizing:border-box;font-family:inherit;width:100%;min-height:36px;resize:vertical;overflow:hidden;line-height:1.45;padding:6px 8px;font-size:14px;white-space:pre-wrap;word-break:break-word}
        .ir-tx-bar{position:sticky;top:32px;z-index:20;background:#f0f0f1;padding:10px 0 6px;margin:0 0 8px;border-bottom:1px solid #dcdcde}
        .ir-tx-bar input[type=search]{width:100%;max-width:640px;font-size:16px;padding:8px 12px;margin-bottom:8px}
        .ir-tx-chips{display:flex;flex-wrap:wrap;gap:6px;margin:0 0 6px}
        .ir-tx-chip{border:1px solid #2271b1;background:#fff;color:#2271b1;border-radius:18px;padding:6px 12px;font-size:14px;cursor:pointer;line-height:1.2}
        .ir-tx-chip small{opacity:.7}
        .ir-tx-chip.on{background:#2271b1;color:#fff}
        .ir-tx-sub .ir-tx-chip{border-color:#8c5e00;color:#8c5e00}
        .ir-tx-sub .ir-tx-chip.on{background:#8c5e00;color:#fff}
        .ir-tx-none{color:#b32d2e;font-weight:600}
        .ir-tx-sub[hidden],.ir-tx-none[hidden]{display:none!important}
        @media (max-width:782px){.ir-tx-bar{top:46px}.ir-tx-bar .ir-tx-chips{flex-wrap:nowrap;overflow-x:auto;padding-bottom:4px}.ir-tx-chip{flex:none}.ir-texts th{width:auto;display:block;padding-bottom:0}.ir-texts td{display:block;padding-top:4px}}
      </style>

      <?php $irHomeKey = ''; foreach ($pages as $k => $p) if (($p['tipo'] ?? '') === 'home') { $irHomeKey = $k; break; } ?>
      <nav class="ir-tabs-nav ir-nav2" aria-label="Schede delle impostazioni">
        <p class="ir-nav-h">Le pagine del sito</p>
        <div class="ir-nav-row">
          <?php foreach ($pages as $k => $p) { if (!empty($p['parent']) && isset($pages[$p['parent']])) continue; echo '<a href="#p-' . esc_attr($k) . '" class="nav-tab" data-tab="p-' . esc_attr($k) . '"><span class="ir-pg-dot" style="background:' . esc_attr($p['color'] ?: '#ff2a8a') . '"></span>' . esc_html($p['nome']) . '</a>'; } ?>
          <a href="#chisono" class="nav-tab" data-tab="chisono"><span class="ir-pg-dot" style="background:#ff7ad9"></span>Chi sono</a>
        </div>
        <p class="ir-nav-h">Barra in basso</p>
        <div class="ir-nav-row">
          <a href="#anni" class="nav-tab" data-tab="anni">📅 Amarcord</a>
          <a href="#giochi" class="nav-tab" data-tab="giochi">🎮 Giochi</a>
          <a href="#diz" class="nav-tab" data-tab="diz">📖 Enciclopop</a>
        </div>
        <p class="ir-nav-h">Altro</p>
        <div class="ir-nav-row">
          <a href="#link" class="nav-tab" data-tab="link">🔗 Link e contatore</a>
          <a href="#privacy" class="nav-tab" data-tab="privacy">🍪 Privacy e cookie</a>
          <a href="#app" class="nav-tab" data-tab="app">📱 Web app</a>
          <a href="#sito" class="nav-tab" data-tab="sito">⚙️ Tutto il sito</a>
          <a href="#guida" class="nav-tab" data-tab="guida">❓ Guida</a>
        </div>
        <div class="ir-find"><input type="search" id="irFind" placeholder="🔎 Cerca un’impostazione (es. sfondo rock, voti, chiave youtube…)" autocomplete="off"><ul id="irFindRes" hidden></ul></div>
      </nav>

      <div class="ir-tab-panel" id="tab-guida">
        <div class="card">
          <h2>Come funziona</h2>
          <ol>
            <li><strong>Una scheda per ogni pagina del sito:</strong> tocca il nome della pagina in alto (Home, Hit, Rock, Italiana…, Chi sono, Amarcord, Enciclopop) e trovi tutto quello che la riguarda: sfondo, cassette dei decenni, colore, testi.</li>
            <li><strong>⚙️ Tutto il sito:</strong> grafica, caratteri, colori generali, ordine delle pagine nel menu, testi comuni a tutte le pagine, chiavi di Gemini e Discogs.</li>
            <li><strong>🔎 Cerca:</strong> scrivi una parola nella casella in alto e tocca il risultato: ti porta dritto al campo.</li>
            <li><strong>Brani:</strong> menu <em>Brani musicali</em> (non cambia niente).</li>
          </ol>
          <h3>Mettere una pagina sul sito</h3>
          <p>In WordPress crea (o apri) la pagina, inserisci un blocco <strong>Shortcode</strong> con la riga indicata accanto a ogni pagina nella scheda di quella pagina, ad esempio <code>[infinite_rhythms pagina="house"]</code>, e scrivi il suo indirizzo nel campo “Indirizzo della pagina”.</p>
          <p>Dopo ogni modifica premi <strong>Salva tutte le impostazioni</strong> in fondo. Se usi una cache, svuotala.</p>
        </div>
        <?php if (!get_option('ir_imported')) : ?>
        <div class="card" style="border-left:4px solid #2271b1">
          <h2>Importa i brani di partenza</h2>
          <p>Il plugin contiene i 600 brani che avevi già sul sito con le curiosità riscritte. Premi il pulsante una sola volta.<?php if ($count) echo ' <strong>Ci sono già ' . $count . ' brani: l’importazione li aggiungerà a quelli esistenti.</strong>'; ?></p>
          <p><button type="button" class="button button-primary button-hero" id="ir_import">Importa i 600 brani</button> <span id="ir_import_msg" style="margin-left:10px;font-weight:600"></span></p>
        </div>
        <script>
        (function(){
          var b=document.getElementById('ir_import'),m=document.getElementById('ir_import_msg'),nonce=<?php echo wp_json_encode(wp_create_nonce('ir_import')); ?>,pos=0;
          function step(off){
            var f=new FormData();f.append('action','ir_import');f.append('offset',off);f.append('_wpnonce',nonce);
            fetch(ajaxurl,{method:'POST',body:f,credentials:'same-origin'}).then(function(r){return r.json()}).then(function(r){
              if(!r.success){m.textContent='Errore: '+(r.data||'riprova');b.disabled=false;return}
              pos=r.data.done;m.textContent='Importati '+r.data.done+' di '+r.data.total+'…';
              if(r.data.done<r.data.total)step(r.data.done);else{m.textContent='Fatto! '+r.data.total+' brani importati.';setTimeout(function(){location.reload()},1200)}
            }).catch(function(){m.textContent='Connessione interrotta dopo '+pos+' brani: premi di nuovo per continuare.';b.disabled=false});
          }
          b.addEventListener('click',function(){b.disabled=true;step(pos)});
        })();
        </script>
        <?php endif; ?>
      </div>

      <form method="post" action="options.php" id="ir-form">
        <?php settings_fields('ir_settings_group'); ?>
        <?php
        // 4.26.11: impostazioni divise per PAGINA del sito (richiesta di Andrea). Ogni pagina ha la sua scheda con tutto:
        // sfondo, cassette, colori, testi. Quello che vale per tutto il sito sta in "Tutto il sito".
        // ogni pagina "figlia" (es. House Live Party) sta nella scheda della sua pagina principale, anche se è figlia di una figlia
        $irTop = function ($k) use ($pages) { $g = 0; while (!empty($pages[$k]['parent']) && isset($pages[$pages[$k]['parent']]) && $g++ < 6) $k = $pages[$k]['parent']; return $k; };
        $irKids = []; foreach ($pages as $k => $p) { $t = $irTop($k); if ($t !== $k) $irKids[$t][] = $k; }
        $irDanceTab = isset($pages['dance']) ? $irTop('dance') : ''; // la storia della Dance sta nella scheda della Dance
        $pi = 0; $irIdx = []; foreach ($pages as $k => $p) $irIdx[$k] = $pi++;
        foreach ($pages as $k => $p) : if (!empty($p['parent']) && isset($pages[$p['parent']])) continue; $isHome = ($p['tipo'] ?? '') === 'home'; ?>
        <div class="ir-tab-panel" id="tab-p-<?php echo esc_attr($k); ?>">
          <p class="ir-tab-intro">Tutto quello che riguarda la pagina <strong><?php echo esc_html($p['nome']); ?></strong>. Dopo le modifiche premi <strong>Salva</strong> in fondo.</p>
          <?php echo ir_admin_page_card($irIdx[$k], $p, $raccolte, true); foreach ($irKids[$k] ?? [] as $ck) echo ir_admin_page_card($irIdx[$ck], $pages[$ck], $raccolte, true); ?>
          <?php if ($isHome) : ?>
          <div class="card">
            <h2>Sezioni della Home</h2>
            <p>Togli la spunta per nascondere una sezione, trascina per cambiare l’ordine.</p>
            <p class="description">• <strong>Riprendi da dove eri</strong> compare solo a chi ha già ascoltato qualcosa. • <strong>Compiono gli anni</strong> si aggiorna da solo ogni anno (brani di 10, 20, 25, 30, 40, 50 anni fa, senza i Live Party). • <strong>Il giorno in musica</strong>: solo il brano e l’artista scelti da te (pagine “Il brano del giorno” e “Artista del giorno”), mai a caso; se una scaletta è vuota quella parte non compare. • <strong>Le scelte di Andrea</strong>: apri un brano e spunta ⭐ “Tra le scelte di Andrea”; se non ne spunti nessuno, la sezione non compare. • Il racconto si modifica in “Racconti”. • <strong>Il voto al sito</strong>: voti e pareri arrivano in <a href="<?php echo esc_url(admin_url('edit-comments.php?comment_status=moderated')); ?>">Commenti</a> e compaiono solo quando li approvi. • <strong>I più amati</strong>: mostra i brani con più cuori ❤️ (<a href="<?php echo esc_url(wp_nonce_url(admin_url('admin.php?page=ir-impostazioni&ir_likes_reset=1'), 'ir_likes_reset')); ?>" onclick="return confirm('Azzerare tutti i cuori?')">azzera i cuori</a>).</p>
            <div id="ir-home-secs">
              <?php $i = 0; $defs = ir_home_defs(); foreach (ir_home_sections() as $k => $on) : ?>
              <div class="ir-sec"><span class="dashicons dashicons-menu"></span>
                <input type="hidden" name="ir_home[<?php echo $i; ?>][k]" value="<?php echo esc_attr($k); ?>">
                <label><input type="hidden" name="ir_home[<?php echo $i; ?>][on]" value="0"><input type="checkbox" name="ir_home[<?php echo $i; ?>][on]" value="1" <?php checked($on); ?>> <?php echo esc_html($defs[$k]); ?></label>
              </div>
              <?php $i++; endforeach; ?>
            </div>
          </div>
        
<div class="card">
<h2>Riquadro “Chi c’è dietro Infinite Rhythms”</h2>
            <p class="description">Il primo paragrafo si vede subito, gli altri dopo “Continua a leggere”. Racconta chi sei e perché hai creato il sito.</p>
            <?php wp_editor($s['chi_sono'], 'ir_chi_sono', ['textarea_name' => 'ir_settings[chi_sono]', 'textarea_rows' => 10, 'media_buttons' => false, 'teeny' => false]); ?>
</div>
<div class="card">
<h2>Home — “Un semplice ricordo” (in coda, dopo “Continua a leggere”)</h2>
            <p><label><input type="checkbox" name="ir_settings[ricordo_on]" value="1" <?php checked($s['ricordo_on']); ?>> Mostra “Un semplice ricordo” dopo il testo di presentazione</label></p>
            <?php wp_editor($s['ricordo'], 'ir_ricordo', ['textarea_name' => 'ir_settings[ricordo]', 'textarea_rows' => 10, 'media_buttons' => false, 'teeny' => false]); ?>
</div>
          <div class="card">
            <h2>Jingle della radio</h2>
            <table class="form-table" role="presentation">
              <tr><th>Frase all’accensione</th><td><input class="large-text" name="ir_settings[jingle_text]" value="<?php echo esc_attr($s['jingle_on']); ?>"></td></tr>
              <tr><th>Frase per i decenni</th><td><input class="large-text" name="ir_settings[jingle_dec]" value="<?php echo esc_attr($s['jingle_dec']); ?>"><p class="description">{decennio} diventa “’80”, “’90”, “2000”…</p></td></tr>
              <tr><th>Frase tra un brano e l’altro</th><td><input class="large-text" name="ir_settings[jingle_mid]" value="<?php echo esc_attr($s['jingle_mid']); ?>"></td></tr>
              <tr><th>Ripeti il jingle ogni</th><td><input type="number" min="0" style="width:80px" name="ir_settings[jingle_every]" value="<?php echo esc_attr($s['jingle_every']); ?>"> brani <span class="description">(0 = solo all’accensione)</span></td></tr>
              <tr><th>File audio del jingle</th><td><input class="regular-text" type="url" id="ir_jingle_file" name="ir_settings[jingle_file]" value="<?php echo esc_attr($s['jingle_file']); ?>"> <button type="button" class="button" id="ir_jingle_btn">Scegli dalla libreria</button><p class="description">Facoltativo: MP3 breve. Se vuoto si usa la voce del dispositivo.</p></td></tr>
            </table>
          </div>
        
          <?php echo ir_admin_texts_card($texts, ['Home'], 'Testi della Home', [], ['Chi sono']); ?>
          <?php else : ?>
          <?php if ($k === $irDanceTab) : ?><div class="card">
<h2>Pagina Dance — storia</h2>
            <p><label>Titolo<br><input class="large-text" name="ir_settings[storia_titolo]" value="<?php echo esc_attr($s['storia_titolo']); ?>"></label></p>
            <p class="description">Usa “Titolo 3” (menu Paragrafo) per i sottotitoli: il primo blocco si vede subito, il resto dopo “Leggi tutta la storia”.</p>
            <?php wp_editor($s['storia'], 'ir_storia', ['textarea_name' => 'ir_settings[storia]', 'textarea_rows' => 16, 'media_buttons' => false]); ?>
</div><?php endif; ?>
          <div class="card ir-note-box"><p>📝 I testi uguali per tutte le pagine dei generi (pulsanti delle schede, “Lo sapevi che…”, cassette in alto) e il <strong>carattere</strong> del sito sono in <a href="#sito" class="ir-goto" data-tab="sito">⚙️ Tutto il sito</a>, perché valgono per tutte le pagine.</p></div>
          <?php endif; ?>
        </div>
        <?php endforeach; ?>

        <div class="ir-tab-panel" id="tab-chisono">
          <p class="ir-tab-intro">Tutto quello che riguarda la pagina <strong>Chi sono</strong>.</p>
<div class="card">
<h2 id="ir-chisono">📼 Pagina “Chi sono” — la tua storia a cassetta</h2>
            <p class="description">Questo è il testo della pagina <strong>Chi sono</strong>. Lo puoi cambiare quando vuoi, poi premi <strong>Salva</strong> in fondo. Le regole sono tre:</p>
            <ol class="description" style="margin-left:18px">
              <li><strong>Inizio:</strong> quello che scrivi prima della prima traccia compare in alto, sotto il titolo.</li>
              <li><strong>Nuova traccia:</strong> scrivi il titolo così <code>A1 · Prima di noi</code> e dal menu “Paragrafo” scegli <strong>Titolo 2</strong>. La lettera decide il lato (A = Lato A, B = Lato B), il numero l’ordine nell’elenco.</li>
              <li><strong>Frase in grande:</strong> la prima <strong>citazione</strong> di una traccia (pulsante con le virgolette “ ”) diventa la frase grande che si vede scorrendo.</li>
            </ol>
            <p class="description">L’elenco delle tracce e i minuti di lettura si aggiornano da soli. I nomi dei lati, il nastro delle generazioni e i riquadri “Perché l’ho fatto” e “Cosa ci trovi” sono più in basso in questa scheda. Se svuoti tutto e salvi, torna il testo di partenza.</p>
            <?php wp_editor($s['cs_storia'], 'ir_cs_storia', ['textarea_name' => 'ir_settings[cs_storia]', 'textarea_rows' => 22, 'media_buttons' => false, 'teeny' => false]); ?>
            <h2>Pagina “Chi sono” — la tua generazione</h2>
            <p class="description">Testo di prima (dalla 4.26.7 la pagina Chi sono usa la storia a cassetta qui sopra). Lo tengo salvato nel caso ti serva.</p>
            <?php wp_editor($s['generazione'], 'ir_generazione', ['textarea_name' => 'ir_settings[generazione]', 'textarea_rows' => 8, 'media_buttons' => false, 'teeny' => false]); ?>
            <p><label>Indirizzo della pagina Chi sono<br><input type="url" class="regular-text" name="ir_settings[cs_url]" value="<?php echo esc_attr($s['cs_url']); ?>"></label> <label><input type="checkbox" name="ir_settings[cs_menu]" value="1" <?php checked($s['cs_menu']); ?>> Mostra “Chi sono” nel menu</label></p>
</div>
          <div class="card"><h2>Foto di sfondo</h2><table class="form-table"><tr><th>Chi sono</th><td><input class="regular-text ir-bg-field" type="url" name="ir_settings[bg_cs]" value="<?php echo esc_attr($s['bg_cs']); ?>" placeholder="vuoto = come la Home"> <button type="button" class="button ir-media-btn">Scegli dalla libreria</button></td></tr><tr><th>📱 Foto per il telefono <small>(facoltativa)</small></th><td><input class="regular-text ir-bg-field" type="url" name="ir_settings[bg_cs_m]" value="<?php echo esc_attr($s['bg_cs_m']); ?>" placeholder="vuoto = la stessa foto, tagliata"> <button type="button" class="button ir-media-btn">Scegli dalla libreria</button></td></tr><tr><th>Punto da tenere</th><td><select name="ir_settings[bg_cs_pos]"><?php foreach (ir_bgpos_list() as $pk => $pl) printf('<option value="%s"%s>%s</option>', esc_attr($pk), selected($s['bg_cs_pos'], $pk, false), esc_html($pl)); ?></select></td></tr><tr><th>👀 Anteprima</th><td><?php echo ir_bgprev_html('ir_settings[bg_cs]', 'ir_settings[bg_cs_m]', 'ir_settings[bg_cs_pos]', '', 'Chi sono'); ?></td></tr></table></div>
          <?php echo ir_admin_texts_card($texts, ['Home'], 'Testi della pagina Chi sono', ['Chi sono']); ?>
        </div>

        <div class="ir-tab-panel" id="tab-anni">
          <p class="ir-tab-intro">Tutto quello che riguarda <strong>Amarcord</strong> (gli anni).</p>
          <div class="card">
            <h2>Gli anni — pillole del passato</h2>
            <p>Le pillole (cinema, TV, calcio, sport, giochi, moda…) si scrivono in <a href="<?php echo esc_url(admin_url('edit.php?post_type=ir_pillola')); ?>"><strong>Pillole del passato</strong></a> nel menu a sinistra: scegli anno e argomento e compaiono da sole nella pagina di quell’anno. La musica di ogni anno arriva in automatico dalle tue cassette.</p>
            <p><label>Indirizzo della pagina degli anni<br><input type="url" class="regular-text" name="ir_settings[anni_url]" value="<?php echo esc_attr($s['anni_url']); ?>"></label><?php if ($s['anni_url']) echo ' <a class="button" target="_blank" href="' . esc_url($s['anni_url']) . '">Apri la pagina</a>'; ?></p>
            <p>Anni mostrati: dal <input type="number" name="ir_settings[anni_da]" value="<?php echo (int) $s['anni_da']; ?>" style="width:90px"> al <input type="number" name="ir_settings[anni_a]" value="<?php echo (int) $s['anni_a']; ?>" style="width:90px"></p>
            <h2>Video automatici per le classifiche</h2>
            <p class="description">Per far ascoltare dal sito i brani della classifica serve il loro video. Il pulsante “🔎 Trova i video su YouTube” li cerca da solo e aggiunge il link a ogni riga. Serve una <strong>chiave gratuita YouTube Data API</strong>: <a href="https://console.cloud.google.com/apis/library/youtube.googleapis.com" target="_blank" rel="noopener">console.cloud.google.com</a> → crea un progetto → abilita “YouTube Data API v3” → Credenziali → Crea credenziali → Chiave API. Con la quota gratuita si cercano circa 100 brani al giorno. Controlla sempre che il video trovato sia quello giusto (meglio se ufficiale).</p>
            <p><label>Chiave YouTube Data API<br><input type="text" class="regular-text" id="ir_yt_key" name="ir_settings[yt_key]" value="<?php echo esc_attr($s['yt_key']); ?>" autocomplete="off"></label></p>
            <p><label><input type="checkbox" name="ir_settings[cmt_on]" value="1" <?php checked($s['cmt_on']); ?>> <strong>💬 Commenti di YouTube sul sito</strong>: nel lettore c’è il pulsante 💬 che mostra i commenti scritti su YouTube sotto il video. Si aggiornano da soli ogni 3 ore circa e si possono solo leggere; per scrivere c’è “Commenta su YouTube”. Usa questa stessa chiave.</label></p>
            <h2>Frase e ricordo di ogni anno</h2>
            <p class="description">La frase compare sotto il numero dell’anno; il ricordo è il tuo pensiero personale su quell’anno (♥ Il ricordo di Andrea). Lascia vuoto ciò che non vuoi mostrare.</p>
            <style>.ir-yd>summary{list-style:none;cursor:pointer;padding:4px 0}.ir-yd>summary::-webkit-details-marker{display:none}.ir-yd-btn{display:inline-block;margin-right:8px;padding:3px 12px;border:1px solid #2271b1;border-radius:4px;background:#2271b1;color:#fff;font-size:13px;line-height:1.8;vertical-align:middle}.ir-yd-c{display:none}.ir-yd[open]>summary .ir-yd-o{display:none}.ir-yd[open]>summary .ir-yd-c{display:inline}.ir-yd[open]>summary .ir-yd-btn{background:#fff;color:#2271b1}</style>
            <?php $cnt = function_exists('ir_anni_counts') ? ir_anni_counts() : []; for ($y = (int) $s['anni_da']; $y <= (int) $s['anni_a']; $y++) { $i = $s['anni_info'][$y] ?? []; ?>
              <details class="ir-yd" style="margin:6px 0;padding:6px 10px;background:#f6f7f7;border-left:4px solid <?php echo !empty($cnt[$y]) ? '#00a32a' : '#c3c4c7'; ?>"<?php echo ($y === 1981) ? ' open' : ''; ?>>
                <summary><span class="ir-yd-btn"><span class="ir-yd-o">✏️ Apri</span><span class="ir-yd-c">▲ Chiudi</span></span> <strong><?php echo $y; ?></strong> <?php echo !empty($cnt[$y]) ? '· ' . (int) $cnt[$y] . ' pillole' : '· nessuna pillola'; $mi = function_exists('ir_anni_missing') ? ir_anni_missing($y) : []; echo $mi ? ' · <em>mancano: ' . esc_html(implode(', ', $mi)) . '</em>' : ' · scaletta completa'; ?></summary>
                <p>Foto di sfondo di questo anno<br><input class="regular-text ir-bg-field" type="url" name="ir_settings[anni_info][<?php echo $y; ?>][bg]" value="<?php echo esc_attr($i['bg'] ?? ''); ?>" placeholder="vuoto = sfondo di Amarcord"> <button type="button" class="button ir-media-btn">Scegli dalla libreria</button></p>
                <p><label>Frase dell’anno<br><input type="text" class="large-text" name="ir_settings[anni_info][<?php echo $y; ?>][frase]" value="<?php echo esc_attr($i['frase'] ?? ''); ?>"></label></p>
                <p><label>Il ricordo di Andrea<br><textarea class="large-text ir-rich" id="ir_ricordo_<?php echo (int) $y; ?>" rows="5" name="ir_settings[anni_info][<?php echo $y; ?>][ricordo]"><?php echo esc_textarea($i['ricordo'] ?? ''); ?></textarea></label></p>
                <p><label>📊 Classifica dell’anno (fino a 100 righe, una per brano: <code>Artista - Titolo | nota | link YouTube</code>; nota e link facoltativi. Puoi anche incollare righe come “12. Titolo - Artista [#1]”. Per la finestra “Lo sapevi che…” aggiungi <code>| Lo sapevi: testo</code>; se non lo scrivi, dal 1965 al 1984 c’è già un testo pronto da controllare)<br><textarea class="large-text ir-hp-box" rows="8" name="ir_settings[anni_info][<?php echo $y; ?>][hp]"><?php echo esc_textarea($i['hp'] ?? ''); ?></textarea></label></p>
                <p><label>Ordine nelle righe: <select class="ir-hp-fmt" name="ir_settings[anni_info][<?php echo $y; ?>][hp_fmt]"><option value="at"<?php selected(($i['hp_fmt'] ?? 'at'), 'at'); ?>>Artista - Titolo</option><option value="ta"<?php selected(($i['hp_fmt'] ?? 'at'), 'ta'); ?>>Titolo - Artista (come Hit Parade Italia)</option></select></label>
                   <button type="button" class="button ir-yt-find">🔎 Trova i video su YouTube</button> <span class="ir-yt-status description"></span></p>
                <div class="ir-yt-found" hidden style="margin:4px 0 10px"></div>
                <p><label>Titolo della classifica <input type="text" class="regular-text" name="ir_settings[anni_info][<?php echo $y; ?>][hp_t]" value="<?php echo esc_attr($i['hp_t'] ?? ''); ?>" placeholder="Hit Parade <?php echo $y; ?>"></label>
                   <label>Fonte <input type="text" class="regular-text" name="ir_settings[anni_info][<?php echo $y; ?>][hp_fonte]" value="<?php echo esc_attr($i['hp_fonte'] ?? ''); ?>" placeholder="es. Hit Parade Italia"></label>
                   <label><input type="checkbox" name="ir_settings[anni_info][<?php echo $y; ?>][hp_num]" value="1" <?php checked(!isset($i['hp_num']) || !empty($i['hp_num'])); ?>> Mostra le posizioni (1, 2, 3…) — togli la spunta per una lista di “numeri uno”</label></p>
                <p class="description">I brani della classifica già presenti nelle tue cassette si ascoltano direttamente; per gli altri puoi aggiungere il link YouTube ufficiale, altrimenti compare “Cerca su YouTube”.</p>
                <p><a class="button" href="<?php echo esc_url(admin_url('post-new.php?post_type=ir_pillola&anno=' . $y)); ?>">+ Aggiungi una pillola del <?php echo $y; ?></a></p>
              </details>
            <?php } ?>
          </div>
          <script>
          (function(){
            /* 🔎 Trova i video su YouTube (numeri uno): per ogni riga senza link cerca il video ufficiale con l'audio migliore,
               solo video che si vedono dentro il sito (incorporabili, non vietati ai minori, non bloccati in Italia). */
            function vid(s){var m=String(s).match(/(?:v=|youtu\.be\/|embed\/|shorts\/)([A-Za-z0-9_-]{11})/);return m?m[1]:'';}
            function nrm(x){return String(x||'').toLowerCase().normalize('NFD').replace(/[̀-ͯ]/g,'').replace(/&amp;/g,'&').replace(/[^a-z0-9]+/g,' ').trim()}
            function h(x){return String(x==null?'':x).replace(/[&<>"]/g,function(c){return {'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;'}[c]})}
            function dur(iso){var m=String(iso||'').match(/PT(?:(\d+)H)?(?:(\d+)M)?(?:(\d+)S)?/);return m?(+m[1]||0)*3600+(+m[2]||0)*60+(+m[3]||0):0}
            var BAD=/\b(lyric|lyrics|testo|karaoke|cover|reaction|tutorial|lesson|instrumental|8d|slowed|sped up|nightcore|1 hour|10 hours|fan ?made|tribute|medley|mashup|bass boosted)\b/;
            function pick(items,artist,title){
              var na=nrm(artist).replace(/\b(feat|ft|featuring)\b.*$/,'').trim(), nt=nrm(title.replace(/[\(\[].*?[\)\]]/g,''));
              var out=items.map(function(it){
                var sn=it.snippet||{}, cd=it.contentDetails||{}, st=it.status||{}, T=nrm(sn.title), C=nrm(sn.channelTitle), d=dur(cd.duration), sc=0;
                if(st.embeddable===false) return null;
                if(cd.contentRating&&cd.contentRating.ytRating==='ytAgeRestricted') return null;
                var rr=cd.regionRestriction; if(rr&&((rr.blocked||[]).indexOf('IT')>=0||(rr.allowed&&rr.allowed.indexOf('IT')<0))) return null;
                var words=nt.split(' ').filter(function(w){return w.length>1}), hit=words.filter(function(w){return T.indexOf(w)>=0}).length;
                if(words.length&&hit<Math.ceil(words.length*0.6)) sc-=60; else sc+=25;
                var vevo=/vevo$/.test(C.replace(/ /g,'')), topic=/ topic$/.test(C), own=na&&(C.replace(/ /g,'').indexOf(na.replace(/ /g,''))>=0);
                var offT=/\b(official (music )?video|official videoclip|videoclip ufficiale|video ufficiale|official hd video|official clip)\b/.test(T);
                if(vevo) sc+=45; else if(own&&!topic) sc+=40;
                if(offT) sc+=30; if(topic) sc+=5; if(na&&T.indexOf(na)>=0) sc+=10;
                if(BAD.test(T)) sc-=70;
                if(/\blive\b|\bconcert|\bdal vivo\b/.test(T)) sc-=30;
                if(/\bremix\b|\brework\b|\bbootleg\b/.test(T)) sc-=25;
                if(d&&d<90) sc-=40; if(d>15*60) sc-=30;
                var views=+((it.statistics||{}).viewCount)||0; sc+=Math.min(30,Math.round(Math.log10(views+1)*3.3));
                if(cd.definition==='hd') sc+=5;
                if((vevo||own||topic)&&/\b(remaster|remastered|remasterizzato)\b/.test(T)) sc+=6;
                if(!vevo&&!own&&!topic&&!offT) sc-=8;
                return {id:it.id,t:sn.title,c:sn.channelTitle,sc:sc,off:vevo||own||offT||topic};
              }).filter(Boolean).sort(function(a,b){return (b.off-a.off)||(b.sc-a.sc)});
              return out.length&&out[0].sc>-30?out[0]:null;
            }
            document.addEventListener('click',function(e){
              var b=e.target.closest('.ir-yt-find'); if(!b) return; e.preventDefault();
              var det=b.closest('details'), box=det.querySelector('.ir-hp-box'), st=b.parentNode.querySelector('.ir-yt-status'), fl=det.querySelector('.ir-yt-found'), key=(document.getElementById('ir_yt_key')||{}).value||'';
              var ta=(det.querySelector('.ir-hp-fmt')||{}).value==='ta';
              if(!key){ st.textContent='Inserisci prima la chiave YouTube Data API qui sopra.'; return; }
              var lines=box.value.split(/\r?\n/), todo=[];
              lines.forEach(function(l,i){ if(l.trim() && !vid(l)) todo.push(i); });
              if(!todo.length){ st.textContent='Tutte le righe hanno già un video.'; return; }
              b.disabled=true; var done=0, found=0, list=[], B='https://www.googleapis.com/youtube/v3/';
              function finish(msg){ b.disabled=false; box.value=lines.join('\n'); st.textContent=msg;
                if(list.length){ fl.innerHTML='<p style="margin:0 0 4px"><strong>Controlla i video trovati</strong> (tocca ▶ per guardarlo; se non è quello giusto cancella il link dalla riga):</p>'+list.map(function(x){return '<div style="display:flex;gap:8px;align-items:center;margin:3px 0"><img src="https://i.ytimg.com/vi/'+x.id+'/default.jpg" alt="" width="60" height="45" style="flex:none;border-radius:3px"><span style="flex:1;min-width:0;font-size:12px"><b>'+h(x.q)+'</b><br>'+h(x.t)+' · '+h(x.c)+(x.off?' ✔':' <em>(non sicuramente ufficiale)</em>')+'</span><a class="button" href="https://www.youtube.com/watch?v='+x.id+'" target="_blank" rel="noopener">▶</a></div>';}).join(''); fl.hidden=false; } }
              (function next(){
                if(!todo.length){ finish('Fatto: trovati '+found+' video su '+done+'. Controllali e premi “Salva tutte le impostazioni”.'); return; }
                var i=todo.shift(), q=lines[i].split('|')[0].replace(/^\s*\d{1,3}\s*(?:[.)\-–:]\s+|\s+(?=[A-ZÀ-Ý]))/,'').replace(/\[[^\]]*\]/g,'').trim();
                var at=q.split(/\s+[-–—]\s+/), title=ta?at[0]:(at[1]||at[0]), artist=ta?(at[1]||''):at[0];
                st.textContent='Cerco '+(done+1)+' di '+(done+todo.length+1)+': '+q+'…';
                fetch(B+'search?part=snippet&type=video&videoEmbeddable=true&maxResults=8&regionCode=IT&q='+encodeURIComponent(artist+' '+title+' official')+'&key='+encodeURIComponent(key))
                  .then(function(r){return r.json();}).then(function(r){
                    if(r.error) throw r.error;
                    var ids=(r.items||[]).map(function(x){return x.id&&x.id.videoId}).filter(Boolean);
                    if(!ids.length) return null;
                    return fetch(B+'videos?part=snippet,contentDetails,status,statistics&id='+ids.join(',')+'&key='+encodeURIComponent(key)).then(function(r){return r.json()}).then(function(v){ if(v.error) throw v.error; return pick(v.items||[],artist,title); });
                  }).then(function(best){
                    done++;
                    if(best){ lines[i]=lines[i].replace(/\s+$/,'')+' | https://youtu.be/'+best.id; found++; best.q=q; list.push(best); }
                    box.value=lines.join('\n'); setTimeout(next,150);
                  }).catch(function(er){
                    if(er&&er.code){ todo=[]; var why=(er.errors&&er.errors[0]&&er.errors[0].reason)||''; finish(/quota/i.test(why)?'Ricerche gratuite di YouTube finite per oggi: riprova domani dopo le 9 (i video trovati finora restano).':'YouTube ha risposto: '+(er.message||er.code)); return; }
                    done++; setTimeout(next,300);
                  });
              })();
            });
          })();
          </script>
        
          <div class="card"><h2>Foto di sfondo</h2><table class="form-table"><tr><th>Amarcord (elenco degli anni)</th><td><input class="regular-text ir-bg-field" type="url" name="ir_settings[bg_anni]" value="<?php echo esc_attr($s['bg_anni']); ?>" placeholder="vuoto = come la Home"> <button type="button" class="button ir-media-btn">Scegli dalla libreria</button></td></tr><tr><th>📱 Foto per il telefono <small>(facoltativa)</small></th><td><input class="regular-text ir-bg-field" type="url" name="ir_settings[bg_anni_m]" value="<?php echo esc_attr($s['bg_anni_m']); ?>" placeholder="vuoto = la stessa foto, tagliata"> <button type="button" class="button ir-media-btn">Scegli dalla libreria</button></td></tr><tr><th>Punto da tenere</th><td><select name="ir_settings[bg_anni_pos]"><?php foreach (ir_bgpos_list() as $pk => $pl) printf('<option value="%s"%s>%s</option>', esc_attr($pk), selected($s['bg_anni_pos'], $pk, false), esc_html($pl)); ?></select></td></tr><tr><th>👀 Anteprima</th><td><?php echo ir_bgprev_html('ir_settings[bg_anni]', 'ir_settings[bg_anni_m]', 'ir_settings[bg_anni_pos]', '', 'Amarcord (elenco degli anni)'); ?></td></tr></table></div>
          <?php echo ir_admin_texts_card($texts, ['Gli anni'], 'Testi di Amarcord'); ?>
        </div>

        <div class="ir-tab-panel" id="tab-giochi">
          <p class="ir-tab-intro">Tutto quello che riguarda la pagina <strong>Giochi</strong>. Il primo gioco è <strong>“Chi canta?”</strong>: usa da solo le tue canzoni che hanno video e artista (le sigle dei Cartoni no).</p>
          <div class="card"><h2>🎮 Il quiz</h2>
            <p class="description">Tre livelli: <strong>Facile</strong> (chi canta), <strong>Medio</strong> (chi canta + anno), <strong>Difficile</strong> (tutto mischiato: anno, numeri uno di Amarcord, quale è uscita prima, biografie degli artisti, curiosità dei brani, cartoni dalla trama). Le domande si creano da sole dai tuoi brani con video.</p>
            <p><label>Secondi per rispondere — Facile <input type="number" min="5" max="60" name="ir_settings[gq_sec1]" value="<?php echo (int) $s['gq_sec1']; ?>" style="width:70px"></label>
            <label>Medio <input type="number" min="5" max="60" name="ir_settings[gq_sec2]" value="<?php echo (int) $s['gq_sec2']; ?>" style="width:70px"></label>
            <label>Difficile <input type="number" min="5" max="60" name="ir_settings[gq_sec3]" value="<?php echo (int) $s['gq_sec3']; ?>" style="width:70px"></label></p>
            <p><label>Numero di domande già scelto quando si apre la pagina <select name="ir_settings[gq_n]"><?php foreach ([5, 10, 15, 20] as $qn) printf('<option value="%d"%s>%d</option>', $qn, selected((int) $s['gq_n'], $qn, false), $qn); ?></select></label></p>
            <p class="description">Punti: giusta = da 50 a 100 secondo la velocità, × livello (1 / 1,5 / 2), doppi con la combo (dalla 3ª giusta di fila); +50 × livello per ogni aiuto non usato. Il tempo lo conta il sito, non il telefono.</p>
            <p><label>Indirizzo della pagina<br><input type="url" class="regular-text" name="ir_settings[giochi_url]" value="<?php echo esc_attr($s['giochi_url']); ?>"></label><?php if ($s['giochi_url']) echo ' <a class="button" target="_blank" href="' . esc_url($s['giochi_url']) . '">Apri la pagina</a>'; ?></p>
            <p class="description">Se l’indirizzo è vuoto, nella barra in basso “Giochi” resta grigio con la scritta “presto”. I campioni in Home si accendono e spengono da Home → Sezioni della Home.</p>
          </div>
          <div class="card"><h2>🏆 Classifica</h2>
            <p class="description">Una classifica per livello (Facile, Medio, Difficile), con “Questa settimana” e “Di sempre”. Chi gioca sceglie un soprannome: il sito blocca da solo parolacce, insulti e indirizzi web. Nessun premio in palio.</p>
            <p><label>Altre parole da bloccare nei nomi (separate da virgola)<br><textarea class="large-text" rows="2" name="ir_settings[gq_bad]"><?php echo esc_textarea($s['gq_bad']); ?></textarea></label></p>
            <h3>Nomi in classifica e campioni</h3>
            <?php echo function_exists('ir_gq_admin_board_html') ? ir_gq_admin_board_html() : ''; ?>
            <?php echo function_exists('ir_fg_admin_html') ? ir_fg_admin_html() : ''; ?>
            <?php echo function_exists('ir_fs_admin_html') ? ir_fs_admin_html() : ''; ?>
            <?php echo function_exists('ir_us_admin_html') ? ir_us_admin_html() : ''; ?>
          </div>
          <div class="card"><h2>Foto di sfondo</h2><table class="form-table"><tr><th>Giochi</th><td><input class="regular-text ir-bg-field" type="url" name="ir_settings[bg_gq]" value="<?php echo esc_attr($s['bg_gq']); ?>" placeholder="vuoto = come la Home"> <button type="button" class="button ir-media-btn">Scegli dalla libreria</button></td></tr><tr><th>📱 Foto per il telefono <small>(facoltativa)</small></th><td><input class="regular-text ir-bg-field" type="url" name="ir_settings[bg_gq_m]" value="<?php echo esc_attr($s['bg_gq_m']); ?>" placeholder="vuoto = la stessa foto, tagliata"> <button type="button" class="button ir-media-btn">Scegli dalla libreria</button></td></tr><tr><th>Punto da tenere</th><td><select name="ir_settings[bg_gq_pos]"><?php foreach (ir_bgpos_list() as $pk => $pl) printf('<option value="%s"%s>%s</option>', esc_attr($pk), selected($s['bg_gq_pos'], $pk, false), esc_html($pl)); ?></select></td></tr><tr><th>👀 Anteprima</th><td><?php echo ir_bgprev_html('ir_settings[bg_gq]', 'ir_settings[bg_gq_m]', 'ir_settings[bg_gq_pos]', '', 'Giochi'); ?></td></tr></table></div>
          <?php echo ir_admin_texts_card($texts, ['Giochi'], 'Testi dei Giochi'); ?>
          <?php echo ir_admin_texts_card($texts, ['Fuga dagli anni 80'], 'Testi di Fuga dagli anni \'80'); ?>
          <?php echo ir_admin_texts_card($texts, ['Festa in garage'], 'Testi della Festa in garage'); ?>
          <?php echo ir_admin_texts_card($texts, ['Quanti ne hai usati'], 'Testi di Quanti ne hai usati'); ?>
        </div>

        <div class="ir-tab-panel" id="tab-diz">
          <p class="ir-tab-intro">Tutto quello che riguarda l’<strong>Enciclopop</strong> (la pagina che prima si chiamava Dizionario).</p>
<div class="card">
<h2>Enciclopop</h2>
            <p class="description">Una parola per riga, divisa in quattro parti dalla sbarra <code>|</code>:<br><code>Parola | anni | spiegazione | Generazione: nota</code><br>Esempio: <code>Walkman | 1979 – anni ’90 | Il lettore di cassette portatile… | Generazione X: lo ha avuto da ragazzino…</code><br>Gli anni servono anche per i pulsanti dei decenni sulla pagina. Va bene anche la forma corta <code>Parola: spiegazione</code>. La pagina si aggiorna da sola.</p>
            <textarea class="large-text" rows="18" name="ir_settings[dizionario]"><?php echo esc_textarea($s['dizionario']); ?></textarea>
            <p><label>Indirizzo della pagina<br><input type="url" class="regular-text" name="ir_settings[diz_url]" value="<?php echo esc_attr($s['diz_url']); ?>"></label><?php if ($s['diz_url']) echo ' <a class="button" target="_blank" href="' . esc_url($s['diz_url']) . '">Apri la pagina</a>'; ?></p>
</div>
          <div class="card"><h2>📜 Il racconto “C’era un tempo”</h2>
            <p class="description">Il testo che si apre con il pulsante in cima alla pagina dell’Enciclopop. Usa “Titolo 2” per i titoletti. Il nome del pulsante si cambia più in basso, in “Testi del Dizionario”. Se svuoti tutto torna il racconto di partenza.</p>
            <?php wp_editor($s['diz_storia'], 'ir_diz_storia', ['textarea_name' => 'ir_settings[diz_storia]', 'textarea_rows' => 16, 'media_buttons' => false, 'teeny' => false]); ?>
          </div>
          <div class="card ir-dzf-card"><h2>📷 Foto delle parole</h2>
            <p class="description">Per ogni parola puoi mettere una foto (per esempio una musicassetta vera). Tocca <strong>Scegli dalla libreria</strong>, carica o scegli la foto e poi salva. Alcune parole hanno già una foto messa dal plugin (da Wikimedia Commons, con il nome dell’autore): lascia il campo vuoto per tenerla, oppure tocca <strong>Nessuna foto</strong> per avere solo il disegno. Usa solo foto tue o con licenza libera.</p>
            <?php $dzf = (array) ($s['diz_foto'] ?? []); foreach (ir_diz_parse($s['dizionario']) as $e) { $k = ir_diz_key($e['w']); $u = (string) ($dzf[$k] ?? ''); $cur = ir_diz_foto($e['w']); $th = $cur ? $cur['url'] : ''; ?>
            <div class="ir-dzf-row"><span class="ir-dzf-th"<?php if ($th) echo ' style="background-image:url(' . esc_url($th) . ')"'; ?>></span><div class="ir-dzf-in"><b><?php echo esc_html($e['w']); ?></b><div><input class="regular-text ir-bg-field ir-dzf-url" type="text" name="ir_settings[diz_foto][<?php echo esc_attr($k); ?>]" value="<?php echo esc_attr($u); ?>" placeholder="<?php echo $u === '' && $cur ? 'foto del plugin' : 'nessuna foto'; ?>"> <button type="button" class="button ir-media-btn">Scegli dalla libreria</button> <button type="button" class="button-link ir-dzf-x">Nessuna foto</button><?php if ($u === '' && $cur && $cur['cred']) echo '<br><small>Foto del plugin: ' . esc_html($cur['cred']) . '</small>'; ?></div></div></div>
            <?php } ?>
            <style>.ir-dzf-row{display:flex;gap:12px;align-items:center;padding:10px 0;border-top:1px solid #eee}.ir-dzf-th{flex:none;width:56px;height:56px;border-radius:8px;background:#f0f0f1 center/cover no-repeat;border:1px solid #dcdcde}.ir-dzf-in{flex:1;min-width:0}.ir-dzf-in b{display:block;margin:0 0 4px}.ir-dzf-in input{max-width:100%}@media (max-width:760px){.ir-dzf-in input{width:100%;margin:0 0 6px}}</style>
            <script>jQuery(function($){$(document).on('input change','.ir-dzf-url',function(){var v=this.value.trim(),r=$(this).closest('.ir-dzf-row');if(v&&v!=='none')r.find('.ir-dzf-th').css('background-image','url("'+v.replace(/"/g,'')+'")');if(v==='none')r.find('.ir-dzf-th').css('background-image','none');});$(document).on('click','.ir-dzf-x',function(e){e.preventDefault();$(this).closest('.ir-dzf-row').find('.ir-dzf-url').val('none').trigger('change');});});</script>
          </div>
          <div class="card"><h2>Foto di sfondo</h2><table class="form-table"><tr><th>Enciclopop</th><td><input class="regular-text ir-bg-field" type="url" name="ir_settings[bg_diz]" value="<?php echo esc_attr($s['bg_diz']); ?>" placeholder="vuoto = come la Home"> <button type="button" class="button ir-media-btn">Scegli dalla libreria</button></td></tr><tr><th>📱 Foto per il telefono <small>(facoltativa)</small></th><td><input class="regular-text ir-bg-field" type="url" name="ir_settings[bg_diz_m]" value="<?php echo esc_attr($s['bg_diz_m']); ?>" placeholder="vuoto = la stessa foto, tagliata"> <button type="button" class="button ir-media-btn">Scegli dalla libreria</button></td></tr><tr><th>Punto da tenere</th><td><select name="ir_settings[bg_diz_pos]"><?php foreach (ir_bgpos_list() as $pk => $pl) printf('<option value="%s"%s>%s</option>', esc_attr($pk), selected($s['bg_diz_pos'], $pk, false), esc_html($pl)); ?></select></td></tr><tr><th>👀 Anteprima</th><td><?php echo ir_bgprev_html('ir_settings[bg_diz]', 'ir_settings[bg_diz_m]', 'ir_settings[bg_diz_pos]', '', 'Dizionario'); ?></td></tr></table></div>
          <?php echo ir_admin_texts_card($texts, ['Dizionario del passato'], 'Testi dell’Enciclopop'); ?>
        </div>

        <div class="ir-tab-panel" id="tab-link">
          <div class="card">
            <h2>Link</h2>
            <p><label>Canale YouTube<br><input type="url" class="regular-text" name="ir_settings[youtube]" value="<?php echo esc_attr($s['youtube']); ?>"></label></p>
            <p><label>Donazioni PayPal<br><input type="url" class="regular-text" name="ir_settings[paypal]" value="<?php echo esc_attr($s['paypal']); ?>"></label></p>
            <p><label>Immagine del logo PayPal (facoltativa: se vuota compare la scritta PayPal nei suoi colori)<br><input type="url" class="regular-text ir-any-field" name="ir_settings[paypal_logo]" value="<?php echo esc_attr($s['paypal_logo']); ?>"></label> <button type="button" class="button ir-media-any">Scegli dalla libreria</button></p>
            <h2>Contatore visite</h2>
            <p>Visitatori contati finora: <strong><?php echo (int) ($c['total'] ?? 0); ?></strong> · pagine viste: <strong><?php echo (int) ($c['views'] ?? 0); ?></strong></p>
            <p><label>Parti da questo numero (per continuare il vecchio contatore):<br><input type="number" min="0" name="ir_settings[counter_start]" value="<?php echo esc_attr($s['counter_start']); ?>" style="width:160px"></label></p>
            <p><label><input type="checkbox" name="ir_settings[cnt_show]" value="1"<?php checked(!empty($s['cnt_show'])); ?>> Mostra il contatore sul sito, in fondo alle pagine (se è spento il contatore continua a contare, lo vedi solo qui e nella Panoramica)</label></p>
            <p><label><input type="checkbox" name="ir_settings[reset_counter]" value="1"> Azzera il contatore al salvataggio</label></p>
          </div>
        
        </div>

        <div class="ir-tab-panel" id="tab-privacy">
          <div class="card">
            <h2>Informativa privacy e cookie</h2>
            <p>La pagina <strong>Privacy e cookie policy</strong> si crea da sola con lo shortcode <code>[infinite_rhythms_privacy]</code> e si aggiorna in automatico con i dati qui sotto. Il link compare in fondo a tutte le pagine.</p>
            <p><label>Titolare (il tuo nome e cognome)<br><input type="text" class="regular-text" name="ir_settings[titolare]" value="<?php echo esc_attr($s['titolare']); ?>"></label></p>
            <p><label>Email per le richieste privacy <strong>(obbligatoria)</strong><br><input type="email" class="regular-text" name="ir_settings[email]" value="<?php echo esc_attr($s['email']); ?>" placeholder="es. infiniterhythms@gmail.com"></label><br><span class="description">Comparirà nell’informativa, protetta dai programmi che raccolgono indirizzi. Puoi usare un indirizzo creato apposta per il sito.</span></p>
            <p><label>Indirizzo della pagina privacy<br><input type="url" class="regular-text" name="ir_settings[privacy_url]" value="<?php echo esc_attr($s['privacy_url']); ?>"></label><?php if ($s['privacy_url']) echo ' <a class="button" target="_blank" href="' . esc_url($s['privacy_url']) . '">Apri la pagina</a>'; ?></p>
            <p><label>Informazioni aggiuntive (facoltative, es. se aggiungi altri servizi)<br><textarea name="ir_settings[privacy_extra]" id="ir_privacy_extra" rows="6" class="large-text ir-rich"><?php echo esc_textarea($s['privacy_extra']); ?></textarea></label></p>
            <h2>Banner per YouTube</h2>
            <p><label><input type="checkbox" name="ir_settings[privacy_on]" value="1" <?php checked($s['privacy_on']); ?>> Chiedi il consenso prima di caricare YouTube <strong>(consigliato: lascialo acceso)</strong></label></p>
            <p class="description">Il banner compare alla prima visita, con i pulsanti “Accetta” e “Rifiuta” della stessa importanza, come chiede il Garante. Se il visitatore rifiuta, il sito funziona ma la musica non parte; se poi preme Play, il banner gli chiede di nuovo il permesso. La scelta dura 6 mesi. I testi del banner si cambiano in qui sotto, in “Testi del banner e della privacy”.</p>
            <h2>Caratteri del sito</h2>
            <?php $fu = ir_fonts_url(); $retry = wp_nonce_url(admin_url('admin.php?page=ir-impostazioni&ir_fonts_retry=1'), 'ir_fonts_retry'); ?>
            <p><?php if ($fu && ir_fonts_stale()) $fu = ''; echo $fu ? '✅ Tutti i caratteri (anche quelli del gioco, Press Start 2P e VT323) sono ospitati sul tuo sito: i visitatori non si collegano a Google Fonts.' : '⚠️ I caratteri (anche quelli nuovi della grafica Cameretta) non sono ancora tutti sul tuo sito' . (get_option('ir_fonts_err') ? ' (' . esc_html(get_option('ir_fonts_err')) . ')' : '') . '. Nel frattempo il sito usa caratteri di sistema.'; ?> <a class="button" href="<?php echo esc_url($retry); ?>"><?php echo $fu ? 'Scarica di nuovo' : 'Scarica adesso'; ?></a></p>
          </div>
        
          <div class="card"><h2>Foto di sfondo</h2><table class="form-table"><tr><th>Privacy e cookie</th><td><input class="regular-text ir-bg-field" type="url" name="ir_settings[bg_privacy]" value="<?php echo esc_attr($s['bg_privacy']); ?>" placeholder="vuoto = come la Home"> <button type="button" class="button ir-media-btn">Scegli dalla libreria</button></td></tr><tr><th>📱 Foto per il telefono <small>(facoltativa)</small></th><td><input class="regular-text ir-bg-field" type="url" name="ir_settings[bg_privacy_m]" value="<?php echo esc_attr($s['bg_privacy_m']); ?>" placeholder="vuoto = la stessa foto, tagliata"> <button type="button" class="button ir-media-btn">Scegli dalla libreria</button></td></tr><tr><th>Punto da tenere</th><td><select name="ir_settings[bg_privacy_pos]"><?php foreach (ir_bgpos_list() as $pk => $pl) printf('<option value="%s"%s>%s</option>', esc_attr($pk), selected($s['bg_privacy_pos'], $pk, false), esc_html($pl)); ?></select></td></tr><tr><th>👀 Anteprima</th><td><?php echo ir_bgprev_html('ir_settings[bg_privacy]', 'ir_settings[bg_privacy_m]', 'ir_settings[bg_privacy_pos]', '', 'Privacy e cookie'); ?></td></tr></table></div>
          <?php echo ir_admin_texts_card($texts, ['Privacy e cookie'], 'Testi del banner e della privacy'); ?>
        </div>

        <div class="ir-tab-panel" id="tab-app">
          <div class="card">
            <h2>Web app (si installa sul telefono come un’app)</h2>
            <p><label><input type="checkbox" name="ir_settings[app_on]" value="1" <?php checked($s['app_on']); ?>> Attiva la web app</label></p>
            <p><label>Nome dell’app<br><input type="text" class="regular-text" name="ir_settings[app_name]" value="<?php echo esc_attr($s['app_name']); ?>"></label></p>
            <p><label>Nome breve (sotto l’icona, max 12-15 lettere)<br><input type="text" class="regular-text" maxlength="15" name="ir_settings[app_short]" value="<?php echo esc_attr($s['app_short']); ?>"></label></p>
            <?php $ic = ir_app_icons(); ?>
            <p><img id="irAppIconPrev" src="<?php echo esc_url($ic['512']); ?>" alt="" style="width:96px;height:96px;border-radius:20px;background:#070708;object-fit:contain"></p>
            <p><label>Icona personalizzata (facoltativa: va bene anche JPG o non quadrata, il sito prepara da solo tutte le misure; meglio se almeno 512×512 pixel)<br><input type="url" class="regular-text ir-any-field" name="ir_settings[app_icon]" value="<?php echo esc_attr($s['app_icon']); ?>" placeholder="Lascia vuoto per usare il logo del sito, trasparente"></label> <button type="button" class="button ir-media-any">Scegli dalla libreria</button></p>
            <p class="description">Dopo aver scelto l’immagine premi <strong>Salva</strong> in fondo: l’anteprima qui sopra deve mostrare il nuovo logo.</p>
            <h2>Il link da mandare</h2>
            <p>Chi lo apre trova il pulsante “Installa l’app” o, su iPhone, i passaggi da seguire.<br><a href="<?php echo esc_url(ir_ap_url()); ?>" target="_blank" rel="noopener" style="font-size:16px;font-weight:700"><?php echo esc_html(ir_br_label('app')); ?></a> <button type="button" class="button" onclick="var b=this;navigator.clipboard.writeText('<?php echo esc_js(ir_ap_url()); ?>').then(function(){b.textContent='✅ Copiato'})">📋 Copia il link</button></p>
            <h2>Come la installano i tuoi amici</h2>
            <ul style="list-style:disc;padding-left:20px">
              <li><strong>Android (Chrome):</strong> in fondo a ogni pagina compare il pulsante “Installa l’app”. In alternativa: menu ⋮ → “Installa app” (o “Aggiungi a schermata Home”).</li>
              <li><strong>iPhone / iPad (Safari):</strong> il pulsante “Installa l’app” mostra le istruzioni: Condividi → “Aggiungi alla schermata Home” → Aggiungi.</li>
              <li><strong>Computer (Chrome o Edge):</strong> pulsante “Installa l’app” in fondo alla pagina, oppure l’icona di installazione nella barra degli indirizzi.</li>
            </ul>
            <p class="description">L’app si aggiorna da sola quando cambi il sito. Serve internet per la musica (arriva da YouTube); senza connessione mostra un avviso “Sei offline”.</p>
          </div>
        
          <?php echo ir_admin_texts_card($texts, ['Web app'], 'Testi della web app'); ?>
        </div>

        <div class="ir-tab-panel" id="tab-sito">
          <p class="ir-tab-intro">Qui c’è quello che vale per <strong>tutto il sito</strong>: grafica, caratteri, colori, ordine delle pagine nel menu, testi comuni e chiavi dei servizi.</p>
          <?php $mio = get_option('ir_stile_mio'); $nonce = wp_create_nonce('ir_stile'); $ap = admin_url('admin-post.php?_wpnonce=' . $nonce . '&action='); $tn = ir_temi(); ?>
          <div class="card" id="irStileMio">
            <h2>💾 Il mio stile · 🎄 Natale</h2>
            <?php if (!empty($_GET['ir_stile'])) echo '<p style="padding:8px 12px;background:#edfaef;border-left:4px solid #00a32a">' . esc_html(['salvato' => 'Stile salvato.', 'tornato' => 'Fatto: il sito è tornato al tuo stile.', 'natale' => 'Buone feste! Il tema di Natale è attivo.'][sanitize_key($_GET['ir_stile'])] ?? 'Fatto.') . '</p>'; ?>
            <p class="description">Salva com'è il sito adesso (tema, caratteri ed effetto): se poi cambi, con un tocco torna tale e quale. Il tema di <strong>Natale</strong> salva da solo il tuo stile prima di partire.</p>
            <p><?php echo $mio ? 'Stile salvato: <strong>' . esc_html(($tn[$mio['tema']]['nome'] ?? $mio['tema']) . ' · ' . (ir_font_presets()[$mio['font']]['nome'] ?? $mio['font']) . ' · ' . (ir_effetti()[$mio['fx']][0] ?? $mio['fx'])) . '</strong> (' . esc_html(wp_date('j/n/Y H:i', (int) $mio['t'])) . ')' : 'Nessuno stile salvato per ora.'; ?></p>
            <p style="display:flex;flex-wrap:wrap;gap:8px">
              <a class="button button-primary" href="<?php echo esc_url($ap . 'ir_stile_salva'); ?>">💾 Salva lo stile di adesso</a>
              <?php if (ir_tema() !== 'natale') : ?><a class="button" style="background:#b3122e;border-color:#8a0e23;color:#fff" href="<?php echo esc_url($ap . 'ir_stile_natale'); ?>">🎄 Attiva il tema di Natale</a><?php endif; ?>
              <?php if ($mio) : ?><a class="button" href="<?php echo esc_url($ap . 'ir_stile_torna'); ?>">↩ Torna all'originale</a><?php endif; ?>
            </p>
          </div>
          <div class="card" id="irTemaCard">
            <h2>🎨 Tema rapido (colori + caratteri)</h2>
            <p class="description">Un tocco e cambi colori e caratteri di tutto il sito (grafica <strong>Club</strong>). Scegli, premi <strong>Salva</strong> in fondo e ricarica il sito. Se poi vuoi cambiare solo i caratteri, lo fai più sotto in <em>Caratteri del sito</em>.</p>
            <?php $tm = ir_tema(); $fps = ir_font_presets(); ?>
            <div style="display:grid;grid-template-columns:repeat(auto-fill,minmax(230px,1fr));gap:10px">
            <?php foreach (ir_temi() as $tk => $tv) : $f = $fps[$tv['font']] ?? reset($fps); ?>
              <label style="display:block;padding:12px;border-radius:10px;background:#0b0b0d;color:#f4f1ea;cursor:pointer;border:2px solid <?php echo $tm === $tk ? esc_attr($tv['a']) : '#2a2a2e'; ?>">
                <input type="radio" name="ir_tema" value="<?php echo esc_attr($tk); ?>" <?php checked($tm, $tk); ?>>
                <strong style="color:#fff"><?php echo esc_html($tv['nome']); ?></strong><?php if (!empty($tv['nuovo'])) echo ' <span style="font-size:10px;padding:2px 6px;border-radius:6px;background:' . esc_attr($tv['a']) . ';color:' . esc_attr($tv['on']) . '">NUOVO</span>'; ?>
                <span style="display:flex;gap:6px;margin:10px 0 8px"><?php foreach (['g1', 'a', 'ad', 'a2'] as $ck) echo '<i style="width:26px;height:26px;border-radius:50%;display:block;background:' . esc_attr($tv[$ck]) . ';box-shadow:0 0 0 1px rgba(255,255,255,.15)"></i>'; ?></span>
                <?php if (!empty($f['script'])) echo '<span style="display:block;font-family:' . esc_attr($f['script']) . ';font-size:24px;line-height:1;color:' . esc_attr($tv['a']) . ';transform:rotate(-5deg);margin:2px 0 -6px">Infinite</span>'; ?>
                <span style="display:block;font-family:<?php echo esc_attr($f['display']); ?>;font-size:20px;line-height:1.1;<?php echo $tv['font'] === 'bebas' ? 'text-transform:uppercase;' : ''; ?>color:<?php echo esc_attr($tv['a2']); ?>">Infinite Rhythms</span>
                <span style="display:inline-block;margin-top:8px;padding:5px 12px;border-radius:999px;font-size:12px;font-weight:700;color:<?php echo esc_attr($tv['on']); ?>;background:linear-gradient(180deg,<?php echo esc_attr($tv['g1'] . ',' . $tv['a'] . ' 55%,' . $tv['ad']); ?>)">Ascolta</span>
                <span style="display:block;margin-top:8px;font-size:12px;color:#a8a398"><?php echo esc_html($tv['desc']); ?></span>
                <span style="display:block;margin-top:6px;font-size:11px;color:<?php echo esc_attr($tv['a2']); ?>">Caratteri: <?php echo esc_html($f['nome']); ?> · Effetto: <?php echo esc_html(ir_effetti()[$tv['fx'] ?? 'no'][0]); ?></span>
              </label>
            <?php endforeach; ?>
            </div>
            <h3 style="margin-top:22px">✨ Effetto speciale</h3>
            <p class="description">Ogni tema ha il suo effetto, ma puoi sceglierne un altro. Sono leggeri e si fermano mentre scorri, così il sito resta fluido.</p>
            <?php $ef = get_option('ir_effetto', 'tema'); foreach (ir_effetti() as $ek => $ev) : ?>
              <label style="display:block;margin:6px 0"><input type="radio" name="ir_effetto" value="<?php echo esc_attr($ek); ?>" <?php checked($ef, $ek); ?>> <strong><?php echo esc_html($ev[0]); ?></strong> — <?php echo esc_html($ev[1]); ?></label>
            <?php endforeach; ?>
          </div>
          <div class="card">
            <h2>Grafica del sito</h2>
            <?php $stile = ir_stile(); ?>
            <p><label style="display:block;margin:6px 0"><input type="radio" name="ir_stile" value="cam" <?php checked($stile, 'cam'); ?>> <strong>Cameretta</strong> (nuova): fondo grafite tranquillo, un solo colore d’accento arancio-rosso, niente neon né lampeggi, le cassette come oggetti veri e i numeri come il contatore del registratore.</label>
            <label style="display:block;margin:6px 0"><input type="radio" name="ir_stile" value="neon" <?php checked($stile, 'neon'); ?>> <strong>Neon</strong> (quella di prima).</label>
            <label style="display:block;margin:6px 0"><input type="radio" name="ir_stile" value="noir" <?php checked($stile, 'noir'); ?>> <strong>Neon Noir</strong> (prova, 4.24.34): foto di sfondo in bianco e nero con la sfumatura neon del colore della pagina, titoli grandi e sottili, testi in monospazio, tasti a pillola verde neon. Le foto sono quelle di ogni pagina (scheda di ogni pagina → Immagine di sfondo).</label>
            <label style="display:block;margin:6px 0"><input type="radio" name="ir_stile" value="club" <?php checked($stile, 'club'); ?>> <strong>Club</strong> (nuova, 4.25.0): ispirata ai siti dei night club: titoli enormi e tondi con il numero della sezione, tasti a pillola con sfumatura, schede arrotondate, fascia colorata per YouTube e PayPal, linee a rete e onde sonore dietro. Il colore di ogni genere resta. I caratteri partono da Unbounded + Manrope (si cambiano qui sotto in Caratteri del sito).</label></p>
            <p class="description">Con la grafica Cameretta i colori qui sotto e i colori neon delle pagine non si usano: restano salvati per quando torni alla grafica Neon.</p>
          </div>
          <div class="card">
            <h2>Caratteri del sito</h2>
            <p class="description">Vale per la grafica <strong>Neon Noir</strong>. Scegli una coppia: sotto ogni nome vedi come si legge. Poi premi <strong>Salva</strong> in fondo alla pagina e ricarica il sito. I caratteri sono gratuiti e restano ospitati sul tuo sito. Se non vedi le anteprime giuste, installa prima i caratteri con il pulsante che compare in alto nella Bacheca.</p>
            <?php $fu = function_exists('ir_fonts_url') ? ir_fonts_url() : ''; if ($fu) echo '<link rel="stylesheet" href="' . esc_url($fu) . '">'; $fp = ir_font_pair(); ?>
            <?php foreach (ir_font_presets() as $fk => $fv) : ?>
              <label style="display:block;margin:10px 0;padding:12px 14px;border:1px solid #c3c4c7;border-radius:6px;background:#0d0f12;color:#f2f4f7;cursor:pointer">
                <input type="radio" name="ir_font_pair" value="<?php echo esc_attr($fk); ?>" <?php checked($fp, $fk); ?>>
                <strong style="color:#fff"><?php echo esc_html($fv['nome']); ?></strong>
                <span style="display:block;margin:4px 0 0 24px;font-size:12px;color:#a9b0bc"><?php echo esc_html($fv['desc']); ?></span>
                <span style="display:block;margin:8px 0 0 24px;font-family:<?php echo esc_attr($fv['display']); ?>;font-size:26px;line-height:1.1;color:#fff">Infinite Rhythms</span>
                <span style="display:block;margin:4px 0 0 24px;font-family:<?php echo esc_attr($fv['body']); ?>;font-size:14px;color:#d6dae1">Le canzoni che ci hanno fatto battere il cuore.</span>
                <span style="display:block;margin:4px 0 0 24px;font-family:<?php echo esc_attr($fv['mono']); ?>;font-size:12px;color:#10b981">HAND-PICKED TRACKS · ONE SOUL · 1985</span>
              </label>
            <?php endforeach; ?>
          </div>
          <div class="card">
            <h2>Colori del sito</h2>
            <p>Il colore neon di ogni pagina e l’inchiostro di ogni cassetta si cambiano nella scheda di ogni pagina.</p>
            <table class="form-table" role="presentation">
              <?php foreach (ir_color_defs() as $k => $d) printf('<tr><th>%s</th><td><input type="text" class="ir-color" name="ir_colors[%s]" value="%s" data-default-color="%s"></td></tr>', esc_html($d[0]), esc_attr($k), esc_attr($colors[$k]), esc_attr($d[1])); ?>
              <tr><th>Ripristina</th><td><label><input type="checkbox" name="ir_colors[_reset]" value="1"> Torna ai colori originali al salvataggio</label></td></tr>
            </table>
          </div>
        
          <div class="card">
            <h2>Ordine delle pagine nel menu</h2>
            <p class="description">Trascina <span class="dashicons dashicons-menu"></span> per cambiare l’ordine: è l’ordine del menu, dei pulsanti di queste impostazioni e delle cassette nella Home. Ogni pagina si modifica nella sua scheda.</p>
            <ul id="ir-order"><?php foreach ($pages as $k => $p) echo '<li class="ir-sec" data-key="' . esc_attr($k) . '"><span class="dashicons dashicons-menu"></span><span class="ir-pg-dot" style="background:' . esc_attr($p['color'] ?: '#ff2a8a') . '"></span> ' . esc_html($p['nome']) . (!empty($p['parent']) ? ' <small>(dentro ' . esc_html($pages[$p['parent']]['nome'] ?? '') . ')</small>' : '') . '</li>'; ?></ul>
            <div id="ir-pages-new"></div>
            <p><button type="button" class="button button-secondary" id="ir-add-page">+ Aggiungi una pagina</button></p>
            <script type="text/html" id="ir-page-tpl"><?php echo ir_admin_page_card('__I__', array_merge(ir_page_fields(), ['key' => '', 'menu' => 1, 'home' => 1]), $raccolte); ?></script>
          </div>
<?php if ($irDanceTab === '') : ?><div class="card">
<h2>Pagina Dance — storia</h2>
            <p><label>Titolo<br><input class="large-text" name="ir_settings[storia_titolo]" value="<?php echo esc_attr($s['storia_titolo']); ?>"></label></p>
            <p class="description">Usa “Titolo 3” (menu Paragrafo) per i sottotitoli: il primo blocco si vede subito, il resto dopo “Leggi tutta la storia”.</p>
            <?php wp_editor($s['storia'], 'ir_storia', ['textarea_name' => 'ir_settings[storia]', 'textarea_rows' => 16, 'media_buttons' => false]); ?>
</div><?php endif; ?>
<div class="card">
<h2>🖼 Il logo</h2>
            <p><label><input type="checkbox" name="ir_settings[logo_foot]" value="1" <?php checked(!empty($s['logo_foot'])); ?>> Metti il logo a cassetta <strong>in fondo a ogni pagina</strong> (al posto della scritta “Infinite Rhythms”)</label></p>
            <p><label><input type="checkbox" name="ir_settings[logo_og]" value="1" <?php checked(!empty($s['logo_og'])); ?>> Usa il logo come <strong>immagine quando qualcuno condivide la Home o una pagina senza immagine</strong> (WhatsApp, Facebook…)</label></p>
            <p><img src="<?php echo esc_url(IR_URL . 'assets/img/logo-cassetta.webp?v=' . IR_VER); ?>" alt="" style="width:160px;height:auto;border-radius:8px;background:#161a1d"></p>
</div>
<div class="card">
<h2>Visibilità delle foto di sfondo</h2>
            <p><input type="number" min="10" max="100" step="5" style="width:80px" name="ir_settings[bg_op]" value="<?php echo (int) ($s['bg_op'] ?? 100); ?>"> % — 100 = foto ben visibile, 30 = molto sfumata (più scura). Vale per tutte le pagine; ogni pagina e ogni decennio può avere il suo valore nella scheda di ogni pagina.</p>
            <h2>🌙 Velatura sulle foto di sfondo</h2>
            <p class="description">Un velo scuro sopra tutte le foto di sfondo, come nei siti dei club: i colori restano vivi ma più scuri, così <strong>le scritte bianche si leggono sempre</strong>. Vale per tutte le pagine; l’anteprima accanto a ogni sfondo mostra il risultato.</p>
            <p><label><input type="checkbox" name="ir_settings[velo_on]" value="1" <?php checked(!empty($s['velo_on'])); ?>> Metti la velatura sulle foto <em>(consigliato)</em></label></p>
            <p><label>Intensità: <input type="range" min="0" max="95" step="1" name="ir_settings[velo_k]" value="<?php echo (int) $s['velo_k']; ?>" oninput="this.nextElementSibling.textContent=this.value+'%'" style="vertical-align:middle;width:200px"> <strong><?php echo (int) $s['velo_k']; ?>%</strong></label> <span class="description">(62% = come l’esempio; più alto = più scuro)</span></p>
            <p><label>Colore del velo: <input type="text" class="ir-color" name="ir_settings[velo_c]" value="<?php echo esc_attr($s['velo_c']); ?>" data-default-color="#140a2e"></label> <span class="description">viola notte di partenza; nero = solo più scuro</span></p>
</div>
<div class="card">
<h2>📝 Pulsante “Leggi il testo”</h2>
            <p><label><input type="checkbox" name="ir_settings[lyr_on]" value="1" <?php checked($s['lyr_on']); ?>> Nella finestra delle curiosità mostra <strong>“📝 Leggi il testo”</strong>: cerca il testo della canzone su Musixmatch e Genius, i siti che hanno le licenze degli editori musicali. Così il visitatore legge il testo vero e il sito resta in regola (i testi non vengono copiati qui).</label></p>
<h2>⚡ Cache delle pagine</h2>
            <p><label><input type="checkbox" name="ir_settings[cache_ok]" value="1" <?php checked($s['cache_ok']); ?>> Permetti alla cache del server (Aruba HiSpeed Cache) di tenere in memoria le pagine del sito: si aprono molto più in fretta. <em>Consigliato.</em></label></p>
            <p class="description">Le pagine in memoria si rinnovano da sole ogni ora e a mezzanotte (per il brano e l’artista del giorno). Dopo un aggiornamento del plugin o una modifica qui nel pannello premi <strong>Cancella cache</strong> in Impostazioni → Aruba HiSpeed Cache. Chi è collegato al pannello vede sempre la pagina fresca.</p>
<h2>Tema WordPress</h2>
            <p><label><input type="checkbox" name="ir_settings[theme_reset_off]" value="1" <?php checked($s['theme_reset_off']); ?>> Nelle pagine del sito non usare lo stile di base del tema (Hello): evita pulsanti rosa, scritte troncate e X fuori posto. <em>Consigliato.</em></label></p>
</div>
<div class="card">
<h2 id="ir-gemini">🤖 Intelligenza artificiale (Gemini)</h2>
            <p class="description">Serve al pulsante <strong>“✨ Compila con l’IA”</strong> nella scheda del brano: scrive anno, di cosa parla la canzone e le curiosità. La chiave è gratuita: vai su <a href="https://aistudio.google.com/apikey" target="_blank" rel="noopener">aistudio.google.com/apikey</a>, entra con il tuo account Google, premi <em>Crea chiave API</em>, copiala e incollala qui.</p>
            <?php $gk = (string) $s['gemini_key']; ?>
            <p><input type="text" class="regular-text" id="irGemKey" name="ir_settings[gemini_key]" value="<?php echo esc_attr($gk); ?>" placeholder="Incolla qui la chiave Gemini (di solito inizia con AIza…)" autocomplete="off" autocapitalize="off" spellcheck="false" data-lpignore="true" style="font-family:monospace">
              <button type="button" class="button" id="irGemTest">🔌 Prova la chiave</button> <span id="irGemMsg"><?php echo $gk ? '<span style="color:#646970">chiave salvata: ' . esc_html(substr($gk, 0, 4) . '…' . substr($gk, -4)) . ' (' . strlen($gk) . ' caratteri)</span>' : '<span style="color:#d63638">nessuna chiave</span>'; ?></span></p>
            <p class="description">Una chiave Gemini è lunga circa 39 caratteri. Se qui vedi una parola che conosci (per esempio la tua password), il browser l’ha inserita da solo: cancellala e incolla la chiave giusta.</p>
            <script>
            (function(){var b=document.getElementById('irGemTest');if(!b)return;b.addEventListener('click',function(){
              var k=(document.getElementById('irGemKey').value||'').replace(/\s+/g,''),m=document.getElementById('irGemMsg');
              if(!k){m.innerHTML='<span style="color:#d63638">Incolla prima la chiave.</span>';return}
              m.innerHTML='<span style="color:#2271b1">Provo…</span>';
              fetch('https://generativelanguage.googleapis.com/v1beta/models?key='+encodeURIComponent(k)).then(function(r){return r.json()}).then(function(r){
                if(r.error) m.innerHTML='<span style="color:#d63638">❌ '+String(r.error.message||'chiave non valida').replace(/</g,'&lt;')+'</span>';
                else m.innerHTML='<span style="color:#00a32a;font-weight:600">✔ La chiave funziona! Ora premi Salva in fondo.</span>';
              }).catch(function(){m.innerHTML='<span style="color:#d63638">Non riesco a contattare Google: controlla la connessione.</span>'});
            });})();
            </script>
</div>
<div class="card">
<h2 id="ir-discogs">💿 Discogs (dati dei dischi)</h2>
            <p><label style="font-size:15px"><input type="checkbox" name="ir_settings[ai_discogs]" value="1" <?php checked(!empty($s['ai_discogs'])); ?>> <strong>Metti i dati del disco nelle schede</strong> (etichetta, formato, crediti…)</label><br><span class="description">Spento = “✨ Compila con l’IA” scrive solo <em>La storia</em> e le <em>Curiosità</em>. Il codice qui sotto serve comunque per trovare l’anno giusto quando riordini i brani.</span></p>
            <p class="description">Facoltativo ma utilissimo per <strong>dance e house</strong>: con questo codice “✨ Compila con l’IA” legge da Discogs etichetta, formato (12" vinile…), produttori, remixer e versioni del disco. Il codice è gratuito: entra (o registrati) su <a href="https://www.discogs.com/settings/developers" target="_blank" rel="noopener">discogs.com → Impostazioni → Sviluppatori</a>, premi <em>Generate new token</em>, copialo e incollalo qui. Le foto dei dischi di Discogs non vengono usate (sono protette).</p>
            <?php $dt = (string) $s['discogs_token']; ?>
            <p><input type="text" class="regular-text" id="irDcTok" name="ir_settings[discogs_token]" value="<?php echo esc_attr($dt); ?>" placeholder="Incolla qui il token di Discogs" autocomplete="off" autocapitalize="off" spellcheck="false" data-lpignore="true" style="font-family:monospace">
              <button type="button" class="button" id="irDcTest">🔌 Prova il codice</button> <span id="irDcMsg"><?php echo $dt ? '<span style="color:#646970">codice salvato: ' . esc_html(substr($dt, 0, 4) . '…' . substr($dt, -4)) . '</span>' : '<span style="color:#646970">nessun codice (Discogs non viene usato)</span>'; ?></span></p>
            <script>
            (function(){var b=document.getElementById('irDcTest');if(!b)return;b.addEventListener('click',function(){
              var k=(document.getElementById('irDcTok').value||'').replace(/[^A-Za-z0-9]/g,''),m=document.getElementById('irDcMsg');
              if(!k){m.innerHTML='<span style="color:#d63638">Incolla prima il codice.</span>';return}
              m.innerHTML='<span style="color:#2271b1">Provo…</span>';
              fetch('https://api.discogs.com/database/search?per_page=1&q=Frankie%20Knuckles&token='+encodeURIComponent(k)).then(function(r){
                if(r.status===401){m.innerHTML='<span style="color:#d63638">❌ Codice non valido: rigeneralo su Discogs e incollalo di nuovo.</span>';return}
                return r.json().then(function(){m.innerHTML='<span style="color:#00a32a;font-weight:600">✔ Il codice funziona! Ora premi Salva in fondo.</span>'});
              }).catch(function(){m.innerHTML='<span style="color:#d63638">Non riesco a contattare Discogs: controlla la connessione.</span>'});
            });})();
            </script>
</div>
          <?php echo ir_admin_texts_card($texts, ['Generale', 'Player'], 'Testi generali (menu, player, piè di pagina)'); ?>
          <?php echo ir_admin_texts_card($texts, ['Pagine dei brani', 'Curiosità', 'Pagine raccolta (es. Dance)', 'Dedica e i più amati'], 'Testi delle pagine dei generi (uguali per Hit, Rock, Italiana…)'); ?>
        </div>

        <?php submit_button('Salva tutte le impostazioni'); ?>
      </form>
    </div>
    <script>
    jQuery(function($){
      // schede
      function showTab(t){ $('.ir-tabs-nav .nav-tab').removeClass('nav-tab-active').filter('[data-tab="'+t+'"]').addClass('nav-tab-active'); $('.ir-tab-panel').removeClass('on'); $('#tab-'+t).addClass('on'); try{localStorage.setItem('ir-tab',t)}catch(e){} }
      $('.ir-tabs-nav .nav-tab').on('click',function(e){e.preventDefault();showTab($(this).data('tab'))});
      // campi delle scritte che si allungano da soli (tutto il testo visibile)
      function grow(t){ t.style.height='auto'; t.style.height=(t.scrollHeight+2)+'px'; }
      function growIn(ctx){ $(ctx).find('textarea.ir-tx-in').each(function(){ if(this.offsetParent!==null) grow(this); }); }
      $(document).on('input','textarea.ir-tx-in',function(){ if(/[\r\n]/.test(this.value)) this.value=this.value.replace(/[\r\n]+/g,' '); grow(this); });
      $(document).on('keydown','textarea.ir-tx-in',function(e){ if(e.key==='Enter') e.preventDefault(); });
      var _show=showTab; showTab=function(t){ _show(t); growIn('#tab-'+t); };
      $(document).on('click','.ir-goto',function(e){e.preventDefault();showTab($(this).data('tab'))});
      var start=(location.hash||'').slice(1); try{start=start||localStorage.getItem('ir-tab')}catch(e){}
      var irOld={racconti:'sito',scritte:'sito',pagine:'sito',colori:'sito','ir-gemini':'sito','ir-discogs':'sito',radio:<?php echo wp_json_encode($irHomeKey ? 'p-' . $irHomeKey : 'sito'); ?>,home:<?php echo wp_json_encode($irHomeKey ? 'p-' . $irHomeKey : 'sito'); ?>,'ir-chisono':'chisono'};
      if(start&&irOld[start]) start=irOld[start];
      if(!(start&&$('#tab-'+start).length)) start=<?php echo wp_json_encode($irHomeKey ? 'p-' . $irHomeKey : 'sito'); ?>;
      showTab(start);
      // velatura: l'anteprima segue subito intensità, colore e casella
      (function(){
        var root=document.querySelector('.ir-admin');
        function hex(c){ c=String(c||'').replace('#',''); if(!/^[0-9a-f]{6}$/i.test(c)) c='140a2e'; return [parseInt(c.substr(0,2),16),parseInt(c.substr(2,2),16),parseInt(c.substr(4,2),16)]; }
        function upd(){ var on=$('[name="ir_settings[velo_on]"]').is(':checked'), k=(+$('[name="ir_settings[velo_k]"]').val()||0)/100, c=hex($('[name="ir_settings[velo_c]"]').val()), rgb=c.join(',');
          root.classList.toggle('no-velo',!on); root.style.setProperty('--velo-a','rgba('+rgb+','+(k*.85).toFixed(3)+')'); root.style.setProperty('--velo-b','rgba('+rgb+','+Math.min(.97,k*1.18).toFixed(3)+')'); }
        $(document).on('input change','[name="ir_settings[velo_on]"],[name="ir_settings[velo_k]"],[name="ir_settings[velo_c]"]',upd);
        $('[name="ir_settings[velo_c]"]').on('irisChange',function(){ setTimeout(upd,0); });
      })();
      // 👀 anteprima degli sfondi: telefono, tablet, computer
      (function(){
        var POS={'':'50% 50%','left':'0% 50%','right':'100% 50%','top':'50% 0%','bottom':'50% 100%','left top':'0% 0%','right top':'100% 0%','left bottom':'0% 100%','right bottom':'100% 100%'};
        function fld(n){ return n ? document.querySelector('#ir-form [name="'+n+'"]') : null; }
        function val(n){ var f=fld(n); return f ? String(f.value||'').trim() : ''; }
        function draw(box){
          var mode=box.getAttribute('data-mode')||'phone', d=val(box.dataset.d)||val(box.dataset.f), m=val(box.dataset.m), p=val(box.dataset.p), o=val(box.dataset.o);
          var fr=box.querySelector('.irpv-frame'), im=box.querySelector('.irpv-img'), note=box.querySelector('.irpv-note');
          fr.className='irpv-frame '+mode;
          var useM=(mode!=='pc')&&m, url=useM?m:d;
          im.style.backgroundImage=url?'url("'+url.replace(/"/g,'%22')+'")':'none';
          im.style.backgroundPosition=useM?'50% 50%':(POS[p]||'50% 50%');
          im.style.opacity=o?Math.max(.1,Math.min(1,o/100)):1;
          box.querySelector('.irpv-txt b').textContent=box.dataset.t||'';
          [].forEach.call(box.querySelectorAll('.irpv-btns .button'),function(b){ b.classList.toggle('on',b.dataset.v===mode); });
          note.textContent=!url?'Nessuna foto: si usa lo sfondo della Home.':(mode==='pc'?'Computer e TV: la foto principale.':(useM?'Telefono/tablet in verticale: la foto per il telefono.':'Telefono/tablet: la stessa foto, tagliata. Per spostare il taglio usa “Punto da tenere”, oppure metti una foto per il telefono.'));
        }
        var boxes=[].slice.call(document.querySelectorAll('.ir-bgprev'));
        boxes.forEach(function(b){ b.setAttribute('data-mode','phone'); draw(b); b.addEventListener('click',function(e){ var t=e.target.closest('.irpv-btns .button'); if(!t) return; e.preventDefault(); b.setAttribute('data-mode',t.dataset.v); draw(b); }); });
        $('#ir-form').on('input change','input.ir-bg-field, select[name$="[bgpos]"], select[name$="_pos]"], input[name$="[bgop]"]',function(){ var n=this.name; boxes.forEach(function(b){ if([b.dataset.d,b.dataset.m,b.dataset.p,b.dataset.o,b.dataset.f].indexOf(n)>=0) draw(b); }); });
      })();
      // 🔎 cerca in tutte le schede: titoli, nomi dei campi, scritte
      (function(){
        var inp=document.getElementById('irFind'), out=document.getElementById('irFindRes'); if(!inp) return;
        function norm(x){ return String(x||'').toLowerCase().normalize('NFD').replace(/[\u0300-\u036f]/g,''); }
        var idx=[];
        $('.ir-tab-panel').each(function(){
          var pid=this.id.replace(/^tab-/,''), tname=$('.ir-tabs-nav .nav-tab[data-tab="'+pid+'"]').text().trim();
          $(this).find('h2, th, label, .ir-pg-title').each(function(){
            var t=$(this).clone().children('input,textarea,select').remove().end().text().replace(/\s+/g,' ').trim(); if(!t||t.length<2) return;
            var f=$(this).closest('tr').find('textarea,input').first(), extra=f.length?(f.val()||'')+' '+(f.attr('placeholder')||''):'';
            var pc=$(this).closest('.ir-pg').find('.ir-pg-title').first().text().trim(), where=tname+(pc&&pc!==tname?' › '+pc:''); idx.push({el:this, tab:pid, tname:where, text:t.slice(0,90), s:norm(t+' '+where+' '+extra)});
          });
        });
        function go(r){ out.hidden=true; showTab(r.tab); var el=$(r.el).closest('tr, p, .card, .ir-pg')[0]||r.el; var b=$(el).closest('.ir-pg-body'); if(b.prop('hidden')) b.prop('hidden',false);
          setTimeout(function(){ el.scrollIntoView({block:'center'}); el.classList.add('ir-flash'); setTimeout(function(){ el.classList.remove('ir-flash'); },1800); var f=$(el).find('textarea,input[type=text],input[type=url]').first(); if(f.length) f.focus({preventScroll:true}); },60); }
        inp.addEventListener('input',function(){
          var w=norm(inp.value.trim()); out.innerHTML='';
          if(w.length<2){ out.hidden=true; return; }
          var parts=w.split(/\s+/), seen=0;
          idx.forEach(function(r){ if(seen>=25) return; if(parts.every(function(p){ return r.s.indexOf(p)>=0; })){ seen++;
            var li=document.createElement('li'); li.tabIndex=0; li.innerHTML='<strong></strong><small></small>'; li.firstChild.textContent=r.text; li.lastChild.textContent='scheda: '+r.tname;
            li.addEventListener('click',function(){ go(r); }); li.addEventListener('keydown',function(e){ if(e.key==='Enter') go(r); }); out.appendChild(li); } });
          if(!seen){ var li=document.createElement('li'); li.textContent='Nessun risultato: prova con un’altra parola.'; out.appendChild(li); }
          out.hidden=false;
        });
        document.addEventListener('click',function(e){ if(!e.target.closest('.ir-find')) out.hidden=true; });
      })();
      // colori
      function colors(ctx){ $(ctx).find('.ir-color').wpColorPicker({change:function(e,ui){ setTimeout(function(){ $(e.target).trigger('input'); },0); }}); }
      colors(document);
      // pagine: apri/chiudi, tipo, elimina, aggiungi, ordine
      function refresh(card){
        var t=card.find('.ir-pg-tipo').val();
        card.find('.ir-only-genere').toggle(t==='genere');
        card.find('.ir-only-nohome').toggle(t!=='home');
      }
      $('#ir-form .ir-pg').each(function(){refresh($(this))});
      $('#ir-form').on('click','.ir-pg-toggle',function(){var b=$(this).closest('.ir-pg').find('.ir-pg-body');b.prop('hidden',!b.prop('hidden'))});
      $('#ir-form').on('change','.ir-pg-tipo',function(){refresh($(this).closest('.ir-pg'))});
      $('#ir-form').on('input','.ir-pg-nome',function(){var c=$(this).closest('.ir-pg');c.find('.ir-pg-title').text(this.value||'Nuova pagina');var k=c.find('.ir-pg-key');if(!k.prop('readonly'))k.val(this.value.toLowerCase().normalize('NFD').replace(/[̀-ͯ]/g,'').replace(/[^a-z0-9]+/g,'-').replace(/^-|-$/g,''))});
      $('#ir-form').on('click','.ir-pg-del',function(){var c=$(this).closest('.ir-pg');if(c.find('.ir-pg-tipo').val()==='home'){alert('La Home non si può eliminare.');return}if(confirm('Eliminare la pagina “'+c.find('.ir-pg-nome').val()+'”? Diventerà effettiva quando salvi.')){$('#ir-order li[data-key="'+c.data('key')+'"]').remove();c.remove();}});
      var n=1000;
      $('#ir-add-page').on('click',function(){var h=$('#ir-page-tpl').html().split('__I__').join(n++);var c=$(h);$('#ir-pages-new').append(c);refresh(c);colors(c);c[0].scrollIntoView({behavior:'smooth'});c.find('.ir-pg-nome').focus()});
      $('#ir-order').sortable({handle:'.dashicons-menu'});
      $('#ir-home-secs').sortable({handle:'.dashicons-menu'});
      // al salvataggio i campi vengono rinumerati nell'ordine scelto
      $('#ir-form').on('submit',function(){
        // ordine: quello della lista "Ordine delle pagine nel menu"; le pagine nuove in fondo
        var ord=$('#ir-order li').map(function(){return String($(this).data('key'))}).get(), cards=$('#ir-form .ir-pg').get();
        cards.sort(function(a,b){ var ka=String($(a).data('key')||''), kb=String($(b).data('key')||''), ia=ka?ord.indexOf(ka):-1, ib=kb?ord.indexOf(kb):-1; if(ia<0) ia=9999+cards.indexOf(a); if(ib<0) ib=9999+cards.indexOf(b); return ia-ib; });
        $.each(cards,function(i){$(this).find('[name^="ir_pages["]').each(function(){this.name=this.name.replace(/^ir_pages\[[^\]]+\]/,'ir_pages['+i+']')})});
        $('#ir-home-secs .ir-sec').each(function(i){$(this).find('[name^="ir_home["]').each(function(){this.name=this.name.replace(/^ir_home\[[^\]]+\]/,'ir_home['+i+']')})});
      });
      // libreria media: trova il campo accanto al pulsante (anche se è dentro un'etichetta)
      function irField(btn,sel){var b=$(btn),f=b.prev(sel);if(!f.length)f=b.prevAll().find(sel).last();if(!f.length)f=b.parent().find(sel).first();return f;}
      $(document).on('change input','input[name="ir_settings[app_icon]"]',function(){var v=this.value.trim();var im=$('#irAppIconPrev');if(im.length&&v)im.attr('src',v);});
      $(document).on('click','.ir-media-btn',function(e){
        e.preventDefault();var f=irField(this,'.ir-bg-field');
        var fr=wp.media({title:'Scegli l’immagine di sfondo',button:{text:'Usa questa immagine'},multiple:false,library:{type:'image'}});
        fr.on('select',function(){f.val(fr.state().get('selection').first().toJSON().url).trigger('change')});fr.open();
      });
      $(document).on('click','.ir-media-any',function(e){
        e.preventDefault();var f=irField(this,'.ir-any-field');
        var fr=wp.media({title:'Scegli foto o video',button:{text:'Usa questo file'},multiple:false,library:{type:['image','video']}});
        fr.on('select',function(){f.val(fr.state().get('selection').first().toJSON().url).trigger('change')});fr.open();
      });
      $('#ir_gal_btn').on('click',function(e){
        e.preventDefault();var t=$('#ir_galleria');
        var fr=wp.media({title:'Aggiungi immagini alla galleria',button:{text:'Aggiungi'},multiple:true,library:{type:'image'}});
        fr.on('select',function(){var u=fr.state().get('selection').map(function(a){return a.toJSON().url});var v=t.val().trim();t.val((v?v+'\n':'')+u.join('\n'))});fr.open();
      });
      $('#ir_jingle_btn').on('click',function(e){
        e.preventDefault();var fr=wp.media({title:'Scegli il jingle',button:{text:'Usa questo audio'},multiple:false,library:{type:'audio'}});
        fr.on('select',function(){$('#ir_jingle_file').val(fr.state().get('selection').first().toJSON().url)});fr.open();
      });
    });
    </script>
    <?php
}

/* ---------- importazione iniziale ---------- */
add_action('wp_ajax_ir_import', function () {
    if (!current_user_can('manage_options') || !check_ajax_referer('ir_import', '_wpnonce', false)) wp_send_json_error('permesso negato');
    $seed = json_decode((string) file_get_contents(IR_DIR . 'data/seed.json'), true);
    if (!is_array($seed)) wp_send_json_error('file dei brani non leggibile');
    $off = max(0, (int) ($_POST['offset'] ?? 0));
    $total = count($seed);
    $batch = array_slice($seed, $off, 40);
    wp_defer_term_counting(true);
    foreach ($batch as $k => $t) {
        $id = wp_insert_post([
            'post_type' => 'ir_brano', 'post_status' => 'publish', 'post_title' => wp_slash($t['t']), 'menu_order' => (int) $t['n'],
            'post_date' => gmdate('Y-m-d H:i:s', strtotime('2026-01-01 00:00:00') + $off + $k),
            'meta_input' => ['_ir_genere' => $t['g'], '_ir_youtube' => $t['id'], '_ir_artista' => wp_slash($t['a']), '_ir_versione' => wp_slash($t['v']),
                '_ir_anno' => $t['y'], '_ir_curiosita' => wp_slash($t['c'])],
        ], true);
        if (is_wp_error($id)) wp_send_json_error($id->get_error_message());
    }
    wp_defer_term_counting(false);
    $done = $off + count($batch);
    if ($done >= $total) update_option('ir_imported', 1);
    wp_send_json_success(['done' => $done, 'total' => $total]);
});

/* =====================================================================
   DIVISIONE DEI BRANI E DOPPIONI (elenco "Brani musicali")
   ===================================================================== */

/** Testo "normalizzato" per confrontare titoli e artisti (senza maiuscole, accenti, parentesi, feat.). */
function ir_norm($s, $artist = false) {
    $s = html_entity_decode((string) $s, ENT_QUOTES, 'UTF-8');
    $s = function_exists('remove_accents') ? remove_accents($s) : $s;
    $s = ' ' . strtolower($s) . ' ';
    $s = preg_replace('/[\(\[].*?[\)\]]/', ' ', $s);
    if ($artist) $s = preg_replace('/\s(feat\.?|ft\.?|featuring|vs\.?|&|x)\s.*$/', ' ', $s);
    return preg_replace('/[^a-z0-9]+/', '', $s);
}

/**
 * Tutti i doppioni: [id brano => [ [id, pag, n, why, grp], ... ]].
 * Doppione = stesso video YouTube, oppure stesso titolo + stesso artista (anche in pagine diverse).
 */
/* 4.26.154: i conteggi dell'elenco Brani (doppioni, cosa manca, decenni, numeri) si calcolano una volta e restano salvati
   finché non cambia un brano: prima si rifacevano tutti a ogni cambio di pagina o decennio, ed era lentissimo. */
function ir_adm_cache($name, $fn) {
    if (!empty($GLOBALS['ir_adm_dirty'])) return $fn(); // qualcosa è cambiato in questa stessa visita: dati freschi
    $c = &$GLOBALS['ir_adm_c'];
    if (!is_array($c)) { $c = get_option('ir_adm_cache'); if (!is_array($c) || ($c['t'] ?? 0) < time() - 6 * HOUR_IN_SECONDS || !isset($c['d']) || ($c['v'] ?? '') !== IR_VER) $c = ['t' => time(), 'v' => IR_VER, 'd' => []]; }
    if (array_key_exists($name, $c['d'])) return $c['d'][$name];
    $c['d'][$name] = $fn();
    $GLOBALS['ir_adm_save'] = true;
    return $c['d'][$name];
}
const IR_ADM_KEYS = ['_ir_genere', '_ir_anno', '_ir_youtube', '_ir_artista', '_ir_versione', '_ir_curiosita', '_ir_ai_check', '_ir_nuovo'];
function ir_adm_dirty() { $GLOBALS['ir_adm_dirty'] = true; $GLOBALS['ir_adm_c'] = null; }
add_action('updated_post_meta', function ($mid, $oid, $key) { if (in_array($key, IR_ADM_KEYS, true)) ir_adm_dirty(); }, 10, 3);
add_action('added_post_meta', function ($mid, $oid, $key) { if (in_array($key, IR_ADM_KEYS, true)) ir_adm_dirty(); }, 10, 3);
add_action('deleted_post_meta', function ($mid, $oid, $key) { if (in_array($key, IR_ADM_KEYS, true)) ir_adm_dirty(); }, 10, 3);
add_action('clean_post_cache', function ($id, $post = null) { if (($post && isset($post->post_type) ? $post->post_type : get_post_type($id)) === 'ir_brano') ir_adm_dirty(); }, 10, 2);
add_action('transition_post_status', function ($n, $o, $post) { if ($post && $post->post_type === 'ir_brano') ir_adm_dirty(); }, 10, 3);
add_action('update_option_ir_pages', 'ir_adm_dirty');
add_action('load-edit.php', function () { if (($GLOBALS['typenow'] ?? '') === 'ir_brano') $GLOBALS['ir_list_fast'] = true; }); // elenco Brani: le pagine si leggono una volta sola
add_action('shutdown', function () {
    if (!empty($GLOBALS['ir_adm_dirty'])) { delete_option('ir_adm_cache'); return; }
    if (!empty($GLOBALS['ir_adm_save']) && is_array($GLOBALS['ir_adm_c'] ?? null)) update_option('ir_adm_cache', $GLOBALS['ir_adm_c'], false);
});

function ir_dupes() {
    static $out = null;
    if ($out !== null) return $out;
    return $out = ir_adm_cache('dupes', 'ir_dupes_calc');
}
function ir_dupes_calc() {
    global $wpdb;
    $rows = $wpdb->get_results("SELECT p.ID, p.post_title, p.menu_order,
        MAX(CASE WHEN m.meta_key='_ir_youtube' THEN m.meta_value END) yt,
        MAX(CASE WHEN m.meta_key='_ir_artista' THEN m.meta_value END) ar,
        MAX(CASE WHEN m.meta_key='_ir_genere' THEN m.meta_value END) g
        FROM {$wpdb->posts} p LEFT JOIN {$wpdb->postmeta} m ON m.post_id=p.ID AND m.meta_key IN ('_ir_youtube','_ir_artista','_ir_genere')
        WHERE p.post_type='ir_brano' AND p.post_status NOT IN ('trash','auto-draft','inherit') GROUP BY p.ID", ARRAY_A);
    $gen = ir_genres();
    $info = []; $byYt = []; $bySong = [];
    foreach ($rows as $r) {
        $id = (int) $r['ID'];
        $info[$id] = ['id' => $id, 'pag' => isset($gen[$r['g']]) ? $gen[$r['g']]['label'] : ($r['g'] ?: '—'), 'n' => (int) $r['menu_order']];
        if ($r['yt']) $byYt[$r['yt']][] = $id;
        $k = ir_norm($r['post_title']) . '|' . ir_norm($r['ar'], true);
        if ($k !== '|' && ir_norm($r['post_title']) !== '') $bySong[$k][] = $id;
    }
    $out = [];
    $add = function ($ids, $why, $grp) use (&$out, $info) {
        if (count($ids) < 2) return;
        foreach ($ids as $a) foreach ($ids as $b) {
            if ($a === $b) continue;
            if (isset($out[$a])) foreach ($out[$a] as $x) if ($x['id'] === $b) continue 2;
            $out[$a][] = $info[$b] + ['why' => $why, 'grp' => $grp];
        }
    };
    foreach ($byYt as $yt => $ids) $add($ids, 'yt', 'y' . $yt);
    foreach ($bySong as $k => $ids) $add($ids, 'song', 's' . $k);
    return $out;
}

/** Brani a cui manca qualcosa: cur = curiosità, video, anno. */
function ir_missing_ids($what) {
    static $cache = [];
    if (isset($cache[$what])) return $cache[$what];
    if (!in_array($what, ['dv', 'fr', 'cur', 'video', 'anno'], true)) return null;
    return $cache[$what] = ir_adm_cache('miss_' . $what, function () use ($what) { return ir_missing_ids_calc($what); });
}
function ir_missing_ids_calc($what) {
    $cache = [];
    if ($what === 'dv') { // schede con avvisi "da verificare" dell'IA
        global $wpdb;
        $ids = array_map('intval', $wpdb->get_col("SELECT p.ID FROM {$wpdb->posts} p JOIN {$wpdb->postmeta} m ON m.post_id=p.ID AND m.meta_key='_ir_ai_check' WHERE p.post_type='ir_brano' AND p.post_status NOT IN ('trash','auto-draft','inherit') AND m.meta_value<>'' AND m.meta_value<>'a:0:{}'"));
        if ($ids && function_exists('ir_no_cur_pages') && ($nc = ir_no_cur_pages())) { // 4.26.159: House e Live Party non hanno "Lo sapevi che…", quindi non c'è niente da verificare
            $skip = array_map('intval', $wpdb->get_col("SELECT post_id FROM {$wpdb->postmeta} WHERE meta_key='_ir_genere' AND meta_value IN ('" . implode("','", array_map('esc_sql', $nc)) . "')"));
            if ($skip) $ids = array_values(array_diff($ids, $skip));
        }
        return $cache[$what] = $ids;
    }
    if ($what === 'fr') return $cache[$what] = function_exists('ir_cliche_ids') ? ir_cliche_ids() : []; // 4.26.29: frasi fatte dell'IA
    $map = ['cur' => '_ir_curiosita', 'video' => '_ir_youtube', 'anno' => '_ir_anno'];
    if (!isset($map[$what])) return null;
    global $wpdb;
    $key = $map[$what];
    $ids = $wpdb->get_col($wpdb->prepare("SELECT p.ID FROM {$wpdb->posts} p LEFT JOIN {$wpdb->postmeta} m ON m.post_id=p.ID AND m.meta_key=%s
        WHERE p.post_type='ir_brano' AND p.post_status NOT IN ('trash','auto-draft','inherit') AND (m.meta_value IS NULL OR TRIM(m.meta_value)='' OR m.meta_value='0')", $key));
    $ids = array_map('intval', $ids);
    if ($what === 'cur' && $ids && function_exists('ir_no_cur_pages') && ($nc = ir_no_cur_pages())) { // 4.26.153: House e Live Party sono senza curiosità di proposito, non si contano
        $skip = array_map('intval', $wpdb->get_col("SELECT post_id FROM {$wpdb->postmeta} WHERE meta_key='_ir_genere' AND meta_value IN ('" . implode("','", array_map('esc_sql', $nc)) . "')"));
        if ($skip) $ids = array_values(array_diff($ids, $skip));
    }
    return $cache[$what] = $ids;
}
function ir_missing_count($what) { $ids = ir_missing_ids($what); return $ids ? count($ids) : 0; }

/* righe dei doppioni evidenziate */
add_filter('post_class', function ($c, $cls, $id) {
    if (is_admin() && get_post_type($id) === 'ir_brano' && function_exists('get_current_screen') && ($sc = get_current_screen()) && $sc->id === 'edit-ir_brano') {
        $d = ir_dupes(); if (!empty($d[$id])) $c[] = 'ir-dup-row';
    }
    return $c;
}, 10, 3);

/* pannello sopra l'elenco: pagine divise per raccolta, "Tutti", "Doppioni" */
add_action('admin_notices', function () {
    $sc = get_current_screen();
    if (!$sc || $sc->post_type !== 'ir_brano' || !in_array($sc->base, ['edit', 'post'], true)) return;
    $isEdit = $sc->base === 'post'; // 4.24.27: il pannello con i conteggi c'è anche nella scheda del brano (prima e dopo il salvataggio)
    global $wpdb;
    $cnt = ir_adm_cache('cnt', function () { global $wpdb; $cnt = [];
    foreach ($wpdb->get_results("SELECT m.meta_value g, COUNT(*) n FROM {$wpdb->posts} p JOIN {$wpdb->postmeta} m ON m.post_id=p.ID AND m.meta_key='_ir_genere' WHERE p.post_type='ir_brano' AND p.post_status NOT IN ('trash','auto-draft') GROUP BY m.meta_value") as $r) $cnt[$r->g] = (int) $r->n;
    return $cnt; });
    $tot = array_sum($cnt);
    $cur = isset($_GET['ir_genere']) ? sanitize_key($_GET['ir_genere']) : '';
    $curDec = preg_replace('/\D/', '', (string) ($_GET['ir_dec'] ?? ''));
    if ($isEdit && !empty($_GET['post'])) { // nella scheda: si accendono la pagina e il decennio del brano aperto
        $pid = (int) $_GET['post']; $cur = (string) get_post_meta($pid, '_ir_genere', true);
        $pp = $cur !== '' ? ir_page($cur) : null; $curDec = $pp ? ir_dec_of((int) get_post_meta($pid, '_ir_anno', true), ir_page_decs($pp)) : '';
    }
    $yrs = ir_adm_cache('yrs', function () { global $wpdb; $yrs = []; // anni dei brani per genere, per contare i decenni
    foreach ($wpdb->get_results("SELECT g.meta_value g, y.meta_value y FROM {$wpdb->posts} p JOIN {$wpdb->postmeta} g ON g.post_id=p.ID AND g.meta_key='_ir_genere' LEFT JOIN {$wpdb->postmeta} y ON y.post_id=p.ID AND y.meta_key='_ir_anno' WHERE p.post_type='ir_brano' AND p.post_status NOT IN ('trash','auto-draft')") as $r) $yrs[$r->g][] = (int) $r->y;
    return $yrs; });
    $isAll = !empty($_GET['ir_tutti']); $isDup = !empty($_GET['ir_doppi']);
    $base = admin_url('edit.php?post_type=ir_brano');
    $btn = function ($url, $label, $n, $on, $cls = '') { return '<a class="ir-fb' . ($on ? ' is-on' : '') . ($cls ? ' ' . $cls : '') . '" href="' . esc_url($url) . '">' . esc_html($label) . ' <b>' . (int) $n . '</b></a>'; };
    $dupN = count(ir_dupes());
    $pages = ir_pages();
    echo '<div class="ir-filterbox"><div class="ir-fb-top">'
        . $btn(add_query_arg('ir_tutti', 1, $base), 'Tutti i brani', $tot, $isAll)
        . $btn(add_query_arg('ir_doppi', 1, $base), ($dupN ? '⚠ ' : '✔ ') . 'Doppioni', $dupN, $isDup, $dupN ? 'is-warn' : 'is-ok')
        . $btn(add_query_arg('ir_manca', 'cur', $base), 'Senza curiosità', ir_missing_count('cur'), ($_GET['ir_manca'] ?? '') === 'cur', 'is-miss')
        . $btn(add_query_arg('ir_manca', 'video', $base), 'Senza video', ir_missing_count('video'), ($_GET['ir_manca'] ?? '') === 'video', 'is-miss')
        . $btn(add_query_arg('ir_manca', 'anno', $base), 'Senza anno', ir_missing_count('anno'), ($_GET['ir_manca'] ?? '') === 'anno', 'is-miss')
        . $btn(add_query_arg('ir_manca', 'dv', $base), '⚠ Da verificare', ir_missing_count('dv'), ($_GET['ir_manca'] ?? '') === 'dv', 'is-dv')
        . $btn(add_query_arg('ir_manca', 'fr', $base), '💬 Frasi fatte', ir_missing_count('fr'), ($_GET['ir_manca'] ?? '') === 'fr', 'is-dv')
        . '<a class="ir-fb" style="background:#3a1d5a" href="' . esc_url(admin_url('admin.php?page=ir-ai-bulk')) . '">✨ Aggiorna schede con l’IA</a>'
        . '<a class="ir-fb" style="background:#0b4f5c" href="' . esc_url(admin_url('admin.php?page=ir-riordina')) . '">🧹 Riordina i brani</a>'
        . '<a class="ir-fb ir-fb-xls" style="background:#1d6b3a" href="' . esc_url(wp_nonce_url(admin_url('admin-post.php?action=ir_export_xlsx'), 'ir_export_xlsx')) . '">📥 Esporta in Excel</a>'
        . ((($_GET['ir_manca'] ?? '') === 'dv' && ir_missing_count('dv')) ? '<a class="ir-fb ir-fb-xls" style="background:#8a5a00" href="' . esc_url(wp_nonce_url(admin_url('admin-post.php?action=ir_export_xlsx&solo=dv'), 'ir_export_xlsx')) . '">📥 Esporta solo i Da verificare</a>' : '')
        . ((($_GET['ir_manca'] ?? '') === 'fr' && ir_missing_count('fr')) ? '<a class="ir-fb ir-fb-xls" style="background:#5a3a8a" href="' . esc_url(wp_nonce_url(admin_url('admin-post.php?action=ir_export_xlsx&solo=fr'), 'ir_export_xlsx')) . '">📥 Esporta solo le Frasi fatte</a>' : '')
        . '<a class="ir-fb ir-fb-xls" style="background:#1d4f6b" href="' . esc_url(admin_url('admin.php?page=ir-importa')) . '">📤 Importa da Excel</a>'
        . '<form class="ir-fb-search" method="get" action="' . esc_url(admin_url('edit.php')) . '" role="search"><input type="hidden" name="post_type" value="ir_brano">'
        . '<input type="search" name="s" value="' . esc_attr(isset($_GET['s']) ? wp_unslash($_GET['s']) : '') . '" placeholder="Cerca titolo, artista, anno…" aria-label="Cerca brani"><button type="submit">🔎 Cerca</button></form>'
        . '<span class="ir-fb-hint">' . ($isEdit ? 'Acceso: pagina e decennio di questo brano. Clicca una cassetta per tornare all’elenco.' : 'Clicca una cassetta per vedere solo i suoi brani, in ordine.') . '</span></div><div class="ir-fb-groups">';
    foreach ($pages as $k => $p) {
        if ($p['tipo'] === 'home' || $p['parent'] !== '') continue;
        echo '<div class="ir-fb-group" style="--c:' . esc_attr($p['color']) . '"><div class="ir-fb-name">' . esc_html($p['nome']) . '</div><div class="ir-fb-row">';
        if ($p['tipo'] === 'raccolta') {
            foreach (ir_children($k) as $ck => $c) echo $btn(add_query_arg('ir_genere', $ck, $base), $c['nome'], $cnt[$ck] ?? 0, $cur === $ck);
            // raccolte dentro la raccolta (Electronic → Dance, House) con i loro decenni
            foreach (ir_subhubs($k) as $sk => $sp) {
                echo '<div class="ir-fb-sub" style="--c:' . esc_attr($sp['color']) . '"><div class="ir-fb-name">' . esc_html($sp['nome']) . '</div><div class="ir-fb-row">';
                foreach (ir_children($sk) as $ck => $c) echo $btn(add_query_arg('ir_genere', $ck, $base), $c['nome'], $cnt[$ck] ?? 0, $cur === $ck);
                echo '</div></div>';
            }
        } else {
            $decs = ir_page_decs($p);
            echo $btn(add_query_arg('ir_genere', $k, $base), $decs ? 'Tutti' : $p['nome'], $cnt[$k] ?? 0, $cur === $k && $curDec === '');
            if ($decs) {
                $dn = array_fill_keys($decs, 0); $noy = 0;
                foreach ($yrs[$k] ?? [] as $y) { $d = ir_dec_of($y, $decs); if ($d === '') $noy++; else $dn[$d]++; }
                foreach ($decs as $d) { $v = ir_dec_page($p, $d); echo $btn(add_query_arg(['ir_genere' => $k, 'ir_dec' => $d], $base), $v['b'], $dn[$d], $cur === $k && $curDec === $d); }
                if ($noy) echo $btn(add_query_arg(['ir_manca' => 'anno'], $base), 'senza anno', $noy, false, 'is-miss');
            }
            foreach (ir_children($k) as $ck => $c) echo $btn(add_query_arg('ir_genere', $ck, $base), $c['nome'], $cnt[$ck] ?? 0, $cur === $ck);
        }
        echo '</div></div>';
    }
    echo '</div>';
    if ($isEdit) {
        // nella scheda niente frase "Stai vedendo…"
    } elseif (!empty($_GET['ir_manca'])) {
        $lbl = ['cur' => 'senza curiosità', 'video' => 'senza video', 'anno' => 'senza anno', 'dv' => 'con fatti da verificare (apri il brano: gli avvisi sono sopra il testo)', 'fr' => 'con frasi fatte dell’IA (“Bentornati”, “capolavoro”, “inno immortale”…): rifalle con “✨ Aggiorna schede con l’IA” → “Solo quelle con frasi fatte”'][sanitize_key($_GET['ir_manca'])] ?? '';
        echo '<p class="ir-fb-now">Brani <strong>' . esc_html($lbl) . '</strong>, divisi per pagina. Apri un brano per completarlo' . (sanitize_key($_GET['ir_manca']) === 'cur' ? ' (nella scheda c’è “📖 Importa da Wikipedia”)' : '') . '. <a href="' . esc_url($base) . '">Torna all’elenco</a></p>';
    } elseif (!empty($_GET['s'])) {
        echo '<p class="ir-fb-now">🔎 Risultati per <strong>“' . esc_html(wp_unslash($_GET['s'])) . '”</strong> in <strong>tutte le pagine</strong> (titolo, artista, versione, anno, curiosità o nome della pagina). <a href="' . esc_url($base) . '">Azzera la ricerca</a></p>';
    } elseif ($cur && ($pg = ir_page($cur))) {
        $vw = ($curDec !== '' && in_array($curDec, ir_page_decs($pg), true)) ? ir_dec_page($pg, $curDec) : $pg;
        echo '<p class="ir-fb-now">Stai vedendo <strong>' . esc_html($vw['nome']) . '</strong>, nell’ordine in cui compaiono sul sito (dal più vecchio). Il decennio lo decide l’anno del brano. <a href="' . esc_url($vw['url']) . '" target="_blank">Apri la pagina ↗</a></p>';
    } elseif ($isDup) {
        echo '<p class="ir-fb-now">' . ($dupN ? 'Questi brani compaiono più di una volta (stesso video YouTube, oppure stesso titolo e artista). Quelli uguali sono uno sotto l’altro: tieni quello giusto e sposta l’altro nel cestino.' : 'Nessun doppione: ogni brano è presente una volta sola. ✔') . '</p>';
    }
    echo '</div>';
});

add_action('admin_head', function () {
    $sc = get_current_screen();
    if (!$sc || $sc->post_type !== 'ir_brano') return;
    echo '<style>
    .ir-filterbox{background:#14111c;color:#ddd;border-radius:8px;padding:14px 16px;margin:14px 0 8px;border-left:4px solid #ff2a8a}
    .ir-fb-top{display:flex;flex-wrap:wrap;gap:8px;align-items:center;margin-bottom:12px}
    .ir-fb-hint{color:#9a94a8;font-size:12px;margin-left:6px}
    .ir-fb-search{display:inline-flex;gap:0;margin:0}
    .ir-fb-search input[type=search]{background:#0b0910;color:#fff;border:1px solid #3a3450;border-radius:4px 0 0 4px;padding:5px 10px;min-width:200px;font-size:14px;line-height:1.4}
    .ir-fb-search input[type=search]:focus{border-color:#16ff5c;box-shadow:none;outline:0}
    .ir-fb-search button{background:#16ff5c;color:#0b0910;border:0;border-radius:0 4px 4px 0;padding:6px 12px;font-weight:700;cursor:pointer}
    .ir-filterbox{clear:both}
    @media (max-width:782px){
      .ir-filterbox{padding:12px 10px;margin-top:8px}
      .ir-fb-top{display:grid;grid-template-columns:1fr 1fr;gap:8px}
      .ir-fb-top>a.ir-fb{justify-content:space-between;padding:10px;font-size:14px;line-height:1.25;min-height:44px}
      .ir-fb-search{grid-column:1/-1;order:-1;display:flex;width:100%}
      .ir-fb-search input[type=search]{flex:1;min-width:0;font-size:18px;padding:12px 14px;min-height:52px;border-radius:6px 0 0 6px}
      .ir-fb-search button{font-size:18px;padding:0 20px;min-height:52px;border-radius:0 6px 6px 0}
      .ir-fb-hint{display:none}
      .post-php.post-type-ir_brano #screen-meta-links,.post-new-php.post-type-ir_brano #screen-meta-links{display:none}
    }
    .ir-fb-groups{display:flex;flex-wrap:wrap;gap:14px}
    .ir-fb-group{background:#1d1928;border-radius:6px;padding:8px 10px;border-top:3px solid var(--c,#ff2a8a)}
    .ir-fb-name{font-size:11px;font-weight:700;letter-spacing:.12em;text-transform:uppercase;color:var(--c,#fff);margin-bottom:6px}
    .ir-fb-row{display:flex;flex-wrap:wrap;gap:6px}
    .ir-fb-sub{margin-top:8px;padding:6px 8px;border-left:3px solid var(--c,#fff);background:#16131f;border-radius:4px}
    .ir-fb-sub .ir-fb-name{margin-bottom:4px}
    a.ir-fb{display:inline-flex;gap:6px;align-items:center;padding:6px 10px;border-radius:4px;background:#2a2537;color:#fff;text-decoration:none;font-weight:600;font-size:13px;border:1px solid transparent}
    a.ir-fb b{background:#0b0910;color:#16ff5c;font-family:monospace;padding:1px 6px;border-radius:3px}
    a.ir-fb:hover{border-color:#fff;color:#fff}
    a.ir-fb.is-on{background:#ff2a8a;color:#fff}
    a.ir-fb.is-warn{background:#8a1020}
    a.ir-fb.is-warn b{color:#ffd600}
    a.ir-fb.is-ok b{color:#16ff5c}
    .ir-fb-now{margin:12px 0 0;color:#fff}
    .ir-fb-now a{color:#00e5ff}
    tr.ir-dup-row td,tr.ir-dup-row th{background:#fff1f1 !important}
    .ir-dup-badge{display:inline-block;background:#d63638;color:#fff;font-weight:700;border-radius:3px;padding:1px 6px;margin-bottom:3px}
    .ir-dup-where{font-size:12px}
    .ir-miss{display:inline-block;background:#d63638;color:#fff;font-size:11px;font-weight:700;border-radius:3px;padding:1px 6px;margin:0 3px 3px 0}
    .ir-ok{color:#00a32a;font-weight:700}
    .column-ir_cur{width:150px}
    a.ir-fb.is-miss{background:#5a1d22}a.ir-fb.is-miss b{color:#ffd600}
    a.ir-fb.is-dv{background:#5a4200}a.ir-fb.is-dv b{color:#ffd600}
    .ir-dv-tag{display:inline-block;background:#ffb300;color:#1d1238;font-size:11px;font-weight:700;border-radius:3px;padding:1px 6px;margin:0 3px 3px 0}
    .column-ir_dup{width:190px}.column-ir_num{width:86px;white-space:nowrap}.ir-n-dec{display:block}.ir-n-sub{display:block;font:600 10px/1.3 sans-serif;color:#9a94a8;text-shadow:none;white-space:normal}.column-ir_cover{width:90px}
    .ir-dup-box{background:#fff1f1;border-left:4px solid #d63638;padding:10px 12px;margin-bottom:14px}
    /* elenco dei brani: righe ben distinte */
    body.edit-php.post-type-ir_brano .wp-list-table tbody tr:nth-child(odd) > *{background:#fff}
    body.edit-php.post-type-ir_brano .wp-list-table tbody tr:nth-child(even) > *{background:#f1ecfa}
    body.edit-php.post-type-ir_brano .wp-list-table tbody tr > *{border-bottom:2px solid #d9d0ea}
    body.edit-php.post-type-ir_brano .wp-list-table .column-title .row-title{font-size:15px;color:#1d1238}
    body.edit-php.post-type-ir_brano .wp-list-table tbody th.column-title{font-weight:400;text-align:left}
    body.edit-php.post-type-ir_brano .wp-list-table td.column-ir_num{font:800 18px/1.2 monospace;color:#ff2a8a}
    body.edit-php.post-type-ir_brano .wp-list-table td.column-ir_artista{font-weight:600;color:#3c2a63}
    .ir-ai-tag{display:inline-block;background:#14111c;color:#16ff5c;font-size:11px;font-weight:700;border-radius:3px;padding:1px 6px;margin:0 3px 3px 0}
    .ir-old-tag{display:inline-block;background:#fff3cd;color:#8a5a00;font-size:11px;font-weight:700;border-radius:3px;padding:1px 6px;margin:0 3px 3px 0}
    @media (max-width:782px){
      body.edit-php.post-type-ir_brano{background:#0e0b14}
      body.edit-php.post-type-ir_brano .wrap > h1, body.edit-php.post-type-ir_brano .subsubsub, body.edit-php.post-type-ir_brano .subsubsub a, body.edit-php.post-type-ir_brano .displaying-num{color:#eee}
      body.edit-php.post-type-ir_brano .wp-list-table{background:transparent;border:0;box-shadow:none}
      body.edit-php.post-type-ir_brano .wp-list-table thead, body.edit-php.post-type-ir_brano .wp-list-table tfoot{display:none}
      body.edit-php.post-type-ir_brano .wp-list-table tbody tr:not(.inline-edit-row):not(.no-items){display:grid!important;grid-template-columns:34px 128px 1fr;column-gap:10px;align-items:start;
        margin:0 0 12px;padding:10px 8px;border-radius:12px;background:#1b1626;border-left:6px solid #ff2a8a;box-shadow:0 3px 10px rgba(0,0,0,.45)}
      body.edit-php.post-type-ir_brano .wp-list-table tbody tr:not(.inline-edit-row):not(.no-items):nth-child(even){background:#151a26;border-left-color:#00e5ff}
      body.edit-php.post-type-ir_brano .wp-list-table tbody tr > *{background:transparent!important;border:0!important;color:#ddd;box-shadow:none}
      body.edit-php.post-type-ir_brano .wp-list-table tbody th.check-column{grid-column:1;grid-row:1/5;padding:6px 0 0 2px!important}
      body.edit-php.post-type-ir_brano .wp-list-table tbody th.check-column input{background:#fff}
      body.edit-php.post-type-ir_brano .wp-list-table tbody td.column-ir_cover{grid-column:2;grid-row:1/5;padding:2px 0!important}
      body.edit-php.post-type-ir_brano .wp-list-table tbody td.column-ir_cover img{width:128px!important;border-radius:6px!important;display:block}
      body.edit-php.post-type-ir_brano .wp-list-table tbody td.column-ir_num{grid-column:3;grid-row:1;width:auto!important;white-space:nowrap!important;word-break:normal!important;overflow-wrap:normal!important;padding:0 40px 0 0!important;font-size:22px;color:#16ff5c;text-shadow:0 0 8px rgba(22,255,92,.5)}
      body.edit-php.post-type-ir_brano .wp-list-table tbody td.column-ir_num::before{content:"N° "!important;position:static!important;display:inline!important;width:auto!important;font-size:12px;color:#9a94a8;text-shadow:none}
      body.edit-php.post-type-ir_brano .wp-list-table tbody td.column-ir_num .ir-n-dec{display:inline}body.edit-php.post-type-ir_brano .wp-list-table tbody td.column-ir_num .ir-n-sub{font-size:10px;color:#9a94a8}
      body.edit-php.post-type-ir_brano .wp-list-table tbody td.column-ir_cover::before{display:none!important}
      body.edit-php.post-type-ir_brano .wp-list-table tbody .column-title{display:block!important;position:relative;grid-column:3;grid-row:3;width:auto!important;padding:2px 40px 0 0!important;text-align:left;font-weight:400;writing-mode:horizontal-tb;word-break:normal}
      body.edit-php.post-type-ir_brano .wp-list-table tbody .column-title .row-title{color:#fff;font-size:17px;line-height:1.25}
      body.edit-php.post-type-ir_brano .wp-list-table tbody .column-title .post-state{color:#ffb300}
      body.edit-php.post-type-ir_brano .wp-list-table tbody tr:not(.inline-edit-row):not(.no-items) td.column-ir_artista{display:block!important;grid-column:3;grid-row:2;padding:2px 40px 0 0!important;color:#ff7ad9;font-size:13px;font-weight:700;text-transform:uppercase;letter-spacing:.04em}
      body.edit-php.post-type-ir_brano .wp-list-table tbody td.column-ir_artista::before{display:none!important}
      body.edit-php.post-type-ir_brano .wp-list-table tbody .column-title .row-actions{padding-top:6px;font-size:14px}
      body.edit-php.post-type-ir_brano .wp-list-table tbody .column-title .row-actions a{color:#00e5ff}
      body.edit-php.post-type-ir_brano .wp-list-table tbody .column-title .row-actions .trash a{color:#ff6b6b}
      body.edit-php.post-type-ir_brano .wp-list-table tbody .column-title .row-actions .inline{display:none!important}
      body.edit-php.post-type-ir_brano .wp-list-table tbody .column-title .row-actions{position:static!important;left:auto!important;display:block}
      body.edit-php.post-type-ir_brano .wp-list-table tbody .column-title .row-actions span{display:inline!important;padding:0!important}
      body.edit-php.post-type-ir_brano .wp-list-table tbody .toggle-row{top:6px;right:0}
      body.edit-php.post-type-ir_brano .wp-list-table tbody .toggle-row::before{color:#fff}
      body.edit-php.post-type-ir_brano .wp-list-table tbody tr.is-expanded td:not(.hidden):not(.column-ir_cover):not(.column-ir_num):not(.column-title):not(.column-ir_artista):not(.check-column){grid-column:1/-1;padding:4px 8px 4px 35%!important;border-top:1px solid #2c2540!important;color:#eee}
      body.edit-php.post-type-ir_brano .wp-list-table tbody tr td::before{color:#9a94a8}
      body.edit-php.post-type-ir_brano .wp-list-table tbody tr td a{color:#00e5ff}
      body.edit-php.post-type-ir_brano .tablenav .tablenav-pages, body.edit-php.post-type-ir_brano .tablenav .displaying-num{color:#eee}
    }
    /* 4.26.153 → 4.26.155: telefono, ogni brano è una scheda ordinata. Con WordPress nuovo la casella è un <td> e il titolo un <th>: niente nomi di tag */
    @media (max-width:760px){
      #the-list > tr:not(.inline-edit-row):not(.no-items){position:relative;display:grid!important;grid-template-columns:120px minmax(0,1fr)!important;
        grid-template-areas:"thumb num" "art art" "tit tit" "ver ver" "vid vid" "pag pag" "anno anno" "cur cur" "dup dup";column-gap:12px;row-gap:10px;padding:12px!important;margin:0 0 12px!important}
      #the-list > tr:not(.inline-edit-row):not(.no-items) > *{min-width:0;width:auto!important;padding:0!important;margin:0;position:static;float:none!important}
      #the-list > tr:not(.inline-edit-row):not(.no-items) > td:not(.column-ir_num)::before{display:none!important;content:none!important}
      #the-list > tr:not(.inline-edit-row):not(.no-items) > .check-column{position:absolute!important;top:16px;left:16px;z-index:3;display:block!important;width:auto!important;height:auto!important}
      #the-list > tr:not(.inline-edit-row):not(.no-items) > .check-column input{margin:0!important;width:24px;height:24px;box-shadow:0 0 0 2px rgba(0,0,0,.5)}
      #the-list > tr:not(.inline-edit-row):not(.no-items) > .check-column label{display:none}
      #the-list > tr:not(.inline-edit-row):not(.no-items) > td.column-ir_cover, #the-list td.column-ir_cover .ir-rq-vbox, #the-list > tr:not(.inline-edit-row):not(.no-items) > td.column-ir_artista{display:contents!important}
      #the-list td.column-ir_cover .ir-rq-thumb, #the-list td.column-ir_cover .ir-rq-nov{grid-area:thumb;align-self:start}
      #the-list td.column-ir_cover img{width:120px!important;height:68px;object-fit:cover;border-radius:8px!important;display:block}
      #the-list td.column-ir_cover .ir-rq-nov{display:flex;align-items:center;justify-content:center;height:68px;border:1px dashed #d63638;border-radius:8px;font-size:13px}
      #the-list .ir-rq-fv{grid-area:vid}#the-list .ir-rq-fa{grid-area:art}#the-list .ir-rq-fve{grid-area:ver}
      #the-list .ir-rq-f{display:block;margin:0}
      #the-list .ir-rq-lb{display:block;font:700 11px/1.2 sans-serif;letter-spacing:.06em;text-transform:uppercase;color:#9a94a8;margin:0 0 4px}
      #the-list .ir-rq-f input, #the-list .ir-rq-f textarea{display:block;width:100%;max-width:none;margin:0;min-height:40px;padding:7px 10px;border-radius:6px;font-size:16px;line-height:1.35;box-sizing:border-box}
      #the-list textarea.ir-rq-a, #the-list textarea.ir-rq-ve, #the-list textarea.ir-rq-t{resize:none;overflow:hidden;white-space:pre-wrap;word-break:break-word}
      #the-list textarea.ir-rq-a{font-weight:700}
      #the-list > tr:not(.inline-edit-row):not(.no-items) > td.column-ir_num{grid-area:num;display:block!important;align-self:center;line-height:1.1;padding-right:30px!important}
      #the-list td.column-ir_num .ir-n-sub{display:block;margin-top:3px}
      #the-list > tr:not(.inline-edit-row):not(.no-items) > .column-title{grid-area:tit;display:block!important;text-align:left}
      #the-list .column-title.has-rq-t > strong{display:none}
      #the-list .column-title .row-actions{padding-top:8px;display:flex!important;gap:20px}
      #the-list .column-title .row-actions span{font-size:0!important}
      #the-list .column-title .row-actions span a, #the-list .column-title .row-actions span button{font-size:15px}
      #the-list > tr:not(.inline-edit-row):not(.no-items) > .column-title .toggle-row{position:absolute;top:8px;right:6px}
      #the-list .ir-rq-player{margin:0 0 10px;max-width:none}
      #the-list > tr:not(.inline-edit-row):not(.no-items) > td.column-ir_genere{grid-area:pag;display:flex!important;flex-wrap:wrap;align-items:center;column-gap:10px}
      #the-list td.column-ir_genere .ir-rq-lb{flex-basis:100%}
      #the-list td.column-ir_genere .ir-rq-g{flex:1;min-width:0;max-width:none;min-height:42px;border-radius:6px;font-size:16px}
      #the-list td.column-ir_genere .ir-rq-glink{flex:none;margin:0;font-size:13px;white-space:nowrap}
      #the-list > tr:not(.inline-edit-row):not(.no-items) > td.column-ir_anno{grid-area:anno;display:block!important}
      #the-list td.column-ir_anno .ir-rq{display:flex;flex-wrap:wrap;align-items:center;gap:8px;max-width:none}
      #the-list td.column-ir_anno .ir-rq-lb{flex-basis:100%;margin:0}
      #the-list td.column-ir_anno .ir-rq-y{width:110px;min-height:42px;border-radius:6px;margin:0;font-size:16px}
      #the-list td.column-ir_anno .ir-rq-go{min-height:42px;padding:0 18px;font-size:15px;line-height:40px}
      #the-list td.column-ir_anno .ir-rq-msg{flex:1 1 auto;flex-basis:auto;font-size:13px}
      #the-list > tr:not(.inline-edit-row):not(.no-items) > td.column-ir_cur{grid-area:cur;display:flex!important;flex-wrap:wrap;align-items:center;gap:6px}
      #the-list td.column-ir_cur > div{display:inline-flex;margin:0}
      #the-list td.column-ir_cur .ir-miss, #the-list td.column-ir_cur .ir-ai-tag, #the-list td.column-ir_cur .ir-old-tag, #the-list td.column-ir_cur .ir-dv-tag{margin:0;font-size:12px;padding:3px 8px;border-radius:12px}
      #the-list td.column-ir_cur .ir-cq-open{margin-left:auto;min-height:38px;font-size:14px;line-height:36px}
      #the-list > tr:not(.inline-edit-row):not(.no-items) > td.column-ir_dup{grid-area:dup}
      #the-list > tr.is-expanded:not(.inline-edit-row) > td.column-ir_dup{display:block!important}
      #the-list > tr:not(.inline-edit-row):not(.no-items) > td.column-ir_lr{grid-column:1/-1;display:block!important}
    }
    </style>';
});

/* nella scheda del brano: avviso se è un doppione, anche mentre incolli il link */
add_action('edit_form_after_title', function ($post) {
    if ($post->post_type !== 'ir_brano') return;
    $d = ir_dupes();
    echo '<div id="ir_dup_box" class="ir-dup-box"' . (empty($d[$post->ID]) ? ' style="display:none"' : '') . '><strong>⚠ Attenzione, doppione:</strong> <span id="ir_dup_list">';
    if (!empty($d[$post->ID])) foreach ($d[$post->ID] as $o) printf('%s <a href="%s">%s · n° %d</a>. ', $o['why'] === 'yt' ? 'Lo stesso video è già in' : 'La stessa canzone è già in', esc_url(get_edit_post_link($o['id'])), esc_html($o['pag']), $o['n']);
    echo '</span></div>';
    ?>
    <script>
    (function(){
      var i=document.getElementById('ir_youtube'); if(!i) return; var t;
      function vid(s){var m=String(s).match(/(?:v=|youtu\.be\/|embed\/|shorts\/|live\/)([A-Za-z0-9_-]{11})/);if(m)return m[1];return /^[A-Za-z0-9_-]{11}$/.test(String(s).trim())?String(s).trim():''}
      i.addEventListener('input',function(){clearTimeout(t);t=setTimeout(function(){
        var v=vid(i.value); if(!v) return;
        var f=new FormData(); f.append('action','ir_dupcheck'); f.append('yt',v); f.append('id','<?php echo (int) $post->ID; ?>'); f.append('_wpnonce','<?php echo esc_js(wp_create_nonce('ir_dupcheck')); ?>');
        fetch(ajaxurl,{method:'POST',body:f,credentials:'same-origin'}).then(function(r){return r.json()}).then(function(r){
          var box=document.getElementById('ir_dup_box'),l=document.getElementById('ir_dup_list');
          if(r&&r.success&&r.data.length){l.innerHTML=r.data.map(function(o){return 'Lo stesso video è già in <a href="'+o.url+'">'+o.pag+' · n° '+o.n+'</a>. '}).join('');box.style.display='';}
          else box.style.display='none';
        });
      },350)});
    })();
    <?php if (in_array($post->post_status, ['auto-draft', 'draft', 'pending'], true)): ?>
    /* 4.24.14: quando premi Pubblica controllo subito se la canzone c'è già (stesso titolo + artista, oppure stesso video) */
    (function(){
      var ok=false, busy=false;
      function v(x){var e=document.getElementById(x);return e?e.value.trim():''}
      function vid(s){var m=String(s).match(/(?:v=|youtu\.be\/|embed\/|shorts\/|live\/)([A-Za-z0-9_-]{11})/);if(m)return m[1];return /^[A-Za-z0-9_-]{11}$/.test(String(s).trim())?String(s).trim():''}
      window.addEventListener('submit',function(e){
        var form=e.target; if(!form||form.id!=='post'||ok) return;
        var sub=e.submitter; if(!sub||(sub.id!=='publish'&&sub.id!=='save-post')) return;
        var title=v('title'), artist=v('ir_artista'), yt=vid(v('ir_youtube'));
        if(!title&&!yt) return;
        e.preventDefault(); e.stopImmediatePropagation(); if(busy) return; busy=true;
        var f=new FormData(); f.append('action','ir_dupcheck'); f.append('yt',yt); f.append('title',title); f.append('artist',artist); f.append('id','<?php echo (int) $post->ID; ?>'); f.append('_wpnonce','<?php echo esc_js(wp_create_nonce('ir_dupcheck')); ?>');
        function go(){ ok=true; busy=false; sub.click(); }
        fetch(ajaxurl,{method:'POST',body:f,credentials:'same-origin'}).then(function(r){return r.json()}).then(function(r){
          var d=(r&&r.success)?r.data:[];
          if(!d.length){ go(); return; }
          var box=document.getElementById('ir_dup_box'),l=document.getElementById('ir_dup_list');
          l.innerHTML=d.map(function(o){return (o.why==='yt'?'Lo stesso video è già in ':'La stessa canzone è già in ')+'<a href="'+o.url+'">'+o.pag+' · n° '+o.n+'</a>. '}).join('');
          box.style.display=''; box.scrollIntoView({behavior:'smooth',block:'center'});
          var txt=d.map(function(o){return '• '+o.t+' — '+o.a+' ('+o.pag+', n° '+o.n+')'+(o.why==='yt'?' · stesso video':'')}).join('\n');
          if(confirm('⚠ Questo brano c\'è già:\n\n'+txt+'\n\nVuoi pubblicarlo lo stesso?\n\nOK = pubblica comunque · Annulla = non pubblicare')) go();
          else busy=false;
        }).catch(function(){ go(); }); // se il controllo non risponde, non blocco il salvataggio
      },true);
    })();
    <?php endif; ?>
    </script>
    <?php
});
add_action('wp_ajax_ir_dupcheck', function () {
    if (!current_user_can('edit_posts') || !check_ajax_referer('ir_dupcheck', '_wpnonce', false)) wp_send_json_error();
    $yt = ir_youtube_id(wp_unslash($_POST['yt'] ?? '')); $me = (int) ($_POST['id'] ?? 0);
    $tk = ir_norm(wp_unslash($_POST['title'] ?? '')); $ak = ir_norm(wp_unslash($_POST['artist'] ?? ''), true);
    $found = []; // id => perché
    if ($yt) foreach (get_posts(['post_type' => 'ir_brano', 'post_status' => ['publish', 'draft', 'pending', 'private', 'future'], 'numberposts' => 20, 'fields' => 'ids', 'meta_key' => '_ir_youtube', 'meta_value' => $yt, 'post__not_in' => [$me]]) as $id) $found[(int) $id] = 'yt';
    if ($tk !== '') { // 4.24.14: stessa canzone = stesso titolo e stesso artista (senza maiuscole, accenti, parentesi, "feat.")
        global $wpdb;
        $rows = $wpdb->get_results($wpdb->prepare("SELECT p.ID, p.post_title, m.meta_value ar FROM {$wpdb->posts} p LEFT JOIN {$wpdb->postmeta} m ON m.post_id=p.ID AND m.meta_key='_ir_artista'
            WHERE p.post_type='ir_brano' AND p.post_status IN ('publish','draft','pending','private','future') AND p.ID<>%d", $me), ARRAY_A);
        foreach ($rows as $r) {
            if (ir_norm($r['post_title']) !== $tk) continue;
            if ($ak !== '' && ir_norm($r['ar'], true) !== $ak) continue;
            if (!isset($found[(int) $r['ID']])) $found[(int) $r['ID']] = 'song';
        }
    }
    $gen = ir_genres(); $out = [];
    foreach (array_slice($found, 0, 20, true) as $id => $why) { $g = get_post_meta($id, '_ir_genere', true); $out[] = ['why' => $why, 't' => esc_html(get_the_title($id)), 'a' => esc_html(get_post_meta($id, '_ir_artista', true)), 'url' => esc_url(get_edit_post_link($id, 'raw')), 'pag' => esc_html(isset($gen[$g]) ? $gen[$g]['label'] : $g), 'n' => (int) get_post_field('menu_order', $id)]; }
    wp_send_json_success($out);
});

/* 4.26.50: salva / ripristina lo stile del sito e tema di Natale */
function ir_stile_snapshot() { return ['tema' => ir_tema(), 'font' => ir_font_pair(), 'fx' => get_option('ir_effetto', 'tema'), 't' => time()]; }
function ir_stile_apply($st) {
    $GLOBALS['ir_tema_keep_font'] = 1;
    update_option('ir_tema', $st['tema']);
    update_option('ir_font_pair', $st['font']);
    update_option('ir_effetto', $st['fx']);
    unset($GLOBALS['ir_tema_keep_font']);
    if (function_exists('ir_flush_cache')) ir_flush_cache();
}
foreach (['ir_stile_salva', 'ir_stile_torna', 'ir_stile_natale'] as $ir_act) {
    add_action('admin_post_' . $ir_act, function () use ($ir_act) {
        if (!current_user_can('manage_options') || !wp_verify_nonce($_GET['_wpnonce'] ?? '', 'ir_stile')) wp_die('Permesso negato.');
        $msg = 'salvato';
        if ($ir_act === 'ir_stile_salva') update_option('ir_stile_mio', ir_stile_snapshot(), false);
        elseif ($ir_act === 'ir_stile_torna') { $m = get_option('ir_stile_mio'); if (is_array($m)) ir_stile_apply($m); $msg = 'tornato'; }
        else {
            if (ir_tema() !== 'natale') update_option('ir_stile_mio', ir_stile_snapshot(), false);
            ir_stile_apply(['tema' => 'natale', 'font' => ir_font_pair(), 'fx' => 'tema']);
            $msg = 'natale';
        }
        wp_safe_redirect(add_query_arg('ir_stile', $msg, wp_get_referer() ?: admin_url('admin.php?page=ir-impostazioni'))); exit;
    });
}
