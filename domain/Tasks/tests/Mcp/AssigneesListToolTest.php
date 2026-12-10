<?php

declare(strict_types=1);

namespace Domain\Tasks\Tests\Mcp;

use App\Mcp\Tools\AssigneesListTool;
use Domain\Tasks\TasksDomain;
use Tests\Deprecated\Support\DomainBoot;
use Tests\Deprecated\Support\Entries\Attributes\TestsMcpTool;
use Tests\Deprecated\Support\Entries\McpToolEntryTestCase;
use Tests\Deprecated\Support\Entries\ToolCall;
use Tests\Deprecated\Support\Seeding\TestJournal;

/**
 * The agents work may be given to are listed for a main agent.
 */
#[TestsMcpTool(AssigneesListTool::class)]
final class AssigneesListToolTest extends McpToolEntryTestCase
{
    protected static function bootedDomains(): array
    {
        return DomainBoot::withRequirements(TasksDomain::class);
    }

    protected function arrange(TestJournal $journal): ToolCall
    {
        return ToolCall::by($journal->owner()->signedStart('Planner'))
            ->arguments(['type' => 'agent']);
    }
}
