<?php

declare(strict_types=1);

namespace App\Deprecated\States\Exceptions;

use App\Deprecated\States\StateParticipant;
use LogicException;

/**
 * @deprecated
 */
final class InvalidStateClass extends LogicException
{
    public static function for(string $class): self
    {
        return new self($class.' must be a concrete subclass of '.StateParticipant::class.'.');
    }
}
