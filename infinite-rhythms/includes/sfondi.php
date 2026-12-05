<?php
/**
 * Infinite Rhythms — sfondi ottimizzati in automatico (4.26.12, richiesta di Andrea).
 * Quando una foto della libreria di WordPress viene usata come sfondo (pagine, decenni, Amarcord, Dizionario,
 * Chi sono, Privacy, anni), al salvataggio il plugin ne prepara copie leggere: 640, 1024, 1600 e 1920 pixel di larghezza
 * (mai più grandi dell'originale), in WebP se il server lo sa fare, altrimenti JPEG. L'originale non si tocca.
 * Le copie stanno in wp-content/uploads/ir-sfondi/, l'elenco nell'opzione ir_bg_opt (chiave = md5 dell'indirizzo).
 * Le foto di Pexels o di altri siti restano come sono (Pexels le ridimensiona già da solo).
 */
if (!defined('ABSPATH')) exit;

const IR_BG_WIDTHS = [640, 1024, 1600, 1920];

/** Tutti gli indirizzi usati come sfondo nel sito. */
function ir_bg_all_urls() {
    $u = [];
    foreach ((array) get_option('ir_pages', []) as $p) {
        if (!is_array($p)) continue;
        foreach (['bg', 'bg_m'] as $f) if (!empty($p[$f])) $u[] = (string) $p[$f];
        foreach ((array) ($p['dec_data'] ?? []) as $d) if (is_array($d)) foreach (['bg', 'bg_m'] as $f) if (!empty($d[$f])) $u[] = (string) $d[$f];
    }
    $s = (array) get_option('ir_settings', []);
    foreach (['bg_anni', 'bg_diz', 'bg_cs', 'bg_privacy', 'bg_anni_m', 'bg_diz_m', 'bg_cs_m', 'bg_privacy_m', 'bg_gq', 'bg_gq_m'] as $k) if (!empty($s[$k])) $u[] = (string) $s[$k];
    foreach ((array) ($s['anni_info'] ?? []) as $i) if (is_array($i) && !empty($i['bg'])) $u[] = (string) $i['bg'];
    return array_values(array_unique(array_filter($u)));
}

/** Percorso del file sul server, se l'indirizzo è una foto caricata nella libreria del sito. */
function ir_bg_local_path($url) {
    $up = wp_upload_dir();
    $base = (string) $up['baseurl']; $dir = (string) $up['basedir'];
    $clean = preg_replace('~[?#].*$~', '', (string) $url);
    $alts = [$base, set_url_scheme($base, 'http'), set_url_scheme($base, 'https')];
    foreach ($alts as $b) {
        if ($b !== '' && strpos($clean, $b . '/') === 0) {
            $rel = substr($clean, strlen($b));
            if (strpos($rel, '..') !== false || strpos($rel, '/ir-sfondi/') === 0) return '';
            $path = $dir . $rel;
            return is_file($path) && preg_match('~\.(jpe?g|png|webp|gif)$~i', $path) ? $path : '';
        }
    }
    return '';
}

/** Prepara le copie leggere di una foto (se non ci sono già). Restituisce la voce dell'elenco o null. */
function ir_bg_optimize($url, $force = false) {
    $key = md5((string) $url);
    $map = get_option('ir_bg_opt', []); $map = is_array($map) ? $map : [];
    $path = ir_bg_local_path($url);
    if ($path === '') return null;
    $mtime = (int) @filemtime($path);
    if (!$force && isset($map[$key]) && (int) ($map[$key]['mt'] ?? 0) === $mtime) return $map[$key];
    if (!function_exists('wp_get_image_editor')) require_once ABSPATH . 'wp-admin/includes/image.php';
    @set_time_limit(120);
    $up = wp_upload_dir();
    $dir = trailingslashit($up['basedir']) . 'ir-sfondi'; $burl = trailingslashit($up['baseurl']) . 'ir-sfondi';
    if (!wp_mkdir_p($dir)) return null;
    $webp = function_exists('wp_image_editor_supports') && wp_image_editor_supports(['mime_type' => 'image/webp']);
    $ext = $webp ? 'webp' : 'jpg'; $mime = $webp ? 'image/webp' : 'image/jpeg';
    $probe = wp_get_image_editor($path);
    if (is_wp_error($probe)) return null;
    $size = $probe->get_size(); $ow = (int) ($size['width'] ?? 0);
    if ($ow < 50) return null;
    $set = [];
    foreach (IR_BG_WIDTHS as $w) {
        if ($w > $ow && $set) break; // non si ingrandisce: l'ultima copia ha la larghezza dell'originale
        $tw = min($w, $ow);
        $ed = wp_get_image_editor($path);
        if (is_wp_error($ed)) continue;
        if ($tw < $ow) $ed->resize($tw, null, false);
        $ed->set_quality($webp ? 72 : 76);
        $file = $dir . '/' . $key . '-' . $tw . '.' . $ext;
        $r = $ed->save($file, $mime);
        if (is_wp_error($r) || empty($r['path'])) continue;
        $set[$tw] = $burl . '/' . basename($r['path']);
        if ($tw >= $ow) break;
    }
    if (!$set) return null;
    ksort($set);
    $big = end($set); $bigFile = $dir . '/' . basename($big);
    $entry = ['url' => (string) $url, 'mt' => $mtime, 'set' => $set, 'kb0' => (int) round(@filesize($path) / 1024), 'kb1' => (int) round(@filesize($bigFile) / 1024), 'ext' => $ext];
    $map[$key] = $entry;
    update_option('ir_bg_opt', $map, false);
    return $entry;
}

