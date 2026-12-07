<?php
/** Ajanların ortak işleri: cron.php ve api.php (talimatlar) kullanır. */
declare(strict_types=1);
require_once __DIR__ . '/lib.php';

const STAGES = ['Yeni','Mesaj atıldı','Cevap verdi','Demo gönderildi','Görüşme yapıldı','Deneme açıldı','Teklif / Havale bekleniyor','Müşteri','Kaybedildi','Ret'];
const ACTIVE = ['Cevap verdi','Görüşme yapıldı','Deneme açıldı','Teklif / Havale bekleniyor'];
const KIND = ['ilk'=>'İlk mesaj','demo'=>'Demo mesajı','fiyat'=>'Fiyat cevabı','kurulum'=>'Kurulum mesajı','teklif'=>'Ödeme bilgisi','takip1'=>'Hatırlatma 1','takip2'=>'Hatırlatma 2','son'=>'Son mesaj','post'=>'Paylaşım metni','ig'=>'Instagram takip','gorev'=>'Görev çıktısı','destek'=>'Canlı destek'];
const POSTS = [['p1','Tanışma: Neden bu paneli yaptık','Reels'],['p2','Dashboard turu','Reels'],['p3','Bakım hatırlatma','Reels'],['p4','Montaj kartı nasıl tutulur','Reels'],['p5','Senet ve tahsilat takibi','Karusel'],['p6','Excel mi panel mi?','Karusel'],['p7','Online randevu sayfası','Reels'],['p8','Stok ve saç kalemi takibi','Reels'],['p9','Sık sorulanlar: veri güvenli mi, telefondan girilir mi, kurulum ne kadar sürer','Karusel'],['p10','Personel primi ve raporlar','Reels'],['p11','İlk kullanıcı yorumu (izinle)','Gönderi'],['p12','Kurucu müşteri teklifi','Gönderi']];

