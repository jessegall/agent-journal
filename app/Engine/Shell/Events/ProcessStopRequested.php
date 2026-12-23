<?php

declare(strict_types=1);

namespace App\Engine\Shell\Events;

/**
 * A command its driver moved to the background was asked to end; it runs until its end is known.
 */
final readonly class ProcessStopRequested implements ProcessEvent
{
    public function __construct(public string $processId, public string $actorId) {}
}
