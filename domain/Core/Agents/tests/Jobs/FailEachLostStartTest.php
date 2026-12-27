<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Tests\Jobs;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Drivers\Enums\StartStep;
use App\Engine\Sessions\TurnLock;
use Domain\Core\Agents\Dto\StartObservation;
use Domain\Core\Agents\Enums\AgentStartStatus;
use Domain\Core\Agents\Jobs\FailEachLostStart;
use Domain\Core\Agents\Models\TurnDelivery;
use Domain\Core\Agents\Tests\Support\SeedsStarts;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Queue;
use Override;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(FailEachLostStart::class)]
final class FailEachLostStartTest extends EngineTestCase
{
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

    public function test_a_start_whose_message_is_gone_ends(): void
    {
        $agent = $this->agentStartingAt(StartStep::MakeContainer, $this->actor());

        $this->travel(2)->minutes();

        $this->failLostStarts();

        $this->assertSame(AgentStartStatus::Finished, $this->startOf($agent)->status);
    }

    /**
     * Looks for lost starts, as the schedule does each minute.
     */
    private function failLostStarts(): void
    {
        $this->app->call([new FailEachLostStart(), 'handle']);
    }
}
