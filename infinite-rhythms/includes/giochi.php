<?php
/* =====================================================================
   4.26.16 — PAGINA GIOCHI  →  shortcode [infinite_rhythms_giochi]
   Quiz a 3 livelli (Facile, Medio, Difficile), 5–20 domande scelte da chi gioca, generi (anche Cartoni) e decenni.
   Tipi di domanda: chi canta, anno, numero uno sì/no, numero uno di un anno, quale prima, biografia, curiosità, cartone dalla trama.
   Aiuti (50:50, +10 secondi, salta), combo, classifica per livello (settimana + di sempre), campioni della settimana in Home
   con il "brano del campione". Tempo e punti decisi dal server. Pannello: Impostazioni → Barra in basso → 🎮 Giochi.
   ===================================================================== */
if (!defined('ABSPATH')) exit;

add_shortcode('infinite_rhythms_giochi', function () { return ir_render_giochi(); });

/** Crea la pagina "Giochi" una volta sola e ne salva l'indirizzo. */
add_action('init', function () {
    if (get_option('ir_v42615_done')) return;
    update_option('ir_v42615_done', 1, true);
    $wp = get_page_by_path('giochi');
    if (!$wp) {
        $tpl = '';
        $s0 = get_option('ir_settings', []);
        if (is_array($s0) && !empty($s0['diz_url'])) { $rid = url_to_postid($s0['diz_url']); if ($rid) $tpl = (string) get_post_meta($rid, '_wp_page_template', true); }
        $id = wp_insert_post(['post_type' => 'page', 'post_status' => 'publish', 'post_title' => 'Giochi', 'post_name' => 'giochi',
            'post_content' => '<!-- wp:shortcode -->[infinite_rhythms_giochi]<!-- /wp:shortcode -->']);
        if ($id && !is_wp_error($id)) { if ($tpl && $tpl !== 'default') update_post_meta($id, '_wp_page_template', $tpl); $wp = get_post($id); }
    }
    $s = get_option('ir_settings', []); $s = is_array($s) ? $s : [];
    if ($wp && empty($s['giochi_url'])) $s['giochi_url'] = get_permalink($wp);
    update_option('ir_settings', $s);
}, 20);

/* ---------- livelli ---------- */
function ir_gq_levels() {
    $s = ir_settings();
    return [
        'facile'    => ['l' => 'Facile',    'sec' => (int) $s['gq_sec1'], 'x' => 1,   'c' => '#2bff6e', 'types' => ['artist' => 1]],
        'medio'     => ['l' => 'Medio',     'sec' => (int) $s['gq_sec2'], 'x' => 1.5, 'c' => '#ffd600', 'types' => ['artist' => 1, 'year' => 1]],
        'difficile' => ['l' => 'Difficile', 'sec' => (int) $s['gq_sec3'], 'x' => 2,   'c' => '#ff3b5c', 'types' => ['artist' => 2, 'year' => 2, 'n1yn' => 1, 'n1year' => 1, 'older' => 1, 'bio' => 1, 'cur' => 2]],
    ];
}
function ir_gq_lv($k) { $L = ir_gq_levels(); return isset($L[$k]) ? $k : 'facile'; }

/* ---------- aiuti per i testi ---------- */
function ir_gq_norm($s) {
    $s = remove_accents(mb_strtolower(html_entity_decode((string) $s, ENT_QUOTES, 'UTF-8')));
    $s = preg_replace('~\s+(feat\.?|ft\.?|featuring|con|with|&|and|e|x|vs\.?)\s+.*$~u', '', $s);
    $s = preg_replace('~^the\s+~', '', $s);
    return trim(preg_replace('~[^a-z0-9]+~', ' ', $s));
}
function ir_gq_key($a, $t) { return ir_gq_norm($a) . '|' . preg_replace('~[^a-z0-9]~', '', remove_accents(mb_strtolower(preg_replace('~[\(\[].*?[\)\]]~', '', html_entity_decode((string) $t, ENT_QUOTES, 'UTF-8'))))); }
/** Pagina "capo" di un genere (Dance '80 → Dance), per i pulsanti di scelta. */
function ir_gq_group($g) {
    $p = ir_page($g); $k = $g; $n = 0;
    while ($p && !empty($p['parent']) && ($pp = ir_page($p['parent'])) && ($pp['tipo'] ?? '') === 'genere' && $n++ < 5) { $k = $p['parent']; $p = $pp; }
    return [$k, $p ? (string) $p['nome'] : $g, $p ? (string) $p['color'] : '#ff2a8a'];
}
function ir_gq_is_cartoni($gk, $gl = '') { return stripos($gk . ' ' . $gl, 'cartoni') !== false; }
function ir_gq_dec($y) {
    $y = (int) $y; if ($y < 1900) return '';
    if ($y < 1970) return '60'; if ($y < 1980) return '70'; if ($y < 1990) return '80'; if ($y < 2000) return '90'; return '2000';
}
function ir_gq_dec_label($d) { return $d === '2000' ? 'Anni 2000' : 'Anni ’' . $d; }
/** Toglie dal testo i nomi che darebbero la risposta. */
function ir_gq_mask($txt, $words) {
    foreach ($words as $w) {
        $w = trim((string) $w); if (mb_strlen($w) < 3) continue;
        $txt = preg_replace('~(?<![\p{L}\p{N}])' . preg_quote($w, '~') . '(?![\p{L}\p{N}])~iu', '▇▇▇', $txt);
    }
    return preg_replace('~(▇▇▇[\s’\']*){2,}~u', '▇▇▇ ', $txt);
}
function ir_gq_name_words($s) {
    $s = html_entity_decode((string) $s, ENT_QUOTES, 'UTF-8');
    $w = [$s, preg_replace('~^the\s+~i', '', $s), preg_replace('~[\(\[].*?[\)\]]~', '', $s)];
    foreach (preg_split('~[\s,&/\-–]+~u', $s) as $x) if (mb_strlen($x) >= 4 && !in_array(mb_strtolower($x), ['band', 'with', 'feat', 'della', 'delle', 'dello', 'degli', 'love', 'your', 'this', 'that', 'what', 'quando', 'come'], true)) $w[] = $x;
    usort($w, function ($a, $b) { return mb_strlen($b) <=> mb_strlen($a); });
    return array_unique($w);
}
function ir_gq_plain($html) { return trim(preg_replace('~\s+~u', ' ', html_entity_decode(wp_strip_all_tags(str_replace(['</li>', '</p>', '<br>', '<br/>', '<br />', '</h3>', '</h4>'], ["\n", "\n", "\n", "\n", "\n", "\n", "\n"], (string) $html)), ENT_QUOTES, 'UTF-8'))); }
/** Frasi utilizzabili di un testo (curiosità o biografia). */
function ir_gq_bits($html, $max = 6) {
    $html = (string) $html; $bits = [];
    if (preg_match_all('~<li[^>]*>(.*?)</li>~is', $html, $m)) foreach ($m[1] as $x) $bits[] = $x;
    if (preg_match_all('~<p[^>]*>(.*?)</p>~is', $html, $m)) foreach ($m[1] as $x) $bits = array_merge($bits, preg_split('~(?<=[.!?])\s+(?=\p{Lu})~u', $x));
    if (!$bits) $bits = preg_split('~(?<=[.!?])\s+(?=\p{Lu})|\n+~u', $html);
    $out = [];
    foreach ($bits as $b) {
        $b = trim(preg_replace('~\s+~u', ' ', html_entity_decode(wp_strip_all_tags($b), ENT_QUOTES, 'UTF-8')));
        $len = mb_strlen($b);
        if ($len >= 50 && $len <= 260) $out[] = $b;
        if (count($out) >= $max) break;
    }
    return $out;
}

/* ---------- dati ---------- */
/** Brani usabili: con video, titolo e artista. */
function ir_gq_pool() {
    static $pool = null;
    if ($pool !== null) return $pool;
    $pool = [];
    foreach (ir_get_tracks() as $t) {
        if (trim($t['a']) === '' || trim($t['t']) === '' || strlen((string) $t['id']) !== 11) continue;
        list($gk, $gl, $gc) = ir_gq_group($t['g']);
        $pool[] = ['p' => (int) $t['p'], 'id' => $t['id'], 't' => $t['t'], 'v' => $t['v'], 'a' => trim($t['a']), 'y' => (int) $t['y'], 'g' => $t['g'], 'gk' => $gk, 'gl' => $gl, 'gc' => $gc,
            'd' => ir_gq_dec($t['y']), 'n' => ir_gq_norm($t['a']), 'k' => ir_gq_key($t['a'], $t['t']), 'c' => (string) $t['c'], 'cart' => ir_gq_is_cartoni($gk, $gl)];
    }
    return $pool;
}
/** Numeri uno di Amarcord: [chiave artista|titolo => anno] e [anno => [voci]] (solo gli anni che hanno la classifica). */
function ir_gq_n1() {
    static $r = null;
    if ($r !== null) return $r;
    $set = []; $by = [];
    if (function_exists('ir_anni_info') && function_exists('ir_anni_chart')) {
        $s = ir_settings();
        for ($y = (int) $s['anni_da']; $y <= (int) $s['anni_a']; $y++) {
            $i = ir_anni_info($y); if (trim((string) $i['hp']) === '') continue;
            foreach (ir_anni_chart($i['hp'], $i['hp_fmt']) as $e) { $k = ir_gq_key($e['a'], $e['t']); $set[$k] = $set[$k] ?? $y; $by[$y][] = ['a' => $e['a'], 't' => $e['t'], 'k' => $k]; }
        }
    }
    return $r = ['set' => $set, 'by' => $by];
}
/** Artisti con biografia pubblicata: [norm => ['n' => nome, 'b' => testo, 'al' => alias]]. */
function ir_gq_bios() {
    static $b = null;
    if ($b !== null) return $b;
    $b = [];
    foreach (get_posts(['post_type' => 'ir_artista', 'post_status' => 'publish', 'numberposts' => 400, 'orderby' => 'rand']) as $p) {
        $txt = (string) $p->post_content; if (mb_strlen(wp_strip_all_tags($txt)) < 120) continue;
        $al = array_filter(array_map('trim', explode(',', (string) get_post_meta($p->ID, '_ir_alias', true))));
        $b[ir_gq_norm($p->post_title)] = ['n' => html_entity_decode(get_the_title($p), ENT_QUOTES, 'UTF-8'), 'b' => $txt, 'al' => $al];
    }
    return $b;
}
/** Pulsanti di scelta: generi e decenni con abbastanza brani. */
function ir_gq_filters() {
    $g = []; $d = [];
    foreach (ir_gq_pool() as $t) {
        if (!isset($g[$t['gk']])) $g[$t['gk']] = ['k' => $t['gk'], 'l' => $t['gl'], 'c' => $t['gc'], 'n' => 0];
        $g[$t['gk']]['n']++;
        if ($t['d'] !== '') $d[$t['d']] = ($d[$t['d']] ?? 0) + 1;
    }
    $g = array_values(array_filter($g, function ($x) { return $x['n'] >= 12; }));
    $dd = [];
    foreach (['60', '70', '80', '90', '2000'] as $k) if (($d[$k] ?? 0) >= 12) $dd[] = ['k' => $k, 'l' => ir_gq_dec_label($k)];
    return ['g' => $g, 'd' => $dd];
}

/* ---------- creazione delle domande ---------- */
function ir_gq_line($t) { return '«' . $t['t'] . ($t['v'] !== '' ? ' (' . $t['v'] . ')' : '') . '» – ' . $t['a']; }
function ir_gq_pub($t) { return $t ? ['id' => $t['id'], 't' => $t['t'], 'v' => $t['v'], 'a' => $t['a'], 'y' => $t['y'] ? (string) $t['y'] : '', 'g' => $t['g'], 'p' => $t['p']] : null; }
/** 3 artisti sbagliati: stesso genere e anni vicini, poi stesso genere, poi tutti. */
function ir_gq_wrong_artists($t, $all) {
    $tiers = [[], [], []];
    foreach ($all as $o) {
        if ($o['n'] === '' || $o['n'] === $t['n'] || strpos($o['n'], $t['n']) !== false || strpos($t['n'], $o['n']) !== false) continue;
        $near = $t['y'] && $o['y'] && abs($o['y'] - $t['y']) <= 8;
        $tiers[$o['gk'] === $t['gk'] ? ($near ? 0 : 1) : 2][] = $o;
    }
    $wrong = []; $wn = [];
    foreach ($tiers as $tier) {
        shuffle($tier);
        foreach ($tier as $o) {
            if (isset($wn[$o['n']])) continue;
            foreach (array_keys($wn) as $x) if (strpos($x, $o['n']) !== false || strpos($o['n'], $x) !== false) continue 2;
            $wn[$o['n']] = 1; $wrong[] = $o['a'];
            if (count($wrong) >= 3) return $wrong;
        }
    }
    return $wrong;
}
function ir_gq_opts($right, $wrong) { $o = $wrong; $o[] = $right; shuffle($o); return [$o, array_search($right, $o, true)]; }

