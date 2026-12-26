<?php
if (!defined('ABSPATH')) exit;

/* =====================================================================
   Aggiornamento 2.3: House, Pop, Rock e Italiana diventano "raccolte"
   con tre cassette per decennio ('80, '90, 2000), come Dance.
   Viene eseguito una sola volta, in automatico.
   - crea le pagine WordPress dei decenni (es. /house-80/) con lo shortcode
   - sposta ogni brano nella cassetta giusta in base all'anno
     (prima del 1990 → '80, 1990-1999 → '90, dal 2000 → 2000, senza anno → '80)
   ===================================================================== */
add_action('init', 'ir_migrate_decadi', 30);
function ir_migrate_decadi() {
    if (get_option('ir_decadi_done')) return;
    update_option('ir_decadi_done', 1, true); // subito, per non farlo mai due volte

    $targets = ['house', 'pop', 'rock', 'italiana'];
    $list = array_values(ir_pages());
    $have = [];
    foreach ($list as $p) $have[$p['key']] = true;

    // 1) pagine del plugin
    $out = [];
    $done = [];
    foreach ($list as $p) {
        $isT = in_array($p['key'], $targets, true) && $p['parent'] === '';
        if ($isT && $p['tipo'] === 'genere') {
            $p['tipo'] = 'raccolta';
            if ($p['eyebrow'] === '' || $p['eyebrow'] === '100 Tracks · One Soul') $p['eyebrow'] = 'The ' . $p['nome'] . ' Timeline · 1980 – 2010';
        }
        $out[] = $p;
        if ($isT && $p['tipo'] === 'raccolta') {
            $done[] = $p['key'];
            foreach (ir_decade_children($p) as $c) if (empty($have[$c['key']])) { $out[] = $c; $have[$c['key']] = true; }
        }
    }
    if (!$done) return;

    // 2) pagine WordPress per i decenni (stesso modello di pagina di "Dance '80", se c'è)
    $tpl = '';
    $ref = ir_page('dance-80');
    if ($ref && $ref['url']) { $rid = url_to_postid($ref['url']); if ($rid) $tpl = (string) get_post_meta($rid, '_wp_page_template', true); }
    foreach ($out as &$p) {
        if (!in_array($p['parent'], $done, true)) continue;
        $wp = get_page_by_path($p['key']);
        if (!$wp) {
            $id = wp_insert_post([
                'post_type' => 'page', 'post_status' => 'publish', 'post_title' => $p['nome'], 'post_name' => $p['key'],
                'post_content' => '<!-- wp:shortcode -->[infinite_rhythms pagina="' . $p['key'] . '"]<!-- /wp:shortcode -->',
            ]);
            if ($id && !is_wp_error($id)) { if ($tpl && $tpl !== 'default') update_post_meta($id, '_wp_page_template', $tpl); $wp = get_post($id); }
        }
        if ($wp) $p['url'] = get_permalink($wp);
    }
    unset($p);
    update_option('ir_pages', $out);
    $GLOBALS['ir_pages_dirty'] = true;

    // 3) brani: ognuno nella cassetta del suo decennio, numerati di nuovo
    global $wpdb;
    foreach ($done as $g) {
        $ids = get_posts(['post_type' => 'ir_brano', 'post_status' => 'any', 'numberposts' => -1, 'fields' => 'ids',
            'orderby' => ['menu_order' => 'ASC', 'date' => 'ASC'], 'meta_key' => '_ir_genere', 'meta_value' => $g]);
        $n = ['80' => 0, '90' => 0, '2000' => 0];
        foreach ($ids as $id) {
            $y = (int) get_post_meta($id, '_ir_anno', true);
            $d = $y >= 2000 ? '2000' : ($y >= 1990 ? '90' : '80');
            update_post_meta($id, '_ir_genere', $g . '-' . $d);
            $wpdb->update($wpdb->posts, ['menu_order' => ++$n[$d]], ['ID' => $id]);
        }
    }
    ir_flush_cache();
    update_option('ir_decadi_report', $done, false);
}

/* Avviso nel pannello, una volta sola */
add_action('admin_notices', function () {
    $r = get_option('ir_decadi_report');
    if (!$r || !current_user_can('manage_options')) return;
    delete_option('ir_decadi_report');
    $names = [];
    foreach ($r as $k) { $p = ir_page($k); $names[] = $p ? $p['nome'] : $k; }
    echo '<div class="notice notice-success is-dismissible"><p><strong>Infinite Rhythms:</strong> ' . esc_html(implode(', ', $names))
        . ' ora hanno tre cassette (\'80, \'90, 2000) come Dance. Ho creato le pagine dei decenni e spostato i brani in base all\'anno. Le trovi in <a href="' . esc_url(admin_url('admin.php?page=ir-impostazioni#pagine')) . '">Pagine e menu</a>.</p></div>';
});

/* =====================================================================
   Aggiornamento 2.6: pagina "Privacy e cookie policy" creata in automatico
   ===================================================================== */
add_action('init', function () {
    if (get_option('ir_privacy_done')) return;
    update_option('ir_privacy_done', 1, true);
    $wp = get_page_by_path('privacy-cookie-policy');
    if (!$wp) {
        $tpl = '';
        $ref = ir_page('dance-80');
        if ($ref && $ref['url']) { $rid = url_to_postid($ref['url']); if ($rid) $tpl = (string) get_post_meta($rid, '_wp_page_template', true); }
        $id = wp_insert_post(['post_type' => 'page', 'post_status' => 'publish', 'post_title' => 'Privacy e cookie policy', 'post_name' => 'privacy-cookie-policy',
            'post_content' => '<!-- wp:shortcode -->[infinite_rhythms_privacy]<!-- /wp:shortcode -->']);
        if (!$id || is_wp_error($id)) return;
        if ($tpl && $tpl !== 'default') update_post_meta($id, '_wp_page_template', $tpl);
        $wp = get_post($id);
    }
    update_option('wp_page_for_privacy_policy', $wp->ID);
    $s = get_option('ir_settings', []); $s = is_array($s) ? $s : [];
    $s['privacy_url'] = get_permalink($wp);
    if (!isset($s['privacy_on'])) $s['privacy_on'] = 1;
    update_option('ir_settings', $s);
    update_option('ir_privacy_time', time(), false);
    update_option('ir_privacy_report', 1, false);
    $GLOBALS['ir_pages_dirty'] = true;
}, 31);

add_action('admin_notices', function () {
    if (!current_user_can('manage_options')) return;
    $s = ir_settings();
    if (get_option('ir_privacy_report')) {
        delete_option('ir_privacy_report');
        echo '<div class="notice notice-success is-dismissible"><p><strong>Infinite Rhythms:</strong> ho creato la pagina <a href="' . esc_url($s['privacy_url']) . '" target="_blank">Privacy e cookie policy</a> e attivato il banner per YouTube.</p></div>';
    }
    if ($s['email'] === '') echo '<div class="notice notice-warning"><p><strong>Infinite Rhythms:</strong> manca l’email da mostrare nell’informativa privacy. <a href="' . esc_url(admin_url('admin.php?page=ir-impostazioni#privacy')) . '">Inseriscila qui</a>.</p></div>';
});

/* =====================================================================
   Aggiornamento 2.8: pagina "Piccolo dizionario del passato" e nuova frase della Home
   ===================================================================== */
add_action('init', function () {
    if (get_option('ir_diz_done')) return;
    update_option('ir_diz_done', 1, true);
    $wp = get_page_by_path('dizionario-del-passato');
    if (!$wp) {
        $tpl = '';
        $ref = ir_page('dance-80');
        if ($ref && $ref['url']) { $rid = url_to_postid($ref['url']); if ($rid) $tpl = (string) get_post_meta($rid, '_wp_page_template', true); }
        $id = wp_insert_post(['post_type' => 'page', 'post_status' => 'publish', 'post_title' => 'Piccolo dizionario del passato', 'post_name' => 'dizionario-del-passato',
            'post_content' => '<!-- wp:shortcode -->[infinite_rhythms_dizionario]<!-- /wp:shortcode -->']);
        if ($id && !is_wp_error($id)) { if ($tpl && $tpl !== 'default') update_post_meta($id, '_wp_page_template', $tpl); $wp = get_post($id); }
    }
    $s = get_option('ir_settings', []); $s = is_array($s) ? $s : [];
    if ($wp) $s['diz_url'] = get_permalink($wp);
    if (!isset($s['diz_menu'])) $s['diz_menu'] = 1;
    update_option('ir_settings', $s);
    // nuova frase sotto il titolo della Home, solo se avevi ancora quella originale
    $pages = get_option('ir_pages');
    if (is_array($pages)) {
        foreach ($pages as &$p) if (($p['tipo'] ?? '') === 'home' && (($p['lede'] ?? '') === '' || strpos($p['lede'], 'Le mie cassette: cento brani per ogni genere') === 0))
            $p['lede'] = 'Le canzoni che ci hanno fatto battere il cuore, raccontate a chi non c’era. Cassette, radio accese e ritornelli cantati a squarciagola: la musica della mia generazione e le storie dietro ogni brano.';
        unset($p);
        update_option('ir_pages', $pages);
    }
    $GLOBALS['ir_pages_dirty'] = true;
}, 32);

/* =====================================================================
   Aggiornamento 4.4: Rock, Pop e Italiana con 4 cassette ('70, '80, '90, 2000),
   Amarcord dal 1950. Una sola volta, in automatico.
   ===================================================================== */
add_action('init', function () {
    if (get_option('ir_dec70_done')) return;
    update_option('ir_dec70_done', 1, true);
    $set = get_option('ir_settings', []); $set = is_array($set) ? $set : [];
    if (!isset($set['anni_da']) || (int) $set['anni_da'] === 1980) { $set['anni_da'] = 1950; update_option('ir_settings', $set); }
    $list = array_values(ir_pages());
    $keys = array_column($list, 'key');
    $hubs = [];
    foreach (['rock', 'pop', 'italiana'] as $h) if (in_array($h, $keys, true) && !in_array($h . '-70', $keys, true)) { $p = ir_page($h); if ($p && $p['tipo'] === 'raccolta') $hubs[$h] = $p; }
    if (!$hubs) return;
    $tpl = '';
    $ref = ir_page('dance-80');
    if ($ref && $ref['url']) { $rid = url_to_postid($ref['url']); if ($rid) $tpl = (string) get_post_meta($rid, '_wp_page_template', true); }
    $out = [];
    foreach ($list as $p) {
        // la nuova cassetta '70 va subito prima della '80
        foreach ($hubs as $h => $hub) if ($p['key'] === $h . '-80') {
            foreach (ir_decade_children($hub) as $c) if ($c['key'] === $h . '-70') {
                $wp = get_page_by_path($c['key']);
                if (!$wp) {
                    $id = wp_insert_post(['post_type' => 'page', 'post_status' => 'publish', 'post_title' => $c['nome'], 'post_name' => $c['key'], 'post_content' => '<!-- wp:shortcode -->[infinite_rhythms pagina="' . $c['key'] . '"]<!-- /wp:shortcode -->']);
                    if ($id && !is_wp_error($id)) { if ($tpl && $tpl !== 'default') update_post_meta($id, '_wp_page_template', $tpl); $wp = get_post($id); }
                }
                if ($wp) $c['url'] = get_permalink($wp);
                $out[] = $c;
            }
        }
        $out[] = $p;
    }
    update_option('ir_pages', $out);
    $GLOBALS['ir_pages_dirty'] = true;
    // i brani di quelle raccolte usciti prima del 1980 passano nella cassetta '70
    global $wpdb;
    foreach (array_keys($hubs) as $h) {
        $ids = get_posts(['post_type' => 'ir_brano', 'post_status' => 'any', 'numberposts' => -1, 'fields' => 'ids', 'meta_key' => '_ir_genere', 'meta_value' => $h . '-80', 'orderby' => 'menu_order', 'order' => 'ASC']);
        $n70 = 0; $n80 = 0;
        foreach ($ids as $id) {
            $y = (int) get_post_meta($id, '_ir_anno', true);
            if ($y && $y < 1980) { update_post_meta($id, '_ir_genere', $h . '-70'); $wpdb->update($wpdb->posts, ['menu_order' => ++$n70], ['ID' => $id]); }
            else $wpdb->update($wpdb->posts, ['menu_order' => ++$n80], ['ID' => $id]);
        }
    }
    ir_flush_cache();
}, 35);

/* =====================================================================
   Aggiornamento 4.5: pagina "Electronic" (Dance + House) e pagina "Chi sono"
   ===================================================================== */
function ir_make_wp_page($slug, $title, $shortcode) {
    $wp = get_page_by_path($slug);
    if ($wp) return $wp;
    $tpl = '';
    $ref = ir_page('dance-80');
    if ($ref && $ref['url']) { $rid = url_to_postid($ref['url']); if ($rid) $tpl = (string) get_post_meta($rid, '_wp_page_template', true); }
    $id = wp_insert_post(['post_type' => 'page', 'post_status' => 'publish', 'post_title' => $title, 'post_name' => $slug, 'post_content' => '<!-- wp:shortcode -->' . $shortcode . '<!-- /wp:shortcode -->']);
    if (!$id || is_wp_error($id)) return null;
    if ($tpl && $tpl !== 'default') update_post_meta($id, '_wp_page_template', $tpl);
    return get_post($id);
}
add_action('init', function () {
    if (get_option('ir_v45_done')) return;
    update_option('ir_v45_done', 1, true);
    // Chi sono
    $set = get_option('ir_settings', []); $set = is_array($set) ? $set : [];
    if (empty($set['cs_url'])) { $wp = ir_make_wp_page('chi-sono', 'Chi sono', '[infinite_rhythms_chisono]'); if ($wp) $set['cs_url'] = get_permalink($wp); }
    if (!isset($set['cs_menu'])) $set['cs_menu'] = 1;
    update_option('ir_settings', $set);
    // Electronic
    $list = array_values(ir_pages());
    $keys = array_column($list, 'key');
    if (in_array('electronic', $keys, true)) return;
    $el = ir_electronic_page();
    $house = ir_page('house'); if ($house && $house['bg']) $el['bg'] = $house['bg'];
    $wp = ir_make_wp_page('electronic', 'Electronic', '[infinite_rhythms pagina="electronic"]');
    if ($wp) $el['url'] = get_permalink($wp);
    $out = []; $done = false;
    foreach ($list as $p) {
        if (in_array($p['key'], ['house', 'dance'], true) && $p['parent'] === '') {
            if (!$done) { $out[] = $el; $done = true; }
            $p['parent'] = 'electronic'; $p['menu'] = 0; $p['home'] = 0;
        }
        $out[] = $p;
    }
    if (!$done) $out[] = $el;
    update_option('ir_pages', $out);
    $GLOBALS['ir_pages_dirty'] = true;
    ir_flush_cache();
}, 36);

