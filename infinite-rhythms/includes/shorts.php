<?php
if (!defined('ABSPATH')) exit;
/* 4.26.150 (Andrea, 19/12/2026) — gli Shorts del canale anche sul sito.
   - Ogni brano può avere il suo Short (campo _ir_short = id di 11 caratteri, _ir_short_d = quando è stato aggiunto),
     scelto nel riquadro "🎬 Short YouTube" della scheda oppure nel pannello "🎬 Shorts sul sito" (cartella YouTube).
   - Sul sito: pulsante 🎬 nella scheda del brano (accanto a cuore, condividi e commenti) e riquadro nel "Lo sapevi che…".
     Lo Short si guarda DENTRO il sito, in una finestra verticale con il player di YouTube (niente video caricati sul sito).
   - In Home la fila "Gli ultimi Shorts" (sezione spegnibile e spostabile in Impostazioni → Home), nascosta se non ce ne sono. */

function ir_sh_icon() {
    return '<svg viewBox="0 0 24 24" aria-hidden="true"><rect x="6" y="2.5" width="12" height="19" rx="3.5" fill="none" stroke="currentColor" stroke-width="2"/><path d="M10.5 9v6l4.5-3z" fill="currentColor"/></svg>';
}

/** 4.26.151: copertina verticale dello Short (oardefault). Se YouTube non ce l'ha, quella larga (hqdefault) ingrandita
    in modo che resti solo la striscia centrale con lo Short, senza le bande sfocate ai lati. */
function ir_sh_img($sid) {
    $sid = esc_attr($sid);
    $hq = "this.onerror=this.onload=null;this.classList.add('is-hq');this.src='https://i.ytimg.com/vi/" . $sid . "/hqdefault.jpg'";
    // data-tb: le anteprime degli Shorts non passano dal controllo delle bande delle schede (Thumbs in ir.js)
    return '<img src="https://i.ytimg.com/vi/' . $sid . '/oardefault.jpg" alt="" loading="lazy" decoding="async" width="720" height="1280" data-tb="1"'
        . ' onerror="' . $hq . '" onload="if(this.naturalWidth&lt;200){' . $hq . '}">';
}
/** Titolo corto per la fila in Home: senza le parti tra parentesi (es. "Move Your Body"). */
function ir_sh_short_title($t) { $s = trim(preg_replace('~\s*[\(\[][^\)\]]*[\)\]]~u', '', (string) $t)); return $s !== '' ? $s : (string) $t; }

/** Salva (o toglie, con testo vuoto) lo Short di un brano. Restituisce '' se va bene, altrimenti il motivo. */
function ir_sh_set($pid, $raw) {
    $pid = (int) $pid;
    if (!$pid || get_post_type($pid) !== 'ir_brano') return 'Brano non trovato.';
    $raw = trim((string) $raw);
    $old = (string) get_post_meta($pid, '_ir_short', true);
    if ($raw === '') {
        if ($old !== '') { delete_post_meta($pid, '_ir_short'); delete_post_meta($pid, '_ir_short_d'); ir_flush_cache(); }
        return '';
    }
    $id = ir_youtube_id($raw);
    if ($id === '') return 'Il link non sembra di YouTube. Incolla il link dello Short (es. youtube.com/shorts/…).';
    if ($id === (string) get_post_meta($pid, '_ir_youtube', true)) return 'Questo è il video della canzone, non lo Short: incolla il link dello Short.';
    if ($id === $old) return '';
    update_post_meta($pid, '_ir_short', $id);
    update_post_meta($pid, '_ir_short_d', time());
    ir_flush_cache();
    return '';
}

