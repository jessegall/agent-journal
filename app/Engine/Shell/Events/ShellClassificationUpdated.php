<?php

declare(strict_types=1);

namespace App\Engine\Shell\Events;

/**
 * An actor replaced the actions kept for a shape the journal had learned already.
 */
final readonly class ShellClassificationUpdated implements ProcessEvent
{
    public function __construct(public string $actorId, public string $shape) {}
}
