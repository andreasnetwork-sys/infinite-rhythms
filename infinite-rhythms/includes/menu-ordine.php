<?php
/**
 * 4.26.136 (16/12/2026) — Menu riordinato (richiesta di Andrea: "ci sono troppi pulsanti e sto avendo difficoltà a trovare
 * quello che mi serve, ad esempio non riesco a trovare come importare le playlist che ho creato sul canale YouTube").
 *
 * Il menu laterale "Infinite Rhythms" passa da ~28 voci a 10. Gli strumenti non spariscono: stanno dentro 3 pagine-cartella
 * (📺 YouTube e importa, 🛠️ Sistema i brani, 🌟 Contenuti del sito), ognuna con pulsanti grandi e una riga di spiegazione.
 * Nella Panoramica c'è "🔎 Cerca uno strumento" che trova qualunque strumento scrivendo una parola (es. "playlist").
 * In cima a ogni strumento c'è il link "← Torna a …". Le voci nuove che un aggiornamento futuro aggiunge al menu e che non sono
 * in nessuna cartella restano visibili nel menu (così non si perdono).
 */
if (!defined('ABSPATH')) exit;

/** Le cartelle e i loro strumenti: [slug della voce di menu, icona, nome, spiegazione]. */
function ir_mo_groups() {
    return [
        'ir-youtube' => ['icon' => '📺', 'name' => 'YouTube e importa', 'sub' => 'Portare brani sul sito dal canale YouTube o da Excel, e tenere le playlist del canale uguali al sito.', 'items' => [
            ['ir-playlist', '🎵', 'Importa una playlist del canale', 'Scegli una playlist che hai creato sul canale (o incolla il link): i brani vanno nel genere che scegli, divisi per anno, senza doppioni.'],
            ['ir-canale', '📺', 'Video dal mio canale', 'Cerchi tra i video del canale (es. "Angels") e aggiungi quelli che vuoi, di solito ai Live Party.'],
            ['ir-auto', '🚗', 'Playlist del canale e Ascolta in auto', 'Collega il canale e crea/aggiorna sul canale le playlist uguali alle cassette del sito.'],
            ['ir-importa', '📤', 'Importa da Excel', 'Ricarichi il file scaricato con "Esporta in Excel" dopo averlo modificato, e applichi le modifiche.'],
            ['ir-video', '🎬', 'Trova i video in blocco', 'Cerca da solo il video ufficiale per i brani che non ce l\'hanno.'],
            ['ir-cv', '🩺', 'Controlla i video', 'Trova i video rotti o bloccati e propone un sostituto.'],
            ['ir-shorts', '🎬', 'Shorts sul sito', 'Colleghi ogni Short del canale al suo brano: si guarda nella scheda del brano e in Home tra "Gli ultimi Shorts".'],
            ['ir-short-testi', '📋', 'Testi per gli Shorts', 'Scegli un brano e copi descrizione e primo commento per lo Short, con il link che porta al brano nell\'elenco.'],
            ['ir-brevi', '🔗', 'Indirizzi brevi', 'Indirizzi corti come infiniterhythms.it/jaguar che aprono subito un brano: da scrivere negli Shorts e nei commenti.'],
        ]],
        'ir-sistema' => ['icon' => '🛠️', 'name' => 'Sistema i brani', 'sub' => 'Correggere e completare le schede dei brani che sono già sul sito.', 'items' => [
            ['ir-ai-bulk', '✨', 'Aggiorna schede con l\'IA', 'Rifà o completa in blocco i "Lo sapevi che…" dei brani con l\'IA.'],
            ['ir-separa', '✂️', 'Artista e titolo', 'Divide "Artista - Titolo" finiti nello stesso campo (con tasto per annullare).'],
            ['ir-maiuscole', '🔠', 'Maiuscole', 'Artista e titolo con l’iniziale di ogni parola maiuscola (con tasto per annullare).'],
            ['ir-copertine', '📅', 'Anno dalle copertine', 'Legge l\'anno scritto sulla copertina del video (con Gemini o con il programma sul computer) e lo mette nel brano; se non c\'è, trova l\'anno della prima uscita.'],
            ['ir-schede', '📝', 'Sistema le schede', 'L\'IA riordina i "Lo sapevi che…" già scritti, senza aggiungere fatti nuovi.'],
            ['ir-riordina', '🧹', 'Riordina i brani', 'Doppioni, genere, anno e decennio dei brani, con l\'ordine per anno.'],
            ['ir-bio', '🎤', 'Biografie degli artisti', 'Crea le schede degli artisti mancanti e ne scrive la biografia.'],
            ['ir-controlla-artisti', '🩺', 'Controlla le biografie', 'Trova le biografie che parlano di un altro artista e le sistema (con tasto per annullare).'],
            ['ir-c2412', '✅', 'Pulizia del controllo 24/12', 'Doppioni e bozze vuote trovati nel controllo del 24/12 da mettere nel Cestino, e le due canzoni Rock al posto degli album.'],
            ['ir-pulizia', '🧽', 'Pulizia prima del lancio', 'Toglie le cose di prova (articoli, commenti, cuori, statistiche) prima di aprire il sito.'],
        ]],
        'ir-contenuti' => ['icon' => '🌟', 'name' => 'Contenuti del sito', 'sub' => 'Le altre cose che si vedono sul sito oltre ai brani.', 'items' => [
            ['ir-google', '🔎', 'Farsi trovare su Google', 'Colleghi il sito a Google Search Console e controlli che Google possa leggere tutte le pagine.'],
            ['edit.php?post_type=ir_artista', '🎤', 'Artisti', 'Tutte le schede degli artisti.'],
            ['ir-art-cal', '⭐', 'Artista del giorno', 'La scaletta degli artisti in Home, giorno per giorno: solo quelli scelti da te.'],
            ['ir-bdg', '🎧', 'Il brano del giorno', 'La scaletta dei brani scelti da te per la Home (uno al giorno, mai a caso) e le scelte per una data.'],
            ['edit.php?post_type=ir_pillola', '📼', 'Pillole del passato', 'Le pillole di Amarcord.'],
            ['ir-live-raccolte', '🎉', 'Raccolte Live Party', 'I pulsanti delle raccolte (nome, copertina, descrizione).'],
        ]],
    ];
}
/** Voci che restano nel menu, in quest'ordine (le cartelle vanno dove c'è il loro nome). */
function ir_mo_order() {
    return ['infinite-rhythms', 'edit.php?post_type=ir_brano', 'post-new.php?post_type=ir_brano', 'ir-youtube', 'ir-sistema', 'ir-contenuti', 'edit-comments.php', 'ir-impostazioni', 'ir-aggiornamenti'];
}
/** Slug dello strumento → slug della sua cartella. */
function ir_mo_parent_of($slug) {
    foreach (ir_mo_groups() as $g => $grp) foreach ($grp['items'] as $it) if ($it[0] === $slug) return $g;
    return '';
}
function ir_mo_url($slug) { return strpos($slug, '.php') !== false ? admin_url($slug) : admin_url('admin.php?page=' . $slug); }