/** Gli ultimi Shorts (il più nuovo per primo): [ ['s','id','a','t','g','p'], … ]. */
function ir_sh_latest($n = 10) {
    $ids = get_posts(['post_type' => 'ir_brano', 'post_status' => 'publish', 'numberposts' => (int) $n, 'fields' => 'ids', 'no_found_rows' => true,
        'meta_key' => '_ir_short_d', 'orderby' => 'meta_value_num', 'order' => 'DESC',
        'meta_query' => [['key' => '_ir_short', 'value' => '', 'compare' => '!=']]]);
    $out = [];
    foreach ($ids as $pid) {
        $s = (string) get_post_meta($pid, '_ir_short', true);
        if (!preg_match('~^[A-Za-z0-9_-]{11}$~', $s)) continue;
        $out[] = ['s' => $s, 'id' => (string) get_post_meta($pid, '_ir_youtube', true), 'a' => (string) get_post_meta($pid, '_ir_artista', true),
            't' => html_entity_decode(get_the_title($pid), ENT_QUOTES, 'UTF-8'), 'g' => (string) get_post_meta($pid, '_ir_genere', true), 'p' => (int) $pid];
        if (function_exists('ir_case_show')) ir_case_show($out[count($out) - 1]); // 4.26.161
    }
    return $out;
}

/* ---------- sul sito ---------- */
/** Fila "Gli ultimi Shorts" della Home (solo le miniature: lo Short parte quando lo tocchi). */
function ir_sh_home_row() {
    $L = ir_sh_latest(10);
    if (!$L) return '';
    $o = '<div class="ir-shorts-row" role="list">';
    foreach ($L as $x) {
        $g = ir_page($x['g']);
        $o .= '<button class="ir-short-tile" type="button" role="listitem" data-short="' . esc_attr($x['s']) . '" data-song="' . esc_attr($x['id']) . '" data-a="' . esc_attr($x['a']) . '" data-t="' . esc_attr($x['t']) . '" data-snd="open"'
            . ($g ? ' style="--c:' . esc_attr($g['color']) . '"' : '') . ' aria-label="' . esc_attr('Guarda lo Short: ' . $x['t'] . ' – ' . $x['a']) . '">'
            . '<span class="ir-short-img">' . ir_sh_img($x['s']) 
            . '<span class="ir-short-play">' . ir_icon('play') . '</span></span>'
            . '<span class="ir-short-txt">' . ($g ? '<span class="ir-short-g">' . esc_html($g['nome']) . '</span>' : '') . '<b>' . esc_html(ir_sh_short_title($x['t'])) . '</b><span>' . esc_html($x['a']) . '</span></span></button>';
    }
    return $o . '</div>';
}

/** 4.26.152: tutti gli Shorts per la finestra (si scorrono uno dopo l'altro come su YouTube). Tenuti in memoria finché non cambia un brano. */
function ir_sh_feed() {
    $k = 'ir_sh_feed_' . (int) get_option('ir_cache_ver', 1);
    $f = get_transient($k);
    if (is_array($f)) return $f;
    $f = [];
    foreach (ir_sh_latest(60) as $x) $f[] = ['s' => $x['s'], 'id' => $x['id'], 'a' => $x['a'], 't' => $x['t'], 'g' => $x['g']];
    set_transient($k, $f, DAY_IN_SECONDS);
    return $f;
}

/** Finestra degli Shorts: si scorrono in verticale, il player di YouTube si crea solo per quello in vista. */
function ir_sh_modal_html() {
    $yt = (string) (ir_settings()['youtube'] ?? 'https://www.youtube.com/@andreasnetwork');
    $sub = $yt . (strpos($yt, '?') === false ? '?' : '&') . 'sub_confirmation=1';
    return '<div class="ir-fixed ir-modal ir-shortwin" id="irShort" hidden role="dialog" aria-modal="true" aria-label="Shorts del canale"><div class="ir-modal-back" data-close></div><div class="ir-win">'
        . '<div class="ir-win-bar"><span class="ir-win-dots"><i></i><i></i><i></i></span><span>🎬 Shorts</span>'
        . '<button class="ir-win-x ir-short-fs" id="irShortFs" type="button" data-snd="none" aria-label="Schermo intero" title="Schermo intero" hidden>' . ir_icon('expand') . '</button>'
        . '<button class="ir-win-x" type="button" data-close data-snd="none" aria-label="Chiudi">' . ir_icon('close') . '</button></div>'
        . '<div class="ir-win-body"><div class="ir-short-feed" id="irShortFeed" data-sub="' . esc_url($sub) . '" data-yt="' . esc_attr(ir_icon('yt')) . '"></div></div>'
        . '</div></div>';
}

