<?php

declare(strict_types=1);

namespace Domain\Tasks\Tests\Commands;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Drivers\Enums\ToolType;
use App\Engine\Drivers\HookCall;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\States\Commands\ListenHook\ListenHookCommand;
use Domain\Core\Agents\Jobs\StartWithNotice;
use Domain\Projects\Commands\DeleteProject\DeleteProjectCommand;
use Domain\Projects\Data\DeleteProjectData;
use Domain\Projects\Jobs\RemoveProjectLeftover;
use Domain\Projects\Models\Project;
use Domain\Projects\Tests\Support\SeedsLinks;
use Domain\Projects\Tests\Support\SeedsNativeHosts;
use Domain\Tasks\Commands\CreateTask\CreateTaskCommand;
use Domain\Tasks\Commands\MoveTask\MoveTaskCommand;
use Domain\Tasks\Commands\UpdateTask\UpdateTaskCommand;
use Domain\Tasks\Data\CreateTaskData;
use Domain\Tasks\Data\MoveTaskData;
use Domain\Tasks\Data\UpdateTaskData;
use Domain\Tasks\Enums\TaskNews;
use Domain\Tasks\Enums\TaskPlace;
use Domain\Tasks\Enums\TaskStatus;
use Domain\Tasks\Exceptions\TaskRefused;
use Domain\Tasks\Models\Task;
use Domain\Tasks\Tests\Support\SeedsOldTasks;
use Illuminate\Support\Facades\Bus;
use Illuminate\Support\Facades\Queue;
use Override;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(MoveTaskCommand::class)]
final class MoveTaskTest extends EngineTestCase
{
    use SeedsLinks;
    use SeedsNativeHosts;
    use SeedsOldTasks;

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function setUp(): void
    {
        parent::setUp();

        Queue::fake([StartWithNotice::class]);
    }

    public function test_a_task_an_agent_makes_is_of_the_project_it_works_in(): void
    {
        [$host, $project] = $this->hostAtWork();

        $task = $this->taskOf($host);
        $other = $this->taskOf($host, 'none');

        $this->assertSame("{$project->short_name}-{$task->number}", $task->label());
        $this->assertSame((string) $other->number, $other->label());
    }

    public function test_a_moved_task_is_open_again_and_moving_a_finished_one_starts_nothing(): void
    {
        [$host, $project] = $this->hostAtWork();
        $user = $this->current()->actor();
        $started = $this->taskOf($host);
        $finished = $this->taskOf($host);

        $this->moveOn($host, $finished, TaskStatus::Completed);
        $this->afterTool($host);
        $this->moveOn($host, $started, TaskStatus::Started);

        $this->move($user, $finished, 'none');
        $this->move($user, $started, $project->id);

        $this->assertSame(TaskStatus::Started, $started->fresh()?->status);

        $this->move($user, $started, 'none');

        $this->assertSame(TaskStatus::Completed, $finished->fresh()?->status);
        $this->assertSame(TaskStatus::Open, $started->fresh()->status);

        $line = TaskNews::Moved->promptFor('Tester', $started->refresh()->projectName(), $started->nameForAgents());

        $this->assertStringContainsString($line, $this->toolRequestOfHost($host));
        $this->assertSame('', $this->afterTool($host));
        $this->assertSame(TaskStatus::Open, $started->fresh()->status);
    }

    public function test_the_next_task_is_of_the_project_the_agent_works_in(): void
    {
        [$host] = $this->hostAtWork();
        $elsewhere = $this->readyProject('/projects/borealis');
        $first = $this->taskOf($host);
        $other = $this->taskOf($host, $elsewhere->id);
        $unknown = $this->oldTask($host, 'Read the routes');

        $this->moveOn($host, $first, TaskStatus::Completed);

        $heard = $this->afterTool($host);

        $this->assertStringContainsString(trans_choice('tasks.prompts.other_projects', 1), $heard);
        $this->assertStringContainsString(trans_choice('tasks.prompts.unknown_project', 1), $heard);
        $this->assertSame(TaskStatus::Open, $other->fresh()?->status);
        $this->assertSame(TaskStatus::Open, $unknown->fresh()?->status);

        $next = $this->taskOf($host);

        $this->moveOn($host, $other, TaskStatus::Cancelled);

        $this->assertStringContainsString("task {$next->number}", $this->afterTool($host));
        $this->assertSame(TaskStatus::Started, $next->fresh()?->status);
    }

    public function test_an_agent_hears_once_of_the_next_task_that_starts_by_itself(): void
    {
        [$host] = $this->hostAtWork();
        $first = $this->taskOf($host);
        $next = $this->taskOf($host);

        $this->moveOn($host, $first, TaskStatus::Started);
        $this->moveOn($host, $first, TaskStatus::Completed);

        $this->assertStringContainsString("task {$next->number}", $this->afterTool($host));
        $this->assertSame(TaskStatus::Started, $next->fresh()?->status);
        $this->assertStringNotContainsString("task {$next->number}", $this->toolRequestOfHost($host));
    }

    public function test_a_task_of_nobody_is_taken_only_by_an_agent_that_works_in_its_project(): void
    {
        [$host] = $this->hostAtWork();
        $elsewhere = $this->readyProject('/projects/borealis');
        $free = $this->taskOf($host, holder: 'anyone');
        $other = $this->taskOf($host, $elsewhere->id, 'anyone');

        $this->moveOn($host, $free, TaskStatus::Started);

        $this->assertTrue($free->fresh()?->isHeldBy($host));

        $this->assertThrows(
            fn () => $this->moveOn($host, $other, TaskStatus::Started),
            TaskRefused::class,
            'you do not work there now',
        );
    }

