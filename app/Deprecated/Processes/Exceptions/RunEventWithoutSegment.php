<?php

declare(strict_types=1);

namespace App\Deprecated\Processes\Exceptions;

use App\Deprecated\Processes\Enums\RunEventType;
use RuntimeException;

/**
 * A run event about a segment came without the segment it is about.
 *
 * @deprecated
 */
final class RunEventWithoutSegment extends RuntimeException
{
    public static function of(RunEventType $type): self
    {
        return new self("A {$type->value} event names no segment.");
    }
}
