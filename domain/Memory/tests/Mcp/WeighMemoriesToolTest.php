<?php

declare(strict_types=1);

namespace Domain\Memory\Tests\Mcp;

use Domain\Memory\Commands\WeighMemories\WeighMemoriesCommand;
use Domain\Memory\Dtos\MemoryWeight;
use Domain\Memory\Mcp\Tools\WeighMemoriesTool;
use Domain\Memory\MemoryDomain;
use Domain\Memory\Tests\Fixtures\MemoryFixtureBuilder;
use Tests\Deprecated\Support\DomainBoot;
use Tests\Deprecated\Support\Entries\Attributes\TestsMcpTool;
use Tests\Deprecated\Support\Entries\McpToolEntryTestCase;
use Tests\Deprecated\Support\Entries\ToolCall;
use Tests\Deprecated\Support\Seeding\TestJournal;

/**
 * An agent weighs its memories again in one call, each id with its new weight, nought included.
 */
#[TestsMcpTool(WeighMemoriesTool::class)]
final class WeighMemoriesToolTest extends McpToolEntryTestCase
{
    protected static function bootedDomains(): array
    {
        return DomainBoot::withRequirements(MemoryDomain::class);
    }

    protected function arrange(TestJournal $journal): ToolCall
    {
        $start = $journal->owner()->signedStart('Builder');
        $memories = $journal->fixtures(MemoryFixtureBuilder::class);
        $kept = $memories->createMemory('Kept', 'Builder', 'Run the phase tests once.');
        $dropped = $memories->createMemory('Dropped', 'Builder', 'An old port number.');

        return ToolCall::by($start)
            ->arguments([
                'weights' => [['id' => $kept->id, 'weight' => 8], ['id' => $dropped->id, 'weight' => 0]],
                'request_key' => 'weigh-1',
            ])
            ->reply(WeighMemoriesCommand::class, 2)
            ->expects(WeighMemoriesCommand::class, [
                'weights' => [new MemoryWeight($kept->id, 8), new MemoryWeight($dropped->id, 0)],
            ]);
    }
}
