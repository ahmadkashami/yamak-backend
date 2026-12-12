<?php

namespace App\Support;

use PDO;
use RuntimeException;

final class ServerIdentityCandidate
{
    private const IDENTITY_SQL = 'SELECT DATABASE() AS actual_database, @@hostname AS hostname, @@port AS port, @@server_id AS server_id, @@datadir AS datadir, @@version AS version, @@version_comment AS version_comment';
    private const TABLE_COUNT_SQL = 'SELECT COUNT(*) FROM information_schema.tables WHERE table_schema = ?';

    public static function collect(): array
    {
        TestExecutionGuard::assertOwned();
        if (PHP_OS_FAMILY !== 'Windows') {
            throw new RuntimeException('Candidate collection supports only the approved Windows host.');
        }
        $root = dirname(__DIR__, 2);
        TestExecutionGuard::preflight($root, []);
        $listener = self::inspectListener();

        // Load credentials/configuration without providers, test bootstrap or a DB manager.
        // This restricted collector is deliberately separate from baseline-required testing.
        $app = require $root.'/bootstrap/app.php';
        $app->bootstrapWith([\Illuminate\Foundation\Bootstrap\LoadEnvironmentVariables::class, \Illuminate\Foundation\Bootstrap\LoadConfiguration::class]);
        if ($app->environment() !== 'testing' || config('database.default') !== 'mysql') {
            throw new RuntimeException('Candidate collection requires effective testing/mysql configuration.');
        }
        $config = config('database.connections.mysql');
        self::assertConfiguration($config);
        TestExecutionGuard::assertOwned();
        $pdo = null;
        $statement = null;
        try {
            $pdo = new PDO('mysql:host=127.0.0.1;port=3306;dbname=yamak_test_disposable;charset=utf8mb4', (string) ($config['username'] ?? ''), (string) ($config['password'] ?? ''), [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_TIMEOUT => 5,
                PDO::ATTR_PERSISTENT => false,
                PDO::MYSQL_ATTR_MULTI_STATEMENTS => false,
            ]);
            $statement = $pdo->query(self::IDENTITY_SQL);
            $identity = $statement->fetch(PDO::FETCH_ASSOC);
            $statement->closeCursor();
            if (! is_array($identity)) {
                throw new RuntimeException('Candidate identity query returned no row.');
            }
            // Validate identity before reading metadata; no unrelated schema is inspected.
            self::validateOutput(array_merge($identity, ['table_count' => 0]));
            $statement = $pdo->prepare(self::TABLE_COUNT_SQL);
            $statement->execute([DatabaseSafety::TEST_DISPOSABLE_DATABASE]);
            $identity['table_count'] = $statement->fetchColumn();
            $statement->closeCursor();
            TestExecutionGuard::assertOwned();
            // Detect a changed listener/process during collection as well.
            if (self::inspectListener() !== $listener) {
                throw new RuntimeException('Local listener changed during candidate collection.');
            }
            return array_merge(self::validateOutput($identity), ['listener' => $listener, 'exclusive_lock' => TestExecutionGuard::LOCK]);
        } catch (\PDOException $exception) {
            throw new RuntimeException('Restricted candidate connection or identity query failed; no candidate returned.');
        } finally {
            $statement = null;
            $pdo = null; // Close all PDO references before launcher releases the lock.
        }
    }

    public static function assertConfiguration(array $config): void
    {
        DatabaseSafety::assertTestingConnectionConfigurationAllowed($config, 'server identity candidate');
        if (($config['driver'] ?? null) !== 'mysql' || ($config['host'] ?? null) !== '127.0.0.1'
            || (string) ($config['port'] ?? '') !== '3306'
            || ($config['database'] ?? null) !== DatabaseSafety::TEST_DISPOSABLE_DATABASE) {
            throw new RuntimeException('Candidate collection requires the fixed approved MySQL endpoint/database.');
        }
    }

    public static function assertOverrides(array $values): void
    {
        $expected = ['APP_ENV' => 'testing', 'DB_CONNECTION' => 'mysql', 'DB_HOST' => '127.0.0.1', 'DB_PORT' => '3306', 'DB_DATABASE' => DatabaseSafety::TEST_DISPOSABLE_DATABASE, 'DATABASE_URL' => '', 'DB_SOCKET' => ''];
        foreach ($expected as $key => $value) {
            foreach ($values[$key] ?? [] as $actual) {
                if ($actual !== false && $actual !== null && (string) $actual !== $value) {
                    throw new RuntimeException('Unexpected candidate environment override: '.$key);
                }
            }
        }
    }

