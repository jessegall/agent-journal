<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Tests\States;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Drivers\Enums\HookDecision;
use App\Engine\Drivers\Enums\ToolType;
use App\Engine\Drivers\HookCall;
use App\Engine\Drivers\HookResponse;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Engine\Shell\Commands\RecordFailedStop\RecordFailedStopCommand;
use App\Engine\Shell\Commands\RequestProcessReview\RequestProcessReviewCommand;
use App\Engine\Shell\Commands\StopProcess\StopProcessCommand;
use App\Engine\Shell\Models\Process;
use App\Engine\States\Commands\ListenHook\ListenHookCommand;
use App\Engine\States\Models\ActorFrame;
use Domain\Core\Agents\AgentFilters;
use Domain\Core\Agents\AgentStatuses;
use Domain\Core\Agents\Commands\AwaitProcess\AwaitProcessCommand;
use Domain\Core\Agents\Commands\StopAgentProcesses\StopAgentProcessesCommand;
use Domain\Core\Agents\Contracts\AgentsApi;
use Domain\Core\Agents\Jobs\DeliverNotice;
use Domain\Core\Agents\States\WaitingState;
use Domain\Core\Agents\Tests\Support\SeedsAccounts;
use Domain\Core\Agents\Tests\Support\StartsBackgroundProcesses;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Queue;
use Override;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\Attributes\WritesRecords;
use Tests\Support\EngineTestCase;

#[TestSubject(WaitingState::class)]
final class WaitingStateTest extends EngineTestCase
{
    use SeedsAccounts;
    use StartsBackgroundProcesses;

    private const string INBOX_ID = '01JBBBBBBBBBBBBBBBBBBBBBBB';

    /**
     * The name of the process the agent waits for.
     */
    private const string TITLE = 'the test suite';

    /**
     * Holds the turn a process notice would start, which these tests do not look at.
     */
    #[Override]
    protected function setUp(): void
    {
        parent::setUp();

        Queue::fake([DeliverNotice::class]);
    }

    public function test_a_waiting_agent_is_allowed_to_end_its_turn(): void
    {
        $agent = $this->agentActor();

        $this->waitFor($agent, $this->suiteOf($agent));

        $reply = $this->hookOf($agent, 'Stop');

        $this->assertSame(HookDecision::Allow, $reply->decision);
        $this->assertSame(self::TITLE, $this->waitOf($agent)->get());
    }

    public function test_the_wait_ends_when_the_process_ends(): void
    {
        $agent = $this->agentActor();
        $processId = $this->suiteOf($agent);

        $this->waitFor($agent, $processId);
        $this->finishProcess($processId, 3);
        $this->hookOf($agent, 'PostToolUse');

        $this->assertSame(0, $this->waitCountOf($agent));
        $this->assertTrue($this->waitOf($agent)->isEmpty());
    }

    public function test_the_wait_ends_when_the_process_could_not_be_stopped(): void
    {
        $agent = $this->agentActor();
        $processId = $this->suiteOf($agent);

        $this->waitFor($agent, $processId);
        $this->dispatch(new RecordFailedStopCommand($processId));
        $this->hookOf($agent, 'PostToolUse');

        $this->assertSame(0, $this->waitCountOf($agent));

        $this->waitFor($agent, $processId);
        $this->hookOf($agent, 'PostToolUse');

        $this->assertSame(0, $this->waitCountOf($agent));
    }

    public function test_a_stop_by_the_agent_itself_ends_the_wait_without_a_notice(): void
    {
        $agent = $this->agentActor();
        $processId = $this->suiteOf($agent);
        $buildId = $this->backgroundProcessOf($agent, self::INBOX_ID, 'the build', 'npm run build');

        $this->waitFor($agent, $processId);
        $this->asActor($agent, fn () => $this->dispatch(new StopProcessCommand($buildId)));

        Queue::assertNotPushed(DeliverNotice::class);

        $this->asActor($agent, fn () => $this->dispatch(new StopProcessCommand($processId)));
        $this->hookOf($agent, 'PostToolUse');

        Queue::assertNotPushed(DeliverNotice::class);
        $this->assertSame(0, $this->waitCountOf($agent));
    }

    public function test_the_wait_ends_when_all_processes_of_the_agent_are_stopped(): void
    {
        $agent = $this->agentActor();

        $this->waitFor($agent, $this->suiteOf($agent));
        $this->asActor($agent, fn (): array => $this->dispatch(new StopAgentProcessesCommand($agent->id)));
        $this->hookOf($agent, 'PostToolUse');

        $this->assertSame(0, $this->waitCountOf($agent));
        Queue::assertNotPushed(DeliverNotice::class);
    }

    #[WritesRecords('an end nobody was told of, as when a worker was lost')]
    public function test_the_wait_ends_when_the_news_of_the_end_never_came(): void
    {
        $agent = $this->agentActor();
        $processId = $this->suiteOf($agent);

        $this->waitFor($agent, $processId);

        // Written past the model, so no event reaches the state.
        DB::table('processes')->where('id', $processId)->update(['stop_failed_at' => now()]);

        $this->hookOf($agent, 'PostToolUse');

        $this->assertSame(0, $this->waitCountOf($agent));
    }

