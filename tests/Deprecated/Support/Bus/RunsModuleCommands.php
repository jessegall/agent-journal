<?php

declare(strict_types=1);

namespace Tests\Deprecated\Support\Bus;

use Tests\Fixtures\Modules\Notes\Models\NoteCommandRecord;
use Tests\Deprecated\Support\CommitsHookRecords;
use Tests\Deprecated\Support\InstallsCommandModules;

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
        return (string) NoteCommandRecord::query()->where('id', $id)->value('text');
    }

    protected function recordCount(): int
    {
        return NoteCommandRecord::query()->withoutAudit()->count();
    }
}
