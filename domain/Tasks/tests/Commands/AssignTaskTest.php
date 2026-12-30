<?php

declare(strict_types=1);

namespace Domain\Tasks\Tests\Commands;

use App\Engine\Actors\Contracts\Actor;
use Domain\Core\Agents\Commands\DeleteAgent\DeleteAgentCommand;
use Domain\Core\Agents\Data\DeleteAgentData;
use Domain\Core\Agents\Events\AgentNoticeWithdrawn;
use Domain\Core\Agents\Jobs\StartWithNotice;
use Domain\Core\Agents\Tests\Support\RecordsNativeChildren;
use Domain\Core\Agents\Tests\Support\SeedsAssignments;
use Domain\Core\Inboxes\Commands\ArchiveInbox\ArchiveInboxCommand;
use Domain\Tasks\Commands\AssignTask\AssignTaskCommand;
use Domain\Tasks\Commands\BlockTask\BlockTaskCommand;
use Domain\Tasks\Commands\CreateTask\CreateTaskCommand;
use Domain\Tasks\Commands\DeleteTask\DeleteTaskCommand;
use Domain\Tasks\Commands\UpdateTask\UpdateTaskCommand;
use Domain\Tasks\Data\AssignTaskData;
use Domain\Tasks\Data\BlockTaskData;
use Domain\Tasks\Data\CreateTaskData;
use Domain\Tasks\Data\UpdateTaskData;
use Domain\Tasks\Enums\TaskHolding;
use Domain\Tasks\Enums\TaskNews;
use Domain\Tasks\Enums\TaskStatus;
use Domain\Tasks\Exceptions\TaskRefused;
use Domain\Tasks\Models\Task;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Queue;
use Override;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(AssignTaskCommand::class)]
final class AssignTaskTest extends EngineTestCase
{
    use RecordsNativeChildren;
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

    public function test_an_agent_that_gets_a_task_is_told_once_and_the_task_is_open_again(): void
    {
        $user = $this->actor();
        $giver = $this->agentActor();
        $receiver = $this->agentOn($giver->accountId);
        $task = $this->taskOf($giver, TaskStatus::Started);

        $revision = $task->fresh()?->holder_revision;

        $this->give($giver, $task, $receiver->id);

        $this->assertTrue($task->fresh()?->isHeldBy($receiver));
        $this->assertSame($giver->actorId, $task->fresh()->giver_actor_id->get());
        $this->assertSame($revision + 1, $task->fresh()->holder_revision);
        $this->assertSame(TaskStatus::Open, $task->fresh()->status);
        $this->assertStringContainsString(TaskNews::Given->promptFor($giver->name, $task->projectName(), $task->nameForAgents()), $this->heardBy($receiver));

        $this->moveTo($receiver, $task, TaskStatus::Started);
        $this->give($user, $task, $receiver->id);

        $this->assertSame(TaskStatus::Started, $task->fresh()->status);
        $this->assertSame($revision + 1, $task->fresh()->holder_revision);
        $this->assertStringNotContainsString("task {$task->number}", $this->heardBy($receiver));
    }

    public function test_an_agent_is_not_told_of_a_task_that_moved_on_meanwhile(): void
    {
        $user = $this->actor();
        $first = $this->agentActor();
        $second = $this->agentOn($first->accountId);
        $task = $this->taskOf($user);

        $this->give($user, $task, $first->id);
        $this->give($user, $task, $second->id);

        $this->assertStringNotContainsString("task {$task->number}", $this->heardBy($first));
        $this->assertStringContainsString("task {$task->number}", $this->heardBy($second));
    }

    #[DataProvider('noticeEndingChanges')]
    public function test_a_change_that_ends_the_need_for_a_task_notice_withdraws_it(string $change): void
    {
        $user = $this->actor();
        $agent = $this->agentActor();
        $task = $this->taskOf($user);

        $this->give($user, $task, $agent->id);

        $withdrawn = [];

        Event::listen(
            AgentNoticeWithdrawn::class,
            static function (AgentNoticeWithdrawn $notice) use (&$withdrawn): void {
                $withdrawn[] = [$notice->actorId, ...$notice->sources];
            },
        );

        match ($change) {
            'start' => $this->moveTo($agent, $task, TaskStatus::Started),
            'complete' => $this->moveTo($agent, $task, TaskStatus::Completed),
            'delete' => $this->dispatch(new DeleteTaskCommand($task->id)),
        };

        $this->assertSame([[$agent->actorId, "task:{$task->id}"]], $withdrawn);
    }

    /**
     * @return array<string, array{string}>
     */
    public static function noticeEndingChanges(): array
    {
        return [
            'start' => ['start'],
            'complete' => ['complete'],
            'delete' => ['delete'],
        ];
    }

    public function test_a_finished_task_stays_finished_and_a_blocked_one_blocked_with_a_holder(): void
    {
        $user = $this->actor();
        $agent = $this->agentActor();
        $finished = $this->taskOf($user, TaskStatus::Completed);
        $blocked = $this->taskOf($user, TaskStatus::Started);

        $this->moveTo($user, $blocked, TaskStatus::Blocked);
        $this->give($user, $finished, $agent->id);

        $this->assertRefused($user, $blocked, 'anyone', TaskRefused::blocked($blocked->number));

        $this->give($user, $blocked, $agent->id);

        $this->assertSame(TaskStatus::Completed, $finished->fresh()?->status);
        $this->assertSame(TaskStatus::Blocked, $blocked->fresh()?->status);
        $this->assertTrue($blocked->fresh()->isHeldBy($agent));
        $this->assertStringNotContainsString("task {$finished->number}", $this->heardBy($agent));
    }

