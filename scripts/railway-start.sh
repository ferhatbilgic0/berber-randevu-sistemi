#!/bin/sh
set -e

# Railway'de config.php Git'te yoksa environment variable'lardan üret.
if [ ! -f config.php ]; then
  BASE="${BASE_URL:-https://${RAILWAY_PUBLIC_DOMAIN}}"

  cat > config.php << EOF
<?php
class Config
{
    const BASE_URL = '${BASE}';
    const LANGUAGE = 'turkish';
    const DEBUG_MODE = ${DEBUG_MODE:-true};

    const DB_HOST = '${MYSQLHOST:-mysql.railway.internal}';
    const DB_NAME = '${MYSQLDATABASE:-railway}';
    const DB_USERNAME = '${MYSQLUSER:-root}';
    const DB_PASSWORD = '${MYSQLPASSWORD}';

    const GOOGLE_SYNC_FEATURE = false;
    const GOOGLE_CLIENT_ID = '';
    const GOOGLE_CLIENT_SECRET = '';
}
EOF
fi

exec php -S "0.0.0.0:${PORT:-8080}" index.php
