<?php
/**
 * Otomatik güncelleme. Ofis, GitHub'daki gizli depodan son sürümü indirir ve dosyaları yeniler.
 * config.php, data/, medya/ (yüklenen görseller) ve vendor/ asla değiştirilmez.
 * Hosting cron'u (her 15 dakikada bir):  https://ofis.protezly.com/guncelle.php?token=CRON_TOKEN
 * Ya da Ayarlar > Otomatik güncelleme > "Şimdi kontrol et".
 */
declare(strict_types=1);
require_once __DIR__ . '/lib.php';

const GHAPI = 'https://api.github.com';
function updGh(string $url, string $tok, ?string $saveTo = null): array
{
    $ch = curl_init($url);
    $h = ['Accept: application/vnd.github+json', 'User-Agent: protezly-ofis-guncelleyici', 'X-GitHub-Api-Version: 2022-11-28'];
    if ($tok !== '') $h[] = 'Authorization: Bearer ' . $tok;
    $opt = [CURLOPT_HTTPHEADER => $h, CURLOPT_FOLLOWLOCATION => true, CURLOPT_TIMEOUT => 120, CURLOPT_CONNECTTIMEOUT => 15];
    $fp = null;
    if ($saveTo) { $fp = fopen($saveTo, 'wb'); $opt[CURLOPT_FILE] = $fp; } else $opt[CURLOPT_RETURNTRANSFER] = true;
    curl_setopt_array($ch, $opt);
    $raw = curl_exec($ch); $code = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE); $err = curl_error($ch); curl_close($ch);
    if ($fp) fclose($fp);
    if ($code === 401 || $code === 403) throw new RuntimeException('GitHub anahtarı geçersiz ya da bu depoya izni yok.');
    if ($code === 404) throw new RuntimeException('Depo bulunamadı (adı doğru mu, anahtarın bu depoya izni var mı?).');
    if ($raw === false || $code >= 400) throw new RuntimeException('GitHub\'a ulaşılamadı' . ($err ? ": $err" : " (HTTP $code)"));
    return $saveTo ? [] : (json_decode((string)$raw, true) ?: []);
}

