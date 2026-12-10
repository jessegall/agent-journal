<?php

declare(strict_types=1);

namespace App\Deprecated\Bus\Pipes;

use App\Deprecated\Bus\AvailableListener;
use App\Deprecated\Bus\Contracts\Pipe;
use App\Deprecated\Bus\Exceptions\InvalidListener;
use App\Deprecated\Bus\ListenerDeclarationSet;
use App\Deprecated\Bus\ListenerRegistry;
use App\Engine\Reflection\Reflector;

/**
 * Wraps domain listeners for availability, in both lanes; the dispatcher runs each after-commit listener isolated,
 * and a transaction listener's failure reaches the command's unit.
 *
 * @deprecated
 */
final readonly class GateListenersByDomain implements Pipe
{
    public function handle(ListenerDeclarationSet $declarations): ListenerRegistry
    {
        $gated = [];
        $inTransaction = [];

        foreach ($declarations->events as $event => $listeners) {
            foreach ($listeners as $listener) {
                $gated[$event][] = $this->available($declarations, $event, $listener);
            }
        }

        foreach ($declarations->inCommandTransaction as $event => $listeners) {
            foreach ($listeners as $listener) {
                $inTransaction[$event][] = $this->available($declarations, $event, $listener);
            }
        }

        $durable = [];

        foreach ($declarations->durable as $event => $listeners) {
            foreach ($listeners as $listener) {
                $durable[$event][] = $this->available($declarations, $event, $listener);
            }
        }

        return new ListenerRegistry(inCommandTransaction: $inTransaction, afterCommit: $gated, durable: $durable);
    }

    /**
     * The listener, wrapped so it runs only while the domain holding it is available.
     *
     * @throws InvalidListener
     */
    private function available(
        ListenerDeclarationSet $declarations,
        string $event,
        string $listener,
    ): string|AvailableListener {
        $class = explode('@', $listener, 2)[0];

        $listenerType = Reflector::find($class)->filter(fn (Reflector $type) => $type->isClass());

        if ($listenerType->isEmpty()) {
            throw InvalidListener::staleCache($listener, $event);
        }

        $file = $listenerType->get()->fileName()->getOrElse('');
        $domain = $declarations->ownership->domainHoldingListener($file);

        if ($domain === null) {
            return $listener;
        }

        return new AvailableListener($domain->name, $listener);
    }
}
