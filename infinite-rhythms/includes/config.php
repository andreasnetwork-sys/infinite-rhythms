<?php
if (!defined('ABSPATH')) exit;

function ir_px($id) { return 'https://images.pexels.com/photos/' . $id . '/pexels-photo-' . $id . '.jpeg?auto=compress&cs=tinysrgb&w=1920'; }

/* =====================================================================
   PAGINE (home, raccolte come "Dance", generi con i brani)
   Tutto si modifica da Brani musicali → Impostazioni e guida.
   ===================================================================== */

/** Campi di ogni pagina. */
function ir_page_fields() {
    return ['key' => '', 'tipo' => 'genere', 'parent' => '', 'nome' => '', 'cassetta' => '', 'lato' => '', 'url' => '', 'a' => '', 'b' => '',
        'eyebrow' => '', 'lede' => '', 'desc' => '', 'msub' => '', 'color' => '#ff2a8a', 'ink' => '#1d3fb8', 'num' => '90', 'bg' => '', 'bgop' => '', 'bg_m' => '', 'bgpos' => '', 'menu' => 1, 'home' => 1, 'pannello' => 'eq', 'pannello_url' => '', 'storia_t' => '', 'storia' => '', 'st_lbl' => '', 'spotify' => '', 'decenni' => '', 'dec_data' => []];
}

/* ---------- 4.22: il genere è la pagina, il decennio è un filtro (cassette in alto) ---------- */
/** Decenni-filtro di una pagina con brani: ['60','70','80','90','2000'] (vuoto = nessun filtro). */
function ir_page_decs($p) {
    if (!is_array($p) || ($p['tipo'] ?? '') !== 'genere') return [];
    $out = [];
    foreach (preg_split('/[\s,;]+/', (string) ($p['decenni'] ?? '')) as $d) {
        $d = preg_replace('/\D/', '', $d);
        if (in_array($d, ['60', '70', '80', '90', '2000'], true)) $out[$d] = $d;
    }
    $out = array_values($out);
    usort($out, function ($a, $b) { return (int) $a - (int) $b; });
    return $out;
}
/** Decennio di un anno tra quelli della pagina ('' se manca l'anno). Prima del primo decennio → il primo; dopo l'ultimo → l'ultimo. */
function ir_dec_of($y, $decs) {
    $y = (int) $y;
    if ($y < 1900 || !$decs) return '';
    $want = $y < 1970 ? '60' : ($y < 1980 ? '70' : ($y < 1990 ? '80' : ($y < 2000 ? '90' : '2000')));
    if (in_array($want, $decs, true)) return $want;
    return (int) $want < (int) $decs[0] ? $decs[0] : end($decs);
}
/** Anni compresi in un decennio della pagina: [da, a]. */
function ir_dec_range($dec, $decs) {
    $lo = ['60' => 1960, '70' => 1970, '80' => 1980, '90' => 1990, '2000' => 2000]; $hi = ['60' => 1969, '70' => 1979, '80' => 1989, '90' => 1999, '2000' => 9999];
    $i = array_search($dec, $decs, true);
    return [$i === 0 ? 1900 : $lo[$dec], $i === count($decs) - 1 ? 9999 : $hi[$dec]];
}
/** Dati della "cassetta" di un decennio dentro la pagina (nome, colori, descrizione…): quelli di prima, se c'erano. */
function ir_dec_page($page, $dec) {
    $defs = ir_decade_defs(); $x = $defs[$dec]; $led = ir_decade_ledes(); $label = $page['nome'];
    $v = array_merge($page, ['nome' => $label . ' ' . $x['b'], 'cassetta' => sprintf($x['cassetta'], $label), 'lato' => $x['lato'], 'a' => $label, 'b' => $x['b'],
        'color' => $x['color'], 'ink' => $x['ink'], 'num' => '90', 'eyebrow' => 'The ' . $label . ' Timeline · ' . $x['side'], 'lede' => $led[$page['key']][$dec] ?? '', 'desc' => '']);
    if ($page['key'] === 'rock' && $dec === '70' && !in_array('60', ir_page_decs($page), true)) $v = array_merge($v, ir_rock_alltime()); // "All Time" solo se non c'è la cassetta '60
    $over = (is_array($page['dec_data'] ?? null) && isset($page['dec_data'][$dec]) && is_array($page['dec_data'][$dec])) ? $page['dec_data'][$dec] : [];
    if (!empty($over['bg'])) { $v['bg_m'] = ''; $v['bgpos'] = ''; } // 4.26.13: un decennio con la sua foto non prende la foto per il telefono della pagina
    foreach (['nome', 'cassetta', 'lato', 'a', 'b', 'eyebrow', 'lede', 'color', 'ink', 'bg', 'bgop', 'bg_m', 'bgpos', 'spotify', 'desc', 'num'] as $f) if (isset($over[$f]) && $over[$f] !== '') $v[$f] = $over[$f];
    $v['url'] = add_query_arg('dec', $dec, $page['url']);
    $v['dec'] = $dec;
    return $v;
}
/** Le vecchie pagine dei decenni (es. dance-80) e di Electronic: dove portano adesso. */
function ir_legacy_pages() { $l = get_option('ir_legacy_pages', []); return is_array($l) ? $l : []; }
function ir_legacy_url($key) {
    $l = ir_legacy_pages(); if (!isset($l[$key])) return '';
    $to = $l[$key]['to'] ?? 'home';
    if ($to === 'home') { $h = ir_home_page(); return $h ? $h['url'] : home_url('/'); }
    $p = ir_page($to); if (!$p) return home_url('/');
    return !empty($l[$key]['dec']) ? add_query_arg('dec', $l[$key]['dec'], $p['url']) : $p['url'];
}
/** Raccolte con 4 decenni (anche gli anni '70). */
/** (le altre pagine possono avere anche il '60: si sceglie in Pagine e menu → Cassette dei decenni) */
function ir_decades_for($hubKey) { return in_array($hubKey, ['rock', 'pop', 'italiana'], true) ? ['70', '80', '90', '2000'] : ['80', '90', '2000']; }

/** Le tre cassette dei decenni ('80, '90, 2000) per una raccolta. */
function ir_decade_defs() {
    return [
        '60'   => ['lato' => 'Prologo', 'cassetta' => '60s %s Mix',   'b' => "'60",  'color' => '#16ff5c', 'ink' => '#0b6e2e', 'side' => 'Prologo'],
        '70'   => ['lato' => 'Intro',  'cassetta' => '70s %s Mix',   'b' => "'70",  'color' => '#ffb000', 'ink' => '#8a4b00', 'side' => 'Intro'],
        '80'   => ['lato' => 'Side A', 'cassetta' => '80s %s Mix',   'b' => "'80",  'color' => '#ff2a8a', 'ink' => '#c8102e', 'side' => 'Side A'],
        '90'   => ['lato' => 'Side B', 'cassetta' => '90s %s Mix',   'b' => "'90",  'color' => '#00e5ff', 'ink' => '#0b7285', 'side' => 'Side B'],
        '2000' => ['lato' => 'Bonus',  'cassetta' => '2000s %s Mix', 'b' => '2000', 'color' => '#b026ff', 'ink' => '#5b21b6', 'side' => 'Bonus Track'],
    ];
}
function ir_decade_ledes() {
    return [
        'house'    => ['80' => 'Chicago e New York, drum machine e garage: il punto in cui tutto è cominciato.', '90' => 'Il decennio d’oro: la house conquista l’Europa, i club e le classifiche.', '2000' => 'Ibiza, French touch e grandi DJ: la house diventa la musica del mondo.'],
        'pop'      => ['60' => 'Motown, Merseybeat e le prime grandi voci: gli anni ’60 in cui nascono le hit di tutto il mondo.', '70' => 'Disco, glam e grandi voci: gli anni ’70 in cui il pop diventa una festa.', '80' => 'Videoclip, MTV e sintetizzatori: le hit che hanno inventato il pop moderno.', '90' => 'Boy band, dive e tormentoni: il pop che passava ogni ora in radio.', '2000' => 'Il pop del nuovo millennio, tra R&B, talent e ritornelli globali.'],
        'rock'     => ['60' => 'Dove tutto comincia: surf, British Invasion, beat, psichedelia e le prime chitarre distorte degli anni ’60.', '70' => 'Gli anni ’70: hard rock, progressive e le prime leggende degli stadi.', '80' => 'Gli stadi degli anni ’80: chitarre, assoli e leggende.', '90' => 'Grunge, britpop e alternative: il decennio in cui il rock cambia faccia.', '2000' => 'Il rock del nuovo millennio, tra garage revival e grandi ritorni.'],
        'cartoni'  => ['60' => 'Gli inizi: i primi cartoni e le prime sigle degli anni ’60, quando la TV dei ragazzi era ancora in bianco e nero.', '70' => 'Arrivano i robot e le eroine giapponesi: le sigle degli anni ’70, quelle che hanno aperto la strada.', '80' => 'Il decennio d’oro dei cartoni: robot, maghette e sigle cantate a squarciagola dopo la scuola.'],
        'latina'   => ['60' => 'Bossa nova, mambo e cha cha cha: gli anni ’60 in cui i ritmi latini fanno il giro del mondo.', '70' => 'Salsa, samba e sole: gli anni ’70 in cui la musica latina conquista le piste e le radio.', '80' => 'Lambada, merengue e primi tormentoni: l’estate degli anni ’80 parla spagnolo e portoghese.', '90' => 'Macarena, Latin pop e grandi voci: gli anni ’90 del boom latino in tutto il mondo.', '2000' => 'Reggaeton, bachata e duetti globali: il nuovo millennio balla a ritmo latino.'],
        'italiana' => ['60' => 'Gli anni del boom: urlatori, beat, Sanremo e i primi cantautori. La canzone italiana degli anni ’60.', '70' => 'Cantautori, rock progressivo e prime hit: gli anni ’70 della musica italiana.', '80' => 'Festival, cantautori e Italo pop: gli anni ’80 di casa nostra.', '90' => 'Le canzoni italiane degli anni ’90, da cantare a squarciagola.', '2000' => 'Il nuovo millennio della musica italiana, tra band, cantautori e tormentoni.'],
    ];
}
/** Crea i dati delle tre pagine-decennio di una raccolta. $hub = dati della pagina madre. */
function ir_decade_children($hub) {
    $out = [];
    $led = ir_decade_ledes();
    $label = $hub['nome'];
    $defs = ir_decade_defs();
    foreach (ir_decades_for($hub['key']) as $d) {
        $x = $defs[$d];
        $out[] = array_merge(ir_page_fields(), [
            'key' => $hub['key'] . '-' . $d, 'parent' => $hub['key'], 'nome' => $label . ' ' . $x['b'], 'cassetta' => sprintf($x['cassetta'], $label), 'lato' => $x['lato'],
            'url' => home_url('/' . $hub['key'] . '-' . $d . '/'), 'a' => $label, 'b' => $x['b'], 'color' => $x['color'], 'ink' => $x['ink'], 'num' => '90', 'bg' => $hub['bg'],
            'eyebrow' => 'The ' . $label . ' Timeline · ' . $x['side'], 'lede' => isset($led[$hub['key']][$d]) ? $led[$hub['key']][$d] : '', 'menu' => 0, 'home' => 0,
        ]);
        if ($hub['key'] === 'rock' && $d === '70') $out[count($out) - 1] = array_merge($out[count($out) - 1], ir_rock_alltime());
    }
    return $out;
}

/** Pagine di partenza (usate solo la prima volta). */
function ir_default_pages() {
    $p = function ($a) { return array_merge(ir_page_fields(), $a); };
    $list = [
        $p(['key' => 'home', 'tipo' => 'home', 'nome' => 'Home', 'url' => home_url('/'), 'a' => 'Infinite', 'b' => 'Rhythms', 'color' => '#ff2a8a', 'bg' => ir_px(1763067),
            'eyebrow' => 'Hand-Picked Tracks · One Soul', 'lede' => 'Le canzoni che ci hanno fatto battere il cuore, raccontate a chi non c’era. Dito pronto sul tasto REC, nastri riavvolti con la biro e ritornelli urlati a squarciagola in macchina: la colonna sonora della mia generazione, tra batticuori, ricordi indelebili e le storie segrete dietro ogni singolo brano.', 'home' => 0]),
        $p(ir_electronic_page()),
        $p(['key' => 'house', 'tipo' => 'raccolta', 'parent' => 'electronic', 'menu' => 0, 'home' => 0, 'nome' => 'House', 'cassetta' => 'House Mix', 'url' => home_url('/house-music/'), 'a' => 'House', 'b' => 'Music', 'color' => '#00e5ff', 'ink' => '#1d3fb8', 'num' => '60', 'bg' => ir_px(426976),
            'eyebrow' => 'Hand-Picked Tracks · One Soul', 'lede' => 'Dalle radici di Chicago e New York fino ai club europei del nuovo millennio: le tracce che hanno fatto ballare il mondo, da ascoltare una dopo l’altra.', 'desc' => 'Chicago, New York, Ibiza: il battito che non si ferma.']),
        $p(['key' => 'dance', 'tipo' => 'raccolta', 'parent' => 'electronic', 'menu' => 0, 'home' => 0, 'nome' => 'Dance', 'cassetta' => 'Dance Mix', 'url' => home_url('/dance/'), 'a' => 'Dance', 'b' => 'Timeline', 'color' => '#ff7a1a', 'ink' => '#d4380d', 'num' => '90', 'bg' => ir_px(1190298),
            'eyebrow' => 'The Dance Timeline · 1980 – 2010', 'lede' => 'Trent’anni di cassa dritta in tre cassette: scegli il tuo decennio e lascia partire la musica.', 'desc' => "Tre cassette: anni '80, '90 e 2000."]),
        $p(['key' => 'dance-80', 'parent' => 'dance', 'nome' => "Dance '80", 'cassetta' => '80s Dance Mix', 'lato' => 'Side A', 'url' => home_url('/dance-80/'), 'a' => 'Dance', 'b' => "'80", 'color' => '#ff2a8a', 'ink' => '#c8102e', 'bg' => 'https://images.pexels.com/photos/849/people-festival-party-dancing.jpg?auto=compress&cs=tinysrgb&w=1920',
            'eyebrow' => 'The Dance Timeline · Side A', 'lede' => 'Sintetizzatori, Italo Disco e ritornelli che non si dimenticano: la colonna sonora delle prime serate in pista.', 'menu' => 0, 'home' => 0]),
        $p(['key' => 'dance-90', 'parent' => 'dance', 'nome' => "Dance '90", 'cassetta' => '90s Dance Mix', 'lato' => 'Side B', 'url' => home_url('/dance-90/'), 'a' => 'Dance', 'b' => "'90", 'color' => '#00e5ff', 'ink' => '#0b7285', 'bg' => ir_px(3379257),
            'eyebrow' => 'The Dance Timeline · Side B', 'lede' => 'L’esplosione dell’Eurodance e delle cattedrali della notte: i brani a cassa dritta che hanno fatto la storia.', 'menu' => 0, 'home' => 0]),
        $p(['key' => 'dance-2000', 'parent' => 'dance', 'nome' => 'Dance 2000', 'cassetta' => '2000s Dance Mix', 'lato' => 'Bonus', 'url' => home_url('/dance-2000/'), 'a' => 'Dance', 'b' => '2000', 'color' => '#b026ff', 'ink' => '#5b21b6', 'bg' => ir_px(3052306),
            'eyebrow' => 'The Dance Timeline · Bonus Track', 'lede' => 'Il nuovo millennio, quando il DJ è diventato una rockstar: i brani da cantare con le mani al cielo.', 'menu' => 0, 'home' => 0]),
        $p(['key' => 'pop', 'tipo' => 'raccolta', 'nome' => 'Hit', 'cassetta' => 'Hit Mix', 'url' => home_url('/pop/'), 'a' => 'Hit', 'b' => 'Music', 'color' => '#ff2a8a', 'ink' => '#c2187a', 'num' => '60', 'bg' => ir_px(1047442),
            'eyebrow' => 'Hand-Picked Tracks · One Soul', 'lede' => 'Le canzoni che hanno attraversato radio, televisione e juke-box di intere generazioni.', 'desc' => 'Le hit che hanno segnato radio e televisione.']),
        $p(['key' => 'rock', 'tipo' => 'raccolta', 'nome' => 'Rock', 'cassetta' => 'Rock Mix', 'url' => home_url('/rock/'), 'a' => 'Rock', 'b' => 'Legends', 'color' => '#ff2b2b', 'ink' => '#161616', 'num' => '60', 'bg' => ir_px(1763075),
            'eyebrow' => 'Hand-Picked Tracks · One Soul', 'lede' => 'Chitarre, palchi e leggende: i brani che hanno fatto la storia del rock.', 'desc' => 'Chitarre, palchi e leggende senza tempo.']),
        $p(['key' => 'italiana', 'tipo' => 'raccolta', 'nome' => 'Italiana', 'cassetta' => 'Italiana Mix', 'url' => home_url('/italiana/'), 'a' => 'Musica', 'b' => 'Italiana', 'color' => '#3d8bff', 'ink' => '#1e7b34', 'num' => '60', 'bg' => ir_px(1763067),
            'eyebrow' => 'Hand-Picked Tracks · One Soul', 'lede' => 'La musica di casa nostra: le canzoni italiane da cantare a squarciagola.', 'desc' => 'La musica di casa nostra.']),
        $p(ir_latina_page()),
        $p(['key' => 'cartoni', 'decenni' => '60,70,80', 'nome' => 'Cartoni', 'cassetta' => 'Cartoni Mix', 'url' => home_url('/cartoni-animati/'), 'a' => 'Cartoni', 'b' => 'Animati', 'color' => '#ffd600', 'ink' => '#7b2cbf', 'num' => '60', 'bg' => ir_px(1047442),
            'eyebrow' => 'Hand-Picked Tracks · One Soul', 'lede' => 'Le sigle che ci hanno cresciuto, dai robot giapponesi ai cartoni del pomeriggio.', 'desc' => 'Le sigle che ci hanno cresciuto.']),
    ];
    // House, Pop, Rock e Italiana: tre cassette per decennio, come Dance
    $out = [];
    foreach ($list as $pg) {
        if (in_array($pg['key'], ['house', 'pop', 'rock', 'italiana'], true)) $pg['eyebrow'] = 'The ' . $pg['nome'] . ' Timeline · 1980 – 2010';
        $out[] = $pg;
        if (in_array($pg['key'], ['house', 'pop', 'rock', 'italiana'], true)) foreach (ir_decade_children($pg) as $c) $out[] = $c;
    }
    return $out;
}