/** Prova a creare una domanda del tipo indicato. $used = brani già usati. */
function ir_gq_make($type, $pool, $all, &$used, &$usedA) {
    $free = array_values(array_filter($pool, function ($t) use ($used) { return !isset($used[$t['p']]); }));
    if (!$free) return null;
    shuffle($free);
    $n1 = ir_gq_n1();
    switch ($type) {
        case 'artist':
            foreach ($free as $t) {
                if (isset($usedA[$t['n']])) continue;
                $w = ir_gq_wrong_artists($t, $all); if (count($w) < 3) continue;
                list($o, $ok) = ir_gq_opts($t['a'], $w);
                $used[$t['p']] = 1; $usedA[$t['n']] = 1;
                return ['ty' => 'artist', 'ask' => $t['cart'] ? 'Chi canta la sigla di questo cartone?' : 'Chi canta questa canzone?', 'big' => '«' . $t['t'] . '»', 'small' => $t['gl'] . ($t['y'] ? ' · ' . $t['y'] : ''), 'o' => $o, 'ok' => $ok, 'tr' => $t, 'rev' => ''];
            }
            return null;
        case 'year':
            foreach ($free as $t) {
                if ($t['y'] < 1950) continue;
                $ys = []; $off = [-5, -4, -3, -2, -1, 1, 2, 3, 4, 5]; shuffle($off);
                foreach ($off as $d) { $yy = $t['y'] + $d; if ($yy >= 1950 && $yy <= (int) date('Y')) $ys[] = (string) $yy; if (count($ys) >= 3) break; }
                if (count($ys) < 3) continue;
                list($o, $ok) = ir_gq_opts((string) $t['y'], $ys);
                $used[$t['p']] = 1;
                return ['ty' => 'year', 'ask' => 'In che anno è uscita?', 'big' => '«' . $t['t'] . '»', 'small' => $t['a'], 'o' => $o, 'ok' => $ok, 'tr' => $t, 'rev' => ''];
            }
            return null;
        case 'n1yn':
            if (!$n1['set']) return null;
            $yes = []; $no = [];
            foreach ($free as $t) { if (isset($n1['set'][$t['k']])) $yes[] = $t; elseif (isset($n1['by'][$t['y']])) $no[] = $t; }
            $want = mt_rand(0, 1) && $yes ? 'yes' : ($no ? 'no' : ($yes ? 'yes' : ''));
            if ($want === '') return null;
            $t = $want === 'yes' ? $yes[0] : $no[0];
            $used[$t['p']] = 1;
            return ['ty' => 'n1yn', 'ask' => 'È arrivata al n.1 della classifica italiana?', 'big' => '«' . $t['t'] . '»', 'small' => $t['a'] . ' · ' . $t['y'], 'o' => ['Sì', 'No'], 'ok' => $want === 'yes' ? 0 : 1, 'tr' => $t,
                'rev' => $want === 'yes' ? 'Fu n.1 in Italia nel ' . $n1['set'][$t['k']] . '.' : 'Non arrivò in vetta alla classifica italiana.'];
        case 'n1year':
            if (!$n1['set']) return null;
            foreach ($free as $t) {
                if (!isset($n1['set'][$t['k']])) continue;
                $y = $n1['set'][$t['k']]; $w = [];
                $cand = array_values(array_filter($all, function ($o) use ($t, $y, $n1) { return $o['p'] !== $t['p'] && $o['y'] && abs($o['y'] - $y) <= 2 && !isset($n1['set'][$o['k']]) && $o['n'] !== $t['n']; }));
                shuffle($cand);
                foreach ($cand as $o) { $l = ir_gq_line($o); if (!in_array($l, $w, true)) $w[] = $l; if (count($w) >= 3) break; }
                if (count($w) < 3) continue;
                list($o, $ok) = ir_gq_opts(ir_gq_line($t), $w);
                $used[$t['p']] = 1;
                return ['ty' => 'n1year', 'ask' => 'Quale di queste è arrivata al n.1 in Italia nel ' . $y . '?', 'big' => '', 'small' => '', 'o' => $o, 'ok' => $ok, 'tr' => $t, 'rev' => ''];
            }
            return null;
        case 'older':
            foreach ($free as $a) {
                if (!$a['y']) continue;
                foreach ($free as $b) {
                    if ($b['p'] === $a['p'] || !$b['y'] || abs($a['y'] - $b['y']) < 3 || $a['n'] === $b['n']) continue;
                    $first = $a['y'] < $b['y'] ? $a : $b;
                    $o = [ir_gq_line($a), ir_gq_line($b)];
                    $used[$a['p']] = 1; $used[$b['p']] = 1;
                    return ['ty' => 'older', 'ask' => 'Quale è uscita prima?', 'big' => '', 'small' => '', 'o' => $o, 'ok' => $first === $a ? 0 : 1, 'tr' => $first,
                        'rev' => '«' . $a['t'] . '» è del ' . $a['y'] . ', «' . $b['t'] . '» del ' . $b['y'] . '.'];
                }
            }
            return null;
        case 'bio':
            $bios = ir_gq_bios(); if (count($bios) < 4) return null;
            foreach ($free as $t) {
                if (isset($usedA[$t['n']]) || !isset($bios[$t['n']])) continue;
                $bi = $bios[$t['n']];
                $words = array_merge(ir_gq_name_words($bi['n']), ir_gq_name_words($t['a']));
                foreach ($bi['al'] as $al) $words = array_merge($words, ir_gq_name_words($al));
                $bits = ir_gq_bits($bi['b'], 5); shuffle($bits); $snip = '';
                foreach ($bits as $x) { $m = ir_gq_mask($x, $words); if (mb_substr_count($m, '▇▇▇') <= 3) { $snip = $m; break; } }
                if ($snip === '') continue;
                $w = []; $wn = [];
                $others = array_keys($bios); shuffle($others);
                $same = array_values(array_unique(array_map(function ($o) { return $o['n']; }, array_filter($all, function ($o) use ($t) { return $o['gk'] === $t['gk']; }))));
                usort($others, function ($x, $y) use ($same) { return (int) in_array($y, $same, true) <=> (int) in_array($x, $same, true); });
                foreach ($others as $k) { if ($k === $t['n'] || strpos($k, $t['n']) !== false || strpos($t['n'], $k) !== false) continue; $w[] = $bios[$k]['n']; if (count($w) >= 3) break; }
                if (count($w) < 3) continue;
                list($o, $ok) = ir_gq_opts($bi['n'], $w);
                $used[$t['p']] = 1; $usedA[$t['n']] = 1;
                return ['ty' => 'bio', 'ask' => 'Di chi parla questa biografia?', 'big' => '', 'small' => '', 'snip' => $snip, 'o' => $o, 'ok' => $ok, 'tr' => $t, 'rev' => ''];
            }
            return null;
        case 'cur':
            foreach ($free as $t) {
                if (trim($t['c']) === '') continue;
                $words = array_merge(ir_gq_name_words($t['t']), ir_gq_name_words($t['a']));
                $bits = ir_gq_bits($t['c'], 8); shuffle($bits); $snip = '';
                foreach ($bits as $x) { $m = ir_gq_mask($x, $words); if (mb_substr_count($m, '▇▇▇') <= 3 && mb_strlen(str_replace('▇▇▇', '', $m)) >= 40) { $snip = $m; break; } }
                if ($snip === '') continue;
                $same = array_values(array_filter($all, function ($o) use ($t) { return $o['gk'] === $t['gk'] && $o['p'] !== $t['p'] && $o['k'] !== $t['k']; }));
                shuffle($same); $w = [];
                foreach ($same as $o) { $l = $t['cart'] ? $o['t'] : ir_gq_line($o); if (!in_array($l, $w, true) && $l !== ($t['cart'] ? $t['t'] : ir_gq_line($t))) $w[] = $l; if (count($w) >= 3) break; }
                if (count($w) < 3) continue;
                list($o, $ok) = ir_gq_opts($t['cart'] ? $t['t'] : ir_gq_line($t), $w);
                $used[$t['p']] = 1;
                return ['ty' => 'cur', 'ask' => $t['cart'] ? 'Da quale cartone viene questa storia?' : 'A quale canzone si riferisce questa curiosità?', 'big' => '', 'small' => '', 'snip' => $snip, 'o' => $o, 'ok' => $ok, 'tr' => $t, 'rev' => ''];
            }
            return null;
    }
    return null;
}

/* ---------- parole vietate nei nomi ---------- */
/* Parole "forti": bloccate ovunque compaiano. Parole "deboli": solo come inizio di una parola corta (così "Magnifica" o "Nazionale" passano). */
function ir_gq_bad_words() {
    $strong = 'cazz,minchi,merd,stronz,puttan,zoccol,vaffancul,fancul,coglion,pompin,ricchion,porcodio,diocan,hitler,nigg,fuck,cunt,whore';
    $weak = 'troia,figa,fica,frocio,froci,negro,negri,bastard,madonn,culo,sega,segaiol,pene,vagin,nazi,duce,isis,shit,bitch,dick,cock,pussy,fag,slut,porn,sex,sesso,rape,stupr,kill,uccid,ammazz,mafia,droga,coca,eroina,' . (string) (ir_settings()['gq_bad'] ?? '');
    $f = function ($l) { return array_values(array_unique(array_filter(array_map(function ($x) { return preg_replace('~[^a-z]~', '', strtr(remove_accents(mb_strtolower(trim($x))), ['k' => 'c', 'j' => 'i', 'y' => 'i'])); }, preg_split('~[,\n]+~', $l)), function ($x) { return strlen($x) >= 3; }))); };
    return ['s' => $f($strong), 'w' => $f($weak)];
}
/** Restituisce il nome pulito oppure '' se non va bene. */
function ir_gq_clean_nick($n) {
    $n = trim(preg_replace('~\s+~u', ' ', wp_strip_all_tags((string) $n)));
    $n = preg_replace('~[^\p{L}\p{N} ._\'-]~u', '', $n);
    if (mb_strlen($n) < 2 || mb_strlen($n) > 16) return '';
    if (preg_match('~(https?|www|\.com|\.it|\.net)~i', $n)) return '';
    $map = ['0' => 'o', '1' => 'i', '3' => 'e', '4' => 'a', '5' => 's', '7' => 't', '$' => 's', '@' => 'a', 'k' => 'c', 'j' => 'i', 'y' => 'i'];
    $flat = strtr(remove_accents(mb_strtolower($n)), $map);
    $tight = preg_replace('~[^a-z]~', '', $flat);
    $tokens = array_filter(preg_split('~[^a-z]+~', $flat));
    foreach (preg_split('~(?<=\p{Ll})(?=\p{Lu})~u', $n) as $part) $tokens[] = preg_replace('~[^a-z]~', '', strtr(remove_accents(mb_strtolower($part)), $map));
    $bad = ir_gq_bad_words();
    foreach ($bad['s'] as $w) if (strpos($tight, $w) !== false) return '';
    foreach ($bad['w'] as $w) foreach ($tokens as $t) if ($t !== '' && strpos($t, $w) === 0 && strlen($t) <= strlen($w) + 3) return '';
    return $n;
}

/* ---------- partita ---------- */
function ir_gq_state($gid) {
    if (!preg_match('~^[a-z0-9]{20}$~', (string) $gid)) return null;
    $st = get_transient('ir_gq_' . $gid);
    return is_array($st) ? $st : null;
}
function ir_gq_put($gid, $st) { set_transient('ir_gq_' . $gid, $st, HOUR_IN_SECONDS); }
function ir_gq_public_q($st, $i) {
    $q = $st['q'][$i];
    return ['i' => $i, 'tot' => count($st['q']), 'ty' => $q['ty'], 'ask' => $q['ask'], 'big' => $q['big'], 'small' => $q['small'], 'snip' => $q['snip'] ?? '', 'o' => $q['o'], 'sec' => $st['sec'],
        'gc' => $q['tr']['gc'] ?? '', 'combo' => (int) $st['streak'], 'help' => $st['help']];
}
function ir_gq_send($ok, $data) { nocache_headers(); $ok ? wp_send_json_success($data) : wp_send_json_error($data); }

add_action('wp_ajax_ir_gq_start', 'ir_gq_start');
add_action('wp_ajax_nopriv_ir_gq_start', 'ir_gq_start');
function ir_gq_start() {
    $rl = 'ir_gq_rl_' . substr(md5(wp_salt('nonce') . ($_SERVER['REMOTE_ADDR'] ?? '')), 0, 16); // codice anonimo e temporaneo, nessun indirizzo salvato
    $c = (int) get_transient($rl);
    if ($c >= 40) ir_gq_send(false, ['msg' => 'Hai giocato tantissimo! Fai una pausa di qualche minuto e riprova.']);
    set_transient($rl, $c + 1, 15 * MINUTE_IN_SECONDS);

    $L = ir_gq_levels(); $lv = ir_gq_lv(sanitize_key($_POST['lv'] ?? 'facile')); $LV = $L[$lv];
    $n = (int) ($_POST['n'] ?? 10); if (!in_array($n, [5, 10, 15, 20], true)) $n = 10;
    $fg = sanitize_key($_POST['g'] ?? ''); $fd = preg_replace('~[^0-9]~', '', (string) ($_POST['d'] ?? ''));
    $all = ir_gq_pool();
    $pool = array_values(array_filter($all, function ($t) use ($fg, $fd) { return ($fg === '' || $t['gk'] === $fg) && ($fd === '' || $t['d'] === $fd); }));
    if (count($pool) < 6) ir_gq_send(false, ['msg' => 'Con questa scelta ci sono troppo poche canzoni: prova “Tutti”.']);
    // scaletta dei tipi: pesi del livello, mai lo stesso tipo 3 volte di fila
    $types = []; foreach ($LV['types'] as $ty => $w) for ($k = 0; $k < $w; $k++) $types[] = $ty;
    $qs = []; $used = []; $usedA = []; $fails = 0; $last = [];
    while (count($qs) < $n && $fails < 60) {
        $ty = $types[array_rand($types)];
        if (count($LV['types']) > 1 && count($last) >= 2 && $last[0] === $ty && $last[1] === $ty) { $fails++; continue; }
        $q = ir_gq_make($ty, $pool, $all, $used, $usedA);
        if (!$q && $ty !== 'artist') $q = ir_gq_make('artist', $pool, $all, $used, $usedA);
        if (!$q && $ty !== 'year' && isset($LV['types']['year'])) $q = ir_gq_make('year', $pool, $all, $used, $usedA);
        if (!$q) { $fails++; continue; }
        $qs[] = $q; array_unshift($last, $q['ty']); $last = array_slice($last, 0, 2);
    }
    if (count($qs) < min(5, $n)) ir_gq_send(false, ['msg' => 'Non riesco a preparare abbastanza domande con questa scelta: prova “Tutti”.']);
    $lab = [];
    if ($fg !== '') foreach (ir_gq_filters()['g'] as $x) if ($x['k'] === $fg) $lab[] = $x['l'];
    if ($fd !== '') $lab[] = ir_gq_dec_label($fd);
    $gid = strtolower(wp_generate_password(20, false, false));
    $st = ['q' => $qs, 'i' => 0, 'served' => microtime(true), 'shown' => [], 'ans' => [], 'pts' => 0, 'ok' => 0, 'streak' => 0, 'maxc' => 0, 'lv' => $lv, 'x' => $LV['x'], 'sec' => $LV['sec'],
        'help' => ['h50' => 1, 'h10' => 1, 'hskip' => 1], 'bonus' => [], 'hide' => [], 'f' => $lab ? implode(' · ', $lab) : 'Tutti', 'fg' => $fg, 'fd' => $fd, 'saved' => false, 'end' => false, 'eid' => ''];
    ir_gq_put($gid, $st);
    ir_gq_send(true, ['gid' => $gid, 'lv' => $lv, 'n' => count($qs)]); // la prima domanda arriva dopo il conto alla rovescia (ir_gq_q)
}

