<?php

declare(strict_types=1);

namespace App\Engine\Bus\Exceptions;

use LogicException;

/**
 * Thrown when two classes give the facts of the same event.
 */
final class EventSourceConflict extends LogicException
{
    /**
     * The refusal of the event, with both classes that give its facts.
     *
     * @param  string  $event
     * @param  class-string  $first
     * @param  class-string  $second
     * @return self
     */
    public static function twoSources(string $event, string $first, string $second): self
    {
        return new self("{$first} and {$second} both give the facts of {$event}.");
    }
}
