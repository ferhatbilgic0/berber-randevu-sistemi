#!/bin/sh
set -e

echo "[railway-start] PHP versiyonu: $(php -v | head -1)"

# PHP extension dizinini bul
EXT_DIR=$(php -r "echo ini_get('extension_dir');")
echo "[railway-start] Extension dizini: $EXT_DIR"

# Mevcut .so dosyalarini listele
echo "[railway-start] Mevcut extensionlar:"
ls "$EXT_DIR"/*.so 2>/dev/null | xargs -I{} basename {} .so || echo "hic .so yok"

# php.ini olustur - mevcut extension_dir ile
PHP_INI_PATH="/app/php-custom.ini"

cat > "$PHP_INI_PATH" << INIEOF
extension_dir = $EXT_DIR
INIEOF

# Her extension icin varsa ekle
for ext in mysqli pdo_mysql mbstring xml curl zip gd intl fileinfo simplexml; do
    if [ -f "$EXT_DIR/${ext}.so" ]; then
        echo "extension=${ext}.so" >> "$PHP_INI_PATH"
        echo "[railway-start] Eklendi: ${ext}"
    elif [ -f "$EXT_DIR/php_${ext}.so" ]; then
        echo "extension=php_${ext}.so" >> "$PHP_INI_PATH"
        echo "[railway-start] Eklendi: php_${ext}"
    else
        echo "[railway-start] BULUNAMADI: ${ext}"
    fi
done

# config.php yoksa Railway environment variable'larından üret
if [ ! -f /app/config.php ]; then
  BASE="${BASE_URL:-https://${RAILWAY_PUBLIC_DOMAIN}}"

  cat > /app/config.php << CONFIGEOF
<?php
class Config
{
    const BASE_URL = '${BASE}';
    const LANGUAGE = 'turkish';
    const DEBUG_MODE = false;

    const DB_HOST     = '${MYSQLHOST:-mysql.railway.internal}';
    const DB_NAME     = '${MYSQLDATABASE:-railway}';
    const DB_USERNAME = '${MYSQLUSER:-root}';
    const DB_PASSWORD = '${MYSQLPASSWORD}';

    const GOOGLE_SYNC_FEATURE  = false;
    const GOOGLE_CLIENT_ID     = '';
    const GOOGLE_CLIENT_SECRET = '';
}
CONFIGEOF

  echo "[railway-start] config.php olusturuldu."
fi

chmod -R 777 /app/storage 2>/dev/null || true

echo "[railway-start] mysqli kontrol: $(php -c $PHP_INI_PATH -m | grep -i mysqli || echo 'YOK')"
echo "[railway-start] Baslatiliyor: 0.0.0.0:${PORT:-8080}"

exec php -c "$PHP_INI_PATH" -S "0.0.0.0:${PORT:-8080}" -t /app /app/index.php
