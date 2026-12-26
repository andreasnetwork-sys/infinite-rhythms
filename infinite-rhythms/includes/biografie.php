<?php
if (!defined('ABSPATH')) exit;

/* =====================================================================
   4.24.38 — BIOGRAFIE DEGLI ARTISTI CLICCABILI
   - Sul sito il nome dell'artista nelle schede è un pulsante: si apre la finestra con foto e biografia.
   - Pannello: "🎤 Biografie degli artisti" crea le schede mancanti, cerca Wikipedia, fa scrivere la biografia
     all'IA (Gemini) e cerca le foto libere su Wikimedia Commons, per TUTTI gli artisti in una volta sola.
   Le schede sono i contenuti "Artisti" (ir_artista): biografia = testo, meta _ir_foto, _ir_gallery, _ir_wiki.
   ===================================================================== */

/** Mappa nome normalizzato (o alias) → id della scheda artista pubblicata con una biografia. */
function ir_bio_map() {
    static $m = null;
    if ($m !== null) return $m;
    // 4.26.149: la mappa si salva per 12 ore (prima a ogni pagina si rileggevano tutte le biografie dal database: pagine lente)
    $ck = 'ir_biomap_' . (int) get_option('ir_cache_ver', 1);
    $c = get_transient($ck);
    if (is_array($c)) return $m = $c;
    $m = [];
    foreach (get_posts(['post_type' => 'ir_artista', 'post_status' => 'publish', 'numberposts' => -1, 'orderby' => 'ID', 'order' => 'ASC']) as $p) {
        if (trim(wp_strip_all_tags($p->post_content)) === '') continue;
        $names = array_merge([$p->post_title], array_filter(array_map('trim', explode(',', (string) get_post_meta($p->ID, '_ir_alias', true)))));
        foreach ($names as $n) { $k = ir_art_norm($n); if ($k !== '' && !isset($m[$k])) $m[$k] = (int) $p->ID; }
    }
    set_transient($ck, $m, 12 * HOUR_IN_SECONDS);
    return $m;
}
function ir_bio_id($artist) {
    $m = ir_bio_map();
    $k = ir_art_norm(ir_art_main($artist));
    return $k !== '' && isset($m[$k]) ? $m[$k] : 0;
}

/** 4.26.238: Wikimedia ora dà le miniature anche da thumb.wikimedia.org (prima quelle foto venivano scartate). */
function ir_bio_wm($u) { return (bool) preg_match('~^https://(upload|thumb)\.wikimedia\.org/~', (string) $u); }

/** 4.26.241: Wikimedia blocca (errore 429) le foto originali caricate da altri siti e vuole le miniature di misura standard (330, 500, 960…).
 *  Qui l'indirizzo di una foto originale, o di una miniatura di misura non standard, diventa quello di una miniatura giusta. Le altre foto restano com'erano. */
function ir_wm_thumb($u, $w = 500, $host = 'thumb') {
    $u = (string) $u;
    if (!ir_bio_wm($u)) return $u;
    $p = preg_replace('~[?#].*$~', '', $u);
    if (preg_match('~^https://[a-z]+\.wikimedia\.org/wikipedia/([a-z-]+)/(?:thumb/)?([0-9a-f]/[0-9a-f]{2})/([^/]+\.(?:jpe?g|png|gif|webp))(?:/(\d+)px-[^/]+)?$~i', $p, $m)) {
        if (!empty($m[4]) && in_array((int) $m[4], [250, 330, 500, 960, 1280, 1920], true) && $w === 500) return $u;
        return 'https://' . $host . '.wikimedia.org/wikipedia/' . $m[1] . '/thumb/' . $m[2] . '/' . $m[3] . '/' . (int) $w . 'px-' . $m[3];
    }
    return $u;
}
/** 4.26.241: <img> di una foto con le riserve: se la prima non arriva prova la misura piccola e poi l'originale; se non arriva niente sparisce, senza icona rotta. */
function ir_wm_img($u, $alt = '') {
    $src = ir_wm_thumb($u);
    $fb = ir_bio_wm($u) ? array_values(array_diff(array_unique([ir_wm_thumb($u, 330, 'upload'), (string) $u]), [$src])) : [];
    return '<img src="' . esc_url($src) . '" alt="' . esc_attr($alt) . '" loading="lazy" decoding="async" referrerpolicy="no-referrer"'
        . ' data-fb="' . esc_attr(implode(' ', array_map('esc_url_raw', $fb))) . '"'
        . ' onerror="var f=(this.dataset.fb||\'\').split(\' \');if(f[0]){this.dataset.fb=f.slice(1).join(\' \');this.src=f[0]}else{this.onerror=null;(this.closest(\'.ir-bio-gal figure\')||this).style.setProperty(\'display\',\'none\',\'important\')}">';
}

