
<?php
$envPath = dirname(__DIR__) . '/.env';

if (!file_exists($envPath)) {
    throw new RuntimeException('.env file not found.');
}

$envValues = parse_ini_file($envPath, false, INI_SCANNER_RAW);

if ($envValues === false) {
    throw new RuntimeException('Unable to read .env file.');
}

foreach ($envValues as $key => $value) {
    putenv("$key=$value");
    $_ENV[$key] = $value;
}

function env_value(string $key, string $default = ''): string {
    $value = getenv($key);
    return $value === false ? $default : $value;
}
