<?php

declare(strict_types=1);

namespace App\Engine\Shell\Events;

/**
 * A wrapped segment of a shell line stopped.
 */
final readonly class ShellSegmentStopped implements ProcessEvent
{
    public function __construct(public string $segmentId, public int $exitCode) {}
}
