<?php
if (!defined('ABSPATH')) exit;
/* 4.26.29 (05/12/2026) — pagine più leggere, ricerca delle canzoni, frasi fatte dell'IA.
   1. ir_cur: il "Lo sapevi che…" di un brano arriva quando lo apri (prima tutti i testi erano dentro la pagina:
      la pagina Rock pesava quasi 900 KB di testo).
   2. ir_search: "🔎 Cerca una canzone" in alto su tutte le pagine; cerca in tutti i brani con video (titolo, artista, anno).
   3. ir_cliche_ids(): schede con le frasi fatte tipiche dell'IA (filtro "💬 Frasi fatte" nell'elenco dei brani e
      "Solo quelle con frasi fatte" in "✨ Aggiorna schede con l'IA"). */

function ir_cur_ajax() {
    $id = (int) ($_POST['id'] ?? $_GET['id'] ?? 0);
    $p = $id ? get_post($id) : null;
    if (!$p || $p->post_type !== 'ir_brano' || $p->post_status !== 'publish' || ir_no_cur(get_post_meta($id, '_ir_genere', true))) wp_send_json(['c' => '', 'e' => '', 'o' => '']); // 4.26.133: House e Live Party senza curiosità
    header('Cache-Control: public, max-age=600');
    wp_send_json([
        'c' => (string) get_post_meta($id, '_ir_curiosita', true),
        'e' => (string) get_post_meta($id, '_ir_emozione', true),
        'o' => (string) get_post_meta($id, '_ir_oggi', true),
    ]);
}
add_action('wp_ajax_ir_cur', 'ir_cur_ajax');
add_action('wp_ajax_nopriv_ir_cur', 'ir_cur_ajax');

function ir_search_norm($s) {
    $s = remove_accents(mb_strtolower(html_entity_decode((string) $s, ENT_QUOTES, 'UTF-8')));
    return trim(preg_replace('~[^a-z0-9]+~', ' ', $s));
}
function ir_search_ajax() {
    $q = ir_search_norm(wp_unslash((string) ($_POST['q'] ?? '')));
    if (mb_strlen($q) < 2) wp_send_json(['r' => []]);
    $words = array_filter(explode(' ', $q), 'strlen');
    $res = [];
    foreach (ir_get_tracks() as $t) {
        $tt = ir_search_norm($t['t']); $aa = ir_search_norm($t['a']); $all = ' ' . $tt . ' ' . $aa . ' ' . $t['y'] . ' ';
        $ok = true; foreach ($words as $w) if (strpos($all, ' ' . $w) === false) { $ok = false; break; } // ogni parola all'inizio di una parola
        if (!$ok) continue;
        $sc = (strpos(' ' . $tt, ' ' . $q) === 0 ? 0 : (strpos(' ' . $aa, ' ' . $q) === 0 ? 1 : (strpos(' ' . $tt . ' ', ' ' . $q) !== false ? 2 : 3)));
        $pg = ir_page($t['g']);
        $res[] = [$sc, ['id' => $t['id'], 't' => $t['t'], 'a' => $t['a'], 'y' => $t['y'], 'g' => $pg ? $pg['nome'] : '', 'c' => $pg ? ($pg['color'] ?? '') : '', 'u' => $pg ? $pg['url'] : '']];
        if (count($res) > 400) break;
    }
    usort($res, function ($x, $y) { return $x[0] - $y[0] ?: strcasecmp($x[1]['t'], $y[1]['t']); });
    header('Cache-Control: public, max-age=300');
    wp_send_json(['r' => array_map(function ($x) { return $x[1]; }, array_slice($res, 0, 30)), 'n' => count($res)]);
}
add_action('wp_ajax_ir_search', 'ir_search_ajax');
add_action('wp_ajax_nopriv_ir_search', 'ir_search_ajax');

/** Frasi fatte tipiche dei testi scritti dall'IA (si cercano nel "Lo sapevi che…"). */
function ir_cliche_list() {
    return ['Bentornati', 'vero e proprio capolavoro', 'un capolavoro', 'pugno nello stomaco', 'inno immortale', 'salto nel passato', 'senza tempo',
        'intramontabile', 'pietra miliare', 'viaggio sonoro', 'amici della notte', 'non passa mai di moda', 'colonna sonora di una generazione',
        'ha segnato un\'epoca', 'allacciate le cinture', 'preparatevi', 'cari lettori', 'vera e propria gemma', 'una vera gemma', 'emozioni uniche'];
}
function ir_cliche_ids() {
    static $ids = null;
    if ($ids !== null) return $ids;
    global $wpdb;
    $or = [];
    foreach (ir_cliche_list() as $f) $or[] = $wpdb->prepare('m.meta_value LIKE %s', '%' . $wpdb->esc_like($f) . '%');
    $ids = array_map('intval', $wpdb->get_col("SELECT DISTINCT p.ID FROM {$wpdb->posts} p JOIN {$wpdb->postmeta} m ON m.post_id=p.ID AND m.meta_key='_ir_curiosita'
        WHERE p.post_type='ir_brano' AND p.post_status NOT IN ('trash','auto-draft','inherit') AND (" . implode(' OR ', $or) . ')'));
    // 4.26.160: House e Live Party non mostrano il Lo sapevi che…, quindi non contano nelle frasi fatte
    if ($ids && function_exists('ir_no_cur_pages') && ($nc = ir_no_cur_pages())) {
        $ph = implode(',', array_fill(0, count($nc), '%s'));
        $skip = array_map('intval', $wpdb->get_col($wpdb->prepare("SELECT post_id FROM {$wpdb->postmeta} WHERE meta_key='_ir_genere' AND meta_value IN ($ph)", $nc)));
        if ($skip) $ids = array_values(array_diff($ids, $skip));
    }
    return $ids;
}
