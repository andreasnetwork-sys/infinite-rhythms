<?php
/* =====================================================================
   4.26.219 — GIOCO "LA FESTA IN GARAGE"  →  pagina Giochi con ?gioco=festa
   Cinque feste in fila: garage 1985, salotto 1987, palestra 1989, spiaggia 1991, discoteca 1994. Chi gioca mette la musica:
   gli invitati chiedono, si sceglie la cassetta giusta (canzoni vere del sito), la pista si riempie. A mezzanotte devono ballare in tot.
   Qui: la scheda nella pagina Giochi, la pagina del gioco, i testi, le canzoni e la classifica (opzione ir_fs_board).
   Il gioco vero (regole, disegni, musica originale) sta in assets/ir-festa.js, foto e carattere in assets/festa/. Usa alcune funzioni di fuga.php (ir_fg_*).
   Le canzoni si sentono da YouTube, sul telo del proiettore dentro la scena. Se il video non parte suona una base originale, fatta dal browser.
   Testi modificabili: Impostazioni → Giochi → "Testi della Festa in garage", oppure "✏ Testi" dal sito.
   ===================================================================== */
if (!defined('ABSPATH')) exit;

/** Tutti i testi del gioco. {parentesi} = pezzi che cambiano: vanno lasciati. Dove c'è | sono frasi diverse per la stessa richiesta. */
function ir_festa_text_defs() {
    $r = ' (più frasi divise da |)';
    return [
        'fs_name' => ['Nome del gioco', 'La festa *in garage*'],
        'fs_card' => ['Pagina Giochi: presentazione', 'Stasera la musica la metti tu. Gli invitati chiedono, tu peschi la cassetta giusta prima che si stufino. Se la pista si riempie, la festa dopo è più grande.'],
        'fs_five' => ['Titolo sopra le cinque feste', 'Un gioco, *cinque livelli*'],
        'fs_tapl' => ['Inizio: invito sotto il titolo', 'Tocca un livello per leggere la sua storia.'],
        'fs_locked' => ['Inizio: livello ancora chiuso ({livello})', 'Si gioca dopo aver superato il livello {livello}.'],
        'fs_of' => ['Livello in corso ({livello})', 'Livello {livello} di 5'],
        'fs_how1' => ['Come si gioca: 1', 'Leggi cosa chiedono gli invitati.'],
        'fs_how2' => ['Come si gioca: 2', 'Tocca la cassetta giusta. Se ne accontenti due insieme, i punti raddoppiano.'],
        'fs_how3' => ['Come si gioca: 3', 'A mezzanotte la pista deve essere piena. Se sbagli, vanno tutti alle patatine.'],
        'fs_nick' => ['Inizio: etichetta del nome', 'Il tuo nome, per la classifica'],
        'fs_nick_ph' => ['Inizio: esempio dentro il campo del nome', 'Soprannome, non nome e cognome'],
        'fs_nick_need' => ['Inizio: se il nome manca', 'Scrivi un nome per giocare (da 2 a 16 lettere).'],
        'fs_start' => ['Pulsante per iniziare', 'Comincia dal livello 1'],
        'fs_resume' => ['Pulsante per continuare ({livello})', 'Continua dal livello {livello}'],
        'fs_new' => ['Pulsante per una partita nuova', 'Ricomincia da capo'],
        'fs_best' => ['Inizio: il tuo record ({punti})', 'Il tuo punteggio migliore: {punti}'],
        'fs_few' => ['Se sul sito ci sono poche canzoni', 'Per questa festa servono più canzoni sul sito. Torna presto.'],
        'fs_top' => ['Classifica: titolo', 'I migliori *dieci*'],
        'fs_top_none' => ['Classifica: ancora vuota', 'Nessuno ha ancora messo la musica. Il primo posto è libero.'],
        'fs_top_i' => ['Classifica: come si fanno i punti', 'Ogni invitato accontentato vale da 100 a 200 punti: più sei veloce, più ne fai. Due insieme valgono doppio, tre insieme triplo. A mezzanotte ogni persona in pista ne aggiunge 100.'],
        'fs_lev' => ['Parola livello', 'Livello'],
        'fs_pts' => ['Parola punti', 'punti'],
        'fs_floor' => ['Contatore della pista', 'In pista'],
        'fs_goal' => ['Prima della festa: obiettivo ({persone})', 'A mezzanotte devono ballare almeno in {persone}.'],
        'fs_go' => ['Prima della festa: pulsante', 'Metti la prima cassetta'],
        'fs_quit' => ['Pulsante per fermarsi (X in alto)', 'Termina'],
        'fs_sure' => ['Dopo aver toccato la X', 'Vuoi fermarti? Tocca di nuovo la X.'],
        'fs_nov' => ['Se non si accettano i video di YouTube', 'Gioca senza video'],
        'fs_tap' => ['Se il video non parte da solo', 'Tocca il video per sentire la canzone'],
        'fs_l1_n' => ['Festa 1: nome', 'Il garage'], 'fs_l1_y' => ['Festa 1: data', '14 dicembre 1985'],
        'fs_l1_i' => ['Festa 1: la storia', 'Luca ha spostato la macchina, sua madre ha fatto le pizzette e lo stereo sta sul banco degli attrezzi. Manca solo chi mette la musica. Tocca a te.'],
        'fs_l2_n' => ['Festa 2: nome', 'Il salotto'], 'fs_l2_y' => ['Festa 2: data', 'Marzo 1987'],
        'fs_l2_i' => ['Festa 2: la storia', 'I genitori di Sabrina sono al cinema fino a mezzanotte. Il tappeto è arrotolato, i soprammobili sono in camera. Il signore di sotto ha già la scopa in mano.'],
        'fs_l3_n' => ['Festa 3: nome', 'La palestra'], 'fs_l3_y' => ['Festa 3: data', 'Giugno 1989'],
        'fs_l3_i' => ['Festa 3: la storia', 'Festa di fine anno, a scuola. La preside ha detto di sì, purché a mezzanotte sia tutto in ordine. Lo stereo ogni tanto si mangia i nastri: tieni vicina una biro.'],
        'fs_l4_n' => ['Festa 4: nome', 'La spiaggia'], 'fs_l4_y' => ['Festa 4: data', 'Agosto 1991'],
        'fs_l4_i' => ['Festa 4: la storia', 'Il falò è acceso e la scatola delle cassette è piena di sabbia. Lo stereo va a pile, e le pile sono quelle dell’estate scorsa.'],
        'fs_l5_n' => ['Festa 5: nome', 'La discoteca'], 'fs_l5_y' => ['Festa 5: data', 'Ottobre 1994'],
        'fs_l5_i' => ['Festa 5: la storia', 'Il DJ è fermo in autostrada con la macchina rotta. Il proprietario si guarda intorno e vede te, con la tua scatola di cassette. Stavolta la pista è vera.'],
        'fs_names' => ['Nomi degli invitati (divisi da |)', 'Sabrina|Moreno|Patrizia|Ivan|Simona|Stefano|Monica|Roberto|Antonella|Maurizio|Daniela|Claudio|Katia|Massimo|Debora|Fabio|Tiziana|Walter|Samantha|Loris|Manuela|Gianni|Barbara|Enzo|Cinzia|Ciro'],
        'fs_r_it' => ['Richiesta: italiana' . $r, 'Una italiana, che la cantiamo tutti!|Metti qualcosa in italiano!|Basta inglese, una italiana!|Voglio cantare: una italiana!|Dai, una nostra. Italiana!|Una italiana, la so a memoria!|Mia sorella vuole una italiana.|Un’italiana e canto io!'],
        'fs_r_rock' => ['Richiesta: rock' . $r, 'Voglio le chitarre. Rock!|Un pezzo rock, dai!|Rock! E alza il volume!|Ho la chitarra immaginaria: rock!|Qui ci vuole il rock.|Facci saltare: rock!|Metti il rock, che mi scateno!|Un po’ di rock, per favore!'],
        'fs_r_hit' => ['Richiesta: hit straniera' . $r, 'Una straniera famosa!|Una hit straniera, da radio!|Una hit straniera da classifica!|Una straniera che sanno tutti!|Quelle straniere della radio, dai!|Una hit straniera e mi scateno!'],
        'fs_r_dance' => ['Richiesta: dance' . $r, 'Metti la dance!|Dance, che si balla!|Qualcosa di dance!|Voglio ballare: dance!|Accendi la pista: dance!|Un pezzo dance e non mi siedo più!|Dance! Ho le scarpe nuove.'],
        'fs_r_house' => ['Richiesta: house' . $r, 'Un pezzo house!|House, quella di Chicago!|Cassa dritta: metti la house!|Qui ci vuole la house.|House, e fino a mattina!|Una house, che la pista chiama!'],
        'fs_r_cart' => ['Richiesta: cartoni' . $r, 'La sigla di un cartone!|Una sigla dei cartoni, ti prego!|Metti un cartone, la canto tutta!|Una sigla di quando ero piccolo!|I cartoni! Metti una sigla!|Una sigla, come dopo la scuola!'],
        'fs_r_lento' => ['Richiesta: un lento' . $r, 'Un lento. C’è lei.|Metti un lento, presto!|Adesso un lento, e spegni la luce.|È il momento: un lento.|Un lento, che le chiedo di ballare.|Un lento! Trattieni i miei amici.|Piano piano: ci vuole un lento.'],
        'fs_r_dec' => ['Richiesta: un decennio ({decennio})' . $r, 'Una degli anni ’{decennio}!|Hai qualcosa degli anni ’{decennio}?|Torniamo agli anni ’{decennio}!|Anni ’{decennio}, i migliori!|Ci vogliono gli anni ’{decennio}!|Una bella cosa anni ’{decennio}!'],
        'fs_r_art' => ['Richiesta: un artista ({artista})' . $r, 'Ce l’hai {artista}?|Metti {artista}!|C’è {artista}?|Voglio {artista}!|Dai, {artista}!|{artista}, ti prego!|E {artista}?'],
        'fs_r_old' => ['Richiesta: la più vecchia' . $r, 'La più vecchia che hai!|Quella più vecchia della scatola!|Tira fuori la più vecchia!|Qual è la più vecchia? Quella!|La cassetta con l’anno più lontano!'],
        'fs_r_new' => ['Richiesta: la più nuova' . $r, 'La più nuova che hai!|Quella uscita per ultima!|La più recente della scatola!|Basta roba vecchia: la più nuova!'],
        'fs_r_yr' => ['Richiesta: un anno preciso ({anno})' . $r, 'Una uscita nel {anno}!|Hai una canzone del {anno}?|Il {anno}, che anno! Mettine una!|Una del {anno}, dai!|Mi ricordo il {anno}: una di quelle!'],
        'fs_r_pre' => ['Richiesta: prima di un anno ({anno})' . $r, 'Una uscita prima del {anno}!|Roba di prima del {anno}!|Vai indietro: prima del {anno}!|Una di prima del {anno}, c’è?'],
        'fs_r_ini' => ['Richiesta: la prima lettera del titolo ({lettera})' . $r, 'Il titolo comincia con la {lettera}!|Non ricordo… inizia con la {lettera}!|Una che comincia con la {lettera}!|Il titolo? So solo la {lettera} iniziale.|Ce l’ho sulla lingua: con la {lettera}…'],
        'fs_r_una' => ['Richiesta: titolo di una parola sola' . $r, 'Quella col titolo di una parola!|Un titolo corto: una parola sola!|Il titolo è una parola e basta!|Una parola sola, nel titolo!'],
        'fs_two' => ['Due accontentati insieme', 'Due in un colpo: punti doppi!'],
        'fs_three' => ['Tre accontentati insieme', 'Tre in un colpo: punti tripli!'],
        'fs_bad' => ['Cassetta sbagliata', 'Tutti alle patatine.|La pista si svuota.|Ma chi l’ha messa questa?'],
        'fs_meh' => ['Cassetta quasi giusta', 'Si balla, ma non è quella.'],
        'fs_gone' => ['Un invitato si è stufato ({nome})', '{nome} si è stufato di aspettare.|{nome} va a prendere un’aranciata.'],
        'fs_same' => ['La stessa canzone da troppo tempo', 'Sempre la stessa? Cambia cassetta!'],
        'fs_first' => ['Suggerimento all’inizio', 'Tocca la cassetta giusta'],
        'fs_e1' => ['Guasto, festa 1', 'È saltata la luce! Tira su la leva abbassata'],
        'fs_e2' => ['Guasto, festa 2', 'Il signore di sotto batte con la scopa! Abbassa il volume'],
        'fs_e3' => ['Guasto, festa 3', 'Lo stereo si mangia il nastro! Gira la biro'],
        'fs_e4' => ['Guasto, festa 4', 'Lo stereo rallenta! Cambia le pile'],
        'fs_e5' => ['Guasto, festa 5', 'La pista vuole il fumo! Tieni premuto'],
        'fs_e_ok' => ['Guasto risolto', 'A posto. Si balla!'],
        'fs_e_no' => ['Guasto non risolto', 'Troppo tardi: qualcuno se n’è andato.'],
        'fs_e_b1' => ['Pulsante: leva', 'Leva'], 'fs_e_b2' => ['Pulsante: abbassa', 'Abbassa'], 'fs_e_b3' => ['Pulsante: gira', 'Gira'], 'fs_e_b4' => ['Pulsante: pila', 'Pila'], 'fs_e_b5' => ['Pulsante: fumo', 'Fumo'],
        'fs_done' => ['Livello superato: titolo ({livello})', 'Livello {livello} *superato!*'],
        'fs_ok' => ['Festa riuscita: invitati accontentati', 'Accontentati'],
        'fs_tot' => ['Punti totali', 'Punti totali'],
        'fs_next' => ['Pulsante per il livello dopo ({livello})', 'Vai al livello {livello}'],
        'fs_stop' => ['Pulsante per fermarsi tra una festa e l’altra', 'Fermati qui'],
        'fs_saved' => ['Tra una festa e l’altra: nota', 'I punti fatti finora sono già in classifica. Se chiudi la pagina, riparti da qui.'],
        'fs_ko' => ['Festa finita male: titolo', 'La pista *è vuota*'],
        'fs_ko_i' => ['Festa finita male: pista a zero', 'Se ne sono andati tutti prima di mezzanotte. Succede anche ai migliori.'],
        'fs_ko_g' => ['Festa finita male: pochi in pista ({persone}, {obiettivo})', 'A mezzanotte ballavano in {persone}, ne servivano {obiettivo}. Ci sei andato vicino.'],
        'fs_retry' => ['Festa finita male: riprova', 'Rifai questo livello'],
        'fs_ko_n' => ['Festa finita male: nota', 'I punti dei livelli già superati restano.'],
        'fs_win' => ['Fine: titolo, cinque feste su cinque', 'Mezzanotte, *e ballano ancora*'],
        'fs_win_i' => ['Fine: testo, cinque feste su cinque', 'Dal garage di Luca alla discoteca, sempre con la stessa scatola di cassette. Il proprietario chiede se sei libero anche sabato prossimo.'],
        'fs_end' => ['Fine: titolo, se ti fermi prima', 'Si *spengono le luci*'],
        'fs_end_i' => ['Fine: testo, se ti fermi prima ({livelli})', 'Livelli superati: {livelli} su 5. Le cassette rimettile in ordine, che sabato servono di nuovo.'],
        'fs_list' => ['Fine: titolo della scaletta', 'La scaletta *della serata*'],
        'fs_list_i' => ['Fine: sotto il titolo della scaletta', 'Le canzoni con cui hai fatto ballare gli invitati. Adesso ascoltale per intero.'],
        'fs_listen' => ['Fine: ascolta una canzone', 'Ascolta'],
        'fs_share' => ['Fine: pulsante per condividere', 'Sfida un amico'],
        'fs_share_m' => ['Fine: messaggio da condividere ({punti}, {livelli})', 'Ho fatto {punti} punti alla Festa in garage, livelli superati: {livelli} su 5. Tu sai mettere la musica?'],
        'fs_again' => ['Fine: pulsante per rigiocare', 'Gioca ancora'],
        'fs_pos' => ['Fine: posizione in classifica ({posto})', 'Sei al posto {posto} della classifica.'],
        'fs_pos_no' => ['Fine: fuori dai primi dieci', 'Stavolta sei fuori dai primi dieci. Il tuo miglior punteggio resta salvato.'],
        'fs_offline' => ['Fine: se la classifica non risponde', 'Adesso non c’è connessione. I punti sono salvi sul telefono: partono da soli la prossima volta che apri il gioco.'],
        'fs_cred' => ['Autori delle foto: titolo', 'Autori delle foto'],
        'fs_cred_i' => ['Autori delle foto: testo', 'Foto con licenza CC BY 2.0, ritagliate, montate e cambiate di luce. Le canzoni arrivano da YouTube. Se un video non parte, suona una base originale. Gli invitati sono persone inventate, create al computer.'],
    ];
}

