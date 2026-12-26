<?php
/**
 * 4.26.238 — "🩺 Controlla le biografie" (nato dai Masterboy, che avevano testo e foto di Ice MC).
 * Il 26/12/2026 sono state lette tutte le 845 biografie pubblicate: qui c'è l'elenco di quelle che parlano di un altro.
 * "Sistema": cerca la voce giusta (irWiki severa: nome uguale + almeno un brano del sito nominato nella voce); se non c'è,
 * la scheda torna in bozza (sul sito il nome non si apre più). Prima di toccare una scheda salva tutto in _ir_bc_bak: "Rimetti com'era" annulla.
 * Nessuna scheda viene cancellata. Una voce sparisce dall'elenco appena la sua pagina di Wikipedia cambia.
 */
if (!defined('ABSPATH')) exit;

function ir_bc_known() {
    // [ID, nome, voce di Wikipedia sbagliata, dubbio (vuoto = sicuramente sbagliata), 'foto' = il testo va bene, via solo la foto]
    return [
        [1841, 'Joe Smooth', 'Don Joe', ''],
        [1843, 'Ralphi Rosario', 'World, Hold On (Children of the Sky)', ''],
        [1850, 'Phats & Small Present Mutant Disco', 'Love and the Russian Winter', ''],
        [1851, 'Cunnie Williams', 'Comme un aimant', ''],
        [1852, 'Soulsearcher', 'Axwell', ''],
        [1856, 'Dogma', 'Dogma (film)', ''],
        [1857, 'Sandy B', 'Sandy Denny', ''],
        [1860, 'Boris Dlugosch', 'Sing It Back', ''],
        [1861, 'Lood', 'Lalala', ''],
        [1862, 'Angel Moraes', 'Alice Braga', ''],
        [1864, 'e-N', 'David Guetta', ''],
        [1865, 'Gusto', 'Gusto', ''],
        [1870, 'Bobby D’Ambrosio & Michelle Weeks', 'Attore bambino', ''],
        [1872, 'Eddie Amador', 'Deep Dish', ''],
        [1873, 'Harry Choo Choo Romero', 'Erick Morillo', ''],
        [1877, 'Soul Vision', 'Soul (film)', ''],
        [1880, 'Who Da Funk · Jessica Eve', 'Le Guess Who?', ''],
        [1883, 'Michelle Weeks', 'The Madison', ''],
        [1885, 'Superchumbo', 'Neil Tennant', ''],
        [1888, 'Kings of Tomorrow', 'Europe', ''],
        [1889, 'Soul Central', 'Musica afroamericana', ''],
        [1890, 'Peace Division', 'Natural Blues', ''],
        [1891, 'Simon', 'Paul Simon', ''],
        [1893, 'Hermani', 'Herman Melville', ''],
        [1896, 'X-Press 2', 'Rotta x casa di Dio', ''],
        [1897, 'The Goodfellas', 'Goodfellas', ''],
        [1899, 'Octave One', 'One Love (album Blue)', ''],
        [1901, 'Luis Radio', 'Radio m2o', ''],
        [1903, 'Légo', 'LEGO', ''],
        [1904, 'La Vania', 'Sanremo - La grande sfida', ''],
        [1905, 'Kid Crème', 'La bella musica', ''],
        [1906, 'Isolée', 'Hawaii', ''],
        [1907, 'Hatiras', 'Sezen Aksu', ''],
        [1908, 'Hacienda', 'The Haçienda', ''],
        [1909, 'Dirty Gringo', 'Sabrina Salerno', ''],
        [1910, 'DATAR', 'Bologna', ''],
        [1911, 'Dajaé', 'Ultra Naté', ''],
        [1913, 'ATFC', 'Sometime Samurai', ''],
        [1916, 'DJ Gregory', 'DJ Yung Vamp', ''],
        [1918, 'Crydajam', 'Guy-Manuel de Homem-Christo', ''],
        [1919, 'Dan Mela & Louie B', 'Robin Williams', ''],
        [1921, 'Del Gado', 'Street Legal (serie televisiva 1987)', ''],
        [1922, 'DJ Chus', 'Alex Uhlmann', ''],
        [1924, 'G-Club', 'The Night Skinny', ''],
        [1925, 'Grant Nelson', 'Cary Grant', ''],
        [1926, 'Knee Deep', 'Knee Deep in the Hoopla', ''],
        [1928, 'Louie Vega & Jay Sinister Séalee, Life Starring Julie McKnight', 'Until One', ''],
        [1929, 'Majestic 12', 'Majestic 12', ''],
        [1939, 'Shannon', 'Shannon Lee', ''],
        [1941, 'Dead Or Alive', 'Dead or Alive', ''],
        [1958, 'Sandra', 'Sandra Bullock', ''],
        [1963, 'Rockwell', 'Sam Rockwell', ''],
        [1985, 'Spargo', 'Spargo', ''],
        [1988, 'A Caus’ Des Garçons', 'One Shot \'80 Volume 11', ''],
        [1998, 'Scotch', 'S.C.O.T.C.H.', ''],
        [2017, 'Cappella', 'Cappella degli Scrovegni', ''],
        [2020, 'Digital Boys', 'Beastie Boys', ''],
        [2022, 'Systematic', 'Systematic Chaos', ''],
        [2023, 'Nikita', 'Nikita (film)', ''],
        [2026, 'Maxx', 'Bass Persuades', ''],
        [2037, 'Masterboy', 'Ice MC', ''],
        [2041, 'Gala', 'Met Gala (album)', ''],
        [2043, 'Einstein Dr. Dj', 'Eins, Zwei, Polizei', ''],
        [2046, 'Frank ‘O’ Moiraghi', 'Dr. Feelx', ''],
        [2048, 'Steam System', 'Arc System Works', ''],
        [2049, 'Co.Ro.', 'Mike Dean (produttore discografico)', ''],
        [2050, 'Mars Plastic', 'Thirty Seconds to Mars', ''],
        [2053, 'Aladino', 'Aladino e la lampada meravigliosa', ''],
        [2055, 'DJ H.', 'Hip hop (genere musicale)', ''],
        [2058, 'Sharada House Gang', 'Gigi D\'Agostino', ''],
        [2059, 'The Outhere Brothers', 'Molella', ''],
        [2061, 'Ramirez', 'Sara Ramírez', ''],
        [2062, 'B.B.E', 'Naughty Boy', ''],
        [2063, 'Paraje', 'Hit Mania Dance', ''],
        [2065, 'Jinny', 'Johnny Dorelli', ''],
        [2066, 'JT Company', 'Justine Mattera', ''],
        [2068, '2 In A Room', 'Escape room', ''],
        [2069, 'New Atlantic & BERRi', 'Partito Nazionalista Basco', ''],
        [2070, 'Baffa', 'Nel tepore del ballo', ''],
        [2072, 'JK', 'J. K. Rowling', ''],
        [2073, 'Fluxland', 'Hit Mania Dance 3', ''],
        [2074, 'Nina', 'Nina Kraviz', ''],
        [2078, 'M.U.T.E.', 'Nicky Romero', ''],
        [2080, 'Loft', 'Alessandro Di Battista', ''],
        [2083, 'Daydream', 'Daydream Nation', ''],
        [2087, 'Amos', 'Tori Amos', ''],
        [2090, 'Mauro Pilato & Max Monti', 'Gam Gam', ''],
        [2091, 'Bamble B', 'Hit Mania Dance 2001', ''],
        [2093, 'T 42', 'T. Rex (album)', ''],
        [2096, 'House Of Glass', 'In a Glass House', ''],
        [2102, 'The Underdog Project', 'Amy Adams', ''],
        [2105, 'Deepswing', 'Hit Mania Dance Champions 2001', ''],
        [2109, 'Different Gear', 'Different Gear, Still Speeding', ''],
        [2110, 'Goosebump', 'Ryan Gosling', ''],
        [2115, 'Exch Pop True', 'Hit Mania Dance Estate 2003', ''],
        [2116, 'Moonlight', 'Moonlight (film 2016)', ''],
        [2122, 'Love Connection', 'Basic Connection', ''],
        [2125, 'Unconditional', 'Unconditional', ''],
        [2126, 'York', 'New York', ''],
        [2127, 'Lorna', 'Lorna Shore', ''],
        [2128, 'Erika', 'Erika Mann', ''],
        [2131, 'Safeway', 'Chris Pratt', ''],
        [2136, 'The Drill', 'Drill', ''],
        [2137, 'Mattara', 'Maurício Mattar', ''],
        [2144, 'A Touch Of Class', 'ATB (disc jockey)', ''],
        [2147, 'Negrocan', 'Hit Mania Dance 2001', ''],
        [2148, 'Mabel', 'Mabel (cantante)', ''],
        [2152, 'Cristian Marchi', 'Marc Anthony', ''],
        [2155, 'Supafly', 'Molella', ''],
        [2158, 'Room 5', 'Escape room', ''],
        [2159, 'Tim Deluxe', 'Nightmare Before Christmas', ''],
        [2160, 'Roman Flügel', 'Frantic', ''],
        [2161, 'Oscar G & Ralph Falcon', 'Ennio Morricone', ''],
        [2162, 'Cassius', 'Muhammad Ali', ''],
        [2172, 'Black', 'Musica afroamericana', ''],
        [2204, 'R.E.M.', 'Skrillex', ''],
        [2222, 'Kè', 'Santos (disc jockey)', ''],
        [2249, 'Bebe', 'Bebe Buell', ''],
        [3411, 'K.C. and the Sunshine Band', 'Colonne sonore di Grand Theft Auto', ''],
        [3498, 'Kansas', 'Kansas', ''],
        [3508, 'Heart', 'Heart (EP)', ''],
        [3525, 'Rush', 'DJ Rush', ''],
        [3526, 'Joan Jett & the Blackhearts', 'The Runaways (gruppo musicale)', ''],
        [3598, 'Creed', 'Creed of Chaos', ''],
        [3635, 'Nicola Di Bari', 'Nicola Conte (musicista)', ''],
        [3655, 'I Gens', 'Ottomix', ''],
        [3675, 'Saffron Hill', 'Saffron Hill', ''],
        [3679, 'Le mele verdi', 'Clan Celentano', ''],
        [3689, 'La Banda dei Bucanieri', 'Filmografia della Metro-Goldwyn-Mayer', ''],
        [3691, 'I fratelli Balestra', 'Nati il 16 luglio', ''],
        [3713, 'Sara Kappa', 'Sara Landry', ''],
        [3714, 'La banda di Tom', 'Banco del Mutuo Soccorso', ''],
        [3716, 'I nostri figli – Nora Orlandi', 'Rudy Zerbi', ''],
        [3721, 'Coro di Augusto Martelli.', 'Nati il 4 dicembre', ''],
        [3727, 'I Papaveri Blu', 'Statistiche del Festival di Sanremo', ''],
        [3733, 'I Sorrisi', 'Jake La Furia', ''],
        [3739, 'Stefania Mantelli – Le mele verdi', 'Personaggi di My Little Pony - L\'amicizia è magica', ''],
        [3742, 'I Monelli Spaziali', 'Episodi di Animaniacs (prima stagione)', ''],
        [3747, 'Walter Rodi', 'Persone di nome Walter', ''],
        [3751, 'I coccodrilli', 'Classe di ferro', ''],
        [3752, 'I drago', 'Persone di nome Tony', ''],
        [5277, 'Hercules', 'Hercules and Love Affair', ''],
        [5279, 'Mr. Lee', 'Dave Lee', ''],
        [5282, 'Ten City', 'Blaze (gruppo musicale statunitense)', ''],
        [5296, 'Bam Bam', 'WestBam', ''],
        [5310, 'Humanoid', 'Humanoid', ''],
        [5317, 'Starlight', 'Lady Starlight (cantante)', ''],
        [5318, 'Mixmaster', 'Mixmaster Morris', ''],
        [5333, 'Aly-Us', 'Musica house', ''],
        [5337, 'Felix', 'Felix Jaehn', ''],
        [1858, 'Ministers De La Funk', 'Erick Morillo', 'racconta solo Erick Morillo, che era uno del gruppo'],
        [1866, 'Lil Mo Yin Yang', 'Erick Morillo', 'racconta solo Erick Morillo, che era metà del duo'],
        [1900, 'Africanism – Martin Solveig', 'Africanism', 'il testo è giusto, la foto non c\'entra: tolgo solo la foto', 'foto'],
        [1994, 'Paris Latino', 'Paris Latino', 'è il titolo di una canzone dei Bandolero'],
        [2035, 'Z100', 'Molella', 'parla di Molella: non sono sicuro che Z100 sia lui'],
        [2089, 'Pavesi Sound', 'Gian Piero Reverberi', 'parla di Gian Piero Reverberi: collegamento non sicuro'],
        [2094, 'More', 'Billy More', 'parla di Billy More: non sono sicuro che sia lo stesso'],
        [2107, 'S.M.S.', 'Mastafive', 'parla di Mastafive: forse è un altro S.M.S.'],
        [2130, 'The Supermen Lovers (feat. Mani Hoffman)', 'Starlight (The Supermen Lovers)', 'parla della canzone, non del gruppo'],
        [2133, 'INNA', 'Inna (album)', 'parla soprattutto di un suo album'],
        [2142, 'Michael Gray', 'The Weekend (Michael Gray)', 'parla soprattutto della canzone'],
        [2146, 'Supermode', 'Tell Me Why (Supermode)', 'parla della canzone, non del progetto'],
        [2214, 'Rosana', 'Rosana (album)', 'parla di un suo album, non di lei'],
        [2243, 'Gotye (feat. Kimbra)', 'Somebody That I Used to Know', 'parla della canzone, non di lui'],
        [3530, 'John Cougar', 'John Cougar', 'parla di un suo disco, non di lui'],
        [3700, 'I Cavalieri dell Re', 'Nati il 25 febbraio', 'il testo è giusto, la foto è di Renzo Arbore: tolgo solo la foto', 'foto'],
        [5288, 'Krush', 'Krush', 'spiega solo che il nome è usato da più artisti'],
        [5302, 'Paul Rutherford', 'Persone di nome Paul', 'testo generico, senza fatti veri'],
    ];
}
/** Schede controllate a mano in cui il titolo di Wikipedia è diverso dal nome ma l'artista è giusto. */
function ir_bc_ok() { return [1853, 1879, 1932, 1948, 1970, 1997, 2029, 2034, 2038, 2040, 2045, 2054, 2060, 2064, 2092, 2123, 2143, 2171, 2195, 2209, 2216, 2232, 2233, 2240, 3410, 3412, 3447, 3465, 3490, 3533, 3612, 3618, 3646, 3652, 3657, 3668, 3696, 3698, 3705, 3712, 3718, 3720, 3724, 5155, 5206, 5257, 5285, 5297, 5325, 5335, 5340]; }

