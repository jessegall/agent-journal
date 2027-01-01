<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Tests\Commands;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Drivers\Enums\StartStep;
use App\Engine\Sessions\TurnLock;
use Domain\Core\Agents\Commands\ReadShownMessages\ReadShownMessagesCommand;
use Domain\Core\Agents\Commands\RecordAgentStart\RecordAgentStartCommand;
use Domain\Core\Agents\Commands\StartWithNotice\StartWithNoticeCommand;
use Domain\Core\Agents\Data\HoldAgentNoticeData;
use Domain\Core\Agents\Data\StartFailureData;
use Domain\Core\Agents\Dto\StartObservation;
use Domain\Core\Agents\Enums\AgentStartStatus;
use Domain\Core\Agents\Events\AgentNoticeHeld;
use Domain\Core\Agents\Jobs\DeliverMessage;
use Domain\Core\Agents\Jobs\ReplyToMessage;
use Domain\Core\Agents\Jobs\StartWithNotice;
use Domain\Core\Agents\Models\AgentStart;
use Domain\Core\Agents\Tests\Support\SeedsAccounts;
use Domain\Core\Agents\Tests\Support\SeedsAssignments;
use Domain\Core\Inboxes\Tests\Support\SeedsInbox;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Queue;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(StartWithNoticeCommand::class)]
final class StartWithNoticeTest extends EngineTestCase
{
    use SeedsAccounts;
    use SeedsAssignments;
    use SeedsInbox;

    public function test_the_work_is_held_and_a_turn_starts_in_the_inbox_shared_with_the_owner(): void
    {
        Queue::fake([StartWithNotice::class]);

        $user = $this->actor();
        $agent = $this->agentActor();
        $inbox = $this->openInbox('Talk', $user, $agent);

        $this->recordEvents();

        $this->startWith($agent, 'Your work got a remark.');

        $this->assertRaised(
            AgentNoticeHeld::class,
            static fn (AgentNoticeHeld $event): bool => $event->actorId === $agent->actorId()
                && $event->source === 'message:01JA'
                && $event->text === 'Your work got a remark.',
        );

        Queue::assertPushed(
            StartWithNotice::class,
            static fn (StartWithNotice $job): bool => $job->actorId === $agent->actorId()
                && $job->inboxId === $inbox->id
                && $job->source === 'message:01JA',
        );
    }

    public function test_an_agent_without_an_inbox_only_keeps_the_work(): void
    {
        Queue::fake([StartWithNotice::class]);

        $this->actor();
        $agent = $this->agentActor();

        $this->recordEvents();

        $this->startWith($agent, 'Your work got a remark.');

        $this->assertRaisedTimes(AgentNoticeHeld::class, 1);
        Queue::assertNotPushed(StartWithNotice::class);
    }

    public function test_the_chat_of_an_idle_agent_shows_a_start_at_once_that_waits_for_its_worker(): void
    {
        Queue::fake([StartWithNotice::class]);

        $user = $this->actor();
        $agent = $this->agentActor();
        $inbox = $this->openInbox('Talk', $user, $agent);

        $this->startWith($agent, 'Your question was answered.');

        $start = AgentStart::query()->forActor($agent)->sole();

        $this->assertSame([$inbox->id, AgentStartStatus::Running], [$start->inbox_id, $start->status]);
        $this->assertTrue($start->isToBegin());
    }

    public function test_an_agent_at_work_gets_no_start(): void
    {
        Queue::fake([StartWithNotice::class]);

        $user = $this->actor();
        $agent = $this->agentActor();
        $this->openInbox('Talk', $user, $agent);

        $worker = new TurnLock(DB::connectUsing('worker', config()->array('database.connections.pgsql')));
        $this->assertTrue($worker->hasTaken($agent->actorId()));

        try {
            $this->startWith($agent, 'Your work got a remark.');
        } finally {
            $worker->release($agent->actorId());
        }

        $this->assertSame(0, AgentStart::query()->count());
    }

    public function test_the_chat_shows_no_start_for_news_before_the_brief_is_there_and_shows_it_from_then_on(): void
    {
        Queue::fake([ReplyToMessage::class, DeliverMessage::class, StartWithNotice::class]);

        [, $child, $inboxId, $briefId] = $this->assignedFamily();
        $starts = fn (): int => AgentStart::query()->forActorId($child->actorId)
            ->withStatus(AgentStartStatus::Running)
            ->count();

        $this->startWith($child->actorId, 'A comment waits.');

        $this->assertSame(0, $starts());

        $this->asActor($child, fn () => $this->dispatch(new ReadShownMessagesCommand([$inboxId], [$briefId => 1])));

        $this->startWith($child->actorId, 'A comment waits.');

        $this->assertSame(1, $starts());
    }

    public function test_news_leaves_a_start_that_failed_as_it_is(): void
    {
        Queue::fake([StartWithNotice::class]);

        $user = $this->actor();
        $agent = $this->agentActor();
        $inbox = $this->openInbox('Talk', $user, $agent);
        $failure = StartFailureData::from(['reason' => 'No room.']);

        $this->dispatch(new RecordAgentStartCommand(
            $agent->actorId(),
            $inbox->id,
            StartObservation::failed($failure, [StartStep::StartDriver]),
        ));

        $this->startWith($agent, 'Your work got a remark.');

        $this->assertSame(AgentStartStatus::Failed, AgentStart::query()->forActor($agent)->sole()->status);
    }

    /**
     * Hands the agent work to start with.
     */
    private function startWith(Actor|string $agent, string $text): void
    {
        $actorId = $agent instanceof Actor ? $agent->actorId() : $agent;
        $data = HoldAgentNoticeData::new('message:01JA', $text);

        $this->dispatch(new StartWithNoticeCommand($actorId, $data));
    }
}