/** Tutte le pagine, nell'ordine scelto. Chiave => dati. */
function ir_pages() {
    static $memo = null;
    if ($memo !== null && (!is_admin() || !empty($GLOBALS['ir_list_fast'])) && empty($GLOBALS['ir_pages_dirty'])) return $memo;
    $saved = get_option('ir_pages', null);
    if (!is_array($saved) || !$saved) {
        // prima volta: pagine predefinite + eventuali modifiche fatte con la versione precedente
        $old = get_option('ir_settings', []);
        $oldp = (is_array($old) && isset($old['pages']) && is_array($old['pages'])) ? $old['pages'] : [];
        $saved = [];
        foreach (ir_default_pages() as $p) {
            if (isset($oldp[$p['key']]) && is_array($oldp[$p['key']])) {
                foreach (['nome', 'url', 'a', 'b', 'eyebrow', 'lede', 'color', 'bg'] as $f) if (!empty($oldp[$p['key']][$f])) $p[$f] = $oldp[$p['key']][$f];
            }
            $saved[] = $p;
        }
    }
    $out = [];
    $hasHome = false;
    foreach ($saved as $p) {
        if (!is_array($p) || empty($p['key'])) continue;
        $p = array_merge(ir_page_fields(), $p);
        if ($p['tipo'] === 'home') { if ($hasHome) $p['tipo'] = 'genere'; $hasHome = true; }
        if ($p['cassetta'] === '') $p['cassetta'] = $p['nome'] . ' Mix';
        if ($p['a'] === '' && $p['b'] === '') $p['a'] = $p['nome'];
        $out[$p['key']] = $p;
    }
    $memo = $out;
    return $out;
}

function ir_page($key) { $p = ir_pages(); return isset($p[$key]) ? $p[$key] : null; }

/** Pagine con i brani (generi): chiave => [label, color]. */
function ir_genres() {
    $g = [];
    foreach (ir_pages() as $k => $p) if ($p['tipo'] === 'genere') $g[$k] = ['label' => $p['nome'], 'color' => $p['color'], 'url' => $p['url']];
    return $g;
}

/** Generi contenuti in una raccolta (es. i tre decenni della Dance). */
/** Rock '70 diventa "All Time": anni '60 e '70. */
function ir_rock_alltime() {
    return ['nome' => 'Rock All Time', 'b' => 'All Time', 'cassetta' => 'All Time Rock Mix', 'eyebrow' => "The Rock Timeline · Anni '60 e '70",
        'lede' => "All Time: le radici del rock, dagli anni '60 della British Invasion agli anni '70 di hard rock, progressive e prime leggende degli stadi."];
}
/** 4.26.116 (richiesta di Andrea del 12/12/2026): genere "Latina" (4.26.118: una sola cassetta dal 1960 al 2009, senza decenni), con la sua cassetta verde tropicale e la foto di un caffè dell'Avana
    (Pexels, licenza libera: foto di Mehmet Turgut Kirkgoz, https://www.pexels.com/photo/11362556/). */
function ir_latina_page() {
    return array_merge(ir_page_fields(), ['key' => 'latina', 'tipo' => 'genere', 'decenni' => '', 'nome' => 'Latina', 'cassetta' => 'Latina Mix', 'url' => home_url('/musica-latina/'),
        'a' => 'Musica', 'b' => 'Latina', 'color' => '#21e07a', 'ink' => '#0b6b3a', 'num' => '60', 'bg' => ir_px(11362556),
        'eyebrow' => 'The Latina Timeline · 1960 – 2009', 'lede' => 'Salsa, son, merengue, bachata, timba e reggaeton: dal 1960 al 2009, i ritmi latini che ci hanno fatto ballare, dalle spiagge alle discoteche.',
        'desc' => 'I ritmi caldi che ci hanno fatto ballare.', 'msub' => '', 'menu' => 1, 'home' => 1]);
}
/** Pagina "Electronic": raccoglie Dance e House. */
function ir_electronic_page() {
    return array_merge(ir_page_fields(), ['key' => 'electronic', 'tipo' => 'raccolta', 'nome' => 'Electronic', 'cassetta' => 'Electronic Mix', 'url' => home_url('/electronic/'),
        'a' => 'Electronic', 'b' => 'Music', 'color' => '#2bff6e', 'ink' => '#0b6b3a', 'num' => '90', 'bg' => ir_px(1190298),
        'eyebrow' => 'Dance · House · Club culture', 'lede' => 'Drum machine, sintetizzatori e casse dritte: dalla house di Chicago alla dance da classifica, la musica elettronica che ci ha fatto ballare.',
        'desc' => 'Dance e House: due cassette per ballare.', 'menu' => 1, 'home' => 1]);
}
/** Raccolte dentro una raccolta (es. Electronic → Dance, House). */
function ir_subhubs($key) {
    $c = [];
    foreach (ir_pages() as $k => $p) if ($p['tipo'] === 'raccolta' && $p['parent'] === $key && $k !== $key) $c[$k] = $p;
    return $c;
}
/** Numero di brani di una pagina, contando anche le cassette e le raccolte interne. */
function ir_count_tracks($key, $depth = 0) {
    $p = ir_page($key); if (!$p || $depth > 3) return 0;
    if ($p['tipo'] === 'genere') return count(ir_get_tracks($key));
    $n = 0;
    foreach (ir_children($key) as $k => $c) $n += count(ir_get_tracks($k));
    foreach (ir_subhubs($key) as $k => $c) $n += ir_count_tracks($k, $depth + 1);
    return $n;
}
function ir_children($key) {
    $c = [];
    foreach (ir_pages() as $k => $p) if ($p['tipo'] === 'genere' && $p['parent'] === $key) $c[$k] = $p;
    return $c;
}

/* =====================================================================
   SCRITTE DEL SITO
   Nei titoli, *parola* diventa la parte "contornata" al neon.
   ===================================================================== */