/* =====================================================================
   Aggiornamento 4.6: cassetta "Live Party" in House, Home senza "Chi c'è dietro"
   ===================================================================== */
add_action('init', function () {
    if (get_option('ir_v46_done')) return;
    update_option('ir_v46_done', 1, true);
    // Home: tolta la sezione "Chi c'è dietro" (resta la pagina Chi sono nel menu)
    $rows = [];
    foreach (ir_home_sections() as $k => $on) $rows[] = ['k' => $k, 'on' => $k === 'ricordo' ? 0 : ($on ? 1 : 0)];
    update_option('ir_home', $rows); update_option('ir_home_ver', 2, false);
    // House: quarta cassetta "Live Party" (i brani li aggiungi tu scegliendo il genere "Live Party")
    $list = array_values(ir_pages());
    if (!in_array('house-live', array_column($list, 'key'), true) && ($house = ir_page('house'))) {
        $live = array_merge(ir_page_fields(), ['key' => 'house-live', 'tipo' => 'genere', 'parent' => 'house', 'nome' => 'House Live Party', 'cassetta' => 'Live Party', 'lato' => 'Live Party',
            'a' => 'Live', 'b' => 'Party', 'eyebrow' => 'House · Live Party', 'color' => '#ff2a8a', 'ink' => $house['ink'], 'num' => '90', 'bg' => $house['bg'],
            'desc' => 'Le serate, i club, i live: la house da ballare insieme.', 'menu' => 0, 'home' => 0]);
        $wp = ir_make_wp_page('house-live-party', 'House Live Party', '[infinite_rhythms pagina="house-live"]');
        $live['url'] = $wp ? get_permalink($wp) : home_url('/house-live-party/');
        $pos = null;
        foreach ($list as $i => $p) if ($p['key'] === 'house' || $p['parent'] === 'house') $pos = $i;
        array_splice($list, $pos === null ? count($list) : $pos + 1, 0, [$live]);
        update_option('ir_pages', $list);
        $GLOBALS['ir_pages_dirty'] = true;
    }
    ir_flush_cache();
}, 37);

/* Aggiornamento 4.7: Rock '70 diventa "Rock All Time" (anni '60 e '70) */
add_action('init', function () {
    if (get_option('ir_v47_done')) return;
    update_option('ir_v47_done', 1, true);
    $list = array_values(ir_pages()); $ch = false;
    foreach ($list as &$p) if ($p['key'] === 'rock-70') { $p = array_merge($p, ir_rock_alltime()); $ch = true; }
    unset($p);
    if ($ch) { update_option('ir_pages', $list); $GLOBALS['ir_pages_dirty'] = true; ir_flush_cache(); }
}, 38);

/* Aggiornamento 4.8: Home più snella (via "Le scelte di Andrea" e "I più amati"; si riaccendono da Home) */
add_action('init', function () {
    if (get_option('ir_v48_done')) return;
    update_option('ir_v48_done', 1, true);
    $rows = [];
    foreach (ir_home_sections() as $k => $on) $rows[] = ['k' => $k, 'on' => in_array($k, ['picks', 'loved', 'ricordo'], true) ? 0 : ($on ? 1 : 0)];
    update_option('ir_home', $rows); update_option('ir_home_ver', 2, false);
    ir_flush_cache();
}, 39);

/* =====================================================================
   Trasloco: se il sito cambia indirizzo (nuovo dominio, https, altra cartella)
   i link salvati nelle impostazioni del plugin vengono aggiornati da soli.
   ===================================================================== */
function ir_replace_deep($v, $from, $to) {
    if (is_string($v)) return str_replace($from, $to, $v);
    if (is_array($v)) { foreach ($v as $k => $x) $v[$k] = ir_replace_deep($x, $from, $to); }
    return $v;
}
add_action('init', function () {
    $base = untrailingslashit(home_url());
    $old = (string) get_option('ir_site_base', '');
    if ($old === $base) return;
    update_option('ir_site_base', $base, true);
    if ($old === '') return; // prima volta: si ricorda solo l'indirizzo attuale
    $from = [$old, str_replace(['http:', 'https:'], ['https:', 'http:'], $old)];
    foreach (['ir_pages', 'ir_settings', 'ir_texts', 'ir_home'] as $opt) {
        $v = get_option($opt, null);
        if ($v === null || $v === false) continue;
        $n = ir_replace_deep($v, $from, $base);
        if ($n !== $v) update_option($opt, $n);
    }
    $GLOBALS['ir_pages_dirty'] = true;
    ir_flush_cache();
}, 5);

/* Aggiornamento 4.9: scritte dei link alle storie di House e Dance */
add_action('init', function () {
    if (get_option('ir_v49_done')) return;
    update_option('ir_v49_done', 1, true);
    $list = array_values(ir_pages()); $ch = false;
    foreach ($list as &$p) {
        if (($p['st_lbl'] ?? '') !== '') continue;
        if ($p['key'] === 'house') { $p['st_lbl'] = 'Storia dell’House music'; $ch = true; }
        if ($p['key'] === 'dance') { $p['st_lbl'] = 'Storia della Dance'; $ch = true; }
    }
    unset($p);
    if ($ch) { update_option('ir_pages', $list); $GLOBALS['ir_pages_dirty'] = true; ir_flush_cache(); }
}, 40);

/* Aggiornamento 4.10: il vecchio calendario diventa la scaletta dell'artista del giorno */
add_action('init', function () {
    if (get_option('ir_v410_done')) return;
    update_option('ir_v410_done', 1, true);
    if (get_option('ir_art_rot')) return;
    $cal = get_option('ir_art_cal', []);
    if (!is_array($cal) || !$cal) return;
    ksort($cal); $ids = [];
    foreach ($cal as $d => $id) { $id = (int) $id; if ($id && !in_array($id, $ids, true)) $ids[] = $id; }
    if ($ids) update_option('ir_art_rot', ['ids' => $ids, 'start' => current_time('Y-m-d')], false);
}, 41);

/* Aggiornamento 4.12: link YouTube ai numeri uno del 2000 (solo alle righe che non ce l'hanno) */
add_action('init', function () {
    if (get_option('ir_v412_done')) return;
    update_option('ir_v412_done', 1, true);
    $s = get_option('ir_settings', []); if (!is_array($s) || empty($s['anni_info'][2000]['hp'])) return;
    $links = [
        'move your body' => 'https://www.youtube.com/watch?v=akxmB8YAMpE',
        'where i m headed' => 'https://www.youtube.com/watch?v=gvMPA7v4fzg',
        'io ci saro' => 'https://www.youtube.com/watch?v=NYF2t07NTuI',
        'it s my life' => 'https://www.youtube.com/watch?v=8uYXvEN6nIY',
        'oops i did it again' => 'https://www.youtube.com/watch?v=CduA0TULnow',
        'vamos a bailar' => 'https://www.youtube.com/watch?v=Wzr0Tb81XtE',
        'freestyler' => 'https://www.youtube.com/watch?v=ymNFyxvIdaM',
        'she bangs' => 'https://www.youtube.com/watch?v=5ihtX86JzmA',
        'beautiful day' => 'https://www.youtube.com/watch?v=co6WMzDOh1o',
        'shape of my heart' => 'https://www.youtube.com/watch?v=OT5msu-dap8',
        'goodnight moon' => 'https://www.youtube.com/watch?v=waAam2n0kB0',
    ];
    $out = [];
    foreach (preg_split('~\r?\n~', (string) $s['anni_info'][2000]['hp']) as $line) {
        if (trim($line) !== '' && !preg_match('~youtu\.?be~i', $line)) {
            $n = trim(preg_replace('~[^a-z0-9]+~', ' ', strtolower(remove_accents($line))));
            foreach ($links as $k => $u) if (strpos($n, $k) !== false) {
                $parts = array_map('trim', explode('|', $line));
                $line = $parts[0] . ' | ' . ($parts[1] ?? '') . ' | ' . $u;
                break;
            }
        }
        $out[] = $line;
    }
    $s['anni_info'][2000]['hp'] = implode("\n", $out);
    update_option('ir_settings', $s);
    delete_transient('ir_like_ids');
}, 42);

/* Aggiornamento 4.16: prepara le icone della web app dalla tua immagine (se l'avevi già scelta) */
add_action('admin_init', function () {
    if (get_option('ir_v416_done')) return;
    update_option('ir_v416_done', 1, true);
    $s = ir_settings();
    if (!empty($s['app_icon']) && function_exists('ir_app_make_icons')) ir_app_make_icons($s['app_icon']);
});

/* =====================================================================
   Aggiornamento 4.22: il genere è la pagina, il decennio è un filtro.
   - Pop, Rock, Italiana, Dance e House diventano pagine con i brani e i tasti-cassetta dei decenni
   - i brani delle vecchie cassette (es. dance-80) passano nel loro genere (dance); il decennio lo dà l'anno
   - Electronic sparisce: Dance e House vanno direttamente nel menu e nella Home
   - i vecchi indirizzi (/dance-80/, /electronic/) portano da soli a quelli nuovi
   - copia delle pagine di prima in ir_pages_backup_421 (per tornare indietro, se servisse)
   ===================================================================== */
add_action('init', 'ir_migrate_v422', 45);
function ir_migrate_v422() {
    if (get_option('ir_v422_done')) return;
    update_option('ir_v422_done', 1, true);
    $list = array_values(ir_pages());
    $by = [];
    foreach ($list as $p) $by[$p['key']] = $p;
    // raccolte con le cassette dei decenni
    $hubs = [];
    foreach ($list as $p) {
        if ($p['tipo'] !== 'genere' || $p['parent'] === '' || !isset($by[$p['parent']]) || $by[$p['parent']]['tipo'] !== 'raccolta') continue;
        if (preg_match('/^(.+)-(70|80|90|2000)$/', $p['key'], $m) && $m[1] === $p['parent']) $hubs[$p['parent']][$m[2]] = $p['key'];
    }
    if (!$hubs) return;
    update_option('ir_pages_backup_421', $list, false);
    $legacy = ir_legacy_pages();
    $keepF = array_flip(['nome', 'cassetta', 'lato', 'a', 'b', 'eyebrow', 'lede', 'color', 'ink', 'bg', 'spotify', 'desc', 'num']);
    $conv = [];
    foreach ($hubs as $hk => $kids) {
        $p = $by[$hk];
        ksort($kids, SORT_NUMERIC);
        $dd = [];
        foreach ($kids as $d => $ck) {
            $dd[(string) $d] = array_intersect_key($by[$ck], $keepF);
            $legacy[$ck] = ['to' => $hk, 'dec' => (string) $d];
            if ($p['spotify'] === '' && !empty($by[$ck]['spotify'])) $p['spotify'] = $by[$ck]['spotify'];
        }
        $p['tipo'] = 'genere';
        $p['decenni'] = implode(',', array_map('strval', array_keys($kids)));
        $p['dec_data'] = $dd;
        if ($p['parent'] !== '') { $p['parent'] = ''; $p['menu'] = 1; $p['home'] = 1; }
        $conv[$hk] = $p;
    }
    // raccolte rimaste vuote (Electronic): spariscono, e al loro posto vanno Dance e House
    $empty = [];
    foreach ($list as $p) {
        if ($p['tipo'] !== 'raccolta' || isset($conv[$p['key']])) continue;
        $left = false;
        foreach ($list as $q) if ($q['parent'] === $p['key'] && !isset($conv[$q['key']]) && !isset($legacy[$q['key']])) $left = true;
        if (!$left) { $empty[$p['key']] = 1; $legacy[$p['key']] = ['to' => 'home']; }
    }
    $out = []; $placed = [];
    foreach ($list as $p) {
        $k = $p['key'];
        if (isset($empty[$k])) {
            foreach ($list as $q) if ($q['parent'] === $k && isset($conv[$q['key']]) && !isset($placed[$q['key']])) { $out[] = $conv[$q['key']]; $placed[$q['key']] = 1; }
            continue;
        }
        if (isset($conv[$k])) { if (!isset($placed[$k])) { $out[] = $conv[$k]; $placed[$k] = 1; } continue; }
        if (isset($legacy[$k]) && ($legacy[$k]['to'] ?? '') !== 'home') continue; // vecchia cassetta di un decennio
        $out[] = $p;
    }
    // ordine come nell'anteprima approvata: Pop, Rock, Italiana, Dance, House, Cartoni (le pagine collegate subito dopo il loro genere)
    $want = ['pop', 'rock', 'italiana', 'dance', 'house', 'cartoni'];
    $rank = function ($p) use ($want, $out) {
        if ($p['tipo'] === 'home') return [-1, 0];
        $k = $p['parent'] !== '' ? $p['parent'] : $p['key'];
        $i = array_search($k, $want, true);
        return [$i === false ? 100 + (int) array_search($k, array_column($out, 'key'), true) : $i, $p['parent'] !== '' ? 1 : 0];
    };
    $pos = array_flip(array_column($out, 'key'));
    usort($out, function ($a, $b) use ($rank, $pos) { $ra = $rank($a); $rb = $rank($b); return ($ra[0] - $rb[0]) ?: (($ra[1] - $rb[1]) ?: ($pos[$a['key']] - $pos[$b['key']])); });
    update_option('ir_legacy_pages', $legacy, false);
    update_option('ir_pages', $out);
    $GLOBALS['ir_pages_dirty'] = true;
    // brani: dalla cassetta del decennio al genere
    global $wpdb;
    foreach ($legacy as $old => $x) {
        if (empty($x['dec'])) continue;
        $wpdb->update($wpdb->postmeta, ['meta_value' => $x['to']], ['meta_key' => '_ir_genere', 'meta_value' => $old]);
    }
    wp_cache_flush();
    // in ordine di anno dentro ogni genere, e da ora in poi in automatico
    if (get_option('ir_auto_riordino', null) === null) update_option('ir_auto_riordino', 1, false);
    if (function_exists('ir_ro_renumber')) foreach (array_keys($conv) as $hk) ir_ro_renumber($hk);
    foreach (['ir_last_genere'] as $um) {
        foreach ($legacy as $old => $x) if (!empty($x['dec'])) $wpdb->update($wpdb->usermeta, ['meta_value' => $x['to']], ['meta_key' => $um, 'meta_value' => $old]);
    }
    ir_flush_cache();
}

