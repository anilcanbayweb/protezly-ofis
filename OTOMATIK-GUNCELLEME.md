# Otomatik güncelleme kurulumu (bir kere yapılır)

Bundan sonra yeni sürümler için zip yüklemene gerek kalmaz: ofis GitHub'daki gizli `protezly-ofis` deposunu kontrol eder ve yeni sürümü kendisi kurar. `config.php`, `data/`, `medya/` ve `vendor/` asla değişmez.

## 1) Son kez zip yükle
Hostinger > Dosya Yöneticisi > `public_html/ofis` > `ofis-guncelleme-otomatik.zip` yükle > Extract > "üzerine yaz" Evet.

## 2) GitHub okuma anahtarı oluştur
1. github.com/settings/personal-access-tokens/new adresini aç (Fine-grained token).
2. Token name: `ofis-guncelleme` · Expiration: **No expiration** (ya da 1 yıl).
3. Repository access: **Only select repositories** > `protezly-ofis`.
4. Permissions > Repository permissions > **Contents: Read-only**. Başka izin verme.
5. **Generate token**, çıkan `github_pat_…` anahtarını kopyala.

## 3) Ofise yapıştır
Ofis > Ayarlar > **Otomatik güncelleme**:
- GitHub deposu: `anilcanbayweb/protezly-ofis`
- GitHub erişim anahtarı: kopyaladığın `github_pat_…`
- **Kaydet**, sonra **Şimdi kontrol et**. "Kurulu sürüm: …" yazısını görmelisin.

Anahtarı sadece bu kutuya yapıştır; sohbete ya da başka bir yere yazma.

## 4) Cron (otomatik kontrol, her 15 dakikada)
Hostinger > Gelişmiş > Cron İşleri > Özel > her 15 dakika (`*/15 * * * *`), komut:
```
wget -q -O /dev/null "https://ofis.protezly.com/guncelle.php?token=CRON_TOKEN"
```
`CRON_TOKEN` yerine config.php'deki `cron_token` değerini yaz (vardiya cron'unda kullandığın aynı anahtar).

Cron eklemezsen de olur: Ayarlar'daki "Şimdi kontrol et" ile elle güncellersin.
