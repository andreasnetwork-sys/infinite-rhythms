<?php
if (!defined('ABSPATH')) exit;

/* =====================================================================
   CARATTERI OSPITATI SUL SITO (niente richieste dei visitatori a Google)
   Il sito scarica UNA volta i caratteri (Anton, Monoton, Permanent Marker,
   Orbitron e, dalla 4.24.33, Fraunces, IBM Plex Sans e IBM Plex Mono per la
   grafica Cameretta; tutti con licenza libera SIL OFL) e li salva in wp-content/uploads/ir-fonts/. I visitatori li
   ricevono dal tuo sito, quindi Google non riceve i loro indirizzi IP.
   ===================================================================== */

define('IR_FONTS_SRC', 'https://fonts.googleapis.com/css2?family=Anton&family=Monoton&family=Permanent+Marker&family=Orbitron:wght@700;900'
    . '&family=Fraunces:opsz,wght,SOFT@9..144,400..700,50&family=IBM+Plex+Sans:wght@400;500;600&family=IBM+Plex+Mono:wght@400;500'
    . '&family=Inter+Tight:wght@300;400;500;600&family=JetBrains+Mono:ital,wght@0,400;0,500;1,400'
    . '&family=Syne:wght@500..800&family=Inter:wght@400..700&family=Unbounded:wght@400..700&family=Manrope:wght@400..700&family=Space+Grotesk:wght@400..700&family=Space+Mono:wght@400;700&family=Bebas+Neue&family=Press+Start+2P&family=VT323&family=Rubik+Dirt&family=Sacramento&family=Knewave&family=Mr+Dafoe&family=Sedgwick+Ave+Display&family=Yellowtail&family=Shrikhand&family=Tilt+Neon&family=Bungee&family=Kaushan+Script&family=Bodoni+Moda:ital,wght@0,400..900;1,400..900&family=Saira+Stencil+One&family=Rubik+Wet+Paint&family=Bangers&family=Pixelify+Sans:wght@400..700&display=swap');
/* sale di 1 ogni volta che cambia l'elenco qui sopra: i siti con i caratteri vecchi li riscaricano */
define('IR_FONTS_V', 8); // 4.26.46: 14 caratteri nuovi (grunge, pennello, corsivi, neon, stencil…)

/** true se i caratteri sul sito sono di una versione vecchia (mancano quelli nuovi). */
function ir_fonts_stale() {
    $f = get_option('ir_fonts');
    return !is_array($f) || (int) ($f['v'] ?? 1) < IR_FONTS_V;
}

/** URL del CSS locale dei caratteri, oppure '' se non sono ancora stati scaricati. */
function ir_fonts_url() {
    $f = get_option('ir_fonts');
    if (!is_array($f) || empty($f['css'])) return '';
    $up = wp_upload_dir(null, false);
    if (!file_exists(trailingslashit($up['basedir']) . 'ir-fonts/ir-fonts.css')) return '';
    // 4.25.1: dopo un trasloco (o un cambio di indirizzo) il foglio punta ancora al sito vecchio: si riscrive una volta con l'indirizzo di adesso
    $base = trailingslashit($up['baseurl']) . 'ir-fonts/';
    if (($f['base'] ?? '') !== $base && ir_fonts_rebase($base)) { $f['base'] = $base; $f['time'] = time(); update_option('ir_fonts', $f, true); }
    return $base . 'ir-fonts.css?ver=' . (int) $f['time'];
}

/** 4.25.1: riscrive gli indirizzi dei caratteri dentro ir-fonts.css con quello del sito di adesso. */
function ir_fonts_rebase($base) {
    $up = wp_upload_dir(null, false);
    $file = trailingslashit($up['basedir']) . 'ir-fonts/ir-fonts.css';
    $css = is_readable($file) ? file_get_contents($file) : false;
    if ($css === false || $css === '') return false;
    $new = preg_replace_callback('~url\(\s*(["\']?)https?://[^)"\']*?/ir-fonts/~i', function ($m) use ($base) { return 'url(' . $m[1] . $base; }, $css);
    if ($new === null) return false;
    if ($new !== $css && file_put_contents($file, $new) === false) return false;
    return true;
}