    public function test_the_wait_lasts_after_the_end_of_the_process_until_the_agent_is_told(): void
    {
        $agent = $this->agentActor();
        $processId = $this->suiteOf($agent);

        $this->waitFor($agent, $processId);
        $this->hookOf($agent, 'Stop');
        $this->finishProcess($processId, 0);

        $this->assertSame(1, $this->waitCountOf($agent));
        $this->assertSame(HookDecision::Allow, $this->hookOf($agent, 'Stop')->decision);

        $this->hookOf($agent, 'UserPromptSubmit');

        $this->assertSame(0, $this->waitCountOf($agent));
    }

    public function test_the_wait_lasts_when_the_process_ends_while_the_agent_asks_to_wait(): void
    {
        $agent = $this->agentActor();
        $processId = $this->suiteOf($agent);

        $this->waitFor($agent, $processId);
        $this->finishProcess($processId, 0);

        $asked = new HookCall(
            'PostToolUse',
            [],
            ToolType::Other,
            shellCall: None::create(),
            toolName: new Some('mcp__journal__processes_await'),
        );

        $this->dispatch(new ListenHookCommand($agent->actorId(), $asked));

        $this->assertSame(1, $this->waitCountOf($agent));
        $this->assertSame(HookDecision::Allow, $this->hookOf($agent, 'Stop')->decision);

        $this->hookOf($agent, 'UserPromptSubmit');

        $this->assertSame(0, $this->waitCountOf($agent));
    }

    public function test_a_new_turn_leaves_the_wait_while_the_process_runs(): void
    {
        $agent = $this->agentActor();

        $this->waitFor($agent, $this->suiteOf($agent));

        $this->hookOf($agent, 'SessionStart');

        $this->assertSame(self::TITLE, $this->waitOf($agent)->get());
    }

    public function test_two_waits_for_one_process_share_one_wait_and_one_end(): void
    {
        $agent = $this->agentActor();
        $processId = $this->suiteOf($agent);

        $this->waitFor($agent, $processId);
        $this->waitFor($agent, $processId);

        $this->assertSame(1, $this->waitCountOf($agent));

        $this->finishProcess($processId, 0);
        $this->hookOf($agent, 'PostToolUse');

        $this->assertSame(0, $this->waitCountOf($agent));
    }

    public function test_a_waiting_agent_is_started_for_the_question_about_its_process_and_goes_on_waiting(): void
    {
        $agent = $this->agentActor();
        $processId = $this->suiteOf($agent);

        $this->waitFor($agent, $processId);
        $this->hookOf($agent, 'Stop');
        $this->dispatch(new RequestProcessReviewCommand($processId));

        $number = Process::query()->findOrFail($processId)->number->get();

        Queue::assertPushed(
            DeliverNotice::class,
            static fn (DeliverNotice $job): bool => $job->actorId === $agent->actorId()
                && str_contains($job->notice, "process {$number}")
                && str_contains($job->notice, 'processes_update'),
        );
        $this->assertSame(1, $this->waitCountOf($agent));

        $this->waitFor($agent, $processId);
        $this->assertSame(1, $this->waitCountOf($agent));
        $this->assertSame(HookDecision::Allow, $this->hookOf($agent, 'Stop')->decision);
    }

    public function test_an_older_wait_that_ends_leaves_the_newer_one_waiting(): void
    {
        $agent = $this->agentActor();
        $tests = $this->suiteOf($agent);
        $build = $this->backgroundProcessOf($agent, self::INBOX_ID, 'the build', 'npm run build');

        $this->waitFor($agent, $tests);
        $this->waitFor($agent, $build);

        $this->assertSame(2, $this->waitCountOf($agent));

        $this->finishProcess($tests, 0);
        $this->hookOf($agent, 'PostToolUse');

        $this->assertSame(1, $this->waitCountOf($agent));
        $this->assertSame('the build', $this->waitOf($agent)->get());
    }

    /**
     * The test suite the agent started as a background process while it worked in the inbox.
     */
    private function suiteOf(Actor $agent): string
    {
        $this->actor();

        return $this->backgroundProcessOf($agent, self::INBOX_ID, self::TITLE, 'npm test');
    }

    /**
     * What the agent waits for now.
     *
     * @param  Actor  $agent
     * @return Option<string>
     */
    private function waitOf(Actor $agent): Option
    {
        $statuses = $this->app->make(AgentStatuses::class)->inInbox('inbox');
        $filters = AgentFilters::forActors($agent->actorId());

        return $this->domain(AgentsApi::class)->findMany($filters, $statuses)->sole()->awaited;
    }

    /**
     * The agent says it waits for the process, while it works in the inbox.
     */
    private function waitFor(Actor $agent, string $processId): void
    {
        $this->asActor(
            $agent,
            fn () => $this->dispatch(new AwaitProcessCommand($processId, Some::create(self::INBOX_ID))),
        );
    }

    /**
     * How many waits the agent's stack holds.
     */
    private function waitCountOf(Actor $agent): int
    {
        return ActorFrame::query()->forActor($agent->actorId())->forTypes(['agents.waiting'])->count();
    }

    /**
     * The answer to a hook moment of the agent's driver that names no tool.
     */
    private function hookOf(Actor $agent, string $event): HookResponse
    {
        $call = new HookCall($event, [], ToolType::Other, shellCall: None::create(), toolSummary: None::create());

        return $this->dispatch(new ListenHookCommand($agent->actorId(), $call));
    }
}
