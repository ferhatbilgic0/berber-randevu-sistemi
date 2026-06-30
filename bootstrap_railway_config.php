<?php
/**
 * Railway ortamında config.php yoksa environment variable'lardan üretir.
 */
function bootstrap_railway_config(string $configPath): void
{
    if (file_exists($configPath)) {
        return;
    }

    if (!getenv('RAILWAY_ENVIRONMENT') && !getenv('RAILWAY_PUBLIC_DOMAIN')) {
        return;
    }

    $baseUrl = getenv('BASE_URL') ?: ('https://' . getenv('RAILWAY_PUBLIC_DOMAIN'));
    $debugMode = filter_var(getenv('DEBUG_MODE') ?: 'true', FILTER_VALIDATE_BOOLEAN) ? 'true' : 'false';

    $configContent = '<?php' . PHP_EOL
        . 'class Config' . PHP_EOL
        . '{' . PHP_EOL
        . '    const BASE_URL = ' . var_export($baseUrl, true) . ';' . PHP_EOL
        . '    const LANGUAGE = ' . var_export('turkish', true) . ';' . PHP_EOL
        . '    const DEBUG_MODE = ' . $debugMode . ';' . PHP_EOL
        . PHP_EOL
        . '    const DB_HOST = ' . var_export(getenv('MYSQLHOST') ?: 'mysql.railway.internal', true) . ';' . PHP_EOL
        . '    const DB_NAME = ' . var_export(getenv('MYSQLDATABASE') ?: 'railway', true) . ';' . PHP_EOL
        . '    const DB_USERNAME = ' . var_export(getenv('MYSQLUSER') ?: 'root', true) . ';' . PHP_EOL
        . '    const DB_PASSWORD = ' . var_export(getenv('MYSQLPASSWORD') ?: '', true) . ';' . PHP_EOL
        . PHP_EOL
        . '    const GOOGLE_SYNC_FEATURE = false;' . PHP_EOL
        . "    const GOOGLE_CLIENT_ID = '';" . PHP_EOL
        . "    const GOOGLE_CLIENT_SECRET = '';" . PHP_EOL
        . '}' . PHP_EOL;

    file_put_contents($configPath, $configContent);
}