/** Scarica i caratteri sul sito. Restituisce true oppure un messaggio di errore. */
function ir_fonts_fetch() {
    $ua = 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/124.0 Safari/537.36';
    $r = wp_remote_get(IR_FONTS_SRC, ['timeout' => 25, 'user-agent' => $ua]);
    if (is_wp_error($r)) return 'il server non riesce a collegarsi a Google Fonts (' . $r->get_error_message() . ')';
    $css = (string) wp_remote_retrieve_body($r);
    if (wp_remote_retrieve_response_code($r) !== 200 || strpos($css, '@font-face') === false) return 'risposta non valida da Google Fonts';
    if (!preg_match_all('#url\((https://fonts\.gstatic\.com/[^)\s]+)\)#', $css, $m)) return 'nessun file di carattere trovato';
    $up = wp_upload_dir();
    $dir = trailingslashit($up['basedir']) . 'ir-fonts/';
    $url = trailingslashit($up['baseurl']) . 'ir-fonts/';
    if (!wp_mkdir_p($dir)) return 'impossibile creare la cartella ' . $dir;
    foreach (array_unique($m[1]) as $i => $src) {
        $name = 'f' . $i . '-' . substr(md5($src), 0, 8) . '.' . (pathinfo(parse_url($src, PHP_URL_PATH), PATHINFO_EXTENSION) ?: 'woff2');
        $fr = wp_remote_get($src, ['timeout' => 25, 'user-agent' => $ua]);
        if (is_wp_error($fr) || wp_remote_retrieve_response_code($fr) !== 200) return 'download di un carattere non riuscito';
        if (file_put_contents($dir . $name, wp_remote_retrieve_body($fr)) === false) return 'impossibile salvare i file in ' . $dir;
        $css = str_replace($src, $url . $name, $css);
    }
    if (file_put_contents($dir . 'ir-fonts.css', "/* Caratteri ospitati sul sito da Infinite Rhythms */\n" . $css) === false) return 'impossibile salvare il foglio dei caratteri';
    update_option('ir_fonts', ['css' => 1, 'time' => time(), 'v' => IR_FONTS_V, 'base' => trailingslashit(wp_upload_dir()['baseurl']) . 'ir-fonts/'], true);
    delete_option('ir_fonts_err');
    return true;
}

/* primo download automatico quando entri nel pannello (riprova al massimo una volta al giorno) */
add_action('admin_init', function () {
    if (!current_user_can('manage_options')) return;
    if (isset($_GET['ir_fonts_retry']) && check_admin_referer('ir_fonts_retry')) {
        delete_transient('ir_fonts_wait');
        $r = ir_fonts_fetch();
        if ($r !== true) update_option('ir_fonts_err', $r, false);
        wp_safe_redirect(admin_url('admin.php?page=ir-impostazioni&ir_fonts=' . ($r === true ? 'ok' : 'ko') . '#privacy'));
        exit;
    }
    if ((ir_fonts_url() && !ir_fonts_stale()) || get_transient('ir_fonts_wait')) return;
    set_transient('ir_fonts_wait', 1, DAY_IN_SECONDS);
    $r = ir_fonts_fetch();
    if ($r !== true) update_option('ir_fonts_err', $r, false);
});