function ir_text_defs() {
    return [
        'Generale' => [
            'brand' => ['Nome del sito (in alto e in fondo)', 'Infinite Rhythms'],
            'slogan' => ['Slogan sotto il nome del sito (scrivi solo un trattino - per toglierlo)', 'La musica che non smette di girare'],
            'sh_site' => ['Menu: pulsante per condividere il sito', 'Condividi il sito'],
            'sh_site_cp' => ['Condividi il sito: avviso in basso', 'Messaggio copiato: se l’app non lo scrive, incollalo'],
            'sh_site_msg' => ['Messaggio quando qualcuno condivide il sito', 'Riavvolgevi le cassette con la penna? Allora questo sito è per te 😄 Infinite Rhythms: canzoni, TV, cinema, miti, oggetti e giochi di quegli anni, in un progetto di Andrea Iovino. Ascolta, gioca e scopri quanto ti ricordi. È gratis:'],
            'yt_btn' => ['Pulsante YouTube in alto', 'Il mio canale'],
            'menu_btn' => ['Pulsante menu sul telefono', 'Menu'],
            'mn_side' => ['Menu sul telefono: scritta in alto', 'Side A · Tracklist'],
            'mn_listen' => ['Menu: titolo della sezione dei generi', 'Ascolta'],
            'mn_home_s' => ['Menu: frase sotto Home', 'Torna all’inizio'],
            'mn_sr_t' => ['Menu: riga Cerca, titolo', 'Cerca'],
            'mn_sr_s' => ['Menu: riga Cerca, frase sotto', 'Una canzone, un artista, un anno'],
            'mn_cs_s' => ['Menu: frase sotto Chi sono', 'La mia storia e la Generazione X'],
            'sp_btn' => ['Pulsante playlist Spotify', 'Ascolta in sottofondo su Spotify'],
            'au_btn' => ['Pulsante "Ascolta in auto"', 'Ascolta in auto'],
            'au_tip' => ['Pulsante "Ascolta in auto": spiegazione', 'Apre la cassetta nell’app YouTube Music: continua anche a schermo spento e con Android Auto'],
            'fx' => ['Pulsante suoni (FX)', 'FX'],
            'deck_model' => ['Pannello equalizzatore: modello', 'IR-1980'],
            'deck_label' => ['Pannello equalizzatore: scritta', 'Spectrum analyzer'],
            'deck_live' => ['Pannello equalizzatore: spia', 'Live'],
            'brand_tape' => ['Grafica nuova: scritta sulla cassetta della prima pagina', 'Infinite Rhythms'],
            'sup_yt_t' => ['Riquadro YouTube: titolo', 'Canale YouTube'],
            'sup_yt_s' => ['Riquadro YouTube: sottotitolo', 'Video e playlist su YouTube'],
            'sup_pp_t' => ['Riquadro donazioni: titolo', 'Sostieni il progetto'],
            'sup_pp_s' => ['Riquadro donazioni: sottotitolo', 'Una piccola donazione tramite PayPal'],
            'sup_sh_t' => ['Riquadro condividi il sito: titolo', 'Condividi il sito'],
            'sup_sh_s' => ['Riquadro condividi il sito: sottotitolo', 'Il messaggio è già scritto'],
            'cnt_tot' => ['Contatore: visitatori', 'Visitatori'],
            'cnt_oggi' => ['Contatore: oggi', 'Oggi'],
            'cnt_pag' => ['Contatore: pagine viste', 'Pagine viste'],
            'copy' => ['Scritta in fondo ({anno} = anno corrente)', '© {anno} · Tutti i diritti riservati'],
        ],
        'Pagine dei brani' => [
            'g_play' => ['Pulsante principale', 'Ascolta'],
            'g_shuffle' => ['Pulsante casuale', 'Shuffle'],
            'g_link' => ['Link all’elenco', 'I brani'],
            'g_kicker' => ['Scritta sopra il titolo', 'Side A · Side B'],
            'g_title' => ['Titolo ({n} = numero di brani)', 'I {n} *brani*'],
            'g_intro' => ['Introduzione', 'Premi sulla copertina per ascoltare: i brani partono uno dopo l’altro. Con “Curiosità” scopri la storia dietro ogni canzone.'],
            'g_empty' => ['Messaggio se non ci sono brani', 'Questa cassetta è ancora vuota: i brani arriveranno presto.'],
            'g_all' => ['Cassette in alto: nome della cassetta con tutti i brani', 'Tutti i brani'],
            'g_deck' => ['Pannello equalizzatore ({n} brani, {anni}, {artisti})', '{n} tracks · {anni} · {artisti} artisti'],
            'track' => ['Numero brano (es. TRACK 01)', 'Track'],
        ],
        'Curiosità' => [
            'c_btn' => ['Pulsante sulle schede', 'Curiosità'],
            'c_win' => ['Titolo della finestra', 'Sapevi che…'],
            'c_label' => ['Etichetta sopra il testo', '★ Curiosità'],
            'c_play' => ['Pulsante ascolta', 'Ascolta'],
            'c_loading' => ['Mentre si carica', 'Carico la curiosità…'],
            'c_none' => ['Se manca la curiosità', 'Curiosità in arrivo…'],
            'c_emo' => ['Riquadro “Cosa provavamo”: titolo', 'Cosa provavamo'],
            'c_oggi' => ['Riquadro “Ieri e oggi”: titolo', 'Ieri e oggi'],
            'sh_btn' => ['Pulsante condividi', 'Condividi'],
            'ly_btn' => ['Pulsante leggi il testo (Musixmatch)', 'Leggi il testo'],
            'sh_msg' => ['Messaggio per WhatsApp ({titolo}, {artista})', 'Te la ricordi questa? 🎶 «{titolo}» di {artista}. Ascoltala su Infinite Rhythms:'],
            'sh_ok' => ['Avviso dopo la copia del link', 'Link copiato: incollalo dove vuoi!'],
        ],
        'Dedica e i più amati' => [
            'dd_link' => ['Condividi: pulsante manda il link', 'Manda il link'],
            'dd_or' => ['Condividi: scritta tra i due modi', 'oppure'],
            'dd_k' => ['Dedica: titolo', '💌 Dedicala a qualcuno'],
            'dd_i' => ['Dedica: spiegazione', 'Scrivi due righe: chi riceve il link vedrà la tua dedica e potrà ascoltare la canzone. La dedica non viene pubblicata sul sito.'],
            'dd_per' => ['Dedica: campo per chi', 'Per chi è?'],
            'dd_per_ph' => ['Dedica: esempio per chi', 'es. Laura'],
            'dd_msg' => ['Dedica: campo messaggio', 'Il tuo messaggio'],
            'dd_msg_ph' => ['Dedica: esempio messaggio', 'es. La nostra estate del ’92, te la ricordi?'],
            'dd_da' => ['Dedica: campo da parte di', 'Da parte di'],
            'dd_da_ph' => ['Dedica: esempio nome', 'il tuo nome'],
            'dd_go' => ['Dedica: pulsante', 'Crea e manda la dedica'],
            'dd_need' => ['Dedica: mancano i nomi', 'Scrivi per chi è e il tuo nome.'],
            'dd_bad' => ['Dedica: parole non ammesse', 'Togli le parolacce e i link, poi riprova.'],
            'dd_wa' => ['Dedica: messaggio per WhatsApp ({per}, {da}, {titolo}, {artista})', '💌 {per}, ho una canzone da dedicarti: «{titolo}» di {artista}. Aprila qui:'],
            'dd_open_k' => ['Dedica ricevuta: scritta in alto', '💌 Una dedica per te'],
            'dd_open_t' => ['Dedica ricevuta: titolo ({per})', 'Per {per}'],
            'dd_from' => ['Dedica ricevuta: firma ({da})', 'con affetto, {da}'],
            'dd_play' => ['Dedica ricevuta: pulsante ascolta', 'Ascolta la canzone'],
            'dd_reply' => ['Dedica ricevuta: pulsante rispondi', 'Rispondi con una dedica'],
            'dd_close' => ['Dedica ricevuta: pulsante chiudi', 'Scopri Infinite Rhythms'],
            'dd_og_t' => ['Anteprima WhatsApp della dedica: titolo ({per})', '💌 Una canzone per {per}'],
            'dd_og_d' => ['Anteprima WhatsApp della dedica: testo ({da}, {titolo}, {artista})', '{da} ti ha dedicato «{titolo}» di {artista}. Aprila su Infinite Rhythms.'],
            'sh_og_d' => ['Anteprima WhatsApp di un brano: testo', 'Te la ricordi? Ascoltala su Infinite Rhythms, con la storia dietro la canzone.'],
            'sr_btn' => ['Cerca: pulsante in alto (per chi usa il lettore di schermo)', 'Cerca una canzone'],
            'sr_short' => ['Cerca: scritta del pulsante in alto', 'Cerca'],
            'sr_t' => ['Cerca: titolo della finestra', 'Cerca una canzone'],
            'sr_ph' => ['Cerca: esempio nella casella', 'Titolo, artista o anno…'],
            'sr_i' => ['Cerca: spiegazione', 'Scrivi almeno 2 lettere: cerco in tutte le pagine del sito.'],
            'sr_none' => ['Cerca: nessun risultato', 'Non l’ho trovata. Prova con un’altra parola.'],
            'sr_wait' => ['Cerca: sto cercando', 'Cerco…'],
            'sr_n' => ['Cerca: quante trovate ({n})', '{n} canzoni trovate'],
            'lv_all' => ['I più amati: filtro tutti', 'Tutti'],
            'lv_play' => ['I più amati: pulsante ascolta', 'Ascolta i più amati'],
            'lv_rank' => ['I più amati: posizione ({n})', '{n}°'],
        ],
        'Web app' => [
            'app_btn' => ['Pulsante per installare l’app', 'Installa l’app'],
            'app_top' => ['Pulsante in alto (breve)', 'App'],
            'app_ask_t' => ['Invito sul telefono: titolo', 'Porta Infinite Rhythms sul telefono'],
            'app_ask' => ['Invito sul telefono: testo', 'Installala come un’app, gratis: un tocco e ritrovi le tue cassette, senza aprire il browser.'],
            'app_later' => ['Invito sul telefono: pulsante “più tardi”', 'Non ora'],
            'app_desc' => ['Descrizione dell’app', 'Le canzoni che ci hanno fatto battere il cuore, raccontate a chi non c’era.'],
            'app_ios_t' => ['iPhone: titolo istruzioni', 'Installa Infinite Rhythms'],
            'app_ios_i' => ['iPhone: istruzioni', 'Premi il pulsante Condividi (il quadrato con la freccia in su) in basso, poi scegli “Aggiungi alla schermata Home” e conferma con “Aggiungi”.'],
            'app_ios_ok' => ['iPhone: pulsante chiudi', 'Ho capito'],
            'app_done' => ['Messaggio dopo l’installazione', 'App installata! La trovi tra le tue app.'],
            'app_off_t' => ['Senza connessione: titolo', 'Sei offline'],
            'app_off_i' => ['Senza connessione: testo', 'La musica arriva da YouTube, quindi serve internet. Controlla la connessione e riprova.'],
            'app_off_btn' => ['Senza connessione: pulsante', 'Riprova'],
            'ap_t' => ['Pagina /app: titolo', 'Porta *Infinite Rhythms* sul telefono'],
            'ap_i' => ['Pagina /app: testo sotto il titolo', 'Canzoni, TV, cinema, oggetti e giochi degli anni che ci hanno cresciuti. È gratis e non serve registrarsi.'],
            'ap_note' => ['Pagina /app: riga sotto il pulsante', 'Occupa pochissimo spazio e si aggiorna da sola.'],
            'ap_wait' => ['Pagina /app: pulsante mentre aspetta', 'Un attimo…'],
            'ap_ios_t' => ['Pagina /app: iPhone, titolo', 'Su iPhone si fa così'],
            'ap_ios_1' => ['Pagina /app: iPhone, passo 1', 'Tocca Condividi. Se non lo vedi, tocca prima i tre puntini in basso.'],
            'ap_ios_2' => ['Pagina /app: iPhone, passo 2', 'Scorri e scegli “Aggiungi alla schermata Home”.'],
            'ap_ios_3' => ['Pagina /app: iPhone, passo 3', 'Tocca “Aggiungi” in alto a destra.'],
            'ap_ios_n' => ['Pagina /app: iPhone, nota', 'Non trovi la voce? Apri questa pagina con Safari.'],
            'ap_in_t' => ['Pagina /app: dentro un’altra app, titolo ({app})', 'Sei dentro {app}'],
            'ap_in_x' => ['Pagina /app: dentro un’altra app, titolo senza nome', 'Sei dentro un’altra app'],
            'ap_in_i' => ['Pagina /app: dentro un’altra app, testo', 'Da qui spesso non si può installare. Apri la pagina nel browser del telefono:'],
            'ap_in_1' => ['Pagina /app: dentro un’altra app, passo 1', 'Tocca i tre puntini in alto.'],
            'ap_in_2' => ['Pagina /app: dentro un’altra app, passo 2', 'Scegli “Apri nel browser” o la voce più simile.'],
            'ap_chrome' => ['Pagina /app: pulsante per aprire Chrome (Android)', 'Apri in Chrome'],
            'ap_copy' => ['Pagina /app: pulsante copia', 'Copia il link'],
            'ap_copied' => ['Pagina /app: avviso link copiato', 'Link copiato: incollalo nel browser'],
            'ap_link' => ['Pagina /app: prima dell’indirizzo', 'Oppure scrivi nel browser:'],
            'ap_man_t' => ['Pagina /app: installazione a mano, titolo', 'Installala dal menu del browser'],
            'ap_man_1' => ['Pagina /app: installazione a mano, passo 1', 'Tocca il menu del browser, di solito i tre puntini.'],
            'ap_man_2' => ['Pagina /app: installazione a mano, passo 2', 'Scegli “Installa app” oppure “Aggiungi a schermata Home”.'],
            'ap_man_pc' => ['Pagina /app: installazione a mano dal computer', 'Apri questa pagina con Chrome o Edge e premi di nuovo “Installa l’app”. Su Mac con Safari: menu File, poi “Aggiungi al Dock”.'],
            'ap_man_n' => ['Pagina /app: installazione a mano, nota', 'Se l’hai già installata, la trovi tra le tue app.'],
            'ap_done_t' => ['Pagina /app: titolo dopo l’installazione', '*Fatto!*'],
            'ap_have_t' => ['Pagina /app: titolo se aperta dall’app installata', 'Questa è *già l’app*'],
            'ap_have' => ['Pagina /app: testo se aperta dall’app installata', 'Ce l’hai sul telefono. Ora puoi mandarla a chi vuoi.'],
            'ap_sh' => ['Pagina /app e fondo pagina: pulsante condividi l’app', 'Condividi l’app'],
            'ap_sh_msg' => ['Messaggio quando qualcuno condivide l’app', 'Ti mando l’app di Infinite Rhythms: canzoni, TV, cinema, oggetti e giochi di quegli anni, in un progetto di Andrea Iovino. È gratis e non serve registrarsi. Apri il link e mettila sul telefono:'],
            'ap_site' => ['Pagina /app: link al sito', 'Entra nel sito senza installare'],
            'ap_home' => ['Pagina /app: link al sito, se l’app è installata', 'Vai al sito'],
            'ap_og_t' => ['Pagina /app: titolo dell’anteprima su WhatsApp', 'Installa l’app di Infinite Rhythms'],
            'ap_og_d' => ['Pagina /app: testo dell’anteprima su WhatsApp', 'Canzoni, TV, cinema, oggetti e giochi di quegli anni, sempre sul telefono. Gratis, in pochi tocchi.'],
        ],
        'Gli anni' => [
            'an_menu' => ['Nome nel menu', 'Amarcord'],
            'an_from_track' => ['Scheda del brano: pulsante verso l’anno ({anno})', 'Com’era il {anno}'],
            'an_k' => ['Pagina degli anni: scritta sopra', 'Amarcord · pillole del passato'],
            'an_t' => ['Pagina degli anni: titolo', 'Gli anni che *ci hanno cresciuti*'],
            'an_hp' => ['Titolo della classifica', 'Hit Parade'],
            'an_hp_src' => ['Nota sotto la classifica ({fonte})', 'Fonte: {fonte}'],
            'an_hp_n' => ['Pulsante classifica: sottotitolo ({n})', '{n} brani · tocca per aprire'],
            'an_hp_none' => ['Classifica: brano senza video', 'Il video di questo brano non è ancora disponibile.'],
            'an_hp_yt' => ['Brano della classifica non presente nel sito: link', 'Cerca su YouTube'],
            'an_i' => ['Pagina degli anni: introduzione', 'Cosa succedeva, cosa si guardava, cosa si giocava: scegli un anno e fai un salto indietro nel tempo, con la musica di quell’anno.'],
            'an_n' => ['Riquadro anno: numero di pillole ({n}) — non più mostrato sul sito', '{n} pillole'],
            'an_soon' => ['Riquadro anno senza contenuti', 'presto'],
            'an_go' => ['Carosello degli anni: pulsante sotto il disco ({anno})', 'Entra nel {anno}'],
            'an_swipe' => ['Carosello degli anni: suggerimento', 'Scorri per cambiare anno'],
            'an_tuo' => ['Il tuo anno: domanda', 'Il tuo anno: in che anno sei nato, o quando avevi 18 anni?'],
            'an_tuo_ph' => ['Il tuo anno: esempio nel campo', 'es. 1986'],
            'an_tuo_btn' => ['Il tuo anno: pulsante', 'Vai'],
            'an_tuo_no' => ['Il tuo anno: anno non ancora pronto', 'Questo anno non è ancora pronto: torna presto!'],
            'an_all' => ['Link a tutti gli anni', 'Tutti gli anni'],
            'an_pills_btn' => ['Pagina dell’anno: pulsante verso le pillole', 'Le pillole del {anno}'],
            'an_ricordo' => ['Riquadro del tuo ricordo', 'Il ricordo di Andrea'],
            'an_music' => ['Indice: musica', 'Musica'],
            'an_music_t' => ['Titolo della musica dell’anno ({anno})', 'La colonna sonora del {anno}'],
            'an_music_i' => ['Testo sotto la colonna sonora ({n} = brani)', 'I {n} brani di quell’anno presenti nelle cassette: premi Play e lascia andare la musica.'],
            'an_video' => ['Link a un video', 'Guarda il video'],
            'an_more' => ['Link di approfondimento', 'Approfondisci'],
            'an_empty' => ['Anno senza contenuti', 'Le pillole di questo anno sono in preparazione.'],
        ],
        'Dizionario del passato' => [
            'dz_menu' => ['Nome nel menu', 'Enciclopop'],
            'dz_k' => ['Scritta sopra il titolo', 'Per chi non c’era'],
            'dz_t' => ['Titolo', 'Enciclo*pop*'],
            'dz_i' => ['Introduzione', 'Programmi TV, film, attori, campioni, personaggi, oggetti e parole che chi c’era conosce a memoria, raccontati a chi è arrivato dopo. Per ognuno trovi gli anni e la generazione che l’ha vissuto da giovane. Per sorridere un po’, ricordare e capire meglio le canzoni di questo sito.'],
            'dz_st_btn' => ['Pulsante del racconto', 'Leggi il racconto: C’era un tempo'],
            'dz_st_k' => ['Racconto: scritta sopra il titolo', 'Prima di cominciare'],
            'dz_st_t' => ['Racconto: titolo', 'C’era un *tempo*'],
            'dz_gen' => ['Le generazioni (Nome: anni | Nome: anni)', 'Baby boomer: 1946 – 1964 | Generazione X: 1965 – 1980 | Millennial: 1981 – 1996 | Generazione Z: 1997 – 2012'],
            'dz_f' => ['Filtro per decennio (per chi usa la lettura vocale)', 'Scegli il decennio'],
            'dz_all' => ['Pulsante di tutte le parole', 'Tutte'],
            'dz_link' => ['Link dalla Home', 'Enciclopop'],
        ],
        'Fuga dagli anni 80' => function_exists('ir_fuga_text_defs') ? ir_fuga_text_defs() : [], // 4.26.196: i testi stanno in fuga.php
        'Festa in garage' => function_exists('ir_festa_text_defs') ? ir_festa_text_defs() : [], // 4.26.218: i testi stanno in festa.php
        'Quanti ne hai usati' => function_exists('ir_usati_text_defs') ? ir_usati_text_defs() : [], // 4.26.232: i testi e le domande stanno in usati.php
        'Giochi' => [
            'gq_menu' => ['Nome nella barra in basso', 'Giochi'],
            'gq_k' => ['Scritta sopra il titolo', 'Gioca con le canzoni'],
            'gq_t' => ['Titolo', 'Il quiz *del juke-box*'],
            'gq_i' => ['Introduzione', 'Scegli il livello, la musica e quante domande. Più sei veloce più punti fai, e dopo ogni risposta parte la canzone. Pronto a scalare la classifica?'],
            'gq_hub_t' => ['Pagina Giochi: titolo', 'I *giochi*'],
            'gq_hub_quiz' => ['Pagina Giochi: nome del quiz', 'Il quiz del *Juke Box*'],
            'gq_hub_go' => ['Pagina Giochi: pulsante del quiz', 'Gioca'],
            'gq_hub_soon' => ['Pagina Giochi: scritta in fondo (un trattino = niente)', 'Presto arriveranno altri giochi.'],
            'gq_back' => ['Pulsante per tornare a tutti i giochi', 'Tutti i giochi'],
            'gq_rank_k' => ['Il tuo grado: scritta sopra', 'Il tuo grado'],
            'gq_rank_next' => ['Grado: punti che mancano ({punti}, {grado})', 'Ancora {punti} punti per diventare {grado}'],
            'gq_rank_top' => ['Grado massimo raggiunto', 'Hai raggiunto il grado più alto!'],
            'gq_r1' => ['Grado 1 (da 0 punti)', 'Mangianastri'],
            'gq_r2' => ['Grado 2 (da 2.000 punti)', 'Walkman'],
            'gq_r3' => ['Grado 3 (da 6.000 punti)', 'Autoradio'],
            'gq_r4' => ['Grado 4 (da 15.000 punti)', 'Juke-box'],
            'gq_r5' => ['Grado 5 (da 30.000 punti)', 'Disc jockey'],
            'gq_r6' => ['Grado 6 (da 60.000 punti)', 'Leggenda del vinile'],
            'gq_how' => ['Riquadro: come si fanno i punti', 'Come si fanno i punti'],
            'gq_how1' => ['Punti: riga 1', 'Risposta giusta: da 50 a 100 punti, più sei veloce più ne prendi.'],
            'gq_how2' => ['Punti: riga 2', 'Il livello moltiplica: Facile ×1, Medio ×1,5, Difficile ×2.'],
            'gq_how3' => ['Punti: riga 3', '🔥 Combo: dalla terza risposta giusta di fila i punti valgono doppio. Un errore la spegne.'],
            'gq_how4' => ['Punti: riga 4', 'Hai tre aiuti per partita (50:50, +10 secondi, Salta). Ogni aiuto non usato vale un bonus finale.'],
            'gq_how5' => ['Punti: riga 5', 'C’è una classifica per ogni livello. Il primo della settimana finisce in Home e sceglie il brano del campione.'],
            'gq_col' => ['Collezione: titolo', 'Le tue cassette da collezione'],
            'gq_lev' => ['Scelta del livello', 'Livello'],
            'gq_lv_facile_d' => ['Livello Facile: descrizione', 'Chi canta?'],
            'gq_lv_medio_d' => ['Livello Medio: descrizione', 'Chi canta? Anno?'],
            'gq_lv_difficile_d' => ['Livello Difficile: descrizione', 'Tutto mischiato'],
            'gq_genre' => ['Scelta del genere', 'Quale musica?'],
            'gq_dec' => ['Scelta del decennio', 'Quali anni?'],
            'gq_howmany' => ['Scelta del numero di domande', 'Quante domande?'],
            'gq_audio' => ['Interruttore musica', 'Dopo ogni risposta fammi sentire la canzone'],
            'gq_start' => ['Pulsante per iniziare', 'Gioca'],
            'gq_coin' => ['Cabinato: scritta sullo sportello del gettone', 'Inserisci il gettone'],
            'gq_token' => ['Cabinato: parola gettone (sotto la fessura)', 'gettone'],
            'gq_press' => ['Cabinato: invito in fondo alla scelta', 'Premi START sul pannello'],
            'gq_cab' => ['Cabinato: nome sull’insegna', 'Juke-box Quiz'],
            'gq_lire' => ['Cabinato: prezzo sulle gettoniere', '200 LIRE'],
            'gq_play1' => ['Cabinato: parola “partita” stampata sulla cornice', 'Partita'],
            'gq_idle' => ['Cabinato: scritta sullo schermo in attesa', '200 lire = 1 partita · premi Gioca'],
            'gq_over_down' => ['Cabinato: invito sotto il GAME OVER', 'Salva il tuo nome qui sotto'],
            'gq_cont' => ['Cabinato: pulsante dopo il GAME OVER (chiude lo schermo grande e porta al nome)', 'Metti il tuo nome'],
            'gq_card' => ['Cabinato: cartellino delle istruzioni (righe separate da |)', '1 gettone = 1 partita|A B C D: rispondi|Joystick: livello|START: gioca'],
            'gq_stick' => ['Cabinato: joystick (per chi usa il lettore di schermo)', 'Joystick: cambia livello'],
            'gq_hs' => ['Classifica: insegna', 'High score'],
            'gq_go' => ['Conto alla rovescia: ultima parola', 'Via!'],
            'gq_qnum' => ['Numero della domanda ({i} di {n})', '{i} / {n}'],
            'gq_ty_artist' => ['Tipo: chi canta', '🎤 Chi canta'],
            'gq_ty_year' => ['Tipo: anno', '📅 Che anno'],
            'gq_ty_n1yn' => ['Tipo: numero uno sì/no', '🏆 Numero uno?'],
            'gq_ty_n1year' => ['Tipo: numero uno di un anno', '🏆 Numero uno'],
            'gq_ty_older' => ['Tipo: quale prima', '⏳ Quale prima'],
            'gq_ty_bio' => ['Tipo: biografia', '📖 Biografia'],
            'gq_ty_cur' => ['Tipo: curiosità', '💡 Curiosità'],
            'gq_h50_t' => ['Aiuto 50:50: spiegazione', 'Toglie due risposte sbagliate'],
            'gq_h10_t' => ['Aiuto +10: spiegazione', 'Dieci secondi in più per questa domanda'],
            'gq_hskip' => ['Aiuto salta: nome', 'Salta'],
            'gq_hskip_t' => ['Aiuto salta: spiegazione', 'Passa alla prossima senza perdere la combo'],
            'gq_stop' => ['Pulsante interrompi', 'Interrompi'],
            'gq_stop_q' => ['Interrompi: domanda', 'Vuoi davvero interrompere? La partita non andrà in classifica.'],
            'gq_stop_yes' => ['Interrompi: sì', 'Sì, interrompi'],
            'gq_stop_no' => ['Interrompi: no', 'No, continuo'],
            'gq_right' => ['Risposta giusta', 'Giusto!'],
            'gq_wrong' => ['Risposta sbagliata ({giusta})', 'No! Era: {giusta}'],
            'gq_late' => ['Giusta ma fuori tempo ({giusta})', 'Giusto, ma il tempo era scaduto: {giusta}'],
            'gq_timeout' => ['Tempo scaduto ({giusta})', 'Tempo scaduto! Era: {giusta}'],
            'gq_skipped' => ['Domanda saltata ({giusta})', 'Saltata. Era: {giusta}'],
            'gq_combo_on' => ['Combo accesa', '🔥 Combo! Punti doppi'],
            'gq_listen' => ['Pulsante ascolta', 'Ascolta'],
            'gq_next' => ['Pulsante avanti', 'Avanti'],
            'gq_last' => ['Pulsante dopo l’ultima domanda', 'Vedi il punteggio'],
            'gq_end_k' => ['Fine partita: scritta sopra', 'Partita finita'],
            'gq_st_ok' => ['Statistica: giuste ({giuste}, {n})', '✅ {giuste} giuste su {n}'],
            'gq_st_combo' => ['Statistica: combo migliore ({c})', '🔥 Combo migliore: {c} di fila'],
            'gq_st_bonus' => ['Statistica: bonus aiuti ({punti})', '🎁 Bonus aiuti non usati: +{punti}'],
            'gq_st_rec' => ['Statistica: nuovo record', '⭐ Nuovo record personale!'],
            'gq_v100' => ['Voto: tutto giusto', 'Sei un juke-box vivente!'],
            'gq_v80' => ['Voto: almeno 80%', 'Orecchio d’oro!'],
            'gq_v60' => ['Voto: almeno 60%', 'Disc jockey in erba'],
            'gq_v40' => ['Voto: almeno 40%', 'Radio accesa, volume da alzare'],
            'gq_v20' => ['Voto: almeno 20%', 'Mangianastri un po’ inceppato'],
            'gq_v0' => ['Voto: meno del 20%', 'Riavvolgi il nastro e riprova!'],
            'gq_unlock' => ['Cassetta sbloccata', 'Nuova cassetta sbloccata!'],
            'gq_rankup' => ['Nuovo grado ({grado})', 'Sei salito di grado: ora sei {grado}!'],
            'gq_nick' => ['Classifica: domanda del nome', 'Entra in classifica con un nome'],
            'gq_nick_pre' => ['Scelta: il tuo nome (prima di giocare)', 'Il tuo nome'],
            'gq_nick_pre_i' => ['Scelta: spiegazione sotto il nome', 'Obbligatorio per giocare: a fine partita entri in classifica da solo. Usa un soprannome.'],
            'gq_nick_need' => ['Scelta: avviso se manca il nome', 'INSERT NAME · Scrivi il tuo nome per giocare (almeno 2 lettere).'],
            'gq_auto_saved' => ['Classifica: salvata da sola ({nome}, {pos})', '{nome} è in classifica: {pos}° posto questa settimana!'],
            'gq_nick_ph' => ['Classifica: esempio di nome', 'es. Walkman79'],
            'gq_nick_note' => ['Classifica: avviso sul nome', 'Nome, regione e punteggi si vedono da tutti: usa un soprannome, non nome e cognome. Niente parolacce. Il nome resta tuo: nessun altro potrà usarlo.'],
            'gq_reg' => ['Classifica: domanda della regione', 'Da dove giochi? (facoltativo)'],
            'gq_reg_no' => ['Classifica: regione non detta', 'Preferisco non dirlo'],
            'gq_have' => ['Classifica: ho già un nome', 'Ho già un nome su un altro telefono'],
            'gq_kept' => ['Classifica: record della settimana resta ({punti})', 'In questo livello resta il tuo record della settimana: {punti} punti.'],
            'gq_me_as' => ['Giocatore riconosciuto ({nome})', 'Giochi come {nome}'],
            'gq_rc_t' => ['Codice di recupero: titolo', 'Il tuo codice di recupero'],
            'gq_rc_i' => ['Codice di recupero: spiegazione', 'Serve per riavere nome, grado e cassette su un altro telefono o browser. Conservalo (fai uno screenshot): non lo vedrai più.'],
            'gq_rc_copy' => ['Codice di recupero: pulsante copia', 'Copia il codice'],
            'gq_rec_t' => ['Recupero: titolo', 'Hai già un nome? Recuperalo'],
            'gq_rec_i' => ['Recupero: spiegazione', 'Scrivi il tuo nome e il codice di recupero che ti abbiamo dato la prima volta: ritrovi grado, record e cassette.'],
            'gq_rec_code' => ['Recupero: campo codice', 'Codice (8 lettere)'],
            'gq_rec_btn' => ['Recupero: pulsante', 'Recupera'],
            'gq_rec_ok' => ['Recupero riuscito ({nome})', 'Bentornato, {nome}! Nome, grado e cassette sono di nuovo qui.'],
            'gq_save' => ['Classifica: pulsante salva', 'Salva'],
            'gq_saved' => ['Classifica: salvato ({pos})', 'Sei in classifica: questa settimana sei al {pos}° posto!'],
            'gq_pick_t' => ['Campione: titolo', '🏆 Sei il primo della settimana!'],
            'gq_pick_i' => ['Campione: scegli il brano', 'Scegli il brano del campione: resterà in Home con il tuo nome finché qualcuno non ti supera.'],
            'gq_picked' => ['Campione: brano scelto', 'Fatto! Il tuo brano è in Home.'],
            'gq_cert_save' => ['Attestato: pulsante salva', 'Salva l’attestato'],
            'gq_cert_t' => ['Attestato: titolo', 'Attestato del juke-box'],
            'gq_cert_anon' => ['Attestato: nome se non scritto', 'Ascoltatore misterioso'],
            'gq_share' => ['Pulsante condividi', 'Sfida un amico'],
            'gq_sh_msg' => ['Sfida un amico: messaggio ({punti}, {genere}, {livello})', 'Ho fatto {punti} punti al quiz del juke-box di Infinite Rhythms. Musica: {genere}, livello {livello}. Prova a battermi!'],
            'gq_sh_all' => ['Sfida un amico: parola al posto del genere, se si gioca con tutti', 'tutti i generi'],
            'gq_copy' => ['Sfida un amico: pulsante che copia il messaggio', 'Copia invito'],
            'gq_copied' => ['Sfida un amico: avviso dopo la copia', 'Invito copiato: incollalo dove vuoi'],
            'gq_ch_t' => ['Sfida ricevuta: titolo ({punti})', 'Ti hanno sfidato: batti {punti} punti!'],
            'gq_ch_i' => ['Sfida ricevuta: spiegazione ({genere}, {livello}, {n})', '{genere}, livello {livello}, {n} domande: è già tutto scelto. Scrivi il tuo nome e premi Gioca.'],
            'gq_ch_win' => ['Sfida vinta ({punti})', '🏆 Sfida vinta! Erano {punti} punti'],
            'gq_ch_tie' => ['Sfida pari ({punti})', '🤝 Pari! {punti} punti a testa'],
            'gq_ch_lose' => ['Sfida persa ({punti}, {mancano})', 'Sfida persa: {punti} punti da battere, te ne mancavano {mancano}'],
            'gq_ch_og' => ['Sfida: titolo nell’anteprima del link ({punti})', 'Riesci a battere {punti} punti?'],
            'gq_ch_og_d' => ['Sfida: frase nell’anteprima del link', 'Il quiz del juke-box di Infinite Rhythms: stesso genere, stesso livello. Vediamo chi ne sa di più.'],
            'gq_again' => ['Pulsante rigioca', 'Gioca ancora'],
            'gq_b_k' => ['Classifica: scritta sopra', 'I più bravi'],
            'gq_b_t' => ['Classifica: titolo', 'La *classifica*'],
            'gq_b_week' => ['Classifica: pulsante settimana', 'Questa settimana'],
            'gq_b_all' => ['Classifica: pulsante di sempre', 'Di sempre'],
            'gq_b_empty' => ['Classifica vuota', 'Ancora nessuno: il primo posto è libero!'],
            'gq_b_prev' => ['Vincitore della settimana scorsa ({nome}, {punti})', '🏆 Settimana scorsa ha vinto {nome} con {punti} punti'],
            'gq_err' => ['Errore di rete', 'Connessione persa: riprova tra un attimo.'],
            'gq_a_prima' => ['Cassetta: prima partita (nome|come si sblocca)', 'Lato A|Finisci la prima partita'],
            'gq_a_tutto' => ['Cassetta: tutto giusto', 'Nastro perfetto|Tutto giusto in una partita da almeno 10 domande'],
            'gq_a_combo5' => ['Cassetta: combo 5', 'Fuoco sul piatto|Combo di 5 risposte di fila'],
            'gq_a_combo10' => ['Cassetta: combo 10', 'Inarrestabile|Combo di 10 risposte di fila'],
            'gq_a_diff' => ['Cassetta: livello difficile', 'Esperto|Finisci una partita al livello Difficile'],
            'gq_a_lampo' => ['Cassetta: risposta lampo', 'Riflessi da DJ|Una risposta giusta in meno di 2 secondi'],
            'gq_a_noaiuti' => ['Cassetta: senza aiuti', 'Senza rete|Partita da almeno 10 domande senza aiuti'],
            'gq_a_maratona' => ['Cassetta: 20 domande', 'Maratona|Finisci una partita da 20 domande'],
            'gq_a_fedele' => ['Cassetta: 10 partite', 'Fedele alla radio|Gioca 10 partite'],
            'gq_a_podio' => ['Cassetta: podio', 'Sul podio|Entra tra i primi 3 della settimana'],
            'gq_a_d60' => ['Cassetta: anni 60', 'Beat ’60|Almeno l’80% giusto negli anni ’60 (10+ domande)'],
            'gq_a_d70' => ['Cassetta: anni 70', 'Disco ’70|Almeno l’80% giusto negli anni ’70 (10+ domande)'],
            'gq_a_d80' => ['Cassetta: anni 80', 'Synth ’80|Almeno l’80% giusto negli anni ’80 (10+ domande)'],
            'gq_a_d90' => ['Cassetta: anni 90', 'Eurodance ’90|Almeno l’80% giusto negli anni ’90 (10+ domande)'],
            'gq_a_d2000' => ['Cassetta: anni 2000', 'Millennium|Almeno l’80% giusto negli anni 2000 (10+ domande)'],
            'gq_a_cartoni' => ['Cassetta: cartoni', 'Re delle sigle|Almeno l’80% giusto con i Cartoni (10+ domande)'],
            'h_camp_k' => ['Home: campioni, scritta sopra', 'Il quiz del juke-box'],
            'h_camp_t' => ['Home: campioni, titolo', 'I campioni *della settimana*'],
            'h_camp_i' => ['Home: campioni, frase', 'Il primo di ogni livello sceglie una canzone. Pensi di batterli?'],
            'h_camp_old' => ['Home: campione della settimana scorsa', 'settimana scorsa'],
            'h_camp_song' => ['Home: brano del campione', 'Il brano del campione'],
            'h_camp_go' => ['Home: pulsante sfida', 'Sfida i campioni'],
        ],
        'Player' => [
            'p_now' => ['Scritta “in ascolto”', 'In ascolto'],
            'p_stop' => ['Pulsante stop in alto', 'Ferma'],
            'p_end' => ['Messaggio a fine elenco', 'Fine della cassetta. Grazie per l’ascolto!'],
            'p_err' => ['Video non disponibile ({titolo})', '“{titolo}” non è riproducibile qui: passo al successivo'],
            'p_shuf_on' => ['Shuffle acceso', 'Shuffle attivo'],
            'p_shuf_off' => ['Shuffle spento', 'Riproduzione in ordine'],
        ],
        'Home' => [
            'h_motto' => ['Motto sotto il titolo (scrivi solo un trattino - per toglierlo)', 'La musica non ha età. Le emozioni non hanno tempo.'],
            'h_radio' => ['Pulsante radio', 'Accendi la radio'],
            'h_onair' => ['Scritta dell’insegna della radio (si accende quando suona)', 'ON AIR'],
            'h_tapes_link' => ['Link alle cassette', 'Scegli la cassetta'],
            'h_deck' => ['Pannello equalizzatore ({n} brani, {artisti})', '{n} brani · {artisti} artisti'],
            'h_oggi_k' => ['Riquadro "Oggi": scritta sopra', 'Oggi'],
            'h_oggi_t' => ['Riquadro "Oggi": titolo', 'Il giorno *in musica*'],
            'h_oggi_i' => ['Riquadro "Oggi": introduzione', 'Una canzone e un artista nuovi ogni giorno. Domani la puntina cade su un altro disco.'],
            'h_oggi_song' => ['Riquadro "Oggi": etichetta del brano', 'Il brano del giorno'],
            'h_oggi_art' => ['Riquadro "Oggi": etichetta dell’artista', 'L’artista del giorno'],
            'h_feat_k' => ['Brano del giorno: scritta sopra', 'Ogni giorno una canzone diversa'],
            'h_feat_t' => ['Brano del giorno: titolo', 'Il brano *del giorno*'],
            'h_feat_i' => ['Brano del giorno: introduzione', 'Oggi la puntina cade su questo disco. Domani ce ne sarà un altro.'],
            'h_feat_today' => ['Brano del giorno: etichetta data', 'Oggi'],
            'h_feat_more' => ['Brano del giorno: link curiosità', 'Scopri la storia'],
            'h_tapes_k' => ['Cassette: scritta sopra', 'Scegli il genere'],
            'h_tapes_t' => ['Cassette: titolo', 'Le mie *cassette*'],
            'h_tapes_i' => ['Cassette: introduzione', 'Ogni cassetta raccoglie le canzoni che hanno segnato il suo decennio, scelte una per una, con la storia dietro ogni canzone.'],
            'h_tapes_n' => ['Cassette: numero brani ({n})', '{n} brani'],
            'h_qa_k' => ['Tutto di quegli anni: scritta sopra', 'Non solo canzoni'],
            'h_qa_t' => ['Tutto di quegli anni: titolo', 'Tutto *di quegli anni*'],
            'h_qa_i' => ['Tutto di quegli anni: frase sotto i riquadri', 'Quello che c’era in TV, al cinema e in cameretta mentre la radio passava queste canzoni.'],
            'h_qa_tv' => ['Tutto di quegli anni: riquadro TV', 'TV'],
            'h_qa_cinema' => ['Tutto di quegli anni: riquadro cinema', 'Cinema'],
            'h_qa_pers' => ['Tutto di quegli anni: riquadro personaggi', 'Personaggi'],
            'h_qa_ogg' => ['Tutto di quegli anni: riquadro oggetti', 'Oggetti'],
            'h_qa_gio' => ['Tutto di quegli anni: riquadro giochi', 'Giochi'],
            'h_qa_anno' => ['Tutto di quegli anni: riquadro degli anni', 'Anno per anno'],
            'h_res_k' => ['Riprendi: scritta sopra', 'Bentornato'],
            'h_res_t' => ['Riprendi: testo', 'Riprendi da dove eri'],
            'h_res_btn' => ['Riprendi: pulsante', 'Riprendi'],
            'h_radio_sub' => ['Scritta accanto al pulsante della radio', 'Ascolta la radio'],
            'cs_menu' => ['Chi sono: nome nel menu', 'Chi sono'],
            'cs_k' => ['Chi sono: scritta sopra', 'Chi c’è dietro Infinite Rhythms'],
            'cs_t' => ['Chi sono: titolo', 'Chi *sono*'],
            'cs_why_t' => ['Chi sono: titolo del perché', 'Perché *l’ho fatto*'],
            'cs_why' => ['Chi sono: il perché del sito', 'Infinite Rhythms è un mio progetto. L’ho creato perché la musica con cui sono cresciuto non diventi soltanto un ricordo. Ma una canzone non arriva mai da sola: si porta dietro la TV, i film, gli oggetti e i giochi di quegli anni. Per questo qui ho voluto mettere tutto insieme.'],
            'cs_wh_t' => ['Chi sono: titolo di cosa c’è nel sito', 'Cosa *ci trovi*'],
            'cs_wh_song' => ['Chi sono: pulsante canzoni, nome', 'Le canzoni'],
            'cs_wh_song_d' => ['Chi sono: pulsante canzoni, frase', 'Quelle che hanno segnato ogni decennio, scelte una per una, con la loro storia'],
            'cs_wh_diz' => ['Chi sono: pulsante Enciclopop, nome', 'L’Enciclopop'],
            'cs_wh_diz_d' => ['Chi sono: pulsante Enciclopop, frase', 'TV, cinema, personaggi, oggetti e modi di dire'],
            'cs_wh_anni' => ['Chi sono: pulsante Amarcord, nome', 'Amarcord'],
            'cs_wh_anni_d' => ['Chi sono: pulsante Amarcord, frase', 'Cosa succedeva, anno per anno'],
            'cs_wh_gio' => ['Chi sono: pulsante giochi, nome', 'I giochi'],
            'cs_wh_gio_d' => ['Chi sono: pulsante giochi, frase', 'Scappa dalla cameretta, fai il DJ in garage, scopri quanti oggetti hai usato'],
            'cs_gen_t' => ['Chi sono: titolo del riquadro sulla generazione', 'La mia generazione: la X'],
            'cs_idx' => ['Chi sono: sopra l’elenco delle tracce ({n} tracce, {m} minuti)', 'La mia storia in {n} tracce · {m} minuti di lettura'],
            'cs_side_a' => ['Chi sono: nome del Lato A', 'Lato A · Da dove vengo'],
            'cs_side_b' => ['Chi sono: nome del Lato B', 'Lato B · A voi'],
            'cs_chain_t' => ['Chi sono: titolo del nastro delle generazioni', 'Il nastro non si spezza'],
            'cs_g1' => ['Chi sono: nastro, prima bobina', 'I nostri genitori'],
            'cs_g2' => ['Chi sono: nastro, seconda tappa', 'Noi, la Generazione X'],
            'cs_g3' => ['Chi sono: nastro, terza tappa', 'Voi, ragazzi di oggi'],
            'cs_g4' => ['Chi sono: nastro, ultima bobina', 'Chi verrà'],
            'cs_top' => ['Chi sono: torna all’elenco delle tracce', 'Torna alle tracce'],
            'cs_more' => ['Home: pulsante verso la pagina Chi sono', 'Scopri chi sono'],
            'ad_open' => ['Artista del giorno: pulsante biografia', 'Leggi la biografia'],
            'ad_close' => ['Artista del giorno: chiudi la finestra', 'Chiudi'],
            'h_love_k' => ['I più amati: scritta sopra', 'Scelti da voi'],
            'h_love_t' => ['I più amati: titolo', 'I più *amati*'],
            'h_love_i' => ['I più amati: introduzione', 'I brani che hanno ricevuto più cuori ❤️ dagli ascoltatori. Tocca il cuore sotto le canzoni che ami.'],
            'h_shorts_k' => ['Ultimi Shorts: scritta sopra', 'Dal canale YouTube'],
            'h_shorts_t' => ['Ultimi Shorts: titolo', 'Gli ultimi *Shorts*'],
            'h_shorts_i' => ['Ultimi Shorts: introduzione', 'Storie e curiosità in meno di un minuto, dal canale di Infinite Rhythms. Tocca uno Short per guardarlo qui.'],
            'lk_btn' => ['Cuore: descrizione per chi usa lettori vocali', 'Mi piace'],
            'mu_err_ok' => ['Voto: manca la casella privacy', 'Per inviare devi accettare la pubblicazione.'],
            'mu_err_link' => ['Voto: link non ammessi', 'Per favore niente link o indirizzi di siti.'],
            'ar_more' => ['Archivi: carica altri', 'Carica altri'],
            'ar_end' => ['Archivi: fine elenco', 'Questi sono tutti.'],
            'h_voti_k' => ['Voto al sito: scritta sopra', 'Il tuo parere'],
            'h_voti_t' => ['Voto al sito: titolo', 'Che voto *dai al sito?*'],
            'h_voti_i' => ['Voto al sito: frase che invita a scrivere', 'Bastano cinque secondi: scegli le stelle. Ma se hai due righe da dedicarmi, un parere o un consiglio vale più di mille stelle: dimmi cosa ti è piaciuto e cosa cambieresti.'],
            'v_btn' => ['Voto: pulsante per votare', 'Dai il tuo voto'],
            'v_all' => ['Voto: pulsante per leggere i pareri', 'Leggi tutti i pareri'],
            'v_read' => ['Voto: pulsante che apre stelle e pareri', 'Leggi i pareri'],
            'v_modal' => ['Voto: titolo della finestra', 'Il tuo voto'],
            'v_modal_i' => ['Voto: frase nella finestra', 'Quante stelle merita Infinite Rhythms? Se vuoi, aggiungi un parere o un consiglio: lo leggo davvero.'],
            'v_nome' => ['Voto: campo nome', 'Il tuo nome (serve solo se scrivi un parere)'],
            'v_testo' => ['Voto: campo parere', 'Il tuo parere o consiglio (facoltativo)'],
            'v_ph' => ['Voto: esempio nel parere', 'Mi è piaciuto… Mi piacerebbe trovare…'],
            'v_consenso' => ['Voto: casella privacy', 'Accetto che il voto e l’eventuale parere vengano pubblicati dopo l’approvazione.'],
            'v_invia' => ['Voto: pulsante invia', 'Invia il voto'],
            'v_mod' => ['Voto: nota', 'Ogni voto viene letto e approvato prima di comparire. Niente link, niente pubblicità.'],
            'v_ok' => ['Voto: inviato', 'Grazie! Il tuo voto comparirà dopo l’approvazione.'],
            'v_empty' => ['Voto: ancora nessun voto', 'Ancora nessun voto: sii il primo a dire cosa pensi del sito!'],
            'v_err_stelle' => ['Voto: mancano le stelle', 'Scegli da 1 a 5 stelle.'],
            'v_err_nome' => ['Voto: manca il nome', 'Se scrivi un parere, indica anche un nome (massimo 40 caratteri).'],
            'v_err_testo' => ['Voto: parere non valido', 'Il parere deve avere tra 10 e 600 caratteri.'],
            'v_votes' => ['Voto: parola voti', 'voti'],
            'v_none_text' => ['Voto: nessun parere scritto', 'Ancora nessun parere scritto: scrivi tu il primo!'],
            'mu_err_wait' => ['Voto: troppi messaggi', 'Hai appena scritto: aspetta un minuto prima di inviarne un altro.'],
            'h_art_k' => ['Artista del giorno: scritta sopra', 'Ogni giorno un nuovo volto'],
            'h_art_t' => ['Artista del giorno: titolo', 'L’artista *del giorno*'],
            'ad_today' => ['Artista del giorno: etichetta', 'Oggi ti racconto'],
            'ad_play' => ['Artista del giorno: pulsante ({n} = brani)', 'Ascolta i suoi brani ({n})'],
            'ad_win' => ['Artista del giorno: nome finestra', 'biografia.txt'],
            'ad_more' => ['Artista del giorno: leggi tutto', 'Leggi la biografia completa'],
            'ad_less' => ['Artista del giorno: chiudi', 'Chiudi'],
            'ad_cur' => ['Artista del giorno: titolo curiosità', 'Curiosità'],
            'ad_src' => ['Artista del giorno: fonte del testo', 'Testo tratto da'],
            'h_dec_k' => ['Radio per decennio: scritta sopra', 'Macchina del tempo'],
            'h_dec_t' => ['Radio per decennio: titolo', 'Radio *per decennio*'],
            'h_dec_i' => ['Radio per decennio: introduzione', 'Scegli gli anni: la radio pesca a sorpresa tra tutte le cassette di quel decennio.'],
            'h_dec_n' => ['Radio per decennio: numero brani ({n})', '{n} brani'],
            'h_dec_80' => ['Radio per decennio: nome del pulsante anni ’80', 'Anni ’80'],
            'h_dec_70' => ['Radio per decennio: nome del pulsante anni ’70', 'Anni ’70 e prima'],
            'h_ann_k' => ['Compiono gli anni: scritta sopra', 'Buon compleanno'],
            'h_ann_t' => ['Compiono gli anni: titolo', 'Compiono *gli anni*'],
            'h_ann_i' => ['Compiono gli anni: introduzione', 'Canzoni che quest’anno spengono le candeline: sembra ieri, vero?'],
            'h_ann_age' => ['Compiono gli anni: etichetta ({n} = anni)', '{n} anni'],
            'h_ann_all' => ['Compiono gli anni: pulsante', 'Ascoltale tutte'],
            'h_pick_k' => ['Le scelte di Andrea: scritta sopra', 'Consigliati'],
            'h_pick_t' => ['Le scelte di Andrea: titolo', 'Le scelte *di Andrea*'],
            'h_pick_i' => ['Le scelte di Andrea: introduzione', 'Non è una classifica: sono i brani che sto ascoltando di più in questo periodo.'],
            'h_mem_k' => ['Racconto: scritta sopra', 'Chi c’è dietro'],
            'h_mem_t' => ['Racconto: titolo', 'Infinite *Rhythms*'],
            'h_mem_k2' => ['Racconto: titolo della parte “ricordo” (dopo Continua a leggere)', 'Un semplice ricordo'],
            'h_mem_win' => ['Racconto: nome finestra', 'chi-sono.txt'],
            'h_mem_more' => ['Racconto: pulsante apri', 'Continua a leggere'],
            'h_mem_less' => ['Racconto: pulsante chiudi', 'Chiudi il racconto'],
        ],
        'Pagine raccolta (es. Dance)' => [
            'r_btn' => ['Pulsante principale', 'Scegli il decennio'],
            'r_story_link' => ['Link alla storia', 'La storia della dance'],
            'st_link' => ['Pagine dei generi: link alla storia ({nome})', 'La storia'],
            'st_k' => ['Pagine dei generi: scritta sopra la storia', 'Come è nato tutto'],
            'st_title' => ['Pagine dei generi: titolo della storia se non lo scrivi ({nome})', 'La storia della musica {nome}'],
            'st_soon' => ['Pagine dei generi: storia non ancora scritta ({nome})', 'La storia della musica {nome} è in arrivo: la racconterò presto qui, tra date, dischi e ricordi.'],
            'r_k' => ['Cassette: scritta sopra', 'Side A · Side B · Bonus'],
            'r_t' => ['Cassette: titolo', 'Scegli la *cassetta*'],
            'r_i' => ['Cassette: introduzione', 'Infila la cassetta: i brani di ogni decennio, con le curiosità dietro ogni canzone.'],
            'rs_k' => ['Electronic: scritta sopra le cassette', 'Side A · Side B'],
            'rs_btn' => ['Electronic: pulsante principale (brani a caso)', 'In the mix'],
            'rs_story' => ['Electronic: link alla storia di ogni genere ({nome})', 'Storia della {nome}'],
            'rs_t' => ['Electronic: titolo', 'Scegli la *cassetta*'],
            'rs_i' => ['Electronic: introduzione', 'Due cassette, due anime della pista: scegli tra Dance e House.'],
            'r_n' => ['Numero brani sotto la cassetta ({n})', '{n} brani'],
            'r_deck' => ['Pannello equalizzatore ({c} cassette, {n} brani)', '{c} cassette · {n} brani'],
            'r_story_k' => ['Storia: scritta sopra', 'Dance 80’s – 2010’s'],
            'r_story_win' => ['Storia: nome finestra', 'storia_della_dance.txt'],
            'r_more' => ['Storia: pulsante apri', 'Leggi tutta la storia'],
            'r_less' => ['Storia: pulsante chiudi', 'Chiudi la storia'],
        ],
        'Privacy e cookie' => [
            'ck_title' => ['Banner: titolo', 'Musica da YouTube'],
            'ck_txt' => ['Banner: testo', 'Per farti ascoltare i brani questo sito usa i video di YouTube (Google). Quando avvii la musica, YouTube può installare cookie e raccogliere dati sul tuo dispositivo. Puoi accettare o rifiutare: se rifiuti, il sito funziona lo stesso ma la musica non parte.'],
            'ck_ok' => ['Banner: pulsante accetta', 'Accetta e ascolta'],
            'ck_no' => ['Banner: pulsante rifiuta', 'Rifiuta'],
            'ck_link' => ['Banner: link all\'informativa', 'Privacy e cookie policy'],
            'ck_manage' => ['Link in fondo alla pagina per cambiare scelta', 'Gestisci cookie'],
            'ck_ask' => ['Messaggio quando si preme Play senza consenso', 'Per ascoltare la musica serve il permesso di caricare YouTube.'],
            'ck_video' => ['Pannello con video YouTube senza consenso', 'Video da YouTube: accetta i cookie di YouTube per vederlo'],
            'ck_show' => ['Pannello: pulsante per mostrare il video', 'Mostra il video'],
        ],
    ];
}

