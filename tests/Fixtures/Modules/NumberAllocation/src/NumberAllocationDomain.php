<?php

declare(strict_types=1);

namespace Tests\Fixtures\Modules\NumberAllocation;

use App\Access\Contracts\PolicyProvider;
use App\Access\Dtos\PolicyDefinition;
use App\Agents\Enums\AccessType;
use App\Bus\Contracts\CommandProvider;
use App\Domains\Domain;
use Tests\Fixtures\Modules\NumberAllocation\Commands\CreateNumberedEntry\CreateNumberedEntryCommand;
use Tests\Fixtures\Modules\NumberAllocation\Commands\CreateNumberedGroup\CreateNumberedGroupCommand;
use Tests\Fixtures\Modules\NumberAllocation\Policies\NumberAllocationPolicy;

/**
 * A test module of numbered records: groups numbered across the journal, and entries numbered within their group.
 */
final class NumberAllocationDomain extends Domain implements CommandProvider, PolicyProvider
{
    public function description(): string
    {
        return 'NumberedGroups and their entries: numbered records for the number allocation tests.';
    }

    public function requires(): array
    {
        return [];
    }

    public function commands(): array
    {
        return [CreateNumberedGroupCommand::class, CreateNumberedEntryCommand::class];
    }

    public function policies(): array
    {
        return [new PolicyDefinition(NumberAllocationPolicy::class, [AccessType::View, AccessType::Create, AccessType::Update, AccessType::Delete])];
    }
}
