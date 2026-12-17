<?php
if (!defined('ABSPATH')) exit;
/* 4.26.143 (17/12/2026) — "💬 Commenti" (Andrea): i commenti di YouTube di ogni video si leggono anche sul sito.
   - Il sito li chiede a YouTube (YouTube Data API, con la chiave che c'è già in Impostazioni) quando qualcuno li apre
     e li tiene in memoria 3 ore: così i commenti nuovi arrivano da soli e non si supera la quota gratuita di Google.
   - Sul sito si leggono soltanto: per scrivere o rispondere c'è il pulsante "Commenta su YouTube".
   - Niente foto del profilo (immagini di Google): solo l'iniziale del nome, per la privacy dei visitatori.
   - Si chiedono solo i commenti dei video che sono davvero sul sito. Si spegne in Impostazioni (cmt_on). */

const IR_CMT_TTL = 3 * HOUR_IN_SECONDS;

function ir_cmt_on() {
    $s = ir_settings();
    return !empty($s['cmt_on']) && trim((string) ($s['yt_key'] ?? '')) !== '';
}

/** Il video è uno dei brani pubblicati sul sito? */
function ir_cmt_known($vid) {
    foreach (ir_get_tracks() as $t) if ((string) $t['id'] === $vid) return true;
    return false;
}

function ir_cmt_fetch($vid) {
    $key = trim((string) (ir_settings()['yt_key'] ?? ''));
    $q = ['part' => 'snippet', 'videoId' => $vid, 'maxResults' => 30, 'order' => 'relevance', 'textFormat' => 'plainText', 'key' => $key,
        'fields' => 'items(snippet(totalReplyCount,topLevelComment/snippet(authorDisplayName,textDisplay,likeCount,publishedAt)))'];
    // la chiave può essere limitata al sito (referrer): il server si presenta con l'indirizzo del sito
    $r = wp_remote_get('https://www.googleapis.com/youtube/v3/commentThreads?' . http_build_query($q), ['timeout' => 8, 'headers' => ['Referer' => home_url('/')]]);
    if (is_wp_error($r)) return null;
    $code = (int) wp_remote_retrieve_response_code($r);
    $j = json_decode((string) wp_remote_retrieve_body($r), true);
    if ($code !== 200) {
        $reason = (string) ($j['error']['errors'][0]['reason'] ?? '');
        if ($reason === 'commentsDisabled') return ['off' => 1, 'c' => []];
        if ($reason === 'videoNotFound') return ['c' => []];
        return null; // quota finita, chiave sbagliata...: si riprova più tardi
    }
    $out = [];
    foreach ((array) ($j['items'] ?? []) as $it) {
        $s = $it['snippet']['topLevelComment']['snippet'] ?? null;
        if (!$s) continue;
        $txt = trim(preg_replace("~\n{3,}~", "\n\n", (string) ($s['textDisplay'] ?? '')));
        if ($txt === '') continue;
        if (mb_strlen($txt) > 700) $txt = rtrim(mb_substr($txt, 0, 700)) . '…';
        $out[] = [
            'a' => ltrim((string) ($s['authorDisplayName'] ?? ''), '@'),
            't' => $txt,
            'l' => (int) ($s['likeCount'] ?? 0),
            'd' => substr((string) ($s['publishedAt'] ?? ''), 0, 10),
            'r' => (int) ($it['snippet']['totalReplyCount'] ?? 0),
        ];
    }
    return ['c' => $out];
}

function ir_cmt_ajax() {
    $vid = (string) ($_POST['v'] ?? $_GET['v'] ?? '');
    if (!preg_match('~^[A-Za-z0-9_-]{11}$~', $vid) || !ir_cmt_on() || !ir_cmt_known($vid)) wp_send_json(['c' => [], 'no' => 1]);
    $tk = 'ir_ytc_' . $vid;
    $d = get_transient($tk);
    if (!is_array($d)) {
        $d = ir_cmt_fetch($vid);
        if ($d === null) { // YouTube non risponde: si usa l'ultima copia buona, se c'è, e si riprova fra 20 minuti
            $old = get_option('ir_ytc_last_' . $vid);
            $d = is_array($old) ? $old : ['c' => [], 'err' => 1];
            set_transient($tk, $d, 20 * MINUTE_IN_SECONDS);
        } else {
            $d['at'] = time();
            set_transient($tk, $d, IR_CMT_TTL);
            if ($d['c']) update_option('ir_ytc_last_' . $vid, $d, false);
        }
    }
    header('Cache-Control: public, max-age=600');
    wp_send_json($d);
}
add_action('wp_ajax_ir_ytc', 'ir_cmt_ajax');
add_action('wp_ajax_nopriv_ir_ytc', 'ir_cmt_ajax');

/** La finestra dei commenti (una sola per pagina, si riempie quando la si apre). */
function ir_cmt_html() {
    if (!ir_cmt_on()) return '';
    return '<div class="ir-fixed ir-modal ir-cmt" id="irCmt" hidden role="dialog" aria-modal="true" aria-labelledby="irCmtTitle"><div class="ir-modal-back" data-close></div><div class="ir-win">'
        . '<div class="ir-win-bar"><span class="ir-win-dots"><i></i><i></i><i></i></span><span>💬 Commenti da YouTube</span><button class="ir-win-x" type="button" data-close data-snd="none" aria-label="Chiudi">' . ir_icon('close') . '</button></div>'
        . '<div class="ir-win-body"><div class="ir-cmt-head"><div class="ir-artist" id="irCmtArtist"></div><h3 class="ir-ttl" id="irCmtTitle"></h3></div>'
        . '<p class="ir-cmt-note">I commenti scritti su YouTube sotto questo video. Si aggiornano da soli ogni qualche ora.</p>'
        . '<ul class="ir-cmt-list" id="irCmtList"></ul>'
        . '<div class="ir-m-share"><a class="ir-share-btn ir-cmt-yt" id="irCmtYT" href="https://www.youtube.com/" target="_blank" rel="noopener" data-snd="click">' . ir_icon('chat') . 'Commenta su YouTube</a></div>'
        . '</div></div></div>';
}