function ir_texts() {
    static $memo = null;
    if ($memo !== null && (!is_admin() || !empty($GLOBALS['ir_list_fast'])) && empty($GLOBALS['ir_pages_dirty'])) return $memo;
    $saved = get_option('ir_texts', []);
    $saved = is_array($saved) ? $saved : [];
    $out = [];
    foreach (ir_text_defs() as $group) foreach ($group as $k => $d) $out[$k] = (isset($saved[$k]) && trim($saved[$k]) !== '') ? $saved[$k] : $d[1];
    // 4.24: sul sito il numero dei brani non si mostra da nessuna parte (neanche se il vecchio testo salvato lo conteneva)
    $out['g_title'] = 'I *brani*'; $out['g_deck'] = '{anni} · {artisti} artisti'; $out['h_deck'] = '{artisti} artisti'; $out['r_deck'] = '{c} cassette';
    $out['h_tapes_n'] = ''; $out['h_dec_n'] = ''; $out['r_n'] = ''; $out['an_hp_n'] = 'tocca per aprire'; $out['ad_play'] = 'Ascolta i suoi brani';
    $out['an_music_i'] = 'I brani di quell’anno presenti nelle cassette: premi Ascolta e lascia andare la musica.';
    $memo = $out;
    return $out;
}

/** Scritta semplice (già sicura per l'HTML). */
function ir_t($k, $repl = []) {
    if (isset($GLOBALS['ir_fe_used'])) $GLOBALS['ir_fe_used'][$k] = 1; // 4.26.163: testi usati in questa pagina (✏ Testi, solo amministratore)
    $t = ir_texts();
    $s = isset($t[$k]) ? $t[$k] : $k;
    foreach ($repl as $a => $b) $s = str_replace('{' . $a . '}', $b, $s);
    return esc_html(str_replace('*', '', $s));
}

