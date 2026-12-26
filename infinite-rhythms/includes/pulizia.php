<?php
if (!defined('ABSPATH')) exit;
/* 4.26.26 — 🧹 Pulizia prima del lancio (Infinite Rhythms → Pulizia prima del lancio).
   Elenca le cose di prova (articoli e pagine di WordPress, commenti, ricordi del vecchio Muro, voti al sito, cuori, quiz, statistiche):
   Andrea spunta quello che vuole togliere e preme un pulsante. Articoli, pagine e commenti vanno nel CESTINO (recuperabili);
   cuori, quiz e statistiche si azzerano (non si recuperano: per questo non sono mai spuntati in partenza). */

add_action('admin_menu', function () {
    add_submenu_page('infinite-rhythms', 'Pulizia prima del lancio', '🧹 Pulizia prima del lancio', 'manage_options', 'ir-pulizia', 'ir_pul_page');
}, 30);

/* sembra una prova? (per spuntare in partenza) */
function ir_pul_test($txt) {
    $t = mb_strtolower(remove_accents(wp_strip_all_tags((string) $txt)));
    return (bool) preg_match('~\b(prova|test|testo di prova|altervista|lorem|ciao mondo|hello world|esempio|sample|commentatore di wordpress|wordpress commenter|marco)\b~', $t);
}

function ir_pul_items() {
    $out = ['posts' => [], 'pages' => [], 'comments' => [], 'muro' => [], 'voti' => []];
    foreach (get_posts(['post_type' => 'post', 'post_status' => ['publish', 'draft', 'pending', 'private', 'future'], 'posts_per_page' => 200]) as $p)
        $out['posts'][] = ['id' => $p->ID, 't' => get_the_title($p) ?: '(senza titolo)', 'd' => get_the_date('d/m/Y', $p), 'ck' => true, 'url' => get_permalink($p)];
    $keep = [];
    foreach (ir_pages() as $pg) if (!empty($pg['url'])) $keep[untrailingslashit($pg['url'])] = 1;
    $st = ir_settings();
    foreach (['cs_url', 'diz_url', 'anni_url', 'giochi_url', 'privacy_url'] as $k) if (!empty($st[$k])) $keep[untrailingslashit($st[$k])] = 1;
    foreach (get_posts(['post_type' => 'page', 'post_status' => ['publish', 'draft', 'pending', 'private'], 'posts_per_page' => 200]) as $p) {
        $c = (string) $p->post_content;
        if (strpos($c, '[infinite_rhythms') !== false) continue; // pagine del sito: mai
        if (isset($keep[untrailingslashit(get_permalink($p))])) continue;
        if ((int) get_option('page_on_front') === $p->ID) continue;
        $sample = $p->post_name === 'sample-page' || $p->post_name === 'pagina-di-esempio' || ir_pul_test($p->post_title);
        $out['pages'][] = ['id' => $p->ID, 't' => get_the_title($p) ?: '(senza titolo)', 'd' => get_the_date('d/m/Y', $p), 'ck' => $sample, 'url' => get_permalink($p)];
    }
    foreach (get_comments(['status' => 'all', 'number' => 500, 'type' => 'comment']) as $c) {
        $pt = get_post_type($c->comment_post_ID);
        $row = ['id' => (int) $c->comment_ID, 'a' => $c->comment_author ?: '(anonimo)', 't' => wp_trim_words(wp_strip_all_tags($c->comment_content), 22), 'd' => mysql2date('d/m/Y H:i', $c->comment_date),
            'st' => $c->comment_approved === '1' ? 'approvato' : ($c->comment_approved === 'spam' ? 'spam' : 'da approvare'), 'ck' => ir_pul_test($c->comment_author . ' ' . $c->comment_content)];
        if ($pt === 'ir_muro') $out['muro'][] = $row;
        elseif ($pt === 'ir_voti') { $s = (int) get_comment_meta($c->comment_ID, 'ir_stelle', true); $row['t'] = str_repeat('★', $s) . ' ' . wp_trim_words((string) get_comment_meta($c->comment_ID, 'ir_testo', true), 22); $row['ck'] = ir_pul_test($c->comment_author . ' ' . get_comment_meta($c->comment_ID, 'ir_testo', true)); $out['voti'][] = $row; }
        else { $row['t'] .= ' — su «' . get_the_title($c->comment_post_ID) . '»'; $row['ck'] = true; $out['comments'][] = $row; }
    }
    return $out;
}

