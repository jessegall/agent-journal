<?php

declare(strict_types=1);

namespace App\Engine\Dispatching;

use Illuminate\Container\Attributes\Config;
use Illuminate\Database\DatabaseManager;
use Illuminate\Database\PostgresConnection;
use LogicException;

/**
 * The database session of the engine alone, apart from the one the rest of the journal writes on.
 */
final readonly class EngineConnection
{
    public function __construct(
        private DatabaseManager $databases,
        #[Config('journal.engine.connection')]
        private string $name,
    ) {}

    public function database(): PostgresConnection
    {
        $connection = $this->databases->connection($this->name);

        if (! $connection instanceof PostgresConnection) {
            throw new LogicException('The engine needs a PostgreSQL connection.');
        }

        return $connection;
    }
}
