/* =====================================================================
   FUGA DAGLI ANNI '80 — il gioco (caricato da ir.js solo in ?gioco=fuga): motore e livello 1. I livelli 2-5 stanno in ir-fuga-livelli.js
   Tutto vive in uno Shadow DOM: gli stili del sito non toccano il gioco e viceversa.
   Ordine: utilità → suoni e musica → stato → stanza → finestre degli oggetti → inizio e fine.
   Cinque livelli in fila (LV): ognuno ha la sua scena, i suoi oggetti, i suoi enigmi e il suo brano.
   La musica di sottofondo è originale, suonata dal browser (Web Audio): nessun file, nessun diritto di altri.
   ===================================================================== */
window.IRFuga = (function () {
  'use strict';
  var C, host, root, tracks, api, box, S, timer = 0, running = false, raf = 0, openName = '', cleanup = [], LV = [], K = null;
  var LS = 'irFuga1', NAMES = { r: 'rosso', g: 'giallo', v: 'verde', b: 'blu' }, COL = { r: '#c8402f', g: '#e0a72e', v: '#4f9a5b', b: '#3f74b8' };
  var reduce = window.matchMedia && matchMedia('(prefers-reduced-motion: reduce)').matches;

  /* ---------- aspetto ---------- */
  var CSS_TXT = [
    ':host{display:block;color:#f4f1ea;font-family:var(--ir-body,system-ui,sans-serif);text-align:left;-webkit-text-size-adjust:100%}',
    '*{box-sizing:border-box;margin:0;padding:0}[hidden]{display:none!important}',
    'button,input{font:inherit;color:inherit}button{cursor:pointer;touch-action:manipulation;-webkit-tap-highlight-color:transparent;background:none;border:0}',
    ':focus-visible{outline:2px solid #e9b48a;outline-offset:2px}img{max-width:100%;display:block}a{color:#e9b48a}',
    'h2,h3,.ti{font-family:var(--cam-display,Georgia,serif);font-weight:700;letter-spacing:-.01em;line-height:1.08}em{font-style:normal;color:#e9b48a}',
    '.btn,.line,.help{display:inline-flex;align-items:center;justify-content:center;min-height:46px;padding:0 20px;border-radius:7px;border:1px solid #8c4f26;background:linear-gradient(#262220,#151312);color:#f4e4d4;text-transform:uppercase;letter-spacing:.09em;font-size:13px;font-weight:700;box-shadow:inset 0 1px 0 rgba(255,235,215,.12),0 3px 0 #0a0908;transition:transform .08s}',
    '.btn:active,.line:active,.help:active{transform:translateY(2px)}.btn:before{content:"";width:8px;height:8px;border-radius:50%;background:#e8792f;margin-right:11px;flex:none;box-shadow:0 0 7px rgba(232,121,47,.7)}.btn:disabled,.line:disabled{opacity:.55}',
    '.line{border-color:#4a403a;color:#cfc6ba}',
    '.game{position:relative;max-width:max(560px,calc((100vh - 288px)*1.83));margin:0 auto;border:1px solid #33291f;border-radius:14px;overflow:hidden;background:#0e0c0b}',
    '.hud{display:flex;align-items:center;gap:8px;padding:8px 10px;background:linear-gradient(#1d1917,#141110);border-bottom:1px solid #33291f}',
    '.clock{flex:1;min-width:0}.clock small{display:block;font-size:12px;color:#a8a398;white-space:nowrap;overflow:hidden;text-overflow:ellipsis}.clock b{font-size:19px;font-variant-numeric:tabular-nums;line-height:1.1}',
    '.slots{display:flex;gap:5px}.slots span{width:29px;height:38px;border-radius:5px;border:2px solid var(--c);display:grid;place-items:center;font-weight:800;font-size:20px;background:#0b0a09;font-variant-numeric:tabular-nums}.slots .on{background:var(--c);color:#fff}.slots.sorted span{box-shadow:0 2px 0 #e9b48a}',
    '.ic{width:42px;height:42px;display:grid;place-items:center;color:#cfc6ba}.ic svg{width:23px;height:23px}.help{padding:0 13px;min-height:42px;font-size:12px}',
    '.stage{position:relative}.pan{overflow-x:auto;overflow-y:hidden;height:clamp(330px,calc(100svh - 330px),560px);overscroll-behavior-x:contain;scrollbar-width:none;background:#0b0908}.pan::-webkit-scrollbar{display:none}',
    '.room{position:relative;height:100%;aspect-ratio:1500/820;overflow:hidden;user-select:none;-webkit-user-select:none}.room>*{position:absolute}.bg{inset:0;width:100%;height:100%;max-width:none}',
    '.beyond{background:radial-gradient(90% 60% at 60% 35%,#ffd9a0,#d3743a 45%,#5b2118 100%);opacity:0}.won .beyond{opacity:1}',
    '.leaf{transform-origin:0 50%;transition:transform 2s cubic-bezier(.5,.05,.3,1)}.leaf i{position:absolute;inset:0;background-size:663.7% 138.05%;background-position:4.867% 42.48%}.won .leaf{transform:perspective(1100px) rotateY(-74deg)}.won .padlock{display:none}',
    '.leaf .padlock{position:absolute;left:67%;top:39.5%;width:30%;filter:brightness(.72) sepia(.25) drop-shadow(-3px 5px 4px rgba(0,0,0,.6))}',
    '.paper{background:#e9dfc6;color:#2c2721}.mini,.sheet{position:absolute;padding:3% 0;filter:brightness(.74) sepia(.18);box-shadow:-2px 4px 6px rgba(0,0,0,.5)}.mini{aspect-ratio:1/1.150;transform:rotate(-3deg)}.mini b,.sheet b{display:block;height:2px;background:#38507e;margin:14% 14% 0;opacity:.75}.mini b:nth-child(3n),.sheet b:nth-child(3n){margin-right:40%}.sheet{transform:rotate(2deg)}',
    '.snap{background:linear-gradient(160deg,#7d6a52,#4d5a52 60%,#3a3028);border:3px solid #d8cfba;border-bottom-width:12px;transform:rotate(4deg);filter:brightness(.7);box-shadow:-2px 4px 6px rgba(0,0,0,.5)}.s2{transform:rotate(-5deg);background:linear-gradient(200deg,#b07a4e,#6a3a30 60%,#2c2320)}',
    '.post{filter:brightness(.8) sepia(.12);box-shadow:-4px 7px 12px rgba(0,0,0,.5)}.post svg{display:block;width:100%;height:100%}.phl{filter:brightness(.8)}',
    '.floor{opacity:0}.notape .floor{opacity:1}',
    '.scr{border-radius:7%/9%;opacity:0;transition:opacity .4s}.scr.on{opacity:1}#rmon{background:radial-gradient(#5148b4,#352c86);border:4px solid #7a72d4}.tvs.on{background:linear-gradient(#0b0f8a 0 13%,#050506 13% 24%,#b6a531 24% 28%,#050506 28% 38%,#3f9e9a 38% 42%,#050506 42% 52%,#b9b9b9 52% 56%,#050506 56% 66%,#58a44c 66% 70%,#050506 70%);border:7px solid #050506}',
    '.night{inset:0;background:rgba(5,8,20,.86);opacity:0;pointer-events:none;transition:opacity .5s}.dark .night{opacity:1}.dark .scr.on{z-index:1;box-shadow:0 0 50px rgba(110,120,255,.45)}',
    '.stars{display:flex;justify-content:space-around;pointer-events:none;z-index:2}.stars span{width:15%;text-align:center}.stars svg{width:62%;display:block;margin:0 auto;opacity:.16;filter:grayscale(1) brightness(1.7);transition:.5s}.stars span:nth-child(even){transform:translateY(22%)}.stars em{font-size:13px;font-weight:700;color:#fff;opacity:0;transition:.5s}.dark .stars svg{opacity:1;filter:drop-shadow(0 0 9px currentColor) brightness(1.35)}.dark .stars em{opacity:1}',
    '.hot{z-index:3;border-radius:10px}.hot:focus-visible{outline-offset:-2px}@media(hover:hover){.hot:hover{box-shadow:0 0 0 2px rgba(233,180,138,.75),0 0 22px rgba(233,180,138,.25)}}',
    '.ping:after{content:"";position:absolute;left:50%;top:50%;width:74px;height:74px;margin:-37px;border:3px solid #ffd2a4;border-radius:50%;box-shadow:0 0 0 2px rgba(0,0,0,.4);animation:ping 1s ease-out 4}@keyframes ping{0%{transform:scale(.45);opacity:1}100%{transform:scale(1.350);opacity:0}}',
    '.arr{position:absolute;top:50%;margin-top:-27px;width:38px;height:54px;background:rgba(16,13,11,.8);border:1px solid #6b4429;color:#f3d3b5;font-size:29px;line-height:1;z-index:4}.arr.l{left:0;border-radius:0 9px 9px 0;border-left:0}.arr.r{right:0;border-radius:9px 0 0 9px;border-right:0}',
    '.toast{position:absolute;left:50%;bottom:12px;transform:translate(-50%,16px);width:max-content;max-width:88%;padding:10px 16px;border-radius:9px;background:#f0e6cf;color:#241d17;font-size:15px;line-height:1.35;opacity:0;pointer-events:none;transition:.25s;z-index:6;box-shadow:0 6px 22px rgba(0,0,0,.5)}.toast.on{opacity:1;transform:translate(-50%,0)}',
    '.foot{padding:11px 12px 12px;background:#141110;border-top:1px solid #33291f;min-height:112px}.goal{font-size:16px;line-height:1.35;font-weight:600}.goal:before{content:"";float:left;width:3px;height:21px;margin-right:10px;background:#e8792f;border-radius:2px}',
    '.bag{display:flex;gap:7px;align-items:center;margin-top:9px;flex-wrap:wrap}.it{width:42px;height:42px;padding:5px;border:1px solid #4a3a2d;border-radius:8px;background:#201b18;display:grid;place-items:center}.it svg{width:100%}.memo{min-height:42px;padding:0 11px;display:inline-flex;align-items:center;border-radius:8px;background:#ece2ca;color:#2a221b;font-size:14px;font-weight:700;font-variant-numeric:tabular-nums}.mem{margin-left:auto;background:none;border:1px solid #4a3a2d;color:#cfc6ba}',
    '.close{position:absolute;inset:0;z-index:10;overflow-y:auto;overscroll-behavior:contain;background:radial-gradient(110% 70% at 50% 25%,#3a2a20,#1a1411 65%,#110e0c)}',
    '.ch{position:sticky;top:0;z-index:5;display:flex;align-items:center;justify-content:space-between;gap:10px;padding:8px 8px 8px 16px;background:linear-gradient(#241b16,rgba(36,27,22,.94))}.ch h2{font-size:clamp(17px,5vw,23px);white-space:nowrap;overflow:hidden;text-overflow:ellipsis}.xb{width:44px;height:44px;font-size:19px;flex:none}',
    '.cb{padding:8px 16px 22px;max-width:620px;margin:0 auto;text-align:center}.tip{font-size:16px;line-height:1.45;margin:14px auto 0;max-width:46ch}.cb .line,.cb .btn{margin-top:14px}',
    '.note{position:relative;max-width:420px;margin:12px auto;padding:30px 24px 34px;font:italic 20px/1.5 Georgia,serif;color:#25407a;text-align:left;transform:rotate(-1deg);box-shadow:0 14px 30px rgba(0,0,0,.5);background:repeating-linear-gradient(#efe6cf 0 29px,#c9cfd2 29px 30px)}.squared{background:linear-gradient(#cdd6d8 1px,transparent 1px) 0 0/16px 16px,linear-gradient(90deg,#cdd6d8 1px,#efe6cf 1px) 0 0/16px 16px;font-size:18px}.squared table{width:100%;margin:14px 0;font-size:25px;font-weight:700}.squared td:nth-child(odd){color:#a8392a}',
    '.bigpost{width:min(300px,76%);margin:4px auto;box-shadow:0 16px 36px rgba(0,0,0,.6)}.bigpost svg{display:block}',
    '.drawer{display:grid;grid-template-columns:repeat(auto-fit,minmax(130px,1fr));gap:12px;padding:16px;margin-top:8px;border-radius:6px;background:linear-gradient(#5a3a24,#472c1a);box-shadow:inset 0 10px 26px rgba(0,0,0,.65),0 0 0 9px #6e4629}.denim{background:repeating-linear-gradient(48deg,#3a5676 0 2px,#344e6c 2px 4px);box-shadow:inset 0 10px 26px rgba(0,0,0,.5),inset 0 0 0 5px #3b5777,inset 0 0 0 6px #c08a4a}',
    '.thing{padding:12px 8px;border-radius:8px;background:rgba(12,9,7,.56);display:flex;flex-direction:column;align-items:center;gap:5px}.thing svg,.thing img,.thing i{width:100%;height:88px;object-fit:contain}.thing i{display:grid;place-items:center;font:700 44px Georgia,serif;color:#e9b48a}.thing b{font-size:15px;line-height:1.2}.thing small{font-size:13px;color:#cfc0ae}.use{box-shadow:0 0 0 2px #d08c57}.gone{opacity:.35}.seen{opacity:.7}',
    '.memo-card{padding:10px 0 16px;text-align:left}.memo-card .obj{width:min(280px,72%);max-height:240px;object-fit:contain;margin:4px auto 16px;filter:drop-shadow(0 14px 18px rgba(0,0,0,.55))}figure{margin:0 auto 14px;text-align:center}.pic{max-height:260px;width:auto;margin:0 auto;border-radius:6px;object-fit:contain}figcaption{font-size:12px;color:#a8a398;margin-top:6px}.kick{color:#e9b48a;font-size:13px}.memo-card h3{font-size:20px;margin:2px 0 4px}.memo-card p{font-size:16px;line-height:1.5}.list .memo-card{border-bottom:1px solid #3d2d22}',
    '.tapebox{position:relative;max-width:430px;margin:6px auto 0;touch-action:none;cursor:grab;padding-bottom:37%}.tapebox>img{width:100%;position:relative;filter:drop-shadow(0 12px 14px rgba(0,0,0,.5));pointer-events:none}.mess{position:absolute;left:0;bottom:0;width:100%}',
    '.hub{position:absolute;width:10.500%;aspect-ratio:1;border-radius:50%;top:23.700%;pointer-events:none;background:repeating-conic-gradient(from -8deg,#26221f 0 16deg,transparent 16deg 60deg)}.hub:after{content:"";position:absolute;inset:16%;border-radius:50%;background:#efece6}.h1{left:24.400%}.h2{left:65.500%}',
    '.crank{position:absolute;width:10.500%;aspect-ratio:1;top:23.700%;left:24.400%;pointer-events:none}.crank i{position:absolute;left:32%;top:32%;width:290%;height:36%;border-radius:0 40px 40px 0;transform-origin:6% 50%;background:linear-gradient(90deg,#d9e6ee 0 78%,#2c5fa8 78%);box-shadow:0 7px 9px rgba(0,0,0,.5),inset 0 -4px 5px rgba(40,60,80,.4)}',
    '.bar{height:7px;max-width:430px;margin:12px auto 0;border-radius:4px;background:#0c0a09;overflow:hidden}.bar i{display:block;height:100%;width:0;background:#d08c57}',
    '.wk{display:flex;gap:14px;align-items:center;justify-content:center;text-align:left}.wkimg{position:relative;width:min(40%,210px);flex:none}.reel{position:absolute;width:9%;aspect-ratio:1;left:45.500%;border-radius:50%;background:conic-gradient(#fff0 0 80deg,#1a1716 80deg 120deg,#fff0 120deg 200deg,#1a1716 200deg 240deg,#fff0 240deg 320deg,#1a1716 320deg)}.r1{top:56.200%}.r2{top:69.200%}.led{position:absolute;left:61%;top:41%;width:6%;aspect-ratio:1;border-radius:50%;background:#4a1613}.led.on{background:#ff4b35;box-shadow:0 0 16px 5px rgba(255,75,53,.8)}',
    '.card{flex:1;max-width:300px;background:#ece2ca;color:#2a221b;border-radius:5px;padding:10px 12px 12px;border-top:8px solid #b8402f}.card small{display:flex;justify-content:space-between;align-items:center;font-size:13px}.count{background:#14110f;color:#f1ead9;padding:3px 7px;border-radius:3px;font:700 21px ui-monospace,Menlo,monospace;letter-spacing:.14em}ol{list-style:none}.card li{display:flex;gap:9px;padding:6px 0;border-bottom:1px solid #b9ad92;font:italic 15px/1.25 Georgia,serif;color:#25407a}.card li b{font:700 14px ui-monospace,Menlo,monospace;color:#5a4a3b}',
    '.keys{display:flex;gap:6px;justify-content:center;margin-top:16px}.keys button{flex:1;max-width:84px;height:52px;border-radius:5px;background:linear-gradient(#dcd8cf,#a9a499);color:#201c19;font-size:16px;box-shadow:0 4px 0 #5f5a51}.keys .or{background:linear-gradient(#f08a48,#c25e20);box-shadow:0 4px 0 #6d3411}.keys .on,.keys button:active{transform:translateY(3px);box-shadow:0 1px 0 #5f5a51}',
    '.pick,.kb,.rem{display:grid;grid-template-columns:repeat(5,1fr);gap:7px;max-width:400px;margin:14px auto 0}.pick button,.kb button,.rem button{height:48px;border-radius:6px;font-weight:700;font-size:18px;background:linear-gradient(#4a3f38,#332b26);box-shadow:0 3px 0 #15110f}.pick button:active,.kb button:active,.rem button:active{transform:translateY(2px)}',
    '.kb button{background:linear-gradient(#5d4c3d,#40342a)}.kb .wide{grid-column:2/5;letter-spacing:.1em}.kb .two{font-size:15px;grid-column:span 2}.kb .two:last-child{grid-column:span 3}.kb .digit{grid-column:1/6}',
    '.digit{display:inline-flex;align-items:center;gap:14px;margin:14px auto 0;padding:7px 9px 7px 18px;border-radius:9px;background:#0f0c0a;border:2px solid var(--c);animation:pop .4s}.digit small{font-size:16px;font-weight:600}.digit b{min-width:48px;font-size:34px;line-height:52px;text-align:center;border-radius:5px;background:var(--c);color:#fff}@keyframes pop{0%{transform:scale(.7);opacity:0}70%{transform:scale(1.050)}}',
    '.mon{position:relative;max-width:400px;margin:0 auto}.crt{position:absolute;left:9.500%;top:12%;width:81%;height:69%;border-radius:5%/7%;background:#40318d;border:clamp(8px,3vw,14px) solid #7869c4;overflow:hidden}.crt:after,.tvx:after{content:"";position:absolute;inset:0;background:repeating-linear-gradient(transparent 0 2px,rgba(0,0,0,.16) 2px 3px),radial-gradient(transparent 60%,rgba(0,0,0,.35));pointer-events:none}.crt pre{word-break:normal;font:700 clamp(8.500px,2.500vw,11px)/1.35 ui-monospace,Menlo,Consolas,monospace;color:#a99ff0;text-align:left;white-space:pre-wrap;padding:3px}.crt.quiz pre{font-size:clamp(11px,3.300vw,14px)}.load{animation:load .12s steps(1) infinite}@keyframes load{0%{border-color:#7869c4}25%{border-color:#588d43}50%{border-color:#b8c76f}75%{border-color:#68372b}}',
    '.drv{position:relative;width:min(230px,58%);margin:10px auto 0}.drv i{position:absolute;left:9%;top:64%;width:9px;height:9px;border-radius:50%;background:#3a1210}.drv i.on{background:#ff3e2c;box-shadow:0 0 10px 3px rgba(255,62,44,.7)}',
    '.tel{overflow:hidden;max-width:min(470px,42svh);margin:0 auto}.telin{position:relative;width:118%;margin-left:-11%}.telin>img{width:100%;pointer-events:none}.telin svg{position:absolute;inset:0;width:100%;height:100%;touch-action:none;cursor:grab}#wheel{opacity:.0;transition:opacity .15s}#wheel.on{opacity:1}.telin .tl{position:absolute;width:13%;left:38.500%;top:55%;filter:drop-shadow(-3px 6px 5px rgba(0,0,0,.6))}.num{font:700 25px ui-monospace,Menlo,monospace;letter-spacing:.1em;margin-top:4px;color:#e9b48a}',
    '.tele{position:relative;max-width:480px;margin:0 auto}.tvx{position:absolute;left:7%;top:10.500%;width:68%;height:80%;background:#000;border-radius:5%/7%;overflow:hidden;padding:3% 4%}.tt{font:700 clamp(10px,3vw,14px)/1.36 ui-monospace,Menlo,Consolas,monospace;text-align:left;color:#fff;white-space:nowrap}.tt .h{display:flex;justify-content:space-between;background:#1212c0;margin:0 -2%;padding:0 2%}.tt .big{font-size:1.600em;color:#ffee4a;text-align:center}.tt .li{display:flex}.tt .li i{flex:1;margin:0 .5em;border-bottom:2px dotted;transform:translateY(-.35em)}.tt .y{color:#ffee4a}.tt .c{color:#4be8e8}.tt .g{color:#5fe05f;margin-top:.4em}.tt .r{color:#ff5b4d;text-align:center}.tt .dig{font-size:3em;line-height:1.050;color:#6a8dff;text-align:center}',
    '.rem{max-width:330px;padding:12px;border-radius:12px;background:linear-gradient(#211d1b,#141110);border:1px solid #453a32}',
    '.lk{position:relative;width:min(330px,94%);margin:0 auto}.lk>img{width:100%}.lk .w{position:absolute;display:flex;align-items:center;transform:translateY(-50%)}.lk .w:nth-child(1){left:47%;top:46.400%}.lk .w:nth-child(2){left:48%;top:57.200%}.lk .w:nth-child(3){left:49%;top:68%}.lk .w:nth-child(4){left:50.500%;top:79.600%}.lk .w button{width:44px;height:38px;font-size:25px;color:#1c130b;display:grid;place-items:center}.lk .w b{width:72px;height:33px;display:grid;place-items:center;font-size:23px;color:#f7f2e6;background:linear-gradient(90deg,#15110e,#5c564c 30%,#6d675b 50%,#5c564c 70%,#15110e);border-radius:3px;border-bottom:4px solid var(--c)}.no{animation:no .4s}@keyframes no{20%,60%{transform:translateX(-8px)}40%,80%{transform:translateX(8px)}}',
    '.page{max-width:640px;margin:0 auto}.hero{position:relative;height:clamp(200px,52vw,330px);border-radius:14px;overflow:hidden;background-size:cover;background-position:60% 40%;display:flex;align-items:flex-end}.hero:before{content:"";position:absolute;inset:0;background:linear-gradient(rgba(10,8,7,.1),rgba(10,8,7,.35) 40%,rgba(10,8,7,.95))}.hero>div{position:relative;padding:16px;width:100%;text-align:center}.date{font-size:14px;color:#e6d6c3}.ti{font-size:clamp(28px,8.600vw,46px);text-align:center;margin-top:3px}',
    '.lead{font-size:17px;line-height:1.5;margin-top:16px}.how{color:#bdb5a8;font-size:15px;line-height:1.5;margin-top:10px}.fine{font-size:13px;line-height:1.45;color:#a8a398;margin-top:10px;text-align:center}.row{display:flex;gap:10px;flex-wrap:wrap;justify-content:center;margin-top:18px}',
    'form{margin-top:18px;padding:16px;border:1px solid #3a2c22;border-radius:12px;background:#151210;display:grid;gap:9px}label{font-weight:600;font-size:15px}input{height:50px;width:100%;padding:0 14px;border-radius:7px;border:1px solid #6a4a34;background:#0b0a09;font-size:17px}input::placeholder{color:#8b8479}.err{color:#ff9c86;font-size:14px;line-height:1.35}.err:empty{display:none}',
    '.top{margin-top:22px;padding:16px;border:1px solid #3a2c22;border-radius:12px;background:#151210}.top h3{font-size:23px;text-align:center;margin-bottom:8px}.top li{display:flex;align-items:center;gap:10px;padding:9px 4px;border-bottom:1px solid #2a211b;font-variant-numeric:tabular-nums}.top li b{width:24px;color:#e9b48a}.top li span{flex:1;min-width:0;overflow:hidden;text-overflow:ellipsis;white-space:nowrap}.top li small{color:#a8a398;font-size:14px}.top li i{font-style:normal;font-weight:700;min-width:58px;text-align:right}.top .me{background:#2b1d14}',
    '.score{display:grid;grid-template-columns:repeat(3,1fr);margin-top:18px;border:1px solid #3a2c22;border-radius:12px;background:#151210}.score div{padding:12px 6px;text-align:center}.score div+div{border-left:1px solid #3a2c22}.score small{display:block;font-size:13px;color:#a8a398}.score small:first-letter{text-transform:uppercase}.score b{display:block;font-size:25px;font-variant-numeric:tabular-nums}.verdict{margin-top:14px;font-size:16px;line-height:1.45;text-align:center}',
    '.song{display:flex;gap:14px;align-items:center;margin-top:18px;padding:12px;border:1px solid #3a2c22;border-radius:12px;background:#151210}.song img{width:38%;max-width:200px;border-radius:7px;object-fit:contain}.song div{flex:1;min-width:0;line-height:1.35}.song small,.song span{display:block;font-size:14px;color:#bdb5a8}.song b{font-size:17px}.song .btn{margin-top:10px;padding:0 12px;font-size:12px;letter-spacing:.04em}',
    '.road{display:grid;grid-template-columns:repeat(5,minmax(0,1fr));gap:7px;margin-top:14px}.road li{position:relative;text-align:center;border-radius:9px;padding-bottom:4px}.road img{width:100%;aspect-ratio:420/230;object-fit:cover;border-radius:7px;border:1px solid #3a2c22;filter:grayscale(.35) brightness(.72)}.road .now img{filter:none;border-color:#e9b48a;box-shadow:0 0 0 1px #e9b48a}.road .ok img{filter:none}.road b{position:absolute;left:50%;top:0;transform:translate(-50%,-38%);width:25px;height:25px;border-radius:50%;display:grid;place-items:center;font-size:13px;background:#1d1713;border:1px solid #7a5033;color:#f3d3b5}.road .now b{background:#e8792f;color:#160d07;border-color:#ffd2a4}.road .ok b{background:#4f9a5b;color:#fff;border-color:#a7d6ae}.road span{display:block;margin-top:5px;font-size:clamp(11px,3vw,14px);line-height:1.2;font-weight:600}.road small{display:block;font-size:11px;line-height:1.2;margin-top:2px;color:#a8a398}.five{text-align:center;font-size:21px;margin:20px 0 18px}',
    '.five{margin-bottom:4px}.tapl{text-align:center;font-size:15px;color:#cfc6ba;margin-bottom:22px}.pick5 button{position:relative;text-align:center;border-radius:9px;padding:0 0 6px;min-width:0}.pick5 button img{transition:filter .2s}.pick5 .now span{color:#e9b48a}.tales{display:grid;margin-top:14px;border:1px solid #3a2c22;border-radius:12px;background:#151210}.tale{grid-area:1/1;scroll-margin:90px 0 96px;visibility:hidden;opacity:0;transition:opacity .25s;padding:14px 16px 16px}.tale.on{visibility:visible;opacity:1}.tale h3{font-size:24px;margin:2px 0 7px}.tale p{font-size:16px;line-height:1.5}.tale .date{font-size:14px;color:#e9b48a}.tale .shutd{margin-top:10px;font-size:14px;color:#cfc6ba}.shutd:before{content:"";display:inline-block;width:12px;height:14px;margin-right:8px;vertical-align:-2px;background:linear-gradient(#e9b48a,#e9b48a) 0 100%/12px 9px no-repeat,radial-gradient(circle at 50% 100%,transparent 3px,#e9b48a 3.400px 4.800px,transparent 5.200px) 50% 0/12px 6px no-repeat}',
    '.next{display:flex;flex-direction:column;margin-top:18px;border:1px solid #3a2c22;border-radius:12px;overflow:hidden;background:#151210}.next img{width:100%}.next div{padding:14px 16px 16px}.next h3{font-size:25px;margin:2px 0 7px}.next p:last-child{font-size:16px;line-height:1.5}.next .date{color:#e9b48a}.quit{background:none;border:1px solid #4a3a2d;color:#cfc6ba}#bag{display:flex;gap:7px;flex-wrap:wrap;align-items:center}#bag:empty{display:none}.pips{gap:4px}.pips span{width:27px;height:27px;border-radius:50%;border:1px solid #6b4a33;font-size:13px;color:#a8a398}.lv4 .pips,.lv3 .pips{gap:3px}@media(max-width:760px){.pips span{width:23px;height:23px;font-size:12px}}.pips .on{background:#4f9a5b;border-color:#8cc596;color:#fff}',
    '.cred{margin-top:20px;font-size:13px;color:#a8a398;line-height:1.6}.cred summary{cursor:pointer;min-height:32px}',
    '@media(min-width:761px){.pan{height:auto}.room{width:100%;height:auto}.hero{background-position:50% 45%}.hud{padding:10px 16px;gap:14px}.slots{gap:8px}.slots span{width:36px;height:42px}.pips span{width:34px;height:34px}.foot{display:flex;align-items:center;justify-content:space-between;gap:20px;min-height:66px}.bag{margin-top:0;flex:none;flex-wrap:nowrap}}',
    '@media(prefers-reduced-motion:reduce){*{animation-duration:.01s!important;animation-iteration-count:1!important;transition-duration:.01s!important}.ping:after{animation:none;opacity:1}}'
  ].join('');

  /* ---------- utilità ---------- */
  function esc(s) { return String(s == null ? '' : s).replace(/[&<>"']/g, function (c) { return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]; }); }
  function T(k, r) { var s = C.t[k] || ''; for (var a in (r || {})) s = s.split('{' + a + '}').join(r[a]); return s; }
  function TE(k, r) { return esc(T(k, r)).replace(/\*(.+?)\*/g, '<em>$1</em>'); }
  function q(s) { return root.querySelector(s); }
  function all(s) { return Array.prototype.slice.call(root.querySelectorAll(s)); }
  function rnd(n) { return Math.floor(Math.random() * n); }
  function mix(a) { a = a.slice(); for (var i = a.length - 1; i > 0; i--) { var j = rnd(i + 1), t = a[i]; a[i] = a[j]; a[j] = t; } return a; }
  function img(n) { return C.img + n + '.webp?v=' + C.v; }
  function mmss(s) { s = Math.max(0, Math.round(s)); return Math.floor(s / 60) + ':' + ('0' + (s % 60)).slice(-2); }
  function num(n) { return String(n).replace(/\B(?=(\d{3})+(?!\d))/g, '.'); }
  function get(k) { try { return localStorage.getItem(k); } catch (e) { return null; } }
  function put(k, v) { try { if (v == null) localStorage.removeItem(k); else localStorage.setItem(k, v); } catch (e) {} }
  function save() { if (S) put(LS, JSON.stringify(S)); }
  function post(action, d) {
    var f = new FormData(); f.append('action', action); for (var k in (d || {})) f.append(k, d[k]);
    return fetch(C.ajax, { method: 'POST', body: f, credentials: 'same-origin' }).then(function (r) { return r.json(); });
  }
  function myKey() { var k = get('irFugaKey'); if (!k) { k = ''; var a = new Uint8Array(24); crypto.getRandomValues(a); a.forEach(function (x) { k += ('0' + x.toString(16)).slice(-2); }); put('irFugaKey', k); } return k; }
  function later(fn, ms) { var t = setTimeout(fn, ms); cleanup.push(function () { clearTimeout(t); }); return t; }

  /* ---------- suoni e musica ---------- */
  var A = (function () {
    var ctx = null, master, mus, echo, on = get('irFugaMus') !== 'off', loop = 0, step = 0, next = 0, noiseBuf, tune = 0, TUNES = [];
    function ac() {
      if (!ctx) {
        var K = window.AudioContext || window.webkitAudioContext; if (!K) return null;
        ctx = new K(); master = ctx.createGain(); master.gain.value = .9; master.connect(ctx.destination);
        mus = ctx.createGain(); mus.gain.value = 0; mus.connect(master);
        echo = ctx.createDelay(1); echo.delayTime.value = .42; var fb = ctx.createGain(); fb.gain.value = .34; var lp = ctx.createBiquadFilter(); lp.type = 'lowpass'; lp.frequency.value = 2200;
        echo.connect(lp); lp.connect(fb); fb.connect(echo); lp.connect(mus);
        noiseBuf = ctx.createBuffer(1, ctx.sampleRate, ctx.sampleRate); var d = noiseBuf.getChannelData(0); for (var i = 0; i < d.length; i++) d[i] = Math.random() * 2 - 1;
      }
      if (ctx.state === 'suspended') ctx.resume();
      return ctx;
    }
    function tone(f, dur, type, vol, when, to, out, att) {
      var c = ac(); if (!c) return; var t = when || c.currentTime, o = c.createOscillator(), g = c.createGain();
      o.type = type || 'sine'; o.frequency.setValueAtTime(f, t); if (to) o.frequency.exponentialRampToValueAtTime(to, t + dur);
      g.gain.setValueAtTime(.0001, t); g.gain.linearRampToValueAtTime(vol, t + (att || .006)); g.gain.exponentialRampToValueAtTime(.0001, t + dur);
      o.connect(g); g.connect(out || master); o.start(t); o.stop(t + dur + .05); return g;
    }
    function noise(dur, vol, freq, when, type, out) {
      var c = ac(); if (!c) return; var t = when || c.currentTime, s = c.createBufferSource(), f = c.createBiquadFilter(), g = c.createGain();
      s.buffer = noiseBuf; f.type = type || 'bandpass'; f.frequency.value = freq || 1500; g.gain.setValueAtTime(vol, t); g.gain.exponentialRampToValueAtTime(.0001, t + dur);
      s.connect(f); f.connect(g); g.connect(out || master); s.start(t, Math.random() * .4); s.stop(t + dur + .02);
    }
    /* il brano: 8 battute in la minore, 92 bpm; tappeto, basso, campanelle con eco e batteria leggera */
    var CH = [[57, 60, 64, 67], [53, 57, 60, 64], [48, 55, 60, 64], [55, 59, 62, 69], [57, 60, 64, 71], [53, 57, 60, 67], [50, 57, 60, 65], [52, 56, 59, 62]],
      MEL = [76, 0, 72, 0, 0, 71, 0, 67, 69, 0, 0, 72, 0, 0, 0, 0, 67, 0, 72, 0, 0, 76, 0, 74, 74, 0, 0, 71, 0, 0, 67, 0, 72, 0, 76, 0, 0, 79, 0, 76, 77, 0, 0, 76, 0, 72, 0, 0, 74, 0, 0, 77, 0, 76, 0, 74, 71, 0, 0, 68, 0, 0, 71, 0];
    function hz(n) { return 440 * Math.pow(2, (n - 69) / 12); }
    function sched() {
      if (!ctx) return; var u = TUNES[tune] || TUNES[0], sp = 60 / u.bpm / u.div;
      if (next < ctx.currentTime - .5) next = ctx.currentTime + .05; // scheda rimasta in secondo piano
      while (next < ctx.currentTime + .35) { u.play(step, next, sp); step++; next += sp; }
    }
    /* accordo tenuto, con filtro che si apre piano */
    function pad(notes, t, len, v, type, f0, f1) {
      notes.forEach(function (n) { [-5, 5].forEach(function (dt) {
        var o = ctx.createOscillator(), f = ctx.createBiquadFilter(), g = ctx.createGain(); o.type = type || 'sawtooth'; o.frequency.value = hz(n); o.detune.value = dt; f.type = 'lowpass'; f.frequency.setValueAtTime(f0, t); f.frequency.linearRampToValueAtTime(f1, t + len / 2); f.frequency.linearRampToValueAtTime(f0, t + len);
        g.gain.setValueAtTime(.0001, t); g.gain.linearRampToValueAtTime(v, t + Math.min(.5, len / 4)); g.gain.setValueAtTime(v, t + len * .87); g.gain.linearRampToValueAtTime(.0001, t + len * 1.07); o.connect(f); f.connect(g); g.connect(mus); o.start(t); o.stop(t + len * 1.1); }); });
    }
    /* nota con vibrato: chitarra da spiaggia, fischio */
    function sing(n, t, len, v, type, rate, depth, att) {
      var o = ctx.createOscillator(), l = ctx.createOscillator(), lg = ctx.createGain(), g = ctx.createGain(); o.type = type; o.frequency.value = hz(n); l.frequency.value = rate; lg.gain.value = hz(n) * depth; l.connect(lg); lg.connect(o.frequency);
      g.gain.setValueAtTime(.0001, t); g.gain.linearRampToValueAtTime(v, t + (att || .008)); g.gain.exponentialRampToValueAtTime(.0001, t + len); o.connect(g); g.connect(mus); g.connect(echo); o.start(t); l.start(t); o.stop(t + len + .05); l.stop(t + len + .05);
    }
    function wave(t) { // onda sulla riva
      var b = ctx.createBufferSource(), f = ctx.createBiquadFilter(), g = ctx.createGain(); b.buffer = noiseBuf; b.loop = true; f.type = 'lowpass'; f.frequency.setValueAtTime(380, t); f.frequency.linearRampToValueAtTime(1500, t + 2.2); f.frequency.linearRampToValueAtTime(420, t + 5.5);
      g.gain.setValueAtTime(.0001, t); g.gain.linearRampToValueAtTime(.055, t + 2.2); g.gain.linearRampToValueAtTime(.0001, t + 5.6); b.connect(f); f.connect(g); g.connect(mus); b.start(t); b.stop(t + 5.7);
    }
    function kick(t, v) { tone(120, .2, 'sine', v || .26, t, 42, mus); }
    function snare(t, v) { noise(.17, v || .06, 1700, t, 'bandpass', mus); tone(190, .1, 'triangle', (v || .06) * .8, t, 130, mus); }
    function hat(t, v) { noise(.035, v, 7800, t, 'highpass', mus); }
    TUNES = [
      { bpm: 92, div: 2, play: function (n, t, sp) { // 1. cameretta, 1985: tastiere morbide e campanelle
        var c = CH[Math.floor(n / 8) % 8], e = n % 8, m = MEL[n % 64];
        if (e === 0) pad(c, t, sp * 8, .021, 'sawtooth', 420, 880);
        if (e !== 3 && e !== 6) tone(hz(c[0] - 12 - (c[0] > 56 ? 12 : 0)), sp * 1.1, 'triangle', .15, t, 0, mus);
        if (m) { tone(hz(m), 1.1, 'sine', .05, t, 0, mus); tone(hz(m) * 2.005, .5, 'sine', .016, t, 0, mus); tone(hz(m), .7, 'sine', .032, t, 0, echo); }
        if (e === 0 || e === 5) kick(t); if (e === 2 || e === 6) snare(t); hat(t, e % 2 ? .017 : .01);
      } },
      { bpm: 100, div: 4, play: function (n, t, sp) { // 2. bar, 1978: piano elettrico, basso funk, charleston
        var CC = [[53, 57, 60, 64], [53, 57, 59, 64], [52, 55, 59, 62], [55, 58, 61, 64]], RT = [38, 43, 36, 45], b = Math.floor(n / 16) % 4, e = n % 16, c = CC[b], rt = RT[b];
        if (e === 0 || e === 6 || e === 11) c.forEach(function (x) { tone(hz(x), e ? .3 : .75, 'sine', .042, t, 0, mus); tone(hz(x) * 2, .22, 'sine', .014, t, 0, mus); tone(hz(x) * 7, .05, 'sine', .004, t, 0, mus); });
        var B = { 0: 0, 3: 0, 4: 12, 7: 10, 8: 0, 10: 7, 14: 10, 15: 12 }; if (B[e] != null) tone(hz(rt + B[e]), sp * 1.5, 'triangle', .17, t, 0, mus);
        if (e === 0 || e === 7 || e === 10) kick(t, .22); if (e === 4 || e === 12) snare(t, .05); hat(t, e % 4 === 2 ? .022 : .009);
        var L = [0, 0, 72, 0, 74, 0, 0, 77, 0, 76, 0, 74, 0, 72, 0, 69, 0, 0, 71, 0, 0, 74, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 71, 0, 72, 0, 0, 76, 0, 74, 0, 71, 0, 67, 0, 0, 70, 0, 73, 0, 76, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0], m = L[n % 64]; if (m && Math.floor(n / 64) % 2) sing(m, t, .5, .03, 'triangle', 5.5, .006, .02);
      } },
      { bpm: 152, div: 2, play: function (n, t, sp) { // 3. spiaggia, 1965: chitarra col riverbero, twist, mare
        var RT = [48, 48, 45, 45, 41, 41, 43, 43], b = Math.floor(n / 8) % 8, e = n % 8, rt = RT[b], third = b === 2 || b === 3 ? 3 : 4, W = [0, 0, third, 4 + third - 4, 7, 7, 9 - (third === 3 ? 1 : 0), 7];
        tone(hz(rt - 12 + W[e] + (rt < 43 ? 12 : 0)), sp * .9, 'triangle', .13, t, 0, mus);
        if (e === 2 || e === 6) [0, third, 7].forEach(function (x) { tone(hz(rt + 12 + x), .13, 'sawtooth', .011, t, 0, mus); });
        if (e === 0 || e === 4 || e === 5) kick(t, .16); if (e === 2 || e === 6) snare(t, .04); hat(t, .008);
        var M = [79, 0, 76, 0, 72, 0, 76, 0, 79, 0, 81, 79, 0, 0, 0, 0, 76, 0, 72, 0, 69, 0, 72, 0, 76, 0, 77, 76, 0, 0, 0, 0, 77, 0, 74, 0, 72, 0, 69, 0, 72, 0, 74, 0, 77, 0, 0, 0, 74, 0, 71, 0, 74, 0, 79, 0, 77, 0, 74, 0, 71, 0, 0, 0], m = M[n % 64]; if (m) sing(m - 12, t, .55, .05, 'triangle', 6.5, .012);
        if (n % 32 === 0) wave(t);
      } },
      { bpm: 134, div: 4, play: function (n, t, sp) { // 4. sala giochi, 1982: suoni da cabinato
        var RT = [45, 41, 48, 43], TH = [3, 4, 4, 4], b = Math.floor(n / 16) % 4, e = n % 16, rt = RT[b], AR = [0, 7, 12, 12 + TH[b], 7, 12, 12 + TH[b], 19];
        tone(hz(rt + 12 + AR[e % 8]), sp * .8, 'square', .021, t, 0, mus); if (e % 2 === 0) tone(hz(rt - 12 + (e % 4 ? 12 : 0)), sp * 1.5, 'square', .046, t, 0, mus);
        if (e % 8 === 0) kick(t, .17); if (e % 8 === 4) noise(.09, .035, 4200, t, 'highpass', mus); if (e % 4 === 2) hat(t, .012);
        var M = [81, 0, 0, 84, 0, 0, 88, 0, 86, 0, 84, 0, 83, 0, 84, 0, 81, 0, 0, 77, 0, 0, 81, 0, 84, 0, 0, 0, 0, 0, 0, 0, 79, 0, 0, 84, 0, 0, 88, 0, 91, 0, 88, 0, 86, 0, 84, 0, 83, 0, 0, 86, 0, 0, 83, 0, 79, 0, 0, 0, 0, 0, 0, 0], m = M[n % 64]; if (m && Math.floor(n / 64) % 3) tone(hz(m), sp * 2.2, 'square', .024, t, 0, echo), tone(hz(m), sp * 1.8, 'square', .023, t, 0, mus);
      } },
      { bpm: 88, div: 4, play: function (n, t, sp) { // 5. strada, estate: chitarra in levare e un fischio
        var CC = [[55, 59, 62], [57, 60, 64], [48, 55, 60, 64], [50, 57, 62, 66]], RT = [43, 45, 36, 38], b = Math.floor(n / 16) % 4, e = n % 16, c = CC[b], rt = RT[b];
        if (e % 8 === 4 || e % 8 === 6) c.forEach(function (x, i) { tone(hz(x + 12), .16, 'sawtooth', .012, t + i * .008, 0, mus); tone(hz(x + 12), .3, 'triangle', .03, t + i * .008, 0, mus); });
        var B = { 0: 0, 3: 0, 6: 7, 8: 0, 11: 7, 14: 4 }; if (B[e] != null) tone(hz(rt + B[e]), sp * 2, 'triangle', .16, t, 0, mus);
        if (e === 0 || e === 8) kick(t, .2); if (e === 4 || e === 12) noise(.06, .06, 1500, t, 'bandpass', mus); if (e % 2 === 0) hat(t, .009);
        var M = [74, 0, 0, 0, 79, 0, 78, 0, 79, 0, 0, 0, 83, 0, 0, 0, 81, 0, 0, 0, 0, 0, 79, 0, 76, 0, 0, 0, 0, 0, 0, 0, 72, 0, 76, 0, 79, 0, 0, 0, 76, 0, 0, 0, 74, 0, 0, 0, 78, 0, 0, 0, 74, 0, 0, 0, 69, 0, 0, 0, 0, 0, 0, 0], m = M[n % 64]; if (m && Math.floor(n / 64) % 2) sing(m + 12, t, .6, .02, 'sine', 5.5, .009, .05);
      } }
    ];
    function vol(v) { if (ctx) { mus.gain.cancelScheduledValues(ctx.currentTime); mus.gain.setTargetAtTime(v, ctx.currentTime, .35); } }
    var A = {
      tone: tone, noise: noise, now: function () { return ac() ? ctx.currentTime : 0; },
      isOn: function () { return on; },
      music: function (go) {
        clearInterval(loop); loop = 0; if (!go || !on || (api && api.busy())) { vol(0); return; }
        if (!ac()) return; next = ctx.currentTime + .08; loop = setInterval(sched, 110); vol(.62);
      },
      duck: function (d) { if (loop) vol(d ? .1 : .62); },
      toggle: function () { on = !on; put('irFugaMus', on ? 'on' : 'off'); A.music(on && running); return on; },
      tune: function (n) { if (n !== tune) { tune = n; step = 0; } },
      tap: function () { noise(.03, .1, 2600); },
      click: function () { noise(.02, .22, 1500); tone(160, .05, 'square', .03); },
      good: function () { [523, 659, 784, 1047].forEach(function (f, i) { tone(f, .5, 'triangle', .09, ac() && ctx.currentTime + i * .09); }); },
      bad: function () { tone(150, .22, 'square', .05, 0, 95); },
      paper: function () { noise(.16, .09, 3800, 0, 'highpass'); },
      wood: function () { noise(.2, .16, 420); tone(95, .12, 'sine', .14); },
      beep: function () { tone(988, .16, 'square', .05); },
      key: function () { noise(.025, .16, 3000); },
      latch: function () { noise(.05, .3, 1900); noise(.09, .3, 700, ac() && ctx.currentTime + .09); }
    };
    return A;
  })();

  /* ---------- poster: sette film usciti entro il 1985 (disegni originali, solo titolo e anno) ---------- */
  var FILM = [
    { t: 'Il tempo delle mele', y: 1980, bg: '#d9c3a0', ink: '#7c2f22', a: '<circle cx="100" cy="128" r="50" fill="#a8392a"/><path d="M100 84q4-22 20-26" stroke="#54381f" stroke-width="5" fill="none"/><path d="M106 74q22-16 34 2-20 12-34-2z" fill="#5d7a3c"/><path d="M58 128a42 42 0 0 1 84 0" fill="none" stroke="#2b2320" stroke-width="7"/><rect x="48" y="118" width="17" height="34" rx="8" fill="#2b2320"/><rect x="135" y="118" width="17" height="34" rx="8" fill="#2b2320"/>' },
    { t: 'E.T. l’extra-terrestre', y: 1982, bg: '#101a30', ink: '#e8d9b4', a: '<circle cx="100" cy="112" r="56" fill="#ead9ad"/><circle cx="82" cy="96" r="9" fill="#d5c18f"/><circle cx="120" cy="126" r="13" fill="#d5c18f"/><path d="M0 190l18-34 14 24 20-46 18 40 16-28 20 38 18-46 20 42 18-30 18 36 20-24v48H0z" fill="#060b16"/><path d="M160 182l-9-70h18z" fill="#f3e3a8" opacity=".5"/>' },
    { t: 'Blade Runner', y: 1982, bg: '#1c1512', ink: '#e28f43', a: '<path d="M0 190V92h22V60h26v50h18V44h30v70h16V74h26v40h18V54h24v136z" fill="#38241a"/><g fill="#e28f43"><path d="M28 70h4v4h-4zM36 82h4v4h-4zM74 56h4v4h-4zM84 70h4v4h-4zM120 84h4v4h-4zM166 66h4v4h-4zM174 88h4v4h-4z"/></g><path d="M20 40l-12 34M60 28L46 66M112 30l-14 40M150 24l-12 36M190 30l-14 40M96 100l-10 28M140 118l-10 28" stroke="#b9a48e" stroke-width="1.2" opacity=".6"/><path d="M30 150q70-26 140 0l-10 10H40z" fill="#120c0a"/><circle cx="52" cy="154" r="4" fill="#f6cf8c"/><circle cx="150" cy="154" r="4" fill="#c8402f"/>' },
    { t: 'Sapore di mare', y: 1983, bg: '#e9d6ad', ink: '#1f5470', a: '<circle cx="148" cy="64" r="26" fill="#dd7a34"/><path d="M0 122q25-12 50 0t50 0 50 0 50 0v68H0z" fill="#2f7f97"/><path d="M0 146q25-10 50 0t50 0 50 0 50 0v44H0z" fill="#1f5f78"/><path d="M34 128a46 46 0 0 1 88-24z" fill="#c8402f"/><path d="M53 118a46 46 0 0 1 24-36l14 28z" fill="#f4e9cf"/><path d="M78 82l24 86" stroke="#5a3b22" stroke-width="4"/>' },
    { t: 'Flashdance', y: 1983, bg: '#2a1512', ink: '#efd9bd', a: '<path d="M100 0L44 190h112z" fill="#c9835a" opacity=".45"/><ellipse cx="100" cy="182" rx="58" ry="9" fill="#e9b48a" opacity=".55"/><path d="M78 178v-66h44v66M78 142h44M82 112V66h36v46M82 84h36" stroke="#0f0706" stroke-width="7" fill="none" stroke-linecap="round"/><path d="M58 30l5 9M140 40l-4 9M72 58l3 8M128 24l-2 9" stroke="#f3dcc4" stroke-width="2"/>' },
    { t: 'Ghostbusters', y: 1984, bg: '#1b2621', ink: '#e7e2cf', a: '<path d="M62 190V74l38-34 38 34v116z" fill="#0b110e"/><path d="M84 190V60h32v130z" fill="#141f19"/><path d="M100 40V6" stroke="#0b110e" stroke-width="5"/><path d="M100 46C60 30 40 52 14 26M100 46c36-18 60 6 88-22" stroke="#d98232" stroke-width="5" fill="none"/><path d="M100 46C70 24 44 40 22 12M100 46c30-22 52-6 78-36" stroke="#f4d79c" stroke-width="1.600" fill="none"/><g fill="#d8b25c"><path d="M72 96h7v9h-7zM72 118h7v9h-7zM122 96h7v9h-7zM122 140h7v9h-7zM96 84h8v10h-8zM96 112h8v10h-8z"/></g>' },
    { t: 'Ritorno al futuro', y: 1985, bg: '#15202e', ink: '#f0c777', a: '<circle cx="100" cy="86" r="52" fill="#e9ddc0"/><circle cx="100" cy="86" r="52" fill="none" stroke="#8d5a33" stroke-width="7"/><path d="M100 42v9M100 121v9M56 86h9M135 86h9" stroke="#33261c" stroke-width="4"/><path d="M100 86L91 50M100 86l-10-24" stroke="#1d1511" stroke-width="5" stroke-linecap="round"/><path d="M150 0l-22 40h15l-24 42 44-50h-15l20-32z" fill="#f4e3a5"/><path d="M52 190l28-34M66 190l24-34M134 190l-14-34M148 190l-18-34" stroke="#d9702b" stroke-width="5" stroke-linecap="round"/>' }
  ];
  function roman(n) { var o = ''; [[1000, 'M'], [900, 'CM'], [500, 'D'], [400, 'CD'], [100, 'C'], [90, 'XC'], [50, 'L'], [40, 'XL'], [10, 'X'], [9, 'IX'], [5, 'V'], [4, 'IV'], [1, 'I']].forEach(function (p) { while (n >= p[0]) { o += p[1]; n -= p[0]; } }); return o; }
  function poster(f) {
    return '<svg viewBox="0 0 200 280" aria-hidden="true"><rect width="200" height="280" fill="' + f.bg + '"/><svg x="0" y="0" width="200" height="190" viewBox="0 0 200 190">' + f.a + '</svg><rect y="190" width="200" height="90" fill="' + f.bg + '"/>'
      + '<text x="100" y="224" text-anchor="middle" font-family="Georgia,serif" font-weight="700" font-size="' + (f.t.length > 16 ? 17 : 23) + '" fill="' + f.ink + '">' + esc(f.t) + '</text><path d="M60 236h80" stroke="' + f.ink + '" stroke-width="1"/>'
      + '<text x="100" y="262" text-anchor="middle" font-family="Georgia,serif" letter-spacing="2.500" font-size="14" fill="' + f.ink + '">' + roman(f.y) + '</text><path d="M66 0v280M133 0v280M0 94h200M0 187h200" stroke="#000" opacity=".1"/><path d="M67 0v280M134 0v280M0 95h200M0 188h200" stroke="#fff" opacity=".07"/></svg>';
  }

  /* ---------- partita nuova: tutto cambia ogni volta ---------- */
  var MEM = ['cubo', 'pola', 'stereo', 'sveglia', 'pattini', 'lucchetto', 'gettone', 'bigbabol', 'crystal', 'figurine', 'swatch', 'subbuteo'];
  var MD = { cubo: ['cubodirubik', 'cube', 'Cubo di Rubik'], pola: ['polaroid', 'pola', 'Polaroid'], stereo: ['mangianastriestereoportatile', 'box', 'Stereo portatile'], sveglia: ['', 'sveglia', 'Radiosveglia'], pattini: ['', 'skate', 'Pattini a rotelle'], lucchetto: ['', '', 'Lucchetto del telefono'],
    gettone: ['gettonetelefonico', '', 'Gettone telefonico'], bigbabol: ['bigbabolbrooklynevigorsol', '', 'Big Babol'], crystal: ['crystalball', '', 'Crystal Ball'], figurine: ['figurinealmuro', '', 'Figurine'], swatch: ['swatch', '', 'Swatch'], subbuteo: ['subbuteo', '', 'Subbuteo'] };
  var FALL = [['Take On Me', 'a-ha'], ['Vamos A La Playa', 'Righeira'], ['Sweet Dreams', 'Eurythmics'], ['Vacanze Romane', 'Matia Bazar'], ['Billie Jean', 'Michael Jackson'], ['Self Control', 'Raf']];
  /* partita nuova: S.done sono i livelli già superati, S.q quelli ancora da mandare in classifica */
  function fresh(nick, gid) { return dress(0, { nick: nick, gid: gid, done: [], q: [] }); }
  function dress(lv, old) { var n = LV[lv].fresh(); n.v = 2; n.lv = lv; n.nick = old.nick; n.gid = old.gid; n.done = old.done; n.q = old.q; n.has = n.has || {}; n.mem = {}; n.sec = 0; n.help = 0; return n; }
  function points(d) { return Math.max(100, 10000 - 4 * d.sec - 480 * d.h + 150 * d.m); }
  function total() { return S.done.reduce(function (a, d) { return a + points(d); }, 0); }
  function fresh1() {
    var d = { r: 2 + rnd(7), g: rnd(10), v: rnd(10), b: rnd(10) }, ph = '', last = -1, places = mix(['d0', 'd1', 'd2', 'gi']), junk = mix(['bigbabol', 'crystal', 'figurine', 'swatch', 'subbuteo']);
    for (var i = 0; i < 5; i++) { var n; do { n = 1 + rnd(8); } while (n === last); ph += n; last = n; } // niente zeri: il giro del disco sarebbe lunghissimo
    var seen = {}, songs = mix(tracks.filter(function (t) { return t.t.length <= 30 && !seen[t.t] && (seen[t.t] = 1); })).slice(0, 5).map(function (t) { return [t.t, t.a]; }); if (songs.length < 5) songs = mix(FALL).slice(0, 5);
    var p = 18, at = songs.map(function () { var x = p; p += 62 + rnd(50); return x; });
    return { d: d, ord: mix(['r', 'g', 'v', 'b']), film: rnd(FILM.length), ph: ph, pg: 201 + rnd(690), songs: songs, at: at, hit: 1 + rnd(4), key: places[0], bat: places[1], junk: { d0: junk.slice(0, 2), d1: junk.slice(2, 4), d2: junk.slice(4), gi: ['gettone'] },
      has: {}, got: {}, mem: {}, sec: 0, help: 0, cnt: 0, c64: 0, tv: 0, dark: 0, lock: [0, 0, 0, 0] };
  }
  function goal() { return LV[S.lv].goal(S); }
  function goal1() {
    var h = S.has;
    if (!h.note) return ['fg_g_note', 'note', T('fg_h_note')];
    if (!h.tapeok) return ['fg_g_tape', h.pen ? 'tape' : 'pens', h.pen ? T('fg_h_tape') : T('fg_h_pen')];
    if (S.got.r == null) return h.bat ? ['fg_g_walk', 'walk', h.batin ? T('fg_h_song', { canzone: S.songs[S.hit][0], numero: pad(S.at[S.hit]) }) : T('fg_h_batin')] : ['fg_g_walk', S.bat, T('fg_h_bat', { posto: T('fg_w_' + S.bat).toLowerCase() })];
    if (S.c64 < 3) return ['fg_g_c64', 'c64', T('fg_h_c64')];
    if (S.got.g == null) return ['fg_g_year', h.poster ? (h.roman ? 'c64' : 'cork') : 'post', h.poster ? (h.roman ? T('fg_h_year', { anno: FILM[S.film].y }) : T('fg_h_roman')) : T('fg_h_post')];
    if (S.got.v == null) return h.open ? ['fg_g_phone', 'tel', T('fg_h_ph', { numero: S.ph.split('').join(' ') })] : h.key ? ['fg_g_phone', 'tel', T('fg_h_open')] : ['fg_g_phone', S.key, T('fg_h_key', { posto: T('fg_w_' + S.key).toLowerCase() })];
    if (S.got.b == null) return ['fg_g_tv', 'tv', T('fg_h_tv', { pagina: S.pg })];
    if (!h.star) return ['fg_g_star', 'lamp', T('fg_h_lamp')];
    return ['fg_g_door', 'lock', T('fg_h_code', { codice: S.ord.map(function (k) { return S.d[k]; }).join(' ') })];
  }
  function pad(n) { return ('00' + Math.max(0, Math.round(n))).slice(-3); }

  /* ---------- la stanza ---------- */
  // [nome, x, y, larghezza, altezza, etichetta] nelle misure della foto 1500×820
  var HOT = [], HOT1 = [['note', 98, 142, 100, 132, 'Biglietto sulla porta'], ['lock', 196, 296, 104, 128, 'Lucchetto della porta'], ['gi', 310, 235, 152, 196, 'Giubbotto di jeans'], ['post', 505, 88, 172, 242, 'Poster del film'], ['tel', 466, 385, 170, 140, 'Telefono a disco'], ['pens', 644, 438, 76, 86, 'Portapenne'], ['walk', 722, 388, 106, 134, 'Walkman'],
    ['pola', 968, 172, 104, 92, 'Polaroid'], ['cubo', 1080, 186, 82, 78, 'Cubo di Rubik'], ['c64', 848, 336, 202, 190, 'Commodore 64'], ['sveglia', 1054, 430, 100, 52, 'Radiosveglia'], ['lamp', 1156, 288, 104, 236, 'Lampada'], ['tv', 1266, 380, 220, 144, 'Televisore'], ['cork', 1230, 86, 234, 216, 'Bacheca di sughero'],
    ['d0', 868, 547, 202, 50, 'Primo cassetto'], ['d1', 868, 598, 202, 50, 'Secondo cassetto'], ['d2', 868, 649, 202, 56, 'Terzo cassetto'], ['stereo', 570, 556, 230, 164, 'Stereo portatile'], ['tape', 786, 714, 146, 84, 'Cassetta sul pavimento'], ['pattini', 1120, 624, 200, 134, 'Pattini a rotelle']];
  function pc(x, y, w, h) { return 'left:' + (x / 15) + '%;top:' + (y / 8.2) + '%;width:' + (w / 15) + '%;height:' + (h / 8.2) + '%'; }
  function star(c) { return '<svg viewBox="0 0 40 40" aria-hidden="true"><path d="M20 3l5 11.500 12.500 1.200-9.500 8.300 2.900 12.300L20 29.700 9.100 36.300 12 24 2.500 15.700 15 14.500z" fill="' + c + '" stroke-linejoin="round"/></svg>'; }
  function room() {
    var L = LV[S.lv]; HOT = L.hot(S);
    box.innerHTML = '<div class="game lv' + (S.lv + 1) + '"><div class="hud"><span class="clock"><small>' + TE('fg_lev') + ' ' + (S.lv + 1) + '/5</small><b id="clk"></b></span><span class="slots" id="slots"></span><button type="button" data-do="mus" class="ic" id="mus" aria-label="Musica"></button><button type="button" data-do="help" class="help">' + TE('fg_help') + '</button></div>'
      + '<div class="stage" id="stage"><div class="pan" id="pan"><div class="room" id="room"><img class="bg" src="' + img(L.bg) + '" alt="' + TE('fg_l' + (S.lv + 1) + '_n') + '" draggable="false">' + L.deco(S)
      + HOT.map(function (o) { return '<button type="button" class="hot" data-o="' + o[0] + '" aria-label="' + o[5] + '" style="' + pc(o[1], o[2], o[3], o[4]) + '"></button>'; }).join('')
      + '</div></div><button type="button" class="arr l" data-do="left" aria-label="Guarda a sinistra">‹</button><button type="button" class="arr r" data-do="right" aria-label="Guarda a destra">›</button><div class="toast" id="toast" role="status" aria-live="polite"></div></div>'
      + '<div class="foot"><p class="goal" id="goal"></p><div class="bag"><span id="bag"></span><button type="button" class="memo mem" data-do="mem" id="mm"></button><button type="button" class="memo quit" data-do="quit">' + TE('fg_quit') + '</button></div></div><div class="close" id="close" hidden></div></div>';
    var pan = q('#pan'); pan.addEventListener('scroll', arrows, { passive: true });
    var bg = q('.bg'), go = function () { pan.scrollLeft = 0; arrows(); }; if (bg.complete) go(); else bg.onload = go;
    paint();
  }
  function deco1() {
    return '<div class="beyond" style="' + pc(62, 96, 226, 594) + '"></div><div class="leaf" id="leaf" style="' + pc(62, 96, 226, 594) + '"><i style="background-image:url(\'' + img('stanza') + '\')"></i>'
      + '<span class="paper mini" style="left:17%;top:8%;width:42%"><b></b><b></b><b></b><b></b></span><img class="padlock" src="' + img('lock') + '" alt=""></div>'
      + '<div class="post" style="' + pc(516, 96, 152, 213) + '">' + poster(FILM[S.film]) + '</div>'
      + '<div class="paper sheet" style="' + pc(1262, 112, 104, 146) + '"><b></b><b></b><b></b><b></b><b></b><b></b></div><div class="snap" style="' + pc(1380, 122, 62, 74) + '"></div><div class="snap s2" style="' + pc(1376, 206, 62, 74) + '"></div>'
      + '<img class="floor" src="' + img('pavimento') + '" alt="" style="' + pc(770, 700, 180, 100) + '"><img class="phl" id="phl" src="' + img('lock') + '" alt="" style="' + pc(560, 474, 17, 20) + '">'
      + '<div class="scr" id="rmon" style="' + pc(887, 356, 143, 107) + '"></div><div class="scr tvs" id="rtv" style="' + pc(1286, 400, 143, 109) + '"></div>'
      + '<div class="night" id="night"></div><div class="stars" id="stars" style="' + pc(752, 44, 420, 74) + '">' + S.ord.map(function (k) { return '<span data-c="' + k + '">' + star(COL[k]) + '<em>' + NAMES[k] + '</em></span>'; }).join('') + '</div>';
  }
  function arrows() { var p = q('#pan'); if (!p) return; q('.arr.l').hidden = p.scrollLeft < 8; q('.arr.r').hidden = p.scrollLeft > p.scrollWidth - p.clientWidth - 8; }
  function clock() { var e = q('#clk'); if (e) e.textContent = mmss(S.sec + 120 * S.help); }
  var ICO = {
    pen: '<svg viewBox="0 0 40 40"><path d="M8 32l3-9L28 6l6 6-17 17z" fill="#d9e3ea" stroke="#7d8c97"/><path d="M8 32l3-9 6 6z" fill="#2c5fa8"/><path d="M28 6l2-2 6 6-2 2z" fill="#2c5fa8"/></svg>',
    key: '<svg viewBox="0 0 40 40"><circle cx="13" cy="13" r="8" fill="none" stroke="#d3a24a" stroke-width="4.500"/><path d="M19 19l14 14M27 27l4-4M31 31l3.500-3.500" stroke="#d3a24a" stroke-width="4" stroke-linecap="round"/></svg>',
    bat: '<svg viewBox="0 0 40 40"><g><rect x="7" y="9" width="11" height="26" rx="2" fill="#23201f"/><rect x="7" y="9" width="11" height="8" rx="2" fill="#c07a45"/><rect x="10.500" y="6" width="4" height="3" fill="#cfd2d4"/><rect x="22" y="9" width="11" height="26" rx="2" fill="#23201f"/><rect x="22" y="27" width="11" height="8" rx="2" fill="#c07a45"/><rect x="25.500" y="6" width="4" height="3" fill="#cfd2d4"/></g></svg>'
  };
  function paint() {
    if (!q('#slots')) return; var L = LV[S.lv];
    q('#slots').innerHTML = L.slots(S); q('#slots').className = 'slots ' + (S.lv ? 'pips' : S.has.star ? 'sorted' : '');
    q('#goal').innerHTML = '<span>' + TE(goal()[0]) + '</span>';
    q('#bag').innerHTML = L.bag(S).join(''); q('#mm').textContent = T('fg_mem') + ' ' + Object.keys(S.mem).length + '/' + L.mem.length; q('.quit').hidden = false;
    L.paint(S);
    q('#mus').innerHTML = A.isOn() ? '<svg viewBox="0 0 24 24"><path d="M9 18V5l11-2v13" fill="none" stroke="currentColor" stroke-width="2"/><circle cx="6.500" cy="18" r="2.800" fill="currentColor"/><circle cx="17.500" cy="16" r="2.800" fill="currentColor"/></svg>' : '<svg viewBox="0 0 24 24"><path d="M9 18V5l11-2v13M3 3l18 18" fill="none" stroke="currentColor" stroke-width="2"/></svg>';
    q('#mus').setAttribute('aria-pressed', A.isOn()); clock(); save();
  }
  /* pallini dei passi, per i livelli dal 2 in poi */
  function pips(list) { return list.map(function (ok, i) { return '<span class="' + (ok ? 'on' : '') + '" aria-label="Passo ' + (i + 1) + (ok ? ' fatto' : '') + '">' + (ok ? '✓' : i + 1) + '</span>'; }).join(''); }
  function slots1() {
    return (S.has.star ? S.ord : ['r', 'g', 'v', 'b']).map(function (k) { return '<span style="--c:' + COL[k] + '" class="' + (S.got[k] != null ? 'on' : '') + '" aria-label="Cifra ' + NAMES[k] + ': ' + (S.got[k] != null ? S.got[k] : 'manca') + '">' + (S.got[k] != null ? S.got[k] : '') + '</span>'; }).join('');
  }
  function bag1() {
    var bag = []; ['pen', 'key', 'bat'].forEach(function (k) { if (S.has[k] && !(k === 'pen' && S.has.tapeok) && !(k === 'key' && S.has.open) && !(k === 'bat' && S.has.batin)) bag.push('<span class="it">' + ICO[k] + '</span>'); });
    if (S.has.tapeok && S.got.r == null) bag.push('<span class="it"><img src="' + img('tape') + '" alt="Cassetta"></span>');
    if (S.got.g != null && S.got.v == null) bag.push('<span class="memo">Luca: ' + S.ph.split('').join(' ') + '</span>');
    if (S.got.v != null && S.got.b == null) bag.push('<span class="memo">Televideo ' + S.pg + '</span>');
    return bag;
  }
  function paint1() {
    q('#phl').style.display = S.has.open ? 'none' : '';
    q('[data-o="tape"]').hidden = !!S.has.tapeok; q('#room').classList.toggle('notape', !!S.has.tapeok);
    q('#rmon').className = 'scr ' + (S.c64 ? 'on' : ''); q('#rtv').className = 'scr tvs ' + (S.tv ? 'on' : '');
    q('#room').classList.toggle('dark', !!S.dark);
  }
  function toast(m) { var t = q('#toast'); if (!t) return; t.textContent = m; t.classList.add('on'); clearTimeout(t._t); t._t = setTimeout(function () { t.classList.remove('on'); }, 3600); }
  function lookAt(o) { var h = HOT.filter(function (x) { return x[0] === o; })[0], p = q('#pan'); if (!h) return; p.scrollTo({ left: (h[1] + h[3] / 2) / 1500 * p.scrollWidth - p.clientWidth / 2, behavior: reduce ? 'auto' : 'smooth' }); var b = q('[data-o="' + o + '"]'); if (b) { b.classList.remove('ping'); void b.offsetWidth; b.classList.add('ping'); setTimeout(function () { b.classList.remove('ping'); }, 4200); } }
  function got(c) { if (S.got[c] != null) return; S.got[c] = S.d[c]; A.good(); paint(); }
  function remember(k) { if (S.mem[k]) return; S.mem[k] = 1; paint(); }

  /* ---------- finestre degli oggetti ---------- */
  function show(name, title, html, cls) {
    drop(); openName = name; var c = q('#close');
    c.innerHTML = '<div class="ch"><h2>' + title + '</h2><button type="button" data-do="x" class="xb" aria-label="Chiudi">✕</button></div><div class="cb ' + (cls || '') + '">' + html + '</div>'; c.hidden = false; c.scrollTop = 0;
    var y = host.getBoundingClientRect().top; if (y < 40 || y > 130) view();
    q('.stage').inert = true; c.querySelector('.xb').focus({ preventScroll: true });
  }
  function drop() { cleanup.forEach(function (f) { f(); }); cleanup = []; cancelAnimationFrame(raf); raf = 0; }
  function shut() { drop(); A.duck(false); var c = q('#close'); if (!c || c.hidden) return; c.hidden = true; c.innerHTML = ''; q('.stage').inert = false; var b = q('[data-o="' + openName + '"]'); openName = ''; if (b && !b.hidden) b.focus({ preventScroll: true }); paint(); }
  function memHTML(k, big) {
    var m = MD[k] || ['', '', k], z = m[0] && C.dz[m[0]], txt = z ? z.d : T('fg_o_' + k), ph = m[1] ? '<img class="obj" src="' + img(m[1]) + '" alt="">' : z && z.f ? '<figure><img class="pic" src="' + esc(z.f) + '" alt="" loading="lazy" referrerpolicy="no-referrer"><figcaption>' + esc(z.c) + '</figcaption></figure>' : '';
    return '<div class="memo-card">' + ph + '<div>' + (z ? '<small class="kick">' + TE('fg_dz') + '</small>' : '') + '' + (big ? '' : '<h3>' + esc(z ? z.w : m[2]) + '</h3>') + '<p>' + esc(txt) + '</p></div></div>';
  }
  function memory(k) { A.tap(); remember(k); show(k, esc(MD[k][2]), memHTML(k, true)); }

  var OPEN1 = {
    note: function () { A.paper(); S.has.note = 1; paint(); show('note', TE('fg_w_note'), '<div class="paper note"><p>' + esc(T('fg_note', { canzone: S.songs[S.hit][0] })) + '</p></div>'); },
    post: function () { A.paper(); S.has.poster = 1; paint(); show('post', esc(FILM[S.film].t), '<div class="bigpost">' + poster(FILM[S.film]) + '</div><p class="tip">' + TE('fg_poster') + '</p>'); },
    cork: function () { A.paper(); S.has.roman = 1; paint(); show('cork', TE('fg_w_cork'), '<div class="paper note squared"><p><u>' + TE('fg_roman') + '</u></p><table><tr><td>I</td><td>1</td><td>L</td><td>50</td></tr><tr><td>V</td><td>5</td><td>C</td><td>100</td></tr><tr><td>X</td><td>10</td><td>M</td><td>1000</td></tr></table><p>' + TE('fg_roman_i') + '</p></div>'); },
    pens: function () { if (S.has.pen || S.has.tapeok) return toast(T('fg_pen_no')); A.tap(); S.has.pen = 1; paint(); toast(T('fg_pen')); },
    lamp: function () {
      A.click(); S.dark = S.dark ? 0 : 1; var first = S.dark && !S.has.star; if (S.dark) S.has.star = 1; paint();
      if (S.dark) { lookStars(); toast(T('fg_star').replace(/\.$/, ':') + ' ' + S.ord.map(function (k) { return NAMES[k]; }).join(', ') + '.'); if (first) A.good(); }
    },
    cubo: function () { memory('cubo'); }, pola: function () { memory('pola'); }, stereo: function () { memory('stereo'); }, sveglia: function () { memory('sveglia'); }, pattini: function () { memory('pattini'); },
    gi: function () { bin('gi', TE('fg_w_gi')); }, d0: function () { bin('d0', TE('fg_w_d0')); }, d1: function () { bin('d1', TE('fg_w_d1')); }, d2: function () { bin('d2', TE('fg_w_d2')); },
    tape: tape, walk: walkman, c64: c64, tel: phone, tv: tv, lock: lock
  };
  function lookStars() { var p = q('#pan'); p.scrollTo({ left: 962 / 1500 * p.scrollWidth - p.clientWidth / 2, behavior: reduce ? 'auto' : 'smooth' }); }

  /* cassetti e tasche */
  function bin(id, title) {
    A.wood(); var it = '';
    ['key', 'bat'].forEach(function (k) { if (S[k] === id && !S.has[k]) it += '<button type="button" class="thing use" data-take="' + k + '">' + ICO[k] + '<b>' + TE(k === 'key' ? 'fg_key' : 'fg_bat') + '</b><small>' + TE('fg_take') + '</small></button>'; });
    S.junk[id].forEach(function (k) { var z = C.dz[MD[k][0]]; it += '<button type="button" class="thing' + (S.mem[k] ? ' seen' : '') + '" data-mem="' + k + '">' + (z && z.f ? '<img src="' + esc(z.f) + '" alt="" referrerpolicy="no-referrer">' : '<i>' + esc(MD[k][2].charAt(0)) + '</i>') + '<b>' + esc(MD[k][2]) + '</b><small>' + TE(S.mem[k] ? 'fg_found' : 'fg_onemem') + '</small></button>'; });
    show(id, title, '<div class="drawer' + (id === 'gi' ? ' denim' : '') + '">' + it + '</div>');
  }

  /* cassetta: si riavvolge girando la biro */
  function tape() {
    var tot = 360 * 5, a = 0, has = S.has.pen, drag = false, last = 0;
    show('tape', TE('fg_w_tape'), '<div class="tapebox" id="tb"><svg class="mess" viewBox="0 0 700 330" aria-hidden="true"><g id="mess" fill="none" stroke-linecap="round"><path d="M250 0C180 70 60 40 90 130s190 10 170 90-190 20-140 80 210 20 260-20S330 120 440 90s190 60 130 130-170-10-120-70 130-20 170 40" stroke="#5d3524" stroke-width="10"/><path d="M250 0C180 70 60 40 90 130s190 10 170 90-190 20-140 80 210 20 260-20S330 120 440 90s190 60 130 130-170-10-120-70 130-20 170 40" stroke="#a87456" stroke-width="2"/></g></svg><img src="' + img('tape') + '" alt="Una musicassetta C60" draggable="false"><i class="hub h1"></i><i class="hub h2"></i>' + (has ? '<span class="crank" id="crank"><i></i></span>' : '') + '</div><div class="bar"><i id="tbar"></i></div><p class="tip" id="ttip">' + TE(has ? 'fg_tape_pen' : 'fg_tape_bad') + '</p>' + (has ? '<button type="button" class="line" id="turn">' + TE('fg_turn') + '</button>' : ''));
    if (!has) return; var tb = q('#tb'), mess = all('#mess path'), L = mess[0].getTotalLength();
    mess.forEach(function (p) { p.style.strokeDasharray = L; });
    function upd() {
      var k = Math.min(1, Math.abs(a) / tot); mess.forEach(function (p) { p.style.strokeDashoffset = L * k; }); q('#tbar').style.width = k * 100 + '%';
      q('#crank').style.transform = 'rotate(' + a + 'deg)'; all('.hub').forEach(function (h) { h.style.transform = 'rotate(' + a + 'deg)'; });
      if (k >= 1 && !S.has.tapeok) { drag = false; S.has.tapeok = 1; A.good(); q('#crank').style.display = 'none'; q('#turn').remove(); q('#ttip').textContent = T('fg_tape_ok'); paint(); later(function () { shut(); lookAt('walk'); }, 1500); }
    }
    function ang(e) { var r = q('.h1').getBoundingClientRect(); return Math.atan2(e.clientY - r.top - r.height / 2, e.clientX - r.left - r.width / 2) * 180 / Math.PI; }
    var tick = 0; function add(d) { a += d; tick += Math.abs(d); if (tick > 40) { tick = 0; A.noise(.03, .07, 2300); } upd(); }
    tb.addEventListener('pointerdown', function (e) { if (S.has.tapeok) return; drag = true; last = ang(e); tb.setPointerCapture(e.pointerId); e.preventDefault(); });
    tb.addEventListener('pointermove', function (e) { if (!drag || S.has.tapeok) return; var n = ang(e), d = n - last; if (d > 180) d -= 360; if (d < -180) d += 360; last = n; add(d); });
    ['pointerup', 'pointercancel'].forEach(function (x) { tb.addEventListener(x, function () { drag = false; }); });
    q('#turn').addEventListener('click', function () { add(180); }); upd();
  }

  /* walkman: contatore, avanti, indietro, play */
  function walkman() {
    if (!S.has.batin || !S.has.tapein) {
      if (S.has.bat && !S.has.batin) { S.has.batin = 1; A.click(); toast(T('fg_wk_bat')); }
      if (S.has.batin && S.has.tapeok) { S.has.tapein = 1; A.latch(); }
      paint();
    }
    var ready = S.has.batin && S.has.tapein, mode = '', last = 0, ang = 0, talked = false, done = S.got.r != null;
    show('walk', TE('fg_w_walk'), '<div class="wk"><div class="wkimg"><img src="' + img('walkman') + '" alt="Un walkman blu con le cuffie" draggable="false"><i class="reel r1"></i><i class="reel r2"></i><i class="led" id="led"></i></div>'
      + '<div class="card"><small>' + TE('fg_side') + ' <b class="count" id="cnt">' + pad(S.cnt) + '</b></small><ol>' + S.songs.map(function (s, i) { return '<li><b>' + pad(S.at[i]) + '</b><span>' + esc(s[0]) + '</span></li>'; }).join('') + '</ol></div></div>'
      + (ready ? '<div class="keys"><button type="button" data-w="rw" aria-label="Indietro">◀◀</button><button type="button" data-w="play" class="or" aria-label="Play">▶</button><button type="button" data-w="ff" aria-label="Avanti">▶▶</button><button type="button" data-w="stop" aria-label="Stop">■</button></div>' : '')
      + '<p class="tip" id="wt">' + (ready ? TE('fg_wk_use') : !S.has.batin ? TE('fg_wk_empty') : TE('fg_wk_notape')) + '</p><div id="wq"></div>');
    if (!ready) return; var want = S.at[S.hit], msgT = [];
    function set(m) { if (mode !== m) A.click(); mode = m; all('.keys button').forEach(function (b) { b.classList.toggle('on', b.getAttribute('data-w') === m && m !== 'stop'); }); if (m !== 'talk') { msgT.forEach(clearTimeout); msgT = []; q('#led').classList.remove('on'); A.duck(m === 'play'); } }
    function talk() {
      set('talk'); A.duck(true); talked = true; S.cnt = want + 1; q('#cnt').textContent = pad(S.cnt); q('#wt').innerHTML = '<b>«' + TE('fg_wk_msg') + '»</b>'; q('#wq').innerHTML = '';
      for (var i = 0; i < 14; i++) A.tone(180 + rnd(140), .1, 'triangle', .03, 0); // brusio della voce registrata
      for (var n = 0; n < S.d.r; n++) (function (n) { msgT.push(setTimeout(function () { A.beep(); q('#led').classList.add('on'); msgT.push(setTimeout(function () { var l = q('#led'); if (l) l.classList.remove('on'); }, 200)); }, 2200 + n * 620)); })(n);
      msgT.push(setTimeout(function () { if (!q('#wq')) return; mode = ''; A.duck(false); ask(); }, 2600 + S.d.r * 620));
    }
    function ask() {
      if (S.got.r != null) return; q('#wt').textContent = T('fg_wk_q'); q('#wq').innerHTML = '<div class="pick">' + [1, 2, 3, 4, 5, 6, 7, 8, 9].map(function (n) { return '<button type="button" data-n="' + n + '">' + n + '</button>'; }).join('') + '</div><button type="button" class="line" id="re">' + TE('fg_re') + '</button>';
      q('#re').onclick = talk; all('.pick button').forEach(function (b) { b.onclick = function () { if (+b.getAttribute('data-n') === S.d.r) { got('r'); q('#wq').innerHTML = win('r'); q('#wt').textContent = ''; later(function () { shut(); lookAt('c64'); }, 2200); } else { A.bad(); q('#wt').textContent = T('fg_wk_no'); } }; });
    }
    all('.keys button').forEach(function (b) { b.onclick = function () { var m = b.getAttribute('data-w'); if (mode === 'talk' && m !== 'stop') return; set(m); if (m !== 'talk' && !done && S.got.r == null) q('#wt').textContent = T('fg_wk_use'); }; });
    cleanup.push(function () { msgT.forEach(clearTimeout); });
    var r = all('.reel');
    (function loop(t) {
      raf = requestAnimationFrame(loop); var dt = last ? Math.min(.1, (t - last) / 1000) : 0; last = t; if (!mode || mode === 'stop') return;
      var v = mode === 'ff' ? 42 : mode === 'rw' ? -42 : mode === 'play' ? 3 : 0; S.cnt = Math.max(0, Math.min(600, S.cnt + v * dt)); if (mode === 'rw' && S.cnt <= 0) set('stop');
      ang += (mode === 'talk' ? 60 : v * (mode === 'play' ? 20 : 16)) * dt; r.forEach(function (x) { x.style.transform = 'rotate(' + ang + 'deg)'; }); q('#cnt').textContent = pad(S.cnt);
      if ((mode === 'ff' || mode === 'rw') && Math.random() < .3) A.noise(.02, .025, 3200);
      if (mode === 'play') {
        if (S.cnt >= want - 1 && S.cnt <= want + 10 && !(talked && S.got.r != null)) return talk();
        var cur = -1; S.at.forEach(function (p, i) { if (S.cnt >= p - 1) cur = i; }); q('#wt').textContent = cur < 0 ? T('fg_wk_fr') : T('fg_wk_song', { canzone: S.songs[cur][0] }) + ' ' + (cur === S.hit ? T('fg_wk_late') : T('fg_wk_other', { numero: pad(want) }));
      }
    })(0);
  }
  function win(k) { return '<div class="digit" style="--c:' + COL[k] + '"><small>' + TE('fg_c_' + k) + '</small><b>' + S.d[k] + '</b></div>'; }

  /* Commodore 64 */
  function c64() {
    if (!S.c64) { S.c64 = 1; A.click(); A.tone(9800, .5, 'sine', .008); paint(); }
    var yr = '';
    show('c64', TE('fg_w_c64'), '<div class="mon"><img src="' + img('mon') + '" alt="" draggable="false"><div class="crt" id="crt"><pre id="ct"></pre></div></div><div class="drv"><img src="' + img('drive') + '" alt="Drive per floppy disk 1541"><i id="dl"></i></div><div class="kb" id="kb"></div><p class="tip" id="ci">' + TE('fg_c64_i') + '</p>');
    var HEAD = '    **** COMMODORE 64 BASIC V2 ****\n\n 64K RAM SYSTEM  38911 BASIC BYTES FREE\n\n';
    function draw() {
      var s = S.c64, t;
      if (S.got.g != null) t = '\n' + T('fg_c64_ok', { anno: FILM[S.film].y, gialla: S.d.g, numero: S.ph.split('').join(' ') });
      else if (s === 1) t = HEAD + 'READY.\n█';
      else if (s === 2) t = HEAD + 'READY.\nLOAD"*",8,1\n\nSEARCHING FOR *\nLOADING\nREADY.\n█';
      else t = '\nFILM QUIZ  (C) 1985 LUCA\n\n' + T('fg_c64_q') + '\n\n> ' + yr + '█';
      q('#ct').textContent = t; q('.drv').hidden = s === 3; q('#crt').classList.toggle('quiz', s === 3);
      q('#kb').innerHTML = S.got.g != null ? '' : s === 1 ? '<button type="button" class="wide" data-k="LOAD">LOAD</button>' : s === 2 ? '<button type="button" class="wide" data-k="RUN">RUN</button>' : [1, 2, 3, 4, 5, 6, 7, 8, 9, 0].map(function (n) { return '<button type="button" data-k="' + n + '">' + n + '</button>'; }).join('') + '<button type="button" data-k="DEL" class="two">DEL</button><button type="button" data-k="RET" class="two">RETURN</button>';
    }
    draw();
    function press(k) {
      if (busy) return; A.key();
      if (k === 'LOAD') { busy = true; q('#kb').innerHTML = ''; q('#ct').textContent = HEAD + 'READY.\nLOAD"*",8,1\n\nSEARCHING FOR *\nLOADING'; q('#dl').classList.add('on'); q('#crt').classList.add('load'); for (var i = 0; i < 9; i++) later(function () { A.noise(.07, .07, 500 + rnd(500)); }, i * 300); later(function () { busy = false; S.c64 = 2; paint(); q('#dl').classList.remove('on'); q('#crt').classList.remove('load'); draw(); }, 2900); }
      else if (k === 'RUN') { S.c64 = 3; paint(); draw(); }
      else if (k === 'DEL') { yr = yr.slice(0, -1); draw(); }
      else if (k === 'RET') { if (yr.length < 4) return; if (+yr === FILM[S.film].y) { got('g'); draw(); q('#kb').innerHTML = win('g'); q('#ci').remove(); } else { A.bad(); yr = ''; draw(); q('#ct').textContent += '\n\n' + T('fg_c64_no'); } }
      else if (yr.length < 4) { yr += k; draw(); }
    }
    var busy = false; q('#kb').onclick = function (e) { var b = e.target.closest('[data-k]'); if (b) press(b.getAttribute('data-k')); };
    var kd = function (e) { if (S.c64 !== 3 || S.got.g != null) return; if (/^[0-9]$/.test(e.key)) press(e.key); else if (e.key === 'Backspace') press('DEL'); else if (e.key === 'Enter' && !(e.composedPath()[0].tagName === 'BUTTON')) press('RET'); }; document.addEventListener('keydown', kd); cleanup.push(function () { document.removeEventListener('keydown', kd); });
  }

  /* telefono: il disco gira col dito sopra la foto vera (centro, raggio e fori misurati sulla foto 920×736) */
  var PH = { x: 483, y: 419, r: 168, ring: 128, stop: 121 };
  function hole(k) { return 26 - 25.700 * ((k === 0 ? 10 : k) - 1); }
  function phone() {
    var used = false; if (!S.has.open && S.has.key) { S.has.open = 1; used = true; A.latch(); remember('lucchetto'); }
    var can = S.has.open, dial = '', busy = false, cur = null, rot = 0, base = 0, need = 0, moved = false;
    function pt(a, r) { a = a * Math.PI / 180; return [PH.x + Math.sin(a) * r, PH.y - Math.cos(a) * r]; }
    var ho = ''; for (var k = 0; k < 10; k++) { var p = pt(hole(k), PH.ring); ho += 'M' + (p[0] - 24) + ' ' + p[1] + 'a24 24 0 1 0 48 0a24 24 0 1 0-48 0z'; }
    show('tel', TE('fg_w_tel'), '<div class="tel" id="tel"><div class="telin"><img src="' + img('phone') + '" alt="Telefono grigio a disco" draggable="false"><svg viewBox="0 0 920 736" id="dsv"><defs><radialGradient id="dg"><stop offset=".45" stop-color="#c4c1aa"/><stop offset=".93" stop-color="#d6d3bf"/><stop offset="1" stop-color="#96937c"/></radialGradient></defs><g id="wheel" style="transform-origin:' + PH.x + 'px ' + PH.y + 'px"><path fill-rule="evenodd" d="M' + (PH.x - PH.r) + ' ' + PH.y + 'a' + PH.r + ' ' + PH.r + ' 0 1 0 ' + PH.r * 2 + ' 0a' + PH.r + ' ' + PH.r + ' 0 1 0-' + PH.r * 2 + ' 0z' + ho + '" fill="url(#dg)" stroke="rgba(70,66,52,.65)" stroke-width="2"/><circle cx="' + PH.x + '" cy="' + PH.y + '" r="78" fill="#c9c6b0" stroke="rgba(70,66,52,.4)" stroke-width="2"/><rect x="422" y="402" width="122" height="32" rx="5" fill="#bdb9a2" stroke="#6f6b57" stroke-width="2"/></g></svg>' + (can ? '' : '<img class="tl" src="' + img('lock') + '" alt="Lucchetto sul disco">') + '</div></div><p class="num" id="num" aria-live="polite">&nbsp;</p><p class="tip" id="pt">' + (can ? (S.got.v != null ? TE('fg_ph_ok', { verde: S.d.v, pagina: S.pg }) : S.got.g == null ? TE('fg_ph_none') : (used ? TE('fg_nopad') + ' ' : '') + TE('fg_ph_use') + ' <b>Luca: ' + S.ph.split('').join(' ') + '</b>') : TE('fg_ph_lock')) + '</p><div id="po"></div>');
    paint(); if (!can) return; var w = q('#wheel'), sv = q('#dsv'), len = 5; A.tone(425, 1.2, 'sine', .025);
    function loc(e) { var r = sv.getBoundingClientRect(), x = (e.clientX - r.left) / r.width * 920 - PH.x, y = (e.clientY - r.top) / r.height * 736 - PH.y; return { a: Math.atan2(x, -y) * 180 / Math.PI, d: Math.hypot(x, y) }; }
    function at(v) { rot = v; w.style.transform = 'rotate(' + v + 'deg)'; w.classList.toggle('on', v > .5); }
    function back(k) {
      busy = true; var from = rot, t0 = 0, dur = from * 5.2, cl = 0; A.noise(from / 200, .05, 900);
      (function f(t) { if (!t0) t0 = t || performance.now(); var p = Math.min(1, ((t || t0) - t0) / dur); at(from * (1 - p)); if (Math.floor(p * 10) > cl) { cl++; A.noise(.015, .1, 2100); } if (p < 1) raf = requestAnimationFrame(f); else { at(0); busy = false; if (k != null) digit(k); } })(0);
    }
    function auto(k) { busy = true; var n = PH.stop - hole(k), t0 = 0, dur = n * 2.3; (function f(t) { if (!t0) t0 = t || performance.now(); var p = Math.min(1, ((t || t0) - t0) / dur); at(n * p); if (p < 1) raf = requestAnimationFrame(f); else { A.click(); back(k); } })(0); }
    function digit(k) {
      dial += k; q('#num').textContent = dial.split('').join(' '); if (dial.length < len) return; busy = true;
      [0, 1].forEach(function (i) { later(function () { A.tone(425, .9, 'sine', .04); }, 500 + i * 1500); });
      later(function () {
        busy = false; var ok = dial === S.ph && S.got.g != null; dial = ''; A.latch();
        if (ok) { got('v'); q('#pt').innerHTML = TE('fg_ph_ok', { verde: S.d.v, pagina: S.pg }); q('#po').innerHTML = win('v'); paint(); } else { q('#pt').textContent = T('fg_ph_bad'); later(function () { var n = q('#num'); if (n) n.innerHTML = '&nbsp;'; }, 1600); }
      }, 3000);
    }
    sv.addEventListener('pointerdown', function (e) {
      if (busy || cur != null) return; var l = loc(e), best = null, bd = 15; if (l.d < 82 || l.d > 178) return;
      for (var k = 0; k < 10; k++) { var df = Math.abs(((hole(k) - l.a) % 360 + 540) % 360 - 180); if (df < bd) { bd = df; best = k; } }
      if (best == null) return; e.preventDefault(); cur = best; base = l.a; need = PH.stop - hole(best); moved = false; sv.setPointerCapture(e.pointerId);
    });
    sv.addEventListener('pointermove', function (e) { if (cur == null) return; var l = loc(e), d = ((l.a - base) % 360 + 360) % 360; if (d > 350) d = 0; if (Math.abs(d - rot) > 120) return; if (d > 6) moved = true; var v = Math.min(need, d); if (v >= need && rot < need) A.click(); at(v); });
    function up() { if (cur == null) return; var k = cur; cur = null; if (!moved) { auto(k); return; } if (rot >= need - 14) back(k); else { back(null); } }
    sv.addEventListener('pointerup', up); sv.addEventListener('pointercancel', function () { if (cur != null) { cur = null; back(null); } });
    var kd = function (e) { if (!busy && cur == null && /^[0-9]$/.test(e.key)) auto(+e.key); }; document.addEventListener('keydown', kd); cleanup.push(function () { document.removeEventListener('keydown', kd); });
  }

  /* televisore e Televideo */
  function tv() {
    if (!S.tv) { S.tv = 1; A.click(); A.noise(.5, .05, 4000, 0, 'highpass'); paint(); }
    var n = '', busy = false;
    show('tv', TE('fg_w_tv'), '<div class="tele"><img src="' + img('tv') + '" alt="" draggable="false"><div class="tvx" id="tvx"></div></div><div class="rem" id="rem">' + [1, 2, 3, 4, 5, 6, 7, 8, 9, 0].map(function (k) { return '<button type="button" data-k="' + k + '">' + k + '</button>'; }).join('') + '</div><p class="tip" id="tt">' + TE('fg_tv_i') + '</p><div id="to"></div>');
    function page(num, body) { q('#tvx').innerHTML = '<div class="tt"><p class="h"><span>P' + num + '</span> TELEVIDEO <span>Sab 14 Dic</span></p>' + body + '</div>'; }
    var IDX = '<p class="big">TELEVIDEO</p><p class="c">' + TE('fg_tx_t') + '</p>' + [101, 201, 501, 701].map(function (n, i) { return '<p class="li ' + (i % 2 ? 'w' : 'y') + '"><span>' + TE('fg_tx_' + (i + 1)) + '</span><i></i>' + n + '</p>'; }).join('') + '<p class="g">' + TE('fg_tx_i') + '</p>';
    function good() { page(S.pg, '<p class="big">' + TE('fg_tx_m') + '</p><p class="w">' + TE('fg_tx_a') + '</p><p class="c">' + TE('fg_tx_b') + '</p><p class="dig">' + S.d.b + '</p><p class="g">' + TE('fg_tx_c') + '</p>'); }
    if (S.got.b != null) good(); else page('100', IDX);
    function key(k) {
      if (busy) return; A.tap(); n += k; q('.tt .h span').textContent = 'P' + (n + '---').slice(0, 3); if (n.length < 3) return; busy = true; var want = +n, c = 0; n = '';
      var iv = setInterval(function () { c++; var e = q('.tt .h span'); if (e) e.textContent = 'P' + (100 + rnd(800)); if (c > 16) { clearInterval(iv); busy = false; if (want === S.pg && S.got.v != null) { good(); got('b'); q('#to').innerHTML = win('b'); q('#tt').textContent = ''; q('#rem').hidden = true; } else if (want === 100) page('100', IDX); else { A.bad(); page(pad(want), '<p class="big">' + pad(want) + '</p><p class="r">' + TE('fg_tv_no') + '</p><p class="w">' + TE('fg_tx_x') + '</p>'); } } }, 90); cleanup.push(function () { clearInterval(iv); });
    }
    q('#rem').onclick = function (e) { var b = e.target.closest('[data-k]'); if (b) key(b.getAttribute('data-k')); };
    var kd = function (e) { if (/^[0-9]$/.test(e.key)) key(e.key); }; document.addEventListener('keydown', kd); cleanup.push(function () { document.removeEventListener('keydown', kd); });
  }

  /* lucchetto della porta */
  function lock() {
    var o = S.has.star ? S.ord : null;
    show('lock', TE('fg_w_lock'), '<div class="lk" id="lk"><img src="' + img('lock') + '" alt="Lucchetto a quattro cifre" draggable="false"><div class="wh">' + [0, 1, 2, 3].map(function (i) { return '<div class="w"><button type="button" data-i="' + i + '" data-d="-1" aria-label="Cifra ' + (i + 1) + ' indietro">◂</button><b id="w' + i + '" style="--c:' + (o && S.got[o[i]] != null ? COL[o[i]] : '#8b8577') + '">' + S.lock[i] + '</b><button type="button" data-i="' + i + '" data-d="1" aria-label="Cifra ' + (i + 1) + ' avanti">▸</button></div>'; }).join('') + '</div></div><p class="tip" id="lt">' + TE('fg_lock_i') + '</p><button type="button" class="btn" id="pull">' + TE('fg_pull') + '</button>');
    q('.wh').onclick = function (e) { var b = e.target.closest('button'); if (!b) return; var i = +b.getAttribute('data-i'); S.lock[i] = (S.lock[i] + +b.getAttribute('data-d') + 10) % 10; q('#w' + i).textContent = S.lock[i]; A.click(); save(); };
    q('#pull').onclick = function () {
      var ok = S.ord.every(function (k, i) { return S.lock[i] === S.d[k]; }); var full = ['r', 'g', 'v', 'b'].every(function (k) { return S.got[k] != null; });
      if (ok && full) { S.dark = 0; return escape(); } A.bad(); q('#lt').textContent = T('fg_lock_no'); var l = q('#lk'); l.classList.remove('no'); void l.offsetWidth; l.classList.add('no');
    };
  }

  /* ---------- aiuto e ricordi ---------- */
  function help() { S.help++; var g = goal(); if (!q('#close').hidden) shut(); paint(); lookAt(g[1]); toast(g[2] + ' ' + T('fg_plus')); }
  function memories() { show('mem', TE('fg_mem') + ' ' + Object.keys(S.mem).length + '/' + LV[S.lv].mem.length, Object.keys(S.mem).length ? Object.keys(S.mem).map(function (k) { return memHTML(k); }).join('') : '<p class="tip">' + TE('fg_mem_none') + '</p>', 'list'); }

  /* ---------- fine ---------- */
  function top10(l, me) { return '<div class="top"><h3>' + TE('fg_top') + '</h3>' + (l && l.length ? '<ol>' + l.map(function (e, i) { return '<li' + (me && e.n === me ? ' class="me"' : '') + '><b>' + (i + 1) + '</b><span>' + esc(e.n) + '</span><small>' + TE('fg_lev') + ' ' + (e.l || 1) + '</small><i>' + num(e.s) + '</i></li>'; }).join('') + '</ol>' : '<p class="tip">' + TE('fg_top_none') + '</p>') + '<p class="fine">' + TE('fg_top_i') + '</p></div>'; }
  /* i cinque livelli in fila: fatti, quello di adesso, quelli chiusi */
  function road(done, now) {
    return '<ol class="road" aria-label="I cinque livelli">' + [0, 1, 2, 3, 4].map(function (i) { return '<li class="' + (i < done ? 'ok' : i === now ? 'now' : 'no') + '"><img src="' + img('liv' + (i + 1)) + '" alt=""><b>' + (i < done ? '✓' : i + 1) + '</b><span>' + TE('fg_l' + (i + 1) + '_n') + '</span><small>' + TE('fg_l' + (i + 1) + '_y') + '</small></li>'; }).join('') + '</ol>';
  }
  /* manda i livelli superati, uno alla volta: se manca la rete restano in coda e ripartono la volta dopo */
  var sending = null;
  function flush(st) { if (!sending) { sending = flush1(st); sending.then(function () { sending = null; }); } return sending; }
  function flush1(st) {
    if (!st.gid || !st.q.length) return Promise.resolve(st.last || null); var x = st.q[0];
    return post('ir_fg_lev', { gid: st.gid, key: myKey(), l: x.l, sec: x.sec, h: x.h, m: x.m }).then(function (r) { st.q.shift(); st.last = r; if (st === S) { if (st.over && !st.q.length) put(LS, null); else save(); } if (!r.success) { st.q = []; return r; } return flush1(st); }).catch(function () { return null; });
  }
  /* partita già finita ma rimasta senza rete: si mandano i punti adesso, poi si dimentica */
  function late(o) { flush(o).then(function () { var n = null; try { n = JSON.parse(get(LS)); } catch (e) {} if (!o.q.length && n && n.gid === o.gid) put(LS, null); }); }
  function escape() {
    var L = LV[S.lv], D = S; running = false; A.latch(); paint(); view(); drop(); q('#close').hidden = true; q('#close').innerHTML = ''; q('.stage').inert = true; q('#pan').scrollTo({ left: L.exitAt / 1500 * q('#pan').scrollWidth - q('#pan').clientWidth / 2, behavior: 'auto' }); q('.game').classList.add('won');
    setTimeout(A.good, 700); var d = { l: D.lv, sec: D.sec, h: D.help, m: Object.keys(D.mem).length }; D.done.push(d); D.q.push(d);
    var lv = D.lv, nx = lv < 4 ? dress(lv + 1, D) : null; if (nx) S = nx; else D.over = 1; save(); if (nx) new Image().src = img(LV[lv + 1].bg);
    var res = flush(S), me = S; setTimeout(function () { if (S === me) { if (nx) between(d); else finale(res); } }, reduce ? 600 : L.exitMs || 2600);
  }
  /* tra un livello e l'altro: punti fatti e scelta, avanti oppure fermarsi */
  function between(d) {
    var n = S.lv + 1; A.music(false);
    box.innerHTML = '<div class="page"><h2 class="ti">' + TE('fg_done', { livello: n - 1 }) + '</h2><div class="score"><div><small>' + TE('fg_time') + '</small><b>' + mmss(d.sec + 120 * d.h) + '</b></div><div><small>' + TE('fg_pts') + '</small><b>+' + num(points(d)) + '</b></div><div><small>' + TE('fg_tot') + '</small><b>' + num(total()) + '</b></div></div>' + road(n - 1, n - 1)
      + '<div class="next"><img src="' + img(LV[n - 1].bg) + '" alt=""><div><p class="date">' + TE('fg_l' + n + '_y') + '</p><h3>' + TE('fg_l' + n + '_n') + '</h3><p>' + TE('fg_l' + n + '_i') + '</p></div></div>'
      + '<div class="row"><button type="button" class="btn" id="on">' + TE('fg_next', { livello: n }) + '</button><button type="button" class="line" id="stop">' + TE('fg_stop') + '</button></div><p class="fine">' + TE('fg_saved') + '</p></div>';
    q('#on').onclick = function () { A.tap(); begin(); }; q('#stop').onclick = function () { A.tap(); finale(flush(S)); }; view();
  }
  /* pulsante Termina: i livelli superati restano in classifica, quello a metà non conta */
  function quit() {
    var n = S.done.length; show('quit', TE('fg_quit_t'), '<p class="tip">' + (n ? TE('fg_quit_i', { punti: num(total()), livelli: n }) : TE('fg_quit_0')) + '</p><div class="row"><button type="button" class="btn" id="qn">' + TE('fg_quit_no') + '</button><button type="button" class="line" id="qy">' + TE(n ? 'fg_quit_si' : 'fg_quit_si0') + '</button></div>');
    q('#qn').onclick = shut; q('#qy').onclick = function () { running = false; A.music(false); drop(); if (n) finale(flush(S)); else { put(LS, null); S = null; intro(); view(); } };
  }
  function finale(res) {
    var D = S, n = D.done.length, all5 = n === 5, tot = total(), sec = D.done.reduce(function (a, d) { return a + d.sec + 120 * d.h; }, 0), mem = D.done.reduce(function (a, d) { return a + d.m; }, 0); running = false; A.music(false); D.over = 1; if (D.q.length) save(); else put(LS, null);
    var best = +get('irFugaTop') || 0; if (tot > best) put('irFugaTop', tot);
    var song = tracks.length ? tracks[rnd(tracks.length)] : null;
    box.innerHTML = '<div class="page"><h2 class="ti">' + TE(all5 ? 'fg_win' : 'fg_end') + '</h2><p class="lead">' + (all5 ? TE('fg_win_i') : TE('fg_end_i', { livelli: n })) + '</p><div class="score"><div><small>' + TE('fg_time') + '</small><b>' + mmss(sec) + '</b></div><div><small>' + TE('fg_tot') + '</small><b>' + num(tot) + '</b></div><div><small>' + TE('fg_mem') + '</small><b>' + mem + '</b></div></div>' + road(n, -1)
      + '<p class="verdict" id="vd">' + (all5 ? TE(sec < 1500 ? 'fg_r1' : sec < 2700 ? 'fg_r2' : sec < 4200 ? 'fg_r3' : 'fg_r4') : '') + ' <span id="ps"></span></p>'
      + (song ? '<div class="song"><img src="https://i.ytimg.com/vi/' + esc(song.id) + '/mqdefault.jpg" alt=""><div><small>' + TE('fg_song') + '</small><b>' + esc(song.t) + '</b><span>' + esc(song.a) + (song.y ? ', ' + esc(song.y) : '') + '</span><button type="button" class="btn" id="play">' + TE('fg_listen') + '</button></div></div>' : '')
      + '<div id="t10"></div><div class="row"><button type="button" class="btn" id="again">' + TE('fg_again') + '</button><button type="button" class="line" id="sh">' + TE('fg_share') + '</button></div><p class="fine">' + TE('fg_again_i') + '</p></div>';
    res.then(function (r) { var p = q('#ps'), d = (r && r.data) || {}; if (!p || S !== D) return; p.innerHTML = r && r.success ? TE(d.pos && d.pos <= 10 ? 'fg_pos' : 'fg_pos_no', { posto: d.pos }) : esc(d.msg || T('fg_offline')); if (d.top) q('#t10').innerHTML = top10(d.top, D.nick); });
    if (song) q('#play').onclick = function () { A.music(false); api.play(song); };
    q('#sh').onclick = function () { api.send(T('fg_share_m', { punti: num(tot), livelli: n }), C.url, T('fg_name').replace(/\*/g, '')); };
    q('#again').onclick = function () { S = null; intro(); view(); }; view();
  }
  function view() { var y = host.getBoundingClientRect().top + window.pageYOffset, bar = document.getElementById('irTopbar'); window.scrollTo(0, Math.max(0, y - (bar ? bar.getBoundingClientRect().height : 0) - 8)); }

  /* ---------- inizio ---------- */
  /* schermata iniziale: si tocca un livello e si legge la sua storia. Si legge soltanto: si gioca sempre partendo dal primo */
  function pick(done) {
    var n = [0, 1, 2, 3, 4];
    return '<div class="road pick5">' + n.map(function (i) { return '<button type="button" data-l="' + i + '" aria-controls="st' + i + '" class="' + (i < done ? 'ok' : '') + '"><img src="' + img('liv' + (i + 1)) + '" alt=""><b>' + (i < done ? '✓' : i + 1) + '</b><span>' + TE('fg_l' + (i + 1) + '_n') + '</span></button>'; }).join('') + '</div><div class="tales" aria-live="polite">'
      + n.map(function (i) { return '<div class="tale" id="st' + i + '"><p class="date">' + TE('fg_lev') + ' ' + (i + 1) + ', ' + TE('fg_l' + (i + 1) + '_y') + '</p><h3>' + TE('fg_l' + (i + 1) + '_n') + '</h3><p>' + TE(i ? 'fg_l' + (i + 1) + '_i' : 'fg_intro') + '</p>' + (i > done ? '<p class="shutd">' + TE('fg_locked', { livello: i }) + '</p>' : '') + '</div>'; }).join('') + '</div>';
  }
  function story(i) {
    all('.pick5 button').forEach(function (b, k) { b.classList.toggle('now', k === i); b.setAttribute('aria-pressed', k === i); }); all('.tale').forEach(function (e, k) { e.classList.toggle('on', k === i); });
    q('.hero').style.backgroundImage = "url('" + img(LV[i].bg) + "')"; q('#hd').innerHTML = TE(i ? 'fg_l' + (i + 1) + '_y' : 'fg_date');
  }
  function intro() {
    var old = null; try { old = JSON.parse(get(LS)); } catch (e) {} if (old && old.over) { late(old); old = null; } if (old && old.v === 1) { old.v = 2; old.lv = 0; old.done = []; old.q = []; } if (!old || old.v !== 2 || !LV[old.lv]) old = null;
    var best = +get('irFugaTop') || 0;
    box.innerHTML = '<div class="page"><div class="hero" style="background-image:url(\'' + img('stanza') + '\')"><div><p class="date" id="hd">' + TE('fg_date') + '</p><h2 class="ti">' + TE('fg_name') + '</h2></div></div><h3 class="five">' + TE('fg_five') + '</h3><p class="tapl">' + TE('fg_tapl') + '</p>' + pick(old ? old.done.length : 0) + '<p class="how">' + TE('fg_how') + '</p>'
      + (old ? '<div class="row"><button type="button" class="btn" id="resume">' + TE('fg_resume') + ' (' + TE('fg_lev') + ' ' + (old.lv + 1) + ')</button></div>' : '')
      + '<form id="fnew" novalidate><label for="nick">' + TE('fg_nick') + '</label><input id="nick" maxlength="16" required autocomplete="nickname" placeholder="' + esc(T('fg_nick_ph')) + '" value="' + esc(get('irFugaNick') || '') + '" aria-describedby="nerr"><p class="err" id="nerr" role="alert"></p><button type="submit" class="' + (old ? 'line' : 'btn') + '" id="go">' + TE(old ? 'fg_new' : 'fg_start') + '</button></form>'
      + (best ? '<p class="fine">' + TE('fg_best', { punti: num(best) }) + '</p>' : '') + '<div id="t10"></div><details class="cred"><summary>' + TE('fg_cred') + '</summary><p>' + TE('fg_cred_i') + ' ' + C.cred.map(function (c) { return esc(c[0]) + ' <a href="' + esc(c[2]) + '" target="_blank" rel="noopener">' + esc(c[1]) + '</a>'; }).join(', ') + '.</p></details></div>';
    all('.pick5 button').forEach(function (b) { b.onclick = function () { A.tap(); story(+b.getAttribute('data-l')); q('.tale.on').scrollIntoView({ block: 'nearest', behavior: reduce ? 'auto' : 'smooth' }); }; }); story(old ? old.lv : 0);
    if (old) q('#resume').onclick = function () { S = old; flush(S); begin(); };
    q('#fnew').onsubmit = function (e) {
      e.preventDefault(); var n = q('#nick').value.trim().replace(/\s+/g, ' '), er = q('#nerr'), b = q('#go'); if (n.length < 2) { er.textContent = T('fg_nick_need'); q('#nick').focus(); return; }
      er.textContent = ''; b.disabled = true; A.tap();
      post('ir_fg_start', { nick: n, key: myKey() }).then(function (r) { if (!r.success) { b.disabled = false; er.textContent = (r.data && r.data.msg) || T('fg_nick_need'); return; } put('irFugaNick', r.data.nick); S = fresh(r.data.nick, r.data.gid); begin(); })
        .catch(function () { S = fresh(n, ''); begin(); }); // senza rete si gioca lo stesso, ma il punteggio non va in classifica
    };
    post('ir_fg_top').then(function (r) { var t = q('#t10'); if (t && r.success) t.innerHTML = top10(r.data.top, get('irFugaNick')); }).catch(function () {});
  }
  function begin() { room(); running = true; A.tune(S.lv); A.music(true); view(); var g = goal(); if (!S.sec) later(function () { lookAt(g[1]); }, 900); }

  function onClick(e) {
    var t = e.target.closest('[data-o],[data-do],[data-take],[data-mem]'); if (!t) return;
    var o = t.getAttribute('data-o'), d = t.getAttribute('data-do'), k;
    if (o) { t.classList.remove('ping'); return LV[S.lv].open[o](o); }
    if ((k = t.getAttribute('data-take'))) { S.has[k] = 1; A.good(); paint(); t.classList.add('gone'); t.disabled = true; t.querySelector('small').textContent = T('fg_taken'); return; }
    if ((k = t.getAttribute('data-mem'))) return memory(k);
    if (d === 'x') return shut(); if (d === 'help') return help(); if (d === 'mem') return memories(); if (d === 'quit') return quit(); if (d === 'mus') { A.toggle(); return paint(); }
    if (d === 'left' || d === 'right') { var p = q('#pan'); p.scrollBy({ left: (d === 'left' ? -1 : 1) * p.clientWidth * .75, behavior: reduce ? 'auto' : 'smooth' }); }
  }
  function onKey(e) { if (e.key === 'Escape' && q('#close') && !q('#close').hidden) shut(); }
  function vis() { if (!running) return; A.music(!document.hidden); }

  LV[0] = { bg: 'stanza', mem: MEM, exitAt: 175, fresh: fresh1, goal: goal1, hot: function () { return HOT1; }, deco: deco1, paint: paint1, slots: slots1, bag: bag1, open: OPEN1 };
  K = { S: function () { return S; }, A: A, MD: MD, q: q, all: all, T: T, TE: TE, esc: esc, img: img, pc: pc, rnd: rnd, mix: mix, num: num, pad: pad, show: show, shut: shut, later: later, toast: toast, paint: paint, save: save, lookAt: lookAt, remember: remember, memory: memory, memHTML: memHTML, escape: escape, pips: pips, view: view, bar: function () { return C.bar || []; }, reduce: reduce, onStop: function (f) { cleanup.push(f); } };

  function css() { return CSS_TXT + (window.IRFugaLivelli ? window.IRFugaLivelli.css : ''); }
  return {
    start: function (el, conf, tr, ap) {
      var me = this; this.stop();
      if (!window.IRFugaLivelli) { var sc = document.createElement('script'); sc.src = conf.js2; sc.onload = function () { if (document.contains(el)) me.start(el, conf, tr, ap); }; document.head.appendChild(sc); return; }
      if (LV.length < 5) window.IRFugaLivelli.make(K).forEach(function (l) { LV.push(l); });
      C = conf; host = el; api = ap; tracks = (tr || []).filter(function (t) { return t && t.id && t.t; });
      root = el.shadowRoot || el.attachShadow({ mode: 'open' }); root.innerHTML = '<style>' + css() + '</style><div class="wrap"></div>'; box = root.querySelector('.wrap'); el.style.minHeight = '';
      box.addEventListener('click', onClick); document.addEventListener('keydown', onKey); document.addEventListener('visibilitychange', vis);
      timer = setInterval(function () { if (!running || document.hidden) return; S.sec++; clock(); if (S.sec % 5 === 0) save(); if (S.sec % 3 === 0 && api.busy()) A.music(false); }, 1000);
      intro();
    },
    stop: function () { running = false; clearInterval(timer); drop(); A.music(false); document.removeEventListener('keydown', onKey); document.removeEventListener('visibilitychange', vis); S = null; }
  };
})();
