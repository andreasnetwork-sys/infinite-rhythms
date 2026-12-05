<?php
if (!defined('ABSPATH')) exit;
/* 4.26.27 (05/12/2026) — House '80 a 100 brani (richiesta di Andrea: "controlla house 80 e completa").
   Il 04/12 House '80 aveva 9 brani. Si aggiungono brani di questa lista, in ordine, finché House '80 arriva a 100
   (si saltano quelli che ci sono già: stesso titolo e stesso artista, in qualunque pagina). Senza video né scheda:
   li fa "🎬 Trova i video in blocco". Solo house di Chicago/New York, garage, acid, hip-house, Detroit e la house
   inglese e italiana 1984–1989 (regola di Andrea per House); tolte quelle da Dance (Ride on Time, The Only Way Is Up…). */

function ir_house80_list() {
    return [
    ['On and On', 'Jesse Saunders', 1984],
    ['Funkin\' with the Drums', 'Farley "Jackmaster" Funk', 1985],
    ['Time to Jack', 'Chip E.', 1985],
    ['Like This', 'Chip E.', 1985],
    ['Music Is the Key', 'J.M. Silk', 1985],
    ['Mystery of Love', 'Mr. Fingers', 1985],
    ['Waiting on My Angel', 'Jamie Principle', 1985],
    ['Set It Off', 'Strafe', 1984],
    ['Your Love', 'Jamie Principle', 1986],
    ['Can You Feel It', 'Mr. Fingers', 1986],
    ['Washing Machine', 'Mr. Fingers', 1986],
    ['Love Can\'t Turn Around', 'Farley "Jackmaster" Funk feat. Darryl Pandy', 1986],
    ['Jack the Groove', 'Raze', 1986],
    ['Bring Down the Walls', 'Robert Owens', 1986],
    ['The Jungle', 'Jungle Wonz', 1986],
    ['I\'ve Lost Control', 'Sleezy D', 1986],
    ['Can\'t Get Enough', 'Liz Torres', 1986],
    ['Acid Tracks', 'Phuture', 1987],
    ['Baby Wants to Ride', 'Frankie Knuckles feat. Jamie Principle', 1987],
    ['House Nation', 'The Housemaster Boyz and the Rude Boy of House', 1986],
    ['Dream Girl', 'Pierre\'s Pfantasy Club', 1987],
    ['Land of Confusion', 'Armando', 1987],
    ['Acid Over', 'Tyree', 1987],
    ['7 Ways to Jack', 'Hercules', 1987],
    ['Ride the Rhythm', 'On the House', 1987],
    ['Pump Up Chicago', 'Mr. Lee', 1987],
    ['Let the Music Use You', 'The Night Writers', 1987],
    ['It\'s All Right', 'Sterling Void', 1987],
    ['Devotion', 'Ten City', 1987],
    ['Take Some Time Out', 'Arnold Jarvis', 1987],
    ['Do It Properly', '2 Puerto Ricans, a Blackman and a Dominican', 1987],
    ['Strings of Life', 'Rhythim Is Rhythim', 1987],
    ['Nude Photo', 'Rhythim Is Rhythim', 1987],
    ['No UFO\'s', 'Model 500', 1985],
    ['Pump Up the Volume', 'M/A/R/R/S', 1987],
    ['This Brutal House', 'Nitro Deluxe', 1987],
    ['House Arrest', 'Krush', 1987],
    ['Carino', 'T-Coy', 1987],
    ['Rok da House', 'The Beatmasters feat. The Cookie Crew', 1987],
    ['Big Fun', 'Inner City', 1988],
    ['Good Life', 'Inner City', 1988],
    ['Break 4 Love', 'Raze', 1988],
    ['Can You Party', 'Royal House', 1988],
    ['Bango (To the Batmobile)', 'Todd Terry Project', 1988],
    ['Weekend', 'Todd Terry Project', 1988],
    ['A Day in the Life', 'Black Riot', 1988],
    ['Turn Up the Bass', 'Tyree feat. Kool Rock Steady', 1988],
    ['Acid Thunder', 'Fast Eddie', 1988],
    ['Yo Yo Get Funky!', 'Fast Eddie', 1988],
    ['Where\'s Your Child?', 'Bam Bam', 1988],
    ['This Is Acid', 'Maurice', 1988],
    ['The Poke', 'Adonis', 1988],
    ['Video Clash', 'Lil Louis', 1988],
    ['Jack to the Sound of the Underground', 'Hithouse', 1988],
    ['Right Back to You', 'Ten City', 1988],
    ['Useless (I Don\'t Need You Now)', 'Kym Mazelle', 1988],
    ['Runaway Girl', 'Sterling Void', 1988],
    ['If You Should Need a Friend', 'Blaze', 1988],
    ['Reachin\'', 'Phase II', 1988],
    ['You\'re Gonna Miss Me', 'Turntable Orchestra', 1988],
    ['I\'ll House You', 'Jungle Brothers', 1988],
    ['Yeah Buddy', 'Royal House', 1988],
    ['Get Real', 'Paul Rutherford', 1988],
    ['Rock to the Beat', 'Reese', 1989],
    ['Heat It Up', 'Wee Papa Girl Rappers feat. Two Men and a Drum Machine', 1988],
    ['The Party', 'Kraze', 1988],
    ['Theme from S-Express', 'S\'Express', 1988],
    ['Superfly Guy', 'S\'Express', 1988],
    ['Doctorin\' the House', 'Coldcut feat. Yazz and the Plastic Population', 1988],
    ['We Call It Acieed', 'D. Mob feat. Gary Haisman', 1988],
    ['Beat Dis', 'Bomb the Bass', 1988],
    ['Don\'t Make Me Wait', 'Bomb the Bass', 1988],
    ['Burn It Up', 'The Beatmasters with P.P. Arnold', 1988],
    ['Voodoo Ray', 'A Guy Called Gerald', 1988],
    ['Stakker Humanoid', 'Humanoid', 1988],
    ['Release Your Body', 'Bang the Party', 1988],
    ['That\'s the Way Love Is', 'Ten City', 1989],
    ['What About This Love', 'Mr. Fingers', 1989],
    ['Ain\'t Nobody Better', 'Inner City', 1989],
    ['Got to Get You Back', 'Kym Mazelle', 1989],
    ['Donnie', 'The It', 1989],
    ['Get Busy', 'Mr. Lee', 1989],
    ['Let It Roll', 'Doug Lazy', 1989],
    ['It Is Time to Get Funky', 'D. Mob feat. LRS', 1989],
    ['Pacific State', '808 State', 1989],
    ['Sueño Latino', 'Sueño Latino', 1989],
    ['Numero uno', 'Starlight', 1989],
    ['Grand Piano', 'Mixmaster', 1989],
    ['Welcome', 'Gino Latino', 1989],
    ['Rich in Paradise', 'FPI Project', 1989],
    ['Pump Up the Jam', 'Technotronic feat. Felly', 1989],
    ['Touch Me', '49ers', 1989],
    ];
}