function ir_festa_url($base) { return add_query_arg('gioco', 'festa', $base); }

/** La finestra del gioco nella pagina Giochi, con le cinque feste in miniatura (stesse classi della Fuga). */
function ir_festa_card($base) {
    $art = '<svg viewBox="0 0 64 64" aria-hidden="true" fill="none" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round"><rect x="6" y="15" width="52" height="35" rx="4" stroke-width="2.4"/><rect x="13" y="21" width="38" height="17" rx="2" stroke-width="1.8"/><circle cx="23" cy="29.500" r="4" stroke-width="1.8"/><circle cx="41" cy="29.500" r="4" stroke-width="1.8"/><path d="M28 29.500h8" stroke-width="1.6"/><path d="M17 50l3-8h24l3 8" stroke-width="1.8"/></svg>';
    $o = '<span class="ir-fg5"><strong>' . ir_title('fs_five') . '</strong><span class="ir-fg5-l">';
    for ($i = 1; $i <= 5; $i++) $o .= '<span><img src="' . esc_url(IR_URL . 'assets/festa/liv' . $i . '.webp?v=' . IR_VER) . '" alt="" width="420" height="230" loading="lazy"><b>' . $i . '</b><em>' . ir_t('fs_l' . $i . '_n') . '</em></span>';
    return '<a class="ir-gq-card" href="' . esc_url(ir_festa_url($base)) . '" data-snd="play"><span class="ir-gq-card-art">' . $art . '</span><span class="ir-gq-card-body">'
        . '<span class="ir-gq-card-t">' . ir_title('fs_name') . '</span><span class="ir-gq-card-i">' . ir_t('fs_card') . '</span>' . $o . '</span></span>'
        . '<span class="ir-btn ir-gq-card-go">' . ir_icon('play') . ir_t('gq_hub_go') . '</span></span></a>';
}

