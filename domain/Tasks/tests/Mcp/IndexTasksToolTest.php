<?php

declare(strict_types=1);

namespace Domain\Tasks\Tests\Mcp;

use App\Mcp\JournalServer;
use Domain\Tasks\Commands\CreateTask\CreateTaskCommand;
use Domain\Tasks\Commands\UpdateTask\UpdateTaskCommand;
use Domain\Tasks\Contracts\TasksApi;
use Domain\Tasks\Data\CreateTaskData;
use Domain\Tasks\Data\UpdateTaskData;
use Domain\Tasks\Enums\TaskStatus;
use Domain\Tasks\Mcp\Tools\IndexTasksTool;
use Tests\Support\Attributes\ToolTest;
use Tests\Support\EngineTestCase;

#[ToolTest(IndexTasksTool::class)]
final class IndexTasksToolTest extends EngineTestCase
{
    public function test_the_tasks_come_a_page_at_a_time_newest_first_with_the_total(): void
    {
        $this->actor();

        foreach (['First', 'Second', 'Third'] as $title) {
            $this->dispatch(new CreateTaskCommand(CreateTaskData::new(title: $title, brief: 'Do it.')));
        }

        JournalServer::tool(IndexTasksTool::class, [
            'page' => 2,
            'page_size' => 2,
        ])
            ->assertHasNoErrors()
            ->assertSee(['"title":"First"', '"page":2', '"pageSize":2', '"total":3'])
            ->assertDontSee('"title":"Third"');
    }

    public function test_a_task_asked_for_by_its_number_comes_with_its_brief(): void
    {
        $this->actor();

        $task = $this->dispatch(new CreateTaskCommand(CreateTaskData::new(title: 'Fix it', brief: 'It drops.')));

        JournalServer::tool(IndexTasksTool::class, [])->assertDontSee('It drops.');
        JournalServer::tool(IndexTasksTool::class, ['number' => $task->number])->assertSee('"brief":"It drops."');
    }

    public function test_the_done_filter_lists_only_the_tasks_that_ended(): void
    {
        $this->actor();

        $tasks = $this->domain(TasksApi::class);
        $done = $this->dispatch(new CreateTaskCommand(CreateTaskData::new(title: 'Finished', brief: 'Done.')));

        $this->dispatch(new CreateTaskCommand(CreateTaskData::new(title: 'Open', brief: 'Not yet.')));

        $this->dispatch(
            new UpdateTaskCommand($done->id, UpdateTaskData::new(status: TaskStatus::Completed, outcome: 'Done.')),
        );

        JournalServer::tool(IndexTasksTool::class, ['filter' => 'done'])
            ->assertSee(['"title":"Finished"', '"total":1'])
            ->assertDontSee('"title":"Open"');
    }
}
