<?php
if (!defined('ABSPATH')) exit;

/* =====================================================================
   ARTISTI — schede con foto, biografia e curiosità
   - Pannello: "Artisti" (menu a sinistra). Il pulsante "📖 Compila da
     Wikipedia" riempie biografia e foto (con autore e licenza).
   - Home: sezione "L'artista del giorno" (cambia ogni giorno).
   ===================================================================== */

add_action('init', function () {
    register_post_type('ir_artista', [
        'labels' => [
            'name' => 'Artisti', 'singular_name' => 'Artista', 'menu_name' => 'Artisti',
            'all_items' => 'Tutti gli artisti', 'add_new' => 'Aggiungi artista', 'add_new_item' => 'Aggiungi un artista',
            'edit_item' => 'Modifica artista', 'search_items' => 'Cerca artisti', 'not_found' => 'Nessun artista', 'not_found_in_trash' => 'Nessun artista nel cestino',
        ],
        'public' => false, 'show_ui' => true, 'show_in_menu' => 'infinite-rhythms', 'show_in_rest' => false,
        'menu_icon' => 'dashicons-microphone', 'menu_position' => 23,
        'supports' => ['title', 'editor'], 'capability_type' => 'post', 'map_meta_cap' => true,
    ]);
});

function ir_art_norm($s) {
    $s = strtolower(remove_accents(html_entity_decode((string) $s, ENT_QUOTES, 'UTF-8')));
    return preg_replace('/[^a-z0-9]+/', '', $s);
}
/** Artista principale di un brano: "Todd Terry feat. X" → "Todd Terry". */
function ir_art_main($a) {
    $a = preg_replace('/\s+(feat\.?|ft\.?|featuring|vs\.?|with|presents|pres\.)\s.*$/i', '', (string) $a);
    return trim($a);
}

/** Artista del giorno (solo schede pubblicate con una biografia). */
/** Scaletta dell'artista del giorno: ['ids' => [...], 'start' => 'Y-m-d' (giorno in cui tocca al primo)]. */
function ir_art_rot() {
    $r = get_option('ir_art_rot', []);
    $ids = []; $raw = array_values(array_map('intval', (array) ($r['ids'] ?? [])));
    foreach ($raw as $id) if ($id && get_post_status($id) === 'publish' && get_post_type($id) === 'ir_artista') $ids[] = $id;
    return ['ids' => $ids, 'raw' => $raw, 'start' => (string) ($r['start'] ?? current_time('Y-m-d')), 'day' => (string) ($r['day'] ?? ''), 'id' => (int) ($r['id'] ?? 0)];
}
/** Posizione (0..N-1) nella scaletta (solo pubblicati) per una data. */
function ir_art_rot_pos($date, $rot = null) {
    $rot = $rot ?: ir_art_rot(); $n = count($rot['ids']);
    if (!$n) return -1;
    if (($p = ir_rot_from_day($date, $rot)) !== null) return $p;
    $tz = wp_timezone();
    $d = (int) floor(((new DateTimeImmutable($date, $tz))->getTimestamp() - (new DateTimeImmutable($rot['start'], $tz))->getTimestamp() + 7200) / DAY_IN_SECONDS);
    return (($d % $n) + $n) % $n;
}
/* 4.26.240 — Le scalette (artista e brano del giorno) non cambiano più a metà giornata quando una scheda viene nascosta o ripubblicata.
   Prima il posto di oggi si contava su quanti erano pubblicati: bastava nasconderne uno per far saltare tutto. Ora, subito prima che una
   scheda cambi stato, si segna chi c'è oggi ('day' + 'id') e da lì si va avanti. 'ids' tiene anche i nascosti: non perdono il posto. */
/** Posizione tra i pubblicati partendo dal giorno segnato; null = nessun giorno segnato (vale il conto da 'start'). */
function ir_rot_from_day($date, $rot) {
    if (empty($rot['day']) || empty($rot['id']) || !$rot['ids']) return null;
    $k = array_search((int) $rot['id'], $rot['raw'], true); if ($k === false) return null;
    $n = count($rot['ids']); $tot = count($rot['raw']); $base = 0;
    for ($i = 0; $i < $tot; $i++) { $p = array_search($rot['raw'][($k + $i) % $tot], $rot['ids'], true); if ($p !== false) { $base = $p; break; } } // lui, o il primo pubblicato dopo di lui
    $days = (int) round((strtotime($date . ' 12:00 UTC') - strtotime($rot['day'] . ' 12:00 UTC')) / DAY_IN_SECONDS);
    return ((($base + $days) % $n) + $n) % $n;
}
/** Segna chi c'è oggi (una volta al giorno, e solo se serve). $opt = 'ir_art_rot' o 'ir_bdg_rot'. */
function ir_rot_mark($opt) {
    $r = get_option($opt, []); $today = current_time('Y-m-d');
    if (empty($r['ids']) || ($r['day'] ?? '') === $today) return;
    $rot = $opt === 'ir_art_rot' ? ir_art_rot() : ir_bdg_rot(); if (!$rot['ids']) return;
    $r['id'] = $rot['ids'][$opt === 'ir_art_rot' ? ir_art_rot_pos($today, $rot) : ir_bdg_rot_pos($today, $rot)]; $r['day'] = $today;
    update_option($opt, $r, false);
}
function ir_rot_before_change($id) {
    $t = get_post_type($id);
    if ($t === 'ir_artista') ir_rot_mark('ir_art_rot'); elseif ($t === 'ir_brano') ir_rot_mark('ir_bdg_rot');
}
add_action('pre_post_update', 'ir_rot_before_change', 1);
add_action('before_delete_post', 'ir_rot_before_change', 1);
/** I nascosti (bozze) di una scaletta. */
function ir_rot_hidden($rot) { return array_values(array_filter($rot['raw'], function ($id) { return in_array(get_post_status($id), ['draft', 'pending', 'private', 'future'], true); })); }
/** Rimette i nascosti nel nuovo ordine, subito dopo chi avevano davanti. */
function ir_rot_keep_hidden($ids, $rot) {
    $hid = ir_rot_hidden($rot);
    foreach ($rot['raw'] as $k => $id) {
        if (!in_array($id, $hid, true) || in_array($id, $ids, true)) continue;
        $at = 0; for ($i = $k - 1; $i >= 0; $i--) if (($p = array_search($rot['raw'][$i], $ids, true)) !== false) { $at = $p + 1; break; }
        array_splice($ids, $at, 0, [$id]);
    }
    return $ids;
}
function ir_art_today() {
    // 1) la tua scaletta (Artisti → Artista del giorno): uno al giorno, finita la lista si riparte dal primo
    $rot = ir_art_rot();
    if ($rot['ids']) return get_post($rot['ids'][ir_art_rot_pos(current_time('Y-m-d'), $rot)]);
    // 2) 4.26.227 (Andrea): solo gli artisti scelti da lui. Scaletta vuota = niente artista del giorno (riquadro nascosto), mai uno a caso.
    return null;
}