    public function test_a_task_goes_to_nobody_who_cannot_do_it(): void
    {
        $user = $this->actor();
        [$parent, $child, $inboxId] = $this->assignedFamily();
        $stranger = $this->agentOn($parent->accountId);
        $native = $this->startedChildOf($stranger, $this->runOf($stranger->actorId, 'claude'));
        $task = $this->taskOf($stranger);

        $this->assertRefused($stranger, $task, $native->id, TaskRefused::receiverDone($native->name));
        $this->assertRefused($stranger, $task, $child->id, TaskRefused::strangeChild($child->name, $parent->name));
        $this->assertRefused($stranger, $task, 'nobody-there', TaskRefused::receiverGone());

        $this->give($user, $task, $child->id);

        $this->assertTrue($task->fresh()?->isHeldBy($child));

        $fromAbove = $this->taskOf($parent);

        $this->give($parent, $fromAbove, $child->id);

        $this->assertRefused($child, $fromAbove, $parent->id, TaskRefused::givenFromAbove($fromAbove->number));

        $this->dispatch(new ArchiveInboxCommand($inboxId));

        $this->assertRefused($user, $task, $child->id, TaskRefused::receiverDone($child->name));
    }

    public function test_unfinished_tasks_go_back_to_the_parent_once_the_work_of_the_child_is_closed(): void
    {
        $this->actor();

        [$parent, $child, $inboxId] = $this->assignedFamily();
        $started = $this->taskOf($child, TaskStatus::Started);
        $finished = $this->taskOf($child, TaskStatus::Completed);

        $this->asActor($child, fn () => $this->write($inboxId, 'Half of it is done.'));

        $this->assertTrue($started->fresh()?->isHeldBy($child));

        $this->dispatch(new ArchiveInboxCommand($inboxId));

        $this->assertTrue($started->fresh()->isHeldBy($parent));
        $this->assertSame(TaskStatus::Open, $started->fresh()->status);
        $this->assertTrue($finished->fresh()?->isHeldBy($child));
        $this->assertStringContainsString("task {$started->number}", $this->heardBy($parent));
    }

    public function test_the_tasks_of_a_deleted_child_go_to_its_parent(): void
    {
        $this->actor();

        [$parent, $child] = $this->assignedFamily();
        $task = $this->taskOf($child, TaskStatus::Started);

        $this->dispatch(new DeleteAgentCommand($child->id, DeleteAgentData::new()));

        $this->assertTrue($task->fresh()?->isHeldBy($parent));
        $this->assertSame(TaskHolding::Held, $task->fresh()->holding);
    }

    public function test_a_new_task_is_made_for_another_or_for_anyone(): void
    {
        $this->actor();

        $agent = $this->agentActor();
        $given = $this->dispatch(new CreateTaskCommand(CreateTaskData::new(title: 'Fix it', holder: $agent->id)));
        $free = $this->dispatch(new CreateTaskCommand(CreateTaskData::new(title: 'Read it', holder: 'anyone')));

        $this->assertSame($agent->actorId, $given->holderActorId->get());

        $found = Task::query()->findOrFail($given->id);
        $line = TaskNews::Given->promptFor('Tester', $found->projectName(), $found->nameForAgents());

        $this->assertStringContainsString($line, $this->heardBy($agent));
        $this->assertTrue($free->holderActorId->isEmpty());
        $this->assertSame(TaskHolding::Anyone, $free->holding);
    }

    /**
     * Gives the task to the holder of the name, as the actor.
     */
    private function give(Actor $giver, Task $task, string $holder): void
    {
        $command = new AssignTaskCommand($task->id, AssignTaskData::new($holder));

        $this->asActor($giver, fn () => $this->dispatch($command));
    }

    /**
     * @param  Actor  $actor
     * @param  Task  $task
     * @param  TaskStatus  $status
     * @return void
     */
    private function moveTo(Actor $actor, Task $task, TaskStatus $status): void
    {
        $command = $status === TaskStatus::Blocked
            ? new BlockTaskCommand($task->id, BlockTaskData::new('It waits for the release.'))
            : new UpdateTaskCommand($task->id, UpdateTaskData::fromTaskStatus($status));

        $this->asActor($actor, fn () => $this->dispatch($command));
    }

    /**
     * A task of the actor, moved to the status.
     */
    private function taskOf(Actor $actor, TaskStatus $status = TaskStatus::Open): Task
    {
        $command = new CreateTaskCommand(CreateTaskData::new(title: 'Fix the socket'));
        $task = Task::query()->findOrFail($this->asActor($actor, fn (): string => $this->dispatch($command)->id));

        if ($status->isNot(TaskStatus::Open)) {
            $this->moveTo($actor, $task, $status);
        }

        return $task;
    }

    /**
     * What the agent reads before its next tool.
     */
    private function heardBy(Actor $agent): string
    {
        return $this->toolRequestOf($agent)->context->getOrElse('');
    }

    /**
     * Asserts the task does not go to the holder, for the reason of the refusal.
     */
    private function assertRefused(Actor $giver, Task $task, string $holder, TaskRefused $refusal): void
    {
        $this->assertThrows(
            fn () => $this->give($giver, $task, $holder),
            TaskRefused::class,
            $refusal->getMessage(),
        );
    }
}