add_action('wp_ajax_ir_gq_q', 'ir_gq_q');
add_action('wp_ajax_nopriv_ir_gq_q', 'ir_gq_q');
function ir_gq_q() {
    $gid = (string) ($_POST['gid'] ?? ''); $st = ir_gq_state($gid);
    if (!$st) ir_gq_send(false, ['msg' => 'La partita è scaduta: ricominciamo!', 'gone' => 1]);
    $i = (int) $st['i'];
    if ($i >= count($st['q'])) ir_gq_send(false, ['msg' => 'Partita finita.']);
    if (empty($st['shown'][$i])) { $st['served'] = microtime(true); $st['shown'][$i] = 1; ir_gq_put($gid, $st); } // chiedere di nuovo la stessa domanda non fa ripartire il tempo
    ir_gq_send(true, ['q' => ir_gq_public_q($st, $i)]);
}

/** Chiude una domanda (risposta, tempo scaduto o salto) e prepara la risposta per il telefono. */
function ir_gq_close_q($gid, &$st, $c, $skip = false) {
    $i = (int) $st['i']; $q = $st['q'][$i];
    $sec = max(5, (int) $st['sec']) + (int) ($st['bonus'][$i] ?? 0);
    $el = microtime(true) - (float) $st['served'];
    $right = !$skip && $c === (int) $q['ok'] && $el <= $sec + 3; // 3 secondi di tolleranza per la rete lenta
    $base = 0; $combo = false;
    if ($right) {
        $st['streak']++; $st['maxc'] = max($st['maxc'], $st['streak']);
        $base = 50 + (int) round(50 * max(0, min(1, ($sec - max(0, $el - 1.5)) / $sec)));
        $combo = $st['streak'] >= 3;
    } elseif (!$skip) $st['streak'] = 0;
    $pts = $right ? (int) round($base * $st['x'] * ($combo ? 2 : 1)) : 0;
    $st['ans'][$i] = ['c' => $c, 'pts' => $pts, 'skip' => $skip ? 1 : 0];
    $st['pts'] += $pts; if ($right) $st['ok']++;
    $st['i'] = $i + 1; $st['shown'][$i] = 1;
    $out = ['right' => $right ? 1 : 0, 'skip' => $skip ? 1 : 0, 'ok' => (int) $q['ok'], 'okt' => $q['o'][$q['ok']], 'pts' => $pts, 'base' => $base, 'x' => $st['x'], 'combo' => $combo ? 1 : 0, 'streak' => (int) $st['streak'],
        'tot' => $st['pts'], 'good' => $st['ok'], 'late' => (!$skip && $c === (int) $q['ok'] && !$right) ? 1 : 0, 'rev' => $q['rev'], 'track' => ir_gq_pub($q['tr']), 'end' => 0];
    if ($st['i'] >= count($st['q'])) {
        $st['end'] = true;
        $unused = array_sum($st['help']);
        $bonus = (int) round($unused * 50 * $st['x']);
        $st['pts'] += $bonus;
        // 4.26.245: con += restavano 'end' => 0 e i punti senza bonus: la partita non arrivava mai al punteggio finale
        $out = ['end' => 1, 'bonus' => $bonus, 'unused' => $unused, 'tot' => $st['pts'], 'n' => count($st['q']), 'maxc' => (int) $st['maxc'], 'lv' => $st['lv'], 'f' => $st['f'], 'fg' => $st['fg'], 'fd' => $st['fd'],
            'cart' => ($st['fg'] !== '' && ir_gq_is_cartoni($st['fg'])) ? 1 : 0, 'helps' => 3 - $unused] + $out;
    }
    ir_gq_put($gid, $st);
    return $out;
}

add_action('wp_ajax_ir_gq_ans', 'ir_gq_ans');
add_action('wp_ajax_nopriv_ir_gq_ans', 'ir_gq_ans');
function ir_gq_ans() {
    $gid = (string) ($_POST['gid'] ?? ''); $st = ir_gq_state($gid);
    if (!$st) ir_gq_send(false, ['msg' => 'La partita è scaduta: ricominciamo!', 'gone' => 1]);
    if ((int) ($_POST['i'] ?? -1) !== (int) $st['i'] || $st['i'] >= count($st['q'])) ir_gq_send(false, ['msg' => 'Risposta fuori tempo.']);
    ir_gq_send(true, ir_gq_close_q($gid, $st, (int) ($_POST['c'] ?? -1)));
}

add_action('wp_ajax_ir_gq_help', 'ir_gq_help');
add_action('wp_ajax_nopriv_ir_gq_help', 'ir_gq_help');
function ir_gq_help() {
    $gid = (string) ($_POST['gid'] ?? ''); $st = ir_gq_state($gid);
    if (!$st) ir_gq_send(false, ['msg' => 'La partita è scaduta.', 'gone' => 1]);
    $h = sanitize_key($_POST['h'] ?? ''); $i = (int) $st['i'];
    if ((int) ($_POST['i'] ?? -1) !== $i || $i >= count($st['q']) || empty($st['help'][$h])) ir_gq_send(false, ['msg' => 'Aiuto già usato.']);
    $q = $st['q'][$i];
    if ($h === 'h50') {
        if (count($q['o']) < 4) ir_gq_send(false, ['msg' => 'Il 50:50 serve solo con quattro risposte.']);
        $w = array_values(array_diff(array_keys($q['o']), [(int) $q['ok']])); shuffle($w);
        $st['help'][$h] = 0; ir_gq_put($gid, $st);
        ir_gq_send(true, ['hide' => array_slice($w, 0, 2), 'help' => $st['help']]);
    }
    if ($h === 'h10') {
        $st['bonus'][$i] = 10; $st['help'][$h] = 0; ir_gq_put($gid, $st);
        $left = max(0, (int) $st['sec'] + 10 - (microtime(true) - (float) $st['served']));
        ir_gq_send(true, ['left' => round($left, 1), 'sec' => (int) $st['sec'] + 10, 'help' => $st['help']]);
    }
    if ($h === 'hskip') {
        $st['help'][$h] = 0;
        $out = ir_gq_close_q($gid, $st, -1, true); $out['help'] = $st['help'];
        ir_gq_send(true, $out);
    }
    ir_gq_send(false, ['msg' => 'Aiuto sconosciuto.']);
}

