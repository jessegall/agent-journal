<?php

declare(strict_types=1);

namespace Tests\Everything\Database;

use Illuminate\Contracts\Console\Kernel;
use Illuminate\Contracts\Foundation\Application;
use Illuminate\Database\Connection;
use Illuminate\Database\DatabaseManager;
use Illuminate\Support\Str;
use Tests\Support\Database\PostgresDatabase;
use Tests\Support\HookDatabase;
use Tests\Support\QueryPlans\PlanConnection;

/**
 * The database beside that of the other tests which holds a journal full of records: it is filled once, and kept for as
 * long as the migrations and what fills it stay the same.
 */
final readonly class FullDatabase
{
    /**
     * What stands behind the name of the database of the other tests.
     */
    public const string SUFFIX = '_full';

    /**
     * What stands behind the name of the full database for the copy of its tables without a record, on which queries are
     * planned.
     */
    private const string CLEAN_SUFFIX = '_clean';

    /**
     * The connection to the server that makes a database.
     */
    private const string SERVER = 'full_database_server';

    private DatabaseManager $databases;

    /**
     * @param  Application  $app
     * @param  string  $suffix  what stands behind the name of the database of the other tests
     * @param  string  $madeFrom  what else it is filled from, so a change of that fills it again
     */
    public function __construct(
        private Application $app,
        private string $suffix = self::SUFFIX,
        private string $madeFrom = '',
    ) {
        $this->databases = $app->make(DatabaseManager::class);
    }

    /**
     * Turns every query of the application to the full database, which is made and migrated when it is not there yet or
     * was filled by other files.
     */
    public function open(): void
    {
        $connection = $this->databases->getDefaultConnection();
        $name = Str::finish($this->connection()->getDatabaseName(), $this->suffix);

        $isMade = $this->createWhenMissing($name);

        $this->app->make('config')->set("database.connections.{$connection}.database", $name);

        $this->databases->purge($connection);

        if ($isMade || ! $this->isFilled()) {
            $this->app->make(Kernel::class)->call('migrate:fresh', ['--force' => true]);

            $this->copyClean($name);
        }

        PlanConnection::prepare($this->connection(), $name.self::CLEAN_SUFFIX);
    }

    /**
     * Whether the database holds what these files fill it with. A server that stopped hard keeps the note and the
     * tables, and loses the records.
     */
    public function isFilled(): bool
    {
        return ($this->note()['digest'] ?? '') === $this->digest() && $this->connection()->table('users')->exists();
    }

    /**
     * The id of the record made for each address, as they were noted when the database was filled.
     *
     * @return array<string, string>
     */
    public function recordIds(): array
    {
        return $this->note()['records'];
    }

    /**
     * Notes on the database that it is filled, with the records made for each address.
     *
     * @param  array<string, string>  $recordIds
     */
    public function markFilled(array $recordIds): void
    {
        $connection = $this->connection();

        $note = json_encode([
            'digest' => $this->digest(),
            'records' => $recordIds,
        ], JSON_THROW_ON_ERROR);

        $connection->statement(sprintf(
            'comment on database "%s" is %s',
            $connection->getDatabaseName(),
            $connection->getPdo()->quote($note),
        ));
    }

    /**
     * What stands on the database; empty for one that was never filled.
     *
     * @return array{digest: string, records: array<string, string>}|array{}
     */
    private function note(): array
    {
        $comment = $this->connection()->scalar(
            "select shobj_description(oid, 'pg_database') from pg_database where datname = current_database()",
        );

        return json_decode((string) $comment, true) ?? [];
    }

    /**
     * A fingerprint of the migrations and of the files that fill the database.
     */
    private function digest(): string
    {
        $files = glob(__DIR__.'/*.php') ?: [];
        $digests = array_map(static fn (string $file): string => (string) hash_file('sha256', $file), $files);

        // What is sealed in the records opens only with the key it was sealed with.
        $key = $this->app->make('config')->get('app.key');

        $migrations = HookDatabase::migrationDigest($this->app);

        return hash('sha256', implode("\n", [$migrations, $key, $this->madeFrom, ...$digests]));
    }

    /**
     * Makes the database when the server has none with the name, and says whether it did.
     */
    private function createWhenMissing(string $name): bool
    {
        $server = $this->server();
        $isMissing = ! PostgresDatabase::existsOn(self::SERVER, $name);

        if ($isMissing) {
            $server->statement("CREATE DATABASE \"{$name}\"");
        }

        $this->databases->purge(self::SERVER);

        return $isMissing;
    }

    /**
     * Copies the tables of the database before it is filled, in the place of an earlier copy.
     */
    private function copyClean(string $name): void
    {
        $clean = $name.self::CLEAN_SUFFIX;

        $this->databases->purge($this->databases->getDefaultConnection());

        $server = $this->server();

        $server->statement("DROP DATABASE IF EXISTS \"{$clean}\"");
        $server->statement("CREATE DATABASE \"{$clean}\" TEMPLATE \"{$name}\"");

        $this->databases->purge(self::SERVER);
    }

    /**
     * A connection to the server itself, beside every database it holds.
     */
    private function server(): Connection
    {
        return $this->databases->connectUsing(self::SERVER, [
            ...$this->connection()->getConfig(),
            'database' => 'postgres',
        ]);
    }

    /**
     * @return Connection
     */
    private function connection(): Connection
    {
        return $this->databases->connection();
    }
}
