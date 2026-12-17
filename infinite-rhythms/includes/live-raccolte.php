<?php
if (!defined('ABSPATH')) exit;
/* 4.26.125 — 🎉 Raccolte di House → Live Party (richiesta di Andrea del 13/12/2026).
   In Live Party i live set si dividono in raccolte (es. "Angels of Love"): ogni raccolta è un pulsante con la copertina
   scelta da Andrea, il nome e una descrizione; premendolo si vedono solo i suoi party.
   Le raccolte stanno nell'opzione ir_live_grp (slug => nome, img = id dell'immagine nella Libreria media, desc, ord);
   ogni brano sa la sua raccolta in _ir_live_grp. Si creano dal pannello "🎉 Raccolte Live Party" o durante l'importazione. */

function ir_lr_all() {
    $g = get_option('ir_live_grp', []);
    if (!is_array($g)) $g = [];
    uasort($g, function ($a, $b) { return ((int) ($a['ord'] ?? 0)) <=> ((int) ($b['ord'] ?? 0)) ?: strcasecmp((string) $a['nome'], (string) $b['nome']); });
    return $g;
}
function ir_lr_img($r, $size = 'medium_large') {
    $id = (int) ($r['img'] ?? 0);
    $u = $id ? wp_get_attachment_image_url($id, $size) : '';
    return $u ? $u : (string) ($r['url'] ?? '');
}
/** Crea o aggiorna una raccolta e ne restituisce lo slug. */
function ir_lr_save($slug, $nome, $img, $desc, $ord = null) {
    $nome = trim(sanitize_text_field((string) $nome));
    if ($nome === '') return '';
    $all = get_option('ir_live_grp', []); if (!is_array($all)) $all = [];
    if ($slug === '' || !isset($all[$slug])) {
        $base = sanitize_title($nome); if ($base === '') $base = 'raccolta';
        $slug = $base; $i = 2; while (isset($all[$slug])) $slug = $base . '-' . $i++;
    }
    $img = (int) $img;
    $all[$slug] = ['nome' => $nome, 'img' => $img, 'url' => $img ? (string) wp_get_attachment_image_url($img, 'medium_large') : '',
        'desc' => trim(sanitize_textarea_field((string) $desc)), 'ord' => $ord === null ? (int) ($all[$slug]['ord'] ?? count($all)) : (int) $ord];
    update_option('ir_live_grp', $all, false);
    return $slug;
}
/** Dalla scelta fatta nell'importazione (campo lr: {"s":"slug"} oppure {"n":{"nome":..,"img":..,"desc":..}}) allo slug. */
function ir_lr_from_post() {
    $lr = json_decode(wp_unslash((string) ($_POST['lr'] ?? '')), true);
    if (!is_array($lr)) return '';
    if (!empty($lr['s'])) { $s = sanitize_title((string) $lr['s']); return isset(ir_lr_all()[$s]) ? $s : ''; }
    if (!empty($lr['n']['nome'])) { // stesso nome di una raccolta che c'è già: si usa quella
        $nm = mb_strtolower(trim(sanitize_text_field((string) $lr['n']['nome'])));
        foreach (ir_lr_all() as $s => $r) if (mb_strtolower(trim((string) $r['nome'])) === $nm) return $s;
        return ir_lr_save('', $lr['n']['nome'], (int) ($lr['n']['img'] ?? 0), (string) ($lr['n']['desc'] ?? ''));
    }
    return '';
}
function ir_lr_counts() {
    global $wpdb;
    $r = $wpdb->get_results("SELECT m.meta_value g, COUNT(*) n FROM {$wpdb->postmeta} m JOIN {$wpdb->posts} p ON p.ID=m.post_id AND p.post_type='ir_brano' AND p.post_status='publish' WHERE m.meta_key='_ir_live_grp' GROUP BY m.meta_value", ARRAY_A);
    $o = []; foreach ((array) $r as $x) $o[$x['g']] = (int) $x['n'];
    return $o;
}

