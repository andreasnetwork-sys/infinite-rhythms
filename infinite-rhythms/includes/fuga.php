<?php
/* =====================================================================
   4.26.196 — GIOCO "FUGA DAGLI ANNI '80"  →  pagina Giochi con ?gioco=fuga
   Cinque livelli in fila (4.26.200): cameretta 1985, bar 1978, spiaggia 1965, sala giochi 1982, campetto in strada 1980.
   Si toccano gli oggetti, si risolvono gli enigmi e si apre la porta. Ci si può fermare dopo ogni livello: i punti fatti restano.
   Qui: la scheda nella pagina Giochi, la pagina del gioco e i dati (testi, canzoni degli anni '80 del sito, parole del Dizionario).
   Il gioco vero (disegni, enigmi, musica originale) sta in assets/ir-fuga.js (motore e livello 1) e assets/ir-fuga-livelli.js (livelli 2-5), caricati solo in questa pagina.
   Testi modificabili: Impostazioni → Giochi → "Testi di Fuga dagli anni '80", oppure "✏ Testi" dal sito.
   ===================================================================== */
if (!defined('ABSPATH')) exit;

/** Tutti i testi del gioco (gruppo a parte in ir_text_defs). {parentesi} = pezzi che cambiano a ogni partita: vanno lasciati. */
function ir_fuga_text_defs() {
    return [
        'fg_name' => ['Nome del gioco', 'Fuga dagli *anni ’80*'],
        'fg_card' => ['Pagina Giochi: presentazione', 'Cinque stanze del passato, una dietro l’altra: ogni porta che apri dà su un altro anno. Ti fermi quando vuoi e i punti fatti restano in classifica.'],
        'fg_date' => ['Inizio: data sopra il titolo', 'Sabato 14 dicembre 1985, ore 20:00'],
        'fg_intro' => ['Inizio: la storia', 'Alle nove comincia la festa nel garage di Luca, ma tua sorella ti ha chiuso in cameretta con un lucchetto a combinazione. Trova il codice ed esci. Solo che dietro quella porta non c’è il corridoio: c’è un altro anno. E dopo quello, un altro ancora.'],
        'fg_how' => ['Inizio: come si gioca', 'Scorri la scena con il dito e tocca gli oggetti. Sotto trovi sempre cosa fare adesso. Se ti blocchi, premi Aiuto: costa due minuti. Con Termina ti fermi e tieni i punti dei livelli superati.'],
        'fg_nick' => ['Inizio: etichetta del nome', 'Il tuo nome, per la classifica'],
        'fg_nick_ph' => ['Inizio: esempio dentro il campo del nome', 'Soprannome, non nome e cognome'],
        'fg_nick_need' => ['Inizio: se il nome manca', 'Scrivi un nome per giocare (da 2 a 16 lettere).'],
        'fg_top' => ['Classifica: titolo', 'I migliori *dieci*'],
        'fg_top_none' => ['Classifica: ancora vuota', 'Nessuno è ancora uscito. Il primo posto è libero.'],
        'fg_top_i' => ['Classifica: come si fanno i punti', 'Ogni livello superato vale 10.000 punti, meno 4 per ogni secondo e 480 per ogni aiuto. Ogni ricordo trovato ne aggiunge 150. I punti dei livelli si sommano.'],
        'fg_pts' => ['Classifica: parola punti', 'punti'],
        'fg_pos' => ['Fine: posizione in classifica ({posto})', 'Sei al posto {posto} della classifica.'],
        'fg_pos_no' => ['Fine: fuori dai primi dieci', 'Stavolta sei fuori dai primi dieci. Il tuo miglior punteggio resta salvato.'],
        'fg_offline' => ['Fine: se la classifica non risponde', 'Adesso non c’è connessione. I punti sono salvi sul telefono: partono da soli la prossima volta che apri il gioco.'],
        'fg_g_note' => ['Cosa fare adesso: 1', 'Leggi il biglietto sulla porta'],
        'fg_g_tape' => ['Cosa fare adesso: 2', 'Rimetti a posto la cassetta sul pavimento. Ti serve una biro'],
        'fg_g_walk' => ['Cosa fare adesso: 3', 'Ascolta la cassetta nel walkman. Servono le pile'],
        'fg_g_c64' => ['Cosa fare adesso: 4', 'Accendi il Commodore 64 e fai partire il programma'],
        'fg_g_year' => ['Cosa fare adesso: 5', 'Il Commodore vuole l’anno del film sul poster'],
        'fg_g_phone' => ['Cosa fare adesso: 6', 'Chiama Luca. Il telefono però ha il lucchetto'],
        'fg_g_tv' => ['Cosa fare adesso: 7', 'Accendi la tele e cerca la pagina del Televideo'],
        'fg_g_star' => ['Cosa fare adesso: 8', 'Trova l’ordine dei colori: le stelle si vedono al buio'],
        'fg_g_door' => ['Cosa fare adesso: 9', 'Hai tutto. Apri il lucchetto della porta'],
        'fg_start' => ['Pulsante per iniziare', 'Comincia dal livello 1'],
        'fg_resume' => ['Pulsante per continuare la partita lasciata a metà', 'Continua la partita'],
        'fg_new' => ['Pulsante per una partita nuova', 'Ricomincia da capo'],
        'fg_help' => ['Pulsante dell’aiuto', 'Aiuto'],
        'fg_mem' => ['Contatore dei ricordi', 'Ricordi'],
        'fg_dz' => ['Etichetta sopra le spiegazioni degli oggetti', 'Dall’Enciclopop'],
        'fg_best' => ['Inizio: il tuo record ({punti})', 'Il tuo punteggio migliore: {punti}'],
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
        'fg_win' => ['Fine: titolo, tutti e cinque i livelli', 'Sei *a casa*'],
        'fg_win_i' => ['Fine: testo, tutti e cinque i livelli', 'Cinque porte, cinque anni diversi. La tavola è apparecchiata, la finestra è aperta e dalla strada si sente ancora il pallone.'],
        'fg_song' => ['Fine: sopra la canzone', 'Per il viaggio di ritorno'],
        'fg_listen' => ['Fine: pulsante per ascoltare', 'Ascolta la canzone'],
        'fg_share' => ['Fine: pulsante per condividere', 'Sfida un amico'],
        'fg_share_m' => ['Fine: messaggio da condividere ({punti}, {livelli})', 'Ho fatto {punti} punti in Fuga dagli anni ’80, livelli superati: {livelli} su 5. Tu fin dove arrivi?'],
        'fg_again' => ['Fine: pulsante per rigiocare', 'Gioca ancora'],
        'fg_again_i' => ['Fine: spiegazione', 'A ogni partita cambiano codici, nascondigli, canzoni e nomi: le soluzioni di prima non valgono più.'],
        'fg_r1' => ['Giudizio (cinque livelli): meno di 25 minuti', 'Tu in quegli anni ci hai vissuto, dillo.'],
        'fg_r2' => ['Giudizio (cinque livelli): meno di 45 minuti', 'Cinque anni in meno di un’ora: niente male.'],
        'fg_r3' => ['Giudizio (cinque livelli): meno di 70 minuti', 'Con calma, come si faceva allora.'],
        'fg_r4' => ['Giudizio (cinque livelli): 70 minuti o più', 'Ti sei messo a riguardare i ricordi, si capisce.'],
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
        'fg_cred_i' => ['Autori delle foto: testo', 'Foto con licenza CC BY 2.0, ritagliate e adattate alla luce delle scene. La musica dei cinque livelli è originale.'],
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
        // 4.26.200: i cinque livelli
        'fg_five' => ['Inizio: titolo sopra i cinque livelli', 'Un gioco, *cinque livelli*'],
        'fg_tapl' => ['Inizio: invito sotto il titolo', 'Tocca un livello per leggere la sua storia.'],
        'fg_locked' => ['Inizio: livello ancora chiuso ({livello})', 'Si gioca dopo aver superato il livello {livello}.'],
        'fg_lev' => ['Parola livello', 'Livello'],
        'fg_quit' => ['Pulsante per fermarsi', 'Termina'],
        'fg_l1_n' => ['Livello 1: nome', 'La cameretta'],
        'fg_l1_y' => ['Livello 1: data', 'Dicembre 1985'],
        'fg_l2_n' => ['Livello 2: nome', 'Il bar'],
        'fg_l2_y' => ['Livello 2: data', 'Aprile 1978'],
        'fg_l2_i' => ['Livello 2: la storia', 'Dietro la porta non c’è il corridoio, c’è il bar sotto casa. La serranda è abbassata, il proprietario è uscito un attimo e il juke-box è ancora acceso. La chiave sta nella cassa.'],
        'fg_l3_n' => ['Livello 3: nome', 'La spiaggia'],
        'fg_l3_y' => ['Livello 3: data', 'Agosto 1965'],
        'fg_l3_i' => ['Livello 3: la storia', 'Sotto la serranda entra la luce, e poi il mare. Sono tutti a pranzo, la spiaggia è vuota e una Vespa rossa aspetta sulla sabbia. Qualcuno ha nascosto le chiavi per gioco.'],
        'fg_l4_n' => ['Livello 4: nome', 'La sala giochi'],
        'fg_l4_y' => ['Livello 4: data', 'Luglio 1982'],
        'fg_l4_i' => ['Livello 4: la storia', 'La Vespa si ferma davanti a un’insegna al neon. Dentro non c’è nessuno: sono tutti a casa a guardare la partita. La porta si apre con un codice, e il codice lo regala il cabinato a chi batte il record.'],
        'fg_l5_n' => ['Livello 5: nome', 'Il campetto'],
        'fg_l5_y' => ['Livello 5: data', 'Giugno 1980'],
        'fg_l5_i' => ['Livello 5: la storia', 'Fuori è pomeriggio e la scuola è finita. Due zaini fanno la porta, davanti a una saracinesca. Manca solo il pallone, che è rimasto su un balcone. Tre gol e si torna a casa.'],
        'fg_done' => ['Tra un livello e l’altro: titolo ({livello})', 'Livello {livello} *superato*'],
        'fg_tot' => ['Punti totali', 'Punti totali'],
        'fg_next' => ['Tra un livello e l’altro: pulsante avanti ({livello})', 'Vai al livello {livello}'],
        'fg_stop' => ['Tra un livello e l’altro: pulsante per fermarsi', 'Fermati qui'],
        'fg_saved' => ['Tra un livello e l’altro: nota', 'I punti fatti finora sono già in classifica. Se chiudi la pagina, riparti da qui.'],
        'fg_quit_t' => ['Termina: titolo', 'Ti fermi qui?'],
        'fg_quit_i' => ['Termina: spiegazione ({punti}, {livelli})', 'Tieni i {punti} punti dei livelli superati ({livelli} su 5). Quello che stai giocando adesso non conta, perché non è finito.'],
        'fg_quit_0' => ['Termina: spiegazione al livello 1', 'Non hai ancora superato nessun livello, quindi non ci sono punti da salvare. La prossima volta si ricomincia da capo.'],
        'fg_quit_no' => ['Termina: continua', 'Continua a giocare'],
        'fg_quit_si' => ['Termina: conferma', 'Termina e tieni i punti'],
        'fg_quit_si0' => ['Termina: conferma al livello 1', 'Esci dalla partita'],
        'fg_end' => ['Fine: titolo se ci si ferma prima', 'Partita *salvata*'],
        'fg_end_i' => ['Fine: testo se ci si ferma prima ({livelli})', 'Livelli superati: {livelli} su 5. La prossima volta vediamo cosa c’è dietro l’altra porta.'],
        'fg_b_g1' => ['Bar, cosa fare: 1', 'Ti servono 100 lire per il juke-box. Il barista tiene gli spiccioli sotto le tazzine'],
        'fg_b_g2' => ['Bar, cosa fare: 2', 'Metti la canzone giusta nel juke-box. Leggi il sottobicchiere sul bancone'],
        'fg_b_g3' => ['Bar, cosa fare: 3', 'Batti in cassa il conto dell’ordinazione. I prezzi sono sulla lavagna'],
        'fg_b_g4' => ['Bar, cosa fare: 4', 'Hai la chiave: tira su la serranda'],
        'fg_b_h1' => ['Bar, aiuto: moneta ({n})', 'La moneta è sotto la tazzina numero {n}, contando da in alto a sinistra.'],
        'fg_b_h2' => ['Bar, aiuto: tasti ({codice})', 'I tasti giusti sul juke-box sono {codice}.'],
        'fg_b_h2b' => ['Bar, aiuto: sottobicchiere', 'Il sottobicchiere è sul bancone, accanto alla macchina del caffè.'],
        'fg_b_h3' => ['Bar, aiuto: conto ({totale})', 'Il conto giusto è {totale} lire.'],
        'fg_b_h3b' => ['Bar, aiuto: lavagna', 'I prezzi sono sulla lavagna dietro al bancone.'],
        'fg_b_h4' => ['Bar, aiuto: serranda', 'Tocca la serranda a sinistra e trascinala verso l’alto.'],
        'fg_b_pr' => ['Bar: titolo della lavagna', 'Prezzi in lire'],
        'fg_b_p1' => ['Bar: caffè', 'Caffè'],
        'fg_b_p2' => ['Bar: spuma', 'Spuma'],
        'fg_b_p3' => ['Bar: ghiacciolo', 'Ghiacciolo'],
        'fg_b_wb' => ['Bar, finestra: lavagna', 'La lavagna'],
        'fg_b_wc' => ['Bar, finestra: sottobicchiere', 'Il sottobicchiere'],
        'fg_b_we' => ['Bar, finestra: macchina del caffè', 'La macchina del caffè'],
        'fg_b_wt' => ['Bar, finestra: cassa', 'Il registratore di cassa'],
        'fg_b_ws' => ['Bar, finestra: serranda', 'La serranda'],
        'fg_b_note' => ['Bar: scritta sul sottobicchiere ({artista})', 'Se torno e il juke-box è muto, mi offendo. Metti quella di {artista}. Il conto dopo te lo dice la dedica.'],
        'fg_b_e1' => ['Bar, tazzine: istruzioni', 'Alza le tazzine: sotto una ci sono 100 lire.'],
        'fg_b_e2' => ['Bar, tazzine: già presa', 'La moneta l’hai già presa.'],
        'fg_b_e3' => ['Bar, tazzine: trovata', 'Cento lire! Bastano per una canzone.'],
        'fg_b_j0' => ['Juke-box: senza moneta', 'Ci vogliono 100 lire. Prova a cercare sotto le tazzine.'],
        'fg_b_j1' => ['Juke-box: istruzioni', 'Moneta inserita. Premi la lettera, poi il numero.'],
        'fg_b_j2' => ['Juke-box: prima la lettera', 'Prima la lettera, A oppure B.'],
        'fg_b_j3' => ['Juke-box: disco in partenza ({canzone})', 'Il braccio prende «{canzone}»…'],
        'fg_b_j4' => ['Juke-box: canzone sbagliata', 'Non è quella. Il juke-box ti ridà la moneta: riprova.'],
        'fg_b_ded' => ['Juke-box: la dedica ({a}, {b}, {c})', 'E questa è per il tavolo vicino al flipper, che ha ordinato {a} caffè, {b} di spuma e {c} ghiaccioli. Il conto, per favore!'],
        'fg_b_ord' => ['Bar: ordinazione breve ({a}, {b}, {c})', 'Caffè {a}, spuma {b}, ghiaccioli {c}'],
        'fg_b_t0' => ['Cassa: non sai il conto', 'Il cassetto è chiuso. Si apre solo battendo il conto giusto, e nessuno ha ancora ordinato.'],
        'fg_b_t1' => ['Cassa: istruzioni', 'Fai il conto con i prezzi della lavagna, scrivilo e premi Totale.'],
        'fg_b_t2' => ['Cassa: conto sbagliato', 'Il conto non torna. Riguarda i prezzi e l’ordinazione.'],
        'fg_b_t3' => ['Cassa: aperta', 'Il cassetto si apre: c’è la chiave della serranda.'],
        'fg_b_tot' => ['Cassa: pulsante', 'Totale'],
        'fg_b_key' => ['Cassa: chiave', 'Chiave della serranda'],
        'fg_b_change' => ['Cassa: monete', 'Il resto della mattina'],
        'fg_b_s0' => ['Serranda: chiusa', 'La serranda è chiusa a chiave.'],
        'fg_b_s1' => ['Serranda: istruzioni', 'La chiave gira. Trascina la serranda verso l’alto.'],
        'fg_b_s2' => ['Serranda: pulsante', 'Tira su'],
        'fg_s_g1' => ['Spiaggia, cosa fare: 1', 'Qualcuno ha lasciato una cartolina sulla sdraio. Leggila'],
        'fg_s_g2' => ['Spiaggia, cosa fare: 2', 'Per scavare ci vuole una paletta. Guarda vicino al secchiello'],
        'fg_s_g3' => ['Spiaggia, cosa fare: 3', 'Scava nel punto indicato dalla cartolina'],
        'fg_s_g4' => ['Spiaggia, cosa fare: 4', 'La chiave è di una cabina, ma quale? Cerca la stazione giusta alla radio'],
        'fg_s_g5' => ['Spiaggia, cosa fare: 5', 'Apri la cabina che hanno detto alla radio'],
        'fg_s_g6' => ['Spiaggia, cosa fare: 6', 'Metti in moto la Vespa'],
        'fg_s_h1' => ['Spiaggia, aiuto: cartolina', 'La cartolina è sulla sdraio, a sinistra.'],
        'fg_s_h2' => ['Spiaggia, aiuto: paletta', 'La paletta è nel secchiello, sulla sabbia.'],
        'fg_s_h3' => ['Spiaggia, aiuto: dove scavare ({posto})', 'Scava {posto}.'],
        'fg_s_h4' => ['Spiaggia, aiuto: radio ({numero})', 'La stazione è intorno a {numero}.'],
        'fg_s_h5' => ['Spiaggia, aiuto: cabina ({numero})', 'È la cabina numero {numero}.'],
        'fg_s_h6' => ['Spiaggia, aiuto: Vespa', 'Premi il pedale quando la lancetta è nel verde, tre volte.'],
        'fg_s_m0' => ['Spiaggia: primo punto', 'a sinistra, sotto la sdraio'],
        'fg_s_m1' => ['Spiaggia: secondo punto', 'accanto al secchiello'],
        'fg_s_m2' => ['Spiaggia: terzo punto', 'davanti alle cabine'],
        'fg_s_wc' => ['Spiaggia, finestra: cartolina', 'La cartolina'],
        'fg_s_card' => ['Spiaggia: testo della cartolina ({posto})', 'Saluti dal mare! La chiave della cabina l’ho sepolta {posto}, così impari a dormire dopo pranzo. Baci, Marisa'],
        'fg_s_b1' => ['Secchiello: paletta presa', 'Hai preso la paletta.'],
        'fg_s_b2' => ['Secchiello: vuoto', 'Nel secchiello c’è rimasta solo sabbia.'],
        'fg_s_duck' => ['Paperella', 'Quac.'],
        'fg_s_wd' => ['Spiaggia, finestra: scavo', 'Scava'],
        'fg_s_d0' => ['Scavo: senza paletta', 'Qui la sabbia è smossa. Con le mani però non si va lontano.'],
        'fg_s_d1' => ['Scavo: istruzioni', 'Passa il dito sulla sabbia per spostarla.'],
        'fg_s_d2' => ['Scavo: trovata', 'Eccola: la chiave di una cabina.'],
        'fg_s_d3' => ['Scavo: già scavato', 'Qui hai già scavato.'],
        'fg_s_d4' => ['Scavo: posto sbagliato', 'Solo una conchiglia. Rileggi la cartolina.'],
        'fg_s_shell' => ['Scavo: conchiglia', 'Conchiglia'],
        'fg_s_wr' => ['Spiaggia, finestra: radio', 'La radiolina'],
        'fg_s_r1' => ['Radio: istruzioni', 'Trascina la lancetta finché la voce non diventa chiara.'],
        'fg_s_r2' => ['Radio: ci sei quasi', 'Si sente qualcosa, ci sei quasi…'],
        'fg_s_r3' => ['Radio: annuncio ({numero})', 'Annuncio per i bagnanti: chi ha perso le chiavi di una Vespa rossa le trova nella cabina numero {numero}.'],
        'fg_s_cab' => ['Spiaggia: parola cabina', 'Cabina'],
        'fg_s_c0' => ['Cabina: chiusa', 'È chiusa a chiave.'],
        'fg_s_c1' => ['Cabina: sbagliata', 'La chiave non gira: non è questa.'],
        'fg_s_c2' => ['Cabina: aperta', 'Odore di legno e crema solare. Su un gancio c’è la chiave della Vespa.'],
        'fg_s_vk' => ['Cabina: chiave della Vespa', 'Chiave della Vespa'],
        'fg_s_v0' => ['Vespa: senza chiave', 'Bella è bella, ma senza chiave non va da nessuna parte.'],
        'fg_s_v1' => ['Vespa: istruzioni', 'Dai un colpo di pedale quando la lancetta passa sul verde. Servono tre colpi buoni.'],
        'fg_s_v2' => ['Vespa: pulsante', 'Colpo di pedale'],
        'fg_s_v3' => ['Vespa: colpo a vuoto', 'A vuoto. Aspetta il verde.'],
        'fg_s_v4' => ['Vespa: colpo buono', 'Tossisce… ancora!'],
        'fg_s_v5' => ['Vespa: parte', 'È partita!'],
        'fg_a_g1' => ['Sala giochi, cosa fare: 1', 'Cerca 500 lire: qualcuno le ha perse qui in giro'],
        'fg_a_g2' => ['Sala giochi, cosa fare: 2', 'Cambia le 500 lire in gettoni'],
        'fg_a_g3' => ['Sala giochi, cosa fare: 3', 'Il cabinato Mattoni è spento. Guarda la spina'],
        'fg_a_g4' => ['Sala giochi, cosa fare: 4', 'Gioca a Mattoni e batti il record'],
        'fg_a_g5' => ['Sala giochi, cosa fare: 5', 'Scrivi sulla porta il codice vinto al cabinato'],
        'fg_a_h1' => ['Sala giochi, aiuto: banconota ({posto})', 'La banconota è qui: {posto}.'],
        'fg_a_h2' => ['Sala giochi, aiuto: gettoni', 'La macchina dei gettoni è attaccata al muro, vicino alla porta.'],
        'fg_a_h3' => ['Sala giochi, aiuto: spina', 'La presa è in basso, a destra del cabinato Mattoni.'],
        'fg_a_h4' => ['Sala giochi, aiuto: partita', 'Punta agli angoli: la pallina che passa sopra i mattoni fa punti da sola. Se perdi, il record si abbassa.'],
        'fg_a_h5' => ['Sala giochi, aiuto: codice ({codice})', 'Il codice della porta è {codice}.'],
        'fg_a_p0' => ['Sala giochi: primo nascondiglio', 'sul gioco del tiro a segno'],
        'fg_a_p1' => ['Sala giochi: secondo nascondiglio', 'sotto lo sgabello'],
        'fg_a_p2' => ['Sala giochi: terzo nascondiglio', 'dietro lo sportello delle monete'],
        'fg_a_l0' => ['Frugare: niente ({posto})', 'Hai guardato {posto}: solo polvere e una gomma da masticare.'],
        'fg_a_l1' => ['Frugare: trovata ({posto})', 'Trovata {posto}: una banconota da 500 lire.'],
        'fg_a_l2' => ['Frugare: già trovata', 'Qui non c’è altro.'],
        'fg_a_neon' => ['Sala giochi: insegna', 'Sala giochi'],
        'fg_a_oo' => ['Sala giochi: cabinati rotti', 'guasto'],
        'fg_a_ins' => ['Sala giochi: sul cabinato acceso', 'inserire gettone'],
        'fg_a_wg' => ['Sala giochi, finestra: gettoni', 'I gettoni'],
        'fg_a_wx' => ['Sala giochi, finestra: porta', 'La porta'],
        'fg_a_t0' => ['Gettoni: senza soldi', 'Prende solo banconote da 500 lire.'],
        'fg_a_t1' => ['Gettoni: istruzioni', 'Infila la banconota nella fessura.'],
        'fg_a_t2' => ['Gettoni: presi', 'Un gettone, più il rumore più bello del mondo.'],
        'fg_a_tb' => ['Gettoni: pulsante', 'Infila le 500 lire'],
        'fg_a_pl1' => ['Spina: attaccata', 'Spina attaccata. Il cabinato si accende.'],
        'fg_a_pl2' => ['Spina: già a posto', 'La spina è a posto.'],
        'fg_a_c0' => ['Cabinato spento', 'Lo schermo è nero. Sarà staccata la spina?'],
        'fg_a_c1' => ['Cabinato senza gettone', 'Acceso, ma vuole un gettone.'],
        'fg_a_m1' => ['Mattoni: istruzioni ({record})', 'Muovi la racchetta con il dito, o con le frecce della tastiera. Batti {record} punti.'],
        'fg_a_m2' => ['Mattoni: persa', 'Persa. Riprova: adesso la racchetta è più larga e il record è più basso.'],
        'fg_a_m3' => ['Mattoni: record', 'Record battuto!'],
        'fg_a_mb' => ['Mattoni: riprova', 'Un’altra partita'],
        'fg_a_tap' => ['Mattoni: per cominciare', 'TOCCA PER LANCIARE'],
        'fg_a_new' => ['Mattoni: nuovo record', 'NUOVO RECORD'],
        'fg_a_ini' => ['Mattoni: iniziali', 'Metti le tue iniziali, come si faceva allora.'],
        'fg_a_iok' => ['Mattoni: conferma iniziali', 'Salva le iniziali'],
        'fg_a_code' => ['Mattoni: premio', 'Il premio per il record è il codice della porta.'],
        'fg_a_prize' => ['Mattoni: codice, in breve', 'Codice'],
        'fg_a_x0' => ['Porta: senza codice', 'C’è una tastiera con tre cifre. Il codice lo dà il cabinato.'],
        'fg_a_x1' => ['Porta: istruzioni', 'Scrivi le tre cifre.'],
        'fg_a_x2' => ['Porta: sbagliato', 'Luce rossa. Non è questo.'],
        'fg_c_g1' => ['Strada, cosa fare: 1', 'Il pallone è finito su un balcone del primo piano. Guarda quale, poi citofona'],
        'fg_c_g2' => ['Strada, cosa fare: 2', 'Il pallone è sgonfio. La pompa è in uno dei due zaini'],
        'fg_c_g3' => ['Strada, cosa fare: 3', 'Gonfia il pallone'],
        'fg_c_g4' => ['Strada, cosa fare: 4', 'Fai tre gol tra gli zaini. In porta c’è Birillo'],
        'fg_c_h1' => ['Strada, aiuto: citofono ({nome})', 'Suona a {nome}.'],
        'fg_c_h2' => ['Strada, aiuto: pompa ({zaino})', 'La pompa è qui: {zaino}.'],
        'fg_c_h3' => ['Strada, aiuto: gonfiare', 'Fermati quando la lancetta è nel verde, poi premi Provalo.'],
        'fg_c_h4' => ['Strada, aiuto: rigori', 'Tira dalla parte opposta a dove sta correndo Birillo.'],
        'fg_c_sign' => ['Strada: scritta sulla saracinesca', 'Vietato giocare a pallone'],
        'fg_c_wc' => ['Strada, finestra: citofono', 'Il citofono'],
        'fg_c_f1' => ['Citofono: primo piano', 'Primo piano,'],
        'fg_c_f0' => ['Citofono: piano terra', 'Piano terra,'],
        'fg_c_s0' => ['Strada: a sinistra', 'a sinistra'],
        'fg_c_s1' => ['Strada: al centro', 'al centro'],
        'fg_c_s2' => ['Strada: a destra', 'a destra'],
        'fg_c_b0' => ['Citofono: istruzioni', 'A chi suoni?'],
        'fg_c_b1' => ['Citofono: famiglia sbagliata', '«Chi è? No, qui palloni non ce ne sono.»'],
        'fg_c_b2' => ['Citofono: famiglia giusta', '«Ancora voi? Ve lo ridò, ma è l’ultima volta!»'],
        'fg_c_b3' => ['Citofono: pallone già preso', 'Meglio non disturbare ancora.'],
        'fg_c_bal' => ['Balcone con il pallone ({lato})', 'Il pallone è lì, al primo piano {lato}. Bisogna suonare a chi ci abita.'],
        'fg_c_bal0' => ['Balcone senza pallone', 'Panni stesi e gerani, niente pallone.'],
        'fg_c_flat' => ['Strada: pallone sgonfio', 'Eccolo. Però è mezzo sgonfio.'],
        'fg_c_dog' => ['Il cane', 'Birillo ti guarda: vuole giocare in porta.'],
        'fg_c_za' => ['Strada: primo zaino', 'Lo zaino colorato'],
        'fg_c_zb' => ['Strada: secondo zaino', 'Lo zaino rosso'],
        'fg_c_pump' => ['Strada: pompa', 'Pompa'],
        'fg_c_book' => ['Zaino: quaderno', 'Quaderno di geografia'],
        'fg_c_snack' => ['Zaino: merenda', 'Mezzo panino'],
        'fg_c_wp' => ['Strada, finestra: gonfiare', 'Gonfia il pallone'],
        'fg_c_p0' => ['Pallone: senza pompa', 'Così non rimbalza. Ci vuole una pompa.'],
        'fg_c_p1' => ['Pompa: istruzioni', 'Trascina la maniglia su e giù, o usa il pulsante. Fermati nel verde.'],
        'fg_c_p2' => ['Pompa: ancora molle', 'È ancora molle.'],
        'fg_c_p3' => ['Pompa: troppa aria', 'Troppa aria: la valvola ha ceduto. Riprova.'],
        'fg_c_p4' => ['Pompa: troppo duro', 'Troppo duro, ne tolgo un po’.'],
        'fg_c_p5' => ['Pompa: perfetto', 'Rimbalza che è una meraviglia.'],
        'fg_c_pb' => ['Pompa: pulsante', 'Una pompata'],
        'fg_c_pf' => ['Pompa: prova', 'Provalo'],
        'fg_c_no' => ['Porta: senza pallone', 'La porta è pronta. Manca un pallone gonfio.'],
        'fg_c_wg' => ['Strada, finestra: rigori', 'Tre gol a Birillo'],
        'fg_c_r1' => ['Rigori: istruzioni', 'Trascina dal pallone verso la porta e lascia: più lungo è il gesto, più alto è il tiro.'],
        'fg_c_rb' => ['Rigori: pulsante', 'Tira dalla parte libera'],
        'fg_c_goal' => ['Rigori: gol', 'Gol!'],
        'fg_c_sv' => ['Rigori: parata', 'Parata!'],
        'fg_c_out' => ['Rigori: fuori', 'Fuori'],
        'fg_c_high' => ['Rigori: alto', 'Alto'],
        'fg_c_mum' => ['Strada: la mamma chiama', 'Da una finestra: «È pronto! Sali, che si fredda!»'],
        // ricordi dei livelli 2-5: si usano solo se la voce dell'Enciclopop viene tolta
        'fg_o_jukebox' => ['Ricordo di riserva: Juke-box', 'Il mobile luminoso pieno di 45 giri: una moneta, una lettera, un numero, e la canzone la sentivano tutti.'],
        'fg_o_flipper' => ['Ricordo di riserva: Flipper', 'La pallina d’acciaio, le alette, i campanelli. A spingerlo troppo compariva la scritta tilt.'],
        'fg_o_quarantacinque' => ['Ricordo di riserva: 45 giri', 'Una canzone per lato. Il lato B si scopriva per caso, e a volte era il più bello.'],
        'fg_o_lira' => ['Ricordo di riserva: La lira', 'La moneta italiana prima dell’euro.'],
        'fg_o_radiolina' => ['Ricordo di riserva: Radiolina a transistor', 'La radio a pile da portare in spiaggia.'],
        'fg_o_vespa' => ['Ricordo di riserva: Vespa', 'Lo scooter nato nel 1946. In due sulla sella, per andare al mare.'],
        'fg_o_cartolina' => ['Ricordo di riserva: Cartolina illustrata', 'Spesso arrivava a casa quando si era già tornati.'],
        'fg_o_mangiadischi' => ['Ricordo di riserva: Mangiadischi', 'Un giradischi portatile: infilavi il 45 giri nella fessura e la musica partiva.'],
        'fg_o_salagiochi' => ['Ricordo di riserva: Sala giochi', 'Luci basse, musichette tutte insieme e i gettoni in tasca.'],
        'fg_o_cabinato' => ['Ricordo di riserva: Cabinato', 'Il mobile del videogioco, con la leva, i pulsanti e la fessura per il gettone.'],
        'fg_o_mundial' => ['Ricordo di riserva: Mundial ’82', 'L’11 luglio 1982 l’Italia vinse i Mondiali in Spagna, 3 a 1 alla Germania Ovest.'],
        'fg_o_supersantos' => ['Ricordo di riserva: Super Santos', 'Il pallone di plastica arancione che costava poco e finiva sempre su un balcone.'],
        'fg_o_invicta' => ['Ricordo di riserva: Zaino', 'Pieno di libri al mattino, palo della porta al pomeriggio.'],
        'fg_o_campana' => ['Ricordo di riserva: Campana', 'Disegnata col gesso sull’asfalto: si lanciava un sasso e si saltava su un piede.'],
        'fg_o_minuto' => ['Ricordo di riserva: Tutto il calcio minuto per minuto', 'La domenica pomeriggio alla radio: un campo chiamava l’altro.'],
    ];
}

