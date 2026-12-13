<?php
/**
 * 4.26.119 — "Ascolta in auto" e playlist del canale sincronizzate (richieste di Andrea del 12/12/2026).
 *
 * Perché: i video dentro il sito si fermano quando si esce dal sito e Android Auto non suona i siti. Per l'auto ogni cassetta
 * ha un tasto che apre i suoi brani in YouTube Music / YouTube (l'ascolto avviene nell'app: non si aggira nessun blocco).
 *
 * Playlist del canale: Andrea collega una volta il suo canale YouTube (Google, OAuth) dal pannello "🚗 Ascolta in auto".
 * Da lì il plugin crea una playlist pubblica per ogni cassetta (es. "Italiana '60") e la tiene uguale al sito:
 * brani aggiunti → aggiunti, tolti o spostati di cassetta → tolti. Lavora a tappe (cron ogni ora + dopo ogni salvataggio)
 * perché Google dà 10.000 "punti" al giorno e ogni aggiunta/rimozione costa 50 punti (circa 180 operazioni al giorno).
 *
 * Opzioni:
 *  ir_auto_pl    [ slot => ID playlist ] incollate a mano (vincono su tutto)
 *  ir_auto_oauth [ cid, secret, refresh, access, exp, ch_id, ch_title ]
 *  ir_auto_sync  [ slot => [ 'pl' => ID playlist, 'items' => [ video => playlistItemId ], 'hash' => md5 dei video voluti, 'bad' => [ video => 1 ] ] ]
 *  ir_auto_quota [ 'day' => giorno del Pacifico, 'used' => punti, 'stop' => 1 se Google ha detto basta ]
 *  ir_auto_log   ultime righe di cosa è successo
 * Slot = 'italiana:60' (cassetta di un decennio) o 'latina' (genere senza decenni).
 */
if (!defined('ABSPATH')) exit;

define('IR_AUTO_MAX', 50);        // YouTube accetta al massimo 50 video in una coda creata da link
define('IR_AUTO_BUDGET', 9000);   // punti al giorno che il plugin si concede (Google ne dà 10.000)
define('IR_AUTO_STEP', 30);       // operazioni per giro (per stare nei tempi del server)

/* ------------------------------------------------------------------ dati */

/** ID di una playlist da un link YouTube / YouTube Music qualsiasi (o dall'ID stesso). */
function ir_auto_list_id($s) {
    $s = trim((string) $s);
    if ($s === '') return '';
    if (preg_match('~[?&]list=([A-Za-z0-9_-]{10,64})~', $s, $m)) return $m[1];
    if (strpos($s, '/') === false && preg_match('~^[A-Za-z0-9_-]{10,64}$~', $s)) return $s;
    return '';
}
function ir_auto_saved() { $m = get_option('ir_auto_pl', []); return is_array($m) ? $m : []; }
function ir_auto_oauth() { $o = get_option('ir_auto_oauth', []); return is_array($o) ? $o : []; }
function ir_auto_state() { $s = get_option('ir_auto_sync', []); return is_array($s) ? $s : []; }
function ir_auto_connected() { $o = ir_auto_oauth(); return !empty($o['refresh']); }

/** Playlist da aprire per una cassetta: quella incollata a mano, altrimenti quella creata sul canale. */
function ir_auto_playlist_for($slot) {
    $saved = ir_auto_saved(); if (!empty($saved[$slot])) return $saved[$slot];
    $st = ir_auto_state();
    return (!empty($st[$slot]['pl']) && !empty($st[$slot]['items'])) ? $st[$slot]['pl'] : '';
}
function ir_auto_pl_url($id) { return 'https://music.youtube.com/playlist?list=' . rawurlencode($id); }
function ir_auto_queue_url($ids) {
    $ids = array_slice(array_values(array_unique(array_filter(array_map('strval', $ids), function ($v) { return preg_match('~^[A-Za-z0-9_-]{11}$~', $v); }))), 0, IR_AUTO_MAX);
    return $ids ? 'https://www.youtube.com/watch_videos?video_ids=' . implode(',', $ids) : '';
}

/** Tasto "Ascolta in auto" di una cassetta. $slot = 'rock:80' (un decennio), 'latina' o 'rock' (tutti i decenni). */
function ir_auto_btn($slot, $tracks) {
    $st = ir_settings();
    if (isset($st['auto_on']) && (string) $st['auto_on'] === '0') return '';
    $lbl = ir_t('au_btn'); $tip = esc_attr(ir_t('au_tip'));
    if ($pl = ir_auto_playlist_for($slot)) {
        return '<a class="ir-line ir-auto-link" href="' . esc_url(ir_auto_pl_url($pl)) . '" target="_blank" rel="noopener" title="' . $tip . '">' . ir_icon('car') . $lbl . '</a>';
    }
    $ids = array_values(array_unique(array_filter(wp_list_pluck($tracks, 'id'))));
    if (!$ids) return '';
    // senza JavaScript: i primi 50; con JavaScript (ir.js) a ogni tocco 50 brani a caso della cassetta
    return '<a class="ir-line ir-auto-link" href="' . esc_url(ir_auto_queue_url($ids)) . '" data-ids="' . esc_attr(implode(',', $ids)) . '" target="_blank" rel="noopener" title="' . $tip . '">' . ir_icon('car') . $lbl . '</a>';
}