function out(string $s): void { if (defined('OFIS_QUIET')) return; echo date('H:i') . ' ' . $s . "\n"; @flush(); }
function nowStr(): string { return date('Y-m-d H:i'); }
function today(): string { return date('Y-m-d'); }
function addDays(string $d, int $n): string { return date('Y-m-d', strtotime("$d +$n day")); }
function diffDays(string $a, string $b): int { return (int)round((strtotime($b) - strtotime($a)) / 86400); }
function settings(): array { $s = loadCol('settings')['main'] ?? []; return $s + ['name'=>'Protezly','limit'=>20,'phone'=>'0530 450 96 64','prices'=>'Aylık 3.000 TL · 3 aylık 6.000 TL · 6 aylık 10.000 TL · 12 aylık 16.000 TL']; }
function short(string $n): string { return mb_substr(trim(preg_split('/ [-–|] | Protez Saç ve /u', $n)[0]), 0, 48); }
function igUser($h): string { return preg_replace('/[^\w.]/u', '', ltrim((string)$h, '@')); }
function trLower(string $s): string { return mb_strtolower(str_replace(['İ', 'I'], ['i', 'ı'], $s)); }
function ckey(array $l): string { return mb_strtolower(igUser($l['ig'] ?? '')) ?: mb_strtolower((string)($l['mail'] ?? '')); }
function chanOf(array $l): string { if (!empty($l['ig'])) return 'Instagram DM'; if (!empty($l['mail'])) return 'E-posta'; return ''; }
function loc(string $w): string {
    preg_match_all('/[aeıioöuüAEIİOÖUÜ]/u', $w, $m); $v = trLower(end($m[0]) ?: 'e');
    $back = in_array($v, ['a','ı','o','u'], true); $hard = (bool)preg_match('/[fstkçşhp]$/iu', $w);
    return $w . "'" . ($hard ? 't' : 'd') . ($back ? 'a' : 'e') . 'ki';
}
function allLeads(): array {
    $base = json_decode((string)file_get_contents(dataPath('leads-base')), true) ?: [];
    $over = loadCol('leads'); $out = [];
    foreach ($base as $b) $out[$b['id']] = $b;
    foreach ($over as $id => $o) $out[$id] = array_merge($out[$id] ?? [], $o, ['id' => $id]);
    foreach ($out as $id => $l) $out[$id] = $l + ['stage' => 'Yeni', 'f' => 0, 'hist' => []];
    return array_filter($out, fn($l) => !empty($l['n']));
}
function upd(string $id, array $patch, string $note = ''): void {
    mutate('leads', function (array $d) use ($id, $patch, $note) {
        $cur = $d[$id] ?? [];
        $hist = array_slice($cur['hist'] ?? [], -24);
        if ($note) $hist[] = ['t' => today(), 'x' => $note];
        $d[$id] = array_merge($cur, $patch, ['hist' => $hist]);
        return $d;
    });
}
function alog(string $emp, string $x, ?string $status = null): void {
    mutate('agents', function (array $d) use ($emp, $x, $status) {
        $a = $d[$emp] ?? [];
        $log = $a['log'] ?? [];
        if ($x !== '') $log[] = ['t' => nowStr(), 'x' => $x];
        $a['log'] = array_slice($log, -30);
        $a['last'] = nowStr();
        if ($status) $a['status'] = $status;
        $d[$emp] = $a; return $d;
    });
    if ($x !== '') out("[$emp] $x");
}
function draft(array $d): void { putDoc('drafts', 'c' . base_convert((string)(int)(microtime(true) * 1000), 10, 36) . bin2hex(random_bytes(2)), $d + ['status' => 'onay', 'at' => today(), 'src' => 'ajan']); }
function hasDraftMap(): array { $m = []; foreach (loadCol('drafts') as $d) { if (!empty($d['lead']) && ($d['kind'] ?? '') !== 'ig') $m[$d['lead']] = 1; if (!empty($d['ref'])) $m[$d['ref']] = 1; } return $m; }
function firm(array $l): string {
    return "Firma: {$l['n']}\nŞehir: " . ($l['il'] ?? '') . ' / ' . ($l['ilce'] ?? '') . "\nGoogle: " . ($l['g'] ?? '-') . ' puan, ' . ($l['y'] ?? 0) . " yorum\nBüyüklük: " . ($l['b'] ?? '') . "\nKategori: " . ($l['kat'] ?? '') . (!empty($l['qual']) ? "\nAraştırma notu: {$l['qual']}" : '');
}
function tpl(string $kind, array $l, string $ch): array {
    $s = settings(); $f = short($l['n']); $il = $l['ilce'] ?? ($l['il'] ?? '');
    $hi = ['Merhaba','Merhabalar','İyi günler'][array_sum(array_map('ord', str_split($l['id']))) % 3];
    switch ($kind) {
        case 'ilk':
            if ($ch === 'E-posta') return ['subj' => 'Tanıtım: Protez saç merkezleri için randevu, saç stoğu ve kasa paneli',
                'text' => "$hi $f ekibi,\n\nBen Anıl, protez saç ve saç tasarım merkezleri için {$s['name']} adında bir yönetim paneli geliştiriyorum. Google'da " . loc($il) . " merkezinizi ve yorumlarınızı gördüm, bu yüzden size yazıyorum.\n\nPanel, protez saç işinin günlük takibini tek ekranda topluyor:\n- Saç stoğu: protez, peruk, topper ve kaynak saç; renk, taban, ölçü, sipariş ve kapora takibi\n- Bakım takvimi: her müşterinin protez bakım zamanı gelince hatırlatma\n- Online randevu: müşteri boş saati kendisi seçer, koltuk ve personel çakışması olmaz\n- Kasa, prim ve raporlar: gün sonu kapanış, personel primi, mali müşavire Excel çıktısı\n\nCanlı demoyu buradan inceleyebilirsiniz: anilcanbay.com/Takip-yonetim\n\nUygun olursanız 15 dakikalık bir görüntülü görüşmede kendi işleyişinize göre gösterebilirim. Bu e-postaya \"uygun\" yazmanız yeterli.\n\nİyi çalışmalar,\nAnıl Canbay\n{$s['name']} · {$s['phone']}\n\n---\nBu e-posta işletmenizin herkese açık iletişim adresine bir kereliğine gönderilmiştir. Bir daha almak istemiyorsanız \"RET\" yazarak yanıtlamanız yeterlidir, adresiniz 3 iş günü içinde listemizden çıkarılır."];
            return ['text' => "$hi $f ekibi, kolay gelsin 🙏 Ben Anıl. Protez saç merkezleri için randevu, saç stoğu (protez/peruk/kaynak saç), bakım hatırlatma ve kasa takibini tek yerde toplayan bir panel geliştirdim. Kısa bir demo göndermemi ister misiniz? İlgilenmezseniz sorun değil, \"hayır\" yazmanız yeterli, tekrar yazmam."];
        case 'demo': return ['subj' => 'Demo bilgileri', 'text' => 'Harika! Demo: anilcanbay.com/Takip-yonetim (kullanıcı: [demo kullanıcı] / şifre: [demo şifre]). Kısa video: [video linki]. En çok "bakım hatırlatma" ve "montaj kartı" ekranlarına bakmanızı öneririm. 15 dakikalık görüntülü bir tanıtım için hangi gün uygun olur?'];
        case 'kurulum': return ['subj' => 'Deneme hesabınız hazır', 'text' => 'Deneme hesabınız hazır 🎉 Giriş: [panel linki] (kullanıcı: [kullanıcı adı] / şifre: [şifre]). İlk adım olarak müşteri listenizi Excel olarak gönderirseniz panele biz aktaralım. Ekibinize 20 dakikalık kısa bir eğitim için hangi gün uygun? Takıldığınız her şeyi buradan yazabilirsiniz.'];
        case 'teklif': return ['subj' => 'Ödeme bilgileri', 'text' => 'Seçtiğiniz paket için havale/EFT bilgileri: [IBAN] · [Alıcı adı]. Açıklamaya firma adınızı yazmanız yeterli. Ödeme sonrası hesabınızı hemen tam sürüme geçiriyorum. Paketler: ' . str_replace(' · ', ', ', $s['prices']) . '.'];
        case 'takip1': return ['subj' => 'Kısa hatırlatma', 'text' => 'Merhaba, demoya bakma fırsatınız oldu mu? Sorunuz olursa buradayım 🙂'];
        case 'takip2': return ['subj' => 'Verilerinizi biz aktaralım', 'text' => 'Firmanızdaki mevcut verileri (Excel/defter) panele ben aktarabilirim, böylece hiç vakit kaybetmeden başlarsınız. Kısa bir görüşme ister misiniz?'];
        default: return ['subj' => 'Son mesajım', 'text' => 'Sizi daha fazla meşgul etmeyeyim. İleride ihtiyaç olursa buradan bana ulaşabilirsiniz. İyi çalışmalar!'];
    }
}
function writeLeadDraft(string $emp, string $kind, array $l): void {
    $ch = $l['ch'] ?? '' ?: chanOf($l); $f = short($l['n']); $t = tpl($kind, $l, $ch); $s = settings();
    alog($emp, "$f için " . trLower(KIND[$kind]) . ' yazmaya başladı', 'çalışıyor');
    if ($kind === 'ilk' && $ch === 'Instagram DM') {
        $text = ask("Bir protez saç firmasına Instagram DM ile gidecek ilk mesajı yaz.\nKurallar: Türkçe, 3-5 cümle, samimi ve kısa. \"Ben Anıl\" diye tanıt. {$s['name']} panelinin ne yaptığını tek cümlede söyle (randevu, saç stoğu protez/peruk/kaynak saç, bakım hatırlatma, kasa). Firmaya özel tek bir gözlem ekle ama SADECE aşağıdaki verilerden (puan, yorum sayısı, şube, ilçe, kategori, araştırma notu); uydurma yok. Link yok. Kısa demo teklif et. Son cümle aynen: İlgilenmezseniz sorun değil, \"hayır\" yazmanız yeterli, tekrar yazmam.\nSadece mesaj metnini yaz.\n\n" . firm($l) . "\n\nÖrnek ton:\n{$t['text']}") ?: $t['text'];
    } elseif ($kind === 'ilk') {
        $op = ask("Bu protez saç firmasına gidecek tanıtım e-postası için 1 cümlelik kişisel bir ek cümle yaz. Sadece aşağıdaki verileri kullan, övgüyü abartma, uydurma yok. Sadece cümleyi yaz.\n\n" . firm($l));
        $ps = explode("\n\n", $t['text']); if ($op) $ps[1] .= ' ' . preg_replace('/\s+/u', ' ', $op); $text = implode("\n\n", $ps);
    } else {
        $text = ask("Aşağıdaki $ch mesajını bu firmaya göre çok hafif kişiselleştir. Anlamı, kısalığı ve köşeli parantezli alanları koru, yeni bilgi ya da rakam ekleme. Sadece metni yaz.\n\n" . firm($l) . "\n\nMesaj:\n{$t['text']}") ?: $t['text'];
    }
    draft(['emp' => $emp, 'kind' => $kind, 'lead' => $l['id'], 'ch' => $ch, 'subj' => $t['subj'] ?? '', 'text' => $text]);
    alog($emp, "$f: " . trLower(KIND[$kind]) . ' taslağı masana bıraktı');
}


