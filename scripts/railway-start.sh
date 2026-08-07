#!/bin/sh
set -e

# ─────────────────────────────────────────────────────────────────
# Railway Start Script
# PHP'nin built-in web sunucusunu çalıştırır.
# config.php, environment variable'lardan otomatik oluşturulur.
# ─────────────────────────────────────────────────────────────────

APP_DIR="$(cd "$(dirname "$0")/.." && pwd)"
CONFIG_FILE="$APP_DIR/config.php"

echo ">>> Railway deployment başlatılıyor..."

# ── 1. config.php oluştur (env variable'lardan) ──────────────────
if [ ! -f "$CONFIG_FILE" ]; then
  echo ">>> config.php bulunamadı, environment variable'lardan oluşturuluyor..."

  # Zorunlu değişkenler
  : "${BASE_URL:?BASE_URL environment variable'ı tanımlı değil}"
  : "${DB_HOST:?DB_HOST environment variable'ı tanımlı değil}"
  : "${DB_NAME:?DB_NAME environment variable'ı tanımlı değil}"
  : "${DB_USERNAME:?DB_USERNAME environment variable'ı tanımlı değil}"
  : "${DB_PASSWORD:?DB_PASSWORD environment variable'ı tanımlı değil}"

  cat > "$CONFIG_FILE" <<PHP
<?php
class Config
{
    const BASE_URL   = '${BASE_URL}';
    const LANGUAGE   = '${LANGUAGE:-turkish}';
    const DEBUG_MODE = false;

    const DB_HOST     = '${DB_HOST}';
    const DB_NAME     = '${DB_NAME}';
    const DB_USERNAME = '${DB_USERNAME}';
    const DB_PASSWORD = '${DB_PASSWORD}';

    const GOOGLE_SYNC_FEATURE  = false;
    const GOOGLE_CLIENT_ID     = '';
    const GOOGLE_CLIENT_SECRET = '';
}
PHP

  echo ">>> config.php oluşturuldu."
else
  echo ">>> Mevcut config.php kullanılıyor."
fi

# ── 2. storage/ klasörlerini oluştur ve izin ver ──────────────────
echo ">>> storage/ klasörleri hazırlanıyor..."
mkdir -p "$APP_DIR/storage/logs" \
         "$APP_DIR/storage/cache" \
         "$APP_DIR/storage/sessions" \
         "$APP_DIR/storage/backups" \
         "$APP_DIR/storage/uploads"
chmod -R 755 "$APP_DIR/storage"

# ── 3. PORT ayarla (Railway $PORT değişkeni inject eder) ──────────
PORT="${PORT:-8080}"
echo ">>> PHP sunucusu 0.0.0.0:$PORT adresinde başlatılıyor..."

exec php -S "0.0.0.0:$PORT" -t "$APP_DIR" "$APP_DIR/index.php"
