<?php
/* =====================================================================
   4.26.196 — GIOCO "FUGA DAGLI ANNI '80"  →  pagina Giochi con ?gioco=fuga
   Una cameretta del 14 dicembre 1985 (un sabato): si toccano gli oggetti, si risolvono gli enigmi e si apre la porta.
   Qui: la scheda nella pagina Giochi, la pagina del gioco e i dati (testi, canzoni degli anni '80 del sito, parole del Dizionario).
   Il gioco vero (disegni, enigmi, musica originale) sta in assets/ir-fuga.js, che ir.js carica solo in questa pagina.
   Testi modificabili: Impostazioni → Giochi → "Testi di Fuga dagli anni '80", oppure "✏ Testi" dal sito.
   ===================================================================== */
if (!defined('ABSPATH')) exit;

/** Tutti i testi del gioco (gruppo a parte in ir_text_defs). {parentesi} = pezzi che cambiano a ogni partita: vanno lasciati. */
function ir_fuga_text_defs() {
    return [
        'fg_name' => ['Nome del gioco', 'Fuga dagli *anni ’80*'],
        'fg_card' => ['Pagina Giochi: presentazione', 'È il 1985 e qualcuno ti ha chiuso in cameretta. Walkman, telefono a disco, Commodore 64: gli oggetti sono quelli veri di allora, e nascondono il codice della porta.'],
        'fg_date' => ['Inizio: data sopra il titolo', 'Sabato 14 dicembre 1985, ore 20:00'],
        'fg_intro' => ['Inizio: la storia', 'Alle nove comincia la festa nel garage di Luca. Tua sorella, però, ha messo un lucchetto a combinazione alla porta della tua cameretta ed è uscita ridendo. Le quattro cifre sono sparse tra le tue cose.'],
        'fg_how' => ['Inizio: come si gioca', 'Scorri la stanza con il dito e tocca gli oggetti. Sotto la stanza trovi sempre cosa fare adesso. Se ti blocchi, premi Aiuto: costa due minuti.'],
        'fg_nick' => ['Inizio: etichetta del nome', 'Il tuo nome, per la classifica'],
        'fg_nick_ph' => ['Inizio: esempio dentro il campo del nome', 'Soprannome, non nome e cognome'],
        'fg_nick_need' => ['Inizio: se il nome manca', 'Scrivi un nome per giocare (da 2 a 16 lettere).'],
        'fg_top' => ['Classifica: titolo', 'I migliori *dieci*'],
        'fg_top_none' => ['Classifica: ancora vuota', 'Nessuno è ancora uscito. Il primo posto è libero.'],
        'fg_top_i' => ['Classifica: come si fanno i punti', 'Si parte da 10.000 punti. Ogni secondo ne toglie 4, ogni aiuto 480. Ogni ricordo trovato ne aggiunge 150.'],
        'fg_pts' => ['Classifica: parola punti', 'punti'],
        'fg_pos' => ['Fine: posizione in classifica ({posto})', 'Sei al posto {posto} della classifica.'],
        'fg_pos_no' => ['Fine: fuori dai primi dieci', 'Stavolta sei fuori dai primi dieci. Il tuo miglior punteggio resta salvato.'],
        'fg_offline' => ['Fine: se la classifica non risponde', 'Non riesco a salvare il punteggio adesso. Il tempo resta sul tuo telefono.'],
        'fg_g_note' => ['Cosa fare adesso: 1', 'Leggi il biglietto sulla porta'],
        'fg_g_tape' => ['Cosa fare adesso: 2', 'Rimetti a posto la cassetta sul pavimento. Ti serve una biro'],
        'fg_g_walk' => ['Cosa fare adesso: 3', 'Ascolta la cassetta nel walkman. Servono le pile'],
        'fg_g_c64' => ['Cosa fare adesso: 4', 'Accendi il Commodore 64 e fai partire il programma'],
        'fg_g_year' => ['Cosa fare adesso: 5', 'Il Commodore vuole l’anno del film sul poster'],
        'fg_g_phone' => ['Cosa fare adesso: 6', 'Chiama Luca. Il telefono però ha il lucchetto'],
        'fg_g_tv' => ['Cosa fare adesso: 7', 'Accendi la tele e cerca la pagina del Televideo'],
        'fg_g_star' => ['Cosa fare adesso: 8', 'Trova l’ordine dei colori: le stelle si vedono al buio'],
        'fg_g_door' => ['Cosa fare adesso: 9', 'Hai tutto. Apri il lucchetto della porta'],
        'fg_start' => ['Pulsante per iniziare', 'Entra nella cameretta'],
        'fg_resume' => ['Pulsante per continuare la partita lasciata a metà', 'Continua la partita'],
        'fg_new' => ['Pulsante per una partita nuova', 'Ricomincia da capo'],
        'fg_help' => ['Pulsante dell’aiuto', 'Aiuto'],
        'fg_mem' => ['Contatore dei ricordi', 'Ricordi'],
        'fg_dz' => ['Etichetta sopra le spiegazioni degli oggetti', 'Dall’Enciclopop'],
        'fg_best' => ['Inizio: il tuo record ({tempo})', 'Il tuo tempo migliore: {tempo}'],
        'fg_note' => ['Biglietto sulla porta ({canzone})', 'Le cifre sono quattro: una rossa, una gialla, una verde e una blu. L’ordine te lo dicono le stelle, ma solo al buio. Per cominciare ascolta la mia cassetta: ti ho lasciato un messaggio all’inizio di «{canzone}». Ciao ciao!'],
        'fg_tape_bad' => ['Cassetta: nastro fuori', 'Il nastro è uscito tutto. Così il walkman se lo mangia.'],
        'fg_tape_pen' => ['Cassetta: con la penna', 'Infila la biro nella bobina e girala in tondo con il dito.'],
        'fg_tape_ok' => ['Cassetta: riavvolta', 'Nastro a posto. Come nuova.'],
        'fg_wk_empty' => ['Walkman senza pile', 'Il vano delle pile è vuoto.'],
        'fg_wk_notape' => ['Walkman senza cassetta', 'Le pile ci sono. Manca una cassetta da ascoltare.'],
        'fg_wk_use' => ['Walkman: istruzioni', 'Porta il contatore al numero della canzone giusta, poi premi Play.'],
        'fg_wk_msg' => ['Walkman: il messaggio', 'Ehi, sono io! La cifra rossa è facile: conta i bip.'],
        'fg_wk_q' => ['Walkman: domanda', 'Quanti bip hai contato?'],
        'fg_wk_no' => ['Walkman: numero sbagliato', 'Non torna. Riascolta il messaggio.'],
        'fg_c64_i' => ['Commodore 64: istruzioni', 'Nel drive c’è un dischetto di Luca. Prima si carica (LOAD), poi si fa partire (RUN).'],
        'fg_c64_no' => ['Commodore 64: anno sbagliato', 'ANNO SBAGLIATO. GUARDA BENE IL POSTER.'],
        'fg_poster' => ['Poster: scritta sotto', 'In basso, come sui manifesti del cinema, l’anno è in numeri romani.'],
        'fg_roman' => ['Quaderno di scuola: promemoria', 'Compito di storia: i numeri romani'],
        'fg_ph_lock' => ['Telefono con il lucchetto', 'Tuo padre ha messo il lucchetto al disco, dopo l’ultima bolletta. Serve la chiave.'],
        'fg_ph_use' => ['Telefono: istruzioni', 'Metti il dito nel numero, trascina fino al fermo e lascia. Oppure tocca il numero.'],
        'fg_ph_none' => ['Telefono: non sai chi chiamare', 'Il telefono è libero. Ma chi puoi chiamare?'],
        'fg_ph_bad' => ['Telefono: numero sbagliato', '«Pronto? No, qui è la famiglia Esposito. Hai sbagliato numero.»'],
        'fg_ph_ok' => ['Telefono: risponde Luca ({verde}, {pagina})', '«Pronto? Sono Luca, qui stiamo già montando lo stereo! Segna: la cifra verde è {verde}. Per quella blu accendi la tele e metti il Televideo, pagina {pagina}. Muoviti!»'],
        'fg_tv_i' => ['Televisore: istruzioni', 'Scrivi sul telecomando il numero di una pagina del Televideo.'],
        'fg_tv_no' => ['Televideo: pagina che non c’è', 'PAGINA NON TRASMESSA'],
        'fg_star' => ['Quando si accendono le stelle', 'Le stelle sul muro si accendono: ecco l’ordine dei colori.'],
        'fg_lock_i' => ['Lucchetto della porta: istruzioni', 'Metti le quattro cifre nell’ordine giusto e tira la maniglia.'],
        'fg_lock_no' => ['Lucchetto: codice sbagliato', 'Non si apre. Controlla le cifre e l’ordine dei colori.'],
        'fg_win' => ['Fine: titolo', 'La porta è *aperta*'],
        'fg_win_i' => ['Fine: testo', 'Scendi le scale due a due. In garage hanno abbassato le luci e qualcuno ha appena messo su il disco giusto.'],
        'fg_late' => ['Fine: testo se arrivi dopo le 21', 'La festa è già cominciata, ma i lenti non li hanno ancora messi. Fai in tempo.'],
        'fg_song' => ['Fine: sopra la canzone', 'La prima canzone della festa'],
        'fg_listen' => ['Fine: pulsante per ascoltare', 'Ascolta la canzone'],
        'fg_share' => ['Fine: pulsante per condividere', 'Sfida un amico'],
        'fg_share_m' => ['Fine: messaggio da condividere ({tempo})', 'Ho aperto la porta della cameretta del 1985 in {tempo}. Tu quanto ci metti?'],
        'fg_again' => ['Fine: pulsante per rigiocare', 'Gioca ancora'],
        'fg_again_i' => ['Fine: spiegazione', 'A ogni partita cambiano le cifre, il poster, i nascondigli, il numero di telefono e la canzone.'],
        'fg_r1' => ['Giudizio: meno di 8 minuti', 'Hai vissuto lì dentro, dillo.'],
        'fg_r2' => ['Giudizio: meno di 15 minuti', 'In anticipo sulla festa, con calma.'],
        'fg_r3' => ['Giudizio: meno di 30 minuti', 'Giusto il tempo di pettinarsi.'],
        'fg_r4' => ['Giudizio: 30 minuti o più', 'Ti sei messo a riguardare i ricordi, si capisce.'],
        'fg_w_note' => ['Finestra: biglietto', 'Il biglietto'],
        'fg_w_cork' => ['Finestra: bacheca', 'La bacheca'],
        'fg_w_tape' => ['Finestra: cassetta', 'La cassetta di tua sorella'],
        'fg_w_walk' => ['Finestra: walkman', 'Il walkman'],
        'fg_w_c64' => ['Finestra: computer', 'Commodore 64'],
        'fg_w_tel' => ['Finestra: telefono', 'Il telefono'],
        'fg_w_tv' => ['Finestra: televisore', 'Il televisore'],
        'fg_w_lock' => ['Finestra: lucchetto', 'Il lucchetto'],
        'fg_w_gi' => ['Finestra: giubbotto', 'Le tasche del giubbotto'],
        'fg_w_d0' => ['Finestra: primo cassetto', 'Primo cassetto'],
        'fg_w_d1' => ['Finestra: secondo cassetto', 'Secondo cassetto'],
        'fg_w_d2' => ['Finestra: terzo cassetto', 'Terzo cassetto'],
        'fg_roman_i' => ['Quaderno di scuola: la regola', 'Lettera piccola prima di una grande: si toglie. IV = 4, CM = 900.'],
        'fg_pen_no' => ['Portapenne: già presa', 'Le altre biro sono scariche.'],
        'fg_pen' => ['Portapenne: presa', 'Hai preso una biro.'],
        'fg_wk_bat' => ['Walkman: pile messe', 'Pile inserite.'],
        'fg_key' => ['Cassetto: chiavetta', 'Una chiavetta'],
        'fg_bat' => ['Cassetto: pile', 'Due pile stilo'],
        'fg_take' => ['Cassetto: prendi', 'Prendi'],
        'fg_taken' => ['Cassetto: preso', 'Preso'],
        'fg_found' => ['Cassetto: ricordo già trovato', 'Trovato'],
        'fg_onemem' => ['Cassetto: ricordo da guardare', 'Ricordo'],
        'fg_turn' => ['Cassetta: pulsante', 'Fai mezzo giro'],
        'fg_side' => ['Walkman: lato della cassetta', 'Lato A'],
        'fg_re' => ['Walkman: pulsante riascolta', 'Riascolta'],
        'fg_wk_fr' => ['Walkman: nastro vuoto', 'Fruscio di nastro vuoto…'],
        'fg_wk_song' => ['Walkman: canzone che si sente ({canzone})', 'Senti «{canzone}».'],
        'fg_wk_late' => ['Walkman: passato oltre il messaggio', 'Il messaggio era proprio all’inizio: torna un po’ indietro.'],
        'fg_wk_other' => ['Walkman: canzone sbagliata ({numero})', 'Non è questa: porta il contatore a {numero}.'],
        'fg_c_r' => ['Etichetta: cifra rossa', 'Cifra rossa'],
        'fg_c_g' => ['Etichetta: cifra gialla', 'Cifra gialla'],
        'fg_c_v' => ['Etichetta: cifra verde', 'Cifra verde'],
        'fg_c_b' => ['Etichetta: cifra blu', 'Cifra blu'],
        'fg_c64_q' => ['Commodore 64: domanda', 'IN CHE ANNO È USCITO IL FILM DEL POSTER?'],
        'fg_c64_ok' => ['Commodore 64: risposta giusta ({anno}, {gialla}, {numero})', 'GIUSTO, ANNO {anno}! LA CIFRA GIALLA È {gialla}. CHIAMAMI A CASA: {numero}. LUCA'],
        'fg_nopad' => ['Telefono: con il lucchetto appena aperto', 'Il lucchetto si apre.'],
        'fg_tx_t' => ['Televideo: sottotitolo', 'Le notizie da leggere'],
        'fg_tx_1' => ['Televideo: voce 101', 'Ultim’ora'],
        'fg_tx_2' => ['Televideo: voce 201', 'Sport'],
        'fg_tx_3' => ['Televideo: voce 501', 'Programmi TV'],
        'fg_tx_4' => ['Televideo: voce 701', 'Meteo'],
        'fg_tx_i' => ['Televideo: invito', 'Scrivi la pagina'],
        'fg_tx_m' => ['Televideo: titolo della pagina giusta', 'MESSAGGI'],
        'fg_tx_a' => ['Televideo: a chi è il messaggio', 'Per chi è chiuso in camera:'],
        'fg_tx_b' => ['Televideo: prima della cifra', 'la cifra BLU è'],
        'fg_tx_c' => ['Televideo: sotto la cifra', 'La festa comincia alle 21'],
        'fg_tx_x' => ['Televideo: ritorno all’indice', 'Indice: pagina 100'],
        'fg_pull' => ['Lucchetto: pulsante', 'Tira la maniglia'],
        'fg_mem_none' => ['Ricordi: ancora nessuno', 'Tocca gli oggetti che non servono a uscire: ognuno è un ricordo e vale 150 punti.'],
        'fg_plus' => ['Aiuto: quanto costa', '(+2 minuti)'],
        'fg_time' => ['Fine: tempo', 'Tempo'],
        'fg_cred' => ['Autori delle foto: titolo', 'Autori delle foto'],
        'fg_cred_i' => ['Autori delle foto: testo', 'Foto con licenza CC BY 2.0, ritagliate e adattate alla luce della stanza. La musica di sottofondo è originale.'],
        'fg_h_note' => ['Aiuto: note', 'Il biglietto è attaccato alla porta.'],
        'fg_h_tape' => ['Aiuto: tape', 'La biro ce l’hai. Tocca la cassetta sul pavimento.'],
        'fg_h_pen' => ['Aiuto: pen', 'Le biro stanno nel portapenne, vicino al telefono.'],
        'fg_h_song' => ['Aiuto: song ({canzone}, {numero})', 'La canzone giusta è scritta sul biglietto: è «{canzone}», al numero {numero}.'],
        'fg_h_batin' => ['Aiuto: batin', 'Metti le pile nel walkman.'],
        'fg_h_bat' => ['Aiuto: bat ({posto})', 'Le pile sono qui: {posto}.'],
        'fg_h_c64' => ['Aiuto: c64', 'Premi LOAD, aspetta che il drive finisca, poi premi RUN.'],
        'fg_h_year' => ['Aiuto: year ({anno})', 'L’anno sul poster è {anno}.'],
        'fg_h_roman' => ['Aiuto: roman', 'Per leggere i numeri romani guarda il foglio sulla bacheca di sughero.'],
        'fg_h_post' => ['Aiuto: post', 'Guarda in basso sul poster: l’anno è in numeri romani.'],
        'fg_h_ph' => ['Aiuto: ph ({numero})', 'Il numero di Luca è {numero}.'],
        'fg_h_open' => ['Aiuto: open', 'Usa la chiavetta sul lucchetto del telefono.'],
        'fg_h_key' => ['Aiuto: key ({posto})', 'La chiavetta è qui: {posto}.'],
        'fg_h_tv' => ['Aiuto: tv ({pagina})', 'Luca ha detto pagina {pagina}.'],
        'fg_h_lamp' => ['Aiuto: lamp', 'Spegni la lampada della scrivania.'],
        'fg_h_code' => ['Aiuto: code ({codice})', 'Il codice è {codice}.'],
        // ricordi che nell'Enciclopop non ci sono
        'fg_o_sveglia' => ['Ricordo: radiosveglia', 'Numeri rossi che si leggevano da sotto le coperte, e la radio che partiva all’ora di scuola. Bastava un salto di corrente e lampeggiava tutto da capo.'],
        'fg_o_pattini' => ['Ricordo: pattini a rotelle', 'Quattro ruote, due davanti e due dietro. Quelli di metallo si allungavano con una chiavetta e si legavano sopra le scarpe: crescevano insieme al piede.'],
        'fg_o_lucchetto' => ['Ricordo: lucchetto del telefono', 'Si infilava in un foro del disco e impediva di fare i numeri. In tante case arrivava dopo una bolletta troppo alta. Rispondere si poteva ancora, chiamare no.'],
    ];
}