/** Biografie già scritte e verificate: id => [voce di Wikipedia, titolo inglese (per la foto), testo]. */
function ir_bc_ready() {
    return [2037 => ['https://en.wikipedia.org/wiki/Masterboy', 'Masterboy',
        '<p>I <strong>Masterboy</strong> sono un gruppo eurodance tedesco di Walldorf, nato nel 1990 dai DJ e produttori <strong>Tommy Schleh</strong> ed <strong>Enrico Zabler</strong>. Quell\'anno esce <em>Dance to the Beat</em>, seguito nel 1991 dal primo album, <em>The Masterboy Family</em>.</p>'
        . '<h4>Gli anni d\'oro</h4>'
        . '<p>La svolta arriva nel 1993 con la voce di <strong>Trixi Delgado</strong> e con <em>I Got to Give It Up</em>, il brano che apre al gruppo le classifiche europee. Nel 1994 <strong>Feel the Heat of the Night</strong> arriva al 2° posto in Francia e all\'8° in Germania, e l\'album <em>Different Dreams</em> sale fino al 4° posto in Francia. Seguono <em>Is This the Love</em>, <em>Generation of Love</em> e, nel 1996, <em>Land of Dreaming</em>.</p>'
        . '<h4>I cambi di voce e il ritorno</h4>'
        . '<p>Nel 1996 Trixi Delgado lascia il posto a Linda Rocco, poi nel 1999 arriva Annabell Kay. Trixi torna nel 2002, ma l\'anno dopo il gruppo si scioglie. Nel 2013 Schleh, Zabler e Delgado si ritrovano per i concerti dedicati agli anni \'90, e nel 2018 pubblicano <em>Are You Ready (We Love the 90s)</em>, il primo singolo in quindici anni.</p>']];
}
function ir_bc_title($url) { return preg_match('~/wiki/([^#?]+)~', (string) $url, $m) ? str_replace('_', ' ', rawurldecode($m[1])) : ''; }
function ir_bc_key($s) {
    $s = preg_replace('/\s*\([^)]*\)\s*$/', '', html_entity_decode((string) $s, ENT_QUOTES, 'UTF-8'));
    $s = trim(preg_replace('/[^a-z0-9]+/', ' ', strtolower(remove_accents(str_replace('&', ' and ', $s)))));
    return str_replace(' ', '', preg_replace(['/^(the|i|gli|le|il|lo|la|l) (?=.)/', '/\b(and|e)\b/'], '', $s));
}
/** Le schede pubblicate da sistemare: [id, nome, voce, dubbio, tipo, sicura]. */
function ir_bc_list() {
    $o = []; $seen = [];
    foreach (ir_bc_known() as $r) {
        $seen[$r[0]] = 1; $p = get_post($r[0]);
        if (!$p || $p->post_type !== 'ir_artista' || $p->post_status !== 'publish' || get_post_meta($r[0], '_ir_bc_do', true) === 'breve') continue;
        $foto = ($r[4] ?? '') === 'foto';
        if (ir_bc_title(get_post_meta($r[0], '_ir_wiki', true)) !== $r[2]) continue; // già cambiata: non si tocca
        if (get_post_meta($r[0], '_ir_bc_keep', true) || ($foto && !get_post_meta($r[0], '_ir_foto', true))) continue;
        $o[] = [$r[0], $p->post_title, $r[2], $r[3], $foto ? 'foto' : '', $r[3] === '' || $foto];
    }
    foreach (get_posts(['post_type' => 'ir_artista', 'post_status' => 'publish', 'numberposts' => -1, 'orderby' => 'title', 'order' => 'ASC']) as $p) {
        if (isset($seen[$p->ID]) || in_array($p->ID, ir_bc_ok(), true) || get_post_meta($p->ID, '_ir_bc_keep', true)) continue;
        $w = ir_bc_title(get_post_meta($p->ID, '_ir_wiki', true));
        if ($w === '' || ir_bc_key($w) === ir_bc_key($p->post_title)) continue;
        $o[] = [$p->ID, $p->post_title, $w, 'il titolo della voce è diverso dal nome: controlla', '', false];
    }
    return $o;
}
const IR_BC_META = ['_ir_wiki', '_ir_foto', '_ir_foto_credit', '_ir_gallery', '_ir_bio_ai'];

