<?php

declare(strict_types=1);

namespace Tests\Support;

use Illuminate\Contracts\Foundation\Application;
use Illuminate\Database\Connection;
use Illuminate\Database\DatabaseManager;
use Illuminate\Testing\ParallelTesting;
use Tests\Support\Database\PostgresDatabase;
use Tests\Support\Exceptions\HookDatabaseRefused;

/**
 * Checks that a test runs on a dedicated Postgres test database, never the application's: journal_hooks_test,
 * journal_hooks_test_checkpoint for checkpoint runs, or journal_hooks_test_wt_<name> for one worktree.
 * tests/bin/prepare-hook-test-database.sh creates the first two; a worktree's is made on its first run.
 */
final class HookDatabase
{
    public const string NAME = 'journal_hooks_test';

    public const string CHECKPOINT_NAME = 'journal_hooks_test_checkpoint';

    /**
     * @var list<string>
     */
    private const array BASE_NAMES = [self::NAME, self::CHECKPOINT_NAME];

    private const string WORKTREE_BASE_PATTERN = '/^journal_hooks_test_wt_[a-z0-9]+$/';

    private const string BASE_VALIDATION_CONNECTION = 'hook_database_base_check';

    /**
     * The worktree databases this process has already made sure exist.
     *
     * @var list<string>
     */
    private static array $worktreeBasesSeen = [];

    /**
     * @param  Application  $app
     * @return void
     */
    public static function select(Application $app): void
    {
        if (! $app->environment('testing')) {
            throw HookDatabaseRefused::outsideTesting();
        }

        $selected = $app->make(DatabaseManager::class)->connection()->getDatabaseName();
        $expected = self::expectedName($app);

        if ($selected === $expected) {
            self::createWorktreeBaseOnce($app, $selected);

            return;
        }

        if (self::isParallelWorker($app) && self::isBaseName($selected)) {
            throw HookDatabaseRefused::baseDatabaseInWorker($selected, $expected);
        }

        throw HookDatabaseRefused::wrongDatabase($selected, $expected);
    }

    /**
     * Refuses a run whose base database is not a test database, before Laravel copies it, and creates a worktree's own
     * test database on its first run; a missing shared one is refused, since its script also prepares it.
     */
    public static function validateBase(Application $app): void
    {
        if (! $app->environment('testing')) {
            throw HookDatabaseRefused::outsideTesting();
        }

        $database = $app->make(DatabaseManager::class);
        $selected = $database->connection()->getDatabaseName();

        if (! self::isBaseName($selected)) {
            throw HookDatabaseRefused::wrongDatabase($selected, self::NAME);
        }

        $server = $database->connectUsing(
            self::BASE_VALIDATION_CONNECTION,
            [
                ...$database->connection()->getConfig(),
                'database' => 'postgres',
            ],
        );

        $exists = PostgresDatabase::existsOn(self::BASE_VALIDATION_CONNECTION, $selected);

        if (! $exists && self::isWorktreeBase($selected)) {
            $server->statement("CREATE DATABASE \"{$selected}\"");

            $exists = true;
        }

        $database->purge(self::BASE_VALIDATION_CONNECTION);

        if (! $exists) {
            throw HookDatabaseRefused::baseDatabaseMissing($selected);
        }
    }

    /**
     * A fingerprint of every migration file the application runs, so a database built from other files is known.
     */
    public static function migrationDigest(Application $app): string
    {
        $migrator = $app->make('migrator');
        $files = $migrator->getMigrationFiles([database_path('migrations'), ...$migrator->paths()]);

        ksort($files);

        $entries = array_map(
            fn (string $name, string $path): string => $name.' '.hash_file('sha256', $path),
            array_keys($files),
            $files,
        );

        return hash('sha256', implode("\n", ['journal-test-migrations-v3', ...$entries]));
    }

    /**
     * Whether the last completed migration used these files.
     */
    public static function hasMigrationDigest(Connection $connection, string $digest): bool
    {
        $stored = $connection->scalar(
            "select shobj_description(oid, 'pg_database') from pg_database where datname = current_database()",
        );

        return $stored === $digest;
    }

    /**
     * Records the schema fingerprint after a migration completes successfully.
     */
    public static function stampMigrationDigest(Connection $connection, string $digest): void
    {
        $database = str_replace('"', '""', $connection->getDatabaseName());
        $stamp = $connection->getPdo()->quote($digest);

        $connection->statement("comment on database \"{$database}\" is {$stamp}");
    }

    /**
     * Invalidates the fingerprint before a change that can leave the database incomplete.
     */
    public static function invalidateMigrationDigest(Connection $connection): void
    {
        $database = str_replace('"', '""', $connection->getDatabaseName());

        $connection->statement("comment on database \"{$database}\" is null");
    }

    /**
     * @param  Application  $app
     * @return bool
     */
    public static function isParallelWorker(Application $app): bool
    {
        return $app->make(ParallelTesting::class)->token() !== false;
    }

    /**
     * The database this process must run on: the base name serially, the base name with the worker's token in a worker.
     */
    public static function expectedName(Application $app): string
    {
        $base = self::baseNameOf($app->make(DatabaseManager::class)->connection()->getDatabaseName());
        $token = $app->make(ParallelTesting::class)->token();

        if ($token === false) {
            return $base;
        }

        return $base.'_test_'.$token;
    }

    /**
     * The test database the selected one is, or was copied from for a worker; journal_hooks_test when it is neither.
     */
    private static function baseNameOf(string $selected): string
    {
        $base = (string) preg_replace('/_test_[0-9]+$/', '', $selected);

        if (self::isBaseName($base)) {
            return $base;
        }

        return self::NAME;
    }

    /**
     * Creates a worktree's own test database the first time this process runs on it; the shared ones and parallel
     * copies are left to their script and to Laravel.
     */
    private static function createWorktreeBaseOnce(Application $app, string $name): void
    {
        if (! self::isWorktreeBase($name) || in_array($name, self::$worktreeBasesSeen, true)) {
            return;
        }

        $database = $app->make(DatabaseManager::class);

        $server = $database->connectUsing(
            self::BASE_VALIDATION_CONNECTION,
            [
                ...$database->connection()->getConfig(),
                'database' => 'postgres',
            ],
        );

        if (! PostgresDatabase::existsOn(self::BASE_VALIDATION_CONNECTION, $name)) {
            $server->statement("CREATE DATABASE \"{$name}\"");
        }

        $database->purge(self::BASE_VALIDATION_CONNECTION);

        self::$worktreeBasesSeen[] = $name;
    }

    /**
     * Whether the name is a test database a run may start from: a shared one, or a worktree's own.
     */
    private static function isBaseName(string $name): bool
    {
        return in_array($name, self::BASE_NAMES, true) || self::isWorktreeBase($name);
    }

    /**
     * Whether the name is one worktree's own test database, journal_hooks_test_wt_ followed by its plain name.
     */
    private static function isWorktreeBase(string $name): bool
    {
        return preg_match(self::WORKTREE_BASE_PATTERN, $name) === 1;
    }
}
