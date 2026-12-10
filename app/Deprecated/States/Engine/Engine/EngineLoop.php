<?php

declare(strict_types=1);

namespace App\Deprecated\States\Engine\Engine;

use App\Deprecated\Processes\Contracts\LoopTimeout;
use App\Deprecated\States\Engine\TickDelivery;
use App\Deprecated\States\Engine\Ticks\ElapsedTime;
use App\Deprecated\States\Events\EngineTicked;
use App\Deprecated\Support\Time\Contracts\MonotonicClock;
use App\Deprecated\Support\Time\Contracts\Sleeper;
use App\Deprecated\Support\WorkerHeartbeat;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\Container\Container;
use Illuminate\Contracts\Events\Dispatcher;
use Illuminate\Database\DatabaseManager;
use Psr\Log\LoggerInterface;
use Throwable;
use App\Deprecated\States\Engine\Engine\AdvisoryEngineLock;
use App\Deprecated\States\Engine\Engine\EnginePass;
use App\Deprecated\States\Engine\Engine\EngineConfiguration;

/**
 * The engine's life: it takes the lock, then runs one pass on each one-second boundary of the monotonic clock, never
 * overlapping or catching up; a late pass logs the boundaries it missed. Each pass delivers EngineTicked, then ticks
 * the selected frames; a stop ends the loop after the current pass.
 *
 * @deprecated
 */
final class EngineLoop
{
    private const int NANOSECONDS_PER_SECOND = 1_000_000_000;

    private const int NANOSECONDS_PER_MILLISECOND = 1_000_000;

    public const int LOCK_LOST = 1;

    public const int STOPPED = 0;

    private bool $isStopping = false;

    public function __construct(
        private readonly AdvisoryEngineLock $lock,
        private readonly MonotonicClock $clock,
        private readonly Sleeper $sleeper,
        private readonly LoopTimeout $loopTimeout,
        private readonly EnginePass $pass,
        private readonly EngineConfiguration $settings,
        private readonly Container $container,
        private readonly DatabaseManager $databases,
        private readonly LoggerInterface $log,
        private readonly Dispatcher $events,
        private readonly WorkerHeartbeat $heartbeat,
    ) {}

    /**
     * Ends the loop once the pass running now is done.
     */
    public function stop(): void
    {
        $this->isStopping = true;
    }

    /**
     * Runs passes until stopped or until the lock is lost, and answers the process exit code.
     */
    public function run(): int
    {
        try {
            return $this->lock->hold($this->runPasses(...));
        } finally {
            $this->databases->disconnect($this->settings->connection);
        }
    }

    /**
     * Sleeps to the next boundary and answers the boundary the pass is for: the latest one reached, after logging the
     * ones skipped on the way.
     */
    private function waitForBoundaryAfter(int $boundary): int
    {
        $next = $boundary + self::NANOSECONDS_PER_SECOND;
        $wait = $next - $this->clock->nanoseconds();

        if ($this->needsWait($wait)) {
            $this->sleeper->sleep($wait);
        }

        $missed = intdiv($this->clock->nanoseconds() - $next, self::NANOSECONDS_PER_SECOND);

        if ($this->hasMissedTicks($missed)) {
            $this->log->warning('Engine missed intervals', ['missed_intervals' => $missed]);
        }

        return $next + $missed * self::NANOSECONDS_PER_SECOND;
    }

    /**
     * Runs one pass under the loop timeout and answers when it started.
     */
    private function runPass(int $boundary, int $previousPassStart): int
    {
        $start = $this->clock->nanoseconds();
        $event = new EngineTicked(CarbonImmutable::now(), ElapsedTime::between($previousPassStart, $start));

        try {
            $this->loopTimeout->within($this->settings->loopTimeoutSeconds, fn () => $this->runTick($event, $start));
        } catch (Throwable $failure) {
            $this->log->error('Engine pass failed', ['exception' => $failure]);
        }

        $this->log->debug('Engine pass', [
            'pass_lateness_ms' => intdiv($start - $boundary, self::NANOSECONDS_PER_MILLISECOND),
            'pass_duration_ms' => intdiv($this->clock->nanoseconds() - $start, self::NANOSECONDS_PER_MILLISECOND),
        ]);

        return $start;
    }

    /**
     * One pass of the engine: the tick reaches the listening states, then their answers are delivered.
     */
    private function runTick(EngineTicked $event, int $start): void
    {
        $this->pass->run(fn () => $this->deliverTick($event, $start));
    }

    private function deliverTick(EngineTicked $event, int $start): void
    {
        $this->events->dispatch($event);
        $this->container->make(TickDelivery::class)->deliver($start);
    }

    private function runPasses(): int
    {
        $previousPassStart = $this->clock->nanoseconds();
        $boundary = $previousPassStart;

        while (true) {
            $boundary = $this->waitForBoundaryAfter($boundary);

            if ($this->isStopping()) {
                return self::STOPPED;
            }

            if (! $this->lock->isHeld()) {
                $this->log->error('Engine lost its lock and stops');

                return self::LOCK_LOST;
            }

            $previousPassStart = $this->runPass($boundary, $previousPassStart);
            $this->heartbeat->record();
        }
    }

    private function needsWait(int $wait): bool
    {
        return $wait > 0;
    }

    private function hasMissedTicks(int $missed): bool
    {
        return $missed > 0;
    }

    private function isStopping(): bool
    {
        return (bool) ($this->isStopping);
    }
}
