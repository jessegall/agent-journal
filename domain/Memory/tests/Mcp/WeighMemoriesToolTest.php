<?php

declare(strict_types=1);

namespace Domain\Memory\Tests\Mcp;

use App\Engine\Testing\Attributes\ToolTest;
use App\Engine\Testing\EngineTestCase;
use App\Mcp\JournalServer;
use Domain\Memory\Commands\CreateMemory\CreateMemoryCommand;
use Domain\Memory\Data\CreateMemoryData;
use Domain\Memory\Mcp\Tools\WeighMemoriesTool;
use Domain\Memory\MemoryApi;

#[ToolTest(WeighMemoriesTool::class)]
final class WeighMemoriesToolTest extends EngineTestCase
{
    public function test_memories_are_weighed_by_number(): void
    {
        $store = $this->domain(MemoryApi::class);
        $actor = $this->actor();

        $first = $this->dispatch(
            new CreateMemoryCommand(CreateMemoryData::new(text: 'Run only the domain tests.', weight: 5)),
        );

        $second = $this->dispatch(
            new CreateMemoryCommand(CreateMemoryData::new(text: 'Keep the diff small.', weight: 5)),
        );

        JournalServer::tool(WeighMemoriesTool::class, ['memories' => [
            [
                'number' => $first->number,
                'weight' => 8,
            ],
            [
                'number' => $second->number,
                'weight' => 0,
            ],
        ]])->assertHasNoErrors();

        $this->assertDatabaseHas('memories', [
            'id' => $first->id,
            'weight' => 8,
        ]);

        $this->assertDatabaseHas('memories', [
            'id' => $second->id,
            'weight' => 0,
        ]);
    }
}
