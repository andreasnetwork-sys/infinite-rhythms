<?php
/**
 * 4.26.231 — Pulizia del controllo del 24/12/2026 (chiesta da Andrea: "cancellali tu").
 * Un pannello con i doppioni e le bozze vuote da mettere nel Cestino (mai eliminati per sempre)
 * e le due schede Rock che erano album, da trasformare nella canzone scelta da Andrea.
 * Prima di toccare un brano controlla che il titolo sia ancora quello atteso: se è cambiato o è già nel Cestino, lo salta.
 */
if (!defined('ABSPATH')) exit;

function ir_c2412_trash() {
    // [ID, titolo atteso, cosa resta sul sito]
    return [
        [6867, 'Te amare', 'resta Te Amaré con il "Lo sapevi che…"'],
        [6872, 'Es Tu Mirada', 'resta quello del 2016 con il "Lo sapevi che…"'],
        [7112, 'Sonido Bestial', 'resta quello con il "Lo sapevi che…"'],
        [6579, 'Engaño de amor', 'resta quello del 2013'],
        [6581, 'Ella Quiere Que Le Den', 'resta quello del 1997'],
        [6582, 'Volvere', 'resta quello del 1996'],
        [5736, 'Todo Tiene Su Final', 'resta quello di Willie Colón e Héctor Lavoe'],
        [2354, 'Tartarughe Ninja alla riscossa', 'resta quello del 1989'],
        [2638, 'Magica magica Emy', 'resta Magica Magica Emi'],
        [2315, 'Daltanius', 'resta Daltanious di Rino Martinez e Superobots, la sigla italiana originale (Wikipedia)', 'dalta'],
        [2331, 'Daltanious', 'è la sigla italiana originale (Wikipedia): spunta questa SOLO se vuoi tenere l\'altra', 'dalta', 'off'],
        [5102, 'Vecchio frack', 'bozza vuota senza pagina'],
        [5591, 'Last Resort', 'bozza vuota senza pagina'],
        [5616, 'Paint It, Black', 'bozza vuota senza pagina'],
        [5671, "Se m' innamoro", 'bozza vuota senza pagina'],
        [5679, 'Come Monna Lisa', 'bozza vuota senza pagina'],
        [5754, 'Yo No Se Mañana', 'bozza vuota senza pagina'],
        [5784, 'Ahora quien', 'bozza vuota senza pagina'],
        [6661, 'La notte', 'bozza vuota senza pagina'],
        [6663, 'Ragazza Magica', 'bozza vuota senza pagina'],
    ];
}
function ir_c2412_rock() {
    // [ID, nuovo titolo, artista, anno, Lo sapevi che…, fonti, titolo atteso adesso]
    return [
        [3048, 'Children of the Grave', 'Black Sabbath', 1971, '## La storia
Children of the Grave è uno dei brani dell\'album Master of Reality dei Black Sabbath, uscito nel 1971. L\'hanno scritto tutti e quattro i membri del gruppo: Ozzy Osbourne, Tony Iommi, Geezer Butler e Bill Ward, con la produzione di Rodger Bain.
È un pezzo contro la guerra, che continua il discorso iniziato con War Pigs ed Electric Funeral nell\'album precedente, Paranoid.
## Curiosità
- Nell\'agosto del 1971 è uscito anche come **singolo**, con Solitude sul lato B: la versione del 45 giri dura circa un minuto e mezzo meno di quella dell\'album.
- Nel 1993 i **White Zombie** ne hanno fatto una cover per il disco tributo Nativity in Black.
- Si può suonare nel videogioco **Guitar Hero: Warriors of Rock** (2010).
- Nel 2025 i **Lamb of God** l\'hanno suonata al concerto d\'addio dei Black Sabbath, Back to the Beginning.
Fonte: Wikipedia – Children of the Grave (CC BY-SA), testo rielaborato.', 'Wikipedia – Children of the Grave (controllo 24/12/2026)', 'Master of Reality'],
        [3222, 'Seek & Destroy', 'Metallica', 1983, '## La storia
Seek & Destroy è il nono brano di Kill \'Em All, il primo album dei Metallica, uscito il 25 luglio 1983. L\'hanno scritto James Hetfield e Lars Ulrich ed è stata la prima canzone che il gruppo ha registrato in uno studio vero, a Rochester, nello stato di New York.
Prima ancora era già comparsa nella cassetta demo No Life \'til Leather, che girava tra i fan prima del contratto discografico.
## Curiosità
- Lars Ulrich ha raccontato che l\'ispirazione principale è stata **Dead Reckoning** dei Diamond Head.
- È tra le canzoni che i Metallica suonano di più dal vivo: a ottobre 2024 l\'avevano eseguita più di **1.600 volte**, spesso come pezzo di chiusura dei concerti.
- Kirk Hammett si è scusato per una nota un po\' stonata nell\'assolo del disco.
- La squadra di hockey **San Jose Sharks** la usa per entrare in campo dal 2013.
Fonte: Wikipedia – Seek & Destroy (CC BY-SA), testo rielaborato.', 'Wikipedia – Seek & Destroy (controllo 24/12/2026)', 'Kill Em All'],
    ];
}
/** Stato di ogni voce: 'ok' (si può fare), 'fatto', 'diverso' (titolo cambiato), 'manca'. */
/** Il brano che resta sul sito al posto di quello da cestinare (per confrontare i video). */
function ir_c2412_keep() {
    return [6867 => 6588, 6872 => 5779, 7112 => 5699, 6579 => 5766, 6581 => 5787, 6582 => 5738, 5736 => 5703, 2354 => 2426, 2638 => 2567, 2315 => 2331, 2331 => 2315];
}
function ir_c2412_vlink($id, $txt) {
    $y = (string) get_post_meta($id, '_ir_youtube', true);
    return $y !== '' ? ' <a href="https://www.youtube.com/watch?v=' . esc_attr($y) . '" target="_blank" rel="noopener">▶ ' . esc_html($txt) . '</a>' : '';
}
function ir_c2412_state($id, $want, $done_title = '') {
    $p = get_post($id);
    if (!$p || $p->post_type !== 'ir_brano') return 'manca';
    if ($p->post_status === 'trash') return 'fatto';
    $t = html_entity_decode($p->post_title, ENT_QUOTES, 'UTF-8');
    if ($done_title !== '' && ir_norm($t) === ir_norm($done_title)) return 'fatto';
    // le maiuscole automatiche o una piccola modifica non contano: confronto "normalizzato"
    return ir_norm($t) === ir_norm($want) ? 'ok' : 'diverso';
}
function ir_c2412_pending() {
    foreach (ir_c2412_trash() as $r) if (empty($r[4]) && ir_c2412_state($r[0], $r[1]) === 'ok') return true;
    foreach (ir_c2412_rock() as $r) if (ir_c2412_state($r[0], $r[6], $r[1]) === 'ok') return true;
    return false;
}

add_action('admin_menu', function () {
    add_submenu_page('infinite-rhythms', 'Pulizia del controllo 24/12', '✅ Pulizia del controllo 24/12', 'edit_posts', 'ir-c2412', 'ir_c2412_page');
}, 30);

add_action('admin_notices', function () {
    if (!current_user_can('edit_posts') || get_option('ir_c2412_done')) return;
    $s = function_exists('get_current_screen') ? get_current_screen() : null;
    if (!$s || (strpos((string) $s->id, 'infinite-rhythms') === false && strpos((string) $s->id, 'ir_brano') === false && $s->id !== 'dashboard')) return;
    if (isset($_GET['page']) && $_GET['page'] === 'ir-c2412') return;
    if (!ir_c2412_pending()) { update_option('ir_c2412_done', 1, false); return; }
    echo '<div class="notice notice-info"><p>✅ <strong>Controllo del 24/12:</strong> doppioni, bozze vuote e le due canzoni Rock sono pronti. <a class="button button-primary" href="' . esc_url(admin_url('admin.php?page=ir-c2412')) . '">Apri e conferma</a></p></div>';
});

function ir_c2412_page() {
    if (!current_user_can('edit_posts')) return;
    echo '<div class="wrap"><h1>✅ Pulizia del controllo 24/12</h1>';
    if (isset($_POST['ir_c2412']) && check_admin_referer('ir_c2412')) {
        $ok = array_map('intval', (array) ($_POST['ids'] ?? []));
        $n = 0; $m = 0;
        $grp = [];
        foreach (ir_c2412_trash() as $r) {
            if (!in_array($r[0], $ok, true) || ir_c2412_state($r[0], $r[1]) !== 'ok') continue;
            // dei due Daltanius ne resta sempre uno: se li spunti entrambi, il secondo non si tocca
            $g = $r[3] ?? ''; if ($g !== '') { if (isset($grp[$g])) continue; $grp[$g] = 1; }
            if (wp_trash_post($r[0])) $n++;
        }
        $plan = ['items' => []]; $sel = [];
        foreach (ir_c2412_rock() as $r) {
            if (!in_array($r[0], $ok, true) || ir_c2412_state($r[0], $r[6], $r[1]) !== 'ok') continue;
            $sel[] = count($plan['items']);
            $plan['items'][] = ['type' => 'edit', 'id' => $r[0], 'set' => ['titolo' => $r[1], 'artista' => $r[2], 'anno' => $r[3], 'cur' => $r[4], 'fonti' => $r[5]]];
        }
        if ($plan['items'] && function_exists('ir_imp_apply')) { ir_imp_apply($plan, $sel); $m = count($sel); }
        if (!ir_c2412_pending()) update_option('ir_c2412_done', 1, false);
        echo '<div class="notice notice-success"><p>Fatto: <strong>' . $n . '</strong> brani messi nel Cestino e <strong>' . $m . '</strong> schede Rock trasformate nella canzone. Se ti serve riavere un brano, lo ripristini da Brani → Cestino.</p></div>';
    }
    echo '<p>Sono le cose decise dopo il controllo completo del 24/12. Togli la spunta a quello che vuoi tenere. I brani vanno nel <strong>Cestino</strong>, non vengono cancellati per sempre: puoi ripristinarli quando vuoi. Prima di toccarli controllo che il titolo sia ancora quello: se nel frattempo l\'hai cambiato, il brano viene saltato.</p>';
    echo '<form method="post">'; wp_nonce_field('ir_c2412');
    $lab = ['ok' => '', 'fatto' => '✓ già fatto', 'diverso' => '⚠ titolo cambiato, lo salto', 'manca' => 'non c\'è più'];
    $row = function ($id, $title, $note, $st, $on = true) use ($lab) {
        $art = (string) get_post_meta($id, '_ir_artista', true);
        echo '<label style="display:block;padding:8px 0;border-bottom:1px solid #ddd">';
        if ($st === 'ok') echo '<input type="checkbox" name="ids[]" value="' . (int) $id . '"' . ($on ? ' checked' : '') . '> ';
        $k = ir_c2412_keep()[$id] ?? 0;
        $vl = ir_c2412_vlink($id, 'video di questo') . ($k ? ir_c2412_vlink($k, 'video di quello che resta') : '');
        echo '<strong>' . esc_html($title) . '</strong>' . ($art !== '' ? ' – ' . esc_html($art) : '') . ' · anno ' . (int) get_post_meta($id, '_ir_anno', true) . '<br><small>' . esc_html($note) . ($lab[$st] ? ' · <em>' . esc_html($lab[$st]) . '</em>' : '') . '</small>' . ($vl ? '<br><small>' . $vl . '</small>' : '') . '</label>';
    };
    echo '<h2>🗑️ Nel Cestino</h2>';
    foreach (ir_c2412_trash() as $r) $row($r[0], $r[1], $r[2], ir_c2412_state($r[0], $r[1]), empty($r[4]));
    echo '<h2>🎸 Rock: da album a canzone</h2>';
    foreach (ir_c2412_rock() as $r) $row($r[0], $r[6] . ' → ' . $r[1], 'diventa ' . $r[1] . ' (' . $r[3] . ') con un nuovo "Lo sapevi che…". Il video resta quello di adesso: controlla che sia proprio questa canzone.', ir_c2412_state($r[0], $r[6], $r[1]));
    echo '<p><button class="button button-primary button-hero" name="ir_c2412" value="1">Conferma le voci spuntate</button></p></form></div>';
}
