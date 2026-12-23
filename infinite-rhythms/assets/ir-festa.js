/* =====================================================================
   LA FESTA IN GARAGE — il gioco (caricato da ir.js solo in ?gioco=festa)
   Gli invitati chiedono, chi gioca sceglie la cassetta giusta tra canzoni vere del sito, la pista si riempie. Cinque livelli in fila (LV).
   Tutto vive in uno Shadow DOM: gli stili del sito non toccano il gioco e viceversa.
   Ordine: aspetto → utilità → suoni e musica → regole → festa in corso → guasti → inizio, tra una festa e l'altra, fine.
   Le canzoni sono quelle vere (4.26.219): suonano sul telo del proiettore (TV), un lettore di YouTube sempre visibile, largo e alto almeno 200 px e mai coperto.
   Se il video non parte (senza consenso, senza rete, video bloccato) suona una base originale del browser (Web Audio) e il gioco va avanti.
   ===================================================================== */
window.IRFesta = (function () {
  'use strict';
  var C, host, root, box, api, pool = [], S = null, G = null, raf = 0, cleanup = [], font = 0;
  var LS = 'irFesta1', reduce = window.matchMedia && matchMedia('(prefers-reduced-motion: reduce)').matches;
  /* le cinque feste: y = anno (canzoni uscite fino ad allora), dur = secondi (gli stessi di ir_fs_dur in festa.php), goal = persone in pista a mezzanotte,
     max = invitati insieme, n = cassette sul tavolo, pat = secondi di pazienza, ev = ogni quanti secondi arriva qualcuno, dr = ogni quanti secondi uno si stanca ed esce dalla pista, k = richieste possibili, br = quando si rompe qualcosa */
  var LV = [
    { y: 1985, dur: 100, goal: 6, dr: 16, max: 2, n: 4, pat: 24, ev: 7, k: ['it', 'rock', 'hit', 'dance', 'cart', 'art', 'dec', 'una', 'ini'], br: [.5], light: '255,120,70' },
    { y: 1987, dur: 110, goal: 7, dr: 13, max: 2, n: 4, pat: 21, ev: 6.2, k: ['it', 'rock', 'hit', 'dance', 'cart', 'art', 'dec', 'lento', 'una', 'ini', 'old'], br: [.45], light: '255,90,120' },
    { y: 1989, dur: 120, goal: 8, dr: 11, max: 3, n: 4, pat: 21, ev: 5.6, k: ['it', 'rock', 'hit', 'dance', 'cart', 'art', 'dec', 'lento', 'una', 'ini', 'old', 'yr', 'pre'], br: [.35, .72], light: '120,120,255' },
    { y: 1991, dur: 130, goal: 9, dr: 9.5, max: 3, n: 6, pat: 20, ev: 5.2, k: ['it', 'rock', 'hit', 'dance', 'cart', 'art', 'dec', 'lento', 'una', 'ini', 'old', 'new', 'yr', 'pre'], br: [.3, .68], light: '255,160,70' },
    { y: 1994, dur: 140, goal: 10, dr: 8.5, max: 3, n: 6, pat: 20, ev: 4.8, k: ['house', 'dance', 'rock', 'it', 'hit', 'art', 'dec', 'lento', 'una', 'ini', 'old', 'new', 'yr', 'pre'], br: [.3, .66], light: '200,80,255' }
  ];
  var PAPER = ['#efe6cf', '#f3dcae', '#dfe6e4', '#f0d3cb', '#e4e0ef', '#dbe6c9'], BAND = ['#c8402f', '#2f6f9e', '#e08a2e', '#4d8a55', '#7a4a93', '#c23c70'];
  /* posti in pista, nella striscia in basso: x %, piedi % dal basso, altezza % della striscia; dal fondo verso davanti */
  var SPOT = [[46, 13, 72], [62, 13, 71], [30, 13, 71], [77, 13, 72], [15, 13, 72], [54, 7, 80], [38, 7, 80], [70, 7, 80], [23, 7, 80], [86, 7, 79], [7, 7, 79], [47, 1, 86], [62, 1, 86], [31, 1, 86]];
  /* gli invitati: persone inventate, generate da Andrea. pL-N.webp = persona N con la luce del livello L (1-8 ballano, 9-12 chiamano, 13 e 14 coppie), hN.webp = la faccia nel fumetto; qui larghezza e altezza */
  var PP = [[190, 435], [178, 440], [157, 427], [170, 458], [209, 497], [188, 445], [205, 486], [187, 454], [163, 445], [197, 486], [199, 436], [181, 471], [182, 457], [185, 455]];
  var FACE = { f: [9, 11, 1, 3, 6, 8], m: [10, 12, 2, 4, 5, 7] };

  /* ---------- aspetto ---------- */
  var CSS_TXT = [
    ':host{display:block;color:#f4f1ea;font-family:var(--ir-body,system-ui,sans-serif);text-align:left;-webkit-text-size-adjust:100%}*{box-sizing:border-box;margin:0;padding:0}[hidden]{display:none!important}',
    'button,input{font:inherit;color:inherit}button{cursor:pointer;touch-action:manipulation;-webkit-tap-highlight-color:transparent;background:none;border:0}:focus-visible{outline:2px solid #e9b48a;outline-offset:2px}img{max-width:100%;display:block}a{color:#e9b48a}ol{list-style:none}',
    'h2,h3{font-family:var(--cam-display,Georgia,serif);font-weight:700;letter-spacing:-.01em;line-height:1.08}em{font-style:normal;color:#e9b48a}',
    '.btn,.line{display:inline-flex;align-items:center;justify-content:center;min-height:46px;padding:0 20px;border-radius:7px;border:1px solid #8c4f26;background:linear-gradient(#262220,#151312);color:#f4e4d4;text-transform:uppercase;letter-spacing:.09em;font-size:13px;font-weight:700;box-shadow:inset 0 1px 0 rgba(255,235,215,.12),0 3px 0 #0a0908;transition:transform .08s}.btn:active,.line:active{transform:translateY(2px)}.btn:before{content:"";width:8px;height:8px;border-radius:50%;background:#e8792f;margin-right:11px;flex:none;box-shadow:0 0 7px rgba(232,121,47,.7)}.btn:disabled{opacity:.55}.line{border-color:#4a403a;color:#cfc6ba}',
    /* festa in corso */
    '.game{position:relative;max-width:max(560px,calc((100vh - 385px)*2));margin:0 auto;border:1px solid #33291f;border-radius:14px;overflow:hidden;background:#0e0c0b;user-select:none;-webkit-user-select:none}',
    '.hud{display:flex;align-items:center;gap:10px;height:52px;padding:0 6px 0 12px;background:linear-gradient(#1d1917,#141110)}.hud small{display:block;font-size:12px;color:#a8a398;line-height:1.15}.hud b{font-size:19px;line-height:1.1;font-variant-numeric:tabular-nums}.hud>div{white-space:nowrap}.clk b{color:#ff9b57}.meter{flex:1;min-width:0}.meter i{display:block;position:relative;height:8px;margin-top:4px;border-radius:4px;background:#2b2320}.meter i u{position:absolute;left:0;top:0;bottom:0;border-radius:4px;background:#c25e20;transition:width .3s}.meter.ok i u{background:#4f9a5b}.meter i s{position:absolute;top:-3px;bottom:-3px;width:2px;background:#f4e4d4}.pts{text-align:right}.ic{width:40px;height:44px;display:grid;place-items:center;color:#cfc6ba;flex:none}.ic svg{width:22px;height:22px}',
    '.stage{position:relative;--tv:218px;--fh:clamp(112px,calc(100svh - 406px - var(--cr)),190px);height:calc(var(--tv) + var(--fh));overflow:hidden;background:#0b0908;--b:.55s}.tv{position:absolute;z-index:4;left:6px;top:6px;width:214px;height:212px;padding:6px 6px 5px;border-radius:3px;background:#d9d6cd;box-shadow:0 10px 26px rgba(0,0,0,.6),0 0 34px rgba(var(--l),.35)}.tv:before,.tv:after{content:"";position:absolute;left:-4px;right:-4px;height:7px;border-radius:4px;background:linear-gradient(#77726a,#2c2926 60%,#171513)}.tv:before{top:-4px}.tv:after{bottom:-3px;height:5px}.scr{width:202px;height:201px;background:#000;overflow:hidden}.scr ::slotted(*){display:block;width:100%;height:100%}.ask{position:absolute;z-index:3;left:226px;right:5px;top:16px;height:212px;display:flex;flex-direction:column;gap:13px;transition:opacity .2s}.ko .ask{opacity:.25}.bg{position:absolute;inset:0;width:100%;height:100%;max-width:none;object-fit:cover;object-position:50% 70%}',
    '.lamp{position:absolute;inset:0;pointer-events:none;mix-blend-mode:screen;opacity:.75}.lamp i{position:absolute;top:-30%;width:90%;height:150%;border-radius:50%;background:radial-gradient(closest-side,rgba(var(--c),.5),rgba(var(--c),0));animation:sw calc(var(--b)*8) ease-in-out infinite alternate}.lamp i:nth-child(1){left:-30%;--c:255,60,50}.lamp i:nth-child(2){left:5%;--c:var(--l);animation-delay:calc(var(--b)*-3)}.lamp i:nth-child(3){left:40%;--c:60,110,255;animation-delay:calc(var(--b)*-6)}@keyframes sw{to{transform:translateX(28%) scale(1.150)}}.pulse{position:absolute;inset:0;z-index:2;pointer-events:none;background:radial-gradient(75% 55% at 50% 78%,rgba(var(--l),.26),transparent);mix-blend-mode:screen;animation:pu var(--b) ease-out infinite}@keyframes pu{0%{opacity:1}100%{opacity:.15}}.slow .lamp{opacity:.4}.mist{display:none}.l5 .mist{display:block;position:absolute;left:-20%;right:-20%;bottom:0;height:calc(var(--fh)*.5);z-index:2;pointer-events:none;background:radial-gradient(30% 45% at 25% 70%,rgba(214,90,240,.34),transparent),radial-gradient(34% 40% at 62% 62%,rgba(120,80,255,.34),transparent),radial-gradient(28% 36% at 84% 78%,rgba(230,80,200,.3),transparent),linear-gradient(transparent,rgba(120,40,200,.22) 60%,transparent);animation:mi 9s ease-in-out infinite alternate}@keyframes mi{to{transform:translateX(9%)}}.l5 .d{-webkit-box-reflect:below -3px linear-gradient(transparent 72%,rgba(0,0,0,.32))}',
    '#fl{position:absolute;left:0;right:0;bottom:0;height:var(--fh);z-index:1}.d{position:absolute;transition:opacity .5s,transform .6s;transform-origin:50% 100%}.d img{width:100%;height:100%;max-width:none;transform-origin:50% 100%;animation:bob calc(var(--b)*2) ease-in-out infinite;animation-delay:var(--dl)}@keyframes bob{0%,100%{transform:rotate(-2.500deg) translateY(0)}25%{transform:translateY(-4.500%) scaleY(1.020)}50%{transform:rotate(2.500deg) translateY(0)}75%{transform:translateY(-4.500%) scaleY(1.020)}}.d:before{content:"";position:absolute;left:4%;right:4%;bottom:-2.500%;height:9%;border-radius:50%;background:radial-gradient(closest-side,rgba(0,0,0,.75),rgba(0,0,0,0))}.d.mir img{scale:-1 1}.d img{position:relative}.slow .d img{animation-name:lento;animation-duration:calc(var(--b)*4)}@keyframes lento{0%,100%{transform:rotate(-2.500deg)}50%{transform:rotate(2.500deg)}}.d.in{opacity:0;transform:translateY(16%)}.d.out{opacity:0;transform:translateX(var(--go,60%))}',
    '.g{position:relative;transition:opacity .35s,transform .35s}.g.new{opacity:0;transform:translateX(30px)}.bub{position:relative;padding:6px 7px 10px;border-radius:10px 10px 10px 3px;background:#f4ecd8;color:#241c16;text-align:center;font-size:14px;line-height:1.17;font-weight:600;overflow:visible;box-shadow:0 5px 12px rgba(0,0,0,.5);transition:background .2s}.bub small{display:block;font-size:12px;font-weight:700;color:#a34f1c;line-height:1.2;text-align:left;padding-left:36px;margin-bottom:2px;white-space:nowrap}.fc{position:absolute;left:4px;top:-13px;width:35px;height:35px;border-radius:50%;background:#c9763a;box-shadow:0 0 0 2px #f4ecd8;overflow:hidden}.fc img{width:100%;height:100%}.yes .fc{box-shadow:0 0 0 2px #cdeccb}.pt{position:absolute;left:8px;right:8px;bottom:4px;height:3px;border-radius:2px;background:rgba(0,0,0,.14);overflow:hidden}.pt i{display:block;height:100%;background:#4f9a5b;transform-origin:0 50%}.hurry .pt i{background:#c8301c}.hurry .bub{animation:hu .35s linear infinite}@keyframes hu{25%{transform:rotate(-1.200deg)}75%{transform:rotate(1.200deg)}}',
    '.g.yes .bub{background:#cdeccb}.g.no .bub{background:#f3b9a8;animation:no .4s}.g.bye{opacity:0}@keyframes no{20%,60%{transform:translateX(-6px)}40%,80%{transform:translateX(6px)}}.plus{position:absolute;left:0;right:0;bottom:20%;text-align:center;font:800 26px/1 var(--ir-body,sans-serif);color:#fff;text-shadow:0 2px 0 #2a6b36,0 0 12px rgba(0,0,0,.8);animation:up 1.100s ease-out both;z-index:4}@keyframes up{0%{transform:translateY(20px) scale(.6);opacity:0}25%{transform:translateY(0) scale(1.100);opacity:1}100%{transform:translateY(-46px);opacity:0}}',
    '.say{position:absolute;left:50%;top:calc(var(--tv) + 6px);transform:translate(-50%,-14px);width:max-content;max-width:92%;padding:7px 14px;border-radius:8px;background:rgba(14,11,9,.88);border:1px solid #6b4429;font-size:15px;font-weight:700;line-height:1.25;text-align:center;opacity:0;transition:.2s;pointer-events:none;z-index:6}.say.on{opacity:1;transform:translate(-50%,0)}.say.good{color:#b9f0b6}.say.bad{color:#ffb39f}',
    '.cw{position:relative}.crate{display:grid;grid-template-columns:1fr 1fr;gap:6px;padding:8px;background:linear-gradient(rgba(0,0,0,.5),rgba(0,0,0,.15) 14px),repeating-linear-gradient(90deg,#4b3020 0 2px,#5a3a26 2px 60px,#51331f 60px 118px);box-shadow:inset 0 6px 14px rgba(0,0,0,.6)}',
    '.t{position:relative;display:block;width:100%;height:var(--th);overflow:hidden;border-radius:7px;filter:drop-shadow(0 3px 3px rgba(0,0,0,.5));transition:transform .16s,opacity .16s;text-align:center;container-type:inline-size}.t .im{position:absolute;left:0;top:0;width:100%;aspect-ratio:480/303;background:linear-gradient(var(--bd),var(--bd)) 50% 48%/91% 13% no-repeat,linear-gradient(var(--pp),var(--pp)) 50% 20%/92% 72% no-repeat,#17120f}.t .im img{width:100%;height:100%}.t span{position:absolute;left:6.500%;right:6.500%;font-family:IRHand,"Comic Sans MS",cursive;color:#1d2a55;white-space:nowrap;line-height:1}.t .a1{top:calc(9cqw - .5em + 1.500cqw)}.t .a2{top:calc(39.500cqw - .5em);color:#4a3527}.t:active{transform:scale(.96)}.t.away{transform:translateY(-70px) scale(.8);opacity:0}.t.fresh{transform:translateY(30px);opacity:0;transition:none}.t.hint{box-shadow:0 0 0 3px #ffb27a}.off .t{opacity:.45}@media(hover:hover){.t:hover{transform:translateY(-3px)}}',
    /* guasti */
    '.ev{position:absolute;inset:0;z-index:5;display:flex;flex-direction:column;align-items:center;justify-content:center;gap:9px;padding:8px;background:rgba(12,9,8,.95);text-align:center}.ev .do{display:flex;align-items:center;justify-content:center;gap:18px}.e1 .bg,.e1 #fl,.e1 .lamp,.e1 .pulse{filter:brightness(.12)}.ev p{font-size:17px;font-weight:700;line-height:1.25;max-width:22em}.ev .tm{width:min(260px,70%);height:6px;border-radius:3px;background:#2b2320;overflow:hidden}.ev .tm i{display:block;height:100%;background:#ff7a3c;transform-origin:0 50%}',
    '.brk{display:flex;gap:9px;padding:7px 12px;border-radius:8px;background:linear-gradient(#d9d6cd,#a9a59b);box-shadow:0 10px 24px rgba(0,0,0,.6),inset 0 0 0 1px #f5f3ec}.brk button{position:relative;width:46px;height:74px;border-radius:4px;background:linear-gradient(#f4f2ec,#d4d0c5);box-shadow:inset 0 0 0 1px #8e897d}.brk button:before{content:"";position:absolute;left:12px;right:12px;top:11px;bottom:11px;border-radius:3px;background:#1c1a18}.brk button:after{content:"";position:absolute;left:14px;right:14px;height:24px;top:13px;border-radius:2px;background:linear-gradient(#4a4642,#2a2725);box-shadow:0 2px 0 #000}.brk .dn:after{top:auto;bottom:13px;background:linear-gradient(#ef5a3a,#a92a14)}',
    '.knob{width:78px;height:78px;flex:none;border-radius:50%;background:radial-gradient(circle at 38% 30%,#8d8a85,#3a3735 60%,#1c1a19);box-shadow:0 8px 20px rgba(0,0,0,.6),0 0 0 6px #171514,0 0 0 7px #55504a;position:relative;transition:transform .15s}.knob:after{content:"";position:absolute;left:50%;top:7px;width:5px;height:20px;margin-left:-2px;border-radius:3px;background:#ff8a4a}.big{min-width:150px;min-height:54px;font-size:15px}',
    '.spin{position:relative;width:138px}.spin .im{aspect-ratio:480/303;background:linear-gradient(#efe6cf,#efe6cf) 50% 20%/92% 72% no-repeat,#17120f;border-radius:8px}.spin .hub{position:absolute;left:31.700%;top:43.500%;width:0;height:0}.spin .hub i{position:absolute;left:-5px;top:-50px;width:10px;height:60px;border-radius:7px 7px 3px 3px;background:linear-gradient(90deg,#b9c6cf,#f2f6f8 38%,#3f6fb5 44% 56%,#dfe7ec 62%,#93a2ad);transform-origin:5px 50px;box-shadow:0 3px 8px rgba(0,0,0,.5);transition:transform .14s linear}.spin .hub i:before{content:"";position:absolute;top:0;left:0;right:0;height:10px;border-radius:7px 7px 0 0;background:#1f4f9e}',
    '.pile{display:flex;gap:8px;padding:9px;border-radius:8px;background:#191614;box-shadow:inset 0 3px 12px #000,0 0 0 2px #3c352f}.pile button{width:42px;height:76px;border-radius:5px;border:2px dashed #5d5248}.pile .on{border:0;background:linear-gradient(90deg,rgba(0,0,0,.35),transparent 30%,rgba(255,255,255,.28) 45%,transparent 60%,rgba(0,0,0,.4)),linear-gradient(#d9a23a 0 34%,#1d1b1b 34%);position:relative;box-shadow:0 2px 5px #000}.pile .on:before{content:"";position:absolute;left:50%;top:-6px;width:16px;height:7px;margin-left:-8px;border-radius:2px 2px 0 0;background:#bdb9b0}.pile .on:after{content:"+";position:absolute;left:0;right:0;top:3px;font-weight:800;color:#2a1b06}',
    '.fog{position:absolute;inset:auto -10% 0;height:var(--fh);pointer-events:none;z-index:3;background:radial-gradient(40% 60% at 25% 80%,rgba(220,215,235,.6),transparent),radial-gradient(45% 60% at 70% 75%,rgba(220,215,235,.55),transparent),radial-gradient(60% 40% at 50% 95%,rgba(230,225,240,.6),transparent);opacity:var(--f,0);transition:opacity .3s}',
    '.wait{position:absolute;left:226px;right:0;top:0;height:var(--tv);z-index:7;display:grid;place-items:center;font:800 84px/1 var(--ir-body,sans-serif);color:#fff;text-shadow:0 4px 0 #8a3a12,0 0 30px rgba(255,130,60,.8);pointer-events:none}.wait b{animation:cd .7s ease-out both}@keyframes cd{0%{transform:scale(1.800);opacity:0}30%{transform:scale(1);opacity:1}100%{transform:scale(.9);opacity:.2}}',
    /* cartello del livello, prima del conto alla rovescia, e scheda del livello dopo; .novid = senza telo */
    '.lvl{position:absolute;inset:0;z-index:9;display:flex;flex-direction:column;align-items:center;justify-content:center;gap:6px;text-align:center;background:#0e0b09;transition:opacity .35s;padding:16px}.lvl.via{opacity:0}.lvl span,.lv2{display:inline-block;padding:6px 16px;border-radius:99px;background:#e8792f;color:#160d07;font-size:17px;font-weight:800;letter-spacing:.02em}.lvl b{font-family:var(--cam-display,Georgia,serif);font-size:clamp(38px,12vw,60px);line-height:1.05}.lvl small{font-size:16px;color:#e9c7a6}.lvl p{font-size:16px;font-weight:700;margin-top:8px}.up{border-color:#e8792f}.up .in{position:relative;padding:0}.up .in>img{width:100%;aspect-ratio:16/8;object-fit:cover;object-position:50% 100%}.up .ov{position:absolute;inset:0;display:flex;flex-direction:column;align-items:center;justify-content:center;gap:7px;background:rgba(10,8,7,.55);text-align:center}.up .ov h3{font-size:34px;margin:0}.up .ov .date{color:#ffe2c6}.pre .tv{visibility:hidden}.novid .tv{display:none}.novid .ask,.novid .wait{left:6px}',
    /* pagine */
    '.page{max-width:640px;margin:0 auto}.hero{position:relative;height:clamp(210px,56vw,350px);border-radius:14px;overflow:hidden;background-size:auto 165%;background-position:50% 100%;display:flex;align-items:flex-end}.hero:before{content:"";position:absolute;inset:0;background:linear-gradient(rgba(10,8,7,0) 45%,rgba(10,8,7,.96) 82%)}.hero .pp{position:absolute;bottom:20%;height:52%}.hero .pp img{height:100%;width:auto;max-width:none}.hero>div:last-child{position:relative;padding:16px;width:100%;text-align:center}.date{font-size:14px;color:#e9c7a6}.ti{font-size:clamp(28px,8.400vw,46px);text-align:center;margin-top:3px}',
    '.five{text-align:center;font-size:21px;margin:20px 0 4px}.tapl{text-align:center;font-size:15px;color:#cfc6ba;margin-bottom:22px}.road{display:grid;grid-template-columns:repeat(5,minmax(0,1fr));gap:7px;margin-top:14px;align-items:start}.road>*{position:relative;text-align:center;border-radius:9px;padding:0 0 6px;min-width:0}.road img{width:100%;aspect-ratio:420/230;object-fit:cover;border-radius:7px;border:1px solid #3a2c22;filter:grayscale(.35) brightness(.72)}.road .now img{filter:none;border-color:#e9b48a;box-shadow:0 0 0 1px #e9b48a}.road .ok img{filter:none}.road b{position:absolute;left:50%;top:0;transform:translate(-50%,-38%);width:25px;height:25px;border-radius:50%;display:grid;place-items:center;font-size:13px;background:#1d1713;border:1px solid #7a5033;color:#f3d3b5}.road .now b{background:#e8792f;color:#160d07;border-color:#ffd2a4}.road .ok b{background:#4f9a5b;color:#fff;border-color:#a7d6ae}.road span{display:block;margin-top:5px;font-size:clamp(11px,3vw,14px);line-height:1.2;font-weight:600}',
    '.card{margin-top:14px;border:1px solid #3a2c22;border-radius:12px;background:#151210;overflow:hidden}.card>img{width:100%;aspect-ratio:16/9;object-fit:cover;object-position:50% 100%}.card>div{padding:14px 16px 16px}.card h3{font-size:24px;margin:2px 0 7px}.card p{font-size:16px;line-height:1.5}.card .date{font-size:14px;color:#e9b48a}.card .goal{margin-top:10px;font-weight:700;color:#ffd9b8}.tales{display:grid}.tale{grid-area:1/1;visibility:hidden;opacity:0;transition:opacity .25s}.tale.on{visibility:visible;opacity:1}.card .shutd{margin-top:10px;font-size:14px;color:#cfc6ba}',
    '.how{display:grid;gap:9px;margin-top:16px;counter-reset:h}.how li{counter-increment:h;display:flex;gap:11px;font-size:16px;line-height:1.4}.how li:before{content:counter(h);flex:none;width:25px;height:25px;border-radius:50%;display:grid;place-items:center;font-size:13px;font-weight:800;background:#e8792f;color:#160d07}',
    '.fine{font-size:13px;line-height:1.45;color:#a8a398;margin-top:10px;text-align:center}.row{display:flex;gap:10px;flex-wrap:wrap;justify-content:center;margin-top:18px}.lead{font-size:17px;line-height:1.5;margin-top:14px;text-align:center}form{margin-top:18px;padding:16px;border:1px solid #3a2c22;border-radius:12px;background:#151210;display:grid;gap:9px}label{font-weight:600;font-size:15px}input{height:50px;width:100%;padding:0 14px;border-radius:7px;border:1px solid #6a4a34;background:#0b0a09;font-size:17px}input::placeholder{color:#8b8479}.err{color:#ff9c86;font-size:14px;line-height:1.35}.err:empty{display:none}',
    '.top{margin-top:22px;padding:16px;border:1px solid #3a2c22;border-radius:12px;background:#151210}.top h3{font-size:23px;text-align:center;margin-bottom:8px}.top li{display:flex;align-items:center;gap:10px;padding:9px 4px;border-bottom:1px solid #2a211b;font-variant-numeric:tabular-nums}.top li b{width:24px;color:#e9b48a}.top li span{flex:1;min-width:0;overflow:hidden;text-overflow:ellipsis;white-space:nowrap}.top li small{color:#a8a398;font-size:14px}.top li i{font-style:normal;font-weight:700;min-width:58px;text-align:right}.top .me{background:#2b1d14}.top .fine{text-align:left}',
    '.score{display:grid;grid-template-columns:repeat(3,1fr);margin-top:18px;border:1px solid #3a2c22;border-radius:12px;background:#151210}.score div{padding:12px 6px;text-align:center}.score div+div{border-left:1px solid #3a2c22}.score small{display:block;font-size:13px;color:#a8a398}.score small:first-letter{text-transform:uppercase}.score b{display:block;font-size:25px;font-variant-numeric:tabular-nums}.verdict{margin-top:14px;font-size:16px;line-height:1.45;text-align:center}',
    '.list h3{font-size:23px;text-align:center}.list>div>p{text-align:center;color:#cfc6ba;font-size:15px;margin:5px 0 8px}.list li{display:flex;align-items:center;gap:12px;padding:8px 0;border-top:1px solid #2a211b}.list li img{width:84px;border-radius:5px;flex:none}.list li div{flex:1;min-width:0;line-height:1.3}.list li b{display:block;font-size:15px}.list li span{font-size:14px;color:#bdb5a8}.list .play{flex:none;min-height:42px;padding:0 12px;border-radius:7px;border:1px solid #8c4f26;font-size:13px;font-weight:700;color:#f4e4d4}.cred{margin-top:20px;font-size:13px;color:#a8a398;line-height:1.6}.cred summary{cursor:pointer;min-height:32px}',
    '@media(min-width:761px){.stage{--tw:clamp(356px,calc((100vh - 560px)*1.78),560px);--tv:calc(var(--tw)*.5625 + 24px);--fh:clamp(190px,calc(30vh - 41px),270px)}.bg{object-position:50% 100%}.tv{left:10px;top:10px;width:calc(var(--tw) + 16px);height:calc(var(--tw)*.5625 + 14px);padding:7px 8px}.scr{width:var(--tw);height:calc(var(--tw)*.5625)}.ask,.wait{left:calc(var(--tw) + 36px);right:12px;top:10px}.novid .ask,.novid .wait{left:12px}.crate{grid-template-columns:repeat(var(--n),1fr);gap:9px;padding:12px}.t{height:auto;aspect-ratio:480/303}.hud{padding:0 14px 0 18px;gap:22px}.hud b{font-size:21px}.bub{font-size:16px;padding:9px 12px 13px}.bub small{font-size:14px;padding-left:48px;margin-bottom:5px}.fc{width:48px;height:48px;left:6px}.ask{gap:20px}}',
    /* telefono: durante la partita il gioco prende tutto lo schermo. Dall'alto: livello e punti; la scena, con il telo del proiettore appeso alla parete, al massimo due richieste affiancate e la gente; le cassette.
       .dorsi = cassette viste di dorso, più basse: quando sono sei o lo schermo è corto. Le misure le calcola room() */
    '@media(max-width:760px){.game{position:fixed;inset:0;width:100%;height:100%;z-index:9995;max-width:none;max-height:none;margin:0;color:inherit;border:0;border-radius:0;display:flex;flex-direction:column;overflow:hidden auto;padding:env(safe-area-inset-top) env(safe-area-inset-right) env(safe-area-inset-bottom) env(safe-area-inset-left)}.hud{flex:none;height:46px}.stage{flex:none;--fh:var(--pista);height:calc(var(--vh) + var(--ah) + var(--fh))}.bg{top:auto;bottom:0;height:calc(var(--fh)*2.09);object-position:50% 100%}.lamp{top:var(--vh)}.tv{left:7px;right:7px;width:auto;top:6px;height:calc(var(--vh) - 12px);padding:3px 2px 2px}.scr{width:100%;height:100%}.ask,.novid .ask{left:6px;right:6px;top:calc(var(--vh) + 12px);height:var(--ah);display:block}.g{position:absolute;left:calc(var(--s)*(50% + 3px));width:calc(50% - 3px);top:0}.g.new{transform:translateY(20px)}.bub{font-size:17px;line-height:1.14;padding:5px 8px 10px;border-radius:9px}.bub small{font-size:14px;padding-left:44px;min-height:18px;line-height:18px}.fc{width:42px;height:42px;top:-16px}.wait,.novid .wait{left:0;right:0;top:var(--vh);height:auto;bottom:0}.say{top:auto;bottom:8px;max-width:94%;z-index:8}.cw{flex:1;display:grid}.crate{align-content:center}.dorsi .t{border:2px solid #0d0b0a;border-radius:5px;background:linear-gradient(90deg,var(--bd) 0 12px,var(--pp) 12px)}.dorsi .t .im{display:none}.dorsi .t span{left:20px;right:6px;text-align:left}.dorsi .t .a1{top:9%;line-height:1.1}.dorsi .t .a2{top:auto;bottom:9%;line-height:1.1}}',
    '@media(prefers-reduced-motion:reduce){.lamp i,.pulse,.hurry .bub{animation:none}.d img{animation-duration:3s}}'
  ].join('');

  /* ---------- utilità ---------- */
  function esc(s) { return String(s == null ? '' : s).replace(/[&<>"']/g, function (c) { return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]; }); }
  function T(k, r) { var s = C.t[k] || ''; for (var a in (r || {})) s = s.split('{' + a + '}').join(r[a]); return s; }
  function TE(k, r) { return esc(T(k, r)).replace(/\*(.+?)\*/g, '<em>$1</em>'); }
  function one(k, r) { var l = T(k, r).split('|').filter(function (x) { return x.trim(); }); return (l.length ? l[rnd(l.length)] : '').trim(); }
  function q(s) { return root.querySelector(s); }
  function all(s) { return Array.prototype.slice.call(root.querySelectorAll(s)); }
  function rnd(n) { return Math.floor(Math.random() * n); }
  function mix(a) { a = a.slice(); for (var i = a.length - 1; i > 0; i--) { var j = rnd(i + 1), t = a[i]; a[i] = a[j]; a[j] = t; } return a; }
  function img(n) { return C.img + n + '.webp?v=' + C.v; }
  function num(n) { return String(n).replace(/\B(?=(\d{3})+(?!\d))/g, '.'); }
  function get(k) { try { return localStorage.getItem(k); } catch (e) { return null; } }
  function put(k, v) { try { if (v == null) localStorage.removeItem(k); else localStorage.setItem(k, v); } catch (e) {} }
  function save() { if (S) put(LS, JSON.stringify(S)); }
  function post(action, d) { var f = new FormData(); f.append('action', action); for (var k in (d || {})) f.append(k, d[k]); return fetch(C.ajax, { method: 'POST', body: f, credentials: 'same-origin' }).then(function (r) { return r.json(); }); }
  function myKey() { var k = get('irFugaKey'); if (!k) { k = ''; var a = new Uint8Array(24); crypto.getRandomValues(a); a.forEach(function (x) { k += ('0' + x.toString(16)).slice(-2); }); put('irFugaKey', k); } return k; } // la stessa chiave della Fuga: un telefono, un giocatore
  function later(fn, ms) { var t = setTimeout(fn, ms); cleanup.push(function () { clearTimeout(t); }); return t; }
  function drop() { cancelAnimationFrame(raf); raf = 0; cleanup.forEach(function (f) { f(); }); cleanup = []; }

  /* ---------- suoni e musica ---------- */
  var A = (function () {
    var ctx = null, master, bus = null, on = get('irFugaMus') !== 'off', nb, dist, song = null, step = 0, next = 0, tick = 0, bend = 1;
    function ac() {
      if (!ctx) {
        var K = window.AudioContext || window.webkitAudioContext; if (!K) return null; ctx = new K();
        var cp = ctx.createDynamicsCompressor(); cp.threshold.value = -14; cp.ratio.value = 5; cp.connect(ctx.destination); master = ctx.createGain(); master.gain.value = .85; master.connect(cp);
        nb = ctx.createBuffer(1, ctx.sampleRate, ctx.sampleRate); var d = nb.getChannelData(0), i; for (i = 0; i < d.length; i++) d[i] = Math.random() * 2 - 1;
        dist = new Float32Array(257); for (i = 0; i < 257; i++) dist[i] = Math.tanh((i / 128 - 1) * 5);
      }
      if (ctx.state === 'suspended' && !document.hidden) ctx.resume(); return ctx;
    }
    function loud() { return .62 * ({ house: .62, cart: 1.4, lento: 1.4 }[song && song.k] || 1); } // i generi suonano tutti allo stesso volume
    function hz(n) { return 440 * Math.pow(2, (n - 69) / 12) * bend; }
    function tone(f, dur, type, vol, t, to, out, att) { var o = ctx.createOscillator(), g = ctx.createGain(); t = t || ctx.currentTime; o.type = type; o.frequency.setValueAtTime(f, t); if (to) o.frequency.exponentialRampToValueAtTime(to, t + dur); g.gain.setValueAtTime(.0001, t); g.gain.linearRampToValueAtTime(vol, t + (att || .005)); g.gain.exponentialRampToValueAtTime(.0001, t + dur); o.connect(g); g.connect(out || master); o.start(t); o.stop(t + dur + .04); }
    function noise(dur, vol, f, t, type, out, qf) { var s = ctx.createBufferSource(), l = ctx.createBiquadFilter(), g = ctx.createGain(); t = t || ctx.currentTime; s.buffer = nb; s.loop = true; l.type = type || 'bandpass'; l.frequency.value = f; l.Q.value = qf || .8; g.gain.setValueAtTime(vol, t); g.gain.exponentialRampToValueAtTime(.0001, t + dur); s.connect(l); l.connect(g); g.connect(out || master); s.start(t, Math.random() * .8); s.stop(t + dur + .03); }
    /* nota di sintetizzatore: due voci appena scordate dentro un filtro che si chiude */
    function syn(n, t, dur, vol, type, cut, out, att) { var f = ctx.createBiquadFilter(), g = ctx.createGain(); f.type = 'lowpass'; f.Q.value = 2; f.frequency.setValueAtTime(cut, t); f.frequency.exponentialRampToValueAtTime(Math.max(180, cut * .35), t + dur); g.gain.setValueAtTime(.0001, t); g.gain.linearRampToValueAtTime(vol, t + (att || .006)); g.gain.setValueAtTime(vol, t + dur * .55); g.gain.exponentialRampToValueAtTime(.0001, t + dur); f.connect(g); g.connect(out); [-6, 6].forEach(function (c) { var o = ctx.createOscillator(); o.type = type; o.frequency.value = hz(n); o.detune.value = c; o.connect(f); o.start(t); o.stop(t + dur + .03); }); }
    /* chitarra: quinta vuota in un distorsore, con la cassa dell'amplificatore finta */
    function gtr(n, t, dur, vol) { var w = ctx.createWaveShaper(), l = ctx.createBiquadFilter(), g = ctx.createGain(), p = ctx.createGain(); w.curve = dist; p.gain.value = .5; l.type = 'lowpass'; l.frequency.value = 2900; g.gain.setValueAtTime(vol, t); g.gain.setValueAtTime(vol * .8, t + dur * .7); g.gain.exponentialRampToValueAtTime(.0001, t + dur); p.connect(w); w.connect(l); l.connect(g); g.connect(bus); [0, 7, 12].forEach(function (x, i) { var o = ctx.createOscillator(); o.type = 'sawtooth'; o.frequency.value = hz(n + x); o.detune.value = i * 5 - 5; o.connect(p); o.start(t); o.stop(t + dur + .03); }); }
    function bell(n, t, dur, vol) { tone(hz(n), dur, 'sine', vol, t, 0, bus); tone(hz(n) * 2, dur * .5, 'sine', vol * .35, t, 0, bus); tone(hz(n) * 4.01, dur * .18, 'sine', vol * .22, t, 0, bus); }
    function kick(t, v) { tone(150, .2, 'sine', v || .6, t, 46, bus, .002); }
    function snare(t, v, gate) { noise(gate ? .24 : .13, v || .3, 1900, t, 'highpass', bus); tone(210, .1, 'triangle', (v || .3) * .8, t, 130, bus, .002); }
    function hat(t, v, open) { noise(open ? .16 : .035, v || .1, 8200, t, 'highpass', bus); }
    /* ogni cassetta ha tonalità, accordi e ritornello suoi, ricavati dal codice del brano: sempre uguali per la stessa cassetta, mai la melodia vera */
    var PROG = { M: [[0, 7, 9, 5], [0, 9, 5, 7], [0, 5, 9, 7], [0, 4, 5, 7]], m: [[0, 8, 3, 10], [0, 5, 8, 7], [0, 10, 8, 7], [0, 3, 10, 5]] };
    var ST = { it: { bpm: 112, m: 'M' }, hit: { bpm: 116, m: 'M' }, rock: { bpm: 134, m: 'M' }, dance: { bpm: 126, m: 'm' }, house: { bpm: 122, m: 'm' }, cart: { bpm: 138, m: 'M' }, lento: { bpm: 72, m: 'M' } };
    function compose(id, k) {
      var h = 7, i; for (i = 0; i < id.length; i++) h = (h * 31 + id.charCodeAt(i)) >>> 0; function r(n) { h = (h * 1103515245 + 12345) >>> 0; return (h >>> 16) % n; }
      var st = ST[k] || ST.hit, u = { k: k, bpm: st.bpm + r(9) - 4, key: 45 + r(8), mn: st.m === 'm', pr: PROG[st.m][r(4)], mel: [], rh: r(3) };
      var sc = u.mn ? [0, 3, 5, 7, 10, 12] : [0, 2, 4, 7, 9, 12], mot = [], p = 2 + r(3); for (i = 0; i < 16; i++) { if (i % 2 && r(4)) { mot.push(-1); continue; } if (i % 4 && r(3) === 0) { mot.push(-1); continue; } p = Math.max(0, Math.min(5, p + r(3) - 1)); mot.push(p); }
      for (var b = 0; b < 4; b++) for (i = 0; i < 16; i++) { var v = mot[i]; if (b === 1 && i > 9 && v >= 0) v = Math.max(0, v - 1); if (b === 3) v = i < 8 ? v : i === 8 ? 0 : -1; u.mel.push(v < 0 ? -1 : sc[Math.min(5, v)]); }
      return u;
    }
    function tri(u, d) { var minor = u.mn ? [0, 5, 7].indexOf(d) >= 0 : [2, 4, 9].indexOf(d) >= 0; return [0, minor ? 3 : 4, 7]; }
    function play(s, t, sp) {
      var u = song, i = s % 16, bar = Math.floor(s / 16) % 4, d = u.pr[bar], root0 = u.key + (d > 6 ? d - 12 : d), ch = tri(u, d), m = u.mel[s % 64], k = u.k, sing = Math.floor(s / 64) % 2 === 1 || k === 'cart' || k === 'lento';
      if (k === 'rock') { if (i === 0 || i === 7 || i === 10) kick(t); if (i === 4 || i === 12) snare(t, .4); if (i % 2 === 0) hat(t, .11, i === 14); if (i % 2 === 0 && !(i === 6 && u.rh)) gtr(root0, t, sp * (i === 0 ? 3.4 : 1.7), i % 4 ? .1 : .15); if (i % 2 === 0) syn(root0 - 12, t, sp * 1.8, .2, 'sawtooth', 700, bus); if (sing && m >= 0) syn(u.key + 24 + m, t, sp * 2.4, .055, 'sawtooth', 3600, bus); }
      else if (k === 'dance') { if (i % 4 === 0) kick(t, .7); if (i === 4 || i === 12) snare(t, .24); if (i % 4 === 2) hat(t, .16, 1); else hat(t, .05); if (i % 4) syn(root0 + (i % 4 === 3 ? 0 : -12), t, sp * .9, .2, 'sawtooth', 900, bus); if (i % 8 === 3 || i % 8 === 6 || i === 0) ch.forEach(function (c) { syn(root0 + 24 + c, t, sp * 1.5, .045, 'sawtooth', 3200, bus); }); if (sing && m >= 0) syn(u.key + 24 + m, t, sp * 1.6, .08, 'square', 4200, bus); }
      else if (k === 'house') { if (i % 4 === 0) kick(t, .72); if (i === 4 || i === 12) noise(.12, .3, 1500, t, 'bandpass', bus, 1.2); if (i % 4 === 2) hat(t, .17, 1); else if (i % 2) hat(t, .05); if ([0, 3, 6, 11, 14].indexOf(i) >= 0) syn(root0 - 12 + (i === 11 ? 10 : 0), t, sp * 1.6, .26, 'square', 420, bus); if ([0, 3, 6, 10, 13].indexOf(i) >= 0) ch.concat(10).forEach(function (c) { tone(hz(root0 + 24 + c), .2, 'triangle', .06, t, 0, bus); tone(hz(root0 + 36 + c), .1, 'sine', .025, t, 0, bus); }); if (sing && m >= 0) tone(hz(u.key + 36 + m), .16, 'sine', .07, t, 0, bus); }
      else if (k === 'cart') { if (i % 8 === 0) kick(t, .5); if (i % 8 === 4) snare(t, .24); if (i % 2 === 0) hat(t, .07); if (i % 4 === 0) tone(hz(root0 - 12 + (i % 8 ? 7 : 0)), sp * 2.4, 'triangle', .26, t, 0, bus); if (i % 4 === 2) ch.forEach(function (c) { tone(hz(root0 + 24 + c), sp * 1.2, 'triangle', .07, t, 0, bus); }); if (m >= 0) { tone(hz(u.key + 24 + m), sp * 1.9, 'square', .055, t, 0, bus); tone(hz(u.key + 36 + m), sp * 1.2, 'sine', .04, t, 0, bus); } }
      else if (k === 'lento') { if (i === 0 || i === 10) kick(t, .36); if (i === 8) snare(t, .15, 1); if (i % 4 === 2) hat(t, .04); if (i === 0) { ch.forEach(function (c) { syn(root0 + 12 + c, t, sp * 15.5, .04, 'sawtooth', 1500, bus, .5); }); tone(hz(root0 - 12), sp * 9, 'sine', .3, t, 0, bus, .02); } if (i === 10) tone(hz(root0 - 5), sp * 5, 'sine', .22, t, 0, bus, .02); if (i % 2 === 0) bell(root0 + 24 + ch[[0, 1, 2, 1][i / 2 % 4]], t, .9, .045); if (m >= 0 && i % 2 === 0) syn(u.key + 24 + m, t, sp * 3.4, .06, 'triangle', 3000, bus, .04); }
      else { var it = k === 'it'; if (i === 0 || i === 8 || (i === 6 && u.rh)) kick(t); if (i === 4 || i === 12) snare(t, .3, !it); hat(t, i % 4 === 2 ? .1 : .045); if (i % 2 === 0) syn(root0 - 12 + (it && i % 8 === 6 ? 7 : 0), t, sp * 1.6, .2, it ? 'triangle' : 'sawtooth', it ? 1200 : 800, bus); if (it) { if (i % 2 === 0) bell(root0 + 24 + ch[[0, 2, 1, 2][i / 2 % 4]], t, .45, .06); } else if ([0, 3, 6, 10].indexOf(i) >= 0) ch.forEach(function (c) { syn(root0 + 24 + c, t, sp * 1.7, .045, 'sawtooth', 2700, bus); }); if (sing && m >= 0) it ? syn(u.key + 24 + m, t, sp * 2.6, .07, 'triangle', 3500, bus, .02) : bell(u.key + 36 + m, t, .4, .07); }
    }
    function sched() { if (!song || !ctx || document.hidden) return; var sp = 60 / song.bpm / 4 / bend; if (next < ctx.currentTime - .4) next = ctx.currentTime + .05; while (next < ctx.currentTime + .3) { play(step, next, sp); step++; next += sp; } }
    function sfx(f) { return function (a) { if (on && ac()) f(ctx.currentTime, a); }; }
    return {
      wake: function () { if (on) ac(); }, on: function () { return on; },
      tune: function (id, k) { song = compose(id, k); bend = 1; this.cut(); return song; }, // solo il tempo per far ballare: niente suono
      soft: function (v) { if (ctx) master.gain.setTargetAtTime(v ? .28 : .85, ctx.currentTime, .1); }, // con il video acceso i rumori del gioco stanno sotto
      base: function () { if (bus || !song || !on || !ac()) return; bus = ctx.createGain(); bus.gain.value = loud(); bus.connect(master); step = 0; next = ctx.currentTime + .1; if (!tick) tick = setInterval(sched, 60); },
      cut: function () { clearInterval(tick); tick = 0; if (bus) { var b = bus; b.gain.cancelScheduledValues(ctx.currentTime); b.gain.setTargetAtTime(0, ctx.currentTime, .05); setTimeout(function () { b.disconnect(); }, 700); bus = null; } },
      vol: function (v) { if (bus) bus.gain.setTargetAtTime(loud() * v, ctx.currentTime, .08); }, bend: function (b) { bend = b; },
      stop: function () { song = null; this.cut(); },
      toggle: function () { on = !on; put('irFugaMus', on ? 'on' : 'off'); if (!on) this.cut(); else if (TV.on()) { ac(); this.soft(true); } else this.base(); TV.mute(!on); return on; },
      hush: function (h) { if (ctx) h ? ctx.suspend() : ctx.resume(); },
      tap: sfx(function (t) { noise(.03, .25, 2600, t); tone(320, .04, 'square', .05, t); }),
      clunk: sfx(function (t) { noise(.05, .5, 900, t); tone(120, .07, 'square', .14, t); noise(.04, .4, 2200, t + .16); tone(180, .05, 'square', .1, t + .16); }),
      yes: sfx(function (t, n) { for (var i = 0; i < 2 + n; i++) tone(660 * Math.pow(1.26, i), .16, 'triangle', .16, t + i * .07); for (i = 0; i < 9; i++) noise(.05, .16, 1100 + Math.random() * 900, t + .1 + Math.random() * .55); noise(.7, .09 + n * .03, 1500, t + .05); }),
      no: sfx(function (t) { tone(233, .3, 'sawtooth', .1, t, 185); tone(185, .5, 'sawtooth', .1, t + .28, 130); noise(.6, .1, 500, t); }),
      bad: sfx(function (t) { tone(150, .2, 'square', .08, t, 110); }), beep: sfx(function (t, h) { tone(h ? 1046 : 523, h ? .4 : .12, 'square', .08, t); }), knock: sfx(function (t) { for (var i = 0; i < 3; i++) { tone(92, .13, 'sine', .6, t + i * .22, 60); noise(.05, .3, 400, t + i * .22); } }), fizz: sfx(function (t) { noise(.35, .16, 5200, t, 'highpass'); }),
      bell12: sfx(function (t) { for (var i = 0; i < 4; i++) { tone(392, 1.5, 'sine', .14, t + i * .5); tone(989, .8, 'sine', .05, t + i * .5); } })
    };
  })();

  /* ---------- telo del proiettore: le canzoni vere, da YouTube ----------
     Sta fuori dallo Shadow DOM (dentro uno slot), così il lettore resta lo stesso da un livello all'altro. play() fa partire la canzone da dentro, non dall'inizio.
     Finché il video non parte il tempo della festa è fermo, al massimo WAIT ms. Poi: se un video era già partito prima, quasi di sicuro è una pubblicità e si gioca
     in silenzio; se non è mai partito niente (il telefono vuole un tocco, niente rete, video bloccato) suona la base e da lì in poi non si aspetta più. */
  var TV = (function () {
    var el = null, p = null, ready = false, want = null, live = false, ever = false, stuck = false, dead = false, bad = {}, WAIT = 4500, tm = 0, tries = 0;
    function call(f, a) { try { if (p && ready && p[f]) p[f](a); } catch (e) {} }
    function go() { if (!want || !ready) return; live = false; call('loadVideoById', { videoId: want.id, startSeconds: want.k2 === 'cart' ? 6 : 35 }); call(A.on() ? 'unMute' : 'mute'); }
    function free() { clearTimeout(tm); if (G) G.load = 0; }
    function fail() { free(); A.soft(false); A.base(); if (dead && q('#gm')) (q('#gm').classList.add('novid'), size()); }
    var ev = {
      made: function (x) { p = x; }, ready: function () { ready = true; go(); },
      state: function (s) {
        if (s !== 1) { if (s === 0) live = false; return; }
        if (!want) { call('pauseVideo'); return; } // tra un livello e l'altro il proiettore è spento
        live = ever = true; stuck = false; tries = 0; free(); A.cut(); A.soft(true); if (G && G.ev && G.ev.pause) call('pauseVideo');
      },
      error: function () { live = false; if (!p || ++tries > 4) dead = true; if (want) { bad[want.id] = 1; fail(); } else if (dead && q('#gm')) (q('#gm').classList.add('novid'), size()); }
    };
    return {
      make: function (first) { if (dead || !api.allowed()) return false; if (!el) { el = document.createElement('div'); el.slot = 'tv'; el.innerHTML = '<div></div>'; host.appendChild(el); api.tv(el, first.id, ev); } return true; },
      on: function () { return live; }, bad: function (id) { return !!bad[id]; },
      play: function (t) {
        want = t; live = false; clearTimeout(tm); if (!el || dead || bad[t.id]) { call('pauseVideo'); fail(); return; }
        go(); if (stuck) { fail(); return; }
        G.load = 1; tm = setTimeout(function () { if (!G) return; if (ever) free(); else { stuck = true; fail(); if (ready) say(T('fs_tap')); } }, WAIT);
      },
      pause: function () { call('pauseVideo'); }, resume: function () { if (want && ever) call('playVideo'); }, vol: function (v) { call('setVolume', v); }, rate: function (v) { call('setPlaybackRate', v); }, mute: function (m) { call(m ? 'mute' : 'unMute'); },
      rest: function () { want = null; live = false; clearTimeout(tm); call('pauseVideo'); A.soft(false); },
      kill: function () { this.rest(); try { if (p) p.destroy(); } catch (e) {} if (el) el.remove(); el = p = null; ready = ever = stuck = dead = false; tries = 0; }
    };
  })();

  /* ---------- regole ---------- */
  /* quanto una cassetta va bene per una richiesta: 2 sì, 1 ci può stare (nessun errore, nessun punto), 0 no */
  var OKK = { it: { it: 2, cart: 1 }, rock: { rock: 2, hit: 1, it: 1 }, hit: { hit: 2, rock: 1, dance: 1, house: 1 }, dance: { dance: 2, house: 1, hit: 1 }, house: { house: 2, dance: 1 }, cart: { cart: 2 } };
  function dec(t) { return Math.floor(+t.y / 10) % 10 * 10; }
  function ini(t) { return (/^[a-z]/i.exec(t.t) || [''])[0].toUpperCase(); }
  function una(t) { return /^[a-zà-ú]{3,}$/i.test(t.t); }
  var TEMPO = { dec: 1, yr: 1, pre: 1, old: 1, new: 1 }; // sono tutte domande sull'anno: mai due insieme
  function kind(k) { return TEMPO[k] ? 'tempo' : k; }
  function judge(r, t, crate) {
    if (r.k === 'lento') return t.sl ? 2 : /^(dance|house|cart)$/.test(t.k2) ? 0 : 1;
    if (r.k === 'dec') return dec(t) === r.v ? 2 : 0;
    if (r.k === 'art') return t.a === r.v ? 2 : 0;
    if (r.k === 'yr') return +t.y === r.v ? 2 : 0;
    if (r.k === 'pre') return +t.y < r.v ? 2 : 0;
    if (r.k === 'ini') return ini(t) === r.v ? 2 : 0;
    if (r.k === 'una') return una(t) ? 2 : 0;
    if (r.k === 'new') return +t.y === Math.max.apply(null, crate.map(function (x) { return +x.y; })) ? 2 : 0;
    if (r.k === 'old') return +t.y === Math.min.apply(null, crate.map(function (x) { return +x.y; })) ? 2 : 0;
    return (OKK[r.k] || {})[t.k2] || 0;
  }
  function wants(t, crate) { // tutte le richieste a cui questa cassetta risponde
    var L = LV[G.l], o = [], a = function (k, v) { if (L.k.indexOf(k) >= 0) o.push({ k: k, v: v }); };
    a(t.k2); if (t.sl) { a('lento'); a('lento'); } a('dec', dec(t)); if (t.a.length <= 20) a('art', t.a); if (judge({ k: 'old' }, t, crate) === 2 && crate.filter(function (x) { return x.y === t.y; }).length < 2) a('old');
    if (judge({ k: 'new' }, t, crate) === 2 && crate.filter(function (x) { return x.y === t.y; }).length < 2) a('new');
    a('yr', +t.y); if (ini(t)) a('ini', ini(t)); if (una(t)) a('una'); [1970, 1980, 1990].forEach(function (y) { if (+t.y < y && crate.some(function (x) { return +x.y >= y; })) a('pre', y); }); return o;
  }
  function crateNow() { return G.crate.filter(Boolean); }
  function usable(l) { return pool.filter(function (t) { return !TV.bad(t.id) && +t.y <= LV[l].y && (l < 4 || t.k2 !== 'cart'); }); } // in discoteca niente sigle
  function draw(want) { // pesca una cassetta: mai due dello stesso artista, generi sparsi; want = invitati da accontentare
    var c = crateNow(), cnt = {}; c.forEach(function (t) { cnt[t.k2] = (cnt[t.k2] || 0) + 1; });
    var l = G.pool.filter(function (t) { return !c.some(function (x) { return x.id === t.id || x.a === t.a; }) && G.used.indexOf(t.id) < 0; });
    if (want) { var w = l.filter(function (t) { return judge(want, t, c.concat(t)) === 2; }); if (w.length) return w[rnd(w.length)]; w = G.pool.filter(function (t) { return c.indexOf(t) < 0 && judge(want, t, c.concat(t)) === 2; }); return w.length ? w[rnd(w.length)] : null; }
    if (!l.length) { G.used = []; l = G.pool.filter(function (t) { return c.indexOf(t) < 0; }); }
    var by = {}; l.forEach(function (t) { (by[t.k2] = by[t.k2] || []).push(t); }); var gs = Object.keys(by).sort(function (a, b) { return (cnt[a] || 0) - (cnt[b] || 0) || Math.random() - .5; });
    var lenti = l.filter(function (t) { return t.sl; }); if (LV[G.l].k.indexOf('lento') >= 0 && lenti.length && !c.some(function (t) { return t.sl; }) && Math.random() < .5) return lenti[rnd(lenti.length)];
    var g = by[gs[0]]; return g[rnd(g.length)];
  }
  function served(g) { return crateNow().some(function (t) { return judge(g.r, t, crateNow()) === 2; }); }
  /* dopo ogni cambio: chi aspetta deve sempre avere una cassetta giusta sul tavolo */
  function repair(slot) {
    var un = G.guests.filter(function (g) { return !g.out && !served(g); });
    G.crate[slot] = (un.length && draw(un[0].r)) || draw(); G.used.push(G.crate[slot].id); if (G.used.length > 40) G.used.shift();
    var ch = [slot];
    G.guests.forEach(function (g) { // se manca ancora qualcosa si cambia una cassetta che non serve a nessuno
      if (g.out || served(g)) return; var free = -1; G.crate.forEach(function (t, i) { if (ch.indexOf(i) < 0 && !G.guests.some(function (h) { return !h.out && judge(h.r, t, crateNow()) === 2; })) free = i; });
      if (free < 0) { g.lost = 1; return; } var o = G.crate[free]; G.crate[free] = null; var n = draw(g.r); if (n) { G.crate[free] = n; ch.push(free); } else { G.crate[free] = o; g.lost = 1; }
    });
    return ch;
  }

  /* ---------- festa in corso ---------- */
  var ICO = { on: '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M4 9.500v5h3.500L12 18.500v-13L7.500 9.500z"/><path d="M15.500 9a4.200 4.200 0 0 1 0 6M18 6.500a7.800 7.800 0 0 1 0 11"/></svg>', off: '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M4 9.500v5h3.500L12 18.500v-13L7.500 9.500z"/><path d="M16 9.500l5 5M21 9.500l-5 5"/></svg>' };
  function fit(s, big) { return Math.min(big, 172 / Math.max(1, s.length)).toFixed(2); } // il titolo sta su una riga: più è lungo, più si rimpicciolisce (in centesimi della larghezza)
  function tapeCol(t) { var h = 0; for (var k = 0; k < t.id.length; k++) h += t.id.charCodeAt(k); return '--pp:' + PAPER[h % 6] + ';--bd:' + BAND[(h >> 2) % 6]; } // carta e striscia: sempre le stesse per la stessa cassetta
  function tapeHTML(t) { return '<span class="im" style="left:0;right:0"><img src="' + img('tape') + '" alt="" draggable="false"></span><span class="a1" style="font-size:' + fit(t.t, 10.4) + 'cqw">' + esc(t.t) + '</span><span class="a2" style="font-size:' + fit(t.a, 8.2) + 'cqw">' + esc(t.a) + '</span>'; }
  function paintTape(i, anim) { var b = all('.t')[i], t = G.crate[i]; if (!b || !t) return; b.classList.remove('away', 'hint'); b.innerHTML = tapeHTML(t); b.style.cssText = tapeCol(t); b.setAttribute('aria-label', t.t + ', ' + t.a); if (anim) { b.classList.add('fresh'); void b.offsetWidth; b.classList.remove('fresh'); } }
  function begin(l) {
    drop(); var L = LV[l];
    G = { l: l, t: 0, pts: 0, ok: 0, floor: [], n: 0, guests: [], crate: [], used: [], pool: usable(l), lock: 1, asked: {}, cnt: {}, next: .4, age: 0, br: L.br.slice(), ev: null, streak: 0, played: [], over: 0, start: 0 };
    for (var i = 0; i < L.n; i++) { G.crate[i] = null; } for (i = 0; i < L.n; i++) G.crate[i] = draw();
    var vid = TV.make(G.crate[0]); api.quiet();
    box.innerHTML = '<div class="game' + (vid ? ' pre' : ' novid') + ' l' + (l + 1) + '" id="gm" style="--n:' + L.n + ';--th:' + (L.n > 4 ? 'clamp(58px,15.800vw,66px)' : 'clamp(80px,22vw,96px)') + ';--cr:' + (L.n > 4 ? 'calc(3*clamp(58px,15.800vw,66px) + 28px)' : 'calc(2*clamp(80px,22vw,96px) + 22px)') + ';--l:' + L.light + '"><div class="hud"><div class="clk"><small>' + TE('fs_of', { livello: l + 1 }) + '</small><b id="ck">21:00</b></div><div class="meter" id="mt"><small id="mn"></small><i><u id="mu"></u><s style="left:' + (L.goal / 14 * 100) + '%"></s></i></div><div class="pts"><small>' + TE('fs_pts') + '</small><b id="pp">0</b></div><button type="button" class="ic" id="mus" aria-label="Musica"></button><button type="button" class="ic" id="quit" aria-label="' + TE('fs_quit') + '"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><path d="M6 6l12 12M18 6L6 18"/></svg></button></div>'
      + '<div class="stage" id="st"><img class="bg" src="' + img('f' + (l + 1)) + '" alt=""><div class="lamp"><i></i><i></i><i></i></div><div class="pulse"></div><div id="fl"></div><div class="mist"></div><div class="fog" id="fog"></div><div class="tv"><div class="scr"><slot name="tv"></slot></div></div><div class="ask" id="gs"></div><div class="say" id="say" role="status"></div><div class="wait" id="wt"></div></div>'
      + '<div class="cw" id="cw"><div class="crate" id="cr">' + G.crate.map(function (t, i) { return '<button type="button" class="t" data-i="' + i + '"></button>'; }).join('') + '</div></div><div class="lvl" id="lvl" role="status"><span>' + TE('fs_of', { livello: l + 1 }) + '</span><b>' + TE('fs_l' + (l + 1) + '_n') + '</b><small>' + TE('fs_l' + (l + 1) + '_y') + '</small><p>' + TE('fs_goal', { persone: L.goal }) + '</p></div></div>';
    room(); G.crate.forEach(function (t, i) { paintTape(i); });
    q('#cr').onpointerdown = function (e) { var b = e.target.closest('.t'); if (b) { e.preventDefault(); choose(+b.getAttribute('data-i')); } };
    q('#cr').onclick = function (e) { var b = e.target.closest('.t'); if (b && e.detail === 0) choose(+b.getAttribute('data-i')); }; // tastiera e lettori di schermo
    var kd = function (e) { var n = +e.key; if (n >= 1 && n <= G.crate.length && !e.ctrlKey && !e.metaKey && !e.altKey) choose(n - 1); }; document.addEventListener('keydown', kd); cleanup.push(function () { document.removeEventListener('keydown', kd); });
    q('#mus').innerHTML = ICO[A.on() ? 'on' : 'off']; q('#mus').onclick = function () { this.innerHTML = ICO[A.toggle() ? 'on' : 'off']; };
    q('#quit').onclick = function () { if (!G.sure) { G.sure = 1; say(T('fs_sure')); later(function () { if (G) G.sure = 0; }, 2500); return; } stopAll(); if (S.done.length) finale(flush(S)); else { S = null; put(LS, null); intro(); } view(); };
    for (i = 0; i < 3; i++) dancer(); hud(); view();
    var c = 3, wt = q('#wt'), cd = function () { if (!c) { wt.innerHTML = ''; G.start = 1; G.lock = 0; return; } wt.innerHTML = '<b>' + c + '</b>'; A.beep(0); c--; later(cd, 700); }; later(function () { q('#lvl').classList.add('via'); later(function () { q('#lvl').remove(); q('#gm').classList.remove('pre'); cd(); }, 350); }, 2100);
    var last = 0; raf = requestAnimationFrame(function loop(now) { raf = requestAnimationFrame(loop); var dt = Math.min(.1, (now - last) / 1000); last = now; if (!G || !G.start || G.load || document.hidden) return; tickGame(dt); });
  }
  function stopAll() { drop(); A.stop(); TV.rest(); document.documentElement.classList.remove('ir-gq-fs'); }
  function say(tx, cl) { var s = q('#say'); if (!s) return; s.textContent = tx; s.className = 'say on ' + (cl || ''); clearTimeout(say.t); say.t = later(function () { s.className = 'say'; }, 1900); }
  function hud() {
    var L = LV[G.l], n = G.floor.length, m = Math.min(179, Math.floor(G.t / L.dur * 180)); q('#ck').textContent = G.t >= L.dur ? '24:00' : (21 + Math.floor(m / 60)) + ':' + ('0' + m % 60).slice(-2);
    q('#mn').textContent = T('fs_floor') + ' ' + n + '/' + L.goal; q('#mu').style.width = Math.min(100, n / 14 * 100) + '%'; q('#mt').classList.toggle('ok', n >= L.goal); q('#pp').textContent = num(G.pts);
  }
  /* sul telefono una richiesta sta in due righe: se è più lunga si rimpicciolisce, mai sotto i 14 px */
  function twoLines(e) { var t = e.querySelector('.tx'), z = 17; t.style.cssText = 'display:block'; if (!phone()) return; while (z > 14 && (t.offsetHeight > z * 2.5 || t.scrollWidth > t.clientWidth)) t.style.fontSize = --z + 'px'; }
  function phone() { return innerWidth <= 760; }
  /* sul telefono la partita va sopra a tutto (top layer): niente barra, matita o neve del sito davanti al gioco */
  function full(g, on) { document.documentElement.classList.toggle('ir-gq-fs', on); if (!g.showPopover) return; if (on && !g.hasAttribute('popover')) { g.setAttribute('popover', 'manual'); g.showPopover(); } else if (!on) g.removeAttribute('popover'); }
  /* divide l'altezza dello schermo. Il telo è largo come lo schermo, 16:9, mai più basso di 200 px (il minimo di YouTube); le cassette si stringono finché la scena sotto il telo non è alta almeno 250 px */
  function room() {
    var g = q('#gm'); if (!g) return; full(g, phone()); G.max = LV[G.l].max; g.classList.remove('dorsi'); if (!phone()) return; G.max = 2;
    var six = LV[G.l].n > 4, cs = getComputedStyle(g), W = g.clientWidth, H = g.clientHeight - parseFloat(cs.paddingTop) - parseFloat(cs.paddingBottom) - 46, rows = six ? 3 : 2, tall = Math.round((W - 22) / 2 * .5), ah = 74, vh = g.classList.contains('novid') ? 0 : Math.max(200, Math.round((W - 18) * .5625)) + 17, th = tall;
    function left() { return H - vh - (rows * (th + 6) + 12); }
    while (left() < 250 && th > tall * .9) th--;
    if (six || left() < 230) { g.classList.add('dorsi'); th = 56; while (left() < 250 && th > 46) th--; }
    var f = left(); if (f > 340) { th += Math.min(g.classList.contains('dorsi') ? 12 : 24, Math.floor((f - 340) / rows)); f = left(); }
    [['--th', th], ['--vh', vh], ['--ah', ah], ['--pista', Math.max(100, f - ah)]].forEach(function (x) { g.style.setProperty(x[0], x[1] + 'px'); });
  }
  /* persone in pista: prima chi balla, poi chi chiama; se servono tutti, qualcuno torna girato dall'altra parte */
  function dancer() {
    var used = G.floor.map(function (d) { return d.s; }), s = -1, i; for (i = 0; i < 14; i++) if (used.indexOf(i) < 0) { s = i; break; } if (s < 0) return;
    var ps = G.floor.map(function (d) { return d.p; }), free = [], m = Math.random() < .5; for (i = 1; i <= 12; i++) if (ps.indexOf(i) < 0) free.push(i); var best = free.filter(function (x) { return x < 9; }); if (best.length) free = best;
    var p = free.length ? free[rnd(free.length)] : 1 + rnd(8); if (!free.length) m = !G.floor.filter(function (d) { return d.p === p; })[0].m; var d = { s: s, p: p, m: m }, e = document.createElement('div');
    e.className = 'd in'; d.e = e; e.innerHTML = '<img alt="" draggable="false" style="--dl:' + (-Math.random() * 1.2).toFixed(2) + 's">'; e.style.zIndex = 20 - SPOT[s][1]; q('#fl').appendChild(e); G.floor.push(d); dress(d); void e.offsetWidth; e.classList.remove('in');
  }
  function dress(d) { // nei lenti un posto su tre è una coppia
    var duo = q('#st').classList.contains('slow') && d.s % 3 === 0 && d.s < 12, p = duo ? 13 + d.s / 3 % 2 : d.p, sp = SPOT[d.s], h = q('#fl').clientHeight * sp[2] / 100 * PP[p - 1][1] / 455, w = h * PP[p - 1][0] / PP[p - 1][1], src = img('p' + (G.l + 1) + '-' + p);
    d.e.style.cssText += ';height:' + h + 'px;width:' + w + 'px;bottom:' + sp[1] + '%;left:calc(' + sp[0] + '% - ' + w / 2 + 'px)'; d.e.classList.toggle('mir', duo ? d.s > 5 : d.m); if (d.e.firstChild.getAttribute('src') !== src) d.e.firstChild.src = src;
  }
  function warm(l) { new Image().src = img('f' + (l + 1)); for (var i = 1; i < 15; i++) { new Image().src = img('p' + (l + 1) + '-' + i); if (i < 13) new Image().src = img('h' + i); } } // foto pronte prima che servano
  function leave(n) { while (n-- > 0 && G.floor.length) { var d = G.floor.pop(); d.e.style.setProperty('--go', (SPOT[d.s][0] > 50 ? 1 : -1) * 120 + '%'); d.e.classList.add('out'); (function (e) { setTimeout(function () { e.remove(); }, 700); })(d.e); } }
  /* una frase per la domanda: finché non sono state dette tutte, nella stessa partita non se ne ripete nessuna */
  function ask(key, v) { S.bag = S.bag || {}; var l = T(key).split('|').map(function (x) { return x.trim(); }).filter(Boolean), b = (S.bag[key] || []).filter(function (i) { return i < l.length; }); if (!b.length) b = mix(l.map(function (x, i) { return i; })); var tx = l[b.pop()] || ''; S.bag[key] = b; for (var a in v) tx = tx.split('{' + a + '}').join(v[a]); return tx; }
  /* invitati: il fumetto con la richiesta, accanto al telo (computer) o sotto (telefono) */
  function guest() {
    var L = LV[G.l], sl = [0, 1, 2].slice(0, G.max).filter(function (i) { return !G.guests.some(function (g) { return g.sl === i && !g.gone; }); }); if (!sl.length) return false;
    var c = crateNow(), wait = G.guests.filter(function (g) { return !g.out; }), list = [];
    mix(c).forEach(function (t) { var busy = wait.some(function (g) { return judge(g.r, t, c) === 2; }); wants(t, c).forEach(function (r) { if (!wait.some(function (g) { return kind(g.r.k) === kind(r.k); }) && !G.asked[r.k + (r.v || '')]) list.push({ r: r, b: busy }); }); }); if (!list.length) { if (!wait.length) G.asked = {}; return false; }
    var combo = wait.length && Math.random() < .42, l2 = list.filter(function (x) { return x.b === !!combo; }); if (l2.length) list = l2;
    /* tocca al tipo di domanda sentito meno volte; artista, anno, lettera e decennio non tornano due volte nello stesso livello (finché ce ne sono altri) */
    var ks = list.map(function (x) { return x.r.k; }).filter(function (k, i, a) { return a.indexOf(k) === i; }).map(function (k) { return [k, (G.cnt[k] || 0) + (kind(G.lastk) === kind(k) ? 1.5 : 0) + Math.random() * .9]; }).sort(function (a, b) { return a[1] - b[1]; }), k = ks[0][0], rr = list.filter(function (x) { return x.r.k === k; }), r = rr[rnd(rr.length)].r;
    G.lastk = k; G.cnt[k] = (G.cnt[k] || 0) + 1; if (r.v) G.asked[k + r.v] = 1;
    var nm = mix(T('fs_names').split('|')).filter(function (n) { return !wait.some(function (g) { return g.nm === n; }); })[0] || '', p = mix(FACE[/a$/i.test(nm) && !/^(luca|andrea|nicola|mattia|enea|elia)$/i.test(nm) ? 'f' : 'm']).filter(function (x) { return !wait.some(function (g) { return g.p === x; }); })[0], e = document.createElement('div'), s = sl[rnd(sl.length)];
    var tx = ask('fs_r_' + r.k, { decennio: r.v, artista: r.v, anno: r.v, lettera: r.v });
    e.className = 'g new'; e.style.setProperty('--s', s); e.innerHTML = '<div class="bub" role="status"><span class="fc"><img src="' + img('h' + p) + '" alt="" draggable="false"></span><small>' + esc(nm) + '</small><span class="tx">' + esc(tx) + '</span><span class="pt"><i></i></span></div>';
    q('#gs').appendChild(e); void e.offsetWidth; e.classList.remove('new'); twoLines(e); var g = { sl: s, r: r, nm: nm, p: p, e: e, max: L.pat, left: L.pat, bar: e.querySelector('.pt i') }; G.guests.push(g); return true;
  }
  function away(g, cl, ms) { g.out = 1; if (cl) g.e.classList.add(cl); later(function () { g.e.classList.add('bye'); later(function () { g.gone = 1; g.e.remove(); G.guests = G.guests.filter(function (x) { return x !== g; }); }, 300); }, ms); }

  function choose(i) {
    if (!G || G.lock || G.ev || G.over || !G.crate[i]) return; var t = G.crate[i], c = crateNow(), w = G.guests.filter(function (g) { return !g.out; }); if (!w.length) return;
    G.lock = 1; A.clunk(); var b = all('.t')[i]; b.classList.add('away'); all('.t.hint').forEach(function (x) { x.classList.remove('hint'); });
    var res = w.map(function (g) { return judge(g.r, t, c); }), yes = w.filter(function (g, k) { return res[k] === 2; }), meh = res.indexOf(1) >= 0, n = yes.length;
    G.age = 0; G.warned = 0; var u = A.tune(t.id, t.sl ? 'lento' : t.k2), st = q('#st'), sec = 60 / u.bpm; st.style.setProperty('--b', sec.toFixed(3) + 's'); q('#gm').style.setProperty('--b', sec.toFixed(3) + 's'); var was = st.classList.contains('slow'); st.classList.toggle('slow', !!t.sl); if (was !== !!t.sl) G.floor.forEach(dress);
    TV.play(t);
    if (n) {
      G.streak++; var tot = 0; yes.forEach(function (g) { var p = Math.round((100 + 100 * Math.max(0, g.left / g.max)) * n) + Math.min(50, (G.streak - 1) * 10); tot += p; G.ok++; var f = document.createElement('div'); f.className = 'plus'; f.textContent = '+' + p; g.e.appendChild(f); away(g, 'yes', 750); });
      G.pts += tot; G.played.push(t.id); for (var k = 0; k < n + (n > 1 ? 1 : 0); k++) later(dancer, 380 + k * 160); later(function () { hud(); }, 420 + n * 170); A.yes(n); if (n > 1) say(T(n > 2 ? 'fs_three' : 'fs_two'), 'good');
    } else if (meh) { G.streak = 0; say(T('fs_meh')); A.bad(); }
    else { G.streak = 0; leave(2); w.forEach(function (g) { g.left -= g.max * .22; g.e.classList.remove('no'); void g.e.offsetWidth; g.e.classList.add('no'); }); say(one('fs_bad'), 'bad'); A.no(); }
    hud(); later(function () { if (G.over) return; G.crate[i] = null; repair(i).forEach(function (s) { paintTape(s, 1); }); }, 480); later(function () { G.lock = 0; }, 760);
  }

  function tickGame(dt) {
    var L = LV[G.l]; if (G.over) return; G.t += dt; G.age += dt; G.hc = (G.hc || 0) + dt;
    if (G.ev) { G.ev.left -= dt; var ti = q('#tm'); if (ti) ti.style.transform = 'scaleX(' + Math.max(0, G.ev.left / G.ev.max) + ')'; if (G.ev.left <= 0) endBreak(false); }
    else {
      G.guests.forEach(function (g) {
        if (g.out) return; g.left -= dt; var f = Math.max(0, g.left / g.max); g.bar.style.transform = 'scaleX(' + f + ')'; g.e.classList.toggle('hurry', f < .3);
        if (g.lost) return away(g, '', 0); if (g.left <= 0) { away(g, 'no', 350); leave(1); G.streak = 0; say(one('fs_gone', { nome: g.nm }), 'bad'); A.bad(); hud(); }
      });
      G.tired = (G.tired || 0) + dt; if (G.tired > L.dr && G.floor.length > 1) { G.tired = 0; leave(1); hud(); }
      G.next -= dt; var w = G.guests.filter(function (g) { return !g.out; }).length; if (!w && G.next > L.ev * .55) G.next = L.ev * .55; // se la pista è servita si fa sentire un po' la canzone
      if (G.next <= 0 && !G.lock && G.t < L.dur - 4) G.next = guest() ? L.ev * (.8 + Math.random() * .4) : .4;
      if (G.age > 20 && G.played.length && G.t < L.dur - 3) { if (!G.warned) { G.warned = 1; say(T('fs_same')); } G.age = 13; leave(1); hud(); }
      if (G.l === 0 && !S.done.length && !G.hinted && G.t > 3.5 && w && !G.lock && !G.played.length) { G.hinted = 1; var g0 = G.guests.filter(function (g) { return !g.out; })[0], c = crateNow(); if (g0) G.crate.some(function (t, i) { if (judge(g0.r, t, c) === 2) { all('.t')[i].classList.add('hint'); say(T('fs_first')); return true; } }); }
      if (G.br.length && G.t / L.dur > G.br[0] && !G.lock) { G.br.shift(); startBreak(); }
    }
    if (G.hc > .25) { G.hc = 0; hud(); }
    if (!G.floor.length) return finish('vuota'); if (G.t >= L.dur && !G.lock && !G.ev) finish('ora');
  }

  /* ---------- guasti: uno per festa, si risolvono con le dita ---------- */
  function startBreak() {
    var l = G.l + 1, st = q('#st'), e = document.createElement('div'), n = 0, need = [1, 4, 6, 4, 1][l - 1], h = ''; G.ev = { left: 8, max: 8 }; q('#cr').classList.add('off'); st.classList.add('e' + l, 'ko'); G.ev.pause = l === 1 || l === 3; if (G.ev.pause) TV.pause(); if (l === 4) TV.rate(.75);
    if (l === 1) { var dn = rnd(4); h = '<div class="brk">' + [0, 1, 2, 3].map(function (i) { return '<button type="button" class="' + (i === dn ? 'dn' : '') + '" aria-label="' + TE('fs_e_b1') + ' ' + (i + 1) + (i === dn ? ', abbassata' : '') + '"></button>'; }).join('') + '</div>'; A.vol(0); A.fizz(); }
    if (l === 2) { h = '<div class="knob" id="kn" style="transform:rotate(120deg)"></div><button type="button" class="btn big" id="eb">' + TE('fs_e_b2') + '</button>'; A.knock(); }
    if (l === 3) { h = '<div class="spin"><div class="im"><img src="' + img('tape') + '" alt=""></div><div class="hub"><i id="kn"></i></div></div><button type="button" class="btn big" id="eb">' + TE('fs_e_b3') + '</button>'; A.bend(.72); A.vol(.5); }
    if (l === 4) { h = '<div class="pile">' + [1, 2, 3, 4].map(function (i) { return '<button type="button" aria-label="' + TE('fs_e_b4') + ' ' + i + '"></button>'; }).join('') + '</div>'; A.bend(.62); }
    if (l === 5) { h = '<button type="button" class="btn big" id="eb">' + TE('fs_e_b5') + '</button>'; }
    e.className = 'ev'; e.id = 'ev'; e.innerHTML = '<p role="alert">' + TE('fs_e' + l) + '</p><div class="do">' + h + '</div><div class="tm"><i id="tm"></i></div>'; q('#cw').appendChild(e);
    function hit() { if (!G || !G.ev) return; n++; A.tap(); var k = q('#kn'); if (k) k.style.transform = l === 2 ? 'rotate(' + (120 - n * 55) + 'deg)' : 'rotate(' + n * 60 + 'deg)'; if (l === 2) { A.vol(1 - n * .17); TV.vol(100 - n * 17); } if (n >= need) endBreak(true); }
    if (l === 1) all('.brk button').forEach(function (b) { b.onclick = function () { if (b.className === 'dn') { b.className = ''; hit(); } else { A.bad(); } }; });
    else if (l === 4) all('.pile button').forEach(function (b) { b.onclick = function () { if (b.className) return; b.className = 'on'; hit(); }; });
    else if (l === 5) {
      var f = 0, iv = 0, go = function (ev) { if (ev.type === 'keydown' && ev.key !== ' ' && ev.key !== 'Enter') return; if (iv) return; ev.preventDefault(); A.fizz(); iv = setInterval(function () { f += .06; var fo = q('#fog'); if (!fo || !G || !G.ev) return no(); fo.style.setProperty('--f', Math.min(1, f)); if (f % .3 < .06) A.fizz(); if (f >= 1) { no(); hit(); } }, 90); }, no = function () { clearInterval(iv); iv = 0; };
      var eb = q('#eb'); eb.onpointerdown = go; eb.onkeydown = go; eb.onpointerup = eb.onpointerleave = eb.onpointercancel = eb.onkeyup = no; eb.oncontextmenu = function (x) { x.preventDefault(); }; cleanup.push(no);
    } else q('#eb').onclick = hit;
  }
  function endBreak(ok) {
    var l = G.l + 1, was = G.ev.pause; G.ev = null; G.age = 0; q('#cr').classList.remove('off'); A.bend(1); A.vol(1); TV.vol(100); TV.rate(1); if (was) TV.resume(); if (l === 5) later(function () { var f = q('#fog'); if (f) f.style.setProperty('--f', 0); }, 2500);
    if (ok) { G.pts += 100; dancer(); say(T('fs_e_ok'), 'good'); A.yes(1); } else { leave(2); say(T('fs_e_no'), 'bad'); A.no(); } hud();
    later(function () { var e = q('#ev'); if (e) e.remove(); q('#st').classList.remove('e' + l, 'ko'); }, ok ? 260 : 0);
  }

  function finish(why) {
    G.over = 1; G.lock = 1; var L = LV[G.l], n = G.floor.length, win = why === 'ora' && n >= L.goal, g = G; hud(); if (win) { G.pts += n * 100; A.bell12(); } else A.no();
    TV.rest(); A.cut(); q('#cr').classList.add('off'); later(function () { hud(); }, 500);
    later(function () { stopAll(); if (win) { var d = { l: g.l, s: g.pts, g: g.ok }; S.done.push(d); S.q.push(d); g.played.forEach(function (id) { if (S.list.indexOf(id) < 0) S.list.push(id); }); S.lv = g.l + 1; if (S.lv > 4) S.over = 1; save(); var r = flush(S); if (S.lv > 4) finale(r); else between(d, n); } else failed(why, n); view(); }, win ? 2300 : 1300);
  }

  /* ---------- pagine ---------- */
  function total() { return S.done.reduce(function (a, d) { return a + d.s; }, 0); }
  function top10(l, me) { return '<div class="top"><h3>' + TE('fs_top') + '</h3>' + (l && l.length ? '<ol>' + l.map(function (e, i) { return '<li' + (me && e.n === me ? ' class="me"' : '') + '><b>' + (i + 1) + '</b><span>' + esc(e.n) + '</span><small>' + TE('fs_lev') + ' ' + e.l + '</small><i>' + num(e.s) + '</i></li>'; }).join('') + '</ol>' : '<p class="fine">' + TE('fs_top_none') + '</p>') + '<p class="fine">' + TE('fs_top_i') + '</p></div>'; }
  function road(done, now, pick) { var tag = pick ? 'button' : 'div'; return '<div class="road">' + [0, 1, 2, 3, 4].map(function (i) { return '<' + tag + (pick ? ' type="button" data-l="' + i + '"' : '') + ' class="' + (i < done ? 'ok' : i === now ? 'now' : '') + '"><img src="' + img('liv' + (i + 1)) + '" alt=""><b>' + (i < done ? '✓' : i + 1) + '</b><span>' + TE('fs_l' + (i + 1) + '_n') + '</span></' + tag + '>'; }).join('') + '</div>'; }
  /* manda le feste riuscite, una alla volta: senza rete restano in coda e ripartono la volta dopo */
  var sending = null;
  function flush(st) { if (!sending) { sending = flush1(st); sending.then(function () { sending = null; }); } return sending; }
  function flush1(st) {
    if (!st.gid || !st.q.length) return Promise.resolve(st.last || null); var x = st.q[0];
    return post('ir_fs_lev', { gid: st.gid, key: myKey(), l: x.l, s: x.s, g: x.g }).then(function (r) { st.q.shift(); st.last = r; if (st === S) { if (st.over && !st.q.length) put(LS, null); else save(); } if (!r.success) { st.q = []; return r; } return flush1(st); }).catch(function () { return null; });
  }
  function late(o) { flush(o).then(function () { var n = null; try { n = JSON.parse(get(LS)); } catch (e) {} if (!o.q.length && n && n.gid === o.gid) put(LS, null); }); }
  function view() { var y = host.getBoundingClientRect().top + window.pageYOffset, bar = document.getElementById('irTopbar'); window.scrollTo(0, Math.max(0, y - (bar ? bar.getBoundingClientRect().height : 0) - 4)); }
  function ready(l) { var u = usable(l), k = {}; u.forEach(function (t) { k[t.k2] = 1; }); return u.length >= 14 && Object.keys(k).length >= 3; }
  function story(i) { return '<p class="date">' + TE('fs_of', { livello: i + 1 }) + ', ' + TE('fs_l' + (i + 1) + '_y') + '</p><h3>' + TE('fs_l' + (i + 1) + '_n') + '</h3><p>' + TE('fs_l' + (i + 1) + '_i') + '</p>'; }
  /* prima di ogni festa: la storia e quante persone devono ballare */
  function invite(l) {
    if (!ready(l)) { box.innerHTML = '<div class="page"><p class="lead">' + TE('fs_few') + '</p></div>'; return; }
    warm(l);
    box.innerHTML = '<div class="page"><div class="card" style="margin-top:0"><img src="' + img('f' + (l + 1)) + '" alt=""><div>' + story(l) + '<p class="goal">' + TE('fs_goal', { persone: LV[l].goal }) + '</p></div></div><ol class="how"><li>' + TE('fs_how1') + '</li><li>' + TE('fs_how2') + '</li><li>' + TE('fs_how3') + '</li></ol><div class="row"><button type="button" class="btn" id="go2">' + TE('fs_go') + '</button></div></div>';
    q('#go2').onclick = function () { // le canzoni arrivano da YouTube: senza consenso si può giocare lo stesso, con la base originale
      A.wake(); A.tap(); if (api.allowed()) return begin(l);
      if (!q('#nov')) { var b = document.createElement('button'); b.type = 'button'; b.className = 'line'; b.id = 'nov'; b.textContent = T('fs_nov'); b.onclick = function () { A.tap(); begin(l); }; q('.row').appendChild(b); }
      api.ask(function () { if (q('#go2')) begin(l); });
    }; view();
  }
  function between(d, n) {
    var l = S.lv; warm(l); box.innerHTML = '<div class="page"><h2 class="ti">' + TE('fs_done', { livello: l }) + '</h2><div class="score"><div><small>' + TE('fs_ok') + '</small><b>' + d.g + '</b></div><div><small>' + TE('fs_pts') + '</small><b>+' + num(d.s) + '</b></div><div><small>' + TE('fs_tot') + '</small><b>' + num(total()) + '</b></div></div>'
      + '<div class="card up"><div class="in"><img src="' + img('f' + (l + 1)) + '" alt=""><div class="ov"><span class="lv2">' + TE('fs_of', { livello: l + 1 }) + '</span><h3>' + TE('fs_l' + (l + 1) + '_n') + '</h3><p class="date">' + TE('fs_l' + (l + 1) + '_y') + '</p></div></div><div><div class="row" style="margin-top:0"><button type="button" class="btn" id="on">' + TE('fs_next', { livello: l + 1 }) + '</button></div><p style="margin-top:14px">' + TE('fs_l' + (l + 1) + '_i') + '</p><p class="goal">' + TE('fs_goal', { persone: LV[l].goal }) + '</p></div></div><div style="height:12px"></div>' + road(l, l)
      + '<div class="row"><button type="button" class="line" id="stop">' + TE('fs_stop') + '</button></div><p class="fine">' + TE('fs_saved') + '</p></div>';
    q('#on').onclick = function () { A.wake(); A.tap(); if (ready(l)) begin(l); else invite(l); }; q('#stop').onclick = function () { A.tap(); finale(flush(S)); view(); };
  }
  function failed(why, n) {
    var l = G.l; box.innerHTML = '<div class="page"><h2 class="ti">' + TE('fs_ko') + '</h2><p class="lead">' + TE(why === 'vuota' ? 'fs_ko_i' : 'fs_ko_g', { persone: n, obiettivo: LV[l].goal }) + '</p><div style="height:14px"></div>' + road(S.done.length, l) + '<div class="row"><button type="button" class="btn" id="re">' + TE('fs_retry') + '</button><button type="button" class="line" id="stop">' + TE('fs_stop') + '</button></div>' + (S.done.length ? '<p class="fine">' + TE('fs_ko_n') + '</p>' : '') + '</div>';
    q('#re').onclick = function () { A.wake(); A.tap(); begin(l); }; q('#stop').onclick = function () { A.tap(); if (S.done.length) finale(flush(S)); else { S = null; put(LS, null); intro(); } view(); };
  }
  function finale(res) {
    var D = S, n = D.done.length, tot = total(); D.over = 1; if (D.q.length) save(); else put(LS, null); var best = +get('irFestaTop') || 0; if (tot > best) put('irFestaTop', tot);
    var list = D.list.map(function (id) { return pool.filter(function (t) { return t.id === id; })[0]; }).filter(Boolean).slice(-12);
    box.innerHTML = '<div class="page"><h2 class="ti">' + TE(n === 5 ? 'fs_win' : 'fs_end') + '</h2><p class="lead">' + TE(n === 5 ? 'fs_win_i' : 'fs_end_i', { livelli: n }) + '</p><div class="score"><div><small>' + TE('fs_ok') + '</small><b>' + D.done.reduce(function (a, d) { return a + d.g; }, 0) + '</b></div><div><small>' + TE('fs_tot') + '</small><b>' + num(tot) + '</b></div><div><small>' + TE('fs_lev') + '</small><b>' + n + '/5</b></div></div><p class="verdict" id="ps"></p>'
      + (list.length ? '<div class="card list"><div><h3>' + TE('fs_list') + '</h3><p>' + TE('fs_list_i') + '</p><ol>' + list.map(function (t, i) { return '<li><img src="https://i.ytimg.com/vi/' + esc(t.id) + '/mqdefault.jpg" alt="" loading="lazy"><div><b>' + esc(t.t) + '</b><span>' + esc(t.a) + ', ' + esc(t.y) + '</span></div><button type="button" class="play" data-p="' + i + '">' + TE('fs_listen') + '</button></li>'; }).join('') + '</ol></div></div>' : '')
      + '<div id="t10"></div><div class="row"><button type="button" class="btn" id="again">' + TE('fs_again') + '</button><button type="button" class="line" id="sh">' + TE('fs_share') + '</button></div></div>';
    all('[data-p]').forEach(function (b) { b.onclick = function () { api.play(list[+b.getAttribute('data-p')], list); }; });
    res.then(function (r) { var p = q('#ps'), d = (r && r.data) || {}; if (!p || S !== D) return; p.innerHTML = r && r.success ? TE(d.pos && d.pos <= 10 ? 'fs_pos' : 'fs_pos_no', { posto: d.pos }) : esc(d.msg || T('fs_offline')); if (d.top) q('#t10').innerHTML = top10(d.top, D.nick); });
    q('#sh').onclick = function () { api.send(T('fs_share_m', { punti: num(tot), livelli: n }), C.url, T('fs_name').replace(/\*/g, '')); }; q('#again').onclick = function () { S = null; intro(); view(); };
  }
  function intro() {
    var old = null; try { old = JSON.parse(get(LS)); } catch (e) {} if (old && old.over) { late(old); old = null; } if (!old || !old.done || !old.done.length || !LV[old.lv]) old = null;
    var best = +get('irFestaTop') || 0, dn = old ? old.lv : 0;
    box.innerHTML = '<div class="page"><div class="hero" style="background-image:url(\'' + img('f1') + '\')"><div class="pp" style="left:15%"><img src="' + img('p1-1') + '" alt=""></div><div class="pp" style="left:41%;height:58%"><img src="' + img('p1-5') + '" alt=""></div><div class="pp" style="left:66%"><img src="' + img('p1-2') + '" alt=""></div><div><p class="date">' + TE('fs_l1_y') + '</p><h2 class="ti">' + TE('fs_name') + '</h2></div></div>'
      + '<ol class="how"><li>' + TE('fs_how1') + '</li><li>' + TE('fs_how2') + '</li><li>' + TE('fs_how3') + '</li></ol>' + (old ? '<div class="row"><button type="button" class="btn" id="resume">' + TE('fs_resume', { livello: dn + 1 }) + '</button></div>' : '')
      + '<form id="fnew" novalidate><label for="nick">' + TE('fs_nick') + '</label><input id="nick" maxlength="16" required autocomplete="nickname" placeholder="' + esc(T('fs_nick_ph')) + '" value="' + esc(get('irFugaNick') || '') + '" aria-describedby="nerr"><p class="err" id="nerr" role="alert"></p><button type="submit" class="' + (old ? 'line' : 'btn') + '" id="go">' + TE(old ? 'fs_new' : 'fs_start') + '</button></form>' + (best ? '<p class="fine">' + TE('fs_best', { punti: num(best) }) + '</p>' : '')
      + '<h3 class="five">' + TE('fs_five') + '</h3><p class="tapl">' + TE('fs_tapl') + '</p>' + road(dn, -1, 1) + '<div class="card"><div class="tales" aria-live="polite">' + [0, 1, 2, 3, 4].map(function (i) { return '<div class="tale">' + story(i) + (i > dn ? '<p class="shutd">' + TE('fs_locked', { livello: i }) + '</p>' : '') + '</div>'; }).join('') + '</div></div>'
      + '<div id="t10"></div><details class="cred"><summary>' + TE('fs_cred') + '</summary><p>' + TE('fs_cred_i') + ' ' + C.cred.map(function (c) { return esc(c[0]) + ' <a href="' + esc(c[2]) + '" target="_blank" rel="noopener">' + esc(c[1]) + '</a>'; }).join(', ') + '.</p></details></div>';
    function tell(i) { all('.road button').forEach(function (b, k) { b.classList.toggle('now', k === i); b.setAttribute('aria-pressed', k === i); }); all('.tale').forEach(function (e, k) { e.classList.toggle('on', k === i); }); }
    all('.road button').forEach(function (b) { b.onclick = function () { A.tap(); tell(+b.getAttribute('data-l')); }; }); tell(dn);
    if (old) q('#resume').onclick = function () { S = old; flush(S); A.wake(); A.tap(); invite(S.lv); };
    q('#fnew').onsubmit = function (e) {
      e.preventDefault(); var n = q('#nick').value.trim().replace(/\s+/g, ' '), er = q('#nerr'), b = q('#go'); if (n.length < 2) { er.textContent = T('fs_nick_need'); q('#nick').focus(); return; }
      er.textContent = ''; b.disabled = true; A.wake(); A.tap(); function fresh(nk, gid) { S = { v: 1, nick: nk, gid: gid, lv: 0, done: [], q: [], list: [] }; invite(0); }
      post('ir_fs_start', { nick: n, key: myKey() }).then(function (r) { if (!r.success) { b.disabled = false; er.textContent = (r.data && r.data.msg) || T('fs_nick_need'); return; } put('irFugaNick', r.data.nick); fresh(r.data.nick, r.data.gid); }).catch(function () { fresh(n, ''); }); // senza rete si gioca lo stesso, ma il punteggio non va in classifica
    };
    post('ir_fs_top').then(function (r) { var t = q('#t10'); if (t && r.success && !S) t.innerHTML = top10(r.data.top, get('irFugaNick')); }).catch(function () {});
  }
  function vis() { A.hush(document.hidden); if (G && G.start && !G.over && !(G.ev && G.ev.pause)) document.hidden ? TV.pause() : TV.resume(); }
  function size() { if (G && q('#st')) { room(); G.floor.forEach(dress); all('.g').forEach(twoLines); } }

  return {
    start: function (el, conf, tr, ap) {
      this.stop(); C = conf; host = el; api = ap; pool = (tr || []).filter(function (t) { return t && t.id && t.t && t.a && t.k2; });
      if (window.FontFace && !font) { font = 1; var f = new FontFace('IRHand', 'url("' + C.img + 'hand.woff2?v=' + C.v + '")'); f.load().then(function (x) { document.fonts.add(x); }).catch(function () {}); }
      root = el.shadowRoot || el.attachShadow({ mode: 'open' }); root.innerHTML = '<style>' + CSS_TXT + '</style><div class="wrap"></div>'; box = root.querySelector('.wrap'); el.style.minHeight = '';
      document.addEventListener('visibilitychange', vis); window.addEventListener('resize', size); intro();
    },
    stop: function () { stopAll(); TV.kill(); document.removeEventListener('visibilitychange', vis); window.removeEventListener('resize', size); S = null; G = null; }
  };
})();