/** Lenti sicuri: [titolo, pezzo del nome dell'artista]. Solo questi valgono per «metti un lento»; gli altri brani lenti del sito non vengono contati come errore. */
function ir_festa_lenti() {
    return [['careless whisper', 'michael'], ['careless whisper', 'wham'], ['total eclipse of the heart', 'tyler'], ['hello', 'richie'], ['purple rain', 'prince'], ['true', 'spandau'], ['against all odds', 'collins'], ['one more night', 'collins'],
        ['i want to know what love is', 'foreigner'], ['take my breath away', 'berlin'], ['reality', 'sanderson'], ['if you leave me now', 'chicago'], ['hard to say i’m sorry', 'chicago'], ['how deep is your love', 'bee gees'],
        ['still loving you', 'scorpions'], ['wind of change', 'scorpions'], ['nothing compares 2 u', 'connor'], ['i will always love you', 'houston'], ['angie', 'stones'], ['let it be', 'beatles'], ['yesterday', 'beatles'], ['without you', 'nilsson'],
        ['a whiter shade of pale', 'procol'], ['nights in white satin', 'moody'], ['when a man loves a woman', 'sledge'], ['heaven', 'adams'], ['everything i do i do it for you', 'adams'], ['more than words', 'extreme'], ['november rain', 'guns'], ['don’t cry', 'guns'],
        ['wonderful tonight', 'clapton'], ['unchained melody', 'righteous'], ['love of my life', 'queen'], ['save a prayer', 'duran'], ['the power of love', 'rush'], ['the power of love', 'frankie'], ['eternal flame', 'bangles'], ['woman in love', 'streisand'],
        ['nothing else matters', 'metallica'], ['sacrifice', 'elton'], ['your song', 'elton'], ['candle in the wind', 'elton'], ['dust in the wind', 'kansas'], ['is this love', 'whitesnake'], ['all by myself', 'carmen'], ['imagine', 'lennon'], ['everybody hurts', 'r.e.m'],
        ['il cielo in una stanza', 'paoli'], ['il cielo in una stanza', 'mina'], ['senza fine', 'paoli'], ['perdere l’amore', 'ranieri'], ['adesso tu', 'ramazzotti'], ['vattene amore', 'mietta'], ['almeno tu nell’universo', 'martini'], ['la solitudine', 'pausini'], ['strani amori', 'pausini'],
        ['e tu', 'baglioni'], ['questo piccolo grande amore', 'baglioni'], ['sabato pomeriggio', 'baglioni'], ['bella senz’anima', 'cocciante'], ['margherita', 'cocciante'], ['io che non vivo', 'donaggio'], ['il mondo', 'fontana'], ['caruso', 'dalla'], ['sally', 'vasco'], ['ti amo', 'tozzi']];
}
function ir_festa_nk($s) { return trim(preg_replace('~[^a-z0-9]+~', ' ', strtolower(remove_accents(str_replace(['’', "'"], '', preg_replace('~\(.*?\)~u', '', (string) $s)))))); }

