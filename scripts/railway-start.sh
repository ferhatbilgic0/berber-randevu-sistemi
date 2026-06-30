#!/bin/sh
set -e

echo "=== PHP: $(php -v | head -1) ==="
echo "=== Extensionlar: $(php -m | tr '\n' ' ') ==="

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

echo "=== Sunucu baslatiliyor: 0.0.0.0:${PORT:-8080} ==="
exec php -S "0.0.0.0:${PORT:-8080}" -t /app /app/index.php