/* ---------- nella scheda del brano: riquadro a lato ---------- */
add_action('add_meta_boxes', function () {
    add_meta_box('ir_short_box', '🎬 Short YouTube', 'ir_sh_metabox', 'ir_brano', 'side', 'high');
});
function ir_sh_metabox($post) {
    wp_nonce_field('ir_sh_save', 'ir_sh_nonce');
    $s = (string) get_post_meta($post->ID, '_ir_short', true);
    ?>
    <p style="margin:0 0 6px;color:#646970;font-size:12px">Se hai fatto uno Short su questo brano, incolla qui il suo link: sul sito si guarda nella scheda del brano e compare in Home tra "Gli ultimi Shorts".</p>
    <input type="text" name="ir_short" value="<?php echo esc_attr($s !== '' ? 'https://youtube.com/shorts/' . $s : ''); ?>" placeholder="https://youtube.com/shorts/…" autocomplete="off" autocapitalize="off" spellcheck="false" style="width:100%;font-size:16px;min-height:40px">
    <?php if ($s !== ''): ?><p style="margin:8px 0 0"><img src="https://i.ytimg.com/vi/<?php echo esc_attr($s); ?>/hqdefault.jpg" alt="" style="width:100%;aspect-ratio:9/16;object-fit:cover;border-radius:8px;max-width:160px"></p><?php endif; ?>
    <p style="margin:6px 0 0;color:#646970;font-size:12px">Lascia vuoto per non averlo. Si salva con “Aggiorna”.</p>
    <?php
}
add_action('save_post_ir_brano', function ($pid) {
    if (!isset($_POST['ir_sh_nonce']) || !wp_verify_nonce($_POST['ir_sh_nonce'], 'ir_sh_save')) return;
    if ((defined('DOING_AUTOSAVE') && DOING_AUTOSAVE) || wp_is_post_revision($pid) || !current_user_can('edit_post', $pid)) return;
    $err = ir_sh_set($pid, wp_unslash((string) ($_POST['ir_short'] ?? '')));
    if ($err !== '') set_transient('ir_sh_err_' . get_current_user_id(), $err, 60);
});
add_action('admin_notices', function () {
    $k = 'ir_sh_err_' . get_current_user_id(); $e = get_transient($k);
    if (!$e) return;
    delete_transient($k);
    echo '<div class="notice notice-error is-dismissible"><p>🎬 Short non salvato: ' . esc_html($e) . '</p></div>';
});

/* ---------- pannello "🎬 Shorts sul sito" ---------- */
add_action('admin_menu', function () {
    add_submenu_page('infinite-rhythms', 'Shorts sul sito', '🎬 Shorts sul sito', 'edit_posts', 'ir-shorts', 'ir_sh_page');
}, 33);

