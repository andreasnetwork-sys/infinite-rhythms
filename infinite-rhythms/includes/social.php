<?php
if (!defined('ABSPATH')) exit;

/* =====================================================================
   I VOTI AL SITO (approvati da te) e I CUORI ❤️ (like ai brani)
   - Voti: Bacheca → Commenti. Nessuno compare sul sito finché non lo approvi.
     Non si salvano email né indirizzi IP.
   - Cuori: contati nel tuo sito (nessun collegamento a YouTube o social).
   ===================================================================== */

/* 4.26.237: il Muro dei ricordi non c'è più (richiesta di Andrea). Resta registrato solo il contenitore nascosto,
   così i vecchi messaggi si possono ancora leggere o cestinare da "Pulizia prima del lancio". */
add_action('init', function () {
    register_post_type('ir_muro', ['label' => 'Vecchio Muro dei ricordi', 'public' => false, 'show_ui' => false, 'supports' => ['title', 'comments']]);
});

/* ---------------- VOTO AL SITO (stelle 1-5 + parere facoltativo), approvato da te ---------------- */
add_action('init', function () {
    register_post_type('ir_voti', ['label' => 'Voti al sito', 'public' => false, 'show_ui' => false, 'supports' => ['title', 'comments']]);
});
function ir_voti_id() {
    $id = (int) get_option('ir_voti_id');
    if ($id && get_post($id)) return $id;
    $id = wp_insert_post(['post_type' => 'ir_voti', 'post_status' => 'publish', 'post_title' => 'Voti al sito (Home)', 'comment_status' => 'open']);
    if ($id && !is_wp_error($id)) update_option('ir_voti_id', $id, true);
    return (int) $id;
}
add_action('wp_ajax_ir_voto_add', 'ir_voto_add'); add_action('wp_ajax_nopriv_ir_voto_add', 'ir_voto_add');
function ir_voto_add() {
    $st = (int) ($_POST['stelle'] ?? 0);
    $name = trim(sanitize_text_field(wp_unslash($_POST['nome'] ?? '')));
    $text = trim(sanitize_textarea_field(wp_unslash($_POST['testo'] ?? '')));
    if (!empty($_POST['sito'])) wp_send_json_success();
    if ((int) ($_POST['t'] ?? 0) > 0 && time() - (int) $_POST['t'] < 3) wp_send_json_success();
    if ($st < 1 || $st > 5) wp_send_json_error(['msg' => ir_t('v_err_stelle')]);
    if (empty($_POST['ok'])) wp_send_json_error(['msg' => ir_t('mu_err_ok')]);
    if ($text !== '') {
        if ($name === '' || mb_strlen($name) > 40) wp_send_json_error(['msg' => ir_t('v_err_nome')]);
        if (mb_strlen($text) < 10 || mb_strlen($text) > 600) wp_send_json_error(['msg' => ir_t('v_err_testo')]);
    }
    if (mb_strlen($name) > 40) wp_send_json_error(['msg' => ir_t('v_err_nome')]);
    if (preg_match('~https?://|www\.|\.(com|it|net|org|ru|xyz)\b|<a\s~i', $text . ' ' . $name)) wp_send_json_error(['msg' => ir_t('mu_err_link')]);
    $fp = 'ir_vo_' . md5((isset($_SERVER['REMOTE_ADDR']) ? $_SERVER['REMOTE_ADDR'] : '') . wp_salt('nonce'));
    if (get_transient($fp)) wp_send_json_error(['msg' => ir_t('mu_err_wait')]);
    set_transient($fp, 1, 60);
    $day = 'ir_vd_' . md5((isset($_SERVER['REMOTE_ADDR']) ? $_SERVER['REMOTE_ADDR'] : '') . wp_salt('nonce')); $n = (int) get_transient($day);
    if ($n >= 5) wp_send_json_error(['msg' => ir_t('mu_err_wait')]);
    set_transient($day, $n + 1, DAY_IN_SECONDS);
    $stars = str_repeat('★', $st) . str_repeat('☆', 5 - $st);
    $id = wp_insert_comment([
        'comment_post_ID' => ir_voti_id(), 'comment_author' => $name !== '' ? $name : 'Visitatore', 'comment_author_email' => '', 'comment_author_url' => '',
        'comment_content' => $stars . ($text !== '' ? "\n\n" . $text : ' (solo stelle)'), 'comment_type' => 'comment', 'comment_approved' => 0, 'comment_author_IP' => '', 'comment_agent' => '',
    ]);
    if ($id) {
        add_comment_meta($id, 'ir_stelle', $st, true);
        if ($text !== '') add_comment_meta($id, 'ir_testo', $text, true);
        $to = get_option('admin_email');
        if ($to && is_email($to)) wp_mail($to, '[Infinite Rhythms] Nuovo voto da approvare (' . $st . '/5)',
            "Nuovo voto al sito, in attesa di approvazione.\n\nStelle: " . $stars . " (" . $st . "/5)\nDa: " . ($name !== '' ? $name : 'Visitatore') . "\n" . ($text !== '' ? "\n" . $text . "\n" : "\n(solo stelle, nessun parere)\n") . "\nApprova o elimina qui:\n" . admin_url('comment.php?action=editcomment&c=' . $id) . "\nTutti i commenti in attesa: " . admin_url('edit-comments.php?comment_status=moderated') . "\n");
    }
    wp_send_json_success(['msg' => ir_t('v_ok')]);
}
function ir_voti_stats() {
    global $wpdb;
    $rows = $wpdb->get_results($wpdb->prepare("SELECT m.meta_value AS v, COUNT(*) AS n FROM {$wpdb->comments} c JOIN {$wpdb->commentmeta} m ON m.comment_id = c.comment_ID AND m.meta_key = 'ir_stelle' WHERE c.comment_post_ID = %d AND c.comment_approved = '1' GROUP BY m.meta_value", ir_voti_id()));
    $d = [1 => 0, 2 => 0, 3 => 0, 4 => 0, 5 => 0]; $tot = 0; $sum = 0;
    foreach ((array) $rows as $r) { $v = (int) $r->v; if ($v < 1 || $v > 5) continue; $d[$v] = (int) $r->n; $tot += (int) $r->n; $sum += $v * (int) $r->n; }
    return ['avg' => $tot ? $sum / $tot : 0, 'tot' => $tot, 'd' => $d];
}
function ir_stars_html($avg, $big = false) {
    $p = max(0, min(100, round($avg / 5 * 100)));
    return '<span class="ir-stars' . ($big ? ' ir-stars-big' : '') . '" style="--p:' . $p . '%" role="img" aria-label="' . esc_attr(number_format_i18n($avg, 1)) . ' su 5"></span>';
}
function ir_parere_html($c) {
    $st = (int) get_comment_meta($c->comment_ID, 'ir_stelle', true); $tx = (string) get_comment_meta($c->comment_ID, 'ir_testo', true);
    return '<figure class="ir-parere">' . ir_stars_html($st) . '<blockquote>' . nl2br(esc_html($tx)) . '</blockquote><figcaption>— ' . esc_html($c->comment_author) . ' <small>' . esc_html(date_i18n('j M Y', strtotime($c->comment_date))) . '</small></figcaption></figure>';
}
function ir_pareri_query($args = []) {
    return get_comments(array_merge(['post_id' => ir_voti_id(), 'status' => 'approve', 'orderby' => 'comment_date', 'order' => 'DESC', 'meta_key' => 'ir_testo', 'meta_compare' => 'EXISTS'], $args));
}
function ir_voti_section() {
    $st = ir_voti_stats();
    $sum = '';
    if ($st['tot']) {
        $bars = '';
        for ($i = 5; $i >= 1; $i--) $bars .= '<li><span>' . $i . ' ★</span><i style="--w:' . round($st['d'][$i] / $st['tot'] * 100) . '%"></i><em>' . $st['d'][$i] . '</em></li>';
        $sum = '<div class="ir-voti-sum"><div class="ir-voti-avg"><b>' . esc_html(number_format_i18n($st['avg'], 1)) . '</b>' . ir_stars_html($st['avg'], true) . '<small>su 5 · ' . (int) $st['tot'] . ' ' . ir_t('v_votes') . '</small></div><ul class="ir-voti-bars">' . $bars . '</ul></div>';
    } else $sum = '<p class="ir-voti-empty">' . ir_t('v_empty') . '</p>';
    $last = ir_pareri_query(['number' => 6]); $lh = '';
    foreach ($last as $c) $lh .= ir_parere_html($c);
    $ntext = (int) ir_pareri_query(['count' => true]);
    $s = ir_settings();
    $act = '<div class="ir-voti-act"><button type="button" class="ir-btn" data-modal="irVotoModal">' . ir_t('v_btn') . '</button>' . ($ntext > 6 ? '<button type="button" class="ir-btn ir-btn-sm ir-btn-ghost" data-ark="voti">' . ir_t('v_all') . ' (' . $ntext . ')</button>' : '') . '</div>';
    $form = '<form class="ir-muro-form ir-voto-form" id="irVotoForm" novalidate><fieldset class="ir-starpick" aria-label="Stelle da 1 a 5">';
    for ($i = 5; $i >= 1; $i--) $form .= '<input type="radio" name="stelle" id="irS' . $i . '" value="' . $i . '"><label for="irS' . $i . '" title="' . $i . ' su 5"><span class="ir-sr">' . $i . '</span>★</label>';
    $form .= '</fieldset><p class="ir-starpick-t" id="irStarT" aria-live="polite"></p>'
        . '<label>' . ir_t('v_nome') . '<input name="nome" maxlength="40" autocomplete="nickname"></label>'
        . '<label>' . ir_t('v_testo') . '<textarea name="testo" rows="4" maxlength="600" placeholder="' . esc_attr(ir_t('v_ph')) . '"></textarea></label>'
        . '<label class="ir-hp-field" aria-hidden="true">Sito<input name="sito" tabindex="-1" autocomplete="off"></label><input type="hidden" name="t" value="' . time() . '">'
        . '<label class="ir-muro-ok"><input type="checkbox" name="ok" value="1" required> <span>' . ir_t('v_consenso') . ($s['privacy_url'] ? ' <a href="' . esc_url($s['privacy_url']) . '" target="_blank">' . ir_t('ck_link') . '</a>' : '') . '</span></label>'
        . '<button class="ir-btn" type="submit">' . ir_t('v_invia') . '</button><p class="ir-muro-msg" id="irVotoMsg" role="status"></p><p class="ir-muro-note">' . ir_t('v_mod') . '</p></form>';
    $modal = '<div class="ir-fixed ir-artmodal" id="irVotoModal" role="dialog" aria-modal="true" hidden><div class="ir-artmodal-bg" data-art-close></div><div class="ir-win ir-artmodal-win"><div class="ir-win-bar"><span class="ir-win-dots"><i></i><i></i><i></i></span><span>voto.txt</span>'
        . '<button type="button" class="ir-artmodal-x" data-art-close aria-label="Chiudi">' . ir_icon('close') . '</button></div><div class="ir-win-body ir-artmodal-body"><h3 class="ir-voto-h">' . ir_t('v_modal') . '</h3><p class="ir-voto-i">' . ir_t('v_modal_i') . '</p>' . $form . '</div></div></div>';
    // 4.26.38: compatto — media e stelle in una riga; barre e pareri si aprono a richiesta
    $line = $st['tot'] ? '<div class="ir-voti-line"><b>' . esc_html(number_format_i18n($st['avg'], 1)) . '</b>' . ir_stars_html($st['avg'], true) . '<small>' . (int) $st['tot'] . ' ' . ir_t('v_votes') . '</small></div>' : '<p class="ir-voti-empty">' . ir_t('v_empty') . '</p>';
    $foldIn = ($st['tot'] ? $sum : '') . ($lh !== '' ? '<div class="ir-voti-last">' . $lh . '</div>' : '') . ($ntext > 6 ? '<p><button type="button" class="ir-btn ir-btn-sm ir-btn-ghost" data-ark="voti">' . ir_t('v_all') . ' (' . $ntext . ')</button></p>' : '');
    $act2 = '<div class="ir-voti-act"><button type="button" class="ir-btn" data-modal="irVotoModal">' . ir_t('v_btn') . '</button>'
        . ($foldIn !== '' ? '<button type="button" class="ir-btn ir-btn-sm ir-btn-ghost" data-fold="irVotiFold" aria-expanded="false" aria-controls="irVotiFold">' . ir_t('v_read') . ($ntext ? ' (' . $ntext . ')' : '') . '</button>' : '') . '</div>';
    return '<div class="ir-voti ir-voti-v2">' . $line . $act2 . ($foldIn !== '' ? '<div class="ir-fold" id="irVotiFold" style="display:none">' . $foldIn . '</div>' : '') . $modal . '</div>';
}

