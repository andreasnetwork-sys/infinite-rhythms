<?php
/* =====================================================================
   GIOCO "QUANTI NE HAI USATI"  →  pagina Giochi con ?gioco=usati
   Cinque livelli (casa, cameretta, scuola e ufficio, bar e cortile, viaggio). In ognuno: 6 oggetti ("Mai" / "Io sì!") e 4 domande a sorpresa.
   Gli oggetti fanno il profilo finale e l'immagine da condividere; i punti in classifica arrivano SOLO dalle domande.
   Qui: la scheda nella pagina Giochi, la pagina del gioco, testi e domande, la classifica (opzione ir_us_board), quanti hanno usato ogni oggetto (ir_us_stat).
   Il gioco vero sta in assets/ir-usati.js, le foto ritagliate in assets/usati/. Usa alcune funzioni di fuga.php (ir_fg_*).
   Testi e domande modificabili: Impostazioni → Giochi → "Testi di Quanti ne hai usati", oppure "✏ Testi" dal sito.
   ===================================================================== */
if (!defined('ABSPATH')) exit;

/** Gli oggetti dei cinque livelli: chiave (= nome della foto) => frase in prima persona. */
function ir_usati_objects() {
    return [
        1 => ['telefono' => 'Ho telefonato girando il disco', 'tv' => 'Ho cambiato canale senza telecomando', 'vhs' => 'Ho registrato un film dalla TV', 'caffe' => 'Ho macinato il caffè a mano', 'sveglia' => 'Mi ha buttato giù dal letto una sveglia così', 'cucire' => 'Ho messo le mani su una macchina da cucire così'],
        2 => ['nastro' => 'Ho registrato le canzoni dalla radio', 'giradischi' => 'Ho appoggiato la puntina su un disco', 'stereo' => 'Ho portato in giro uno stereo così', 'walkman' => 'Ho camminato con le cuffie del walkman', 'game' => 'Ho finito le pile del Game Boy sul più bello', 'cubo' => 'Ho provato a rifare il cubo di Rubik'],
        3 => ['scrivere' => 'Ho scritto una lettera a macchina', 'floppy' => 'Ho salvato qualcosa su un floppy', 'calc' => 'Ho fatto i conti con una calcolatrice così', 'stilo' => 'Ho scritto con la stilografica, macchie comprese', 'c64' => 'Ho giocato con il Commodore 64', 'fax' => 'Ho mandato un fax'],
        4 => ['cabina' => 'Ho telefonato da una cabina', 'juke' => 'Ho scelto una canzone al juke-box', 'flipper' => 'Ho giocato a flipper', 'cabinato' => 'Ho speso la paghetta in sala giochi', 'biglie' => 'Ho giocato a biglie', 'pattini' => 'Ho le ginocchia segnate dai pattini a rotelle'],
        5 => ['macchina' => 'Ho scattato foto senza poterle rivedere subito', 'rullino' => 'Ho messo il rullino nella macchina fotografica', 'pola' => 'Ho scattato una Polaroid', 'vespa' => 'Ho fatto un giro in Vespa', 'f500' => 'Ho viaggiato su una vecchia 500', 'lire' => 'Ho pagato in lire'],
    ];
}

