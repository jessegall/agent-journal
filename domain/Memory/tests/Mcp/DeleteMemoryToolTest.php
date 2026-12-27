<?php

declare(strict_types=1);

namespace Domain\Memory\Tests\Mcp;

use App\Mcp\JournalServer;
use Domain\Memory\Mcp\Tools\DeleteMemoryTool;
use Domain\Memory\Tests\Support\SeedsMemories;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(DeleteMemoryTool::class)]
final class DeleteMemoryToolTest extends EngineTestCase
{
    use SeedsMemories;

    public function test_the_memory_goes(): void
    {
        $memory = $this->memory();

        JournalServer::tool(DeleteMemoryTool::class, ['memory' => $memory->id])->assertHasNoErrors();

        $this->assertDatabaseMissing('memories', ['id' => $memory->id]);
    }
}