/** Salva com'era la scheda, una volta sola ('_ir_bc_br' = com'era da nascosta, prima della biografia breve). */
function ir_bc_backup($id, $key = '_ir_bc_bak') {
    if (metadata_exists('post', $id, $key)) return;
    $b = ['html' => (string) get_post_field('post_content', $id, 'raw'), 'st' => get_post_status($id), 'm' => []];
    foreach (IR_BC_META as $k) if (metadata_exists('post', $id, $k)) $b['m'][$k] = (string) get_post_meta($id, $k, true);
    update_post_meta($id, $key, wp_slash($b));
}
function ir_bc_restore($id, $key = '_ir_bc_bak') {
    $b = get_post_meta($id, $key, true);
    if (!is_array($b)) return false;
    foreach (IR_BC_META as $k) { if (isset($b['m'][$k])) update_post_meta($id, $k, wp_slash($b['m'][$k])); else delete_post_meta($id, $k); }
    wp_update_post(['ID' => $id, 'post_content' => wp_slash($b['html']), 'post_status' => $b['st']]);
    if ($key === '_ir_bc_br') { delete_post_meta($id, $key); update_post_meta($id, '_ir_bc_do', 'hide'); return true; }
    foreach (['_ir_bc_bak', '_ir_bc_br', '_ir_bc_do', '_ir_bc_fix'] as $k) delete_post_meta($id, $k); // tornata la scheda di prima, la piccola correzione non vale più
    return true;
}