/* le 3 pagine-cartella */
add_action('admin_menu', function () {
    foreach (ir_mo_groups() as $g => $grp)
        add_submenu_page('infinite-rhythms', $grp['name'], $grp['icon'] . ' ' . $grp['name'], 'edit_posts', $g, function () use ($g) { ir_mo_hub_page($g); });
}, 40);

/* tolgo dal menu gli strumenti che stanno in una cartella e metto in ordine il resto.
   Si fa in admin_head (subito prima di disegnare il menu) e NON in admin_menu: WordPress controlla il permesso di aprire una pagina
   guardando il menu, quindi togliendole prima gli strumenti darebbero "Non hai il permesso di accedere a questa pagina". */
add_action('admin_head', function () {
    global $submenu;
    if (empty($submenu['infinite-rhythms'])) return;
    $keep = []; $order = ir_mo_order();
    foreach ($submenu['infinite-rhythms'] as $it) if (ir_mo_parent_of($it[2]) === '') $keep[] = $it;
    $rank = function ($slug) use ($order) { foreach ($order as $i => $o) if (strpos($slug, $o) === 0) return $i; return 50; };
    // ordine stabile: a parità di posto resta l'ordine di prima (le voci nuove sconosciute vanno prima di Impostazioni)
    foreach ($keep as $i => &$it) { $r = $rank($it[2]); if ($r === 50) $r = array_search('ir-impostazioni', $order, true) - 0.5; $it['_r'] = [$r, $i]; }
    unset($it);
    usort($keep, function ($a, $b) { return $a['_r'][0] == $b['_r'][0] ? $a['_r'][1] - $b['_r'][1] : ($a['_r'][0] < $b['_r'][0] ? -1 : 1); });
    foreach ($keep as &$it) unset($it['_r']);
    unset($it);
    $submenu['infinite-rhythms'] = array_values($keep);
}, 1);