function ir_pul_page() {
    if (!current_user_can('manage_options')) return;
    $done = null;
    if (!empty($_POST['ir_pul']) && check_admin_referer('ir_pul')) {
        $done = [];
        foreach ((array) ($_POST['post'] ?? []) as $id) { $id = (int) $id; if ($id && in_array(get_post_type($id), ['post', 'page'], true) && wp_trash_post($id)) $done[] = '🗑 ' . get_the_title($id); }
        foreach ((array) ($_POST['com'] ?? []) as $id) { $id = (int) $id; if ($id && wp_trash_comment($id)) $done[] = '🗑 commento n. ' . $id; }
        if (!empty($_POST['likes'])) { delete_option('ir_likes'); $done[] = '❤️ cuori azzerati'; }
        if (!empty($_POST['quiz'])) { delete_option('ir_gq_board'); delete_option('ir_gq_players'); delete_option('ir_fg_board'); $done[] = '🎮 classifica e giocatori del quiz azzerati'; }
        if (!empty($_POST['stats'])) { delete_option('ir_stats'); delete_option('ir_stats_pages'); update_option('ir_counter', ['total' => 0, 'views' => 0, 'day' => '', 'today' => 0], false); $done[] = '📈 visite e contatore azzerati'; }
        if (!empty($_POST['brani_cestino'])) { $n = 0; foreach (get_posts(['post_type' => 'ir_brano', 'post_status' => 'trash', 'posts_per_page' => -1, 'fields' => 'ids']) as $id) if (wp_delete_post($id, true)) $n++; $done[] = '🗑 svuotato il cestino dei brani (' . $n . ')'; }
        update_option('ir_cache_ver', (int) get_option('ir_cache_ver', 1) + 1);
        if (function_exists('ir_flush_cache')) ir_flush_cache();
    }
    $it = ir_pul_items();
    $likes = function_exists('ir_likes_all') ? array_sum(ir_likes_all()) : 0;
    $gq = get_option('ir_gq_board', []); $gqn = is_array($gq) ? count($gq) : 0;
    $pl = get_option('ir_gq_players', []); $pln = is_array($pl) ? count($pl) : 0;
    $stc = get_option('ir_counter', []); $vis = (int) ($stc['total'] ?? 0);
    $tr = (int) wp_count_posts('ir_brano')->trash;
    ?>
    <div class="wrap ir-pul"><h1>🧹 Pulizia prima del lancio</h1>
    <style>.ir-pul .card{max-width:860px;padding:14px 18px;margin:14px 0}.ir-pul h2{margin:.2em 0 .5em;font-size:17px}.ir-pul label.row{display:flex;gap:10px;align-items:flex-start;padding:9px 0;border-top:1px solid #eee;line-height:1.4}.ir-pul label.row:first-of-type{border-top:0}.ir-pul input[type=checkbox]{margin-top:3px;transform:scale(1.25)}.ir-pul small{color:#666}.ir-pul .none{color:#777;font-style:italic}.ir-pul .bar{position:sticky;bottom:0;background:#fff;padding:12px 0;border-top:1px solid #ddd;max-width:860px}.ir-pul .bar .button{font-size:15px;padding:6px 18px;height:auto}.ir-pul .warn{color:#b32d2e}@media(max-width:782px){.ir-pul .bar .button{width:100%}}</style>
    <?php if ($done !== null): ?><div class="notice notice-success"><p><strong>Fatto.</strong> <?php echo $done ? esc_html(implode(' · ', $done)) : 'Non avevi spuntato niente.'; ?></p><p>Quello che è nel cestino si recupera da Articoli / Pagine / Commenti → Cestino per 30 giorni.</p></div><?php endif; ?>
    <p>Qui trovi le cose rimaste dalle prove. <strong>Spunta quello che vuoi togliere</strong> e premi il pulsante in fondo. Ho già spuntato quello che sembra di prova (articolo di esempio, pagina di esempio, commenti con "prova", "test", "Altervista", "Marco"…): controlla prima di premere.</p>
    <form method="post"><?php wp_nonce_field('ir_pul'); ?><input type="hidden" name="ir_pul" value="1">
    <?php
    $box = function ($title, $help, $rows, $name, $fmt) {
        echo '<div class="card"><h2>' . esc_html($title) . '</h2><p><small>' . esc_html($help) . '</small></p>';
        if (!$rows) echo '<p class="none">Niente da togliere.</p>';
        foreach ($rows as $r) echo '<label class="row"><input type="checkbox" name="' . $name . '[]" value="' . (int) $r['id'] . '"' . checked(!empty($r['ck']), true, false) . '><span>' . $fmt($r) . '</span></label>';
        echo '</div>';
    };
    $box('📝 Articoli di WordPress', 'Il sito non usa gli articoli del blog: di solito c’è solo quello di esempio ("Ciao mondo!" / "Il primo articolo").', $it['posts'], 'post', function ($r) { return '<strong>' . esc_html($r['t']) . '</strong> <small>(' . esc_html($r['d']) . ') · <a href="' . esc_url($r['url']) . '" target="_blank">guarda</a></small>'; });
    $box('📄 Pagine di WordPress non usate dal sito', 'Le pagine del sito (generi, Amarcord, Dizionario, Chi sono, Giochi, Privacy, Home) non compaiono qui.', $it['pages'], 'post', function ($r) { return '<strong>' . esc_html($r['t']) . '</strong> <small>(' . esc_html($r['d']) . ') · <a href="' . esc_url($r['url']) . '" target="_blank">guarda</a></small>'; });
    $c = function ($r) { return '<strong>' . esc_html($r['a']) . '</strong> <small>' . esc_html($r['d']) . ' · ' . esc_html($r['st']) . '</small><br>' . esc_html($r['t']); };
    $box('💬 Commenti di WordPress', 'Commenti agli articoli e alle pagine (per esempio il commento di prova arrivato con il trasloco da Altervista).', $it['comments'], 'com', $c);
    if ($it['muro']) $box('📌 Vecchio Muro dei ricordi', 'Il Muro non c’è più sul sito: questi sono i messaggi rimasti salvati. Se non ti servono, spuntali e toglili.', $it['muro'], 'com', $c);
    $box('⭐ Voti al sito', 'Tutti i voti e i pareri. Togli quelli che hai lasciato tu per provare.', $it['voti'], 'com', $c);
    ?>
    <div class="card"><h2>🔄 Da azzerare</h2><p><small class="warn">Questi non vanno nel cestino: una volta azzerati non si recuperano. Per questo non sono spuntati.</small></p>
      <label class="row"><input type="checkbox" name="likes" value="1"><span><strong>Cuori ❤️ dei brani</strong> <small>(oggi <?php echo (int) $likes; ?> cuori in tutto)</small></span></label>
      <label class="row"><input type="checkbox" name="quiz" value="1"><span><strong>Classifica e giocatori del quiz</strong> <small>(<?php echo (int) $gqn; ?> righe in classifica, <?php echo (int) $pln; ?> giocatori)</small></span></label>
      <label class="row"><input type="checkbox" name="stats" value="1"><span><strong>Visite e contatore</strong> <small>(<?php echo (int) $vis; ?> visite contate finora): così dal lancio conti solo i visitatori veri</small></span></label>
      <label class="row"><input type="checkbox" name="brani_cestino" value="1"><span><strong>Svuota il cestino dei brani</strong> <small>(<?php echo (int) $tr; ?> brani nel cestino, compresi i doppioni tolti nella 4.26.25): meglio aspettare di aver controllato che non manchi niente</small></span></label>
    </div>
    <div class="bar"><button class="button button-primary" onclick="return confirm('Tolgo le cose spuntate? Articoli, pagine e commenti vanno nel cestino; cuori, quiz e visite spuntati si azzerano.')">🧹 Togli le cose spuntate</button></div>
    </form></div>
    <?php
}
