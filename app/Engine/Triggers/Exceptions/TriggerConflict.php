<?php

declare(strict_types=1);

namespace App\Engine\Triggers\Exceptions;

use LogicException;

/**
 * Thrown when two classes give one key of a trigger.
 */
final class TriggerConflict extends LogicException
{
    /**
     * The refusal of the key, with both classes that give it.
     *
     * @param  string  $key
     * @param  class-string  $first
     * @param  class-string  $second
     * @return self
     */
    public static function twoClasses(string $key, string $first, string $second): self
    {
        return new self("{$first} and {$second} both give the trigger {$key}.");
    }
}
