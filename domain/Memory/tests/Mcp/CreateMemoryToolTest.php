<?php

declare(strict_types=1);

namespace Domain\Memory\Tests\Mcp;

use App\Mcp\JournalServer;
use Domain\Memory\Mcp\Tools\CreateMemoryTool;
use Tests\Support\Attributes\ToolTest;
use Tests\Support\EngineTestCase;

#[ToolTest(CreateMemoryTool::class)]
final class CreateMemoryToolTest extends EngineTestCase
{
    private const string SAMPLE_RUN_ONLY_THE = 'Run only the domain tests.';

    public function test_a_memory_is_created(): void
    {
        $this->actor();

        JournalServer::tool(CreateMemoryTool::class, [
            'text' => self::SAMPLE_RUN_ONLY_THE,
            'weight' => 9,
        ])->assertHasNoErrors();

        $this->assertDatabaseHas('memories', ['text' => self::SAMPLE_RUN_ONLY_THE, 'status' => 'active']);
    }

    public function test_a_memory_can_be_permanent_from_the_start(): void
    {
        $this->actor();

        JournalServer::tool(CreateMemoryTool::class, [
            'text' => self::SAMPLE_RUN_ONLY_THE,
            'weight' => 9,
            'permanent' => true,
        ])->assertHasNoErrors();

        $this->assertDatabaseHas('memories', ['text' => self::SAMPLE_RUN_ONLY_THE, 'status' => 'permanent']);
    }
}