add_action('init', function () {
    if (get_option('ir_v42627_done')) return;
    if (isset($_POST['ir_nonce'])) return;
    if (!function_exists('ir_fix_count') || !function_exists('ir_fix_import') || !ir_page('house')) return;
    update_option('ir_v42627_done', 1, true);
    global $wpdb;
    $have = [];
    foreach ($wpdb->get_results("SELECT p.post_title t, (SELECT a.meta_value FROM {$wpdb->postmeta} a WHERE a.post_id=p.ID AND a.meta_key='_ir_artista' LIMIT 1) a
        FROM {$wpdb->posts} p WHERE p.post_type='ir_brano' AND p.post_status NOT IN ('trash','auto-draft','inherit')", ARRAY_A) as $r)
        $have[ir_norm($r['t']) . '|' . substr(ir_norm($r['a'], true), 0, 5)] = 1;
    $cnt = ir_fix_count('house'); $n = isset($cnt['80']) ? count($cnt['80']) : 0;
    $rows = [];
    foreach (ir_house80_list() as $r) {
        if ($n + count($rows) >= 100) break;
        $k = ir_norm($r[0]) . '|' . substr(ir_norm($r[1], true), 0, 5);
        if (isset($have[$k])) continue;
        $have[$k] = 1; $rows[] = $r;
    }
    $added = $rows ? ir_fix_import($rows, 'house', 'ir_imp_house80') : [];
    if (function_exists('ir_ro_renumber') && function_exists('ir_ro_auto') && ir_ro_auto()) ir_ro_renumber('house');
    $cnt = ir_fix_count('house');
    update_option('ir_house80_log', ['prima' => $n, 'aggiunti' => $added, 'dopo' => isset($cnt['80']) ? count($cnt['80']) : 0], false);
    update_option('ir_house80_show', 1, false);
    if (function_exists('ir_flush_cache')) ir_flush_cache();
}, 63);

add_action('admin_notices', function () {
    if (!get_option('ir_house80_show') || !current_user_can('edit_posts')) return;
    if (isset($_GET['ir_h80_ok']) && wp_verify_nonce($_GET['ir_h80_ok'], 'ir_h80_ok')) { delete_option('ir_house80_show'); return; }
    $l = (array) get_option('ir_house80_log', []);
    echo '<div class="notice notice-success"><p><strong>🏠 House \'80 completata (4.26.27):</strong> prima ' . (int) ($l['prima'] ?? 0) . ' brani, aggiunti ' . count((array) ($l['aggiunti'] ?? [])) . ', adesso <b>' . (int) ($l['dopo'] ?? 0) . '</b>. I brani nuovi non hanno ancora video né scheda: li trova “🎬 Trova i video in blocco” (scegli la pagina House).</p>';
    if (!empty($l['aggiunti'])) { echo '<details><summary>Vedi i brani aggiunti</summary><ul style="list-style:disc;margin-left:20px">'; foreach ($l['aggiunti'] as $x) echo '<li><a href="' . esc_url(get_edit_post_link($x['id'])) . '">' . esc_html($x['l']) . '</a></li>'; echo '</ul></details>'; }
    echo '<p><a class="button" href="' . esc_url(add_query_arg('ir_h80_ok', wp_create_nonce('ir_h80_ok'))) . '">Ho visto, nascondi</a></p></div>';
});
