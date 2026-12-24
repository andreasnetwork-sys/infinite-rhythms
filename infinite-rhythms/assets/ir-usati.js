/* =====================================================================
   QUANTI NE HAI USATI — il gioco (caricato da ir.js solo in ?gioco=usati)
   Cinque livelli: 6 oggetti da segnare ("Mai" / "Io sì!") con 6 domande a sorpresa in mezzo (4 scritte, 1 con la foto, 1 su una canzone). Solo le domande danno punti.
   Alla fine: profilo, immagine da condividere (disegnata qui, in un canvas) e classifica.
   Tutto vive in uno Shadow DOM: gli stili del sito non toccano il gioco e viceversa.
   Ordine: aspetto → utilità → suoni → partita → immagine → pagine.
   ===================================================================== */
window.IRUsati = (function () {
  'use strict';
  var C, host, root, box, api, songs = [], S = null, G = null, cleanup = [], perc = {}, pics = {};
  var LS = 'irUsati2', SEEN = 'irUsatiQ', TOP = 'irUsatiTop';
  var SEC = [20, 18, 16, 14, 12]; // secondi per rispondere, livello per livello
  var FLOW = 'ooqoqoqoqoqq'; // ordine dentro un livello: o = oggetto, q = domanda
  /* le pareti dei cinque livelli: colore di fondo, disegno della carta da parati, mensola (chiaro, scuro) */
  function svg(w, h, s) { return "url(\"data:image/svg+xml," + encodeURIComponent('<svg xmlns="http://www.w3.org/2000/svg" width="' + w + '" height="' + h + '">' + s + '</svg>') + "\")"; }
  var WALL = [
    { c: '#d9862f', w: 96, h: 96, s: '<rect width="96" height="96" fill="#d98a35"/><g fill="#8a3a1c"><circle cx="48" cy="48" r="40"/><circle r="40"/><circle cx="96" r="40"/><circle cy="96" r="40"/><circle cx="96" cy="96" r="40"/></g><g fill="#e9b04a"><circle cx="48" cy="48" r="29"/><circle r="29"/><circle cx="96" r="29"/><circle cy="96" r="29"/><circle cx="96" cy="96" r="29"/></g><g fill="#b9531f"><circle cx="48" cy="48" r="16"/><circle r="16"/><circle cx="96" r="16"/><circle cy="96" r="16"/><circle cx="96" cy="96" r="16"/></g>', a: '#8b5a34', b: '#4e2d17' },
    { c: '#2b4c86', w: 150, h: 150, s: '<rect width="150" height="150" fill="#2f5590"/><path d="M12 30l22-18 4 28z" fill="#f2c230"/><path d="M92 20q8-12 16 0t16 0 16 0" fill="none" stroke="#ff6f91" stroke-width="6" stroke-linecap="round"/><circle cx="72" cy="72" r="13" fill="none" stroke="#6fd3c7" stroke-width="6"/><path d="M112 84h22v22h-22z" fill="#ff8a3d" transform="rotate(18 123 95)"/><path d="M14 112l12 12M26 112l-12 12" stroke="#fff" stroke-width="5" stroke-linecap="round"/><path d="M60 132q7-11 14 0t14 0" fill="none" stroke="#f2c230" stroke-width="5" stroke-linecap="round"/>', a: '#e9e3d6', b: '#a79f8e' },
    { c: '#e9e4d2', w: 144, h: 144, s: '<rect width="144" height="144" fill="#efead9"/><path d="M0 .5h144M0 24.500h144M0 48.500h144M0 72.500h144M0 96.500h144M0 120.500h144M.5 0v144M24.500 0v144M48.500 0v144M72.500 0v144M96.500 0v144M120.500 0v144" stroke="#9db9cf" stroke-width="1.6"/>', a: '#a5743f', b: '#6a4320' },
    { c: '#1f6b5e', w: 80, h: 80, s: '<rect width="80" height="80" fill="#efe3c4"/><path d="M0 0h40v40H0zM40 40h40v40H40z" fill="#2b7a6b"/><path d="M0 0h80M0 40h80M0 80h80M0 0v80M40 0v80M80 0v80" stroke="#1a4d44" stroke-width="2"/><path d="M3 4h34M43 44h34" stroke="#fff" stroke-opacity=".22" stroke-width="3"/>', a: '#b7babd', b: '#63686d' },
    { c: '#f0b35b', w: 120, h: 60, s: '<rect width="120" height="60" fill="#f3c06d"/><path d="M0 14q30-16 60 0t60 0v12q-30 16-60 0t-60 0z" fill="#e4703a"/><path d="M0 34q30-16 60 0t60 0v10q-30 16-60 0t-60 0z" fill="#23808b"/>', a: '#8b5a34', b: '#4e2d17' }
  ];

  /* ---------- aspetto ---------- */
  var CSS_TXT = [
    ':host{display:block;color:#f4f1ea;font-family:var(--ir-body,system-ui,sans-serif);text-align:left;-webkit-text-size-adjust:100%}*{box-sizing:border-box;margin:0;padding:0}[hidden]{display:none!important}',
    'button,input{font:inherit;color:inherit}button{cursor:pointer;touch-action:manipulation;-webkit-tap-highlight-color:transparent;background:none;border:0}:focus-visible{outline:3px solid #ffd58a;outline-offset:2px}img{max-width:100%;display:block}a{color:#e9b48a}ol{list-style:none}',
    'h2,h3{font-family:var(--cam-display,Georgia,serif);font-weight:700;letter-spacing:-.01em;line-height:1.08}em{font-style:normal;color:#e9b48a}',
    '.btn,.line{display:inline-flex;align-items:center;justify-content:center;min-height:48px;padding:0 20px;border-radius:7px;border:1px solid #8c4f26;background:linear-gradient(#262220,#151312);color:#f4e4d4;text-transform:uppercase;letter-spacing:.07em;font-size:14px;font-weight:700;box-shadow:inset 0 1px 0 rgba(255,235,215,.12),0 3px 0 #0a0908;text-decoration:none}.btn:active,.line:active{transform:translateY(2px)}.btn{background:linear-gradient(#e8792f,#c25a1a);border-color:#f0a060;color:#190c04}.btn:disabled{opacity:.55}.line{border-color:#4a403a;color:#cfc6ba}',
    /* partita */
    '.game{position:relative;height:min(720px,calc(100vh - 150px));min-height:500px;max-width:900px;margin:0 auto;border:1px solid #33291f;border-radius:14px;overflow:hidden;background:#17110d;color:inherit;display:flex;flex-direction:column;user-select:none;-webkit-user-select:none}',
    '.hud{flex:none;display:flex;align-items:center;gap:12px;height:54px;padding:0 4px 0 14px;background:#1b1512}.hud small{display:block;font-size:12.500px;color:#b9b1a5;line-height:1.15}.hud small:first-letter{text-transform:uppercase}.hud b{font-size:19px;line-height:1.1;font-variant-numeric:tabular-nums}.hud .nm{flex:1;min-width:0}.hud .nm b{display:block;font-size:16px;white-space:nowrap;overflow:hidden;text-overflow:ellipsis}.hud .n{text-align:right;white-space:nowrap}.ic{width:44px;height:44px;flex:none;display:grid;place-items:center;border-radius:8px}.ic svg{width:22px;height:22px;stroke:#e9dccb;fill:none;stroke-width:2;stroke-linecap:round;stroke-linejoin:round}.ic.sure{background:#a8381f}.ic.off{opacity:.5}',
    '.dots{flex:none;display:flex;gap:4px;padding:0 14px 9px;background:#1b1512}.dots i{flex:1;height:5px;border-radius:3px;background:#3a2f28}.dots i.on{background:#e8792f}.dots i.q{flex:.55}.dots i.g{background:#5fae6a}.dots i.b{background:#b7503a}',
    '.room{position:relative;flex:1;min-height:0;background-position:50% 0;overflow:hidden}.room:before{content:"";position:absolute;inset:0;background:radial-gradient(90% 70% at 50% 38%,rgba(255,240,205,.28),rgba(20,8,2,.42))}',
    '.shelf{position:absolute;left:0;right:0;bottom:0;height:30px;background:linear-gradient(var(--a),var(--a) 34%,var(--b) 36%,var(--b));box-shadow:0 -1px 0 rgba(255,255,255,.35)}.ob{position:absolute;left:0;right:0;bottom:24px;top:18px;display:flex;align-items:flex-end;justify-content:center}.ob img{max-width:min(82%,520px);max-height:100%;width:auto;height:auto;filter:drop-shadow(0 7px 5px rgba(20,8,2,.55));will-change:transform}.ob.flat img{max-width:min(74%,440px)}',
    '.ob.in img{animation:put .38s cubic-bezier(.2,.9,.3,1.200) both}.ob.si img{animation:si .42s ease-in both}.ob.no img{animation:no .42s ease-in both}@keyframes put{0%{transform:translateY(-46px);opacity:0}70%{opacity:1}100%{transform:none}}@keyframes si{30%{transform:translateY(-16px) rotate(-2deg)}100%{transform:translateX(130%) rotate(9deg)}}@keyframes no{100%{transform:translateX(-130%) rotate(-7deg);filter:grayscale(1) brightness(.5)}}',
    '.pan{flex:none;padding:15px 16px 18px;background:#f3e8cf;color:#26170e;text-align:center;box-shadow:0 -8px 20px rgba(0,0,0,.35);position:relative;z-index:2}.pan .fr{font-family:var(--cam-display,Georgia,serif);font-weight:700;font-size:clamp(21px,5.700vw,28px);line-height:1.18;min-height:2.360em;display:flex;align-items:center;justify-content:center;text-wrap:balance}.two{display:grid;grid-template-columns:1fr 1fr;gap:12px;margin-top:13px;max-width:520px;margin-left:auto;margin-right:auto}.two button{min-height:62px;border-radius:12px;font-size:21px;font-weight:800;box-shadow:0 4px 0 rgba(0,0,0,.32)}.two button:active{transform:translateY(3px);box-shadow:0 1px 0 rgba(0,0,0,.32)}.b0{background:#5b4a3f;color:#fff3e2}.b1{background:#d8571c;color:#fff}.pc{min-height:20px;margin-top:11px;font-size:14px;line-height:1.35;color:#6a5342}',
    /* domanda */
    '.quiz{position:relative;z-index:2;height:100%;display:flex;flex-direction:column;justify-content:center;padding:14px;gap:12px;overflow:auto}.qc{width:100%;max-width:560px;margin:auto;background:#f3e8cf;color:#26170e;border-radius:14px;padding:16px 16px 18px;box-shadow:0 14px 34px rgba(20,8,2,.55);animation:qi .3s ease-out both}@keyframes qi{from{transform:translateY(26px) rotate(-1.500deg);opacity:0}}.qc .k{display:inline-block;background:#1f7a78;color:#fff;font-weight:800;font-size:14px;border-radius:99px;padding:5px 14px}.qc p.d{font-family:var(--cam-display,Georgia,serif);font-weight:700;font-size:clamp(21px,5.600vw,27px);line-height:1.2;margin:12px 0 12px;text-wrap:balance}.qh{text-align:center}',
    '.tm{height:8px;border-radius:4px;background:#d8c8a6;overflow:hidden;margin-bottom:12px}.tm i{display:block;height:100%;background:#d8571c;transform-origin:0 50%}.an{display:grid;gap:9px}.an button{min-height:54px;padding:8px 14px;border-radius:10px;background:#fffaf0;border:2px solid #b99f78;font-size:17px;font-weight:700;line-height:1.25;color:#26170e;text-align:left}.an button.ok{background:#2f8a4a;border-color:#2f8a4a;color:#fff}.an button.ko{background:#b23a22;border-color:#b23a22;color:#fff}.an button.dim{opacity:.45}.say{min-height:50px;margin-top:12px;display:flex;align-items:center;justify-content:space-between;gap:12px;font-weight:800;font-size:18px}.say .btn{min-height:50px;box-shadow:0 3px 0 rgba(0,0,0,.35)}.say.y span{color:#1f6f38}.say.n span{color:#a3301a}',
    '@media(min-width:561px){.an{grid-template-columns:1fr 1fr}}',
    /* pagine */
    '.page{max-width:640px;margin:0 auto}.hero{position:relative;border-radius:14px;overflow:hidden;height:clamp(250px,64vw,360px);background-position:50% 0}.hero:before{content:"";position:absolute;inset:0;background:radial-gradient(90% 80% at 50% 40%,rgba(255,240,205,.2),rgba(20,8,2,.5))}.hero .shelf{height:20px}.hero img{position:absolute;bottom:14px;filter:drop-shadow(0 5px 4px rgba(20,8,2,.55))}.ti{font-size:clamp(30px,8.600vw,48px);text-align:center;margin-top:18px}.lead{font-size:17px;line-height:1.5;margin-top:12px;text-align:center}',
    '.how{display:grid;gap:10px;margin-top:18px;counter-reset:h}.how li{counter-increment:h;display:flex;gap:11px;font-size:16px;line-height:1.42}.how li:before{content:counter(h);flex:none;width:25px;height:25px;border-radius:50%;display:grid;place-items:center;font-size:13px;font-weight:800;background:#e8792f;color:#160d07}',
    '.row{display:flex;gap:10px;flex-wrap:wrap;justify-content:center;margin-top:18px}.fine{font-size:14px;line-height:1.45;color:#b3aca0;margin-top:11px;text-align:center}form{margin-top:18px;padding:16px;border:1px solid #3a2c22;border-radius:12px;background:#151210;display:grid;gap:9px}label{font-weight:600;font-size:15px}input{height:50px;width:100%;padding:0 14px;border-radius:7px;border:1px solid #6a4a34;background:#0b0a09;font-size:17px}input::placeholder{color:#8b8479}.err{color:#ff9c86;font-size:14px;line-height:1.35}.err:empty{display:none}',
    '.five{text-align:center;font-size:22px;margin:24px 0 12px}.levs{display:grid;gap:9px}.levs li{display:grid;grid-template-columns:104px minmax(0,1fr);gap:13px;align-items:center;border:1px solid #3a2c22;border-radius:11px;background:#151210;overflow:hidden;padding-right:12px}.levs .pic{position:relative;height:84px;background-size:46px;overflow:hidden}.levs .pic:before{content:"";position:absolute;inset:0;background:rgba(20,8,2,.22)}.levs .pic .shelf{height:9px}.levs .pic img{position:absolute;left:50%;bottom:6px;transform:translateX(-50%);max-width:74%;max-height:66px;filter:drop-shadow(0 2px 2px rgba(20,8,2,.5))}.levs h3{font-size:18px}.levs h3 small{font:700 13px/1 var(--ir-body,sans-serif);color:#e9b48a;display:block;margin-bottom:5px;letter-spacing:0}.levs p{font-size:14px;line-height:1.4;color:#cfc6ba;margin-top:4px}.levs li>div:last-child{padding:9px 0}.levs .ok{border-color:#4f7f52}.levs .now{border-color:#e9b48a}',
    '.open{border:1px solid #3a2c22;border-radius:14px;overflow:hidden;background:#151210}.open .hero{border-radius:0;height:clamp(200px,52vw,290px)}.open>div:last-child{padding:16px;text-align:center}.open h2{font-size:clamp(27px,7.600vw,38px);margin:3px 0 8px}.open p{font-size:16px;line-height:1.5}.open .of{color:#e9b48a;font-weight:700;font-size:15px}',
    '.score{display:grid;grid-template-columns:repeat(3,1fr);margin:16px 0;border:1px solid #3a2c22;border-radius:12px;background:#151210}.score div{padding:12px 6px;text-align:center}.score div+div{border-left:1px solid #3a2c22}.score small{display:block;font-size:13px;color:#b3aca0;line-height:1.2}.score b{display:block;font-size:25px;font-variant-numeric:tabular-nums;margin-top:2px}',
    '.pics{display:block;width:100%;max-width:430px;margin:0 auto;border-radius:12px;aspect-ratio:4/5;background:#d9862f;box-shadow:0 14px 34px rgba(0,0,0,.5)}.verdict{margin-top:14px;font-size:16px;line-height:1.45;text-align:center}',
    '.top,.list{margin-top:24px;padding:16px;border:1px solid #3a2c22;border-radius:12px;background:#151210}.top h3,.list h3{font-size:23px;text-align:center;margin-bottom:8px}.top li{display:flex;align-items:center;gap:10px;padding:9px 4px;border-bottom:1px solid #2a211b;font-variant-numeric:tabular-nums}.top li b{width:24px;color:#e9b48a}.top li span{flex:1;min-width:0;overflow:hidden;text-overflow:ellipsis;white-space:nowrap}.top li small{color:#b3aca0;font-size:14px}.top li i{font-style:normal;font-weight:700;min-width:58px;text-align:right}.top .me{background:#2b1d14}',
    '.list li{display:flex;align-items:center;gap:12px;padding:9px 0;border-top:1px solid #2a211b}.list li img{width:84px;border-radius:5px;flex:none}.list li div{flex:1;min-width:0;line-height:1.3}.list li b{display:block;font-size:15px}.list li span{font-size:14px;color:#bdb5a8}.list .play{flex:none;min-height:44px;padding:0 12px;border-radius:7px;border:1px solid #8c4f26;font-size:14px;font-weight:700;color:#f4e4d4}.cred{margin-top:20px;font-size:13px;color:#b3aca0;line-height:1.6}.cred summary{cursor:pointer;min-height:32px}',
    /* domanda con la foto */
    '.qp{position:relative;height:clamp(150px,31vh,290px);margin:12px 0 0;border-radius:10px;overflow:hidden;background:#2a1c13}.qp img{width:100%;height:100%;object-fit:contain}.qp small{position:absolute;left:0;right:0;bottom:0;padding:4px 8px;background:rgba(20,10,4,.78);color:#f3e8cf;font-size:12px;line-height:1.3;text-align:center}.qp small a{color:inherit}.qc.f p.d{margin:10px 0}.qc.f .an{grid-template-columns:1fr 1fr}.qc.f .an button{font-size:16px;padding:6px 10px}.say img{height:46px;width:82px;object-fit:contain;border-radius:5px;flex:none;background:#2a1c13}.say span{flex:1}',
    '@media(min-width:761px){.qp{height:clamp(130px,19.5vh,260px)}}',
    '@media(max-height:660px){.quiz{padding:8px 12px}.qc{padding:11px 14px 12px}.qc p.d{margin:8px 0 9px}.an{gap:7px}.an button{min-height:48px}.say{margin-top:8px}.qp{height:140px}}',
    /* telefono: durante la partita il gioco prende tutto lo schermo */
    '@media(max-width:760px){.game{position:fixed;inset:0;width:100%;height:100%;min-height:0;max-width:none;max-height:none;margin:0;z-index:9995;border:0;border-radius:0;padding:env(safe-area-inset-top) env(safe-area-inset-right) env(safe-area-inset-bottom) env(safe-area-inset-left)}.row .btn,.row .line{flex:1 1 auto}.ob{top:12px}}',
    '@media(prefers-reduced-motion:reduce){.ob img,.qc{animation-duration:.01s!important}}'
  ].join('');

  /* ---------- utilità ---------- */
  function esc(s) { return String(s == null ? '' : s).replace(/[&<>"']/g, function (c) { return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]; }); }
  function T(k, r) { var s = C.t[k] || ''; for (var a in (r || {})) s = s.split('{' + a + '}').join(r[a]); return s; }
  function TE(k, r) { return esc(T(k, r)).replace(/\*(.+?)\*/g, '<em>$1</em>'); }
  function plain(k, r) { return T(k, r).replace(/\*/g, ''); }
  function q(s) { return root.querySelector(s); }
  function all(s) { return Array.prototype.slice.call(root.querySelectorAll(s)); }
  function mix(a) { a = a.slice(); for (var i = a.length - 1; i > 0; i--) { var j = Math.floor(Math.random() * (i + 1)), t = a[i]; a[i] = a[j]; a[j] = t; } return a; }
  function img(n) { return C.img + n + '.webp?v=' + C.v; }
  function num(n) { return String(n).replace(/\B(?=(\d{3})+(?!\d))/g, '.'); }
  function get(k) { try { return localStorage.getItem(k); } catch (e) { return null; } }
  function put(k, v) { try { if (v == null) localStorage.removeItem(k); else localStorage.setItem(k, v); } catch (e) {} }
  function save() { if (S) put(LS, JSON.stringify(S)); }
  function post(action, d) { var f = new FormData(); f.append('action', action); for (var k in (d || {})) f.append(k, d[k]); return fetch(C.ajax, { method: 'POST', body: f, credentials: 'same-origin' }).then(function (r) { return r.json(); }); }
  function myKey() { var k = get('irFugaKey'); if (!k) { k = ''; var a = new Uint8Array(24); crypto.getRandomValues(a); a.forEach(function (x) { k += ('0' + x.toString(16)).slice(-2); }); put('irFugaKey', k); } return k; } // la stessa chiave della Fuga: un telefono, un giocatore
  function later(fn, ms) { var t = setTimeout(fn, ms); cleanup.push(function () { clearTimeout(t); }); return t; }
  function drop() { cleanup.forEach(function (f) { f(); }); cleanup = []; }
  function phone() { return innerWidth <= 760; }
  /* sul telefono la partita va sopra a tutto (top layer): niente barra o matita del sito davanti al gioco */
  function full() { var g = q('#gm'), on = !!g && phone(); document.documentElement.classList.toggle('ir-gq-fs', on); if (!g || !g.showPopover) return; if (on && !g.hasAttribute('popover')) { g.setAttribute('popover', 'manual'); g.showPopover(); } else if (!on) g.removeAttribute('popover'); }
  function wall(l) { var w = WALL[l]; return 'background-color:' + w.c + ';background-image:' + svg(w.w, w.h, w.s).replace(/"/g, '&quot;') + ';--a:' + w.a + ';--b:' + w.b; }
  function pic(n) { if (!pics[n]) { pics[n] = new Promise(function (ok) { var i = new Image(); i.onload = function () { ok(i); }; i.onerror = function () { delete pics[n]; ok(null); }; i.src = n === '*logo' ? C.logo : img(n); }); } return pics[n]; }
  function warm(l) { (C.obj[l] || []).forEach(pic); }
  function used() { var n = 0; for (var k in S.u) n += S.u[k]; return n; }
  function total() { return S.done.reduce(function (a, d) { return a + d.s; }, 0); }
  function count() { return C.obj.reduce(function (a, o) { return a + o.length; }, 0); }

  /* ---------- suoni (Web Audio, niente file) ---------- */
  var A = (function () {
    var x = null, on = get('irFugaMus') !== 'off';
    function ac() { if (!x) { var K = window.AudioContext || window.webkitAudioContext; if (!K) return null; x = new K(); } if (x.state === 'suspended') x.resume(); return x; }
    function t(f, at, d, v, ty, to) { if (!on || !ac()) return; var o = x.createOscillator(), g = x.createGain(), n = x.currentTime + at; o.type = ty || 'triangle'; o.frequency.setValueAtTime(f, n); if (to) o.frequency.exponentialRampToValueAtTime(to, n + d); g.gain.setValueAtTime(.0001, n); g.gain.linearRampToValueAtTime(v, n + .006); g.gain.exponentialRampToValueAtTime(.0001, n + d); o.connect(g); g.connect(x.destination); o.start(n); o.stop(n + d + .03); }
    return {
      on: function () { return on; }, flip: function () { on = !on; put('irFugaMus', on ? 'on' : 'off'); if (on) t(660, 0, .1, .12); },
      tap: function () { t(420, 0, .05, .1, 'square', 300); }, si: function () { t(523, 0, .12, .16); t(784, .08, .2, .16); }, mai: function () { t(260, 0, .16, .14, 'triangle', 170); },
      ask: function () { t(587, 0, .1, .13); t(587, .13, .1, .13); t(880, .26, .22, .15); }, ok: function () { [523, 659, 784, 1047].forEach(function (f, i) { t(f, i * .075, .22, .15); }); }, bad: function () { t(196, 0, .22, .14, 'sawtooth', 140); t(147, .18, .34, .13, 'sawtooth', 98); },
      win: function () { [523, 523, 659, 784, 659, 784, 1047].forEach(function (f, i) { t(f, i * .11, .26, .15); }); }, tick: function () { t(1200, 0, .03, .05, 'square'); }
    };
  })();

  /* ---------- partita ---------- */
  /* Le domande già viste restano segnate sul telefono anche tra una partita e l'altra: prima escono quelle nuove,
     e quando sono finite tornano per prime quelle viste da più tempo. */
  function hash(x) { var h = 5381; for (var i = 0; i < x.length; i++) h = (h * 33 ^ x.charCodeAt(i)) >>> 0; return h.toString(36); }
  function seen() { var a = null; try { a = JSON.parse(get(SEEN)); } catch (e) {} return Array.isArray(a) ? a : []; }
  function mark(id) { var a = seen().filter(function (x) { return x !== id; }); a.push(id); put(SEEN, JSON.stringify(a.slice(-1500))); }
  function pick(list, n) { var a = seen(); return mix(list).map(function (d) { return [a.indexOf(d.id), d]; }).sort(function (x, y) { return x[0] - y[0]; }).slice(0, n).map(function (x) { return x[1]; }); }
  function text(l) { return C.qs[l].map(function (s) { var p = s.split('|').map(function (x) { return x.trim(); }); return { id: 't' + hash(p[0]), d: p[0], ok: p[1], a: mix(p.slice(1).filter(Boolean)) }; }); }
  var LIKE = [['tv', 'ita', 'donne'], ['musica'], ['storia', 'storiaf'], ['calc', 'sport'], ['usa', 'ita', 'donne']]; // che foto escono, livello per livello
  function photo(l) {
    var all = C.ph.filter(function (p) { return LIKE[l].indexOf(p[1]) > -1; }).map(function (p) { return { id: 'f' + hash(p[0]), p: p }; }), a = seen(), left = all.filter(function (x) { return a.indexOf(x.id) < 0; });
    if (!left.length) all = C.ph.map(function (p) { return { id: 'f' + hash(p[0]), p: p }; }); // viste tutte quelle del livello: si pesca dalle altre
    var x = pick(all, 1)[0]; if (!x) return null; var p = x.p, no = mix((C.pn[p[1]] || C.ph.filter(function (o) { return o[1] === p[1]; }).map(function (o) { return o[0]; })).filter(function (n) { return n !== p[0]; })).slice(0, 3); if (no.length < 3) return null;
    var im = new Image(), d = { id: x.id, d: plain('us_ph_' + p[1]), ok: p[0], a: mix(no.concat(p[0])), im: im, c: p[3], src: p[4] };
    im.referrerPolicy = 'no-referrer'; im.alt = ''; im.onload = function () { d.on = 1; }; im.onerror = function () { d.bad = 1; }; im.src = p[2]; return d;
  }
  function low(x) { return String(x).toLowerCase(); }
  function song() {
    var x = pick(C.so.map(function (o) { return { id: 's' + o[0], o: o }; }), 1)[0]; if (!x) return null; var o = x.o, no = [], y = +o[3];
    if (Math.random() < .6) { // chi canta: altri artisti dello stesso genere e di anni vicini, mai uno che ha inciso lo stesso titolo
      mix(C.so).forEach(function (z) { if (no.length < 3 && z[4] === o[4] && Math.abs(z[3] - y) <= 12 && low(z[1]) !== low(o[1]) && low(z[2]).indexOf(low(o[2])) < 0 && low(o[2]).indexOf(low(z[2])) < 0 && no.indexOf(z[2]) < 0 && !C.so.some(function (k) { return low(k[2]) === low(z[2]) && low(k[1]) === low(o[1]); })) no.push(z[2]); });
      if (no.length === 3) return { id: x.id, d: plain('us_so_who', { titolo: o[1] }), ok: o[2], a: mix(no.concat(o[2])), v: o[0] };
    }
    no = mix([-15, -11, -7, -4, 4, 7, 11, 15]).map(function (k) { return y + k; }).filter(function (k) { return k >= 1958 && k <= 2012; }).slice(0, 3).map(String);
    return { id: x.id, d: plain('us_so_year', { titolo: o[1], artista: o[2] }), ok: String(y), a: no.concat(String(y)).sort(), v: o[0] };
  }
  function quest(l) { // sei domande: quattro scritte, una con la foto e una su una canzone (se mancano, altre scritte); una di scorta se la foto non arriva
    var t = pick(text(l), 7), o = [photo(l), song()].filter(Boolean); G0 = t.pop(); while (o.length < 6 && t.length) o.push(t.pop()); return mix(o);
  }
  var G0 = null;
  function play(l) {
    drop(); var only = !!(S.half && S.half.l === l), ob = mix(C.obj[l]), qs = quest(l), st = [];
    (only ? 'qqqqqq' : FLOW).split('').forEach(function (c) { st.push(c === 'o' ? { o: ob.pop() } : { q: qs.pop() }); });
    G = { l: l, st: st, i: -1, s: 0, r: 0, res: [] }; save();
    box.innerHTML = '<div class="game" id="gm"><div class="hud"><div class="nm"><small>' + TE('us_of', { livello: l + 1 }) + '</small><b>' + TE('us_l' + (l + 1) + '_n') + '</b></div><div class="n"><small>' + TE('us_used') + '</small><b id="hu"></b></div><div class="n"><small>' + TE('us_pts') + '</small><b id="hp"></b></div><div style="display:flex"><button type="button" class="ic' + (A.on() ? '' : ' off') + '" id="mu" aria-label="' + TE('us_mute') + '" aria-pressed="' + A.on() + '"><svg viewBox="0 0 24 24"><path d="M4 9v6h4l5 4V5L8 9zM17 9q2 3 0 6M19.500 6.500q4 5.500 0 11"/></svg></button><button type="button" class="ic" id="x" aria-label="' + TE('us_quit') + '"><svg viewBox="0 0 24 24"><path d="M5 5l14 14M19 5L5 19"/></svg></button></div></div>'
      + '<div class="dots" aria-hidden="true">' + st.map(function (s) { return '<i' + (s.q ? ' class="q"' : '') + '></i>'; }).join('') + '</div><div class="room" id="rm" style="' + wall(l) + '"></div><div class="pan" id="pn" hidden></div></div>';
    q('#mu').onclick = function () { A.flip(); this.classList.toggle('off', !A.on()); this.setAttribute('aria-pressed', A.on()); };
    q('#x').onclick = function () { var b = this; if (b.classList.contains('sure')) { A.tap(); drop(); quit(); return; } b.classList.add('sure'); note(T('us_sure')); later(function () { b.classList.remove('sure'); note(''); }, 3500); };
    full(); hud(); if (!phone()) view(); step();
  }
  function note(s) { var e = q('#pc') || q('#sy span'); if (e) e.textContent = s; }
  function hud() { q('#hu').textContent = used(); q('#hp').textContent = num(total() + G.s); }
  function dot(c) { var d = all('.dots i')[G.i]; if (d) d.classList.add(c); }
  function step() {
    G.i++; var s = G.st[G.i]; if (!s) return finish();
    if (s.o) thing(s.o); else ask(s.q);
  }
  function thing(k) {
    var r = q('#rm'), p = q('#pn'), lock = 0, x0 = null, FL = { stilo: 1, biglie: 1, vhs: 1, c64: 1, f500: 1 };
    r.innerHTML = '<div class="shelf"></div><div class="ob in' + (FL[k] ? ' flat' : '') + '"><img src="' + esc(img(k)) + '" alt="" draggable="false"></div>'; p.hidden = false;
    p.innerHTML = '<p class="fr">' + TE('us_o_' + k) + '</p><div class="two"><button type="button" class="b0">' + TE('us_no') + '</button><button type="button" class="b1">' + TE('us_yes') + '</button></div><p class="pc" id="pc" role="status"></p>';
    function go(v) {
      if (lock) return; lock = 1; S.u[k] = v; if (v) A.si(); else A.mai(); dot('on'); hud(); save();
      var pc = perc[k]; if (pc != null) note(T('us_many', { percento: pc }));
      later(function () { var o = q('.ob'); if (o) o.className = 'ob ' + (v ? 'si' : 'no'); later(step, 330); }, pc != null ? 1100 : 60);
    }
    q('.b0').onclick = function () { go(0); }; q('.b1').onclick = function () { go(1); };
    r.onpointerdown = function (e) { x0 = e.clientX; }; r.onpointerup = function (e) { if (x0 != null && Math.abs(e.clientX - x0) > 60) go(e.clientX > x0 ? 1 : 0); x0 = null; }; // si può anche trascinare: destra sì, sinistra mai
  }
  function ask(d) {
    if (d.im && !d.on) { // il tempo parte solo a foto arrivata; se non arriva in 4 secondi, domanda di scorta
      d.w = d.w || Date.now(); if ((d.bad || Date.now() - d.w > 4000) && G0) { d = G0; G0 = null; } else { q('#pn').hidden = true; q('#rm').innerHTML = ''; later(function () { ask(d); }, 80); return; }
    }
    mark(d.id);
    var r = q('#rm'), lim = SEC[G.l] * 1000, t0 = Date.now(), end = 0, beep = 0; q('#pn').hidden = true; r.onpointerdown = r.onpointerup = null; A.ask();
    r.innerHTML = '<div class="quiz"><div class="qc' + (d.im ? ' f' : '') + '"><div class="qh"><span class="k">' + TE('us_sur') + '</span><p class="d">' + esc(d.d) + '</p></div>' + (d.im ? '<div class="qp"></div>' : '') + '<div class="tm"' + (d.im ? ' style="margin-top:10px"' : '') + '><i id="ti"></i></div><div class="an">' + d.a.map(function (a) { return '<button type="button">' + esc(a) + '</button>'; }).join('') + '</div><div class="say" id="sy" role="status"><span></span></div></div></div>';
    if (d.im) q('.qp').appendChild(d.im);
    var bs = all('.an button'), iv = setInterval(function () { var f = 1 - (Date.now() - t0) / lim, ti = q('#ti'); if (!ti) return clearInterval(iv); ti.style.transform = 'scaleX(' + Math.max(0, f) + ')'; if (f * lim < 4000 && Math.ceil(f * lim / 1000) !== beep && f > 0) { beep = Math.ceil(f * lim / 1000); A.tick(); } if (f <= 0) done(-1); }, 100); cleanup.push(function () { clearInterval(iv); });
    function done(i) {
      if (end) return; end = 1; clearInterval(iv); var ok = i >= 0 && d.a[i] === d.ok, pt = ok ? 100 + Math.round(100 * Math.max(0, 1 - (Date.now() - t0) / lim)) : 0, sy = q('#sy');
      bs.forEach(function (b, n) { b.disabled = true; b.className = d.a[n] === d.ok ? 'ok' : n === i ? 'ko' : 'dim'; }); if (ok) { G.r++; G.s += pt; A.ok(); } else A.bad(); dot(ok ? 'g' : 'b'); hud();
      if (d.im && d.c) q('.qp').insertAdjacentHTML('beforeend', '<small>' + TE('us_photo') + ' ' + (/^https:/.test(d.src) ? '<a href="' + esc(d.src) + '" target="_blank" rel="noopener">' + esc(d.c) + '</a>' : esc(d.c)) + '</small>'); // l'autore si legge dopo la risposta, per non dare indizi
      sy.className = 'say ' + (ok ? 'y' : 'n'); sy.innerHTML = (d.v ? '<img src="https://i.ytimg.com/vi/' + esc(d.v) + '/mqdefault.jpg" alt="">' : '') + '<span>' + (ok ? TE('us_right', { punti: pt }) : TE(i < 0 ? 'us_time' : 'us_wrong')) + '</span><button type="button" class="btn">' + TE('us_next') + '</button>'; var nx = sy.querySelector('button'); nx.onclick = function () { A.tap(); step(); }; nx.focus({ preventScroll: true }); q('.quiz').scrollTop = 9999;
    }
    bs.forEach(function (b, i) { b.onclick = function () { done(i); }; });
  }
  function finish() {
    var g = G; drop(); G = null; document.documentElement.classList.remove('ir-gq-fs');
    if (g.r < 3) { S.half = { l: g.l }; save(); failed(g); view(); return; }
    var d = { l: g.l, s: g.s, r: g.r, u: C.obj[g.l].map(function (k) { return S.u[k] ? 1 : 0; }).join('') }; S.half = null; S.done.push(d); S.q.push(d); S.lv = g.l + 1; if (S.lv > 4) S.over = 1; save(); A.win();
    var r = flush(S); if (S.lv > 4) finale(r); else between(d); view();
  }
  function quit() { G = null; document.documentElement.classList.remove('ir-gq-fs'); if (S.done.length) finale(flush(S)); else { S = null; put(LS, null); intro(); } view(); }

  /* ---------- immagine da condividere: 1080×1350, le cinque mensole con gli oggetti usati a colori e gli altri in ombra ---------- */
  function poster(u, n, prof) {
    var W = 1080, H = 1350, c = document.createElement('canvas'), x = c.getContext('2d'), cs = getComputedStyle(host), ff = (cs.getPropertyValue('--cam-display') || '').trim() || 'Georgia, serif'; c.width = W; c.height = H;
    var bg = new Promise(function (ok) { var i = new Image(); i.onload = function () { ok(i); }; i.onerror = function () { ok(null); }; i.src = svg(WALL[0].w, WALL[0].h, WALL[0].s).slice(5, -2); });
    function fit(t, y, size, max, col, st) { do { x.font = '700 ' + size + 'px ' + ff; size -= 2; } while (x.measureText(t).width > max && size > 20); if (st) { x.lineWidth = 14; x.lineJoin = 'round'; x.strokeStyle = st; x.strokeText(t, W / 2, y); } x.fillStyle = col; x.fillText(t, W / 2, y); }
    return Promise.all([bg, pic('*logo'), document.fonts && document.fonts.ready].concat(C.obj.map(function (o) { return Promise.all(o.map(pic)); }))).then(function (r) {
      var y, l, i;
      if (r[0]) { x.fillStyle = x.createPattern(r[0], 'repeat'); } else x.fillStyle = WALL[0].c; x.fillRect(0, 0, W, H); var g = x.createRadialGradient(W / 2, 560, 200, W / 2, 620, 900); g.addColorStop(0, 'rgba(60,22,6,.30)'); g.addColorStop(1, 'rgba(24,8,2,.72)'); x.fillStyle = g; x.fillRect(0, 0, W, H);
      x.fillStyle = '#f3e8cf'; x.fillRect(0, 0, W, 306); x.fillStyle = '#b9531f'; x.fillRect(0, 306, W, 10); x.textAlign = 'center'; x.textBaseline = 'alphabetic';
      fit(plain('us_im_n'), 64, 42, 900, '#6a3a1f'); fit(plain('us_res', { n: n, totale: count() }), 196, 150, 960, '#c2481a'); fit('«' + prof + '»', 272, 58, 980, '#26170e');
      for (l = 0; l < 5; l++) {
        y = 496 + l * 168; x.fillStyle = '#8b5a34'; x.fillRect(36, y, W - 72, 9); x.fillStyle = '#4e2d17'; x.fillRect(36, y + 9, W - 72, 13); x.fillStyle = 'rgba(15,5,0,.35)'; x.fillRect(48, y + 22, W - 96, 9);
        for (i = 0; i < r[3 + l].length; i++) {
          var im = r[3 + l][i], k = C.obj[l][i]; if (!im) continue; var s = Math.min(150 / im.naturalWidth, 138 / im.naturalHeight), w = im.naturalWidth * s, h = im.naturalHeight * s, X = 36 + (i + .5) * (W - 72) / 6 - w / 2, Y = y - h + 3;
          if (u[k]) { x.save(); x.shadowColor = 'rgba(10,3,0,.6)'; x.shadowBlur = 9; x.shadowOffsetY = 5; x.drawImage(im, X, Y, w, h); x.restore(); }
          else { var o = document.createElement('canvas'), z = o.getContext('2d'); o.width = Math.ceil(w); o.height = Math.ceil(h); z.drawImage(im, 0, 0, w, h); z.globalCompositeOperation = 'source-in'; z.fillStyle = '#1c0a03'; z.fillRect(0, 0, w, h); x.drawImage(o, X, Y); }
        }
      }
      x.fillStyle = '#1a100a'; x.fillRect(0, 1206, W, 144); var lg = r[1], lw = 0; if (lg) { var lh = 116; lw = lg.naturalWidth * lh / lg.naturalHeight; if (lw > 230) { lh = lh * 230 / lw; lw = 230; } x.drawImage(lg, 36, 1206 + (144 - lh) / 2, lw, lh); }
      x.save(); x.translate((36 + lw) / 2, 0); fit(plain('us_im_q'), 1268, 50, W - lw - 110, '#fff3e2'); fit(plain('us_im_s'), 1324, 44, W - lw - 110, '#f0a060'); x.restore(); return c;
    });
  }

  /* ---------- pagine ---------- */
  function profile(n) { var i = n <= 5 ? 1 : n <= 12 ? 2 : n <= 19 ? 3 : n <= 25 ? 4 : 5, p = plain('us_p' + i).split('|'); return { n: p[0].trim(), t: (p[1] || '').trim() }; }
  function top10(l, me) { return '<div class="top"><h3>' + TE('us_top') + '</h3>' + (l && l.length ? '<ol>' + l.map(function (e, i) { return '<li' + (me && e.n === me ? ' class="me"' : '') + '><b>' + (i + 1) + '</b><span>' + esc(e.n) + '</span><small>' + TE('us_lev') + ' ' + e.l + '</small><i>' + num(e.s) + '</i></li>'; }).join('') + '</ol>' : '<p class="fine">' + TE('us_top_none') + '</p>') + '<p class="fine">' + TE('us_top_i') + '</p></div>'; }
  function levels(done, now) { return '<ol class="levs">' + C.obj.map(function (o, l) { return '<li class="' + (l < done ? 'ok' : l === now ? 'now' : '') + '"><div class="pic" style="' + wall(l) + '"><div class="shelf"></div><img src="' + esc(img(o[l === 1 ? 2 : l === 3 ? 1 : l === 4 ? 3 : 0])) + '" alt="" loading="lazy"></div><div><h3><small>' + (l < done ? '✓ ' : '') + TE('us_lev') + ' ' + (l + 1) + '</small>' + TE('us_l' + (l + 1) + '_n') + '</h3><p>' + TE('us_l' + (l + 1) + '_i') + '</p></div></li>'; }).join('') + '</ol>'; }
  /* tre oggetti su una mensola: [nome, sinistra %, larghezza %] */
  var HERO = [[['tv', 4, 39], ['telefono', 39, 30], ['sveglia', 72, 20]], [['stereo', 5, 40], ['nastro', 47, 24], ['cubo', 74, 21]], [['scrivere', 4, 40], ['floppy', 47, 20], ['c64', 69, 29]], [['juke', 8, 23], ['flipper', 38, 25], ['pattini', 66, 30]], [['vespa', 4, 34], ['f500', 37, 38], ['pola', 76, 21]]];
  function scene(l) { return '<div class="hero" style="' + wall(l) + '"><div class="shelf"></div>' + HERO[l].map(function (o) { return '<img src="' + esc(img(o[0])) + '" alt="" style="left:' + o[1] + '%;width:' + o[2] + '%;max-height:86%;object-fit:contain;object-position:50% 100%">'; }).join('') + '</div>'; }
  /* manda i livelli superati, uno alla volta: senza rete restano in coda e ripartono la volta dopo */
  var sending = null;
  function flush(st) { if (!sending) { sending = flush1(st); sending.then(function () { sending = null; }); } return sending; }
  function flush1(st) {
    if (!st.gid || !st.q.length) return Promise.resolve(st.last || null); var x = st.q[0];
    return post('ir_us_lev', { gid: st.gid, key: myKey(), l: x.l, s: x.s, r: x.r, u: x.u }).then(function (r) { st.q.shift(); st.last = r; if (st === S) { if (st.over && !st.q.length) put(LS, null); else save(); } if (!r.success) { st.q = []; return r; } return flush1(st); }).catch(function () { return null; });
  }
  function late(o) { flush(o).then(function () { var n = null; try { n = JSON.parse(get(LS)); } catch (e) {} if (!o.q.length && n && n.gid === o.gid) put(LS, null); }); }
  function view() { var y = host.getBoundingClientRect().top + window.pageYOffset, bar = document.getElementById('irTopbar'); window.scrollTo(0, Math.max(0, y - (bar ? bar.getBoundingClientRect().height : 0) - 4)); }
  function door(l, btn, id) { return '<div class="open">' + scene(l) + '<div><p class="of">' + TE('us_of', { livello: l + 1 }) + '</p><h2>' + TE('us_l' + (l + 1) + '_n') + '</h2><p>' + TE('us_l' + (l + 1) + '_i') + '</p><div class="row"><button type="button" class="btn" id="' + id + '">' + btn + '</button></div></div></div>'; }
  function invite(l) { warm(l); box.innerHTML = '<div class="page">' + door(l, TE('us_go'), 'go2') + '</div>'; q('#go2').onclick = function () { A.tap(); play(l); }; view(); }
  function between(d) {
    var l = S.lv; warm(l);
    box.innerHTML = '<div class="page"><h2 class="ti" style="margin-top:0">' + TE('us_done', { livello: l }) + '</h2><div class="score"><div><small>' + TE('us_ok') + '</small><b>' + d.r + '/6</b></div><div><small>' + TE('us_used') + '</small><b>' + used() + '/' + l * 6 + '</b></div><div><small>' + TE('us_tot') + '</small><b>' + num(total()) + '</b></div></div>' + door(l, TE('us_on', { livello: l + 1 }), 'on') + '<div class="row"><button type="button" class="line" id="stop">' + TE('us_stop') + '</button></div><p class="fine">' + TE('us_saved') + '</p></div>';
    q('#on').onclick = function () { A.tap(); play(l); }; q('#stop').onclick = function () { A.tap(); finale(flush(S)); view(); };
  }
  function failed(g) {
    box.innerHTML = '<div class="page">' + scene(g.l) + '<h2 class="ti">' + TE('us_ko') + '</h2><p class="lead">' + TE('us_ko_i', { giuste: g.r }) + '</p><div class="row"><button type="button" class="btn" id="re">' + TE('us_retry') + '</button><button type="button" class="line" id="stop">' + TE('us_stop') + '</button></div></div>';
    q('#re').onclick = function () { A.tap(); play(g.l); }; q('#stop').onclick = function () { A.tap(); quit(); };
  }
  function finale(res) {
    var D = S, lv = D.done.length, tot = total(), n = used(), p = profile(n), file = null, url = '', best = +get(TOP) || 0; D.over = 1; if (D.q.length) save(); else put(LS, null); if (tot > best) put(TOP, tot);
    var msg = plain('us_share_m', { n: n, totale: count(), profilo: p.n }), list = mix(songs).slice(0, 3);
    box.innerHTML = '<div class="page"><img class="pics" id="pi" alt="' + esc(plain('us_im_n') + ' ' + plain('us_res', { n: n, totale: count() }) + ', ' + p.n) + '"><p class="lead">' + esc(p.t) + '</p>' + (lv < 5 ? '<p class="fine">' + TE('us_part', { livelli: Math.min(5, D.lv + 1) }) + '</p>' : '')
      + '<div class="row"><button type="button" class="btn" id="sh">' + TE('us_share') + '</button><a class="line" id="sv" download="quanti-ne-hai-usati.jpg">' + TE('us_save') + '</a><a class="line" target="_blank" rel="noopener" href="https://www.facebook.com/sharer/sharer.php?u=' + encodeURIComponent(C.url) + '">' + TE('us_fb') + '</a></div>'
      + '<div class="score" style="margin-top:22px"><div><small>' + TE('us_ok') + '</small><b>' + D.done.reduce(function (a, d) { return a + d.r; }, 0) + '/' + lv * 6 + '</b></div><div><small>' + TE('us_tot') + '</small><b>' + num(tot) + '</b></div><div><small>' + TE('us_lev') + '</small><b>' + lv + '/5</b></div></div><p class="verdict" id="ps"></p><div class="row"><button type="button" class="line" id="again">' + TE('us_again') + '</button></div>'
      + (list.length ? '<div class="list"><h3>' + TE('us_song') + '</h3><ol>' + list.map(function (t, i) { return '<li><img src="https://i.ytimg.com/vi/' + esc(t.id) + '/mqdefault.jpg" alt="" loading="lazy"><div><b>' + esc(t.t) + '</b><span>' + esc(t.a) + ', ' + esc(t.y) + '</span></div><button type="button" class="play" data-p="' + i + '">' + TE('us_listen') + '</button></li>'; }).join('') + '</ol></div>' : '') + '<div id="t10"></div></div>';
    poster(D.u, n, p.n).then(function (c) { try { c.toBlob(function (b) { if (!b || !q('#pi') || S !== D) return; url = URL.createObjectURL(b); cleanup.push(function () { URL.revokeObjectURL(url); }); q('#pi').src = q('#sv').href = url; try { file = new File([b], 'quanti-ne-hai-usati.jpg', { type: 'image/jpeg' }); } catch (e) {} }, 'image/jpeg', .9); } catch (e) { q('#sv').hidden = true; } });
    all('[data-p]').forEach(function (b) { b.onclick = function () { api.play(list[+b.getAttribute('data-p')], list); }; });
    /* sul telefono si manda l'immagine con il link; dove non si può, solo il link */
    q('#sh').onclick = function () { A.tap(); var o = file && { files: [file], text: msg + ' ' + C.url }; if (o && phone() && navigator.canShare && navigator.canShare(o)) navigator.share(o).catch(function (e) { if (e && e.name !== 'AbortError') api.send(msg, C.url, plain('us_name')); }); else api.send(msg, C.url, plain('us_name')); };
    q('#again').onclick = function () { drop(); S = null; intro(); view(); };
    if (!lv) q('#ps').hidden = true; else res.then(function (r) { var e = q('#ps'), d = (r && r.data) || {}; if (!e || S !== D) return; e.innerHTML = r && r.success ? TE(d.pos && d.pos <= 10 ? 'us_pos' : 'us_pos_no', { posto: d.pos }) : esc(d.msg || T('us_offline')); if (d.top) q('#t10').innerHTML = top10(d.top, D.nick); });
  }
  function intro() {
    var old = null; try { old = JSON.parse(get(LS)); } catch (e) {} if (old && old.over) { late(old); old = null; } if (!old || !old.done || !old.done.length || old.lv > 4) old = null;
    var best = +get(TOP) || 0, dn = old ? old.lv : 0;
    box.innerHTML = '<div class="page">' + scene(0) + '<h2 class="ti">' + TE('us_name') + '</h2><ol class="how"><li>' + TE('us_how1') + '</li><li>' + TE('us_how2') + '</li><li>' + TE('us_how3') + '</li></ol>' + (old ? '<div class="row"><button type="button" class="btn" id="resume">' + TE('us_resume', { livello: dn + 1 }) + '</button></div>' : '')
      + '<form id="fnew" novalidate><label for="nick">' + TE('us_nick') + '</label><input id="nick" maxlength="16" required autocomplete="nickname" placeholder="' + esc(T('us_nick_ph')) + '" value="' + esc(get('irFugaNick') || '') + '" aria-describedby="nerr"><p class="err" id="nerr" role="alert"></p><button type="submit" class="' + (old ? 'line' : 'btn') + '" id="go">' + TE(old ? 'us_new' : 'us_start') + '</button></form>' + (best ? '<p class="fine">' + TE('us_best', { punti: num(best) }) + '</p>' : '')
      + '<h3 class="five">' + TE('us_five') + '</h3>' + levels(dn, dn) + '<div id="t10"></div><details class="cred"><summary>' + TE('us_cred') + '</summary><p>' + TE('us_cred_i') + ' ' + C.cred.map(function (c) { return esc(c[0]) + ' <a href="' + esc(c[2]) + '" target="_blank" rel="noopener">' + esc(c[1]) + '</a>'; }).join(', ') + '.</p></details></div>';
    if (old) q('#resume').onclick = function () { S = old; flush(S); A.tap(); invite(S.lv); };
    q('#fnew').onsubmit = function (e) {
      e.preventDefault(); var n = q('#nick').value.trim().replace(/\s+/g, ' '), er = q('#nerr'), b = q('#go'); if (n.length < 2) { er.textContent = T('us_nick_need'); q('#nick').focus(); return; }
      er.textContent = ''; b.disabled = true; A.tap(); function fresh(nk, gid) { S = { v: 2, nick: nk, gid: gid, lv: 0, done: [], q: [], u: {} }; invite(0); }
      post('ir_us_start', { nick: n, key: myKey() }).then(function (r) { if (!r.success) { b.disabled = false; er.textContent = (r.data && r.data.msg) || T('us_nick_need'); return; } put('irFugaNick', r.data.nick); fresh(r.data.nick, r.data.gid); }).catch(function () { fresh(n, ''); }); // senza rete si gioca lo stesso, ma il punteggio non va in classifica
    };
    post('ir_us_top').then(function (r) { if (!r.success) return; perc = r.data.perc || {}; var t = q('#t10'); if (t && !S) t.innerHTML = top10(r.data.top, get('irFugaNick')); }).catch(function () {});
  }

  return {
    start: function (el, conf, tr, ap) {
      this.stop(); C = conf; host = el; api = ap; pics = {}; songs = (tr || []).filter(function (t) { return t && t.id && t.t && t.a; });
      root = el.shadowRoot || el.attachShadow({ mode: 'open' }); root.innerHTML = '<style>' + CSS_TXT + '</style><div class="wrap"></div>'; box = root.querySelector('.wrap'); el.style.minHeight = '';
      window.addEventListener('resize', full); intro();
    },
    stop: function () { drop(); window.removeEventListener('resize', full); document.documentElement.classList.remove('ir-gq-fs'); S = null; G = null; }
  };
})();