/** Titolo: *parola* diventa la parte al neon contornata. */
function ir_title($k, $repl = []) {
    if (isset($GLOBALS['ir_fe_used'])) $GLOBALS['ir_fe_used'][$k] = 1; // 4.26.163: testi usati in questa pagina (✏ Testi, solo amministratore)
    $t = ir_texts();
    $s = isset($t[$k]) ? $t[$k] : $k;
    foreach ($repl as $a => $b) $s = str_replace('{' . $a . '}', $b, $s);
    return preg_replace('~\*(.+?)\*~u', '<em>$1</em>', esc_html($s));
}

/* =====================================================================
   COLORI
   ===================================================================== */
function ir_color_defs() {
    return [
        'bg' => ['Sfondo del sito', '#07050d'],
        'card' => ['Pannelli e schede dei brani', '#0e0a1a'],
        'text' => ['Testo principale', '#f6f3ff'],
        'muted' => ['Testo secondario', '#b9b2cf'],
        'cur' => ['Pulsante “Curiosità”', '#ffd600'],
        'stop' => ['Tasto chiudi (X)', '#ff3b3b'],
        'eq1' => ['Equalizzatore: LED bassi', '#2bff6e'],
        'eq2' => ['Equalizzatore: LED medi', '#ffe600'],
        'eq3' => ['Equalizzatore: LED alti', '#ff3b3b'],
        'cnt' => ['Contatore visite: cifre', '#16ff5c'],
        'shell' => ['Cassette: plastica', '#2b2b2e'],
        'label' => ['Cassette: etichetta', '#f2e9d4'],
        'band1' => ['Cassette: banda 1', '#e63946'],
        'band2' => ['Cassette: banda 2', '#f08a24'],
        'band3' => ['Cassette: banda 3', '#f6c443'],
    ];
}
function ir_colors() {
    static $memo = null;
    if ($memo !== null && (!is_admin() || !empty($GLOBALS['ir_list_fast'])) && empty($GLOBALS['ir_pages_dirty'])) return $memo;
    $saved = get_option('ir_colors', []);
    $out = [];
    foreach (ir_color_defs() as $k => $d) $out[$k] = (is_array($saved) && !empty($saved[$k])) ? $saved[$k] : $d[1];
    $memo = $out;
    return $out;
}

