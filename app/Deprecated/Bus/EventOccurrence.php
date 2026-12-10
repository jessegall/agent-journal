<?php

declare(strict_types=1);

namespace App\Deprecated\Bus;

use App\Deprecated\States\Contracts\Events\Event;

/**
 * One fact in an event unit: the event, the chain of facts whose transaction listeners raised it, and the delivery
 * context staged for it while its command ran.
 *
 * @deprecated
 */
final readonly class EventOccurrence
{
    /**
     * @param  list<string>  $chain
     */
    public function __construct(public Event $event, public array $chain, public object|null $staged = null) {}

    /**
     * Its chain with itself at the end, as the facts its transaction listeners raise carry it.
     *
     * @return list<string>
     */
    public function chainWithItself(): array
    {
        return [
            ...$this->chain,
            $this->event::class,
        ];
    }
}
