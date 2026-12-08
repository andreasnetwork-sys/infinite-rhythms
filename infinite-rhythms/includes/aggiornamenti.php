<?php
/* =====================================================================
   4.26.32 — 🔄 AGGIORNAMENTI SENZA ZIP
   Il plugin controlla da solo se c'è una versione nuova, leggendo un piccolo file "aggiornamento.json"
   (per esempio su GitHub). Se c'è, WordPress mostra il solito "Aggiorna ora" in Plugin, e Andrea non deve più
   scaricare e caricare lo zip. Nessuna password del sito esce dal sito: è il sito che va a prendere l'aggiornamento.

   Formato del file:  {"version":"4.26.33","package":"https://…/infinite-rhythms-4.26.33.zip","notes":"Cosa cambia"}
   Impostazioni nella pagina "🔄 Aggiornamenti" del menu Infinite Rhythms:
   - ir_upd_url   = indirizzo del file aggiornamento.json (vuoto = controllo spento)
   - ir_upd_token = codice di accesso di GitHub, solo se l'archivio è privato (facoltativo)
   ===================================================================== */
if (!defined('ABSPATH')) exit;

function ir_upd_base() { return plugin_basename(IR_FILE); }

/** Legge il file aggiornamento.json (tenuto in memoria 6 ore; $fresh = rileggi subito). */
function ir_upd_info($fresh = false) {
    $url = trim((string) get_option('ir_upd_url', ''));
    if ($url === '' || !wp_http_validate_url($url)) return null;
    if (!$fresh) { $c = get_transient('ir_upd_info'); if (is_array($c)) return $c ?: null; }
    // 4.26.59: raw.githubusercontent.com tiene il file in memoria fino a 5 minuti. Per trovare SUBITO la versione nuova
    // il file si legge dall'API di GitHub (sempre aggiornata); se l'API non risponde si torna all'indirizzo normale.
    $r = null;
    if (preg_match('~^https://raw\.githubusercontent\.com/([^/]+)/([^/]+)/(?:refs/heads/)?([^/]+)/(.+)$~', strtok($url, '?'), $m)) {
        $api = 'https://api.github.com/repos/' . $m[1] . '/' . $m[2] . '/contents/' . $m[4] . '?ref=' . rawurlencode($m[3]);
        $r = wp_remote_get($api, ['timeout' => 12, 'headers' => ['Accept' => 'application/vnd.github.raw', 'User-Agent' => 'Infinite-Rhythms-Plugin', 'Cache-Control' => 'no-cache']]);
        if (is_wp_error($r) || wp_remote_retrieve_response_code($r) !== 200) $r = null;
    }
    if (!$r) $r = wp_remote_get(add_query_arg('t', time(), $url), ['timeout' => 12, 'headers' => ['Cache-Control' => 'no-cache']]);
    $info = [];
    if (!is_wp_error($r) && wp_remote_retrieve_response_code($r) === 200) {
        $j = json_decode(wp_remote_retrieve_body($r), true);
        if (is_array($j) && !empty($j['version']) && !empty($j['package']) && preg_match('~^\d+(\.\d+)*$~', $j['version']) && wp_http_validate_url($j['package'])) {
            $info = ['version' => $j['version'], 'package' => $j['package'], 'notes' => (string) ($j['notes'] ?? '')];
        }
    }
    update_option('ir_upd_last', ['t' => time(), 'ok' => (bool) $info, 'err' => is_wp_error($r) ? $r->get_error_message() : (string) wp_remote_retrieve_response_code($r)], false);
    set_transient('ir_upd_info', $info, $info ? 6 * HOUR_IN_SECONDS : HOUR_IN_SECONDS);
    return $info ?: null;
}

