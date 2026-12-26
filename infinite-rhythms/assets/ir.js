/* Infinite Rhythms — script del sito
   Suoni, equalizzatore, navigazione senza ricarica (la musica continua), player, curiosità, home, contatore. */
(function () {
  'use strict';
  if (window.IR_BOOTED) return; window.IR_BOOTED = true;

  var S = function (d) { return '<svg viewBox="0 0 24 24" aria-hidden="true">' + d + '</svg>'; };
  var L = function (d) { return S('<path d="' + d + '" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/>'); };
  var ICON = {
    play: S('<path d="M7 4.5v15l13-7.5z" fill="currentColor"/>'),
    pause: S('<path d="M6 4h4.5v16H6zM13.5 4H18v16h-4.5z" fill="currentColor"/>'),
    stop: S('<rect x="5" y="5" width="14" height="14" fill="currentColor"/>'),
    short: S('<rect x="6" y="2.5" width="12" height="19" rx="3.5" fill="none" stroke="currentColor" stroke-width="2"/><path d="M10.5 9v6l4.5-3z" fill="currentColor"/>'), // 4.26.150
    star: S('<path d="M12 2.5l2.9 6.1 6.6.8-4.9 4.6 1.3 6.6L12 17.3l-5.9 3.3 1.3-6.6-4.9-4.6 6.6-.8z" fill="currentColor"/>'),
    sound: L('M4 9v6h4l5 4V5L8 9zM16.5 8.5a5 5 0 0 1 0 7M19 6a8.5 8.5 0 0 1 0 12'),
    mute: L('M4 9v6h4l5 4V5L8 9zM17 9l5 6M22 9l-5 6'),
    left: L('M15 5l-7 7 7 7'), right: L('M9 5l7 7-7 7'), close: L('M6 6l12 12M18 6L6 18'), down: L('M12 3v12M7 10l5 5 5-5M5 21h14'), heart: L('M12 20s-7-4.5-9.3-9A5 5 0 0 1 12 6a5 5 0 0 1 9.3 5c-2.3 4.5-9.3 9-9.3 9z'), chat: L('M21 12a8 8 0 0 1-11.6 7.1L4 20.5l1.4-4.9A8 8 0 1 1 21 12zM8.5 10.5h7M8.5 14h4.5'), share: L('M18 8a3 3 0 1 0-2.8-4M6 15a3 3 0 1 0 0-6 3 3 0 0 0 0 6zM18 22a3 3 0 1 0 0-6 3 3 0 0 0 0 6zM8.6 13.5l6.8 4M15.4 6.5l-6.8 4')
  };
  function $(id) { return document.getElementById(id); }
  function each(sel, fn, root) { Array.prototype.forEach.call((root || document).querySelectorAll(sel), fn); }
  /* curiosità: testo con a capo, elenchi puntati e titoletti → HTML ordinato */
  function curHTML(s) {
    s = String(s == null ? '' : s);
    if (/<\/?(p|ul|ol|li|br|strong|b|em|i|u|s|a|h\d|span|div|blockquote|hr)\b/i.test(s)) { // già formattato dal pannello
      if (/<p[\s>]/i.test(s)) return s;
      return s.replace(/\r/g, '').split(/\n\s*\n/).map(function (b) { b = b.trim(); return !b ? '' : /^<(ul|ol|h\d|blockquote|div|hr|table)\b/i.test(b) ? b : '<p>' + b.replace(/\n/g, '<br>') + '</p>'; }).join('');
    }
    var out = [], para = [], list = null;
    function bold(x) { var m = x.match(/^([^:]{2,70}):\s+([\s\S]+)$/); return m ? '<strong>' + m[1] + ':</strong> ' + m[2] : x; }
    function endPara() { if (para.length) { out.push('<p>' + para.join('<br>') + '</p>'); para = []; } }
    function endList() { if (list) { out.push('</' + list + '>'); list = null; } }
    s.replace(/\r/g, '').split('\n').forEach(function (line) {
      var t = line.trim(), m;
      if (!t) { endPara(); endList(); return; }
      if ((m = t.match(/^(?:[•\-\*–·▪►✓✔]|(\d+)[.)])\s*(.+)$/))) {
        endPara(); var want = m[1] ? 'ol' : 'ul';
        if (list !== want) { endList(); out.push('<' + want + '>'); list = want; }
        out.push('<li>' + bold(esc(m[2])) + '</li>'); return;
      }
      endList(); para.push(esc(t));
    });
    endPara(); endList();
    return out.join('');
  }
  function curPlain(s) { var d = document.createElement('div'); d.innerHTML = curHTML(s); each('h3,h4,h5', function (h) { h.parentNode.removeChild(h); }, d); return (d.textContent || '').replace(/\s+/g, ' ').trim(); } // 4.25.2: senza titoletti ("La storia" non si attacca più al testo)
  function esc(s) { return String(s == null ? '' : s).replace(/[&<>"']/g, function (c) { return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]; }); }
  function pad(n) { return n < 10 ? '0' + n : '' + n; }
  function thumb(t) { return 'https://i.ytimg.com/vi/' + t.id + '/hqdefault.jpg'; } // 4.26.47: sempre hq, ritagliata dal CSS (niente bande nere)
  function T(k, r) { var s = (D.t && D.t[k]) || ''; if (r) for (var x in r) s = s.split('{' + x + '}').join(r[x]); return s; }
  function full(t) { return t.t + (t.v ? ' (' + t.v + ')' : ''); }

  var D = {}, tracks = [], GEN = {};
  function gen(t) { return GEN[t.g] || { label: t.g, color: '#fff' }; }
  function setData(d) {
    D = d || {}; tracks = D.tracks || []; GEN = D.genres || GEN;
    var sp = document.getElementById('irPSpot'); if (sp) { sp.hidden = !D.spotify; if (D.spotify) sp.href = D.spotify; } // playlist Spotify della pagina
    tracks.forEach(function (t, i) { t.i = i; t.n = D.mode === 'chart' ? i + 1 : 0; });
  }

  /* ================= suoni stile arcade ================= */
  var IRS = (function () {
    var ctx = null, on = true;
    try { on = localStorage.getItem('ir-sound') !== 'off'; } catch (e) {}
    function ac() { if (!ctx) { var C = window.AudioContext || window.webkitAudioContext; if (!C) return null; ctx = new C(); } if (ctx.state === 'suspended') ctx.resume(); return ctx; }
    function tone(f1, f2, dur, type, vol, delay) {
      var c = ac(); if (!c) return;
      var t = c.currentTime + (delay || 0), o = c.createOscillator(), g = c.createGain();
      o.type = type || 'square'; o.frequency.setValueAtTime(f1, t);
      if (f2) o.frequency.exponentialRampToValueAtTime(f2, t + dur);
      g.gain.setValueAtTime(vol || 0.04, t); g.gain.exponentialRampToValueAtTime(0.0001, t + dur);
      o.connect(g); g.connect(c.destination); o.start(t); o.stop(t + dur + 0.03);
    }
    var FX = {
      hover: function () { tone(1500, 1900, 0.045, 'square', 0.012); },
      click: function () { tone(900, 180, 0.14, 'sawtooth', 0.03); },
      play: function () { [523, 659, 784, 1047].forEach(function (f, i) { tone(f, 0, 0.09, 'square', 0.025, i * 0.065); }); },
      open: function () { tone(330, 1320, 0.2, 'triangle', 0.06); tone(660, 2640, 0.2, 'square', 0.012); },
      close: function () { [784, 587, 392].forEach(function (f, i) { tone(f, 0, 0.08, 'square', 0.025, i * 0.06); }); },
      on: function () { [392, 784].forEach(function (f, i) { tone(f, 0, 0.08, 'square', 0.03, i * 0.08); }); }
    };
    return {
      play: function (n) { if (on && FX[n]) try { FX[n](); } catch (e) {} },
      isOn: function () { return on; },
      toggle: function () { on = !on; try { localStorage.setItem('ir-sound', on ? 'on' : 'off'); } catch (e) {} return on; }
    };
  })();
  window.IRS = IRS;

  var fine = window.matchMedia && matchMedia('(hover:hover) and (pointer:fine)').matches;
  document.addEventListener('mouseover', function (e) {
    if (!fine || !e.target.closest) return;
    var el = e.target.closest('.ir a,.ir button,.ir-fixed button');
    if (!el || (e.relatedTarget && el.contains(e.relatedTarget))) return;
    IRS.play('hover');
  });

  /* ================= navigazione senza ricarica ================= */
  function isInternal(a) {
    if (!a || !a.href || a.target || a.hasAttribute('download')) return false;
    var u; try { u = new URL(a.href, location.href); } catch (e) { return false; }
    if (u.origin !== location.origin) return false;
    if (/\/wp-(admin|login)|\.(pdf|jpe?g|png|gif|webp|zip|mp3|mp4)$/i.test(u.pathname)) return false;
    if (u.pathname === location.pathname && u.search === location.search && u.hash) return false;
    return true;
  }
  var prefetched = {};
  function prefetch(url) {
    url = url.split('#')[0];
    var hit = prefetched[url];
    if (hit && Date.now() - hit.t > 120000) { delete prefetched[url]; hit = null; } // le pagine già prese restano 2 minuti: tornare su un anno già visto è immediato
    if (!hit) hit = prefetched[url] = { t: Date.now(), p: fetch(url + (url.indexOf('?') < 0 ? '?' : '&') + 'ir_nav=1', { credentials: 'same-origin' }) /* 4.26.149: pagina leggera, senza le schede (le disegna ir.js) */.then(function (r) { return r.text(); }).catch(function () { delete prefetched[url]; return null; }) };
    return hit.p;
  }
  ['mouseover', 'touchstart', 'focusin'].forEach(function (ev) {
    document.addEventListener(ev, function (e) {
      var a = e.target.closest && e.target.closest('.ir a,.ir-bottombar a');
      if (a && isInternal(a) && !navBusy) prefetch(a.href);
    }, { passive: true });
  });
  var navBusy = false;
  function go(url, push) {
    if (navBusy) return; navBusy = true;
    var lb = document.createElement('div'); lb.className = 'ir-loadbar'; document.body.appendChild(lb);
    requestAnimationFrame(function () { lb.style.width = '70%'; });
    document.documentElement.classList.add('ir-loading');
    prefetch(url).then(function (html) {
      if (!html) throw new Error('rete');
      var doc = new DOMParser().parseFromString(html, 'text/html');
      var root = doc.getElementById('irRoot'), m = html.match(/window\.IR_DATA=(\{[\s\S]*?\});<\/script>/);
      if (!root || !m) { location.href = url; return; }
      // 4.26.117: se nel frattempo il plugin è stato aggiornato, la pagina nuova va caricata per intero (con i fogli di stile nuovi)
      var nv = html.match(/assets\/ir\.js\?ver=([\w.\-]+)/), cs = document.querySelector('script[src*="assets/ir.js"]'), cv = cs && /[?&]ver=([\w.\-]+)/.exec(cs.getAttribute('src') || '');
      if (nv && cv && nv[1] !== cv[1]) { location.href = url; return; }
      var data = JSON.parse(m[1]);
      var acc = html.match(/--ir-accent:(#[0-9a-fA-F]{3,8})/);
      if (acc) document.documentElement.style.setProperty('--ir-accent', acc[1]);
      var bop = html.match(/--ir-bgop:([0-9.]+)/); if (bop) document.documentElement.style.setProperty('--ir-bgop', bop[1]);
      var nbg = doc.querySelector('.ir-bgpic') || doc.querySelector('.ir-bg'), obg = document.querySelector('.ir-bgpic') || document.querySelector('.ir-bg');
      if (nbg && obg && obg.outerHTML !== nbg.outerHTML) obg.replaceWith(document.importNode(nbg, true)); // 4.26.13: con la foto per il telefono si cambia tutta la <picture>
      $('irRoot').replaceWith(document.importNode(root, true));
      var nbb = doc.getElementById('irBottomBar'), obb = $('irBottomBar'); // la barra in basso sta fuori dalla pagina: si aggiorna la voce accesa
      if (nbb && obb) obb.replaceWith(document.importNode(nbb, true));
      var oc = $('irCurs'); if (oc) oc.remove();
      var nc = doc.getElementById('irCurs'); if (nc) document.body.appendChild(document.importNode(nc, true));
      document.title = doc.title;
      if (push) history.pushState({ ir: 1 }, '', url);
      var hash = new URL(url, location.href).hash;
      if (hash && document.querySelector(hash)) document.querySelector(hash).scrollIntoView(); else window.scrollTo(0, 0);
      setData(data); initPage(); P.compactOnMobile();
    }).catch(function () { location.href = url; }).then(function () {
      navBusy = false; document.documentElement.classList.remove('ir-loading');
      lb.style.width = '100%'; setTimeout(function () { lb.remove(); }, 300);
    });
  }
  window.addEventListener('popstate', function () { if ($('irRoot')) go(location.href, false); });
  function goPage(url, push) { if ($('irRoot') && isInternal(Object.assign(document.createElement('a'), { href: url }))) go(url, push); else location.href = url; }
  history.replaceState({ ir: 1 }, '', location.href);

  /* ================= clic: suoni, link, play, curiosità ================= */
  document.addEventListener('click', function (e) {
    if (!e.target.closest) return;
    var el = e.target.closest('.ir a,.ir button,.ir-fixed button,.ir-menu a,.ir-bottombar a');
    if (el) { var snd = el.getAttribute('data-snd') || 'click'; if (snd !== 'none') IRS.play(snd); }
    var a = e.target.closest('.ir a,.ir-menu a,.ir-fixed a,.ir-bottombar a'); // anche il menu del telefono e la barra in basso: la musica non si ferma
    if (a && !e.ctrlKey && !e.metaKey && !e.shiftKey && e.button === 0) {
      var href = a.getAttribute('href') || '';
      if (href.charAt(0) === '#') {
        var tgt = href.length > 1 && document.getElementById(href.slice(1));
        if (tgt) { e.preventDefault(); var bar = $('irTopbar'), off = (bar ? bar.getBoundingClientRect().bottom : 0) + 12; window.scrollTo({ top: tgt.getBoundingClientRect().top + window.pageYOffset - off, behavior: 'smooth' }); history.replaceState(history.state, '', href); }
        return;
      }
      if (isInternal(a)) { e.preventDefault(); go(a.href, true); return; }
      if (!a.target && IRS.isOn() && a.href) { e.preventDefault(); var h = a.href; setTimeout(function () { location.href = h; }, 160); return; }
    }
    var p = e.target.closest('[data-play]');
    if (p && ($('irRoot').contains(p) || p.closest('.ir-artmodal'))) { // anche dalla finestra della biografia
      var q = p.closest('[data-queue]'), list = q ? JSON.parse(q.getAttribute('data-queue')).map(function (i) { return tracks[i]; }) : tracks;
      P.setQueue(list, false); P.play(tracks[+p.getAttribute('data-play')]); return;
    }
    var cm = e.target.closest('[data-cmt]'); // 4.26.144: 💬 commenti di YouTube dalla scheda del brano
    if (cm) { var cv = cm.getAttribute('data-cmt'), ct = tracks.filter(function (x) { return x && x.id === cv; })[0]; if (!ct) { var cc = cm.closest('.ir-card'); ct = { id: cv, a: cc ? (cc.querySelector('.ir-artist') || {}).textContent || '' : '', t: cc ? (cc.querySelector('.ir-ttl') || {}).textContent || '' : '' }; } Cmt.open(ct); return; }
    var sh = e.target.closest('[data-share]');
    if (sh) { share(tracks[+sh.getAttribute('data-share')]); return; }
    var m = e.target.closest('[data-info]');
    if (m && $('irRoot').contains(m)) { Info.open(tracks[+m.getAttribute('data-info')], tracks); return; }
    var hf = e.target.closest('[data-hp-find]');
    if (hf && !hf.disabled) {
      var yi = hf.getAttribute('data-hp-find').split('|'); hf.disabled = true; hf.classList.add('is-loading');
      var fd = new FormData(); fd.append('action', 'ir_hp_find'); fd.append('y', yi[0]); fd.append('i', yi[1]);
      fetch(D.ajax, { method: 'POST', body: fd, credentials: 'same-origin' }).then(function (r) { return r.json(); }).then(function (r) {
        hf.disabled = false; hf.classList.remove('is-loading');
        if (!r || !r.success) { toast(T('an_hp_none') || 'Il video di questo brano non è ancora disponibile.'); return; }
        var t = { id: r.data.id, a: hf.getAttribute('data-a'), t: hf.getAttribute('data-t'), v: '', y: String(D.anno || ''), c: hf.getAttribute('data-cur') || '', g: hf.getAttribute('data-g') || 'Hit Parade', p: 0, n: 0, k: 0, o: '', e: '' };
        t.i = tracks.length; tracks.push(t);
        hf.removeAttribute('data-hp-find'); hf.setAttribute('data-play', t.i); hf.setAttribute('data-vid', t.id);
        var ph = hf.querySelector('.ir-hp-ph'); if (ph) { var im = new Image(); im.src = thumb(t); im.alt = ''; ph.replaceWith(im); }
        var ca = hf.closest('.ir-card'); if (ca) ca.setAttribute('data-vid', t.id);
        var fr = ca && ca.querySelector('.ir-foot-r');
        if (fr && !fr.children.length) fr.innerHTML = (t.c ? '<button class="ir-mini" type="button" data-info="' + t.i + '" data-snd="open">' + ICON.star + '<span class="ir-mini-t">' + esc(T('c_btn')) + '</span></button>' : '')
          + '<button class="ir-mini ir-like" type="button" data-like="' + esc(t.id) + '" data-snd="click" aria-label="' + esc(T('lk_btn') || 'Mi piace') + '" aria-pressed="false">' + ICON.heart + '<span></span></button>'
          + '<button class="ir-mini ir-mini-sh" type="button" data-share="' + t.i + '" data-snd="click" aria-label="' + esc(T('sh_btn')) + '">' + ICON.share + '</button>' + cmtBtn(t);
        P.setQueue([t], false); P.play(t);
      }).catch(function () { hf.disabled = false; hf.classList.remove('is-loading'); toast(T('an_hp_none') || 'Il video di questo brano non è ancora disponibile.'); });
      return;
    }
    var hp = e.target.closest('.ir-hp-toggle');
    if (hp) { var sec = $(hp.getAttribute('aria-controls')); if (sec) { var op = sec.hidden; sec.hidden = !op; hp.setAttribute('aria-expanded', op); hp.classList.toggle('is-open', op); } return; }
    var tg = e.target.closest('[data-story-toggle]');
    if (tg) {
      var st = $(tg.getAttribute('aria-controls')), open = !st.classList.contains('is-open');
      st.classList.toggle('is-open', open); tg.setAttribute('aria-expanded', open);
      tg.querySelector('span').textContent = open ? tg.getAttribute('data-less') : tg.getAttribute('data-more');
      if (!open) st.scrollIntoView({ behavior: 'smooth', block: 'start' });
    }
  });

  /* ================= bobine delle cassette che girano (funziona anche con le animazioni ridotte di Windows) ================= */
  function spin(w, on) {
    w._spin = on;
    if (!on || w._raf) return;
    var hubs = w.querySelectorAll('.ir-hub'), last = performance.now();
    var f = function (t) {
      w._a = ((w._a || 0) + (t - last) * 0.32) % 360; last = t;
      for (var i = 0; i < hubs.length; i++) hubs[i].style.transform = 'rotate(' + w._a + 'deg)';
      w._raf = (w._spin && document.body.contains(w)) ? requestAnimationFrame(f) : 0;
    };
    w._raf = requestAnimationFrame(f);
  }
  document.addEventListener('mouseover', function (e) {
    var w = e.target.closest && e.target.closest('.ir-tape-wrap');
    if (w && !(e.relatedTarget && w.contains(e.relatedTarget))) spin(w, true);
  });
  document.addEventListener('mouseout', function (e) {
    var w = e.target.closest && e.target.closest('.ir-tape-wrap');
    if (w && !(e.relatedTarget && w.contains(e.relatedTarget))) spin(w, false);
  });
  document.addEventListener('touchstart', function (e) {
    var w = e.target.closest && e.target.closest('.ir-tape-wrap'); if (!w) return;
    spin(w, true); clearTimeout(w._t); w._t = setTimeout(function () { spin(w, false); }, 1800);
  }, { passive: true });

  /* ================= barra e torna su ================= */
  var tk = false;
  function stickStrip() {
    var s = $('irSibs'), bar = $('irTopbar'); if (!s || !bar) return;
    var t = parseFloat(getComputedStyle(bar).top) || 0;
    s.style.top = (t + bar.offsetHeight) + 'px';
  }
  window.addEventListener('resize', stickStrip);
  var lastY = 0, upT = 0;
  function onScroll() { tk = false; var y = window.scrollY, bar = $('irTopbar'), top = $('irTop'); if (bar) bar.classList.toggle('is-solid', y > 40); if (top) { var up = y < lastY - 6, dn = y > lastY + 6; if (up) { top.classList.add('is-up'); clearTimeout(upT); upT = setTimeout(function () { top.classList.remove('is-up'); }, 3500); /* 4.26.92: resta un po' di più, così si fa in tempo a premerla */ } else if (dn) { top.classList.remove('is-up'); } lastY = y; top.classList.toggle('is-on', y > 500); document.documentElement.classList.toggle('ir-scrolled', y > 500); /* 4.26.132: la freccia dentro il lettore */ var now = Date.now(); if (now - docHt > 1500) { docHt = now; docH = document.documentElement.scrollHeight; winH = window.innerHeight; } top.classList.toggle('is-end', winH + y > docH - 140); } }
  var docH = 1e9, winH = 800, docHt = 0; // 4.26.37: l'altezza della pagina si legge al massimo ogni 1,5 s (leggerla a ogni fotogramma rallentava lo scorrimento)
  window.addEventListener('resize', function () { docHt = 0; }, { passive: true });
  // 4.26.38: pulsanti che aprono e chiudono un riquadro (pareri)
  document.addEventListener('click', function (e) {
    var b = e.target.closest && e.target.closest('[data-fold]'); if (!b) return;
    var box = document.getElementById(b.getAttribute('data-fold')); if (!box) return;
    var open = box.style.display === 'none'; box.style.display = open ? '' : 'none'; b.setAttribute('aria-expanded', open ? 'true' : 'false');
    if (open) {
      box.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
    }
  });
  window.addEventListener('scroll', function () { if (!tk) { tk = true; requestAnimationFrame(onScroll); } }, { passive: true });
  // 4.26.35: mentre si scorre tutte le animazioni decorative si fermano (la pagina scende fluida), ripartono subito dopo
  var scT = 0, root = document.documentElement;
  window.addEventListener('scroll', function () { if (!scT) root.classList.add('ir-scrolling'); clearTimeout(scT); scT = setTimeout(function () { scT = 0; root.classList.remove('ir-scrolling'); }, 220); }, { passive: true });
  /* 4.26.94: "torna su" — animazione nostra a piccoli passi (lo scorrimento "smooth" del browser sul telefono si fermava);
     se è aperta una finestra (scheda del brano, La storia, biografia…) la freccia riporta in cima la finestra, non la pagina dietro */
  var upAnim = 0;
  var PANES = '#irModal:not([hidden]), .ir-fixed.ir-artmodal:not([hidden]), .ir-fixed[role="dialog"]:not([hidden]):not(.ir-consent)';
  function openPanes() { return [].slice.call(document.querySelectorAll(PANES)); }
  function openPane() {
    var l = openPanes();
    for (var i = l.length - 1; i >= 0; i--) { var b = l[i].querySelector('.ir-win-body') || l[i]; if (b.scrollHeight > b.clientHeight + 5) return b; }
    return null;
  }
  function paneCheck() {
    var top = $('irTop'); if (!top) return;
    var open = openPanes().length > 0, b = open ? openPane() : null;
    document.documentElement.classList.toggle('ir-pane-open', open);
    top.classList.toggle('is-pane', !!b && b.scrollTop > 300);
  }
  document.addEventListener('scroll', function (e) { var t = e.target; if (t && t.nodeType === 1 && t.closest && t.closest('.ir-fixed') && t.id !== 'irTop') paneCheck(); }, { capture: true, passive: true });
  document.addEventListener('click', function () { setTimeout(paneCheck, 60); setTimeout(paneCheck, 400); }, true);
  window.addEventListener('popstate', function () { setTimeout(paneCheck, 60); });
  function toTop() {
    var pane = openPane();
    var get = pane ? function () { return pane.scrollTop; } : function () { return window.pageYOffset || document.documentElement.scrollTop || 0; };
    var set = pane ? function (y) { pane.scrollTop = y; } : function (y) { try { window.scrollTo({ top: y, left: 0, behavior: 'instant' }); } catch (x) { window.scrollTo(0, y); } };
    var y0 = get(); if (y0 <= 0) return;
    var t0 = 0, dur = Math.min(900, 350 + y0 / 8), id = ++upAnim;
    var stop = function () { upAnim++; off(); };
    var off = function () { ['touchstart', 'wheel'].forEach(function (ev) { window.removeEventListener(ev, stop, true); }); };
    setTimeout(function () { ['touchstart', 'wheel'].forEach(function (ev) { window.addEventListener(ev, stop, { passive: true, capture: true }); }); }, 120); // il tocco sulla freccia stessa non la ferma
    (function step(t) {
      if (id !== upAnim) return;
      if (!t0) t0 = t;
      var k = Math.min(1, (t - t0) / dur), e = 1 - Math.pow(1 - k, 3);
      set(Math.round(y0 * (1 - e)));
      if (k < 1) requestAnimationFrame(step); else { set(0); off(); paneCheck(); }
    })(performance.now());
  }
  document.addEventListener('click', function (e) { if (e.target.closest && e.target.closest('#irTop, .ir-ptop')) { e.preventDefault(); toTop(); } });

  /* ================= equalizzatore a LED ================= */
  window.IR_LEVEL = 0.55;
  var eqTimers = [];
  function initEQ() {
    eqTimers.forEach(clearInterval); eqTimers = [];
    each('[data-eq]', function (eq) {
      var small = window.matchMedia('(max-width:640px)').matches;
      var cols = small ? 12 : (+eq.getAttribute('data-eq') || 16), segs = small ? 12 : 16, C = [];
      eq.innerHTML = '';
      for (var i = 0; i < cols; i++) {
        var col = document.createElement('div'); col.className = 'ir-eq-col'; var arr = [];
        for (var j = 0; j < segs; j++) { var sg = document.createElement('div'); sg.className = 'ir-eq-seg'; col.appendChild(sg); arr.push(sg); }
        eq.appendChild(col); C.push({ s: arr, v: Math.random() * segs * 0.5, pk: 0, hold: 0 });
      }
      var visible = true;
      if ('IntersectionObserver' in window) new IntersectionObserver(function (en) { visible = en[0].isIntersecting; }).observe(eq);
      eqTimers.push(setInterval(function () {
        if (!visible || document.hidden || document.documentElement.classList.contains('ir-scrolling')) return;
        var lv = window.IR_LEVEL;
        C.forEach(function (c, i) {
          var shape = 1 - Math.abs(i / (cols - 1) - 0.35) * 0.9;
          var target = (Math.random() * 0.75 + 0.25) * segs * lv * shape * 1.5;
          if (Math.random() < 0.12) target = segs * (0.8 + Math.random() * 0.2) * lv * 1.4;
          c.v = c.v * 0.45 + target * 0.55;
          var n = Math.max(1, Math.min(segs, Math.round(c.v)));
          if (n >= c.pk) { c.pk = n; c.hold = 6; } else if (c.hold > 0) c.hold--; else c.pk = Math.max(n, c.pk - 1);
          for (var j = 0; j < segs; j++) {
            var cl = 'ir-eq-seg';
            if (j < n) cl += j < segs * 0.56 ? ' g' : j < segs * 0.81 ? ' y' : ' r';
            else if (j === c.pk - 1 && c.pk > n) cl += ' pk';
            if (c.s[j].className !== cl) c.s[j].className = cl;
          }
        });
      }, small ? 150 : 110));
    });
  }

  /* ================= contatore visite ================= */
  function counter() {
    var cnt = $('irCounter'); if (!cnt || !D.ajax) return;
    var today = new Date().toISOString().slice(0, 10), nuovo = 1;
    try { nuovo = localStorage.getItem('ir-visit') === today ? 0 : 1; localStorage.setItem('ir-visit', today); } catch (e) {}
    var body = new FormData(); body.append('action', 'ir_hit'); body.append('nuovo', nuovo); body.append('pagina', location.pathname);
    var later = window.requestIdleCallback || function (f) { setTimeout(f, 1200); };
    later(function () { fetch(D.ajax, { method: 'POST', body: body, credentials: 'same-origin' }).then(function (r) { return r.json(); }).then(function (r) {
      each('[data-k]', function (el) {
        var v = String(r[el.getAttribute('data-k')] || 0), w = Math.max(+el.getAttribute('data-w') || 6, v.length);
        while (v.length < w) v = '0' + v;
        el.innerHTML = v.split('').map(function (d) { return '<span class="ir-digit">' + d + '</span>'; }).join('');
      }, cnt);
    }).catch(function () {}); });
  }

  /* ================= consenso per YouTube (privacy) ================= */
  var Consent = (function () {
    var KEY = 'ir-consent', SIX = 182 * 864e5, box = null, after = null;
    function on() { return !(D.consent && D.consent.on === 0); }
    function read() { try { var v = JSON.parse(localStorage.getItem(KEY) || 'null'); if (v && v.t && Date.now() - v.t < SIX) return v.v; } catch (e) {} return null; }
    function save(v) { try { localStorage.setItem(KEY, JSON.stringify({ v: v, t: Date.now() })); } catch (e) {} }
    function ok() { return !on() || read() === 'yes'; }
    function build() {
      if (box) return box;
      box = document.createElement('div');
      box.className = 'ir-fixed ir-consent'; box.id = 'irConsent'; box.hidden = true;
      box.setAttribute('role', 'dialog'); box.setAttribute('aria-labelledby', 'irCkT'); box.setAttribute('aria-live', 'polite');
      var url = D.consent && D.consent.url;
      box.innerHTML = '<button type="button" class="ir-ck-x" data-ck="no" aria-label="' + esc(T('ck_no') || 'Rifiuta') + '">' + ICON.close + '</button>' +
        '<div class="ir-ck-body"><p class="ir-ck-ask" id="irCkAsk" hidden></p><p class="ir-ck-t" id="irCkT">' + esc(T('ck_title') || 'Musica da YouTube') + '</p>' +
        '<p class="ir-ck-txt">' + esc(T('ck_txt')) + (url ? ' <a href="' + esc(url) + '">' + esc(T('ck_link') || 'Privacy e cookie policy') + '</a>' : '') + '</p></div>' +
        '<div class="ir-ck-btns"><button type="button" class="ir-ck-b" data-ck="no">' + esc(T('ck_no') || 'Rifiuta') + '</button><button type="button" class="ir-ck-b is-ok" data-ck="yes">' + esc(T('ck_ok') || 'Accetta') + '</button></div>';
      document.body.appendChild(box);
      box.addEventListener('click', function (e) {
        var b = e.target.closest('[data-ck]'); if (!b) return;
        var yes = b.getAttribute('data-ck') === 'yes', was = read();
        save(yes ? 'yes' : 'no'); hide();
        if (yes) { mountPanels(); var f = after; after = null; if (f) f(); }
        else { after = null; if (was === 'yes') { try { P.stop(); } catch (x) {} location.reload(); } }
      });
      return box;
    }
    function show(askMsg) {
      build();
      var a = $('irCkAsk'); a.hidden = !askMsg; a.textContent = askMsg || '';
      box.hidden = false; box.classList.toggle('is-ask', !!askMsg);
      setTimeout(function () { var b = box.querySelector('.is-ok'); if (b && askMsg) try { b.focus({ preventScroll: true }); } catch (e) {} }, 30);
    }
    function hide() { if (box) box.hidden = true; }
    function ask(fn) { if (ok()) { if (fn) fn(); return; } after = fn || null; show(T('ck_ask')); }
    function init() {
      if (on() && read() === null) show('');
      mountPanels();
    }
    document.addEventListener('click', function (e) {
      if (e.target.closest('[data-consent-manage]')) { e.preventDefault(); after = null; show(''); }
      else if (e.target.closest('[data-consent-ask]')) { e.preventDefault(); ask(mountPanels); }
    });
    return { ok: ok, ask: ask, init: init };
  })();
  /* pannelli con video YouTube: l'iframe si crea solo dopo il consenso */
  function mountPanels() {
    if (!Consent.ok()) return;
    each('.ir-media-screen.is-yt[data-yt]', function (el) {
      var id = el.getAttribute('data-yt'); el.removeAttribute('data-yt');
      el.innerHTML = '<iframe src="https://www.youtube-nocookie.com/embed/' + id + '?autoplay=1&mute=1&loop=1&playlist=' + id + '&controls=0&modestbranding=1&playsinline=1&rel=0" title="Video" allow="autoplay; encrypted-media; picture-in-picture"></iframe>';
    });
  }

  /* ================= cuori ❤️ (contati nel sito) ================= */
  var Likes = (function () {
    var KEY = 'ir-likes', mine = {};
    try { (JSON.parse(localStorage.getItem(KEY) || '[]') || []).forEach(function (v) { mine[v] = 1; }); } catch (e) {}
    function save() { try { localStorage.setItem(KEY, JSON.stringify(Object.keys(mine))); } catch (e) {} }
    function n(v) { return (D.likes && D.likes[v]) || 0; }
    function paint(v) {
      each('[data-like="' + v + '"]', function (b) { b.classList.toggle('is-on', !!mine[v]); b.setAttribute('aria-pressed', !!mine[v]); var sp = b.querySelector('span'); if (sp) sp.textContent = n(v) || ''; });
      var pb = $('irPLike'); if (pb && P.current && P.current() && P.current().id === v) { pb.classList.toggle('is-on', !!mine[v]); pb.querySelector('span').textContent = n(v) || ''; }
    }
    function toggle(v) {
      if (!v) return; var on = !mine[v];
      if (on) mine[v] = 1; else delete mine[v]; save();
      if (!D.likes || Array.isArray(D.likes)) D.likes = {};
      D.likes[v] = Math.max(0, n(v) + (on ? 1 : -1)); paint(v);
      if (on) { var h = document.querySelector('[data-like="' + v + '"]'); if (h) { h.classList.add('is-pop'); setTimeout(function () { h.classList.remove('is-pop'); }, 500); } }
      var fd = new FormData(); fd.append('action', 'ir_like'); fd.append('v', v); fd.append('on', on ? 1 : 0);
      fetch(D.ajax, { method: 'POST', body: fd, credentials: 'same-origin' }).then(function (r) { return r.json(); }).then(function (r) { if (r && r.success) { D.likes[v] = r.data.n; paint(v); } }).catch(function () {});
    }
    function paintBtn(b) { var v = b.getAttribute('data-like'); b.classList.toggle('is-on', !!mine[v]); b.setAttribute('aria-pressed', !!mine[v]); var sp = b.querySelector('span'); if (sp) sp.textContent = n(v) || ''; }
    return { has: function (v) { return !!mine[v]; }, n: n, toggle: toggle, paint: paint, paintBtn: paintBtn };
  })();
  document.addEventListener('click', function (e) {
    var b = e.target.closest && e.target.closest('[data-like]');
    if (b) { e.preventDefault(); e.stopPropagation(); Likes.toggle(b.getAttribute('data-like')); return; }
    if (e.target.closest && e.target.closest('#irPLike')) { var c = P.current && P.current(); if (c) Likes.toggle(c.id); }
  }, true);
  /* 4.26.0: voto al sito (stelle + parere) */
  var STAR_T = { 1: 'Non mi è piaciuto', 2: 'Così così', 3: 'Buono', 4: 'Molto bello', 5: 'Bellissimo!' };
  document.addEventListener('change', function (e) {
    var i = e.target && e.target.closest && e.target.closest('.ir-starpick input'); if (!i) return;
    var t = $('irStarT'); if (t) t.textContent = STAR_T[i.value] || '';
  });
  document.addEventListener('submit', function (e) {
    var f = e.target.closest && e.target.closest('#irVotoForm'); if (!f) return;
    e.preventDefault();
    var m = $('irVotoMsg'), btn = f.querySelector('button[type=submit]'), fd = new FormData(f); fd.append('action', 'ir_voto_add');
    if (!f.querySelector('input[name=stelle]:checked')) { m.textContent = 'Scegli da 1 a 5 stelle.'; m.className = 'ir-muro-msg is-err'; return; }
    btn.disabled = true; m.textContent = '…'; m.className = 'ir-muro-msg';
    fetch(D.ajax, { method: 'POST', body: fd, credentials: 'same-origin' }).then(function (r) { return r.json(); }).then(function (r) {
      btn.disabled = false;
      if (r && r.success) { m.textContent = (r.data && r.data.msg) || 'Grazie!'; m.className = 'ir-muro-msg is-ok'; f.reset(); var t = $('irStarT'); if (t) t.textContent = ''; setTimeout(function () { if (openModal && openModal.id === 'irVotoModal') modal(null); m.textContent = ''; m.className = 'ir-muro-msg'; }, 2600); }
      else { m.textContent = (r && r.data && r.data.msg) || 'Errore, riprova.'; m.className = 'ir-muro-msg is-err'; }
    }).catch(function () { btn.disabled = false; m.textContent = 'Errore di rete, riprova.'; m.className = 'ir-muro-msg is-err'; });
  });
  /* archivio dei pareri: finestra con "Carica altri" */
  var ARK = { voti: { f: 'pareri.txt', t: 'I pareri dei visitatori' } };
  function arkLoad(m, kind) {
    var more = m.querySelector('.ir-ark-more'), list = m.querySelector('.ir-ark-list'), page = +(m.getAttribute('data-page') || 0);
    more.disabled = true;
    var fd = new FormData(); fd.append('action', 'ir_archivio'); fd.append('kind', kind); fd.append('page', page);
    fetch(D.ajax, { method: 'POST', body: fd, credentials: 'same-origin' }).then(function (r) { return r.json(); }).then(function (r) {
      more.disabled = false;
      if (!r || !r.success) { list.insertAdjacentHTML('beforeend', '<p class="ir-bio-wait">Non disponibile, riprova.</p>'); return; }
      list.insertAdjacentHTML('beforeend', r.data.html); m.setAttribute('data-page', page + 1);
      more.hidden = !r.data.more;
    }).catch(function () { more.disabled = false; list.insertAdjacentHTML('beforeend', '<p class="ir-bio-wait">Errore di rete, riprova.</p>'); });
  }
  function openArk(kind) {
    var id = 'irArk_' + kind, m = $(id), k = ARK[kind]; if (!k) return;
    if (!m) {
      m = document.createElement('div'); m.id = id; m.className = 'ir-fixed ir-artmodal'; m.hidden = true; m.setAttribute('role', 'dialog'); m.setAttribute('aria-modal', 'true'); m.setAttribute('data-page', '0');
      m.innerHTML = '<div class="ir-artmodal-bg" data-art-close></div><div class="ir-win ir-artmodal-win"><div class="ir-win-bar"><span class="ir-win-dots"><i></i><i></i><i></i></span><span>' + k.f + '</span>' +
        '<button type="button" class="ir-artmodal-x" data-art-close aria-label="Chiudi">' + ICON.close + '</button></div><div class="ir-win-body ir-artmodal-body"><h3 class="ir-voto-h">' + k.t + '</h3>' +
        '<div class="ir-ark-list ir-pareri"></div><p class="ir-ark-wrap"><button type="button" class="ir-btn ir-btn-sm ir-ark-more" data-ark-more="' + kind + '">Carica altri</button></p></div></div>';
      document.body.appendChild(m); arkLoad(m, kind);
    }
    modal(id);
  }
  document.addEventListener('click', function (e) {
    if (!e.target.closest) return;
    var a = e.target.closest('[data-ark]'); if (a) { e.preventDefault(); openArk(a.getAttribute('data-ark')); return; }
    var mo = e.target.closest('[data-ark-more]'); if (mo) { e.preventDefault(); arkLoad(mo.closest('.ir-artmodal'), mo.getAttribute('data-ark-more')); }
  });

  /* ================= web app: installazione ================= */
  var App = (function () {
    var deferred = null, done = false, box = null;
    var standalone = function () { /* 4.26.92: anche app a schermo intero e app installate da Android */ return (window.matchMedia && matchMedia('(display-mode: standalone), (display-mode: fullscreen), (display-mode: minimal-ui), (display-mode: window-controls-overlay)').matches) || navigator.standalone === true || /^android-app:/.test(document.referrer || '') || (function () { try { return sessionStorage.getItem('ir_is_app') === '1'; } catch (e) { return false; } })(); };
    if (standalone()) { document.documentElement.classList.add('ir-is-app'); try { sessionStorage.setItem('ir_is_app', '1'); } catch (e) {} }
    var ios = /iPhone|iPad|iPod/i.test(navigator.userAgent) || (navigator.platform === 'MacIntel' && navigator.maxTouchPoints > 1);
    function canShow() { return !standalone() && !done && (deferred || ios); }
    function paint() { each('[data-app-install]', function (b) { b.hidden = !canShow(); }); maybeAsk(); }
    /* invito sul telefono: una volta, alla seconda pagina vista, poi di nuovo dopo 30 giorni se rimandato */
    var asked = false;
    function pages() { try { return +sessionStorage.getItem('ir-pv') || 0; } catch (e) { return 2; } }
    function pageView() { try { sessionStorage.setItem('ir-pv', String(pages() + 1)); } catch (e) {} paint(); }
    function maybeAsk() {
      if (asked || !canShow() || !/Android|iPhone|iPad|iPod/i.test(navigator.userAgent)) return;
      var c = $('irConsent'); if (c && !c.hidden) return;
      var last = 0; try { last = +localStorage.getItem('ir-app-ask') || 0; } catch (e) {}
      if (Date.now() - last < 30 * 864e5) return;
      if (pages() < 2) return;
      asked = true;
      var b = document.createElement('div'); b.className = 'ir-fixed ir-consent ir-app-ask'; b.setAttribute('role', 'dialog');
      b.innerHTML = '<div class="ir-app-ask-ic"><img src="' + esc((D.app && D.app.icon) || '') + '" alt=""></div><div class="ir-ck-body"><p class="ir-ck-t">' + esc(T('app_ask_t')) + '</p><p class="ir-ck-txt">' + esc(T('app_ask')) + '</p></div>' +
        '<div class="ir-ck-btns"><button type="button" class="ir-ck-b" data-ask="no">' + esc(T('app_later') || 'Non ora') + '</button><button type="button" class="ir-ck-b is-ok" data-ask="yes">' + ICON.down + esc(T('app_btn')) + '</button></div>';
      document.body.appendChild(b);
      b.addEventListener('click', function (e) {
        var k = e.target.closest('[data-ask]'); if (!k) return;
        try { localStorage.setItem('ir-app-ask', String(Date.now())); } catch (x) {}
        b.remove(); if (k.getAttribute('data-ask') === 'yes') install();
      });
    }
    function iosHelp() {
      if (!box) {
        box = document.createElement('div'); box.className = 'ir-fixed ir-consent ir-app-help'; box.hidden = true; box.setAttribute('role', 'dialog');
        box.innerHTML = '<button type="button" class="ir-ck-x" data-app-close aria-label="Chiudi">' + ICON.close + '</button><div class="ir-ck-body"><p class="ir-ck-t">' + esc(T('app_ios_t')) + '</p><p class="ir-ck-txt">' + esc(T('app_ios_i')) +
          '</p><p class="ir-app-steps"><span>1 · <b>⬆ Condividi</b></span><span>2 · <b>➕ Aggiungi alla schermata Home</b></span><span>3 · <b>Aggiungi</b></span></p></div><div class="ir-ck-btns"><button type="button" class="ir-ck-b is-ok" data-app-close>' + esc(T('app_ios_ok') || 'Ho capito') + '</button></div>';
        document.body.appendChild(box);
        box.addEventListener('click', function (e) { if (e.target.closest('[data-app-close]')) box.hidden = true; });
      }
      box.hidden = false;
    }
    function install() {
      if (deferred) { deferred.prompt(); deferred.userChoice.then(function () { deferred = null; paint(); }); return; }
      if (ios) iosHelp();
    }
    function init() {
      var A = D.app || {};
      if ('serviceWorker' in navigator && A.sw) {
        if (A.off) navigator.serviceWorker.getRegistrations().then(function (rs) { rs.forEach(function (r) { r.update(); }); }).catch(function () {});
        else {
          var hadCtrl = !!navigator.serviceWorker.controller, reloaded = false;
          // quando arriva una nuova versione del sito, l'app si ricarica da sola una volta
          navigator.serviceWorker.addEventListener('controllerchange', function () { if (hadCtrl && !reloaded) { reloaded = true; location.reload(); } });
          var reg = function () { navigator.serviceWorker.register(A.sw, { scope: A.scope || '/' }).then(function (r) { try { r.update(); } catch (x) {} }).catch(function () {}); };
          if (document.readyState === 'complete') reg(); else window.addEventListener('load', reg);
        }
      }
      if (A.off) return;
      window.addEventListener('beforeinstallprompt', function (e) { e.preventDefault(); deferred = e; paint(); });
      window.addEventListener('appinstalled', function () { done = true; deferred = null; paint(); toast('📲 ' + T('app_done')); });
      document.addEventListener('click', function (e) { if (e.target.closest('[data-app-install]')) { e.preventDefault(); install(); } });
      paint();
    }
    return { init: init, paint: paint, pageView: pageView };
  })();

  /* ================= condividi un brano (WhatsApp / condivisione del telefono) ================= */
  function shareUrl(t, extra) {
    if (D.mode === 'canzone' && D.canon && !extra && tracks[0] === t) return D.canon; // pagina di una canzone: il suo indirizzo
    var g = gen(t), base = g.url || location.href.split('#')[0].replace(/([?&])(brano|ded)=[^&]*/g, '$1').replace(/&&+/g, '&').replace(/[?&]+$/, ''); // numeri uno: resta l'anno (?anno=…)
    return base + (base.indexOf('?') < 0 ? '?' : '&') + 'brano=' + encodeURIComponent(t.id) + (extra || '');
  }
  function sendLink(msg, url, title) {
    if (navigator.share && /Android|iPhone|iPad|iPod/i.test(navigator.userAgent)) { navigator.share({ title: title, text: msg, url: url }).catch(function () {}); return; }
    window.open('https://wa.me/?text=' + encodeURIComponent(msg + ' ' + url), '_blank', 'noopener');
  }
  /* 4.26.109: tasto "schermo intero" del player (il video di YouTube a tutto schermo, con i suoi comandi) */
  document.addEventListener('click', function (e) {
    var b = e.target.closest && e.target.closest('#irPFull'); if (!b) return;
    e.preventDefault();
    var f = document.querySelector('.ir-player .ir-video iframe') || document.querySelector('.ir-player .ir-video');
    if (!f) return;
    var go = f.requestFullscreen || f.webkitRequestFullscreen || f.webkitEnterFullscreen || f.msRequestFullscreen;
    if (go) { try { var r = go.call(f); if (r && r.catch) r.catch(function () { toast('Usa il tasto ⛶ in basso a destra nel video'); }); } catch (x) { toast('Usa il tasto ⛶ in basso a destra nel video'); } }
    else toast('Usa il tasto ⛶ in basso a destra nel video');
  });
  /* 4.26.107: "Condividi il sito" nel menu: condivisione del telefono (WhatsApp ecc.) con il link della Home */
  document.addEventListener('click', function (e) {
    var b = e.target.closest && e.target.closest('[data-share-site]'); if (!b) return;
    e.preventDefault();
    /* 4.26.235: Facebook, Instagram e TikTok non prendono il testo da "Condividi": si copia, così basta incollarlo */
    try { navigator.clipboard.writeText((b.getAttribute('data-msg') || 'Infinite Rhythms') + ' ' + (b.getAttribute('data-url') || (location.origin + '/'))).then(function () { toast(b.getAttribute('data-cp') || 'Messaggio copiato'); }).catch(function () {}); } catch (x) {}
    sendLink(b.getAttribute('data-msg') || 'Infinite Rhythms', b.getAttribute('data-url') || (location.origin + '/'), 'Infinite Rhythms');
  });
  function shareLink(t) {
    if (!t) return;
    sendLink(T('sh_msg', { titolo: t.t, artista: t.a }) || ('«' + t.t + '» di ' + t.a), shareUrl(t), t.t);
  }
  /* 4.26.26: "Condividi" apre la finestra con "Manda il link" oppure "Dedicala a qualcuno" */
  function share(t) { if (!t) return; if (typeof Dedica !== 'undefined' && T('dd_k')) Dedica.sheet(t); else shareLink(t); }

  /* ================= 4.26.26: dedica una canzone =================
     La dedica NON si salva sul sito: viaggia dentro il link (?brano=ID&ded=…). Chi apre il link vede la finestra con la dedica. */
  var Dedica = (function () {
    var LS = 'ir-dd-da';
    function enc(o) { return btoa(unescape(encodeURIComponent(JSON.stringify(o)))).replace(/\+/g, '-').replace(/\//g, '_').replace(/=+$/, ''); }
    function dec(s) { try { s = String(s).replace(/-/g, '+').replace(/_/g, '/'); while (s.length % 4) s += '='; var o = JSON.parse(decodeURIComponent(escape(atob(s)))); return o && typeof o === 'object' ? o : null; } catch (e) { return null; } }
    function clean(s, max) { return String(s || '').replace(/https?:\/\/\S+|www\.\S+|\S+\.(com|it|net|org)\b\S*/gi, '').replace(/[<>]/g, '').replace(/\s+/g, ' ').trim().slice(0, max); }
    function flat(s) { return String(s || '').toLowerCase().normalize('NFD').replace(/[\u0300-\u036f]/g, '').replace(/0/g, 'o').replace(/1/g, 'i').replace(/3/g, 'e').replace(/[4@]/g, 'a').replace(/[5$]/g, 's').replace(/k/g, 'c').replace(/[jy]/g, 'i'); }
    function bad(s) { var toks = flat(s).split(/[^a-z]+/); return (D.ddbad || []).some(function (w) { return toks.some(function (x) { return x.indexOf(w) >= 0; }); }); }
    function shell(id, file, cls) {
      var m = $(id); if (m) return m;
      m = document.createElement('div'); m.id = id; m.className = 'ir-fixed ir-artmodal ' + cls; m.hidden = true; m.setAttribute('role', 'dialog'); m.setAttribute('aria-modal', 'true');
      m.innerHTML = '<div class="ir-artmodal-bg" data-art-close></div><div class="ir-win ir-artmodal-win"><div class="ir-win-bar"><span class="ir-win-dots"><i></i><i></i><i></i></span><span>' + file + '</span>' +
        '<button type="button" class="ir-artmodal-x" data-art-close aria-label="Chiudi">' + ICON.close + '</button></div><div class="ir-win-body ir-artmodal-body"></div></div>';
      document.body.appendChild(m); return m;
    }
    function songBox(t) { return '<div class="ir-dd-song"><img src="' + thumb(t) + '" alt="" width="120" height="68"><div><b>' + esc(t.t) + '</b><span>' + esc(t.a) + (t.y ? ' · ' + esc(t.y) : '') + '</span></div></div>'; }
    function sheet(t, pre) {
      pre = pre || {};
      var m = shell('irDdSheet', 'dedica.txt', 'ir-dd'), body = m.querySelector('.ir-artmodal-body'), da = ''; try { da = localStorage.getItem(LS) || ''; } catch (e) {}
      body.innerHTML = songBox(t) +
        '<button type="button" class="ir-btn ir-dd-link" data-snd="click">' + ICON.share + esc(T('dd_link')) + '</button>' +
        '<p class="ir-dd-or"><span>' + esc(T('dd_or')) + '</span></p>' +
        '<h3 class="ir-dd-h">' + esc(T('dd_k')) + '</h3><p class="ir-dd-i">' + esc(T('dd_i')) + '</p>' +
        '<form class="ir-dd-form" novalidate>' +
        '<label>' + esc(T('dd_per')) + '<input name="p" maxlength="30" autocomplete="off" placeholder="' + esc(T('dd_per_ph')) + '"></label>' +
        '<label>' + esc(T('dd_msg')) + ' <small class="ir-dd-cnt">0/160</small><textarea name="m" maxlength="160" rows="3" placeholder="' + esc(T('dd_msg_ph')) + '"></textarea></label>' +
        '<label>' + esc(T('dd_da')) + '<input name="d" maxlength="30" autocomplete="nickname" placeholder="' + esc(T('dd_da_ph')) + '"></label>' +
        '<p class="ir-dd-err" role="alert"></p><button class="ir-btn ir-dd-go" type="submit" data-snd="click">💌 ' + esc(T('dd_go')) + '</button></form>';
      var f = body.querySelector('form'), err = body.querySelector('.ir-dd-err');
      f.p.value = pre.per || ''; f.d.value = da;
      f.m.addEventListener('input', function () { body.querySelector('.ir-dd-cnt').textContent = f.m.value.length + '/160'; });
      body.querySelector('.ir-dd-link').addEventListener('click', function () { modal(null); shareLink(t); });
      f.addEventListener('submit', function (e) {
        e.preventDefault();
        var o = { p: clean(f.p.value, 30), m: clean(f.m.value, 160), d: clean(f.d.value, 30) };
        if (!o.p || !o.d) { err.textContent = T('dd_need'); return; }
        if (bad(o.p + ' ' + o.m + ' ' + o.d)) { err.textContent = T('dd_bad'); return; }
        try { localStorage.setItem(LS, o.d); } catch (x) {}
        modal(null);
        sendLink(T('dd_wa', { per: o.p, da: o.d, titolo: t.t, artista: t.a }), shareUrl(t, '&ded=' + enc(o)), t.t);
      });
      modal('irDdSheet');
      // 4.26.47: la tastiera non si apre da sola (copriva i campi); quando tocchi un campo, la finestra lo porta in vista
    }
    /* chi apre il link della dedica */
    function show() {
      var q = location.search, mm = q.match(/[?&]ded=([A-Za-z0-9_-]{4,900})/); if (!mm) return;
      var o = dec(mm[1]), vb = q.match(/[?&]brano=([A-Za-z0-9_-]{11})/);
      try { history.replaceState(history.state, '', location.pathname + q.replace(/([?&])ded=[^&]*&?/, '$1').replace(/[?&]$/, '') + location.hash); } catch (e) {}
      if (!o) return;
      o = { p: clean(o.p, 30), m: clean(o.m, 160), d: clean(o.d, 30) };
      if (!o.p || bad(o.p + ' ' + o.m + ' ' + o.d)) o.m = '';
      var t = null; if (vb) tracks.some(function (x) { if (x.id === vb[1]) { t = x; return true; } return false; });
      var m = shell('irDdView', 'dedica.txt', 'ir-ddv'), body = m.querySelector('.ir-artmodal-body');
      body.innerHTML = '<div class="ir-ddv-card"><p class="ir-ddv-k">' + esc(T('dd_open_k')) + '</p>' +
        (o.p ? '<h3 class="ir-ddv-to">' + esc(T('dd_open_t', { per: o.p })) + '</h3>' : '') +
        (o.m ? '<p class="ir-ddv-msg">“' + esc(o.m) + '”</p>' : '') +
        (o.d ? '<p class="ir-ddv-from">' + esc(T('dd_from', { da: o.d })) + '</p>' : '') +
        (t ? songBox(t) + '<button type="button" class="ir-btn ir-ddv-play" data-snd="play">' + ICON.play + esc(T('dd_play')) + '</button>' : '') +
        '<div class="ir-ddv-row">' + (t && o.d ? '<button type="button" class="ir-line ir-ddv-reply">💌 ' + esc(T('dd_reply')) + '</button>' : '') +
        '<button type="button" class="ir-line" data-art-close>' + esc(T('dd_close')) + '</button></div></div>';
      var pb = body.querySelector('.ir-ddv-play'); if (pb) pb.addEventListener('click', function () { modal(null); P.setQueue(tracks, false); P.play(t); });
      var rb = body.querySelector('.ir-ddv-reply'); if (rb) rb.addEventListener('click', function () { sheet(t, { per: o.d }); });
      modal('irDdView');
    }
    return { sheet: sheet, show: show };
  })();

  /* ================= 4.26.29: cerca una canzone (in tutte le pagine) ================= */
  var Search = (function () {
    var tm = 0, seq = 0;
    function shell() {
      var m = $('irSearch'); if (m) return m;
      m = document.createElement('div'); m.id = 'irSearch'; m.className = 'ir-fixed ir-artmodal ir-srch'; m.hidden = true; m.setAttribute('role', 'dialog'); m.setAttribute('aria-modal', 'true'); m.setAttribute('aria-label', T('sr_t'));
      m.innerHTML = '<div class="ir-artmodal-bg" data-art-close></div><div class="ir-win ir-artmodal-win"><div class="ir-win-bar"><span class="ir-win-dots"><i></i><i></i><i></i></span><span>cerca.txt</span>' +
        '<button type="button" class="ir-artmodal-x" data-art-close aria-label="Chiudi">' + ICON.close + '</button></div><div class="ir-win-body ir-artmodal-body">' +
        '<h3 class="ir-srch-h">' + esc(T('sr_t')) + '</h3><input type="search" class="ir-srch-q" autocomplete="off" enterkeyhint="search" placeholder="' + esc(T('sr_ph')) + '" aria-label="' + esc(T('sr_t')) + '">' +
        '<p class="ir-srch-i" aria-live="polite">' + esc(T('sr_i')) + '</p><ul class="ir-srch-list"></ul></div></div>';
      document.body.appendChild(m);
      var q = m.querySelector('.ir-srch-q'), info = m.querySelector('.ir-srch-i'), ul = m.querySelector('.ir-srch-list');
      q.addEventListener('input', function () {
        clearTimeout(tm); var v = q.value.trim();
        if (v.length < 2) { ul.innerHTML = ''; info.textContent = T('sr_i'); return; }
        info.textContent = T('sr_wait');
        tm = setTimeout(function () {
          var my = ++seq, b = new FormData(); b.append('action', 'ir_search'); b.append('q', v);
          fetch(D.ajax, { method: 'POST', body: b, credentials: 'same-origin' }).then(function (r) { return r.json(); }).then(function (r) {
            if (my !== seq) return;
            var L = (r && r.r) || [];
            info.textContent = L.length ? T('sr_n', { n: r.n > L.length ? L.length + ' / ' + r.n : L.length }) : T('sr_none');
            ul.innerHTML = L.map(function (x) {
              return '<li><button type="button" data-u="' + esc(x.u) + '" data-id="' + esc(x.id) + '" style="--c:' + esc(x.c || 'var(--ir-accent)') + '">' +
                '<i class="ir-srch-th"><img src="https://i.ytimg.com/vi/' + esc(x.id) + '/mqdefault.jpg" alt="" width="96" height="54" loading="lazy"></i>' + /* 4.26.80: miniatura in una cornice fissa */
                '<span><b>' + esc(x.t) + '</b><small>' + esc(x.a) + (x.y ? ' · ' + esc(x.y) : '') + '</small><em>' + esc(x.g) + '</em></span></button></li>';
            }).join('');
          }).catch(function () { if (my === seq) info.textContent = T('sr_none'); });
        }, 250);
      });
      ul.addEventListener('click', function (e) {
        var bt = e.target.closest('[data-u]'); if (!bt) return;
        var u = bt.getAttribute('data-u'), id = bt.getAttribute('data-id');
        modal(null);
        if (!u) return;
        var url = u + (u.indexOf('?') < 0 ? '?' : '&') + 'brano=' + encodeURIComponent(id);
        var same = false; try { same = new URL(url, location.href).origin === location.origin; } catch (x) {} if (same && $('irRoot')) go(url, true); else location.href = url;
      });
      return m;
    }
    function open() { var m = shell(); modal('irSearch'); var q = m.querySelector('.ir-srch-q'); setTimeout(function () { try { q.focus(); q.select(); } catch (e) {} }, 60); }
    document.addEventListener('click', function (e) { if (e.target.closest && e.target.closest('[data-search]')) { e.preventDefault(); open(); } });
    return { open: open };
  })();
  /* link condiviso (?brano=ID): porta al brano e lo evidenzia */
  function openShared() {
    var m = location.search.match(/[?&]brano=([A-Za-z0-9_-]{11})/); if (!m) return;
    Cards.all(); // 4.26.149: il brano cercato potrebbe non essere ancora disegnato
    var el = document.querySelector('#irRoot .ir-card[data-vid="' + m[1] + '"]'); if (!el) return;
    var hs = el.closest('.ir-hp-sec'); if (hs && hs.hidden) { hs.hidden = false; var hb = document.querySelector('.ir-hp-toggle[aria-controls="' + hs.id + '"]'); if (hb) { hb.setAttribute('aria-expanded', 'true'); hb.classList.add('is-open'); } }
    // 4.26.122: le schede lontane non sono ancora disegnate (content-visibility: auto) e la loro altezza è stimata:
    // lo scorrimento finiva troppo in alto o troppo in basso. Prima si disegnano davvero, poi si scorre e si corregge.
    var cv = [].slice.call(document.querySelectorAll('#irRoot .ir-card, #irRoot .ir-section, #irRoot .ir-support'));
    cv.forEach(function (c) { c.style.contentVisibility = 'visible'; });
    var mid = function () { var r = el.getBoundingClientRect(), top = 0; ['irTopbar', 'irSibs'].forEach(function (k) { var b = $(k), q = b && b.getBoundingClientRect(); if (q && q.height && q.top <= top + 4 && q.bottom > top) top = q.bottom; }); /* sotto la barra in alto (e le cassette, se restano ferme) */ 
      // 4.26.249: chi arriva da uno Short vede per la prima volta l'avviso di YouTube, che copriva proprio il brano: si resta nello spazio sopra
      var bot = window.innerHeight, cb = $('irConsent'), cr = cb && !cb.hidden && cb.getBoundingClientRect(); if (cr && cr.height && cr.top > top && cr.top < bot) bot = cr.top;
      return top + Math.max(8, (bot - top - r.height) / 2) - r.top; };
    var place = function (smooth) { var d = mid(); if (Math.abs(d) > 8) window.scrollTo({ top: Math.max(0, window.pageYOffset - d), behavior: smooth ? 'smooth' : 'auto' }); };
    setTimeout(function () {
      place(true);
      el.classList.add('is-flash');
      [700, 1300, 2000].forEach(function (ms) { setTimeout(function () { if (Math.abs(mid()) > 40) place(false); }, ms); }); // se qualcosa sopra ha cambiato altezza, si corregge
      setTimeout(function () { el.classList.remove('is-flash'); cv.forEach(function (c) { c.style.contentVisibility = ''; }); }, 3600);
    }, 150);
  }

  /* ================= curiosità ================= */
  var Info = (function () {
    var modal = $('irModal'), list = [], cur = null, lastFocus = null, cache = {};
    // 4.26.67: sul computer copertina e "Dettagli" in una colonna a sinistra che resta ferma mentre scorre il testo
    var sideMq = window.matchMedia ? window.matchMedia('(min-width: 761px)') : null;
    function side() {
      if (!modal) return;
      var body = modal.querySelector('.ir-win-body'), head = modal.querySelector('.ir-m-head'), img = $('irMImg'), det = $('irMDet'); if (!body || !head || !img || !det) return;
      var sd = $('irMSide');
      if (sideMq && sideMq.matches) {
        if (!sd) { sd = document.createElement('div'); sd.id = 'irMSide'; sd.className = 'ir-m-side'; }
        if (sd.parentNode !== body || body.firstChild !== sd) body.insertBefore(sd, body.firstChild);
        if (img.parentNode !== sd) sd.appendChild(img);
        if (det.parentNode !== sd) sd.appendChild(det);
      } else if (sd) {
        head.insertBefore(img, head.firstChild);
        body.insertBefore(det, head.nextSibling);
        if (sd.parentNode) sd.parentNode.removeChild(sd);
      }
      // 4.26.114: sul telefono l'immagine sta in una cornice orizzontale (16:9) più bassa; lo sfondo sfocato resta dentro la cornice
      var fr = $('irMMedia');
      if (!(sideMq && sideMq.matches)) {
        if (!fr) { fr = document.createElement('figure'); fr.id = 'irMMedia'; fr.className = 'ir-m-media'; }
        if (img.parentNode !== fr) { (img.parentNode || head).insertBefore(fr, img); fr.appendChild(img); }
        [].forEach.call(head.querySelectorAll(':scope > .ir-sqbg'), function (x) { x.parentNode.removeChild(x); });
      } else if (fr) {
        fr.parentNode.insertBefore(img, fr); fr.parentNode.removeChild(fr);
      }
    }
    if (sideMq) { var onMq = function () { side(); }; if (sideMq.addEventListener) sideMq.addEventListener('change', onMq); else if (sideMq.addListener) sideMq.addListener(onMq); }
    // 4.26.58: un grassetto è un titoletto solo se sta da solo (sulla sua riga); dentro una frase resta nella frase
    function subs(el) {
      if (!el) return;
      each('strong, b', function (x) {
        var p = x.parentNode; if (!p || !/^(P|LI|DIV)$/.test(p.nodeName)) return;
        var nx = x.nextSibling; while (nx && nx.nodeType === 3 && !nx.nodeValue.trim()) nx = nx.nextSibling;
        var pv = x.previousSibling; while (pv && pv.nodeType === 3 && !pv.nodeValue.trim()) pv = pv.previousSibling;
        var alone = p.textContent.trim() === x.textContent.trim() || (!pv && nx && nx.nodeName === 'BR');
        if (alone && p.nodeName !== 'LI') x.classList.add('ir-m-sub');
      }, el);
    }
    function fill(t) {
      side();
      $('irMNum').textContent = t.n ? T('track') + ' ' + pad(t.n) : gen(t).label;
      var mi = $('irMImg'), mf = $('irMMedia'); mi.classList.remove('is-sq'); mi.style.removeProperty('--sqc'); mi.style.removeProperty('--pz'); if (mf) { [].forEach.call(mf.querySelectorAll('.ir-sqbg'), function (x) { x.parentNode.removeChild(x); }); mf.style.setProperty('--mimg', 'url("' + String(t.m || thumb(t, true)).replace(/"/g, '%22') + '")'); mf.classList.toggle('is-cover', !!t.m); }
      if (t.m) { mi.classList.remove('is-pillar'); mi.setAttribute('data-tb', '1'); mi.src = t.m; } else { mi.classList.remove('is-pillar'); mi.removeAttribute('data-tb'); mi.src = thumb(t, true); } /* 4.26.66: copertina scelta da Andrea */ $('irMArtist').textContent = t.a; $('irMTitle').textContent = t.t;
      $('irMVer').textContent = (t.v ? t.v + ' · ' : '') + (t.y || '');
      // 4.26.51: in alto il nome dell'artista (come Spotify) e la scheda "Dettagli"
      var wb = document.querySelector('#irModal .ir-win-bar > span:nth-child(2)'); if (wb) { wb.setAttribute('data-t', t.a); }
      var dt = $('irMDet'); if (dt) {
        var row = function (ic, txt) { return txt ? '<li><i aria-hidden="true">' + ic + '</i><span>' + txt + '</span></li>' : ''; };
        dt.innerHTML = '<h4>Dettagli</h4><ul>' +
          row('<svg viewBox="0 0 24 24"><rect x="3" y="5" width="18" height="16" rx="2" fill="none" stroke="currentColor" stroke-width="2"/><path d="M3 10h18M8 3v4M16 3v4" stroke="currentColor" stroke-width="2"/></svg>', t.y ? 'Uscito nel <b>' + esc(t.y) + '</b>' : '') +
          row('<svg viewBox="0 0 24 24"><circle cx="12" cy="12" r="9" fill="none" stroke="currentColor" stroke-width="2"/><circle cx="12" cy="12" r="2.5" fill="currentColor"/></svg>', 'Genere: <b>' + esc(gen(t).label) + '</b>') +
          row('<svg viewBox="0 0 24 24"><path d="M4 12a8 8 0 0 1 14-5M20 12a8 8 0 0 1-14 5" fill="none" stroke="currentColor" stroke-width="2"/><path d="M18 3v4h-4M6 21v-4h4" fill="none" stroke="currentColor" stroke-width="2"/></svg>', t.v ? 'Versione: <b>' + esc(t.v) + '</b>' : '') +
          row('<svg viewBox="0 0 24 24"><path d="M9 18V5l12-2v13" fill="none" stroke="currentColor" stroke-width="2"/><circle cx="6" cy="18" r="3" fill="none" stroke="currentColor" stroke-width="2"/><circle cx="18" cy="16" r="3" fill="none" stroke="currentColor" stroke-width="2"/></svg>', 'Artista: <b>' + esc(t.a) + '</b>') +
          '</ul>';
      }
      var yb = $('irMYear'); if (yb) { var yr = parseInt(t.y, 10), A = D.anni || {}; var ok = yr && A.u && (A.y || []).indexOf(yr) > -1; yb.hidden = !ok; if (ok) { yb.href = A.u + (A.u.indexOf('?') < 0 ? '?' : '&') + 'anno=' + yr; yb.querySelector('span').textContent = T('an_from_track', { anno: yr }); } } // 4.26.34
      var ly = $('irMLyr'); if (ly) ly.href = 'https://www.google.com/search?q=' + encodeURIComponent((t.a + ' ' + String(t.t || '').replace(/[\(\[].*?[\)\]]/g, '')).replace(/\s+/g, ' ').trim() + ' testo site:musixmatch.com OR site:genius.com'); // testo su siti con licenza (Musixmatch blocca i link diretti alla sua ricerca)
      // curiosità ed emozioni: già scritte nella pagina (pagine dei brani) oppure chieste al sito al primo clic
      if (!t._x && t.p) { var src = $('irCur-' + t.p); if (src) { ['c', 'e', 'o'].forEach(function (k) { var q = src.querySelector('[data-k="' + k + '"]'); if (q) t[k] = q.textContent; }); t._x = 1; } }
      var box = modal.querySelector('.ir-win-body'); if (box) box.scrollTop = 0;
      var msh = $('irMShort'); if (msh) { msh.hidden = !t.s; if (t.s) { var mb2 = msh.querySelector('.ir-m-short'); mb2.setAttribute('data-short', t.s); mb2.setAttribute('data-song', t.id || ''); var mim = msh.querySelector('img'); mim.classList.remove('is-hq'); mim.setAttribute('data-tb', '1'); mim.onload = function () { if (mim.naturalWidth < 200) mim.onerror(); }; mim.onerror = function () { mim.onerror = mim.onload = null; mim.classList.add('is-hq'); mim.src = 'https://i.ytimg.com/vi/' + encodeURIComponent(t.s) + '/hqdefault.jpg'; }; mim.src = 'https://i.ytimg.com/vi/' + encodeURIComponent(t.s) + '/oardefault.jpg'; } } // 4.26.150
      var extras = function () { [['irMEmo', t.e], ['irMOggi', t.o]].forEach(function (x) { var el = $(x[0]); if (!el) return; el.hidden = !x[1]; var bx = el.querySelector('.ir-m-box-t') || el.querySelector('p'); bx.innerHTML = x[1] ? curHTML(x[1]) : ''; }); };
      extras();
      if (t.c || t._x) { $('irMText').innerHTML = t.c ? curHTML(t.c) : esc(T('c_none')); subs($('irMText')); return; }
      $('irMText').textContent = T('c_loading');
      if (!t.p || !D.ajax) { $('irMText').textContent = T('c_none'); return; }
      var b = new FormData(); b.append('action', 'ir_cur'); b.append('id', t.p);
      fetch(D.ajax, { method: 'POST', body: b, credentials: 'same-origin' }).then(function (r) { return r.json(); }).then(function (r) {
        t.c = r.c || ''; t.e = r.e || t.e || ''; t.o = r.o || t.o || ''; t._x = 1;
        if (cur === t) { $('irMText').innerHTML = t.c ? curHTML(t.c) : esc(T('c_none')); subs($('irMText')); extras(); }
      }).catch(function () { $('irMText').textContent = T('c_none'); });
    }
    function open(t, l) {
      if (!t || !modal || t.nc) return; // 4.26.133: House e Live Party senza "Lo sapevi che…"
      list = (l || [t]).filter(function (x) { return (x.c || x.p) && !x.nc; }); cur = t; fill(t);
      setTimeout(fitCards, 60);
      if (modal.hidden) { lastFocus = document.activeElement; modal.hidden = false; document.documentElement.style.overflow = 'hidden'; setTimeout(function () { try { $('irMPlay').focus({ preventScroll: true }); } catch (e) {} var bx = modal.querySelector('.ir-win-body'); if (bx) bx.scrollTop = 0; }, 50); }
    }
    function close() { modal.hidden = true; document.documentElement.style.overflow = ''; if (lastFocus && document.body.contains(lastFocus)) lastFocus.focus(); }
    function step(d) { var k = list.indexOf(cur); if (k < 0) k = 0; cur = list[(k + d + list.length) % list.length]; fill(cur); }
    if (modal) {
      modal.addEventListener('click', function (e) { if (e.target.closest('[data-close]')) { IRS.play('close'); close(); } });
      $('irMPrev').addEventListener('click', function () { step(-1); });
      $('irMNext').addEventListener('click', function () { step(1); });
      $('irMPlay').addEventListener('click', function () { close(); P.setQueue(list, false); P.play(cur); });
      var shb = $('irMShare'); if (shb) shb.addEventListener('click', function () { share(cur); });
      var ybt = $('irMYear'); if (ybt) ybt.addEventListener('click', function (e) { if (ybt.hidden) return; e.preventDefault(); var u = ybt.href; close(); if ($('irRoot')) go(u, true); else location.href = u; }); // 4.26.34: la musica non si ferma
      document.addEventListener('keydown', function (e) {
        if (modal.hidden) return;
        if (e.key === 'Escape') { IRS.play('close'); close(); }
        else if (e.key === 'ArrowRight') { IRS.play('click'); step(1); }
        else if (e.key === 'ArrowLeft') { IRS.play('click'); step(-1); }
      });
    }
    return { open: open };
  })();

  /* ================= 4.26.143: commenti di YouTube (solo lettura, aggiornati dal sito ogni 3 ore) ================= */
  /* 4.26.150: 🎬 lo Short del brano (si guarda nel sito) */
  function shortBtn(t) { if (!t || !t.s) return ''; return '<button class="ir-mini ir-mini-sh ir-mini-short" type="button" data-short="' + esc(t.s) + '" data-song="' + esc(t.id) + '" data-snd="open" aria-label="Guarda lo Short" title="Guarda lo Short">' + ICON.short + '</button>'; }
  function cmtBtn(t) { if (!D.cmt || !t || !t.id) return ''; var n = CmtN ? CmtN.get(t.id) : 0; return '<button class="ir-mini ir-mini-sh ir-mini-cmt' + (CmtN && CmtN.own(t.id) ? ' is-own' : '') + (n ? ' has-n' : '') + '" type="button" data-cmt="' + esc(t.id) + '" data-snd="open" aria-label="Commenti da YouTube" title="Commenti da YouTube">' + ICON.chat + '<span>' + (n ? CmtN.fmt(n) : '') + '</span></button>'; }
  /* 4.26.145: numero dei commenti accanto a 💬 (il sito lo tiene in memoria 6 ore) */
  var CmtN = (function () {
    var N = {}, asked = {}, t = 0;
    function fmt(n) { return n >= 1e6 ? (Math.round(n / 1e5) / 10).toString().replace('.', ',') + ' Mln' : n >= 1e4 ? Math.round(n / 1e3) + 'k' : n >= 1000 ? (Math.round(n / 100) / 10).toString().replace('.', ',') + 'k' : String(n); }
    function paint() {
      each('[data-cmt]', function (b) { var n = N[b.getAttribute('data-cmt')]; if (n === undefined) return; b.classList.add('is-own'); if (!n) return; var sp = b.querySelector('span'); if (!sp) { sp = document.createElement('span'); b.appendChild(sp); } sp.textContent = fmt(n); b.classList.add('has-n'); b.setAttribute('aria-label', n + ' commenti da YouTube'); });
    }
    function scan() {
      if (!D.cmt || !D.ajax) return;
      var ids = []; each('[data-cmt]', function (b) { var v = b.getAttribute('data-cmt'); if (v && !asked[v]) { asked[v] = 1; ids.push(v); } });
      paint(); if (!ids.length) return;
      for (var i = 0; i < ids.length; i += 300) (function (part) {
        var fd = new FormData(); fd.append('action', 'ir_ytcn'); part.forEach(function (v) { fd.append('v[]', v); });
        fetch(D.ajax, { method: 'POST', body: fd, credentials: 'same-origin' }).then(function (r) { return r.json(); }).then(function (r) { var n = (r && r.n) || {}; for (var k in n) N[k] = n[k]; paint(); }).catch(function () {});
      })(ids.slice(i, i + 300));
    }
    function later() { clearTimeout(t); t = setTimeout(scan, 700); }
    if (window.MutationObserver) new MutationObserver(function (ms) { for (var i = 0; i < ms.length; i++) if (ms[i].addedNodes.length) { later(); return; } }).observe(document.documentElement, { childList: true, subtree: true });
    if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', later); else later();
    return { get: function (v) { return N[v] || 0; }, own: function (v) { return N[v] !== undefined; }, fmt: fmt };
  })();
  var Cmt = (function () {
    var box = $('irCmt'), cache = {}, cur = null, lastFocus = null;
    function when(d) {
      if (!d) return '';
      var t = Date.parse(d + 'T12:00:00Z'); if (!t) return '';
      var g = Math.floor((Date.now() - t) / 864e5);
      if (g < 1) return 'oggi'; if (g < 2) return 'ieri'; if (g < 30) return g + ' giorni fa';
      var m = Math.floor(g / 30.4); if (m < 12) return m === 1 ? '1 mese fa' : m + ' mesi fa';
      var y = Math.floor(g / 365.25); return y <= 1 ? '1 anno fa' : y + ' anni fa';
    }
    function num(n) { return n >= 1000 ? (Math.round(n / 100) / 10).toString().replace('.', ',') + 'k' : String(n); }
    function paint(t, r) {
      if (cur !== t) return;
      var ul = $('irCmtList'); if (!ul) return;
      var c = (r && r.c) || [];
      if (!c.length) {
        ul.innerHTML = '<li class="ir-cmt-empty">' + esc(r && r.off ? 'Su YouTube i commenti di questo video sono chiusi.' : (r && r.err ? 'In questo momento YouTube non risponde. Riprova più tardi.' : 'Ancora nessun commento: scrivi tu il primo su YouTube!')) + '</li>';
        return;
      }
      ul.innerHTML = c.map(function (x) {
        var a = String(x.a || '').trim() || 'Utente YouTube';
        var ini = a.replace(/^[^A-Za-z0-9À-ÿ]+/, '').charAt(0).toUpperCase() || '?';
        var meta = [when(x.d), x.l ? '♥ ' + num(x.l) : '', x.r ? (x.r === 1 ? '1 risposta' : x.r + ' risposte') : ''].filter(Boolean).join(' · ');
        return '<li class="ir-cmt-it"><span class="ir-cmt-av" aria-hidden="true">' + esc(ini) + '</span><div class="ir-cmt-b"><div class="ir-cmt-a">' + esc(a) + '</div><p class="ir-cmt-t">' + esc(x.t).replace(/\n/g, '<br>') + '</p>' + (meta ? '<div class="ir-cmt-m">' + esc(meta) + '</div>' : '') + '</div></li>';
      }).join('');
    }
    function open(t) {
      if (!box || !t || !t.id) return;
      cur = t;
      $('irCmtArtist').textContent = t.a || '';
      $('irCmtTitle').textContent = t.f || t.t || '';
      var yt = $('irCmtYT'); if (yt) yt.href = 'https://www.youtube.com/watch?v=' + encodeURIComponent(t.id) + '#comments';
      var bd = box.querySelector('.ir-win-body'); if (bd) bd.scrollTop = 0;
      var nn = CmtN.get(t.id), nt = box.querySelector('.ir-cmt-note'); if (nt) nt.textContent = (nn ? (nn === 1 ? '1 commento' : CmtN.fmt(nn) + ' commenti') + ' su YouTube. Qui vedi i più apprezzati' : 'I commenti scritti su YouTube sotto questo video') + '. Si aggiornano da soli ogni qualche ora.';
      if (cache[t.id]) paint(t, cache[t.id]);
      else {
        $('irCmtList').innerHTML = '<li class="ir-cmt-empty">Carico i commenti…</li>';
        var b = new FormData(); b.append('action', 'ir_ytc'); b.append('v', t.id);
        fetch(D.ajax, { method: 'POST', body: b, credentials: 'same-origin' }).then(function (r) { return r.json(); }).then(function (r) {
          if (!r.err) cache[t.id] = r; paint(t, r);
        }).catch(function () { paint(t, { err: 1 }); });
      }
      if (box.hidden) { lastFocus = document.activeElement; box.hidden = false; document.documentElement.style.overflow = 'hidden'; setTimeout(function () { try { box.querySelector('.ir-win-x').focus({ preventScroll: true }); } catch (e) {} }, 50); }
    }
    function close() { if (!box || box.hidden) return; box.hidden = true; document.documentElement.style.overflow = ''; if (lastFocus && document.body.contains(lastFocus)) lastFocus.focus(); }
    if (box) {
      box.addEventListener('click', function (e) { if (e.target.closest('[data-close]')) { IRS.play('close'); close(); } });
      document.addEventListener('keydown', function (e) { if (!box.hidden && e.key === 'Escape') { IRS.play('close'); close(); } });
    }
    return { open: open, close: close };
  })();

  /* ================= 4.26.150/152: Shorts del canale guardati dentro il sito =================
     Finestra verticale: gli Shorts si scorrono uno dopo l'altro (come su YouTube), il player di YouTube si crea solo
     per quello in vista e si elimina quando passi al successivo. Pulsante "schermo intero" dove il telefono lo permette. */
  var Shorts = (function () {
    var box = $('irShort'), feed = $('irShortFeed'), list = [], act = -1, io = null, lastFocus = null, fsb = $('irShortFs');
    var win = box && box.querySelector('.ir-win');
    function anyOpen() { return [].some.call(document.querySelectorAll('.ir-modal'), function (m) { return m !== box && !m.hidden; }); }
    function songOf(x) {
      if (!x.id) return null;
      return tracks.filter(function (y) { return y && y.id === x.id; })[0] || { id: x.id, a: x.a || '', t: x.t || '', v: '', y: '', c: '', g: x.g || '', p: 0, n: 0, k: 0, o: '', e: '' };
    }
    function cover(x) { return '<button type="button" class="ir-short-cover" aria-label="Guarda lo Short"><img alt="" data-tb="1" src="https://i.ytimg.com/vi/' + esc(x.s) + '/oardefault.jpg"><span class="ir-short-play">' + ICON.play + '</span></button>'; }
    function fixImgs(root) {
      each('img[data-tb]', function (im) {
        var hq = function () { im.onerror = im.onload = null; im.classList.add('is-hq'); im.src = im.src.replace('/oardefault.jpg', '/hqdefault.jpg'); };
        im.onerror = hq; im.onload = function () { if (im.naturalWidth < 200) hq(); };
        if (im.complete && im.naturalWidth && im.naturalWidth < 200) hq();
      }, root);
    }
    function build(start) {
      var yt = feed.getAttribute('data-yt') || '';
      feed.innerHTML = list.map(function (x, i) {
        return '<section class="ir-short-slide" data-i="' + i + '"><div class="ir-short-frame">' + cover(x) + '</div>' +
          '<div class="ir-short-head"><div class="ir-artist">' + esc(x.a || '') + '</div><h3 class="ir-ttl">' + esc(x.t || '') + '</h3></div>' +
          '<div class="ir-m-share">' + (x.id ? '<button class="ir-share-btn" type="button" data-short-song="' + i + '" data-snd="play">' + ICON.play + 'Ascolta la canzone</button>' : '') +
          '<a class="ir-share-btn ir-short-sub" href="https://www.youtube.com/shorts/' + esc(x.s) + '" target="_blank" rel="noopener" data-snd="click" title="Apri questo Short sul canale YouTube">' + yt + 'Apri su YouTube</a></div>' +
          (list.length > 1 && i === start && i < list.length - 1 ? '<p class="ir-short-hint">↑ Scorri in su per il prossimo Short</p>' : '') + '</section>';
      }).join('');
      fixImgs(feed);
    }
    function activate(i) {
      if (i === act || !list[i]) return;
      if (act > -1) { var old = feed.querySelector('.ir-short-slide[data-i="' + act + '"] .ir-short-frame'); if (old) { old.innerHTML = cover(list[act]); fixImgs(old); } }
      act = i;
      var fr = feed.querySelector('.ir-short-slide[data-i="' + i + '"] .ir-short-frame'); if (!fr) return;
      fr.innerHTML = '<iframe src="https://www.youtube-nocookie.com/embed/' + list[i].s + '?autoplay=1&playsinline=1&rel=0&modestbranding=1&fs=1" title="Short di YouTube" allow="autoplay; encrypted-media; picture-in-picture; fullscreen" allowfullscreen referrerpolicy="strict-origin-when-cross-origin"></iframe>';
    }
    function go(i) { var sl = feed.querySelector('.ir-short-slide[data-i="' + i + '"]'); if (sl) feed.scrollTo({ top: sl.offsetTop, behavior: 'smooth' }); }
    function open(sid, vid, a, ti) {
      if (!box || !feed || !/^[A-Za-z0-9_-]{11}$/.test(sid || '')) return;
      if (!Consent.ok()) { Consent.ask(function () { open(sid, vid, a, ti); }); return; }
      list = (D.shorts || []).slice();
      var start = -1; list.forEach(function (x, k) { if (x.s === sid) start = k; });
      if (start < 0) { list.unshift({ s: sid, id: vid || '', a: a || '', t: ti || '' }); start = 0; }
      act = -1; build(start);
      try { P.pause(); } catch (e) {} // la musica del sito va in pausa (il lettore resta lì com'è)
      if (box.hidden) { lastFocus = document.activeElement; box.hidden = false; document.documentElement.style.overflow = 'hidden'; }
      var sl = feed.querySelector('.ir-short-slide[data-i="' + start + '"]'); feed.scrollTop = sl ? sl.offsetTop : 0;
      activate(start);
      if (io) io.disconnect();
      if (window.IntersectionObserver) {
        io = new IntersectionObserver(function (en) { en.forEach(function (e) { if (e.isIntersecting && e.intersectionRatio >= .6) activate(+e.target.getAttribute('data-i')); }); }, { root: feed, threshold: [.6] });
        each('.ir-short-slide', function (s) { io.observe(s); }, feed);
      }
      setTimeout(function () { try { box.querySelector('[data-close].ir-win-x').focus({ preventScroll: true }); } catch (e) {} }, 50);
    }
    function isFs() { return !!(document.fullscreenElement || document.webkitFullscreenElement); }
    function exitFs() { try { if (document.exitFullscreen) document.exitFullscreen(); else if (document.webkitExitFullscreen) document.webkitExitFullscreen(); } catch (e) {} }
    function close() {
      if (!box || box.hidden) return;
      if (isFs()) exitFs();
      if (io) { io.disconnect(); io = null; }
      box.hidden = true; feed.innerHTML = ''; act = -1; // via il player: lo Short si ferma
      if (!anyOpen()) document.documentElement.style.overflow = '';
      if (lastFocus && document.body.contains(lastFocus)) lastFocus.focus();
    }
    if (box && feed) {
      box.addEventListener('click', function (e) {
        if (e.target.closest('[data-close]')) { IRS.play('close'); close(); return; }
        var cv = e.target.closest('.ir-short-cover'); if (cv) { var k = +cv.closest('.ir-short-slide').getAttribute('data-i'); if (k === act) act = -1; activate(k); return; }
        var sb = e.target.closest('[data-short-song]');
        if (sb) { var t = songOf(list[+sb.getAttribute('data-short-song')]); if (!t) return; close(); var im = $('irModal'); if (im && !im.hidden) { var x = im.querySelector('[data-close]'); if (x) x.click(); } P.setQueue([t], false); P.play(t); }
      });
      document.addEventListener('keydown', function (e) {
        if (box.hidden) return;
        if (e.key === 'Escape' && !isFs()) { IRS.play('close'); close(); }
        else if (e.key === 'ArrowDown' || e.key === 'PageDown') { e.preventDefault(); go(Math.max(act, 0) + 1); }
        else if (e.key === 'ArrowUp' || e.key === 'PageUp') { e.preventDefault(); go(Math.max(act, 0) - 1); }
      });
      // schermo intero (Android e computer; l'iPhone non lo permette per le pagine, lì il pulsante non compare)
      if (fsb && win && (win.requestFullscreen || win.webkitRequestFullscreen)) {
        fsb.hidden = false;
        fsb.addEventListener('click', function () {
          if (isFs()) { exitFs(); return; }
          try { var r = win.requestFullscreen ? win.requestFullscreen() : win.webkitRequestFullscreen(); if (r && r.catch) r.catch(function () {}); } catch (e) {}
        });
        var fsch = function () { var on = isFs(); box.classList.toggle('is-fs', on); fsb.setAttribute('aria-label', on ? 'Esci dallo schermo intero' : 'Schermo intero'); fsb.title = fsb.getAttribute('aria-label'); var sl = feed.querySelector('.ir-short-slide[data-i="' + act + '"]'); if (sl) setTimeout(function () { feed.scrollTop = sl.offsetTop; }, 60); };
        document.addEventListener('fullscreenchange', fsch); document.addEventListener('webkitfullscreenchange', fsch);
      }
    }
    document.addEventListener('click', function (e) {
      var b = e.target.closest && e.target.closest('[data-short]'); if (!b || !box) return;
      e.preventDefault(); e.stopPropagation();
      var c = b.closest('.ir-card');
      open(b.getAttribute('data-short'), b.getAttribute('data-song'), b.getAttribute('data-a') || (c ? (c.querySelector('.ir-artist') || {}).textContent : ''), b.getAttribute('data-t') || (c ? (c.querySelector('.ir-ttl') || {}).textContent : ''));
    }, true);
    return { open: open, close: close };
  })();

  /* 4.26.226 (Andrea): scritte sotto gli Shorts in Home tutte uguali. Per ogni riga (etichetta, titolo, riga sotto) si sceglie
     UNA misura per tutta la fila: la più grande con cui tutte le scritte stanno su una riga (fino a un minimo, poi i puntini). */
  var ShortFit = (function () {
    var ROWS = [['.ir-short-g', 9], ['.ir-short-txt b', 11], ['.ir-short-a', 10]], t = 0;
    function fitRow(row) {
      if (!row.clientWidth) return;
      ROWS.forEach(function (r) {
        var els = [].slice.call(row.querySelectorAll(r[0])); if (!els.length) return;
        els.forEach(function (el) { el.style.removeProperty('font-size'); });
        var fs = parseFloat(getComputedStyle(els[0]).fontSize) || 14, k = 1;
        els.forEach(function (el) { if (el.clientWidth && el.scrollWidth > el.clientWidth + 1) k = Math.min(k, (el.clientWidth - 2) / el.scrollWidth); });
        if (k < 1) { var n = Math.max(r[1], Math.floor(fs * k * 2) / 2); els.forEach(function (el) { el.style.setProperty('font-size', n + 'px', 'important'); }); }
      });
    }
    function all() { each('.ir-shorts-row', fitRow); }
    function later() { clearTimeout(t); t = setTimeout(all, 150); }
    window.addEventListener('resize', later); window.addEventListener('load', later);
    if (document.fonts && document.fonts.ready) document.fonts.ready.then(later);
    if (window.MutationObserver) new MutationObserver(function (ms) { for (var i = 0; i < ms.length; i++) if (ms[i].addedNodes.length) { later(); return; } }).observe(document.documentElement, { childList: true, subtree: true });
    if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', later); else later();
    return { all: all };
  })();

  /* ================= jingle della radio ================= */
  var Jingle = (function () {
    var ctx = null, audioEl = null, voices = [], unlocking = false;
    function R() { return D.radio || {}; }
    function ac() { if (!ctx) { var C = window.AudioContext || window.webkitAudioContext; if (!C) return null; ctx = new C(); } if (ctx.state === 'suspended') ctx.resume(); return ctx; }
    function note(c, f, t, dur, type, vol) {
      var o = c.createOscillator(), g = c.createGain();
      o.type = type; o.frequency.setValueAtTime(f, t);
      g.gain.setValueAtTime(0.0001, t); g.gain.exponentialRampToValueAtTime(vol, t + 0.02); g.gain.exponentialRampToValueAtTime(0.0001, t + dur);
      o.connect(g); g.connect(c.destination); o.start(t); o.stop(t + dur + 0.05);
    }
    /* sigla stile anni '80: arpeggio luminoso + accordo finale */
    function chime() {
      var c = ac(); if (!c) return 0;
      var t = c.currentTime + 0.03;
      [523.25, 659.25, 783.99, 1046.5].forEach(function (f, i) { note(c, f, t + i * 0.13, 0.5, 'square', 0.05); note(c, f * 2, t + i * 0.13, 0.35, 'sine', 0.03); });
      [523.25, 659.25, 783.99, 1318.5].forEach(function (f) { note(c, f, t + 0.6, 1.3, 'triangle', 0.07); });
      return 1900;
    }
    function loadVoices() { try { voices = window.speechSynthesis ? speechSynthesis.getVoices() : []; } catch (e) {} }
    if (window.speechSynthesis) { loadVoices(); speechSynthesis.onvoiceschanged = loadVoices; }
    function voice() {
      var it = voices.filter(function (v) { return /^it/i.test(v.lang); });
      return it.filter(function (v) { return /google|alice|luca|elsa|federica|paola|diego|natural|online/i.test(v.name); })[0] || it[0] || null;
    }
    /* da chiamare dentro il clic: sblocca audio e voce su telefono */
    function unlock() {
      ac();
      var f = R().file;
      if (f) {
        if (!audioEl || audioEl.getAttribute('data-src') !== f) { audioEl = new Audio(f); audioEl.setAttribute('data-src', f); audioEl.preload = 'auto'; }
        unlocking = true;
        try { var p = audioEl.play(); if (p && p.then) p.then(function () { if (unlocking) { audioEl.pause(); audioEl.currentTime = 0; } unlocking = false; }).catch(function () {}); } catch (e) {}
      } else if (window.speechSynthesis) {
        try { var u = new SpeechSynthesisUtterance(' '); u.volume = 0; speechSynthesis.speak(u); } catch (e) {}
      }
    }
    function say(text, done) {
      if (window.speechSynthesis && text) {
        try {
          var u = new SpeechSynthesisUtterance(text.replace(/[’']\s?(\d\d)\b/g, ' $1')), v = voice();
          u.lang = 'it-IT'; if (v) u.voice = v; u.rate = 0.98; u.pitch = 1.02; u.volume = 1;
          u.onend = done; u.onerror = done;
          speechSynthesis.cancel(); speechSynthesis.speak(u);
          setTimeout(done, 9000);
          return;
        } catch (e) {}
      }
      done();
    }
    /* suona il jingle; done() quando finisce */
    function play(text, done) {
      var finished = false, fin = function () { if (finished) return; finished = true; if (done) done(); };
      toast('📻 ' + text);
      var f = R().file;
      if (f && (!audioEl || audioEl.getAttribute('data-src') !== f)) { audioEl = new Audio(f); audioEl.setAttribute('data-src', f); audioEl.preload = 'auto'; } // 4.26.67
      if (f && audioEl) {
        unlocking = false; // 4.26.67: lo "sblocco" non deve più fermare il jingle appena partito
        audioEl.currentTime = 0; audioEl.volume = 1;
        audioEl.onended = fin; audioEl.onerror = function () { say(text, fin); };
        var p = audioEl.play(); if (p && p.catch) p.catch(function () { say(text, fin); });
        setTimeout(fin, 15000);
        return;
      }
      var d = chime();
      setTimeout(function () { say(text, fin); }, d * 0.75);
    }
    return { play: play, unlock: unlock };
  })();

  /* ================= player (resta acceso cambiando pagina) ================= */
  var P = (function () {
    var player = null, ready = false, pending = null, cur = null, queue = [], shuffle = false, playing = false, timer = null;
    var radio = null, duck = false, rampT = null;
    var pl = $('irPlayer'), prog = $('irProg'), tg = $('irToggle'), sh = $('irShuffle');
    function loadAPI() {
      if (window.YT && window.YT.Player) { create(); return; }
      if (loadAPI.started) return; loadAPI.started = true;
      var prev = window.onYouTubeIframeAPIReady;
      window.onYouTubeIframeAPIReady = function () { if (typeof prev === 'function') prev(); create(); };
      var s = document.createElement('script'); s.src = 'https://www.youtube.com/iframe_api'; document.head.appendChild(s);
    }
    function create() {
      if (player || !pending) return;
      player = new YT.Player('irYT', {
        host: 'https://www.youtube-nocookie.com',
        width: '100%', height: '100%', videoId: pending,
        playerVars: { autoplay: 1, rel: 0, modestbranding: 1, playsinline: 1, fs: 1 }, // 4.26.109: fs = tasto schermo intero di YouTube
        events: {
          onReady: function (e) { try { var fr = e.target.getIframe(); fr.setAttribute('allowfullscreen', ''); if ((fr.getAttribute('allow') || '').indexOf('fullscreen') < 0) fr.setAttribute('allow', (fr.getAttribute('allow') ? fr.getAttribute('allow') + '; ' : '') + 'fullscreen'); } catch (x) {} ready = true; if (cur && cur.id !== pending) e.target.loadVideoById(cur.id); else e.target.playVideo(); },
          onStateChange: function (e) { if (e.data === 1) { if (duck) try { player.setVolume(15); } catch (x) {} setPlaying(true); tick(); } else if (e.data === 2) setPlaying(false); else if (e.data === 0) { setPlaying(false); next(true); } },
          onError: function () { toast(T('p_err', { titolo: cur ? cur.t : 'Video' })); setTimeout(function () { next(true); }, 1600); }
        }
      });
    }
    function setPlaying(on) {
      playing = on;
      tg.innerHTML = on ? ICON.pause : ICON.play; tg.setAttribute('aria-label', on ? 'Pausa' : 'Riproduci');
      window.IR_LEVEL = on ? 0.85 : 0.55; mark();
    }
    function tick() { clearInterval(timer); timer = setInterval(function () { if (!player || !player.getDuration || prog.classList.contains('is-drag')) return; var d = player.getDuration() || 0, c = player.getCurrentTime() || 0; var f = d ? c / d : 0; prog.firstElementChild.style.width = (f * 100) + '%'; prog.style.setProperty('--ir-prog-f', f); }, 400); }
    /* evidenzia il brano in ascolto e aggiorna il comando in alto (anche dopo un cambio pagina) */
    function mark() {
      each('.is-playing', function (c) { c.classList.remove('is-playing', 'is-paused'); });
      document.documentElement.classList.toggle('ir-on-air', !!cur && playing);
      document.documentElement.classList.toggle('ir-radio-live', !!cur && playing && !!radio); // 4.26.89: l'insegna ON AIR si accende solo con la radio // grafica Cameretta: le bobine girano, la spia si accende
      var np = $('irNp'), tk = $('irTick'); // 4.26.40: striscia "in onda" sotto la barra in alto
      if (tk) { tk.hidden = !cur; tk.classList.toggle('is-paused', !playing); if (cur) { var tt = tk.querySelector('.ir-tick-t'), lbl = (cur.a ? cur.a + ' – ' : '') + cur.t; if (tt.textContent !== lbl) tt.textContent = lbl; } }
      if (!cur) { if (np) np.hidden = true; return; }
      each('[data-vid="' + cur.id + '"]', function (c) { c.classList.add('is-playing'); c.classList.toggle('is-paused', !playing); });
      if (np) {
        np.hidden = false; np.classList.toggle('is-paused', !playing);
        np.querySelector('.ir-np-title').textContent = cur.t;
        np.querySelector('[data-np="toggle"]').innerHTML = (playing ? ICON.pause : ICON.play);
      }
    }
    function play(t, auto) {
      if (!t || !t.id || !pl) return;
      if (!Consent.ok()) { Consent.ask(function () { play(t, auto); }); return; }
      try { localStorage.setItem('ir-last', t.id); } catch (e) {}
      if (cur && t.id === cur.id && ready) { toggle(); return; }
      cur = t;
      try { Likes.paint(t.id); } catch (e) {}
      if (window.matchMedia('(max-width:640px)').matches) { if (!pl.classList.contains('is-mini')) setMini(true); } // 4.25.3: sul telefono il player parte già compatto
      else if (!auto && pl.classList.contains('is-mini')) setMini(false); // stesso player per ogni brano scelto
      var pin = $('irPInfo'); if (pin) pin.style.display = t.nc ? 'none' : ''; // 4.26.133: niente stella "Lo sapevi che…" per House e Live Party
      $('irNowNum').textContent = t.n ? T('track') + ' ' + pad(t.n) : gen(t).label;
      $('irNowTitle').textContent = full(t); var na = $('irNowArtist'); na.textContent = t.a; if (t.y) { var ny = document.createElement('span'); ny.className = 'ir-pyear'; ny.textContent = ' · ' + t.y; na.appendChild(ny); }
      fitName(na);
      prog.firstElementChild.style.width = '0'; prog.style.setProperty('--ir-prog-f', 0);
      pl.hidden = false; document.documentElement.classList.add('ir-pl-on'); padBody(); mark(); // 4.26.55: sul computer il sito si stringe per non finire sotto il lettore
      if (auto) { var el = document.querySelector('#irRoot [data-vid="' + t.id + '"]'); if (el) { var b = el.getBoundingClientRect(); if (b.top < 90 || b.bottom > window.innerHeight - 40) el.scrollIntoView({ behavior: 'smooth', block: 'center' }); } }
      if (ready) player.loadVideoById(t.id); else { pending = t.id; loadAPI(); }
    }
    function pos() { for (var k = 0; k < queue.length; k++) if (cur && queue[k].id === cur.id) return k; return -1; }
    /* abbassa la musica mentre parla il jingle, poi la rialza piano */
    function setDuck(on) {
      duck = on; clearInterval(rampT);
      if (!player || !ready) return;
      if (on) { try { player.setVolume(15); } catch (e) {} return; }
      var v = 15;
      rampT = setInterval(function () { v = Math.min(100, v + 8); try { player.setVolume(v); } catch (e) {} if (v >= 100) clearInterval(rampT); }, 110);
    }
    function setRadio(r) { radio = r; if (radio) radio.count = 0; }
    // 4.26.67: On Air — se dopo qualche secondo il video non è partito, lo faccio partire (e rimetto il volume)
    function kick() {
      if (!cur) return;
      if (!player || !ready) { if (!pending) pending = cur.id; loadAPI(); return; }
      try { var st = player.getPlayerState(); if (st !== 1 && st !== 3) { if (st === -1 || st === 5) player.loadVideoById(cur.id); else player.playVideo(); } if (!duck) player.setVolume(100); } catch (e) {}
    }
    function next(auto) {
      if (!queue.length) return;
      if (auto && radio && radio.every > 0) {
        radio.count++;
        if (radio.count % radio.every === 0) { setDuck(true); Jingle.play(radio.mid, function () { setDuck(false); }); }
      }
      if (shuffle) { var n, k = 0; do { n = queue[Math.floor(Math.random() * queue.length)]; k++; } while (cur && n.id === cur.id && queue.length > 1 && k < 20); play(n, true); return; }
      var p = pos();
      if (p + 1 < queue.length) play(queue[p + 1], true); else if (auto) { toast(T('p_end')); setPlaying(false); }
    }
    function prev() {
      if (player && ready && player.getCurrentTime && player.getCurrentTime() > 5) { player.seekTo(0, true); return; }
      var p = pos(); if (p > 0) play(queue[p - 1], true); else if (player && ready) player.seekTo(0, true);
    }
    function pause() { if (player && ready && player.getPlayerState && player.getPlayerState() === 1) player.pauseVideo(); } // 4.26.150: per gli Shorts
    function toggle() { if (!player || !ready) return; if (player.getPlayerState() === 1) player.pauseVideo(); else player.playVideo(); }
    function stop() {
      radio = null; duck = false; clearInterval(rampT); try { if (window.speechSynthesis) speechSynthesis.cancel(); } catch (e) {}
      clearInterval(timer); window.IR_LEVEL = 0.55;
      // la X chiude tutto: la finestra di YouTube viene eliminata del tutto (si ricrea al prossimo brano)
      if (player) { try { player.stopVideo(); } catch (e) {} try { player.destroy(); } catch (e) {} }
      player = null; ready = false; pending = null;
      var box = pl.querySelector('.ir-video');
      if (box) { var old = $('irYT'); if (old) old.remove(); each('.ir-video iframe', function (f) { f.remove(); }); var d = document.createElement('div'); d.id = 'irYT'; box.insertBefore(d, box.firstChild); }
      cur = null; playing = false; setPlaying(false); pl.classList.remove('is-mini'); pl.hidden = true; document.documentElement.classList.remove('ir-pl-on'); document.documentElement.style.removeProperty('--ir-pl-b'); var r = $('irRoot'); if (r) r.style.paddingBottom = ''; mark();
    }
    function padBody() { requestAnimationFrame(function () { var r = $('irRoot'); if (r) r.style.paddingBottom = (!pl.hidden && window.matchMedia('(max-width:640px)').matches) ? pl.offsetHeight + 'px' : '';
      // 4.26.129: sul telefono la freccia "torna su" sale sopra il lettore (non lo copre più)
      plB(); setTimeout(plB, 450); }); }
    function plB() { var de = document.documentElement; if (!pl.hidden) de.style.setProperty('--ir-pl-b', Math.max(0, Math.round(window.innerHeight - pl.getBoundingClientRect().top)) + 'px'); else de.style.removeProperty('--ir-pl-b'); }
    window.addEventListener('resize', function () { if (!pl.hidden) plB(); }, { passive: true });
    function setMini(on) {
      pl.classList.toggle('is-mini', on); setTimeout(function () { fitName($('irNowArtist')); }, 60);
      var b = $('irMini'); if (b) { b.setAttribute('aria-pressed', on); b.setAttribute('aria-label', on ? 'Ingrandisci il video' : 'Riduci il player'); }
      padBody();
    }
    function compactOnMobile() { if (cur && window.matchMedia('(max-width:640px)').matches) setMini(true); }
    function setQueue(list, shuf) { radio = null; if (duck) setDuck(false); queue = (list || []).filter(function (t) { return t && t.id; }); if (shuf !== undefined) { shuffle = !!shuf; if (sh) sh.setAttribute('aria-pressed', shuffle); } }
    if (pl) {
      window.addEventListener('resize', padBody);
      tg.addEventListener('click', toggle);
      $('irNext').addEventListener('click', function () { next(false); });
      $('irPrev').addEventListener('click', prev);
      $('irClose').addEventListener('click', stop);
      $('irMini').addEventListener('click', function () { setMini(!pl.classList.contains('is-mini')); });
      var psh = $('irPShare'); if (psh) psh.addEventListener('click', function () { share(cur); });
      var pc = $('irPClose'); if (pc) pc.addEventListener('click', function () { setMini(true); });
      var px = $('irPExpand'); if (px) px.addEventListener('click', function () { setMini(false); });
      $('irNowTitle').addEventListener('click', function () { if (pl.classList.contains('is-mini')) setMini(false); });
      $('irPInfo').addEventListener('click', function () { if (cur) Info.open(cur, queue); });
      sh.addEventListener('click', function () { shuffle = !shuffle; sh.setAttribute('aria-pressed', shuffle); toast(shuffle ? T('p_shuf_on') : T('p_shuf_off')); });
      // 4.26.132: barra del brano trascinabile col dito (e col mouse): si tocca o si trascina, il brano salta lì (seekTo di YouTube)
      (function () {
        var drag = false, pid = null, tip = document.createElement('b'); tip.className = 'ir-prog-tip'; tip.setAttribute('aria-hidden', 'true'); prog.appendChild(tip);
        prog.setAttribute('role', 'slider'); prog.setAttribute('aria-label', 'Posizione nel brano'); prog.setAttribute('tabindex', '0'); prog.setAttribute('aria-valuemin', '0'); prog.setAttribute('aria-valuemax', '100');
        var mmss = function (s) { s = Math.max(0, Math.floor(s || 0)); var h = Math.floor(s / 3600), m = Math.floor(s % 3600 / 60), x = s % 60; return (h ? h + ':' + (m < 10 ? '0' : '') : '') + m + ':' + (x < 10 ? '0' : '') + x; };
        var dur = function () { try { return (player && ready && player.getDuration && player.getDuration()) || 0; } catch (e) { return 0; } };
        var frac = function (x) { var r = prog.getBoundingClientRect(); return r.width ? Math.max(0, Math.min(1, (x - r.left) / r.width)) : 0; };
        var show = function (f) { prog.firstElementChild.style.width = (f * 100) + '%'; prog.style.setProperty('--ir-prog-f', f); var d = dur(); tip.textContent = d ? mmss(f * d) + ' / ' + mmss(d) : ''; prog.setAttribute('aria-valuenow', Math.round(f * 100)); };
        var go = function (f) { var d = dur(); if (!d) return; try { player.seekTo(f * d, true); } catch (e) {} };
        prog.addEventListener('pointerdown', function (e) {
          if (!dur() || (e.pointerType === 'mouse' && e.button !== 0)) return;
          drag = true; pid = e.pointerId; prog.classList.add('is-drag'); clearInterval(timer);
          try { prog.setPointerCapture(pid); } catch (x) {}
          show(frac(e.clientX)); e.preventDefault();
        });
        prog.addEventListener('pointermove', function (e) { if (drag && e.pointerId === pid) { show(frac(e.clientX)); e.preventDefault(); } });
        var end = function (e, ok) {
          if (!drag || e.pointerId !== pid) return;
          drag = false; prog.classList.remove('is-drag'); try { prog.releasePointerCapture(pid); } catch (x) {}
          if (ok) go(frac(e.clientX));
          if (playing) tick();
        };
        prog.addEventListener('pointerup', function (e) { end(e, true); });
        prog.addEventListener('pointercancel', function (e) { end(e, false); });
        prog.addEventListener('keydown', function (e) { var d = dur(); if (!d) return; var c = player.getCurrentTime() || 0, k = e.key; if (k === 'ArrowRight' || k === 'ArrowLeft') { e.preventDefault(); go(Math.max(0, Math.min(1, (c + (k === 'ArrowRight' ? 10 : -10)) / d))); } });
      })();
    }
    return { current: function () { return cur; }, play: play, setQueue: setQueue, setRadio: setRadio, setDuck: setDuck, kick: kick, stop: stop, toggle: toggle, pause: pause, mark: mark, compactOnMobile: compactOnMobile, active: function () { return !!cur; } };
  })();

  var tt;
  function toast(m) { var el = $('irToast'); if (!el) return; el.textContent = m; el.classList.add('is-on'); clearTimeout(tt); tt = setTimeout(function () { el.classList.remove('is-on'); }, 3200); }
  function rnd(arr) { return arr[Math.floor(Math.random() * arr.length)]; }

  /* ================= schede ================= */
  function ttl(t) { return t.u && D.cz ? '<a href="' + esc(D.cz + t.u + '/') + '">' + esc(t.t) + '</a>' : esc(t.t); } // il titolo porta alla pagina della canzone
  function card(t, opt) {
    opt = opt || {};
    var g = gen(t);
    var sw = t.g === 'cartoni';
    var dn = t.n ? ' data-n="#' + (t.n < 10 ? '0' : '') + t.n + '"' : ''; // 4.26.64: numero del brano a sinistra della miniatura (telefono)
    return '<article class="ir-card' + (t.f ? ' ir-card-full' : '') + '" data-vid="' + esc(t.id) + '" data-g="' + esc(t.g) + '"' + (opt.anchor ? ' id="brano-' + opt.anchor + '"' : '') + dn + '>' +
      '<button class="ir-media" type="button" data-play="' + t.i + '" data-snd="play" aria-label="Riproduci ' + esc(full(t)) + ' di ' + esc(t.a) + '">' +
      '<img src="' + thumb(t) + '" alt="" loading="lazy" decoding="async" width="320" height="180">' +
      (t.n ? '<span class="ir-num">' + esc(T('track')).toUpperCase() + ' <b>' + (document.querySelector('.ir-cam') ? ('00' + t.n).slice(-3) : pad(t.n)) + '</b></span>' : '') +
      '<span class="ir-pbtn">' + ICON.play + '</span><span class="ir-bars" aria-hidden="true"><i></i><i></i><i></i><i></i></span></button>' +
      (opt.genre ? '<span class="ir-chipg" style="--c:' + g.color + '">' + esc(g.label) + '</span>' : '') +
      '<div class="ir-body">' + (t.f ? '<h3 class="ir-ttl ir-full">' + esc(t.f) + '</h3>' : sw ? '<div class="ir-artist ir-swap">' + ttl(t) + '</div><h3 class="ir-ttl ir-swap">' + artBtn(t) + '</h3>' : '<div class="ir-artist">' + artBtn(t) + '</div><h3 class="ir-ttl">' + ttl(t) + '</h3>') +
      (t.v && !t.f ? '<div class="ir-ver">' + esc(t.v) + '</div>' : '') +
      '<div class="ir-foot">' + (t.y ? '<span class="ir-year">' + esc(t.y) + '</span>' : '<span></span>') +
      '<span class="ir-foot-r">' + ((t.c || t.p) && !t.f && !t.nc ? '<button class="ir-mini" type="button" data-info="' + t.i + '" data-snd="open">' + ICON.star + '<span class="ir-mini-t">' + esc(T('c_btn')) + '</span></button>' : '') +
      '<button class="ir-mini ir-like' + (Likes.has(t.id) ? ' is-on' : '') + '" type="button" data-like="' + esc(t.id) + '" data-snd="click" aria-label="' + esc(T('lk_btn') || 'Mi piace') + '" aria-pressed="' + Likes.has(t.id) + '">' + ICON.heart + '<span>' + (Likes.n(t.id) || '') + '</span></button>' +
      '<button class="ir-mini ir-mini-sh" type="button" data-share="' + t.i + '" data-snd="click" aria-label="' + esc(T('sh_btn') || 'Condividi') + '" title="' + esc(T('sh_btn') || 'Condividi') + '">' + ICON.share + '</button>' + cmtBtn(t) + shortBtn(t) + '</span>' +
      '<button class="ir-more" type="button" data-more aria-label="Altre azioni" data-snd="click"><svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="5" r="2"/><circle cx="12" cy="12" r="2"/><circle cx="12" cy="19" r="2"/></svg></button></div></div></article>';
  }

  /* ================= pulsante suoni e comando "in ascolto" nella barra ================= */
  /* carosello che scorre da solo (Compiono gli anni), senza fine: le schede si ripetono in coda.
     Si ferma qualche secondo quando lo tocchi, lo scorri o ci passi sopra col mouse. */
  function autoCarousel(box) {
    if (!box || box._auto) return; box._auto = 1;
    var orig = [].slice.call(box.children); if (orig.length < 2) return;
    var gap = parseFloat(getComputedStyle(box).columnGap) || 16;
    var setW = function () { var a = orig[0].getBoundingClientRect(), b = orig[orig.length - 1].getBoundingClientRect(); return b.right - a.left + gap; };
    var copies = 0;
    while (box.scrollWidth < box.clientWidth + setW() + 10 && copies < 8) {
      orig.forEach(function (n) { var c = n.cloneNode(true); c.setAttribute('aria-hidden', 'true'); c.tabIndex = -1; c.classList.add('is-clone'); box.appendChild(c); });
      copies++;
    }
    var pause = 0, hover = false;
    var stop = function () { pause = Date.now() + 5000; };
    ['pointerdown', 'touchstart', 'wheel'].forEach(function (ev) { box.addEventListener(ev, stop, { passive: true }); });
    box.addEventListener('focusin', stop);
    box.addEventListener('mouseenter', function () { hover = true; });
    box.addEventListener('mouseleave', function () { hover = false; });
    var wrap = function () { // salto invisibile all'inizio quando siamo sulle copie
      var w = setW(); if (w > 0 && box.scrollLeft >= w) { box.style.scrollBehavior = 'auto'; box.style.scrollSnapType = 'none'; box.scrollLeft -= w; box.offsetWidth; box.style.scrollBehavior = ''; box.style.scrollSnapType = ''; }
    };
    box.addEventListener('scroll', function () { clearTimeout(box._wt); box._wt = setTimeout(wrap, 150); }, { passive: true });
    var tick = setInterval(function () {
      if (!document.body.contains(box)) { clearInterval(tick); return; }
      if (hover || Date.now() < pause || document.hidden || box.scrollWidth <= box.clientWidth + 4) return;
      wrap();
      var step = orig[0].getBoundingClientRect().width + gap;
      box.scrollBy({ left: step, behavior: 'smooth' });
    }, 3000);
  }

  /* finestre a tutto schermo: biografia dell'artista e storie dei generi (X per chiudere) */
  var openModal = null;
  function modal(id) {
    if (openModal) { openModal.hidden = true; openModal = null; }
    var m = id && $(id);
    if (m) {
      if (m.parentNode !== document.body) document.body.appendChild(m); // fuori dalle sezioni, così copre tutta la pagina
      m.hidden = false; openModal = m;
      var b = m.querySelector('.ir-artmodal-body'); if (b) b.scrollTop = 0;
      try { m.querySelector('.ir-artmodal-x').focus({ preventScroll: true }); } catch (e) {}
    }
    document.documentElement.classList.toggle('ir-menu-open', !!openModal);
  }
  /* 4.24.38: nome dell'artista cliccabile -> finestra con foto e biografia (arriva dal server quando serve) */
  function artBtn(t) {
    var b = D.bio && t && D.bio[t.id];
    return b ? '<button type="button" class="ir-artist-btn" data-bio="' + b + '" data-snd="open">' + esc(t.a) + '</button>' : esc(t.a);
  }
  var bioCache = {};
  /* 4.26.213: biografia salvata dal sito: si riprende fresca e la finestra aperta si aggiorna sul posto */
  window.irBioReload = function (id) {
    id = String(id); delete bioCache[id];
    if (!D.ajax) return; var fd = new FormData(); fd.append('action', 'ir_art_get'); fd.append('id', id);
    fetch(D.ajax, { method: 'POST', body: fd, credentials: 'same-origin' }).then(function (r) { return r.json(); }).then(function (r) {
      if (!r || !r.success) return; bioCache[id] = r.data; var m = $('irBioModal'), body = $('irBioBody');
      if (m && body && !m.hidden) { var slot = body.querySelector('.ir-bio-play'), keep = slot ? slot.innerHTML : ''; body.innerHTML = r.data.html; var s2 = body.querySelector('.ir-bio-play'); if (s2 && keep) s2.innerHTML = keep; }
    }).catch(function () {});
  };
  function openBio(id) {
    var m = $('irBioModal');
    if (!m) {
      m = document.createElement('div'); m.id = 'irBioModal'; m.className = 'ir-fixed ir-artmodal'; m.hidden = true;
      m.setAttribute('role', 'dialog'); m.setAttribute('aria-modal', 'true'); m.setAttribute('aria-labelledby', 'irArtTitle');
      m.innerHTML = '<div class="ir-artmodal-bg" data-art-close></div><div class="ir-win ir-artmodal-win"><div class="ir-win-bar"><span class="ir-win-dots"><i></i><i></i><i></i></span><span>biografia.txt</span>' +
        '<button type="button" class="ir-artmodal-x" data-art-close aria-label="Chiudi">' + ICON.close + '</button></div><div class="ir-win-body ir-artmodal-body" id="irBioBody"></div></div>';
      document.body.appendChild(m);
    }
    var body = $('irBioBody');
    function show(r) {
      body.innerHTML = r.html;
      Cards.all();
      var slot = body.querySelector('.ir-bio-play'), q = document.querySelector('.ir-card [data-bio="' + id + '"]'), card = q && q.closest('.ir-card'), pl = card && card.querySelector('[data-play]');
      if (slot && pl) slot.innerHTML = '<button class="ir-btn ir-btn-sm" type="button" data-play="' + pl.getAttribute('data-play') + '" data-art-close data-snd="play">' + ICON.play + 'Ascolta il suo brano</button>';
    }
    if (bioCache[id]) show(bioCache[id]); else body.innerHTML = '<p class="ir-bio-wait">...</p>';
    modal('irBioModal');
    if (bioCache[id] || !D.ajax) return;
    var fd = new FormData(); fd.append('action', 'ir_art_get'); fd.append('id', id);
    fetch(D.ajax, { method: 'POST', body: fd, credentials: 'same-origin' }).then(function (r) { return r.json(); }).then(function (r) {
      if (r && r.success) { bioCache[id] = r.data; if (openModal === m) show(r.data); } else body.innerHTML = '<p class="ir-bio-wait">Biografia non disponibile.</p>';
    }).catch(function () { body.innerHTML = '<p class="ir-bio-wait">Biografia non disponibile.</p>'; });
  }
  document.addEventListener('click', function (e) {
    if (!e.target.closest) return;
    var bb = e.target.closest('[data-bio]');
    if (bb) { e.preventDefault(); openBio(bb.getAttribute('data-bio')); return; }
    var o = e.target.closest('[data-art-open],[data-modal]');
    if (o) { e.preventDefault(); modal(o.hasAttribute('data-modal') ? o.getAttribute('data-modal') : 'irArtModal'); return; }
    if (e.target.closest('[data-art-close]')) modal(null);
  });
  document.addEventListener('keydown', function (e) { if (e.key === 'Escape' && openModal) modal(null); });
  /* 4.26.84: sul computer il pulsante On Air sta in alto a destra nella finestra "Le mie cassette"; sul telefono resta dov'era */
  var onAirHome = null, onAirMq = window.matchMedia ? window.matchMedia('(min-width: 761px)') : null;
  function placeOnAir() {
    var b = document.querySelector('.ir-onair'), box = $('cassette'); if (!b || !box) return;
    var hero = document.querySelector('.ir-hero--home .ir-actions');
    if (!onAirHome || !document.body.contains(onAirHome)) onAirHome = hero;
    var wide = true; /* 4.26.86: anche sul telefono (richiesta di Andrea) */
    if (wide && b.parentNode !== box) { box.appendChild(b); b.classList.add('ir-onair--corner'); if (hero) hero.classList.add('is-empty'); }
    else if (!wide && onAirHome && b.parentNode !== onAirHome) { onAirHome.insertBefore(b, onAirHome.firstChild); b.classList.remove('ir-onair--corner'); onAirHome.classList.remove('is-empty'); }
  }
  /* 4.26.85: Giochi, sul computer il frontale del cabinato (schermo e comandi) sta al centro della pagina; il fianco 3D resta a sinistra */
  function centerCab() {
    each('.ir-cab', function (cab) {
      cab.style.left = '';
      if (!(onAirMq ? onAirMq.matches : window.innerWidth > 760)) return;
      var front = cab.querySelector('.ir-cab-in'), par = cab.parentElement; if (!front || !par) return;
      var f = front.getBoundingClientRect(), p = par.getBoundingClientRect(); if (!f.width || !p.width) return;
      var dx = Math.round((p.left + p.width / 2) - (f.left + f.width / 2));
      if (Math.abs(dx) > 2) { cab.style.position = 'relative'; cab.style.left = dx + 'px'; }
    });
  }
  window.addEventListener('resize', function () { clearTimeout(centerCab.t); centerCab.t = setTimeout(centerCab, 150); });
  document.addEventListener('ir:cab', centerCab);
  if (onAirMq) { var oaf = function () { if (D.mode === 'home') placeOnAir(); }; if (onAirMq.addEventListener) onAirMq.addEventListener('change', oaf); else if (onAirMq.addListener) onAirMq.addListener(oaf); }
  /* 4.26.72: Amarcord, frecce della tastiera per l'anno prima e dopo */
  document.addEventListener('keydown', function (e) { if (openModal || e.altKey || e.ctrlKey || e.metaKey || /INPUT|TEXTAREA|SELECT/.test((e.target || {}).tagName || '')) return; var a = e.key === 'ArrowLeft' ? document.querySelector('.ir-yrow .ir-yarr--prev') : e.key === 'ArrowRight' ? document.querySelector('.ir-yrow .ir-yarr--next') : null; if (a) location.href = a.href; });

  /* "Il tuo anno" nella pagina degli anni */
  document.addEventListener('submit', function (e) {
    var f = e.target.closest && e.target.closest('#irTuo'); if (!f) return;
    e.preventDefault();
    // 4.26.49: D.anni può essere l'elenco degli anni oppure {u, y} (dati del sito): prima andava in errore e "Vai" non faceva niente
    var A = Array.isArray(D.anni) ? D.anni : ((D.anni && D.anni.y) || []);
    var y = parseInt($('irTuoY').value, 10), ok = A.map(Number).indexOf(y) >= 0 || !!document.querySelector('.ir-yr.is-on[data-y="' + y + '"]'), m = $('irTuoMsg');
    if (ok) { go(f.getAttribute('data-url') + (f.getAttribute('data-url').indexOf('?') < 0 ? '?' : '&') + 'anno=' + y, true); return; } // la musica continua
    if (m) { m.hidden = false; m.textContent = T('an_tuo_no') || 'Questo anno non è ancora pronto: torna presto!'; }
  });
  /* menu a tendina sul telefono */
  function menuOpen(on) {
    var m = $('irMenu'), b = document.querySelector('[data-menu-toggle]'); if (!m || !b) return;
    if (on && m.parentNode !== document.body) document.body.appendChild(m); // a tutto schermo, fuori dalla barra
    var tb = $('irTopbar'); if (tb && on) m.style.setProperty('--ir-menu-top', Math.max(0, tb.getBoundingClientRect().bottom) + 'px');
    m.hidden = !on; b.setAttribute('aria-expanded', on); b.classList.toggle('is-open', on);
    document.documentElement.classList.toggle('ir-menu-open', on);
  }
  document.addEventListener('click', function (e) {
    if (e.target.closest('[data-menu-toggle]')) { e.preventDefault(); menuOpen($('irMenu') && $('irMenu').hidden); return; }
    if (e.target.closest('#irMenu a, #irMenu [data-search]') || (e.target.id === 'irMenu')) menuOpen(false);
  });
  document.addEventListener('keydown', function (e) { if (e.key === 'Escape' && $('irMenu') && !$('irMenu').hidden) menuOpen(false); });
  function initTopbar() {
    each('body > .ir-menu', function (x) { x.remove(); }); // menu della pagina precedente
    menuOpen(false);
    var sb = $('irSnd');
    if (sb) {
      var paint = function () { var on = IRS.isOn(); sb.setAttribute('aria-pressed', on); sb.innerHTML = (on ? ICON.sound : ICON.mute) + '<span class="ir-snd-txt">' + esc(T('fx') || 'FX') + ' ' + (on ? 'ON' : 'OFF') + '</span>'; };
      paint(); sb.addEventListener('click', function () { var on = IRS.toggle(); paint(); if (on) IRS.play('on'); });
    }
    var np = $('irNp');
    if (np) np.addEventListener('click', function (e) {
      var b = e.target.closest('[data-np]'); if (!b) return;
      var k = b.getAttribute('data-np');
      if (k === 'stop') P.stop(); else if (k === 'toggle') P.toggle();
    });
  }

  /* ================= pagina dei brani ================= */
  var Cards = (function () {
    var list = null, done = 0, timer = 0, FIRST = 24, STEP = 40;
    function html(a, b) { var o = ''; for (var i = a; i < b; i++) o += card(tracks[i], { anchor: i + 1 }); return o; }
    function more(n) {
      if (!list || !list.isConnected || done >= tracks.length) { list = null; return; }
      var to = Math.min(tracks.length, n); if (to <= done) return;
      list.insertAdjacentHTML('beforeend', html(done, to)); done = to;
    }
    function tick() { timer = 0; more(done + STEP); if (list && done < tracks.length) timer = setTimeout(tick, 30); }
    function start(el) {
      clearTimeout(timer); list = el; done = 0;
      el.innerHTML = html(0, Math.min(tracks.length, FIRST)); done = Math.min(tracks.length, FIRST);
      if (done < tracks.length) timer = setTimeout(tick, 60);
    }
    function all() { clearTimeout(timer); timer = 0; more(tracks.length); }
    return { start: start, all: all };
  })();
  /* 4.26.213: dopo un salvataggio dal sito (✏ sul brano) la scheda si ridisegna sul posto, senza ricaricare la pagina */
  window.irTrackUpdate = function (oldId, d) {
    if (!d) return false; var hit = null;
    tracks.forEach(function (t) { if (!t || t.id !== oldId) return; hit = t;
      t.a = d.sa; t.t = d.st; t.v = d.ve || ''; t.y = d.y || ''; t.m = d.nc ? '' : (d.m || ''); if (d.cr != null && !d.nc) t.c = d.cr; t.k = +d.k || 0; if (d.g) t.g = d.g; if (d.vid) t.id = d.vid; });
    if (!hit) return false;
    var cs = document.querySelectorAll('#irList .ir-card[data-vid="' + oldId + '"]'); if (!cs.length) return false;
    cs.forEach(function (c) { var an = (c.id.match(/^brano-(\d+)$/) || [])[1], w = document.createElement('div'); w.innerHTML = card(hit, { anchor: an ? +an : 0 });
      var n = w.firstElementChild; if (!n) return; c.parentNode.replaceChild(n, c); n.style.contentVisibility = 'visible'; });
    return true;
  };
  function initChart() {
    var list = $('irList'); if (!list) return;
    // 4.26.149: prima le schede che si vedono, le altre a piccoli gruppi subito dopo (il telefono non si blocca a ogni cambio di pagina o decennio)
    Cards.start(list);
    var pa = $('irPlayAll'); if (pa) pa.addEventListener('click', function () { P.setQueue(tracks, false); P.play(tracks[0]); });
    var sa = $('irShuffleAll'); if (sa) sa.addEventListener('click', function () { P.setQueue(tracks, true); P.play(rnd(tracks)); });
    var h = location.hash.match(/^#brano-(\d+)$/);
    if (h) Cards.all();
    if (h && $('brano-' + h[1])) setTimeout(function () { var el = $('brano-' + h[1]); el.scrollIntoView({ block: 'center' }); el.classList.add('is-flash'); }, 300);
  }

  /* ================= pagina di un anno ================= */
  function initYear() {
    var list = tracks.slice(0, D.nplay || 0);
    var pa = $('irPlayAll'); if (pa) pa.addEventListener('click', function () { P.setQueue(list, false); P.play(list[0]); });
    var sa = $('irShuffleAll'); if (sa) sa.addEventListener('click', function () { P.setQueue(list, true); P.play(rnd(list)); });
  }

  /* ================= home ================= */
  /* 4.26.68: On Air. Funzione fuori da initHome e clic preso dal documento: parte anche se un altro pezzo della pagina
     si è bloccato prima. Il video parte nello stesso clic; la musica resta bassa solo mentre parla il jingle. */
  function onAir(list, text) {
    if (!Consent.ok()) { Consent.ask(function () { onAir(list, text); }); return; }
    var R = D.radio || {};
    var ok = (list || []).filter(function (t) { return t && t.id; });
    var first = rnd(ok); if (!first) { toast('Nessun brano da mettere in onda'); return; }
    P.setQueue(ok, true);
    P.setRadio({ every: R.every || 0, mid: R.mid || '' });
    P.setDuck(true);
    P.play(first);
    var up = false, release = function () { if (up) return; up = true; P.setDuck(false); P.kick(); };
    try { Jingle.unlock(); Jingle.play(text, release); } catch (e) { release(); }
    setTimeout(function () { P.kick(); }, 3500);   // se il video non è partito durante il jingle, parte ora
    setTimeout(release, 12000);                     // in ogni caso dopo 12 secondi la musica torna a volume pieno
  }
  document.addEventListener('click', function (e) {
    var b = e.target.closest && e.target.closest('#irRadio'); if (!b) return;
    e.preventDefault();
    onAir(tracks, (D.radio && D.radio.on) || 'Radio Andreasnetwork, benvenuti e buon ascolto!');
  });
  function initHome() {
    var radio = onAir;

    var artists = {}, years = [], gs = {};
    tracks.forEach(function (t) { artists[t.a.toLowerCase()] = 1; if (+t.y) years.push(+t.y); gs[t.g] = 1; });
    var df = $('irDeckFoot'); if (df) df.innerHTML = esc(T('h_deck', { n: '\u0001' + tracks.length + '\u0002', artisti: '\u0001' + Object.keys(artists).length + '\u0002' })).replace(/\u0001/g, '<b>').replace(/\u0002/g, '</b>');

    var fe = $('irFeature'), ft = tracks[D.feature];
    if (fe && ft) {
      var g = gen(ft), d = new Date();
      fe.setAttribute('data-vid', ft.id);
      fe.innerHTML = '<button class="ir-media" type="button" data-play="' + ft.i + '" data-snd="play" aria-label="Riproduci ' + esc(full(ft)) + '">' +
        '<img src="' + thumb(ft, true) + '" alt="" loading="lazy" decoding="async"><span class="ir-num">' + esc(T('h_feat_today')).toUpperCase() + ' <b>' + pad(d.getDate()) + '/' + pad(d.getMonth() + 1) + '</b></span><span class="ir-pbtn">' + ICON.play + '</span><span class="ir-bars"><i></i><i></i><i></i><i></i></span></button>' +
        '<div class="ir-feature-body"><span class="ir-chipg" style="--c:' + g.color + ';align-self:flex-start">' + esc(g.label) + '</span>' +
        '<div class="ir-artist">' + artBtn(ft) + (ft.y ? ' · ' + esc(ft.y) : '') + '</div><h3 class="ir-ttl">' + esc(ft.t) + '</h3>' + (ft.v ? '<div class="ir-ver">' + esc(ft.v) + '</div>' : '') +
        (ft.c ? (function (pc) { return '<p>' + esc(pc.length > 260 ? pc.slice(0, 250).replace(/\s+\S*$/, '') + '…' : pc) + '</p>'; })(curPlain(ft.c)) : '') +
        (ft.e ? '<blockquote class="ir-feat-emo"><span>♥ ' + esc(T('c_emo') || 'Cosa provavamo') + '</span>' + esc(curPlain(ft.e)) + '</blockquote>' : '') +
        '<div class="ir-feature-actions"><div class="ir-fa-row ir-fa-two">' +
        (ft.c ? '<button class="ir-line" type="button" data-info="' + ft.i + '" data-snd="open">' + esc(T('h_feat_more')) + '</button>' : '') +
        '<button class="ir-line" type="button" data-share="' + ft.i + '" data-snd="click">' + esc(T('sh_btn') || 'Condividi') + '</button></div></div></div>';
    }

    /* riprendi da dove eri (memoria del browser: id dell'ultimo brano) */
    var rs = $('irResume');
    if (rs) {
      var lastId = null; try { lastId = localStorage.getItem('ir-last'); } catch (e) {}
      var lt = lastId && tracks.filter(function (t) { return t.id === lastId; })[0];
      if (lt) {
        rs.innerHTML = '<p class="ir-resume-k">' + esc(T('h_res_k')) + ' · ' + esc(T('h_res_t')) + '</p>' +
          '<div class="ir-feature ir-resume-card" data-vid="' + esc(lt.id) + '" style="--cv:url(' + thumb(lt, true) + ')"><button class="ir-media" type="button" data-play="' + lt.i + '" data-snd="play" aria-label="Riproduci ' + esc(full(lt)) + '"><img src="' + thumb(lt, true) + '" alt="" loading="lazy" decoding="async"><span class="ir-pbtn">' + ICON.play + '</span><span class="ir-bars"><i></i><i></i><i></i><i></i></span></button>' +
          '<div class="ir-feature-body"><p class="ir-resume-k2">' + esc(T('h_res_k')) + '</p><h3 class="ir-ttl ir-fit">' + esc(full(lt)) + '</h3><div class="ir-artist">' + esc(lt.a) + ' · ' + esc(gen(lt).label) + '</div></div>' +
          '<button class="ir-btn ir-resume-go" type="button" data-play="' + lt.i + '" data-snd="play">' + ICON.play + esc(T('h_res_btn') || 'Riprendi') + '</button></div>'; // 4.26.70: sul computer scheda "Riprendi" in stile lettore
        setTimeout(function () { fitAll(); }, 30); if (document.fonts && document.fonts.ready) document.fonts.ready.then(fitAll);
        rs.setAttribute('data-queue', JSON.stringify(tracks.filter(function (t) { return t.g === lt.g; }).map(function (t) { return t.i; })));
        rs.hidden = false;
      }
    }

    /* radio per decennio: '80 (e prima), '90, 2000 — tutte le cassette insieme */
    var dc = $('irDecades');
    if (dc) {
      var decs = { '70': [], '80': [], '90': [], '2000': [] }, cols = { '70': '#ffb000', '80': '#ff2a8a', '90': '#00e5ff', '2000': '#b026ff' };
      tracks.forEach(function (t) { var y = +t.y; if (!y) return; decs[y >= 2000 ? '2000' : y >= 1990 ? '90' : y >= 1980 ? '80' : '70'].push(t); });
      var lab = function (k) { return k === '70' ? (T('h_dec_70') || "Anni '70 e prima") : k === '80' ? "Anni '80" : k === '90' ? "Anni '90" : 'Anni 2000'; };
      var spoken = function (k) { return k === '2000' ? '2000' : k; };
      var max = Math.max(decs['70'].length, decs['80'].length, decs['90'].length, decs['2000'].length, 1);
      dc.classList.toggle('ir-decs4', decs['70'].length > 0);
      dc.innerHTML = ['70', '80', '90', '2000'].filter(function (k) { return decs[k].length; }).map(function (k) {
        var on = Math.max(1, Math.round(decs[k].length / max * 20)), segs = '';
        for (var x = 0; x < 20; x++) segs += '<i class="' + (x < on ? 'on' : '') + '"></i>';
        return '<button class="ir-dec" type="button" data-dec="' + k + '" data-snd="play" style="--c:' + cols[k] + '"><span class="ir-dec-bar">' + segs + '</span><b>' + (k === '2000' ? '2000' : "'" + k) + '</b></button>';
      }).join('');
      /* equalizzatore che si muove come uno vero (si ferma fuori dallo schermo, in pagina nascosta o con "riduci animazioni") */
      if (window.__irEqT) { clearInterval(window.__irEqT); window.__irEqT = 0; }
      var eqb = dc.querySelectorAll('.ir-dec-bar');
      if (eqb.length && !(window.matchMedia && matchMedia('(prefers-reduced-motion: reduce)').matches)) {
        var eqs = [].map.call(eqb, function (b, n) { return { s: b.children, l: 6 + n * 2, t: 10, p: 0, h: 0 }; });
        window.__irEqT = setInterval(function () {
          if (!dc.isConnected) { clearInterval(window.__irEqT); window.__irEqT = 0; return; }
          if (document.hidden || document.documentElement.classList.contains('ir-scrolling')) return;
          var r = dc.getBoundingClientRect(); if (r.bottom < 0 || r.top > (window.innerHeight || 800)) return;
          eqs.forEach(function (e) {
            if (Math.random() < .6) e.t = 2 + Math.floor(Math.random() * 18);
            var d = e.t - e.l; e.l += Math.abs(d) > 4 ? (d > 0 ? 4 : -4) : d;
            if (e.l >= e.p) { e.p = e.l; e.h = 6; } else if (e.h > 0) e.h--; else if (e.p > 0) e.p--;
            for (var i = 0; i < e.s.length; i++) e.s[i].className = i < e.l ? 'on' : (i === e.p - 1 && e.p > 0 ? 'pk' : '');
          });
        }, 100);
      }
      dc.addEventListener('click', function (e) { var b = e.target.closest('[data-dec]'); if (!b) return; var k = b.getAttribute('data-dec'); radio(decs[k], ((D.radio && D.radio.dec) || 'Radio Andreasnetwork: viaggio negli anni {decennio}. Buon ascolto!').replace('{decennio}', spoken(k))); });
    }

    /* compiono gli anni: brani usciti 10, 20, 25, 30, 40, 50 anni fa */
    var an = $('irAnniv');
    if (an) {
      var now = new Date().getFullYear(), ages = [50, 40, 30, 25, 20, 10], list = [];
      // 4.26.47: un brano per età a turno (50, 40, 30, 25, 20, 10…), mescolati in modo diverso ogni giorno
      var seed = Math.floor(Date.now() / 864e5), srnd = function () { seed = (seed * 9301 + 49297) % 233280; return seed / 233280; };
      var seen = {}, buckets = ages.map(function (a) { var b = tracks.filter(function (t) { if (+t.y !== now - a || seen[t.id] || t.f || (D.live || []).indexOf(t.g) > -1) return false; /* 4.26.226 (Andrea): niente Live Party */ seen[t.id] = 1; return true; }); for (var k = b.length - 1; k > 0; k--) { var j = Math.floor(srnd() * (k + 1)), x = b[k]; b[k] = b[j]; b[j] = x; } return b.map(function (t) { return { t: t, a: a }; }); });
      for (var more = true; more;) { more = false; buckets.forEach(function (b) { if (b.length) { list.push(b.shift()); more = true; } }); }
      if (list.length) {
        var shown = list.slice(0, 12);
        an.setAttribute('data-queue', JSON.stringify(list.map(function (x) { return x.t.i; })));
        an.innerHTML = shown.map(function (x) {
          var t = x.t;
          return '<button class="ir-ann-item" type="button" data-play="' + t.i + '" data-snd="play" data-vid="' + esc(t.id) + '" style="--c:' + gen(t).color + '">' +
            '<span class="ir-ann-img"><img src="' + thumb(t) + '" alt="" loading="lazy" decoding="async"><span class="ir-pbtn">' + ICON.play + '</span></span>' +
            '<span class="ir-ann-age"><b>' + x.a + '</b>' + esc(T('h_ann_age', { n: '' }).replace(/^\s+/, '')) + '</span>' +
            '<span class="ir-ann-t">' + esc(t.t) + '</span><span class="ir-ann-a">' + esc(t.a) + ' · ' + t.y + '</span></button>';
        }).join('');
        $('irAnnWrap').hidden = false;
        autoCarousel(an);
        var aa = $('irAnnAll'); if (aa) aa.addEventListener('click', function () { radio(list.map(function (x) { return x.t; }), (D.radio && D.radio.on) || 'Radio Andreasnetwork, benvenuti e buon ascolto!'); });
      }
    }

    /* i più amati dagli ascoltatori (cuori) — 4.26.26: classifica con posizione, filtro per genere e "Ascolta i più amati" */
    var lv = $('irLoved');
    if (lv) {
      var allLoved = tracks.filter(function (t) { return Likes.n(t.id) > 0; }).sort(function (a, b) { return Likes.n(b.id) - Likes.n(a.id) || (a.y || 0) - (b.y || 0); });
      if (!allLoved.length) { var w = $('irLovedWrap'); if (w) w.hidden = true; }
      else {
        var lvG = '', lvList = [];
        var gs = []; allLoved.forEach(function (t) { if (gs.indexOf(t.g) < 0) gs.push(t.g); });
        var bar = document.createElement('div'); bar.className = 'ir-lv-bar';
        bar.innerHTML = (gs.length > 1 ? '<div class="ir-lv-chips" role="tablist">' + ['' ].concat(gs).map(function (g) { var G = g ? gen({ g: g }) : null; return '<button type="button" role="tab" class="ir-lv-chip' + (g === '' ? ' is-on' : '') + '" data-lvg="' + esc(g) + '"' + (G ? ' style="--c:' + G.color + '"' : '') + ' aria-selected="' + (g === '') + '">' + esc(G ? G.label : (T('lv_all') || 'Tutti')) + '</button>'; }).join('') + '</div>' : '') +
          '<button type="button" class="ir-btn ir-btn-sm ir-lv-play" data-snd="play">' + ICON.play + esc(T('lv_play') || 'Ascolta i più amati') + '</button>';
        lv.parentNode.insertBefore(bar, lv);
        var paintLoved = function () {
          lvList = allLoved.filter(function (t) { return !lvG || t.g === lvG; }).slice(0, 10);
          lv.setAttribute('data-queue', JSON.stringify(lvList.map(function (t) { return t.i; })));
          lv.innerHTML = lvList.map(function (t, k) { return card(t, { genre: !lvG }).replace('<span class="ir-pbtn">', '<span class="ir-lv-rank">' + esc(T('lv_rank', { n: k + 1 }) || (k + 1) + '°') + '</span><span class="ir-pbtn">'); }).join('');
        };
        paintLoved();
        bar.addEventListener('click', function (e) {
          var c = e.target.closest('[data-lvg]');
          if (c) { lvG = c.getAttribute('data-lvg'); each('.ir-lv-chip', function (x) { var on = x === c; x.classList.toggle('is-on', on); x.setAttribute('aria-selected', on); }); paintLoved(); return; }
          if (e.target.closest('.ir-lv-play') && lvList.length) { P.setQueue(lvList, false); P.play(lvList[0]); }
        });
      }
    }

    /* le scelte di Andrea (spuntate nella scheda del brano) */
    var pk = $('irPicks');
    if (pk) {
      var picks = tracks.filter(function (t) { return t.k; }).sort(function (a, b) { return b.k - a.k; }).slice(0, 8);
      pk.setAttribute('data-queue', JSON.stringify(picks.map(function (t) { return t.i; })));
      pk.innerHTML = picks.map(function (t) { return card(t, { genre: true }); }).join('');
    }
  }

  /* ================= avvio di ogni pagina ================= */
  /* 4.24.37: il sito parte sempre dal bordo sinistro dello schermo (il contenitore del tema può avere un margine) */
  function fitRoot() {
    var r = document.getElementById('irRoot'); if (!r) return;
    r.style.marginLeft = '';
    var l = r.getBoundingClientRect().left;
    if (Math.abs(l) > 0.5) r.style.marginLeft = (parseFloat(getComputedStyle(r).marginLeft) - l) + 'px';
  }
  if (!window.__irFit) { window.__irFit = 1; window.addEventListener('resize', fitRoot); window.addEventListener('orientationchange', function () { setTimeout(fitRoot, 200); }); window.addEventListener('load', fitRoot); }

  /* ================= grafica Club: titoli e scritte delle cassette "a comparsa", lettera per lettera ================= */
  var Reveal = (function () {
    var io = null;
    function still() { return !window.IntersectionObserver || (window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches); }
    function split(el) {
      var nodes = [], n = 0, total = 0;
      (function walk(p) { for (var c = p.firstChild; c; c = c.nextSibling) { if (c.nodeType === 3) nodes.push(c); else if (c.nodeType === 1 && c.tagName !== 'SCRIPT') walk(c); } })(el);
      nodes.forEach(function (t) { total += t.nodeValue.replace(/\s+/g, '').length; });
      var step = Math.max(0.014, Math.min(0.04, 1.1 / Math.max(total, 1)));
      nodes.forEach(function (t) {
        var frag = document.createDocumentFragment();
        t.nodeValue.split(/(\s+)/).forEach(function (w) {
          if (!w) return;
          if (/^\s+$/.test(w)) { frag.appendChild(document.createTextNode(' ')); return; }
          var ws = document.createElement('span'); ws.className = 'ir-rw';
          for (var i = 0; i < w.length; i++) { var ch = document.createElement('span'); ch.className = 'ir-rc'; ch.textContent = w.charAt(i); ch.style.transitionDelay = (n++ * step).toFixed(3) + 's'; ws.appendChild(ch); }
          frag.appendChild(ws);
        });
        t.parentNode.replaceChild(frag, t);
      });
      el._rvMs = Math.round(n * step * 1000) + 450;
    }
    function init() {
      if (io) { io.disconnect(); io = null; }
      if (!document.querySelector('.ir-club') || still()) return;
      io = new IntersectionObserver(function (list) {
        list.forEach(function (en) {
          if (!en.isIntersecting) return;
          var el = en.target; io.unobserve(el);
          el.classList.add('is-in');
          if (false && el._rvMs && el.matches('.ir-h2')) { el.classList.add('ir-typing'); setTimeout(function () { el.classList.remove('ir-typing'); }, el._rvMs + 700); }
        });
      }, { threshold: 0.35, rootMargin: '0px 0px -6% 0px' });
      // 4.26.34: niente più lettere una per una (centinaia di animazioni a ogni scorrimento rendevano la Home scattosa): i titoli compaiono interi
      each('.ir-club .ir-kicker, .ir-club .ir-h2, .ir-club .ir-sib-l, .ir-club .ir-cap-k, .ir-club .ir-intro, .ir-club .ir-cap-d, .ir-club .ir-footer .ir-brand', function (el) { if (el.getAttribute('data-rv')) return; el.setAttribute('data-rv', 'f'); el.classList.add('ir-rv'); io.observe(el); });
    }
    return { init: init };
  })();

  /* ================= numeri delle sezioni (01, 02, 03…) nell'ordine reale della pagina ================= */
  var SecNum = (function () {
    var t = 0;
    function run() {
      t = 0;
      var list = [], home = !!(document.getElementById('irFeature') || document.getElementById('irDecades') || document.getElementById('irPicks'));
      var rt = document.getElementById('irRoot'); if (rt) rt.classList.toggle('ir-nonum', home); // 4.25.3: in Home niente numeri
      each('.ir-club .ir-kicker', function (k) { if (k.offsetParent === null || k.closest('[hidden]')) { k.removeAttribute('data-n'); return; } list.push(k); });
      list.sort(function (a, b) { return (a.getBoundingClientRect().top + window.pageYOffset) - (b.getBoundingClientRect().top + window.pageYOffset); });
      list.forEach(function (k, i) { k.setAttribute('data-n', (i < 9 ? '0' : '') + (i + 1)); });
    }
    function later() { clearTimeout(t); t = setTimeout(run, 250); }
    function init() {
      run();
      var r = document.getElementById('irRoot'); if (!r || r._irNum) return;
      r._irNum = 1;
      if (window.MutationObserver) new MutationObserver(later).observe(r, { childList: true, subtree: true, attributes: true, attributeFilter: ['hidden'] });
      window.addEventListener('load', later);
    }
    return { init: init, run: run };
  })();

  /* ================= altezza vera della barra in basso (player, torna su e fondo pagina ci stanno sopra) ================= */
  function setBB() {
    var b = document.getElementById('irBottomBar'); if (!b) return;
    var h = Math.round(b.getBoundingClientRect().height); if (h > 30) document.documentElement.style.setProperty('--ir-bb-h', h + 'px');
  }
  window.addEventListener('resize', setBB); window.addEventListener('load', setBB);
  if (document.fonts && document.fonts.ready) document.fonts.ready.then(setBB);

  /* ================= scaldiamo in anticipo gli altri decenni (e gli altri generi), così il cambio anno è istantaneo ================= */
  var Warm = (function () {
    var timer = 0;
    function ok() { var c = navigator.connection; return !(c && (c.saveData || /(^|-)2g$/.test(c.effectiveType || ''))); }
    function run() {
      if (!ok() || navBusy) return;
      var links = [];
      each('.ir-sibs a, .ir-nav a', function (a) { if (isInternal(a) && a.href.split('#')[0] !== location.href.split('#')[0] && links.indexOf(a.href) < 0) links.push(a.href); });
      links = links.slice(0, 8);
      (function next() { var u = links.shift(); if (!u || navBusy) return; prefetch(u).then(function () { setTimeout(next, 700); }); })();
    }
    function init() { clearTimeout(timer); timer = setTimeout(function () { (window.requestIdleCallback || function (f) { f(); })(run); }, 1800); }
    return { init: init };
  })();
  /* il nome dell'artista resta su una riga: si rimpicciolisce da solo solo se è troppo lungo */
  function fitName(el) {
    if (!el) return;
    el.style.removeProperty('font-size');
    if (!el.clientWidth) return;
    var fs = parseFloat(getComputedStyle(el).fontSize) || 17, min = 10;
    while (el.scrollWidth > el.clientWidth + 1 && fs > min) { fs -= .5; el.style.setProperty('font-size', fs + 'px', 'important'); }
  }
  function fitAll() { [].forEach.call(document.querySelectorAll('.ir-fit, #irNowArtist'), fitName); }
  window.addEventListener('resize', fitAll);

  /* marchio in alto: ogni lettera può "sciogliersi" e ricomporsi (animazione CSS leggera, ferma con "riduci animazioni") */
  var Brand = { init: function () {
    var b = document.querySelector('.ir-topbar .ir-brand');
    if (!b || b.getAttribute('data-m') || b.children.length) return;
    var t = b.textContent; b.setAttribute('data-m', '1'); b.setAttribute('aria-label', t); b.textContent = '';
    t.split('').forEach(function (c, i) { var s = document.createElement('i'); s.setAttribute('aria-hidden', 'true'); s.style.setProperty('--n', i); s.textContent = c === ' ' ? '\u00a0' : c; b.appendChild(s); });
  } };

  /* 4.26.7 — Chi sono a cassetta: barra di lettura in alto e traccia "accesa" sul nastro mentre si legge */
  var CsStory = (function () {
    var bar = null, items = [], on = false;
    function tick() {
      if (!bar || !document.body.contains(bar)) { on = false; return; }
      var st = document.querySelector('.ir-cs-story'); if (!st) return;
      var r = st.getBoundingClientRect(), h = r.height - window.innerHeight * 0.6, p = h > 0 ? Math.min(1, Math.max(0, -r.top / h)) : 1;
      bar.style.setProperty('--p', (p * 100).toFixed(1) + '%');
      var cur = null; items.forEach(function (a) { if (a.getBoundingClientRect().top < window.innerHeight * 0.45) cur = a; });
      items.forEach(function (a) { a.classList.toggle('is-on', a === cur); });
    }
    function init() {
      bar = document.querySelector('.ir-cs-prog i'); items = [].slice.call(document.querySelectorAll('.ir-cs-track'));
      if (!bar) return;
      if (!on) { on = true; window.addEventListener('scroll', tick, { passive: true }); window.addEventListener('resize', tick); }
      tick();
    }
    return { init: init };
  })();
  /* 4.26.16 — Giochi: quiz del juke-box a 3 livelli. Domande, tempo e punti li decide il sito; qui grafica, suoni, gradi e collezione (salvati sul telefono). */
  var Game = (function () {
    var keys = false, gid = '', q = null, timer = null, t0 = 0, secNow = 15, busy = false, last = null, score = 0, endData = null, board = null, bLv = 'facile', bTab = 'week', lv = 'facile', help = {}, fast = false, played = 0, cert = null, cfg = null, ch = null;
    var RANKS = [0, 2000, 6000, 15000, 30000, 60000];
    var ACH = ['prima', 'tutto', 'combo5', 'combo10', 'diff', 'lampo', 'noaiuti', 'maratona', 'fedele', 'podio', 'd60', 'd70', 'd80', 'd90', 'd2000', 'cartoni'];
    var ACHC = ['#ff2a8a', '#2bff6e', '#ff7a1a', '#ff3b5c', '#b026ff', '#00e5ff', '#ffd600', '#2bff6e', '#ff2a8a', '#ffd600', '#3fb950', '#ff9f1a', '#ff2a8a', '#00e5ff', '#b026ff', '#ffd600'];
    function G() { return D.gq || {}; }
    function tx(k, r) { var s = (G().t || {})[k] || ''; if (r) for (var x in r) s = s.split('{' + x + '}').join(r[x]); return s; }
    function ls(k, d) { try { var v = localStorage.getItem('ir-gq-' + k); return v === null ? d : JSON.parse(v); } catch (e) { return d; } }
    function lss(k, v) { try { localStorage.setItem('ir-gq-' + k, JSON.stringify(v)); } catch (e) {} }
    function fmt(n) { return String(Math.round(n)).replace(/\B(?=(\d{3})+(?!\d))/g, '.'); }
    function post(action, data) {
      var fd = new FormData(); fd.append('action', action); for (var k in data) fd.append(k, data[k]);
      return fetch(D.ajax, { method: 'POST', body: fd, credentials: 'same-origin' }).then(function (r) { return r.json(); });
    }
    function sfx(n) { try { IRS.play(n); } catch (e) {} }
    function reduced() { return window.matchMedia && matchMedia('(prefers-reduced-motion: reduce)').matches; }
    /* 4.26.22: in partita lo schermo del cabinato si ingrandisce a tutto schermo (il player YouTube e la barra in basso restano visibili sopra) */
    var fsT = null;
    function fsFit() {
      var cab = $('irCab'); if (!cab) return;
      var b = 0, pl = $('irPlayer'), bb = $('irBottomBar');
      [pl, bb].forEach(function (x) { if (x && !x.hidden && getComputedStyle(x).display !== 'none') { var r = x.getBoundingClientRect(); if (r.height && r.top < window.innerHeight) b = Math.max(b, window.innerHeight - r.top); } });
      cab.style.setProperty('--fsb', Math.max(0, Math.round(b)) + 'px');
    }
    function full(on) {
      var cab = $('irCab'); if (!cab) return;
      cab.classList.toggle('is-full', on); document.documentElement.classList.toggle('ir-gq-fs', on);
      clearInterval(fsT); fsT = null;
      if (on) { fsFit(); fsT = setInterval(fsFit, 600); }
    }
    function show(id, still) {
      var play = id === 'irGqPlay', end = id === 'irGqEnd', set = id === 'irGqSetup';
      var vis = { irGqSetup: set, irGqPlay: play, irGqEnd: end, irGqOver: end, irGqIdle: set, irGqMe: set };
      for (var k in vis) { var e = $(k); if (e) e.hidden = !vis[k]; }
      var cab = $('irCab'); if (cab) cab.classList.toggle('is-play', play);
      full(play || end);
      if (play || end) return panel(play ? 'play' : 'end');
      panel(play ? 'play' : set ? 'setup' : 'end');
      var tgt = play || end ? $('irCabScreen') : $('irGqSetup');
      if (tgt && !still) { var b = tgt.getBoundingClientRect(); if (b.top < 60 || b.top > window.innerHeight * 0.35) tgt.scrollIntoView({ behavior: reduced() ? 'auto' : 'smooth', block: 'start' }); }
    }
    function msg(id, m) { var e = $(id); if (!e) return; e.textContent = m || ''; e.hidden = !m; }
    function chipVal(f) { var c = document.querySelector('#irGq [data-f="' + f + '"] .is-on'); return c ? c.getAttribute('data-v') : ''; }
    function audioOn() { var a = $('irGqAudio'); return !a || a.checked; }
    function stopTimer() { clearInterval(timer); timer = null; }
    function el(tag, cls, txt) { var e = document.createElement(tag); if (cls) e.className = cls; if (txt != null) e.textContent = txt; return e; }

    /* ----- cabinato (4.26.19): schermino in alto, pulsanti del pannello, gettone, scritta che scorre ----- */
    function pad6(n) { n = String(Math.max(0, Math.round(n || 0))); return ('000000' + n).slice(-6); }
    function hud(cr) {
      var h1 = $('irHud1'), hh = $('irHudHi'), hc = $('irHudCr'); if (!h1) return;
      h1.textContent = pad6(score); var lvNow = q ? lv : (chipVal('lv') || 'facile');
      hh.textContent = pad6((ls('rec', {})[lvNow]) || 0);
      if (cr != null) hc.textContent = String(cr);
    }
    function panel(state) {
      each('#irCab .ir-cab-b', function (b) {
        var k = +b.getAttribute('data-k'), off = state === 'play' && (!q || k >= q.o.length);
        var o = document.querySelector('#irGqOpts [data-k="' + k + '"]'); if (state === 'play' && o && o.disabled) off = true;
        b.classList.toggle('is-off', off); b.classList.remove('is-ok', 'is-no');
      });
      var st = $('irGqGo'); if (st) st.classList.toggle('is-lit', state === 'setup');
      var cn = $('irCabCoin'); if (cn) cn.classList.toggle('is-lit', state === 'setup');
      var ins = document.querySelector('#irCab .ir-cab-insert'); if (ins) ins.classList.toggle('is-lit', state === 'setup'); if (typeof centerCab === 'function') setTimeout(centerCab, 60);
    }
    function ticker() {
      var ol = $('irCabHi'); if (!ol || !board) return;
      var lvNow = chipVal('lv') || 'facile', B = board[lvNow] || {}, list = (B.week && B.week.length ? B.week : B.all) || [];
      ol.innerHTML = '';
      for (var k = 0; k < 5; k++) { var e = list[k], li = el('li'); li.appendChild(el('b', '', (k + 1) + '.')); li.appendChild(el('span', '', e ? e.n : '---')); li.appendChild(el('em', '', e ? pad6(e.s) : '000000')); ol.appendChild(li); }
    }
    function coinIn(cb) {
      var c = $('irCabCoin'), sc = $('irCabScreen');
      if (!c || reduced()) { cb(); return; }
      c.classList.remove('is-drop'); void c.offsetWidth; c.classList.add('is-drop'); sfx('play');
      setTimeout(function () { if (sc) { sc.classList.remove('is-on'); void sc.offsetWidth; sc.classList.add('is-on'); } }, 600);
      setTimeout(cb, 1250);
    }

    /* ----- grado e collezione ----- */
    function rankOf(p) { var r = 0; for (var k = 0; k < RANKS.length; k++) if (p >= RANKS[k]) r = k; return r; }
    function paintMe() {
      var tot = ls('tot', 0), r = rankOf(tot);
      if (!$('irGqRank')) return;
      $('irGqRank').textContent = tx('r' + (r + 1));
      var nx = RANKS[r + 1];
      $('irGqRankBar').style.width = nx ? Math.min(100, (tot - RANKS[r]) / (nx - RANKS[r]) * 100).toFixed(1) + '%' : '100%';
      $('irGqRankNext').textContent = nx ? tx('rank_next', { punti: fmt(nx - tot), grado: tx('r' + (r + 2)) }) : tx('rank_top');
      var rec = ls('rec', {});
      each('#irGq .ir-gq-rec', function (e) { var v = rec[e.getAttribute('data-rec')]; e.textContent = v ? '⭐ ' + fmt(v) : ''; });
      var got = ls('ach', {}), box = $('irGqTapes'); if (!box) return;
      box.innerHTML = ''; var n = 0;
      ACH.forEach(function (id, k) {
        var p = tx('a_' + id).split('|'), on = !!got[id]; if (on) n++;
        var c = el('div', 'ir-gq-tape' + (on ? ' is-on' : '')); c.style.setProperty('--c', ACHC[k]); c.title = p[1] || '';
        c.appendChild(el('i', 'ir-gq-tape-art')); c.appendChild(el('b', '', on ? p[0] : '???')); c.appendChild(el('small', '', p[1] || ''));
        box.appendChild(c);
      });
      $('irGqColN').textContent = '(' + n + '/' + ACH.length + ')';
    }
    function unlock(list) {
      var got = ls('ach', {}), fresh = [];
      list.forEach(function (id) { if (!got[id]) { got[id] = Date.now(); fresh.push(id); } });
      lss('ach', got); return fresh;
    }
    /* giocatore salvato sul sito (4.26.17): il sito è la fonte di grado, record e cassette */
    function localData() { return JSON.stringify({ tot: ls('tot', 0), games: ls('games', 0), ach: Object.keys(ls('ach', {})), rec: ls('rec', {}) }); }
    function setProfile(me) {
      if (!me) return;
      var a = {}; (me.ach || []).forEach(function (id) { a[id] = 1; });
      lss('tot', me.tot); lss('games', me.games); lss('ach', a); lss('rec', me.rec || {}); lss('nick', me.n); lss('reg', me.reg || '');
      var as = $('irGqAs'); if (as) { as.textContent = '👤 ' + tx('me_as', { nome: me.n }) + (me.reg ? ' · 📍 ' + me.reg : ''); as.hidden = false; }
      var nk = $('irGqNick'); if (nk) nk.value = me.n; var rg = $('irGqReg'); if (rg) rg.value = me.reg || '';
      var np = $('irGqNickPre'); if (np && !np.value) np.value = me.n;
      paintMe();
    }
    function showNew(ids, extra) {
      var box = $('irGqNew'); if (!box) return;
      if (!ids.length && !extra) { box.hidden = true; return; }
      box.innerHTML = ''; box.hidden = false;
      if (extra) box.appendChild(el('p', 'ir-gq-rankup', extra));
      ids.forEach(function (id, k) {
        var p = tx('a_' + id).split('|'), c = el('div', 'ir-gq-tape is-on is-new'); c.style.setProperty('--c', ACHC[ACH.indexOf(id)] || '#ff2a8a'); c.style.animationDelay = (k * 0.15) + 's';
        c.appendChild(el('i', 'ir-gq-tape-art')); c.appendChild(el('b', '', p[0])); c.appendChild(el('small', '', tx('unlock')));
        box.appendChild(c);
      });
    }

    /* ----- effetti ----- */
    function confetti() {} // 4.26.21: niente coriandoli, non sono da cabinato anni '80
    function shake() {}
    function flash(ok, pts) {
      var sc = $('irCabScreen'); if (!sc) return;
      sc.classList.remove('is-ok', 'is-no'); void sc.offsetWidth; sc.classList.add(ok ? 'is-ok' : 'is-no'); setTimeout(function () { sc.classList.remove('is-ok', 'is-no'); }, 700);
      if (ok && pts && !reduced()) { var p = el('span', 'ir-cab-pop', '+' + pts); sc.appendChild(p); setTimeout(function () { p.remove(); }, 1100); }
    }
    function countdown(done) {
      var c = $('irGqCount'), b = c.querySelector('b'), seq = ['3', '2', '1', tx('go') || 'Via!'], k = 0;
      c.hidden = false;
      (function step() {
        if (k >= seq.length) { c.hidden = true; done(); return; }
        b.textContent = seq[k]; b.classList.remove('is-pop'); void b.offsetWidth; b.classList.add('is-pop');
        sfx(k < 3 ? 'click' : 'play'); k++; setTimeout(step, reduced() ? 350 : 700);
      })();
    }

    /* ----- partita ----- */
    function start() {
      if (busy) return;
      /* 4.26.85: il nome è obbligatorio per giocare (scelta di Andrea) */
      var np0 = $('irGqNickPre');
      if (np0 && (np0.value || '').trim().length < 2) {
        msg('irGqMsg', np0.getAttribute('data-need') || 'Scrivi il tuo nome per giocare.');
        np0.classList.remove('is-need'); void np0.offsetWidth; np0.classList.add('is-need');
        sfx('wrong');
        np0.scrollIntoView({ behavior: reduced() ? 'auto' : 'smooth', block: 'center' }); setTimeout(function () { np0.focus(); }, 350);
        return;
      }
      busy = true; msg('irGqMsg', '');
      lss('audio', audioOn() ? 1 : 0);
      lv = chipVal('lv') || 'facile';
      cfg = { lv: lv, g: chipVal('g'), d: chipVal('d'), n: +chipVal('n') || 10, gl: genLabel() };
      post('ir_gq_start', { lv: cfg.lv, g: cfg.g, d: cfg.d, n: cfg.n }).then(function (r) {
        if (!r || !r.success) { busy = false; msg('irGqMsg', (r && r.data && r.data.msg) || tx('err')); return; }
        gid = r.data.gid; score = 0; endData = null; fast = false; cert = null; q = null; hud(r.data.n);
        $('irGqScore').textContent = '0'; $('irGqCombo').hidden = true;
        var L = (G().lv || {})[lv] || {}; var lb = $('irGqLvB'); lb.textContent = L.l || lv; lb.style.setProperty('--c', L.c || '');
        $('irGqSave').hidden = false; msg('irGqSaveMsg', ''); $('irGqPick').hidden = true; $('irGqNew').hidden = true;
        show('irGqPlay'); $('irGqPlay').classList.add('is-wait');
        coinIn(function () { countdown(function () { $('irGqPlay').classList.remove('is-wait'); busy = false; next(true); }); });
      }).catch(function () { busy = false; msg('irGqMsg', tx('err')); });
    }
    function ask(qq) {
      q = qq; help = q.help || {};
      $('irGqNum').textContent = tx('qnum', { i: q.i + 1, n: q.tot });
      $('irGqTy').textContent = tx('ty_' + q.ty).replace(/^[\u2600-\u27BF\uD83C-\uDBFF\uDC00-\uDFFF\uFE0F\s]+/, '');
      $('irGqAsk').textContent = q.ask;
      var sg = $('irGqSong'); sg.textContent = q.big || ''; sg.hidden = !q.big;
      var m = $('irGqMeta'); m.textContent = q.small || ''; m.hidden = !q.small; m.style.setProperty('--c', q.gc || '');
      var sn = $('irGqSnip'); sn.textContent = q.snip ? '“' + q.snip + '”' : ''; sn.hidden = !q.snip;
      var box = $('irGqOpts'); box.innerHTML = ''; box.className = 'ir-gq-opts' + (q.o.length === 2 ? ' is-two' : '') + (q.o.some(function (x) { return x.length > 34; }) ? ' is-long' : '');
      q.o.forEach(function (name, k) {
        var b = el('button', 'ir-gq-opt'); b.type = 'button'; b.setAttribute('data-k', k); b.style.animationDelay = (k * 0.06) + 's';
        b.appendChild(el('i', '', q.o.length === 2 && q.ty === 'n1yn' ? (k ? '✗' : '✓') : 'ABCD'.charAt(k))); b.appendChild(el('span', '', name));
        b.addEventListener('click', function () { answer(k); });
        box.appendChild(b);
      });
      each('#irGq .ir-gq-help', function (b) { var h = b.getAttribute('data-h'); b.disabled = !help[h] || (h === 'h50' && q.o.length < 4); b.classList.toggle('is-used', !help[h]); });
      $('irGqRes').hidden = true; $('irGqPlay').classList.remove('is-ok', 'is-no');
      var nl = $('irGqNext').querySelector('span'); if (nl && nl.getAttribute('data-l')) nl.textContent = nl.getAttribute('data-l');
      $('irGqCombo').hidden = !(q.combo >= 2);
      panel('play'); hud(q.tot - q.i);
      secNow = q.sec; t0 = Date.now(); runTimer();
      var f = box.querySelector('button'); if (f && !('ontouchstart' in window)) f.focus({ preventScroll: true });
    }
    function runTimer() {
      var bar = $('irGqTime'); stopTimer();
      var tick = function () {
        var left = Math.max(0, 1 - (Date.now() - t0) / (secNow * 1000));
        bar.style.width = (left * 100).toFixed(1) + '%'; bar.parentNode.classList.toggle('is-low', left < 0.3);
        if (left <= 0) { stopTimer(); answer(-1); }
      };
      tick(); timer = setInterval(tick, 100);
    }
    function useHelp(h) {
      if (busy || !q || !help[h]) return; busy = true; sfx('click');
      post('ir_gq_help', { gid: gid, i: q.i, h: h }).then(function (r) {
        busy = false;
        if (!r || !r.success) { toast((r && r.data && r.data.msg) || tx('err')); return; }
        help = r.data.help || help;
        each('#irGq .ir-gq-help', function (b) { var k = b.getAttribute('data-h'); b.disabled = !help[k] || (k === 'h50' && q.o.length < 4); b.classList.toggle('is-used', !help[k]); });
        if (h === 'h50') { (r.data.hide || []).forEach(function (k) { var b = document.querySelector('#irGqOpts [data-k="' + k + '"]'); if (b) { b.disabled = true; b.classList.add('is-gone'); } }); panel('play'); }
        if (h === 'h10') { secNow = r.data.sec; t0 = Date.now() - (r.data.sec - r.data.left) * 1000; runTimer(); }
        if (h === 'hskip') { stopTimer(); result(r.data, -2); }
      }).catch(function () { busy = false; });
    }
    function answer(k) {
      if (busy || !q || !$('irGqRes').hidden) return; busy = true; stopTimer();
      var took = (Date.now() - t0) / 1000;
      each('.ir-gq-opt', function (b) { b.disabled = true; });
      var mine = document.querySelector('.ir-gq-opt[data-k="' + k + '"]'); if (mine) mine.classList.add('is-pick');
      post('ir_gq_ans', { gid: gid, i: q.i, c: k }).then(function (r) {
        busy = false;
        if (!r || !r.success) { msg('irGqMsg', (r && r.data && r.data.msg) || tx('err')); show('irGqSetup'); return; }
        if (r.data.right && took < 2) fast = true;
        result(r.data, k);
      }).catch(function () { busy = false; msg('irGqMsg', tx('err')); show('irGqSetup'); });
    }
    function result(d, k) {
      each('.ir-gq-opt', function (b) { b.disabled = true; });
      var good = document.querySelector('.ir-gq-opt[data-k="' + d.ok + '"]'), mine = document.querySelector('.ir-gq-opt[data-k="' + k + '"]');
      if (good) good.classList.add('is-ok'); if (mine && !d.right) mine.classList.add('is-no');
      each('#irCab .ir-cab-b', function (b) { var kk = +b.getAttribute('data-k'); b.classList.add('is-off'); if (kk === d.ok) { b.classList.remove('is-off'); b.classList.add('is-ok'); } else if (kk === k && !d.right) { b.classList.remove('is-off'); b.classList.add('is-no'); } });
      score = d.tot; setTimeout(function () { hud(q ? q.tot - q.i - 1 : 0); }, 650); bump($('irGqScore'), d.tot - (d.bonus || 0));
      var g = d.okt;
      $('irGqResT').textContent = d.right ? (d.combo ? tx('combo_on') : tx('right')) : d.skip ? tx('skipped', { giusta: g }) : d.late ? tx('late', { giusta: g }) : k < 0 ? tx('timeout', { giusta: g }) : tx('wrong', { giusta: g });
      $('irGqCalc').textContent = (d.right ? '+' + d.base + (d.x != 1 ? ' × ' + String(d.x).replace('.', ',') : '') + (d.combo ? ' × 2 🔥' : '') + ' = +' + fmt(d.pts) + ' ' : '') + (d.rev || '');
      $('irGqRes').className = 'ir-gq-res ' + (d.right ? 'is-ok' : 'is-no'); $('irGqRes').hidden = false;
      $('irGqPlay').classList.add(d.right ? 'is-ok' : 'is-no');
      $('irGqCombo').hidden = !(d.streak >= 2);
      if (d.right) sfx('open'); else sfx('close');
      flash(!!d.right, d.pts);
      last = d.track; endData = d.end ? d : null;
      var nl = $('irGqNext').querySelector('span'); if (nl) nl.textContent = d.end ? tx('last') : nl.getAttribute('data-l');
      $('irGqListen').hidden = !last;
      // 4.26.22: la canzone parte solo se si preme Ascolta
    }
    function bump(e, to) {
      if (!e) return; var from = parseInt(String(e.textContent).replace(/\./g, ''), 10) || 0, st = Date.now();
      if (reduced() || to <= from) { e.textContent = fmt(to); return; }
      (function f() { var p = Math.min(1, (Date.now() - st) / 600); e.textContent = fmt(from + (to - from) * p); if (p < 1) requestAnimationFrame(f); })();
      e.classList.remove('is-bump'); void e.offsetWidth; e.classList.add('is-bump');
    }
    function next(first) {
      if (busy) return;
      if (endData && !first) { finish(endData); return; }
      busy = true;
      post('ir_gq_q', { gid: gid }).then(function (r) {
        busy = false;
        if (!r || !r.success) { msg('irGqMsg', (r && r.data && r.data.msg) || tx('err')); show('irGqSetup'); return; }
        ask(r.data.q);
      }).catch(function () { busy = false; msg('irGqMsg', tx('err')); });
    }
    function stopAsk() { $('irGqStopBox').hidden = false; $('irGqStopNo').focus(); }
    function stopYes() { $('irGqStopBox').hidden = true; stopTimer(); gid = ''; q = null; endData = null; busy = false; score = 0; paintMe(); show('irGqSetup'); hud(chipVal('n') || 10); }
    function finish(d) {
      show('irGqEnd'); sfx('play');
      $('irGqBig').textContent = '0'; setTimeout(function () { bump($('irGqBig'), d.tot); }, 200);
      var pc = d.n ? d.good / d.n : 0, v = pc >= 1 ? 'v100' : pc >= .8 ? 'v80' : pc >= .6 ? 'v60' : pc >= .4 ? 'v40' : pc >= .2 ? 'v20' : 'v0';
      $('irGqVerdict').textContent = tx(v);
      // record, totale, partite
      var rec = ls('rec', {}), isRec = d.tot > (rec[d.lv] || 0); if (isRec) { rec[d.lv] = d.tot; lss('rec', rec); }
      var tot0 = ls('tot', 0), tot1 = tot0 + d.tot; lss('tot', tot1); played = ls('games', 0) + 1; lss('games', played);
      var st = $('irGqStats'); st.innerHTML = '';
      [tx('st_ok', { giuste: d.good, n: d.n }), d.maxc >= 2 ? tx('st_combo', { c: d.maxc }) : '', d.bonus ? tx('st_bonus', { punti: fmt(d.bonus) }) : '', isRec ? tx('st_rec') : '', chResult(d.tot)].forEach(function (x) { if (x) st.appendChild(el('li', '', x)); });
      // cassette sbloccate
      var a = ['prima']; var big = d.n >= 10, ok80 = pc >= 0.8;
      if (big && pc >= 1) a.push('tutto'); if (d.maxc >= 5) a.push('combo5'); if (d.maxc >= 10) a.push('combo10'); if (d.lv === 'difficile') a.push('diff');
      if (fast) a.push('lampo'); if (big && !d.helps) a.push('noaiuti'); if (d.n >= 20) a.push('maratona'); if (played >= 10) a.push('fedele');
      if (big && ok80 && d.fd) a.push('d' + d.fd); if (big && ok80 && d.cart) a.push('cartoni');
      var fresh = unlock(a), r0 = rankOf(tot0), r1 = rankOf(tot1);
      showNew(fresh, r1 > r0 ? tx('rankup', { grado: tx('r' + (r1 + 1)) }) : '');
      if (fresh.length || r1 > r0) setTimeout(function () { confetti(60); }, 700);
      var pre = $('irGqNickPre'), preV = pre ? (pre.value || '').trim() : '';
      var nk = $('irGqNick'); nk.value = preV || ls('nick', '') || ''; var rg = $('irGqReg'); if (rg) rg.value = ls('reg', '') || '';
      drawCert(d);
      if (preV) setTimeout(function () { save(null, true); }, 300); // nome scritto prima di giocare: in classifica da solo
      if (ls('key', '')) post('ir_gq_sync', { gid: gid, key: ls('key', ''), local: localData() }).then(function (r) { if (r && r.success) setProfile(r.data.me); }).catch(function () {});
    }
    function save(e, auto) {
      if (e) e.preventDefault(); if (busy || !endData) return;
      var nk = $('irGqNick'), v = (nk.value || '').trim(); if (!v) { nk.focus(); return; }
      busy = true; msg('irGqSaveMsg', '');
      post('ir_gq_save', { gid: gid, nick: v, key: ls('key', ''), reg: $('irGqReg') ? $('irGqReg').value : '', local: localData() }).then(function (r) {
        busy = false;
        if (!r || !r.success) { msg('irGqSaveMsg', (r && r.data && r.data.msg) || tx('err')); if (r && r.data && r.data.taken) $('irGqHave').classList.add('is-hint'); return; }
        if (r.data.key) lss('key', r.data.key);
        if (r.data.code) { $('irGqCodeV').textContent = r.data.code; $('irGqCode').hidden = false; }
        setProfile(r.data.prof);
        $('irGqSave').hidden = true; toast(r.data.kept ? tx('kept', { punti: fmt(r.data.kept) }) : auto ? tx('auto_saved', { nome: v, pos: r.data.pos || '–' }) : tx('saved', { pos: r.data.pos || '–' }));
        var gv = $('irGqVerdict'); if (auto && gv && !r.data.kept) gv.textContent = tx('auto_saved', { nome: v, pos: r.data.pos || '–' });
        if (r.data.pos && r.data.pos <= 3) { var f = unlock(['podio']); if (f.length) showNew(f, ''); }
        board = r.data.b; bLv = r.data.lv; bTab = 'week'; board.me = r.data.me; paintBoard();
        drawCert(endData);
        if (r.data.pick && r.data.pick.length) {
          var pl = $('irGqPickList'); pl.innerHTML = '';
          r.data.pick.forEach(function (x) { var b = el('button', 'ir-gq-opt', null); b.type = 'button'; b.appendChild(el('i', '', '♪')); b.appendChild(el('span', '', x.line)); b.addEventListener('click', function () { pick(x.k, b); }); pl.appendChild(b); });
          $('irGqPick').hidden = false; confetti(70); $('irGqPick').scrollIntoView({ behavior: 'smooth', block: 'center' });
        }
      }).catch(function () { busy = false; msg('irGqSaveMsg', tx('err')); });
    }
    function pick(k, b) {
      if (busy) return; busy = true;
      post('ir_gq_pick', { gid: gid, k: k }).then(function (r) {
        busy = false;
        if (!r || !r.success) { toast((r && r.data && r.data.msg) || tx('err')); return; }
        each('#irGqPickList .ir-gq-opt', function (x) { x.disabled = true; }); b.classList.add('is-ok'); toast(tx('picked'));
      }).catch(function () { busy = false; });
    }

    /* ----- attestato a cassetta ----- */
    function rr(c, x, y, w, h, r) { c.beginPath(); c.moveTo(x + r, y); c.arcTo(x + w, y, x + w, y + h, r); c.arcTo(x + w, y + h, x, y + h, r); c.arcTo(x, y + h, x, y, r); c.arcTo(x, y, x + w, y, r); c.closePath(); }
    function reel(c, x, y, r, full) {
      c.fillStyle = '#5a3b26'; c.beginPath(); c.arc(x, y, r * full, 0, 7); c.fill();
      c.fillStyle = '#f4efe6'; c.beginPath(); c.arc(x, y, r * 0.42, 0, 7); c.fill();
      c.fillStyle = '#1a1420'; for (var k = 0; k < 6; k++) { var a = k * Math.PI / 3; c.beginPath(); c.arc(x + Math.cos(a) * r * 0.3, y + Math.sin(a) * r * 0.3, r * 0.07, 0, 7); c.fill(); }
      c.beginPath(); c.arc(x, y, r * 0.12, 0, 7); c.fill();
    }
    function fit(c, t, max, size, fam, weight) { var s = size; do { c.font = (weight || '700') + ' ' + s + 'px ' + fam; s -= 2; } while (c.measureText(t).width > max && s > 16); }
    function drawCert(d) {
      var cv = $('irGqCert'); if (!cv || !cv.getContext) return; var c = cv.getContext('2d'), W = 1080, H = 1350;
      var h2 = document.querySelector('#irGq .ir-h2'), fam = h2 ? getComputedStyle(h2).fontFamily : 'sans-serif', body = getComputedStyle(document.body).fontFamily || 'sans-serif';
      var L = (G().lv || {})[d.lv] || {}, col = L.c || '#ff2a8a', nick = ($('irGqNick').value || '').trim() || ls('nick', '') || tx('cert_anon');
      var g = c.createLinearGradient(0, 0, W, H); g.addColorStop(0, '#12081f'); g.addColorStop(1, '#2a0d3d'); c.fillStyle = g; c.fillRect(0, 0, W, H);
      c.strokeStyle = 'rgba(255,42,138,.12)'; c.lineWidth = 2; for (var y = 980; y < H; y += 36) { c.beginPath(); c.moveTo(0, y); c.lineTo(W, y); c.stroke(); }
      for (var x = -400; x < W + 400; x += 90) { c.beginPath(); c.moveTo(W / 2, 960); c.lineTo(x, H); c.stroke(); }
      c.textAlign = 'center'; c.fillStyle = '#ff2a8a'; c.shadowColor = '#ff2a8a'; c.shadowBlur = 24; fit(c, 'INFINITE RHYTHMS', 900, 64, fam, '800'); c.fillText('INFINITE RHYTHMS', W / 2, 120); c.shadowBlur = 0;
      c.fillStyle = '#fff'; fit(c, tx('cert_t'), 900, 40, body, '600'); c.fillText(tx('cert_t'), W / 2, 180);
      // cassetta
      c.save(); c.translate(120, 250); c.shadowColor = 'rgba(0,0,0,.6)'; c.shadowBlur = 40; c.fillStyle = '#1e1b22'; rr(c, 0, 0, 840, 540, 36); c.fill(); c.shadowBlur = 0;
      c.strokeStyle = 'rgba(255,255,255,.18)'; c.lineWidth = 3; rr(c, 0, 0, 840, 540, 36); c.stroke();
      c.fillStyle = '#f3ead7'; rr(c, 50, 44, 740, 330, 18); c.fill();
      [col, '#ff2a8a', '#00e5ff'].forEach(function (k, i) { c.fillStyle = k; c.fillRect(50, 60 + i * 16, 740, 10); });
      c.fillStyle = '#1a1420'; c.textAlign = 'center'; fit(c, nick, 640, 64, fam, '800'); c.fillText(nick, 420, 172);
      c.fillStyle = '#5a4a5f'; fit(c, (L.l || '') + ' · ' + (d.f || ''), 640, 30, body, '600'); c.fillText((L.l || '') + ' · ' + (d.f || ''), 420, 214);
      c.fillStyle = '#2a2530'; rr(c, 190, 240, 460, 110, 55); c.fill();
      reel(c, 270, 295, 46, 1); reel(c, 570, 295, 46, 0.7);
      c.fillStyle = '#3a3440'; rr(c, 230, 420, 380, 90, 14); c.fill();
      c.fillStyle = '#121014'; [290, 550].forEach(function (x) { c.beginPath(); c.arc(x, 465, 16, 0, 7); c.fill(); });
      c.restore();
      // punti e grado
      c.textAlign = 'center'; c.fillStyle = col; c.shadowColor = col; c.shadowBlur = 30; fit(c, fmt(d.tot), 900, 150, fam, '800'); c.fillText(fmt(d.tot), W / 2, 960); c.shadowBlur = 0;
      c.fillStyle = '#fff'; c.font = '600 40px ' + body; c.fillText('punti', W / 2, 1012);
      var rk = tx('r' + (rankOf(ls('tot', 0)) + 1));
      c.font = '700 44px ' + body; c.fillText('📼 ' + rk, W / 2, 1100);
      c.fillStyle = 'rgba(255,255,255,.8)'; c.font = '500 34px ' + body; c.fillText('✅ ' + d.good + '/' + d.n + (d.maxc >= 2 ? '   🔥 ' + d.maxc : '') + '   ·   ' + new Date().toLocaleDateString('it-IT'), W / 2, 1160);
      c.fillStyle = '#ffd600'; c.font = '600 36px ' + body; c.fillText(tx(d.n && d.good / d.n >= 1 ? 'v100' : d.good / d.n >= .8 ? 'v80' : d.good / d.n >= .6 ? 'v60' : d.good / d.n >= .4 ? 'v40' : d.good / d.n >= .2 ? 'v20' : 'v0'), W / 2, 1230);
      c.fillStyle = 'rgba(255,255,255,.6)'; c.font = '500 30px ' + body; c.fillText(G().site || location.host, W / 2, 1300);
      cert = d;
    }
    function certBlob(cb) { var cv = $('irGqCert'); if (!cv || !cv.toBlob) { cb(null); return; } cv.toBlob(function (b) { cb(b); }, 'image/png'); }
    function certSave() {
      certBlob(function (b) {
        if (!b) return; var u = URL.createObjectURL(b), a = document.createElement('a');
        a.href = u; a.download = 'attestato-infinite-rhythms.png'; document.body.appendChild(a); a.click(); a.remove(); setTimeout(function () { URL.revokeObjectURL(u); }, 4000);
      });
    }
    /* ----- 4.26.245: sfida un amico. La sfida NON si salva sul sito: punti, genere, anni, livello e numero di domande viaggiano nel link ----- */
    function genLabel() {
      var on = function (f) { var c = document.querySelector('#irGq [data-f="' + f + '"] .is-on'); return c && c.getAttribute('data-v') ? c.textContent.trim() : ''; };
      return [on('g') || tx('sh_all'), on('d')].filter(Boolean).join(', ');
    }
    function lvLabel(k) { return ((G().lv || {})[k] || {}).l || k; }
    function invite() {
      var c = cfg || { lv: lv, g: '', d: '', n: 10, gl: tx('sh_all') }, u = new URL(G().url || location.href, location.href), p = u.searchParams;
      u.hash = ''; p.set('gioco', 'jukebox');
      if (score > 0) p.set('sfida', Math.round(score));
      if (c.g) p.set('genere', c.g); if (c.d) p.set('anni', c.d);
      p.set('livello', c.lv); p.set('domande', c.n);
      return { m: tx('sh_msg', { punti: fmt(score), genere: c.gl, livello: lvLabel(c.lv) }), url: u.href };
    }
    function pick(f, v) {
      var g = document.querySelector('#irGq [data-f="' + f + '"]'); if (!g || !v) return;
      var b = [].filter.call(g.querySelectorAll('[data-v]'), function (x) { return x.getAttribute('data-v') === v; })[0]; if (!b) return;
      each('[data-v]', function (x) { x.classList.toggle('is-on', x === b); x.setAttribute('aria-checked', x === b ? 'true' : 'false'); }, g);
    }
    function readCh() {
      ch = null; var p = new URLSearchParams(location.search);
      pick('g', p.get('genere')); pick('d', p.get('anni')); pick('lv', p.get('livello')); pick('n', p.get('domande'));
      var pts = /^\d{1,5}$/.test(p.get('sfida') || '') ? +p.get('sfida') : 0, box = $('irGqCh'); if (!pts || !box) return;
      ch = { p: pts, lv: chipVal('lv'), g: chipVal('g'), d: chipVal('d'), n: +chipVal('n') || 10 };
      $('irGqChT').textContent = tx('ch_t', { punti: fmt(pts) });
      var i = tx('ch_i', { genere: genLabel(), livello: lvLabel(ch.lv), n: ch.n }); $('irGqChI').textContent = i.charAt(0).toUpperCase() + i.slice(1);
      box.hidden = false;
    }
    /* la sfida vale solo a parità di scelte: con un altro livello o un altro genere i punti non si possono confrontare */
    function chResult(tot) {
      if (!ch || !cfg || ch.lv !== cfg.lv || ch.g !== cfg.g || ch.d !== cfg.d || ch.n !== cfg.n) return '';
      return tx(tot > ch.p ? 'ch_win' : tot === ch.p ? 'ch_tie' : 'ch_lose', { punti: fmt(ch.p), mancano: fmt(Math.abs(ch.p - tot)) });
    }
    function copyInvite() {
      var v = invite(), s = v.m + ' ' + v.url, ok = function () { toast(tx('copied')); };
      var old = function () {
        var t = el('textarea'); t.value = s; t.setAttribute('readonly', ''); t.style.cssText = 'position:fixed;top:0;left:0;opacity:0'; document.body.appendChild(t); t.select(); t.setSelectionRange(0, s.length);
        var done = false; try { done = document.execCommand('copy'); } catch (e) {} t.remove(); if (done) ok(); else window.prompt(tx('copy'), s);
      };
      if (navigator.clipboard && navigator.clipboard.writeText) navigator.clipboard.writeText(s).then(ok, old); else old();
    }
    function shareScore() {
      var v = invite(), url = v.url, m = v.m;
      certBlob(function (b) {
        try {
          if (b && navigator.canShare && window.File) { var f = new File([b], 'attestato-infinite-rhythms.png', { type: 'image/png' }); if (navigator.canShare({ files: [f] })) { navigator.share({ files: [f], text: m + ' ' + url }).catch(function () {}); return; } }
        } catch (e) {}
        if (navigator.share && /Android|iPhone|iPad|iPod/i.test(navigator.userAgent)) { navigator.share({ title: 'Infinite Rhythms', text: m, url: url }).catch(function () {}); return; }
        window.open('https://wa.me/?text=' + encodeURIComponent(m + ' ' + url), '_blank', 'noopener');
      });
    }

    /* ----- classifica ----- */
    function paintBoard() {
      var ol = $('irGqList'), pd = $('irGqPodium'); if (!ol || !board) return;
      each('#irGqBLv .ir-gq-chip', function (b) { b.classList.toggle('is-on', b.getAttribute('data-lv') === bLv); });
      each('#irGqBW .ir-gq-chip', function (b) { b.classList.toggle('is-on', b.getAttribute('data-b') === bTab); });
      var B = board[bLv] || {}, list = B[bTab] || [], L = (G().lv || {})[bLv] || {};
      var hs = document.querySelector('#irGqBoard .ir-gq-hs'); if (hs) hs.style.setProperty('--c', L.c || '');
      var sub = function (e) { return [e.rk ? '📼 ' + e.rk : '', e.a ? e.a + ' 🎞' : '', e.reg ? '📍 ' + e.reg : ''].filter(Boolean).join(' · '); };
      // podio: 2° · 1° · 3°
      pd.innerHTML = ''; pd.hidden = !list.length;
      [1, 0, 2].forEach(function (k) {
        var e = list[k]; var col = el('div', 'ir-gq-pod ir-gq-pod' + (k + 1) + (e ? '' : ' is-empty') + (e && board.me && e.id === board.me ? ' is-me' : ''));
        col.style.animationDelay = ([0.15, 0, 0.3][k]) + 's';
        if (k === 0) col.appendChild(el('i', 'ir-gq-crown', '★'));
        col.appendChild(el('b', 'ir-gq-pod-n', e ? e.n : '—'));
        if (e) { col.appendChild(el('small', '', [e.rk ? '📼 ' + e.rk : '', e.reg ? '📍 ' + e.reg : ''].filter(Boolean).join(' · '))); col.appendChild(el('strong', 'ir-gq-pod-s', fmt(e.s))); }
        var st = el('span', 'ir-gq-pod-step', ['1ST', '2ND', '3RD'][k]); col.appendChild(st);
        pd.appendChild(col);
      });
      ol.innerHTML = '';
      if (!list.length) ol.appendChild(el('li', 'ir-gq-empty', tx('b_empty')));
      list.slice(3).forEach(function (e, k) {
        var li = el('li', board.me && e.id === board.me ? 'is-me' : ''), nm = el('span', '', e.n);
        li.style.animationDelay = (k * 0.05) + 's';
        li.appendChild(el('b', '', (k + 4) + 'TH'));
        nm.appendChild(el('small', '', [sub(e), e.f || ''].filter(Boolean).join(' · '))); li.appendChild(nm); li.appendChild(el('strong', '', fmt(e.s))); ol.appendChild(li);
      });
      ol.hidden = list.length > 0 && list.length <= 3;
      var pv = $('irGqPrev'); if (pv) { pv.hidden = !B.prev; if (B.prev) pv.textContent = tx('b_prev', { nome: B.prev.n, punti: fmt(B.prev.s) }); }
    }
    function loadBoard() { post('ir_gq_board', {}).then(function (r) { if (r && r.success) { board = r.data.b; paintBoard(); ticker(); } }).catch(function () {}); }

    function radio(f, cb) { var g = document.querySelector('#irGq [data-f="' + f + '"]'); if (!g) return; g.addEventListener('click', function (e) { var b = e.target.closest('[data-v]'); if (!b) return; each('[data-v]', function (x) { x.classList.remove('is-on'); x.setAttribute('aria-checked', 'false'); }, g); b.classList.add('is-on'); b.setAttribute('aria-checked', 'true'); sfx('click'); if (cb) cb(b); }); }
    function init() {
      stopTimer(); gid = ''; q = null; busy = false; endData = null; board = null;
      if (!$('irGq')) return;
      if (ls('audio', 1) === 0 && $('irGqAudio')) $('irGqAudio').checked = false;
      ['lv', 'g', 'd', 'n'].forEach(function (f) { radio(f); });
      cfg = null; readCh();
      var nl = $('irGqNext').querySelector('span'); if (nl) nl.setAttribute('data-l', nl.textContent);
      $('irGqGo').addEventListener('click', function () { if (!$('irGqSetup').hidden) start(); });
      var p1 = $('irCab1P'); if (p1) p1.addEventListener('click', function () { sfx('click'); if (!$('irGqSetup').hidden) start(); });
      $('irCabCoin').addEventListener('click', function () { if (!$('irGqSetup').hidden) start(); else if (!$('irGqEnd').hidden) { paintMe(); show('irGqSetup'); hud(chipVal('n') || 10); } });
      each('#irGq [data-f="lv"] [data-v]', function (b) { b.addEventListener('click', function () { setTimeout(ticker, 0); }); });
      each('#irCab .ir-cab-b', function (b) { b.addEventListener('click', function () {
        var k = +b.getAttribute('data-k');
        if (!$('irGqPlay').hidden && q && $('irGqRes').hidden && !b.classList.contains('is-off')) { b.classList.add('is-press'); setTimeout(function () { b.classList.remove('is-press'); }, 160); answer(k); }
        else if (!$('irGqPlay').hidden && !$('irGqRes').hidden && k === 0) next(false);
        else sfx('click');
      }); });
      $('irCabStick').addEventListener('click', function () {
        var st = $('irCabStick'); st.classList.remove('is-move'); void st.offsetWidth; st.classList.add('is-move');
        if ($('irGqSetup').hidden) { sfx('click'); return; }
        var lvs = [].slice.call(document.querySelectorAll('#irGq [data-f="lv"] [data-v]')), cur = lvs.findIndex(function (x) { return x.classList.contains('is-on'); });
        var nx = lvs[(cur + 1) % lvs.length]; if (nx) nx.click(); hud();
      });
      each('#irGq [data-f="n"] [data-v]', function (b) { b.addEventListener('click', function () { hud(b.getAttribute('data-v')); }); });
      each('#irGq [data-f="lv"] [data-v]', function (b) { b.addEventListener('click', function () { setTimeout(function () { hud(); }, 0); }); });
      $('irGqNext').addEventListener('click', function () { next(false); });
      $('irGqListen').addEventListener('click', function () { if (last) P.play(last); });
      $('irGqAgain').addEventListener('click', function () { paintMe(); show('irGqSetup'); });
      $('irGqShare').addEventListener('click', shareScore);
      $('irGqCopy').addEventListener('click', copyInvite);
      $('irGqCertSave').addEventListener('click', certSave);
      $('irGqSave').addEventListener('submit', save);
      $('irGqNick').addEventListener('input', function () { if (cert) drawCert(cert); });
      $('irGqStop').addEventListener('click', stopAsk);
      $('irGqCont').addEventListener('click', function () { full(false); var e = $('irGqSave').hidden ? $('irGqEnd') : $('irGqSave'); if (e) setTimeout(function () { e.scrollIntoView({ behavior: reduced() ? 'auto' : 'smooth', block: 'start' }); }, 50); });
      $('irGqStopYes').addEventListener('click', stopYes);
      $('irGqStopNo').addEventListener('click', function () { $('irGqStopBox').hidden = true; });
      each('#irGq .ir-gq-help', function (b) { b.addEventListener('click', function () { useHelp(b.getAttribute('data-h')); }); });
      each('#irGqBLv .ir-gq-chip', function (b) { b.addEventListener('click', function () { bLv = b.getAttribute('data-lv'); paintBoard(); }); });
      each('#irGqBW .ir-gq-chip', function (b) { b.addEventListener('click', function () { bTab = b.getAttribute('data-b'); paintBoard(); }); });
      if (!keys) { keys = true; document.addEventListener('keydown', function (e) {
        if (!$('irGqPlay') || $('irGqPlay').hidden || /input|textarea/i.test((e.target || {}).tagName || '')) return;
        var k = 'abcd1234'.indexOf((e.key || '').toLowerCase()); if (k >= 0 && $('irGqRes').hidden && q && (k % 4) < q.o.length) { answer(k % 4); e.preventDefault(); }
      }); }
      $('irGqHave').addEventListener('click', function () { var me = $('irGqMe'), bx = $('irGqRecBox'); me.hidden = false; bx.open = true; $('irGqRecN').value = $('irGqNick').value; bx.scrollIntoView({ behavior: 'smooth', block: 'center' }); $('irGqRecC').focus({ preventScroll: true }); });
      $('irGqCodeCopy').addEventListener('click', function () { var c = $('irGqCodeV').textContent; try { navigator.clipboard.writeText(c).then(function () { toast('✔ ' + c); }); } catch (e) {} });
      $('irGqRecF').addEventListener('submit', function (e) {
        e.preventDefault(); if (busy) return; busy = true; msg('irGqRecMsg', '');
        post('ir_gq_recover', { nick: $('irGqRecN').value, code: $('irGqRecC').value, local: localData() }).then(function (r) {
          busy = false;
          if (!r || !r.success) { msg('irGqRecMsg', (r && r.data && r.data.msg) || tx('err')); return; }
          lss('key', r.data.key); setProfile(r.data.me); $('irGqRecBox').open = false; toast(tx('rec_ok', { nome: r.data.me.n }));
          if (endData && !$('irGqSave').hidden) { $('irGqNick').value = r.data.me.n; $('irGqEnd').scrollIntoView({ behavior: 'smooth', block: 'start' }); show('irGqEnd'); }
        }).catch(function () { busy = false; msg('irGqRecMsg', tx('err')); });
      });
      var npre = $('irGqNickPre'); if (npre && !npre.value) npre.value = ls('nick', '') || '';
      paintMe(); loadBoard(); score = 0; hud(chipVal('n') || 10); panel('setup');
      show('irGqSetup', true);
      // luci e riflessi che seguono il mouse (solo con il mouse, non sul telefono)
      var cab = $('irCab');
      if (cab && window.matchMedia && matchMedia('(hover: hover) and (pointer: fine)').matches && !reduced()) {
        var raf = 0, ex = 0, ey = 0;
        cab.addEventListener('pointermove', function (e) { var r = cab.getBoundingClientRect(); ex = ((e.clientX - r.left) / r.width) * 2 - 1; ey = ((e.clientY - r.top) / r.height) * 2 - 1; if (!raf) raf = requestAnimationFrame(function () { raf = 0; cab.style.setProperty('--mx', ex.toFixed(3)); cab.style.setProperty('--my', ey.toFixed(3)); }); });
        cab.addEventListener('pointerleave', function () { cab.style.setProperty('--mx', 0); cab.style.setProperty('--my', 0); });
      }
      if (ls('key', '')) post('ir_gq_me', { key: ls('key', '') }).then(function (r) { if (r && r.success) setProfile(r.data.me); else if (r && !r.success) lss('key', ''); }).catch(function () {});
    }
    return { init: init, stop: stopTimer };
  })();

  /* Home: i campioni della settimana del quiz (dati sempre freschi, anche con la cache di pagina) */
  var Champs = (function () {
    function init() {
      var box = $('irChamps'), wrap = $('irChampsWrap'); if (!box || !wrap || !D.ajax) return;
      var fd = new FormData(); fd.append('action', 'ir_gq_board');
      fetch(D.ajax, { method: 'POST', body: fd, credentials: 'same-origin' }).then(function (r) { return r.json(); }).then(function (r) {
        var list = r && r.success ? r.data.champs || [] : []; if (!list.length) return;
        box.innerHTML = '';
        list.forEach(function (c) {
          var card = document.createElement('div'); card.className = 'ir-champ'; card.style.setProperty('--c', c.c);
          var h = document.createElement('p'); h.className = 'ir-champ-lv'; h.textContent = '🏆 ' + c.l + (c.old ? ' · ' + box.getAttribute('data-old') : ''); card.appendChild(h);
          var n = document.createElement('p'); n.className = 'ir-champ-n'; n.textContent = c.n; card.appendChild(n);
          var s = document.createElement('p'); s.className = 'ir-champ-s'; s.textContent = [String(c.s).replace(/\B(?=(\d{3})+(?!\d))/g, '.') + ' punti', c.rk ? '📼 ' + c.rk : '', c.reg ? '📍 ' + c.reg : '', c.f || ''].filter(Boolean).join(' · '); card.appendChild(s);
          if (c.tr) {
            var b = document.createElement('button'); b.type = 'button'; b.className = 'ir-champ-song';
            var k = document.createElement('small'); k.textContent = box.getAttribute('data-song'); var t = document.createElement('span'); t.textContent = '▶ ' + c.tr.t + ' – ' + c.tr.a;
            b.appendChild(k); b.appendChild(t); b.addEventListener('click', function () { P.play(c.tr); }); card.appendChild(b);
          }
          box.appendChild(card);
        });
        wrap.hidden = false;
      }).catch(function () {});
    }
    return { init: init };
  })();
  /* 4.26.40: carosello delle cassette in Home — giro infinito, la cassetta al centro è grande, illuminata e con il nastro che gira */
  var TapeRail = (function () {
    var rail = null, items = [], n = 0, cur = -1, idle = 0, tk = false;
    function centerIdx() { var mid = rail.scrollLeft + rail.clientWidth / 2, best = 0, bd = 1e9; for (var i = 0; i < items.length; i++) { var it = items[i], c = it.offsetLeft + it.offsetWidth / 2, d = Math.abs(c - mid); if (d < bd) { bd = d; best = i; } } return best; }
    function paint() { tk = false; if (!rail) return; var i = centerIdx(); if (i === cur) return; if (items[cur]) items[cur].classList.remove('is-center'); cur = i; items[i].classList.add('is-center'); }
    /* 4.26.224: sul telefono, una volta per visita, la cassetta scivola di lato e torna al suo posto: si capisce che si può scorrere. Si ferma appena la tocchi. */
    var nud = 0, nudT = 0, nudIO = null;
    function calm() { return !!(window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches); }
    function stopNudge() { clearTimeout(nudT); if (nudIO) { nudIO.disconnect(); nudIO = null; } if (nud) { cancelAnimationFrame(nud); nud = 0; if (rail) rail.style.scrollSnapType = ''; } }
    function nudge() {
      if (!rail || !items[cur]) return;
      try { sessionStorage.setItem('ir-nudge', '1'); } catch (e) {}
      var x0 = rail.scrollLeft, amp = Math.min(90, rail.clientWidth * .2), t0 = 0, D1 = 520, D2 = 780;
      rail.style.scrollSnapType = 'none';
      var step = function (t) {
        if (!t0) t0 = t; var d = t - t0, p;
        if (d < D1) { p = d / D1; p = 1 - Math.pow(1 - p, 3); } else { p = Math.min(1, (d - D1) / D2); p = 1 - (p < .5 ? 4 * p * p * p : 1 - Math.pow(2 - 2 * p, 3) / 2); }
        rail.scrollLeft = x0 + amp * p;
        if (d < D1 + D2) nud = requestAnimationFrame(step); else { nud = 0; rail.scrollLeft = x0; rail.style.scrollSnapType = ''; }
      };
      nud = requestAnimationFrame(step);
    }
    function armNudge() {
      stopNudge(); if (window.innerWidth > 760 || calm() || !window.IntersectionObserver) return;
      try { if (sessionStorage.getItem('ir-nudge')) return; } catch (e) {}
      nudIO = new IntersectionObserver(function (en) { clearTimeout(nudT); if (en[en.length - 1].isIntersecting) nudT = setTimeout(function () { if (nudIO) { nudIO.disconnect(); nudIO = null; } nudge(); }, 1100); }, { threshold: .6 });
      nudIO.observe(rail);
    }
    function jumpTo(i) { var it = items[i]; rail.style.scrollSnapType = 'none'; rail.scrollLeft = it.offsetLeft + it.offsetWidth / 2 - rail.clientWidth / 2; void rail.offsetWidth; rail.style.scrollSnapType = ''; if (items[cur]) items[cur].classList.remove('is-center'); cur = -1; paint(); }
    function settle() { var i = centerIdx(); if (i < n) jumpTo(i + n); else if (i >= 2 * n) jumpTo(i - n); }
    function init() {
      rail = document.querySelector('#irRoot .ir-tapes-rail'); items = []; cur = -1; if (!rail || rail.getAttribute('data-loop')) { if (rail) { items = [].slice.call(rail.children); n = items.length / 3; paint(); } return; }
      var orig = [].slice.call(rail.children); n = orig.length; if (n < 3) { rail = null; return; }
      rail.setAttribute('data-loop', '1');
      var mk = function (el) { var c = el.cloneNode(true); c.setAttribute('aria-hidden', 'true'); c.setAttribute('tabindex', '-1'); c.classList.add('is-clone'); return c; };
      var first = document.createDocumentFragment(), last = document.createDocumentFragment();
      orig.forEach(function (el) { first.appendChild(mk(el)); last.appendChild(mk(el)); });
      rail.insertBefore(first, rail.firstChild); rail.appendChild(last);
      items = [].slice.call(rail.children);
      jumpTo(n);
      ['pointerdown', 'touchstart', 'wheel'].forEach(function (ev) { rail.addEventListener(ev, stopNudge, { passive: true }); });
      armNudge();
      rail.addEventListener('scroll', function () { if (!tk) { tk = true; requestAnimationFrame(paint); } clearTimeout(idle); idle = setTimeout(settle, 140); }, { passive: true });
      window.addEventListener('resize', function () { if (rail && items[cur]) { if (nud) stopNudge(); jumpTo(cur); } }, { passive: true });
    }
    return { init: init };
  })();
  /* 4.26.40: colore della pagina per il tubo al neon sotto la barra in alto (Home = oro) */
  function pageColor() {
    var bar = $('irTopbar'); if (!bar) return;
    var a = bar.querySelector('.ir-nav a[aria-current]'), c = '';
    if (a && D.mode !== 'home') { var m = /--c:\s*([^;"]+)/.exec(a.getAttribute('style') || ''); if (m) c = m[1].trim(); }
    bar.style.setProperty('--pc', c || '#c9a84f');
  }
  document.addEventListener('click', function (e) { var t = e.target.closest && e.target.closest('#irTick'); if (!t) return; var nt = $('irNowTitle'); if (nt) nt.click(); var pl = document.querySelector('.ir-player'); if (pl && pl.classList.contains('is-mini')) { var b = pl.querySelector('[data-mini], .ir-p-mini'); if (b) b.click(); } });
  /* 4.26.47: miniature YouTube senza bande nere. Le bande sopra/sotto le toglie il CSS (ritaglio); se il video ha
     le bande ai lati dentro l'immagine, qui si controlla l'immagine e la si ingrandisce quanto basta. */
  var Thumbs = (function () {
    /* 4.26.109: le bande ai lati dentro l'anteprima si misurano davvero (nere, grigie o colorate):
       - video 4:3 o simili (bande strette) -> l'immagine si ingrandisce quanto basta e riempie la finestra;
       - copertina quadrata (bande larghe) -> copertina intera al centro e ai lati la stessa immagine ingrandita e sfocata. */
    var done = {};
    function measure(t) {
      var w = 96, h = 72, c = document.createElement('canvas'); c.width = w; c.height = h; var x = c.getContext('2d'); x.drawImage(t, 0, 0, w, h);
      var px = x.getImageData(0, 0, w, h).data, y0 = Math.round(h * .22), y1 = Math.round(h * .78);
      function col(cx) { var r = 0, g = 0, b = 0, n = 0, v = 0, k, yy; for (yy = y0; yy < y1; yy++) { k = (yy * w + cx) * 4; r += px[k]; g += px[k + 1]; b += px[k + 2]; n++; } r /= n; g /= n; b /= n; for (yy = y0; yy < y1; yy++) { k = (yy * w + cx) * 4; v += Math.abs(px[k] - r) + Math.abs(px[k + 1] - g) + Math.abs(px[k + 2] - b); } return { r: r, g: g, b: b, v: v / n / 3 }; }
      function near(a, b) { return Math.abs(a.r - b.r) + Math.abs(a.g - b.g) + Math.abs(a.b - b.b) < 30; }
      var eL = col(0), eR = col(w - 1);
      if (eL.v > 7 || eR.v > 7 || !near(eL, eR)) return null;
      function run(from, step) { var n = 0, cx = from, cc; while (n < w / 2 - 4) { cc = col(cx); if (cc.v > 7 || !near(cc, from === 0 ? eL : eR)) break; n++; cx += step; } return n; }
      var bL = run(0, 1), bR = run(w - 1, -1), lo = Math.min(bL, bR), hi = Math.max(bL, bR);
      if (hi < w * .07 || lo < 1) return null;
      var b = Math.min(hi, w * .3) / w, cw = 1 - 2 * b;       // parte di larghezza occupata dal video vero
      if (cw * 16 / 9 <= 1.25) return { sq: true, b: b };     // copertina (quasi) quadrata
      return { sq: false, s: Math.min(1.6, 1 / cw) };          // video 4:3 & simili: si ingrandisce
    }
    function apply(img, r) {
      if (!r) return;
      if (!r.sq) { img.classList.add('is-pillar'); img.style.setProperty('--pz', r.s.toFixed(3)); return; }
      var p = img.parentElement; if (!p || img.classList.contains('is-sq')) return;
      img.classList.add('is-sq'); img.style.setProperty('--sqc', (r.b * 100 + .8).toFixed(2) + '%');
      if (!p.querySelector(':scope > .ir-sqbg')) { var bg = document.createElement('span'); bg.className = 'ir-sqbg'; bg.setAttribute('aria-hidden', 'true'); bg.style.backgroundImage = 'url("' + (img.currentSrc || img.src) + '")'; bg.style.backgroundSize = (100 / (1 - 2 * r.b) * 1.08).toFixed(1) + '% auto'; /* 4.26.111: si ingrandisce solo la copertina, le bande grigie dell'anteprima restano fuori */ p.insertBefore(bg, p.firstChild); p.classList.add('ir-has-sqbg'); }
    }
    /* 4.26.149: il risultato si ricorda sul telefono (per ogni video): la misura, che riscarica l'immagine e la legge pixel per pixel,
       si fa una volta sola e non più a ogni pagina; e si fa nei momenti liberi, così lo scorrimento resta fluido. */
    var MEM = {}, memT = 0;
    try { MEM = JSON.parse(localStorage.getItem('ir-tb') || '{}') || {}; } catch (e) { MEM = {}; }
    function vid(src) { var m = /\/vi\/([\w-]{11})\//.exec(src); return m ? m[1] : ''; }
    function remember(v, r) {
      if (!v) return; MEM[v] = r ? (r.sq ? [1, +r.b.toFixed(4)] : [0, +r.s.toFixed(3)]) : 0;
      clearTimeout(memT); memT = setTimeout(function () { try { var k = Object.keys(MEM); if (k.length > 4000) k.slice(0, k.length - 4000).forEach(function (x) { delete MEM[x]; }); localStorage.setItem('ir-tb', JSON.stringify(MEM)); } catch (e) {} }, 1500);
    }
    function fromMem(v) { var x = MEM[v]; if (x === undefined) return undefined; if (!x) return null; return x[0] ? { sq: true, b: x[1] } : { sq: false, s: x[1] }; }
    var idle = window.requestIdleCallback ? function (f) { requestIdleCallback(f, { timeout: 2000 }); } : function (f) { setTimeout(f, 200); };
    function check(img) {
      var src = img.currentSrc || img.src || ''; if (src.indexOf('i.ytimg.com') < 0 || img.getAttribute('data-tb')) return;
      img.setAttribute('data-tb', '1');
      var v = vid(src), mm = fromMem(v);
      if (mm !== undefined) { if (mm) apply(img, mm); return; }
      if (done[src] !== undefined) { if (done[src] !== 0) apply(img, done[src]); return; }
      done[src] = 0;
      idle(function () {
        var t = new Image(); t.crossOrigin = 'anonymous';
        t.onload = function () {
          var r = null; try { r = measure(t); } catch (e) { r = null; }
          done[src] = r || null; remember(v, r); if (r) each('img[src="' + src + '"]', function (im) { apply(im, r); });
        };
        t.onerror = function () { done[src] = null; };
        t.src = src;
      });
    }
    document.addEventListener('load', function (e) { if (e.target && e.target.tagName === 'IMG') check(e.target); }, true);
    return { scan: function () { each('img[src*="i.ytimg.com"]', function (im) { if (im.complete && im.naturalWidth) check(im); }); } };
  })();
  /* 4.26.47: quando tocchi un campo in una finestra, il campo sale sopra la tastiera */
  document.addEventListener('focusin', function (e) {
    var el = e.target; if (!el || !el.matches || !el.matches('.ir-artmodal input, .ir-artmodal textarea')) return;
    setTimeout(function () { try { el.scrollIntoView({ block: 'center', behavior: 'smooth' }); } catch (x) { el.scrollIntoView(); } }, 320);
  });
  /* 4.26.47: Amarcord, gli anni scorrono come dischi; quello al centro è acceso */
  var YearRail = (function () {
    var rail, items, cur = -1, tk = false;
    function centerIdx() { var mid = rail.scrollLeft + rail.clientWidth / 2, best = 0, bd = 1e9; for (var i = 0; i < items.length; i++) { var c = items[i].offsetLeft - rail.offsetLeft + items[i].offsetWidth / 2, d = Math.abs(c - mid); if (d < bd) { bd = d; best = i; } } return best; }
    function paint() { tk = false; var i = centerIdx(); if (i === cur) return; if (items[cur]) items[cur].classList.remove('is-center'); cur = i; items[i].classList.add('is-center');
      var y = +items[i].getAttribute('data-y'); each('.ir-yr-dec', function (b) { var d = +b.getAttribute('data-y'); b.classList.toggle('is-on', y >= d && y < (Math.floor(d / 10) + 1) * 10); }); }
    function to(y, smooth) { for (var i = 0; i < items.length; i++) if (+items[i].getAttribute('data-y') === +y) { var it = items[i], l = it.offsetLeft - rail.offsetLeft + it.offsetWidth / 2 - rail.clientWidth / 2; if (smooth) rail.scrollTo({ left: l, behavior: 'smooth' }); else rail.scrollLeft = l; break; } }
    function init() {
      rail = $('irYrRail'); if (!rail) return; items = [].slice.call(rail.children); cur = -1;
      to(rail.getAttribute('data-start'), false); paint();
      rail.addEventListener('scroll', function () { if (!tk) { tk = true; requestAnimationFrame(paint); } }, { passive: true });
      // 4.26.48: tocchi un disco di lato → va al centro; tocchi quello al centro (o "Entra nel…") → apri l'anno
      rail.addEventListener('click', function (e) {
        var it = e.target.closest('.ir-yr'); if (!it) return;
        e.preventDefault(); e.stopPropagation();
        if (it.classList.contains('is-center') || e.target.closest('.ir-yr-go')) { if (it.href) { IRS.play('click'); goPage(it.href, true); } }
        else to(it.getAttribute('data-y'), true);
      });
      each('.ir-yr-dec', function (b) { b.addEventListener('click', function () { to(b.getAttribute('data-y'), true); }); });
    }
    return { init: init };
  })();
  /* 4.26.54: frecce ai lati (solo computer) per le cassette della Home e per "Compiono gli anni" */
  var Arrows = { init: function () {
    var chev = function (d) { return '<svg viewBox="0 0 24 24" aria-hidden="true"><path d="' + (d < 0 ? 'M15 5l-7 7 7 7' : 'M9 5l7 7-7 7') + '" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"/></svg>'; };
    each('#irRoot .ir-tapes-rail, #irAnniv', function (rail) {
      if (rail._arr) return; rail._arr = 1;
      var w = document.createElement('div'); w.className = 'ir-arr-wrap'; rail.parentNode.insertBefore(w, rail); w.appendChild(rail);
      [-1, 1].forEach(function (d) {
        var b = document.createElement('button'); b.type = 'button'; b.className = 'ir-arr ' + (d < 0 ? 'ir-arr-l' : 'ir-arr-r'); b.setAttribute('aria-label', d < 0 ? 'Indietro' : 'Avanti'); b.setAttribute('data-snd', 'click'); b.innerHTML = chev(d);
        b.addEventListener('click', function () {
          try { rail.dispatchEvent(new Event('wheel')); } catch (e) {}
          var it = rail.querySelector('.ir-tape-wrap, .ir-ann-item'), step = rail.classList.contains('ir-tapes-rail') && it ? it.offsetWidth : Math.max(200, rail.clientWidth * .8);
          rail.scrollBy({ left: d * step, behavior: 'smooth' });
        });
        w.appendChild(b);
      });
    });
  } };
  /* 4.26.51: lista dei brani come Spotify: tocchi la riga e parte il brano, ⋮ apre le azioni (Lo sapevi che, cuore, condividi) */
  document.addEventListener('click', function (e) {
    if (!e.target.closest) return;
    var mb = e.target.closest('[data-more]');
    if (mb) { e.preventDefault(); var c = mb.closest('.ir-card'); if (c) { var on = !c.classList.contains('is-open'); each('.ir-card.is-open', function (x) { x.classList.remove('is-open'); }); c.classList.toggle('is-open', on); } return; }
    var b = e.target.closest('#irRoot .ir-card .ir-body');
    if (b && !e.target.closest('button, a') && window.innerWidth <= 760) { var md = b.closest('.ir-card').querySelector('.ir-media'); if (md) md.click(); }
  });
  /* 4.26.50: nomi su una riga sola nelle schede dei brani (il carattere si rimpicciolisce quanto basta) e nome del sito
     in alto grande fino al pulsante Cerca. Prima si legge tutto, poi si scrive: una sola misura per pagina. */
  /* 4.26.114 (richiesta di Andrea): sul telefono titoli e nomi degli artisti non vanno a capo: se sono troppo lunghi il carattere
     si rimpicciolisce da solo quanto basta (fino a meno della metà; oltre, i puntini). Sul computer resta come prima (puntini). */
  var FIT_SEL = '#irRoot .ir-card .ir-ttl:not(.ir-full), #irRoot .ir-card .ir-artist, #irRoot .ir-feature .ir-ttl, #irRoot .ir-feature .ir-artist, #irModal #irMTitle, #irModal #irMArtist, .ir-artmodal .ir-art-name, #irRoot .ir-art-name';
  var fitMq = window.matchMedia ? window.matchMedia('(max-width: 760px)') : null;
  /* 4.26.149: le schede dei brani si sistemano solo quando stanno per comparire sullo schermo (prima si misuravano tutte
     insieme, anche 500, a ogni cambio di pagina: il telefono si bloccava per un attimo). */
  var FIT_CARD = '.ir-ttl:not(.ir-full), .ir-artist';
  var FIT_NC = '#irRoot .ir-feature .ir-ttl, #irRoot .ir-feature .ir-artist, #irModal #irMTitle, #irModal #irMArtist, .ir-artmodal .ir-art-name, #irRoot .ir-art-name';
  var fitIO = null;
  function fitEls(els) {
    els.forEach(function (el) {
      if (el.getAttribute('data-fs0') === null) el.setAttribute('data-fs0', el.style.getPropertyValue('font-size') + '|' + el.style.getPropertyPriority('font-size'));
      var o = el.getAttribute('data-fs0').split('|'); if (o[0]) el.style.setProperty('font-size', o[0], o[1]); else el.style.removeProperty('font-size');
    });
    if (!fitMq || !fitMq.matches) return;
    var m = els.map(function (el) { return el.clientWidth ? { el: el, fs: parseFloat(getComputedStyle(el).fontSize) || 16, w: el.clientWidth, sw: el.scrollWidth } : null; });
    m.forEach(function (x) { if (x && x.sw > x.w + 1) x.el.style.setProperty('font-size', Math.max(10, x.fs * .45, Math.floor(x.fs * (x.w - 2) / x.sw * 2) / 2) + 'px', 'important'); });
  }
  function fitCards(force) {
    fitEls([].slice.call(document.querySelectorAll(FIT_NC)));
    var cards = [].slice.call(document.querySelectorAll('#irRoot .ir-card'));
    if (force === true) cards.forEach(function (c) { c._fit = 0; });
    if (!window.IntersectionObserver) { fitEls([].slice.call(document.querySelectorAll('#irRoot .ir-card .ir-ttl:not(.ir-full), #irRoot .ir-card .ir-artist'))); return; }
    if (!fitIO) fitIO = new IntersectionObserver(function (en) {
      var els = [];
      en.forEach(function (x) { if (!x.isIntersecting) return; fitIO.unobserve(x.target); x.target._fit = 1; els.push.apply(els, [].slice.call(x.target.querySelectorAll(FIT_CARD))); });
      if (els.length) fitEls(els);
    }, { rootMargin: '600px 0px' });
    fitIO.disconnect(); cards.forEach(function (c) { if (!c._fit) fitIO.observe(c); });
  }
  if (window.MutationObserver) { // liste, finestre e biografie che arrivano dopo
    var fitT = 0;
    new MutationObserver(function (ms) {
      if (!fitMq || !fitMq.matches) return;
      for (var i = 0; i < ms.length; i++) { var mm = ms[i], tg = mm.target; var hit = tg.nodeType === 1 && tg.closest && tg.closest(FIT_SEL);
        if (!hit) for (var j = 0; j < mm.addedNodes.length; j++) { var n = mm.addedNodes[j]; if (n.nodeType === 1 && (n.matches(FIT_SEL) || n.querySelector(FIT_SEL))) { hit = true; break; } }
        if (hit) { clearTimeout(fitT); fitT = setTimeout(fitCards, 80); return; } }
    }).observe(document.body, { childList: true, subtree: true });
  }
  function fitBrand() {
    var b = document.querySelector('#irTopbar .ir-brand'); if (!b) return;
    b.style.removeProperty('font-size');
    var rg = document.createRange(); rg.selectNodeContents(b);
    var w = b.clientWidth, sw = rg.getBoundingClientRect().width, fs = parseFloat(getComputedStyle(b).fontSize) || 18;
    if (!w || !sw) return;
    var nf = Math.min(window.innerWidth > 760 ? 34 : 30, Math.floor(fs * (w - 4) / sw * 2) / 2);
    if (Math.abs(nf - fs) > .4) b.style.setProperty('font-size', nf + 'px', 'important');
  }
  var fitW = window.innerWidth; // 4.26.149: sul telefono la barra degli indirizzi che compare e sparisce mentre scorri non conta: si rifà solo se cambia la larghezza
  window.addEventListener('resize', function () { if (window.innerWidth === fitW) return; fitW = window.innerWidth; clearTimeout(fitCards._t); fitCards._t = setTimeout(function () { fitCards(true); fitBrand(); }, 150); }, { passive: true });
  if (document.fonts && document.fonts.ready) document.fonts.ready.then(function () { fitCards(true); fitBrand(); });
  /* 4.26.199: si arriva dalla Home su una voce precisa (#diz-…): la scheda resta in vista anche mentre le foto sopra si caricano, finché non tocchi lo schermo */
  function dizGoto() {
    var id = location.hash.slice(1), el = /^diz-/.test(id) && $('irDzList') ? $(id) : null; if (!el) return;
    var stop = false, end = Date.now() + 3000, off = function () { stop = true; }, evs = ['touchstart', 'wheel', 'keydown', 'mousedown'];
    evs.forEach(function (ev) { window.addEventListener(ev, off, { passive: true, once: true }); });
    el.classList.add('is-here');
    (function hold() {
      if (stop || !document.body.contains(el) || Date.now() > end) { evs.forEach(function (ev) { window.removeEventListener(ev, off); }); return; }
      var want = parseFloat(getComputedStyle(el).scrollMarginTop) || 90, d = el.getBoundingClientRect().top - want;
      if (Math.abs(d) > 4) window.scrollBy({ top: d, behavior: 'instant' });
      setTimeout(hold, 120);
    })();
  }
  /* 4.26.168: dizionario, pulsanti dei decenni */
  function initDiz() {
    dizGoto();
    /* 4.26.180: il racconto "C'era un tempo" in una finestra */
    var sb = $('irDzStBtn'), st = $('irDzStory');
    if (sb && st && !sb._ir) {
      sb._ir = 1; var last = null;
      var shut = function () { if (st.hidden) return; st.hidden = true; document.documentElement.style.overflow = ''; if (last && document.body.contains(last)) last.focus({ preventScroll: true }); };
      sb.addEventListener('click', function () { last = sb; st.hidden = false; document.documentElement.style.overflow = 'hidden'; var bd = st.querySelector('.ir-win-body'); if (bd) bd.scrollTop = 0; try { IRS.play('open'); } catch (e) {} setTimeout(function () { try { st.querySelector('.ir-win-x').focus({ preventScroll: true }); } catch (e) {} }, 50); });
      st.addEventListener('click', function (e) { if (e.target.closest('[data-close]')) { try { IRS.play('close'); } catch (er) {} shut(); } });
      document.addEventListener('keydown', function (e) { if (!st.hidden && e.key === 'Escape') shut(); });
    }
    /* 4.26.177 (Andrea): tocchi una generazione e restano solo le sue parole; ritocchi e tornano tutte.
       4.26.202: in più i temi (TV, cinema, sport…): generazione e tema si sommano; ?tema=tv nell'indirizzo lo accende all'apertura */
    var gb = document.querySelector('#irRoot .ir-dz-gens'), tb = $('irDzTemi'), list = $('irDzList');
    if (list && !list._ir) {
      list._ir = 1;
      var F = { g: '', t: '' };
      var apply = function () {
        var n = 0;
        each('#irRoot .ir-dz-gens li', function (x) { var s = !!F.g && x.getAttribute('data-dzg') === F.g; x.classList.toggle('is-on', s); x.setAttribute('aria-pressed', s ? 'true' : 'false'); });
        each('#irDzTemi button', function (x) { var s = x.getAttribute('data-dzt') === F.t; /* 4.26.211: «Tutte» (data-dzt vuoto) acceso senza tema */ x.classList.toggle('is-on', s); x.setAttribute('aria-pressed', s ? 'true' : 'false'); });
        each('#irDzList .ir-dz-card', function (c) {
          var ok = (!F.g || (c.getAttribute('data-gen') || '').indexOf(F.g) >= 0) && (!F.t || (' ' + (c.getAttribute('data-tema') || '') + ' ').indexOf(' ' + F.t + ' ') >= 0);
          c.hidden = !ok; if (ok) n++;
        });
        var no = $('irDzNone'); if (no) no.hidden = n > 0;
        /* 4.26.210 (Andrea: "in enciclopop ci sono solo gli attori…"): con un filtro acceso (anche arrivando da una finestra della Home, es. Personaggi)
           una striscia in cima dice cosa si sta vedendo e riporta a tutte le voci con un tocco */
        var fl = $('irDzFilt');
        if (fl) { var nm = [];
          if (F.g) { var gl = document.querySelector('#irRoot .ir-dz-gens li[data-dzg="' + F.g + '"]'); nm.push(gl ? (gl.querySelector('b') || gl).textContent.trim() : F.g); }
          if (F.t) { var tl = document.querySelector('#irDzTemi button[data-dzt="' + F.t + '"]'); nm.push(tl ? tl.textContent.replace(/\s*\d+\s*$/, '').trim() : F.t); }
          fl.hidden = !nm.length; fl.querySelector('span').textContent = 'Stai vedendo solo: ' + nm.join(' + ') + ' (' + n + (n === 1 ? ' voce)' : ' voci)'); }
        try { var u0 = new URL(location.href); if (!F.t && u0.searchParams.has('tema')) { u0.searchParams.delete('tema'); history.replaceState(history.state, '', u0.toString()); } } catch (e) {}
      };
      if ($('irDzAll')) $('irDzAll').addEventListener('click', function () { F.g = F.t = ''; apply(); var tp = $('irDzFilt').getBoundingClientRect().top; if (tp < 0) $('irDzFilt').scrollIntoView({ block: 'start' }); });
      var pickG = function (li) { var g = li.getAttribute('data-dzg'); F.g = F.g === g ? '' : g; apply(); };
      if (gb) {
        gb.addEventListener('click', function (e) { var li = e.target.closest('li[data-dzg]'); if (li) pickG(li); });
        gb.addEventListener('keydown', function (e) { var li = e.target.closest('li[data-dzg]'); if (li && (e.key === 'Enter' || e.key === ' ')) { e.preventDefault(); pickG(li); } });
      }
      if (tb) tb.addEventListener('click', function (e) { var b = e.target.closest('button[data-dzt]'); if (!b) return; var t = b.getAttribute('data-dzt'); F.t = (!t || F.t === t) ? '' : t; apply(); });
      try { var qv = (new URLSearchParams(location.search).get('dzv') || '').replace(/[^A-Za-z0-9_-]/g, ''), hc = /^#diz-/.test(location.hash) ? document.getElementById(location.hash.slice(1)) : null;
        if (qv && hc) { var vb = hc.querySelector('button[data-dzy="' + qv + '"]'); if (vb) setTimeout(function () { var sl = vb.closest('.ir-dz-scl'); if (sl) scOpen(sl, true); vb.click(); }, 300); } } catch (e) {}
      try { var qt = new URLSearchParams(location.search).get('tema'); if (qt && tb && tb.querySelector('button[data-dzt="' + qt.replace(/[^a-z]/g, '') + '"]') && !/^#diz-/.test(location.hash)) { F.t = qt.replace(/[^a-z]/g, ''); apply(); } } catch (e) {}
      /* 4.26.202: "Voci collegate": porta alla scheda e la illumina; se un filtro la nasconde, i filtri si spengono */
      /* 4.26.209: le scene si aprono e si chiudono con un pulsante; chiudendo, il video della scena si ferma */
      function scOpen(sl, on) { var w = sl.closest('.ir-dz-scene'), b = w && w.querySelector('.ir-dz-scbtn'); sl.hidden = !on; if (b) b.setAttribute('aria-expanded', on ? 'true' : 'false'); if (w) w.classList.toggle('is-open', on);
        if (!on) { each('#' + sl.id + ' .ir-dz-vid', function (v) { v.remove(); }); each('#' + sl.id + ' button[data-dzy].is-on', function (x) { x.classList.remove('is-on'); }); if (b && b.getBoundingClientRect().top < 0) b.scrollIntoView({ block: 'center' }); } }
      list.addEventListener('click', function (e) {
        var so = e.target.closest('.ir-dz-scbtn, .ir-dz-scx');
        if (so) { var sw = so.closest('.ir-dz-scene'), sl2 = sw && sw.querySelector('.ir-dz-scl'); if (sl2) scOpen(sl2, so.classList.contains('ir-dz-scbtn') ? sl2.hidden : false); return; }
        /* 4.26.204: sigla o scena: il video parte dentro la scheda, la musica del sito va in pausa.
           4.26.205: i pulsanti sono più d'uno (sigla, scene, voci collegate): il video si apre sopra i pulsanti e si cambia toccandone un altro */
        /* 4.26.206: Condividi la scheda, la sigla o la scena: chi apre il link arriva su quella scheda e il video si apre */
        var sh = e.target.closest('button[data-dzsh]');
        if (sh) {
          var sc = sh.closest('.ir-dz-card'); if (!sc) return;
          var u = new URL(location.href); u.hash = ''; u.search = ''; var vy = sh.getAttribute('data-dzsh');
          if (vy) u.searchParams.set('dzv', vy);
          sendLink('«' + sh.getAttribute('data-dzst') + '» sull’Enciclopop di Infinite Rhythms:', u.toString() + '#' + sc.id, 'Infinite Rhythms');
          return;
        }
        var pl = e.target.closest('button[data-dzy]');
        if (pl) {
          var id = pl.getAttribute('data-dzy'), card = pl.closest('.ir-dz-card'); if (!/^[A-Za-z0-9_-]{11}$/.test(id) || !card) return;
          try { P.pause(); } catch (er) {}
          var acts = pl.closest('.ir-dz-acts') || pl.parentNode, box = acts.previousElementSibling;
          each('#' + card.id + ' .ir-dz-vid', function (v) { if (v !== box) v.remove(); }); // un video alla volta
          if (!box || !box.classList.contains('ir-dz-vid')) { box = document.createElement('div'); box.className = 'ir-dz-vid is-on'; acts.parentNode.insertBefore(box, acts); }
          each('#' + card.id + ' button[data-dzy]', function (b) { b.classList.toggle('is-on', b === pl); });
          box.innerHTML = '<iframe src="https://www.youtube-nocookie.com/embed/' + id + '?autoplay=1&playsinline=1&rel=0&modestbranding=1&fs=1" title="Video" allow="autoplay; encrypted-media; picture-in-picture; fullscreen" allowfullscreen referrerpolicy="strict-origin-when-cross-origin"></iframe>';
          return;
        }
        var a = e.target.closest('a[data-dzv]'); if (!a) return;
        var el = document.getElementById(a.getAttribute('href').slice(1)); if (!el) return;
        e.preventDefault();
        if (el.hidden) { F.g = F.t = ''; apply(); }
        each('#irDzList .ir-dz-card.is-here', function (c) { c.classList.remove('is-here'); });
        try { history.replaceState(history.state, '', '#' + el.id); } catch (er) {}
        dizGoto();
      });
    }
    var box = $('irDzChips'); if (!box || box._ir) return; box._ir = 1;
    box.addEventListener('click', function (e) {
      var b = e.target.closest('button[data-dz]'); if (!b) return;
      var d = b.getAttribute('data-dz'), n = 0;
      each('#irDzChips button', function (x) { var on = x === b; x.classList.toggle('is-on', on); x.setAttribute('aria-pressed', on ? 'true' : 'false'); });
      each('#irDzList .ir-dz-card', function (c) { var ok = !d || (' ' + (c.getAttribute('data-dec') || '') + ' ').indexOf(' ' + d + ' ') >= 0; c.hidden = !ok; if (ok) n++; });
      var no = $('irDzNone'); if (no) no.hidden = n > 0;
    });
  }
  /* 4.26.196: gioco "Fuga dagli anni '80": il suo file si carica solo quando si apre la pagina del gioco */
  var Fuga = (function () {
    function start() {
      if (D.mode !== 'fuga' || !window.IRFuga || !$('irFuga')) return;
      window.IRFuga.start($('irFuga'), D.fuga, tracks, {
        play: function (t) { P.setQueue([t].concat(tracks.filter(function (x) { return x !== t; })), false); P.play(t); },
        busy: function () { return P.active(); },
        send: sendLink
      });
    }
    return { init: function () {
      if (window.IRFuga) window.IRFuga.stop();
      if (D.mode !== 'fuga') return;
      if (window.IRFuga) return start();
      var s = document.createElement('script'); s.src = D.fuga.js; s.onload = start; document.head.appendChild(s);
    } };
  })();
  /* 4.26.232: gioco "Quanti ne hai usati": come gli altri, il file si carica solo nella sua pagina */
  var Usati = (function () {
    function start() {
      if (D.mode !== 'usati' || !window.IRUsati || !$('irUsati')) return;
      window.IRUsati.start($('irUsati'), D.usati, tracks, {
        play: function (t, list) { P.setQueue(list && list.length ? list : [t], false); P.play(t); },
        send: sendLink
      });
    }
    return { init: function () {
      if (window.IRUsati) window.IRUsati.stop();
      if (D.mode !== 'usati') return;
      if (window.IRUsati) return start();
      var s = document.createElement('script'); s.src = D.usati.js; s.onload = start; document.head.appendChild(s);
    } };
  })();
  /* 4.26.218: gioco "La festa in garage": come la Fuga, il file si carica solo nella sua pagina. A fine partita la scaletta si ascolta nel lettore */
  var Festa = (function () {
    function start() {
      if (D.mode !== 'festa' || !window.IRFesta || !$('irFesta')) return;
      window.IRFesta.start($('irFesta'), D.festa, tracks, {
        play: function (t, list) { P.setQueue(list && list.length ? list : [t], false); P.play(t); },
        quiet: function () { P.pause(); }, // il lettore del sito si mette in pausa: alla festa suona il proiettore
        allowed: function () { return Consent.ok(); }, ask: function (f) { Consent.ask(f); },
        send: sendLink,
        /* 4.26.219: il proiettore della festa: un lettore di YouTube suo, creato solo dopo il consenso */
        tv: function (box, id, ev) {
          function make() { if (box.isConnected) ev.made(new YT.Player(box.firstChild, { host: 'https://www.youtube-nocookie.com', width: '100%', height: '100%', videoId: id, playerVars: { autoplay: 0, rel: 0, playsinline: 1, fs: 0 }, events: { onReady: ev.ready, onStateChange: function (e) { ev.state(e.data); }, onError: ev.error } })); }
          if (window.YT && window.YT.Player) return make();
          var prev = window.onYouTubeIframeAPIReady; window.onYouTubeIframeAPIReady = function () { if (typeof prev === 'function') prev(); make(); };
          if (!document.querySelector('script[src*="youtube.com/iframe_api"]')) { var s = document.createElement('script'); s.src = 'https://www.youtube.com/iframe_api'; s.onerror = function () { s.remove(); ev.error(); }; document.head.appendChild(s); }
        }
      });
    }
    return { init: function () {
      if (window.IRFesta) window.IRFesta.stop();
      if (D.mode !== 'festa') return;
      if (window.IRFesta) return start();
      var s = document.createElement('script'); s.src = D.festa.js; s.onload = start; document.head.appendChild(s);
    } };
  })();
  function initPage() {
    fitRoot();
    each('body > .ir-artmodal', function (x) { x.remove(); }); openModal = null; document.documentElement.classList.remove('ir-menu-open'); // finestre della pagina precedente
    onScroll();
    // 4.26.68: ogni pezzo parte da solo: se uno si blocca, gli altri (e i pulsanti della Home) funzionano lo stesso
    var safe = function (fn) { try { fn(); } catch (err) { if (window.console) console.warn('Infinite Rhythms:', err); } };
    safe(function () { each('[data-like]', function (b) { Likes.paintBtn(b); }); var pc = P.current && P.current(); if (pc && pc.id) Likes.paint(pc.id); }); // 4.26.149: un solo giro su tutti i cuori (prima un giro della pagina per ogni brano)
    safe(stickStrip); safe(initTopbar); safe(initEQ); safe(counter); safe(mountPanels);
    if (D.mode === 'chart') { safe(initChart); safe(openShared); safe(function () { Dedica.show(); }); }
    if (typeof App !== 'undefined') safe(function () { App.pageView(); });
    if (D.mode === 'home') { safe(initHome); safe(placeOnAir); }
    safe(function () { centerCab(); setTimeout(centerCab, 400); if (document.fonts && document.fonts.ready) document.fonts.ready.then(centerCab); });
    YearRail.init(); initDiz(); setTimeout(Arrows.init, 50); setTimeout(Thumbs.scan, 60); setTimeout(function () { fitBrand(); fitCards(); }, 80);
    if (D.mode === 'anno') { initYear(); Dedica.show(); }
    P.mark();
    Reveal.init();
    Brand.init();
    Warm.init();
    setBB();
    SecNum.init();
    CsStory.init();
    Game.stop(); if (D.mode === 'giochi') Game.init();
    safe(Fuga.init); safe(Festa.init); safe(Usati.init);
    if (D.mode === 'home') Champs.init();
    if (D.mode === 'home') TapeRail.init();
    pageColor();
  }
  /* se la pagina arriva da una vecchia memoria (cache), la ricarica una volta con la versione nuova */
  function freshCheck() {
    if (!D.verurl || !window.fetch) return;
    fetch(D.verurl + '&t=' + Date.now(), { cache: 'no-store', credentials: 'same-origin' }).then(function (r) { return r.json(); }).then(function (r) {
      if (!r || !r.v || r.v === D.ver) return;
      var k = 'ir-fresh-' + r.v; try { if (sessionStorage.getItem(k)) return; sessionStorage.setItem(k, '1'); } catch (e) { return; }
      var q = location.search.replace(/([?&])irv=[^&]*&?/, '$1').replace(/[?&]$/, '');
      location.replace(location.pathname + q + (q ? '&' : '?') + 'irv=' + encodeURIComponent(r.v) + location.hash);
    }).catch(function () {});
  }
  /* grafica Cameretta: voci del menu "magnetiche" — la cassetta segue un poco il dito o il mouse (solo con il mouse, e mai se il sistema chiede meno movimento) */
  (function () {
    var mq = window.matchMedia ? window.matchMedia('(hover: hover) and (pointer: fine) and (prefers-reduced-motion: no-preference)') : null;
    var sel = '.ir-cam .ir-nav a, .ir-menu-in a, .ir-cam .ir-line, .ir-cam .ir-tape-wrap';
    var last = null;
    function reset(el) { if (el) { el.style.removeProperty('--mx'); el.style.removeProperty('--my'); } }
    document.addEventListener('pointermove', function (e) {
      if (!mq || !mq.matches || !document.querySelector('.ir-cam')) return;
      var el = e.target.closest ? e.target.closest(sel) : null;
      if (el !== last) { reset(last); last = el; }
      if (!el) return;
      var r = el.getBoundingClientRect();
      el.style.setProperty('--mx', (((e.clientX - r.left) / r.width) * 2 - 1).toFixed(3));
      el.style.setProperty('--my', (((e.clientY - r.top) / r.height) * 2 - 1).toFixed(3));
    }, { passive: true });
    document.addEventListener('pointerleave', function () { reset(last); last = null; });
  })();
  /* 4.26.119: "Ascolta in auto": a ogni tocco 50 brani a caso della cassetta (YouTube ne accetta al massimo 50) */
  document.addEventListener('click', function (e) {
    var a = e.target.closest ? e.target.closest('.ir-auto-link') : null;
    if (!a) return;
    var ids = (a.getAttribute('data-ids') || '').split(',').filter(Boolean);
    if (ids.length < 2) return;
    for (var i = ids.length - 1; i > 0; i--) { var j = Math.floor(Math.random() * (i + 1)), t = ids[i]; ids[i] = ids[j]; ids[j] = t; }
    a.href = 'https://www.youtube.com/watch_videos?video_ids=' + ids.slice(0, 50).join(',');
  }, true);
  function boot() { setData(window.IR_DATA); initPage(); Consent.init(); App.init(); setTimeout(freshCheck, 1500); }
  if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', boot); else boot();

})();
