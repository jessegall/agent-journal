<?php

declare(strict_types=1);

namespace App\Engine\Shell\Events;

/**
 * A shell command finished.
 */
final readonly class ProcessFinished implements ProcessEvent
{
    public function __construct(public string $processId, public string $actorId) {}
}