/** Le domande a sorpresa: domanda | risposta giusta | tre sbagliate. Le risposte vengono mescolate. Solo fatti certi. */
function ir_usati_questions() {
    return [
        1 => [
            'Telefono a disco: quale numero ci metteva di più a tornare indietro?|Lo 0|Il 9|L’1|Il 5',
            'A cosa serviva il lucchetto sul disco del telefono?|A non far telefonare di nascosto|A non far cadere la cornetta|A togliere la suoneria|A bloccare i numeri sbagliati',
            'Cos’era il duplex?|Una linea telefonica divisa con un’altra famiglia|Un telefono con due cornette|Un televisore con due schermi|Una segreteria telefonica',
            'Quando in TV non c’era niente in onda, cosa si vedeva?|Il monoscopio|Il Televideo|L’oroscopo|Il meteo',
            'In che anno sono cominciate le trasmissioni regolari della Rai a colori?|1977|1961|1969|1985',
            'Cosa vuol dire VHS?|Video Home System|Video High Sound|Very High Screen|Video Hand Set',
            'Qual era il grande rivale del VHS?|Il Betamax|Il Dolby|Il Laser Game|Il Minitel',
            'Perché si staccava la linguetta di plastica dalla videocassetta?|Per non registrarci sopra per sbaglio|Per farla girare più veloce|Per pulire il nastro|Per avere più minuti',
            'Cosa andava fatto prima di riportare un film in videoteca?|Riavvolgere il nastro|Smagnetizzare la cassetta|Tagliare la pubblicità|Togliere la linguetta',
        ],
        2 => [
            'Il nastro della cassetta è uscito. Con cosa lo riavvolgi?|Con una penna biro|Con un cucchiaio|Con un righello|Con una moneta',
            'Una cassetta C60: quanti minuti per lato?|30|60|15|45',
            'Come si registrava una canzone dalla radio?|Premendo REC e PLAY insieme|Premendo STOP due volte|Tenendo premuto EJECT|Girando il volume al massimo',
            'Quanti giri al minuto fa un LP, il disco grande?|33|45|78|60',
            'Cosa c’era sul retro di un 45 giri?|Il lato B, con un’altra canzone|Niente, era liscio|Il testo della canzone|La stessa canzone al contrario',
            'In che anno è uscito in Giappone il primo Walkman?|1979|1969|1989|1995',
            'Quale gioco si trovava nella confezione di tantissimi Game Boy?|Tetris|Pac-Man|Pong|Space Invaders',
            'Quanti quadratini ha una faccia del cubo di Rubik classico?|9|6|12|16',
            'Di che Paese era Ernő Rubik, l’inventore del cubo?|Ungheria|Giappone|Italia|Stati Uniti',
        ],
        3 => [
            'Quanto conteneva un floppy da 3 pollici e mezzo ad alta densità?|1,44 MB|1,44 GB|144 MB|14 KB',
            'Quale oggetto è rimasto come simbolo del tasto «Salva»?|Il floppy|La cassetta|Il fax|La calcolatrice',
            'In quale città è nata la Olivetti?|Ivrea|Milano|Torino|Bologna',
            'A cosa serviva la carta carbone?|A fare una copia mentre si scriveva|A cancellare gli errori|Ad asciugare l’inchiostro|A pulire i tasti',
            'Perché la macchina da scrivere faceva «din»?|La riga stava per finire|Era finito l’inchiostro|C’era un errore|Il foglio era storto',
            'Il 64 di Commodore 64 cosa indicava?|I kilobyte di memoria|L’anno di uscita|Il numero dei tasti|I giochi compresi',
            'Con quale comando si caricava un gioco sul Commodore 64?|LOAD|OPEN|START|ENTER',
            'Scrivi 0,7734 sulla calcolatrice e girala sottosopra. Cosa si legge?|hELLO|CIAO|SOLE|LOL',
            'Perché tanti vecchi fax oggi sono sbiaditi?|Erano stampati su carta termica|L’inchiostro era allungato|La carta era riciclata|La linea era disturbata',
        ],
        4 => [
            'Quanto valeva un gettone telefonico alla fine degli anni ’80?|200 lire|50 lire|1000 lire|10 lire',
            'Cosa si staccava da una scheda telefonica nuova prima di usarla?|L’angolino tratteggiato|La striscia nera|La pellicola dorata|Il numero di serie',
            'Hai scosso troppo il flipper. Cosa si accende?|TILT|STOP|OUT|HELP',
            'Quanti sono i fantasmi che inseguono Pac-Man?|4|3|5|6',
            'Da quale Paese arrivava Space Invaders?|Giappone|Stati Uniti|Inghilterra|Germania',
            'Come si sceglieva la canzone sul juke-box?|Con una lettera e un numero|Dicendo il titolo al microfono|Girando il disco a mano|Con il telecomando',
            'Di chi erano le foto nelle biglie di plastica da spiaggia?|Dei ciclisti|Dei cantanti|Degli astronauti|Dei presidenti',
            'Quanti omini ha una squadra di calcio balilla classico?|11|9|10|12',
            'Scambio di figurine nel cortile. Cosa si diceva sfogliandole?|Celo, celo, manca|Uno, due, tre, stella|Pari o dispari|Testa o croce',
        ],
        5 => [
            'Quante foto si facevano, al massimo, con i rullini più comuni?|36|100|50|64',
            'Dove andava tenuto un rullino già usato, ma non sviluppato?|Al buio, nel suo barattolino|Al sole|In acqua|Incollato all’album',
            'Dov’era il motore della vecchia Fiat 500?|Dietro|Davanti|Sotto il sedile|Di lato',
            'Quale azienda costruisce la Vespa?|Piaggio|Ducati|Lancia|Innocenti',
            'Cosa si metteva nel serbatoio di una vecchia Vespa?|La miscela di benzina e olio|Il gasolio|L’acqua distillata|Solo olio',
            'Chi c’era sull’ultima banconota da 1000 lire?|Maria Montessori|Alessandro Volta|Caravaggio|Giuseppe Verdi',
            'Quante lire servivano per fare un euro?|1936,27|1000|2000|1500,50',
            'Cos’era il TuttoCittà?|Le mappe delle strade, con le Pagine Gialle|Un biglietto dell’autobus|Una guida ai ristoranti|Una rivista di moda',
            'Cosa c’era scritto in quattro lingue sotto i finestrini dei treni?|È pericoloso sporgersi|Vietato cantare|Chiudere la tenda|Tenersi forte',
        ],
    ];
}

