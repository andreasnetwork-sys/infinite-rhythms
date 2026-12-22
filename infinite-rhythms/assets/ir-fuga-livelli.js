/* =====================================================================
   FUGA DAGLI ANNI '80 — livelli 2, 3, 4 e 5 (caricato da ir-fuga.js)
   Ogni livello è un oggetto: fresh = partita nuova, goal = cosa fare adesso, hot = zone da toccare (misure 1500×820),
   deco = quello che sta sopra la foto, paint = aggiorna la scena, open = cosa succede toccando.
   ===================================================================== */
window.IRFugaLivelli = {
  css: [
    /* scene */
    '.room{container-type:size}.room .ov{position:absolute}.chalk{color:#e8e2d0;font:700 clamp(6px,1.05vw,13px)/1.45 Georgia,serif;padding:1.2% .8%;overflow:hidden}.lv2 .chalk,.lv3 .ov b{font-size:1.65cqh}.chalk p{display:flex;justify-content:space-between;border-bottom:1px dotted rgba(232,226,208,.4)}.chalk h4{text-align:center;color:#f0c777;font-size:1.15em}.coaster{background:#e9dfc6;border-radius:50%;border:2px solid #a8392a;transform:rotate(-8deg);box-shadow:0 2px 4px rgba(0,0,0,.5)}',
    '.vinyl{border-radius:50%;background:radial-gradient(#0e0c0b 0 6%,#c8402f 6.500% 32%,#0e0c0b 33%),#111;box-shadow:-3px 6px 10px rgba(0,0,0,.55)}.vinyl:after{content:"";position:absolute;inset:3%;border-radius:50%;background:repeating-radial-gradient(transparent 0 2px,rgba(255,255,255,.055) 2px 3px),conic-gradient(from 30deg,transparent 0 10%,rgba(255,255,255,.18) 14%,transparent 19% 58%,rgba(255,255,255,.15) 63%,transparent 69%);-webkit-mask:radial-gradient(transparent 33%,#000 34%);mask:radial-gradient(transparent 33%,#000 34%)}',
    '.shut{overflow:hidden;background:linear-gradient(#f3c98c,#8fb7c2 55%,#d8b98b)}.shut img{width:100%;height:100%;transition:transform 1.8s cubic-bezier(.4,0,.3,1)}.won .shut img{transform:translateY(-88%)}.jk{background:radial-gradient(closest-side,rgba(255,214,90,.55),transparent);opacity:.35;pointer-events:none;animation:jk 2.4s ease-in-out infinite}@keyframes jk{50%{opacity:.8}}',
    '.card3{background:#efe6cf;color:#25407a;transform:rotate(7deg);box-shadow:0 3px 7px rgba(0,0,0,.45);border:2px solid #fff}.card3:before{content:"";position:absolute;inset:8% 52% 30% 7%;background:linear-gradient(#e9b46a 45%,#2f7f97 45%)}.card3:after{content:"";position:absolute;inset:30% 8% 30% 54%;background:repeating-linear-gradient(#25407a 0 1px,transparent 1px 5px);opacity:.6}.cabno{display:grid;place-items:center;border-radius:50%;background:#f4ecd8;color:#3a2a1e;font-weight:800;font-size:3cqh;box-shadow:0 1px 3px rgba(0,0,0,.5)}.hole{border-radius:50%;background:radial-gradient(#4b351f,#8a6a44 60%,transparent 72%)}.gone2{opacity:0}.lv3 .vsp{transition:transform 2.6s cubic-bezier(.5,0,.8,.5)}.won .vsp{transform:translateX(330%)}',
    '.neon{display:grid;place-items:center;font-family:var(--cam-display,Georgia,serif);font-style:italic;font-weight:700;font-size:10.5cqh;color:#ffe9dc;text-shadow:0 0 4px #ff9a6b,0 0 14px #ff5a36,0 0 34px #ff3d2a,0 0 70px #c81f3a;white-space:nowrap}.cs{overflow:hidden;clip-path:polygon(0 0,100% 0,96% 100%,4% 100%);display:grid;place-items:center;text-align:center;font:700 1.9cqh/1.4 ui-monospace,Menlo,monospace;color:#8fe0a0}.cs.on{background:radial-gradient(#13224a,#070b1a);box-shadow:0 0 30px rgba(90,140,255,.4)}.cs i{font-style:normal;animation:bl 1.2s steps(1) infinite}@keyframes bl{50%{opacity:0}}.plug{background:#d8d3c4;border-radius:3px;border:1px solid #6d675a}.plug:before{content:"";position:absolute;left:28%;top:44%;width:12%;height:14%;border-radius:50%;background:#222;box-shadow:1.1cqh 0 0 #222}.cord{border:0.5cqh solid #15120f;border-top:0;border-left:0;border-radius:0 0 40% 0}.dr{transform-origin:0 50%;transition:transform 1.8s cubic-bezier(.5,.05,.3,1);background-size:781.250% 155.900%;background-position:3.823% 55.780%}.won .dr{transform:perspective(1000px) rotateY(-72deg)}.lit{background:radial-gradient(90% 60% at 60% 35%,#fff1cf,#e6ab63 50%,#7b8fa0);opacity:0}.won .lit{opacity:1}',
    '.stencil{display:grid;place-items:center;text-align:center;font:800 3.6cqh/1.15 var(--ir-body,sans-serif);letter-spacing:.06em;color:rgba(240,236,222,.72);text-transform:uppercase}.ballk{transition:transform .9s cubic-bezier(.5,0,.9,.6)}.lv5 .sun{inset:0;background:linear-gradient(rgba(255,120,40,.0),rgba(90,30,60,.0));transition:background 2.6s;pointer-events:none}.lv5.won .sun{background:linear-gradient(rgba(255,120,40,.38),rgba(70,20,70,.5))}.dogs{transition:left .5s}',
    /* oggetti in primo piano */
    '.cups{display:grid;grid-template-columns:repeat(3,1fr);gap:4px 12px;max-width:360px;margin:-10px auto 0}.cups button{position:relative;height:88px}.cups svg{width:100%;height:100%;transition:transform .35s,opacity .35s;position:relative;z-index:1}.cups .up svg{transform:translateY(-34px) rotate(16deg);opacity:.35}.cups i{position:absolute;left:50%;bottom:3px;width:44px;height:44px;margin-left:-22px}.lira{border-radius:50%;background:radial-gradient(circle at 35% 30%,#f3f0e4,#aaa698 60%,#7d796d);border:2px solid #6b675b;display:grid;place-items:center;font:700 13px/1 Georgia,serif;color:#3e3b33;font-style:normal}.im{max-width:100%;margin:0 auto;object-fit:contain}',
    '.juke{display:flex;gap:12px;align-items:flex-start}.juke>div{flex:1;min-width:0}.juke .jl{flex:0 0 34%;max-width:190px;position:relative}.jl img{height:150px;margin:0 auto;object-fit:contain}.strips{display:grid;gap:4px;text-align:left}.strips li{display:grid;grid-template-columns:34px minmax(0,1fr);align-items:center;background:#f3ecd9;color:#2a211a;border-radius:3px;border-top:2px solid #c8402f;border-bottom:2px solid #c8402f;line-height:1.16;padding:2px 6px 2px 0}.strips b{text-align:center;color:#a8392a;font-size:14px}.strips span{white-space:nowrap;overflow:hidden;text-overflow:ellipsis;font-size:13px;font-weight:700}.strips em{display:block;color:#5c5044;font-weight:400;font-size:12px;white-space:nowrap;overflow:hidden;text-overflow:ellipsis}.strips .hit{background:#ffe08a}.jkeys{display:grid;grid-template-columns:repeat(2,1fr);gap:6px;margin-top:10px}.jkeys button:last-child{grid-column:1/3}.jkeys button{height:39px;border-radius:6px;background:linear-gradient(#f6efe0,#b9ae98);color:#2a1d14;font-weight:800;font-size:17px;box-shadow:0 3px 0 #6b5c49}.jkeys .on{background:linear-gradient(#ffd88b,#e0a22f);transform:translateY(2px);box-shadow:0 1px 0 #6b5c49}.jkeys button:disabled{opacity:.45}.jl .disc{position:absolute;left:50%;top:38px;width:78px;height:78px;margin-left:-39px;animation:sp 1.33s linear infinite}@keyframes sp{to{transform:rotate(360deg)}}',
    '.board{background:#26302b;color:#eee7d4;border:12px solid #6e4629;border-radius:5px;padding:16px 20px 20px;font:700 20px/1.75 Georgia,serif;max-width:400px;margin:6px auto;box-shadow:0 14px 26px rgba(0,0,0,.5);text-align:left}.board h3{text-align:center;color:#f0c777;font-size:24px}.board p{display:flex;justify-content:space-between;border-bottom:2px dotted rgba(238,231,212,.35)}.till{max-width:360px;margin:0 auto}.till .disp{background:#101412;color:#a9f0b4;font:700 34px/1.3 ui-monospace,Menlo,monospace;text-align:right;padding:6px 14px;border-radius:7px 7px 0 0;border:5px solid #b3a98f;border-bottom:0}.till .pad{display:grid;grid-template-columns:repeat(4,1fr);gap:7px;padding:12px;background:linear-gradient(#cfc5ac,#9d927a);border-radius:0 0 8px 8px}.till .pad button{height:46px;border-radius:7px;background:linear-gradient(#fffaf0,#dcd2bb);color:#2b231b;font-weight:800;font-size:19px;box-shadow:0 3px 0 #5e543f}.till .pad .tot{grid-row:1/4;grid-column:4;height:auto;background:linear-gradient(#e08250,#b4491f);color:#fff;font-size:14px;letter-spacing:.05em}.till .drawer{margin:0 9px;grid-template-columns:1fr 1fr}',
    '.roll{position:relative;max-width:300px;height:min(340px,46svh);margin:0 auto;overflow:hidden;border:12px solid #3a2f27;border-bottom:0;touch-action:none;cursor:grab;background-size:cover;background-position:45% 100%}.roll img{position:absolute;inset:0;width:100%;height:100%;max-width:none;pointer-events:none}.roll:after{content:"";position:absolute;inset:0;box-shadow:inset 0 12px 20px rgba(0,0,0,.6);pointer-events:none}',
    '.postc{max-width:440px;margin:8px auto;background:#efe6cf;color:#25407a;padding:16px;display:grid;grid-template-columns:44% 1fr;gap:14px;text-align:left;font:italic 16px/1.4 Georgia,serif;transform:rotate(-1.200deg);box-shadow:0 14px 28px rgba(0,0,0,.5)}.postc img{width:100%;border:4px solid #fff;object-fit:contain}',
    '.sand{position:relative;max-width:420px;margin:4px auto 0;aspect-ratio:420/300;border-radius:12px;overflow:hidden;background:radial-gradient(#7d5c37,#5d4226)}.sand canvas{position:absolute;inset:0;width:100%;height:100%;touch-action:none;cursor:crosshair}.sand .find{position:absolute;width:26%;transform:translate(-50%,-50%) rotate(-20deg)}.sand .find svg{width:100%;display:block}.sand .find b{display:block;font-size:14px;text-align:center;transform:rotate(20deg)}',
    '.rad{max-width:380px;margin:0 auto}.rad>img{width:88%;margin:0 auto;filter:drop-shadow(0 14px 14px rgba(0,0,0,.5))}.dial{position:relative;height:62px;margin-top:10px;background:linear-gradient(#e9f0e4,#b8cdbf);border-radius:7px;border:4px solid #6b4a33;touch-action:none;cursor:ew-resize;color:#26423a;overflow:hidden}.dial span{position:absolute;top:7px;transform:translateX(-50%);font:700 13px ui-monospace,Menlo,monospace}.dial:before{content:"";position:absolute;left:3%;right:3%;bottom:9px;height:14px;background:repeating-linear-gradient(90deg,#26423a 0 1px,transparent 1px 3.330%)}.dial i{position:absolute;top:0;bottom:0;width:4px;margin-left:-2px;background:#d2341f;box-shadow:0 0 0 14px rgba(210,52,31,.0)}.sig{height:7px;background:#0c0a09;border-radius:4px;margin-top:9px;overflow:hidden}.sig i{display:block;height:100%;background:linear-gradient(90deg,#c8402f,#e0a72e,#4f9a5b);background-size:380px}',
    '.vs{max-width:400px;margin:0 auto}.vs.br img{animation:br .09s linear infinite}@keyframes br{50%{transform:translate(1px,-2px)}}.need{position:relative;height:30px;max-width:380px;margin:12px auto 0;border-radius:15px;background:linear-gradient(90deg,#2a211b 0 38%,#4f9a5b 38% 62%,#2a211b 62%);border:2px solid #6b4a33}.need i{position:absolute;top:-5px;bottom:-5px;width:6px;margin-left:-3px;border-radius:3px;background:#ffe2c4}.cnt3{display:flex;gap:8px;justify-content:center;margin-top:10px}.cnt3 i{width:16px;height:16px;border-radius:50%;border:2px solid #7a5033}.cnt3 .on{background:#4f9a5b;border-color:#a7d6ae}',
    '.gett{position:relative;max-width:250px;margin:0 auto}.note5{position:absolute;left:50%;top:40%;width:62%;transform:translate(-50%,130%);transition:transform .9s,clip-path .9s;background:linear-gradient(90deg,#b9c9c4,#e6dfc6 50%,#9db4bd);color:#2c4650;border:1px solid #6f8a8f;border-radius:3px;padding:9px 0;font:700 17px Georgia,serif;text-align:center;z-index:2}.in .note5{transform:translate(-50%,-82%);clip-path:inset(100% 0 0 0)}.tok{position:absolute;left:50%;top:84%;width:34px;height:34px;margin:-17px;opacity:0;transition:.5s .9s}.in .tok{opacity:1}.arcade{max-width:min(420px,52svh);margin:0 auto;border:12px solid #17161a;border-radius:12px;background:#05070f;box-shadow:inset 0 0 0 1px #45454c}.arcade canvas{width:100%;display:block;touch-action:none;cursor:none;image-rendering:auto}.ini{display:flex;gap:12px;justify-content:center;margin-top:12px}.ini div{display:grid;gap:4px}.ini b{width:62px;height:58px;display:grid;place-items:center;background:#070b1a;color:#ffe08a;font:700 34px ui-monospace,Menlo,monospace;border-radius:6px;border:2px solid #45609c}.ini button{height:40px;border-radius:6px;background:#2c2522;font-size:17px}',
    '.bell{max-width:350px;margin:0 auto;padding:16px;border-radius:10px;background:linear-gradient(125deg,#d9b46b,#9a7434 55%,#c79d52);box-shadow:0 12px 26px rgba(0,0,0,.5);display:grid;gap:8px}.bell:before{content:"";height:26px;background:repeating-linear-gradient(#5b421c 0 3px,transparent 3px 7px);margin:0 22% 4px}.bell button{display:grid;grid-template-columns:1fr 38px;gap:10px;align-items:center;text-align:left;color:#2a1d0d;min-height:46px}.bell span{background:#f5edd6;border-radius:3px;padding:5px 10px;font:italic 17px/1.15 Georgia,serif}.bell small{display:block;font:600 12px var(--ir-body,sans-serif);color:#6b5333}.bell i{width:36px;height:36px;border-radius:50%;background:radial-gradient(circle at 35% 30%,#6d5636,#2a1d0d)}.bell button:active i{transform:scale(.92)}',
    '.pump{display:flex;gap:22px;justify-content:center;align-items:flex-end;height:270px;max-width:380px;margin:0 auto}.pp{position:relative;width:110px;height:260px;touch-action:none;cursor:ns-resize}.pp .cyl{position:absolute;left:36px;bottom:14px;width:38px;height:140px;border-radius:5px;background:linear-gradient(90deg,#2b4f86,#6d95cf 40%,#1f3a66)}.pp .foot2{position:absolute;left:12px;bottom:0;width:86px;height:16px;border-radius:5px;background:#26221f}.pp .rod{position:absolute;left:0;top:0;width:110px;height:120px}.pp .rod:before{content:"";position:absolute;left:51px;top:10px;width:8px;height:116px;background:linear-gradient(90deg,#8c8c8a,#eee,#777)}.pp .rod:after{content:"";position:absolute;left:8px;top:0;width:94px;height:19px;border-radius:9px;background:linear-gradient(#9a5a34,#5d3319)}.pball{width:150px;transform-origin:50% 100%}.pball img{width:100%}',
    '.pen{position:relative;max-width:640px;margin:0 auto;aspect-ratio:600/430;overflow:hidden;border-radius:10px;touch-action:none;cursor:crosshair;background-repeat:no-repeat;background-size:250% auto;background-position:47.300% 92%}.pen .dog{position:absolute;width:17%;top:39%;left:50%;margin-left:-8.500%;pointer-events:none;filter:drop-shadow(0 5px 4px rgba(0,0,0,.45))}.pen .dog.jump{transform:translateY(-22%)}.pen .bl{position:absolute;width:13%;left:50%;top:86%;margin:-6.500%;pointer-events:none;filter:drop-shadow(0 6px 5px rgba(0,0,0,.5))}.pen .say{position:absolute;left:0;right:0;top:6%;text-align:center;font:800 clamp(24px,8vw,42px)/1 var(--cam-display,sans-serif);color:#fff6e2;text-shadow:0 2px 0 #7a2c12,0 3px 14px rgba(0,0,0,.7);opacity:0;transition:opacity .2s}.pen .say.on{opacity:1}.pen .aim{position:absolute;left:0;top:0;width:100%;height:100%;pointer-events:none}'
  ].join(''),

  make: function (K) {
    'use strict';
    var A = K.A, q = K.q, all = K.all, T = K.T, TE = K.TE, esc = K.esc, img = K.img, pc = K.pc, rnd = K.rnd, mix = K.mix, show = K.show, toast = K.toast;
    function S() { return K.S(); }
    function css(x, y, w, h) { return ' style="' + pc(x, y, w, h) + '"'; }
    function dz(key, sprite, name) { return [key, sprite, name]; }
    K.MD.jukebox = dz('jukebox', 'juke', 'Juke-box'); K.MD.flipper = dz('flipper', 'pin', 'Flipper'); K.MD.quarantacinque = dz('45girie33giri', '', '45 giri'); K.MD.lira = dz('lalira', '', 'La lira');
    K.MD.radiolina = dz('radiolinaatransistor', 'radio', 'Radiolina a transistor'); K.MD.vespa = dz('vespa', 'vespa', 'Vespa'); K.MD.cartolina = dz('cartolinaillustrata', '', 'Cartolina illustrata'); K.MD.mangiadischi = dz('mangiadischi', '', 'Mangiadischi');
    K.MD.salagiochi = dz('salagiochi', '', 'Sala giochi'); K.MD.cabinato = dz('cabinato', 'cabinato', 'Cabinato'); K.MD.mundial = dz('mundial82', '', 'Mundial ’82');
    K.MD.supersantos = dz('supersantos', 'palla', 'Super Santos'); K.MD.invicta = dz('zainoinvicta', 'zainoa', 'Zaino Invicta'); K.MD.campana = dz('elasticoecampana', '', 'Elastico e campana'); K.MD.minuto = dz('tuttoilcalciominutoperminuto', 'radio', 'Tutto il calcio minuto per minuto');
    var KEY = '<svg viewBox="0 0 40 40"><circle cx="13" cy="13" r="8" fill="none" stroke="#d3a24a" stroke-width="4.500"/><path d="M19 19l14 14M27 27l4-4M31 31l3.500-3.500" stroke="#d3a24a" stroke-width="4" stroke-linecap="round"/></svg>';
    var SPADE = '<svg viewBox="0 0 40 40"><path d="M29 5l6 6-13 13-6-6z" fill="#e0a72e"/><path d="M8 20l12 12-7 5c-4 1-9-4-10-9z" fill="#c8402f"/></svg>';
    function it(h) { return '<span class="it">' + h + '</span>'; }
    function memo(h) { return '<span class="memo">' + h + '</span>'; }
    function thing(act, art, name, sub) { return '<button type="button" class="thing use" id="' + act + '">' + art + '<b>' + name + '</b><small>' + sub + '</small></button>'; }
    function put(sel, html) { var e = q(sel); if (e) e.innerHTML = html; }
    /* solo se la finestra è ancora aperta */
    function wait(f, ms) { return K.later(f, ms); }
    function closeThen(ms, look) { wait(function () { K.shut(); if (look) K.lookAt(look); }, ms); }

    /* =============== LIVELLO 2 · IL BAR (1978) =============== */
    var PR = [200, 150, 100]; // caffè, spuma, ghiacciolo
    /* canzoni di riserva, tutte uscite entro il 1978 */
    var FALL = [['Ancora tu', 'Lucio Battisti'], ['Figli delle stelle', 'Alan Sorrenti'], ['Ti amo', 'Umberto Tozzi'], ['Pensiero', 'Pooh'], ['Gianna', 'Rino Gaetano'], ['Rimmel', 'Francesco De Gregori'], ['Stayin’ Alive', 'Bee Gees'], ['Dancing Queen', 'ABBA'], ['Daddy Cool', 'Boney M.'], ['Hotel California', 'Eagles']];
    function code(i) { return (i < 5 ? 'A' : 'B') + (i % 5 + 1); }
    function due(o) { return o.reduce(function (a, n, i) { return a + n * PR[i]; }, 0); }
    var bar = {
      bg: 'bar', mem: ['jukebox', 'flipper', 'quarantacinque', 'lira'], exitAt: 160,
      fresh: function () {
        var l = mix(K.bar()).slice(0, 10); FALL.forEach(function (f) { if (l.length < 10 && !l.some(function (x) { return x[1].toLowerCase() === f[1].toLowerCase(); })) l.push(f); }); mix(l);
        return { cup: rnd(6), songs: l, hit: rnd(l.length), ord: [1 + rnd(4), 1 + rnd(4), 2 + rnd(3)] };
      },
      goal: function (s) {
        var h = s.has; if (!h.coin) return ['fg_b_g1', 'esp', T('fg_b_h1', { n: s.cup + 1 })];
        if (!h.ded) return ['fg_b_g2', h.coaster ? 'juke' : 'coaster', h.coaster ? T('fg_b_h2', { codice: code(s.hit) }) : T('fg_b_h2b')];
        if (!h.key) return ['fg_b_g3', h.board ? 'cassa' : 'board', h.board ? T('fg_b_h3', { totale: due(s.ord) }) : T('fg_b_h3b')];
        return ['fg_b_g4', 'serr', T('fg_b_h4')];
      },
      slots: function (s) { return K.pips([s.has.coin, s.has.ded, s.has.key, s.has.up]); },
      bag: function (s) { var b = []; if (s.has.coin && !s.has.ded) b.push(it('<i class="lira" style="width:30px;height:30px">100</i>')); if (s.has.ded && !s.has.key) b.push(memo(TE('fg_b_ord', { a: s.ord[0], b: s.ord[1], c: s.ord[2] }))); if (s.has.key) b.push(it(KEY)); return b; },
      hot: function () { return [['serr', 40, 100, 244, 592, 'Serranda abbassata'], ['board', 316, 110, 200, 236, 'Lavagna dei prezzi'], ['cassa', 552, 312, 150, 124, 'Registratore di cassa'], ['esp', 726, 252, 250, 184, 'Macchina del caffè'], ['coaster', 978, 380, 96, 62, 'Sottobicchiere'], ['juke', 1100, 312, 192, 394, 'Juke-box'], ['disco', 1306, 160, 160, 160, '45 giri appeso'], ['pin', 1296, 392, 194, 334, 'Flipper']]; },
      deco: function () {
        return '<div class="ov shut"' + css(54, 138, 214, 552).replace('style="', 'style="background:url(\'' + img('spiaggia') + '\') 44% 100%/cover;') + '><img src="' + img('serranda') + '" alt=""></div><div class="ov chalk"' + css(330, 124, 172, 208) + '><h4>' + TE('fg_b_pr') + '</h4><p><span>' + TE('fg_b_p1') + '</span>200</p><p><span>' + TE('fg_b_p2') + '</span>150</p><p><span>' + TE('fg_b_p3') + '</span>100</p></div>'
          + '<div class="ov coaster"' + css(1000, 402, 56, 28) + '></div><div class="ov vinyl"' + css(1322, 176, 128, 128) + '></div><div class="ov jk"' + css(1040, 300, 310, 330) + '></div>';
      },
      paint: function () {},
      open: {
        disco: function () { K.memory('quarantacinque'); }, pin: function () { K.memory('flipper'); },
        board: function () { A.tap(); S().has.board = 1; K.paint(); show('board', TE('fg_b_wb'), '<div class="board"><h3>' + TE('fg_b_pr') + '</h3><p><span>' + TE('fg_b_p1') + '</span>L. 200</p><p><span>' + TE('fg_b_p2') + '</span>L. 150</p><p><span>' + TE('fg_b_p3') + '</span>L. 100</p></div>'); },
        coaster: function () { A.paper(); S().has.coaster = 1; K.paint(); show('coaster', TE('fg_b_wc'), '<div class="paper note"><p>' + TE('fg_b_note', { artista: S().songs[S().hit][1].replace(/\.$/, '') }) + '</p></div>'); },
        esp: function () {
          var s = S(); A.tap(); var CUP = '<svg viewBox="0 0 100 84"><defs><linearGradient id="cg" x1="0" x2="1"><stop offset="0" stop-color="#b9b2a4"/><stop offset=".35" stop-color="#fffdf6"/><stop offset="1" stop-color="#a59d8e"/></linearGradient></defs><path d="M80 34q18-2 16 14-2 14-22 12" fill="none" stroke="#d8d1c2" stroke-width="6"/><path d="M22 78q2-50 14-66h28q12 16 14 66z" fill="url(#cg)"/><ellipse cx="50" cy="78" rx="29" ry="5" fill="#efe9dc"/><ellipse cx="50" cy="12" rx="13" ry="3.500" fill="#cfc8b9"/><path d="M27 56q23 6 46 0" stroke="#a8392a" stroke-width="3" fill="none"/></svg>';
          show('esp', TE('fg_b_we'), '<img class="im" style="max-height:min(260px,27svh)" src="' + img('esp') + '" alt="Macchina del caffè da bar"><p class="tip" id="et">' + TE(s.has.coin ? 'fg_b_e2' : 'fg_b_e1') + '</p><div class="cups" id="cups" style="margin-top:36px">' + [0, 1, 2, 3, 4, 5].map(function (i) { return '<button type="button" data-c="' + i + '" aria-label="Tazzina ' + (i + 1) + '">' + CUP + '</button>'; }).join('') + '</div>');
          q('#cups').onclick = function (e) {
            var b = e.target.closest('[data-c]'); if (!b || b.className) return; b.className = 'up'; A.click();
            if (+b.getAttribute('data-c') === s.cup && !s.has.coin) { b.insertAdjacentHTML('beforeend', '<i class="lira">100</i>'); s.has.coin = 1; K.remember('lira'); A.good(); put('#et', TE('fg_b_e3')); K.paint(); closeThen(1700, 'juke'); }
          };
        },
        juke: function () {
          var s = S(), L = '', busy = false, KEYS = '<div class="jkeys" id="jk">' + ['A', 'B', 1, 2, 3, 4, 5].map(function (k) { return '<button type="button" data-k="' + k + '"' + (s.has.coin ? '' : ' disabled') + '>' + k + '</button>'; }).join('') + '</div>'; A.tap(); K.remember('jukebox');
          show('juke', 'Juke-box', '<div class="juke"><div class="jl"><img src="' + img('juke') + '" alt="Juke-box illuminato"><div id="jd"></div>' + KEYS + '</div><div><ol class="strips" id="st">' + s.songs.map(function (x, i) { return '<li><b>' + code(i) + '</b><span>' + esc(x[0]) + '<em>' + esc(x[1]) + '</em></span></li>'; }).join('') + '</ol></div></div><p class="tip" id="jt">' + (s.has.ded ? said() : TE(s.has.coin ? 'fg_b_j1' : 'fg_b_j0')) + '</p>');
          function said() { return '«' + TE('fg_b_ded', { a: s.ord[0], b: s.ord[1], c: s.ord[2] }) + '»'; }
          q('#jk').onclick = function (e) {
            var b = e.target.closest('[data-k]'); if (!b || busy) return; var k = b.getAttribute('data-k'); A.click();
            if (k === 'A' || k === 'B') { L = k; all('#jk button').forEach(function (x) { x.classList.toggle('on', x === b); }); return; }
            if (!L) { put('#jt', TE('fg_b_j2')); return; } b.classList.add('on'); busy = true; var i = (L === 'B' ? 5 : 0) + +k - 1, li = all('#st li')[i]; if (li) li.classList.add('hit');
            A.wood(); put('#jt', TE('fg_b_j3', { canzone: s.songs[i][0] })); put('#jd', '<div class="disc vinyl"></div>'); A.duck(true);
            for (var c = 0; c < 26; c++) A.noise(.012, .05 + Math.random() * .05, 3500, A.now() + .5 + Math.random() * 1.8);
            wait(function () {
              A.duck(false); put('#jd', ''); busy = false; L = ''; all('#jk button').forEach(function (x) { x.classList.remove('on'); }); if (li) li.classList.remove('hit');
              if (i === s.hit) { s.has.ded = 1; A.good(); put('#jt', '<b>' + said() + '</b>'); K.paint(); } else { A.bad(); put('#jt', TE('fg_b_j4')); }
            }, 2500);
          };
        },
        cassa: function () {
          var s = S(), n = ''; A.tap(); show('cassa', TE('fg_b_wt'), '<div class="till"><div class="disp" id="td">0</div><div class="pad" id="tp">' + [7, 8, 9, 4, 5, 6, 1, 2, 3, 0, '00', 'C'].map(function (k) { return '<button type="button" data-k="' + k + '">' + k + '</button>'; }).join('') + '<button type="button" class="tot" data-k="T">' + TE('fg_b_tot') + '</button></div></div><p class="tip" id="tm">' + TE(s.has.key ? 'fg_b_t3' : s.has.ded ? 'fg_b_t1' : 'fg_b_t0') + (s.has.ded && !s.has.key ? ' <b>' + TE('fg_b_ord', { a: s.ord[0], b: s.ord[1], c: s.ord[2] }) + '</b>' : '') + '</p>');
          function press(k) {
            if (s.has.key) return; A.key(); if (k === 'C') n = ''; else if (k !== 'T') { if (n.length + k.length < 6) n = (n + k).replace(/^0+/, ''); }
            else if (+n === due(s.ord) && s.has.ded) { s.has.key = 1; A.tone(1760, .9, 'sine', .1); A.wood(); K.paint(); q('#tp').outerHTML = '<div class="drawer">' + '<div class="thing use">' + KEY + '<b>' + TE('fg_b_key') + '</b><small>' + TE('fg_taken') + '</small></div><div class="thing"><i class="lira" style="height:64px;width:64px;font-size:16px;margin:12px;color:#3e3b33">50</i><b>' + TE('fg_b_change') + '</b></div></div>'; put('#tm', TE('fg_b_t3')); closeThen(2300, 'serr'); return; }
            else if (n) { A.bad(); put('#tm', TE(s.has.ded ? 'fg_b_t2' : 'fg_b_t0')); n = ''; }
            q('#td').textContent = K.num(n || 0);
          }
          q('#tp').onclick = function (e) { var b = e.target.closest('[data-k]'); if (b) press(b.getAttribute('data-k')); };
          var kd = function (e) { if (/^[0-9]$/.test(e.key)) press(e.key); else if (e.key === 'Backspace') press('C'); }; document.addEventListener('keydown', kd); K.onStop(function () { document.removeEventListener('keydown', kd); });
        },
        serr: function () {
          var s = S(); if (!s.has.key) { A.bad(); toast(T('fg_b_s0')); return; } A.latch(); var y = 0, y0 = 0, base = 0, drag = false, H, fin = false;
          show('serr', TE('fg_b_ws'), '<div class="roll" id="rl" style="background-image:url(\'' + img('spiaggia') + '\')"><img src="' + img('serranda') + '" alt=""></div><p class="tip">' + TE('fg_b_s1') + '</p><button type="button" class="btn" id="up">' + TE('fg_b_s2') + '</button>'); var r = q('#rl'), im = r.querySelector('img'); H = r.clientHeight;
          function set(v) { if (fin) return; var o = y; y = Math.max(0, Math.min(1, v)); im.style.transform = 'translateY(' + -y * 100 + '%)'; if (Math.floor(y * 22) !== Math.floor(o * 22)) A.noise(.05, .12, 900); if (y > .86) { fin = true; s.has.up = 1; K.paint(); wait(K.escape, 500); } }
          r.addEventListener('pointerdown', function (e) { drag = true; y0 = e.clientY; base = y; r.setPointerCapture(e.pointerId); }); r.addEventListener('pointermove', function (e) { if (drag) set(base + (y0 - e.clientY) / H * .62); });
          ['pointerup', 'pointercancel'].forEach(function (x) { r.addEventListener(x, function () { drag = false; }); }); q('#up').onclick = function () { set(y + .22); };
        }
      }
    };

    /* =============== LIVELLO 3 · LA SPIAGGIA (1965) =============== */
    var HOLES = [[60, 742, 124, 54], [1032, 742, 120, 54], [1150, 690, 120, 50]], NOW = ['m0', 'm1', 'm2'];
    var beach = {
      bg: 'spiaggia', mem: ['radiolina', 'vespa', 'cartolina', 'mangiadischi'], exitAt: 740, exitMs: 3000,
      fresh: function () { return { spot: rnd(3), cab: rnd(4), nums: mix([4, 7, 9, 12, 15, 18, 21, 23]).slice(0, 4), fr: 640 + rnd(76) * 10, dug: {}, tune: 540 }; },
      goal: function (s) {
        var h = s.has; if (!h.card) return ['fg_s_g1', 'cart', T('fg_s_h1')]; if (!h.key) return h.spade ? ['fg_s_g3', 'm' + s.spot, T('fg_s_h3', { posto: T('fg_s_m' + s.spot) })] : ['fg_s_g2', 'secch', T('fg_s_h2')];
        if (!h.num) return ['fg_s_g4', 'radio', T('fg_s_h4', { numero: s.fr })]; if (!h.vk) return ['fg_s_g5', 'c' + s.cab, T('fg_s_h5', { numero: s.nums[s.cab] })]; return ['fg_s_g6', 'vespa', T('fg_s_h6')];
      },
      slots: function (s) { return K.pips([s.has.spade, s.has.key, s.has.num, s.has.vk, s.has.go]); },
      bag: function (s) { var b = []; if (s.has.spade && !s.has.key) b.push(it(SPADE)); if (s.has.key && !s.has.vk) b.push(it(KEY)); if (s.has.num && !s.has.vk) b.push(memo(TE('fg_s_cab') + ' ' + s.nums[s.cab])); if (s.has.vk) b.push(it(KEY)); return b; },
      hot: function () {
        return [['cart', 268, 606, 92, 76, 'Cartolina sulla sdraio'], ['radio', 462, 676, 128, 104, 'Radiolina'], ['vespa', 600, 510, 282, 232, 'Vespa'], ['c0', 880, 276, 142, 362, 'Prima cabina'], ['c1', 1026, 276, 142, 362, 'Seconda cabina'], ['c2', 1172, 276, 142, 362, 'Terza cabina'], ['c3', 1318, 276, 142, 362, 'Quarta cabina'], ['secch', 950, 686, 108, 108, 'Secchiello'], ['duck', 1322, 724, 72, 72, 'Paperella']]
          .concat(HOLES.map(function (h, i) { return ['m' + i].concat(h, ['Sabbia smossa']); }));
      },
      deco: function (s) {
        return '<div class="ov card3"' + css(284, 622, 58, 42) + '></div><img class="ov sb gone2" src="' + img('sabbia') + '" alt=""' + css(584, 500, 316, 260) + '><img class="ov vsp gone2" src="' + img('vespa') + '" alt=""' + css(596, 512, 286, 230) + '>' + s.nums.map(function (n, i) { return '<b class="ov cabno"' + css(930 + i * 146, 354, 40, 40) + '>' + n + '</b>'; }).join('') + HOLES.map(function (h, i) { return '<i class="ov hole gone2" id="hh' + i + '"' + css(h[0] + 6, h[1] + 4, h[2] - 12, h[3] - 10) + '></i>'; }).join('');
      },
      paint: function (s) { [0, 1, 2].forEach(function (i) { q('#hh' + i).classList.toggle('gone2', !s.dug[i]); }); if (s.has.go) all('.sb,.vsp').forEach(function (e) { e.classList.remove('gone2'); }); },
      open: {
        duck: function () { A.tone(900, .12, 'square', .05, 0, 1300); toast(T('fg_s_duck')); },
        cart: function () { A.paper(); S().has.card = 1; K.remember('cartolina'); K.paint(); show('cart', TE('fg_s_wc'), '<div class="postc"><img src="' + img('liv3') + '" alt=""><p>' + TE('fg_s_card', { posto: T('fg_s_m' + S().spot) }) + '</p></div>' + K.memHTML('cartolina')); },
        secch: function () { var h = S().has; if (h.spade) return toast(T('fg_s_b2')); A.tap(); h.spade = 1; K.paint(); toast(T('fg_s_b1')); },
        m0: function () { dig(0); }, m1: function () { dig(1); }, m2: function () { dig(2); },
        c0: function () { cabin(0); }, c1: function () { cabin(1); }, c2: function () { cabin(2); }, c3: function () { cabin(3); },
        radio: function () {
          var s = S(), drag = false, held = 0, last = 0; K.remember('radiolina'); A.click(); A.duck(true);
          show('radio', TE('fg_s_wr'), '<div class="rad"><img src="' + img('radio') + '" alt="Radiolina a transistor"><div class="dial" id="dl2" role="slider" tabindex="0" aria-label="Sintonia" aria-valuemin="540" aria-valuemax="1500">' + [600, 800, 1000, 1200, 1400].map(function (f) { return '<span style="left:' + pos(f) + '%">' + f + '</span>'; }).join('') + '<i id="nd"></i></div><div class="sig"><i id="sg"></i></div></div><p class="tip" id="rt">' + (s.has.num ? said() : TE('fg_s_r1')) + '</p>');
          function pos(f) { return 3 + (f - 540) / 960 * 94; } function said() { return '«' + TE('fg_s_r3', { numero: s.nums[s.cab] }) + '»'; }
          function near() { return Math.max(0, 1 - Math.abs(s.tune - s.fr) / 130); } var d = q('#dl2');
          function set(f) { s.tune = Math.max(540, Math.min(1500, f)); q('#nd').style.left = pos(s.tune) + '%'; q('#sg').style.width = 6 + near() * 94 + '%'; d.setAttribute('aria-valuenow', Math.round(s.tune)); }
          function at(e) { var r = d.getBoundingClientRect(); set(540 + ((e.clientX - r.left) / r.width * 100 - 3) / 94 * 960); }
          d.addEventListener('pointerdown', function (e) { drag = true; d.setPointerCapture(e.pointerId); at(e); }); d.addEventListener('pointermove', function (e) { if (drag) at(e); }); ['pointerup', 'pointercancel'].forEach(function (x) { d.addEventListener(x, function () { drag = false; }); });
          d.addEventListener('keydown', function (e) { if (e.key === 'ArrowRight') set(s.tune + 10); if (e.key === 'ArrowLeft') set(s.tune - 10); }); set(s.tune);
          var iv = setInterval(function () {
            var n = near(); A.noise(.13, .05 * (1 - n * .9), 1400 + rnd(1800)); if (n > .3 && Math.random() < n) A.tone([523, 659, 784, 880][rnd(4)], .2, 'triangle', .04 * n);
            if (s.has.num) return; if (n > .86) { held++; if (held > 4) { s.has.num = 1; A.good(); put('#rt', '<b>' + said() + '</b>'); K.paint(); } } else { held = 0; put('#rt', TE(n > .4 ? 'fg_s_r2' : 'fg_s_r1')); }
          }, 140); K.onStop(function () { clearInterval(iv); });
        },
        vespa: function () {
          var s = S(); K.remember('vespa'); if (!s.has.vk) { A.tap(); show('vespa', 'Vespa', K.memHTML('vespa', true) + '<p class="tip">' + TE('fg_s_v0') + '</p>'); return; }
          var n = 0, x = 0, t0 = 0, fin = false, dirv = 1; A.click(); show('vespa', 'Vespa', '<div class="vs" id="vs"><img class="im" src="' + img('vespa') + '" alt="Vespa rossa"></div><div class="need"><i id="ni"></i></div><div class="cnt3" id="c3"><i></i><i></i><i></i></div><p class="tip" id="vt">' + TE('fg_s_v1') + '</p><button type="button" class="btn" id="kk">' + TE('fg_s_v2') + '</button>');
          var id = setInterval(function () { if (fin) return; x += dirv * (1.500 + n * .45); if (x > 100) { x = 100; dirv = -1; } if (x < 0) { x = 0; dirv = 1; } q('#ni').style.left = x + '%'; }, 16); K.onStop(function () { clearInterval(id); });
          q('#kk').onclick = function () {
            if (fin) return; A.noise(.18, .3, 260); A.tone(70, .2, 'sawtooth', .09, 0, 50);
            if (x < 36 || x > 64) { A.bad(); n = Math.max(0, n - 1); put('#vt', TE('fg_s_v3')); } else { n++; for (var i = 0; i < 4 + n * 3; i++) A.tone(82, .05, 'sawtooth', .07, A.now() + i * .07); put('#vt', TE(n < 3 ? 'fg_s_v4' : 'fg_s_v5')); }
            all('#c3 i').forEach(function (e, i) { e.className = i < n ? 'on' : ''; });
            if (n >= 3) { fin = true; q('#vs').classList.add('br'); for (var j = 0; j < 40; j++) A.tone(78 + (j % 2) * 8 + j, .06, 'sawtooth', .07, A.now() + .2 + j * .055); wait(function () { s.has.go = 1; K.paint(); K.escape(); }, 1300); }
          };
        }
      }
    };
    /* scavare: si gratta via la sabbia con il dito */
    function dig(i) {
      var s = S(); if (!s.has.spade) { A.tap(); return toast(T('fg_s_d0')); } if (s.dug[i]) return toast(T('fg_s_d3'));
      var ok = i === s.spot, X = 28 + rnd(44), Y = 34 + rnd(34), W = 420, H = 300, G = 21, hit = {}, cnt = 0, down = false, last = null, done = false;
      show('m' + i, TE('fg_s_wd'), '<div class="sand"><div class="find" style="left:' + X + '%;top:' + Y + '%">' + (ok ? KEY : '<svg viewBox="0 0 40 40"><path d="M20 34C8 30 4 18 8 9l12 4 12-4c4 9 0 21-12 25z" fill="#e6c9a6"/><path d="M20 33V13M20 33L12 11M20 33l8-22" stroke="#a9805a" stroke-width="1.500"/></svg><b>' + TE('fg_s_shell') + '</b>') + '</div><canvas id="sc" width="420" height="300"></canvas></div><p class="tip" id="dt">' + TE('fg_s_d1') + '</p>');
      var c = q('#sc'), x = c.getContext('2d'), g = x.createLinearGradient(0, 0, 0, H); g.addColorStop(0, '#e3c594'); g.addColorStop(1, '#cda873'); x.fillStyle = g; x.fillRect(0, 0, W, H);
      for (var k = 0; k < 9000; k++) { x.fillStyle = Math.random() < .5 ? 'rgba(120,84,46,' + Math.random() * .35 + ')' : 'rgba(255,240,205,' + Math.random() * .4 + ')'; x.fillRect(Math.random() * W, Math.random() * H, 1.6, 1.6); }
      x.globalCompositeOperation = 'destination-out'; x.lineCap = 'round'; x.lineWidth = 62;
      function pt(e) { var r = c.getBoundingClientRect(); return [(e.clientX - r.left) / r.width * W, (e.clientY - r.top) / r.height * H]; }
      function rub(p) {
        if (done) return; x.beginPath(); x.moveTo(last[0], last[1]); x.lineTo(p[0] + .1, p[1]); x.stroke(); var n = Math.ceil(Math.hypot(p[0] - last[0], p[1] - last[1]) / 12) + 1;
        for (var j = 0; j <= n; j++) { var a = Math.floor((last[0] + (p[0] - last[0]) * j / n) / G), b = Math.floor((last[1] + (p[1] - last[1]) * j / n) / G); for (var u = -1; u <= 1; u++) for (var v = -1; v <= 1; v++) if (!hit[(a + u) + ',' + (b + v)]) { hit[(a + u) + ',' + (b + v)] = 1; cnt++; } }
        last = p; if (Math.random() < .35) A.noise(.07, .1, 2400); var on = hit[Math.floor(X * W / 100 / G) + ',' + Math.floor(Y * H / 100 / G)]; if (on && cnt > 60) { done = true; found(); }
      }
      c.addEventListener('pointerdown', function (e) { down = true; last = pt(e); c.setPointerCapture(e.pointerId); rub(last); }); c.addEventListener('pointermove', function (e) { if (down) rub(pt(e)); }); ['pointerup', 'pointercancel'].forEach(function (z) { c.addEventListener(z, function () { down = false; }); });
      function found() { s.dug[i] = 1; c.style.transition = 'opacity .5s'; c.style.opacity = .12; if (ok) { s.has.key = 1; A.good(); put('#dt', TE('fg_s_d2')); } else { A.bad(); put('#dt', TE('fg_s_d4')); } K.paint(); closeThen(1900, ok ? 'radio' : ''); }
    }
    function cabin(i) {
      var s = S(); if (!s.has.key) { A.wood(); return toast(T('fg_s_c0')); } if (i !== s.cab || !s.has.num) { A.bad(); return toast(T('fg_s_c1')); }
      A.latch(); A.wood(); show('c' + i, TE('fg_s_cab') + ' ' + s.nums[i], '<div class="drawer">' + (s.has.vk ? '' : thing('vk', KEY, TE('fg_s_vk'), TE('fg_take'))) + '<button type="button" class="thing" data-mem="mangiadischi"><i>45</i><b>Mangiadischi</b><small>' + TE('fg_onemem') + '</small></button></div><p class="tip">' + TE('fg_s_c2') + '</p>');
      if (q('#vk')) q('#vk').onclick = function () { s.has.vk = 1; A.good(); this.classList.add('gone'); this.disabled = true; this.querySelector('small').textContent = T('fg_taken'); K.paint(); };
    }

    /* =============== LIVELLO 4 · LA SALA GIOCHI (1982) =============== */
    var PLACES = ['gun', 'stool', 'pinb'];
    var arcade = {
      bg: 'sala', mem: ['salagiochi', 'cabinato', 'mundial'], exitAt: 150,
      fresh: function () { return { at: rnd(3), code: String(100 + rnd(900)), lose: 0, hi: 0, tried: {} }; },
      goal: function (s) {
        var h = s.has; if (!h.lire) return ['fg_a_g1', PLACES[s.at], T('fg_a_h1', { posto: T('fg_a_p' + s.at) })]; if (!h.tok) return ['fg_a_g2', 'gett', T('fg_a_h2')]; if (!h.plug) return ['fg_a_g3', 'plug', T('fg_a_h3')];
        if (!h.rec) return ['fg_a_g4', 'cab1', T('fg_a_h4')]; return ['fg_a_g5', 'exit', T('fg_a_h5', { codice: s.code.split('').join(' ') })];
      },
      slots: function (s) { return K.pips([s.has.lire, s.has.tok, s.has.plug, s.has.rec, s.has.out]); },
      bag: function (s) { var b = []; if (s.has.lire && !s.has.tok) b.push(memo('500 lire')); if (s.has.tok && !s.has.rec) b.push(it('<i class="lira" style="width:30px;height:30px;background:radial-gradient(circle at 35% 30%,#ffe7a6,#c98d2e 65%,#8f5f18)">G</i>')); if (s.has.rec) b.push(memo(TE('fg_a_prize') + ' ' + s.code)); return b; },
      hot: function () { return [['exit', 40, 100, 214, 590, 'Porta di uscita'], ['gett', 288, 380, 132, 184, 'Macchina dei gettoni'], ['cab1', 452, 245, 206, 467, 'Cabinato Mattoni'], ['cab2', 696, 245, 206, 390, 'Cabinato Cometa'], ['cab3', 932, 245, 206, 467, 'Cabinato Rally 82'], ['plug', 648, 642, 66, 62, 'Presa della corrente'], ['stool', 1160, 616, 104, 130, 'Sgabello'], ['mund', 1284, 146, 162, 214, 'Manifesto Spagna 1982'], ['gun', 1270, 396, 206, 200, 'Gioco del tiro a segno'], ['pinb', 1290, 598, 180, 140, 'Sportello delle monete'], ['neon', 480, 60, 560, 130, 'Insegna al neon']]; },
      deco: function () {
        return '<div class="ov lit"' + css(50, 164, 192, 526) + '></div><div class="ov dr"' + css(50, 164, 192, 526).replace('style="', 'style="background-image:url(\'' + img('sala') + '\');') + '></div><div class="ov neon"' + css(480, 62, 560, 120) + '>' + TE('fg_a_neon') + '</div>'
          + '<div class="ov cs" id="cs1"' + css(479, 328, 158, 130) + '></div><div class="ov cs on"' + css(717, 328, 158, 130) + '><span>COMETA<br><i>' + TE('fg_a_oo') + '</i></span></div><div class="ov cs on"' + css(955, 328, 158, 130) + '><span>RALLY 82<br><i>' + TE('fg_a_oo') + '</i></span></div>'
          + '<i class="ov cord" id="cord"' + css(640, 640, 34, 58) + '></i><i class="ov plug"' + css(664, 652, 34, 34) + '></i>';
      },
      paint: function (s) { q('#cs1').className = 'ov cs' + (s.has.plug ? ' on' : ''); put('#cs1', s.has.plug ? '<span>MATTONI<br><i>' + TE('fg_a_ins') + '</i></span>' : ''); q('#cord').style.opacity = s.has.plug ? 1 : .001; },
      open: {
        neon: function () { K.memory('salagiochi'); }, mund: function () { K.memory('mundial'); }, cab2: function () { K.memory('cabinato'); }, cab3: function () { K.memory('cabinato'); },
        gun: function () { look(0); }, stool: function () { look(1); }, pinb: function () { look(2); },
        plug: function () { var h = S().has; if (h.plug) return toast(T('fg_a_pl2')); h.plug = 1; A.latch(); A.tone(60, .5, 'sawtooth', .05, 0, 240); K.paint(); toast(T('fg_a_pl1')); },
        gett: function () {
          var s = S(); A.tap(); show('gett', TE('fg_a_wg'), '<div class="gett' + (s.has.tok ? ' in' : '') + '" id="gt"><img class="im" src="' + img('gettoniera') + '" alt="Macchina che cambia 500 lire in gettoni">' + (s.has.lire ? '<div class="note5">500 LIRE</div>' : '') + '<i class="lira tok" style="background:radial-gradient(circle at 35% 30%,#ffe7a6,#c98d2e 65%,#8f5f18)">G</i></div><p class="tip" id="gm">' + TE(s.has.tok ? 'fg_a_t2' : s.has.lire ? 'fg_a_t1' : 'fg_a_t0') + '</p>' + (s.has.lire && !s.has.tok ? '<button type="button" class="btn" id="gb">' + TE('fg_a_tb') + '</button>' : ''));
          if (q('#gb')) q('#gb').onclick = function () { this.disabled = true; q('#gt').classList.add('in'); A.noise(.8, .06, 700); wait(function () { for (var i = 0; i < 6; i++) A.tone(2100 + rnd(900), .12, 'triangle', .07, A.now() + i * .09); s.has.tok = 1; put('#gm', TE('fg_a_t2')); q('#gb').remove(); K.paint(); closeThen(1600, s.has.plug ? 'cab1' : 'plug'); }, 1100); };
        },
        cab1: function () { var h = S().has; if (!h.plug) { A.tap(); return toast(T('fg_a_c0')); } if (!h.tok) { A.tap(); return toast(T('fg_a_c1')); } play(); },
        exit: function () {
          var s = S(), n = ''; if (!s.has.rec) { A.bad(); return toast(T('fg_a_x0')); } A.tap();
          show('exit', TE('fg_a_wx'), '<p class="num" id="xn" style="font-size:44px">_ _ _</p><div class="rem" id="xk">' + [1, 2, 3, 4, 5, 6, 7, 8, 9, 0].map(function (k) { return '<button type="button" data-k="' + k + '">' + k + '</button>'; }).join('') + '</div><p class="tip" id="xt">' + TE('fg_a_x1') + '</p>');
          q('#xk').onclick = function (e) { var b = e.target.closest('[data-k]'); if (!b || n.length > 2) return; A.beep(); n += b.getAttribute('data-k'); q('#xn').textContent = (n + '___').slice(0, 3).split('').join(' '); if (n.length === 3) wait(function () { if (n === s.code) { s.has.out = 1; K.paint(); K.escape(); } else { A.bad(); n = ''; q('#xn').textContent = '_ _ _'; put('#xt', TE('fg_a_x2')); } }, 350); };
        }
      }
    };
    function look(i) { var s = S(); if (s.has.lire) return toast(T('fg_a_l2')); if (i === s.at) { s.has.lire = 1; A.good(); K.paint(); toast(T('fg_a_l1', { posto: T('fg_a_p' + i) })); } else { A.tap(); toast(T('fg_a_l0', { posto: T('fg_a_p' + i) })); } }
    /* il gioco dentro al gioco: racchetta e mattoncini. Dopo ogni sconfitta il record si abbassa e la racchetta si allarga */
    function play() {
      var s = S(), W = 300, H = 330, goalP = s.has.rec ? 9990 : Math.max(350, 800 - s.lose * 150);
      show('cab1', 'Mattoni', '<div class="arcade"><canvas id="cv" width="600" height="660"></canvas></div><p class="tip" id="ct2">' + TE('fg_a_m1', { record: K.num(goalP) }) + '</p><div id="ix"></div>'); if (s.has.rec) return initials(true);
      var c = q('#cv'), x = c.getContext('2d'); x.scale(2, 2); var pw = 58 + s.lose * 12, px = W / 2, bx = W / 2, by = H - 40, vx = 0, vy = 0, sp = 165, pts = 0, lives = 3, go = false, over = false, last = 0, raf = 0, left = 0, right = 0, C2 = ['#c8402f', '#dd7a34', '#e0a72e', '#4f9a5b', '#3f74b8'], br = [], sparks = [];
      function wall() { br = []; for (var r = 0; r < 5; r++) for (var k = 0; k < 8; k++) br.push({ x: 8 + k * 35.7, y: 42 + r * 15, c: C2[r], p: 50 - r * 10 }); } wall(); A.duck(true);
      function start() { if (over || go) return; go = true; var a = (Math.random() * .8 - .4); vx = Math.sin(a) * sp; vy = -Math.cos(a) * sp; }
      function move(e) { var r = c.getBoundingClientRect(); px = Math.max(pw / 2, Math.min(W - pw / 2, (e.clientX - r.left) / r.width * W)); }
      c.addEventListener('pointerdown', function (e) { c.setPointerCapture(e.pointerId); move(e); start(); }); c.addEventListener('pointermove', move);
      var kd = function (e) { var on = e.type === 'keydown'; if (e.key === 'ArrowLeft') left = on; else if (e.key === 'ArrowRight') right = on; else if (on && (e.key === ' ' || e.key === 'ArrowUp') && !(e.composedPath()[0].tagName === 'BUTTON')) start(); else return; e.preventDefault(); }; document.addEventListener('keydown', kd); document.addEventListener('keyup', kd); K.onStop(function () { document.removeEventListener('keydown', kd); document.removeEventListener('keyup', kd); cancelAnimationFrame(raf); });
      function end(won) { over = true; go = false; if (won) { A.good(); s.hi = pts; s.has.rec = 1; put('#ct2', TE('fg_a_m3')); K.paint(); wait(function () { initials(false); }, 900); } else { s.lose++; K.save(); A.bad(); put('#ct2', TE('fg_a_m2')); put('#ix', '<button type="button" class="btn" id="rg">' + TE('fg_a_mb') + '</button>'); q('#rg').onclick = function () { play(); }; } }
      function tick(t) {
        raf = requestAnimationFrame(tick); var dt = last ? Math.min(.03, (t - last) / 1000) : 0; last = t; if (left) px = Math.max(pw / 2, px - 260 * dt); if (right) px = Math.min(W - pw / 2, px + 260 * dt);
        if (!go) { if (!over) { bx = px; by = H - 31; } } else {
          bx += vx * dt; by += vy * dt; if (bx < 5) { bx = 5; vx = Math.abs(vx); A.tone(300, .03, 'square', .02); } if (bx > W - 5) { bx = W - 5; vx = -Math.abs(vx); A.tone(300, .03, 'square', .02); } if (by < 31) { by = 31; vy = Math.abs(vy); }
          if (vy > 0 && by > H - 31 && by < H - 14 && Math.abs(bx - px) < pw / 2 + 5) { var a = (bx - px) / (pw / 2) * 1.05; vx = Math.sin(a) * sp; vy = -Math.cos(a) * sp; by = H - 31; A.tone(220, .05, 'square', .035); }
          for (var i = 0; i < br.length; i++) { var b = br[i]; if (bx > b.x - 5 && bx < b.x + 39 && by > b.y - 5 && by < b.y + 17) { var ox = Math.min(bx - b.x + 5, b.x + 39 - bx), oy = Math.min(by - b.y + 5, b.y + 17 - by); if (ox < oy) vx = -vx; else vy = -vy; br.splice(i, 1); pts += b.p; for (var z = 0; z < 6; z++) sparks.push([b.x + 17, b.y + 6, rnd(120) - 60, rnd(120) - 80, .4, b.c]); A.tone(520 + b.p * 8, .06, 'square', .035); sp = Math.min(270, sp + 2.4); var m = Math.hypot(vx, vy); vx *= sp / m; vy *= sp / m; if (pts >= goalP) return end(true); if (!br.length) wall(); break; } }
          if (by > H + 8) { lives--; go = false; A.tone(180, .4, 'square', .05, 0, 60); if (!lives) return end(false); }
        }
        draw(dt);
      }
      function draw(dt) {
        x.fillStyle = '#070b1a'; x.fillRect(0, 0, W, H); x.fillStyle = '#121a38'; x.fillRect(0, 0, W, 26); x.font = '700 12px ui-monospace,Menlo,monospace'; x.textBaseline = 'middle'; x.textAlign = 'left'; x.fillStyle = '#ffe08a'; x.fillText('PUNTI ' + pts, 8, 14); x.textAlign = 'center'; x.fillStyle = '#8fb0ff'; x.fillText('RECORD ' + goalP, W / 2 + 14, 14); for (var l = 0; l < lives; l++) { x.fillStyle = '#ff7a4d'; x.beginPath(); x.arc(W - 12 - l * 13, 13, 4, 0, 7); x.fill(); }
        br.forEach(function (b) { x.fillStyle = b.c; x.fillRect(b.x, b.y, 34, 12); x.fillStyle = 'rgba(255,255,255,.28)'; x.fillRect(b.x, b.y, 34, 2.5); x.fillStyle = 'rgba(0,0,0,.28)'; x.fillRect(b.x, b.y + 9.5, 34, 2.5); });
        sparks = sparks.filter(function (p) { p[0] += p[2] * dt; p[1] += p[3] * dt; p[3] += 300 * dt; p[4] -= dt; x.globalAlpha = Math.max(0, p[4] * 2.5); x.fillStyle = p[5]; x.fillRect(p[0], p[1], 3, 3); return p[4] > 0; }); x.globalAlpha = 1;
        x.fillStyle = '#e8ecff'; x.fillRect(px - pw / 2, H - 25, pw, 8); x.fillStyle = '#ff7a4d'; x.fillRect(px - pw / 2, H - 25, 7, 8); x.fillRect(px + pw / 2 - 7, H - 25, 7, 8); x.fillStyle = '#fff'; x.beginPath(); x.arc(bx, by, 5, 0, 7); x.fill();
        if (!go && !over) { x.textAlign = 'center'; x.fillStyle = '#fff'; x.fillText(T('fg_a_tap'), W / 2, 190); } x.fillStyle = 'rgba(0,0,0,.13)'; for (var y = 0; y < H; y += 3) x.fillRect(0, y, W, 1);
      }
      raf = requestAnimationFrame(tick);
      function initials(old) {
        cancelAnimationFrame(raf); var AB = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ', nk = (s.nick || 'AAA').toUpperCase().replace(/[^A-Z]/g, '') + 'AAA', v = [0, 1, 2].map(function (i) { return Math.max(0, AB.indexOf(nk.charAt(i))); });
        q('.arcade').innerHTML = '<div style="padding:18px 10px;color:#8fb0ff;font:700 17px/1.6 ui-monospace,Menlo,monospace">' + TE('fg_a_new') + '<br><span style="color:#ffe08a;font-size:28px">' + K.num(s.hi) + '</span></div>'; if (old) return prize();
        put('#ct2', TE('fg_a_ini')); put('#ix', '<div class="ini">' + v.map(function (n, i) { return '<div><button type="button" data-i="' + i + '" data-d="-1" aria-label="Lettera prima">▲</button><b>' + AB[n] + '</b><button type="button" data-i="' + i + '" data-d="1" aria-label="Lettera dopo">▼</button></div>'; }).join('') + '</div><button type="button" class="btn" id="iok">' + TE('fg_a_iok') + '</button>');
        q('.ini').onclick = function (e) { var b = e.target.closest('button'); if (!b) return; var i = +b.getAttribute('data-i'); v[i] = (v[i] + +b.getAttribute('data-d') + 26) % 26; all('.ini b')[i].textContent = AB[v[i]]; A.beep(); }; q('#iok').onclick = function () { A.good(); prize(); };
      }
      function prize() { put('#ix', '<p class="num" style="font-size:44px">' + s.code.split('').join(' ') + '</p>'); put('#ct2', TE('fg_a_code')); }
    }

    /* =============== LIVELLO 5 · LA STRADA (1980) =============== */
    var BAL = [[150, 252], [470, 262], [790, 196]];
    var street = {
      bg: 'strada', mem: ['supersantos', 'invicta', 'campana', 'minuto'], exitAt: 720, exitMs: 3400,
      fresh: function () { var n = mix(['Esposito', 'Russo', 'Bianchi', 'Romano', 'Colombo', 'Ferrari', 'Ricci', 'Greco', 'Marino', 'Conti']).slice(0, 6); return { bal: rnd(3), names: n, bagp: rnd(2), air: 20, goals: 0, miss: 0 }; },
      goal: function (s) {
        var h = s.has; if (!h.ball) return ['fg_c_g1', 'citof', T('fg_c_h1', { nome: s.names[3 + s.bal] })]; if (!h.pump) return ['fg_c_g2', s.bagp ? 'zb' : 'za', T('fg_c_h2', { zaino: T(s.bagp ? 'fg_c_zb' : 'fg_c_za') })];
        if (!h.full) return ['fg_c_g3', 'ball', T('fg_c_h3')]; return ['fg_c_g4', 'goal', T('fg_c_h4')];
      },
      slots: function (s) { return K.pips([s.has.ball, s.has.pump, s.has.full, s.goals > 2]); },
      bag: function (s) { var b = []; if (s.has.ball) b.push(it('<img src="' + img('palla') + '" alt="Pallone" style="transform:scaleY(' + (s.has.full ? 1 : .72) + ')">')); if (s.has.pump && !s.has.full) b.push(memo(TE('fg_c_pump'))); return b; },
      hot: function (s) { return [['citof', 280, 408, 86, 126, 'Citofono'], ['b0', 40, 170, 246, 150, 'Balcone a sinistra'], ['b1', 362, 170, 236, 130, 'Balcone al centro'], ['b2', 668, 176, 236, 74, 'Balcone a destra'], ['goal', 590, 290, 270, 380, 'Saracinesca, la porta da calcio'], ['za', 466, 562, 120, 146, 'Zaino colorato'], ['zb', 864, 562, 104, 146, 'Zaino rosso'], ['camp', 184, 682, 136, 134, 'Campana disegnata con il gesso'], ['rad', 1150, 500, 110, 78, 'Radio sul davanzale'], ['ball', 676, 700, 96, 96, 'Pallone'], ['dog', 1010, 610, 130, 190, 'Cane']]; },
      deco: function (s) {
        return '<div class="ov stencil"' + css(560, 330, 320, 170) + '>' + TE('fg_c_sign') + '</div><img class="ov ballk" id="bk" src="' + img('palla') + '" alt=""' + css(BAL[s.bal][0], BAL[s.bal][1], 46, 46) + '><img class="ov" src="' + img('radio') + '" alt=""' + css(1166, 506, 82, 66) + '><img class="ov" id="bg2" src="' + img('palla') + '" alt=""' + css(686, 716, 70, 70) + '><img class="ov dogs" id="dg" src="' + img('dog') + '" alt=""' + css(1016, 618, 118, 172) + '><div class="ov sun"></div>';
      },
      paint: function (s) { q('#bk').style.display = s.has.ball ? 'none' : ''; var b = q('#bg2'); b.style.display = s.has.ball ? '' : 'none'; b.style.transform = s.has.full ? '' : 'translateY(14%) scaleY(.7)'; q('[data-o="ball"]').hidden = !s.has.ball; },
      open: {
        b0: function () { balc(0); }, b1: function () { balc(1); }, b2: function () { balc(2); }, camp: function () { K.memory('campana'); }, rad: function () { K.memory('minuto'); }, dog: function () { A.tone(330, .12, 'sawtooth', .07, 0, 190); A.tone(300, .12, 'sawtooth', .07, A.now() + .2, 170); toast(T('fg_c_dog')); },
        za: function () { zaino(0); }, zb: function () { zaino(1); },
        citof: function () {
          var s = S(); A.tap(); show('citof', TE('fg_c_wc'), '<div class="bell" id="bl">' + [3, 4, 5, 0, 1, 2].map(function (i) { return '<button type="button" data-n="' + i + '"><span>' + esc(s.names[i]) + '<small>' + TE(i > 2 ? 'fg_c_f1' : 'fg_c_f0') + ' ' + TE('fg_c_s' + i % 3) + '</small></span><i></i></button>'; }).join('') + '</div><p class="tip" id="bt">' + TE(s.has.ball ? 'fg_c_b3' : 'fg_c_b0') + '</p>');
          var busy = false; q('#bl').onclick = function (e) {
            var b = e.target.closest('[data-n]'); if (!b || busy) return; busy = true; var n = +b.getAttribute('data-n'); A.tone(150, .55, 'sawtooth', .07); put('#bt', '…');
            wait(function () { busy = false; if (n === 3 + s.bal && !s.has.ball) { put('#bt', TE('fg_c_b2')); A.good(); wait(function () { K.shut(); K.lookAt('ball'); var k = q('#bk'), p = q('#room'); if (k) k.style.transform = 'translateY(' + p.clientHeight * (716 - BAL[s.bal][1]) / 820 + 'px)'; setTimeout(function () { if (S() !== s) return; A.tone(110, .16, 'sine', .3, 0, 60); s.has.ball = 1; K.paint(); toast(T('fg_c_flat')); }, 950); }, 2400); } else { A.tap(); put('#bt', TE(s.has.ball ? 'fg_c_b3' : 'fg_c_b1')); } }, 1000);
          };
        },
        ball: function () {
          var s = S(); if (s.has.full) return street.open.goal(); K.remember('supersantos'); if (!s.has.pump) { A.tap(); show('ball', 'Super Santos', '<div class="pball" style="margin:0 auto;transform:scaleY(.7)"><img src="' + img('palla') + '" alt="Pallone sgonfio"></div><p class="tip">' + TE('fg_c_p0') + '</p>' + K.memHTML('supersantos', true).replace(/<img class="obj"[^>]*>/, '')); return; }
          var y = 0, y0 = 0, base = 0, drag = false, max = 0, busy = false; A.tap();
          show('ball', TE('fg_c_wp'), '<div class="pump"><div class="pp" id="pp"><div class="rod" id="rod"></div><div class="cyl"></div><div class="foot2"></div></div><div class="pball" id="pb"><img src="' + img('palla') + '" alt="Pallone"></div></div><div class="need"><i id="pn"></i></div><p class="tip" id="pt2">' + TE('fg_c_p1') + '</p><button type="button" class="line" id="pg">' + TE('fg_c_pb') + '</button> <button type="button" class="btn" id="pf">' + TE('fg_c_pf') + '</button>');
          function sh() { q('#rod').style.transform = 'translateY(' + y + 'px)'; q('#pb').style.transform = 'scale(' + Math.min(1.12, .94 + s.air / 900) + ',' + Math.min(1.12, .6 + s.air / 125) + ')'; q('#pn').style.left = Math.min(100, s.air) + '%'; }
          function stroke(d) { s.air += d / 80 * 9; if (Math.random() < .5) A.noise(.07, .12, 700); if (s.air > 96) { s.air = 30; A.noise(1.1, .2, 2600); put('#pt2', TE('fg_c_p3')); drag = false; y = 0; } sh(); }
          var pp = q('#pp'); pp.addEventListener('pointerdown', function (e) { drag = true; y0 = e.clientY; base = y; pp.setPointerCapture(e.pointerId); }); pp.addEventListener('pointermove', function (e) { if (!drag) return; var n = Math.max(0, Math.min(80, base + e.clientY - y0)), d = n - y; y = n; if (d > 0) stroke(d); else sh(); }); ['pointerup', 'pointercancel'].forEach(function (x) { pp.addEventListener(x, function () { drag = false; y = 0; sh(); }); });
          q('#pg').onclick = function () { if (busy) return; busy = true; y = 80; stroke(80); wait(function () { y = 0; sh(); busy = false; }, 180); };
          q('#pf').onclick = function () { if (s.air < 38) return put('#pt2', TE('fg_c_p2')); if (s.air > 62) { s.air -= 14; A.noise(.4, .15, 2600); sh(); return put('#pt2', TE('fg_c_p4')); } s.has.full = 1; A.good(); put('#pt2', TE('fg_c_p5')); K.paint(); closeThen(1300, 'goal'); }; sh();
        },
        goal: function () { var s = S(); if (!s.has.full) { A.tap(); return toast(T('fg_c_no')); } rigori(); }
      }
    };
    function balc(i) { var s = S(); A.tap(); toast(i === s.bal && !s.has.ball ? T('fg_c_bal', { lato: T('fg_c_s' + i) }) : T('fg_c_bal0')); }
    function zaino(i) {
      var s = S(), here = i === s.bagp && !s.has.pump; A.wood(); if (!i) K.remember('invicta');
      show(i ? 'zb' : 'za', TE(i ? 'fg_c_zb' : 'fg_c_za'), '<div class="drawer">' + (here ? thing('pu', '<svg viewBox="0 0 40 40"><path d="M10 8h20M20 8v12" stroke="#c98a5a" stroke-width="4" stroke-linecap="round"/><rect x="15" y="17" width="10" height="17" rx="2" fill="#5b86c4"/><path d="M11 36h18" stroke="#26221f" stroke-width="4"/></svg>', TE('fg_c_pump'), TE('fg_take')) : '<div class="thing"><i>✎</i><b>' + TE('fg_c_book') + '</b></div>') + '<div class="thing"><i>½</i><b>' + TE('fg_c_snack') + '</b></div></div>' + (i ? '' : K.memHTML('invicta', false)));
      if (q('#pu')) q('#pu').onclick = function () { s.has.pump = 1; A.good(); this.classList.add('gone'); this.disabled = true; this.querySelector('small').textContent = T('fg_taken'); K.paint(); };
    }
    /* rigori: si tira trascinando dal pallone verso la porta; in porta c'è il cane */
    function rigori() {
      var s = S(), dx = 50, dirv = 1, shot = null, start = null, over = false; s.goals = Math.min(s.goals, 2);
      show('goal', TE('fg_c_wg'), '<div class="pen" id="pe" style="background-image:url(\'' + img('strada') + '\')"><img class="dog" id="pd" src="' + img('dog') + '" alt=""><svg class="aim" viewBox="0 0 100 71.700" preserveAspectRatio="none"><path id="am" stroke="#fff6e2" stroke-width=".9" stroke-dasharray="2 1.600" fill="none" opacity=".9"/></svg><img class="bl" id="pbk" src="' + img('palla') + '" alt="Pallone"><div class="say" id="sy"></div></div><div class="cnt3" id="c3">' + [0, 1, 2].map(function (i) { return '<i class="' + (i < s.goals ? 'on' : '') + '"></i>'; }).join('') + '</div><p class="tip" id="gt2">' + TE('fg_c_r1') + '</p><button type="button" class="line" id="kb">' + TE('fg_c_rb') + '</button>');
      var p = q('#pe'), dog = q('#pd'), b = q('#pbk'), L = 26.5, R = 73.500, t = 0;
      function loc(e) { var r = p.getBoundingClientRect(); return [(e.clientX - r.left) / r.width * 100, (e.clientY - r.top) / r.height * 100]; }
      function ball(x, y, z) { b.style.left = x + '%'; b.style.top = y + '%'; b.style.transform = 'scale(' + z + ') rotate(' + t * 260 + 'deg)'; } ball(50, 86, 1);
      function say(k) { var e = q('#sy'); e.innerHTML = TE(k); e.classList.add('on'); wait(function () { e.classList.remove('on'); }, 1100); }
      function kickTo(x, y) { if (shot || over) return; shot = { x: x, y: y, t: 0 }; A.tone(130, .14, 'sine', .32, 0, 60); A.noise(.05, .2, 1200); q('#am').setAttribute('d', ''); }
      p.addEventListener('pointerdown', function (e) { if (shot || over) return; start = loc(e); p.setPointerCapture(e.pointerId); });
      function dest(l) { var vx = l[0] - start[0], vy = l[1] - start[1]; if (vy > -5) return null; var k = Math.min(1.15, Math.max(.45, -vy / 38)); return [50 + vx / -vy * 38 * 1.02, 86 - 46 * k]; }
      p.addEventListener('pointermove', function (e) { if (!start || shot) return; var d = dest(loc(e)); q('#am').setAttribute('d', d ? 'M50 ' + 86 * .717 + 'L' + d[0] + ' ' + d[1] * .717 : ''); });
      p.addEventListener('pointerup', function (e) { if (!start) return; var d = dest(loc(e)); start = null; if (d) kickTo(d[0], d[1]); else put('#gt2', TE('fg_c_r1')); }); p.addEventListener('pointercancel', function () { start = null; });
      q('#kb').onclick = function () { kickTo(dx > 50 ? 33 + rnd(6) : 62 + rnd(6), 48 + rnd(8)); };
      var last = 0, raf = 0; K.onStop(function () { cancelAnimationFrame(raf); });
      (function loop(now) {
        raf = requestAnimationFrame(loop); var dt = last ? Math.min(.04, (now - last) / 1000) : 0; last = now; t += shot ? dt * 3 : 0; if (over) return;
        var v = Math.max(12, 20 + s.goals * 8 - s.miss * 2); if (shot && shot.t < .5) { if (Math.abs(shot.x - dx) > 1 && shot.x > L && shot.x < R) dx += Math.sign(shot.x - dx) * v * .8 * dt; } else if (!shot) { dx += dirv * v * dt; if (dx > 66) dirv = -1; if (dx < 34) dirv = 1; }
        dog.style.left = dx + '%'; dog.style.transform = (dirv > 0 ? 'scaleX(-1)' : '') + (shot ? ' translateY(-12%)' : ' translateY(' + -Math.abs(Math.sin(now / 110)) * 3 + '%)');
        if (shot) { shot.t += dt; var k = Math.min(1, shot.t / .55); ball(50 + (shot.x - 50) * k, 86 + (shot.y - 86) * k - Math.sin(k * Math.PI) * 9, 1 - k * .42); if (k >= 1 && !shot.d) { shot.d = 1; judge(); } }
      })(0);
      function judge() {
        var x = shot.x, y = shot.y, sv = Math.abs(x - dx) < 9 && y > 38;
        if (sv) { s.miss++; say('fg_c_sv'); A.tone(330, .12, 'sawtooth', .08, 0, 190); } else if (x < L || x > R) { s.miss++; say('fg_c_out'); A.bad(); } else if (y < 33) { s.miss++; say('fg_c_high'); A.bad(); }
        else { s.goals++; say('fg_c_goal'); A.noise(.25, .35, 420); A.good(); all('#c3 i').forEach(function (e, i) { e.className = i < s.goals ? 'on' : ''; }); K.paint(); }
        if (s.goals >= 3) { over = true; put('#gt2', '<b>' + TE('fg_c_mum') + '</b>'); q('#kb').remove(); wait(K.escape, 2600); return; } K.save();
        wait(function () { shot = null; t = 0; ball(50, 86, 1); }, 1150);
      }
    }
    return [bar, beach, arcade, street];
  }
};