/** Canzoni del sito dal 1960 al 1994 con anno, titolo e artista abbastanza corti da stare scritti su una cassetta: al massimo 45 per genere, diverse ogni volta. */
function ir_festa_tracks() {
    $slow = []; foreach (ir_festa_lenti() as $x) $slow[ir_festa_nk(str_replace(['(', ')'], '', $x[0]))][] = $x[1];
    $out = []; $lenti = [];
    foreach (['hit' => 'hit', 'pop' => 'hit', 'rock' => 'rock', 'italiana' => 'it', 'dance' => 'dance', 'house' => 'house', 'cartoni' => 'cart'] as $g => $k) {
        $n = 0; $l = ir_get_tracks($g); shuffle($l); $by = [];
        foreach ($l as $t) { // prima un po' di tutti i periodi, così le prime feste (canzoni fino al 1985) non restano senza
            $y = (int) $t['y']; $tt = trim($t['t']); $a = trim($t['a']);
            if ($y < 1960 || $y > 1994 || $tt === '' || $a === '' || mb_strlen($tt) > 30 || mb_strlen($a) > 28 || isset($out[$t['id']]) || $t['g'] !== $g) continue;
            $s = 0; foreach ($slow[ir_festa_nk($tt)] ?? [] as $who) if (strpos(ir_festa_nk($a), ir_festa_nk($who)) !== false) $s = 1;
            $t['c'] = $t['e'] = $t['o'] = ''; $t['k2'] = $k; $t['sl'] = $s; // k2 = genere sulla cassetta, sl = lento
            if ($s) $lenti[$t['id']] = $t; else $by[$y <= 1985 ? 0 : 1][] = $t;
        }
        foreach ([[0, 27], [1, 18]] as $q) foreach (array_slice($by[$q[0]] ?? [], 0, $q[1]) as $t) $out[$t['id']] = $t;
    }
    return array_values($lenti + $out);
}

