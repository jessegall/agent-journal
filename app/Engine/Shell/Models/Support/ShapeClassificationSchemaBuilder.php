<?php

declare(strict_types=1);

namespace App\Engine\Shell\Models\Support;

use Illuminate\Container\Attributes\Config;
use Illuminate\Database\Connection;
use Illuminate\Database\DatabaseManager;

/**
 * Writes the shell's classification database: the database itself when it is missing, its tables, indexes and lookup
 * function, and the fingerprint of the files it was loaded from.
 */
final readonly class ShapeClassificationSchemaBuilder
{
    /**
     * The server connection.
     */
    private const string SERVER_CONNECTION = 'shell_server';

    public function __construct(
        private DatabaseManager $database,
        #[Config('journal.shell.connection')]
        private string $connectionName,
    ) {}

    /**
     * Creates the classification database when the server does not have it yet.
     */
    public function createDatabaseIfMissing(): void
    {
        $connection = $this->database->connection($this->connectionName);
        $name = $connection->getDatabaseName();

        $config = [
            ...$connection->getConfig(),
            'database' => 'postgres',
        ];

        $server = $this->database->connectUsing(self::SERVER_CONNECTION, $config);
        $exists = $server->selectOne('select 1 as found from pg_database where datname = ?', [$name]) !== null;

        if (! $exists) {
            $server->statement("create database \"{$name}\"");
        }

        $this->database->purge(self::SERVER_CONNECTION);
    }

    /**
     * Drops what the shape search left, and creates the table of the classifications agents gave when it is missing.
     */
    public function rebuild(): void
    {
        $connection = $this->database->connection($this->connectionName);

        $connection->statement('drop function if exists shell_nearest_shape(text)');
        $connection->statement('drop table if exists shell_dynamic_shape_embeddings, shell_dynamic_shape_classifications, shell_dynamic_loads');

        $this->createLearnedTableIfMissing($connection);
    }

    /**
     * Creates the table of the classifications agents gave, which a rebuild never clears.
     */
    private function createLearnedTableIfMissing(Connection $connection): void
    {
        $connection->statement(<<<'SQL'
            create table if not exists shell_dynamic_learned_classifications (
                id char(26) primary key,
                shape text not null unique,
                program text not null,
                actions text not null,
                actor_id text not null,
                created_at timestamp(0) without time zone,
                updated_at timestamp(0) without time zone
            )
            SQL);
    }
}