/* ---------- scelta della raccolta nelle pagine di importazione ---------- */
/** $sel = id della tendina del genere: il riquadro compare solo quando il genere è Live Party. */
function ir_lr_picker($sel) {
    wp_enqueue_media();
    $all = ir_lr_all();
    ob_start(); ?>
    <div class="ir-lr-pick" id="irLrPick" hidden style="border:2px solid #ff2a8a;border-radius:10px;padding:10px 14px;margin:10px 0;background:#fff7fb">
      <p style="margin:4px 0 8px"><b>🎉 Raccolta di Live Party</b> <small>(il pulsante con la copertina dove vanno questi party)</small></p>
      <label>Raccolta<br><select id="irLrSel" style="width:100%;max-width:560px;min-height:40px;font-size:16px">
        <option value="">— nessuna (restano in “Altri live”) —</option>
        <?php foreach ($all as $s => $r) printf('<option value="%s">%s</option>', esc_attr($s), esc_html($r['nome'])); ?>
        <option value="__new">➕ Nuova raccolta…</option>
      </select></label>
      <div id="irLrNew" hidden>
        <label>Nome del pulsante<br><input type="text" id="irLrNome" class="regular-text" placeholder="es. Angels of Love" style="width:100%;max-width:560px;min-height:40px;font-size:16px"></label>
        <p style="margin:8px 0"><button type="button" class="button" id="irLrImgBtn">🖼️ Scegli la copertina</button> <img id="irLrImgPrev" alt="" style="display:none;width:72px;height:72px;object-fit:cover;border-radius:8px;vertical-align:middle;margin-left:8px"><input type="hidden" id="irLrImg" value="0"></p>
        <label>Descrizione<br><textarea id="irLrDesc" rows="3" style="width:100%;max-width:560px;font-size:16px" placeholder="Due righe sulla serata o sul locale"></textarea></label>
      </div>
    </div>
    <script>
    (function(){
      var LIVE=<?php echo wp_json_encode(ir_full_title_pages()); ?>, g=document.getElementById(<?php echo wp_json_encode($sel); ?>), box=document.getElementById('irLrPick'), sel=document.getElementById('irLrSel'), nw=document.getElementById('irLrNew');
      function upd(){ box.hidden=!g||LIVE.indexOf(g.value)<0; nw.hidden=sel.value!=='__new'; }
      if(g) g.addEventListener('change',upd); sel.addEventListener('change',upd); upd();
      var fr=null; document.getElementById('irLrImgBtn').addEventListener('click',function(e){ e.preventDefault(); if(!window.wp||!wp.media) return;
        if(!fr){ fr=wp.media({title:'Copertina della raccolta',button:{text:'Usa questa immagine'},library:{type:'image'},multiple:false});
          fr.on('select',function(){ var a=fr.state().get('selection').first().toJSON(); document.getElementById('irLrImg').value=a.id; var p=document.getElementById('irLrImgPrev'); p.src=(a.sizes&&(a.sizes.thumbnail||a.sizes.medium)||a).url; p.style.display='inline-block'; }); }
        fr.open(); });
      /* valore da mandare con "Aggiungi" (stringa JSON, vuota se il genere non è Live Party) */
      window.irLrValue=function(){ if(box.hidden||!sel.value) return '';
        if(sel.value!=='__new') return JSON.stringify({s:sel.value});
        var n=document.getElementById('irLrNome').value.trim(); if(!n) return '';
        return JSON.stringify({n:{nome:n,img:+document.getElementById('irLrImg').value||0,desc:document.getElementById('irLrDesc').value}}); };
      window.irLrCheck=function(){ if(!box.hidden&&sel.value==='__new'&&!document.getElementById('irLrNome').value.trim()){ alert('Scrivi il nome della nuova raccolta (o scegli “nessuna”).'); return false; } return true; };
      /* dopo l'aggiunta: la raccolta nuova diventa una voce della tendina */
      window.irLrAdded=function(slug,nome){ if(!slug||sel.querySelector('option[value="'+slug+'"]')) { if(slug) sel.value=slug; upd(); return; }
        var o=document.createElement('option'); o.value=slug; o.textContent=nome; sel.insertBefore(o,sel.lastElementChild); sel.value=slug; upd(); };
    })();
    </script>
    <?php return ob_get_clean();
}

