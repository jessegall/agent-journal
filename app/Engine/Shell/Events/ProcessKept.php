<?php

declare(strict_types=1);

namespace App\Engine\Shell\Events;

/**
 * An agent said it still needs a command in the background, so its time starts again.
 */
final readonly class ProcessKept implements ProcessEvent
{
    public function __construct(public string $processId, public string $actorId) {}
}
