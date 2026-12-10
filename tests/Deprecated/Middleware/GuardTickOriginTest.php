<?php

declare(strict_types=1);

namespace Tests\Deprecated\Middleware;

use App\Agents\Commands\SaveFrameTimes\SaveFrameTimesCommand;
use App\Agents\Dtos\FrameSettlement;
use App\Agents\Events\StateTypesRequested;
use App\Agents\Models\Agent;
use App\Agents\Models\AgentStackRecord;
use App\Deprecated\Bus\Middleware\GuardTickOrigin;
use App\Deprecated\Projects\Contracts\CurrentProject;
use App\Deprecated\Projects\Dtos\ProjectSelection;
use App\Deprecated\Sessions\Commands\CertifyPassedStops\CertifyPassedStopsCommand;
use App\Deprecated\States\Data\StackTarget;
use App\Deprecated\States\Engine\Engine\EnginePass;
use App\Deprecated\States\Engine\FrameBaselineClock;
use App\Deprecated\States\Engine\Support\Ticks\TickCommandList;
use App\Deprecated\States\Engine\TickDelivery;
use App\Deprecated\States\Engine\Ticks\TickContext;
use App\Deprecated\States\StateLoading\RegisteredStateType;
use App\Deprecated\Support\Time\Contracts\MonotonicClock;
use App\Deprecated\Support\Time\Contracts\ServerClock;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Event;
use Tests\Fixtures\Hooks\Ticks\ScriptedOccurrenceGuard;
use Tests\Fixtures\Hooks\Ticks\ScriptedTickState;
use Tests\Fixtures\Hooks\Ticks\TickScript;
use Tests\Fixtures\Hooks\Ticks\UnreadState;
use Tests\Deprecated\Support\BuildsTickingStacks;
use Tests\Deprecated\Support\CommitsHookRecords;
use Tests\Deprecated\Support\Entries\Attributes\TestsMiddleware;
use Tests\Deprecated\Support\FakeMonotonicClock;
use Tests\Deprecated\Support\FakeServerClock;
use Tests\Deprecated\TestCase;

/**
 * A tick's commands run one by one inside the locks of the work the tick came from: work still live lets them
 * through and a failing one stops the rest with the baseline unmoved, while work that ended meanwhile is checked,
 * refused and commits none of them, its frame settling as it is.
 */
#[TestsMiddleware(GuardTickOrigin::class)]
final class GuardTickOriginTest extends TestCase
{
    use BuildsTickingStacks;
    use CommitsHookRecords;

    private const array TABLES = ['agents', 'agent_sessions', 'agent_stacks', 'engine_diagnostics', 'engine_frame_times'];

    private const int SECOND = 1_000_000_000;

    private TickScript $script;

    private ScriptedOccurrenceGuard $guard;

    private FakeMonotonicClock $clock;

    private FakeServerClock $serverClock;

    private CarbonImmutable $entry;

    protected function setUp(): void
    {
        parent::setUp();

        $this->script = new TickScript();
        $this->guard = new ScriptedOccurrenceGuard();
        $this->app->instance(TickScript::class, $this->script);
        $this->app->instance(ScriptedOccurrenceGuard::class, $this->guard);
        Event::listen(StateTypesRequested::class, function (StateTypesRequested $event): void {
            $event->registry->register(RegisteredStateType::named('test.ticking', ScriptedTickState::class));
            $event->registry->register(RegisteredStateType::named('test.plain', UnreadState::class));
        });
        $this->entry = CarbonImmutable::parse('2026-11-18 12:00:10');
        $this->clock = new FakeMonotonicClock(10 * self::SECOND);
        $this->serverClock = new FakeServerClock($this->entry);
        $this->app->instance(MonotonicClock::class, $this->clock);
        $this->app->instance(ServerClock::class, $this->serverClock);
    }

    public function test_a_failing_second_command_keeps_the_first_committed_and_the_baseline_unmoved(): void
    {
        $stack = $this->tickingStack('test.ticking', ['a'], $this->entry);
        $target = new StackTarget($stack->agent_id, $stack->session_id);
        $this->script->scripts['a'] = fn (TickContext $tick) => TickCommandList::of(
            new SaveFrameTimesCommand([FrameSettlement::at($target, $stack->id, 'effect-of-a', $tick->now)]),
            new CertifyPassedStopsCommand(),
        );

        $this->passAt(0.0);

        $this->assertArrayHasKey('effect-of-a', $this->settledAt($stack, ['effect-of-a']));
        $this->assertSame([], $this->settledAt($stack, ['a']));
        $this->assertFalse($this->app->make(FrameBaselineClock::class)->has('a'));
    }

    public function test_a_tick_of_finished_work_commits_none_of_its_commands_and_settles(): void
    {
        $stack = $this->tickingStack('test.ticking', ['a'], $this->entry);
        $target = new StackTarget($stack->agent_id, $stack->session_id);
        $this->script->scripts['a'] = fn (TickContext $tick) => TickCommandList::of(
            new SaveFrameTimesCommand([FrameSettlement::at($target, $stack->id, 'effect-of-a', $tick->now)]),
        );
        $this->guard->finishedSubjects = ['a'];

        $this->passAt(0.0);

        $this->assertSame([], $this->settledAt($stack, ['effect-of-a']));
        $this->assertSame(['a'], array_map(fn ($subject) => $subject->subjectId(), $this->guard->checked));
        $this->assertTrue($this->app->make(FrameBaselineClock::class)->has('a'));
    }

    public function test_a_ticks_commands_are_judged_under_its_target_agents_project(): void
    {
        $stack = $this->tickingStack('test.ticking', ['a'], $this->entry);
        $seen = [];
        $this->script->scripts['a'] = function () use (&$seen): TickCommandList {
            $seen[] = $this->app->make(CurrentProject::class)->selection();

            return TickCommandList::of(new CertifyPassedStopsCommand());
        };

        $this->passAt(0.0);

        $project = Agent::query()->findOrFail($stack->agent_id)->project_id;
        $this->assertEquals([ProjectSelection::of($project)], $seen);
    }

    /**
     * Runs one pass with both clocks set to the given number of seconds after the frames entered.
     */
    private function passAt(float $secondsAfterEntry): void
    {
        $this->clock->set(10 * self::SECOND + (int) round($secondsAfterEntry * self::SECOND));
        $this->serverClock->set($this->entry->addMicroseconds((int) round($secondsAfterEntry * 1_000_000)));
        $start = $this->clock->nanoseconds();

        $this->app->make(EnginePass::class)->run(fn () => $this->app->make(TickDelivery::class)->deliver($start));
    }

    /**
     * When each of these frames settled, by frame id.
     *
     * @param  list<string>  $frameIds
     * @return array<string, mixed>
     */
    private function settledAt(AgentStackRecord $stack, array $frameIds): array
    {
        return $stack->engineFrameTimes()->whereIn('frame_id', $frameIds)->pluck('settled_at', 'frame_id')->all();
    }
}
