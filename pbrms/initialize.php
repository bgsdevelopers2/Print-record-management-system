<?php
// Load .env file if present (for local development)
$envPaths = [__DIR__ . '/.env', dirname(__DIR__) . '/.env'];
foreach ($envPaths as $envFile) {
    if (is_file($envFile) && is_readable($envFile)) {
        $lines = file($envFile, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
        foreach ($lines as $line) {
            $line = trim($line);
            if ($line === '' || strpos($line, '#') === 0 || strpos($line, '=') === false) {
                continue;
            }
            list($name, $val) = explode('=', $line, 2);
            $name = trim($name);
            $val = trim($val, " \t\n\r\0\x0B\"'");
            if ($name !== '' && getenv($name) === false) {
                putenv("{$name}={$val}");
                $_ENV[$name] = $val;
            }
        }
        break;
    }
}

$dev_data = array('id'=>'-1','firstname'=>'Developer','lastname'=>'','username'=>'dev_oretnom','password'=>'5da283a2d990e8d8512cf967df5bc0d0','last_login'=>'','date_updated'=>'','date_added'=>'');

if(!defined('base_app')) define('base_app', str_replace('\\','/',__DIR__).'/' );

if(!defined('base_url')) {
    $envBaseUrl = getenv('BASE_URL');
    if ($envBaseUrl !== false && $envBaseUrl !== '') {
        $detectedUrl = rtrim($envBaseUrl, '/') . '/';
    } elseif (!empty($_SERVER['HTTP_HOST'])) {
        $proto = 'http';
        if (!empty($_SERVER['HTTP_X_FORWARDED_PROTO'])) {
            $proto = explode(',', $_SERVER['HTTP_X_FORWARDED_PROTO'])[0];
        } elseif (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') {
            $proto = 'https';
        }
        $docRoot = !empty($_SERVER['DOCUMENT_ROOT']) ? rtrim(str_replace('\\', '/', realpath($_SERVER['DOCUMENT_ROOT']) ?: $_SERVER['DOCUMENT_ROOT']), '/') : '';
        $appPath = rtrim(str_replace('\\', '/', realpath(__DIR__) ?: __DIR__), '/');
        $subPath = '';
        if ($docRoot !== '' && strpos($appPath, $docRoot) === 0) {
            $subPath = substr($appPath, strlen($docRoot));
        }
        $subPath = '/' . ltrim($subPath, '/');
        if ($subPath !== '/') {
            $subPath = rtrim($subPath, '/') . '/';
        }
        $detectedUrl = trim($proto) . '://' . $_SERVER['HTTP_HOST'] . $subPath;
    } else {
        $detectedUrl = 'http://localhost/pbrms/';
    }
    define('base_url', $detectedUrl);
}

if(!defined('dev_data')) define('dev_data',$dev_data);

// Cloudflare D1 Configuration
if(!defined('CF_ACCOUNT_ID')) define('CF_ACCOUNT_ID', getenv('CF_ACCOUNT_ID') ?: '');
if(!defined('CF_D1_DATABASE_ID')) define('CF_D1_DATABASE_ID', getenv('CF_D1_DATABASE_ID') ?: '');
if(!defined('CF_API_TOKEN')) define('CF_API_TOKEN', getenv('CF_API_TOKEN') ?: '');
if(!defined('DB_DRIVER')) define('DB_DRIVER', (CF_ACCOUNT_ID && CF_D1_DATABASE_ID && CF_API_TOKEN) ? 'd1' : (getenv('DB_DRIVER') ?: 'mysql'));

// Legacy MySQL fallback constants
if(!defined('DB_SERVER')) define('DB_SERVER', getenv('DB_SERVER') ?: "localhost");
if(!defined('DB_USERNAME')) define('DB_USERNAME', getenv('DB_USERNAME') ?: "root");
if(!defined('DB_PASSWORD')) define('DB_PASSWORD', getenv('DB_PASSWORD') ?: "");
if(!defined('DB_NAME')) define('DB_NAME', getenv('DB_NAME') ?: "pbrms_db");
?>
