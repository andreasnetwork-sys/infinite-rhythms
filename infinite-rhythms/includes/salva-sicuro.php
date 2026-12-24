<?php
if (!defined('ABSPATH')) exit;
/* 4.26.192 (21/12/2026) — salvataggi sicuri delle impostazioni.
   Sul sito di Andrea il database rifiutava di salvare ir_settings ("elaborazione del valore per il campo option_value non riuscita"):
   la tabella delle opzioni non accetta alcuni caratteri (emoji e simboli a 4 byte se è "utf8" e non "utf8mb4", oppure testo UTF-8 rotto),
   e un solo carattere così blocca TUTTA l'opzione. Qui, per tutte le opzioni del plugin (ir_…):
   - prima di salvare, i caratteri a 4 byte diventano codici HTML (&#x1f3ac;) se la tabella non li accetta, e il testo rotto si ripara;
   - quando si leggono, i codici tornano caratteri veri (così sul sito si vede tutto come prima). */

function ir_ss_charset() {
    static $c = null;
    if ($c === null) { global $wpdb; $c = (string) $wpdb->get_col_charset($wpdb->options, 'option_value'); }
    return $c;
}

function ir_ss_fix($v) {
    if (is_array($v)) { foreach ($v as $k => $x) $v[$k] = ir_ss_fix($x); return $v; }
    if (!is_string($v) || $v === '') return $v;
    if (!mb_check_encoding($v, 'UTF-8')) $v = mb_convert_encoding($v, 'UTF-8', 'UTF-8');
    if (ir_ss_charset() !== 'utf8mb4' && preg_match('/[\x{10000}-\x{10FFFF}]/u', $v))
        $v = preg_replace_callback('/[\x{10000}-\x{10FFFF}]/u', function ($m) { return '&#x' . dechex(mb_ord($m[0], 'UTF-8')) . ';'; }, $v);
    return $v;
}

function ir_ss_unfix($v) {
    if (is_array($v)) { foreach ($v as $k => $x) $v[$k] = ir_ss_unfix($x); return $v; }
    if (!is_string($v) || strpos($v, '&#x') === false) return $v;
    return preg_replace_callback('/&#x(1[0-9a-f]{4}|10[0-9a-f]{4});/i', function ($m) { return mb_chr(hexdec($m[1]), 'UTF-8'); }, $v);
}

add_filter('pre_update_option', function ($value, $option) {
    return strpos((string) $option, 'ir_') === 0 ? ir_ss_fix($value) : $value;
}, 5, 2);
foreach (['ir_settings', 'ir_texts', 'ir_pages', 'ir_home', 'ir_win_titles', 'ir_diz_foto', 'ir_diz_foto_cred', 'ir_colors', 'ir_live_grp', 'ir_bdg', 'ir_us_q'] as $irss)
    add_filter('option_' . $irss, 'ir_ss_unfix', 1);
add_filter('sanitize_option_ir_diz_foto', 'ir_ss_fix', 99);
add_filter('sanitize_option_ir_diz_foto_cred', 'ir_ss_fix', 99);

/** Quali parti di un'opzione il database rifiuta (per l'avviso: così si sa subito dove guardare). */
function ir_ss_bad_keys($arr) {
    global $wpdb; $bad = [];
    if (!is_array($arr)) return $bad;
    foreach ($arr as $k => $x) {
        $s = is_string($x) ? $x : serialize($x);
        $r = $wpdb->strip_invalid_text_for_column($wpdb->options, 'option_value', $s);
        if (is_wp_error($r) || $r !== $s) $bad[] = (string) $k;
        if (count($bad) >= 6) break;
    }
    return $bad;
}
