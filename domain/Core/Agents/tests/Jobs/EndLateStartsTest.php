<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Tests\Jobs;

use App\Drivers\Claude\StreamJsonDriver;
use App\Engine\Drivers\Contracts\DriverLauncher;
use App\Engine\Drivers\Enums\StartStep;
use App\Engine\Sessions\Commands\CreateDriverRun\CreateDriverRunCommand;
use App\Engine\Sessions\Models\DriverRun;
use Domain\Core\Agents\Commands\CreateAgent\CreateAgentCommand;
use Domain\Core\Agents\Data\CreateAgentData;
use Domain\Core\Agents\Dto\StartObservation;
use Domain\Core\Agents\Enums\AgentStartStatus;
use Domain\Core\Agents\InboxSubject;
use Domain\Core\Agents\Jobs\EndLateStarts;
use Domain\Core\Agents\Models\AgentStart;
use Domain\Core\Agents\Models\TurnDelivery;
use Domain\Core\Agents\Resources\AgentResource;
use Domain\Core\Agents\Tests\Support\SeedsStarts;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Domain\Core\Inboxes\MessageFilters;
use Illuminate\Support\Facades\Queue;
use Override;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\CountsDatabaseQueries;
use Tests\Support\EngineTestCase;
use Tests\Support\RecordedDriver;

#[TestSubject(EndLateStarts::class)]
final class EndLateStartsTest extends EngineTestCase
{
    use CountsDatabaseQueries;
    use SeedsStarts;

    private AgentResource $above;

    private RecordedDriver $launcher;

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function setUp(): void
    {
        parent::setUp();

        Queue::fake();

        $this->launcher = new RecordedDriver([]);

        $this->app->instance(DriverLauncher::class, $this->launcher);
    }

    public function test_a_start_that_does_not_begin_in_time_fails_and_keeps_its_message(): void
    {
        $agent = $this->agentStartingAt(StartStep::MakeContainer, $this->actor());
        $message = $this->domain(InboxesApi::class)->send($this->startOf($agent)->inbox_id, 'Run the tests');

        $this->travel(5)->minutes();
        $this->endDue();

        $this->assertSame(AgentStartStatus::Failed, $this->startOf($agent)->status);

        $this->assertSame(
            __('agents.starts.failure.too_slow', ['minutes' => 5]),
            $this->startOf($agent)->failure->get()->reason,
        );

        $this->assertSame([$message->id], TurnDelivery::query()->waiting()->sole()->message_ids);
    }

    public function test_the_container_of_a_late_start_is_stopped_once_and_none_of_one_that_came_through(): void
    {
        $late = $this->agentStartingAt(StartStep::MakeContainer, $this->actor());
        $through = $this->agentStartingAt(StartStep::MakeContainer, $this->actor());

        $this->goOn($through, StartStep::ReadPrompt, $this->startOf($through)->inbox_id);
        $this->travel(5)->minutes();

        $this->endDue();
        $this->endDue();

        $this->assertSame([$late->actorId()], $this->launcher->stoppedContainers);
    }

    public function test_the_container_stays_while_a_turn_for_another_chat_runs_in_it(): void
    {
        $agent = $this->agentStartingAt(StartStep::MakeContainer, $this->actor());
        $other = $this->openInbox('Other', [$agent, $this->actor()]);
        $recordId = InboxSubject::of($other->id);
        $tokenHash = DriverRun::hashOf('other-turn');
        $run = new CreateDriverRunCommand($agent->actorId(), $recordId, $tokenHash, StreamJsonDriver::class);

        $this->dispatch($run);
        $this->travel(5)->minutes();
        $this->endDue();

        $this->assertSame(AgentStartStatus::Failed, $this->startOf($agent)->status);

        $this->assertSame([], $this->launcher->stoppedContainers);
    }

    public function test_a_start_that_came_to_its_prompt_at_the_last_moment_goes_on(): void
    {
        $agent = $this->agentStartingAt(StartStep::MakeContainer, $this->actor());

        $this->goOn($agent, StartStep::ReadPrompt, $this->startOf($agent)->inbox_id);
        $this->travel(5)->minutes();
        $this->endDue();

        $this->assertSame(AgentStartStatus::Running, $this->startOf($agent)->status);
    }

    public function test_a_wait_is_no_start_and_the_time_begins_once_it_is_over(): void
    {
        $agent = $this->agentStartingAt(StartStep::BuildImage, $this->actor());

        $this->travel(30)->minutes();
        $this->endDue();
        $this->goOn($agent, StartStep::MakeContainer, $this->startOf($agent)->inbox_id);
        $this->travel(4)->minutes();
        $this->goOn($agent, StartStep::StartDriver, $this->startOf($agent)->inbox_id);
        $this->endDue();

        $this->assertSame(AgentStartStatus::Running, $this->startOf($agent)->status);

        $this->travel(1)->minutes();
        $this->endDue();

        $this->assertSame(AgentStartStatus::Failed, $this->startOf($agent)->status);
    }

