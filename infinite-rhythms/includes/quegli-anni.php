<?php
/* =====================================================================
   HOME: "TUTTO DI QUEGLI ANNI" (4.26.199)
   Sei riquadri subito sotto le cassette: TV, cinema, personaggi, oggetti, giochi e "anno per anno".
   Ogni giorno mostrano una voce diversa dell'Enciclopop e un anno diverso di Amarcord.
   Si vede solo quello che esiste davvero: se una voce è stata tolta dall'Enciclopop si passa alla successiva.
   ===================================================================== */
if (!defined('ABSPATH')) exit;

/** Le voci che girano, per tema: parola dell'Enciclopop => [nome breve per il riquadro, foto in assets/fuga ('' = la foto della voce)]. */
function ir_qa_defs() {
    $tv = []; foreach (['Drive In', 'Happy Days', 'Portobello', 'Supercar', 'Bim Bum Bam', 'Rischiatutto', 'Hazzard', 'Carosello', 'Twin Peaks', 'Sandokan', 'Televideo', 'X-Files', 'Discoring', 'Fantaghirò'] as $w) $tv[$w] = [$w, 'tv'];
    $ph = function ($a) { $o = []; foreach ($a as $w => $n) $o[$w] = [$n, '']; return $o; };
    return [
        'tv' => ['#e0559b', $tv],
        'cinema' => ['#e2453c', $ph(['Sophia Loren' => 'Sophia Loren', 'Alberto Sordi' => 'Alberto Sordi', 'Harrison Ford' => 'Harrison Ford', 'Massimo Troisi' => 'Troisi', 'Marcello Mastroianni' => 'Mastroianni', 'Totò' => 'Totò', 'Carlo Verdone' => 'Carlo Verdone', 'Anna Magnani' => 'Anna Magnani', 'Sean Connery' => 'Sean Connery', 'Nino Manfredi' => 'Manfredi', 'Vittorio Gassman' => 'Gassman'])],
        'pers' => ['#6f8fe8', $ph(['Diego Armando Maradona' => 'Maradona', 'Lady Diana' => 'Lady Diana', 'Ayrton Senna' => 'Ayrton Senna', 'Sandro Pertini' => 'Pertini', 'Muhammad Ali' => 'Muhammad Ali', 'Pietro Mennea' => 'Mennea', 'Andy Warhol' => 'Andy Warhol', 'Pelé' => 'Pelé', 'Marco Pantani' => 'Marco Pantani', 'Niki Lauda' => 'Niki Lauda', 'Alberto Tomba' => 'Alberto Tomba', 'Adriano Panatta' => 'Panatta', 'Roberto Baggio' => 'Roberto Baggio'])],
        'ogg' => ['#e0a040', ['Polaroid' => ['Polaroid', 'pola'], 'Musicassetta' => ['Musicassetta', 'tape'], 'Telefono bigrigio SIP' => ['Il telefono SIP', 'phone'], 'La penna e la cassetta' => ['Penna e cassetta', 'tape']]],
        'gio' => ['#3fd0c9', ['Cubo di Rubik' => ['Cubo di Rubik', 'cube'], 'Commodore 64' => ['Commodore 64', 'c64']]],
    ];
}
/** Autori delle foto ritagliate (gli stessi del gioco "Fuga dagli anni '80"). */
function ir_qa_cred($img) {
    $n = ['tv' => 'Televisore', 'pola' => 'Polaroid', 'tape' => 'Musicassetta', 'phone' => 'Telefono', 'cube' => 'Cubo di Rubik', 'c64' => 'Commodore 64'][$img] ?? '';
    if ($n !== '' && function_exists('ir_fuga_credits')) foreach (ir_fuga_credits() as $c) if ($c[0] === $n) return [$img === 'c64' ? 'Evan-Amos' : $c[1] . ' (CC BY 2.0, ritagliata)', $c[2]];
    return null;
}

function ir_qa_section() {
    $s = ir_settings(); $dz = (string) ($s['diz_url'] ?? ''); $day = (int) floor(current_time('timestamp') / 86400);
    $tiles = ''; $cred = [];
    $tile = function ($k, $c, $url, $pic, $name, $cls = '') use (&$tiles) {
        $tiles .= '<a class="ir-qa-t' . $cls . '" href="' . esc_url($url) . '" style="--q:' . esc_attr($c) . '" data-snd="click"><span class="ir-qa-p" aria-hidden="true">' . $pic . '</span><b>' . ir_t('h_qa_' . $k) . '</b><small>' . esc_html($name) . '</small></a>';
    };
    if ($dz !== '') {
        $have = []; foreach (ir_diz_parse($s['dizionario']) as $e) $have[ir_diz_key($e['w'])] = $e['w'];
        foreach (ir_qa_defs() as $k => $def) {
            $ws = array_keys($def[1]); $n = count($ws);
            for ($i = 0; $i < $n; $i++) {
                $w = $ws[($day + $i) % $n]; list($name, $img) = $def[1][$w]; $key = ir_diz_key($w);
                if (!isset($have[$key])) continue;
                if ($img !== '') {
                    $pic = '<img src="' . esc_url(IR_URL . 'assets/fuga/' . $img . '.webp?v=' . IR_VER) . '" alt="" loading="lazy" decoding="async">';
                    $cr = ir_qa_cred($img);
                } else {
                    $ft = ir_diz_foto($w); if (!$ft) continue;
                    $u = str_replace('/960px-', '/330px-', $ft['url']); // miniatura Wikimedia più leggera (misura standard)
                    $pic = '<img class="is-ph" src="' . esc_url($u) . '" alt="" loading="lazy" decoding="async" referrerpolicy="no-referrer" onerror="this.hidden=true;this.nextElementSibling.hidden=false"><i class="ir-qa-ic" hidden>' . ir_diz_icon($w) . '</i>'; // se la foto non arriva, il disegno della voce
                    $cr = $ft['cred'] !== '' ? [str_replace(' · Wikimedia Commons', '', $ft['cred']), $ft['src']] : null;
                }
                $tile($k, $def[0], $dz . '#diz-' . sanitize_title($have[$key]), $pic, $name);
                if ($cr) $cred[$cr[0]] = $cr[1] !== '' ? '<a href="' . esc_url($cr[1]) . '" target="_blank" rel="noopener nofollow">' . esc_html($cr[0]) . '</a>' : esc_html($cr[0]);
                break;
            }
        }
    }
    if ((string) ($s['anni_url'] ?? '') !== '' && function_exists('ir_anni_url')) {
        $y = 1965 + ($day * 7) % 35; // 1965–1999, ogni giorno un anno lontano da quello di ieri
        $tile('anno', '#8fbf8a', ir_anni_url($y), '<span class="ir-qa-y">' . $y . '</span>', ir_t('h_qa_anno_s'), ' is-year');
    }
    if ($tiles === '') return '';
    return '<div class="ir-qa">' . $tiles . '</div><p class="ir-intro ir-qa-i">' . ir_t('h_qa_i') . '</p>'
        . ($cred ? '<details class="ir-qa-cr"><summary>Autori delle foto</summary>' . implode('<br>', $cred) . '</details>' : '');
}
