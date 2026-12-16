<?php
declare(strict_types=1);

define('APP_NAME', 'MT5 Personal VPS');
define('STORAGE_DIR', dirname(__DIR__) . '/storage');
define('SQLITE_PATH', STORAGE_DIR . '/vps.sqlite');
define('JSON_FALLBACK_PATH', STORAGE_DIR . '/vps_fallback.json');

// Security: Only the one-way SHA-256 hash of VPS_API_KEY is stored here (zero plaintext secret in repo).
// Optional runtime override: create public/storage/vps_secret.php returning ['vps_api_key_hash' => hash('sha256', 'your-key')].
$runtimeSecretFile = STORAGE_DIR . '/vps_secret.php';
$runtimeOverride = is_file($runtimeSecretFile) ? (require $runtimeSecretFile) : [];

$envKey = getenv('VPS_API_KEY');
$vpsKeyHash = $runtimeOverride['vps_api_key_hash']
    ?? ($envKey ? hash('sha256', $envKey) : 'b963dc9b006da0b6e27e558c4672feeb5c2b92b84f60a400ad505ea6a9b82a02');

define('VPS_API_KEY_SHA256', $vpsKeyHash);

// Default seeded admin credential hash (PBKDF2-SHA256, never plaintext in repo)
define('DEFAULT_ADMIN_USERNAME', 'admin');
define('DEFAULT_ADMIN_EMAIL', 'admin@ponnostack.shop');
define(
    'DEFAULT_ADMIN_PASSWORD_HASH',
    'pbkdf2_sha256$100000$d4f3f803f3ba87c5702a1c84536cd038$3620e13a04b78b6177bb1d9ad0ca7b062590773f419c080a0acb78ae65e05c91'
);

define('TOKEN_TTL_SECONDS', 86400 * 7); // 7 days
define('OFFLINE_THRESHOLD_SECONDS', 25);
define('ACTION_REQUIRED_OFFLINE_SECONDS', 21600); // 6 hours
define('VALID_VPS_MODES', ['SCHEDULED_10_22', 'FULL_24_7']);
define('DEFAULT_KWH_RATE_BDT', 11.0);
define('NIGHT_SLEEP_WATTS', 0.8);

function normalize_vps_mode(string $mode): string {
    $m = strtoupper(trim($mode));
    if ($m === 'SCHEDULED_11_20' || $m === 'SCHEDULED_12_20' || $m === 'SCHEDULED_12_21' || $m === 'SCHEDULED_10_22') {
        return 'SCHEDULED_10_22';
    }
    if ($m === 'FULL_24_7') {
        return 'FULL_24_7';
    }
    return 'SCHEDULED_10_22';
}

function verify_vps_key(?string $incoming): bool {
    if ($incoming === null || $incoming === '') {
        return false;
    }
    return hash_equals(VPS_API_KEY_SHA256, hash('sha256', $incoming));
}

function hash_user_password(string $password): string {
    if (function_exists('password_hash')) {
        return password_hash($password, PASSWORD_DEFAULT);
    }
    $salt = bin2hex(random_bytes(16));
    $dk = hash_pbkdf2('sha256', $password, $salt, 100000);
    return "pbkdf2_sha256\$100000\${$salt}\${$dk}";
}

function verify_user_password(string $password, string $storedHash): bool {
    if (strpos($storedHash, 'pbkdf2_sha256$') === 0) {
        $parts = explode('$', $storedHash);
        if (count($parts) !== 4) {
            return false;
        }
        $iterations = (int)$parts[1];
        $salt = $parts[2];
        $expected = $parts[3];
        $calc = hash_pbkdf2('sha256', $password, $salt, $iterations);
        return hash_equals($expected, $calc);
    }
    return password_verify($password, $storedHash);
}