    public function test_a_project_with_unfinished_tasks_is_deleted_by_a_user_that_says_where_they_go(): void
    {
        [$host, $project] = $this->hostAtWork();
        $user = $this->current()->actor();
        $elsewhere = $this->readyProject('/projects/borealis');
        $held = $this->taskOf($host);
        $free = $this->taskOf($host, holder: 'anyone');

        Bus::fake([RemoveProjectLeftover::class]);

        $this->assertThrows(
            fn () => $this->deleteProject($host, $project, $elsewhere->id),
            TaskRefused::class,
            '2 open',
        );
        $this->assertThrows(fn () => $this->deleteProject($user, $project), TaskRefused::class, '2 open');
        $this->assertThrows(
            fn () => $this->deleteProject($user, $project, 'gone'),
            TaskRefused::class,
            'no such project',
        );

        $this->assertTrue(Project::query()->whereKey($project->id)->exists());
        $this->assertTrue($free->fresh()?->holder_actor_id->isEmpty());

        $this->deleteProject($user, $project, $elsewhere->id);

        $this->assertFalse(Project::query()->whereKey($project->id)->exists());
        $this->assertSame($elsewhere->id, $held->fresh()?->project_id->get());
        $this->assertTrue($held->fresh()->isHeldBy($host));
        $this->assertTrue($free->fresh()->isHeldBy($user));
    }

    public function test_the_tasks_of_a_project_follow_it_into_the_one_that_holds_its_folder(): void
    {
        $user = $this->actor();

        [$first, $firstCode] = $this->waitingProject($user);
        [$second, $secondCode] = $this->waitingProject($user);

        $task = $this->taskOf($user, $second->id);

        $this->moveOn($user, $task, TaskStatus::Started);
        $this->sendReport($first, $firstCode);
        $this->sendReport($second, $secondCode);

        $this->assertSame($first->id, $task->fresh()?->project_id->get());
        $this->assertSame(TaskStatus::Started, $task->fresh()->status);
        $this->assertSame($first->id, $this->taskOf($user, $second->id)->project_id->get());
    }

    public function test_the_project_of_an_existing_task_is_not_known(): void
    {
        $task = $this->taskOf($this->actor());

        $folder = base_path('domain/Tasks/database/migrations');
        $projects = require "{$folder}/2026_12_31_470000_give_tasks_a_project.php";
        $answers = require "{$folder}/2027_01_13_100000_say_in_one_column_who_has_a_task_and_where_it_belongs.php";

        $answers->down();
        $projects->down();
        $projects->up();
        $answers->up();

        $this->assertSame(TaskPlace::Unknown, $task->fresh()?->place);
        $this->assertTrue($task->fresh()->project_id->isEmpty());
    }

    /**
     * An agent whose run has the folder of a project open, and that project.
     *
     * @return array{Actor, Project}
     */
    private function hostAtWork(): array
    {
        [$host, $checkout] = $this->hostWithCheckout();

        $this->mountedRunOf($host, 'claude');

        return [$host, Project::query()->findOrFail($checkout->project_id)];
    }

    /**
     * An open task the actor made; of the project it works in unless one is named.
     */
    private function taskOf(Actor $actor, string|null $project = null, string|null $holder = null): Task
    {
        $data = CreateTaskData::new(title: 'Fix the socket', holder: $holder, project: $project);
        $id = $this->asActor($actor, fn (): string => $this->dispatch(new CreateTaskCommand($data))->id);

        return Task::query()->findOrFail($id);
    }

    /**
     * @return void
     */
    private function moveOn(Actor $actor, Task $task, TaskStatus $status): void
    {
        $command = new UpdateTaskCommand($task->id, UpdateTaskData::fromTaskStatus($status));

        $this->asActor($actor, fn () => $this->dispatch($command));
    }

    /**
     * @return void
     */
    private function move(Actor $actor, Task $task, string $project): void
    {
        $command = new MoveTaskCommand($task->id, MoveTaskData::new($project));

        $this->asActor($actor, fn () => $this->dispatch($command));
    }

    /**
     * Deletes the project as the actor, with where its tasks go when that is given.
     *
     * @param  Actor  $actor
     * @param  Project  $project
     * @param  string|Option<string>  $destination
     * @return void
     */
    private function deleteProject(Actor $actor, Project $project, string|Option $destination = new None()): void
    {
        $command = new DeleteProjectCommand($project->id, DeleteProjectData::new(destination: $destination));

        $this->asActor($actor, fn () => $this->dispatch($command));
    }

    /**
     * What the agent reads after it used a tool of the journal.
     */
    private function afterTool(Actor $agent): string
    {
        return $this->contextOf($agent, 'PostToolUse', ToolType::Journal);
    }

    /**
     * What the agent reads before it uses its shell.
     */
    private function toolRequestOfHost(Actor $agent): string
    {
        return $this->contextOf($agent, 'PreToolUse', ToolType::Shell);
    }

    /**
     * @return string
     */
    private function contextOf(Actor $agent, string $event, ToolType $type): string
    {
        $command = new ListenHookCommand($agent->actorId(), new HookCall($event, [], $type));

        return $this->dispatch($command)->context->getOrElse('');
    }
}
