<?php
/* ----------------------------------------------------------------------------
 * Easy!Appointments - Online Appointment Scheduler
 *
 * Bu dosyayı kopyalayıp config.php olarak kaydet,
 * ardından kendi bilgilerinle doldur.
 *
 * config.php dosyasını asla Git'e commit etme!
 * ---------------------------------------------------------------------------- */

class Config
{
    // ------------------------------------------------------------------------
    // GENEL AYARLAR
    // ------------------------------------------------------------------------

    // Sitenin tam adresi — sonda / olmadan
    // Railway: Web servisi → Settings → Networking → Public URL
    // Örnek: 'https://berber-randevu-2-production.up.railway.app'
    // Local:  'http://localhost:8000'
    const BASE_URL = 'https://SENIN-PUBLIC-URL.up.railway.app';

    const LANGUAGE   = 'turkish';
    const DEBUG_MODE = true; // İlk kurulumda true, canlıda false

    // ------------------------------------------------------------------------
    // VERİTABANI AYARLARI
    // ------------------------------------------------------------------------

    // Railway MySQL servisi → Variables sekmesinden kopyala
    // DB_HOST: mysql.railway.internal  (Public URL DEĞİL!)
    const DB_HOST     = 'mysql.railway.internal';
    const DB_NAME     = 'railway';
    const DB_USERNAME = 'root';
    const DB_PASSWORD = 'MYSQL_SIFREN_BURAYA';

    // ------------------------------------------------------------------------
    // GOOGLE CALENDAR (Kullanmıyorsan false bırak)
    // ------------------------------------------------------------------------

    const GOOGLE_SYNC_FEATURE  = false;
    const GOOGLE_CLIENT_ID     = '';
    const GOOGLE_CLIENT_SECRET = '';
}
