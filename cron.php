<?php
/**
 * Ajan vardiyası. Hosting cron'u:
 *   php /tam/yol/ai/cron.php sabah        (komut satırı)
 *   ya da  https://ofis.protezly.com/cron.php?token=CRON_TOKEN&vardiya=sabah
 * Aynı vardiyayı tekrar çalıştırmak güvenlidir: taslağı olan firmaya ikinci taslak yazılmaz.
 * Hiçbir şey göndermez, paylaşmaz, harcamaz: tüm dış işler Onay masasına taslak olarak düşer.
 */
declare(strict_types=1);
require __DIR__ . '/lib.php';

if (PHP_SAPI === 'cli') {
    $shift = $argv[1] ?? 'sabah';
} else {
    if (!hash_equals((string)$CFG['cron_token'], (string)($_GET['token'] ?? '')) || $CFG['cron_token'] === 'BURAYA-RASTGELE-UZUN-BIR-ANAHTAR-YAZ') { http_response_code(403); exit('yetkisiz'); }
    $shift = $_GET['vardiya'] ?? 'sabah';
    header('Content-Type: text/plain; charset=utf-8');
}
set_time_limit(0);
ignore_user_abort(true);

require_once __DIR__ . '/ajanlar.php';

/* ---------- bekleyen işler: Instagram anahtarı, yarım kalan paylaşımlar, Genel Müdür talimatları ---------- */
try { pxClean(); } catch (Throwable $e) {}
try { igRefresh(); } catch (Throwable $e) { out('Instagram anahtarı yenilenemedi: ' . $e->getMessage()); }
foreach (loadCol('drafts') as $id => $d) if (!empty($d['ig']['cid'])) {
    try { $r = igPublish((string)$id); out('Instagram: ' . (!empty($r['ok']) ? 'yayınlandı' : 'hâlâ hazırlanıyor')); } catch (Throwable $e) { out('Instagram: ' . $e->getMessage()); }
}
foreach (loadCol('orders') as $oid => $o) {
    $late = ($o['st'] ?? '') === 'çalışıyor' && time() - strtotime($o['start'] ?? 'now') > 1800;
    if ($late) orderSet((string)$oid, ['st' => 'bekliyor']);
    if (($o['st'] ?? '') === 'bekliyor' || $late) { try { runOrder((string)$oid); } catch (Throwable $e) { orderSet((string)$oid, ['st' => 'hata', 'note' => mb_substr($e->getMessage(), 0, 200)]); } }
}

/* ---------- iş listeleri ---------- */
$s = settings(); $t = today(); $L = allLeads(); $has = hasDraftMap();
$PR = ['A' => 0, 'B' => 1, 'C' => 2];
$used = [];
foreach ($L as $l) if ($l['stage'] !== 'Yeni' || isset($has[$l['id']])) { $k = ckey($l); if ($k) $used[$k] = 1; }
$fresh = array_values(array_filter($L, fn($l) => $l['stage'] === 'Yeni' && !isset($has[$l['id']]) && chanOf($l) && !isset($used[ckey($l)])));
usort($fresh, fn($a, $b) => ($PR[$a['p'] ?? ''] ?? 3) <=> ($PR[$b['p'] ?? ''] ?? 3) ?: ($b['s'] ?? 0) <=> ($a['s'] ?? 0) ?: ($b['y'] ?? 0) <=> ($a['y'] ?? 0));
$seen = []; $fresh = array_values(array_filter($fresh, function ($l) use (&$seen) { $k = ckey($l); if (!$k) return true; if (isset($seen[$k])) return false; return $seen[$k] = true; }));
$sentToday = count(array_filter($L, fn($l) => ($l['first'] ?? '') === $t && empty($l['sib'])));
$pend = count(array_filter(loadCol('drafts'), fn($d) => ($d['kind'] ?? '') === 'ilk'));
$room = max(0, min($s['limit'] - $sentToday, 2 * $s['limit'] - $pend));
$fu = [];
foreach ($L as $l) {
    if (!in_array($l['stage'], ['Mesaj atıldı', 'Demo gönderildi'], true) || empty($l['last']) || isset($has[$l['id']])) continue;
    $d = diffDays($l['last'], $t); $f = (int)($l['f'] ?? 0);
    $k = $f === 0 && $d >= 2 ? 'takip1' : ($f === 1 && $d >= 3 ? 'takip2' : ($f === 2 && $d >= 5 ? 'son' : null));
    if ($k) $fu[] = [$l, $k];
}

