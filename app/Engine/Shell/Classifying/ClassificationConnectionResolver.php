<?php

declare(strict_types=1);

namespace App\Engine\Shell\Classifying;

use Illuminate\Container\Attributes\Config;
use Illuminate\Database\Connection;
use Illuminate\Database\DatabaseManager;

/**
 * Resolves the connection the shell's calibrated segment shapes are read from and loaded into.
 */
final readonly class ClassificationConnectionResolver
{
    public function __construct(
        private DatabaseManager $database,
        #[Config('journal.shell.connection')]
        private string $name,
    ) {}

    /**
     * The connection of the shell's classification database.
     */
    public function connection(): Connection
    {
        return $this->database->connection($this->name);
    }
}
