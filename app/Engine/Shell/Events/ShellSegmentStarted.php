<?php

declare(strict_types=1);

namespace App\Engine\Shell\Events;

/**
 * A wrapped segment of a shell line started.
 */
final readonly class ShellSegmentStarted implements ProcessEvent
{
    public function __construct(public string $segmentId) {}
}
