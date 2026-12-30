<?php

declare(strict_types=1);

namespace Domain\Tasks\Tests\Commands;

use App\Engine\Records\RecordReference;
use App\Engine\States\Contracts\KnownFrameReader;
use Domain\Core\Agents\Commands\HoldAgentNotice\HoldAgentNoticeCommand;
use Domain\Core\Agents\Data\HoldAgentNoticeData;
use Domain\Core\Agents\States\HeldNoticesState;
use Domain\Tasks\Commands\AssignTask\AssignTaskCommand;
use Domain\Tasks\Commands\ReleaseOfflineTasks\ReleaseOfflineTasksCommand;
use Domain\Tasks\Commands\StartNextTask\StartNextTaskCommand;
use Domain\Tasks\Commands\UpdateTask\UpdateTaskCommand;
use Domain\Tasks\Data\AssignTaskData;
use Domain\Tasks\Data\UpdateTaskData;
use Domain\Tasks\Enums\TaskHolding;
use Domain\Tasks\Enums\TaskStatus;
use Domain\Tasks\Models\Task;
use Domain\Tasks\Tests\Support\SeedsOnlineAgents;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(ReleaseOfflineTasksCommand::class)]
final class ReleaseOfflineTasksTest extends EngineTestCase
{
    use SeedsOnlineAgents;

    public function test_a_task_goes_back_to_an_online_giver_and_else_needs_a_user(): void
    {
        $this->holdHandOuts();

        $this->actor();

        $agent = $this->onlineAgent();
        $startedTaskId = $this->taskFor($agent, 'Fix the plug')->id;
        $doneTaskId = $this->taskFor($agent, 'Fix the login')->id;

        $this->asActor($agent, fn () => $this->dispatch(
            new UpdateTaskCommand($startedTaskId, UpdateTaskData::fromTaskStatus(TaskStatus::Started)),
        ));

        $this->dispatch(new UpdateTaskCommand($doneTaskId, UpdateTaskData::fromTaskStatus(TaskStatus::Completed)));

        $this->dispatch(new ReleaseOfflineTasksCommand($agent->actorId()));

        $this->assertSame(TaskStatus::Open, $this->taskNow($startedTaskId)->status);
        $this->assertSame(TaskHolding::Lost, $this->taskNow($startedTaskId)->holding);
        $this->assertTrue($this->taskNow($doneTaskId)->isHeldBy($agent));
    }

    public function test_the_giver_gets_it_while_online_and_a_task_that_was_left_to_anyone_goes_to_anyone(): void
    {
        $this->holdHandOuts();

        $this->actor();

        $agent = $this->onlineAgent();
        $pooled = $this->unassignedTask()->id;

        $this->dispatch(new StartNextTaskCommand($agent->actorId()));

        $given = $this->taskFor($agent)->id;
        $user = $this->userComesOnline();

        $this->dispatch(new ReleaseOfflineTasksCommand($agent->actorId()));

        $this->assertTrue($this->taskNow($given)->isHeldBy($user));
        $this->assertTrue($this->taskNow($pooled)->isForAnyone());
    }

    public function test_release_withdraws_only_the_previous_holders_notices(): void
    {
        $this->holdHandOuts();

        $this->actor();

        $agent = $this->onlineAgent();
        $pooled = $this->unassignedTask()->id;

        $this->dispatch(new StartNextTaskCommand($agent->actorId()));

        $given = $this->taskFor($agent)->id;
        $other = $this->onlineAgent();

        $this->userComesOnline();

        foreach ([$given, $pooled] as $taskId) {
            $record = RecordReference::to(Task::class, $taskId);
            $data = HoldAgentNoticeData::new($record->toText(), 'Pending');

            $this->dispatch(new HoldAgentNoticeCommand($agent->actorId(), $data));
            $this->dispatch(new HoldAgentNoticeCommand($other->actorId(), $data));
        }

        $this->dispatch(new ReleaseOfflineTasksCommand($agent->actorId()));

        $reader = $this->app->make(KnownFrameReader::class);
        $old = $reader->heldBy(HeldNoticesState::class, [$agent->actorId()]);
        $kept = $reader->heldBy(HeldNoticesState::class, [$other->actorId()]);

        foreach ([$given, $pooled] as $taskId) {
            $source = RecordReference::to(Task::class, $taskId)->toText();
            $oldNotices = array_filter($old, static fn (HeldNoticesState $state): bool => $state->holds($source));
            $keptNotices = array_filter($kept, static fn (HeldNoticesState $state): bool => $state->holds($source));

            $this->assertCount(0, $oldNotices);
            $this->assertCount(1, $keptNotices);
        }

        $data = AssignTaskData::new($agent->actorId());

        $this->dispatch(new AssignTaskCommand($given, $data));

        $record = RecordReference::to(Task::class, $given);
        $notice = HoldAgentNoticeData::new($record->toText(), 'Pending again');

        $this->dispatch(new HoldAgentNoticeCommand($agent->actorId(), $notice));

        $this->dispatch(new ReleaseOfflineTasksCommand($agent->actorId()));

        $this->assertSame(TaskHolding::Lost, $this->taskNow($given)->holding);

        $old = $reader->heldBy(HeldNoticesState::class, [$agent->actorId()]);
        $source = $record->toText();
        $oldNotices = array_filter($old, static fn (HeldNoticesState $state): bool => $state->holds($source));

        $this->assertCount(0, $oldNotices);
    }
}
