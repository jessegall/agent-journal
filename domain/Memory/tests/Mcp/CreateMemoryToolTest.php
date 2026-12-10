<?php

declare(strict_types=1);

namespace Domain\Memory\Tests\Mcp;

use App\Engine\Mcp\JournalServer;
use App\Engine\Testing\Attributes\Tests;
use App\Engine\Testing\EngineTestCase;
use Domain\Memory\Mcp\Tools\CreateMemoryTool;

#[Tests(CreateMemoryTool::class)]
final class CreateMemoryToolTest extends EngineTestCase
{
    public function test_a_memory_is_created(): void
    {
        $this->actor();

        JournalServer::tool(CreateMemoryTool::class, ['text' => 'Run only the domain tests.', 'weight' => 9])->assertHasNoErrors();

        $this->assertDatabaseHas('memories', ['text' => 'Run only the domain tests.']);
    }
}