/** Schede nascoste dal controllo per cui c'è una biografia breve pronta (bio-brevi.php): id => [fonte, voce per la foto, testo]. */
function ir_bc_brevi_list() {
    return array_filter(ir_bc_brevi(), function ($id) {
        return get_post_type($id) === 'ir_artista' && get_post_status($id) === 'draft' && get_post_meta($id, '_ir_bc_do', true) === 'hide';
    }, ARRAY_FILTER_USE_KEY);
}

/* 4.26.239 — "Piccole correzioni": una frase o una foto della galleria, senza toccare il resto della scheda.
   Ognuna si annulla da sola (_ir_bc_fix ricorda cosa è cambiato), a parte da "Rimetti com'era" che riporta la biografia di prima. */
/** id => [nome, spiegazione, 'testo', [testo da cercare => testo giusto]] oppure [nome, spiegazione, 'foto', nome del file su Wikimedia]. */
function ir_bc_fixes() {
    return [
        1852 => ['Soulsearcher', 'tolgo la foto degli Slade, un altro gruppo', 'foto', 'Slade_18041977_01_400.jpg'],
        2204 => ['R.E.M.', 'tolgo dalla galleria la foto dei Pavement, un altro gruppo', 'foto', 'Pavement,_the_band,_in_Tokyo.jpg'],
        2172 => ['Black', 'tolgo dalla galleria la foto di una radio', 'foto', '2023022603_Elan_Connect_frontalseitlich_links_(2)_2023.jpg'],
        5282 => ['Ten City', '«sonorità R&ouse ed» diventa «sonorità R&B e house ed»', 'testo', ['R&amp;ouse ed' => 'R&amp;B e house ed', 'R&ouse ed' => 'R&amp;B e house ed']],
        1860 => ['Boris Dlugosch', '«nato ad Amburgo il 2 August 1968» diventa «di Amburgo, nato il 2 agosto 1968»', 'testo', ['nato ad Amburgo il 2 August 1968' => 'di Amburgo, nato il 2 agosto 1968']],
        3616 => ['Marco Masini', '«nel 1864 (ops, pardon, nel 1964!)» diventa «nel 1964»', 'testo', ['nel 1864 (ops, pardon, nel 1964!)' => 'nel 1964']],
    ];
}
/** Cosa c'è da cambiare adesso in questa scheda, o null se l'errore non c'è (già corretto anche a mano). */
function ir_bc_fix_find($id) {
    $f = ir_bc_fixes()[$id] ?? null; $p = $f ? get_post($id) : null;
    if (!$p || $p->post_type !== 'ir_artista') return null;
    if ($f[2] === 'testo') {
        foreach ($f[3] as $old => $new) if (strpos($p->post_content, $old) !== false) return ['t' => 'testo', 'old' => $old, 'new' => $new];
        return null;
    }
    $g = json_decode((string) get_post_meta($id, '_ir_gallery', true), true);
    foreach (is_array($g) ? array_values($g) : [] as $i => $x) if (strpos(rawurldecode((string) ($x['src'] ?? '')), $f[3]) !== false) return ['t' => 'foto', 'i' => $i, 'x' => $x];
    return null;
}
function ir_bc_fix_text($id, $from, $to) {
    $h = (string) get_post_field('post_content', $id, 'raw'); $at = strpos($h, $from);
    if ($at === false) return false;
    $r = wp_update_post(['ID' => $id, 'post_content' => wp_slash(substr_replace($h, $to, $at, strlen($from)))]);
    return $r && !is_wp_error($r);
}
function ir_bc_fix_do($id) {
    $c = ir_bc_fix_find($id); if (!$c) return false;
    if ($c['t'] === 'testo') { if (!ir_bc_fix_text($id, $c['old'], $c['new'])) return false; }
    else {
        $g = array_values(json_decode((string) get_post_meta($id, '_ir_gallery', true), true));
        array_splice($g, $c['i'], 1); update_post_meta($id, '_ir_gallery', wp_slash(wp_json_encode($g)));
    }
    update_post_meta($id, '_ir_bc_fix', wp_slash($c));
    return true;
}
/** Annulla solo quella correzione: quello che è stato modificato dopo resta. */
function ir_bc_fix_undo($id) {
    $c = get_post_meta($id, '_ir_bc_fix', true); if (!is_array($c)) return false;
    if ($c['t'] === 'testo') { if (!ir_bc_fix_text($id, $c['new'], $c['old'])) return false; }
    else {
        $g = json_decode((string) get_post_meta($id, '_ir_gallery', true), true); $g = is_array($g) ? array_values($g) : [];
        array_splice($g, (int) $c['i'], 0, [$c['x']]); update_post_meta($id, '_ir_gallery', wp_slash(wp_json_encode($g)));
    }
    delete_post_meta($id, '_ir_bc_fix');
    return true;
}
function ir_bc_check() {
    check_ajax_referer('ir_art_bulk');
    $id = (int) ($_POST['id'] ?? 0);
    if (!$id || get_post_type($id) !== 'ir_artista' || !current_user_can('edit_post', $id)) wp_send_json_error(['msg' => 'scheda non trovata']);
    return $id;
}
add_action('wp_ajax_ir_bc_do', function () {
    $id = ir_bc_check(); $do = (string) ($_POST['do'] ?? '');
    if ($do === 'undo') { if (!ir_bc_restore($id)) wp_send_json_error(['msg' => 'niente da rimettere']); ir_flush_cache(); wp_send_json_success(); }
    if ($do === 'keep') { update_post_meta($id, '_ir_bc_keep', 1); wp_send_json_success(); }
    if ($do === 'fix' || $do === 'unfix') {
        if (!($do === 'fix' ? ir_bc_fix_do($id) : ir_bc_fix_undo($id))) wp_send_json_error(['msg' => $do === 'fix' ? 'l\'errore non c\'è più: niente da cambiare' : 'la frase è stata cambiata dopo: niente da rimettere']);
        ir_flush_cache(); wp_send_json_success();
    }
    if ($do === 'unbreve') { if (!ir_bc_restore($id, '_ir_bc_br')) wp_send_json_error(['msg' => 'niente da nascondere']); ir_flush_cache(); wp_send_json_success(); }
    if (!in_array($do, ['hide', 'foto', 'ready', 'save', 'breve'], true)) wp_send_json_error(['msg' => 'azione sconosciuta']);
    $html = '';
    if ($do === 'ready') { $r = ir_bc_ready()[$id] ?? null; if (!$r) wp_send_json_error(['msg' => 'testo non trovato']); $html = $r[2]; $url = $r[0]; $ai = 1; }
    if ($do === 'breve') { $r = ir_bc_brevi_list()[$id] ?? null; if (!$r) wp_send_json_error(['msg' => 'già fatta, o scheda non più nascosta']); $html = $r[2]; $url = $r[0]; $ai = 1; ir_bc_backup($id, '_ir_bc_br'); }
    if ($do === 'save') {
        $html = wp_kses_post(wp_unslash($_POST['html'] ?? '')); $url = esc_url_raw(wp_unslash($_POST['url'] ?? '')); $ai = empty($_POST['ai']) ? 0 : 1;
        if (trim(wp_strip_all_tags($html)) === '' || $url === '') wp_send_json_error(['msg' => 'testo vuoto']);
    }
    ir_bc_backup($id);
    if ($do !== 'hide') { // via la foto dell'altro; se c'è quella giusta, arriva qui insieme al testo
        foreach (['_ir_foto', '_ir_foto_credit'] as $k) delete_post_meta($id, $k);
        ir_bio_save_gallery($id, (string) wp_unslash($_POST['gallery'] ?? '[]'));
        $f = esc_url_raw(wp_unslash($_POST['foto'] ?? ''));
        if ($do !== 'foto' && $f !== '' && ir_bio_wm($f)) { update_post_meta($id, '_ir_foto', $f); update_post_meta($id, '_ir_foto_credit', sanitize_text_field(wp_unslash($_POST['credit'] ?? ''))); }
    }
    if ($html !== '') {
        update_post_meta($id, '_ir_wiki', $url);
        if ($ai) update_post_meta($id, '_ir_bio_ai', 1); else delete_post_meta($id, '_ir_bio_ai');
        wp_update_post(['ID' => $id, 'post_content' => wp_slash($html), 'post_status' => 'publish']);
    }
    if ($do === 'hide') wp_update_post(['ID' => $id, 'post_status' => 'draft']);
    update_post_meta($id, '_ir_bc_do', $do);
    ir_flush_cache();
    wp_send_json_success();
});

