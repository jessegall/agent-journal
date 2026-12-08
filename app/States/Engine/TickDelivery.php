<?php

declare(strict_types=1);

namespace App\States\Engine;

use App\Access\Dtos\FrameGrant;
use App\Agents\Commands\SaveFrameTimes\SaveFrameTimesCommand;
use App\Agents\Dtos\FrameSettlement;
use App\Bus\CommandEntrance;
use App\Bus\Contracts\Command;
use App\Bus\Contracts\CommandBus;
use App\Bus\Enums\CommandEntry;
use App\Resolvers\Agents\AgentStackRecordResolver;
use App\States\Engine\Dtos\TickBatch;
use App\States\Engine\Dtos\TickCandidate;
use App\States\Engine\Dtos\WorkLockSet;
use App\States\Engine\Engine\EngineAccess;
use App\States\Engine\Engine\EngineConfiguration;
use App\States\Engine\References\Exceptions\WorkOccurrenceStale;
use App\States\Engine\Ticks\ElapsedTime;
use App\States\Engine\Ticks\TickContext;
use App\Support\Time\Contracts\MonotonicClock;
use App\Support\Time\Contracts\ServerClock;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use PhpOption\Option;
use PhpOption\Some;
use Psr\Log\LoggerInterface;
use Throwable;

/**
 * Ticks the selected frames of one pass while its budget lasts: each frame is told the time since its last settled tick
 * and runs its commands as top-level bus calls, stopping at the first failure. The settled frames' checkpoints commit
 * in one command, and a failed frame keeps its old baseline.
 */
