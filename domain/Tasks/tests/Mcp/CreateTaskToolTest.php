<?php

declare(strict_types=1);

namespace Domain\Tasks\Tests\Mcp;

use App\Engine\Mcp\JournalServer;
use App\Engine\Testing\Attributes\Tests;
use App\Engine\Testing\EngineTestCase;
use Domain\Tasks\Mcp\Tools\CreateTaskTool;

#[Tests(CreateTaskTool::class)]
final class CreateTaskToolTest extends EngineTestCase
{
    public function test_a_task_is_created(): void
    {
        $this->actor();

        JournalServer::tool(CreateTaskTool::class, ['title' => 'Fix the socket', 'brief' => 'It drops.'])->assertHasNoErrors();

        $this->assertDatabaseHas('tasks', ['title' => 'Fix the socket', 'status' => 'open']);
    }
}
