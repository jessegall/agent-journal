<?php

declare(strict_types=1);

namespace App\Engine\Dispatching;

use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;

/**
 * A dispatcher: it gives its receiver one signal to take work, and does no work itself.
 */
abstract readonly class JournalWorker
{
    /**
     * @param  string  $key  the name it is registered under, such as agents.turn
     */
    final public function __construct(public string $key) {}

    /**
     * The signal for the waiting work; none when this dispatcher may not signal for it now.
     *
     * @param  WaitingWork  $work
     * @return Option<Signal>
     */
    final public function tick(WaitingWork $work): Option
    {
        if (! $work->allows($this->key)) {
            return new None();
        }

        return new Some(new Signal($work));
    }
}