/** Yeni sürüm varsa kurar. ['durum' => 'guncel'|'kuruldu', 'surum' => sha, 'dosya' => n] */
function updRun(bool $force = false): array
{
    $c = loadCol('guncelleme');
    $repo = (string)($c['repo'] ?? ''); $tok = (string)($c['token'] ?? ''); $br = (string)($c['branch'] ?? 'main');
    if (!preg_match('#^[\w.-]+/[\w.-]+$#', $repo)) throw new RuntimeException('Otomatik güncelleme ayarlı değil (Ayarlar > Otomatik güncelleme).');
    if (!class_exists('ZipArchive')) throw new RuntimeException('Sunucuda PHP zip eklentisi kapalı (hPanel > PHP ayarları > zip).');
    $sha = (string)(updGh(GHAPI . "/repos/$repo/commits/" . rawurlencode($br), $tok)['sha'] ?? '');
    if (!$sha) throw new RuntimeException('Son sürüm okunamadı.');
    if (!$force && $sha === ($c['sha'] ?? '')) { mutate('guncelleme', fn($d) => ['kontrol' => date('Y-m-d H:i')] + $d); return ['durum' => 'guncel', 'surum' => substr($sha, 0, 7)]; }
    $tmp = __DIR__ . '/data/guncelleme-' . bin2hex(random_bytes(4)) . '.zip';
    try {
        updGh(GHAPI . "/repos/$repo/zipball/$sha", $tok, $tmp);
        $z = new ZipArchive();
        if ($z->open($tmp) !== true) throw new RuntimeException('İndirilen paket açılamadı.');
        $files = [];
        for ($i = 0; $i < $z->numFiles; $i++) {
            $n = (string)$z->getNameIndex($i);
            $rel = preg_replace('#^[^/]+/#', '', $n); // GitHub üst klasörünü at
            if ($rel === '' || str_ends_with($rel, '/')) continue;
            if (str_contains($rel, '..') || str_starts_with($rel, '/') || str_contains($rel, '\\')) continue;
            // Asla dokunulmayanlar
            if ($rel === 'config.php' || preg_match('#^(data|vendor|\.git|\.github)/#', $rel)) continue;
            if (str_starts_with($rel, 'medya/') && $rel !== 'medya/.htaccess') continue;
            if (!preg_match('#(\.(php|html|js|css|svg|png|jpg|woff2|txt|md|json)|(^|/)\.htaccess)$#', $rel)) continue;
            if ($rel === 'composer.json' || $rel === 'composer.lock') continue;
            $files[$rel] = $i;
        }
        if (!isset($files['index.html'], $files['api.php'], $files['lib.php'])) throw new RuntimeException('Paket eksik görünüyor, kurulmadı.');
        // Önce hepsini geçici adlarla yaz, sonra tek seferde yerine koy
        $staged = [];
        foreach ($files as $rel => $i) {
            $dst = __DIR__ . '/' . $rel; $dir = dirname($dst);
            if (!is_dir($dir) && !@mkdir($dir, 0755, true)) throw new RuntimeException("Klasör oluşturulamadı: $rel");
            $data = $z->getFromIndex($i); if ($data === false) throw new RuntimeException("Okunamadı: $rel");
            $t = $dst . '.yeni-' . substr($sha, 0, 7);
            if (file_put_contents($t, $data) === false) throw new RuntimeException("Yazılamadı: $rel");
            $staged[$t] = $dst;
        }
        $z->close();
        foreach ($staged as $t => $dst) { if (!@rename($t, $dst)) { @copy($t, $dst); @unlink($t); } }
        if (function_exists('opcache_reset')) @opcache_reset();
    } finally { @unlink($tmp); foreach (glob(__DIR__ . '/*.yeni-*') ?: [] as $f) @unlink($f); }
    $msg = '';
    try { $msg = (string)(updGh(GHAPI . "/repos/$repo/commits/$sha", $tok)['commit']['message'] ?? ''); } catch (Throwable $e) {}
    $msg = mb_substr(trim(strtok($msg, "\n") ?: ''), 0, 140);
    mutate('guncelleme', function ($d) use ($sha, $files, $msg) {
        $log = $d['log'] ?? []; array_unshift($log, ['t' => date('Y-m-d H:i'), 'surum' => substr($sha, 0, 7), 'not' => $msg, 'dosya' => count($files)]);
        return ['sha' => $sha, 'hata' => '', 'kontrol' => date('Y-m-d H:i'), 'kuruldu' => date('Y-m-d H:i'), 'log' => array_slice($log, 0, 10)] + $d;
    });
    putDoc('settings', 'guncelleme', ['repo' => loadCol('guncelleme')['repo'] ?? '', 'surum' => substr($sha, 0, 7), 'at' => date('Y-m-d H:i'), 'not' => $msg]);
    return ['durum' => 'kuruldu', 'surum' => substr($sha, 0, 7), 'dosya' => count($files), 'not' => $msg];
}

// Doğrudan çağrıldıysa (cron): token kontrolü, sonra güncelle
if (realpath($_SERVER['SCRIPT_FILENAME'] ?? '') === __FILE__) {
    if (PHP_SAPI !== 'cli') {
        header('Content-Type: text/plain; charset=utf-8');
        if (!hash_equals((string)($CFG['cron_token'] ?? ''), (string)($_GET['token'] ?? '')) || ($CFG['cron_token'] ?? '') === 'BURAYA-RASTGELE-UZUN-BIR-ANAHTAR-YAZ') { http_response_code(403); exit('yetkisiz'); }
    }
    try { $r = updRun(); echo $r['durum'] === 'guncel' ? "Güncel ({$r['surum']})\n" : "Kuruldu: {$r['surum']} · {$r['dosya']} dosya · {$r['not']}\n"; }
    catch (Throwable $e) { mutate('guncelleme', fn($d) => ['hata' => mb_substr($e->getMessage(), 0, 200), 'kontrol' => date('Y-m-d H:i')] + $d); echo 'HATA: ' . $e->getMessage() . "\n"; }
}