/* dentro uno strumento, nel menu resta evidenziata la sua cartella */
add_filter('submenu_file', function ($file, $parent) {
    global $plugin_page, $typenow, $pagenow;
    $slug = $plugin_page ?: (($pagenow === 'edit.php' || $pagenow === 'post-new.php' || $pagenow === 'post.php') && $typenow ? 'edit.php?post_type=' . $typenow : '');
    $g = $slug ? ir_mo_parent_of($slug) : '';
    return $g ?: $file;
}, 20, 2);
add_filter('parent_file', function ($pf) {
    global $plugin_page, $typenow;
    if (($plugin_page && ir_mo_parent_of($plugin_page)) || ($typenow && ir_mo_parent_of('edit.php?post_type=' . $typenow))) return 'infinite-rhythms';
    return $pf;
}, 20);

/* in cima a ogni strumento: "← Torna a …" (comodo dal telefono) */
add_action('all_admin_notices', function () {
    global $plugin_page, $typenow, $pagenow;
    $slug = $plugin_page ?: ($pagenow === 'edit.php' && $typenow ? 'edit.php?post_type=' . $typenow : '');
    $g = $slug ? ir_mo_parent_of($slug) : ''; if (!$g) return;
    $grp = ir_mo_groups()[$g];
    echo '<p class="ir-mo-back"><a href="' . esc_url(ir_mo_url($g)) . '">← Torna a ' . esc_html($grp['icon'] . ' ' . $grp['name']) . '</a></p>';
});

/** Gli strumenti della cartella che l'utente può aprire. */
function ir_mo_allowed($slug) {
    foreach ((array) ($GLOBALS['ir_mo_all'] ?? []) as $it) if ($it[2] === $slug) return current_user_can($it[1]);
    return false; // strumento non presente in questa versione
}
/* mi segno tutte le voci (con il permesso richiesto) prima di toglierle dal menu */
add_action('admin_menu', function () { global $submenu; $GLOBALS['ir_mo_all'] = $submenu['infinite-rhythms'] ?? []; }, 4999);

