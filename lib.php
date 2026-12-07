<?php
declare(strict_types=1);

$CFG = require __DIR__ . '/config.php';
date_default_timezone_set($CFG['timezone'] ?? 'Europe/Istanbul');

const COLS = ['leads', 'drafts', 'posts', 'camps', 'ads', 'settings', 'agents', 'brief', 'chats', 'orders'];

function dataPath(string $name): string { return __DIR__ . '/data/' . $name . '.json'; }

function loadCol(string $col): array
{
    $f = dataPath($col);
    if (!is_file($f)) return [];
    $j = json_decode((string)file_get_contents($f), true);
    return is_array($j) ? $j : [];
}

/** Read-modify-write one collection file under an exclusive lock. */
function mutate(string $col, callable $fn): array
{
    $h = fopen(dataPath($col), 'c+');
    if (!$h) throw new RuntimeException('Veri dosyası açılamadı: ' . $col);
    flock($h, LOCK_EX);
    $raw = stream_get_contents($h);
    $d = $raw ? json_decode($raw, true) : [];
    if (!is_array($d)) $d = [];
    $d = $fn($d);
    ftruncate($h, 0);
    rewind($h);
    fwrite($h, json_encode($d, JSON_UNESCAPED_UNICODE));
    fflush($h);
    flock($h, LOCK_UN);
    fclose($h);
    return $d;
}

function putDoc(string $col, string $id, ?array $data): void
{
    mutate($col, function (array $d) use ($id, $data) {
        if ($data === null) unset($d[$id]); else $d[$id] = $data;
        return $d;
    });
}

/** Counts Claude calls per day; returns false when the daily cap is reached. */
function aiBudgetOk(): bool
{
    global $CFG;
    $day = date('Y-m-d');
    $ok = true;
    mutate('usage', function (array $u) use ($day, &$ok, $CFG) {
        $n = ($u[$day] ?? 0);
        if ($n >= (int)($CFG['daily_ai_limit'] ?? 300)) { $ok = false; return $u; }
        $u[$day] = $n + 1;
        return array_slice($u, -14, null, true);
    });
    return $ok;
}

/**
 * One Claude call, streamed. $onText receives each text delta.
 * Returns the full text, or '' when the request was declined.
 */
function ask(string $prompt, ?callable $onText = null, array $o = []): string
{
    global $CFG;
    if (empty($CFG['anthropic_api_key'])) throw new RuntimeException('config.php içinde anthropic_api_key boş.');
    if (empty($o['skipBudget']) && !aiBudgetOk()) throw new RuntimeException('Günlük Claude çağrı limiti doldu.');
    require_once __DIR__ . '/vendor/autoload.php';
    $client = new \Anthropic\Client(apiKey: $CFG['anthropic_api_key']);
    $stream = $client->beta->messages->createStream(
        model: $o['model'] ?? ($CFG['model'] ?? 'claude-opus-5-5'),
        maxTokens: $o['maxTokens'] ?? 8000,
        messages: $o['messages'] ?? [['role' => 'user', 'content' => $prompt]],
        system: $o['system'] ?? null,
        outputConfig: ['effort' => $CFG['effort'] ?? 'low'],
        betas: ['server-side-fallback-2026-07-01'],
        fallbacks: 'default',
    );
    $text = '';
    $refused = false;
    foreach ($stream as $event) {
        if ($event instanceof \Anthropic\Beta\Messages\BetaRawContentBlockDeltaEvent
            && $event->delta instanceof \Anthropic\Beta\Messages\BetaTextDelta) {
            $text .= $event->delta->text;
            if ($onText) $onText($event->delta->text);
        } elseif ($event instanceof \Anthropic\Beta\Messages\BetaRawMessageDeltaEvent
            && ($event->delta->stopReason ?? null) === 'refusal') {
            $refused = true;
        }
    }
    return $refused ? '' : trim($text);
}

