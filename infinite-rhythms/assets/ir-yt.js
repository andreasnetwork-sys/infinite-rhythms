/* Infinite Rhythms — ricerca del video ufficiale su YouTube (4.26.3).
   Stesse regole di "🔎 Trova il video ufficiale" della scheda del brano: solo video che si vedono dentro il sito
   (incorporabili, non vietati ai minori, non bloccati in Italia); ufficiali (VEVO, canale dell'artista, "Official video") davanti.
   Costo per brano: 1 ricerca (100 punti) + 1 lettura dei dettagli (1 punto) su 10.000 punti al giorno → circa 99 brani al giorno. */
(function () {
  function nrm(x) { return String(x || '').toLowerCase().normalize('NFD').replace(/[̀-ͯ]/g, '').replace(/&amp;/g, '&').replace(/[^a-z0-9]+/g, ' ').trim(); }
  function dur(iso) { var m = String(iso || '').match(/PT(?:(\d+)H)?(?:(\d+)M)?(?:(\d+)S)?/); return m ? (+m[1] || 0) * 3600 + (+m[2] || 0) * 60 + (+m[3] || 0) : 0; }
  function ytErr(r) {
    var e = r && r.error; if (!e) return null;
    var why = (e.errors && e.errors[0] && e.errors[0].reason) || '';
    if (/quota|rateLimit|dailyLimit/i.test(why)) return { quota: true, msg: 'Hai finito le ricerche gratuite di YouTube per oggi: riprendi domani dopo le 9.' };
    if (/keyInvalid|badRequest/i.test(why) || e.code === 400) return { stop: true, msg: 'La chiave YouTube non è valida: controllala in Impostazioni → Amarcord.' };
    return { msg: 'YouTube non risponde (' + (e.message || e.code) + ').' };
  }
  function fail(o) { var x = new Error(o.msg); x.quota = !!o.quota; x.stop = !!o.stop; return x; }
  var B = 'https://www.googleapis.com/youtube/v3/';
  var BAD = /\b(lyric|lyrics|testo|karaoke|cover|reaction|tutorial|lesson|piano version|guitar|drum|instrumental|8d|slowed|sped up|nightcore|1 hour|10 hours|fan ?made|tribute|medley|mashup|bass boosted)\b/;

  /* risultato: lista ordinata (il primo è il consigliato); ogni voce {id,t,c,d,v,sc,off,tags} */
  function find(key, artist, title, ver) {
    ver = ver || '';
    var q = artist + ' ' + title + (ver && !/radio|single|album/i.test(ver) ? ' ' + ver : '') + ' official video';
    return fetch(B + 'search?part=snippet&type=video&videoEmbeddable=true&videoSyndicated=true&maxResults=12&regionCode=IT&q=' + encodeURIComponent(q) + '&key=' + encodeURIComponent(key))
      .then(function (r) { return r.json(); })
      .then(function (r) {
        var er = ytErr(r); if (er) throw fail(er);
        var ids = (r.items || []).map(function (x) { return x.id && x.id.videoId; }).filter(Boolean);
        if (!ids.length) return [];
        return fetch(B + 'videos?part=snippet,contentDetails,status,statistics&id=' + ids.join(',') + '&key=' + encodeURIComponent(key))
          .then(function (r) { return r.json(); })
          .then(function (v) { var er = ytErr(v); if (er) throw fail(er); return v.items || []; });
      })
      .then(function (items) {
        var na = nrm(artist).replace(/\b(feat|ft|featuring)\b.*$/, '').trim(), nt = nrm(String(title).replace(/[\(\[].*?[\)\]]/g, '')), nv = nrm(ver);
        var out = items.map(function (it) {
          var sn = it.snippet || {}, cd = it.contentDetails || {}, st = it.status || {}, T = nrm(sn.title), C = nrm(sn.channelTitle), d = dur(cd.duration), sc = 0, tags = [];
          if (st.embeddable === false) return null;
          if (cd.contentRating && cd.contentRating.ytRating === 'ytAgeRestricted') return null;
          var rr = cd.regionRestriction; if (rr && ((rr.blocked || []).indexOf('IT') >= 0 || (rr.allowed && rr.allowed.indexOf('IT') < 0))) return null;
          var words = nt.split(' ').filter(function (w) { return w.length > 1; }), hit = words.filter(function (w) { return T.indexOf(w) >= 0; }).length;
          var titleOk = !words.length || hit >= Math.ceil(words.length * 0.6);
          if (!titleOk) sc -= 60; else sc += 25;
          var vevo = /vevo$/.test(C.replace(/ /g, '')), topic = / topic$/.test(C),
              own = na && (C.replace(/ /g, '').indexOf(na.replace(/ /g, '')) >= 0 || na.replace(/ /g, '').indexOf(C.replace(/ |official|music|tv/g, '')) >= 0 && C.length > 3);
          var offT = /\b(official (music )?video|official videoclip|videoclip ufficiale|video ufficiale|official hd video|official clip)\b/.test(T);
          if (vevo) { sc += 45; tags.push('ufficiale (VEVO)'); }
          else if (own && !topic) { sc += 40; tags.push('canale dell’artista'); }
          if (offT) { sc += 30; if (!vevo && !own) tags.push('“Official video”'); }
          if (topic) { sc += 5; tags.push('solo audio'); }
          if (na && T.indexOf(na) >= 0) sc += 10;
          var bad = BAD.test(T); if (bad) sc -= 70;
          var live = /\blive\b|\bconcert|\bdal vivo\b/.test(T) && !/live/.test(nv); if (live) { sc -= 30; tags.push('dal vivo'); }
          if (/\bremix\b|\brework\b|\bbootleg\b/.test(T) && !/remix|rework/.test(nv)) sc -= 25;
          if (d && d < 90) sc -= 40; if (d > 15 * 60) sc -= 30;
          var views = +((it.statistics || {}).viewCount) || 0; sc += Math.min(30, Math.round(Math.log10(views + 1) * 3.3));
          if (cd.definition === 'hd') sc += 5;
          if (!vevo && !own && !topic && !offT) sc -= 8;
          // "sicuro": ufficiale (VEVO o canale dell'artista), titolo giusto, non dal vivo, non testo/cover, durata normale
          var sure = (vevo || (own && !topic)) && titleOk && !bad && !live && d >= 90 && d <= 15 * 60;
          return { id: it.id, t: sn.title, c: sn.channelTitle, d: d, v: views, sc: sc, off: !!(vevo || own || offT), sure: !!sure, tags: tags };
        }).filter(Boolean).sort(function (a, b) { return (b.off - a.off) || (b.sc - a.sc); });
        var good = out.filter(function (x) { return x.sc > -30; });
        return (good.length ? good : out).slice(0, 4);
      });
  }
  window.IRYT = { find: find };
})();
