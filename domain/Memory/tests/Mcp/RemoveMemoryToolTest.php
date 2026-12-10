<?php

declare(strict_types=1);

namespace Domain\Memory\Tests\Mcp;

use Domain\Memory\Commands\RemoveMemory\RemoveMemoryCommand;
use Domain\Memory\Mcp\Tools\RemoveMemoryTool;
use Domain\Memory\MemoryDomain;
use Domain\Memory\Tests\Fixtures\MemoryFixtureBuilder;
use Tests\Deprecated\Support\DomainBoot;
use Tests\Deprecated\Support\Entries\Attributes\TestsMcpTool;
use Tests\Deprecated\Support\Entries\McpToolEntryTestCase;
use Tests\Deprecated\Support\Entries\ToolCall;
use Tests\Deprecated\Support\Seeding\TestJournal;

/**
 * An agent removes one of its memories.
 */
#[TestsMcpTool(RemoveMemoryTool::class)]
final class RemoveMemoryToolTest extends McpToolEntryTestCase
{
    protected static function bootedDomains(): array
    {
        return DomainBoot::withRequirements(MemoryDomain::class);
    }

    protected function arrange(TestJournal $journal): ToolCall
    {
        $start = $journal->owner()->signedStart('Builder');

        $memory = $journal->fixtures(MemoryFixtureBuilder::class)->createMemory(
            'Rule',
            'Builder',
            'Run the phase tests once.',
        );

        return ToolCall::by($start)
            ->arguments(['memory_id' => $memory->id, 'request_key' => 'write-1'])
            ->reply(RemoveMemoryCommand::class, $memory->id)
            ->expects(RemoveMemoryCommand::class, ['memoryId' => $memory->id]);
    }
}
