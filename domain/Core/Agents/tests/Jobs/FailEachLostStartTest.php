<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Tests\Jobs;

use App\Drivers\Claude\StreamJsonDriver;
use App\Engine\Actors\Contracts\Actor;
use App\Engine\Drivers\Enums\StartStep;
use App\Engine\Sessions\TurnLock;
use Domain\Core\Agents\Commands\CreateAgent\CreateAgentCommand;
use Domain\Core\Agents\Commands\StartWithNotice\StartWithNoticeCommand;
use Domain\Core\Agents\Data\CreateAgentData;
use Domain\Core\Agents\Data\HoldAgentNoticeData;
use Domain\Core\Agents\Dto\StartObservation;
use Domain\Core\Agents\Enums\AgentStartStatus;
use Domain\Core\Agents\Enums\StartStepStatus;
use Domain\Core\Agents\Jobs\FailEachLostStart;
use Domain\Core\Agents\Models\AgentStart;
use Domain\Core\Agents\Models\TurnDelivery;
use Domain\Core\Agents\Tests\Support\SeedsStarts;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Illuminate\Contracts\Queue\Factory;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Queue;
use Override;
use Tests\Engine\CountedQueue;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\CountsDatabaseQueries;
use Tests\Support\EngineTestCase;

#[TestSubject(FailEachLostStart::class)]
final class FailEachLostStartTest extends EngineTestCase
{
    use CountsDatabaseQueries;
    use SeedsStarts;

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function setUp(): void
    {
        parent::setUp();

        Queue::fake();
    }

    public function test_a_start_no_worker_takes_fails_after_two_minutes_with_its_message_kept(): void
    {
        $agent = $this->agentStartingAt(StartStep::MakeContainer, $this->actor());
        $message = $this->domain(InboxesApi::class)->send($this->startOf($agent)->inbox_id, 'Run the tests');

        $this->travel(110)->seconds();

        $this->failLostStarts();

        $this->assertSame(AgentStartStatus::Running, $this->startOf($agent)->status);

        $this->travel(10)->seconds();

        $this->failLostStarts();

        $this->assertSame(
            __('agents.starts.failure.not_taken'),
            $this->startOf($agent)->failure->get()->reason,
        );
        $this->assertSame([$message->id], TurnDelivery::query()->waiting()->sole()->message_ids);
    }

    public function test_a_worker_that_comes_after_all_goes_on_with_the_failed_start(): void
    {
        $agent = $this->agentStartingAt(StartStep::MakeContainer, $this->actor());
        $inboxId = $this->startOf($agent)->inbox_id;

        $this->domain(InboxesApi::class)->send($inboxId, 'Run the tests');

        $this->travel(2)->minutes();

        $this->failLostStarts();

        $this->startFor($agent, $inboxId, StartObservation::running([StartStep::MakeContainer]));

        $this->assertSame(AgentStartStatus::Running, $this->startOf($agent)->status);
        $this->assertTrue($this->startOf($agent)->failure->isEmpty());
    }

    public function test_a_start_a_worker_holds_and_one_that_waits_for_its_image_go_on(): void
    {
        $held = $this->agentStartingAt(StartStep::StartDriver, $this->actor());
        $building = $this->agentStartingAt(StartStep::BuildImage, $this->actor());
        $worker = new TurnLock(DB::connectUsing('worker', config()->array('database.connections.pgsql')));

        foreach ([$held, $building] as $agent) {
            $this->domain(InboxesApi::class)->send($this->startOf($agent)->inbox_id, 'Run the tests');
        }

        $this->assertTrue($worker->hasTaken($held->actorId()));

        $this->travel(5)->minutes();

        $this->failLostStarts();

        $worker->release($held->actorId());

        $this->assertSame(
            [AgentStartStatus::Running, AgentStartStatus::Running],
            array_map(fn (Actor $agent): AgentStartStatus => $this->startOf($agent)->status, [$held, $building]),
        );
    }