/* =====================================================================
   SEZIONI DELLA HOME (ordine e visibilità)
   ===================================================================== */
function ir_home_defs() {
    return ['cassette' => 'Le cassette', 'quegli' => 'Tutto di quegli anni (TV, cinema, personaggi, oggetti, giochi, anni)', 'resume' => 'Riprendi da dove eri (solo per chi torna)', 'feature' => 'Il brano del giorno', 'shorts' => 'Gli ultimi Shorts del canale (se ce ne sono)', 'artist' => 'L’artista del giorno', 'decades' => 'Radio per decennio',
        'anniv' => 'Compiono gli anni', 'picks' => 'Le scelte di Andrea', 'loved' => 'I più amati dagli ascoltatori (cuori ❤️)', 'voti' => 'Il voto al sito (stelline e pareri)', 'campioni' => 'I campioni del quiz (Giochi)', 'ricordo' => 'Chi c’è dietro Infinite Rhythms (racconto)'];
}
function ir_home_sections() {
    $saved = (int) get_option('ir_home_ver', 1) >= 2 ? get_option('ir_home', []) : []; // Home 2026: nuovo ordine
    $defs = ir_home_defs();
    $out = [];
    if (is_array($saved)) foreach ($saved as $row) if (isset($row['k'], $defs[$row['k']]) && !isset($out[$row['k']])) $out[$row['k']] = !empty($row['on']);
    // sezioni nuove: inserite subito dopo quella che le precede nell'elenco predefinito
    $prev = null;
    foreach ($defs as $k => $l) {
        if (!isset($out[$k])) {
            $new = [];
            if ($prev === null) $new[$k] = true;
            foreach ($out as $kk => $v) { $new[$kk] = $v; if ($kk === $prev) $new[$k] = true; }
            if (!isset($new[$k])) $new[$k] = true;
            $out = $new;
        }
        $prev = $k;
    }
    return $out;
}

/* =====================================================================
   ALTRE IMPOSTAZIONI (link, contatore, racconti, radio)
   ===================================================================== */
/** 4.24.32: grafica del sito: 'cam' = Cameretta (predefinita), 'neon' = quella di prima, 'noir' = Neon Noir (4.24.34). */
function ir_stile() {
    static $v = null;
    if ($v === null || is_admin()) { $o = get_option('ir_stile', 'cam'); $v = in_array($o, ['neon', 'noir', 'club'], true) ? $o : 'cam'; }
    return $v;
}
/** 4.25.0: Neon Noir e Club condividono lo stesso impianto (ir-noir.css); Club ci aggiunge sopra ir-club.css. */
function ir_stile_noir() { return in_array(ir_stile(), ['noir', 'club'], true); }
/** true per le grafiche costruite sulla Cameretta (Cameretta e Neon Noir): stessi numeri a 3 cifre e stessi comandi. */
function ir_stile_cam() { return in_array(ir_stile(), ['cam', 'noir', 'club'], true); }

function ir_settings() {
    static $memo = null;
    if ($memo !== null && (!is_admin() || !empty($GLOBALS['ir_list_fast'])) && empty($GLOBALS['ir_pages_dirty'])) return $memo;
    $s = get_option('ir_settings', []);
    $s = is_array($s) ? $s : [];
    $out = ['counter_start' => isset($s['counter_start']) ? (int) $s['counter_start'] : 0,
        'youtube' => !empty($s['youtube']) ? $s['youtube'] : 'https://www.youtube.com/@andreasnetwork',
        'paypal' => !empty($s['paypal']) ? $s['paypal'] : 'https://www.paypal.com/donate/?hosted_button_id=PVNS5SWB5YAMG'];
    foreach (['ricordo', 'storia', 'storia_titolo', 'galleria'] as $t) $out[$t] = isset($s[$t]) ? trim((string) $s[$t]) : '';
    $out['jingle_file'] = isset($s['jingle_file']) ? (string) $s['jingle_file'] : '';
    $out['jingle_every'] = isset($s['jingle_every']) && $s['jingle_every'] !== '' ? (int) $s['jingle_every'] : 5;
    $out['jingle_on'] = !empty($s['jingle_text']) ? $s['jingle_text'] : 'Radio Andreasnetwork, benvenuti e buon ascolto!';
    $out['jingle_dec'] = !empty($s['jingle_dec']) ? $s['jingle_dec'] : 'Radio Andreasnetwork: viaggio negli anni {decennio}. Buon ascolto!';
    $out['privacy_on'] = !isset($s['privacy_on']) || !empty($s['privacy_on']);
    $out['cnt_show'] = !empty($s['cnt_show']); // contatore visite visibile sul sito (di base no: conta lo stesso)
    $out['titolare'] = isset($s['titolare']) && $s['titolare'] !== '' ? (string) $s['titolare'] : 'Andrea Iovino';
    $out['email'] = isset($s['email']) ? (string) $s['email'] : '';
    $out['privacy_url'] = isset($s['privacy_url']) ? (string) $s['privacy_url'] : '';
    $out['privacy_extra'] = isset($s['privacy_extra']) ? (string) $s['privacy_extra'] : '';
    $out['chi_sono'] = isset($s['chi_sono']) && trim((string) $s['chi_sono']) !== '' ? (string) $s['chi_sono'] : (string) @file_get_contents(IR_DIR . 'includes/chi-sono.html');
    $out['diz_foto'] = isset($s['diz_foto']) && is_array($s['diz_foto']) ? $s['diz_foto'] : [];
    $out['diz_foto_cred'] = isset($s['diz_foto_cred']) && is_array($s['diz_foto_cred']) ? $s['diz_foto_cred'] : []; // 4.26.184
    // 4.26.190: le foto del Dizionario stanno in due opzioni piccole e separate (sul sito di Andrea quelle dentro ir_settings non restavano salvate)
    $dzf = get_option('ir_diz_foto', null); if (is_array($dzf)) $out['diz_foto'] = $dzf;
    $dzc = get_option('ir_diz_foto_cred', null); if (is_array($dzc)) $out['diz_foto_cred'] = $dzc;
    $out['dizionario'] = isset($s['dizionario']) && trim((string) $s['dizionario']) !== '' ? (string) $s['dizionario'] : (string) @file_get_contents(IR_DIR . 'includes/dizionario.txt');
    $out['ricordo_on'] = !isset($s['ricordo_on']) || !empty($s['ricordo_on']);
    $out['paypal_logo'] = isset($s['paypal_logo']) && strpos((string) $s['paypal_logo'], 'upload.wikimedia.org') === false ? (string) $s['paypal_logo'] : '';
    $out['app_on'] = !isset($s['app_on']) || !empty($s['app_on']);
    $out['app_name'] = !empty($s['app_name']) ? (string) $s['app_name'] : 'Infinite Rhythms';
    $out['app_short'] = !empty($s['app_short']) ? (string) $s['app_short'] : 'IR Rhythms';
    $out['app_icon'] = isset($s['app_icon']) ? (string) $s['app_icon'] : '';
    $out['cs_url'] = isset($s['cs_url']) ? (string) $s['cs_url'] : '';
    $out['cs_menu'] = !isset($s['cs_menu']) || !empty($s['cs_menu']);
    $out['logo_foot'] = !isset($s['logo_foot']) || !empty($s['logo_foot']); // 4.26.98: logo a cassetta in fondo alla pagina
    $out['logo_og'] = !isset($s['logo_og']) || !empty($s['logo_og']); // 4.26.98: logo come anteprima delle condivisioni della Home
    $out['velo_on'] = !isset($s['velo_on']) || !empty($s['velo_on']); // 4.26.14: velatura scura sulle foto di sfondo (stile "club": colori vivi, scritte bianche leggibili)
    $out['velo_k'] = isset($s['velo_k']) && $s['velo_k'] !== '' ? max(0, min(95, (int) $s['velo_k'])) : 62;
    $out['velo_c'] = isset($s['velo_c']) && preg_match('~^#[0-9a-fA-F]{6}$~', (string) $s['velo_c']) ? (string) $s['velo_c'] : '#140a2e';
    $out['cs_storia'] = isset($s['cs_storia']) && trim((string) $s['cs_storia']) !== '' ? (string) $s['cs_storia'] : (string) @file_get_contents(IR_DIR . 'includes/chi-sono-storia.html'); // 4.26.7: pagina Chi sono a cassetta
    $out['diz_storia'] = isset($s['diz_storia']) && trim((string) $s['diz_storia']) !== '' ? (string) $s['diz_storia'] : (string) @file_get_contents(IR_DIR . 'includes/dizionario-storia.html'); // 4.26.180: racconto del Dizionario
    $out['generazione'] = isset($s['generazione']) && trim((string) $s['generazione']) !== '' ? (string) $s['generazione'] : (string) @file_get_contents(IR_DIR . 'includes/generazione.html');
    $out['anni_url'] = isset($s['anni_url']) ? (string) $s['anni_url'] : '';
    $out['anni_menu'] = !isset($s['anni_menu']) || !empty($s['anni_menu']);
    $out['anni_da'] = isset($s['anni_da']) ? max(1900, (int) $s['anni_da']) : 1965;
    $out['anni_a'] = isset($s['anni_a']) ? min(2100, max($out['anni_da'], (int) $s['anni_a'])) : 2014;
    $out['yt_key'] = isset($s['yt_key']) ? (string) $s['yt_key'] : '';
    $out['theme_reset_off'] = isset($s['theme_reset_off']) ? (int) $s['theme_reset_off'] : 1;
    $out['gemini_key'] = isset($s['gemini_key']) ? (string) $s['gemini_key'] : '';
    $out['discogs_token'] = isset($s['discogs_token']) ? (string) $s['discogs_token'] : '';
    $out['ai_discogs'] = !empty($s['ai_discogs']); // 4.26.58: dati del disco nelle schede (spento: solo storia e curiosità)
    $out['lyr_on'] = !isset($s['lyr_on']) || !empty($s['lyr_on']);
    $out['cmt_on'] = !isset($s['cmt_on']) || !empty($s['cmt_on']); // 4.26.143: commenti di YouTube sul sito
    $out['cache_ok'] = !isset($s['cache_ok']) || !empty($s['cache_ok']); // 4.26.36: le pagine si possono tenere nella cache del server (Aruba HiSpeed Cache)
    foreach (['bg_anni', 'bg_diz', 'bg_cs', 'bg_privacy', 'bg_anni_m', 'bg_diz_m', 'bg_cs_m', 'bg_privacy_m', 'bg_anni_pos', 'bg_diz_pos', 'bg_cs_pos', 'bg_privacy_pos'] as $bk) $out[$bk] = isset($s[$bk]) ? (string) $s[$bk] : ''; // 4.26.13: foto per il telefono e punto da tenere
    $out['bg_op'] = isset($s['bg_op']) && $s['bg_op'] !== '' ? max(10, min(100, (int) $s['bg_op'])) : 100; // 4.25.16: visibilità della foto di sfondo (%)
    $out['anni_info'] = isset($s['anni_info']) && is_array($s['anni_info']) ? $s['anni_info'] : [];
    $out['diz_url'] = isset($s['diz_url']) ? (string) $s['diz_url'] : '';
    $out['giochi_url'] = isset($s['giochi_url']) ? (string) $s['giochi_url'] : ''; // 4.26.15: pagina Giochi
    $out['gq_board'] = !isset($s['gq_board']) || !empty($s['gq_board']);
    $out['gq_n'] = isset($s['gq_n']) && in_array((int) $s['gq_n'], [5, 10, 15, 20], true) ? (int) $s['gq_n'] : 10;
    foreach (['gq_sec1' => 20, 'gq_sec2' => 15, 'gq_sec3' => 10] as $sk => $sd) $out[$sk] = isset($s[$sk]) && (int) $s[$sk] ? max(5, min(60, (int) $s[$sk])) : $sd;
    $out['gq_bad'] = isset($s['gq_bad']) ? (string) $s['gq_bad'] : '';
    foreach (['bg_gq', 'bg_gq_m', 'bg_gq_pos'] as $bk) $out[$bk] = isset($s[$bk]) ? (string) $s[$bk] : '';
    $out['diz_menu'] = !isset($s['diz_menu']) || !empty($s['diz_menu']);
    $out['jingle_mid'] = !empty($s['jingle_mid']) ? $s['jingle_mid'] : 'State ascoltando Radio Andreasnetwork. Restate con noi!';
    if ($out['ricordo'] === '') $out['ricordo'] = (string) @file_get_contents(IR_DIR . 'includes/ricordo.html');
    if ($out['storia'] === '') $out['storia'] = (string) @file_get_contents(IR_DIR . 'includes/storia.html');
    if ($out['storia_titolo'] === '') $out['storia_titolo'] = trim((string) @file_get_contents(IR_DIR . 'includes/storia-titolo.txt'));
    if ($out['galleria'] === '') { $g = json_decode((string) @file_get_contents(IR_DIR . 'includes/galleria.json'), true); $out['galleria'] = is_array($g) ? implode("\n", $g) : ''; }
    $memo = $out;
    return $out;
}

/* =====================================================================
   BRANI
   ===================================================================== */
/** 4.26.124: pagine dei live set (House → Live Party): titolo intero come su YouTube, niente "Lo sapevi che…",
    niente controlli (anni su Discogs, IA, Controlla i video). */
function ir_full_title_pages() { return apply_filters('ir_full_title_pages', ['house-live']); }
function ir_is_live_page($g) { return in_array((string) $g, ir_full_title_pages(), true); }
/** 4.26.133 (Andrea): niente "Lo sapevi che…" nei brani House e in House → Live Party. I testi già scritti restano salvati
    nel brano (pannello), ma sul sito non si vedono e l'IA non li scrive più. */
function ir_no_cur_pages() { return array_values(array_unique(apply_filters('ir_no_cur_pages', array_merge(['house'], ir_full_title_pages())))); }
function ir_no_cur($g) { return in_array((string) $g, ir_no_cur_pages(), true); }
function ir_get_tracks($genre = null) {
    $key = 'ir_tr_' . get_option('ir_cache_ver', 1) . '_' . IR_VER . '_' . ($genre ? (is_array($genre) ? md5(implode(',', $genre)) : $genre) : 'all');
    $cached = get_transient($key);
    if (is_array($cached)) return $cached;
    $args = ['post_type' => 'ir_brano', 'post_status' => 'publish', 'posts_per_page' => -1, 'no_found_rows' => true,
        'orderby' => ['menu_order' => 'ASC', 'date' => 'ASC']];
    if ($genre) $args['meta_query'] = [['key' => '_ir_genere', 'value' => $genre, 'compare' => is_array($genre) ? 'IN' : '=']];
    $valid = ir_genres();
    $out = [];
    foreach (get_posts($args) as $p) {
        $id = get_post_meta($p->ID, '_ir_youtube', true);
        $g = (string) get_post_meta($p->ID, '_ir_genere', true);
        if (!$id || !isset($valid[$g])) continue;
        $out[] = [
            'id' => $id,
            'a'  => (string) get_post_meta($p->ID, '_ir_artista', true),
            't'  => html_entity_decode(get_the_title($p), ENT_QUOTES, 'UTF-8'),
            'v'  => (string) get_post_meta($p->ID, '_ir_versione', true),
            'y'  => (string) get_post_meta($p->ID, '_ir_anno', true),
            'c'  => (string) get_post_meta($p->ID, '_ir_curiosita', true),
            'g'  => $g,
            'd'  => $p->post_date,
            'p'  => $p->ID,
            'k'  => (int) get_post_meta($p->ID, '_ir_scelta', true),
            'o'  => (string) get_post_meta($p->ID, '_ir_oggi', true),
            'e'  => (string) get_post_meta($p->ID, '_ir_emozione', true),
            'm'  => (string) get_post_meta($p->ID, '_ir_cover', true), // 4.26.66: immagine di "Lo sapevi che…" scelta da Andrea
            's'  => (string) get_post_meta($p->ID, '_ir_short', true), // 4.26.150: lo Short del brano (id YouTube)
        ];
        if (function_exists('ir_case_show')) { $i = count($out) - 1; ir_case_show($out[$i]); } // 4.26.161: maiuscole anche sul sito, come sono scritti
        if (ir_no_cur($g)) { $i = count($out) - 1; $out[$i]['c'] = $out[$i]['e'] = $out[$i]['o'] = $out[$i]['m'] = ''; $out[$i]['nc'] = 1; } // 4.26.133
    }
    set_transient($key, $out, DAY_IN_SECONDS);
    return $out;
}