function ir_fuga_url($base) { return add_query_arg('gioco', 'fuga', $base); }

/** La finestra del gioco nella pagina Giochi (stessa forma di quella del quiz). */
function ir_fuga_card($base) {
    $art = '<svg viewBox="0 0 64 64" aria-hidden="true" fill="none" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round">'
        . '<path d="M10 58V8h30v50" stroke-width="2.4"/><path d="M40 8l13 6v50l-13-6" stroke-width="2.4"/><path d="M5 58h35" stroke-width="2.4"/>'
        . '<rect x="17" y="29" width="16" height="14" rx="2.5" stroke-width="1.8"/><path d="M20.500 29v-4.500a4.500 4.500 0 0 1 9 0V29" stroke-width="1.8"/><path d="M21.500 34v4M25 34v4M28.500 34v4" stroke-width="1.6"/><path d="M45 34v5" stroke-width="2"/></svg>';
    return '<a class="ir-gq-card" href="' . esc_url(ir_fuga_url($base)) . '" data-snd="play"><span class="ir-gq-card-art">' . $art . '</span><span class="ir-gq-card-body">'
        . '<span class="ir-gq-card-t">' . ir_title('fg_name') . '</span><span class="ir-gq-card-i">' . ir_t('fg_card') . '</span>'
        . '<span class="ir-btn ir-gq-card-go">' . ir_icon('play') . ir_t('gq_hub_go') . '</span></span></a>';
}

