<?php

declare(strict_types=1);

namespace Domain\Tasks\Tests\Mcp;

use App\Engine\Testing\Attributes\ToolTest;
use App\Engine\Testing\EngineTestCase;
use App\Mcp\JournalServer;
use Domain\Tasks\Mcp\Tools\CreateTaskTool;

#[ToolTest(CreateTaskTool::class)]
final class CreateTaskToolTest extends EngineTestCase
{
    private const string SAMPLE_FIX_THE_SOCKET = 'Fix the socket';

    public function test_a_task_is_created(): void
    {
        $this->actor();

        JournalServer::tool(CreateTaskTool::class, [
            'title' => self::SAMPLE_FIX_THE_SOCKET,
            'brief' => 'It drops.',
        ])->assertHasNoErrors();

        $this->assertDatabaseHas('tasks', [
            'title' => self::SAMPLE_FIX_THE_SOCKET,
            'status' => 'open',
        ]);
    }
}
