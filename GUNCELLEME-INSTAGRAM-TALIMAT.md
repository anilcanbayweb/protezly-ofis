# Güncelleme: Deniz görsel ve Reels üretir + Instagram'da paylaş + Ece'ye talimat + Sohbet geçmişi

## Kurulum (5 dakika)

1. Hostinger > Dosya Yöneticisi > `public_html/ofis` klasörünü aç.
2. `ofis-guncelleme-instagram-talimat.zip` dosyasını bu klasöre yükle.
3. Zip'e sağ tıkla > **Extract** (Çıkart). "Üzerine yazılsın mı?" sorusuna **Evet** de.
   - `config.php` ve `data/` klasörü pakette yok, onlara dokunulmaz.
4. Klasörde yeni `medya`, `fonts` ve `marka` klasörlerinin oluştuğunu kontrol et. `medya` klasörünün izni 755 olmalı (görseller ve videolar buraya kaydedilir).
5. ofis.protezly.com'u yenile (Ctrl+F5).

## 1) Ece'ye talimat ver

Sağ paneldeki **"Ece'ye talimat ver"** kutusuna isteğini düz yazıyla yaz, **Ece'ye gönder**'e bas.
Örnek: "Bu hafta İzmir'deki firmalara ilk mesaj hazırlayın, bakım hatırlatma özelliği için 2 paylaşım yazın."

- Ece talimatı okur, işi uygun ajanlara böler (Selin ilk mesaj, Deniz paylaşım, Mert hatırlatma, Burak/Zeynep/Kaan metin işleri).
- Ofiste Ece'nin sana ve ajanlara yürüdüğünü görürsün.
- Bitince her çıktı **Onay masası**na düşer. Hiçbir şey kendiliğinden gönderilmez.
- Talimatın durumu kutunun altında görünür: ⏳ iletildi, ⚙️ çalışıyor, ✅ bitti.

## 2) Instagram'ı bağla (bir kere yapılır)

Instagram hesabın **İşletme** ya da **İçerik üreticisi** hesabı olsun. İki yoldan biriyle bağlayabilirsin:

**Yol A · Instagram girişi** (IGAA… anahtar)
1. developers.facebook.com > uygulaman > Instagram > "Instagram girişiyle API kurulumu".
2. Hesabını ekle > **Token oluştur** > IGAA… ile başlayan anahtarı kopyala.
3. Ofiste **Ayarlar > Instagram** kutusuna yapıştır > **Bağla**.

**Yol B · Facebook girişi** (EAA… anahtar; Facebook hesabında işletme portföyü açılamıyorsa bu yol)
Instagram hesabın bir Facebook sayfasına bağlı olmalı (Instagram > Ayarlar > Hesaplar Merkezi ya da Facebook sayfası > Ayarlar > Bağlı hesaplar).
1. Uygulamada "API setup with Facebook login" sayfasında **Add required content permissions**'a bas.
2. developers.facebook.com/tools/explorer (Graph API Explorer) aç, sağ üstte uygulamanı seç.
3. "User or Page" kısmında **User Token** seç. İzinler: instagram_basic, instagram_content_publishing, pages_show_list, pages_read_engagement, business_management.
4. **Generate Access Token**'a bas, açılan pencerede Facebook sayfanı ve Instagram hesabını seçip onayla.
5. EAA… ile başlayan anahtarı kopyala, ofiste **Ayarlar > Instagram** kutusuna yapıştır.
6. Anahtar süresiz olsun diye "Facebook girişi kullanıyorsan" bölümünü aç; **App ID** ve **App Secret**'ı (developers.facebook.com > uygulaman > Uygulama Ayarları > Temel) yapıştır, sonra **Bağla**. Gizli anahtar sadece bir kez kullanılır, kaydedilmez.

"Bağlı hesap: @… · Facebook sayfası: …" yazısını görmelisin. App ID/Secret girmezsen anahtar yaklaşık 1 saat sonra biter; ofis bunu uyarı olarak gösterir.