/** Tutte le cassette del sito: [ slot => [ 'name' => titolo, 'url' => pagina, 'ids' => video in ordine del sito, 'sync' => va sul canale ] ]. */
function ir_auto_slots() {
    $out = [];
    $defs = ir_decade_defs();
    foreach (ir_genres() as $k => $g) {
        $page = ir_page($k); if (!$page) continue;
        $all = ir_get_tracks($k);
        $ids = function ($tr) { return array_values(array_unique(array_filter(wp_list_pluck($tr, 'id'), function ($v) { return preg_match('~^[A-Za-z0-9_-]{11}$~', (string) $v); }))); };
        $decs = ir_page_decs($page);
        if ($decs) {
            foreach ($decs as $d) {
                $v = ir_dec_page($page, $d);
                $tr = array_values(array_filter($all, function ($t) use ($d, $decs) { return ir_dec_of($t['y'], $decs) === $d; }));
                $out[$k . ':' . $d] = ['name' => trim($page['nome'] . ' ' . ($v['b'] !== '' ? $v['b'] : $defs[$d]['b'])), 'url' => $v['url'], 'ids' => $ids($tr), 'sync' => true];
            }
            $out[$k] = ['name' => $page['nome'] . ' · tutti i decenni', 'url' => $page['url'], 'ids' => $ids($all), 'sync' => false];
        } else {
            $out[$k] = ['name' => $page['nome'], 'url' => $page['url'], 'ids' => $ids($all), 'sync' => true];
        }
    }
    return $out;
}

function ir_auto_log($line) {
    $l = get_option('ir_auto_log', []); if (!is_array($l)) $l = [];
    array_unshift($l, current_time('d/m H:i') . ' · ' . $line);
    update_option('ir_auto_log', array_slice($l, 0, 30), false);
}

/* ------------------------------------------------------------------ Google */

function ir_auto_redirect() { return admin_url('admin.php?page=ir-auto'); }

/** Giorno della quota di Google (si azzera a mezzanotte dell'ora del Pacifico). */
function ir_auto_qday() { $d = new DateTime('now', new DateTimeZone('America/Los_Angeles')); return $d->format('Y-m-d'); }
function ir_auto_quota() {
    $q = get_option('ir_auto_quota', []);
    if (!is_array($q) || ($q['day'] ?? '') !== ir_auto_qday()) $q = ['day' => ir_auto_qday(), 'used' => 0, 'stop' => 0];
    return $q;
}
function ir_auto_spend($n) { $q = ir_auto_quota(); $q['used'] += $n; update_option('ir_auto_quota', $q, false); }
function ir_auto_left() { $q = ir_auto_quota(); return !empty($q['stop']) ? 0 : max(0, IR_AUTO_BUDGET - (int) $q['used']); }

/** Token valido (lo rinnova se scaduto). '' se il canale non è collegato o Google rifiuta. */
function ir_auto_token() {
    $o = ir_auto_oauth();
    if (empty($o['refresh']) || empty($o['cid']) || empty($o['secret'])) return '';
    if (!empty($o['access']) && (int) ($o['exp'] ?? 0) > time() + 60) return $o['access'];
    $r = wp_remote_post('https://oauth2.googleapis.com/token', ['timeout' => 20, 'body' => [
        'client_id' => $o['cid'], 'client_secret' => $o['secret'], 'refresh_token' => $o['refresh'], 'grant_type' => 'refresh_token']]);
    $b = is_wp_error($r) ? null : json_decode(wp_remote_retrieve_body($r), true);
    if (empty($b['access_token'])) {
        $e = is_wp_error($r) ? $r->get_error_message() : (string) ($b['error'] ?? 'errore');
        if ($e === 'invalid_grant') { $o['refresh'] = ''; update_option('ir_auto_oauth', $o, false); ir_auto_log('Google ha scollegato il canale: ricollegalo dal pannello.'); }
        else ir_auto_log('Rinnovo del collegamento non riuscito: ' . $e);
        return '';
    }
    $o['access'] = $b['access_token']; $o['exp'] = time() + (int) ($b['expires_in'] ?? 3600);
    update_option('ir_auto_oauth', $o, false);
    return $o['access'];
}

