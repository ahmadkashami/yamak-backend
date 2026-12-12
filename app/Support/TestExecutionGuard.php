<?php

namespace App\Support;

use RuntimeException;

final class TestExecutionGuard
{
    // Host policy, deliberately independent of the checkout and process environment.
    public const DIRECTORY = 'D:/AALYASSIN/Projects/work/YamakProject/.yamak-test-locks';
    public const LOCK = self::DIRECTORY.'/yamak_test_disposable.lock';
    public const SERVER_BASELINE = self::DIRECTORY.'/mysql-server-approved.json';

    private static $handle = null;
    private static ?int $owner = null;

    public static function acquire(): void
    {
        if (self::$owner === getmypid() && is_resource(self::$handle)) {
            return;
        }

        $directory = realpath(self::DIRECTORY);
        if (PHP_OS_FAMILY !== 'Windows' || $directory === false
            || strcasecmp(str_replace('\\', '/', $directory), self::DIRECTORY) !== 0
            || ! is_writable($directory) || is_link(self::DIRECTORY) || is_link(self::LOCK)) {
            throw new RuntimeException('Canonical test lock directory missing, inaccessible or ambiguous; no fallback allowed.');
        }

        $handle = @fopen(self::LOCK, 'c+');
        if ($handle === false) {
            throw new RuntimeException('Cannot open canonical test lock.');
        }
        if (! flock($handle, LOCK_EX | LOCK_NB)) {
            fclose($handle);
            throw new RuntimeException('Exclusive test lock is held for yamak_test_disposable.');
        }
        self::$handle = $handle;
        self::$owner = getmypid();
        register_shutdown_function([self::class, 'release']);
    }

    public static function assertOwned(): void
    {
        if (self::$owner !== getmypid() || ! is_resource(self::$handle)) {
            throw new RuntimeException('Current process does not own the canonical test lock.');
        }
    }

    public static function release(): void
    {
        if (self::$owner === getmypid() && is_resource(self::$handle)) {
            flock(self::$handle, LOCK_UN);
            fclose(self::$handle);
        }
        self::$handle = null;
        self::$owner = null;
    }

