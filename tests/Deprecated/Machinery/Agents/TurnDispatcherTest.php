<?php

declare(strict_types=1);

namespace Tests\Deprecated\Machinery\Agents;

use App\Agents\TurnDispatchConfiguration;
use App\Agents\TurnDispatcher;
use App\Bus\Contracts\JournalCommandDispatcher;
use App\Resolvers\Agents\AgentResolver;
use App\Sessions\Data\TurnRequest;
use App\Sessions\Models\TurnDispatch;
use App\Support\WorkerHeartbeat;
use Closure;
use Illuminate\Process\Factory;
use Illuminate\Process\PendingProcess;
use Illuminate\Support\Facades\Process;
use Psr\Log\LoggerInterface;
use Tests\Deprecated\Support\Entries\Attributes\TestsMachinery;
use Tests\Deprecated\Support\FakeMonotonicClock;
use Tests\Deprecated\Support\RefreshHookDatabase;
use Tests\Deprecated\Support\StoppingSleeper;
use Tests\Deprecated\TestCase;

/**
 * The dispatcher starts each due turn in a child process of its own, and once stopped takes no more.
 */
#[TestsMachinery(TurnDispatcher::class)]
final class TurnDispatcherTest extends TestCase
{
    use RefreshHookDatabase;

    public function test_a_due_turn_starts_in_a_child_alone(): void
    {
        $request = $this->requested();
        Process::fake();
        $dispatcher = $this->dispatcher();

        $dispatcher->run();

        $dispatch = TurnDispatch::query()->findOrFail($request->id);
        Process::assertRan(fn (PendingProcess $child): bool => $this->startsChildFor($child, $request->id));
        $this->assertNotNull($dispatch->claim);
    }

    public function test_a_stopped_dispatcher_takes_no_more_turns(): void
    {
        $request = $this->requested();
        Process::fake();
        $dispatcher = $this->dispatcher();

        $dispatcher->stop();
        $dispatcher->run();

        Process::assertNothingRan();
        $this->assertNull(TurnDispatch::query()->findOrFail($request->id)->claim);
    }

    public function test_a_child_past_its_time_limit_is_killed_and_let_go(): void
    {
        $this->requested();
        Process::fake(fn () => Process::describe()->runsFor(iterations: 1_000_000));
        $clock = new FakeMonotonicClock();
        $dispatcher = $this->dispatcher($clock, fn () => $clock->advance(121_000_000_000));

        $dispatcher->run();

        Process::assertRanTimes(fn (PendingProcess $child): bool => true, 1);
    }

    private function requested(): TurnRequest
    {
        $agent = $this->journal->owner()->createAgent('Main');
        $session = AgentResolver::one($agent->id)->resolve()->liveSession ?? $this->fail('No session.');
        $request = TurnRequest::forSession($session, 'Go on.', []);
        TurnDispatch::create($request);

        return $request;
    }

    /**
     * A dispatcher that stops the first time it rests, after doing what the test asks at that moment.
     *
     * @param  (Closure(): void)|null  $atRest
     */
    private function dispatcher(FakeMonotonicClock $clock = new FakeMonotonicClock(), Closure|null $atRest = null): TurnDispatcher
    {
        $dispatcher = null;
        $sleeper = new StoppingSleeper(function () use (&$dispatcher, $atRest): void {
            if ($atRest !== null) {
                $atRest();
            }

            $dispatcher?->stop();
        });
        $commands = $this->app->make(JournalCommandDispatcher::class);
        $processes = $this->app->make(Factory::class);
        $log = $this->app->make(LoggerInterface::class);
        $settings = $this->app->make(TurnDispatchConfiguration::class);
        $heartbeat = $this->app->make(WorkerHeartbeat::class);
        $dispatcher = new TurnDispatcher($commands, $processes, $log, $sleeper, $clock, $settings, $heartbeat);

        return $dispatcher;
    }

    private function startsChildFor(PendingProcess $child, string $requestId): bool
    {
        return in_array('agents:dispatch-turn', (array) $child->command, true)
            && in_array($requestId, (array) $child->command, true);
    }
}
