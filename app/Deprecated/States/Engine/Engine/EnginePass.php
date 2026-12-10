<?php

declare(strict_types=1);

namespace App\Deprecated\States\Engine\Engine;

use App\Deprecated\Access\Dtos\TrustedEntryAuthority;
use App\Deprecated\Actors\ActorReference;
use App\Deprecated\Actors\Contracts\CurrentActorSetter;
use App\Deprecated\Actors\SystemActor;
use App\Deprecated\Bus\Transaction;
use App\Deprecated\Support\ContainerScope;
use App\Deprecated\Support\Reads\Contracts\ReadLog;
use App\Deprecated\Support\Reads\ReadMeter;
use App\Deprecated\Support\StackOperationDeadline;
use App\Deprecated\Support\Time\Contracts\MonotonicClock;
use Closure;
use Illuminate\Contracts\Foundation\Application;
use App\Deprecated\States\Engine\Engine\EngineConfiguration;
use App\Deprecated\States\Engine\Engine\EngineAccess;

/**
 * Runs one engine pass as a fresh operation: new scoped instances, a deadline that counts down the pass budget, its
 * own read measurement and the engine as actor. Afterwards nothing of it is left: no actor, no grant, no open
 * transaction and no scoped instance. It keeps no scoped object between passes.
 *
 * @deprecated
 */
final readonly class EnginePass
{
    private const int NANOSECONDS_PER_MILLISECOND = 1_000_000;

    public function __construct(
        private Application $app,
        private MonotonicClock $clock,
        private EngineConfiguration $settings,
        private ReadLog $reads,
        private Transaction $transaction,
        private ContainerScope $scope,
    ) {}

    /**
     * @template TValue
     *
     * @param  callable(): TValue  $work
     * @return TValue
     */
    public function run(callable $work): mixed
    {
        return $this->scope->fresh(fn () => $this->measuredWithinDeadline($work));
    }

    /**
     * @template TValue
     *
     * @param  callable(): TValue  $work
     * @return TValue
     */
    private function measuredWithinDeadline(callable $work): mixed
    {
        $deadline = $this->passDeadline($this->clock->nanoseconds());

        return $this->scope->binding(StackOperationDeadline::class, $deadline, fn () => $this->runMeasured($work));
    }

    /**
     * @template TValue
     *
     * @param  callable(): TValue  $work
     * @return TValue
     */
    private function runMeasured(callable $work): mixed
    {
        $meter = ReadMeter::ofCurrentScope();
        $meter->begin();

        try {
            return $this->app->make(CurrentActorSetter::class)->within(
                ActorReference::of(new SystemActor()),
                new TrustedEntryAuthority('engine pass'),
                $work(...),
            );
        } finally {
            $this->app->make(EngineAccess::class)->clear();
            $this->transaction->rollBackLeftOpen();
            $this->reads->record('engine pass', $meter->end());
        }
    }

    /**
     * Every command of the pass gets the time the pass has left, so its lock and statement limits end with the pass.
     *
     * @return Closure(): StackOperationDeadline
     */
    private function passDeadline(int $startNanoseconds): Closure
    {
        $budget = $this->settings->passBudgetMilliseconds;

        return fn () => new StackOperationDeadline(
            $budget - intdiv($this->clock->nanoseconds() - $startNanoseconds, self::NANOSECONDS_PER_MILLISECOND),
        );
    }
}
