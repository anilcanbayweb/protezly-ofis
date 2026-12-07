// ==UserScript==
// @name         Protezly Ofis: DM kutusunu hazır mesajla aç
// @namespace    protezly-ofis
// @version      1.0
// @description  Ofis panelinden "Sıradaki DM"e basınca açılan Instagram profilinde "Mesaj gönder"e basar ve mesajı kutuya yazar. Göndermez: Enter'a sen basarsın.
// @match        https://www.instagram.com/*
// @run-at       document-start
// @grant        none
// ==/UserScript==
(function () {
  'use strict';
  var KEY = 'protezly-dm';
  // Mesaj, panelin açtığı adresin # kısmında gelir (#pzdm=...). Instagram sunucusuna gitmez.
  var m = location.hash.match(/[#&]pzdm=([^&]*)/);
  if (m) {
    try {
      sessionStorage.setItem(KEY, JSON.stringify({ t: decodeURIComponent(m[1]), u: location.pathname.split('/')[1] || '', at: Date.now() }));
    } catch (e) {}
    try { history.replaceState(null, '', location.pathname + location.search); } catch (e) {}
  }
  var job;
  try { job = JSON.parse(sessionStorage.getItem(KEY) || 'null'); } catch (e) { job = null; }
  if (!job || !job.t || Date.now() - job.at > 120000) { try { sessionStorage.removeItem(KEY); } catch (e) {} return; }

  var MSG = /^(mesaj gönder|mesaj|message|send message)$/i;
  var clicked = false, done = false, started = Date.now();

  function txt(el) { return (el.innerText || el.textContent || '').trim(); }
  function findMsgButton() {
    var els = document.querySelectorAll('div[role="button"], button, a[role="link"], a');
    for (var i = 0; i < els.length; i++) {
      var el = els[i];
      if (!el.offsetParent) continue;
      if (MSG.test(txt(el))) return el;
    }
    return null;
  }
  function findBox() {
    return document.querySelector('div[contenteditable="true"][role="textbox"], div[contenteditable="true"][aria-label], textarea[placeholder]');
  }
  function fill(box) {
    box.focus();
    if (box.tagName === 'TEXTAREA') {
      var setter = Object.getOwnPropertyDescriptor(HTMLTextAreaElement.prototype, 'value').set;
      setter.call(box, job.t);
      box.dispatchEvent(new Event('input', { bubbles: true }));
      return true;
    }
    var ok = false;
    try { ok = document.execCommand('insertText', false, job.t); } catch (e) {}
    if (!ok || txt(box).length < 3) {
      try {
        var dt = new DataTransfer();
        dt.setData('text/plain', job.t);
        box.dispatchEvent(new ClipboardEvent('paste', { clipboardData: dt, bubbles: true, cancelable: true }));
      } catch (e) {}
    }
    return txt(box).length >= 3;
  }
  function note(s) {
    var d = document.createElement('div');
    d.textContent = s;
    d.style.cssText = 'position:fixed;z-index:2147483647;left:50%;bottom:24px;transform:translateX(-50%);background:#1c1e33;color:#f6f0e4;border:1px solid #b8935a;padding:10px 16px;border-radius:10px;font:14px system-ui,sans-serif;box-shadow:0 6px 24px rgba(0,0,0,.3)';
    (document.body || document.documentElement).appendChild(d);
    setTimeout(function () { d.remove(); }, 6000);
  }
  function finish(msg) {
    done = true;
    try { sessionStorage.removeItem(KEY); } catch (e) {}
    clearInterval(timer);
    if (msg) note(msg);
  }
  var timer = setInterval(function () {
    if (done) return;
    if (Date.now() - started > 25000) { finish('Protezly: DM kutusu bulunamadı. "Mesaj gönder"e bas, Ctrl+V (Cmd+V) ve Enter.'); return; }
    if (!document.body) return;
    var box = findBox();
    if (box && (clicked || /^\/direct\//.test(location.pathname))) {
      if (fill(box)) finish('Protezly: mesaj hazır. Kontrol et ve Enter’a bas.');
      return;
    }
    if (!clicked) {
      var b = findMsgButton();
      if (b) { clicked = true; b.click(); }
    }
  }, 400);
})();