/** Tutti i testi del gioco. {parentesi} = pezzi che cambiano: vanno lasciati. */
function ir_usati_text_defs() {
    $o = [
        'us_name' => ['Nome del gioco', 'Quanti ne hai *usati?*'],
        'us_card' => ['Pagina Giochi: presentazione', 'Trenta oggetti di quegli anni, uno dopo l’altro. Dicci quali hai usato davvero e rispondi alle domande a sorpresa. Alla fine scopri chi sei e sfidi gli amici.'],
        'us_five' => ['Titolo sopra i cinque livelli', 'Un gioco, *cinque livelli*'],
        'us_how1' => ['Come si gioca: 1', 'Guarda l’oggetto e rispondi: «Mai» oppure «Io sì!».'],
        'us_how2' => ['Come si gioca: 2', 'Ogni tanto arriva una domanda a sorpresa. Solo le domande danno punti: più sei veloce, più ne fai.'],
        'us_how3' => ['Come si gioca: 3', 'Per passare al livello dopo servono almeno 2 risposte giuste su 4.'],
        'us_nick' => ['Inizio: etichetta del nome', 'Il tuo nome, per la classifica'],
        'us_nick_ph' => ['Inizio: esempio dentro il campo del nome', 'Soprannome, non nome e cognome'],
        'us_nick_need' => ['Inizio: se il nome manca', 'Scrivi un nome per giocare (da 2 a 16 lettere).'],
        'us_start' => ['Pulsante per iniziare', 'Comincia dal livello 1'],
        'us_resume' => ['Pulsante per continuare ({livello})', 'Continua dal livello {livello}'],
        'us_new' => ['Pulsante per una partita nuova', 'Ricomincia da capo'],
        'us_best' => ['Inizio: il tuo record ({punti})', 'Il tuo punteggio migliore: {punti}'],
        'us_of' => ['Livello in corso ({livello})', 'Livello {livello} di 5'],
        'us_go' => ['Prima del livello: pulsante', 'Si parte'],
        'us_no' => ['Pulsante: mai usato', 'Mai'],
        'us_yes' => ['Pulsante: usato', 'Io sì!'],
        'us_many' => ['Dopo la risposta: quanti l’hanno usato ({percento})', 'Come te o no? «Io sì!» l’ha detto il {percento}% di chi ha giocato.'],
        'us_sur' => ['Sopra la domanda', 'Domanda a sorpresa'],
        'us_right' => ['Risposta giusta ({punti})', 'Giusto! +{punti}'],
        'us_wrong' => ['Risposta sbagliata', 'Era un’altra.'],
        'us_time' => ['Tempo finito', 'Tempo scaduto!'],
        'us_next' => ['Pulsante: vai avanti', 'Avanti'],
        'us_quit' => ['Pulsante per fermarsi (X in alto)', 'Termina'],
        'us_sure' => ['Dopo aver toccato la X', 'Vuoi fermarti? Tocca di nuovo la X.'],
        'us_mute' => ['Pulsante dei suoni', 'Suoni'],
        'us_pts' => ['Parola punti', 'punti'],
        'us_used' => ['Contatore degli oggetti usati', 'Usati'],
        'us_ok' => ['Fine livello: risposte giuste', 'Risposte giuste'],
        'us_tot' => ['Punti totali', 'Punti totali'],
        'us_done' => ['Livello superato: titolo ({livello})', 'Livello {livello} *superato!*'],
        'us_on' => ['Pulsante per il livello dopo ({livello})', 'Vai al livello {livello}'],
        'us_stop' => ['Pulsante per fermarsi', 'Fermati qui'],
        'us_saved' => ['Fine livello: nota', 'I punti fatti finora sono già in classifica. Se chiudi la pagina, riparti da qui.'],
        'us_ko' => ['Livello non superato: titolo', 'Ci sei *quasi*'],
        'us_ko_i' => ['Livello non superato: testo ({giuste})', 'Risposte giuste: {giuste} su 4, ne servivano 2. Gli oggetti restano segnati: ti aspettano solo altre 4 domande.'],
        'us_retry' => ['Livello non superato: riprova', 'Riprova le domande'],
        'us_res' => ['Fine: quanti ne hai usati ({n}, {totale})', '{n} su {totale}'],
        'us_part' => ['Fine: se ti sei fermato prima ({livelli})', 'Partita ferma al livello {livelli}. Gioca gli altri e vediamo dove arrivi.'],
        'us_im_q' => ['Immagine da condividere: domanda in basso', 'E tu, quanti ne hai usati?'],
        'us_im_s' => ['Immagine da condividere: indirizzo del sito', 'infiniterhythms.it'],
        'us_im_n' => ['Immagine da condividere: sopra il numero', 'Ne ho usati'],
        'us_share' => ['Fine: pulsante per condividere', 'Sfida gli amici'],
        'us_save' => ['Fine: pulsante per salvare l’immagine', 'Salva l’immagine'],
        'us_fb' => ['Fine: pulsante Facebook', 'Facebook'],
        'us_share_m' => ['Fine: messaggio da condividere ({n}, {totale}, {profilo})', 'Ne ho usati {n} su {totale} e il mio profilo è «{profilo}». E tu, quanti ne hai usati?'],
        'us_again' => ['Fine: pulsante per rigiocare', 'Gioca ancora'],
        'us_song' => ['Fine: titolo delle canzoni', 'La colonna sonora *di quegli anni*'],
        'us_listen' => ['Fine: ascolta una canzone', 'Ascolta'],
        'us_top' => ['Classifica: titolo', 'I migliori *dieci*'],
        'us_top_none' => ['Classifica: ancora vuota', 'Nessuno ha ancora giocato. Il primo posto è libero.'],
        'us_top_i' => ['Classifica: come si fanno i punti', 'Contano solo le domande a sorpresa: da 100 a 200 punti l’una, secondo la velocità. Gli oggetti usati non danno punti.'],
        'us_lev' => ['Parola livello', 'Livello'],
        'us_pos' => ['Fine: posizione in classifica ({posto})', 'Sei al posto {posto} della classifica.'],
        'us_pos_no' => ['Fine: fuori dai primi dieci', 'Stavolta sei fuori dai primi dieci. Il tuo miglior punteggio resta salvato.'],
        'us_offline' => ['Fine: se la classifica non risponde', 'Adesso non c’è connessione. I punti sono salvi sul telefono: partono da soli la prossima volta che apri il gioco.'],
        'us_cred' => ['Autori delle foto: titolo', 'Autori delle foto'],
        'us_cred_i' => ['Autori delle foto: testo', 'Foto con licenza CC BY 2.0, ritagliate dallo sfondo; sul floppy abbiamo riscritto l’etichetta.'],
        'us_og' => ['Anteprima del link su WhatsApp e Facebook', 'Trenta oggetti di quegli anni e venti domande a sorpresa. Scopri chi sei e sfida gli amici.'],
        'us_l1_n' => ['Livello 1: nome', 'In casa'], 'us_l1_i' => ['Livello 1: la storia', 'Il telefono sta in corridoio e lo sentono tutti. In TV c’è un film, e chi è più vicino fa il telecomando.'],
        'us_l2_n' => ['Livello 2: nome', 'In cameretta'], 'us_l2_i' => ['Livello 2: la storia', 'Porta chiusa e dito sul tasto REC, sperando che lo speaker non parli sopra la canzone.'],
        'us_l3_n' => ['Livello 3: nome', 'A scuola e in ufficio'], 'us_l3_i' => ['Livello 3: la storia', 'Inchiostro sulle dita, ricerche copiate dall’enciclopedia e un computer solo per tutta la classe.'],
        'us_l4_n' => ['Livello 4: nome', 'Al bar e in cortile'], 'us_l4_i' => ['Livello 4: la storia', 'In tasca due gettoni e qualche biglia. Si torna a casa quando si accendono i lampioni.'],
        'us_l5_n' => ['Livello 5: nome', 'In viaggio'], 'us_l5_i' => ['Livello 5: la storia', 'Finestrini giù, cartina sulle ginocchia e trentasei foto da far bastare per tutta la vacanza.'],
        'us_p1' => ['Profilo da 0 a 5 oggetti (nome|testo)', 'Generazione Wi-Fi|Per te sono pezzi da museo. Porta questo gioco a pranzo dai nonni: ne sentirai delle belle.'],
        'us_p2' => ['Profilo da 6 a 12 oggetti (nome|testo)', 'Chi fruga in soffitta|Qualcosa l’hai trovato in uno scatolone e hai voluto vedere come funzionava. Hai fatto bene.'],
        'us_p3' => ['Profilo da 13 a 19 oggetti (nome|testo)', 'Metà nastro, metà app|Hai visto finire un mondo e cominciarne un altro. Sai usare tutti e due, e non è poco.'],
        'us_p4' => ['Profilo da 20 a 25 oggetti (nome|testo)', 'Generazione penna e cassetta|Un nastro srotolato non ti ha mai fatto paura. Tu c’eri, e si vede.'],
        'us_p5' => ['Profilo da 26 a 30 oggetti (nome|testo)', 'La memoria storica|Li hai usati praticamente tutti. Quando si rompe qualcosa, in famiglia chiamano ancora te.'],
    ];
    foreach (ir_usati_objects() as $l => $x) foreach ($x as $k => $v) $o['us_o_' . $k] = ['Livello ' . $l . ', frase sotto la foto: ' . $k, $v];
    foreach (ir_usati_questions() as $l => $x) foreach ($x as $i => $v) $o['us_q' . $l . '_' . ($i + 1)] = ['Livello ' . $l . ', domanda ' . ($i + 1) . ' (domanda|giusta|sbagliata|sbagliata|sbagliata)', $v];
    return $o;
}

