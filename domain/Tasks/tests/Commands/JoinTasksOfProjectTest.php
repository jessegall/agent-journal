<?php

declare(strict_types=1);

namespace Domain\Tasks\Tests\Commands;

use Domain\Projects\Tests\Support\SeedsLinks;
use Domain\Tasks\Commands\CreateTask\CreateTaskCommand;
use Domain\Tasks\Commands\JoinTasksOfProject\JoinTasksOfProjectCommand;
use Domain\Tasks\Data\CreateTaskData;
use Domain\Tasks\Models\Task;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(JoinTasksOfProjectCommand::class)]
final class JoinTasksOfProjectTest extends EngineTestCase
{
    use SeedsLinks;

    public function test_the_tasks_of_the_project_stand_with_the_one_it_joined(): void
    {
        $user = $this->actor();

        [$joined] = $this->waitingProject($user);
        [$holding] = $this->waitingProject($user);
        [$other] = $this->waitingProject($user);
        $moved = $this->newTask('Fix the socket', $joined->id);
        $kept = $this->newTask('Fix the plug', $other->id);

        $this->dispatch(new JoinTasksOfProjectCommand($joined->id, $holding->id));

        $this->assertSame($holding->id, Task::query()->findOrFail($moved)->project_id->get());
        $this->assertSame($other->id, Task::query()->findOrFail($kept)->project_id->get());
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
