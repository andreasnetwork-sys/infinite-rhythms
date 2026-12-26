<?php
/**
 * Plugin Name: Infinite Rhythms
 * Description: Le pagine musicali di Infinite Rhythms in stile anni '80: le canzoni che hanno segnato ogni decennio, scelte una per una, player YouTube, curiosità e contatore visite. I brani si gestiscono dal menu "Brani musicali", senza toccare il codice.
 * Version: 4.26.250
 * Author: Andrea
 * Requires at least: 5.8
 * Requires PHP: 7.4
 * Text Domain: infinite-rhythms
 */

if (!defined('ABSPATH')) exit;

define('IR_VER', '4.26.250');
define('IR_FILE', __FILE__);
define('IR_DIR', plugin_dir_path(__FILE__));
define('IR_URL', plugin_dir_url(__FILE__));

require_once IR_DIR . 'includes/salva-sicuro.php'; // 4.26.192: il database di Andrea rifiutava alcuni caratteri
require_once IR_DIR . 'includes/config.php';
require_once IR_DIR . 'includes/admin.php';
require_once IR_DIR . 'includes/render.php';
require_once IR_DIR . 'includes/migrate.php';
require_once IR_DIR . 'includes/fonts.php';
require_once IR_DIR . 'includes/app.php';
require_once IR_DIR . 'includes/anni.php';
require_once IR_DIR . 'includes/artisti.php';
require_once IR_DIR . 'includes/biografie.php';
require_once IR_DIR . 'includes/social.php';
require_once IR_DIR . 'includes/seo.php';
require_once IR_DIR . 'includes/google.php'; // 4.26.228: codice di Search Console e controllo per Google
require_once IR_DIR . 'includes/canzone.php'; // 4.26.244: una pagina per ogni canzone
require_once IR_DIR . 'includes/editor.php';
require_once IR_DIR . 'includes/menu.php';
require_once IR_DIR . 'includes/ai-bulk.php';
require_once IR_DIR . 'includes/schede-pulite.php';
require_once IR_DIR . 'includes/riordina.php';
require_once IR_DIR . 'includes/export.php';
require_once IR_DIR . 'includes/import.php';
require_once IR_DIR . 'includes/video-bulk.php';
require_once IR_DIR . 'includes/controlla-video.php';
require_once IR_DIR . 'includes/sfondi.php';
require_once IR_DIR . 'includes/giochi.php';
require_once IR_DIR . 'includes/fuga.php'; // 4.26.196: gioco "Fuga dagli anni '80"
require_once IR_DIR . 'includes/usati.php'; // 4.26.232: gioco "Quanti ne hai usati" (usa funzioni di fuga.php)
require_once IR_DIR . 'includes/festa.php'; // 4.26.218: gioco "La festa in garage" (usa funzioni di fuga.php)
require_once IR_DIR . 'includes/quegli-anni.php'; // 4.26.199: Home, "Tutto di quegli anni"
require_once IR_DIR . 'includes/correzioni.php';
require_once IR_DIR . 'includes/pulizia.php';
require_once IR_DIR . 'includes/dedica.php';
require_once IR_DIR . 'includes/house80.php';
require_once IR_DIR . 'includes/completa.php';
require_once IR_DIR . 'includes/canale.php';
require_once IR_DIR . 'includes/playlist.php';
require_once IR_DIR . 'includes/leggero.php';
require_once IR_DIR . 'includes/aggiornamenti.php';
require_once IR_DIR . 'includes/brano-giorno.php';
require_once IR_DIR . 'includes/auto.php';
require_once IR_DIR . 'includes/live-raccolte.php';
require_once IR_DIR . 'includes/separa.php';
require_once IR_DIR . 'includes/maiuscole.php';
require_once IR_DIR . 'includes/modifica-sito.php'; // 4.26.167: ✏ modifica i brani dal sito (solo amministratore)
require_once IR_DIR . 'includes/copertine.php';
require_once IR_DIR . 'includes/menu-ordine.php';
require_once IR_DIR . 'includes/commenti.php';
require_once IR_DIR . 'includes/brevi.php';
require_once IR_DIR . 'includes/app-pagina.php'; // 4.26.250: infiniterhythms.it/app, la pagina per installare la web app
require_once IR_DIR . 'includes/shorts.php';
require_once IR_DIR . 'includes/short-testi.php'; // 4.26.246: descrizione e primo commento pronti per gli Shorts
require_once IR_DIR . 'includes/controllo-2412.php';
require_once IR_DIR . 'includes/bio-brevi.php'; // 4.26.242: biografie brevi per gli artisti nascosti
require_once IR_DIR . 'includes/bio-controllo.php'; // 4.26.238: biografie con testo o foto di un altro artista