/** Chiamata all'API di YouTube. Ritorna [codice HTTP, risposta]. $cost = punti di quota. */
function ir_auto_api($method, $path, $query = [], $body = null, $cost = 1) {
    $tok = ir_auto_token(); if ($tok === '') return [0, ['error' => ['message' => 'non collegato']]];
    $url = add_query_arg(array_map('rawurlencode', $query), 'https://www.googleapis.com/youtube/v3/' . $path);
    $args = ['method' => $method, 'timeout' => 20, 'headers' => ['Authorization' => 'Bearer ' . $tok, 'Accept' => 'application/json']];
    if ($body !== null) { $args['headers']['Content-Type'] = 'application/json'; $args['body'] = wp_json_encode($body); }
    $r = wp_remote_request($url, $args);
    ir_auto_spend($cost);
    if (is_wp_error($r)) return [0, ['error' => ['message' => $r->get_error_message()]]];
    $code = (int) wp_remote_retrieve_response_code($r);
    $b = json_decode(wp_remote_retrieve_body($r), true);
    if ($code === 403 && is_array($b) && preg_match('~quota|rateLimit~i', wp_json_encode($b['error']['errors'] ?? $b))) {
        $q = ir_auto_quota(); $q['stop'] = 1; update_option('ir_auto_quota', $q, false);
        ir_auto_log('Google: punti di oggi finiti. Riprendo da solo domani mattina.');
    }
    return [$code, is_array($b) ? $b : []];
}

/** Tutti i brani di una playlist del canale: [ video => playlistItemId ] (1 punto ogni 50 brani). */
function ir_auto_list_items($pl) {
    $out = []; $page = '';
    for ($i = 0; $i < 40; $i++) {
        $q = ['part' => 'snippet', 'playlistId' => $pl, 'maxResults' => 50]; if ($page !== '') $q['pageToken'] = $page;
        list($c, $b) = ir_auto_api('GET', 'playlistItems', $q);
        if ($c !== 200) return $c === 404 ? false : null; // false = la playlist non c'è più
        foreach ((array) ($b['items'] ?? []) as $it) { $v = $it['snippet']['resourceId']['videoId'] ?? ''; if ($v !== '' && !isset($out[$v])) $out[$v] = $it['id']; }
        $page = (string) ($b['nextPageToken'] ?? ''); if ($page === '') break;
    }
    return $out;
}

/* ------------------------------------------------------------------ sincronizzazione */

/**
 * Un giro di sincronizzazione: al massimo IR_AUTO_STEP operazioni e ~20 secondi.
 * Ritorna [ fatte, da fare ancora (stima) ].
 */
