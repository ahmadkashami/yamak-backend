<?php
// Permanent guarded PHPUnit launcher (ENV-04.6). No DB creation/migration outside PHPUnit.
// Supports --verify-only (no PHPUnit, no DB connect) for guarded prerequisite verification.

use App\Support\TestExecutionGuard;
use App\Support\ServerIdentityCandidate;

$root = dirname(__DIR__);
chdir($root);

$argvList = array_slice($argv, 1);
$verifyOnly = false;
$verifyDb = false;
$collectIdentity = false;
$passthruArgs = [];
foreach ($argvList as $arg) {
    if ($arg === '--collect-server-identity') {
        $collectIdentity = true;
        continue;
    }
    if ($arg === '--verify-only') {
        $verifyOnly = true;
        continue;
    }
    if ($arg === '--verify-db') {
        $verifyDb = true;
        continue;
    }
    $passthruArgs[] = $arg;
}

$candidateOverrides = [];
if ($collectIdentity) {
    foreach (['APP_ENV', 'DB_CONNECTION', 'DB_HOST', 'DB_PORT', 'DB_DATABASE', 'DATABASE_URL', 'DB_SOCKET'] as $key) {
        $candidateOverrides[$key] = [getenv($key), $_ENV[$key] ?? null, $_SERVER[$key] ?? null];
    }
}

$settings = [
    'APP_BASE_PATH' => $root,
    'APP_ENV' => 'testing',
    'DB_CONNECTION' => 'mysql',
    'DB_DATABASE' => 'yamak_test_disposable',
    'DB_HOST' => '127.0.0.1',
    'DB_PORT' => '3306',
    'DATABASE_URL' => '',
    'DB_SOCKET' => '',
    'DB_FOREIGN_KEYS' => '1',
    'BCRYPT_ROUNDS' => '4',
    'MAIL_MAILER' => 'array',
    'CACHE_DRIVER' => 'array',
    'CACHE_STORE' => 'array',
    'QUEUE_CONNECTION' => 'sync',
    'SESSION_DRIVER' => 'array',
    'TELESCOPE_ENABLED' => 'false',
    'FILESYSTEM_DISK' => 'local',
    'BROADCAST_CONNECTION' => 'log',
    'BROADCAST_DRIVER' => 'log',
    'LOG_CHANNEL' => 'stderr',
    'LOG_DEPRECATIONS_CHANNEL' => 'null',
];
foreach ($settings as $key => $value) {
    putenv($key.'='.$value);
    $_ENV[$key] = $value;
    $_SERVER[$key] = $value;
}

require $root.'/vendor/autoload.php';

try {
    if ($collectIdentity && $argvList !== ['--collect-server-identity']) {
        throw new RuntimeException('Candidate collection must be selected alone; no other arguments are supported.');
    }
    if ($collectIdentity) {
        ServerIdentityCandidate::assertOverrides($candidateOverrides);
    }
    if ($verifyDb && ! $verifyOnly) {
        throw new RuntimeException('--verify-db requires --verify-only.');
    }
    TestExecutionGuard::preflight($root, $passthruArgs);
    TestExecutionGuard::acquire();
    if ($collectIdentity) {
        try {
            fwrite(STDOUT, json_encode(ServerIdentityCandidate::collect(), JSON_THROW_ON_ERROR | JSON_UNESCAPED_SLASHES).PHP_EOL);
        } finally {
            TestExecutionGuard::release();
        }
        exit(0); // Candidate collection can never reach bootstrap or PHPUnit.
    }
    $details = ['actual_database' => 'not-checked', 'table_count' => null];
    if ($verifyDb) {
        // Verify-only has no test lifecycle. Tests verify each application in TestCase.
        $app = require $root.'/tests/bootstrap.php';
        $details = $app->make('yamak.testing.verification');
    } elseif (! $verifyOnly) {
        TestExecutionGuard::approvedServer();
    }
    $report = array_merge([
        'gate' => 'passed',
        'verify_only' => $verifyOnly,
        'environment' => isset($app) ? $app->environment() : 'testing',
        'database_target' => 'yamak_test_disposable',
        'exclusive_lock' => TestExecutionGuard::LOCK,
        'exclusive_lock_status' => 'acquired_nonblocking',
        'lock_owner_pid' => getmypid(),
        'phpunit_started' => false,
        'verification_stage' => isset($app) ? 'effective-application' : 'pre-bootstrap',
    ], $details);
    fwrite(STDOUT, json_encode($report, JSON_UNESCAPED_SLASHES).PHP_EOL);
    if ($verifyOnly) {
        $exitCode = 0;
    } else {
        TestExecutionGuard::assertOwned();
        $argvForPhpUnit = array_merge(['phpunit', '--configuration', $root.'/phpunit.xml', '--do-not-cache-result'], $passthruArgs);
        $exitCode = (int) (new \PHPUnit\TextUI\Application())->run($argvForPhpUnit);
    }
} catch (Throwable $exception) {
    fwrite(STDERR, "Pre-execution gate failed; no further tests started.\n".$exception->getMessage()."\n");
    $exitCode = 1;
} finally {
    TestExecutionGuard::release();
}
exit($exitCode);