function ir_usati_url($base) { return add_query_arg('gioco', 'usati', $base); }

/** La finestra del gioco nella pagina Giochi, con i cinque livelli in miniatura (stesse classi della Fuga). */
function ir_usati_card($base) {
    $art = '<svg viewBox="0 0 64 64" aria-hidden="true" fill="none" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round"><path d="M10 25c0-13 44-13 44 0v5H42v-6H22v6H10z" stroke-width="2.4"/><path d="M20 30l-7 23h38l-7-23" stroke-width="2.4"/><circle cx="32" cy="41" r="8.500" stroke-width="2"/><circle cx="32" cy="41" r="2.600" stroke-width="1.6"/></svg>';
    $o = '<span class="ir-fg5"><strong>' . ir_title('us_five') . '</strong><span class="ir-fg5-l">';
    for ($i = 1; $i <= 5; $i++) $o .= '<span><img src="' . esc_url(IR_URL . 'assets/usati/liv' . $i . '.webp?v=' . IR_VER) . '" alt="" width="420" height="230" loading="lazy"><b>' . $i . '</b><em>' . ir_t('us_l' . $i . '_n') . '</em></span>';
    return '<a class="ir-gq-card" href="' . esc_url(ir_usati_url($base)) . '" data-snd="play"><span class="ir-gq-card-art">' . $art . '</span><span class="ir-gq-card-body">'
        . '<span class="ir-gq-card-t">' . ir_title('us_name') . '</span><span class="ir-gq-card-i">' . ir_t('us_card') . '</span>' . $o . '</span></span>'
        . '<span class="ir-btn ir-gq-card-go">' . ir_icon('play') . ir_t('gq_hub_go') . '</span></span></a>';
}

