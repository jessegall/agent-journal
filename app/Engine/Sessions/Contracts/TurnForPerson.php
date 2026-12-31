<?php

declare(strict_types=1);

namespace App\Engine\Sessions\Contracts;

/**
 * A turn that can hold the message of a person, and then starts before every other turn that waits.
 */
interface TurnForPerson
{
    /**
     * Whether a message of a person is among those of the turn.
     */
    public bool $isForPerson { get; }
}
