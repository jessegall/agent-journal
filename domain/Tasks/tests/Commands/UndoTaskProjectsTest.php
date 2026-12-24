<?php

declare(strict_types=1);

namespace Domain\Tasks\Tests\Commands;

use App\Engine\Actors\Contracts\Actor;
use Domain\Core\Agents\Tests\Support\SeedsAccounts;
use Domain\Projects\Commands\CreateProject\CreateProjectCommand;
use Domain\Projects\Data\CreateProjectData;
use Domain\Tasks\Commands\ChooseTaskProjects\ChooseTaskProjectsCommand;
use Domain\Tasks\Commands\CreateTask\CreateTaskCommand;
use Domain\Tasks\Commands\UndoTaskProjects\UndoTaskProjectsCommand;
use Domain\Tasks\Data\ChooseTaskProjectsData;
use Domain\Tasks\Data\CreateTaskData;
use Domain\Tasks\Enums\TaskPlace;
use Domain\Tasks\Exceptions\TaskRefused;
use Domain\Tasks\Models\Task;
use Domain\Tasks\Models\TaskProjectChoice;
use Tests\Support\Attributes\CommandTest;
use Tests\Support\EngineTestCase;

#[CommandTest(UndoTaskProjectsCommand::class)]
final class UndoTaskProjectsTest extends EngineTestCase
{
    use SeedsAccounts;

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

        $this->dispatch($undo);

        $this->assertTrue($task->refresh()->project_id->isEmpty());
        $this->assertSame(TaskPlace::Unknown, $task->place);
        $this->assertSame(0, TaskProjectChoice::query()->count());
    }

    /**
     * A task from before tasks had a project.
     */
    private function oldTask(Actor $maker, string $title): Task
    {
        $data = CreateTaskData::new(title: $title);
        $made = $this->asActor($maker, fn (): mixed => $this->dispatch(new CreateTaskCommand($data)));

        Task::query()->whereKey($made->id)->update([
            'project_id' => null,
            'place' => TaskPlace::Unknown,
        ]);

        return Task::query()->findOrFail($made->id);
    }
}
