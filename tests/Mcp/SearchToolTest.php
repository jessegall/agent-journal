<?php

declare(strict_types=1);

namespace Tests\Mcp;

use App\Engine\Testing\Attributes\ToolTest;
use App\Engine\Testing\EngineTestCase;
use App\Mcp\JournalServer;
use App\Mcp\Tools\SearchTool;
use Domain\Tasks\Commands\CreateTask\CreateTaskCommand;
use Domain\Tasks\Data\CreateTaskData;

#[ToolTest(SearchTool::class)]
final class SearchToolTest extends EngineTestCase
{
    public function test_the_hits_name_their_records(): void
    {
        $this->actor();

        $task = $this->dispatch(new CreateTaskCommand(CreateTaskData::new(title: 'Fix the socket', brief: '')));

        JournalServer::tool(SearchTool::class, ['words' => 'socket'])
            ->assertHasNoErrors()
            ->assertSee("task:{$task->id}");
    }
}