/** Dodici canzoni del sito uscite tra il 1970 e il 1999, da ascoltare alla fine. */
function ir_usati_tracks() {
    $out = [];
    foreach (['hit', 'italiana', 'dance', 'rock'] as $g) {
        $l = array_values(array_filter(ir_get_tracks($g), function ($t) { return (int) $t['y'] >= 1970 && (int) $t['y'] <= 1999 && trim($t['t']) !== '' && trim($t['a']) !== ''; }));
        shuffle($l); foreach (array_slice($l, 0, 3) as $t) { $t['c'] = $t['e'] = $t['o'] = ''; $out[$t['id']] = $t; }
    }
    $out = array_values($out); shuffle($out); return $out;
}

/** Pagina del gioco: $open è l'inizio della pagina già preparato da ir_render_giochi(). */
function ir_usati_render($open, $base) {
    $all = ir_texts(); $t = [];
    foreach (array_keys(ir_usati_text_defs()) as $k) { ir_t($k); $t[$k] = $all[$k]; } // ir_t() segna il testo come usato: così "✏ Testi" lo mostra
    $obj = array_values(array_map('array_keys', ir_usati_objects())); $qn = array_values(array_map('count', ir_usati_questions()));
    $o = $open . '<section class="ir-wrap ir-section" id="irUsatiSec"><p class="ir-gq-backrow"><a class="ir-line ir-gq-back" href="' . esc_url($base) . '">← ' . ir_t('gq_back') . '</a></p>'
        . '<h1 class="ir-sr">' . ir_t('us_name') . '</h1><div id="irUsati" style="min-height:560px"><noscript>' . ir_t('us_card') . '</noscript></div></section>';
    return $o . ir_close(['mode' => 'usati', 'tracks' => ir_usati_tracks(), 'usati' => [
        'js' => IR_URL . 'assets/ir-usati.js?ver=' . IR_VER, 't' => $t, 'obj' => $obj, 'qn' => $qn, 'img' => IR_URL . 'assets/usati/', 'logo' => IR_URL . 'assets/img/logo-cassetta.webp?v=' . IR_VER, 'v' => IR_VER,
        'ajax' => admin_url('admin-ajax.php'), 'cred' => ir_usati_credits(), 'url' => ir_usati_url($base)]]);
}

