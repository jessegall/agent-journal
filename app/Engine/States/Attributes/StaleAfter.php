<?php

declare(strict_types=1);

namespace App\Engine\States\Attributes;

use App\Engine\Bus\Contracts\BusMessage;
use Attribute;

/**
 * Names the events after which the rules of a state or a trigger for tools may no longer hold for any agent, as it reads
 * something they change. An event about one actor reaches that actor's states by itself, and needs no place here.
 */
#[Attribute(Attribute::TARGET_CLASS)]
final readonly class StaleAfter
{
    /**
     * @var list<class-string<BusMessage>>
     */
    public array $events;

    /**
     * @param  class-string<BusMessage>  ...$events  each with the events that extend or implement it
     */
    public function __construct(string ...$events)
    {
        $this->events = array_values($events);
    }
}