function jsonOut($v, int $code = 200): never
{
    http_response_code($code);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode($v, JSON_UNESCAPED_UNICODE);
    exit;
}


/* ---------- Instagram (Instagram Login ile içerik yayınlama) ---------- */
function igReq(string $method, string $path, array $params, bool $versioned = true, ?string $mode = null): array
{
    global $CFG;
    $ver = $CFG['ig_api_version'] ?? 'v26.0';
    // İki bağlantı yolu: Instagram girişi (IGAA… anahtar, graph.instagram.com) ya da Facebook girişi (EAA… anahtar, graph.facebook.com)
    $mode = $mode ?? (loadCol('ig')['mode'] ?? 'ig');
    $host = $CFG['ig_host'] ?? ($mode === 'fb' ? 'https://graph.facebook.com' : 'https://graph.instagram.com');
    $url = rtrim($host, '/') . '/' . ($versioned ? $ver . '/' : '') . ltrim($path, '/');
    $ch = curl_init();
    if ($method === 'GET') { $url .= '?' . http_build_query($params); }
    else { curl_setopt($ch, CURLOPT_POST, true); curl_setopt($ch, CURLOPT_POSTFIELDS, http_build_query($params)); }
    curl_setopt_array($ch, [CURLOPT_URL => $url, CURLOPT_RETURNTRANSFER => true, CURLOPT_TIMEOUT => 90, CURLOPT_CONNECTTIMEOUT => 15]);
    $raw = curl_exec($ch); $code = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE); $err = curl_error($ch); curl_close($ch);
    $j = is_string($raw) ? json_decode($raw, true) : null;
    if (!is_array($j) || isset($j['error'])) throw new RuntimeException('Instagram: ' . ($j['error']['error_user_msg'] ?? $j['error']['message'] ?? ($err ?: "HTTP $code")));
    return $j;
}
function igCaption(string $t): string
{
    if (preg_match('/A[çc][ıi]klama:\s*(.+)$/su', $t, $m)) $t = $m[1];
    return mb_substr(trim($t), 0, 2200);
}
function igWait(string $cid, string $tok, int $tries): string
{
    for ($i = 0; $i < $tries; $i++) {
        $st = igReq('GET', $cid, ['fields' => 'status_code', 'access_token' => $tok])['status_code'] ?? '';
        if ($st === 'FINISHED' || $st === 'PUBLISHED') return $st;
        if ($st === 'ERROR' || $st === 'EXPIRED') throw new RuntimeException('Instagram medyayı işleyemedi (' . $st . '). Video MP4 olmalı, 3-90 saniye, dikey 9:16 önerilir.');
        sleep(6);
    }
    return 'IN_PROGRESS';
}
/** Onaylanan paylaşım taslağını yayınlar. ['ok'=>true,'url'=>...] ya da ['pending'=>true] döner. */
function igPublish(string $id): array
{
    $ig = loadCol('ig'); $tok = $ig['token'] ?? ''; $uid = $ig['uid'] ?? '';
    if (!$tok || !$uid) throw new RuntimeException('Instagram bağlı değil (Ayarlar > Instagram).');
    $dr = loadCol('drafts')[$id] ?? null;
    if (!$dr || ($dr['kind'] ?? '') !== 'post') throw new RuntimeException('Paylaşım taslağı bulunamadı.');
    $media = $dr['media'] ?? [];
    if (!$media) throw new RuntimeException('Önce bir görsel ya da video ekleyin.');
    $cap = igCaption((string)$dr['text']);
    $cid = $dr['ig']['cid'] ?? '';
    if (!$cid) {
        if (count($media) === 1) {
            $m = $media[0];
            $p = $m['t'] === 'vid' ? ['media_type' => 'REELS', 'video_url' => $m['url'], 'share_to_feed' => 'true'] : ['image_url' => $m['url']];
        } else {
            $kids = [];
            foreach (array_slice($media, 0, 10) as $m) {
                $q = $m['t'] === 'vid' ? ['media_type' => 'VIDEO', 'video_url' => $m['url']] : ['image_url' => $m['url']];
                $k = igReq('POST', "$uid/media", $q + ['is_carousel_item' => 'true', 'access_token' => $tok])['id'];
                if ($m['t'] === 'vid' && igWait($k, $tok, 15) !== 'FINISHED') throw new RuntimeException('Instagram videoyu hâlâ işliyor, birkaç dakika sonra tekrar deneyin.');
                $kids[] = $k;
            }
            $p = ['media_type' => 'CAROUSEL', 'children' => implode(',', $kids)];
        }
        $cid = igReq('POST', "$uid/media", $p + ['caption' => $cap, 'access_token' => $tok])['id'];
        mutate('drafts', function (array $d) use ($id, $cid) { if (isset($d[$id])) { $d[$id]['ig'] = ['cid' => $cid, 'st' => 'hazırlanıyor']; $d[$id]['status'] = 'hazir'; } return $d; });
    }
    try { $st = igWait($cid, $tok, 9); }
    catch (Throwable $e) { mutate('drafts', function (array $d) use ($id) { unset($d[$id]['ig']); return $d; }); throw $e; }
    if ($st === 'IN_PROGRESS') return ['pending' => true];
    $mid = igReq('POST', "$uid/media_publish", ['creation_id' => $cid, 'access_token' => $tok])['id'];
    $url = '';
    try { $url = igReq('GET', $mid, ['fields' => 'permalink', 'access_token' => $tok])['permalink'] ?? ''; } catch (Throwable $e) {}
    if (!empty($dr['ref'])) putDoc('posts', $dr['ref'], ['st' => 'Paylaşıldı', 'at' => date('Y-m-d'), 'url' => $url, 'ig' => $mid]);
    putDoc('drafts', $id, null);
    foreach ($media as $m) { $f = __DIR__ . '/medya/' . basename((string)$m['f']); if (is_file($f)) @unlink($f); }
    mutate('agents', function (array $d) use ($dr, $url) {
        $a = $d['deniz'] ?? []; $log = $a['log'] ?? [];
        $log[] = ['t' => date('Y-m-d H:i'), 'x' => '"' . ($dr['title'] ?? 'Paylaşım') . '" Instagram\'da yayınlandı' . ($url ? " ($url)" : '')];
        $a['log'] = array_slice($log, -30); $d['deniz'] = $a; return $d;
    });
    return ['ok' => true, 'url' => $url];
}
function igRefresh(): void
{
    $ig = loadCol('ig'); if (empty($ig['token']) || ($ig['mode'] ?? 'ig') === 'fb') return; // Facebook yolundaki sayfa anahtarı süresizdir
    if (time() - strtotime($ig['refreshed'] ?? '2000-01-01') < 15 * 86400) return;
    $j = igReq('GET', 'refresh_access_token', ['grant_type' => 'ig_refresh_token', 'access_token' => $ig['token']], false);
    if (!empty($j['access_token'])) mutate('ig', function (array $d) use ($j) { $d['token'] = $j['access_token']; $d['refreshed'] = date('Y-m-d H:i:s'); return $d; });
}

