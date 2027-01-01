<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Tests\Jobs;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Docker\Contracts\DockerService;
use App\Engine\Sessions\Commands\StopDriverRun\StopDriverRunCommand;
use App\Engine\States\Models\ActorFrame;
use Domain\Core\Agents\Enums\AgentStartStatus;
use Domain\Core\Agents\Jobs\DeliverNotice;
use Domain\Core\Agents\Jobs\ReplyToNotice;
use Domain\Core\Agents\Models\AgentStart;
use Domain\Core\Agents\Tests\Support\SeedsAccounts;
use Domain\Core\Inboxes\Tests\Support\SeedsInbox;
use Illuminate\Support\Facades\Queue;
use Override;
use Tests\Drivers\SeenDocker;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(DeliverNotice::class)]
final class DeliverNoticeTest extends EngineTestCase
{
    use SeedsAccounts;
    use SeedsInbox;

    private Actor $agent;

    private string $inboxId;

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function setUp(): void
    {
        parent::setUp();

        $user = $this->actor();

        $this->agent = $this->agentActor();
        $this->inboxId = $this->openInbox('Talk', [$user, $this->agent])->id;

        Queue::fake([ReplyToNotice::class]);
    }

    public function test_the_chat_of_an_idle_agent_shows_the_start_the_notice_brings(): void
    {
        $this->deliver('The tests ended.');

        $this->assertSame(AgentStartStatus::Running, AgentStart::query()->forActor($this->agent)->sole()->status);
    }

    public function test_an_agent_the_journal_runs_gets_one_turn_on_the_notice(): void
    {
        $this->deliver('The tests ended.');

        Queue::assertPushedTimes(ReplyToNotice::class, 1);

        Queue::assertPushed(
            ReplyToNotice::class,
            fn (ReplyToNotice $turn): bool => $turn->actorId === $this->agent->actorId()
                && $turn->inboxId === $this->inboxId
                && $turn->notice === 'The tests ended.',
        );
    }

    public function test_a_notice_for_an_agent_whose_turn_was_stopped_is_held_without_a_turn(): void
    {
        $this->app->instance(DockerService::class, new SeenDocker());

        $run = $this->workInRun($this->agent, $this->inboxId);

        $this->dispatch(new StopDriverRunCommand($run->id));

        $this->deliver('The tests ended.');

        $held = ActorFrame::query()
            ->where('actor_id', $this->agent->actorId())
            ->where('type', 'agents.held_notices')
            ->firstOrFail();

        Queue::assertNotPushed(ReplyToNotice::class);

        $this->assertContains('The tests ended.', array_column($held->data['heldNotices'], 'text'));
    }

    /**
     * Runs the job of one notice for the agent.
     */
    private function deliver(string $notice): void
    {
        $this->app->call([new DeliverNotice($this->agent->actorId(), $this->inboxId, $notice), 'handle']);
    }
}
