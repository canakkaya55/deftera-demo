# MaliPanel — Web Tabanlı Ön Muhasebe & e-Belge Yazılımı

İşletmeler ve mali müşavirler için bulut ön muhasebe uygulaması. Çoklu firma (mükellef) yönetimi, cari/stok/kasa-banka takibi, raporlar ve **e-Fatura / e-Arşiv (UBL-TR 2.1)** süreçlerini içerir.

- **Dil:** PHP 8.1+ (framework yok, Composer gerekmez; her paylaşımlı hostingde çalışır)
- **Veritabanı:** SQLite (kurulumsuz) veya MySQL / MariaDB
- **Arayüz:** Bootstrap 5, Chart.js (CDN), tamamen Türkçe, açık/koyu tema, mobil uyumlu

---

## Hızlı Başlangıç (demo)

```bash
php -S 127.0.0.1:8000 -t public
```
Tarayıcıda `http://127.0.0.1:8000` adresini açın. İlk açılışta veritabanı ve demo verileri otomatik oluşturulur.

Windows'ta `baslat.bat` dosyasına çift tıklamanız yeterlidir (PHP'nin kurulu ve PATH'te olması gerekir).

| Rol | E-posta | Şifre |
|---|---|---|
| Mali Müşavir / Yönetici (tüm firmalar) | admin@malipanel.test | Demo1234! |
| Firma kullanıcısı (2 firmaya yetkili) | kullanici@malipanel.test | Demo1234! |

Demo: 3 firma, 40+ cari, 21 ürün, 12 aylık ~320 fatura, tahsilat/ödeme/masraf hareketleri. Tüm isimler kurgusaldır, VKN/TCKN'ler algoritmaya uygun rastgele üretilir.

---

## Modüller

### Ön muhasebe
- **Satış / alış faturası:** canlı hesaplamalı çok satırlı form, satır iskontosu, %0/1/10/20 KDV, döviz, vade
- Fatura tipleri: **Satış, İade, Tevkifatlı (tevkifat kodları), İstisna (istisna kodları)**
- Taslak → Onay akışı, GİB formatında otomatik numara (`ABC2026000000001`), ETTN (UUID)
- Fatura kopyalama, iptal (stok ve cari etkisi geri alınır)
- **Cari hesaplar:** VKN/TCKN algoritma kontrolü, IBAN kontrolü, yürüyen bakiyeli ekstre (tarih filtreli, Excel), hızlı tahsilat/ödeme
- **Ürün & hizmet:** birim (UN/ECE kodları), KDV, alış/satış fiyatı, faturalarla otomatik stok, kritik stok uyarısı
- **Kasa & banka:** çoklu hesap, tahsilat, ödeme, gelir, masraf (kategorili), virman, faturaya bağlı tahsilat takibi

### e-Belge
- **UBL-TR 2.1 / TR1.2 XML üretimi** (Temel / Ticari / e-Arşiv senaryosu; KDV dökümü, tevkifat, istisna, iskonto, satıcı imza bloğu, tutarın yazıyla gösterimi)
- Gönderim öncesi doğrulama (VKN/TCKN, numara formatı, posta kutusu, toplam tutarlılığı…)
- **e-Fatura mükellef sorgusu** (cari kartından veya cari formunda anlık)
- Tekil ve **toplu gönderim**, durum sorgulama, ticari faturada **kabul/red** takibi
- **e-Arşiv iptal**
- **Gelen e-Fatura:** XML yükleme veya entegratörden çekme → otomatik alış faturası + cari açma + stok güncelleme (mükerrer ETTN ve yanlış alıcı kontrolü, XXE korumalı)
- GİB görünümünde, **karekodlu** fatura çıktısı (PDF olarak kaydedilebilir)
- Tüm işlemler için e-Belge günlüğü

### Raporlar (hepsi Excel/CSV'ye aktarılabilir)
- KDV raporu (hesaplanan / indirilecek / tevkifat / ödenecek / devreden)
- Gelir–gider ve masraf dağılımı
- Cari bakiye (alacak/borç) listesi
- Ürün ve müşteri bazında satış analizi
- Stok durumu ve stok değeri

