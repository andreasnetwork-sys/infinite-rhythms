<?php
if (!defined('ABSPATH')) exit;
/* 4.26.28 (05/12/2026) — Dance e House a 100 brani per decennio (Andrea: "completa quelli che mancano dance e house").
   Per ogni decennio sotto 100 si aggiungono brani di queste liste, in ordine, finché arriva a 100; si saltano quelli
   che ci sono già (stesso titolo e inizio dell'artista, in qualunque pagina). Non si tolgono mai brani (Dance '90 ne ha più di 100).
   Regole di Andrea: House = house di Chicago/New York, garage, deep, acid, hip-house, french e UK garage; Dance = Italo disco,
   Eurodance, Hi-NRG, dance da classifica. Brani senza video né scheda: li fa "🎬 Trova i video in blocco". */

function ir_completa_lists() {
    return [
        'house' => ['90' => [
            ['I\'ll Be Your Friend', 'Robert Owens', 1991],
            ['Free', 'Ultra Naté', 1997],
            ['Found a Cure', 'Ultra Naté', 1998],
            ['You Got the Love', 'The Source feat. Candi Staton', 1991],
            ['Everybody Be Somebody', 'Ruffneck feat. Yavahn', 1995],
            ['Get Get Down', 'Paul Johnson', 1999],
            ['Gym Tonic', 'Bob Sinclar', 1998],
            ['Around the World', 'Daft Punk', 1997],
            ['Da Funk', 'Daft Punk', 1995],
            ['Sing It Back', 'Moloko', 1998],
            ['Flat Beat', 'Mr. Oizo', 1999],
            ['Push the Feeling On', 'Nightcrawlers', 1992],
            ['Hideaway', 'De\'Lacy', 1995],
            ['Deep Inside', 'Hardrive', 1993],
            ['Beautiful People', 'Barbara Tucker', 1994],
            ['Too Many Fish', 'Frankie Knuckles feat. Adeva', 1995],
            ['Follow Me', 'Aly-Us', 1992],
            ['Nite Life', 'Kim English', 1994],
            ['Don\'t Laugh', 'Winx', 1995],
            ['Higher State of Consciousness', 'Josh Wink', 1995],
            ['Your Loving Arms', 'Billie Ray Martin', 1994],
            ['You Don\'t Know Me', 'Armand Van Helden feat. Duane Harden', 1999],
            ['The Funk Phenomena', 'Armand Van Helden', 1996],
            ['Deep Burnt', 'Pépé Bradock', 1999],
            ['Runaway', 'Nuyorican Soul feat. India', 1996],
            ['I Can\'t Get No Sleep', 'Masters at Work feat. India', 1993],
            ['100% Pure Love', 'Crystal Waters', 1994],
            ['We Got a Love Thang', 'CeCe Peniston', 1991],
            ['Luv 4 Luv', 'Robin S', 1993],
            ['Pennies from Heaven', 'Inner City', 1992],
            ['Closer', 'Mr. Fingers', 1992],
            ['Do What You Feel', 'Joey Negro', 1991],
            ['Shine On', 'Degrees of Motion', 1992],
            ['Where Love Lives', 'Alison Limerick', 1990],
            ['Get Your Hands Off My Man', 'Junior Vasquez', 1995],
            ['Keep On Jumpin\'', 'Todd Terry feat. Martha Wash & Jocelyn Brown', 1996],
            ['Get Up (Everybody)', 'Byron Stingily', 1997],
            ['Club Lonely', 'Lil Louis & The World', 1992],
            ['Blow Your Whistle', 'DJ Duke', 1993],
            ['Percolator', 'Cajmere', 1992],
            ['Flash', 'Green Velvet', 1995],
            ['Don\'t You Want Me', 'Felix', 1992],
            ['Rhythm Is a Mystery', 'K-Klass', 1991],
            ['Horny', 'Mousse T. vs. Hot \'n\' Juicy', 1998],
            ['1999', 'Cassius', 1999],
            ['Red Alert', 'Basement Jaxx', 1999],
            ['Rendez-Vu', 'Basement Jaxx', 1999],
            ['Fly Life', 'Basement Jaxx', 1997],
            ['King of My Castle', 'Wamdue Project', 1997],
            ['Give Me Love', 'Alcatraz', 1995],
            ['Brighter Days', 'Cajmere feat. Dajaé', 1992],
            ['You Can\'t Hide from Your Bud', 'DJ Sneak', 1996],
            ['Gabriel', 'Roy Davis Jr. feat. Peven Everett', 1996],
            ['Go', 'Moby', 1991],
            ['Feel What You Want', 'Kristine W', 1994],
            ['Groove Is in the Heart', 'Deee-Lite', 1990],
            ['Another Sleepless Night', 'Shawn Christopher', 1991],
            ['Peace', 'Sabrina Johnston', 1991],
            ['Is There Anybody Out There?', 'Bassheads', 1991],
            ['Alright', 'Urban Soul', 1991],
            ['The Colour of Love', 'The Reese Project', 1992],
            ['Big Love', 'Pete Heller', 1999],
            ['I See You Baby', 'Groove Armada feat. Gram\'ma Funk', 1999],
            ['Re-Rewind (The Crowd Say Bo Selecta)', 'Artful Dodger feat. Craig David', 1999],
            ['Sweet Like Chocolate', 'Shanks & Bigfoot', 1999],
            ['Sincere', 'MJ Cole', 1998],
            ['A Little Bit of Luck', 'DJ Luck & MC Neat', 1999],
            ['Jump n\' Shout', 'Basement Jaxx', 1999],
            ['Movin\' Too Fast', 'Artful Dodger & Romina Johnson', 1999],
        ], '2000' => [
            ['Rose Rouge', 'St Germain', 2000],
            ['Another Chance', 'Roger Sanchez', 2001],
            ['Lazy', 'X-Press 2 feat. David Byrne', 2002],
            ['Romeo', 'Basement Jaxx', 2001],
            ['Where\'s Your Head At', 'Basement Jaxx', 2001],
            ['Good Luck', 'Basement Jaxx feat. Lisa Kekaula', 2003],
            ['Love Story (vs. Finally)', 'Layo & Bushwacka!', 2002],
            ['Stupidisco', 'Junior Jack', 2004],
            ['At Night', 'Shakedown', 2001],
            ['My Feeling', 'Junior Jack', 2000],
            ['Thrill Me', 'Junior Jack', 2002],
            ['Hey Hey', 'Dennis Ferrer', 2009],
            ['Body Language', 'Booka Shade', 2005],
            ['Mandarine Girl', 'Booka Shade', 2006],
            ['In White Rooms', 'Booka Shade', 2005],
            ['Flowers', 'Sweet Female Attitude', 2000],
            ['Gotta Get Thru This', 'Daniel Bedingfield', 2001],
            ['Crazy Love', 'MJ Cole', 2000],
            ['Love on My Mind', 'Freemasons feat. Amanda Wilson', 2005],
            ['Watchin\'', 'Freemasons feat. Amanda Wilson', 2005],
            ['Lola\'s Theme', 'The Shapeshifters', 2004],
            ['Back to Basics', 'The Shapeshifters', 2006],
            ['So Much Love to Give', 'Freeloaders feat. The Real Thing', 2005],
            ['We Are Your Friends', 'Justice vs. Simian', 2006],
            ['Ghosts \'n\' Stuff', 'deadmau5 feat. Rob Swire', 2008],
            ['Kiss My Eyes', 'Bob Sinclar', 2003],
            ['It\'s Gonna Be... (A Lovely Day)', 'Brancaccio & Aisher', 2002],
            ['In My Arms', 'Mylo', 2005],
            ['Feel the Vibe (\'til the Morning Comes)', 'Axwell', 2004],
            ['I Found U', 'Axwell feat. Max\'C', 2007],
            ['Leave the World Behind', 'Axwell, Ingrosso, Angello & Laidback Luke feat. Deborah Cox', 2009],
            ['Walking Away', 'The Egg', 2005],
            ['Rejection', 'Martin Solveig', 2004],
            ['Superstylin\'', 'Groove Armada', 2001],
            ['My Friend', 'Groove Armada', 2001],
            ['Lucky Star', 'Superfunk feat. Ron Carroll', 2000],
            ['Woman Trouble', 'Artful Dodger & Robbie Craig feat. Craig David', 2000],
            ['Rise', 'Eddie Amador', 2000],
            ['Love Generation', 'Bob Sinclar feat. Gary Pine', 2005],
            ['Dancin\'', 'Erick Morillo feat. Harry Romero & Jose Nunez', 2004],
            ['I\'m Not Alone', 'Calvin Harris', 2009],
            ['Destination Unknown', 'Alex Gaudino feat. Crystal Waters', 2007],
            ['D.A.N.C.E.', 'Justice', 2007],
            ['Say Hello', 'Deep Dish', 2005],
            ['Flashdance', 'Deep Dish', 2004],
            ['Changes', 'Chris Lake feat. Laura V', 2006],
        ]],
        'dance' => ['80' => [
            ['Hypnotic Tango', 'My Mine', 1983],
            ['Problèmes d\'amour', 'Alexander Robotnick', 1983],
            ['Masterpiece', 'Gazebo', 1982],
            ['Brother Louie', 'Modern Talking', 1986],
            ['Happy Station', 'Fun Fun', 1983],
            ['Spacer Woman', 'Charlie', 1983],
            ['Feel the Drive', 'Doctor\'s Cat', 1983],
            ['Lunatic', 'Gazebo', 1983],
        ], '2000' => [
            ['Castles in the Sky', 'Ian Van Dahl', 2000],
            ['Heaven', 'DJ Sammy & Yanou feat. Do', 2001],
            ['Superstar', 'Novaspace', 2002],
        ]],
    ];
}

