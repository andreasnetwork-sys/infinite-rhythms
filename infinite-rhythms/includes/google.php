<?php
if (!defined('ABSPATH')) exit;
/* 4.26.228 (Andrea, 24/12/2026: "il sito ha pochissime visualizzazioni") — "🔎 Farsi trovare su Google".
   - Casella per il codice di Google Search Console (metodo "Tag HTML"): si può incollare tutto il tag o solo il codice.
     Sta nell'opzione ir_google_code e viene scritto nella Home, dove Google lo cerca.
   - "Controlla il sito": dal telefono di Andrea si aprono Home, mappa del sito, robots.txt e un decennio come li vede un visitatore,
     e si guarda che niente dica a Google di stare lontano.
   Titoli, indirizzi e mappa del sito stanno in seo.php. */

/** Dal testo incollato al solo codice. Restituisce [codice, errore]. */
function ir_gg_clean($raw) {
    $s = trim(html_entity_decode((string) $raw, ENT_QUOTES, 'UTF-8'));
    if ($s === '') return ['', ''];
    if (preg_match('~google[a-z0-9]+\.html~i', $s)) return ['', 'Questo è il metodo "File HTML". In Search Console apri invece "Tag HTML" e copia quello.'];
    if (preg_match('~google-site-verification\s*=~i', $s)) return ['', 'Questo è il codice per il dominio (DNS). In Search Console scegli "Prefisso URL" e poi "Tag HTML".'];
    if (stripos($s, 'content') !== false && preg_match('~content\s*=\s*["\'“”«]?\s*([A-Za-z0-9_-]+)~iu', $s, $m)) $s = $m[1];
    $s = trim($s, " \t\r\n\"'“”");
    if (!preg_match('~^[A-Za-z0-9_-]{20,100}$~', $s)) return ['', 'Non riconosco il codice. Torna in Search Console, apri "Tag HTML", premi "Copia" e incolla qui tutto quello che hai copiato.'];
    return [$s, ''];
}
function ir_gg_code() { return (string) get_option('ir_google_code', ''); }

add_action('wp_head', function () {
    if (is_front_page() && ($c = ir_gg_code()) !== '') echo '<meta name="google-site-verification" content="' . esc_attr($c) . '">' . "\n";
}, 1);

/** Nome della mappa del sito, da scrivere in Search Console. */
function ir_gg_map() { return defined('WPSEO_VERSION') && class_exists('WPSEO_Options') && WPSEO_Options::get('enable_xml_sitemap') ? 'sitemap_index.xml' : 'wp-sitemap.xml'; }

/** Cose che si vedono già dalle impostazioni: [ok, testo, link, scritta del link]. */
function ir_gg_settings_checks() {
    $o = [];
    $o[] = get_option('blog_public')
        ? [true, 'WordPress permette a Google di leggere il sito.', '', '']
        : [false, 'WordPress sta chiedendo a Google di NON mostrare il sito. Apri Impostazioni → Lettura, togli la spunta a "Scoraggia i motori di ricerca" e salva.', admin_url('options-reading.php'), 'Apri Lettura'];
    if (in_array(get_option('elementor_maintenance_mode_mode'), ['maintenance', 'coming_soon'], true))
        $o[] = [false, 'Elementor tiene il sito in "manutenzione": i visitatori e Google non lo vedono. Spegni la modalità manutenzione.', admin_url('admin.php?page=elementor-tools#tab-maintenance_mode'), 'Apri Elementor'];
    $host = wp_parse_url(home_url('/'), PHP_URL_HOST);
    $urls = ['Amarcord' => ir_anni_url()];
    foreach (ir_pages() as $p) $urls[$p['nome']] = $p['url'];
    $bad = 0;
    foreach ($urls as $n => $u) {
        $h = wp_parse_url($u, PHP_URL_HOST);
        if ($h && $h !== $host) { $bad++; $o[] = [false, 'La pagina "' . $n . '" ha un indirizzo diverso dal resto del sito (' . $h . '). Si cambia in Impostazioni.', admin_url('admin.php?page=ir-impostazioni'), 'Apri Impostazioni']; continue; }
        $id = url_to_postid($u); if (!$id) continue;
        if (defined('WPSEO_VERSION') && (string) get_post_meta($id, '_yoast_wpseo_meta-robots-noindex', true) === '1') { $bad++; $o[] = [false, 'In Yoast la pagina "' . $n . '" è nascosta a Google. Aprila, scendi al riquadro Yoast → Avanzate e scegli "Sì" a mostrarla nei risultati di ricerca.', (string) get_edit_post_link($id, 'raw'), 'Apri la pagina']; }
    }
    if (!$bad) $o[] = [true, 'Nessuna pagina musicale è nascosta a Google.', '', ''];
    if ($n = count(ir_cz_map())) $o[] = [true, number_format_i18n($n) . ' canzoni hanno la loro pagina nella mappa per Google (solo quelle con un "Lo sapevi che…" completo).', '', '']; // 4.26.244
    return $o;
}