add_action('admin_notices', function () {
    if (!current_user_can('manage_options') || (ir_fonts_url() && !ir_fonts_stale())) return;
    $err = get_option('ir_fonts_err');
    if (!$err) return;
    $old = ir_fonts_url() !== '';
    // Altervista non lascia scaricare i file al server: li scarica il tuo browser e li carica sul sito
    echo '<div class="notice notice-warning" id="irFontsNote"><p><strong>Infinite Rhythms:</strong> ' . ($old ? 'le grafiche Cameretta e Neon Noir usano caratteri nuovi (anche quelli tra cui scegliere in Impostazioni → Tutto il sito → Caratteri del sito) che non sono ancora sul tuo spazio web: per ora il sito usa caratteri di sistema. ' : 'i caratteri del sito non sono ancora sul tuo spazio web, quindi il sito usa caratteri di sistema. ')
        . '<button type="button" class="button button-primary" id="irFontsGo">Installa i caratteri adesso</button> <span id="irFontsMsg"></span></p></div>';
    ?>
    <script>
    (function(){var b=document.getElementById('irFontsGo');if(!b)return;b.addEventListener('click',function(){
      var m=document.getElementById('irFontsMsg');b.disabled=true;m.textContent='Scarico i caratteri…';
      fetch(<?php echo wp_json_encode(IR_FONTS_SRC); ?>).then(function(r){if(!r.ok)throw 0;return r.text()}).then(function(css){
        // 4.24.36: si tengono solo i blocchi "latin" (bastano per l'italiano): meno file da caricare
        var blocks=css.split(/(?=\/\*\s*[a-z-]+\s*\*\/)/).filter(function(b){return /^\/\*\s*latin\s*\*\//.test(b)});
        if(blocks.length) css=blocks.join('\n');
        var urls=(css.match(/https:\/\/fonts\.gstatic\.com\/[^)\s'"]+/g)||[]).filter(function(u,i,a){return a.indexOf(u)===i});
        if(!urls.length) throw 0;
        var nonce=<?php echo wp_json_encode(wp_create_nonce('ir_fonts_upload')); ?>;
        var done=0;
        function send(from){
          var part=urls.slice(from,from+6), last=from+6>=urls.length;
          if(!part.length&&!last) return Promise.resolve({success:true});
          return Promise.all(part.map(function(u){return fetch(u).then(function(r){if(!r.ok)throw 0;return r.blob()})})).then(function(blobs){
            var fd=new FormData();fd.append('action','ir_fonts_upload');fd.append('_ajax_nonce',nonce);
            if(last){fd.append('css',css);urls.forEach(function(u){fd.append('all[]',u)});}
            part.forEach(function(u,i){fd.append('url[]',u);fd.append('font[]',blobs[i],'f.woff2')});
            m.textContent='Carico i caratteri sul sito… '+Math.min(from+6,urls.length)+' di '+urls.length;
            return fetch(ajaxurl,{method:'POST',body:fd,credentials:'same-origin'}).then(function(r){return r.json()});
          }).then(function(r){ if(!r||!r.success) return r; return last?r:send(from+6); });
        }
        return send(0);
      }).then(function(r){
        if(r&&r.success){document.getElementById('irFontsNote').className='notice notice-success';document.getElementById('irFontsNote').innerHTML='<p><strong>Infinite Rhythms:</strong> ✔ caratteri installati sul sito. Ricarica il sito per vederli.</p>';}
        else{b.disabled=false;m.textContent='Non riuscito'+(r&&r.data?': '+r.data:'')+'. Riprova più tardi.';}
      }).catch(function(){b.disabled=false;m.textContent='Il browser non riesce a scaricare i caratteri: riprova dal Wi-Fi o più tardi.';});
    });})();
    </script>
    <?php
});
add_action('wp_ajax_ir_fonts_upload', function () {
    check_ajax_referer('ir_fonts_upload');
    if (!current_user_can('manage_options')) wp_send_json_error('permessi');
    $urls = array_map('wp_unslash', (array) ($_POST['url'] ?? []));
    $f = $_FILES['font'] ?? null;
    if ($urls && (!$f || empty($f['tmp_name']) || count($urls) !== count((array) $f['tmp_name']))) wp_send_json_error('file mancanti');
    $up = wp_upload_dir(); $dir = trailingslashit($up['basedir']) . 'ir-fonts/'; $base = trailingslashit($up['baseurl']) . 'ir-fonts/';
    if (!wp_mkdir_p($dir)) wp_send_json_error('cartella non creata');
    // 4.24.36: ogni file si chiama come l'impronta del suo indirizzo, così si può caricare a gruppi
    foreach ($urls as $i => $u) {
        if (!preg_match('~^https://fonts\.gstatic\.com/~', $u)) wp_send_json_error('indirizzo non valido');
        $tmp = $f['tmp_name'][$i]; $size = (int) $f['size'][$i];
        if (!$tmp || $size < 100 || $size > 1500000) wp_send_json_error('file non valido');
        $data = file_get_contents($tmp); $magic = substr($data, 0, 4);
        if (!in_array($magic, ['wOF2', 'wOFF', "\x00\x01\x00\x00", 'OTTO'], true)) wp_send_json_error('non è un carattere');
        $ext = $magic === 'wOF2' ? 'woff2' : ($magic === 'wOFF' ? 'woff' : 'ttf');
        foreach (glob($dir . md5($u) . '.*') ?: [] as $old) @unlink($old);
        if (file_put_contents($dir . md5($u) . '.' . $ext, $data) === false) wp_send_json_error('salvataggio non riuscito');
    }
    if (!isset($_POST['css'])) wp_send_json_success(['parziale' => true]);
    $css = wp_unslash((string) $_POST['css']);
    if (strpos($css, '@font-face') === false) wp_send_json_error('foglio non valido');
    foreach (array_map('wp_unslash', (array) ($_POST['all'] ?? [])) as $u) {
        if (!preg_match('~^https://fonts\.gstatic\.com/~', $u)) wp_send_json_error('indirizzo non valido');
        $g = glob($dir . md5($u) . '.*');
        if (!$g) wp_send_json_error('manca un file caricato');
        $css = str_replace($u, $base . basename($g[0]), $css);
    }
    $css = preg_replace('~url\((?!' . preg_quote($base, '~') . ')[^)]*\)~', 'url()', $css); // nessun indirizzo esterno nel foglio
    if (file_put_contents($dir . 'ir-fonts.css', "/* Caratteri ospitati sul sito da Infinite Rhythms */\n" . $css) === false) wp_send_json_error('foglio non salvato');
    update_option('ir_fonts', ['css' => 1, 'time' => time(), 'v' => IR_FONTS_V, 'base' => trailingslashit(wp_upload_dir()['baseurl']) . 'ir-fonts/'], true);
    delete_option('ir_fonts_err'); delete_transient('ir_fonts_wait');
    if (function_exists('ir_flush_cache')) ir_flush_cache();
    wp_send_json_success();
});