function ir_auto_sync_run($max_ops = IR_AUTO_STEP) {
    if (!ir_auto_connected()) return [0, 0];
    if (get_transient('ir_auto_lock')) return [0, -1];
    set_transient('ir_auto_lock', 1, 120);
    $t0 = microtime(true); $ops = 0; $todo = 0;
    $state = ir_auto_state();
    $slots = ir_auto_slots();
    $save = function () use (&$state) { update_option('ir_auto_sync', $state, false); };
    foreach ($slots as $slot => $s) {
        if (!$s['sync']) continue;
        $want = $s['ids'];
        $cur = isset($state[$slot]) && is_array($state[$slot]) ? $state[$slot] : ['pl' => '', 'items' => [], 'hash' => '', 'bad' => []];
        $bad = (array) ($cur['bad'] ?? []);
        $wantOk = array_values(array_filter($want, function ($v) use ($bad) { return empty($bad[$v]); }));
        $hash = md5(implode(',', $wantOk));
        if ($cur['pl'] !== '' && $cur['hash'] === $hash) continue; // già uguale al sito
        if (!$wantOk && $cur['pl'] === '') continue;                 // cassetta vuota: niente playlist
        $stop = ($ops >= $max_ops || microtime(true) - $t0 > 20 || ir_auto_left() < 120);
        if ($stop) { $todo += max(1, count(array_diff($wantOk, array_keys((array) $cur['items'])))); continue; }
        // 1) la playlist
        if ($cur['pl'] === '') {
            list($c, $b) = ir_auto_api('POST', 'playlists', ['part' => 'snippet,status'], [
                'snippet' => ['title' => $s['name'] . ' · Infinite Rhythms', 'defaultLanguage' => 'it',
                    'description' => 'Le canzoni della cassetta “' . $s['name'] . '” di Infinite Rhythms, la musica che non smette di girare. Storie e “Lo sapevi che…” di ogni brano: ' . $s['url']],
                'status' => ['privacyStatus' => 'public']], 50);
            $ops++;
            if ($c !== 200 || empty($b['id'])) { ir_auto_log('Non riesco a creare la playlist “' . $s['name'] . '”: ' . ($b['error']['message'] ?? 'errore ' . $c)); break; }
            $cur = ['pl' => $b['id'], 'items' => [], 'hash' => '', 'bad' => $bad];
            $state[$slot] = $cur; $save();
            ir_auto_log('Creata la playlist “' . $s['name'] . '”.');
        } elseif ($cur['hash'] === '' || !empty($cur['check'])) {
            // controllo vero sul canale (se Andrea ha toccato la playlist da YouTube), costa poco
            $real = ir_auto_list_items($cur['pl']);
            if ($real === false) { unset($state[$slot]); $save(); ir_auto_log('La playlist “' . $s['name'] . '” non c\'è più sul canale: la ricreo.'); continue; }
            if (is_array($real)) { $cur['items'] = $real; unset($cur['check']); }
        }
        $items = (array) $cur['items'];
        // 2) via i brani che non sono più nella cassetta
        foreach ($items as $v => $iid) {
            if (in_array($v, $wantOk, true)) continue;
            if ($ops >= $max_ops || microtime(true) - $t0 > 20 || ir_auto_left() < 60) break;
            list($c) = ir_auto_api('DELETE', 'playlistItems', ['id' => $iid], null, 50); $ops++;
            if ($c === 204 || $c === 404) unset($items[$v]); elseif ($c === 0 || $c === 403) break;
        }
        // 3) dentro i brani nuovi, nell'ordine del sito
        foreach ($wantOk as $v) {
            if (isset($items[$v])) continue;
            if ($ops >= $max_ops || microtime(true) - $t0 > 20 || ir_auto_left() < 60) break;
            list($c, $b) = ir_auto_api('POST', 'playlistItems', ['part' => 'snippet'], ['snippet' => ['playlistId' => $cur['pl'], 'resourceId' => ['kind' => 'youtube#video', 'videoId' => $v]]], 50); $ops++;
            $bj = wp_json_encode($b);
            if ($c === 200 && !empty($b['id'])) $items[$v] = $b['id'];
            elseif ($c === 404 && strpos($bj, 'playlistNotFound') !== false) { $cur['pl'] = ''; ir_auto_log('La playlist “' . $s['name'] . '” non c\'è più sul canale: la ricreo.'); break; }
            elseif (in_array($c, [400, 404], true) || ($c === 403 && !preg_match('~quota|rateLimit|insufficientPermissions|playlistItemsNotAccessible|forbiddenPlaylist|authError~i', $bj))) { $bad[$v] = 1; ir_auto_log('Video ' . $v . ' (' . $s['name'] . ') non si può mettere in playlist: lo salto. Controllalo con 🩺 Controlla i video.'); }
            else break;
        }
        $cur['items'] = $items; $cur['bad'] = $bad;
        $wantOk = array_values(array_filter($want, function ($v) use ($bad) { return empty($bad[$v]); }));
        $done = !array_diff($wantOk, array_keys($items)) && !array_diff(array_keys($items), $wantOk);
        $cur['hash'] = $done ? md5(implode(',', $wantOk)) : 'parziale';
        if ($cur['pl'] === '') unset($state[$slot]); else $state[$slot] = $cur;
        $save();
        if (!$done) $todo += max(1, count(array_diff($wantOk, array_keys($items))) + count(array_diff(array_keys($items), $wantOk)));
    }
    delete_transient('ir_auto_lock');
    if ($ops) ir_auto_log('Sincronizzate ' . $ops . ' operazioni' . ($todo ? ', ne restano circa ' . $todo : ', tutto in pari') . '.');
    update_option('ir_auto_last', ['t' => time(), 'todo' => $todo], false);
    return [$ops, $todo];
}

/* cron: un giro ogni ora, e uno 2 minuti dopo ogni brano salvato */
add_action('admin_init', function () {
    if (ir_auto_connected() && !wp_next_scheduled('ir_auto_cron')) wp_schedule_event(time() + 300, 'hourly', 'ir_auto_cron');
});
add_action('ir_auto_cron', function () { if (ir_auto_connected()) ir_auto_sync_run(IR_AUTO_STEP * 2); });
add_action('save_post_ir_brano', function ($post_id) {
    if (wp_is_post_revision($post_id) || !ir_auto_connected()) return;
    if (!wp_next_scheduled('ir_auto_cron_once')) wp_schedule_single_event(time() + 120, 'ir_auto_cron_once');
}, 50);
add_action('ir_auto_cron_once', function () { if (ir_auto_connected()) ir_auto_sync_run(); });
register_deactivation_hook(IR_DIR . 'infinite-rhythms.php', function () { wp_clear_scheduled_hook('ir_auto_cron'); wp_clear_scheduled_hook('ir_auto_cron_once'); });

/* "Sincronizza adesso" dal pannello: giri successivi via ajax finché c'è da fare (e ci sono punti) */
add_action('wp_ajax_ir_auto_sync', function () {
    if (!current_user_can('manage_options') || !check_ajax_referer('ir_auto_ajax', 'n', false)) wp_send_json_error();
    list($ops, $todo) = ir_auto_sync_run();
    $q = ir_auto_quota();
    wp_send_json_success(['ops' => $ops, 'todo' => $todo, 'left' => ir_auto_left(), 'stop' => !empty($q['stop']), 'log' => array_slice((array) get_option('ir_auto_log', []), 0, 6)]);
});

/* ------------------------------------------------------------------ pannello */

add_action('admin_menu', function () {
    add_submenu_page('infinite-rhythms', 'Ascolta in auto e playlist del canale', '🚗 Ascolta in auto', 'manage_options', 'ir-auto', 'ir_auto_page');
});

