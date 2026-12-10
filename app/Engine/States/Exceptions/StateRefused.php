<?php

declare(strict_types=1);

namespace App\Engine\States\Exceptions;

use LogicException;

/**
 * A state the stack cannot keep: unknown by its name, or yielding what a state may not yield.
 */
final class StateRefused extends LogicException
{
    /**
     * Refuses a state name no domain registers.
     */
    public static function unknownType(string $name): self
    {
        return new self("No domain registers a state stored as {$name}.");
    }

    /**
     * Refuses a state class that has no StateType name.
     */
    public static function unnamed(string $class): self
    {
        return new self("{$class} has no StateType attribute to be stored under.");
    }

    /**
     * Refuses a state that yielded something a state may not yield.
     */
    public static function strangeYield(string $receiver, string $yielded): self
    {
        return new self("{$receiver} yielded a {$yielded}; a state yields answers, context lines, states and commands.");
    }
}
