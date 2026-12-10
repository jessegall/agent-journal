<?php

declare(strict_types=1);

namespace App\Deprecated\Bus\Pipes;

use App\Deprecated\Bus\Attributes\Listeners\Durable;
use App\Deprecated\Bus\Attributes\Listeners\InCommandTransaction;
use App\Deprecated\Bus\Attributes\Listeners\TransactionListenerConsent;
use App\Deprecated\Bus\Contracts\Pipe;
use App\Deprecated\Bus\Exceptions\InvalidListener;
use App\Deprecated\Bus\ListenerDeclarationSet;
use App\Engine\Reflection\Reflector;
use Illuminate\Contracts\Broadcasting\ShouldBroadcast;
use Illuminate\Contracts\Events\ShouldDispatchAfterCommit;
use Illuminate\Contracts\Events\ShouldHandleEventsAfterCommit;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Support\Str;
use PhpOption\Option;

/**
 * Takes the listeners marked InCommandTransaction out of the dispatcher's map into the transaction map, each event's in
 * the order of their full names, and refuses a transaction listener that defers its work, is registered twice, or
 * belongs to a domain other than the event's owner unless the type it listens through carries the owner's consent.
 *
 * @deprecated
 */
final readonly class SeparateTransactionListener implements Pipe
{
    /**
     * The interfaces that move a listener's work out of the transaction.
     */
    private const array DEFERRING_INTERFACES = [
        ShouldQueue::class,
        ShouldBroadcast::class,
        ShouldDispatchAfterCommit::class,
        ShouldHandleEventsAfterCommit::class,
    ];

    public function handle(ListenerDeclarationSet $declarations): ListenerDeclarationSet
    {
        $ordinary = [];
        $inTransaction = [];
        $durable = [];

        foreach ($declarations->events as $event => $listeners) {
            foreach ($listeners as $listener) {
                $transactionClass = self::transactionClassOf($listener);

                if (self::isDurable($listener)) {
                    $this->assertDurableOnly($event, $listener, $transactionClass);
                    $durable[$event][] = $listener;

                    continue;
                }

                if ($transactionClass === null) {
                    $ordinary[$event][] = $listener;

                    continue;
                }

                $takenListeners = Option::fromArraysValue($inTransaction, $event)->getOrElse([]);

                $this->assertTransactionListener(
                    $declarations,
                    $event,
                    $listener,
                    $transactionClass,
                    $takenListeners,
                );

                $inTransaction[$event][] = $listener;
            }
        }

        $inCommandTransaction = array_map(self::sorted(...), $inTransaction);

        return new ListenerDeclarationSet(
            $ordinary,
            $declarations->ownership,
            $inCommandTransaction,
            [...$declarations->durable, ...$durable],
        );
    }

    /**
     * Whether the listener's class carries Durable: each fact is written for it, never handed to it after the commit.
     */
    private static function isDurable(string $listener): bool
    {
        $class = explode('@', $listener, 2)[0];

        return Reflector::find($class)->map(fn (Reflector $type) => $type->hasAttribute(Durable::class))->getOrElse(false);
    }

    /**
     * A durable listener takes its facts after the commit, so it cannot also run inside the transaction.
     *
     * @param  Reflector<object>|null  $class
     *
     * @throws InvalidListener
     */
    private function assertDurableOnly(string $event, string $listener, Reflector|null $class = null): void
    {
        if ($class !== null) {
            throw InvalidListener::durableInTransaction($listener, $event);
        }
    }

    /**
     * The listener's class when it carries InCommandTransaction, or none.
     *
     * @return Reflector<object>|null
     */
    private static function transactionClassOf(string $listener): Reflector|null
    {
        $class = explode('@', $listener, 2)[0];

        return Reflector::find($class)
            ->filter(fn (Reflector $type) => $type->isClass() && $type->hasAttribute(InCommandTransaction::class))
            ->getOrElse(null);
    }

    /**
     * @param  Reflector<object>  $class
     * @param  list<string>  $takenListeners  the event's transaction listeners already taken
     *
     * @throws InvalidListener
     */
    private function assertTransactionListener(
        ListenerDeclarationSet $declarations,
        string $event,
        string $listener,
        Reflector $class,
        array $takenListeners,
    ): void {
        foreach (self::DEFERRING_INTERFACES as $interface) {
            if ($class->implements($interface)) {
                throw InvalidListener::deferredInTransaction($listener, $event, $interface);
            }
        }

        if ($this->hasTakenListener($listener, $takenListeners)) {
            throw InvalidListener::twiceInTransaction($listener, $event);
        }

        $owner = $declarations->ownership->domainHoldingListener($class->fileName()->getOrElse(''));
        $eventOwner = $declarations->ownership->eventDomain($event, $listener);

        $isForeignUndeclared = $owner !== null
            && $owner !== $eventOwner
            && ! self::listensWithConsent($event, $class, $listener);

        if ($isForeignUndeclared) {
            throw InvalidListener::inTransactionWithoutDeclaration($listener, $event, $owner->name);
        }
    }

    /**
     * Whether the listener is typed on the event, or on a group of it, whose owner consents to transaction listeners.
     *
     * @param  Reflector<object>  $class
     */
    private static function listensWithConsent(string $event, Reflector $class, string $listener): bool
    {
        $method = Str::after($listener, '@');
        $type = $class->method($method === $listener ? 'handle' : $method)->firstParameterClass()->getOrElse('');

        return Reflector::exists($type)
            && Reflector::exists($event)
            && in_array($type, Reflector::of($event)->typeNames(), true)
            && Reflector::of($type)->hasAttribute(TransactionListenerConsent::class);
    }

    /**
     * @param  list<string>  $listeners
     * @return list<string>
     */
    private static function sorted(array $listeners): array
    {
        sort($listeners);

        return $listeners;
    }

    /** @param  array<array-key, mixed>  $listeners */
    private function hasTakenListener(string $listener, array $listeners): bool
    {
        return in_array($listener, $listeners, true);
    }
}
