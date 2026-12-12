<?php

// ENV-04.6 regression checks. Never boots providers, PHPUnit or a DB connection.
require dirname(__DIR__).'/vendor/autoload.php';

use App\Support\DatabaseSafety;
use App\Support\SafeDatabaseManager;
use App\Support\TestExecutionGuard;

$root = dirname(__DIR__);
$environment = getenv();
foreach (simplexml_load_file($root.'/phpunit.xml')->php->env as $entry) {
    $environment[(string) $entry['name']] = (string) $entry['value'];
}
$environment['APP_BASE_PATH'] = $root;
$results = [];

$run = function (string $name, array $command, string $cwd, array $env, int $expected, string $evidence) use (&$results): void {
    $process = proc_open($command, [0 => ['pipe', 'r'], 1 => ['pipe', 'w'], 2 => ['pipe', 'w']], $pipes, $cwd, $env);
    if (! is_resource($process)) {
        throw new RuntimeException('Cannot start offline child.');
    }
    fclose($pipes[0]);
    $output = stream_get_contents($pipes[1]).stream_get_contents($pipes[2]);
    fclose($pipes[1]);
    fclose($pipes[2]);
    $code = proc_close($process);
    $passed = $code === $expected && str_contains($output, $evidence);
    $results[] = ['check' => $name, 'command' => $command, 'cwd' => $cwd, 'exit_code' => $code, 'expected_exit' => $expected, 'result' => $passed ? 'PASS' : 'FAIL'];
    if (! $passed) {
        throw new RuntimeException($name.' failed: '.$output);
    }
};