/** Canzoni vere del sito uscite tra il 1980 e il 1985: finiscono sulla cassetta e alla festa. */
function ir_fuga_tracks() {
    $out = [];
    foreach (['hit', 'pop', 'rock', 'italiana', 'dance'] as $g) {
        $n = 0; $l = ir_get_tracks($g); shuffle($l);
        foreach ($l as $t) {
            if ((int) $t['y'] < 1980 || (int) $t['y'] > 1985 || $t['t'] === '' || isset($out[$t['id']])) continue;
            $t['c'] = $t['e'] = $t['o'] = ''; // le curiosità qui non servono: pagina più leggera
            $out[$t['id']] = $t;
            if (++$n >= 14) break;
        }
    }
    return array_values($out);
}

/** Pagina del gioco: $open è l'inizio della pagina già preparato da ir_render_giochi(). */
function ir_fuga_render($open, $base) {
    $s = ir_settings(); $all = ir_texts(); $t = [];
    foreach (array_keys(ir_fuga_text_defs()) as $k) { ir_t($k); $t[$k] = $all[$k]; } // ir_t() segna il testo come usato: così "✏ Testi" lo mostra
    $dz = [];
    $want = ['cubodirubik', 'polaroid', 'swatch', 'subbuteo', 'supersantos', 'videoregistratore', 'mangianastriestereoportatile', 'gettonetelefonico', 'crystalball', 'bigbabolbrooklynevigorsol',
        'floppydisk', 'figurinealmuro', 'diarioscolastico', 'walkman', 'commodore64', 'televideo', 'lapennaelacassetta', 'zainoinvicta'];
    foreach (ir_diz_parse($s['dizionario'] ?? '') as $e) { $k = ir_diz_key($e['w']); if (in_array($k, $want, true)) { $f = ir_diz_foto($e['w']); $dz[$k] = ['w' => $e['w'], 'd' => $e['d'], 'f' => $f ? (string) $f['url'] : '', 'c' => $f ? (string) $f['cred'] : '']; } }
    $o = $open . '<section class="ir-wrap ir-section" id="irFugaSec"><p class="ir-gq-backrow"><a class="ir-line ir-gq-back" href="' . esc_url($base) . '">← ' . ir_t('gq_back') . '</a></p>'
        . '<h1 class="ir-sr">' . ir_t('fg_name') . '</h1><div id="irFuga" style="min-height:560px"><noscript>' . ir_t('fg_card') . '</noscript></div></section>';
    return $o . ir_close(['mode' => 'fuga', 'tracks' => ir_fuga_tracks(), 'fuga' => [
        'js' => IR_URL . 'assets/ir-fuga.js?ver=' . IR_VER, 't' => $t, 'dz' => (object) $dz, 'img' => IR_URL . 'assets/fuga/', 'v' => IR_VER, 'ajax' => admin_url('admin-ajax.php'), 'cred' => ir_fuga_credits(), 'url' => ir_fuga_url($base), 'dzurl' => (string) ($s['diz_url'] ?? '')]]);
}