/** Ritorno da Google dopo "Collega il canale" (e azioni del modulo): prima che la pagina parta. */
add_action('admin_init', function () {
    if (($_GET['page'] ?? '') !== 'ir-auto' || !current_user_can('manage_options')) return;
    if (isset($_GET['code'], $_GET['state'])) {
        $o = ir_auto_oauth();
        if (!wp_verify_nonce((string) $_GET['state'], 'ir_auto_oauth') || empty($o['cid'])) { wp_safe_redirect(add_query_arg('ir_msg', 'stato', ir_auto_redirect())); exit; }
        $r = wp_remote_post('https://oauth2.googleapis.com/token', ['timeout' => 20, 'body' => [
            'code' => (string) wp_unslash($_GET['code']), 'client_id' => $o['cid'], 'client_secret' => $o['secret'], 'redirect_uri' => ir_auto_redirect(), 'grant_type' => 'authorization_code']]);
        $b = is_wp_error($r) ? null : json_decode(wp_remote_retrieve_body($r), true);
        if (empty($b['refresh_token'])) { set_transient('ir_auto_err', is_wp_error($r) ? $r->get_error_message() : (string) ($b['error_description'] ?? $b['error'] ?? 'nessun permesso ricevuto'), 300); wp_safe_redirect(add_query_arg('ir_msg', 'no', ir_auto_redirect())); exit; }
        $o['refresh'] = $b['refresh_token']; $o['access'] = $b['access_token']; $o['exp'] = time() + (int) ($b['expires_in'] ?? 3600);
        update_option('ir_auto_oauth', $o, false);
        list($c, $ch) = ir_auto_api('GET', 'channels', ['part' => 'snippet', 'mine' => 'true']);
        $o = ir_auto_oauth();
        $o['ch_id'] = (string) ($ch['items'][0]['id'] ?? ''); $o['ch_title'] = (string) ($ch['items'][0]['snippet']['title'] ?? '');
        update_option('ir_auto_oauth', $o, false);
        // se cambia canale, si riparte da zero
        $st = ir_auto_state(); if ($st && ($o['ch_id'] !== (string) get_option('ir_auto_ch', ''))) update_option('ir_auto_sync', [], false);
        update_option('ir_auto_ch', $o['ch_id'], false);
        ir_auto_log('Canale collegato: ' . ($o['ch_title'] !== '' ? $o['ch_title'] : 'senza nome'));
        if (!wp_next_scheduled('ir_auto_cron')) wp_schedule_event(time() + 300, 'hourly', 'ir_auto_cron');
        wp_safe_redirect(add_query_arg('ir_msg', 'ok', ir_auto_redirect())); exit;
    }
    if (isset($_GET['error'])) { set_transient('ir_auto_err', sanitize_text_field(wp_unslash($_GET['error'])), 300); wp_safe_redirect(add_query_arg('ir_msg', 'no', ir_auto_redirect())); exit; }
    if (isset($_POST['ir_auto_go']) && check_admin_referer('ir_auto', 'ir_auto_nonce')) {
        $o = ir_auto_oauth();
        $cid = trim(sanitize_text_field(wp_unslash($_POST['ir_cid'] ?? ''))); $sec = trim(sanitize_text_field(wp_unslash($_POST['ir_secret'] ?? '')));
        if ($cid !== '') $o['cid'] = $cid; if ($sec !== '') $o['secret'] = $sec;
        update_option('ir_auto_oauth', $o, false);
        if (empty($o['cid']) || empty($o['secret'])) { wp_safe_redirect(add_query_arg('ir_msg', 'chiavi', ir_auto_redirect())); exit; }
        $url = add_query_arg(array_map('rawurlencode', ['client_id' => $o['cid'], 'redirect_uri' => ir_auto_redirect(), 'response_type' => 'code',
            'scope' => 'https://www.googleapis.com/auth/youtube', 'access_type' => 'offline', 'prompt' => 'consent select_account', 'include_granted_scopes' => 'true',
            'state' => wp_create_nonce('ir_auto_oauth')]), 'https://accounts.google.com/o/oauth2/v2/auth');
        wp_redirect($url); exit;
    }
    if (isset($_POST['ir_auto_off']) && check_admin_referer('ir_auto', 'ir_auto_nonce')) {
        $o = ir_auto_oauth();
        if (!empty($o['refresh'])) wp_remote_post('https://oauth2.googleapis.com/revoke', ['timeout' => 10, 'body' => ['token' => $o['refresh']]]);
        $o['refresh'] = ''; $o['access'] = ''; update_option('ir_auto_oauth', $o, false);
        wp_clear_scheduled_hook('ir_auto_cron');
        ir_auto_log('Canale scollegato (le playlist già fatte restano sul canale).');
        wp_safe_redirect(add_query_arg('ir_msg', 'off', ir_auto_redirect())); exit;
    }
});

