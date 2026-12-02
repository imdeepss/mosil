<?php
// Load .env file (supports # and ; comments without INI syntax errors)
$envFile = __DIR__ . '/../.env';
if (file_exists($envFile)) {
    $lines = file($envFile, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
    if ($lines !== false) {
        foreach ($lines as $line) {
            $trimmed = trim($line);
            if ($trimmed === '' || $trimmed[0] === '#' || $trimmed[0] === ';') {
                continue;
            }
            if (strpos($trimmed, '=') === false) {
                continue;
            }
            list($key, $value) = explode('=', $trimmed, 2);
            $key = trim($key);
            $value = trim($value);
            if (
                strlen($value) >= 2 &&
                (($value[0] === '"' && $value[strlen($value) - 1] === '"') ||
                 ($value[0] === "'" && $value[strlen($value) - 1] === "'"))
            ) {
                $value = substr($value, 1, -1);
            }
            $_ENV[$key] = $value;
            putenv("$key=$value");
        }
    }
}

// Function to get env value with fallback
function env($key, $default = null)
{
    if (isset($_ENV[$key]))
        return $_ENV[$key];
    $val = getenv($key);
    return $val !== false ? $val : $default;
}

// Environment
define('APP_ENV', env('APP_ENV', 'production'));
define('APP_DEBUG', env('APP_DEBUG', false));

// Site Configuration
define('SITE_NAME', env('SITE_NAME', 'MOSIL Lubricants'));
define('SITE_URL', env('SITE_URL', 'http://localhost/mosil-new'));
define('BASE_URL', SITE_URL . '/');
define('HOME_URL', BASE_URL);

// Email Configuration
define('ADMIN_EMAIL', env('ADMIN_EMAIL', 'enquiry@mosil.com'));
define('CAREER_EMAIL', env('CAREER_EMAIL', 'resume@mosil.com'));
if (env('SMTP_HOST')) define('SMTP_HOST', env('SMTP_HOST'));
if (env('SMTP_PORT')) define('SMTP_PORT', env('SMTP_PORT'));
if (env('SMTP_SECURE')) define('SMTP_SECURE', env('SMTP_SECURE'));
if (env('SMTP_USER')) define('SMTP_USER', env('SMTP_USER'));
if (env('SMTP_PASS')) define('SMTP_PASS', env('SMTP_PASS'));
if (env('SMTP_FROM_EMAIL')) define('SMTP_FROM_EMAIL', env('SMTP_FROM_EMAIL'));
if (env('SMTP_FROM_NAME')) define('SMTP_FROM_NAME', env('SMTP_FROM_NAME'));

// Database Configuration
define('DB_HOST', env('DB_HOST', 'localhost'));
define('DB_USER', env('DB_USER', 'root'));
define('DB_PASS', env('DB_PASS', ''));
define('DB_NAME', env('DB_NAME', 'u698941191_mosil'));

// Salesforce Configuration
define('SF_CLIENT_ID', env('SF_CLIENT_ID', ''));
define('SF_CLIENT_SECRET', env('SF_CLIENT_SECRET', ''));
define('SF_TOKEN_URL', env('SF_TOKEN_URL', 'https://mosil.my.salesforce.com/services/oauth2/token'));
define('SF_LEAD_URL', env('SF_LEAD_URL', 'https://mosil.my.salesforce.com/services/data/v62.0/sobjects/Lead/'));

// Error Reporting
if (APP_DEBUG) {
    ini_set('display_errors', 1);
    ini_set('display_startup_errors', 1);
    error_reporting(E_ALL);
} else {
    ini_set('display_errors', 0);
    ini_set('display_startup_errors', 0);
    error_reporting(0);
}

// Session Configuration
define('SESSION_TIMEOUT', 1800); // 30 minutes

// Database Connection
require_once 'db.php';
?>