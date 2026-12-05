<?php
if (!defined('ABSPATH')) exit;
/* 4.26.25 (05/12/2026) — correzioni ai brani e storie di Hit, Rock e Italiana (approvate da Andrea: "si vai").
   1. Correzioni segnalate nei documenti claude/hit-lista-brani.md e claude/italiana-lista-brani.md: brani nella pagina
      sbagliata, titoli/artisti/anni sbagliati, doppioni (nel cestino: recuperabili 30 giorni).
      Ogni brano è cercato con l'ID dell'Excel del 04/12/2026 e controllato col titolo; se l'ID non torna si cerca per titolo.
   2. Conti: Hit, Rock e Italiana a 100 brani per decennio. Dove sono più di 100 si tolgono (cestino) brani dei pacchetti
      di Claude, prima quelli della lista qui sotto, poi quelli senza video più recenti; i brani di Andrea non si toccano mai.
      Dove sono meno di 100 si aggiungono brani di riserva (controllati: non presenti in nessuna pagina).
   3. "La storia" di Hit, Rock e Italiana (includes/storia-*.html), solo se la pagina non ne ha già una: si modifica da
      Impostazioni → pagina → La storia. */

function ir_fix_find($id, $title, $art = '') {
    $want = ir_norm($title);
    $p = $id ? get_post($id) : null;
    if ($p && $p->post_type === 'ir_brano' && !in_array($p->post_status, ['trash', 'auto-draft', 'inherit'], true)
        && strpos(ir_norm($p->post_title), $want) !== false) return (int) $p->ID;
    global $wpdb;
    foreach ($wpdb->get_results("SELECT p.ID, p.post_title, (SELECT a.meta_value FROM {$wpdb->postmeta} a WHERE a.post_id=p.ID AND a.meta_key='_ir_artista' LIMIT 1) artista
        FROM {$wpdb->posts} p WHERE p.post_type='ir_brano' AND p.post_status NOT IN ('trash','auto-draft','inherit')", ARRAY_A) as $r) {
        if (ir_norm($r['post_title']) !== $want && strpos(ir_norm($r['post_title']), $want) === false) continue;
        if ($art !== '' && strpos(ir_norm((string) $r['artista']), ir_norm($art)) === false) continue;
        return (int) $r['ID'];
    }
    return 0;
}
/* Sposta un brano in un'altra pagina in un posto a caso (scambio con un brano dei pacchetti di Claude: ordine sparso). */
function ir_fix_move($id, $to) {
    global $wpdb;
    $max = (int) $wpdb->get_var($wpdb->prepare("SELECT MAX(p.menu_order) FROM {$wpdb->posts} p JOIN {$wpdb->postmeta} m ON m.post_id=p.ID AND m.meta_key='_ir_genere'
        WHERE p.post_type='ir_brano' AND p.post_status NOT IN ('trash','auto-draft') AND m.meta_value=%s", $to));
    update_post_meta($id, '_ir_genere', $to);
    update_post_meta($id, '_ir_gen_ok', 'andrea');
    $mate = $wpdb->get_row($wpdb->prepare("SELECT p.ID, p.menu_order FROM {$wpdb->posts} p
        JOIN {$wpdb->postmeta} g ON g.post_id=p.ID AND g.meta_key='_ir_genere' AND g.meta_value=%s
        JOIN {$wpdb->postmeta} i ON i.post_id=p.ID AND i.meta_key='_ir_imp' AND i.meta_value<>''
        WHERE p.post_type='ir_brano' AND p.post_status NOT IN ('trash','auto-draft','inherit') AND p.ID<>%d ORDER BY RAND() LIMIT 1", $to, $id), ARRAY_A);
    if ($mate) {
        $wpdb->update($wpdb->posts, ['menu_order' => (int) $mate['menu_order']], ['ID' => $id]);
        $wpdb->update($wpdb->posts, ['menu_order' => $max + 1], ['ID' => (int) $mate['ID']]); clean_post_cache((int) $mate['ID']);
    } else $wpdb->update($wpdb->posts, ['menu_order' => $max + 1], ['ID' => $id]);
    clean_post_cache($id);
}
function ir_fix_label($id) { return get_the_title($id) . ' – ' . get_post_meta($id, '_ir_artista', true); }

/* Brani per decennio di una pagina: [decennio => [ID…]] */
function ir_fix_count($g) {
    global $wpdb;
    $p = ir_page($g); $decs = $p ? array_values(ir_page_decs($p)) : [];
    $out = []; foreach ($decs as $d) $out[$d] = [];
    foreach ($wpdb->get_results($wpdb->prepare("SELECT p.ID, (SELECT y.meta_value FROM {$wpdb->postmeta} y WHERE y.post_id=p.ID AND y.meta_key='_ir_anno' LIMIT 1) anno
        FROM {$wpdb->posts} p JOIN {$wpdb->postmeta} m ON m.post_id=p.ID AND m.meta_key='_ir_genere' AND m.meta_value=%s
        WHERE p.post_type='ir_brano' AND p.post_status NOT IN ('trash','auto-draft','inherit')", $g), ARRAY_A) as $r) {
        $d = ir_dec_of($r['anno'], $decs);
        if ($d !== '') $out[$d][] = (int) $r['ID'];
    }
    return $out;
}

add_action('init', function () {
    if (get_option('ir_v42625_done')) return;
    if (isset($_POST['ir_nonce'])) return;
    if (!function_exists('ir_norm') || !function_exists('ir_import_key')) return;
    update_option('ir_v42625_done', 1, true);
    $log = ['spostati' => [], 'corretti' => [], 'cestino' => [], 'tolti' => [], 'aggiunti' => [], 'conti' => [], 'storie' => [], 'non_trovati' => []];

    /* 1a. Spostamenti: [ID dell'Excel, titolo, pezzo dell'artista, pagina nuova, anno giusto (facoltativo)] */
    $moves = [
        [2880, 'Ticket to Ride', 'beatles', 'rock'],
        [1640, 'In the Midnight Hour', 'pickett', 'pop'],
        [3199, 'Respect', 'aretha', 'pop', 1967],
        [3200, 'Dock of the Bay', 'otis', 'pop'],
        [2733, 'Prisencolinensinainciusol', 'celentano', 'italiana'],
        [2763, 'Tornerai', 'homo', 'italiana'],
        [1623, 'Quelli che benpensano', 'frankie', 'italiana'],
        [3373, 'Somewhere Only We Know', 'keane', 'rock'],
        [1655, 'Stan', 'eminem', 'pop'], [1688, 'No One', 'alicia', 'pop'], [1726, 'Umbrella', 'rihanna', 'pop'],
        [1735, 'Back to Black', 'amy', 'pop'], [1732, 'Apologize', 'timbaland', 'pop'], [1681, 'Bad Romance', 'gaga', 'pop'],
        [1285, 'Walk Like an Egyptian', 'bangles', 'rock'],
    ];
    foreach ($moves as $m) {
        $id = ir_fix_find($m[0], $m[1], $m[2]);
        if (!$id) { $log['non_trovati'][] = $m[1]; continue; }
        if (!empty($m[4])) update_post_meta($id, '_ir_anno', (string) $m[4]);
        if (get_post_meta($id, '_ir_genere', true) !== $m[3]) ir_fix_move($id, $m[3]);
        $log['spostati'][] = ['id' => $id, 'l' => ir_fix_label($id), 'to' => $m[3]];
    }
    /* 1b. Titoli, artisti e anni: [ID, titolo attuale, titolo giusto o '', artista giusto o '', anno giusto o 0, avviso da verificare] */
    $edits = [
        [2875, 'Non son segno di te', 'Non son degno di te', '', 1964, ''],
        [2430, 'Il nastro rosa', 'Con il nastro rosa', 'Lucio Battisti', 0, ''],
        [2879, "strana espressione nei tuoi occhi", '', '', 1966, 'Anno cambiato da 1963 a 1966 (uscita del disco dei Rokes): controlla'],
        [2434, "chi dice no", "C'è chi dice no", '', 0, ''],
        [1575, "What's Love Got To Do With It", '', '', 1984, ''],
        [2921, "Booker T", 'Green Onions', "Booker T. & the M.G.'s", 1962, ''],
        [3381, 'Eleanor Rigby', 'Eleanor Rigby', '', 0, ''],
    ];
    foreach ($edits as $e) {
        $id = ir_fix_find($e[0], $e[1]);
        if (!$id) { $log['non_trovati'][] = $e[1]; continue; }
        if ($e[2] !== '') wp_update_post(['ID' => $id, 'post_title' => wp_slash($e[2])]);
        if ($e[3] !== '') update_post_meta($id, '_ir_artista', wp_slash($e[3]));
        if ($e[4]) update_post_meta($id, '_ir_anno', (string) $e[4]);
        if ($e[5] !== '') { $c = get_post_meta($id, '_ir_ai_check', true); $c = is_array($c) ? $c : []; $c[] = $e[5]; update_post_meta($id, '_ir_ai_check', $c); }
        $log['corretti'][] = ['id' => $id, 'l' => ir_fix_label($id)];
    }
    /* 1c. Doppioni (resta l'altra copia): [ID, titolo, pezzo dell'artista, quale resta] */
    $trash = [
        [3371, 'Happy Together', 'turtles', "resta quella dei Turtles del 1967"],
        [3370, 'California Dreamin', 'mamas', "resta quella in Hit '60"],
        [2777, "That's the way", 'k', "resta (That's the Way) I Like It in Hit '70"],
        [1600, 'Smalltown Boy', 'somerville', "resta quella dei Bronski Beat in Dance '80"],
        [1244, 'Bette Davis Eyes', 'carnes', "resta quella in Hit '80"],
        [1249, 'Sweet Dreams', 'eurythmics', "resta quella in Hit '80"],
        [1533, 'Blind', 'hercules', "resta quella in House 2000"],
        [3330, 'Everybody Hurts', '', "resta quella dei R.E.M. in Rock '90 (questa non aveva pagina né artista)"],
    ];
    foreach ($trash as $t) {
        $id = ir_fix_find($t[0], $t[1], $t[2]);
        if (!$id || (int) $id !== (int) $t[0]) { $log['non_trovati'][] = $t[1]; continue; } // per i doppioni solo l'ID esatto
        $l = ir_fix_label($id);
        if (wp_trash_post($id)) $log['cestino'][] = ['id' => $id, 'l' => $l, 'w' => $t[3]];
    }

    /* 2. Conti a 100 per decennio. */
    $cut = [ // brani dei pacchetti di Claude da togliere per primi se un decennio supera 100
        'pop' => ['In the Year 2525', 'Sugar, Sugar', 'Aquarius/Let the Sunshine In', 'Bubbly', 'Fireflies', 'Low', 'Kids', 'Home', 'Party in the U.S.A.'],
        'rock' => ['Paralyzer', 'Savior', 'Bent', 'Woman', 'Hanging by a Moment', "You Ain't Seen Nothing Yet", 'Under the Milky Way'],
        'italiana' => ['Furia', 'Vaffanculo', 'Insieme: 1992'],
    ];
    $add = [ // riserve: [titolo, artista, anno]
        'pop' => [
            '60' => [['Return to Sender', 'Elvis Presley', 1962], ["Let's Twist Again", 'Chubby Checker', 1961], ["Cathy's Clown", 'The Everly Brothers', 1960]],
            '70' => [['Yesterday Once More', 'Carpenters', 1973], ['Lovely Day', 'Bill Withers', 1977], ['Seasons in the Sun', 'Terry Jacks', 1973], ["Jive Talkin'", 'Bee Gees', 1975], ['Silly Love Songs', 'Wings', 1976]],
            '80' => [['Wind Beneath My Wings', 'Bette Midler', 1988], ['Nikita', 'Elton John', 1985], ['Through the Barricades', 'Spandau Ballet', 1986]],
            '90' => [['Mambo No. 5 (A Little Bit of...)', 'Lou Bega', 1999], ["Say You'll Be There", 'Spice Girls', 1996], ['Tic Tic Tac', 'Carrapicho', 1996], ['Quit Playing Games (with My Heart)', 'Backstreet Boys', 1996]],
            '2000' => [['Say It Right', 'Nelly Furtado', 2006], ['Unfaithful', 'Rihanna', 2006], ['Sweet About Me', 'Gabriella Cilmi', 2008]],
        ],
        'rock' => [
            '60' => [['Eight Miles High', 'The Byrds', 1966], ['Fire', 'The Crazy World of Arthur Brown', 1968], ['Pictures of Lily', 'The Who', 1967]],
            '70' => [['Wild World', 'Cat Stevens', 1970], ['Father and Son', 'Cat Stevens', 1970]],
            '90' => [['(Everything I Do) I Do It for You', 'Bryan Adams', 1991], ['Mysterious Ways', 'U2', 1991], ['Closing Time', 'Semisonic', 1998], ['Lightning Crashes', 'Live', 1994], ['Glycerine', 'Bush', 1994]],
            '2000' => [],
        ],
        'italiana' => [
            '60' => [['Non credere', 'Mina', 1969], ['Il barattolo', 'Gianni Meccia', 1960], ['Nata per me', 'Adriano Celentano', 1961], ["Che cosa c'è", 'Gino Paoli', 1963]],
            '70' => [["Chi non lavora non fa l'amore", 'Adriano Celentano e Claudia Mori', 1970], ['Domani è un altro giorno', 'Ornella Vanoni', 1971], ['Tuca tuca', 'Raffaella Carrà', 1971]],
            '80' => [['Notte rosa', 'Umberto Tozzi', 1981], ['Maledetta primavera', 'Loretta Goggi', 1981]],
            '90' => [['Gli uomini non cambiano', 'Mia Martini', 1992], ['Sotto questo sole', 'Paolo Vallesi e Francesco Baccini', 1990]],
            '2000' => [['Tre parole', 'Valeria Rossi', 2001], ['Dedicato a te', 'Le Vibrazioni', 2003]],
        ],
    ];
    global $wpdb;
    $titles = []; foreach ($wpdb->get_col("SELECT post_title FROM {$wpdb->posts} WHERE post_type='ir_brano' AND post_status NOT IN ('trash','auto-draft','inherit')") as $t) $titles[ir_norm($t)] = 1;
    foreach (['pop', 'rock', 'italiana'] as $g) {
        if (!ir_page($g)) continue;
        $cnt = ir_fix_count($g);
        foreach ($cnt as $d => $ids) {
            $n = count($ids);
            if ($n > 100) { // togli i brani di Claude in più
                $cand = [];
                foreach ($ids as $id) { if (!get_post_meta($id, '_ir_imp', true)) continue; $cand[$id] = get_the_title($id); }
                $order = [];
                foreach ($cut[$g] as $want) foreach ($cand as $id => $t) if (ir_norm($t) === ir_norm($want) && !in_array($id, $order, true)) $order[] = $id;
                $rest = array_diff(array_keys($cand), $order);
                usort($rest, function ($a, $b) { $va = get_post_meta($a, '_ir_youtube', true) ? 1 : 0; $vb = get_post_meta($b, '_ir_youtube', true) ? 1 : 0; return $va !== $vb ? $va - $vb : $b - $a; });
                foreach (array_merge($order, $rest) as $id) {
                    if ($n <= 100) break;
                    $l = ir_fix_label($id);
                    if (wp_trash_post($id)) { $log['tolti'][] = ['id' => $id, 'l' => $l, 'p' => $g, 'd' => $d]; $n--; }
                }
            } elseif ($n < 100 && !empty($add[$g][$d])) { // aggiungi riserve
                $rows = [];
                foreach ($add[$g][$d] as $r) { if ($n + count($rows) >= 100) break; if (isset($titles[ir_norm($r[0])])) continue; $rows[] = $r; $titles[ir_norm($r[0])] = 1; }
                if ($rows) {
                    $l = ir_fix_import($rows, $g);
                    foreach ($l as $x) $log['aggiunti'][] = $x + ['p' => $g, 'd' => $d];
                }
            }
        }
        if (function_exists('ir_import_mix')) ir_import_mix($g);
        $log['conti'][$g] = array_map('count', ir_fix_count($g));
    }

    /* 3. Le storie, solo dove mancano. */
    $st = ['pop' => ['Cinquant\'anni di successi: la storia delle Hit', 'storia-pop.html'], 'rock' => ['Chitarre, palchi e leggende: la storia del rock', 'storia-rock.html'], 'italiana' => ['Cantare in italiano: la storia della nostra musica', 'storia-italiana.html']];
    $list = array_values(ir_pages()); $ch = false;
    foreach ($list as &$p) {
        if (!isset($st[$p['key']]) || trim(wp_strip_all_tags((string) $p['storia'])) !== '') continue;
        $html = (string) @file_get_contents(IR_DIR . 'includes/' . $st[$p['key']][1]);
        if ($html === '') continue;
        $p['storia'] = $html; if (trim((string) $p['storia_t']) === '') $p['storia_t'] = $st[$p['key']][0];
        $log['storie'][] = $p['nome']; $ch = true;
    }
    unset($p);
    if ($ch) { update_option('ir_pages', $list); $GLOBALS['ir_pages_dirty'] = true; }

    update_option('ir_fix_42625', $log, false);
    update_option('ir_fix_42625_show', 1, false);
    delete_transient('ir_like_ids');
    if (function_exists('ir_flush_cache')) ir_flush_cache();
}, 62);

/* Inserisce brani di riserva (come i pacchetti: senza video, scheda da fare con "🎬 Trova i video in blocco"). */
function ir_fix_import($rows, $g, $tag = 'ir_fix_42625') {
    global $wpdb;
    $max = (int) $wpdb->get_var($wpdb->prepare("SELECT MAX(p.menu_order) FROM {$wpdb->posts} p JOIN {$wpdb->postmeta} m ON m.post_id=p.ID AND m.meta_key='_ir_genere'
        WHERE p.post_type='ir_brano' AND p.post_status NOT IN ('trash','auto-draft') AND m.meta_value=%s", $g));
    $out = [];
    foreach ($rows as $r) {
        $id = wp_insert_post(['post_type' => 'ir_brano', 'post_status' => 'publish', 'post_title' => wp_slash($r[0]), 'menu_order' => ++$max, 'meta_input' => [
            '_ir_genere' => $g, '_ir_artista' => wp_slash($r[1]), '_ir_anno' => (string) (int) $r[2], '_ir_youtube' => '', '_ir_versione' => '', '_ir_curiosita' => '',
            '_ir_ai_check' => ['Scheda da fare: “🎬 Trova i video in blocco” con “Rifai anche la scheda”, oppure ✨ Compila con l’IA', 'Manca il video: usa “🎬 Trova i video in blocco”'],
            '_ir_gen_ok' => 'ia', '_ir_imp' => $tag]], true);
        if (is_wp_error($id) || !$id) continue;
        $out[] = ['id' => $id, 'l' => $r[0] . ' – ' . $r[1]];
    }
    return $out;
}

/* Avviso in Bacheca con il resoconto. */
add_action('admin_notices', function () {
    if (!get_option('ir_fix_42625_show') || !current_user_can('edit_posts')) return;
    if (isset($_GET['ir_fix_ok']) && wp_verify_nonce($_GET['ir_fix_ok'], 'ir_fix_ok')) { delete_option('ir_fix_42625_show'); return; }
    $l = (array) get_option('ir_fix_42625', []);
    $nm = ['pop' => 'Hit', 'rock' => 'Rock', 'italiana' => 'Italiana'];
    $dn = function ($d) { return $d === '2000' ? '2000' : "'" . $d; };
    $li = function ($arr, $f) { $o = ''; foreach ((array) $arr as $x) $o .= '<li>' . $f($x) . '</li>'; return $o; };
    $lnk = function ($id, $t) { return '<a href="' . esc_url(get_edit_post_link($id)) . '">' . esc_html($t) . '</a>'; };
    echo '<div class="notice notice-success"><p><strong>🧹 Correzioni ai brani fatte (4.26.25)</strong></p>';
    if (!empty($l['conti'])) { echo '<p><strong>Brani per decennio adesso:</strong> '; $parts = [];
        foreach ($l['conti'] as $g => $c) { $s = []; foreach ($c as $d => $n) $s[] = $dn($d) . ' <b' . ($n != 100 ? ' style="color:#b32d2e"' : '') . '>' . (int) $n . '</b>'; $parts[] = esc_html($nm[$g] ?? $g) . ': ' . implode(' · ', $s); }
        echo implode(' &nbsp;|&nbsp; ', $parts) . '</p>'; }
    echo '<details><summary>Vedi tutto quello che è cambiato</summary>';
    if (!empty($l['spostati'])) echo '<p><b>Spostati di pagina:</b></p><ul style="list-style:disc;margin-left:20px">' . $li($l['spostati'], function ($x) use ($lnk, $nm) { return $lnk($x['id'], $x['l']) . ' → ' . esc_html($nm[$x['to']] ?? $x['to']); }) . '</ul>';
    if (!empty($l['corretti'])) echo '<p><b>Titolo, artista o anno corretti:</b></p><ul style="list-style:disc;margin-left:20px">' . $li($l['corretti'], function ($x) use ($lnk) { return $lnk($x['id'], $x['l']); }) . '</ul>';
    if (!empty($l['cestino'])) echo '<p><b>Doppioni messi nel cestino</b> (si recuperano da Brani → Cestino per 30 giorni):</p><ul style="list-style:disc;margin-left:20px">' . $li($l['cestino'], function ($x) { return esc_html($x['l']) . ' <em>(' . esc_html($x['w']) . ')</em>'; }) . '</ul>';
    if (!empty($l['tolti'])) echo '<p><b>Brani dei pacchetti tolti per stare a 100</b> (nel cestino):</p><ul style="list-style:disc;margin-left:20px">' . $li($l['tolti'], function ($x) use ($nm, $dn) { return esc_html($x['l']) . ' — ' . esc_html(($nm[$x['p']] ?? $x['p']) . ' ' . $dn($x['d'])); }) . '</ul>';
    if (!empty($l['aggiunti'])) echo '<p><b>Brani nuovi per arrivare a 100</b> (senza video: li trova “🎬 Trova i video in blocco”):</p><ul style="list-style:disc;margin-left:20px">' . $li($l['aggiunti'], function ($x) use ($lnk, $nm, $dn) { return $lnk($x['id'], $x['l']) . ' — ' . esc_html(($nm[$x['p']] ?? $x['p']) . ' ' . $dn($x['d'])); }) . '</ul>';
    if (!empty($l['storie'])) echo '<p><b>Storie scritte:</b> ' . esc_html(implode(', ', $l['storie'])) . ' (si modificano da Impostazioni → pagina → La storia).</p>';
    if (!empty($l['non_trovati'])) echo '<p><b>Non trovati</b> (forse già corretti da te): ' . esc_html(implode(', ', $l['non_trovati'])) . '</p>';
    echo '</details><p><a class="button" href="' . esc_url(add_query_arg('ir_fix_ok', wp_create_nonce('ir_fix_ok'))) . '">Ho visto, nascondi</a></p></div>';
});