try {
    $guarded = [PHP_BINARY, $root.'/scripts/yamak-test-guarded.php', '--verify-only'];
    $direct = [PHP_BINARY, $root.'/tests/bootstrap.php', '--verify-only'];
    $alternate = array_merge($environment, ['TEMP' => dirname($root), 'TMP' => $root, 'TMPDIR' => $root]);
    $differentTemp = [PHP_BINARY, '-d', 'sys_temp_dir='.$root, $root.'/scripts/yamak-test-guarded.php', '--verify-only'];
    $run('default guarded', $guarded, $root, $environment, 0, TestExecutionGuard::LOCK);
    $run('guarded alternate sys_temp_dir', $differentTemp, $root, $environment, 0, TestExecutionGuard::LOCK);
    $run('guarded TEMP TMP TMPDIR and other cwd', $guarded, dirname($root), $alternate, 0, TestExecutionGuard::LOCK);
    $run('direct bootstrap', $direct, $root, $environment, 0, TestExecutionGuard::LOCK);
    $run('direct alternate temp and cwd', [PHP_BINARY, '-d', 'sys_temp_dir='.dirname($root), $root.'/tests/bootstrap.php', '--verify-only'], dirname($root), $alternate, 0, TestExecutionGuard::LOCK);

    TestExecutionGuard::acquire();
    try {
        $run('guarded contention across temp/cwd', $differentTemp, dirname($root), $alternate, 1, 'Exclusive test lock is held');
        $run('direct contention across temp/cwd', [PHP_BINARY, '-d', 'sys_temp_dir='.$root, $root.'/tests/bootstrap.php', '--verify-only'], dirname($root), $alternate, 1, 'Exclusive test lock is held');
        $marked = array_merge($alternate, ['YAMAK_TEST_GUARD_LOCK_HELD' => '1', 'YAMAK_TEST_GUARD_LOCK_OWNED' => '1']);
        $run('inherited marker guarded contention', $guarded, dirname($root), $marked, 1, 'Exclusive test lock is held');
        $run('inherited marker direct contention', $direct, dirname($root), $marked, 1, 'Exclusive test lock is held');
    } finally {
        TestExecutionGuard::release();
    }
    $run('acquire after release', $guarded, $root, $environment, 0, TestExecutionGuard::LOCK);
    $cache = tempnam(sys_get_temp_dir(), 'yamak-offline-cache-');
    file_put_contents($cache, '<?php /* synthetic offline cache; retained, never loaded */');
    $cacheHash = hash_file('sha256', $cache);
    $cachedEnvironment = array_merge($environment, ['APP_CONFIG_CACHE' => $cache]);
    $run('guarded cache refusal', $guarded, $root, $cachedEnvironment, 1, 'Unexpected cached configuration');
    $run('direct cache refusal', $direct, $root, $cachedEnvironment, 1, 'Unexpected cached configuration');
    if (! is_file($cache) || hash_file('sha256', $cache) !== $cacheHash) {
        throw new RuntimeException('Synthetic cache was changed.');
    }
    foreach (['--parallel', '--process-isolation', '--processes=2', '--bootstrap=other.php'] as $mode) {
        $run('reject '.$mode, array_merge($guarded, [$mode]), $root, $environment, 1, 'Unsupported execution mode');
    }
    $run('reject direct parallel token', $direct, $root, array_merge($environment, ['TEST_TOKEN' => '1']), 1, 'Parallel/process-isolated');
    $isolated = 'function __phpunit_run_isolated_test() {} require '.var_export($root.'/tests/bootstrap.php', true).';';
    $run('reject PHPUnit isolated child template', [PHP_BINARY, '-r', $isolated], $root, $environment, 1, 'Parallel/process-isolated');

    // Configuration-only Laravel bootstrap: no providers, kernel or DB factory calls.
    foreach ($environment as $key => $value) {
        putenv($key.'='.$value);
        $_ENV[$key] = $value;
        $_SERVER[$key] = $value;
    }
    $app = require $root.'/bootstrap/app.php';
    $app->bootstrapWith([Illuminate\Foundation\Bootstrap\LoadEnvironmentVariables::class, Illuminate\Foundation\Bootstrap\LoadConfiguration::class]);
    $app->instance('db', new SafeDatabaseManager($app, new Illuminate\Database\Connectors\ConnectionFactory($app)));
    DatabaseSafety::assertSafeTestingEnvironment();
    $results[] = ['check' => 'effective Laravel config without providers/connection', 'result' => 'PASS'];
    foreach (['mail.default', 'cache.default', 'session.driver', 'queue.default', 'filesystems.default', 'broadcasting.default', 'telescope.enabled', 'mail.mailers.array.transport', 'cache.stores.array.driver', 'queue.connections.sync.driver', 'filesystems.disks.local.driver', 'broadcasting.connections.log.driver'] as $key) {
        $original = config($key);
        config([$key => $key === 'telescope.enabled' ? true : 'unsafe']);
        try {
            DatabaseSafety::assertSafeTestingEnvironment();
            throw new LogicException('Unsafe effective configuration was accepted: '.$key);
        } catch (RuntimeException $exception) {
            $results[] = ['check' => 'reject effective '.$key, 'result' => 'PASS'];
        } finally {
            config([$key => $original]);
        }
    }
    $config = config('database.connections.mysql');
    foreach (['read' => ['host' => '127.0.0.1'], 'write' => ['host' => '127.0.0.1'], 'url' => 'mysql://127.0.0.1/yamak_test_disposable', 'options' => [PDO::ATTR_PERSISTENT => true], 'init_commands' => ['SELECT 1']] as $key => $value) {
        try {
            DatabaseSafety::assertTestingConnectionConfigurationAllowed(array_merge($config, [$key => $value]));
            throw new LogicException('Unsupported connection setting accepted: '.$key);
        } catch (RuntimeException $exception) {
            $results[] = ['check' => 'reject connection '.$key, 'result' => 'PASS'];
        }
    }
    $resolvedConnections = count($app->make('db')->getConnections());
    if ($resolvedConnections !== 0) {
        throw new RuntimeException('Offline checks unexpectedly resolved a database connection.');
    }
    echo json_encode(['checks' => $results, 'canonical_lock' => TestExecutionGuard::LOCK, 'synthetic_cache_preserved' => $cache, 'resolved_database_connections' => $resolvedConnections, 'phpunit_started' => false], JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES).PHP_EOL;
    exit(0);
} catch (Throwable $exception) {
    TestExecutionGuard::release();
    fwrite(STDERR, json_encode($results).PHP_EOL.$exception->getMessage().PHP_EOL);
    exit(1);
}
