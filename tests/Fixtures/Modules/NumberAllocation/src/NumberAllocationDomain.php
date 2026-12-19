<?php

declare(strict_types=1);

namespace Tests\Fixtures\Modules\NumberAllocation;

use App\Engine\Domains\DependencyDeclaration;
use App\Deprecated\Bus\Contracts\CommandProvider;
use App\Engine\Domains\Contracts\Domain;
use Tests\Fixtures\Modules\NumberAllocation\Commands\CreateNumberedEntry\CreateNumberedEntryCommand;
use Tests\Fixtures\Modules\NumberAllocation\Commands\CreateNumberedGroup\CreateNumberedGroupCommand;

/**
 * A test module of numbered records: groups numbered across the journal, and entries numbered within their group.
 */
final class NumberAllocationDomain extends Domain implements CommandProvider
{
    public function description(): string
    {
        return 'NumberedGroups and their entries: numbered records for the number allocation tests.';
    }

    public function dependencies(): DependencyDeclaration
    {
        return new DependencyDeclaration();
    }

    public function commands(): array
    {
        return [CreateNumberedGroupCommand::class, CreateNumberedEntryCommand::class];
    }
}
