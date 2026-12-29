<?php

declare(strict_types=1);

namespace Domain\Tasks\Tests\Support;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Bus\Command;
use Domain\Core\Agents\Commands\DeleteAgent\DeleteAgentCommand;
use Domain\Core\Agents\Data\DeleteAgentData;
use Domain\Core\Agents\Jobs\StartWithNotice;
use Domain\Core\Agents\Resources\AgentResource;
use Domain\Core\Agents\Tests\Support\SeedsAssignments;
use Domain\Tasks\Commands\AssignTask\AssignTaskCommand;
use Domain\Tasks\Commands\CreateTask\CreateTaskCommand;
use Domain\Tasks\Commands\CreateTaskLog\CreateTaskLogCommand;
use Domain\Tasks\Commands\DeleteTask\DeleteTaskCommand;
use Domain\Tasks\Commands\ReleaseTasks\ReleaseTasksCommand;
use Domain\Tasks\Commands\UpdateTask\UpdateTaskCommand;
use Domain\Tasks\Data\AssignTaskData;
use Domain\Tasks\Data\CreateTaskData;
use Domain\Tasks\Data\CreateTaskLogData;
use Domain\Tasks\Data\UpdateTaskData;
use Domain\Tasks\Enums\TaskHolding;
use Domain\Tasks\Enums\TaskStatus;
use Domain\Tasks\Exceptions\TaskRefused;
use Domain\Tasks\Models\Task;
use Domain\Tasks\Overview\TaskOverviewSection;
use Domain\Tasks\Support\TaskAccess;
use Domain\Tasks\Support\TaskReceivers;
use Illuminate\Support\Facades\Queue;
use Override;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(TaskAccess::class)]
final class TaskAccessTest extends EngineTestCase
{
    use SeedsAssignments;

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function setUp(): void
    {
        parent::setUp();

        Queue::fake([StartWithNotice::class]);
    }

    public function test_only_the_holder_those_above_it_and_a_user_change_a_task(): void
    {
        $user = $this->actor();
        [$parent, $child] = $this->assignedFamily();
        $stranger = $this->agentOn($child->accountId);
        $taskId = $this->taskOf($child);

        foreach ([$child, $parent, $user] as $allowed) {
            $this->asActor($allowed, fn () => $this->dispatch($this->logOn($taskId)));
        }

        foreach ($this->changesOf($taskId) as $change) {
            $this->assertRefused($stranger, $change, $this->heldBy($child, $taskId));
        }

        foreach ($this->changesOf($parentTaskId = $this->taskOf($parent)) as $change) {
            $this->assertRefused($child, $change, $this->heldBy($parent, $parentTaskId));
        }

        $this->asActor($child, fn () => $this->dispatch(new DeleteTaskCommand($taskId)));

        $this->assertDatabaseMissing('tasks', ['id' => $taskId]);
        $this->assertDatabaseHas('tasks', ['id' => $parentTaskId]);
    }

    public function test_a_child_finishes_a_task_it_was_given_and_does_not_delete_it(): void
    {
        $this->actor();

        [$parent, $child] = $this->assignedFamily();
        $taskId = $this->taskOf($parent);

        $this->dispatch(new AssignTaskCommand($taskId, AssignTaskData::new($child->id)));

        $refusal = TaskRefused::givenFromAbove(Task::query()->findOrFail($taskId)->number);

        $this->assertRefused($child, new DeleteTaskCommand($taskId), $refusal);

        $this->asActor($child, fn () => $this->dispatch($this->moveTo($taskId, TaskStatus::Completed)));
        $this->asActor($parent, fn () => $this->dispatch(new DeleteTaskCommand($taskId)));

        $this->assertDatabaseMissing('tasks', ['id' => $taskId]);
    }

