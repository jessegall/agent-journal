<?php

declare(strict_types=1);

namespace Domain\Memory\Tests\Mcp;

use App\Engine\Testing\Attributes\ToolTest;
use App\Engine\Testing\EngineTestCase;
use App\Mcp\JournalServer;
use Domain\Memory\Commands\CreateMemory\CreateMemoryCommand;
use Domain\Memory\Data\CreateMemoryData;
use Domain\Memory\Mcp\Tools\DeleteMemoryTool;
use Domain\Memory\Resources\MemoryResource;

#[ToolTest(DeleteMemoryTool::class)]
final class DeleteMemoryToolTest extends EngineTestCase
{
    public function test_the_memory_goes(): void
    {
        $memory = $this->memory();

        JournalServer::tool(DeleteMemoryTool::class, ['memory' => $memory->id])->assertHasNoErrors();

        $this->assertDatabaseMissing('memories', ['id' => $memory->id]);
    }

    private function memory(): MemoryResource
    {
        $this->actor();

        return $this->dispatch(
            new CreateMemoryCommand(CreateMemoryData::new(text: 'Run only the domain tests.', weight: 9)),
        );
    }
}
