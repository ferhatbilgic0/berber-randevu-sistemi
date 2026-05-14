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
    // Örnekler:
    //   InfinityFree:  'http://berbersalon.infinityfreeapp.com'
    //   Gerçek domain: 'https://berbersalon.com'
    //   Local test:    'http://localhost'
    const BASE_URL = 'http://localhost';

    const LANGUAGE   = 'turkish';
    const DEBUG_MODE = false; // Canlıda her zaman false

    // ------------------------------------------------------------------------
    // VERİTABANI AYARLARI
    // ------------------------------------------------------------------------

    // InfinityFree örneği:
    //   DB_HOST:     sql123.infinityfree.com   (panelden kontrol et)
    //   DB_NAME:     if0_12345678_berber
    //   DB_USERNAME: if0_12345678
    //   DB_PASSWORD: belirlediğin şifre
    //
    // Local Docker:
    //   DB_HOST: mysql
    //
    // Standart hosting (cPanel):
    //   DB_HOST: localhost
    const DB_HOST     = 'mysql';
    const DB_NAME     = 'easyappointments';
    const DB_USERNAME = 'user';
    const DB_PASSWORD = 'password';

    // ------------------------------------------------------------------------
    // GOOGLE CALENDAR (Kullanmıyorsan false bırak)
    // ------------------------------------------------------------------------

    const GOOGLE_SYNC_FEATURE  = false;
    const GOOGLE_CLIENT_ID     = '';
    const GOOGLE_CLIENT_SECRET = '';
}
