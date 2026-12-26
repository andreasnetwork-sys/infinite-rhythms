<?php
if (!defined('ABSPATH')) exit;
/* 4.26.246 (Andrea, 26/12/2026) — testi pronti per gli Shorts: si sceglie un brano, si copiano descrizione e primo commento.
   - Solo dati già scritti nel brano: titolo, artista, anno, genere e frasi intere del "Lo sapevi che…". Niente IA, niente testi di canzoni.
   - 4.26.249 (Andrea, 26/12/2026): il link porta all'elenco del genere, sul brano evidenziato (?brano=…, lo stesso di "Condividi"),
     NON alla pagina /canzone/ (quella serve a Google). Nel commento c'è anche un indirizzo corto da scrivere a mano, che arriva
     nello stesso posto: quello breve di Andrea, se c'è, altrimenti /brano/ID (brevi.php).
   - Se il brano è "Da verificare" il "Lo sapevi che…" resta fuori e la pagina lo dice.
   - I due modelli si cambiano dalla pagina (opzione ir_st_tpl); non si scrive niente nei brani. */

/** Modelli di partenza. */
function ir_st_defaults() {
    return [
        'd' => "{brano}\n\n{curiosita}\n\n🎧 Ascoltala intera: {link}\n\n{hashtag}",
        'c' => "🎧 La trovi intera qui: {link}\nSe il link non si apre, scrivi nel browser: {link_corto}\n\nChe ricordo ti riporta? Scrivilo qui sotto 👇",
    ];
}
function ir_st_tpl() {
    $own = get_option('ir_st_tpl', []); $o = ir_st_defaults();
    foreach ($o as $k => $v) if (is_array($own) && trim((string) ($own[$k] ?? '')) !== '') $o[$k] = (string) $own[$k];
    return $o;
}

/** Frasi intere del "Lo sapevi che…", quelle sotto "Curiosità" se c'è quel titoletto ("Di cosa parla" resta fuori), fino a circa $max caratteri. */
function ir_st_facts($c, $max = 450) {
    $h = ir_cz_html($c);
    if ($h === '') return '';
    $first = []; $rest = []; $cur = false;
    preg_match_all('~<h3>(.*?)</h3>|<(p|li|blockquote)\b[^>]*>(.*?)</\2>~is', $h, $m, PREG_SET_ORDER);
    foreach ($m as $b) {
        if (!isset($b[3])) { $cur = (bool) preg_match('~curiosit|sapevi|storia~iu', $b[1]); continue; }
        $x = html_entity_decode(wp_strip_all_tags(preg_replace('~<br\s*/?>~i', ' ', $b[3])), ENT_QUOTES, 'UTF-8');
        $x = trim(preg_replace('~\s+~u', ' ', $x));
        if ($x === '' || preg_match('~^Fonte\s*:~iu', $x)) continue;
        if (!preg_match('~[.!?…][»”"\')]*$~u', $x)) { if (mb_strlen($x) < 40) continue; $x = rtrim($x, ' ,;:') . '.'; } // titoletti scritti come righe
        foreach (ir_st_sentences($x) as $s) if ($cur) $first[] = $s; else $rest[] = $s;
    }
    $o = '';
    foreach ($first ?: $rest as $s) {
        if ($o !== '' && mb_strlen($o) + mb_strlen($s) + 1 > $max) break;
        $o .= ($o === '' ? '' : ' ') . $s;
    }
    return $o;
}
/** Divide in frasi senza spezzare sigle e abbreviazioni (D.J., feat., Mr.). */
function ir_st_sentences($x) {
    $o = [];
    foreach (preg_split('~(?<=[.!?…]|[.!?…][»”"\')])\s+(?=[«“"\'(]?[\p{Lu}\d])~u', $x) as $p) {
        $n = count($o);
        if ($n && preg_match('~(?:^|[\s.(])(?:\p{Lu}|feat|ft|vol|mr|mrs|ms|dr|st|jr|sig|n|no|pt|vs)\.$~iu', $o[$n - 1])) $o[$n - 1] .= ' ' . $p;
        else $o[] = $p;
    }
    return $o;
}