add_action('admin_menu', function () {
    add_submenu_page('infinite-rhythms', 'Farsi trovare su Google', '🔎 Farsi trovare su Google', 'manage_options', 'ir-google', 'ir_gg_page');
}, 34);

function ir_gg_page() {
    if (!current_user_can('manage_options')) return;
    $msg = ''; $bad = '';
    if (isset($_POST['ir_gg_do']) && check_admin_referer('ir_gg')) {
        list($c, $bad) = ir_gg_clean(wp_unslash((string) ($_POST['ir_gg_code'] ?? '')));
        if ($bad === '') { update_option('ir_google_code', $c, true); $msg = $c !== '' ? 'Codice salvato. Ora torna in Search Console e premi "Verifica".' : 'Codice tolto.'; }
    }
    $code = ir_gg_code(); $home = home_url('/'); $map = ir_gg_map();
    $dec = ''; foreach (ir_seo_map_urls() as $u) if (strpos($u, 'dec=') !== false) { $dec = $u; break; }
    $js = ['home' => $home, 'map' => home_url('/' . $map), 'robots' => home_url('/robots.txt'), 'dec' => $dec, 'code' => $code, 'pub' => (int) get_option('blog_public')];
    ?>
    <div class="wrap ir-gg"><h1>🔎 Farsi trovare su Google</h1>
    <style>
      .ir-gg .card{max-width:760px;padding:14px 16px;margin:12px 0;box-sizing:border-box}
      .ir-gg .card h2{margin-top:0}.ir-gg .card p,.ir-gg .card li{font-size:15px;line-height:1.5}
      .ir-gg textarea{width:100%;box-sizing:border-box;font-size:16px;font-family:monospace}
      .ir-gg .cp{display:flex;align-items:center;gap:8px;flex-wrap:wrap;margin:6px 0 10px}
      .ir-gg .cp code{font-size:15px;padding:8px 10px;overflow-wrap:anywhere;border-radius:4px}
      .ir-gg .button{min-height:42px;font-size:15px;display:inline-flex;align-items:center}
      .ir-gg ol{margin-left:22px}.ir-gg li{margin-bottom:10px}
      .ir-gg .chk{list-style:none;margin:10px 0 0;padding:0}.ir-gg .chk li{display:flex;gap:10px;margin:0;padding:9px 0;border-top:1px solid #eee}
      .ir-gg .chk li>span{flex:0 0 24px}.ir-gg .chk a{white-space:nowrap}
      @media(max-width:782px){.ir-gg .button-primary{width:100%;justify-content:center}}
    </style>
    <?php if ($msg): ?><div class="notice notice-success"><p><?php echo esc_html($msg); ?></p></div><?php endif; ?>
    <?php if ($bad): ?><div class="notice notice-error"><p><?php echo esc_html($bad); ?></p></div><?php endif; ?>

    <div class="card"><h2>1. Aggiungi il sito in Search Console</h2>
      <ol>
        <li>Apri Search Console con il tuo account Google.<br><a class="button" href="https://search.google.com/search-console/welcome?hl=it" target="_blank" rel="noopener">↗ Apri Search Console</a></li>
        <li>Scegli il riquadro <b>Prefisso URL</b> (non "Dominio") e incolla questo indirizzo:
          <div class="cp"><code><?php echo esc_html($home); ?></code><button type="button" class="button" data-gg-copy="<?php echo esc_attr($home); ?>">Copia</button></div></li>
        <li>Premi <b>Continua</b>. Tra i metodi di verifica apri <b>Tag HTML</b> e premi <b>Copia</b>. Lascia aperta quella pagina.</li>
      </ol>
    </div>

    <div class="card"><h2>2. Incolla qui il codice</h2>
      <form method="post" id="irGgForm"><?php wp_nonce_field('ir_gg'); ?>
        <textarea name="ir_gg_code" id="irGgCode" rows="3" autocomplete="off" autocapitalize="off" spellcheck="false" placeholder="Incolla tutto quello che hai copiato"><?php echo esc_textarea($code); ?></textarea>
        <p><button class="button button-primary" name="ir_gg_do" value="1">Salva il codice</button></p>
      </form>
      <p><?php echo $code !== '' ? '✅ Il codice è nella Home. Non toglierlo neanche dopo la verifica: Google lo ricontrolla.' : 'Nessun codice salvato per ora.'; ?></p>
      <p>Poi torna in Search Console e premi <b>Verifica</b>.</p>
    </div>

    <div class="card"><h2>3. Dai a Google la mappa del sito</h2>
      <p>In Search Console apri il menu <b>☰ → Sitemap</b>. Nella casella "Aggiungi una nuova Sitemap" scrivi questo nome e premi <b>Invia</b>:</p>
      <div class="cp"><code><?php echo esc_html($map); ?></code><button type="button" class="button" data-gg-copy="<?php echo esc_attr($map); ?>">Copia</button></div>
      <p>Se la casella non accetta il nome da solo, incolla l'indirizzo intero:</p>
      <div class="cp"><code><?php echo esc_html($js['map']); ?></code><button type="button" class="button" data-gg-copy="<?php echo esc_attr($js['map']); ?>">Copia</button></div>
    </div>

    <div class="card"><h2>Controlla il sito</h2>
      <p>Guarda il sito come lo vede un visitatore e dice se qualcosa blocca Google.</p>
      <button type="button" class="button" id="irGgRun">Controlla di nuovo</button>
      <ul class="chk" id="irGgOut"><?php foreach (ir_gg_settings_checks() as $c): ?>
        <li><span><?php echo $c[0] ? '✅' : '⚠️'; ?></span><div><?php echo esc_html($c[1]); ?><?php if ($c[2] !== ''): ?> <a href="<?php echo esc_url($c[2]); ?>"><?php echo esc_html($c[3]); ?></a><?php endif; ?></div></li>
      <?php endforeach; ?></ul>
      <ul class="chk" id="irGgLive" style="margin-top:0" aria-live="polite"></ul>
    </div>
    </div>
    <script>(function(){
      var C=<?php echo wp_json_encode($js, JSON_HEX_TAG | JSON_HEX_AMP | JSON_UNESCAPED_SLASHES); ?>,L=document.getElementById('irGgLive'),B=document.getElementById('irGgRun');
      // si manda solo il codice: alcuni server bloccano i moduli che contengono pezzi di HTML
      document.getElementById('irGgForm').addEventListener('submit',function(){var t=document.getElementById('irGgCode'),m=/content\s*=\s*["'“”«]?\s*([A-Za-z0-9_-]+)/i.exec(t.value);if(m)t.value=m[1];});
      document.addEventListener('click',function(e){var b=e.target.closest&&e.target.closest('[data-gg-copy]');if(!b)return;var u=b.getAttribute('data-gg-copy');
        var ok=function(){b.textContent='Copiato';setTimeout(function(){b.textContent='Copia';},1500);};
        if(navigator.clipboard&&navigator.clipboard.writeText)navigator.clipboard.writeText(u).then(ok,function(){prompt('Copia:',u);});else prompt('Copia:',u);});
      function row(ok,t){var li=document.createElement('li'),s=document.createElement('span'),d=document.createElement('div');s.textContent=ok?'✅':'⚠️';d.textContent=t;li.appendChild(s);li.appendChild(d);L.appendChild(li);}
      function get(u){return fetch(u,{credentials:'omit',cache:'no-store'}).then(function(r){return r.text().then(function(t){return {s:r.status,t:t,x:r.headers.get('X-Robots-Tag')||''};});});}
      function doc(t){return new DOMParser().parseFromString(t,'text/html');}
      function hidden(r,d){var m=d.querySelector('meta[name="robots" i]');return /noindex/i.test(r.x+' '+(m?m.content:''));}
      function step(u,f,name){return get(u).then(f).catch(function(){row(false,name+': non riesco ad aprirla da qui. Controlla la connessione e riprova.');});}
      function run(){L.textContent='';B.disabled=true;
        step(C.home,function(r){var d=doc(r.t);
          if(r.s!==200)return row(false,'La Home risponde con un errore ('+r.s+').');
          row(!hidden(r,d),hidden(r,d)?'La Home dice a Google di non mostrarla (noindex).':'La Home si apre e Google può mostrarla.');
          if(C.code){var ok=[].some.call(d.querySelectorAll('meta[name="google-site-verification"]'),function(m){return m.content===C.code;});
            row(ok,ok?'Il codice di Google è nella Home: puoi premere "Verifica".':'Il codice è salvato ma nella Home non si vede ancora: di solito è la memoria (cache) del sito. Svuotala o riprova tra qualche minuto.');}
        },'Home')
        .then(function(){if(!C.pub)return;return step(C.map,function(r){var n=(r.t.match(/<loc>/g)||[]).length;var ok=r.s===200&&/<(sitemapindex|urlset)/.test(r.t)&&n>0;row(ok,ok?'La mappa del sito funziona.':'La mappa del sito non si apre ('+r.s+'). In Impostazioni → Permalink premi "Salva le modifiche" e riprova.');},'Mappa del sito');})
        .then(function(){return step(C.robots,function(r){var b=r.s===200&&/^\s*Disallow:\s*\/\s*$/mi.test(r.t);row(!b,b?'Il file robots.txt contiene un blocco su tutto il sito: mandami uno screenshot di '+C.robots:'Il file robots.txt non blocca il sito.');},'robots.txt');})
        .then(function(){if(!C.dec||!C.pub)return;return step(C.dec,function(r){var d=doc(r.t),l=d.querySelector('link[rel="canonical"]'),ok=r.s===200&&!hidden(r,d)&&l&&/[?&]dec=/.test(l.href);row(ok,ok?'I decenni hanno ognuno il suo indirizzo per Google.':'I decenni risultano ancora doppioni per Google: mandami uno screenshot di questa pagina.');},'Pagina di un decennio');})
        .then(function(){B.disabled=false;});}
      B.addEventListener('click',run);run();
    })();</script>
    <?php
}
