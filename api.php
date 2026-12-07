<?php
declare(strict_types=1);
require_once __DIR__ . '/lib.php';

session_set_cookie_params(['httponly' => true, 'samesite' => 'Strict', 'secure' => !empty($_SERVER['HTTPS'])]);
session_start();

$a = $_GET['a'] ?? '';
$body = str_starts_with((string)($_SERVER['CONTENT_TYPE'] ?? ''), 'multipart/') ? $_POST : (json_decode((string)file_get_contents('php://input'), true) ?: []);
$isPost = $_SERVER['REQUEST_METHOD'] === 'POST';

// Every write must carry this header: cross-site forms cannot set it.
if ($isPost && ($_SERVER['HTTP_X_OFIS'] ?? '') !== '1') jsonOut(['error' => 'bad_request'], 400);

if ($a === 'login' && $isPost) {
    $pass = (string)($body['password'] ?? '');
    if ($CFG['password'] === 'BURAYA-GUCLU-BIR-SIFRE-YAZ') jsonOut(['error' => 'config.php içinde şifreyi değiştirin.'], 403);
    usleep(400000);
    if (!hash_equals((string)$CFG['password'], $pass)) jsonOut(['error' => 'Şifre yanlış.'], 401);
    session_regenerate_id(true);
    $_SESSION['ok'] = 1;
    jsonOut(['ok' => true]);
}
if ($a === 'logout') { $_SESSION = []; session_destroy(); jsonOut(['ok' => true]); }
if (empty($_SESSION['ok'])) jsonOut(['error' => 'login'], 401);
session_write_close(); // do not block parallel requests (AI streaming + polling)