/* ---------- Genel Müdür talimatı: Ece planlar, ajanlara dağıtır ---------- */
const NAMES = ['ece'=>'Ece','zeynep'=>'Zeynep','selin'=>'Selin','mert'=>'Mert','burak'=>'Burak','deniz'=>'Deniz','kaan'=>'Kaan'];
function productFacts(): string {
    $s = settings();
    return "Ürün: {$s['name']}, protez saç / saç tasarım merkezleri için yönetim paneli (müşteri kartı, montaj ve bakım hatırlatma, saç stoğu protez/peruk/kaynak saç, senet/tahsilat, kasa, online randevu, personel primi, raporlar, şube yönetimi). Fiyatlar: {$s['prices']}. 14 gün ücretsiz deneme, kart gerekmez, kurulum desteği var. Demo: anilcanbay.com/Takip-yonetim. Telefon: {$s['phone']}. İndirim, özel yazılım, iade ya da entegrasyon sözü verme; gerçek müşteri, rakam ya da yorum uydurma.";
}
function orderSet(string $oid, array $patch): void {
    mutate('orders', function (array $d) use ($oid, $patch) { if (isset($d[$oid])) $d[$oid] = $patch + $d[$oid]; return $d; });
}
function runOrder(string $oid): void {
    $o = loadCol('orders')[$oid] ?? null;
    if (!$o || ($o['st'] ?? '') !== 'bekliyor') return;
    orderSet($oid, ['st' => 'çalışıyor', 'start' => nowStr()]);
    $text = (string)$o['text'];
    alog('ece', 'Genel Müdür talimatı aldı: "' . mb_substr($text, 0, 90) . (mb_strlen($text) > 90 ? '…' : '') . '"', 'çalışıyor');
    $L = allLeads(); $has = hasDraftMap(); $s = settings();
    $iller = array_values(array_unique(array_filter(array_map(fn($l) => $l['il'] ?? '', $L))));
    $freshN = count(array_filter($L, fn($l) => $l['stage'] === 'Yeni' && !isset($has[$l['id']]) && chanOf($l)));
    $plan = ask("Sen Ece, Protezly sanal satış ofisinin müdürüsün. Genel Müdür Anıl şu talimatı verdi:\n\"$text\"\n\nEkibin:\n- deniz (sosyal medya): Instagram paylaşım metni yazar. tur=paylasim\n- selin (satış): yeni firmalara ilk mesaj taslağı yazar. tur=ilk_mesaj (il=şehir filtresi isteğe bağlı, adet en fazla 10). Şu an yazılmamış yeni firma sayısı: $freshN. Şehirler: " . implode(', ', array_slice($iller, 0, 40)) . "\n- mert (takip): vadesi gelen hatırlatma mesajlarını yazar. tur=takip\n- zeynep (araştırma), burak (kurulum/teknik), kaan (reklam/analiz), deniz, selin, mert, ece: herhangi bir metin işi (e-posta taslağı, plan, liste, fikir, rapor, senaryo). tur=metin\n\nKurallar: hiçbir şey otomatik gönderilmez, her çıktı Anıl'ın onay masasına gider. En fazla 5 görev. Talimatı en uygun ajanlara böl.\nSadece şu JSON'u yaz, başka hiçbir şey yazma:\n{\"ozet\":\"Anıl'a 1 cümle\",\"gorevler\":[{\"ajan\":\"deniz\",\"tur\":\"paylasim\",\"baslik\":\"kısa başlık\",\"detay\":\"ajana ne yapacağını anlatan 1-3 cümle\",\"il\":\"\",\"adet\":0}]}", null, ['maxTokens' => 1500]);
    $j = null;
    if (preg_match('/\{.*\}/su', $plan, $m)) $j = json_decode($m[0], true);
    $tasks = is_array($j['gorevler'] ?? null) ? array_slice($j['gorevler'], 0, 5) : [];
    if (!$tasks) $tasks = [['ajan' => 'ece', 'tur' => 'metin', 'baslik' => mb_substr($text, 0, 60), 'detay' => $text]];
    $ozet = trim((string)($j['ozet'] ?? ''));
    $made = 0;
    foreach ($tasks as $g) {
        $a = strtolower((string)($g['ajan'] ?? 'ece')); if (!isset(NAMES[$a])) $a = 'ece';
        $tur = (string)($g['tur'] ?? 'metin'); $bas = trim((string)($g['baslik'] ?? '')) ?: 'Görev'; $det = trim((string)($g['detay'] ?? '')) ?: $text;
        if ($tur === 'paylasim') $a = 'deniz'; elseif ($tur === 'ilk_mesaj') $a = 'selin'; elseif ($tur === 'takip') $a = 'mert';
        alog('ece', 'Görev verdi: ' . NAMES[$a] . ' — ' . mb_substr($bas, 0, 70));
        try {
            if ($tur === 'paylasim') {
                alog('deniz', "\"$bas\" paylaşımına başladı", 'çalışıyor');
                $t = ask("Türkçe bir Instagram paylaşım metni yaz. " . productFacts() . "\nKonu: \"$bas\". Görev: $det\nAnıl'ın talimatı: \"$text\"\nHedef: protez saç merkezi sahipleri. Önce 'Görsel:' satırında görsel/video önerisi, sonra 'Açıklama:' satırından itibaren paylaşım açıklaması. Sonda \"DM'den DEMO yazın\" çağrısı ve 4-6 Türkçe hashtag. Sadece metni yaz.");
                if ($t) { draft(['emp' => 'deniz', 'kind' => 'post', 'ref' => 'o' . substr(md5($oid . $bas), 0, 8), 'title' => $bas, 'ch' => 'Instagram', 'text' => $t, 'order' => $oid, 'design' => postDesign($t, $bas, '')]); alog('deniz', "\"$bas\" metnini masana bıraktı"); $made++; }
            } elseif ($tur === 'ilk_mesaj') {
                $il = trLower(trim((string)($g['il'] ?? ''))); $n = max(1, min(10, (int)($g['adet'] ?? 5)));
                $pend = count(array_filter(loadCol('drafts'), fn($d) => ($d['kind'] ?? '') === 'ilk'));
                $n = min($n, max(0, 2 * $s['limit'] - $pend));
                $used = []; foreach ($L as $l) if ($l['stage'] !== 'Yeni' || isset($has[$l['id']])) { $k = ckey($l); if ($k) $used[$k] = 1; }
                $PR = ['A' => 0, 'B' => 1, 'C' => 2];
                $F = array_values(array_filter($L, fn($l) => $l['stage'] === 'Yeni' && !isset($has[$l['id']]) && chanOf($l) && !isset($used[ckey($l)]) && ($il === '' || str_contains(trLower(($l['il'] ?? '') . ' ' . ($l['ilce'] ?? '')), $il))));
                usort($F, fn($x, $y) => ($PR[$x['p'] ?? ''] ?? 3) <=> ($PR[$y['p'] ?? ''] ?? 3) ?: ($y['s'] ?? 0) <=> ($x['s'] ?? 0));
                $seen = []; $c = 0;
                foreach ($F as $l) { if ($c >= $n) break; $k = ckey($l); if ($k && isset($seen[$k])) continue; $seen[$k] = 1; writeLeadDraft('selin', 'ilk', $l); $has[$l['id']] = 1; $c++; }
                if (!$c) alog('selin', $n < 1 ? "Onay masasında zaten $pend ilk mesaj bekliyor; önce onları gönder, sonra yenilerini yazarım" : 'Bu talimat için uygun yeni firma bulamadı' . ($il ? " ($il)" : '')); else $made += $c;
            } elseif ($tur === 'takip') {
                $c = 0; $t0 = today();
                foreach ($L as $l) {
                    if ($c >= 10) break;
                    if (!in_array($l['stage'], ['Mesaj atıldı', 'Demo gönderildi'], true) || empty($l['last']) || isset($has[$l['id']])) continue;
                    $d = diffDays($l['last'], $t0); $f = (int)($l['f'] ?? 0);
                    $k = $f === 0 && $d >= 2 ? 'takip1' : ($f === 1 && $d >= 3 ? 'takip2' : ($f === 2 && $d >= 5 ? 'son' : null));
                    if ($k) { writeLeadDraft('mert', $k, $l); $has[$l['id']] = 1; $c++; }
                }
                if (!$c) alog('mert', 'Şu an vadesi gelen hatırlatma yok'); else $made += $c;
            } else {
                alog($a, "\"$bas\" üzerinde çalışıyor", 'çalışıyor');
                $t = ask("Sen " . NAMES[$a] . ", Protezly sanal satış ofisinde çalışıyorsun. Genel Müdür Anıl'ın talimatı: \"$text\"\nMüdür Ece sana şu görevi verdi: \"$bas\" — $det\n" . productFacts() . "\nTürkçe, net ve kullanıma hazır yaz. Bir mesaj ya da e-posta ise gönderilmeye hazır metin olsun ama gönderme kararı Anıl'ın. Sadece çıktıyı yaz.", null, ['maxTokens' => 2500]);
                if ($t) { draft(['emp' => $a, 'kind' => 'gorev', 'title' => $bas, 'ch' => 'Görev', 'text' => $t, 'order' => $oid]); alog($a, "\"$bas\" çıktısını masana bıraktı"); $made++; }
            }
        } catch (Throwable $e) { alog($a, 'Görevi tamamlayamadı: ' . mb_substr($e->getMessage(), 0, 120)); }
        alog($a, '', 'vardiya bitti');
    }
    orderSet($oid, ['st' => 'bitti', 'end' => nowStr(), 'ozet' => mb_substr($ozet, 0, 300), 'n' => $made, 'tasks' => array_map(fn($g) => ['a' => strtolower((string)($g['ajan'] ?? 'ece')), 'b' => mb_substr((string)($g['baslik'] ?? ''), 0, 80)], $tasks)]);
    alog('ece', "Talimat tamamlandı: $made iş Onay masanda", 'vardiya bitti');
}


