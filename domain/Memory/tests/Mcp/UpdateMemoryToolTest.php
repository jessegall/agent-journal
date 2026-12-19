<?php

declare(strict_types=1);

namespace Domain\Memory\Tests\Mcp;

use App\Engine\Testing\Attributes\ToolTest;
use App\Engine\Testing\EngineTestCase;
use App\Mcp\JournalServer;
use Domain\Memory\Commands\CreateMemory\CreateMemoryCommand;
use Domain\Memory\Data\CreateMemoryData;
use Domain\Memory\Mcp\Tools\UpdateMemoryTool;
use Domain\Memory\Resources\MemoryResource;

#[ToolTest(UpdateMemoryTool::class)]
final class UpdateMemoryToolTest extends EngineTestCase
{
    private const string SAMPLE_RUN_ONLY_THE = 'Run only the tests of the domain.';

    public function test_the_memory_changes(): void
    {
        $memory = $this->memory();

        JournalServer::tool(UpdateMemoryTool::class, [
            'memory' => $memory->id,
            'text' => self::SAMPLE_RUN_ONLY_THE,
        ])->assertHasNoErrors();

        $this->assertDatabaseHas('memories', [
            'id' => $memory->id,
            'text' => self::SAMPLE_RUN_ONLY_THE,
        ]);
    }

    private function memory(): MemoryResource
    {
        $this->actor();

        return $this->dispatch(
            new CreateMemoryCommand(CreateMemoryData::new(text: 'Run only the domain tests.', weight: 9)),
        );
    }
}
