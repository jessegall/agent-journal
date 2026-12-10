<?php

declare(strict_types=1);

namespace App\Engine\Shell\Events;

/**
 * A shell command started running.
 */
final readonly class ProcessCreated implements ProcessEvent
{
    public function __construct(public string $processId, public string $actorId) {}
}