function ir_auto_page() {
    if (!current_user_can('manage_options')) return; // 4.26.120: chiavi di Google e canale solo per l'amministratore
    $saved = ir_auto_saved(); $msg = ''; $err = '';
    $slots = ir_auto_slots();
    if (isset($_POST['ir_auto_save']) && check_admin_referer('ir_auto', 'ir_auto_nonce')) {
        foreach ((array) ($_POST['ir_auto'] ?? []) as $slot => $v) {
            $slot = (string) $slot; if (!isset($slots[$slot])) continue;
            $v = trim(wp_unslash((string) $v));
            if ($v === '') { unset($saved[$slot]); continue; }
            $id = ir_auto_list_id($v);
            if ($id === '') { $err .= '<br>“' . esc_html($slots[$slot]['name']) . '”: il link non sembra una playlist (deve contenere <code>list=</code>).'; continue; }
            $saved[$slot] = $id;
        }
        update_option('ir_auto_pl', $saved, false);
        $msg = 'Salvato.';
    }
    $o = ir_auto_oauth(); $on = !empty($o['refresh']);
    $state = ir_auto_state(); $q = ir_auto_quota(); $last = get_option('ir_auto_last', []);
    $m = (string) ($_GET['ir_msg'] ?? '');
    $msgs = ['ok' => ['success', 'Fatto! Canale collegato. Le playlist si creano a tappe: puoi premere “Sincronizza adesso” oppure lasciar fare al sito (ogni ora).'],
        'no' => ['error', 'Google non ha dato il permesso: ' . esc_html((string) get_transient('ir_auto_err')) . '. Controlla i passi qui sotto e riprova.'],
        'stato' => ['error', 'Il collegamento è scaduto: premi di nuovo “Collega il canale”.'],
        'chiavi' => ['error', 'Mancano ID client e Client secret.'],
        'off' => ['success', 'Canale scollegato. Le playlist già create restano sul canale.']];
    $tot = 0; $done = 0;
    foreach ($slots as $k => $s) if ($s['sync']) { $tot += count($s['ids']); $done += isset($state[$k]['items']) ? count(array_intersect(array_keys((array) $state[$k]['items']), $s['ids'])) : 0; }
    ?>
    <div class="wrap ir-auto">
      <h1>🚗 Ascolta in auto · playlist del canale</h1>
      <?php if (isset($msgs[$m])) echo '<div class="notice notice-' . $msgs[$m][0] . ' is-dismissible"><p>' . $msgs[$m][1] . '</p></div>'; ?>
      <?php if ($msg) echo '<div class="notice notice-success is-dismissible"><p>' . $msg . '</p></div>'; ?>
      <?php if ($err) echo '<div class="notice notice-error"><p>Non salvati:' . $err . '</p></div>'; ?>

      <div class="ir-auto-box">
        <h2>📼 Le playlist sul tuo canale</h2>
        <?php if ($on) { ?>
          <p class="ir-auto-big">✅ Collegato a <b><?php echo esc_html($o['ch_title'] !== '' ? $o['ch_title'] : 'il tuo canale'); ?></b></p>
          <div class="ir-auto-bar"><span style="width:<?php echo $tot ? round($done * 100 / $tot) : 0; ?>%"></span></div>
          <p><b id="irAuDone"><?php echo (int) $done; ?></b> brani su <?php echo (int) $tot; ?> già nelle playlist. Punti Google di oggi: <b id="irAuLeft"><?php echo (int) ir_auto_left(); ?></b> (ogni brano costa 50; si ricaricano ogni mattina verso le 9).</p>
          <p><button type="button" class="button button-primary button-hero" id="irAuSync">🔄 Sincronizza adesso</button></p>
          <p class="description" id="irAuSt">Il sito lavora anche da solo: ogni ora, e 2 minuti dopo che salvi un brano. La prima volta ci vogliono alcuni giorni (Google permette circa 180 brani al giorno); poi ogni modifica arriva sul canale in pochi minuti.</p>
          <ul class="ir-auto-log" id="irAuLog"><?php foreach (array_slice((array) get_option('ir_auto_log', []), 0, 6) as $l) echo '<li>' . esc_html($l) . '</li>'; ?></ul>
          <form method="post" onsubmit="return confirm('Scollegare il canale? Le playlist già fatte restano.')"><?php wp_nonce_field('ir_auto', 'ir_auto_nonce'); ?><button class="button-link" name="ir_auto_off" value="1">Scollega il canale</button></form>
          <script>
          (function(){var b=document.getElementById('irAuSync'),st=document.getElementById('irAuSt'),lg=document.getElementById('irAuLog'),lf=document.getElementById('irAuLeft'),run=false,tot=0;
            function step(){var f=new FormData();f.append('action','ir_auto_sync');f.append('n','<?php echo esc_js(wp_create_nonce('ir_auto_ajax')); ?>');
              fetch(ajaxurl,{method:'POST',body:f,credentials:'same-origin'}).then(function(r){return r.json();}).then(function(r){
                if(!r||!r.success){st.textContent='Errore: ricarica la pagina e riprova.';run=false;b.disabled=false;return;}
                var d=r.data;tot+=d.ops;lf.textContent=d.left;lg.innerHTML=d.log.map(function(l){var li=document.createElement('li');li.textContent=l;return li.outerHTML;}).join('');
                if(d.todo===-1){st.textContent='Il sito sta già sincronizzando da solo: riprovo tra poco…';return setTimeout(step,15000);}
                if(d.todo>0&&d.ops>0&&!d.stop&&d.left>=120){st.textContent='Fatte '+tot+' operazioni, ne restano circa '+d.todo+'… (puoi lasciare la pagina, continua da solo)';return setTimeout(step,500);}
                run=false;b.disabled=false;
                st.textContent=d.todo>0?('Per oggi basta ('+tot+' operazioni). Ne restano circa '+d.todo+': il sito continua da solo domani.'):('Tutto in pari ✔ ('+tot+' operazioni).');
              }).catch(function(){st.textContent='Connessione interrotta: riprova.';run=false;b.disabled=false;});}
            b.addEventListener('click',function(){if(run)return;run=true;b.disabled=true;st.textContent='Sto lavorando…';step();});})();
          </script>
        <?php } else { ?>
          <p>Collegando il canale, il sito crea <b>una playlist pubblica per ogni cassetta</b> (es. “Italiana '60 · Infinite Rhythms”) e la tiene <b>sempre uguale al sito</b>: se aggiungi, togli o sposti un brano, la playlist si aggiorna da sola. Il tasto “Ascolta in auto” del sito aprirà queste playlist in YouTube Music.</p>
          <details class="ir-auto-steps" open><summary><b>Da fare una volta sola (10 minuti, anche dal telefono)</b></summary>
            <ol>
              <li>Apri <a href="https://console.cloud.google.com/apis/library/youtube.googleapis.com" target="_blank" rel="noopener">Google Cloud → YouTube Data API v3</a> con il tuo account Google (lo stesso progetto della chiave YouTube che hai già va benissimo) e premi <b>Abilita</b> (se dice “Gestisci” è già a posto).</li>
              <li>Apri <a href="https://console.cloud.google.com/auth/branding" target="_blank" rel="noopener">Schermata di consenso OAuth</a>: se lo chiede, premi <b>Inizia</b>, nome app “Infinite Rhythms”, la tua email di supporto, Pubblico <b>Esterno</b>, accetta e <b>Crea</b>.</li>
              <li>Apri <a href="https://console.cloud.google.com/auth/audience" target="_blank" rel="noopener">Pubblico</a> e premi <b>Pubblica app</b> → Conferma. <i>(Importante: se resta “In test”, Google scollega il canale dopo 7 giorni.)</i></li>
              <li>Apri <a href="https://console.cloud.google.com/auth/clients/create" target="_blank" rel="noopener">Crea client</a>: Tipo <b>Applicazione web</b>, nome “Sito”. In <b>URI di reindirizzamento autorizzati</b> premi “Aggiungi URI” e incolla esattamente:<br><code id="irAuRedir"><?php echo esc_html(ir_auto_redirect()); ?></code> <button type="button" class="button button-small" onclick="navigator.clipboard&&navigator.clipboard.writeText(document.getElementById('irAuRedir').textContent);this.textContent='Copiato ✔'">Copia</button><br>Poi <b>Crea</b>.</li>
              <li>Google mostra <b>ID client</b> e <b>Client secret</b>: copiali qui sotto e premi <b>Collega il canale</b>.</li>
              <li>Scegli il tuo account e poi il <b>canale di Infinite Rhythms</b>. Se compare “Google non ha verificato questa app”: tocca <b>Avanzate → Vai a Infinite Rhythms (non sicura)</b> (è normale: l'app è tua e la usi solo tu) e poi <b>Consenti</b>.</li>
            </ol></details>
          <form method="post" class="ir-auto-keys"><?php wp_nonce_field('ir_auto', 'ir_auto_nonce'); ?>
            <label>ID client<br><input class="large-text" name="ir_cid" value="<?php echo esc_attr($o['cid'] ?? ''); ?>" placeholder="123…apps.googleusercontent.com" autocomplete="off"></label>
            <label>Client secret<br><input class="large-text" name="ir_secret" value="" placeholder="<?php echo !empty($o['secret']) ? '•••••• (già salvato)' : 'GOCSPX-…'; ?>" autocomplete="off"></label>
            <p><button class="button button-primary button-hero" name="ir_auto_go" value="1">🔗 Collega il canale</button></p>
          </form>
        <?php } ?>
      </div>

      <div class="ir-auto-box">
        <h2>🚗 Il tasto “Ascolta in auto”</h2>
        <p>In ogni cassetta del sito c'è il tasto <b>“Ascolta in auto”</b>: apre i brani nell'app YouTube Music / YouTube, così la musica continua a schermo spento e su Android Auto. Apre, in ordine: la playlist che incolli qui sotto, altrimenti la playlist del canale (quando è pronta), altrimenti una coda di <b>50 brani a caso</b> della cassetta.</p>
        <p class="description">Nota: nelle app YouTube l'ascolto a schermo spento e in Android Auto è riservato a chi ha YouTube Premium o Music Premium. Per chi non ce l'ha resta il tasto Spotify (se metti le playlist Spotify nelle pagine).</p>
      </div>

      <form method="post">
        <?php wp_nonce_field('ir_auto', 'ir_auto_nonce'); ?>
        <div class="ir-auto-list">
        <?php foreach ($slots as $slot => $s) {
            $ids = $s['ids']; $n = count($ids);
            $cs = $state[$slot] ?? null; $in = $cs ? count(array_intersect(array_keys((array) $cs['items']), $ids)) : 0;
            if (!empty($saved[$slot])) $badge = '<span class="ir-auto-ok">✔ playlist incollata</span>';
            elseif ($cs && !empty($cs['pl'])) $badge = '<span class="' . ($in >= $n - count((array) ($cs['bad'] ?? [])) ? 'ir-auto-ok">✔ sul canale' : 'ir-auto-wip">⏳ sul canale ' . $in . '/' . $n) . '</span>';
            elseif (!$s['sync']) $badge = '<span class="ir-auto-auto">50 a caso</span>';
            else $badge = '<span class="ir-auto-auto">' . ($on ? 'in coda' : 'coda automatica') . '</span>';
            echo '<details class="ir-auto-row"><summary><strong>' . esc_html($s['name']) . '</strong> <span class="ir-auto-n">' . $n . ' brani</span> ' . $badge . '</summary>';
            if ($cs && !empty($cs['pl'])) echo '<p class="ir-auto-b"><a href="' . esc_url('https://www.youtube.com/playlist?list=' . $cs['pl']) . '" target="_blank" rel="noopener">Apri la playlist sul canale ↗</a>' . (!empty($cs['bad']) ? ' · ' . count($cs['bad']) . ' video saltati (non disponibili)' : '') . '</p>';
            if ($n) {
                echo '<p class="ir-auto-b">';
                for ($i = 0; $i < $n; $i += IR_AUTO_MAX) echo '<a class="button" href="' . esc_url(ir_auto_queue_url(array_slice($ids, $i, IR_AUTO_MAX))) . '" target="_blank" rel="noopener">▶ Prova ' . ($i + 1) . '–' . min($n, $i + IR_AUTO_MAX) . '</a> ';
                echo '</p>';
            }
            echo '<label class="description">Playlist fatta da te (facoltativo, vince sulle altre):</label><input class="large-text" type="url" name="ir_auto[' . esc_attr($slot) . ']" value="' . esc_attr(!empty($saved[$slot]) ? 'https://youtube.com/playlist?list=' . $saved[$slot] : '') . '" placeholder="https://youtube.com/playlist?list=…">';
            echo '</details>';
        } ?>
        </div>
        <p><button class="button button-primary" name="ir_auto_save" value="1">Salva le playlist incollate</button></p>
      </form>
      <style>
        .ir-auto-box{background:#fff;border:1px solid #dcdcde;border-left:4px solid #e53935;padding:4px 16px 12px;max-width:760px;border-radius:8px;margin-top:14px}
        .ir-auto-big{font-size:16px}
        .ir-auto-bar{height:10px;background:#f0f0f1;border-radius:6px;overflow:hidden}.ir-auto-bar span{display:block;height:100%;background:#e53935}
        .ir-auto-log{font-size:12px;color:#50575e;margin:8px 0 12px}.ir-auto-log li{margin:2px 0}
        .ir-auto-steps ol{padding-left:18px;margin-left:4px}.ir-auto-steps li{margin:8px 0;line-height:1.5}
        .ir-auto-steps code{word-break:break-all;display:inline-block;margin:4px 0}
        .ir-auto-keys label{display:block;margin:8px 0}
        .ir-auto-list{display:grid;gap:8px;max-width:760px;margin-top:14px}
        .ir-auto-row{background:#fff;border:1px solid #dcdcde;border-radius:8px;padding:10px 12px}
        .ir-auto-row summary{cursor:pointer;display:flex;flex-wrap:wrap;gap:6px;align-items:center}
        .ir-auto-n{color:#646970;font-size:12px}
        .ir-auto-ok,.ir-auto-auto,.ir-auto-wip{border-radius:10px;padding:1px 8px;font-size:12px}
        .ir-auto-ok{background:#e7f6ec;color:#11612b}.ir-auto-auto{background:#f0f0f1;color:#50575e}.ir-auto-wip{background:#fff4e5;color:#8a4b00}
        .ir-auto-b{margin:6px 0 8px}.ir-auto-b .button{margin:0 4px 4px 0}
        @media (max-width:782px){.ir-auto input.large-text{font-size:16px}.ir-auto-b .button{min-height:40px;line-height:38px}.ir-auto-box{padding:4px 12px 12px}}
      </style>
    </div>
    <?php
}
