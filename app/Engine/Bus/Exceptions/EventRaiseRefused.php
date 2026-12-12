<?php

declare(strict_types=1);

namespace App\Engine\Bus\Exceptions;

use LogicException;

/**
 * Thrown when a model raises an event while no command runs, since nothing would send it.
 */
final class EventRaiseRefused extends LogicException
{
    /**
     * Names the event that was raised.
     *
     * @param  class-string  $event
     * @return self
     */
    public static function for(string $event): self
    {
        return new self("{$event} was raised while no command runs: change the record through a command on the bus.");
    }
}