/* ---------- tipo di contenuto "Brano" ---------- */
add_action('init', function () {
    register_post_type('ir_brano', [
        'labels' => [
            'name' => 'Brani', 'singular_name' => 'Brano', 'menu_name' => 'Brani musicali',
            'all_items' => 'Tutti i brani', 'add_new' => 'Aggiungi brano', 'add_new_item' => 'Aggiungi un nuovo brano',
            'edit_item' => 'Modifica brano', 'new_item' => 'Nuovo brano', 'view_item' => 'Vedi brano',
            'search_items' => 'Cerca brani', 'not_found' => 'Nessun brano trovato', 'not_found_in_trash' => 'Nessun brano nel cestino',
        ],
        'public' => false, 'show_ui' => true, 'show_in_menu' => 'infinite-rhythms', 'show_in_rest' => false,
        'menu_icon' => 'dashicons-format-audio', 'menu_position' => 21,
        'supports' => ['title'], 'capability_type' => 'post', 'map_meta_cap' => true,
    ]);
});

/* ---------- shortcode ---------- */
add_shortcode('infinite_rhythms', 'ir_shortcode');
add_shortcode('infinite_rhythms_privacy', function () { return ir_render_privacy(); });
add_shortcode('infinite_rhythms_dizionario', function () { return ir_render_dizionario(); });
add_shortcode('infinite_rhythms_anni', function () { return ir_render_anni(); });
add_shortcode('infinite_rhythms_chisono', function () { return ir_render_chisono(); });
function ir_shortcode($atts) {
    if ($cz = ir_cz_cur()) return ir_render_canzone($cz); // /canzone/…: la pagina di una canzone dentro quella del genere
    $a = shortcode_atts(['pagina' => '', 'genere' => ''], $atts, 'infinite_rhythms');
    $key = sanitize_key($a['genere'] ? $a['genere'] : ($a['pagina'] ? $a['pagina'] : 'home'));
    $page = ir_page($key);
    if (!$page && ($lg = ir_legacy_pages()) && isset($lg[$key]) && ($lg[$key]['to'] ?? '') !== 'home' && ir_page($lg[$key]['to'])) { // vecchia cassetta di un decennio
        if (!empty($lg[$key]['dec'])) $_GET['dec'] = $lg[$key]['dec'];
        $key = $lg[$key]['to']; $page = ir_page($key);
    }
    if (!$page && $key === 'home') return ir_render_home();
    if (!$page) return '<p><strong>Infinite Rhythms:</strong> la pagina "' . esc_html($key) . '" non esiste. Controlla in Brani musicali → Impostazioni e guida.</p>';
    if ($page['tipo'] === 'home') return ir_render_home($page);
    if ($page['tipo'] === 'raccolta') return ir_render_collection($key);
    return ir_render_chart($key);
}