/* ---------- pannello 🎉 Raccolte Live Party ---------- */
add_action('admin_menu', function () {
    add_submenu_page('infinite-rhythms', 'Raccolte di Live Party', '🎉 Raccolte Live Party', 'edit_posts', 'ir-live-raccolte', 'ir_lr_page');
}, 32);

add_action('admin_post_ir_lr_save', function () {
    if (!current_user_can('edit_posts') || !check_admin_referer('ir_lr')) wp_die('Permesso negato');
    $msg = 'ok';
    $all = get_option('ir_live_grp', []); if (!is_array($all)) $all = [];
    if (!empty($_POST['del'])) { // elimina una raccolta: i suoi party restano in Live Party, in "Altri live"
        $s = sanitize_title(wp_unslash($_POST['del']));
        if (isset($all[$s])) { unset($all[$s]); update_option('ir_live_grp', $all, false); delete_metadata('post', 0, '_ir_live_grp', $s, true); $msg = 'del'; }
    } else {
        foreach ((array) ($_POST['g'] ?? []) as $s => $r) {
            $s = sanitize_title($s); if (!isset($all[$s]) || !is_array($r)) continue;
            ir_lr_save($s, wp_unslash($r['nome'] ?? ''), (int) ($r['img'] ?? 0), wp_unslash($r['desc'] ?? ''), (int) ($r['ord'] ?? 0));
        }
        if (!empty($_POST['new']['nome'])) ir_lr_save('', wp_unslash($_POST['new']['nome']), (int) ($_POST['new']['img'] ?? 0), wp_unslash($_POST['new']['desc'] ?? ''), 999);
        $valid = ir_lr_all();
        foreach ((array) ($_POST['t'] ?? []) as $pid => $s) { // a quale raccolta va ogni live
            $pid = (int) $pid; $s = sanitize_title(wp_unslash($s));
            if (!$pid || get_post_type($pid) !== 'ir_brano') continue;
            if ($s !== '' && isset($valid[$s])) update_post_meta($pid, '_ir_live_grp', $s); else delete_post_meta($pid, '_ir_live_grp');
        }
    }
    if (function_exists('ir_flush_cache')) ir_flush_cache();
    wp_safe_redirect(admin_url('admin.php?page=ir-live-raccolte&fatto=' . $msg)); exit;
});

