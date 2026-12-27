<?php

declare(strict_types=1);

namespace Domain\Tasks\Tests\Commands;

use Domain\Projects\Tests\Support\SeedsLinks;
use Domain\Tasks\Commands\CreateTask\CreateTaskCommand;
use Domain\Tasks\Commands\MoveTasksOfProject\MoveTasksOfProjectCommand;
use Domain\Tasks\Data\CreateTaskData;
use Domain\Tasks\Exceptions\TaskRefused;
use Domain\Tasks\Models\Task;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(MoveTasksOfProjectCommand::class)]
final class MoveTasksOfProjectTest extends EngineTestCase
{
    use SeedsLinks;

    public function test_the_tasks_go_to_the_other_project_or_out_of_every_one(): void
    {
        $user = $this->actor();

        [$from] = $this->waitingProject($user);
        [$to] = $this->waitingProject($user);
        $taskId = $this->newTask('Fix the socket', $from->id);

        $this->dispatch(new MoveTasksOfProjectCommand($from->id, $to->id));
        $this->assertSame($to->id, Task::query()->findOrFail($taskId)->project_id->get());

        $this->dispatch(new MoveTasksOfProjectCommand($to->id, 'none'));
        $this->assertTrue(Task::query()->findOrFail($taskId)->project_id->isEmpty());
    }

    public function test_the_tasks_do_not_go_to_the_project_they_leave(): void
    {
        [$project] = $this->waitingProject($this->actor());

        $this->newTask('Fix the socket', $project->id);

        $this->expectException(TaskRefused::class);

        $this->dispatch(new MoveTasksOfProjectCommand($project->id, $project->id));
    }

    /**
     * The id of a new task for anyone in the project.
     */
    private function newTask(string $title, string $projectId): string
    {
        $data = CreateTaskData::new(title: $title, holder: 'anyone', project: $projectId);

        return $this->dispatch(new CreateTaskCommand($data))->id;
    }
}