    public function test_a_start_whose_turn_stands_in_line_waits_for_a_place_until_the_line_is_empty(): void
    {
        $user = $this->actor();
        $data = CreateAgentData::new(driver: StreamJsonDriver::class, model: 'haiku', effort: 'low', name: 'Ada');
        $agent = $this->dispatch(new CreateAgentCommand($this->accountId(), $data));
        $inboxId = $this->openInbox('Talk', [$user, $agent])->id;
        $line = new CountedQueue();
        $queues = $this->createStub(Factory::class);

        $line->pending = 1;
        $queues->method('connection')->willReturn($line);
        $this->app->instance(Factory::class, $queues);

        $this->startFor($agent, $inboxId, StartObservation::expected());

        foreach (range(1, 2) as $ignored) {
            $this->travel(5)->minutes();
            $this->failLostStarts();

            $this->assertSame([StartStep::WaitForPlace], $this->startOf($agent)->stepsThatAre(StartStepStatus::Running));
            $this->assertSame(0, TurnDelivery::query()->waiting()->count());
        }

        $line->pending = 0;

        $this->domain(InboxesApi::class)->send($inboxId, 'Run the tests');
        $this->travel(5)->minutes();
        $this->failLostStarts();

        $this->assertSame(AgentStartStatus::Failed, $this->startOf($agent)->status);
    }

    public function test_the_start_of_news_waits_for_a_place_while_its_job_stands_in_line(): void
    {
        $user = $this->actor();
        $data = CreateAgentData::new(driver: StreamJsonDriver::class, model: 'haiku', effort: 'low', name: 'Ada');
        $agent = $this->dispatch(new CreateAgentCommand($this->accountId(), $data));
        $inboxId = $this->openInbox('Talk', [$user, $agent])->id;
        $line = new CountedQueue();
        $queues = $this->createStub(Factory::class);

        $line->pending = 1;
        $queues->method('connection')->willReturn($line);
        $this->app->instance(Factory::class, $queues);

        $this->dispatch(new StartWithNoticeCommand($agent->actorId(), HoldAgentNoticeData::new('plan:1', 'Go.')));
        $this->travel(5)->minutes();
        $this->failLostStarts();

        $start = AgentStart::query()->forActor($agent)->inInbox($inboxId)->sole();

        $this->assertSame(AgentStartStatus::Running, $start->status);
        $this->assertSame([StartStep::WaitForPlace], $start->stepsThatAre(StartStepStatus::Running));
    }

    public function test_a_start_whose_message_is_gone_ends(): void
    {
        $agent = $this->agentStartingAt(StartStep::MakeContainer, $this->actor());
        $start = $this->startOf($agent);
        $this->seedFinishedStarts($start->inbox_id);

        $this->travel(2)->minutes();

        $read = $this->recordsReadFrom('agent_starts', $this->failLostStarts(...));

        $this->assertLessThanOrEqual(10, $read);
        $this->assertSame(AgentStartStatus::Finished, $this->startOf($agent)->status);
    }

    public function test_a_lost_start_in_a_chat_between_agents_ends_without_its_owner(): void
    {
        $owner = $this->actor();
        $agent = $this->agentStartingAt(StartStep::MakeContainer, $owner);
        $otherData = CreateAgentData::new(driver: StreamJsonDriver::class, model: 'haiku', effort: 'low', name: 'Grace');
        $other = $this->dispatch(new CreateAgentCommand($this->accountId(), $otherData));
        $inbox = $this->openInbox('Talk', [$agent, $other]);

        $this->startFor($agent, $inbox->id, StartObservation::running([StartStep::MakeContainer]));
        $this->asActor($other, fn () => $this->domain(InboxesApi::class)->send($inbox->id, 'Run the tests'));

        $this->travel(2)->minutes();

        $this->failLostStarts();

        $statuses = AgentStart::query()->forActor($agent)->pluck('status')->unique()->all();

        $this->assertSame([AgentStartStatus::Finished], $statuses);
    }

    public function test_fresh_starts_are_not_read_and_the_runners_are_asked_once_for_all_that_stand_still(): void
    {
        $user = $this->actor();

        $this->claimedAgentsStartingAt(StartStep::MakeContainer, $user, 1);
        $this->travel(2)->minutes();

        $one = count($this->questionsOf($this->failLostStarts(...)));

        $this->claimedAgentsStartingAt(StartStep::MakeContainer, $user, 9);
        $this->travel(2)->minutes();
        $this->claimedAgentsStartingAt(StartStep::MakeContainer, $user, 5);

        $read = $this->recordsReadFrom('agent_starts', function () use (&$ten): void {
            $ten = count($this->questionsOf($this->failLostStarts(...)));
        });

        $this->assertSame($one, $ten);
        $this->assertLessThanOrEqual(10, $read);
    }

    /**
     * Looks for lost starts, as the schedule does each minute.
     */
    private function failLostStarts(): void
    {
        $this->app->call([new FailEachLostStart(), 'handle']);
    }
}