/* ---------- Pexels (ücretsiz stok video / fotoğraf) ---------- */
function pxReq(string $path, array $q, string $key): array
{
    global $CFG;
    $ch = curl_init(rtrim($CFG['pexels_host'] ?? 'https://api.pexels.com', '/') . $path . '?' . http_build_query($q));
    curl_setopt_array($ch, [CURLOPT_RETURNTRANSFER => true, CURLOPT_TIMEOUT => 30, CURLOPT_CONNECTTIMEOUT => 10, CURLOPT_HTTPHEADER => ['Authorization: ' . $key]]);
    $raw = curl_exec($ch); $code = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE); $err = curl_error($ch); curl_close($ch);
    if ($code === 401 || $code === 403) throw new RuntimeException('Pexels anahtarı geçersiz.');
    if ($code === 429) throw new RuntimeException('Pexels aylık/saatlik sınırı doldu, biraz sonra tekrar dene.');
    $j = is_string($raw) ? json_decode($raw, true) : null;
    if (!is_array($j)) throw new RuntimeException('Pexels\'e ulaşılamadı' . ($err ? ": $err" : " (HTTP $code)"));
    return $j;
}
/** Konuya uygun stok video ya da fotoğrafı medya/ klasörüne indirir (tarayıcı aynı adresten okuyup üzerine yazı bindirir). */
function pxFetch(string $type, string $q): array
{
    $key = loadCol('pexels')['key'] ?? '';
    if (!$key) throw new RuntimeException('Pexels bağlı değil.');
    $q = trim(preg_replace('/\s+/', ' ', $q)) ?: 'hair salon';
    if ($type === 'video') {
        $j = pxReq('/videos/search', ['query' => $q, 'orientation' => 'portrait', 'size' => 'medium', 'per_page' => 15], $key);
        $V = array_values(array_filter($j['videos'] ?? [], fn($v) => ($v['duration'] ?? 0) >= 6 && ($v['duration'] ?? 0) <= 60));
        if (!$V) throw new RuntimeException("Pexels'te \"$q\" için uygun video bulunamadı.");
        $v = $V[random_int(0, min(5, count($V) - 1))]; $best = null;
        foreach ($v['video_files'] ?? [] as $f) {
            if (($f['file_type'] ?? '') !== 'video/mp4' || ($f['width'] ?? 0) > ($f['height'] ?? 0)) continue;
            $sc = abs(($f['width'] ?? 0) - 1080);
            if (!$best || $sc < $best[0]) $best = [$sc, $f];
        }
        if (!$best) throw new RuntimeException('Pexels videosunun uygun dosyası yok.');
        $src = $best[1]['link']; $ext = 'mp4'; $credit = ['by' => $v['user']['name'] ?? '', 'url' => $v['url'] ?? '', 'dur' => $v['duration'] ?? 0];
    } else {
        $j = pxReq('/v1/search', ['query' => $q, 'orientation' => 'portrait', 'per_page' => 15], $key);
        $P = $j['photos'] ?? [];
        if (!$P) throw new RuntimeException("Pexels'te \"$q\" için fotoğraf bulunamadı.");
        $p = $P[random_int(0, min(7, count($P) - 1))];
        $src = ($p['src']['original'] ?? '') . '?auto=compress&cs=tinysrgb&w=1440'; $ext = 'jpg'; $credit = ['by' => $p['photographer'] ?? '', 'url' => $p['url'] ?? ''];
    }
    $dir = __DIR__ . '/medya'; if (!is_dir($dir)) @mkdir($dir, 0755);
    $name = 'px-' . bin2hex(random_bytes(8)) . '.' . $ext; $fp = fopen("$dir/$name", 'wb');
    $ch = curl_init($src);
    curl_setopt_array($ch, [CURLOPT_FILE => $fp, CURLOPT_FOLLOWLOCATION => true, CURLOPT_TIMEOUT => 120, CURLOPT_CONNECTTIMEOUT => 15, CURLOPT_MAXFILESIZE => 80 * 1048576]);
    $ok = curl_exec($ch); $code = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE); curl_close($ch); fclose($fp);
    if (!$ok || $code >= 400 || filesize("$dir/$name") < 1000) { @unlink("$dir/$name"); throw new RuntimeException('Pexels dosyası indirilemedi.'); }
    return ['f' => $name, 'url' => "medya/$name", 'type' => $type, 'credit' => $credit];
}
function pxClean(): void
{
    foreach (glob(__DIR__ . '/medya/px-*') ?: [] as $f) if (filemtime($f) < time() - 6 * 3600) @unlink($f);
    foreach (glob(__DIR__ . '/medya/yukleme-*.part') ?: [] as $f) if (filemtime($f) < time() - 6 * 3600) @unlink($f);
}
