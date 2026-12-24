/* Infinite Rhythms — motore "Compila con l'IA" (solo Bacheca).
   Fonti: Wikipedia (canzone + cartone/film), Discogs (dati del disco, CC0), poi Gemini scrive la scheda.
   Tutto parte dal browser: il server gratuito di Altervista non può collegarsi a siti esterni. */
(function () {
  var C = window.IRAI_CFG || {};
  function norm(x) { return String(x || '').toLowerCase().normalize('NFD').replace(/[̀-ͯ]/g, '').replace(/[^a-z0-9]+/g, ' ').trim(); }
  function esc(s) { return String(s == null ? '' : s).replace(/[<>&"]/g, function (c) { return { '<': '&lt;', '>': '&gt;', '&': '&amp;', '"': '&quot;' }[c]; }); }
  function jget(u) { return fetch(u).then(function (r) { return r.json(); }); }
  function strip(h) { var d = document.createElement('div'); d.innerHTML = h; return (d.textContent || '').replace(/\n{3,}/g, '\n\n').trim(); }
  function clean(h) { return String(h || '').replace(/<(\/?)(script|style|iframe)[^>]*>/gi, '').trim(); }

  /* ---------- Wikipedia: la voce della canzone ---------- */
  var SONG = /(singolo|brano|canzone|single|song|track)/i;
  var SKIP = {
    it: /^(Tracce|Tracce?\s.*|Tracklist|Classifiche.*|Certificazioni|Formazione|Note|Collegamenti esterni|Altri progetti|Voci correlate|Bibliografia|Successione.*|Cronologia.*|Crediti)$/i,
    en: /^(Track listings?|Charts?.*|Weekly charts|Year-end charts|Certifications.*|Personnel|Credits.*|References|External links|See also|Notes|Release history|Sales.*)$/i
  };
  function song(lang, artist, title) {
    var A = 'https://' + lang + '.wikipedia.org/w/api.php?origin=*&format=json&';
    var ak = norm(artist).split(' ').filter(function (w) { return w.length > 2; })[0] || norm(artist), tk = norm(title);
    var tries = lang === 'it' ? [title + ' (' + artist + ')', title + ' (singolo)', title + ' (brano musicale)', title + ' (canzone)', title]
                              : [title + ' (' + artist + ' song)', title + ' (song)', title + ' (' + artist + ')', title];
    function ok(ex) { ex = norm(ex || ''); return SONG.test(ex) && ex.indexOf(ak) >= 0; }
    function search() {
      return jget(A + 'action=query&list=search&srlimit=10&srsearch=' + encodeURIComponent('"' + title + '" ' + artist)).then(function (r) {
        var res = (r.query && r.query.search) || [], hit = res.filter(function (h) { return norm(h.title).indexOf(tk) >= 0 && norm(h.snippet).indexOf(ak) >= 0; })[0];
        if (!hit) return null;
        return jget(A + 'action=query&redirects=1&prop=extracts&exintro=1&explaintext=1&titles=' + encodeURIComponent(hit.title)).then(function (r) { var pg = r.query.pages[Object.keys(r.query.pages)[0]]; return ok(pg.extract) ? pg.title : null; });
      });
    }
    return Promise.all(tries.map(function (t) {
      return jget(A + 'action=query&redirects=1&prop=extracts|pageprops&exintro=1&explaintext=1&ppprop=disambiguation&titles=' + encodeURIComponent(t)).then(function (r) {
        var pg = r.query && r.query.pages && r.query.pages[Object.keys(r.query.pages)[0]];
        return pg && !pg.missing && !(pg.pageprops && 'disambiguation' in pg.pageprops) && ok(pg.extract) ? pg.title : null;
      }, function () { return null; });
    })).then(function (f) { return f.filter(Boolean)[0] || search(); }).then(function (t) {
      if (!t) return null;
      return jget(A + 'action=query&redirects=1&prop=extracts|info&explaintext=1&exsectionformat=wiki&inprop=url&titles=' + encodeURIComponent(t)).then(function (r) {
        var pg = r.query.pages[Object.keys(r.query.pages)[0]], out = [], skip = false;
        String(pg.extract || '').split(/\n+/).forEach(function (l) {
          l = l.trim(); if (!l) return; var h = l.match(/^(=+)\s*(.*?)\s*=+$/);
          if (h) { if (h[1].length === 2) skip = SKIP[lang].test(h[2]); if (!skip) out.push('<h4>' + esc(h[2]) + '</h4>'); return; }
          if (!skip) out.push('<p>' + esc(l) + '</p>');
        });
        out = out.filter(function (x, n) { return !(/^<h4>/.test(x) && (n === out.length - 1 || /^<h4>/.test(out[n + 1]))); });
        return { title: pg.title, url: pg.fullurl, lang: lang, html: out.join('\n') + '\n<p><em>Fonte: <a href="' + pg.fullurl + '" target="_blank" rel="noopener">Wikipedia – ' + esc(pg.title) + '</a> (testo con licenza CC BY-SA)</em></p>' };
      });
    });
  }

  /* ---------- Wikipedia: l'opera (cartone, film, serie) da cui viene la sigla ---------- */
  var WORK = /(sigla|colonna sonora|tema musicale|anime|serie animata|cartone animat|cartoni animati|film|telefilm|serie televisiva|manga)/i;
  function opera(q) {
    var A = 'https://it.wikipedia.org/w/api.php?origin=*&format=json&';
    q = String(q).replace(/[\(\[].*?[\)\]]/g, '').replace(/\b(sigla|theme|tema)\b/ig, '').trim(); var key = norm(q);
    if (!key) return Promise.resolve(null);
    var pick = function (t) {
      return jget(A + 'action=query&redirects=1&prop=extracts|info|pageprops&explaintext=1&exsectionformat=wiki&inprop=url&ppprop=disambiguation&titles=' + encodeURIComponent(t)).then(function (r) {
        var pg = r.query && r.query.pages && r.query.pages[Object.keys(r.query.pages)[0]];
        if (!pg || pg.missing || (pg.pageprops && 'disambiguation' in pg.pageprops)) return null;
        var txt = String(pg.extract || ''), intro = txt.split(/\n==/)[0];
        if (!/(serie animata|anime|cartone|film|telefilm|serie televisiva|manga|fumetto|videogioco)/i.test(intro)) return null;
        var out = [intro.trim()], keep = false;
        txt.split('\n').forEach(function (l) { var h = l.match(/^(=+)\s*(.*?)\s*=+$/); if (h) { if (h[1].length === 2) keep = /^(Trama|Storia|Personaggi|Ambientazione|Produzione|Edizione italiana|Distribuzione|Accoglienza|Curiosità)/i.test(h[2]); if (keep) out.push('## ' + h[2]); return; } if (keep && l.trim()) out.push(l.trim()); });
        return { title: pg.title, url: pg.fullurl, text: out.join('\n').slice(0, 7000) };
      });
    };
    var tries = [q + ' (serie animata)', q + ' (anime)', q, q + ' (film)'];
    return Promise.all(tries.map(function (t) { return pick(t).catch(function () { return null; }); })).then(function (f) {
      var hit = f.filter(Boolean)[0]; if (hit) return hit;
      return jget(A + 'action=query&list=search&srlimit=8&srsearch=' + encodeURIComponent(q + ' serie animata OR anime OR cartone OR film')).then(function (r) {
        var h = ((r.query && r.query.search) || []).filter(function (x) { return norm(x.title).indexOf(key) >= 0 && /(serie animata|anime|cartone|film|telefilm|manga)/i.test(x.snippet); })[0];
        return h ? pick(h.title) : null;
      });
    }).catch(function () { return null; });
  }

  /* ---------- Discogs: i dati del disco (etichetta, formato, produttori, remix) — dati CC0 ---------- */
  function dname(n) { return String(n || '').replace(/\s\(\d+\)$/, '').replace(/\*$/, '').trim(); }
  function discogs(artist, title) {
    if (!C.dtoken) return Promise.resolve(null);
    var B = 'https://api.discogs.com/', tok = 'token=' + encodeURIComponent(C.dtoken);
    var j = function (u) {
      return fetch(u + (u.indexOf('?') < 0 ? '?' : '&') + tok).then(function (r) {
        if (r.status === 401) throw new Error('DISCOGS_TOKEN');
        if (r.status === 429) throw new Error('DISCOGS_BUSY');
        return r.json();
      });
    };
    var a = String(artist).replace(/\s+(feat\.?|ft\.?|featuring|&|vs\.?|x)\s+.*$/i, '').trim(), tk = norm(title.replace(/[\(\[].*?[\)\]]/g, ''));
    return j(B + 'database/search?type=release&per_page=40&artist=' + encodeURIComponent(a) + '&track=' + encodeURIComponent(title)).then(function (r) {
      var all = r.results || [];
      var res = all.filter(function (x) { return norm(x.title).indexOf(tk) >= 0; });
      if (!res.length) res = all;
      if (!res.length) return null;
      // la prima uscita del disco: anno più vecchio; a parità meglio il singolo / 12"
      var sg = function (z) { return /single|12"|maxi|7"/i.test((z.format || []).join(' ')) ? 0 : 1; };
      res.sort(function (x, y) { var ya = +x.year || 9999, yb = +y.year || 9999; return (ya - yb) || (sg(x) - sg(y)); });
      return j(B + 'releases/' + res[0].id).then(function (d) {
        var fmt = (d.formats || []).map(function (f) { return [(+f.qty > 1 ? f.qty + '×' : '') + f.name, (f.descriptions || []).join(', '), f.text || ''].filter(Boolean).join(', '); }).join(' + ');
        var lab = (d.labels || []).slice(0, 3).map(function (l) { return dname(l.name) + (l.catno && l.catno !== 'none' ? ' (' + l.catno + ')' : ''); }).join(', ');
        var cr = {}, addCr = function (e) { var role = String(e.role || '').trim(), n = dname(e.anv || e.name); if (!role || !n) return; (cr[role] = cr[role] || []).indexOf(n) < 0 && cr[role].push(n); };
        (d.extraartists || []).forEach(addCr);
        var tr = (d.tracklist || []).filter(function (t) { return t.type_ !== 'heading'; }).slice(0, 12).map(function (t) {
          (t.extraartists || []).forEach(addCr);
          return (t.position ? t.position + ' ' : '') + t.title + (t.duration ? ' (' + t.duration + ')' : '') + ((t.extraartists || []).length ? ' [' + t.extraartists.map(function (e) { return e.role + ': ' + dname(e.anv || e.name); }).join('; ') + ']' : '');
        });
        var crTxt = Object.keys(cr).slice(0, 14).map(function (k) { return k + ': ' + cr[k].slice(0, 5).join(', '); }).join(' · ');
        var vers = d.master_id ? j(B + 'masters/' + d.master_id + '/versions?per_page=1').then(function (v) { return (v.pagination && v.pagination.items) || 0; }).catch(function () { return 0; }) : Promise.resolve(0);
        // anno della PRIMA edizione nel mondo: lo dice la "master" di Discogs (raccoglie tutte le edizioni di tutti i paesi)
        var mst = d.master_id ? j(B + 'masters/' + d.master_id).then(function (m) { return +m.year || 0; }).catch(function () { return 0; }) : Promise.resolve(0);
        return Promise.all([vers, mst]).then(function (vm) {
          var nv = vm[0], my = vm[1] && (!+d.year || vm[1] <= +d.year) ? vm[1] : (+d.year || 0);
          var lines = [
            'Disco: ' + (d.artists_sort || a) + ' – ' + d.title,
            my ? 'Anno della prima uscita nel mondo (prima edizione su Discogs): ' + my : '',
            d.year && +d.year !== my ? 'Questa edizione: ' + d.year + (d.country ? ' (' + d.country + ')' : '') : '',
            d.country ? 'Paese: ' + d.country : '',
            lab ? 'Etichetta e numero di catalogo: ' + lab : '',
            fmt ? 'Formato: ' + fmt : '',
            (d.genres || []).length ? 'Generi: ' + d.genres.join(', ') + ((d.styles || []).length ? ' — stili: ' + d.styles.join(', ') : '') : '',
            crTxt ? 'Crediti: ' + crTxt : '',
            tr.length ? 'Tracce: ' + tr.join(' | ') : '',
            nv > 1 ? 'Versioni/ristampe del disco su Discogs: ' + nv : '',
            d.notes ? 'Note: ' + String(d.notes).replace(/\s+/g, ' ').slice(0, 700) : ''
          ].filter(Boolean);
          return { url: d.uri || ('https://www.discogs.com/release/' + d.id), title: (d.artists_sort || a) + ' – ' + d.title, year: my ? String(my) : '', text: lines.join('\n') };
        });
      });
    }).catch(function (e) { if (e && e.message === 'DISCOGS_TOKEN') return { error: 'il codice (token) di Discogs non è valido' }; return null; });
  }

  /* ---------- Discogs "leggero" per riordinare: anno della prima edizione, generi e stili (1-2 richieste) ---------- */
  function dfacts(artist, title) {
    if (!C.dtoken) return Promise.resolve(null);
    var B = 'https://api.discogs.com/database/search?per_page=25&token=' + encodeURIComponent(C.dtoken);
    var a = String(artist).replace(/\s+(feat\.?|ft\.?|featuring|&|vs\.?|x)\s+.*$/i, '').trim(), tk = norm(String(title).replace(/[\(\[].*?[\)\]]/g, ''));
    var q = function (type) {
      return fetch(B + '&type=' + type + '&artist=' + encodeURIComponent(a) + '&track=' + encodeURIComponent(title)).then(function (r) {
        if (r.status === 429) { var e = new Error('DISCOGS_BUSY'); e.busy = true; throw e; }
        if (r.status === 401) throw new Error('DISCOGS_TOKEN');
        return r.json();
      }).then(function (r) { return r.results || []; });
    };
    var sum = function (res) {
      if (!res.length) return null;
      var good = res.filter(function (x) { return norm(x.title).indexOf(tk) >= 0; }); if (good.length) res = good;
      // 4.26.230: l'anno solo dai dischi che hanno proprio quel titolo; un disco isolato molto più vecchio degli altri
      // (ristampa datata male, omonimo, bootleg) non conta più: era la causa di anni sbagliati come Californication 1977
      var ys = good.map(function (x) { return +x.year || 0; }).filter(function (y) { return y > 1900; }).sort(function (p, q) { return p - q; });
      while (ys.length > 1 && ys[1] - ys[0] > 3) ys.shift();
      var cnt = function (k) { var c = {}; res.forEach(function (x) { (x[k] || []).forEach(function (v) { c[v] = (c[v] || 0) + 1; }); }); return Object.keys(c).sort(function (p, q) { return c[q] - c[p]; }).slice(0, 6); };
      var cs = {}; res.forEach(function (x) { if (x.country) cs[x.country] = (cs[x.country] || 0) + 1; });
      return { year: ys.length ? String(Math.min.apply(null, ys)) : '', genres: cnt('genre'), styles: cnt('style'), countries: Object.keys(cs).sort(function (p, q) { return cs[q] - cs[p]; }).slice(0, 3), n: res.length };
    };
    return q('master').then(function (r) { var s = sum(r); return s && s.year ? s : q('release').then(function (r2) { return sum(r2) || s; }); });
  }

  /* ---------- Gemini ---------- */
  var GM = null;
  function gModels() {
    if (GM) return Promise.resolve(GM);
    return jget('https://generativelanguage.googleapis.com/v1beta/models?pageSize=200&key=' + encodeURIComponent(C.gkey)).then(function (r) {
      if (r.error) throw new Error(r.error.message || 'chiave non valida');
      var ok = (r.models || []).filter(function (m) { var n = m.name || ''; return (m.supportedGenerationMethods || []).indexOf('generateContent') >= 0 && /gemini/.test(n) && /flash/.test(n) && !/(image|tts|live|audio|embedding|thinking|exp|preview)/.test(n); });
      var ver = function (n) { var m = n.match(/gemini-(\d+(?:\.\d+)?)/); return m ? parseFloat(m[1]) : 0; };
      ok.sort(function (a, b) { var la = /lite/.test(a.name) ? 0 : 1, lb = /lite/.test(b.name) ? 0 : 1; return (la - lb) || (ver(b.name) - ver(a.name)); });
      GM = ok.map(function (m) { return m.name; }); if (!GM.length) GM = ['models/gemini-2.5-flash'];
      return GM;
    });
  }
  function gAsk(prompt, temp) { // 4.26.137: prompt può essere anche un elenco di parti (testo + immagini)
    return gModels().then(function (list) {
      var last = ''; try { last = localStorage.getItem('ir-gem-model') || ''; } catch (e) {}
      if (last && list.indexOf(last) > 0) list = [last].concat(list.filter(function (m) { return m !== last; }));
      var quota = false, lastErr = '', net = 0;
      var tryM = function (i) {
        if (i >= list.length) { var er = new Error(quota ? 'hai raggiunto il limite gratuito di Gemini (per questo minuto o per oggi): riprova tra qualche minuto' : ('nessun modello Gemini ha risposto (' + lastErr + ')')); er.quota = quota; throw er; }
        var ctl = window.AbortController ? new AbortController() : null, tmo = setTimeout(function () { if (ctl) ctl.abort(); }, 40000);
        return fetch('https://generativelanguage.googleapis.com/v1beta/' + list[i] + ':generateContent?key=' + encodeURIComponent(C.gkey), {
          method: 'POST', headers: { 'Content-Type': 'application/json' }, signal: ctl ? ctl.signal : undefined,
          body: JSON.stringify({ contents: [{ role: 'user', parts: typeof prompt === 'string' ? [{ text: prompt }] : prompt }], generationConfig: { temperature: temp == null ? 0.4 : temp, maxOutputTokens: 4096, responseMimeType: 'application/json' } })
        })
          .then(function (r) { clearTimeout(tmo); return r.json().then(function (j) { return { st: r.status, j: j }; }, function () { return { st: r.status, j: { error: { message: 'risposta non leggibile' } } }; }); })
          .catch(function (e) {
            clearTimeout(tmo);
            if (e && e.name === 'AbortError') return { st: 504, j: { error: { message: 'troppo lento (oltre 40 secondi)' } } };
            net++; if (net <= 3) return new Promise(function (ok) { setTimeout(ok, 1500 * net); }).then(function () { return { retry: true }; });
            var er = new Error('la connessione si è interrotta mentre Gemini scriveva. Tieni lo schermo acceso e questa pagina aperta, poi riprova'); er.net = true; throw er;
          })
          .then(function (x) {
            if (x.retry) return tryM(i);
            var em = (x.j.error && x.j.error.message) || '';
            if (/api key/i.test(em)) throw new Error('la chiave non è valida: rifai “Prova la chiave” nelle Impostazioni');
            if (x.st === 429 || /quota|rate|exhausted|limit/i.test(em)) quota = true;
            if (x.j.error || x.st >= 400) { lastErr = list[i].replace('models/', '') + ': ' + (em || ('errore ' + x.st)); return tryM(i + 1); }
            var c = (x.j.candidates || [])[0] || {}, t = (c.content && c.content.parts || []).map(function (p) { return p.text || ''; }).join('');
            if (!t) { lastErr = list[i].replace('models/', '') + ': risposta vuota' + (c.finishReason ? ' (' + c.finishReason + ')' : ''); return tryM(i + 1); }
            var a = t.indexOf('{'), b = t.lastIndexOf('}'), o = null;
            try { o = JSON.parse(t.slice(a, b + 1)); } catch (e) { lastErr = list[i].replace('models/', '') + ': risposta non in formato giusto'; return tryM(i + 1); }
            try { localStorage.setItem('ir-gem-model', list[i]); } catch (e) {}
            return o;
          });
      };
      return tryM(0);
    });
  }

  /* ---------- la scheda completa ----------
     o = {title, artist, genre (testo della pagina), year}; step(testo) aggiorna il messaggio */
  function compile(o, step) {
    step = step || function () {};
    var title = String(o.title || '').trim(), artist = String(o.artist || '').trim(), gtxt = String(o.genre || '');
    if (!C.gkey) return Promise.reject(new Error('manca la chiave Gemini nelle Impostazioni'));
    var t0 = Date.now();
    var early = /cartoni|cartone|film|serie|sigle/i.test(gtxt) || /sigla/i.test(title);
    var pOp = early ? opera(title) : null;
    var useDc = !!(C.dtoken && C.duse); // 4.26.58: Discogs nelle schede solo se acceso nelle Impostazioni
    step(useDc ? 'Cerco su Wikipedia e Discogs…' : 'Cerco su Wikipedia…');
    var pDc = useDc ? discogs(artist, title) : Promise.resolve(null);
    return Promise.all([
      song('it', artist, title).catch(function () { return null; }),
      song('en', artist, title).catch(function () { return null; }),
      pDc
    ]).then(function (r) {
      var src = r[0] || r[1], dc = r[2] && !r[2].error ? r[2] : null, dcErr = r[2] && r[2].error ? r[2].error : '';
      var ftxt = src ? strip(src.html) : '';
      var isWork = early || WORK.test(ftxt.slice(0, 1500));
      step(isWork ? 'Cerco la trama del cartone/film…' : 'Preparo i fatti…');
      return (isWork ? (pOp || opera(title)) : Promise.resolve(null)).then(function (op) {
        step('L’IA sta scrivendo la scheda…');
        var fonte = ftxt.slice(0, 6000), dance = /house|dance|electronic|disco|techno|trance/i.test(gtxt + ' ' + (dc ? dc.text : ''));
        var any = fonte || op || dc;
        var prompt = 'Sei l\'autore del sito italiano "Infinite Rhythms", dedicato alla musica degli anni \'70, \'80, \'90 e 2000 (comprese le sigle dei cartoni animati), scritto da un uomo della Generazione X per far rivivere quei ricordi e farli scoprire ai più giovani.\n'
          + 'Brano: "' + title + '" di ' + artist + (gtxt ? ' (pagina del sito: ' + gtxt + ')' : '') + '.\n\n'
          + (fonte ? 'FONTE SULLA CANZONE (Wikipedia):\n<<<\n' + fonte + '\n>>>\n\n' : '')
          + (op ? 'FONTE SULL\'OPERA "' + op.title + '" (Wikipedia):\n<<<\n' + op.text + '\n>>>\n\n' : '')
          + (dc ? 'FONTE DISCOGS (dati del disco, attenzione: potrebbe essere una ristampa o un disco con lo stesso titolo; usali solo se sono coerenti con artista e canzone):\n<<<\n' + dc.text + '\n>>>\n\n' : '')
          + (any ? 'Usa SOLO i fatti delle FONTI. Un fatto che nelle FONTI non c\'è lo puoi aggiungere solo se è notissimo e sicuro al 100%; se hai anche un minimo dubbio NON scriverlo e non segnalarlo: lascialo fuori in silenzio.\n' : 'Non c\'è una fonte: scrivi SOLO fatti notissimi e sicuri al 100%. Ogni fatto di cui non sei sicuro va lasciato fuori in silenzio, senza segnalarlo. Meglio una scheda corta con dati certi che una lunga con dati incerti.\n')
          + (dc ? 'Dalla FONTE DISCOGS ricava 1-3 punti delle curiosità con i dettagli del disco: etichetta, formato (es. 12" in vinile), produttori, autori, remixer e versioni uscite' + (dance ? ' — per la musica dance e house sono i dettagli più preziosi per gli appassionati e i DJ' : '') + '.\n' : '')
          + '\nRegole: scrivi in italiano, tono caldo e coinvolgente ma preciso, frasi brevi. NON riportare il testo della canzone, nemmeno un verso (diritti d\'autore). Non inventare date, classifiche o aneddoti.\n'
          + 'Stile (importante): scrivi come un giornalista musicale che racconta a un amico, con fatti concreti e non con aggettivi. La PRIMA frase deve contenere un fatto preciso (chi, quando, dove, come è nata). '
          + 'VIETATO: saluti e formule ("Bentornati", "amici", "cari lettori", "oggi facciamo un salto nel passato", "allacciate le cinture", "preparatevi"), domande retoriche, punti esclamativi, e queste parole o frasi fatte: '
          + 'capolavoro, vero e proprio, inno, immortale, senza tempo, iconico, leggendario, indimenticabile, intramontabile, pietra miliare, gemma, pugno nello stomaco, colonna sonora di una generazione, ha segnato un\'epoca, ha fatto la storia, non passa mai di moda, emozioni uniche, magia, viaggio sonoro. '
          + 'Non parlare del sito né del lettore. Non chiudere con una frase a effetto.\n'
          + 'Rispondi SOLO con un oggetto JSON con queste chiavi:\n'
          + '"anno": anno della PRIMA pubblicazione del brano in assoluto, in qualunque paese del mondo (non ristampe, non compilation, non l\'uscita successiva in Italia o in altri paesi), 4 cifre oppure "" se non sei sicuro;\n'
          + (op ? '"trama": HTML con da 1 a 3 paragrafi <p> che raccontano LA TRAMA dell\'opera "' + op.title + '" (protagonisti, cattivi, ambientazione, come funziona ogni episodio), poi una frase su come la sigla la accompagnava;\n'
                : '"trama": HTML con da 1 a 3 paragrafi <p>: come è nato il brano (chi l\'ha scritto, quando, come) e di cosa parla (il significato, con parole tue);\n')
          + '"curiosita": HTML con un elenco <ul> di ' + (dc ? 'al massimo 8' : 'al massimo 6') + ' <li> brevi e interessanti, con <strong> sulle parole chiave: ' + (op ? 'curiosità vere sulla sigla (autori, interpreti, 45 giri, storia) E sull\'opera (produzione, arrivo e trasmissione in Italia, personaggi, frasi celebri, remake)' : (dc ? 'come è nata, autori e produzione, il disco (etichetta, formato), video, classifiche, cover o remix famosi, legame con l\'epoca' : 'aneddoti, autori, video, successo, cover o remix famosi, legame con l\'epoca. NON mettere dati tecnici del disco (etichette, numeri di catalogo, formati, tracce, elenchi di crediti, ristampe)')) + ';\n'
          + 'Se i fatti certi sono pochi, scrivi meno paragrafi e meno punti (anche 1 paragrafo e 2 punti vanno bene): non riempire mai con fatti incerti.';
        return gAsk(prompt).then(function (g) {
          var srcs = [];
          if (src) srcs.push('Wikipedia – <a href="' + src.url + '" target="_blank" rel="noopener">' + esc(src.title) + '</a>');
          if (op) srcs.push('Wikipedia – <a href="' + op.url + '" target="_blank" rel="noopener">' + esc(op.title) + '</a>');
          var foot = [];
          if (src || op) foot.push('Fonte: ' + srcs.join(', ') + ' (CC BY-SA), testo rielaborato');
          if (dc) foot.push('dati del disco: <a href="' + dc.url + '" target="_blank" rel="noopener">Discogs</a>');
          var html = '<h4>' + (op || !dc ? 'La storia' : 'Di cosa parla') + '</h4>\n' + clean(g.trama) + '\n<h4>Curiosità</h4>\n' + clean(g.curiosita)
            + (foot.length ? '\n<p><em>' + foot.join(' · ') + '.</em></p>' : '');
          // 4.26.127 (Andrea, 13/12/2026): niente più avvisi "da verificare": nella scheda solo dati certi, quelli incerti restano fuori
          var y = String(g.anno || '').match(/\d{4}/), dvl = [];
          y = y ? y[0] : '';
          if (dc && dc.year) {
            if (!y) y = dc.year;
            else if (y !== dc.year) y = dc.year; // se non sono d'accordo vale Discogs (prima uscita nel mondo)
          }
          return { html: html, anno: y, dv: dvl, src: src, op: op, dc: dc, dcErr: dcErr, secs: Math.round((Date.now() - t0) / 1000) };
        });
      });
    });
  }

  window.IRAI = { compile: compile, song: song, opera: opera, discogs: discogs, dfacts: dfacts, gAsk: gAsk, norm: norm, esc: esc };
})();
