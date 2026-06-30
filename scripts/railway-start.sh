#!/bin/sh
set -e

echo "[railway-start] PHP versiyonu: $(php -v | head -1)"
echo "[railway-start] mysqli kontrol: $(php -m | grep -i mysqli || echo 'YOK')"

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

echo "[railway-start] Baslatiliyor: 0.0.0.0:${PORT:-8080}"
exec php -S "0.0.0.0:${PORT:-8080}" -t /app /app/index.php
