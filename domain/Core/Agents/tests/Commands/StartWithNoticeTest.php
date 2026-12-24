<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Tests\Commands;

use App\Engine\Actors\Contracts\Actor;
use Domain\Core\Agents\Commands\StartWithNotice\StartWithNoticeCommand;
use Domain\Core\Agents\Data\HoldAgentNoticeData;
use Domain\Core\Agents\Events\AgentNoticeHeld;
use Domain\Core\Agents\Jobs\StartWithNotice;
use Domain\Core\Agents\Tests\Support\SeedsAccounts;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Illuminate\Support\Facades\Queue;
use Tests\Support\Attributes\CommandTest;
use Tests\Support\EngineTestCase;

#[CommandTest(StartWithNoticeCommand::class)]
final class StartWithNoticeTest extends EngineTestCase
{
    use SeedsAccounts;

    public function test_the_work_is_held_and_a_turn_starts_in_the_inbox_shared_with_the_owner(): void
    {
        Queue::fake([StartWithNotice::class]);

        $user = $this->actor();
        $agent = $this->agentActor();
        $inbox = $this->domain(InboxesApi::class)->create('Talk', $user, $agent);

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

    /**
     * Hands the agent work to start with.
     */
    private function startWith(Actor $agent, string $text): void
    {
        $data = HoldAgentNoticeData::new('message:01JA', $text);

        $this->dispatch(new StartWithNoticeCommand($agent->actorId(), $data));
    }
}