/** 4.26.239: fino alla 4.26.238 il salvataggio rovinava le lettere accentate degli autori ("u00d8veru00e5s" invece di "Øverås"): qui si leggono giuste. */
function ir_bio_credit($s) {
    // u2… e u3… solo se non seguono una lettera: "Lulu2013" e "Hotsauce74" sono nomi veri
    return preg_replace_callback('/(?:u0(?:0[a-f]|[1-9a-f][0-9a-f])[0-9a-f]|(?<![A-Za-z])u[23][0-9a-f]{3})(?:u[0-3][0-9a-f]{3})*/', function ($m) {
        return html_entity_decode(preg_replace('/u([0-9a-f]{4})/', '&#x$1;', $m[0]), ENT_QUOTES, 'UTF-8');
    }, (string) $s);
}

/** Foto in più dell'artista (JSON salvato in _ir_gallery) come griglia con l'autore sotto ogni foto. */
function ir_bio_gal_html($id) {
    $g = json_decode((string) get_post_meta($id, '_ir_gallery', true), true);
    if (!is_array($g) || !$g) return '';
    $o = '';
    foreach (array_slice($g, 0, 6) as $x) {
        if (empty($x['src']) || !ir_bio_wm($x['src'])) continue;
        $o .= '<figure>' . ir_wm_img($x['src'])
            . (!empty($x['credit']) ? '<figcaption>' . esc_html(ir_bio_credit($x['credit'])) . '</figcaption>' : '') . '</figure>';
    }
    return $o !== '' ? '<div class="ir-bio-gal">' . $o . '</div>' : '';
}

/** Da dove viene il testo: Wikipedia con la sua licenza, oppure solo il nome del sito usato come fonte (biografie brevi). */
function ir_bio_src($url, $ai = false) {
    $host = preg_replace('/^www\./', '', strtolower((string) wp_parse_url($url, PHP_URL_HOST)));
    $a = function ($n) use ($url) { return ' <a href="' . esc_url($url) . '" target="_blank" rel="noopener">' . esc_html($n) . '</a>'; };
    if ($host === '' || preg_match('/(^|\.)wikipedia\.org$/', $host)) return ir_t('ad_src') . $a('Wikipedia') . ' · CC BY-SA 4.0' . ($ai ? ', testo rielaborato' : '');
    $names = ['discogs.com' => 'Discogs', 'nts.live' => 'NTS', 'ra.co' => 'Resident Advisor', 'mixmag.net' => 'Mixmag', 'iheart.com' => 'iHeart', 'mixcloud.com' => 'Mixcloud', 'tds.sigletv.net' => 'Tana delle Sigle', 'amsterdam-dance-event.nl' => 'Amsterdam Dance Event', 'officialcharts.com' => 'Official Charts'];
    return 'Fonte:' . $a($names[$host] ?? (substr($host, -13) === '.bandcamp.com' ? 'Bandcamp' : $host));
}
/** Dati della finestra (si carica quando si preme il nome: la pagina resta leggera). */
function ir_art_get() {
    $id = (int) ($_REQUEST['id'] ?? 0);
    $p = $id ? get_post($id) : null;
    if (!$p || $p->post_type !== 'ir_artista' || $p->post_status !== 'publish') wp_send_json_error();
    $name = get_the_title($p);
    $foto = get_post_meta($id, '_ir_foto', true);
    $cred = get_post_meta($id, '_ir_foto_credit', true);
    $cur = get_post_meta($id, '_ir_art_cur', true);
    $wiki = get_post_meta($id, '_ir_wiki', true);
    $fotoHtml = $foto ? ir_wm_img($foto, $name) : '<span class="ir-art-ph">' . esc_html(mb_substr($name, 0, 1)) . '</span>';
    $bio = trim(wpautop(wp_kses_post($p->post_content)));
    if ($cur !== '') $bio .= '<h3>' . ir_t('ad_cur') . '</h3>' . wpautop(wp_kses_post($cur));
    if ($wiki) $bio .= '<p class="ir-art-src">' . ir_bio_src($wiki, (bool) get_post_meta($id, '_ir_bio_ai', true)) . '</p>';
    $html = '<div class="ir-artmodal-head"><figure>' . $fotoHtml . ($cred ? '<figcaption>' . esc_html($cred) . '</figcaption>' : '') . '</figure>'
        . '<div><p class="ir-art-today">Biografia</p><h3 class="ir-art-name" id="irArtTitle">' . esc_html($name) . '</h3><div class="ir-bio-play"></div></div></div>'
        . ir_bio_gal_html($id) . '<div class="ir-artmodal-text">' . $bio . '</div>';
    wp_send_json_success(['name' => $name, 'html' => $html]);
}
add_action('wp_ajax_ir_art_get', 'ir_art_get');
add_action('wp_ajax_nopriv_ir_art_get', 'ir_art_get');
add_action('save_post_ir_artista', 'ir_flush_cache', 30);