/** Dice a WordPress che c'è una versione nuova del plugin. */
add_filter('pre_set_site_transient_update_plugins', function ($tr) {
    if (!is_object($tr)) return $tr;
    $info = ir_upd_info();
    $base = ir_upd_base();
    if ($info && version_compare($info['version'], IR_VER, '>')) {
        $tr->response[$base] = (object) [
            'id' => $base, 'slug' => 'infinite-rhythms', 'plugin' => $base,
            'new_version' => $info['version'], 'package' => $info['package'],
            'url' => home_url('/'), 'icons' => [], 'banners' => [], 'tested' => get_bloginfo('version'), 'requires_php' => '7.4',
        ];
        unset($tr->no_update[$base]);
    } elseif ($info) {
        $tr->no_update[$base] = (object) ['id' => $base, 'slug' => 'infinite-rhythms', 'plugin' => $base, 'new_version' => IR_VER, 'package' => '', 'url' => home_url('/')];
    }
    return $tr;
});

/** Finestra "Visualizza i dettagli" con le novità. */
add_filter('plugins_api', function ($res, $action, $args) {
    if ($action !== 'plugin_information' || empty($args->slug) || $args->slug !== 'infinite-rhythms') return $res;
    $info = ir_upd_info();
    if (!$info) return $res;
    return (object) [
        'name' => 'Infinite Rhythms', 'slug' => 'infinite-rhythms', 'version' => $info['version'], 'author' => 'Andrea',
        'download_link' => $info['package'], 'requires_php' => '7.4',
        'sections' => ['changelog' => $info['notes'] !== '' ? wpautop(esc_html($info['notes'])) : '<p>Nuova versione del plugin.</p>'],
    ];
}, 10, 3);

/** Archivio privato di GitHub: aggiunge il codice di accesso solo alle richieste verso GitHub. */
add_filter('http_request_args', function ($args, $url) {
    $tok = trim((string) get_option('ir_upd_token', ''));
    if ($tok === '') return $args;
    $host = (string) wp_parse_url($url, PHP_URL_HOST);
    if (in_array($host, ['raw.githubusercontent.com', 'api.github.com'], true)) {
        $args['headers'] = (array) ($args['headers'] ?? []);
        $args['headers']['Authorization'] = 'token ' . $tok;
        if ($host === 'api.github.com' && strpos($url, '/releases/assets/') !== false) $args['headers']['Accept'] = 'application/octet-stream';
    }
    return $args;
}, 10, 2);

/** Dopo l'aggiornamento la cartella deve restare "infinite-rhythms" anche se lo zip ha un altro nome dentro. */
add_filter('upgrader_source_selection', function ($source, $remote, $upgrader, $extra = []) {
    if (empty($extra['plugin']) || $extra['plugin'] !== ir_upd_base()) return $source;
    $want = trailingslashit($remote) . 'infinite-rhythms/';
    if (untrailingslashit($source) === untrailingslashit($want)) return $source;
    global $wp_filesystem;
    if ($wp_filesystem && $wp_filesystem->move($source, $want, true)) return $want;
    return $source;
}, 10, 4);

/* ---------- pagina "🔄 Aggiornamenti" ---------- */
add_action('admin_menu', function () {
    add_submenu_page('infinite-rhythms', 'Aggiornamenti del plugin', '🔄 Aggiornamenti', 'update_plugins', 'ir-aggiornamenti', 'ir_upd_page');
}, 30);

