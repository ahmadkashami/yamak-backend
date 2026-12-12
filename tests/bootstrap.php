<?php

use App\Support\DatabaseSafety;
use App\Support\TestExecutionGuard;

require __DIR__.'/../vendor/autoload.php';

try {
    $root = dirname(__DIR__);
    $arguments = array_slice($_SERVER['argv'] ?? [], 1);
    // Offline direct-entry verification ends before application bootstrap.
    $offline = realpath($_SERVER['SCRIPT_FILENAME'] ?? '') === __FILE__ && $arguments === ['--verify-only'];
    // PHPUnit has already parsed its own -c option; inspect its effective registry.
    TestExecutionGuard::assertPhpUnitConfiguration();
    TestExecutionGuard::preflight($root, $offline ? [] : array_filter($arguments, fn ($arg) => $arg !== '--verify-only' && $arg !== '--verify-db'));
    TestExecutionGuard::acquire();
    if ($offline) {
        echo json_encode(['gate' => 'passed', 'exclusive_lock' => TestExecutionGuard::LOCK, 'phpunit_started' => false, 'actual_database' => 'not-checked'], JSON_UNESCAPED_SLASHES).PHP_EOL;
        return null;
    }

    // Require enrollment before any provider could resolve a connection.
    TestExecutionGuard::approvedServer();
    if (! in_array('--verify-only', $arguments, true) || ! in_array('--verify-db', $arguments, true)) {
        // PHPUnit must snapshot its handlers before TestCase creates Laravel.
        // TestCase verifies effective configuration/identity before test traits.
        return null;
    }
    $app = require $root.'/bootstrap/app.php';
    $app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();
    DatabaseSafety::assertSafeTestingEnvironment();
    $details = TestExecutionGuard::verifyDatabase();
    $app->instance('yamak.testing.verification', array_merge($details, [
        'safe_database_manager' => get_class($app->make('db')),
        'effective_safety' => [
            'environment' => $app->environment(),
            'driver' => config('database.connections.mysql.driver'),
            'host' => config('database.connections.mysql.host'),
            'port' => config('database.connections.mysql.port'),
            'database' => config('database.connections.mysql.database'),
            'mail' => config('mail.default'),
            'cache' => config('cache.default'),
            'session' => config('session.driver'),
            'queue' => config('queue.default'),
            'filesystem' => config('filesystems.default'),
            'broadcasting' => config('broadcasting.default'),
            'telescope' => config('telescope.enabled', false),
        ],
    ]));
    return $app;
} catch (Throwable $exception) {
    TestExecutionGuard::release();
    fwrite(STDERR, 'PHPUNIT SAFETY GATE: '.$exception->getMessage().PHP_EOL);
    exit(1);
}
