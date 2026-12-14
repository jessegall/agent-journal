<?php

declare(strict_types=1);

namespace App\Engine\Projects\Events;

/**
 * The files an agent kept in its own folder were deleted; its next start makes a new folder.
 */
final readonly class ScratchVolumeDeleted implements ScratchVolumeEvent
{
    public function __construct(public string $actorId) {}
}