function ir_mo_card($slug, $icon, $name, $sub, $group = '') {
    return '<a class="ir-mo-card" href="' . esc_url(ir_mo_url($slug)) . '" data-q="' . esc_attr(mb_strtolower($name . ' ' . $sub . ' ' . $group)) . '">'
        . '<span class="ir-mo-i">' . $icon . '</span><span class="ir-mo-t"><b>' . esc_html($name) . '</b><small>' . esc_html($sub) . '</small></span></a>';
}
function ir_mo_hub_page($g) {
    $grp = ir_mo_groups()[$g] ?? null; if (!$grp) return;
    echo '<div class="wrap ir-mo"><h1>' . $grp['icon'] . ' ' . esc_html($grp['name']) . '</h1><p class="ir-mo-sub">' . esc_html($grp['sub']) . '</p><div class="ir-mo-list">';
    foreach ($grp['items'] as $it) if (ir_mo_allowed($it[0])) echo ir_mo_card($it[0], $it[1], $it[2], $it[3]);
    echo '</div></div>';
    ir_mo_css();
}
/** Riquadro "Cerca uno strumento" + tutte le cartelle, per la Panoramica. */
function ir_mo_finder() {
    echo '<div class="ir-mo ir-mo-find"><h2>🔎 Cerca uno strumento</h2><input type="search" id="irMoQ" placeholder="Scrivi una parola: playlist, video, IA, artista…" autocomplete="off">'
        . '<p id="irMoNone" hidden>Nessuno strumento con questa parola.</p>';
    foreach (ir_mo_groups() as $g => $grp) {
        $cards = ''; foreach ($grp['items'] as $it) if (ir_mo_allowed($it[0])) $cards .= ir_mo_card($it[0], $it[1], $it[2], $it[3], $grp['name']);
        if ($cards === '') continue;
        echo '<div class="ir-mo-grp"><h3><a href="' . esc_url(ir_mo_url($g)) . '">' . $grp['icon'] . ' ' . esc_html($grp['name']) . '</a></h3><div class="ir-mo-list">' . $cards . '</div></div>';
    }
    echo '</div>';
    ir_mo_css();
    ?>
    <script>(function(){var q=document.getElementById('irMoQ');if(!q)return;q.addEventListener('input',function(){var v=q.value.trim().toLowerCase(),n=0;
      document.querySelectorAll('.ir-mo-find .ir-mo-grp').forEach(function(g){var k=0;g.querySelectorAll('.ir-mo-card').forEach(function(c){var ok=!v||c.dataset.q.indexOf(v)>-1;c.hidden=!ok;if(ok)k++;});g.hidden=!k;n+=k;});
      document.getElementById('irMoNone').hidden=n>0;});})();</script>
    <?php
}
function ir_mo_css() {
    static $done = false; if ($done) return; $done = true; ?>
    <style>
      .ir-mo-sub{font-size:14px;margin-top:-4px;max-width:760px}
      .ir-mo-list{display:grid;grid-template-columns:repeat(auto-fill,minmax(300px,1fr));gap:10px;max-width:1300px;margin-top:12px}
      .ir-mo-card{display:flex;align-items:flex-start;gap:12px;background:#14111c;color:#e9e4f5;border-radius:8px;padding:14px 16px;border-left:6px solid #ff2a8a;text-decoration:none;min-width:0}
      .ir-mo-card:hover,.ir-mo-card:focus{background:#221b30;color:#fff}
      .ir-mo-card[hidden],.ir-mo-grp[hidden],.ir-mo [hidden]{display:none!important}
      .ir-mo-i{font-size:24px;line-height:1}
      .ir-mo-t{display:flex;flex-direction:column;gap:4px;min-width:0}
      .ir-mo-t b{font-size:15px;color:#fff}
      .ir-mo-t small{font-size:13px;color:#b9b2cf;line-height:1.4}
      .ir-mo-find{max-width:1300px;margin-top:26px}
      .ir-mo-find h2{margin-bottom:8px}
      .ir-mo-find input[type=search]{width:100%;max-width:520px;font-size:16px;padding:8px 12px}
      .ir-mo-grp h3{margin:18px 0 0}.ir-mo-grp h3 a{text-decoration:none}
      .ir-mo-back{margin:10px 0 0}.ir-mo-back a{font-weight:600;text-decoration:none}
      @media (max-width:760px){.ir-mo-list{grid-template-columns:1fr}.ir-mo-card{padding:12px 14px}}
    </style>
    <?php
}
/* il CSS del "← Torna a" serve anche negli strumenti */
add_action('admin_head', function () { echo '<style>.ir-mo-back{margin:10px 0 0}.ir-mo-back a{font-weight:600;text-decoration:none}</style>'; });
