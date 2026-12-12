<?php

// Synthetic ENV-04.8 checks only. Never invokes live candidate collection.
require dirname(__DIR__).'/vendor/autoload.php';

use App\Support\ServerIdentityCandidate;
use App\Support\TestExecutionGuard;

$root = dirname(__DIR__);
$checks = [];
$reject = function (string $name, callable $operation) use (&$checks): void {
    try {
        $operation();
    } catch (RuntimeException $exception) {
        $checks[] = ['check' => $name, 'result' => 'PASS'];
        return;
    }
    throw new LogicException('Expected refusal: '.$name);
};
$run = function (string $name, array $arguments, array $environment, int $expected, string $evidence) use ($root, &$checks): void {
    $command = array_merge([PHP_BINARY, $root.'/scripts/yamak-test-guarded.php'], $arguments);
    $process = proc_open($command, [0 => ['pipe', 'r'], 1 => ['pipe', 'w'], 2 => ['pipe', 'w']], $pipes, $root, $environment);
    if (! is_resource($process)) {
        throw new RuntimeException('Cannot start offline child.');
    }
    fclose($pipes[0]);
    $output = stream_get_contents($pipes[1]).stream_get_contents($pipes[2]);
    fclose($pipes[1]);
    fclose($pipes[2]);
    $code = proc_close($process);
    if ($code !== $expected || ! str_contains($output, $evidence)) {
        throw new RuntimeException($name.' failed: '.$output);
    }
    $checks[] = ['check' => $name, 'command' => $command, 'exit_code' => $code, 'result' => 'PASS'];
};

try {
    $baselineBefore = is_file(TestExecutionGuard::SERVER_BASELINE) ? hash_file('sha256', TestExecutionGuard::SERVER_BASELINE) : null;
    $reject('collector refuses missing lock before any OS/DB operation', fn () => ServerIdentityCandidate::collect());
    $config = ['driver' => 'mysql', 'host' => '127.0.0.1', 'port' => '3306', 'database' => 'yamak_test_disposable'];
    ServerIdentityCandidate::assertConfiguration($config);
    $checks[] = ['check' => 'fixed candidate configuration accepted', 'result' => 'PASS'];
    foreach (['host' => 'remote.invalid', 'port' => '3307', 'database' => 'yamak_integration_test', 'driver' => 'sqlite', 'url' => 'mysql://127.0.0.1/yamak_test_disposable', 'unix_socket' => '/other', 'read' => ['host' => 'remote.invalid'], 'options' => [PDO::ATTR_PERSISTENT => true]] as $key => $value) {
        $reject('reject candidate '.$key, fn () => ServerIdentityCandidate::assertConfiguration(array_merge($config, [$key => $value])));
    }
    $listener = ['address' => '0.0.0.0', 'port' => 3306, 'pid' => 42, 'executable' => 'C:\\xampp_new\\mysql\\bin\\mysqld.exe'];
    ServerIdentityCandidate::validateListener($listener);
    $checks[] = ['check' => 'synthetic approved installation listener accepted', 'result' => 'PASS'];
    foreach (['executable' => 'C:\\xampp\\mysql\\bin\\mysqld.exe', 'address' => '192.0.2.1', 'port' => 3307, 'pid' => 0] as $key => $value) {
        $reject('reject listener '.$key, fn () => ServerIdentityCandidate::validateListener(array_merge($listener, [$key => $value])));
    }
    $identity = ['hostname' => 'synthetic-host', 'port' => '3306', 'server_id' => '1', 'datadir' => 'C:/xampp_new/mysql/data/', 'version' => 'synthetic-version', 'version_comment' => 'synthetic-comment', 'actual_database' => 'yamak_test_disposable', 'table_count' => 0];
    $candidate = ServerIdentityCandidate::validateOutput($identity);
    if ($candidate['status'] !== 'UNAPPROVED_CANDIDATE' || $candidate['phpunit_started'] !== false) {
        throw new LogicException('Candidate classification lost.');
    }
    $checks[] = ['check' => 'synthetic output remains UNAPPROVED_CANDIDATE', 'result' => 'PASS'];
    foreach (['actual_database' => 'yamak_integration_test', 'datadir' => 'C:/xampp/mysql/data', 'table_count' => '-1', 'hostname' => "unsafe\nvalue", 'extra_secret' => 'not-allowed'] as $key => $value) {
        $reject('reject candidate output '.$key, fn () => ServerIdentityCandidate::validateOutput(array_merge($identity, [$key => $value])));
    }
    $environment = getenv();
    foreach (simplexml_load_file($root.'/phpunit.xml')->php->env as $entry) {
        $environment[(string) $entry['name']] = (string) $entry['value'];
    }
    $environment['APP_BASE_PATH'] = $root;
    $run('ordinary verify-only never selects candidate mode', ['--verify-only'], $environment, 0, '"actual_database":"not-checked"');
    foreach (['--verify-only', '--verify-db', '--sql=DELETE FROM anything', '--filter=anything'] as $argument) {
        $run('candidate cannot combine '.$argument, ['--collect-server-identity', $argument], $environment, 1, 'Candidate collection must be selected alone');
    }
    $run('unsafe inherited candidate endpoint rejected before OS/DB', ['--collect-server-identity'], array_merge($environment, ['DB_HOST' => 'remote.invalid']), 1, 'Unexpected candidate environment override');
    TestExecutionGuard::acquire();
    try {
        $run('candidate shares real exclusive canonical lock', ['--collect-server-identity'], $environment, 1, 'Exclusive test lock is held');
    } finally {
        TestExecutionGuard::release();
    }
    if ($baselineBefore === null) {
        $reject('normal approvedServer still rejects missing baseline', fn () => TestExecutionGuard::approvedServer());
    }
    $baselineAfter = is_file(TestExecutionGuard::SERVER_BASELINE) ? hash_file('sha256', TestExecutionGuard::SERVER_BASELINE) : null;
    if ($baselineBefore !== $baselineAfter) {
        throw new LogicException('Approved baseline changed.');
    }
    $checks[] = ['check' => 'synthetic invalid/valid candidates never persist baseline', 'result' => 'PASS'];
    echo json_encode(['checks' => $checks, 'database_collection_executed' => false, 'phpunit_started' => false, 'baseline_changed' => false], JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES).PHP_EOL;
    exit(0);
} catch (Throwable $exception) {
    TestExecutionGuard::release();
    fwrite(STDERR, $exception->getMessage().PHP_EOL);
    exit(1);
}
