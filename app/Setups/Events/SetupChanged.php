<?php

declare(strict_types=1);

namespace App\Setups\Events;

/**
 * An owner's run of a setup changed: it was offered, moved to another step, set aside, restarted or finished.
 */
final readonly class SetupChanged implements SetupEvent
{
    public function __construct(
        public string $runId,
        public int $revision,
    ) {}
}