/** Autori delle foto usate nella cameretta (licenza CC BY 2.0: ritagliate e cambiate di luce; Commodore 64: pubblico dominio). */
function ir_fuga_credits() {
    $f = 'https://www.flickr.com/photos/';
    return [
        ['Telefono', 'Aspa', $f . 'aspaonline/6975308314'], ['Musicassetta', 'stuart.childs', $f . 'stuartchilds/13844562214/'], ['Radioregistratore', 'Federico Picone', $f . 'fpicone/3330604981'],
        ['Televisore', 'Mike', $f . 'mccaffry/3946202379'], ['Monitor', 'Digital Game Museum', $f . 'digitalgamemuseum/6406981569'], ['Drive 1541', 'Wolfgang Stief', $f . 'stiefkind/8736690544'],
        ['Cubo di Rubik', 'kennedykab', $f . '57316513@N00/5640902143'], ['Polaroid', 'Shaun Nelson', $f . 'thenoiz/15327736165'], ['Radiosveglia', 'Phil Long', $f . 'skyfire/5553565741'],
        ['Pattini', 'Christian H.', $f . 'chrishimself/2732924022'], ['Giubbotto', 'Robert Sheie', $f . '85546319@N04/14198351081'], ['Lucchetto', 'rjp', $f . 'zimpenfish/5655704124'],
        ['Portapenne', 'Lasse Rintakumpu', $f . 'rintakumpu/2685809102'], ['Lampada', 'Voyages etc...', $f . 'voyagesetc/8784191920'], ['Porta e carta da parati', 'THOR', $f . 'geishaboy500/4113007540'],
        ['Pavimento', 'mauroguanandi', $f . 'mauroguanandi/15321990512'], ['Legno', 'Indo Gemstone', $f . 'indogemstone/19754277891'], ['Commodore 64', 'Evan-Amos (pubblico dominio)', 'https://commons.wikimedia.org/wiki/File:Commodore-64-Computer-FL.jpg'],
    ];
}

