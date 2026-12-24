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

/* 4.26.225 (Andrea, 24/12/2026): "incollo il link e va sul sito". Lo Short va online subito; il sito legge titolo,
   descrizione e tag da YouTube e, se riconosce con sicurezza un brano del sito (artista E titolo), lo collega da solo.
   Se non lo riconosce lo Short resta "libero" (opzione ir_sh_free: id => ['t' titolo YouTube, 'd' quando]) e si collega dopo. */
function ir_sh_free() { $f = get_option('ir_sh_free', []); return is_array($f) ? $f : []; }
function ir_sh_free_save($f) { update_option('ir_sh_free', $f, false); ir_flush_cache(); }

/** Titolo, descrizione e tag dello Short da YouTube (chiave YouTube del pannello; senza chiave solo il titolo, da oEmbed). */
function ir_sh_yt_info($sid) {
    $key = trim((string) (ir_settings()['yt_key'] ?? ''));
    if ($key !== '') {
        $r = wp_remote_get('https://www.googleapis.com/youtube/v3/videos?' . http_build_query(['part' => 'snippet', 'id' => $sid, 'key' => $key,
            'fields' => 'items(snippet(title,description,tags,channelTitle))']), ['timeout' => 8, 'headers' => ['Referer' => home_url('/')]]);
        if (!is_wp_error($r) && (int) wp_remote_retrieve_response_code($r) === 200) {
            $j = json_decode((string) wp_remote_retrieve_body($r), true);
            $sn = $j['items'][0]['snippet'] ?? null;
            if (is_array($sn)) return ['t' => (string) ($sn['title'] ?? ''), 'd' => (string) ($sn['description'] ?? ''), 'g' => array_map('strval', (array) ($sn['tags'] ?? []))];
            return null; // video inesistente o privato
        }
    }
    $r = wp_remote_get('https://www.youtube.com/oembed?format=json&url=' . rawurlencode('https://www.youtube.com/shorts/' . $sid), ['timeout' => 8]);
    if (is_wp_error($r) || (int) wp_remote_retrieve_response_code($r) !== 200) return ['t' => '', 'd' => '', 'g' => []];
    $j = json_decode((string) wp_remote_retrieve_body($r), true);
    return ['t' => (string) ($j['title'] ?? ''), 'd' => '', 'g' => []];
}

/** Testo semplificato per confrontare: minuscole, senza accenti né punteggiatura ("D.J." = "d j"). */
function ir_sh_norm($s) {
    $s = remove_accents(html_entity_decode(wp_strip_all_tags((string) $s), ENT_QUOTES, 'UTF-8'));
    $s = strtolower(str_replace(['&', '’', "'"], [' and ', '', ''], $s));
    return ' ' . trim(preg_replace('~[^a-z0-9]+~', ' ', $s)) . ' ';
}
/** Titolo dello Short da mostrare: senza #shorts e altri hashtag. */
function ir_sh_clean_title($t) { $t = trim(preg_replace('~\s*#[\p{L}\p{N}_]+~u', '', (string) $t)); return $t; }

/** Il brano del sito che lo Short racconta, solo se è sicuro: artista E titolo nel titolo, descrizione o tag. Restituisce l'ID o 0. */
function ir_sh_guess($info) {
    if (!$info) return 0;
    $hay = ir_sh_norm($info['t'] . ' ' . $info['d'] . ' ' . implode(' ', $info['g']));
    $found = [];
    foreach (ir_get_tracks() as $t) {
        if (empty($t['p'])) continue;
        $a = trim(ir_sh_norm($t['a'])); $ti = trim(ir_sh_norm(ir_sh_short_title($t['t'])));
        $a2 = trim(preg_replace('~^the ~', '', $a));
        if (strlen($ti) < 3 || strlen($a2) < 2) continue;
        if (strpos($hay, ' ' . $ti . ' ') === false) continue;
        if (strpos($hay, ' ' . $a . ' ') === false && strpos($hay, ' ' . $a2 . ' ') === false) continue;
        $found[$a2 . '|' . $ti][] = (int) $t['p'];
    }
    if (!$found) return 0;
    if (count($found) > 1) { // più brani: vince solo se uno è chiaramente il più preciso (titolo più lungo, es. "Luna" dentro "Luna rossa")
        uksort($found, function ($x, $y) { return strlen(explode('|', $y)[1]) - strlen(explode('|', $x)[1]); });
        $k = array_keys($found);
        if (strpos(' ' . explode('|', $k[0])[1] . ' ', ' ' . explode('|', $k[1])[1] . ' ') === false) return 0;
    }
    $ids = reset($found);
    foreach ($ids as $pid) if ((string) get_post_meta($pid, '_ir_short', true) === '') return $pid; // lo stesso brano in più pagine: il primo senza Short
    return $ids[0];
}