function ir_lr_page() {
    if (!current_user_can('edit_posts')) return;
    wp_enqueue_media();
    $all = ir_lr_all(); $cnt = ir_lr_counts();
    $live = [];
    foreach (ir_full_title_pages() as $k) foreach (ir_get_tracks($k) as $t) if (!empty($t['p'])) $live[] = $t;
    ?>
    <div class="wrap ir-lr"><h1>🎉 Raccolte di Live Party</h1>
    <style>.ir-lr{max-width:920px}.ir-lr .card{max-width:none;padding:14px 18px;margin:12px 0}.ir-lr label{display:block;margin:8px 0}
    .ir-lr input[type=text],.ir-lr textarea,.ir-lr select{width:100%;max-width:600px;font-size:16px}.ir-lr input[type=text],.ir-lr select{min-height:40px}
    .ir-lr .g{display:grid;grid-template-columns:110px 1fr;gap:14px;align-items:start}.ir-lr .cov{width:110px;height:110px;border-radius:10px;object-fit:cover;background:#eee;display:block}
    .ir-lr .cov-b{margin-top:6px;width:110px}.ir-lr .t{display:grid;grid-template-columns:1fr 220px;gap:10px;align-items:center;padding:8px 0;border-top:1px solid #eee}
    .ir-lr .bar{position:sticky;bottom:0;background:#fff;padding:10px 0;border-top:1px solid #ddd;z-index:5}.ir-lr .bar .button{min-height:44px;font-size:16px}
    @media(max-width:782px){.ir-lr .g{grid-template-columns:1fr}.ir-lr .t{grid-template-columns:1fr}.ir-lr .bar .button{width:100%}}</style>
    <?php if (!empty($_GET['fatto'])): ?><div class="notice notice-success is-dismissible"><p><?php echo $_GET['fatto'] === 'del' ? 'Raccolta eliminata: i suoi party sono rimasti in Live Party, in “Altri live”.' : 'Salvato ✔'; ?></p></div><?php endif; ?>
    <p>Ogni raccolta è un pulsante in House → Live Party, con la sua copertina, il nome e la descrizione. Premendolo si vedono solo i suoi party. I live senza raccolta stanno sotto, in “Altri live”.</p>
    <form method="post" action="<?php echo esc_url(admin_url('admin-post.php')); ?>" id="irLrForm">
      <input type="hidden" name="action" value="ir_lr_save"><?php wp_nonce_field('ir_lr'); ?>
      <?php foreach ($all as $s => $r): $img = ir_lr_img($r, 'thumbnail'); ?>
      <div class="card"><div class="g">
        <div><img class="cov" src="<?php echo esc_url($img); ?>" alt=""<?php echo $img ? '' : ' style="visibility:hidden"'; ?>><input type="hidden" class="img" name="g[<?php echo esc_attr($s); ?>][img]" value="<?php echo (int) ($r['img'] ?? 0); ?>"><button type="button" class="button cov-b">🖼️ Copertina</button></div>
        <div><label>Nome del pulsante<br><input type="text" name="g[<?php echo esc_attr($s); ?>][nome]" value="<?php echo esc_attr($r['nome']); ?>"></label>
          <label>Descrizione<br><textarea rows="3" name="g[<?php echo esc_attr($s); ?>][desc]"><?php echo esc_textarea($r['desc'] ?? ''); ?></textarea></label>
          <label style="max-width:200px">Posizione <small>(1 = primo)</small><br><input type="number" min="0" max="999" name="g[<?php echo esc_attr($s); ?>][ord]" value="<?php echo (int) ($r['ord'] ?? 0); ?>" style="min-height:40px;font-size:16px;width:100px"></label>
          <p><?php echo (int) ($cnt[$s] ?? 0); ?> party · <button type="submit" class="button-link" style="color:#b32d2e" name="del" value="<?php echo esc_attr($s); ?>" onclick="return confirm('Elimino la raccolta “<?php echo esc_js($r['nome']); ?>”? I party restano sul sito, in “Altri live”.');">🗑 Elimina la raccolta</button></p></div>
      </div></div>
      <?php endforeach; ?>
      <div class="card"><h2 style="margin-top:0">➕ Nuova raccolta</h2><div class="g">
        <div><img class="cov" src="" alt="" style="visibility:hidden"><input type="hidden" class="img" name="new[img]" value="0"><button type="button" class="button cov-b">🖼️ Copertina</button></div>
        <div><label>Nome del pulsante<br><input type="text" name="new[nome]" placeholder="es. Angels of Love"></label><label>Descrizione<br><textarea rows="3" name="new[desc]"></textarea></label></div>
      </div></div>
      <?php if ($live): ?>
      <div class="card"><h2 style="margin-top:0">I live e la loro raccolta</h2><p>Cambia la raccolta di un live e premi “Salva”.</p>
        <?php foreach ($live as $t): $cur = (string) get_post_meta($t['p'], '_ir_live_grp', true); $tt = (string) get_post_meta($t['p'], '_ir_yt_t', true); ?>
        <div class="t"><span><?php echo esc_html($tt !== '' ? $tt : trim($t['a'] . ' - ' . $t['t'], ' -')); ?></span><select name="t[<?php echo (int) $t['p']; ?>]"><option value="">— Altri live —</option><?php foreach ($all as $s => $r) printf('<option value="%s"%s>%s</option>', esc_attr($s), selected($cur, $s, false), esc_html($r['nome'])); ?></select></div>
        <?php endforeach; ?>
      </div>
      <?php endif; ?>
      <div class="bar"><button type="submit" class="button button-primary">💾 Salva</button></div>
    </form>
    <script>
    (function(){ document.querySelectorAll('.ir-lr .cov-b').forEach(function(b){ var fr=null; b.addEventListener('click',function(e){ e.preventDefault(); if(!window.wp||!wp.media) return;
      if(!fr){ fr=wp.media({title:'Copertina della raccolta',button:{text:'Usa questa immagine'},library:{type:'image'},multiple:false});
        fr.on('select',function(){ var a=fr.state().get('selection').first().toJSON(), w=b.parentNode; w.querySelector('.img').value=a.id; var im=w.querySelector('.cov'); im.src=(a.sizes&&(a.sizes.medium||a.sizes.thumbnail)||a).url; im.style.visibility='visible'; }); }
      fr.open(); }); }); })();
    </script>
    </div>
    <?php
}

/* ---------- sul sito: pulsanti delle raccolte e pagina di una raccolta ---------- */
/** Divide i live: [html dei pulsanti/intestazione, brani da mostrare]. Con ?raccolta=slug solo quella raccolta. */
function ir_lr_view($page, $tracks) {
    $all = ir_lr_all();
    if (!$all) return ['', $tracks, null];
    $by = []; $rest = [];
    foreach ($tracks as $t) { $g = (string) ($t['r'] ?? ''); if ($g !== '' && isset($all[$g])) $by[$g][] = $t; else $rest[] = $t; }
    $base = $page['url'] ?: home_url('/');
    $cur = isset($_GET['raccolta']) ? sanitize_title(wp_unslash((string) $_GET['raccolta'])) : '';
    if ($cur !== '' && isset($all[$cur])) {
        $r = $all[$cur]; $img = ir_lr_img($r, 'large');
        // 4.26.129 (Andrea): subito il logo del party e poi i brani; la descrizione si apre con "La storia" accanto ai brani
        $h = '<section class="ir-wrap ir-lr-head"><a class="ir-lr-back" href="' . esc_url($base) . '">← Tutte le raccolte</a>'
            . ($img ? '<div class="ir-lr-logo"><img src="' . esc_url($img) . '" alt="' . esc_attr($r['nome']) . '" loading="eager" decoding="async"></div>' : '<h2 class="ir-lr-name">' . esc_html($r['nome']) . '</h2>')
            . '</section>';
        return [$h, $by[$cur] ?? [], $r];
    }
    $h = '<section class="ir-wrap ir-lr-sec" aria-label="Raccolte"><div class="ir-lr-grid">';
    foreach ($all as $s => $r) {
        $img = ir_lr_img($r);
        // 4.26.129 (Andrea): solo la copertina, intera, senza scritte sotto
        $h .= '<a class="ir-lr-btn' . ($img ? '' : ' no-img') . '" href="' . esc_url(add_query_arg('raccolta', $s, $base)) . '" aria-label="' . esc_attr($r['nome'] . ' · ' . count($by[$s] ?? []) . ' party') . '">'
            . ($img ? '<img src="' . esc_url($img) . '" alt="' . esc_attr($r['nome']) . '" loading="lazy" decoding="async">' : '<b>' . esc_html($r['nome']) . '</b>') . '</a>';
    }
    $h .= '</div></section>';
    if ($rest) $h .= '<h2 class="ir-wrap ir-lr-other">Altri live</h2>';
    return [$h, $rest, null];
}

/* ---------- 4.26.140 (Andrea): nell'elenco dei brani di Live Party, colonna "Raccolta" per spostare un live da una raccolta all'altra ---------- */
function ir_lr_list_on() { return is_admin() && !empty($_GET['ir_genere']) && function_exists('ir_is_live_page') && ir_is_live_page(sanitize_key(wp_unslash($_GET['ir_genere']))); }
add_filter('manage_ir_brano_posts_columns', function ($c) {
    if (!ir_lr_list_on()) return $c;
    $o = [];
    foreach ($c as $k => $v) { $o[$k] = $v; if ($k === 'ir_genere') $o['ir_lr'] = '🎉 Raccolta'; }
    if (!isset($o['ir_lr'])) $o['ir_lr'] = '🎉 Raccolta';
    return $o;
}, 20);
add_action('manage_ir_brano_posts_custom_column', function ($col, $id) {
    if ($col !== 'ir_lr') return;
    $cur = (string) get_post_meta($id, '_ir_live_grp', true);
    if (!current_user_can('edit_post', $id)) { $a = ir_lr_all(); echo esc_html($a[$cur]['nome'] ?? 'Altri live'); return; }
    echo '<select class="ir-lr-mv" data-id="' . (int) $id . '" data-old="' . esc_attr($cur) . '" aria-label="Raccolta"><option value="">— Altri live —</option>';
    foreach (ir_lr_all() as $s => $r) printf('<option value="%s"%s>%s</option>', esc_attr($s), selected($cur, $s, false), esc_html($r['nome']));
    echo '</select><em class="ir-lr-mv-msg"></em>';
}, 10, 2);
/* filtro "Raccolta" accanto al filtro della pagina */
add_action('restrict_manage_posts', function ($type) {
    if ($type !== 'ir_brano' || !ir_lr_list_on() || !($all = ir_lr_all())) return;
    $cur = isset($_GET['ir_lr']) ? sanitize_title(wp_unslash($_GET['ir_lr'])) : '';
    echo '<select name="ir_lr"><option value="">Tutte le raccolte</option><option value="-"' . selected($cur, '-', false) . '>Altri live (senza raccolta)</option>';
    foreach ($all as $s => $r) printf('<option value="%s"%s>%s</option>', esc_attr($s), selected($cur, $s, false), esc_html($r['nome']));
    echo '</select>';
}, 20);
add_action('pre_get_posts', function ($q) {
    if (!is_admin() || !$q->is_main_query() || $q->get('post_type') !== 'ir_brano' || !ir_lr_list_on() || empty($_GET['ir_lr'])) return;
    $raw = (string) wp_unslash($_GET['ir_lr']); $s = sanitize_title($raw);
    if ($raw !== '-' && $s === '') return;
    $mq = array_filter((array) $q->get('meta_query'));
    $mq[] = $raw === '-' ? ['key' => '_ir_live_grp', 'compare' => 'NOT EXISTS'] : ['key' => '_ir_live_grp', 'value' => $s];
    $q->set('meta_query', array_values($mq));
}, 20);
add_action('wp_ajax_ir_lr_move', function () {
    check_ajax_referer('ir_lr_move', 'nonce');
    $id = (int) ($_POST['id'] ?? 0);
    if (!$id || get_post_type($id) !== 'ir_brano' || !current_user_can('edit_post', $id)) wp_send_json_error(['msg' => 'Non puoi modificare questo brano.']);
    $s = sanitize_title(wp_unslash($_POST['r'] ?? ''));
    if ($s !== '' && !isset(ir_lr_all()[$s])) wp_send_json_error(['msg' => 'Raccolta inesistente.']);
    if ($s !== '') update_post_meta($id, '_ir_live_grp', $s); else delete_post_meta($id, '_ir_live_grp');
    if (function_exists('ir_flush_cache')) ir_flush_cache();
    wp_send_json_success();
});
add_action('admin_footer-edit.php', function () {
    $sc = get_current_screen(); if (!$sc || $sc->post_type !== 'ir_brano' || !ir_lr_list_on()) return; ?>
<style>.column-ir_lr{width:170px}.ir-lr-mv{width:100%;max-width:170px}.ir-lr-mv-msg{display:block;font-size:11px;font-style:normal;margin-top:3px}</style>
<script>(function(){var N=<?php echo wp_json_encode(wp_create_nonce('ir_lr_move')); ?>,U=<?php echo wp_json_encode(admin_url('admin-ajax.php')); ?>;
document.addEventListener('change',function(e){var s=e.target; if(!s.classList||!s.classList.contains('ir-lr-mv')) return;
  var m=s.parentNode.querySelector('.ir-lr-mv-msg'); m.style.color='#646970'; m.textContent='Sposto…'; s.disabled=true;
  var fd=new FormData(); fd.append('action','ir_lr_move'); fd.append('nonce',N); fd.append('id',s.getAttribute('data-id')); fd.append('r',s.value);
  fetch(U,{method:'POST',body:fd,credentials:'same-origin'}).then(function(r){return r.json();}).then(function(j){ s.disabled=false;
    if(!j||!j.success){ s.value=s.getAttribute('data-old'); m.style.color='#d63638'; m.textContent=(j&&j.data&&j.data.msg)||'Non spostato, riprova.'; return; }
    s.setAttribute('data-old',s.value); m.style.color='#00a32a'; m.textContent='✔ spostato in '+s.options[s.selectedIndex].text.replace(/^— | —$/g,''); })
  .catch(function(){ s.disabled=false; s.value=s.getAttribute('data-old'); m.style.color='#d63638'; m.textContent='Errore di rete, riprova.'; });
});})();</script>
<?php });
