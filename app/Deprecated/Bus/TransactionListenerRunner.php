<?php

declare(strict_types=1);

namespace App\Deprecated\Bus;

use App\Deprecated\Actors\Contracts\CurrentActor;
use App\Deprecated\Bus\Contracts\TransactionResultListener;
use App\Deprecated\Bus\Exceptions\CausalDepthExceeded;
use App\Deprecated\Bus\Exceptions\EventUnitRefused;
use App\Deprecated\Bus\Results\HandlerResult;
use App\Deprecated\Bus\Results\ResultFrameFactory;
use App\Deprecated\Bus\Results\ResultWork;
use App\Deprecated\States\Contracts\Events\Event;
use App\Deprecated\States\Engine\Enums\ListenerLane;
use App\Deprecated\Support\ActiveEventUnitRegistry;
use App\Engine\Reflection\Contracts\ReflectorFactory;
use App\Deprecated\Support\Resolver\ResolverContext;
use App\Deprecated\Support\Resolver\ResolverContextStack;
use App\Deprecated\Support\Resolver\ResolverFactory;
use Illuminate\Contracts\Container\Container;
use App\Deprecated\Bus\ListenerRegistry;
use App\Deprecated\Bus\EventUnit;

/**
 * Runs the transaction listeners of a unit's facts inside the transaction: it closes the open slot, takes the facts
 * first in first out and runs each one's listeners in order, never through the dispatcher, counting each fact against
 * its attempt's limit. One run of the listeners runs at a time, and a listener's failure marks the unit failed.
 *
 * @deprecated
 */
final readonly class TransactionListenerRunner
{
    /**
     * The deepest chain of facts raised by transaction listeners of earlier facts; deeper is a loop.
     */
    public const int CAUSAL_DEPTH_LIMIT = 32;

    public function __construct(
        private ListenerRegistry $registry,
        private Container $container,
        private ActiveEventUnitRegistry $units,
        private ReflectorFactory $reflectors,
    ) {}

    /**
     * @throws CausalDepthExceeded
     */
    public function runTransactionListeners(EventUnit $unit): void
    {
        $unit->runUnlessTakingFacts(fn () => $this->runPendingListeners($unit));
    }

    private function runListenersOf(Event $event, EventUnit $unit): void
    {
        // A domain's listener runs as its own class once its domain is on, so an answering one is driven too.
        foreach ($this->registry->availableListenersOf($event::class, ListenerLane::InCommandTransaction) as $listener) {
            if ($this->isCallableListener($listener)) {
                $listener($event);

                continue;
            }

            [$class, $method] = array_pad(explode('@', $listener, 2), 2, 'handle');
            $context = ResolverContext::signedIn($this->container->make(CurrentActor::class), ['event' => $event]);
            $contexts = $this->container->make(ResolverContextStack::class);

            $contexts->within($context, fn () => $this->runListener($class, $method, $event, $unit, $context));
        }
    }

    /**
     * Builds the listener with its readers in the event's context, so its scopes read the event as a handler's read
     * its command, and runs it there.
     */
    private function runListener(string $class, string $method, Event $event, EventUnit $unit, ResolverContext $context): void
    {
        $owner = $this->container->makeWith($class, $this->readersOf($class, $context));

        if ($this->isTransactionResultListener($owner)) {
            $this->runReplying($owner, $method, $event, $unit);

            return;
        }

        $owner->{$method}($event);
    }

    /**
     * Runs a listener that answers with parts inside the unit taking its fact, and drives its answer there.
     *
     * @throws EventUnitRefused
     */
    private function runReplying(
        TransactionResultListener $owner,
        string $method,
        Event $event,
        EventUnit $unit,
    ): void {
        $frame = $this->container->make(ResultFrameFactory::class)->forRequiredListener($owner, $method, $unit);
        HandlerResult::drive($frame, $owner->{$method}($event));
    }

    private function runPendingListeners(EventUnit $unit): void
    {
        $unit->closeSlot();

        while ($unit->hasPending()) {
            $next = $unit->takePending();
            $chain = $next->chainWithItself();

            $this->units->workOf($unit)->forAll(
                fn (ResultWork $work) => $work->chargeTurn('transaction listeners', $next->event),
            );

            if ($this->exceedsCausalDepth($chain)) {
                throw CausalDepthExceeded::along($chain, self::CAUSAL_DEPTH_LIMIT);
            }

            $unit->takeFact($next, fn () => $this->runListenersOf($next->event, $unit));
        }
    }

    /**
     * @return array<string, mixed>
     */
    private function readersOf(string $class, ResolverContext $context): array
    {
        $found = $this->reflectors->find($class);

        if ($found->isEmpty()) {
            return [];
        }

        return ResolverFactory::readersFor($found->get()->name(), $context);
    }

    /** @phpstan-assert-if-true TransactionResultListener $owner */
    private function isTransactionResultListener(mixed $owner): bool
    {
        return $owner instanceof TransactionResultListener;
    }

    /** @phpstan-assert-if-true callable $listener */
    private function isCallableListener(mixed $listener): bool
    {
        return is_callable($listener);
    }

    /** @param  array<array-key, mixed>  $chain */
    private function exceedsCausalDepth(array $chain): bool
    {
        return count($chain) > self::CAUSAL_DEPTH_LIMIT;
    }
}