/* ---------- giocatori (4.26.17): nome riservato al telefono, grado e cassette salvati sul sito ---------- */
function ir_gq_ach_ids() { return ['prima', 'tutto', 'combo5', 'combo10', 'diff', 'lampo', 'noaiuti', 'maratona', 'fedele', 'podio', 'd60', 'd70', 'd80', 'd90', 'd2000', 'cartoni']; }
function ir_gq_ranks() { return [0, 2000, 6000, 15000, 30000, 60000]; }
function ir_gq_rank($tot) { $r = 0; foreach (ir_gq_ranks() as $k => $v) if ($tot >= $v) $r = $k; return $r; }
function ir_gq_rank_name($r) { return str_replace('*', '', (string) (ir_texts()['gq_r' . ($r + 1)] ?? '')); }
function ir_gq_regions() { return ['Abruzzo', 'Basilicata', 'Calabria', 'Campania', 'Emilia-Romagna', 'Friuli-Venezia Giulia', 'Lazio', 'Liguria', 'Lombardia', 'Marche', 'Molise', 'Piemonte', 'Puglia', 'Sardegna', 'Sicilia', 'Toscana', 'Trentino-Alto Adige', 'Umbria', 'Valle d’Aosta', 'Veneto', 'Dall’estero']; }
function ir_gq_reg_clean($r) { $r = trim(wp_unslash((string) $r)); return in_array($r, ir_gq_regions(), true) ? $r : ''; }
function ir_gq_players() { $p = get_option('ir_gq_players', []); return is_array($p) ? $p : []; }
function ir_gq_players_put($p) { update_option('ir_gq_players', $p, false); }
function ir_gq_nk($n) { return preg_replace('~[^a-z0-9]~', '', remove_accents(mb_strtolower((string) $n))); }
function ir_gq_hash($s) { return hash('sha256', (string) $s . '|' . wp_salt('auth')); }
function ir_gq_by_key($P, $key) { if (!preg_match('~^[A-Za-z0-9]{24}$~', (string) $key)) return ''; $h = ir_gq_hash($key); foreach ($P as $pid => $x) if (hash_equals((string) $x['h'], $h)) return (string) $pid; return ''; }
function ir_gq_by_nick($P, $nick) { $nk = ir_gq_nk($nick); if ($nk === '') return ''; foreach ($P as $pid => $x) if ($x['nk'] === $nk) return (string) $pid; return ''; }
function ir_gq_code() { $a = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789'; $c = ''; for ($i = 0; $i < 8; $i++) $c .= $a[random_int(0, strlen($a) - 1)]; return $c; }
function ir_gq_profile($x) {
    return ['n' => $x['n'], 'reg' => (string) ($x['reg'] ?? ''), 'tot' => (int) $x['tot'], 'games' => (int) $x['games'], 'ach' => array_keys((array) $x['ach']), 'rec' => (array) $x['rec'], 'r' => ir_gq_rank((int) $x['tot'])];
}
/** Unisce i dati del telefono (cassette, record) a quelli del giocatore. */
function ir_gq_merge_local(&$x, $local, $import_totals = false) {
    $l = is_array($local) ? $local : json_decode(wp_unslash((string) $local), true);
    if (!is_array($l)) return;
    foreach ((array) ($l['ach'] ?? []) as $id) if (in_array($id, ir_gq_ach_ids(), true) && empty($x['ach'][$id])) $x['ach'][$id] = time();
    foreach ((array) ($l['rec'] ?? []) as $lv => $v) if (isset(ir_gq_levels()[$lv])) $x['rec'][$lv] = max((int) ($x['rec'][$lv] ?? 0), min(9000, max(0, (int) $v))); // 4.26.120: una partita non supera ~8.300 punti
    if ($import_totals) { $x['tot'] = max((int) $x['tot'], min(30000, max(0, (int) ($l['tot'] ?? 0)))); $x['games'] = max((int) $x['games'], min(500, max(0, (int) ($l['games'] ?? 0)))); } // 4.26.120: tetto ai punti dichiarati dal telefono
}
/** Aggiunge la partita finita al giocatore (una volta sola per partita). */
function ir_gq_add_game(&$x, &$st) {
    if (!empty($st['synced']) || empty($st['end'])) return;
    $st['synced'] = 1;
    $x['tot'] = (int) $x['tot'] + (int) $st['pts']; $x['games'] = (int) $x['games'] + 1;
    $x['rec'][$st['lv']] = max((int) ($x['rec'][$st['lv']] ?? 0), (int) $st['pts']);
    $x['t'] = time();
}

add_action('wp_ajax_ir_gq_me', 'ir_gq_me');
add_action('wp_ajax_nopriv_ir_gq_me', 'ir_gq_me');
function ir_gq_me() {
    $P = ir_gq_players(); $pid = ir_gq_by_key($P, $_POST['key'] ?? '');
    if ($pid === '') ir_gq_send(false, ['msg' => 'Nessun giocatore.']);
    ir_gq_send(true, ['me' => ir_gq_profile($P[$pid])]);
}

add_action('wp_ajax_ir_gq_sync', 'ir_gq_sync');
add_action('wp_ajax_nopriv_ir_gq_sync', 'ir_gq_sync');
/** A fine partita (anche senza salvare in classifica) aggiorna grado, record e cassette del giocatore. */
function ir_gq_sync() {
    $gid = (string) ($_POST['gid'] ?? ''); $st = ir_gq_state($gid);
    $P = ir_gq_players(); $pid = ir_gq_by_key($P, $_POST['key'] ?? '');
    if ($pid === '' || !$st || empty($st['end'])) ir_gq_send(false, ['msg' => 'Niente da aggiornare.']);
    ir_gq_add_game($P[$pid], $st);
    ir_gq_merge_local($P[$pid], $_POST['local'] ?? '');
    ir_gq_players_put($P); ir_gq_put($gid, $st);
    ir_gq_send(true, ['me' => ir_gq_profile($P[$pid])]);
}

add_action('wp_ajax_ir_gq_recover', 'ir_gq_recover');
add_action('wp_ajax_nopriv_ir_gq_recover', 'ir_gq_recover');
/** Su un altro telefono: nome + codice di recupero → il nome torna tuo (con grado e cassette). */
function ir_gq_recover() {
    $rl = 'ir_gq_rc_' . substr(md5(wp_salt('nonce') . ($_SERVER['REMOTE_ADDR'] ?? '')), 0, 16);
    $c = (int) get_transient($rl);
    if ($c >= 8) ir_gq_send(false, ['msg' => 'Troppi tentativi: riprova tra un quarto d’ora.']);
    set_transient($rl, $c + 1, 15 * MINUTE_IN_SECONDS);
    $P = ir_gq_players(); $pid = ir_gq_by_nick($P, $_POST['nick'] ?? '');
    $code = strtoupper(preg_replace('~[^A-Za-z0-9]~', '', (string) ($_POST['code'] ?? '')));
    if ($pid === '' || $code === '' || !hash_equals((string) $P[$pid]['rc'], ir_gq_hash($code))) ir_gq_send(false, ['msg' => 'Nome o codice non giusti.']);
    $key = wp_generate_password(24, false, false);
    $P[$pid]['h'] = ir_gq_hash($key); $P[$pid]['t'] = time();
    ir_gq_merge_local($P[$pid], $_POST['local'] ?? '');
    ir_gq_players_put($P);
    ir_gq_send(true, ['key' => $key, 'me' => ir_gq_profile($P[$pid])]);
}

/* ---------- classifica ---------- */
function ir_gq_board_raw() {
    $b = get_option('ir_gq_board', []); $b = is_array($b) ? $b : [];
    foreach ($b as &$e) { if (empty($e['lv'])) $e['lv'] = 'facile'; $e['b'] = (int) ($e['b'] ?? 0); $e['pid'] = (string) ($e['pid'] ?? ''); } unset($e);
    return $b;
}
function ir_gq_week($ts = null) { return wp_date('o-W', $ts ?: time()); }
function ir_gq_sort(&$b) { usort($b, function ($x, $y) { return $y['s'] <=> $x['s'] ?: $x['t'] <=> $y['t']; }); }
/** Chi è il giocatore di una riga (le righe vecchie senza giocatore si riconoscono dal nome). */
function ir_gq_who($e) { return $e['pid'] !== '' ? 'p:' . $e['pid'] : 'n:' . ir_gq_nk($e['n']); }
/** Tiene, per ogni livello: i primi 100 di ognuna delle ultime 8 settimane + i primi 30 di sempre. */
function ir_gq_prune($b) {
    ir_gq_sort($b);
    $keep = []; $n = []; $wk = [];
    $weeks = []; for ($k = 0; $k < 8; $k++) $weeks[ir_gq_week(time() - $k * WEEK_IN_SECONDS)] = 1;
    foreach ($b as $e) {
        $lv = $e['lv']; $n[$lv] = ($n[$lv] ?? 0) + 1; $in = $n[$lv] <= 30;
        $kk = $lv . $e['w'];
        if (isset($weeks[$e['w']]) && ($wk[$kk] ?? 0) < 100) { $wk[$kk] = ($wk[$kk] ?? 0) + 1; $in = true; }
        if ($in) $keep[] = $e;
    }
    return $keep;
}
function ir_gq_track_by_p($p) {
    if (!$p) return null;
    foreach (ir_gq_pool() as $t) if ($t['p'] === (int) $p) return ir_gq_pub($t);
    return null;
}
/** Un nome = una riga sola: per ogni elenco resta il punteggio migliore di ogni giocatore. */
function ir_gq_board_view() {
    $b = ir_gq_board_raw(); ir_gq_sort($b); $P = ir_gq_players(); $na = count(ir_gq_ach_ids());
    $w = ir_gq_week(); $pw = ir_gq_week(time() - WEEK_IN_SECONDS);
    $pick = function ($e) use ($P, $na) {
        $x = $e['pid'] !== '' && isset($P[$e['pid']]) ? $P[$e['pid']] : null;
        return ['n' => $x ? $x['n'] : $e['n'], 's' => (int) $e['s'], 'f' => (string) ($e['f'] ?? ''), 'id' => (string) $e['id'],
            'rk' => $x ? ir_gq_rank_name(ir_gq_rank((int) $x['tot'])) : '', 'a' => $x ? count((array) $x['ach']) . '/' . $na : '', 'reg' => $x ? (string) ($x['reg'] ?? '') : ''];
    };
    $out = [];
    foreach (array_keys(ir_gq_levels()) as $lv) $out[$lv] = ['week' => [], 'all' => [], 'prev' => null];
    $seen = [];
    foreach ($b as $e) {
        $lv = $e['lv']; if (!isset($out[$lv])) continue; $who = ir_gq_who($e);
        if ($e['w'] === $w && count($out[$lv]['week']) < 10 && empty($seen[$lv . 'w' . $who])) { $seen[$lv . 'w' . $who] = 1; $out[$lv]['week'][] = $pick($e); }
        if (count($out[$lv]['all']) < 10 && empty($seen[$lv . 'a' . $who])) { $seen[$lv . 'a' . $who] = 1; $out[$lv]['all'][] = $pick($e); }
        if (!$out[$lv]['prev'] && $e['w'] === $pw) $out[$lv]['prev'] = $pick($e);
    }
    return $out;
}
/** Campioni per la Home: il primo di ogni livello questa settimana (se manca, quello della settimana scorsa). */
function ir_gq_champs() {
    $b = ir_gq_board_raw(); ir_gq_sort($b); $P = ir_gq_players();
    $w = ir_gq_week(); $pw = ir_gq_week(time() - WEEK_IN_SECONDS);
    $out = [];
    foreach (ir_gq_levels() as $lv => $LV) {
        $cur = null; $prev = null;
        foreach ($b as $e) { if ($e['lv'] !== $lv) continue; if (!$cur && $e['w'] === $w) $cur = $e; if (!$prev && $e['w'] === $pw) $prev = $e; }
        $e = $cur ?: $prev; if (!$e) continue;
        $x = $e['pid'] !== '' && isset($P[$e['pid']]) ? $P[$e['pid']] : null;
        $out[] = ['lv' => $lv, 'l' => $LV['l'], 'c' => $LV['c'], 'n' => $x ? $x['n'] : $e['n'], 's' => (int) $e['s'], 'f' => (string) ($e['f'] ?? ''), 'old' => $cur ? 0 : 1, 'tr' => ir_gq_track_by_p($e['b']),
            'rk' => $x ? ir_gq_rank_name(ir_gq_rank((int) $x['tot'])) : '', 'reg' => $x ? (string) ($x['reg'] ?? '') : ''];
    }
    return $out;
}

add_action('wp_ajax_ir_gq_board', 'ir_gq_board_ajax');
add_action('wp_ajax_nopriv_ir_gq_board', 'ir_gq_board_ajax');
function ir_gq_board_ajax() { ir_gq_send(true, ['b' => ir_gq_board_view(), 'champs' => ir_gq_champs()]); }

add_action('wp_ajax_ir_gq_save', 'ir_gq_save');
add_action('wp_ajax_nopriv_ir_gq_save', 'ir_gq_save');
function ir_gq_save() {
    $gid = (string) ($_POST['gid'] ?? ''); $st = ir_gq_state($gid);
    if (!$st || empty($st['end'])) ir_gq_send(false, ['msg' => 'Partita non trovata o non finita.']);
    if (!empty($st['saved'])) ir_gq_send(false, ['msg' => 'Punteggio già in classifica.']);
    $nick = ir_gq_clean_nick($_POST['nick'] ?? '');
    if ($nick === '') ir_gq_send(false, ['msg' => 'Questo nome non va bene: usa da 2 a 16 lettere o numeri, senza parolacce.', 'bad' => 1]);
    $P = ir_gq_players(); $pk = ir_gq_by_key($P, $_POST['key'] ?? ''); $pn = ir_gq_by_nick($P, $nick);
    if ($pn !== '' && $pn !== $pk) ir_gq_send(false, ['msg' => 'Questo nome è già di un altro giocatore. Se è tuo, premi “Ho già un nome” e usa il codice di recupero.', 'taken' => 1]);
    $out = []; $reg = ir_gq_reg_clean($_POST['reg'] ?? '');
    if ($pk === '') { // giocatore nuovo: il nome diventa suo
        $rn = 'ir_gq_np_' . substr(md5(wp_salt('nonce') . ($_SERVER['REMOTE_ADDR'] ?? '')), 0, 16); $cn = (int) get_transient($rn); // 4.26.120: niente iscrizioni a raffica
        if ($cn >= 6) ir_gq_send(false, ['msg' => 'Troppi nomi nuovi da questo telefono: riprova tra un’ora.']);
        set_transient($rn, $cn + 1, HOUR_IN_SECONDS);
        do { $pk = strtolower(wp_generate_password(10, false, false)); } while (isset($P[$pk]));
        $key = wp_generate_password(24, false, false); $code = ir_gq_code();
        $P[$pk] = ['n' => $nick, 'nk' => ir_gq_nk($nick), 'h' => ir_gq_hash($key), 'rc' => ir_gq_hash($code), 'reg' => $reg, 'tot' => 0, 'games' => 0, 'ach' => [], 'rec' => [], 't0' => time(), 't' => time()];
        ir_gq_merge_local($P[$pk], $_POST['local'] ?? '', true); // porta con sé i punti e le cassette già fatti su questo telefono (compresa questa partita)
        $st['synced'] = 1;
        $out['key'] = $key; $out['code'] = $code;
    } else {
        if ($P[$pk]['n'] !== $nick) { $P[$pk]['n'] = $nick; $P[$pk]['nk'] = ir_gq_nk($nick); } // ha cambiato nome: vale per tutte le sue righe
        if (isset($_POST['reg'])) $P[$pk]['reg'] = $reg;
        ir_gq_add_game($P[$pk], $st);
        ir_gq_merge_local($P[$pk], $_POST['local'] ?? '');
    }
    $P[$pk]['t'] = time();
    ir_gq_players_put($P);
    // una riga per giocatore, livello e settimana: resta il punteggio migliore
    $b = ir_gq_board_raw(); $w = ir_gq_week(); $e = null; $kept = false;
    foreach ($b as &$x) if ($x['pid'] === $pk && $x['lv'] === $st['lv'] && $x['w'] === $w) {
        if ((int) $st['pts'] > (int) $x['s']) { $x['s'] = (int) $st['pts']; $x['t'] = time(); $x['f'] = (string) $st['f']; $x['n'] = $nick; } else $kept = (int) $x['s'];
        $e = $x;
    } unset($x);
    if (!$e) { $e = ['id' => substr($gid, 0, 10), 'pid' => $pk, 'n' => $nick, 's' => (int) $st['pts'], 'w' => $w, 't' => time(), 'f' => (string) $st['f'], 'lv' => $st['lv'], 'b' => 0]; $b[] = $e; }
    foreach ($b as &$x) if ($x['pid'] === $pk) $x['n'] = $nick; unset($x);
    update_option('ir_gq_board', ir_gq_prune($b), false);
    $st['saved'] = true; $st['eid'] = $e['id']; ir_gq_put($gid, $st);
    $pos = ir_gq_pos($e['id']);
    $out += ['b' => ir_gq_board_view(), 'me' => $e['id'], 'pos' => $pos, 'lv' => $st['lv'], 'kept' => $kept, 'prof' => ir_gq_profile($P[$pk])];
    if ($pos === 1) { // primo della settimana: può scegliere il brano del campione tra le canzoni della partita
        $ch = []; $seen = [];
        foreach ($st['q'] as $k => $q) { $p = (int) $q['tr']['p']; if (isset($seen[$p])) continue; $seen[$p] = 1; $ch[] = ['k' => $k, 'line' => ir_gq_line($q['tr'])]; }
        $out['pick'] = $ch;
    }
    ir_gq_send(true, $out);
}
function ir_gq_pos($id) {
    $b = ir_gq_board_raw(); $me = null; foreach ($b as $x) if ($x['id'] === $id) $me = $x;
    if (!$me) return 0;
    $b = array_values(array_filter($b, function ($x) use ($me) { return $x['w'] === $me['w'] && $x['lv'] === $me['lv']; }));
    ir_gq_sort($b); $seen = []; $pos = 0;
    foreach ($b as $x) { $who = ir_gq_who($x); if (isset($seen[$who])) continue; $seen[$who] = 1; $pos++; if ($x['id'] === $id) return $pos; }
    return 0;
}

add_action('wp_ajax_ir_gq_pick', 'ir_gq_pick');
add_action('wp_ajax_nopriv_ir_gq_pick', 'ir_gq_pick');
function ir_gq_pick() {
    $gid = (string) ($_POST['gid'] ?? ''); $st = ir_gq_state($gid);
    if (!$st || empty($st['eid'])) ir_gq_send(false, ['msg' => 'Partita non trovata.']);
    if (ir_gq_pos($st['eid']) !== 1) ir_gq_send(false, ['msg' => 'Qualcuno ti ha appena superato!']);
    $k = (int) ($_POST['k'] ?? -1);
    if (!isset($st['q'][$k])) ir_gq_send(false, ['msg' => 'Brano non valido.']);
    $b = ir_gq_board_raw();
    foreach ($b as &$e) if ($e['id'] === $st['eid']) $e['b'] = (int) $st['q'][$k]['tr']['p']; unset($e);
    update_option('ir_gq_board', $b, false);
    ir_gq_send(true, ['champs' => ir_gq_champs()]);
}

/* ---------- pannello: classifica, campioni e giocatori ---------- */
function ir_gq_admin_ok() { return current_user_can('manage_options') && check_ajax_referer('ir_gq_del', 'nonce', false); }
add_action('wp_ajax_ir_gq_del', function () {
    if (!ir_gq_admin_ok()) wp_send_json_error();
    $id = sanitize_key($_POST['id'] ?? '');
    $b = ir_gq_board_raw();
    $b = $id === 'all' ? [] : array_values(array_filter($b, function ($e) use ($id) { return $e['id'] !== $id; }));
    update_option('ir_gq_board', $b, false);
    wp_send_json_success();
});
add_action('wp_ajax_ir_gq_edit', function () {
    if (!ir_gq_admin_ok()) wp_send_json_error(['msg' => 'Permesso negato.']);
    $id = sanitize_key($_POST['id'] ?? '');
    $n = trim(sanitize_text_field(wp_unslash($_POST['n'] ?? '')));
    if (mb_strlen($n) < 1 || mb_strlen($n) > 24) wp_send_json_error(['msg' => 'Il nome deve avere da 1 a 24 caratteri.']);
    $s = max(0, (int) ($_POST['s'] ?? 0)); $lv = ir_gq_lv(sanitize_key($_POST['lv'] ?? '')); $bp = (int) ($_POST['b'] ?? 0);
    $b = ir_gq_board_raw(); $found = false;
    foreach ($b as &$e) if ($e['id'] === $id) { $e['n'] = $n; $e['s'] = $s; $e['lv'] = $lv; $e['b'] = $bp; $found = true; } unset($e);
    if (!$found) wp_send_json_error(['msg' => 'Riga non trovata.']);
    update_option('ir_gq_board', $b, false);
    wp_send_json_success();
});
add_action('wp_ajax_ir_gq_pl', function () { // giocatore: modifica, nuovo codice, elimina
    if (!ir_gq_admin_ok()) wp_send_json_error(['msg' => 'Permesso negato.']);
    $pid = sanitize_key($_POST['pid'] ?? ''); $do = sanitize_key($_POST['do'] ?? '');
    $P = ir_gq_players(); if (!isset($P[$pid])) wp_send_json_error(['msg' => 'Giocatore non trovato.']);
    if ($do === 'del') {
        unset($P[$pid]); ir_gq_players_put($P);
        update_option('ir_gq_board', array_values(array_filter(ir_gq_board_raw(), function ($e) use ($pid) { return $e['pid'] !== $pid; })), false);
        wp_send_json_success();
    }
    if ($do === 'code') { $c = ir_gq_code(); $P[$pid]['rc'] = ir_gq_hash($c); ir_gq_players_put($P); wp_send_json_success(['code' => $c]); }
    if ($do === 'save') {
        $n = trim(sanitize_text_field(wp_unslash($_POST['n'] ?? '')));
        if (mb_strlen($n) < 1 || mb_strlen($n) > 24) wp_send_json_error(['msg' => 'Il nome deve avere da 1 a 24 caratteri.']);
        $o = ir_gq_by_nick($P, $n); if ($o !== '' && $o !== $pid) wp_send_json_error(['msg' => 'C’è già un altro giocatore con questo nome.']);
        $P[$pid]['n'] = $n; $P[$pid]['nk'] = ir_gq_nk($n); $P[$pid]['reg'] = ir_gq_reg_clean($_POST['reg'] ?? '');
        $P[$pid]['tot'] = max(0, (int) ($_POST['tot'] ?? $P[$pid]['tot']));
        $ach = array_values(array_intersect((array) ($_POST['ach'] ?? []), ir_gq_ach_ids())); $new = [];
        foreach ($ach as $a) $new[$a] = $P[$pid]['ach'][$a] ?? time();
        $P[$pid]['ach'] = $new;
        ir_gq_players_put($P);
        $b = ir_gq_board_raw(); foreach ($b as &$e) if ($e['pid'] === $pid) $e['n'] = $n; unset($e); update_option('ir_gq_board', $b, false);
        wp_send_json_success();
    }
    wp_send_json_error(['msg' => 'Azione sconosciuta.']);
});
function ir_gq_ach_name($id) { $t = explode('|', str_replace('*', '', (string) (ir_texts()['gq_a_' . $id] ?? $id))); return $t[0]; }
function ir_gq_admin_board_html() {
    $L = ir_gq_levels(); $P = ir_gq_players(); $na = count(ir_gq_ach_ids());
    $nonce = esc_js(wp_create_nonce('ir_gq_del'));
    // giocatori
    $o = '<h3>👥 Giocatori (' . count($P) . ')</h3>';
    if (!$P) $o .= '<p><em>Ancora nessun giocatore: compaiono quando qualcuno salva il primo punteggio con un nome.</em></p>';
    else {
        $regs = []; foreach ($P as $x) { $r = (string) ($x['reg'] ?? '') ?: 'Non detto'; $regs[$r] = ($regs[$r] ?? 0) + 1; } arsort($regs);
        $o .= '<p class="description"><strong>Da dove giocano</strong> (lo scelgono loro, facoltativo): ' . esc_html(implode(' · ', array_map(function ($k, $v) { return $k . ' ' . $v; }, array_keys($regs), $regs))) . '</p>';
        $o .= '<p><input type="search" id="irGqPF" class="regular-text" placeholder="🔎 Cerca un giocatore"></p><div class="ir-gq-adm" id="irGqPL">';
        uasort($P, function ($a, $b) { return (int) $b['t'] <=> (int) $a['t']; });
        foreach ($P as $pid => $x) {
            $ach = array_keys((array) $x['ach']); $rec = (array) $x['rec'];
            $recs = implode(' · ', array_filter(array_map(function ($lv) use ($rec, $L) { return isset($rec[$lv]) ? $L[$lv]['l'] . ' ' . number_format_i18n((int) $rec[$lv]) : ''; }, array_keys($L))));
            $o .= '<div class="ir-gq-row" data-pid="' . esc_attr($pid) . '" data-q="' . esc_attr(ir_gq_nk($x['n']) . ' ' . mb_strtolower((string) ($x['reg'] ?? ''))) . '">'
                . '<div class="ir-gq-view"><strong>' . esc_html($x['n']) . '</strong>' . (!empty($x['reg']) ? ' · 📍 ' . esc_html($x['reg']) : '') . ' · 📼 ' . esc_html(ir_gq_rank_name(ir_gq_rank((int) $x['tot']))) . ' · ' . number_format_i18n((int) $x['tot']) . ' punti totali · ' . (int) $x['games'] . ' partite'
                . '<br><small>Cassette ' . count($ach) . '/' . $na . ($ach ? ': ' . esc_html(implode(', ', array_map('ir_gq_ach_name', $ach))) : '') . '</small>'
                . ($recs ? '<br><small>Record: ' . esc_html($recs) . '</small>' : '')
                . '<br><small>Dal ' . esc_html(wp_date('d/m/Y', (int) $x['t0'])) . ' · ultima partita ' . esc_html(wp_date('d/m H:i', (int) $x['t'])) . '</small>'
                . '<br><button type="button" class="button button-small ir-gq-ed">✏️ Modifica</button> <button type="button" class="button button-small ir-gq-pcode">🔑 Nuovo codice di recupero</button> <button type="button" class="button button-small ir-gq-pdel">Elimina giocatore</button><span class="ir-gq-codeout"></span></div>'
                . '<div class="ir-gq-form" hidden><label>Nome <input type="text" class="ir-p-n" maxlength="24" value="' . esc_attr($x['n']) . '"></label> '
                . '<label>Regione <select class="ir-p-reg"><option value="">—</option>' . implode('', array_map(function ($r) use ($x) { return '<option' . selected((string) ($x['reg'] ?? ''), $r, false) . '>' . esc_html($r) . '</option>'; }, ir_gq_regions())) . '</select></label> '
                . '<label>Punti totali <input type="number" class="ir-p-tot" min="0" value="' . (int) $x['tot'] . '" style="width:110px"></label><br><span>Cassette:</span> '
                . implode(' ', array_map(function ($a) use ($ach) { return '<label><input type="checkbox" class="ir-p-ach" value="' . esc_attr($a) . '"' . checked(in_array($a, $ach, true), true, false) . '> ' . esc_html(ir_gq_ach_name($a)) . '</label>'; }, ir_gq_ach_ids()))
                . '<br><button type="button" class="button button-primary button-small ir-gq-psv">💾 Salva</button> <button type="button" class="button button-small ir-gq-cx">Annulla</button></div></div>';
        }
        $o .= '</div>';
    }
    // righe della classifica
    $b = ir_gq_board_raw();
    $o .= '<h3>🏆 Righe della classifica</h3>';
    if (!$b) $o .= '<p><em>Ancora nessun punteggio in classifica.</em></p>';
    else {
        usort($b, function ($x, $y) { return $y['t'] <=> $x['t']; });
        $champ = [];
        foreach ($L as $lv => $x) { $c = array_values(array_filter($b, function ($e) use ($lv) { return $e['lv'] === $lv && $e['w'] === ir_gq_week(); })); ir_gq_sort($c); if ($c) $champ[$c[0]['id']] = 1; }
        $songs = []; foreach (ir_gq_pool() as $t) $songs[$t['p']] = $t['t'] . ' – ' . $t['a']; asort($songs);
        $o .= '<p class="description">I più recenti per primi. 🏆 = primo della settimana nel suo livello (compare in Home). Ogni giocatore ha una riga per livello e settimana (il suo punteggio migliore).</p>'
            . '<datalist id="irGqSongs">' . implode('', array_map(function ($p, $l) { return '<option value="' . esc_attr($p . ' · ' . $l) . '">'; }, array_keys($songs), $songs)) . '</datalist><div class="ir-gq-adm">';
        foreach (array_slice($b, 0, 80) as $e) {
            $nm = $e['pid'] !== '' && isset($P[$e['pid']]) ? $P[$e['pid']]['n'] : $e['n'];
            $bt = $e['b'] && isset($songs[$e['b']]) ? $e['b'] . ' · ' . $songs[$e['b']] : '';
            $o .= '<div class="ir-gq-row" data-id="' . esc_attr($e['id']) . '">'
                . '<div class="ir-gq-view"><strong>' . (isset($champ[$e['id']]) ? '🏆 ' : '') . esc_html($nm) . '</strong> · ' . (int) $e['s'] . ' punti · ' . esc_html($L[$e['lv']]['l'] ?? $e['lv']) . ' · ' . esc_html($e['f'] ?? '') . ' · ' . esc_html(wp_date('d/m H:i', (int) $e['t']))
                . ($bt ? '<br><small>🎵 ' . esc_html($songs[$e['b']]) . '</small>' : '')
                . '<br><button type="button" class="button button-small ir-gq-ed">✏️ Modifica</button> <button type="button" class="button button-small ir-gq-del" data-id="' . esc_attr($e['id']) . '">Togli</button></div>'
                . '<div class="ir-gq-form" hidden>' . ($e['pid'] === '' ? '<label>Nome <input type="text" class="ir-f-n" maxlength="24" value="' . esc_attr($e['n']) . '"></label> ' : '<input type="hidden" class="ir-f-n" value="' . esc_attr($nm) . '"><small>Il nome si cambia dal giocatore, sopra.</small><br>')
                . '<label>Punti <input type="number" class="ir-f-s" min="0" value="' . (int) $e['s'] . '" style="width:90px"></label> '
                . '<label>Livello <select class="ir-f-lv">' . implode('', array_map(function ($k) use ($e, $L) { return '<option value="' . $k . '"' . selected($e['lv'], $k, false) . '>' . esc_html($L[$k]['l']) . '</option>'; }, array_keys($L))) . '</select></label><br>'
                . '<label>Brano del campione <input type="text" class="ir-f-b regular-text" list="irGqSongs" value="' . esc_attr($bt) . '" placeholder="scrivi per cercare, vuoto = nessuno"></label><br>'
                . '<button type="button" class="button button-primary button-small ir-gq-sv">💾 Salva</button> <button type="button" class="button button-small ir-gq-cx">Annulla</button></div></div>';
        }
        $o .= '</div><p><button type="button" class="button ir-gq-del" data-id="all">🗑️ Svuota tutta la classifica</button></p>';
    }
    $o .= '<style>.ir-gq-adm{max-width:760px}.ir-gq-row{padding:10px 12px;border:1px solid #dcdcde;background:#fff;margin:0 0 6px;border-radius:6px}.ir-gq-row label{display:inline-block;margin:4px 8px 4px 0}.ir-gq-row button{margin-top:6px}.ir-gq-codeout{display:inline-block;margin-left:8px;font:700 15px monospace;color:#1d7d3a}</style>';
    $o .= '<script>jQuery(function($){var N="' . $nonce . '";'
        . '$(document).on("click",".ir-gq-del",function(){var b=$(this),id=b.data("id");if(!window.confirm(id==="all"?"Svuotare tutta la classifica? Non si può annullare.":"Togliere questa riga dalla classifica?"))return;b.prop("disabled",true);$.post(ajaxurl,{action:"ir_gq_del",id:id,nonce:N},function(r){if(r&&r.success){if(id==="all")location.reload();else b.closest(".ir-gq-row").fadeOut();}else b.prop("disabled",false);});});'
        . '$(document).on("click",".ir-gq-ed",function(){var r=$(this).closest(".ir-gq-row");r.find(".ir-gq-view").hide();r.find(".ir-gq-form").prop("hidden",false);});'
        . '$(document).on("click",".ir-gq-cx",function(){var r=$(this).closest(".ir-gq-row");r.find(".ir-gq-form").prop("hidden",true);r.find(".ir-gq-view").show();});'
        . '$(document).on("click",".ir-gq-sv",function(){var b=$(this),r=b.closest(".ir-gq-row"),bv=String(r.find(".ir-f-b").val()||""),m=bv.match(/^(\d+)/);b.prop("disabled",true);'
        . '$.post(ajaxurl,{action:"ir_gq_edit",nonce:N,id:r.data("id"),n:r.find(".ir-f-n").val(),s:r.find(".ir-f-s").val(),lv:r.find(".ir-f-lv").val(),b:m?m[1]:0},function(x){if(x&&x.success)location.reload();else{b.prop("disabled",false);window.alert((x&&x.data&&x.data.msg)||"Non salvato");}});});'
        . '$(document).on("click",".ir-gq-psv",function(){var b=$(this),r=b.closest(".ir-gq-row"),ach=r.find(".ir-p-ach:checked").map(function(){return this.value;}).get();b.prop("disabled",true);'
        . '$.post(ajaxurl,{action:"ir_gq_pl",do:"save",nonce:N,pid:r.data("pid"),n:r.find(".ir-p-n").val(),reg:r.find(".ir-p-reg").val(),tot:r.find(".ir-p-tot").val(),"ach[]":ach},function(x){if(x&&x.success)location.reload();else{b.prop("disabled",false);window.alert((x&&x.data&&x.data.msg)||"Non salvato");}});});'
        . '$(document).on("click",".ir-gq-pcode",function(){var b=$(this),r=b.closest(".ir-gq-row");if(!window.confirm("Creare un nuovo codice di recupero? Quello vecchio non funzionerà più."))return;$.post(ajaxurl,{action:"ir_gq_pl",do:"code",nonce:N,pid:r.data("pid")},function(x){if(x&&x.success)r.find(".ir-gq-codeout").text("Nuovo codice: "+x.data.code+" (dallo al giocatore)");});});'
        . '$(document).on("click",".ir-gq-pdel",function(){var b=$(this),r=b.closest(".ir-gq-row");if(!window.confirm("Eliminare il giocatore e tutte le sue righe in classifica? Non si può annullare."))return;$.post(ajaxurl,{action:"ir_gq_pl",do:"del",nonce:N,pid:r.data("pid")},function(x){if(x&&x.success)location.reload();});});'
        . '$("#irGqPF").on("input",function(){var q=String(this.value).toLowerCase().normalize("NFD").replace(/[^a-z0-9 ]/g,"");$("#irGqPL .ir-gq-row").each(function(){this.style.display=!q||String($(this).data("q")).indexOf(q)>=0?"":"none";});});'
        . '});</script>';
    return $o;
}

/* ---------- Home: campioni della settimana (riempita dal browser, così è sempre aggiornata) ---------- */
function ir_gq_home_section() {
    if (empty(ir_settings()['giochi_url'])) return '';
    return '<div class="ir-champs" id="irChamps" data-old="' . ir_t('h_camp_old') . '" data-song="' . ir_t('h_camp_song') . '"></div><p class="ir-champs-go"><a class="ir-btn ir-btn-sm" href="' . esc_url(ir_settings()['giochi_url']) . '">' . ir_icon('play') . ir_t('h_camp_go') . '</a></p>';
}

/* ---------- 4.26.21: il cabinato disegnato (un'unica illustrazione vettoriale 600×1440, i comandi veri stanno sopra) ---------- */
function ir_gq_cab_svg() {
    $logo = esc_html(mb_strtoupper(str_replace('*', '', (string) (ir_texts()['gq_cab'] ?? 'Juke-box Quiz'))));
    $brand = esc_html(mb_strtoupper(str_replace('*', '', (string) (ir_texts()['brand'] ?? 'Infinite Rhythms'))));
    $lire = esc_html(str_replace('*', '', (string) (ir_texts()['gq_lire'] ?? '200 LIRE')));
    $fit = mb_strlen($logo) > 11 ? ' textLength="500" lengthAdjust="spacingAndGlyphs"' : '';
    // bordi in gomma (T-molding): tre passate per dare il volume del profilo arrotondato
    $tm = ['M6 186V24Q6 6 24 6H576Q594 6 594 24V186', 'M18 202V866', 'M582 202V866', 'M3 958V984', 'M597 958V984', 'M8 990H592', 'M18 996V1398', 'M582 996V1398'];
    $tmg = '';
    foreach ([['#000', 13, 0], ['#121215', 9, 0], ['#34343c', 4, -1.6], ['#7a7a84', 1.2, -2.4]] as $p) $tmg .= '<g fill="none" stroke="' . $p[0] . '" stroke-width="' . $p[1] . '" stroke-linecap="round" stroke-linejoin="round"' . ($p[2] ? ' transform="translate(' . $p[2] . ' ' . $p[2] . ')"' : '') . '>' . implode('', array_map(function ($d) { return '<path d="' . $d . '"/>'; }, $tm)) . '</g>';
    $stars = '';
    foreach ([[70, 52, 5], [130, 88, 3], [470, 50, 4], [530, 96, 6], [250, 44, 3], [356, 40, 3], [96, 140, 3], [508, 146, 3]] as $s) $stars .= '<path d="M' . $s[0] . ' ' . ($s[1] - $s[2] * 2) . 'L' . ($s[0] + $s[2] * .5) . ' ' . ($s[1] - $s[2] * .5) . 'L' . ($s[0] + $s[2] * 2) . ' ' . $s[1] . 'L' . ($s[0] + $s[2] * .5) . ' ' . ($s[1] + $s[2] * .5) . 'L' . $s[0] . ' ' . ($s[1] + $s[2] * 2) . 'L' . ($s[0] - $s[2] * .5) . ' ' . ($s[1] + $s[2] * .5) . 'L' . ($s[0] - $s[2] * 2) . ' ' . $s[1] . 'L' . ($s[0] - $s[2] * .5) . ' ' . ($s[1] - $s[2] * .5) . 'Z" fill="#fff6c8"/>';
    $grid = '';
    for ($i = -6; $i <= 6; $i++) $grid .= '<path d="M300 132L' . (300 + $i * 60) . ' 176" stroke="#ff2a8a" stroke-width="1.2" opacity=".55"/>';
    foreach ([140, 148, 158, 170] as $y) $grid .= '<path d="M34 ' . $y . 'H566" stroke="#ff2a8a" stroke-width="1.2" opacity=".5"/>';
    $mech = function ($x, $lab) use ($lire) {
        return '<g transform="translate(' . $x . ' 0)">'
            . '<rect x="0" y="1104" width="110" height="186" rx="7" fill="url(#cabCh)" stroke="#4a4f58" stroke-width="2"/>'
            . '<rect x="2" y="1106" width="106" height="3" fill="#fff" opacity=".6"/>'
            . '<rect x="14" y="1116" width="82" height="28" rx="4" fill="#1a0003" stroke="#6b0010" stroke-width="1.5"/>'
            . '<rect x="16" y="1118" width="78" height="24" rx="3" fill="url(#cabRed)"/>'
            . '<text x="55" y="1135.5" text-anchor="middle" class="ir-cab-lit">' . $lire . '</text>'
            . '<rect x="41" y="1152" width="28" height="56" rx="5" fill="#2a2d33" stroke="#8a909a" stroke-width="1.5"/>'
            . '<rect x="48" y="1158" width="14" height="44" rx="4" fill="#ff2a2a" opacity=".35" class="ir-cab-slotglow"/>'
            . '<rect x="51" y="1160" width="8" height="40" rx="3" fill="#050308"/>'
            . '<circle cx="55" cy="1232" r="13" fill="url(#cabCh)" stroke="#4a4f58" stroke-width="1.5"/><circle cx="55" cy="1232" r="8" fill="#c8001e"/><circle cx="52.5" cy="1229.5" r="2.6" fill="#ff8a8a"/>'
            . '<text x="55" y="1272" text-anchor="middle" class="ir-cab-lab">' . $lab . '</text>'
            . '</g>';
    };
    return '<svg class="ir-cab-art" viewBox="0 0 600 1440" aria-hidden="true" focusable="false"><defs>'
        . '<linearGradient id="cabB" x1="0" x2="1"><stop offset="0" stop-color="#030304"/><stop offset=".07" stop-color="#1b1b21"/><stop offset=".2" stop-color="#0f0f13"/><stop offset=".55" stop-color="#141419"/><stop offset=".86" stop-color="#1b1b21"/><stop offset="1" stop-color="#030304"/></linearGradient>'
        . '<linearGradient id="cabSheen" x1="0" y1="0" x2="1" y2="1"><stop offset="0" stop-color="#fff" stop-opacity=".07"/><stop offset=".35" stop-color="#fff" stop-opacity="0"/><stop offset=".6" stop-color="#fff" stop-opacity=".03"/><stop offset="1" stop-color="#fff" stop-opacity="0"/></linearGradient>'
        . '<linearGradient id="cabMq" x1="0" y1="0" x2="0" y2="1"><stop offset="0" stop-color="#160531"/><stop offset=".55" stop-color="#3b0b63"/><stop offset=".78" stop-color="#ff3d7f"/><stop offset=".9" stop-color="#ff9a1a"/><stop offset="1" stop-color="#ffd23f"/></linearGradient>'
        . '<radialGradient id="cabTube" cx=".5" cy=".42" r=".65"><stop offset="0" stop-color="#fff" stop-opacity=".28"/><stop offset=".6" stop-color="#fff" stop-opacity=".06"/><stop offset="1" stop-color="#000" stop-opacity=".25"/></radialGradient>'
        . '<linearGradient id="cabLogo" x1="0" y1="0" x2="0" y2="1"><stop offset="0" stop-color="#fffbe0"/><stop offset=".42" stop-color="#ffe14a"/><stop offset=".5" stop-color="#ffb000"/><stop offset="1" stop-color="#ff6a00"/></linearGradient>'
        . '<linearGradient id="cabCh" x1="0" y1="0" x2="1" y2="1"><stop offset="0" stop-color="#f6f8fb"/><stop offset=".35" stop-color="#aab0ba"/><stop offset=".55" stop-color="#e8ebf0"/><stop offset="1" stop-color="#6b717b"/></linearGradient>'
        . '<linearGradient id="cabDoor" x1="0" x2="1"><stop offset="0" stop-color="#3a3d44"/><stop offset=".5" stop-color="#5b6069"/><stop offset="1" stop-color="#33363c"/></linearGradient>'
        . '<linearGradient id="cabRed" x1="0" y1="0" x2="0" y2="1"><stop offset="0" stop-color="#6b0010"/><stop offset=".5" stop-color="#a3001b"/><stop offset="1" stop-color="#5a000d"/></linearGradient>'
        . '<linearGradient id="cabPanel" x1="0" y1="0" x2="0" y2="1"><stop offset="0" stop-color="#1a0828"/><stop offset="1" stop-color="#2d0f45"/></linearGradient>'
        . '<linearGradient id="cabUnder" x1="0" y1="0" x2="0" y2="1"><stop offset="0" stop-color="#000" stop-opacity=".85"/><stop offset="1" stop-color="#000" stop-opacity="0"/></linearGradient>'
        . '<pattern id="cabHoles" width="9" height="9" patternUnits="userSpaceOnUse"><rect width="9" height="9" fill="#26262d"/><circle cx="4.5" cy="4.5" r="2.4" fill="#040405"/><circle cx="4" cy="4" r="2.4" fill="none" stroke="#3a3a44" stroke-width=".6"/></pattern>'
        . '<pattern id="cabBrush" width="600" height="3" patternUnits="userSpaceOnUse"><rect width="600" height="1" y="1" fill="#fff" opacity=".05"/></pattern>'
        . '<pattern id="cabWear" width="37" height="23" patternUnits="userSpaceOnUse"><circle cx="3" cy="4" r=".7" fill="#fff" opacity=".35"/><circle cx="19" cy="15" r=".5" fill="#fff" opacity=".3"/><circle cx="30" cy="7" r=".9" fill="#000" opacity=".4"/><circle cx="11" cy="19" r=".6" fill="#fff" opacity=".22"/><rect x="24" y="18" width="5" height=".6" fill="#fff" opacity=".18"/></pattern>'
        . '<clipPath id="cabMqClip"><rect x="34" y="30" width="532" height="146" rx="4"/></clipPath>'
        . '</defs>'
        // ombra a terra
        . '<ellipse cx="300" cy="1432" rx="300" ry="9" fill="#000" opacity=".55"/>'
        // insegna: scatola
        . '<rect x="6" y="6" width="588" height="190" rx="18" fill="url(#cabB)"/><rect x="6" y="6" width="588" height="190" rx="18" fill="url(#cabSheen)"/>'
        . '<rect x="26" y="22" width="548" height="162" rx="6" fill="#050507"/>'
        // insegna: pannello stampato retroilluminato
        . '<g clip-path="url(#cabMqClip)"><rect x="34" y="30" width="532" height="146" fill="url(#cabMq)"/>' . $grid . $stars
        . '<circle cx="300" cy="150" r="54" fill="#ffd23f" opacity=".9"/><g fill="#3b0b63">' . implode('', array_map(function ($y) { return '<rect x="240" y="' . $y . '" width="120" height="' . max(2, ($y - 132) / 5) . '"/>'; }, [136, 146, 156, 166])) . '</g>'
        // cassetta a sinistra, vinile a destra, in stile stampa
        . '<g transform="translate(44 104) rotate(-12)"><rect width="78" height="50" rx="5" fill="#00c8e6" stroke="#120424" stroke-width="3"/><rect x="8" y="7" width="62" height="18" rx="2" fill="#fff6c8" stroke="#120424" stroke-width="2"/><circle cx="24" cy="36" r="7" fill="#fff" stroke="#120424" stroke-width="2.5"/><circle cx="54" cy="36" r="7" fill="#fff" stroke="#120424" stroke-width="2.5"/></g>'
        . '<g transform="translate(518 124)"><circle r="34" fill="#120424" stroke="#ff2a8a" stroke-width="3"/><circle r="24" fill="none" stroke="#3a2a4a" stroke-width="1.5"/><circle r="12" fill="#ffd23f" stroke="#120424" stroke-width="2"/><circle r="2.5" fill="#120424"/></g>'
        . '<path d="M140 70q10-26 26-6M150 66v24M166 64v22" stroke="#00e5ff" stroke-width="5" fill="none" stroke-linecap="round"/><ellipse cx="146" cy="92" rx="7" ry="5" fill="#00e5ff"/><ellipse cx="162" cy="88" rx="7" ry="5" fill="#00e5ff"/>'
        . '<rect x="214" y="36" width="172" height="20" rx="10" fill="#fff" stroke="#120424" stroke-width="2"/><text x="300" y="50.5" text-anchor="middle" class="ir-cab-plate">' . $brand . '</text>'
        . '<text x="305" y="128" text-anchor="middle" class="ir-cab-logo ir-cab-logo-sh"' . $fit . '>' . $logo . '</text>'
        . '<text x="300" y="122" text-anchor="middle" class="ir-cab-logo"' . $fit . ' fill="url(#cabLogo)">' . $logo . '</text>'
        . '<rect class="ir-cab-tube" x="34" y="30" width="532" height="146" fill="url(#cabTube)"/></g>'
        . '<rect x="26" y="22" width="548" height="6" fill="url(#cabCh)" opacity=".85"/><rect x="26" y="178" width="548" height="6" fill="url(#cabCh)" opacity=".85"/>'
        // corpo alto
        . '<rect x="18" y="194" width="564" height="680" fill="url(#cabB)"/><rect x="18" y="194" width="564" height="680" fill="url(#cabSheen)"/>'
        . '<rect x="18" y="194" width="564" height="14" fill="url(#cabUnder)"/>'
        // cornice dello schermo (vetro nero con stampa)
        . '<rect x="42" y="206" width="516" height="652" rx="14" fill="#020203" stroke="#2c2c34" stroke-width="2"/>'
        . '<rect x="55" y="215" width="490" height="634" rx="10" fill="none" stroke="#3c3c44" stroke-width="1.2"/>'
        . '<text x="300" y="230" text-anchor="middle" class="ir-cab-bz">' . $lire . '  =  1 ' . esc_html(mb_strtoupper(str_replace('*', '', (string) (ir_texts()['gq_play1'] ?? 'Partita')))) . '   ·   PUSH 1 PLAYER START</text>'
        . '<rect x="72" y="234" width="456" height="596" rx="30" fill="#000" stroke="#1c1c22" stroke-width="3"/>'
        . '<text x="300" y="843" text-anchor="middle" class="ir-cab-bz">1 PLAYER   ·   2 PLAYERS   ·   ' . $brand . '</text>'
        // pannello comandi: piano inclinato + bordo frontale
        . '<path d="M14 868H586L600 954H0Z" fill="url(#cabPanel)"/>'
        . '<path d="M14 868H586L588 880H12Z" fill="#fff" opacity=".07"/>'
        . '<path d="M362 870L368 952M444 870L452 952" stroke="#000" stroke-width="2" opacity=".55"/>'
        . '<path d="M20 946L34 874" stroke="#ff2a8a" stroke-width="5" opacity=".8"/><path d="M30 946L44 874" stroke="#ffd23f" stroke-width="3" opacity=".8"/>'
        . '<text x="44" y="946" class="ir-cab-pl">1P</text><text x="558" y="946" class="ir-cab-pl">2P</text>'
        // pulsanti 1 PLAYER / 2 PLAYERS retroilluminati
        . '<g class="ir-cab-1p"><rect x="372" y="876" width="66" height="28" rx="4" fill="#1a1a1e" stroke="#8a909a" stroke-width="1.5"/><rect x="376" y="880" width="58" height="20" rx="3" fill="#e8f6ff" class="ir-cab-1pl"/><text x="405" y="894" text-anchor="middle" class="ir-cab-1pt">1 PLAYER</text></g>'
        . '<g><rect x="372" y="912" width="66" height="28" rx="4" fill="#1a1a1e" stroke="#8a909a" stroke-width="1.5"/><rect x="376" y="916" width="58" height="20" rx="3" fill="#6d7a86"/><text x="405" y="930" text-anchor="middle" class="ir-cab-1pt" opacity=".7">2 PLAYERS</text></g>'
        // giocatore 2: joystick a clava e 3 tasti (decorativi)
        . '<ellipse cx="478" cy="914" rx="20" ry="13" fill="#050507"/><ellipse cx="478" cy="914" rx="22" ry="15" fill="none" stroke="#9aa0ab" stroke-width="2"/><rect x="474" y="884" width="8" height="30" rx="3" fill="url(#cabCh)"/>'
        . '<ellipse cx="478" cy="872" rx="9" ry="18" fill="#c8001e"/><ellipse cx="475" cy="866" rx="3" ry="8" fill="#ff8a8a" opacity=".8"/>'
        . implode('', array_map(function ($x) { return '<ellipse cx="' . $x . '" cy="918" rx="13" ry="10" fill="url(#cabCh)"/><ellipse cx="' . $x . '" cy="915" rx="10" ry="7.5" fill="#1d4fd8"/><ellipse cx="' . ($x - 3) . '" cy="912.5" rx="3.5" ry="2.2" fill="#fff" opacity=".55"/>'; }, [515, 545, 575]))
        . '<rect x="14" y="868" width="572" height="84" fill="url(#cabWear)" opacity=".8"/>'
        . '<path d="M70 900q14-6 30-2M92 930q10 4 24 0M232 940l26-3M300 884l18 2" stroke="#fff" stroke-width=".8" opacity=".18" fill="none"/>'
        . '<rect x="0" y="952" width="600" height="40" rx="7" fill="url(#cabB)"/><rect x="2" y="954" width="596" height="3" fill="#fff" opacity=".12"/>'
        . '<rect x="18" y="992" width="564" height="18" fill="url(#cabUnder)"/>'
        // corpo basso
        . '<rect x="18" y="992" width="564" height="408" fill="url(#cabB)"/><rect x="18" y="992" width="564" height="408" fill="url(#cabSheen)"/><rect x="18" y="992" width="564" height="22" fill="url(#cabUnder)"/>'
        . '<rect x="18" y="992" width="564" height="408" fill="url(#cabWear)" opacity=".35"/><rect x="196" y="1022" width="208" height="46" rx="8" fill="#0a0a0d" stroke="#2c2c34" stroke-width="2"/><rect x="202" y="1028" width="196" height="34" rx="5" fill="url(#cabHoles)"/>'
        // sportello delle gettoniere
        . '<rect x="146" y="1080" width="308" height="296" rx="8" fill="#08080a"/>'
        . '<rect x="150" y="1084" width="300" height="288" rx="6" fill="url(#cabDoor)" stroke="#1c1d21" stroke-width="2"/><rect x="150" y="1084" width="300" height="288" rx="6" fill="url(#cabBrush)"/>'
        . '<rect x="160" y="1094" width="280" height="268" rx="4" fill="none" stroke="#fff" stroke-opacity=".18" stroke-width="1.5"/>'
        . implode('', array_map(function ($p) { return '<circle cx="' . $p[0] . '" cy="' . $p[1] . '" r="5" fill="url(#cabCh)"/><path d="M' . ($p[0] - 3) . ' ' . ($p[1] - 2) . 'L' . ($p[0] + 3) . ' ' . ($p[1] + 2) . '" stroke="#555" stroke-width="1.2"/>'; }, [[166, 1100], [434, 1100], [166, 1356], [434, 1356]]))
        . $mech(178, $lire) . $mech(312, $lire)
        . '<circle cx="300" cy="1334" r="10" fill="url(#cabCh)" stroke="#3a3d44" stroke-width="1.5"/><rect x="298.5" y="1328" width="3" height="10" rx="1" fill="#222"/>'
        // zoccolo
        . '<rect x="18" y="1400" width="564" height="34" fill="#040405"/><rect x="18" y="1400" width="564" height="2" fill="#2a2a30"/>'
        . $tmg
        . '</svg>';
}
/** Fianco del cabinato visto di tre quarti (solo computer). */
function ir_gq_cab_side() {
    return '<svg class="ir-cab-side" viewBox="0 0 150 1440" aria-hidden="true" focusable="false"><defs>'
        . '<linearGradient id="cabSd" x1="0" x2="1"><stop offset="0" stop-color="#020203"/><stop offset=".7" stop-color="#101014"/><stop offset="1" stop-color="#18181e"/></linearGradient>'
        . '<clipPath id="cabSdClip"><path d="M150 6L30 44V1404L150 1434Z"/></clipPath></defs>'
        . '<path d="M150 6L30 44V1404L150 1434Z" fill="url(#cabSd)"/>'
        . '<g clip-path="url(#cabSdClip)" opacity=".95">'
        . '<path d="M20 1300L170 760" stroke="#ff2a8a" stroke-width="40"/><path d="M20 1360L170 820" stroke="#ffd23f" stroke-width="16"/><path d="M20 1240L170 700" stroke="#00e5ff" stroke-width="16"/>'
        . '<g transform="translate(64 360) rotate(-74)" fill="none" stroke="#ff2a8a" stroke-width="5"><rect x="-70" y="-30" width="140" height="80" rx="10"/><circle cx="-30" cy="20" r="13"/><circle cx="30" cy="20" r="13"/><rect x="-54" y="-20" width="108" height="22" rx="3" stroke="#00e5ff"/></g>'
        . '<path d="M150 194L30 228" stroke="#000" stroke-width="3" opacity=".8"/><path d="M150 868L30 886" stroke="#000" stroke-width="3" opacity=".8"/></g>'
        . '<g fill="none" stroke-linecap="round"><path d="M30 44V1404" stroke="#000" stroke-width="11"/><path d="M30 44V1404" stroke="#16161a" stroke-width="7"/><path d="M28.5 44V1404" stroke="#55555e" stroke-width="1.6"/></g>'
        . '</svg>';
}

/* ---------- testi per lo script ---------- */
function ir_gq_js_texts() {
    $tx = ir_texts(); $out = [];
    foreach ($tx as $k => $v) if (strpos($k, 'gq_') === 0) $out[substr($k, 3)] = str_replace('*', '', (string) $v);
    return $out;
}

/** 4.26.245: anteprima (WhatsApp, Facebook) del link "Sfida un amico": ?gioco=jukebox&sfida=850&genere=rock&anni=80&livello=medio&domande=10 */
function ir_gq_og() {
    if (is_admin() || ($_GET['gioco'] ?? '') !== 'jukebox') return null;
    $p = min(99999, absint($_GET['sfida'] ?? 0)); if (!$p) return null;
    $args = ['gioco' => 'jukebox', 'sfida' => $p];
    foreach (['genere', 'anni', 'livello', 'domande'] as $k) { $v = is_string($_GET[$k] ?? null) ? sanitize_key($_GET[$k]) : ''; if ($v !== '') $args[$k] = $v; }
    $txt = function ($k, $r = []) { return wp_strip_all_tags(html_entity_decode(ir_t($k, $r), ENT_QUOTES)); };
    return ['t' => $txt('gq_ch_og', ['punti' => number_format($p, 0, ',', '.')]), 'd' => $txt('gq_ch_og_d'),
        'img' => IR_URL . 'assets/img/logo-condivisione.jpg?v=' . IR_VER, 'url' => add_query_arg($args, strtok((string) home_url(add_query_arg([])), '?'))];
}

/* ---------- pagina ---------- */
function ir_render_giochi() {
    $s = ir_settings();
    $home = ir_home_page();
    $page = array_merge(ir_page_fields(), ['key' => 'giochi', 'nome' => 'Giochi', 'color' => '#ff2a8a',
        'bg' => $s['bg_gq'] ?: ($home ? $home['bg'] : ''), 'bg_m' => $s['bg_gq'] ? $s['bg_gq_m'] : '', 'bgpos' => $s['bg_gq'] ? $s['bg_gq_pos'] : '']);
    $f = ir_gq_filters(); $L = ir_gq_levels();
    $chips = function ($name, $items, $all = true, $on = '') {
        $o = '<div class="ir-gq-chips" role="radiogroup" data-f="' . $name . '">';
        if ($all) $o .= '<button type="button" class="ir-gq-chip' . ($on === '' ? ' is-on' : '') . '" data-v="" role="radio" aria-checked="' . ($on === '' ? 'true' : 'false') . '">Tutti</button>';
        foreach ($items as $x) { $sel = (string) $x['k'] === (string) $on; $o .= '<button type="button" class="ir-gq-chip' . ($sel ? ' is-on' : '') . '" data-v="' . esc_attr($x['k']) . '" role="radio" aria-checked="' . ($sel ? 'true' : 'false') . '"' . (!empty($x['c']) ? ' style="--c:' . esc_attr($x['c']) . '"' : '') . '>' . esc_html($x['l']) . '</button>'; }
        return $o . '</div>';
    };
    $lvh = ''; $ico = ['facile' => '🎤', 'medio' => '📅', 'difficile' => '🔥']; $stars = ['facile' => 1, 'medio' => 2, 'difficile' => 3];
    foreach ($L as $k => $x) {
        $what = ir_t('gq_lv_' . $k . '_d');
        $lvh .= '<button type="button" class="ir-gq-lv' . ($k === 'facile' ? ' is-on' : '') . '" data-v="' . $k . '" role="radio" aria-checked="' . ($k === 'facile' ? 'true' : 'false') . '" style="--c:' . $x['c'] . '">'
            . '<i class="ir-gq-lv-ic" aria-hidden="true">' . ($ico[$k] ?? '🎵') . '</i><span class="ir-gq-stars" aria-hidden="true">' . str_repeat('★', $stars[$k] ?? 1) . str_repeat('☆', 3 - ($stars[$k] ?? 1)) . '</span><b>' . esc_html($x['l']) . '</b><span class="ir-gq-lv-d">' . $what . '</span><small>⏱ ' . (int) $x['sec'] . ' s · ×' . str_replace('.', ',', (string) $x['x']) . ' punti</small><em class="ir-gq-rec" data-rec="' . $k . '"></em></button>';
    }
    $nN = (int) $s['gq_n'];
    $o = ir_open('giochi', $page);
    // 4.26.115: la pagina Giochi è una pagina di scelta (poi arriveranno altri giochi); il quiz si apre con ?gioco=jukebox
    $gBase = (string) ($s['giochi_url'] ?: get_permalink());
    if (function_exists('ir_fuga_render') && ($_GET['gioco'] ?? '') === 'fuga') return ir_fuga_render($o, $gBase); // 4.26.196
    if (function_exists('ir_festa_render') && ($_GET['gioco'] ?? '') === 'festa') return ir_festa_render($o, $gBase); // 4.26.218
    if (function_exists('ir_usati_render') && ($_GET['gioco'] ?? '') === 'usati') return ir_usati_render($o, $gBase); // 4.26.232
    if (empty($_GET['gioco'])) {
        $soon = ir_t('gq_hub_soon');
        $art = '<svg viewBox="0 0 64 64" aria-hidden="true"><path d="M12 60V26a20 20 0 0 1 40 0v34z" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linejoin="round"/>'
            . '<path d="M19 60V27a13 13 0 0 1 26 0v33" fill="none" stroke="currentColor" stroke-width="1.6" opacity=".6"/>'
            . '<rect x="22" y="31" width="20" height="11" rx="2" fill="none" stroke="currentColor" stroke-width="1.8"/><path d="M25 35h14M25 38.5h9" stroke="currentColor" stroke-width="1.4" stroke-linecap="round"/>'
            . '<circle cx="32" cy="51" r="4" fill="none" stroke="currentColor" stroke-width="1.8"/><circle cx="32" cy="51" r="1.2" fill="currentColor"/><path d="M8 60h48" stroke="currentColor" stroke-width="2.4" stroke-linecap="round"/></svg>';
        $o .= '<section class="ir-wrap ir-section ir-gq-hub" id="irGqHub"><p class="ir-kicker">' . ir_t('gq_k') . '</p><h1 class="ir-h2">' . ir_title('gq_hub_t') . '</h1>'
            . '<div class="ir-gq-games"><a class="ir-gq-card" href="' . esc_url(add_query_arg('gioco', 'jukebox', $gBase)) . '" data-snd="play">'
            . '<span class="ir-gq-card-art">' . $art . '</span><span class="ir-gq-card-body"><span class="ir-gq-card-t">' . ir_title('gq_hub_quiz') . '</span>'
            . '<span class="ir-gq-card-i">' . ir_t('gq_i') . '</span><span class="ir-btn ir-gq-card-go">' . ir_icon('play') . ir_t('gq_hub_go') . '</span></span></a>' . (function_exists('ir_fuga_card') ? ir_fuga_card($gBase) : '') . (function_exists('ir_festa_card') ? ir_festa_card($gBase) : '') . (function_exists('ir_usati_card') ? ir_usati_card($gBase) : '') . '</div>'
            . ($soon !== '' && $soon !== '-' ? '<p class="ir-gq-soon">' . $soon . '</p>' : '') . '</section>';
        return $o . ir_close(['mode' => 'giochi', 'tracks' => []]);
    }
    $o .= '<section class="ir-wrap ir-section ir-gq" id="irGq">'
        . '<p class="ir-gq-backrow"><a class="ir-line ir-gq-back" href="' . esc_url($gBase) . '">← ' . ir_t('gq_back') . '</a></p>'
        // 4.26.117: la presentazione sta già nella pagina Giochi: qui niente titolo grande e niente testo ripetuto (titolo solo per i lettori di schermo)
        . '<h1 class="ir-sr">' . ir_t('gq_t') . '</h1>'
        // scelta (fuori dal cabinato)
        . '<div class="ir-gq-box ir-gq-setup ir-gq-arcade" id="irGqSetup">'
        . '<div class="ir-gq-ch" id="irGqCh" role="status" hidden><b id="irGqChT"></b><span id="irGqChI"></span></div>' // 4.26.245: sfida ricevuta con il link
        . '<p class="ir-gq-lab"><em>1</em>' . ir_t('gq_lev') . '</p><div class="ir-gq-lvs" role="radiogroup" data-f="lv">' . $lvh . '</div>'
        . '<p class="ir-gq-lab"><em>2</em>' . ir_t('gq_genre') . '</p>' . $chips('g', $f['g'])
        . '<p class="ir-gq-lab"><em>3</em>' . ir_t('gq_dec') . '</p>' . $chips('d', $f['d'])
        . '<p class="ir-gq-lab"><em>4</em>' . ir_t('gq_howmany') . '</p>' . str_replace('ir-gq-chips"', 'ir-gq-chips ir-gq-coins"', $chips('n', array_map(function ($n) { return ['k' => $n, 'l' => (string) $n]; }, [5, 10, 15, 20]), false, in_array($nN, [5, 10, 15, 20], true) ? $nN : 10))
        . '<p class="ir-gq-lab"><em>5</em>' . ir_t('gq_nick_pre') . '</p><div class="ir-gq-pre"><input id="irGqNickPre" maxlength="16" required aria-required="true" autocomplete="nickname" placeholder="' . ir_t('gq_nick_ph') . '" data-need="' . esc_attr(ir_t('gq_nick_need')) . '"><small>' . ir_t('gq_nick_pre_i') . '</small></div>'
        . '<button type="button" class="ir-arc ir-arc-start" id="irGqGo"><i class="ir-arc-led"></i>' . ir_t('gq_start') . '</button>'
        . '<p class="ir-gq-msg" id="irGqMsg" role="alert" hidden></p></div>'
        // il cabinato: solo il gioco
        . '<div class="ir-cab" id="irCab"><div class="ir-cab-in">' . ir_gq_cab_side() . ir_gq_cab_svg()
        . '<div class="ir-cab-scr" id="irCabScreen">'
        . '<div class="ir-cab-hud" aria-hidden="true"><span>1UP <b id="irHud1">000000</b></span><span>HI <b id="irHudHi">000000</b></span><span>CREDIT <b id="irHudCr">10</b></span></div>'
        . '<div class="ir-cab-idle" id="irGqIdle"><p class="ir-cab-i1">' . ir_t('brand') . '</p><p class="ir-cab-i2">HIGH SCORE</p><ol class="ir-cab-hi" id="irCabHi"></ol><p class="ir-cab-i3">' . ir_t('gq_idle') . '</p></div>'
        . '<div class="ir-gq-count" id="irGqCount" hidden aria-live="assertive"><b></b></div>'
        . '<div class="ir-gq-box ir-gq-play" id="irGqPlay" hidden>'
        . '<div class="ir-gq-top"><span class="ir-gq-lvb" id="irGqLvB"></span><span id="irGqNum"></span><span class="ir-gq-combo" id="irGqCombo" hidden>🔥 ×2</span><span class="ir-gq-score" id="irGqScore">0</span></div>'
        . '<div class="ir-gq-time" aria-hidden="true"><i id="irGqTime"></i></div>'
        . '<div class="ir-gq-helps"><button type="button" class="ir-gq-help" data-h="h50" title="' . ir_t('gq_h50_t') . '">50:50</button><button type="button" class="ir-gq-help" data-h="h10" title="' . ir_t('gq_h10_t') . '">+10 s</button><button type="button" class="ir-gq-help" data-h="hskip" title="' . ir_t('gq_hskip_t') . '">' . ir_t('gq_hskip') . ' »</button><button type="button" class="ir-gq-stop" id="irGqStop" aria-label="' . ir_t('gq_stop') . '" title="' . ir_t('gq_stop') . '">✕</button></div>'
        . '<p class="ir-gq-ask"><span class="ir-gq-ty" id="irGqTy"></span><span id="irGqAsk"></span></p><h2 class="ir-gq-song" id="irGqSong"></h2><p class="ir-gq-meta" id="irGqMeta"></p><blockquote class="ir-gq-snip" id="irGqSnip" hidden></blockquote>'
        . '<div class="ir-gq-opts" id="irGqOpts"></div>'
        . '<div class="ir-gq-res" id="irGqRes" hidden role="status" aria-live="polite"><p id="irGqResT"></p><p class="ir-gq-calc" id="irGqCalc"></p>'
        . '<div class="ir-gq-res-btns ir-cab-row"><button type="button" class="ir-cab-btn ir-gq-listen" id="irGqListen">▶ ' . ir_t('gq_listen') . '</button>'
        . '<button type="button" class="ir-cab-btn ir-cab-btn-go" id="irGqNext"><span>' . ir_t('gq_next') . '</span> ►</button></div></div></div>'
        . '<div class="ir-cab-over" id="irGqOver" hidden><p class="ir-cab-go">GAME OVER</p><p class="ir-gq-big" id="irGqBig">0</p><p class="ir-gq-verdict" id="irGqVerdict"></p><ul class="ir-gq-stats" id="irGqStats"></ul><button type="button" class="ir-cab-btn ir-cab-btn-go" id="irGqCont">' . ir_t('gq_cont') . ' ▼</button></div>'
        . '</div>'
        . '<div class="ir-cab-ctl"><button type="button" class="ir-cab-stick" id="irCabStick" aria-label="' . ir_t('gq_stick') . '"><i></i><b></b></button>'
        . implode('', array_map(function ($k) { return '<button type="button" class="ir-cab-b ir-cab-b' . $k . '" data-k="' . $k . '" aria-label="Risposta ' . 'ABCD'[$k] . '"><span>' . 'ABCD'[$k] . '</span></button>'; }, [0, 1, 2, 3])) . '</div>'
        . '<button type="button" class="ir-cab-1pb" id="irCab1P" aria-label="1 PLAYER START"></button>'
        . '<button type="button" class="ir-cab-coin" id="irCabCoin" aria-label="' . ir_t('gq_lire') . ' · ' . ir_t('gq_start') . '"><em class="ir-cab-token" aria-hidden="true">200</em></button>'
        . '</div></div>'
        . '<div class="ir-gq-ask-stop" id="irGqStopBox" hidden role="dialog" aria-modal="true"><div><p>' . ir_t('gq_stop_q') . '</p><button type="button" class="ir-arc" id="irGqStopYes">' . ir_t('gq_stop_yes') . '</button><button type="button" class="ir-arc ir-arc-c" id="irGqStopNo">' . ir_t('gq_stop_no') . '</button></div></div>'
        // dopo la partita (fuori dal cabinato)
        . '<div class="ir-gq-box ir-gq-end" id="irGqEnd" hidden>'
        . '<div class="ir-gq-new" id="irGqNew" hidden></div>'
        . '<form class="ir-gq-save" id="irGqSave"><label for="irGqNick">' . ir_t('gq_nick') . '</label><div><input id="irGqNick" maxlength="16" autocomplete="nickname" placeholder="' . ir_t('gq_nick_ph') . '"><button type="submit" class="ir-arc">' . ir_t('gq_save') . '</button></div><label for="irGqReg" class="ir-gq-reg-l">' . ir_t('gq_reg') . '</label><select id="irGqReg"><option value="">' . ir_t('gq_reg_no') . '</option>' . implode('', array_map(function ($r) { return '<option>' . esc_html($r) . '</option>'; }, ir_gq_regions())) . '</select>'
        . '<small>' . ir_t('gq_nick_note') . '</small><p class="ir-gq-msg" id="irGqSaveMsg" role="alert" hidden></p><button type="button" class="ir-gq-have" id="irGqHave">' . ir_t('gq_have') . '</button></form>'
        . '<div class="ir-gq-code" id="irGqCode" hidden><p><b>🔑 ' . ir_t('gq_rc_t') . '</b></p><p class="ir-gq-code-v" id="irGqCodeV"></p><p>' . ir_t('gq_rc_i') . '</p><button type="button" class="ir-arc" id="irGqCodeCopy">' . ir_t('gq_rc_copy') . '</button></div>'
        . '<div class="ir-gq-pick" id="irGqPick" hidden><p><b>' . ir_t('gq_pick_t') . '</b><br>' . ir_t('gq_pick_i') . '</p><div class="ir-gq-pick-list" id="irGqPickList"></div></div>'
        . '<div class="ir-gq-cert"><canvas id="irGqCert" width="1080" height="1350" aria-label="Attestato"></canvas>'
        . '<div class="ir-gq-res-btns"><button type="button" class="ir-arc" id="irGqCertSave">⬇ ' . ir_t('gq_cert_save') . '</button><button type="button" class="ir-arc" id="irGqShare">' . ir_icon('share') . ir_t('gq_share') . '</button><button type="button" class="ir-arc ir-arc-c" id="irGqCopy">' . ir_t('gq_copy') . '</button></div></div>'
        . '<div class="ir-gq-res-btns ir-gq-again"><button type="button" class="ir-arc ir-arc-y" id="irGqAgain">' . ir_t('gq_again') . '</button></div></div>'
        . '<div class="ir-gq-box ir-gq-me" id="irGqMe"><div class="ir-gq-rank"><span class="ir-gq-rank-ic" aria-hidden="true">📼</span><div><small>' . ir_t('gq_rank_k') . '</small><b id="irGqRank"></b><div class="ir-gq-bar"><i id="irGqRankBar"></i></div><small id="irGqRankNext"></small></div></div>'
        . '<p class="ir-gq-as" id="irGqAs" hidden></p>'
        . '<details class="ir-gq-how"><summary>' . ir_t('gq_how') . '</summary><ul>'
        . '<li>' . ir_t('gq_how1') . '</li><li>' . ir_t('gq_how2') . '</li><li>' . ir_t('gq_how3') . '</li><li>' . ir_t('gq_how4') . '</li><li>' . ir_t('gq_how5') . '</li></ul></details>'
        . '<details class="ir-gq-col"><summary>' . ir_t('gq_col') . ' <span id="irGqColN"></span></summary><div class="ir-gq-tapes" id="irGqTapes"></div></details>'
        . '<details class="ir-gq-rec-box" id="irGqRecBox"><summary>' . ir_t('gq_rec_t') . '</summary><form id="irGqRecF"><p>' . ir_t('gq_rec_i') . '</p><div><input id="irGqRecN" maxlength="16" placeholder="' . ir_t('gq_nick_ph') . '" autocomplete="nickname"><input id="irGqRecC" maxlength="9" placeholder="' . ir_t('gq_rec_code') . '" autocapitalize="characters" autocomplete="off"><button type="submit" class="ir-arc">' . ir_t('gq_rec_btn') . '</button></div><p class="ir-gq-msg" id="irGqRecMsg" role="alert" hidden></p></form></details></div>'
        . '</section>'
        // classifica
        . '<section class="ir-wrap ir-section ir-gq-board" id="irGqBoard"><p class="ir-kicker">' . ir_t('gq_b_k') . '</p><h2 class="ir-h2">' . ir_title('gq_b_t') . '</h2>'
        . '<div class="ir-gq-hs"><p class="ir-gq-hs-t" aria-hidden="true">' . ir_t('gq_hs') . '</p>'
        . '<div class="ir-gq-tabs" id="irGqBLv">' . implode('', array_map(function ($k) use ($L) { return '<button type="button" class="ir-gq-chip' . ($k === 'facile' ? ' is-on' : '') . '" data-lv="' . $k . '" style="--c:' . $L[$k]['c'] . '">' . esc_html($L[$k]['l']) . '</button>'; }, array_keys($L))) . '</div>'
        . '<div class="ir-gq-tabs ir-gq-tabs2" id="irGqBW"><button type="button" class="ir-gq-chip is-on" data-b="week">' . ir_t('gq_b_week') . '</button><button type="button" class="ir-gq-chip" data-b="all">' . ir_t('gq_b_all') . '</button></div>'
        . '<p class="ir-gq-prev" id="irGqPrev" hidden></p>'
        . '<div class="ir-gq-podium" id="irGqPodium" hidden></div>'
        . '<ol class="ir-gq-list" id="irGqList"><li class="ir-gq-empty">…</li></ol></div></section>';
    $lv = []; foreach ($L as $k => $x) $lv[$k] = ['l' => $x['l'], 'c' => $x['c'], 'x' => $x['x'], 'sec' => $x['sec']];
    $data = ['mode' => 'giochi', 'tracks' => [], 'gq' => ['url' => $s['giochi_url'] ?: (string) get_permalink(), 'lv' => $lv, 't' => ir_gq_js_texts(), 'site' => wp_parse_url(home_url('/'), PHP_URL_HOST)]];
    return $o . ir_close($data);
}
