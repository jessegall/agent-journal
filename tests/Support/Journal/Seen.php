<?php

declare(strict_types=1);

namespace Tests\Support\Journal;

use Closure;

/**
 * The events and the turns of agents that a part of a test saw.
 */
final readonly class Seen
{
    /**
     * @param  Closure(): list<object>  $events  in the order they were raised
     * @param  Closure(): list<object>  $turns  the jobs that would have started a turn of an agent
     */
    public function __construct(private Closure $events, private Closure $turns) {}

    /**
     * The events, the first raised first.
     *
     * @return list<object>
     */
    public function events(): array
    {
        return ($this->events)();
    }

    /**
     * The jobs that would have started a turn of an agent.
     *
     * @return list<object>
     */
    public function turns(): array
    {
        return ($this->turns)();
    }
}