/** Salva la galleria (solo foto di Wikimedia, con autore e licenza). */
function ir_bio_save_gallery($id, $json) {
    $g = json_decode($json, true); $out = [];
    if (is_array($g)) foreach (array_slice($g, 0, 6) as $x) {
        $src = (string) ($x['src'] ?? '');
        if (!ir_bio_wm($src)) continue;
        $out[] = ['src' => esc_url_raw($src), 'credit' => mb_substr(sanitize_text_field((string) ($x['credit'] ?? '')), 0, 220)];
    }
    update_post_meta($id, '_ir_gallery', wp_slash(wp_json_encode($out))); // anche vuota: così non si rifà la ricerca
}

/** Tutti gli artisti principali dei brani: norm => nome. */
function ir_bio_all_artists() {
    $o = [];
    foreach (array_keys(ir_genres()) as $g) foreach (ir_get_tracks($g) as $t) {
        $name = ir_art_main($t['a']); $k = ir_art_norm($name);
        if ($k !== '' && !isset($o[$k])) $o[$k] = $name;
    }
    return $o;
}

/** 4.26.238: i titoli dei brani di ogni artista (norm => [titoli]), per controllare che la voce di Wikipedia sia proprio la sua. */
function ir_bio_songs() {
    static $o = null; if ($o !== null) return $o;
    $o = [];
    foreach (array_keys(ir_genres()) as $g) foreach (ir_get_tracks($g) as $t) {
        $k = ir_art_norm(ir_art_main($t['a'])); if ($k === '' || count($o[$k] ?? []) >= 15) continue;
        $o[$k][] = html_entity_decode((string) $t['t'], ENT_QUOTES, 'UTF-8');
    }
    return $o;
}

/* ---------------- pannello ---------------- */
add_action('admin_menu', function () {
    add_submenu_page('infinite-rhythms', 'Biografie degli artisti', '🎤 Biografie degli artisti', 'edit_posts', 'ir-bio', 'ir_bio_page');
}, 13);

add_action('admin_enqueue_scripts', function ($hook) {
    if (strpos((string) $hook, 'ir-bio') === false) return;
    $s = ir_settings();
    wp_enqueue_script('ir-ai', IR_URL . 'assets/ir-ai.js', [], IR_VER, false);
    wp_add_inline_script('ir-ai', 'window.IRAI_CFG=' . wp_json_encode(['gkey' => (string) $s['gemini_key'], 'dtoken' => (string) $s['discogs_token'], 'duse' => !empty($s['ai_discogs'])]) . ';', 'before');
    wp_enqueue_script('ir-bio', IR_URL . 'assets/ir-bio.js', ['ir-ai'], IR_VER, true);
    wp_add_inline_script('ir-bio', 'window.IRBIO_CFG=' . wp_json_encode(['ajax' => admin_url('admin-ajax.php'), 'nonce' => wp_create_nonce('ir_art_bulk'), 'hasKey' => $s['gemini_key'] !== '' ? 1 : 0]) . ';', 'before');
});

/** Crea le schede mancanti (bozza) e dà l'elenco di quelle da lavorare. */
add_action('wp_ajax_ir_bio_plan', function () {
    check_ajax_referer('ir_art_bulk');
    if (!current_user_can('edit_posts')) wp_send_json_error();
    $all = !empty($_POST['all']);
    $have = [];
    $posts = get_posts(['post_type' => 'ir_artista', 'post_status' => ['publish', 'draft', 'pending'], 'numberposts' => -1]);
    foreach ($posts as $p) {
        $have[ir_art_norm($p->post_title)] = 1;
        foreach (array_filter(array_map('trim', explode(',', (string) get_post_meta($p->ID, '_ir_alias', true)))) as $al) $have[ir_art_norm($al)] = 1;
    }
    $made = 0;
    foreach (ir_bio_all_artists() as $k => $name) {
        if (isset($have[$k])) continue;
        if (wp_insert_post(['post_type' => 'ir_artista', 'post_status' => 'draft', 'post_title' => $name, 'post_content' => ''])) $made++;
    }
    $list = []; $songs = ir_bio_songs();
    foreach (get_posts(['post_type' => 'ir_artista', 'post_status' => ['publish', 'draft', 'pending'], 'numberposts' => -1, 'orderby' => 'title', 'order' => 'ASC']) as $p) {
        $has = trim(wp_strip_all_tags($p->post_content)) !== '';
        $ai = (bool) get_post_meta($p->ID, '_ir_bio_ai', true);
        $needBio = !$has || ($all && !$ai);
        $needGal = get_post_meta($p->ID, '_ir_gallery', true) === '';
        if (!$needBio && !$needGal) continue;
        $list[] = ['id' => $p->ID, 'name' => $p->post_title, 'songs' => $songs[ir_art_norm($p->post_title)] ?? [], 'wiki' => (string) get_post_meta($p->ID, '_ir_wiki', true), 'needBio' => $needBio ? 1 : 0, 'needGal' => $needGal ? 1 : 0, 'has' => $has ? 1 : 0];
    }
    wp_send_json_success(['made' => $made, 'list' => $list]);
});
add_action('wp_ajax_ir_bio_done', function () {
    check_ajax_referer('ir_art_bulk');
    if (!current_user_can('edit_posts')) wp_send_json_error();
    ir_flush_cache();
    wp_send_json_success();
});

