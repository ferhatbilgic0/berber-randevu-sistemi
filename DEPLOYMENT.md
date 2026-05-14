# Canlıya Alma Rehberi

## Hosting Gereksinimleri

- PHP 8.1+
- MySQL 8.0+ veya MariaDB 10.2+
- Apache mod_rewrite veya Nginx rewrite aktif
- `storage/` klasörü yazılabilir olmalı

---

## 1. config.php Düzenle

Bu dosyayı canlıya atmadan önce mutlaka güncelle:

```php
class Config
{
    const BASE_URL = 'https://siteadin.com';  // Trailing slash olmadan, HTTPS kullan

    const LANGUAGE = 'turkish';
    const DEBUG_MODE = false;  // Canlıda her zaman false

    const DB_HOST     = 'localhost';          // Hosting'in verdiği host (genellikle localhost)
    const DB_NAME     = 'veritabani_adi';
    const DB_USERNAME = 'db_kullanici';
    const DB_PASSWORD = 'guclu_sifre';

    const GOOGLE_SYNC_FEATURE = false;
    const GOOGLE_CLIENT_ID    = '';
    const GOOGLE_CLIENT_SECRET = '';
}
```

> **Not:** `config.php` dosyasını asla Git'e commit etme. `.gitignore`'a ekle.

---

## 2. Dosyaları Sunucuya Yükle

FTP/SFTP veya Git ile `abc/` klasörünün içeriğini sunucuya yükle.

```
/public_html/          ← veya hosting'in web root'u
├── application/
├── assets/
├── storage/
├── system/
├── vendor/
├── .htaccess
├── config.php         ← düzenlenmiş hali
└── index.php
```

---

## 3. storage/ Klasörü İzinleri

```bash
chmod -R 755 storage/
chmod -R 755 storage/logs/
chmod -R 755 storage/cache/
chmod -R 755 storage/sessions/
```

cPanel kullanıyorsan File Manager'dan bu klasörlere sağ tıklayıp "Change Permissions" ile 755 yap.

---

## 4. Veritabanı Kurulumu

1. cPanel → MySQL Databases → Yeni veritabanı oluştur
2. Kullanıcı oluştur ve veritabanına tam yetki ver
3. `config.php`'yi bu bilgilerle güncelle
4. Tarayıcıdan `https://siteadin.com/installation` adresine git
5. Admin hesabı ve şirket bilgilerini doldur → Kur

Kurulum tamamlandıktan sonra `/installation` sayfası otomatik olarak kapanır.

---

## 5. İlk Berber ve Hizmet Ekle

Kurulum sonrası admin paneline gir:

```
https://siteadin.com/login
```

Sırasıyla:
1. **Services** → Hizmet ekle (Saç Kesimi, Sakal Tıraşı vb.)
2. **Providers** → Berber ekle, hizmetleri ata, çalışma saatlerini ayarla
3. `https://siteadin.com` → Berber listesini kontrol et

---

## 6. Nginx Kullanıyorsan

Apache `.htaccess` Nginx'te çalışmaz. Nginx config'ine şunu ekle:

```nginx
location / {
    try_files $uri $uri/ /index.php$is_args$args;
}
```

---

## 7. Kontrol Listesi

Canlıya almadan önce:

- [ ] `config.php` → `BASE_URL` gerçek domain
- [ ] `config.php` → `DB_HOST` `localhost` (Docker değil)
- [ ] `config.php` → `DEBUG_MODE = false`
- [ ] `storage/` klasörü yazılabilir
- [ ] HTTPS sertifikası aktif (Let's Encrypt ücretsiz)
- [ ] `/installation` kurulumu tamamlandı
- [ ] En az bir berber ve hizmet eklendi
- [ ] `https://siteadin.com` açılıyor
- [ ] `https://siteadin.com/barber` randevu formu çalışıyor
- [ ] Test randevusu alındı ve admin panelinde göründü

---

## Sık Karşılaşılan Sorunlar

**404 hatası alıyorum**
→ Apache'de `mod_rewrite` aktif değil. cPanel → Apache Modules → mod_rewrite'ı etkinleştir.
→ `.htaccess` dosyasının sunucuya yüklendiğinden emin ol (gizli dosya, FTP'de görünmeyebilir).

**Veritabanı bağlantı hatası**
→ `config.php`'deki `DB_HOST`'u `localhost` yap. Docker'daki `mysql` servis adı canlıda geçersiz.
→ DB kullanıcısının veritabanına yetkisi olduğunu kontrol et.

**Sayfa açılıyor ama CSS yok**
→ `BASE_URL`'nin sonunda `/` olmamalı: `https://siteadin.com` ✓, `https://siteadin.com/` ✗

**storage/ yazma hatası**
→ `chmod 755 storage/` komutunu çalıştır veya cPanel'den izinleri düzelt.

**Randevu kaydedilmiyor**
→ Admin panelinden berber ve hizmetin eklendiğini kontrol et.
→ Berberin çalışma saatlerinin ayarlandığını kontrol et.