    public static function preflight(string $root, array $arguments): void
    {
        foreach ([getenv('APP_BASE_PATH'), $_ENV['APP_BASE_PATH'] ?? null, $_SERVER['APP_BASE_PATH'] ?? null] as $base) {
            if ($base && realpath($base) !== realpath($root)) {
                throw new RuntimeException('APP_BASE_PATH must identify this checkout.');
            }
        }
        $caches = [$root.'/bootstrap/cache/config.php', getenv('APP_CONFIG_CACHE'), $_ENV['APP_CONFIG_CACHE'] ?? null, $_SERVER['APP_CONFIG_CACHE'] ?? null];
        foreach (array_unique(array_filter($caches)) as $cache) {
            if (file_exists($cache) || is_link($cache)) {
                throw new RuntimeException('Unexpected cached configuration; refusing without deletion.');
            }
        }
        $arguments = array_values($arguments);
        foreach ($arguments as $index => $argument) {
            if ($argument === '-c' || $argument === '--configuration' || str_starts_with($argument, '--configuration=')) {
                $path = str_contains($argument, '=') ? substr($argument, strpos($argument, '=') + 1) : ($arguments[$index + 1] ?? '');
                if (realpath($path) !== realpath($root.'/phpunit.xml')) {
                    throw new RuntimeException('Only canonical phpunit.xml is supported.');
                }
                continue;
            }
            if (preg_match('/^(--(parallel|processes|process-isolation|runner|bootstrap|no-configuration|extension)(=|$)|-c.|-p)/', $argument)) {
                throw new RuntimeException('Unsupported execution mode or configuration override. Use canonical phpunit.xml in one process.');
            }
        }
        if (function_exists('__phpunit_run_isolated_test') || getenv('TEST_TOKEN') !== false || getenv('UNIQUE_TEST_TOKEN') !== false) {
            throw new RuntimeException('Parallel/process-isolated execution is unsupported.');
        }
        $xml = simplexml_load_file($root.'/phpunit.xml', 'SimpleXMLElement', LIBXML_NONET);
        if ($xml === false || (string) $xml['processIsolation'] === 'true' || (string) $xml['processIsolation'] === '1'
            || (string) $xml['bootstrap'] !== 'tests/bootstrap.php') {
            throw new RuntimeException('Unsupported PHPUnit configuration.');
        }
        // Reject isolation metadata before any test class or application is loaded.
        foreach (new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator($root.'/tests', \FilesystemIterator::SKIP_DOTS)) as $file) {
            if ($file->getExtension() === 'php' && preg_match('/RunInSeparateProcess|RunTestsInSeparateProcesses|RunClassInSeparateProcess|@runInSeparateProcess|@runTestsInSeparateProcesses|@runClassInSeparateProcess/i', file_get_contents($file->getPathname()))) {
                throw new RuntimeException('Process-isolation metadata is unsupported.');
            }
        }
        DatabaseSafety::assertPreBootstrapTestingEnvironment();
    }

    public static function assertPhpUnitConfiguration(): void
    {
        // Registry is initialized before the supported direct PHPUnit bootstrap.
        try {
            $configuration = \PHPUnit\TextUI\Configuration\Registry::get();
        } catch (\TypeError|\AssertionError $exception) {
            return; // Offline bootstrap or launcher, before PHPUnit exists.
        }
        if ($configuration->processIsolation() || ! $configuration->hasConfigurationFile()
            || realpath($configuration->configurationFile()) !== realpath(dirname(__DIR__, 2).'/phpunit.xml')
            || ! $configuration->hasBootstrap()
            || realpath($configuration->bootstrap()) !== realpath(dirname(__DIR__, 2).'/tests/bootstrap.php')) {
            throw new RuntimeException('Only canonical, single-process PHPUnit configuration is supported.');
        }
    }

    public static function approvedServer(): array
    {
        if (! is_file(self::SERVER_BASELINE) || is_link(self::SERVER_BASELINE)) {
            throw new RuntimeException('Approved MySQL server identity baseline missing; controlled owner enrollment required before connecting.');
        }
        $baseline = json_decode(file_get_contents(self::SERVER_BASELINE), true, 512, JSON_THROW_ON_ERROR);
        $keys = ['hostname', 'port', 'server_id', 'datadir', 'version', 'version_comment'];
        if (! is_array($baseline) || array_diff($keys, array_keys($baseline)) || array_diff(array_keys($baseline), $keys)) {
            throw new RuntimeException('Invalid approved MySQL identity baseline.');
        }
        foreach ($baseline as $value) {
            if (! is_string($value) || trim($value) === '') {
                throw new RuntimeException('Ambiguous approved MySQL identity baseline.');
            }
        }
        if ($baseline['port'] !== '3306') {
            throw new RuntimeException('Approved MySQL baseline port must be 3306.');
        }
        return $baseline;
    }

    public static function verifyDatabase(): array
    {
        self::assertOwned();
        DatabaseSafety::assertSafeTestingEnvironment();
        $baseline = self::approvedServer(); // Fail before opening PDO when not enrolled.
        $manager = app('db');
        if (! $manager instanceof SafeDatabaseManager || config('database.default') !== 'mysql') {
            throw new RuntimeException('Fixed MySQL SafeDatabaseManager is required.');
        }
        try {
            $connection = $manager->connection('mysql');
            DatabaseSafety::assertTestingConnectionAllowed('mysql', $connection->getConfig());
            $identity = (array) $connection->selectOne('SELECT DATABASE() AS database_name, @@hostname AS hostname, @@port AS port, @@server_id AS server_id, @@datadir AS datadir, @@version AS version, @@version_comment AS version_comment', [], false);
            DatabaseSafety::assertActualDatabaseConnection(DatabaseSafety::TEST_DISPOSABLE_DATABASE, $identity['database_name'] ?? null, 'guarded-testing');
            foreach ($baseline as $key => $value) {
                if ((string) ($identity[$key] ?? '') !== $value) {
                    throw new RuntimeException('Connected MySQL server differs from approved identity baseline: '.$key);
                }
            }
            $count = $connection->selectOne('SELECT COUNT(*) AS table_count FROM information_schema.tables WHERE table_schema = ?', [DatabaseSafety::TEST_DISPOSABLE_DATABASE], false);
            self::assertOwned();
            return ['actual_database' => $identity['database_name'], 'server_identity' => array_diff_key($identity, ['database_name' => true]), 'table_count' => (int) $count->table_count];
        } finally {
            $manager->purge('mysql'); // Disconnect before the caller releases the lock.
        }
    }
}
