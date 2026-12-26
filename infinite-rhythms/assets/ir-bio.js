/* Infinite Rhythms 4.24.38 - "Biografie degli artisti" (solo Bacheca).
   Per ogni artista: Wikipedia (testo + foto libere di Commons) -> Gemini riscrive la biografia -> salva.
   Tutto parte dal browser: il server gratuito di Altervista non può collegarsi a siti esterni. */
(function () {
  var C = window.IRBIO_CFG || {}, $ = function (id) { return document.getElementById(id); };
  var stop = false, running = false;
  function esc(s) { return String(s == null ? '' : s).replace(/[<>&"]/g, function (c) { return { '<': '&lt;', '>': '&gt;', '&': '&amp;', '"': '&quot;' }[c]; }); }
  function jget(u) { return fetch(u).then(function (r) { return r.json(); }); }
  function post(data) {
    var fd = new FormData(); Object.keys(data).forEach(function (k) { fd.append(k, data[k]); });
    return fetch(C.ajax, { method: 'POST', body: fd, credentials: 'same-origin' }).then(function (r) { return r.json(); });
  }
  function sleep(ms) { return new Promise(function (ok) { setTimeout(ok, ms); }); }
  function plain(h) { var d = document.createElement('div'); d.innerHTML = h; return (d.textContent || '').trim(); }
  function log(t, bad) { var d = document.createElement('div'); d.style.cssText = 'padding:2px 0;font-size:13px;' + (bad ? 'color:#b32d2e' : ''); d.textContent = t; var L = $('irBioLog'); L.insertBefore(d, L.firstChild); }

  /* foto libere dalla voce di Wikipedia (it, poi en): solo file di Commons con autore e licenza */
  /* T = { it: titolo, en: titolo }: solo le voci di quell'artista, mai una pagina con lo stesso titolo in un'altra lingua (4.26.238) */
  function gallery(T, mainSrc) {
    function langPics(lang) {
      var title = T[lang]; if (!title) return Promise.resolve([]);
      var A = 'https://' + lang + '.wikipedia.org/w/api.php?origin=*&format=json&';
      return jget(A + 'action=query&redirects=1&prop=images&imlimit=60&titles=' + encodeURIComponent(title)).then(function (r) {
        var pg = r.query && r.query.pages && r.query.pages[Object.keys(r.query.pages)[0]];
        return ((pg && pg.images) || []).map(function (x) { return x.title; }).filter(function (t) { return /\.(jpe?g|png)$/i.test(t) && !/(logo|icon|flag|commons-|symbol|signature|firma|map|stub|wiki|disambig|ambox|question|edit-)/i.test(t); });
      }).catch(function () { return []; });
    }
    return Promise.all([langPics('it'), langPics('en')]).then(function (a) {
      var all = a[0].concat(a[1]).filter(function (t, i, z) { return z.indexOf(t) === i; }).slice(0, 24), out = [];
      if (!all.length) return out;
      var chunks = []; for (var i = 0; i < all.length; i += 12) chunks.push(all.slice(i, i + 12));
      return chunks.reduce(function (p, ch) {
        return p.then(function () {
          return jget('https://commons.wikimedia.org/w/api.php?origin=*&format=json&action=query&prop=imageinfo&iiprop=extmetadata|url|size&iiurlwidth=500&titles=' + encodeURIComponent(ch.join('|'))).then(function (c) {
            var pgs = (c.query && c.query.pages) || {};
            Object.keys(pgs).forEach(function (k) {
              var ii = pgs[k].imageinfo && pgs[k].imageinfo[0]; if (!ii || !ii.thumburl || !ii.extmetadata) return;
              var m = ii.extmetadata, lic = m.LicenseShortName ? m.LicenseShortName.value : '';
              if (!lic || /fair use|non.free/i.test(lic) || ii.width < 400 || !/^https:\/\/(upload|thumb)\.wikimedia\.org\//.test(ii.thumburl)) return;
              if (mainSrc && fname(ii.thumburl) === fname(mainSrc)) return;
              var who = m.Artist ? plain(m.Artist.value) : 'Autore sconosciuto';
              out.push({ src: ii.thumburl, credit: 'Foto: ' + who.slice(0, 80) + ', ' + lic + ', via Wikimedia Commons' });
            });
          }).catch(function () {});
        });
      }, Promise.resolve()).then(function () { return out.slice(0, 4); });
    });
  }

  /* 4.26.241: il nome del file, sia dalla miniatura sia dalla foto originale */
  function fname(u) { var p = String(u).split(/[?#]/)[0].split('/'); return p.indexOf('thumb') > 0 ? p[p.length - 2] : p[p.length - 1]; }
  function none(t) { var e = new Error(t); e.none = true; return e; }
  /* l'IA riscrive la biografia dal testo di Wikipedia (niente fatti nuovi) */
  function rewrite(name, w) {
    var foreign = w.lang && w.lang !== 'it';
    function raw() { if (foreign) throw new Error('voce solo in inglese, l\'IA non l\'ha tradotta'); return { html: w.html, ai: 0 }; }
    if (!C.hasKey || !window.IRAI) return foreign ? Promise.reject(none('voce solo in inglese: serve la chiave Gemini')) : Promise.resolve(raw());
    var src = plain(w.html).slice(0, 9000);
    var prompt = 'Sei l\'autore del sito italiano "Infinite Rhythms", musica degli anni \'60-2000, tono caldo e chiaro, scritto da un uomo della Generazione X.\n'
      + 'Scrivi la biografia di "' + name + '" usando SOLO i fatti della FONTE (Wikipedia). Non inventare date, premi o aneddoti; niente testi di canzoni; niente saluti ai lettori.\n'
      + 'Se la FONTE non parla proprio di "' + name + '" come cantante, gruppo o DJ, rispondi {"no": 1} e basta.\n'
      + 'FONTE:\n<<<\n' + src + '\n>>>\n'
      + 'Rispondi SOLO con JSON: {"bio": "HTML con 3-5 paragrafi <p> (chi è, come ha iniziato, i successi più noti, l\'eredità), qualche <strong> sulle parole chiave, tra i paragrafi al massimo due <h4> brevi"}. Italiano semplice, frasi brevi, massimo 220 parole.';
    return window.IRAI.gAsk(prompt).then(function (g) {
      if (g && g.no) throw none('la voce trovata non parla di questo artista');
      var h = String(g.bio || '').replace(/<(\/?)(script|style|iframe)[^>]*>/gi, '').trim();
      return h.length > 200 ? { html: h, ai: 1 } : raw();
    });
  }

  function titles(w, wiki) {
    var T = {}, m;
    if (w) { T[w.lang || 'it'] = w.title; if (w.enTitle) T.en = w.enTitle; }
    else if (wiki && (m = wiki.match(/\/\/(it|en)\.wikipedia\.org\/wiki\/([^#?]+)/))) { try { T[m[1]] = decodeURIComponent(m[2]).replace(/_/g, ' '); } catch (e) {} }
    return T;
  }

  function one(a, pub) {
    var need = a.needBio ? 1 : 0;
    return (a.needBio || !a.wiki ? irWiki(a.name, { en: 1, songs: a.songs || [] }) : Promise.resolve(null)).catch(function (e) { if (a.needBio) throw e; return null; }).then(function (w) {
      var T = titles(w, a.wiki);
      var steps = Promise.resolve({ html: w ? w.html : '', ai: 0 });
      if (need && w) steps = rewrite(a.name, w);
      return steps.then(function (b) {
        return gallery(T, w && w.foto).then(function (gal) {
          var d = { action: 'ir_art_save', _ajax_nonce: C.nonce, id: a.id, gallery: JSON.stringify(gal) };
          if (need && w) { d.html = b.html; d.url = w.url; d.ai = b.ai; if (pub) d.publish = 1; if (w.foto) { d.foto = w.foto; d.credit = w.credit; } }
          else d.gal_only = 1;
          return post(d).then(function (r) { if (!r || !r.success) throw new Error('salvataggio non riuscito'); return { gal: gal.length, bio: need && w ? 1 : 0, ai: b.ai }; });
        });
      });
    });
  }

  function go() {
    if (running) return; running = true; stop = false;
    var pub = $('irBioPub').checked, all = $('irBioAll').checked, msg = $('irBioMsg'), bar = $('irBioBar');
    $('irBioGo').disabled = true; $('irBioStop').disabled = false; $('irBioLog').innerHTML = '';
    msg.textContent = 'Creo le schede mancanti e preparo l\'elenco...';
    post({ action: 'ir_bio_plan', _ajax_nonce: C.nonce, all: all ? 1 : 0 }).then(function (r) {
      if (!r || !r.success) throw new Error('elenco non disponibile');
      var list = r.data.list, i = 0, ok = 0, fail = 0, waitQuota = 0;
      if (r.data.made) log('Create ' + r.data.made + ' schede nuove.');
      if (!list.length) { msg.textContent = 'Tutto fatto: non manca nessuna biografia.'; return finish(); }
      (function next() {
        if (stop || i >= list.length) {
          msg.textContent = (stop ? 'Fermato. ' : 'Finito. ') + 'Fatte ' + ok + ' schede su ' + list.length + (fail ? ' (' + fail + ' da controllare a mano)' : '') + '.';
          return post({ action: 'ir_bio_done', _ajax_nonce: C.nonce }).then(finish, finish);
        }
        var a = list[i]; msg.textContent = '(' + (i + 1) + '/' + list.length + ') ' + a.name + '...'; bar.style.width = Math.round(i / list.length * 100) + '%';
        one(a, pub).then(function (x) {
          ok++; i++; waitQuota = 0;
          log('✔ ' + a.name + (x.bio ? (x.ai ? ' - biografia scritta dall\'IA' : ' - testo di Wikipedia') : '') + ' - ' + x.gal + ' foto in più');
          setTimeout(next, 600);
        }).catch(function (e) {
          if (e && e.quota && waitQuota < 3) { waitQuota++; msg.textContent = 'Limite di Gemini: aspetto 60 secondi e riprendo...'; return sleep(60000).then(next); }
          fail++; i++; log('⚠ ' + a.name + ': ' + (e && e.message ? e.message : 'errore') + ' (scheda lasciata com\'era)', true);
          setTimeout(next, 600);
        });
      })();
    }).catch(function (e) { msg.textContent = 'Errore: ' + (e && e.message ? e.message : e); finish(); });
  }
  function finish() { running = false; $('irBioGo').disabled = false; $('irBioStop').disabled = true; $('irBioBar').style.width = '100%'; }

  window.IRBIO = { gallery: gallery, rewrite: rewrite, titles: titles, post: post, sleep: sleep }; // usati da "Controlla le biografie"

  document.addEventListener('DOMContentLoaded', function () {
    var g = $('irBioGo'); if (!g) return;
    g.addEventListener('click', go);
    $('irBioStop').addEventListener('click', function () { stop = true; this.disabled = true; $('irBioMsg').textContent = 'Mi fermo dopo questa scheda...'; });
  });
})();