/** Sezione della Home. $tracks = brani della Home (per "Ascolta i suoi brani"). */
function ir_art_home_section($tracks) {
    $p = ir_art_today();
    if (!$p) return '';
    $name = get_the_title($p);
    $foto = get_post_meta($p->ID, '_ir_foto', true);
    $cred = get_post_meta($p->ID, '_ir_foto_credit', true);
    $cur = get_post_meta($p->ID, '_ir_art_cur', true);
    $wiki = get_post_meta($p->ID, '_ir_wiki', true);
    $alias = array_filter(array_map('trim', explode(',', (string) get_post_meta($p->ID, '_ir_alias', true))));
    $keys = array_map('ir_art_norm', array_merge([$name], $alias));
    $q = [];
    foreach ($tracks as $i => $t) { $n = ir_art_norm(ir_art_main($t['a'])); if (in_array($n, $keys, true)) $q[] = $i; }
    $bio = trim(wpautop(wp_kses_post($p->post_content)));
    $paras = preg_split('~(?<=</p>)\s*~', $bio, -1, PREG_SPLIT_NO_EMPTY);
    $first = $paras ? array_shift($paras) : '';
    $more = implode("\n", $paras);
    if ($cur !== '') $more .= '<h3>' . ir_t('ad_cur') . '</h3>' . wpautop(wp_kses_post($cur));
    if ($wiki) $more .= '<p class="ir-art-src">' . ir_t('ad_src') . ' <a href="' . esc_url($wiki) . '" target="_blank" rel="noopener">Wikipedia</a> · CC BY-SA 4.0</p>';
    $fotoHtml = $foto ? '<img src="' . esc_url($foto) . '" alt="' . esc_attr($name) . '" loading="lazy" decoding="async" referrerpolicy="no-referrer">' : '<span class="ir-art-ph">' . esc_html(mb_substr($name, 0, 1)) . '</span>';
    $o = '<div class="ir-art" data-queue="' . esc_attr(wp_json_encode($q)) . '">';
    $o .= '<div class="ir-art-side"><button type="button" class="ir-art-foto" data-art-open aria-haspopup="dialog" aria-label="' . esc_attr(ir_t('ad_open')) . ': ' . esc_attr($name) . '">' . $fotoHtml . '</button>'
        . '<button class="ir-btn ir-btn-sm ir-art-read" type="button" data-art-open data-snd="open">' . ir_t('ad_open') . '</button></div>';
    $o .= '<div class="ir-art-body"><p class="ir-art-today">' . ir_t('ad_today') . '</p><h3 class="ir-art-name"><button type="button" data-art-open>' . esc_html($name) . '</button></h3></div></div>';
    // finestra con la biografia completa (si chiude con la X e si torna alla Home)
    $o .= '<div class="ir-fixed ir-artmodal" id="irArtModal" data-queue="' . esc_attr(wp_json_encode($q)) . '" role="dialog" aria-modal="true" aria-labelledby="irArtTitle" hidden><div class="ir-artmodal-bg" data-art-close></div>'
        . '<div class="ir-win ir-artmodal-win"><div class="ir-win-bar"><span class="ir-win-dots"><i></i><i></i><i></i></span><span>' . ir_t('ad_win') . '</span>'
        . '<button type="button" class="ir-artmodal-x" data-art-close aria-label="' . esc_attr(ir_t('ad_close')) . '">' . ir_icon('close') . '</button></div>'
        . '<div class="ir-win-body ir-artmodal-body"><div class="ir-artmodal-head"><figure>' . $fotoHtml . ($cred ? '<figcaption>' . esc_html($cred) . '</figcaption>' : '') . '</figure>'
        . '<div><p class="ir-art-today">' . ir_t('ad_today') . '</p><h3 class="ir-art-name" id="irArtTitle">' . esc_html($name) . '</h3>'
        . ($q ? '<button class="ir-btn ir-btn-sm" type="button" data-play="' . $q[0] . '" data-art-close data-snd="play">' . ir_icon('play') . esc_html(ir_t('ad_play', ['n' => count($q)])) . '</button>' : '') . '</div></div>'
        . (function_exists('ir_bio_gal_html') ? ir_bio_gal_html($p->ID) : '') . '<div class="ir-artmodal-text">' . $first . $more . '</div></div></div></div>';
    return $o;
}

/* ---------------- pannello: scheda dell'artista ---------------- */
add_action('add_meta_boxes', function () {
    add_meta_box('ir_art_wiki', '📖 Compila da Wikipedia', 'ir_art_box_wiki', 'ir_artista', 'side', 'high');
    add_meta_box('ir_art_extra', 'Foto e curiosità', 'ir_art_box_extra', 'ir_artista', 'normal', 'high');
});
function ir_art_box_wiki($post) {
    echo '<p>Cerca l’artista su Wikipedia in italiano e riempie biografia, foto e autore della foto. Se non lo trova, incolla qui sotto il link della sua pagina Wikipedia. Poi controlla e correggi.</p>'
        . '<p><input type="text" id="ir_wq" class="widefat" placeholder="Nome o link di Wikipedia (vuoto = titolo)"></p>'
        . '<p><button type="button" class="button button-primary" id="ir_wbtn">📖 Compila da Wikipedia</button></p><p id="ir_wst" class="description"></p>';
}
function ir_art_box_extra($post) {
    wp_nonce_field('ir_art', 'ir_art_nonce');
    $f = function ($k) use ($post) { return esc_attr(get_post_meta($post->ID, $k, true)); };
    echo '<p><label>Foto (link). Usa solo foto con licenza libera, es. da Wikimedia Commons<br><input type="url" class="large-text" id="ir_foto" name="ir_foto" value="' . $f('_ir_foto') . '"></label></p>';
    echo '<p id="ir_fprev_wrap" style="margin:0 0 12px"><img id="ir_fprev" alt="" src="' . esc_attr(ir_foto_url(get_post_meta($post->ID, '_ir_foto', true))) . '" style="max-width:240px;max-height:300px;height:auto;border:1px solid #c3c4c7;background:#f0f0f1;' . ($f('_ir_foto') === '' ? 'display:none' : '') . '"><span id="ir_fprev_no" class="description"' . ($f('_ir_foto') === '' ? '' : ' style="display:none"') . '>Nessuna foto: incolla un link o usa “Compila da Wikipedia”.</span></p>';
    echo '<p><label>Autore e licenza della foto (obbligatorio per le foto di Wikimedia)<br><input type="text" class="large-text" id="ir_foto_credit" name="ir_foto_credit" value="' . $f('_ir_foto_credit') . '"></label></p>';
    echo '<p><label>Curiosità sull’artista<br><textarea class="large-text ir-rich" id="ir_art_cur" rows="6" name="ir_art_cur">' . esc_textarea(get_post_meta($post->ID, '_ir_art_cur', true)) . '</textarea></label></p>';
    echo '<p><label>Altri nomi con cui compare nei brani (separati da virgola)<br><input type="text" class="large-text" name="ir_alias" value="' . $f('_ir_alias') . '"></label></p>';
    echo '<p><label>Pagina Wikipedia usata (compare come fonte sotto la biografia)<br><input type="url" class="large-text" id="ir_wiki" name="ir_wiki" value="' . $f('_ir_wiki') . '"></label></p>';
}
/** 4.25.9: se nel campo foto è stato incollato il link della PAGINA di un file di Wikipedia/Commons (…/wiki/File:Nome.png o …#/media/File:Nome.png) lo trasforma nel link diretto all'immagine. */
function ir_foto_url($u) {
    $u = trim((string) $u);
    if ($u !== '' && preg_match('~^(https?://[^/]*(?:wikipedia|wikimedia)\.org)/.*?(?:File|Immagine|Image|Datei):([^?#]+?)(?:\?.*)?$~iu', $u, $m)) {
        $host = preg_match('~wikimedia\.org~i', $m[1]) ? $m[1] : $m[1];
        return $host . '/wiki/Special:FilePath/' . str_replace('%20', '_', rawurlencode(rawurldecode($m[2]))) . '?width=800';
    }
    return $u;
}

