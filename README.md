<h1 align="center">
  ✂️ Berber Randevu Sistemi
</h1>

<p align="center">
  Berberlere özel, online randevu yönetim sistemi.
</p>

<p align="center">
  <img alt="PHP" src="https://img.shields.io/badge/PHP-8.2+-777BB4?style=for-the-badge&logo=php&logoColor=white">
  <img alt="MySQL" src="https://img.shields.io/badge/MySQL-8.0+-4479A1?style=for-the-badge&logo=mysql&logoColor=white">
  <img alt="License" src="https://img.shields.io/badge/Lisans-GPL%20v3-green?style=for-the-badge">
</p>

---

## 📌 Proje Hakkında

Bu proje, berber salonları için geliştirilmiş açık kaynaklı bir online randevu yönetim sistemidir. Müşteriler web üzerinden kolayca randevu alabilir; salon sahibi ise tüm randevuları, hizmetleri ve çalışanları tek bir panelden yönetebilir.

[Easy!Appointments](https://easyappointments.org) altyapısı üzerine inşa edilmiş ve berberhane ihtiyaçlarına göre özelleştirilmiştir.

---

## 🖼️ Ekran Görüntüleri

| Takvim | Müşteriler | Kullanıcı Yönetimi |
|--------|------------|-------------------|
| ![Takvim](screenshots/takvim.png) | ![Müşteriler](screenshots/musteriler.png) | ![Kullanıcılar](screenshots/kullanicilar.png) |

---

## ✨ Özellikler

- 📅 Online randevu alma (müşteri tarafı)
- 🗓️ Haftalık / günlük / aylık takvim görünümü
- 💈 Çoklu berber (personel) ve hizmet yönetimi
- 🏪 Salon yönetimi
- 👥 Müşteri kayıt ve geçmiş takibi
- 📧 Otomatik e-posta bildirimleri
- 🌐 Türkçe arayüz desteği
- 🔒 Rol tabanlı yetkilendirme (admin, sekreter, berber)
- 📱 Mobil uyumlu tasarım

---

## 🚀 Kurulum (Local)

### Gereksinimler

- PHP 8.2+
- MySQL 8.0+
- Composer

### Adımlar

```bash
# Repoyu klonla
git clone https://github.com/ferhatbilgic0/berber-randevu-sistemi.git
cd berber-randevu-sistemi

# Bağımlılıkları kur
composer install

# Config dosyasını oluştur
cp config-sample.php config.php
```

`config.php` dosyasını aç ve kendi bilgilerinle doldur:

```php
const BASE_URL   = 'http://localhost:8000';
const DB_HOST    = '127.0.0.1';
const DB_NAME    = 'easyappointments';
const DB_USERNAME = 'root';
const DB_PASSWORD = '';
```

MySQL'de veritabanını oluştur:

```sql
CREATE DATABASE easyappointments CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
```

Sunucuyu başlat:

```bash
php -S localhost:8000
```

Tarayıcıda `http://localhost:8000` adresini aç ve kurulum sihirbazını takip et.

---

## 🛠️ Teknolojiler

| Katman | Teknoloji |
|--------|-----------|
| Backend | PHP 8.2, CodeIgniter 3 |
| Veritabanı | MySQL 8 |
| Frontend | HTML5, CSS3, JavaScript, Bootstrap |
| Takvim | FullCalendar |
| Bağımlılık | Composer |

---

## 📁 Klasör Yapısı

```
├── application/         # CodeIgniter uygulama kodu
│   ├── controllers/     # Sayfa kontrolcüleri
│   ├── models/          # Veritabanı modelleri
│   └── views/           # Arayüz şablonları
├── assets/              # CSS, JS, görseller
├── storage/             # Log, cache, session dosyaları
├── config-sample.php    # Örnek konfigürasyon
└── index.php            # Giriş noktası
```

---

## 📄 Lisans

GPL v3.0 — Detaylar için [LICENSE](LICENSE) dosyasına bakınız.

---

<p align="center">
  <a href="https://github.com/ferhatbilgic0">@ferhatbilgic0</a> tarafından geliştirilmiştir.
</p>