/** I tre hashtag: decennio, genere, sito. */
function ir_st_tags($t) {
    $g = ['italiana' => 'musicaitaliana', 'cartoni' => 'cartonianimati', 'latina' => 'musicalatina', 'house' => 'housemusic'][$t['g']] ?? '';
    if ($g === '' && ($pg = ir_page($t['g']))) $g = preg_replace('~[^a-z0-9]~', '', strtolower(remove_accents($pg['nome'])));
    $o = [];
    if (preg_match('~^(19|20)(\d)\d$~', (string) $t['y'], $m)) $o[] = '#anni' . ($m[1] === '19' ? $m[2] . '0' : '20' . $m[2] . '0');
    if ($g !== '') $o[] = '#' . $g;
    $o[] = '#InfiniteRhythms';
    return implode(' ', $o);
}

/** I pezzi che si possono usare nei modelli. */
function ir_st_vars($t) {
    $pg = ir_page($t['g']);
    $full = $t['t'] . ($t['v'] !== '' ? ' (' . $t['v'] . ')' : '');
    $br = (string) get_post_meta($t['p'], '_ir_breve', true);
    $doubt = (bool) array_filter((array) get_post_meta($t['p'], '_ir_ai_check', true));
    return [
        '{brano}' => '«' . $full . '» di ' . $t['a'] . ($t['y'] !== '' ? ' (' . $t['y'] . ')' : ''),
        '{titolo}' => $full, '{artista}' => $t['a'], '{anno}' => (string) $t['y'], '{genere}' => $pg ? $pg['nome'] : '',
        '{curiosita}' => $doubt ? '' : ir_st_facts($t['c']),
        '{link}' => ir_br_target($t['p']),
        '{link_corto}' => ir_br_label($br !== '' ? $br : 'brano/' . (int) $t['p']),
        '{hashtag}' => ir_st_tags($t),
    ];
}
/** Modello + pezzi → testo. Una riga che ha solo pezzi vuoti sparisce. YouTube non accetta < e >. */
function ir_st_fill($tpl, $vars) {
    $o = [];
    foreach (explode("\n", str_replace("\r", '', $tpl)) as $l) {
        preg_match_all('~\{[a-z_]+\}~', $l, $m);
        $known = array_intersect($m[0], array_keys($vars));
        if ($known && !array_filter($known, function ($k) use ($vars) { return $vars[$k] !== ''; })) continue;
        $o[] = strtr($l, $vars);
    }
    return trim(preg_replace('~\n{3,}~', "\n\n", str_replace(['<', '>'], '', implode("\n", $o))));
}

/* ---------- pannello "📋 Testi per gli Shorts" ---------- */
add_action('admin_menu', function () {
    add_submenu_page('infinite-rhythms', 'Testi per gli Shorts', '📋 Testi per gli Shorts', 'edit_posts', 'ir-short-testi', 'ir_st_page');
}, 33);

