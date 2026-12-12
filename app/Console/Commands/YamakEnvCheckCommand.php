<?php

namespace App\Console\Commands;

use App\Support\DatabaseSafety;
use Illuminate\Console\Command;
use PDO;
use Throwable;

class YamakEnvCheckCommand extends Command
{
    protected $signature = 'yamak:env-check
        {--mode=auto : auto|integration|testing}
        {--verify-db : Verify actual connected database identity (read-only SELECT DATABASE())}';

    protected $description = 'Sanitized YAMAK environment/database safety verification.';

    public function handle(): int
    {
        $mode = strtolower((string) $this->option('mode'));
        $environment = (string) app()->environment();
        $resolvedMode = $this->resolveMode($mode, $environment);
        if ($resolvedMode === null) {
            $this->error('Invalid --mode. Use auto, integration, or testing.');
            return self::FAILURE;
        }

        $config = config('database.connections.mysql');
        if (! is_array($config)) {
            $this->error('MySQL connection configuration is missing.');
            return self::FAILURE;
        }

        $database = (string) ($config['database'] ?? '');
        $host = (string) ($config['host'] ?? '');
        $port = (string) ($config['port'] ?? '');
        $driver = (string) ($config['driver'] ?? '');
        $configCache = is_file(base_path('bootstrap/cache/config.php'));

        $this->line('YAMAK environment check (sanitized)');
        $this->line('mode: '.$resolvedMode);
        $this->line('app_env: '.$environment);
        $this->line('db_driver: '.$driver);
        $this->line('db_host: '.$host);
        $this->line('db_port: '.$port);
        $this->line('db_database: '.$database);
        $this->line('config_cache_present: '.($configCache ? 'yes' : 'no'));

        try {
            if ($resolvedMode === 'testing') {
                DatabaseSafety::assertSafeTestingEnvironment();
                $this->line('policy: testing fixed disposable DB only ('.DatabaseSafety::TEST_DISPOSABLE_DATABASE.')');
            } else {
                DatabaseSafety::assertSafeIntegrationEnvironment();
                $this->line('policy: integration fixed DB only ('.DatabaseSafety::INTEGRATION_DATABASE.')');
            }

            if ($this->option('verify-db')) {
                $actual = $this->actualDatabase($config);
                $this->line('actual_database: '.$actual);
                $expected = $resolvedMode === 'testing' ? DatabaseSafety::TEST_DISPOSABLE_DATABASE : DatabaseSafety::INTEGRATION_DATABASE;
                if ($actual !== $expected) {
                    throw new \RuntimeException('Actual connected database does not match expected fixed target.');
                }
            } else {
                $this->line('actual_database: not-checked (use --verify-db for read-only identity check)');
            }

            $this->info('PASS: environment configuration matches the fixed YAMAK safety policy.');
            return self::SUCCESS;
        } catch (Throwable $e) {
            $this->error('FAIL: '.$e->getMessage());
            return self::FAILURE;
        }
    }

    private function resolveMode(string $mode, string $environment): ?string
    {
        if ($mode === 'integration' || $mode === 'testing') {
            return $mode;
        }
        if ($mode !== 'auto') {
            return null;
        }

        return $environment === 'testing' ? 'testing' : 'integration';
    }

    /** @param array<string,mixed> $config */
    private function actualDatabase(array $config): string
    {
        $host = (string) ($config['host'] ?? '127.0.0.1');
        $port = (string) ($config['port'] ?? '3306');
        $database = (string) ($config['database'] ?? '');
        $username = (string) ($config['username'] ?? '');
        $password = (string) ($config['password'] ?? '');
        $dsn = 'mysql:host='.$host.';port='.$port.';dbname='.$database;
        $pdo = new PDO($dsn, $username, $password, [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
        $actual = $pdo->query('SELECT DATABASE()')->fetchColumn();
        return is_string($actual) ? $actual : '';
    }
}