/** Ricava l'ID di 11 caratteri da un link YouTube qualsiasi. */
function ir_youtube_id($s) {
    $s = trim((string) $s);
    if (preg_match('~(?:v=|youtu\.be/|embed/|shorts/|live/)([A-Za-z0-9_-]{11})~', $s, $m)) return $m[1];
    if (preg_match('~^[A-Za-z0-9_-]{11}$~', $s)) return $s;
    return '';
}


/* =====================================================================
   4.24.36 — CARATTERI SCELTI DAL PANNELLO (Impostazioni → Tutto il sito → Caratteri del sito)
   Ogni coppia: titoli (display), testi (body), scritte tecniche (mono). Tutti con licenza libera
   e ospitati sul sito (vedi fonts.php). Senza i caratteri installati si usano quelli di sistema.
   ===================================================================== */
function ir_font_presets() {
    $sys = "system-ui, -apple-system, 'Segoe UI', Roboto, Arial, sans-serif";
    $mono = "ui-monospace, 'SF Mono', 'Cascadia Mono', Menlo, Consolas, monospace";
    return [
        'inter'     => ['nome' => 'Inter Tight + JetBrains Mono (quella di prima)', 'desc' => 'Titoli sottili e puliti, testi tecnici a macchina da scrivere.',
                        'display' => "'Inter Tight', $sys", 'body' => "'JetBrains Mono', $mono", 'mono' => "'JetBrains Mono', $mono"],
        'syne'      => ['nome' => 'Syne + Inter', 'desc' => 'Titoli larghi e artistici, da locandina di un club. Testi molto leggibili.',
                        'display' => "'Syne', $sys", 'body' => "'Inter', $sys", 'mono' => "'Space Mono', $mono"],
        'unbounded' => ['nome' => 'Unbounded + Manrope', 'desc' => 'Titoli tondi e moderni, molto musicali. Testi morbidi.',
                        'display' => "'Unbounded', $sys", 'body' => "'Manrope', $sys", 'mono' => "'JetBrains Mono', $mono"],
        'space'     => ['nome' => 'Space Grotesk + Space Mono', 'desc' => 'Stile tecnico e retro-futuro, come l\'elettronica anni \'80.',
                        'display' => "'Space Grotesk', $sys", 'body' => "'Space Grotesk', $sys", 'mono' => "'Space Mono', $mono"],
        'bebas'     => ['nome' => 'Bebas Neue + Inter', 'desc' => 'Titoli alti e stretti, tutti maiuscoli, come i manifesti dei concerti.',
                        'display' => "'Bebas Neue', Impact, $sys", 'body' => "'Inter', $sys", 'mono' => "'JetBrains Mono', $mono"],
        // 4.26.43: coppie nuove (caratteri già ospitati sul sito)
        'fraunces'  => ['nome' => 'Fraunces + Inter', 'desc' => 'Titoli con le grazie morbide, da rivista musicale di classe.',
                        'display' => "'Fraunces', Georgia, serif", 'body' => "'Inter', $sys", 'mono' => "'IBM Plex Mono', $mono"],
        'marker'    => ['nome' => 'Pennarello + Manrope', 'desc' => 'Titoli scritti a pennarello come il ∞ del logo e le etichette delle cassette.',
                        'display' => "'Permanent Marker', 'Comic Sans MS', cursive", 'body' => "'Manrope', $sys", 'mono' => "'Space Mono', $mono"],
        'orbitron'  => ['nome' => 'Orbitron + Manrope', 'desc' => 'Titoli da astronave anni \'80, effetto sintetizzatore.',
                        'display' => "'Orbitron', $sys", 'body' => "'Manrope', $sys", 'mono' => "'Space Mono', $mono"],
        'anton'     => ['nome' => 'Anton + Inter', 'desc' => 'Titoli enormi e compatti da poster di un rave.',
                        'display' => "'Anton', Impact, $sys", 'body' => "'Inter', $sys", 'mono' => "'JetBrains Mono', $mono"],
        'monoton'   => ['nome' => 'Monoton + Manrope', 'desc' => 'Titoli a righe come le insegne al neon di una sala da ballo.',
                        'display' => "'Monoton', $sys", 'body' => "'Manrope', $sys", 'mono' => "'Space Mono', $mono"],
        // 4.26.46: coppie "con firma": titolo d'impatto + parola in corsivo (script) sopra i titoli, come i font da poster
        'galaxy'    => ['nome' => 'Grunge + firma in corsivo', 'desc' => 'Titoli grunge consumati e una firma sottile in corsivo che ci passa sopra (stile “Mad Galaxy”).',
                        'display' => "'Rubik Dirt', Impact, $sys", 'body' => "'Manrope', $sys", 'mono' => "'Space Mono', $mono", 'script' => "'Sacramento', cursive"],
        'pennello'  => ['nome' => 'Pennellata + corsivo a pennello', 'desc' => 'Titoli dipinti con il pennello e firma in corsivo spesso, da copertina di mixtape.',
                        'display' => "'Knewave', Impact, $sys", 'body' => "'Inter', $sys", 'mono' => "'JetBrains Mono', $mono", 'script' => "'Mr Dafoe', cursive"],
        'graffiti'  => ['nome' => 'Graffiti + corsivo retrò', 'desc' => 'Titoli a bomboletta come i muri dei quartieri hip hop, firma in corsivo anni ’50.',
                        'display' => "'Sedgwick Ave Display', $sys", 'body' => "'Space Grotesk', $sys", 'mono' => "'Space Mono', $mono", 'script' => "'Yellowtail', cursive"],
        'retro70'   => ['nome' => 'Anni ’70 da discoteca', 'desc' => 'Titoli grassi e tondi da copertina disco anni ’70, firma in corsivo.',
                        'display' => "'Shrikhand', $sys", 'body' => "'Manrope', $sys", 'mono' => "'Space Mono', $mono", 'script' => "'Kaushan Script', cursive"],
        'neonsign'  => ['nome' => 'Insegna al neon', 'desc' => 'Titoli fatti come tubi al neon e firma in corsivo luminoso.',
                        'display' => "'Tilt Neon', $sys", 'body' => "'Manrope', $sys", 'mono' => "'Space Mono', $mono", 'script' => "'Yellowtail', cursive"],
        'rockposter'=> ['nome' => 'Manifesto rock', 'desc' => 'Titoli squadrati da cartellone dei concerti e firma in corsivo.',
                        'display' => "'Bungee', Impact, $sys", 'body' => "'Inter', $sys", 'mono' => "'JetBrains Mono', $mono", 'script' => "'Kaushan Script', cursive"],
        'eleganza'  => ['nome' => 'Rivista di moda', 'desc' => 'Titoli con le grazie sottili, eleganti come una copertina patinata, firma in corsivo fine.',
                        'display' => "'Bodoni Moda', Didot, Georgia, serif", 'body' => "'Inter', $sys", 'mono' => "'IBM Plex Mono', $mono", 'script' => "'Sacramento', cursive"],
        'stencil'   => ['nome' => 'Stencil da flight case', 'desc' => 'Titoli a stampino come le casse degli strumenti in tour.',
                        'display' => "'Saira Stencil One', Impact, $sys", 'body' => "'Inter', $sys", 'mono' => "'JetBrains Mono', $mono"],
        'wet'       => ['nome' => 'Vernice che cola', 'desc' => 'Titoli che colano come vernice fresca, in tema con il logo che “si scioglie”.',
                        'display' => "'Rubik Wet Paint', Impact, $sys", 'body' => "'Manrope', $sys", 'mono' => "'Space Mono', $mono", 'script' => "'Mr Dafoe', cursive"],
        'cartoon'   => ['nome' => 'Fumetto', 'desc' => 'Titoli da fumetto, allegri come i cartoni del sabato mattina.',
                        'display' => "'Bangers', Impact, $sys", 'body' => "'Manrope', $sys", 'mono' => "'Space Mono', $mono"],
        'pixel'     => ['nome' => 'Sala giochi 8-bit', 'desc' => 'Titoli a quadretti come i videogiochi degli anni ’80.',
                        'display' => "'Press Start 2P', monospace", 'body' => "'Space Grotesk', $sys", 'mono' => "'VT323', $mono"],
    ];
}
function ir_font_pair() {
    $o = get_option('ir_font_pair', ir_stile() === 'club' ? 'unbounded' : 'inter'); // 4.25.0: con Club i titoli tondi (Unbounded) sono la scelta di partenza
    return isset(ir_font_presets()[$o]) ? $o : 'inter';
}
/** Foglio con le tre variabili dei caratteri (vale per la grafica Neon Noir). */
function ir_font_css() {
    $p = ir_font_presets()[ir_font_pair()];
    $big = in_array(ir_font_pair(), ['bebas', 'anton'], true) ? '.ir .ir-h1,.ir .ir-h2,.ir .ir-ttl,.ir .ir-cap-k,.ir .ir-ybig{text-transform:uppercase!important;letter-spacing:.01em!important;font-weight:400!important}.ir .ir-h1{line-height:.95!important}' : '';
    $mono = ir_stile() === 'club' ? $p['display'] : $p['mono']; // 4.25.1: con Club due soli caratteri (titoli e testi), niente monospazio
    if (ir_font_pair() === 'monoton') $big .= '.ir .ir-h1,.ir .ir-h2{font-weight:400!important;letter-spacing:.02em!important}';
    if (ir_font_pair() === 'marker') $big .= '.ir .ir-h1,.ir .ir-h2{font-weight:400!important;letter-spacing:0!important}';
    if (in_array(ir_font_pair(), ['galaxy', 'pennello', 'graffiti', 'retro70', 'neonsign', 'rockposter', 'stencil', 'wet', 'cartoon'], true)) $big .= '.ir .ir-h1,.ir .ir-h2{font-weight:400!important;letter-spacing:.01em!important}';
    if (in_array(ir_font_pair(), ['bungee', 'rockposter', 'stencil', 'cartoon', 'galaxy'], true)) $big .= '.ir .ir-h1,.ir .ir-h2{text-transform:uppercase!important}';
    if (ir_font_pair() === 'pixel') $big .= '.ir .ir-h1,.ir .ir-h2{font-weight:400!important;letter-spacing:0!important;line-height:1.35!important;font-size:clamp(18px,4.6vw,30px)!important}';
    if (!empty($p['script'])) { // 4.26.46: la "firma" in corsivo al posto della riga piccola sopra i titoli
        $K = 'html body #irRoot.ir-club.ir-club .ir-kicker';
        // 4.26.47: niente trattini ai lati e spazio giusto tra la firma e il titolo (prima si sovrapponevano)
        $big .= $K . '{font-family:' . $p['script'] . '!important;font-size:clamp(26px,7vw,38px)!important;font-weight:400!important;letter-spacing:0!important;text-transform:none!important;line-height:1.3!important;transform:rotate(-3deg);margin:0 auto 6px!important;padding:0 0 .08em!important;position:relative;z-index:2;color:var(--pm-gold)!important;text-shadow:0 2px 14px rgba(0,0,0,.7),0 0 22px color-mix(in srgb,var(--pm-gold) 35%,transparent)}'
              . $K . '::before,' . $K . '::after{display:none!important;content:none!important}';
    }
    return 'html:root{--cam-display:' . $p['display'] . ';--cam-sans:' . $p['body'] . ';--cam-body:' . $p['body'] . ';--cam-mono:' . $mono . '}' . $big;
}

/* =====================================================================
   4.26.42 — TEMA RAPIDO: un solo pulsante nel pannello cambia colori + caratteri insieme
   (Impostazioni → Tutto il sito → Tema rapido). Vale per la grafica Club (premium).
   a = colore principale, a2 = chiaro, ad = scuro, g1 = punto più chiaro della sfumatura,
   on = colore delle scritte sopra i pulsanti, font = coppia di caratteri, sez = finestre della Home colorate (true) o tono su tono (false)
   ===================================================================== */
