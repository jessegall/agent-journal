<?php

declare(strict_types=1);

namespace Domain\Tasks\Tests\Mcp;

use App\Engine\Testing\Attributes\ToolTest;
use App\Engine\Testing\EngineTestCase;
use App\Mcp\JournalServer;
use Domain\Tasks\Data\CreateTaskData;
use Domain\Tasks\Mcp\Tools\DeleteTaskTool;
use Domain\Tasks\Resources\TaskResource;
use Domain\Tasks\TasksApi;

#[ToolTest(DeleteTaskTool::class)]
final class DeleteTaskToolTest extends EngineTestCase
{
    public function test_the_task_goes(): void
    {
        $task = $this->task();

        JournalServer::tool(DeleteTaskTool::class, ['task' => $task->id])->assertHasNoErrors();

        $this->assertDatabaseMissing('tasks', ['id' => $task->id]);
    }

    private function task(): TaskResource
    {
        $this->actor();

        return $this->domain(TasksApi::class)->create(CreateTaskData::from([
            'title' => 'Fix the socket',
            'brief' => 'It drops.',
        ]));
    }
}