/** Anteprima del link del gioco (WhatsApp, Facebook): la usa ir_dd_og() in dedica.php, che vale anche con Yoast. */
function ir_usati_og() {
    if (is_admin() || ($_GET['gioco'] ?? '') !== 'usati') return null;
    return ['t' => wp_strip_all_tags(html_entity_decode(ir_t('us_name'), ENT_QUOTES)), 'd' => wp_strip_all_tags(html_entity_decode(ir_t('us_og'), ENT_QUOTES)),
        'img' => IR_URL . 'assets/usati/condividi.jpg?v=' . IR_VER, 'url' => ir_usati_url(strtok((string) home_url(add_query_arg([])), '?'))];
}

/** Autori delle foto (CC BY 2.0). Quelle in comune con la Fuga arrivano da ir_fuga_credits(). */
function ir_usati_credits() {
    $f = 'https://www.flickr.com/photos/';
    $o = [
        ['Telefono arancione', 'mpotify', $f . 'mpotify/13409279614'],
        ['Televisore giallo', 'stevestein1982', $f . 'stevestein1982/4047834684'],
        ['Videoregistratore', 'Brad Montgomery', $f . 'bradmontgomery/5251353549'],
        ['Macinacaffè', 'Jonathan Rubio H.', $f . 'jonathanrh/6939218411'],
        ['Sveglia', 'Duncan Hull', $f . 'dullhunk/8385768077'],
        ['Macchina da cucire', 'Public.Resource.Org', $f . 'publicresourceorg/493975024'],
        ['Giradischi', 'Everfalling', $f . 'everfalling/4030589635'],
        ['Stereo portatile', 'Charles Kremenak', $f . 'charleskremenak/7562474248'],
        ['Walkman', 'Mike Licht', $f . 'notionscapital/5116408236'],
        ['Game Boy', 'Xabi Vazquez', $f . 'xabi/2298128791'],
        ['Cubo', 'Thaya nanth', $f . 'thayananth/5460862025'],
        ['Macchina da scrivere', 'mpclemens', $f . 'mpclemens/5781945572'],
        ['Floppy', 'Ged Carroll', $f . 'renaissancechambara/4270665147'],
        ['Calcolatrice', 'Jon Phillips', $f . 'jonphillips/4214196452'],
        ['Stilografica', 'mpclemens', $f . 'mpclemens/12390503414'],
        ['Fax', 'Justin Baeder', $f . 'justinbaeder/2733688401'],
        ['Telefono pubblico', 'Abdulla Al Muhairi', $f . 'serdal/9621052386'],
        ['Flipper', 'Sam Howzit', $f . 'aloha75/14676211628'],
        ['Biglie', 'Dale Jackson', $f . 'stratoart/8928505798'],
        ['Macchina fotografica', 'huzu1959', $f . 'huzu1959/4100052153'],
        ['Rullino', 'Gemini st.', $f . 'geminigst/8667262157'],
        ['Fiat 500', 'Aarni Heiskanen', $f . '27183005@N08/5860829008'],
        ['500 lire', 'Francesco Gasparetti', $f . 'gaspa/2267986263'],
    ];
    $same = ['Musicassetta', 'Commodore 64', 'Juke-box', 'Pattini', 'Polaroid', 'Vespa'];
    foreach (ir_fuga_credits() as $c) if (in_array($c[0], $same, true)) $o[] = $c;
    return $o;
}

/* ---------------------------------------------------------------------
   CLASSIFICA: opzione ir_us_board = [ {id, n nome, s punti, r risposte giuste, u oggetti usati, l livelli superati, d data, k chiave cifrata del telefono} ]
   Una riga per nome (resta il punteggio migliore). Niente IP salvati. Il browser manda i punti di ogni livello, il server controlla che siano possibili.
   ir_us_stat = [ oggetto => [quanti «Io sì!», quante risposte] ]: solo numeri, senza nomi.
   --------------------------------------------------------------------- */
