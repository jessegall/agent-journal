<?php

declare(strict_types=1);

namespace App\Engine\States\Contracts;

/**
 * A state of an actor that waits for something.
 */
interface AwaitingState
{
    /**
     * What the actor waits for, in a few words.
     */
    public string $title { get; }
}