add_action('save_post_ir_artista', function ($id) {
    if (!isset($_POST['ir_art_nonce']) || !wp_verify_nonce($_POST['ir_art_nonce'], 'ir_art') || (defined('DOING_AUTOSAVE') && DOING_AUTOSAVE) || !current_user_can('edit_post', $id)) return;
    update_post_meta($id, '_ir_foto', esc_url_raw(ir_foto_url(wp_unslash($_POST['ir_foto'] ?? ''))));
    update_post_meta($id, '_ir_foto_credit', sanitize_text_field(wp_unslash($_POST['ir_foto_credit'] ?? '')));
    update_post_meta($id, '_ir_art_cur', wp_kses_post(wp_unslash($_POST['ir_art_cur'] ?? '')));
    update_post_meta($id, '_ir_alias', sanitize_text_field(wp_unslash($_POST['ir_alias'] ?? '')));
    update_post_meta($id, '_ir_wiki', esc_url_raw(wp_unslash($_POST['ir_wiki'] ?? '')));
});

/* script Wikipedia (gira nel browser di chi amministra: nessun dato dei visitatori) */
function ir_art_wiki_js() { ?>
<script>
/* 4.26.238: ricerca severa. Prima si accontentava della voce più vicina (Masterboy → Ice MC, Kansas → lo Stato americano, R.E.M. → Skrillex).
   Ora accetta una voce solo se il titolo è proprio il nome dell'artista (o un suo rinvio), se l'inizio dice che è un artista o un gruppo
   e, quando conosciamo i suoi brani (o.songs), se la voce ne nomina almeno uno. Altrimenti: errore, meglio niente che la persona sbagliata.
   o = { en: 1 (prova anche Wikipedia in inglese), songs: [titoli], strict: 1 (senza brani riconosciuti non si fida) } */
window.irWiki = function (q, o) {
  o = o || {}; q = String(q || '').trim();
  var link = null, pm = q.match(/(?:https?:\/\/)?([a-z]{2,3})(?:\.m)?\.wikipedia\.org\/wiki\/([^#?]+)/i);
  if (pm) { link = pm[1].toLowerCase(); try { q = decodeURIComponent(pm[2]); } catch (e) { q = pm[2]; } q = q.replace(/_/g, ' '); }
  q = q.replace(/[\u2019\u2018`\u00b4]/g, "'");
  function api(l) { return 'https://' + l + '.wikipedia.org/w/api.php?origin=*&format=json&'; }
  function j(u) { return fetch(u).then(function (r) { if (!r.ok) throw net(r.status); return r.json(); }).then(function (r) { if (r && r.error) throw net(r.error.code); return r; }); }
  function net(c) { var e = new Error('Wikipedia non risponde adesso (' + c + ')'); e.net = true; return e; }
  function none(t) { var e = new Error(t); e.none = true; return e; } // nessuna voce giusta: diverso da un problema di rete
  var MUS = {
    it: /(progetto (?:euro ?dance|italo|dance|house)|cantant|cantautor|cantautric|interpret|musicist|musical|music|\bband\b|gruppo|rapper|disc jockey|\bdj\b|produttor|produttric|compositor|compositric|chitarrist|pianist|batterist|bassist|\bduo\b|\btrio\b|orchestra|\bcoro\b|tastierist|vocalist|polistrumentist|violinist|sassofonist|trombettist|soprano|tenore|paroliere|autore di canzoni)/i,
    en: /(singer|songwriter|musician|\bband\b|\bgroup\b|\bduo\b|\btrio\b|rapper|disc jockey|\bdjs?\b|producer|composer|guitarist|pianist|drummer|bassist|orchestra|choir|vocalist|remixer|music(al)? (project|act))/i
  };
  // voci che parlano di un disco, un film, un luogo, un elenco… e non di chi canta
  var BAD = {
    it: /(può riferirsi|può indicare|lista di persone|(?:è|era|sono|fu|è stato|è stata|sono stati|sono state) (?:un|una|uno|il|la|lo|l|gli|i|le|un'|l') ?(?:(?!cantant|cantaut|gruppo|band|duo|trio|dj|disc|rapper|musicist|produttor|progetto|orchestra|coro)[^\s.,]+ ){0,3}?(?:singolo|album|ep|raccolta|compilation|film|brano|canzone|serie televisiva|programma|romanzo|racconto|videogioco|città|comune|stato federato|strada|festival|genere musicale|nightclub|locale|discoteca|azienda|etichetta)\b)/i,
    en: /(may refer to|can refer to|(?:is|was|are|were) (?:a|an|the) (?:(?!singer|songwriter|group|band|duo|trio|dj|disc|rapper|musician|producer|project|orchestra|choir)[^\s.]+ ){0,6}?(?:single|album|ep|compilation|film|song|television series|novel|video game|city|town|state|street|festival|genre|nightclub|company|record label)\b)/i
  };
  function nm(x) { return String(x).toLowerCase().normalize('NFD').replace(/[\u0300-\u036f]/g, '').replace(/&/g, ' and ').replace(/\+/g, ' plus ').replace(/[^a-z0-9]+/g, ' ').trim(); }
  function key(x) { x = nm(String(x).replace(/\s*\([^)]*\)\s*$/, '')); var y = x.replace(/^(the|i|gli|le|il|lo|la|l) (?=.)/, '').replace(/\band\b/g, ' ').replace(/\be\b/g, ' '); return (y.replace(/ /g, '') || x.replace(/ /g, '')); }
  var K = key(q), songs = (o.songs || []).map(function (s) { return nm(String(s).replace(/[([].*$/, '')); }).filter(function (s) { return s.length > 3 && s !== nm(q); });
  function first(t) { return String(t).replace(/\s+/g, ' ').slice(0, 420); }
  function good(pg, l, viaName) {
    if (!pg || pg.missing !== undefined || !pg.extract || (pg.pageprops && 'disambiguation' in pg.pageprops)) return false;
    var f = first(pg.extract), h = f.split(/\. (?=[A-ZÀ-Ú])/)[0], n = ' ' + nm(pg.extract) + ' ';
    if (!(l === 'it' ? MUS.it : MUS.en).test(f) || (l === 'it' ? BAD.it : BAD.en).test(h)) return false;
    if (key(pg.title) !== K) { // un rinvio (es. 2Pac → Tupac Shakur) vale solo se la voce chiama così proprio quell'artista, all'inizio
      if (!viaName || (' ' + nm(f) + ' ').indexOf(' ' + nm(q) + ' ') < 0) return false;
    }
    if (songs.length) return songs.some(function (s) { return n.indexOf(' ' + s + ' ') >= 0; });
    return !o.strict;
  }
  var P = 'action=query&redirects=1&prop=extracts|pageimages|info|pageprops|langlinks&lllang=en&ppprop=disambiguation&explaintext=1&exsectionformat=wiki&piprop=thumbnail|name&pithumbsize=600&inprop=url&titles=';
  function page(l, t) { return j(api(l) + P + encodeURIComponent(t)).then(function (r) { var p = r.query && r.query.pages; return p ? p[Object.keys(p)[0]] : null; }); }
  function tryList(l, list, via) {
    var i = 0;
    return (function next() {
      if (i >= list.length) return Promise.resolve(null);
      var t = list[i++]; return page(l, t).then(function (pg) { return good(pg, l, via) ? { pg: pg, l: l } : next(); });
    })();
  }
  function find(l) {
    var tail = l === 'it' ? ['gruppo musicale', 'cantante', 'disc jockey', 'musicista', 'rapper'] : ['band', 'group', 'musical group', 'duo', 'singer', 'musician', 'DJ', 'rapper'];
    return tryList(l, [q], true).then(function (r) {
      if (r) return r;
      // quali di questi titoli esistono? una sola richiesta per tutti
      return j(api(l) + 'action=query&titles=' + encodeURIComponent(tail.map(function (x) { return q + ' (' + x + ')'; }).join('|'))).then(function (r) {
        var p = (r.query && r.query.pages) || {}, ex = Object.keys(p).filter(function (k) { return p[k].missing === undefined; }).map(function (k) { return p[k].title; });
        return tryList(l, ex, false);
      });
    }).then(function (r) {
      if (r) return r;
      return j(api(l) + 'action=query&list=search&srlimit=8&srsearch=' + encodeURIComponent(q + (l === 'it' ? ' cantante OR musicista OR gruppo OR disc jockey' : ' singer OR musician OR band OR DJ'))).then(function (r) {
        var res = ((r.query && r.query.search) || []).map(function (h) { return h.title; }).filter(function (t) { return key(t) === K; });
        return tryList(l, res.slice(0, 4), false);
      });
    });
  }
  var got = link ? page(link, q).then(function (pg) { if (!pg || pg.missing !== undefined || !pg.extract) throw none('Il link non porta a una voce'); return { pg: pg, l: link }; })
    : find('it').then(function (r) { return r || (o.en ? find('en') : null); });
  return got.then(function (r) {
    if (!r) throw none(o.en ? 'nessuna voce sicura su Wikipedia' : 'Nessuna voce sicura in italiano: controlla a mano o incolla il link della pagina giusta');
    var pg = r.pg, enT = r.l === 'en' ? pg.title : ((pg.langlinks && pg.langlinks[0] && (pg.langlinks[0]['*'] || pg.langlinks[0].title)) || '');
    var txt = (pg.extract || '').split(/\n== *(Note|Bibliografia|Voci correlate|Collegamenti esterni|Altri progetti|Discografia|Filmografia|Premi e riconoscimenti|Riconoscimenti|Formazione|Videografia|Tournée|References|External links|See also|Discography|Further reading|Notes|Awards) *==[\s\S]*$/)[0];
    if (txt.length > 14000) txt = txt.slice(0, 14000).replace(/\n[^\n]*$/, '');
    var html = txt.split(/\n+/).map(function (l) { l = l.trim(); if (!l) return ''; var h = l.match(/^=+\s*(.*?)\s*=+$/); l = (h ? h[1] : l).replace(/[<>&]/g, function (c) { return { '<': '&lt;', '>': '&gt;', '&': '&amp;' }[c]; }); return h ? '<h4>' + l + '</h4>' : '<p>' + l + '</p>'; }).join('\n');
    var out = { title: pg.title, url: pg.fullurl, lang: r.l, enTitle: enT, html: html, foto: pg.thumbnail ? pg.thumbnail.source : '', credit: '' };
    // niente foto nella voce italiana? la cerco nella voce inglese collegata (non in una che ha solo lo stesso titolo)
    var img = pg.pageimage ? Promise.resolve({ name: pg.pageimage, src: out.foto }) : (enT && r.l !== 'en' ? j(api('en') + 'action=query&redirects=1&prop=pageimages&piprop=thumbnail|name&pithumbsize=600&titles=' + encodeURIComponent(enT)).then(function (e) {
      var ep = e.query && e.query.pages && e.query.pages[Object.keys(e.query.pages)[0]];
      return ep && ep.pageimage && ep.thumbnail ? { name: ep.pageimage, src: ep.thumbnail.source } : null;
    }, function () { return null; }) : Promise.resolve(null));
    return img.then(function (im) {
    if (!im) { out.foto = ''; return out; }
    out.foto = im.src;
    return j('https://commons.wikimedia.org/w/api.php?origin=*&format=json&action=query&prop=imageinfo&iiprop=extmetadata&titles=' + encodeURIComponent('File:' + im.name)).then(function (c) {
      var p = c.query && c.query.pages && c.query.pages[Object.keys(c.query.pages)[0]], m = p && p.imageinfo && p.imageinfo[0].extmetadata;
      if (!m) { out.foto = ''; return out; } // senza licenza verificabile meglio niente foto
      var who = (m.Artist ? m.Artist.value.replace(/<[^>]+>/g, '').trim() : 'Autore sconosciuto'), lic = m.LicenseShortName ? m.LicenseShortName.value : '';
      if (!lic || /fair use|non.free/i.test(lic)) { out.foto = ''; return out; }
      out.credit = 'Foto: ' + who + ', ' + lic + ', via Wikimedia Commons'; return out;
    }, function () { out.foto = ''; return out; });
    });
  });
};
</script>
<?php }

add_action('admin_footer-post.php', 'ir_art_edit_js');
add_action('admin_footer-post-new.php', 'ir_art_edit_js');
function ir_art_edit_js() {
    $sc = get_current_screen(); if (!$sc || $sc->post_type !== 'ir_artista') return;
    ir_art_wiki_js(); ?>
<script>
jQuery(function ($) {
  function fu(u) { var m = String(u || '').trim().match(/^(https?:\/\/[^\/]*(?:wikipedia|wikimedia)\.org)\/.*?(?:File|Immagine|Image|Datei):([^?#]+)/i); return m ? m[1] + '/wiki/Special:FilePath/' + m[2].replace(/%20/g, '_') + '?width=800' : u; }
  function prev() { var u = fu($('#ir_foto').val()), i = $('#ir_fprev'); if (u) { i.attr('src', u).show(); $('#ir_fprev_no').hide(); } else { i.hide(); $('#ir_fprev_no').show(); } }
  $('#ir_foto').on('input change', prev);
  $('#ir_wbtn').on('click', function () {
    var q = $('#ir_wq').val() || $('#title').val(), st = $('#ir_wst'); if (!q) { st.text('Scrivi prima il nome.'); return; }
    st.text('Cerco “' + q + '” su Wikipedia…');
    irWiki(q).then(function (r) {
      if (window.tinymce && tinymce.get('content') && !tinymce.get('content').isHidden()) tinymce.get('content').setContent(r.html); else $('#content').val(r.html);
      if (!$('#title').val()) $('#title').val(r.title).trigger('input');
      $('#ir_wiki').val(r.url); if (r.foto) { $('#ir_foto').val(r.foto).trigger('input'); $('#ir_foto_credit').val(r.credit); }
      st.html('Fatto: <a target="_blank" href="' + r.url + '">' + r.title + '</a>. ' + (r.foto ? 'Foto trovata con licenza libera.' : 'Nessuna foto con licenza libera.') + (r.lang !== 'it' ? ' <strong>Attenzione: il testo non è in italiano, va tradotto.</strong>' : '') + ' Controlla che sia l’artista giusto, poi premi Aggiorna/Pubblica.');
    }).catch(function (e) { st.text('Non trovato: ' + e.message); });
  });
});
</script>
<?php }

/* elenco Artisti: crea le schede dai brani + compila tutte da Wikipedia */
add_action('admin_notices', function () {
    $sc = get_current_screen();
    if (!$sc || $sc->id !== 'edit-ir_artista') return;
    $n = wp_count_posts('ir_artista');
    echo '<div class="notice notice-info"><p><strong>Artisti:</strong> ogni giorno la Home mostra “L’artista del giorno” scelto tra le schede <em>pubblicate</em> con una biografia. '
        . '<a class="button" href="' . esc_url(wp_nonce_url(admin_url('edit.php?post_type=ir_artista&ir_art_make=1'), 'ir_art_make')) . '">1 · Crea le schede dagli artisti dei brani</a> '
        . '<button type="button" class="button button-primary" id="ir_wall">2 · 📖 Compila da Wikipedia le schede vuote</button> <span id="ir_wall_st"></span></p>'
        . '<p class="description">Le schede compilate restano in <strong>bozza</strong>: controlla che sia l’artista giusto, sistema il testo e premi Pubblica. Testi di Wikipedia: licenza CC BY-SA, la fonte compare in automatico sotto la biografia.</p></div>';
});
add_action('admin_init', function () {
    if (empty($_GET['ir_art_make']) || !current_user_can('edit_posts') || !check_admin_referer('ir_art_make')) return;
    $have = [];
    foreach (get_posts(['post_type' => 'ir_artista', 'post_status' => 'any', 'numberposts' => -1]) as $p) $have[ir_art_norm($p->post_title)] = 1;
    $made = 0;
    foreach (array_keys(ir_genres()) as $g) foreach (ir_get_tracks($g) as $t) {
        $name = ir_art_main($t['a']); $k = ir_art_norm($name);
        if ($k === '' || isset($have[$k])) continue;
        $have[$k] = 1;
        if (wp_insert_post(['post_type' => 'ir_artista', 'post_status' => 'draft', 'post_title' => $name, 'post_content' => ''])) $made++;
    }
    wp_safe_redirect(admin_url('edit.php?post_type=ir_artista&ir_made=' . $made)); exit;
});
add_action('admin_notices', function () { if (isset($_GET['ir_made'])) echo '<div class="notice notice-success is-dismissible"><p>Create ' . (int) $_GET['ir_made'] . ' schede in bozza.</p></div>'; });
add_action('wp_ajax_ir_art_empty', function () {
    if (!current_user_can('edit_posts')) wp_send_json_error();
    $o = [];
    foreach (get_posts(['post_type' => 'ir_artista', 'post_status' => ['draft', 'publish', 'pending'], 'numberposts' => -1]) as $p)
        if (trim(wp_strip_all_tags($p->post_content)) === '') $o[] = ['id' => $p->ID, 'name' => $p->post_title];
    wp_send_json_success($o);
});
add_action('wp_ajax_ir_art_save', function () {
    check_ajax_referer('ir_art_bulk');
    $id = (int) ($_POST['id'] ?? 0);
    if (!$id || !current_user_can('edit_post', $id) || get_post_type($id) !== 'ir_artista') wp_send_json_error();
    $upd = ['ID' => $id];
    if (empty($_POST['only_foto']) && empty($_POST['gal_only'])) {
        $new = wp_kses_post(wp_unslash($_POST['html'] ?? ''));
        $old = (string) get_post_field('post_content', $id);
        if (!empty($_POST['ai']) && trim(wp_strip_all_tags($old)) !== '' && $old !== $new) update_post_meta($id, '_ir_bio_old', $old); // 4.24.38: il testo di prima resta salvato
        $upd['post_content'] = $new; update_post_meta($id, '_ir_wiki', esc_url_raw(wp_unslash($_POST['url'] ?? '')));
        if (!empty($_POST['ai'])) update_post_meta($id, '_ir_bio_ai', 1);
    }
    if (!empty($_POST['publish']) && trim(wp_strip_all_tags((string) ($upd['post_content'] ?? get_post_field('post_content', $id)))) !== '') $upd['post_status'] = 'publish';
    if (count($upd) > 1) wp_update_post($upd);
    if (!empty($_POST['foto'])) { update_post_meta($id, '_ir_foto', esc_url_raw(wp_unslash($_POST['foto']))); update_post_meta($id, '_ir_foto_credit', sanitize_text_field(wp_unslash($_POST['credit'] ?? ''))); }
    if (isset($_POST['gallery']) && function_exists('ir_bio_save_gallery')) ir_bio_save_gallery($id, (string) wp_unslash($_POST['gallery']));
    wp_send_json_success(['foto' => get_post_meta($id, '_ir_foto', true)]);
});
/* nuovo artista dal pannello "Artista del giorno" */
add_action('wp_ajax_ir_art_new', function () {
    check_ajax_referer('ir_art_bulk');
    if (!current_user_can('edit_posts')) wp_send_json_error();
    $name = sanitize_text_field(wp_unslash($_POST['name'] ?? ''));
    if ($name === '') wp_send_json_error(['msg' => 'Scrivi il nome']);
    foreach (get_posts(['post_type' => 'ir_artista', 'post_status' => ['publish', 'draft', 'pending'], 'numberposts' => -1]) as $p)
        if (ir_art_norm($p->post_title) === ir_art_norm($name)) wp_send_json_success(['id' => $p->ID, 'name' => $p->post_title, 'edit' => get_edit_post_link($p->ID, 'raw'), 'had' => 1]);
    $id = wp_insert_post(['post_type' => 'ir_artista', 'post_status' => 'publish', 'post_title' => $name, 'post_content' => '']);
    if (!$id || is_wp_error($id)) wp_send_json_error(['msg' => 'Non riesco a crearlo']);
    wp_send_json_success(['id' => $id, 'name' => $name, 'edit' => get_edit_post_link($id, 'raw')]);
});
/* elimina un artista (va nel cestino: si può recuperare da Artisti → Cestino) */
add_action('wp_ajax_ir_art_trash', function () {
    check_ajax_referer('ir_art_bulk');
    $id = (int) ($_POST['id'] ?? 0);
    if (!$id || get_post_type($id) !== 'ir_artista' || !current_user_can('delete_post', $id)) wp_send_json_error();
    $r = get_option('ir_art_rot', []);
    if (!empty($r['ids']) && in_array($id, array_map('intval', $r['ids']), true)) {
        ir_rot_mark('ir_art_rot'); $r = get_option('ir_art_rot', []); $l = array_values(array_map('intval', $r['ids']));
        if ((int) ($r['id'] ?? 0) === $id) $r['id'] = $l[(array_search($id, $l, true) + 1) % count($l)]; // eliminato quello di oggi: tocca al prossimo
        $r['ids'] = array_values(array_diff($l, [$id])); update_option('ir_art_rot', $r, false);
    }
    wp_trash_post($id);
    wp_send_json_success();
});
add_action('admin_footer-edit.php', function () {
    $sc = get_current_screen(); if (!$sc || $sc->post_type !== 'ir_artista') return;
    ir_art_wiki_js(); ?>
<script>
jQuery(function ($) {
  $('#ir_wall').on('click', function () {
    var b = $(this).prop('disabled', true), st = $('#ir_wall_st'), nonce = '<?php echo esc_js(wp_create_nonce('ir_art_bulk')); ?>';
    st.text('Preparo l’elenco…');
    $.post(ajaxurl, { action: 'ir_art_empty' }).done(function (r) {
      var list = (r && r.data) || [], ok = 0, i = 0;
      if (!list.length) { st.text('Nessuna scheda vuota.'); b.prop('disabled', false); return; }
      (function next() {
        if (i >= list.length) { st.text('Fatto: compilate ' + ok + ' schede su ' + list.length + '. Ricarica la pagina, controllale e pubblicale.'); b.prop('disabled', false); return; }
        var a = list[i++]; st.text('(' + i + '/' + list.length + ') ' + a.name + '…');
        irWiki(a.name).then(function (w) {
          return $.post(ajaxurl, { action: 'ir_art_save', _ajax_nonce: nonce, id: a.id, html: w.html, url: w.url, foto: w.foto, credit: w.credit }).then(function () { ok++; });
        }).catch(function () {}).then(function () { setTimeout(next, 250); });
      })();
    });
  });
});
</script>
<?php });


/* =====================================================================
   Artista del giorno: la tua scaletta a rotazione
   ===================================================================== */
add_action('admin_menu', function () {
    add_submenu_page('infinite-rhythms', 'Artista del giorno', 'Artista del giorno', 'edit_posts', 'ir-art-cal', 'ir_art_rot_page');
});
function ir_art_rot_page() {
    if (!current_user_can('edit_posts')) return;
    $tz = wp_timezone(); $today = current_time('Y-m-d');
    if (isset($_POST['ir_rot_nonce']) && wp_verify_nonce($_POST['ir_rot_nonce'], 'ir_rot')) {
        $ids = array_values(array_unique(array_filter(array_map('intval', explode(',', (string) ($_POST['ir_rot_ids'] ?? ''))))));
        foreach ($ids as $id) if (get_post_type($id) === 'ir_artista' && get_post_status($id) !== 'publish' && get_post_meta($id, '_ir_bc_do', true) !== 'hide') wp_update_post(['ID' => $id, 'post_status' => 'publish']); // in scaletta = pubblicato
        $first = (int) ($_POST['ir_rot_today'] ?? 0);
        $pos = array_search($first, $ids, true); if ($pos === false) $pos = 0;
        $start = (new DateTimeImmutable($today, $tz))->modify('-' . $pos . ' days')->format('Y-m-d'); // oggi tocca all'artista scelto
        update_option('ir_art_rot', ['ids' => ir_rot_keep_hidden($ids, ir_art_rot()), 'start' => $start, 'day' => $today, 'id' => (int) ($ids[$pos] ?? 0)], false);
        ir_flush_cache();
        echo '<div class="notice notice-success is-dismissible"><p>Scaletta salvata: <strong>' . count($ids) . '</strong> artisti in rotazione.</p></div>';
    }
    $rot = ir_art_rot(); $n = count($rot['ids']); $hid = ir_rot_hidden($rot);
    $todayPos = ir_art_rot_pos($today, $rot);
    $all = get_posts(['post_type' => 'ir_artista', 'post_status' => ['publish', 'draft', 'pending'], 'numberposts' => -1, 'orderby' => 'title', 'order' => 'ASC']);
    $giorni = ['dom', 'lun', 'mar', 'mer', 'gio', 'ven', 'sab'];
    $row = function ($p, $inRot, $k = 0) use ($tz, $today, $todayPos, $n, $giorni) {
        $foto = (string) get_post_meta($p->ID, '_ir_foto', true);
        $bio = trim(wp_strip_all_tags($p->post_content)) !== '';
        $date = '';
        if ($inRot) { $dd = (($k - $todayPos) % $n + $n) % $n; $d = (new DateTimeImmutable($today, $tz))->modify('+' . $dd . ' days'); $date = $dd === 0 ? '<b>OGGI</b>' : esc_html($giorni[(int) $d->format('w')] . ' ' . $d->format('d/m')); }
        return '<li data-id="' . $p->ID . '" data-name="' . esc_attr($p->post_title) . '" data-bio="' . ($bio ? 1 : 0) . '" data-foto="' . ($foto ? 1 : 0) . '"' . ($inRot && $k === $todayPos ? ' class="is-today"' : '') . '>'
            . '<span class="ir-rot-n"></span>'
            . '<span class="ir-rot-ph">' . ($foto ? '<img src="' . esc_url($foto) . '" alt="" referrerpolicy="no-referrer">' : '<i>' . esc_html(mb_substr($p->post_title, 0, 1)) . '</i>') . '</span>'
            . '<span class="ir-rot-name"><a href="' . esc_url(get_edit_post_link($p->ID, 'raw')) . '">' . esc_html($p->post_title) . '</a> <span class="ir-rot-tags">' . ($bio ? '' : '<span class="ir-rot-warn">senza biografia</span>') . ($p->post_status !== 'publish' ? '<span class="ir-rot-draft">bozza</span>' : '') . '</span><span class="ir-rot-st"></span></span>'
            . '<span class="ir-rot-date">' . $date . '</span>'
            . '<span class="ir-rot-btns">'
            . '<label class="only-in" title="Oggi tocca a lui"><input type="radio" name="ir_rot_today" value="' . $p->ID . '"' . ($inRot && $k === $todayPos ? ' checked' : '') . '> oggi</label>'
            . '<button type="button" class="button only-in ir-up" title="Sposta su">▲</button><button type="button" class="button only-in ir-down" title="Sposta giù">▼</button>'
            . '<button type="button" class="button button-primary only-out ir-add">+ Aggiungi</button>'
            . '<button type="button" class="button only-in ir-rm" title="Togli dalla scaletta (l’artista resta)">Togli</button>'
            . '<a class="button" href="' . esc_url(get_edit_post_link($p->ID, 'raw')) . '" title="Modifica nome, foto e biografia">✏️</a>'
            . '<button type="button" class="button ir-wk" title="Riprendi foto e biografia da Wikipedia">🔄</button>'
            . '<button type="button" class="button ir-del" title="Elimina l’artista (va nel cestino)">🗑️</button>'
            . '</span></li>';
    };
    $byId = []; foreach ($all as $p) $byId[$p->ID] = $p;
    ?>
    <div class="wrap ir-rot">
      <h1>Artista del giorno</h1>
      <div class="ir-rot-top">
        <?php if ($n): $tp = get_post($rot['ids'][$todayPos]); ?>
          <div class="ir-rot-now"><span>OGGI IN HOME</span><strong><?php echo esc_html($tp->post_title); ?></strong><em>n° <?php echo $todayPos + 1; ?> di <?php echo $n; ?> · domani: <?php echo esc_html(get_the_title($rot['ids'][($todayPos + 1) % $n])); ?></em></div>
        <?php else: ?>
          <div class="ir-rot-now is-empty"><span>SCALETTA VUOTA</span><strong>Nessun artista del giorno in Home</strong><em>aggiungi gli artisti che vuoi tu: compaiono solo quelli scelti</em></div>
        <?php endif; ?>
        <div class="ir-rot-count"><b id="irRotBig"><?php echo $n; ?></b><span>artisti in scaletta</span><em><?php echo $n ? 'un giro completo dura ' . $n . ' giorni' : ''; ?></em></div>
      </div>
      <div class="ir-rot-new">
        <label for="irRotNew"><strong>Aggiungi un artista:</strong></label>
        <input type="text" id="irRotNew" placeholder="Scrivi il nome, es. Madonna" autocomplete="off">
        <button type="button" class="button button-primary" id="irRotNewBtn">+ Aggiungi in scaletta</button>
        <span class="description">Foto e biografia arrivano da sole da Wikipedia.</span>
        <div id="irRotMsg" class="ir-rot-msg"></div>
      </div>
      <form method="post" id="irRotForm"><?php wp_nonce_field('ir_rot', 'ir_rot_nonce'); ?>
        <input type="hidden" name="ir_rot_ids" id="irRotIds" value="<?php echo esc_attr(implode(',', $rot['ids'])); ?>">
        <p class="ir-rot-note">Le modifiche alla scaletta valgono dopo il salvataggio. Eliminare un artista (🗑️) vale subito.</p>
        <?php if ($hid) : ?><details style="margin:0 0 12px;max-width:1300px"><summary><?php echo count($hid) === 1 ? '1 artista nascosto tiene il posto in scaletta: ricompare' : count($hid) . ' artisti nascosti tengono il posto in scaletta: ricompaiono'; ?> quando la biografia torna visibile</summary><p><?php echo esc_html(implode(', ', array_map(function ($id) { return html_entity_decode(get_the_title($id), ENT_QUOTES, 'UTF-8'); }, $hid))); ?></p></details><?php endif; ?>
        <div class="ir-rot-cols">
          <div class="ir-rot-col">
            <h2>🎤 In scaletta <b id="irRotN"><?php echo $n; ?></b><input type="search" id="irRotQin" placeholder="Cerca per nome o cognome…"></h2>
            <ol class="ir-rot-list" id="irRotIn"><?php foreach ($rot['ids'] as $k => $id) if (isset($byId[$id])) echo $row($byId[$id], true, $k); ?></ol>
            <p class="ir-rot-empty" id="irRotEmpty" <?php echo $n ? 'hidden' : ''; ?>>Nessun artista in scaletta: aggiungilo qui sopra o dalla colonna a destra.</p>
          </div>
          <div class="ir-rot-col is-out">
            <h2>Altri artisti <b class="is-grey" id="irRotOutN"></b><input type="search" id="irRotQ" placeholder="Cerca per nome o cognome…"></h2>
            <ul class="ir-rot-list" id="irRotOut"><?php foreach ($all as $p) if (!in_array($p->ID, $rot['ids'], true) && !in_array($p->ID, $hid, true)) echo $row($p, false); ?></ul>
          </div>
        </div>
        <p class="ir-rot-save"><button class="button button-primary button-hero">💾 Salva la scaletta</button> <span class="description" id="irRotDirty">Le modifiche alla scaletta valgono dopo il salvataggio. Eliminare un artista (🗑️) vale subito.</span></p>
      </form>
    </div>
    <style>
      .ir-rot-top{display:flex;flex-wrap:wrap;gap:14px;max-width:1300px;margin:14px 0}
      .ir-rot-now{flex:1 1 420px;display:flex;flex-wrap:wrap;align-items:baseline;gap:6px 14px;padding:14px 18px;background:#14111c;color:#fff;border-left:6px solid #ff2a8a;border-radius:6px}
      .ir-rot-now span{font:700 11px/1 monospace;letter-spacing:.2em;color:#ff2a8a}.ir-rot-now strong{font-size:22px}.ir-rot-now em{color:#b9b2cf;font-style:normal}
      .ir-rot-now.is-empty{border-color:#ffd600}.ir-rot-now.is-empty span{color:#ffd600}
      .ir-rot-count{flex:0 0 auto;display:grid;grid-template-columns:auto auto;align-items:center;gap:0 12px;padding:10px 18px;background:#14111c;color:#fff;border-radius:6px;border-left:6px solid #16ff5c}
      .ir-rot-count b{grid-row:span 2;font:700 44px/1 monospace;color:#16ff5c;text-shadow:0 0 12px rgba(22,255,92,.5)}.ir-rot-count span{font-weight:700;font-size:15px}.ir-rot-count em{color:#b9b2cf;font-style:normal;font-size:12px}
      .ir-rot-new{max-width:1300px;display:flex;flex-wrap:wrap;align-items:center;gap:8px 10px;padding:12px 14px;background:#fff;border:1px solid #dcdcde;border-radius:8px;margin-bottom:16px}
      .ir-rot-new input{width:280px}.ir-rot-msg{flex-basis:100%;font-weight:600}
      .ir-rot-col h2 input[type=search]{float:right;margin:-4px 0 0;width:min(240px,50%)}
      .ir-rot-cols{display:grid;grid-template-columns:minmax(0,1.25fr) minmax(0,1fr);gap:22px;max-width:1300px}
      @media (max-width:1100px){.ir-rot-cols{grid-template-columns:1fr}}
      .ir-rot-col{background:#fff;border:1px solid #dcdcde;border-radius:8px;padding:12px 14px}
      .ir-rot-col h2{display:flex;align-items:center;gap:10px;margin:4px 0 10px;font-size:16px}
      .ir-rot-col h2 b{background:#ff2a8a;color:#fff;border-radius:20px;padding:1px 10px;font-size:13px}.ir-rot-col h2 b.is-grey{background:#8c8f94}
      .ir-rot-col h2 input{margin-left:auto;max-width:180px}
      .ir-rot-list{margin:0;padding:0;list-style:none;counter-reset:rot}
      .ir-rot-list li{display:grid;grid-template-columns:30px 46px minmax(0,1fr) 72px auto;align-items:center;gap:10px;padding:6px 8px;margin:0;border-bottom:1px solid #f0f0f1}
      #irRotIn li{counter-increment:rot}#irRotIn .ir-rot-n::before{content:counter(rot);font:700 13px monospace;color:#888}
      #irRotIn li.is-today{background:#fff0f7;box-shadow:inset 4px 0 #ff2a8a}
      .ir-rot-ph{width:46px;height:46px;border-radius:4px;overflow:hidden;background:#14111c;color:#ff2a8a;display:grid;place-items:center;font-weight:700;font-size:18px;font-style:normal}
      .ir-rot-ph i{font-style:normal}.ir-rot-ph img{width:100%;height:100%;object-fit:cover}
      .ir-rot-name a{font-weight:600;text-decoration:none}.ir-rot-st{display:block;font-size:11px;color:#2271b1}
      .ir-rot-warn,.ir-rot-draft{display:inline-block;background:#fcf0c3;color:#7a5b00;font-size:11px;border-radius:3px;padding:0 5px;margin-left:4px}.ir-rot-draft{background:#e5e5e5;color:#555}
      .ir-rot-date{font-size:12px;color:#646970;white-space:nowrap}.ir-rot-date b{color:#ff2a8a}
      .ir-rot-btns{display:flex;flex-wrap:wrap;gap:4px;align-items:center;justify-content:flex-end}.ir-rot-btns .button{min-height:28px;line-height:26px;padding:0 8px}
      .ir-rot-btns label{font-size:12px;margin-right:2px;white-space:nowrap}
      #irRotIn .only-out,#irRotOut .only-in{display:none}
      #irRotOut li{grid-template-columns:0 46px minmax(0,1fr) 0 auto}
      .ir-rot-save{position:sticky;bottom:0;background:#f0f0f1;padding:10px 0;margin:0}
      .ir-rot-note{display:none}
      /* 4.26.93: sul telefono ogni artista è una scheda ordinata (foto, nome, data sotto, pulsanti in una riga) e la barra "Salva" è sottile */
      @media (max-width:782px){
        .ir-rot-col{padding:10px}
        .ir-rot-col h2{flex-wrap:wrap}
        .ir-rot-col h2 input,.ir-rot-col h2 input[type=search]{float:none;margin:6px 0 0 !important;width:100% !important;max-width:none !important;flex-basis:100%}
        .ir-rot-list li,#irRotOut li{grid-template-columns:22px 52px minmax(0,1fr);grid-template-areas:"n ph name" "n ph date" "b b b";column-gap:10px;row-gap:2px;padding:10px 4px}
        .ir-rot-n{grid-area:n;align-self:center}.ir-rot-ph{grid-area:ph;width:52px;height:52px}
        .ir-rot-name{grid-area:name;align-self:end;min-width:0}.ir-rot-name a{display:block;font-size:15px;line-height:1.25;overflow-wrap:anywhere}
        .ir-rot-date{grid-area:date;align-self:start;font-size:12px}
        .ir-rot-btns{grid-area:b;justify-content:flex-start;flex-wrap:nowrap;gap:5px;margin-top:8px}
        .ir-rot-btns .button{min-height:36px;line-height:34px;padding:0 4px;flex:1 1 0;min-width:0;text-align:center;font-size:13px}
        .ir-rot-btns label{flex:none}
        .ir-rot-btns label{display:inline-flex;align-items:center;gap:4px;margin-right:4px;font-size:13px}
        .ir-rot-save{padding:8px 0}.ir-rot-save .button-hero{width:100%;min-height:44px !important;line-height:42px !important;padding:0 12px !important;font-size:15px !important}
        .ir-rot-save .description{display:none}
        .ir-rot-note{display:block;margin:0 0 8px;color:#646970;font-size:13px}
      }
    </style>
    <?php ir_art_wiki_js(); ?>
    <script>
    jQuery(function ($) {
      var inL = document.getElementById('irRotIn'), outL = document.getElementById('irRotOut'), ids = document.getElementById('irRotIds');
      var nonce = '<?php echo esc_js(wp_create_nonce('ir_art_bulk')); ?>', msg = $('#irRotMsg');
      function sync() {
        var v = [].map.call(inL.children, function (li) { return li.getAttribute('data-id'); });
        ids.value = v.join(','); $('#irRotN, #irRotBig').text(v.length); $('#irRotOutN').text(outL.children.length);
        document.getElementById('irRotEmpty').hidden = v.length > 0;
        if (v.length && !inL.querySelector('input[type=radio]:checked')) inL.querySelector('input[type=radio]').checked = true;
      }
      // foto e biografia da Wikipedia, una scheda alla volta
      var queue = [], busy = false;
      function fill(li, force) { if (li._q && !force) return; li._q = 1; queue.push([li, force]); run(); }
      function run() {
        if (busy || !queue.length) return; busy = true;
        var it = queue.shift(), li = it[0], force = it[1], st = $(li).find('.ir-rot-st');
        var needBio = force || li.getAttribute('data-bio') !== '1';
        st.text('Cerco su Wikipedia…');
        irWiki(li.getAttribute('data-name')).then(function (w) {
          if (!w.foto && !needBio) { st.text('Nessuna foto con licenza libera su Wikipedia'); return; }
          return $.post(ajaxurl, { action: 'ir_art_save', _ajax_nonce: nonce, id: li.getAttribute('data-id'), html: w.html, url: w.url, foto: w.foto, credit: w.credit, only_foto: needBio ? 0 : 1 }).then(function (r) {
            if (w.foto) { $(li).find('.ir-rot-ph').html('<img src="' + w.foto + '" alt="" referrerpolicy="no-referrer">'); li.setAttribute('data-foto', '1'); }
            if (needBio) { li.setAttribute('data-bio', '1'); $(li).find('.ir-rot-warn').remove(); }
            st.html('✔ Da Wikipedia: <a target="_blank" href="' + w.url + '">' + w.title + '</a>' + (w.foto ? '' : ' (senza foto con licenza libera)'));
          });
        }).catch(function (e) { st.text('⚠ ' + (e && e.message ? e.message : 'Wikipedia non risponde')); })
          .then(function () { busy = false; setTimeout(run, 300); });
      }
      // all'apertura: completa da solo le schede senza foto o senza biografia, e quelle con la foto che non si carica
      $('.ir-rot-list li').each(function () { if (this.getAttribute('data-bio') !== '1' || this.getAttribute('data-foto') !== '1') fill(this); });
      $('.ir-rot-ph img').on('error', function () { var li = $(this).closest('li')[0]; li.setAttribute('data-foto', '0'); $(this).replaceWith('<i>?</i>'); fill(li, false); });
      $('#irRotForm').on('click', 'button', function (e) {
        var li = this.closest('li'); if (!li) return; e.preventDefault();
        var b = $(this);
        if (b.hasClass('ir-add')) { inL.appendChild(li); $(li).find('.ir-rot-date').text('nuovo'); }
        else if (b.hasClass('ir-rm')) { var r = li.querySelector('input[type=radio]'); if (r) r.checked = false; li.classList.remove('is-today'); outL.insertBefore(li, outL.firstChild); $(li).find('.ir-rot-date').text(''); }
        else if (b.hasClass('ir-up') && li.previousElementSibling) inL.insertBefore(li, li.previousElementSibling);
        else if (b.hasClass('ir-down') && li.nextElementSibling) inL.insertBefore(li.nextElementSibling, li);
        else if (b.hasClass('ir-wk')) fill(li, true);
        else if (b.hasClass('ir-del')) {
          if (!confirm('Eliminare “' + li.getAttribute('data-name') + '”? Va nel cestino degli Artisti (si può recuperare).')) return;
          $.post(ajaxurl, { action: 'ir_art_trash', _ajax_nonce: nonce, id: li.getAttribute('data-id') }).done(function (r) { if (r && r.success) { $(li).remove(); sync(); } else alert('Non riesco a eliminarlo.'); });
          return;
        }
        sync();
      });
      /* ricerca per nome, cognome o gruppo: senza maiuscole, accenti e apostrofi; ogni parola scritta deve comparire all'inizio di una parola del nome (così "agostino" trova Gigi D'Agostino e "d ago" pure) */
      function nm(x) { return ' ' + String(x).toLowerCase().normalize('NFD').replace(/[\u0300-\u036f]/g, '').replace(/&/g, ' and ').replace(/[^a-z0-9]+/g, ' ').trim(); }
      function applyQ(list, q) {
        var w = nm(q).trim().split(' ').filter(Boolean);
        $(list).children('li').each(function () {
          var n = nm(this.getAttribute('data-name')), ok = w.every(function (t) { return n.indexOf(' ' + t) >= 0; });
          this.style.display = ok ? '' : 'none';
        });
      }
      function reQ() { applyQ(outL, $('#irRotQ').val()); applyQ(inL, $('#irRotQin').val()); }
      $('#irRotQ, #irRotQin').on('input search', reQ);
      $('#irRotForm').on('click', 'button', function () { setTimeout(reQ, 0); });
      function addNew() {
        var name = $.trim($('#irRotNew').val()); if (!name) return;
        msg.text('Creo “' + name + '”…');
        $.post(ajaxurl, { action: 'ir_art_new', _ajax_nonce: nonce, name: name }).done(function (r) {
          if (!r || !r.success) { msg.text((r && r.data && r.data.msg) || 'Errore'); return; }
          var d = r.data, li = document.querySelector('.ir-rot-list li[data-id="' + d.id + '"]');
          if (!li) {
            var tpl = (inL.firstElementChild || outL.firstElementChild);
            li = document.createElement('li'); li.setAttribute('data-id', d.id); li.setAttribute('data-name', d.name); li.setAttribute('data-bio', '0'); li.setAttribute('data-foto', '0');
            li.innerHTML = '<span class="ir-rot-n"></span><span class="ir-rot-ph"><i>' + d.name.charAt(0) + '</i></span><span class="ir-rot-name"><a href="' + d.edit + '"></a> <span class="ir-rot-tags"></span><span class="ir-rot-st"></span></span><span class="ir-rot-date"></span>'
              + '<span class="ir-rot-btns"><label class="only-in"><input type="radio" name="ir_rot_today" value="' + d.id + '"> oggi</label><button type="button" class="button only-in ir-up">▲</button><button type="button" class="button only-in ir-down">▼</button><button type="button" class="button button-primary only-out ir-add">+ Aggiungi</button><button type="button" class="button only-in ir-rm">Togli</button><a class="button" href="' + d.edit + '">✏️</a><button type="button" class="button ir-wk">🔄</button><button type="button" class="button ir-del">🗑️</button></span>';
            $(li).find('.ir-rot-name a').text(d.name);
          }
          inL.appendChild(li); $(li).find('.ir-rot-date').text('nuovo'); sync(); fill(li, li.getAttribute('data-bio') !== '1');
          msg.text('“' + d.name + '” aggiunto in fondo alla scaletta. Premi “Salva la scaletta” per confermare.'); $('#irRotNew').val('');
        });
      }
      $('#irRotNewBtn').on('click', addNew);
      $('#irRotNew').on('keydown', function (e) { if (e.key === 'Enter') { e.preventDefault(); addNew(); } });
      sync();
    });
    </script>
    <?php
}

/* elenco Artisti: colonna "Scaletta" (posizione e prossimo giorno) */
add_filter('manage_ir_artista_posts_columns', function ($c) { $c['ir_rot'] = 'Artista del giorno'; return $c; });
add_action('manage_ir_artista_posts_custom_column', function ($col, $id) {
    if ($col !== 'ir_rot') return;
    static $rot = null; if ($rot === null) $rot = ir_art_rot();
    $k = array_search((int) $id, $rot['ids'], true);
    if ($k === false) { echo '<span style="color:#999">non in scaletta</span>'; return; }
    $n = count($rot['ids']); $tp = ir_art_rot_pos(current_time('Y-m-d'), $rot);
    $dd = (($k - $tp) % $n + $n) % $n;
    echo '<strong>n° ' . ($k + 1) . '</strong> · ' . ($dd === 0 ? '<b style="color:#ff2a8a">OGGI</b>' : esc_html((new DateTimeImmutable(current_time('Y-m-d'), wp_timezone()))->modify('+' . $dd . ' days')->format('d/m')));
}, 10, 2);