function ir_us_board() { $b = get_option('ir_us_board', []); return is_array($b) ? $b : []; }
function ir_us_board_put($b) {
    usort($b, function ($x, $y) { return ((int) $y['s'] <=> (int) $x['s']) ?: ((int) $y['l'] <=> (int) $x['l']); });
    update_option('ir_us_board', array_slice(array_values($b), 0, 300), false);
}
function ir_us_top() { $o = []; foreach (array_slice(ir_us_board(), 0, 10) as $e) $o[] = ['n' => (string) $e['n'], 's' => (int) $e['s'], 'l' => (int) $e['l']]; return $o; }
/** Percentuale di «Io sì!» per oggetto; solo quando hanno risposto almeno in 20, sennò non dice niente. */
function ir_us_perc() {
    $o = []; $s = get_option('ir_us_stat', []);
    foreach (is_array($s) ? $s : [] as $k => $v) if ((int) $v[1] >= 20) $o[$k] = (int) round(100 * (int) $v[0] / (int) $v[1]);
    return (object) $o;
}
foreach (['top', 'start', 'lev'] as $irus) { add_action('wp_ajax_ir_us_' . $irus, 'ir_us_ajax_' . $irus); add_action('wp_ajax_nopriv_ir_us_' . $irus, 'ir_us_ajax_' . $irus); }
function ir_us_ajax_top() { ir_gq_send(true, ['top' => ir_us_top(), 'perc' => ir_us_perc()]); }
function ir_us_ajax_start() {
    if (!ir_fg_limit('ust', 40)) ir_gq_send(false, ['msg' => 'Hai giocato tantissimo! Fai una pausa di qualche minuto e riprova.']);
    $n = ir_gq_clean_nick(wp_unslash($_POST['nick'] ?? '')); $k = ir_fg_key();
    if ($n === '' || $k === '') ir_gq_send(false, ['msg' => 'Questo nome non va bene: usa da 2 a 16 lettere o numeri, niente parolacce né indirizzi.']);
    foreach (ir_us_board() as $e) if (ir_fg_nk($e['n']) === ir_fg_nk($n) && !hash_equals((string) $e['k'], $k)) ir_gq_send(false, ['msg' => 'Questo nome è già di un altro giocatore: scegline uno diverso.']);
    $gid = wp_generate_password(20, false);
    set_transient('ir_us_g_' . $gid, ['n' => $n, 'k' => $k, 't' => time(), 'l' => 0, 's' => 0, 'r' => 0, 'u' => 0], 7 * DAY_IN_SECONDS);
    ir_gq_send(true, ['gid' => $gid, 'nick' => $n]);
}
/** Livello superato: i livelli arrivano in fila, una volta sola; ogni risposta giusta vale da 100 a 200 punti e ne servono almeno 2 su 4. */
function ir_us_ajax_lev() {
    $gid = preg_replace('~[^A-Za-z0-9]~', '', (string) ($_POST['gid'] ?? ''));
    $g = $gid !== '' ? get_transient('ir_us_g_' . $gid) : false;
    if (!is_array($g) || !hash_equals((string) $g['k'], ir_fg_key())) ir_gq_send(false, ['msg' => 'Partita scaduta: è passata più di una settimana.', 'top' => ir_us_top()]);
    $l = (int) ($_POST['l'] ?? -1); $done = (int) $g['l'];
    if ($l >= 0 && $l < $done) ir_us_lev_out($g); // già contato (risposta persa per strada): si rimanda solo la posizione
    if ($l !== $done || $l > 4) ir_gq_send(false, ['msg' => 'Livello non valido.', 'top' => ir_us_top()]);
    $r = (int) ($_POST['r'] ?? 0); $s = (int) ($_POST['s'] ?? 0); $u = substr(preg_replace('~[^01]~', '', (string) ($_POST['u'] ?? '')), 0, 6);
    $obj = array_keys(ir_usati_objects()[$l + 1]);
    if (time() - (int) $g['t'] < 3 * ($l + 1) || $r < 2 || $r > 4 || $s < $r * 100 || $s > $r * 200 || strlen($u) !== count($obj)) ir_gq_send(false, ['msg' => 'Punteggio non valido.', 'top' => ir_us_top()]);
    $g['l'] = $l + 1; $g['s'] += $s; $g['r'] += $r; $g['u'] += substr_count($u, '1');
    set_transient('ir_us_g_' . $gid, $g, 7 * DAY_IN_SECONDS);
    $st = get_option('ir_us_stat', []); if (!is_array($st)) $st = [];
    foreach ($obj as $i => $k) { $v = $st[$k] ?? [0, 0]; $st[$k] = [(int) $v[0] + (int) $u[$i], (int) $v[1] + 1]; }
    update_option('ir_us_stat', $st, false);
    $b = ir_us_board(); $new = ['id' => substr(md5($gid), 0, 12), 'n' => $g['n'], 's' => $g['s'], 'r' => $g['r'], 'u' => $g['u'], 'l' => $g['l'], 'd' => current_time('Y-m-d'), 'k' => $g['k']]; $found = false;
    foreach ($b as $i => $e) if (ir_fg_nk($e['n']) === ir_fg_nk($g['n'])) {
        if (!hash_equals((string) $e['k'], (string) $g['k'])) ir_gq_send(false, ['msg' => 'Nel frattempo questo nome è stato preso da un altro giocatore.', 'top' => ir_us_top()]);
        $found = true; if ($g['s'] > (int) $e['s']) $b[$i] = $new; break;
    }
    if (!$found) $b[] = $new;
    ir_us_board_put($b); ir_us_lev_out($g);
}
function ir_us_lev_out($g) {
    $pos = 0; foreach (ir_us_board() as $i => $e) if (ir_fg_nk($e['n']) === ir_fg_nk($g['n'])) { $pos = $i + 1; break; }
    ir_gq_send(true, ['s' => (int) $g['s'], 'l' => (int) $g['l'], 'pos' => $pos, 'top' => ir_us_top()]);
}