/** Mette uno Short sul sito dal solo link. Restituisce ['ok' => bool, 'msg' => testo]. */
function ir_sh_add_link($raw) {
    $sid = ir_youtube_id($raw);
    if ($sid === '') return ['ok' => false, 'msg' => 'Il link non sembra di YouTube. Incolla il link dello Short (es. youtube.com/shorts/…).'];
    foreach (ir_sh_latest(1000) as $x) if ($x['s'] === $sid) return ['ok' => false, 'msg' => 'Questo Short è già sul sito' . (!empty($x['p']) ? ' (collegato a «' . $x['t'] . '»).' : '.')];
    $info = ir_sh_yt_info($sid);
    if ($info === null) return ['ok' => false, 'msg' => 'YouTube non trova questo video: controlla che lo Short sia pubblico.'];
    $pid = ir_sh_guess($info);
    if ($pid) {
        $old = (string) get_post_meta($pid, '_ir_short', true);
        $err = ir_sh_set($pid, $sid);
        if ($err === '') {
            if ($old !== '' && $old !== $sid) { $f = ir_sh_free(); $f[$old] = ['t' => '', 'd' => time() - 1]; ir_sh_free_save($f); }
            $a = (string) get_post_meta($pid, '_ir_artista', true);
            return ['ok' => true, 'msg' => '✅ Fatto: lo Short è sul sito, collegato al brano «' . html_entity_decode(get_the_title($pid), ENT_QUOTES, 'UTF-8') . '»' . ($a !== '' ? ' di ' . $a : '') . '. Se il brano è sbagliato, tocca 🔗 Cambia brano qui sotto.'];
        }
    }
    $f = ir_sh_free();
    $f[$sid] = ['t' => ir_sh_clean_title($info['t']), 'd' => time()];
    ir_sh_free_save($f);
    return ['ok' => true, 'msg' => '✅ Fatto: lo Short è sul sito (in Home tra "Gli ultimi Shorts"). Non ho riconosciuto con sicurezza il brano: se vuoi, collegalo con 🔗 Collega a un brano qui sotto, così si vede anche nella scheda della canzone.'];
}

/** Gli ultimi Shorts (il più nuovo per primo): [ ['s','id','a','t','g','p','d'], … ]. Anche quelli non collegati (p = 0). */
function ir_sh_latest($n = 10) {
    $ids = get_posts(['post_type' => 'ir_brano', 'post_status' => 'publish', 'numberposts' => (int) $n, 'fields' => 'ids', 'no_found_rows' => true,
        'meta_key' => '_ir_short_d', 'orderby' => 'meta_value_num', 'order' => 'DESC',
        'meta_query' => [['key' => '_ir_short', 'value' => '', 'compare' => '!=']]]);
    $out = [];
    foreach ($ids as $pid) {
        $s = (string) get_post_meta($pid, '_ir_short', true);
        if (!preg_match('~^[A-Za-z0-9_-]{11}$~', $s)) continue;
        $out[] = ['s' => $s, 'id' => (string) get_post_meta($pid, '_ir_youtube', true), 'a' => (string) get_post_meta($pid, '_ir_artista', true),
            't' => html_entity_decode(get_the_title($pid), ENT_QUOTES, 'UTF-8'), 'g' => (string) get_post_meta($pid, '_ir_genere', true), 'p' => (int) $pid,
            'd' => (int) get_post_meta($pid, '_ir_short_d', true)];
        if (function_exists('ir_case_show')) ir_case_show($out[count($out) - 1]); // 4.26.161
    }
    foreach (ir_sh_free() as $sid => $x) {
        if (!preg_match('~^[A-Za-z0-9_-]{11}$~', (string) $sid)) continue;
        $out[] = ['s' => (string) $sid, 'id' => '', 'a' => '', 't' => (string) ($x['t'] ?? '') !== '' ? (string) $x['t'] : 'Short del canale', 'g' => '', 'p' => 0, 'd' => (int) ($x['d'] ?? 0)];
    }
    usort($out, function ($x, $y) { return $y['d'] - $x['d']; });
    return array_slice($out, 0, (int) $n);
}

