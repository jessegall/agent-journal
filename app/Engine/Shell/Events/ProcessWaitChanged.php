<?php

declare(strict_types=1);

namespace App\Engine\Shell\Events;

/**
 * A running process began to wait for something elsewhere, or its work went on.
 */
final readonly class ProcessWaitChanged implements ProcessEvent, ProcessLineEvent
{
    public function __construct(public string $processId, public string $actorId) {}
}
