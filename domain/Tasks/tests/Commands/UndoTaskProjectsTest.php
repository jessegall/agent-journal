<?php

declare(strict_types=1);

namespace Domain\Tasks\Tests\Commands;

use Domain\Core\Agents\Tests\Support\SeedsAccounts;
use Domain\Projects\Commands\CreateProject\CreateProjectCommand;
use Domain\Projects\Data\CreateProjectData;
use Domain\Tasks\Commands\ChooseTaskProjects\ChooseTaskProjectsCommand;
use Domain\Tasks\Commands\UndoTaskProjects\UndoTaskProjectsCommand;
use Domain\Tasks\Data\ChooseTaskProjectsData;
use Domain\Tasks\Enums\TaskPlace;
use Domain\Tasks\Events\TaskUpdated;
use Domain\Tasks\Exceptions\TaskRefused;
use Domain\Tasks\Models\TaskProjectChoice;
use Domain\Tasks\Tests\Support\SeedsOldTasks;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(UndoTaskProjectsCommand::class)]
final class UndoTaskProjectsTest extends EngineTestCase
{
    use SeedsAccounts;
    use SeedsOldTasks;

    public function test_the_tasks_have_no_project_again_and_an_agent_cannot_undo_a_choice(): void
    {
        $user = $this->actor();
        $task = $this->oldTask($user, 'Old task');
        $project = $this->dispatch(new CreateProjectCommand(CreateProjectData::new('Website')));
        $chosen = ChooseTaskProjectsData::new(project: $project->id, others: [$task->id]);

        $this->dispatch(new ChooseTaskProjectsCommand($chosen));

        $undo = new UndoTaskProjectsCommand(TaskProjectChoice::query()->sole()->id);

        $this->assertThrows(
            fn () => $this->asActor($this->agentActor(), fn (): mixed => $this->dispatch($undo)),
            TaskRefused::class,
        );
        $this->assertSame($project->id, $task->refresh()->project_id->get());

        $this->recordEvents();
        $this->dispatch($undo);

        // The page of the project they leave counts its tasks again.
        $this->assertRaised(
            TaskUpdated::class,
            static fn (TaskUpdated $updated): bool => $updated->projectIds === [$project->id],
        );

        $this->assertTrue($task->refresh()->project_id->isEmpty());
        $this->assertSame(TaskPlace::Unknown, $task->place);
        $this->assertSame(0, TaskProjectChoice::query()->count());
    }
}
