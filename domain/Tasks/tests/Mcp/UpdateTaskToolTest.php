<?php

declare(strict_types=1);

namespace Domain\Tasks\Tests\Mcp;

use App\Engine\Mcp\JournalServer;
use App\Engine\Testing\Attributes\Tests;
use App\Engine\Testing\EngineTestCase;
use Domain\Tasks\Data\CreateTaskData;
use Domain\Tasks\Mcp\Tools\UpdateTaskTool;
use Domain\Tasks\Resources\TaskResource;
use Domain\Tasks\TasksDomain;

#[Tests(UpdateTaskTool::class)]
final class UpdateTaskToolTest extends EngineTestCase
{
    public function test_the_status_and_outcome_change(): void
    {
        $task = $this->task();

        JournalServer::tool(UpdateTaskTool::class, ['task' => $task->id, 'status' => 'completed', 'outcome' => 'Fixed.'])
            ->assertHasNoErrors();

        $this->assertDatabaseHas('tasks', ['id' => $task->id, 'status' => 'completed', 'outcome' => 'Fixed.', 'title' => 'Fix the socket']);
    }

    private function task(): TaskResource
    {
        return $this->domain(TasksDomain::class)->create($this->actor(), new CreateTaskData('Fix the socket', 'It drops.'));
    }
}