### Mali müşavir modu & yönetim
- Sınırsız firma (mükellef), üst menüden tek tıkla firma değiştirme, firma kartlarında özet (yıllık satış, aylık KDV, bekleyen e-belge)
- Kullanıcı yönetimi, firma bazlı yetkilendirme (yönetici / kullanıcı)
- İşlem geçmişi (denetim izi)

---

## Gerçek entegratöre bağlama

e-Belge katmanı `app/Services/EBelge/` altındadır:

| Dosya | Görev |
|---|---|
| `UblBuilder.php` | UBL-TR XML üretimi |
| `UblParser.php` | Gelen XML okuma |
| `ProviderInterface.php` | Entegratör sözleşmesi (gönder, sorgula, iptal, mükellef sorgu, gelen kutusu) |
| `DemoProvider.php` | Test/demo entegratörü (tüm akışı simüle eder, dışarıya bağlanmaz) |
| `IntegratorTemplateProvider.php` | Gerçek entegratör için SOAP/REST şablonu |
| `EBelgeService.php` | İş akışları, doğrulama, kayıt |

Herhangi bir özel entegratörün API dokümanına göre `ProviderInterface`'i uygulayan bir sınıf yazıp `EBelgeService::provider()` ve `EBelgeService::PROVIDERS` listesine eklemeniz yeterlidir. Kullanıcı adı/şifre **Ayarlar → e-Belge** ekranından girilir, şifre veritabanında AES-256-GCM ile şifreli saklanır (anahtar: `storage/app.key` — yedekleyin).

> Mali mühür / e-imza ve GİB'e iletim özel entegratör tarafından yapılır; yazılım entegratöre imzasız UBL gönderir (sektördeki standart model).

Kod listeleri (tevkifat oranları, istisna kodları, birimler) `app/Services/Codes.php` dosyasındadır; mevzuat değiştiğinde buradan güncellenir.

---

## Sunucuya kurulum

1. Dosyaları sunucuya yükleyin. **Web kökünü `public/` klasörüne** yönlendirin (önerilen). Bu mümkün değilse kökteki `.htaccess` istekleri `public/`'e yönlendirir ve diğer klasörlere erişimi engeller.
2. `storage/` klasörüne web sunucusunun yazma izni verin.
3. `config.php`:
   - `debug` → `false`
   - `demo_mode` → `false` (giriş ekranındaki demo bilgileri ve sıfırlama butonu kalkar)
   - MySQL kullanacaksanız `db.driver` → `mysql` ve bağlantı bilgileri
4. Kurulum:
   ```bash
   php database/install.php --empty   # boş kurulum + yönetici hesabı
   php database/install.php           # demo verili kurulum
   php database/install.php --reset   # her şeyi silip demo verisini yeniden yükler
   ```
   SQLite'ta ilk istek kurulumu otomatik yapar.
5. HTTPS kullanın (oturum çerezi HTTPS'te otomatik `secure` olur).

Gerekli PHP eklentileri: `pdo_sqlite` veya `pdo_mysql`, `mbstring`, `dom`, `openssl`, `intl` (önerilir).

---

## Güvenlik

- Tüm sorgular PDO prepared statement; tablo/kolon adı beyaz liste kontrolü
- Tüm çıktılar HTML kaçışlı (XSS), tüm POST işlemlerinde CSRF token
- `password_hash` (bcrypt/argon), oturum sabitleme koruması, HttpOnly + SameSite çerez
- Kaba kuvvet koruması (IP + e-posta bazlı giriş limiti)
- Firma bazlı veri izolasyonu: her sorgu aktif firmaya ve kullanıcı yetkisine bağlı
- XML yüklemede DOCTYPE/XXE engeli, boyut ve uzantı kontrolü
- CSV dışa aktarımda formül enjeksiyonu koruması
- Hassas klasörlere `.htaccess` ile doğrudan erişim engeli

## Klasör yapısı

```
app/
  Controllers/   Sayfa denetleyicileri
  Core/          DB, Auth, CSRF, Crypto, Installer
  Services/      Fatura hesaplama, cari/kasa defteri, demo veri, e-Belge
views/           PHP şablonları
public/          index.php (tek giriş noktası), assets/
database/        schema.sql, install.php
storage/         SQLite veritabanı, e-Belge XML arşivi, loglar
```