/** Ottimizza tutti gli sfondi del sito (solo quelli nuovi o cambiati). Restituisce l'elenco di quelli fatti adesso. */
function ir_bg_optimize_all() {
    $done = [];
    $map = get_option('ir_bg_opt', []); $map = is_array($map) ? $map : [];
    foreach (ir_bg_all_urls() as $u) {
        $k = md5($u); $path = ir_bg_local_path($u);
        if ($path === '') continue;
        if (isset($map[$k]) && (int) ($map[$k]['mt'] ?? 0) === (int) @filemtime($path)) continue;
        $e = ir_bg_optimize($u);
        if ($e) $done[] = $e;
    }
    if ($done && function_exists('ir_flush_cache')) ir_flush_cache();
    return $done;
}

/** Copie leggere di una foto già preparate (o null). */
function ir_bg_opt_entry($url) {
    static $map = null;
    if ($map === null) { $map = get_option('ir_bg_opt', []); $map = is_array($map) ? $map : []; }
    $k = md5((string) $url);
    return isset($map[$k]['set']) && $map[$k]['set'] ? $map[$k] : null;
}

/* dopo ogni salvataggio delle impostazioni: le foto nuove vengono preparate subito (prima di tornare alla pagina),
   e in alto compare il resoconto */
function ir_bg_after_save() {
    $done = ir_bg_optimize_all();
    if (!$done) return;
    $k = 'ir_bg_opt_msg_' . get_current_user_id();
    $old = get_transient($k); $old = is_array($old) ? $old : [];
    set_transient($k, array_merge($old, $done), 300);
}
add_action('update_option_ir_pages', 'ir_bg_after_save', 20);
add_action('update_option_ir_settings', 'ir_bg_after_save', 20);
add_action('add_option_ir_pages', 'ir_bg_after_save', 20);
add_action('add_option_ir_settings', 'ir_bg_after_save', 20);

/* una volta sola, alla prima apertura della Bacheca dopo l'aggiornamento: prepara gli sfondi che ci sono già */
add_action('admin_init', function () {
    if (get_option('ir_v42612_done') || !current_user_can('manage_options') || wp_doing_ajax()) return;
    update_option('ir_v42612_done', 1, true);
    $done = ir_bg_optimize_all();
    if ($done) set_transient('ir_bg_opt_msg_' . get_current_user_id(), $done, 300);
});

add_action('admin_notices', function () {
    $k = 'ir_bg_opt_msg_' . get_current_user_id();
    $done = get_transient($k); if (!$done || !is_array($done)) return;
    delete_transient($k);
    echo '<div class="notice notice-success is-dismissible"><p><strong>🖼️ Sfondi ottimizzati per il sito:</strong></p><ul style="list-style:disc;margin-left:20px">';
    foreach ($done as $e) {
        $name = basename(preg_replace('~[?#].*$~', '', $e['url']));
        $a = (int) $e['kb0']; $b = (int) $e['kb1'];
        $fmt = function ($kb) { return $kb >= 1024 ? number_format_i18n($kb / 1024, 1) . ' MB' : $kb . ' KB'; };
        echo '<li>' . esc_html($name) . ': ' . esc_html($fmt($a)) . ' → <strong>' . esc_html($fmt($b)) . '</strong> (' . esc_html(strtoupper($e['ext'])) . ', più versioni per telefono e computer)</li>';
    }
    echo '</ul><p>L’originale resta nella libreria; sul sito si usano le copie leggere.</p></div>';
});