/* archivio dei pareri: 20 alla volta */
add_action('wp_ajax_ir_archivio', 'ir_archivio'); add_action('wp_ajax_nopriv_ir_archivio', 'ir_archivio');
function ir_archivio() {
    $page = max(0, (int) ($_POST['page'] ?? 0)); $per = 20; $h = '';
    $list = ir_pareri_query(['number' => $per + 1, 'offset' => $page * $per]);
    $more = count($list) > $per; $list = array_slice($list, 0, $per);
    foreach ($list as $c) $h .= ir_parere_html($c);
    wp_send_json_success(['html' => $h, 'more' => $more]);
}

/* ---------------- cuori ❤️ ---------------- */
function ir_likes_all() { $l = get_option('ir_likes', []); return is_array($l) ? $l : []; }
add_action('wp_ajax_ir_like', 'ir_like'); add_action('wp_ajax_nopriv_ir_like', 'ir_like');
function ir_like() {
    $vid = isset($_POST['v']) ? preg_replace('/[^A-Za-z0-9_-]/', '', (string) $_POST['v']) : '';
    if (strlen($vid) !== 11) wp_send_json_error();
    $ok = get_transient('ir_like_ids');
    if (!is_array($ok)) { $ok = []; foreach (array_keys(ir_genres()) as $g) foreach (ir_get_tracks($g) as $t) $ok[$t['id']] = 1; if (function_exists('ir_hp_video_ids')) $ok += ir_hp_video_ids(); set_transient('ir_like_ids', $ok, HOUR_IN_SECONDS); }
    if (!isset($ok[$vid])) wp_send_json_error();
    // 4.26.120: niente cuori "a raffica" da programmi automatici: un cuore per brano per dispositivo, al massimo 120 tocchi l'ora
    $dev = md5((isset($_SERVER['REMOTE_ADDR']) ? $_SERVER['REMOTE_ADDR'] : '') . wp_salt('nonce'));
    $rl = 'ir_lk_rl_' . substr($dev, 0, 16); $c = (int) get_transient($rl);
    if ($c >= 120) wp_send_json_error();
    set_transient($rl, $c + 1, HOUR_IN_SECONDS);
    $mk = 'ir_lk_' . substr(md5($dev . $vid), 0, 20); $had = (bool) get_transient($mk); $on = !empty($_POST['on']);
    if ($on === $had) { $l = ir_likes_all(); wp_send_json_success(['n' => isset($l[$vid]) ? (int) $l[$vid] : 0]); } // già messo / già tolto: non conta di nuovo
    if ($on) set_transient($mk, 1, 30 * DAY_IN_SECONDS); else delete_transient($mk);
    $l = ir_likes_all();
    $n = isset($l[$vid]) ? (int) $l[$vid] : 0;
    $n = !empty($_POST['on']) ? $n + 1 : max(0, $n - 1);
    if ($n) $l[$vid] = $n; else unset($l[$vid]);
    update_option('ir_likes', $l, false);
    wp_send_json_success(['n' => $n]);
}
/* pannello: azzera i cuori */
add_action('admin_init', function () {
    if (!empty($_GET['ir_likes_reset']) && current_user_can('manage_options') && check_admin_referer('ir_likes_reset')) {
        delete_option('ir_likes');
        wp_safe_redirect(admin_url('admin.php?page=ir-impostazioni&ir_reset=1#home')); exit;
    }
});
