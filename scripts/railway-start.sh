#!/bin/sh
set -e

echo "=== PHP Bilgisi ==="
php -v | head -1
echo "=== Yuklu extensionlar ==="
php -m
echo "=== Extension dizini ==="
php -r "echo ini_get('extension_dir') . PHP_EOL;"
echo "=== .so dosyalari ==="
ls "$(php -r "echo ini_get('extension_dir');")" 2>/dev/null || echo "dizin bos"

# mysqli yoksa manuel bul ve yukle
EXT_DIR=$(php -r "echo ini_get('extension_dir');")
PHP_INI="/app/php-custom.ini"

echo "" > "$PHP_INI"

# Nix store'da mysqli ara
MYSQLI_SO=$(find /nix -name "mysqli.so" 2>/dev/null | head -1)
PDO_MYSQL_SO=$(find /nix -name "pdo_mysql.so" 2>/dev/null | head -1)

echo "=== mysqli.so konumu: $MYSQLI_SO ==="
echo "=== pdo_mysql.so konumu: $PDO_MYSQL_SO ==="

if [ -n "$MYSQLI_SO" ]; then
    echo "extension=$MYSQLI_SO" >> "$PHP_INI"
    echo "mysqli YUKLENDI: $MYSQLI_SO"
fi

if [ -n "$PDO_MYSQL_SO" ]; then
    echo "extension=$PDO_MYSQL_SO" >> "$PHP_INI"
    echo "pdo_mysql YUKLENDI: $PDO_MYSQL_SO"
fi

# config.php yoksa üret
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
  echo "config.php olusturuldu."
fi

chmod -R 777 /app/storage 2>/dev/null || true

echo "=== mysqli kontrol son durum ==="
php -c "$PHP_INI" -m | grep -i mysql || echo "HALA YOK"

echo "=== Sunucu baslatiliyor ==="
exec php -c "$PHP_INI" -S "0.0.0.0:${PORT:-8080}" -t /app /app/index.php
