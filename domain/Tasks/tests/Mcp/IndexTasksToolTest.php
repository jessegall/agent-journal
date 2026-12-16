<?php

declare(strict_types=1);

namespace Domain\Tasks\Tests\Mcp;

use App\Engine\Testing\Attributes\ToolTest;
use App\Engine\Testing\EngineTestCase;
use App\Mcp\JournalServer;
use Domain\Tasks\Data\CreateTaskData;
use Domain\Tasks\Data\UpdateTaskData;
use Domain\Tasks\Enums\TaskStatus;
use Domain\Tasks\Mcp\Tools\IndexTasksTool;
use Domain\Tasks\TasksApi;

#[ToolTest(IndexTasksTool::class)]
final class IndexTasksToolTest extends EngineTestCase
{
    public function test_the_tasks_come_a_page_at_a_time_newest_first_with_the_total(): void
    {
        $this->actor();

        foreach ([
            'First',
            'Second',
            'Third',
        ] as $title) {
            $this->domain(TasksApi::class)->create(CreateTaskData::from(['title' => $title, 'brief' => 'Do it.']));
        }

        JournalServer::tool(IndexTasksTool::class, ['page' => 2, 'page_size' => 2])
            ->assertHasNoErrors()
            ->assertSee(['"title":"First"', '"page":2', '"pageSize":2', '"total":3'])
            ->assertDontSee('"title":"Third"');
    }

    public function test_the_done_filter_lists_only_the_tasks_that_ended(): void
    {
        $this->actor();

        $tasks = $this->domain(TasksApi::class);
        $done = $tasks->create(CreateTaskData::from(['title' => 'Finished', 'brief' => 'Done.']));

        $tasks->create(CreateTaskData::from(['title' => 'Open', 'brief' => 'Not yet.']));

        $tasks->update($done->id, UpdateTaskData::from(['status' => TaskStatus::Completed, 'outcome' => 'Done.']));

        JournalServer::tool(IndexTasksTool::class, ['filter' => 'done'])
            ->assertSee(['"title":"Finished"', '"total":1'])
            ->assertDontSee('"title":"Open"');
    }
}
