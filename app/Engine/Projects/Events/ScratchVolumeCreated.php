<?php

declare(strict_types=1);

namespace App\Engine\Projects\Events;

/**
 * An agent got a folder of its own for its files.
 */
final readonly class ScratchVolumeCreated implements ScratchVolumeEvent
{
    public function __construct(public string $actorId) {}
}