/** Pagina del gioco: $open è l'inizio della pagina già preparato da ir_render_giochi(). */
function ir_festa_render($open, $base) {
    $all = ir_texts(); $t = [];
    foreach (array_keys(ir_festa_text_defs()) as $k) { ir_t($k); $t[$k] = $all[$k]; } // ir_t() segna il testo come usato: così "✏ Testi" lo mostra
    $o = $open . '<section class="ir-wrap ir-section" id="irFestaSec"><p class="ir-gq-backrow"><a class="ir-line ir-gq-back" href="' . esc_url($base) . '">← ' . ir_t('gq_back') . '</a></p>'
        . '<h1 class="ir-sr">' . ir_t('fs_name') . '</h1><div id="irFesta" style="min-height:560px"><noscript>' . ir_t('fs_card') . '</noscript></div></section>';
    return $o . ir_close(['mode' => 'festa', 'tracks' => ir_festa_tracks(), 'festa' => [
        'js' => IR_URL . 'assets/ir-festa.js?ver=' . IR_VER, 't' => $t, 'img' => IR_URL . 'assets/festa/', 'v' => IR_VER, 'ajax' => admin_url('admin-ajax.php'), 'cred' => ir_festa_credits(), 'url' => ir_festa_url($base)]]);
}

/** Autori delle foto delle cinque feste (CC BY 2.0). Vespa, spiaggia, ombrellone e televisore sono gli stessi della Fuga. */
function ir_festa_credits() {
    $f = 'https://www.flickr.com/photos/';
    $o = [
        ['Porta del garage', 'Stephen Michael Barnett', $f . 'httpwwwflickrcomphotostopend/16465763633'],
        ['Radioregistratore del garage', 'Brad.K', $f . 'stopbits/5384684136'],
        ['Radioregistratore della palestra', 'Rick Thorpe', $f . 'p3ss3ssod/5000335609'],
        ['Musicassetta', 'treybunn2', $f . 'flyinginthepark/4217468471'],
        ['Legno', 'Buyfixandprofit.com', $f . '47934494@N07/4428028540'],
        ['Salotto', 'Anna Ryslinge', $f . 'anna-ryslinge/15012825106'],
        ['Palestra', 'Jug Jones', $f . 'jughead_jones/522608705'],
        ['Falò', 'Shura', $f . 'shurav/4760244696'],
        ['Palco della discoteca', 'Azchael', $f . 'azchael/14915476585'],
    ];
    foreach (ir_fuga_credits() as $c) if (in_array($c[0], ['Vespa', 'Spiaggia', 'Ombrellone', 'Televisore', 'Radio', 'Secchiello e paperella'], true)) $o[] = $c;
    return $o;
}