/* 4.26.226 (Andrea): le tre scritte sotto ogni Short in Home (etichetta in alto, titolo, riga sotto) si possono cambiare
   dal pannello. Valgono solo per la fila degli Shorts, non per la scheda del brano. Vuoto = scritta automatica. Opzione ir_sh_lbl. */
function ir_sh_lbl_all() { $l = get_option('ir_sh_lbl', []); return is_array($l) ? $l : []; }
/** Scritte automatiche di uno Short: ['k' etichetta, 't' titolo, 'a' riga sotto]. */
function ir_sh_lbl_auto($x) {
    if (!empty($x['p'])) { $g = ir_page($x['g']); return ['k' => $g ? (string) $g['nome'] : '', 't' => ir_sh_short_title($x['t']), 'a' => (string) $x['a']]; }
    $t = (string) $x['t']; $k = 'Dal canale'; $a = '';
    if (preg_match('~^(.{2,40}?)\s*[:|–—-]\s+(.{3,})$~u', $t, $m)) { $t = trim($m[1]); $a = trim($m[2]); } // "Infinite Rhythms: la musica…" → titolo + riga sotto
    return ['k' => $k, 't' => $t, 'a' => $a];
}
/** Scritte da mostrare: quelle scelte da Andrea, altrimenti quelle automatiche. */
function ir_sh_lbl($x) {
    $auto = ir_sh_lbl_auto($x); $own = ir_sh_lbl_all()[$x['s']] ?? [];
    $o = [];
    foreach (['k', 't', 'a'] as $f) $o[$f] = isset($own[$f]) && trim((string) $own[$f]) !== '' ? (string) $own[$f] : $auto[$f];
    return $o;
}
/* il video di presentazione del canale parte con scritte già sistemate (Andrea può cambiarle) */
add_action('admin_init', function () {
    if (get_option('ir_sh_lbl_seed')) return;
    update_option('ir_sh_lbl_seed', 1, false);
    $l = ir_sh_lbl_all();
    if (!isset($l['xa0IXcsshGI'])) { $l['xa0IXcsshGI'] = ['k' => 'Il sito', 't' => 'Infinite Rhythms', 'a' => 'La musica che non smette di girare']; update_option('ir_sh_lbl', $l, false); }
});