out("Vardiya: $shift · yeni firma hakkı $room · takip " . count($fu));
try {
    if ($shift === 'sabah') {
        // Zeynep: yaklaşım notları
        foreach (array_slice(array_filter($fresh, fn($l) => empty($l['qual'])), 0, 20) as $l) {
            $f = short($l['n']); alog('zeynep', "$f firmasını inceliyor", 'çalışıyor');
            $q = ask("Bu protez saç firmasını {$s['name']} (protez saç merkezleri için randevu, saç stoğu, bakım hatırlatma, kasa, şube yönetimi paneli) satışı için değerlendir. Türkçe, en fazla 2 kısa cümle: firmanın durumu ve ilk mesajda hangi özelliğin öne çıkarılması gerektiği. Sadece aşağıdaki verileri kullan, uydurma yok. Sadece notu yaz.\n\n" . firm($l));
            if ($q) { upd($l['id'], ['qual' => mb_substr(preg_replace('/\s+/u', ' ', $q), 0, 300)], 'Zeynep yaklaşım notu yazdı'); alog('zeynep', "$f: yaklaşım notu hazır"); }
        }
        alog('zeynep', '', 'vardiya bitti');
        // Selin: ilk mesajlar + demo
        $L = allLeads();
        foreach (array_slice($fresh, 0, $room) as $l) writeLeadDraft('selin', 'ilk', $L[$l['id']]);
        foreach ($L as $l) if ($l['stage'] === 'Cevap verdi' && !isset($has[$l['id']])) writeLeadDraft('selin', 'demo', $l);
        alog('selin', '', 'vardiya bitti');
        // Zeynep: günlük Instagram takip listesi (elle takip; hiçbir şey otomatik yapılmaz)
        $L = allLeads(); $dr = loadCol('drafts');
        $pendIg = []; $ilkL = [];
        foreach ($dr as $d) { if (($d['kind'] ?? '') === 'ig') $pendIg[$d['lead']] = 1; if (($d['kind'] ?? '') === 'ilk') $ilkL[$d['lead']] = 1; }
        $done = []; $byId = [];
        foreach ($L as $l) { $byId[$l['id']] = $l; if (!empty($l['fol'])) { $k = ckey($l); if ($k) $done[$k] = 1; } }
        foreach (array_keys($pendIg) as $id) if (isset($byId[$id])) { $k = ckey($byId[$id]); if ($k) $done[$k] = 1; }
        $folToday = count(array_filter($L, fn($l) => ($l['fol'] ?? '') === $t && empty($l['sib'])));
        $froom = max(0, min($s['limit'] - $folToday, $s['limit'] - count($pendIg)));
        $rank = fn($l) => isset($ilkL[$l['id']]) ? 0 : ($l['stage'] === 'Yeni' ? 1 : 2);
        $C = array_values(array_filter($L, fn($l) => igUser($l['ig'] ?? '') !== '' && empty($l['fol']) && !in_array($l['stage'], ['Ret', 'Kaybedildi', 'Müşteri'], true) && !isset($done[ckey($l)])));
        usort($C, fn($a, $b) => $rank($a) <=> $rank($b) ?: ($PR[$a['p'] ?? ''] ?? 3) <=> ($PR[$b['p'] ?? ''] ?? 3) ?: ($b['s'] ?? 0) <=> ($a['s'] ?? 0) ?: ($b['y'] ?? 0) <=> ($a['y'] ?? 0));
        $CM = ['Emeğinize sağlık, çok doğal bir sonuç 👏', 'Çok temiz bir uygulama olmuş, tebrikler 👏', 'Önü ve sonu arasındaki fark harika 👌', 'Ellerinize sağlık, çok doğal duruyor 👏', 'Harika iş çıkarmışsınız, kolay gelsin 🙌'];
        $seenK = []; $nf = 0;
        foreach ($C as $l) {
            if ($nf >= $froom) break;
            $k = ckey($l); if (isset($seenK[$k])) continue; $seenK[$k] = 1;
            $cm = $CM[array_sum(array_map('ord', str_split($l['id']))) % count($CM)];
            draft(['emp' => 'zeynep', 'kind' => 'ig', 'lead' => $l['id'], 'ch' => 'Instagram', 'cm' => $cm, 'status' => 'hazir',
                'text' => "1. Profili aç ve takip et.\n2. Son 2-3 paylaşımı beğen.\n3. Uygun bir önce/sonra paylaşımı varsa kısa bir yorum bırak:\n“{$cm}”\n\nDM atma: ilk mesaj Selin'in taslağıyla, takipten sonra ayrı gider."]);
            $nf++;
        }
        alog('zeynep', $nf ? "Instagram takip listesine $nf firma ekledi" : 'Takip listesi dolu, yeni firma eklemedi.', 'vardiya bitti');
        // Burak: kurulum / ödeme
        foreach ($L as $l) {
            if (isset($has[$l['id']])) continue;
            if ($l['stage'] === 'Deneme açıldı' && empty($l['kur'])) writeLeadDraft('burak', 'kurulum', $l);
            if ($l['stage'] === 'Teklif / Havale bekleniyor' && empty($l['tek'])) writeLeadDraft('burak', 'teklif', $l);
        }
        alog('burak', '', 'vardiya bitti');
        // Deniz: sıradaki paylaşım
        $posts = loadCol('posts');
        $waiting = count(array_filter(loadCol('drafts'), fn($d) => ($d['kind'] ?? '') === 'post'));
        if ($waiting < 3) foreach (POSTS as [$pid, $title, $fmt]) {
            if (($posts[$pid]['st'] ?? '') === 'Paylaşıldı' || isset($has[$pid])) continue;
            alog('deniz', "\"$title\" metnine başladı", 'çalışıyor');
            $flow = $fmt === 'Reels' ? 'Önce 3-5 satırlık çekim akışı (sahne sahne), sonra açıklama metni.' : ($fmt === 'Karusel' ? 'Önce kart kart metinler (en fazla 6 kart), sonra açıklama metni.' : '');
            $text = ask("Türkçe bir Instagram $fmt metni yaz. Ürün: {$s['name']}, saç protezi firmaları için takip paneli (müşteri kartı, montaj ve bakım hatırlatma, senet/tahsilat, kasa, stok, online randevu, personel primi, raporlar). 14 gün ücretsiz deneme, kurulum desteği. Konu: \"$title\". Hedef: protez saç merkezi sahipleri. $flow Sonda \"DM'den DEMO yazın\" çağrısı ve 4-6 Türkçe hashtag. Gerçek müşteri, rakam ya da yorum uydurma. Sadece metni yaz.");
            if ($text) { draft(['emp' => 'deniz', 'kind' => 'post', 'ref' => $pid, 'title' => $title, 'ch' => 'Instagram', 'text' => $text, 'design' => postDesign($text, $title, $fmt)]); alog('deniz', "\"$title\" metni masana bıraktı"); }
            break;
        }
        alog('deniz', '', 'vardiya bitti');
        // Kaan: rapor
        $ads = array_values(loadCol('ads'));
        if (!$ads) alog('kaan', 'Rapor satırı yok, kampanyalar hesap açılmayı bekliyor.', 'vardiya bitti');
        else { $x = ask("Meta reklam haftalık verilerini Türkçe, 3-4 kısa maddeyle değerlendir: mesaj başı maliyet, en iyi ve en kötü kampanya, kural \"3 gün mesaj yoksa kapat\". Para harcama ya da kampanya açma önerisi verirsen onay gerektiğini belirt.\nSatırlar: " . json_encode($ads, JSON_UNESCAPED_UNICODE)); alog('kaan', mb_substr(strtok($x ?: 'Raporu inceledi.', "\n"), 0, 160), 'vardiya bitti'); }
    }
    // Mert: takip (sabah ve akşam)
    foreach ($fu as [$l, $k]) writeLeadDraft('mert', $k, $l);
    alog('mert', $fu ? '' : 'Hatırlatma zamanı gelen firma yok.', 'vardiya bitti');
    // Ece: brif
    $L = allLeads(); $dr = loadCol('drafts'); $stages = [];
    foreach (STAGES as $st) $stages[$st] = count(array_filter($L, fn($l) => $l['stage'] === $st));
    $facts = ['vardiya' => $shift, 'onayBekleyen' => count(array_filter($dr, fn($d) => ($d['status'] ?? '') === 'onay')), 'asamalar' => $stages, 'toplamFirma' => count($L), 'bugunGonderilenIlkMesaj' => $sentToday];
    alog('ece', 'Brif yazıyor', 'çalışıyor');
    $text = ask("Sen Ece, küçük bir satış ofisinin müdürüsün. Anıl'a Türkçe, samimi, 5-7 numaralı kısa maddeden oluşan bir " . ($shift === 'sabah' ? 'sabah brifi' : 'gün sonu özeti') . " yaz: masada ne var, ne yapmalı, dikkat edilecekler. Sadece bu rakamları kullan, uydurma yok. Kural: hiçbir şey otomatik gönderilmez, günde en fazla {$s['limit']} yeni firmaya yazılır.\n" . json_encode($facts, JSON_UNESCAPED_UNICODE));
    if ($text) putDoc('brief', 'main', ['date' => nowStr(), 'text' => $text]);
    alog('ece', 'Brifi güncelledi', 'vardiya bitti');
} catch (Throwable $e) {
    out('DURDU: ' . $e->getMessage());
    foreach (['zeynep','selin','mert','burak','deniz','kaan','ece'] as $a) alog($a, '', 'vardiya bitti');
    alog('ece', 'Vardiya yarıda kaldı: ' . mb_substr($e->getMessage(), 0, 120));
}
out('Bitti.');