function ir_sh_page() {
    if (!current_user_can('edit_posts')) return;
    $msg = ''; $bad = '';
    if (isset($_POST['ir_sh_do']) && check_admin_referer('ir_sh_page')) {
        $pid = (int) ($_POST['pid'] ?? 0);
        if (!current_user_can('edit_post', $pid)) $bad = 'Non puoi modificare questo brano.';
        elseif ($_POST['ir_sh_do'] === 'del') { ir_sh_set($pid, ''); $msg = '🗑️ Short tolto dal brano.'; }
        else {
            $raw = wp_unslash((string) ($_POST['link'] ?? ''));
            if (trim($raw) === '') $bad = 'Incolla il link dello Short.';
            else { $bad = ir_sh_set($pid, $raw); if ($bad === '') $msg = '✅ Fatto: lo Short ora si vede in «' . html_entity_decode(get_the_title($pid), ENT_QUOTES, 'UTF-8') . '» e in Home.'; }
        }
    }
    $all = ir_sh_latest(500);
    $pick = [];
    foreach (ir_get_tracks() as $t) {
        if (empty($t['p'])) continue;
        $pg = ir_page($t['g']);
        $pick[] = ['p' => (int) $t['p'], 't' => wp_strip_all_tags($t['t']), 'a' => wp_strip_all_tags($t['a']), 'y' => $t['y'], 'g' => $pg ? $pg['nome'] : $t['g'], 's' => (string) ($t['s'] ?? '')];
    }
    ?>
    <div class="wrap ir-shp"><h1>🎬 Shorts sul sito</h1>
    <style>
      .ir-shp .card{max-width:900px;padding:12px 16px;margin:12px 0;box-sizing:border-box}
      .ir-shp table{width:100%;border-collapse:collapse}.ir-shp td{padding:8px 6px;border-top:1px solid #eee;vertical-align:middle}
      .ir-shp small{color:#646970}.ir-shp .th{width:54px}.ir-shp .th img{width:54px;height:96px;object-fit:cover;border-radius:6px;display:block;background:#111}
      .ir-shp .acts{white-space:nowrap;text-align:right}.ir-shp .acts form{display:inline}
      .ir-shp input[type=text],.ir-shp input[type=search]{font-size:16px;min-height:42px;width:100%;box-sizing:border-box}
      .ir-shp .res{list-style:none;margin:8px 0 0;padding:0;max-height:360px;overflow:auto;border:1px solid #dcdcde;border-radius:6px}
      .ir-shp .res li{padding:8px 10px;border-top:1px solid #f0f0f1;cursor:pointer}.ir-shp .res li:first-child{border-top:0}
      .ir-shp .res li:hover{background:#f0f6fc}.ir-shp .res b{display:block}
      .ir-shp .tag{display:inline-block;background:#ff2a8a;color:#fff;border-radius:3px;padding:0 5px;font-size:11px;margin-left:4px}
      .ir-shp .sel{background:#14111c;color:#fff;border-left:6px solid #ff2a8a;border-radius:6px;padding:10px 12px;margin:10px 0}
      @media(max-width:782px){.ir-shp td{border:0;padding:4px}.ir-shp tr{border-top:1px solid #ddd}
        .ir-shp td.info{width:auto}.ir-shp .acts{display:block;text-align:left;white-space:normal}.ir-shp .acts .button{margin:4px 4px 0 0;min-height:40px}
        .ir-shp tr{display:grid;grid-template-columns:62px minmax(0,1fr);padding:8px 0}.ir-shp td.acts{grid-column:1/-1}
        .ir-shp .button-primary{width:100%;min-height:44px}}
    </style>
    <?php if ($msg): ?><div class="notice notice-success"><p><?php echo esc_html($msg); ?></p></div><?php endif; ?>
    <?php if ($bad): ?><div class="notice notice-error"><p><?php echo esc_html($bad); ?></p></div><?php endif; ?>
    <div class="card">
      <p>Collega ogni Short del canale al suo brano. Sul sito lo Short si guarda nella scheda del brano (pulsante 🎬 e riquadro nel "Lo sapevi che…") e i più nuovi compaiono in Home nella fila <b>"Gli ultimi Shorts"</b>.</p>
      <p><small>I video restano su YouTube: il sito mostra il player di YouTube, quindi ogni visione conta anche sul canale. La fila in Home si sposta o si spegne in Impostazioni → Home.</small></p>
    </div>
    <div class="card"><h2>➕ Aggiungi o cambia</h2>
      <label for="irShQ"><b>1. Cerca il brano</b></label>
      <input type="search" id="irShQ" placeholder="Titolo o artista (es. jaguar)" autocomplete="off">
      <ul class="res" id="irShRes" hidden></ul>
      <form method="post" id="irShForm" hidden><?php wp_nonce_field('ir_sh_page'); ?>
        <div class="sel" id="irShSel"></div>
        <input type="hidden" name="pid" id="irShPid">
        <label for="irShLink"><b>2. Incolla il link dello Short</b></label>
        <input type="text" name="link" id="irShLink" autocomplete="off" autocapitalize="off" spellcheck="false" placeholder="https://youtube.com/shorts/…">
        <p><small>Nell'app YouTube: apri lo Short → Condividi → Copia link.</small></p>
        <button class="button button-primary" name="ir_sh_do" value="set">💾 Salva lo Short</button>
      </form>
    </div>
    <div class="card"><h2>I tuoi Shorts sul sito (<?php echo count($all); ?>)</h2>
      <?php if (!$all): ?><p>Nessuno per ora.</p><?php else: ?><table>
      <?php foreach ($all as $x): ?>
        <tr><td class="th"><img src="https://i.ytimg.com/vi/<?php echo esc_attr($x['s']); ?>/hqdefault.jpg" alt="" loading="lazy"></td>
          <td class="info"><b><?php echo esc_html($x['t']); ?></b><br><small><?php echo esc_html($x['a']); ?></small></td>
          <td class="acts"><a class="button" href="<?php echo esc_url('https://youtube.com/shorts/' . $x['s']); ?>" target="_blank" rel="noopener">↗ YouTube</a>
            <a class="button" href="<?php echo esc_url(get_edit_post_link($x['p'])); ?>">✏️ Brano</a>
            <form method="post"><?php wp_nonce_field('ir_sh_page'); ?><input type="hidden" name="pid" value="<?php echo (int) $x['p']; ?>"><button class="button" name="ir_sh_do" value="del" onclick="return confirm('Togliere lo Short da questo brano? Su YouTube resta.')">🗑️</button></form></td></tr>
      <?php endforeach; ?></table><?php endif; ?>
    </div></div>
    <script>(function(){
      var L=<?php echo wp_json_encode($pick); ?>,q=document.getElementById('irShQ'),ul=document.getElementById('irShRes'),fm=document.getElementById('irShForm');
      var esc=function(s){return String(s).replace(/[&<>"]/g,function(c){return{'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;'}[c];});};
      var norm=function(s){return String(s).normalize('NFD').replace(/[\u0300-\u036f]/g,'').toLowerCase();};
      var cur=[];
      q.addEventListener('input',function(){var w=norm(q.value).split(/\s+/).filter(Boolean);
        if(!w.length||q.value.trim().length<2){ul.hidden=true;return;}
        cur=L.filter(function(x){var h=norm(x.t+' '+x.a+' '+x.y);return w.every(function(k){return h.indexOf(k)>=0;});}).slice(0,25);
        ul.innerHTML=cur.length?cur.map(function(x,i){return '<li data-i="'+i+'"><b>'+esc(x.t)+(x.s?'<span class="tag">🎬 ha lo Short</span>':'')+'</b><small>'+esc(x.a)+(x.y?' · '+esc(x.y):'')+' · '+esc(x.g)+'</small></li>';}).join(''):'<li>Nessun brano trovato.</li>';
        ul.hidden=false;});
      ul.addEventListener('click',function(e){var li=e.target.closest('li[data-i]');if(!li)return;var x=cur[+li.getAttribute('data-i')];
        document.getElementById('irShPid').value=x.p;document.getElementById('irShSel').innerHTML='🎵 <b>'+esc(x.t)+'</b> — '+esc(x.a);
        var s=document.getElementById('irShLink');s.value=x.s?'https://youtube.com/shorts/'+x.s:'';fm.hidden=false;ul.hidden=true;s.focus();});
    })();</script>
    <?php
}