    public function test_ending_a_start_reads_only_that_start(): void
    {
        $agent = $this->agentStartingAt(StartStep::MakeContainer, $this->actor());

        $this->seedFinishedStarts($this->startOf($agent)->inbox_id);

        $this->travel(5)->minutes();

        $read = $this->recordsReadFrom('agent_starts', $this->endDue(...));

        $this->assertLessThanOrEqual(10, $read);
    }

    public function test_the_one_above_hears_once_and_a_later_message_shows_as_failed(): void
    {
        [$agent, $inboxId] = $this->agentStartingForAnother();

        $this->travel(5)->minutes();

        $this->endDue();
        $this->endDue();

        $this->assertSame(1, $this->wordsOf($agent, $inboxId));

        $this->sendTo($inboxId, 'Are you there?');
        $this->goOn($agent, StartStep::MakeContainer, $inboxId);
        $this->travel(5)->minutes();
        $this->endDue();

        $this->assertSame(1, $this->wordsOf($agent, $inboxId));
        $this->assertSame(AgentStartStatus::Failed, AgentStart::query()->forActor($agent)->sole()->status);
    }

    public function test_the_runners_waits_and_runs_of_many_due_starts_are_looked_up_as_often_as_those_of_one(): void
    {
        $user = $this->actor();

        $this->claimedAgentsStartingAt(StartStep::MakeContainer, $user, 1);
        $this->travel(5)->minutes();

        $one = $this->lookupsToEndDue();

        $this->claimedAgentsStartingAt(StartStep::MakeContainer, $user, 10);
        $this->travel(5)->minutes();

        $this->assertSame($one, $this->lookupsToEndDue());
        $this->assertSame(11, AgentStart::query()->withStatus(AgentStartStatus::Failed)->count());
    }

    public function test_the_runs_of_many_due_starts_are_read_once_before_each_container_is_checked(): void
    {
        $user = $this->actor();

        $this->agentStartingAt(StartStep::MakeContainer, $user);
        $this->travel(5)->minutes();

        $one = count($this->queriesOn('driver_runs', $this->endDue(...)));

        foreach (range(1, 3) as $ignored) {
            $this->agentStartingAt(StartStep::MakeContainer, $user);
        }

        $this->travel(5)->minutes();

        $three = count($this->queriesOn('driver_runs', $this->endDue(...)));

        // Each start beside the first adds only the last look before its container stops, and what failing it reads.
        $this->assertSame(1, $one - ($three - $one) / 2);
        $this->assertCount(4, $this->launcher->stoppedContainers);
    }

    /**
     * How often ending the due starts asks for agents, deliveries and runs.
     *
     * @return array<string, int>
     */
    private function lookupsToEndDue(): array
    {
        $queries = $this->questionsOf($this->endDue(...));
        $tables = ['agents', 'turn_deliveries', 'driver_runs'];

        return array_combine($tables, array_map(
            static fn (string $table): int => count(array_filter(
                $queries,
                static fn (string $sql): bool => str_contains($sql, "from \"{$table}\""),
            )),
            $tables,
        ));
    }

    /**
     * Records that the agent's start went on to the step.
     */
    private function goOn(AgentResource $agent, StartStep $step, string $inboxId): void
    {
        $this->startFor($agent, $inboxId, StartObservation::running([$step]));
    }

    /**
     * An agent that makes its container for a message of another agent, and that inbox.
     *
     * @return array{AgentResource, string}
     */
    private function agentStartingForAnother(): array
    {
        $data = CreateAgentData::new(driver: StreamJsonDriver::class, model: 'haiku', effort: 'low', name: 'Grace');

        $this->above = $this->dispatch(new CreateAgentCommand($this->accountId(), $data));

        $agentData = CreateAgentData::new(driver: StreamJsonDriver::class, model: 'haiku', effort: 'low', name: 'Ada');
        $agent = $this->dispatch(new CreateAgentCommand($this->accountId(), $agentData));
        $inboxId = $this->openInbox('Work', [$agent, $this->above])->id;

        $this->sendTo($inboxId, 'Run the tests');

        $this->startFor($agent, $inboxId, StartObservation::running([StartStep::MakeContainer]));

        return [$agent, $inboxId];
    }

    /**
     * Has the agent above write in the inbox.
     */
    private function sendTo(string $inboxId, string $body): void
    {
        $this->asActor($this->above, fn () => $this->domain(InboxesApi::class)->send($inboxId, $body));
    }

    /**
     * How many messages the agent wrote in the inbox.
     */
    private function wordsOf(AgentResource $agent, string $inboxId): int
    {
        $filters = MessageFilters::inInbox($inboxId)->writtenBy($agent);

        return $this->domain(InboxesApi::class)->findMessages($filters)->count();
    }

    /**
     * Ends the starts that are due, as the schedule does each minute.
     */
    private function endDue(): void
    {
        $this->app->call([new EndLateStarts(), 'handle']);
    }
}
