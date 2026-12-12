<?php

declare(strict_types=1);

namespace Domain\Memory\Tests\Mcp;

use App\Engine\Testing\Attributes\Tests;
use App\Engine\Testing\EngineTestCase;
use App\Mcp\JournalServer;
use Domain\Memory\Data\CreateMemoryData;
use Domain\Memory\Mcp\Tools\DeleteMemoryTool;
use Domain\Memory\MemoryStore;
use Domain\Memory\Resources\MemoryResource;

#[Tests(DeleteMemoryTool::class)]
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

        return $this->domain(MemoryStore::class)->create(CreateMemoryData::from([
            'text' => 'Run only the domain tests.',
            'weight' => 9,
        ]));
    }
}
