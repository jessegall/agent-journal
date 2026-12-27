<?php

declare(strict_types=1);

namespace Domain\Tasks\Tests\Listeners;

use Domain\Projects\Events\ProjectFolderLinked;
use Domain\Projects\Models\Project;
use Domain\Projects\Tests\Support\SeedsLinks;
use Domain\Tasks\Commands\CreateTask\CreateTaskCommand;
use Domain\Tasks\Data\CreateTaskData;
use Domain\Tasks\Listeners\JoinTasksOfLinkedProject;
use Domain\Tasks\Models\Task;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\Attributes\WritesRecords;
use Tests\Support\EngineTestCase;

#[TestSubject(JoinTasksOfLinkedProject::class)]
final class JoinTasksOfLinkedProjectTest extends EngineTestCase
{
    use SeedsLinks;

    #[WritesRecords('a joined project, which would bring its own event before the test does')]
    public function test_the_tasks_of_a_project_follow_it_into_the_one_that_holds_its_folder(): void
    {
        $user = $this->actor();

        [$joined] = $this->waitingProject($user);
        [$holding] = $this->waitingProject($user);
        $create = new CreateTaskCommand(CreateTaskData::new(title: 'Fix the socket', project: $joined->id));
        $taskId = $this->dispatch($create)->id;
        $linked = new ProjectFolderLinked($joined->id, $joined->number);
        $listener = $this->app->make(JoinTasksOfLinkedProject::class);

        $listener->handle($linked);

        $this->assertSame($joined->id, Task::query()->findOrFail($taskId)->project_id->get());

        Project::query()->whereKey($joined->id)->update(['joined_project_id' => $holding->id]);

        $listener->handle($linked);

        $this->assertSame($holding->id, Task::query()->findOrFail($taskId)->project_id->get());
    }
}
