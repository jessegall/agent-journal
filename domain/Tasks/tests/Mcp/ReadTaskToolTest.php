<?php

declare(strict_types=1);

namespace Domain\Tasks\Tests\Mcp;

use App\Mcp\JournalServer;
use Domain\Tasks\Commands\CreateTask\CreateTaskCommand;
use Domain\Tasks\Commands\CreateTaskLog\CreateTaskLogCommand;
use Domain\Tasks\Data\CreateTaskData;
use Domain\Tasks\Data\CreateTaskLogData;
use Domain\Tasks\Mcp\Tools\ReadTaskTool;
use Tests\Support\Attributes\ToolTest;
use Tests\Support\EngineTestCase;

#[ToolTest(ReadTaskTool::class)]
final class ReadTaskToolTest extends EngineTestCase
{
    public function test_a_task_read_by_its_id_gives_its_brief_its_newest_logs_and_the_next_step(): void
    {
        $this->actor();

        $task = $this->dispatch(new CreateTaskCommand(CreateTaskData::new(
            title: 'Fix the socket',
            brief: 'The socket drops after a minute.',
        )));

        foreach (range(1, 12) as $line) {
            $this->dispatch(new CreateTaskLogCommand($task->id, CreateTaskLogData::new("Step {$line}")));
        }

        JournalServer::tool(ReadTaskTool::class, ['task' => $task->id])
            ->assertHasNoErrors()
            ->assertSee('The socket drops after a minute.')
            ->assertSee('Step 12')
            ->assertDontSee('"Step 2"')
            ->assertSee('"olderLogs":2')
            ->assertSee('"complexity":null')
            ->assertSee(__('tasks.mcp.tools.read.next.open'));
    }
}
