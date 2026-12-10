<?php

declare(strict_types=1);

namespace Tests\Mcp;

use App\Engine\Testing\Attributes\Tests;
use App\Engine\Testing\EngineTestCase;
use App\Mcp\JournalServer;
use App\Mcp\Tools\SearchTool;
use Domain\Tasks\Data\CreateTaskData;
use Domain\Tasks\TasksDomain;

#[Tests(SearchTool::class)]
final class SearchToolTest extends EngineTestCase
{
    public function test_the_hits_name_their_records(): void
    {
        $task = $this->domain(TasksDomain::class)->create($this->actor(), new CreateTaskData('Fix the socket', ''));

        JournalServer::tool(SearchTool::class, ['words' => 'socket'])
            ->assertHasNoErrors()
            ->assertSee("task:{$task->id}");
    }
}