/* ---------------------------------------------------------------------
   CLASSIFICA: opzione ir_fs_board = [ {id, n nome, s punti, g invitati accontentati, l feste riuscite, d data, k chiave cifrata del telefono} ]
   Una riga per nome (resta il punteggio migliore). Niente IP salvati. Il browser manda i punti di ogni festa, il server controlla che siano possibili.
   --------------------------------------------------------------------- */
function ir_fs_board() { $b = get_option('ir_fs_board', []); return is_array($b) ? $b : []; }
function ir_fs_board_put($b) {
    usort($b, function ($x, $y) { return ((int) $y['s'] <=> (int) $x['s']) ?: ((int) $y['l'] <=> (int) $x['l']); });
    update_option('ir_fs_board', array_slice(array_values($b), 0, 300), false);
}
function ir_fs_top() { $o = []; foreach (array_slice(ir_fs_board(), 0, 10) as $e) $o[] = ['n' => (string) $e['n'], 's' => (int) $e['s'], 'l' => (int) $e['l']]; return $o; }
/** Durata di ogni festa in secondi: la stessa di ir-festa.js (LV). */
function ir_fs_dur() { return [100, 110, 120, 130, 140]; }
/** Il massimo che può valere una festa con g invitati accontentati: 200 l'uno per tre, 50 di serie, più pista piena (14) e due guasti. */
function ir_fs_max($g) { return $g * 650 + 14 * 100 + 200; }
foreach (['top', 'start', 'lev'] as $irfs) { add_action('wp_ajax_ir_fs_' . $irfs, 'ir_fs_ajax_' . $irfs); add_action('wp_ajax_nopriv_ir_fs_' . $irfs, 'ir_fs_ajax_' . $irfs); }
function ir_fs_ajax_top() { ir_gq_send(true, ['top' => ir_fs_top()]); }
function ir_fs_ajax_start() {
    if (!ir_fg_limit('fst', 40)) ir_gq_send(false, ['msg' => 'Hai giocato tantissimo! Fai una pausa di qualche minuto e riprova.']);
    $n = ir_gq_clean_nick(wp_unslash($_POST['nick'] ?? '')); $k = ir_fg_key();
    if ($n === '' || $k === '') ir_gq_send(false, ['msg' => 'Questo nome non va bene: usa da 2 a 16 lettere o numeri, niente parolacce né indirizzi.']);
    foreach (ir_fs_board() as $e) if (ir_fg_nk($e['n']) === ir_fg_nk($n) && !hash_equals((string) $e['k'], $k)) ir_gq_send(false, ['msg' => 'Questo nome è già di un altro giocatore: scegline uno diverso.']);
    $gid = wp_generate_password(20, false);
    set_transient('ir_fs_g_' . $gid, ['n' => $n, 'k' => $k, 't' => time(), 'l' => 0, 's' => 0, 'g' => 0], 7 * DAY_IN_SECONDS);
    ir_gq_send(true, ['gid' => $gid, 'nick' => $n]);
}
/** Festa riuscita: i punti si sommano e la classifica si aggiorna subito. Le feste arrivano in fila, una volta sola, e non più in fretta di quanto durano. */
function ir_fs_ajax_lev() {
    $gid = preg_replace('~[^A-Za-z0-9]~', '', (string) ($_POST['gid'] ?? ''));
    $g = $gid !== '' ? get_transient('ir_fs_g_' . $gid) : false;
    if (!is_array($g) || !hash_equals((string) $g['k'], ir_fg_key())) ir_gq_send(false, ['msg' => 'Partita scaduta: è passata più di una settimana.', 'top' => ir_fs_top()]);
    $l = (int) ($_POST['l'] ?? -1); $done = (int) $g['l'];
    if ($l >= 0 && $l < $done) ir_fs_lev_out($g); // già contata (risposta persa per strada): si rimanda solo la posizione
    if ($l !== $done || $l > 4) ir_gq_send(false, ['msg' => 'Festa non valida.', 'top' => ir_fs_top()]);
    $dur = ir_fs_dur(); $need = array_sum(array_slice($dur, 0, $l + 1)); $n = (int) ($_POST['g'] ?? 0); $s = (int) ($_POST['s'] ?? 0);
    if (time() - (int) $g['t'] < $need - 5 * ($l + 1) || $n < 0 || $n > $dur[$l] || $s < 0 || $s > ir_fs_max($n)) ir_gq_send(false, ['msg' => 'Punteggio non valido.', 'top' => ir_fs_top()]);
    $g['l'] = $l + 1; $g['s'] += $s; $g['g'] += $n;
    set_transient('ir_fs_g_' . $gid, $g, 7 * DAY_IN_SECONDS);
    $b = ir_fs_board(); $new = ['id' => substr(md5($gid), 0, 12), 'n' => $g['n'], 's' => $g['s'], 'g' => $g['g'], 'l' => $g['l'], 'd' => current_time('Y-m-d'), 'k' => $g['k']]; $found = false;
    foreach ($b as $i => $e) if (ir_fg_nk($e['n']) === ir_fg_nk($g['n'])) {
        if (!hash_equals((string) $e['k'], (string) $g['k'])) ir_gq_send(false, ['msg' => 'Nel frattempo questo nome è stato preso da un altro giocatore.', 'top' => ir_fs_top()]);
        $found = true; if ($g['s'] > (int) $e['s']) $b[$i] = $new; break;
    }
    if (!$found) $b[] = $new;
    ir_fs_board_put($b); ir_fs_lev_out($g);
}
function ir_fs_lev_out($g) {
    $pos = 0; foreach (ir_fs_board() as $i => $e) if (ir_fg_nk($e['n']) === ir_fg_nk($g['n'])) { $pos = $i + 1; break; }
    ir_gq_send(true, ['s' => (int) $g['s'], 'l' => (int) $g['l'], 'pos' => $pos, 'top' => ir_fs_top()]);
}

