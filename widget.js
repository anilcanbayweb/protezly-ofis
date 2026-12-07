/* Protezly canl\u0131 destek balonu. Siteye eklemek i\u00e7in:
   <script src="https://ofis.protezly.com/widget.js" defer></script> */
(function () {
  if (window.__protezlyChat) return; window.__protezlyChat = 1;
  var me = document.currentScript, BASE = me ? new URL(me.src).origin : 'https://ofis.protezly.com';
  var PHONE = '0530 450 96 64', WA = '905304509664';
  var LS = function (k, v) { try { if (v === undefined) return JSON.parse(localStorage.getItem('pz-chat-' + k) || 'null'); localStorage.setItem('pz-chat-' + k, JSON.stringify(v)); } catch (e) { return null; } };
  var sid = LS('sid'); if (!sid) { sid = ''; var a = new Uint8Array(16); (crypto || {}).getRandomValues ? crypto.getRandomValues(a) : a.forEach(function (_, i) { a[i] = Math.random() * 256; }); a.forEach(function (x) { sid += (x % 36).toString(36); }); sid += Date.now().toString(36); LS('sid', sid); }
  var msgs = LS('msgs') || [], srvN = LS('n') || 0, open = false, busy = false, askedContact = !!LS('asked'), leadDone = !!LS('lead');
  var AG = { burak: { n: 'Burak', r: 'Teknik destek', c: '#4c51bf' }, deniz: { n: 'Deniz', r: 'Bilgi ve sat\u0131\u015f', c: '#a04fc0' }, anil: { n: 'An\u0131l', r: 'Kurucu', c: '#c9a227' } };

  var host = document.createElement('div'); host.id = 'protezly-chat'; document.body.appendChild(host);
  var root = host.attachShadow ? host.attachShadow({ mode: 'open' }) : host;
  root.innerHTML = '<style>' +
    ':host{all:initial}*{box-sizing:border-box;font-family:Inter,system-ui,-apple-system,"Segoe UI",Roboto,sans-serif}' +
    '.fab{position:fixed;left:20px;bottom:20px;z-index:2147483000;display:flex;align-items:center;gap:10px;background:#16203a;color:#fff;border:0;border-radius:999px;padding:10px 18px 10px 10px;cursor:pointer;box-shadow:0 10px 30px rgba(10,20,40,.35);font-size:15px;font-weight:600}' +
    '.fab:hover{transform:translateY(-1px)}.fab .avs{display:flex}.av{width:30px;height:30px;border-radius:50%;display:grid;place-items:center;color:#fff;font-weight:700;font-size:13px;border:2px solid #16203a}.avs .av+.av{margin-left:-9px}' +
    '.dot{width:9px;height:9px;border-radius:50%;background:#2ecc71;box-shadow:0 0 0 3px rgba(46,204,113,.25)}' +
    '.box{position:fixed;left:20px;bottom:20px;z-index:2147483001;width:min(380px,calc(100vw - 24px));height:min(600px,calc(100vh - 40px));background:#fff;color:#1d1a1f;border-radius:18px;box-shadow:0 24px 70px rgba(10,20,40,.35);display:flex;flex-direction:column;overflow:hidden;opacity:0;transform:translateY(12px) scale(.98);pointer-events:none;transition:.18s}' +
    '.box.on{opacity:1;transform:none;pointer-events:auto}' +
    '@media(max-width:520px){.box{left:0;bottom:0;width:100vw;height:100dvh;border-radius:0}}' +
    '.hd{background:linear-gradient(140deg,#16203a,#2b3b63);color:#fff;padding:14px 16px;display:flex;gap:10px;align-items:center}.hd b{font-size:16px;display:block}.hd small{font-size:12px;color:#c9d6f2}' +
    '.x{margin-left:auto;background:rgba(255,255,255,.12);border:0;color:#fff;width:34px;height:34px;border-radius:10px;font-size:18px;cursor:pointer}' +
    '.note{font-size:11.5px;color:#6b7280;padding:8px 16px;background:#f6f7fb;border-bottom:1px solid #eceef4}' +
    '.list{flex:1;overflow-y:auto;padding:14px;display:flex;flex-direction:column;gap:10px;background:#fbfbfd}' +
    '.m{max-width:85%;font-size:14.5px;line-height:1.45;white-space:pre-wrap;word-wrap:break-word}.m .who{font-size:11.5px;color:#6b7280;margin:0 0 3px 2px;display:flex;align-items:center;gap:5px}.m .who i{width:8px;height:8px;border-radius:2px;display:inline-block}' +
    '.m .bb{background:#fff;border:1px solid #e6e8ef;border-radius:4px 14px 14px 14px;padding:9px 12px}.m.v{align-self:flex-end}.m.v .bb{background:#ff5a3c;color:#fff;border:0;border-radius:14px 4px 14px 14px}' +
    '.typ .bb{color:#6b7280;font-style:italic}' +
    '.chips{display:flex;gap:6px;flex-wrap:wrap;padding:0 14px 10px;background:#fbfbfd}.chip{border:1px solid #d9dce6;background:#fff;border-radius:999px;padding:6px 11px;font-size:13px;cursor:pointer;color:#1d1a1f}.chip:hover{border-color:#ff5a3c}' +
    '.form{border:1px solid #e6e8ef;background:#fff;border-radius:14px;padding:12px;display:grid;gap:8px}.form b{font-size:14px}.form input{border:1px solid #d9dce6;border-radius:10px;padding:10px;font-size:15px;width:100%}.form small{font-size:11px;color:#6b7280}' +
    '.ft{display:flex;gap:8px;padding:10px;border-top:1px solid #eceef4;background:#fff}.ft textarea{flex:1;border:1px solid #d9dce6;border-radius:12px;padding:10px 12px;font-size:15px;resize:none;height:44px;max-height:110px;outline:none}.ft textarea:focus{border-color:#ff5a3c}' +
    '.send{background:#ff5a3c;color:#fff;border:0;border-radius:12px;padding:0 16px;font-weight:600;cursor:pointer;font-size:14px}.send:disabled{opacity:.5}' +
    '.wa{display:flex;align-items:center;justify-content:center;gap:6px;font-size:13px;color:#128c4b;text-decoration:none;padding:8px;border-top:1px solid #eceef4;background:#fff}.wa:hover{text-decoration:underline}' +
    '.pri{background:#ff5a3c;color:#fff;border:0;border-radius:10px;padding:10px;font-weight:600;cursor:pointer;font-size:14px}' +
    '</style>' +
    '<button class="fab" part="fab" aria-label="Canl\u0131 destek"><span class="avs"><span class="av" style="background:#a04fc0">D</span><span class="av" style="background:#4c51bf">B</span></span>Sorunuz mu var?<span class="dot"></span></button>' +
    '<div class="box" role="dialog" aria-label="Protezly canl\u0131 destek"><div class="hd"><span class="avs" style="display:flex"><span class="av" style="background:#a04fc0">D</span><span class="av" style="background:#4c51bf">B</span></span><div><b>Protezly Destek</b><small>Deniz ve Burak genelde birka\u00e7 saniyede cevaplar</small></div><button class="x" aria-label="Kapat">\u00d7</button></div>' +
    '<div class="note">Deniz ve Burak yapay zek\u00e2 asistan\u0131d\u0131r. Cevaplayamad\u0131klar\u0131 soruyu An\u0131l Bey\'e iletirler.</div>' +
    '<div class="list" aria-live="polite"></div><div class="chips"></div>' +
    '<div class="ft"><textarea rows="1" placeholder="Sorunuzu yaz\u0131n\u2026" aria-label="Mesaj\u0131n\u0131z" maxlength="600"></textarea><button class="send">G\u00f6nder</button></div>' +
    '<a class="wa" target="_blank" rel="noopener" href="https://wa.me/' + WA + '">\ud83d\udcac WhatsApp\'tan yaz\u0131n: ' + PHONE + '</a></div>';
  var $ = function (s) { return root.querySelector(s); };
  var fab = $('.fab'), box = $('.box'), list = $('.list'), ta = $('textarea'), send = $('.send'), chips = $('.chips');
  var esc = function (s) { return String(s).replace(/[&<>"']/g, function (c) { return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]; }); };

  function draw() {
    var h = '';
    if (!msgs.length) h += bub({ who: 'deniz', text: 'Merhaba \ud83d\udc4b Ben Deniz. Protezly, protez sa\u00e7 merkezleri i\u00e7in randevu, bak\u0131m hat\u0131rlatma, sa\u00e7 sto\u011fu ve kasa takibini tek panelde topluyor. Ne merak ediyorsunuz?' });
    msgs.forEach(function (m) { h += bub(m); });
    if (busy) h += '<div class="m typ"><div class="who">' + esc(AG[busy] ? AG[busy].n : 'Deniz') + ' yaz\u0131yor\u2026</div><div class="bb">\u2026</div></div>';
    if (askedContact && !leadDone) h += '<form class="form"><b>An\u0131l Bey size d\u00f6ns\u00fcn</b><input name="name" placeholder="Ad\u0131n\u0131z" required maxlength="60"><input name="contact" placeholder="Telefon ya da Instagram adresiniz" required maxlength="60"><input name="website" tabindex="-1" autocomplete="off" style="display:none"><small>Bilgileriniz yaln\u0131zca size d\u00f6n\u00fc\u015f yapmak i\u00e7in kullan\u0131l\u0131r.</small><button class="pri">G\u00f6nder</button></form>';
    list.innerHTML = h; list.scrollTop = list.scrollHeight;
    chips.innerHTML = msgs.length > 2 ? '' : ['Fiyatlar nedir?', '\u00dccretsiz deneme var m\u0131?', 'Kurulum nas\u0131l oluyor?', 'Demo g\u00f6rmek istiyorum'].map(function (c) { return '<button class="chip">' + c + '</button>'; }).join('');
    var f = $('.form'); if (f) f.onsubmit = lead;
  }
  function bub(m) {
    if (m.who === 'sys') return '<div class="m"><div class="bb" style="background:#eef6ff">' + esc(m.text) + '</div></div>';
    if (m.who === 'v') return '<div class="m v"><div class="bb">' + esc(m.text) + '</div></div>';
    var a = AG[m.who] || AG.deniz;
    return '<div class="m"><div class="who"><i style="background:' + a.c + '"></i><b>' + a.n + '</b> \u00b7 ' + a.r + '</div><div class="bb">' + esc(m.text) + '</div></div>';
  }
  function post(a, body) {
    body.sid = sid;
    return fetch(BASE + '/chat.php?a=' + a, { method: 'POST', headers: { 'Content-Type': 'application/json', 'X-Chat': '1' }, body: JSON.stringify(body) })
      .then(function (r) { return r.json().then(function (j) { if (!r.ok) throw j; return j; }); });
  }
  function save() { LS('msgs', msgs.slice(-60)); }
  function ask(text) {
    text = String(text || '').trim(); if (!text || busy) return;
    msgs.push({ who: 'v', text: text }); save();
    busy = /kurulum|giri\u015f|\u015fifre|veri|aktar|excel|hata|kullan\u0131c\u0131|telefondan|program/i.test(text) ? 'burak' : 'deniz'; draw(); send.disabled = true;
    post('msg', { text: text, page: location.pathname }).then(function (j) {
      (j.replies || []).forEach(function (r) { msgs.push({ who: r.who, text: r.text }); });
      if (j.handoff) { askedContact = true; LS('asked', true); }
    }).catch(function (e) {
      msgs.push({ who: 'deniz', text: (e && e.error === 'rate' ? 'K\u0131sa s\u00fcrede \u00e7ok mesaj geldi.' : 'Ba\u011flant\u0131da bir sorun oldu.') + ' WhatsApp\'tan yazabilirsiniz: ' + PHONE });
    }).then(function () { busy = false; send.disabled = false; save(); draw(); });
  }
  function lead(ev) {
    ev.preventDefault(); var f = ev.target;
    post('lead', { name: f.elements['name'].value, contact: f.elements['contact'].value, website: f.elements['website'].value }).then(function (j) {
      leadDone = true; LS('lead', true); msgs.push({ who: 'deniz', text: j.text }); save(); draw();
    }).catch(function (e) { alertMsg((e && e.error) || 'G\u00f6nderilemedi, WhatsApp\'tan yazabilirsiniz: ' + PHONE); });
  }
  function alertMsg(t) { msgs.push({ who: 'deniz', text: t }); save(); draw(); }
  function poll() {
    if (!open || !msgs.length) return;
    post('poll', { since: srvN }).then(function (j) {
      if (j.n > srvN) { srvN = j.n; LS('n', srvN); }
      (j.msgs || []).forEach(function (m) { msgs.push({ who: 'anil', text: m.text }); });
      if ((j.msgs || []).length) { save(); draw(); }
    }).catch(function () {});
  }
  setInterval(poll, 8000);
  function toggle(v) { open = v; box.classList.toggle('on', v); fab.style.display = v ? 'none' : ''; if (v) { draw(); setTimeout(function () { ta.focus(); }, 50); poll(); } }
  fab.onclick = function () { toggle(true); };
  $('.x').onclick = function () { toggle(false); };
  send.onclick = function () { var t = ta.value; ta.value = ''; ask(t); };
  ta.addEventListener('keydown', function (e) { if (e.key === 'Enter' && !e.shiftKey) { e.preventDefault(); send.onclick(); } });
  chips.addEventListener('click', function (e) { var b = e.target.closest('.chip'); if (b) ask(b.textContent); });
  root.addEventListener('keydown', function (e) { if (e.key === 'Escape' && open) toggle(false); });
})();
