<?php

declare(strict_types=1);

namespace App\Engine\Shell\Events;

/**
 * The end of a command its driver moved to the background was requested; it runs until its end is known.
 */
final readonly class ProcessStopRequested implements ProcessEvent, ProcessLineEvent
{
    public function __construct(public string $processId, public string $actorId) {}
}
