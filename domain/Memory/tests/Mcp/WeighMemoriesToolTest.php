<?php

declare(strict_types=1);

namespace Domain\Memory\Tests\Mcp;

use App\Mcp\JournalServer;
use Domain\Memory\Commands\CreateMemory\CreateMemoryCommand;
use Domain\Memory\Data\CreateMemoryData;
use Domain\Memory\Mcp\Tools\WeighMemoriesTool;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(WeighMemoriesTool::class)]
final class WeighMemoriesToolTest extends EngineTestCase
{
    public function test_memories_are_weighed_by_number(): void
    {
        $actor = $this->actor();

        $first = $this->dispatch(
            new CreateMemoryCommand(CreateMemoryData::new(text: 'Run only the domain tests.', weight: 5)),
        );

        $second = $this->dispatch(
            new CreateMemoryCommand(CreateMemoryData::new(text: 'Keep the diff small.', weight: 5)),
        );

        JournalServer::tool(WeighMemoriesTool::class, ['memories' => [
            [
                'memory' => $first->id,
                'weight' => 8,
            ],
            [
                'memory' => $second->id,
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
