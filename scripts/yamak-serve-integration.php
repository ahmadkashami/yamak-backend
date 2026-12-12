<?php
// Permanent guarded integration server launcher (ENV-02/ENV-04.2). No DB mutation.
$root = dirname(__DIR__);
chdir($root);

$host = $argv[1] ?? '127.0.0.1';
$port = (string)($argv[2] ?? '8000');
if (!in_array($host, ['127.0.0.1', 'localhost', '::1'], true)) {
    fwrite(STDERR, "INTEGRATION SAFETY GATE: host must be local (127.0.0.1/localhost/::1).\n");
    exit(1);
}
if (!ctype_digit($port)) {
    fwrite(STDERR, "INTEGRATION SAFETY GATE: invalid port.\n");
    exit(1);
}

$envFile = $root . DIRECTORY_SEPARATOR . '.env.integration';
if (!is_file($envFile)) {
    fwrite(STDERR, "INTEGRATION SAFETY GATE: .env.integration is missing. Copy from .env.integration.example.\n");
    exit(1);
}

$env = [];
foreach (file($envFile, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) ?: [] as $line) {
    $line = trim($line);
    if ($line === '' || str_starts_with($line, '#') || !str_contains($line, '=')) continue;
    [$k,$v] = explode('=', $line, 2);
    $env[trim($k)] = trim($v, " \t\n\r\0\x0B\"'");
}

$required = [
    'APP_ENV' => 'integration',
    'DB_CONNECTION' => 'mysql',
    'DB_HOST' => '127.0.0.1',
    'DB_PORT' => '3306',
    'DB_DATABASE' => 'yamak_integration_test',
];
foreach ($required as $key => $expected) {
    $actual = $env[$key] ?? null;
    if ($actual !== $expected) {
        fwrite(STDERR, "INTEGRATION SAFETY GATE: {$key} must be {$expected} in .env.integration.\n");
        exit(1);
    }
}
foreach (['DATABASE_URL','DB_SOCKET'] as $key) {
    $actual = $env[$key] ?? '';
    if (trim((string)$actual) !== '') {
        fwrite(STDERR, "INTEGRATION SAFETY GATE: {$key} must be empty for fixed integration runtime.\n");
        exit(1);
    }
}

// Fail closed on cached config. Do NOT auto-clear: shared project dir may be used by other processes.
$configCachePath = $env['APP_CONFIG_CACHE'] ?? getenv('APP_CONFIG_CACHE') ?: ($root . DIRECTORY_SEPARATOR . 'bootstrap' . DIRECTORY_SEPARATOR . 'cache' . DIRECTORY_SEPARATOR . 'config.php');
if (is_string($configCachePath) && $configCachePath !== '' && is_file($configCachePath)) {
    fwrite(STDERR, "INTEGRATION SAFETY GATE: cached config exists. Refusing to start because cached config can select an unsafe environment.\n");
    fwrite(STDERR, "Operator action (controlled): stop unrelated processes using this backend directory, review cache, then run 'php artisan config:clear --env=integration' manually before retrying.\n");
    exit(1);
}

// Sanitized policy check (config-level). No password output.
passthru('php artisan yamak:env-check --mode=integration --env=integration', $checkCode);
if ($checkCode !== 0) {
    fwrite(STDERR, "INTEGRATION SAFETY GATE: env check failed; refusing to start server.\n");
    exit($checkCode);
}

$cmd = 'php artisan serve --host=' . escapeshellarg($host) . ' --port=' . escapeshellarg($port) . ' --env=integration';
fwrite(STDOUT, "Starting guarded YAMAK integration server (env=integration, db=yamak_integration_test, host={$host}, port={$port}).\n");
fwrite(STDOUT, "Note: runtime request-process DB identity is verified on DB connection establishment by application guard; ENV-04.3 will perform guarded runtime proof.\n");
passthru($cmd, $serveCode);
exit($serveCode);