## 3) Görseli ve Reels'i Deniz üretir (senin bir şey yüklemen gerekmez)

- Deniz her paylaşım metniyle birlikte slayt yazılarını da hazırlar.
- Ofisi açtığında sistem bunları Protezly logosu ve lacivert-altın renkleriyle **karusel görsellere** (1080x1350) ya da **Reels videosuna** (1080x1920, 12-18 saniye, MP4) çevirir ve karta kendisi ekler. Kartta "Deniz Reels videosunu hazırlıyor… %40" gibi ilerlemeyi görürsün.
- Beğenmezsen kartta **Yeniden üret**'e bas. **Reels yap** / **Karusel yap** ile türünü değiştirebilirsin.
- Video üretimi ofisi açtığın tarayıcıda olur: Chrome ya da Edge kullan. Video hazırlanırken sekmeyi açık tut (yaklaşık 15-30 saniye).
- İstersen **+ Kendi görselin** ile kendi fotoğrafını ya da videonu da ekleyebilirsin. Büyük videolar parça parça yüklenir, hosting sınırına takılmaz.

### Pexels ile gerçek salon videoları (isteğe bağlı, ücretsiz)

1. pexels.com'da ücretsiz hesap aç.
2. pexels.com/api sayfasında "Your API Key"e bas, kısa formu doldur (amaç: kendi işletmemin sosyal medya paylaşımları).
3. Anahtarı ofiste **Ayarlar > Pexels** kutusuna yapıştır, **Bağla**'ya bas.

Bundan sonra Deniz konuya uygun ücretsiz stok video ve fotoğrafı Pexels'ten bulur, üstüne koyu marka perdesi ve Protezly yazılarını bindirir. Pexels içerikleri ticari kullanım dahil ücretsizdir.

## 4) Paylaşımı onayla ve yayınla

1. Onay masasında Deniz'in paylaşım kartını aç, metni istersen düzelt.
2. Deniz'in hazırladığı görsellere ya da videoya göz at (küçük resme tıklayınca büyük açılır).
3. **"Onayla ve Instagram'da paylaş"**'a bas, emin olduğunu sormak için buton kırmızıya döner, **bir kez daha bas**.
4. Paylaşım yayınlanınca kart kapanır, gönderi linki açılır, Deniz akışta "Instagram'da yayınlandı" yazar.
   - Video işlenmesi uzun sürerse buton "Instagram hazırlıyor…" der ve bekler. Sayfayı kapatsan bile bir sonraki vardiyada sistem yayını tamamlar.

Paylaşım caption'ı, metindeki **"Açıklama:"** satırından sonraki kısımdır. Kartta önizlemesini görürsün.

## 5) Sohbet geçmişi

Üst menüde yeni **Sohbetler** sekmesi var. protezly.com canlı destekte yazan herkes burada listelenir:
tarih, ziyaretçinin adı ve telefonu ya da Instagram'ı (bıraktıysa), hangi ajanla konuştuğu (Deniz, Burak ya da sen), ilk sorusu ve durumu.
Satıra tıklayınca konuşmanın tamamı açılır. Arama kutusuyla isim, telefon ya da mesaj içinde arayabilirsin.
30 günden eski sohbetler silinmez, arşive taşınır ve yine burada görünür.

## 6) Yeni ofis görünümü

Karakterler ve ofis artık pürüzsüz, keskin çiziliyor (pikselli görünüm yok). Koyu temada beyaz üstüne beyaz kalan alanlar (açıklama önizlemesi, Ece kutusu, talimat geçmişi) düzeltildi.

## Sorun olursa

- "Instagram bağlı değil": Ayarlar > Instagram'dan anahtarı yeniden yapıştır.
- "Instagram: …" ile başlayan hata: hatanın metni doğrudan Instagram'dan gelir; çoğu zaman anahtarın süresi dolmuştur ya da hesap profesyonel değildir.
- "Dosya kaydedilemedi": `medya` klasörünün izni 755 olmalı.
