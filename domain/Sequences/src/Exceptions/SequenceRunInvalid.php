<?php

declare(strict_types=1);

namespace Domain\Sequences\Exceptions;

use DomainException;

final class SequenceRunInvalid extends DomainException
{
    public static function steps(): self
    {
        return new self('A sequence run needs an ordered list of steps with instructions.');
    }

    public static function step(int $position): self
    {
        return new self("The sequence run has no instruction at step {$position}.");
    }
}