/* ---------- contatore visite (nessun dato personale: solo numeri) ---------- */
add_action('wp_ajax_ir_hit', 'ir_hit');
add_action('wp_ajax_nopriv_ir_hit', 'ir_hit');
function ir_hit() {
    nocache_headers();
    $c = get_option('ir_counter', []);
    $c = array_merge(['total' => 0, 'views' => 0, 'day' => '', 'today' => 0], is_array($c) ? $c : []);
    $ua = isset($_SERVER['HTTP_USER_AGENT']) ? strtolower((string) $_SERVER['HTTP_USER_AGENT']) : '';
    $bot = $ua === '' || preg_match('/bot|crawl|spider|slurp|facebookexternalhit|preview|headless/', $ua);
    $day = current_time('Y-m-d');
    if ($c['day'] !== $day) { $c['day'] = $day; $c['today'] = 0; }
    $mine = is_user_logged_in() && current_user_can('edit_posts'); // 4.25.5: le tue visite da amministratore non contano
    if (!$bot && !$mine) {
        $nuovo = !empty($_POST['nuovo']);
        if ($nuovo) { $c['total']++; $c['today']++; }
        $c['views']++;
        update_option('ir_counter', $c, false);
        // storico giorno per giorno (visitatori e pagine viste) e pagine più viste: solo numeri, nessun dato personale
        $st = get_option('ir_stats', []); if (!is_array($st)) $st = [];
        $d = isset($st[$day]) && is_array($st[$day]) ? $st[$day] : [0, 0];
        if ($nuovo) $d[0]++; $d[1]++; $st[$day] = $d;
        if (count($st) > 400) { ksort($st); $st = array_slice($st, -400, null, true); }
        update_option('ir_stats', $st, false);
        $path = isset($_POST['pagina']) ? substr(preg_replace('~[^A-Za-z0-9/_\-.]~', '', (string) $_POST['pagina']), 0, 90) : '';
        if ($path !== '') {
            $pg = get_option('ir_stats_pages', []); if (!is_array($pg)) $pg = [];
            $pg[$path] = (int) ($pg[$path] ?? 0) + 1;
            if (count($pg) > 150) { arsort($pg); $pg = array_slice($pg, 0, 100, true); }
            update_option('ir_stats_pages', $pg, false);
        }
    }
    $s = ir_settings();
    wp_send_json(['totale' => (int) $c['total'] + (int) $s['counter_start'], 'oggi' => (int) $c['today'], 'pagine' => (int) $c['views'] + (int) $s['counter_start']]);
}

/* ---------- curiosità caricata su richiesta (home) ---------- */
add_action('wp_ajax_ir_cur', 'ir_cur');
add_action('wp_ajax_nopriv_ir_cur', 'ir_cur');
function ir_cur() {
    $id = (int) ($_POST['id'] ?? 0);
    $p = $id ? get_post($id) : null;
    if (!$p || $p->post_type !== 'ir_brano' || $p->post_status !== 'publish' || (function_exists('ir_no_cur') && ir_no_cur(get_post_meta($id, '_ir_genere', true)))) wp_send_json(['c' => '']);
    wp_send_json(['c' => (string) get_post_meta($id, '_ir_curiosita', true), 'e' => (string) get_post_meta($id, '_ir_emozione', true), 'o' => (string) get_post_meta($id, '_ir_oggi', true)]);
}

/* ---------- memoria dei brani: si svuota quando modifichi un brano ---------- */
function ir_flush_cache() { update_option('ir_cache_ver', (int) get_option('ir_cache_ver', 1) + 1, true); }
add_action('save_post_ir_brano', 'ir_flush_cache', 20);
add_action('update_option_ir_pages', 'ir_flush_cache');
add_action('add_option_ir_pages', 'ir_flush_cache');
add_action('before_delete_post', function ($id) { if (in_array(get_post_type($id), ['ir_brano', 'ir_artista'], true)) ir_flush_cache(); });
add_action('trashed_post', function ($id) { if (in_array(get_post_type($id), ['ir_brano', 'ir_artista'], true)) ir_flush_cache(); });
add_action('untrashed_post', function ($id) { if (in_array(get_post_type($id), ['ir_brano', 'ir_artista'], true)) ir_flush_cache(); });
foreach (['added_post_meta', 'updated_post_meta'] as $irh) add_action($irh, function ($mid, $id, $k) { if ($k === '_ir_alias') ir_flush_cache(); }, 10, 3); // 4.26.149: soprannomi degli artisti (mappa delle biografie)

/* ---------- link "Impostazioni" nella lista plugin ---------- */
add_filter('plugin_action_links_' . plugin_basename(__FILE__), function ($links) {
    array_unshift($links, '<a href="' . esc_url(admin_url('admin.php?page=ir-impostazioni')) . '">Impostazioni e guida</a>');
    return $links;
});
