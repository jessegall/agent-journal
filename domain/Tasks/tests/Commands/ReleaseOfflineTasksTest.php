<?php

declare(strict_types=1);

namespace Domain\Tasks\Tests\Commands;

use App\Engine\Records\RecordReference;
use App\Engine\States\Contracts\KnownFrameReader;
use Domain\Core\Agents\Contracts\AgentsApi;
use Domain\Core\Agents\Dto\RecordNotice;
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
        $started = $this->taskFor($agent, 'Fix the plug')->id;
        $done = $this->taskFor($agent, 'Fix the login')->id;
        $this->asActor($agent, fn () => $this->dispatch(
            new UpdateTaskCommand($started, UpdateTaskData::fromTaskStatus(TaskStatus::Started)),
        ));
        $this->dispatch(new UpdateTaskCommand($done, UpdateTaskData::fromTaskStatus(TaskStatus::Completed)));

        $this->dispatch(new ReleaseOfflineTasksCommand($agent->actorId()));

        $this->assertSame(TaskStatus::Open, $this->taskNow($started)->status);
        $this->assertSame(TaskHolding::Lost, $this->taskNow($started)->holding);
        $this->assertTrue($this->taskNow($done)->isHeldBy($agent));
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
        $agents = $this->app->make(AgentsApi::class);

        foreach ([$given, $pooled] as $taskId) {
            $record = RecordReference::to(Task::class, $taskId);
            $agents->holdNotice(new RecordNotice($agent->actorId(), $record, 'Pending'));
            $agents->holdNotice(new RecordNotice($other->actorId(), $record, 'Pending'));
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
        $agents->holdNotice(new RecordNotice($agent->actorId(), $record, 'Pending again'));

        $this->dispatch(new ReleaseOfflineTasksCommand($agent->actorId()));

        $this->assertSame(TaskHolding::Lost, $this->taskNow($given)->holding);
        $old = $reader->heldBy(HeldNoticesState::class, [$agent->actorId()]);
        $source = $record->toText();
        $oldNotices = array_filter($old, static fn (HeldNoticesState $state): bool => $state->holds($source));
        $this->assertCount(0, $oldNotices);
    }
}
