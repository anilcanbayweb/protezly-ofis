# Canlı destek: kurulum (5 dakika)

## 1. ofis.protezly.com
Güncelleme paketindeki dosyaları eskilerin üzerine yükle:
`index.html, api.php, lib.php, cron.php, chat.php, widget.js, .htaccess`
`config.php` ve `data/` klasörüne dokunma.

## 2. protezly.com (satış sitesi)
Sitenin her sayfasında `</body>` etiketinden hemen önce şu satırı ekle:
```html
<script src="https://ofis.protezly.com/widget.js" charset="utf-8" defer></script>
```
Sağ altta "Sorunuz mu var?" balonu çıkar.

## Nasıl çalışır
- Teknik soruları (kurulum, giriş, veri aktarımı, kullanım) **Burak**, diğerlerini **Deniz** cevaplar. Ziyaretçiye ikisinin de yapay zekâ asistanı olduğu yazılı.
- Sadece bilinen bilgileri kullanırlar: fiyatlar (Ayarlar'daki), 14 gün deneme, özellikler, SSS. İndirim, özel geliştirme, sunucu, yedekleme, iptal/iade, entegrasyon gibi konularda söz vermezler.
- Cevaplayamadıkları soruda ziyaretçiden ad ve telefon/Instagram isterler. Bu bilgi **Onay masana** "Canlı destek dönüşü" olarak düşer, zil çalar. "WhatsApp'tan dön" düğmesi sohbeti açar.
- Her sohbet ofisin sağ panelinde **Canlı destek** bölümünde canlı görünür. Tıklayıp ziyaretçiye kendin de yazabilirsin; senin mesajın sohbet balonunda "Anıl" olarak çıkar.
- Balonda her zaman WhatsApp numarası da görünür.

## Bütçe koruması
- Sohbet için günde en fazla **150** Claude çağrısı (vardiyalardan ayrı sayılır). Dolarsa ziyaretçiye WhatsApp ve iletişim formu gösterilir.
- Aynı kişi dakikada en fazla 6, günde 40 mesaj atabilir; tek sohbette en fazla 25 mesaj.
- Haiku 5.5 ile mesaj başı maliyet yaklaşık 0,0002 $; 150 mesajlık dolu bir gün yaklaşık 0,03 $.

## İsteğe bağlı ayarlar (config.php'ye eklenebilir)
```php
'chat_model' => 'claude-haiku-5-5',      // sohbet modeli (yoksa 'model' kullanılır)
'chat_daily_limit' => 150,               // günlük sohbet çağrısı sınırı
'chat_origins' => ['https://protezly.com', 'https://www.protezly.com'],
```
Satış siteniz başka bir adresteyse `chat_origins` listesine ekleyin.

## Not
Ziyaretçinin bıraktığı ad ve telefon `data/chats.json` içinde tutulur ve 30 gün sonra silinir. Sitenin gizlilik metnine "canlı destekte bıraktığınız iletişim bilgisi sadece size dönüş için kullanılır" cümlesini eklemeni öneririm.
