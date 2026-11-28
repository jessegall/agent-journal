<?php

declare(strict_types=1);

namespace App\Bus;

use App\Bus\Answers\AnswerFrames;
use App\Bus\Answers\AnswerWork;
use App\Bus\Answers\HandlerAnswer;
use App\Bus\Contracts\TransactionAnswerListener;
use App\Bus\Exceptions\CausalDepthExceeded;
use App\Bus\Exceptions\EventUnitRefused;
use App\Contracts\Events\Event;
use App\Engine\Enums\ListenerLane;
use App\Support\ActiveEventUnits;
use Illuminate\Contracts\Container\Container;

/**
 * Runs the transaction listeners of a unit's facts inside the transaction: it seals the open slot, takes the facts
 * first in first out and runs each one's listeners in order, never through the dispatcher, counting each fact against
 * its attempt's limit. One drain runs at a time, and a listener's failure marks the unit failed.
 */
final readonly class TransactionListenerDrain
{
    /**
     * The deepest chain of facts raised by transaction listeners of earlier facts; deeper is a loop.
     */
    public const int CAUSAL_DEPTH_LIMIT = 32;

    public function __construct(
        private ListenerRegistry $registry,
        private Container $container,
        private ActiveEventUnits $units,
    ) {}

    /**
     * @throws CausalDepthExceeded
     */
    public function runTransactionListeners(EventUnit $unit): void
    {
        $unit->runUnlessDraining(function () use ($unit): void {
            $unit->seal();

            while ($unit->hasPending()) {
                $next = $unit->takePending();
                $chain = $next->chainWithItself();
                $this->units->workOf($unit)->forAll(
                    fn (AnswerWork $work) => $work->chargeTurn('transaction listeners', $next->event),
                );

                if (count($chain) > self::CAUSAL_DEPTH_LIMIT) {
                    throw CausalDepthExceeded::along($chain, self::CAUSAL_DEPTH_LIMIT);
                }

                $unit->drain($next, fn () => $this->runListenersOf($next->event, $unit));
            }
        });
    }

    /**
     * Runs the fact's transaction listeners at once, for a fact sent where no unit holds a queue.
     */
    public function applyNow(Event $event): void
    {
        $this->runListenersOf($event, null);
    }

    private function runListenersOf(Event $event, EventUnit|null $unit): void
    {
        foreach ($this->registry->listenersOf($event::class, ListenerLane::InCommandTransaction) as $listener) {
            if (is_callable($listener)) {
                $listener($event);

                continue;
            }

            [$class, $method] = array_pad(explode('@', $listener, 2), 2, 'handle');
            $owner = $this->container->make($class);

            if (! $owner instanceof TransactionAnswerListener) {
                $owner->{$method}($event);

                continue;
            }

            $this->runAnswering($owner, $method, $event, $unit);
        }
    }

    /**
     * Runs a listener that answers with parts inside the unit draining its fact, and drives its answer there.
     *
     * @throws EventUnitRefused
     */
    private function runAnswering(
        TransactionAnswerListener $owner,
        string $method,
        Event $event,
        EventUnit|null $unit,
    ): void {
        if ($unit === null) {
            throw EventUnitRefused::answerOutsideUnit($owner::class.'::'.$method);
        }

        $frame = $this->container->make(AnswerFrames::class)->forRequiredListener($owner, $method, $unit);
        HandlerAnswer::drive($frame, $owner->{$method}($event));
    }
}
