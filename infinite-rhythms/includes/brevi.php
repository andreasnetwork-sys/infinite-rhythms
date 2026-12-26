<?php
if (!defined('ABSPATH')) exit;
/* 4.26.148 (Andrea, 18/12/2026) — indirizzi brevi dei brani: infiniterhythms.it/jaguar apre subito la pagina del brano
   (stesso effetto del link "Condividi": ?brano=ID, la scheda viene portata in vista ed evidenziata).
   Servono per il finale degli Shorts (dove i link non si toccano) e per i commenti su YouTube.
   - l'indirizzo breve sta nel brano (campo _ir_breve), si sceglie nel riquadro "🔗 Indirizzo breve" della scheda
     oppure nel pannello "🔗 Indirizzi brevi" (cartella YouTube e importa);
   - una pagina o un articolo di WordPress con lo stesso nome vince sempre: l'indirizzo breve scatta solo quando
     WordPress non trova niente (pagina 404), quindi non può rompere pagine esistenti;
   - redirect 302 (non permanente): se Andrea cambia brano, il link vecchio va subito su quello nuovo. */

/** Pulisce un indirizzo breve: minuscole, lettere, numeri e trattini, al massimo 40 caratteri. */
function ir_br_clean($s) {
    $s = sanitize_title(remove_accents(wp_unslash((string) $s)));
    $s = trim(preg_replace('~-+~', '-', preg_replace('~[^a-z0-9-]~', '', strtolower($s))), '-');
    return substr($s, 0, 40);
}

/** Nomi che non si possono usare (parti di WordPress o del sito). */
function ir_br_reserved() {
    return ['wp-admin', 'wp-login', 'wp-content', 'wp-includes', 'wp-json', 'admin', 'login', 'dashboard', 'feed', 'rss', 'comments',
        'xmlrpc', 'sitemap', 'sitemap_index', 'robots', 'favicon', 'page', 'search', 'author', 'category', 'tag', 'embed', 'trackback',
        'brano', 'brani', 'app', 'manifest', 'sw'];
}

/** Il brano che ha questo indirizzo breve (ID del post) oppure 0. */
function ir_br_find($slug) {
    $slug = ir_br_clean($slug);
    if ($slug === '') return 0;
    $ids = get_posts(['post_type' => 'ir_brano', 'post_status' => 'publish', 'numberposts' => 1, 'fields' => 'ids', 'no_found_rows' => true,
        'meta_key' => '_ir_breve', 'meta_value' => $slug]);
    return $ids ? (int) $ids[0] : 0;
}