switch ($a) {
    case 'state':
        $out = [];
        foreach (COLS as $c) $out[$c] = (object)loadCol($c);
        jsonOut($out);

    case 'leads':
        header('Content-Type: application/json; charset=utf-8');
        readfile(dataPath('leads-base'));
        exit;

    case 'put':
        if (!$isPost) jsonOut(['error' => 'method'], 405);
        $col = (string)($body['col'] ?? '');
        $id = (string)($body['id'] ?? '');
        $data = $body['data'] ?? null;
        if (!in_array($col, COLS, true) || !preg_match('/^[A-Za-z0-9_.:\-]{1,80}$/', $id)) jsonOut(['error' => 'invalid_argument'], 400);
        if ($data !== null && !is_array($data)) jsonOut(['error' => 'invalid_argument'], 400);
        if ($data !== null && strlen(json_encode($data)) > 200000) jsonOut(['error' => 'too_large'], 413);
        putDoc($col, $id, $data);
        jsonOut(['ok' => true]);

    case 'chat':
        if (!$isPost) jsonOut(['error' => 'method'], 405);
        $sid = (string)($body['sid'] ?? '');
        if (!preg_match('/^w[A-Za-z0-9]{16,40}$/', $sid)) jsonOut(['error' => 'invalid_argument'], 400);
        $text = trim(mb_substr((string)($body['text'] ?? ''), 0, 1000));
        mutate('chats', function (array $all) use ($sid, $text, $body) {
            if (!isset($all[$sid])) return $all;
            if ($text !== '') { $all[$sid]['msgs'][] = ['t' => date('H:i'), 'who' => 'anil', 'text' => $text]; $all[$sid]['last'] = date('Y-m-d H:i:s'); }
            if (!empty($body['handled'])) $all[$sid]['handled'] = 1;
            $all[$sid]['seen'] = 1;
            return $all;
        });
        jsonOut(['ok' => true]);

    case 'design':
        if (!$isPost) jsonOut(['error' => 'method'], 405);
        $id = (string)($body['d'] ?? '');
        $dr = loadCol('drafts')[$id] ?? null;
        if (!$dr || ($dr['kind'] ?? '') !== 'post') jsonOut(['error' => 'Taslak bulunamadı.'], 404);
        $new = !empty($body['yeni']);
        if ($new || empty($dr['design'])) {
            define('OFIS_QUIET', 1); require_once __DIR__ . '/ajanlar.php';
            $fmt = (string)($body['format'] ?? ($dr['design']['format'] ?? ''));
            $ds = postDesign((string)$dr['text'], (string)($dr['title'] ?? ''), $fmt);
            if (!$ds) jsonOut(['error' => 'Deniz tasarım yazılarını çıkaramadı, biraz sonra tekrar dene.'], 502);
            mutate('drafts', function (array $d) use ($id, $ds) {
                if (!isset($d[$id])) return $d;
                $keep = [];
                foreach ($d[$id]['media'] ?? [] as $m) { if (!empty($m['auto'])) { $f = __DIR__ . '/medya/' . basename((string)$m['f']); if (is_file($f)) @unlink($f); } else $keep[] = $m; }
                $d[$id]['media'] = $keep; $d[$id]['design'] = $ds; unset($d[$id]['genlock'], $d[$id]['generr']); return $d;
            });
            $dr['design'] = $ds;
        }
        jsonOut(['ok' => true, 'design' => $dr['design']]);

    case 'genlock':
        if (!$isPost) jsonOut(['error' => 'method'], 405);
        $id = (string)($body['d'] ?? ''); $v = (int)($body['v'] ?? 0); $got = false;
        mutate('drafts', function (array $d) use ($id, $v, &$got) {
            if (!isset($d[$id]) || (int)($d[$id]['design']['v'] ?? 0) !== $v) return $d;
            foreach ($d[$id]['media'] ?? [] as $m) if (!empty($m['auto'])) return $d;
            if (time() - (int)($d[$id]['genlock'] ?? 0) < 240) return $d;
            $d[$id]['genlock'] = time(); $got = true; return $d;
        });
        jsonOut(['ok' => $got]);

    case 'pxsave':
        if (!$isPost) jsonOut(['error' => 'method'], 405);
        $k = trim((string)($body['key'] ?? ''));
        if ($k === '') { mutate('pexels', fn($d) => []); putDoc('settings', 'pexels', null); jsonOut(['ok' => true]); }
        try { pxReq('/v1/search', ['query' => 'hair salon', 'per_page' => 1], $k); } catch (Throwable $e) { jsonOut(['error' => $e->getMessage()], 400); }
        mutate('pexels', fn($d) => ['key' => $k, 'saved' => date('Y-m-d H:i')]);
        putDoc('settings', 'pexels', ['on' => 1, 'at' => date('Y-m-d H:i')]);
        jsonOut(['ok' => true]);

    case 'stock':
        if (!$isPost) jsonOut(['error' => 'method'], 405);
        try { jsonOut(['ok' => true] + pxFetch(($body['type'] ?? '') === 'video' ? 'video' : 'photo', mb_substr((string)($body['q'] ?? ''), 0, 80))); }
        catch (Throwable $e) { jsonOut(['error' => $e->getMessage()], 400); }

    case 'stockdel':
        if (!$isPost) jsonOut(['error' => 'method'], 405);
        $f = basename((string)($body['f'] ?? ''));
        if (preg_match('/^px-[a-f0-9]{16}\.(mp4|jpg)$/', $f) && is_file(__DIR__ . "/medya/$f")) @unlink(__DIR__ . "/medya/$f");
        jsonOut(['ok' => true]);

    case 'updcfg':
        if (!$isPost) jsonOut(['error' => 'method'], 405);
        require_once __DIR__ . '/guncelle.php';
        $repo = trim((string)($body['repo'] ?? '')); $tok = trim((string)($body['token'] ?? ''));
        if ($repo === '') { mutate('guncelleme', fn($d) => []); putDoc('settings', 'guncelleme', null); jsonOut(['ok' => true]); }
        $repo = preg_replace('#^https?://github\.com/|\.git$|/$#', '', $repo);
        if (!preg_match('#^[\w.-]+/[\w.-]+$#', $repo)) jsonOut(['error' => 'Depo adı kullanici/depo biçiminde olmalı.'], 400);
        if ($tok === '') $tok = (string)(loadCol('guncelleme')['token'] ?? '');
        try { updGh(GHAPI . "/repos/$repo", $tok); } catch (Throwable $e) { jsonOut(['error' => $e->getMessage()], 400); }
        mutate('guncelleme', fn($d) => ['repo' => $repo, 'token' => $tok, 'branch' => 'main'] + $d);
        putDoc('settings', 'guncelleme', ['repo' => $repo, 'surum' => substr((string)(loadCol('guncelleme')['sha'] ?? ''), 0, 7), 'at' => date('Y-m-d H:i')]);
        jsonOut(['ok' => true]);

    case 'updnow':
        if (!$isPost) jsonOut(['error' => 'method'], 405);
        require_once __DIR__ . '/guncelle.php';
        try { jsonOut(['ok' => true] + updRun(!empty($body['force']))); }
        catch (Throwable $e) { jsonOut(['error' => $e->getMessage()], 400); }

    case 'chatarsiv':
        $A = loadCol('chatarsiv');
        uasort($A, fn($x, $y) => strcmp($y['last'] ?? '', $x['last'] ?? ''));
        $A = array_slice($A, 0, 1500, true);
        foreach ($A as &$c) unset($c['ip']); unset($c);
        jsonOut((object)$A);

    case 'order':
        if (!$isPost) jsonOut(['error' => 'method'], 405);
        $text = trim(mb_substr((string)($body['text'] ?? ''), 0, 1200));
        if (mb_strlen($text) < 3) jsonOut(['error' => 'Talimat boş.'], 400);
        $oid = 'o' . base_convert((string)time(), 10, 36) . bin2hex(random_bytes(2));
        putDoc('orders', $oid, ['text' => $text, 'at' => date('Y-m-d H:i'), 'st' => 'bekliyor']);
        mutate('orders', function (array $d) { if (count($d) > 40) { uasort($d, fn($a, $b) => strcmp($b['at'], $a['at'])); $d = array_slice($d, 0, 40, true); } return $d; });
        // Cevabı hemen ver, Ece işi arka planda dağıtsın
        ignore_user_abort(true); set_time_limit(600);
        $out = json_encode(['ok' => true, 'id' => $oid]);
        http_response_code(200); header('Content-Type: application/json'); header('Content-Length: ' . strlen($out)); header('Connection: close');
        echo $out; while (ob_get_level()) ob_end_flush(); flush();
        if (function_exists('fastcgi_finish_request')) fastcgi_finish_request();
        define('OFIS_QUIET', 1); require_once __DIR__ . '/ajanlar.php';
        try { runOrder($oid); } catch (Throwable $e) { putDoc('orders', $oid, ['text' => $text, 'at' => date('Y-m-d H:i'), 'st' => 'hata', 'note' => mb_substr($e->getMessage(), 0, 200)]); }
        exit;

    case 'igsave':
        if (!$isPost) jsonOut(['error' => 'method'], 405);
        $tok = preg_replace('/\s+/', '', (string)($body['token'] ?? ''));
        if (strlen($tok) < 20) jsonOut(['error' => 'Erişim anahtarı (token) eksik.'], 400);
        if (str_starts_with($tok, 'EAA')) {
            // Facebook girişi yolu: Instagram hesabı bir Facebook sayfasına bağlı olmalı
            $appId = preg_replace('/\D/', '', (string)($body['app_id'] ?? '')); $sec = preg_replace('/[^a-f0-9]/i', '', (string)($body['app_secret'] ?? ''));
            $note = '';
            try {
                if ($appId && $sec) { // kısa süreli anahtarı 60 günlüğe çevir; ondan alınan sayfa anahtarı süresiz olur
                    $x = igReq('GET', 'oauth/access_token', ['grant_type' => 'fb_exchange_token', 'client_id' => $appId, 'client_secret' => $sec, 'fb_exchange_token' => $tok], true, 'fb');
                    if (!empty($x['access_token'])) $tok = $x['access_token'];
                }
                $pick = null;
                try {
                    $acc = igReq('GET', 'me/accounts', ['fields' => 'name,access_token,instagram_business_account{id,username}', 'limit' => 50, 'access_token' => $tok], true, 'fb');
                    foreach ($acc['data'] ?? [] as $pg) if (!empty($pg['instagram_business_account']['id'])) { $pick = $pg; break; }
                } catch (Throwable $e) { $acc = null; }
                if (!$pick) { // sayfa anahtarı yapıştırılmış olabilir
                    $me = igReq('GET', 'me', ['fields' => 'id,name,instagram_business_account{id,username}', 'access_token' => $tok], true, 'fb');
                    if (!empty($me['instagram_business_account']['id'])) $pick = $me + ['access_token' => $tok];
                }
                if (!$pick) jsonOut(['error' => 'Bu anahtarla Instagram işletme hesabına bağlı bir Facebook sayfası bulunamadı. Instagram hesabının bir Facebook sayfasına bağlı olduğundan ve anahtarı alırken o sayfayı seçtiğinden emin ol (izinler: instagram_basic, instagram_content_publishing, pages_show_list, pages_read_engagement, business_management).'], 400);
                $ptok = (string)($pick['access_token'] ?? $tok);
                $dbg = null;
                try { $dbg = igReq('GET', 'debug_token', ['input_token' => $ptok, 'access_token' => $ptok], true, 'fb')['data'] ?? null; } catch (Throwable $e) {}
                $exp = (int)($dbg['expires_at'] ?? -1);
                if ($exp > 0 && $exp < time() + 7 * 86400) $note = 'Dikkat: bu anahtar ' . date('d.m H:i', $exp) . ' tarihinde bitiyor. Süresiz yapmak için Uygulama Kimliği ve Gizli Anahtar alanlarını da doldurup tekrar bağla ya da Erişim Anahtarı Hata Ayıklayıcı’da “Extend Access Token” ile uzatılmış anahtarı yapıştır.';
            } catch (Throwable $e) { jsonOut(['error' => $e->getMessage()], 400); }
            $u = $pick['instagram_business_account']['username'] ?? '';
            mutate('ig', fn($d) => ['mode' => 'fb', 'token' => $ptok, 'uid' => (string)$pick['instagram_business_account']['id'], 'username' => $u, 'page' => $pick['name'] ?? '', 'exp' => $exp, 'saved' => date('Y-m-d H:i:s'), 'refreshed' => date('Y-m-d H:i:s')]);
            putDoc('settings', 'ig', ['username' => $u, 'at' => date('Y-m-d H:i'), 'via' => 'Facebook sayfası: ' . ($pick['name'] ?? ''), 'exp' => $exp > 0 ? date('Y-m-d', $exp) : '', 'note' => $note]);
            jsonOut(['ok' => true, 'username' => $u, 'note' => $note]);
        }
        try { $me = igReq('GET', 'me', ['fields' => 'user_id,username', 'access_token' => $tok], true, 'ig'); }
        catch (Throwable $e) { jsonOut(['error' => $e->getMessage()], 400); }
        $uid = (string)($me['user_id'] ?? $me['id'] ?? '');
        mutate('ig', fn($d) => ['mode' => 'ig', 'token' => $tok, 'uid' => $uid, 'username' => $me['username'] ?? '', 'saved' => date('Y-m-d H:i:s'), 'refreshed' => date('Y-m-d H:i:s')]);
        putDoc('settings', 'ig', ['username' => $me['username'] ?? '', 'at' => date('Y-m-d H:i')]);
        jsonOut(['ok' => true, 'username' => $me['username'] ?? '']);

    case 'igdel':
        if (!$isPost) jsonOut(['error' => 'method'], 405);
        mutate('ig', fn($d) => []); putDoc('settings', 'ig', null);
        jsonOut(['ok' => true]);

    case 'upload':
        if (!$isPost) jsonOut(['error' => 'method'], 405);
        $id = (string)($body['d'] ?? '');
        $dr = loadCol('drafts')[$id] ?? null;
        if (!$dr || ($dr['kind'] ?? '') !== 'post') jsonOut(['error' => 'Taslak bulunamadı.'], 404);
        $f = $_FILES['f'] ?? null;
        if (!$f || ($f['error'] ?? 1) !== UPLOAD_ERR_OK) jsonOut(['error' => ($f && in_array($f['error'], [UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE], true)) ? 'Dosya sunucunun yükleme sınırından büyük (cPanel > PHP ayarları > upload_max_filesize).' : 'Dosya yüklenemedi.'], 400);
        $dir = __DIR__ . '/medya'; if (!is_dir($dir)) @mkdir($dir, 0755);
        // Büyük dosyalar (video) 1 MB'lık parçalar halinde gelir; hosting yükleme sınırına takılmaz
        if (isset($body['total'])) {
            $uid = preg_replace('/[^a-z0-9]/', '', (string)($body['uid'] ?? '')); $idx = (int)($body['idx'] ?? 0); $tot = (int)$body['total'];
            if (strlen($uid) < 8 || $tot < 1 || $tot > 120 || $idx < 0 || $idx >= $tot) jsonOut(['error' => 'Parça bilgisi hatalı.'], 400);
            $part = "$dir/yukleme-$uid.part";
            if ($idx === 0 && is_file($part)) @unlink($part);
            if ($idx > 0 && !is_file($part)) jsonOut(['error' => 'Yükleme yarıda kaldı, tekrar dene.'], 400);
            file_put_contents($part, file_get_contents($f['tmp_name']), FILE_APPEND | LOCK_EX);
            if (filesize($part) > 100 * 1048576) { @unlink($part); jsonOut(['error' => 'Dosya 100 MB\'tan büyük olamaz.'], 400); }
            if ($idx < $tot - 1) jsonOut(['ok' => true, 'part' => $idx]);
            $f = ['tmp_name' => $part, 'size' => filesize($part), 'chunked' => 1];
        }
        $mime = (new finfo(FILEINFO_MIME_TYPE))->file($f['tmp_name']);
        $ext = ['image/jpeg' => 'jpg', 'video/mp4' => 'mp4', 'video/quicktime' => 'mov'][$mime] ?? null;
        $bad = function (string $m, int $c = 400) use ($f) { if (!empty($f['chunked'])) @unlink($f['tmp_name']); jsonOut(['error' => $m], $c); };
        if (!$ext) $bad('Sadece JPEG görsel ya da MP4/MOV video.');
        if ($ext === 'jpg' && $f['size'] > 8 * 1048576) $bad('Görsel 8 MB\'tan büyük olamaz.');
        if (count($dr['media'] ?? []) >= 10) $bad('En fazla 10 medya.');
        $name = bin2hex(random_bytes(12)) . '.' . $ext;
        if (!(!empty($f['chunked']) ? rename($f['tmp_name'], "$dir/$name") : move_uploaded_file($f['tmp_name'], "$dir/$name"))) jsonOut(['error' => 'Dosya kaydedilemedi (medya klasörü yazılabilir mi?).'], 500);
        $https = !empty($_SERVER['HTTPS']) || ($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https';
        $base = ($https ? 'https://' : 'http://') . $_SERVER['HTTP_HOST'] . rtrim(str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'])), '/');
        $item = ['f' => $name, 'url' => "$base/medya/$name", 't' => $ext === 'jpg' ? 'img' : 'vid'];
        if (!empty($body['auto'])) $item['auto'] = 1;
        mutate('drafts', function (array $d) use ($id, $item) { if (isset($d[$id])) $d[$id]['media'][] = $item; return $d; });
        jsonOut(['ok' => true, 'item' => $item]);

    case 'mediadel':
        if (!$isPost) jsonOut(['error' => 'method'], 405);
        $id = (string)($body['d'] ?? ''); $i = (int)($body['i'] ?? -1);
        mutate('drafts', function (array $d) use ($id, $i) {
            if (!isset($d[$id]['media'][$i])) return $d;
            $f = __DIR__ . '/medya/' . basename((string)$d[$id]['media'][$i]['f']); if (is_file($f)) @unlink($f);
            array_splice($d[$id]['media'], $i, 1); return $d;
        });
        jsonOut(['ok' => true]);

    case 'igpub':
        if (!$isPost) jsonOut(['error' => 'method'], 405);
        set_time_limit(300);
        try { jsonOut(igPublish((string)($body['d'] ?? ''))); }
        catch (Throwable $e) { jsonOut(['error' => $e->getMessage()], 400); }

    case 'ai':
        if (!$isPost) jsonOut(['error' => 'method'], 405);
        $prompt = (string)($body['prompt'] ?? '');
        if ($prompt === '' || mb_strlen($prompt) > 20000) jsonOut(['error' => 'invalid_argument'], 400);
        set_time_limit(180);
        header('Content-Type: text/plain; charset=utf-8');
        header('Cache-Control: no-cache');
        header('X-Accel-Buffering: no');
        while (ob_get_level()) ob_end_flush();
        try {
            ask($prompt, function (string $t) { echo $t; flush(); });
        } catch (Throwable $e) {
            echo "\n\u{0000}HATA:" . $e->getMessage();
        }
        exit;
}
jsonOut(['error' => 'unknown'], 404);
