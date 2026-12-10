<?php

declare(strict_types=1);

namespace Domain\Memory\Tests\Mcp;

use App\Engine\Mcp\JournalServer;
use App\Engine\Testing\Attributes\Tests;
use App\Engine\Testing\EngineTestCase;
use Domain\Memory\Data\CreateMemoryData;
use Domain\Memory\Mcp\Tools\DeleteMemoryTool;
use Domain\Memory\MemoryDomain;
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
        return $this->domain(MemoryDomain::class)->create($this->actor(), new CreateMemoryData('Run only the domain tests.', 9));
    }
}
