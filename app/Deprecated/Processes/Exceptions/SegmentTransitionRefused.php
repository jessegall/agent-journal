<?php

declare(strict_types=1);

namespace App\Deprecated\Processes\Exceptions;

use App\Deprecated\Processes\Enums\LifecycleStatus;
use LogicException;

/**
 * A segment was asked to move to a lifecycle state it cannot reach from where it is.
 *
 * @deprecated
 */
final class SegmentTransitionRefused extends LogicException
{
    public static function between(LifecycleStatus $from, LifecycleStatus $to): self
    {
        return new self("A segment that is {$from->value} cannot become {$to->value}.");
    }

    public static function notDrained(): self
    {
        return new self('A segment ends only once its process ended and its streams are drained.');
    }

    public static function unavailableWithoutReason(): self
    {
        return new self('A segment whose exit is unavailable was stored without its reason.');
    }
}