/* ---------------------------------------------------------------------
   CLASSIFICA: opzione ir_fg_board = [ {id, n nome, s punti, t secondi, h aiuti, m ricordi, d data, k chiave cifrata del telefono} ]
   Una riga per nome (resta il punteggio migliore). I punti li calcola il server. Niente IP salvati.
   --------------------------------------------------------------------- */
function ir_fg_board() { $b = get_option('ir_fg_board', []); return is_array($b) ? $b : []; }
function ir_fg_board_put($b) {
    usort($b, function ($x, $y) { return ((int) $y['s'] <=> (int) $x['s']) ?: ((int) $x['t'] <=> (int) $y['t']); });
    update_option('ir_fg_board', array_slice(array_values($b), 0, 300), false);
}
function ir_fg_nk($n) { return mb_strtolower(remove_accents(trim((string) $n))); }
function ir_fg_key() { $k = preg_replace('~[^A-Za-z0-9]~', '', (string) ($_POST['key'] ?? '')); return strlen($k) >= 16 ? substr(hash_hmac('sha256', $k, wp_salt('auth')), 0, 32) : ''; }
function ir_fg_score($sec, $h, $m) { return max(100, 10000 - 4 * $sec - 480 * $h + 150 * $m); }
function ir_fg_top() {
    $o = []; foreach (array_slice(ir_fg_board(), 0, 10) as $e) $o[] = ['n' => (string) $e['n'], 's' => (int) $e['s'], 't' => (int) $e['t'] + 120 * (int) $e['h']];
    return $o;
}
function ir_fg_limit($what, $max) { // codice anonimo e temporaneo, nessun indirizzo salvato
    $rl = 'ir_fg_' . $what . '_' . substr(md5(wp_salt('nonce') . ($_SERVER['REMOTE_ADDR'] ?? '')), 0, 16);
    $c = (int) get_transient($rl); if ($c >= $max) return false;
    set_transient($rl, $c + 1, 15 * MINUTE_IN_SECONDS); return true;
}
foreach (['top', 'start', 'end'] as $irfg) { add_action('wp_ajax_ir_fg_' . $irfg, 'ir_fg_ajax_' . $irfg); add_action('wp_ajax_nopriv_ir_fg_' . $irfg, 'ir_fg_ajax_' . $irfg); }
function ir_fg_ajax_top() { ir_gq_send(true, ['top' => ir_fg_top()]); }
/** Inizio partita: controlla il nome e segna l'ora (serve a controllare il tempo alla fine). */
function ir_fg_ajax_start() {
    if (!ir_fg_limit('st', 40)) ir_gq_send(false, ['msg' => 'Hai giocato tantissimo! Fai una pausa di qualche minuto e riprova.']);
    $n = ir_gq_clean_nick(wp_unslash($_POST['nick'] ?? '')); $k = ir_fg_key();
    if ($n === '' || $k === '') ir_gq_send(false, ['msg' => 'Questo nome non va bene: usa da 2 a 16 lettere o numeri, niente parolacce né indirizzi.']);
    foreach (ir_fg_board() as $e) if (ir_fg_nk($e['n']) === ir_fg_nk($n) && !hash_equals((string) $e['k'], $k)) ir_gq_send(false, ['msg' => 'Questo nome è già di un altro giocatore: scegline uno diverso.']);
    $gid = wp_generate_password(20, false);
    set_transient('ir_fg_g_' . $gid, ['n' => $n, 'k' => $k, 't' => time()], 3 * DAY_IN_SECONDS);
    ir_gq_send(true, ['gid' => $gid, 'nick' => $n]);
}
/** Fine partita: tempo mai più lungo di quello passato davvero, mai sotto i 90 secondi; una partita vale una volta sola. */
function ir_fg_ajax_end() {
    $gid = preg_replace('~[^A-Za-z0-9]~', '', (string) ($_POST['gid'] ?? ''));
    $g = $gid !== '' ? get_transient('ir_fg_g_' . $gid) : false;
    if (!is_array($g) || !hash_equals((string) $g['k'], ir_fg_key())) ir_gq_send(false, ['msg' => 'Partita scaduta.', 'top' => ir_fg_top()]);
    $sec = (int) ($_POST['sec'] ?? 0); $real = time() - (int) $g['t'];
    if ($sec < 90 || $sec > $real + 15) ir_gq_send(false, ['msg' => 'Tempo non valido.', 'top' => ir_fg_top()]);
    delete_transient('ir_fg_g_' . $gid);
    $h = max(0, min(99, (int) ($_POST['h'] ?? 0))); $m = max(0, min(count(ir_fuga_mem()), (int) ($_POST['m'] ?? 0)));
    $s = ir_fg_score($sec, $h, $m); $b = ir_fg_board(); $new = ['id' => substr(md5($gid), 0, 12), 'n' => $g['n'], 's' => $s, 't' => $sec, 'h' => $h, 'm' => $m, 'd' => current_time('Y-m-d'), 'k' => $g['k']];
    $found = false; $id = $new['id'];
    foreach ($b as $i => $e) if (ir_fg_nk($e['n']) === ir_fg_nk($g['n'])) {
        if (!hash_equals((string) $e['k'], (string) $g['k'])) ir_gq_send(false, ['msg' => 'Nel frattempo questo nome è stato preso da un altro giocatore.', 's' => $s, 'top' => ir_fg_top()]);
        $found = true; if ($s > (int) $e['s']) $b[$i] = $new; else $id = $e['id']; break;
    }
    if (!$found) $b[] = $new;
    ir_fg_board_put($b); $pos = 0; foreach (ir_fg_board() as $i => $e) if ($e['id'] === $id) $pos = $i + 1;
    ir_gq_send(true, ['s' => $s, 'pos' => $pos, 'top' => ir_fg_top()]);
}
/** I ricordi da trovare (stesso elenco di ir-fuga.js): [chiave del gioco, parola dell'Enciclopop o ''] */
function ir_fuga_mem() {
    return ['cubo' => 'cubodirubik', 'pola' => 'polaroid', 'stereo' => 'mangianastriestereoportatile', 'sveglia' => '', 'pattini' => '', 'lucchetto' => '',
        'gettone' => 'gettonetelefonico', 'bigbabol' => 'bigbabolbrooklynevigorsol', 'crystal' => 'crystalball', 'figurine' => 'figurinealmuro', 'swatch' => 'swatch', 'subbuteo' => 'subbuteo'];
}

