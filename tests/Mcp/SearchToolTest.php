<?php

declare(strict_types=1);

namespace Tests\Mcp;

use App\Engine\Testing\Attributes\ToolTest;
use App\Engine\Testing\EngineTestCase;
use App\Mcp\JournalServer;
use App\Mcp\Tools\SearchTool;
use Domain\Tasks\Data\CreateTaskData;
use Domain\Tasks\TasksApi;

#[ToolTest(SearchTool::class)]
final class SearchToolTest extends EngineTestCase
{
    public function test_the_hits_name_their_records(): void
    {
        $this->actor();

        $task = $this->domain(TasksApi::class)->create(CreateTaskData::from([
            'title' => 'Fix the socket',
            'brief' => '',
        ]));

        JournalServer::tool(SearchTool::class, ['words' => 'socket'])
            ->assertHasNoErrors()
            ->assertSee("task:{$task->id}");
    }
}