final readonly class TickDelivery
{
    private const int NANOSECONDS_PER_MILLISECOND = 1_000_000;

    private const int MICROSECONDS_PER_SECOND = 1_000_000;

    private const int NANOSECONDS_PER_MICROSECOND = 1_000;

    public function __construct(
        private TickCandidateSelector $candidates,
        private FrameBaselineClock $baselines,
        private MonotonicClock $clock,
        private ServerClock $serverClock,
        private EngineAccess $access,
        private CommandBus $commands,
        private EngineConfiguration $settings,
        private TickOriginLock $origins,
        private CommandEntrance $entrance,
        private LoggerInterface $log,
    ) {}

    public function deliver(int $passStartNanoseconds): void
    {
        $batch = $this->candidates->next($this->settings->batchSize);

        if ($batch->isEmpty()) {
            return;
        }

        $settled = $this->tickCandidates($batch, $passStartNanoseconds);
        $this->settle($settled);
    }

    /**
     * Runs one frame's tick, which only returns commands, then each command under the frame's grant with the frame's
     * work as its origin; answers whether all of it succeeded. Once the origin's work is over the tick's remaining
     * commands are dropped and the tick counts as settled, since running it again cannot bring that work back.
     */
    private function tick(TickCandidate $candidate, CarbonImmutable $now, ElapsedTime $delta): bool
    {
        $context = new TickContext($now, $delta, $candidate->enteredAt, $candidate->target);

        return $this->access->withinFrameGrant(
            new FrameGrant($candidate->target, $candidate->frameId),
            fn () => $this->runTick($candidate, $context),
        );
    }

    private function runTick(TickCandidate $candidate, TickContext $context): bool
    {
        try {
            $commands = $candidate->state->onTick($context);

            foreach ($commands->all() as $command) {
                $locks = WorkLockSet::for($candidate->target, $candidate->occurrence, $command);
                $this->origins->runWith($locks, fn () => $this->runAsApplication($command));
            }

            return true;
        } catch (WorkOccurrenceStale $stale) {
            $this->log->info(
                'Engine tick of finished work dropped',
                ['frame' => $candidate->frameId, 'reason' => $stale->getMessage()],
            );

            return true;
        } catch (Throwable $failure) {
            $this->log->error(
                'Engine tick failed',
                ['frame' => $candidate->frameId, 'state' => $candidate->state::class, 'exception' => $failure],
            );

            return false;
        }
    }

    /**
     * The time since the frame's last settled tick: exact from this process's own baseline, otherwise recovered from
     * the database checkpoint or the entry time and marked approximate, and never negative.
     *
     * @param  array<string, CarbonImmutable>  $checkpoints
     */
    private function deltaFor(
        TickCandidate $candidate,
        int $start,
        CarbonImmutable $now,
        array $checkpoints,
    ): ElapsedTime {
        $elapsedSinceBaseline = $this->baselines->elapsedUntil($candidate->frameId, $start);

        if ($elapsedSinceBaseline->isDefined()) {
            return $elapsedSinceBaseline->get();
        }

        $since = $checkpoints[$candidate->frameId] ?? $candidate->enteredAt;
        $microseconds = (int) $since->diffInMicroseconds($now, false);

        if ($this->hasNegativeDelay($microseconds)) {
            $this->log->warning('Engine recovered a frame time after now', ['frame' => $candidate->frameId]);

            return ElapsedTime::zero(true);
        }

        return ElapsedTime::fromSeconds($microseconds / self::MICROSECONDS_PER_SECOND, true);
    }

    /**
     * Writes the checkpoints of every settled frame in one command; their baselines move only once it committed.
     *
     * @param  list<array{TickCandidate, CarbonImmutable, int}>  $settled
     */
    private function settle(array $settled): void
    {
        if (! $this->hasSettled($settled)) {
            return;
        }

        $frames = array_map(
            fn (array $frame) => FrameSettlement::at(
                $frame[0]->target,
                $frame[0]->stackId,
                $frame[0]->frameId,
                $frame[1],
            ),
            $settled,
        );

        try {
            $this->access->withinCleanup(
                SaveFrameTimesCommand::CLEANUP_SCOPE,
                fn () => $this->commands->run(new SaveFrameTimesCommand($frames)),
            );
        } catch (Throwable $failure) {
            $this->log->error('Engine could not settle frame times', ['exception' => $failure]);

            return;
        }

        foreach ($settled as [$candidate, , $start]) {
            $this->baselines->settle($candidate->frameId, $start);
        }
    }

    private function isBudgetSpent(int $passStartNanoseconds): bool
    {
        return $this->clock
            ->nanoseconds() - $passStartNanoseconds >= $this
            ->settings
            ->passBudgetMilliseconds * self::NANOSECONDS_PER_MILLISECOND;
    }

    /**
     * @return Option<TickCandidate>
     */
    private function current(bool $hasTicked, TickCandidate $candidate): Option
    {
        if ($hasTicked) {
            return $this->candidates->refresh($candidate);
        }

        return new Some($candidate);
    }

    /**
     * @param  Command<mixed>  $command
     */
    private function runAsApplication(Command $command): mixed
    {
        return $this->entrance->through(CommandEntry::Application, fn () => $this->commands->run($command));
    }

    /** @return list<array{TickCandidate, CarbonImmutable, int}> */
    private function tickCandidates(TickBatch $batch, int $passStartNanoseconds): array
    {
        $passNow = $this->serverClock->now();
        $passClockNanoseconds = $this->clock->nanoseconds();

        $checkpoints = $this->frameSettlementsOf($batch);

        $anyTicked = false;
        $settled = [];

        foreach ($batch->candidates as $candidate) {
            // Once a tick's commands ran, any stack may have changed, so every later candidate is read again.
            $current = $this->current($anyTicked, $candidate);

            if ($this->isBudgetSpent($passStartNanoseconds)) {
                $this->candidates->startNextPassAt($current->getOrElse($candidate));
                $this->log->info('Engine pass deferred ticks', ['frame' => $candidate->frameId]);

                break;
            }

            if ($current->isEmpty()) {
                continue;
            }

            $start = $this->clock->nanoseconds();
            $elapsedMicroseconds = intdiv($start - $passClockNanoseconds, self::NANOSECONDS_PER_MICROSECOND);
            $now = $passNow->addMicroseconds($elapsedMicroseconds);

            if ($this->tick($current->get(), $now, $this->deltaFor($current->get(), $start, $now, $checkpoints))) {
                $settled[] = [
                    $current->get(),
                    $now,
                    $start,
                ];
            }

            $anyTicked = true;
        }

        return $settled;
    }

    /**
     * When each frame of the batch's stacks settled, by frame id.
     *
     * @return array<string, CarbonImmutable>
     */
    private function frameSettlementsOf(TickBatch $batch): array
    {
        $stackIds = array_values(array_unique(array_map(static fn (TickCandidate $candidate) => $candidate->stackId, $batch->candidates)));
        $resolved = AgentStackRecordResolver::collection($stackIds)->acrossEveryAgent()->resolve();
        $stacks = EloquentCollection::make($resolved->all());
        $stacks->load('engineFrameTimes');

        $settlements = [];

        foreach ($stacks as $stack) {
            $settlements += $stack->frameSettlements();
        }

        return $settlements;
    }

    /**
     * @param  array<array-key, mixed>  $settled
     *
     * @phpstan-assert-if-true !array{} $settled
     */
    private function hasSettled(array $settled): bool
    {
        return $settled !== [];
    }

    private function hasNegativeDelay(int $microseconds): bool
    {
        return $microseconds < 0;
    }
}