/* ---------- pannello: Impostazioni → Giochi ---------- */
function ir_fs_admin_html() {
    $b = ir_fs_board(); $nonce = esc_js(wp_create_nonce('ir_fs_adm'));
    $o = '<h3>📼 La festa in garage: classifica (' . count($b) . ')</h3><p class="description">Sul sito si vedono i primi 10. Qui ci sono tutti: puoi correggere nome e punti o togliere una riga.</p>';
    if (!$b) return $o . '<p><em>Ancora nessuno: i nomi compaiono quando qualcuno supera la prima festa.</em></p>';
    $o .= '<div id="irFsAdm">';
    foreach ($b as $i => $e) $o .= '<p data-id="' . esc_attr($e['id']) . '" style="display:flex;flex-wrap:wrap;gap:6px;align-items:center"><strong style="min-width:2em">' . ($i + 1) . '.</strong><input type="text" maxlength="16" value="' . esc_attr($e['n']) . '" style="width:150px" aria-label="Nome"><input type="number" min="0" value="' . (int) $e['s'] . '" style="width:90px" aria-label="Punti"><button type="button" class="button" data-a="edit">Salva</button><button type="button" class="button" data-a="del">Togli</button><small>' . esc_html('feste ' . (int) $e['l'] . ' su 5 · invitati accontentati ' . (int) $e['g'] . ' · ' . $e['d']) . '</small></p>';
    return $o . '<p><button type="button" class="button" data-a="all">Svuota questa classifica</button></p></div><script>(function(){var r=document.getElementById("irFsAdm");r.addEventListener("click",function(ev){var b=ev.target.closest("[data-a]");if(!b)return;var a=b.getAttribute("data-a"),p=b.closest("[data-id]");if(a!=="edit"&&!confirm(a==="all"?"Svuotare tutta la classifica di questo gioco?":"Togliere questa riga?"))return;var f=new FormData();f.append("action","ir_fs_adm");f.append("nonce","' . $nonce . '");f.append("a",a);if(p){f.append("id",p.getAttribute("data-id"));var i=p.querySelectorAll("input");f.append("n",i[0].value);f.append("s",i[1].value)}b.disabled=true;fetch(ajaxurl,{method:"POST",body:f,credentials:"same-origin"}).then(function(x){return x.json()}).then(function(x){b.disabled=false;if(!x.success){alert("Non salvato: ricarica la pagina e riprova.");return}if(a==="edit"){b.textContent="Salvato"}else if(a==="all"){r.innerHTML="<p>Classifica svuotata.</p>"}else p.remove()}).catch(function(){b.disabled=false;alert("Connessione assente: riprova.")})})})();</script>';
}
add_action('wp_ajax_ir_fs_adm', function () {
    if (!current_user_can('manage_options') || !check_ajax_referer('ir_fs_adm', 'nonce', false)) wp_send_json_error();
    $a = sanitize_key($_POST['a'] ?? ''); $id = sanitize_key($_POST['id'] ?? ''); $b = ir_fs_board();
    if ($a === 'all') $b = [];
    elseif ($a === 'del') $b = array_filter($b, function ($e) use ($id) { return $e['id'] !== $id; });
    elseif ($a === 'edit') { $n = mb_substr(trim(sanitize_text_field(wp_unslash($_POST['n'] ?? ''))), 0, 16); if ($n === '') wp_send_json_error(); foreach ($b as $i => $e) if ($e['id'] === $id) { $b[$i]['n'] = $n; $b[$i]['s'] = max(0, (int) ($_POST['s'] ?? 0)); } }
    else wp_send_json_error();
    ir_fs_board_put($b); wp_send_json_success();
});
/* l'informativa privacy cita il nuovo gioco: si aggiorna la data in alto */
add_action('init', function () { if (get_option('ir_v426_festa_done')) return; update_option('ir_v426_festa_done', 1, true); update_option('ir_privacy_time', time(), false); }, 60);
