/* Protezly paylaşım tasarımı: Deniz'in slayt yazılarından markalı Instagram görseli (1080x1350) ve Reels videosu (1080x1920, MP4) üretir.
   Her şey tarayıcıda olur; sunucuda ek program gerekmez. Video için WebCodecs (Chrome, Edge, Safari 17+) kullanılır. */
(function () {
  'use strict';
  const C = { night: '#0f1020', navy: '#1c1e33', navy2: '#2a2d4a', gold: '#b8935a', gold2: '#d6bc8c', goldInk: '#8e6d3c', champ: '#f6f0e4', pearl: '#f6f6f8', white: '#ffffff', muted: '#9a9cb4' };
  const H = '"Inter Tight", "Inter", system-ui, sans-serif', B = '"Inter", system-ui, sans-serif';
  const BASE = (document.currentScript && document.currentScript.src || location.href).replace(/[^/]*$/, '');
  let ready = null, logo = null;

  function loadFonts() {
    if (ready) return ready;
    const F = [['Inter Tight', 'inter-tight', '100 900'], ['Inter', 'inter', '100 900']];
    const R = { latin: 'U+0000-00FF, U+0131, U+0152-0153, U+02BB-02BC, U+02C6, U+02DA, U+02DC, U+0304, U+0308, U+0329, U+2000-206F, U+20AC, U+2122, U+2191, U+2193, U+2212, U+2215, U+FEFF, U+FFFD',
      'latin-ext': 'U+0100-02BA, U+02BD-02C5, U+02C7-02CC, U+02CE-02D7, U+02DD-02FF, U+0304, U+0308, U+0329, U+1D00-1DBF, U+1E00-1E9F, U+1EF2-1EFF, U+2020, U+20A0-20AB, U+20AD-20C0, U+2113, U+2C60-2C7F, U+A720-A7FF' };
    const jobs = [];
    for (const [fam, file, w] of F) for (const sub of ['latin', 'latin-ext']) {
      const ff = new FontFace(fam, `url(${BASE}fonts/${file}-${sub}.woff2)`, { weight: w, unicodeRange: R[sub] });
      jobs.push(ff.load().then(f => document.fonts.add(f)).catch(() => {}));
    }
    jobs.push(new Promise(ok => { const i = new Image(); i.onload = () => { logo = i; ok(); }; i.onerror = ok; i.src = BASE + 'marka/ikon.svg'; }));
    ready = Promise.all(jobs).then(() => Promise.all(['800 40px "Inter Tight"', '600 40px "Inter Tight"', '500 30px Inter', '600 30px Inter'].map(f => document.fonts.load(f, 'ŞşĞğİıÇçÖöÜü').catch(() => {}))));
    return ready;
  }

  /* ---------- çizim yardımcıları ---------- */
  const ease = t => t <= 0 ? 0 : t >= 1 ? 1 : 1 - Math.pow(1 - t, 3);
  const clamp = (v, a, b) => Math.max(a, Math.min(b, v));
  function rr(x, c, X, Y, W, Hh, r) { x.beginPath(); x.moveTo(X + r, Y); x.arcTo(X + W, Y, X + W, Y + Hh, r); x.arcTo(X + W, Y + Hh, X, Y + Hh, r); x.arcTo(X, Y + Hh, X, Y, r); x.arcTo(X, Y, X + W, Y, r); x.closePath(); if (c) { x.fillStyle = c; x.fill(); } }
  function wrap(x, text, maxW) {
    const words = String(text || '').split(/\s+/).filter(Boolean), lines = []; let cur = '';
    for (const w of words) { const t = cur ? cur + ' ' + w : w; if (x.measureText(t).width > maxW && cur) { lines.push(cur); cur = w; } else cur = t; }
    if (cur) lines.push(cur); return lines;
  }
  function fit(x, text, maxW, maxLines, size, min, weight, fam) {
    for (let s = size; s >= min; s -= 2) { x.font = `${weight} ${s}px ${fam}`; const L = wrap(x, text, maxW); if (L.length <= maxLines) return { s, L }; }
    x.font = `${weight} ${min}px ${fam}`; return { s: min, L: wrap(x, text, maxW).slice(0, maxLines) };
  }
  function under(x, W, Hh, u) { // stok video/fotoğraf: ekranı dolduracak şekilde kırp, üstüne koyu marka perdesi
    const el = u.el, iw = el.videoWidth || el.naturalWidth || el.width, ih = el.videoHeight || el.naturalHeight || el.height;
    if (iw && ih) { const z = u.zoom || 1, sc = Math.max(W / iw, Hh / ih) * z, w = iw * sc, h = ih * sc; x.drawImage(el, (W - w) / 2, (Hh - h) / 2, w, h); }
    else { x.fillStyle = C.night; x.fillRect(0, 0, W, Hh); }
    const g = x.createLinearGradient(0, 0, 0, Hh); g.addColorStop(0, 'rgba(15,16,32,.86)'); g.addColorStop(.45, 'rgba(15,16,32,.66)'); g.addColorStop(.72, 'rgba(15,16,32,.76)'); g.addColorStop(1, 'rgba(15,16,32,.95)');
    x.fillStyle = g; x.fillRect(0, 0, W, Hh);
    x.fillStyle = 'rgba(184,147,90,.10)'; x.fillRect(0, 0, W, Hh);
  }
  function bg(x, W, Hh, light, o) {
    if (o && o.noBg) return;
    if (o && o.under && !light) return under(x, W, Hh, o.under);
    if (light) {
      const g = x.createLinearGradient(0, 0, W, Hh); g.addColorStop(0, '#fbf8f1'); g.addColorStop(1, C.champ); x.fillStyle = g; x.fillRect(0, 0, W, Hh);
      x.globalAlpha = .5; x.strokeStyle = C.gold2; x.lineWidth = 2; x.beginPath(); x.arc(W * .92, Hh * .1, 260, 0, 7); x.stroke(); x.beginPath(); x.arc(W * .92, Hh * .1, 200, 0, 7); x.stroke(); x.globalAlpha = 1; return;
    }
    const g = x.createLinearGradient(0, 0, W * .4, Hh); g.addColorStop(0, C.navy); g.addColorStop(1, C.night); x.fillStyle = g; x.fillRect(0, 0, W, Hh);
    const r = x.createRadialGradient(W * .85, Hh * .08, 10, W * .85, Hh * .08, W * .9); r.addColorStop(0, 'rgba(184,147,90,.28)'); r.addColorStop(1, 'rgba(184,147,90,0)'); x.fillStyle = r; x.fillRect(0, 0, W, Hh);
    x.globalAlpha = .18; x.strokeStyle = C.gold2; x.lineWidth = 2; x.beginPath(); x.arc(W * .95, Hh * .06, 300, 0, 7); x.stroke(); x.beginPath(); x.arc(W * .95, Hh * .06, 236, 0, 7); x.stroke(); x.globalAlpha = 1;
  }
  function brand(x, X, Y, light, a = 1) {
    x.globalAlpha = a;
    if (logo) x.drawImage(logo, X, Y, 76, 76); else { x.fillStyle = C.navy; x.beginPath(); x.arc(X + 38, Y + 38, 38, 0, 7); x.fill(); }
    x.fillStyle = light ? C.navy : C.champ; x.font = `600 30px ${H}`; x.letterSpacing = '7px'; x.fillText('PROTEZLY', X + 96, Y + 42); x.letterSpacing = '0px';
    x.fillStyle = light ? C.goldInk : C.gold2; x.font = `500 15px ${B}`; x.letterSpacing = '3px'; x.fillText('PROTEZ SAÇ MERKEZİ YÖNETİMİ', X + 97, Y + 68); x.letterSpacing = '0px';
    x.globalAlpha = 1;
  }
  /* çizgi ikonlar (100x100 kutu) */
  const ICON = {
    takvim(x) { rr(x, null, 14, 22, 72, 64, 10); x.stroke(); x.beginPath(); x.moveTo(14, 42); x.lineTo(86, 42); x.moveTo(34, 12); x.lineTo(34, 30); x.moveTo(66, 12); x.lineTo(66, 30); x.stroke(); x.beginPath(); x.moveTo(36, 63); x.lineTo(46, 73); x.lineTo(66, 53); x.stroke(); },
    stok(x) { x.beginPath(); x.moveTo(50, 12); x.lineTo(86, 30); x.lineTo(86, 70); x.lineTo(50, 88); x.lineTo(14, 70); x.lineTo(14, 30); x.closePath(); x.moveTo(14, 30); x.lineTo(50, 48); x.lineTo(86, 30); x.moveTo(50, 48); x.lineTo(50, 88); x.stroke(); },
    kasa(x) { rr(x, null, 12, 26, 76, 52, 10); x.stroke(); x.beginPath(); x.moveTo(12, 42); x.lineTo(88, 42); x.stroke(); x.beginPath(); x.arc(70, 60, 6, 0, 7); x.stroke(); x.beginPath(); x.moveTo(22, 26); x.lineTo(62, 12); x.lineTo(70, 26); x.stroke(); },
    bildirim(x) { x.beginPath(); x.moveTo(24, 70); x.quadraticCurveTo(30, 62, 30, 48); x.bezierCurveTo(30, 20, 70, 20, 70, 48); x.quadraticCurveTo(70, 62, 76, 70); x.closePath(); x.stroke(); x.beginPath(); x.moveTo(42, 80); x.quadraticCurveTo(50, 90, 58, 80); x.stroke(); x.beginPath(); x.moveTo(50, 14); x.lineTo(50, 22); x.stroke(); },
    rapor(x) { x.beginPath(); x.moveTo(14, 86); x.lineTo(86, 86); x.stroke(); rr(x, null, 22, 54, 14, 32, 3); x.stroke(); rr(x, null, 44, 36, 14, 50, 3); x.stroke(); rr(x, null, 66, 18, 14, 68, 3); x.stroke(); },
    musteri(x) { x.beginPath(); x.arc(50, 34, 16, 0, 7); x.stroke(); x.beginPath(); x.moveTo(18, 86); x.bezierCurveTo(18, 58, 82, 58, 82, 86); x.stroke(); },
    kalkan(x) { x.beginPath(); x.moveTo(50, 10); x.lineTo(84, 22); x.quadraticCurveTo(84, 70, 50, 90); x.quadraticCurveTo(16, 70, 16, 22); x.closePath(); x.stroke(); x.beginPath(); x.moveTo(36, 50); x.lineTo(46, 60); x.lineTo(66, 40); x.stroke(); },
    telefon(x) { rr(x, null, 28, 8, 44, 84, 10); x.stroke(); x.beginPath(); x.moveTo(44, 78); x.lineTo(56, 78); x.stroke(); },
    sube(x) { x.beginPath(); x.moveTo(12, 86); x.lineTo(88, 86); x.moveTo(20, 86); x.lineTo(20, 44); x.lineTo(50, 22); x.lineTo(80, 44); x.lineTo(80, 86); x.stroke(); rr(x, null, 42, 60, 16, 26, 2); x.stroke(); },
    prim(x) { x.beginPath(); x.arc(50, 50, 36, 0, 7); x.stroke(); x.font = `700 40px ${H}`; x.textAlign = 'center'; x.fillStyle = x.strokeStyle; x.fillText('₺', 50, 64); x.textAlign = 'left'; }
  };
  function icon(x, name, X, Y, S, col, ring) {
    x.save(); x.translate(X, Y);
    if (ring) { x.fillStyle = ring; x.beginPath(); x.arc(S / 2, S / 2, S / 2, 0, 7); x.fill(); }
    const k = S / 100 * .62; x.translate(S * .19, S * .19); x.scale(k, k);
    x.strokeStyle = col; x.lineWidth = 6.5; x.lineCap = 'round'; x.lineJoin = 'round'; (ICON[name] || ICON.takvim)(x); x.restore();
  }
  /* küçük panel çizimi (gerçek ekran görüntüsü değil, stilize) */
  function mock(x, X, Y, W, Hh, t, light) {
    x.save(); x.shadowColor = 'rgba(0,0,0,.35)'; x.shadowBlur = 40; x.shadowOffsetY = 18; rr(x, '#fff', X, Y, W, Hh, 26); x.restore();
    rr(x, C.navy, X, Y, W, 64, 26); x.fillStyle = C.navy; x.fillRect(X, Y + 30, W, 34);
    x.fillStyle = C.gold2; x.beginPath(); x.arc(X + 36, Y + 32, 12, 0, 7); x.fill();
    x.fillStyle = 'rgba(255,255,255,.75)'; x.font = `600 20px ${H}`; x.fillText('Protezly', X + 58, Y + 39);
    const cw = (W - 72) / 3;
    [['Bugünkü randevu', '7'], ['Bakımı gelen', '12'], ['Kasa', '₺3.750']].forEach(([l, v], i) => {
      const cx = X + 24 + i * (cw + 12), cy = Y + 88; rr(x, i === 2 ? C.gold : C.pearl, cx, cy, cw, 96, 16);
      x.fillStyle = i === 2 ? '#fff' : C.muted; x.font = `500 15px ${B}`; x.fillText(l, cx + 14, cy + 30);
      x.fillStyle = i === 2 ? '#fff' : C.navy; x.font = `800 32px ${H}`; x.fillText(v, cx + 14, cy + 74);
    });
    const gx = X + 24, gy = Y + 206, gw = W - 48, gh = Hh - 230; rr(x, C.pearl, gx, gy, gw, gh, 16);
    x.strokeStyle = C.gold; x.lineWidth = 5; x.lineCap = 'round'; x.beginPath();
    const pts = [.7, .55, .62, .4, .46, .3, .22], n = Math.max(2, Math.round(pts.length * clamp(t, 0, 1)));
    for (let i = 0; i < n; i++) { const px = gx + 24 + i * (gw - 48) / (pts.length - 1), py = gy + 20 + pts[i] * (gh - 40); i ? x.lineTo(px, py) : x.moveTo(px, py); }
    x.stroke();
  }
  /* özellik slaytı için stilize liste kartı (örnek ekran, gerçek veri değil) */
  const ROWS = {
    takvim: [['10:00 · Montaj', 'Koltuk 1'], ['11:30 · Bakım', 'Koltuk 2'], ['14:00 · Danışma', 'Online']],
    bildirim: [['Müşteri A.K. · bakım bugün', 'Hatırlat'], ['Müşteri M.T. · bakım yarın', 'Hatırlat'], ['Müşteri S.A. · 3 gün sonra', 'Planlı']],
    stok: [['Protez · 8x10 · Renk 1B', 'Stokta'], ['Peruk · doğal dalga', 'Sipariş'], ['Kaynak saç · 50 cm', 'Kapora']],
    kasa: [['Nakit', '₺2.150'], ['Kart', '₺1.600'], ['Senet tahsilatı', '₺800']],
    musteri: [['Montaj tarihi', '12.03'], ['Son bakım', '02.11'], ['Saç bilgisi', '1B · 8x10']],
    telefon: [['Telefon', '✓'], ['Tablet', '✓'], ['Bilgisayar', '✓']],
    sube: [['Merkez şube', '18 randevu'], ['2. şube', '11 randevu'], ['Toplam', '29 randevu']],
    prim: [['Personel 1', '₺1.250'], ['Personel 2', '₺980'], ['Personel 3', '₺740']]
  };
  function rows(x, X, Y, W, ikon, p, light, rh) {
    const R = ROWS[ikon]; if (!R) return mock(x, X, Y, W, 330, p * 1.6 - 1);
    rh = rh || 92; const Hh = rh * R.length + 40;
    x.save(); x.shadowColor = light ? 'rgba(28,30,51,.12)' : 'rgba(0,0,0,.35)'; x.shadowBlur = 40; x.shadowOffsetY = 16; rr(x, '#fff', X, Y, W, Hh, 26); x.restore();
    R.forEach(([l, v], i) => {
      const a = ease(p * 3 - 1.2 - i * .25), y = Y + 20 + i * rh; x.globalAlpha = a;
      if (i) { x.fillStyle = '#ecebf2'; x.fillRect(X + 28, y, W - 56, 2); }
      x.fillStyle = i === 0 ? C.gold : C.navy2; x.beginPath(); x.arc(X + 46, y + rh / 2, 8, 0, 7); x.fill();
      x.fillStyle = C.navy; x.font = `600 30px ${B}`; x.fillText(l, X + 72 + (1 - a) * 30, y + rh / 2 + 10);
      x.font = `700 26px ${B}`; const tw = x.measureText(v).width + 36; rr(x, i === 0 ? C.gold : '#f1ece0', X + W - 28 - tw, y + rh / 2 - 24, tw, 48, 24);
      x.fillStyle = i === 0 ? '#fff' : C.goldInk; x.textAlign = 'center'; x.fillText(v, X + W - 28 - tw / 2, y + rh / 2 + 9); x.textAlign = 'left';
    });
    x.globalAlpha = 1;
  }
  function dots(x, W, Y, n, i, light) { const s = 18, X = W / 2 - (n - 1) * s / 2; for (let k = 0; k < n; k++) { x.fillStyle = k === i ? C.gold : light ? 'rgba(28,30,51,.2)' : 'rgba(255,255,255,.25)'; x.beginPath(); x.arc(X + k * s, Y, k === i ? 6 : 4.5, 0, 7); x.fill(); } }

  /* ---------- slaytlar ---------- */
  // p: animasyon ilerlemesi (0..1+), statik görselde 9
  function cover(x, W, Hh, s, o) {
    const p = o.p ?? 9, light = false, pad = 84; bg(x, W, Hh, light, o);
    brand(x, pad, 80, light, ease(p * 3));
    const ty = o.reel ? 470 : 300;
    x.fillStyle = C.gold2; x.font = `600 24px ${B}`; x.letterSpacing = '4px'; x.globalAlpha = ease(p * 2.5 - .3); x.fillText((o.kicker || 'PROTEZ SAÇ MERKEZLERİ İÇİN').toLocaleUpperCase('tr'), pad, ty); x.letterSpacing = '0px';
    const f = fit(x, s.baslik, W - pad * 2, 4, o.reel ? 100 : 92, 56, 800, H);
    f.L.forEach((l, i) => { const a = ease(p * 2.6 - .45 - i * .14); x.globalAlpha = a; x.fillStyle = C.white; x.font = `800 ${f.s}px ${H}`; x.fillText(l, pad, ty + 40 + f.s * 1.08 * (i + 1) + (1 - a) * 30); });
    let y = ty + 40 + f.s * 1.08 * f.L.length + 36;
    x.globalAlpha = ease(p * 2.4 - 1); x.fillStyle = C.gold; x.fillRect(pad, y, 120 * ease(p * 2.4 - 1), 6); y += 58;
    if (s.alt) { const g = fit(x, s.alt, W - pad * 2, 3, 38, 28, 500, B); x.fillStyle = '#c9cce0'; x.font = `500 ${g.s}px ${B}`; g.L.forEach((l, i) => x.fillText(l, pad, y + i * g.s * 1.35)); y += g.L.length * g.s * 1.35; }
    x.globalAlpha = 1;
    const mh = o.reel ? 560 : 330, my = Hh - mh - (o.reel ? 250 : 150);
    if (my > y + 30 && !o.under) mock(x, pad + 40, my + (1 - ease(p * 2 - .8)) * 140, W - pad * 2 - 40, mh, p * 1.6 - 1);
    foot(x, W, Hh, light, o);
  }
  function feature(x, W, Hh, s, o) {
    const p = o.p ?? 9, light = !!o.light, pad = 84; bg(x, W, Hh, light, o);
    brand(x, pad, 80, light);
    const top = o.reel ? 470 : 290;
    x.globalAlpha = ease(p * 3); x.fillStyle = light ? C.goldInk : C.gold2; x.font = `800 30px ${H}`; x.fillText(String(o.n).padStart(2, '0') + ' / ' + String(o.total).padStart(2, '0'), pad, top);
    const sc = .6 + .4 * ease(p * 3 - .2); x.globalAlpha = ease(p * 3 - .2);
    x.save(); x.translate(pad + 80, top + 130); x.scale(sc, sc); icon(x, s.ikon, -80, -80, 160, light ? C.white : C.navy, light ? C.navy : C.gold2); x.restore();
    let y = top + 300;
    const f = fit(x, s.baslik, W - pad * 2, 3, o.reel ? 88 : 80, 52, 800, H);
    f.L.forEach((l, i) => { const a = ease(p * 2.8 - .5 - i * .15); x.globalAlpha = a; x.fillStyle = light ? C.navy : C.white; x.font = `800 ${f.s}px ${H}`; x.fillText(l, pad, y + f.s * 1.08 * i + (1 - a) * 26); });
    y += f.s * 1.08 * (f.L.length - 1) + 64;
    x.globalAlpha = ease(p * 2.6 - 1.1); x.fillStyle = C.gold; x.fillRect(pad, y - 20, 90, 5); y += 40;
    if (s.alt) { const g = fit(x, s.alt, W - pad * 2, 5, 40, 28, 500, B); x.fillStyle = light ? '#4a4c63' : '#c9cce0'; x.font = `500 ${g.s}px ${B}`; g.L.forEach((l, i) => x.fillText(l, pad, y + i * g.s * 1.4)); y += g.L.length * g.s * 1.4; }
    x.globalAlpha = 1;
    const rh = o.reel ? 92 : 84, ch = ROWS[s.ikon] ? rh * 3 + 40 : 330, cy = Hh - ch - (o.reel ? 300 : 120);
    if (cy > y + 10) rows(x, pad, cy + (1 - ease(p * 2.2 - .9)) * 80, W - pad * 2, s.ikon, p, light, rh);
    foot(x, W, Hh, light, o);
  }
  function cta(x, W, Hh, o) {
    const p = o.p ?? 9, pad = 84; bg(x, W, Hh, false, o);
    const cy = Hh / 2 - (o.reel ? 120 : 60);
    x.globalAlpha = ease(p * 3); if (logo) x.drawImage(logo, W / 2 - 80, cy - 330, 160, 160);
    x.textAlign = 'center';
    x.fillStyle = C.gold2; x.font = `600 26px ${B}`; x.letterSpacing = '5px'; x.fillText('PROTEZLY', W / 2, cy - 120); x.letterSpacing = '0px';
    const L = ['14 gün ücretsiz', 'deneyin']; L.forEach((l, i) => { const a = ease(p * 2.8 - .4 - i * .15); x.globalAlpha = a; x.fillStyle = C.white; x.font = `800 ${o.reel ? 104 : 96}px ${H}`; x.fillText(l, W / 2, cy + i * 108 + (1 - a) * 26); });
    x.globalAlpha = ease(p * 2.5 - 1); x.fillStyle = '#c9cce0'; x.font = `500 36px ${B}`; x.fillText('Kart gerekmez · Kurulumu biz yapalım', W / 2, cy + 200);
    const bw = 560, bh = 104, bx = W / 2 - bw / 2, by = cy + 270, a = ease(p * 2.5 - 1.3), pul = o.p != null ? 1 + .025 * Math.sin(p * 9) : 1;
    x.globalAlpha = a; x.save(); x.translate(W / 2, by + bh / 2); x.scale(pul, pul); x.translate(-W / 2, -(by + bh / 2));
    const g = x.createLinearGradient(bx, 0, bx + bw, 0); g.addColorStop(0, '#EBD9AE'); g.addColorStop(.5, C.gold); g.addColorStop(1, '#A8833E'); rr(x, g, bx, by, bw, bh, 52);
    x.fillStyle = C.night; x.font = `800 40px ${H}`; x.fillText('DM’den “DEMO” yazın', W / 2, by + 66); x.restore();
    x.fillStyle = C.gold2; x.font = `600 34px ${B}`; x.fillText('protezly.com', W / 2, by + bh + 90);
    x.textAlign = 'left'; x.globalAlpha = 1;
  }
  function foot(x, W, Hh, light, o) {
    const y = Hh - (o.reel ? 150 : 70);
    x.fillStyle = light ? C.goldInk : C.gold2; x.font = `600 26px ${B}`; x.fillText('protezly.com', 84, y);
    if (o.total > 1 && !o.reel) { dots(x, W, y - 9, o.total + 1, o.n - 1, light); x.textAlign = 'right'; x.fillStyle = light ? C.navy : C.white; x.font = `600 26px ${B}`; x.fillText(o.n === 1 ? 'Kaydır →' : '', W - 84, y); x.textAlign = 'left'; }
  }
  function drawSlide(x, W, Hh, sl, i, total, o) {
    if (i >= total) return cta(x, W, Hh, o);
    if (i === 0) return cover(x, W, Hh, sl[0], Object.assign({ n: 1, total }, o));
    return feature(x, W, Hh, sl[i], Object.assign({ n: i + 1, total, light: !o.reel && i % 2 === 1 }, o));
  }

  /* ---------- çıktılar ---------- */
  const canvas = (W, Hh) => { const c = document.createElement('canvas'); c.width = W; c.height = Hh; return c; };
  const jpeg = c => new Promise(ok => c.toBlob(ok, 'image/jpeg', .92));
  const img = url => new Promise((ok, no) => { const i = new Image(); i.onload = () => ok(i); i.onerror = () => no(new Error('Fotoğraf açılamadı')); i.src = url; });
  async function images(design, photo) {
    await loadFonts(); const sl = design.slaytlar || [], out = [];
    const u = photo ? { el: await img(photo) } : null;
    if (design.format === 'gorsel') { const c = canvas(1080, 1350); cover(c.getContext('2d'), 1080, 1350, sl[0], { total: 1, under: u }); out.push(await jpeg(c)); return out; }
    for (let i = 0; i <= sl.length; i++) { const c = canvas(1080, 1350); drawSlide(c.getContext('2d'), 1080, 1350, sl, i, sl.length, { under: (i === 0 || i === sl.length) ? u : null }); out.push(await jpeg(c)); }
    return out;
  }
  async function videoSupport() {
    if (typeof VideoEncoder === 'undefined' || typeof Mp4Muxer === 'undefined') return null;
    for (const codec of ['avc1.640028', 'avc1.4d0028', 'avc1.42e028']) {
      try { if ((await VideoEncoder.isConfigSupported({ codec, width: 1080, height: 1920, bitrate: 6e6, framerate: 30 })).supported) return codec; } catch (e) {}
    }
    return null;
  }
  function vid(url) { return new Promise((ok, no) => { const v = document.createElement('video'); v.muted = true; v.playsInline = true; v.preload = 'auto'; v.src = url;
    const t = setTimeout(() => no(new Error('Video açılamadı')), 30000); v.oncanplaythrough = () => { clearTimeout(t); ok(v); }; v.onerror = () => { clearTimeout(t); no(new Error('Video açılamadı')); }; v.load(); }); }
  async function reel(design, onProg, media) {
    await loadFonts();
    const codec = await videoSupport(); if (!codec) throw new Error('video_yok');
    const W = 1080, Hh = 1920, FPS = 30, sl = design.slaytlar || [], n = sl.length;
    const durs = [3.4, ...sl.slice(1).map(s => clamp(2.2 + (s.alt || '').length / 45, 2.6, 4)), 3.4], T = durs.reduce((a, b) => a + b, 0), TR = .45;
    let aac = false;
    try { aac = typeof AudioEncoder !== 'undefined' && (await AudioEncoder.isConfigSupported({ codec: 'mp4a.40.2', sampleRate: 48000, numberOfChannels: 2, bitrate: 96000 })).supported; } catch (e) {}
    const muxer = new Mp4Muxer.Muxer({ target: new Mp4Muxer.ArrayBufferTarget(), video: { codec: 'avc', width: W, height: Hh, frameRate: FPS }, audio: aac ? { codec: 'aac', numberOfChannels: 2, sampleRate: 48000 } : undefined, fastStart: 'in-memory', firstTimestampBehavior: 'offset' });
    let err = null;
    const ve = new VideoEncoder({ output: (ch, m) => muxer.addVideoChunk(ch, m), error: e => { err = e; } });
    ve.configure({ codec, width: W, height: Hh, bitrate: 6e6, framerate: FPS, avc: { format: 'avc' } });
    const c = canvas(W, Hh), x = c.getContext('2d'), tmp = canvas(W, Hh), tx = tmp.getContext('2d');
    const N = Math.round(T * FPS);
    let u = null;
    if (media && media.type === 'photo') u = { el: await img(media.url), zoom: 1 };
    const frame = (t, f) => {
      let i = 0, t0 = 0; while (i < durs.length - 1 && t >= t0 + durs[i]) { t0 += durs[i]; i++; }
      const lt = t - t0, d = durs[i];
      if (u && media.type === 'photo') u.zoom = 1 + .12 * (t / T); // yavaş yakınlaşma
      const tr = lt > d - TR && i < durs.length - 1, k = tr ? ease((lt - (d - TR)) / TR) : 0;
      x.setTransform(1, 0, 0, 1, 0, 0); x.globalAlpha = 1;
      if (u && tr) { // aynı video üstünde yazılar yer değiştirir
        under(x, W, Hh, u);
        tx.setTransform(1, 0, 0, 1, 0, 0); tx.clearRect(0, 0, W, Hh); drawSlide(tx, W, Hh, sl, i, n, { reel: 1, p: lt / 1.6, noBg: 1, under: u }); x.globalAlpha = 1 - k; x.drawImage(tmp, 0, -k * 80);
        tx.clearRect(0, 0, W, Hh); drawSlide(tx, W, Hh, sl, i + 1, n, { reel: 1, p: 0, noBg: 1, under: u }); x.globalAlpha = k; x.drawImage(tmp, 0, (1 - k) * 160); x.globalAlpha = 1;
      } else {
        drawSlide(x, W, Hh, sl, i, n, { reel: 1, p: lt / 1.6, under: u });
        if (tr) { tx.setTransform(1, 0, 0, 1, 0, 0); drawSlide(tx, W, Hh, sl, i + 1, n, { reel: 1, p: 0 }); x.globalAlpha = k; x.drawImage(tmp, 0, (1 - k) * 160); x.globalAlpha = 1; }
      }
      x.setTransform(1, 0, 0, 1, 0, 0); x.globalAlpha = 1;
      x.fillStyle = 'rgba(255,255,255,.14)'; x.fillRect(84, 60, W - 168, 6); x.fillStyle = C.gold; x.fillRect(84, 60, (W - 168) * Math.min(1, t / T), 6);
      const vf = new VideoFrame(c, { timestamp: Math.round(t * 1e6), duration: Math.round(1e6 / FPS) });
      ve.encode(vf, { keyFrame: f % (FPS * 2) === 0 }); vf.close();
    };
    if (media && media.type === 'video') {
      // stok video gerçek zamanlı oynatılır, her karesinin üstüne yazılar çizilir (yaklaşık video süresi kadar sürer)
      const v = await vid(media.url); u = { el: v };
      await new Promise((ok, no) => {
        let off = 0, last = -1, f = 0, done = false; const start = performance.now();
        const fin = () => { if (done) return; done = true; v.pause(); ok(); };
        const tick = () => { if (done) return; if (err) { done = true; v.pause(); return no(err); }
          const t = off + v.currentTime;
          if (t >= T) return fin();
          if (t > last + 1 / (FPS + 2)) { last = t; frame(t, f++); onProg && onProg(t / T); }
          if (performance.now() - start > (T + 40) * 1000) return fin();
          (v.requestVideoFrameCallback ? v.requestVideoFrameCallback(tick) : requestAnimationFrame(tick)); };
        v.onended = () => { off += v.duration || 0; v.currentTime = 0; v.play().catch(() => {}); };
        v.play().then(() => tick()).catch(no);
      });
    } else {
      for (let f = 0; f < N; f++) {
        if (err) throw err;
        frame(f / FPS, f);
        if (ve.encodeQueueSize > 6) await new Promise(r => setTimeout(r, 8));
        if (f % 15 === 0) { onProg && onProg(f / N); await new Promise(r => setTimeout(r, 0)); }
      }
    }
    await ve.flush(); ve.close();
    if (aac) { // sessiz ses izi (bazı oynatıcılar ses izi bekler)
      const ae = new AudioEncoder({ output: (ch, m) => muxer.addAudioChunk(ch, m), error: () => {} });
      ae.configure({ codec: 'mp4a.40.2', sampleRate: 48000, numberOfChannels: 2, bitrate: 96000 });
      const F = 1024, total = Math.ceil(T * 48000 / F);
      for (let k = 0; k < total; k++) { const ad = new AudioData({ format: 'f32-planar', sampleRate: 48000, numberOfFrames: F, numberOfChannels: 2, timestamp: Math.round(k * F * 1e6 / 48000), data: new Float32Array(F * 2) }); ae.encode(ad); ad.close(); }
      await ae.flush(); ae.close();
    }
    muxer.finalize(); onProg && onProg(1);
    return new Blob([muxer.target.buffer], { type: 'video/mp4' });
  }
  /* kapak karesi: video küçük resmi için */
  async function poster(design) { await loadFonts(); const c = canvas(1080, 1920); cover(c.getContext('2d'), 1080, 1920, (design.slaytlar || [])[0] || { baslik: '' }, { reel: 1, total: 1 }); return jpeg(c); }

  window.TASARIM = { loadFonts, images, reel, poster, videoSupport };
})();