function ir_temi() {
    return [
        // 4.26.46: dieci temi nuovi, in cima. bg = nero colorato dello sfondo (facoltativo)
        'galaxy'  => ['nuovo' => 1, 'nome' => 'Mad Galaxy', 'desc' => 'Nero carbone, titoli grunge bianco gesso e firma in corsivo rosso lampone che sfuma nel viola.', 'a' => '#e0245e', 'a2' => '#f4f1ea', 'ad' => '#5b2a86', 'g1' => '#ff7aa8', 'on' => '#ffffff', 'bg' => '#0a0709', 'font' => 'galaxy', 'sez' => false, 'fx' => 'pellicola'],
        'sunset'  => ['nuovo' => 1, 'nome' => 'Tramonto VHS', 'desc' => 'Sfumatura corallo, pesca e viola come le copertine delle videocassette. Insegne al neon e righe VHS.', 'a' => '#ff5f6d', 'a2' => '#ffc371', 'ad' => '#7b2ff7', 'g1' => '#ffd19a', 'on' => '#1a0610', 'bg' => '#0b0612', 'font' => 'neonsign', 'sez' => true, 'fx' => 'vhs'],
        'jukebox' => ['nuovo' => 1, 'nome' => 'Juke-box', 'desc' => 'Ambra, rosso e verde acqua delle luci di un juke-box anni ’50, titoli da manifesto rock.', 'a' => '#ffb000', 'a2' => '#2ec4b6', 'ad' => '#c1121f', 'g1' => '#ffe08a', 'on' => '#1a1000', 'bg' => '#0b0806', 'font' => 'rockposter', 'sez' => true, 'fx' => 'faretto'],
        'polaroid'=> ['nuovo' => 1, 'nome' => 'Polaroid', 'desc' => 'Crema, rosso e blu petrolio come una foto istantanea anni ’70, titoli da discoteca e grana da pellicola.', 'a' => '#e63946', 'a2' => '#f1e9d2', 'ad' => '#1d6f8a', 'g1' => '#f6c453', 'on' => '#ffffff', 'bg' => '#0d0b09', 'font' => 'retro70', 'sez' => true, 'fx' => 'pellicola'],
        'walkman' => ['nuovo' => 1, 'nome' => 'Walkman', 'desc' => 'Arancio dei tasti, blu metallizzato e argento del primo walkman; titoli a stampino e riflesso sul metallo.', 'a' => '#f28c28', 'a2' => '#c7d0d8', 'ad' => '#2f5d8a', 'g1' => '#ffd08a', 'on' => '#160b02', 'bg' => '#08090c', 'font' => 'stencil', 'sez' => false, 'fx' => 'riflesso'],
        'tokyo'   => ['nuovo' => 1, 'nome' => 'Neon Tokyo', 'desc' => 'Azzurro elettrico e fucsia come le insegne di Tokyo di notte, con luci che si muovono sullo sfondo.', 'a' => '#00e5ff', 'a2' => '#ff2bd6', 'ad' => '#3a0ca3', 'g1' => '#b5fbff', 'on' => '#001418', 'bg' => '#05060d', 'font' => 'neonsign', 'sez' => true, 'fx' => 'aurora'],
        'platino' => ['nuovo' => 1, 'nome' => 'Disco di platino', 'desc' => 'Platino e oro rosa, titoli eleganti da rivista: il più raffinato.', 'a' => '#d9d6cf', 'a2' => '#e8b4a0', 'ad' => '#6b6660', 'g1' => '#ffffff', 'on' => '#111111', 'bg' => '#0a0a0b', 'font' => 'eleganza', 'sez' => false, 'fx' => 'riflesso'],
        'graffiti'=> ['nuovo' => 1, 'nome' => 'Graffiti sul muro', 'desc' => 'Arancio, giallo e blu da bomboletta su muro scuro, titoli graffiti e firma in corsivo.', 'a' => '#ff4f00', 'a2' => '#ffe600', 'ad' => '#0050ff', 'g1' => '#ffd27a', 'on' => '#0d0700', 'bg' => '#0c0c0c', 'font' => 'graffiti', 'sez' => true, 'fx' => 'pellicola'],
        'cola'    => ['nuovo' => 1, 'nome' => 'Vernice che cola', 'desc' => 'Rosso vernice fresca con titoli che colano, come il nome in alto che “si scioglie”.', 'a' => '#e8173a', 'a2' => '#ffd6dd', 'ad' => '#6a0012', 'g1' => '#ff8a9c', 'on' => '#ffffff', 'bg' => '#0a0506', 'font' => 'wet', 'sez' => false, 'fx' => 'faretto'],
        'sabato'  => ['nuovo' => 1, 'nome' => 'Cartoni del sabato', 'desc' => 'Giallo, verde acqua e rosa come le sigle dei cartoni, titoli da fumetto. Allegro e colorato.', 'a' => '#ffd23f', 'a2' => '#3bceac', 'ad' => '#ee4266', 'g1' => '#fff3b0', 'on' => '#1a1400', 'bg' => '#0b0a08', 'font' => 'cartoon', 'sez' => true, 'fx' => 'no'],
        // 4.26.50: Natale = lo stesso stile di adesso (caratteri invariati: 'font' vuoto) con colori natalizi e la neve
        'natale'  => ['nuovo' => 1, 'nome' => '🎄 Natale', 'desc' => 'Il tuo stile di sempre in versione natalizia: rosso, oro e verde abete, con la neve che scende piano. Dopo le feste premi “Torna all’originale”.', 'a' => '#ff4d5e', 'a2' => '#f1d38a', 'ad' => '#c8142f', 'g1' => '#ffb0b0', 'on' => '#ffffff', 'bg' => '#06110b', 'font' => '', 'sez' => false, 'fx' => 'neve'],
        'arcade8' => ['nuovo' => 1, 'nome' => 'Game Over 8-bit', 'desc' => 'Verde fosforo e magenta su nero, titoli a quadretti da videogioco anni ’80 e righe VHS.', 'a' => '#39ff14', 'a2' => '#ff3ea5', 'ad' => '#0b6e4f', 'g1' => '#c9ffbf', 'on' => '#021200', 'bg' => '#040705', 'font' => 'pixel', 'sez' => true, 'fx' => 'vhs'],
        'rame'    => ['nome' => 'Rame vintage', 'desc' => 'Nero, bianco e rame come il logo. Finestre della Home con colori diversi.', 'a' => '#c27a45', 'a2' => '#e9b48a', 'ad' => '#8c4f26', 'g1' => '#f3c9a2', 'on' => '#17130a', 'font' => 'unbounded', 'sez' => true],
        'rames'   => ['nome' => 'Rame sobrio', 'desc' => 'Come Rame vintage ma tutte le finestre dello stesso colore: più elegante e ordinato.', 'a' => '#c27a45', 'a2' => '#e9b48a', 'ad' => '#8c4f26', 'g1' => '#f3c9a2', 'on' => '#17130a', 'font' => 'inter', 'sez' => false],
        'oro'     => ['nome' => 'Nero e oro', 'desc' => 'Oro caldo da disco d\'oro, titoli larghi da locandina.', 'a' => '#d4a64a', 'a2' => '#f0d38a', 'ad' => '#8f6a1f', 'g1' => '#fbe6a8', 'on' => '#17130a', 'font' => 'syne', 'sez' => false],
        'neon80'  => ['nome' => 'Neon anni \'80', 'desc' => 'Rosa shocking e azzurro, come le insegne e le sale giochi degli anni \'80.', 'a' => '#ff3d9a', 'a2' => '#5fe6ff', 'ad' => '#a3135c', 'g1' => '#ff9ccb', 'on' => '#1a0610', 'font' => 'space', 'sez' => true],
        'cromo'   => ['nome' => 'Cromo e ghiaccio', 'desc' => 'Argento freddo e bianco, molto pulito e moderno.', 'a' => '#a9b8c8', 'a2' => '#e6eef6', 'ad' => '#5d6b7a', 'g1' => '#ffffff', 'on' => '#0c1117', 'font' => 'inter', 'sez' => false],
        'vinile'  => ['nome' => 'Vinile rosso', 'desc' => 'Rosso etichetta di vinile e titoli alti da manifesto rock.', 'a' => '#e2453c', 'a2' => '#ff9a8c', 'ad' => '#8e1d17', 'g1' => '#ffc2b8', 'on' => '#ffffff', 'font' => 'bebas', 'sez' => false],
        'menta'   => ['nome' => 'Menta anni \'60', 'desc' => 'Verde acqua da juke-box, fresco e allegro.', 'a' => '#3fc9a8', 'a2' => '#a6f0dc', 'ad' => '#1d7a64', 'g1' => '#d6fff2', 'on' => '#05201a', 'font' => 'syne', 'sez' => true],
        'viola'   => ['nome' => 'Viola synthwave', 'desc' => 'Viola e lilla come le copertine synthwave, titoli tondi.', 'a' => '#a46bff', 'a2' => '#d9c2ff', 'ad' => '#5b2fb0', 'g1' => '#efe3ff', 'on' => '#ffffff', 'font' => 'unbounded', 'sez' => false, 'fx' => 'aurora'],
        // 4.26.43: sei mix nuovi + temi "firma" con effetto speciale
        'moka'    => ['nome' => 'Moka e crema', 'desc' => 'Marrone caffè e crema come le copertine in cartone dei vinili anni \'70. Titoli con le grazie.', 'a' => '#b07a52', 'a2' => '#f1e4cf', 'ad' => '#5e3a22', 'g1' => '#fbefdc', 'on' => '#1d120a', 'font' => 'fraunces', 'sez' => false, 'fx' => 'pellicola'],
        'ciliegia'=> ['nome' => 'Rosso ciliegia e cromo', 'desc' => 'Rosso scuro e argento come i juke-box e le autoradio anni \'50–\'60. Riflesso che passa sui pulsanti.', 'a' => '#c8323b', 'a2' => '#cfd6dd', 'ad' => '#6e1218', 'g1' => '#ff9aa0', 'on' => '#ffffff', 'font' => 'bebas', 'sez' => false, 'fx' => 'riflesso'],
        'studio'  => ['nome' => 'Studio di registrazione', 'desc' => 'Verde bottiglia e ottone, come un vecchio studio o un locale jazz. Un faretto illumina la cassetta.', 'a' => '#c9a24a', 'a2' => '#e8d39a', 'ad' => '#1f5a45', 'g1' => '#fff0c2', 'on' => '#10170f', 'font' => 'fraunces', 'sez' => false, 'fx' => 'faretto'],
        'miami'   => ['nome' => 'Tramonto Miami', 'desc' => 'Arancio e magenta in sfumatura, l\'anima Dance e House anni \'80–\'90. Luci che si muovono piano sullo sfondo.', 'a' => '#ff6a4d', 'a2' => '#ffb36b', 'ad' => '#c2185b', 'g1' => '#ffd59e', 'on' => '#24060f', 'font' => 'monoton', 'sez' => true, 'fx' => 'aurora'],
        'notte'   => ['nome' => 'Blu notte e ambra', 'desc' => 'Blu profondo con la luce ambra delle manopole di un amplificatore. Perfetto per la sera.', 'a' => '#f2a93b', 'a2' => '#ffd58a', 'ad' => '#1c3f7a', 'g1' => '#fff0c8', 'on' => '#0d1526', 'font' => 'space', 'sez' => false, 'fx' => 'faretto'],
        'rave'    => ['nome' => 'Rave \'95', 'desc' => 'Verde lime acido su grafite, titoli giganti. Righe da videocassetta VHS.', 'a' => '#c6f04a', 'a2' => '#eaffb0', 'ad' => '#5f7a12', 'g1' => '#f6ffd6', 'on' => '#111a00', 'font' => 'anton', 'sez' => false, 'fx' => 'vhs'],
        'mixtape' => ['nome' => 'Mixtape a pennarello', 'desc' => 'Il più "nostro": rame, titoli scritti a pennarello come il ∞ del logo e grana da pellicola.', 'a' => '#c27a45', 'a2' => '#f2ece2', 'ad' => '#8c4f26', 'g1' => '#f3c9a2', 'on' => '#17130a', 'font' => 'marker', 'sez' => true, 'fx' => 'pellicola'],
        'arcade'  => ['nome' => 'Sala giochi \'84', 'desc' => 'Azzurro e fucsia elettrici, titoli da astronave e righe VHS. Il più sbalorditivo.', 'a' => '#22d3ee', 'a2' => '#f472d0', 'ad' => '#0e5f8a', 'g1' => '#c9f6ff', 'on' => '#03141c', 'font' => 'orbitron', 'sez' => true, 'fx' => 'vhs'],
    ];
}
/** 4.26.43: effetti speciali (si sceglie "quello del tema" oppure uno a piacere). Tutti leggeri: fermi mentre si scorre. */
function ir_effetti() {
    return ['tema' => ['Quello del tema', 'Ogni tema ha già il suo effetto consigliato.'], 'no' => ['Nessuno', 'Pulito, il più veloce.'],
        'pellicola' => ['Grana da pellicola', 'Una grana leggera su tutto lo schermo, come una foto stampata o un film anni \'70.'],
        'vhs' => ['Videocassetta VHS', 'Righe sottili e titoli con il bordo rosso e azzurro, come una VHS.'],
        'riflesso' => ['Riflesso sul metallo', 'Ogni tanto una luce passa sopra i pulsanti, come sul cromo.'],
        'faretto' => ['Faretto sul palco', 'Un cono di luce del colore del tema dietro la cassetta centrale e i titoli che brillano.'],
        'aurora' => ['Luci in movimento', 'Due macchie di luce colorata si muovono piano sullo sfondo.'],
        'neve' => ['Neve che scende', 'Fiocchi di neve leggeri su tutto lo schermo (perfetto a Natale).']];
}
function ir_effetto() { $e = get_option('ir_effetto', 'tema'); if (!isset(ir_effetti()[$e])) $e = 'tema'; if ($e === 'tema') $e = ir_temi()[ir_tema()]['fx'] ?? 'no'; return $e; }
function ir_tema() { $t = get_option('ir_tema', 'rame'); return isset(ir_temi()[$t]) ? $t : 'rame'; }
/** Foglio del tema: si stampa dopo ir-premium.css, così vince. */
function ir_tema_css() {
    $t = ir_temi()[ir_tema()];
    $v = '--pm-gold:' . $t['a'] . '!important;--pm-gold2:' . $t['a2'] . '!important;--pm-gold-d:' . $t['ad'] . '!important;--pm-on:' . $t['on'] . '!important;--pm-hi:' . $t['g1'] . '!important;'
       . '--pm-grad:linear-gradient(180deg,' . $t['g1'] . ' 0%,' . $t['a'] . ' 55%,' . $t['ad'] . ' 100%)!important;--ir-accent:' . $t['a'] . '!important;--ir-pink:' . $t['a'] . '!important;--cl-gold:' . $t['a'] . '!important;--cl-gold-t:' . $t['a2'] . '!important';
    if (!empty($t['bg'])) $v .= ';--pm-bg:' . $t['bg'] . '!important;--pm-bg2:color-mix(in srgb,' . $t['bg'] . ',#fff 4%)!important;--pm-card:color-mix(in srgb,' . $t['bg'] . ',#fff 7%)!important;--pm-card2:color-mix(in srgb,' . $t['bg'] . ',#fff 10%)!important';
    $o = 'html:root:root:root:root{' . $v . '}';
    if (empty($t['sez'])) $o .= 'html body #irRoot.ir-club .ir-section,html body #irRoot.ir-club [id]{--sec:' . $t['a'] . '!important}';
    $R = 'html body #irRoot.ir-club ';
    switch (ir_effetto()) {
        case 'pellicola':
            $o .= '.ir-fx-t{background:url(' . IR_URL . 'assets/img/cas-grain.png) 0 0/160px repeat,radial-gradient(120% 90% at 50% 45%,transparent 55%,rgba(20,10,0,.45));opacity:.16}'; break;
        case 'vhs':
            $o .= '.ir-fx-t{background:repeating-linear-gradient(180deg,rgba(255,255,255,.05) 0 1px,transparent 1px 3px);opacity:.9}'
                . $R . '.ir-h1,' . $R . '.ir-h2{text-shadow:-2px 0 rgba(255,40,110,.55),2px 0 rgba(40,220,255,.5)!important}'; break;
        case 'riflesso':
            $o .= $R . '.ir-btn,' . $R . '.ir-oggi-art .ir-art-read{background:linear-gradient(110deg,transparent 35%,rgba(255,255,255,.55) 50%,transparent 65%) -150% 0/60% 100% no-repeat,var(--pm-grad)!important;animation:irSheen 4.5s ease-in-out infinite}'
                . '@keyframes irSheen{0%,55%{background-position:-150% 0,0 0}100%{background-position:250% 0,0 0}}'
                . '@media (prefers-reduced-motion:reduce){' . $R . '.ir-btn{animation:none}}'; break;
        case 'faretto':
            $o .= $R . '.ir-tapes.ir-tapes-rail{background:radial-gradient(38% 60% at 50% 52%,color-mix(in srgb,' . $t['a'] . ' 30%,transparent),transparent 72%)!important}'
                . $R . '.ir-h2{text-shadow:0 0 26px color-mix(in srgb,' . $t['a'] . ' 45%,transparent)!important}'
                . '.ir-fx-b{background:radial-gradient(60% 40% at 50% -5%,color-mix(in srgb,' . $t['a'] . ' 22%,transparent),transparent 70%)}'; break;
        case 'neve': // 4.26.50: due strati di fiocchi che scendono (solo transform: leggero)
            $fl = function ($n, $sz) { $g = []; for ($i = 0; $i < $n; $i++) { $x = ($i * 37 + 11) % 100; $y = ($i * 53 + 7) % 100; $r = $sz + ($i % 3) * .6; $g[] = 'radial-gradient(' . $r . 'px ' . $r . 'px at ' . $x . '% ' . $y . '%,rgba(255,255,255,.9),rgba(255,255,255,0))'; } return implode(',', $g); };
            $o .= '.ir-fx-t{overflow:hidden}.ir-fx-t::before,.ir-fx-t::after{content:"";position:absolute;left:0;right:0;top:-420px;height:calc(100% + 420px);background-image:' . $fl(14, 1.6) . ';background-size:360px 420px;animation:irSnow 16s linear infinite;opacity:.75;will-change:transform}'
                . '.ir-fx-t::after{background-image:' . $fl(10, 2.4) . ';background-size:520px 420px;animation-duration:24s;opacity:.55}'
                . '@keyframes irSnow{from{transform:translate3d(0,0,0)}to{transform:translate3d(-40px,420px,0)}}'
                . 'html.ir-scrolling .ir-fx-t::before,html.ir-scrolling .ir-fx-t::after{animation-play-state:paused}'
                . '@media (prefers-reduced-motion:reduce){.ir-fx-t::before,.ir-fx-t::after{animation:none}}'; break;
        case 'aurora':
            $o .= '.ir-fx-b{inset:-30%!important;background:radial-gradient(28% 24% at 30% 35%,color-mix(in srgb,' . $t['a'] . ' 28%,transparent),transparent 70%),radial-gradient(30% 26% at 72% 62%,color-mix(in srgb,' . $t['ad'] . ' 34%,transparent),transparent 70%),radial-gradient(22% 20% at 55% 20%,color-mix(in srgb,' . $t['a2'] . ' 16%,transparent),transparent 70%);animation:irAurora 26s ease-in-out infinite alternate;will-change:transform}'
                . '@keyframes irAurora{from{transform:translate3d(-6%,-4%,0) rotate(0)}to{transform:translate3d(6%,5%,0) rotate(25deg)}}'
                . '@media (prefers-reduced-motion:reduce){.ir-fx-b{animation:none}}'; break;
    }
    return $o;
}

/* 4.26.13 — foto per il telefono e "punto da tenere" quando la foto viene tagliata */
function ir_bgpos_list() { return ['' => 'Centro', 'left' => 'Sinistra', 'right' => 'Destra', 'top' => 'In alto', 'bottom' => 'In basso', 'left top' => 'In alto a sinistra', 'right top' => 'In alto a destra', 'left bottom' => 'In basso a sinistra', 'right bottom' => 'In basso a destra']; }
function ir_bgpos_clean($v) { $v = (string) $v; return array_key_exists($v, ir_bgpos_list()) ? $v : ''; }
function ir_bgpos_css($v) { $m = ['left' => '0% 50%', 'right' => '100% 50%', 'top' => '50% 0%', 'bottom' => '50% 100%', 'left top' => '0% 0%', 'right top' => '100% 0%', 'left bottom' => '0% 100%', 'right bottom' => '100% 100%']; return $m[$v] ?? '50% 50%'; }

/** 4.26.14: i due colori della velatura (centro un po' più chiaro, bordi più scuri) da colore e intensità del pannello. */
function ir_velo_vars() {
    $s = ir_settings(); $c = ltrim((string) $s['velo_c'], '#'); $k = (int) $s['velo_k'] / 100;
    $r = hexdec(substr($c, 0, 2)); $g = hexdec(substr($c, 2, 2)); $b = hexdec(substr($c, 4, 2));
    $a = round($k * 0.85, 3); $z = round(min(0.97, $k * 1.18), 3);
    return '--velo-a:rgba(' . $r . ',' . $g . ',' . $b . ',' . $a . ');--velo-b:rgba(' . $r . ',' . $g . ',' . $b . ',' . $z . ')';
}
