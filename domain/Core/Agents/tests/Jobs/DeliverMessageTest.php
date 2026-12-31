<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Tests\Jobs;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Actors\Contracts\CurrentActor;
use App\Engine\Machine\MachineShares;
use App\Engine\Sessions\TurnQueue;
use App\Engine\Settings\Commands\UpdateSetting\UpdateSettingCommand;
use Domain\Core\Agents\AgentStartFilters;
use Domain\Core\Agents\Contracts\AgentsApi;
use Domain\Core\Agents\Resources\AgentStartResource;
use Domain\Core\Agents\Commands\DeleteAgent\DeleteAgentCommand;
use Domain\Core\Agents\Data\DeleteAgentData;
use Domain\Core\Agents\Jobs\DeliverMessage;
use Domain\Core\Agents\Jobs\ReplyToMessage;
use Domain\Core\Agents\Models\Agent;
use Domain\Core\Agents\Tests\Support\SeedsAccounts;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Domain\Core\Inboxes\Tests\Support\SeedsInbox;
use Illuminate\Contracts\Queue\Factory;
use Illuminate\Support\Facades\Queue;
use Mockery;
use Override;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\Engine\CountedQueue;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;
use Tests\Support\WritesMachineFiles;

#[TestSubject(DeliverMessage::class)]
final class DeliverMessageTest extends EngineTestCase
{
    use SeedsAccounts;
    use SeedsInbox;
    use WritesMachineFiles;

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

        Queue::fake([ReplyToMessage::class]);
    }

    public function test_an_agent_the_journal_runs_gets_one_turn_on_a_message(): void
    {
        $message = $this->domain(InboxesApi::class)->send($this->inboxId, 'Paint the fence.');

        Queue::assertPushedTimes(ReplyToMessage::class, 1);
        Queue::assertPushed(
            ReplyToMessage::class,
            static fn (ReplyToMessage $turn): bool => $turn->messageId === $message->id,
        );
    }

    public function test_a_turn_with_a_message_of_a_person_starts_first_and_one_of_an_agent_does_not(): void
    {
        $this->domain(InboxesApi::class)->send($this->inboxId, 'Paint the fence.');

        Queue::assertPushed(ReplyToMessage::class, static fn (ReplyToMessage $turn): bool => $turn->isForPerson);

        $writer = $this->agentActor();
        $inboxId = $this->openInbox('Work', [$writer, $this->agent])->id;

        $this->app->make(CurrentActor::class)->actingAs(
            $writer->actorId(),
            fn () => $this->domain(InboxesApi::class)->send($inboxId, 'Paint the gate.'),
        );

        Queue::assertPushed(
            ReplyToMessage::class,
            static fn (ReplyToMessage $turn): bool => $turn->inboxId === $inboxId && ! $turn->isForPerson,
        );
    }

    #[TestWith([2, true])]
    #[TestWith([1, false])]
    public function test_an_agent_waits_for_a_free_place_while_every_place_is_taken(int $taken, bool $waits): void
    {
        $this->dispatch(new UpdateSettingCommand(MachineShares::AGENTS_AT_ONCE, 2));

        $line = new CountedQueue();
        $line->reserved = $taken;

        $this->assertSame($waits, $this->hasWaitedForPlaceBeside($line));
        Queue::assertPushedTimes(ReplyToMessage::class, 1);
    }

    #[TestWith([0, true])]
    #[TestWith([2.8, false])]
    public function test_a_second_agent_on_a_full_server_waits_only_without_swap(float $freeSwap, bool $waits): void
    {
        $this->writeMachine(4, 0.125, freeSwap: $freeSwap);

        $line = new CountedQueue();
        $line->reserved = 1;

        $this->assertSame($waits, $this->hasWaitedForPlaceBeside($line));
    }

    public function test_an_agent_that_was_deleted_gets_no_turn(): void
    {
        $reply = new ReplyToMessage($this->agent->actorId(), $this->inboxId, 'a-message');

        $agent = Agent::query()->forActorId($this->agent->actorId())->sole();

        $this->dispatch(new DeleteAgentCommand($agent->id, DeleteAgentData::new()));
        $this->app->call([new DeliverMessage($reply), 'handle']);

        Queue::assertNotPushed(ReplyToMessage::class);
    }

    /**
     * Whether the agent waits for a free place once it gets a message while the line holds these turns.
     */
    private function hasWaitedForPlaceBeside(CountedQueue $line): bool
    {
        $queues = Mockery::mock(Factory::class);
        $queues->shouldReceive('connection')->with(TurnQueue::CONNECTION)->andReturn($line);

        $this->app->when(TurnQueue::class)->needs(Factory::class)->give(static fn (): Factory => $queues);

        $this->domain(InboxesApi::class)->send($this->inboxId, 'Paint the fence.');

        $filters = AgentStartFilters::forActors($this->agent->actorId());
        $starts = $this->domain(AgentsApi::class)->findAgentStarts($filters);

        return $starts->contains(static fn (AgentStartResource $start): bool => $start->waitsForPlace());
    }
}
