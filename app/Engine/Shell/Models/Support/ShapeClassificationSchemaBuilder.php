<?php

declare(strict_types=1);

namespace App\Engine\Shell\Models\Support;

use App\Engine\Shell\Classifying\ClassificationConnectionResolver;
use Illuminate\Database\Connection;
use Illuminate\Database\DatabaseManager;
use PhpOption\Option;

/**
 * Writes the shell's classification database: the database itself when it is missing, its tables, indexes and lookup
 * function, and the fingerprint of the files it was loaded from.
 */
final readonly class ShapeClassificationSchemaBuilder
{
    private const string SERVER_CONNECTION = 'shell_server';

    public function __construct(
        private ClassificationConnectionResolver $connections,
        private DatabaseManager $database,
    ) {}

    /**
     * Creates the classification database when the server does not have it yet.
     */
    public function createDatabaseIfMissing(): void
    {
        $connection = $this->connections->connection();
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
     * The fingerprint of the files the database was last loaded from, or none when it was never loaded.
     *
     * @return Option<string>
     */
    public function storedFingerprint(): Option
    {
        $connection = $this->connections->connection();
        $table = $connection->selectOne("select to_regclass('shell_dynamic_loads') as name");

        $isMissing = $table === null || $table->name === null;

        if ($isMissing) {
            return Option::fromValue(null);
        }

        $load = $connection->selectOne('select fingerprint from shell_dynamic_loads limit 1');

        return Option::fromValue($load?->fingerprint);
    }

    /**
     * Drops and creates the tables, their indexes and the lookup function, empty.
     */
    public function rebuild(): void
    {
        $connection = $this->connections->connection();

        $connection->statement('drop function if exists shell_nearest_shape(text)');
        $connection->statement('drop table if exists shell_dynamic_shape_embeddings, shell_dynamic_shape_classifications, shell_dynamic_loads');
        $connection->statement('create table shell_dynamic_loads (fingerprint text not null)');
        $connection->statement('create table shell_dynamic_shape_embeddings (shape text primary key, vector real[] not null)');

        $connection->statement(<<<'SQL'
            create table shell_dynamic_shape_classifications (
                shape text primary key,
                program text not null,
                actions text,
                nearest_shape text,
                nearest_similarity double precision
            )
            SQL);

        $this->createLearnedTableIfMissing($connection);
        $this->createNearestShapeFunction($connection);
    }

    /**
     * Records the fingerprint of the files just loaded.
     */
    public function storeFingerprint(string $fingerprint): void
    {
        $connection = $this->connections->connection();

        $connection->statement('delete from shell_dynamic_loads');

        $connection->insert('insert into shell_dynamic_loads (fingerprint) values (?)', [$fingerprint]);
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

    /**
     * Creates the function that reads a shape's actions, or those of its nearest labelled shape.
     */
    private function createNearestShapeFunction(Connection $connection): void
    {
        $connection->statement(<<<'SQL'
            create function shell_nearest_shape(target_shape text)
            returns table (shape text, program text, actions text, similarity double precision)
            language sql stable
            as $$
                select learned.shape, learned.program, learned.actions, 1.0 as similarity
                from shell_dynamic_learned_classifications as learned
                where learned.shape = target_shape
                union all
                select labelled.shape, labelled.program, labelled.actions,
                    case when labelled.shape = target.shape then 1.0 else target.nearest_similarity end as similarity
                from shell_dynamic_shape_classifications as target
                join shell_dynamic_shape_classifications as labelled
                    on labelled.shape = coalesce(target.nearest_shape, target.shape) and labelled.actions is not null
                where target.shape = target_shape
                order by similarity desc nulls last
                limit 1
            $$
            SQL);
    }
}
