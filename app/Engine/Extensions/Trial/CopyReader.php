<?php

declare(strict_types=1);

namespace App\Engine\Extensions\Trial;

use Illuminate\Container\Attributes\Config;
use Illuminate\Database\Connection;
use Illuminate\Database\DatabaseManager;

/**
 * Reads the databases of a copy: that of the journal and that of the commands.
 */
final readonly class CopyReader
{
    private const string CATALOG = 'pg_catalog';

    public function __construct(
        private DatabaseManager $database,
        private DatabaseShape $shape,
        #[Config('journal.shell.connection')]
        private string $shellConnection,
    ) {}

    /**
     * What the databases hold now. Every name is looked up in the catalog of Postgres alone, so nothing a migration put
     * in a database takes part in the reading.
     */
    public function snapshot(): CopySnapshot
    {
        $connections = $this->connections();
        $main = array_key_first($connections);
        $objects = [];

        // An object of another database is named with it, so no table there counts as one of an extension.
        foreach ($connections as $name => $connection) {
            $this->searchIn($connection, self::CATALOG);

            foreach ($this->shape->of($connection) as $object) {
                $placed = $this->placedObject($name, $main, $object);

                $objects[$placed->key()] = $placed;
            }
        }

        $migrations = $this->migrationsRun($connections[$main], $objects);

        foreach ($connections as $connection) {
            $this->searchIn($connection, $connection->getConfig('search_path'));
        }

        return new CopySnapshot($objects, $migrations);
    }

    /**
     * Makes the connection look in the schema.
     */
    private function searchIn(Connection $connection, string $schema): void
    {
        $connection->statement("set search_path to {$schema}");
    }

    /**
     * The migrations that ran; none when their list is no ordinary table, such as a view in its place.
     *
     * @param  Connection  $journal
     * @param  array<string, ShapeObject>  $objects
     * @return list<string>
     */
    private function migrationsRun(Connection $journal, array $objects): array
    {
        if (! isset($objects[__('core.engine.extensions.trial.copy.migrations_table')])) {
            return [];
        }

        return $journal->table('public.migrations')->pluck('migration')->values()->all();
    }

    /**
     * The connections a migration can write over, by the name of their database, each once.
     *
     * @return array<string, Connection>
     */
    private function connections(): array
    {
        $journal = $this->database->connection();
        $shell = $this->database->connection($this->shellConnection);

        return [
            $journal->getDatabaseName() => $journal,
            $shell->getDatabaseName() => $shell,
        ];
    }

    /**
     * The object under the name of its connection.
     */
    private function placedObject(string $name, string $main, ShapeObject $object): ShapeObject
    {
        if ($name === $main) {
            return $object;
        }

        return $object->within($name);
    }
}