/* ---------- pannello: Impostazioni → Giochi ---------- */
function ir_us_admin_html() {
    $b = ir_us_board(); $nonce = esc_js(wp_create_nonce('ir_us_adm')); $st = get_option('ir_us_stat', []); $st = is_array($st) ? $st : [];
    $o = '<h3>☎️ Quanti ne hai usati: classifica (' . count($b) . ')</h3><p class="description">Sul sito si vedono i primi 10. Qui ci sono tutti: puoi correggere nome e punti o togliere una riga.</p>';
    if ($st) {
        $p = []; $tx = ir_texts(); foreach ($st as $k => $v) $p[$k] = (int) $v[1] ? 100 * $v[0] / $v[1] : 0; arsort($p);
        $o .= '<details><summary>Quanti hanno detto «Io sì!» per ogni oggetto</summary><ul>'; foreach ($p as $k => $v) $o .= '<li>' . esc_html(($tx['us_o_' . $k] ?? $k) . ': ' . round($v) . '% (' . (int) $st[$k][0] . ' su ' . (int) $st[$k][1] . ')') . '</li>'; $o .= '</ul></details>';
    }
    if (!$b) return $o . '<p><em>Ancora nessuno: i nomi compaiono quando qualcuno supera il primo livello.</em></p>';
    $o .= '<div id="irUsAdm">';
    foreach ($b as $i => $e) $o .= '<p data-id="' . esc_attr($e['id']) . '" style="display:flex;flex-wrap:wrap;gap:6px;align-items:center"><strong style="min-width:2em">' . ($i + 1) . '.</strong><input type="text" maxlength="16" value="' . esc_attr($e['n']) . '" style="width:150px" aria-label="Nome"><input type="number" min="0" value="' . (int) $e['s'] . '" style="width:90px" aria-label="Punti"><button type="button" class="button" data-a="edit">Salva</button><button type="button" class="button" data-a="del">Togli</button><small>' . esc_html('livelli ' . (int) $e['l'] . ' su 5 · risposte giuste ' . (int) $e['r'] . ' · oggetti usati ' . (int) $e['u'] . ' · ' . $e['d']) . '</small></p>';
    return $o . '<p><button type="button" class="button" data-a="all">Svuota questa classifica</button></p></div><script>(function(){var r=document.getElementById("irUsAdm");r.addEventListener("click",function(ev){var b=ev.target.closest("[data-a]");if(!b)return;var a=b.getAttribute("data-a"),p=b.closest("[data-id]");if(a!=="edit"&&!confirm(a==="all"?"Svuotare tutta la classifica di questo gioco?":"Togliere questa riga?"))return;var f=new FormData();f.append("action","ir_us_adm");f.append("nonce","' . $nonce . '");f.append("a",a);if(p){f.append("id",p.getAttribute("data-id"));var i=p.querySelectorAll("input");f.append("n",i[0].value);f.append("s",i[1].value)}b.disabled=true;fetch(ajaxurl,{method:"POST",body:f,credentials:"same-origin"}).then(function(x){return x.json()}).then(function(x){b.disabled=false;if(!x.success){alert("Non salvato: ricarica la pagina e riprova.");return}if(a==="edit"){b.textContent="Salvato"}else if(a==="all"){r.innerHTML="<p>Classifica svuotata.</p>"}else p.remove()}).catch(function(){b.disabled=false;alert("Connessione assente: riprova.")})})})();</script>';
}
add_action('wp_ajax_ir_us_adm', function () {
    if (!current_user_can('manage_options') || !check_ajax_referer('ir_us_adm', 'nonce', false)) wp_send_json_error();
    $a = sanitize_key($_POST['a'] ?? ''); $id = sanitize_key($_POST['id'] ?? ''); $b = ir_us_board();
    if ($a === 'all') $b = [];
    elseif ($a === 'del') $b = array_filter($b, function ($e) use ($id) { return $e['id'] !== $id; });
    elseif ($a === 'edit') { $n = mb_substr(trim(sanitize_text_field(wp_unslash($_POST['n'] ?? ''))), 0, 16); if ($n === '') wp_send_json_error(); foreach ($b as $i => $e) if ($e['id'] === $id) { $b[$i]['n'] = $n; $b[$i]['s'] = max(0, (int) ($_POST['s'] ?? 0)); } }
    else wp_send_json_error();
    ir_us_board_put($b); wp_send_json_success();
});
/* l'informativa privacy cita il nuovo gioco: si aggiorna la data in alto */
add_action('init', function () { if (get_option('ir_v426_usati_done')) return; update_option('ir_v426_usati_done', 1, true); update_option('ir_privacy_time', time(), false); }, 60);
