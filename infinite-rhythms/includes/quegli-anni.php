<?php
/* =====================================================================
   HOME: "TUTTO DI QUEGLI ANNI" (4.26.199, solo temi dalla 4.26.203)
   Sei riquadri subito sotto le cassette: TV, cinema, personaggi, oggetti, giochi e "anno per anno".
   Andrea (22/12/2026): niente nomi di singole voci o persone, immagini sempre ritagliate con lo sfondo trasparente,
   niente "Autori delle foto" sotto i riquadri (i crediti CC BY stanno nella pagina Privacy, punto 6).
   ===================================================================== */
if (!defined('ABSPATH')) exit;

/** Riquadro => [colore, tema dell'Enciclopop (ir_diz_temi), immagine ritagliata in assets/]. */
function ir_qa_defs() {
    return [
        'tv'     => ['#e0559b', 'tv', 'fuga/tv.webp'],
        'cinema' => ['#e2453c', 'cinema', 'img/qa-cinema.webp'],
        'pers'   => ['#6f8fe8', 'storia', 'img/qa-personaggi.webp'],
        'ogg'    => ['#e0a040', 'oggetti', 'fuga/tape.webp'],
        'gio'    => ['#3fd0c9', 'giochi', 'fuga/c64.webp'],
    ];
}

function ir_qa_section() {
    $s = ir_settings(); $dz = (string) ($s['diz_url'] ?? ''); $tiles = '';
    $tile = function ($k, $c, $url, $pic) use (&$tiles) {
        $tiles .= '<a class="ir-qa-t" href="' . esc_url($url) . '" style="--q:' . esc_attr($c) . '" data-snd="click"><span class="ir-qa-p" aria-hidden="true">' . $pic . '</span><b>' . ir_t('h_qa_' . $k) . '</b></a>';
    };
    if ($dz !== '') foreach (ir_qa_defs() as $k => $d)
        $tile($k, $d[0], add_query_arg('tema', $d[1], $dz), '<img src="' . esc_url(IR_URL . 'assets/' . $d[2] . '?v=' . IR_VER) . '" alt="" loading="lazy" decoding="async">');
    if ((string) ($s['anni_url'] ?? '') !== '' && function_exists('ir_anni_url')) {
        $y = 1965 + ((int) floor(current_time('timestamp') / 86400) * 7) % 35; // 1965–1999, ogni giorno un anno diverso
        $tile('anno', '#8fbf8a', ir_anni_url($y), '<span class="ir-qa-y">' . $y . '</span>');
    }
    if ($tiles === '') return '';
    return '<div class="ir-qa">' . $tiles . '</div><p class="ir-intro ir-qa-i">' . ir_t('h_qa_i') . '</p>';
}

/** Crediti delle immagini della finestra, per la pagina Privacy (le foto CC BY 2.0 li richiedono). */
function ir_qa_credits_html() {
    $f = 'https://www.flickr.com/photos/'; $o = [];
    foreach ([['televisore', 'Mike', $f . 'mccaffry/3946202379'], ['pellicole', 'popturf.com', $f . 'popturfdotcom/7851708528'], ['microfono', 'Robert Couse-Baker', $f . '29233640@N07/6962251308'], ['musicassetta', 'stuart.childs', $f . 'stuartchilds/13844562214/']] as $c)
        $o[] = esc_html($c[0]) . ' di <a href="' . esc_url($c[2]) . '" target="_blank" rel="noopener nofollow">' . esc_html($c[1]) . '</a>';
    return '<p>Immagini di “Tutto di quegli anni” in Home: ' . implode(', ', $o) . ' (licenza <a href="https://creativecommons.org/licenses/by/2.0/deed.it" target="_blank" rel="noopener nofollow">CC BY 2.0</a>, ritagliate e ritoccate nella luce); computer di <a href="https://commons.wikimedia.org/wiki/File:Commodore-64-Computer-FL.jpg" target="_blank" rel="noopener nofollow">Evan-Amos</a> (pubblico dominio).</p>';
}
