/* Infinite Rhythms 4.26.242 - "Controlla le biografie" (solo Bacheca): per ogni scheda spuntata cerca la voce giusta e la salva, altrimenti la nasconde. */
(function () {
  var root = document.getElementById('irBc'); if (!root) return;
  var C = window.IRBIO_CFG || {}, B = window.IRBIO, go = document.getElementById('irBcGo'), stopB = document.getElementById('irBcStop'), msg = document.getElementById('irBcMsg'), stop = false;
  function send(id, act, d) { d = d || {}; d.action = 'ir_bc_do'; d._ajax_nonce = C.nonce; d.id = id; d['do'] = act;
    return B.post(d).then(function (r) { if (!r || !r.success) throw new Error((r && r.data && r.data.msg) || 'salvataggio non riuscito'); }); }
  function st(row, t, c) { var e = row.querySelector('.ir-bc-st'); e.textContent = t; e.className = 'ir-bc-st ' + (c || ''); }

  function one(row) {
    var id = row.getAttribute('data-id'), name = row.getAttribute('data-name'), act = row.getAttribute('data-do'), songs = JSON.parse(row.getAttribute('data-songs') || '[]');
    if (act === 'foto') return send(id, 'foto').then(function () { st(row, '✔ Tolta la foto sbagliata', 'is-ok'); return 'ok'; });
    if (act === 'fix') return send(id, 'fix').then(function () { st(row, '✔ Corretta', 'is-ok'); return 'ok'; });
    if (act === 'breve') { // testo già pronto; la foto solo se la voce indicata è proprio dell'artista
      var en = row.getAttribute('data-en');
      return (en ? irWiki('https://en.wikipedia.org/wiki/' + encodeURIComponent(en)).then(function (w) { return { foto: w.foto, credit: w.credit }; }).catch(function () { return {}; }) : Promise.resolve({}))
        .then(function (d) { return send(id, 'breve', d).then(function () { st(row, '✔ Di nuovo sul sito' + (d.foto ? ', con foto' : ''), 'is-ok'); return 'ok'; }); });
    }
    if (act === 'ready') // il testo è già scritto: da Wikipedia arriva solo la foto, se ha una licenza libera
      return irWiki('https://en.wikipedia.org/wiki/' + encodeURIComponent(row.getAttribute('data-en'))).then(function (w) { return B.gallery(B.titles(w), w.foto).then(function (g) { return { foto: w.foto, credit: w.credit, gallery: JSON.stringify(g) }; }); }).catch(function () { return {}; })
        .then(function (d) { return send(id, 'ready', d).then(function () { st(row, '✔ Biografia giusta' + (d.foto ? ' con foto' : ', senza foto'), 'is-ok'); return 'ok'; }); });
    st(row, 'Cerco…');
    return irWiki(name, { en: 1, songs: songs, strict: 1 }).then(function (w) {
      return B.rewrite(name, w).then(function (b) { return B.gallery(B.titles(w), w.foto).then(function (g) {
        return send(id, 'save', { html: b.html, ai: b.ai, url: w.url, foto: w.foto, credit: w.credit, gallery: JSON.stringify(g) }).then(function () { st(row, '✔ Biografia nuova da Wikipedia: ' + w.title, 'is-ok'); return 'ok'; });
      }); });
    }).catch(function (e) {
      if (!e || !e.none) throw e; // connessione, limite di Gemini o altro guasto: la scheda non si tocca
      return send(id, 'hide').then(function () { st(row, 'Nascosta: ' + e.message, 'is-hid'); return 'hid'; });
    });
  }

  if (go) go.addEventListener('click', function () {
    var rows = [].filter.call(root.querySelectorAll('.ir-bc-r'), function (r) { var c = r.querySelector('input[type=checkbox]'); return c && c.checked && !c.disabled; });
    if (!rows.length) { msg.textContent = 'Non hai spuntato niente.'; return; }
    var i = 0, ok = 0, hid = 0, err = 0, wait = 0; stop = false; go.disabled = true; stopB.disabled = false;
    (function next() {
      if (stop || i >= rows.length) { go.disabled = false; stopB.disabled = true;
        msg.textContent = (stop ? 'Fermato. ' : 'Finito. ') + ok + ' sistemate, ' + hid + ' nascoste' + (err ? ', ' + err + ' non riuscite: ripremi il pulsante' : '') + '.'; return; }
      var row = rows[i]; msg.textContent = (i + 1) + ' di ' + rows.length + ': ' + row.getAttribute('data-name') + '…';
      one(row).then(function (x) { if (x === 'ok') ok++; else hid++; var c = row.querySelector('input'); c.checked = false; c.disabled = true; wait = 0; i++; setTimeout(next, 700); })
        .catch(function (e) {
          if (e && e.quota && wait < 3) { wait++; msg.textContent = 'Limite gratuito di Gemini: aspetto un minuto e riprendo…'; return B.sleep(60000).then(next); }
          err++; i++; st(row, 'Non riuscita, scheda lasciata com\'era: ' + ((e && e.message) || 'errore'), 'is-err');
          if (e && e.quota) stop = true; // limite del giorno: inutile insistere
          setTimeout(next, 700);
        });
    })();
  });
  if (stopB) stopB.addEventListener('click', function () { stop = true; stopB.disabled = true; msg.textContent = 'Mi fermo dopo questa scheda…'; });
  root.addEventListener('click', function (e) {
    var b = e.target.closest('.ir-bc-undo,.ir-bc-keep'); if (!b) return;
    var row = b.closest('.ir-bc-r'), undo = b.classList.contains('ir-bc-undo'); b.disabled = true;
    send(row.getAttribute('data-id'), undo ? (b.getAttribute('data-un') || 'undo') : 'keep').then(function () { st(row, undo ? (b.getAttribute('data-un') === 'unbreve' ? '✔ Nascosta di nuovo' : '✔ Rimessa com\'era') : '✔ Va bene così', 'is-ok'); var c = row.querySelector('input'); if (c) { c.checked = false; c.disabled = true; } })
      .catch(function (x) { b.disabled = false; st(row, x.message, 'is-err'); });
  });
})();