    public function test_the_first_agent_that_starts_a_task_of_nobody_has_it(): void
    {
        $this->actor();

        $first = $this->agentActor();
        $second = $this->agentOn($first->accountId);
        $taskId = $this->taskOfNobody();

        $this->assertRefused($first, $this->logOn($taskId), $this->untaken($taskId));
        $this->assertRefused($first, $this->moveTo($taskId, TaskStatus::Completed), $this->untaken($taskId));
        $this->assertRefused($first, new DeleteTaskCommand($taskId), $this->untaken($taskId));

        $this->asActor($first, fn () => $this->dispatch($this->moveTo($taskId, TaskStatus::Started)));

        $this->assertRefused($second, $this->moveTo($taskId, TaskStatus::Started), $this->heldBy($first, $taskId));
        $this->assertTrue(Task::query()->findOrFail($taskId)->isHeldBy($first));
    }

    public function test_an_agent_gives_away_a_task_of_nobody_without_starting_it(): void
    {
        $this->actor();

        $giver = $this->agentActor();
        $receiver = $this->agentOn($giver->accountId);
        $taskId = $this->taskOfNobody();
        $assign = new AssignTaskCommand($taskId, AssignTaskData::new($receiver->id));

        $this->asActor($giver, fn () => $this->dispatch($assign));

        $this->assertTrue(Task::query()->findOrFail($taskId)->isHeldBy($receiver));
        $this->assertRefused($giver, $assign, $this->heldBy($receiver, $taskId));
    }

    public function test_the_maker_of_a_task_nobody_has_and_the_agents_above_it_change_it(): void
    {
        $this->actor();

        [$parent, $child] = $this->assignedFamily();
        $stranger = $this->agentOn($child->accountId);
        $taskId = $this->asActor($child, $this->taskOfNobody(...));

        foreach ([$child, $parent] as $allowed) {
            $this->asActor($allowed, fn () => $this->dispatch($this->logOn($taskId)));
        }

        $this->assertRefused($stranger, $this->logOn($taskId), $this->untaken($taskId));

        $this->asActor($child, fn () => $this->dispatch(new DeleteTaskCommand($taskId)));

        $this->assertDatabaseMissing('tasks', ['id' => $taskId]);
    }

    public function test_an_agent_that_lost_a_task_no_longer_changes_it(): void
    {
        $this->actor();

        $loser = $this->agentActor();
        $winner = $this->agentOn($loser->accountId);
        $taskId = $this->taskOf($loser);

        $this->dispatch(new AssignTaskCommand($taskId, AssignTaskData::new($winner->id)));

        foreach ($this->changesOf($taskId) as $change) {
            $this->assertRefused($loser, $change, $this->heldBy($winner, $taskId));
        }
    }

    public function test_the_tasks_of_a_deleted_agent_wait_for_a_user_and_it_has_no_right_left(): void
    {
        $user = $this->actor();
        $gone = $this->agentActor();
        $other = $this->agentOn($gone->accountId);
        $taskId = $this->taskOf($gone);

        $this->dispatch(new DeleteAgentCommand($gone->id, DeleteAgentData::new()));

        $this->assertSame(TaskHolding::Lost, Task::query()->findOrFail($taskId)->holding);
        $this->assertRefused($gone, $this->logOn($taskId), TaskRefused::strangeActor());
        $this->assertRefused($other, $this->moveTo($taskId, TaskStatus::Started), $this->untaken($taskId));
        $this->assertSame([], $this->app->make(TaskOverviewSection::class)->linesFor($other));

        $this->dispatch($this->moveTo($taskId, TaskStatus::Started));

        $this->assertTrue(Task::query()->findOrFail($taskId)->isHeldBy($user));
        $this->assertSame(TaskHolding::Held, Task::query()->findOrFail($taskId)->holding);
    }

    public function test_a_task_that_lost_who_had_it_is_taken_or_given_again_by_who_gave_it(): void
    {
        $giver = $this->agentActor();
        [$holder, $other] = [$this->agentOn($giver->accountId), $this->agentOn($giver->accountId)];
        $taskIds = [$this->taskOf($giver), $this->taskOf($giver)];

        foreach ($taskIds as $taskId) {
            $this->asActor($giver, fn () => $this->dispatch(
                new AssignTaskCommand($taskId, AssignTaskData::new($holder->id)),
            ));
        }

        $this->dispatch(new ReleaseTasksCommand($holder->actorId()));

        $this->assertRefused($other, $this->moveTo($taskIds[0], TaskStatus::Started), $this->untaken($taskIds[0]));

        $this->asActor($giver, fn () => $this->dispatch($this->moveTo($taskIds[0], TaskStatus::Started)));
        $this->asActor($giver, fn () => $this->dispatch(
            new AssignTaskCommand($taskIds[1], AssignTaskData::new($other->id)),
        ));

        $this->assertTrue(Task::query()->findOrFail($taskIds[0])->isHeldBy($giver));
        $this->assertTrue(Task::query()->findOrFail($taskIds[1])->isHeldBy($other));
    }