/** Tutti gli indirizzi brevi: [ slug => post_id ]. */
function ir_br_all() {
    global $wpdb;
    $rows = $wpdb->get_results("SELECT m.post_id, m.meta_value FROM {$wpdb->postmeta} m JOIN {$wpdb->posts} p ON p.ID = m.post_id
        WHERE m.meta_key = '_ir_breve' AND m.meta_value <> '' AND p.post_type = 'ir_brano' AND p.post_status NOT IN ('trash','auto-draft')");
    $out = [];
    foreach ((array) $rows as $r) $out[(string) $r->meta_value] = (int) $r->post_id;
    ksort($out);
    return $out;
}

/** Controlla se un indirizzo breve si può dare al brano $pid. Restituisce '' se va bene, altrimenti il motivo. */
function ir_br_problem($slug, $pid) {
    if ($slug === '') return 'L\'indirizzo è vuoto: usa lettere, numeri e trattini.';
    if (in_array($slug, ir_br_reserved(), true) || strpos($slug, 'wp-') === 0) return '«' . $slug . '» è un nome riservato di WordPress: scegline un altro.';
    if (ctype_digit($slug)) return 'Usa almeno una lettera (solo numeri non va bene).';
    $o = ir_br_find($slug);
    if ($o && $o !== (int) $pid) return '«' . $slug . '» è già usato da «' . html_entity_decode(get_the_title($o), ENT_QUOTES, 'UTF-8') . '».';
    $pg = get_page_by_path($slug, OBJECT, ['page', 'post']);
    if ($pg && $pg->post_status !== 'trash') return 'C\'è già una pagina del sito che si chiama «' . $slug . '»: scegli un altro nome.';
    return '';
}

/** Salva (o toglie, con slug vuoto) l'indirizzo breve di un brano. Restituisce '' se tutto ok, altrimenti il motivo. */
function ir_br_set($pid, $raw) {
    $pid = (int) $pid;
    if (!$pid || get_post_type($pid) !== 'ir_brano') return 'Brano non trovato.';
    $slug = ir_br_clean($raw);
    if (trim((string) $raw) === '') { delete_post_meta($pid, '_ir_breve'); return ''; }
    $err = ir_br_problem($slug, $pid);
    if ($err !== '') return $err;
    update_post_meta($pid, '_ir_breve', $slug);
    return '';
}

/** Indirizzo completo (con https) e scritta corta da mettere negli Shorts (senza https e senza www). */
function ir_br_url($slug) { return home_url('/' . $slug); }
function ir_br_label($slug) { return preg_replace('~^https?://(www\.)?~i', '', ir_br_url($slug)); }

/** Dove porta il brano: la sua pagina con ?brano=ID (e la raccolta, nei Live Party). */
function ir_br_target($pid) {
    $vid = (string) get_post_meta($pid, '_ir_youtube', true);
    $g = (string) get_post_meta($pid, '_ir_genere', true);
    $pg = $g !== '' ? ir_page($g) : null;
    $base = ($pg && !empty($pg['url'])) ? $pg['url'] : home_url('/');
    $args = [];
    if (function_exists('ir_is_live_page') && ir_is_live_page($g) && function_exists('ir_lr_all')) {
        $r = (string) get_post_meta($pid, '_ir_live_grp', true);
        if ($r !== '' && isset(ir_lr_all()[$r])) $args['raccolta'] = $r;
    }
    if (preg_match('~^[A-Za-z0-9_-]{11}$~', $vid)) $args['brano'] = $vid;
    return $args ? add_query_arg($args, $base) : $base;
}

/* ---------- sul sito: /jaguar → pagina del brano ---------- */
add_action('template_redirect', function () {
    if (is_admin() || !is_404()) return;
    $path = (string) parse_url((string) ($_SERVER['REQUEST_URI'] ?? ''), PHP_URL_PATH);
    $home = (string) parse_url(home_url('/'), PHP_URL_PATH);
    if ($home !== '' && $home !== '/' && strpos($path, $home) === 0) $path = substr($path, strlen($home));
    $path = trim(rawurldecode($path), '/');
    if (preg_match('~^brano/(\d+)$~i', $path, $m)) { // 4.26.249: /brano/ID, per i brani senza indirizzo breve (testi degli Shorts)
        $pid = get_post_type((int) $m[1]) === 'ir_brano' && get_post_status((int) $m[1]) === 'publish' ? (int) $m[1] : 0;
    } else {
        if ($path === '' || !preg_match('~^[A-Za-z0-9-]{1,40}$~', $path)) return;
        $pid = ir_br_find(strtolower($path));
    }
    if (!$pid) return;
    nocache_headers();
    wp_safe_redirect(ir_br_target($pid), 302);
    exit;
}, 0); // prima dei "forse cercavi…" di WordPress, che potrebbero mandare altrove

/* ---------- nella scheda del brano: riquadro a lato ---------- */
add_action('add_meta_boxes', function () {
    add_meta_box('ir_breve_box', '🔗 Indirizzo breve', 'ir_br_metabox', 'ir_brano', 'side', 'high');
});
function ir_br_metabox($post) {
    wp_nonce_field('ir_br_save', 'ir_br_nonce');
    $s = (string) get_post_meta($post->ID, '_ir_breve', true);
    $host = preg_replace('~^https?://(www\.)?~i', '', home_url('/'));
    ?>
    <p style="margin:0 0 6px;color:#646970;font-size:12px">Un indirizzo corto che apre subito questo brano, da scrivere nel finale degli Shorts o nei commenti (es. <b><?php echo esc_html($host); ?>jaguar</b>).</p>
    <div style="display:flex;align-items:center;gap:2px;font-size:14px"><span style="color:#646970;white-space:nowrap"><?php echo esc_html($host); ?></span>
      <input type="text" name="ir_breve" id="ir_breve" value="<?php echo esc_attr($s); ?>" placeholder="es. jaguar" autocomplete="off" autocapitalize="off" spellcheck="false" style="flex:1;min-width:0;font-size:16px;min-height:40px"></div>
    <p style="display:flex;gap:6px;flex-wrap:wrap;margin:8px 0 0">
      <button type="button" class="button" id="ir_breve_sug">💡 Proponi</button>
      <?php if ($s !== ''): ?><button type="button" class="button" data-ir-copy="<?php echo esc_attr(ir_br_url($s)); ?>">📋 Copia il link</button>
      <a class="button" href="<?php echo esc_url(ir_br_url($s)); ?>" target="_blank" rel="noopener">↗ Prova</a><?php endif; ?>
    </p>
    <p style="margin:6px 0 0;color:#646970;font-size:12px">Lascia vuoto per non averlo. Si salva con “Aggiorna”.</p>
    <script>(function(){
      var b=document.getElementById('ir_breve_sug'),f=document.getElementById('ir_breve');
      if(b)b.addEventListener('click',function(){var t=(document.getElementById('title')||{}).value||'';
        f.value=t.normalize('NFD').replace(/[\u0300-\u036f]/g,'').toLowerCase().replace(/\(.*?\)|\[.*?\]/g,'').replace(/^(the|il|lo|la|i|gli|le|l')\s+/,'').replace(/[^a-z0-9]+/g,'-').replace(/^-+|-+$/g,'').slice(0,24).replace(/-+$/,'');});
      document.addEventListener('click',function(e){var c=e.target.closest&&e.target.closest('[data-ir-copy]');if(!c)return;e.preventDefault();var u=c.getAttribute('data-ir-copy'),old=c.textContent;
        var ok=function(){c.textContent='✅ Copiato';setTimeout(function(){c.textContent=old;},1500);};
        if(navigator.clipboard&&navigator.clipboard.writeText)navigator.clipboard.writeText(u).then(ok,function(){prompt('Copia il link:',u);});else prompt('Copia il link:',u);});
    })();</script>
    <?php
}
add_action('save_post_ir_brano', function ($pid) {
    if (!isset($_POST['ir_br_nonce']) || !wp_verify_nonce($_POST['ir_br_nonce'], 'ir_br_save')) return;
    if ((defined('DOING_AUTOSAVE') && DOING_AUTOSAVE) || wp_is_post_revision($pid) || !current_user_can('edit_post', $pid)) return;
    $raw = (string) ($_POST['ir_breve'] ?? '');
    if (ir_br_clean($raw) === (string) get_post_meta($pid, '_ir_breve', true) && trim($raw) !== '') return;
    $err = ir_br_set($pid, $raw);
    if ($err !== '') set_transient('ir_br_err_' . get_current_user_id(), $err, 60);
});
add_action('admin_notices', function () {
    $k = 'ir_br_err_' . get_current_user_id(); $e = get_transient($k);
    if (!$e) return;
    delete_transient($k);
    echo '<div class="notice notice-error is-dismissible"><p>🔗 Indirizzo breve non salvato: ' . esc_html($e) . '</p></div>';
});

/* ---------- pannello "🔗 Indirizzi brevi" ---------- */
add_action('admin_menu', function () {
    add_submenu_page('infinite-rhythms', 'Indirizzi brevi', '🔗 Indirizzi brevi', 'edit_posts', 'ir-brevi', 'ir_br_page');
}, 33);

function ir_br_page() {
    if (!current_user_can('edit_posts')) return;
    $msg = ''; $bad = '';
    if (isset($_POST['ir_br_do']) && check_admin_referer('ir_br_page')) {
        $pid = (int) ($_POST['pid'] ?? 0);
        if (!current_user_can('edit_post', $pid)) $bad = 'Non puoi modificare questo brano.';
        elseif ($_POST['ir_br_do'] === 'del') { delete_post_meta($pid, '_ir_breve'); $msg = '🗑️ Indirizzo breve tolto.'; }
        else {
            $raw = (string) ($_POST['slug'] ?? '');
            if (trim($raw) === '') $bad = 'Scrivi l\'indirizzo breve.';
            else { $bad = ir_br_set($pid, $raw); if ($bad === '') $msg = '✅ Fatto: ' . ir_br_label(ir_br_clean($raw)) . ' apre «' . html_entity_decode(get_the_title($pid), ENT_QUOTES, 'UTF-8') . '».'; }
        }
    }
    $all = ir_br_all();
    $pick = [];
    foreach (ir_get_tracks() as $t) {
        if (empty($t['p'])) continue;
        $pg = ir_page($t['g']);
        $pick[] = ['p' => (int) $t['p'], 't' => wp_strip_all_tags($t['t']), 'a' => wp_strip_all_tags($t['a']), 'y' => $t['y'], 'g' => $pg ? $pg['nome'] : $t['g']];
    }
    $by = array_flip($all);
    foreach ($pick as &$x) $x['s'] = $by[$x['p']] ?? ''; unset($x);
    $host = preg_replace('~^https?://(www\.)?~i', '', home_url('/'));
    ?>
    <div class="wrap ir-br"><h1>🔗 Indirizzi brevi</h1>
    <style>
      .ir-br .card{max-width:900px;padding:12px 16px;margin:12px 0;box-sizing:border-box}
      .ir-br table{width:100%;border-collapse:collapse}.ir-br td{padding:8px 6px;border-top:1px solid #eee;vertical-align:middle}
      .ir-br .lnk{font-weight:700;font-size:15px;word-break:break-all}.ir-br small{color:#646970}
      .ir-br .acts{white-space:nowrap;text-align:right}.ir-br .acts form{display:inline}
      .ir-br input[type=text],.ir-br input[type=search]{font-size:16px;min-height:42px;width:100%;box-sizing:border-box}
      .ir-br .res{list-style:none;margin:8px 0 0;padding:0;max-height:360px;overflow:auto;border:1px solid #dcdcde;border-radius:6px}
      .ir-br .res li{padding:8px 10px;border-top:1px solid #f0f0f1;cursor:pointer}.ir-br .res li:first-child{border-top:0}
      .ir-br .res li:hover,.ir-br .res li.on{background:#f0f6fc}.ir-br .res b{display:block}
      .ir-br .tag{display:inline-block;background:#ff2a8a;color:#fff;border-radius:3px;padding:0 5px;font-size:11px;margin-left:4px}
      .ir-br .pre{display:flex;align-items:center;gap:2px}.ir-br .pre span{color:#646970;white-space:nowrap}
      .ir-br .sel{background:#14111c;color:#fff;border-left:6px solid #ff2a8a;border-radius:6px;padding:10px 12px;margin:10px 0}
      @media(max-width:782px){.ir-br td{display:block;border:0;padding:2px 0}.ir-br tr{display:block;border-top:1px solid #ddd;padding:8px 0}
        .ir-br .acts{text-align:left;white-space:normal}.ir-br .acts .button{margin:4px 4px 0 0;min-height:40px}.ir-br .button-primary{width:100%;min-height:44px}}
    </style>
    <?php if ($msg): ?><div class="notice notice-success"><p><?php echo esc_html($msg); ?></p></div><?php endif; ?>
    <?php if ($bad): ?><div class="notice notice-error"><p><?php echo esc_html($bad); ?></p></div><?php endif; ?>
    <div class="card">
      <p>Un indirizzo breve come <b><?php echo esc_html($host); ?>jaguar</b> apre subito la pagina del brano, con la scheda già in vista. Scrivilo nel finale degli Shorts (lì i link non si toccano) o nei commenti su YouTube.</p>
      <p><small>Se un giorno crei una pagina del sito con lo stesso nome, vince la pagina. Se cambi brano a un indirizzo, chi lo apre va subito sul brano nuovo.</small></p>
    </div>
    <div class="card"><h2>➕ Aggiungi o cambia</h2>
      <label for="irBrQ"><b>1. Cerca il brano</b></label>
      <input type="search" id="irBrQ" placeholder="Titolo o artista (es. jaguar)" autocomplete="off">
      <ul class="res" id="irBrRes" hidden></ul>
      <form method="post" id="irBrForm" hidden><?php wp_nonce_field('ir_br_page'); ?>
        <div class="sel" id="irBrSel"></div>
        <input type="hidden" name="pid" id="irBrPid">
        <label for="irBrSlug"><b>2. Scegli l'indirizzo</b></label>
        <div class="pre"><span><?php echo esc_html($host); ?></span><input type="text" name="slug" id="irBrSlug" autocomplete="off" autocapitalize="off" spellcheck="false" placeholder="es. jaguar"></div>
        <p><small>Solo lettere, numeri e trattini. Corto e facile da ricordare.</small></p>
        <button class="button button-primary" name="ir_br_do" value="set">💾 Salva l'indirizzo breve</button>
      </form>
    </div>
    <div class="card"><h2>I tuoi indirizzi brevi (<?php echo count($all); ?>)</h2>
      <?php if (!$all): ?><p>Nessuno per ora.</p><?php else: ?><table>
      <?php foreach ($all as $s => $pid): ?>
        <tr><td><span class="lnk"><?php echo esc_html(ir_br_label($s)); ?></span><br>
          <small><?php echo esc_html(get_post_meta($pid, '_ir_artista', true) . ' — ' . html_entity_decode(get_the_title($pid), ENT_QUOTES, 'UTF-8')); ?></small></td>
          <td class="acts"><button type="button" class="button" data-ir-copy="<?php echo esc_attr(ir_br_url($s)); ?>">📋 Copia</button>
            <a class="button" href="<?php echo esc_url(ir_br_url($s)); ?>" target="_blank" rel="noopener">↗ Prova</a>
            <a class="button" href="<?php echo esc_url(get_edit_post_link($pid)); ?>">✏️ Brano</a>
            <form method="post"><?php wp_nonce_field('ir_br_page'); ?><input type="hidden" name="pid" value="<?php echo (int) $pid; ?>"><button class="button" name="ir_br_do" value="del" onclick="return confirm('Togliere questo indirizzo breve?')">🗑️</button></form></td></tr>
      <?php endforeach; ?></table><?php endif; ?>
    </div></div>
    <script>(function(){
      var L=<?php echo wp_json_encode($pick); ?>,q=document.getElementById('irBrQ'),ul=document.getElementById('irBrRes'),fm=document.getElementById('irBrForm');
      var esc=function(s){return String(s).replace(/[&<>"]/g,function(c){return{'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;'}[c];});};
      var norm=function(s){return String(s).normalize('NFD').replace(/[\u0300-\u036f]/g,'').toLowerCase();};
      var sug=function(t){return norm(t).replace(/\(.*?\)|\[.*?\]/g,'').replace(/^(the|il|lo|la|i|gli|le|l')\s+/,'').replace(/[^a-z0-9]+/g,'-').replace(/^-+|-+$/g,'').slice(0,24).replace(/-+$/,'');};
      var cur=[];
      q.addEventListener('input',function(){var w=norm(q.value).split(/\s+/).filter(Boolean);
        if(!w.length||q.value.trim().length<2){ul.hidden=true;return;}
        cur=L.filter(function(x){var h=norm(x.t+' '+x.a+' '+x.y);return w.every(function(k){return h.indexOf(k)>=0;});}).slice(0,25);
        ul.innerHTML=cur.length?cur.map(function(x,i){return '<li data-i="'+i+'"><b>'+esc(x.t)+(x.s?'<span class="tag">/'+esc(x.s)+'</span>':'')+'</b><small>'+esc(x.a)+(x.y?' · '+esc(x.y):'')+' · '+esc(x.g)+'</small></li>';}).join(''):'<li>Nessun brano trovato.</li>';
        ul.hidden=false;});
      ul.addEventListener('click',function(e){var li=e.target.closest('li[data-i]');if(!li)return;var x=cur[+li.getAttribute('data-i')];
        document.getElementById('irBrPid').value=x.p;document.getElementById('irBrSel').innerHTML='🎵 <b>'+esc(x.t)+'</b> — '+esc(x.a);
        var s=document.getElementById('irBrSlug');s.value=x.s||sug(x.t);fm.hidden=false;ul.hidden=true;s.focus();});
      document.addEventListener('click',function(e){var c=e.target.closest&&e.target.closest('[data-ir-copy]');if(!c)return;e.preventDefault();var u=c.getAttribute('data-ir-copy'),old=c.textContent;
        var ok=function(){c.textContent='✅ Copiato';setTimeout(function(){c.textContent=old;},1500);};
        if(navigator.clipboard&&navigator.clipboard.writeText)navigator.clipboard.writeText(u).then(ok,function(){prompt('Copia il link:',u);});else prompt('Copia il link:',u);});
    })();</script>
    <?php
}

/* ---------- il primo: /jaguar per Knights of the Jaguar (scelto da Andrea) ---------- */
add_action('admin_init', function () {
    if (get_option('ir_br_jaguar_done')) return;
    global $wpdb;
    $pid = (int) $wpdb->get_var($wpdb->prepare("SELECT ID FROM {$wpdb->posts} WHERE post_type = 'ir_brano' AND post_status = 'publish' AND post_title LIKE %s ORDER BY ID ASC LIMIT 1", '%' . $wpdb->esc_like('Knights of the Jaguar') . '%'));
    if (!$pid) return; // il brano non c'è ancora: si riprova alla prossima apertura del pannello
    update_option('ir_br_jaguar_done', 1, false);
    if (!ir_br_find('jaguar') && get_post_meta($pid, '_ir_breve', true) === '') ir_br_set($pid, 'jaguar');
});