add_action('admin_menu', function () {
    add_submenu_page('infinite-rhythms', 'Controlla le biografie', '🩺 Controlla le biografie', 'edit_posts', 'ir-controlla-artisti', 'ir_bc_page');
}, 30);
add_action('admin_notices', function () {
    if (!current_user_can('edit_posts') || get_option('ir_bc_done')) return;
    $s = function_exists('get_current_screen') ? get_current_screen() : null;
    if (!$s || (strpos((string) $s->id, 'infinite-rhythms') === false && $s->post_type !== 'ir_artista' && $s->id !== 'dashboard')) return;
    if (($_GET['page'] ?? '') === 'ir-controlla-artisti') return;
    $n = count(array_filter(ir_bc_list(), function ($r) { return $r[5]; }));
    if (!$n) { update_option('ir_bc_done', 1, false); return; }
    echo '<div class="notice notice-warning"><p>🩺 <strong>Biografie:</strong> ' . $n . ' artisti hanno testo o foto di qualcun altro. <a class="button button-primary" href="' . esc_url(admin_url('admin.php?page=ir-controlla-artisti')) . '">Apri e sistema</a></p></div>';
});
add_action('admin_enqueue_scripts', function ($hook) {
    if (strpos((string) $hook, 'ir-controlla-artisti') === false) return;
    $s = ir_settings();
    wp_enqueue_script('ir-ai', IR_URL . 'assets/ir-ai.js', [], IR_VER, false);
    wp_add_inline_script('ir-ai', 'window.IRAI_CFG=' . wp_json_encode(['gkey' => (string) $s['gemini_key'], 'dtoken' => (string) $s['discogs_token'], 'duse' => !empty($s['ai_discogs'])]) . ';', 'before');
    wp_enqueue_script('ir-bio', IR_URL . 'assets/ir-bio.js', ['ir-ai'], IR_VER, true);
    wp_add_inline_script('ir-bio', 'window.IRBIO_CFG=' . wp_json_encode(['ajax' => admin_url('admin-ajax.php'), 'nonce' => wp_create_nonce('ir_art_bulk'), 'hasKey' => $s['gemini_key'] !== '' ? 1 : 0]) . ';', 'before');
    wp_enqueue_script('ir-bio-controllo', IR_URL . 'assets/ir-bio-controllo.js', ['ir-bio'], IR_VER, true);
});