    public function test_existing_tasks_stay_with_their_maker_and_those_of_a_deleted_agent_need_somebody(): void
    {
        $user = $this->actor();
        $agent = $this->agentActor();
        $gone = $this->agentOn($agent->accountId);
        $taskIds = array_map($this->taskOf(...), [$user, $agent, $gone]);

        $this->dispatch(new DeleteAgentCommand($gone->id, DeleteAgentData::new()));

        $folder = base_path('domain/Tasks/database/migrations');
        $holders = require "{$folder}/2026_12_31_430000_give_every_task_a_holder.php";
        $answers = require "{$folder}/2027_01_13_100000_say_in_one_column_who_has_a_task_and_where_it_belongs.php";

        $answers->down();
        $holders->down();
        $holders->up();
        $answers->up();

        $tasks = Task::query()->findOrFail($taskIds)->sortBy('number')->values();

        $this->assertTrue($tasks[0]->isHeldBy($user));
        $this->assertTrue($tasks[1]->isHeldBy($agent));
        $this->assertTrue($tasks[2]->holder_actor_id->isEmpty());
        $this->assertSame(
            [TaskHolding::Held, TaskHolding::Held, TaskHolding::Lost],
            $tasks->pluck('holding')->all(),
        );
    }

    /**
     * Each command that changes the task.
     *
     * @param  string  $taskId
     * @return list<Command<*>>
     */
    private function changesOf(string $taskId): array
    {
        return [
            $this->logOn($taskId),
            $this->moveTo($taskId, TaskStatus::Started),
            $this->moveTo($taskId, TaskStatus::Completed),
            new DeleteTaskCommand($taskId),
        ];
    }

    /**
     * @param  string  $taskId
     * @return CreateTaskLogCommand
     */
    private function logOn(string $taskId): CreateTaskLogCommand
    {
        return new CreateTaskLogCommand($taskId, CreateTaskLogData::new(text: 'Halfway.'));
    }

    /**
     * @param  string  $taskId
     * @param  TaskStatus  $status
     * @return UpdateTaskCommand
     */
    private function moveTo(string $taskId, TaskStatus $status): UpdateTaskCommand
    {
        return new UpdateTaskCommand($taskId, UpdateTaskData::fromTaskStatus($status));
    }

    /**
     * Refuses the actor the command, in words that hold the text.
     *
     * @param  Actor  $actor
     * @param  Command<*>  $command
     * @param  string  $text
     */
    private function assertRefused(Actor $actor, Command $command, TaskRefused $refusal): void
    {
        $this->assertThrows(
            fn () => $this->asActor($actor, fn () => $this->dispatch($command)),
            TaskRefused::class,
            $refusal->getMessage(),
        );
    }

    /**
     * The refusal of a task the actor has.
     */
    private function heldBy(AgentResource $holder, string $taskId): TaskRefused
    {
        return TaskRefused::heldByAnother(Task::query()->findOrFail($taskId)->label(), $holder->name);
    }

    /**
     * The refusal of a task nobody has.
     */
    private function untaken(string $taskId): TaskRefused
    {
        return TaskRefused::untaken(Task::query()->findOrFail($taskId));
    }

    /**
     * The id of an open task the actor made.
     */
    private function taskOf(Actor $actor): string
    {
        $command = new CreateTaskCommand(CreateTaskData::new(title: 'Fix the socket'));

        return $this->asActor($actor, fn (): string => $this->dispatch($command)->id);
    }

    /**
     * The id of an open task nobody has.
     */
    private function taskOfNobody(): string
    {
        $data = CreateTaskData::new(title: 'Fix the socket', holder: TaskReceivers::ANYONE);

        return $this->dispatch(new CreateTaskCommand($data))->id;
    }
}