function ir_fuga_url($base) { return add_query_arg('gioco', 'fuga', $base); }

/** I cinque livelli in miniatura, dentro la scheda della pagina Giochi: si capisce subito quanti sono. */
function ir_fuga_strip() {
    $o = '<span class="ir-fg5"><strong>' . ir_title('fg_five') . '</strong><span class="ir-fg5-l">';
    for ($i = 1; $i <= 5; $i++) $o .= '<span><img src="' . esc_url(IR_URL . 'assets/fuga/liv' . $i . '.webp?v=' . IR_VER) . '" alt="" width="420" height="230" loading="lazy"><b>' . $i . '</b><em>' . ir_t('fg_l' . $i . '_n') . '</em></span>';
    return $o . '</span></span><style>.ir-fg5{display:block;margin:14px 0 6px}@media(max-width:760px){.ir-fg5{margin-left:-76px;text-align:center}}.ir-fg5 strong{display:block;font-size:15px;margin-bottom:12px}.ir-fg5-l{display:grid;grid-template-columns:repeat(5,minmax(0,1fr));gap:6px}.ir-fg5-l>span{position:relative;text-align:center;min-width:0}.ir-fg5-l img{display:block;width:100%;height:auto;border-radius:6px;border:1px solid rgba(233,180,138,.45)}.ir-fg5-l b{position:absolute;left:50%;top:-9px;transform:translateX(-50%);width:20px;height:20px;border-radius:50%;display:grid;place-items:center;font-size:12px;line-height:1;background:#e8792f;color:#160d07}.ir-fg5-l em{display:block;font-style:normal;font-size:11px;line-height:1.2;margin-top:5px}</style>';
}
/** La finestra del gioco nella pagina Giochi (stessa forma di quella del quiz). */
function ir_fuga_card($base) {
    $art = '<svg viewBox="0 0 64 64" aria-hidden="true" fill="none" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round">'
        . '<path d="M10 58V8h30v50" stroke-width="2.4"/><path d="M40 8l13 6v50l-13-6" stroke-width="2.4"/><path d="M5 58h35" stroke-width="2.4"/>'
        . '<rect x="17" y="29" width="16" height="14" rx="2.5" stroke-width="1.8"/><path d="M20.500 29v-4.500a4.500 4.500 0 0 1 9 0V29" stroke-width="1.8"/><path d="M21.500 34v4M25 34v4M28.500 34v4" stroke-width="1.6"/><path d="M45 34v5" stroke-width="2"/></svg>';
    return '<a class="ir-gq-card" href="' . esc_url(ir_fuga_url($base)) . '" data-snd="play"><span class="ir-gq-card-art">' . $art . '</span><span class="ir-gq-card-body">'
        . '<span class="ir-gq-card-t">' . ir_title('fg_name') . '</span><span class="ir-gq-card-i">' . ir_t('fg_card') . '</span>' . ir_fuga_strip()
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

/** Canzoni del sito fino al 1978, per il juke-box del bar: [titolo, artista]. */
function ir_fuga_bar_songs() {
    $o = []; foreach (['italiana', 'hit', 'pop', 'rock'] as $g) foreach (ir_get_tracks($g) as $t) if ((int) $t['y'] >= 1965 && (int) $t['y'] <= 1978 && $t['a'] !== '' && $t['t'] !== '' && mb_strlen($t['t']) < 34) $o[mb_strtolower($t['a'])] = [$t['t'], $t['a']];
    shuffle($o); return array_slice($o, 0, 40);
}

/** Pagina del gioco: $open è l'inizio della pagina già preparato da ir_render_giochi(). */
function ir_fuga_render($open, $base) {
    $s = ir_settings(); $all = ir_texts(); $t = [];
    foreach (array_keys(ir_fuga_text_defs()) as $k) { ir_t($k); $t[$k] = $all[$k]; } // ir_t() segna il testo come usato: così "✏ Testi" lo mostra
    $dz = [];
    $want = ['cubodirubik', 'polaroid', 'swatch', 'subbuteo', 'supersantos', 'videoregistratore', 'mangianastriestereoportatile', 'gettonetelefonico', 'crystalball', 'bigbabolbrooklynevigorsol',
        'floppydisk', 'figurinealmuro', 'diarioscolastico', 'walkman', 'commodore64', 'televideo', 'lapennaelacassetta', 'zainoinvicta',
        'jukebox', 'flipper', '45girie33giri', 'lalira', 'radiolinaatransistor', 'vespa', 'cartolinaillustrata', 'mangiadischi', 'salagiochi', 'cabinato', 'mundial82', 'elasticoecampana', 'tuttoilcalciominutoperminuto'];
    foreach (ir_diz_parse($s['dizionario'] ?? '') as $e) { $k = ir_diz_key($e['w']); if (in_array($k, $want, true)) { $f = ir_diz_foto($e['w']); $dz[$k] = ['w' => $e['w'], 'd' => $e['d'], 'f' => $f ? (string) $f['url'] : '', 'c' => $f ? (string) $f['cred'] : '']; } }
    $o = $open . '<section class="ir-wrap ir-section" id="irFugaSec"><p class="ir-gq-backrow"><a class="ir-line ir-gq-back" href="' . esc_url($base) . '">← ' . ir_t('gq_back') . '</a></p>'
        . '<h1 class="ir-sr">' . ir_t('fg_name') . '</h1><div id="irFuga" style="min-height:560px"><noscript>' . ir_t('fg_card') . '</noscript></div></section>';
    return $o . ir_close(['mode' => 'fuga', 'tracks' => ir_fuga_tracks(), 'fuga' => [
        'js' => IR_URL . 'assets/ir-fuga.js?ver=' . IR_VER, 'js2' => IR_URL . 'assets/ir-fuga-livelli.js?ver=' . IR_VER, 't' => $t, 'bar' => ir_fuga_bar_songs(), 'dz' => (object) $dz, 'img' => IR_URL . 'assets/fuga/', 'v' => IR_VER, 'ajax' => admin_url('admin-ajax.php'), 'cred' => ir_fuga_credits(), 'url' => ir_fuga_url($base), 'dzurl' => (string) ($s['diz_url'] ?? '')]]);
}

/** Autori delle foto usate nelle cinque scene (licenza CC BY 2.0: ritagliate e cambiate di luce; Commodore 64: pubblico dominio). */
function ir_fuga_credits() {
    $f = 'https://www.flickr.com/photos/';
    return [
        ['Telefono', 'Aspa', $f . 'aspaonline/6975308314'], ['Musicassetta', 'stuart.childs', $f . 'stuartchilds/13844562214/'], ['Radioregistratore', 'Federico Picone', $f . 'fpicone/3330604981'],
        ['Televisore', 'Mike', $f . 'mccaffry/3946202379'], ['Monitor', 'Digital Game Museum', $f . 'digitalgamemuseum/6406981569'], ['Drive 1541', 'Wolfgang Stief', $f . 'stiefkind/8736690544'],
        ['Cubo di Rubik', 'kennedykab', $f . '57316513@N00/5640902143'], ['Polaroid', 'Shaun Nelson', $f . 'thenoiz/15327736165'], ['Radiosveglia', 'Phil Long', $f . 'skyfire/5553565741'],
        ['Pattini', 'Christian H.', $f . 'chrishimself/2732924022'], ['Giubbotto', 'Robert Sheie', $f . '85546319@N04/14198351081'], ['Lucchetto', 'rjp', $f . 'zimpenfish/5655704124'],
        ['Portapenne', 'Lasse Rintakumpu', $f . 'rintakumpu/2685809102'], ['Lampada', 'Voyages etc...', $f . 'voyagesetc/8784191920'], ['Porta e carta da parati', 'THOR', $f . 'geishaboy500/4113007540'],
        ['Pavimento', 'mauroguanandi', $f . 'mauroguanandi/15321990512'], ['Legno', 'Indo Gemstone', $f . 'indogemstone/19754277891'], ['Commodore 64', 'Evan-Amos (pubblico dominio)', 'https://commons.wikimedia.org/wiki/File:Commodore-64-Computer-FL.jpg'],
        // livelli 2-5
        ['Juke-box', 'Jean-Pierre Dalbéra', $f . 'dalbera/14818705501'],
        ['Macchina del caffè', 'Jose A. Perez', $f . 'nojofoto/14144105915'],
        ['Flipper', 'Sam Howzit', $f . 'aloha75/14676211628'],
        ['Bancone e bottiglie', 'Sean Lucas', $f . 'leateds/4905818422'],
        ['Sgabelli', 'Design Federation', $f . 'designfederation/4814475823/'],
        ['Spiaggia', 'Paul Weingartz', $f . 'pweingartz/4980639770'],
        ['Ombrellone', 'Jadi', $f . 'jadijadi/6288104977'],
        ['Vespa', 'Matiinu Iman Ramadhan', $f . 'matiinu/5953496462'],
        ['Radio', 'sv1ambo', $f . '50415738@N04/5409994892'],
        ['Secchiello e paperella', 'Ethan Kaplan', $f . 'ethank/4701930071'],
        ['Moquette della sala giochi', 'Nelo Hotsuma', $f . '63122283@N06/20825564041'],
        ['Tiro a segno', 'Sam Howzit', $f . 'aloha75/14860668061'],
        ['Facciata rosa', 'Javier Gutierrez Acedo', $f . 'javigutierrez/3028607338'],
        ['Facciata gialla', 'jenny downing', $f . 'jenny-pics/5128012911'],
        ['Asfalto', 'E.Zorrilla', $f . '22510321@N08/14430723514'],
        ['Zaino colorato', 'Peter Stevens', $f . 'nordique/5099008002'],
        ['Zaino rosso', 'Global X', $f . 'globalx/5558781197'],
        ['Cane', 'Victor', $f . 'v1ctor/5447485639'],
    ];
}

/* ---------------------------------------------------------------------
   CLASSIFICA: opzione ir_fg_board = [ {id, n nome, s punti, t secondi, h aiuti, m ricordi, l livelli superati, d data, k chiave cifrata del telefono} ]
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
    $o = []; foreach (array_slice(ir_fg_board(), 0, 10) as $e) $o[] = ['n' => (string) $e['n'], 's' => (int) $e['s'], 't' => (int) $e['t'] + 120 * (int) $e['h'], 'l' => max(1, (int) ($e['l'] ?? 1))];
    return $o;
}
function ir_fg_limit($what, $max) { // codice anonimo e temporaneo, nessun indirizzo salvato
    $rl = 'ir_fg_' . $what . '_' . substr(md5(wp_salt('nonce') . ($_SERVER['REMOTE_ADDR'] ?? '')), 0, 16);
    $c = (int) get_transient($rl); if ($c >= $max) return false;
    set_transient($rl, $c + 1, 15 * MINUTE_IN_SECONDS); return true;
}
foreach (['top', 'start', 'lev'] as $irfg) { add_action('wp_ajax_ir_fg_' . $irfg, 'ir_fg_ajax_' . $irfg); add_action('wp_ajax_nopriv_ir_fg_' . $irfg, 'ir_fg_ajax_' . $irfg); }
function ir_fg_ajax_top() { ir_gq_send(true, ['top' => ir_fg_top()]); }
/** Inizio partita: controlla il nome e segna l'ora (serve a controllare il tempo alla fine). */
function ir_fg_ajax_start() {
    if (!ir_fg_limit('st', 40)) ir_gq_send(false, ['msg' => 'Hai giocato tantissimo! Fai una pausa di qualche minuto e riprova.']);
    $n = ir_gq_clean_nick(wp_unslash($_POST['nick'] ?? '')); $k = ir_fg_key();
    if ($n === '' || $k === '') ir_gq_send(false, ['msg' => 'Questo nome non va bene: usa da 2 a 16 lettere o numeri, niente parolacce né indirizzi.']);
    foreach (ir_fg_board() as $e) if (ir_fg_nk($e['n']) === ir_fg_nk($n) && !hash_equals((string) $e['k'], $k)) ir_gq_send(false, ['msg' => 'Questo nome è già di un altro giocatore: scegline uno diverso.']);
    $gid = wp_generate_password(20, false);
    set_transient('ir_fg_g_' . $gid, ['n' => $n, 'k' => $k, 't' => time(), 'l' => 0, 's' => 0, 'sec' => 0, 'h' => 0, 'm' => 0], 7 * DAY_IN_SECONDS);
    ir_gq_send(true, ['gid' => $gid, 'nick' => $n]);
}
/**
 * Livello superato: i punti si sommano alla partita e la classifica si aggiorna subito, così chi si ferma dopo due livelli li tiene.
 * I livelli arrivano in fila e una volta sola; il tempo non può essere più lungo di quello passato davvero dal livello prima, né troppo corto.
 */
function ir_fg_ajax_lev() {
    $gid = preg_replace('~[^A-Za-z0-9]~', '', (string) ($_POST['gid'] ?? ''));
    $g = $gid !== '' ? get_transient('ir_fg_g_' . $gid) : false;
    if (!is_array($g) || !hash_equals((string) $g['k'], ir_fg_key())) ir_gq_send(false, ['msg' => 'Partita scaduta: è passata più di una settimana.', 'top' => ir_fg_top()]);
    $l = (int) ($_POST['l'] ?? -1); $done = (int) ($g['l'] ?? 0); $id = substr(md5($gid), 0, 12);
    if ($l >= 0 && $l < $done) ir_fg_lev_out($g, $id); // già contato (risposta persa per strada): si rimanda solo la posizione
    if ($l !== $done || $l > 4) ir_gq_send(false, ['msg' => 'Livello non valido.', 'top' => ir_fg_top()]);
    $sec = (int) ($_POST['sec'] ?? 0); $real = time() - (int) $g['t']; $min = [60, 15, 15, 15, 12];
    if ($sec < $min[$l] || (int) ($g['sec'] ?? 0) + $sec > $real + 15 * ($l + 1)) ir_gq_send(false, ['msg' => 'Tempo non valido.', 'top' => ir_fg_top()]);
    $h = max(0, min(99, (int) ($_POST['h'] ?? 0))); $m = max(0, min(ir_fuga_mem()[$l], (int) ($_POST['m'] ?? 0)));
    $g['l'] = $l + 1; $g['s'] = (int) ($g['s'] ?? 0) + ir_fg_score($sec, $h, $m); $g['sec'] = (int) ($g['sec'] ?? 0) + $sec; $g['h'] = (int) ($g['h'] ?? 0) + $h; $g['m'] = (int) ($g['m'] ?? 0) + $m;
    set_transient('ir_fg_g_' . $gid, $g, 7 * DAY_IN_SECONDS);
    $b = ir_fg_board(); $new = ['id' => $id, 'n' => $g['n'], 's' => $g['s'], 't' => $g['sec'], 'h' => $g['h'], 'm' => $g['m'], 'l' => $g['l'], 'd' => current_time('Y-m-d'), 'k' => $g['k']]; $found = false;
    foreach ($b as $i => $e) if (ir_fg_nk($e['n']) === ir_fg_nk($g['n'])) {
        if (!hash_equals((string) $e['k'], (string) $g['k'])) ir_gq_send(false, ['msg' => 'Nel frattempo questo nome è stato preso da un altro giocatore.', 's' => $g['s'], 'top' => ir_fg_top()]);
        $found = true; if ($g['s'] > (int) $e['s']) $b[$i] = $new; break;
    }
    if (!$found) $b[] = $new;
    ir_fg_board_put($b); ir_fg_lev_out($g, $id);
}
function ir_fg_lev_out($g, $id) {
    $pos = 0; foreach (ir_fg_board() as $i => $e) if (ir_fg_nk($e['n']) === ir_fg_nk($g['n'])) { $pos = $i + 1; break; }
    ir_gq_send(true, ['s' => (int) $g['s'], 'l' => (int) $g['l'], 'pos' => $pos, 'top' => ir_fg_top()]);
}
/** Quanti ricordi ci sono in ogni livello (gli stessi elenchi di ir-fuga.js e ir-fuga-livelli.js). */
function ir_fuga_mem() { return [12, 4, 4, 3, 4]; }

/* ---------- pannello: Impostazioni → Giochi ---------- */
function ir_fg_admin_html() {
    $b = ir_fg_board(); $nonce = esc_js(wp_create_nonce('ir_fg_adm'));
    $o = '<h3>🚪 Fuga dagli anni ’80: classifica (' . count($b) . ')</h3><p class="description">Sul sito si vedono i primi 10. Qui ci sono tutti: puoi correggere nome e punti o togliere una riga.</p>';
    if (!$b) return $o . '<p><em>Ancora nessuno: i nomi compaiono quando qualcuno supera il primo livello.</em></p>';
    $o .= '<div id="irFgAdm">';
    foreach ($b as $i => $e) $o .= '<p data-id="' . esc_attr($e['id']) . '" style="display:flex;flex-wrap:wrap;gap:6px;align-items:center"><strong style="min-width:2em">' . ($i + 1) . '.</strong><input type="text" maxlength="16" value="' . esc_attr($e['n']) . '" style="width:150px" aria-label="Nome"><input type="number" min="0" value="' . (int) $e['s'] . '" style="width:90px" aria-label="Punti"><button type="button" class="button" data-a="edit">Salva</button><button type="button" class="button" data-a="del">Togli</button><small>' . esc_html('livelli ' . max(1, (int) ($e['l'] ?? 1)) . ' su 5 · ' . floor($e['t'] / 60) . ' min ' . ($e['t'] % 60) . ' s · aiuti ' . (int) $e['h'] . ' · ricordi ' . (int) $e['m'] . ' · ' . $e['d']) . '</small></p>';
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