/* ---------- sul sito ---------- */
/** Fila "Gli ultimi Shorts" della Home (solo le miniature: lo Short parte quando lo tocchi). */
function ir_sh_home_row() {
    $L = ir_sh_latest(10);
    if (!$L) return '';
    $o = '<div class="ir-shorts-row" role="list">';
    foreach ($L as $x) {
        $g = ir_page($x['g']); $lb = ir_sh_lbl($x); // 4.26.226: sempre tre righe uguali
        $o .= '<button class="ir-short-tile" type="button" role="listitem" data-short="' . esc_attr($x['s']) . '" data-song="' . esc_attr($x['id']) . '" data-a="' . esc_attr($x['a']) . '" data-t="' . esc_attr($x['t']) . '" data-snd="open"'
            . ($g ? ' style="--c:' . esc_attr($g['color']) . '"' : '') . ' aria-label="' . esc_attr('Guarda lo Short: ' . $x['t'] . ($x['a'] !== '' ? ' – ' . $x['a'] : '')) . '">'
            . '<span class="ir-short-img">' . ir_sh_img($x['s']) 
            . '<span class="ir-short-play">' . ir_icon('play') . '</span></span>'
            . '<span class="ir-short-txt"><span class="ir-short-g">' . ($lb['k'] !== '' ? esc_html($lb['k']) : '&nbsp;') . '</span><b>' . ($lb['t'] !== '' ? esc_html($lb['t']) : '&nbsp;') . '</b><span class="ir-short-a">' . ($lb['a'] !== '' ? esc_html($lb['a']) : '&nbsp;') . '</span></span></button>';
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
        $do = (string) $_POST['ir_sh_do'];
        $pid = (int) ($_POST['pid'] ?? 0);
        $sid = (string) ($_POST['sid'] ?? '');
        if ($do === 'add') {
            $raw = wp_unslash((string) ($_POST['link'] ?? ''));
            if (trim($raw) === '') $bad = 'Incolla il link dello Short.';
            else { $r = ir_sh_add_link($raw); if ($r['ok']) $msg = $r['msg']; else $bad = $r['msg']; }
        } elseif ($do === 'lbl' && preg_match('~^[A-Za-z0-9_-]{11}$~', $sid)) {
            $l = ir_sh_lbl_all(); $new = [];
            foreach (['k', 't', 'a'] as $f) { $v = trim(sanitize_text_field(wp_unslash((string) ($_POST['lbl_' . $f] ?? '')))); if ($v !== '') $new[$f] = mb_substr($v, 0, 80); }
            if ($new) $l[$sid] = $new; else unset($l[$sid]);
            update_option('ir_sh_lbl', $l, false); ir_flush_cache();
            $msg = '✅ Scritte salvate: in Home le vedi subito.';
        } elseif ($do === 'delfree') {
            $f = ir_sh_free(); unset($f[$sid]); ir_sh_free_save($f); $msg = '🗑️ Short tolto dal sito. Su YouTube resta.';
        } elseif (!current_user_can('edit_post', $pid)) {
            $bad = 'Non puoi modificare questo brano.';
        } elseif ($do === 'del') {
            ir_sh_set($pid, ''); $msg = '🗑️ Short tolto dal sito. Su YouTube resta.';
        } elseif ($do === 'link' && preg_match('~^[A-Za-z0-9_-]{11}$~', $sid)) {
            $from = (int) ($_POST['from'] ?? 0); $f = ir_sh_free();
            $d = isset($f[$sid]) ? (int) $f[$sid]['d'] : ($from ? (int) get_post_meta($from, '_ir_short_d', true) : time());
            $old = (string) get_post_meta($pid, '_ir_short', true);
            $bad = ir_sh_set($pid, $sid);
            if ($bad === '') {
                update_post_meta($pid, '_ir_short_d', $d ?: time());
                if ($from && $from !== $pid) { delete_post_meta($from, '_ir_short'); delete_post_meta($from, '_ir_short_d'); }
                unset($f[$sid]);
                if ($old !== '' && $old !== $sid) $f[$old] = ['t' => '', 'd' => time() - 1]; // lo Short che il brano aveva prima resta sul sito, libero
                ir_sh_free_save($f);
                $msg = '✅ Collegato: lo Short ora si vede anche nella scheda di «' . html_entity_decode(get_the_title($pid), ENT_QUOTES, 'UTF-8') . '».';
            }
        }
    }
    $all = ir_sh_latest(1000);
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
      .ir-shp input[type=text],.ir-shp input[type=search],.ir-shp input[type=url]{font-size:16px;min-height:46px;width:100%;box-sizing:border-box}
      .ir-shp .add .button-primary{margin-top:10px;min-height:46px;font-size:16px;padding:0 22px}
      .ir-shp .res{list-style:none;margin:8px 0 0;padding:0;max-height:360px;overflow:auto;border:1px solid #dcdcde;border-radius:6px}
      .ir-shp .res li{padding:8px 10px;border-top:1px solid #f0f0f1;cursor:pointer}.ir-shp .res li:first-child{border-top:0}
      .ir-shp .res li:hover{background:#f0f6fc}.ir-shp .res b{display:block}
      .ir-shp .tag{display:inline-block;background:#ff2a8a;color:#fff;border-radius:3px;padding:0 5px;font-size:11px;margin-left:4px}
      .ir-shp .free{display:inline-block;background:#fcf0e3;color:#8a4b0f;border-radius:4px;padding:1px 6px;font-size:12px;margin-top:4px}
      .ir-shp .lk{text-transform:uppercase;letter-spacing:.06em;color:#b32d6b;font-weight:600}
      .ir-shp form.lbl{display:block;background:#f6f7f7;border:1px solid #dcdcde;border-radius:8px;padding:10px 12px;margin:8px 0 0;white-space:normal;text-align:left}
      .ir-shp form.lbl label{display:block;margin:0 0 8px;font-weight:600}.ir-shp form.lbl input{display:block;margin-top:3px;font-weight:400}
      .ir-shp form.lbl input::placeholder{color:#8c8f94}
      .ir-shp .pick{background:#f6f7f7;border:1px solid #dcdcde;border-radius:8px;padding:10px 12px;margin:8px 0 0}
      @media(max-width:782px){.ir-shp td{border:0;padding:4px}.ir-shp tr{border-top:1px solid #ddd}
        .ir-shp td.info{width:auto}.ir-shp .acts{display:block;text-align:left;white-space:normal}.ir-shp .acts .button{margin:4px 4px 0 0;min-height:40px}
        .ir-shp tr{display:grid;grid-template-columns:62px minmax(0,1fr);padding:8px 0}.ir-shp td.acts{grid-column:1/-1}
        .ir-shp .add .button-primary{width:100%}}
    </style>
    <?php if ($msg): ?><div class="notice notice-success"><p><?php echo esc_html($msg); ?></p></div><?php endif; ?>
    <?php if ($bad): ?><div class="notice notice-error"><p><?php echo esc_html($bad); ?></p></div><?php endif; ?>
    <div class="card add"><h2>➕ Metti uno Short sul sito</h2>
      <form method="post"><?php wp_nonce_field('ir_sh_page'); ?>
        <label for="irShLink"><b>Incolla il link dello Short</b></label>
        <input type="url" name="link" id="irShLink" autocomplete="off" autocapitalize="off" spellcheck="false" placeholder="https://youtube.com/shorts/…" inputmode="url">
        <p><small>Nell'app YouTube: apri lo Short → Condividi → Copia link. Il sito legge titolo, descrizione e tag dello Short e lo collega da solo al brano giusto, se lo riconosce.</small></p>
        <button class="button button-primary" name="ir_sh_do" value="add">💾 Metti sul sito</button>
      </form>
    </div>
    <div class="card"><h2>I tuoi Shorts sul sito (<?php echo count($all); ?>)</h2>
      <p><small>Quelli collegati a un brano si vedono anche nella scheda della canzone (pulsante 🎬). Tutti compaiono in Home tra "Gli ultimi Shorts".</small></p>
      <?php if (!$all): ?><p>Nessuno per ora.</p><?php else: ?><table>
      <?php foreach ($all as $x): ?>
        <tr><td class="th"><img src="https://i.ytimg.com/vi/<?php echo esc_attr($x['s']); ?>/hqdefault.jpg" alt="" loading="lazy"></td>
          <?php $lb = ir_sh_lbl($x); $au = ir_sh_lbl_auto($x); ?>
          <td class="info"><small class="lk"><?php echo esc_html($lb['k']); ?></small><br><b><?php echo esc_html($lb['t']); ?></b><br><small><?php echo esc_html($lb['a']); ?></small><?php if (!$x['p']): ?><br><span class="free">Non collegato a un brano</span><?php endif; ?></td>
          <td class="acts"><a class="button" href="<?php echo esc_url('https://youtube.com/shorts/' . $x['s']); ?>" target="_blank" rel="noopener">↗ YouTube</a>
            <button type="button" class="button" data-lbl-open="<?php echo esc_attr($x['s']); ?>">✏️ Scritte</button>
            <button type="button" class="button" data-link="<?php echo esc_attr($x['s']); ?>" data-from="<?php echo (int) $x['p']; ?>"><?php echo $x['p'] ? '🔗 Cambia brano' : '🔗 Collega a un brano'; ?></button>
            <?php if ($x['p']): ?><a class="button" href="<?php echo esc_url(get_edit_post_link($x['p'])); ?>">✏️ Brano</a><?php endif; ?>
            <form method="post"><?php wp_nonce_field('ir_sh_page'); ?><input type="hidden" name="pid" value="<?php echo (int) $x['p']; ?>"><input type="hidden" name="sid" value="<?php echo esc_attr($x['s']); ?>"><button class="button" name="ir_sh_do" value="<?php echo $x['p'] ? 'del' : 'delfree'; ?>" onclick="return confirm('Togliere questo Short dal sito? Su YouTube resta.')">🗑️</button></form>
            <form method="post" class="lbl" id="irLbl-<?php echo esc_attr($x['s']); ?>" hidden><?php wp_nonce_field('ir_sh_page'); ?><input type="hidden" name="sid" value="<?php echo esc_attr($x['s']); ?>">
              <p><small>Le tre scritte sotto lo Short in Home. Lascia vuoto per tornare a quella automatica (scritta in grigio).</small></p>
              <label>Etichetta in alto<input type="text" name="lbl_k" value="<?php echo esc_attr($lb['k'] !== $au['k'] ? $lb['k'] : ''); ?>" placeholder="<?php echo esc_attr($au['k']); ?>" maxlength="80"></label>
              <label>Titolo<input type="text" name="lbl_t" value="<?php echo esc_attr($lb['t'] !== $au['t'] ? $lb['t'] : ''); ?>" placeholder="<?php echo esc_attr($au['t']); ?>" maxlength="80"></label>
              <label>Riga sotto<input type="text" name="lbl_a" value="<?php echo esc_attr($lb['a'] !== $au['a'] ? $lb['a'] : ''); ?>" placeholder="<?php echo esc_attr($au['a'] !== '' ? $au['a'] : '(vuota)'); ?>" maxlength="80"></label>
              <button class="button button-primary" name="ir_sh_do" value="lbl">💾 Salva le scritte</button></form></td></tr>
      <?php endforeach; ?></table><?php endif; ?>
    </div></div>
    <div id="irShPickTpl" hidden><div class="pick"><label><b>Cerca il brano</b></label>
      <input type="search" class="q" placeholder="Titolo o artista (es. last night)" autocomplete="off"><ul class="res" hidden></ul>
      <form method="post" hidden><?php wp_nonce_field('ir_sh_page'); ?><input type="hidden" name="pid"><input type="hidden" name="sid"><input type="hidden" name="from">
        <p class="sel"></p><button class="button button-primary" name="ir_sh_do" value="link">🔗 Collega a questo brano</button></form></div></div>
    <script>(function(){
      var L=<?php echo wp_json_encode($pick); ?>,tpl=document.getElementById('irShPickTpl');
      var esc=function(s){return String(s).replace(/[&<>"]/g,function(c){return{'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;'}[c];});};
      var norm=function(s){return String(s).normalize('NFD').replace(/[\u0300-\u036f]/g,'').toLowerCase();};
      document.addEventListener('click',function(e){var o=e.target.closest('[data-lbl-open]');if(!o)return;var f=document.getElementById('irLbl-'+o.getAttribute('data-lbl-open'));if(f){f.hidden=!f.hidden;if(!f.hidden)f.querySelector('input[type=text]').focus();}});
      document.addEventListener('click',function(e){var b=e.target.closest('[data-link]');if(!b)return;
        var td=b.closest('td'),old=td.querySelector('.pick');if(old){old.remove();return;}
        var box=tpl.firstElementChild.cloneNode(true);td.appendChild(box);
        var q=box.querySelector('.q'),ul=box.querySelector('.res'),fm=box.querySelector('form'),cur=[];
        fm.sid.value=b.getAttribute('data-link');fm.from.value=b.getAttribute('data-from');q.focus();
        q.addEventListener('input',function(){var w=norm(q.value).split(/\s+/).filter(Boolean);
          if(!w.length||q.value.trim().length<2){ul.hidden=true;return;}
          cur=L.filter(function(x){var h=norm(x.t+' '+x.a+' '+x.y);return w.every(function(k){return h.indexOf(k)>=0;});}).slice(0,25);
          ul.innerHTML=cur.length?cur.map(function(x,i){return '<li data-i="'+i+'"><b>'+esc(x.t)+(x.s?'<span class="tag">🎬 ha già uno Short</span>':'')+'</b><small>'+esc(x.a)+(x.y?' · '+esc(x.y):'')+' · '+esc(x.g)+'</small></li>';}).join(''):'<li>Nessun brano trovato.</li>';
          ul.hidden=false;});
        ul.addEventListener('click',function(ev){var li=ev.target.closest('li[data-i]');if(!li)return;var x=cur[+li.getAttribute('data-i')];
          fm.pid.value=x.p;fm.querySelector('.sel').innerHTML='🎵 <b>'+esc(x.t)+'</b> — '+esc(x.a);fm.hidden=false;ul.hidden=true;});
      });
    })();</script>
    <?php
}
