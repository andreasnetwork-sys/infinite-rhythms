<?php
if (!defined('ABSPATH')) exit;
/* 4.24.30 — "📥 Esporta in Excel": tutti i brani in un file .xlsx.
   Primo foglio "Riepilogo" (quanti brani per pagina e decennio, totale generale), poi un foglio per ogni pagina e decennio
   (es. "Rock '80"), nello stesso ordine del sito, con il numero nel decennio e il numero generale.
   Il file .xlsx si costruisce con ZipArchive (estensione standard di PHP); se manca, si scarica un file CSV. */

add_action('admin_post_ir_export_xlsx', function () {
    if (!current_user_can('edit_posts')) wp_die('Non hai i permessi.');
    check_admin_referer('ir_export_xlsx');
    @set_time_limit(120);
    global $wpdb;
    // 4.26.158: "solo=dv" = solo i brani "⚠ Da verificare", con i dubbi dell'IA e la colonna Fonti (per farli controllare e reimportarli)
    $onlyDv = (($_GET['solo'] ?? '') === 'dv');
    // 4.26.160: "solo=fr" = solo i brani con le "💬 Frasi fatte" nel Lo sapevi che… (per riscriverli e reimportarli)
    $onlyFr = (($_GET['solo'] ?? '') === 'fr');
    $special = $onlyDv || $onlyFr;
    $onlyG = sanitize_key($_GET['g'] ?? '');

    // tutti i brani non cestinati, nell'ordine del sito
    $rows = $wpdb->get_results("SELECT p.ID, p.post_title, p.post_status, p.menu_order,
        MAX(CASE WHEN m.meta_key='_ir_genere' THEN m.meta_value END) genere,
        MAX(CASE WHEN m.meta_key='_ir_artista' THEN m.meta_value END) artista,
        MAX(CASE WHEN m.meta_key='_ir_anno' THEN m.meta_value END) anno,
        MAX(CASE WHEN m.meta_key='_ir_versione' THEN m.meta_value END) versione,
        MAX(CASE WHEN m.meta_key='_ir_youtube' THEN m.meta_value END) youtube,
        MAX(CASE WHEN m.meta_key='_ir_curiosita' THEN m.meta_value END) curiosita,
        MAX(CASE WHEN m.meta_key='_ir_ai_check' THEN m.meta_value END) dv,
        MAX(CASE WHEN m.meta_key='_ir_fonti' THEN m.meta_value END) fonti
        FROM {$wpdb->posts} p LEFT JOIN {$wpdb->postmeta} m ON m.post_id=p.ID
          AND m.meta_key IN ('_ir_genere','_ir_artista','_ir_anno','_ir_versione','_ir_youtube','_ir_curiosita','_ir_ai_check','_ir_fonti')
        WHERE p.post_type='ir_brano' AND p.post_status NOT IN ('trash','auto-draft','inherit')
        GROUP BY p.ID ORDER BY p.menu_order ASC, p.post_date ASC, p.ID ASC", ARRAY_A);
    if ($onlyDv) $rows = array_values(array_filter($rows, function ($r) use ($onlyG) {
        $dv = array_filter((array) maybe_unserialize($r['dv']));
        return $dv && ($onlyG === '' || (string) $r['genere'] === $onlyG) && !(function_exists('ir_no_cur') && ir_no_cur($r['genere'])); // 4.26.159: niente House/Live Party
    }));
    if ($onlyFr) {
        $frIds = array_flip(function_exists('ir_cliche_ids') ? ir_cliche_ids() : []);
        $rows = array_values(array_filter($rows, function ($r) use ($frIds, $onlyG) {
            return isset($frIds[(int) $r['ID']]) && ($onlyG === '' || (string) $r['genere'] === $onlyG) && !(function_exists('ir_no_cur') && ir_no_cur($r['genere']));
        }));
    }

    $defs = ir_decade_defs();
    $sheets = [];   // nome foglio => righe
    $summary = [];  // [pagina, decennio, numero]
    $total = 0;
    foreach (ir_genres() as $g => $info) {
        $page = ir_page($g);
        $decs = $page ? ir_page_decs($page) : [];
        $byDec = []; $gn = 0;
        foreach ($rows as $r) {
            if ((string) $r['genere'] !== (string) $g) continue;
            $gn++;
            $d = $decs ? ir_dec_of((int) $r['anno'], $decs) : '';
            if ((int) $r['anno'] <= 0 && $decs) $d = 'x'; // senza anno
            $byDec[$d][] = $r + ['gn' => $gn];
        }
        if (!$gn) continue;
        $order = $decs ? array_merge($decs, ['x']) : [''];
        foreach ($order as $d) {
            if (empty($byDec[$d])) continue;
            $label = $info['label'] . ($d === '' ? '' : ($d === 'x' ? ' senza anno' : ' ' . ($defs[$d]['b'] ?? $d)));
            $name = ir_xls_sheet_name($label, array_keys($sheets));
            $out = []; $n = 0;
            foreach ($byDec[$d] as $r) {
                $n++;
                $cur = ir_cur_to_text((string) $r['curiosita']);
                $yt = trim((string) $r['youtube']);
                if ($yt !== '' && !preg_match('~^https?://~', $yt)) $yt = 'https://www.youtube.com/watch?v=' . $yt;
                $dv = maybe_unserialize($r['dv']);
                $out[] = [(int) $r['ID'], $special ? '' : $n, $special ? '' : (int) $r['gn'], $info['label'], html_entity_decode((string) $r['post_title'], ENT_QUOTES, 'UTF-8'), (string) $r['artista'],
                    (int) $r['anno'] ?: '', (string) $r['versione'], $yt, $cur, $yt === '' ? 'manca' : 'sì', $cur === '' ? 'manca' : 'sì',
                    !empty($dv) ? 'sì' : '', $r['post_status'] === 'publish' ? 'pubblicato' : 'bozza'];
                if ($onlyDv) { $out[count($out) - 1][] = implode("\n", array_map('strval', array_filter((array) $dv))); $out[count($out) - 1][] = (string) $r['fonti']; }
                if ($onlyFr) { $found = []; foreach (ir_cliche_list() as $f) if (stripos((string) $r['curiosita'], $f) !== false) $found[] = $f; $out[count($out) - 1][] = implode("\n", $found); $out[count($out) - 1][] = (string) $r['fonti']; }
            }
            $sheets[$name] = $out;
            $summary[] = [$info['label'], $d === '' ? '—' : ($d === 'x' ? 'senza anno' : ($defs[$d]['b'] ?? $d)), count($out)];
        }
        $summary[] = [$info['label'], 'Totale pagina', $gn];
        $total += $gn;
    }
    // brani senza pagina
    $known = array_keys(ir_genres()); $orph = [];
    if (!$special) foreach ($rows as $r) if (!in_array((string) $r['genere'], $known, true)) $orph[] = [(int) $r['ID'], count($orph) + 1, '', '', html_entity_decode((string) $r['post_title'], ENT_QUOTES, 'UTF-8'), (string) $r['artista'], (int) $r['anno'] ?: '', (string) $r['versione'], '', ir_cur_to_text((string) $r['curiosita']), '', '', '', $r['post_status']];
    if ($orph) { $sheets[ir_xls_sheet_name('Senza pagina', array_keys($sheets))] = $orph; $summary[] = ['Senza pagina', '', count($orph)]; $total += count($orph); }

    $head = ir_xls_headers();
    if ($onlyDv) $head = array_merge($head, ['Dubbi dell’IA', 'Fonti']);
    if ($onlyFr) $head = array_merge($head, ['Frasi fatte trovate', 'Fonti']);
    $sumHead = ['Pagina', 'Decennio', 'Brani'];
    $summary[] = ['TOTALE GENERALE', '', $total];
    $fname = 'infinite-rhythms-' . ($onlyDv ? 'da-verificare-' . ($onlyG !== '' ? $onlyG . '-' : '') : ($onlyFr ? 'frasi-fatte-' . ($onlyG !== '' ? $onlyG . '-' : '') : 'brani-')) . wp_date('Y-m-d');

    if (!class_exists('ZipArchive')) { // piano B: un unico CSV
        nocache_headers();
        header('Content-Type: text/csv; charset=utf-8');
        header('Content-Disposition: attachment; filename="' . $fname . '.csv"');
        $fh = fopen('php://output', 'w'); fwrite($fh, "\xEF\xBB\xBF");
        fputcsv($fh, array_merge(['Foglio'], $head), ';', '"', '\\');
        foreach ($sheets as $sn => $rs) foreach ($rs as $r) fputcsv($fh, array_merge([$sn], $r), ';', '"', '\\');
        fclose($fh); exit;
    }

    $tmp = wp_tempnam($fname . '.xlsx');
    $zip = new ZipArchive();
    if ($zip->open($tmp, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) wp_die('Non riesco a creare il file Excel.');
    $all = ['Riepilogo' => ['head' => $sumHead, 'rows' => $summary, 'w' => [24, 16, 10]]];
    foreach ($sheets as $sn => $rs) $all[$sn] = ['head' => $head, 'rows' => $rs, 'w' => $special ? [8, 9, 9, 12, 36, 26, 7, 16, 34, 90, 8, 10, 10, 11, 50, 50] : [8, 9, 9, 12, 36, 26, 7, 16, 34, 90, 8, 10, 10, 11], 'wrap' => 9];
    $i = 0; $wbSheets = ''; $wbRels = ''; $ctSheets = '';
    foreach ($all as $sn => $sh) {
        $i++;
        $zip->addFromString("xl/worksheets/sheet$i.xml", ir_xls_sheet($sh['head'], $sh['rows'], $sh['w'], $sn === 'Riepilogo', $sh['wrap'] ?? -1));
        $wbSheets .= '<sheet name="' . ir_xls_esc($sn) . '" sheetId="' . $i . '" r:id="rId' . $i . '"/>';
        $wbRels .= '<Relationship Id="rId' . $i . '" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/worksheet" Target="worksheets/sheet' . $i . '.xml"/>';
        $ctSheets .= '<Override PartName="/xl/worksheets/sheet' . $i . '.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml"/>';
    }
    $x = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>';
    $zip->addFromString('[Content_Types].xml', $x . '<Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types"><Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/><Default Extension="xml" ContentType="application/xml"/><Override PartName="/xl/workbook.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.sheet.main+xml"/><Override PartName="/xl/styles.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.styles+xml"/>' . $ctSheets . '</Types>');
    $zip->addFromString('_rels/.rels', $x . '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships"><Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument" Target="xl/workbook.xml"/></Relationships>');
    $zip->addFromString('xl/workbook.xml', $x . '<workbook xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships"><sheets>' . $wbSheets . '</sheets></workbook>');
    $zip->addFromString('xl/_rels/workbook.xml.rels', $x . '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">' . $wbRels . '<Relationship Id="rId' . ($i + 1) . '" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/styles" Target="styles.xml"/></Relationships>');
    // stili: 0 normale, 1 intestazione (grassetto bianco su rosa), 2 totale (grassetto)
    $zip->addFromString('xl/styles.xml', $x . '<styleSheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main"><fonts count="3"><font><sz val="11"/><name val="Calibri"/></font><font><b/><sz val="11"/><color rgb="FFFFFFFF"/><name val="Calibri"/></font><font><b/><sz val="11"/><name val="Calibri"/></font></fonts><fills count="3"><fill><patternFill patternType="none"/></fill><fill><patternFill patternType="gray125"/></fill><fill><patternFill patternType="solid"><fgColor rgb="FFFF2A8A"/><bgColor indexed="64"/></patternFill></fill></fills><borders count="1"><border><left/><right/><top/><bottom/><diagonal/></border></borders><cellStyleXfs count="1"><xf numFmtId="0" fontId="0" fillId="0" borderId="0"/></cellStyleXfs><cellXfs count="4"><xf numFmtId="0" fontId="0" fillId="0" borderId="0" xfId="0"/><xf numFmtId="0" fontId="1" fillId="2" borderId="0" xfId="0" applyFont="1" applyFill="1"/><xf numFmtId="0" fontId="2" fillId="0" borderId="0" xfId="0" applyFont="1"/><xf numFmtId="0" fontId="0" fillId="0" borderId="0" xfId="0" applyAlignment="1"><alignment wrapText="1" vertical="top"/></xf></cellXfs><cellStyles count="1"><cellStyle name="Normal" xfId="0" builtinId="0"/></cellStyles></styleSheet>');
    $zip->close();

    nocache_headers();
    header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
    header('Content-Disposition: attachment; filename="' . $fname . '.xlsx"');
    header('Content-Length: ' . filesize($tmp));
    readfile($tmp); @unlink($tmp);
    exit;
});

/** Nome di foglio valido per Excel: massimo 31 caratteri, senza : \ / ? * [ ], non inizia/finisce con apostrofo, unico. */
function ir_xls_sheet_name($label, $used) {
    $n = trim(str_replace([':', '\\', '/', '?', '*', '[', ']'], ' ', $label));
    $n = trim(mb_substr($n, 0, 31), " '");
    if ($n === '') $n = 'Foglio';
    $base = $n; $k = 2;
    while (in_array($n, $used, true)) $n = mb_substr($base, 0, 27) . ' ' . $k++;
    return $n;
}
function ir_xls_esc($s) { return htmlspecialchars(preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F]/', '', (string) $s), ENT_QUOTES | ENT_XML1, 'UTF-8'); }
function ir_xls_col($i) { $s = ''; $i++; while ($i > 0) { $m = ($i - 1) % 26; $s = chr(65 + $m) . $s; $i = intdiv($i - 1, 26); } return $s; }
/** Un foglio: riga 1 intestazione (bloccata), poi i dati; numeri come numeri, testi come testo. */
function ir_xls_sheet($head, $rows, $widths, $boldTotals = false, $wrapCol = -1) {
    $cols = '<cols>'; foreach ($widths as $i => $w) $cols .= '<col min="' . ($i + 1) . '" max="' . ($i + 1) . '" width="' . $w . '" customWidth="1"/>'; $cols .= '</cols>';
    $xml = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?><worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main"><sheetViews><sheetView workbookViewId="0"><pane ySplit="1" topLeftCell="A2" activePane="bottomLeft" state="frozen"/></sheetView></sheetViews>' . $cols . '<sheetData>';
    $all = array_merge([$head], $rows);
    foreach ($all as $ri => $r) {
        $rn = $ri + 1;
        $st = $ri === 0 ? 1 : (($boldTotals && (($r[1] ?? '') === 'Totale pagina' || ($r[0] ?? '') === 'TOTALE GENERALE')) ? 2 : 0);
        $xml .= '<row r="' . $rn . '">';
        foreach (array_values($r) as $ci => $v) {
            $ref = ir_xls_col($ci) . $rn; $sx = $st ?: (($ri > 0 && $ci === $wrapCol) ? 3 : 0); $s = $sx ? ' s="' . $sx . '"' : '';
            if (is_int($v) || is_float($v)) $xml .= '<c r="' . $ref . '"' . $s . '><v>' . $v . '</v></c>';
            elseif ((string) $v !== '') $xml .= '<c r="' . $ref . '" t="inlineStr"' . $s . '><is><t xml:space="preserve">' . ir_xls_esc($v) . '</t></is></c>';
        }
        $xml .= '</row>';
    }
    return $xml . '</sheetData></worksheet>';
}

/** Intestazioni delle colonne (le usa anche l'importazione, che riconosce le colonne dal nome). */
function ir_xls_headers() {
    return ['ID (non toccare)', 'N° nel decennio', 'N° generale', 'Pagina', 'Titolo', 'Artista', 'Anno', 'Versione', 'Video YouTube', 'Lo sapevi che…',
        'Video', 'C’è il Lo sapevi', 'Da verificare', 'Stato'];
}

/* Il testo "Lo sapevi che…" in Excel, senza HTML ma con la stessa struttura:
   "## Titoletto" = titoletto, "- testo" = punto dell'elenco, **parola** = grassetto, le altre righe = paragrafi. */
function ir_cur_to_text($html) {
    $h = (string) $html;
    if (trim(wp_strip_all_tags($h)) === '') return '';
    $h = preg_replace('~\r~', '', $h);
    $h = preg_replace('~<\s*(strong|b)\b[^>]*>(.*?)<\s*/\s*\1\s*>~is', '**$2**', $h);
    $h = preg_replace('~<h[1-6][^>]*>(.*?)</h[1-6]>~is', "\n## $1\n", $h);
    $h = preg_replace('~<li[^>]*>(.*?)</li>~is', "\n- $1\n", $h);
    $h = preg_replace('~<br\s*/?>~i', "\n", $h);
    $h = preg_replace('~</?(p|div|ul|ol)\b[^>]*>~i', "\n", $h);
    $h = html_entity_decode(wp_strip_all_tags($h), ENT_QUOTES, 'UTF-8');
    $lines = [];
    foreach (explode("\n", $h) as $l) { $l = trim(preg_replace('/[ \t\x{00A0}]+/u', ' ', $l)); if ($l !== '') $lines[] = $l; }
    return implode("\n", $lines);
}
function ir_text_to_cur($t) {
    $t = str_replace(["\r\n", "\r"], "\n", (string) $t);
    $out = ''; $inUl = false;
    $fmt = function ($s) { return preg_replace('/\*\*(.+?)\*\*/u', '<strong>$1</strong>', esc_html($s)); };
    foreach (explode("\n", $t) as $l) {
        $l = trim($l); if ($l === '') continue;
        if (preg_match('/^[-•·*]\s+(.*)$/u', $l, $m) && strpos($l, '**') !== 0) { if (!$inUl) { $out .= '<ul>'; $inUl = true; } $out .= '<li>' . $fmt($m[1]) . '</li>'; continue; }
        if ($inUl) { $out .= '</ul>'; $inUl = false; }
        if (preg_match('/^#{1,6}\s*(.+)$/u', $l, $m)) $out .= '<h4>' . $fmt($m[1]) . '</h4>';
        else $out .= '<p>' . $fmt($l) . '</p>';
    }
    if ($inUl) $out .= '</ul>';
    return $out;
}
