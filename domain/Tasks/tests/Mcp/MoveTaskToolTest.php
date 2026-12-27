<?php

declare(strict_types=1);

namespace Domain\Tasks\Tests\Mcp;

use App\Mcp\JournalServer;
use Domain\Projects\Commands\CreateProject\CreateProjectCommand;
use Domain\Projects\Data\CreateProjectData;
use Domain\Tasks\Commands\CreateTask\CreateTaskCommand;
use Domain\Tasks\Data\CreateTaskData;
use Domain\Tasks\Mcp\Tools\MoveTaskTool;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(MoveTaskTool::class)]
final class MoveTaskToolTest extends EngineTestCase
{
    public function test_the_task_goes_to_the_named_project(): void
    {
        $this->actor();

        $project = $this->dispatch(new CreateProjectCommand(CreateProjectData::new('Website')));
        $task = $this->dispatch(new CreateTaskCommand(CreateTaskData::new(title: 'Fix the socket')));

        JournalServer::tool(MoveTaskTool::class, [
            'task' => $task->id,
            'project' => $project->id,
        ])->assertHasNoErrors();

        $this->assertDatabaseHas('tasks', [
            'id' => $task->id,
            'project_id' => $project->id,
        ]);
    }
}
