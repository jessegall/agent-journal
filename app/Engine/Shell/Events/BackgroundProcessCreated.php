<?php

declare(strict_types=1);

namespace App\Engine\Shell\Events;

/**
 * An agent started a command that keeps running while it goes on.
 */
final readonly class BackgroundProcessCreated implements ProcessEvent
{
    public function __construct(public string $processId, public string $actorId) {}
}