    public static function validateListener(array $listener): array
    {
        $path = strtolower(str_replace('\\', '/', (string) ($listener['executable'] ?? '')));
        $address = $listener['address'] ?? null;
        if (! in_array($address, ['0.0.0.0', '127.0.0.1'], true) || ($listener['port'] ?? null) !== 3306
            || ! is_int($listener['pid'] ?? null) || $listener['pid'] <= 0
            || $path !== 'c:/xampp_new/mysql/bin/mysqld.exe') {
            throw new RuntimeException('Local MySQL listener/executable is not the approved installation.');
        }
        return ['address' => $address, 'port' => 3306, 'pid' => $listener['pid'], 'executable' => $path];
    }

    public static function validateOutput(array $identity): array
    {
        $keys = ['hostname', 'port', 'server_id', 'datadir', 'version', 'version_comment', 'actual_database', 'table_count'];
        if (array_diff($keys, array_keys($identity)) || array_diff(array_keys($identity), $keys)) {
            throw new RuntimeException('Incomplete or unexpected candidate identity fields.');
        }
        foreach ($identity as $key => $value) {
            if ((! is_string($value) && ! is_int($value)) || (string) $value === '' || strlen((string) $value) > 512
                || preg_match('/[\x00-\x1f\x7f]/', (string) $value)) {
                throw new RuntimeException('Invalid candidate identity field: '.$key);
            }
            $identity[$key] = (string) $value;
        }
        DatabaseSafety::assertActualDatabaseConnection(DatabaseSafety::TEST_DISPOSABLE_DATABASE, $identity['actual_database'], 'candidate-only');
        $directory = strtolower(rtrim(str_replace('\\', '/', $identity['datadir']), '/'));
        if ($identity['port'] !== '3306' || ! ctype_digit($identity['server_id']) || ! ctype_digit($identity['table_count'])
            || $directory !== 'c:/xampp_new/mysql/data') {
            throw new RuntimeException('Candidate identity conflicts with the approved endpoint/data directory.');
        }
        return array_merge(['status' => 'UNAPPROVED_CANDIDATE', 'phpunit_started' => false], $identity);
    }

    private static function inspectListener(): array
    {
        $script = <<<'POWERSHELL'
$ErrorActionPreference = 'Stop'
$rows = @(& 'C:\Windows\System32\netstat.exe' -ano -p tcp)
if ($LASTEXITCODE -ne 0) { throw 'Listener inventory failed' }
$listeners = @($rows | ForEach-Object {
    if ($_ -match '^\s*TCP\s+(0\.0\.0\.0|127\.0\.0\.1):3306\s+\S+\s+LISTENING\s+(\d+)\s*$') {
        [pscustomobject]@{ address=$Matches[1]; port=3306; pid=[int]$Matches[2] }
    }
})
if ($listeners.Count -ne 1) { throw 'Missing or ambiguous approved IPv4 listener' }
$listener = $listeners[0]
$process = Get-Process -Id $listener.pid -ErrorAction Stop
if (-not $process.Path) { throw 'Executable identity unavailable' }
@{ address=$listener.address; port=$listener.port; pid=$listener.pid; executable=$process.Path } | ConvertTo-Json -Compress
POWERSHELL;
        $process = proc_open(['C:/Windows/System32/WindowsPowerShell/v1.0/powershell.exe', '-NoLogo', '-NoProfile', '-NonInteractive', '-Command', $script], [0 => ['pipe', 'r'], 1 => ['pipe', 'w'], 2 => ['pipe', 'w']], $pipes);
        if (! is_resource($process)) {
            throw new RuntimeException('Cannot inspect local listener without elevation.');
        }
        fclose($pipes[0]);
        $output = stream_get_contents($pipes[1]);
        stream_get_contents($pipes[2]); // Do not forward arbitrary OS diagnostics or secrets.
        fclose($pipes[1]);
        fclose($pipes[2]);
        if (proc_close($process) !== 0) {
            throw new RuntimeException('Local listener/executable corroboration failed; no connection attempted.');
        }
        $listener = json_decode($output, true, 512, JSON_THROW_ON_ERROR);
        if (! is_array($listener)) {
            throw new RuntimeException('Invalid local listener evidence.');
        }
        return self::validateListener($listener);
    }
}