/* ---------- Paylaşım tasarımı: Deniz metinden slayt yazıları çıkarır, ofis görsel/video üretir ---------- */
const ICONS = ['takvim', 'stok', 'kasa', 'bildirim', 'rapor', 'musteri', 'kalkan', 'telefon', 'sube', 'prim'];
function postDesign(string $text, string $title, string $fmt = ''): ?array {
    $f = ['reels' => 'reels', 'karusel' => 'karusel', 'gönderi' => 'gorsel', 'gorsel' => 'gorsel'][trLower($fmt)] ?? '';
    try {
        $r = ask("Aşağıdaki Instagram paylaşım metninden markalı tasarım (Protezly: lacivert-altın) için slayt yazıları çıkar.\nKonu: \"$title\"\n" . ($f ? "Format: $f\n" : "Formatı sen seç: reels (kısa animasyonlu video), karusel (kaydırmalı görseller) ya da gorsel (tek görsel).\n") .
            "Kurallar: Türkçe. 3-5 slayt (format gorsel ise 1 slayt, alt alanında 2-3 kısa madde ' · ' ile ayrılmış). İlk slayt kapak: dikkat çekici soru ya da iddia, baslik en fazla 42 karakter, alt en fazla 70 karakter. Sonraki slaytlar birer fayda: baslik en fazla 34 karakter, alt en fazla 90 karakter. Kapanış/CTA slaydını yazma, sistem ekler. ikon şunlardan biri: " . implode(', ', ICONS) . ". Uydurma rakam, müşteri, yorum ya da indirim yok (indirim ancak metinde açıkça varsa). Ayrıca arka plan stok videosu/fotoğrafı için Pexels'te aranacak 2-3 kelimelik İngilizce arama yaz (ör. hair salon, barber haircut, hairdresser styling); insan yüzü yakın planı yerine salon ve saç odaklı seç.\n" .
            "Sadece şu JSON'u yaz:\n{\"format\":\"reels\",\"arama\":\"hair salon\",\"slaytlar\":[{\"baslik\":\"...\",\"alt\":\"...\",\"ikon\":\"takvim\"}]}\n\nMetin:\n" . mb_substr($text, 0, 3000), null, ['maxTokens' => 1200]);
    } catch (Throwable $e) { return null; }
    if (!preg_match('/\{.*\}/su', $r, $m)) return null;
    $j = json_decode($m[0], true); if (!is_array($j['slaytlar'] ?? null)) return null;
    $sl = [];
    foreach (array_slice($j['slaytlar'], 0, 5) as $x) {
        $b = trim(mb_substr((string)($x['baslik'] ?? ''), 0, 60)); if ($b === '') continue;
        $ic = (string)($x['ikon'] ?? ''); if (!in_array($ic, ICONS, true)) $ic = ICONS[count($sl) % count(ICONS)];
        $sl[] = ['baslik' => $b, 'alt' => trim(mb_substr((string)($x['alt'] ?? ''), 0, 140)), 'ikon' => $ic];
    }
    if (!$sl) return null;
    $fo = $f ?: (in_array($j['format'] ?? '', ['reels', 'karusel', 'gorsel'], true) ? $j['format'] : 'karusel');
    if ($fo === 'gorsel') $sl = array_slice($sl, 0, 1);
    $ar = trim(preg_replace('/[^a-zA-Z ]/', '', (string)($j['arama'] ?? ''))) ?: 'hair salon';
    return ['format' => $fo, 'slaytlar' => $sl, 'arama' => mb_substr($ar, 0, 60), 'v' => time()];
}
