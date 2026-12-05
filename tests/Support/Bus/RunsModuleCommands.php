<?php

declare(strict_types=1);

namespace Tests\Support\Bus;

use Illuminate\Database\ConnectionInterface;
use Tests\Support\CommitsHookRecords;
use Tests\Support\InstallsCommandModules;

/**
 * A test of the command bus on the Cards and Notes test modules: its commands commit for real, so no test transaction
 * wraps them, and the fixture table is emptied after each test.
 */
trait RunsModuleCommands
{
    use CommitsHookRecords;
    use InstallsCommandModules;

    /**
     * The domains the test modules require.
     */
    protected static function bootedDomains(): array
    {
        return self::moduleRequirements();
    }

    protected function recordText(int $id): string
    {
        return (string) $this->app->make(
            ConnectionInterface::class,
        )->table('module_command_rows')->where('id', $id)->value('text');
    }

    protected function recordCount(): int
    {
        return $this->app->make(
            ConnectionInterface::class,
        )->table('module_command_rows')->whereNot('text', 'like', 'audit %')->count();
    }
}