function ir_bio_page() {
    $names = ir_bio_all_artists();
    $posts = get_posts(['post_type' => 'ir_artista', 'post_status' => ['publish', 'draft', 'pending'], 'numberposts' => -1]);
    $bio = $pub = $foto = $gal = 0;
    $have = [];
    foreach ($posts as $p) {
        $have[ir_art_norm($p->post_title)] = 1;
        if (trim(wp_strip_all_tags($p->post_content)) !== '') { $bio++; if ($p->post_status === 'publish') $pub++; }
        if (get_post_meta($p->ID, '_ir_foto', true)) $foto++;
        $g = json_decode((string) get_post_meta($p->ID, '_ir_gallery', true), true); if (is_array($g) && $g) $gal++;
    }
    $miss = 0; foreach ($names as $k => $n) if (!isset($have[$k])) $miss++;
    $s = ir_settings();
    ir_art_wiki_js();
    ?>
    <div class="wrap" id="irBio">
      <h1>🎤 Biografie degli artisti</h1>
      <p style="max-width:46rem">Un solo pulsante per fare tutte le biografie: <strong>crea le schede mancanti</strong> dagli artisti dei brani, cerca ognuno su <strong>Wikipedia</strong>, fa scrivere la biografia all’<strong>IA</strong> e cerca le <strong>foto libere</strong> su Wikimedia Commons. Sul sito il nome dell’artista nelle schede dei brani diventa un pulsante che apre biografia e foto. Non devi aprire le canzoni una per una.</p>
      <div class="card" style="max-width:46rem;padding:14px 18px">
        <p style="margin:0 0 6px"><strong>Situazione adesso</strong></p>
        <ul style="margin:0 0 0 18px;list-style:disc">
          <li><?php echo (int) count($names); ?> artisti nei brani · <?php echo (int) $miss; ?> senza scheda</li>
          <li><?php echo (int) $bio; ?> schede con biografia (<?php echo (int) $pub; ?> pubblicate)</li>
          <li><?php echo (int) $foto; ?> con foto · <?php echo (int) $gal; ?> con foto in più</li>
        </ul>
      </div>
      <p style="max-width:46rem"><label><input type="checkbox" id="irBioPub" checked> Pubblica subito le biografie (se la togli restano in bozza e le pubblichi tu dalla scheda)</label><br>
      <label><input type="checkbox" id="irBioAll"> Riscrivi con l’IA anche le biografie già presenti (il testo di prima resta salvato nella scheda)</label></p>
      <?php if ($s['gemini_key'] === '') : ?><p style="max-width:46rem;color:#b32d2e"><strong>Manca la chiave Gemini</strong> (Impostazioni → Tutto il sito): senza, le biografie saranno il testo di Wikipedia così com’è, senza riscrittura.</p><?php endif; ?>
      <p><button type="button" class="button button-primary button-hero" id="irBioGo">▶ Crea e compila tutte le biografie</button>
      <button type="button" class="button" id="irBioStop" disabled>⏸ Ferma</button></p>
      <div style="max-width:46rem;height:12px;background:#dcdcde;border-radius:6px;overflow:hidden"><div id="irBioBar" style="height:100%;width:0;background:#10b981"></div></div>
      <p id="irBioMsg" style="max-width:46rem;font-weight:600"></p>
      <p class="description" style="max-width:46rem">Tieni lo schermo acceso e questa pagina aperta (meglio Wi-Fi e Chrome). Ogni scheda viene salvata appena è pronta: se ti fermi o la connessione cade, riparti e continua dagli artisti che mancano. L’IA gratuita di Gemini ha un limite al minuto: se lo raggiunge, il lavoro aspetta da solo. Ci vogliono circa 10–20 secondi ad artista.</p>
      <div id="irBioLog" style="max-width:46rem"></div>
    </div>
    <?php
}
