<?php

declare(strict_types=1);

namespace Tests\Mcp;

use App\Engine\Options\Some;
use App\Engine\Testing\Attributes\ToolTest;
use App\Engine\Testing\EngineTestCase;
use App\Mcp\JournalServer;
use App\Mcp\Tools\SearchTool;
use Domain\Tasks\TasksApi;

#[ToolTest(SearchTool::class)]
final class SearchToolTest extends EngineTestCase
{
    public function test_the_hits_name_their_records(): void
    {
        $this->actor();

        $task = $this->domain(TasksApi::class)->create(title: 'Fix the socket', brief: new Some(''));

        JournalServer::tool(SearchTool::class, ['words' => 'socket'])
            ->assertHasNoErrors()
            ->assertSee("task:{$task->id}");
    }
}
