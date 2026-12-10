<?php

declare(strict_types=1);

namespace Domain\Sequences\Exceptions;

use DomainException;

/**
 * @deprecated
 */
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

    public static function script(): self
    {
        return new self('A sequence step names a script you cannot use.');
    }

    public static function scriptTrigger(): self
    {
        return new self('A sequence step script needs an ON EVENT SequenceStepReached handler.');
    }

    public static function conditionDispatches(): self
    {
        return new self('A sequence condition cannot dispatch commands. Put those in its action.');
    }
}