/* vecchi indirizzi: /dance-80/ → /dance/?dec=80, /electronic/ → Home (301: anche Google si aggiorna) */
add_action('template_redirect', function () {
    if (is_admin() || !is_singular()) return;
    $p = get_queried_object();
    if (!($p instanceof WP_Post) || !preg_match('~\[infinite_rhythms\s+(?:pagina|genere)\s*=\s*["\']?([a-z0-9_-]+)~i', (string) $p->post_content, $m)) return;
    if (ir_page($m[1])) return;
    $to = ir_legacy_url($m[1]);
    if ($to !== '') { wp_safe_redirect($to, 301); exit; }
}, 1);

/* Aggiornamento 4.24.5: Cartoni divisi per decennio ('60, '70, '80). I brani vanno nella cassetta giusta in base all'anno. */
add_action('init', function () {
    if (get_option('ir_v4245_done')) return;
    update_option('ir_v4245_done', 1, true);
    $list = array_values(ir_pages()); $ch = false;
    foreach ($list as &$p) {
        if ($p['key'] !== 'cartoni' || ($p['tipo'] ?? '') !== 'genere') continue;
        $cur = preg_replace('/\s+/', '', (string) ($p['decenni'] ?? ''));
        if ($cur === '' || $cur === '70,80,90') { $p['decenni'] = '60,70,80'; $ch = true; } // se li hai scelti tu in modo diverso, restano i tuoi
    }
    unset($p);
    if (!$ch) return;
    update_option('ir_pages', $list);
    $GLOBALS['ir_pages_dirty'] = true;
    ir_flush_cache();
    if (function_exists('ir_ro_renumber') && function_exists('ir_ro_auto') && ir_ro_auto()) ir_ro_renumber('cartoni'); // in ordine di anno, i brani nuovi restano in fondo
}, 52);

/* Aggiornamento 4.24.11: anche Italiana ha la cassetta degli anni '60 (decisione di Andrea del 28/11/2026).
   I brani dal 1969 in giù vanno nel '60 (prima stavano nel '70). Se nella pagina hai tolto il '70 o scelto decenni diversi, aggiunge solo il '60. */
add_action('init', function () {
    if (get_option('ir_v42411_done')) return;
    update_option('ir_v42411_done', 1, true);
    $list = array_values(ir_pages()); $ch = false;
    foreach ($list as &$p) {
        if ($p['key'] !== 'italiana' || ($p['tipo'] ?? '') !== 'genere') continue;
        $decs = ir_page_decs($p);
        if (!$decs) $decs = ['70', '80', '90', '2000'];
        if (in_array('60', $decs, true)) continue;
        array_unshift($decs, '60');
        $p['decenni'] = implode(',', $decs); $ch = true;
    }
    unset($p);
    if (!$ch) return;
    update_option('ir_pages', $list);
    $GLOBALS['ir_pages_dirty'] = true;
    if (function_exists('ir_flush_cache')) ir_flush_cache();
    if (function_exists('ir_ro_renumber') && function_exists('ir_ro_auto') && ir_ro_auto()) ir_ro_renumber('italiana');
}, 53);

/* Aggiornamento 4.24.16: la pagina Pop si chiama "Hit" (decisione di Andrea del 29/11/2026): le canzoni straniere di successo
   che non sono rock, dance o house, qualunque sia lo stile (pop, disco, jazz-pop, soft pop...). L'indirizzo resta /pop/.
   Cambia solo le scritte rimaste quelle di partenza: se le avevi già cambiate tu, restano le tue. */
add_action('init', function () {
    if (get_option('ir_v42416_done')) return;
    update_option('ir_v42416_done', 1, true);
    $list = array_values(ir_pages()); $ch = false;
    foreach ($list as &$p) {
        if (($p['key'] ?? '') !== 'pop') continue;
        foreach (['nome' => ['Pop', 'Hit'], 'cassetta' => ['Pop Mix', 'Hit Mix'], 'a' => ['Pop', 'Hit']] as $f => $v) {
            if (isset($p[$f]) && trim((string) $p[$f]) === $v[0]) { $p[$f] = $v[1]; $ch = true; }
        }
    }
    unset($p);
    if (!$ch) return;
    update_option('ir_pages', $list);
    $GLOBALS['ir_pages_dirty'] = true;
    if (function_exists('ir_flush_cache')) ir_flush_cache();
}, 54);

/* Aggiornamento 4.24.18: pulizia consigliata (29/11/2026).
   1) Il titolo del sito per WordPress e Google diventa "Infinite Rhythms" (solo se era ancora quello di partenza di Altervista).
   2) Niente caratteri scaricati da Google sul sito pubblico (privacy): si spegne l'opzione di Elementor e si tolgono i fogli di Google Fonts.
   3) Un solo titolo principale per pagina: il tema Hello non stampa più il suo titolo né la sua testata (erano già nascosti con il CSS). */
add_action('init', function () {
    if (get_option('ir_v42418_done')) return;
    update_option('ir_v42418_done', 1, true);
    $bn = trim((string) get_option('blogname'));
    if ($bn === '' || preg_match('~^blog di ~i', $bn)) update_option('blogname', 'Infinite Rhythms');
    update_option('elementor_google_font', '0');
    if (function_exists('ir_flush_cache')) ir_flush_cache();
}, 55);
add_filter('elementor/frontend/print_google_fonts', '__return_false');
add_filter('hello_elementor_page_title', '__return_false');
add_filter('hello_elementor_header_footer', '__return_false');
add_action('wp_enqueue_scripts', function () { // qualunque foglio di Google Fonts aggiunto da tema o altri plugin
    global $wp_styles;
    if (empty($wp_styles->registered)) return;
    foreach ($wp_styles->registered as $h => $st) if (!empty($st->src) && strpos((string) $st->src, 'fonts.googleapis.com') !== false) { wp_dequeue_style($h); wp_deregister_style($h); }
}, 9999);
add_filter('wp_resource_hints', function ($urls, $rel) {
    if ($rel !== 'dns-prefetch' && $rel !== 'preconnect') return $urls;
    return array_values(array_filter($urls, function ($u) { $u = is_array($u) ? ($u['href'] ?? '') : (string) $u; return strpos($u, 'fonts.googleapis.com') === false && strpos($u, 'fonts.gstatic.com') === false; }));
}, 10, 2);

/* Aggiornamento 4.24.19: le scritte che si leggono o si cliccano diventano italiane (restano in inglese solo le etichette decorative
   delle cassette, come "Side A"). Si tolgono dai testi salvati solo quelle rimaste uguali alla vecchia versione: le tue scritte personali restano. */
add_action('init', function () {
    if (get_option('ir_v42419_done')) return;
    update_option('ir_v42419_done', 1, true);
    $t = get_option('ir_texts', []); if (!is_array($t) || !$t) return;
    $old = ['sup_yt_t' => 'Official Channel', 'sup_pp_t' => 'Support Project', 'copy' => '100 Tracks, One Soul · © {anno}', 'g_play' => 'Play', 'p_now' => 'Now playing', 'p_stop' => 'Stop'];
    $ch = false;
    foreach ($old as $k => $v) if (isset($t[$k]) && trim((string) $t[$k]) === $v) { unset($t[$k]); $ch = true; }
    if ($ch) { update_option('ir_texts', $t); if (function_exists('ir_flush_cache')) ir_flush_cache(); }
}, 56);

/* Aggiornamento 4.24.19: biografia di Kurtis Mantronik riscritta (Wikipedia aveva preso la pagina sbagliata). Testo rielaborato da Wikipedia in inglese. */
add_action('init', function () {
    if (get_option('ir_v42419b_done')) return;
    update_option('ir_v42419b_done', 1, true);
    $ids = get_posts(['post_type' => 'ir_artista', 'post_status' => 'any', 'numberposts' => -1, 'fields' => 'ids']);
    $bio = '<h3>Gli inizi</h3><p>Kurtis Mantronik, all’anagrafe Graham Curtis el Khaleel, è nato il 4 settembre 1965 a Spanish Town, in Giamaica, da padre siriano e madre giamaicana. Verso i sette anni si trasferì con la famiglia in Canada, nell’Alberta, e poi a Brooklyn, New York. Si innamorò della musica elettronica ascoltando alla radio “Riot in Lagos” di Ryuichi Sakamoto.</p>'
        . '<h3>Mantronix</h3><p>Nel 1984, mentre faceva il DJ nel negozio di dischi Downtown Records a Manhattan, conobbe il rapper MC Tee: insieme fondarono i Mantronix e firmarono per la Sleeping Bag Records. Il primo singolo, “Fresh Is the Word” (1985), fu un successo nei club; il primo album conteneva anche “Bassline” e “Needle to the Groove”. Seguirono “Music Madness” (1986) e “In Full Effect” (1988).</p>'
        . '<p>“Bass Machine” (1986) è considerata un antenato della trap e della Miami bass, mentre “King of the Beats” (1988) fu uno dei primi brani a usare il famoso “Amen break”, poi campionato in centinaia di canzoni. Con l’album “This Should Move Ya” (1990) arrivarono i grandi successi in Inghilterra: “Got to Have Your Love” (quarta nella classifica inglese) e “Take Your Time”. Il gruppo si sciolse nel 1991.</p>'
        . '<h3>Produttore e remixer</h3><p>Alla Sleeping Bag lavorava anche come talent scout: fece firmare gli EPMD e produsse dischi per KRS-One, Just-Ice, T La Rock e Joyce Sims; nel 1987 remixò “Vertigo” dei Duran Duran. Dopo qualche anno di pausa tornò nel 1998 con l’album “I Sing the Body Electro” e, trasferitosi in Inghilterra nei primi anni 2000, ha prodotto e remixato Kylie Minogue, Fatboy Slim, The Chemical Brothers, Junior Senior e Victoria Beckham. Nel 2002 le Liberty X hanno rifatto “Got to Have Your Love”.</p>'
        . '<h3>Oggi</h3><p>Vive in Sudafrica, dove produce musica house e techno. Nel 2023 ha riformato i Mantronix con il rapper del Bronx Bruse Wane.</p>';
    foreach ($ids as $id) {
        if (!preg_match('~kurtis\s+mantronik~i', get_the_title($id))) continue;
        if (stripos((string) get_post_field('post_content', $id), 'el Khaleel') !== false) continue; // già corretta
        update_post_meta($id, '_ir_bio_old', get_post_field('post_content', $id)); // il testo di prima, per sicurezza
        wp_update_post(['ID' => $id, 'post_content' => $bio]);
        update_post_meta($id, '_ir_wiki', 'https://en.wikipedia.org/wiki/Kurtis_Mantronik');
    }
}, 57);

/* Aggiornamento 4.24.21: Rock ha la cassetta '60. "Rock All Time" ('60+'70) si divide: '60 = 1960–1969, '70 = 1970–1979.
   Le scritte "All Time" salvate nella cassetta '70 si tolgono solo se erano ancora quelle di partenza. */
add_action('init', function () {
    if (get_option('ir_v42421_done')) return;
    update_option('ir_v42421_done', 1, true);
    $list = array_values(ir_pages()); $ch = false; $all = ir_rock_alltime();
    foreach ($list as &$p) {
        if ($p['key'] !== 'rock' || ($p['tipo'] ?? '') !== 'genere') continue;
        $decs = ir_page_decs($p);
        if (!$decs) $decs = ['70', '80', '90', '2000'];
        if (!in_array('60', $decs, true)) { array_unshift($decs, '60'); $p['decenni'] = implode(',', $decs); $ch = true; }
        if (isset($p['dec_data']['70']) && is_array($p['dec_data']['70'])) {
            foreach (['nome', 'b', 'cassetta', 'eyebrow', 'lede'] as $f)
                if (isset($p['dec_data']['70'][$f]) && $p['dec_data']['70'][$f] === $all[$f]) { unset($p['dec_data']['70'][$f]); $ch = true; }
        }
    }
    unset($p);
    if (!$ch) return;
    update_option('ir_pages', $list);
    $GLOBALS['ir_pages_dirty'] = true;
    if (function_exists('ir_flush_cache')) ir_flush_cache();
}, 59);

/* Aggiornamento 4.24.23: Hit (chiave pop) ha la cassetta '60, come Rock e Italiana. */
add_action('init', function () {
    if (get_option('ir_v42423_done')) return;
    update_option('ir_v42423_done', 1, true);
    $list = array_values(ir_pages()); $ch = false;
    foreach ($list as &$p) {
        if ($p['key'] !== 'pop' || ($p['tipo'] ?? '') !== 'genere') continue;
        $decs = ir_page_decs($p);
        if (!$decs) $decs = ['70', '80', '90', '2000'];
        if (!in_array('60', $decs, true)) { array_unshift($decs, '60'); $p['decenni'] = implode(',', $decs); $ch = true; }
    }
    unset($p);
    if (!$ch) return;
    update_option('ir_pages', $list);
    $GLOBALS['ir_pages_dirty'] = true;
    if (function_exists('ir_flush_cache')) ir_flush_cache();
}, 59);