function ir_bc_page() {
    if (!current_user_can('edit_posts')) return;
    $list = ir_bc_list(); $songs = ir_bio_songs(); $ready = ir_bc_ready();
    $done = get_posts(['post_type' => 'ir_artista', 'post_status' => ['publish', 'draft', 'pending'], 'numberposts' => -1, 'meta_key' => '_ir_bc_bak', 'orderby' => 'title', 'order' => 'ASC']);
    $fix = array_filter(ir_bc_fixes(), function ($id) { return ir_bc_fix_find($id) !== null && !get_post_meta($id, '_ir_bc_fix', true); }, ARRAY_FILTER_USE_KEY);
    $fixed = array_filter(ir_bc_fixes(), function ($id) { return is_array(get_post_meta($id, '_ir_bc_fix', true)); }, ARRAY_FILTER_USE_KEY);
    $brevi = ir_bc_brevi_list();
    $row = function ($r) use ($songs, $ready) {
        $sg = array_values(array_unique($songs[ir_art_norm($r[1])] ?? []));
        $do = $r[4] === 'foto' ? 'foto' : (isset($ready[$r[0]]) ? 'ready' : '');
        echo '<div class="ir-bc-r" data-id="' . (int) $r[0] . '" data-name="' . esc_attr(html_entity_decode($r[1], ENT_QUOTES, 'UTF-8')) . '" data-do="' . $do . '" data-en="' . esc_attr($ready[$r[0]][1] ?? '') . '" data-songs="' . esc_attr(wp_json_encode($sg)) . '">'
            . '<label><input type="checkbox"' . ($r[5] ? ' checked' : '') . '> <strong>' . esc_html(html_entity_decode($r[1], ENT_QUOTES, 'UTF-8')) . '</strong> <span>adesso parla di: ' . esc_html($r[2]) . '</span></label>'
            . ($r[3] !== '' ? '<small>' . esc_html($r[3]) . '</small>' : '') . ($do === 'ready' ? '<small>la biografia giusta è già scritta</small>' : '')
            . '<em class="ir-bc-st"></em>' . ($r[5] ? '' : ' <button type="button" class="button ir-bc-keep">Va bene così</button>') . '</div>';
    };
    $sure = array_filter($list, function ($r) { return $r[5]; }); usort($sure, function ($a, $b) use ($ready) { return isset($ready[$b[0]]) - isset($ready[$a[0]]); }); $dub = array_filter($list, function ($r) { return !$r[5]; });
    ir_art_wiki_js();
    ?>
    <div class="wrap" id="irBc">
      <style>#irBc{max-width:46rem}#irBc .ir-bc-r{padding:9px 0;border-bottom:1px solid #dcdcde;line-height:1.45}#irBc .ir-bc-r label span{color:#646970}#irBc .ir-bc-r small{display:block;margin-left:26px;color:#646970}
      #irBc details{margin:4px 0 0 26px}#irBc summary{cursor:pointer;color:#2271b1;padding:4px 0}
      #irBc .ir-bc-st{display:block;margin-left:26px;font-style:normal;font-weight:600}#irBc .is-ok{color:#007017}#irBc .is-hid{color:#8a5a00}#irBc .is-err{color:#b32d2e}
      #irBcBar{position:sticky;bottom:0;background:#f0f0f1;padding:10px 0;z-index:5}#irBcMsg{font-weight:600;margin:6px 0 0}</style>
      <h1>🩺 Controlla le biografie</h1>
      <p>Questi artisti hanno il testo o la foto di <strong>qualcun altro</strong>. Il pulsante cerca la pagina giusta di ognuno. Se la trova, riscrive la biografia. Se non la trova, <strong>nasconde</strong> la scheda: sul sito il nome resta, ma non si apre più. Non si cancella niente, in fondo c'è «Rimetti com'era».</p>
      <?php if ($fix) { echo '<h2>Piccole correzioni (' . count($fix) . ')</h2><p>Qui cambia solo quello che leggi, il resto della biografia rimane com\'è.</p>'; foreach ($fix as $id => $f)
          echo '<div class="ir-bc-r" data-id="' . (int) $id . '" data-name="' . esc_attr($f[0]) . '" data-do="fix"><label><input type="checkbox" checked> <strong>' . esc_html($f[0]) . '</strong></label><small>' . esc_html($f[1]) . '</small><em class="ir-bc-st"></em></div>'; } ?>
      <?php if ($brevi) { echo '<h2>Biografie brevi pronte (' . count($brevi) . ')</h2><p>Questi artisti erano nascosti. Ora c\'è un testo corto, solo con cose certe. Tocca «Leggi» per vederlo. Quelli che lasci spuntati tornano sul sito.</p>'; foreach ($brevi as $id => $b) { $n = html_entity_decode(get_the_title($id), ENT_QUOTES, 'UTF-8');
          echo '<div class="ir-bc-r" data-id="' . (int) $id . '" data-name="' . esc_attr($n) . '" data-do="breve" data-en="' . esc_attr($b[1]) . '"><label><input type="checkbox" checked> <strong>' . esc_html($n) . '</strong></label><details><summary>Leggi</summary>' . wp_kses_post($b[2]) . '<p>' . ir_bio_src($b[0], true) . '</p></details><em class="ir-bc-st"></em></div>'; } } ?>
      <?php if (!$list && !$fix && !$brevi) : ?><p><strong>Tutto a posto: nessuna biografia da controllare.</strong></p><?php endif; ?>
      <?php if ($sure) { echo '<h2>Sbagliate (' . count($sure) . ')</h2>'; foreach ($sure as $r) $row($r); } ?>
      <?php if ($dub) { echo '<h2>Da guardare (' . count($dub) . ')</h2><p>Qui decidi tu: spunta quelle da sistemare.</p>'; foreach ($dub as $r) $row($r); } ?>
      <?php if ($list || $fix || $brevi) : ?><div id="irBcBar"><button type="button" class="button button-primary button-hero" id="irBcGo">Sistema le spuntate</button> <button type="button" class="button" id="irBcStop" disabled>Ferma</button>
        <p id="irBcMsg">Tieni questa pagina aperta e lo schermo acceso. Se ti fermi, dopo riparti da dove eri.</p></div><?php endif; ?>
      <?php if ($fixed) { echo '<h2>Piccole correzioni fatte (' . count($fixed) . ')</h2>'; foreach ($fixed as $id => $f)
          echo '<div class="ir-bc-r" data-id="' . (int) $id . '"><strong>' . esc_html($f[0]) . '</strong> <small>' . esc_html($f[1]) . '</small> <button type="button" class="button ir-bc-undo" data-un="unfix">Annulla la correzione</button><em class="ir-bc-st"></em></div>'; } ?>
      <?php if ($done) { echo '<h2>Già sistemate (' . count($done) . ')</h2>'; foreach ($done as $p) {
          $d = get_post_meta($p->ID, '_ir_bc_do', true);
          echo '<div class="ir-bc-r" data-id="' . (int) $p->ID . '"><strong>' . esc_html(html_entity_decode($p->post_title, ENT_QUOTES, 'UTF-8')) . '</strong> <span>' . ($p->post_status !== 'publish' ? 'nascosta' : ($d === 'foto' ? 'tolta la foto' : ($d === 'breve' ? 'biografia breve' : 'biografia nuova: ' . esc_html(ir_bc_title(get_post_meta($p->ID, '_ir_wiki', true))))))
              . '</span> <a class="button" href="' . esc_url(get_edit_post_link($p->ID, 'raw')) . '">Apri</a> ' . ($d === 'breve' ? '<button type="button" class="button ir-bc-undo" data-un="unbreve">Nascondi di nuovo</button>' : '<button type="button" class="button ir-bc-undo">Rimetti com\'era</button>') . '<em class="ir-bc-st"></em></div>'; } } ?>
    </div>
    <?php
}