add_action('init', function () {
    if (get_option('ir_v42628_done')) return;
    if (isset($_POST['ir_nonce'])) return;
    if (!function_exists('ir_fix_count') || !function_exists('ir_fix_import')) return;
    update_option('ir_v42628_done', 1, true);
    global $wpdb;
    $have = [];
    foreach ($wpdb->get_results("SELECT p.post_title t, (SELECT a.meta_value FROM {$wpdb->postmeta} a WHERE a.post_id=p.ID AND a.meta_key='_ir_artista' LIMIT 1) a
        FROM {$wpdb->posts} p WHERE p.post_type='ir_brano' AND p.post_status NOT IN ('trash','auto-draft','inherit')", ARRAY_A) as $r)
        $have[ir_norm($r['t']) . '|' . substr(ir_norm($r['a'], true), 0, 5)] = 1;
    $log = [];
    foreach (ir_completa_lists() as $g => $decs) {
        if (!ir_page($g)) continue;
        $cnt = ir_fix_count($g);
        foreach ($decs as $d => $list) {
            if (!isset($cnt[$d])) continue;
            $n = count($cnt[$d]); $rows = [];
            foreach ($list as $r) {
                if ($n + count($rows) >= 100) break;
                $k = ir_norm($r[0]) . '|' . substr(ir_norm($r[1], true), 0, 5);
                if (isset($have[$k])) continue;
                $have[$k] = 1; $rows[] = $r;
            }
            $added = $rows ? ir_fix_import($rows, $g, 'ir_imp_completa') : [];
            foreach ($added as $x) $log['aggiunti'][] = $x + ['p' => $g, 'd' => $d];
        }
        if (function_exists('ir_ro_renumber') && function_exists('ir_ro_auto') && ir_ro_auto()) ir_ro_renumber($g);
        $log['conti'][$g] = array_map('count', ir_fix_count($g));
    }
    update_option('ir_completa_log', $log, false);
    update_option('ir_completa_show', 1, false);
    if (function_exists('ir_flush_cache')) ir_flush_cache();
}, 64);

add_action('admin_notices', function () {
    if (!get_option('ir_completa_show') || !current_user_can('edit_posts')) return;
    if (isset($_GET['ir_cmp_ok']) && wp_verify_nonce($_GET['ir_cmp_ok'], 'ir_cmp_ok')) { delete_option('ir_completa_show'); return; }
    $l = (array) get_option('ir_completa_log', []);
    $nm = ['house' => 'House', 'dance' => 'Dance']; $dn = function ($d) { return $d === '2000' ? '2000' : "'" . $d; };
    echo '<div class="notice notice-success"><p><strong>💿 Dance e House completate (4.26.28)</strong> — brani aggiunti: ' . count((array) ($l['aggiunti'] ?? [])) . '. I brani nuovi non hanno ancora video né scheda: “🎬 Trova i video in blocco”.</p>';
    if (!empty($l['conti'])) { $parts = []; foreach ($l['conti'] as $g => $c) { $s = []; foreach ($c as $d => $n) $s[] = $dn($d) . ' <b' . ($n < 100 ? ' style="color:#b32d2e"' : '') . '>' . (int) $n . '</b>'; $parts[] = esc_html($nm[$g] ?? $g) . ': ' . implode(' · ', $s); } echo '<p>Brani per decennio adesso: ' . implode(' &nbsp;|&nbsp; ', $parts) . '</p>'; }
    if (!empty($l['aggiunti'])) { echo '<details><summary>Vedi i brani aggiunti</summary><ul style="list-style:disc;margin-left:20px">'; foreach ($l['aggiunti'] as $x) echo '<li><a href="' . esc_url(get_edit_post_link($x['id'])) . '">' . esc_html($x['l']) . '</a> — ' . esc_html(($nm[$x['p']] ?? $x['p']) . ' ' . $dn($x['d'])) . '</li>'; echo '</ul></details>'; }
    echo '<p><a class="button" href="' . esc_url(add_query_arg('ir_cmp_ok', wp_create_nonce('ir_cmp_ok'))) . '">Ho visto, nascondi</a></p></div>';
});