/* Brani preparati da Claude (titolo, artista, anno della prima uscita, "Lo sapevi che…" con fonte), inseriti a pacchetti.
   Se un brano c'è già (stesso titolo e stesso artista, anche in un'altra pagina) non si crea un doppione:
   al brano che c'è si aggiungono solo l'anno o il testo, se mancano. Il video lo sceglie Andrea ("🔎 Trova il video ufficiale"):
   finché non c'è, il brano non compare sul sito. Ogni brano nuovo ha l'avviso "⚠ da verificare". */
function ir_import_key($t, $a) {
    $a = preg_replace('/^\s*the\s+/i', '', (string) $a);
    $t = preg_replace('/^\s*(?:the|a|oh,?)\s+/i', '', html_entity_decode((string) $t, ENT_QUOTES, 'UTF-8')); // "The House of…" = "House of…", "Oh, Pretty Woman" = "Pretty Woman"
    return ir_norm($t) . '|' . ir_norm($a, true);
}
function ir_import_brani($file, $genre, $flag = '', $misto = false) {
    $f = IR_DIR . 'includes/' . $file;
    if (!file_exists($f)) return null;
    $rows = (array) include $f;
    global $wpdb;
    $have = [];
    foreach ($wpdb->get_results("SELECT p.ID, p.post_title, (SELECT a.meta_value FROM {$wpdb->postmeta} a WHERE a.post_id=p.ID AND a.meta_key='_ir_artista' LIMIT 1) artista
        FROM {$wpdb->posts} p WHERE p.post_type='ir_brano' AND p.post_status NOT IN ('trash','auto-draft','inherit')", ARRAY_A) as $r)
        $have[ir_import_key($r['post_title'], $r['artista'])] = (int) $r['ID'];
    $max = (int) $wpdb->get_var($wpdb->prepare("SELECT MAX(p.menu_order) FROM {$wpdb->posts} p JOIN {$wpdb->postmeta} m ON m.post_id=p.ID AND m.meta_key='_ir_genere'
        WHERE p.post_type='ir_brano' AND p.post_status NOT IN ('trash','auto-draft') AND m.meta_value=%s", $genre));
    $log = ['nuovi' => [], 'gia' => []];
    $check = ['Scheda preparata da Claude: rileggi anno e curiosità (fonte in fondo al testo)', 'Manca il video: usa “🔎 Trova il video ufficiale”'];
    foreach ($rows as $r) {
        $t = $r[0]; $a = $r[1]; $y = $r[2]; $html = (string) ($r[3] ?? ''); $src = (string) ($r[4] ?? '');
        // 4.26.5: pacchetti con solo titolo, artista e anno: la scheda la fa "🎬 Trova i video in blocco" (Wikipedia + Gemini)
        if ($html !== '' && $src !== '') $html .= "\n" . '<p><em>Fonte: Wikipedia – <a href="' . esc_url($src) . '" target="_blank" rel="noopener">' . esc_html($t) . '</a> (CC BY-SA), testo rielaborato.</em></p>';
        $k = ir_import_key($t, $a);
        if (isset($have[$k])) {
            $id = $have[$k]; $what = [];
            if (!(int) get_post_meta($id, '_ir_anno', true)) { update_post_meta($id, '_ir_anno', (string) $y); $what[] = 'anno'; }
            if ($html !== '' && trim(wp_strip_all_tags((string) get_post_meta($id, '_ir_curiosita', true))) === '') {
                update_post_meta($id, '_ir_curiosita', $html); update_post_meta($id, '_ir_ai', time()); $what[] = 'Lo sapevi che…';
            }
            $log['gia'][] = ['id' => $id, 't' => $t, 'a' => $a, 'what' => $what];
            continue;
        }
        $meta = ['_ir_genere' => $genre, '_ir_artista' => wp_slash($a), '_ir_anno' => (string) (int) $y, '_ir_youtube' => '', '_ir_versione' => '',
            '_ir_curiosita' => wp_slash($html), '_ir_ai' => time(), '_ir_ai_check' => $check, '_ir_gen_ok' => 'ia', '_ir_imp' => $flag];
        if ($html === '') { unset($meta['_ir_ai']); $meta['_ir_ai_check'] = ['Scheda da fare: “🎬 Trova i video in blocco” con “Rifai anche la scheda”, oppure ✨ Compila con l’IA', 'Manca il video: usa “🎬 Trova i video in blocco”']; }
        $id = wp_insert_post(['post_type' => 'ir_brano', 'post_status' => 'publish', 'post_title' => wp_slash($t), 'menu_order' => ++$max, 'meta_input' => $meta], true);
        if (is_wp_error($id) || !$id) continue;
        $have[$k] = $id;
        $log['nuovi'][] = ['id' => $id, 't' => $t, 'a' => $a];
    }
    if ($misto) ir_import_mix($genre);
    elseif (function_exists('ir_ro_renumber') && function_exists('ir_ro_auto') && ir_ro_auto()) ir_ro_renumber($genre);
    if (function_exists('ir_flush_cache')) ir_flush_cache();
    delete_transient('ir_like_ids');
    return $log;
}
/* Ordine sparso (deciso da Andrea il 29/11/2026): i brani inseriti da Claude in una pagina si mescolano tra loro,
   scambiandosi i posti che occupano; i brani di Andrea restano dove sono. */
function ir_import_mix($genre) {
    global $wpdb;
    foreach ((array) get_option('ir_import_log', []) as $flag => $l) // brani dei pacchetti precedenti senza segno (4.24.21)
        foreach ((array) ($l['nuovi'] ?? []) as $n) if (!get_post_meta((int) $n['id'], '_ir_imp', true)) update_post_meta((int) $n['id'], '_ir_imp', $flag);
    $rows = $wpdb->get_results($wpdb->prepare("SELECT p.ID, p.menu_order FROM {$wpdb->posts} p
        JOIN {$wpdb->postmeta} g ON g.post_id=p.ID AND g.meta_key='_ir_genere' AND g.meta_value=%s
        JOIN {$wpdb->postmeta} i ON i.post_id=p.ID AND i.meta_key='_ir_imp' AND i.meta_value<>''
        WHERE p.post_type='ir_brano' AND p.post_status NOT IN ('trash','auto-draft','inherit')", $genre), ARRAY_A);
    if (count($rows) < 2) return;
    $slots = array_map('intval', array_column($rows, 'menu_order')); sort($slots);
    $ids = array_map('intval', array_column($rows, 'ID')); shuffle($ids);
    foreach ($ids as $k => $id) { $wpdb->update($wpdb->posts, ['menu_order' => $slots[$k]], ['ID' => $id]); clean_post_cache($id); }
}
/* Pacchetti: [flag, file, pagina, nome del pacchetto, ordine sparso]. */
function ir_import_packs() {
    return [
        ['ir_imp_rock60_1', 'brani-rock60-1.php', 'rock', "Rock '60 · pacchetto 1 (1960–1964)", false],
        ['ir_imp_rock60_2', 'brani-rock60-2.php', 'rock', "Rock '60 · pacchetto 2 (1965–1969)", true],
        ['ir_imp_hit60_1', 'brani-hit60-1.php', 'pop', "Hit '60 · Elvis e Johnny Cash", true],
        ['ir_imp_rock70_1', 'brani-rock70-1.php', 'rock', "Rock '70 (92 brani, 1970–1979)", true],
        ['ir_imp_rock80_1', 'brani-rock80-1.php', 'rock', "Rock '80 (97 brani, 1980–1989)", true],
        ['ir_imp_rock90_1', 'brani-rock90-1.php', 'rock', "Rock '90 (98 brani, 1990–1999)", true],
        ['ir_imp_rock2000_1', 'brani-rock2000-1.php', 'rock', "Rock 2000 (100 brani, 2000–2009)", true],
        ['ir_imp_ita_1', 'brani-italiana-1.php', 'italiana', "Italiana '60–2000 (419 brani)", true],
        ['ir_imp_hit_1', 'brani-hit-1.php', 'pop', "Hit '60–2000 (351 brani)", true],
    ];
}
add_action('init', function () {
    if (isset($_POST['ir_nonce'])) return; // non durante il salvataggio di una scheda: si fa alla prossima pagina
    $logs = get_option('ir_import_log', []); if (!is_array($logs)) $logs = [];
    foreach (ir_import_packs() as $pk) {
        if (get_option($pk[0])) continue;
        if (!array_key_exists($pk[2], ir_genres())) continue;
        update_option($pk[0], 1, true);
        $log = ir_import_brani($pk[1], $pk[2], $pk[0], !empty($pk[4]));
        if ($log) { $log['nome'] = $pk[3]; $log['quando'] = time(); $logs[$pk[0]] = $log; update_option('ir_import_log', $logs, false);
            $show = get_option('ir_import_show'); $show = is_array($show) ? $show : ($show ? [$show] : []); $show[] = $pk[0]; update_option('ir_import_show', array_values(array_unique($show)), false); }
    }
}, 60);
/* Avviso nella Bacheca dopo un pacchetto: quanti brani nuovi, quali c'erano già, cosa fare adesso. */
add_action('admin_notices', function () {
    $show = get_option('ir_import_show'); $show = is_array($show) ? $show : ($show ? [$show] : []);
    if (!$show || !current_user_can('edit_posts')) return;
    if (isset($_GET['ir_imp_ok']) && wp_verify_nonce($_GET['ir_imp_ok'], 'ir_imp_ok')) { delete_option('ir_import_show'); return; }
    $logs = get_option('ir_import_log', []);
    echo '<div class="notice notice-success">';
    foreach ($show as $k) {
        $l = $logs[$k] ?? null; if (!$l) continue;
        echo '<p><strong>🎸 ' . esc_html($l['nome']) . ':</strong> ' . count($l['nuovi']) . ' brani nuovi aggiunti.</p>';
        if ($l['gia']) {
            echo '<p>Questi c’erano già e <strong>non sono stati duplicati</strong>:</p><ul style="list-style:disc;margin-left:20px">';
            foreach ($l['gia'] as $g) echo '<li><a href="' . esc_url(get_edit_post_link($g['id'])) . '">' . esc_html($g['t'] . ' – ' . $g['a']) . '</a>' . ($g['what'] ? ' (aggiunto: ' . esc_html(implode(', ', $g['what'])) . ')' : '') . '</li>';
            echo '</ul>';
        }
    }
    echo '<p>Adesso apri <a href="' . esc_url(admin_url('admin.php?page=ir-video')) . '"><strong>🎬 Trova i video in blocco</strong></a> e premi “Cerca i video”: trova i video ufficiali (e, se vuoi, rifà le schede con Wikipedia e Gemini). Senza video il brano non si vede sul sito. Poi rileggi le schede con “⚠ da verificare”.</p>';
    echo '<p>I brani nuovi sono <strong>mescolati</strong>, non in ordine di anno, e restano così anche quando salvi un brano (Hit e Rock sono sempre in ordine sparso).</p>';
    echo '<p><a class="button" href="' . esc_url(admin_url('edit.php?post_type=ir_brano&ir_tutti=1')) . '">Vai ai brani</a> <a class="button-link" href="' . esc_url(add_query_arg('ir_imp_ok', wp_create_nonce('ir_imp_ok'))) . '">Ho capito, nascondi</a></p></div>';
});

/* Aggiornamento 4.24.24: tre brani che Andrea aveva nel Rock '70 passano in Hit, perché sono disco o pop
   (regola decisa con Andrea: la disco da classifica va in Hit). Si spostano solo se sono ancora in Rock. */
add_action('init', function () {
    if (get_option('ir_v42424_done')) return;
    if (isset($_POST['ir_nonce'])) return;
    update_option('ir_v42424_done', 1, true);
    $move = [["(That's the Way) I Like It", 'kc'], ['Gimme! Gimme! Gimme!', 'abba'], ['Il padrino', 'santo']]; // titolo + pezzo del nome dell'artista
    $want = []; foreach ($move as $m) $want[ir_norm($m[0])] = $m[1];
    global $wpdb;
    $rows = $wpdb->get_results("SELECT p.ID, p.post_title, (SELECT a.meta_value FROM {$wpdb->postmeta} a WHERE a.post_id=p.ID AND a.meta_key='_ir_artista' LIMIT 1) artista
        FROM {$wpdb->posts} p JOIN {$wpdb->postmeta} g ON g.post_id=p.ID AND g.meta_key='_ir_genere' AND g.meta_value='rock'
        WHERE p.post_type='ir_brano' AND p.post_status NOT IN ('trash','auto-draft','inherit')", ARRAY_A);
    $max = (int) $wpdb->get_var("SELECT MAX(p.menu_order) FROM {$wpdb->posts} p JOIN {$wpdb->postmeta} m ON m.post_id=p.ID AND m.meta_key='_ir_genere'
        WHERE p.post_type='ir_brano' AND p.post_status NOT IN ('trash','auto-draft') AND m.meta_value='pop'");
    $done = [];
    foreach ($rows as $r) {
        $t = ir_norm(html_entity_decode((string) $r['post_title'], ENT_QUOTES, 'UTF-8'));
        if (!isset($want[$t]) || strpos(ir_norm((string) $r['artista']), $want[$t]) !== 0) continue;
        update_post_meta((int) $r['ID'], '_ir_genere', 'pop');
        update_post_meta((int) $r['ID'], '_ir_gen_ok', 'andrea');
        $wpdb->update($wpdb->posts, ['menu_order' => ++$max], ['ID' => (int) $r['ID']]); clean_post_cache((int) $r['ID']);
        $done[] = $r['post_title'] . ' – ' . $r['artista'];
    }
    update_option('ir_moved_42424', $done, false);
    if (function_exists('ir_ro_renumber') && function_exists('ir_ro_auto') && ir_ro_auto()) { ir_ro_renumber('pop'); ir_ro_renumber('rock'); }
    if (function_exists('ir_flush_cache')) ir_flush_cache();
}, 61);

/* Aggiornamento 4.24.25: quattro brani che Andrea aveva nel Rock '80 passano in Hit, perché sono pop, soul o funk
   (Thriller, Smooth Operator, Careless Whisper, Wonderful Life). Purple Rain di Prince prende l'anno giusto: 1984. */
add_action('init', function () {
    if (get_option('ir_v42425_done')) return;
    if (isset($_POST['ir_nonce'])) return;
    update_option('ir_v42425_done', 1, true);
    $move = [['Thriller', 'michaeljackson'], ['Smooth Operator', 'sade'], ['Careless Whisper', 'georgemichael'], ['Wonderful Life', 'black']];
    $want = []; foreach ($move as $m) $want[ir_norm($m[0])] = $m[1];
    global $wpdb;
    $rows = $wpdb->get_results("SELECT p.ID, p.post_title, (SELECT a.meta_value FROM {$wpdb->postmeta} a WHERE a.post_id=p.ID AND a.meta_key='_ir_artista' LIMIT 1) artista,
        (SELECT g.meta_value FROM {$wpdb->postmeta} g WHERE g.post_id=p.ID AND g.meta_key='_ir_genere' LIMIT 1) genere
        FROM {$wpdb->posts} p WHERE p.post_type='ir_brano' AND p.post_status NOT IN ('trash','auto-draft','inherit')", ARRAY_A);
    $max = (int) $wpdb->get_var("SELECT MAX(p.menu_order) FROM {$wpdb->posts} p JOIN {$wpdb->postmeta} m ON m.post_id=p.ID AND m.meta_key='_ir_genere'
        WHERE p.post_type='ir_brano' AND p.post_status NOT IN ('trash','auto-draft') AND m.meta_value='pop'");
    $done = [];
    foreach ($rows as $r) {
        $t = ir_norm(html_entity_decode((string) $r['post_title'], ENT_QUOTES, 'UTF-8'));
        $a = ir_norm((string) $r['artista']);
        if ($t === 'purplerain' && strpos($a, 'prince') === 0) {
            update_post_meta((int) $r['ID'], '_ir_anno', 1984); clean_post_cache((int) $r['ID']);
            $done[] = $r['post_title'] . ' – ' . $r['artista'] . ' (anno 1984)';
            continue;
        }
        if ($r['genere'] !== 'rock' || !isset($want[$t]) || strpos($a, $want[$t]) !== 0) continue;
        update_post_meta((int) $r['ID'], '_ir_genere', 'pop');
        update_post_meta((int) $r['ID'], '_ir_gen_ok', 'andrea');
        $wpdb->update($wpdb->posts, ['menu_order' => ++$max], ['ID' => (int) $r['ID']]); clean_post_cache((int) $r['ID']);
        $done[] = $r['post_title'] . ' – ' . $r['artista'] . ' (in Hit)';
    }
    update_option('ir_moved_42425', $done, false);
    if (function_exists('ir_ro_renumber') && function_exists('ir_ro_auto') && ir_ro_auto()) { ir_ro_renumber('pop'); ir_ro_renumber('rock'); }
    if (function_exists('ir_flush_cache')) ir_flush_cache();
}, 62);


/* Aggiornamento 4.25.3: il link del brano del giorno non dice più "Leggi tutta la curiosità" ma "Scopri la storia" (solo se il testo era rimasto quello di partenza). */
add_action('init', function () {
    if (get_option('ir_v4253_done')) return;
    update_option('ir_v4253_done', 1, true);
    $t = get_option('ir_texts', []); if (!is_array($t)) return;
    if (isset($t['h_feat_more']) && trim((string) $t['h_feat_more']) === 'Leggi tutta la curiosità') { unset($t['h_feat_more']); update_option('ir_texts', $t); if (function_exists('ir_flush_cache')) ir_flush_cache(); }
}, 63);


/* Aggiornamento 4.25.5: informativa privacy aggiornata (nuovo hosting Aruba, statistiche giornaliere, muro): si aggiorna la data in alto. */
add_action('init', function () {
    if (get_option('ir_v4255_done')) return;
    update_option('ir_v4255_done', 1, true);
    update_option('ir_privacy_time', time(), false);
}, 64);


/* Aggiornamento 4.25.6: nuovi testi di partenza (canale YouTube nel menu, motto della Home): si tolgono solo i vecchi testi rimasti quelli di partenza. */
add_action('init', function () {
    if (get_option('ir_v4256_done')) return;
    update_option('ir_v4256_done', 1, true);
    $t = get_option('ir_texts', []);
    if (is_array($t) && isset($t['yt_btn']) && trim((string) $t['yt_btn']) === 'YouTube') { unset($t['yt_btn']); update_option('ir_texts', $t); }
    if (function_exists('ir_flush_cache')) ir_flush_cache();
}, 65);


/* Aggiornamento 4.25.12: nel menu il pulsante dice solo "Il mio canale" (solo se il testo era uno di quelli di partenza). */
add_action('init', function () {
    if (get_option('ir_v42512_done')) return;
    update_option('ir_v42512_done', 1, true);
    $t = get_option('ir_texts', []);
    if (is_array($t) && isset($t['yt_btn']) && in_array(trim((string) $t['yt_btn']), ['YouTube', 'Il mio canale YouTube'], true)) { unset($t['yt_btn']); update_option('ir_texts', $t); }
    if (function_exists('ir_flush_cache')) ir_flush_cache();
}, 66);

/* 4.26.17: l'informativa privacy ha la nuova sezione sul quiz → aggiorna la data */
add_action('init', function () { if (get_option('ir_v42617_done')) return; update_option('ir_v42617_done', 1, true); update_option('ir_privacy_time', time(), false); }, 60);

/* Aggiornamento 4.26.74: video dei numeri uno del 2000 (Andrea: "mancano solo i video nell'anno 2000").
   L'aggiornamento 4.12 li aggiungeva solo se la classifica del 2000 c'era già: su alcuni siti è arrivata dopo e i video sono rimasti fuori.
   Ora: se la classifica del 2000 è vuota la crea, poi aggiunge il link alle righe che non ce l'hanno (quelle scritte da Andrea non si toccano). */
add_action('init', function () {
    if (get_option('ir_v42674_done')) return;
    update_option('ir_v42674_done', 1, true);
    $s = get_option('ir_settings', []); if (!is_array($s)) $s = [];
    $i = isset($s['anni_info'][2000]) && is_array($s['anni_info'][2000]) ? $s['anni_info'][2000] : [];
    if (trim((string) ($i['hp'] ?? '')) === '') {
        $i['hp_t'] = 'I numeri uno del 2000'; $i['hp_num'] = 0; $i['hp_fmt'] = 'at';
        $i['hp_fonte'] = 'Hit Parade Italia / FIMI (classifica dei singoli)';
        $i['hp'] = implode("\n", ['Eiffel 65 - Move Your Body | gennaio', 'Lene Marlin - Where I\'m Headed', 'Piero Pelù - Io ci sarò | aprile', 'Bon Jovi - It\'s My Life | primavera', 'Britney Spears - Oops!... I Did It Again | maggio', 'Paola & Chiara - Vamos a bailar (Esta vida nueva) | giugno-luglio', 'Bomfunk MC\'s - Freestyler | estate', 'Ricky Martin - She Bangs | ottobre', 'U2 - Beautiful Day | novembre', 'Backstreet Boys - Shape of My Heart', 'Shivaree - Goodnight Moon | dicembre']);
    }
    $links = [
        'move your body' => 'akxmB8YAMpE', 'where i m headed' => 'gvMPA7v4fzg', 'io ci saro' => 'NYF2t07NTuI', 'it s my life' => '8uYXvEN6nIY',
        'oops i did it again' => 'CduA0TULnow', 'vamos a bailar' => 'Wzr0Tb81XtE', 'freestyler' => 'ymNFyxvIdaM', 'she bangs' => '5ihtX86JzmA',
        'beautiful day' => 'co6WMzDOh1o', 'shape of my heart' => 'OT5msu-dap8', 'goodnight moon' => 'waAam2n0kB0',
    ];
    $out = [];
    foreach (preg_split('~\r?\n~', (string) $i['hp']) as $line) {
        if (trim($line) !== '' && !preg_match('~https?://~i', $line)) {
            $parts = array_map('trim', explode('|', $line));
            $n = trim(preg_replace('~[^a-z0-9]+~', ' ', strtolower(remove_accents($parts[0]))));
            foreach ($links as $k => $v) if (strpos($n, $k) !== false) { $line = rtrim($line) . ' | https://www.youtube.com/watch?v=' . $v; break; }
        }
        $out[] = $line;
    }
    $i['hp'] = implode("\n", $out);
    $s['anni_info'][2000] = $i;
    update_option('ir_settings', $s);
    delete_transient('ir_like_ids'); delete_transient('ir_anni_ready');
    if (function_exists('ir_flush_cache')) ir_flush_cache();
}, 64);

/* Aggiornamento 4.26.77: numeri uno del 2000 completi (Andrea: "mancano i titoli nell'anno 2000 che sono stati al primo posto").
   Elenco dei 23 singoli al n. 1 in Italia nel 2000 (Wikipedia: List of number-one hits of 2000 (Italy)), in ordine di tempo.
   Le righe che ci sono già restano come sono (anche quelle scritte da Andrea); si aggiungono solo quelle che mancano, al loro posto,
   con le settimane al n. 1. Le righe in più scritte da Andrea restano in fondo. Il video si trova col pulsante "Trova i video" o al primo clic. */
add_action('init', function () {
    if (get_option('ir_v42677_done')) return;
    update_option('ir_v42677_done', 1, true);
    $s = get_option('ir_settings', []); if (!is_array($s)) $s = [];
    $i = isset($s['anni_info'][2000]) && is_array($s['anni_info'][2000]) ? $s['anni_info'][2000] : [];
    $ta = ($i['hp_fmt'] ?? 'at') === 'ta';
    $list = [
        ['Vasco Rossi', 'La fine del millennio', 1], ['Ronan Keating', 'When You Say Nothing at All', 1], ['Eiffel 65', 'Move Your Body', 1],
        ['Lene Marlin', 'Where I\'m Headed', 1], ['Aqua', 'Cartoon Heroes', 1], ['Oasis', 'Go Let It Out', 2], ['All Saints', 'Pure Shores', 1],
        ['Madonna', 'American Pie', 5], ['Renato Zero', 'Tutti gli zeri del mondo', 2], ['Piero Pelù', 'Io ci sarò', 2],
        ['Bloodhound Gang', 'The Bad Touch', 1], ['Britney Spears', 'Oops!... I Did It Again', 1], ['Bon Jovi', 'It\'s My Life', 6],
        ['Paola & Chiara', 'Vamos a bailar (Esta vida nueva)', 4], ['Bomfunk MC\'s', 'Freestyler', 4], ['Madonna', 'Music', 6],
        ['Eros Ramazzotti', 'Fuoco nel fuoco', 1], ['U2', 'Beautiful Day', 4], ['Ricky Martin', 'She Bangs', 1],
        ['Backstreet Boys', 'Shape of My Heart', 1], ['Lenny Kravitz', 'Again', 3], ['Madonna', 'Don\'t Tell Me', 1], ['Shivaree', 'Goodnight Moon', 3],
    ];
    $norm = function ($x) { $x = preg_replace('/[\(\[].*?[\)\]]/', ' ', (string) $x); return trim(preg_replace('~[^a-z0-9]+~', ' ', strtolower(remove_accents(html_entity_decode($x, ENT_QUOTES, 'UTF-8'))))); };
    $have = []; $rest = [];
    foreach (preg_split('~\r?\n~', (string) ($i['hp'] ?? '')) as $line) {
        if (trim($line) === '') continue;
        $main = trim(explode('|', $line)[0]);
        $main = preg_replace('/^\s*\d{1,3}\s*(?:[.)\-–:]\s+|\s+(?=\p{Lu}))/u', '', $main);
        $at = preg_split('/\s+[-–—]\s+/u', $main, 2);
        $t = count($at) < 2 ? $main : ($ta ? $at[0] : $at[1]);
        $k = $norm($t);
        if ($k !== '' && !isset($have[$k])) $have[$k] = $line; else $rest[] = $line;
    }
    $out = [];
    foreach ($list as $r) {
        $k = $norm($r[1]);
        if (isset($have[$k])) { $out[] = $have[$k]; unset($have[$k]); continue; }
        $out[] = ($ta ? $r[1] . ' - ' . $r[0] : $r[0] . ' - ' . $r[1]) . ' | ' . $r[2] . ($r[2] === 1 ? ' settimana' : ' settimane') . ' al n. 1';
    }
    foreach ($have as $line) $out[] = $line; // righe in più scritte da Andrea: restano, in fondo
    foreach ($rest as $line) $out[] = $line;
    $i['hp'] = implode("\n", $out);
    if (empty($i['hp_t'])) $i['hp_t'] = 'I numeri uno del 2000';
    if (!isset($i['hp_num'])) $i['hp_num'] = 0;
    $s['anni_info'][2000] = $i;
    update_option('ir_settings', $s);
    delete_transient('ir_like_ids'); delete_transient('ir_anni_ready');
    if (function_exists('ir_flush_cache')) ir_flush_cache();
}, 65);

/* Aggiornamento 4.26.79: in Home "Le mie cassette" sopra e "Bentornato · Riprendi" sotto (richiesta di Andrea).
   Sposta solo "Riprendi" subito dopo le cassette nell'ordine salvato; il resto dell'ordine resta com'è (si cambia dal pannello). */
add_action('init', function () {
    if (get_option('ir_v42679_done')) return;
    update_option('ir_v42679_done', 1, true);
    $rows = get_option('ir_home', []);
    if (!is_array($rows) || !$rows) return;
    $ri = $ci = null;
    foreach ($rows as $i => $r) { if (($r['k'] ?? '') === 'resume') $ri = $i; if (($r['k'] ?? '') === 'cassette') $ci = $i; }
    if ($ri === null || $ci === null || $ri > $ci) return;
    $res = $rows[$ri]; unset($rows[$ri]); $rows = array_values($rows);
    $out = [];
    foreach ($rows as $r) { $out[] = $r; if (($r['k'] ?? '') === 'cassette') $out[] = $res; }
    update_option('ir_home', $out);
    if (function_exists('ir_flush_cache')) ir_flush_cache();
}, 66);

/* Aggiornamento 4.26.96: lo slogan scelto da Andrea diventa anche il "Motto" di WordPress
   (Impostazioni → Generali), che si vede nel titolo della scheda del browser e su Google.
   Una volta sola: il motto di prima resta salvato in ir_blogdescription_old e da lì si può cambiare quando si vuole. */
add_action('init', function () {
    if (get_option('ir_v42696_done')) return;
    update_option('ir_v42696_done', 1, true);
    $old = (string) get_option('blogdescription', '');
    if ($old !== '') update_option('ir_blogdescription_old', $old, false);
    update_option('blogdescription', 'La musica che non smette di girare');
    if (function_exists('ir_flush_cache')) ir_flush_cache();
}, 67);

/* 4.26.115 (richiesta di Andrea): descrizioni brevi dei livelli del quiz. Una volta sola, e solo se il testo salvato è ancora quello di prima. */
add_action('init', function () {
    if (get_option('ir_v426115_done')) return;
    update_option('ir_v426115_done', 1, true);
    $t = get_option('ir_texts', []); if (!is_array($t)) return;
    $ch = false;
    $map = ['gq_lv_medio_d' => ['Chi canta e in che anno', 'Chi canta? Anno?'], 'gq_lv_difficile_d' => ['Tutto mischiato: numeri uno, biografie, curiosità…', 'Tutto mischiato']];
    foreach ($map as $k => $v) if (isset($t[$k]) && trim((string) $t[$k]) === $v[0]) { $t[$k] = $v[1]; $ch = true; }
    if ($ch) { update_option('ir_texts', $t); if (function_exists('ir_flush_cache')) ir_flush_cache(); }
}, 68);

/* 4.26.116 (richiesta di Andrea del 12/12/2026): nuovo genere "Latina". Una volta sola: aggiunge la pagina (prima di Cartoni,
   altrimenti in fondo), crea la pagina WordPress /musica-latina/ con lo shortcode e la mette nel menu e nel carosello della Home.
   Se esiste già una pagina con chiave "latina" non tocca niente. Nome, colori, foto, decenni e ordine si cambiano dal pannello (Pagine e menu). */
add_action('init', function () {
    if (get_option('ir_v426116_done')) return;
    update_option('ir_v426116_done', 1, true);
    $list = array_values(ir_pages());
    if (!$list || in_array('latina', array_column($list, 'key'), true)) return;
    $lat = ir_latina_page();
    $wp = ir_make_wp_page('musica-latina', 'Musica Latina', '[infinite_rhythms pagina="latina"]');
    if ($wp) {
        $lat['url'] = get_permalink($wp);
        // stesso modello di pagina delle altre pagine dei generi (es. Italiana), così la grafica è identica
        foreach (['italiana', 'cartoni', 'pop', 'rock'] as $rk) {
            $ref = ir_page($rk); $rid = ($ref && $ref['url']) ? url_to_postid($ref['url']) : 0;
            if (!$rid) continue;
            $tpl = (string) get_post_meta($rid, '_wp_page_template', true);
            if ($tpl !== '' && $tpl !== 'default') update_post_meta($wp->ID, '_wp_page_template', $tpl);
            break;
        }
    }
    $pos = null;
    foreach ($list as $i => $p) if ($p['key'] === 'cartoni') { $pos = $i; break; }
    array_splice($list, $pos === null ? count($list) : $pos, 0, [$lat]);
    update_option('ir_pages', $list);
    $GLOBALS['ir_pages_dirty'] = true;
    if (function_exists('ir_flush_cache')) ir_flush_cache();
}, 69);

/* 4.26.118 (scelta di Andrea del 12/12/2026): la Latina è UNA sola cassetta dal 1960 al 2009, senza le cassette dei decenni.
   Una volta sola, e solo se i decenni sono ancora quelli messi dalla 4.26.116 (se li hai cambiati tu, restano i tuoi). */
add_action('init', function () {
    if (get_option('ir_v426118_done')) return;
    update_option('ir_v426118_done', 1, true);
    $list = array_values(ir_pages()); $ch = false;
    foreach ($list as &$p) {
        if ($p['key'] !== 'latina') continue;
        if (preg_replace('/\s+/', '', (string) ($p['decenni'] ?? '')) === '60,70,80,90,2000') { $p['decenni'] = ''; $ch = true; }
        if (strpos((string) $p['lede'], 'Salsa, samba, merengue, lambada') === 0) { $p['lede'] = ir_latina_page()['lede']; $ch = true; }
        if ((string) $p['eyebrow'] === '100 Tracks · One Soul') { $p['eyebrow'] = ir_latina_page()['eyebrow']; $ch = true; }
    }
    unset($p);
    if (!$ch) return;
    update_option('ir_pages', $list);
    $GLOBALS['ir_pages_dirty'] = true;
    if (function_exists('ir_flush_cache')) ir_flush_cache();
}, 70);

/* 4.26.157 (scelta di Andrea del 19/12/2026): niente più "100 brani per decennio". Una volta sola, si cambiano i testi del sito
   che parlano di "100"/"cento" SOLO se sono ancora quelli scritti dal plugin (quelli che hai cambiato tu restano i tuoi). */
add_action('init', function () {
    if (get_option('ir_v426157_done')) return;
    update_option('ir_v426157_done', 1, true);
    $rep = [
        'cento tracce da ascoltare una dopo l’altra.' => 'le tracce che hanno fatto ballare il mondo, da ascoltare una dopo l’altra.',
        'cento brani a cassa dritta.' => 'i brani a cassa dritta che hanno fatto la storia.',
        'cento brani da cantare con le mani al cielo.' => 'i brani da cantare con le mani al cielo.',
        'Chitarre, palchi e leggende: cento brani che hanno fatto la storia del rock.' => 'Chitarre, palchi e leggende: i brani che hanno fatto la storia del rock.',
        'La musica di casa nostra: cento canzoni italiane da cantare a squarciagola.' => 'La musica di casa nostra: le canzoni italiane da cantare a squarciagola.',
    ];
    $list = array_values(ir_pages()); $ch = false;
    foreach ($list as &$p) {
        if ((string) $p['eyebrow'] === '100 Tracks · One Soul') { $p['eyebrow'] = 'Hand-Picked Tracks · One Soul'; $ch = true; }
        $l = strtr((string) $p['lede'], $rep); if ($l !== (string) $p['lede']) { $p['lede'] = $l; $ch = true; }
    }
    unset($p);
    if ($ch) { update_option('ir_pages', $list); $GLOBALS['ir_pages_dirty'] = true; }
    $tx = get_option('ir_texts', []);
    if (is_array($tx) && ($tx['h_tapes_i'] ?? '') === 'Ogni cassetta contiene cento brani da ascoltare uno dopo l’altro, con la storia dietro ogni canzone.') { unset($tx['h_tapes_i']); update_option('ir_texts', $tx); $ch = true; }
    $s = get_option('ir_settings', []);
    if (is_array($s)) {
        $sr = ['Ho raccolto 100 canzoni per ogni decennio e molte di più dedicate alle sigle dei cartoni animati.' => 'Per ogni decennio ho raccolto le canzoni che lo hanno segnato, scelte una per una, insieme a tante sigle dei cartoni animati.',
            'Ho messo insieme 100 canzoni. Non sono classifiche' => 'Ho messo insieme le mie canzoni, scelte una per una. Non sono classifiche'];
        $sch = false;
        foreach (['chi_sono', 'cs_storia', 'ricordo'] as $k) if (isset($s[$k]) && is_string($s[$k])) { $n = strtr($s[$k], $sr); if ($n !== $s[$k]) { $s[$k] = $n; $sch = true; } }
        if ($sch) { update_option('ir_settings', $s); $ch = true; }
    }
    if ($ch && function_exists('ir_flush_cache')) ir_flush_cache();
}, 71);

/* =====================================================================
   4.26.168: Dizionario più ricco (anni, generazione, tante parole nuove).
   Le parole salvate nel pannello: quelle mai toccate da Andrea prendono la versione nuova,
   quelle che ha riscritto lui tengono il suo testo (con anni e generazione aggiunti),
   le sue parole in più restano in fondo, e le parole nuove si aggiungono.
   ===================================================================== */
add_action('init', function () {
    if (get_option('ir_v426168_diz_done')) return;
    update_option('ir_v426168_diz_done', 1, true);
    $tx = get_option('ir_texts', []);
    if (is_array($tx) && ($tx['dz_i'] ?? '') === 'Cassette, walkman, radio libere: le parole che chi è cresciuto negli anni ’80 e ’90 conosce a memoria, spiegate a chi è arrivato dopo. Per sorridere un po’ e capire meglio le canzoni di questo sito.') { unset($tx['dz_i']); update_option('ir_texts', $tx); }
    $s = get_option('ir_settings', []); $s = is_array($s) ? $s : [];
    $saved = trim((string) ($s['dizionario'] ?? ''));
    if ($saved === '') return; // si usa già il file nuovo
    $old = ['2381b7b42751a56718a4cc436273df00','7b21b9c00127b2ba201dd5142c800c62','b9ba95deae0b77c0ab188d4a659aaad7','23a316347688174bbff606ef99d01bad','d3295acc9a88b2de99354afbaf2115de','6d9398c5aedfdaf97df1c5f3a506c657','51439e797019f80d7207a32ff1e5d96b','e6436bafb7cf7757cd6e0882e38a75ad','08dfef7055865cd07e0ea5e1fd6da753','77d178a162e0cad8f63149a320d390f3','c3dd619a333fc8bbf70bf8e16e03dcf2','c754068787fbf03defe75783a64fefe3','5841301fb220011cba85997363095a6f','fb0bb94c272cc0124d30fd0607ea85f0','344213b6f1dd66f94c38ecf370937c96'];
    $key = "ir_diz_key";
    $mine = [];
    foreach (ir_diz_parse($saved) as $e) $mine[$key($e['w'])] = $e;
    $line = function ($e) { return $e['w'] . ' | ' . $e['ep'] . ' | ' . $e['d'] . ' | ' . ($e['gl'] !== '' ? $e['gl'] . ': ' : '') . $e['gt']; };
    $out = [];
    foreach (ir_diz_parse((string) @file_get_contents(IR_DIR . 'includes/dizionario.txt')) as $e) {
        $k = $key($e['w']);
        if (isset($mine[$k])) {
            $m = $mine[$k]; unset($mine[$k]);
            if (!in_array(md5(preg_replace('~\s+~u', ' ', $m['d'])), $old, true)) { // testo riscritto da Andrea: resta il suo
                $e['w'] = $m['w']; $e['d'] = $m['d'];
                if ($m['ep'] !== '') $e['ep'] = $m['ep'];
                if ($m['gt'] !== '') { $e['gl'] = $m['gl']; $e['gt'] = $m['gt']; }
            }
        }
        $out[] = $line($e);
    }
    foreach ($mine as $m) $out[] = $m['ep'] === '' && $m['gt'] === '' ? $m['w'] . ': ' . $m['d'] : $line($m); // parole aggiunte da Andrea
    $s['dizionario'] = implode("\n", $out);
    remove_all_filters('sanitize_option_ir_settings');
    update_option('ir_settings', $s);
    if (function_exists('ir_flush_cache')) ir_flush_cache();
}, 72);

/* 4.26.173: Dizionario, "da ragazza" → "da giovane" nell'introduzione (richiesta di Andrea), anche se il testo è salvato nel pannello. */
add_action('init', function () {
    if (get_option('ir_v426173_done')) return;
    update_option('ir_v426173_done', 1, true);
    $tx = get_option('ir_texts', []);
    if (is_array($tx) && isset($tx['dz_i']) && is_string($tx['dz_i'])) {
        $n = str_replace(['vissuta da ragazza', 'vissuta da ragazzo'], 'vissuta da giovane', $tx['dz_i']);
        if ($n !== $tx['dz_i']) { $tx['dz_i'] = $n; update_option('ir_texts', $tx); if (function_exists('ir_flush_cache')) ir_flush_cache(); }
    }
}, 73);

/* 4.26.180: Dizionario, le parole nuove (Yé-yé, Piper, Carosello, Mike Bongiorno, Commodore 64, modem…) si aggiungono in fondo
   anche dove le parole sono salvate nel pannello. Le parole che ci sono già non si toccano. */
add_action('init', function () {
    if (get_option('ir_v426180_diz_done')) return;
    update_option('ir_v426180_diz_done', 1, true);
    $s = get_option('ir_settings', []); $s = is_array($s) ? $s : [];
    $saved = trim((string) ($s['dizionario'] ?? ''));
    if ($saved === '' || !function_exists('ir_diz_parse')) return;
    $have = [];
    foreach (ir_diz_parse($saved) as $e) $have[ir_diz_key($e['w'])] = 1;
    $nuove = ['urlatori','yeye','piper','bikini','zampadelefante','carosello','rischiatutto','giochisenzafrontiere','portobello','televisoreatubocatodico','mikebongiorno','raffaellacarra','corrado','pippobaudo','claudiocecchetto','quellidellanotte','bimbumbam','drivein','colpogrosso','nonelarai','maidiregol','sarabanda','linobanfi','budspencereterencehill','stallone','tamarro','cabinatelefonica','fax','polaroid','salagiochi','cabinato','commodore64','amiga500','floppydisk','segamegadrive','gameboy','consolea3264bit','modem56k','chatircemsn']; // solo le parole nuove: quelle che Andrea ha cancellato dal sito non tornano
    $add = [];
    foreach (preg_split('~\r?\n~', (string) @file_get_contents(IR_DIR . 'includes/dizionario.txt')) as $line) {
        $p = ir_diz_parse($line); if (!$p) continue;
        $k = ir_diz_key($p[0]['w']);
        if (in_array($k, $nuove, true) && !isset($have[$k])) { $add[] = trim($line); $have[$k] = 1; }
    }
    if (!$add) return;
    $s['dizionario'] = $saved . "\n" . implode("\n", $add);
    remove_all_filters('sanitize_option_ir_settings');
    update_option('ir_settings', $s);
    if (function_exists('ir_flush_cache')) ir_flush_cache();
}, 74);

/* 4.26.183: Dizionario, personaggi (Totò, Eduardo, Sordi, Troisi, Pelé, Maradona…) e parole della Generazione Z:
   si aggiungono in fondo anche dove le parole sono salvate nel pannello; quelle già presenti o cancellate da Andrea non si toccano. */
add_action('init', function () {
    if (get_option('ir_v426183_diz_done')) return;
    update_option('ir_v426183_diz_done', 1, true);
    $s = get_option('ir_settings', []); $s = is_array($s) ? $s : [];
    $saved = trim((string) ($s['dizionario'] ?? ''));
    if ($saved === '' || !function_exists('ir_diz_parse')) return;
    $have = [];
    foreach (ir_diz_parse($saved) as $e) $have[ir_diz_key($e['w'])] = 1;
    $nuove = ['toto','eduardodefilippo','albertosordi','paolovillaggioefantozzi','massimotroisi','pele','diegoarmandomaradona','mundial82','vespa','zainoinvicta','cubodirubik','videoteca','cercapersone','tamagotchi','canzoniviabluetooth','lettoremp4','youtube','spotify','iphone','talentshow','disneychannel','winxegormiti','nintendodsewii','askfm','musically','loombandsefidgetspinner'];
    $add = [];
    foreach (preg_split('~\r?\n~', (string) @file_get_contents(IR_DIR . 'includes/dizionario.txt')) as $line) {
        $p = ir_diz_parse($line); if (!$p) continue;
        $k = ir_diz_key($p[0]['w']);
        if (in_array($k, $nuove, true) && !isset($have[$k])) { $add[] = trim($line); $have[$k] = 1; }
    }
    if (!$add) return;
    $s['dizionario'] = $saved . "\n" . implode("\n", $add);
    remove_all_filters('sanitize_option_ir_settings');
    update_option('ir_settings', $s);
    if (function_exists('ir_flush_cache')) ir_flush_cache();
}, 75);

/* 4.26.193: Dizionario, la grande lista di Andrea: TV, cinema, attori, sportivi, personaggi storici e oggetti di casa e di scuola.
   Come sempre si aggiungono in fondo solo le voci che mancano; quelle già presenti o cancellate da Andrea non si toccano. */
add_action('init', function () {
    if (get_option('ir_v426193_diz_done')) return;
    update_option('ir_v426193_diz_done', 1, true);
    $s = get_option('ir_settings', []); $s = is_array($s) ? $s : [];
    $saved = trim((string) ($s['dizionario'] ?? ''));
    if ($saved === '' || !function_exists('ir_diz_parse')) return;
    $have = [];
    foreach (ir_diz_parse($saved) as $e) $have[ir_diz_key($e['w'])] = 1;
    $nuove = [
        'canzonissima','studiouno','campanilesera','supergulp','fantastico','striscialanotizia','trltotalrequestlive','topofthepopsitalia',
        'grandefratello','zelig','ziotibiapictureshow','glisgorbions','dylandog','tex','topolino','merendineegelatiscomparsi','subbuteo',
        'calciobalilla','supersantos','swatch','lagear','drmartens','beverlyhills90210','twinpeaks','xfiles','crystalball','lalira','televideo',
        'fantaghiro','iltempodellemele','saporedimare','piccolibrividi','iragazzidella3ac','college','supercar','hazzard','megaloman','happydays',
        'arnold','macgyver','juniortv','ilwrestlingcondanpeterson','telegaribaldi','bigbabolbrooklynevigorsol','elasticoecampana','lapiovra',
        'sandokan','monopoli','lelencotelefonico','playstation','tuttoilcalciominutoperminuto','zecchinodoroetopogigio','festivaldisanremo',
        'casavianello','sabatoalcirco','90minuto','cartacarbone','centrinoalluncinetto','rullinoda24o36foto','telefonobigrigiosip','figurinealmuro',
        'latteriaesalumeria','moscaciecaestregacomandacolor','pagellaeregistrodiclasse','sussidiario','zoccolidilegno','cartolinaillustrata','flipper',
        'pierino','febbredacavallo','sophialoren','marcellomastroianni','ninomanfredi','gianmariavolonte','gigiproietti','tomasmilian','edwigefenech',
        'carloverdone','robertobenigni','diegoabatantuono','ornellamuti','renatopozzetto','silvioorlando','kimrossistuart','francoeciccio',
        'annamagnani','aldofabrizi','vittoriogassman','harrisonford','marlonbrando','paulnewman','clinteastwood','seanconnery','robertdeniro',
        'alpacino','merylstreep','arnoldschwarzenegger','tomcruise','michaeljfox','tomhanks','leonardodicaprio','bradpitt','johnnydepp','juliaroberts',
        'johancruijff','gigiriva','paolorossi','robertobaggio','ronaldoilfenomeno','ronaldinho','francescototti','alessandrodelpiero','ayrtonsenna',
        'nikilauda','michaelschumacher','valentinorossi','giacomoagostini','muhammadali','miketyson','michaeljordan','bjornborg','adrianopanatta',
        'rogerfederer','pietromennea','albertotomba','marcopantani','usainbolt','martinlutherking','johnfkennedy','nelsonmandela','michailgorbacev',
        'giovannipaoloii','padrepio','madreteresadicalcutta','margaretthatcher','barackobama','falconeeborsellino','aldomoroedenricoberlinguer',
        'sandropertini','ritalevimontalcini','neilarmstrongejurijgagarin','stevejobsebillgates','andywarhol','ladydiana'
    ];
    $add = [];
    foreach (preg_split('~\r?\n~', (string) @file_get_contents(IR_DIR . 'includes/dizionario.txt')) as $line) {
        $p = ir_diz_parse($line); if (!$p) continue;
        $k = ir_diz_key($p[0]['w']);
        if (in_array($k, $nuove, true) && !isset($have[$k])) { $add[] = trim($line); $have[$k] = 1; }
    }
    if (!$add) return;
    $s['dizionario'] = $saved . "\n" . implode("\n", $add);
    if (function_exists('ir_update_option_safe')) { ir_update_option_safe('ir_settings', $s); }
    else { remove_all_filters('sanitize_option_ir_settings'); update_option('ir_settings', $s); }
    if (function_exists('ir_flush_cache')) ir_flush_cache();
}, 76);

/* 4.26.193: nuovo racconto "C'era un tempo" (premessa di Andrea, le quattro generazioni, richiami alle voci nuove).
   Se il racconto salvato nel pannello è ancora quello della 4.26.180 (stesse parole), si torna al testo del plugin.
   Se Andrea lo aveva cambiato, la sua versione si mette da parte nell'opzione ir_diz_storia_prima e si usa il nuovo racconto, come ha chiesto. */
add_action('init', function () {
    if (get_option('ir_v426193_storia_done')) return;
    update_option('ir_v426193_storia_done', 1, true);
    $s = get_option('ir_settings', []); $s = is_array($s) ? $s : [];
    $saved = trim((string) ($s['diz_storia'] ?? ''));
    if ($saved === '') return;
    $plain = function ($h) { return trim(preg_replace('~\s+~u', ' ', html_entity_decode(wp_strip_all_tags((string) $h), ENT_QUOTES, 'UTF-8'))); };
    $new = (string) @file_get_contents(IR_DIR . 'includes/dizionario-storia.html');
    if ($new === '' || $plain($saved) === $plain($new)) return;
    if (md5($plain($saved)) !== '474c7920547aa0488c98ba22175f0d7c') update_option('ir_diz_storia_prima', $saved, false);
    $s['diz_storia'] = '';
    update_option('ir_settings', $s);
    if (function_exists('ir_flush_cache')) ir_flush_cache();
}, 77);

/* 4.26.195: il Dizionario diventa "Enciclopop" (scelta di Andrea). L'indirizzo della pagina resta lo stesso, così i vecchi link funzionano.
   Nei testi salvati: nome nel menu, titolo e link dalla Home cambiano se dicono ancora "dizionario"; l'introduzione cambia se è quella di prima.
   Il titolo della pagina di WordPress cambia se è ancora quello di prima. Il racconto torna al testo del plugin se è uguale a quello della 4.26.193. */
add_action('init', function () {
    if (get_option('ir_v426195_enc_done')) return;
    update_option('ir_v426195_enc_done', 1, true);
    $tx = get_option('ir_texts', []); $ch = false;
    if (is_array($tx)) {
        foreach (['dz_menu', 'dz_t', 'dz_link'] as $k) if (isset($tx[$k]) && is_string($tx[$k]) && stripos($tx[$k], 'dizionario') !== false) { unset($tx[$k]); $ch = true; }
        if (isset($tx['dz_i']) && is_string($tx['dz_i']) && strpos($tx['dz_i'], 'Juke-box, cassette, walkman, radio libere: le parole che chi c’era conosce a memoria') === 0) { unset($tx['dz_i']); $ch = true; }
        if ($ch) update_option('ir_texts', $tx);
    }
    $s = get_option('ir_settings', []);
    if (is_array($s)) {
        $saved = trim((string) ($s['diz_storia'] ?? ''));
        if ($saved !== '' && md5(trim(preg_replace('~\s+~u', ' ', html_entity_decode(wp_strip_all_tags($saved), ENT_QUOTES, 'UTF-8')))) === '3f912988bd8a0e6d268bcca01c593ffe') { $s['diz_storia'] = ''; update_option('ir_settings', $s); $ch = true; }
        $pid = !empty($s['diz_url']) ? url_to_postid((string) $s['diz_url']) : 0;
        if (!$pid) { $pg = get_page_by_path('dizionario-del-passato'); $pid = $pg ? $pg->ID : 0; }
        if ($pid && stripos((string) get_the_title($pid), 'dizionario') !== false) { wp_update_post(['ID' => $pid, 'post_title' => 'Enciclopop']); $ch = true; }
    }
    if ($ch && function_exists('ir_flush_cache')) ir_flush_cache();
}, 78);

/* 4.26.197: logo della web app senza il riquadro grigio (richiesta di Andrea). L'immagine scelta dal pannello era un JPG con lo sfondo:
   si passa al logo trasparente del plugin. L'indirizzo dell'immagine di prima resta in ir_app_icon_prima. */
add_action('init', function () {
    if (get_option('ir_v426197_logo_done')) return;
    update_option('ir_v426197_logo_done', 1, true);
    $s = get_option('ir_settings', []);
    if (!is_array($s) || empty($s['app_icon'])) return;
    update_option('ir_app_icon_prima', (string) $s['app_icon'], false);
    $s['app_icon'] = '';
    update_option('ir_settings', $s);
    delete_option('ir_app_icons');
    if (function_exists('ir_flush_cache')) ir_flush_cache();
}, 79);

/* 4.26.202: Enciclopop, i programmi TV chiesti da Andrea, le curiosità verificate (pappagallo di Portobello, Uan, Signor No…)
   e altre voci che mancavano (cartoni, oggetti, giochi). Come sempre si aggiungono in fondo solo le voci che mancano. */
add_action('init', function () {
    if (get_option('ir_v426202_diz_done')) return;
    update_option('ir_v426202_diz_done', 1, true);
    $s = get_option('ir_settings', []); $s = is_array($s) ? $s : [];
    $saved = trim((string) ($s['dizionario'] ?? ''));
    if ($saved === '' || !function_exists('ir_diz_parse')) return;
    $have = [];
    foreach (ir_diz_parse($saved) as $e) $have[ir_diz_key($e['w'])] = 1;
    $nuove = [
        'domenicain','quellicheilcalcio','ladomenicasportiva','ilprocessodellunedi','pressing','milleluci','scommettiamoche',
        'mauriziocostanzoshow','scherziaparte','lisoladeifamosi','cepostaperte','ilgiocodellecoppie','stranamore','okilprezzoegiusto',
        'beatotraledonne','furore','colpodifulmine','target','blob','mixer','chivuolesseremilionario','superquark','ciaodarwin','emilio',
        'ilbagaglino','macao','ilpappagallodiportobello','uan','cacaomeravigliao','ilpendolinodimauriziomosca','luomogattodisarabanda',
        'ilsignorno','lauricolarediambra','iltelegattone','albertomanzi','lasciaoraddoppia','indietrotutta','calimero','goldrake','heidi',
        'candycandy','ladyoscar','hollyebenji','lupiniii','ipuffi','cristinadavena','laschedinadeltotocalcio','fiat500','fiatunoepanda',
        'ciaopiaggio','barbieebigjim','pacman','tetris','nokia3310','mulinobianco','italia90','ilmurodiberlino','unmedicoinfamiglia',
        'carrambachesorpresa'
    ];
    $add = [];
    foreach (preg_split('~\r?\n~', (string) @file_get_contents(IR_DIR . 'includes/dizionario.txt')) as $line) {
        $p = ir_diz_parse($line); if (!$p) continue;
        $k = ir_diz_key($p[0]['w']);
        if (in_array($k, $nuove, true) && !isset($have[$k])) { $add[] = trim($line); $have[$k] = 1; }
    }
    if (!$add) return;
    $s['dizionario'] = $saved . "\n" . implode("\n", $add);
    if (function_exists('ir_update_option_safe')) { ir_update_option_safe('ir_settings', $s); }
    else { remove_all_filters('sanitize_option_ir_settings'); update_option('ir_settings', $s); }
    if (function_exists('ir_flush_cache')) ir_flush_cache();
}, 81);

/* 4.26.204: Enciclopop, gli sketch e le scene da film (Totò, Fantozzi, Amici miei, Banfi, Troisi e Benigni…). Solo le voci che mancano. */
add_action('init', function () {
    if (get_option('ir_v426204_diz_done')) return;
    update_option('ir_v426204_diz_done', 1, true);
    $s = get_option('ir_settings', []); $s = is_array($s) ? $s : [];
    $saved = trim((string) ($s['dizionario'] ?? ''));
    if ($saved === '' || !function_exists('ir_diz_parse')) return;
    $have = [];
    foreach (ir_diz_parse($saved) as $e) $have[ir_diz_key($e['w'])] = 1;
    $nuove = [
        // 4.26.204: queste quattro nella 4.26.202 non entravano (nomi spezzati nell'elenco)
        'colpodifulmine', 'albertomanzi', 'cristinadavena', 'italia90',
        'laletteraditotoepeppino',
        'totopeppinoeilvigile',
        'eiopago',
        'totoeilmilitareacuneo',
        'ilpernacchiodieduardo',
        'lasupercazzola',
        'lacorazzatakotiomkin',
        'ildottortomas',
        'unfiorino',
        'ricordatichedevimorire',
        'ilcorodeipompieri',
        'ifagioliditrinita',
        'iltrafficodipalermo',
        'lapubblicitadelwhisky',
        'ipromessisposideltrio'
    ];
    $add = [];
    foreach (preg_split('~\r?\n~', (string) @file_get_contents(IR_DIR . 'includes/dizionario.txt')) as $line) {
        $p = ir_diz_parse($line); if (!$p) continue;
        $k = ir_diz_key($p[0]['w']);
        if (in_array($k, $nuove, true) && !isset($have[$k])) { $add[] = trim($line); $have[$k] = 1; }
    }
    if (!$add) return;
    $s['dizionario'] = $saved . "\n" . implode("\n", $add);
    if (function_exists('ir_update_option_safe')) { ir_update_option_safe('ir_settings', $s); }
    else { remove_all_filters('sanitize_option_ir_settings'); update_option('ir_settings', $s); }
    if (function_exists('ir_flush_cache')) ir_flush_cache();
}, 82);

/* 4.26.205 (Andrea): le scene non hanno più una scheda a parte, stanno dentro la scheda dell'attore (Totò, Ugo Tognazzi, Lino Banfi…).
   Le 15 schede degli sketch si tolgono dall'elenco salvato; il video già scelto da Andrea e il testo, se l'ha cambiato, passano alla scena dell'attore.
   Si aggiungono le schede di Ugo Tognazzi e del Trio, se mancano. */
add_action('init', function () {
    if (get_option('ir_v426205_scene_done')) return;
    update_option('ir_v426205_scene_done', 1, true);
    if (!function_exists('ir_diz_parse') || !function_exists('ir_diz_key')) return;
    $s = get_option('ir_settings', []); $s = is_array($s) ? $s : [];
    $saved = (string) ($s['dizionario'] ?? '');
    $def = json_decode((string) @file_get_contents(IR_DIR . 'includes/diz-extra.json'), true); $def = is_array($def) ? $def : [];
    $opt = get_option('ir_diz_extra', null); $hadOpt = is_array($opt); $opt = $hadOpt ? $opt : [];
    $old = []; // vecchia scheda => chiave dell'attore
    foreach ($def as $ak => $e) foreach ((array) ($e['sc'] ?? []) as $sc) if (!empty($sc['k'])) $old[$sc['k']] = $ak;
    $keep = []; $txt = []; $have = [];
    foreach (preg_split('~\r?\n~', $saved) as $line) {
        $p = ir_diz_parse($line);
        if ($p) { $k = ir_diz_key($p[0]['w']); if (isset($old[$k])) { $txt[$k] = $p[0]['d']; continue; } $have[$k] = 1; }
        if (trim($line) !== '') $keep[] = $line;
    }
    $touch = [];
    foreach ($old as $ok => $ak) {
        $y = isset($opt[$ok]['y']) ? (string) $opt[$ok]['y'] : '';
        $sameTxt = true;
        foreach ((array) ($def[$ak]['sc'] ?? []) as $sc) if (($sc['k'] ?? '') === $ok && isset($txt[$ok]) && trim($txt[$ok]) !== '' && strpos((string) $sc['d'], trim($txt[$ok])) !== 0) $sameTxt = false;
        if ($y !== '' || !$sameTxt || isset($opt[$ak])) $touch[$ak][] = $ok;
        unset($opt[$ok]);
    }
    foreach ($touch as $ak => $oks) {
        $e = isset($opt[$ak]) && is_array($opt[$ak]) ? $opt[$ak] : (array) ($def[$ak] ?? []);
        if (empty($e['sc'])) $e['sc'] = (array) ($def[$ak]['sc'] ?? []);
        foreach ($e['sc'] as $i => $sc) {
            $ok = (string) ($sc['k'] ?? ''); if (!in_array($ok, $oks, true)) continue;
            $oldOpt = (array) ((get_option('ir_diz_extra', []) ?: [])[$ok] ?? []);
            if (!empty($oldOpt['y'])) $e['sc'][$i]['y'] = (string) $oldOpt['y'];
            if (isset($txt[$ok]) && trim($txt[$ok]) !== '' && strpos((string) $sc['d'], trim($txt[$ok])) !== 0) $e['sc'][$i]['d'] = trim($txt[$ok]);
        }
        $opt[$ak] = $e;
    }
    foreach (preg_split('~\r?\n~', (string) @file_get_contents(IR_DIR . 'includes/dizionario.txt')) as $line) {
        $p = ir_diz_parse($line); if (!$p) continue;
        $k = ir_diz_key($p[0]['w']);
        if (in_array($k, ['ugotognazzi', 'iltriomarchesinilopezesolenghi'], true) && !isset($have[$k])) { $keep[] = trim($line); $have[$k] = 1; }
    }
    if (trim($saved) !== '') {
        $s['dizionario'] = implode("\n", $keep);
        if (function_exists('ir_update_option_safe')) { ir_update_option_safe('ir_settings', $s); }
        else { remove_all_filters('sanitize_option_ir_settings'); update_option('ir_settings', $s); }
    }
    if ($hadOpt) update_option('ir_diz_extra', $opt, false);
    if (function_exists('ir_flush_cache')) ir_flush_cache();
}, 83);

/* 4.26.217 (Andrea: "perché se clicco su cinema e attori esce il videoregistratore"): temi corretti anche nelle schede già salvate dal sito */
add_action('init', function () {
    if (get_option('ir_v426217_temi_done')) return;
    update_option('ir_v426217_temi_done', 1, true);
    $opt = get_option('ir_diz_extra', null); if (!is_array($opt)) return;
    $fix = ['videoregistratore' => [['cinema'], []], 'videoteca' => [['cinema'], ['oggetti']], 'lalira' => [['storia'], []], 'tormentone' => [['pub'], []]];
    $ch = false;
    foreach ($fix as $k => $f) {
        if (!isset($opt[$k]['t']) || !is_array($opt[$k]['t'])) continue;
        $t = array_values(array_diff($opt[$k]['t'], $f[0]));
        foreach ($f[1] as $a) if (!in_array($a, $t, true)) $t[] = $a;
        if ($t !== $opt[$k]['t']) { $opt[$k]['t'] = $t; $ch = true; }
    }
    if ($ch) { update_option('ir_diz_extra', $opt, false); if (function_exists('ir_flush_cache')) ir_flush_cache(); }
}, 84);

/* 4.26.221 (Andrea, 23/12): 23 serie e programmi nuovi nell'Enciclopop, con la sigla scelta da lui (link incollati nel messaggio).
   Si aggiungono solo le voci che mancano; per le schede già modificate dal sito si mette solo il video, il resto resta com'è. */
add_action('init', function () {
    if (get_option('ir_v426221_diz_done')) return;
    update_option('ir_v426221_diz_done', 1, true);
    if (!function_exists('ir_diz_parse') || !function_exists('ir_diz_key')) return;
    $nuove = ['magnumpi', 'chips', 'visitors', 'ijefferson', 'ateam', 'lacasanellaprateria', 'startrek', 'babysitter', 'almanaccodelgiornodopo',
        'lincredibilehulk', 'starskyehutch', 'lunedifilm', 'domenicasprint', 'morkemindy', 'baywatch', 'friends', 'ilmaresciallorocca',
        'melroseplace', 'mrbean', 'sabrinavitadastrega', 'ottosottountetto', 'supervicky', 'thebennyhillshow'];
    $s = get_option('ir_settings', []); $s = is_array($s) ? $s : [];
    $saved = trim((string) ($s['dizionario'] ?? ''));
    if ($saved !== '') {
        $have = [];
        foreach (ir_diz_parse($saved) as $e) $have[ir_diz_key($e['w'])] = 1;
        $add = [];
        foreach (preg_split('~\r?\n~', (string) @file_get_contents(IR_DIR . 'includes/dizionario.txt')) as $line) {
            $p = ir_diz_parse($line); if (!$p) continue;
            $k = ir_diz_key($p[0]['w']);
            if (in_array($k, $nuove, true) && !isset($have[$k])) { $add[] = trim($line); $have[$k] = 1; }
        }
        if ($add) {
            $s['dizionario'] = $saved . "\n" . implode("\n", $add);
            if (function_exists('ir_update_option_safe')) { ir_update_option_safe('ir_settings', $s); }
            else { remove_all_filters('sanitize_option_ir_settings'); update_option('ir_settings', $s); }
        }
    }
    $opt = get_option('ir_diz_extra', null);
    if (is_array($opt)) {
        $def = json_decode((string) @file_get_contents(IR_DIR . 'includes/diz-extra.json'), true); $def = is_array($def) ? $def : [];
        $ch = false;
        foreach (array_merge($nuove, ['quellicheilcalcio']) as $k) {
            if (!isset($opt[$k]) || !is_array($opt[$k]) || empty($def[$k]['y'])) continue;
            $opt[$k]['y'] = (string) $def[$k]['y'];
            if (empty($opt[$k]['yk'])) $opt[$k]['yk'] = 'sigla';
            $ch = true;
        }
        if ($ch) update_option('ir_diz_extra', $opt, false);
    }
    if (function_exists('ir_flush_cache')) ir_flush_cache();
}, 85);

/* 4.26.222 (Andrea, 23/12): altre 14 serie, soap, telenovelas e quiz nell'Enciclopop, con la sigla scelta da lui (link incollati nel messaggio).
   Si aggiungono solo le voci che mancano; per le schede già modificate dal sito si mette solo il video, il resto resta com'è. */
add_action('init', function () {
    if (get_option('ir_v426222_diz_done')) return;
    update_option('ir_v426222_diz_done', 1, true);
    if (!function_exists('ir_diz_parse') || !function_exists('ir_diz_key')) return;
    $nuove = ['dallas', 'telemike', 'luomodaseimilionididollari', 'classediferro', 'sentieri', 'beautiful', 'unpostoalsole',
        'ancheiricchipiangono', 'topazio', 'micaela', 'manuela', 'passaparola', 'lafamigliaaddams', 'muppetshow'];
    $s = get_option('ir_settings', []); $s = is_array($s) ? $s : [];
    $saved = trim((string) ($s['dizionario'] ?? ''));
    if ($saved !== '') {
        $have = [];
        foreach (ir_diz_parse($saved) as $e) $have[ir_diz_key($e['w'])] = 1;
        $add = [];
        foreach (preg_split('~\r?\n~', (string) @file_get_contents(IR_DIR . 'includes/dizionario.txt')) as $line) {
            $p = ir_diz_parse($line); if (!$p) continue;
            $k = ir_diz_key($p[0]['w']);
            if (in_array($k, $nuove, true) && !isset($have[$k])) { $add[] = trim($line); $have[$k] = 1; }
        }
        if ($add) {
            $s['dizionario'] = $saved . "\n" . implode("\n", $add);
            if (function_exists('ir_update_option_safe')) { ir_update_option_safe('ir_settings', $s); }
            else { remove_all_filters('sanitize_option_ir_settings'); update_option('ir_settings', $s); }
        }
    }
    $opt = get_option('ir_diz_extra', null);
    if (is_array($opt)) {
        $def = json_decode((string) @file_get_contents(IR_DIR . 'includes/diz-extra.json'), true); $def = is_array($def) ? $def : [];
        $ch = false;
        foreach ($nuove as $k) {
            if (!isset($opt[$k]) || !is_array($opt[$k]) || empty($def[$k]['y'])) continue;
            $opt[$k]['y'] = (string) $def[$k]['y'];
            if (empty($opt[$k]['yk'])) $opt[$k]['yk'] = 'sigla';
            $ch = true;
        }
        if ($ch) update_option('ir_diz_extra', $opt, false);
    }
    if (function_exists('ir_flush_cache')) ir_flush_cache();
}, 86);

/* 4.26.237 (Andrea, 26/12): tolto il Muro dei ricordi. I vecchi messaggi restano salvati; il contenitore non accetta più commenti,
   la scritta "nessun risultato" della ricerca non rimanda più al Muro (se era stata salvata dal pannello) e la data della Privacy si aggiorna. */
add_action('init', function () {
    if (get_option('ir_v426237_muro_done')) return;
    update_option('ir_v426237_muro_done', 1, true);
    $id = (int) get_option('ir_muro_id');
    if ($id && get_post_type($id) === 'ir_muro') wp_update_post(['ID' => $id, 'comment_status' => 'closed', 'ping_status' => 'closed']);
    $tx = get_option('ir_texts', []);
    if (is_array($tx) && isset($tx['sr_none']) && stripos((string) $tx['sr_none'], 'muro') !== false) { unset($tx['sr_none']); update_option('ir_texts', $tx); }
    update_option('ir_privacy_time', time());
    if (function_exists('ir_flush_cache')) ir_flush_cache();
}, 87);