function ir_upd_page() {
    if (!current_user_can('update_plugins')) return;
    $msg = '';
    if (isset($_POST['ir_upd_save']) && check_admin_referer('ir_upd')) {
        update_option('ir_upd_url', esc_url_raw(trim(wp_unslash($_POST['ir_upd_url'] ?? ''))), false);
        $tok = trim(sanitize_text_field(wp_unslash($_POST['ir_upd_token'] ?? '')));
        if ($tok === '-') delete_option('ir_upd_token'); elseif ($tok !== '') update_option('ir_upd_token', $tok, false);
        $msg = 'Salvato.';
    }
    if ((isset($_POST['ir_upd_save']) || isset($_POST['ir_upd_now'])) && check_admin_referer('ir_upd')) {
        delete_transient('ir_upd_info'); delete_site_transient('update_plugins');
        ir_upd_info(true);
        if (function_exists('wp_update_plugins')) wp_update_plugins();
        $msg .= ' Controllo fatto.';
    }
    $url = (string) get_option('ir_upd_url', '');
    $has_tok = (string) get_option('ir_upd_token', '') !== '';
    $info = $url ? ir_upd_info() : null;
    $last = (array) get_option('ir_upd_last', []);
    $auto = in_array(ir_upd_base(), (array) get_site_option('auto_update_plugins', []), true);
    echo '<div class="wrap"><h1>🔄 Aggiornamenti del plugin</h1>';
    if ($msg) echo '<div class="notice notice-success"><p>' . esc_html(trim($msg)) . '</p></div>';
    echo '<p style="font-size:15px;max-width:720px">Versione installata: <strong>' . esc_html(IR_VER) . '</strong>. ';
    if (!$url) echo 'Il controllo degli aggiornamenti è <strong>spento</strong>: incolla qui sotto l’indirizzo che ti ha dato Claude.';
    elseif ($info && version_compare($info['version'], IR_VER, '>')) echo '<strong style="color:#b32d2e">C’è la versione ' . esc_html($info['version']) . '.</strong> <a class="button button-primary" href="' . esc_url(admin_url('plugins.php')) . '">Vai ad aggiornare</a>';
    elseif ($info) echo '✅ Hai già l’ultima versione.';
    else echo '⚠ Non riesco a leggere il file degli aggiornamenti' . (!empty($last['err']) ? ' (risposta: ' . esc_html($last['err']) . ')' : '') . '.';
    echo '</p>';
    if (!empty($last['t'])) echo '<p style="color:#646970">Ultimo controllo: ' . esc_html(wp_date('j F Y, H:i', (int) $last['t'])) /* 4.26.33: ora col fuso del sito */ . '</p>';
    echo '<form method="post" style="max-width:720px">';
    wp_nonce_field('ir_upd');
    echo '<p><label><strong>Indirizzo del file degli aggiornamenti</strong><br><input type="url" name="ir_upd_url" value="' . esc_attr($url) . '" style="width:100%;font-size:15px;padding:8px" placeholder="https://raw.githubusercontent.com/…/aggiornamento.json"></label></p>';
    echo '<p><label><strong>Codice di accesso di GitHub</strong> (solo se l’archivio è privato)<br><input type="password" name="ir_upd_token" value="" autocomplete="off" style="width:100%;font-size:15px;padding:8px" placeholder="' . ($has_tok ? '•••••• salvato (scrivi - per toglierlo)' : 'lascia vuoto se l’archivio è pubblico') . '"></label></p>';
    echo '<p><button class="button button-primary button-large" name="ir_upd_save" value="1">💾 Salva e controlla</button> <button class="button button-large" name="ir_upd_now" value="1">🔎 Controlla adesso</button></p></form>';
    echo '<div style="max-width:720px;background:#fff;border:1px solid #dcdcde;border-radius:8px;padding:12px 16px;margin-top:18px"><h2 style="margin-top:0">Come funziona</h2><ol style="font-size:14px;line-height:1.6">'
        . '<li>Quando Claude prepara una versione nuova, la carica nell’archivio. Il sito controlla da solo un paio di volte al giorno (o subito con “Controlla adesso”).</li>'
        . '<li>In <a href="' . esc_url(admin_url('plugins.php')) . '">Plugin</a> compare “È disponibile una nuova versione di Infinite Rhythms” → premi <strong>Aggiorna ora</strong>. Niente zip.</li>'
        . '<li>Prima degli aggiornamenti grandi fai comunque un backup con UpdraftPlus.</li>'
        . '<li>Aggiornamento automatico: ' . ($auto ? '<strong>acceso</strong>' : 'spento') . '. Si accende o spegne in Plugin, con il link “Abilita aggiornamenti automatici” accanto a Infinite Rhythms.</li></ol></div>';
    if ($info && $info['notes'] !== '') echo '<h2>Novità della ' . esc_html($info['version']) . '</h2><div style="max-width:720px">' . wpautop(esc_html($info['notes'])) . '</div>';
    echo '</div>';
}
