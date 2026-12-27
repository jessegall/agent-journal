<?php

declare(strict_types=1);

namespace Domain\Memory\Tests\Mcp;

use App\Mcp\JournalServer;
use Domain\Memory\Mcp\Tools\UpdateMemoryTool;
use Domain\Memory\Tests\Support\SeedsMemories;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(UpdateMemoryTool::class)]
final class UpdateMemoryToolTest extends EngineTestCase
{
    use SeedsMemories;

    private const string NEW_TEXT = 'Run only the tests of the domain.';

    public function test_the_memory_changes(): void
    {
        $memory = $this->memory();

        JournalServer::tool(UpdateMemoryTool::class, [
            'memory' => $memory->id,
            'text' => self::NEW_TEXT,
        ])->assertHasNoErrors();

        $this->assertDatabaseHas('memories', [
            'id' => $memory->id,
            'text' => self::NEW_TEXT,
        ]);
    }
}