function ir_st_page() {
    if (!current_user_can('edit_posts')) return;
    $msg = '';
    if (isset($_POST['ir_st_do']) && check_admin_referer('ir_st_page')) {
        if ($_POST['ir_st_do'] === 'reset') { delete_option('ir_st_tpl'); $msg = '✅ Modelli tornati come all\'inizio.'; }
        else {
            $def = ir_st_defaults(); $new = [];
            foreach ($def as $k => $v) {
                $x = trim(str_replace("\r", '', sanitize_textarea_field(wp_unslash((string) ($_POST['tpl_' . $k] ?? '')))));
                if ($x !== '' && $x !== $v) $new[$k] = $x;
            }
            if ($new) update_option('ir_st_tpl', $new, false); else delete_option('ir_st_tpl');
            $msg = '✅ Modelli salvati: valgono per tutti i brani.';
        }
    }
    $pid = (int) ($_GET['b'] ?? 0);
    $t = $pid ? ir_cz_track($pid) : null;
    $pick = [];
    foreach (ir_get_tracks() as $x) {
        if (empty($x['p']) || !ir_cz_ok_genre($x['g'])) continue;
        $pg = ir_page($x['g']);
        $pick[] = ['p' => (int) $x['p'], 't' => wp_strip_all_tags($x['t']), 'a' => wp_strip_all_tags($x['a']), 'y' => $x['y'], 'g' => $pg ? $pg['nome'] : $x['g']];
    }
    $tpl = ir_st_tpl(); $self = admin_url('admin.php?page=ir-short-testi');
    ?>
    <div class="wrap ir-st"><h1>📋 Testi per gli Shorts</h1>
    <style>
      .ir-st .card{max-width:900px;padding:12px 16px;margin:12px 0;box-sizing:border-box}
      .ir-st small{color:#646970}
      .ir-st input[type=search]{font-size:16px;min-height:46px;width:100%;box-sizing:border-box;margin-top:6px}
      .ir-st textarea{display:block;font-size:16px;line-height:1.45;width:100%;box-sizing:border-box;padding:10px;margin:6px 0 10px;overflow-wrap:anywhere}
      .ir-st .res{list-style:none;margin:8px 0 0;padding:0;max-height:360px;overflow:auto;border:1px solid #dcdcde;border-radius:6px}
      .ir-st .res li{margin:0;border-top:1px solid #f0f0f1}.ir-st .res li:first-child{border-top:0}
      .ir-st .res a,.ir-st .res p{display:block;padding:10px;margin:0;color:inherit;text-decoration:none}.ir-st .res a:hover{background:#f0f6fc}.ir-st .res b{display:block}
      .ir-st .sel{background:#14111c;color:#fff;border-left:6px solid #ff2a8a;border-radius:6px;padding:10px 12px;margin:12px 0;max-width:900px;box-sizing:border-box}
      .ir-st .sel a{color:#8fd3ff;overflow-wrap:anywhere}
      .ir-st .button{min-height:46px;font-size:16px}
      .ir-st summary{cursor:pointer;font-size:15px;font-weight:600;padding:6px 0}.ir-st code{white-space:nowrap}
      @media(max-width:782px){.ir-st .button{width:100%;margin:0 0 8px}}
    </style>
    <?php if ($msg): ?><div class="notice notice-success"><p><?php echo esc_html($msg); ?></p></div><?php endif; ?>
    <?php if ($pid && !$t): ?><div class="notice notice-error"><p>Questo brano non si può usare qui (manca il video, non è pubblicato o è un Live Party): scegline un altro.</p></div><?php endif; ?>
    <div class="card"><label for="irStQ"><b><?php echo $t ? 'Cerca un altro brano' : 'Cerca il brano dello Short'; ?></b></label>
      <input type="search" id="irStQ" placeholder="Titolo o artista (es. last night)" autocomplete="off">
      <ul class="res" id="irStRes" hidden></ul></div>
    <?php if ($t): $v = ir_st_vars($t); $doubt = (bool) array_filter((array) get_post_meta($t['p'], '_ir_ai_check', true)); ?>
      <div class="sel">🎵 <b><?php echo esc_html($v['{titolo}']); ?></b> — <?php echo esc_html($t['a'] . ($t['y'] !== '' ? ' · ' . $t['y'] : '') . ' · ' . $v['{genere}']); ?><br>
        <a href="<?php echo esc_url($v['{link}']); ?>" target="_blank" rel="noopener">↗ Prova il link</a></div>
      <?php if ($doubt): ?><div class="notice notice-warning inline"><p>⚠ Il «Lo sapevi che…» di questo brano è ancora «Da verificare»: l'ho lasciato fuori dalla descrizione. <a href="<?php echo esc_url((string) get_edit_post_link($t['p'])); ?>">Apri il brano</a></p></div>
      <?php elseif ($v['{curiosita}'] === ''): ?><div class="notice notice-info inline"><p>Questo brano non ha un «Lo sapevi che…»: nella descrizione ci sono solo titolo, artista, anno e link. Se vuoi, aggiungi tu una frase.</p></div><?php endif; ?>
      <?php foreach (['d' => ['Descrizione', 'Copia la descrizione'], 'c' => ['Primo commento (da fissare in alto)', 'Copia il commento']] as $k => $l): ?>
      <div class="card"><label for="irSt_<?php echo $k; ?>"><b><?php echo esc_html($l[0]); ?></b></label>
        <textarea id="irSt_<?php echo $k; ?>" rows="8"><?php echo esc_textarea(ir_st_fill($tpl[$k], $v)); ?></textarea>
        <button type="button" class="button button-primary" data-st-copy="irSt_<?php echo $k; ?>">📋 <?php echo esc_html($l[1]); ?></button></div>
      <?php endforeach; ?>
      <p><small>Puoi ritoccare il testo prima di copiarlo: vale solo per questa volta, il brano sul sito non cambia.</small></p>
    <?php endif; ?>
    <div class="card"><details<?php echo $msg ? ' open' : ''; ?>><summary>✏️ Cambia i modelli per tutti i brani</summary>
      <p><small>Le parole tra parentesi graffe vengono riempite da sole: <code>{brano}</code> <code>{titolo}</code> <code>{artista}</code> <code>{anno}</code> <code>{genere}</code> <code>{curiosita}</code> <code>{link}</code> <code>{link_corto}</code> <code>{hashtag}</code></small></p>
      <form method="post" action="<?php echo esc_url($t ? add_query_arg('b', $pid, $self) : $self); ?>"><?php wp_nonce_field('ir_st_page'); ?>
        <label><b>Descrizione</b><textarea name="tpl_d" rows="8"><?php echo esc_textarea($tpl['d']); ?></textarea></label>
        <label><b>Primo commento</b><textarea name="tpl_c" rows="6"><?php echo esc_textarea($tpl['c']); ?></textarea></label>
        <button class="button button-primary" name="ir_st_do" value="save">💾 Salva i modelli</button>
        <button class="button" name="ir_st_do" value="reset" onclick="return confirm('Rimettere i modelli di partenza?')">↩️ Rimetti quelli di partenza</button>
      </form></details></div>
    </div>
    <script>(function(){
      var L=<?php echo wp_json_encode($pick, JSON_HEX_TAG); ?>,U=<?php echo wp_json_encode($self . '&b=', JSON_HEX_TAG); ?>,q=document.getElementById('irStQ'),ul=document.getElementById('irStRes');
      var esc=function(s){return String(s).replace(/[&<>"]/g,function(c){return{'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;'}[c];});};
      var norm=function(s){return String(s).normalize('NFD').replace(/[\u0300-\u036f]/g,'').replace(/[’'.]/g,'').toLowerCase();};
      q.addEventListener('input',function(){var w=norm(q.value).split(/\s+/).filter(Boolean);
        if(!w.length||q.value.trim().length<2){ul.hidden=true;return;}
        var r=L.filter(function(x){var h=norm(x.t+' '+x.a+' '+x.y);return w.every(function(k){return h.indexOf(k)>=0;});}).slice(0,25);
        ul.innerHTML=r.length?r.map(function(x){return '<li><a href="'+esc(U+x.p)+'"><b>'+esc(x.t)+'</b><small>'+esc(x.a)+(x.y?' · '+esc(x.y):'')+' · '+esc(x.g)+'</small></a></li>';}).join(''):'<li><p>Nessun brano trovato.</p></li>';
        ul.hidden=false;});
      var fit=function(a){a.style.height='auto';a.style.height=(a.scrollHeight+4)+'px';};
      document.querySelectorAll('.ir-st textarea[id]').forEach(function(a){fit(a);a.addEventListener('input',function(){fit(a);});});
      document.addEventListener('click',function(e){var b=e.target.closest('[data-st-copy]');if(!b)return;
        var a=document.getElementById(b.getAttribute('data-st-copy')),old=b.dataset.old||(b.dataset.old=b.textContent);
        var say=function(s){b.textContent=s;setTimeout(function(){b.textContent=old;},1800);};
        var hand=function(){a.focus();a.select();a.setSelectionRange(0,a.value.length);var ok=false;try{ok=document.execCommand('copy');}catch(x){}say(ok?'✅ Copiato':'Tieni premuto sul testo e copia');};
        if(navigator.clipboard&&navigator.clipboard.writeText)navigator.clipboard.writeText(a.value).then(function(){say('✅ Copiato');},hand);else hand();});
    })();</script>
    <?php
}
