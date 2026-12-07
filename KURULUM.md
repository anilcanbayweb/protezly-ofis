# Protezly Sanal Ofis: ofis.protezly.com kurulumu

Gerekenler: PHP 8.1 veya üstü (cPanel > "PHP Sürümü Seç"), curl eklentisi açık.

## 1. Dosyaları yükle
- Zip'i aç, içindeki her şeyi **ofis.protezly.com alt alan adının kök klasörüne** yükle
  (cPanel'de genelde `public_html/ofis` ya da `ofis.protezly.com` klasörü).
- `data` klasörüne yazma izni ver (755 yeterli olur; olmazsa 775).

## 2. config.php dosyasını düzenle (cPanel > Dosya Yöneticisi > Düzenle)
- `password`: ofise girerken kullanacağın şifre.
- `anthropic_api_key`: console.anthropic.com > API Keys > Create Key ile aldığın anahtar
  (Billing kısmına önce 5-10 $ kredi yükle).
- `cron_token`: uzun, rastgele bir metin (ör. 30 karakter harf+rakam).
- `model`: varsayılan `claude-opus-5-5` (en iyi yazım). Daha ucuz istersen `claude-haiku-5-5`.

## 3. Ajan vardiyaları (cPanel > Cron Jobs)
Saat dilimi sunucuya göre değişebilir; aşağıdaki saatler İstanbul saatidir.
```
23 8  * * *  php /home/KULLANICI/ofis.protezly.com/cron.php sabah
53 8  * * *  php /home/KULLANICI/ofis.protezly.com/cron.php sabah
37 20 * * *  php /home/KULLANICI/ofis.protezly.com/cron.php aksam
```
`/home/KULLANICI/...` kısmını dosyanın gerçek yoluyla değiştir (Dosya Yöneticisi'nde üstte yazar).
Hosting komut satırı cron'u vermiyorsa adresi çağır:
`https://ofis.protezly.com/cron.php?token=CRON_TOKEN&vardiya=sabah`

## 4. Aç
https://ofis.protezly.com > şifreni yaz. Bugünkü 23 taslak Onay masasında hazır.

## Güvenlik
- `data/`, `vendor/`, `config.php`, `lib.php` dışarıdan açılamaz (.htaccess). Kontrol:
  https://ofis.protezly.com/data/drafts.json adresi "403 Forbidden" vermeli.
- Ajanlar hiçbir mesajı kendileri göndermez; her şey taslak olarak senin onayına gelir.