/* ---------- pannello: Impostazioni → Giochi ---------- */
function ir_fg_admin_html() {
    $b = ir_fg_board(); $nonce = esc_js(wp_create_nonce('ir_fg_adm'));
    $o = '<h3>🚪 Fuga dagli anni ’80: classifica (' . count($b) . ')</h3><p class="description">Sul sito si vedono i primi 10. Qui ci sono tutti: puoi correggere nome e punti o togliere una riga.</p>';
    if (!$b) return $o . '<p><em>Ancora nessuno: i nomi compaiono quando qualcuno apre la porta.</em></p>';
    $o .= '<div id="irFgAdm">';
    foreach ($b as $i => $e) $o .= '<p data-id="' . esc_attr($e['id']) . '" style="display:flex;flex-wrap:wrap;gap:6px;align-items:center"><strong style="min-width:2em">' . ($i + 1) . '.</strong><input type="text" maxlength="16" value="' . esc_attr($e['n']) . '" style="width:150px" aria-label="Nome"><input type="number" min="0" value="' . (int) $e['s'] . '" style="width:90px" aria-label="Punti"><button type="button" class="button" data-a="edit">Salva</button><button type="button" class="button" data-a="del">Togli</button><small>' . esc_html(floor($e['t'] / 60) . ' min ' . ($e['t'] % 60) . ' s · aiuti ' . (int) $e['h'] . ' · ricordi ' . (int) $e['m'] . ' · ' . $e['d']) . '</small></p>';
    return $o . '<p><button type="button" class="button" data-a="all">Svuota questa classifica</button></p></div><script>(function(){var r=document.getElementById("irFgAdm");r.addEventListener("click",function(ev){var b=ev.target.closest("[data-a]");if(!b)return;var a=b.getAttribute("data-a"),p=b.closest("[data-id]");if(a!=="edit"&&!confirm(a==="all"?"Svuotare tutta la classifica di questo gioco?":"Togliere questa riga?"))return;var f=new FormData();f.append("action","ir_fg_adm");f.append("nonce","' . $nonce . '");f.append("a",a);if(p){f.append("id",p.getAttribute("data-id"));var i=p.querySelectorAll("input");f.append("n",i[0].value);f.append("s",i[1].value)}b.disabled=true;fetch(ajaxurl,{method:"POST",body:f,credentials:"same-origin"}).then(function(x){return x.json()}).then(function(x){b.disabled=false;if(!x.success){alert("Non salvato: ricarica la pagina e riprova.");return}if(a==="edit"){b.textContent="Salvato"}else if(a==="all"){r.innerHTML="<p>Classifica svuotata.</p>"}else p.remove()}).catch(function(){b.disabled=false;alert("Connessione assente: riprova.")})})})();</script>';
}
add_action('wp_ajax_ir_fg_adm', function () {
    if (!current_user_can('manage_options') || !check_ajax_referer('ir_fg_adm', 'nonce', false)) wp_send_json_error();
    $a = sanitize_key($_POST['a'] ?? ''); $id = sanitize_key($_POST['id'] ?? ''); $b = ir_fg_board();
    if ($a === 'all') $b = [];
    elseif ($a === 'del') $b = array_filter($b, function ($e) use ($id) { return $e['id'] !== $id; });
    elseif ($a === 'edit') { $n = mb_substr(trim(sanitize_text_field(wp_unslash($_POST['n'] ?? ''))), 0, 16); if ($n === '') wp_send_json_error(); foreach ($b as $i => $e) if ($e['id'] === $id) { $b[$i]['n'] = $n; $b[$i]['s'] = max(0, (int) ($_POST['s'] ?? 0)); } }
    else wp_send_json_error();
    ir_fg_board_put($b); wp_send_json_success();
});
/* l'informativa privacy cita il nuovo gioco: si aggiorna la data in alto */
add_action('init', function () { if (get_option('ir_v426_fuga_done')) return; update_option('ir_v426_fuga_done', 1, true); update_option('ir_privacy_time', time(), false); }, 60);
