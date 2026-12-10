<?php

declare(strict_types=1);

namespace Domain\Memory\Tests\Mcp;

use App\Engine\Mcp\JournalServer;
use App\Engine\Testing\Attributes\Tests;
use App\Engine\Testing\EngineTestCase;
use Domain\Memory\Data\CreateMemoryData;
use Domain\Memory\Mcp\Tools\UpdateMemoryTool;
use Domain\Memory\MemoryDomain;
use Domain\Memory\Resources\MemoryResource;

#[Tests(UpdateMemoryTool::class)]
final class UpdateMemoryToolTest extends EngineTestCase
{
    public function test_the_memory_changes(): void
    {
        $memory = $this->memory();

        JournalServer::tool(UpdateMemoryTool::class, ['memory' => $memory->id, 'text' => 'Run only the tests of the domain.'])->assertHasNoErrors();

        $this->assertDatabaseHas('memories', ['id' => $memory->id, 'text' => 'Run only the tests of the domain.']);
    }

    private function memory(): MemoryResource
    {
        return $this->domain(MemoryDomain::class)->create($this->actor(), new CreateMemoryData('Run only the domain tests.', 9));
    }
}
